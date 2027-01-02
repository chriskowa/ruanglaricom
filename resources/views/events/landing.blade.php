@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@php
    $pageSuffix = request()->has('page') && request('page') > 1 ? ' - Halaman ' . request('page') : '';
    $currentYear = (int) date('Y');
    $title = 'Jadwal Lari Indonesia ' . $currentYear . ': 5K, 10K, Half Marathon & Marathon | RuangLari' . $pageSuffix;
    $metaDescription = 'Temukan jadwal lari Indonesia terbaru: fun run, 5K, 10K, half marathon, marathon, trail run, dan virtual run. Cek tanggal, kota, kategori jarak, serta link pendaftaran resmi di RuangLari.';
    $canonicalUrl = request()->url() . (request()->has('page') && request('page') > 1 ? '?page=' . request('page') : '');

    $nextFeatured = ($featuredEvents ?? collect())->first() ?: $events->first();
    $heroImage = ($nextFeatured && method_exists($nextFeatured, 'getHeroImageUrl') && $nextFeatured->getHeroImageUrl())
        ? $nextFeatured->getHeroImageUrl()
        : asset('images/hero/jadwal-lari.webp');

    $monthsList = [];
    $startMonthCursor = now()->startOfMonth();
    for ($mIdx = 0; $mIdx < 12; $mIdx++) {
        $mDt = $startMonthCursor->copy()->addMonths($mIdx);
        $monthsList[] = [
            'val' => $mDt->format('Y-m'),
            'short' => strtoupper($mDt->translatedFormat('M')) . ' ' . $mDt->format('y'),
            'label' => $mDt->translatedFormat('F Y'),
        ];
    }

    $selectedMonth = (string) request('month', '');
    $selectedCity = (string) request('city_id', '');
    $selectedRaceType = (string) request('race_type_id', '');
    $selectedDistance = (string) request('race_distance_id', '');
    $selectedTime = (string) request('time', 'upcoming');
@endphp

@section('title', $title)
@section('meta_title', $title)
@section('meta_description', $metaDescription)
@section('meta_keywords', 'jadwal lari indonesia, kalender event lari, submit event lari gratis, event lari 5k 10k, half marathon, marathon indonesia, trail run, ruanglari')
@section('canonical_url', $canonicalUrl)
@section('og_image', 'https://ruanglari.com/storage/blog/media/012cce42-9e25-41b8-9e03-dc3a177fd595.webp')

