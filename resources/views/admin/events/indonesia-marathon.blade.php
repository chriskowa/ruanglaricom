@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $items = $preview['items'] ?? [];
    $meta = $preview['meta'] ?? [];
    $total = (int) ($meta['total'] ?? count($items));
    $totalPages = max(1, (int) ($meta['total_pages'] ?? 1));
    $currentPage = (int) ($meta['page'] ?? $page ?? 1);
    $selectedYear = (int) ($meta['year'] ?? $year ?? 2027);
    $skippedPast = (int) ($meta['skipped_past'] ?? 0);
    $newCount = collect($items)->whereNull('existing_id')->count();
    $existingCount = collect($items)->whereNotNull('existing_id')->count();
@endphp

@section('title', 'Sync IndonesiaMarathon')

@section('content')
<div class="pt-0 pb-10 px-4 md:px-8 space-y-5 bg-slate-950 min-h-screen">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-slate-800 pb-5">
        <div>
            <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                Sinkronisasi Jadwal Lari (IndonesiaMarathon)
            </h1>
            <p class="text-sm text-slate-300 mt-1">
                Tinjau dan impor event mendatang dari API IndonesiaMarathon ke direktori Jadwal Lari RuangLari. Event milik EO (managed) tidak akan ditimpa.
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
            {{ session('error') ?: ($preview['message'] ?? 'Gagal memuat data dari IndonesiaMarathon.') }}
        </div>
    @endif

    <!-- Summary Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
            <div class="text-xs text-slate-400">Total di API ({{ $selectedYear }})</div>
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
            <div class="text-xs text-slate-400">Sudah Ada / Lewat</div>
            <div class="text-xl font-mono font-bold text-slate-200 mt-1">{{ $existingCount }} / {{ $skippedPast }}</div>
        </div>
    </div>

    <!-- Sync Controls -->
    <div class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <form method="GET" action="{{ route('admin.events.indonesia-marathon') }}" class="flex items-center gap-2">
                    <label for="im-year" class="text-xs text-slate-400 font-semibold">Tahun:</label>
                    <select id="im-year" name="year" onchange="this.form.submit()" class="rounded-md bg-slate-950 border border-slate-800 px-3 py-2 text-sm text-white">
                        @foreach([2026, 2027, 2028] as $y)
                            <option value="{{ $y }}" @selected($selectedYear === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </form>
                <span class="text-xs text-slate-400">Default impor sebagai Draft. Hanya event tanggal hari ini ke depan yang diambil.</span>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form action="{{ route('admin.events.indonesia-marathon.sync') }}" method="POST" class="flex flex-wrap items-center gap-2.5">
                    @csrf
                    <input type="hidden" name="page" value="{{ $currentPage }}">
                    <input type="hidden" name="year" value="{{ $selectedYear }}">
                    <select name="status" class="rounded-md bg-slate-950 border border-slate-800 px-3 py-2 text-sm text-white focus:outline-none focus:border-lime-400">
                        <option value="draft">Simpan sebagai Draft</option>
                        <option value="published">Langsung Publish</option>
                    </select>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-200 px-2">
                        <input type="checkbox" name="fetch_detail" value="1" checked class="rounded">
                        <span>Ambil link daftar &amp; deskripsi lengkap</span>
                    </label>
                    <button type="submit" name="mode" value="page" class="px-4 py-2 rounded-md bg-lime-400 text-slate-950 font-bold text-sm hover:opacity-90 transition cursor-pointer">
                        Sync Halaman Ini
                    </button>
                    <button type="submit"
                            name="mode"
                            value="all"
                            onclick="return confirm('Sinkronisasi semua halaman tahun {{ $selectedYear }} (maks 10 halaman)? Proses mungkin memakan waktu beberapa puluh detik.');"
                            class="px-4 py-2 rounded-md bg-slate-800 border border-slate-700 text-white font-semibold text-sm hover:bg-slate-700 transition cursor-pointer">
                        Sync Semua Halaman
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Selected Import Form + Preview Table -->
    <form action="{{ route('admin.events.indonesia-marathon.sync') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="mode" value="selected">
        <input type="hidden" name="page" value="{{ $currentPage }}">
        <input type="hidden" name="year" value="{{ $selectedYear }}">
        <input type="hidden" name="fetch_detail" value="1">

        <div class="rounded-lg bg-slate-900 border border-slate-800 overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3">
                <label class="inline-flex items-center gap-2 text-xs text-slate-200 cursor-pointer">
                    <input type="checkbox" id="im-select-all" class="rounded">
                    <span>Pilih semua event baru di halaman ini</span>
                </label>

                <div class="flex items-center gap-2">
                    <select name="status" class="rounded-md bg-slate-950 border border-slate-800 px-2.5 py-1.5 text-xs text-white">
                        <option value="draft">Draft</option>
                        <option value="published">Publish</option>
                    </select>
                    <button type="submit" class="px-3.5 py-1.5 rounded-md bg-lime-400 text-slate-950 font-bold text-xs hover:opacity-90 transition cursor-pointer">
                        Impor Terpilih
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-800 text-slate-200 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3 w-10"></th>
                            <th class="px-4 py-3">Event</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Lokasi</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Status DB</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @forelse($items as $item)
                            <tr class="hover:bg-slate-800/40">
                                <td class="px-4 py-3">
                                    <input type="checkbox"
                                           name="slugs[]"
                                           value="{{ $item['slug'] }}"
                                           class="im-row-check rounded"
                                           @disabled(($item['existing_kind'] ?? null) === 'managed')>
                                </td>
                                <td class="px-4 py-3 min-w-[240px]">
                                    <div class="flex items-center gap-3">
                                        @if(!empty($item['image']))
                                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy" class="w-10 h-10 rounded object-cover border border-slate-800 shrink-0 bg-slate-950">
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-semibold text-white">{{ $item['title'] }}</div>
                                            <div class="text-xs text-slate-400 font-mono truncate">{{ $item['event_type'] ?: 'road-run' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap font-mono text-xs text-slate-200">
                                    {{ $item['event_date_label'] }}
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-300">
                                    <div class="text-white">{{ $item['location_name'] ?: '-' }}</div>
                                    <div class="text-slate-400">{{ $item['city'] }}{{ $item['province'] ? ', ' . $item['province'] : '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-200">
                                    @if(!empty($item['distances']))
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($item['distances'] as $d)
                                                <span class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-200 font-mono">{{ $d }}</span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">
                                    @if(($item['existing_kind'] ?? null) === 'managed')
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-amber-300 font-semibold">Dikelola EO</span>
                                    @elseif(!empty($item['existing_id']))
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 font-semibold">Sudah ada ({{ $item['existing_status'] }})</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-lime-400 text-slate-950 font-bold">Baru</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">
                                    Tidak ada event mendatang pada halaman ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    <!-- Pagination -->
    @if($totalPages > 1)
        <div class="flex items-center justify-between gap-3 pt-2">
            <div class="text-xs text-slate-400 font-mono">Halaman {{ $currentPage }} dari {{ $totalPages }}</div>
            <div class="flex items-center gap-2">
                @if($currentPage > 1)
                    <a href="{{ route('admin.events.indonesia-marathon', ['page' => $currentPage - 1, 'year' => $selectedYear]) }}" class="px-3.5 py-2 rounded-md bg-slate-900 border border-slate-800 text-xs font-semibold text-white hover:bg-slate-800">
                        Sebelumnya
                    </a>
                @endif
                @if($currentPage < $totalPages)
                    <a href="{{ route('admin.events.indonesia-marathon', ['page' => $currentPage + 1, 'year' => $selectedYear]) }}" class="px-3.5 py-2 rounded-md bg-slate-900 border border-slate-800 text-xs font-semibold text-white hover:bg-slate-800">
                        Berikutnya
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('im-select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.im-row-check:not(:disabled)').forEach(function (cb) {
                cb.checked = selectAll.checked;
            });
        });
    }
});
</script>
@endsection
