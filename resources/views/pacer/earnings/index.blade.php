@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Penghasilan Pacer | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-5xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Penghasilan &amp; Pencairan Pacer
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Dana transaksi masuk ke saldo wallet setelah lomba selesai (atau otomatis 3 hari pasca tanggal lomba tanpa sengketa).
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pacer.profile.edit') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Edit Profil Pacer
                </a>
                <a href="{{ route('pacer.rates.index') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Tarif Saya
                </a>
                <a href="{{ route('pacer.bookings.inbox') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Inbox Booking
                </a>
                <a href="{{ route('wallet.index', ['action' => 'withdraw']) }}#withdraw-form" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition">
                    Tarik Dana ke Rekening
                </a>
            </div>
        </div>

        {{-- Ringkasan Saldo --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-5">
                <div class="text-xs text-slate-400">Saldo Siap Tarik (Wallet)</div>
                <div class="text-2xl font-mono font-bold text-lime-300 tabular-nums mt-1.5">
                    Rp {{ number_format((float) $wallet->balance, 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-400 mt-2">Bisa dicairkan langsung ke rekening bank kamu.</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-5">
                <div class="text-xs text-slate-400">Tertahan di Escrow</div>
                <div class="text-2xl font-mono font-bold text-amber-300 tabular-nums mt-1.5">
                    Rp {{ number_format($escrowAmount, 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-400 mt-2">Estimasi bersih dari booking lunas / berjalan.</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-5">
                <div class="text-xs text-slate-400">Total Pendapatan Selesai</div>
                <div class="text-2xl font-mono font-bold text-white tabular-nums mt-1.5">
                    Rp {{ number_format($totalEarned, 0, ',', '.') }}
                </div>
                <div class="text-xs text-slate-400 mt-2">{{ $pacer->completed_count }} booking selesai • Rating {{ $pacer->avg_rating ? number_format((float) $pacer->avg_rating, 1) : '-' }}</div>
            </div>
        </div>

        {{-- Riwayat Transaksi Booking Pacer --}}
        <section class="rounded-lg bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between">
                <h2 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                    Riwayat Booking &amp; Pendapatan
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-950 text-xs text-slate-400 border-b border-slate-800">
                        <tr>
                            <th class="px-5 py-3 font-medium">Invoice &amp; Lomba</th>
                            <th class="px-5 py-3 font-medium">Runner</th>
                            <th class="px-5 py-3 font-medium">Tanggal</th>
                            <th class="px-5 py-3 font-medium text-right">Total</th>
                            <th class="px-5 py-3 font-medium text-right">Fee</th>
                            <th class="px-5 py-3 font-medium text-right">Bersih Pacer</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($completedBookings as $b)
                            <tr class="hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="font-mono text-xs font-semibold text-white">{{ $b->invoice_number }}</div>
                                    <div class="text-xs text-slate-400">{{ $b->event_name ?: ($b->rate?->label ?? 'Jasa Pacing') }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-slate-200">{{ $b->runner->name ?? '-' }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs text-slate-300">{{ $b->race_date ? $b->race_date->format('d M Y') : '-' }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs text-right text-slate-300 tabular-nums">Rp {{ number_format((float) $b->total_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 font-mono text-xs text-right text-slate-400 tabular-nums">-Rp {{ number_format((float) $b->platform_fee_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 font-mono text-sm font-bold text-right text-lime-300 tabular-nums">Rp {{ number_format((float) $b->pacer_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $b->statusEnum()->badgeClass() }}">
                                        {{ $b->statusEnum()->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-sm text-slate-400">
                                    Belum ada transaksi pacer yang lunas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($completedBookings->hasPages())
                <div class="px-5 py-4 border-t border-slate-800">
                    {{ $completedBookings->links() }}
                </div>
            @endif
        </section>

        {{-- Riwayat Mutasi Wallet & Penarikan --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-3">
                <h2 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                    Mutasi Payout Terbaru
                </h2>
                @forelse($transactions as $tx)
                    <div class="flex items-center justify-between gap-3 py-2.5 border-b border-slate-800 last:border-0 text-xs">
                        <div class="min-w-0">
                            <div class="text-slate-200 font-medium truncate">{{ $tx->description }}</div>
                            <div class="text-slate-400 font-mono mt-0.5">{{ $tx->created_at->format('d M Y H:i') }}</div>
                        </div>
                        <div class="font-mono font-bold shrink-0 tabular-nums {{ $tx->type === 'withdraw' ? 'text-rose-300' : 'text-lime-300' }}">
                            {{ $tx->type === 'withdraw' ? '-' : '+' }}Rp {{ number_format((float) $tx->amount, 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Belum ada mutasi pencairan.</p>
                @endforelse
            </section>

            <section class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                        Riwayat Penarikan Dana
                    </h2>
                    <a href="{{ route('wallet.index', ['action' => 'withdraw']) }}#withdraw-form" class="text-xs font-semibold text-lime-300 hover:underline">
                        Ajukan Penarikan
                    </a>
                </div>
                @forelse($withdrawals as $wd)
                    <div class="flex items-center justify-between gap-3 py-2.5 border-b border-slate-800 last:border-0 text-xs">
                        <div>
                            <div class="text-slate-200 font-medium">{{ $wd->bank_name }} • {{ $wd->bank_account_number }}</div>
                            <div class="text-slate-400 font-mono mt-0.5">{{ $wd->created_at->format('d M Y H:i') }}</div>
                        </div>
                        <div class="text-right">
                            <div class="font-mono font-bold text-white tabular-nums">Rp {{ number_format((float) $wd->amount, 0, ',', '.') }}</div>
                            <div class="text-xs text-slate-400 uppercase">{{ $wd->status }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Belum ada pengajuan penarikan dana.</p>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
