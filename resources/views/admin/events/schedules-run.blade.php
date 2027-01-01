@extends('layouts.pacerhub')
@php($withSidebar = true)

@section('title', 'Sync Schedules.run')

@section('content')
@php
    $items = $preview['items'] ?? [];
    $meta = $preview['meta'] ?? [];
    $total = (int) ($meta['total'] ?? count($items));
    $totalPages = max(1, (int) ($meta['total_pages'] ?? 1));
    $currentPage = (int) ($meta['page'] ?? $page ?? 1);
    $newCount = collect($items)->whereNull('existing_id')->count();
    $existingCount = collect($items)->whereNotNull('existing_id')->count();
@endphp
<div class="pt-0 pb-10 px-4 md:px-8 space-y-5 bg-slate-950 min-h-screen">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-800 pb-5">
        <div>
            <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                Sinkronisasi Jadwal Lari (Schedules.run)
            </h1>
            <p class="text-sm text-slate-300 mt-1">
                Tinjau dan impor jadwal lari dari API eksternal ke direktori Jadwal Lari RuangLari. Event milik EO (managed) tidak akan ditimpa.
            </p>
        </div>
        <a href="{{ route('admin.events.index') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-md bg-slate-900 border border-slate-800 text-sm font-semibold text-white hover:bg-slate-800 transition duration-150 shrink-0">
            Kembali ke Daftar Event
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-md bg-slate-900 border border-lime-400 px-4 py-3 text-sm text-white">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error') || empty($preview['ok']))
        <div class="rounded-md bg-slate-900 border border-rose-500 px-4 py-3 text-sm text-rose-200">
            {{ session('error') ?: ($preview['message'] ?? 'Gagal memuat data dari Schedules.run.') }}
        </div>
    @endif

    <!-- Summary Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
            <div class="text-xs text-slate-400">Total di API</div>
            <div class="text-xl font-mono font-bold text-white mt-1">{{ $total }}</div>
        </div>
        <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
            <div class="text-xs text-slate-400">Halaman Aktif</div>
            <div class="text-xl font-mono font-bold text-white mt-1">{{ $currentPage }} / {{ $totalPages }}</div>
        </div>
        <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
            <div class="text-xs text-slate-400">Event Baru (Halaman Ini)</div>
            <div class="text-xl font-mono font-bold text-lime-400 mt-1">{{ $newCount }}</div>
        </div>
        <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
            <div class="text-xs text-slate-400">Sudah Ada di DB</div>
            <div class="text-xl font-mono font-bold text-slate-200 mt-1">{{ $existingCount }}</div>
        </div>
    </div>

    <!-- Sync Controls -->
    <div class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1">
                <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.02em;">
                    Opsi Impor
                </h2>
                <p class="text-xs text-slate-400">
                    Default status adalah Draft agar admin dapat memverifikasi detail &amp; tautan sebelum tayang.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form action="{{ route('admin.events.schedules-run.sync') }}" method="POST" class="flex flex-wrap items-center gap-2.5">
                    @csrf
                    <input type="hidden" name="page" value="{{ $currentPage }}">
                    <select name="status" class="rounded-md bg-slate-950 border border-slate-800 px-3 py-2 text-sm text-white focus:outline-none focus:border-lime-400">
                        <option value="draft">Simpan sebagai Draft</option>
                        <option value="published">Langsung Published</option>
                    </select>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-300 px-2">
                        <input type="checkbox" name="fetch_detail" value="1" class="rounded border-slate-700 bg-slate-950 text-lime-400 focus:ring-lime-400">
                        <span>Ambil deskripsi detail (lebih lambat)</span>
                    </label>
                    <button type="submit" name="mode" value="page" class="px-4 py-2 rounded-md bg-lime-400 text-slate-950 text-sm font-semibold hover:bg-lime-300 transition duration-150">
                        Sync Halaman {{ $currentPage }}
                    </button>
                    <button type="submit" name="mode" value="all" class="px-4 py-2 rounded-md bg-slate-800 border border-slate-700 text-white text-sm font-semibold hover:bg-slate-700 transition duration-150" onclick="return confirm('Impor seluruh halaman ({{ $total }} event) dari Schedules.run? Event yang sudah ada akan dilewati atau dilengkapi.');">
                        Sync Semua Halaman
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Preview Table + Selective Import -->
    <form action="{{ route('admin.events.schedules-run.sync') }}" method="POST" class="space-y-3">
        @csrf
        <input type="hidden" name="mode" value="selected">
        <input type="hidden" name="page" value="{{ $currentPage }}">
        <input type="hidden" name="status" value="draft">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <label class="inline-flex items-center gap-2 text-sm text-slate-200 cursor-pointer">
                    <input type="checkbox" id="srSelectAll" class="rounded border-slate-700 bg-slate-900 text-lime-400 focus:ring-lime-400">
                    <span>Pilih semua event baru</span>
                </label>
            </div>
            <button type="submit" class="px-4 py-2 rounded-md bg-slate-800 border border-slate-700 text-sm font-semibold text-white hover:bg-slate-700 transition duration-150">
                Impor Terpilih (Draft)
            </button>
        </div>

        <div class="rounded-lg bg-slate-900 border border-slate-800 overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[760px]">
                <thead>
                    <tr class="border-b border-slate-800 bg-slate-950 text-xs font-semibold text-slate-300">
                        <th class="px-4 py-3 w-10"></th>
                        <th class="px-4 py-3">Event &amp; Tanggal (WIB)</th>
                        <th class="px-4 py-3">Lokasi &amp; Kota</th>
                        <th class="px-4 py-3">Tipe / Jarak</th>
                        <th class="px-4 py-3">Status DB</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800 text-sm">
                    @forelse($items as $item)
                        <tr class="hover:bg-slate-800/40 transition duration-150">
                            <td class="px-4 py-3.5 align-top">
                                <input
                                    type="checkbox"
                                    name="slugs[]"
                                    value="{{ $item['slug'] }}"
                                    data-is-new="{{ empty($item['existing_id']) ? '1' : '0' }}"
                                    class="sr-row-checkbox rounded border-slate-700 bg-slate-950 text-lime-400 focus:ring-lime-400"
                                    {{ $item['existing_kind'] === 'managed' ? 'disabled' : '' }}
                                >
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="font-semibold text-white">{{ $item['title'] }}</div>
                                <div class="text-xs font-mono text-slate-300 mt-0.5">{{ $item['start_at_local'] }}</div>
                                @if(!empty($item['registration_url']))
                                    <a href="{{ $item['registration_url'] }}" target="_blank" rel="noopener noreferrer" class="text-xs text-lime-400 hover:underline mt-0.5 inline-block">
                                        Tautan pendaftaran eksternal
                                    </a>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="text-slate-200">{{ $item['venue'] ?: 'TBA' }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">
                                    {{ $item['city'] ?: '-' }}{{ $item['region'] ? ', ' . $item['region'] : '' }}
                                </div>
                                @if($item['matched_city_name'])
                                    <div class="text-xs text-lime-400 mt-0.5">Cocok: {{ $item['matched_city_name'] }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 align-top">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($item['distances'] as $dist)
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-xs font-mono text-white">{{ $dist }}</span>
                                    @endforeach
                                </div>
                                <div class="text-xs text-slate-400 mt-1">
                                    {{ implode(', ', $item['types']) ?: '-' }}
                                    @if($item['is_virtual'])
                                        · Virtual
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                @if(!empty($item['existing_id']))
                                    @if($item['existing_kind'] === 'managed')
                                        <span class="px-2 py-1 rounded bg-slate-800 text-xs font-semibold text-amber-300">Managed EO (Aman)</span>
                                    @else
                                        <span class="px-2 py-1 rounded bg-slate-800 text-xs font-semibold text-slate-200">Ada (#{{ $item['existing_id'] }} · {{ $item['existing_status'] }})</span>
                                    @endif
                                @else
                                    <span class="px-2 py-1 rounded bg-lime-400 text-xs font-semibold text-slate-950">Baru</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-400">
                                Tidak ada data event untuk halaman ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

    <!-- Pagination -->
    @if($totalPages > 1)
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <div class="text-xs text-slate-400 font-mono">
                Halaman {{ $currentPage }} dari {{ $totalPages }} ({{ $total }} total event)
            </div>
            <div class="flex items-center gap-2">
                @if($currentPage > 1)
                    <a href="{{ route('admin.events.schedules-run', ['page' => $currentPage - 1]) }}" class="px-3 py-1.5 rounded-md bg-slate-900 border border-slate-800 text-xs font-semibold text-white hover:bg-slate-800 transition duration-150">
                        Sebelumnya
                    </a>
                @endif
                @if($currentPage < $totalPages)
                    <a href="{{ route('admin.events.schedules-run', ['page' => $currentPage + 1]) }}" class="px-3 py-1.5 rounded-md bg-slate-900 border border-slate-800 text-xs font-semibold text-white hover:bg-slate-800 transition duration-150">
                        Berikutnya
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectAll = document.getElementById('srSelectAll');
        if (!selectAll) return;
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.sr-row-checkbox').forEach(function (cb) {
                if (!cb.disabled && cb.dataset.isNew === '1') {
                    cb.checked = selectAll.checked;
                }
            });
        });
    });
</script>
@endsection
