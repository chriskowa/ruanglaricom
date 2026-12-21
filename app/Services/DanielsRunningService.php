<?php

namespace App\Services;

use Carbon\Carbon;

class DanielsRunningService
{
    /**
     * Calculate VDOT from race time and distance
     * Based on Jack Daniels' Running Formula
     */
    public function calculateVDOT(string $raceTime, string $distance): float
    {
        if ($distance === 'cooper12' || $distance === 'balke15') {
            $totalSeconds = $distance === 'cooper12' ? 720 : 900;
            $distanceInMeters = (float) $raceTime;
            if ($distanceInMeters <= 0) {
                $distanceInMeters = 1000;
            }
        } else {
            // Parse time (HH:MM:SS or MM:SS)
            $timeParts = explode(':', $raceTime);
            $totalSeconds = 0;

            if (count($timeParts) === 3) {
                // HH:MM:SS
                $totalSeconds = ((float)$timeParts[0] * 3600) + ((float)$timeParts[1] * 60) + (float)$timeParts[2];
            } elseif (count($timeParts) === 2) {
                // MM:SS
                $totalSeconds = ((float)$timeParts[0] * 60) + (float)$timeParts[1];
            }

            // Convert distance to meters
            $distanceInMeters = $this->distanceToMeters($distance);
        }

        // Calculate pace per kilometer
        $pacePerKm = $totalSeconds / ($distanceInMeters / 1000); // seconds per km

        $velocity = $distanceInMeters / $totalSeconds; // meters per second

        // Approximate VDOT calculation
        // Formula often uses velocity in meters per minute
        $velocityMin = $velocity * 60;

        // Iterative calculation to match equivalent race times logic
        // Initial VDOT guess
        $vdot = 50.0;

        for ($i = 0; $i < 5; $i++) {
            $ratio = $this->getRatioForDistance($distance, $vdot);
            if ($ratio <= 0) {
                $ratio = 0.01;
            }

            // Calculate implied vVO2max from this race performance
            $vVO2max = $velocityMin / $ratio;

            // Calculate new VDOT from vVO2max
            // VDOT = -4.6 + 0.182258 * v + 0.000104 * v^2
            $newVdot = -4.6 + 0.182258 * $vVO2max + 0.000104 * pow($vVO2max, 2);

            if (abs($newVdot - $vdot) < 0.01) {
                $vdot = $newVdot;
                break;
            }
            $vdot = $newVdot;
        }

        // Round to 4 decimal places and ensure reasonable range (10-85)
        return max(10, min(85, round($vdot, 4)));
    }

    /**
     * Get ratio of vVO2max sustainable for a given distance and VDOT
     */
    private function getRatioForDistance(string $distance, float $vdot): float
    {
        $ratios = [
            '5k' => 0.957,    // ~95.7% of vVO2max
            '10k' => 0.915,   // ~91.5% of vVO2max
            '21k' => 0.865,   // ~86.5% of vVO2max
            '42k' => 0.815,   // ~81.5% of vVO2max
            'cooper12' => 0.99, // ~99% of vVO2max for 12 mins
            'balke15' => 0.95,  // ~95% of vVO2max for 15 mins
        ];

        // Normalize key
        $key = '5k';
        if (strpos($distance, '5k') !== false) {
            $key = '5k';
        } elseif (strpos($distance, '10k') !== false) {
            $key = '10k';
        } elseif (strpos($distance, 'hm') !== false || strpos($distance, '21k') !== false) {
            $key = '21k';
        } elseif (strpos($distance, 'fm') !== false || strpos($distance, '42k') !== false) {
            $key = '42k';
        } elseif (strpos($distance, 'cooper12') !== false) {
            $key = 'cooper12';
        } elseif (strpos($distance, 'balke15') !== false) {
            $key = 'balke15';
        }

        $ratio = $ratios[$key] ?? 0.957;

        // Minor adjustment for VDOT range: higher VDOT = slightly better endurance
        $ratio += ($vdot - 50) * 0.0005;

        return $ratio;
    }

    /**
     * Convert distance string to meters
     */
    private function distanceToMeters(string $distance): float
    {
        $distances = [
            '5k' => 5000,
            '10k' => 10000,
            '21k' => 21097.5,
            '42k' => 42195,
            'cooper12' => 3200,
            'balke15' => 4000,
        ];

        return $distances[$distance] ?? 5000;
    }

