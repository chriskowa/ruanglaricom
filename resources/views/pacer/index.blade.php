@extends('layouts.pacerhub', [
    'skipHeavyAssets' => true,
    'skipLoader' => true,
    'supportsLightTheme' => true,
])

@php
    $archiveCity = $archiveCity ?? null;
    $rateRows = $pacerRates ?? collect();
    $gpxRoutes = $gpxRoutes ?? collect();
    $gpxCityLabel = $gpxCityLabel ?? null;
    $detectedCity = $detectedCity ?? null;
    $locationActive = (bool) ($locationActive ?? false);
    $activeSort = $activeSort ?? request('sort', 'nearest');

    $selectedDistance = strtolower((string) request('distance_code', 'all'));
    $selectedCity = $archiveCity ? (string) $archiveCity->id : (string) request('city_id', '');
    $selectedCityObj = $archiveCity ?: ($selectedCity !== '' ? $cities->firstWhere('id', (int) $selectedCity) : null);
    $selectedCityName = $selectedCityObj ? $selectedCityObj->name : '';
    $selectedMaxPrice = (string) request('max_price', '');
    $selectedMinRating = (string) request('min_rating', '');
    $selectedDrink = request()->boolean('drink_support');

    $hasNonCityFilters = request()->filled('search')
        || request()->filled('pace')
        || $selectedMaxPrice !== ''
        || $selectedMinRating !== ''
        || $selectedDrink
        || request()->filled('pb_5k')
        || request()->filled('pb_10k')
        || request()->filled('pb_hm')
        || request()->filled('pb_fm')
        || ($selectedDistance !== '' && $selectedDistance !== 'all');

    if ($archiveCity) {
        $cityDisplay = $archiveCity->name;
        $seoTitle = "Cari Pacer & Teman Lari di {$cityDisplay} | Partner Lari Indonesia | RuangLari";
        $seoDesc = "Cari teman lari, partner lari, dan pacer berpengalaman di {$cityDisplay} untuk latihan bareng maupun lomba 5K, 10K, Half Marathon, hingga Full Marathon. Booking aman via escrow RuangLari.";
        $seoKeywords = "teman lari {$cityDisplay}, cari teman lari {$cityDisplay}, partner lari {$cityDisplay}, pacer {$cityDisplay}, cari pacer, pacer indonesia, teman lari, partner lari";
        $seoCanonical = $archiveCity->seourl ? route('pacer.city', $archiveCity->seourl) : route('pacer.index', ['city_id' => $archiveCity->id]);
        $seoRobots = ($pacers->isEmpty() || $hasNonCityFilters) ? 'noindex, follow' : 'index, follow';
    } else {
        $seoTitle = 'Cari Pacer Indonesia & Partner Lari | Temukan Teman Lari Terdekat | RuangLari';
        $seoDesc = 'Cari pacer Indonesia, partner lari, dan teman lari berpengalaman di kotamu untuk target 5K, 10K, Half Marathon, hingga Full Marathon. Cek target pace, personal best, dan booking aman via escrow RuangLari.';
        $seoKeywords = 'cari teman lari, teman lari, cari pacer, pacer indonesia, partner lari, jasa pacer lari, pacer lari indonesia, teman lari terdekat';
        $seoCanonical = ($selectedCityObj && $selectedCityObj->seourl && ! $hasNonCityFilters)
            ? route('pacer.city', $selectedCityObj->seourl)
            : route('pacer.index');
        $seoRobots = ($hasNonCityFilters || request()->filled('user_lat')) ? 'noindex, follow' : 'index, follow';
    }

    $verifiedCount = $pacers->filter(fn ($p) => $p->verified || $p->status === 'active')->count();
    $cityCount = $cities->count();

    $pacerAvatarUrl = function ($pacer) {
        $avatar = $pacer->user?->avatar;
        if ($avatar) {
            if (str_starts_with($avatar, 'http')) {
                return $avatar;
            }
            if (str_starts_with($avatar, '/storage')) {
                return asset(ltrim($avatar, '/'));
            }
            return asset('storage/' . ltrim($avatar, '/'));
        }
        return ($pacer->user?->gender === 'female')
            ? asset('images/default-female.svg')
            : asset('images/default-male.svg');
    };

    $featuredPacer = $pacers->first(fn ($p) => $p->verified || $p->status === 'active') ?: $pacers->first();
    $featuredMinPrice = ($featuredPacer && !empty($rateRows[$featuredPacer->id] ?? []))
        ? min(array_column($rateRows[$featuredPacer->id], 'price'))
        : null;

    $citiesJson = $cities->map(fn ($c) => [
        'id' => (string) $c->id,
        'name' => $c->name,
        'seourl' => $c->seourl,
        'count' => (int) ($c->pacers_count ?? 0),
    ])->values()->all();

    $itemListElements = $pacers->take(30)->values()->map(function ($pacer, $idx) {
        return [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'item' => [
                '@type' => 'Person',
                'name' => $pacer->user?->name ?? $pacer->nickname ?? 'Pacer Ruang Lari',
                'url' => route('pacer.show', $pacer->seo_slug),
                'jobTitle' => 'Running Pacer & Partner Lari (' . ($pacer->category ?: 'Road Run') . ')',
            ],
        ];
    })->all();

    $breadcrumbItems = [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Beranda',
            'item' => url('/'),
        ],
        [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => 'Cari Pacer & Partner Lari',
            'item' => route('pacer.index'),
        ],
    ];
    if ($archiveCity) {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => 'Pacer & Teman Lari ' . $archiveCity->name,
            'item' => $seoCanonical,
        ];
    }
@endphp

@section('title', $seoTitle)
@section('meta_title', $seoTitle)
@section('meta_description', $seoDesc)
@section('meta_keywords', $seoKeywords)
@section('meta_robots', $seoRobots)
@section('canonical_url', $seoCanonical)

@push('structured_data')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@graph": [
    {
      "@@type": "BreadcrumbList",
      "itemListElement": @json($breadcrumbItems)
    },
    {
      "@@type": "CollectionPage",
      "name": @json($seoTitle),
      "description": @json($seoDesc),
      "url": @json($seoCanonical),
      "mainEntity": {
        "@@type": "ItemList",
        "numberOfItems": {{ $pacers->count() }},
        "itemListElement": @json($itemListElements)
      }
    },
    {
      "@@type": "FAQPage",
      "mainEntity": [
        {
          "@@type": "Question",
          "name": "Apa beda cari teman lari di komunitas dengan booking pacer atau partner lari resmi?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Jika mencari teman lari santai gratis di komunitas, Anda bisa menggunakan fitur Run Connect (/cari-teman-lari). Jika membutuhkan partner lari berjadwal yang berkomitmen menjaga target pace tertentu saat latihan atau lomba, Anda bisa booking pacer Indonesia resmi di direktori ini dengan jaminan escrow."
          }
        },
        {
          "@@type": "Question",
          "name": "Bagaimana cara cari pacer atau teman lari terdekat di kota saya?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Gunakan pencarian kota atau aktifkan lokasi perangkat untuk menemukan pacer dan partner lari di kota seperti Malang, Surabaya, Jakarta, Bekasi, Semarang, Tangerang Selatan, Bali, dan kota lainnya di Indonesia."
          }
        },
        {
          "@@type": "Question",
          "name": "Bagaimana sistem pembayaran dan perlindungan escrow booking pacer?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Pembayaran diproses aman via Midtrans dan ditahan oleh RuangLari hingga sesi selesai. Jika pacer menolak atau tidak merespons dalam 24 jam, dana kembali 100% ke dompet pelari."
          }
        },
        {
          "@@type": "Question",
          "name": "Bagaimana cara mendaftar menjadi pacer resmi di Ruang Lari?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Pelari berpengalaman dapat mendaftar melalui halaman Jadi Pacer dengan melengkapi profil, target pace, bukti Personal Best resmi, dan menyetujui komitmen layanan RuangLari."
          }
        }
      ]
    }
  ]
}
</script>
@endpush

