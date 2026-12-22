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
use App\Models\PacerBookingPayment;
use App\Models\PacerRate;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Carbon\CarbonInterface;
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

    public const DP_MIN_LEAD_HOURS = 48;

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
     * Resolve payment scheme, DP nominal, and H-1 due date based on service total.
     *
     * @return array{payment_scheme:string,dp_percent:?float,dp_amount:int,balance_due_at:?CarbonInterface}
     */
    public function resolvePaymentSchedule(int $serviceTotal, string $scheme, ?CarbonInterface $sessionAt): array
    {
        $normalized = in_array($scheme, [
            PacerBooking::SCHEME_FULL,
            PacerBooking::SCHEME_DP_30,
            PacerBooking::SCHEME_DP_50,
        ], true) ? $scheme : PacerBooking::SCHEME_FULL;

        if ($normalized === PacerBooking::SCHEME_FULL) {
            return [
                'payment_scheme' => PacerBooking::SCHEME_FULL,
                'dp_percent' => null,
                'dp_amount' => 0,
                'balance_due_at' => null,
            ];
        }

        if ($sessionAt === null || now()->diffInHours($sessionAt, false) < self::DP_MIN_LEAD_HOURS) {
            throw new DomainException('Pembayaran DP hanya tersedia untuk jadwal sesi minimal 48 jam dari sekarang agar pelunasan H-1 tetap memungkinkan. Pilih pembayaran Lunas 100%.');
        }

        $dpPercent = $normalized === PacerBooking::SCHEME_DP_30 ? 30.0 : 50.0;
        $dpAmount = (int) round($serviceTotal * ($dpPercent / 100));

        return [
            'payment_scheme' => $normalized,
            'dp_percent' => $dpPercent,
            'dp_amount' => max(1, min($serviceTotal, $dpAmount)),
            'balance_due_at' => $sessionAt->copy()->subHours(24),
        ];
    }

    /**
     * Parse session_at from session_date + session_time (with legacy race_date fallback).
     */
    protected function parseSessionAt(array $payload): ?Carbon
    {
        $date = $payload['session_date'] ?? $payload['race_date'] ?? null;
        if (! $date) {
            return null;
        }

        $time = trim((string) ($payload['session_time'] ?? ''));
        if ($time !== '' && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
            $parsed = Carbon::parse($date.' '.$time);
            if ($parsed->lt(now())) {
                throw new DomainException('Jadwal sesi harus di masa mendatang.');
            }

            return $parsed;
        }

        return Carbon::parse($date)->startOfDay()->setTime(5, 30);
    }

    /**
     * Calculate immutable service pricing from database records.
     * Race slot and travel/accommodation are direct runner <-> pacer agreements (excluded from RuangLari escrow & fee).
     *
     * @param  array<int, int|string>  $addonIds
     * @return array{subtotal:int,addons_total:int,total:int,fee_percent:float,platform_fee:int,pacer_amount:int,addons:\Illuminate\Support\Collection<int,object>}
     */
    public function calculatePricing(PacerRate $rate, array $addonIds = [], array $presetIndexes = [], array $presetPrices = []): array
    {
        $cleanIds = collect($addonIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        $dbAddons = $cleanIds->isNotEmpty()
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

        $presetAddons = $this->resolvePresetAddons($presetIndexes, $presetPrices);
        $addons = $dbAddons->concat($presetAddons)->values();

        $subtotal = (int) round((float) $rate->price);
        $addonsTotal = (int) $addons->sum(fn ($a) => (int) round((float) $a->price));
        $total = $subtotal + $addonsTotal;

        if ($total < PacerRate::MIN_PRICE || $total > PacerRate::MAX_PRICE) {
            throw new DomainException(
                'Total jasa harus antara Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.')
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
     * Build flexible documentation preset addons where runner proposes price (default 0 = negotiated with pacer).
     *
     * @param  array<int, int|string>  $presetIndexes
     * @param  array<int|string, int|string|null>  $presetPrices
     * @return \Illuminate\Support\Collection<int, object>
     */
    protected function resolvePresetAddons(array $presetIndexes, array $presetPrices)
    {
        $catalog = PacerAddon::SYSTEM_PRESETS;

        return collect($presetIndexes)
            ->map(fn ($idx) => (int) $idx)
            ->unique()
            ->filter(fn ($idx) => isset($catalog[$idx]))
            ->map(function ($idx) use ($catalog, $presetPrices) {
                $rawPrice = $presetPrices[$idx] ?? $presetPrices[(string) $idx] ?? 0;
                $proposed = is_numeric($rawPrice) ? (int) round((float) $rawPrice) : 0;
                $proposed = max(0, min(5000000, $proposed));

                return (object) [
                    'id' => null,
                    'name' => $catalog[$idx]['name'],
                    'unit' => $catalog[$idx]['unit'],
                    'price' => $proposed,
                ];
            })
            ->values();
    }

    /**
     * Create a Request-to-Book inquiry (Rp 0 upfront until pacer confirms availability & quote).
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

        $presetIndexes = is_array($payload['preset_addon_indexes'] ?? null) ? $payload['preset_addon_indexes'] : [];
        $presetPrices = is_array($payload['preset_addon_prices'] ?? null) ? $payload['preset_addon_prices'] : [];

        $hasActiveRates = $pacer->activeRates()->exists();
        if ($rate !== null) {
            if ($rate->pacer_id !== $pacer->id || ! $rate->is_active) {
                throw new DomainException('Tarif yang dipilih tidak valid atau sudah tidak aktif.');
            }
            $pricing = $this->calculatePricing($rate, $addonIds, $presetIndexes, $presetPrices);
        } elseif ($hasActiveRates) {
            throw new DomainException('Silakan pilih salah satu tarif layanan pacer terlebih dahulu.');
        } else {
            $fallback = max(PacerRate::MIN_PRICE, (int) round((float) AppSettings::get('pacer_booking_base_price', PacerRate::MIN_PRICE)));
            $subtotal = (isset($payload['custom_price']) && is_numeric($payload['custom_price']))
                ? (int) round((float) $payload['custom_price'])
                : $fallback;

            if ($subtotal < PacerRate::MIN_PRICE || $subtotal > PacerRate::MAX_PRICE) {
                throw new DomainException(
                    'Nominal tarif jasa harus antara Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.')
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

            $selectedPresets = $dbGlobalAddons->isEmpty()
                ? $this->resolvePresetAddons($presetIndexes, $presetPrices)
                : collect();

            $selectedAddons = $dbGlobalAddons->concat($selectedPresets)->values();
            $addonsTotal = (int) $selectedAddons->sum(fn ($a) => (int) round((float) $a->price));
            $total = $subtotal + $addonsTotal;

            if ($total > PacerRate::MAX_PRICE) {
                throw new DomainException(
                    'Total jasa tidak boleh melebihi Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.'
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

        $sessionAt = $this->parseSessionAt($payload);
        $bookingType = in_array($payload['booking_type'] ?? '', [
            PacerBooking::BOOKING_TYPE_TRAINING,
            PacerBooking::BOOKING_TYPE_RACE,
        ], true)
            ? $payload['booking_type']
            : ($rate?->pricing_type === 'race_package' ? PacerBooking::BOOKING_TYPE_RACE : PacerBooking::BOOKING_TYPE_TRAINING);

        $paymentSchemeInput = (string) ($payload['payment_scheme'] ?? PacerBooking::SCHEME_FULL);
        $schedule = $this->resolvePaymentSchedule($pricing['total'], $paymentSchemeInput, $sessionAt);

        // Direct runner <-> pacer expense references (outside RuangLari escrow & fee)
        $raceSlotStatus = $bookingType === PacerBooking::BOOKING_TYPE_RACE
            ? (in_array($payload['race_slot_status'] ?? '', ['provided_by_runner', 'direct_settlement'], true) ? $payload['race_slot_status'] : 'provided_by_runner')
            : 'none';
        $raceSlotAmount = ($raceSlotStatus === 'direct_settlement' && isset($payload['race_slot_amount']) && is_numeric($payload['race_slot_amount']))
            ? max(0, (int) round((float) $payload['race_slot_amount']))
            : 0;
        $raceSlotNote = ($raceSlotStatus !== 'none' && ! empty($payload['race_slot_note']))
            ? trim((string) $payload['race_slot_note'])
            : null;

        $travelStatus = in_array($payload['travel_accommodation_status'] ?? '', ['provided_by_runner', 'direct_settlement'], true)
            ? $payload['travel_accommodation_status']
            : 'none';
        $travelAmount = ($travelStatus === 'direct_settlement' && isset($payload['travel_accommodation_amount']) && is_numeric($payload['travel_accommodation_amount']))
            ? max(0, (int) round((float) $payload['travel_accommodation_amount']))
            : 0;
        $travelNote = ($travelStatus !== 'none' && ! empty($payload['travel_accommodation_note']))
            ? trim((string) $payload['travel_accommodation_note'])
            : null;

        $distance = $payload['distance'] ?? ($rate?->unitSummary() ?? $pacer->category);
        $targetPace = $payload['target_pace'] ?? $pacer->pace;
        $requestedPace = $payload['requested_pace'] ?? $targetPace;

        $booking = DB::transaction(function () use (
            $runner,
            $pacer,
            $rate,
            $bookingType,
            $sessionAt,
            $pricing,
            $schedule,
            $payload,
            $distance,
            $targetPace,
            $requestedPace,
            $raceSlotStatus,
            $raceSlotAmount,
            $raceSlotNote,
            $travelStatus,
            $travelAmount,
            $travelNote
        ) {
            $booking = PacerBooking::create([
                'invoice_number' => 'INV-PACER-'.strtoupper(Str::random(10)),
                'runner_id' => $runner->id,
                'pacer_id' => $pacer->id,
                'pacer_rate_id' => $rate?->id,
                'booking_type' => $bookingType,
                'event_name' => $payload['event_name'] ?? null,
                'race_date' => $sessionAt?->toDateString(),
                'session_at' => $sessionAt,
                'distance' => $distance,
                'target_pace' => $targetPace,
                'requested_pace' => $requestedPace,
                'meeting_point' => $payload['meeting_point'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'race_slot_status' => $raceSlotStatus,
                'race_slot_amount' => $raceSlotAmount,
                'race_slot_note' => $raceSlotNote,
                'travel_accommodation_status' => $travelStatus,
                'travel_accommodation_amount' => $travelAmount,
                'travel_accommodation_note' => $travelNote,
                'subtotal_amount' => $pricing['subtotal'],
                'addons_amount' => $pricing['addons_total'],
                'fee_percent' => $pricing['fee_percent'],
                'payment_scheme' => $schedule['payment_scheme'],
                'dp_percent' => $schedule['dp_percent'],
                'dp_amount' => $schedule['dp_amount'],
                'total_amount' => $pricing['total'],
                'paid_amount' => 0,
                'remaining_amount' => $pricing['total'],
                'balance_due_at' => $schedule['balance_due_at'],
                'platform_fee_amount' => $pricing['platform_fee'],
                'pacer_amount' => $pricing['pacer_amount'],
                'status' => PacerBookingStatus::REQUESTED->value,
                'accept_deadline_at' => now()->addHours(self::ACCEPT_WINDOW_HOURS),
                'metadata' => array_filter([
                    'rate_label' => $rate?->label ?? 'Layanan Pacing Fleksibel',
                    'pricing_type' => $rate?->pricing_type ?? ($bookingType === PacerBooking::BOOKING_TYPE_RACE ? 'race_package' : 'hourly'),
                    'meeting_lat' => isset($payload['meeting_lat']) && is_numeric($payload['meeting_lat']) ? round((float) $payload['meeting_lat'], 7) : null,
                    'meeting_lng' => isset($payload['meeting_lng']) && is_numeric($payload['meeting_lng']) ? round((float) $payload['meeting_lng'], 7) : null,
                    'has_negotiable_addon' => $pricing['addons']->contains(fn ($a) => (int) round((float) $a->price) === 0),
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

        // Notify runner, pacer, and admins about the new availability request (Rp 0 charged yet)
        $this->notifyInApp(
            $booking->runner_id,
            'Permintaan Ketersediaan Terkirim ('.$booking->invoice_number.')',
            'Jadwal kamu sedang dicek oleh pacer '.($booking->pacer->user->name ?? '-').'. Pembayaran '.$booking->paymentSchemeLabel().' baru dilakukan setelah pacer menyetujui (maks. 24 jam).',
            $booking->id
        );

        $this->notifyInApp(
            $booking->pacer->user_id,
            'Permintaan Cek Ketersediaan Baru ('.$booking->invoice_number.')',
            'Runner '.($booking->runner->name ?? '-').' menanyakan jadwal '.$booking->sessionScheduleLabel().' untuk '.($booking->event_name ?: 'sesi lari').'. Tinjau & konfirmasi dalam 24 jam.',
            $booking->id
        );

        $this->safeMail($booking->runner?->email, new PacerBookingCreated($booking));

        $wa = $booking->pacer->whatsapp ?: ($booking->pacer->user->phone ?? null);
        if ($wa) {
            $lines = [
                '*Permintaan Cek Ketersediaan Pacer*',
                'Invoice: '.$booking->invoice_number,
                'Runner: '.($booking->runner->name ?? '-'),
                'Jenis: '.($booking->isRaceBooking() ? 'Race / Lomba' : 'Sesi Latihan'),
                'Sesi: '.($booking->event_name ?: '-'),
                'Jadwal: '.$booking->sessionScheduleLabel(),
                'Jarak: '.($booking->distance ?: '-'),
                'Target pace: '.($booking->requested_pace ?: $booking->target_pace ?: '-'),
                'Titik temu: '.($booking->meeting_point ?: '-'),
                'Skema bayar: '.$booking->paymentSchemeLabel(),
                'Usulan jasa: Rp '.number_format((float) $booking->total_amount, 0, ',', '.'),
                '',
                'Buka Inbox Pacer RuangLari untuk menyetujui ketersediaan atau menyesuaikan rincian harga (maks. 24 jam).',
            ];
            $this->safeWhatsApp($wa, implode("\n", $lines));
        }

        User::where('role', 'admin')->pluck('id')->each(function (int $adminId) use ($booking) {
            $this->notifyInApp(
                $adminId,
                'Cek Ketersediaan Pacer ('.$booking->invoice_number.')',
                'Runner '.($booking->runner->name ?? '-').' mengajukan jadwal ke Pacer '.($booking->pacer->user->name ?? '-').' ('.$booking->paymentSchemeLabel().').',
                $booking->id
            );
        });

        return $booking;
    }

    /**
     * Pacer confirms availability and optionally revises service / addon prices before runner pays.
     *
     * @param  array<string, mixed>  $quote
     */
    public function approveAvailabilityAndQuote(PacerBooking $booking, User $pacerUser, array $quote = []): PacerBooking
    {
        $priceRevised = false;

        $booking = DB::transaction(function () use ($booking, $pacerUser, $quote, &$priceRevised) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::with(['pacer.user', 'runner', 'addons'])->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->pacer->user_id !== $pacerUser->id) {
                throw new DomainException('Akses ditolak.');
            }

            if ($locked->status !== PacerBookingStatus::REQUESTED->value) {
                throw new DomainException('Booking ini tidak berada pada tahap cek ketersediaan.');
            }

            if ($locked->accept_deadline_at && now()->gt($locked->accept_deadline_at)) {
                throw new DomainException('Batas waktu konfirmasi 24 jam telah terlewati.');
            }

            $origSubtotal = (int) round((float) $locked->subtotal_amount);
            $origAddonsTotal = (int) round((float) $locked->addons_amount);
            $origTotal = (int) round((float) $locked->total_amount);

            $newSubtotal = isset($quote['subtotal_amount']) && is_numeric($quote['subtotal_amount'])
                ? (int) round((float) $quote['subtotal_amount'])
                : $origSubtotal;

            if ($newSubtotal < PacerRate::MIN_PRICE || $newSubtotal > PacerRate::MAX_PRICE) {
                throw new DomainException(
                    'Tarif jasa pacer harus antara Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.')
                    .' dan Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.'
                );
            }

            $addonPrices = is_array($quote['addon_prices'] ?? null) ? $quote['addon_prices'] : [];
            $newAddonsTotal = 0;
            foreach ($locked->addons as $addon) {
                $curr = (int) round((float) $addon->price);
                if (array_key_exists($addon->id, $addonPrices) && is_numeric($addonPrices[$addon->id])) {
                    $updatedPrice = max(0, min(5000000, (int) round((float) $addonPrices[$addon->id])));
                    if ($updatedPrice !== $curr) {
                        $addon->update(['price' => $updatedPrice]);
                        $priceRevised = true;
                    }
                    $newAddonsTotal += $updatedPrice;
                } else {
                    $newAddonsTotal += $curr;
                }
            }

            $newTotal = $newSubtotal + $newAddonsTotal;
            if ($newTotal > PacerRate::MAX_PRICE) {
                throw new DomainException('Total jasa tidak boleh melebihi Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.');
            }

            if ($newSubtotal !== $origSubtotal || $newAddonsTotal !== $origAddonsTotal) {
                $priceRevised = true;
            }

            $feePercent = (float) $locked->fee_percent;
            $platformFee = (int) round($newTotal * ($feePercent / 100));
            $pacerAmount = $newTotal - $platformFee;

            $dpAmount = $locked->isDpScheme()
                ? max(1, min($newTotal, (int) round($newTotal * (((float) $locked->dp_percent) / 100))))
                : 0;

            $metadata = is_array($locked->metadata) ? $locked->metadata : [];
            if ($priceRevised) {
                $metadata['original_subtotal'] = $metadata['original_subtotal'] ?? $origSubtotal;
                $metadata['original_addons_total'] = $metadata['original_addons_total'] ?? $origAddonsTotal;
                $metadata['original_total'] = $metadata['original_total'] ?? $origTotal;
                $metadata['price_revised'] = true;
            }
            if (! empty($quote['quote_note'])) {
                $metadata['quote_note'] = trim((string) $quote['quote_note']);
            }
            $metadata['has_negotiable_addon'] = false;

            $raceSlotAmount = $locked->race_slot_amount;
            $raceSlotNote = $locked->race_slot_note;
            if ($locked->isRaceBooking()) {
                if (isset($quote['race_slot_amount']) && is_numeric($quote['race_slot_amount']) && $locked->race_slot_status === 'direct_settlement') {
                    $raceSlotAmount = max(0, (int) round((float) $quote['race_slot_amount']));
                }
                if (array_key_exists('race_slot_note', $quote)) {
                    $raceSlotNote = trim((string) $quote['race_slot_note']) ?: $raceSlotNote;
                }
            }

            $travelAmount = $locked->travel_accommodation_amount;
            $travelNote = $locked->travel_accommodation_note;
            if (isset($quote['travel_accommodation_amount']) && is_numeric($quote['travel_accommodation_amount']) && $locked->travel_accommodation_status === 'direct_settlement') {
                $travelAmount = max(0, (int) round((float) $quote['travel_accommodation_amount']));
            }
            if (array_key_exists('travel_accommodation_note', $quote)) {
                $travelNote = trim((string) $quote['travel_accommodation_note']) ?: $travelNote;
            }

            $now = now();
            $locked->update([
                'subtotal_amount' => $newSubtotal,
                'addons_amount' => $newAddonsTotal,
                'total_amount' => $newTotal,
                'dp_amount' => $dpAmount,
                'remaining_amount' => $newTotal,
                'platform_fee_amount' => $platformFee,
                'pacer_amount' => $pacerAmount,
                'race_slot_amount' => $raceSlotAmount,
                'race_slot_note' => $raceSlotNote,
                'travel_accommodation_amount' => $travelAmount,
                'travel_accommodation_note' => $travelNote,
                'status' => PacerBookingStatus::AWAITING_PAYMENT->value,
                'confirmed_at' => $now,
                'quoted_at' => $now,
                'accept_deadline_at' => null,
                'metadata' => $metadata,
            ]);

            $responseMinutes = max(1, (int) $locked->created_at->diffInMinutes($now));
            $pacer = $locked->pacer;
            $prevAvg = $pacer->response_time_avg_minutes;
            $newAvg = $prevAvg ? (int) round(($prevAvg + $responseMinutes) / 2) : $responseMinutes;
            $pacer->update(['response_time_avg_minutes' => $newAvg]);

            return $locked->load(['pacer.user', 'runner', 'addons']);
        });

        $payNow = $booking->isDpScheme() ? (float) $booking->dp_amount : (float) $booking->total_amount;
        $labelHarga = $priceRevised
            ? 'Pacer menyetujui jadwal dengan penyesuaian harga final Rp '.number_format((float) $booking->total_amount, 0, ',', '.').'.'
            : 'Pacer menyetujui jadwal & harga Rp '.number_format((float) $booking->total_amount, 0, ',', '.').'.';

        $this->notifyInApp(
            $booking->runner_id,
            'Pacer Tersedia! Silakan Lanjutkan Pembayaran',
            $booking->invoice_number.': '.$labelHarga.' Bayar '.$booking->paymentSchemeLabel().' sebesar Rp '.number_format($payNow, 0, ',', '.').' untuk membuka kontak WhatsApp.',
            $booking->id
        );

        $this->notifyInApp(
            $booking->pacer->user_id,
            'Penawaran Dikirim ke Runner',
            'Kamu menyetujui jadwal '.$booking->invoice_number.'. Kontak WhatsApp terbuka otomatis begitu runner menyelesaikan pembayaran '.$booking->paymentSchemeLabel().'.',
            $booking->id
        );

        if ($booking->runner?->phone) {
            $this->safeWhatsApp(
                $booking->runner->phone,
                "*Pacer Tersedia untuk Jadwal Kamu*\nInvoice: {$booking->invoice_number}\n{$labelHarga}\nTotal yang dibayar sekarang ({$booking->paymentSchemeLabel()}): Rp ".number_format($payNow, 0, ',', '.')."\n\nBuka halaman Booking Pacer Saya di RuangLari untuk menyetujui & menyelesaikan pembayaran."
            );
        }

        return $booking;
    }

    /**
     * Create or reuse a pending payment leg (full | dp | balance) for Midtrans Snap.
     */
    public function preparePaymentLeg(PacerBooking $booking, string $paymentType): PacerBookingPayment
    {
        return DB::transaction(function () use ($booking, $paymentType) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($paymentType === PacerBookingPayment::TYPE_BALANCE) {
                if (! $locked->hasBalanceDue()) {
                    throw new DomainException('Tidak ada sisa pelunasan pada booking ini.');
                }
                $amount = (int) round($locked->effectiveRemainingAmount());
            } elseif ($paymentType === PacerBookingPayment::TYPE_DP) {
                if (! $locked->isDpScheme()) {
                    throw new DomainException('Booking ini menggunakan skema pembayaran penuh.');
                }
                $amount = (int) round((float) $locked->dp_amount);
            } else {
                $amount = (int) round((float) $locked->total_amount);
            }

            if ($amount <= 0) {
                throw new DomainException('Nominal pembayaran tidak valid.');
            }

            $existing = $locked->payments()
                ->where('payment_type', $paymentType)
                ->where('status', PacerBookingPayment::STATUS_PENDING)
                ->whereRaw('ABS(amount - ?) < 1', [$amount])
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing;
            }

            // Expire older mismatched pending payments of the same type
            $locked->payments()
                ->where('payment_type', $paymentType)
                ->where('status', PacerBookingPayment::STATUS_PENDING)
                ->update(['status' => PacerBookingPayment::STATUS_CANCELLED]);

            return PacerBookingPayment::create([
                'pacer_booking_id' => $locked->id,
                'payment_type' => $paymentType,
                'amount' => $amount,
                'status' => PacerBookingPayment::STATUS_PENDING,
            ]);
        });
    }

    /**
     * Lock a verified Midtrans payment leg into platform escrow (idempotent per payment row).
     */
    public function lockPaymentEscrow(PacerBookingPayment $payment, array $gatewayMeta = []): PacerBooking
    {
        $justLocked = false;
        $isFirstPayment = false;
        $unlockedContact = false;
        $legType = $payment->payment_type;

        $booking = DB::transaction(function () use ($payment, $gatewayMeta, &$justLocked, &$isFirstPayment, &$unlockedContact, &$legType) {
            /** @var PacerBookingPayment $lockedPayment */
            $lockedPayment = PacerBookingPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($lockedPayment->escrow_locked_at !== null) {
                return PacerBooking::findOrFail($lockedPayment->pacer_booking_id);
            }

            /** @var PacerBooking $lockedBooking */
            $lockedBooking = PacerBooking::whereKey($lockedPayment->pacer_booking_id)->lockForUpdate()->firstOrFail();
            if (in_array($lockedBooking->status, [
                PacerBookingStatus::CANCELLED->value,
                PacerBookingStatus::DECLINED->value,
                PacerBookingStatus::REFUNDED->value,
                PacerBookingStatus::EXPIRED->value,
            ], true)) {
                return $lockedBooking;
            }

            $legType = $lockedPayment->payment_type;
            $amount = (float) $lockedPayment->amount;
            $platformWallet = $this->lockPlatformWallet();
            $lockedBefore = (float) $platformWallet->locked_balance;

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
                'description' => 'Dana escrow ('.$lockedPayment->typeLabel().') untuk booking '.$lockedBooking->invoice_number,
                'metadata' => array_merge([
                    'invoice_number' => $lockedBooking->invoice_number,
                    'payment_id' => $lockedPayment->id,
                    'payment_type' => $legType,
                    'midtrans_order_id' => $lockedPayment->midtrans_order_id,
                    'locked_before' => $lockedBefore,
                    'locked_after' => (float) $platformWallet->locked_balance,
                ], $gatewayMeta),
                'processed_at' => now(),
            ]);

            $now = now();
            $lockedPayment->update([
                'status' => PacerBookingPayment::STATUS_PAID,
                'paid_at' => $lockedPayment->paid_at ?? $now,
                'escrow_locked_at' => $now,
                'gateway_meta' => $gatewayMeta !== [] ? $gatewayMeta : $lockedPayment->gateway_meta,
            ]);

            $isFirstPayment = ((float) $lockedBooking->paid_amount <= 0.01);
            $newPaidAmount = min((float) $lockedBooking->total_amount, (float) $lockedBooking->paid_amount + $amount);
            $newRemaining = max(0.0, (float) $lockedBooking->total_amount - $newPaidAmount);

            $metadata = is_array($lockedBooking->metadata) ? $lockedBooking->metadata : [];
            $metadata['escrow_locked_at'] = $metadata['escrow_locked_at'] ?? $now->toISOString();
            if ($gatewayMeta !== []) {
                $metadata['gateway'] = $gatewayMeta;
            }

            $updates = [
                'paid_amount' => $newPaidAmount,
                'remaining_amount' => $newRemaining,
                'paid_at' => $lockedBooking->paid_at ?? $now,
                'quote_approved_at' => $lockedBooking->quote_approved_at ?? $now,
                'metadata' => $metadata,
            ];

            if ($legType === PacerBookingPayment::TYPE_BALANCE || $newRemaining <= 0.01) {
                $updates['balance_paid_at'] = $now;
            }

            if ($lockedBooking->status === PacerBookingStatus::AWAITING_PAYMENT->value) {
                $sessionEnd = $lockedBooking->effectiveSessionAt() ?? $now->copy()->endOfDay();
                $windowEnd = $sessionEnd->copy()->addDays(self::AUTO_COMPLETE_DAYS);
                $updates['status'] = PacerBookingStatus::ACCEPTED->value;
                $updates['confirmed_at'] = $lockedBooking->confirmed_at ?? $now;
                $updates['auto_complete_at'] = $windowEnd;
                $updates['dispute_deadline_at'] = $windowEnd;
                $unlockedContact = true;
            } elseif ($lockedBooking->status === PacerBookingStatus::PENDING->value) {
                $updates['status'] = PacerBookingStatus::PAID->value;
                $updates['accept_deadline_at'] = $now->copy()->addHours(self::ACCEPT_WINDOW_HOURS);
            }

            $lockedBooking->update($updates);

            if ($isFirstPayment) {
                Pacer::whereKey($lockedBooking->pacer_id)->increment('booking_count');
            }

            $justLocked = true;

            return $lockedBooking;
        });

        if (! $justLocked) {
            return $booking;
        }

        $booking->load('pacer.user', 'runner', 'addons');

        if ($legType === PacerBookingPayment::TYPE_BALANCE) {
            $this->notifyInApp(
                $booking->runner_id,
                'Pelunasan Booking Berhasil',
                'Pembayaran sisa untuk '.$booking->invoice_number.' sudah lunas dan diamankan di escrow RuangLari.',
                $booking->id
            );
            $this->notifyInApp(
                $booking->pacer->user_id,
                'Booking Sudah Lunas',
                'Runner telah melunasi sisa tagihan '.$booking->invoice_number.'. Dana escrow kini 100% penuh.',
                $booking->id
            );
        } elseif ($unlockedContact) {
            $paidLabel = $booking->paymentStatusLabel();
            $extraBalance = $booking->hasBalanceDue()
                ? ' Sisa Rp '.number_format($booking->effectiveRemainingAmount(), 0, ',', '.').' jatuh tempo '.($booking->balance_due_at?->format('d M Y, H:i').' WIB' ?? 'H-1').'.'
                : '';

            $this->notifyInApp(
                $booking->runner_id,
                'Pembayaran Berhasil & Kontak Pacer Terbuka',
                'Booking '.$booking->invoice_number.' ('.$paidLabel.') aktif! Kontak WhatsApp pacer kini dapat diakses.'.$extraBalance,
                $booking->id
            );
            $this->notifyInApp(
                $booking->pacer->user_id,
                'Pembayaran Masuk & Booking Aktif',
                'Runner telah membayar '.$paidLabel.' untuk '.$booking->invoice_number.'. Kontak koordinasi runner kini terbuka.'.$extraBalance,
                $booking->id
            );

            $this->safeMail($booking->pacer->user->email, new PacerBookingPaid($booking));
            $this->safeMail($booking->runner->email, new PacerBookingPaid($booking));

            $waPacer = $booking->pacer->whatsapp ?: ($booking->pacer->user->phone ?? null);
            if ($waPacer) {
                $this->safeWhatsApp(
                    $waPacer,
                    "*Booking Pacer Aktif ({$paidLabel})*\nInvoice: {$booking->invoice_number}\nRunner: ".($booking->runner->name ?? '-')."\nJadwal: {$booking->sessionScheduleLabel()}\nTitik temu: ".($booking->meeting_point ?: '-')."\nKontak runner sudah terbuka di Inbox Pacer RuangLari.{$extraBalance}"
                );
            }
            if ($booking->runner?->phone) {
                $this->safeWhatsApp(
                    $booking->runner->phone,
                    "*Pembayaran Berhasil ({$paidLabel})*\nInvoice: {$booking->invoice_number}\nPacer: {$booking->pacer->user->name}\nJadwal: {$booking->sessionScheduleLabel()}\nKontak WhatsApp pacer sudah terbuka di Booking Pacer Saya RuangLari.{$extraBalance}"
                );
            }
        } else {
            // Legacy pending -> paid notification path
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
            $this->safeMail($booking->pacer->user->email, new PacerBookingPaid($booking));
            $this->safeMail($booking->runner->email, new PacerBookingPaid($booking));
        }

        User::where('role', 'admin')->pluck('id')->each(function (int $adminId) use ($booking, $legType) {
            $this->notifyInApp(
                $adminId,
                'Pembayaran Pacer ('.$booking->invoice_number.')',
                'Pembayaran '.$legType.' masuk untuk '.($booking->runner->name ?? '-').' -> Pacer '.($booking->pacer->user->name ?? '-').' ('.$booking->paymentStatusLabel().').',
                $booking->id
            );
        });

        return $booking;
    }

    /**
     * Backward-compatible escrow lock for legacy single-payment bookings.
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
                'paid_amount' => $amount,
                'remaining_amount' => 0,
                'paid_at' => $paidAt,
                'balance_paid_at' => $paidAt,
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

        $this->safeMail($booking->pacer->user->email, new PacerBookingPaid($booking));
        $this->safeMail($booking->runner->email, new PacerBookingPaid($booking));

        return $booking;
    }

    /**
     * Pacer accepts a booking (legacy paid booking within 24h window).
     */
    public function accept(PacerBooking $booking, User $pacerUser): PacerBooking
    {
        if ($booking->status === PacerBookingStatus::REQUESTED->value) {
            return $this->approveAvailabilityAndQuote($booking, $pacerUser);
        }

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
            $sessionEnd = $locked->effectiveSessionAt() ?? $now->copy()->endOfDay();
            $windowEnd = $sessionEnd->copy()->addDays(self::AUTO_COMPLETE_DAYS);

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
     * Pacer declines booking (REQUESTED / AWAITING_PAYMENT without escrow, or legacy PAID with 100% refund).
     */
    public function decline(PacerBooking $booking, User $pacerUser, ?string $reason = null): PacerBooking
    {
        $hadEscrow = false;

        $booking = DB::transaction(function () use ($booking, $pacerUser, $reason, &$hadEscrow) {
            /** @var PacerBooking $locked */
            $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->pacer->user_id !== $pacerUser->id) {
                throw new DomainException('Akses ditolak.');
            }

            if (! in_array($locked->status, [
                PacerBookingStatus::REQUESTED->value,
                PacerBookingStatus::AWAITING_PAYMENT->value,
                PacerBookingStatus::PAID->value,
            ], true)) {
                throw new DomainException('Hanya booking yang belum berjalan yang dapat ditolak.');
            }

            $escrow = $locked->escrowAmount();
            if ($escrow > 0) {
                $this->releaseEscrowRefund($locked, $escrow, 0.0, 0.0, 'Booking ditolak oleh pacer');
                $hadEscrow = true;
            }

            $locked->payments()
                ->where('status', PacerBookingPayment::STATUS_PENDING)
                ->update(['status' => PacerBookingPayment::STATUS_CANCELLED]);

            $locked->update([
                'status' => PacerBookingStatus::DECLINED->value,
                'declined_at' => now(),
                'cancel_reason' => $reason,
                'cancelled_by' => 'pacer',
            ]);

            return $locked;
        });

        $runnerMsg = $hadEscrow
            ? 'Pacer menolak booking '.$booking->invoice_number.'. Dana Rp '.number_format($booking->escrowAmount(), 0, ',', '.').' telah dikembalikan penuh ke dompet RuangLari kamu.'
            : 'Pacer belum tersedia untuk jadwal '.$booking->sessionScheduleLabel().' ('.$booking->invoice_number.'). Tidak ada dana yang dipotong.';

        $this->notifyInApp(
            $booking->runner_id,
            $hadEscrow ? 'Booking Ditolak Pacer (Dana Kembali 100%)' : 'Jadwal Pacer Tidak Tersedia',
            $runnerMsg,
            $booking->id
        );

        $this->notifyInApp(
            $booking->pacer->user_id,
            'Permintaan Ditolak',
            'Kamu menolak permintaan '.$booking->invoice_number.'.',
            $booking->id
        );

        if ($booking->runner?->phone) {
            $this->safeWhatsApp($booking->runner->phone, "*Update Booking Pacer*\n{$runnerMsg}");
        }

        return $booking;
    }

    /**
     * Complete booking (requires full settlement) and release escrow funds to pacer & platform.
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

            if ($locked->hasBalanceDue()) {
                throw new DomainException('Sisa pelunasan sebesar Rp '.number_format($locked->effectiveRemainingAmount(), 0, ',', '.').' belum dibayar. Selesaikan pelunasan terlebih dahulu.');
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
     * Cancel booking applying tiered cancellation rules strictly against actual escrow paid_amount.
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

            if (in_array($locked->status, [
                PacerBookingStatus::REQUESTED->value,
                PacerBookingStatus::AWAITING_PAYMENT->value,
                PacerBookingStatus::PENDING->value,
            ], true)) {
                $locked->payments()
                    ->where('status', PacerBookingPayment::STATUS_PENDING)
                    ->update(['status' => PacerBookingPayment::STATUS_CANCELLED]);

                $locked->update([
                    'status' => PacerBookingStatus::CANCELLED->value,
                    'cancelled_at' => now(),
                    'cancel_reason' => $reason,
                    'cancelled_by' => $actorRole,
                ]);
                $refundSummary = 'Booking dibatalkan (belum ada pembayaran yang dipotong).';

                return $locked;
            }

            if ($locked->status === PacerBookingStatus::PAID->value) {
                $escrow = $locked->escrowAmount();
                $this->releaseEscrowRefund($locked, $escrow, 0.0, 0.0, 'Pembatalan sebelum pacer menerima');
                $locked->update([
                    'status' => PacerBookingStatus::REFUNDED->value,
                    'cancelled_at' => now(),
                    'cancel_reason' => $reason,
                    'cancelled_by' => $actorRole,
                ]);
                $refundSummary = 'Dana Rp '.number_format($escrow, 0, ',', '.').' dikembalikan 100% ke dompet runner.';

                return $locked;
            }

            if (in_array($locked->status, [PacerBookingStatus::ACCEPTED->value, PacerBookingStatus::CONFIRMED->value], true)) {
                $escrow = $locked->escrowAmount();

                $locked->payments()
                    ->where('status', PacerBookingPayment::STATUS_PENDING)
                    ->update(['status' => PacerBookingPayment::STATUS_CANCELLED]);

                if ($actorRole === 'pacer') {
                    $this->releaseEscrowRefund($locked, $escrow, 0.0, 0.0, 'Pacer membatalkan setelah menerima');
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
                    $refundSummary = 'Pacer membatalkan setelah konfirmasi. Dana escrow Rp '.number_format($escrow, 0, ',', '.').' kembali 100% ke runner & pelanggaran dicatat.';

                    return $locked;
                }

                $sessionAt = $locked->effectiveSessionAt();
                $lessThan48h = $sessionAt !== null && now()->diffInHours($sessionAt, false) < 48;

                if ($actorRole === 'runner' && $lessThan48h) {
                    $runnerRefund = round($escrow * 0.50);
                    $platformFee = round($escrow * 0.10);
                    $pacerComp = $escrow - $runnerRefund - $platformFee; // 40%

                    $this->releaseEscrowRefund($locked, $runnerRefund, $pacerComp, $platformFee, 'Pembatalan runner < 48 jam sebelum sesi');
                    $locked->update([
                        'status' => PacerBookingStatus::CANCELLED->value,
                        'cancelled_at' => now(),
                        'cancel_reason' => $reason,
                        'cancelled_by' => 'runner',
                    ]);
                    $refundSummary = 'Pembatalan < 48 jam dari dana escrow Rp '.number_format($escrow, 0, ',', '.').': 50% kembali ke runner, 40% ke pacer, 10% fee platform.';
                } else {
                    $this->releaseEscrowRefund($locked, $escrow, 0.0, 0.0, 'Pembatalan >= 48 jam sebelum sesi');
                    $locked->update([
                        'status' => PacerBookingStatus::REFUNDED->value,
                        'cancelled_at' => now(),
                        'cancel_reason' => $reason,
                        'cancelled_by' => $actorRole,
                    ]);
                    $refundSummary = 'Pembatalan >= 48 jam: dana escrow Rp '.number_format($escrow, 0, ',', '.').' kembali 100% ke dompet runner.';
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
     * Runner opens a dispute within 3 days after session.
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
     * Admin resolves a disputed booking strictly against actual escrow held.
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

            $escrow = $locked->escrowAmount();
            $metadata = is_array($locked->metadata) ? $locked->metadata : [];
            $metadata['dispute_admin_note'] = $note;

            if ($decision === 'refund_runner') {
                $this->releaseEscrowRefund($locked, $escrow, 0.0, 0.0, 'Keputusan sengketa admin: refund penuh ke runner');
                $newStatus = PacerBookingStatus::REFUNDED->value;
            } elseif ($decision === 'release_pacer') {
                if ($locked->hasBalanceDue()) {
                    $fee = round($escrow * (((float) $locked->fee_percent) / 100));
                    $pacerShare = $escrow - $fee;
                    $this->releaseEscrowRefund($locked, 0.0, $pacerShare, $fee, 'Keputusan sengketa admin: cairkan dana escrow ke pacer');
                } else {
                    $this->releaseEscrowPayout($locked, 'Keputusan sengketa admin: dana dicairkan ke pacer');
                }
                $newStatus = PacerBookingStatus::COMPLETED->value;
                $locked->pacer->increment('completed_count');
            } elseif ($decision === 'split_50_50') {
                $runnerRefund = round($escrow * 0.50);
                $platformFee = round($escrow * 0.10);
                $pacerShare = $escrow - $runnerRefund - $platformFee;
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
            'refund_runner' => 'Dana escrow 100% dikembalikan ke runner.',
            'release_pacer' => 'Dana escrow dicairkan ke pacer (setelah fee platform).',
            'split_50_50' => 'Dana escrow dibagi: 50% ke runner, 40% ke pacer.',
            default => 'Sengketa diselesaikan.',
        };

        $this->notifyInApp($booking->runner_id, 'Keputusan Sengketa Booking', $booking->invoice_number.': '.$label, $booking->id);
        $this->notifyInApp($booking->pacer->user_id, 'Keputusan Sengketa Booking', $booking->invoice_number.': '.$label, $booking->id);

        return $booking;
    }

    /**
     * Expire unconfirmed REQUESTED inquiries (Rp 0) and legacy PAID bookings (100% refund) past 24 hours.
     */
    public function expirePendingRequests(): int
    {
        $expiredIds = PacerBooking::whereIn('status', [
            PacerBookingStatus::REQUESTED->value,
            PacerBookingStatus::PAID->value,
        ])
            ->whereNotNull('accept_deadline_at')
            ->where('accept_deadline_at', '<=', now())
            ->pluck('id');

        $count = 0;
        foreach ($expiredIds as $id) {
            try {
                $hadEscrow = false;
                $booking = DB::transaction(function () use ($id, &$hadEscrow) {
                    $locked = PacerBooking::with('pacer.user', 'runner')->whereKey($id)->lockForUpdate()->first();
                    if (! $locked || ! in_array($locked->status, [
                        PacerBookingStatus::REQUESTED->value,
                        PacerBookingStatus::PAID->value,
                    ], true)) {
                        return null;
                    }

                    $escrow = $locked->escrowAmount();
                    if ($escrow > 0) {
                        $this->releaseEscrowRefund($locked, $escrow, 0.0, 0.0, 'Permintaan kedaluwarsa lewat 24 jam');
                        $hadEscrow = true;
                    }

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
                    $msg = $hadEscrow
                        ? 'Pacer tidak merespons '.$booking->invoice_number.' dalam 24 jam. Dana 100% dikembalikan ke dompet RuangLari.'
                        : 'Pacer tidak merespons permintaan ketersediaan '.$booking->invoice_number.' dalam 24 jam. Tidak ada dana yang dipotong.';

                    $this->notifyInApp($booking->runner_id, 'Permintaan Pacer Kedaluwarsa', $msg, $booking->id);
                    $this->notifyInApp(
                        $booking->pacer->user_id,
                        'Permintaan Kedaluwarsa',
                        'Booking '.$booking->invoice_number.' kedaluwarsa karena melewati batas konfirmasi 24 jam.',
                        $booking->id
                    );
                    if ($booking->runner?->phone) {
                        $this->safeWhatsApp($booking->runner->phone, "*Booking Pacer Kedaluwarsa*\n{$msg}");
                    }
                }
            } catch (\Throwable $e) {
                Log::error('pacer:expire-pending-requests failed for booking #'.$id.': '.$e->getMessage());
            }
        }

        return $count;
    }

    /**
     * Auto-complete fully paid accepted bookings past auto_complete_at without dispute.
     */
    public function autoCompleteEligible(): int
    {
        $eligible = PacerBooking::whereIn('status', [
            PacerBookingStatus::ACCEPTED->value,
            PacerBookingStatus::CONFIRMED->value,
        ])
            ->whereNotNull('auto_complete_at')
            ->where('auto_complete_at', '<=', now())
            ->where(function ($q) {
                $q->where('remaining_amount', '<=', 0.01)
                    ->orWhereNull('remaining_amount');
            })
            ->get();

        $count = 0;
        foreach ($eligible as $booking) {
            try {
                if ($booking->hasBalanceDue()) {
                    continue;
                }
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
        $amountLocked = $booking->escrowAmount();
        $lockedBefore = (float) $platformWallet->locked_balance;

        if ($lockedBefore + 0.01 < $amountLocked) {
            throw new DomainException('Saldo escrow platform tidak mencukupi untuk pengembalian dana.');
        }

        $platformWallet->locked_balance = max(0, $lockedBefore - $amountLocked);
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
