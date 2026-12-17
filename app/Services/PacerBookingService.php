<?php

namespace App\Services;

use App\Enums\PacerBookingStatus;
use App\Enums\PacerStatus;
use App\Helpers\WhatsApp;
use App\Mail\PacerBookingCreated;
use App\Mail\PacerBookingPaid;
use App\Models\AppSettings;
use App\Models\FeeConfig;
use App\Models\Notification;
use App\Models\Pacer;
use App\Models\PacerAddon;
use App\Models\PacerBooking;
use App\Models\PacerBookingAddon;
use App\Models\PacerRate;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class PacerBookingService
{
    public const DEFAULT_FEE_PERCENT = 10.0;

    public const ACCEPT_WINDOW_HOURS = 24;

    public const AUTO_COMPLETE_DAYS = 3;

    public function __construct(
        protected PlatformWalletService $platformWalletService
    ) {}

    public function getPacerFeePercent(): float
    {
        $config = FeeConfig::where('module', 'pacer')
            ->where('is_active', true)
            ->first();

        if ($config !== null) {
            return max(0.0, min(50.0, (float) $config->fee_percentage));
        }

        return self::DEFAULT_FEE_PERCENT;
    }

    /**
     * Calculate immutable pricing purely from database records.
     *
     * @param  array<int, int|string>  $addonIds
     * @return array{subtotal:int,addons_total:int,total:int,fee_percent:float,platform_fee:int,pacer_amount:int,addons:\Illuminate\Support\Collection<int,PacerAddon>}
     */
    public function calculatePricing(PacerRate $rate, array $addonIds = []): array
    {
        $cleanIds = collect($addonIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        $addons = $cleanIds->isNotEmpty()
            ? PacerAddon::where('is_active', true)
                ->whereIn('id', $cleanIds)
                ->where(function ($q) use ($rate) {
                    $q->where('pacer_rate_id', $rate->id)
                        ->orWhere(function ($gq) use ($rate) {
                            $gq->where('pacer_id', $rate->pacer_id)
                                ->whereNull('pacer_rate_id');
                        });
                })
                ->get()
            : collect();

        $subtotal = (int) round((float) $rate->price);
        $addonsTotal = (int) $addons->sum(fn (PacerAddon $a) => (int) round((float) $a->price));
        $total = $subtotal + $addonsTotal;

        if ($total < PacerRate::MIN_PRICE || $total > PacerRate::MAX_PRICE) {
            throw new DomainException(
                'Total transaksi harus antara Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.')
                .' dan Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.'
            );
        }

        $feePercent = $this->getPacerFeePercent();
        $platformFee = (int) round($total * ($feePercent / 100));
        $pacerAmount = $total - $platformFee;

        return [
            'subtotal' => $subtotal,
            'addons_total' => $addonsTotal,
            'total' => $total,
            'fee_percent' => $feePercent,
            'platform_fee' => $platformFee,
            'pacer_amount' => $pacerAmount,
            'addons' => $addons,
        ];
    }

    /**
     * Create a new pending booking and snapshot selected rate & addons.
     *
     * @param  array<int, int|string>  $addonIds
     * @param  array<string, mixed>  $payload
     */
    public function createBooking(
        User $runner,
        Pacer $pacer,
        ?PacerRate $rate,
        array $addonIds,
        array $payload
    ): PacerBooking {
        if (! $pacer->isActive()) {
            throw new DomainException('Pacer ini belum aktif atau masih menunggu verifikasi admin.');
        }

        if ($pacer->user_id === $runner->id) {
            throw new DomainException('Kamu tidak dapat memesan jasa pacer milik sendiri.');
        }

        $hasActiveRates = $pacer->activeRates()->exists();
        if ($rate !== null) {
            if ($rate->pacer_id !== $pacer->id || ! $rate->is_active) {
                throw new DomainException('Tarif yang dipilih tidak valid atau sudah tidak aktif.');
            }
            $pricing = $this->calculatePricing($rate, $addonIds);
        } elseif ($hasActiveRates) {
            throw new DomainException('Silakan pilih salah satu tarif layanan pacer terlebih dahulu.');
        } else {
            // Flexible runner-proposed rate starting from Rp 100.000 + optional platform add-ons
            $fallback = max(PacerRate::MIN_PRICE, (int) round((float) AppSettings::get('pacer_booking_base_price', PacerRate::MIN_PRICE)));
            $subtotal = (isset($payload['custom_price']) && is_numeric($payload['custom_price']))
                ? (int) round((float) $payload['custom_price'])
                : $fallback;

            if ($subtotal < PacerRate::MIN_PRICE || $subtotal > PacerRate::MAX_PRICE) {
                throw new DomainException(
                    'Nominal tarif harus antara Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.')
                    .' dan Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.'
                );
            }

            $cleanAddonIds = collect($addonIds)
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values();

            $dbGlobalAddons = $cleanAddonIds->isNotEmpty()
                ? PacerAddon::where('pacer_id', $pacer->id)
                    ->whereNull('pacer_rate_id')
                    ->where('is_active', true)
                    ->whereIn('id', $cleanAddonIds)
                    ->get()
                : collect();

            $presetCatalog = PacerAddon::SYSTEM_PRESETS;
            $selectedPresets = $dbGlobalAddons->isEmpty()
                ? collect($payload['preset_addon_indexes'] ?? [])
                    ->map(fn ($idx) => (int) $idx)
                    ->unique()
                    ->filter(fn ($idx) => isset($presetCatalog[$idx]))
                    ->map(fn ($idx) => (object) [
                        'id' => null,
                        'name' => $presetCatalog[$idx]['name'],
                        'unit' => $presetCatalog[$idx]['unit'],
                        'price' => (int) $presetCatalog[$idx]['suggested_price'],
                    ])
                    ->values()
                : collect();

            $selectedAddons = $dbGlobalAddons->concat($selectedPresets)->values();
            $addonsTotal = (int) $selectedAddons->sum(fn ($a) => (int) round((float) $a->price));
            $total = $subtotal + $addonsTotal;

            if ($total > PacerRate::MAX_PRICE) {
                throw new DomainException(
                    'Total transaksi tidak boleh melebihi Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.'
                );
            }

            $feePercent = $this->getPacerFeePercent();
            $platformFee = (int) round($total * ($feePercent / 100));
            $pricing = [
                'subtotal' => $subtotal,
                'addons_total' => $addonsTotal,
                'total' => $total,
                'fee_percent' => $feePercent,
                'platform_fee' => $platformFee,
                'pacer_amount' => $total - $platformFee,
                'addons' => $selectedAddons,
            ];
        }

        $distance = $payload['distance'] ?? ($rate?->unitSummary() ?? $pacer->category);
        $targetPace = $payload['target_pace'] ?? $pacer->pace;
        $requestedPace = $payload['requested_pace'] ?? $targetPace;

        $booking = DB::transaction(function () use ($runner, $pacer, $rate, $pricing, $payload, $distance, $targetPace, $requestedPace) {
            $booking = PacerBooking::create([
                'invoice_number' => 'INV-PACER-'.strtoupper(Str::random(10)),
                'runner_id' => $runner->id,
                'pacer_id' => $pacer->id,
                'pacer_rate_id' => $rate?->id,
                'event_name' => $payload['event_name'] ?? null,
                'race_date' => $payload['race_date'] ?? null,
                'distance' => $distance,
                'target_pace' => $targetPace,
                'requested_pace' => $requestedPace,
                'meeting_point' => $payload['meeting_point'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'subtotal_amount' => $pricing['subtotal'],
                'addons_amount' => $pricing['addons_total'],
                'fee_percent' => $pricing['fee_percent'],
                'total_amount' => $pricing['total'],
                'platform_fee_amount' => $pricing['platform_fee'],
                'pacer_amount' => $pricing['pacer_amount'],
                'status' => PacerBookingStatus::PENDING->value,
                'metadata' => array_filter([
                    'rate_label' => $rate?->label ?? 'Layanan Pacing Standar',
                    'pricing_type' => $rate?->pricing_type ?? 'race_package',
                    'meeting_lat' => isset($payload['meeting_lat']) && is_numeric($payload['meeting_lat']) ? round((float) $payload['meeting_lat'], 7) : null,
                    'meeting_lng' => isset($payload['meeting_lng']) && is_numeric($payload['meeting_lng']) ? round((float) $payload['meeting_lng'], 7) : null,
                ], fn ($v) => $v !== null),
            ]);

            foreach ($pricing['addons'] as $addon) {
                PacerBookingAddon::create([
                    'pacer_booking_id' => $booking->id,
                    'pacer_addon_id' => $addon->id,
                    'name' => $addon->name,
                    'unit' => $addon->unit,
                    'price' => (int) round((float) $addon->price),
                ]);
            }

            return $booking->load(['pacer.user', 'runner', 'rate', 'addons']);
        });

        // Notify runner immediately via email & in-app, and notify admins of new order
        $this->notifyInApp(
            $booking->runner_id,
            'Pesanan Pacer Dibuat ('.$booking->invoice_number.')',
            'Pesanan untuk pacer '.($booking->pacer->user->name ?? '-').' total Rp '.number_format((float) $booking->total_amount, 0, ',', '.').' menunggu pembayaran.',
            $booking->id
        );
        $this->safeMail($booking->runner?->email, new PacerBookingCreated($booking));

        $addonSummary = $booking->addons->isNotEmpty()
            ? ' (+'.$booking->addons->count().' add-on)'
            : '';
        $adminMsg = 'Runner '.($booking->runner->name ?? '-').' memesan Pacer '.($booking->pacer->user->name ?? '-').$addonSummary.' senilai Rp '.number_format((float) $booking->total_amount, 0, ',', '.').' (Menunggu Pembayaran).';
        User::where('role', 'admin')->pluck('id')->each(function (int $adminId) use ($booking, $adminMsg) {
            $this->notifyInApp(
                $adminId,
                'Pesanan Pacer Baru ('.$booking->invoice_number.')',
                $adminMsg,
                $booking->id
            );
        });

        return $booking;
    }

    /**
     * Mark a pending booking as paid and lock full funds in platform escrow.
     */
    public function lockEscrowAndNotify(PacerBooking $booking, array $gatewayMeta = []): PacerBooking
    {
        $justLocked = false;

        $booking = DB::transaction(function () use ($booking, $gatewayMeta, &$justLocked) {
            /** @var PacerBooking $lockedBooking */
            $lockedBooking = PacerBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $metadata = is_array($lockedBooking->metadata) ? $lockedBooking->metadata : [];

            if (! empty($metadata['escrow_locked_at'])) {
                return $lockedBooking;
            }

            if (! in_array($lockedBooking->status, [PacerBookingStatus::PENDING->value, PacerBookingStatus::PAID->value], true)) {
                return $lockedBooking;
            }

            $platformWallet = $this->lockPlatformWallet();
            $lockedBefore = (float) $platformWallet->locked_balance;
            $amount = (float) $lockedBooking->total_amount;

            $platformWallet->locked_balance = $lockedBefore + $amount;
            $platformWallet->save();

            WalletTransaction::create([
                'wallet_id' => $platformWallet->id,
                'type' => 'pacer_booking_escrow_lock',
                'amount' => $amount,
                'balance_before' => (float) $platformWallet->balance,
                'balance_after' => (float) $platformWallet->balance,
                'status' => 'completed',
                'reference_type' => PacerBooking::class,
                'reference_id' => $lockedBooking->id,
                'description' => 'Dana escrow ditahan untuk booking pacer '.$lockedBooking->invoice_number,
                'metadata' => array_merge([
                    'invoice_number' => $lockedBooking->invoice_number,
                    'locked_before' => $lockedBefore,
                    'locked_after' => (float) $platformWallet->locked_balance,
                ], $gatewayMeta),
                'processed_at' => now(),
            ]);

            $metadata['escrow_locked_at'] = now()->toISOString();
            if ($gatewayMeta !== []) {
                $metadata['gateway'] = $gatewayMeta;
            }

            $paidAt = $lockedBooking->paid_at ?? now();
            $lockedBooking->update([
                'status' => PacerBookingStatus::PAID->value,
                'paid_at' => $paidAt,
                'accept_deadline_at' => $paidAt->copy()->addHours(self::ACCEPT_WINDOW_HOURS),
                'metadata' => $metadata,
            ]);

            Pacer::whereKey($lockedBooking->pacer_id)->increment('booking_count');
            $justLocked = true;

            return $lockedBooking;
        });

        if (! $justLocked) {
            return $booking;
        }

        $booking->load('pacer.user', 'runner', 'addons');

        // Notifications per §6.4: Runner (in-app + email), Pacer (in-app + WA + email)
        $this->notifyInApp(
            $booking->pacer->user_id,
            'Permintaan Pacer Baru (Lunas)',
            'Booking '.$booking->invoice_number.' sudah dibayar. Segera terima atau tolak dalam 24 jam.',
            $booking->id
        );

        $this->notifyInApp(
            $booking->runner_id,
            'Pembayaran Booking Pacer Berhasil',
            'Dana booking '.$booking->invoice_number.' diamankan di escrow RuangLari. Menunggu konfirmasi pacer (maks. 24 jam).',
            $booking->id
        );

        User::where('role', 'admin')->pluck('id')->each(function (int $adminId) use ($booking) {
            $this->notifyInApp(
                $adminId,
                'Pembayaran Pacer Lunas ('.$booking->invoice_number.')',
                'Dana Rp '.number_format((float) $booking->total_amount, 0, ',', '.').' masuk escrow untuk '.($booking->runner->name ?? '-').' -> Pacer '.($booking->pacer->user->name ?? '-').'.',
                $booking->id
            );
        });

        $this->safeMail($booking->pacer->user->email, new PacerBookingPaid($booking));
        $this->safeMail($booking->runner->email, new PacerBookingPaid($booking));

        $wa = $booking->pacer->whatsapp ?: ($booking->pacer->user->phone ?? null);
        if ($wa) {
            $lines = [
                '*Booking Pacer Baru (Lunas)*',
                'Invoice: '.$booking->invoice_number,
                'Runner: '.($booking->runner->name ?? '-'),
                'Lomba: '.($booking->event_name ?: '-'),
                'Tanggal: '.($booking->race_date ? $booking->race_date->format('d M Y') : '-'),
                'Jarak: '.($booking->distance ?: '-'),
                'Target pace: '.($booking->requested_pace ?: $booking->target_pace ?: '-'),
                'Titik temu: '.($booking->meeting_point ?: '-'),
                'Pendapatan bersih: Rp '.number_format((float) $booking->pacer_amount, 0, ',', '.'),
                '',
                'Harap konfirmasi (Terima/Tolak) maksimal dalam 24 jam di Inbox Pacer RuangLari.',
            ];
            $this->safeWhatsApp($wa, implode("\n", $lines));
        }

        return $booking;
    }

    /**
     * Pacer accepts paid booking within 24h window.
     */
    public function accept(PacerBooking $booking, User $pacerUser): PacerBooking
    {
        $booking = DB::transaction(function () use ($booking, $pacerUser) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->pacer->user_id !== $pacerUser->id) {
                throw new DomainException('Akses ditolak.');
            }

            if ($locked->status !== PacerBookingStatus::PAID->value) {
                throw new DomainException('Booking ini tidak berada dalam status menunggu konfirmasi.');
            }

            if ($locked->accept_deadline_at && now()->gt($locked->accept_deadline_at)) {
                throw new DomainException('Batas waktu konfirmasi 24 jam telah terlewati.');
            }

            $now = now();
            $raceEnd = $locked->race_date
                ? $locked->race_date->copy()->endOfDay()
                : $now->copy()->endOfDay();

            $windowEnd = $raceEnd->copy()->addDays(self::AUTO_COMPLETE_DAYS);

            $locked->update([
                'status' => PacerBookingStatus::ACCEPTED->value,
                'confirmed_at' => $now,
                'auto_complete_at' => $windowEnd,
                'dispute_deadline_at' => $windowEnd,
            ]);

            if ($locked->paid_at) {
                $responseMinutes = max(1, (int) $locked->paid_at->diffInMinutes($now));
                $pacer = $locked->pacer;
                $prevAvg = $pacer->response_time_avg_minutes;
                $newAvg = $prevAvg ? (int) round(($prevAvg + $responseMinutes) / 2) : $responseMinutes;
                $pacer->update(['response_time_avg_minutes' => $newAvg]);
            }

            return $locked;
        });

        $this->notifyInApp(
            $booking->runner_id,
            'Booking Pacer Diterima',
            'Pacer '.$booking->pacer->user->name.' menerima permintaan '.$booking->invoice_number.'. Kontak WhatsApp pacer kini terbuka.',
            $booking->id
        );

        $this->notifyInApp(
            $booking->pacer->user_id,
            'Booking Diterima',
            'Kamu menerima booking '.$booking->invoice_number.'. Pastikan hadir sesuai target pace & support drink.',
            $booking->id
        );

        if ($booking->runner?->phone) {
            $this->safeWhatsApp(
                $booking->runner->phone,
                "*Booking Pacer Diterima*\nInvoice: {$booking->invoice_number}\nPacer: {$booking->pacer->user->name}\nKontak WhatsApp pacer sudah terbuka di halaman profil pacer & daftar booking kamu di RuangLari."
            );
        }

        return $booking;
    }

    /**
     * Pacer declines paid booking -> 100% refund to runner wallet.
     */
    public function decline(PacerBooking $booking, User $pacerUser, ?string $reason = null): PacerBooking
    {
        $booking = DB::transaction(function () use ($booking, $pacerUser, $reason) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->pacer->user_id !== $pacerUser->id) {
                throw new DomainException('Akses ditolak.');
            }

            if ($locked->status !== PacerBookingStatus::PAID->value) {
                throw new DomainException('Hanya booking yang belum diterima yang dapat ditolak.');
            }

            $this->releaseEscrowRefund($locked, (float) $locked->total_amount, 0.0, 0.0, 'Booking ditolak oleh pacer');

            $locked->update([
                'status' => PacerBookingStatus::DECLINED->value,
                'declined_at' => now(),
                'cancel_reason' => $reason,
                'cancelled_by' => 'pacer',
            ]);

            return $locked;
        });

        $this->notifyInApp(
            $booking->runner_id,
            'Booking Ditolak Pacer (Dana Kembali 100%)',
            'Pacer menolak booking '.$booking->invoice_number.'. Dana Rp '.number_format((float) $booking->total_amount, 0, ',', '.').' telah dikembalikan penuh ke dompet RuangLari kamu.',
            $booking->id
        );

        $this->notifyInApp(
            $booking->pacer->user_id,
            'Booking Ditolak',
            'Kamu menolak booking '.$booking->invoice_number.'. Dana runner telah dikembalikan penuh.',
            $booking->id
        );

        if ($booking->runner?->phone) {
            $this->safeWhatsApp(
                $booking->runner->phone,
                "*Booking Pacer Ditolak*\nInvoice: {$booking->invoice_number}\nDana sebesar Rp ".number_format((float) $booking->total_amount, 0, ',', '.')." telah dikembalikan 100% ke saldo dompet RuangLari kamu."
            );
        }

        return $booking;
    }

    /**
     * Complete booking (by runner, pacer after race, or auto-complete job) and release 90/10 funds.
     */
    public function complete(PacerBooking $booking, ?string $actualPace = null, string $actor = 'runner'): PacerBooking
    {
        $booking = DB::transaction(function () use ($booking, $actualPace, $actor) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [
                PacerBookingStatus::PAID->value,
                PacerBookingStatus::ACCEPTED->value,
                PacerBookingStatus::CONFIRMED->value,
            ], true)) {
                throw new DomainException('Booking ini tidak dapat diselesaikan pada status saat ini.');
            }

            $this->releaseEscrowPayout($locked, 'Pencairan booking selesai ('.$actor.')');

            $metadata = is_array($locked->metadata) ? $locked->metadata : [];
            $metadata['completed_by'] = $actor;

            $locked->update([
                'status' => PacerBookingStatus::COMPLETED->value,
                'completed_at' => now(),
                'actual_pace' => $actualPace ?: $locked->actual_pace,
                'metadata' => $metadata,
            ]);

            $locked->pacer->increment('completed_count');
            $locked->pacer->increment('total_races');

            return $locked;
        });

        $this->notifyInApp(
            $booking->runner_id,
            'Booking Pacer Selesai',
            'Booking '.$booking->invoice_number.' telah selesai. Berikan ulasan untuk pacer '.$booking->pacer->user->name.'.',
            $booking->id
        );

        $this->notifyInApp(
            $booking->pacer->user_id,
            'Dana Pacing Cair ke Wallet',
            'Booking '.$booking->invoice_number.' selesai. Dana bersih Rp '.number_format((float) $booking->pacer_amount, 0, ',', '.').' masuk ke saldo wallet kamu.',
            $booking->id
        );

        $wa = $booking->pacer->whatsapp ?: ($booking->pacer->user->phone ?? null);
        if ($wa) {
            $this->safeWhatsApp(
                $wa,
                "*Dana Pacing Cair*\nInvoice: {$booking->invoice_number}\nSaldo sebesar Rp ".number_format((float) $booking->pacer_amount, 0, ',', '.')." (setelah fee {$booking->fee_percent}%) telah masuk ke Wallet RuangLari kamu."
            );
        }

        return $booking;
    }

    /**
     * Cancel booking applying tiered cancellation rules (§3.6).
     */
    public function cancel(PacerBooking $booking, User $actor, ?string $reason = null): PacerBooking
    {
        $isRunner = $booking->runner_id === $actor->id;
        $isPacer = $booking->pacer && $booking->pacer->user_id === $actor->id;
        $isAdmin = $actor->isAdmin();

        if (! $isRunner && ! $isPacer && ! $isAdmin) {
            throw new DomainException('Kamu tidak berhak membatalkan booking ini.');
        }

        $actorRole = $isAdmin ? 'admin' : ($isPacer ? 'pacer' : 'runner');
        $refundSummary = '';

        $booking = DB::transaction(function () use ($booking, $actorRole, $reason, &$refundSummary) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PacerBookingStatus::PENDING->value) {
                $locked->update([
                    'status' => PacerBookingStatus::CANCELLED->value,
                    'cancelled_at' => now(),
                    'cancel_reason' => $reason,
                    'cancelled_by' => $actorRole,
                ]);
                $refundSummary = 'Booking belum dibayar dibatalkan.';

                return $locked;
            }

            if ($locked->status === PacerBookingStatus::PAID->value) {
                $this->releaseEscrowRefund($locked, (float) $locked->total_amount, 0.0, 0.0, 'Pembatalan sebelum pacer menerima');
                $locked->update([
                    'status' => PacerBookingStatus::REFUNDED->value,
                    'cancelled_at' => now(),
                    'cancel_reason' => $reason,
                    'cancelled_by' => $actorRole,
                ]);
                $refundSummary = 'Dana dikembalikan 100% ke dompet runner.';

                return $locked;
            }

            if (in_array($locked->status, [PacerBookingStatus::ACCEPTED->value, PacerBookingStatus::CONFIRMED->value], true)) {
                $total = (float) $locked->total_amount;

                if ($actorRole === 'pacer') {
                    $this->releaseEscrowRefund($locked, $total, 0.0, 0.0, 'Pacer membatalkan setelah menerima');
                    $locked->pacer->increment('violation_count');
                    if ($locked->pacer->fresh()->violation_count >= 2) {
                        $locked->pacer->update([
                            'status' => PacerStatus::SUSPENDED->value,
                            'rejection_note' => 'Dinonaktifkan otomatis karena pembatalan/pelanggaran berulang.',
                        ]);
                    }
                    $locked->update([
                        'status' => PacerBookingStatus::REFUNDED->value,
                        'cancelled_at' => now(),
                        'cancel_reason' => $reason,
                        'cancelled_by' => 'pacer',
                    ]);
                    $refundSummary = 'Pacer membatalkan setelah konfirmasi. Dana 100% kembali ke runner & pelanggaran dicatat.';

                    return $locked;
                }

                // Runner or admin cancelling an accepted booking: check 48-hour threshold
                $lessThan48h = $locked->race_date !== null
                    && now()->diffInHours($locked->race_date->copy()->startOfDay(), false) < 48;

                if ($actorRole === 'runner' && $lessThan48h) {
                    $runnerRefund = round($total * 0.50);
                    $platformFee = round($total * 0.10);
                    $pacerComp = $total - $runnerRefund - $platformFee; // 40%

                    $this->releaseEscrowRefund($locked, $runnerRefund, $pacerComp, $platformFee, 'Pembatalan runner < 48 jam sebelum lomba');
                    $locked->update([
                        'status' => PacerBookingStatus::CANCELLED->value,
                        'cancelled_at' => now(),
                        'cancel_reason' => $reason,
                        'cancelled_by' => 'runner',
                    ]);
                    $refundSummary = 'Pembatalan < 48 jam: 50% kembali ke runner, 40% ke pacer, 10% fee platform.';
                } else {
                    $this->releaseEscrowRefund($locked, $total, 0.0, 0.0, 'Pembatalan > 48 jam sebelum lomba');
                    $locked->update([
                        'status' => PacerBookingStatus::REFUNDED->value,
                        'cancelled_at' => now(),
                        'cancel_reason' => $reason,
                        'cancelled_by' => $actorRole,
                    ]);
                    $refundSummary = 'Pembatalan > 48 jam: dana 100% kembali ke dompet runner.';
                }

                return $locked;
            }

            throw new DomainException('Booking pada status ini tidak dapat dibatalkan.');
        });

        $this->notifyInApp($booking->runner_id, 'Booking Dibatalkan', $booking->invoice_number.': '.$refundSummary, $booking->id);
        $this->notifyInApp($booking->pacer->user_id, 'Booking Dibatalkan', $booking->invoice_number.': '.$refundSummary, $booking->id);

        return $booking;
    }

    /**
     * Runner opens a dispute within 3 days after race date.
     */
    public function openDispute(PacerBooking $booking, User $runner, string $reason, ?string $evidenceUrl = null): PacerBooking
    {
        $booking = DB::transaction(function () use ($booking, $runner, $reason, $evidenceUrl) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->runner_id !== $runner->id) {
                throw new DomainException('Hanya pemesan yang dapat mengajukan sengketa.');
            }

            if (! $locked->canBeDisputed()) {
                throw new DomainException('Booking ini tidak memenuhi syarat atau melewati jendela sengketa 3 hari.');
            }

            $locked->update([
                'status' => PacerBookingStatus::DISPUTED->value,
                'disputed_at' => now(),
                'dispute_reason' => $reason,
                'dispute_evidence_url' => $evidenceUrl,
            ]);

            return $locked;
        });

        $this->notifyInApp(
            $booking->runner_id,
            'Sengketa Dibuka',
            'Laporan sengketa untuk '.$booking->invoice_number.' diterima. Dana ditahan sampai admin memutuskan.',
            $booking->id
        );

        $this->notifyInApp(
            $booking->pacer->user_id,
            'Sengketa Dibuka oleh Runner',
            'Runner membuka sengketa untuk '.$booking->invoice_number.'. Alasan: '.Str::limit($reason, 120),
            $booking->id
        );

        $wa = $booking->pacer->whatsapp ?: ($booking->pacer->user->phone ?? null);
        if ($wa) {
            $this->safeWhatsApp($wa, "*Sengketa Booking Pacer*\nInvoice: {$booking->invoice_number}\nDana sementara ditahan tim RuangLari untuk peninjauan.\nAlasan runner: ".Str::limit($reason, 160));
        }

        // Notify admins in-app
        User::where('role', 'admin')->pluck('id')->each(function (int $adminId) use ($booking) {
            $this->notifyInApp(
                $adminId,
                'Sengketa Booking Pacer Baru',
                'Invoice '.$booking->invoice_number.' memerlukan keputusan sengketa.',
                $booking->id
            );
        });

        return $booking;
    }

    /**
     * Admin resolves a disputed booking.
     * Decision: refund_runner | release_pacer | split_50_50
     */
    public function resolveDispute(PacerBooking $booking, User $admin, string $decision, ?string $note = null): PacerBooking
    {
        if (! $admin->isAdmin()) {
            throw new DomainException('Hanya admin yang dapat menyelesaikan sengketa.');
        }

        $booking = DB::transaction(function () use ($booking, $admin, $decision, $note) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PacerBookingStatus::DISPUTED->value) {
                throw new DomainException('Booking ini tidak sedang dalam status sengketa.');
            }

            $total = (float) $locked->total_amount;
            $metadata = is_array($locked->metadata) ? $locked->metadata : [];
            $metadata['dispute_admin_note'] = $note;

            if ($decision === 'refund_runner') {
                $this->releaseEscrowRefund($locked, $total, 0.0, 0.0, 'Keputusan sengketa admin: refund penuh ke runner');
                $newStatus = PacerBookingStatus::REFUNDED->value;
            } elseif ($decision === 'release_pacer') {
                $this->releaseEscrowPayout($locked, 'Keputusan sengketa admin: dana dicairkan ke pacer');
                $newStatus = PacerBookingStatus::COMPLETED->value;
                $locked->pacer->increment('completed_count');
            } elseif ($decision === 'split_50_50') {
                $runnerRefund = round($total * 0.50);
                $platformFee = round($total * 0.10);
                $pacerShare = $total - $runnerRefund - $platformFee;
                $this->releaseEscrowRefund($locked, $runnerRefund, $pacerShare, $platformFee, 'Keputusan sengketa admin: bagi 50/40/10');
                $newStatus = PacerBookingStatus::REFUNDED->value;
            } else {
                throw new DomainException('Keputusan sengketa tidak dikenal.');
            }

            $locked->update([
                'status' => $newStatus,
                'completed_at' => $newStatus === PacerBookingStatus::COMPLETED->value ? now() : $locked->completed_at,
                'dispute_resolution' => $decision,
                'dispute_resolved_by' => $admin->id,
                'dispute_resolved_at' => now(),
                'metadata' => $metadata,
            ]);

            return $locked;
        });

        $label = match ($decision) {
            'refund_runner' => 'Dana 100% dikembalikan ke runner.',
            'release_pacer' => 'Dana 90% dicairkan ke pacer.',
            'split_50_50' => 'Dana dibagi: 50% ke runner, 40% ke pacer.',
            default => 'Sengketa diselesaikan.',
        };

        $this->notifyInApp($booking->runner_id, 'Keputusan Sengketa Booking', $booking->invoice_number.': '.$label, $booking->id);
        $this->notifyInApp($booking->pacer->user_id, 'Keputusan Sengketa Booking', $booking->invoice_number.': '.$label, $booking->id);

        return $booking;
    }

    /**
     * Expire paid bookings unaccepted after 24 hours and refund runner 100%.
     */
    public function expirePendingRequests(): int
    {
        $expiredIds = PacerBooking::where('status', PacerBookingStatus::PAID->value)
            ->whereNotNull('accept_deadline_at')
            ->where('accept_deadline_at', '<=', now())
            ->pluck('id');

        $count = 0;
        foreach ($expiredIds as $id) {
            try {
                $booking = DB::transaction(function () use ($id) {
                    $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($id)->lockForUpdate()->first();
                    if (! $locked || $locked->status !== PacerBookingStatus::PAID->value) {
                        return null;
                    }

                    $this->releaseEscrowRefund($locked, (float) $locked->total_amount, 0.0, 0.0, 'Permintaan kedaluwarsa lewat 24 jam');
                    $locked->update([
                        'status' => PacerBookingStatus::EXPIRED->value,
                        'cancelled_at' => now(),
                        'cancelled_by' => 'system',
                        'cancel_reason' => 'Pacer tidak merespons dalam 24 jam.',
                    ]);

                    return $locked;
                });

                if ($booking) {
                    $count++;
                    $this->notifyInApp(
                        $booking->runner_id,
                        'Permintaan Pacer Kedaluwarsa (Dana Kembali)',
                        'Pacer tidak merespons '.$booking->invoice_number.' dalam 24 jam. Dana 100% dikembalikan ke dompet RuangLari.',
                        $booking->id
                    );
                    $this->notifyInApp(
                        $booking->pacer->user_id,
                        'Permintaan Kedaluwarsa',
                        'Booking '.$booking->invoice_number.' kedaluwarsa karena melewati batas konfirmasi 24 jam.',
                        $booking->id
                    );
                    if ($booking->runner?->phone) {
                        $this->safeWhatsApp(
                            $booking->runner->phone,
                            "*Booking Pacer Kedaluwarsa*\nInvoice: {$booking->invoice_number}\nPacer belum merespons dalam 24 jam. Dana Rp ".number_format((float) $booking->total_amount, 0, ',', '.')." dikembalikan 100% ke saldo dompet RuangLari kamu."
                        );
                    }
                }
            } catch (\Throwable $e) {
                Log::error('pacer:expire-pending-requests failed for booking #'.$id.': '.$e->getMessage());
            }
        }

        return $count;
    }

    /**
     * Auto-complete accepted bookings past auto_complete_at without dispute.
     */
    public function autoCompleteEligible(): int
    {
        $eligible = PacerBooking::whereIn('status', [
            PacerBookingStatus::ACCEPTED->value,
            PacerBookingStatus::CONFIRMED->value,
        ])
            ->whereNotNull('auto_complete_at')
            ->where('auto_complete_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($eligible as $booking) {
            try {
                $this->complete($booking, $booking->actual_pace, 'auto_complete');
                $count++;
            } catch (\Throwable $e) {
                Log::error('pacer:auto-complete failed for booking #'.$booking->id.': '.$e->getMessage());
            }
        }

        return $count;
    }

    public function recalculatePacerRating(Pacer $pacer): void
    {
        $avg = $pacer->reviews()->avg('rating');
        $pacer->update([
            'avg_rating' => $avg !== null ? round((float) $avg, 2) : null,
        ]);
    }

    protected function lockPlatformWallet(): Wallet
    {
        $wallet = $this->platformWalletService->getPlatformWallet();

        return Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
    }

    protected function lockUserWallet(User $user): Wallet
    {
        $wallet = Wallet::where('user_id', $user->id)->lockForUpdate()->first();
        if (! $wallet) {
            $wallet = Wallet::create([
                'user_id' => $user->id,
                'balance' => 0,
                'locked_balance' => 0,
            ]);
            $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
        }

        return $wallet;
    }

    protected function releaseEscrowPayout(PacerBooking $booking, string $reason): void
    {
        $platformWallet = $this->lockPlatformWallet();
        $amountTotal = (float) $booking->total_amount;
        $feeAmount = (float) $booking->platform_fee_amount;
        $pacerAmount = (float) $booking->pacer_amount;

        $lockedBefore = (float) $platformWallet->locked_balance;
        if ($lockedBefore + 0.01 < $amountTotal) {
            throw new DomainException('Saldo escrow platform tidak mencukupi untuk pencairan.');
        }

        $platformWallet->locked_balance = max(0, $lockedBefore - $amountTotal);
        $platformBalanceBefore = (float) $platformWallet->balance;
        $platformWallet->balance = $platformBalanceBefore + $feeAmount;
        $platformWallet->save();

        WalletTransaction::create([
            'wallet_id' => $platformWallet->id,
            'type' => 'platform_fee_income',
            'amount' => $feeAmount,
            'balance_before' => $platformBalanceBefore,
            'balance_after' => (float) $platformWallet->balance,
            'status' => 'completed',
            'reference_type' => PacerBooking::class,
            'reference_id' => $booking->id,
            'description' => 'Fee platform '.$booking->fee_percent.'% untuk '.$booking->invoice_number.' ('.$reason.')',
            'metadata' => [
                'invoice_number' => $booking->invoice_number,
                'locked_before' => $lockedBefore,
                'locked_after' => (float) $platformWallet->locked_balance,
            ],
            'processed_at' => now(),
        ]);

        $pacerWallet = $this->lockUserWallet($booking->pacer->user);
        $pacerBefore = (float) $pacerWallet->balance;
        $pacerWallet->balance = $pacerBefore + $pacerAmount;
        $pacerWallet->save();

        WalletTransaction::create([
            'wallet_id' => $pacerWallet->id,
            'type' => 'pacer_payout',
            'amount' => $pacerAmount,
            'balance_before' => $pacerBefore,
            'balance_after' => (float) $pacerWallet->balance,
            'status' => 'completed',
            'reference_type' => PacerBooking::class,
            'reference_id' => $booking->id,
            'description' => 'Pencairan jasa pacer '.$booking->invoice_number,
            'metadata' => [
                'invoice_number' => $booking->invoice_number,
                'fee_percent' => $booking->fee_percent,
                'fee_amount' => $feeAmount,
            ],
            'processed_at' => now(),
        ]);
    }

    protected function releaseEscrowRefund(
        PacerBooking $booking,
        float $runnerRefund,
        float $pacerShare,
        float $platformFee,
        string $reason
    ): void {
        $platformWallet = $this->lockPlatformWallet();
        $amountTotal = (float) $booking->total_amount;
        $lockedBefore = (float) $platformWallet->locked_balance;

        if ($lockedBefore + 0.01 < $amountTotal) {
            throw new DomainException('Saldo escrow platform tidak mencukupi untuk pengembalian dana.');
        }

        $platformWallet->locked_balance = max(0, $lockedBefore - $amountTotal);
        $platformBalanceBefore = (float) $platformWallet->balance;
        if ($platformFee > 0) {
            $platformWallet->balance = $platformBalanceBefore + $platformFee;
        }
        $platformWallet->save();

        if ($platformFee > 0) {
            WalletTransaction::create([
                'wallet_id' => $platformWallet->id,
                'type' => 'platform_fee_income',
                'amount' => $platformFee,
                'balance_before' => $platformBalanceBefore,
                'balance_after' => (float) $platformWallet->balance,
                'status' => 'completed',
                'reference_type' => PacerBooking::class,
                'reference_id' => $booking->id,
                'description' => 'Fee platform ('.$reason.') '.$booking->invoice_number,
                'metadata' => ['invoice_number' => $booking->invoice_number],
                'processed_at' => now(),
            ]);
        }

        if ($runnerRefund > 0) {
            $runnerWallet = $this->lockUserWallet($booking->runner);
            $runnerBefore = (float) $runnerWallet->balance;
            $runnerWallet->balance = $runnerBefore + $runnerRefund;
            $runnerWallet->save();

            WalletTransaction::create([
                'wallet_id' => $runnerWallet->id,
                'type' => 'pacer_booking_refund',
                'amount' => $runnerRefund,
                'balance_before' => $runnerBefore,
                'balance_after' => (float) $runnerWallet->balance,
                'status' => 'completed',
                'reference_type' => PacerBooking::class,
                'reference_id' => $booking->id,
                'description' => 'Pengembalian dana booking '.$booking->invoice_number.' ('.$reason.')',
                'metadata' => ['invoice_number' => $booking->invoice_number],
                'processed_at' => now(),
            ]);
        }

        if ($pacerShare > 0) {
            $pacerWallet = $this->lockUserWallet($booking->pacer->user);
            $pacerBefore = (float) $pacerWallet->balance;
            $pacerWallet->balance = $pacerBefore + $pacerShare;
            $pacerWallet->save();

            WalletTransaction::create([
                'wallet_id' => $pacerWallet->id,
                'type' => 'pacer_payout',
                'amount' => $pacerShare,
                'balance_before' => $pacerBefore,
                'balance_after' => (float) $pacerWallet->balance,
                'status' => 'completed',
                'reference_type' => PacerBooking::class,
                'reference_id' => $booking->id,
                'description' => 'Kompensasi pacer '.$booking->invoice_number.' ('.$reason.')',
                'metadata' => ['invoice_number' => $booking->invoice_number],
                'processed_at' => now(),
            ]);
        }
    }

    protected function notifyInApp(int $userId, string $title, string $message, int $bookingId): void
    {
        try {
            Notification::create([
                'user_id' => $userId,
                'type' => 'pacer_booking',
                'title' => $title,
                'message' => $message,
                'reference_type' => PacerBooking::class,
                'reference_id' => $bookingId,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning('PacerBookingService notification failed: '.$e->getMessage());
        }
    }

    protected function safeMail(?string $email, \Illuminate\Mail\Mailable $mailable): void
    {
        if (! $email) {
            return;
        }
        try {
            Mail::to($email)->send($mailable);
        } catch (\Throwable $e) {
            Log::warning('PacerBookingService mail failed: '.$e->getMessage());
        }
    }

    protected function safeWhatsApp(string $phone, string $message): void
    {
        try {
            WhatsApp::send($phone, $message);
        } catch (\Throwable $e) {
            Log::warning('PacerBookingService WA failed: '.$e->getMessage());
        }
    }
}
