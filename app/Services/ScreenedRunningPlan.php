<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Build from completed training, not the mileage implied by a race prediction.
 * Limits below are planning heuristics. Future weeks assume completion of prior weeks.
 */
final class ScreenedRunningPlan
{
    public function __construct(private ProgramBuilderService $builder) {}

    public function build(array $form, array $paces, array $assessment): array
    {
        $screen = $form['screening'];
        $start = CarbonImmutable::parse($form['start_date'])->startOfDay();
        $days = (int) $start->diffInDays(CarbonImmutable::parse($form['target_date'])) + 1;
        $weeks = (int) ceil($days / 7);
        $history = array_map('floatval', $screen['km']);
        $baseline = min(array_sum($history) / 4, ($history[2] + $history[3]) / 2);
        $returning = $history[3] == 0 || min($history) == 0 || $screen['usual_days'] < 3;
        $cautious = $returning || $screen['recovery'] === 'tired' || ($form['injury_history'] ?? 'none') !== 'none';
        $beginner = $form['runner_level'] === 'beginner';
        $byEffort = $screen['benchmark'] !== 'recent' || !empty($paces['is_run_walk']);
        $goal = $form['target_distance'];
        $limit = (float) $form['weekly_mileage'];
        $conservative = ($form['aggressiveness'] ?? '') === 'conservative';
        $longDay = $form['long_run_day'] === 'saturday' ? 6 : 7;
        $available = array_map('intval', $screen['days']);
        $frequency = min((int) $form['frequency'], $beginner ? 4 : 6, (int) $screen['usual_days'] + ($cautious ? 0 : 1));
        $easyPace = max(3.0, (float) $paces['E'], $byEffort ? 9.0 : 0);
        $longLimit = match ($goal) {
            '42k' => 32, '21k' => 22, '10k' => 18, default => 15,
        };
        $taperDays = match ($goal) {
            '42k' => 21, '21k' => 14, default => 7,
        };
        $foundation = in_array($assessment['feasibility'], ['INFEASIBLE', 'HIGH_RISK'], true) || $byEffort || $returning;
        $newToQuality = $screen['quality_experience'] === 'none';
        $gentle = $beginner || $cautious || $conservative || $newToQuality;
        $notes = [];
        if ($foundation) $notes[] = 'Blok fondasi. Evaluasi kebugaran sebelum mengejar waktu lomba atau tes maksimal.';
        if ($cautious) $notes[] = 'Beban awal dikurangi karena jeda, pemulihan, frekuensi rendah atau riwayat cedera.';
        if (!$foundation && $newToQuality) $notes[] = 'Belum terbiasa latihan cepat. Empat pekan pertama ringan, lalu tempo pendek bila sudah pulih.';
        if ($frequency < $form['frequency']) $notes[] = "Frekuensi dibatasi hingga {$frequency} hari lari sesuai kebiasaan dan level.";
        if ($byEffort) $notes[] = 'Gunakan tes bicara dan usaha ringan. Perbarui hasil tes sebelum memakai target pace.';
        $sessions = [];
        $runs = [];
        $peak = $longest = 0;
        $totalHard = $totalKm = 0;
        $base = min($limit, $baseline * ($cautious ? 0.8 : 1));
        $previousKey = -10;
        $qualitySessions = 0;
        $lastStrength = -10;
        $strengthType = $form['strength_type'] ?? 'bodyweight';
        if ($form['combine_plyometric'] ?? false) $strengthType = 'hybrid';
        if ($gentle || $foundation) {
            if (($form['include_strength'] ?? false) && $strengthType !== 'bodyweight') {
                $notes[] = 'Latihan kekuatan memakai beban tubuh untuk fase awal.';
            }
            $strengthType = 'bodyweight';
        }

        for ($w = 1; $w <= $weeks; $w++) {
            $first = 7 * ($w - 1);
            $remaining = $days - $first;
            $taper = $remaining <= $taperDays;
            $cutback = !$taper && $w % 4 === 0;
            if ($w > 1 && !$taper && !$cutback && $w % 4 !== 1) {
                $base = min($limit, $base * (($cautious || $conservative) ? 1.03 : 1.06));
            }
            $phase = $taper ? 'Taper' : ($w <= max(2, floor($weeks * 0.3)) ? 'Base' : ($w <= $weeks * 0.7 ? 'Build' : 'Peak'));
            $factor = match (true) {
                $cutback => 0.8,
                !$taper => 1,
                $remaining <= 7 => 0.5,
                $remaining <= 14 => 0.65,
                default => 0.8,
            };
            $budget = $base * $factor;
            $count = min($frequency, (int) $screen['usual_days'] + ($w > 2 ? 1 : 0));
            $slots = $this->slots($start->addDays($first), $available, $longDay, $count);
            $weekKm = $hardKm = 0;
            $qualityDone = false;
            $longShare = match (true) {
                $count <= 2 => 0.50,
                $count === 3 => 0.38,
                $goal === '42k' => 0.34,
                default => 0.30,
            };
            $ordinary = $budget * (1 - $longShare) / max(1, $count - 1);
            $longIndex = array_search($longDay, $slots, true);
            $strengthDone = false;
            for ($i = 0; $i < min(7, $remaining); $i++) {
                $index = $first + $i;
                $date = $start->addDays($index);
                $until = $days - $index - 1;
                $inTaper = $until < $taperDays;
                $session = [
                    'day' => $index + 1, 'date' => $date->toDateString(), 'week' => $w, 'phase' => $inTaper ? 'Taper' : $phase,
                    'is_deload' => $cutback, 'load_screened' => true, 'type' => 'rest', 'workout_name' => 'Istirahat',
                    'description' => 'Pulihkan tenaga. Tidak perlu mengganti kilometer yang terlewat.',
                    'duration' => null, 'distance' => 0, 'target_pace' => null, 'quality_km' => 0,
                ];
                $gap = min(abs($i - $longIndex), 7 - abs($i - $longIndex));
                if ($until === 0) {
                    $session['workout_name'] = $foundation ? 'Evaluasi fondasi' : 'Hari target';
                    $session['description'] = 'Tinjau kesiapan dan kondisi hari ini. Jarak lomba tidak ditambahkan ke beban latihan.';
                } elseif ($until > 1 && isset($slots[$i])) {
                    $long = $gap === 0 && $until >= $taperDays;
                    $recent = array_filter($runs, fn ($day) => $index - $day <= 30, ARRAY_FILTER_USE_KEY);
                    $reference = max($index < 30 ? (float) $screen['longest'] : 0, $recent ? max($recent) : 0);
                    $minutes = $long ? $screen['long_minutes'] : $screen['minutes'];
                    $km = min($long ? $budget * $longShare : $ordinary, $budget - $weekKm,
                        $minutes / $easyPace, $longLimit, $reference * ($w === 1 ? 1 : 1.08));
                    if (!$taper && $until < $taperDays) $km *= 0.75;
                    if ($until <= 3) $km = min($km, 25 / $easyPace);
                    $km = floor($km * 10) / 10;
                    if ($km * $easyPace >= 10) {
                        $runs[$index] = $km;
                        $weekKm += $km;
                        $longest = max($km, $longest);
                        $quality = !$foundation && !$qualityDone && !$cutback && $phase !== 'Base'
                            && $gap >= 2 && $index - $previousKey >= 2 && $index - $lastStrength >= 2
                            && $until >= 4 && $km >= 5 && $count >= 3
                            && (!$gentle || $w > 4) && ($until >= 7 || $qualitySessions > 0);
                        $session['distance'] = $km;
                        $session['minutes_limit'] = (int) $minutes;
                        $session['easy_pace'] = $easyPace;
                        $session['effort_only'] = $byEffort;
                        $session['type'] = $long ? 'long_run' : 'easy_run';
                        $session['workout_name'] = $long ? 'Lari panjang' : ($byEffort ? 'Lari santai / jalan' : 'Lari ringan');
                        $session['description'] = ($long ? 'Bangun ketahanan tanpa finis cepat.' : 'Bangun kapasitas aerobik.')
                            .' Usaha 2-3/10, bisa bicara dalam kalimat penuh. Jalan bila perlu. Berhenti saat batas waktu tercapai.';
                        $session['target_pace'] = $byEffort ? 'Usaha 2-3/10' : $this->builder->formatPace($easyPace);
                        $session['duration'] = $this->builder->calculateDuration($km, $easyPace);
                        if ($quality) {
                            $this->quality($session, $paces, $goal, $gentle, $inTaper, $qualitySessions);
                            $qualitySessions++;
                            $hardKm = $session['quality_km'];
                            $qualityDone = true;
                        }
                        if ($long || $quality) $previousKey = $index;
                    }
                } elseif (($form['include_strength'] ?? false) && !$strengthDone && !$taper && !$cutback
                    && in_array($date->dayOfWeekIso, $available, true) && $count <= 5 && $gap >= 2
                    && $index - $previousKey >= 2 && $index - $lastStrength >= 5 && $screen['minutes'] >= 30
                    && (!$cautious || $w > 1) && $until > $taperDays) {
                    $session['type'] = 'strength';
                    $session['workout_name'] = 'Kekuatan';
                    $session['duration'] = '00:30:00';
                    $session['description'] = 'Batasi 30 menit, hentikan sebelum gagal repetisi. '
                        .$this->builder->getStrengthDescription($strengthType, $phase, $form['injury_history'] ?? 'none');
                    $strengthDone = true;
                    $lastStrength = $index;
                }
                $sessions[] = $session;
            }
            $peak = max($peak, $weekKm);
            $totalHard += $hardKm;
            $totalKm += $weekKm;
        }
        if ($peak < $limit * 0.95) $notes[] = 'Puncak lebih rendah dari permintaan. Batas waktu, progresi dan pemulihan didahulukan.';
        if ($peak < ($assessment['min_required_peak_mileage'] ?? 0)) $notes[] = 'Volume aktual di bawah estimasi kebutuhan target. Tinjau ulang jarak, waktu lomba atau tanggal bersama pelatih.';
        if (($form['include_strength'] ?? false) && $lastStrength < 0) $notes[] = 'Tidak cukup slot untuk latihan kekuatan dengan jeda pemulihan.';
        return [
            'sessions' => $sessions,
            'coaching' => [
                'baseline' => round($baseline, 1), 'peak' => round($peak, 1), 'longest' => $longest,
                'quality_km' => round($totalHard, 1), 'total_km' => round($totalKm, 1),
                'effort_only' => $byEffort, 'notes' => $notes,
            ],
        ];
    }

