<?php

namespace App\Http\Controllers;

use App\Enums\PacerBookingStatus;
use App\Models\Pacer;
use App\Models\PacerBooking;
use App\Models\PacerBookingPayment;
use App\Models\PacerRate;
use App\Models\PacerReview;
use App\Services\PacerBookingService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class PacerBookingController extends Controller
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.is_production')
            ? config('midtrans.server_key')
            : (config('midtrans.server_key_sandbox') ?: config('midtrans.server_key'));
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function store(Request $request, string $slug, PacerBookingService $bookingService)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $runner = Auth::user();
        $pacer = Pacer::with(['user', 'activeRates'])->where('seo_slug', $slug)->firstOrFail();

        $data = $request->validate([
            'pacer_rate_id' => ['nullable', 'integer', 'exists:pacer_rates,id'],
            'custom_price' => ['nullable', 'integer', 'min:'.PacerRate::MIN_PRICE, 'max:'.PacerRate::MAX_PRICE],
            'booking_type' => ['nullable', 'in:training,race'],
            'payment_scheme' => ['nullable', 'in:full,dp_30,dp_50'],
            'addon_ids' => ['nullable', 'array'],
            'addon_ids.*' => ['integer'],
            'preset_addon_indexes' => ['nullable', 'array'],
            'preset_addon_indexes.*' => ['integer', 'min:0', 'max:10'],
            'preset_addon_prices' => ['nullable', 'array'],
            'preset_addon_prices.*' => ['nullable', 'integer', 'min:0', 'max:5000000'],
            'event_name' => ['required', 'string', 'max:120'],
            'session_date' => ['required_without:race_date', 'nullable', 'date', 'after_or_equal:today'],
            'race_date' => ['nullable', 'date', 'after_or_equal:today'],
            'session_time' => ['required_with:session_date', 'nullable', 'date_format:H:i'],
            'distance' => ['nullable', 'string', 'max:30'],
            'target_pace' => ['required', 'string', 'max:30'],
            'meeting_point' => ['required', 'string', 'max:120'],
            'meeting_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'meeting_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'race_slot_status' => ['nullable', 'in:none,provided_by_runner,direct_settlement'],
            'race_slot_amount' => ['nullable', 'integer', 'min:0', 'max:50000000'],
            'race_slot_note' => ['nullable', 'string', 'max:255'],
            'travel_accommodation_status' => ['nullable', 'in:none,provided_by_runner,direct_settlement'],
            'travel_accommodation_amount' => ['nullable', 'integer', 'min:0', 'max:50000000'],
            'travel_accommodation_note' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'custom_price.min' => 'Nominal tarif minimal Rp '.number_format(PacerRate::MIN_PRICE, 0, ',', '.').'.',
            'custom_price.max' => 'Nominal tarif maksimal Rp '.number_format(PacerRate::MAX_PRICE, 0, ',', '.').'.',
            'event_name.required' => 'Nama sesi atau lomba wajib diisi.',
            'session_date.required_without' => 'Tanggal sesi wajib diisi.',
            'session_time.required_with' => 'Jam mulai sesi wajib diisi.',
            'session_time.date_format' => 'Format jam sesi tidak valid (gunakan HH:MM).',
            'target_pace.required' => 'Target pace wajib diisi.',
            'meeting_point.required' => 'Titik temu wajib diisi.',
            'preset_addon_prices.*.min' => 'Nominal addon tidak boleh negatif.',
        ]);

        $rate = ! empty($data['pacer_rate_id'])
            ? PacerRate::where('id', $data['pacer_rate_id'])->where('pacer_id', $pacer->id)->first()
            : null;

        try {
            $booking = $bookingService->createBooking(
                $runner,
                $pacer,
                $rate,
                $data['addon_ids'] ?? [],
                $data
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('runner.pacer-bookings.my')
            ->with('success', 'Permintaan cek ketersediaan '.$booking->invoice_number.' terkirim ke pacer. Belum ada pembayaran sekarang; kamu akan diminta membayar '.$booking->paymentSchemeLabel().' setelah pacer menyetujui jadwal & rincian biaya.');
    }

    public function pay(PacerBooking $booking, PacerBookingService $bookingService)
    {
        if (! Auth::check() || $booking->runner_id !== Auth::id()) {
            abort(403);
        }

        $booking->load(['pacer.user', 'rate', 'addons', 'runner', 'payments']);

        $isInitialPayment = in_array($booking->status, [
            PacerBookingStatus::AWAITING_PAYMENT->value,
            PacerBookingStatus::PENDING->value,
        ], true);
        $isBalancePayment = $booking->isAccepted() && $booking->hasBalanceDue();

        if (! $isInitialPayment && ! $isBalancePayment) {
            return redirect()->route('runner.pacer-bookings.my')
                ->with('info', 'Status booking ini sudah diperbarui: '.$booking->statusEnum()->label().'.');
        }

        $paymentType = $isBalancePayment
            ? PacerBookingPayment::TYPE_BALANCE
            : ($booking->isDpScheme() ? PacerBookingPayment::TYPE_DP : PacerBookingPayment::TYPE_FULL);

        try {
            $payment = $bookingService->preparePaymentLeg($booking, $paymentType);

            if (! $payment->snap_token) {
                $prefix = match ($paymentType) {
                    PacerBookingPayment::TYPE_DP => 'DP',
                    PacerBookingPayment::TYPE_BALANCE => 'BAL',
                    default => 'FULL',
                };
                $snapOrderId = $booking->invoice_number.'-'.$prefix.'-'.time();
                $snapToken = Snap::getSnapToken($this->buildSnapParams($booking, $payment, $snapOrderId));

                $payment->update([
                    'snap_token' => $snapToken,
                    'midtrans_order_id' => $snapOrderId,
                ]);

                // Keep legacy columns in sync for initial payment visibility
                if ($paymentType !== PacerBookingPayment::TYPE_BALANCE) {
                    $booking->update([
                        'snap_token' => $snapToken,
                        'midtrans_order_id' => $snapOrderId,
                    ]);
                }
            }
        } catch (DomainException $e) {
            return redirect()->route('runner.pacer-bookings.my')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $payment = $payment ?? null;
            session()->flash('error', 'Payment gateway error: '.$e->getMessage());
        }

        return view('pacer.bookings.pay', compact('booking', 'payment'));
    }

    public function payBalance(PacerBooking $booking, PacerBookingService $bookingService)
    {
        return $this->pay($booking, $bookingService);
    }

    public function confirm(Request $request, PacerBooking $booking, PacerBookingService $bookingService)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        try {
            if ($booking->status === PacerBookingStatus::REQUESTED->value) {
                $quote = $request->validate([
                    'subtotal_amount' => ['nullable', 'integer', 'min:'.PacerRate::MIN_PRICE, 'max:'.PacerRate::MAX_PRICE],
                    'addon_prices' => ['nullable', 'array'],
                    'addon_prices.*' => ['nullable', 'integer', 'min:0', 'max:5000000'],
                    'race_slot_amount' => ['nullable', 'integer', 'min:0', 'max:50000000'],
                    'race_slot_note' => ['nullable', 'string', 'max:255'],
                    'travel_accommodation_amount' => ['nullable', 'integer', 'min:0', 'max:50000000'],
                    'travel_accommodation_note' => ['nullable', 'string', 'max:255'],
                    'quote_note' => ['nullable', 'string', 'max:500'],
                ]);

                $bookingService->approveAvailabilityAndQuote($booking, Auth::user(), $quote);

                return back()->with('success', 'Ketersediaan & penawaran harga dikirim ke runner. Kontak WhatsApp akan terbuka otomatis setelah runner membayar '.$booking->fresh()->paymentSchemeLabel().'.');
            }

            $bookingService->accept($booking, Auth::user());

            return back()->with('success', 'Booking diterima. Kontak kamu telah dibuka untuk runner.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function decline(Request $request, PacerBooking $booking, PacerBookingService $bookingService)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $hadEscrow = $booking->escrowAmount() > 0;
            $bookingService->decline($booking, Auth::user(), $data['reason'] ?? null);

            $msg = $hadEscrow
                ? 'Booking ditolak. Dana runner telah dikembalikan 100% ke dompet RuangLari.'
                : 'Permintaan ketersediaan ditolak. Tidak ada dana runner yang dipotong.';

            return back()->with('success', $msg);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function submitActualPace(Request $request, PacerBooking $booking)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $booking->load('pacer');
        if (! Auth::user()->is_pacer || $booking->pacer->user_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validate([
            'actual_pace' => ['required', 'string', 'max:30'],
        ]);

        $booking->update(['actual_pace' => trim($data['actual_pace'])]);

        return back()->with('success', 'Pace real ('.$data['actual_pace'].') berhasil dicatat.');
    }

    public function complete(Request $request, PacerBooking $booking, PacerBookingService $bookingService)
    {
        if (! Auth::check() || $booking->runner_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validate([
            'actual_pace' => ['nullable', 'string', 'max:30'],
        ]);

        try {
            $bookingService->complete($booking, $data['actual_pace'] ?? null, 'runner');

            return back()->with('success', 'Booking selesai dan dana telah dicairkan ke pacer. Kamu kini bisa memberikan ulasan.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancel(Request $request, PacerBooking $booking, PacerBookingService $bookingService)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $bookingService->cancel($booking, Auth::user(), $data['reason'] ?? null);

            return back()->with('success', 'Booking berhasil dibatalkan sesuai kebijakan pembatalan RuangLari.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function dispute(Request $request, PacerBooking $booking, PacerBookingService $bookingService)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'dispute_reason' => ['required', 'string', 'min:10', 'max:1000'],
            'dispute_evidence_url' => ['nullable', 'url', 'max:255'],
        ], [
            'dispute_reason.required' => 'Mohon jelaskan alasan ketidaksesuaian layanan.',
            'dispute_reason.min' => 'Alasan sengketa minimal 10 karakter agar admin dapat meninjau.',
        ]);

        try {
            $bookingService->openDispute(
                $booking,
                Auth::user(),
                $data['dispute_reason'],
                $data['dispute_evidence_url'] ?? null
            );

            return back()->with('success', 'Sengketa diajukan. Dana ditahan di escrow sampai admin memutuskan.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeReview(Request $request, PacerBooking $booking, PacerBookingService $bookingService)
    {
        if (! Auth::check() || $booking->runner_id !== Auth::id()) {
            abort(403);
        }

        if (! $booking->canBeReviewed()) {
            return back()->with('error', 'Ulasan hanya dapat diberikan sekali setelah booking selesai.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'pace_accuracy' => ['nullable', 'integer', 'min:1', 'max:5'],
            'drink_support_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        PacerReview::create([
            'pacer_booking_id' => $booking->id,
            'pacer_id' => $booking->pacer_id,
            'runner_id' => Auth::id(),
            'rating' => (int) $data['rating'],
            'pace_accuracy' => isset($data['pace_accuracy']) ? (int) $data['pace_accuracy'] : null,
            'drink_support_rating' => isset($data['drink_support_rating']) ? (int) $data['drink_support_rating'] : null,
            'comment' => $data['comment'] ?? null,
        ]);

        $bookingService->recalculatePacerRating($booking->pacer);

        return back()->with('success', 'Terima kasih! Ulasan kamu membantu pelari lain memilih pacer.');
    }

    protected function buildSnapParams(PacerBooking $booking, PacerBookingPayment $payment, string $orderId): array
    {
        $booking->loadMissing(['pacer.user', 'runner', 'addons', 'rate']);
        $chargeAmount = (int) round((float) $payment->amount);

        if ($payment->payment_type === PacerBookingPayment::TYPE_DP) {
            $pct = $booking->dp_percent ? number_format((float) $booking->dp_percent, 0).'%' : '';
            $items = [
                [
                    'id' => 'pacer_dp_'.$booking->id,
                    'price' => $chargeAmount,
                    'quantity' => 1,
                    'name' => Str::limit('DP '.$pct.' Jasa Pacer '.$booking->invoice_number, 50, ''),
                ],
            ];
        } elseif ($payment->payment_type === PacerBookingPayment::TYPE_BALANCE) {
            $items = [
                [
                    'id' => 'pacer_bal_'.$booking->id,
                    'price' => $chargeAmount,
                    'quantity' => 1,
                    'name' => Str::limit('Pelunasan Jasa Pacer '.$booking->invoice_number, 50, ''),
                ],
            ];
        } else {
            $subtotal = (int) round((float) ($booking->subtotal_amount > 0 ? $booking->subtotal_amount : $booking->total_amount));
            $items = [
                [
                    'id' => 'pacer_rate_'.($booking->pacer_rate_id ?: $booking->pacer_id),
                    'price' => $subtotal,
                    'quantity' => 1,
                    'name' => Str::limit(($booking->rate?->label ?? 'Jasa Pacer').' - '.($booking->pacer->user->name ?? 'Pacer'), 50, ''),
                ],
            ];

            foreach ($booking->addons as $addon) {
                $addonPrice = (int) round((float) $addon->price);
                if ($addonPrice <= 0) {
                    continue;
                }
                $items[] = [
                    'id' => 'pacer_addon_'.$addon->id,
                    'price' => $addonPrice,
                    'quantity' => 1,
                    'name' => Str::limit('Addon: '.$addon->name, 50, ''),
                ];
            }
        }

        $itemsSum = (int) array_sum(array_map(fn ($item) => ((int) $item['price']) * ((int) $item['quantity']), $items));

        return [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $itemsSum,
            ],
            'customer_details' => [
                'first_name' => $booking->runner->name ?? 'Runner',
                'email' => $booking->runner->email ?? 'runner@ruanglari.com',
                'phone' => $booking->runner->phone ?? null,
            ],
            'item_details' => $items,
        ];
    }
}
