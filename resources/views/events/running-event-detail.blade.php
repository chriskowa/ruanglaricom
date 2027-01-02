@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@php
    $eventDateObj = $event->event_date ?? $event->start_at;
    $metaDesc = \Illuminate\Support\Str::limit(trim(strip_tags((string) ($event->short_description ?? $event->full_description))), 155)
        ?: 'Informasi resmi jadwal, lokasi, kategori jarak, dan pendaftaran '.$event->name.' di RuangLari.';
    $pageTitle = $event->name . ' — Jadwal Lari Indonesia | RuangLari';

    $cityLabel = $event->city?->name;
    $venueTitle = $event->location_name ?: ($cityLabel ?: 'Lokasi Start Event');
    $venueAddr = $event->location_address ?: ($cityLabel ?? 'Indonesia');
    $locationSummary = $venueTitle;
    if ($cityLabel && $event->location_name && ! str_contains(strtolower($event->location_name), strtolower($cityLabel))) {
        $locationSummary = $event->location_name . ', ' . $cityLabel;
    }

    $startTimeFormatted = $event->start_time
        ? ($event->start_time->format('H:i') === '00:00' ? '05:00 WIB' : $event->start_time->format('H:i') . ' WIB')
        : '05:00 WIB';

    $daysUntil = $eventDateObj ? (int) now()->startOfDay()->diffInDays($eventDateObj->copy()->startOfDay(), false) : null;
    $now = now();
    $regStatusLabel = 'Pendaftaran Dibuka';
    if ($daysUntil !== null && $daysUntil < 0) {
        $regStatusLabel = 'Event Telah Berlangsung';
    } elseif ($event->registration_open_at && $now < $event->registration_open_at) {
        $regStatusLabel = 'Segera Dibuka';
    } elseif ($event->registration_close_at && $now > $event->registration_close_at) {
        $regStatusLabel = 'Pendaftaran Ditutup';
    } elseif (! $event->external_registration_link && $event->event_kind !== 'managed') {
        $regStatusLabel = 'Cek Info Penyelenggara';
    }

    $rawHeroImg = $event->getHeroImageUrl();
    $hasCustomCover = ! empty($rawHeroImg);
    $coverImg = $rawHeroImg ?: asset('images/hero/jadwal-lari.webp');
    $descriptionContent = $event->sanitized_description_html ?: ($event->full_description ?: $event->short_description);
    $hasDescription = ! empty(trim(strip_tags((string) $descriptionContent, '<img><iframe><svg><figure>')));

    $distancesList = $event->raceDistances->isNotEmpty()
        ? $event->raceDistances->pluck('name')
        : ($event->categories ? $event->categories->pluck('name') : collect());

    $eventCategories = $event->categories ? $event->categories->values() : collect();
    $hasEarlyPrice = $eventCategories->contains(fn ($c) => (int) ($c->price_early ?? 0) > 0);
    $hasLatePrice = $eventCategories->contains(fn ($c) => (int) ($c->price_late ?? 0) > 0);
    $hasCot = $eventCategories->contains(fn ($c) => (int) ($c->cutoff_minutes ?? 0) > 0);
    $hasQuota = $eventCategories->contains(fn ($c) => (int) ($c->quota ?? 0) > 0);
    $minPrice = $eventCategories
        ->flatMap(fn ($c) => [(int) ($c->price_early ?? 0), (int) ($c->price_regular ?? 0), (int) ($c->price_late ?? 0)])
        ->filter(fn ($p) => $p > 0)
        ->min();

    $regLink = $event->event_kind === 'managed'
        ? route('events.show', $event->slug)
        : $event->external_registration_link;

    $gCalUrl = null;
    if ($eventDateObj) {
        $startDate = $eventDateObj->format('Ymd');
        $startTimeStr = $event->start_time ? $event->start_time->format('H:i:s') : '05:00:00';
        $startDateTime = $startDate . 'T' . str_replace(':', '', $startTimeStr);
        $endDateTime = \Carbon\Carbon::parse($startDate . ' ' . $startTimeStr)->addHours(5)->format('Ymd\THis');
        $gCalUrl = 'https://www.google.com/calendar/render?action=TEMPLATE'
            . '&text=' . urlencode($event->name)
            . '&dates=' . $startDateTime . '/' . $endDateTime
            . '&details=' . urlencode("Event Lari: {$event->name}\nLokasi: {$locationSummary}\nInfo: {$event->public_url}")
            . '&location=' . urlencode($locationSummary)
            . '&sf=true&output=xml';
    }

    $mapLat = $event->location_lat ?: ($event->rpc_latitude ?: ($event->city?->latitude ?? null));
    $mapLng = $event->location_lng ?: ($event->rpc_longitude ?: ($event->city?->longitude ?? null));
    $googleMapsUrl = ($mapLat && $mapLng)
        ? "https://www.google.com/maps/search/?api=1&query={$mapLat},{$mapLng}"
        : 'https://www.google.com/maps/search/?api=1&query=' . urlencode($locationSummary);

    $sportsEventSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'SportsEvent',
        'name' => $event->name,
        'description' => $metaDesc,
        'startDate' => optional($eventDateObj)?->toIso8601String(),
        'image' => [$coverImg],
        'url' => url()->current(),
        'location' => [
            '@type' => 'Place',
            'name' => $venueTitle,
            'address' => $venueAddr,
        ],
        'organizer' => [
            '@type' => 'Organization',
            'name' => $event->organizer_name ?: 'Penyelenggara Event Lari',
        ],
    ];
    if (($ratingCount ?? 0) > 0) {
        $sportsEventSchema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => $ratingAverage,
            'reviewCount' => $ratingCount,
        ];
    }