    /** Preserve the original load ceiling when a later calendar check-in changes pace. */
    public function adaptSession(array $session, array $paces, float $factor, bool $fatigued): array
    {
        if (($session['distance'] ?? 0) <= 0) return $session;

        $pace = $session['effort_only'] ? $session['easy_pace'] : max($session['easy_pace'], $paces['E']);
        $distance = min($session['distance'] * min(1, $factor), $session['minutes_limit'] / $pace);
        $distance = floor($distance * 10 + 0.00001) / 10;
        if ($distance < $session['distance'] || $fatigued) {
            $session['type'] = 'easy_run';
            $session['workout_name'] = 'Lari ringan';
            $session['target_pace'] = 'Usaha 2-3/10';
            $session['effort_only'] = true;
            $session['quality_km'] = 0;
            unset($session['repetitions'], $session['rep_metres']);
            $session['description'] = 'Pemulihan. Jaga usaha ringan dan hentikan bila timbul nyeri.';
            if ($distance * $pace < 10) {
                $session['type'] = 'rest';
                $session['workout_name'] = 'Istirahat';
                $session['description'] = 'Pulihkan tenaga tanpa mengejar jarak.';
                $session['target_pace'] = null;
                $distance = 0;
            }
        }
        $session['distance'] = $distance;
        $session['duration'] = $distance > 0 ? $this->builder->calculateDuration($distance, $pace) : null;

        return $session;
    }

