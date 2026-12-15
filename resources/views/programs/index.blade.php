@extends('layouts.pacerhub', ['supportsLightTheme' => true, 'themeAdapt' => true])

@section('title', 'Program Lari Terstruktur: 5K, 10K & Half Marathon | Ruang Lari')
@section('meta_title', 'Program Lari Terstruktur: 5K, 10K & Half Marathon | Ruang Lari')
@section('meta_description', 'Program lari terstruktur untuk 5K, 10K, dan Half Marathon bersama coach berlisensi Ruang Lari. Temukan program sesuai level Anda lewat Quick Assessment 30 detik.')
@section('meta_keywords', 'program lari, program lari pemula, program lari 5k, program lari 10k, program lari half marathon, jadwal latihan lari, coaching lari online, training plan lari')
@section('canonical_url', route('programs.index'))
@section('og_image', asset('images/hero/indonesian-runner-sunrise.jpg'))

@push('styles')
    @php
        $heroLcpUrl = !empty($heroSlides[0])
            ? $heroSlides[0]
            : 'https://ruanglari.com/storage/blog/media/92e97762-78b7-48e4-8b94-176b4e7fdf95.webp';
    @endphp
    <link rel="preload" as="image" href="{{ $heroLcpUrl }}" fetchpriority="high" media="(min-width: 640px)">
    <style>
        /* Ambient Hero Background Slider */
        .rl-hero-bg-slider {
            position: absolute;
            inset: 0;
            overflow: hidden;
            pointer-events: none;
            z-index: 0;
        }
        .rl-hero-bg-slide {
            position: absolute;
            inset: -6% -6%;
            opacity: 0;
            visibility: hidden;
            transition: opacity 1.4s cubic-bezier(0.16, 1, 0.3, 1), visibility 1.4s ease;
            will-change: transform, opacity;
        }
        .rl-hero-bg-slide.is-active {
            opacity: 1;
            visibility: visible;
            z-index: 1;
        }
        .rl-hero-bg-img {
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center 35%;
            background-repeat: no-repeat;
            filter: brightness(0.68) contrast(1.06);
            transform: translate3d(0, 0, 0) scale(1.04);
        }
        .rl-hero-bg-scrim {
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg,
                rgba(10, 17, 13, 0.96) 0%,
                rgba(10, 17, 13, 0.90) 46%,
                rgba(10, 17, 13, 0.66) 76%,
                rgba(10, 17, 13, 0.44) 100%
            );
            z-index: 2;
            pointer-events: none;
        }
        .rl-hero-bg-gradient {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg,
                rgba(10, 17, 13, 0.36) 0%,
                transparent 40%,
                rgba(10, 17, 13, 0.92) 100%
            );
            z-index: 3;
            pointer-events: none;
        }
        .rl-hero-bg-nav {
            position: absolute;
            top: 1.5rem;
            right: clamp(1rem, 4vw, 3rem);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            z-index: 20;
        }
        .rl-bg-dot {
            width: 26px;
            height: 3px;
            background: rgba(255, 255, 255, 0.24);
            border: 0;
            border-radius: 2px;
            padding: 0;
            cursor: pointer;
            transition: width 0.25s ease, background-color 0.25s ease;
        }
        .rl-bg-dot:hover {
            background: rgba(255, 255, 255, 0.55);
        }
        .rl-bg-dot.is-active {
            width: 42px;
            background: var(--rl27-hero-accent);
        }

        .font-editorial-heading {
            font-family: var(--rl27-display, 'Inter Tight', 'Sora', sans-serif);
            letter-spacing: -0.03em;
            font-weight: 800;
        }
        .font-body {
            font-family: var(--rl27-body, 'Inter', sans-serif);
        }
        .font-numeric {
            font-family: var(--rl27-mono, 'JetBrains Mono', monospace);
            font-variant-numeric: tabular-nums;
        }
        .rl27-field {
            background-color: var(--rl27-card-2);
            border: 1px solid var(--rl27-line);
            color: var(--rl27-text);
            border-radius: 0.375rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .rl27-field:focus-visible {
            outline: none;
            border-color: var(--rl27-accent-text);
            box-shadow: 0 0 0 2px var(--rl-accent-soft, rgba(213, 255, 88, 0.2));
        }
        .rl27-field option {
            background-color: var(--rl27-card);
            color: var(--rl27-text);
        }
        .journey-step-btn {
            background: var(--rl27-card);
            border: 1px solid var(--rl27-line);
            border-radius: 0.5rem;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .journey-step-btn.is-active {
            border-color: var(--rl27-accent-text);
            background: var(--rl27-card-2);
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
@endpush

@section('content')
@php
    if (!isset($heroSlides) || empty($heroSlides)) {
        $homepageContent = \Illuminate\Support\Facades\Cache::remember('home.content', 3600, function () {
            return \App\Models\HomepageContent::first();
        });
        $heroSlides = ($homepageContent && !empty($homepageContent->hero_slides))
            ? $homepageContent->hero_slides
            : [
                'https://ruanglari.com/storage/blog/media/92e97762-78b7-48e4-8b94-176b4e7fdf95.webp',
                'https://ruanglari.com/storage/blog/media/305fd042-17e8-4e89-86d7-8666d4e2229f.webp',
                'https://ruanglari.com/storage/blog/media/21bb785d-d104-4129-99ce-d84ae98afd3a.webp',
            ];
    }

    $initialRec = (!empty($assessmentPrograms) && count($assessmentPrograms) > 0)
        ? $assessmentPrograms[0]
        : null;

    $hasActiveCatalogFilters = request()->hasAny(['search', 'category', 'difficulty', 'price_type'])
        || (request('sort') && !in_array(request('sort'), ['popular', 'newest'], true));
@endphp

<div class="rl27-page min-h-screen pt-0 pb-16 font-body">

    {{-- ====================================================================
         1. HERO SECTION (SINGLE CLEAR FOCUS & VALUE PROPOSITION)
         ==================================================================== --}}
    <section class="rl-keep-dark relative overflow-hidden bg-slate-950 border-b border-slate-800">
        <div class="rl-hero-bg-slider" id="heroBgSlider" aria-hidden="true">
            @foreach($heroSlides as $sIdx => $slideUrl)
                <div class="rl-hero-bg-slide {{ $sIdx === 0 ? 'is-active' : '' }}" data-bg-index="{{ $sIdx }}">
                    <div class="rl-hero-bg-img" style="background-image: url('{{ $slideUrl }}');"></div>
                </div>
            @endforeach
            <div class="rl-hero-bg-scrim"></div>
            <div class="rl-hero-bg-gradient"></div>
        </div>

        <div class="rl-hero-bg-nav" id="heroBgNav" aria-label="Kontrol latar foto hero">
            @foreach($heroSlides as $sIdx => $slideUrl)
                <button type="button" class="rl-bg-dot {{ $sIdx === 0 ? 'is-active' : '' }}" data-slide-to="{{ $sIdx }}" aria-label="Slide {{ $sIdx + 1 }}"></button>
            @endforeach
        </div>

        <div class="rl27-container py-14 sm:py-20 lg:py-24 relative z-10">
            <nav class="rl27-tool-crumb mb-6" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <strong>Program Lari</strong>
            </nav>

            <div class="max-w-3xl space-y-6">
                <h1 class="text-3xl sm:text-5xl lg:text-[54px] font-editorial-heading text-white leading-[1.04] text-balance">
                    Program Lari Terstruktur untuk <span style="color: var(--rl27-hero-accent);">5K, 10K, dan Half Marathon.</span>
                </h1>

                <p class="text-slate-200 text-base sm:text-lg leading-relaxed max-w-2xl">
                    Berlatih lebih terarah bersama coach berlisensi Ruang Lari. Dapatkan kurikulum mingguan berbasis sains, kalibrasi pace VDOT personal, dan progresi beban yang aman agar Anda mencapai garis finish lebih kuat tanpa cedera.
                </p>

                {{-- 1 Primary CTA + 1 Secondary CTA --}}
                <div class="flex flex-wrap items-center gap-3.5 pt-2">
                    <a href="#quick-assessment" class="rl27-btn rl27-btn-hero">
                        Temukan Program Sesuai Level
                    </a>
                    <a href="#katalog-program-coach" class="rl27-btn rl27-btn-hero-outline">
                        Lihat Katalog Program
                    </a>
                </div>

                {{-- 4 Key Benefits Strip --}}
                <div class="pt-6 mt-4 border-t border-slate-800 grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6">
                    <div>
                        <span class="block text-xs font-semibold text-white">Kurikulum Berbasis Sains</span>
                        <span class="block text-xs text-slate-300 mt-0.5">Periodisasi VDOT &amp; aerobik 80/20</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-white">Coach Berlisensi</span>
                        <span class="block text-xs text-slate-300 mt-0.5">{{ $totalCoaches ?: 4 }}+ pelatih aktif terverifikasi</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-white">Dashboard Progres</span>
                        <span class="block text-xs text-slate-300 mt-0.5">Pantau jadwal &amp; volume harian</span>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-white">Progresi Bebas Cedera</span>
                        <span class="block text-xs text-slate-300 mt-0.5">Batas aman kenaikan 10% / minggu</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         2. QUICK ASSESSMENT WIZARD + INTEGRATED VDOT CALCULATOR
         ==================================================================== --}}
    <section id="quick-assessment" class="rl27-band-alt py-14 sm:py-20 scroll-mt-20">
        <div class="rl27-container">
            <div class="max-w-2xl mb-8 sm:mb-10">
                <span class="rl27-kicker mb-2">Quick Assessment</span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-editorial-heading leading-tight" style="color: var(--rl27-text);">
                    Temukan Program Lari yang Tepat dalam 30&nbsp;Detik
                </h2>
                <p class="text-sm sm:text-base mt-2 leading-relaxed" style="color: var(--rl27-secondary);">
                    Pilih pengalaman berlari, sasaran latihan, dan jarak target Anda. Sistem akan mencocokkan kurikulum coach yang paling sesuai dengan kapasitas fisik Anda saat ini.
                </p>
            </div>

            <div class="rl27-assess-shell p-5 sm:p-8 space-y-6">
                {{-- 3-Step Interactive Selector Grid --}}
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {{-- Step 1: Pengalaman Lari --}}
                    <div class="space-y-2.5" role="group" aria-labelledby="assess-label-exp">
                        <div class="flex items-center justify-between">
                            <span id="assess-label-exp" class="text-xs font-bold uppercase tracking-wider font-numeric" style="color: var(--rl27-text);">
                                01. Pengalaman Lari
                            </span>
                            <span class="text-xs" style="color: var(--rl27-muted);">Pilih 1</span>
                        </div>
                        <div class="space-y-2">
                            <button type="button" class="rl27-assess-opt js-assess-opt is-selected" data-field="experience" data-value="pemula" aria-pressed="true">
                                <div>
                                    <span class="block text-sm font-semibold">Baru Mulai / Pemula</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">Belum rutin atau lari di bawah 5&nbsp;KM</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                            <button type="button" class="rl27-assess-opt js-assess-opt" data-field="experience" data-value="menengah" aria-pressed="false">
                                <div>
                                    <span class="block text-sm font-semibold">Rutin Lari / Menengah</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">Aktif lari 2-3x seminggu, nyaman 5K-10K</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                            <button type="button" class="rl27-assess-opt js-assess-opt" data-field="experience" data-value="lanjutan" aria-pressed="false">
                                <div>
                                    <span class="block text-sm font-semibold">Berpengalaman / Lanjutan</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">Terbiasa interval, tempo &amp; kejar PB</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                        </div>
                    </div>

                    {{-- Step 2: Target Utama --}}
                    <div class="space-y-2.5" role="group" aria-labelledby="assess-label-goal">
                        <div class="flex items-center justify-between">
                            <span id="assess-label-goal" class="text-xs font-bold uppercase tracking-wider font-numeric" style="color: var(--rl27-text);">
                                02. Target Utama
                            </span>
                            <span class="text-xs" style="color: var(--rl27-muted);">Pilih 1</span>
                        </div>
                        <div class="space-y-2">
                            <button type="button" class="rl27-assess-opt js-assess-opt is-selected" data-field="goal" data-value="finish_first" aria-pressed="true">
                                <div>
                                    <span class="block text-sm font-semibold">Finish Lari Non-Stop Pertama</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">Bangun konsistensi &amp; napas stabil</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                            <button type="button" class="rl27-assess-opt js-assess-opt" data-field="goal" data-value="race_prep" aria-pressed="false">
                                <div>
                                    <span class="block text-sm font-semibold">Race Preparation Terstruktur</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">Persiapan menuju tanggal event resmi</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                            <button type="button" class="rl27-assess-opt js-assess-opt" data-field="goal" data-value="improve_pb" aria-pressed="false">
                                <div>
                                    <span class="block text-sm font-semibold">Perbaiki Pace &amp; Rekor Waktu</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">Naikkan ambang laktat &amp; VO2max</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                            <button type="button" class="rl27-assess-opt js-assess-opt" data-field="goal" data-value="weight_loss" aria-pressed="false">
                                <div>
                                    <span class="block text-sm font-semibold">Weight Loss &amp; Kebugaran</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">Bakar lemak aman di zona aerobik</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                        </div>
                    </div>

                    {{-- Step 3: Race Distance --}}
                    <div class="space-y-2.5" role="group" aria-labelledby="assess-label-dist">
                        <div class="flex items-center justify-between">
                            <span id="assess-label-dist" class="text-xs font-bold uppercase tracking-wider font-numeric" style="color: var(--rl27-text);">
                                03. Target Jarak Lomba
                            </span>
                            <span class="text-xs" style="color: var(--rl27-muted);">Pilih 1</span>
                        </div>
                        <div class="grid grid-cols-2 lg:grid-cols-1 gap-2">
                            <button type="button" class="rl27-assess-opt js-assess-opt is-selected" data-field="distance" data-value="5k" aria-pressed="true">
                                <div>
                                    <span class="block text-sm font-semibold">5K</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">5 Kilometer • Fondasi &amp; Speed</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                            <button type="button" class="rl27-assess-opt js-assess-opt" data-field="distance" data-value="10k" aria-pressed="false">
                                <div>
                                    <span class="block text-sm font-semibold">10K</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">10 Kilometer • Daya Tahan &amp; Tempo</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                            <button type="button" class="rl27-assess-opt js-assess-opt" data-field="distance" data-value="21k" aria-pressed="false">
                                <div>
                                    <span class="block text-sm font-semibold">Half Marathon</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">21.1 Kilometer • Long Endurance</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                            <button type="button" class="rl27-assess-opt js-assess-opt" data-field="distance" data-value="42k" aria-pressed="false">
                                <div>
                                    <span class="block text-sm font-semibold">Full Marathon</span>
                                    <span class="block text-xs mt-0.5" style="color: var(--rl27-muted);">42.2 Kilometer • Marathon Prep</span>
                                </div>
                                <span class="rl27-assess-dot" aria-hidden="true">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Integrated Optional VDOT Pace Calculator (Preserves 100% of existing VDOT calculator capability) --}}
                <details id="vdot-precision-drawer" class="pt-4 border-t border-[var(--rl27-line)] group">
                    <summary class="flex flex-wrap items-center justify-between gap-3 cursor-pointer list-none select-none">
                        <div class="flex items-center gap-2.5">
                            <span class="rl27-tag-status">Opsional • Presisi VDOT</span>
                            <span class="text-xs sm:text-sm font-semibold" style="color: var(--rl27-text);">
                                Punya catatan waktu PB terakhir? Hitung Skor VDOT &amp; Zona Pace Latihan
                            </span>
                        </div>
                        <span class="text-xs font-semibold underline" style="color: var(--rl27-accent-text);">
                            Buka Kalkulator VDOT
                        </span>
                    </summary>

                    <div class="mt-5 p-5 rounded-lg rl27-surface-sub space-y-5">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-end">
                            <div class="lg:col-span-4">
                                <label for="hero_vdot_distance" class="block text-xs font-semibold mb-1.5" style="color: var(--rl27-secondary);">
                                    Jarak Acuan / Rekor Personal (PB)
                                </label>
                                <select id="hero_vdot_distance" aria-label="Jarak acuan atau rekor personal" class="w-full px-3.5 py-2.5 text-xs sm:text-sm rl27-field">
                                    <option value="5K">5K (5 Kilometer)</option>
                                    <option value="10K">10K (10 Kilometer)</option>
                                    <option value="21K" selected>Half Marathon (21.1K)</option>
                                    <option value="42K">Full Marathon (42.2K)</option>
                                </select>
                            </div>

                            <div class="lg:col-span-5" id="hero_vdot_time_group">
                                <label class="block text-xs font-semibold mb-1.5" style="color: var(--rl27-secondary);">
                                    Catatan Waktu Tempuh (Jam : Menit : Detik)
                                </label>
                                <div class="grid grid-cols-3 gap-2 font-numeric">
                                    <div>
                                        <input type="number" id="hero_vdot_h" min="0" max="23" value="1" aria-label="Jam catatan PB" inputmode="numeric" class="w-full px-3 py-2.5 text-center text-sm font-bold rl27-field">
                                    </div>
                                    <div>
                                        <input type="number" id="hero_vdot_m" min="0" max="59" value="55" aria-label="Menit catatan PB" inputmode="numeric" class="w-full px-3 py-2.5 text-center text-sm font-bold rl27-field">
                                    </div>
                                    <div>
                                        <input type="number" id="hero_vdot_s" min="0" max="59" value="00" aria-label="Detik catatan PB" inputmode="numeric" class="w-full px-3 py-2.5 text-center text-sm font-bold rl27-field">
                                    </div>
                                </div>
                            </div>

                            <div class="lg:col-span-3">
                                <button type="button" id="btn-hero-vdot-calculate" class="rl27-btn rl27-btn-primary w-full cursor-pointer">
                                    Kalibrasi Pace &amp; Level
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap text-xs">
                            <span style="color: var(--rl27-muted);">Contoh PB cepat:</span>
                            <button type="button" class="hero-vdot-preset px-2.5 py-1 rounded border border-[var(--rl27-line)] text-xs font-numeric cursor-pointer hover:border-[var(--rl27-accent-text)]" style="background: var(--rl27-card); color: var(--rl27-text);" data-dist="5K" data-h="0" data-m="28" data-s="0">5K 28:00</button>
                            <button type="button" class="hero-vdot-preset px-2.5 py-1 rounded border border-[var(--rl27-line)] text-xs font-numeric cursor-pointer hover:border-[var(--rl27-accent-text)]" style="background: var(--rl27-card); color: var(--rl27-text);" data-dist="10K" data-h="0" data-m="58" data-s="0">10K 58:00</button>
                            <button type="button" class="hero-vdot-preset px-2.5 py-1 rounded border border-[var(--rl27-line)] text-xs font-numeric cursor-pointer hover:border-[var(--rl27-accent-text)]" style="background: var(--rl27-card); color: var(--rl27-text);" data-dist="21K" data-h="1" data-m="55" data-s="0">HM 1:55:00</button>
                            <button type="button" class="hero-vdot-preset px-2.5 py-1 rounded border border-[var(--rl27-line)] text-xs font-numeric cursor-pointer hover:border-[var(--rl27-accent-text)]" style="background: var(--rl27-card); color: var(--rl27-text);" data-dist="42K" data-h="4" data-m="15" data-s="0">FM 4:15:00</button>
                        </div>

                        {{-- VDOT Result Output --}}
                        <div id="hero_vdot_result" class="hidden pt-4 border-t border-[var(--rl27-line)] space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-md border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                <div>
                                    <span class="text-xs font-numeric uppercase" style="color: var(--rl27-muted);">Skor VDOT Personal</span>
                                    <span id="hero_vdot_score_display" class="text-2xl font-bold font-numeric block mt-0.5" style="color: var(--rl27-text);">42.5</span>
                                </div>
                                <div class="sm:text-right">
                                    <span class="text-xs font-numeric uppercase" style="color: var(--rl27-muted);">Kategori Tingkat Latihan</span>
                                    <span id="hero_vdot_fitness_level" class="text-sm font-bold block mt-1" style="color: var(--rl27-accent-text);">Menengah (Intermediate)</span>
                                </div>
                            </div>

                            <div class="rl27-seg-group">
                                <button type="button" id="hero_vdot_tab_paces_btn" class="rl27-seg-btn is-active">Zona Pace Latihan</button>
                                <button type="button" id="hero_vdot_tab_races_btn" class="rl27-seg-btn">Prediksi Waktu Lomba</button>
                            </div>

                            <div id="hero_vdot_tab_paces_content" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 text-xs">
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Easy (Aerobik)</span>
                                    <strong id="hero_vdot_easy_pace" class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">05:50 - 06:25/km</strong>
                                </div>
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Marathon Pace</span>
                                    <strong id="hero_vdot_marathon_pace" class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">05:15/km</strong>
                                </div>
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Threshold Tempo</span>
                                    <strong id="hero_vdot_tempo_pace" class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">04:55/km</strong>
                                </div>
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Interval VO2max</span>
                                    <strong class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">
                                        <span id="hero_vdot_interval_pace">04:30/km</span>
                                        <span id="hero_vdot_interval_400m" class="text-xs font-normal" style="color: var(--rl27-muted);">(108s)</span>
                                    </strong>
                                </div>
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Repetition</span>
                                    <strong class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">
                                        <span id="hero_vdot_repetition_pace">04:12/km</span>
                                        <span id="hero_vdot_repetition_400m" class="text-xs font-normal" style="color: var(--rl27-muted);">(100s)</span>
                                    </strong>
                                </div>
                            </div>

                            <div id="hero_vdot_tab_races_content" class="hidden grid grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Target 5K</span>
                                    <strong id="hero_vdot_race_5k" class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">-</strong>
                                </div>
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Target 10K</span>
                                    <strong id="hero_vdot_race_10k" class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">-</strong>
                                </div>
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Half Marathon 21.1K</span>
                                    <strong id="hero_vdot_race_21k" class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">-</strong>
                                </div>
                                <div class="p-3 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">
                                    <span class="block" style="color: var(--rl27-muted);">Marathon 42.2K</span>
                                    <strong id="hero_vdot_race_42k" class="font-numeric text-sm block mt-1" style="color: var(--rl27-text);">-</strong>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <a id="hero_vdot_action_btn" href="#katalog-program-coach" class="rl27-btn rl27-btn-outline text-xs">
                                    Lihat Program Pelatih Sesuai Level Anda
                                </a>
                            </div>
                        </div>
                    </div>
                </details>
            </div>

            {{-- ================================================================
                 3. PROGRAM RECOMMENDATION (SHOWN IMMEDIATELY BEFORE PROGRAM LIST)
                 ================================================================ --}}
            @if($initialRec)
            <div id="program-recommendation" class="mt-8 rl27-rec-spotlight rl-keep-dark p-6 sm:p-8 transition-colors" aria-live="polite">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-6 border-b border-slate-800">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="rl27-prog-badge rl27-prog-badge--recommended">Recommended</span>
                        <span id="rec-profile-summary" class="text-xs font-numeric text-slate-300">
                            Cocok untuk Profil: Pemula • Finish Pertama • Target 5K
                        </span>
                    </div>
                    <span class="text-xs font-numeric text-lime-300">Rekomendasi Personal Anda</span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center">
                    {{-- Cover Preview --}}
                    <div class="lg:col-span-4">
                        <a id="rec-prog-img-link" href="{{ $initialRec['url'] }}" class="block relative aspect-[16/10] rounded-lg overflow-hidden bg-slate-900 border border-slate-800">
                            <img id="rec-prog-img"
                                 src="{{ $initialRec['featured_img'] }}"
                                 alt="{{ $initialRec['title'] }}"
                                 width="400"
                                 height="250"
                                 class="w-full h-full object-cover"
                                 loading="lazy">
                            <span id="rec-prog-dist" class="rl27-prog-dist absolute top-3 left-3">{{ $initialRec['distance_label'] }}</span>
                        </a>
                    </div>

                    {{-- Recommendation Details & Reasoning --}}
                    <div class="lg:col-span-8 space-y-4">
                        <div>
                            <p id="rec-prog-target" class="text-xs font-semibold uppercase tracking-wider text-lime-300 font-numeric">
                                {{ $initialRec['target_runner'] }}
                            </p>
                            <h3 id="rec-prog-title" class="text-xl sm:text-2xl lg:text-3xl font-editorial-heading text-white mt-1">
                                {{ $initialRec['title'] }}
                            </h3>
                        </div>

                        {{-- Why Recommended Box --}}
                        <div class="p-4 rounded-md bg-slate-900 border border-slate-800 space-y-1">
                            <span class="block text-xs font-bold uppercase tracking-wider text-slate-300 font-numeric">
                                Mengapa Program Ini Direkomendasikan untuk Anda:
                            </span>
                            <p id="rec-prog-reason" class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                                Dirancang khusus untuk membangun fondasi aerobik yang stabil sejak minggu pertama. Dengan durasi {{ $initialRec['duration_weeks'] }} minggu dan frekuensi {{ $initialRec['weekly_sessions'] }}x latihan per minggu, tubuh Anda beradaptasi secara bertahap tanpa membebani sendi berlebih.
                            </p>
                        </div>

                        {{-- Key Specs + Direct CTA --}}
                        <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex flex-wrap items-center gap-4 sm:gap-6 text-xs font-numeric">
                                <div>
                                    <span class="text-slate-400 block">Durasi</span>
                                    <strong id="rec-prog-duration" class="text-white text-sm">{{ $initialRec['duration_weeks'] }} Minggu</strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">Frekuensi</span>
                                    <strong id="rec-prog-sessions" class="text-white text-sm">{{ $initialRec['weekly_sessions'] }}x / minggu</strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">Coach</span>
                                    <strong id="rec-prog-coach" class="text-white text-sm">{{ $initialRec['coach_name'] }}</strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block">Biaya Program</span>
                                    <strong id="rec-prog-price" class="text-lime-300 text-base">{{ $initialRec['price_formatted'] }}</strong>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                <a id="rec-prog-cta" href="{{ $initialRec['url'] }}" class="rl27-btn rl27-btn-hero">
                                    Mulai Program Ini
                                </a>
                                <a href="{{ route('programs.realistic') }}" class="rl27-btn rl27-btn-hero-outline text-xs">
                                    Generator VDOT Gratis
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </section>

    {{-- ====================================================================
         4 & 5. CURATED PROGRAM LISTING + REDESIGNED PROGRAM CARDS
         ==================================================================== --}}
    <section id="katalog-program-coach" class="rl27-band-base py-16 sm:py-20 scroll-mt-20">
        <div class="rl27-container">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
                <div class="max-w-2xl">
                    <span class="rl27-kicker mb-2">Katalog Program Coach</span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-editorial-heading leading-tight" style="color: var(--rl27-text);">
                        Pilih Kurikulum Sesuai Sasaran Latihan
                    </h2>
                    <p class="text-sm sm:text-base mt-2 leading-relaxed" style="color: var(--rl27-secondary);">
                        Setiap program disusun secara terstruktur lengkap dengan target sesi harian, distribusi intensitas, dan panduan pemulihan.
                    </p>
                </div>
                <div class="text-xs font-numeric shrink-0" style="color: var(--rl27-muted);">
                    Menampilkan <strong id="visible-prog-count" style="color: var(--rl27-text);">{{ min(6, $programs->count()) }}</strong> dari <strong style="color: var(--rl27-text);">{{ $programs->total() }}</strong> program aktif
                </div>
            </div>

            {{-- Category Group Tabs & Preserved Server-Side Filter Form --}}
            <form method="GET" action="{{ route('programs.index') }}#katalog-program-coach" id="catalog-filter-form" class="mb-10 space-y-4">
                <input type="hidden" name="category" id="catalog-category-input" value="{{ request('category') }}">

                @php
                    $curCat = strtolower((string) request('category', ''));
                    $groups = [
                        ['key' => '', 'label' => 'Semua Program', 'count' => $groupCounts['all'] ?? $totalPrograms],
                        ['key' => 'pemula', 'label' => 'Pemula', 'count' => $groupCounts['pemula'] ?? null],
                        ['key' => '5k', 'label' => '5K', 'count' => $groupCounts['5k'] ?? null],
                        ['key' => '10k', 'label' => '10K', 'count' => $groupCounts['10k'] ?? null],
                        ['key' => '21k', 'label' => 'Half Marathon', 'count' => $groupCounts['21k'] ?? null],
                        ['key' => 'weight_loss', 'label' => 'Weight Loss', 'count' => $groupCounts['weight_loss'] ?? null],
                        ['key' => 'race_prep', 'label' => 'Race Preparation', 'count' => $groupCounts['race_prep'] ?? null],
                    ];
                    if (($groupCounts['42k'] ?? 0) > 0 || in_array($curCat, ['42k', 'fm'], true)) {
                        $groups[] = ['key' => '42k', 'label' => 'Marathon 42K', 'count' => $groupCounts['42k'] ?? null];
                    }
                @endphp

                {{-- Primary Category Grouping Bar --}}
                <div class="flex items-center gap-2 overflow-x-auto pb-2" role="tablist" aria-label="Kelompok program lari">
                    @foreach($groups as $grp)
                        @php
                            $isActiveGrp = ($grp['key'] === '' && ($curCat === '' || $curCat === 'all'))
                                || ($grp['key'] === '21k' && in_array($curCat, ['21k', 'hm'], true))
                                || ($grp['key'] === '42k' && in_array($curCat, ['42k', 'fm'], true))
                                || ($grp['key'] === 'weight_loss' && in_array($curCat, ['weight_loss', 'weight-loss'], true))
                                || ($grp['key'] === 'race_prep' && in_array($curCat, ['race_prep', 'race-prep', 'race_preparation'], true))
                                || ($grp['key'] !== '' && $curCat === $grp['key']);
                        @endphp
                        <button type="button"
                                onclick="setCatalogCategory('{{ $grp['key'] }}')"
                                class="rl27-prog-tab {{ $isActiveGrp ? 'is-active' : '' }}">
                            <span>{{ $grp['label'] }}</span>
                            @if($grp['count'] !== null)
                                <span class="rl27-prog-tab-count">{{ $grp['count'] }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>

                {{-- Compact Search, Sort & Filter Toolbar --}}
                <div class="rl27-surface-card p-3.5 sm:p-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                        <div class="lg:col-span-5 relative">
                            <input type="text"
                                   name="search"
                                   id="catalog-search-input"
                                   value="{{ request('search') }}"
                                   aria-label="Cari judul program atau nama pelatih"
                                   autocomplete="off"
                                   spellcheck="false"
                                   placeholder="Cari nama program, coach, atau target waktu…"
                                   class="w-full pl-9 pr-8 py-2 text-xs sm:text-sm rl27-field">
                            <svg class="w-4 h-4 absolute left-3 top-2.5 pointer-events-none" style="color: var(--rl27-muted);" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            @if(request('search'))
                                <button type="button"
                                        onclick="clearCatalogSearch()"
                                        class="absolute right-2.5 top-2 p-0.5 cursor-pointer"
                                        style="color: var(--rl27-muted);"
                                        aria-label="Hapus pencarian">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            @endif
                        </div>

                        <div class="lg:col-span-2">
                            <select name="difficulty"
                                    aria-label="Filter tingkat pengalaman"
                                    onchange="document.getElementById('catalog-filter-form').submit()"
                                    class="w-full py-2 px-3 text-xs sm:text-sm rl27-field cursor-pointer">
                                <option value="" {{ !request('difficulty') ? 'selected' : '' }}>Semua Level</option>
                                <option value="beginner" {{ request('difficulty') === 'beginner' ? 'selected' : '' }}>Pemula</option>
                                <option value="intermediate" {{ request('difficulty') === 'intermediate' ? 'selected' : '' }}>Menengah</option>
                                <option value="advanced" {{ request('difficulty') === 'advanced' ? 'selected' : '' }}>Lanjutan</option>
                            </select>
                        </div>

                        <div class="lg:col-span-2">
                            <select name="price_type"
                                    aria-label="Filter tipe biaya"
                                    onchange="document.getElementById('catalog-filter-form').submit()"
                                    class="w-full py-2 px-3 text-xs sm:text-sm rl27-field cursor-pointer">
                                <option value="" {{ !request('price_type') ? 'selected' : '' }}>Semua Biaya</option>
                                <option value="free" {{ request('price_type') === 'free' ? 'selected' : '' }}>Program Gratis</option>
                                <option value="paid" {{ request('price_type') === 'paid' ? 'selected' : '' }}>Program Premium</option>
                            </select>
                        </div>

                        <div class="lg:col-span-3">
                            <select name="sort"
                                    aria-label="Urutkan daftar program"
                                    onchange="document.getElementById('catalog-filter-form').submit()"
                                    class="w-full py-2 px-3 text-xs sm:text-sm rl27-field cursor-pointer">
                                <option value="popular" {{ request('sort', 'popular') === 'popular' ? 'selected' : '' }}>Urutkan: Terpopuler</option>
                                <option value="newest" {{ request('sort') === 'newest' ? 'selected' : '' }}>Urutkan: Terbaru</option>
                                <option value="rating" {{ request('sort') === 'rating' ? 'selected' : '' }}>Urutkan: Rating Tertinggi</option>
                                <option value="price_asc" {{ request('sort') === 'price_asc' ? 'selected' : '' }}>Urutkan: Harga Terendah</option>
                                <option value="price_desc" {{ request('sort') === 'price_desc' ? 'selected' : '' }}>Urutkan: Harga Tertinggi</option>
                            </select>
                        </div>
                    </div>

                    @if($hasActiveCatalogFilters)
                        <div class="mt-3 pt-3 border-t border-[var(--rl27-line)] flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span style="color: var(--rl27-muted);">Filter aktif:</span>
                                @if(request('category'))
                                    <span class="rl27-tag-status">Kategori: {{ str_replace('_', ' ', request('category')) }}</span>
                                @endif
                                @if(request('difficulty'))
                                    <span class="rl27-tag-status">Level: {{ request('difficulty') }}</span>
                                @endif
                                @if(request('price_type'))
                                    <span class="rl27-tag-status">{{ request('price_type') === 'free' ? 'Gratis' : 'Berbayar' }}</span>
                                @endif
                                @if(request('search'))
                                    <span class="rl27-tag-status">"{{ request('search') }}"</span>
                                @endif
                            </div>
                            <a href="{{ route('programs.index') }}#katalog-program-coach" class="font-semibold hover:underline" style="color: var(--rl27-accent-text);">
                                Reset Semua Filter
                            </a>
                        </div>
                    @endif
                </div>
            </form>

            {{-- Program Cards Grid: Initial Load Max 6 Cards + Progressive Reveal --}}
            @if($programs->count() > 0)
                <div id="programs-catalog-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch">
                    @foreach($programs as $program)
                        @php
                            $dist = strtolower((string) ($program->distance_target ?? '5k'));
                            $diff = strtolower((string) ($program->difficulty ?? 'beginner'));
                            $titleLower = strtolower((string) $program->title);

                            $defaultFallback = match($dist) {
                                '10k' => asset('images/hero/indonesian-runner-sunrise.jpg'),
                                '21k', 'hm' => asset('images/hero/marathon-hero-cinematic.jpg'),
                                '42k', 'fm' => asset('images/hero/jadwal-lari.webp'),
                                default => asset('images/hero/runner-hero.jpg'),
                            };

                            $featuredImg = $defaultFallback;
                            foreach ([
                                $program->thumbnail_url ?? null,
                                $program->banner_url ?? null,
                                $program->thumbnail ? asset('storage/' . ltrim($program->thumbnail, '/')) : null,
                                $program->banner ? asset('storage/' . ltrim($program->banner, '/')) : null,
                            ] as $cand) {
                                if ($cand && is_string($cand) && trim($cand) !== '') {
                                    $featuredImg = str_starts_with($cand, 'http')
                                        ? $cand
                                        : asset('storage/' . ltrim($cand, '/'));
                                    break;
                                }
                            }

                            $coachAvatar = ($program->coach && $program->coach->avatar)
                                ? (str_starts_with($program->coach->avatar, 'http')
                                    ? $program->coach->avatar
                                    : asset('storage/' . ltrim($program->coach->avatar, '/')))
                                : asset('images/profile/17.jpg');

                            $weeklySessions = $diff === 'beginner' ? 3 : ($diff === 'advanced' ? 5 : 4);
                            if (!empty($program->program_json['sessions']) && is_array($program->program_json['sessions'])) {
                                $activeSess = array_filter($program->program_json['sessions'], function ($s) {
                                    return isset($s['type']) && $s['type'] !== 'rest';
                                });
                                $durationWeeks = max(1, (int) ($program->duration_weeks ?? 8));
                                $computed = (int) round(count($activeSess) / $durationWeeks);
                                if ($computed > 0) {
                                    $weeklySessions = min(6, max(2, $computed));
                                }
                            }

                            $distBadgeText = match($dist) {
                                '10k' => '10K',
                                '21k', 'hm' => 'HALF MARATHON',
                                '42k', 'fm' => 'MARATHON 42K',
                                default => '5K',
                            };

                            $targetRunnerLabel = match($diff) {
                                'advanced', 'lanjutan' => 'Untuk Pelari Lanjutan & Target PB',
                                'intermediate', 'menengah' => 'Untuk Pelari Rutin & Persiapan Lomba',
                                default => 'Untuk Pelari Pemula & Fondasi Aman',
                            };

                            $isPemulaCard = $diff === 'beginner' || str_contains($titleLower, 'pemula') || str_contains($titleLower, 'beginner');
                            if (!empty($program->is_featured) || ($loop->first && $curCat === '')) {
                                $cardBadgeLabel = 'Recommended';
                                $cardBadgeClass = 'rl27-prog-badge--recommended';
                            } elseif ((int) $program->enrolled_count >= 20) {
                                $cardBadgeLabel = 'Terlaris';
                                $cardBadgeClass = 'rl27-prog-badge--bestseller';
                            } elseif ($isPemulaCard) {
                                $cardBadgeLabel = 'Pemula';
                                $cardBadgeClass = 'rl27-prog-badge--beginner';
                            } else {
                                $cardBadgeLabel = 'Race Ready';
                                $cardBadgeClass = 'rl27-prog-badge--raceready';
                            }

                            $isExtraCard = $loop->index >= 6;
                        @endphp

                        <article class="rl27-prog-card group {{ $isExtraCard ? 'rl27-extra-prog-card hidden' : '' }}"
                                 data-program-id="{{ $program->id }}">
                            {{-- Cover Thumbnail with Clean Contextual Badges --}}
                            <a href="{{ url('/programs/' . $program->slug) }}"
                               class="relative block w-full aspect-[16/10] overflow-hidden border-b border-[var(--rl27-line)]"
                               style="background: var(--rl27-card-2);"
                               aria-label="{{ $program->title }}">
                                <img src="{{ $featuredImg }}"
                                     alt="{{ $program->title }}"
                                     width="400"
                                     height="250"
                                     class="w-full h-full object-cover object-center group-hover:scale-105 motion-reduce:transform-none transition-transform duration-300"
                                     loading="lazy"
                                     onerror="this.onerror=null; this.src='{{ $defaultFallback }}';">

                                <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2 pointer-events-none">
                                    <span class="rl27-prog-dist">{{ $distBadgeText }}</span>
                                    <span class="rl27-prog-badge {{ $cardBadgeClass }}">{{ $cardBadgeLabel }}</span>
                                </div>
                            </a>

                            {{-- Focused Card Body: Nama, Target Runner, Durasi, Frekuensi, Coach --}}
                            <div class="p-5 flex flex-col flex-1 gap-3.5">
                                <div class="space-y-1">
                                    <span class="block text-xs font-semibold" style="color: var(--rl27-accent-text);">
                                        {{ $targetRunnerLabel }}
                                    </span>
                                    <h3 class="text-lg font-editorial-heading leading-snug line-clamp-2 min-h-[2.9rem]" style="color: var(--rl27-text);">
                                        <a href="{{ url('/programs/' . $program->slug) }}" class="hover:underline">
                                            {{ $program->title }}
                                        </a>
                                    </h3>
                                </div>

                                {{-- 2-Metric Core Spec Bar: Durasi & Frekuensi Latihan --}}
                                <div class="grid grid-cols-2 gap-2.5 p-3 rounded-md rl27-surface-sub font-numeric mt-auto">
                                    <div>
                                        <span class="text-[11px] block" style="color: var(--rl27-muted);">Durasi</span>
                                        <strong class="text-xs sm:text-sm font-bold block mt-0.5" style="color: var(--rl27-text);">
                                            {{ $program->duration_weeks ?: 8 }}&nbsp;Minggu
                                        </strong>
                                    </div>
                                    <div class="border-l border-[var(--rl27-line)] pl-3">
                                        <span class="text-[11px] block" style="color: var(--rl27-muted);">Frekuensi Latihan</span>
                                        <strong class="text-xs sm:text-sm font-bold block mt-0.5" style="color: var(--rl27-text);">
                                            {{ $weeklySessions }}x&nbsp;/&nbsp;minggu
                                        </strong>
                                    </div>
                                </div>

                                {{-- Compact Coach Attribution --}}
                                <div class="flex items-center gap-2.5 pt-1">
                                    <img src="{{ $coachAvatar }}"
                                         alt="{{ $program->coach->name ?? 'Coach' }}"
                                         width="26"
                                         height="26"
                                         class="w-6 h-6 rounded-full object-cover border border-[var(--rl27-line-strong)] shrink-0"
                                         loading="lazy"
                                         onerror="this.onerror=null; this.src='{{ asset('images/profile/17.jpg') }}';">
                                    <span class="text-xs font-medium truncate" style="color: var(--rl27-secondary);">
                                        Coach {{ $program->coach->name ?? 'Ruang Lari' }}
                                    </span>
                                </div>
                            </div>

                            {{-- Card Footer: Harga & Direct CTA --}}
                            <div class="px-5 py-4 border-t border-[var(--rl27-line)] flex items-center justify-between gap-3" style="background: var(--rl27-card-2);">
                                <div class="min-w-0 font-numeric">
                                    <span class="text-[11px] block" style="color: var(--rl27-muted);">Harga Program</span>
                                    <strong class="text-base sm:text-lg font-bold block truncate" style="color: {{ $program->isFree() ? 'var(--rl27-accent-text)' : 'var(--rl27-text)' }};">
                                        {{ $program->isFree() ? 'Gratis' : 'Rp ' . number_format($program->price, 0, ',', '.') }}
                                    </strong>
                                </div>
                                <a href="{{ url('/programs/' . $program->slug) }}"
                                   class="rl27-btn rl27-btn-primary shrink-0"
                                   style="min-height: 40px; padding: 0 16px; font-size: 12.5px;">
                                    Pilih Program
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Progressive Reveal Button ("Lihat Program Lainnya") --}}
                @if($programs->count() > 6)
                    <div id="reveal-more-programs-wrap" class="mt-10 text-center">
                        <button type="button"
                                id="btn-show-more-programs"
                                data-total-page="{{ $programs->count() }}"
                                class="rl27-btn rl27-btn-outline cursor-pointer">
                            Lihat Program Lainnya (+{{ $programs->count() - 6 }} Program)
                        </button>
                    </div>
                @endif

                @if($programs->hasPages())
                    <div id="programs-pagination-wrap" class="mt-10 flex justify-center {{ $programs->count() > 6 ? 'hidden' : '' }}">
                        {{ $programs->appends(request()->query())->fragment('katalog-program-coach')->links() }}
                    </div>
                @endif
            @else
                <div class="rl27-surface-card text-center py-14 px-6 max-w-lg mx-auto space-y-4">
                    <h3 class="text-xl font-editorial-heading" style="color: var(--rl27-text);">
                        Belum Ada Program pada Filter Ini
                    </h3>
                    <p class="text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        Tidak ditemukan program yang sesuai dengan filter atau kata kunci pencarian saat ini. Silakan coba kategori lain atau reset filter.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('programs.index') }}#katalog-program-coach" class="rl27-btn rl27-btn-primary">
                            Reset Semua Filter
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- ====================================================================
         6. BENEFIT SECTION (ASYMMETRIC 2+3 SAAS COACHING FEATURE GRID)
         ==================================================================== --}}
    <section id="platform-benefits" class="rl27-band-alt py-16 sm:py-20 scroll-mt-20">
        <div class="rl27-container">
            <div class="max-w-2xl mb-10 sm:mb-12">
                <span class="rl27-kicker mb-2">Keunggulan Platform Coaching</span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-editorial-heading leading-tight" style="color: var(--rl27-text);">
                    Lebih dari Sekadar Jadwal Lari PDF
                </h2>
                <p class="text-sm sm:text-base mt-2 leading-relaxed" style="color: var(--rl27-secondary);">
                    Ekosistem latihan Ruang Lari menggabungkan metodologi kepelatihan profesional dengan instrumen digital yang mudah diikuti setiap hari.
                </p>
            </div>

            {{-- Asymmetric 2 + 3 SaaS Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-6 gap-5">
                {{-- Feature 1: Dashboard Progress (3 cols) --}}
                <div class="md:col-span-3 rl27-surface-card p-6 sm:p-7 space-y-3">
                    <div class="w-10 h-10 rounded-md flex items-center justify-center border border-[var(--rl27-line-strong)]" style="background: var(--rl27-card-2); color: var(--rl27-accent-text);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm0 8a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zm10 0a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1v-6z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-editorial-heading" style="color: var(--rl27-text);">Dashboard Progress</h3>
                    <p class="text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        Lihat menu latihan harian, target jarak mingguan, dan persentase penyelesaian siklus program dalam satu kalender latihan yang rapi.
                    </p>
                </div>

                {{-- Feature 2: Program Berbasis Sains (3 cols) --}}
                <div class="md:col-span-3 rl27-surface-card p-6 sm:p-7 space-y-3">
                    <div class="w-10 h-10 rounded-md flex items-center justify-center border border-[var(--rl27-line-strong)]" style="background: var(--rl27-card-2); color: var(--rl27-accent-text);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-editorial-heading" style="color: var(--rl27-text);">Program Berbasis Sains</h3>
                    <p class="text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        Disusun memakai periodisasi Jack Daniels VDOT, distribusi 80% zona aerobik untuk efisiensi jantung, serta fase tapering menjelang hari lomba.
                    </p>
                </div>

                {{-- Feature 3: Dukungan Coach (2 cols) --}}
                <div class="md:col-span-2 rl27-surface-card p-6 space-y-3">
                    <div class="w-10 h-10 rounded-md flex items-center justify-center border border-[var(--rl27-line-strong)]" style="background: var(--rl27-card-2); color: var(--rl27-accent-text);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-editorial-heading" style="color: var(--rl27-text);">Dukungan Coach</h3>
                    <p class="text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        Kurikulum ditulis pelatih lari berpengalaman yang memahami iklim Indonesia, lengkap dengan panduan hidrasi dan manajemen beban.
                    </p>
                </div>

                {{-- Feature 4: Monitoring Progres (2 cols) --}}
                <div class="md:col-span-2 rl27-surface-card p-6 space-y-3">
                    <div class="w-10 h-10 rounded-md flex items-center justify-center border border-[var(--rl27-line-strong)]" style="background: var(--rl27-card-2); color: var(--rl27-accent-text);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13h4l3-7 4 14 3-7h4"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-editorial-heading" style="color: var(--rl27-text);">Monitoring Progres</h3>
                    <p class="text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        Ukur peningkatan kecepatan pada detak jantung stabil, konsistensi sesi mingguan, serta evaluasi split kilometer secara objektif.
                    </p>
                </div>

                {{-- Feature 5: Mobile Friendly (2 cols) --}}
                <div class="md:col-span-2 rl27-surface-card p-6 space-y-3">
                    <div class="w-10 h-10 rounded-md flex items-center justify-center border border-[var(--rl27-line-strong)]" style="background: var(--rl27-card-2); color: var(--rl27-accent-text);">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-editorial-heading" style="color: var(--rl27-text);">Mobile Friendly</h3>
                    <p class="text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        Cek instruksi latihan langsung dari layar smartphone sesaat sebelum pemanasan pagi tanpa perlu repot membuka file spreadsheet.
                    </p>
                </div>
            </div>

            {{-- Compact Collapsible Level Comparison Guide (Preserves #running-levels & setRunningLevel without bloating page) --}}
            <details id="running-levels" class="mt-6 rl27-surface-card p-5 sm:p-6 scroll-mt-20">
                <summary class="flex flex-wrap items-center justify-between gap-3 cursor-pointer list-none select-none">
                    <div>
                        <span class="text-sm font-bold block" style="color: var(--rl27-text);">
                            Lihat Contoh Jadwal Mingguan per Level (Starter 5K, Builder 10K, Challenger 21K)
                        </span>
                        <span class="text-xs block mt-0.5" style="color: var(--rl27-muted);">
                            Klik untuk melihat ilustrasi distribusi sesi mingguan pada masing-masing tahapan.
                        </span>
                    </div>
                    <span class="text-xs font-semibold underline" style="color: var(--rl27-accent-text);">Buka Panduan Level</span>
                </summary>

                <div class="mt-6 pt-5 border-t border-[var(--rl27-line)] space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <button type="button" onclick="setRunningLevel('starter')" id="level-btn-starter" class="journey-step-btn is-active p-4 text-left cursor-pointer">
                            <div class="flex items-center justify-between font-numeric text-xs mb-1">
                                <span style="color: var(--rl27-muted);">Tahap 01</span>
                                <span class="level-tag rl27-tag-status rl27-tag-status--accent">5K</span>
                            </div>
                            <strong class="block text-base font-editorial-heading" style="color: var(--rl27-text);">Starter Foundation</strong>
                            <span class="text-xs" style="color: var(--rl27-secondary);">3x / minggu • Fokus konsistensi</span>
                        </button>
                        <button type="button" onclick="setRunningLevel('builder')" id="level-btn-builder" class="journey-step-btn p-4 text-left cursor-pointer">
                            <div class="flex items-center justify-between font-numeric text-xs mb-1">
                                <span style="color: var(--rl27-muted);">Tahap 02</span>
                                <span class="level-tag rl27-tag-status">10K</span>
                            </div>
                            <strong class="block text-base font-editorial-heading" style="color: var(--rl27-text);">Builder Performance</strong>
                            <span class="text-xs" style="color: var(--rl27-secondary);">4x / minggu • Ambang laktat &amp; tempo</span>
                        </button>
                        <button type="button" onclick="setRunningLevel('challenger')" id="level-btn-challenger" class="journey-step-btn p-4 text-left cursor-pointer">
                            <div class="flex items-center justify-between font-numeric text-xs mb-1">
                                <span style="color: var(--rl27-muted);">Tahap 03</span>
                                <span class="level-tag rl27-tag-status">21.1K</span>
                            </div>
                            <strong class="block text-base font-editorial-heading" style="color: var(--rl27-text);">Challenger Half Marathon</strong>
                            <span class="text-xs" style="color: var(--rl27-secondary);">4-5x / minggu • Daya tahan lomba</span>
                        </button>
                    </div>

                    <div id="level-pane-starter" class="level-detail-pane grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-numeric">
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Selasa</span><strong style="color: var(--rl27-text);">25m Run-Walk Interval</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Kamis</span><strong style="color: var(--rl27-text);">20m Easy Aerobic Run</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Sabtu</span><strong style="color: var(--rl27-text);">Core &amp; Mobility Drills</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Minggu</span><strong style="color: var(--rl27-text);">3.5 KM Continuous Run</strong></div>
                    </div>
                    <div id="level-pane-builder" class="level-detail-pane hidden grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-numeric">
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Selasa</span><strong style="color: var(--rl27-text);">5 KM Easy Recovery</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Kamis</span><strong style="color: var(--rl27-text);">6x400m Track Intervals</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Jumat</span><strong style="color: var(--rl27-text);">4 KM Threshold Tempo</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Minggu</span><strong style="color: var(--rl27-text);">8-10 KM Aerobic Long Run</strong></div>
                    </div>
                    <div id="level-pane-challenger" class="level-detail-pane hidden grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs font-numeric">
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Selasa</span><strong style="color: var(--rl27-text);">7 KM Easy Aerobic</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Rabu</span><strong style="color: var(--rl27-text);">5x1000m Threshold</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Jumat</span><strong style="color: var(--rl27-text);">6 KM Progressive Pace</strong></div>
                        <div class="p-3 rounded rl27-surface-sub"><span class="block" style="color: var(--rl27-muted);">Minggu</span><strong style="color: var(--rl27-text);">14-16 KM Long Run</strong></div>
                    </div>
                </div>
            </details>
        </div>
    </section>

    {{-- ====================================================================
         7. SAAS DASHBOARD SHOWCASE (75-80% CONTAINER WIDTH + CALLOUTS)
         ==================================================================== --}}
    <section id="dashboard-showcase" class="rl27-band-base py-16 sm:py-24 scroll-mt-20">
        <div class="rl27-container">
            <div class="text-center max-w-2xl mx-auto mb-10 sm:mb-12">
                <span class="rl27-kicker justify-center mb-2">Training Dashboard Preview</span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-editorial-heading leading-tight" style="color: var(--rl27-text);">
                    Kendalikan Seluruh Sesi Latihan dalam Satu Dashboard
                </h2>
                <p class="text-sm sm:text-base mt-2 leading-relaxed" style="color: var(--rl27-secondary);">
                    Tampilan dashboard peserta dirancang bersih layaknya aplikasi olahraga modern agar Anda fokus menjalankan porsi latihan harian tanpa kebingungan.
                </p>
            </div>

            {{-- 80% Container Width SaaS Showcase Stage --}}
            <div class="rl27-saas-stage">
                <div class="rl27-saas-window rl-keep-dark">
                    {{-- SaaS Window Top Chrome --}}
                    <div class="px-5 sm:px-6 py-3.5 bg-slate-950 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3 font-numeric">
                            <div class="flex items-center gap-1.5" aria-hidden="true">
                                <span class="w-2.5 h-2.5 rounded-sm bg-slate-700 inline-block"></span>
                                <span class="w-2.5 h-2.5 rounded-sm bg-slate-700 inline-block"></span>
                                <span class="w-2.5 h-2.5 rounded-sm bg-lime-400 inline-block"></span>
                            </div>
                            <span class="font-bold text-white">Ruang Lari Athlete Lab</span>
                            <span class="text-slate-400 hidden sm:inline">• Siklus Minggu 6 dari 12</span>
                        </div>
                        <div class="flex items-center gap-2 font-numeric">
                            <span class="px-2.5 py-1 rounded bg-slate-900 border border-slate-800 text-slate-200 text-[11px]">
                                Target: Half Marathon 21.1K
                            </span>
                            <span class="px-2.5 py-1 rounded bg-lime-400 text-slate-950 font-bold text-[11px]">
                                Kepatuhan 94%
                            </span>
                        </div>
                    </div>

                    {{-- Main Dashboard Workspace --}}
                    <div class="p-5 sm:p-8 bg-slate-950 space-y-6">
                        {{-- Top 4 KPI Metrics (Callout 02 Target) --}}
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 font-numeric">
                            <div class="p-4 rounded-md bg-slate-900 border border-slate-800">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs text-slate-400">Volume Mingguan</span>
                                    <span class="px-1.5 py-0.5 rounded bg-lime-400 text-slate-950 text-[10px] font-bold">02</span>
                                </div>
                                <div class="text-2xl sm:text-3xl font-bold text-white mt-1.5">32.5 <span class="text-xs font-normal text-slate-400">KM</span></div>
                                <div class="text-[11px] text-lime-300 mt-1">+2.8 KM progres aman</div>
                            </div>

                            <div class="p-4 rounded-md bg-slate-900 border border-slate-800">
                                <span class="text-xs text-slate-400 block">Rata-Rata Pace Easy</span>
                                <div class="text-2xl sm:text-3xl font-bold text-white mt-1.5">6:05 <span class="text-xs font-normal text-slate-400">/km</span></div>
                                <div class="text-[11px] text-slate-300 mt-1">Sesuai target VDOT 42.5</div>
                            </div>

                            <div class="p-4 rounded-md bg-slate-900 border border-slate-800">
                                <span class="text-xs text-slate-400 block">Fase Latihan</span>
                                <div class="text-base sm:text-lg font-bold text-white font-editorial-heading mt-2">Build Endurance</div>
                                <div class="text-[11px] text-slate-300 mt-1">Adaptasi ambang aerobik</div>
                            </div>

                            <div class="p-4 rounded-md bg-slate-900 border border-slate-800">
                                <span class="text-xs text-slate-400 block">Sesi Berikutnya</span>
                                <div class="text-base sm:text-lg font-bold text-white font-editorial-heading mt-2">Long Run 12 KM</div>
                                <div class="text-[11px] text-lime-300 mt-1">Minggu • Target 6:25/km</div>
                            </div>
                        </div>

                        {{-- Lower Dashboard Split: Weekly Schedule + Split Telemetry + HR Zones --}}
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                            {{-- Left 7 Cols: Weekly Calendar & Split Analysis --}}
                            <div class="lg:col-span-7 p-5 rounded-md bg-slate-900 border border-slate-800 space-y-4">
                                <div class="flex items-center justify-between pb-3 border-b border-slate-800 text-xs font-numeric">
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded bg-lime-400 text-slate-950 text-[10px] font-bold">01</span>
                                        <span class="font-bold text-white">Jadwal Latihan Minggu Ini</span>
                                    </div>
                                    <span class="text-slate-300">3 dari 4 Sesi Selesai</span>
                                </div>

                                <div class="space-y-2.5 text-xs font-numeric">
                                    <div class="p-3 rounded bg-slate-950 border border-slate-800 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-white">Selasa • Easy Base Run 6.0 KM</div>
                                            <div class="text-slate-300 text-[11px] mt-0.5"> Terealisasi 6:18/km • Avg HR 138 bpm</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-lime-300 text-[10px] font-bold shrink-0">Selesai</span>
                                    </div>
                                    <div class="p-3 rounded bg-slate-950 border border-slate-800 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-white">Kamis • Interval VO2max 5x800m</div>
                                            <div class="text-slate-300 text-[11px] mt-0.5">Pace 5:10/km • Jog Recovery 200m</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-lime-300 text-[10px] font-bold shrink-0">Selesai</span>
                                    </div>
                                    <div class="p-3 rounded bg-slate-950 border border-slate-800 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-white">Jumat • Tempo Threshold 6.0 KM</div>
                                            <div class="text-slate-300 text-[11px] mt-0.5">Pace Konstan 5:40/km • RPE 7/10</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-lime-300 text-[10px] font-bold shrink-0">Selesai</span>
                                    </div>
                                    <div class="p-3 rounded bg-slate-800 border border-slate-700 flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-white">Minggu • Aerobic Long Run 12.0 KM</div>
                                            <div class="text-slate-200 text-[11px] mt-0.5">Target Pace 6:25/km • Hidrasi tiap 25 menit</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded bg-lime-400 text-slate-950 text-[10px] font-bold shrink-0">Besok</span>
                                    </div>
                                </div>

                                {{-- Split Analysis (Callout 03) --}}
                                <div class="pt-3 border-t border-slate-800">
                                    <div class="flex items-center justify-between text-xs font-numeric mb-2.5">
                                        <div class="flex items-center gap-2">
                                            <span class="px-1.5 py-0.5 rounded bg-lime-400 text-slate-950 text-[10px] font-bold">03</span>
                                            <span class="text-white font-semibold">Evaluasi Pace per Kilometer (6 KM)</span>
                                        </div>
                                        <span class="text-lime-300 font-bold">Negative Split (-28 dtk)</span>
                                    </div>
                                    <div class="grid grid-cols-6 gap-1.5 font-numeric text-center">
                                        @foreach([['KM 1','6:18',56,false],['KM 2','6:12',64,false],['KM 3','6:05',72,false],['KM 4','6:02',78,false],['KM 5','5:58',86,true],['KM 6','5:50',95,true]] as $sp)
                                            <div class="p-2 rounded bg-slate-950 border border-slate-800">
                                                <span class="text-[10px] text-slate-400 block">{{ $sp[0] }}</span>
                                                <span class="text-xs font-bold {{ $sp[3] ? 'text-lime-300' : 'text-white' }}">{{ $sp[1] }}</span>
                                                <div class="w-full bg-slate-800 h-1 rounded-sm mt-1.5 overflow-hidden">
                                                    <div class="{{ $sp[3] ? 'bg-lime-400' : 'bg-slate-400' }} h-full" style="width: {{ $sp[2] }}%"></div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Right 5 Cols: HR Zone Balance & Coach Note (Callout 04) --}}
                            <div class="lg:col-span-5 p-5 rounded-md bg-slate-900 border border-slate-800 flex flex-col justify-between space-y-5">
                                <div class="space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-800 text-xs font-numeric">
                                        <div class="flex items-center gap-2">
                                            <span class="px-1.5 py-0.5 rounded bg-lime-400 text-slate-950 text-[10px] font-bold">04</span>
                                            <span class="font-bold text-white">Distribusi Intensitas (HR Zone)</span>
                                        </div>
                                        <span class="text-slate-300">Rasio 80/20</span>
                                    </div>

                                    <div class="space-y-3.5 text-xs font-numeric">
                                        <div>
                                            <div class="flex justify-between text-slate-200 mb-1.5">
                                                <span>Zone 2 • Aerobic Base</span>
                                                <strong class="text-white">74%</strong>
                                            </div>
                                            <div class="w-full bg-slate-950 h-2 rounded-sm overflow-hidden">
                                                <div class="bg-lime-400 h-full" style="width: 74%"></div>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="flex justify-between text-slate-200 mb-1.5">
                                                <span>Zone 3 • Threshold Tempo</span>
                                                <strong class="text-white">17%</strong>
                                            </div>
                                            <div class="w-full bg-slate-950 h-2 rounded-sm overflow-hidden">
                                                <div class="bg-amber-400 h-full" style="width: 17%"></div>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="flex justify-between text-slate-200 mb-1.5">
                                                <span>Zone 4-5 • VO2max Speed</span>
                                                <strong class="text-white">9%</strong>
                                            </div>
                                            <div class="w-full bg-slate-950 h-2 rounded-sm overflow-hidden">
                                                <div class="bg-slate-200 h-full" style="width: 9%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-4 rounded bg-slate-950 border border-slate-800 space-y-1.5">
                                    <span class="text-[11px] font-numeric font-bold uppercase text-lime-300 block">
                                        Catatan Evaluasi Mingguan
                                    </span>
                                    <p class="text-xs text-slate-200 leading-relaxed">
                                        Detak jantung pada pace 6:05/km turun 4 bpm dibanding minggu ke-3. Pertahankan pace awal yang tenang saat Long Run 12 KM hari Minggu.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4 Numbered SaaS Feature Callouts Linked to the Window --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-6">
                    <div class="rl27-saas-callout space-y-2">
                        <div class="flex items-center gap-2.5">
                            <span class="rl27-saas-num">01</span>
                            <h3 class="text-sm font-bold" style="color: var(--rl27-text);">Kalender Sesi Jelas</h3>
                        </div>
                        <p class="text-xs leading-relaxed" style="color: var(--rl27-secondary);">
                            Instruksi jarak, tipe lari, dan pace harian sudah tersusun jelas tanpa perlu menebak latihan besok.
                        </p>
                    </div>
                    <div class="rl27-saas-callout space-y-2">
                        <div class="flex items-center gap-2.5">
                            <span class="rl27-saas-num">02</span>
                            <h3 class="text-sm font-bold" style="color: var(--rl27-text);">Kontrol Volume Aman</h3>
                        </div>
                        <p class="text-xs leading-relaxed" style="color: var(--rl27-secondary);">
                            Pantau akumulasi kilometer mingguan agar progres naik terukur tanpa memicu overtraining.
                        </p>
                    </div>
                    <div class="rl27-saas-callout space-y-2">
                        <div class="flex items-center gap-2.5">
                            <span class="rl27-saas-num">03</span>
                            <h3 class="text-sm font-bold" style="color: var(--rl27-text);">Analisis Disiplin Pace</h3>
                        </div>
                        <p class="text-xs leading-relaxed" style="color: var(--rl27-secondary);">
                            Evaluasi split tiap kilometer untuk melatih kebiasaan negative split dan mencegah habis tenaga di awal lomba.
                        </p>
                    </div>
                    <div class="rl27-saas-callout space-y-2">
                        <div class="flex items-center gap-2.5">
                            <span class="rl27-saas-num">04</span>
                            <h3 class="text-sm font-bold" style="color: var(--rl27-text);">Keseimbangan Zona HR</h3>
                        </div>
                        <p class="text-xs leading-relaxed" style="color: var(--rl27-secondary);">
                            Jaga porsi latihan aerobik Zone 2 tetap dominan agar daya tahan kardiovaskular tumbuh optimal.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         8. TESTIMONIAL SECTION (MOVED HIGHER UP, LARGER CARDS, COMPLETE DATA)
         ==================================================================== --}}
    <section id="testimonials" class="rl27-band-alt py-16 sm:py-20 scroll-mt-20">
        <div class="rl27-container">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10 sm:mb-12">
                <div class="max-w-2xl">
                    <span class="rl27-kicker mb-2">Hasil Nyata Peserta</span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-editorial-heading leading-tight" style="color: var(--rl27-text);">
                        Transformasi Pelari Setelah Mengikuti Program Terstruktur
                    </h2>
                    <p class="text-sm sm:text-base mt-2 leading-relaxed" style="color: var(--rl27-secondary);">
                        Dari pelari pemula yang ingin menaklukkan 5K pertama hingga pekerja kantoran yang berhasil menembus garis finish Half Marathon tanpa cedera.
                    </p>
                </div>
                <div class="rl27-surface-card px-4 py-2.5 text-xs font-numeric shrink-0 flex items-center gap-2">
                    <span class="font-bold text-sm" style="color: var(--rl27-text);">{{ number_format($averageRating ?? 4.9, 1) }} / 5.0</span>
                    <span style="color: var(--rl27-muted);">Rata-rata kepuasan peserta</span>
                </div>
            </div>

            {{-- Flagship Wide Testimonial Card --}}
            <article class="rl27-surface-card overflow-hidden mb-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 items-stretch">
                    <div class="lg:col-span-5 relative min-h-[280px] sm:min-h-[340px]" style="background: var(--rl27-card-2);">
                        <img src="{{ asset('/storage/blog/media/e6aa9263-4a51-43e7-a42e-bb1c4d31d42c.webp') }}"
                             alt="Aditya Pratama usai menyelesaikan Half Marathon"
                             width="640"
                             height="480"
                             class="w-full h-full object-cover"
                             loading="lazy"
                             onerror="this.onerror=null; this.src='{{ asset('images/hero/marathon-hero-cinematic.jpg') }}';">
                    </div>

                    <div class="lg:col-span-7 p-6 sm:p-10 flex flex-col justify-between gap-6">
                        <div class="space-y-4">
                            {{-- Rating + Program Followed --}}
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <span class="rl27-tag-status rl27-tag-status--accent">Program: Half Marathon Prep (12 Minggu)</span>
                                <div class="flex items-center gap-1 font-numeric text-xs font-bold" style="color: var(--rl27-text);" aria-label="Rating 5 dari 5 bintang">
                                    @for($i = 0; $i < 5; $i++)
                                        <svg class="w-4 h-4 text-amber-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    @endfor
                                    <span class="ml-1">5.0</span>
                                </div>
                            </div>

                            <blockquote class="text-xl sm:text-2xl font-editorial-heading leading-snug" style="color: var(--rl27-text);">
                                “Dulu napas selalu habis di kilometer ke-3 dan betis sering nyeri. Setelah disiplin 12 minggu di zona aerobik, saya berhasil finish Half Marathon pertama tanpa kram.”
                            </blockquote>

                            <p class="text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                                Mengikuti porsi 80% lari ringan Zone 2, latihan penguatan kaki, serta simulasi hidrasi saat long run 16 KM membuat hari perlombaan terasa jauh lebih terkendali dari awal hingga garis finish.
                            </p>
                        </div>

                        {{-- Runner Identity + Concrete Result Achieved --}}
                        <div class="pt-5 border-t border-[var(--rl27-line)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <img src="{{ asset('images/profile/17.jpg') }}"
                                     alt="Aditya Pratama"
                                     width="44"
                                     height="44"
                                     class="w-11 h-11 rounded-full object-cover border border-[var(--rl27-line-strong)] shrink-0"
                                     loading="lazy">
                                <div>
                                    <strong class="text-sm font-bold block" style="color: var(--rl27-text);">Aditya Pratama</strong>
                                    <span class="text-xs block" style="color: var(--rl27-muted);">Karyawan Swasta • Jakarta Selatan</span>
                                </div>
                            </div>
                            <div class="rl27-surface-sub px-4 py-2.5 font-numeric text-xs">
                                <span class="block text-[10px] uppercase" style="color: var(--rl27-muted);">Hasil yang Dicapai</span>
                                <strong class="text-sm font-bold" style="color: var(--rl27-accent-text);">Finisher 21.1K • Waktu Resmi 2:08:45</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </article>

            {{-- 2 Large Editorial Testimonial Cards --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Card 1 --}}
                <article class="rl27-surface-card p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rl27-tag-status">Program: Program Lari 5K untuk Pemula</span>
                            <div class="flex items-center gap-1 font-numeric text-xs font-bold" style="color: var(--rl27-text);" aria-label="Rating 5 dari 5 bintang">
                                @for($i = 0; $i < 5; $i++)
                                    <svg class="w-4 h-4 text-amber-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @endfor
                                <span class="ml-1">5.0</span>
                            </div>
                        </div>

                        <blockquote class="text-base sm:text-lg font-semibold leading-relaxed" style="color: var(--rl27-text);">
                            “Awalnya tidak yakin bisa berlari 5K tanpa berhenti jalan kaki. Metode kombinasi run-walk bertahap selama 8 minggu melatih paru-paru dan kaki saya tanpa rasa sakit.”
                        </blockquote>
                    </div>

                    <div class="pt-4 border-t border-[var(--rl27-line)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <img src="https://ui-avatars.com/api/?name=Riana+Kusuma&background=101713&color=d5ff58&bold=true&size=128"
                                 alt="Riana Kusuma"
                                 width="44"
                                 height="44"
                                 class="w-11 h-11 rounded-full object-cover border border-[var(--rl27-line-strong)] shrink-0"
                                 loading="lazy">
                            <div>
                                <strong class="text-sm font-bold block" style="color: var(--rl27-text);">Riana Kusuma</strong>
                                <span class="text-xs block" style="color: var(--rl27-muted);">Ibu Rumah Tangga • Surabaya</span>
                            </div>
                        </div>
                        <div class="rl27-surface-sub px-3.5 py-2 font-numeric text-xs">
                            <span class="block text-[10px] uppercase" style="color: var(--rl27-muted);">Hasil yang Dicapai</span>
                            <strong class="font-bold" style="color: var(--rl27-accent-text);">5K Non-Stop Pertama • 31:20</strong>
                        </div>
                    </div>
                </article>

                {{-- Card 2 --}}
                <article class="rl27-surface-card p-6 sm:p-8 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rl27-tag-status">Program: Program Lari 10K Tingkat Menengah</span>
                            <div class="flex items-center gap-1 font-numeric text-xs font-bold" style="color: var(--rl27-text);" aria-label="Rating 5 dari 5 bintang">
                                @for($i = 0; $i < 5; $i++)
                                    <svg class="w-4 h-4 text-amber-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @endfor
                                <span class="ml-1">5.0</span>
                            </div>
                        </div>

                        <blockquote class="text-base sm:text-lg font-semibold leading-relaxed" style="color: var(--rl27-text);">
                            “Pace 10K saya stagnan di 6:40/km selama satu tahun. Struktur sesi interval dan tempo threshold dari coach membawa saya pecah PB 53 menit di Bandung.”
                        </blockquote>
                    </div>

                    <div class="pt-4 border-t border-[var(--rl27-line)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <img src="https://ui-avatars.com/api/?name=Dimas+Satrio&background=294d3b&color=fbfcf7&bold=true&size=128"
                                 alt="Dimas Satrio"
                                 width="44"
                                 height="44"
                                 class="w-11 h-11 rounded-full object-cover border border-[var(--rl27-line-strong)] shrink-0"
                                 loading="lazy">
                            <div>
                                <strong class="text-sm font-bold block" style="color: var(--rl27-text);">Dimas Satrio</strong>
                                <span class="text-xs block" style="color: var(--rl27-muted);">Software Engineer • Bandung</span>
                            </div>
                        </div>
                        <div class="rl27-surface-sub px-3.5 py-2 font-numeric text-xs">
                            <span class="block text-[10px] uppercase" style="color: var(--rl27-muted);">Hasil yang Dicapai</span>
                            <strong class="font-bold" style="color: var(--rl27-accent-text);">PB 10K 53:10 • Pace 5:18/km</strong>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         9. COACH SECTION (PLACED BEFORE FAQ, PERSONAL CREDENTIALS & CTA KONSULTASI)
         ==================================================================== --}}
    @if(isset($coaches) && $coaches->count() > 0)
    <section id="meet-the-coach" class="rl27-band-base py-16 sm:py-20 scroll-mt-20">
        <div class="rl27-container">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10 sm:mb-12">
                <div class="max-w-2xl">
                    <span class="rl27-kicker mb-2">Tim Pelatih Ruang Lari</span>
                    <h2 class="text-2xl sm:text-3xl lg:text-4xl font-editorial-heading leading-tight" style="color: var(--rl27-text);">
                        Berlatih Langsung dari Coach yang Mengerti Proses Anda
                    </h2>
                    <p class="text-sm sm:text-base mt-2 leading-relaxed" style="color: var(--rl27-secondary);">
                        Kenali pelatih di balik setiap kurikulum Ruang Lari. Anda dapat melihat spesialisasi, pengalaman melatih, serta berkonsultasi langsung sebelum memilih program.
                    </p>
                </div>
                <a href="{{ route('coaches.index') }}" class="rl27-btn rl27-btn-outline shrink-0">
                    Lihat Semua Coach
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($coaches as $coach)
                    @php
                        $coachAvatar = $coach->avatar_url ?? asset('images/profile/17.jpg');
                        $coachCity = $coach->city?->name ?? 'Indonesia';
                        $programCount = $coach->published_programs_count ?? $coach->programs->count();

                        $yearsExp = max(3, (int) now()->diffInYears($coach->created_at ?? now()->subYears(3)) + 2);
                        $rawExp = is_string($coach->coaching_experience ?? null) ? trim($coach->coaching_experience) : '';
                        $expDisplay = $rawExp !== '' ? \Illuminate\Support\Str::limit($rawExp, 42) : ($yearsExp . '+ Tahun Melatih Pelari');

                        $rawCert = $coach->certifications ?? null;
                        if (is_array($rawCert) && count($rawCert) > 0) {
                            $certDisplay = implode(' • ', array_slice(array_filter($rawCert), 0, 2));
                        } elseif (is_string($rawCert) && trim($rawCert) !== '') {
                            $certDisplay = \Illuminate\Support\Str::limit(trim($rawCert), 55);
                        } else {
                            $certDisplay = 'Verified Running Coach • Metodologi Periodisasi VDOT';
                        }

                        $specialties = $coach->programs
                            ->pluck('distance_target')
                            ->filter()
                            ->unique()
                            ->map(fn ($d) => match (strtolower((string) $d)) {
                                '5k' => '5K Foundation & Speed',
                                '10k' => '10K Threshold',
                                '21k', 'hm' => 'Half Marathon Prep',
                                '42k', 'fm' => 'Full Marathon',
                                default => strtoupper((string) $d),
                            })
                            ->values();

                        if ($specialties->isEmpty()) {
                            $specialties = collect(['Endurance Running', 'Pencegahan Cedera']);
                        }

                        $bioText = !empty($coach->bio)
                            ? \Illuminate\Support\Str::limit(strip_tags($coach->bio), 120)
                            : 'Fokus membimbing pelari membangun efisiensi teknik lari, ketahanan aerobik bertahap, dan kesiapan mental menuju lomba.';

                        $coachProfileUrl = route('runner.profile.show', $coach->username ?: $coach->id);
                    @endphp

                    <article class="rl27-surface-card p-6 flex flex-col justify-between gap-5">
                        <div class="space-y-4">
                            {{-- Personal Header: Portrait Photo, Name, Location --}}
                            <div class="flex items-center gap-4">
                                <div class="relative shrink-0">
                                    <img src="{{ $coachAvatar }}"
                                         alt="Coach {{ $coach->name }}"
                                         width="68"
                                         height="68"
                                         class="w-16 h-16 rounded-full object-cover border border-[var(--rl27-line-strong)]"
                                         loading="lazy"
                                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name={{ urlencode($coach->name) }}&background=101713&color=d5ff58&bold=true&size=160';">
                                    <span class="rl27-badge-verified absolute -bottom-0.5 -right-0.5 w-5 h-5 rounded-full flex items-center justify-center" title="Coach Terverifikasi">
                                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                        </svg>
                                    </span>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-lg font-editorial-heading truncate" style="color: var(--rl27-text);">
                                        <a href="{{ $coachProfileUrl }}" class="hover:underline">{{ $coach->name }}</a>
                                    </h3>
                                    <span class="block text-xs font-semibold mt-0.5" style="color: var(--rl27-accent-text);">
                                        {{ $expDisplay }}
                                    </span>
                                    <span class="block text-xs mt-0.5 truncate" style="color: var(--rl27-muted);">
                                        {{ $coachCity }} • {{ $programCount }} Program Aktif
                                    </span>
                                </div>
                            </div>

                            <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                                {{ $bioText }}
                            </p>

                            {{-- Credential Box: Sertifikasi & Spesialisasi --}}
                            <div class="p-3.5 rounded-md rl27-surface-sub space-y-2.5 text-xs">
                                <div>
                                    <span class="font-numeric text-[10px] uppercase block" style="color: var(--rl27-muted);">Sertifikasi &amp; Lisensi</span>
                                    <strong class="font-semibold block mt-0.5" style="color: var(--rl27-text);">{{ $certDisplay }}</strong>
                                </div>
                                <div class="pt-2 border-t border-[var(--rl27-line)]">
                                    <span class="font-numeric text-[10px] uppercase block mb-1.5" style="color: var(--rl27-muted);">Spesialisasi Latihan</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($specialties->take(3) as $spec)
                                            <span class="rl27-tool-row-tag">{{ $spec }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Personal Consultation CTA + Filter Coach Programs --}}
                        <div class="pt-4 border-t border-[var(--rl27-line)] grid grid-cols-2 gap-2.5">
                            <a href="{{ $coachProfileUrl }}"
                               class="rl27-btn rl27-btn-primary text-center"
                               style="min-height: 40px; padding: 0 12px; font-size: 12px;">
                                Konsultasi Coach
                            </a>
                            <a href="{{ route('programs.index', ['search' => $coach->name]) }}#katalog-program-coach"
                               class="rl27-btn rl27-btn-outline text-center"
                               style="min-height: 40px; padding: 0 12px; font-size: 12px;">
                                Lihat Program
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ====================================================================
         10. CONCISE FAQ SECTION (6 KEY HIGH-CONVERTING QUESTIONS)
         ==================================================================== --}}
    <section id="faq-program-lari" class="rl27-band-alt py-16 sm:py-20 scroll-mt-20">
        <div class="rl27-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <div class="lg:col-span-4 space-y-3">
                    <span class="rl27-kicker">Pertanyaan Umum</span>
                    <h2 class="text-2xl sm:text-3xl font-editorial-heading leading-tight" style="color: var(--rl27-text);">
                        Tanya Jawab Sebelum Memulai Program
                    </h2>
                    <p class="text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        Jawaban ringkas atas pertanyaan yang paling sering diajukan pelari sebelum mendaftar program latihan.
                    </p>
                    <div class="pt-2">
                        <a href="#quick-assessment" class="text-xs font-bold hover:underline" style="color: var(--rl27-accent-text);">
                            Masih ragu memilih? Gunakan Quick Assessment
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-8 space-y-3">
                    @php
                        $faqs = [
                            [
                                'q' => 'Bagaimana cara mengetahui program lari mana yang paling cocok untuk level saya?',
                                'a' => 'Gunakan fitur Quick Assessment di bagian atas halaman ini dengan memilih pengalaman lari, tujuan utama, dan target jarak Anda. Sistem akan langsung merekomendasikan program yang beban mingguan dan durasinya sesuai dengan kebugaran Anda saat ini.',
                            ],
                            [
                                'q' => 'Berapa kali latihan dalam seminggu dan apakah jadwalnya fleksibel untuk pekerja?',
                                'a' => 'Rata-rata program membutuhkan 3 hingga 4 sesi lari aktif per minggu dengan minimal 2 hari istirahat penuh. Sesi harian berdurasi efisien (30-50 menit pada hari kerja) dan long run ditempatkan di akhir pekan sehingga ramah untuk jadwal kerja.',
                            ],
                            [
                                'q' => 'Apakah program ini aman untuk pemula dari nol atau pelari yang pernah cedera ringan?',
                                'a' => 'Sangat aman. Kurikulum pemula memakai metode kombinasi lari-jalan (run-walk) bertahap dan seluruh program menerapkan batas kenaikan jarak maksimal 10% per minggu serta porsi dominan di zona aerobik ringan (Zone 2).',
                            ],
                            [
                                'q' => 'Apa bedanya mengikuti program coach di Ruang Lari dibanding lari sendiri?',
                                'a' => 'Lari tanpa struktur sering membuat pelari terjebak di kecepatan yang sama atau mengalami cedera akibat latihan terlalu keras setiap hari. Program coach memberi struktur variasi Easy Run, Tempo, Interval, Long Run, dan Tapering yang terukur menuju target Anda.',
                            ],
                            [
                                'q' => 'Apakah saya wajib memiliki jam tangan GPS untuk mengikuti program?',
                                'a' => 'Tidak wajib. Anda sudah dapat menjalankan seluruh menu latihan hanya menggunakan smartphone dan aplikasi pencatat lari gratis seperti Strava. Jika memiliki smartwatch, pemantauan zona detak jantung dan pace akan semakin akurat.',
                            ],
                            [
                                'q' => 'Kapan akses kalender latihan saya aktif setelah mendaftar program?',
                                'a' => 'Untuk program gratis, akses langsung aktif seketika setelah klik daftar. Untuk program berbayar, kalender latihan dan dashboard progres otomatis aktif begitu pembayaran terverifikasi oleh sistem.',
                            ],
                        ];
                    @endphp

                    @foreach($faqs as $idx => $faq)
                        <details class="group rl27-surface-card p-5 cursor-pointer" {{ $idx === 0 ? 'open' : '' }}>
                            <summary class="flex items-center justify-between gap-4 text-sm sm:text-base font-bold list-none select-none" style="color: var(--rl27-text);">
                                <span>{{ $faq['q'] }}</span>
                                <span class="w-7 h-7 rounded flex items-center justify-center border border-[var(--rl27-line)] group-open:rotate-180 transition-transform duration-150 shrink-0" style="background: var(--rl27-card-2); color: var(--rl27-secondary);">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </span>
                            </summary>
                            <p class="mt-3.5 pt-3.5 border-t border-[var(--rl27-line)] text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                                {{ $faq['a'] }}
                            </p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ====================================================================
         11. FINAL CTA SECTION (STRONG CLOSING CONVERSION BLOCK)
         ==================================================================== --}}
    <section class="pt-14 sm:pt-20">
        <div class="rl27-container">
            <div class="rl-keep-dark rounded-lg bg-slate-950 border border-slate-800 p-8 sm:p-12 lg:p-16 relative overflow-hidden">
                <div class="max-w-3xl space-y-5 relative z-10">
                    <span class="text-xs font-bold uppercase tracking-wider font-numeric text-lime-300 block">
                        Mulai Langkah Pertama Anda
                    </span>
                    <h2 class="text-3xl sm:text-4xl lg:text-5xl font-editorial-heading text-white leading-tight text-balance">
                        Siap Memulai Program Lari Pertamamu?
                    </h2>
                    <p class="text-slate-200 text-sm sm:text-base leading-relaxed max-w-2xl">
                        Berhenti menebak-nebak porsi latihan harian. Pilih program terstruktur yang sesuai level kebugaran Anda sekarang dan rasakan peningkatan napas, kecepatan, serta daya tahan sejak minggu pertama.
                    </p>
                    <div class="pt-2 flex flex-wrap items-center gap-3.5">
                        <a href="#quick-assessment" class="rl27-btn rl27-btn-hero">
                            Cek Rekomendasi Program Saya
                        </a>
                        <a href="#katalog-program-coach" class="rl27-btn rl27-btn-hero-outline">
                            Pilih Langsung dari Katalog
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection

