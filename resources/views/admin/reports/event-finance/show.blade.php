@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $fmtRp = static function ($amount): string {
        $val = (float) ($amount ?? 0);
        return ($val < 0 ? '- Rp ' : 'Rp ') . number_format(abs($val), 0, ',', '.');
    };
    $nonSettledList = $non_settled_midtrans ?? [];
    $channelsList = $payment_channels ?? [];

    $platformCh = array_filter($channelsList, fn ($c) => ($c['group'] ?? '') === 'platform');
    $nonPlatformCh = array_filter($channelsList, fn ($c) => ($c['group'] ?? '') !== 'platform');
    $sumCol = static fn (array $rows, string $col): float => (float) array_sum(array_column($rows, $col));
@endphp

@section('title', 'Event Finance - ' . $event->name)

@section('content')
<div class="min-h-screen bg-slate-950 pt-0 pb-10 px-4 md:px-8 font-sans">
    <div class="max-w-7xl mx-auto space-y-6" id="finance-report-capture">
        <!-- Header -->
        <div class="pt-4 pb-2 border-b border-slate-800">
            <nav class="flex mb-3" aria-label="Breadcrumb" data-html2canvas-ignore="true">
                <ol class="inline-flex items-center space-x-1 md:space-x-2 text-xs text-slate-300">
                    <li>
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition duration-150">Dashboard</a>
                    </li>
                    <li class="text-slate-600">/</li>
                    <li>
                        <a href="{{ route('admin.reports.event-finance.index') }}" class="hover:text-white transition duration-150">Event Finance</a>
                    </li>
                    <li class="text-slate-600">/</li>
                    <li class="text-white font-semibold">Detail #{{ $event->id }}</li>
                </ol>
            </nav>

            <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; font-weight: 800; letter-spacing: -0.03em;">
                        Laporan Keuangan Event
                    </h1>
                    <p class="text-sm text-slate-300 mt-1">
                        {{ $event->name }} &middot; EO: <span class="text-white font-semibold">{{ $event->user ? $event->user->name : '-' }}</span>
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2" data-html2canvas-ignore="true">
                    <a href="{{ route('admin.reports.event-finance.export-excel', $event) }}" class="px-3.5 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition duration-150">
                        Export Excel
                    </a>
                    <button type="button" onclick="exportReportAsImage()" class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs font-semibold transition duration-150 cursor-pointer">
                        Export Gambar
                    </button>
                    <a href="{{ route('eo.events.participants', $event) }}" class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-semibold transition duration-150">
                        Daftar Peserta
                    </a>
                    <a href="{{ route('admin.events.edit', $event) }}" class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-semibold transition duration-150">
                        Edit Event
                    </a>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-md bg-slate-900 border border-lime-700 text-lime-300 text-sm font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <!-- 4 Core KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <!-- 1. Hak EO Terverifikasi (Dana Platform) -->
            <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-300">Hak EO (Dana Platform)</span>
                        <span class="px-2 py-0.5 rounded bg-lime-950 text-lime-300 text-xs font-semibold">Midtrans / Moota</span>
                    </div>
                    <div class="text-2xl font-bold font-mono tabular-nums text-white mt-2">
                        {{ $fmtRp($paid['verified_eo_amount'] ?? 0) }}
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-800 space-y-1 text-xs text-slate-300">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Terverifikasi</span>
                        <span class="font-mono tabular-nums text-slate-200">{{ number_format($paid['verified_participants_count'] ?? 0) }} org &middot; {{ number_format($paid['verified_tx_count'] ?? 0) }} tx</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Total Net Semua Jalur</span>
                        <span class="font-mono tabular-nums text-white font-semibold">{{ $fmtRp($paid['eo_amount'] ?? 0) }}</span>
                    </div>
                </div>
            </div>

            <!-- 2. Offline / Manual / Non-Settlement -->
            <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-300">Offline / Manual / Non-Settled</span>
                        <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 text-xs font-medium">Luar Platform</span>
                    </div>
                    <div class="text-2xl font-bold font-mono tabular-nums text-white mt-2">
                        {{ $fmtRp($paid['non_platform_eo_amount'] ?? 0) }}
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-800 space-y-1 text-xs text-slate-300">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Midtrans Non-Settled</span>
                        <span class="font-mono tabular-nums {{ ($paid['midtrans_manual_tx_count'] ?? 0) > 0 ? 'text-amber-300 font-semibold' : 'text-slate-200' }}">
                            {{ $fmtRp($paid['midtrans_manual_eo_amount'] ?? 0) }} ({{ number_format($paid['midtrans_manual_tx_count'] ?? 0) }} tx)
                        </span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Offline / Manual / CSV / COD</span>
                        <span class="font-mono tabular-nums text-slate-200">
                            {{ $fmtRp($paid['offline_manual_eo_amount'] ?? 0) }} ({{ number_format($paid['offline_manual_tx_count'] ?? 0) }} tx)
                        </span>
                    </div>
                </div>
            </div>

            <!-- 3. Sudah Dibayar Admin -->
            <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-300">Sudah Dibayar Admin</span>
                        <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 text-xs font-mono tabular-nums">{{ number_format($payouts->where('status', 'completed')->count()) }} payout</span>
                    </div>
                    <div class="text-2xl font-bold font-mono tabular-nums text-white mt-2">
                        {{ $fmtRp($settled_amount ?? 0) }}
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-800 space-y-1 text-xs text-slate-300">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Total Peserta Lunas</span>
                        <span class="font-mono tabular-nums text-slate-200">{{ number_format($paid['participants_count'] ?? 0) }} org &middot; {{ number_format($paid['tx_count'] ?? 0) }} tx</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Platform Fee Total</span>
                        <span class="font-mono tabular-nums text-slate-200">{{ $fmtRp($paid['admin_fee'] ?? 0) }}</span>
                    </div>
                </div>
            </div>

            <!-- 4. Sisa Harus Dibayar Admin -->
            <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-300">Sisa Harus Dibayar Admin</span>
                        <span class="px-2 py-0.5 rounded bg-slate-800 text-lime-300 text-xs font-semibold">Dana Platform</span>
                    </div>
                    <div class="text-2xl font-bold font-mono tabular-nums {{ ($remaining_amount ?? 0) > 0 ? 'text-lime-400' : 'text-white' }} mt-2">
                        {{ $fmtRp($remaining_amount ?? 0) }}
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-800 space-y-1 text-xs text-slate-300">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Kode Unik (Non-EO)</span>
                        <span class="font-mono tabular-nums text-slate-200">{{ $fmtRp($paid['unique_code'] ?? 0) }}</span>
                    </div>
                    @if(abs(($remaining_all_amount ?? 0) - ($remaining_amount ?? 0)) >= 1)
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400">Selisih Jika + Offline</span>
                            <span class="font-mono tabular-nums text-slate-300">{{ $fmtRp($remaining_all_amount ?? 0) }}</span>
                        </div>
                    @else
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400">Dasar Hitung</span>
                            <span class="text-slate-200">Tanpa fee &amp; kode unik</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Laporan Sumber Pembayaran: Midtrans / Moota / Offline / Manual -->
        <section class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; font-weight: 800; letter-spacing: -0.03em;">
                        Laporan Pembayaran (Midtrans / Offline / Manual)
                    </h2>
                    <p class="text-xs text-slate-300 mt-0.5">
                        Hak EO dihitung bersih dari harga setelah diskon (tidak termasuk Platform Fee dan Kode Unik transfer).
                    </p>
                </div>
                <span class="text-xs font-mono tabular-nums text-slate-300">{{ count($channelsList) }} kanal tercatat</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-sm">
                    <thead class="bg-slate-950">
                        <tr class="text-xs font-semibold text-slate-300">
                            <th class="px-4 py-3 text-left">Sumber Pembayaran</th>
                            <th class="px-3 py-3 text-left">Status Dana</th>
                            <th class="px-3 py-3 text-right">Tx</th>
                            <th class="px-3 py-3 text-right">Peserta</th>
                            <th class="px-3 py-3 text-right">Gross</th>
                            <th class="px-3 py-3 text-right">Diskon</th>
                            <th class="px-3 py-3 text-right">Platform Fee</th>
                            <th class="px-3 py-3 text-right">Kode Unik</th>
                            <th class="px-3 py-3 text-right">Dibayar Peserta</th>
                            <th class="px-4 py-3 text-right">Hak EO (Net)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach($channelsList as $ch)
                            @php
                                $badgeClass = match($ch['group'] ?? 'offline') {
                                    'platform' => 'bg-lime-950 text-lime-300',
                                    'warning' => 'bg-amber-950 text-amber-300',
                                    'free' => 'bg-slate-800 text-slate-300',
                                    default => 'bg-slate-800 text-slate-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-950 transition duration-150">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-white">{{ $ch['label'] }}</div>
                                    <div class="text-xs text-slate-400 mt-0.5">{{ $ch['sublabel'] }}</div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $badgeClass }}">{{ $ch['badge'] }}</span>
                                </td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-200">{{ number_format($ch['tx_count']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-200">{{ number_format($ch['participants_count']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-200 whitespace-nowrap">{{ $fmtRp($ch['total_original']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-300 whitespace-nowrap">{{ $fmtRp($ch['discount_amount']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-300 whitespace-nowrap">{{ $fmtRp($ch['admin_fee']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-300 whitespace-nowrap">{{ $fmtRp($ch['unique_code']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-200 whitespace-nowrap">{{ $fmtRp($ch['final_amount']) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums font-bold whitespace-nowrap {{ ($ch['group'] ?? '') === 'platform' ? 'text-lime-400' : 'text-white' }}">
                                    {{ $fmtRp($ch['eo_amount']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-950 border-t border-slate-800 text-xs">
                        <tr class="text-slate-200 font-semibold">
                            <td colspan="2" class="px-4 py-2.5 text-lime-300">Subtotal Dana Platform (Midtrans / Moota Terverifikasi)</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums">{{ number_format($sumCol($platformCh, 'tx_count')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums">{{ number_format($sumCol($platformCh, 'participants_count')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($platformCh, 'total_original')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($platformCh, 'discount_amount')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($platformCh, 'admin_fee')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($platformCh, 'unique_code')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($platformCh, 'final_amount')) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono tabular-nums font-bold text-lime-400 whitespace-nowrap">{{ $fmtRp($sumCol($platformCh, 'eo_amount')) }}</td>
                        </tr>
                        <tr class="text-slate-300 font-semibold border-t border-slate-800">
                            <td colspan="2" class="px-4 py-2.5">Subtotal Offline / Manual / Non-Settlement / Gratis</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums">{{ number_format($sumCol($nonPlatformCh, 'tx_count')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums">{{ number_format($sumCol($nonPlatformCh, 'participants_count')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($nonPlatformCh, 'total_original')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($nonPlatformCh, 'discount_amount')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($nonPlatformCh, 'admin_fee')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($nonPlatformCh, 'unique_code')) }}</td>
                            <td class="px-3 py-2.5 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($sumCol($nonPlatformCh, 'final_amount')) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono tabular-nums font-bold text-white whitespace-nowrap">{{ $fmtRp($sumCol($nonPlatformCh, 'eo_amount')) }}</td>
                        </tr>
                        <tr class="text-white font-bold border-t border-slate-700 text-sm">
                            <td colspan="2" class="px-4 py-3">Total Semua Pembayaran Lunas</td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums">{{ number_format($paid['tx_count'] ?? 0) }}</td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums">{{ number_format($paid['participants_count'] ?? 0) }}</td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($paid['total_original'] ?? 0) }}</td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums text-amber-300 whitespace-nowrap">{{ $fmtRp($paid['discount_amount'] ?? 0) }}</td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($paid['admin_fee'] ?? 0) }}</td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($paid['unique_code'] ?? 0) }}</td>
                            <td class="px-3 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp($paid['final_amount'] ?? 0) }}</td>
                            <td class="px-4 py-3 text-right font-mono tabular-nums text-white whitespace-nowrap">{{ $fmtRp($paid['eo_amount'] ?? 0) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if(count($nonSettledList) > 0)
                <div class="border-t border-slate-800 px-5 py-4 bg-slate-950">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div class="text-xs font-bold text-amber-300">
                            Audit {{ count($nonSettledList) }} Transaksi Midtrans Non-Settlement (Diubah Paid Manual / Sandbox)
                        </div>
                        <button type="button" onclick="document.getElementById('nonSettledAuditWrap').classList.toggle('hidden')" class="px-2.5 py-1 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 cursor-pointer" data-html2canvas-ignore="true">
                            Tampilkan / Sembunyikan
                        </button>
                    </div>
                    <div id="nonSettledAuditWrap" class="hidden overflow-x-auto border border-slate-800 rounded-lg bg-slate-900">
                        <table class="min-w-full divide-y divide-slate-800 text-xs">
                            <thead class="bg-slate-950 text-slate-300">
                                <tr>
                                    <th class="px-3 py-2 text-left">Ref / Order ID</th>
                                    <th class="px-3 py-2 text-left">Peserta / PIC</th>
                                    <th class="px-3 py-2 text-left">Alasan</th>
                                    <th class="px-3 py-2 text-left">Tanggal</th>
                                    <th class="px-3 py-2 text-right">Net EO</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800 text-slate-200">
                                @foreach($nonSettledList as $ns)
                                    <tr>
                                        <td class="px-3 py-2 font-mono">
                                            <div class="text-white font-semibold">{{ $ns['public_ref'] }}</div>
                                            <div class="text-slate-400">{{ $ns['midtrans_order_id'] }}</div>
                                        </td>
                                        <td class="px-3 py-2">
                                            <div class="text-white">{{ $ns['participants_names'] }}</div>
                                            <div class="text-slate-400">PIC: {{ $ns['pic_name'] }} ({{ $ns['participants_count'] }} org)</div>
                                        </td>
                                        <td class="px-3 py-2 text-amber-300">{{ $ns['reason'] }}</td>
                                        <td class="px-3 py-2 font-mono text-slate-300 whitespace-nowrap">{{ $ns['paid_at'] }}</td>
                                        <td class="px-3 py-2 text-right font-mono font-bold text-white whitespace-nowrap">{{ $fmtRp($ns['eo_amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>

        <!-- Ringkasan Lunas, Pending, & Addons -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-800">
                    <h3 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; font-weight: 800; letter-spacing: -0.03em;">Ringkasan Lunas</h3>
                </div>
                <div class="p-5 space-y-2.5 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-300">Gross (Termasuk Addons)</span>
                        <span class="text-white font-mono tabular-nums font-semibold">{{ $fmtRp($paid['total_original'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-800">
                        <span class="text-slate-300">Total Addons</span>
                        <span class="text-amber-300 font-mono tabular-nums font-semibold">{{ $fmtRp($addons['total_amount'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <span class="text-slate-300">Net Tiket (Tanpa Addons)</span>
                        <span class="text-white font-mono tabular-nums font-semibold">{{ $fmtRp(($paid['total_original'] ?? 0) - ($addons['total_amount'] ?? 0)) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-300">Diskon Kupon</span>
                        <span class="text-white font-mono tabular-nums font-semibold">{{ $fmtRp($paid['discount_amount'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-800">
                        <span class="text-slate-200 font-semibold">Hak EO Bersih (Semua Jalur)</span>
                        <span class="text-lime-400 font-mono tabular-nums font-bold">{{ $fmtRp($paid['eo_amount'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-300">Platform Fee</span>
                        <span class="text-slate-200 font-mono tabular-nums">{{ $fmtRp($paid['admin_fee'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-300">Kode Unik Transfer (Non-EO)</span>
                        <span class="text-slate-200 font-mono tabular-nums">{{ $fmtRp($paid['unique_code'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-800">
                        <span class="text-slate-200 font-semibold">Total Dibayar Peserta</span>
                        <span class="text-white font-mono tabular-nums font-bold text-base">{{ $fmtRp($paid['final_amount'] ?? 0) }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-800">
                    <h3 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; font-weight: 800; letter-spacing: -0.03em;">Transaksi Pending</h3>
                </div>
                <div class="p-5 space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-300">Peserta Pending</span>
                        <span class="text-white font-mono tabular-nums font-bold">{{ number_format($pending['participants_count'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-300">Transaksi Pending</span>
                        <span class="text-white font-mono tabular-nums font-bold">{{ number_format($pending['tx_count'] ?? 0) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-800">
                        <span class="text-slate-300">Nominal Pending</span>
                        <span class="text-white font-mono tabular-nums font-bold">{{ $fmtRp($pending['final_amount'] ?? 0) }}</span>
                    </div>
                </div>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-800">
                    <h3 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; font-weight: 800; letter-spacing: -0.03em;">Breakdown Addons (Lunas)</h3>
                </div>
                <div class="p-5 space-y-2.5 text-sm max-h-[260px] overflow-y-auto">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-2 text-xs font-semibold text-slate-300">
                        <span>Nama Addon</span>
                        <span>Total</span>
                    </div>
                    @forelse($addons['by_name'] as $name => $info)
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-slate-200 break-words leading-snug">{{ $name }} <span class="text-xs text-slate-400 font-mono">({{ $info['count'] }}x)</span></span>
                            <span class="text-white font-mono tabular-nums font-semibold whitespace-nowrap">{{ $fmtRp($info['total_amount']) }}</span>
                        </div>
                    @empty
                        <div class="text-slate-400 text-center py-6 text-xs">Belum ada addons terjual.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Catat Payout & Riwayat Payout -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden" data-html2canvas-ignore="true">
                <div class="px-5 py-3.5 border-b border-slate-800">
                    <h3 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; font-weight: 800; letter-spacing: -0.03em;">Catat Payout ke EO</h3>
                </div>
                <form method="POST" action="{{ route('admin.reports.event-finance.payouts.store', $event) }}" class="p-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Nominal Dibayar ke EO (Rp)</label>
                        <input name="amount" required inputmode="decimal" class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-700 text-sm font-mono text-white placeholder-slate-400 focus:border-lime-400 focus:outline-none" placeholder="Mis: {{ max(0, (int) round($remaining_amount ?? 0)) }}">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1.5">Jumlah Peserta (opsional)</label>
                            <input name="participants_count" inputmode="numeric" class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-700 text-sm font-mono text-white placeholder-slate-400 focus:border-lime-400 focus:outline-none" placeholder="Mis: {{ (int) ($paid['verified_participants_count'] ?? 0) }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1.5">Tanggal Bayar</label>
                            <input name="paid_at" type="datetime-local" class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-700 text-sm text-white focus:border-lime-400 focus:outline-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-300 mb-1.5">Metode (opsional)</label>
                            <input name="method" class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-700 text-sm text-white placeholder-slate-400 focus:border-lime-400 focus:outline-none" placeholder="Transfer Bank / Manual">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full px-4 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition duration-150 cursor-pointer">
                                Simpan Payout
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-300 mb-1.5">Catatan (opsional)</label>
                        <textarea name="notes" rows="2" class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-700 text-sm text-white placeholder-slate-400 focus:border-lime-400 focus:outline-none"></textarea>
                    </div>
                </form>
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-800 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; font-weight: 800; letter-spacing: -0.03em;">Riwayat Payout</h3>
                    <span class="text-xs text-slate-300 font-mono tabular-nums">{{ $payouts->count() }} item</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-800 text-sm">
                        <thead class="bg-slate-950">
                            <tr class="text-xs font-semibold text-slate-300">
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Info</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3 text-right" data-html2canvas-ignore="true">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @forelse($payouts as $p)
                                <tr class="hover:bg-slate-950 transition duration-150">
                                    <td class="px-4 py-3">
                                        <div class="text-slate-200 font-mono text-xs">{{ $p->paid_at ? $p->paid_at->format('d M Y H:i') : ($p->created_at ? $p->created_at->format('d M Y H:i') : '-') }}</div>
                                        <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[11px] font-semibold {{ $p->status === 'completed' ? 'bg-lime-950 text-lime-300' : 'bg-slate-800 text-slate-400' }}">{{ strtoupper($p->status) }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-white font-semibold">{{ $p->method ?: '-' }}</div>
                                        @if($p->participants_count)
                                            <div class="text-xs text-slate-300 mt-0.5 font-mono">{{ number_format($p->participants_count) }} peserta</div>
                                        @endif
                                        @if($p->notes)
                                            <div class="text-xs text-slate-300 mt-1 bg-slate-950 border border-slate-800 px-2 py-1 rounded">{{ $p->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums font-bold text-white whitespace-nowrap">
                                        {{ $fmtRp($p->amount) }}
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap" data-html2canvas-ignore="true">
                                        @if($p->status === 'completed')
                                            <button type="button" onclick="toggleEdit({{ $p->id }})" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold text-xs border border-slate-700 transition duration-150 mr-1.5 cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('admin.reports.event-finance.payouts.destroy', $p) }}" onsubmit="return confirm('Batalkan payout ini?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-red-950 text-red-300 font-semibold text-xs border border-red-900 transition duration-150 cursor-pointer">
                                                    Cancel
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @if($p->status === 'completed')
                                    <tr id="edit-row-{{ $p->id }}" class="hidden bg-slate-950" data-html2canvas-ignore="true">
                                        <td colspan="4" class="px-4 py-4">
                                            <form method="POST" action="{{ route('admin.reports.event-finance.payouts.update', $p) }}" class="space-y-3">
                                                @csrf
                                                @method('PUT')
                                                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Tanggal</label>
                                                        <input type="datetime-local" name="paid_at" value="{{ $p->paid_at ? $p->paid_at->format('Y-m-d\TH:i') : '' }}" class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-white text-xs focus:border-lime-400 focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Metode</label>
                                                        <input type="text" name="method" value="{{ $p->method }}" class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-white text-xs focus:border-lime-400 focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Nominal (Rp)</label>
                                                        <input type="number" step="0.01" name="amount" value="{{ $p->amount }}" class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-white font-mono text-xs focus:border-lime-400 focus:outline-none">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-300 mb-1">Peserta</label>
                                                        <input type="number" name="participants_count" value="{{ $p->participants_count }}" class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-white font-mono text-xs focus:border-lime-400 focus:outline-none">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Catatan</label>
                                                    <textarea name="notes" rows="2" class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-white text-xs focus:border-lime-400 focus:outline-none">{{ $p->notes }}</textarea>
                                                </div>
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" onclick="toggleEdit({{ $p->id }})" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 cursor-pointer">Batal</button>
                                                    <button type="submit" class="px-3 py-1.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold cursor-pointer">Simpan</button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-slate-400 text-xs">Belum ada payout tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Breakdown Kupon (Lunas) -->
        <section class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-800">
                <h3 class="text-base font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; font-weight: 800; letter-spacing: -0.03em;">Breakdown Kupon (Lunas)</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-sm">
                    <thead class="bg-slate-950">
                        <tr class="text-xs font-semibold text-slate-300">
                            <th class="px-4 py-3 text-left">Kode Kupon</th>
                            <th class="px-3 py-3 text-right">Tx</th>
                            <th class="px-3 py-3 text-right">Peserta</th>
                            <th class="px-3 py-3 text-right">Diskon</th>
                            <th class="px-3 py-3 text-right">Platform Fee</th>
                            <th class="px-3 py-3 text-right">Kode Unik</th>
                            <th class="px-4 py-3 text-right">Hak EO (Net)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($coupon_rows as $r)
                            <tr class="hover:bg-slate-950 transition duration-150">
                                <td class="px-4 py-3 font-mono font-semibold text-white">{{ $r['coupon_code'] }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-200">{{ number_format($r['tx_count']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-200">{{ number_format($r['participants_count']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-200 whitespace-nowrap">{{ $fmtRp($r['discount_amount']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-300 whitespace-nowrap">{{ $fmtRp($r['admin_fee']) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-slate-300 whitespace-nowrap">{{ $fmtRp($r['unique_code'] ?? 0) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums font-bold text-white whitespace-nowrap">{{ $fmtRp($r['eo_amount']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-xs">Tidak ada transaksi lunas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(count($coupon_rows) > 0)
                        <tfoot class="bg-slate-950 border-t border-slate-700 font-bold text-white">
                            <tr>
                                <td class="px-4 py-3 text-xs uppercase text-slate-300">Total</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums">{{ number_format(array_sum(array_column($coupon_rows, 'tx_count'))) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums">{{ number_format(array_sum(array_column($coupon_rows, 'participants_count'))) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums text-amber-300 whitespace-nowrap">{{ $fmtRp(array_sum(array_column($coupon_rows, 'discount_amount'))) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp(array_sum(array_column($coupon_rows, 'admin_fee'))) }}</td>
                                <td class="px-3 py-3 text-right font-mono tabular-nums whitespace-nowrap">{{ $fmtRp(array_sum(array_column($coupon_rows, 'unique_code'))) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-lime-400 whitespace-nowrap">{{ $fmtRp(array_sum(array_column($coupon_rows, 'eo_amount'))) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>
    </div>
</div>
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
    function toggleEdit(id) {
        const row = document.getElementById('edit-row-' + id);
        if (row) {
            row.classList.toggle('hidden');
        }
    }

    function exportReportAsImage() {
        const target = document.getElementById('finance-report-capture');
        if (!target) return;

        const btn = document.querySelector('button[onclick="exportReportAsImage()"]');
        const originalHtml = btn.innerHTML;
        btn.textContent = 'Memproses Gambar...';
        btn.disabled = true;

        html2canvas(target, {
            backgroundColor: '#020617',
            scale: 2,
            useCORS: true,
            logging: false
        }).then(canvas => {
            const link = document.createElement('a');
            link.download = 'finance_report_{{ $event->slug }}_' + new Date().toISOString().slice(0, 10) + '.png';
            link.href = canvas.toDataURL('image/png');
            link.click();

            btn.innerHTML = originalHtml;
            btn.disabled = false;
        }).catch(err => {
            console.error('Html2canvas capture error:', err);
            alert('Gagal membuat gambar laporan.');
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        });
    }
</script>
@endpush
@endsection