    /** Anchor the preferred long run and spread other runs across available days. */
    private function slots(CarbonImmutable $start, array $available, int $longDay, int $count): array
    {
        $options = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->addDays($i)->dayOfWeekIso;
            if (in_array($day, $available, true)) $options[$i] = $day;
        }
        $index = array_search($longDay, $options, true);
        $selected = [$index => $longDay];
        while (count($selected) < $count) {
            $scores = [];
            foreach (array_diff_key($options, $selected) as $i => $day) {
                $gaps = array_map(fn ($j) => min(abs($i - $j), 7 - abs($i - $j)), array_keys($selected));
                // Prefer the largest gap, then avoid sandwiching another run or running after the long day.
                $adjacent = count(array_keys($gaps, 1, true));
                $afterLong = $i === ($index + 1) % 7;
                $beforeLong = $i === ($index + 6) % 7;
                $scores[$i] = 100 * min($gaps) - 10 * $adjacent - 2 * $afterLong - $beforeLong;
            }
            arsort($scores);
            $next = array_key_first($scores);
            $selected[$next] = $options[$next];
        }
        return $selected;
    }

    private function quality(array &$session, array $paces, string $goal, bool $gentle, bool $taper, int $previous): void
    {
        $speed = !$gentle && $previous > 0 && $session['phase'] === 'Peak' && in_array($goal, ['5k', 'cooper12'], true);
        $marathon = !$gentle && $goal === '42k' && $session['phase'] !== 'Build';
        $unit = $speed ? 0.4 : ($marathon ? 1 : 0.6);
        $cap = $taper ? 2 : min($gentle ? 3 : 6, 2 + $previous);
        $reps = (int) min($cap, floor(($session['distance'] - 3) / ($unit + 0.2)));
        $work = round($unit * $reps, 1);
        $cool = round($session['distance'] - 1.5 - $work - ($reps - 1) * 0.2, 1);
        $session['type'] = $speed ? 'interval' : ($marathon ? 'marathon_pace' : 'threshold');
        $session['workout_name'] = $speed ? 'Interval' : ($marathon ? 'Pace maraton' : 'Tempo terkendali');
        $session['quality_km'] = $work;
        $session['repetitions'] = $reps;
        $session['rep_metres'] = (int) ($unit * 1000);
        $session['target_pace'] = $this->builder->formatPace($paces[$speed ? 'I' : ($marathon ? 'M' : 'T')]);
        $purpose = $speed ? 'Latih kecepatan aerobik, usaha 8/10.' : ($marathon ? 'Latih ritme lomba, usaha 5-6/10.' : 'Latih ambang, usaha 6-7/10.');
        $session['description'] = "{$purpose} Pemanasan 1,5 km ringan. {$reps} x ".($unit * 1000)
            ." m, jog 200 m di antara repetisi. Pendinginan {$cool} km ringan. Pace hanya untuk repetisi. Ganti dengan lari ringan bila belum pulih.";
    }
}