@section('content')
<div class="rl27-page pt-0 min-h-screen">
    <div class="rl27-scroll-progress" id="rl27RaceProgress" aria-hidden="true"></div>

    {{-- =========================================================
        1. EDITORIAL RACE HERO + NEXT FEATURED RACE CARD
    ========================================================== --}}
    <section class="rl27-race-hero" aria-label="Kalender Event Lari Indonesia">
        <div class="rl27-hero-photo" aria-hidden="true">
            <img src="{{ $heroImage }}" alt="Kalender Lari Indonesia RuangLari" fetchpriority="high" width="1600" height="900" onerror="this.onerror=null; this.style.display='none';">
        </div>

        <div class="rl27-container rl27-race-hero-grid">
            <div>
                <div class="rl27-eyebrow rl27-eyebrow--light">
                    <span>RuangLari Race Calendar {{ $currentYear }}</span>
                </div>
                <h1>Find your next<br><em>start line.</em></h1>
                <p class="rl27-hero-desc">
                    Direktori jadwal lari Indonesia terlengkap — filter berdasarkan kota, bulan, jenis lintasan, hingga kategori 5K, 10K, Half Marathon, Full Marathon, dan Trail.
                </p>
                <div class="rl27-hero-actions">
                    <a href="#race-directory" class="rl27-btn rl27-btn-hero">
                        Jelajahi Jadwal <span class="rl27-arrow">&darr;</span>
                    </a>
                    <button type="button" id="open-submit-event-modal" class="rl27-btn rl27-btn-hero-outline">
                        + Submit Event Gratis
                    </button>
                </div>
            </div>

            @if($nextFeatured)
                @php
                    $nfDate = $nextFeatured->event_date ?? $nextFeatured->start_at;
                    $nfDist = $nextFeatured->raceDistances->pluck('name')->take(3);
                @endphp
                <aside class="rl27-race-feature-card" aria-label="Event Pilihan Berikutnya">
                    <div class="flex items-center justify-between text-[10px] rl27-mono">
                        <span class="text-slate-400">NEXT UPCOMING</span>
                        <span style="color: var(--rl27-hero-accent);">{{ $nextFeatured->raceType?->name ?? 'Road Run' }}</span>
                    </div>

                    <div class="flex items-center gap-4 my-5">
                        <strong class="text-6xl font-bold leading-none text-white" style="font-family: var(--rl27-display); font-variant-numeric: tabular-nums;">
                            {{ $nfDate ? $nfDate->format('d') : '--' }}
                        </strong>
                        <div class="rl27-mono text-xs leading-snug" style="color: var(--rl27-hero-accent);">
                            {{ $nfDate ? strtoupper($nfDate->translatedFormat('F')) : 'SEGERA' }}<br>
                            {{ $nfDate ? $nfDate->format('Y') : $currentYear }}
                        </div>
                    </div>

                    <div class="border-t border-slate-700 pt-4">
                        <h2 class="text-xl font-bold text-white leading-snug" style="font-family: var(--rl27-display);">
                            {{ $nextFeatured->name }}
                        </h2>
                        <p class="text-xs text-slate-300 mt-1.5">
                            {{ $nextFeatured->city?->name ?? $nextFeatured->location_name ?? 'Indonesia' }}
                            @if($nfDist->isNotEmpty())
                                &middot; {{ $nfDist->implode(', ') }}
                            @endif
                        </p>
                    </div>

                    <a href="{{ $nextFeatured->public_url }}" class="mt-5 pt-4 border-t border-slate-700 flex items-center justify-between text-xs font-bold hover:underline" style="color: var(--rl27-hero-accent);">
                        <span>Lihat Detail Event</span>
                        <span>&nearr;</span>
                    </a>
                </aside>
            @endif
        </div>

        <div class="rl27-hero-bottom">
            <div class="rl27-container rl27-hero-bottom-inner">
                <span class="rl27-mono text-[11px] text-slate-400">Filter berdasarkan kota, bulan &amp; jarak</span>
                <div class="rl27-hero-stats">
                    <div class="rl27-hero-stat">
                        <strong id="hero-total-events">{{ number_format($events->total()) }}</strong>
                        <span>Event Ditemukan</span>
                    </div>
                    <div class="rl27-hero-stat">
                        <strong>{{ number_format($cities->count()) }}</strong>
                        <span>Kota</span>
                    </div>
                    <div class="rl27-hero-stat">
                        <strong>{{ number_format($raceDistances->count()) }}</strong>
                        <span>Kategori Jarak</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        2. QUICK SEARCH ACCENT STRIP
    ========================================================== --}}
    <section class="rl27-quick-search" aria-label="Pencarian cepat event lari">
        <div class="rl27-container rl27-quick-search-shell">
            <div>
                <div class="rl27-mono text-[10px] font-bold opacity-80">QUICK SEARCH</div>
                <h2 class="text-2xl font-bold leading-tight mt-1" style="font-family: var(--rl27-display);">Cari race cepat.</h2>
            </div>

            <form id="race-quick-search-form" method="GET" action="{{ route('events.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-6">
                    <label for="race-filter-search" class="sr-only">Cari nama event atau kota</label>
                    <input id="race-filter-search"
                           type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama event, kota, atau lokasi…"
                           class="w-full min-h-[48px] px-4 rounded-md bg-white text-slate-950 border border-slate-900/20 text-sm font-medium placeholder:text-slate-500">
                </div>
                <div class="md:col-span-3">
                    <label for="race-filter-month" class="sr-only">Pilih bulan</label>
                    <select id="race-filter-month" name="month" class="w-full min-h-[48px] px-3.5 rounded-md bg-white text-slate-950 border border-slate-900/20 text-xs font-bold cursor-pointer">
                        <option value="">Semua Bulan</option>
                        @foreach($monthsList as $m)
                            <option value="{{ $m['val'] }}" @selected($selectedMonth === $m['val'])>{{ $m['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="rl27-btn rl27-btn-ink w-full !min-h-[48px]">
                        Cari Race <span class="rl27-arrow">&nearr;</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

    {{-- =========================================================
        3. RACE DIRECTORY (STICKY FILTER + LIST / CALENDAR SWITCH)
    ========================================================== --}}
    <section class="rl27-section" id="race-directory">
        <div class="rl27-container">
            <div class="flex flex-wrap items-center justify-between gap-4 border-y border-rl-border py-3.5 mb-7">
                <div class="flex items-center gap-3">
                    <span class="rl27-mono text-xs text-rl-secondary">
                        Menampilkan <strong id="race-results-count" class="text-rl-text">{{ number_format($events->total()) }}</strong> event
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <div class="inline-flex rounded-md border border-rl-border bg-rl-surface p-1" role="tablist" aria-label="Mode tampilan jadwal">
                        <button type="button" id="btn-view-list" role="tab" aria-selected="true" class="px-3 py-1.5 rounded text-xs font-bold bg-rl-accent text-rl-accent-fg cursor-pointer transition-colors">
                            List View
                        </button>
                        <button type="button" id="btn-view-calendar" role="tab" aria-selected="false" class="px-3 py-1.5 rounded text-xs font-semibold text-rl-secondary hover:text-rl-text cursor-pointer transition-colors">
                            Calendar View
                        </button>
                    </div>
                </div>
            </div>

            <div class="rl27-directory-layout">
                {{-- Left Sticky Filter Sidebar --}}
                <aside class="rl27-filter-panel space-y-5" aria-label="Filter direktori event">
                    <div class="flex items-center justify-between border-b border-rl-border pb-3">
                        <div>
                            <div class="rl27-mono text-[10px] text-rl-muted">FILTER</div>
                            <h2 class="text-lg font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">Saring Event</h2>
                        </div>
                        <button type="button" onclick="window.resetEventFilters()" class="text-[11px] rl27-mono text-rl-muted hover:text-rl-accent underline cursor-pointer">
                            Reset
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="race-filter-time" class="block text-xs font-bold text-rl-text mb-1.5">Periode</label>
                            <select id="race-filter-time" class="rl-input !min-h-[40px] !text-xs">
                                <option value="upcoming" @selected($selectedTime !== 'all')>Event Mendatang</option>
                                <option value="all" @selected($selectedTime === 'all')>Semua Waktu (Termasuk Arsip)</option>
                            </select>
                        </div>

                        <div>
                            <label for="race-filter-city" class="block text-xs font-bold text-rl-text mb-1.5">Kota / Wilayah</label>
                            <select id="race-filter-city" class="rl-input !min-h-[40px] !text-xs">
                                <option value="">Semua Kota</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}" @selected($selectedCity === (string) $city->id)>{{ $city->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="race-filter-type" class="block text-xs font-bold text-rl-text mb-1.5">Jenis Lintasan</label>
                            <select id="race-filter-type" class="rl-input !min-h-[40px] !text-xs">
                                <option value="">Semua Jenis</option>
                                @foreach($raceTypes as $rt)
                                    <option value="{{ $rt->id }}" @selected($selectedRaceType === (string) $rt->id)>{{ $rt->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <div class="text-xs font-bold text-rl-text mb-2">Kategori Jarak</div>
                            <input type="hidden" id="race-filter-distance" value="{{ $selectedDistance }}">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" data-dist-id="" class="race-dist-chip px-2.5 py-1.5 rounded text-[11px] rl27-mono border cursor-pointer transition-colors {{ $selectedDistance === '' ? 'bg-rl-accent text-rl-accent-fg border-rl-accent font-bold' : 'bg-rl-surface-2 text-rl-secondary border-rl-border hover:border-rl-accent' }}">
                                    Semua
                                </button>
                                @foreach($raceDistances as $rd)
                                    <button type="button" data-dist-id="{{ $rd->id }}" class="race-dist-chip px-2.5 py-1.5 rounded text-[11px] rl27-mono border cursor-pointer transition-colors {{ $selectedDistance === (string) $rd->id ? 'bg-rl-accent text-rl-accent-fg border-rl-accent font-bold' : 'bg-rl-surface-2 text-rl-secondary border-rl-border hover:border-rl-accent' }}">
                                        {{ $rd->name }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-rl-border">
                            <div>
                                <label for="race-filter-from" class="block text-[11px] text-rl-muted mb-1">Dari</label>
                                <input id="race-filter-from" type="date" value="{{ request('date_from') }}" class="rl-input !min-h-[38px] !px-2 !text-[11px] font-mono">
                            </div>
                            <div>
                                <label for="race-filter-to" class="block text-[11px] text-rl-muted mb-1">Sampai</label>
                                <input id="race-filter-to" type="date" value="{{ request('date_to') }}" class="rl-input !min-h-[38px] !px-2 !text-[11px] font-mono">
                            </div>
                        </div>

                        <button type="button" id="race-apply-filters-btn" class="rl27-btn rl27-btn-primary w-full !min-h-[42px] !text-xs">
                            Terapkan Filter
                        </button>
                    </div>
                </aside>

                {{-- Right Results Area --}}
                <div class="min-w-0">
                    {{-- Skeleton --}}
                    <div id="race-list-skeleton" class="hidden space-y-4">
                        @for($i = 0; $i < 3; $i++)
                            <div class="rl27-event-row animate-pulse motion-reduce:animate-none">
                                <div class="h-36 bg-rl-surface-2 rounded"></div>
                                <div class="h-16 bg-rl-surface-2 rounded"></div>
                                <div class="space-y-3 py-2">
                                    <div class="h-3 w-32 bg-rl-surface-2 rounded"></div>
                                    <div class="h-5 w-3/4 bg-rl-surface-2 rounded"></div>
                                    <div class="h-4 w-1/2 bg-rl-surface-2 rounded"></div>
                                </div>
                            </div>
                        @endfor
                    </div>

                    {{-- LIST VIEW --}}
                    <div id="rl27-race-list-view">
                        <div id="events-list-container" class="space-y-4">
                            @include('events.partials.list', ['events' => $events])
                        </div>
                        <div id="events-pagination" class="mt-8 race-ajax-pagination">
                            {{ $events->links() }}
                        </div>
                    </div>

                    {{-- INTERACTIVE CALENDAR VIEW --}}
                    <div id="rl27-race-calendar-view" class="hidden rounded-lg bg-rl-surface border border-rl-border p-5 space-y-5">
                        <div class="flex items-center justify-between">
                            <h3 id="rl27-cal-title" class="text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);"></h3>
                            <div class="flex items-center gap-2">
                                <button type="button" id="rl27-cal-prev" class="w-9 h-9 rounded-md border border-rl-border bg-rl-surface-2 text-rl-text hover:border-rl-accent cursor-pointer" aria-label="Bulan sebelumnya">&larr;</button>
                                <button type="button" id="rl27-cal-next" class="w-9 h-9 rounded-md border border-rl-border bg-rl-surface-2 text-rl-text hover:border-rl-accent cursor-pointer" aria-label="Bulan berikutnya">&rarr;</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-7 gap-1.5 text-center text-[10px] rl27-mono text-rl-muted">
                            <span>MIN</span><span>SEN</span><span>SEL</span><span>RAB</span><span>KAM</span><span>JUM</span><span>SAB</span>
                        </div>
                        <div id="rl27-cal-grid" class="rl27-calendar-grid"></div>
                        <div id="rl27-cal-day-events" class="rounded-md bg-rl-surface-2 border border-rl-border p-4 text-xs text-rl-secondary">
                            Pilih tanggal yang bertanda event untuk melihat daftar race pada hari tersebut.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        4. 12-MONTH DARK NAVIGATION STRIP
    ========================================================== --}}
    <section class="rl27-section rl27-section--ink" aria-label="Filter berdasarkan bulan">
        <div class="rl27-container grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-4">
                <div class="rl27-eyebrow rl27-eyebrow--light">Kalender {{ $currentYear }}</div>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-white leading-tight" style="font-family: var(--rl27-display);">
                    Telusuri event<br>per <span style="color: var(--rl27-hero-accent);">bulan.</span>
                </h2>
            </div>
            <div class="lg:col-span-8">
                <div class="rl27-month-grid">
                    @foreach($monthsList as $m)
                        <button type="button"
                                data-month-jump="{{ $m['val'] }}"
                                class="rl27-month-btn cursor-pointer {{ $selectedMonth === $m['val'] ? 'is-active' : '' }}">
                            <span>{{ $m['short'] }}</span>
                            <span>&rarr;</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        5. HOW IT WORKS + FAQ + ORGANIZER PITCH
    ========================================================== --}}
    <section class="rl27-section rl27-section--alt">
        <div class="rl27-container space-y-14">
            <div>
                <div class="rl27-eyebrow">Cara Kerja</div>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Dari kalender ke garis start.</h2>
                <div class="rl27-steps-grid mt-8">
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">01 / TEMUKAN</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Filter sesuai jadwalmu</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Saring berdasarkan kota, bulan, jenis lintasan (road/trail), atau jarak target 5K hingga Marathon.</p>
                    </article>
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">02 / VERIFIKASI</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Cek informasi resmi</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Lihat lokasi venue, kategori jarak, jam start, dan tautan pendaftaran resmi penyelenggara.</p>
                    </article>
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">03 / PERSIAPAN</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Susun program latihan</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Gunakan Training Lab &amp; VDOT Calculator RuangLari agar siap mengejar personal best di hari lomba.</p>
                    </article>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start pt-4">
                <div class="lg:col-span-5 space-y-3">
                    <div class="rl27-eyebrow">Untuk Penyelenggara</div>
                    <h2 class="text-3xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Punya event lari yang ingin dipublikasikan?</h2>
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        Publikasikan jadwal event ke direktori RuangLari secara gratis, atau gunakan platform registrasi penuh RuangLari EO lengkap dengan QRIS, VA, dan manajemen BIB.
                    </p>
                    <div class="pt-2 flex flex-wrap gap-3">
                        <button type="button" data-open-submit-modal class="rl27-btn rl27-btn-primary !min-h-[44px] !text-xs">
                            Submit Event Gratis
                        </button>
                        <a href="{{ route('eo.landing') }}" class="rl27-btn rl27-btn-outline !min-h-[44px] !text-xs">
                            Platform RuangLari EO
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7 border-t border-rl-border divide-y divide-rl-border">
                    <details class="py-4 group">
                        <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                            <span>Apakah publikasi event di kalender RuangLari gratis?</span>
                            <span class="text-rl-accent text-lg">+</span>
                        </summary>
                        <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                            Ya, submit informasi event ke direktori Kalender Lari RuangLari sepenuhnya gratis setelah verifikasi email OTP dan peninjauan admin.
                        </p>
                    </details>
                    <details class="py-4 group">
                        <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                            <span>Apakah pendaftaran lomba dilakukan langsung di RuangLari?</span>
                            <span class="text-rl-accent text-lg">+</span>
                        </summary>
                        <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                            Untuk event yang memakai sistem RuangLari EO, registrasi &amp; pembayaran berjalan langsung di RuangLari. Untuk event direktori eksternal, kami menyertakan tautan resmi penyelenggara.
                        </p>
                    </details>
                    <details class="py-4 group">
                        <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                            <span>Bagaimana jika ada perubahan jadwal atau lokasi event?</span>
                            <span class="text-rl-accent text-lg">+</span>
                        </summary>
                        <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                            Penyelenggara dapat menghubungi tim RuangLari atau mengirim pembaruan informasi agar peserta selalu mendapat data tanggal dan lokasi yang akurat.
                        </p>
                    </details>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        6. FOREST CLOSING CTA
    ========================================================== --}}
    <section class="rl27-closing-cta rl27-closing-cta--forest">
        <div class="rl27-container rl27-closing-inner">
            <div>
                <div class="rl27-eyebrow rl27-eyebrow--light">Siap di Garis Start</div>
                <h2 class="text-white">Pick your race.<br><span style="color: var(--rl27-hero-accent);">Own the distance.</span></h2>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('programs.realistic') }}" class="rl27-btn rl27-btn-hero">
                    Buat Program Latihan <span class="rl27-arrow">&nearr;</span>
                </a>
                <a href="{{ route('challenges.index') }}" class="rl27-btn rl27-btn-hero-outline">
                    Ikuti Challenge
                </a>
            </div>
        </div>
    </section>