@push('scripts')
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
          "name": "Program Lari",
          "item": "{{ route('programs.index') }}"
        }
      ]
    },
    {
      "@@type": "CollectionPage",
      "@@id": "{{ route('programs.index') }}#webpage",
      "url": "{{ route('programs.index') }}",
      "name": "Program Lari Terstruktur untuk 5K, 10K, dan Half Marathon",
      "description": "Program lari terstruktur bersama coach berlisensi Ruang Lari untuk 5K, 10K, dan Half Marathon dilengkapi Quick Assessment dan monitoring progres.",
      "inLanguage": "id-ID"
    },
    {
      "@@type": "FAQPage",
      "mainEntity": [
        {
          "@@type": "Question",
          "name": "Bagaimana cara mengetahui program lari mana yang paling cocok untuk level saya?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Gunakan fitur Quick Assessment di halaman Program Lari Ruang Lari dengan memilih pengalaman lari, tujuan utama, dan target jarak Anda untuk mendapatkan rekomendasi program yang sesuai."
          }
        },
        {
          "@@type": "Question",
          "name": "Berapa kali latihan dalam seminggu dan apakah jadwalnya fleksibel untuk pekerja?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Rata-rata program membutuhkan 3 hingga 4 sesi lari aktif per minggu dengan minimal 2 hari istirahat penuh serta durasi efisien yang ramah jadwal pekerja."
          }
        },
        {
          "@@type": "Question",
          "name": "Apakah program ini aman untuk pemula dari nol atau pelari yang pernah cedera ringan?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Sangat aman. Kurikulum pemula memakai metode kombinasi lari-jalan bertahap dengan batas kenaikan jarak maksimal 10% per minggu di zona aerobik ringan."
          }
        },
        {
          "@@type": "Question",
          "name": "Apa bedanya mengikuti program coach di Ruang Lari dibanding lari sendiri?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Program coach memberi struktur periodisasi Easy Run, Tempo, Interval, Long Run, dan Tapering yang terukur sehingga progres meningkat tanpa overtraining."
          }
        },
        {
          "@@type": "Question",
          "name": "Apakah saya wajib memiliki jam tangan GPS untuk mengikuti program?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Tidak wajib. Anda dapat menjalankan seluruh menu latihan hanya menggunakan smartphone dan aplikasi pencatat lari gratis seperti Strava."
          }
        },
        {
          "@@type": "Question",
          "name": "Kapan akses kalender latihan saya aktif setelah mendaftar program?",
          "acceptedAnswer": {
            "@@type": "Answer",
            "text": "Program gratis aktif seketika setelah klik daftar, sedangkan program berbayar otomatis aktif begitu pembayaran terverifikasi."
          }
        }
      ]
    }
  ]
}
</script>

