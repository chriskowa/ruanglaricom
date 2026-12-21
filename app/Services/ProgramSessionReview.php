<?php

namespace App\Services;

use App\Models\ProgramEnrollment;
use App\Models\ProgramSessionTracking;
use App\Models\StravaActivity;
use Carbon\Carbon;

final class ProgramSessionReview
{
    public static function isTraining(array $session, array $deletedDays = []): bool
    {
        $day = (int) ($session['day'] ?? 0);
        $type = strtolower(trim($session['type'] ?? ''));
        return $day > 0 && !in_array($day, $deletedDays)
            && !in_array($type, ['rest', 'rest_day', 'rest day', 'istirahat', 'race_day'], true);
    }

    public static function progress(?Carbon $start, int $durationWeeks, Carbon $today): array
    {
        $weeks = max(1, $durationWeeks);
        if (!$start || $start->gt($today)) return [0, 0];
        $elapsed = (int) $start->copy()->startOfDay()->diffInDays($today->copy()->startOfDay(), false);

        return [min($weeks, intdiv($elapsed, 7) + 1), min(100, (int) round(100 * ($elapsed + 1) / ($weeks * 7)))];
    }

    public static function reportPeriod(ProgramEnrollment $enrollment, int $week): array
    {
        if (!$enrollment->start_date) {
            throw \Illuminate\Validation\ValidationException::withMessages(['week_number' => 'Tanggal mulai program belum tersedia.']);
        }
        $start = $enrollment->start_date->copy()->startOfDay()->addWeeks($week - 1);
        $last = $enrollment->end_date?->copy()->endOfDay()
            ?? $enrollment->start_date->copy()->addWeeks(max(1, (int) $enrollment->program->duration_weeks))->subDay()->endOfDay();
        if ($start->gt($last) || $start->isFuture()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['week_number' => 'Pilih pekan yang sudah dimulai dalam program ini.']);
        }

        return [$start, $start->copy()->addDays(6)->endOfDay()->min($last)->min(now())];
    }

    /** Date and distance suggest a match. Only a person can confirm the prescribed workout. */
    public function linkRuns(int $runnerId, Carbon $from, Carbon $to): int
    {
        $runs = StravaActivity::where('user_id', $runnerId)
            ->whereBetween('start_date', [$from->copy()->subDay(), $to->copy()->addDay()])
            ->get()->filter(fn ($act) => in_array(strtolower($act->type ?? ''), ['run', 'virtualrun', 'trailrun', 'treadmill'], true)
                && $act->local_start_date?->betweenIncluded($from, $to))
            ->groupBy(fn ($act) => $act->local_start_date->toDateString());
        if ($runs->isEmpty()) return 0;

        $enrollments = ProgramEnrollment::where('runner_id', $runnerId)->where('status', 'active')
            ->with('program')->get();
        $tracking = ProgramSessionTracking::whereIn('enrollment_id', $enrollments->modelKeys())
            ->get()->keyBy(fn ($row) => $row->enrollment_id.':'.$row->session_day);
        $used = $tracking->pluck('strava_link')->filter()->flip();
        $byDate = [];
        foreach ($enrollments as $enrollment) {
            if (!$enrollment->start_date) continue;
            $deleted = $enrollment->reschedule_history['deleted_session_days'] ?? [];
            foreach ($enrollment->program?->program_json['sessions'] ?? [] as $session) {
                if (!self::isTraining($session, $deleted)) continue;
                $day = (int) $session['day'];
                $row = $tracking->get($enrollment->id.':'.$day);
                $date = $row?->rescheduled_date
                    ? Carbon::parse($row->rescheduled_date)
                    : $enrollment->start_date->copy()->addDays($day - 1);
                $byDate[$date->toDateString()][] = [$enrollment->id, $session];
            }
        }

        $linked = 0;
        foreach ($runs as $date => $activities) {
            if ($activities->count() !== 1 || count($byDate[$date] ?? []) !== 1) continue;
            [$id, $session] = $byDate[$date][0];
            $run = $activities->first();
            $metres = (float) ($session['distance'] ?? 0) * 1000;
            if ($metres <= 0 || abs($run->distance_m - $metres) > $metres * 0.15 || $used->has($run->strava_url)) continue;
            if (!in_array($session['type'] ?? '', ['easy_run', 'easy', 'recovery_run', 'long_run', 'tempo', 'tempo_run', 'threshold', 'interval', 'repetition', 'progression', 'hill', 'marathon_pace'], true)) continue;

            $row = ProgramSessionTracking::firstOrCreate([
                'enrollment_id' => $id,
                'session_day' => $session['day'],
            ], ['status' => 'pending']);
            if ($row->strava_link || !in_array($row->status, ['pending', 'started', 'completed', null], true)) continue;
            $row->update(['strava_link' => $run->strava_url]);
            $linked++;
        }

        return $linked;
    }
}
