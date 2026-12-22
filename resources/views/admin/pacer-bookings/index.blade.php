@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Admin Transaksi & Sengketa Pacer | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-6xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Transaksi, Escrow &amp; Sengketa Pacer
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Pantau dana escrow aktif, pendapatan fee platform 10%, dan selesaikan sengketa antar runner dan pacer.
                </p>
            </div>
            <a href="{{ route('admin.pacers.index') }}" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition shrink-0">
                Verifikasi Pacer
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
        @endif

        {{-- Metrics --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Dana Escrow Ditahan</div>
                <div class="text-xl font-mono font-bold text-amber-300 tabular-nums mt-1">Rp {{ number_format($escrowHeld, 0, ',', '.') }}</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Fee Platform Terealisasi</div>
                <div class="text-xl font-mono font-bold text-lime-300 tabular-nums mt-1">Rp {{ number_format($platformFeeEarned, 0, ',', '.') }}</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Sengketa Menunggu Keputusan</div>
                <div class="text-xl font-mono font-bold {{ $disputedCount > 0 ? 'text-rose-400' : 'text-white' }} tabular-nums mt-1">{{ $disputedCount }}</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Booking Selesai</div>
                <div class="text-xl font-mono font-bold text-white tabular-nums mt-1">{{ $completedCount }}</div>
            </div>
        </div>

        {{-- Status Filter --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach([
                    'all' => 'Semua',
                    'requested' => 'Cek Jadwal',
                    'awaiting_payment' => 'Menunggu Bayar',
                    'disputed' => 'Sengketa ('.$disputedCount.')',
                    'paid' => 'Menunggu Pacer',
                    'accepted' => 'Diterima / Berjalan',
                    'completed' => 'Selesai',
                    'refunded' => 'Refund',
                ] as $stKey => $stLabel)
                    <a href="{{ route('admin.pacer-bookings.index', ['status' => $stKey, 'search' => $search]) }}"
                       class="px-3.5 py-2 rounded-md text-xs font-semibold border transition {{ $status === $stKey ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800 hover:text-white' }}">
                        {{ $stLabel }}
                    </a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.pacer-bookings.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input name="search" type="text" value="{{ $search }}" placeholder="Invoice / lomba / nama..."
                       class="px-3.5 py-2 rounded-md bg-slate-900 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                <button type="submit" class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white cursor-pointer">Cari</button>
            </form>
        </div>

        {{-- Bookings List --}}
        <div class="space-y-3">
            @forelse($bookings as $b)
                @php $st = $b->statusEnum(); @endphp
                <article class="rounded-lg bg-slate-900 border {{ $b->status === 'disputed' ? 'border-rose-700' : 'border-slate-800' }} p-5 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-2 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-bold text-white">{{ $b->invoice_number }}</span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $st->badgeClass() }}">{{ $st->label() }}</span>
                                @if($b->dispute_resolution)
                                    <span class="px-2 py-0.5 rounded text-xs font-mono bg-slate-800 text-slate-200">Keputusan: {{ $b->dispute_resolution }}</span>
                                @endif
                            </div>

                            <div class="text-xs text-slate-300 flex flex-wrap gap-x-4 gap-y-1">
                                <span>Runner: <strong class="text-white">{{ $b->runner?->name ?? '-' }}</strong></span>
                                <span>Pacer: <strong class="text-white">{{ $b->pacer?->user?->name ?? '-' }}</strong></span>
                                <span>Lomba: <strong class="text-white">{{ $b->event_name ?: '-' }}</strong></span>
                                <span>Jadwal: <strong class="font-mono text-white">{{ $b->sessionScheduleLabel() }}</strong></span>
                            </div>

                            <div class="text-xs font-mono text-slate-300 flex flex-wrap gap-x-4 gap-y-1 tabular-nums">
                                <span>Total Jasa: <strong class="text-white">Rp {{ number_format((float) $b->total_amount, 0, ',', '.') }}</strong></span>
                                <span>Escrow Masuk: <strong class="text-amber-300">Rp {{ number_format($b->escrowAmount(), 0, ',', '.') }}</strong> ({{ $b->paymentStatusLabel() }})</span>
                                <span>Fee ({{ number_format((float) $b->fee_percent, 0) }}%): <strong class="text-lime-300">Rp {{ number_format((float) $b->platform_fee_amount, 0, ',', '.') }}</strong></span>
                                <span>Hak Pacer: <strong class="text-white">Rp {{ number_format((float) $b->pacer_amount, 0, ',', '.') }}</strong></span>
                                @if($b->requested_pace || $b->actual_pace)
                                    <span>Pace Diminta/Real: {{ $b->requested_pace ?: '-' }} / {{ $b->actual_pace ?: '-' }}</span>
                                @endif
                            </div>

                            @if($b->dispute_reason)
                                <div class="rounded-md bg-slate-950 border border-rose-900 p-3 text-xs space-y-1">
                                    <div class="font-semibold text-rose-300">Alasan Sengketa Runner:</div>
                                    <p class="text-slate-200">{{ $b->dispute_reason }}</p>
                                    @if($b->dispute_evidence_url)
                                        <div>
                                            <a href="{{ $b->dispute_evidence_url }}" target="_blank" rel="noopener noreferrer" class="text-lime-300 underline">
                                                Lihat Bukti GPS / Tautan
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @if($b->status === 'disputed')
                            <form method="POST" action="{{ route('admin.pacer-bookings.resolve', $b->id) }}" class="lg:w-72 shrink-0 rounded-md bg-slate-950 border border-slate-800 p-3.5 space-y-2.5">
                                @csrf
                                <div class="text-xs font-semibold text-white">Putuskan Sengketa</div>
                                <select name="decision" required class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-xs text-white">
                                    <option value="refund_runner">Refund 100% ke Runner</option>
                                    <option value="release_pacer">Cairkan 90/10 ke Pacer</option>
                                    <option value="split_50_50">Bagi Adil (50% Runner / 40% Pacer / 10% Fee)</option>
                                </select>
                                <input name="admin_note" type="text" placeholder="Catatan keputusan admin (opsional)"
                                       class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-xs text-white">
                                <button type="submit" onclick="return confirm('Eksekusi perpindahan dana escrow sesuai keputusan ini?')"
                                        class="w-full py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer">
                                    Eksekusi Keputusan
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">
                    Belum ada transaksi booking pacer.
                </div>
            @endforelse
        </div>

        @if($bookings->hasPages())
            <div>{{ $bookings->links() }}</div>
        @endif
    </div>
</div>
@endsection