    public function trainingPacesForPlan(float $currentVdot, bool $isTropical, bool $specific5k, int $goalTimeSec, bool $feasible): array
    {
        $paces = $this->calculateTrainingPaces($currentVdot);
        if ($specific5k) {
            // Use the race-specific pace only for short, late-block work. Keep normal zones tied to current fitness.
            $current5k = $this->calculateEquivalentRaceTimes($currentVdot)['5k']['time'];
            $currentSeconds = array_sum(array_map(fn ($part, $weight) => (int) $part * $weight, explode(':', $current5k), [3600, 60, 1]));
            $specificSeconds = $feasible
                ? max($goalTimeSec, $currentSeconds * 0.96)
                : $currentSeconds;
            $paces['specific_5k'] = min($currentSeconds, $specificSeconds) / 300;
        }
        if ($isTropical) {
            $paces['E'] *= 1.05;
            $paces['E_high'] *= 1.05;
            $paces['E_low'] *= 1.05;
            if (isset($paces['specific_5k'])) $paces['specific_5k'] *= 1.03;
            $paces['M'] *= 1.05;
            $paces['T'] *= 1.04;
            $paces['I'] *= 1.03;
            $paces['R'] *= 1.02;
        }
        if (!empty($paces['is_run_walk'])) {
            $paces['E'] = min($paces['E'], 8.50);
            if (isset($paces['E_high'])) $paces['E_high'] = min($paces['E_high'], 8.25);
            if (isset($paces['E_low'])) $paces['E_low'] = min($paces['E_low'], 8.50);
        }
        return $paces;
    }

    /**
     * Calculate training paces based on VDOT
     * Returns paces in minutes per kilometer
     */
    public function calculateTrainingPaces(float $vdot): array
    {
        // 1. Calculate Velocity at VO2max (vVO2max) in meters/minute
        // Using the inverse of the VDOT formula:
        // 0.000104 * v^2 + 0.182258 * v + (-4.6 - VDOT) = 0

        $a = 0.000104;
        $b = 0.182258;
        $c = -4.6 - $vdot;

        // Quadratic formula: v = (-b + sqrt(b^2 - 4ac)) / 2a
        $vVO2max = (-$b + sqrt(pow($b, 2) - 4 * $a * $c)) / (2 * $a);

        // 2. Calculate Paces based on % of vVO2max
        // Intensities (approximate Daniels' percentages & Lactate Thresholds)
        $ratios = [
            'E' => 0.70,   // Easy: ~70% vVO2max
            'LT1' => 0.75, // Aerobic Threshold (LT1): ~75% vVO2max (~2.0 mmol/L blood lactate)
            'M' => 0.82,   // Marathon: ~82% vVO2max
            'T' => 0.88,   // Threshold: ~88% vVO2max
            'LT2' => 0.88, // Lactate Threshold (LT2 / MLSS): ~88% vVO2max (~4.0 mmol/L blood lactate)
            'I' => 0.97,   // Interval: ~97% vVO2max
            'R' => 1.05,   // Repetition: ~105% vVO2max
        ];

        $paces = [];
        foreach ($ratios as $type => $ratio) {
            $velocity = $vVO2max * $ratio; // m/min
            $paceMinPerKm = 1000 / $velocity; // min/km
            $paces[$type] = round($paceMinPerKm, 2);
        }

        // Easy Range (Jack Daniels 4th Edition: 66% - 72% vVO2max)
        $paces['E_high'] = round(1000 / ($vVO2max * 0.72), 2);
        $paces['E_low'] = round(1000 / ($vVO2max * 0.66), 2);

        // Biomechanical Guardrail for Novice / Low VDOT runners:
        // When mathematical E pace exceeds ~8:00/km (or VDOT < 30), continuous running at that
        // speed produces an unnatural shuffle with excessive ground contact time and zero elastic recoil.
        // Daniels White Plan & Galloway prescribe the Run-Walk method:
        // - Natural Jog portion: ~8:00 - 8:30 min/km (biomechanically viable flight phase)
        // - Active Walk portion: ~10:30 - 11:30 min/km (brisk walking to control heart rate)
        $isRunWalk = ($vdot < 30.0 || $paces['E'] >= 8.0);
        $paces['is_run_walk'] = $isRunWalk;
        $paces['raw_E'] = $paces['E'];
        $paces['raw_E_high'] = $paces['E_high'];
        $paces['raw_E_low'] = $paces['E_low'];

        if ($isRunWalk) {
            $paces['E'] = min($paces['E'], 8.25);
            $paces['E_high'] = min($paces['E_high'], 8.00);
            $paces['E_low'] = min($paces['E_low'], 8.50);
            if (isset($paces['LT1'])) {
                $paces['LT1'] = min($paces['LT1'], 7.75);
            }
            $paces['jog_pace'] = 8.25;   // ~8:15/km
            $paces['walk_pace'] = 11.00; // ~11:00/km
        }

        return $paces;
    }

