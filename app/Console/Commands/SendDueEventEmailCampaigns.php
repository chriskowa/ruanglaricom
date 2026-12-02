<?php

namespace App\Console\Commands;

use App\Jobs\SendEventCampaignDelivery;
use App\Models\EventEmailCampaign;
use App\Models\EventEmailDelivery;
use App\Models\Participant;
use App\Services\SmtpPoolService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendDueEventEmailCampaigns extends Command
{
    protected $signature = 'events:send-due-email-campaigns {--campaign_id= : Only process a specific campaign ID}';

    protected $description = 'Dispatch due staggered racepack reminder email deliveries respecting per-hour rate limits (max 70/hour).';

    public function handle(): int
    {
        $campaignQuery = EventEmailCampaign::query()
            ->where('status', 'processing')
            ->where('preset_template', 'racepack_reminder');

        if ($this->option('campaign_id')) {
            $campaignQuery->whereKey((int) $this->option('campaign_id'));
        }

        $campaigns = $campaignQuery->get();
        $totalDispatched = 0;

        $maxPerHour = app(SmtpPoolService::class)->getRecommendedMaxBlastPerHour(70);

        foreach ($campaigns as $campaign) {
            // Auto-recover stale queued rows (> 15 min) left behind if a queue worker stopped unexpectedly
            EventEmailDelivery::query()
                ->where('event_email_campaign_id', $campaign->id)
                ->where('status', 'queued')
                ->where('updated_at', '<=', now()->subMinutes(15))
                ->update([
                    'status' => 'pending',
                    'scheduled_at' => now(),
                ]);

            $rateLimitPerHour = max(1, min($maxPerHour, (int) ($campaign->filters['rate_limit_per_hour'] ?? 50)));
            $perMinuteCap = max(1, (int) ceil($rateLimitPerHour / 60));

            $usedLastHour = EventEmailDelivery::query()
                ->where('event_email_campaign_id', $campaign->id)
                ->where(function ($q) {
                    $q->where(function ($q1) {
                        $q1->where('status', 'queued')
                            ->where('updated_at', '>=', now()->subMinutes(15));
                    })->orWhere(function ($q2) {
                        $q2->where('status', 'sent')
                            ->where('sent_at', '>=', now()->subHour());
                    });
                })
                ->count();

            $remainingThisHour = max(0, $rateLimitPerHour - $usedLastHour);

            if ($remainingThisHour > 0) {
                $batchLimit = min($perMinuteCap, $remainingThisHour);

                $claimedIds = DB::transaction(function () use ($campaign, $batchLimit) {
                    $dueRows = EventEmailDelivery::query()
                        ->where('event_email_campaign_id', $campaign->id)
                        ->where('status', 'pending')
                        ->where(function ($q) {
                            $q->whereNull('scheduled_at')
                                ->orWhere('scheduled_at', '<=', now());
                        })
                        ->orderBy('scheduled_at')
                        ->orderBy('id')
                        ->limit($batchLimit)
                        ->lockForUpdate()
                        ->get();

                    if ($dueRows->isEmpty()) {
                        return [];
                    }

                    $ids = $dueRows->pluck('id')->all();
                    EventEmailDelivery::whereIn('id', $ids)->update(['status' => 'queued']);

                    return $ids;
                });

                if (! empty($claimedIds)) {
                    $deliveries = EventEmailDelivery::whereIn('id', $claimedIds)->get();
                    $participantsById = Participant::with(['category', 'transaction'])
                        ->whereIn('id', $deliveries->pluck('participant_id')->filter()->all())
                        ->get()
                        ->keyBy('id');

                    foreach ($deliveries as $delivery) {
                        $participant = $participantsById->get($delivery->participant_id);
                        if (! $participant) {
                            $delivery->update([
                                'status' => 'skipped',
                                'error_message' => 'Peserta tidak ditemukan.',
                            ]);
                            continue;
                        }

                        SendEventCampaignDelivery::dispatch($delivery, $campaign, $participant)
                            ->onQueue('emails-blast');
                        $totalDispatched++;
                    }
                }
            }

            $unfinishedCount = EventEmailDelivery::query()
                ->where('event_email_campaign_id', $campaign->id)
                ->whereIn('status', ['pending', 'queued'])
                ->count();

            if ($unfinishedCount === 0) {
                $campaign->update(['status' => 'completed']);
            }
        }

        $this->info("Dispatched {$totalDispatched} due racepack reminder delivery job(s).");

        return self::SUCCESS;
    }
}
