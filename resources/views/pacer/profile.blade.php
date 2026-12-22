@extends('layouts.pacerhub', [
    'skipHeavyAssets' => true,
    'skipLoader' => true,
    'supportsLightTheme' => true,
])

@php
    $pacerDisplayName = $pacer->user->name ?? 'Pacer RuangLari';
    $pacerNickname = trim((string) ($pacer->nickname ?? ''));
    $pacerName = $pacerNickname !== '' ? $pacerDisplayName . ' (' . $pacerNickname . ')' : $pacerDisplayName;
    $pacerCity = $pacer->user->city ? $pacer->user->city->name : '';
    $highlightPbLabel = 'Personal Best';
    $highlightPbValue = '-';

    if ($pacer->user) {
        if ($pacer->category === '5K' && $pacer->user->pb_5k) {
            $highlightPbLabel = '5K PB';
            $highlightPbValue = $pacer->user->pb_5k;
        } elseif ($pacer->category === '10K' && $pacer->user->pb_10k) {
            $highlightPbLabel = '10K PB';
            $highlightPbValue = $pacer->user->pb_10k;
        } elseif ($pacer->category === 'HM (21K)' && $pacer->user->pb_hm) {
            $highlightPbLabel = 'HM PB';
            $highlightPbValue = $pacer->user->pb_hm;
        } elseif ($pacer->category === 'FM (42K)' && $pacer->user->pb_fm) {
            $highlightPbLabel = 'FM PB';
            $highlightPbValue = $pacer->user->pb_fm;
        } else {
            foreach (['FM PB' => $pacer->user->pb_fm, 'HM PB' => $pacer->user->pb_hm, '10K PB' => $pacer->user->pb_10k, '5K PB' => $pacer->user->pb_5k] as $lbl => $val) {
                if ($val) {
                    $highlightPbLabel = $lbl;
                    $highlightPbValue = $val;
                    break;
                }
            }
        }
    }

    $avatarUrl = $pacer->user && $pacer->user->avatar
        ? (str_starts_with($pacer->user->avatar, 'http')
            ? $pacer->user->avatar
            : (str_starts_with($pacer->user->avatar, '/storage')
                ? asset(ltrim($pacer->user->avatar, '/'))
                : asset('storage/' . ltrim($pacer->user->avatar, '/'))))
        : ($pacer->user && $pacer->user->gender === 'female'
            ? asset('images/default-female.svg')
            : asset('images/default-male.svg'));

    $bannerUrl = $pacer->user && $pacer->user->banner
        ? asset('storage/' . ltrim($pacer->user->banner, '/'))
        : asset('images/hero/jadwal-lari.webp');

    $canonicalUrl = route('pacer.show', $pacer->seo_slug);
    $sanitizedBio = $sanitizedBio ?? \App\Models\Pacer::sanitizePublicText($pacer->bio);
    $adminWhatsapp = $adminWhatsapp ?? \App\Models\Pacer::adminWhatsappNumber();
    $adminWaMessage = 'Halo Admin RuangLari, saya ingin konsultasi & booking Pacer '
        . $pacerName . ' (' . ($pacer->category ?: 'Road Run') . ', Pace ' . ($pacer->pace ?: '-') . ')'
        . ($pacerCity ? ' - ' . $pacerCity : '') . '. Link profil: ' . $canonicalUrl;
    $adminWaUrl = 'https://wa.me/' . $adminWhatsapp . '?text=' . urlencode($adminWaMessage);

    $pacerCitySeoUrl = ($pacer->user && $pacer->user->city && $pacer->user->city->seourl)
        ? route('pacer.city', $pacer->user->city->seourl)
        : ($pacerCity ? route('pacer.index', ['city' => $pacerCity]) : route('pacer.index'));

    $seoTitle = $pacerName . ' — Pacer & Partner Lari ' . $pacer->category . ' (Range ' . $pacer->pace_range . ')' . ($pacerCity ? ' di ' . $pacerCity : '') . ' | RuangLari';
    $seoDescription = 'Cari teman lari atau sewa partner lari ' . $pacerName . ($pacer->verified ? ' (Verified Pacer)' : '') . ' untuk kategori ' . $pacer->category . ' dengan range pace sanggup ' . $pacer->pace_range
        . ($pacerCity ? ' di ' . $pacerCity : ' di Indonesia') . '. Pengalaman ' . ($pacer->total_races ?? 0) . ' race resmi, booking aman via escrow RuangLari.'
        . ($sanitizedBio ? ' ' . \Illuminate\Support\Str::limit(strip_tags($sanitizedBio), 80) : '');
    $seoKeywords = implode(', ', array_filter([
        'cari pacer',
        'pacer indonesia',
        'partner lari',
        'cari teman lari',
        'pacer ' . $pacer->category,
        $pacer->user ? $pacer->user->name : null,
        $pacer->nickname ?: null,
        $pacerCity ? 'teman lari ' . $pacerCity : null,
        $pacerCity ? 'pacer ' . $pacerCity : null,
        'RuangLari',
    ]));

    $knowsAbout = array_values(array_filter(array_merge(
        [$pacer->category, 'Running Pacer', 'Race Strategy'],
        is_array($pacer->tags) ? $pacer->tags : []
    )));

    $isPacerActive = $pacer->isActive();
    $activeRates = $activeRates ?? collect();
    $globalAddons = $globalAddons ?? collect();
    $hasConfiguredAddons = (bool) ($hasConfiguredAddons ?? false);
    $reviews = $reviews ?? collect();
    $fallbackPrice = (int) ($fallbackPrice ?? \App\Models\PacerRate::MIN_PRICE);
    $presetAddons = $presetAddons ?? \App\Models\PacerAddon::SYSTEM_PRESETS;
    $startingPrice = $activeRates->isNotEmpty()
        ? (int) round((float) $activeRates->min('price'))
        : $fallbackPrice;
    $maxPriceVal = $activeRates->isNotEmpty()
        ? (int) round((float) $activeRates->max('price'))
        : $fallbackPrice;
    $reviewCount = $reviews->count();
    $avgRating = $pacer->avg_rating ? (float) $pacer->avg_rating : null;

    $ratesPayload = $activeRates->map(function ($rate) use ($globalAddons) {
        $mergedAddons = $rate->activeAddons->concat($globalAddons)->unique('id')->values();
        return [
            'id' => $rate->id,
            'label' => $rate->label,
            'pricing_type' => $rate->pricing_type,
            'distance_code' => $rate->distance_code,
            'duration_minutes' => $rate->duration_minutes,
            'price' => (int) round((float) $rate->price),
            'notes' => \App\Models\Pacer::sanitizePublicText($rate->notes),
            'addons' => $mergedAddons->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'unit_label' => $a->unitLabel(),
                'price' => (int) round((float) $a->price),
                'description' => \App\Models\Pacer::sanitizePublicText($a->description ?? ''),
            ])->values()->all(),
        ];
    })->values()->all();
@endphp

@section('title', $seoTitle)
@section('meta_title', $seoTitle)
@section('meta_description', $seoDescription)
@section('meta_keywords', $seoKeywords)
@section('canonical_url', $canonicalUrl)
@section('og_image', $avatarUrl)

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@push('structured_data')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@graph": [
    {
      "@@type": "BreadcrumbList",
      "itemListElement": [
        {
          "@@type": "ListItem",
          "position": 1,
          "name": "Beranda",
          "item": "{{ url('/') }}"
        },
        {
          "@@type": "ListItem",
          "position": 2,
          "name": "Cari Pacer & Partner Lari",
          "item": "{{ route('pacer.index') }}"
        },
        @if($pacerCity)
        {
          "@@type": "ListItem",
          "position": 3,
          "name": @json('Pacer ' . $pacerCity),
          "item": @json($pacerCitySeoUrl)
        },
        {
          "@@type": "ListItem",
          "position": 4,
          "name": @json($pacerName),
          "item": @json($canonicalUrl)
        }
        @else
        {
          "@@type": "ListItem",
          "position": 3,
          "name": @json($pacerName),
          "item": @json($canonicalUrl)
        }
        @endif
      ]
    },
    {
      "@@type": "Person",
      "name": @json($pacer->user->name),
      @if($pacer->nickname)
      "alternateName": @json($pacer->nickname),
      @endif
      "description": @json($seoDescription),
      "url": @json($canonicalUrl),
      "image": @json($avatarUrl),
      "jobTitle": @json('Pacer Lari ' . $pacer->category),
      @if($pacerCity)
      "homeLocation": {
        "@@type": "Place",
        "name": @json($pacerCity)
      },
      @endif
      "knowsAbout": @json($knowsAbout)
    },
    {
      "@@type": "Service",
      "name": @json('Jasa Pacer ' . $pacer->category . ' - ' . $pacerName),
      "serviceType": "Running Pacer",
      "description": @json($seoDescription),
      "url": @json($canonicalUrl),
      "provider": {
        "@@type": "Person",
        "name": @json($pacer->user->name)
      }@if($pacerCity),
      "areaServed": {
        "@@type": "City",
        "name": @json($pacerCity)
      }@endif,
      "offers": {
        "@@type": "{{ $activeRates->count() > 1 ? 'AggregateOffer' : 'Offer' }}",
        "priceCurrency": "IDR",
        @if($activeRates->count() > 1)
        "lowPrice": "{{ $startingPrice }}",
        "highPrice": "{{ $maxPriceVal }}",
        "offerCount": "{{ $activeRates->count() }}",
        @else
        "price": "{{ $startingPrice }}",
        @endif
        "availability": "{{ $isPacerActive ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}"
      }@if($avgRating && $reviewCount > 0),
      "aggregateRating": {
        "@@type": "AggregateRating",
        "ratingValue": "{{ number_format($avgRating, 1, '.', '') }}",
        "reviewCount": "{{ $reviewCount }}",
        "bestRating": "5",
        "worstRating": "1"
      }@endif
    }
  ]
}
</script>
@endpush