    /**
     * Calculate equivalent race times for standard distances
     */
    public function calculateEquivalentRaceTimes(float $vdot): array
    {
        // Standard distances in meters
        $distances = [
            '5k' => 5000,
            '10k' => 10000,
            '21k' => 21097.5,
            '42k' => 42195,
        ];

        // 1. Calculate Velocity at VO2max (vVO2max)
        $a = 0.000104;
        $b = 0.182258;
        $c = -4.6 - $vdot;
        $vVO2max = (-$b + sqrt(pow($b, 2) - 4 * $a * $c)) / (2 * $a); // m/min

        $results = [];
        foreach ($distances as $name => $distMeters) {
            // Velocity for this distance
            $ratio = $this->getRatioForDistance($name, $vdot);

            $velocity = $vVO2max * $ratio; // m/min

            // Calculate Time
            $totalSeconds = round(($distMeters / $velocity) * 60);
            $hours = floor($totalSeconds / 3600);
            $minutes = floor(($totalSeconds % 3600) / 60);
            $seconds = $totalSeconds % 60;
            $timeStr = sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);

            // Calculate Pace (min/km)
            $paceMinPerKm = 1000 / $velocity;
            $pm = floor($paceMinPerKm);
            $ps = round(($paceMinPerKm - $pm) * 60);
            $paceStr = sprintf('%d:%02d', $pm, $ps);

            $results[$name] = [
                'time' => $timeStr,
                'pace' => $paceStr.'/km',
            ];
        }

