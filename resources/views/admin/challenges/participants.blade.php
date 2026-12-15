@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $supportsLightTheme = true;
@endphp

@section('title', 'Peserta Challenge: '.$challenge->title)

@section('content')
<div class="rl-page pt-0 pb-12 px-4 md:px-8 min-h-screen">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-rl-border pb-5">
            <div>
                <h1 class="rl-heading text-2xl text-rl-text">Peserta: {{ $challenge->title }}</h1>
                <p class="text-sm text-rl-secondary mt-1">{{ $challenge->type_label }} &middot; Deposit Rp{{ number_format($challenge->deposit_amount, 0, ',', '.') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.challenges.export-csv', $challenge) }}" class="rl-btn rl-btn-primary">
                    Export CSV (Laporan Sponsor)
                </a>
                <a href="{{ route('admin.challenges.edit', $challenge) }}" class="rl-btn rl-btn-secondary">
                    Edit Challenge
                </a>
                <a href="{{ route('admin.challenges.index') }}" class="rl-btn rl-btn-secondary">
                    Daftar Challenge
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-sm text-rl-text">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-sm text-rose-100">{{ session('error') }}</div>
        @endif

        <!-- KPI Summary -->
        <div class="grid grid-cols-2 md:grid-cols-5 gap-3.5">
            <div class="rl-card p-4">
                <div class="text-xs text-rl-muted">Total Peserta</div>
                <div class="text-xl font-mono tabular-nums font-bold text-rl-text mt-1">{{ number_format($summary['total']) }}</div>
            </div>
            <div class="rl-card p-4">
                <div class="text-xs text-rl-muted">Selesai (Finisher)</div>
                <div class="text-xl font-mono tabular-nums font-bold text-rl-accent mt-1">{{ number_format($summary['completed']) }}</div>
            </div>
            <div class="rl-card p-4">
                <div class="text-xs text-rl-muted">Deposit Ditahan</div>
                <div class="text-xl font-mono tabular-nums font-bold text-amber-500 mt-1">{{ number_format($summary['held']) }}</div>
            </div>
            <div class="rl-card p-4">
                <div class="text-xs text-rl-muted">Deposit Direfund</div>
                <div class="text-xl font-mono tabular-nums font-bold text-rl-text mt-1">{{ number_format($summary['refunded']) }}</div>
            </div>
            <div class="rl-card p-4">
                <div class="text-xs text-rl-muted">Hangus / DQ</div>
                <div class="text-xl font-mono tabular-nums font-bold text-rose-500 mt-1">{{ number_format($summary['forfeited']) }}</div>
            </div>
        </div>

        @if($challenge->type === 'clue_hunt')
            <section class="rl-card p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-rl-border pb-3">
                    <h2 class="rl-heading text-lg text-rl-text">Review Bukti Clue Hunt</h2>
                    <span class="text-xs font-mono text-amber-500 font-semibold">{{ $summary['pending_clues'] }} menunggu review</span>
                </div>
                @if($pendingClues->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($pendingClues as $sub)
                            <div class="rl-panel p-4 flex gap-4">
                                <a href="{{ $sub->resolved_photo_url }}" target="_blank" rel="noopener noreferrer" class="w-24 h-24 rounded-md overflow-hidden bg-rl-surface shrink-0 border border-rl-border">
                                    <img src="{{ $sub->resolved_photo_url }}" alt="Bukti clue #{{ $sub->clue_index }}" class="w-full h-full object-cover">
                                </a>
                                <div class="flex-1 min-w-0 space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-rl-text truncate">{{ $sub->participant?->user?->name ?? '-' }} &middot; Clue #{{ $sub->clue_index }}</span>
                                        <span class="px-2 py-0.5 rounded font-semibold {{ $sub->status === 'approved' ? 'bg-rl-accent text-rl-accent-fg' : ($sub->status === 'rejected' ? 'bg-rose-900 text-rose-100' : 'bg-amber-400 text-slate-950') }}">{{ ucfirst($sub->status) }}</span>
                                    </div>
                                    <div class="text-rl-muted font-mono">{{ $sub->submitted_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</div>
                                    @if($sub->strava_activity_url)
                                        <a href="{{ $sub->strava_activity_url }}" target="_blank" rel="noopener noreferrer" class="text-rl-accent hover:underline block truncate">Lihat Strava</a>
                                    @endif
                                    @if($sub->status === 'pending')
                                        <div class="flex gap-2 pt-2">
                                            <form method="POST" action="{{ route('admin.challenges.clues.review', [$challenge, $sub]) }}">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="px-3 py-1.5 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold cursor-pointer">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.challenges.clues.review', [$challenge, $sub]) }}" onsubmit="const r = prompt('Alasan penolakan:'); if (r === null) return false; this.querySelector('[name=rejection_reason]').value = r;">
                                                @csrf
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="rejection_reason" value="">
                                                <button type="submit" class="px-3 py-1.5 rounded-md bg-rose-900 hover:bg-rose-800 text-rose-100 font-semibold cursor-pointer">Reject</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-rl-secondary">Belum ada submission clue dari peserta.</p>
                @endif
            </section>
        @endif

        <!-- Participants Table -->
        <div class="rl-card overflow-hidden">
            <div class="p-5 border-b border-rl-border">
                <form method="GET" action="{{ route('admin.challenges.participants', $challenge) }}" class="flex flex-col sm:flex-row gap-3">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama / email / HP…" class="rl-input flex-1">
                    <select name="status" class="rl-input sm:!w-44">
                        <option value="">Semua Status</option>
                        @foreach(['registered' => 'Registered', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'disqualified' => 'Disqualified'] as $k => $v)
                            <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    <select name="deposit_status" class="rl-input sm:!w-44">
                        <option value="">Semua Deposit</option>
                        @foreach(['held' => 'Ditahan (Held)', 'refunded' => 'Direfund', 'forfeited' => 'Hangus'] as $k => $v)
                            <option value="{{ $k }}" @selected($depositStatus === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rl-btn rl-btn-secondary">Filter</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-rl-border text-sm">
                    <thead class="bg-rl-surface-2 text-xs uppercase text-rl-secondary">
                        <tr>
                            <th class="px-5 py-3.5 text-left font-semibold">Rank</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Runner</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Progress</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Status</th>
                            <th class="px-5 py-3.5 text-left font-semibold">Deposit</th>
                            <th class="px-5 py-3.5 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rl-border">
                        @forelse($participants as $p)
                            @php
                                $p->setRelation('challenge', $challenge);
                            @endphp
                            <tr class="hover:bg-rl-surface-2 transition-colors duration-150">
                                <td class="px-5 py-4 font-mono tabular-nums font-bold text-rl-text">{{ $p->final_rank ? '#'.$p->final_rank : '-' }}</td>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-rl-text">{{ $p->user?->name ?? '-' }}</div>
                                    <div class="text-xs text-rl-muted">{{ $p->user?->email ?? '' }} &middot; {{ $p->user?->phone ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-xs font-semibold text-rl-text">{{ $p->formatted_progress }} ({{ $p->progress_percent }}%)</div>
                                    <div class="text-xs text-rl-muted font-mono mt-0.5">{{ $p->formatted_pace ?: ($p->final_result['completion_time_formatted'] ?? 'Belum sinkron') }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $p->status === 'completed' ? 'bg-rl-accent text-rl-accent-fg' : ($p->status === 'disqualified' ? 'bg-rose-900 text-rose-100' : 'bg-rl-surface-2 border border-rl-border text-rl-secondary') }}">
                                        {{ ucfirst(str_replace('_', ' ', $p->status)) }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 font-mono tabular-nums text-xs">
                                    <div class="text-rl-text font-semibold">Rp{{ number_format($p->deposit_amount_paid, 0, ',', '.') }}</div>
                                    <div class="{{ $p->deposit_status === 'refunded' ? 'text-rl-accent font-semibold' : ($p->deposit_status === 'forfeited' ? 'text-rose-500 font-semibold' : 'text-amber-500 font-semibold') }}">
                                        {{ strtoupper($p->deposit_status) }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex gap-1.5">
                                        @if($p->deposit_status === 'held' && $p->status !== 'disqualified')
                                            <form method="POST" action="{{ route('admin.challenges.participants.verify-refund', [$challenge, $p]) }}" onsubmit="return confirm('Verifikasi selesai dan refund deposit ke dompet runner?')">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg text-xs font-bold cursor-pointer">
                                                    Verifikasi &amp; Refund
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.challenges.participants.disqualify', [$challenge, $p]) }}" onsubmit="const r = prompt('Alasan diskualifikasi (deposit hangus):'); if (r === null) return false; this.querySelector('[name=reason]').value = r;">
                                                @csrf
                                                <input type="hidden" name="reason" value="">
                                                <button type="submit" class="px-3 py-1.5 rounded-md bg-rose-900 hover:bg-rose-800 text-rose-100 text-xs font-semibold cursor-pointer">
                                                    Diskualifikasi
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-rl-muted">-</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-rl-secondary">Belum ada peserta pada challenge ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($participants->hasPages())
                <div class="px-5 py-4 border-t border-rl-border">
                    {{ $participants->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
