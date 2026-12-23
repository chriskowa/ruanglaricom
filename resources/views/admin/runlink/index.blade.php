@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Admin RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Admin Ekosistem RunLink
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Pantau pertumbuhan halaman /@username, moderasi produk digital, escrow fee {{ number_format($feePercent, 0) }}%, dan laporan penyalahgunaan.
                </p>
            </div>
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white">
                Manage User
            </a>
        </div>

        @include('admin.runlink._nav')

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Halaman RunLink</div>
                <div class="text-2xl font-mono font-bold text-white tabular-nums mt-1">{{ number_format($totalPages) }}</div>
                <div class="text-xs text-slate-400 mt-1">{{ $disabledPages }} dinonaktifkan admin</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Views / Klik</div>
                <div class="text-2xl font-mono font-bold text-lime-300 tabular-nums mt-1">{{ number_format($totalViews) }}</div>
                <div class="text-xs text-slate-400 mt-1">{{ number_format($totalClicks) }} klik tautan</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">GMV Produk Digital</div>
                <div class="text-xl font-mono font-bold text-white tabular-nums mt-1">Rp {{ number_format($gmv, 0, ',', '.') }}</div>
                <div class="text-xs text-lime-300 mt-1">Fee cair: Rp {{ number_format($feeEarned, 0, ',', '.') }}</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Antrian Moderasi</div>
                <div class="text-2xl font-mono font-bold {{ ($pendingProductsCount + $openReportsCount + $disputedOrdersCount) > 0 ? 'text-amber-300' : 'text-white' }} tabular-nums mt-1">
                    {{ $pendingProductsCount + $openReportsCount + $disputedOrdersCount }}
                </div>
                <div class="text-xs text-slate-400 mt-1">{{ $pendingProductsCount }} produk &bull; {{ $openReportsCount }} laporan &bull; {{ $disputedOrdersCount }} sengketa</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-white">Produk Digital Menunggu Review</h2>
                    <a href="{{ route('admin.runlink.products', ['status' => 'pending']) }}" class="text-xs text-lime-300 hover:underline">Lihat semua &rarr;</a>
                </div>
                @forelse($recentPendingProducts as $p)
                    <div class="rounded-md bg-slate-950 border border-slate-800 p-3 flex items-start justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-white truncate">{{ $p->title }}</div>
                            <div class="text-slate-400 mt-0.5">{{ $p->seller?->name ?? '-' }} ({{ '@'.$p->seller?->username }})</div>
                            @if($p->moderation_note)
                                <div class="text-amber-300 mt-1">{{ $p->moderation_note }}</div>
                            @endif
                        </div>
                        <a href="{{ route('admin.runlink.products', ['status' => 'pending']) }}" class="px-2.5 py-1 rounded bg-slate-800 text-white shrink-0">Tinjau</a>
                    </div>
                @empty
                    <div class="text-xs text-slate-400 py-4 text-center">Tidak ada produk yang menunggu review.</div>
                @endforelse
            </section>

            <section class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-white">Laporan Penyalahgunaan Terbuka</h2>
                    <a href="{{ route('admin.runlink.reports', ['status' => 'open']) }}" class="text-xs text-lime-300 hover:underline">Lihat semua &rarr;</a>
                </div>
                @forelse($recentReports as $r)
                    <div class="rounded-md bg-slate-950 border border-slate-800 p-3 flex items-start justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-white">{{ $r->reasonLabel() }}</div>
                            <div class="text-slate-400 mt-0.5">Target: {{ '@'.($r->page?->user?->username ?? '-') }}</div>
                            @if($r->details)
                                <div class="text-slate-300 mt-1">{{ $r->details }}</div>
                            @endif
                        </div>
                        <a href="{{ route('admin.runlink.reports', ['status' => 'open']) }}" class="px-2.5 py-1 rounded bg-slate-800 text-white shrink-0">Tinjau</a>
                    </div>
                @empty
                    <div class="text-xs text-slate-400 py-4 text-center">Tidak ada laporan terbuka.</div>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