        return $results;
    }

    /**
     * Calculate track split times for specific distances
     * Returns times for Repetition, Interval, and Threshold paces
     */
    public function calculateTrackTimes(float $vdot): array
    {
        $paces = $this->calculateTrainingPaces($vdot); // min/km
        return $this->calculateTrackTimesFromPaces($paces);
    }

    /**
     * Calculate track split times from given training paces array
     */
    public function calculateTrackTimesFromPaces(array $paces): array
    {
        $distances = [
            '100m' => 0.1,
            '200m' => 0.2,
            '300m' => 0.3,
            '400m' => 0.4,
            '600m' => 0.6,
            '800m' => 0.8,
            '1000m' => 1.0,
            '1200m' => 1.2,
            '1600m' => 1.6,
            '2000m' => 2.0,
        ];

        $trackTimes = [];

        foreach ($distances as $label => $distKm) {
            $rPace = $paces['R'] ?? $paces['I'] ?? $paces['E'] ?? 5.0;
            $iPace = $paces['I'] ?? $paces['T'] ?? $paces['E'] ?? 5.0;
            $tPace = $paces['T'] ?? $paces['M'] ?? $paces['E'] ?? 5.0;

            $trackTimes[$label] = [
                'R' => $this->formatSplitTime($distKm * $rPace),
                'I' => $this->formatSplitTime($distKm * $iPace),
                'T' => $this->formatSplitTime($distKm * $tPace),
                'pace_R' => $this->formatPace($rPace),
                'pace_I' => $this->formatPace($iPace),
                'pace_T' => $this->formatPace($tPace),
            ];
        }

        return $trackTimes;
    }

    /**
     * Format pace (minutes/km) to MM:SS
     */
    private function formatPace(float $minutes): string
    {
        $m = floor($minutes);
        $s = round(($minutes - $m) * 60);

        return sprintf('%d:%02d', $m, $s);
    }

    /**
     * Format split time (minutes) to MM:SS or SS if < 1 min
     */
    private function formatSplitTime(float $minutes): string
    {
        $totalSeconds = round($minutes * 60);
        $m = floor($totalSeconds / 60);
        $s = $totalSeconds % 60;

        if ($m > 0) {
            return sprintf('%d:%02d', $m, $s);
        } else {
            return sprintf('%d', $s);
        }
    }

    /**
     * Generate training program based on Daniels' principles
     */
    public function generateProgram(array $params): array
    {
        $vdot = $this->calculateVDOT($params['race_time'], $params['race_distance']);
        $paces = $this->calculateTrainingPaces($vdot);

        $goalDistance = $params['goal_distance'];
        $goalRaceDate = Carbon::parse($params['goal_race_date']);
        $weeklyMileage = (float) $params['weekly_mileage'];
        $frequency = (int) $params['training_frequency'];

        // Calculate training duration (18-24 weeks)
        $weeksUntilRace = max(18, min(24, (int) ceil($goalRaceDate->diffInWeeks(Carbon::now()))));

        // Determine training phase distribution
        $phase1Weeks = max(4, (int) ($weeksUntilRace * 0.25)); // Foundation (25%)
        $phase2Weeks = max(4, (int) ($weeksUntilRace * 0.25)); // Early Quality (25%)
        $phase3Weeks = max(6, (int) ($weeksUntilRace * 0.40)); // Quality (40%)
        $phase4Weeks = max(2, (int) ($weeksUntilRace * 0.10)); // Tapering (10%)

        $sessions = [];
        $day = 1;

        // Phase 1: Foundation (Easy runs only)
        for ($week = 1; $week <= $phase1Weeks; $week++) {
            $weeklyKm = $weeklyMileage + ($week * ($weeklyMileage * 0.05)); // Gradual increase

            $daysPerWeek = min($frequency, 5);
            $kmPerDay = $weeklyKm / $daysPerWeek;

            for ($w = 1; $w <= 7; $w++) {
                if ($w <= $daysPerWeek) {
                    $sessions[] = [
                        'day' => $day++,
                        'week' => $week,
                        'type' => 'easy_run',
                        'distance' => round($kmPerDay, 1),
                        'duration' => $this->timeFromPace($kmPerDay, $paces['E']),
                        'description' => 'Easy run - Build aerobic base',
                    ];
                } else {
                    $sessions[] = [
                        'day' => $day++,
                        'week' => $week,
                        'type' => 'rest',
                        'description' => 'Rest day',
                    ];
                }
            }
        }

        // Phase 2: Early Quality (Introduce speed work)
        for ($w2 = 1; $w2 <= $phase2Weeks; $w2++) {
            $week = $phase1Weeks + $w2;
            $weeklyKm = $weeklyMileage * 1.1;

            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.2, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.2, $paces['E']), 'description' => 'Easy run'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];

            if ($goalDistance == '5k' || $goalDistance == '10k') {
                // More R pace for shorter distances
                $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'repetition', 'distance' => 5, 'duration' => $this->timeFromPace(5, $paces['R']), 'description' => 'Repetition: 8x 200m with recovery'];
            } else {
                $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.15, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.15, $paces['E']), 'description' => 'Easy run'];
            }

            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.2, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.2, $paces['E']), 'description' => 'Easy run'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.45, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.45, $paces['E']), 'description' => 'Long easy run'];
        }

        // Phase 3: Quality (Specific training)
        for ($w3 = 1; $w3 <= $phase3Weeks; $w3++) {
            $week = $phase1Weeks + $phase2Weeks + $w3;
            $weeklyKm = $weeklyMileage * 1.15;

            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.15, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.15, $paces['E']), 'description' => 'Easy run'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];

            if ($goalDistance == '5k' || $goalDistance == '10k') {
                // Interval focus for short distances
                $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'interval', 'distance' => 8, 'duration' => $this->timeFromPace(8, $paces['I']), 'description' => 'Interval: 5x 1000m at I pace'];
            } else {
                // Threshold focus for long distances
                $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'tempo', 'distance' => 10, 'duration' => $this->timeFromPace(10, $paces['T']), 'description' => 'Tempo run: 20 min at T pace'];
            }

            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'tempo', 'distance' => round($weeklyKm * 0.15, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.15, $paces['T']), 'description' => 'Tempo run'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.5, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.5, $paces['E']), 'description' => 'Long run'];
        }

        // Phase 4: Tapering
        for ($w4 = 1; $w4 <= $phase4Weeks; $w4++) {
            $week = $phase1Weeks + $phase2Weeks + $phase3Weeks + $w4;
            $weeklyKm = $weeklyMileage * (1 - ($w4 * 0.2)); // Reduce volume

            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.2, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.2, $paces['E']), 'description' => 'Easy run'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'tempo', 'distance' => round($weeklyKm * 0.3, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.3, $paces['T']), 'description' => 'Tempo run'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.2, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.2, $paces['E']), 'description' => 'Easy run'];
            $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Rest day'];

            if ($w4 < $phase4Weeks) {
                $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'easy_run', 'distance' => round($weeklyKm * 0.3, 1), 'duration' => $this->timeFromPace($weeklyKm * 0.3, $paces['E']), 'description' => 'Long run practice'];
            } else {
                $sessions[] = ['day' => $day++, 'week' => $week, 'type' => 'rest', 'description' => 'Race day - Good luck!'];
            }
        }

        return [
            'sessions' => $sessions,
            'duration_weeks' => $weeksUntilRace,
            'vdot' => $vdot,
            'training_paces' => $paces,
        ];
    }

    /**
     * Generate training program using provided VDOT and duration
     */
    public function generateProgramFromVDOT(float $vdot, array $params): array
    {
        $initialVdot = (float) ($params['initial_vdot'] ?? $vdot);
        $targetVdot = (float) ($params['target_vdot'] ?? $initialVdot);
        $maxDelta = (float) ($params['max_vdot_delta'] ?? 3.0);

        if ($targetVdot > $initialVdot + $maxDelta) {
            $targetVdot = $initialVdot + $maxDelta;
        }
        if ($targetVdot < $initialVdot) {
            $targetVdot = $initialVdot;
        }

        $paceProgression = array_key_exists('pace_progression', $params)
            ? (bool) $params['pace_progression']
            : true;

        $paces = $this->calculateTrainingPaces($initialVdot);

        // Format paces for descriptions
        $paceStr = [
            'E' => $this->formatPace($paces['E']).'/km',
            'M' => $this->formatPace($paces['M']).'/km',
            'T' => $this->formatPace($paces['T']).'/km',
            'I' => $this->formatPace($paces['I']).'/km',
            'R' => $this->formatPace($paces['R']).'/km',
        ];

        $goalDistance = $params['goal_distance'] ?? '10k';
        $weeklyMileage = (float) ($params['weekly_mileage'] ?? 20);
        $frequency = (int) ($params['training_frequency'] ?? 4);
        $durationWeeks = (int) max(6, min(16, (int) ($params['duration_weeks'] ?? 8)));

        // Phase Distribution (Daniels' Standard: 1:1:1:1 or adjusted for shorter plans)
        // For < 12 weeks, we prioritize Quality and specific Workouts
        $phase1Weeks = max(1, (int) ($durationWeeks * 0.20)); // Foundation
        $phase2Weeks = max(2, (int) ($durationWeeks * 0.25)); // Early Quality
        $phase3Weeks = max(2, (int) ($durationWeeks * 0.40)); // Quality (Peak)
        $phase4Weeks = max(1, $durationWeeks - ($phase1Weeks + $phase2Weeks + $phase3Weeks)); // Taper

        $sessions = [];
        $dayCounter = 1;

        // --- Helper to add session ---
        $vdotByWeek = [];
        $pacesByWeek = [];

        $getWeekVdot = function (int $week) use (&$vdotByWeek, $paceProgression, $initialVdot, $targetVdot, $phase1Weeks, $phase2Weeks, $phase3Weeks) {
            if (isset($vdotByWeek[$week])) {
                return $vdotByWeek[$week];
            }

            if (! $paceProgression || $targetVdot <= $initialVdot) {
                return $vdotByWeek[$week] = $initialVdot;
            }

            $delta = $targetVdot - $initialVdot;
            $phase1End = $phase1Weeks;
            $phase2End = $phase1Weeks + $phase2Weeks;
            $phase3End = $phase2End + $phase3Weeks;

            if ($week <= $phase1End) {
                return $vdotByWeek[$week] = $initialVdot;
            }

            if ($week <= $phase2End) {
                $t = ($week - $phase1End) / max(1, $phase2Weeks);
                return $vdotByWeek[$week] = $initialVdot + ($delta * 0.5 * $t);
            }

            if ($week <= $phase3End) {
                $t = ($week - $phase2End) / max(1, $phase3Weeks);
                return $vdotByWeek[$week] = ($initialVdot + ($delta * 0.5)) + ($delta * 0.5 * $t);
            }

            return $vdotByWeek[$week] = $targetVdot;
        };

        $getWeekPaces = function (int $week) use (&$pacesByWeek, $getWeekVdot) {
            if (isset($pacesByWeek[$week])) {
                return $pacesByWeek[$week];
            }
            $vdotW = (float) $getWeekVdot($week);
            return $pacesByWeek[$week] = $this->calculateTrainingPaces($vdotW);
        };

        $addSession = function ($type, $dist, $desc) use (&$sessions, &$dayCounter, $getWeekPaces) {
            $week = (int) ceil($dayCounter / 7);
            $pacesW = $getWeekPaces($week);
            $paceType = 'E';
            if ($type == 'interval') {
                $paceType = 'I';
            } elseif ($type == 'tempo' || $type == 'threshold') {
                $paceType = 'T';
            } elseif ($type == 'repetition') {
                $paceType = 'R';
            } elseif ($type == 'race') {
                $paceType = 'T';
            }

            // Calculate estimated duration based on mixed paces if description contains details,
            // but for simplicity we use the main pace type or Easy pace for mixed.
            $mainPace = $pacesW[$paceType] ?? $pacesW['E'];

            // If it's a mixed workout (e.g. Warmup + Tempo + Cooldown), average pace is slightly faster than E but slower than T
            // This is just an estimation for the total duration field
            if (strpos($desc, 'Warmup') !== false) {
                $mainPace = (($pacesW['E'] ?? $mainPace) + $mainPace) / 2;
            }

            $sessions[] = [
                'day' => $dayCounter++,
                'week' => $week,
                'type' => $type,
                'distance' => round($dist, 2),
                'duration' => $this->timeFromPace($dist, $mainPace),
                'target_pace' => $this->formatPace($mainPace).'/km',
                'description' => $desc,
            ];
        };

        $addRest = function () use (&$sessions, &$dayCounter) {
            $week = (int) ceil($dayCounter / 7);
            $sessions[] = [
                'day' => $dayCounter++,
                'week' => $week,
                'type' => 'rest',
                'distance' => 0,
                'duration' => '00:00:00',
                'target_pace' => null,
                'description' => 'Rest Day. Recover for the next session.'
            ];
        };

        // --- Phase 1: Foundation (Aerobic Base) ---
        for ($week = 1; $week <= $phase1Weeks; $week++) {
            $currentWeeklyKm = $weeklyMileage * (0.9 + ($week * 0.05)); // 95%, 100%...
            $longRunDist = min($currentWeeklyKm * 0.30, 25); // Max 30% or 25km
            $easyDist = ($currentWeeklyKm - $longRunDist) / ($frequency - 1);

            for ($d = 1; $d <= 7; $d++) {
                if ($d == 1) {
                    $addRest();
                } // Monday Rest
                elseif ($d == 3 && $frequency >= 4) {
                    $addSession('easy_run', $easyDist, "Easy Run @ {$paceStr['E']}. Focus on relaxed breathing.");
                } elseif ($d == 5 && $frequency >= 3) {
                    // Introduce some strides in late Phase 1
                    if ($week == $phase1Weeks) {
                        $addSession('easy_run', $easyDist, "Easy Run @ {$paceStr['E']} + 4x Strides (20s fast / 40s jog)");
                    } else {
                        $addSession('easy_run', $easyDist, "Easy Run @ {$paceStr['E']}");
                    }
                } elseif ($d == 7) {
                    $addSession('long_run', $longRunDist, "Long Run @ {$paceStr['E']}. Conversational pace.");
                } elseif ($frequency >= 5 && $d == 4) {
                    $addSession('easy_run', $easyDist * 0.8, "Recovery Run @ {$paceStr['E']}");
                } elseif ($d == 2 || $d == 6) { // Fill remaining days based on freq
                    if ($frequency >= 5 && $d == 2) {
                        $addSession('easy_run', $easyDist, "Easy Run @ {$paceStr['E']}");
                    } elseif ($frequency >= 6 && $d == 6) {
                        $addSession('easy_run', $easyDist * 0.8, "Shakeout Run @ {$paceStr['E']}");
                    } else {
                        $addRest();
                    }
                } else {
                    $addRest();
                }
            }
        }

        // --- Phase 2: Early Quality (Repetition / Threshold intro) ---
        for ($week = 1; $week <= $phase2Weeks; $week++) {
            $currentWeeklyKm = $weeklyMileage * 1.05;
            $longRunDist = $currentWeeklyKm * 0.25;

            // Quality Session 1 (Reps for speed economy or Tempo intro)
            $quality1Dist = 8;
            $q1Desc = '';

            if ($goalDistance == '5k' || $goalDistance == '10k') {
                $reps = ($week % 2 == 1) ? 8 : 10; // Alternate 8x200 or 10x200 (simplified)
                $q1Desc = "Warmup 3km E, {$reps}x200m @ {$paceStr['R']} (200m jog recovery), Cooldown 2km E";
                $quality1Dist = 3 + ($reps * 0.4) + 2;
            } else {
                // HM/FM: Cruise Intervals
                $reps = ($week % 2 == 1) ? 4 : 5;
                $q1Desc = "Warmup 3km E, {$reps}x 1km @ {$paceStr['T']} (1 min rest), Cooldown 2km E";
                $quality1Dist = 3 + $reps + 2;
            }

            $remainingKm = $currentWeeklyKm - $longRunDist - $quality1Dist;
            $easyRunsCount = $frequency - 2; // Long + Quality
            $easyDist = $easyRunsCount > 0 ? $remainingKm / $easyRunsCount : 0;

            for ($d = 1; $d <= 7; $d++) {
                if ($d == 1) {
                    $addRest();
                } elseif ($d == 3) {
                    $addSession($goalDistance == '5k' ? 'repetition' : 'threshold', $quality1Dist, $q1Desc);
                } elseif ($d == 7) {
                    $addSession('long_run', $longRunDist, "Long Run @ {$paceStr['E']}");
                } elseif ($d == 2 && $frequency >= 5) {
                    $addSession('easy_run', $easyDist, "Easy Run @ {$paceStr['E']}");
                } elseif ($d == 4 && $frequency >= 4) {
                    $addSession('easy_run', $easyDist, "Recovery Run @ {$paceStr['E']}");
                } elseif ($d == 5 && $frequency >= 3) {
                    $addSession('easy_run', $easyDist, "Easy Run @ {$paceStr['E']}");
                } elseif ($d == 6 && $frequency >= 6) {
                    $addSession('easy_run', $easyDist, "Shakeout Run @ {$paceStr['E']}");
                } else {
                    $addRest();
                }
            }
        }

        // --- Phase 3: Quality (Intervals / VO2max / Specificity) ---
        for ($week = 1; $week <= $phase3Weeks; $week++) {
            $currentWeeklyKm = $weeklyMileage * 1.1;
            $longRunDist = $currentWeeklyKm * 0.25;

            // Workout A: Intervals (VO2max)
            $workoutADist = 0;
            $workoutADesc = '';

            // 5x1000m or 4x1200m or 3x1600m
            $iDist = ($week % 2 == 1) ? 1.0 : 0.8;
            $reps = ($week % 2 == 1) ? 5 : 6;
            $workoutADesc = "Warmup 3km E, {$reps}x{$iDist}km @ {$paceStr['I']} (3 min jog), Cooldown 2km E";
            $workoutADist = 3 + ($reps * $iDist) + 2;

            // Workout B: Threshold (only for frequency >= 4)
            $workoutBDist = 0;
            $workoutBDesc = '';
            if ($frequency >= 4) {
                $tempoDuration = ($goalDistance == '5k') ? 20 : 30;
                $workoutBDesc = "Warmup 2km E, {$tempoDuration} mins @ {$paceStr['T']}, Cooldown 2km E";
                $workoutBDist = 2 + ($tempoDuration / 60 * (60 / $paces['T'])) + 2;
            }

            $remainingKm = $currentWeeklyKm - $longRunDist - $workoutADist - $workoutBDist;
            $easyRunsCount = $frequency - 2 - ($workoutBDist > 0 ? 1 : 0);
            $easyDist = $easyRunsCount > 0 ? max(3, $remainingKm / $easyRunsCount) : 0;

            for ($d = 1; $d <= 7; $d++) {
                if ($d == 1) {
                    $addRest();
                } elseif ($d == 3) {
                    $addSession('interval', $workoutADist, $workoutADesc);
                } elseif ($d == 5 && $workoutBDist > 0) {
                    $addSession('tempo', $workoutBDist, $workoutBDesc);
                } elseif ($d == 7) {
                    $desc = "Long Run @ {$paceStr['E']}";
                    if ($week >= $phase3Weeks - 1) {
                        $desc .= " (Last 3km @ {$paceStr['M']})";
                    } // Fast finish
                    $addSession('long_run', $longRunDist, $desc);
                } elseif ($d == 2 && $frequency >= 5) {
                    $addSession('easy_run', $easyDist, "Recovery Run @ {$paceStr['E']}");
                } elseif ($d == 4 && $frequency >= 4 && $workoutBDist == 0) {
                    $addSession('easy_run', $easyDist, "Easy Run @ {$paceStr['E']}");
                } elseif ($d == 6 && $frequency >= 6) {
                    $addSession('easy_run', $easyDist, "Shakeout Run @ {$paceStr['E']}");
                } else {
                    $addRest();
                } // Fill gaps
            }
        }

        // --- Phase 4: Tapering (Peaking) ---
        for ($week = 1; $week <= $phase4Weeks; $week++) {
            $taperFactor = ($week == $phase4Weeks) ? 0.4 : 0.7; // Last week 40%, previous 70%
            $currentWeeklyKm = $weeklyMileage * $taperFactor;

            $longRunDist = $currentWeeklyKm * 0.25;
            $qDist = 6;
            $qDesc = "Warmup 2km, 3x1km @ {$paceStr['T']} (1 min rest), Cooldown 1km";

            if ($week == $phase4Weeks) {
                // Race Week
                $qDist = 5;
                $qDesc = 'Shakeout 5km with 4x Strides. Race Ready!';
                $longRunDist = 0; // Replaced by race
            }

            $easyDist = ($currentWeeklyKm - $longRunDist - $qDist) / max(1, $frequency - 2);

            for ($d = 1; $d <= 7; $d++) {
                if ($week == $phase4Weeks && $d == 7) {
                    $addSession('race', $this->distanceToMeters($goalDistance) / 1000, "RACE DAY: {$goalDistance}! Go crush it! Target Pace: ".($goalDistance == '5k' ? $paceStr['I'] : $paceStr['T']));
                } elseif ($d == 1) {
                    $addRest();
                } elseif ($d == 3) {
                    $addSession('tempo', $qDist, $qDesc);
                } elseif ($d == 7 && $week != $phase4Weeks) {
                    $addSession('long_run', $longRunDist, "Taper Long Run @ {$paceStr['E']}");
                } else {
                    if ($easyDist > 1) {
                        $addSession('easy_run', $easyDist, "Easy Taper Run @ {$paceStr['E']}");
                    } else {
                        $addRest();
                    }
                }
            }
        }

        return [
            'sessions' => $sessions,
            'duration_weeks' => $durationWeeks,
            'vdot' => $initialVdot,
            'initial_vdot' => $initialVdot,
            'target_vdot' => $targetVdot,
            'training_paces' => $paces,
        ];
    }

    /**
     * Calculate time duration from distance and pace
     */
    private function timeFromPace(float $distanceKm, float $paceMinPerKm): string
    {
        $totalSeconds = round($distanceKm * $paceMinPerKm * 60);
        $hours = floor($totalSeconds / 3600);
        $minutes = floor(($totalSeconds % 3600) / 60);
        $seconds = $totalSeconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
    }
}
