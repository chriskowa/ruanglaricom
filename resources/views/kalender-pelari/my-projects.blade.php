@extends('layouts.pacerhub', [
    'hideFooter' => false,
    'hideChat' => true,
    'hideNav' => false,
    'supportsLightTheme' => true,
])

@section('title', 'Proyek Kalender Saya - Ruang Lari')
@section('meta_title', 'Proyek Kalender Saya - Ruang Lari')
@section('meta_description', 'Kelola proyek desain kalender lari pribadi Anda, buka editor studio, lihat pratinjau cetak, atau hapus proyek yang tidak diperlukan.')

@push('structured_data')
<meta name="robots" content="noindex,nofollow">
@endpush

@section('content')
@php
    $templatePhotos = [
        'bold' => 'images/kalender-pelari/bg/788438538_18142926247584739_300127733191259686_n.jpg',
        'strava' => 'images/kalender-pelari/bg/815920233_18619567672013478_7707120302547332417_n.jpg',
        'classic' => 'images/kalender-pelari/bg/819207920_18620464486013478_340093240344695805_n.jpg',
        'night' => 'images/kalender-pelari/bg/825352127_18622491895013478_5874230830227099846_n.jpg',
        'badge' => 'images/kalender-pelari/bg/830540436_18146023228584739_537799408712608694_n.jpg',
        'topography' => 'images/kalender-pelari/bg/840363425_18625537549013478_2717575911219471235_n.jpg',
    ];

    $formatLabels = [
        'A4_LANDSCAPE' => 'Meja A4 Landscape',
        'A3_LANDSCAPE' => 'Dinding A3 Landscape',
        'A3_PORTRAIT' => 'Dinding A3 Portrait',
        'DESK_CALENDAR' => 'Kalender Meja',
    ];

    $statusLabels = [
        'ACTIVE' => ['label' => 'Aktif', 'class' => 'bg-slate-900 text-lime-300 border-slate-700'],
        'DRAFT_SAVED' => ['label' => 'Tersimpan', 'class' => 'bg-slate-900 text-slate-200 border-slate-700'],
        'DRAFT_TRIAL' => ['label' => 'Draft Uji Coba', 'class' => 'bg-slate-900 text-slate-300 border-slate-700'],
        'PENDING_CHECKOUT' => ['label' => 'Menunggu Bayar', 'class' => 'bg-amber-950 text-amber-200 border-amber-800'],
        'PRODUCTION_ACTIVE' => ['label' => 'Siap Cetak', 'class' => 'bg-lime-400 text-slate-950 border-lime-400'],
        'ARCHIVED' => ['label' => 'Diarsipkan', 'class' => 'bg-slate-900 text-slate-400 border-slate-800'],
        'EXPIRED_TRIAL' => ['label' => 'Kedaluwarsa', 'class' => 'bg-rose-950 text-rose-200 border-rose-800'],
    ];

    $capacityPct = $free_limit > 0 ? min(100, (int) round(($total_owned / $free_limit) * 100)) : 100;
@endphp

