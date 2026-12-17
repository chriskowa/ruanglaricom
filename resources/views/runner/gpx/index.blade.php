@extends('layouts.pacerhub')

@section('title', $tab === 'saved' ? 'Saved Routes - Rute Tersimpan' : 'My GPX - Kelola Rute Saya')

@section('content')
    @php
        $withSidebar = true;
    @endphp

    <div class="min-h-screen pt-0 pb-10 px-4 md:px-8">
        <div class="max-w-6xl mx-auto space-y-6">
            {{-- Header --}}
            <div class="flex items-start justify-between gap-4 flex-wrap pt-4">
                <div>
                    <h1 class="text-2xl font-bold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                        {{ $tab === 'saved' ? 'Saved Routes' : 'My GPX' }}
                    </h1>
                    <p class="text-sm text-rl-secondary mt-1">
                        {{ $tab === 'saved'
                            ? 'Daftar rute GPX favorit dari Database GPX RuangLari yang Anda simpan untuk latihan atau race berikutnya.'
                            : 'Kelola file GPX rute lari yang Anda unggah dan pantau status publikasinya.' }}
                    </p>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <a href="{{ route('gpx.index') }}" class="px-4 py-2.5 rounded-md bg-rl-surface border border-rl-border text-rl-text font-semibold hover:border-rl-accent text-xs transition">
                        Katalog Database GPX
                    </a>
                    <button type="button" onclick="if(window.open_gpx_modal){window.open_gpx_modal();}else{location.href='{{ route('gpx.index') }}';}" class="px-4 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer">
                        + Unggah GPX (+10 PTS)
                    </button>
                </div>
            </div>

            @if(session('success'))
                <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-xs font-semibold text-rl-text flex items-center gap-2">
                    <i class="fas fa-check-circle" style="color: var(--rl-accent);"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            {{-- Tab Switcher --}}
            <div class="flex items-center justify-between gap-4 flex-wrap border-b border-rl-border pb-3">
                <div class="flex items-center gap-2">
                    <a href="{{ route('runner.gpx.index', ['tab' => 'uploaded']) }}"
                       class="px-4 py-2 rounded-md text-xs font-bold transition {{ $tab !== 'saved' ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface border border-rl-border text-rl-secondary hover:text-rl-text' }}">
                        Rute Saya ({{ number_format($uploadedCount ?? 0) }})
                    </a>
                    <a href="{{ route('runner.gpx.index', ['tab' => 'saved']) }}"
                       class="px-4 py-2 rounded-md text-xs font-bold transition {{ $tab === 'saved' ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface border border-rl-border text-rl-secondary hover:text-rl-text' }}">
                        Saved Routes ({{ number_format($savedCount ?? 0) }})
                    </a>
                </div>
            </div>

            {{-- Search Bar --}}
            <form method="GET" action="{{ route('runner.gpx.index') }}" class="rounded-lg bg-rl-surface border border-rl-border p-4 flex flex-wrap items-center justify-between gap-3">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari judul rute / kota..." class="w-64 bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-xs text-rl-text placeholder-rl-muted focus:outline-none focus:border-rl-accent">
                    <button type="submit" class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text font-semibold text-xs hover:border-rl-accent transition cursor-pointer">
                        Cari
                    </button>
                    @if(! empty($search))
                        <a href="{{ route('runner.gpx.index', ['tab' => $tab]) }}" class="text-xs text-rl-muted hover:text-rl-text underline">Reset</a>
                    @endif
                </div>
                <div class="text-xs text-rl-secondary">
                    Menampilkan <span class="font-mono font-bold text-rl-text">{{ $items->total() }}</span> rute
                </div>
            </form>

            {{-- Table / List --}}
            @if($items->count() > 0)
                <div class="rounded-lg bg-rl-surface border border-rl-border overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-rl-surface-2 border-b border-rl-border text-rl-muted font-semibold">
                                    <th class="py-3.5 px-4">Nama Rute</th>
                                    <th class="py-3.5 px-4">Lokasi &amp; Tipe</th>
                                    <th class="py-3.5 px-4">Jarak</th>
                                    <th class="py-3.5 px-4">Elevasi</th>
                                    <th class="py-3.5 px-4">{{ $tab === 'saved' ? 'Kontributor & Favorit' : 'Status' }}</th>
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-rl-border">
                                @foreach($items as $item)
                                    <tr class="hover:bg-rl-surface-2/60 transition">
                                        <td class="py-3.5 px-4 align-top">
                                            <div class="font-semibold text-rl-text text-sm">
                                                <a href="{{ route('gpx.show', $item->slug ?: $item->id) }}" target="_blank" class="hover:underline">
                                                    {{ $item->title }}
                                                </a>
                                            </div>
                                            <div class="text-[11px] text-rl-muted font-mono mt-0.5">
                                                {{ $item->created_at ? $item->created_at->format('d M Y') : '-' }}
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 align-top">
                                            <div class="text-xs text-rl-text font-medium">{{ $item->city ?: 'Indonesia' }}</div>
                                            <span class="inline-block mt-1 px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono text-rl-secondary uppercase">
                                                {{ $item->route_type_label }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 align-top">
                                            <span class="font-mono font-bold text-rl-text">{{ $item->distance_km ? number_format((float) $item->distance_km, 2) . ' km' : '-' }}</span>
                                        </td>
                                        <td class="py-3.5 px-4 align-top font-mono">
                                            <span class="text-rl-text">+{{ round($item->elevation_gain_m ?? 0) }}m</span>
                                            <span class="text-rl-muted">/</span>
                                            <span class="text-rl-secondary">-{{ round($item->elevation_loss_m ?? 0) }}m</span>
                                        </td>
                                        <td class="py-3.5 px-4 align-top">
                                            @if($tab === 'saved')
                                                <div class="text-xs text-rl-text font-medium">{{ $item->user?->name ?? 'RuangLari' }}</div>
                                                <div class="text-[11px] text-rl-muted font-mono mt-0.5">
                                                    <i class="fa-solid fa-heart text-rose-400 mr-1"></i>{{ (int) ($item->likes_count ?? 0) }} favorit
                                                </div>
                                            @else
                                                @if($item->is_published)
                                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-bold bg-rl-accent text-rl-accent-fg">
                                                        Published
                                                    </span>
                                                @else
                                                    <span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-950 border border-amber-800 text-amber-200">
                                                        Moderasi
                                                    </span>
                                                @endif
                                                <div class="text-[11px] text-rl-muted font-mono mt-1">
                                                    {{ (int) ($item->likes_count ?? 0) }} favorit &middot; {{ (int) ($item->saves_count ?? 0) }} disimpan
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 align-top text-right">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <a href="{{ route('gpx.show', $item->slug ?: $item->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text hover:border-rl-accent transition text-xs font-semibold">
                                                    Detail
                                                </a>
                                                <a href="{{ route('gpx.download', $item) }}" class="px-2.5 py-1.5 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                                    Unduh
                                                </a>
                                                @if($tab === 'saved')
                                                    <form method="POST" action="{{ route('gpx.save', $item->id) }}" onsubmit="return confirm('Hapus rute ini dari daftar Saved Routes Anda?')">
                                                        @csrf
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-100 hover:bg-rose-900 transition text-xs font-semibold cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @else
                                                    <a href="{{ route('runner.gpx.edit', $item) }}" class="px-2.5 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text hover:border-rl-accent transition text-xs" title="Edit Detail Rute">
                                                        Edit
                                                    </a>
                                                    <form method="POST" action="{{ route('runner.gpx.destroy', $item) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus rute GPX ini?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-100 hover:bg-rose-900 transition text-xs cursor-pointer" title="Hapus Rute">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4">
                    {{ $items->links() }}
                </div>
            @else
                <div class="rounded-lg bg-rl-surface border border-rl-border p-10 text-center space-y-3">
                    <h3 class="text-base font-bold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                        {{ $tab === 'saved' ? 'Belum Ada Rute Tersimpan' : 'Belum Ada Rute GPX' }}
                    </h3>
                    <p class="text-rl-secondary text-xs max-w-md mx-auto">
                        {{ $tab === 'saved'
                            ? 'Jelajahi Database Rute GPX dan klik tombol Simpan pada rute pilihan Anda agar mudah diakses kembali di sini.'
                            : 'Anda belum pernah mengunggah rute GPX. Unggah file GPX rute lari favorit Anda dan dapatkan +10 Poin Runner setelah disetujui.' }}
                    </p>
                    <div class="pt-1">
                        @if($tab === 'saved')
                            <a href="{{ route('gpx.index') }}" class="inline-block px-4 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs">
                                Jelajahi Database GPX
                            </a>
                        @else
                            <button type="button" onclick="if(window.open_gpx_modal){window.open_gpx_modal();}else{location.href='{{ route('gpx.index') }}';}" class="px-4 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs cursor-pointer">
                                + Unggah Rute GPX Sekarang
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
