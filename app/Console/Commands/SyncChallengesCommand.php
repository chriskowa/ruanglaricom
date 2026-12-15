<?php

namespace App\Console\Commands;

use App\Models\Challenge;
use App\Models\ChallengeParticipant;
use App\Services\ChallengeDepositService;
use App\Services\ChallengeStravaSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncChallengesCommand extends Command
{
    protected $signature = 'challenges:sync-strava
        {--challenge= : Optional specific challenge ID or slug}
        {--skip-remote : Recompute from cached local strava_activities without calling Strava API}
        {--limit=150 : Max participants to sync remotely per run}';

    protected $description = 'Transition challenge statuses, sync Strava activities for active participants, update leaderboards, and trigger eligible automatic deposit refunds.';

    public function handle(
        ChallengeStravaSyncService $syncService,
        ChallengeDepositService $depositService
    ): int {
        $now = now();
        $challengeFilter = $this->option('challenge');
        $skipRemote = (bool) $this->option('skip-remote');
        $limit = max(1, (int) $this->option('limit'));

        // 1. Auto-transition upcoming -> active and notify participants
        $startingChallenges = Challenge::query()
            ->where('status', Challenge::STATUS_UPCOMING)
            ->where('start_date', '<=', $now)
            ->when($challengeFilter, fn ($q) => is_numeric($challengeFilter) ? $q->where('id', (int) $challengeFilter) : $q->where('slug', $challengeFilter))
            ->get();

        foreach ($startingChallenges as $challenge) {
            $challenge->update(['status' => Challenge::STATUS_ACTIVE]);
            $depositService->invalidateChallengeCache($challenge);

            ChallengeParticipant::query()
                ->where('challenge_id', $challenge->id)
                ->where('status', ChallengeParticipant::STATUS_REGISTERED)
                ->chunkById(50, function ($participants) use ($depositService) {
                    foreach ($participants as $participant) {
                        $participant->update(['status' => ChallengeParticipant::STATUS_IN_PROGRESS]);
                        $depositService->notifyParticipant($participant, 'started');
                    }
                });

            $this->info("Activated challenge #{$challenge->id} ({$challenge->title})");
        }

        // 2. Sync Strava progress for active + recently ended (grace window 48h for late Strava uploads)
        $challengesToSync = Challenge::query()
            ->whereIn('status', [Challenge::STATUS_ACTIVE, Challenge::STATUS_FINISHED])
            ->where('end_date', '>=', $now->copy()->subHours(48))
            ->when($challengeFilter, fn ($q) => is_numeric($challengeFilter) ? $q->where('id', (int) $challengeFilter) : $q->where('slug', $challengeFilter))
            ->get();

        $remoteSynced = 0;

        foreach ($challengesToSync as $challenge) {
            $touched = false;

            ChallengeParticipant::query()
                ->with(['user:id,name,email,strava_access_token,strava_refresh_token,strava_expires_at'])
                ->where('challenge_id', $challenge->id)
                ->where('status', '!=', ChallengeParticipant::STATUS_DISQUALIFIED)
                ->orderByRaw('CASE WHEN last_synced_at IS NULL THEN 0 ELSE 1 END, last_synced_at ASC')
                ->chunkById(50, function ($participants) use ($challenge, $syncService, $skipRemote, $limit, &$remoteSynced, &$touched) {
                    foreach ($participants as $participant) {
                        $participant->setRelation('challenge', $challenge);
                        $shouldPullRemote = ! $skipRemote
                            && $challenge->type !== Challenge::TYPE_CLUE_HUNT
                            && $remoteSynced < $limit
                            && ! empty($participant->user?->strava_access_token);

                        try {
                            $syncService->evaluateParticipantProgress($participant, $shouldPullRemote);
                            if ($shouldPullRemote) {
                                $remoteSynced++;
                                usleep(150000); // Respect Strava API burst rate limit (~6 req/sec max)
                            }
                            $touched = true;
                        } catch (\Throwable $e) {
                            Log::warning('Challenge participant Strava sync failed', [
                                'challenge_id' => $challenge->id,
                                'participant_id' => $participant->id,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                });

            if ($touched) {
                $syncService->recalculateLeaderboard($challenge);
            }
        }

        // 3. Auto-transition active -> finished once end_date passes, recalculate final ranks, notify & process auto-refunds
        $finishingChallenges = Challenge::query()
            ->where('status', Challenge::STATUS_ACTIVE)
            ->where('end_date', '<', $now)
            ->when($challengeFilter, fn ($q) => is_numeric($challengeFilter) ? $q->where('id', (int) $challengeFilter) : $q->where('slug', $challengeFilter))
            ->get();

        foreach ($finishingChallenges as $challenge) {
            $challenge->update(['status' => Challenge::STATUS_FINISHED]);
            $syncService->recalculateLeaderboard($challenge);

            ChallengeParticipant::query()
                ->where('challenge_id', $challenge->id)
                ->where('status', '!=', ChallengeParticipant::STATUS_DISQUALIFIED)
                ->chunkById(50, function ($participants) use ($challenge, $depositService) {
                    foreach ($participants as $participant) {
                        if (
                            $challenge->auto_refund_on_complete
                            && $participant->status === ChallengeParticipant::STATUS_COMPLETED
                            && $participant->deposit_status === ChallengeParticipant::DEPOSIT_HELD
                        ) {
                            $depositService->refundDeposit($participant, null, true);
                        }
                        $depositService->notifyParticipant($participant, 'finished');
                    }
                });

            $this->info("Finished challenge #{$challenge->id} ({$challenge->title})");
        }

        $this->info("Sync completed. Remote Strava syncs performed: {$remoteSynced}.");

        return self::SUCCESS;
    }
}