@endphp

@section('title', $pageTitle)
@section('meta_title', $pageTitle)
@section('meta_description', $metaDesc)
@section('canonical_url', url()->current())
@section('og_image', $coverImg)

@push('structured_data')
<script type="application/ld+json">{!! json_encode($sportsEventSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div class="rl27-page pt-0 min-h-screen">
    {{-- =========================================================
        1. DARK EDITORIAL DETAIL HERO
    ========================================================== --}}
    <header class="rl27-detail-hero">
        <div class="rl27-hero-photo" aria-hidden="true">
            <img src="{{ asset('images/hero/jadwal-lari.webp') }}" alt="" fetchpriority="high" width="1600" height="900" onerror="this.onerror=null; this.style.display='none';">
        </div>

        <div class="rl27-container space-y-6">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[11px] rl27-mono text-slate-300">
                <a href="{{ url('/') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Beranda</a>
                <span>/</span>
                <a href="{{ route('events.index') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Jadwal Lari</a>
                @if($event->city && $event->city->seourl)
                    <span>/</span>
                    <a href="{{ route('events.city', $event->city->seourl) }}" class="hover:underline text-slate-200">{{ $event->city->name }}</a>
                @endif
                <span>/</span>
                <span class="text-white">{{ $event->name }}</span>
            </nav>

            <div class="max-w-3xl">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    @if($event->raceType)
                        <span class="px-2.5 py-1 rounded text-[11px] rl27-mono font-bold" style="background: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                            {{ $event->raceType->name }}
                        </span>
                    @endif
                    <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-700 text-[11px] rl27-mono text-white">
                        {{ $regStatusLabel }}
                    </span>
                </div>

                <h1 class="font-bold text-white" style="font-family: var(--rl27-display); font-size: clamp(34px, 5.8vw, 72px); line-height: .94; letter-spacing: -.045em;">
                    {{ $event->name }}
                </h1>
                <p class="mt-3 text-sm sm:text-base text-slate-200">{{ $locationSummary }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 border-t border-slate-700/80 pt-5 max-w-3xl">
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Tanggal Lomba</div>
                    <div class="text-sm font-bold text-white mt-1">{{ $eventDateObj ? $eventDateObj->translatedFormat('l, d F Y') : 'Menyusul' }}</div>
                </div>
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Flag Off / Start</div>
                    <div class="text-sm font-mono font-bold text-white mt-1">{{ $startTimeFormatted }}</div>
                </div>
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Kategori Jarak</div>
                    <div class="text-sm font-bold text-white mt-1">{{ $distancesList->isNotEmpty() ? $distancesList->implode(', ') : 'Lihat detail' }}</div>
                </div>
            </div>
        </div>
    </header>

    {{-- =========================================================
        2. MAIN 2-COLUMN EDITORIAL DETAIL + STICKY REGISTRATION
    ========================================================== --}}
    <section class="rl27-section">
        <div class="rl27-container rl27-detail-layout">
            {{-- Left Column: Information & Community Rating --}}
            <div class="min-w-0 space-y-10">
                {{-- Key Facts Strip --}}
                <div class="rl27-facts-strip">
                    <div>
                        <div class="rl27-mono text-[10px] text-rl-muted">Kota &amp; Venue</div>
                        <strong class="block text-base font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">{{ $cityLabel ?: $venueTitle }}</strong>
                        <span class="block text-xs text-rl-secondary mt-0.5 truncate">{{ $venueTitle }}</span>
                    </div>
                    <div>
                        <div class="rl27-mono text-[10px] text-rl-muted">Jenis Lintasan</div>
                        <strong class="block text-base font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">{{ $event->raceType?->name ?? 'Road Run' }}</strong>
                        <span class="block text-xs text-rl-secondary mt-0.5">{{ $distancesList->count() ?: 1 }} kategori tersedia</span>
                    </div>
                    <div>
                        <div class="rl27-mono text-[10px] text-rl-muted">Penyelenggara</div>
                        <strong class="block text-base font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">{{ $event->organizer_name ?: 'Penyelenggara Resmi' }}</strong>
                        <span class="block text-xs text-rl-secondary mt-0.5">{{ $event->event_kind === 'managed' ? 'Terverifikasi RuangLari EO' : 'Direktori Event' }}</span>
                    </div>
                </div>

                {{-- Featured Event Poster (Displayed cleanly above description instead of cropped hero background) --}}
                @if($hasCustomCover)
                    <figure class="rounded-lg border border-[var(--rl27-line)] p-3 sm:p-4 overflow-hidden" style="background: var(--rl27-card);">
                        <a href="{{ $coverImg }}" target="_blank" rel="noopener noreferrer" class="block">
                            <img src="{{ $coverImg }}"
                                 alt="Poster {{ $event->name }}"
                                 loading="eager"
                                 decoding="async"
                                 class="rounded-md"
                                 style="max-height: 680px; width: auto; max-width: 100%; object-fit: contain; display: block; margin: 0 auto;"
                                 onerror="this.closest('figure').style.display='none';">
                        </a>
                    </figure>
                @endif

                {{-- Overview / Full Description --}}
                <section class="space-y-4">
                    <div class="rl27-eyebrow">Tentang Event</div>
                    <h2 class="text-2xl sm:text-3xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Informasi &amp; Ketentuan</h2>
                    @if($hasDescription)
                        <div class="rl27-article-body">
                            {!! $descriptionContent !!}
                        </div>
                    @else
                        <p class="text-sm text-rl-secondary leading-relaxed">
                            Informasi detail mengenai rute, pengambilan race pack, dan ketentuan resmi dapat dilihat langsung pada halaman pendaftaran penyelenggara {{ $event->name }}.
                        </p>
                    @endif
                </section>

                {{-- Available Distances / Structured Pricing Table --}}
                @if($eventCategories->isNotEmpty())
                    <section class="space-y-4">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <div class="rl27-eyebrow">Kategori &amp; Biaya</div>
                                <h2 class="text-2xl font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">Tabel Harga &amp; Kategori Lomba</h2>
                            </div>
                            <span class="rl27-mono text-[10px] text-rl-muted">{{ $eventCategories->count() }} kategori</span>
                        </div>

                        <div class="rl27-price-table-wrap">
                            <table class="rl27-price-table">
                                <thead>
                                    <tr>
                                        <th>Kategori</th>
                                        <th>Jarak</th>
                                        @if($hasEarlyPrice)
                                            <th class="text-right">Early Bird</th>
                                        @endif
                                        <th class="text-right">Reguler</th>
                                        @if($hasLatePrice)
                                            <th class="text-right">Late</th>
                                        @endif
                                        @if($hasCot)
                                            <th class="text-right">COT</th>
                                        @endif
                                        @if($hasQuota)
                                            <th class="text-right">Kuota</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($eventCategories as $cat)
                                        <tr>
                                            <td class="font-bold text-rl-text">{{ $cat->name }}</td>
                                            <td class="font-mono text-xs text-rl-secondary">
                                                {{ $cat->distance_km ? rtrim(rtrim(number_format((float) $cat->distance_km, 1, '.', ''), '0'), '.') . ' KM' : '-' }}
                                            </td>
                                            @if($hasEarlyPrice)
                                                <td class="text-right font-mono font-bold">
                                                    {{ (int) ($cat->price_early ?? 0) > 0 ? 'Rp'.number_format((int) $cat->price_early, 0, ',', '.') : '-' }}
                                                </td>
                                            @endif
                                            <td class="text-right font-mono font-bold">
                                                {{ (int) ($cat->price_regular ?? 0) > 0 ? 'Rp'.number_format((int) $cat->price_regular, 0, ',', '.') : 'Cek Penyelenggara' }}
                                            </td>
                                            @if($hasLatePrice)
                                                <td class="text-right font-mono text-rl-secondary">
                                                    {{ (int) ($cat->price_late ?? 0) > 0 ? 'Rp'.number_format((int) $cat->price_late, 0, ',', '.') : '-' }}
                                                </td>
                                            @endif
                                            @if($hasCot)
                                                <td class="text-right font-mono text-xs text-rl-secondary">
                                                    {{ (int) ($cat->cutoff_minutes ?? 0) > 0 ? $cat->cutoff_minutes.' mnt' : '-' }}
                                                </td>
                                            @endif
                                            @if($hasQuota)
                                                <td class="text-right font-mono text-xs text-rl-secondary">
                                                    {{ (int) ($cat->quota ?? 0) > 0 ? number_format((int) $cat->quota) : '-' }}
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @elseif($distancesList->isNotEmpty())
                    <section class="space-y-4">
                        <div class="rl27-eyebrow">Kategori Lomba</div>
                        <h2 class="text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Jarak Tersedia</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach($distancesList as $dName)
                                <div class="rounded-lg bg-rl-surface border border-rl-border p-4 flex items-center justify-between gap-2">
                                    <span class="font-bold text-rl-text" style="font-family: var(--rl27-display);">{{ $dName }}</span>
                                    <span class="rl27-mono text-[10px] text-rl-muted">JARAK</span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Venue Location Card --}}
                <section class="rounded-lg bg-rl-surface border border-rl-border p-6 space-y-3">
                    <div class="rl27-eyebrow">Lokasi Venue</div>
                    <h2 class="text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">{{ $venueTitle }}</h2>
                    <p class="text-sm text-rl-secondary">{{ $venueAddr }}</p>
                    <div class="pt-2">
                        <a href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer" class="rl27-btn rl27-btn-outline !min-h-[42px] !text-xs">
                            Buka di Google Maps <span class="rl27-arrow">&nearr;</span>
                        </a>
                    </div>
                </section>

                {{-- Community Rating & Share Row --}}
                <section class="rounded-lg bg-rl-surface border border-rl-border p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="rl27-mono text-[10px] text-rl-muted">RATING KOMUNITAS</div>
                            <div class="text-lg font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">
                                <span id="rl27-rating-avg">{{ number_format((float) ($ratingAverage ?? 0), 1) }}</span> / 5.0
                                <span class="text-xs font-normal text-rl-muted">(<span id="rl27-rating-cnt">{{ (int) ($ratingCount ?? 0) }}</span> suara)</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5" role="group" aria-label="Beri rating event ini">
                            @for($star = 1; $star <= 5; $star++)
                                <button type="button"
                                        data-rate-star="{{ $star }}"
                                        class="w-9 h-9 rounded-md border border-rl-border bg-rl-surface-2 hover:bg-rl-accent hover:text-rl-accent-fg hover:border-rl-accent font-mono text-xs font-bold text-rl-text transition-colors cursor-pointer"
                                        aria-label="Beri nilai {{ $star }} dari 5">
                                    {{ $star }}
                                </button>
                            @endfor
                        </div>
                    </div>
                    <div id="rl27-rating-msg" class="hidden text-xs font-semibold text-rl-accent"></div>

                    <div class="pt-4 border-t border-rl-border flex flex-wrap items-center justify-between gap-3">
                        <span class="rl27-mono text-[10px] text-rl-muted">Bagikan Jadwal Ini</span>
                        <div class="flex flex-wrap gap-2">
                            <a href="https://wa.me/?text={{ urlencode($event->name . ' - ' . url()->current()) }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-md border border-rl-border bg-rl-surface-2 text-xs font-semibold text-rl-text hover:border-rl-accent">
                                WhatsApp
                            </a>
                            <button type="button" id="rl27-event-copy-btn" data-url="{{ url()->current() }}" class="px-3 py-1.5 rounded-md border border-rl-border bg-rl-surface-2 text-xs font-semibold text-rl-text hover:border-rl-accent cursor-pointer">
                                Salin Link
                            </button>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Right Sticky Floating Sidebar: Registration Handoff + Countdown --}}
            <aside class="rl27-sticky-aside space-y-5">
                <div class="rounded-lg bg-rl-surface border border-rl-border-strong p-6 space-y-5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="rl27-mono text-[10px] text-rl-muted">PENDAFTARAN</span>
                        <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] rl27-mono font-bold text-rl-text">{{ $regStatusLabel }}</span>
                    </div>

                    <div class="py-2 border-y border-rl-border">
                        <div class="rl27-mono text-[10px] text-rl-muted">BIAYA MULAI DARI</div>
                        <div class="text-2xl font-bold text-rl-text mt-1 font-mono tabular-nums" style="font-family: var(--rl27-display);">
                            {{ $minPrice ? 'Rp'.number_format((int) $minPrice, 0, ',', '.') : 'Cek Penyelenggara' }}
                        </div>
                    </div>

                    <div class="divide-y divide-rl-border text-xs">
                        <div class="flex justify-between gap-3 py-2.5">
                            <span class="text-rl-muted">Tanggal</span>
                            <strong class="text-rl-text text-right">{{ $eventDateObj ? $eventDateObj->translatedFormat('d M Y') : 'TBA' }}</strong>
                        </div>
                        <div class="flex justify-between gap-3 py-2.5">
                            <span class="text-rl-muted">Flag Off</span>
                            <strong class="text-rl-text font-mono">{{ $startTimeFormatted }}</strong>
                        </div>
                        <div class="flex justify-between gap-3 py-2.5">
                            <span class="text-rl-muted">Lokasi</span>
                            <strong class="text-rl-text text-right">{{ $cityLabel ?: $venueTitle }}</strong>
                        </div>
                        @if($distancesList->isNotEmpty())
                            <div class="flex justify-between gap-3 py-2.5">
                                <span class="text-rl-muted">Jarak</span>
                                <strong class="text-rl-text text-right">{{ $distancesList->implode(', ') }}</strong>
                            </div>
                        @endif
                    </div>

                    @if($regLink)
                        <a href="{{ $regLink }}"
                           @if($event->event_kind !== 'managed') target="_blank" rel="noopener noreferrer" @endif
                           class="rl27-btn rl27-btn-primary w-full">
                            {{ $event->event_kind === 'managed' ? 'Daftar Event Sekarang' : 'Kunjungi Pendaftaran Resmi' }} <span class="rl27-arrow">&nearr;</span>
                        </a>
                    @else
                        <div class="rounded-md bg-rl-surface-2 border border-rl-border p-3 text-xs text-rl-secondary text-center">
                            Tautan pendaftaran resmi belum tersedia dari penyelenggara.
                        </div>
                    @endif

                    <div class="pt-3 border-t border-rl-border space-y-2.5">
                        @php
                            $remActive = !empty($eventReminder);
                            $remEmail = $eventReminder ? (bool) $eventReminder->notify_email : true;
                            $remPush = $eventReminder ? (bool) $eventReminder->notify_push : true;
                        @endphp
                        <button
                            type="button"
                            id="rl27-reminder-btn"
                            data-auth="{{ auth()->check() ? '1' : '0' }}"
                            data-active="{{ $remActive ? '1' : '0' }}"
                            data-endpoint="{{ route('running-event.reminder.toggle', $event->slug) }}"
                            class="w-full px-4 py-2.5 rounded-md border text-xs font-bold transition-colors flex items-center justify-center gap-2 cursor-pointer {{ $remActive ? 'bg-lime-400 border-lime-400 text-slate-950' : 'bg-rl-surface-2 border-rl-border-strong text-rl-text hover:border-rl-accent' }}"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="{{ $remActive ? 'currentColor' : 'none' }}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9" />
                            </svg>
                            <span id="rl27-reminder-label">{{ $remActive ? 'Pengingat Aktif' : 'Ingatkan Saya' }}</span>
                        </button>

                        @auth
                            <div id="rl27-reminder-prefs" class="{{ $remActive ? '' : 'hidden' }} rounded-md bg-rl-surface-2 border border-rl-border p-3 space-y-2 text-xs">
                                <div class="text-[11px] font-semibold text-rl-text">Kirim pengingat (buka daftar, H-7 &amp; H-1) lewat:</div>
                                <label class="flex items-center gap-2 text-rl-secondary cursor-pointer">
                                    <input type="checkbox" id="rl27-rem-email" {{ $remEmail ? 'checked' : '' }} class="rounded border-slate-500">
                                    <span>Email ({{ auth()->user()->email }})</span>
                                </label>
                                <label class="flex items-center gap-2 text-rl-secondary cursor-pointer">
                                    <input type="checkbox" id="rl27-rem-push" {{ $remPush ? 'checked' : '' }} class="rounded border-slate-500">
                                    <span>Push Notifikasi Aplikasi Mobile</span>
                                </label>
                            </div>
                        @else
                            <p class="text-[11px] text-rl-muted leading-relaxed">
                                Perlu masuk atau buat akun untuk mengaktifkan pengingat email &amp; notifikasi mobile.
                            </p>
                        @endauth
                        <div id="rl27-reminder-msg" class="hidden text-xs font-semibold text-rl-secondary"></div>

                        @if($gCalUrl)
                            <a href="{{ $gCalUrl }}" target="_blank" rel="noopener noreferrer" class="block w-full text-left py-1.5 text-xs font-semibold text-rl-secondary hover:text-rl-accent transition-colors">
                                + Simpan ke Google Calendar
                            </a>
                        @endif
                        <button type="button" id="rl27-copy-venue-btn" data-venue="{{ $locationSummary }}" class="block w-full text-left py-1.5 text-xs font-semibold text-rl-secondary hover:text-rl-accent transition-colors cursor-pointer">
                            Salin Alamat Venue
                        </button>
                        <button type="button" id="rl27-open-report-btn" class="block w-full text-left py-1.5 text-xs font-semibold text-rose-400 hover:underline transition-colors cursor-pointer">
                            Laporkan Event / Info Salah
                        </button>
                    </div>
                </div>

                @if($eventDateObj && ($daysUntil === null || $daysUntil >= 0))
                    <div class="rounded-lg p-5 text-white space-y-3" style="background: var(--rl27-ink); border: 1px solid #24332a;">
                        <div class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">HITUNG MUNDUR RACE DAY</div>
                        <div class="grid grid-cols-4 gap-2 text-center" data-rl27-countdown="{{ $eventDateObj->toIso8601String() }}">
                            <div class="rounded bg-slate-900/80 py-2.5"><strong data-d class="block text-xl font-bold font-mono text-white">00</strong><span class="text-[9px] rl27-mono text-slate-400">HARI</span></div>
                            <div class="rounded bg-slate-900/80 py-2.5"><strong data-h class="block text-xl font-bold font-mono text-white">00</strong><span class="text-[9px] rl27-mono text-slate-400">JAM</span></div>
                            <div class="rounded bg-slate-900/80 py-2.5"><strong data-m class="block text-xl font-bold font-mono text-white">00</strong><span class="text-[9px] rl27-mono text-slate-400">MNT</span></div>
                            <div class="rounded bg-slate-900/80 py-2.5"><strong data-s class="block text-xl font-bold font-mono text-white">00</strong><span class="text-[9px] rl27-mono text-slate-400">DTK</span></div>
                        </div>
                    </div>
                @endif

                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-2">
                    <div class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">PERSIAPAN RACE</div>
                    <p class="text-sm font-bold text-rl-text" style="font-family: var(--rl27-display);">Butuh jadwal latihan menuju race ini?</p>
                    <a href="{{ route('programs.realistic') }}" class="inline-block text-xs font-bold text-rl-accent hover:underline">
                        Buat Program Latihan Gratis &rarr;
                    </a>
                </div>

                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-2">
                    <div class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">PACER MARKETPLACE</div>
                    <p class="text-sm font-bold text-rl-text" style="font-family: var(--rl27-display);">Ingin jaga pace dan raih target PB di event ini?</p>
                    <p class="text-xs text-rl-secondary leading-relaxed">Sewa pacer terverifikasi dengan escrow aman dan dukungan water station.</p>
                    <a href="{{ route('pacer.index', array_filter(['city_id' => $event->city_id])) }}" class="inline-block text-xs font-bold text-rl-accent hover:underline">
                        Cari Pacer untuk Event Ini &rarr;
                    </a>
                </div>
            </aside>
        </div>
    </section>

    {{-- =========================================================
        3. RELATED EVENTS
    ========================================================== --}}
    @if(isset($relatedEvents) && $relatedEvents->isNotEmpty())
        <section class="rl27-section rl27-section--alt">
            <div class="rl27-container">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
                    <div>
                        <div class="rl27-eyebrow">Agenda Lainnya</div>
                        <h2 class="text-2xl sm:text-3xl font-bold text-rl-text mt-2" style="font-family: var(--rl27-display);">Event Serupa Mendatang</h2>
                    </div>
                    <a href="{{ route('events.index') }}" class="text-xs rl27-mono font-bold text-rl-text hover:text-rl-accent">
                        Semua Jadwal Lari &rarr;
                    </a>
                </div>

                <div class="rl27-related-grid">
                    @foreach($relatedEvents as $rel)
                        <a href="{{ $rel->public_url }}" class="group rounded-lg bg-rl-surface border border-rl-border hover:border-rl-accent p-5 flex flex-col justify-between transition-colors">
                            <div>
                                <div class="rl27-mono text-[10px] text-rl-muted">
                                    {{ $rel->event_date ? $rel->event_date->translatedFormat('d M Y') : 'TBA' }} &middot; {{ $rel->city?->name ?? 'Indonesia' }}
                                </div>
                                <h3 class="mt-2 text-lg font-bold text-rl-text group-hover:text-rl-accent transition-colors" style="font-family: var(--rl27-display);">
                                    {{ $rel->name }}
                                </h3>
                            </div>
                            <span class="mt-4 inline-block text-xs rl27-mono font-bold text-rl-secondary group-hover:text-rl-accent">
                                Lihat Detail &nearr;
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Report Event Modal --}}
    <div id="rl27-report-modal"
         class="fixed inset-0 z-50 hidden flex items-center justify-center p-4"
         style="background: rgba(10, 17, 13, 0.86);"
         role="dialog"
         aria-modal="true"
         aria-labelledby="rl27-report-title">
        <div class="w-full max-w-md rounded-lg border border-[var(--rl27-line-strong)] p-6 space-y-4"
             style="background: var(--rl27-card); color: var(--rl27-text);">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="rl27-report-title" class="text-lg font-bold" style="color: var(--rl27-text);">Laporkan Event</h3>
                    <p class="text-xs mt-1" style="color: var(--rl27-muted);">
                        Bantu kami menjaga jadwal tetap akurat bila ada perubahan tanggal, lokasi, link daftar mati, atau info palsu.
                    </p>
                </div>
                <button type="button" id="rl27-close-report-btn" class="text-xl leading-none bg-transparent border-0 cursor-pointer" style="color: var(--rl27-muted);" aria-label="Tutup">&times;</button>
            </div>

            <form id="rl27-report-form" class="space-y-3" data-endpoint="{{ route('running-event.report', $event->slug) }}">
                <div>
                    <label for="rl27-report-reason" class="block text-xs font-semibold mb-1.5" style="color: var(--rl27-secondary);">Alasan Laporan</label>
                    <select id="rl27-report-reason" name="reason" class="w-full rounded-md px-3 py-2.5 text-sm" style="background: var(--rl-bg); color: var(--rl27-text); border: 1px solid var(--rl27-line-strong);">
                        @foreach(\App\Models\RunningEventReport::REASONS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="rl27-report-details" class="block text-xs font-semibold mb-1.5" style="color: var(--rl27-secondary);">Keterangan / Koreksi</label>
                    <textarea id="rl27-report-details" name="details" rows="3" required minlength="10" placeholder="Contoh: Tanggal mundur ke 14 Februari 2027 sesuai IG resmi penyelenggara." class="w-full rounded-md px-3 py-2.5 text-sm" style="background: var(--rl-bg); color: var(--rl27-text); border: 1px solid var(--rl27-line-strong);"></textarea>
                </div>
                <div>
                    <label for="rl27-report-contact" class="block text-xs font-semibold mb-1.5" style="color: var(--rl27-secondary);">Kontak Pelapor (Opsional)</label>
                    <input id="rl27-report-contact" name="reporter_contact" type="text" placeholder="Email atau WhatsApp untuk konfirmasi" class="w-full rounded-md px-3 py-2.5 text-sm" style="background: var(--rl-bg); color: var(--rl27-text); border: 1px solid var(--rl27-line-strong);">
                </div>
                <div id="rl27-report-msg" class="hidden rounded-md px-3 py-2.5 text-xs font-medium"></div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" id="rl27-cancel-report-btn" class="px-4 py-2 rounded-md text-xs font-semibold cursor-pointer" style="background: var(--rl27-card-2); color: var(--rl27-text); border: 1px solid var(--rl27-line-strong);">
                        Tutup
                    </button>
                    <button type="submit" id="rl27-submit-report-btn" class="px-4 py-2 rounded-md text-xs font-bold cursor-pointer" style="background: var(--rl-accent); color: var(--rl-accent-fg);">
                        Kirim Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Live Countdown
    document.querySelectorAll('[data-rl27-countdown]').forEach((box) => {
        const target = new Date(box.dataset.rl27Countdown).getTime();
        const dEl = box.querySelector('[data-d]');
        const hEl = box.querySelector('[data-h]');
        const mEl = box.querySelector('[data-m]');
        const sEl = box.querySelector('[data-s]');
        const tick = () => {
            let diff = Math.max(0, target - Date.now());
            const d = Math.floor(diff / 86400000); diff %= 86400000;
            const h = Math.floor(diff / 3600000); diff %= 3600000;
            const m = Math.floor(diff / 60000); diff %= 60000;
            const s = Math.floor(diff / 1000);
            if (dEl) dEl.textContent = String(d).padStart(2, '0');
            if (hEl) hEl.textContent = String(h).padStart(2, '0');
            if (mEl) mEl.textContent = String(m).padStart(2, '0');
            if (sEl) sEl.textContent = String(s).padStart(2, '0');
        };
        tick();
        setInterval(tick, 1000);
    });

    // Wrap plain description HTML tables in responsive horizontal scroll container & upgrade header row styling
    document.querySelectorAll('.rl27-article-body table').forEach((tbl) => {
        if (!tbl.closest('figure.table') && !tbl.closest('.rl27-table-scroll')) {
            const wrap = document.createElement('div');
            wrap.className = 'rl27-table-scroll';
            tbl.parentNode.insertBefore(wrap, tbl);
            wrap.appendChild(tbl);
        }
        // If imported table has no <th>, promote first row cells to <th> so pricing header stays crisp
        if (!tbl.querySelector('th')) {
            const firstRow = tbl.querySelector('tr');
            if (firstRow) {
                [...firstRow.children].forEach((cell) => {
                    if (cell.tagName === 'TD') {
                        const th = document.createElement('th');
                        th.innerHTML = cell.innerHTML;
                        cell.replaceWith(th);
                    }
                });
            }
        }
    });

    // Copy Link & Copy Venue
    const copyBtn = document.getElementById('rl27-event-copy-btn');
    copyBtn?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(copyBtn.dataset.url || window.location.href);
            copyBtn.textContent = 'Tersalin!';
            setTimeout(() => { copyBtn.textContent = 'Salin Link'; }, 1800);
        } catch (e) {}
    });

    const copyVenueBtn = document.getElementById('rl27-copy-venue-btn');
    copyVenueBtn?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(copyVenueBtn.dataset.venue || '');
            copyVenueBtn.textContent = 'Alamat venue tersalin!';
            setTimeout(() => { copyVenueBtn.textContent = 'Salin Alamat Venue'; }, 1800);
        } catch (e) {}
    });

    // Event Reminder ("Ingatkan Saya")
    const remBtn = document.getElementById('rl27-reminder-btn');
    const remLabel = document.getElementById('rl27-reminder-label');
    const remPrefs = document.getElementById('rl27-reminder-prefs');
    const remEmail = document.getElementById('rl27-rem-email');
    const remPush = document.getElementById('rl27-rem-push');
    const remMsg = document.getElementById('rl27-reminder-msg');

    function setRemMessage(text) {
        if (!remMsg) return;
        remMsg.textContent = text || '';
        remMsg.classList.toggle('hidden', !text);
    }

    function applyRemState(active) {
        if (!remBtn) return;
        remBtn.dataset.active = active ? '1' : '0';
        if (remLabel) remLabel.textContent = active ? 'Pengingat Aktif' : 'Ingatkan Saya';
        remBtn.classList.toggle('bg-lime-400', active);
        remBtn.classList.toggle('border-lime-400', active);
        remBtn.classList.toggle('text-slate-950', active);
        remBtn.classList.toggle('bg-rl-surface-2', !active);
        remBtn.classList.toggle('border-rl-border-strong', !active);
        remBtn.classList.toggle('text-rl-text', !active);
        if (remPrefs) remPrefs.classList.toggle('hidden', !active);
        const svg = remBtn.querySelector('svg');
        if (svg) svg.setAttribute('fill', active ? 'currentColor' : 'none');
    }

    async function postReminder(updateOnly = false) {
        if (!remBtn) return;
        remBtn.disabled = true;
        setRemMessage('');
        try {
            const res = await fetch(remBtn.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    notify_email: remEmail ? remEmail.checked : true,
                    notify_push: remPush ? remPush.checked : true,
                    update_only: updateOnly
                })
            });
            const data = await res.json().catch(() => ({}));
            if (res.status === 401 || data.requires_auth) {
                if (typeof window.openLoginModal === 'function') {
                    window.openLoginModal(window.location.href);
                } else {
                    window.location.href = @json(route('login'));
                }
                return;
            }
            if (!res.ok) {
                setRemMessage(data.message || 'Gagal menyimpan pengingat.');
                return;
            }
            applyRemState(Boolean(data.active));
            setRemMessage(data.message || '');
        } catch (e) {
            setRemMessage('Gagal terhubung ke server.');
        } finally {
            remBtn.disabled = false;
        }
    }

    remBtn?.addEventListener('click', () => {
        if (remBtn.dataset.auth !== '1') {
            if (typeof window.openLoginModal === 'function') {
                window.openLoginModal(window.location.href);
            } else {
                window.location.href = @json(route('login'));
            }
            return;
        }
        postReminder(false);
    });
    remEmail?.addEventListener('change', () => postReminder(true));
    remPush?.addEventListener('change', () => postReminder(true));

    // Report Event Modal Handler
    const reportModal = document.getElementById('rl27-report-modal');
    const openReportBtn = document.getElementById('rl27-open-report-btn');
    const closeReportBtn = document.getElementById('rl27-close-report-btn');
    const cancelReportBtn = document.getElementById('rl27-cancel-report-btn');
    const reportForm = document.getElementById('rl27-report-form');
    const reportMsg = document.getElementById('rl27-report-msg');
    const submitReportBtn = document.getElementById('rl27-submit-report-btn');

    function closeReportModal() {
        reportModal?.classList.add('hidden');
    }

    openReportBtn?.addEventListener('click', () => {
        if (reportMsg) {
            reportMsg.classList.add('hidden');
            reportMsg.textContent = '';
        }
        reportModal?.classList.remove('hidden');
    });
    closeReportBtn?.addEventListener('click', closeReportModal);
    cancelReportBtn?.addEventListener('click', closeReportModal);
    reportModal?.addEventListener('click', (e) => {
        if (e.target === reportModal) closeReportModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && reportModal && !reportModal.classList.contains('hidden')) {
            closeReportModal();
        }
    });

    reportForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!reportMsg || !submitReportBtn) return;

        const reason = document.getElementById('rl27-report-reason')?.value || 'other';
        const details = (document.getElementById('rl27-report-details')?.value || '').trim();
        const reporter_contact = (document.getElementById('rl27-report-contact')?.value || '').trim();

        if (details.length < 10) {
            reportMsg.className = 'rounded-md px-3 py-2.5 text-xs font-medium bg-rose-950 border border-rose-500 text-rose-100';
            reportMsg.textContent = 'Keterangan minimal 10 karakter.';
            return;
        }

        submitReportBtn.disabled = true;
        submitReportBtn.textContent = 'Mengirim...';
        try {
            const res = await fetch(reportForm.dataset.endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({ reason, details, reporter_contact })
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
                reportMsg.className = 'rounded-md px-3 py-2.5 text-xs font-medium bg-slate-900 border border-lime-400 text-white';
                reportMsg.textContent = data.message || 'Laporan berhasil dikirim.';
                reportForm.reset();
            } else {
                reportMsg.className = 'rounded-md px-3 py-2.5 text-xs font-medium bg-rose-950 border border-rose-500 text-rose-100';
                reportMsg.textContent = data.message || 'Gagal mengirim laporan. Periksa kembali isian kamu.';
            }
        } catch (err) {
            reportMsg.className = 'rounded-md px-3 py-2.5 text-xs font-medium bg-rose-950 border border-rose-500 text-rose-100';
            reportMsg.textContent = 'Gagal terhubung ke server. Coba lagi.';
        } finally {
            submitReportBtn.disabled = false;
            submitReportBtn.textContent = 'Kirim Laporan';
        }
    });

    // Star Rating API
    document.querySelectorAll('[data-rate-star]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const rating = parseInt(btn.dataset.rateStar, 10);
            const msgEl = document.getElementById('rl27-rating-msg');
            try {
                const res = await fetch(@json(route('api.running-events.rating.store', $event->slug)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ rating })
                });
                const data = await res.json();
                if (res.ok) {
                    if (data.average !== undefined) document.getElementById('rl27-rating-avg').textContent = Number(data.average).toFixed(1);
                    if (data.count !== undefined) document.getElementById('rl27-rating-cnt').textContent = String(data.count);
                    if (msgEl) { msgEl.textContent = 'Terima kasih! Penilaian kamu telah tersimpan.'; msgEl.classList.remove('hidden'); }
                } else if (msgEl) {
                    msgEl.textContent = data.message || 'Gagal menyimpan rating.';
                    msgEl.classList.remove('hidden');
                }
            } catch (e) {}
        });
    });
})();
</script>
@endpush
