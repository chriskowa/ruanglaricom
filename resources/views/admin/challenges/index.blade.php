@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $supportsLightTheme = true;
@endphp

@section('title', 'Kelola Challenge | Admin')

@section('content')
<div class="rl-page pt-0 pb-12 px-4 md:px-8 min-h-screen">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-rl-border pb-5">
            <div>
                <h1 class="rl-heading text-2xl text-rl-text">Manajemen Challenge</h1>
                <p class="text-sm text-rl-secondary mt-1">Kelola challenge komunitas, sponsor, verifikasi peserta, dan refund deposit.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('challenges.index') }}" target="_blank" class="rl-btn rl-btn-secondary">
                    Lihat Halaman Publik
                </a>
                <a href="{{ route('admin.challenges.create') }}" class="rl-btn rl-btn-primary">
                    + Buat Challenge
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-sm text-rl-text">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-sm text-rose-100">{{ session('error') }}</div>
        @endif

        <div class="rl-card overflow-hidden">
            <div class="p-5 border-b border-rl-border">
                <form method="GET" action="{{ route('admin.challenges.index') }}" class="flex flex-col sm:flex-row gap-3">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul challenge…" class="rl-input flex-1">
                    <select name="status" class="rl-input sm:!w-52">
                        <option value="">Semua Status</option>
                        @foreach(['draft' => 'Draft', 'upcoming' => 'Akan Datang', 'active' => 'Sedang Berjalan', 'finished' => 'Selesai', 'closed' => 'Ditutup'] as $k => $lbl)
                            <option value="{{ $k }}" @selected($status === $k)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rl-btn rl-btn-secondary">
                        Filter
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-rl-border text-sm">
                    <thead class="bg-rl-surface-2 text-xs uppercase text-rl-secondary">
                        <tr>
                            <th class="px-5 py-3.5 text-left font-semibold">Challenge</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Jenis &amp; Periode</th>
                            <th class="px-5 py-3.5 text-right font-semibold">Deposit</th>
                            <th class="px-5 py-3.5 text-right font-semibold">Peserta</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Status</th>
                            <th class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rl-border">
                        @forelse($challenges as $ch)
                            <tr class="hover:bg-rl-surface-2 transition-colors duration-150">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-semibold text-rl-text">{{ $ch->title }}</span>
                                        @if($ch->is_featured)
                                            <span class="px-2 py-0.5 rounded bg-rl-accent-soft text-rl-accent border border-rl-accent/40 text-[11px] font-bold">Featured Home</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-rl-muted font-mono mt-0.5">/challenges/{{ $ch->slug }} &middot; {{ $ch->sponsors_count }} sponsor</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-rl-text font-medium">{{ $ch->type_label }}</div>
                                    <div class="text-xs text-rl-muted font-mono tabular-nums mt-0.5">
                                        {{ $ch->start_date?->timezone('Asia/Jakarta')->format('d M Y') }} &ndash; {{ $ch->end_date?->timezone('Asia/Jakarta')->format('d M Y') }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-right font-mono tabular-nums text-rl-text">
                                    Rp{{ number_format($ch->deposit_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-4 text-right font-mono tabular-nums text-rl-text font-semibold">
                                    {{ number_format($ch->participants_count) }}
                                </td>
                                <td class="px-5 py-4">
                                    <span class="px-2 py-1 rounded text-xs font-semibold {{ $ch->status === 'active' ? 'bg-rl-accent text-rl-accent-fg' : ($ch->status === 'upcoming' ? 'bg-amber-400 text-slate-950' : 'bg-rl-surface-2 border border-rl-border text-rl-secondary') }}">
                                        {{ $ch->status_label }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        <a href="{{ route('admin.challenges.participants', $ch) }}" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border hover:bg-rl-surface-hover text-rl-accent text-xs font-semibold transition-colors duration-150">
                                            Peserta
                                        </a>
                                        <a href="{{ route('admin.challenges.edit', $ch) }}" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border hover:bg-rl-surface-hover text-rl-text text-xs font-semibold transition-colors duration-150">
                                            Edit
                                        </a>
                                        <a href="{{ route('admin.challenges.export-csv', $ch) }}" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border hover:bg-rl-surface-hover text-rl-secondary text-xs font-semibold transition-colors duration-150">
                                            CSV
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-rl-secondary">
                                    Belum ada challenge. Klik "+ Buat Challenge" untuk membuat yang pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($challenges->hasPages())
                <div class="px-5 py-4 border-t border-rl-border">
                    {{ $challenges->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
