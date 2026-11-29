@php
    $eventDateObj = $event->event_date ?? $event->start_at;
    $metaDesc = Str::limit(trim(strip_tags((string) ($event->short_description ?? $event->full_description))), 155);
    $pageTitle = $event->name . ' - Jadwal Lari Indonesia | Ruang Lari';

    $cityCoordinatesFallback = [
        'jakarta' => [-6.2088, 106.8456],
        'dki jakarta' => [-6.2088, 106.8456],
        'bandung' => [-6.9175, 107.6191],
        'surabaya' => [-7.2575, 112.7521],
        'yogyakarta' => [-7.7956, 110.3695],
        'jogja' => [-7.7956, 110.3695],
        'sleman' => [-7.7167, 110.3556],
        'bantul' => [-7.8933, 110.3347],
        'semarang' => [-6.9667, 110.4167],
        'bogor' => [-6.5971, 106.8060],
        'tangerang' => [-6.1783, 106.6319],
        'tangerang selatan' => [-6.2888, 106.7179],
        'bekasi' => [-6.2383, 106.9756],
        'depok' => [-6.4025, 106.7942],
        'malang' => [-7.9666, 112.6326],
        'bali' => [-8.6705, 115.2126],
        'denpasar' => [-8.6705, 115.2126],
        'badung' => [-8.5819, 115.1771],
        'solo' => [-7.5755, 110.8243],
        'surakarta' => [-7.5755, 110.8243],
        'medan' => [3.5952, 98.6722],
        'makassar' => [-5.1477, 119.4327],
        'balikpapan' => [-1.2379, 116.8529],
        'samarinda' => [-0.5022, 117.1536],
        'batam' => [1.1301, 104.0529],
        'palembang' => [-2.9761, 104.7754],
        'pekanbaru' => [0.5071, 101.4478],
        'lampung' => [-5.4500, 105.2667],
        'bandar lampung' => [-5.4500, 105.2667],
        'padang' => [-0.9471, 100.4172],
        'pontianak' => [-0.0263, 109.3425],
        'banjarmasin' => [-3.3194, 114.5908],
        'manado' => [1.4748, 124.8421],
        'mataram' => [-8.5833, 116.1167],
        'lombok' => [-8.5833, 116.1167],
        'kupang' => [-10.1772, 123.6070],
        'cirebon' => [-6.7320, 108.5523],
        'tasikmalaya' => [-7.3274, 108.2207],
        'sukabumi' => [-6.9277, 106.9300],
        'magelang' => [-7.4706, 110.2178],
    ];

    $hasExactCoordinates = !empty($event->location_lat) && !empty($event->location_lng);
    $detailMapLat = $event->location_lat ?: ($event->rpc_latitude ?: ($event->city?->latitude ?? null));
    $detailMapLng = $event->location_lng ?: ($event->rpc_longitude ?: ($event->city?->longitude ?? null));

    if (!$detailMapLat || !$detailMapLng) {
        $cityNameLower = strtolower(trim($event->city?->name ?? ''));
        if (!$cityNameLower && $event->location_name) {
            $cityNameLower = strtolower(trim($event->location_name));
        }
        foreach ($cityCoordinatesFallback as $k => $coords) {
            if (str_contains($cityNameLower, $k)) {
                $detailMapLat = $coords[0];
                $detailMapLng = $coords[1];
                break;
            }
        }
    }

    if (!$detailMapLat || !$detailMapLng) {
        $detailMapLat = -6.2088;
        $detailMapLng = 106.8456;
    }

    $detailZoom = $hasExactCoordinates ? 15 : 13;
    $cityLabel = $event->city?->name;
    $venueTitle = $event->location_name ?: ($cityLabel ?: 'Lokasi Start Event');
    $venueAddr = $event->location_address ?: ($cityLabel ?? 'Indonesia');
    $locationSummary = $venueTitle;
    if ($cityLabel && $event->location_name && !str_contains(strtolower($event->location_name), strtolower($cityLabel))) {
        $locationSummary = $event->location_name . ', ' . $cityLabel;
    }

    $startTimeFormatted = $event->start_time
        ? ($event->start_time->format('H:i') === '00:00' ? '05:00 WIB' : $event->start_time->format('H:i') . ' WIB')
        : '05:00 WIB';

    $daysUntil = $eventDateObj ? (int) now()->startOfDay()->diffInDays($eventDateObj->copy()->startOfDay(), false) : null;
    $countdownLabel = null;
    $countdownClass = 'bg-slate-800 text-slate-200';
    if ($daysUntil !== null) {
        if ($daysUntil > 0) {
            $countdownLabel = $daysUntil . ' hari lagi';
            $countdownClass = 'bg-slate-800 text-neon';
        } elseif ($daysUntil === 0) {
            $countdownLabel = 'Hari ini';
            $countdownClass = 'bg-emerald-950 text-emerald-200 border border-emerald-800';
        } else {
            $countdownLabel = 'Selesai';
            $countdownClass = 'bg-slate-800 text-slate-300';
        }
    }

    $now = now();
    $regStatusLabel = 'Pendaftaran Dibuka';
    $regStatusTone = 'text-neon';
    if ($daysUntil !== null && $daysUntil < 0) {
        $regStatusLabel = 'Event Telah Berlangsung';
        $regStatusTone = 'text-slate-300';
    } elseif ($event->registration_open_at && $now < $event->registration_open_at) {
        $regStatusLabel = 'Segera Dibuka';
        $regStatusTone = 'text-amber-300';
    } elseif ($event->registration_close_at && $now > $event->registration_close_at) {
        $regStatusLabel = 'Pendaftaran Ditutup';
        $regStatusTone = 'text-rose-300';
    } elseif (!$event->external_registration_link) {
        $regStatusLabel = 'Link Pendaftaran Menyusul';
        $regStatusTone = 'text-slate-300';
    }

    $descriptionContent = $event->sanitized_description_html ?: ($event->full_description ?: $event->short_description);
    $hasDescription = !empty(trim(strip_tags((string) $descriptionContent, '<img><iframe><svg><figure><oembed>')));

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

    $googleMapsUrl = "https://www.google.com/maps/search/?api=1&query={$detailMapLat},{$detailMapLng}";