</div>

{{-- =========================================================
    REAL ORGANIZER SUBMIT EVENT MODAL (NO OTP, +10 POINTS)
========================================================== --}}
<div id="submit-event-modal" role="dialog" aria-modal="true" aria-labelledby="submit-event-title" class="hidden fixed inset-0 z-[1950] flex items-center justify-center p-4 bg-slate-950/85">
    <div class="w-full max-w-2xl max-h-[92vh] overflow-y-auto rounded-lg bg-rl-surface border border-rl-border-strong p-6 space-y-5 shadow-xl">
        <div class="flex items-start justify-between gap-4 border-b border-rl-border pb-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">ORGANIZER SUBMISSION</span>
                    <span class="px-2 py-0.5 rounded bg-rl-accent text-rl-accent-fg rl27-mono text-[10px] font-bold">+100 POIN (RP 1.000)</span>
                </div>
                <h2 id="submit-event-title" class="text-xl font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">Submit Event Lari Gratis</h2>
                <p class="text-xs text-rl-secondary mt-1">Kirim detail event langsung tanpa OTP untuk ditinjau tim RuangLari. Runner yang login mendapat +100 Poin (senilai Rp 1.000) setelah event disetujui admin (maks. 3x/hari).</p>
            </div>
            <button type="button" id="close-submit-event-modal" aria-label="Tutup modal" class="w-9 h-9 rounded-md bg-rl-surface-2 text-rl-text font-bold text-lg cursor-pointer">&times;</button>
        </div>

        <div id="submit-event-alert" class="hidden rounded-md px-4 py-3 text-xs font-medium border"></div>

        <form id="submit-event-form" class="space-y-4" enctype="multipart/form-data">
            <input type="hidden" name="started_at" id="sub-started-at">
            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

            {{-- Step 1: Contributor Info (No OTP) --}}
            <div class="rounded-md bg-rl-surface-2 border border-rl-border p-4 space-y-3">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <div class="text-xs font-bold text-rl-text">1. Informasi Kontributor / PIC</div>
                    @auth
                        <a href="{{ route('runner.contributions.index') }}" class="text-[11px] font-semibold underline" style="color: var(--rl27-accent-text);">Kelola Event &amp; Poin Saya</a>
                    @else
                        <a href="{{ route('login') }}" class="text-[11px] font-semibold underline" style="color: var(--rl27-accent-text);">Login untuk kumpulkan +10 Poin</a>
                    @endauth
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label for="sub-email" class="block text-[11px] text-rl-muted mb-1">Email Kontributor *</label>
                        <input id="sub-email" name="contributor_email" type="email" required value="{{ auth()->user()?->email }}" placeholder="email@penyelenggara.com" class="rl-input !min-h-[40px] !text-xs">
                    </div>
                    <div>
                        <label for="sub-contributor-name" class="block text-[11px] text-rl-muted mb-1">Nama Kontributor / PIC</label>
                        <input id="sub-contributor-name" name="contributor_name" type="text" value="{{ auth()->user()?->name }}" placeholder="Nama lengkap" class="rl-input !min-h-[40px] !text-xs">
                    </div>
                </div>
            </div>

            {{-- Step 2: Event Details --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div class="sm:col-span-2">
                    <label for="sub-event-name" class="block text-xs font-semibold text-rl-text mb-1">Nama Event *</label>
                    <input id="sub-event-name" name="event_name" type="text" required placeholder="Contoh: Malang City Run 2027" class="rl-input !min-h-[42px] !text-xs">
                </div>
                <div>
                    <label for="sub-event-date" class="block text-xs font-semibold text-rl-text mb-1">Tanggal Event *</label>
                    <input id="sub-event-date" name="event_date" type="date" required class="rl-input !min-h-[42px] !text-xs font-mono">
                </div>
                <div>
                    <label for="sub-start-time" class="block text-xs font-semibold text-rl-text mb-1">Jam Start (WIB)</label>
                    <input id="sub-start-time" name="start_time" type="time" value="05:30" class="rl-input !min-h-[42px] !text-xs font-mono">
                </div>
                <div>
                    <label for="sub-city-id" class="block text-xs font-semibold text-rl-text mb-1">Kota</label>
                    <select id="sub-city-id" name="city_id" class="rl-input !min-h-[42px] !text-xs">
                        <option value="">Pilih kota (opsional)</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sub-location-name" class="block text-xs font-semibold text-rl-text mb-1">Nama Lokasi / Venue *</label>
                    <input id="sub-location-name" name="location_name" type="text" required placeholder="Contoh: Balai Kota Malang" class="rl-input !min-h-[42px] !text-xs">
                </div>
                <div>
                    <label for="sub-race-type" class="block text-xs font-semibold text-rl-text mb-1">Jenis Race</label>
                    <select id="sub-race-type" name="race_type_id" class="rl-input !min-h-[42px] !text-xs">
                        <option value="">Pilih jenis race</option>
                        @foreach($raceTypes as $rt)
                            <option value="{{ $rt->id }}">{{ $rt->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sub-reg-link" class="block text-xs font-semibold text-rl-text mb-1">Link Pendaftaran Resmi</label>
                    <input id="sub-reg-link" name="registration_link" type="url" placeholder="https://..." class="rl-input !min-h-[42px] !text-xs">
                </div>
                <div class="sm:col-span-2">
                    <label for="sub-custom-dist" class="block text-xs font-semibold text-rl-text mb-1">Kategori Jarak (pisahkan dengan koma)</label>
                    <input id="sub-custom-dist" name="custom_distances" type="text" placeholder="Contoh: 5K, 10K, 21K" class="rl-input !min-h-[42px] !text-xs">
                </div>
                <div>
                    <label for="sub-org-name" class="block text-xs font-semibold text-rl-text mb-1">Nama Penyelenggara / EO</label>
                    <input id="sub-org-name" name="organizer_name" type="text" placeholder="Nama EO / Komunitas" class="rl-input !min-h-[42px] !text-xs">
                </div>
                <div>
                    <label for="sub-banner" class="block text-xs font-semibold text-rl-text mb-1">Banner Event (opsional, maks 2MB)</label>
                    <input id="sub-banner" name="banner" type="file" accept="image/jpeg,image/png,image/webp" class="rl-input !min-h-[42px] !text-xs !py-2">
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-2 border-t border-rl-border">
                <button type="button" id="cancel-submit-event-modal" class="rl27-btn rl27-btn-outline !min-h-[42px] !text-xs">Batal</button>
                <button type="submit" id="submit-event-save-btn" class="rl27-btn rl27-btn-primary !min-h-[42px] !text-xs">Kirim Event untuk Review</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const progressEl = document.getElementById('rl27RaceProgress');
    if (progressEl) {
        const up = () => {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            progressEl.style.width = (max > 0 ? (window.scrollY / max) * 100 : 0) + '%';
        };
        window.addEventListener('scroll', up, { passive: true });
        up();
    }

    const searchInput = document.getElementById('race-filter-search');
    const monthSelect = document.getElementById('race-filter-month');
    const timeSelect = document.getElementById('race-filter-time');
    const citySelect = document.getElementById('race-filter-city');
    const typeSelect = document.getElementById('race-filter-type');
    const distInput = document.getElementById('race-filter-distance');
    const fromInput = document.getElementById('race-filter-from');
    const toInput = document.getElementById('race-filter-to');
    const listContainer = document.getElementById('events-list-container');
    const paginationContainer = document.getElementById('events-pagination');
    const skeletonEl = document.getElementById('race-list-skeleton');
    const countEl = document.getElementById('race-results-count');
    const heroCountEl = document.getElementById('hero-total-events');

    let currentEventsData = @json($calendarEvents ?? $mapEvents ?? []);
    let abortCtrl = null;

    function buildFilterUrl(customHref) {
        if (customHref) return new URL(customHref, window.location.origin);
        const u = new URL(@json(route('events.index')), window.location.origin);
        if (searchInput?.value.trim()) u.searchParams.set('search', searchInput.value.trim());
        if (monthSelect?.value) u.searchParams.set('month', monthSelect.value);
        if (timeSelect?.value === 'all') u.searchParams.set('time', 'all');
        if (citySelect?.value) u.searchParams.set('city_id', citySelect.value);
        if (typeSelect?.value) u.searchParams.set('race_type_id', typeSelect.value);
        if (distInput?.value) u.searchParams.set('race_distance_id', distInput.value);
        if (fromInput?.value) u.searchParams.set('date_from', fromInput.value);
        if (toInput?.value) u.searchParams.set('date_to', toInput.value);
        return u;
    }

    async function fetchRaces(customHref) {
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        const targetUrl = buildFilterUrl(customHref);
        listContainer.classList.add('hidden');
        skeletonEl?.classList.remove('hidden');

        try {
            const res = await fetch(targetUrl.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal
            });
            const data = await res.json();
            if (res.ok && data.html !== undefined) {
                listContainer.innerHTML = data.html;
                if (paginationContainer) paginationContainer.innerHTML = data.pagination || '';
                if (countEl) countEl.textContent = Number(data.total || 0).toLocaleString('id-ID');
                if (heroCountEl) heroCountEl.textContent = Number(data.total || 0).toLocaleString('id-ID');
                if (Array.isArray(data.calendarEvents)) {
                    currentEventsData = data.calendarEvents;
                    renderCalendar();
                } else if (Array.isArray(data.mapEvents)) {
                    currentEventsData = data.mapEvents;
                    renderCalendar();
                }
                window.history.replaceState({}, '', targetUrl.pathname + targetUrl.search);
                bindPagination();
            }
        } catch (err) {
            if (err.name !== 'AbortError') window.location.href = targetUrl.toString();
        } finally {
            skeletonEl?.classList.add('hidden');
            listContainer.classList.remove('hidden');
        }
    }

    window.resetEventFilters = function () {
        if (searchInput) searchInput.value = '';
        if (monthSelect) monthSelect.value = '';
        if (timeSelect) timeSelect.value = 'upcoming';
        if (citySelect) citySelect.value = '';
        if (typeSelect) typeSelect.value = '';
        if (distInput) distInput.value = '';
        if (fromInput) fromInput.value = '';
        if (toInput) toInput.value = '';
        syncDistChips();
        fetchRaces();
    };

    function syncDistChips() {
        document.querySelectorAll('.race-dist-chip').forEach((btn) => {
            const active = (btn.dataset.distId || '') === (distInput?.value || '');
            btn.className = 'race-dist-chip px-2.5 py-1.5 rounded text-[11px] rl27-mono border cursor-pointer transition-colors ' +
                (active
                    ? 'bg-rl-accent text-rl-accent-fg border-rl-accent font-bold'
                    : 'bg-rl-surface-2 text-rl-secondary border-rl-border hover:border-rl-accent');
        });
    }

    function bindPagination() {
        document.querySelectorAll('.race-ajax-pagination a').forEach((a) => {
            a.addEventListener('click', (e) => {
                e.preventDefault();
                fetchRaces(a.href);
                document.getElementById('race-directory')?.scrollIntoView({ behavior: 'smooth' });
            });
        });
    }

    let searchDebounce = null;
    searchInput?.addEventListener('input', () => {
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(() => fetchRaces(), 320);
    });
    document.getElementById('race-quick-search-form')?.addEventListener('submit', (e) => {
        e.preventDefault();
        fetchRaces();
        document.getElementById('race-directory')?.scrollIntoView({ behavior: 'smooth' });
    });
    document.getElementById('race-apply-filters-btn')?.addEventListener('click', () => fetchRaces());
    [monthSelect, timeSelect, citySelect, typeSelect].forEach((el) => el?.addEventListener('change', () => {
        if (el === monthSelect && monthSelect.value && /^\d{4}-\d{2}$/.test(monthSelect.value)) {
            const [yy, mm] = monthSelect.value.split('-').map(Number);
            calDate = new Date(yy, mm - 1, 1);
            document.querySelectorAll('[data-month-jump]').forEach((b) => b.classList.toggle('is-active', b.dataset.monthJump === monthSelect.value));
        }
        fetchRaces();
    }));
    document.querySelectorAll('.race-dist-chip').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (distInput) distInput.value = btn.dataset.distId || '';
            syncDistChips();
            fetchRaces();
        });
    });
    document.querySelectorAll('[data-month-jump]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const mv = btn.dataset.monthJump || '';
            if (monthSelect) monthSelect.value = mv;
            document.querySelectorAll('[data-month-jump]').forEach((b) => b.classList.toggle('is-active', b === btn));
            if (mv && /^\d{4}-\d{2}$/.test(mv)) {
                const [yy, mm] = mv.split('-').map(Number);
                calDate = new Date(yy, mm - 1, 1);
            }
            fetchRaces();
            document.getElementById('race-directory')?.scrollIntoView({ behavior: 'smooth' });
        });
    });
    bindPagination();

    // List / Interactive Calendar View Switch
    const listView = document.getElementById('rl27-race-list-view');
    const calView = document.getElementById('rl27-race-calendar-view');
    const btnList = document.getElementById('btn-view-list');
    const btnCal = document.getElementById('btn-view-calendar');

    function setViewMode(mode) {
        const isCal = mode === 'calendar';
        listView?.classList.toggle('hidden', isCal);
        calView?.classList.toggle('hidden', !isCal);
        btnList?.setAttribute('aria-selected', String(!isCal));
        btnCal?.setAttribute('aria-selected', String(isCal));
        if (btnList) btnList.className = 'px-3 py-1.5 rounded text-xs cursor-pointer transition-colors ' + (!isCal ? 'font-bold bg-rl-accent text-rl-accent-fg' : 'font-semibold text-rl-secondary hover:text-rl-text');
        if (btnCal) btnCal.className = 'px-3 py-1.5 rounded text-xs cursor-pointer transition-colors ' + (isCal ? 'font-bold bg-rl-accent text-rl-accent-fg' : 'font-semibold text-rl-secondary hover:text-rl-text');
        if (isCal) renderCalendar();
    }
    btnList?.addEventListener('click', () => setViewMode('list'));
    btnCal?.addEventListener('click', () => setViewMode('calendar'));

    let calDate = new Date();
    const calTitle = document.getElementById('rl27-cal-title');
    const calGrid = document.getElementById('rl27-cal-grid');
    const calDayBox = document.getElementById('rl27-cal-day-events');
    const monthNamesId = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const shortMonthMap = { jan:0, feb:1, mar:2, apr:3, mei:4, may:4, jun:5, jul:6, agu:7, aug:7, sep:8, okt:9, oct:9, nov:10, des:11, dec:11 };

    function parseEventDayKey(ev) {
        if (ev.start_date_iso && /^\d{4}-\d{2}-\d{2}$/.test(ev.start_date_iso)) {
            return ev.start_date_iso;
        }
        const raw = String(ev.start_at || '').trim();
        const m = raw.match(/(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})/);
        if (!m) return null;
        const mon = shortMonthMap[m[2].slice(0, 3).toLowerCase()];
        if (mon === undefined) return null;
        return `${m[3]}-${String(mon + 1).padStart(2, '0')}-${String(parseInt(m[1], 10)).padStart(2, '0')}`;
    }

    function renderCalendar() {
        if (!calGrid || !calTitle) return;
        const y = calDate.getFullYear();
        const m = calDate.getMonth();
        calTitle.textContent = `${monthNamesId[m]} ${y}`;

        const byDay = {};
        currentEventsData.forEach((ev) => {
            const key = parseEventDayKey(ev);
            if (!key) return;
            byDay[key] = byDay[key] || [];
            byDay[key].push(ev);
        });

        const firstWeekday = new Date(y, m, 1).getDay();
        const daysInMonth = new Date(y, m + 1, 0).getDate();
        calGrid.innerHTML = '';

        for (let i = 0; i < firstWeekday; i++) {
            const empty = document.createElement('div');
            empty.className = 'min-h-[68px]';
            calGrid.appendChild(empty);
        }

        const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        for (let d = 1; d <= daysInMonth; d++) {
            const key = `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
            const dayEvents = byDay[key] || [];
            const btn = document.createElement('div');
            btn.setAttribute('role', 'button');
            btn.setAttribute('tabindex', '0');
            btn.className = 'rl27-calendar-day cursor-pointer text-left align-top' + (dayEvents.length ? ' has-event' : '');
            btn.style.minHeight = '86px';

            let cellBody = `<div class="flex items-center justify-between gap-1"><span class="font-mono font-bold text-xs">${d}</span>`;
            if (dayEvents.length) {
                cellBody += `<span class="sm:hidden text-[10px] rl27-mono font-bold">${dayEvents.length}</span>`;
            }
            cellBody += `</div>`;

            if (dayEvents.length) {
                const visible = dayEvents.slice(0, 2);
                cellBody += `<div class="hidden sm:block mt-1.5 space-y-1">`;
                visible.forEach((ev) => {
                    cellBody += `<a href="${esc(ev.url)}" onclick="event.stopPropagation();" class="block truncate px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rl-surface text-rl-text hover:text-rl-accent border border-rl-border" title="${esc(ev.name)} — ${esc(ev.city)}">${esc(ev.name)}</a>`;
                });
                if (dayEvents.length > 2) {
                    cellBody += `<span class="block px-1 text-[10px] rl27-mono font-bold text-rl-muted">+${dayEvents.length - 2} lainnya</span>`;
                }
                cellBody += `</div>`;
            }

            btn.innerHTML = cellBody;

            const showDayList = () => {
                calGrid.querySelectorAll('.rl27-calendar-day').forEach((b) => b.classList.remove('is-selected'));
                btn.classList.add('is-selected');
                if (!calDayBox) return;
                if (!dayEvents.length) {
                    calDayBox.innerHTML = `Tidak ada event terdaftar pada ${d} ${monthNamesId[m]} ${y}.`;
                    return;
                }
                calDayBox.innerHTML = `<div class="rl27-mono text-[10px] font-bold mb-2">${d} ${monthNamesId[m]} ${y} (${dayEvents.length} Event)</div>` +
                    dayEvents.map((e) => `<a href="${esc(e.url)}" class="flex items-center justify-between gap-3 py-2 border-t border-rl-border text-rl-text hover:text-rl-accent font-semibold"><span>${esc(e.name)}</span><span class="text-rl-muted font-normal">${esc(e.city)} &nearr;</span></a>`).join('');
            };

            btn.addEventListener('click', showDayList);
            btn.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    showDayList();
                }
            });
            calGrid.appendChild(btn);
        }
    }

    document.getElementById('rl27-cal-prev')?.addEventListener('click', () => { calDate = new Date(calDate.getFullYear(), calDate.getMonth() - 1, 1); renderCalendar(); });
    document.getElementById('rl27-cal-next')?.addEventListener('click', () => { calDate = new Date(calDate.getFullYear(), calDate.getMonth() + 1, 1); renderCalendar(); });

    // Submit Event Modal (Direct without OTP)
    const modal = document.getElementById('submit-event-modal');
    const startedInput = document.getElementById('sub-started-at');
    const alertBox = document.getElementById('submit-event-alert');
    const authUserEmail = @json(auth()->user()?->email ?? '');
    const authUserName = @json(auth()->user()?->name ?? '');

    function showSubAlert(ok, text) {
        if (!alertBox) return;
        alertBox.textContent = text;
        alertBox.className = 'rounded-md px-4 py-3 text-xs font-medium border ' +
            (ok ? 'bg-rl-surface-2 border-rl-accent text-rl-text' : 'bg-rose-950 border-rose-800 text-rose-100');
    }

    function openModal() {
        if (!modal) return;
        if (startedInput) startedInput.value = String(Date.now());
        if (alertBox) alertBox.classList.add('hidden');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    function closeModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }
    document.getElementById('open-submit-event-modal')?.addEventListener('click', openModal);
    document.querySelectorAll('[data-open-submit-modal]').forEach((b) => b.addEventListener('click', openModal));
    document.getElementById('close-submit-event-modal')?.addEventListener('click', closeModal);
    document.getElementById('cancel-submit-event-modal')?.addEventListener('click', closeModal);
    if (new URLSearchParams(window.location.search).get('submit') === '1' || window.location.hash === '#submit-event') {
        openModal();
    }

    document.getElementById('submit-event-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.currentTarget;
        const btn = document.getElementById('submit-event-save-btn');
        btn.disabled = true;
        btn.textContent = 'Mengirim…';
        try {
            const fd = new FormData(form);
            const token = window.loadRecaptcha ? await window.loadRecaptcha('event_submit') : '';
            if (token) fd.set('g-recaptcha-response', token);
            const res = await fetch(@json(route('events.submissions.store')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: fd
            });
            const data = await res.json();
            if (res.ok && data.success) {
                showSubAlert(true, data.message || 'Event berhasil dikirim dan masuk antrean peninjauan admin.');
                form.reset();
                if (startedInput) startedInput.value = String(Date.now());
                const emailEl = document.getElementById('sub-email');
                const nameEl = document.getElementById('sub-contributor-name');
                if (emailEl && authUserEmail) emailEl.value = authUserEmail;
                if (nameEl && authUserName) nameEl.value = authUserName;
            } else {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                showSubAlert(false, firstErr || data.message || 'Gagal mengirim event.');
            }
        } catch (err) {
            showSubAlert(false, 'Terjadi kesalahan saat mengirim formulir.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Kirim Event untuk Review';
        }
    });
})();
</script>
@endpush
