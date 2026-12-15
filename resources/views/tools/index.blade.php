@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@section('title', 'RuangLari Tools — Instrumen Lari, Kalkulator VDOT, PacePro & Route Builder')
@section('meta_title', 'RuangLari Tools — Ekosistem Instrumen Pelari & Manajemen Race')
@section('meta_description', 'Koleksi instrumen lari presisi dari RuangLari: Generator Program Lari VDOT, Running Calculator, PacePro Planner, Route Builder GPX, Shoe Analyzer, Form Analyzer AI, TrackMaster, dan Race Master.')

@section('content')
@php
    $stravaUrl = route('login');
    $stravaCta = 'Login & Hubungkan Strava';
    if (auth()->check()) {
        $stravaUrl = auth()->user()->role === 'runner'
            ? route('runner.dashboard') . '#strava-analysis'
            : route('runner.dashboard');
        $stravaCta = auth()->user()->role === 'runner' ? 'Lihat Analisis Strava' : 'Buka Dashboard';
    }

    $catalogTools = [
        [
            'num' => '01',
            'title' => 'Generator Program Lari VDOT',
            'category' => 'performance',
            'category_label' => 'Performance',
            'badge' => 'VDOT Ilmiah',
            'desc' => 'Susun periodisasi jadwal latihan 5K, 10K, Half Marathon, hingga Full Marathon berbasis formula Jack Daniels dengan adaptasi iklim tropis.',
            'cta' => 'Buat Program',
            'url' => route('programs.realistic'),
            'keywords' => 'program lari vdot marathon 5k 10k hm fm jadwal latihan',
        ],
        [
            'num' => '02',
            'title' => 'Running Lab Calculator',
            'category' => 'performance',
            'category_label' => 'Performance',
            'badge' => '14 Kalkulator',
            'desc' => 'Hitung pace target, race predictor Riegel, Magic Mile, VO2 Max, heart rate zones, hidrasi, fueling karbohidrat, hingga Smart Mileage Builder.',
            'cta' => 'Buka Lab',
            'url' => route('calculator'),
            'keywords' => 'kalkulator pace race predictor riegel vo2max heart rate mileage hydration fueling',
        ],
        [
            'num' => '03',
            'title' => 'PacePro Strategy Planner',
            'category' => 'performance',
            'category_label' => 'Performance',
            'badge' => 'Split & Elevasi',
            'desc' => 'Rancang negative atau positive split per kilometer berdasarkan target waktu finish dan kontur elevasi GPX, lengkap dengan export gambar & CSV.',
            'cta' => 'Rancang Split',
            'url' => route('tools.pace-pro'),
            'keywords' => 'pacepro split strategy negative split elevasi gpx marathon',
        ],
        [
            'num' => '04',
            'title' => 'Route Builder & GPX Editor',
            'category' => 'route',
            'category_label' => 'Rute & GPX',
            'badge' => 'Snap to Road',
            'desc' => 'Gambar rute lari custom di peta interaktif, cek profil elevasi dan jarak akurat, generate rute otomatis dengan AI, lalu ekspor file GPX.',
            'cta' => 'Gambar Rute',
            'url' => route('tools.buat-rute-lari'),
            'keywords' => 'route builder buat rute lari peta map gpx strava elevasi',
        ],
        [
            'num' => '05',
            'title' => 'Database GPX Nusantara',
            'category' => 'route',
            'category_label' => 'Rute & GPX',
            'badge' => 'Gratis',
            'desc' => 'Kumpulan rute lari dan file GPX terverifikasi di berbagai kota Indonesia. Siap diunduh untuk Garmin, Coros, Suunto, dan Strava.',
            'cta' => 'Jelajahi GPX',
            'url' => route('gpx.index'),
            'keywords' => 'database gpx rute garmin coros suunto download',
        ],
        [
            'num' => '06',
            'title' => 'Form Analyzer AI',
            'category' => 'ai',
            'category_label' => 'AI Biomekanik',
            'badge' => 'Video & Foto',
            'desc' => 'Evaluasi postur lari, cadence, dan foot strike dari rekaman video 5-10 detik tampak samping dengan quality gate otomatis.',
            'cta' => 'Analisis Form',
            'url' => route('tools.form-analyzer'),
            'keywords' => 'form analyzer ai postur biomekanik video lari cadence foot strike',
        ],
        [
            'num' => '07',
            'title' => 'TreadAI Shoe Analyzer',
            'category' => 'ai',
            'category_label' => 'AI Biomekanik',
            'badge' => 'Outsole Scan',
            'desc' => 'Analisis pola keausan outsole sepatu lari untuk memetakan sisa usia midsole, profil pendaratan, risiko cedera, dan rekomendasi sepatu berikutnya.',
            'cta' => 'Cek Sepatu',
            'url' => route('tools.shoe-analyzer'),
            'keywords' => 'shoe analyzer sepatu outsole cedera midsole treadai',
        ],
        [
            'num' => '08',
            'title' => 'AI Training Analyzer (Strava)',
            'category' => 'ai',
            'category_label' => 'AI Biomekanik',
            'badge' => 'Strava Sync',
            'desc' => 'Sinkronkan log latihan Strava untuk klasifikasi intensitas otomatis, estimasi VDOT real-time, dan audit keseimbangan beban latihan 80/20.',
            'cta' => $stravaCta,
            'url' => $stravaUrl,
            'keywords' => 'strava ai training analyzer beban latihan 80/20 vdot',
        ],
        [
            'num' => '09',
            'title' => 'Race Master Pro',
            'category' => 'ops',
            'category_label' => 'Race Ops & Utility',
            'badge' => 'EO & Komunitas',
            'desc' => 'Sistem manajemen lomba mandiri: BIB generator cetak A5, timing gate multi-admin, AI BIB scanner, Jumbotron TV display, dan live leaderboard.',
            'cta' => 'Kelola Race',
            'url' => route('tools.race-master'),
            'keywords' => 'race master timing bib leaderboard eo lomba stopwatch',
        ],
        [
            'num' => '10',
            'title' => 'TrackMaster Pro',
            'category' => 'ops',
            'category_label' => 'Race Ops & Utility',
            'badge' => 'Coach Timing',
            'desc' => 'Instrumen stopwatch interval multi-atlet di lintasan track dengan telemetri lap real-time, chart konsistensi, dan panduan audio.',
            'cta' => 'Buka TrackMaster',
            'url' => route('tools.trackmaster'),
            'keywords' => 'trackmaster stopwatch interval pelatih lintasan lap timing',
        ],
        [
            'num' => '11',
            'title' => 'QR Code Generator',
            'category' => 'ops',
            'category_label' => 'Race Ops & Utility',
            'badge' => 'High-Res PNG',
            'desc' => 'Buat QR Code resolusi hingga 1000px untuk registrasi race, tautan rute GPX, atau materi event komunitas dengan ekspor PNG instan.',
            'cta' => 'Buat QR Code',
            'url' => route('tools.qr-generator'),
            'keywords' => 'qr code generator png link registrasi event',
        ],
        [
            'num' => '12',
            'title' => 'URL Shortener RuangLari',
            'category' => 'ops',
            'category_label' => 'Race Ops & Utility',
            'badge' => 'Link Pendek',
            'desc' => 'Persingkat tautan event, rute Strava, atau link grup komunitas menjadi URL pendek RuangLari yang ringkas dan tersimpan di riwayat lokal.',
            'cta' => 'Perpendek Link',
            'url' => route('tools.shortlink'),
            'keywords' => 'url shortener shortlink perpendek link tautan',
        ],
        [
            'num' => '13',
            'title' => 'Kalender Event Lari',
            'category' => 'route',
            'category_label' => 'Rute & GPX',
            'badge' => 'Direktori',
            'desc' => 'Direktori jadwal lomba lari nasional dengan filter kota, jarak (5K, 10K, HM, FM, Trail), dan tampilan List atau Kalender bulanan.',
            'cta' => 'Lihat Jadwal',
            'url' => route('events.index'),
            'keywords' => 'kalender event jadwal lomba lari indonesia',
        ],
    ];
