@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Order & Sengketa Jasa RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
            Transaksi &amp; Escrow Layanan Jasa
        </h1>

        @include('admin.runlink._nav')

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
        @endif

        <div class="flex flex-wrap gap-2">
            @foreach(['all' => 'Semua', 'disputed' => 'Sengketa', 'paid' => 'Dibayar', 'in_progress' => 'Dikerjakan', 'ready' => 'Siap', 'completed' => 'Selesai', 'refunded' => 'Refund'] as $sk => $sl)
                <a href="{{ route('admin.runlink.service-orders', ['status' => $sk]) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold border {{ $status === $sk ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800' }}">{{ $sl }}</a>
            @endforeach
        </div>

        <div class="space-y-3">
            @forelse($orders as $o)
                <article class="rounded-lg bg-slate-900 border {{ $o->status === 'disputed' ? 'border-rose-700' : 'border-slate-800' }} p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1 text-xs min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono font-bold text-white">{{ $o->invoice_number }}</span>
                            <span class="px-2 py-0.5 rounded font-mono border {{ $o->statusBadgeClass() }}">{{ $o->statusLabel() }}</span>
                        </div>
                        <div class="text-sm font-semibold text-white">{{ $o->service_title_snapshot }} — {{ $o->package_name_snapshot }} &times; {{ $o->qty }}</div>
                        <div class="text-slate-400">Pemesan: {{ $o->buyer?->name ?? '-' }} &bull; Penyedia: {{ $o->seller?->name ?? '-' }}</div>
                        <div class="font-mono text-slate-300 tabular-nums">
                            Total: Rp {{ number_format((float) $o->amount, 0, ',', '.') }}
                            &bull; Fee ({{ number_format((float) $o->fee_percent, 0) }}%): Rp {{ number_format((float) $o->platform_fee_amount, 0, ',', '.') }}
                            &bull; Penyedia: Rp {{ number_format((float) $o->seller_amount, 0, ',', '.') }}
                        </div>
                        @if($o->dispute_reason)
                            <div class="text-rose-300 pt-1">Komplain: {{ $o->dispute_reason }}</div>
                        @endif
                    </div>

                    @if($o->holdsEscrow())
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('admin.runlink.service-orders.resolve', $o->id) }}" onsubmit="return confirm('Cairkan dana escrow ke penyedia jasa?')">
                                @csrf
                                <button type="submit" name="decision" value="release_seller" class="px-3 py-1.5 rounded-md bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Cairkan Penyedia</button>
                            </form>
                            <form method="POST" action="{{ route('admin.runlink.service-orders.resolve', $o->id) }}" onsubmit="return confirm('Refund 100% ke saldo pembeli?')">
                                @csrf
                                <button type="submit" name="decision" value="refund_buyer" class="px-3 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-300 font-semibold text-xs cursor-pointer">Refund Pembeli</button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">Belum ada pesanan jasa RunLink.</div>
            @endforelse
        </div>

        @if($orders->hasPages())
            <div>{{ $orders->links() }}</div>
        @endif
    </div>
</div>
@endsection
