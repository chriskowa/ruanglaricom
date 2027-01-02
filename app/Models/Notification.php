<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class Notification extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'reference_type',
        'reference_id',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Resolve the destination URL for this notification based on type, reference, and viewer role.
     * Single source of truth used by bell dropdowns, /notifications, RunConnect, and mobile API.
     */
    public function resolveUrl(?User $viewer = null): string
    {
        $viewer = $viewer ?? Auth::user();
        $role = strtolower((string) ($viewer?->role ?? 'runner'));
        $isAdmin = $role === 'admin';
        $isCoach = $role === 'coach';
        $isPacer = (bool) ($viewer?->is_pacer ?? false);

        $type = strtolower(trim((string) $this->type));
        $refRaw = ltrim(trim((string) $this->reference_type), '\\');
        $refShort = strtolower(class_basename($refRaw));
        $refId = $this->reference_id;
        $titleLower = strtolower((string) $this->title);
        $msgLower = strtolower((string) $this->message);

        // 1. Feed posts, likes, comments
        if ($refShort === 'post' || in_array($type, ['post', 'like', 'comment'], true)) {
            $base = self::safeRoute('feed.index');

            return $refId ? $base.'#post-'.$refId : $base;
        }

        // 2. Follow / User profile
        if ($type === 'follow' || $refShort === 'user') {
            if ($isAdmin && $refId) {
                return self::safeRoute('admin.users.show', $refId, self::safeRoute('admin.users.index'));
            }

            return self::safeRoute('profile.show');
        }

        // 3. Subdomain requests (Event EO, Komunitas, RunLink)
        if (in_array($type, ['runlink_subdomain', 'community_subdomain', 'event_subdomain'], true)) {
            if ($isAdmin) {
                return self::safeRoute('admin.runlink.subdomains');
            }
            if ($type === 'community_subdomain' && $refId) {
                return self::safeRoute('runner.communities.edit', $refId, self::safeRoute('runner.communities.index'));
            }
            if ($type === 'event_subdomain' && $refId) {
                return self::safeRoute('eo.events.edit', $refId, self::safeRoute('eo.events.index'));
            }

            return self::safeRoute('runlink.edit');
        }

        // 4. RunLink (Digital Products, Services, Moderation, Reports)
        if ($type === 'runlink_digital' || $refShort === 'runlinkdigitalorder') {
            if ($isAdmin) {
                return self::safeRoute('admin.runlink.orders');
            }
            $isSellerEvent = str_contains($titleLower, 'penjualan')
                || str_contains($titleLower, 'pembelian baru')
                || str_contains($titleLower, 'dicairkan')
                || str_contains($titleLower, 'komplain')
                || str_contains($titleLower, 'sengketa')
                || str_contains($msgLower, 'saldo kamu');

            return $isSellerEvent
                ? self::safeRoute('runlink.edit', ['tab' => 'sales'])
                : self::safeRoute('runlink.purchases');
        }

        if ($type === 'runlink_service' || $refShort === 'runlinkserviceorder') {
            if ($isAdmin) {
                return self::safeRoute('admin.runlink.service-orders');
            }
            $isProviderEvent = str_contains($titleLower, 'pesanan jasa baru')
                || str_contains($titleLower, 'permintaan jasa')
                || str_contains($titleLower, 'pesanan baru')
                || str_contains($titleLower, 'dicairkan')
                || str_contains($titleLower, 'komplain')
                || str_contains($titleLower, 'sengketa');

            return $isProviderEvent
                ? self::safeRoute('runlink.edit', ['tab' => 'service_orders'])
                : self::safeRoute('runlink.purchases');
        }

        if ($type === 'runlink_moderation' || in_array($refShort, ['runlinkdigitalproduct', 'runlinkpage', 'runlinkservice'], true)) {
            if ($isAdmin) {
                if ($refShort === 'runlinkpage') {
                    return self::safeRoute('admin.runlink.pages');
                }
                if ($refShort === 'runlinkservice') {
                    return self::safeRoute('admin.runlink.services');
                }

                return self::safeRoute('admin.runlink.products');
            }

            return self::safeRoute('runlink.edit');
        }

        // 5. Event Reminders
        if ($type === 'event_reminder' && $refId) {
            $event = Event::find($refId);
            if ($event && ! empty($event->slug)) {
                return $event->public_url ?: self::safeRoute('running-event.detail', $event->slug, self::safeRoute('events.index'));
            }

            return self::safeRoute('events.index');
        }

        // 5b. Event Reports
        if ($refShort === 'runningeventreport' || $type === 'event_report') {
            return $isAdmin
                ? self::safeRoute('admin.events.reports.index')
                : self::safeRoute('events.index');
        }

        // 5c. Event Submissions
        if ($refShort === 'eventsubmission' || $type === 'event_submission') {
            if ($isAdmin && $refId) {
                return self::safeRoute('admin.event-submissions.show', $refId, self::safeRoute('admin.event-submissions.index'));
            }

            return self::safeRoute('events.index');
        }

        // 6. EO Reports & Events
        if ($type === 'eo_report_email_failed' || $refShort === 'eoreportemaildelivery') {
            return self::safeRoute('eo.email-reports.index', [], self::safeRoute('eo.dashboard'));
        }

        if ($type === 'eo_approved') {
            return $isAdmin ? self::safeRoute('admin.users.index') : self::safeRoute('eo.dashboard');
        }

        if ($refShort === 'event') {
            if ($isAdmin && $refId) {
                return self::safeRoute('admin.events.show', $refId, self::safeRoute('admin.events.index'));
            }
            if ($role === 'eo' && $refId) {
                return self::safeRoute('eo.events.show', $refId, self::safeRoute('eo.events.index'));
            }

            return self::safeRoute('events.index');
        }

        // 7. Master GPX
        if ($refShort === 'mastergpx' || in_array($type, ['gpx_submission', 'gpx_published', 'gpx_approved', 'gpx_title_suggestion'], true)) {
            if ($isAdmin) {
                return $type === 'gpx_title_suggestion'
                    ? self::safeRoute('admin.master-gpx.index', ['tab' => 'suggestions'])
                    : self::safeRoute('admin.master-gpx.index');
            }
            if ($refId) {
                return self::safeRoute('gpx.show', $refId, self::safeRoute('runner.gpx.index'));
            }

            return self::safeRoute('runner.gpx.index');
        }

        // 8. Marketplace (all order, sale, dispute, shipping, return, refund states)
        if ($refShort === 'marketplaceorder' || str_starts_with($type, 'marketplace_')) {
            if ($isAdmin) {
                return $refId
                    ? self::safeRoute('admin.marketplace.orders.show', $refId, self::safeRoute('admin.marketplace.orders.index'))
                    : self::safeRoute('admin.marketplace.orders.index');
            }
            if ($refId) {
                return self::safeRoute('marketplace.orders.show', $refId, self::safeRoute('marketplace.orders.index'));
            }

            return self::safeRoute('marketplace.orders.index');
        }

        // 9. Pacer Booking & Verification
        if ($type === 'pacer_booking' || $refShort === 'pacerbooking') {
            if ($isAdmin) {
                return self::safeRoute('admin.pacer-bookings.index');
            }
            $isForPacer = $isPacer && (
                str_contains($titleLower, 'permintaan')
                || str_contains($titleLower, 'sengketa')
                || str_contains($titleLower, 'dibayar')
                || str_contains($titleLower, 'dp masuk')
                || str_contains($titleLower, 'lunas')
                || str_contains($titleLower, 'booking baru')
                || str_contains($titleLower, 'selesai')
            );

            return $isForPacer
                ? self::safeRoute('pacer.bookings.inbox')
                : self::safeRoute('runner.pacer-bookings.my');
        }

        if ($type === 'pacer_verification' || $refShort === 'pacer') {
            if ($isAdmin) {
                return self::safeRoute('admin.pacers.index');
            }

            return $isPacer ? self::safeRoute('pacer.profile.edit') : self::safeRoute('pacer.register.status');
        }

        // 10. Coach Invoices
        if ($refShort === 'coachinvoice' || str_starts_with($type, 'coach_invoice')) {
            if ($isCoach || $isAdmin) {
                return self::safeRoute('coach.invoices.index');
            }
            if ($refId) {
                return self::safeRoute('runner.invoices.show', $refId, self::safeRoute('runner.invoices.index'));
            }

            return self::safeRoute('runner.invoices.index');
        }

        // 11. Running Analysis
        if ($refShort === 'analysisrequest' || $type === 'running_analysis_request') {
            if ($isAdmin) {
                return $refId
                    ? self::safeRoute('admin.running-analysis.requests.show', $refId, self::safeRoute('admin.running-analysis.requests.index'))
                    : self::safeRoute('admin.running-analysis.requests.index');
            }

            return self::safeRoute('runner.analysis-requests.index');
        }

        if ($refShort === 'trial' || $type === 'running_analysis') {
            if ($isAdmin && $refId) {
                return self::safeRoute('admin.running-analysis.trials.review', $refId, self::safeRoute('admin.running-analysis.sessions.index'));
            }
            if ($refId) {
                return self::safeRoute('runner.running-analysis.trials.review', $refId, self::safeRoute('runner.analysis-requests.index'));
            }

            return self::safeRoute('runner.analysis-requests.index');
        }

        // 12. Wallet, Topup, Withdrawal & Admin Reward
        if ($refShort === 'walletwithdrawal' || $type === 'wallet_withdrawal') {
            if ($isAdmin) {
                return self::safeRoute('admin.users.index');
            }

            return $isCoach ? self::safeRoute('coach.withdrawals.index') : self::safeRoute('wallet.index');
        }

        if ($refShort === 'wallettopup' || in_array($type, ['wallet_deposit', 'admin_reward'], true)) {
            return self::safeRoute('wallet.index');
        }

        // 13. RunConnect
        if ($refShort === 'runthread' || str_starts_with($type, 'run_connect')) {
            return self::safeRoute('run-connect.index');
        }

        // 14. Community
        if ($refShort === 'community') {
            if ($isAdmin && $refId) {
                return self::safeRoute('admin.communities.edit', $refId, self::safeRoute('admin.communities.index'));
            }
            if ($refId) {
                return self::safeRoute('runner.communities.edit', $refId, self::safeRoute('runner.communities.index'));
            }

            return self::safeRoute('community.index');
        }

        // 15. Challenges
        if ($refShort === 'challenge' || str_starts_with($type, 'challenge')) {
            return $isAdmin ? self::safeRoute('admin.challenge.index') : self::safeRoute('challenges.index');
        }

        // 16. Coaching Programs, Workouts, Weekly Reports & Strava
        if (in_array($type, ['program_sale', 'program_order'], true)) {
            if ($isAdmin) {
                return self::safeRoute('admin.programs.index');
            }

            return $isCoach ? self::safeRoute('coach.finance.index') : self::safeRoute('runner.programs');
        }

        if (
            in_array($refShort, ['programenrollment', 'program_enrollment', 'program_weekly_report', 'custom_workout'], true)
            || in_array($type, [
                'program_applied', 'program_expired', 'program_rescheduled', 'program_reset',
                'program_status_changed', 'program_updated', 'workout_assigned', 'workout_updated',
                'workout_rescheduled', 'weekly_report', 'target_updated', 'nudge_strava',
            ], true)
        ) {
            if ($type === 'nudge_strava') {
                return self::safeRoute('runner.integrations.index', [], self::safeRoute('runner.dashboard'));
            }
            if ($type === 'weekly_report' || $refShort === 'program_weekly_report') {
                return $isCoach ? self::safeRoute('coach.athletes.index') : self::safeRoute('runner.dashboard');
            }
            if ($isAdmin) {
                return self::safeRoute('admin.programs.index');
            }

            return $isCoach && $type === 'program_status_changed'
                ? self::safeRoute('coach.athletes.index')
                : self::safeRoute('runner.calendar');
        }

        // Fallback to notifications center
        return self::safeRoute('notifications.index', [], '/notifications');
    }

    public function categoryKey(): string
    {
        $type = strtolower(trim((string) $this->type));

        return match (true) {
            in_array($type, [
                'program_applied', 'program_expired', 'program_rescheduled', 'program_reset',
                'program_status_changed', 'program_updated', 'workout_assigned', 'workout_updated',
                'workout_rescheduled', 'weekly_report', 'target_updated', 'nudge_strava',
                'running_analysis', 'running_analysis_request',
            ], true) => 'training',
            in_array($type, [
                'event_reminder', 'event_report', 'event_submission', 'event_subdomain',
                'eo_approved', 'eo_report_email_failed', 'challenge_joined',
            ], true) || str_starts_with($type, 'challenge') => 'event',
            in_array($type, [
                'post', 'like', 'comment', 'follow',
                'gpx_submission', 'gpx_published', 'gpx_approved', 'gpx_title_suggestion',
                'community_subdomain',
            ], true) || str_starts_with($type, 'run_connect') => 'community',
            in_array($type, [
                'program_order', 'program_sale', 'wallet_withdrawal', 'wallet_deposit',
                'admin_reward', 'pacer_booking', 'runlink_digital', 'runlink_service',
            ], true) || str_starts_with($type, 'marketplace_') || str_starts_with($type, 'coach_invoice') => 'transaction',
            default => 'system',
        };
    }

    public function categoryLabel(): string
    {
        return match ($this->categoryKey()) {
            'training' => 'Latihan',
            'event' => 'Event',
            'community' => 'Komunitas',
            'transaction' => 'Transaksi',
            default => 'Sistem',
        };
    }

    public static function categoryTypes(string $category): array
    {
        return match ($category) {
            'training' => [
                'program_applied', 'program_expired', 'program_rescheduled', 'program_reset',
                'program_status_changed', 'program_updated', 'workout_assigned', 'workout_updated',
                'workout_rescheduled', 'weekly_report', 'target_updated', 'nudge_strava',
                'running_analysis', 'running_analysis_request',
            ],
            'event' => [
                'event_reminder', 'event_report', 'event_submission', 'event_subdomain',
                'eo_approved', 'eo_report_email_failed', 'challenge_joined',
            ],
            'community' => [
                'post', 'like', 'comment', 'follow',
                'gpx_submission', 'gpx_published', 'gpx_approved', 'gpx_title_suggestion',
                'community_subdomain', 'run_connect', 'run_connect_update', 'run_connect_request',
                'run_connect_approved', 'run_connect_rejected', 'run_connect_message',
                'run_connect_cancel', 'run_connect_paid_join',
            ],
            'transaction' => [
                'program_order', 'program_sale', 'wallet_withdrawal', 'wallet_deposit',
                'admin_reward', 'pacer_booking', 'runlink_digital', 'runlink_service',
            ],
            default => [],
        };
    }

    private static function safeRoute(string $name, mixed $parameters = [], ?string $fallback = null): string
    {
        if (Route::has($name)) {
            try {
                return route($name, $parameters);
            } catch (\Throwable $e) {
                // Fall through to fallback
            }
        }

        return $fallback ?? (Route::has('notifications.index') ? route('notifications.index') : '/notifications');
    }
}
