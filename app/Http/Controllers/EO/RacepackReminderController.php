<?php

namespace App\Http\Controllers\EO;

use App\Http\Controllers\Controller;
use App\Jobs\SendEventCampaignDelivery;
use App\Mail\EventCampaignEmail;
use App\Models\Event;
use App\Models\EventEmailCampaign;
use App\Models\EventEmailDelivery;
use App\Models\Participant;
use App\Services\SmtpPoolService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RacepackReminderController extends Controller
{
    public const MAX_EMAILS_PER_HOUR = 70;
    public const DEFAULT_EMAILS_PER_HOUR = 50;

    protected function maxEmailsPerHour(): int
    {
        return app(SmtpPoolService::class)->getRecommendedMaxBlastPerHour(self::MAX_EMAILS_PER_HOUR);
    }

    protected function authorizeEvent(Event $event): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Kamu tidak punya akses untuk mengelola event ini.');
        }

        if (($user->role ?? null) === 'admin' || (method_exists($user, 'isAdmin') && $user->isAdmin())) {
            return;
        }

        if ((int) $event->user_id !== (int) $user->id) {
            abort(403, 'Kamu tidak punya akses untuk mengelola event ini.');
        }
    }

    public function status(Event $event)
    {
        $this->authorizeEvent($event);

        $paidStatuses = ['paid', 'settlement', 'capture', 'cod'];

        $allPaidCount = Participant::query()
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $event->id)
            ->whereIn('transactions.payment_status', $paidStatuses)
            ->whereNotNull('participants.email')
            ->where('participants.email', '!=', '')
            ->selectRaw('COUNT(DISTINCT LOWER(TRIM(participants.email))) as cnt')
            ->value('cnt');

        $unpickedPaidCount = Participant::query()
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $event->id)
            ->whereIn('transactions.payment_status', $paidStatuses)
            ->where('participants.is_picked_up', false)
            ->whereNotNull('participants.email')
            ->where('participants.email', '!=', '')
            ->selectRaw('COUNT(DISTINCT LOWER(TRIM(participants.email))) as cnt')
            ->value('cnt');

        $campaigns = EventEmailCampaign::query()
            ->where('event_id', $event->id)
            ->where('preset_template', 'racepack_reminder')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function (EventEmailCampaign $c) {
                $counts = EventEmailDelivery::query()
                    ->where('event_email_campaign_id', $c->id)
                    ->selectRaw("status, COUNT(*) as cnt")
                    ->groupBy('status')
                    ->pluck('cnt', 'status')
                    ->toArray();

                $lastScheduled = EventEmailDelivery::query()
                    ->where('event_email_campaign_id', $c->id)
                    ->where('status', 'pending')
                    ->max('scheduled_at');

                $filters = is_array($c->filters) ? $c->filters : [];
                $content = is_array($c->content) ? $c->content : [];

                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'subject' => $c->subject,
                    'status' => $c->status,
                    'cancelled' => ! empty($filters['cancelled']),
                    'rate_limit_per_hour' => (int) ($filters['rate_limit_per_hour'] ?? self::DEFAULT_EMAILS_PER_HOUR),
                    'target_scope' => $filters['target_scope'] ?? 'unpicked_paid',
                    'target_count' => (int) $c->target_count,
                    'sent_count' => (int) ($counts['sent'] ?? $c->sent_count),
                    'pending_count' => (int) ($counts['pending'] ?? 0),
                    'queued_count' => (int) ($counts['queued'] ?? 0),
                    'failed_count' => (int) ($counts['failed'] ?? 0),
                    'skipped_count' => (int) ($counts['skipped'] ?? 0),
                    'estimated_finish_at' => $lastScheduled ? \Carbon\Carbon::parse($lastScheduled)->format('d M Y H:i') : null,
                    'created_at' => $c->created_at ? $c->created_at->format('d M Y H:i') : '-',
                    'content' => $content,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'counts' => [
                'all_paid' => (int) $allPaidCount,
                'unpicked_paid' => (int) $unpickedPaidCount,
            ],
            'max_per_hour' => $this->maxEmailsPerHour(),
            'default_per_hour' => self::DEFAULT_EMAILS_PER_HOUR,
            'campaigns' => $campaigns,
        ]);
    }

    public function uploadImage(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $validated = $request->validate([
            'slot' => 'required|in:header,footer',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $slot = $validated['slot'];
        $file = $request->file('image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = $slot . '_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.' . $ext;
        $dir = 'events/' . $event->id . '/email-assets';

        $path = $file->storeAs($dir, $filename, 'public');

        return response()->json([
            'success' => true,
            'slot' => $slot,
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'message' => ucfirst($slot) . ' image berhasil diunggah.',
        ]);
    }

    public function preview(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $data = $this->validateTemplateFields($request);
        $sample = $this->getSampleParticipant($event);
        $subjectLine = $this->resolveSubject($data['subject'], $sample);

        $html = view('emails.events.racepack-reminder', [
            'event' => $event,
            'participant' => $sample,
            'subjectLine' => $subjectLine,
            'preset' => 'racepack_reminder',
            'contentData' => $data['content'],
        ])->render();

        return response()->json([
            'success' => true,
            'subject' => $subjectLine,
            'html' => $html,
        ]);
    }

    public function sendTest(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $request->validate([
            'test_email' => 'required|email|max:255',
        ]);

        $data = $this->validateTemplateFields($request);
        $sample = $this->getSampleParticipant($event);
        $subjectLine = '[TEST] ' . $this->resolveSubject($data['subject'], $sample);

        try {
            Mail::to($request->input('test_email'))->send(new EventCampaignEmail(
                $event,
                $sample,
                $subjectLine,
                'racepack_reminder',
                $data['content']
            ));

            return response()->json([
                'success' => true,
                'message' => 'Email test berhasil dikirim ke ' . $request->input('test_email'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email test: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function send(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $data = $this->validateTemplateFields($request);
        $maxPerHour = $this->maxEmailsPerHour();
        $extra = $request->validate([
            'target_scope' => 'required|in:unpicked_paid,all_paid,category,selected',
            'category_id' => 'nullable|integer',
            'participant_ids' => 'nullable|array',
            'participant_ids.*' => 'integer',
            'rate_limit_per_hour' => 'required|integer|min:1|max:' . $maxPerHour,
        ]);

        $rateLimitPerHour = max(1, min($maxPerHour, (int) $extra['rate_limit_per_hour']));
        $targetScope = (string) $extra['target_scope'];

        $paidStatuses = ['paid', 'settlement', 'capture', 'cod'];
        $query = Participant::query()
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $event->id)
            ->whereIn('transactions.payment_status', $paidStatuses)
            ->whereNotNull('participants.email')
            ->where('participants.email', '!=', '')
            ->select([
                'participants.id',
                'participants.name',
                'participants.email',
            ])
            ->orderBy('participants.id');

        if ($targetScope === 'unpicked_paid') {
            $query->where('participants.is_picked_up', false);
        } elseif ($targetScope === 'category') {
            if (empty($extra['category_id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pilih kategori lomba terlebih dahulu.',
                ], 422);
            }
            $query->where('participants.race_category_id', (int) $extra['category_id']);
        } elseif ($targetScope === 'selected') {
            $ids = array_values(array_unique(array_map('intval', $extra['participant_ids'] ?? [])));
            if (empty($ids)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada peserta tercentang yang dipilih.',
                ], 422);
            }
            $query->whereIn('participants.id', $ids);
        }

        // Deduplicate by lowercase email to respect idx_campaign_email_unique
        $recipients = [];
        $seenEmails = [];
        foreach ($query->cursor() as $p) {
            $email = strtolower(trim((string) $p->email));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if (isset($seenEmails[$email])) {
                continue;
            }
            $seenEmails[$email] = true;
            $recipients[] = [
                'participant_id' => (int) $p->id,
                'to_email' => $email,
                'to_name' => (string) ($p->name ?: 'Peserta'),
            ];
        }

        if (empty($recipients)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ditemukan peserta dengan email valid sesuai target yang dipilih.',
            ], 422);
        }

        $intervalSeconds = (int) ceil(3600 / $rateLimitPerHour);
        $now = now();

        $campaign = DB::transaction(function () use ($event, $data, $targetScope, $extra, $rateLimitPerHour, $recipients, $intervalSeconds, $now) {
            $campaign = EventEmailCampaign::create([
                'event_id' => $event->id,
                'name' => 'Reminder Race Pack - ' . $now->format('d M Y H:i'),
                'type' => 'instant',
                'preset_template' => 'racepack_reminder',
                'subject' => $data['subject'],
                'content' => $data['content'],
                'filters' => [
                    'target_scope' => $targetScope,
                    'category_id' => $extra['category_id'] ?? null,
                    'rate_limit_per_hour' => $rateLimitPerHour,
                    'interval_seconds' => $intervalSeconds,
                ],
                'status' => 'processing',
                'target_count' => count($recipients),
                'sent_count' => 0,
            ]);

            $timestampStr = $now->toDateTimeString();
            $rowsToInsert = [];
            foreach ($recipients as $idx => $rcpt) {
                $scheduledAt = $now->copy()->addSeconds($idx * $intervalSeconds)->toDateTimeString();
                $rowsToInsert[] = [
                    'event_email_campaign_id' => $campaign->id,
                    'participant_id' => $rcpt['participant_id'],
                    'to_email' => $rcpt['to_email'],
                    'to_name' => $rcpt['to_name'],
                    'status' => 'pending',
                    'scheduled_at' => $scheduledAt,
                    'attempts' => 0,
                    'created_at' => $timestampStr,
                    'updated_at' => $timestampStr,
                ];
            }

            foreach (array_chunk($rowsToInsert, 250) as $chunk) {
                EventEmailDelivery::insert($chunk);
            }

            return $campaign;
        });

        $totalDurationSeconds = max(0, (count($recipients) - 1) * $intervalSeconds);
        $estimatedFinish = $now->copy()->addSeconds($totalDurationSeconds);

        return response()->json([
            'success' => true,
            'message' => sprintf(
                'Berhasil menjadwalkan %d email reminder racepack (batas %d email/jam, 1 email tiap %d detik). Estimasi selesai: %s.',
                count($recipients),
                $rateLimitPerHour,
                $intervalSeconds,
                $estimatedFinish->format('d M Y H:i')
            ),
            'campaign_id' => $campaign->id,
            'target_count' => count($recipients),
            'rate_limit_per_hour' => $rateLimitPerHour,
            'interval_seconds' => $intervalSeconds,
            'estimated_finish_at' => $estimatedFinish->format('d M Y H:i'),
        ]);
    }

    public function deliveries(Request $request, Event $event, EventEmailCampaign $campaign)
    {
        $this->authorizeEvent($event);

        if ((int) $campaign->event_id !== (int) $event->id || $campaign->preset_template !== 'racepack_reminder') {
            abort(404);
        }

        $statusFilter = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('search', ''));
        $perPage = max(10, min(100, (int) $request->query('per_page', 25)));

        $counts = EventEmailDelivery::query()
            ->where('event_email_campaign_id', $campaign->id)
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        $lastScheduled = EventEmailDelivery::query()
            ->where('event_email_campaign_id', $campaign->id)
            ->where('status', 'pending')
            ->max('scheduled_at');

        $query = EventEmailDelivery::query()
            ->leftJoin('participants', 'participants.id', '=', 'event_email_deliveries.participant_id')
            ->leftJoin('race_categories', 'race_categories.id', '=', 'participants.race_category_id')
            ->where('event_email_deliveries.event_email_campaign_id', $campaign->id)
            ->select([
                'event_email_deliveries.id',
                'event_email_deliveries.participant_id',
                'event_email_deliveries.to_name',
                'event_email_deliveries.to_email',
                'event_email_deliveries.status',
                'event_email_deliveries.scheduled_at',
                'event_email_deliveries.sent_at',
                'event_email_deliveries.attempts',
                'event_email_deliveries.error_message',
                'participants.bib_number',
                'race_categories.name as category_name',
            ]);

        if ($statusFilter === 'queued_all') {
            $query->whereIn('event_email_deliveries.status', ['pending', 'queued']);
        } elseif (in_array($statusFilter, ['sent', 'pending', 'queued', 'failed', 'skipped'], true)) {
            $query->where('event_email_deliveries.status', $statusFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('event_email_deliveries.to_name', 'like', "%{$search}%")
                    ->orWhere('event_email_deliveries.to_email', 'like', "%{$search}%")
                    ->orWhere('participants.bib_number', 'like', "%{$search}%");
            });
        }

        // Order: failed first if viewing all? Better: most recently sent/updated or scheduled sequence
        $paginator = $query
            ->orderByRaw("CASE event_email_deliveries.status WHEN 'sent' THEN 1 WHEN 'queued' THEN 2 WHEN 'pending' THEN 3 WHEN 'failed' THEN 4 ELSE 5 END")
            ->orderByDesc('event_email_deliveries.sent_at')
            ->orderBy('event_email_deliveries.scheduled_at')
            ->orderBy('event_email_deliveries.id')
            ->paginate($perPage);

        $rows = $paginator->getCollection()->map(function ($row) {
            return [
                'id' => (int) $row->id,
                'participant_id' => $row->participant_id ? (int) $row->participant_id : null,
                'to_name' => (string) ($row->to_name ?: '-'),
                'to_email' => (string) $row->to_email,
                'bib_number' => (string) ($row->bib_number ?: '-'),
                'category_name' => (string) ($row->category_name ?: '-'),
                'status' => (string) $row->status,
                'scheduled_at' => $row->scheduled_at ? \Carbon\Carbon::parse($row->scheduled_at)->format('d M Y H:i:s') : '-',
                'sent_at' => $row->sent_at ? \Carbon\Carbon::parse($row->sent_at)->format('d M Y H:i:s') : '-',
                'attempts' => (int) $row->attempts,
                'error_message' => $row->error_message ? (string) $row->error_message : null,
            ];
        })->values();

        $filters = is_array($campaign->filters) ? $campaign->filters : [];
        $sentCount = (int) ($counts['sent'] ?? $campaign->sent_count);
        $targetCount = max(0, (int) $campaign->target_count);
        $percent = $targetCount > 0 ? min(100, (int) round(($sentCount / $targetCount) * 100)) : 0;

        return response()->json([
            'success' => true,
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'subject' => $campaign->subject,
                'status' => $campaign->status,
                'cancelled' => ! empty($filters['cancelled']),
                'rate_limit_per_hour' => (int) ($filters['rate_limit_per_hour'] ?? self::DEFAULT_EMAILS_PER_HOUR),
                'target_count' => $targetCount,
                'sent_count' => $sentCount,
                'pending_count' => (int) ($counts['pending'] ?? 0),
                'queued_count' => (int) ($counts['queued'] ?? 0),
                'failed_count' => (int) ($counts['failed'] ?? 0),
                'skipped_count' => (int) ($counts['skipped'] ?? 0),
                'percent' => $percent,
                'estimated_finish_at' => $lastScheduled ? \Carbon\Carbon::parse($lastScheduled)->format('d M Y H:i') : null,
                'created_at' => $campaign->created_at ? $campaign->created_at->format('d M Y H:i') : '-',
            ],
            'deliveries' => [
                'data' => $rows,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function toggle(Request $request, Event $event, EventEmailCampaign $campaign)
    {
        $this->authorizeEvent($event);

        if ((int) $campaign->event_id !== (int) $event->id || $campaign->preset_template !== 'racepack_reminder') {
            abort(404);
        }

        $validated = $request->validate([
            'action' => 'required|in:pause,resume,cancel,retry_failed,force_continue',
            'batch_size' => 'nullable|integer|min:1|max:20',
        ]);

        $action = $validated['action'];

        if ($action === 'force_continue') {
            $filters = is_array($campaign->filters) ? $campaign->filters : [];
            if (! empty($filters['cancelled'])) {
                return response()->json(['success' => false, 'message' => 'Campaign yang sudah dibatalkan tidak dapat dilanjutkan.'], 422);
            }

            $batchSize = max(1, min(20, (int) ($validated['batch_size'] ?? 10)));
            $rateLimitPerHour = max(1, min($this->maxEmailsPerHour(), (int) ($filters['rate_limit_per_hour'] ?? self::DEFAULT_EMAILS_PER_HOUR)));
            $intervalSeconds = (int) ceil(3600 / $rateLimitPerHour);

            // 1. Recover stuck queued rows (>= 2 min old, or all queued if no pending left) back to pending
            $pendingBefore = EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                ->where('status', 'pending')
                ->count();

            $staleQuery = EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                ->where('status', 'queued');
            if ($pendingBefore > 0) {
                $staleQuery->where('updated_at', '<=', now()->subMinutes(2));
            }
            $recoveredQueued = $staleQuery->update([
                'status' => 'pending',
                'scheduled_at' => now(),
            ]);

            // 2. Ensure campaign is processing and claim up to $batchSize pending rows immediately
            $claimedIds = DB::transaction(function () use ($campaign, $batchSize) {
                if ($campaign->status !== 'processing') {
                    $campaign->update(['status' => 'processing']);
                }

                $rows = EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                    ->where('status', 'pending')
                    ->orderBy('scheduled_at')
                    ->orderBy('id')
                    ->limit($batchSize)
                    ->lockForUpdate()
                    ->get(['id']);

                if ($rows->isEmpty()) {
                    return [];
                }

                $ids = $rows->pluck('id')->all();
                EventEmailDelivery::whereIn('id', $ids)->update(['status' => 'queued']);

                return $ids;
            });

            $sentNow = 0;
            $failedNow = 0;
            $skippedNow = 0;

            if (! empty($claimedIds)) {
                $deliveries = EventEmailDelivery::whereIn('id', $claimedIds)->orderBy('id')->get();
                $participantsById = Participant::with(['category', 'transaction'])
                    ->whereIn('id', $deliveries->pluck('participant_id')->filter()->all())
                    ->get()
                    ->keyBy('id');

                $campaign->loadMissing('event');

                foreach ($deliveries as $delivery) {
                    $participant = $participantsById->get($delivery->participant_id);
                    if (! $participant) {
                        $delivery->update([
                            'status' => 'skipped',
                            'error_message' => 'Peserta tidak ditemukan.',
                        ]);
                        $skippedNow++;
                        continue;
                    }

                    try {
                        SendEventCampaignDelivery::dispatchSync($delivery, $campaign, $participant);
                        $delivery->refresh();
                        if ($delivery->status === 'sent') {
                            $sentNow++;
                        } elseif ($delivery->status === 'failed') {
                            $failedNow++;
                        }
                    } catch (\Throwable $e) {
                        $failedNow++;
                    }
                }
            }

            // 3. Re-stagger remaining pending rows smoothly starting from now() so scheduler continues cleanly
            $remainingPending = EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                ->where('status', 'pending')
                ->orderBy('id')
                ->get(['id']);

            if ($remainingPending->isNotEmpty()) {
                $now = now();
                foreach ($remainingPending as $idx => $row) {
                    EventEmailDelivery::whereKey($row->id)->update([
                        'scheduled_at' => $now->copy()->addSeconds(($idx + 1) * $intervalSeconds),
                    ]);
                }
            }

            $unfinishedCount = EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                ->whereIn('status', ['pending', 'queued'])
                ->count();

            if ($unfinishedCount === 0) {
                $campaign->update(['status' => 'completed']);
            }

            $parts = [];
            if ($sentNow > 0) {
                $parts[] = "{$sentNow} email langsung terkirim";
            }
            if ($failedNow > 0) {
                $parts[] = "{$failedNow} gagal";
            }
            if ($skippedNow > 0) {
                $parts[] = "{$skippedNow} dilewati";
            }
            if ($recoveredQueued > 0) {
                $parts[] = "{$recoveredQueued} antrean nyantol dipulihkan";
            }
            $summary = ! empty($parts) ? implode(', ', $parts) : 'Tidak ada antrean tertunda';
            $tail = $unfinishedCount > 0
                ? " Sisa {$unfinishedCount} email dijadwalkan ulang mulai sekarang."
                : ' Seluruh antrean selesai.';

            $shouldStop = ($sentNow === 0 && $failedNow > 0) || ($sentNow === 0 && $skippedNow === 0 && $recoveredQueued === 0 && $unfinishedCount === 0);
            $stopReason = ($sentNow === 0 && $failedNow > 0)
                ? 'Semua email pada batch ini gagal terkirim (kemungkinan kuota SMTP penuh atau koneksi bermasalah). Cek tab Log & Pengaturan SMTP.'
                : null;

            return response()->json([
                'success' => true,
                'sent_now' => $sentNow,
                'failed_now' => $failedNow,
                'skipped_now' => $skippedNow,
                'recovered_queued' => $recoveredQueued,
                'remaining' => $unfinishedCount,
                'should_stop' => $shouldStop,
                'stop_reason' => $stopReason,
                'message' => "Force lanjutkan selesai: {$summary}.{$tail}",
            ]);
        }

        if ($action === 'retry_failed') {
            $filters = is_array($campaign->filters) ? $campaign->filters : [];
            $rateLimitPerHour = max(1, min($this->maxEmailsPerHour(), (int) ($filters['rate_limit_per_hour'] ?? self::DEFAULT_EMAILS_PER_HOUR)));
            $intervalSeconds = (int) ceil(3600 / $rateLimitPerHour);

            $retried = DB::transaction(function () use ($campaign, $intervalSeconds, $filters) {
                $failedRows = EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                    ->where('status', 'failed')
                    ->orderBy('id')
                    ->get(['id']);

                if ($failedRows->isEmpty()) {
                    return 0;
                }

                $now = now();
                foreach ($failedRows as $idx => $row) {
                    EventEmailDelivery::whereKey($row->id)->update([
                        'status' => 'pending',
                        'error_message' => null,
                        'scheduled_at' => $now->copy()->addSeconds($idx * $intervalSeconds),
                    ]);
                }

                unset($filters['cancelled'], $filters['cancelled_at']);
                $campaign->update([
                    'status' => 'processing',
                    'filters' => $filters,
                ]);

                return $failedRows->count();
            });

            if ($retried === 0) {
                return response()->json(['success' => false, 'message' => 'Tidak ada email gagal untuk dijadwalkan ulang.'], 422);
            }

            return response()->json([
                'success' => true,
                'message' => "{$retried} email gagal berhasil dijadwalkan ulang secara bertahap.",
            ]);
        }

        if ($action === 'pause') {
            $campaign->update(['status' => 'paused']);
            return response()->json(['success' => true, 'message' => 'Pengiriman bertahap dijeda.']);
        }

        if ($action === 'cancel') {
            DB::transaction(function () use ($campaign) {
                EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'skipped']);

                $filters = is_array($campaign->filters) ? $campaign->filters : [];
                $filters['cancelled'] = true;
                $filters['cancelled_at'] = now()->toIso8601String();
                $campaign->update([
                    'status' => 'paused',
                    'filters' => $filters,
                ]);
            });

            return response()->json(['success' => true, 'message' => 'Sisa antrean pengiriman berhasil dibatalkan.']);
        }

        // Resume: re-stagger remaining pending rows smoothly starting from now() so there is no burst
        $filters = is_array($campaign->filters) ? $campaign->filters : [];
        if (! empty($filters['cancelled'])) {
            return response()->json(['success' => false, 'message' => 'Campaign yang sudah dibatalkan tidak dapat dilanjutkan.'], 422);
        }

        $rateLimitPerHour = max(1, min($this->maxEmailsPerHour(), (int) ($filters['rate_limit_per_hour'] ?? self::DEFAULT_EMAILS_PER_HOUR)));
        $intervalSeconds = (int) ceil(3600 / $rateLimitPerHour);

        DB::transaction(function () use ($campaign, $intervalSeconds) {
            EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                ->where('status', 'queued')
                ->where('updated_at', '<=', now()->subMinutes(2))
                ->update(['status' => 'pending']);

            $pendingRows = EventEmailDelivery::where('event_email_campaign_id', $campaign->id)
                ->where('status', 'pending')
                ->orderBy('id')
                ->get(['id']);

            $now = now();
            foreach ($pendingRows as $idx => $row) {
                EventEmailDelivery::whereKey($row->id)->update([
                    'scheduled_at' => $now->copy()->addSeconds($idx * $intervalSeconds),
                ]);
            }

            $campaign->update(['status' => 'processing']);
        });

        return response()->json(['success' => true, 'message' => 'Pengiriman bertahap dilanjutkan sesuai batas per jam.']);
    }

    protected function validateTemplateFields(Request $request): array
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:180',
            'email_theme' => 'nullable|in:dark,light,branded',
            'accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'header_image_url' => 'nullable|string|max:500',
            'footer_image_url' => 'nullable|string|max:500',
            'racepack_location' => 'required|string|max:255',
            'racepack_date' => 'required_without:racepack_schedules|nullable|string|max:160',
            'racepack_time_start' => 'required_without:racepack_schedules|nullable|string|max:20',
            'racepack_time_end' => 'required_without:racepack_schedules|nullable|string|max:20',
            'racepack_timezone' => 'nullable|in:WIB,WITA,WIT',
            'maps_url' => 'nullable|url|max:500',
            'intro_text' => 'nullable|string|max:2000',
            'requirements_text' => 'nullable|string|max:2000',
            'racepack_schedules' => 'nullable|array|min:1|max:14',
            'racepack_schedules.*.label' => 'nullable|string|max:60',
            'racepack_schedules.*.date' => 'nullable|date_format:Y-m-d',
            'racepack_schedules.*.date_text' => 'nullable|string|max:120',
            'racepack_schedules.*.time_start' => 'required_with:racepack_schedules|string|max:20',
            'racepack_schedules.*.time_end' => 'required_with:racepack_schedules|string|max:20',
            'racepack_schedules.*.location' => 'nullable|string|max:255',
            'racepack_schedules.*.maps_url' => 'nullable|url|max:500',
        ], [
            'racepack_schedules.*.date.date_format' => 'Format tanggal jadwal pengambilan tidak valid.',
            'racepack_schedules.*.time_start.required_with' => 'Jam mulai wajib diisi pada setiap hari pengambilan.',
            'racepack_schedules.*.time_end.required_with' => 'Jam selesai wajib diisi pada setiap hari pengambilan.',
            'racepack_schedules.*.maps_url.url' => 'Link Google Maps pada jadwal pengambilan harus berupa URL valid.',
        ]);

        $theme = $validated['email_theme'] ?? 'dark';
        $defaultAccent = $theme === 'light' ? '#0f172a' : '#ccff00';
        $timezone = $validated['racepack_timezone'] ?? 'WIB';

        $sanitizeAssetUrl = static function (?string $raw): string {
            $val = trim((string) $raw);
            if ($val === '') {
                return '';
            }
            if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://') || str_starts_with($val, '/storage/')) {
                return $val;
            }
            return '';
        };

        $schedules = [];
        $rawSchedules = $validated['racepack_schedules'] ?? [];
        if (is_array($rawSchedules) && count($rawSchedules) > 0) {
            foreach (array_values($rawSchedules) as $idx => $row) {
                $dateIso = trim((string) ($row['date'] ?? ''));
                $dateText = trim((string) ($row['date_text'] ?? ''));
                $timeStart = trim((string) ($row['time_start'] ?? ''));
                $timeEnd = trim((string) ($row['time_end'] ?? ''));
                $label = trim((string) ($row['label'] ?? ''));
                $rowLocation = trim((string) ($row['location'] ?? ''));
                $rowMapsUrl = trim((string) ($row['maps_url'] ?? ''));

                if ($dateIso === '' && $dateText === '') {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "racepack_schedules.{$idx}.date" => 'Tanggal pada jadwal ke-' . ($idx + 1) . ' wajib diisi.',
                    ]);
                }

                if ($dateIso !== '') {
                    $dateText = \Carbon\Carbon::createFromFormat('Y-m-d', $dateIso)
                        ->locale('id')
                        ->translatedFormat('l, d F Y');
                }

                if (
                    preg_match('/^\d{2}:\d{2}$/', $timeStart)
                    && preg_match('/^\d{2}:\d{2}$/', $timeEnd)
                    && $timeEnd <= $timeStart
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "racepack_schedules.{$idx}.time_end" => 'Jam selesai pada jadwal ke-' . ($idx + 1) . ' harus lebih besar dari jam mulai.',
                    ]);
                }

                $schedules[] = [
                    'label' => $label !== '' ? $label : 'Hari ' . ($idx + 1),
                    'date' => $dateIso,
                    'date_text' => $dateText,
                    'time_start' => $timeStart,
                    'time_end' => $timeEnd,
                    'location' => $rowLocation,
                    'maps_url' => $rowMapsUrl,
                ];
            }

            $first = $schedules[0];
            $last = $schedules[count($schedules) - 1];
            if (count($schedules) === 1) {
                $summaryDate = $first['date_text'];
                $summaryStart = $first['time_start'];
                $summaryEnd = $first['time_end'];
            } else {
                $summaryDate = Str::limit(
                    $first['date_text'] . ' s/d ' . $last['date_text'] . ' (' . count($schedules) . ' hari)',
                    160,
                    ''
                );
                $summaryStart = $first['time_start'];
                $summaryEnd = $last['time_end'];
            }
        } else {
            $summaryDate = trim((string) ($validated['racepack_date'] ?? ''));
            $summaryStart = trim((string) ($validated['racepack_time_start'] ?? ''));
            $summaryEnd = trim((string) ($validated['racepack_time_end'] ?? ''));

            if ($summaryDate !== '') {
                $schedules[] = [
                    'label' => 'Hari 1',
                    'date' => '',
                    'date_text' => $summaryDate,
                    'time_start' => $summaryStart,
                    'time_end' => $summaryEnd,
                    'location' => '',
                    'maps_url' => '',
                ];
            }
        }

        return [
            'subject' => trim($validated['subject']),
            'content' => [
                'email_theme' => $theme,
                'accent_color' => ! empty($validated['accent_color']) ? strtoupper($validated['accent_color']) : $defaultAccent,
                'header_image_url' => $sanitizeAssetUrl($validated['header_image_url'] ?? null),
                'footer_image_url' => $sanitizeAssetUrl($validated['footer_image_url'] ?? null),
                'racepack_location' => trim($validated['racepack_location']),
                'racepack_date' => $summaryDate,
                'racepack_time_start' => $summaryStart,
                'racepack_time_end' => $summaryEnd,
                'racepack_timezone' => $timezone,
                'racepack_schedules' => $schedules,
                'maps_url' => trim((string) ($validated['maps_url'] ?? '')),
                'intro_text' => trim((string) ($validated['intro_text'] ?? '')),
                'requirements_text' => trim((string) ($validated['requirements_text'] ?? '')),
            ],
        ];
    }

    protected function getSampleParticipant(Event $event): Participant
    {
        $sample = Participant::query()
            ->with(['category', 'transaction'])
            ->whereHas('transaction', fn ($q) => $q->where('event_id', $event->id))
            ->orderByDesc('id')
            ->first();

        if ($sample) {
            return $sample;
        }

        $dummy = new Participant([
            'name' => 'Budi Santoso (Contoh)',
            'bib_number' => 'RUN-2026-0001',
            'jersey_size' => 'L',
            'email' => 'peserta@example.com',
        ]);

        return $dummy;
    }

    protected function resolveSubject(string $subject, Participant $participant): string
    {
        $categoryName = $participant->category ? $participant->category->name : '5K';

        return str_replace(
            ['{{name}}', '{{bib}}', '{{category}}', '{{jersey_size}}'],
            [
                (string) ($participant->name ?? 'Peserta'),
                (string) ($participant->bib_number ?: '0001'),
                $categoryName,
                (string) ($participant->jersey_size ?: 'L'),
            ],
            $subject
        );
    }
}
