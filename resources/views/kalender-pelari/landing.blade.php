@extends('layouts.pacerhub', [
    'hideFooter' => false,
    'hideChat' => true,
    'hideNav' => false,
    'supportsLightTheme' => true,
])

@section('title', $pageMetaTitle)
@section('meta_title', $pageMetaTitle)
@section('meta_description', $pageMetaDescription)

@push('styles')
<style>
    .kp-faq-item summary::-webkit-details-marker {
        display: none;
    }
    .kp-faq-item[open] .kp-faq-plus {
        transform: rotate(45deg);
    }
</style>
@endpush

@push('structured_data')
<meta name="keywords" content="kalender pelari {{ $nextYear }}, buat kalender lari custom, kalender meja A4 lari, kalender dinding A3 pelari, template kalender strava, kalender libur nasional indonesia {{ $nextYear }}, cetak kalender pdf 300 dpi">
<meta name="robots" content="index, follow">
<link rel="canonical" href="{{ url('/kalender-pelari') }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ url('/kalender-pelari') }}">
<meta property="og:title" content="{{ $pageMetaTitle }}">
<meta property="og:description" content="{{ $pageMetaDescription }}">
<meta property="og:image" content="{{ asset('images/kalender-pelari/bg/788438538_18142926247584739_300127733191259686_n.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $pageMetaTitle }}">
<meta name="twitter:description" content="{{ $pageMetaDescription }}">
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "WebApplication",
  "name": "Kalender Pelari Ruang Lari",
  "url": "{{ url('/kalender-pelari') }}",
  "applicationCategory": "DesignApplication",
  "operatingSystem": "Web Browser",
  "description": "{{ $pageMetaDescription }}",
  "offers": {
    "@@type": "Offer",
    "price": "0",
    "priceCurrency": "IDR"
  },
  "featureList": [
    "Export PDF 300 DPI siap cetak ukuran A4 dan A3",
    "Format 1 bulan, 2 bulan, dan 4 bulan per lembar",
    "Sinkronisasi tanggal merah dan cuti bersama resmi Indonesia",
    "Penanda jadwal race lari Indonesia dan World Marathon Majors",
    "QR Code tautan Strava atau galeri foto pelari"
  ]
}
</script>
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "FAQPage",
  "mainEntity": [
    {
      "@@type": "Question",
      "name": "Apakah kalender lari ini bisa langsung dicetak ke percetakan?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Ya. File diekspor dalam format PDF beresolusi 300 DPI pada rasio A4 Landscape untuk kalender meja maupun A3 Portrait untuk kalender dinding, lengkap dengan 13 halaman termasuk cover depan."
      }
    },
    {
      "@@type": "Question",
      "name": "Apakah tanggal merah Indonesia sudah tersedia otomatis?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Ya. Data tanggal libur nasional, cuti bersama, serta jadwal lomba lari populer di Indonesia dan luar negeri otomatis tertanam pada penanggalan."
      }
    },
    {
      "@@type": "Question",
      "name": "Apakah foto pribadi dan teks desain aman?",
      "acceptedAnswer": {
        "@@type": "Answer",
        "text": "Semua foto yang Anda unggah diproses langsung di browser untuk penyusunan tata letak dan ekspor PDF."
      }
    }
  ]
}
</script>
@endpush

@section('content')
@php
    $heroPhoto = 'images/kalender-pelari/bg/788438538_18142926247584739_300127733191259686_n.jpg';

    $janDays = [
        ['d' => '', 'm' => false], ['d' => '', 'm' => false], ['d' => '', 'm' => false],
        ['d' => '1', 'm' => 'red'], ['d' => '2', 'm' => false], ['d' => '3', 'm' => false], ['d' => '4', 'm' => 'red'],
        ['d' => '5', 'm' => false], ['d' => '6', 'm' => false], ['d' => '7', 'm' => false], ['d' => '8', 'm' => false],
        ['d' => '9', 'm' => false], ['d' => '10', 'm' => false], ['d' => '11', 'm' => 'race'],
        ['d' => '12', 'm' => false], ['d' => '13', 'm' => false], ['d' => '14', 'm' => false], ['d' => '15', 'm' => false],
        ['d' => '16', 'm' => false], ['d' => '17', 'm' => false], ['d' => '18', 'm' => 'red'],
        ['d' => '19', 'm' => false], ['d' => '20', 'm' => false], ['d' => '21', 'm' => false], ['d' => '22', 'm' => false],
        ['d' => '23', 'm' => false], ['d' => '24', 'm' => false], ['d' => '25', 'm' => 'race'],
        ['d' => '26', 'm' => false], ['d' => '27', 'm' => false], ['d' => '28', 'm' => false], ['d' => '29', 'm' => 'red'],
        ['d' => '30', 'm' => false], ['d' => '31', 'm' => false], ['d' => '', 'm' => false],
    ];
@endphp

