<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ProgramEnrollment;
use App\Models\ProgramSessionTracking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class MobileProgramController extends BaseApiController
{
    private function active(Request $request): Builder
    {
        return ProgramEnrollment::where('runner_id', $request->user()->id)
            ->where('status', 'active')->whereNotNull('start_date')
            ->whereHas('program', fn ($q) => $q->where('is_active', true))
            ->with('program');
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => 'sometimes|in:active']);
        $plans = $this->active($request)->orderByDesc('start_date')->orderByDesc('id')->get();
        $rows = ProgramSessionTracking::whereIn('enrollment_id', $plans->modelKeys())
            ->get()->groupBy('enrollment_id');
        $today = today()->toDateString();

        return $this->successResponse([
            'today' => $today,
            'timezone' => config('app.timezone'),
            'enrollments' => $plans->map(fn ($plan) => $this->describe(
                $plan, $rows->get($plan->id, collect())->keyBy('session_day'), $today
            )),
        ]);
    }

    private function describe(ProgramEnrollment $plan, Collection $tracking, string $today): array
    {
        $program = $plan->program;
        $deleted = (array) ($plan->reschedule_history['deleted_session_days'] ?? []);
        $preview = $program->is_self_generated && $plan->payment_status !== 'paid';
        $freeWeeks = max(1, intdiv((int) ($program->duration_weeks ?? 12), 2));
        $rows = [];
        $locked = false;
        $sessions = $program->program_json['sessions'] ?? [];
        foreach (is_array($sessions) ? $sessions : [] as $s) {
            if (! is_array($s)) {
                continue;
            }
            $day = filter_var($s['day'] ?? null, FILTER_VALIDATE_INT);
            if (! $day || $day < 1 || isset($rows[$day]) || in_array($day, $deleted)) {
                continue;
            }
            $week = (int) ($s['week'] ?? (intdiv($day - 1, 7) + 1));
            if ($preview && $week > $freeWeeks) {
                $locked = true;
                continue;
            }

            $record = $tracking->get($day);
            $date = ($record?->rescheduled_date ?? $plan->start_date->copy()->addDays($day - 1))->toDateString();
            $type = strtolower(trim((string) ($s['type'] ?? $s['activity'] ?? 'run')));
            // Completion belongs to the runner, never to the shared program template.
            $status = $record?->status ?? 'pending';
            $excluded = ['cancelled', 'canceled', 'deleted'];
            if (in_array($status, $excluded, true) || in_array($s['status'] ?? null, $excluded, true)) {
                continue;
            }
            $counts = ! in_array($type, ['rest', 'rest_day', 'rest day', 'off', 'istirahat', 'race', 'race_day', 'race_event', 'custom_workout', 'strava'], true);
            $km = $s['distance_km'] ?? $s['distance'] ?? null;
            $blocks = [];
            foreach ((array) ($s['blocks'] ?? []) as $block) {
                if (is_string($block)) {
                    $blocks[] = $block;
                } elseif (is_array($block)) {
                    $text = implode(' · ', array_filter(array_intersect_key($block,
                        array_flip(['phase', 'title', 'duration', 'distance', 'pace', 'repeats', 'note', 'description'])
                    ), 'is_scalar'));
                    if ($text !== '') {
                        $blocks[] = $text;
                    }
                }
            }
            $rows[$day] = [
                'session_key' => "prog_{$plan->id}_d{$day}",
                'enrollment_id' => $plan->id,
                'tracking_id' => $record?->id,
                'scheduled_date' => $date,
                'type' => $type,
                'title' => $s['title'] ?? $s['session_name'] ?? $s['name'] ?? ucfirst(str_replace('_', ' ', $type)),
                'description' => $s['description'] ?? null,
                'blocks' => $blocks,
                'planned_km' => is_numeric($km) ? (float) $km : null,
                'actual_km' => null,
                'duration' => $s['duration'] ?? null,
                'target_pace' => $s['target_pace'] ?? $s['pace'] ?? null,
                'status' => $status,
                'completed_at' => $record?->completed_at?->toISOString(),
                'counts' => $counts,
                'can_complete' => $counts && $date <= $today && in_array($status, ['pending', 'started'], true),
            ];
        }

        $scheduled = collect($rows)->where('counts', true);
        $done = $scheduled->where('status', 'completed')->count();

        return [
            'id' => $plan->id,
            'title' => $program->title,
            'start_date' => $plan->start_date->toDateString(),
            'target_date' => $plan->target_race_date?->toDateString(),
            'target_distance' => $program->distance_target,
            'status' => $plan->status,
            'has_locked_sessions' => $locked,
            'progress' => [
                'completed' => $done, 'total' => $scheduled->count(),
                'percent' => $scheduled->isEmpty() ? null : (int) round(100 * $done / $scheduled->count()),
            ],
            'sessions' => collect($rows)->sortBy('scheduled_date')->values()->all(),
        ];
    }

    public function complete(Request $request, string $key): JsonResponse
    {
        $data = $request->validate(['rpe' => 'nullable|integer|between:1,10', 'notes' => 'nullable|string|max:500']);
        abort_unless(preg_match('/^prog_([1-9][0-9]{0,17})_d([1-9][0-9]{0,8})$/D', $key, $parts), 404);
        $day = (int) $parts[2];

        return DB::transaction(function () use ($request, $parts, $day, $key, $data) {
            $plan = $this->active($request)->lockForUpdate()->findOrFail((int) $parts[1]);
            $records = ProgramSessionTracking::where('enrollment_id', $plan->id)
                ->lockForUpdate()->get()->keyBy('session_day');
            $today = today()->toDateString();
            $summary = $this->describe($plan, $records, $today);
            $session = collect($summary['sessions'])->firstWhere('session_key', $key);
            abort_unless($session, 404);
            $record = $records->get($day);
            if ($record?->status !== 'completed') {
                abort_unless($session['can_complete'], 422, 'Sesi belum bisa diselesaikan.');
                $record ??= new ProgramSessionTracking(['enrollment_id' => $plan->id, 'session_day' => $day]);
                $record->fill(array_filter($data, fn ($v) => $v !== null));
                $record->status = 'completed';
                $record->completed_at = now();
                $record->save();
                $records->put($day, $record);
                $summary = $this->describe($plan, $records, $today);
            }

            return $this->successResponse([
                'session_key' => $key, 'status' => 'completed',
                'completed_at' => $record->completed_at?->toISOString(),
                'tracking_id' => $record->id, 'progress' => $summary['progress'],
            ]);
        }, 3);
    }
}
