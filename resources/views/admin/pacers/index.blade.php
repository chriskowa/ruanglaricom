@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Admin Verifikasi Pacer | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-6xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Verifikasi &amp; Moderasi Pacer
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Tinjau pengajuan pacer baru, aktifkan akun terverifikasi, serta atur persentase fee platform modul Pacer.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.pacer-bookings.index') }}" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Transaksi &amp; Sengketa Pacer
                </a>
                <a href="{{ route('pacer.index') }}" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-slate-300 transition">
                    Lihat Katalog Publik
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
        @endif

        {{-- Pengaturan Fee Modul Pacer (fee_configs) --}}
        <section class="rounded-lg bg-slate-900 border border-slate-800 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-sm font-semibold text-white">Fee Platform Modul Pacer (fee_configs)</div>
                <p class="text-xs text-slate-400 mt-0.5">
                    Dipotong otomatis dari pendapatan pacer saat dana escrow dicairkan. Tidak memengaruhi fee event atau program.
                </p>
            </div>
            <form method="POST" action="{{ route('admin.pacers.fee.update') }}" class="flex items-center gap-2 shrink-0">
                @csrf
                <div class="relative">
                    <input name="fee_percentage" type="number" step="0.5" min="0" max="50" value="{{ number_format((float) $feeConfig->fee_percentage, 2, '.', '') }}"
                           class="w-28 pl-3 pr-8 py-2 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white text-right">
                    <span class="absolute right-3 top-2 text-xs text-slate-400 font-mono">%</span>
                </div>
                <button type="submit" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition cursor-pointer">
                    Simpan Fee
                </button>
            </form>
        </section>

        {{-- Filter Status Tabs & Search --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach([
                    'pending_review' => 'Menunggu Verifikasi ('.$counts['pending_review'].')',
                    'active' => 'Aktif ('.$counts['active'].')',
                    'suspended' => 'Dinonaktifkan ('.$counts['suspended'].')',
                    'all' => 'Semua ('.$counts['all'].')',
                ] as $tabKey => $tabLabel)
                    <a href="{{ route('admin.pacers.index', ['status' => $tabKey, 'search' => $search]) }}"
                       class="px-3.5 py-2 rounded-md text-xs font-semibold border transition {{ $status === $tabKey ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800 hover:text-white' }}">
                        {{ $tabLabel }}
                    </a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.pacers.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input name="search" type="text" value="{{ $search }}" placeholder="Cari nama / email / slug..."
                       class="px-3.5 py-2 rounded-md bg-slate-900 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                <button type="submit" class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white cursor-pointer">Cari</button>
            </form>
        </div>

        {{-- List Pacers --}}
        <div class="space-y-3">
            @forelse($pacers as $pacer)
                @php $st = $pacer->statusEnum(); @endphp
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-4" x-data="{ showReject: false }">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-2 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('pacer.show', $pacer->seo_slug) }}" target="_blank" class="text-base font-bold text-white hover:text-lime-300">
                                    {{ $pacer->user?->name ?? 'User #'.$pacer->user_id }}
                                </a>
                                @if($pacer->nickname)
                                    <span class="text-xs text-slate-400">({{ $pacer->nickname }})</span>
                                @endif
                                <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $st->badgeClass() }}">{{ $st->label() }}</span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono bg-slate-800 text-slate-200">{{ $pacer->category }} • Range {{ $pacer->pace_range }}</span>
                                @if($pacer->supportsDrink())
                                    <span class="px-2 py-0.5 rounded text-xs bg-slate-950 border border-slate-700 text-lime-300">Support Drink Disetujui</span>
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-300 font-mono">
                                <span>Email: {{ $pacer->user?->email ?? '-' }}</span>
                                <span>WA: {{ $pacer->whatsapp ?: ($pacer->user?->phone ?? '-') }}</span>
                                <span>Kota: {{ $pacer->user?->city?->name ?? '-' }}</span>
                                <span>Tarif: {{ $pacer->rates_count }}</span>
                                <span>Booking: {{ $pacer->bookings_count }}</span>
                                @if($pacer->violation_count > 0)
                                    <span class="text-rose-300">Pelanggaran: {{ $pacer->violation_count }}</span>
                                @endif
                            </div>

                            @if($pacer->bio)
                                <p class="text-xs text-slate-300 leading-relaxed">{{ \Illuminate\Support\Str::limit($pacer->bio, 220) }}</p>
                            @endif

                            @if($pacer->rejection_note)
                                <div class="rounded bg-slate-950 border border-rose-900 px-3 py-2 text-xs text-rose-300">
                                    Catatan terakhir: {{ $pacer->rejection_note }}
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-wrap lg:flex-col gap-2 shrink-0 lg:w-48">
                            @if(! $pacer->isActive())
                                <form method="POST" action="{{ route('admin.pacers.approve', $pacer->id) }}">
                                    @csrf
                                    <button type="submit" class="w-full py-2 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition cursor-pointer">
                                        Setujui &amp; Aktifkan
                                    </button>
                                </form>
                            @endif
                            <button type="button" @click="showReject = !showReject" class="w-full py-2 px-4 rounded-md bg-slate-950 hover:bg-rose-950 border border-slate-800 text-rose-300 font-semibold text-xs transition cursor-pointer">
                                {{ $pacer->isActive() ? 'Nonaktifkan Pacer' : 'Tolak dengan Catatan' }}
                            </button>
                        </div>
                    </div>

                    <form x-show="showReject" x-cloak method="POST" action="{{ route('admin.pacers.reject', $pacer->id) }}" class="pt-4 border-t border-slate-800 flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input name="rejection_note" type="text" required minlength="5" placeholder="Tulis alasan penolakan atau penonaktifan (dikirim ke pacer)"
                               class="flex-1 px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-rose-400">
                        <button type="submit" class="px-4 py-2 rounded-md bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs cursor-pointer">
                            Konfirmasi Nonaktifkan
                        </button>
                    </form>
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">
                    Tidak ada pacer pada filter status ini.
                </div>
            @endforelse
        </div>

        @if($pacers->hasPages())
            <div>{{ $pacers->links() }}</div>
        @endif
    </div>
</div>
@endsection
