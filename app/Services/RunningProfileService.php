<?php

namespace App\Services;

use App\Models\StravaActivity;
use App\Models\User;
use Carbon\Carbon;

class RunningProfileService
{
    public function getProfile(User $user): array
    {
        $daniels = app(DanielsRunningService::class);

        $pbs = [
            '5k' => $user->pb_5k,
            '10k' => $user->pb_10k,
            '21k' => $user->pb_hm,
            '42k' => $user->pb_fm,
        ];

        $bestVdot = null;
        $vdotSource = null;
        $vdotSourceLabels = [
            '5k' => 'PB 5K',
            '10k' => 'PB 10K',
            '21k' => 'PB Half Marathon',
            '42k' => 'PB Marathon',
            'cooper12' => 'Tes Cooper 12 menit',
            'balke15' => 'Tes Balke 15 menit',
        ];
        foreach ($pbs as $dist => $time) {
            if (! $time) {
                continue;
            }
            try {
                $vdot = $daniels->calculateVDOT($time, $dist);
                if ($bestVdot === null || $vdot > $bestVdot) {
                    $bestVdot = $vdot;
                    $vdotSource = $vdotSourceLabels[$dist] . ' (' . $time . ')';
                }
            } catch (\Throwable $e) {
                continue;
            }
        }
        foreach (['cooper12' => $user->pb_cooper, 'balke15' => $user->pb_balke] as $testKey => $meters) {
            if (! $meters || (float) $meters <= 0) {
                continue;
            }
            try {
                $vdot = $daniels->calculateVDOT((string) $meters, $testKey);
                if ($bestVdot === null || $vdot > $bestVdot) {
                    $bestVdot = $vdot;
                    $vdotSource = $vdotSourceLabels[$testKey] . ' (' . (int) $meters . ' m)';
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        $vdotPaces = $bestVdot ? $daniels->calculateTrainingPaces($bestVdot) : null;
        $customPacesRaw = $user->custom_training_paces;

        $paces = $vdotPaces;
        $isCustomPaces = false;

        if (is_array($customPacesRaw) && !empty($customPacesRaw)) {
            if (!$paces) {
                $paces = [];
            }
            foreach (['E', 'LT1', 'M', 'T', 'LT2', 'I', 'R', 'E_low', 'E_high'] as $type) {
                if (!empty($customPacesRaw[$type])) {
                    $val = $customPacesRaw[$type];
                    if (is_string($val) && str_contains($val, ':')) {
                        $parts = explode(':', $val);
                        $val = ((float)$parts[0]) + (((float)($parts[1] ?? 0)) / 60);
                    }
                    $paces[$type] = round((float)$val, 4);
                    $isCustomPaces = true;
                }
            }

            if (!empty($paces['E']) && (empty($paces['E_low']) || empty($paces['E_high']))) {
                $paces['E_high'] = round($paces['E'] * (0.70 / 0.72), 4);
                $paces['E_low'] = round($paces['E'] * (0.70 / 0.66), 4);
            }

            if (!empty($paces['T']) && empty($paces['LT2'])) {
                $paces['LT2'] = $paces['T'];
            }
            if (empty($paces['LT1']) && !empty($paces['E']) && !empty($paces['M'])) {
                $paces['LT1'] = round(($paces['E'] + $paces['M']) / 2, 4);
            }
        }

        $equivalent = $bestVdot ? $daniels->calculateEquivalentRaceTimes($bestVdot) : null;
        $trackTimes = $paces ? $daniels->calculateTrackTimesFromPaces($paces) : ($bestVdot ? $daniels->calculateTrackTimes($bestVdot) : null);
        $zonePaces = $paces ?: $daniels->calculateTrainingPaces($bestVdot ?: ($user->vdot ?: 35.0));

        return [
            'name' => $user->name,
            'pb' => [
                '5k' => $pbs['5k'],
                '10k' => $pbs['10k'],
                'hm' => $pbs['21k'],
                'fm' => $pbs['42k'],
                'cooper' => $user->pb_cooper,
                'balke' => $user->pb_balke,
            ],
            'vdot' => $bestVdot,
            'vdot_source' => $vdotSource,
            'vo2max' => $bestVdot, // Approximation aligned with VDOT scale
            'weekly_km_target' => $user->weekly_km_target,
            'paces' => $paces,
            'is_custom_paces' => $isCustomPaces,
            'custom_paces_raw' => $customPacesRaw,
            'equivalent_race_times' => $equivalent,
            'track_times' => $trackTimes,
            'weekly_strava_zones' => $this->calculateWeeklyStravaZones($user, $zonePaces),
        ];
    }

    public function calculateWeeklyStravaZones(User $user, array $paces): array
    {
        $startOfWeek = Carbon::now()->startOfWeek()->startOfDay();
        $endOfWeek = Carbon::now()->endOfWeek()->endOfDay();

        $activities = StravaActivity::query()
            ->where('user_id', $user->id)
            ->whereNotNull('start_date')
            ->whereBetween('start_date', [$startOfWeek, $endOfWeek])
            ->select(['distance_m', 'moving_time_s', 'type'])
            ->get();

        $runTypes = ['run', 'virtualrun', 'trailrun', 'treadmill'];
        $ePace = (float) ($paces['E'] ?? 6.0);
        $mPace = (float) ($paces['M'] ?? ($ePace * 0.85));
        $lt1Pace = (float) ($paces['LT1'] ?? (($ePace + $mPace) / 2));
        $tPace = (float) ($paces['T'] ?? $paces['LT2'] ?? 5.0);
        $iPace = (float) ($paces['I'] ?? ($tPace * 0.92));

        $easyKm = 0.0;
        $moderateKm = 0.0;
        $tempoKm = 0.0;
        $speedKm = 0.0;
        $runsCount = 0;

        foreach ($activities as $act) {
            $type = strtolower((string) ($act->type ?? ''));
            if (! in_array($type, $runTypes, true)) {
                continue;
            }
            $distKm = ((float) $act->distance_m) / 1000;
            $movingMin = ((float) $act->moving_time_s) / 60;
            if ($distKm <= 0) {
                continue;
            }

            $runsCount++;
            $pace = $movingMin / $distKm;

            if ($pace > 0 && $pace <= ($iPace + 0.12)) {
                $speedKm += $distKm;
            } elseif ($pace > 0 && $pace <= ($tPace + 0.10)) {
                $tempoKm += $distKm;
            } elseif ($pace > 0 && $pace < $lt1Pace) {
                $moderateKm += $distKm;
            } else {
                $easyKm += $distKm;
            }
        }

        $totalKm = $easyKm + $moderateKm + $tempoKm + $speedKm;
        $easyPct = $totalKm > 0 ? (int) round(($easyKm / $totalKm) * 100) : 0;
        $moderatePct = $totalKm > 0 ? (int) round(($moderateKm / $totalKm) * 100) : 0;
        $tempoPct = $totalKm > 0 ? (int) round(($tempoKm / $totalKm) * 100) : 0;
        $speedPct = $totalKm > 0 ? max(0, 100 - $easyPct - $moderatePct - $tempoPct) : 0;

        return [
            'runs_count' => $runsCount,
            'total_km' => round($totalKm, 1),
            'easy_km' => round($easyKm, 1),
            'moderate_km' => round($moderateKm, 1),
            'tempo_km' => round($tempoKm, 1),
            'speed_km' => round($speedKm, 1),
            'easy_pct' => $easyPct,
            'moderate_pct' => $moderatePct,
            'tempo_pct' => $tempoPct,
            'speed_pct' => $speedPct,
        ];
    }
}