<div class="rl27-page min-h-screen pt-0">
    {{-- =========================================================
        1. EDITORIAL DEEP-INK STUDIO MASTHEAD
    ========================================================== --}}
    <section class="rl27-tool-masthead rl-keep-dark" style="padding: 44px 0 40px;">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('kalender-pelari.landing') }}">Kalender Pelari</a>
                <span>/</span>
                <strong>Proyek Saya</strong>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
                <div class="lg:col-span-7">
                    <h1>Proyek Kalender <span class="accent">Saya.</span></h1>
                    <p class="mt-3 max-w-2xl text-sm sm:text-base leading-relaxed text-slate-300">
                        Kelola seluruh desain kalender yang sudah Anda simpan, lanjutkan penyuntingan di Studio Editor, atau buka pratinjau PDF siap cetak 300 DPI.
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-2.5">
                        <a href="{{ route('kalender-pelari.studio') }}" class="rl27-btn rl27-btn-hero !min-h-[42px]">
                            + Buat Kalender <span class="rl27-arrow">&rarr;</span>
                        </a>
                        <a href="{{ route('kalender-pelari.wizard') }}" class="rl27-btn rl27-btn-hero-outline !min-h-[42px]">
                            Wizard Cepat
                        </a>
                        @if(auth()->check() && auth()->user()->isAdmin())
                            <a href="{{ route('admin.kalender-pelari.projects.index') }}" class="rl27-btn rl27-btn-hero-outline !min-h-[42px]">
                                Antrean Admin
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Capacity Telemetry Card --}}
                <div class="lg:col-span-5">
                    <div class="rounded-lg bg-slate-900 border border-slate-700 p-5 text-slate-100 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rl27-mono text-[10px] text-slate-400">KAPASITAS PROYEK</span>
                            <span class="rl27-mono text-xs font-bold {{ $can_create_new === false ? 'text-amber-300' : 'text-lime-300' }}">
                                {{ $total_owned }} / {{ $free_limit }} SLOT
                            </span>
                        </div>
                        <div class="text-sm font-bold text-white" style="font-family: var(--rl27-display);">
                            {{ $can_create_new === false ? 'Batas Penyimpanan Gratis Penuh' : 'Penyimpanan Cloud Aktif' }}
                        </div>
                        <div class="w-full h-2 bg-slate-950 border border-slate-800 rounded-sm overflow-hidden">
                            <div class="h-full rounded-sm {{ $can_create_new === false ? 'bg-amber-400' : 'bg-lime-400' }}" style="width: {{ $capacityPct }}%;"></div>
                        </div>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            @if($can_create_new === false)
                                Hapus proyek lama yang sudah tidak dipakai agar bisa membuat desain kalender baru.
                            @else
                                Setiap akun dapat menyimpan hingga {{ $free_limit }} proyek kalender secara gratis dengan autosave di editor.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        2. SAVED PROJECTS CATALOG (ADAPTIVE DARK / LIGHT)
    ========================================================== --}}
    <section class="rl27-section" style="padding-top: 48px; padding-bottom: 72px;">
        <div class="rl27-container space-y-6">
            @if(session('success'))
                <div class="rl27-surface-card border-rl-accent px-5 py-3.5 flex items-center gap-3 text-sm font-semibold text-rl-text">
                    <span class="w-2 h-2 rounded-sm shrink-0" style="background: var(--rl27-accent);"></span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($projects->isEmpty())
                <section class="rl27-surface-card p-10 sm:p-14 text-center max-w-2xl mx-auto">
                    <div class="rl27-mono text-[10px] text-rl-muted">BELUM ADA PROYEK</div>
                    <h2 class="text-2xl sm:text-3xl font-bold text-rl-text mt-2" style="font-family: var(--rl27-display);">
                        Mulai Desain Kalender Pertama Anda
                    </h2>
                    <p class="text-sm text-rl-secondary max-w-md mx-auto mt-2.5 mb-7 leading-relaxed">
                        Susun foto lomba terbaik di Studio Editor atau gunakan Wizard bertahap untuk menghasilkan 13 halaman siap cetak lebih cepat.
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('kalender-pelari.studio') }}" class="rl27-btn rl27-btn-primary">
                            Buka Studio Editor <span class="rl27-arrow">&rarr;</span>
                        </a>
                        <a href="{{ route('kalender-pelari.wizard') }}" class="rl27-btn rl27-btn-outline">
                            Wizard Cepat
                        </a>
                    </div>
                </section>
            @else
                <div class="flex items-center justify-between border-b border-rl-border pb-3.5">
                    <span class="rl27-mono text-xs text-rl-secondary">
                        Menampilkan <strong class="text-rl-text">{{ $projects->count() }}</strong> proyek tersimpan
                    </span>
                    <a href="{{ route('kalender-pelari.landing') }}" class="text-xs font-bold hover:underline" style="color: var(--rl27-accent-text);">
                        Lihat Koleksi Template &rarr;
                    </a>
                </div>

                <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($projects as $p)
                        @php
                            $coverUrl = $p->coverAsset?->storagePublicUrl();
                            $fallbackImg = $templatePhotos[$p->template_id ?? 'bold'] ?? $templatePhotos['bold'];
                            $thumbSrc = $coverUrl ?: asset($fallbackImg);
                            $formatText = $formatLabels[$p->format_type] ?? str_replace('_', ' ', (string) $p->format_type);
                            $statusInfo = $statusLabels[$p->status] ?? ['label' => $p->status, 'class' => 'bg-slate-900 text-slate-300 border-slate-700'];
                        @endphp

                        <article class="rl27-surface-card rl27-surface-card--hover flex flex-col justify-between overflow-hidden">
                            <div>
                                <a href="{{ $p->routeEditor() }}" class="block bg-rl-surface-2 border-b border-rl-border p-3.5 focus:outline-none">
                                    <div class="rounded overflow-hidden border border-rl-border bg-slate-950">
                                        <div class="px-2.5 py-2 bg-slate-900 border-b border-slate-800 flex items-center justify-between gap-2">
                                            <span class="rl27-mono text-[10px] font-bold px-2 py-0.5 rounded border {{ $statusInfo['class'] }}">
                                                {{ $statusInfo['label'] }}
                                            </span>
                                            <span class="rl27-mono text-[11px] font-bold text-slate-200">
                                                {{ $p->year }}
                                            </span>
                                        </div>
                                        <div class="aspect-[16/10] bg-slate-800 overflow-hidden">
                                            <img src="{{ $thumbSrc }}"
                                                 alt="Pratinjau {{ $p->name }}"
                                                 loading="lazy"
                                                 class="w-full h-full object-cover object-center">
                                        </div>
                                        <div class="px-2.5 py-1.5 bg-slate-950 flex items-center justify-between rl27-mono text-[10px] text-slate-400">
                                            <span>{{ strtoupper($p->template_id ?: 'BOLD') }}</span>
                                            <span>{{ $p->pages_count ?? 13 }} HALAMAN</span>
                                        </div>
                                    </div>
                                </a>

                                <div class="p-5 pb-3">
                                    <a href="{{ $p->routeEditor() }}" class="block group">
                                        <h2 class="text-lg font-bold text-rl-text group-hover:underline truncate" style="font-family: var(--rl27-display);">
                                            {{ $p->name }}
                                        </h2>
                                    </a>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-rl-secondary">
                                        <span>{{ $formatText }}</span>
                                        <span class="text-rl-muted" aria-hidden="true">/</span>
                                        <span class="rl27-mono text-[11px] text-rl-muted">v{{ $p->version_counter ?? 1 }}</span>
                                        @if($p->updated_at)
                                            <span class="text-rl-muted" aria-hidden="true">/</span>
                                            <span class="text-rl-muted">{{ $p->updated_at->diffForHumans() }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="px-5 pb-5 pt-2 grid grid-cols-[1fr_auto_auto] gap-2">
                                <a href="{{ $p->routeEditor() }}" class="rl27-btn rl27-btn-primary !min-h-[38px] !px-3 !text-xs">
                                    Buka Editor
                                </a>
                                <a href="{{ route('kalender-pelari.print.preview', $p) }}"
                                   class="rl27-btn rl27-btn-outline !min-h-[38px] !px-3 !text-xs"
                                   title="Pratinjau Cetak PDF">
                                    Pratinjau
                                </a>
                                <form method="POST"
                                      action="{{ route('kalender-pelari.destroy', $p) }}"
                                      onsubmit="return confirm('Hapus proyek {{ \Illuminate\Support\Str::limit($p->name, 40) }}? Data halaman dan elemen ikut terhapus permanen.');"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rl27-btn rl27-btn-outline !min-h-[38px] !px-3 !text-xs hover:!border-rose-500 hover:!text-rose-500"
                                            title="Hapus Proyek">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </section>

                @if($projects->hasPages())
                    <nav aria-label="Navigasi halaman proyek" class="mt-8 flex justify-center">
                        {{ $projects->links() }}
                    </nav>
                @endif
            @endif
        </div>
    </section>
</div>
@endsection
