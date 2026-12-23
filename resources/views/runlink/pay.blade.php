@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Pembayaran Produk Digital RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8 flex items-start justify-center">
    <div class="max-w-lg w-full mt-8 rounded-lg bg-slate-900 border border-slate-800 p-6 sm:p-8 space-y-6">
        <div class="border-b border-slate-800 pb-4">
            <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                Pembayaran Produk Digital
            </h1>
            <p class="text-xs font-mono text-slate-400 mt-1">Invoice: {{ $order->invoice_number }}</p>
        </div>

        @if(session('error'))
            <div class="rounded-md bg-slate-950 border border-rose-500/40 px-4 py-3 text-xs text-rose-300">{{ session('error') }}</div>
        @endif

        <div class="rounded-lg bg-slate-950 border border-slate-800 p-4 space-y-3 text-sm">
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-400 text-xs">Produk</span>
                <strong class="text-white text-right">{{ $order->product?->title ?? '-' }}</strong>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-400 text-xs">Kreator</span>
                <span class="text-slate-200">{{ $order->seller?->name ?? '-' }}</span>
            </div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-slate-400 text-xs">File</span>
                <span class="font-mono text-xs text-slate-200">{{ $order->product?->formattedFileSize() ?? '-' }}</span>
            </div>
            <div class="pt-3 border-t border-slate-800 flex items-center justify-between">
                <span class="font-semibold text-white">Total Pembayaran</span>
                <span class="text-2xl font-mono font-bold text-lime-300 tabular-nums">
                    Rp {{ number_format((float) $order->amount, 0, ',', '.') }}
                </span>
            </div>
        </div>

        <div class="rounded-md bg-slate-950 border border-slate-800 p-3.5 text-xs text-slate-300 leading-relaxed">
            File langsung dapat diunduh setelah pembayaran terkonfirmasi. Dana ditahan sementara di escrow RuangLari selama masa proteksi sebelum dicairkan ke kreator.
        </div>

        @if($order->snap_token)
            <button id="rl-pay-btn" type="button" class="w-full py-3.5 px-5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                Bayar Sekarang via Midtrans
            </button>
        @else
            <div class="text-center text-xs text-rose-300">Token pembayaran belum tersedia. Muat ulang halaman atau hubungi admin.</div>
        @endif

        <div class="flex items-center justify-between text-xs text-slate-400">
            <a href="{{ route('runlink.purchases') }}" class="hover:text-white">Pembelian Digital Saya</a>
            <span>Transaksi Aman &bull; Midtrans</span>
        </div>
    </div>
</div>

@if($order->snap_token)
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    document.getElementById('rl-pay-btn').addEventListener('click', function () {
        snap.pay(@json($order->snap_token), {
            onSuccess: function () { window.location.href = @json(route('runlink.purchases')); },
            onPending: function () { window.location.href = @json(route('runlink.purchases')); },
            onError: function () { alert('Pembayaran gagal diproses. Silakan coba lagi.'); }
        });
    });
</script>
@endif
@endsection
