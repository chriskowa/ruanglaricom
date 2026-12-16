@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Pembayaran Booking Pacer | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8 flex items-start justify-center">
    <div class="max-w-lg w-full mt-8 rounded-lg bg-slate-900 border border-slate-800 p-6 sm:p-8 space-y-6">
        <div class="border-b border-slate-800 pb-4">
            <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                Selesaikan Pembayaran Booking
            </h1>
            <p class="text-xs font-mono text-slate-400 mt-1">Invoice: {{ $booking->invoice_number }}</p>
        </div>

        @if(session('error'))
            <div class="rounded-md bg-slate-950 border border-rose-500/40 px-4 py-3 text-xs text-rose-300">{{ session('error') }}</div>
        @endif

        <div class="rounded-lg bg-slate-950 border border-slate-800 p-4 space-y-3 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-xs">Pacer</span>
                <strong class="text-white">{{ $booking->pacer->user->name }}</strong>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-xs">Lomba / Sesi</span>
                <span class="text-slate-200">{{ $booking->event_name ?: '-' }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-xs">Tanggal &amp; Target Pace</span>
                <span class="font-mono text-xs text-slate-200">
                    {{ $booking->race_date ? $booking->race_date->format('d M Y') : '-' }} • {{ $booking->requested_pace ?: $booking->target_pace ?: '-' }}
                </span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400 text-xs">Titik Temu</span>
                <span class="text-slate-200 text-xs text-right">{{ $booking->meeting_point ?: '-' }}</span>
            </div>
        </div>

        {{-- Rincian Layanan (Satu harga total tanpa menampilkan fee platform sebagai biaya tambahan) --}}
        <div class="rounded-lg bg-slate-950 border border-slate-800 p-4 space-y-2.5 text-sm">
            <div class="flex items-center justify-between">
                <span class="text-slate-300">{{ $booking->rate?->label ?? 'Layanan Pacing' }}</span>
                <span class="font-mono text-white tabular-nums">Rp {{ number_format((float) ($booking->subtotal_amount > 0 ? $booking->subtotal_amount : $booking->total_amount), 0, ',', '.') }}</span>
            </div>
            @foreach($booking->addons as $addon)
                <div class="flex items-center justify-between text-xs">
                    <span class="text-slate-400">Addon: {{ $addon->name }}</span>
                    <span class="font-mono text-slate-200 tabular-nums">Rp {{ number_format((float) $addon->price, 0, ',', '.') }}</span>
                </div>
            @endforeach
            <div class="pt-3 mt-2 border-t border-slate-800 flex items-center justify-between">
                <span class="font-semibold text-white">Total Pembayaran</span>
                <span class="text-2xl font-mono font-bold text-lime-300 tabular-nums">
                    Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="rounded-md bg-slate-950 border border-slate-800 p-3.5 text-xs text-slate-300 leading-relaxed">
            Dana ditahan aman di escrow RuangLari dan baru dicairkan ke pacer setelah lomba selesai. Jika pacer menolak atau tidak merespons dalam 24 jam, dana kembali 100% ke dompet RuangLari kamu.
        </div>

        @if($booking->snap_token)
            <button id="pay-button" type="button" class="w-full py-3.5 px-5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                Bayar Sekarang via Midtrans
            </button>
        @else
            <div class="text-center text-xs text-rose-300">Token pembayaran belum tersedia. Muat ulang halaman atau hubungi admin.</div>
        @endif

        <div class="flex items-center justify-between text-xs text-slate-400">
            <a href="{{ route('runner.pacer-bookings.my') }}" class="hover:text-white">Daftar Booking Saya</a>
            <span>Transaksi Aman • Midtrans</span>
        </div>
    </div>
</div>

@if($booking->snap_token)
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    document.getElementById('pay-button').addEventListener('click', function () {
        snap.pay(@json($booking->snap_token), {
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