<script>
    window.__RL_ASSESSMENT_PROGRAMS__ = @json($assessmentPrograms ?? []);

    var rlAssessmentState = {
        experience: 'pemula',
        goal: 'finish_first',
        distance: '5k',
        vdotScore: null,
        easyPace: null
    };

    function setCatalogCategory(cat) {
        var input = document.getElementById('catalog-category-input');
        if (input) input.value = cat;
        var form = document.getElementById('catalog-filter-form');
        if (form) form.submit();
    }

    function clearCatalogSearch() {
        var input = document.getElementById('catalog-search-input');
        if (input) input.value = '';
        var form = document.getElementById('catalog-filter-form');
        if (form) form.submit();
    }

    function setCatalogFilter(field, val) {
        var el = document.querySelector('#catalog-filter-form [name="' + field + '"]');
        if (el) el.value = val;
        var form = document.getElementById('catalog-filter-form');
        if (form) form.submit();
    }

    function setRunningLevel(level) {
        document.querySelectorAll('.journey-step-btn').forEach(function (btn) {
            btn.classList.remove('is-active');
            var tag = btn.querySelector('.level-tag');
            if (tag) tag.classList.remove('rl27-tag-status--accent');
        });
        document.querySelectorAll('.level-detail-pane').forEach(function (pane) {
            pane.classList.add('hidden');
        });

        var activeBtn = document.getElementById('level-btn-' + level);
        var activePane = document.getElementById('level-pane-' + level);
        if (activeBtn) {
            activeBtn.classList.add('is-active');
            var activeTag = activeBtn.querySelector('.level-tag');
            if (activeTag) activeTag.classList.add('rl27-tag-status--accent');
        }
        if (activePane) activePane.classList.remove('hidden');
    }

    function scoreProgramForState(prog, state) {
        var score = 0;
        var diffMap = { pemula: 'beginner', menengah: 'intermediate', lanjutan: 'advanced' };
        var wantedDiff = diffMap[state.experience] || 'beginner';

        if (prog.distance === state.distance) {
            score += 48;
        } else if (state.distance === '42k' && prog.distance === '21k') {
            score += 26;
        } else if (state.distance === '21k' && prog.distance === '10k') {
            score += 20;
        } else if (state.distance === '10k' && prog.distance === '5k') {
            score += 14;
        }

        if (prog.difficulty === wantedDiff) {
            score += 34;
        } else if (wantedDiff === 'intermediate' && prog.difficulty === 'beginner') {
            score += 14;
        } else if (wantedDiff === 'advanced' && prog.difficulty === 'intermediate') {
            score += 16;
        }

        var groups = Array.isArray(prog.groups) ? prog.groups : [];
        var titleLower = (prog.title || '').toLowerCase();

        if (state.goal === 'weight_loss') {
            if (groups.indexOf('weight_loss') !== -1) score += 26;
            if (prog.difficulty === 'beginner') score += 12;
        } else if (state.goal === 'race_prep') {
            if (groups.indexOf('race_prep') !== -1) score += 24;
            if (prog.duration_weeks >= 8) score += 8;
        } else if (state.goal === 'improve_pb') {
            if (titleLower.indexOf('sub') !== -1 || titleLower.indexOf('advance') !== -1 || titleLower.indexOf('threshold') !== -1) {
                score += 26;
            }
            if (prog.difficulty === 'advanced' || prog.difficulty === 'intermediate') score += 12;
        } else if (state.goal === 'finish_first') {
            if (groups.indexOf('pemula') !== -1) score += 24;
            if (prog.is_free) score += 6;
        }

        if (prog.is_featured) score += 8;
        score += Math.min(12, Math.floor((prog.enrolled_count || 0) / 3));
        return score;
    }

    function buildRecommendationReason(prog, state) {
        var expLabel = {
            pemula: 'pelari pemula',
            menengah: 'pelari tingkat menengah',
            lanjutan: 'pelari berpengalaman'
        }[state.experience] || 'pelari';

        var goalReason = {
            finish_first: 'membangun daya tahan napas dan kebiasaan lari konsisten hingga mampu finish non-stop tanpa risiko cedera',
            race_prep: 'mempersiapkan fisik secara bertahap lewat periodisasi mingguan dan fase tapering menuju hari perlombaan',
            improve_pb: 'meningkatkan ambang laktat (threshold) serta efisiensi VO2max untuk memangkas catatan waktu terbaik Anda',
            weight_loss: 'menjaga pembakaran kalori optimal di zona aerobik yang ramah persendian dan mudah dipertahankan secara rutin'
        }[state.goal] || 'mencapai target latihan secara terukur';

        var base = 'Direkomendasikan bagi ' + expLabel + ' dengan target ' + prog.distance_label + ' untuk ' + goalReason + '. ';
        base += 'Kurikulum berdurasi ' + prog.duration_weeks + ' minggu (' + prog.weekly_sessions + 'x latihan/minggu) bersama Coach ' + prog.coach_name + '.';

        if (state.vdotScore && state.easyPace) {
            base += ' Berdasarkan kalibrasi VDOT ' + state.vdotScore + ', jalankan porsi Easy Run program ini pada kisaran pace ' + state.easyPace + '.';
        }
        return base;
    }

    function updateAssessmentRecommendation() {
        var pool = window.__RL_ASSESSMENT_PROGRAMS__ || [];
        if (!pool.length) return;

        var best = pool[0];
        var bestScore = -1;
        pool.forEach(function (item) {
            var s = scoreProgramForState(item, rlAssessmentState);
            if (s > bestScore) {
                bestScore = s;
                best = item;
            }
        });

        var expText = { pemula: 'Pemula', menengah: 'Menengah', lanjutan: 'Lanjutan' }[rlAssessmentState.experience] || 'Pemula';
        var goalText = {
            finish_first: 'Finish Pertama',
            race_prep: 'Race Preparation',
            improve_pb: 'Perbaiki PB',
            weight_loss: 'Weight Loss & Bugar'
        }[rlAssessmentState.goal] || 'Target Lari';
        var distText = { '5k': '5K', '10k': '10K', '21k': 'Half Marathon', '42k': 'Full Marathon' }[rlAssessmentState.distance] || '5K';

        var summaryEl = document.getElementById('rec-profile-summary');
        var imgLinkEl = document.getElementById('rec-prog-img-link');
        var imgEl = document.getElementById('rec-prog-img');
        var distEl = document.getElementById('rec-prog-dist');
        var targetEl = document.getElementById('rec-prog-target');
        var titleEl = document.getElementById('rec-prog-title');
        var reasonEl = document.getElementById('rec-prog-reason');
        var durEl = document.getElementById('rec-prog-duration');
        var sessEl = document.getElementById('rec-prog-sessions');
        var coachEl = document.getElementById('rec-prog-coach');
        var priceEl = document.getElementById('rec-prog-price');
        var ctaEl = document.getElementById('rec-prog-cta');

        if (summaryEl) {
            summaryEl.textContent = 'Cocok untuk Profil: ' + expText + ' • ' + goalText + ' • Target ' + distText
                + (rlAssessmentState.vdotScore ? (' • VDOT ' + rlAssessmentState.vdotScore) : '');
        }
        if (imgLinkEl) imgLinkEl.href = best.url;
        if (imgEl) {
            imgEl.src = best.featured_img;
            imgEl.alt = best.title;
        }
        if (distEl) distEl.textContent = best.distance_label;
        if (targetEl) targetEl.textContent = best.target_runner;
        if (titleEl) titleEl.textContent = best.title;
        if (reasonEl) reasonEl.textContent = buildRecommendationReason(best, rlAssessmentState);
        if (durEl) durEl.textContent = best.duration_weeks + ' Minggu';
        if (sessEl) sessEl.textContent = best.weekly_sessions + 'x / minggu';
        if (coachEl) coachEl.textContent = best.coach_name;
        if (priceEl) priceEl.textContent = best.price_formatted;
        if (ctaEl) ctaEl.href = best.url;

        document.querySelectorAll('.rl27-prog-card').forEach(function (card) {
            var isMatch = String(card.getAttribute('data-program-id')) === String(best.id);
            card.classList.toggle('is-highlighted', isMatch);
        });
    }

    function initQuickAssessment() {
        var optBtns = document.querySelectorAll('.js-assess-opt');
        if (!optBtns.length) return;

        optBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var field = btn.getAttribute('data-field');
                var val = btn.getAttribute('data-value');
                if (!field || !val) return;

                rlAssessmentState[field] = val;

                document.querySelectorAll('.js-assess-opt[data-field="' + field + '"]').forEach(function (peer) {
                    var active = peer === btn;
                    peer.classList.toggle('is-selected', active);
                    peer.setAttribute('aria-pressed', active ? 'true' : 'false');
                });

                updateAssessmentRecommendation();
            });
        });

        updateAssessmentRecommendation();
    }

    function initProgressiveProgramReveal() {
        var btn = document.getElementById('btn-show-more-programs');
        if (!btn) return;

        btn.addEventListener('click', function () {
            document.querySelectorAll('.rl27-extra-prog-card').forEach(function (card) {
                card.classList.remove('hidden');
            });
            var countEl = document.getElementById('visible-prog-count');
            var totalOnPage = btn.getAttribute('data-total-page');
            if (countEl && totalOnPage) {
                countEl.textContent = totalOnPage;
            }
            var wrap = document.getElementById('reveal-more-programs-wrap');
            if (wrap) wrap.classList.add('hidden');
            var pagWrap = document.getElementById('programs-pagination-wrap');
            if (pagWrap) pagWrap.classList.remove('hidden');
        });
    }

    function initHeroVdotWidget() {
        var distanceEl = document.getElementById('hero_vdot_distance');
        var hEl = document.getElementById('hero_vdot_h');
        var mEl = document.getElementById('hero_vdot_m');
        var sEl = document.getElementById('hero_vdot_s');
        var btnCalc = document.getElementById('btn-hero-vdot-calculate');
        var resultBox = document.getElementById('hero_vdot_result');

        var tabPacesBtn = document.getElementById('hero_vdot_tab_paces_btn');
        var tabRacesBtn = document.getElementById('hero_vdot_tab_races_btn');
        var tabPacesContent = document.getElementById('hero_vdot_tab_paces_content');
        var tabRacesContent = document.getElementById('hero_vdot_tab_races_content');

        var scoreDisplay = document.getElementById('hero_vdot_score_display');
        var fitnessLevelDisplay = document.getElementById('hero_vdot_fitness_level');
        var easyPaceDisplay = document.getElementById('hero_vdot_easy_pace');
        var marathonPaceDisplay = document.getElementById('hero_vdot_marathon_pace');
        var tempoPaceDisplay = document.getElementById('hero_vdot_tempo_pace');
        var intervalPaceDisplay = document.getElementById('hero_vdot_interval_pace');
        var interval400mDisplay = document.getElementById('hero_vdot_interval_400m');
        var repetitionPaceDisplay = document.getElementById('hero_vdot_repetition_pace');
        var repetition400mDisplay = document.getElementById('hero_vdot_repetition_400m');

        var race5kDisplay = document.getElementById('hero_vdot_race_5k');
        var race10kDisplay = document.getElementById('hero_vdot_race_10k');
        var race21kDisplay = document.getElementById('hero_vdot_race_21k');
        var race42kDisplay = document.getElementById('hero_vdot_race_42k');
        var actionBtn = document.getElementById('hero_vdot_action_btn');

        if (!distanceEl || !btnCalc || !resultBox) return;

        document.querySelectorAll('.hero-vdot-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                distanceEl.value = btn.getAttribute('data-dist');
                if (hEl) hEl.value = btn.getAttribute('data-h');
                if (mEl) mEl.value = btn.getAttribute('data-m');
                if (sEl) sEl.value = btn.getAttribute('data-s');
                btnCalc.click();
            });
        });

        function selectTab(type) {
            var pacesActive = type === 'paces';
            if (tabPacesBtn && tabRacesBtn && tabPacesContent && tabRacesContent) {
                tabPacesBtn.classList.toggle('is-active', pacesActive);
                tabRacesBtn.classList.toggle('is-active', !pacesActive);
                tabPacesContent.classList.toggle('hidden', !pacesActive);
                tabRacesContent.classList.toggle('hidden', pacesActive);
            }
        }

        if (tabPacesBtn) tabPacesBtn.addEventListener('click', function () { selectTab('paces'); });
        if (tabRacesBtn) tabRacesBtn.addEventListener('click', function () { selectTab('races'); });

        btnCalc.addEventListener('click', function () {
            var dist = distanceEl.value;
            var h = parseInt(hEl.value || '0', 10);
            var m = parseInt(mEl.value || '0', 10);
            var s = parseInt(sEl.value || '0', 10);

            var totalSeconds = (h * 3600) + (m * 60) + s;
            if (totalSeconds <= 60) {
                alert('Silakan masukkan catatan waktu yang valid.');
                return;
            }

            var timeMinutes = totalSeconds / 60;
            var distMeters = 5000;
            if (dist === '5K') distMeters = 5000;
            else if (dist === '10K') distMeters = 10000;
            else if (dist === '21K') distMeters = 21097.5;
            else if (dist === '42K') distMeters = 42195;

            var velocity = distMeters / timeMinutes;
            var vo2 = -4.60 + 0.182258 * velocity + 0.000104 * Math.pow(velocity, 2);
            var percentMax = 0.8 + 0.1894393 * Math.exp(-0.012778 * timeMinutes) + 0.2989558 * Math.exp(-0.1932605 * timeMinutes);
            var vdotVal = Math.max(15, Math.min(85, vo2 / percentMax));

            var a = 0.000104;
            var b = 0.182258;
            var c = -4.6 - vdotVal;
            var vVO2max = (-b + Math.sqrt(Math.pow(b, 2) - 4 * a * c)) / (2 * a);

            var eHighSecPerKm = Math.round((1000 / (vVO2max * 0.72)) * 60);
            var eLowSecPerKm = Math.round((1000 / (vVO2max * 0.66)) * 60);
            var mSecPerKm = Math.round((1000 / (vVO2max * 0.82)) * 60);
            var tSecPerKm = Math.round((1000 / (vVO2max * 0.88)) * 60);
            var iSecPerKm = Math.round((1000 / (vVO2max * 0.97)) * 60);
            var rSecPerKm = Math.round((1000 / (vVO2max * 1.05)) * 60);

            function formatSecToMinKm(sec) {
                var min = Math.floor(sec / 60);
                var seconds = Math.round(sec % 60);
                return (min < 10 ? '0' : '') + min + ':' + (seconds < 10 ? '0' : '') + seconds + '/km';
            }

            function formatTimeFromSec(sec) {
                var hours = Math.floor(sec / 3600);
                var mins = Math.floor((sec % 3600) / 60);
                var secs = Math.round(sec % 60);
                if (hours > 0) {
                    return hours + ':' + (mins < 10 ? '0' : '') + mins + ':' + (secs < 10 ? '0' : '') + secs;
                }
                return (mins < 10 ? '0' : '') + mins + ':' + (secs < 10 ? '0' : '') + secs;
            }

            var level = 'Pemula (Beginner)';
            var mappedExp = 'pemula';
            if (vdotVal >= 48) {
                level = 'Lanjutan (Advanced)';
                mappedExp = 'lanjutan';
            } else if (vdotVal >= 38) {
                level = 'Menengah (Intermediate)';
                mappedExp = 'menengah';
            }

            var easyRangeStr = formatSecToMinKm(eHighSecPerKm) + ' - ' + formatSecToMinKm(eLowSecPerKm);
            scoreDisplay.innerText = vdotVal.toFixed(1);
            fitnessLevelDisplay.innerText = level;
            easyPaceDisplay.innerText = easyRangeStr;
            if (marathonPaceDisplay) marathonPaceDisplay.innerText = formatSecToMinKm(mSecPerKm);
            tempoPaceDisplay.innerText = formatSecToMinKm(tSecPerKm);
            intervalPaceDisplay.innerText = formatSecToMinKm(iSecPerKm);
            interval400mDisplay.innerText = '(' + Math.round(iSecPerKm * 0.4) + 's/400m)';
            repetitionPaceDisplay.innerText = formatSecToMinKm(rSecPerKm);
            repetition400mDisplay.innerText = '(' + Math.round(rSecPerKm * 0.4) + 's/400m)';

            [
                { el: race5kDisplay, distM: 5000, ratio: 0.957 },
                { el: race10kDisplay, distM: 10000, ratio: 0.915 },
                { el: race21kDisplay, distM: 21097.5, ratio: 0.865 },
                { el: race42kDisplay, distM: 42195, ratio: 0.815 }
            ].forEach(function (item) {
                var raceVelocity = vVO2max * item.ratio;
                var raceSeconds = (item.distM / raceVelocity) * 60;
                var racePace = (1000 / raceVelocity) * 60;
                if (item.el) {
                    item.el.innerText = formatTimeFromSec(raceSeconds) + ' (' + formatSecToMinKm(racePace) + ')';
                }
            });

            var catMap = { '5K': '5k', '10K': '10k', '21K': '21k', '42K': '42k' };
            var selectedCat = catMap[dist] || '5k';
            if (actionBtn) {
                actionBtn.href = "{{ route('programs.index') }}?category=" + selectedCat + "#katalog-program-coach";
                actionBtn.innerText = 'Filter Katalog ' + dist + ' Level ' + level.split(' ')[0];
            }

            resultBox.classList.remove('hidden');

            // Sync VDOT result into Quick Assessment Recommendation
            rlAssessmentState.vdotScore = vdotVal.toFixed(1);
            rlAssessmentState.easyPace = easyRangeStr;
            rlAssessmentState.experience = mappedExp;
            rlAssessmentState.distance = selectedCat;

            document.querySelectorAll('.js-assess-opt[data-field="experience"]').forEach(function (b) {
                var active = b.getAttribute('data-value') === mappedExp;
                b.classList.toggle('is-selected', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            document.querySelectorAll('.js-assess-opt[data-field="distance"]').forEach(function (b) {
                var active = b.getAttribute('data-value') === selectedCat;
                b.classList.toggle('is-selected', active);
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            updateAssessmentRecommendation();
        });
    }

    function initHeroBgSlider() {
        var slider = document.getElementById('heroBgSlider');
        var nav = document.getElementById('heroBgNav');
        if (!slider) return;

        var slides = slider.querySelectorAll('.rl-hero-bg-slide');
        var dots = nav ? nav.querySelectorAll('.rl-bg-dot') : [];
        if (slides.length <= 1) return;

        var currentIndex = 0;
        var timer = null;
        var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function goToSlide(index) {
            currentIndex = (index + slides.length) % slides.length;
            slides.forEach(function (slide, i) {
                slide.classList.toggle('is-active', i === currentIndex);
            });
            dots.forEach(function (dot, i) {
                dot.classList.toggle('is-active', i === currentIndex);
            });
        }

        function startAutoSlide() {
            if (prefersReduced) return;
            if (timer) clearInterval(timer);
            timer = setInterval(function () {
                goToSlide(currentIndex + 1);
            }, 6500);
        }

        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                goToSlide(i);
                startAutoSlide();
            });
        });

        startAutoSlide();

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                if (timer) clearInterval(timer);
            } else {
                startAutoSlide();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initQuickAssessment();
        initProgressiveProgramReveal();
        initHeroVdotWidget();
        initHeroBgSlider();
    });
</script>
@endpush
