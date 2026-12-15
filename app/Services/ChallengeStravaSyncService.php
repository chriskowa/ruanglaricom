<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\ChallengeClueSubmission;
use App\Models\ChallengeParticipant;
use App\Models\StravaActivity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChallengeStravaSyncService
{
    public const RUN_ACTIVITY_TYPES = ['Run', 'TrailRun', 'VirtualRun'];

    public function __construct(
        protected StravaApiService $stravaApi,
        protected ChallengeDepositService $depositService
    ) {}

    /**
     * Pull activities from Strava API into existing strava_activities table using batch upsert.
     */
    public function syncUserActivitiesFromStrava(User $user, Carbon $after, ?Carbon $before = null): int
    {
        $accessToken = $this->stravaApi->getValidAccessToken($user);
        if (! $accessToken || str_contains($accessToken, 'dummy')) {
            return 0;
        }

        $afterEpoch = $after->copy()->subHours(6)->timestamp;
        $beforeEpoch = $before ? $before->copy()->addHours(12)->timestamp : null;
        $rows = [];
        $now = now();

        for ($page = 1; $page <= 4; $page++) {
            $query = [
                'after' => $afterEpoch,
                'per_page' => 50,
                'page' => $page,
            ];
            if ($beforeEpoch) {
                $query['before'] = $beforeEpoch;
            }

            try {
                $res = Http::timeout(12)
                    ->withoutVerifying()
                    ->withToken($accessToken)
                    ->get('https://www.strava.com/api/v3/athlete/activities', $query);
            } catch (\Throwable $e) {
                Log::warning('Strava activity sync request failed', [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
                break;
            }

            if (! $res->successful()) {
                Log::warning('Strava activity sync non-200', [
                    'user_id' => $user->id,
                    'status' => $res->status(),
                ]);
                break;
            }

            $items = $res->json();
            if (! is_array($items) || count($items) === 0) {
                break;
            }

            foreach ($items as $item) {
                $activityId = (int) data_get($item, 'id', 0);
                if ($activityId <= 0) {
                    continue;
                }

                $startDate = StravaApiService::parseActivityStartDate($item)
                    ?: (data_get($item, 'start_date') ? Carbon::parse(data_get($item, 'start_date')) : null);

                $rows[] = [
                    'user_id' => $user->id,
                    'strava_activity_id' => $activityId,
                    'name' => mb_substr((string) data_get($item, 'name', 'Run'), 0, 255),
                    'type' => (string) (data_get($item, 'sport_type') ?: data_get($item, 'type', 'Run')),
                    'start_date' => $startDate?->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                    'distance_m' => max(0, (int) round((float) data_get($item, 'distance', 0))),
                    'moving_time_s' => max(0, (int) data_get($item, 'moving_time', 0)),
                    'elapsed_time_s' => max(0, (int) data_get($item, 'elapsed_time', 0)),
                    'average_speed' => (float) data_get($item, 'average_speed', 0),
                    'total_elevation_gain' => (float) data_get($item, 'total_elevation_gain', 0),
                    'raw' => json_encode($item),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (count($items) < 50) {
                break;
            }
        }

        if (empty($rows)) {
            return 0;
        }

        StravaActivity::upsert(
            $rows,
            ['strava_activity_id'],
            ['name', 'type', 'start_date', 'distance_m', 'moving_time_s', 'elapsed_time_s', 'average_speed', 'total_elevation_gain', 'raw', 'updated_at']
        );

        return count($rows);
    }

    /**
     * Return runner's own Strava running activities during a challenge period.
     */
    public function getRunnerChallengeActivities(ChallengeParticipant $participant): Collection
    {
        $participant->loadMissing('challenge');
        $challenge = $participant->challenge;
        if (! $challenge) {
            return collect();
        }

        return StravaActivity::query()
            ->where('user_id', $participant->user_id)
            ->whereIn('type', self::RUN_ACTIVITY_TYPES)
            ->whereBetween('start_date', [$challenge->start_date, $challenge->end_date])
            ->orderByDesc('start_date')
            ->get([
                'id',
                'user_id',
                'strava_activity_id',
                'name',
                'type',
                'start_date',
                'distance_m',
                'moving_time_s',
                'elapsed_time_s',
                'average_speed',
                'total_elevation_gain',
            ]);
    }

    /**
     * Evaluate and persist a single participant's progress according to challenge type.
     */
    public function evaluateParticipantProgress(ChallengeParticipant $participant, bool $pullRemoteStrava = true): ChallengeParticipant
    {
        $participant->loadMissing(['challenge', 'user']);
        $challenge = $participant->challenge;
        $user = $participant->user;

        if (! $challenge || ! $user || $participant->status === ChallengeParticipant::STATUS_DISQUALIFIED) {
            return $participant;
        }

        if ($challenge->type === Challenge::TYPE_CLUE_HUNT) {
            return $this->evaluateClueHuntProgress($participant);
        }

        if ($pullRemoteStrava && $user->strava_access_token) {
            $this->syncUserActivitiesFromStrava($user, $challenge->start_date, $challenge->end_date);
        }

        $activities = $this->getRunnerChallengeActivities($participant);
        $target = max(0.01, (float) $challenge->target_value);
        $progressValue = 0.0;
        $bestPaceSec = null;
        $totalTimeSec = 0;
        $totalDistanceKm = 0.0;
        $longestStreak = 0;

        if ($challenge->type === Challenge::TYPE_DISTANCE) {
            $totalMeters = 0;
            foreach ($activities as $act) {
                $distM = (int) ($act->distance_m ?? 0);
                $timeS = (int) ($act->moving_time_s ?? 0);
                if ($distM <= 0) {
                    continue;
                }
                $totalMeters += $distM;
                $totalTimeSec += $timeS;
                if ($distM >= 1000 && $timeS > 0) {
                    $pace = (int) round($timeS / ($distM / 1000));
                    if ($bestPaceSec === null || $pace < $bestPaceSec) {
                        $bestPaceSec = $pace;
                    }
                }
            }
            $totalDistanceKm = round($totalMeters / 1000, 2);
            $progressValue = $totalDistanceKm;
            if ($bestPaceSec === null && $totalMeters > 0 && $totalTimeSec > 0) {
                $bestPaceSec = (int) round($totalTimeSec / ($totalMeters / 1000));
            }
        } elseif ($challenge->type === Challenge::TYPE_STREAK) {
            $minDailyKm = max(0.1, (float) ($challenge->min_daily_distance_km ?: 1.0));
            $dailyKm = [];
            $totalMeters = 0;
            foreach ($activities as $act) {
                if (! $act->start_date) {
                    continue;
                }
                $dayKey = $act->start_date->copy()->timezone('Asia/Jakarta')->format('Y-m-d');
                $distKm = ((int) ($act->distance_m ?? 0)) / 1000;
                $dailyKm[$dayKey] = ($dailyKm[$dayKey] ?? 0.0) + $distKm;
                $totalMeters += (int) ($act->distance_m ?? 0);
                $totalTimeSec += (int) ($act->moving_time_s ?? 0);
            }

            $qualifyingDays = [];
            foreach ($dailyKm as $day => $km) {
                if ($km >= $minDailyKm) {
                    $qualifyingDays[] = $day;
                }
            }
            sort($qualifyingDays);

            $currentStreak = 0;
            $prevDate = null;
            foreach ($qualifyingDays as $dayStr) {
                $d = Carbon::createFromFormat('Y-m-d', $dayStr, 'Asia/Jakarta')->startOfDay();
                if ($prevDate && $prevDate->copy()->addDay()->equalTo($d)) {
                    $currentStreak++;
                } else {
                    $currentStreak = 1;
                }
                if ($currentStreak > $longestStreak) {
                    $longestStreak = $currentStreak;
                }
                $prevDate = $d;
            }

            $totalDistanceKm = round($totalMeters / 1000, 2);
            $progressValue = (float) $longestStreak;
            if ($totalMeters > 0 && $totalTimeSec > 0) {
                $bestPaceSec = (int) round($totalTimeSec / ($totalMeters / 1000));
            }
        }

        $isCompleted = $progressValue >= $target;
        $newStatus = $isCompleted
            ? ChallengeParticipant::STATUS_COMPLETED
            : ($progressValue > 0 || $challenge->effective_status === Challenge::STATUS_ACTIVE
                ? ChallengeParticipant::STATUS_IN_PROGRESS
                : ChallengeParticipant::STATUS_REGISTERED);

        $paceFormatted = $bestPaceSec ? sprintf('%d:%02d /km', intdiv($bestPaceSec, 60), $bestPaceSec % 60) : null;

        $participant->forceFill([
            'progress_value' => $progressValue,
            'status' => $newStatus,
            'best_pace_sec_per_km' => $bestPaceSec,
            'best_time_sec' => $totalTimeSec > 0 ? $totalTimeSec : null,
            'last_synced_at' => now(),
            'verified_at' => $isCompleted ? ($participant->verified_at ?? now()) : $participant->verified_at,
            'final_result' => [
                'total_distance_km' => $totalDistanceKm,
                'total_time_s' => $totalTimeSec,
                'pace_formatted' => $paceFormatted,
                'activities_count' => $activities->count(),
                'streak_days' => $longestStreak,
            ],
        ])->save();

        // Trigger automatic deposit refund when completed & allowed by challenge rule (after challenge ends or instant auto-refund enabled)
        $challengeEnded = $challenge->end_date && now()->gte($challenge->end_date);
        if (
            $isCompleted
            && $challenge->auto_refund_on_complete
            && $challengeEnded
            && $participant->deposit_status === ChallengeParticipant::DEPOSIT_HELD
        ) {
            $this->depositService->refundDeposit($participant, null, true);
        }

        return $participant->fresh();
    }

    /**
     * Evaluate Clue Hunt progress from approved admin-reviewed submissions.
     */
    public function evaluateClueHuntProgress(ChallengeParticipant $participant): ChallengeParticipant
    {
        $participant->loadMissing('challenge');
        $challenge = $participant->challenge;
        if (! $challenge || $participant->status === ChallengeParticipant::STATUS_DISQUALIFIED) {
            return $participant;
        }

        $approved = ChallengeClueSubmission::query()
            ->where('participant_id', $participant->id)
            ->where('status', ChallengeClueSubmission::STATUS_APPROVED)
            ->orderBy('submitted_at')
            ->get(['clue_index', 'submitted_at']);

        $uniqueClues = $approved->pluck('clue_index')->unique()->count();
        $target = max(1, (int) round((float) $challenge->target_value));
        $isCompleted = $uniqueClues >= $target;

        $completionTimeSec = null;
        if ($isCompleted && $challenge->start_date) {
            $lastApprovedAt = $approved->max('submitted_at');
            if ($lastApprovedAt) {
                $completionTimeSec = max(1, (int) $challenge->start_date->diffInSeconds(Carbon::parse($lastApprovedAt)));
            }
        }

        $newStatus = $isCompleted
            ? ChallengeParticipant::STATUS_COMPLETED
            : ($uniqueClues > 0 || $challenge->effective_status === Challenge::STATUS_ACTIVE
                ? ChallengeParticipant::STATUS_IN_PROGRESS
                : ChallengeParticipant::STATUS_REGISTERED);

        $participant->forceFill([
            'progress_value' => $uniqueClues,
            'status' => $newStatus,
            'best_time_sec' => $completionTimeSec,
            'last_synced_at' => now(),
            'verified_at' => $isCompleted ? ($participant->verified_at ?? now()) : $participant->verified_at,
            'final_result' => [
                'approved_clues' => $uniqueClues,
                'target_clues' => $target,
                'completion_time_s' => $completionTimeSec,
                'completion_time_formatted' => $completionTimeSec ? $this->formatDuration($completionTimeSec) : null,
            ],
        ])->save();

        $challengeEnded = $challenge->end_date && now()->gte($challenge->end_date);
        if (
            $isCompleted
            && $challenge->auto_refund_on_complete
            && $challengeEnded
            && $participant->deposit_status === ChallengeParticipant::DEPOSIT_HELD
        ) {
            $this->depositService->refundDeposit($participant, null, true);
        }

        return $participant->fresh();
    }

    /**
     * Recompute leaderboard ranks in a single ordered pass + batched CASE update.
     */
    public function recalculateLeaderboard(Challenge $challenge): void
    {
        $query = ChallengeParticipant::query()
            ->where('challenge_id', $challenge->id)
            ->where('status', '!=', ChallengeParticipant::STATUS_DISQUALIFIED);

        // Rank completed participants first, then sort by challenge-specific criterion
        $query->orderByRaw("CASE WHEN status = 'completed' THEN 0 ELSE 1 END");

        if ($challenge->type === Challenge::TYPE_DISTANCE) {
            $query->orderByDesc('progress_value')
                ->orderByRaw('CASE WHEN best_pace_sec_per_km IS NULL THEN 999999 ELSE best_pace_sec_per_km END ASC')
                ->orderBy('joined_at');
        } elseif ($challenge->type === Challenge::TYPE_CLUE_HUNT) {
            $query->orderByDesc('progress_value')
                ->orderByRaw('CASE WHEN best_time_sec IS NULL THEN 999999999 ELSE best_time_sec END ASC')
                ->orderBy('joined_at');
        } else {
            // streak
            $query->orderByDesc('progress_value')
                ->orderByRaw('CASE WHEN best_pace_sec_per_km IS NULL THEN 999999 ELSE best_pace_sec_per_km END ASC')
                ->orderBy('joined_at');
        }

        $orderedIds = $query->pluck('id')->all();
        if (empty($orderedIds)) {
            $this->depositService->invalidateChallengeCache($challenge);

            return;
        }

        // Batch update ranks in chunks of 200 (1 SQL query per chunk instead of N queries)
        foreach (array_chunk($orderedIds, 200, true) as $chunk) {
            $cases = [];
            $ids = [];
            foreach ($chunk as $zeroIdx => $id) {
                $rank = $zeroIdx + 1;
                $idInt = (int) $id;
                $cases[] = "WHEN {$idInt} THEN {$rank}";
                $ids[] = $idInt;
            }
            $caseSql = 'CASE id '.implode(' ', $cases).' END';
            DB::table('challenge_participants')
                ->whereIn('id', $ids)
                ->update(['final_rank' => DB::raw($caseSql)]);
        }

        $this->depositService->invalidateChallengeCache($challenge);
    }

    public function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $mins = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%d jam %02d mnt', $hours, $mins);
        }

        return sprintf('%d mnt %02d dtk', $mins, $secs);
    }
}