<div id="top" class="rl27-page min-h-screen pt-0">
    {{-- =========================================================
        1. EDITORIAL DEEP-INK HERO + INTERACTIVE CALENDAR SPECIMEN
    ========================================================== --}}
    <section id="pratinjau" class="rl27-race-hero rl-keep-dark" aria-label="Studio Kalender Pelari {{ $nextYear }}">
        <div class="rl27-hero-photo" aria-hidden="true">
            <img src="{{ asset($heroPhoto) }}" alt="Kalender Pelari RuangLari {{ $nextYear }}" fetchpriority="high" width="1600" height="900" onerror="this.onerror=null; this.style.display='none';">
        </div>

        <div class="rl27-container grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            {{-- Left Column --}}
            <div class="lg:col-span-6">
                <nav aria-label="Breadcrumb" class="mb-5 flex flex-wrap items-center gap-2 text-[11px] rl27-mono text-slate-300">
                    <a href="{{ url('/') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Beranda</a>
                    <span>/</span>
                    <span class="text-white">Kalender Pelari {{ $nextYear }}</span>
                </nav>

                <h1 style="font-size: clamp(36px, 5.2vw, 68px); line-height: .94; letter-spacing: -.045em; margin: 0 0 18px;">
                    Susun tahun larimu.<br><em>Cetak PDF presisi.</em>
                </h1>
                <p class="rl27-hero-desc">
                    Abadikan foto finis terbaikmu ke dalam kalender meja A4 atau kalender dinding A3. Dilengkapi tanggal merah resmi Indonesia, jadwal race nasional, dan QR Code Strava dalam 13 halaman siap cetak 300 DPI.
                </p>

                <div class="rl27-hero-actions">
                    <a href="{{ $studioUrl }}" class="rl27-btn rl27-btn-hero">
                        Mulai Desain <span class="rl27-arrow">&rarr;</span>
                    </a>
                    <a href="{{ $wizardUrl }}" class="rl27-btn rl27-btn-hero-outline">
                        Wizard Cepat
                    </a>
                </div>

                <div class="mt-5">
                    <a href="{{ route('kalender-pelari.my-projects') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-300 hover:text-white transition">
                        <span>Buka Proyek Tersimpan</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </div>

            {{-- Right Column: Interactive Live Calendar Specimen --}}
            <div class="lg:col-span-6">
                <div class="rounded-lg bg-slate-900 border border-slate-700 p-4 sm:p-5 text-slate-100">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4 pb-3 border-b border-slate-800">
                        <div>
                            <div class="text-xs font-bold text-white">Simulasi Tata Letak</div>
                            <div id="kpSpecimenMeta" class="rl27-mono text-[10px] text-slate-400 mt-0.5">Format 1 Bulan &middot; Meja A4 Landscape</div>
                        </div>

                        <div class="grid grid-cols-3 gap-1 bg-slate-950 p-1 rounded-md border border-slate-800" role="tablist" aria-label="Pilih format halaman kalender">
                            <button type="button"
                                    data-specimen-tab="1m"
                                    aria-selected="true"
                                    class="kp-tab-btn h-8 px-2.5 rounded text-xs font-bold bg-lime-400 text-slate-950 transition cursor-pointer whitespace-nowrap">
                                1 Bulan
                            </button>
                            <button type="button"
                                    data-specimen-tab="2m"
                                    aria-selected="false"
                                    class="kp-tab-btn h-8 px-2.5 rounded text-xs font-semibold bg-slate-950 text-slate-300 hover:text-white transition cursor-pointer whitespace-nowrap">
                                2 Bulan
                            </button>
                            <button type="button"
                                    data-specimen-tab="4m"
                                    aria-selected="false"
                                    class="kp-tab-btn h-8 px-2.5 rounded text-xs font-semibold bg-slate-950 text-slate-300 hover:text-white transition cursor-pointer whitespace-nowrap">
                                4 Bulan
                            </button>
                        </div>
                    </div>

                    <div class="bg-slate-950 border border-slate-800 rounded-lg overflow-hidden">
                        <div id="kpSpecimenPhotoDrop" class="relative aspect-[16/9] bg-slate-800 overflow-hidden border-b border-slate-800 cursor-pointer group" title="Klik atau seret foto lari Anda ke sini">
                            <img id="kpSpecimenPhotoImg"
                                 src="{{ asset($heroPhoto) }}"
                                 data-default-src="{{ asset($heroPhoto) }}"
                                 alt="Contoh foto pelari pada tata letak kalender"
                                 class="w-full h-full object-cover object-center transition duration-150">
                            <div class="absolute top-2.5 right-2.5 px-2.5 py-1 rounded bg-slate-950 border border-slate-700 text-[11px] font-semibold text-slate-200 group-hover:border-lime-400 group-hover:text-lime-300 transition">
                                Klik / Seret Foto
                            </div>
                            <div class="absolute inset-x-0 bottom-0 bg-slate-950 border-t border-slate-800 px-3.5 py-2.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div id="kpSpecimenTitle" class="text-sm sm:text-base font-bold text-white truncate" style="font-family: var(--rl27-display);">JANUARI {{ $nextYear }}</div>
                                    <div id="kpSpecimenSubtitle" class="rl27-mono text-[10px] text-slate-300 truncate">BOROBUDUR MARATHON &middot; 42.195 KM</div>
                                </div>
                                <div class="shrink-0 flex items-center gap-2">
                                    <div class="w-7 h-7 rounded bg-white p-1 flex items-center justify-center" title="Slot QR Code Strava">
                                        <div class="w-full h-full grid grid-cols-3 gap-0.5">
                                            <span class="bg-slate-950 block"></span><span class="bg-white block"></span><span class="bg-slate-950 block"></span>
                                            <span class="bg-white block"></span><span class="bg-slate-950 block"></span><span class="bg-slate-950 block"></span>
                                            <span class="bg-slate-950 block"></span><span class="bg-slate-950 block"></span><span class="bg-white block"></span>
                                        </div>
                                    </div>
                                    <span class="rl27-mono text-[10px] font-bold text-slate-300">QR</span>
                                </div>
                            </div>
                        </div>

                        {{-- Mode 1 Bulan --}}
                        <div id="kpSpecimen1m" class="p-3.5 sm:p-4">
                            <div class="grid grid-cols-7 gap-1 text-center mb-2">
                                @foreach(['SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB', 'MIN'] as $dayName)
                                    <div class="rl27-mono text-[10px] font-bold {{ $dayName === 'MIN' ? 'text-rose-400' : 'text-slate-400' }}">{{ $dayName }}</div>
                                @endforeach
                            </div>
                            <div class="grid grid-cols-7 gap-1 text-center">
                                @foreach($janDays as $cell)
                                    @php
                                        $cellClass = 'text-slate-200 bg-slate-900 border-slate-800';
                                        if ($cell['d'] === '') {
                                            $cellClass = 'bg-transparent border-transparent text-transparent';
                                        } elseif ($cell['m'] === 'red') {
                                            $cellClass = 'text-rose-400 bg-slate-900 border-slate-800 font-bold';
                                        } elseif ($cell['m'] === 'race') {
                                            $cellClass = 'text-slate-950 bg-lime-400 border-lime-400 font-bold';
                                        }
                                    @endphp
                                    <div class="rl27-mono h-7 rounded flex items-center justify-center text-xs border {{ $cellClass }}">
                                        {{ $cell['d'] ?: '·' }}
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3 pt-2.5 border-t border-slate-800 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-300">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded bg-lime-400 inline-block"></span>
                                    Jadwal Lomba / Long Run
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded bg-rose-500 inline-block"></span>
                                    Libur Nasional Indonesia
                                </span>
                            </div>
                        </div>

                        {{-- Mode 2 Bulan --}}
                        <div id="kpSpecimen2m" class="hidden p-3.5 sm:p-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach(['JANUARI', 'FEBRUARI'] as $mName)
                                    <div class="bg-slate-900 border border-slate-800 rounded p-2.5">
                                        <div class="rl27-mono text-xs font-bold text-white mb-2 flex items-center justify-between">
                                            <span>{{ $mName }} {{ $nextYear }}</span>
                                            <span class="text-lime-300">6 HAL</span>
                                        </div>
                                        <div class="grid grid-cols-7 gap-1 text-center rl27-mono text-[10px] text-slate-400 mb-1">
                                            <span>S</span><span>S</span><span>R</span><span>K</span><span>J</span><span>S</span><span class="text-rose-400">M</span>
                                        </div>
                                        <div class="grid grid-cols-7 gap-1 text-center rl27-mono text-[10px]">
                                            @for($i = 1; $i <= 28; $i++)
                                                <span class="py-0.5 rounded {{ $i === 11 || $i === 25 ? 'bg-lime-400 text-slate-950 font-bold' : ($i % 7 === 0 ? 'text-rose-400' : 'text-slate-300') }}">{{ $i }}</span>
                                            @endfor
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Mode 4 Bulan --}}
                        <div id="kpSpecimen4m" class="hidden p-3.5 sm:p-4">
                            <div class="grid grid-cols-2 gap-2.5">
                                @foreach(['JAN', 'FEB', 'MAR', 'APR'] as $qName)
                                    <div class="bg-slate-900 border border-slate-800 rounded p-2">
                                        <div class="rl27-mono text-[11px] font-bold text-white mb-1.5 flex items-center justify-between">
                                            <span>{{ $qName }} {{ $nextYear }}</span>
                                            <span class="text-slate-400">Q1/3</span>
                                        </div>
                                        <div class="grid grid-cols-7 gap-0.5 text-center rl27-mono text-[9px]">
                                            @for($i = 1; $i <= 21; $i++)
                                                <span class="py-0.5 rounded {{ $i === 14 ? 'bg-lime-400 text-slate-950 font-bold' : ($i % 7 === 0 ? 'text-rose-400' : 'text-slate-300') }}">{{ $i }}</span>
                                            @endfor
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Interactive Local Photo Try-On Bar --}}
                    <div class="mt-3 pt-3 border-t border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <input type="file" id="kpLandingPhotoInput" accept="image/jpeg,image/png,image/webp" class="hidden">
                        <div class="flex items-center gap-2">
                            <button type="button" id="kpUploadPhotoBtn"
                                    class="inline-flex items-center justify-center h-9 px-3.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white transition cursor-pointer whitespace-nowrap">
                                + Coba Foto Anda
                            </button>
                            <button type="button" id="kpResetPhotoBtn"
                                    class="hidden inline-flex items-center justify-center h-9 px-3 rounded-md bg-slate-950 hover:bg-slate-800 border border-slate-800 text-xs font-medium text-slate-300 transition cursor-pointer whitespace-nowrap">
                                Reset
                            </button>
                        </div>
                        <a id="kpContinueWithPhotoBtn" href="{{ $studioUrl }}"
                           class="hidden inline-flex items-center justify-center h-9 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition whitespace-nowrap">
                            Masuk Studio dengan Foto Ini
                        </a>
                        <span id="kpPhotoHint" class="text-[11px] text-slate-400">
                            Diproses lokal di browser, tidak tersimpan di server.
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="rl27-hero-bottom">
            <div class="rl27-container rl27-hero-bottom-inner">
                <span class="rl27-mono text-[11px] text-slate-400">{{ $totalTemplatesCount ?? 37 }} Template Studio &middot; Autosave &middot; Ekspor PDF Siap Cetak</span>
                <div class="rl27-hero-stats">
                    <div class="rl27-hero-stat">
                        <strong>300 DPI</strong>
                        <span>Output PDF Cetak</span>
                    </div>
                    <div class="rl27-hero-stat">
                        <strong>13 Hal</strong>
                        <span>Cover &amp; 12 Bulan</span>
                    </div>
                    <div class="rl27-hero-stat">
                        <strong>{{ $totalTemplatesCount ?? 37 }}</strong>
                        <span>Desain Studio</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        2. TEMPLATE SHOWCASE (LIVE CANVAS PREVIEWS)
    ========================================================== --}}
    <section id="template" class="rl27-section">
        <div class="rl27-container">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 mb-10">
                <div>
                    <div class="rl27-eyebrow">Koleksi Studio</div>
                    <h2 class="text-3xl sm:text-4xl font-bold text-rl-text mt-2" style="font-family: var(--rl27-display);">
                        Pilihan Template Siap Pakai
                    </h2>
                    <p class="text-sm text-rl-secondary mt-2 max-w-2xl leading-relaxed">
                        Pratinjau langsung dari mesin desain studio RuangLari. Klik template untuk membukanya langsung di editor, atau jelajahi seluruh {{ $totalTemplatesCount ?? 37 }} desain.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <div class="rl27-seg-group" role="group" aria-label="Orientasi pratinjau template">
                        <button type="button" data-tpl-layout="wall" class="kp-tpl-layout-btn rl27-seg-btn is-active">
                            Dinding A3+
                        </button>
                        <button type="button" data-tpl-layout="landscape" class="kp-tpl-layout-btn rl27-seg-btn">
                            Meja A4
                        </button>
                    </div>
                    <a href="{{ $studioUrl }}" class="rl27-btn rl27-btn-outline !min-h-[40px] !px-4 !text-xs">
                        Buka {{ $totalTemplatesCount ?? 37 }} Desain <span class="rl27-arrow">&rarr;</span>
                    </a>
                </div>
            </div>

            {{-- Hidden state inputs required by the authentic Kalender Pelari canvas engine --}}
            <div class="hidden" aria-hidden="true">
                <input id="page" value="0">
                <input id="name" value="{{ auth()->user()?->name ?? 'RUNNER' }}">
                <input id="year" value="{{ $nextYear }}">
                <input id="accent" value="#f45123">
                <input id="paper" value="#ffffff">
                <input id="template" value="classic">
                <input id="layout" value="wall">
                <input id="monthsPerPage" value="1">
                <input id="font" value="Plus Jakarta Sans">
                <input id="showHolidays" type="checkbox" checked>
                <input id="runningMode" type="checkbox" checked>
                <canvas id="canvas" width="240" height="360"></canvas>
                <span id="status"></span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-5">
                @foreach($templateHighlights as $tpl)
                    <article class="rl27-surface-card rl27-surface-card--hover group flex flex-col justify-between overflow-hidden">
                        <a href="{{ $studioUrl }}?template={{ $tpl['id'] }}"
                           data-tpl-link="{{ $tpl['id'] }}"
                           class="block focus:outline-none">
                            <div class="bg-rl-surface-2 border-b border-rl-border p-3.5 flex items-center justify-center">
                                <canvas class="kp-landing-tpl-canvas w-full h-auto rounded border border-rl-border bg-rl-surface block"
                                        data-template="{{ $tpl['id'] }}"
                                        width="220"
                                        height="330"
                                        aria-label="Pratinjau template {{ $tpl['name'] }}"></canvas>
                            </div>

                            <div class="p-4 pb-2">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-sm sm:text-base font-bold text-rl-text group-hover:underline" style="font-family: var(--rl27-display);">{{ $tpl['name'] }}</h3>
                                    @if($tpl['id'] === 'poster12m')
                                        <span class="rl27-tag-status rl27-tag-status--accent shrink-0">12 BLN</span>
                                    @endif
                                </div>
                                <p class="text-xs text-rl-secondary mt-1.5 leading-relaxed line-clamp-2">{{ $tpl['desc'] }}</p>
                            </div>
                        </a>

                        <div class="px-4 pb-4 pt-2">
                            <a href="{{ $studioUrl }}?template={{ $tpl['id'] }}"
                               data-tpl-link="{{ $tpl['id'] }}"
                               class="rl27-btn rl27-btn-outline w-full !min-h-[38px] !px-3 !text-xs">
                                Pakai {{ $tpl['name'] }} <span class="rl27-arrow">&rarr;</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Spotlight Strip to Open Full 37-Template Studio --}}
            <div class="mt-8 rl27-rec-spotlight rl-keep-dark p-6 sm:p-7 flex flex-col md:flex-row items-start md:items-center justify-between gap-5">
                <div>
                    <div class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">KOLEKSI LENGKAP</div>
                    <h3 class="text-lg sm:text-xl font-bold text-white mt-1" style="font-family: var(--rl27-display);">
                        +{{ max(0, ($totalTemplatesCount ?? 37) - count($templateHighlights)) }} Desain Template Lainnya di Studio Editor
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                        Termasuk Botanical Calm, Retro Paper 70s, Split 50/50, Runner's Journal, Cinematic Film 35mm, World Majors 7-Star, KOM Crown, Athletic Blueprint, hingga Golden Hour Miles.
                    </p>
                </div>
                <a href="{{ $studioUrl }}"
                   id="kpLoadMoreToEditorBtn"
                   class="rl27-btn rl27-btn-hero w-full md:w-auto shrink-0">
                    Buka {{ $totalTemplatesCount ?? 37 }} Desain di Studio <span class="rl27-arrow">&rarr;</span>
                </a>
            </div>
        </div>
    </section>

    {{-- =========================================================
        3. ASYMMETRIC WORKFLOW + TECHNICAL PRINT SPECS
    ========================================================== --}}
    <section id="spesifikasi" class="rl27-section rl27-section--alt">
        <div class="rl27-container space-y-14">
            <div>
                <div class="rl27-eyebrow">Cara Kerja</div>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                    Dari foto terbaik ke berkas cetak 300 DPI.
                </h2>
                <div class="rl27-steps-grid mt-8">
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">01 / FORMAT &amp; TEMPLATE</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Pilih ukuran kertas &amp; gaya</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Tentukan kalender meja A4 atau kalender dinding A3, lalu pilih tata letak 1, 2, atau 4 bulan per lembar.</p>
                    </article>
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">02 / FOTO &amp; TARGET LOMBA</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Pasang momen &amp; jadwal race</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Unggah foto lari per halaman, tandai target race, dan aktifkan libur nasional serta cuti bersama Indonesia.</p>
                    </article>
                    <article>
                        <div class="rl27-mono text-[10px] text-rl-muted">03 / EKSPOR 300 DPI</div>
                        <h3 class="mt-4 text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Unduh 13 halaman siap cetak</h3>
                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">Ekspor satu berkas PDF tajam berisi cover depan plus Januari–Desember siap bawa ke percetakan digital terdekat.</p>
                    </article>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start pt-4 border-t border-rl-border">
                <div class="lg:col-span-5 space-y-3">
                    <div class="rl27-eyebrow">Standar Percetakan</div>
                    <h2 class="text-2xl sm:text-3xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Spesifikasi Teknis Cetak</h2>
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        Setiap kanvas dirender dengan rasio presisi percetakan agar hasil potongan dan warna tetap tajam saat dicetak.
                    </p>
                    <div class="pt-2 flex flex-wrap gap-2.5">
                        <a href="{{ route('kalender-pelari.my-projects') }}" class="rl27-btn rl27-btn-outline !min-h-[42px] !text-xs">
                            Kelola Proyek Saya
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7 rl27-surface-card overflow-hidden">
                    <dl class="divide-y divide-rl-border text-sm">
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <dt class="text-rl-secondary">Resolusi Ekspor PDF</dt>
                            <dd class="rl27-mono text-xs font-bold text-rl-text">300 DPI Tajam</dd>
                        </div>
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <dt class="text-rl-secondary">Kalender Meja</dt>
                            <dd class="rl27-mono text-xs font-bold text-rl-text">A4 Landscape (297 x 210 mm)</dd>
                        </div>
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <dt class="text-rl-secondary">Kalender Dinding</dt>
                            <dd class="rl27-mono text-xs font-bold text-rl-text">A3 Portrait (297 x 420 mm)</dd>
                        </div>
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <dt class="text-rl-secondary">Opsi Tata Letak Halaman</dt>
                            <dd class="rl27-mono text-xs font-bold text-rl-text">1, 2, atau 4 Bulan / Lembar</dd>
                        </div>
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <dt class="text-rl-secondary">Kalender Libur &amp; Lomba</dt>
                            <dd class="rl27-mono text-xs font-bold text-rl-text">Libur RI {{ $nextYear }} + Event Lari</dd>
                        </div>
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <dt class="text-rl-secondary">Integrasi Tautan</dt>
                            <dd class="rl27-mono text-xs font-bold text-rl-text">QR Code Strava / Galeri</dd>
                        </div>
                        <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <dt class="text-rl-secondary">Privasi Berkas Foto</dt>
                            <dd class="text-xs font-semibold text-rl-text">Diproses Lokal di Browser</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        4. FAQ ACCORDION
    ========================================================== --}}
    <section id="faq" class="rl27-section">
        <div class="rl27-container grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5 space-y-3">
                <div class="rl27-eyebrow">Pertanyaan Umum</div>
                <h2 class="text-3xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Informasi format cetak &amp; privasi.</h2>
                <p class="text-sm text-rl-secondary leading-relaxed">
                    Detail mengenai resolusi ekspor, sinkronisasi libur nasional Indonesia, dan keamanan foto pribadi Anda.
                </p>
            </div>

            <div class="lg:col-span-7 border-t border-rl-border divide-y divide-rl-border">
                <details class="kp-faq-item py-4">
                    <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                        <span>Apakah hasil PDF bisa langsung dicetak oleh percetakan?</span>
                        <span class="kp-faq-plus text-rl-accent text-lg transition-transform duration-150">+</span>
                    </summary>
                    <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                        Ya. Studio mengekspor file PDF beresolusi 300 DPI pada rasio A4 Landscape atau A3 Portrait berisi 13 halaman lengkap dari cover hingga Desember.
                    </p>
                </details>

                <details class="kp-faq-item py-4">
                    <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                        <span>Apakah tanggal merah Indonesia sudah tersedia otomatis?</span>
                        <span class="kp-faq-plus text-rl-accent text-lg transition-transform duration-150">+</span>
                    </summary>
                    <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                        Ya. Tanggal libur nasional, cuti bersama resmi di Indonesia, dan daftar jadwal lomba lari populer sudah tertanam langsung pada kalender {{ $nextYear }}.
                    </p>
                </details>

                <details class="kp-faq-item py-4">
                    <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                        <span>Apakah perlu mendaftar atau membayar sebelum mengunduh?</span>
                        <span class="kp-faq-plus text-rl-accent text-lg transition-transform duration-150">+</span>
                    </summary>
                    <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                        Tidak perlu membuat akun. Anda bisa langsung membuka Studio atau Wizard Cepat, menyusun seluruh halaman, dan mengekspor berkas PDF secara gratis. Untuk menyimpan lebih banyak proyek ke cloud, login akun RuangLari.
                    </p>
                </details>

                <details class="kp-faq-item py-4">
                    <summary class="flex items-center justify-between gap-4 font-bold text-sm text-rl-text cursor-pointer list-none" style="font-family: var(--rl27-display);">
                        <span>Bagaimana keamanan foto pribadi yang saya unggah?</span>
                        <span class="kp-faq-plus text-rl-accent text-lg transition-transform duration-150">+</span>
                    </summary>
                    <p class="mt-2.5 text-xs text-rl-secondary leading-relaxed">
                        Foto yang Anda pilih di landing &amp; mode uji coba diproses langsung di browser perangkat Anda untuk pratinjau dan pembuatan dokumen cetak.
                    </p>
                </details>
            </div>
        </div>
    </section>

    {{-- =========================================================
        5. DARK CLOSING CTA BAND
    ========================================================== --}}
    <section class="rl27-section rl27-section--ink rl-keep-dark">
        <div class="rl27-container flex flex-col lg:flex-row lg:items-center justify-between gap-8">
            <div class="max-w-2xl">
                <div class="rl27-eyebrow rl27-eyebrow--light">Siap Cetak {{ $nextYear }}</div>
                <h2 class="mt-3 text-3xl sm:text-4xl font-bold text-white leading-tight" style="font-family: var(--rl27-display);">
                    Mulai rancang kalender lari {{ $nextYear }} dalam hitungan menit.
                </h2>
                <p class="mt-3 text-sm text-slate-300 leading-relaxed">
                    Gunakan kanvas Studio Desain lengkap untuk kontrol penuh atau Wizard bertahap untuk menyusun 13 halaman otomatis.
                </p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                <a href="{{ $studioUrl }}" class="rl27-btn rl27-btn-hero">
                    Buka Studio Desain <span class="rl27-arrow">&rarr;</span>
                </a>
                <a href="{{ $wizardUrl }}" class="rl27-btn rl27-btn-hero-outline">
                    Coba Mode Wizard
                </a>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('.kp-tab-btn');
    const panels = {
        '1m': {
            el: document.getElementById('kpSpecimen1m'),
            meta: 'Format 1 Bulan · Meja A4 Landscape',
            title: 'JANUARI {{ $nextYear }}'
        },
        '2m': {
            el: document.getElementById('kpSpecimen2m'),
            meta: 'Format 2 Bulan · 7 Halaman Ringkas',
            title: 'JAN - FEB {{ $nextYear }}'
        },
        '4m': {
            el: document.getElementById('kpSpecimen4m'),
            meta: 'Format 4 Bulan · Rekap Kuartal Cetak',
            title: 'JAN - APR {{ $nextYear }}'
        }
    };
    const metaLabel = document.getElementById('kpSpecimenMeta');
    const titleLabel = document.getElementById('kpSpecimenTitle');

    tabButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = btn.getAttribute('data-specimen-tab');
            if (!panels[key]) return;

            tabButtons.forEach(function (other) {
                const isActive = other === btn;
                other.setAttribute('aria-selected', isActive ? 'true' : 'false');
                other.classList.toggle('bg-lime-400', isActive);
                other.classList.toggle('text-slate-950', isActive);
                other.classList.toggle('font-bold', isActive);
                other.classList.toggle('bg-slate-950', !isActive);
                other.classList.toggle('text-slate-300', !isActive);
                other.classList.toggle('font-semibold', !isActive);
            });

            Object.keys(panels).forEach(function (k) {
                if (panels[k].el) {
                    panels[k].el.classList.toggle('hidden', k !== key);
                }
            });

            if (metaLabel) metaLabel.textContent = panels[key].meta;
            if (titleLabel) titleLabel.textContent = panels[key].title;
        });
    });

    const photoInput = document.getElementById('kpLandingPhotoInput');
    const photoDrop = document.getElementById('kpSpecimenPhotoDrop');
    const photoImg = document.getElementById('kpSpecimenPhotoImg');
    const uploadBtn = document.getElementById('kpUploadPhotoBtn');
    const resetBtn = document.getElementById('kpResetPhotoBtn');
    const continueBtn = document.getElementById('kpContinueWithPhotoBtn');
    const photoHint = document.getElementById('kpPhotoHint');
    const subtitleLabel = document.getElementById('kpSpecimenSubtitle');
    let currentObjectUrl = null;

    function openHandoffDb() {
        return new Promise(function (resolve, reject) {
            if (!window.indexedDB) return reject(new Error('IndexedDB unsupported'));
            const req = window.indexedDB.open('kp_landing_handoff', 1);
            req.onupgradeneeded = function () {
                const db = req.result;
                if (!db.objectStoreNames.contains('photos')) {
                    db.createObjectStore('photos');
                }
            };
            req.onsuccess = function () { resolve(req.result); };
            req.onerror = function () { reject(req.error); };
        });
    }

    async function saveLandingPhotoBlob(blob, filename) {
        try {
            const db = await openHandoffDb();
            return new Promise(function (resolve, reject) {
                const tx = db.transaction('photos', 'readwrite');
                tx.objectStore('photos').put({ blob: blob, name: filename, ts: Date.now() }, 'cover_photo');
                tx.oncomplete = function () { db.close(); resolve(true); };
                tx.onerror = function () { db.close(); reject(tx.error); };
            });
        } catch (e) {
            return false;
        }
    }

    async function clearLandingPhotoBlob() {
        try {
            const db = await openHandoffDb();
            return new Promise(function (resolve) {
                const tx = db.transaction('photos', 'readwrite');
                tx.objectStore('photos').delete('cover_photo');
                tx.oncomplete = function () { db.close(); resolve(); };
                tx.onerror = function () { db.close(); resolve(); };
            });
        } catch (e) {}
    }

    async function handleSelectedPhoto(file) {
        if (!file || !file.type || !file.type.startsWith('image/')) return;
        if (currentObjectUrl) URL.revokeObjectURL(currentObjectUrl);
        currentObjectUrl = URL.createObjectURL(file);
        if (photoImg) photoImg.src = currentObjectUrl;
        if (subtitleLabel) subtitleLabel.textContent = file.name.toUpperCase() + ' · PRATINJAU LOKAL';

        await saveLandingPhotoBlob(file, file.name);

        if (typeof setSlotPhoto === 'function') {
            const customImg = new Image();
            customImg.onload = function () {
                setSlotPhoto(0, 0, customImg);
                if (typeof window.renderLandingTemplates === 'function') {
                    window.renderLandingTemplates();
                }
            };
            customImg.src = currentObjectUrl;
        }

        if (resetBtn) resetBtn.classList.remove('hidden');
        if (continueBtn) continueBtn.classList.remove('hidden');
        if (photoHint) photoHint.classList.add('hidden');
    }

    if (uploadBtn && photoInput) {
        uploadBtn.addEventListener('click', function () { photoInput.click(); });
    }
    if (photoDrop && photoInput) {
        photoDrop.addEventListener('click', function () { photoInput.click(); });
        photoDrop.addEventListener('dragover', function (e) {
            e.preventDefault();
            photoDrop.classList.add('ring-2', 'ring-lime-400');
        });
        photoDrop.addEventListener('dragleave', function () {
            photoDrop.classList.remove('ring-2', 'ring-lime-400');
        });
        photoDrop.addEventListener('drop', function (e) {
            e.preventDefault();
            photoDrop.classList.remove('ring-2', 'ring-lime-400');
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (file) handleSelectedPhoto(file);
        });
    }
    if (photoInput) {
        photoInput.addEventListener('change', function (e) {
            const file = e.target.files && e.target.files[0];
            if (file) handleSelectedPhoto(file);
        });
    }
    if (resetBtn) {
        resetBtn.addEventListener('click', async function () {
            if (currentObjectUrl) {
                URL.revokeObjectURL(currentObjectUrl);
                currentObjectUrl = null;
            }
            if (photoImg) photoImg.src = photoImg.getAttribute('data-default-src');
            if (subtitleLabel) subtitleLabel.textContent = 'BOROBUDUR MARATHON · 42.195 KM';
            if (photoInput) photoInput.value = '';
            resetBtn.classList.add('hidden');
            if (continueBtn) continueBtn.classList.add('hidden');
            if (photoHint) photoHint.classList.remove('hidden');
            if (typeof setSlotPhoto === 'function') {
                setSlotPhoto(0, 0, null);
                if (typeof window.renderLandingTemplates === 'function') {
                    window.renderLandingTemplates();
                }
            }
            await clearLandingPhotoBlob();
        });
    }
});
</script>
<script>
    window.KP_BG_BASE_URL = "{{ asset('images/kalender-pelari/bg') }}/";