@section('content')
<div class="rl27-page min-h-screen pt-0 pb-24 md:pb-0">
    {{-- =========================================================
        1. DARK EDITORIAL PACER PROFILE HERO
    ========================================================== --}}
    <header class="rl27-detail-hero rl-keep-dark">
        <div class="rl27-hero-photo" aria-hidden="true">
            <img src="{{ $bannerUrl }}" alt="Banner {{ $pacerName }}" fetchpriority="high" width="1600" height="900" onerror="this.onerror=null; this.style.display='none';">
        </div>

        <div class="rl27-container space-y-7">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[11px] rl27-mono text-slate-300">
                <a href="{{ url('/') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Beranda</a>
                <span>/</span>
                <a href="{{ route('pacer.index') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Direktori Pacer</a>
                @if($pacerCity)
                    <span>/</span>
                    <a href="{{ $pacerCitySeoUrl }}" class="hover:underline text-slate-200">Pacer {{ $pacerCity }}</a>
                @endif
                <span>/</span>
                <span class="text-white truncate max-w-[200px] sm:max-w-xs">{{ $pacerName }}</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="flex flex-col sm:flex-row sm:items-center gap-5 min-w-0">
                    <button type="button"
                            id="btnPacerAvatarLightbox"
                            data-avatar-lightbox-src="{{ $avatarUrl }}"
                            aria-label="Perbesar foto profil {{ $pacerName }}"
                            class="group w-28 sm:w-32 aspect-[4/5] rounded-lg overflow-hidden border-2 border-slate-700 hover:border-lime-400 bg-slate-900 shrink-0 cursor-pointer focus:outline-none focus:ring-2 focus:ring-lime-400 transition">
                        <img src="{{ $avatarUrl }}"
                             alt="{{ $pacerName }}"
                             class="w-full h-full object-cover object-top group-hover:opacity-90 transition"
                             style="object-position: 50% 15%;"
                             loading="eager"
                             decoding="async"
                             onerror="this.onerror=null; this.src='{{ asset('images/default-male.svg') }}';">
                    </button>

                    <div class="min-w-0">
                        <h1 class="font-bold text-white break-words" style="font-family: var(--rl27-display); font-size: clamp(28px, 4.4vw, 54px); line-height: .96; letter-spacing: -.04em;">
                            {{ $pacerDisplayName }}
                        </h1>
                        @if($pacerNickname !== '')
                            <p class="mt-1.5 text-sm sm:text-base font-medium text-slate-300 tracking-tight">
                                {{ $pacerNickname }}
                            </p>
                        @endif

                        <div class="mt-3 flex flex-wrap items-center gap-2 text-[11px] rl27-mono">
                            @if($isPacerActive)
                                <span class="px-2.5 py-1 rounded font-bold" style="background: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                                    Terverifikasi
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded bg-amber-950 text-amber-200 border border-amber-800 font-bold">
                                    Menunggu Verifikasi
                                </span>
                            @endif
                            <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-700 text-white">
                                {{ $pacer->category ?: 'Road Run' }}
                            </span>
                            @if($pacer->drink_support_agreed_at)
                                <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-700 text-slate-200">
                                    Support Drink
                                </span>
                            @endif
                            @if($avgRating && $reviewCount > 0)
                                <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-700 font-bold" style="color: var(--rl27-hero-accent);">
                                    Rating {{ number_format($avgRating, 1) }}/5 ({{ $reviewCount }})
                                </span>
                            @endif
                            @if($pacerCity)
                                <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-700 text-slate-200">
                                    {{ $pacerCity }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if($isPacerActive)
                        <button id="btnHirePacerTop" type="button" class="rl27-btn rl27-btn-hero !min-h-[44px]">
                            Sewa Pacer <span class="rl27-arrow">&rarr;</span>
                        </button>
                    @else
                        <button type="button" disabled class="rl27-btn rl27-btn-hero-outline !min-h-[44px] opacity-60 cursor-not-allowed">
                            Belum Menerima Booking
                        </button>
                    @endif
                    <a href="{{ $adminWaUrl }}" target="_blank" rel="noopener noreferrer" class="rl27-btn rl27-btn-hero-outline !min-h-[44px]">
                        Chat Admin (WA)
                    </a>
                    <button id="btnShareProfile" type="button" class="rl27-btn rl27-btn-hero-outline !min-h-[44px] !px-4">
                        Bagikan
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 border-t border-slate-700/80 pt-5 max-w-4xl">
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Range Pace Sanggup</div>
                    <div class="text-lg sm:text-xl font-mono tabular-nums font-bold mt-1" style="color: var(--rl27-hero-accent);">{{ $pacer->pace_range }} <span class="text-xs font-normal text-slate-400">/km</span></div>
                </div>
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Pengalaman Race</div>
                    <div class="text-lg sm:text-xl font-mono tabular-nums font-bold text-white mt-1">{{ $pacer->total_races ?? 0 }} Race</div>
                </div>
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">{{ $highlightPbLabel }}</div>
                    <div class="text-lg sm:text-xl font-mono tabular-nums font-bold text-white mt-1">{{ $highlightPbValue }}</div>
                </div>
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Tarif Mulai</div>
                    <div class="text-lg sm:text-xl font-mono tabular-nums font-bold text-white mt-1">Rp {{ number_format($startingPrice, 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    </header>

    {{-- =========================================================
        2. MAIN 2-COLUMN EDITORIAL DETAIL + STICKY BOOKING ASIDE
    ========================================================== --}}
    <section class="rl27-section">
        <div class="rl27-container rl27-detail-layout">
            {{-- Left Column --}}
            <div class="min-w-0 space-y-10">
                @if(session('error'))
                    <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-sm text-rose-100">
                        {{ session('error') }}
                    </div>
                @endif
                @if(session('success'))
                    <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-sm font-semibold text-rl-text">
                        {{ session('success') }}
                    </div>
                @endif
                @if($errors->any())
                    <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-sm text-rose-100">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Key Facts Strip --}}
                <div class="rl27-facts-strip">
                    <div>
                        <div class="rl27-mono text-[10px] text-rl-muted">Domisili &amp; Area</div>
                        <strong class="block text-base font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">{{ $pacerCity ?: 'Indonesia' }}</strong>
                        <span class="block text-xs text-rl-secondary mt-0.5">Kategori {{ $pacer->category ?: 'Road Run' }}</span>
                    </div>
                    <div>
                        <div class="rl27-mono text-[10px] text-rl-muted">Komitmen Hidrasi</div>
                        <strong class="block text-base font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">
                            {{ $pacer->drink_support_agreed_at ? 'Siap Support Drink' : 'Sesuai Kesepakatan' }}
                        </strong>
                        <span class="block text-xs text-rl-secondary mt-0.5">
                            {{ $pacer->drink_support_agreed_at ? 'Bantu ambil air/gel di water station' : 'Koordinasikan langsung usai booking' }}
                        </span>
                    </div>
                    <div>
                        <div class="rl27-mono text-[10px] text-rl-muted">Perlindungan Escrow</div>
                        <strong class="block text-base font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">Transaksi Resmi RuangLari</strong>
                        <span class="block text-xs text-rl-secondary mt-0.5">Refund 100% jika ditolak / lewat 24 jam</span>
                    </div>
                </div>

                {{-- Tarif & Paket Layanan --}}
                <section id="tarif-pacer" class="space-y-4">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <div class="rl27-eyebrow">Paket &amp; Tarif Resmi</div>
                            <h2 class="text-2xl sm:text-3xl font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">Pilih Tarif Pacing</h2>
                        </div>
                        <span class="rl27-mono text-[11px] text-rl-muted">Harga final &middot; Tanpa fee tambahan</span>
                    </div>

                    @if($activeRates->isNotEmpty())
                        <div class="space-y-3.5">
                            @foreach($activeRates as $rate)
                                @php
                                    $modeBadge = match ($rate->pricing_type) {
                                        'distance' => 'Per Jarak' . ($rate->distance_code ? ' · ' . strtoupper($rate->distance_code) : ''),
                                        'hourly' => 'Per Sesi · ' . ($rate->duration_minutes ?: 60) . ' mnt',
                                        default => 'Paket Event',
                                    };
                                    $safeRateNotes = \App\Models\Pacer::sanitizePublicText($rate->notes);
                                @endphp
                                <div class="rl27-pacer-rate-card">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-lg font-bold text-rl-text" style="font-family: var(--rl27-display);">{{ $rate->label }}</h3>
                                                <span class="rl27-tag-status">{{ $modeBadge }}</span>
                                            </div>
                                            @if($safeRateNotes !== '')
                                                <p class="text-xs text-rl-secondary mt-2 leading-relaxed">{{ $safeRateNotes }}</p>
                                            @endif
                                        </div>

                                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2.5 shrink-0">
                                            <div class="text-xl font-mono tabular-nums font-bold text-rl-text">
                                                Rp {{ number_format((int) round((float) $rate->price), 0, ',', '.') }}
                                            </div>
                                            @if($isPacerActive)
                                                <button type="button" data-select-rate-id="{{ $rate->id }}" class="rl27-btn rl27-btn-primary !min-h-[38px] !px-4 !text-xs">
                                                    Pilih Tarif <span class="rl27-arrow">&rarr;</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    @php
                                        $cardAddons = $rate->activeAddons->concat($globalAddons)->unique('id')->values();
                                    @endphp
                                    @if($cardAddons->isNotEmpty())
                                        <div class="mt-4 pt-3.5 border-t border-rl-border">
                                            <div class="rl27-mono text-[10px] text-rl-muted mb-2">Add-on Opsional Tersedia</div>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($cardAddons as $addon)
                                                    <span class="px-2.5 py-1 rounded bg-rl-surface-2 border border-rl-border text-rl-text text-xs font-mono tabular-nums">
                                                        + {{ $addon->name }} (Rp {{ number_format((int) round((float) $addon->price), 0, ',', '.') }})
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rl27-pacer-rate-card space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <div class="rl27-tag-status mb-2">Tarif Fleksibel</div>
                                    <h3 class="text-lg font-bold text-rl-text" style="font-family: var(--rl27-display);">Pacing {{ $pacer->category ?: 'Road Run' }}</h3>
                                    <p class="text-xs text-rl-secondary mt-1">Pelari bebas menentukan nominal penawaran mulai Rp {{ number_format($fallbackPrice, 0, ',', '.') }} sesuai jarak/durasi serta memilih add-on saat booking.</p>
                                </div>
                                <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 shrink-0">
                                    <div class="text-right">
                                        <span class="block rl27-mono text-[10px] text-rl-muted">MULAI DARI</span>
                                        <div class="text-xl font-mono tabular-nums font-bold text-rl-text">
                                            Rp {{ number_format($fallbackPrice, 0, ',', '.') }}
                                        </div>
                                    </div>
                                    @if($isPacerActive)
                                        <button type="button" id="btnSelectFallbackRate" class="rl27-btn rl27-btn-primary !min-h-[38px] !px-4 !text-xs">
                                            Ajukan Nominal &amp; Booking <span class="rl27-arrow">&rarr;</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if($globalAddons->isNotEmpty())
                                <div class="pt-3.5 border-t border-rl-border">
                                    <div class="rl27-mono text-[10px] text-rl-muted mb-2">Add-on Opsional Tersedia Saat Booking</div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($globalAddons as $addon)
                                            <span class="px-2.5 py-1 rounded bg-rl-surface-2 border border-rl-border text-rl-text text-xs font-mono tabular-nums">
                                                + {{ $addon->name }} (Rp {{ number_format((int) round((float) $addon->price), 0, ',', '.') }})
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @elseif(!$hasConfiguredAddons && !empty($presetAddons))
                                <div class="pt-3.5 border-t border-rl-border">
                                    <div class="rl27-mono text-[10px] text-rl-muted mb-2">Add-on Opsional Tersedia Saat Booking</div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($presetAddons as $preset)
                                            <span class="px-2.5 py-1 rounded bg-rl-surface-2 border border-rl-border text-rl-text text-xs font-mono tabular-nums">
                                                + {{ $preset['name'] }} (Rp {{ number_format((int) $preset['suggested_price'], 0, ',', '.') }})
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </section>

                {{-- Tentang Pacer --}}
                @if($sanitizedBio !== '' || ($pacer->tags && is_array($pacer->tags) && count($pacer->tags) > 0))
                    <section class="space-y-4">
                        <div class="rl27-eyebrow">Profil &amp; Gaya Pacing</div>
                        <h2 class="text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Tentang Pacer</h2>
                        @if($sanitizedBio !== '')
                            <p class="text-sm text-rl-secondary leading-relaxed whitespace-pre-line">{{ $sanitizedBio }}</p>
                        @endif
                        @if($pacer->tags && is_array($pacer->tags) && count($pacer->tags) > 0)
                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach($pacer->tags as $tag)
                                    <span class="px-3 py-1 rounded bg-rl-surface-2 border border-rl-border text-rl-text text-xs font-medium">{{ $tag }}</span>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endif

                {{-- Personal Best Telemetry --}}
                @if($pacer->user && ($pacer->user->pb_5k || $pacer->user->pb_10k || $pacer->user->pb_hm || $pacer->user->pb_fm))
                    <section class="space-y-4">
                        <div class="rl27-eyebrow">Rekam Jejak Kecepatan</div>
                        <h2 class="text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Personal Best</h2>
                        <div class="rl27-pacer-pb-grid">
                            <div class="rl27-pacer-pb-cell {{ $pacer->category === '5K' ? 'is-highlight' : '' }}">
                                <div class="rl27-mono text-[10px] text-rl-muted">5K</div>
                                <div class="mt-1.5 text-lg sm:text-xl font-mono tabular-nums font-bold text-rl-text">{{ $pacer->user->pb_5k ?? '-' }}</div>
                            </div>
                            <div class="rl27-pacer-pb-cell {{ $pacer->category === '10K' ? 'is-highlight' : '' }}">
                                <div class="rl27-mono text-[10px] text-rl-muted">10K</div>
                                <div class="mt-1.5 text-lg sm:text-xl font-mono tabular-nums font-bold text-rl-text">{{ $pacer->user->pb_10k ?? '-' }}</div>
                            </div>
                            <div class="rl27-pacer-pb-cell {{ $pacer->category === 'HM (21K)' ? 'is-highlight' : '' }}">
                                <div class="rl27-mono text-[10px] text-rl-muted">Half Marathon</div>
                                <div class="mt-1.5 text-lg sm:text-xl font-mono tabular-nums font-bold text-rl-text">{{ $pacer->user->pb_hm ?? '-' }}</div>
                            </div>
                            <div class="rl27-pacer-pb-cell {{ $pacer->category === 'FM (42K)' ? 'is-highlight' : '' }}">
                                <div class="rl27-mono text-[10px] text-rl-muted">Full Marathon</div>
                                <div class="mt-1.5 text-lg sm:text-xl font-mono tabular-nums font-bold text-rl-text">{{ $pacer->user->pb_fm ?? '-' }}</div>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- Portofolio Race --}}
                @if($pacer->race_portfolio && is_array($pacer->race_portfolio) && count($pacer->race_portfolio) > 0)
                    <section class="space-y-4">
                        <div class="rl27-eyebrow">Pengalaman Lintasan</div>
                        <h2 class="text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Portofolio Race</h2>
                        <div class="flex flex-wrap gap-2">
                            @foreach($pacer->race_portfolio as $race)
                                <span class="px-3 py-1.5 rounded-md bg-rl-surface border border-rl-border text-rl-text text-xs font-semibold">
                                    {{ $race }}
                                </span>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Galeri --}}
                @if($pacer->user && $pacer->user->profile_images && count($pacer->user->profile_images) > 0)
                    <section class="space-y-4">
                        <div class="rl27-eyebrow">Dokumentasi</div>
                        <h2 class="text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Galeri Lomba</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach($pacer->user->profile_images as $image)
                                @php
                                    $imgSrc = str_starts_with($image, 'http')
                                        ? $image
                                        : (str_starts_with($image, '/storage') ? asset(ltrim($image, '/')) : asset('storage/' . ltrim($image, '/')));
                                @endphp
                                <button type="button" data-gallery-src="{{ $imgSrc }}" class="group block aspect-square bg-rl-surface-2 border border-rl-border hover:border-rl-accent rounded-lg overflow-hidden cursor-pointer focus:outline-none focus:ring-2 focus:ring-lime-400">
                                    <img src="{{ $imgSrc }}" alt="Galeri {{ $pacerName }}" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                </button>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Ulasan Pelari Terverifikasi --}}
                <section id="ulasan-pacer" class="space-y-4 pt-2 border-t border-rl-border">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <div class="rl27-eyebrow">Reputasi Terverifikasi</div>
                            <h2 class="text-2xl font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">Ulasan Pelari</h2>
                        </div>
                        @if($avgRating && $reviewCount > 0)
                            <div class="text-sm font-mono tabular-nums font-bold text-rl-text">
                                {{ number_format($avgRating, 1) }} / 5.0
                                <span class="text-xs font-normal text-rl-muted">({{ $reviewCount }} ulasan)</span>
                            </div>
                        @endif
                    </div>

                    @if($reviews->isNotEmpty())
                        <div class="space-y-3">
                            @foreach($reviews as $rev)
                                @php $safeComment = \App\Models\Pacer::sanitizePublicText($rev->comment); @endphp
                                <article class="rl27-surface-card p-5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <strong class="text-sm font-bold text-rl-text" style="font-family: var(--rl27-display);">
                                            {{ $rev->runner?->name ?? 'Pelari RuangLari' }}
                                        </strong>
                                        <span class="rl27-mono text-[10px] text-rl-muted">
                                            {{ $rev->created_at?->format('d M Y') }}
                                        </span>
                                    </div>
                                    <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs font-mono tabular-nums">
                                        <span class="rl27-tag-status rl27-tag-status--accent">Rating {{ $rev->rating }}/5</span>
                                        @if($rev->pace_accuracy_rating)
                                            <span class="rl27-tag-status">Akurasi Pace {{ $rev->pace_accuracy_rating }}/5</span>
                                        @endif
                                        @if($rev->drink_support_rating)
                                            <span class="rl27-tag-status">Support Drink {{ $rev->drink_support_rating }}/5</span>
                                        @endif
                                    </div>
                                    @if($safeComment !== '')
                                        <p class="mt-3 text-sm text-rl-secondary leading-relaxed">{{ $safeComment }}</p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="rl27-surface-card p-6">
                            <p class="text-sm text-rl-secondary leading-relaxed">
                                Belum ada ulasan terverifikasi. Ulasan hanya dapat ditulis oleh pelari yang telah menyelesaikan sesi booking melalui RuangLari.
                            </p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Right Floating Sticky Sidebar --}}
            <aside class="rl27-sticky-aside space-y-5">
                <div class="rl27-surface-card p-6 space-y-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rl27-mono text-[10px] text-rl-muted">BOOKING PACER</span>
                        <span class="rl27-tag-status {{ $isPacerActive ? 'rl27-tag-status--accent' : '' }}">
                            {{ $isPacerActive ? 'Aktif' : 'Belum Aktif' }}
                        </span>
                    </div>

                    <div class="py-2.5 border-y border-rl-border">
                        <div class="rl27-mono text-[10px] text-rl-muted">TARIF MULAI DARI</div>
                        <div class="text-2xl font-bold text-rl-text mt-1 font-mono tabular-nums" style="font-family: var(--rl27-display);">
                            Rp {{ number_format($startingPrice, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="divide-y divide-rl-border text-xs">
                        <div class="flex justify-between gap-3 py-2.5">
                            <span class="text-rl-muted">Range Pace Sanggup</span>
                            <strong class="text-rl-text font-mono tabular-nums">{{ $pacer->pace_range }} /km</strong>
                        </div>
                        <div class="flex justify-between gap-3 py-2.5">
                            <span class="text-rl-muted">Kategori</span>
                            <strong class="text-rl-text">{{ $pacer->category ?: 'Road Run' }}</strong>
                        </div>
                        <div class="flex justify-between gap-3 py-2.5">
                            <span class="text-rl-muted">Konfirmasi Pacer</span>
                            <strong class="text-rl-text">Maks. 24 Jam</strong>
                        </div>
                        <div class="flex justify-between gap-3 py-2.5">
                            <span class="text-rl-muted">Escrow</span>
                            <strong class="text-rl-text">Refund 100% (&gt;48j)</strong>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        @if($isPacerActive)
                            <button id="btnHirePacerSide" type="button" class="rl27-btn rl27-btn-primary w-full">
                                Sewa Pacer Sekarang <span class="rl27-arrow">&rarr;</span>
                            </button>
                        @else
                            <button type="button" disabled class="rl27-btn rl27-btn-outline w-full opacity-60 cursor-not-allowed">
                                Pacer Belum Aktif
                            </button>
                        @endif
                        <a href="{{ $adminWaUrl }}" target="_blank" rel="noopener noreferrer" class="rl27-btn rl27-btn-outline w-full !min-h-[42px] !text-xs">
                            Tanya Admin RuangLari (WA) &nearr;
                        </a>
                    </div>

                    <p class="text-xs text-rl-muted leading-relaxed">
                        Pembayaran diproses aman via Midtrans. Dana ditahan di escrow sampai lomba selesai.
                    </p>
                </div>

                {{-- Konsultasi & Jaminan Escrow (Anti-Off-Platform Protection) --}}
                <div class="rl27-surface-card p-6 space-y-4">
                    <div class="rl27-mono text-[10px] text-rl-muted">PERLINDUNGAN TRANSAKSI</div>

                    <div class="rounded-md bg-rl-surface-2 border border-rl-border p-4 space-y-3">
                        <p class="text-xs text-rl-secondary leading-relaxed">
                            Demi keamanan dana dan jaminan kehadiran pacer, kontak pribadi pacer tidak ditampilkan di profil publik. Konsultasi awal dibantu langsung oleh <strong class="text-rl-text">Admin RuangLari</strong>, dan akses koordinasi langsung terbuka di menu <strong class="text-rl-text">Booking Saya</strong> setelah pesanan diterima pacer.
                        </p>

                        @if(!empty($activeAcceptedBooking))
                            <a href="{{ route('runner.pacer-bookings.my') }}" class="rl27-btn rl27-btn-primary w-full !min-h-[38px] !text-xs">
                                Buka Koordinasi di Booking Saya &rarr;
                            </a>
                        @endif

                        <a href="{{ $adminWaUrl }}" target="_blank" rel="noopener noreferrer" class="rl27-wa-btn flex items-center justify-between px-3.5 py-2.5 rounded-md text-xs font-bold transition-colors">
                            <span>Chat Admin RuangLari</span>
                            <span class="rl27-mono text-[10px]">WA &nearr;</span>
                        </a>
                    </div>

                    <div class="pt-4 border-t border-rl-border space-y-2 text-xs">
                        <div class="rl27-mono text-[10px] text-rl-muted">JELAJAHI LAINNYA</div>
                        <a href="{{ $pacerCitySeoUrl }}" class="flex items-center justify-between py-1.5 font-semibold text-rl-text hover:underline" style="color: var(--rl27-accent-text);">
                            <span>Cari Pacer &amp; Teman Lari {{ $pacerCity ?: 'Indonesia' }}</span>
                            <span>&rarr;</span>
                        </a>
                        <a href="{{ route('run-connect.index') }}" class="flex items-center justify-between py-1.5 font-semibold text-rl-secondary hover:text-rl-text">
                            <span>Cari Teman Lari Komunitas (Run Connect)</span>
                            <span>&rarr;</span>
                        </a>
                    </div>

                    <div class="pt-4 border-t border-rl-border">
                        <div class="rl27-mono text-[10px] text-rl-muted mb-3">QR PROFIL PACER</div>
                        <div class="flex items-center justify-center">
                            <div class="p-2.5 rounded-lg border border-rl-border bg-white">
                                <div id="pacer-profile-qr-inner"></div>
                            </div>
                        </div>
                        <p class="text-xs text-rl-muted text-center mt-2">Pindai untuk membagikan profil resmi ini</p>
                    </div>
                </div>
            </aside>
        </div>
    </section>

    {{-- Mobile Fixed Bottom Bar --}}
    <div class="fixed bottom-0 left-0 right-0 z-40 md:hidden bg-rl-surface border-t border-rl-border">
        <div class="mx-auto max-w-4xl px-4 py-3">
            <div class="grid grid-cols-2 gap-2.5">
                @if($isPacerActive)
                    <button id="btnHirePacerSticky" type="button" class="rl27-btn rl27-btn-primary !min-h-[42px] !px-3 !text-xs">Sewa Pacer</button>
                @else
                    <button type="button" disabled class="rl27-btn rl27-btn-outline !min-h-[42px] !px-3 !text-xs opacity-60">Belum Aktif</button>
                @endif
                <a href="{{ $adminWaUrl }}" target="_blank" rel="noopener noreferrer" class="rl27-btn rl27-btn-outline !min-h-[42px] !px-3 !text-xs">Chat Admin WA</a>
            </div>
        </div>
    </div>

    {{-- Adaptive Booking Modal --}}
    @php
        $defaultMapLat = ($pacer->user?->city?->latitude !== null) ? (float) $pacer->user->city->latitude : -6.2088;
        $defaultMapLng = ($pacer->user?->city?->longitude !== null) ? (float) $pacer->user->city->longitude : 106.8456;
    @endphp
    <div id="hire-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-3 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="hire-modal-title">
        <div id="hire-modal-overlay" class="absolute inset-0 bg-black/80"></div>
        <div class="relative z-10 w-full max-w-2xl max-h-[92vh] flex flex-col">
            <div class="rl27-pacer-modal-panel shadow-sm flex flex-col overflow-hidden max-h-full">
                <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-rl-border flex items-start justify-between gap-4 shrink-0">
                    <div>
                        <div class="rl27-mono text-[10px] text-rl-muted">BOOKING PACER RESMI</div>
                        <div id="hire-modal-title" class="text-xl font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">{{ $pacerName }}</div>
                        <p class="text-xs text-rl-secondary mt-1">Cek ketersediaan jadwal terlebih dahulu. Belum ada pembayaran sekarang sampai pacer menyetujui jadwal &amp; rincian biaya.</p>
                    </div>
                    <button id="btnCloseHireModal" type="button" aria-label="Tutup modal" class="w-9 h-9 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text flex items-center justify-center cursor-pointer shrink-0">&times;</button>
                </div>

                <form id="hireBookingForm" method="POST" action="{{ route('pacer.bookings.store', $pacer->seo_slug) }}" class="p-5 sm:p-6 space-y-4 overflow-y-auto flex-1 overscroll-contain">
                    @csrf
                    <input type="hidden" id="hireMeetLat" name="meeting_lat" value="{{ old('meeting_lat') }}">
                    <input type="hidden" id="hireMeetLng" name="meeting_lng" value="{{ old('meeting_lng') }}">

                    @if($errors->any() || session('error'))
                        <div class="rounded-md bg-rose-950 border border-rose-800 px-3.5 py-2.5 text-xs text-rose-200 space-y-1">
                            @if(session('error'))
                                <div>{{ session('error') }}</div>
                            @endif
                            @foreach($errors->all() as $err)
                                <div>{{ $err }}</div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Section 01: Paket, Jenis Sesi & Jadwal --}}
                    <div class="rl27-booking-section space-y-3.5">
                        <div class="rl27-booking-section-head">
                            <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">01 / PAKET &amp; JADWAL SESI</span>
                            <span class="rl27-mono text-[10px] text-rl-muted">WAJIB DIISI</span>
                        </div>

                        @if($activeRates->isNotEmpty())
                            <div>
                                <label for="hireRateSelect" class="block text-xs font-bold text-rl-text mb-1.5">Pilih Paket / Tarif Jasa</label>
                                <select id="hireRateSelect" name="pacer_rate_id" required class="rl27-tool-field">
                                    @foreach($activeRates as $rate)
                                        <option value="{{ $rate->id }}" @selected((string) old('pacer_rate_id') === (string) $rate->id)>
                                            {{ $rate->label }} — Rp {{ number_format((int) round((float) $rate->price), 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="hireAddonsWrapper" class="hidden">
                                <div class="text-xs font-bold text-rl-text mb-1.5">Add-on Opsional Pacer</div>
                                <div id="hireAddonsContainer" class="space-y-2"></div>
                            </div>
                            @if(!$hasConfiguredAddons && !empty($presetAddons))
                                <div>
                                    <div class="text-xs font-bold text-rl-text mb-1">Dokumentasi Foto / Video (Opsional)</div>
                                    <p class="text-[11px] text-rl-muted mb-2">Harga ditentukan bersama. Isi usulan nominal kamu atau kosongkan / isi 0 agar ditentukan oleh pacer.</p>
                                    <div id="hirePresetAddonsContainer" class="space-y-2">
                                        @foreach($presetAddons as $pIdx => $preset)
                                            @php $pChecked = in_array((string) $pIdx, array_map('strval', (array) old('preset_addon_indexes', [])), true); @endphp
                                            <div class="p-3 rounded-md bg-rl-surface border border-rl-border space-y-2">
                                                <label class="flex items-center gap-2.5 cursor-pointer">
                                                    <input type="checkbox"
                                                           name="preset_addon_indexes[]"
                                                           value="{{ $pIdx }}"
                                                           data-preset-addon-toggle="{{ $pIdx }}"
                                                           @checked($pChecked)
                                                           class="rounded">
                                                    <span class="text-xs font-semibold text-rl-text">{{ $preset['name'] }}</span>
                                                </label>
                                                <div data-preset-price-wrap="{{ $pIdx }}" class="{{ $pChecked ? '' : 'hidden' }} pl-6">
                                                    <input type="number"
                                                           name="preset_addon_prices[{{ $pIdx }}]"
                                                           data-preset-addon-price="{{ $pIdx }}"
                                                           min="0"
                                                           max="5000000"
                                                           step="5000"
                                                           value="{{ old('preset_addon_prices.'.$pIdx) }}"
                                                           placeholder="Usulan nominal (Rp) — kosong / 0 = nego pacer"
                                                           class="rl27-tool-field !min-h-[36px] !text-xs font-mono">
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @else
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                    <label for="hireCustomPrice" class="block text-xs font-bold text-rl-text">Nominal Jasa yang Diajukan (Rp) <span class="text-rose-500">*</span></label>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @foreach([100000 => '100rb', 150000 => '150rb', 250000 => '250rb', 500000 => '500rb'] as $pVal => $pLbl)
                                            <button type="button" data-custom-price-preset="{{ $pVal }}" class="px-2 py-0.5 rounded bg-rl-surface border border-rl-border hover:border-rl-accent text-[11px] font-mono text-rl-text cursor-pointer transition-colors">
                                                {{ $pLbl }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                                <input id="hireCustomPrice"
                                       name="custom_price"
                                       type="number"
                                       required
                                       min="{{ \App\Models\PacerRate::MIN_PRICE }}"
                                       max="{{ \App\Models\PacerRate::MAX_PRICE }}"
                                       step="10000"
                                       value="{{ old('custom_price', $fallbackPrice) }}"
                                       class="rl27-tool-field !min-h-[42px] font-mono">
                                <span class="block text-[11px] text-rl-muted mt-1">Minimal Rp {{ number_format(\App\Models\PacerRate::MIN_PRICE, 0, ',', '.') }}. Pacer dapat menyetujui atau mengajukan penyesuaian sebelum pembayaran.</span>
                            </div>

                            @if($globalAddons->isNotEmpty())
                                <div>
                                    <div class="text-xs font-bold text-rl-text mb-1.5">Add-on Opsional Pacer</div>
                                    <div id="hirePresetAddonsContainer" class="space-y-2">
                                        @foreach($globalAddons as $addon)
                                            <label class="flex items-start justify-between gap-3 p-3 rounded-md bg-rl-surface border border-rl-border hover:border-rl-accent cursor-pointer">
                                                <span class="flex items-start gap-2.5">
                                                    <input type="checkbox"
                                                           name="addon_ids[]"
                                                           value="{{ $addon->id }}"
                                                           data-addon-price="{{ (int) round((float) $addon->price) }}"
                                                           @checked(in_array((string) $addon->id, array_map('strval', (array) old('addon_ids', [])), true))
                                                           class="mt-0.5 rounded">
                                                    <span>
                                                        <span class="block text-xs font-semibold text-rl-text">{{ $addon->name }}</span>
                                                        <span class="block text-[11px] text-rl-muted">{{ $addon->unitLabel() }}</span>
                                                    </span>
                                                </span>
                                                <span class="text-xs font-mono tabular-nums font-bold text-rl-text shrink-0">
                                                    {{ (float) $addon->price > 0 ? '+ Rp '.number_format((int) round((float) $addon->price), 0, ',', '.') : 'Gratis / Nego' }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @elseif(!$hasConfiguredAddons && !empty($presetAddons))
                                <div>
                                    <div class="text-xs font-bold text-rl-text mb-1">Dokumentasi Foto / Video (Opsional)</div>
                                    <p class="text-[11px] text-rl-muted mb-2">Harga ditentukan bersama. Isi usulan nominal kamu atau kosongkan / isi 0 agar ditentukan oleh pacer.</p>
                                    <div id="hirePresetAddonsContainer" class="space-y-2">
                                        @foreach($presetAddons as $pIdx => $preset)
                                            @php $pChecked = in_array((string) $pIdx, array_map('strval', (array) old('preset_addon_indexes', [])), true); @endphp
                                            <div class="p-3 rounded-md bg-rl-surface border border-rl-border space-y-2">
                                                <label class="flex items-center gap-2.5 cursor-pointer">
                                                    <input type="checkbox"
                                                           name="preset_addon_indexes[]"
                                                           value="{{ $pIdx }}"
                                                           data-preset-addon-toggle="{{ $pIdx }}"
                                                           @checked($pChecked)
                                                           class="rounded">
                                                    <span class="text-xs font-semibold text-rl-text">{{ $preset['name'] }}</span>
                                                </label>
                                                <div data-preset-price-wrap="{{ $pIdx }}" class="{{ $pChecked ? '' : 'hidden' }} pl-6">
                                                    <input type="number"
                                                           name="preset_addon_prices[{{ $pIdx }}]"
                                                           data-preset-addon-price="{{ $pIdx }}"
                                                           min="0"
                                                           max="5000000"
                                                           step="5000"
                                                           value="{{ old('preset_addon_prices.'.$pIdx) }}"
                                                           placeholder="Usulan nominal (Rp) — kosong / 0 = nego pacer"
                                                           class="rl27-tool-field !min-h-[36px] !text-xs font-mono">
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endif

                        {{-- Jenis Sesi --}}
                        <div>
                            <span class="block text-xs font-bold text-rl-text mb-1.5">Jenis Sesi</span>
                            @php $oldBookingType = old('booking_type', $activeRates->first()?->pricing_type === 'race_package' ? 'race' : 'training'); @endphp
                            <div class="grid grid-cols-2 gap-2">
                                <label class="flex items-center gap-2 p-2.5 rounded-md bg-rl-surface border border-rl-border cursor-pointer">
                                    <input type="radio" name="booking_type" value="training" @checked($oldBookingType === 'training')>
                                    <span class="text-xs font-semibold text-rl-text">Sesi Latihan / Pacing</span>
                                </label>
                                <label class="flex items-center gap-2 p-2.5 rounded-md bg-rl-surface border border-rl-border cursor-pointer">
                                    <input type="radio" name="booking_type" value="race" @checked($oldBookingType === 'race')>
                                    <span class="text-xs font-semibold text-rl-text">Race / Lomba</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label for="hireRaceName" class="block text-xs font-bold text-rl-text mb-1.5">Nama Sesi / Lomba <span class="text-rose-500">*</span></label>
                            <input id="hireRaceName" name="event_name" type="text" required value="{{ old('event_name') }}" class="rl27-tool-field !min-h-[40px]" placeholder="Contoh: Easy Long Run GBK / Borobudur Marathon">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="hireSessionDate" class="block text-xs font-bold text-rl-text mb-1.5">Tanggal Sesi <span class="text-rose-500">*</span></label>
                                <input id="hireSessionDate" name="session_date" type="date" required min="{{ now()->toDateString() }}" value="{{ old('session_date', old('race_date')) }}" class="rl27-tool-field !min-h-[40px]">
                            </div>
                            <div>
                                <label for="hireSessionTime" class="block text-xs font-bold text-rl-text mb-1.5">Jam Mulai Sesi (WIB) <span class="text-rose-500">*</span></label>
                                <input id="hireSessionTime" name="session_time" type="time" required value="{{ old('session_time', '05:30') }}" class="rl27-tool-field !min-h-[40px] font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="hireDistance" class="block text-xs font-bold text-rl-text mb-1.5">Jarak</label>
                                <input id="hireDistance" name="distance" type="text" value="{{ old('distance', $pacer->category) }}" class="rl27-tool-field !min-h-[40px]" placeholder="Contoh: 10K / HM / FM">
                            </div>
                            <div>
                                <label for="hireTargetPace" class="block text-xs font-bold text-rl-text mb-1.5">Target Pace Anda <span class="text-rose-500">*</span></label>
                                <input id="hireTargetPace" name="target_pace" type="text" required value="{{ old('target_pace', $pacer->pace_min ?: $pacer->pace) }}" class="rl27-tool-field !min-h-[40px] font-mono" placeholder="Contoh: 5:30/km">
                                <span class="block text-[11px] text-rl-muted mt-1 font-mono">Range sanggup pacer: {{ $pacer->pace_range }} /km</span>
                            </div>
                        </div>
                    </div>

                    {{-- Biaya Slot Race (Hanya tampil bila Jenis Sesi = Race) & Transportasi/Akomodasi --}}
                    <div class="rl27-booking-section space-y-3.5">
                        <div class="rl27-booking-section-head">
                            <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">02 / SLOT RACE &amp; TRANSPORTASI</span>
                            <span class="rl27-mono text-[10px] text-rl-muted">DI LUAR FEE RUANGLARI</span>
                        </div>
                        <p class="text-[11px] text-rl-muted leading-relaxed">
                            RuangLari hanya memproses pembayaran jasa pacer melalui escrow. Biaya slot race serta transportasi &amp; akomodasi dikoordinasikan langsung antara runner dan pacer (0% fee RuangLari).
                        </p>

                        <div id="hireRaceSlotSection" class="{{ $oldBookingType === 'race' ? '' : 'hidden' }} space-y-2 p-3 rounded-md bg-rl-surface border border-rl-border">
                            <div class="text-xs font-bold text-rl-text">Biaya Slot Race Pacer</div>
                            @php $oldSlotStatus = old('race_slot_status', 'provided_by_runner'); @endphp
                            <div class="space-y-1.5">
                                <label class="flex items-center gap-2 text-xs text-rl-text cursor-pointer">
                                    <input type="radio" name="race_slot_status" value="provided_by_runner" @checked($oldSlotStatus !== 'direct_settlement')>
                                    <span>Sudah disediakan runner / pacer sudah punya slot</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs text-rl-text cursor-pointer">
                                    <input type="radio" name="race_slot_status" value="direct_settlement" @checked($oldSlotStatus === 'direct_settlement')>
                                    <span>Perlu biaya slot race (koordinasi langsung berdua)</span>
                                </label>
                            </div>
                            <div id="hireRaceSlotDetails" class="{{ $oldSlotStatus === 'direct_settlement' ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1.5">
                                <input id="hireRaceSlotAmount" name="race_slot_amount" type="number" min="0" max="50000000" step="10000" value="{{ old('race_slot_amount') }}" placeholder="Estimasi nominal (Rp)" class="rl27-tool-field !min-h-[36px] !text-xs font-mono">
                                <input name="race_slot_note" type="text" maxlength="255" value="{{ old('race_slot_note') }}" placeholder="Catatan (mis. slot 10K / Early Bird)" class="rl27-tool-field !min-h-[36px] !text-xs">
                            </div>
                        </div>

                        <div class="space-y-2 p-3 rounded-md bg-rl-surface border border-rl-border">
                            <div class="text-xs font-bold text-rl-text">Transportasi &amp; Akomodasi</div>
                            @php $oldTravelStatus = old('travel_accommodation_status', 'none'); @endphp
                            <div class="space-y-1.5">
                                <label class="flex items-center gap-2 text-xs text-rl-text cursor-pointer">
                                    <input type="radio" name="travel_accommodation_status" value="none" @checked($oldTravelStatus !== 'direct_settlement')>
                                    <span>Tidak diperlukan / sudah ditanggung</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs text-rl-text cursor-pointer">
                                    <input type="radio" name="travel_accommodation_status" value="direct_settlement" @checked($oldTravelStatus === 'direct_settlement')>
                                    <span>Ada biaya transport / akomodasi (koordinasi langsung berdua)</span>
                                </label>
                            </div>
                            <div id="hireTravelDetails" class="{{ $oldTravelStatus === 'direct_settlement' ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1.5">
                                <input id="hireTravelAmount" name="travel_accommodation_amount" type="number" min="0" max="50000000" step="10000" value="{{ old('travel_accommodation_amount') }}" placeholder="Estimasi nominal (Rp)" class="rl27-tool-field !min-h-[36px] !text-xs font-mono">
                                <input name="travel_accommodation_note" type="text" maxlength="255" value="{{ old('travel_accommodation_note') }}" placeholder="Rincian (bensin, tol, kereta, hotel)" class="rl27-tool-field !min-h-[36px] !text-xs">
                            </div>
                        </div>
                    </div>

                    {{-- Section 03: Titik Kumpul (OpenStreetMap Picker) --}}
                    <div class="rl27-booking-section space-y-3">
                        <div class="rl27-booking-section-head">
                            <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">03 / TITIK KUMPUL (OPENSTREETMAP)</span>
                            <button type="button" id="btnMeetUseGps" class="text-xs font-bold underline cursor-pointer bg-transparent border-0" style="color: var(--rl27-accent-text);">
                                Gunakan GPS Saya
                            </button>
                        </div>

                        <div>
                            <label for="hireMeetPoint" class="block text-xs font-bold text-rl-text mb-1.5">Nama / Lokasi Titik Kumpul <span class="text-rose-500">*</span></label>
                            <input id="hireMeetPoint" name="meeting_point" type="text" required maxlength="120" value="{{ old('meeting_point') }}" class="rl27-tool-field !min-h-[40px]" placeholder="Klik peta atau ketik lokasi (mis. Gate Utama GBK)">
                        </div>

                        <div class="relative">
                            <label for="hireMeetSearch" class="sr-only">Cari lokasi di OpenStreetMap</label>
                            <div class="flex gap-2">
                                <input id="hireMeetSearch" type="search" autocomplete="off" class="rl27-tool-field !min-h-[38px] !text-xs flex-1" placeholder="Cari tempat / venue di peta (mis. Alun-Alun Malang, GBK)...">
                                <button type="button" id="btnMeetSearch" class="rl27-btn rl27-btn-outline !min-h-[38px] !px-3.5 !text-xs shrink-0">
                                    Cari Peta
                                </button>
                            </div>
                            <div id="hireMeetSearchResults" class="rl27-booking-search-results hidden"></div>
                        </div>

                        <div class="rl27-booking-map-wrap">
                            <div id="hireMeetMap" class="rl27-booking-map"></div>
                            <div class="rl27-booking-map-toolbar" role="group" aria-label="Tema peta OpenStreetMap">
                                <button type="button" data-map-theme="street" class="rl27-booking-map-style-btn is-active">OSM</button>
                                <button type="button" data-map-theme="dark" class="rl27-booking-map-style-btn">Dark</button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-rl-muted">
                            <span>Klik pada peta atau geser pin untuk menandai titik kumpul.</span>
                            <span id="hireMeetCoordsLabel" class="font-mono tabular-nums text-rl-secondary"></span>
                        </div>
                    </div>

                    {{-- Section 04: Skema Pembayaran, Catatan & Ringkasan --}}
                    <div class="rl27-booking-section space-y-3.5">
                        <div class="rl27-booking-section-head">
                            <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">04 / PEMBAYARAN &amp; RINGKASAN</span>
                            <span class="rl27-mono text-[10px] text-rl-muted">ESCROW RUANGLARI</span>
                        </div>

                        <div>
                            <span class="block text-xs font-bold text-rl-text mb-1.5">Pilihan Pembayaran Jasa (Setelah Pacer Menyetujui)</span>
                            @php $oldScheme = old('payment_scheme', 'dp_50'); @endphp
                            <div class="grid grid-cols-3 gap-2">
                                <label data-dp-label class="flex flex-col gap-0.5 p-2.5 rounded-md bg-rl-surface border border-rl-border cursor-pointer">
                                    <span class="flex items-center gap-1.5 text-xs font-bold text-rl-text">
                                        <input type="radio" name="payment_scheme" value="dp_30" @checked($oldScheme === 'dp_30')>
                                        DP 30%
                                    </span>
                                    <span class="text-[11px] text-rl-muted">Lunas H-1</span>
                                </label>
                                <label data-dp-label class="flex flex-col gap-0.5 p-2.5 rounded-md bg-rl-surface border border-rl-border cursor-pointer">
                                    <span class="flex items-center gap-1.5 text-xs font-bold text-rl-text">
                                        <input type="radio" name="payment_scheme" value="dp_50" @checked($oldScheme === 'dp_50')>
                                        DP 50%
                                    </span>
                                    <span class="text-[11px] text-rl-muted">Lunas H-1</span>
                                </label>
                                <label class="flex flex-col gap-0.5 p-2.5 rounded-md bg-rl-surface border border-rl-border cursor-pointer">
                                    <span class="flex items-center gap-1.5 text-xs font-bold text-rl-text">
                                        <input type="radio" name="payment_scheme" value="full" @checked($oldScheme === 'full')>
                                        Lunas 100%
                                    </span>
                                    <span class="text-[11px] text-rl-muted">Sekali bayar</span>
                                </label>
                            </div>
                            <p id="hireDpHint" class="text-[11px] text-rl-muted mt-1">
                                DP dihitung dari biaya jasa RuangLari saja. Sisa pelunasan jatuh tempo H-1 (24 jam sebelum sesi).
                            </p>
                        </div>

                        <div>
                            <label for="hireNotes" class="block text-xs font-bold text-rl-text mb-1.5">Catatan Strategi Lari</label>
                            <textarea id="hireNotes" name="notes" rows="2" class="rl27-tool-field !py-2.5 !min-h-[68px]" placeholder="Contoh: butuh strategi negative split dan pengaturan hidrasi (jangan cantumkan nomor HP)">{{ old('notes') }}</textarea>
                        </div>

                        <div class="rounded-md bg-rl-surface border border-rl-border p-3.5 space-y-2">
                            <div class="flex items-center justify-between text-xs text-rl-secondary">
                                <span id="hireSummaryRateLabel">Tarif Jasa Pacer</span>
                                <span id="hireSummaryRatePrice" class="font-mono tabular-nums font-semibold text-rl-text">Rp {{ number_format($startingPrice, 0, ',', '.') }}</span>
                            </div>
                            <div id="hireSummaryAddonsRow" class="hidden flex items-center justify-between text-xs text-rl-secondary">
                                <span id="hireSummaryAddonsLabel">Add-on dipilih</span>
                                <span id="hireSummaryAddonsPrice" class="font-mono tabular-nums font-semibold text-rl-text">Rp 0</span>
                            </div>
                            <div class="pt-2 border-t border-rl-border flex items-center justify-between">
                                <span class="text-xs font-bold text-rl-text">Total Jasa di RuangLari</span>
                                <span id="hireSummaryTotal" class="text-lg font-mono tabular-nums font-bold text-rl-text">Rp {{ number_format($startingPrice, 0, ',', '.') }}</span>
                            </div>
                            <div id="hireSummaryDpRow" class="hidden flex items-center justify-between text-xs text-rl-secondary">
                                <span id="hireSummaryDpLabel">DP nanti setelah disetujui</span>
                                <span id="hireSummaryDpAmount" class="font-mono tabular-nums font-bold text-rl-text">Rp 0</span>
                            </div>
                            <div id="hireSummaryBalanceRow" class="hidden flex items-center justify-between text-xs text-rl-muted">
                                <span>Sisa pelunasan H-1</span>
                                <span id="hireSummaryBalanceAmount" class="font-mono tabular-nums">Rp 0</span>
                            </div>
                            <div id="hireSummaryDirectRow" class="hidden pt-2 border-t border-rl-border flex items-center justify-between text-xs text-rl-muted">
                                <span>Estimasi langsung runner &amp; pacer (luar escrow)</span>
                                <span id="hireSummaryDirectAmount" class="font-mono tabular-nums">Rp 0</span>
                            </div>
                            <p class="text-[11px] text-rl-muted pt-0.5">
                                Sekarang bayar Rp 0. Pembayaran baru diminta setelah pacer menyetujui ketersediaan jadwal &amp; rincian biaya.
                            </p>
                        </div>
                    </div>
                </form>

                <div class="px-5 py-4 sm:px-6 border-t border-rl-border space-y-2 shrink-0">
                    @auth
                        <button id="btnProceedPayment" type="button" {{ $isPacerActive ? '' : 'disabled' }} class="rl27-btn rl27-btn-primary w-full">
                            Ajukan &amp; Cek Ketersediaan <span class="rl27-arrow">&rarr;</span>
                        </button>
                    @else
                        <a href="{{ route('login') }}" class="rl27-btn rl27-btn-primary w-full">
                            Login untuk Mengajukan Jadwal
                        </a>
                    @endauth
                    <div class="text-xs text-rl-muted text-center">Belum ada pembayaran sekarang. Kontak WhatsApp terbuka setelah pacer menyetujui jadwal &amp; pembayaran DP/Lunas masuk.</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Gallery Lightbox --}}
    <div id="gallery-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-label="Pratinjau foto">
        <div id="gallery-modal-overlay" class="absolute inset-0 bg-black/90"></div>
        <div id="gallery-modal-stage" class="relative z-10 h-full w-full flex items-center justify-center p-4">
            <button id="btnCloseGallery" type="button" aria-label="Tutup pratinjau" class="absolute top-4 right-4 w-10 h-10 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-white flex items-center justify-center cursor-pointer transition">&times;</button>
            <button id="btnPrevGallery" type="button" aria-label="Foto sebelumnya" class="absolute left-3 md:left-8 w-10 h-10 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-white flex items-center justify-center cursor-pointer transition">&lsaquo;</button>
            <button id="btnNextGallery" type="button" aria-label="Foto berikutnya" class="absolute right-3 md:right-8 w-10 h-10 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-white flex items-center justify-center cursor-pointer transition">&rsaquo;</button>
            <img id="gallery-image" src="" alt="Foto profil pacer" class="max-h-[85vh] max-w-[92vw] rounded-lg border border-slate-800 bg-slate-900 object-contain">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@include('partials.map-config')
<script>
document.addEventListener('DOMContentLoaded', function(){
    var btnShare = document.getElementById('btnShareProfile');
    var btnHireTop = document.getElementById('btnHirePacerTop');
    var btnHireSide = document.getElementById('btnHirePacerSide');
    var btnHireSticky = document.getElementById('btnHirePacerSticky');
    var btnSelectFallbackRate = document.getElementById('btnSelectFallbackRate');

    var hireModal = document.getElementById('hire-modal');
    var hireOverlay = document.getElementById('hire-modal-overlay');
    var btnCloseHireModal = document.getElementById('btnCloseHireModal');
    var btnProceedPayment = document.getElementById('btnProceedPayment');
    var hireBookingForm = document.getElementById('hireBookingForm');
    var hireRateSelect = document.getElementById('hireRateSelect');
    var hireCustomPrice = document.getElementById('hireCustomPrice');
    var hirePresetAddonsContainer = document.getElementById('hirePresetAddonsContainer');
    var hireAddonsWrapper = document.getElementById('hireAddonsWrapper');
    var hireAddonsContainer = document.getElementById('hireAddonsContainer');
    var hireSummaryRateLabel = document.getElementById('hireSummaryRateLabel');
    var hireSummaryRatePrice = document.getElementById('hireSummaryRatePrice');
    var hireSummaryAddonsRow = document.getElementById('hireSummaryAddonsRow');
    var hireSummaryAddonsLabel = document.getElementById('hireSummaryAddonsLabel');
    var hireSummaryAddonsPrice = document.getElementById('hireSummaryAddonsPrice');
    var hireSummaryTotal = document.getElementById('hireSummaryTotal');
    var hireSummaryDpRow = document.getElementById('hireSummaryDpRow');
    var hireSummaryDpLabel = document.getElementById('hireSummaryDpLabel');
    var hireSummaryDpAmount = document.getElementById('hireSummaryDpAmount');
    var hireSummaryBalanceRow = document.getElementById('hireSummaryBalanceRow');
    var hireSummaryBalanceAmount = document.getElementById('hireSummaryBalanceAmount');
    var hireSummaryDirectRow = document.getElementById('hireSummaryDirectRow');
    var hireSummaryDirectAmount = document.getElementById('hireSummaryDirectAmount');
    var hireDistance = document.getElementById('hireDistance');
    var hireSessionDate = document.getElementById('hireSessionDate');
    var hireSessionTime = document.getElementById('hireSessionTime');
    var hireRaceSlotSection = document.getElementById('hireRaceSlotSection');
    var hireRaceSlotDetails = document.getElementById('hireRaceSlotDetails');
    var hireRaceSlotAmount = document.getElementById('hireRaceSlotAmount');
    var hireTravelDetails = document.getElementById('hireTravelDetails');
    var hireTravelAmount = document.getElementById('hireTravelAmount');
    var hireDpHint = document.getElementById('hireDpHint');

    var pacerName = @json($pacerName);
    var isPacerActive = @json((bool) $isPacerActive);
    var ratesData = @json($ratesPayload);
    var fallbackPrice = @json((int) $fallbackPrice);

    function formatIdr(amount){
        return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
    }

    function escapeHtml(str){
        return String(str || '').replace(/[&<>"']/g, function(m){
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

    function getSelectedRate(){
        if (!hireRateSelect || !ratesData.length) return null;
        var id = Number(hireRateSelect.value);
        return ratesData.find(function(r){ return Number(r.id) === id; }) || ratesData[0] || null;
    }

    function getBookingType(){
        var checked = document.querySelector('input[name="booking_type"]:checked');
        return checked ? checked.value : 'training';
    }

    function syncSessionTypeSections(){
        var isRace = getBookingType() === 'race';
        if (hireRaceSlotSection) hireRaceSlotSection.classList.toggle('hidden', !isRace);

        var slotChecked = document.querySelector('input[name="race_slot_status"]:checked');
        if (hireRaceSlotDetails) {
            hireRaceSlotDetails.classList.toggle('hidden', !(isRace && slotChecked && slotChecked.value === 'direct_settlement'));
        }

        var travelChecked = document.querySelector('input[name="travel_accommodation_status"]:checked');
        if (hireTravelDetails) {
            hireTravelDetails.classList.toggle('hidden', !(travelChecked && travelChecked.value === 'direct_settlement'));
        }
    }

    function syncDpAvailability(){
        var dpAllowed = true;
        if (hireSessionDate && hireSessionDate.value) {
            var timeVal = (hireSessionTime && hireSessionTime.value) ? hireSessionTime.value : '05:30';
            var sessionDt = new Date(hireSessionDate.value + 'T' + timeVal + ':00');
            if (!isNaN(sessionDt.getTime())) {
                var diffHours = (sessionDt.getTime() - Date.now()) / 3600000;
                dpAllowed = diffHours >= 48;
            }
        }
        document.querySelectorAll('input[name="payment_scheme"]').forEach(function(r){
            if (r.value === 'dp_30' || r.value === 'dp_50') {
                r.disabled = !dpAllowed;
                var lbl = r.closest('[data-dp-label]');
                if (lbl) lbl.classList.toggle('opacity-50', !dpAllowed);
            }
        });
        if (!dpAllowed) {
            var fullRadio = document.querySelector('input[name="payment_scheme"][value="full"]');
            if (fullRadio) fullRadio.checked = true;
            if (hireDpHint) hireDpHint.textContent = 'Jadwal kurang dari 48 jam dari sekarang — gunakan pembayaran Lunas 100%.';
        } else if (hireDpHint) {
            hireDpHint.textContent = 'DP dihitung dari biaya jasa RuangLari saja. Sisa pelunasan jatuh tempo H-1 (24 jam sebelum sesi).';
        }
    }

    function updatePriceSummary(){
        syncSessionTypeSections();
        syncDpAvailability();

        var rate = getSelectedRate();
        var base = rate
            ? Number(rate.price)
            : Math.max({{ \App\Models\PacerRate::MIN_PRICE }}, Number(hireCustomPrice ? hireCustomPrice.value : fallbackPrice) || fallbackPrice);
        var addonsTotal = 0;
        var hasNegoAddon = false;
        var selectedAddonCount = 0;

        if (hireAddonsContainer) {
            hireAddonsContainer.querySelectorAll('input[name="addon_ids[]"]:checked').forEach(function(cb){
                selectedAddonCount++;
                var price = Number(cb.getAttribute('data-addon-price') || 0);
                addonsTotal += price;
                if (price === 0) hasNegoAddon = true;
            });
        }
        if (hirePresetAddonsContainer) {
            hirePresetAddonsContainer.querySelectorAll('input[name="addon_ids[]"]:checked').forEach(function(cb){
                selectedAddonCount++;
                var price = Number(cb.getAttribute('data-addon-price') || 0);
                addonsTotal += price;
                if (price === 0) hasNegoAddon = true;
            });
            hirePresetAddonsContainer.querySelectorAll('input[name="preset_addon_indexes[]"]:checked').forEach(function(cb){
                selectedAddonCount++;
                var idx = cb.value;
                var priceInput = hirePresetAddonsContainer.querySelector('input[data-preset-addon-price="' + idx + '"]');
                var price = priceInput && priceInput.value !== '' ? Math.max(0, Number(priceInput.value) || 0) : 0;
                addonsTotal += price;
                if (price === 0) hasNegoAddon = true;
            });
        }

        var totalService = base + addonsTotal;

        if (hireSummaryRateLabel) {
            hireSummaryRateLabel.textContent = rate ? rate.label : 'Nominal Jasa Usulan';
        }
        if (hireSummaryRatePrice) {
            hireSummaryRatePrice.textContent = formatIdr(base);
        }
        if (hireSummaryAddonsRow && hireSummaryAddonsPrice) {
            hireSummaryAddonsRow.classList.toggle('hidden', selectedAddonCount === 0);
            if (hireSummaryAddonsLabel) {
                hireSummaryAddonsLabel.textContent = hasNegoAddon ? 'Add-on dipilih (termasuk nego)' : 'Add-on dipilih';
            }
            hireSummaryAddonsPrice.textContent = addonsTotal > 0 ? formatIdr(addonsTotal) : 'Nego / tentukan pacer';
        }
        if (hireSummaryTotal) {
            hireSummaryTotal.textContent = formatIdr(totalService);
        }

        var schemeRadio = document.querySelector('input[name="payment_scheme"]:checked');
        var scheme = schemeRadio ? schemeRadio.value : 'full';
        var dpPct = scheme === 'dp_30' ? 30 : (scheme === 'dp_50' ? 50 : 0);
        if (hireSummaryDpRow && hireSummaryDpAmount && hireSummaryBalanceRow && hireSummaryBalanceAmount) {
            if (dpPct > 0) {
                var dpAmt = Math.round(totalService * (dpPct / 100));
                hireSummaryDpRow.classList.remove('hidden');
                hireSummaryBalanceRow.classList.remove('hidden');
                if (hireSummaryDpLabel) hireSummaryDpLabel.textContent = 'DP ' + dpPct + '% nanti setelah disetujui';
                hireSummaryDpAmount.textContent = formatIdr(dpAmt);
                hireSummaryBalanceAmount.textContent = formatIdr(Math.max(0, totalService - dpAmt));
            } else {
                hireSummaryDpRow.classList.add('hidden');
                hireSummaryBalanceRow.classList.add('hidden');
            }
        }

        var directTotal = 0;
        if (getBookingType() === 'race') {
            var slotChecked = document.querySelector('input[name="race_slot_status"]:checked');
            if (slotChecked && slotChecked.value === 'direct_settlement' && hireRaceSlotAmount) {
                directTotal += Math.max(0, Number(hireRaceSlotAmount.value) || 0);
            }
        }
        var travelChecked = document.querySelector('input[name="travel_accommodation_status"]:checked');
        if (travelChecked && travelChecked.value === 'direct_settlement' && hireTravelAmount) {
            directTotal += Math.max(0, Number(hireTravelAmount.value) || 0);
        }
        if (hireSummaryDirectRow && hireSummaryDirectAmount) {
            hireSummaryDirectRow.classList.toggle('hidden', directTotal <= 0);
            hireSummaryDirectAmount.textContent = formatIdr(directTotal);
        }
    }

    function renderRateAddons(skipTypeSync){
        var rate = getSelectedRate();
        if (rate && rate.distance_code && hireDistance) {
            hireDistance.value = String(rate.distance_code).toUpperCase();
        }
        if (!skipTypeSync && rate && rate.pricing_type) {
            var targetType = rate.pricing_type === 'race_package' ? 'race' : 'training';
            var typeRadio = document.querySelector('input[name="booking_type"][value="' + targetType + '"]');
            if (typeRadio) typeRadio.checked = true;
        }
        if (!hireAddonsWrapper || !hireAddonsContainer) {
            updatePriceSummary();
            return;
        }
        var addons = (rate && Array.isArray(rate.addons)) ? rate.addons : [];
        if (!addons.length) {
            hireAddonsContainer.innerHTML = '';
            hireAddonsWrapper.classList.add('hidden');
            updatePriceSummary();
            return;
        }
        hireAddonsWrapper.classList.remove('hidden');
        hireAddonsContainer.innerHTML = addons.map(function(a){
            var priceNum = Number(a.price || 0);
            var priceLabel = priceNum > 0 ? '+ ' + formatIdr(priceNum) : 'Gratis / Nego';
            return '<label class="flex items-start justify-between gap-3 p-3 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent cursor-pointer">'
                + '<span class="flex items-start gap-2.5">'
                + '<input type="checkbox" name="addon_ids[]" value="' + Number(a.id) + '" data-addon-price="' + priceNum + '" class="mt-0.5 rounded">'
                + '<span><span class="block text-xs font-semibold text-rl-text">' + escapeHtml(a.name) + '</span>'
                + (a.description ? '<span class="block text-xs text-rl-muted mt-0.5">' + escapeHtml(a.description) + '</span>' : '')
                + '</span></span>'
                + '<span class="text-xs font-mono tabular-nums font-bold text-rl-text shrink-0">' + priceLabel + '</span>'
                + '</label>';
        }).join('');
        hireAddonsContainer.querySelectorAll('input[name="addon_ids[]"]').forEach(function(cb){
            cb.addEventListener('change', updatePriceSummary);
        });
        updatePriceSummary();
    }

    if (hireCustomPrice) {
        hireCustomPrice.addEventListener('input', updatePriceSummary);
    }
    document.querySelectorAll('[data-custom-price-preset]').forEach(function(btn){
        btn.addEventListener('click', function(){
            if (hireCustomPrice) {
                hireCustomPrice.value = btn.getAttribute('data-custom-price-preset') || fallbackPrice;
                updatePriceSummary();
            }
        });
    });
    if (hirePresetAddonsContainer) {
        hirePresetAddonsContainer.querySelectorAll('input[name="addon_ids[]"]').forEach(function(cb){
            cb.addEventListener('change', updatePriceSummary);
        });
        hirePresetAddonsContainer.querySelectorAll('input[data-preset-addon-toggle]').forEach(function(cb){
            cb.addEventListener('change', function(){
                var wrap = hirePresetAddonsContainer.querySelector('[data-preset-price-wrap="' + cb.getAttribute('data-preset-addon-toggle') + '"]');
                if (wrap) wrap.classList.toggle('hidden', !cb.checked);
                updatePriceSummary();
            });
        });
        hirePresetAddonsContainer.querySelectorAll('input[data-preset-addon-price]').forEach(function(inp){
            inp.addEventListener('input', updatePriceSummary);
        });
    }
    document.querySelectorAll('input[name="booking_type"], input[name="race_slot_status"], input[name="travel_accommodation_status"], input[name="payment_scheme"]').forEach(function(el){
        el.addEventListener('change', updatePriceSummary);
    });
    if (hireSessionDate) hireSessionDate.addEventListener('change', updatePriceSummary);
    if (hireSessionTime) hireSessionTime.addEventListener('change', updatePriceSummary);
    if (hireRaceSlotAmount) hireRaceSlotAmount.addEventListener('input', updatePriceSummary);
    if (hireTravelAmount) hireTravelAmount.addEventListener('input', updatePriceSummary);

    async function shareProfile(){
        var shareData = {
            title: @json($pacer->user->name) + ' - Profil Pacer RuangLari',
            text: 'Lihat profil pacer resmi ini di RuangLari dan booking aman via escrow.',
            url: window.location.href
        };
        if (navigator.share) {
            try { await navigator.share(shareData); } catch(e){}
        } else {
            try { await navigator.clipboard.writeText(window.location.href); alert('Link profil disalin ke clipboard.'); } catch(e){}
        }
    }

    if (btnShare) btnShare.addEventListener('click', shareProfile);

    var qrContainer = document.getElementById('pacer-profile-qr-inner');
    function initQr(){
        if (qrContainer && typeof QRCode !== 'undefined' && !qrContainer.hasChildNodes()) {
            new QRCode(qrContainer, {
                text: window.location.href,
                width: 164,
                height: 164,
                colorDark: '#101713',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    }
    initQr();
    window.addEventListener('load', initQr);

    function openHireModal(preselectRateId){
        if (!hireModal || !isPacerActive) return;
        if (preselectRateId && hireRateSelect) {
            hireRateSelect.value = String(preselectRateId);
        }
        renderRateAddons(!preselectRateId);
        hireModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        setTimeout(initMeetingMap, 60);
    }

    // --- OpenStreetMap Meeting Point Picker (matching /buat-rute-lari) ---
    var meetMap = null;
    var meetMarker = null;
    var meetTileLayer = null;
    var defaultMeetLat = @json($defaultMapLat);
    var defaultMeetLng = @json($defaultMapLng);
    var currentMapTheme = document.documentElement.getAttribute('data-rl-mode') === 'dark' ? 'dark' : 'street';
    var meetPointInput = document.getElementById('hireMeetPoint');
    var meetLatInput = document.getElementById('hireMeetLat');
    var meetLngInput = document.getElementById('hireMeetLng');
    var meetCoordsLabel = document.getElementById('hireMeetCoordsLabel');
    var meetSearchInput = document.getElementById('hireMeetSearch');
    var btnMeetSearch = document.getElementById('btnMeetSearch');
    var btnMeetUseGps = document.getElementById('btnMeetUseGps');
    var meetSearchResults = document.getElementById('hireMeetSearchResults');

    function setMapTheme(theme){
        currentMapTheme = theme === 'dark' ? 'dark' : 'street';
        document.querySelectorAll('[data-map-theme]').forEach(function(btn){
            btn.classList.toggle('is-active', btn.getAttribute('data-map-theme') === currentMapTheme);
        });
        if (!meetMap) return;
        if (meetTileLayer) meetMap.removeLayer(meetTileLayer);
        if (typeof window.rlCreateTileLayer === 'function') {
            meetTileLayer = window.rlCreateTileLayer(currentMapTheme);
        } else {
            meetTileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 });
        }
        meetTileLayer.addTo(meetMap);
    }

    function updateMeetingPointCoords(lat, lng, labelText, reverseLookup){
        var fLat = Number(lat).toFixed(6);
        var fLng = Number(lng).toFixed(6);
        if (meetLatInput) meetLatInput.value = fLat;
        if (meetLngInput) meetLngInput.value = fLng;
        if (meetCoordsLabel) meetCoordsLabel.textContent = fLat + ', ' + fLng;
        if (labelText && meetPointInput) {
            meetPointInput.value = String(labelText).slice(0, 120);
        } else if (reverseLookup && meetPointInput) {
            fetch('https://nominatim.openstreetmap.org/reverse?format=json&lat=' + encodeURIComponent(fLat) + '&lon=' + encodeURIComponent(fLng) + '&zoom=17&addressdetails=1')
                .then(function(r){ return r.ok ? r.json() : null; })
                .then(function(data){
                    if (data && data.display_name) {
                        var shortName = data.display_name.split(',').slice(0, 3).join(',').trim();
                        meetPointInput.value = shortName.slice(0, 120);
                    }
                })
                .catch(function(){});
        }
    }

    function placeMeetingMarker(lat, lng, labelText, reverseLookup){
        if (!meetMap || typeof L === 'undefined') return;
        if (!meetMarker) {
            meetMarker = L.marker([lat, lng], { draggable: true }).addTo(meetMap);
            meetMarker.on('dragend', function(ev){
                var pos = ev.target.getLatLng();
                updateMeetingPointCoords(pos.lat, pos.lng, null, true);
            });
        } else {
            meetMarker.setLatLng([lat, lng]);
        }
        meetMap.setView([lat, lng], Math.max(meetMap.getZoom() || 13, 15));
        updateMeetingPointCoords(lat, lng, labelText, reverseLookup);
    }

    function initMeetingMap(){
        var mapEl = document.getElementById('hireMeetMap');
        if (!mapEl || typeof L === 'undefined') return;
        if (meetMap) {
            meetMap.invalidateSize();
            return;
        }
        var initLat = meetLatInput && meetLatInput.value ? Number(meetLatInput.value) : defaultMeetLat;
        var initLng = meetLngInput && meetLngInput.value ? Number(meetLngInput.value) : defaultMeetLng;
        meetMap = L.map(mapEl, { zoomControl: true, attributionControl: false }).setView([initLat, initLng], 14);
        setMapTheme(currentMapTheme);
        if (meetLatInput && meetLatInput.value && meetLngInput && meetLngInput.value) {
            placeMeetingMarker(initLat, initLng, null, false);
        }
        meetMap.on('click', function(e){
            placeMeetingMarker(e.latlng.lat, e.latlng.lng, null, true);
        });
    }

    document.querySelectorAll('[data-map-theme]').forEach(function(btn){
        btn.addEventListener('click', function(){
            setMapTheme(btn.getAttribute('data-map-theme'));
        });
    });

    function runMeetSearch(){
        if (!meetSearchInput || !meetSearchResults) return;
        var q = meetSearchInput.value.trim();
        if (q.length < 3) return;
        meetSearchResults.innerHTML = '<div class="px-3 py-2 text-xs text-rl-muted">Mencari lokasi...</div>';
        meetSearchResults.classList.remove('hidden');
        fetch('https://nominatim.openstreetmap.org/search?format=json&countrycodes=id&limit=5&q=' + encodeURIComponent(q))
            .then(function(r){ return r.ok ? r.json() : []; })
            .then(function(items){
                if (!Array.isArray(items) || !items.length) {
                    meetSearchResults.innerHTML = '<div class="px-3 py-2 text-xs text-rl-muted">Lokasi tidak ditemukan. Coba kata kunci lain atau klik langsung di peta.</div>';
                    return;
                }
                meetSearchResults.innerHTML = items.map(function(item){
                    var shortLabel = String(item.display_name || '').split(',').slice(0, 3).join(',').trim();
                    return '<button type="button" data-lat="' + Number(item.lat) + '" data-lng="' + Number(item.lon) + '" data-label="' + escapeHtml(shortLabel) + '" class="rl27-city-ac-item"><span class="truncate">' + escapeHtml(item.display_name) + '</span></button>';
                }).join('');
                meetSearchResults.querySelectorAll('button[data-lat]').forEach(function(btn){
                    btn.addEventListener('click', function(){
                        var lat = Number(btn.getAttribute('data-lat'));
                        var lng = Number(btn.getAttribute('data-lng'));
                        var label = btn.getAttribute('data-label') || '';
                        placeMeetingMarker(lat, lng, label, false);
                        meetSearchResults.classList.add('hidden');
                    });
                });
            })
            .catch(function(){
                meetSearchResults.innerHTML = '<div class="px-3 py-2 text-xs text-rose-400">Gagal memuat pencarian peta.</div>';
            });
    }

    if (btnMeetSearch) btnMeetSearch.addEventListener('click', runMeetSearch);
    if (meetSearchInput) {
        meetSearchInput.addEventListener('keydown', function(e){
            if (e.key === 'Enter') {
                e.preventDefault();
                runMeetSearch();
            } else if (e.key === 'Escape' && meetSearchResults) {
                meetSearchResults.classList.add('hidden');
            }
        });
    }
    if (btnMeetUseGps) {
        btnMeetUseGps.addEventListener('click', function(){
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(function(pos){
                initMeetingMap();
                placeMeetingMarker(pos.coords.latitude, pos.coords.longitude, null, true);
            });
        });
    }

    function closeHireModal(){
        if (!hireModal) return;
        hireModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    if (btnHireTop) btnHireTop.addEventListener('click', function(){ openHireModal(); });
    if (btnHireSide) btnHireSide.addEventListener('click', function(){ openHireModal(); });
    if (btnHireSticky) btnHireSticky.addEventListener('click', function(){ openHireModal(); });
    if (btnSelectFallbackRate) btnSelectFallbackRate.addEventListener('click', function(){ openHireModal(); });
    if (btnCloseHireModal) btnCloseHireModal.addEventListener('click', closeHireModal);
    if (hireOverlay) hireOverlay.addEventListener('click', closeHireModal);

    document.querySelectorAll('[data-select-rate-id]').forEach(function(btn){
        btn.addEventListener('click', function(){
            openHireModal(btn.getAttribute('data-select-rate-id'));
        });
    });

    if (hireRateSelect) {
        hireRateSelect.addEventListener('change', function(){ renderRateAddons(false); });
    }
    renderRateAddons(@json(old('booking_type') !== null));
    @if($errors->any() || session('error'))
        openHireModal();
    @endif

    if (btnProceedPayment) btnProceedPayment.addEventListener('click', function(){
        if (!hireBookingForm || !isPacerActive) return;
        if (typeof hireBookingForm.reportValidity === 'function' && !hireBookingForm.reportValidity()) {
            return;
        }
        hireBookingForm.submit();
    });

    var btnAvatarLightbox = document.getElementById('btnPacerAvatarLightbox');
    var galleryButtons = Array.prototype.slice.call(document.querySelectorAll('[data-gallery-src]'));
    var galleryModal = document.getElementById('gallery-modal');
    var galleryOverlay = document.getElementById('gallery-modal-overlay');
    var galleryStage = document.getElementById('gallery-modal-stage');
    var galleryImage = document.getElementById('gallery-image');
    var btnCloseGallery = document.getElementById('btnCloseGallery');
    var btnPrevGallery = document.getElementById('btnPrevGallery');
    var btnNextGallery = document.getElementById('btnNextGallery');
    var galleryIndex = 0;
    var isGalleryNavigationActive = false;

    function toggleGalleryNav(showNav){
        isGalleryNavigationActive = showNav;
        if (btnPrevGallery) btnPrevGallery.classList.toggle('hidden', !showNav);
        if (btnNextGallery) btnNextGallery.classList.toggle('hidden', !showNav);
    }
    function openSingleLightbox(src, altText){
        if (!galleryModal || !galleryImage || !src) return;
        toggleGalleryNav(false);
        galleryImage.src = src;
        galleryImage.alt = altText || pacerName;
        galleryModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }
    function openGalleryAt(idx){
        if (!galleryModal || !galleryImage || galleryButtons.length === 0) return;
        galleryIndex = Math.max(0, Math.min(idx, galleryButtons.length - 1));
        toggleGalleryNav(galleryButtons.length > 1);
        galleryImage.src = galleryButtons[galleryIndex].getAttribute('data-gallery-src');
        galleryImage.alt = 'Galeri ' + pacerName;
        galleryModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }
    function closeGallery(){
        if (!galleryModal) return;
        galleryModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
    function prevGallery(){
        if (!isGalleryNavigationActive || galleryButtons.length <= 1) return;
        openGalleryAt((galleryIndex - 1 + galleryButtons.length) % galleryButtons.length);
    }
    function nextGallery(){
        if (!isGalleryNavigationActive || galleryButtons.length <= 1) return;
        openGalleryAt((galleryIndex + 1) % galleryButtons.length);
    }

    if (btnAvatarLightbox) {
        btnAvatarLightbox.addEventListener('click', function(){
            openSingleLightbox(btnAvatarLightbox.getAttribute('data-avatar-lightbox-src'), 'Foto profil ' + pacerName);
        });
    }
    galleryButtons.forEach(function(btn, idx){
        btn.addEventListener('click', function(){ openGalleryAt(idx); });
    });
    if (btnCloseGallery) btnCloseGallery.addEventListener('click', closeGallery);
    if (btnPrevGallery) btnPrevGallery.addEventListener('click', prevGallery);
    if (btnNextGallery) btnNextGallery.addEventListener('click', nextGallery);
    if (galleryOverlay) galleryOverlay.addEventListener('click', closeGallery);
    if (galleryStage) {
        galleryStage.addEventListener('click', function(e){
            if (e.target === galleryStage) closeGallery();
        });
    }
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape' && hireModal && !hireModal.classList.contains('hidden')) {
            closeHireModal();
            return;
        }
        if (!galleryModal || galleryModal.classList.contains('hidden')) return;
        if (e.key === 'Escape') closeGallery();
        else if (e.key === 'ArrowLeft') prevGallery();
        else if (e.key === 'ArrowRight') nextGallery();
    });
});
</script>
@endpush
