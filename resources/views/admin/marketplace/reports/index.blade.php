@extends('layouts.pacerhub')

@section('title', 'Laporan Produk & Seller Marketplace - Admin')

@section('content')
<div class="min-h-screen pt-0 pb-16 px-4 md:px-8 font-sans bg-slate-950 text-slate-200">
    <div class="max-w-7xl mx-auto space-y-6 pt-6">

        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Laporan Produk &amp; Seller Marketplace
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Tinjau laporan penipuan, foto curian, atau nomor bermasalah dari pembeli. Status penipuan terkonfirmasi otomatis menonaktifkan iklan dan memblokir nomor WA tersebut dari listing baru.
                </p>
            </div>
            <a href="{{ route('admin.marketplace.products.index') }}"
               class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-slate-900 border border-slate-800 text-sm font-semibold text-white hover:bg-slate-800 transition">
                Kembali ke Moderasi Produk
            </a>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-md bg-slate-900 border border-lime-400 text-lime-400 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if(!$tableReady)
            <div class="p-5 rounded-lg bg-slate-900 border border-amber-500 text-amber-300 text-sm">
                Tabel <code>marketplace_reports</code> belum tersedia. Jalankan migrasi terlebih dahulu:
                <code class="ml-1 text-white">php artisan migrate</code>
            </div>
        @else
            {{-- Filter Tabs --}}
            <div class="flex flex-wrap gap-2">
                @php
                    $tabs = [
                        'all' => 'Semua',
                        'pending' => 'Menunggu',
                        'reviewed' => 'Sedang Dicek',
                        'confirmed_fraud' => 'Penipuan Terkonfirmasi',
                        'dismissed' => 'Tidak Terbukti',
                    ];
                @endphp
                @foreach($tabs as $key => $label)
                    <a href="{{ route('admin.marketplace.reports.index', ['status' => $key]) }}"
                       class="px-3.5 py-2 rounded-md text-xs font-semibold border transition {{ $status === $key ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-200 border-slate-800 hover:bg-slate-800' }}">
                        {{ $label }}
                        <span class="ml-1 font-mono">({{ $counts[$key] ?? 0 }})</span>
                    </a>
                @endforeach
            </div>

            <div class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
                @if($reports->count() === 0)
                    <div class="p-10 text-center text-sm text-slate-300">
                        Belum ada laporan untuk filter ini.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-800 text-slate-200 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Produk &amp; Seller</th>
                                    <th class="px-4 py-3 font-semibold">Alasan &amp; Kronologi</th>
                                    <th class="px-4 py-3 font-semibold">Pelapor</th>
                                    <th class="px-4 py-3 font-semibold">Status &amp; Tindak Lanjut</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800">
                                @foreach($reports as $report)
                                    <tr class="align-top">
                                        <td class="px-4 py-4 min-w-[220px]">
                                            @if($report->product)
                                                <a href="{{ route('marketplace.show', $report->product->slug) }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="font-semibold text-white hover:underline block">
                                                    {{ $report->product->title }}
                                                </a>
                                                <div class="text-xs text-slate-400 mt-0.5 font-mono">
                                                    Rp {{ number_format($report->product->price, 0, ',', '.') }}
                                                    · {{ $report->product->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </div>
                                            @else
                                                <span class="text-slate-400">Produk dihapus</span>
                                            @endif

                                            <div class="mt-2 text-xs text-slate-300">
                                                Seller: <strong class="text-white">{{ optional($report->seller)->name ?: 'Unknown' }}</strong>
                                                @if($report->reported_phone)
                                                    <div class="font-mono text-slate-300 mt-0.5">WA: {{ $report->reported_phone }}</div>
                                                @endif
                                            </div>
                                        </td>

                                        <td class="px-4 py-4 min-w-[240px]">
                                            <span class="inline-block px-2 py-0.5 rounded bg-slate-800 text-xs font-semibold text-white">
                                                {{ $report->reason_label }}
                                            </span>
                                            <p class="text-xs text-slate-200 mt-2 leading-relaxed whitespace-pre-line">{{ $report->details }}</p>
                                            <div class="text-xs text-slate-400 mt-2 font-mono">
                                                {{ $report->created_at?->format('d M Y, H:i') }}
                                            </div>
                                        </td>

                                        <td class="px-4 py-4 min-w-[160px] text-xs text-slate-300">
                                            <div class="text-white font-medium">{{ optional($report->reporter)->name ?: 'Pengunjung Tamu' }}</div>
                                            @if($report->reporter_contact)
                                                <div class="mt-1 font-mono break-all">{{ $report->reporter_contact }}</div>
                                            @endif
                                            @if($report->ip_address)
                                                <div class="mt-1 font-mono text-slate-400">IP: {{ $report->ip_address }}</div>
                                            @endif
                                        </td>

                                        <td class="px-4 py-4 min-w-[260px]">
                                            @php
                                                $statusClass = match ($report->status) {
                                                    'confirmed_fraud' => 'bg-rose-600 text-white',
                                                    'reviewed' => 'bg-amber-500 text-slate-950',
                                                    'dismissed' => 'bg-slate-700 text-slate-200',
                                                    default => 'bg-slate-800 text-lime-400',
                                                };
                                            @endphp
                                            <span class="inline-block px-2 py-0.5 rounded text-xs font-bold {{ $statusClass }}">
                                                {{ $report->status_label }}
                                            </span>

                                            <form method="POST" action="{{ route('admin.marketplace.reports.status', $report->id) }}" class="mt-3 space-y-2">
                                                @csrf
                                                <select name="status" class="w-full rounded-md bg-slate-950 border border-slate-800 text-xs text-white px-2.5 py-2">
                                                    @foreach(\App\Models\Marketplace\MarketplaceReport::STATUSES as $val => $lbl)
                                                        <option value="{{ $val }}" @selected($report->status === $val)>{{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                                <textarea name="admin_note"
                                                          rows="2"
                                                          placeholder="Catatan verifikasi admin (opsional)"
                                                          class="w-full rounded-md bg-slate-950 border border-slate-800 text-xs text-white px-2.5 py-2">{{ $report->admin_note }}</textarea>
                                                <label class="flex items-center gap-2 text-xs text-slate-300">
                                                    <input type="checkbox" name="deactivate_product" value="1" class="rounded">
                                                    <span>Nonaktifkan produk ini</span>
                                                </label>
                                                <button type="submit" class="w-full px-3 py-2 rounded-md bg-lime-400 text-slate-950 text-xs font-bold hover:opacity-90 transition cursor-pointer">
                                                    Simpan Keputusan
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($reports->hasPages())
                        <div class="p-4 border-t border-slate-800">
                            {{ $reports->links() }}
                        </div>
                    @endif
                @endif
            </div>
        @endif

    </div>
</div>
@endsection