</script>
<script src="{{ asset('js/kalender-pelari/data.js') }}"></script>
<script src="{{ asset('js/kalender-pelari/state.js') }}"></script>
<script src="{{ asset('js/kalender-pelari/canvas.js') }}"></script>
<script>
(function () {
    let previewTimer = null;
    const baseStudioUrl = @json($studioUrl);

    function renderLandingTemplatesNow() {
        previewTimer = null;
        const tplInput = document.getElementById('template');
        const paperInput = document.getElementById('paper');
        const accentInput = document.getElementById('accent');
        const layoutInput = document.getElementById('layout');
        if (!tplInput || !paperInput || !accentInput || !layoutInput || typeof draw !== 'function') return;

        const isWall = layoutInput.value === 'wall';

        const canvases = document.querySelectorAll('.kp-landing-tpl-canvas');
        canvases.forEach(function (c) {
            const t = c.getAttribute('data-template') || 'classic';
            const useWall = (t === 'poster12m') ? true : isWall;
            const prevLayout = layoutInput.value;
            layoutInput.value = useWall ? 'wall' : 'landscape';

            const w = useWall ? 220 : 260;
            const h = useWall ? 330 : 174;
            if (c.width !== w || c.height !== h) {
                c.width = w;
                c.height = h;
            }

            tplInput.value = t;
            const pal = (typeof palettes !== 'undefined' && palettes[t]) ? palettes[t] : ['#f45123', '#ffffff'];
            accentInput.value = pal[0];
            paperInput.value = pal[1];

            try {
                draw(c, 0);
            } catch (e) {}

            layoutInput.value = prevLayout;
        });
    }

    window.renderLandingTemplates = function () {
        if (previewTimer) clearTimeout(previewTimer);
        previewTimer = setTimeout(renderLandingTemplatesNow, 60);
    };

    window.render = window.renderLandingTemplates;

    document.addEventListener('DOMContentLoaded', function () {
        window.renderLandingTemplates();

        const layoutBtns = document.querySelectorAll('.kp-tpl-layout-btn');
        const layoutInput = document.getElementById('layout');
        const tplLinks = document.querySelectorAll('[data-tpl-link]');

        layoutBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetLayout = btn.getAttribute('data-tpl-layout') || 'wall';
                if (layoutInput) layoutInput.value = targetLayout;

                layoutBtns.forEach(function (b) {
                    b.classList.toggle('is-active', b.getAttribute('data-tpl-layout') === targetLayout);
                });

                tplLinks.forEach(function (a) {
                    const tplId = a.getAttribute('data-tpl-link');
                    const formatParam = (targetLayout === 'wall' || tplId === 'poster12m') ? 'A3_LANDSCAPE' : 'A4_LANDSCAPE';
                    const layoutParam = (tplId === 'poster12m') ? 'wall' : targetLayout;
                    a.href = baseStudioUrl + '?template=' + encodeURIComponent(tplId) + '&format=' + formatParam + '&layout=' + layoutParam;
                });

                renderLandingTemplatesNow();
            });
        });
    });

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(function () {
            window.renderLandingTemplates();
        });
    }
})();
</script>
@endpush
