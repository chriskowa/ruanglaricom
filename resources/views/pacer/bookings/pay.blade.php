@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $payment = $payment ?? null;
    $chargeAmount = $payment ? (float) $payment->amount : (float) $booking->total_amount;
    $isBalanceMode = $payment && $payment->payment_type === \App\Models\PacerBookingPayment::TYPE_BALANCE;
    $isDpMode = $payment && $payment->payment_type === \App\Models\PacerBookingPayment::TYPE_DP;
    $metadata = is_array($booking->metadata) ? $booking->metadata : [];
@endphp

@section('title', 'Pembayaran Booking Pacer | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8 flex items-start justify-center">
    <div class="max-w-lg w-full mt-8 rounded-lg bg-slate-900 border border-slate-800 p-6 sm:p-8 space-y-6">
        <div class="border-b border-slate-800 pb-4">
            <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                @if($isBalanceMode)
                    Pelunasan Sisa Booking
                @elseif($isDpMode)
                    Pembayaran DP ({{ number_format((float) $booking->dp_percent, 0) }}%) Booking
                @else
                    Selesaikan Pembayaran Booking
                @endif
            </h1>
            <p class="text-xs font-mono text-slate-400 mt-1">Invoice: {{ $booking->invoice_number }}</p>
        </div>

        @if(session('error'))
            <div class="rounded-md bg-slate-950 border border-rose-500/40 px-4 py-3 text-xs text-rose-300">{{ session('error') }}</div>
        @endif

        @if(!empty($metadata['price_revised']) && !$isBalanceMode)
            <div class="rounded-md bg-amber-950/60 border border-amber-800 p-3.5 text-xs text-amber-200 leading-relaxed">
                <strong class="block text-amber-300 mb-0.5">Pacer Menyesuaikan Rincian Biaya Jasa</strong>
                Total jasa disesuaikan dari Rp {{ number_format((float) ($metadata['original_total'] ?? $booking->total_amount), 0, ',', '.') }}
                menjadi <strong>Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</strong>.
                @if(!empty($metadata['quote_note']))
                    <span class="block mt-1 text-slate-200">Catatan pacer: {{ $metadata['quote_note'] }}</span>
                @endif
            </div>
        @endif

        <div class="rounded-lg bg-slate-950 border border-slate-800 p-4 space-y-3 text-sm">
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-400 text-xs">Pacer</span>
                <strong class="text-white text-right">{{ $booking->pacer->user->name }}</strong>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-400 text-xs">Jenis &amp; Nama Sesi</span>
                <span class="text-slate-200 text-xs text-right">
                    {{ $booking->isRaceBooking() ? 'Race / Lomba' : 'Sesi Latihan' }} &bull; {{ $booking->event_name ?: '-' }}
                </span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-400 text-xs">Jadwal Sesi</span>
                <span class="font-mono text-xs text-slate-200 text-right">{{ $booking->sessionScheduleLabel() }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-400 text-xs">Target Pace</span>
                <span class="font-mono text-xs text-slate-200">{{ $booking->requested_pace ?: $booking->target_pace ?: '-' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-400 text-xs">Titik Temu</span>
                <span class="text-slate-200 text-xs text-right">{{ $booking->meeting_point ?: '-' }}</span>
            </div>
        </div>

        {{-- Rincian Jasa (Escrow RuangLari) --}}
        <div class="rounded-lg bg-slate-950 border border-slate-800 p-4 space-y-2.5 text-sm">
            <div class="text-xs font-mono text-slate-400 uppercase pb-1">Rincian Jasa (Escrow RuangLari)</div>
            <div class="flex items-center justify-between">
                <span class="text-slate-300">{{ $booking->rate?->label ?? 'Layanan Pacing' }}</span>
                <span class="font-mono text-white tabular-nums">Rp {{ number_format((float) ($booking->subtotal_amount > 0 ? $booking->subtotal_amount : $booking->total_amount), 0, ',', '.') }}</span>
            </div>
            @foreach($booking->addons as $addon)
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Addon: {{ $addon->name }}</span>
                    <span class="font-mono text-slate-200 tabular-nums">
                        {{ (float) $addon->price > 0 ? 'Rp '.number_format((float) $addon->price, 0, ',', '.') : 'Gratis / Termasuk' }}
                    </span>
                </div>
            @endforeach
            <div class="pt-2.5 mt-2 border-t border-slate-800 flex items-center justify-between text-xs">
                <span class="text-slate-300">Total Jasa Pacer</span>
                <span class="font-mono font-semibold text-white tabular-nums">Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</span>
            </div>
            @if($isBalanceMode)
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Sudah Dibayar (DP)</span>
                    <span class="font-mono text-lime-300 tabular-nums">- Rp {{ number_format((float) $booking->paid_amount, 0, ',', '.') }}</span>
                </div>
            @elseif($isDpMode)
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Sisa Pelunasan (H-1)</span>
                    <span class="font-mono text-slate-200 tabular-nums">
                        Rp {{ number_format(max(0, (float) $booking->total_amount - $chargeAmount), 0, ',', '.') }}
                    </span>
                </div>
                @if($booking->balance_due_at)
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-slate-400">Batas Pelunasan</span>
                        <span class="font-mono text-amber-300">{{ $booking->balance_due_at->format('d M Y, H:i') }} WIB</span>
                    </div>
                @endif
            @endif
            <div class="pt-3 mt-2 border-t border-slate-800 flex items-center justify-between">
                <span class="font-semibold text-white">
                    @if($isBalanceMode)
                        Sisa Dibayar Sekarang
                    @elseif($isDpMode)
                        Nominal DP Sekarang
                    @else
                        Total Dibayar Sekarang
                    @endif
                </span>
                <span class="text-2xl font-mono font-bold text-lime-300 tabular-nums">
                    Rp {{ number_format($chargeAmount, 0, ',', '.') }}
                </span>
            </div>
        </div>

        @if($booking->race_slot_status === 'direct_settlement' || $booking->travel_accommodation_status === 'direct_settlement')
            <div class="rounded-md bg-slate-950 border border-slate-800 p-3.5 text-xs text-slate-300 space-y-1.5">
                <div class="font-semibold text-white">Kesepakatan Langsung Runner &amp; Pacer (Di Luar Tagihan Ini)</div>
                @if($booking->race_slot_status === 'direct_settlement')
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400">Estimasi Slot Race{{ $booking->race_slot_note ? ' ('.$booking->race_slot_note.')' : '' }}</span>
                        <span class="font-mono text-slate-200 tabular-nums shrink-0">Rp {{ number_format((float) $booking->race_slot_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($booking->travel_accommodation_status === 'direct_settlement')
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400">Estimasi Transport &amp; Akomodasi{{ $booking->travel_accommodation_note ? ' ('.$booking->travel_accommodation_note.')' : '' }}</span>
                        <span class="font-mono text-slate-200 tabular-nums shrink-0">Rp {{ number_format((float) $booking->travel_accommodation_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <p class="text-slate-400 pt-1">Biaya di atas dikoordinasikan langsung berdua setelah kontak terbuka dan tidak dipotong fee RuangLari.</p>
            </div>
        @endif

        <div class="rounded-md bg-slate-950 border border-slate-800 p-3.5 text-xs text-slate-300 leading-relaxed">
            @if($isBalanceMode)
                Dana pelunasan masuk ke escrow RuangLari sehingga pembayaran jasa menjadi 100% penuh. Dana baru dicairkan ke pacer setelah sesi selesai.
            @else
                Dana ditahan aman di escrow RuangLari dan baru dicairkan ke pacer setelah sesi selesai dan lunas. Kontak WhatsApp pacer terbuka otomatis begitu pembayaran ini berhasil.
            @endif
        </div>

        @if($payment && $payment->snap_token)
            <button id="pay-button" type="button" class="w-full py-3.5 px-5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                @if($isBalanceMode)
                    Lunasi Sekarang via Midtrans
                @elseif($isDpMode)
                    Setujui &amp; Bayar DP via Midtrans
                @else
                    Setujui &amp; Bayar Sekarang via Midtrans
                @endif
            </button>
        @else
            <div class="text-center text-xs text-rose-300">Token pembayaran belum tersedia. Muat ulang halaman atau hubungi admin.</div>
        @endif

        <div class="flex items-center justify-between text-xs text-slate-400">
            <a href="{{ route('runner.pacer-bookings.my') }}" class="hover:text-white">Daftar Booking Saya</a>
            <span>Transaksi Aman &bull; Midtrans</span>
        </div>
    </div>
</div>

@if($payment && $payment->snap_token)
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    document.getElementById('pay-button').addEventListener('click', function () {
        snap.pay(@json($payment->snap_token), {
            onSuccess: function () {
                window.location.href = @json(route('runner.pacer-bookings.my'));
            },
            onPending: function () {
                window.location.href = @json(route('runner.pacer-bookings.my'));
            },
            onError: function () {
                alert('Pembayaran gagal diproses. Silakan coba lagi.');
            }
        });
    });
</script>
@endif
@endsection