@endphp

@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true])

@section('title', $pageTitle)
@section('meta_title', $pageTitle)
@section('meta_description', $metaDesc ?: 'Informasi lengkap jadwal lari, lokasi start, kategori jarak, dan pendaftaran ' . $event->name . ' di Ruang Lari.')
@section('description', $metaDesc)
@if($event->hero_image_url)
@section('og_image', $event->hero_image_url)
@endif
@section('canonical_url', url()->current())

@push('styles')
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@700;800&display=swap" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@700;800&display=swap" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@700;800&display=swap"></noscript>
<style>
    .ed-heading {
        font-family: 'Inter Tight', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        font-weight: 800;
        letter-spacing: -0.03em;
    }

    /* Dark map controls matching Ruang Lari UI & buat-rute-lari */
    #event-detail-location-map {
        background-color: #020617;
    }
    .detail-custom-leaflet-popup .leaflet-popup-content-wrapper {
        background: #0f172a !important;
        color: #f1f5f9 !important;
        border-radius: 8px !important;
        border: 1px solid #334155 !important;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.55) !important;
        padding: 12px 14px !important;
    }
    .detail-custom-leaflet-popup .leaflet-popup-content {
        margin: 0 !important;
        line-height: 1.45 !important;
    }
    .detail-custom-leaflet-popup .leaflet-popup-tip {
        background: #0f172a !important;
        border: 1px solid #334155 !important;
    }
    .detail-custom-leaflet-popup a.leaflet-popup-close-button {
        color: #cbd5e1 !important;
        top: 6px !important;
        right: 6px !important;
    }
    #event-detail-location-map .leaflet-bar {
        border: 1px solid #334155 !important;
        border-radius: 6px !important;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35) !important;
    }
    #event-detail-location-map .leaflet-bar a {
        background-color: #0f172a !important;
        color: #e2e8f0 !important;
        border-bottom-color: #1e293b !important;
    }
    #event-detail-location-map .leaflet-bar a:hover {
        background-color: #1e293b !important;
        color: #ccff00 !important;
    }
    #event-detail-location-map .leaflet-control-layers {
        background: #0f172a !important;
        border: 1px solid #334155 !important;
        border-radius: 6px !important;
        color: #e2e8f0 !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.45) !important;
    }
    #event-detail-location-map .leaflet-control-layers-toggle {
        background-color: #0f172a !important;
        filter: invert(1) brightness(1.8);
    }
    #event-detail-location-map .leaflet-control-layers-expanded {
        padding: 8px 10px !important;
        font-size: 12px !important;
        font-family: 'Inter', sans-serif !important;
    }
    #event-detail-location-map .leaflet-control-layers-expanded label {
        color: #e2e8f0 !important;
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 2px 0;
        cursor: pointer;
    }
    #event-detail-location-map .leaflet-control-layers-expanded input[type="radio"] {
        accent-color: #ccff00;
    }
    .leaflet-control-attribution {
        display: none !important;
    }

    /* Editorial Description Content (TinyMCE / CKEditor) */
    .ck-content {
        color: #e2e8f0;
        font-size: 0.9375rem;
        line-height: 1.75;
        word-break: break-word;
    }
    .ck-content > :first-child { margin-top: 0 !important; }
    .ck-content > :last-child { margin-bottom: 0 !important; }
    .ck-content p {
        margin: 0 0 1.05rem;
        color: #e2e8f0;
    }
    .ck-content h1,
    .ck-content h2,
    .ck-content h3,
    .ck-content h4,
    .ck-content h5,
    .ck-content h6 {
        font-family: 'Inter Tight', 'Inter', sans-serif;
        color: #ffffff;
        font-weight: 800;
        letter-spacing: -0.02em;
        line-height: 1.25;
    }
    .ck-content h1 { font-size: 1.5rem; margin: 1.75rem 0 0.75rem; }
    .ck-content h2 { font-size: 1.25rem; margin: 1.75rem 0 0.7rem; padding-bottom: 0.45rem; border-bottom: 1px solid #1e293b; }
    .ck-content h3 { font-size: 1.075rem; margin: 1.4rem 0 0.55rem; }
    .ck-content h4 { font-size: 0.975rem; margin: 1.2rem 0 0.45rem; }
    .ck-content strong, .ck-content b { font-weight: 700; color: #ffffff; }
    .ck-content ul { list-style-type: disc !important; padding-left: 1.4rem !important; margin: 0.65rem 0 1.05rem !important; }
    .ck-content ol { list-style-type: decimal !important; padding-left: 1.4rem !important; margin: 0.65rem 0 1.05rem !important; }
    .ck-content li { margin-bottom: 0.35rem; line-height: 1.65; color: #e2e8f0; }
    .ck-content li::marker { color: #ccff00; font-weight: 700; }
    .ck-content figure.table {
        margin: 1.25rem 0;
        width: 100%;
        overflow-x: auto;
        display: block;
        border-radius: 8px;
        border: 1px solid #1e293b;
        background: #020617;
    }
    .ck-content table { width: 100%; border-collapse: collapse; min-width: 460px; font-size: 0.875rem; }
    .ck-content th {
        background: #0f172a;
        color: #ffffff;
        font-weight: 700;
        text-align: left;
        padding: 0.7rem 0.9rem;
        border: 1px solid #1e293b;
        font-size: 0.8125rem;
    }
    .ck-content td {
        padding: 0.7rem 0.9rem;
        border: 1px solid #1e293b;
        color: #e2e8f0;
        vertical-align: top;
    }
    .ck-content blockquote {
        margin: 1.25rem 0;
        padding: 0.9rem 1.15rem;
        border-left: 3px solid #ccff00;
        background: #020617;
        border-radius: 0 6px 6px 0;
        color: #e2e8f0;
    }
    .ck-content blockquote p { margin: 0; }
    .ck-content code {
        background: #1e293b;
        color: #ccff00;
        padding: 0.15rem 0.35rem;
        border-radius: 4px;
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.85em;
    }
    .ck-content pre {
        background: #020617;
        border: 1px solid #1e293b;
        border-radius: 6px;
        padding: 1rem;
        overflow-x: auto;
        font-family: 'JetBrains Mono', monospace;
        font-size: 0.8125rem;
        color: #e2e8f0;
        margin: 1.25rem 0;
    }
    .ck-content a {
        color: #ccff00;
        text-decoration: underline;
        text-underline-offset: 3px;
        font-weight: 600;
    }
    .ck-content a:hover { color: #d9ff4d; }
    .ck-content hr { border: 0; border-top: 1px solid #1e293b; margin: 1.5rem 0; }
    .ck-content figure.image { margin: 1.25rem 0; text-align: center; }
    .ck-content figure.image img { border-radius: 6px; max-width: 100%; height: auto; display: inline-block; border: 1px solid #1e293b; }
    .ck-content figure.media { margin: 1.25rem 0; position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; border-radius: 6px; border: 1px solid #1e293b; }
    .ck-content figure.media iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }

    @media (max-width: 1023px) {
        #chatbox-toggle { bottom: 5.5rem !important; }
        #ph-chatbox { bottom: 9.5rem !important; }
    }
</style>
@endpush

@section('content')
@if(!empty($isPreviewMode))
<div class="fixed top-0 inset-x-0 z-[99999] bg-amber-400 text-slate-950 font-bold px-4 py-2.5 text-center text-xs sm:text-sm border-b border-amber-500 flex items-center justify-center gap-3">
    <span>LIVE PREVIEW MODE: Ini adalah draf sementara event kamu (data belum disimpan).</span>
    <button type="button" onclick="window.close()" class="px-3 py-1 bg-slate-950 text-white font-semibold text-xs rounded-md hover:bg-slate-800 transition-colors">Tutup Preview</button>
</div>
@endif

<div class="min-h-screen bg-slate-950 text-slate-200 font-sans selection:bg-neon selection:text-slate-950 pt-0">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 pb-28 lg:pb-16">

        <!-- Breadcrumb -->
        <nav class="mb-5" aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-1.5 text-xs sm:text-sm text-slate-400">
                <li>
                    <a href="{{ route('events.index') }}" class="hover:text-neon transition-colors font-medium">
                        Kalender Lari
                    </a>
                </li>
                <li aria-hidden="true" class="text-slate-600">/</li>
                @if($cityLabel)
                <li class="hidden sm:inline">
                    <a href="{{ route('events.index', ['city' => $cityLabel]) }}" class="hover:text-neon transition-colors">
                        {{ $cityLabel }}
                    </a>
                </li>
                <li aria-hidden="true" class="hidden sm:inline text-slate-600">/</li>
                @endif
                <li class="text-slate-200 font-medium truncate max-w-[220px] sm:max-w-md" aria-current="page">
                    {{ $event->name }}
                </li>
            </ol>
        </nav>

        <!-- Editorial Header -->
        <header class="mb-6 sm:mb-8 pb-6 border-b border-slate-800">
            <h1 class="ed-heading text-2xl sm:text-3xl lg:text-4xl text-white leading-tight">
                {{ $event->name }}
            </h1>

            <!-- Meta Tags Row (below H1, no floating pills above H1) -->
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-800 text-slate-200 font-semibold">
                    {{ $event->raceType->name ?? 'Running Event' }}
                </span>
                @if($countdownLabel)
                    <span class="px-2.5 py-1 rounded font-mono font-semibold {{ $countdownClass }}">
                        {{ $countdownLabel }}
                    </span>
                @endif
                @if($event->is_featured)
                    <span class="px-2.5 py-1 rounded bg-neon text-slate-950 font-bold">
                        Pilihan
                    </span>
                @endif
                @if($ratingCount > 0)
                    <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-800 text-slate-200 font-mono">
                        {{ number_format($ratingAverage, 1) }}/5 ({{ $ratingCount }} ulasan)
                    </span>
                @endif
            </div>

            <!-- Key Facts Strip (High-contrast, zero decorative icon clutter) -->
            <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 bg-slate-900 border border-slate-800 rounded-lg p-4 sm:p-5">
                <div>
                    <div class="text-xs font-medium text-slate-400">Tanggal &amp; Flag Off</div>
                    <div class="mt-1 text-sm sm:text-base font-semibold text-white">
                        {{ $eventDateObj ? $eventDateObj->translatedFormat('l, d F Y') : 'Jadwal menyusul' }}
                    </div>
                    <div class="mt-0.5 text-xs font-mono text-slate-300 tabular-nums">
                        Start {{ $startTimeFormatted }}
                    </div>
                </div>
                <div class="sm:border-l sm:border-slate-800 sm:pl-4">
                    <div class="text-xs font-medium text-slate-400">Lokasi / Venue</div>
                    <div class="mt-1 text-sm sm:text-base font-semibold text-white leading-snug">
                        {{ $venueTitle }}
                    </div>
                    <div class="mt-0.5 text-xs text-slate-300 truncate">
                        {{ $cityLabel ?: $venueAddr }}
                    </div>
                </div>
                <div class="sm:border-l sm:border-slate-800 sm:pl-4">
                    <div class="text-xs font-medium text-slate-400">Penyelenggara</div>
                    <div class="mt-1 text-sm sm:text-base font-semibold text-white leading-snug">
                        {{ $event->organizer_name ?: 'Komunitas / EO' }}
                    </div>
                    @if($event->organizer_contact)
                        <div class="mt-0.5 text-xs font-mono text-slate-300 truncate">
                            {{ $event->organizer_contact }}
                        </div>
                    @else
                        <div class="mt-0.5 text-xs text-slate-400">
                            Info resmi penyelenggara
                        </div>
                    @endif
                </div>
            </div>
        </header>

        <!-- Main Two-Column Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            <!-- Left Main Column -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Event Poster / Cover (uncropped stage so portrait & landscape posters stay readable) -->
                @if($event->hero_image_url)
                    <figure class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
                        <div class="relative bg-slate-950 flex items-center justify-center">
                            <img
                                src="{{ $event->hero_image_url }}"
                                alt="{{ $event->name }}"
                                fetchpriority="high"
                                decoding="async"
                                class="w-full max-h-[580px] object-contain"
                            >
                            <a
                                href="{{ $event->hero_image_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="absolute bottom-3 right-3 px-2.5 py-1.5 rounded-md bg-slate-950/90 hover:bg-slate-900 border border-slate-700 text-xs font-medium text-slate-200 hover:text-white transition-colors"
                            >
                                Lihat Poster Penuh
                            </a>
                        </div>
                    </figure>
                @endif

                <!-- Race Distances (Compact & Scannable) -->
                @if($event->raceDistances && $event->raceDistances->count() > 0)
                    <section class="bg-slate-900 border border-slate-800 rounded-lg p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-3 pb-3.5 mb-4 border-b border-slate-800">
                            <h2 class="ed-heading text-lg text-white">Kategori Jarak</h2>
                            <span class="text-xs font-mono text-slate-300">{{ $event->raceDistances->count() }} kategori</span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach($event->raceDistances as $distance)
                                <div class="bg-slate-950 border border-slate-800 rounded-md px-4 py-3.5 text-center">
                                    <span class="block text-lg font-mono font-bold text-white tabular-nums">{{ $distance->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                <!-- Event Description -->
                @if($hasDescription)
                    <section class="bg-slate-900 border border-slate-800 rounded-lg p-5 sm:p-7">
                        <div class="pb-3.5 mb-5 border-b border-slate-800">
                            <h2 class="ed-heading text-lg text-white">Informasi &amp; Deskripsi Event</h2>
                        </div>
                        <article class="ck-content">
                            {!! $descriptionContent !!}
                        </article>
                    </section>
                @endif
            </div>

            <!-- Right Sticky Sidebar -->
            <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">

                <!-- Registration & Quick Actions Card -->
                <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-800">
                        <h2 class="ed-heading text-base text-white">Pendaftaran</h2>
                        <span class="text-xs font-semibold {{ $regStatusTone }}">{{ $regStatusLabel }}</span>
                    </div>

                    @if($event->external_registration_link)
                        <div>
                            <a
                                href="{{ $event->external_registration_link }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full min-h-[44px] inline-flex items-center justify-center px-4 py-2.5 rounded-md bg-neon hover:bg-lime-300 text-slate-950 font-bold text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-neon focus:ring-offset-2 focus:ring-offset-slate-900"
                            >
                                Daftar Sekarang
                            </a>
                            <p class="text-xs text-slate-400 text-center mt-2">
                                Menuju halaman pendaftaran resmi penyelenggara.
                            </p>
                        </div>
                    @else
                        <div class="w-full py-2.5 px-4 rounded-md bg-slate-950 border border-slate-800 text-slate-300 font-medium text-sm text-center">
                            Link pendaftaran belum tersedia
                        </div>
                    @endif

                    <!-- Utility Actions (Calendar + Copy Link + Social) -->
                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        @if($gCalUrl)
                            <a
                                href="{{ $gCalUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="min-h-[40px] inline-flex items-center justify-center px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-100 text-xs font-semibold transition-colors duration-150"
                            >
                                Simpan Kalender
                            </a>
                        @endif
                        <button
                            type="button"
                            id="btn-copy-event-link"
                            class="{{ $gCalUrl ? '' : 'col-span-2' }} min-h-[40px] inline-flex items-center justify-center px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-100 text-xs font-semibold transition-colors duration-150 cursor-pointer"
                        >
                            Salin Link
                        </button>
                    </div>

                    @if($event->social_media_link || $event->organizer_contact)
                        <div class="pt-3 border-t border-slate-800 space-y-2 text-xs">
                            @if($event->organizer_contact)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-400">Kontak Panitia</span>
                                    <span class="font-mono text-slate-200 truncate">{{ $event->organizer_contact }}</span>
                                </div>
                            @endif
                            @if($event->social_media_link)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-400">Sosial Media</span>
                                    <a href="{{ $event->social_media_link }}" target="_blank" rel="noopener noreferrer" class="text-neon hover:underline font-medium truncate">
                                        Buka Profil Resmi
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- Location Map Widget (Same Vector/Mapbox Theme as Buat Rute Lari, Lazy-Loaded) -->
                <div id="event-map-card" class="bg-slate-900 border border-slate-800 rounded-lg p-5">
                    <div class="flex items-center justify-between gap-2 pb-3 mb-3.5 border-b border-slate-800">
                        <h2 class="ed-heading text-base text-white">Peta Lokasi</h2>
                        <a
                            href="{{ $googleMapsUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-xs font-semibold text-neon hover:underline"
                        >
                            Buka Google Maps
                        </a>
                    </div>

                    <div class="relative rounded-md overflow-hidden border border-slate-800 bg-slate-950">
                        <div id="event-detail-location-map" class="w-full h-[250px] z-0 bg-slate-950">
                            <div id="event-map-skeleton" class="w-full h-full flex flex-col items-center justify-center gap-2 text-xs text-slate-400">
                                <span class="w-6 h-6 rounded-full border-2 border-slate-700 border-t-neon animate-spin"></span>
                                <span>Memuat peta lokasi...</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3.5 space-y-2.5 text-xs">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <div class="font-semibold text-white leading-snug truncate">{{ $venueTitle }}</div>
                                <div class="text-slate-300 mt-0.5 line-clamp-2 leading-relaxed">{{ $venueAddr }}</div>
                            </div>
                            <button
                                type="button"
                                onclick="recenterEventDetailLocationMap()"
                                class="shrink-0 px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white text-xs font-medium transition-colors cursor-pointer"
                                title="Pusatkan ulang peta ke titik event"
                            >
                                Pusatkan
                            </button>
                        </div>

                        <div class="pt-2 border-t border-slate-800 flex items-center justify-between text-xs">
                            <span class="font-mono text-slate-300 tabular-nums">{{ number_format($detailMapLat, 4) }}, {{ number_format($detailMapLng, 4) }}</span>
                            <span class="text-slate-400">{{ $hasExactCoordinates ? 'Koordinat Venue' : 'Estimasi Kota' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Rating Widget -->
                @php
                    $ratingPercent = min(100, max(0, ($ratingAverage / 5) * 100));
                    $ringRadius = 24;
                    $ringCircumference = round(2 * M_PI * $ringRadius, 2);
                    $ringOffset = round($ringCircumference * (1 - ($ratingPercent / 100)), 2);
                @endphp
                <div class="bg-slate-900 border border-slate-800 rounded-lg p-5">
                    <div class="flex items-center gap-4 pb-4 mb-4 border-b border-slate-800">
                        <div class="relative w-14 h-14 shrink-0 flex items-center justify-center">
                            <svg class="w-14 h-14 -rotate-90" viewBox="0 0 56 56" aria-hidden="true">
                                <circle cx="28" cy="28" r="{{ $ringRadius }}" fill="#020617" stroke="#1e293b" stroke-width="4" />
                                <circle
                                    id="ph-event-rating-ring"
                                    cx="28"
                                    cy="28"
                                    r="{{ $ringRadius }}"
                                    fill="none"
                                    stroke="#fbbf24"
                                    stroke-width="4"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ $ringCircumference }}"
                                    stroke-dashoffset="{{ $ringOffset }}"
                                    data-circumference="{{ $ringCircumference }}"
                                    class="transition-all duration-300"
                                />
                            </svg>
                            <span id="ph-event-rating-avg" class="absolute text-xs font-mono font-bold text-white tabular-nums">{{ number_format($ratingAverage, 1) }}</span>
                        </div>
                        <div class="min-w-0">
                            <h2 class="ed-heading text-base text-white">Rating Event</h2>
                            <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                <span id="ph-event-rating-count" class="font-mono font-semibold text-white">{{ $ratingCount }}</span> penilaian pelari (skala 5).
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2" role="radiogroup" aria-label="Beri rating untuk event ini">
                        @for($i = 1; $i <= 5; $i++)
                            <button
                                type="button"
                                class="ph-rating-star w-10 h-10 rounded-full flex items-center justify-center bg-slate-950 border border-slate-800 text-slate-400 hover:text-amber-400 hover:border-amber-400 focus:outline-none focus:ring-2 focus:ring-amber-400 transition-colors cursor-pointer"
                                data-rating="{{ $i }}"
                                aria-label="Beri {{ $i }} bintang"
                            >
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" /></svg>
                            </button>
                        @endfor
                    </div>
                    <div id="ph-event-rating-msg" class="hidden text-xs mt-2.5 font-medium"></div>
                </div>
            </aside>
        </div>

        <!-- Related & Same-Date Events -->
        @if((isset($relatedEvents) && $relatedEvents->count() > 0) || (isset($sameDateEvents) && $sameDateEvents->count() > 0))
            <div class="mt-12 pt-8 border-t border-slate-800 space-y-10">
                @if(isset($relatedEvents) && $relatedEvents->count() > 0)
                    <section>
                        <div class="flex items-center justify-between gap-4 mb-4">
                            <h2 class="ed-heading text-lg text-white">Event Serupa</h2>
                            <a href="{{ route('events.index') }}" class="text-xs font-semibold text-neon hover:underline">Lihat semua jadwal</a>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            @foreach($relatedEvents as $related)
                                <a href="{{ route('running-event.detail', $related->slug) }}" class="group block bg-slate-900 border border-slate-800 hover:border-slate-700 rounded-lg overflow-hidden transition-colors duration-150">
                                    <div class="aspect-[16/10] relative overflow-hidden bg-slate-950">
                                        @if($related->hero_image_url)
                                            <img src="{{ $related->hero_image_url }}" alt="{{ $related->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full bg-slate-900 flex items-center justify-center text-xs text-slate-400">
                                                Ruang Lari
                                            </div>
                                        @endif
                                        @if($related->event_date)
                                            <div class="absolute top-2.5 right-2.5 bg-slate-950/95 border border-slate-800 px-2 py-0.5 rounded text-xs font-mono font-semibold text-white">
                                                {{ $related->event_date->format('d M Y') }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="p-4">
                                        <h3 class="font-semibold text-white text-sm group-hover:text-neon transition-colors line-clamp-1">{{ $related->name }}</h3>
                                        <p class="text-xs text-slate-300 truncate mt-1">
                                            {{ $related->city ? $related->city->name : ($related->location_name ?: 'Indonesia') }}
                                        </p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if(isset($sameDateEvents) && $sameDateEvents->count() > 0)
                    <section>
                        <div class="flex items-center justify-between gap-4 mb-4">
                            <h2 class="ed-heading text-lg text-white">Event di Tanggal Sama</h2>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            @foreach($sameDateEvents as $sameDate)
                                <a href="{{ route('running-event.detail', $sameDate->slug) }}" class="group block bg-slate-900 border border-slate-800 hover:border-slate-700 rounded-lg overflow-hidden transition-colors duration-150">
                                    <div class="aspect-[16/10] relative overflow-hidden bg-slate-950">
                                        @if($sameDate->hero_image_url)
                                            <img src="{{ $sameDate->hero_image_url }}" alt="{{ $sameDate->name }}" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full bg-slate-900 flex items-center justify-center text-xs text-slate-400">
                                                Ruang Lari
                                            </div>
                                        @endif
                                        @if($sameDate->event_date)
                                            <div class="absolute top-2.5 right-2.5 bg-neon text-slate-950 px-2 py-0.5 rounded text-xs font-mono font-bold">
                                                {{ $sameDate->event_date->format('d M Y') }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="p-4">
                                        <h3 class="font-semibold text-white text-sm group-hover:text-neon transition-colors line-clamp-1">{{ $sameDate->name }}</h3>
                                        <p class="text-xs text-slate-300 truncate mt-1">
                                            {{ $sameDate->city ? $sameDate->city->name : ($sameDate->location_name ?: 'Indonesia') }}
                                        </p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        @endif
    </div>
</div>

<!-- Mobile Sticky Bottom Action Bar -->
<div class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-slate-950 border-t border-slate-800 px-4 py-2.5" style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));">
    <div class="flex items-center justify-between gap-3 max-w-lg mx-auto">
        <div class="min-w-0 flex-1">
            <div class="text-xs font-mono font-semibold text-neon truncate">
                {{ $eventDateObj ? $eventDateObj->translatedFormat('d M Y') : 'TBA' }} &middot; {{ $startTimeFormatted }}
            </div>
            <div class="text-xs text-slate-200 truncate mt-0.5">
                {{ $venueTitle }}
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <a
                href="{{ $googleMapsUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="min-h-[40px] px-3 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-semibold inline-flex items-center justify-center transition-colors"
            >
                Maps
            </a>

            @if($event->external_registration_link)
                <a
                    href="{{ $event->external_registration_link }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="min-h-[40px] px-4 py-2 bg-neon hover:bg-lime-300 text-slate-950 font-bold text-xs rounded-md transition-colors inline-flex items-center justify-center whitespace-nowrap"
                >
                    Daftar
                </a>
            @else
                <span class="min-h-[40px] px-3 py-2 bg-slate-900 text-slate-300 font-semibold text-xs rounded-md border border-slate-800 inline-flex items-center whitespace-nowrap">
                    Menyusul
                </span>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('partials.map-config', ['rlDeferMaplibrePlugin' => true])

<script>
    // Copy Event Link with inline button feedback (no jarring alert())
    (function () {
        const copyBtn = document.getElementById('btn-copy-event-link');
        if (!copyBtn) return;

        let copyTimer = null;
        copyBtn.addEventListener('click', function () {
            const url = window.location.href;
            const onDone = function () {
                copyBtn.textContent = 'Tersalin';
                copyBtn.classList.add('text-neon');
                clearTimeout(copyTimer);
                copyTimer = setTimeout(function () {
                    copyBtn.textContent = 'Salin Link';
                    copyBtn.classList.remove('text-neon');
                }, 2000);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(onDone).catch(onDone);
            } else {
                const ta = document.createElement('textarea');
                ta.value = url;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (_) {}
                document.body.removeChild(ta);
                onDone();
            }
        });
    })();

    // Rating widget
    (function () {
        const apiUrl = @json($event->slug ? route('api.running-events.rating.store', $event->slug) : '');
        const csrfToken = @json(csrf_token());
        const avgEl = document.getElementById('ph-event-rating-avg');
        const countEl = document.getElementById('ph-event-rating-count');
        const msgEl = document.getElementById('ph-event-rating-msg');
        const stars = Array.from(document.querySelectorAll('.ph-rating-star'));
        if (!apiUrl || !avgEl || !countEl || !msgEl || stars.length === 0) return;

        let isSubmitting = false;

        function showMessage(text, variant) {
            msgEl.textContent = text;
            msgEl.classList.remove('hidden', 'text-rose-300', 'text-emerald-300', 'text-slate-300');
            msgEl.classList.add(
                variant === 'success' ? 'text-emerald-300' : variant === 'error' ? 'text-rose-300' : 'text-slate-300'
            );
        }

        function setStars(value) {
            stars.forEach(function (btn) {
                const v = Number(btn.dataset.rating || 0);
                btn.classList.toggle('text-amber-400', v <= value);
                btn.classList.toggle('border-amber-400', v <= value);
                btn.classList.toggle('text-slate-400', v > value);
                btn.classList.toggle('border-slate-800', v > value);
            });
        }

        function disableStars(disabled) {
            stars.forEach(function (btn) {
                btn.disabled = disabled;
                btn.classList.toggle('opacity-60', disabled);
                btn.classList.toggle('cursor-not-allowed', disabled);
            });
        }

        function buildFingerprint() {
            let tz = '';
            try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (_) {}
            return [
                navigator.userAgent || '',
                navigator.language || '',
                navigator.platform || '',
                String((screen && screen.width) ? screen.width : ''),
                String((screen && screen.height) ? screen.height : ''),
                String((screen && screen.colorDepth) ? screen.colorDepth : ''),
                tz,
                String(new Date().getTimezoneOffset()),
                String(navigator.hardwareConcurrency || ''),
            ].join('|');
        }

        async function submitRating(rating) {
            if (isSubmitting) return;
            isSubmitting = true;
            disableStars(true);
            showMessage('Mengirim rating...', 'info');

            try {
                const res = await fetch(apiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ rating: rating, fingerprint: buildFingerprint() }),
                });

                const data = await res.json().catch(function () { return {}; });

                if (res.status === 409) {
                    showMessage(data.message || 'Anda sudah pernah memberikan rating untuk event ini.', 'error');
                    return;
                }
                if (!res.ok) {
                    showMessage((data && data.message) ? data.message : 'Gagal mengirim rating. Coba lagi.', 'error');
                    return;
                }

                if (typeof data.average_rating !== 'undefined') {
                    const avgNum = Number(data.average_rating);
                    avgEl.textContent = avgNum.toFixed(1);
                    const ringEl = document.getElementById('ph-event-rating-ring');
                    if (ringEl) {
                        const circ = Number(ringEl.dataset.circumference || 150.8);
                        const pct = Math.min(100, Math.max(0, (avgNum / 5) * 100));
                        ringEl.setAttribute('stroke-dashoffset', (circ * (1 - pct / 100)).toFixed(2));
                    }
                }
                if (typeof data.rating_count !== 'undefined') countEl.textContent = String(data.rating_count);
                showMessage(data.message || 'Rating berhasil disimpan.', 'success');
            } catch (_) {
                showMessage('Gagal mengirim rating. Periksa koneksi internet Anda.', 'error');
            } finally {
                disableStars(false);
                isSubmitting = false;
            }
        }

        stars.forEach(function (btn) {
            btn.addEventListener('mouseenter', function () { setStars(Number(btn.dataset.rating || 0)); });
            btn.addEventListener('focus', function () { setStars(Number(btn.dataset.rating || 0)); });
            btn.addEventListener('mouseleave', function () { setStars(0); });
            btn.addEventListener('blur', function () { setStars(0); });
            btn.addEventListener('click', function () { submitRating(Number(btn.dataset.rating || 0)); });
        });
    })();

    // Lazy-loaded Event Detail Map using Ruang Lari's buat-rute-lari map theme (OpenFreeMap Vector / Mapbox)
    let detailEventMap = null;
    const detailEventLat = {{ (float) $detailMapLat }};
    const detailEventLng = {{ (float) $detailMapLng }};
    const detailEventZoom = {{ (int) $detailZoom }};
    const detailEventName = @json($event->name);
    const detailEventLocation = @json($venueTitle);
    const detailGoogleMapsUrl = @json($googleMapsUrl);

    function loadStyleOnce(href) {
        if (document.querySelector('link[href="' + href + '"]')) return;
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href;
        document.head.appendChild(link);
    }

    function loadScriptOnce(src) {
        return new Promise(function (resolve, reject) {
            const existing = document.querySelector('script[src="' + src + '"]');
            if (existing) {
                if (existing.dataset.loaded === '1') return resolve();
                existing.addEventListener('load', function () { resolve(); }, { once: true });
                existing.addEventListener('error', function () { reject(new Error('Failed: ' + src)); }, { once: true });
                return;
            }
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = function () {
                s.dataset.loaded = '1';
                resolve();
            };
            s.onerror = function () {
                reject(new Error('Failed: ' + src));
            };
            document.head.appendChild(s);
        });
    }

    function escapeHtmlText(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    async function ensureMapDependencies() {
        loadStyleOnce('https://unpkg.com/leaflet@1.9.4/dist/leaflet.css');
        if (typeof window.L === 'undefined') {
            await loadScriptOnce('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js');
        }

        const cfg = window.RL_MAP_CONFIG || {};
        const needsMaplibre = cfg.provider !== 'mapbox' || !cfg.mapboxToken;
        if (needsMaplibre && typeof window.L.maplibreGL !== 'function') {
            loadStyleOnce('https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css');
            try {
                if (typeof window.maplibregl === 'undefined') {
                    await loadScriptOnce('https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js');
                }
                await loadScriptOnce('https://unpkg.com/@maplibre/maplibre-gl-leaflet@0.1.4/leaflet-maplibre-gl.js');
            } catch (_) {
                // Graceful fallback inside rlGetBaseLayers()
            }
        }
    }

    async function initEventDetailLocationMap() {
        const mapEl = document.getElementById('event-detail-location-map');
        if (!mapEl || detailEventMap || mapEl.dataset.loading === '1') return;
        mapEl.dataset.loading = '1';

        try {
            await ensureMapDependencies();

            const skeleton = document.getElementById('event-map-skeleton');
            if (skeleton) skeleton.remove();

            detailEventMap = L.map('event-detail-location-map', {
                zoomControl: true,
                scrollWheelZoom: false,
                dragging: true,
                maxZoom: 19,
            }).setView([detailEventLat, detailEventLng], detailEventZoom);

            if (typeof window.rlGetBaseLayers === 'function') {
                const layerConfig = window.rlGetBaseLayers();
                layerConfig.defaultLayer.addTo(detailEventMap);
                if (layerConfig.layers && Object.keys(layerConfig.layers).length > 1) {
                    L.control.layers(layerConfig.layers, null, { collapsed: true, position: 'topright' }).addTo(detailEventMap);
                }
                detailEventMap.on('baselayerchange', function () {
                    setTimeout(function () {
                        if (detailEventMap) detailEventMap.invalidateSize();
                    }, 100);
                });
            } else if (typeof window.rlCreateTileLayer === 'function') {
                window.rlCreateTileLayer('street').addTo(detailEventMap);
            }

            const locationPin = L.divIcon({
                className: 'border-0 bg-transparent',
                html: '<div style="display:flex;flex-direction:column;align-items:center;">'
                    + '<div style="width:34px;height:34px;border-radius:9999px;background:#ccff00;color:#020617;border:2px solid #0f172a;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(0,0,0,0.45);">'
                    + '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-6-5.33-6-10a6 6 0 1 1 12 0c0 4.67-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/></svg>'
                    + '</div>'
                    + '<div style="width:8px;height:8px;border-radius:9999px;background:#0f172a;margin-top:-3px;border:2px solid #ccff00;"></div>'
                    + '</div>',
                iconSize: [34, 40],
                iconAnchor: [17, 40],
                popupAnchor: [0, -38],
            });

            const marker = L.marker([detailEventLat, detailEventLng], { icon: locationPin }).addTo(detailEventMap);

            const popupHtml = '<div class="font-sans text-xs space-y-1.5">'
                + '<div class="font-bold text-white text-sm leading-snug">' + escapeHtmlText(detailEventName) + '</div>'
                + '<div class="text-slate-300 text-xs">' + escapeHtmlText(detailEventLocation) + '</div>'
                + '<div class="pt-1">'
                + '<a href="' + escapeHtmlText(detailGoogleMapsUrl) + '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-2.5 py-1 rounded-md bg-neon hover:bg-lime-300 text-slate-950 font-bold text-xs transition-colors">Petunjuk Arah</a>'
                + '</div>'
                + '</div>';

            marker.bindPopup(popupHtml, { maxWidth: 260, className: 'detail-custom-leaflet-popup' });

            setTimeout(function () {
                if (detailEventMap) detailEventMap.invalidateSize();
            }, 250);
        } catch (err) {
            const skeleton = document.getElementById('event-map-skeleton');
            if (skeleton) {
                skeleton.innerHTML = '<span class="text-slate-300">Peta tidak dapat dimuat.</span>';
            }
        }
    }

    function recenterEventDetailLocationMap() {
        if (!detailEventMap) {
            initEventDetailLocationMap();
            return;
        }
        detailEventMap.setView([detailEventLat, detailEventLng], detailEventZoom, { animate: true });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const mapEl = document.getElementById('event-detail-location-map');
        if (!mapEl) return;

        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        io.disconnect();
                        initEventDetailLocationMap();
                    }
                });
            }, { rootMargin: '300px 0px' });
            io.observe(mapEl);
        } else {
            initEventDetailLocationMap();
        }
    });

    window.addEventListener('resize', function () {
        if (detailEventMap) detailEventMap.invalidateSize();
    });
</script>
@endpush

@push('structured_data')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "SportsEvent",
  "name": "{{ e($event->name) }}",
  "description": "{{ e(Str::limit(strip_tags((string) ($event->short_description ?? $event->full_description)), 250)) }}",
  @if($event->start_at)
  "startDate": "{{ $event->start_at->toIso8601String() }}",
  "endDate": "{{ $event->end_at ? $event->end_at->toIso8601String() : $event->start_at->copy()->addHours(5)->toIso8601String() }}",
  @endif
  "eventStatus": "https://schema.org/EventScheduled",
  "eventAttendanceMode": "https://schema.org/OfflineEventAttendanceMode",
  "location": {
    "@type": "Place",
    "name": "{{ e($venueTitle) }}",
    "address": {
      "@type": "PostalAddress",
      "addressLocality": "{{ e($cityLabel ?: 'Indonesia') }}",
      "addressCountry": "ID"
    }
  },
  @if($event->hero_image_url)
  "image": [
    "{{ $event->hero_image_url }}"
  ],
  @endif
  "offers": {
    "@type": "Offer",
    "url": "{{ $event->public_url }}",
    "priceCurrency": "IDR",
    "price": "0",
    "availability": "https://schema.org/InStock"
  },
  "organizer": {
    "@type": "Organization",
    "name": "{{ e($event->organizer_name ?? 'Ruang Lari') }}",
    "url": "https://ruanglari.com"
  }
}
</script>

<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "BreadcrumbList",
  "itemListElement": [
    {
      "@type": "ListItem",
      "position": 1,
      "name": "Beranda",
      "item": "https://ruanglari.com"
    },
    {
      "@type": "ListItem",
      "position": 2,
      "name": "Jadwal Lari",
      "item": "https://ruanglari.com/jadwal-lari"
    },
    {
      "@type": "ListItem",
      "position": 3,
      "name": "{{ e($event->name) }}",
      "item": "{{ $event->public_url }}"
    }
  ]
}
</script>
@endpush