@endphp

<div class="rl27-page pt-0 min-h-screen">
    {{-- EDITORIAL HERO --}}
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <strong>Running Tools</strong>
            </nav>

            <div class="rl27-tool-masthead-grid">
                <div class="max-w-2xl">
                    <h1>Running Tools &amp; <span class="accent">Performance Lab.</span></h1>
                    <p>
                        Instrumen terukur untuk pelari, pelatih, dan penyelenggara event. Mulai dari periodisasi VDOT, strategi split elevasi, pembuatan rute GPX, hingga timing gate lomba—semua berjalan langsung di browser.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('programs.realistic') }}" class="rl27-btn rl27-btn-hero">
                        <span>Buat Program VDOT</span>
                        <span class="rl27-arrow" aria-hidden="true">-&gt;</span>
                    </a>
                    <a href="{{ route('calculator') }}" class="rl27-btn rl27-btn-hero-outline">
                        <span>Buka Running Lab</span>
                    </a>
                </div>
            </div>

            <div class="mt-8 pt-6 border-t border-white/15 grid grid-cols-2 sm:grid-cols-4 gap-5">
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Total Instrumen</div>
                    <div class="mt-1 text-2xl font-bold text-white font-mono tabular-nums">{{ count($catalogTools) }}</div>
                </div>
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Performance &amp; Pacing</div>
                    <div class="mt-1 text-2xl font-bold text-white font-mono tabular-nums">14+ Formula</div>
                </div>
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Pemetaan &amp; Rute</div>
                    <div class="mt-1 text-2xl font-bold text-white font-mono tabular-nums">GPX + Elevasi</div>
                </div>
                <div>
                    <div class="rl27-mono text-[10px] text-slate-400">Akses Pelari</div>
                    <div class="mt-1 text-2xl font-bold text-white font-mono tabular-nums">100% Web</div>
                </div>
            </div>
        </div>
    </section>

    {{-- FLAGSHIP INSTRUMENTS BENTO (ASYMMETRIC, NON-GENERIC) --}}
    <section class="rl27-section" style="padding: 56px 0 40px;">
        <div class="rl27-container">
            <div class="rl27-section-head" style="margin-bottom: 28px;">
                <div>
                    <span class="rl27-eyebrow">01 / Instrumen Utama</span>
                    <h2>Empat alat paling sering dipakai sebelum race day.</h2>
                </div>
                <p>Dirancang agar pelari bisa menghitung target pace, menyusun jadwal latihan, dan mengunci rute GPX dalam satu alur kerja.</p>
            </div>

            <div class="rl27-tool-flagship-grid">
                {{-- Primary Flagship: Generator Program VDOT --}}
                <a href="{{ route('programs.realistic') }}" class="rl27-tile rl27-tile--training" style="grid-column: auto;">
                    <div>
                        <span class="rl27-tool-tag-ink">Flagship · Jack Daniels VDOT</span>
                        <h3 style="margin-top: 16px;">Generator Program Lari</h3>
                        <p style="max-width: 340px;">
                            Susun jadwal mingguan 5K hingga Full Marathon secara otomatis lengkap dengan 5 zona pace, adaptasi suhu tropis, dan sinkronisasi kalender.
                        </p>
                        <span class="rl27-tile-link">
                            <span>Buat Program Gratis</span>
                            <b aria-hidden="true">-&gt;</b>
                        </span>
                    </div>
                    <div class="rl27-pace-panel">
                        <div class="rl27-pace-head">
                            <span>VDOT Engine</span>
                            <strong>5 Zona Pace</strong>
                        </div>
                        <div class="rl27-pace-val">48.5 <small>VDOT</small></div>
                        <div class="rl27-pace-bars">
                            <div class="rl27-pace-bar"><span>Easy</span><div class="track"><div class="fill" style="width: 78%;"></div></div><span>5:34</span></div>
                            <div class="rl27-pace-bar"><span>Tempo</span><div class="track"><div class="fill" style="width: 62%;"></div></div><span>4:32</span></div>
                            <div class="rl27-pace-bar"><span>Interval</span><div class="track"><div class="fill" style="width: 48%;"></div></div><span>4:10</span></div>
                        </div>
                    </div>
                </a>

                {{-- Right Stack: 3 Core Tools --}}
                <div class="rl27-tool-flagship-stack">
                    <a href="{{ route('calculator') }}" class="rl27-tile rl27-tile--race" style="grid-column: span 2;">
                        <div>
                            <span class="rl27-tile-kicker">14 Kalkulator Terintegrasi</span>
                            <h3>Running Lab Calculator</h3>
                            <p style="max-width: 440px;">Pace, race predictor Riegel, VO2 Max, hidrasi, karbohidrat fueling, heart rate zones, hingga Smart Mileage Builder.</p>
                        </div>
                        <span class="rl27-tile-link">
                            <span>Buka Running Lab</span>
                            <b aria-hidden="true">-&gt;</b>
                        </span>
                    </a>

                    <a href="{{ route('tools.pace-pro') }}" class="rl27-tile rl27-tile--connect">
                        <div>
                            <span class="rl27-tile-kicker">Split &amp; Kontur</span>
                            <h3 style="font-size: 22px;">PacePro Planner</h3>
                            <p>Atur negative/positive split dan strategi tanjakan berbasis file GPX.</p>
                        </div>
                        <span class="rl27-tile-link">
                            <span>Rancang Split</span>
                            <b aria-hidden="true">-&gt;</b>
                        </span>
                    </a>

                    <a href="{{ route('tools.buat-rute-lari') }}" class="rl27-tile rl27-tile--route">
                        <div>
                            <span class="rl27-tile-kicker">Peta &amp; Ekspor GPX</span>
                            <h3 style="font-size: 22px;">Route Builder</h3>
                            <p>Gambar rute snap-to-road, hitung elevasi, dan ekspor langsung ke jam GPS.</p>
                        </div>
                        <span class="rl27-tile-link">
                            <span>Gambar Rute</span>
                            <b aria-hidden="true">-&gt;</b>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- FULL CATALOG INDEX WITH LIVE CATEGORY FILTER & SEARCH --}}
    <section class="rl27-section rl27-section--alt" style="padding: 56px 0 72px;">
        <div class="rl27-container">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6 pb-6 border-b border-[var(--rl27-line)]">
                <div>
                    <span class="rl27-eyebrow">02 / Direktori Lengkap</span>
                    <h2 class="mt-3 text-3xl sm:text-4xl font-bold tracking-tight" style="font-family: var(--rl27-display); letter-spacing: -0.04em;">
                        Semua Instrumen RuangLari
                    </h2>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto">
                    <div class="rl27-search-box sm:w-72">
                        <svg class="w-4 h-4 shrink-0" style="color: var(--rl27-muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                        </svg>
                        <input type="search" id="rl27ToolsSearch" placeholder="Cari tools, kalkulator, GPX, atau AI..." aria-label="Cari instrumen RuangLari">
                    </div>
                </div>
            </div>

            {{-- Category Filter Bar --}}
            <div class="flex items-center gap-2 overflow-x-auto py-5" role="tablist" aria-label="Filter kategori tools">
                <button type="button" class="rl27-topic-chip is-active" data-tool-filter="all">Semua ({{ count($catalogTools) }})</button>
                <button type="button" class="rl27-topic-chip" data-tool-filter="performance">Performance &amp; Pacing</button>
                <button type="button" class="rl27-topic-chip" data-tool-filter="route">Rute &amp; GPX</button>
                <button type="button" class="rl27-topic-chip" data-tool-filter="ai">AI Biomekanik</button>
                <button type="button" class="rl27-topic-chip" data-tool-filter="ops">Race Ops &amp; Utility</button>
            </div>

            {{-- Catalog Rows --}}
            <div id="rl27ToolsList" class="space-y-3">
                @foreach ($catalogTools as $tool)
                    <a href="{{ $tool['url'] }}"
                       class="rl27-tool-row"
                       data-tool-cat="{{ $tool['category'] }}"
                       data-tool-search="{{ strtolower($tool['title'] . ' ' . $tool['desc'] . ' ' . $tool['keywords'] . ' ' . $tool['category_label']) }}">
                        <span class="rl27-tool-row-num">{{ $tool['num'] }}</span>

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base sm:text-lg font-bold tracking-tight" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                                    {{ $tool['title'] }}
                                </h3>
                                <span class="rl27-tool-row-tag">{{ $tool['badge'] }}</span>
                            </div>
                            <div class="mt-1 rl27-mono text-[10px]" style="color: var(--rl27-muted);">
                                {{ $tool['category_label'] }}
                            </div>
                        </div>

                        <p class="rl27-tool-row-desc text-xs sm:text-sm leading-relaxed m-0" style="color: var(--rl27-secondary);">
                            {{ $tool['desc'] }}
                        </p>

                        <span class="inline-flex items-center gap-2 font-mono text-xs font-bold uppercase tracking-wider whitespace-nowrap" style="color: var(--rl27-accent-text);">
                            <span>{{ $tool['cta'] }}</span>
                            <span aria-hidden="true">-&gt;</span>
                        </span>
                    </a>
                @endforeach
            </div>

            <div id="rl27ToolsEmpty" class="hidden rl27-tool-card text-center py-12 mt-4">
                <p class="text-base font-bold" style="color: var(--rl27-text);">Instrumen tidak ditemukan</p>
                <p class="text-sm mt-1" style="color: var(--rl27-secondary);">Coba kata kunci lain atau reset filter kategori.</p>
                <button type="button" id="rl27ToolsReset" class="rl27-btn rl27-btn-primary mt-5">
                    Tampilkan Semua Tools
                </button>
            </div>
        </div>
    </section>

    {{-- CLOSING CTA --}}
    <section class="rl27-closing-cta">
        <div class="rl27-container rl27-closing-inner">
            <div>
                <span class="rl27-mono text-[11px] font-bold">Siap Berlatih Lebih Terukur?</span>
                <h2>Ubah data lari jadi strategi race yang jelas.</h2>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('programs.realistic') }}" class="rl27-btn rl27-btn-ink">
                    <span>Susun Program VDOT</span>
                    <span class="rl27-arrow" aria-hidden="true">-&gt;</span>
                </a>
                <a href="{{ route('events.index') }}" class="rl27-btn rl27-btn-outline">
                    <span>Cek Jadwal Race</span>
                </a>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterButtons = document.querySelectorAll('[data-tool-filter]');
    const rows = document.querySelectorAll('#rl27ToolsList [data-tool-cat]');
    const searchInput = document.getElementById('rl27ToolsSearch');
    const emptyBox = document.getElementById('rl27ToolsEmpty');
    const resetBtn = document.getElementById('rl27ToolsReset');
    let activeCat = 'all';

    function applyFilter() {
        const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        let visible = 0;
        rows.forEach((row) => {
            const cat = row.getAttribute('data-tool-cat');
            const hay = row.getAttribute('data-tool-search') || '';
            const matchCat = activeCat === 'all' || cat === activeCat;
            const matchQuery = !q || hay.includes(q);
            const show = matchCat && matchQuery;
            row.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        if (emptyBox) {
            emptyBox.classList.toggle('hidden', visible > 0);
        }
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeCat = btn.getAttribute('data-tool-filter') || 'all';
            filterButtons.forEach((b) => b.classList.toggle('is-active', b === btn));
            applyFilter();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            activeCat = 'all';
            if (searchInput) searchInput.value = '';
            filterButtons.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-tool-filter') === 'all'));
            applyFilter();
        });
    }
});
</script>
@endpush