@section('content')
<div id="pacer-directory" class="rl27-page min-h-screen pt-0">
    <div class="rl27-scroll-progress" id="rl27PacerProgress" aria-hidden="true"></div>

    {{-- =========================================================
        1. EDITORIAL DEEP-INK HERO + FEATURED PACER SPOTLIGHT
    ========================================================== --}}
    <section class="rl27-race-hero rl-keep-dark" aria-label="Direktori Pacer Lari Indonesia">
        <div class="rl27-hero-photo" aria-hidden="true">
            <img src="{{ asset('images/hero/jadwal-lari.webp') }}" alt="Direktori Pacer Lari RuangLari" fetchpriority="high" width="1600" height="900" onerror="this.onerror=null; this.style.display='none';">
        </div>

        <div class="rl27-container rl27-race-hero-grid">
            <div>
                <nav aria-label="Breadcrumb" class="mb-5 flex flex-wrap items-center gap-2 text-[11px] rl27-mono text-slate-300">
                    <a href="{{ url('/') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Beranda</a>
                    <span>/</span>
                    @if($archiveCity)
                        <a href="{{ route('pacer.index') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Cari Pacer Indonesia</a>
                        <span>/</span>
                        <span class="text-white">{{ $archiveCity->name }}</span>
                    @else
                        <span class="text-white">Cari Pacer &amp; Partner Lari</span>
                    @endif
                </nav>

                @if($archiveCity)
                    <h1>Cari Pacer &amp; Teman Lari<br><em>di {{ $archiveCity->name }}.</em></h1>
                    <p class="rl27-hero-desc">
                        Temukan pacer dan partner lari di {{ $archiveCity->name }} untuk sesi latihan bareng maupun target lomba 5K, 10K, Half Marathon, hingga Full Marathon. Pembayaran ditahan aman via escrow RuangLari.
                    </p>
                @else
                    <h1>Cari Pacer &amp; Partner Lari.<br><em>Sesuai Target.</em></h1>
                    <p class="rl27-hero-desc">
                        Sedang cari teman lari atau partner lari yang menjaga ritme pace? Temukan pacer Indonesia berpengalaman di kotamu untuk 5K, 10K, Half Marathon, hingga Full Marathon.
                    </p>
                @endif

                <div class="rl27-hero-actions">
                    <a href="#daftar-pacer" class="rl27-btn rl27-btn-hero">
                        Jelajahi Pacer <span class="rl27-arrow">&darr;</span>
                    </a>
                    <a href="{{ route('pacer.register') }}" data-open-pacer-register class="rl27-btn rl27-btn-hero-outline">
                        + Jadi Pacer Resmi
                    </a>
                </div>
            </div>

            @if($featuredPacer)
                @php
                    $fpVerified = $featuredPacer->verified || $featuredPacer->status === 'active';
                @endphp
                <aside class="rl27-race-feature-card" aria-label="Pacer Pilihan RuangLari">
                    <div class="flex items-center justify-between text-[10px] rl27-mono">
                        <span class="text-slate-400">{{ $fpVerified ? 'VERIFIED PACER' : 'FEATURED PACER' }}</span>
                        <span style="color: var(--rl27-hero-accent);">{{ $featuredPacer->category ?: 'Road Run' }}</span>
                    </div>

                    <div class="flex items-center gap-4 my-5">
                        <img src="{{ $pacerAvatarUrl($featuredPacer) }}"
                             alt="{{ $featuredPacer->user?->name ?? 'Pacer' }}"
                             class="w-16 h-16 rounded-full object-cover border-2 border-slate-700 shrink-0"
                             onerror="this.onerror=null; this.src='{{ asset('images/default-male.svg') }}';">
                        <div class="min-w-0">
                            <div class="rl27-mono text-[10px] text-slate-400">RANGE PACE SANGGUP</div>
                            <strong class="block text-2xl sm:text-3xl font-bold leading-tight text-white mt-1 font-mono tabular-nums">
                                {{ $featuredPacer->pace_range }} <span class="text-xs font-normal text-slate-400">/km</span>
                            </strong>
                        </div>
                    </div>

                    <div class="border-t border-slate-700 pt-4">
                        <h2 class="text-xl font-bold text-white leading-snug truncate" style="font-family: var(--rl27-display);">
                            {{ $featuredPacer->user?->name ?? 'Pacer RuangLari' }}
                        </h2>
                        <p class="text-xs text-slate-300 mt-1.5">
                            {{ $featuredPacer->user?->city?->name ?? 'Indonesia' }}
                            &middot; {{ (int) $featuredPacer->total_races }} Race
                            @if($featuredMinPrice)
                                &middot; Mulai Rp {{ number_format($featuredMinPrice, 0, ',', '.') }}
                            @endif
                        </p>
                    </div>

                    <a href="{{ route('pacer.show', $featuredPacer->seo_slug) }}" class="mt-5 pt-4 border-t border-slate-700 flex items-center justify-between text-xs font-bold hover:underline" style="color: var(--rl27-hero-accent);">
                        <span>Lihat Profil &amp; Tarif</span>
                        <span>&nearr;</span>
                    </a>
                </aside>
            @endif
        </div>

        <div class="rl27-hero-bottom">
            <div class="rl27-container rl27-hero-bottom-inner">
                <span class="rl27-mono text-[11px] text-slate-300">Filter berdasarkan kota, pace &amp; kategori jarak</span>
                <div class="rl27-hero-stats">
                    <div class="rl27-hero-stat">
                        <strong>{{ number_format($pacers->count()) }}</strong>
                        <span>Total Pacer</span>
                    </div>
                    @if($verifiedCount > 0)
                        <div class="rl27-hero-stat">
                            <strong>{{ number_format($verifiedCount) }}</strong>
                            <span>Terverifikasi</span>
                        </div>
                    @endif
                    <div class="rl27-hero-stat">
                        <strong>{{ number_format($cityCount) }}</strong>
                        <span>Kota</span>
                    </div>
                    @if($verifiedCount === 0)
                        <div class="rl27-hero-stat">
                            <strong>5K–42K</strong>
                            <span>Kategori Jarak</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        2. QUICK SEARCH ACCENT STRIP (WITH AUTOCOMPLETE CITY)
    ========================================================== --}}
    <section class="rl27-quick-search" aria-label="Pencarian cepat pacer">
        <div class="rl27-container rl27-quick-search-shell">
            <div>
                <div class="rl27-mono text-[10px] font-bold opacity-80">QUICK MATCH</div>
                <h2 class="text-2xl font-bold leading-tight mt-1" style="font-family: var(--rl27-display);">Cari pacer cepat.</h2>
            </div>

            <form id="pacerQuickSearchForm" class="grid grid-cols-1 md:grid-cols-12 gap-3" onsubmit="event.preventDefault();">
                <div class="md:col-span-5">
                    <label for="pacerSearchQuick" class="sr-only">Cari nama atau panggilan pacer</label>
                    <input id="pacerSearchQuick"
                           type="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama pacer atau panggilan..."
                           class="w-full min-h-[48px] px-4 rounded-md bg-white text-slate-950 border border-slate-900/20 text-sm font-medium placeholder:text-slate-500">
                </div>
                <div class="md:col-span-4">
                    <div class="rl27-city-ac" data-city-ac="quick">
                        <label for="pacerCityQuickInput" class="sr-only">Cari kota domisili pacer</label>
                        <input id="pacerCityQuickInput"
                               type="text"
                               autocomplete="off"
                               role="combobox"
                               aria-expanded="false"
                               aria-autocomplete="list"
                               value="{{ $selectedCityName }}"
                               placeholder="Ketik nama kota (mis. Malang, Jakarta)..."
                               class="w-full min-h-[48px] pl-4 pr-9 rounded-md bg-white text-slate-950 border border-slate-900/20 text-sm font-medium placeholder:text-slate-500">
                        <button type="button" class="rl27-city-ac-clear hidden" aria-label="Hapus pilihan kota">&times;</button>
                        <div class="rl27-city-ac-list hidden" role="listbox"></div>
                    </div>
                </div>
                <div class="md:col-span-3">
                    <button type="submit" id="btnQuickSearchSubmit" class="rl27-btn rl27-btn-ink w-full !min-h-[48px]">
                        Cari Pacer <span class="rl27-arrow">&nearr;</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

    {{-- =========================================================
        3. PACER DIRECTORY (LEFT FILTER + CARI RUTE GPX | RIGHT CARDS)
    ========================================================== --}}
    <section class="rl27-section" id="daftar-pacer">
        <div class="rl27-container">
            {{-- Toolbar: Count, Location Status, Sort, Mobile Filter --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-y border-rl-border py-3.5 mb-7">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="rl27-mono text-xs text-rl-secondary">
                        Menampilkan <strong id="pacerResultCount" class="text-rl-text">{{ $pacers->count() }}</strong> pacer
                    </span>
                    <span id="pacerLocationStatus" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-rl-surface-2 border border-rl-border text-xs font-medium text-rl-text">
                        @if($detectedCity)
                            Lokasi: <strong id="pacerDetectedCityLabel">{{ $detectedCity->name }}</strong>
                        @else
                            <span id="pacerDetectedCityLabel">Mendeteksi lokasi...</span>
                        @endif
                    </span>
                    <button type="button" id="btnDetectLocation" class="text-xs font-bold underline cursor-pointer bg-transparent border-0" style="color: var(--rl27-accent-text);">
                        Gunakan Lokasiku
                    </button>
                    <span id="pacerLoadingNote" class="hidden rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">
                        Memuat data...
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <label for="pacerSortSelect" class="sr-only">Urutkan pacer</label>
                    <select id="pacerSortSelect" class="rl27-tool-field !min-h-[36px] !w-auto !px-3 !text-xs cursor-pointer">
                        <option value="nearest" @selected($activeSort === 'nearest')>Urutkan: Terdekat</option>
                        <option value="rating" @selected($activeSort === 'rating')>Urutkan: Rating Tertinggi</option>
                        <option value="price_asc" @selected($activeSort === 'price_asc')>Urutkan: Tarif Terendah</option>
                    </select>
                    <button type="button" id="btnResetToolbar" class="hidden px-3 py-1.5 rounded-md border border-rl-border bg-rl-surface text-xs font-semibold text-rl-secondary hover:text-rl-text cursor-pointer">
                        Reset
                    </button>
                    <button type="button" id="btnOpenMobileFilter" class="rl27-pacer-mobile-btn items-center gap-2 px-3.5 py-2 rounded-md border border-rl-border-strong bg-rl-surface text-xs font-bold text-rl-text cursor-pointer">
                        Filter
                        <span id="mobileFilterBadge" class="hidden px-1.5 py-0.5 rounded font-mono text-[10px] font-bold" style="background: var(--rl27-accent); color: var(--rl27-accent-fg);">0</span>
                    </button>
                </div>
            </div>

            <div class="rl27-directory-layout">
                {{-- Left Column (Desktop): Filter Panel + "Cari Rute" GPX Widget --}}
                <div class="rl27-pacer-left-rail rl27-pacer-aside">
                    <aside aria-label="Filter direktori pacer" class="rl27-filter-panel space-y-5">
                        <div class="flex items-center justify-between border-b border-rl-border pb-3">
                            <div>
                                <div class="rl27-mono text-[10px] text-rl-muted">FILTER</div>
                                <h2 class="text-lg font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">Saring Pacer</h2>
                            </div>
                            <button type="button" id="btnResetDesktop" class="hidden text-[11px] rl27-mono text-rl-muted hover:text-rl-accent underline cursor-pointer bg-transparent border-0">
                                Reset
                            </button>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="pacerSearchDesktop" class="block text-xs font-bold text-rl-text mb-1.5">Nama / Panggilan</label>
                                <input id="pacerSearchDesktop"
                                       type="search"
                                       value="{{ request('search') }}"
                                       placeholder="Cari nama pacer..."
                                       class="rl27-tool-field !min-h-[40px] !text-xs">
                            </div>

                            <div>
                                <div class="text-xs font-bold text-rl-text mb-2">Kategori Jarak</div>
                                <div class="grid grid-cols-2 gap-1.5" id="desktopCategoryGroup">
                                    @foreach(['all' => 'Semua', '5k' => '5K', '10k' => '10K', 'hm' => 'HM (21K)', 'fm' => 'FM (42K)'] as $dcVal => $dcLabel)
                                        <button type="button"
                                                data-distance="{{ $dcVal }}"
                                                class="kp-cat-btn rl27-pacer-chip {{ $selectedDistance === $dcVal ? 'is-active' : '' }}">
                                            {{ $dcLabel }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <label for="pacerCityDesktopInput" class="block text-xs font-bold text-rl-text mb-1.5">Kota Domisili</label>
                                <div class="rl27-city-ac" data-city-ac="desktop">
                                    <input id="pacerCityDesktopInput"
                                           type="text"
                                           autocomplete="off"
                                           role="combobox"
                                           aria-expanded="false"
                                           aria-autocomplete="list"
                                           value="{{ $selectedCityName }}"
                                           placeholder="Ketik untuk cari kota..."
                                           class="rl27-tool-field !min-h-[40px] !text-xs !pr-8">
                                    <button type="button" class="rl27-city-ac-clear hidden" aria-label="Hapus pilihan kota">&times;</button>
                                    <div class="rl27-city-ac-list hidden" role="listbox"></div>
                                </div>
                            </div>

                            <div>
                                <label for="pacerMaxPriceDesktop" class="block text-xs font-bold text-rl-text mb-1.5">Batas Tarif Maksimal</label>
                                <select id="pacerMaxPriceDesktop" class="rl27-tool-field !min-h-[40px] !text-xs">
                                    <option value="">Semua Tarif</option>
                                    <option value="250000" @selected($selectedMaxPrice === '250000')>Maks Rp 250.000</option>
                                    <option value="500000" @selected($selectedMaxPrice === '500000')>Maks Rp 500.000</option>
                                    <option value="1000000" @selected($selectedMaxPrice === '1000000')>Maks Rp 1.000.000</option>
                                    <option value="2500000" @selected($selectedMaxPrice === '2500000')>Maks Rp 2.500.000</option>
                                </select>
                            </div>

                            <div>
                                <label for="pacerMinRatingDesktop" class="block text-xs font-bold text-rl-text mb-1.5">Rating Minimal</label>
                                <select id="pacerMinRatingDesktop" class="rl27-tool-field !min-h-[40px] !text-xs">
                                    <option value="">Semua Rating</option>
                                    <option value="4" @selected($selectedMinRating === '4')>Minimal 4.0 / 5</option>
                                    <option value="4.5" @selected($selectedMinRating === '4.5')>Minimal 4.5 / 5</option>
                                    <option value="5" @selected($selectedMinRating === '5')>Rating 5.0</option>
                                </select>
                            </div>

                            <div>
                                <label for="pacerPaceDesktop" class="block text-xs font-bold text-rl-text mb-1.5">Pace yang Dibutuhkan</label>
                                <input id="pacerPaceDesktop"
                                       type="text"
                                       value="{{ request('pace') }}"
                                       placeholder="Misal: 5:30 (cocokkan range)"
                                       class="rl27-tool-field !min-h-[40px] !text-xs font-mono">
                            </div>

                            <label class="flex items-center gap-2.5 p-3 rounded-md border border-rl-border bg-rl-surface-2 cursor-pointer">
                                <input id="pacerDrinkDesktop" type="checkbox" value="1" @checked($selectedDrink) class="rounded">
                                <span class="text-xs font-semibold text-rl-text">Siap Support Drink</span>
                            </label>

                            <details class="rounded-md border border-rl-border bg-rl-surface-2 p-3">
                                <summary class="cursor-pointer list-none flex items-center justify-between text-xs font-bold text-rl-text">
                                    <span>Batas Maksimal PB</span>
                                    <span class="rl27-mono text-[10px] text-rl-muted">OPSIONAL</span>
                                </summary>
                                <div class="mt-3 space-y-2.5">
                                    @foreach(['pb_5k' => '5K PB', 'pb_10k' => '10K PB', 'pb_hm' => 'Half Marathon', 'pb_fm' => 'Full Marathon'] as $pbKey => $pbLabel)
                                        <div>
                                            <label for="desktop_{{ $pbKey }}" class="block text-[11px] text-rl-muted mb-1">{{ $pbLabel }}</label>
                                            <input id="desktop_{{ $pbKey }}"
                                                   data-pb-field="{{ $pbKey }}"
                                                   type="text"
                                                   value="{{ request($pbKey) }}"
                                                   placeholder="00:00:00"
                                                   class="kp-pb-input rl27-tool-field !min-h-[36px] !text-xs font-mono">
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        </div>
                    </aside>

                    {{-- Section: Cari Rute (Database GPX terdeteksi sesuai kota) --}}
                    <section aria-label="Cari Rute GPX" class="rl27-gpx-mini-card space-y-4">
                        <div class="flex items-start justify-between gap-2 border-b border-rl-border pb-3">
                            <div>
                                <div class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">DATABASE GPX</div>
                                <h2 class="text-lg font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">Cari Rute</h2>
                            </div>
                            <span id="gpxCityBadgeDesktop" class="rl27-tag-status">
                                {{ $gpxCityLabel ?: 'Indonesia' }}
                            </span>
                        </div>

                        <div id="gpxListDesktop" class="space-y-2.5">
                            @forelse($gpxRoutes as $gpx)
                                <a href="{{ $gpx['url'] }}" class="rl27-gpx-mini-item">
                                    <div class="flex items-center justify-between gap-2 text-[10px] rl27-mono text-rl-muted">
                                        <span>{{ $gpx['route_type_label'] }}</span>
                                        <span class="truncate">{{ $gpx['city'] }}</span>
                                    </div>
                                    <div class="text-xs font-bold text-rl-text mt-1 leading-snug line-clamp-2" style="font-family: var(--rl27-display);">
                                        {{ $gpx['title'] }}
                                    </div>
                                    <div class="mt-2 flex items-center justify-between gap-2 text-[11px] font-mono tabular-nums text-rl-secondary">
                                        <span>{{ $gpx['distance_km'] !== null ? $gpx['distance_km'] . ' km' : '-' }}</span>
                                        <span>{{ $gpx['elevation_gain_m'] !== null ? '+' . $gpx['elevation_gain_m'] . ' m' : '' }}</span>
                                    </div>
                                </a>
                            @empty
                                <p class="text-xs text-rl-muted">Belum ada rute GPX publik di kota ini.</p>
                            @endforelse
                        </div>

                        <a id="gpxExploreLinkDesktop" href="{{ route('gpx.index', array_filter(['city' => $gpxCityLabel])) }}" class="rl27-btn rl27-btn-outline w-full !min-h-[38px] !text-xs">
                            Buka Database GPX <span class="rl27-arrow">&rarr;</span>
                        </a>
                    </section>
                </div>

                {{-- Right Results Area --}}
                <div class="min-w-0 space-y-8">
                    {{-- Skeleton Loader --}}
                    <div id="pacerSkeleton" class="hidden rl27-pacer-grid">
                        @for($i = 0; $i < 6; $i++)
                            <div class="rl27-pacer-card animate-pulse motion-reduce:animate-none">
                                <div class="aspect-[4/3] bg-rl-surface-2 border-b border-rl-border"></div>
                                <div class="p-5 space-y-3">
                                    <div class="h-3 w-24 bg-rl-surface-2 rounded"></div>
                                    <div class="h-5 w-3/4 bg-rl-surface-2 rounded"></div>
                                    <div class="h-3 w-1/2 bg-rl-surface-2 rounded"></div>
                                    <div class="h-10 w-full bg-rl-surface-2 rounded-md mt-4"></div>
                                </div>
                            </div>
                        @endfor
                    </div>

                    {{-- SSR Editorial Pacer Grid --}}
                    <div id="pacerGrid" class="rl27-pacer-grid {{ $pacers->isEmpty() ? 'hidden' : '' }}">
                        @foreach($pacers as $pacer)
                            @php
                                $ratesForPacer = $rateRows[$pacer->id] ?? [];
                                $minRatePrice = !empty($ratesForPacer) ? min(array_column($ratesForPacer, 'price')) : null;
                                $cardRating = $pacer->avg_rating ? number_format((float) $pacer->avg_rating, 1) : null;
                                $cardReviewCount = (int) ($pacer->reviews_count ?? 0);
                                $isVerifiedActive = $pacer->verified || $pacer->status === 'active';
                                $distKm = $pacer->getAttribute('distance_km');
                            @endphp
                            <article class="rl27-pacer-card">
                                <div>
                                    <a href="{{ route('pacer.show', $pacer->seo_slug) }}" class="rl27-pacer-media">
                                        <img src="{{ $pacerAvatarUrl($pacer) }}"
                                             alt="Pacer {{ $pacer->user?->name ?? 'Ruang Lari' }} - {{ $pacer->category }}"
                                             loading="lazy"
                                             onerror="this.onerror=null; this.src='{{ asset('images/default-male.svg') }}';">
                                        <span class="rl27-pacer-media-badge {{ $isVerifiedActive ? 'rl27-pacer-media-badge--verified' : 'rl27-pacer-media-badge--standard' }}">
                                            {{ $isVerifiedActive ? 'Verified' : 'Pacer' }}
                                        </span>
                                        <span class="rl27-pacer-media-pace">
                                            <span>RANGE</span>
                                            <strong>{{ $pacer->pace_range }}</strong>
                                        </span>
                                    </a>

                                    <div class="p-5 pb-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                                            <span class="rl27-tag-status">{{ $pacer->category ?: 'Road Run' }}</span>
                                            @if($pacer->drink_support_agreed_at)
                                                <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">Support Drink</span>
                                            @endif
                                        </div>

                                        <h3 class="text-lg font-bold text-rl-text leading-snug truncate" style="font-family: var(--rl27-display);">
                                            <a href="{{ route('pacer.show', $pacer->seo_slug) }}" class="hover:underline">
                                                {{ $pacer->user?->name ?? 'Pacer' }}
                                            </a>
                                        </h3>

                                        @if($pacer->nickname)
                                            <div class="text-xs text-rl-secondary mt-0.5 truncate">"{{ $pacer->nickname }}"</div>
                                        @endif

                                        <div class="flex items-center justify-between gap-2 text-xs text-rl-muted mt-2">
                                            <span class="truncate">
                                                {{ $pacer->user?->city?->name ?? 'Indonesia' }}
                                                @if($distKm !== null)
                                                    &middot; {{ $distKm <= 5 ? 'Sekitar kamu' : number_format($distKm, 0) . ' km' }}
                                                @endif
                                            </span>
                                            @if($cardRating && $cardReviewCount > 0)
                                                <span class="font-mono font-bold shrink-0" style="color: var(--rl27-accent-text);">{{ $cardRating }}/5 ({{ $cardReviewCount }})</span>
                                            @endif
                                        </div>

                                        <div class="mt-4 pt-3.5 border-t border-rl-border grid grid-cols-2 gap-3 text-xs">
                                            <div>
                                                <div class="rl27-mono text-[10px] text-rl-muted">Pengalaman</div>
                                                <div class="font-mono font-bold text-rl-text mt-0.5 tabular-nums">{{ (int) $pacer->total_races }} Race</div>
                                            </div>
                                            <div class="text-right">
                                                <div class="rl27-mono text-[10px] text-rl-muted">Tarif Mulai</div>
                                                <div class="font-mono font-bold text-rl-text mt-0.5 tabular-nums">
                                                    {{ $minRatePrice ? 'Rp ' . number_format($minRatePrice, 0, ',', '.') : 'Mulai Rp 100.000' }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="px-5 pb-5 pt-2">
                                    <a href="{{ route('pacer.show', $pacer->seo_slug) }}" class="rl27-btn rl27-btn-outline w-full !min-h-[42px] !text-xs">
                                        Lihat Profil &amp; Booking <span class="rl27-arrow">&rarr;</span>
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Empty State --}}
                    <div id="pacerEmptyState" class="{{ $pacers->isEmpty() ? '' : 'hidden' }} rl27-surface-card p-10 text-center">
                        <div class="rl27-mono text-[10px] text-rl-muted">TIDAK DITEMUKAN</div>
                        <h3 class="text-xl font-bold text-rl-text mt-2" style="font-family: var(--rl27-display);">Pacer Belum Tersedia untuk Filter Ini</h3>
                        <p class="text-sm text-rl-secondary mt-2 max-w-md mx-auto leading-relaxed">
                            Coba longgarkan batas tarif, ubah kota domisili, atau reset filter untuk melihat seluruh pacer yang tersedia.
                        </p>
                        <button type="button" id="btnResetEmpty" class="mt-5 rl27-btn rl27-btn-primary !min-h-[42px] !text-xs">
                            Reset Semua Filter
                        </button>
                    </div>

                    {{-- Mobile "Cari Rute" GPX Section --}}
                    <section aria-label="Cari Rute GPX Mobile" class="rl27-pacer-mobile-gpx rl27-gpx-mini-card space-y-4">
                        <div class="flex items-start justify-between gap-2 border-b border-rl-border pb-3">
                            <div>
                                <div class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">DATABASE GPX</div>
                                <h2 class="text-lg font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">Cari Rute</h2>
                            </div>
                            <span id="gpxCityBadgeMobile" class="rl27-tag-status">
                                {{ $gpxCityLabel ?: 'Indonesia' }}
                            </span>
                        </div>
                        <div id="gpxListMobile" class="space-y-2.5">
                            @forelse($gpxRoutes as $gpx)
                                <a href="{{ $gpx['url'] }}" class="rl27-gpx-mini-item">
                                    <div class="flex items-center justify-between gap-2 text-[10px] rl27-mono text-rl-muted">
                                        <span>{{ $gpx['route_type_label'] }}</span>
                                        <span class="truncate">{{ $gpx['city'] }}</span>
                                    </div>
                                    <div class="text-xs font-bold text-rl-text mt-1 leading-snug" style="font-family: var(--rl27-display);">
                                        {{ $gpx['title'] }}
                                    </div>
                                    <div class="mt-2 flex items-center justify-between gap-2 text-[11px] font-mono tabular-nums text-rl-secondary">
                                        <span>{{ $gpx['distance_km'] !== null ? $gpx['distance_km'] . ' km' : '-' }}</span>
                                        <span>{{ $gpx['elevation_gain_m'] !== null ? '+' . $gpx['elevation_gain_m'] . ' m' : '' }}</span>
                                    </div>
                                </a>
                            @empty
                                <p class="text-xs text-rl-muted">Belum ada rute GPX publik di kota ini.</p>
                            @endforelse
                        </div>
                        <a id="gpxExploreLinkMobile" href="{{ route('gpx.index', array_filter(['city' => $gpxCityLabel])) }}" class="rl27-btn rl27-btn-outline w-full !min-h-[38px] !text-xs">
                            Buka Database GPX <span class="rl27-arrow">&rarr;</span>
                        </a>
                    </section>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        4. HOW ESCROW PACING WORKS + CITY DIRECTORY + FAQ
    ========================================================== --}}
    <section class="rl27-section rl27-section--alt">
        <div class="rl27-container space-y-14">
            <div>
                <div class="rl27-eyebrow">Cara Kerja Marketplace</div>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Dari pilih pacer hingga garis finis.</h2>
                <div class="rl27-steps-grid mt-8">
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">01 / PILIH &amp; BOOKING</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Sesuaikan pace &amp; paket</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Bandingkan rekam jejak PB, ulasan pelari, tarif resmi, dan ketersediaan support drink pacer sesuai target lomba.</p>
                    </article>
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">02 / ESCROW AMAN</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Konfirmasi maksimal 24 jam</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Dana ditahan aman oleh RuangLari. Begitu pacer menyetujui jadwal, koordinasi langsung terbuka di Booking Saya. Jika ditolak, dana kembali 100%.</p>
                    </article>
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">03 / RACE DAY &amp; CAIR</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Lari tenang sampai finis</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Selesaikan lomba bersama pacer, konfirmasi penyelesaian sesi untuk mencairkan dana pacer, lalu tulis ulasan terverifikasi.</p>
                    </article>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-rl-border">
                <div class="rl27-surface-card p-5 flex flex-col justify-between gap-4">
                    <div>
                        <div class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">KOMUNITAS &amp; TEMAN LARI</div>
                        <h2 class="text-xl font-bold text-rl-text mt-1.5" style="font-family: var(--rl27-display);">
                            Cari teman lari gratis di kotamu?
                        </h2>
                        <p class="text-xs text-rl-secondary leading-relaxed mt-2">
                            Untuk agenda lari santai atau long run bareng komunitas lokal tanpa tarif jasa, temukan ajakan lari terbuka melalui Run Connect RuangLari.
                        </p>
                    </div>
                    <div>
                        <a href="{{ route('run-connect.index') }}" class="rl27-btn rl27-btn-outline !min-h-[40px] !text-xs">
                            Buka Cari Teman Lari (Run Connect) &rarr;
                        </a>
                    </div>
                </div>

                <div class="rl27-surface-card p-5 flex flex-col justify-between gap-4">
                    <div>
                        <div class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">PARTNER LARI &amp; PACER TERJADWAL</div>
                        <h2 class="text-xl font-bold text-rl-text mt-1.5" style="font-family: var(--rl27-display);">
                            Butuh partner lari dengan target pace pasti?
                        </h2>
                        <p class="text-xs text-rl-secondary leading-relaxed mt-2">
                            Booking pacer Indonesia berpengalaman yang berkomitmen hadir di titik kumpul, menjaga split pace 5K hingga 42K, dan dilindungi escrow RuangLari.
                        </p>
                    </div>
                    <div>
                        <a href="#daftar-pacer" class="rl27-btn rl27-btn-primary !min-h-[40px] !text-xs">
                            Pilih Pacer Sekarang &uarr;
                        </a>
                    </div>
                </div>
            </div>

            @if($cities->isNotEmpty())
                <div class="pt-4 border-t border-rl-border">
                    <div class="rl27-eyebrow">Area Layanan Pacer Indonesia</div>
                    <h2 class="mt-2 text-2xl font-bold text-rl-text mb-1.5" style="font-family: var(--rl27-display);">Cari Pacer &amp; Teman Lari Berdasarkan Kota</h2>
                    <p class="text-xs text-rl-secondary mb-4">Pilih kota domisili untuk menemukan partner lari, daftar pacer terdekat, dan rekomendasi rute lari GPX.</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($cities as $city)
                            <a href="{{ $city->seourl ? route('pacer.city', $city->seourl) : route('pacer.index', ['city_id' => $city->id]) }}"
                               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-md bg-rl-surface hover:border-rl-accent border border-rl-border text-xs font-semibold text-rl-text transition-colors {{ ($archiveCity && $archiveCity->id === $city->id) ? '!border-rl-accent' : '' }}">
                                <span>Pacer &amp; Teman Lari {{ $city->name }}</span>
                                <span class="rl27-mono text-[10px] text-rl-muted">({{ (int) ($city->pacers_count ?? 0) }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start pt-4 border-t border-rl-border">
                <div class="lg:col-span-5 space-y-3">
                    <div class="rl27-eyebrow">Pertanyaan Umum</div>
                    <h2 class="text-3xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Panduan cari teman lari &amp; sewa pacer.</h2>
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        Semua tarif sudah final tanpa biaya tersembunyi untuk pelari. Seluruh transaksi booking partner lari dilindungi escrow RuangLari untuk menjamin keamanan kedua pihak.
                    </p>
                </div>

                <div class="lg:col-span-7 border-t border-rl-border divide-y divide-rl-border">
                    <details class="py-4 group">
                        <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                            <span>Apa beda cari teman lari di komunitas dengan booking pacer atau partner lari resmi?</span>
                            <span class="text-rl-accent text-lg">+</span>
                        </summary>
                        <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                            Jika mencari teman lari santai gratis di komunitas, Anda bisa membuka fitur <a href="{{ route('run-connect.index') }}" class="underline font-semibold" style="color: var(--rl27-accent-text);">Cari Teman Lari (Run Connect)</a>. Jika membutuhkan partner lari berjadwal yang berkomitmen menjaga target pace saat latihan atau race day, Anda dapat booking pacer resmi di halaman ini dengan perlindungan escrow.
                        </p>
                    </details>
                    <details class="py-4 group">
                        <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                            <span>Bagaimana cara cari pacer atau teman lari terdekat di kota saya?</span>
                            <span class="text-rl-accent text-lg">+</span>
                        </summary>
                        <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                            Pilih kota domisili di kolom pencarian atau klik halaman kota pada bagian Area Layanan di atas (seperti Malang, Surabaya, Jakarta, Bekasi, Semarang, Tangerang Selatan, atau Bali) untuk melihat pacer sekaligus rute lari GPX di kota tersebut.
                        </p>
                    </details>
                    <details class="py-4 group">
                        <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                            <span>Bagaimana jika pacer tidak merespons atau membatalkan?</span>
                            <span class="text-rl-accent text-lg">+</span>
                        </summary>
                        <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                            Pacer wajib merespons dalam 24 jam setelah pembayaran. Jika melewati batas waktu atau pacer membatalkan, sistem otomatis mengembalikan dana 100% ke saldo dompet RuangLari Anda.
                        </p>
                    </details>
                    <details class="py-4 group">
                        <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                            <span>Kenapa konsultasi awal melalui Admin RuangLari?</span>
                            <span class="text-rl-accent text-lg">+</span>
                        </summary>
                        <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                            Admin RuangLari membantu mencocokkan ketersediaan pacer dan memastikan seluruh pembayaran tercatat resmi di sistem escrow. Kontak koordinasi langsung terbuka di Booking Saya setelah pesanan diterima pacer.
                        </p>
                    </details>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        5. DARK CLOSING CTA BAND (BECOME A PACER)
    ========================================================== --}}
    <section class="rl27-section rl27-section--ink rl-keep-dark">
        <div class="rl27-container flex flex-col lg:flex-row lg:items-center justify-between gap-8">
            <div class="max-w-2xl">
                <div class="rl27-eyebrow rl27-eyebrow--light">Untuk Pelari Berpengalaman</div>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-white leading-tight" style="font-family: var(--rl27-display);">
                    Konsisten menjaga pace? Buka jasa pacer resmi di RuangLari.
                </h2>
                <p class="mt-3 text-sm text-slate-300 leading-relaxed">
                    Atur tarif dan paket layananmu sendiri, terima pembayaran terlindungi escrow, dan cairkan penghasilan langsung ke rekening setelah race selesai.
                </p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                <a href="{{ route('pacer.register') }}" data-open-pacer-register class="rl27-btn rl27-btn-hero">
                    Daftar Jadi Pacer <span class="rl27-arrow">&rarr;</span>
                </a>
                <a href="{{ route('gpx.index') }}" class="rl27-btn rl27-btn-hero-outline">
                    Database Rute GPX
                </a>
            </div>
        </div>
    </section>

    {{-- Mobile Filter Drawer (Opaque, Adaptive Theme) --}}
    <div id="mobileFilterDrawer" class="hidden fixed inset-0 z-50 rl27-pacer-mobile-drawer" role="dialog" aria-modal="true" aria-label="Filter pacer">
        <div id="mobileFilterBackdrop" class="absolute inset-0 bg-black/75"></div>
        <div class="rl27-pacer-modal-panel absolute inset-x-0 bottom-0 max-h-[88dvh] rounded-b-none p-5 flex flex-col">
            <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-rl-border shrink-0">
                <h3 class="text-base font-bold text-rl-text" style="font-family: var(--rl27-display);">Filter Pacer</h3>
                <button type="button" id="btnCloseMobileFilter" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text cursor-pointer">
                    Tutup
                </button>
            </div>

            <div class="overflow-y-auto flex-1 space-y-4 pr-1">
                <div>
                    <label for="pacerSearchMobile" class="block text-xs font-bold text-rl-text mb-1.5">Cari Nama</label>
                    <input id="pacerSearchMobile"
                           type="search"
                           value="{{ request('search') }}"
                           placeholder="Nama atau panggilan..."
                           class="rl27-tool-field !min-h-[40px] !text-xs">
                </div>

                <div>
                    <span class="block text-xs font-bold text-rl-text mb-2">Kategori Jarak</span>
                    <div class="grid grid-cols-2 gap-2" id="mobileCategoryGroup">
                        @foreach(['all' => 'Semua', '5k' => '5K', '10k' => '10K', 'hm' => 'HM (21K)', 'fm' => 'FM (42K)'] as $dcVal => $dcLabel)
                            <button type="button"
                                    data-distance="{{ $dcVal }}"
                                    class="kp-cat-btn-mobile rl27-pacer-chip {{ $selectedDistance === $dcVal ? 'is-active' : '' }}">
                                {{ $dcLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="pacerCityMobileInput" class="block text-xs font-bold text-rl-text mb-1.5">Kota Domisili</label>
                    <div class="rl27-city-ac" data-city-ac="mobile">
                        <input id="pacerCityMobileInput"
                               type="text"
                               autocomplete="off"
                               role="combobox"
                               aria-expanded="false"
                               aria-autocomplete="list"
                               value="{{ $selectedCityName }}"
                               placeholder="Ketik untuk cari kota..."
                               class="rl27-tool-field !min-h-[40px] !text-xs !pr-8">
                        <button type="button" class="rl27-city-ac-clear hidden" aria-label="Hapus pilihan kota">&times;</button>
                        <div class="rl27-city-ac-list hidden" role="listbox"></div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label for="pacerMaxPriceMobile" class="block text-xs font-bold text-rl-text mb-1.5">Tarif Maksimal</label>
                        <select id="pacerMaxPriceMobile" class="rl27-tool-field !min-h-[40px] !text-xs">
                            <option value="">Semua</option>
                            <option value="250000" @selected($selectedMaxPrice === '250000')>Maks 250rb</option>
                            <option value="500000" @selected($selectedMaxPrice === '500000')>Maks 500rb</option>
                            <option value="1000000" @selected($selectedMaxPrice === '1000000')>Maks 1jt</option>
                            <option value="2500000" @selected($selectedMaxPrice === '2500000')>Maks 2,5jt</option>
                        </select>
                    </div>
                    <div>
                        <label for="pacerMinRatingMobile" class="block text-xs font-bold text-rl-text mb-1.5">Rating Min.</label>
                        <select id="pacerMinRatingMobile" class="rl27-tool-field !min-h-[40px] !text-xs">
                            <option value="">Semua</option>
                            <option value="4" @selected($selectedMinRating === '4')>4.0+</option>
                            <option value="4.5" @selected($selectedMinRating === '4.5')>4.5+</option>
                            <option value="5" @selected($selectedMinRating === '5')>5.0</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="pacerPaceMobile" class="block text-xs font-bold text-rl-text mb-1.5">Pace yang Dibutuhkan</label>
                    <input id="pacerPaceMobile"
                           type="text"
                           value="{{ request('pace') }}"
                           placeholder="Misal: 5:30 (cocokkan range)"
                           class="rl27-tool-field !min-h-[40px] !text-xs font-mono">
                </div>

                <label class="flex items-center gap-2.5 p-3 rounded-md border border-rl-border bg-rl-surface-2 cursor-pointer">
                    <input id="pacerDrinkMobile" type="checkbox" value="1" @checked($selectedDrink) class="rounded">
                    <span class="text-xs font-semibold text-rl-text">Siap Support Drink</span>
                </label>

                <div>
                    <span class="block text-xs font-bold text-rl-text mb-2">Batas Maksimal PB (Opsional)</span>
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach(['pb_5k' => '5K PB', 'pb_10k' => '10K PB', 'pb_hm' => 'Half Marathon', 'pb_fm' => 'Full Marathon'] as $pbKey => $pbLabel)
                            <div>
                                <label for="mobile_{{ $pbKey }}" class="block text-[11px] text-rl-muted mb-1">{{ $pbLabel }}</label>
                                <input id="mobile_{{ $pbKey }}"
                                       data-pb-field="{{ $pbKey }}"
                                       type="text"
                                       value="{{ request($pbKey) }}"
                                       placeholder="00:00:00"
                                       class="kp-pb-input-mobile rl27-tool-field !min-h-[36px] !text-xs font-mono">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="pt-4 mt-4 border-t border-rl-border grid grid-cols-2 gap-2.5 shrink-0">
                <button type="button" id="btnResetMobile" class="rl27-btn rl27-btn-outline !min-h-[42px] !text-xs">
                    Reset
                </button>
                <button type="button" id="btnApplyMobileFilter" class="rl27-btn rl27-btn-primary !min-h-[42px] !text-xs">
                    Terapkan Filter
                </button>
            </div>
        </div>
    </div>

    {{-- Modal: Daftar Jadi Pacer Resmi (RuangLari 2027 Adaptive) --}}
    <div id="pacerRegisterModal"
         class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="pacerRegisterModalTitle">
        <div id="pacerRegisterModalBackdrop" class="absolute inset-0 bg-black/80"></div>
        <div class="relative z-10 w-full max-w-3xl max-h-[92vh] flex flex-col">
            <div class="rl27-pacer-modal-panel shadow-sm flex flex-col overflow-hidden max-h-full">
                <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-rl-border flex items-start justify-between gap-4 shrink-0">
                    <div>
                        <div class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">PENDAFTARAN PACER RESMI</div>
                        <h2 id="pacerRegisterModalTitle" class="text-xl sm:text-2xl font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">
                            Daftar Jadi Pacer &amp; Partner Lari RuangLari
                        </h2>
                        <p class="text-xs text-rl-secondary mt-1">
                            Isi data diri, range pace yang sanggup dijaga, serta tarif awal (fee platform flat 10%).
                        </p>
                    </div>
                    <button id="btnCloseRegisterModal" type="button" aria-label="Tutup modal pendaftaran"
                            class="w-9 h-9 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text flex items-center justify-center cursor-pointer shrink-0">
                        &times;
                    </button>
                </div>

                <div class="p-5 sm:p-6 overflow-y-auto flex-1 overscroll-contain">
                    @include('pacer.partials.register-form', [
                        'cities' => $registerCities ?? $cities,
                        'formId' => 'pacerRegisterModalForm',
                        'isModal' => true,
                    ])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const endpoint = @json(route('pacer.index'));
    const isCityArchive = @json((bool) $archiveCity);
    const gpxBaseUrl = @json(route('gpx.index'));
    const storageBase = @json(asset('storage'));
    const defaultMale = @json(asset('images/default-male.svg'));
    const defaultFemale = @json(asset('images/default-female.svg'));
    const citiesData = @json($citiesJson);

    const progressBar = document.getElementById('rl27PacerProgress');
    if (progressBar) {
        window.addEventListener('scroll', function () {
            const doc = document.documentElement;
            const max = doc.scrollHeight - doc.clientHeight;
            progressBar.style.width = max > 0 ? ((doc.scrollTop / max) * 100) + '%' : '0%';
        }, { passive: true });
    }

    const state = {
        search: @json((string) request('search', '')),
        city_id: @json($selectedCity),
        distance_code: @json($selectedDistance),
        max_price: @json($selectedMaxPrice),
        min_rating: @json($selectedMinRating),
        drink_support: @json($selectedDrink ? '1' : ''),
        pace: @json((string) request('pace', '')),
        pb_5k: @json((string) request('pb_5k', '')),
        pb_10k: @json((string) request('pb_10k', '')),
        pb_hm: @json((string) request('pb_hm', '')),
        pb_fm: @json((string) request('pb_fm', '')),
        sort: @json((string) $activeSort),
        user_lat: @json((string) request('user_lat', '')),
        user_lng: @json((string) request('user_lng', '')),
    };

    const pacerGrid = document.getElementById('pacerGrid');
    const pacerSkeleton = document.getElementById('pacerSkeleton');
    const emptyState = document.getElementById('pacerEmptyState');
    const countLabel = document.getElementById('pacerResultCount');
    const loadingNote = document.getElementById('pacerLoadingNote');
    const btnResetDesktop = document.getElementById('btnResetDesktop');
    const btnResetToolbar = document.getElementById('btnResetToolbar');
    const mobileBadge = document.getElementById('mobileFilterBadge');
    const detectedCityLabel = document.getElementById('pacerDetectedCityLabel');
    const btnDetectLocation = document.getElementById('btnDetectLocation');
    const sortSelect = document.getElementById('pacerSortSelect');

    const drawer = document.getElementById('mobileFilterDrawer');
    const btnOpenDrawer = document.getElementById('btnOpenMobileFilter');
    const btnCloseDrawer = document.getElementById('btnCloseMobileFilter');
    const drawerBackdrop = document.getElementById('mobileFilterBackdrop');
    const btnApplyMobile = document.getElementById('btnApplyMobileFilter');

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

    function resolveAvatar(pacer) {
        const avatar = pacer && pacer.user ? pacer.user.avatar : null;
        if (avatar) {
            if (avatar.startsWith('http')) return avatar;
            if (avatar.startsWith('/storage')) return avatar;
            return storageBase + '/' + avatar.replace(/^\/+/, '');
        }
        return (pacer && pacer.user && pacer.user.gender === 'female') ? defaultFemale : defaultMale;
    }

    function getCityNameById(cityId) {
        if (!cityId) return '';
        const match = citiesData.find(c => String(c.id) === String(cityId));
        return match ? match.name : '';
    }

    function activeFilterCount() {
        let count = 0;
        if (state.search) count++;
        if (state.city_id) count++;
        if (state.distance_code && state.distance_code !== 'all') count++;
        if (state.max_price) count++;
        if (state.min_rating) count++;
        if (state.drink_support === '1') count++;
        if (state.pace) count++;
        ['pb_5k', 'pb_10k', 'pb_hm', 'pb_fm'].forEach(k => { if (state[k]) count++; });
        return count;
    }

    // --- Searchable Autocomplete City Component ---
    const cityAcInstances = [];
    document.querySelectorAll('.rl27-city-ac').forEach(function (root) {
        const input = root.querySelector('input[type="text"]');
        const clearBtn = root.querySelector('.rl27-city-ac-clear');
        const list = root.querySelector('.rl27-city-ac-list');
        let focusedIndex = -1;

        function renderOptions(queryText) {
            const q = String(queryText || '').trim().toLowerCase();
            const filtered = q === ''
                ? citiesData
                : citiesData.filter(c => c.name.toLowerCase().includes(q));

            let html = `<button type="button" role="option" data-city-id="" data-city-name="" class="rl27-city-ac-item ${state.city_id === '' ? 'is-selected' : ''}"><span>Semua Kota</span><span class="rl27-city-ac-count">ALL</span></button>`;
            if (filtered.length === 0) {
                html += `<div class="px-3 py-2 text-xs text-rl-muted">Kota tidak ditemukan</div>`;
            } else {
                html += filtered.map(function (c) {
                    const sel = String(state.city_id) === String(c.id) ? 'is-selected' : '';
                    return `<button type="button" role="option" data-city-id="${escapeHtml(c.id)}" data-city-name="${escapeHtml(c.name)}" class="rl27-city-ac-item ${sel}"><span class="truncate">${escapeHtml(c.name)}</span><span class="rl27-city-ac-count">${c.count} pacer</span></button>`;
                }).join('');
            }
            list.innerHTML = html;
            focusedIndex = -1;

            list.querySelectorAll('.rl27-city-ac-item').forEach(function (btn) {
                btn.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    selectCity(btn.getAttribute('data-city-id') || '');
                    closeList();
                });
            });
        }

        function openList() {
            renderOptions(input.value);
            list.classList.remove('hidden');
            input.setAttribute('aria-expanded', 'true');
        }

        function closeList() {
            list.classList.add('hidden');
            input.setAttribute('aria-expanded', 'false');
            const currentName = getCityNameById(state.city_id);
            if (input.value.trim() !== currentName) {
                input.value = currentName;
            }
        }

        function syncClearBtn() {
            if (clearBtn) {
                clearBtn.classList.toggle('hidden', !state.city_id && input.value.trim() === '');
            }
        }

        input.addEventListener('focus', function () {
            openList();
        });
        input.addEventListener('input', function () {
            if (input.value.trim() === '' && state.city_id !== '') {
                state.city_id = '';
                fetchPacers();
            }
            renderOptions(input.value);
            list.classList.remove('hidden');
            syncClearBtn();
        });
        input.addEventListener('keydown', function (e) {
            const items = Array.prototype.slice.call(list.querySelectorAll('.rl27-city-ac-item'));
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (list.classList.contains('hidden')) openList();
                focusedIndex = Math.min(items.length - 1, focusedIndex + 1);
                items.forEach((it, idx) => it.classList.toggle('is-focused', idx === focusedIndex));
                if (items[focusedIndex]) items[focusedIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                focusedIndex = Math.max(0, focusedIndex - 1);
                items.forEach((it, idx) => it.classList.toggle('is-focused', idx === focusedIndex));
                if (items[focusedIndex]) items[focusedIndex].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                if (!list.classList.contains('hidden')) {
                    e.preventDefault();
                    const pick = items[focusedIndex >= 0 ? focusedIndex : (input.value.trim() !== '' && items.length > 1 ? 1 : 0)];
                    if (pick) {
                        selectCity(pick.getAttribute('data-city-id') || '');
                        closeList();
                    }
                }
            } else if (e.key === 'Escape') {
                closeList();
                input.blur();
            }
        });
        input.addEventListener('blur', function () {
            setTimeout(closeList, 140);
        });
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                selectCity('');
                input.focus();
            });
        }

        cityAcInstances.push({
            sync: function () {
                input.value = getCityNameById(state.city_id);
                syncClearBtn();
            }
        });
    });

    function selectCity(cityId) {
        state.city_id = String(cityId || '');
        fetchPacers();
    }

    function syncInputs() {
        ['pacerSearchQuick', 'pacerSearchDesktop', 'pacerSearchMobile'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = state.search;
        });
        cityAcInstances.forEach(inst => inst.sync());
        ['pacerPaceDesktop', 'pacerPaceMobile'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = state.pace;
        });
        ['pacerMaxPriceDesktop', 'pacerMaxPriceMobile'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = state.max_price;
        });
        ['pacerMinRatingDesktop', 'pacerMinRatingMobile'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = state.min_rating;
        });
        ['pacerDrinkDesktop', 'pacerDrinkMobile'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.checked = state.drink_support === '1';
        });
        if (sortSelect) sortSelect.value = state.sort;

        ['pb_5k', 'pb_10k', 'pb_hm', 'pb_fm'].forEach(function (k) {
            const dEl = document.getElementById('desktop_' + k);
            const mEl = document.getElementById('mobile_' + k);
            if (dEl) dEl.value = state[k];
            if (mEl) mEl.value = state[k];
        });

        document.querySelectorAll('.kp-cat-btn, .kp-cat-btn-mobile').forEach(function (btn) {
            const active = btn.getAttribute('data-distance') === state.distance_code;
            btn.classList.toggle('is-active', active);
        });

        const cnt = activeFilterCount();
        if (btnResetDesktop) btnResetDesktop.classList.toggle('hidden', cnt === 0);
        if (btnResetToolbar) btnResetToolbar.classList.toggle('hidden', cnt === 0);
        if (mobileBadge) {
            mobileBadge.textContent = String(cnt);
            mobileBadge.classList.toggle('hidden', cnt === 0);
        }
    }

    function renderGpxRoutes(routes, cityLabel) {
        const label = cityLabel || 'Indonesia';
        ['gpxCityBadgeDesktop', 'gpxCityBadgeMobile'].forEach(id => {
            const badge = document.getElementById(id);
            if (badge) badge.textContent = label;
        });
        const exploreHref = cityLabel ? `${gpxBaseUrl}?city=${encodeURIComponent(cityLabel)}` : gpxBaseUrl;
        ['gpxExploreLinkDesktop', 'gpxExploreLinkMobile'].forEach(id => {
            const link = document.getElementById(id);
            if (link) link.href = exploreHref;
        });

        const html = (!routes || !routes.length)
            ? `<p class="text-xs text-rl-muted">Belum ada rute GPX publik di area ini.</p>`
            : routes.map(function (g) {
                const dist = g.distance_km !== null && g.distance_km !== undefined ? `${g.distance_km} km` : '-';
                const elev = g.elevation_gain_m !== null && g.elevation_gain_m !== undefined ? `+${g.elevation_gain_m} m` : '';
                return `
                    <a href="${escapeHtml(g.url)}" class="rl27-gpx-mini-item">
                        <div class="flex items-center justify-between gap-2 text-[10px] rl27-mono text-rl-muted">
                            <span>${escapeHtml(g.route_type_label || 'Road')}</span>
                            <span class="truncate">${escapeHtml(g.city || label)}</span>
                        </div>
                        <div class="text-xs font-bold text-rl-text mt-1 leading-snug" style="font-family: var(--rl27-display);">
                            ${escapeHtml(g.title)}
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2 text-[11px] font-mono tabular-nums text-rl-secondary">
                            <span>${escapeHtml(dist)}</span>
                            <span>${escapeHtml(elev)}</span>
                        </div>
                    </a>
                `;
            }).join('');

        ['gpxListDesktop', 'gpxListMobile'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.innerHTML = html;
        });
    }

    function renderGrid(pacers) {
        if (!pacerGrid || !emptyState) return;
        if (countLabel) countLabel.textContent = String(pacers.length);

        if (!pacers.length) {
            pacerGrid.innerHTML = '';
            pacerGrid.classList.add('hidden');
            emptyState.classList.remove('hidden');
            return;
        }

        emptyState.classList.add('hidden');
        pacerGrid.classList.remove('hidden');

        pacerGrid.innerHTML = pacers.map(function (p) {
            const name = escapeHtml(p.user && p.user.name ? p.user.name : 'Pacer');
            const slug = encodeURIComponent(p.seo_slug || '');
            const city = escapeHtml(p.user && p.user.city && p.user.city.name ? p.user.city.name : 'Indonesia');
            const distText = (p.distance_km !== null && p.distance_km !== undefined)
                ? (Number(p.distance_km) <= 5 ? ' &middot; Sekitar kamu' : ` &middot; ${Math.round(Number(p.distance_km))} km`)
                : '';
            const category = escapeHtml(p.category || 'Road Run');
            const pace = escapeHtml(p.pace_range || p.pace || '-');
            const races = parseInt(p.total_races || 0, 10);
            const verified = !!(p.verified || p.status === 'active');
            const nickname = p.nickname ? `<div class="text-xs text-rl-secondary mt-0.5 truncate">"${escapeHtml(p.nickname)}"</div>` : '';
            const avatar = escapeHtml(resolveAvatar(p));
            const drinkBadge = p.drink_support_agreed_at
                ? `<span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">Support Drink</span>`
                : '';
            const reviewCount = parseInt(p.reviews_count || 0, 10);
            const ratingHtml = (p.avg_rating && reviewCount > 0)
                ? `<span class="font-mono font-bold shrink-0" style="color: var(--rl27-accent-text);">${Number(p.avg_rating).toFixed(1)}/5 (${reviewCount})</span>`
                : '';
            const activeRates = Array.isArray(p.active_rates) ? p.active_rates : [];
            const minPrice = activeRates.length ? Math.min.apply(null, activeRates.map(r => Math.round(Number(r.price || 0)))) : null;
            const priceText = minPrice ? ('Rp ' + minPrice.toLocaleString('id-ID')) : 'Mulai Rp 100.000';

            return `
                <article class="rl27-pacer-card">
                    <div>
                        <a href="/pacer/${slug}" class="rl27-pacer-media">
                            <img src="${avatar}" alt="Pacer ${name}" loading="lazy" onerror="this.onerror=null; this.src='${defaultMale}';">
                            <span class="rl27-pacer-media-badge ${verified ? 'rl27-pacer-media-badge--verified' : 'rl27-pacer-media-badge--standard'}">
                                ${verified ? 'Verified' : 'Pacer'}
                            </span>
                            <span class="rl27-pacer-media-pace">
                                <span>RANGE</span>
                                <strong>${pace}</strong>
                            </span>
                        </a>
                        <div class="p-5 pb-3">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                                <span class="rl27-tag-status">${category}</span>
                                ${drinkBadge}
                            </div>
                            <h3 class="text-lg font-bold text-rl-text leading-snug truncate" style="font-family: var(--rl27-display);">
                                <a href="/pacer/${slug}" class="hover:underline">${name}</a>
                            </h3>
                            ${nickname}
                            <div class="flex items-center justify-between gap-2 text-xs text-rl-muted mt-2">
                                <span class="truncate">${city}${distText}</span>
                                ${ratingHtml}
                            </div>
                            <div class="mt-4 pt-3.5 border-t border-rl-border grid grid-cols-2 gap-3 text-xs">
                                <div>
                                    <div class="rl27-mono text-[10px] text-rl-muted">Pengalaman</div>
                                    <div class="font-mono font-bold text-rl-text mt-0.5 tabular-nums">${races} Race</div>
                                </div>
                                <div class="text-right">
                                    <div class="rl27-mono text-[10px] text-rl-muted">Tarif Mulai</div>
                                    <div class="font-mono font-bold text-rl-text mt-0.5 tabular-nums">${priceText}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="px-5 pb-5 pt-2">
                        <a href="/pacer/${slug}" class="rl27-btn rl27-btn-outline w-full !min-h-[42px] !text-xs">
                            Lihat Profil &amp; Booking <span class="rl27-arrow">&rarr;</span>
                        </a>
                    </div>
                </article>
            `;
        }).join('');
    }

    let fetchTimer = null;
    async function fetchPacers(options) {
        const silentSkeleton = options && options.silentSkeleton;
        syncInputs();
        if (loadingNote) loadingNote.classList.remove('hidden');
        if (!silentSkeleton && pacerSkeleton && pacerGrid && emptyState) {
            pacerGrid.classList.add('hidden');
            emptyState.classList.add('hidden');
            pacerSkeleton.classList.remove('hidden');
        }

        const params = new URLSearchParams();
        Object.keys(state).forEach(function (k) {
            if (state[k] && !(k === 'distance_code' && state[k] === 'all') && !(k === 'sort' && state[k] === 'nearest')) {
                params.append(k, state[k]);
            }
        });

        const qs = params.toString();
        const url = qs ? `${endpoint}?${qs}` : endpoint;

        try {
            const res = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (res.ok) {
                const data = await res.json();
                renderGrid(data.pacers || []);
                if (Array.isArray(data.gpx_routes)) {
                    renderGpxRoutes(data.gpx_routes, data.gpx_city_label || (data.detected_city ? data.detected_city.name : 'Indonesia'));
                }
                if (detectedCityLabel) {
                    const activeCityName = getCityNameById(state.city_id);
                    if (activeCityName) {
                        detectedCityLabel.textContent = activeCityName;
                    } else if (data.detected_city && data.detected_city.name) {
                        detectedCityLabel.textContent = data.detected_city.name;
                    } else {
                        detectedCityLabel.textContent = 'Semua Indonesia';
                    }
                }
                // Keep URL clean without exposing raw GPS coords unless filtered
                const cleanParams = new URLSearchParams(params);
                cleanParams.delete('user_lat');
                cleanParams.delete('user_lng');
                const cleanQs = cleanParams.toString();
                window.history.replaceState({}, '', cleanQs ? `${endpoint}?${cleanQs}` : endpoint);
            }
        } catch (err) {
            console.error('Error loading pacers:', err);
        } finally {
            if (pacerSkeleton) pacerSkeleton.classList.add('hidden');
            if (loadingNote) loadingNote.classList.add('hidden');
        }
    }

    function scheduleFetch() {
        clearTimeout(fetchTimer);
        fetchTimer = setTimeout(function () { fetchPacers(); }, 300);
    }

    function resetAllFilters() {
        state.search = '';
        state.city_id = '';
        state.distance_code = 'all';
        state.max_price = '';
        state.min_rating = '';
        state.drink_support = '';
        state.pace = '';
        state.pb_5k = '';
        state.pb_10k = '';
        state.pb_hm = '';
        state.pb_fm = '';
        state.sort = 'nearest';
        fetchPacers();
    }

    // --- Default Geolocation Auto-Detection for Sort by Location + Cari Rute ---
    const GEO_CACHE_KEY = 'rl_pacer_geo_v1';
    function applyGeoCoords(lat, lng, silent) {
        state.user_lat = Number(lat).toFixed(5);
        state.user_lng = Number(lng).toFixed(5);
        state.sort = 'nearest';
        try {
            sessionStorage.setItem(GEO_CACHE_KEY, JSON.stringify({
                lat: state.user_lat,
                lng: state.user_lng,
                ts: Date.now()
            }));
        } catch (e) {}
        fetchPacers({ silentSkeleton: !!silent });
    }

    function requestBrowserLocation(manualTrigger) {
        if (!navigator.geolocation) {
            if (detectedCityLabel && detectedCityLabel.textContent === 'Mendeteksi lokasi...') {
                detectedCityLabel.textContent = 'Semua Indonesia';
            }
            return;
        }
        if (manualTrigger && detectedCityLabel) {
            detectedCityLabel.textContent = 'Mendeteksi lokasi...';
        }
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                applyGeoCoords(pos.coords.latitude, pos.coords.longitude, !manualTrigger);
            },
            function () {
                if (detectedCityLabel && detectedCityLabel.textContent === 'Mendeteksi lokasi...') {
                    detectedCityLabel.textContent = getCityNameById(state.city_id) || 'Semua Indonesia';
                }
            },
            { enableHighAccuracy: false, timeout: 6000, maximumAge: 600000 }
        );
    }

    if (btnDetectLocation) {
        btnDetectLocation.addEventListener('click', function () {
            requestBrowserLocation(true);
        });
    }

    // Auto-detect on initial load only on main /pacers (not city landing pages so canonical stays intact)
    if (!isCityArchive && !state.user_lat && !state.user_lng) {
        let usedCache = false;
        try {
            const raw = sessionStorage.getItem(GEO_CACHE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && parsed.lat && parsed.lng && (Date.now() - Number(parsed.ts || 0)) < 900000) {
                    usedCache = true;
                    applyGeoCoords(parsed.lat, parsed.lng, true);
                }
            }
        } catch (e) {}
        if (!usedCache) {
            requestBrowserLocation(false);
        }
    }

    ['pacerSearchQuick', 'pacerSearchDesktop', 'pacerSearchMobile'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', function () {
                state.search = el.value;
                scheduleFetch();
            });
        }
    });

    const btnQuickSubmit = document.getElementById('btnQuickSearchSubmit');
    if (btnQuickSubmit) {
        btnQuickSubmit.addEventListener('click', function () {
            fetchPacers();
            const target = document.getElementById('daftar-pacer');
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            state.sort = sortSelect.value || 'nearest';
            fetchPacers();
        });
    }

    document.querySelectorAll('.kp-cat-btn, .kp-cat-btn-mobile').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.distance_code = btn.getAttribute('data-distance') || 'all';
            fetchPacers();
        });
    });

    ['pacerMaxPriceDesktop', 'pacerMaxPriceMobile'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', function () {
                state.max_price = el.value;
                fetchPacers();
            });
        }
    });

    ['pacerMinRatingDesktop', 'pacerMinRatingMobile'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', function () {
                state.min_rating = el.value;
                fetchPacers();
            });
        }
    });

    ['pacerDrinkDesktop', 'pacerDrinkMobile'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', function () {
                state.drink_support = el.checked ? '1' : '';
                fetchPacers();
            });
        }
    });

    ['pacerPaceDesktop', 'pacerPaceMobile'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', function () {
                state.pace = el.value;
                scheduleFetch();
            });
        }
    });

    document.querySelectorAll('.kp-pb-input, .kp-pb-input-mobile').forEach(function (el) {
        el.addEventListener('input', function () {
            const key = el.getAttribute('data-pb-field');
            if (key) {
                state[key] = el.value;
                scheduleFetch();
            }
        });
    });

    ['btnResetDesktop', 'btnResetToolbar', 'btnResetMobile', 'btnResetEmpty'].forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('click', resetAllFilters);
    });

    function setDrawer(open) {
        if (!drawer) return;
        drawer.classList.toggle('hidden', !open);
        document.body.style.overflow = open ? 'hidden' : '';
    }
    if (btnOpenDrawer) btnOpenDrawer.addEventListener('click', () => setDrawer(true));
    if (btnCloseDrawer) btnCloseDrawer.addEventListener('click', () => setDrawer(false));
    if (drawerBackdrop) drawerBackdrop.addEventListener('click', () => setDrawer(false));
    if (btnApplyMobile) btnApplyMobile.addEventListener('click', () => setDrawer(false));

    // --- Modal Daftar Jadi Pacer Resmi ---
    const regModal = document.getElementById('pacerRegisterModal');
    const regBackdrop = document.getElementById('pacerRegisterModalBackdrop');
    const btnCloseRegModal = document.getElementById('btnCloseRegisterModal');

    function setRegisterModal(open) {
        if (!regModal) return;
        regModal.classList.toggle('hidden', !open);
        document.body.style.overflow = open ? 'hidden' : '';
    }

    document.querySelectorAll('[data-open-pacer-register]').forEach(function (trigger) {
        trigger.addEventListener('click', function (e) {
            if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;
            e.preventDefault();
            setRegisterModal(true);
        });
    });

    if (btnCloseRegModal) btnCloseRegModal.addEventListener('click', () => setRegisterModal(false));
    if (regBackdrop) regBackdrop.addEventListener('click', () => setRegisterModal(false));
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && regModal && !regModal.classList.contains('hidden')) {
            setRegisterModal(false);
        }
    });

    const urlParamsInit = new URLSearchParams(window.location.search);
    if (urlParamsInit.get('register') === '1') {
        setRegisterModal(true);
    }

    syncInputs();
});
</script>
@endpush
