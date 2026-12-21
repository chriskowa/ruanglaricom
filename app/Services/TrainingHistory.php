<?php

namespace App\Services;

use App\Models\StravaActivity;
use App\Models\User;
use Illuminate\Support\Carbon;

final class TrainingHistory
{
    public function forRunner(User $user): array
    {
        $connected = ! empty($user->strava_access_token);
        $base = [
            'connected' => $connected,
            'has_data' => false,
            'runs_count' => 0,
            'suggest_comeback' => $connected,
        ];

        $since = Carbon::now()->subDays(35)->startOfDay();
        $activities = StravaActivity::query()
            ->where('user_id', $user->id)
            ->where('start_date', '>=', $since)
            ->where('distance_m', '>', 0)
            ->get(['start_date', 'distance_m', 'moving_time_s', 'average_speed', 'type'])
            ->filter(fn ($a) => stripos((string) $a->type, 'run') !== false && $a->start_date !== null)
            ->values();

        if ($activities->isEmpty()) {
            return $base;
        }

        $now = Carbon::now();
        $startOfThisWeek = $now->copy()->startOfWeek()->startOfDay();

        // Bucket 4 complete weeks (Mon-Sun) before current week
        $weekKm = [0.0, 0.0, 0.0, 0.0];
        $weekDates = [[], [], [], []];
        foreach ($activities as $act) {
            $dt = $act->start_date->copy()->setTimezone(config('app.timezone'));
            if ($dt->lt($startOfThisWeek)) {
                $diffWeeks = (int) $dt->copy()->startOfWeek()->diffInWeeks($startOfThisWeek) - 1;
                if ($diffWeeks >= 0 && $diffWeeks <= 3) {
                    $idx = 3 - $diffWeeks;
                    $weekKm[$idx] += ((float) $act->distance_m) / 1000.0;
                    $weekDates[$idx][$dt->toDateString()] = true;
                }
            }
        }

        // Fallback to rolling 4x7 days if user only has runs in current week
        if (array_sum($weekKm) <= 0.0) {
            $weekKm = [0.0, 0.0, 0.0, 0.0];
            $weekDates = [[], [], [], []];
            foreach ($activities as $act) {
                $dt = $act->start_date->copy()->setTimezone(config('app.timezone'));
                $daysAgo = (int) $dt->diffInDays($now);
                if ($daysAgo >= 0 && $daysAgo < 28) {
                    $idx = 3 - (int) floor($daysAgo / 7);
                    $weekKm[$idx] += ((float) $act->distance_m) / 1000.0;
                    $weekDates[$idx][$dt->toDateString()] = true;
                }
            }
        }

        $weekKm = array_map(fn ($v) => round(min(300.0, max(0.0, $v)), 1), $weekKm);
        $last30 = $activities->filter(fn ($a) => $a->start_date->gte($now->copy()->subDays(30)));
        if ($last30->isEmpty()) {
            $last30 = $activities;
        }

        $longestKm = round(min(100.0, max(1.0, ((float) $last30->max('distance_m')) / 1000.0)), 1);

        $activeWeeks = max(1, count(array_filter($weekDates, fn ($d) => count($d) > 0)));
        $totalRunDays = array_sum(array_map('count', $weekDates));
        $usualDays = (int) max(1, min(7, round($totalRunDays / $activeWeeks)));

        $durationsMin = $last30
            ->pluck('moving_time_s')
            ->filter(fn ($s) => (int) $s > 0)
            ->map(fn ($s) => (int) round(((int) $s) / 60))
            ->sort()
            ->values();

        $avgMinutes = $durationsMin->isNotEmpty()
            ? (int) $durationsMin->get((int) floor($durationsMin->count() / 2))
            : 45;
        $minutes = max(15, min(180, $avgMinutes));
        $longMinutes = $durationsMin->isNotEmpty()
            ? max($minutes, min(240, max(20, (int) $durationsMin->last())))
            : max($minutes, 75);

        // Most frequent ISO weekdays (1=Mon..7=Sun)
        $weekdayCounts = array_fill(1, 7, 0);
        foreach ($last30 as $act) {
            $isoDay = (int) $act->start_date->copy()->setTimezone(config('app.timezone'))->dayOfWeekIso;
            if ($isoDay >= 1 && $isoDay <= 7) {
                $weekdayCounts[$isoDay]++;
            }
        }
        arsort($weekdayCounts);
        $pickedDays = array_keys(array_filter($weekdayCounts, fn ($c) => $c > 0));
        $defaultOrder = [2, 4, 6, 7, 1, 3, 5];
        foreach ($defaultOrder as $d) {
            if (count($pickedDays) >= max($usualDays, 3)) {
                break;
            }
            if (! in_array($d, $pickedDays, true)) {
                $pickedDays[] = $d;
            }
        }
        if (! in_array(7, $pickedDays, true) && ! in_array(6, $pickedDays, true)) {
            $pickedDays[] = 7;
        }
        sort($pickedDays);
        $longRunDay = in_array(7, $pickedDays, true) ? 'sunday' : (in_array(6, $pickedDays, true) ? 'saturday' : 'sunday');

        // Activity count and mean speed cannot establish tolerance for hard workouts.
        $avg4 = array_sum($weekKm) / 4.0;
        $avg2 = ($weekKm[2] + $weekKm[3]) / 2.0;
        $baseKm = min($avg4, $avg2);
        $suggestedPeak = $baseKm > 0 ? max(10, min(160, (int) round($baseKm * 1.25))) : null;

        $suggestComeback = $connected && ($last30->count() <= 2 || array_sum($weekKm) < 5.0);

        return [
            'connected' => $connected,
            'has_data' => array_sum($weekKm) > 0,
            'runs_count' => $last30->count(),
            'suggest_comeback' => $suggestComeback,
            'km' => $weekKm,
            'usual_days' => $usualDays,
            'longest' => $longestKm,
            'minutes' => $minutes,
            'long_minutes' => $longMinutes,
            'days' => array_values($pickedDays),
            'long_run_day' => $longRunDay,
            'benchmark' => $last30->count() >= 4 ? 'recent' : 'old',
            'quality_experience' => null,
            'suggested_weekly_mileage' => $suggestedPeak,
        ];
    }
}
