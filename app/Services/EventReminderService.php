<?php

namespace App\Services;

use App\Mail\EventReminderMail;
use App\Models\Event;
use App\Models\EventReminder;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EventReminderService
{
    /**
     * Toggle or update reminder preferences for a user & event.
     *
     * @return array{active: bool, notify_email: bool, notify_push: bool, message: string}
     */
    public function toggle(User $user, Event $event, bool $notifyEmail = true, bool $notifyPush = true, bool $updateOnly = false): array
    {
        $existing = EventReminder::where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->first();

        if ($existing && ! $updateOnly) {
            $existing->delete();

            return [
                'active' => false,
                'notify_email' => false,
                'notify_push' => false,
                'message' => 'Pengingat untuk event ini telah dimatikan.',
            ];
        }

        if (! $notifyEmail && ! $notifyPush) {
            if ($existing) {
                $existing->delete();
            }

            return [
                'active' => false,
                'notify_email' => false,
                'notify_push' => false,
                'message' => 'Pengingat dimatikan karena tidak ada kanal notifikasi yang dipilih.',
            ];
        }

        $reminder = EventReminder::updateOrCreate(
            ['user_id' => $user->id, 'event_id' => $event->id],
            [
                'notify_email' => $notifyEmail,
                'notify_push' => $notifyPush,
            ]
        );

        // Save in-app confirmation notification only on first activation
        if (! $existing) {
            $channels = array_filter([
                $notifyEmail ? 'email' : null,
                $notifyPush ? 'notifikasi mobile' : null,
            ]);

            Notification::create([
                'user_id' => $user->id,
                'type' => 'event_reminder',
                'title' => 'Pengingat Event Aktif',
                'message' => "Kamu akan diingatkan untuk {$event->name} melalui " . implode(' & ', $channels) . ' (buka pendaftaran, H-7, dan H-1).',
                'reference_type' => Event::class,
                'reference_id' => $event->id,
                'is_read' => false,
            ]);
        }

        return [
            'active' => true,
            'notify_email' => (bool) $reminder->notify_email,
            'notify_push' => (bool) $reminder->notify_push,
            'message' => $existing
                ? 'Preferensi pengingat berhasil diperbarui.'
                : 'Pengingat aktif! Kami akan mengabari kamu lewat kanal yang dipilih.',
        ];
    }

    /**
     * Dispatch due event reminders for registration opening, H-7, and H-1.
     *
     * @return array{checked: int, sent: int, emails: int, pushes: int}
     */
    public function dispatchDueReminders(): array
    {
        $now = now()->setTimezone('Asia/Jakarta');
        $stats = ['checked' => 0, 'sent' => 0, 'emails' => 0, 'pushes' => 0];

        $reminders = EventReminder::with(['user', 'event.city'])
            ->whereHas('event', function ($q) {
                $q->where('is_active', true)
                    ->where('status', 'published')
                    ->where(function ($sub) {
                        $sub->whereNull('start_at')
                            ->orWhere('start_at', '>=', now()->subHours(2));
                    });
            })
            ->get();

        foreach ($reminders as $reminder) {
            $stats['checked']++;
            $user = $reminder->user;
            $event = $reminder->event;
            if (! $user || ! $event) {
                continue;
            }

            $milestone = $this->resolveDueMilestone($reminder, $event, $now);
            if (! $milestone) {
                continue;
            }

            [$column, $label, $headline, $body] = $milestone;
            $detailUrl = $event->public_url ?: route('running-event.detail', $event->slug);

            Notification::create([
                'user_id' => $user->id,
                'type' => 'event_reminder',
                'title' => $headline,
                'message' => $body,
                'reference_type' => Event::class,
                'reference_id' => $event->id,
                'is_read' => false,
            ]);

            if ($reminder->notify_email && ! empty($user->email)) {
                try {
                    Mail::to($user->email)->send(new EventReminderMail(
                        event: $event,
                        milestoneLabel: $label,
                        headline: $headline,
                        bodyMessage: $body,
                        detailUrl: $detailUrl,
                    ));
                    $stats['emails']++;
                } catch (\Throwable $e) {
                    Log::warning('Failed sending event reminder email', [
                        'reminder_id' => $reminder->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            if ($reminder->notify_push) {
                $pushed = $this->sendExpoPush($user, $headline, $body, [
                    'type' => 'event_reminder',
                    'event_slug' => $event->slug,
                    'url' => $detailUrl,
                ]);
                $stats['pushes'] += $pushed;
            }

            $reminder->update([$column => now()]);
            $stats['sent']++;
        }

        return $stats;
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string}|null
     */
    private function resolveDueMilestone(EventReminder $reminder, Event $event, \Carbon\CarbonInterface $now): ?array
    {
        // 1. Registration Open
        if (
            $event->registration_open_at
            && ! $reminder->reminded_open_at
            && $event->registration_open_at->lte($now)
            && $event->registration_open_at->gte($now->copy()->subDays(2))
        ) {
            return [
                'reminded_open_at',
                'Pendaftaran Dibuka',
                "Pendaftaran Dibuka: {$event->name}",
                "Pendaftaran untuk {$event->name} sudah dibuka. Cek kategori dan amankan slotmu sebelum penuh.",
            ];
        }

        if (! $event->start_at) {
            return null;
        }

        $hoursUntil = $now->diffInHours($event->start_at->copy()->setTimezone('Asia/Jakarta'), false);

        // 2. H-1 (within 30 hours before race start)
        if (! $reminder->reminded_h1_at && $hoursUntil >= 0 && $hoursUntil <= 30) {
            return [
                'reminded_h1_at',
                'Pengingat H-1',
                "Besok Race Day: {$event->name}",
                "{$event->name} akan dimulai besok. Pastikan race pack, BIB, hidrasi, dan waktu istirahatmu sudah siap.",
            ];
        }

        // 3. H-7 (between 31 hours and 7 days before race start)
        if (! $reminder->reminded_h7_at && $hoursUntil > 30 && $hoursUntil <= 168) {
            return [
                'reminded_h7_at',
                'Pengingat H-7',
                "7 Hari Menuju {$event->name}",
                "Tinggal kurang dari seminggu menuju {$event->name}. Mulai tapering ringan dan cek info pengambilan race pack.",
            ];
        }

        return null;
    }

    /**
     * Send push notifications via Expo Push API for registered ExponentPushToken devices.
     */
    private function sendExpoPush(User $user, string $title, string $body, array $data = []): int
    {
        $audit = is_array($user->audit_history ?? null) ? $user->audit_history : [];
        $tokens = array_values(array_unique(array_filter(
            is_array($audit['fcm_device_tokens'] ?? null) ? $audit['fcm_device_tokens'] : [],
            static fn ($t) => is_string($t) && (str_starts_with($t, 'ExponentPushToken[') || str_starts_with($t, 'ExpoPushToken['))
        )));

        if (empty($tokens)) {
            return 0;
        }

        $messages = array_map(static fn (string $token) => [
            'to' => $token,
            'title' => $title,
            'body' => $body,
            'sound' => 'default',
            'data' => $data,
        ], $tokens);

        try {
            $res = Http::timeout(10)
                ->acceptJson()
                ->post('https://exp.host/--/api/v2/push/send', $messages);

            if ($res->successful()) {
                return count($messages);
            }
            Log::warning('Expo Push API returned error', ['status' => $res->status(), 'body' => $res->body()]);
        } catch (\Throwable $e) {
            Log::warning('Expo Push API connection failed', ['error' => $e->getMessage()]);
        }

        return 0;
    }
}
