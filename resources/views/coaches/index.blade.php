@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@section('title', 'Coach Lari Indonesia — Pelatih Lari Profesional & Terverifikasi | RuangLari')
@section('meta_title', 'Coach Lari Indonesia — Temukan Pelatih Lari Profesional & Terverifikasi')
@section('meta_description', 'Temukan coach lari profesional di Indonesia untuk pemula hingga marathon. Cari pelatih lari di Jakarta, Surabaya, Bandung, Malang, Bali, dan sesi online terstruktur.')
@section('meta_keywords', 'coach lari, coach lari Indonesia, coach lari Jakarta, coach lari Surabaya, coach lari Bandung, coach lari Malang, coach lari online, coach marathon, pelatih lari profesional')
@section('canonical_url', route('coaches.index'))

@push('structured_data')
<script type="application/ld+json">
{!! json_encode([
  '@context' => 'https://schema.org',
  '@graph' => [
    [
      '@type' => 'CollectionPage',
      '@id' => route('coaches.index') . '#webpage',
      'url' => route('coaches.index'),
      'name' => 'Direktori Coach Lari Profesional Indonesia - Ruang Lari',
      'description' => 'Temukan coach lari profesional di Indonesia untuk pemula hingga marathon. Cari pelatih lari di Jakarta, Surabaya, Bandung, Bali, dan sesi online terstruktur.',
      'breadcrumb' => [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
          [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Beranda',
            'item' => route('home'),
          ],
          [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => 'Coach Lari',
            'item' => route('coaches.index'),
          ],
        ],
      ],
    ],
    [
      '@type' => 'FAQPage',
      'mainEntity' => [
        [
          '@type' => 'Question',
          'name' => 'Apa manfaat menggunakan coach lari?',
          'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Coach lari membantu menyusun program latihan yang terukur dan dipersonalisasi sesuai target Anda, baik untuk pemula maupun persiapan race. Selain meningkatkan teknik dan efisiensi lari, pelatih memastikan progresi beban latihan aman untuk meminimalkan risiko cedera.',
          ],
        ],
        [
          '@type' => 'Question',
          'name' => 'Apakah coach lari hanya untuk atlet?',
          'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Tidak. Mayoritas pelari yang berlatih bersama coach adalah pelari rekreasi dan pemula yang ingin membangun kebiasaan lari yang sehat, memperbaiki form lari, atau menyelesaikan 5K dan 10K pertama mereka tanpa cedera.',
          ],
        ],
        [
          '@type' => 'Question',
          'name' => 'Berapa biaya coach lari?',
          'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Biaya bervariasi tergantung metode latihan, frekuensi pendampingan, dan kualifikasi pelatih. Di Ruang Lari, tersedia pilihan program mulai dari program terstruktur gratis hingga paket coaching privat offline dan online dengan biaya terjangkau per bulan.',
          ],
        ],
        [
          '@type' => 'Question',
          'name' => 'Apakah tersedia coach lari online?',
          'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Ya. Banyak coach di Ruang Lari menyediakan layanan online coaching yang mencakup jadwal latihan mingguan via aplikasi, pemantauan log Strava atau Garmin, serta evaluasi video teknik lari dan konsultasi berkala via chat atau video call.',
          ],
        ],
        [
          '@type' => 'Question',
          'name' => 'Bagaimana memilih coach lari yang tepat?',
          'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Pilih coach berdasarkan target lari spesifik Anda, lokasi jika membutuhkan sesi offline tatap muka, gaya komunikasi yang cocok, serta rekam jejak pelari yang pernah didampingi.',
          ],
        ],
      ],
    ],
  ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<div id="coaches-page-wrapper" class="rl27-page min-h-screen pt-0">

    {{-- SECTION 1: EDITORIAL 2027 DEEP INK HERO --}}
    <section class="rl27-tool-masthead rl-keep-dark" style="padding: 48px 0 44px;">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <strong>Coach Lari</strong>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-7">
                    <h1>Temukan Coach Lari Sesuai <span class="accent">Target Anda.</span></h1>
                    <p class="mt-4 max-w-2xl text-sm sm:text-base leading-relaxed text-slate-300">
                        Berlatih dengan pendamping yang tepat untuk membangun teknik lari efisien, meningkatkan daya tahan aerobik, menajamkan pace, dan menyiapkan hari perlombaan tanpa cedera.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a href="#coaches-directory"
                           onclick="event.preventDefault(); scrollToCoachesDirectory();"
                           class="rl27-btn rl27-btn-hero">
                            <span>Cari Coach Lari</span>
                            <span class="rl27-arrow" aria-hidden="true">-&gt;</span>
                        </a>
                        <a href="{{ route('coach.register') }}"
                           class="rl27-btn rl27-btn-hero-outline">
                            <span>Daftar Sebagai Coach</span>
                        </a>
                        <button type="button"
                                onclick="toggleMatcherWidget()"
                                class="rl27-btn rl27-btn-hero-outline">
                            <span>Pencocokan Cepat</span>
                        </button>
                    </div>

                    <div class="mt-8 pt-6 border-t border-white/15 grid grid-cols-3 gap-4 max-w-lg">
                        <div>
                            <div class="rl27-mono text-[10px] text-slate-400">Coach Aktif</div>
                            <div class="mt-1 text-xl sm:text-2xl font-bold text-white font-mono tabular-nums">{{ method_exists($coaches, 'total') ? $coaches->total() : $coaches->count() }}</div>
                        </div>
                        <div>
                            <div class="rl27-mono text-[10px] text-slate-400">Format Sesi</div>
                            <div class="mt-1 text-sm sm:text-base font-bold text-white">Offline &amp; Online</div>
                        </div>
                        <div>
                            <div class="rl27-mono text-[10px] text-slate-400">Fokus</div>
                            <div class="mt-1 text-sm sm:text-base font-bold" style="color: var(--rl27-hero-accent);">5K - 42.2K</div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="relative rounded-lg overflow-hidden border border-white/15 aspect-[4/3] lg:aspect-[5/4]" style="background: var(--rl27-ink-2);">
                        <img src="https://ruanglari.com/storage/blog/media/aab0cf89-e95d-4f42-8031-59ecc5cc6889.webp"
                             alt="Coach lari mendampingi atlet di lintasan lari"
                             class="w-full h-full object-cover"
                             onerror="this.onerror=null;this.src='{{ asset('images/hero/runner-hero.jpg') }}';">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent to-transparent pointer-events-none"></div>
                        <div class="absolute bottom-3.5 left-4 right-4 flex items-center justify-between gap-2 text-xs text-white">
                            <span class="font-medium">Pendampingan terukur pemula hingga maratonis</span>
                            <span class="rl27-tool-tag-ink">Verified</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- EXPANDABLE MATCHER WIDGET --}}
    <div id="matcherWidget" class="hidden border-b border-[var(--rl27-line)]" style="background: var(--rl27-bg-2);">
        <div class="rl27-container py-6">
            <div class="rl27-tool-card">
                <div class="flex items-center justify-between mb-4 gap-4">
                    <div>
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">Coach Matcher</span>
                        <h3 class="text-base sm:text-lg font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                            Pencocokan Cepat Coach Lari
                        </h3>
                    </div>
                    <button type="button" onclick="toggleMatcherWidget()" class="text-xs font-bold underline cursor-pointer bg-transparent border-0" style="color: var(--rl27-muted);">
                        Tutup
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div class="rl27-tool-panel">
                        <span class="block rl27-mono text-[10px] font-bold mb-2.5" style="color: var(--rl27-secondary);">01 / Target Lari</span>
                        <div class="flex flex-wrap gap-1.5" id="matcherGoalChips">
                            <button type="button" onclick="selectMatcher('goal', 'mulai_lari', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Mulai Berlari</button>
                            <button type="button" onclick="selectMatcher('goal', '5k', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">5K &amp; 10K</button>
                            <button type="button" onclick="selectMatcher('goal', '21k', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Half Marathon</button>
                            <button type="button" onclick="selectMatcher('goal', '42k', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Marathon</button>
                            <button type="button" onclick="selectMatcher('goal', 'performance', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Tingkatkan Pace</button>
                        </div>
                    </div>

                    <div class="rl27-tool-panel">
                        <span class="block rl27-mono text-[10px] font-bold mb-2.5" style="color: var(--rl27-secondary);">02 / Format Latihan</span>
                        <div class="flex flex-wrap gap-1.5" id="matcherMethodChips">
                            <button type="button" onclick="selectMatcher('method', 'offline', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Tatap Muka (Offline)</button>
                            <button type="button" onclick="selectMatcher('method', 'online', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Online Coaching</button>
                            <button type="button" onclick="selectMatcher('method', '', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Fleksibel (Semua)</button>
                        </div>
                    </div>

                    <div class="rl27-tool-panel">
                        <span class="block rl27-mono text-[10px] font-bold mb-2.5" style="color: var(--rl27-secondary);">03 / Kota / Wilayah</span>
                        <div class="flex flex-wrap gap-1.5" id="matcherCityChips">
                            <button type="button" onclick="selectMatcher('city', 'Malang', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Malang</button>
                            <button type="button" onclick="selectMatcher('city', 'Jakarta', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Jakarta</button>
                            <button type="button" onclick="selectMatcher('city', 'Surabaya', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Surabaya</button>
                            <button type="button" onclick="selectMatcher('city', 'Bandung', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Bandung</button>
                            <button type="button" onclick="selectMatcher('city', 'Bali', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Bali</button>
                            <button type="button" onclick="selectMatcher('city', '', this)" class="matcher-btn rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;">Semua Kota</button>
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3.5 border-t border-[var(--rl27-line)] flex items-center justify-between flex-wrap gap-3">
                    <span id="matcherSummaryText" class="text-xs font-medium" style="color: var(--rl27-secondary);">
                        Pilih kriteria untuk melihat daftar coach yang cocok
                    </span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="resetMatcher()" class="rl27-btn rl27-btn-outline" style="min-height: 36px; padding: 0 14px; font-size: 12px;">
                            Reset
                        </button>
                        <button type="button" onclick="applyMatcherAndScroll()" class="rl27-btn rl27-btn-primary" style="min-height: 36px; padding: 0 16px; font-size: 12px;">
                            Tampilkan Coach yang Cocok
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- SECTION 2: SMART SEARCH & FILTER PANEL --}}
    <section id="search-section" class="rl27-container pt-8">
        <div class="rl27-tool-card">
            <form id="filterForm" onsubmit="event.preventDefault(); applyFilters(null, true);" class="space-y-4">

                <div class="flex items-center justify-between flex-wrap gap-3 pb-3 border-b border-[var(--rl27-line)]">
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-secondary);">Metode Coaching</span>
                    <div class="rl27-seg-group flex-wrap" id="segmentedMethod">
                        <button type="button" onclick="setSegmentedMethod('', this)" class="seg-btn rl27-seg-btn {{ !request('method') ? 'is-active' : '' }}">Semua</button>
                        <button type="button" onclick="setSegmentedMethod('offline', this)" class="seg-btn rl27-seg-btn {{ request('method') === 'offline' ? 'is-active' : '' }}">Tatap Muka (Offline)</button>
                        <button type="button" onclick="setSegmentedMethod('online', this)" class="seg-btn rl27-seg-btn {{ request('method') === 'online' ? 'is-active' : '' }}">Online Coaching</button>
                        <button type="button" onclick="setSegmentedMethod('hybrid', this)" class="seg-btn rl27-seg-btn {{ request('method') === 'hybrid' ? 'is-active' : '' }}">Hybrid</button>
                    </div>
                </div>

                <div>
                    <label for="searchInput" class="block rl27-mono text-[11px] font-bold mb-2" style="color: var(--rl27-secondary);">
                        Cari Nama Coach, Kota, atau Spesialisasi Program
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2.5">
                        <input type="text"
                               id="searchInput"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Contoh: Malang, Jakarta, Surabaya, Half Marathon, Sub-20..."
                               class="rl27-tool-field flex-1"
                               style="min-height: 46px;">
                        <button type="submit" class="rl27-btn rl27-btn-primary shrink-0" style="min-height: 46px;">
                            Cari Coach
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2 overflow-x-auto pb-1">
                    <span class="rl27-mono text-[10px] shrink-0" style="color: var(--rl27-muted);">Target Cepat:</span>
                    <button type="button" onclick="setQuickGoal('', this)" class="quick-goal-btn rl27-topic-chip {{ !request('distance') ? 'is-active' : '' }}" style="padding: 6px 12px;">Semua</button>
                    <button type="button" onclick="setQuickGoal('mulai_lari', this)" class="quick-goal-btn rl27-topic-chip {{ request('distance') === 'mulai_lari' ? 'is-active' : '' }}" style="padding: 6px 12px;">Mulai Lari</button>
                    <button type="button" onclick="setQuickGoal('5k', this)" class="quick-goal-btn rl27-topic-chip {{ request('distance') === '5k' ? 'is-active' : '' }}" style="padding: 6px 12px;">5K</button>
                    <button type="button" onclick="setQuickGoal('10k', this)" class="quick-goal-btn rl27-topic-chip {{ request('distance') === '10k' ? 'is-active' : '' }}" style="padding: 6px 12px;">10K</button>
                    <button type="button" onclick="setQuickGoal('21k', this)" class="quick-goal-btn rl27-topic-chip {{ request('distance') === '21k' ? 'is-active' : '' }}" style="padding: 6px 12px;">Half Marathon</button>
                    <button type="button" onclick="setQuickGoal('42k', this)" class="quick-goal-btn rl27-topic-chip {{ request('distance') === '42k' ? 'is-active' : '' }}" style="padding: 6px 12px;">Marathon</button>
                    <button type="button" onclick="setQuickGoal('performance', this)" class="quick-goal-btn rl27-topic-chip {{ request('distance') === 'performance' ? 'is-active' : '' }}" style="padding: 6px 12px;">Latihan Pace</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
                    <div>
                        <label for="cityFilter" class="block rl27-mono text-[10px] font-bold mb-1.5" style="color: var(--rl27-muted);">Lokasi</label>
                        <select id="cityFilter" name="city_id" onchange="applyFilters(null, true)" class="rl27-tool-field cursor-pointer">
                            <option value="">Semua Kota</option>
                            <optgroup label="Kota Populer &amp; Aktif">
                                <option value="Malang" {{ request('city_id') === 'Malang' ? 'selected' : '' }}>Malang (Jawa Timur)</option>
                                <option value="Tasikmalaya" {{ request('city_id') === 'Tasikmalaya' ? 'selected' : '' }}>Tasikmalaya (Jawa Barat)</option>
                                <option value="Jakarta" {{ request('city_id') === 'Jakarta' ? 'selected' : '' }}>Jakarta</option>
                                <option value="Surabaya" {{ request('city_id') === 'Surabaya' ? 'selected' : '' }}>Surabaya</option>
                                <option value="Bandung" {{ request('city_id') === 'Bandung' ? 'selected' : '' }}>Bandung</option>
                                <option value="Yogyakarta" {{ request('city_id') === 'Yogyakarta' ? 'selected' : '' }}>Yogyakarta</option>
                                <option value="Bali" {{ request('city_id') === 'Bali' ? 'selected' : '' }}>Bali</option>
                                <option value="Medan" {{ request('city_id') === 'Medan' ? 'selected' : '' }}>Medan</option>
                                <option value="Makassar" {{ request('city_id') === 'Makassar' ? 'selected' : '' }}>Makassar</option>
                            </optgroup>
                            <optgroup label="Daftar Lengkap Kota">
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}" {{ request('city_id') == $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                                @endforeach
                            </optgroup>
                        </select>
                    </div>

                    <div>
                        <label for="distanceFilter" class="block rl27-mono text-[10px] font-bold mb-1.5" style="color: var(--rl27-muted);">Target Latihan</label>
                        <select id="distanceFilter" name="distance" onchange="syncGoalSelect(); applyFilters(null, true);" class="rl27-tool-field cursor-pointer">
                            <option value="">Semua Target</option>
                            <option value="mulai_lari" {{ request('distance') === 'mulai_lari' ? 'selected' : '' }}>Mulai Lari</option>
                            <option value="5k" {{ request('distance') === '5k' ? 'selected' : '' }}>5K</option>
                            <option value="10k" {{ request('distance') === '10k' ? 'selected' : '' }}>10K</option>
                            <option value="21k" {{ request('distance') === '21k' ? 'selected' : '' }}>Half Marathon (21K)</option>
                            <option value="race" {{ request('distance') === 'race' ? 'selected' : '' }}>Persiapan Race (10K - 42K)</option>
                            <option value="42k" {{ request('distance') === '42k' ? 'selected' : '' }}>Marathon (42K)</option>
                            <option value="performance" {{ request('distance') === 'performance' ? 'selected' : '' }}>Performance Training</option>
                        </select>
                    </div>

                    <div>
                        <label for="difficultyFilter" class="block rl27-mono text-[10px] font-bold mb-1.5" style="color: var(--rl27-muted);">Tingkat Pengalaman</label>
                        <select id="difficultyFilter" name="difficulty" onchange="applyFilters(null, true)" class="rl27-tool-field cursor-pointer">
                            <option value="">Semua Level</option>
                            <option value="beginner" {{ request('difficulty') === 'beginner' ? 'selected' : '' }}>Beginner</option>
                            <option value="intermediate" {{ request('difficulty') === 'intermediate' ? 'selected' : '' }}>Intermediate</option>
                            <option value="advanced" {{ request('difficulty') === 'advanced' ? 'selected' : '' }}>Advanced</option>
                        </select>
                    </div>

                    <div>
                        <label for="methodFilter" class="block rl27-mono text-[10px] font-bold mb-1.5" style="color: var(--rl27-muted);">Metode Latihan</label>
                        <select id="methodFilter" name="method" onchange="syncMethodSelect(); applyFilters(null, true);" class="rl27-tool-field cursor-pointer">
                            <option value="">Semua Metode</option>
                            <option value="offline" {{ request('method') === 'offline' ? 'selected' : '' }}>Offline (Tatap Muka)</option>
                            <option value="online" {{ request('method') === 'online' ? 'selected' : '' }}>Online Coaching</option>
                            <option value="hybrid" {{ request('method') === 'hybrid' ? 'selected' : '' }}>Hybrid</option>
                        </select>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-between text-xs border-t border-[var(--rl27-line)] flex-wrap gap-2">
                    <div id="activePillsContainer" class="flex items-center gap-1.5 flex-wrap">
                        <span style="color: var(--rl27-muted);">Filter Aktif:</span>
                        <span class="text-[11px]" style="color: var(--rl27-muted);" id="noFilterText">Tidak ada filter khusus</span>
                    </div>

                    <button type="button" onclick="resetFilters()" class="text-xs font-bold underline cursor-pointer bg-transparent border-0" style="color: var(--rl27-accent-text);">
                        Reset Filter
                    </button>
                </div>
            </form>
        </div>
    </section>

    {{-- SECTION 3: COACH CARD DIRECTORY --}}
    <section id="coaches-directory" class="rl27-container pt-10 pb-16 scroll-mt-24">
        <div class="flex items-end justify-between flex-wrap gap-4 mb-6">
            <div>
                <span class="rl27-eyebrow">01 / Direktori Pelatih</span>
                <h2 class="mt-2 text-2xl sm:text-3xl font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text); letter-spacing: -0.03em;">
                    Direktori Coach Lari
                </h2>
                <p class="text-xs sm:text-sm mt-1" style="color: var(--rl27-secondary);">
                    Evaluasi kredibilitas, spesialisasi jarak, dan program aktif sebelum memulai sesi.
                </p>
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                <div class="rl27-seg-group">
                    <button type="button" id="viewAllCoachesBtn" onclick="setViewMode('all')" class="rl27-seg-btn is-active">
                        Semua Coach
                    </button>
                    <button type="button" id="viewSavedCoachesBtn" onclick="setViewMode('saved')" class="rl27-seg-btn inline-flex items-center gap-1.5">
                        <span>Tersimpan</span>
                        <span id="savedCountBadge" class="font-mono text-[10px] px-1.5 py-0.5 rounded border border-[var(--rl27-line)]" style="background: var(--rl27-card);">0</span>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <label for="sortFilter" class="text-xs hidden sm:inline" style="color: var(--rl27-muted);">Urutkan:</label>
                    <select id="sortFilter" name="sort" onchange="applyFilters(null, true)" class="rl27-tool-field cursor-pointer" style="min-height: 38px; width: auto;">
                        <option value="latest" {{ request('sort') === 'latest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="popular" {{ request('sort') === 'popular' ? 'selected' : '' }}>Program Terbanyak</option>
                        <option value="name" {{ request('sort') === 'name' ? 'selected' : '' }}>Nama Coach (A-Z)</option>
                    </select>
                </div>
            </div>
        </div>

        <div id="coaches-list-container" class="relative min-h-[320px]">
            @include('coaches.partials.list')
        </div>
    </section>

    {{-- SECTION 4: FIND COACH BY GOAL --}}
    <section class="rl27-section rl27-section--alt" style="padding: 64px 0;">
        <div class="rl27-container">
            <div class="rl27-section-head" style="margin-bottom: 32px;">
                <div>
                    <span class="rl27-eyebrow">02 / Fokus Latihan</span>
                    <h2>Pilih coach berdasarkan sasaran lari Anda.</h2>
                </div>
                <p>Klik salah satu fokus di bawah untuk memfilter pelatih spesialis pada direktori secara instan.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" id="goalSectionCards">
                <button type="button" data-goal-val="mulai_lari" onclick="filterByGoalCard('mulai_lari', this)" class="goal-card rl27-surface-card rl27-surface-card--hover text-left p-5 cursor-pointer">
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">01 / Foundation</span>
                    <h3 class="text-lg font-bold mt-2 mb-1.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">Mulai Berlari</h3>
                    <p class="text-xs leading-relaxed mb-4" style="color: var(--rl27-secondary);">Membangun kebiasaan lari rutin, postur dasar, dan adaptasi sendi yang aman bagi pemula.</p>
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">Filter Pelatih Pemula -&gt;</span>
                </button>

                <button type="button" data-goal-val="performance" onclick="filterByGoalCard('performance', this)" class="goal-card rl27-surface-card rl27-surface-card--hover text-left p-5 cursor-pointer">
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">02 / Speed &amp; VDOT</span>
                    <h3 class="text-lg font-bold mt-2 mb-1.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">Meningkatkan Pace</h3>
                    <p class="text-xs leading-relaxed mb-4" style="color: var(--rl27-secondary);">Program interval, threshold, dan running economy untuk menembus Personal Best baru.</p>
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">Filter Pelatih Performa -&gt;</span>
                </button>

                <button type="button" data-goal-val="race" onclick="filterByGoalCard('race', this)" class="goal-card rl27-surface-card rl27-surface-card--hover text-left p-5 cursor-pointer">
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">03 / Race Prep</span>
                    <h3 class="text-lg font-bold mt-2 mb-1.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">Persiapan Race</h3>
                    <p class="text-xs leading-relaxed mb-4" style="color: var(--rl27-secondary);">Periodisasi penuh menuju 5K, 10K, Half Marathon, hingga Full Marathon lengkap dengan tapering.</p>
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">Filter Pelatih Race -&gt;</span>
                </button>

                <button type="button" data-goal-val="mulai_lari" onclick="filterByGoalCard('mulai_lari', this)" class="goal-card rl27-surface-card rl27-surface-card--hover text-left p-5 cursor-pointer">
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">04 / Return to Run</span>
                    <h3 class="text-lg font-bold mt-2 mb-1.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">Kembali Berlari</h3>
                    <p class="text-xs leading-relaxed mb-4" style="color: var(--rl27-secondary);">Progresi volume bertahap pasca jeda panjang atau pemulihan agar kembali fit tanpa kambuh.</p>
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-accent-text);">Lihat Program Bertahap -&gt;</span>
                </button>
            </div>
        </div>
    </section>

    {{-- SECTION 5: CITY SEO DIRECTORY --}}
    <section class="rl27-section" style="padding: 64px 0;">
        <div class="rl27-container">
            <div class="mb-8">
                <span class="rl27-eyebrow">03 / Wilayah &amp; Kota</span>
                <h2 class="mt-3 text-2xl sm:text-3xl font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text); letter-spacing: -0.03em;">
                    Coach Lari di Berbagai Kota
                </h2>
                <p class="text-sm mt-2 max-w-2xl leading-relaxed" style="color: var(--rl27-secondary);">
                    Temukan pelatih lari di kota Anda untuk sesi tatap muka di lintasan lokal maupun mentoring online jarak jauh.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4" id="citySectionCards">
                @foreach($featuredCities as $fc)
                    <button type="button"
                            data-city-name="{{ $fc['name'] }}"
                            onclick="filterByCityCard('{{ $fc['name'] }}', this)"
                            class="city-card rl27-surface-card rl27-surface-card--hover text-left p-4 flex flex-col justify-between cursor-pointer">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <h3 class="text-sm font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                                    Coach Lari {{ $fc['name'] }}
                                </h3>
                                <span class="font-mono text-xs" style="color: var(--rl27-accent-text);">-&gt;</span>
                            </div>
                            <p class="text-xs leading-relaxed" style="color: var(--rl27-secondary);">
                                {{ $fc['desc'] }}
                            </p>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 6: WHY CHOOSE A COACH (DEEP INK EDITORIAL BAND) --}}
    <section class="rl27-section rl27-section--ink" style="padding: 68px 0;">
        <div class="rl27-container">
            <div class="rl27-section-head" style="margin-bottom: 36px;">
                <div>
                    <span class="rl27-eyebrow rl27-eyebrow--light">04 / Metodologi</span>
                    <h2>Mengapa berlatih bersama coach?</h2>
                </div>
                <p>Berlari bukan sekadar menambah kilometer. Pendampingan pelatih memberi struktur beban latihan yang terukur dan objektif.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="p-6 rounded-lg border border-white/15" style="background: var(--rl27-ink-2);">
                    <div class="rl27-mono text-xs font-bold mb-2" style="color: var(--rl27-hero-accent);">01</div>
                    <h3 class="text-base font-bold text-white mb-2" style="font-family: var(--rl27-display);">Periodisasi Latihan Terstruktur</h3>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Setiap sesi punya fungsi spesifik: fondasi aerobik, tempo laktat, interval VO2max, hingga fase tapering menjelang start.</p>
                </div>
                <div class="p-6 rounded-lg border border-white/15" style="background: var(--rl27-ink-2);">
                    <div class="rl27-mono text-xs font-bold mb-2" style="color: var(--rl27-hero-accent);">02</div>
                    <h3 class="text-base font-bold text-white mb-2" style="font-family: var(--rl27-display);">Efisiensi Biomekanik &amp; Form</h3>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Koreksi postur, cadence langkah, dan pendaratan kaki untuk menghemat energi di paruh akhir lomba.</p>
                </div>
                <div class="p-6 rounded-lg border border-white/15" style="background: var(--rl27-ink-2);">
                    <div class="rl27-mono text-xs font-bold mb-2" style="color: var(--rl27-hero-accent);">03</div>
                    <h3 class="text-base font-bold text-white mb-2" style="font-family: var(--rl27-display);">Audit Telemetri Berkala</h3>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Evaluasi log pace, zona detak jantung, dan beban mingguan agar target realistis dengan respons tubuh.</p>
                </div>
                <div class="p-6 rounded-lg border border-white/15" style="background: var(--rl27-ink-2);">
                    <div class="rl27-mono text-xs font-bold mb-2" style="color: var(--rl27-hero-accent);">04</div>
                    <h3 class="text-base font-bold text-white mb-2" style="font-family: var(--rl27-display);">Manajemen Risiko Cedera</h3>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Kontrol kenaikan mileage mingguan dan penguatan otot penunjang untuk mencegah overtraining.</p>
                </div>
                <div class="p-6 rounded-lg border border-white/15 md:col-span-2" style="background: var(--rl27-ink-2);">
                    <div class="rl27-mono text-xs font-bold mb-2" style="color: var(--rl27-hero-accent);">05</div>
                    <h3 class="text-base font-bold text-white mb-2" style="font-family: var(--rl27-display);">Adaptif dengan Rutinitas Harian</h3>
                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">Jadwal latihan disesuaikan dengan jam kerja, waktu istirahat, dan kebugaran awal Anda tanpa memaksakan volume atlet elit.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 7: FAQ SEO --}}
    <section class="rl27-section" style="padding: 64px 0 72px;">
        <div class="rl27-container" style="max-width: 900px;">
            <div class="mb-8">
                <span class="rl27-eyebrow">05 / FAQ</span>
                <h2 class="mt-3 text-2xl sm:text-3xl font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text); letter-spacing: -0.03em;">
                    Pertanyaan Umum Seputar Coach Lari
                </h2>
            </div>

            <div class="space-y-3" id="faq-accordion">
                @php
                    $faqs = [
                        ['q' => 'Apa manfaat menggunakan coach lari?', 'a' => 'Coach lari membantu menyusun program latihan yang terukur dan dipersonalisasi sesuai target Anda, baik untuk pemula maupun persiapan race. Selain meningkatkan teknik dan efisiensi lari, pelatih memastikan progresi beban latihan aman untuk meminimalkan risiko cedera.'],
                        ['q' => 'Apakah coach lari hanya untuk atlet?', 'a' => 'Tidak. Mayoritas pelari yang berlatih bersama coach adalah pelari rekreasi dan pemula yang ingin membangun kebiasaan lari yang sehat, memperbaiki form lari, atau menyelesaikan 5K dan 10K pertama mereka tanpa cedera.'],
                        ['q' => 'Berapa biaya coach lari?', 'a' => 'Biaya bervariasi tergantung metode latihan, frekuensi pendampingan, dan kualifikasi pelatih. Di Ruang Lari, tersedia pilihan program mulai dari program terstruktur gratis hingga paket coaching privat offline dan online dengan biaya terjangkau per bulan.'],
                        ['q' => 'Apakah tersedia coach lari online?', 'a' => 'Ya. Banyak coach di Ruang Lari menyediakan layanan online coaching yang mencakup jadwal latihan mingguan via aplikasi, pemantauan log Strava atau Garmin, serta evaluasi video teknik lari dan konsultasi berkala via chat atau video call.'],
                        ['q' => 'Bagaimana memilih coach lari yang tepat?', 'a' => 'Pilih coach berdasarkan target lari spesifik Anda (misalnya fokus pemula, perbaikan pace, atau persiapan marathon), lokasi jika membutuhkan sesi offline tatap muka, gaya komunikasi yang cocok, serta rekam jejak pelari yang pernah didampingi.'],
                    ];
                @endphp
                @foreach($faqs as $faq)
                    <div class="rl27-surface-card overflow-hidden">
                        <button type="button"
                                class="w-full text-left px-5 py-4 flex items-center justify-between gap-4 font-bold text-sm cursor-pointer bg-transparent border-0"
                                style="color: var(--rl27-text);"
                                onclick="toggleFaq(this)">
                            <span>{{ $faq['q'] }}</span>
                            <span class="faq-icon text-xs font-mono transition-transform" style="color: var(--rl27-muted);">v</span>
                        </button>
                        <div class="faq-content px-5 pb-4 text-xs sm:text-sm leading-relaxed border-t border-[var(--rl27-line)] hidden pt-3" style="color: var(--rl27-secondary);">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CLOSING CTA --}}
    <section class="rl27-closing-cta">
        <div class="rl27-container rl27-closing-inner">
            <div>
                <span class="rl27-mono text-[11px] font-bold">Pelatih Lari Profesional?</span>
                <h2>Publikasikan program dan bimbing pelari di RuangLari.</h2>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('coach.register') }}" class="rl27-btn rl27-btn-ink">
                    <span>Daftar Sebagai Coach</span>
                    <span class="rl27-arrow" aria-hidden="true">-&gt;</span>
                </a>
                <a href="{{ route('programs.index') }}" class="rl27-btn rl27-btn-outline">
                    <span>Lihat Katalog Program</span>
                </a>
            </div>
        </div>
    </section>
</div>

{{-- QUICK PREVIEW MODAL --}}
<div id="coachPreviewModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modalCoachName" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/75 transition-opacity" onclick="closeCoachPreview()"></div>

    <div class="min-h-screen px-4 text-center flex items-center justify-center py-6">
        <div class="relative rl27-tool-card max-w-lg w-full text-left my-8">
            <button type="button"
                    onclick="closeCoachPreview()"
                    class="absolute top-4 right-4 p-1.5 rounded-md border border-[var(--rl27-line)] cursor-pointer"
                    style="background: var(--rl27-card-2); color: var(--rl27-secondary);"
                    aria-label="Tutup Pratinjau">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <div class="flex items-start gap-4 mb-4 pr-8">
                <img id="modalCoachAvatar"
                     src=""
                     alt=""
                     class="w-16 h-16 rounded-full object-cover border border-[var(--rl27-line-strong)] shrink-0"
                     style="background: var(--rl27-card-2);">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <h3 id="modalCoachName" class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);"></h3>
                        <span id="modalCoachVerified" class="hidden px-1.5 py-0.5 rounded text-[10px] font-mono font-bold" style="background: var(--rl27-accent); color: var(--rl27-accent-fg);" title="Terverifikasi">
                            Verified
                        </span>
                    </div>
                    <p class="rl27-mono text-[10px] font-bold mt-0.5" style="color: var(--rl27-accent-text);">Running Coach</p>
                    <p id="modalCoachCity" class="text-xs mt-1" style="color: var(--rl27-muted);"></p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 py-3 px-4 rl27-surface-sub text-xs mb-4">
                <div>
                    <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Program Aktif</span>
                    <span id="modalCoachProgramCount" class="font-mono font-bold mt-0.5 block" style="color: var(--rl27-text);"></span>
                </div>
                <div>
                    <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Ketersediaan</span>
                    <span id="modalCoachAvailability" class="font-bold mt-0.5 block" style="color: var(--rl27-text);"></span>
                </div>
            </div>

            <div class="mb-4">
                <h4 class="rl27-mono text-[10px] font-bold mb-1.5" style="color: var(--rl27-muted);">Tentang &amp; Filosofi Coaching</h4>
                <p id="modalCoachBio" class="text-xs sm:text-sm leading-relaxed" style="color: var(--rl27-secondary);"></p>
            </div>

            <div class="mb-6">
                <h4 class="rl27-mono text-[10px] font-bold mb-2" style="color: var(--rl27-muted);">Program Latihan Tersedia</h4>
                <div id="modalCoachPrograms" class="space-y-1.5 max-h-44 overflow-y-auto pr-1"></div>
            </div>

            <div class="pt-4 border-t border-[var(--rl27-line)] flex items-center gap-3">
                <button type="button" onclick="closeCoachPreview()" class="rl27-btn rl27-btn-outline flex-1" style="min-height: 42px;">
                    Tutup
                </button>
                <a id="modalCoachFullProfile" href="#" class="rl27-btn rl27-btn-primary flex-1" style="min-height: 42px;">
                    Lihat Profil Lengkap
                </a>
            </div>
        </div>
    </div>
</div>

{{-- TOAST NOTIFICATION --}}
<div id="coachToast" class="fixed bottom-6 right-6 z-50 hidden transition-all duration-300 transform translate-y-2 opacity-0">
    <div class="rl27-surface-card text-xs font-semibold py-3 px-4 flex items-center gap-2.5">
        <span class="w-2 h-2 rounded-full" style="background: var(--rl27-accent-text);"></span>
        <span id="toastMessage">Coach tersimpan ke daftar Anda</span>
    </div>
</div>

@push('scripts')
<script>
    let searchDebounceTimer;
    const debounceInterval = 350;
    let currentViewMode = 'all';
    let matcherState = { goal: '', method: '', city: '' };

    function escapeCoachHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getSavedCoaches() {
        try {
            return JSON.parse(localStorage.getItem('ruanglari_saved_coaches') || '[]');
        } catch (e) {
            return [];
        }
    }

    function saveCoachId(id) {
        const saved = getSavedCoaches();
        if (!saved.includes(id)) {
            saved.push(id);
            localStorage.setItem('ruanglari_saved_coaches', JSON.stringify(saved));
            updateSavedUI();
            showToast('Coach tersimpan ke daftar Anda');
        }
    }

    function removeCoachId(id) {
        let saved = getSavedCoaches();
        saved = saved.filter(item => item !== id);
        localStorage.setItem('ruanglari_saved_coaches', JSON.stringify(saved));
        updateSavedUI();
        showToast('Coach dihapus dari daftar tersimpan');
        if (currentViewMode === 'saved') {
            filterSavedCards();
        }
    }

    function toggleBookmark(id, btn) {
        const saved = getSavedCoaches();
        const icon = btn.querySelector('.bookmark-icon');
        if (saved.includes(id)) {
            removeCoachId(id);
            btn.style.color = 'var(--rl27-muted)';
            if (icon) icon.setAttribute('fill', 'none');
        } else {
            saveCoachId(id);
            btn.style.color = 'var(--rl27-accent-text)';
            if (icon) icon.setAttribute('fill', 'currentColor');
        }
    }

    function updateSavedUI() {
        const saved = getSavedCoaches();
        const badge = document.getElementById('savedCountBadge');
        if (badge) badge.textContent = saved.length;

        document.querySelectorAll('.bookmark-btn').forEach(btn => {
            const id = parseInt(btn.getAttribute('data-coach-id'), 10);
            const icon = btn.querySelector('.bookmark-icon');
            if (saved.includes(id)) {
                btn.style.color = 'var(--rl27-accent-text)';
                if (icon) icon.setAttribute('fill', 'currentColor');
            } else {
                btn.style.color = 'var(--rl27-muted)';
                if (icon) icon.setAttribute('fill', 'none');
            }
        });
    }

    function setViewMode(mode) {
        currentViewMode = mode;
        const allBtn = document.getElementById('viewAllCoachesBtn');
        const savedBtn = document.getElementById('viewSavedCoachesBtn');

        if (mode === 'all') {
            if (allBtn) allBtn.classList.add('is-active');
            if (savedBtn) savedBtn.classList.remove('is-active');
            applyFilters();
        } else {
            if (savedBtn) savedBtn.classList.add('is-active');
            if (allBtn) allBtn.classList.remove('is-active');
            filterSavedCards();
        }
    }

    function filterSavedCards() {
        const saved = getSavedCoaches();
        const container = document.getElementById('coaches-list-container');
        if (!container) return;

        const cards = container.querySelectorAll('.coach-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const id = parseInt(card.getAttribute('data-coach-id'), 10);
            if (saved.includes(id)) {
                card.style.display = 'flex';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const pagination = container.querySelector('.pagination-container');
        if (pagination) pagination.style.display = (currentViewMode === 'saved') ? 'none' : 'flex';

        if (visibleCount === 0 && currentViewMode === 'saved') {
            let emptyState = document.getElementById('savedEmptyState');
            if (!emptyState) {
                emptyState = document.createElement('div');
                emptyState.id = 'savedEmptyState';
                emptyState.className = 'rl27-tool-card text-center max-w-xl mx-auto py-12';
                emptyState.innerHTML = `
                    <h3 class="text-lg font-bold mb-2" style="font-family: var(--rl27-display); color: var(--rl27-text);">Belum Ada Coach yang Disimpan</h3>
                    <p class="text-sm mb-5 leading-relaxed" style="color: var(--rl27-secondary);">Klik ikon penanda (bookmark) pada kartu coach untuk menyimpannya ke daftar evaluasi Anda.</p>
                    <button type="button" onclick="setViewMode('all')" class="rl27-btn rl27-btn-primary">Jelajahi Semua Coach</button>
                `;
                container.appendChild(emptyState);
            }
            emptyState.style.display = 'block';
        } else {
            const emptyState = document.getElementById('savedEmptyState');
            if (emptyState) emptyState.style.display = 'none';
        }
    }

    function openCoachPreview(coachId) {
        const card = document.querySelector(`.coach-card[data-coach-id="${coachId}"]`);
        if (!card) return;

        const name = card.getAttribute('data-coach-name');
        const city = card.getAttribute('data-coach-city');
        const programCount = card.getAttribute('data-coach-program-count');
        const avail = card.getAttribute('data-coach-availability');
        const bio = card.getAttribute('data-coach-bio');
        const avatar = card.getAttribute('data-coach-avatar');
        const verified = card.getAttribute('data-coach-verified') === '1';
        const profileUrl = card.getAttribute('data-coach-profile-url');
        const programsRaw = card.getAttribute('data-coach-programs');

        document.getElementById('modalCoachName').textContent = name;
        document.getElementById('modalCoachCity').textContent = city;
        document.getElementById('modalCoachProgramCount').textContent = programCount;
        document.getElementById('modalCoachAvailability').textContent = avail;
        document.getElementById('modalCoachBio').textContent = bio;
        const avatarEl = document.getElementById('modalCoachAvatar');
        avatarEl.src = avatar;
        avatarEl.onerror = function() {
            this.src = `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=101713&color=d5ff58&bold=true&size=256`;
        };

        const verifiedEl = document.getElementById('modalCoachVerified');
        if (verifiedEl) verifiedEl.classList.toggle('hidden', !verified);

        const profileBtn = document.getElementById('modalCoachFullProfile');
        if (profileBtn) profileBtn.href = profileUrl;

        const programsContainer = document.getElementById('modalCoachPrograms');
        programsContainer.innerHTML = '';
        try {
            const programs = JSON.parse(programsRaw || '[]');
            if (programs.length > 0) {
                programs.forEach(p => {
                    const row = document.createElement('a');
                    row.href = p.url;
                    row.className = 'flex items-center justify-between p-2.5 rl27-surface-sub text-xs hover:border-[var(--rl27-accent-text)] transition-colors';
                    row.innerHTML = `
                        <div class="truncate pr-2">
                            <span class="font-bold" style="color: var(--rl27-text);">${escapeCoachHtml(p.title)}</span>
                            <span class="text-[10px] ml-1.5 font-mono" style="color: var(--rl27-muted);">${escapeCoachHtml(p.distance)}</span>
                        </div>
                        <span class="text-[11px] font-bold shrink-0 font-mono" style="color: var(--rl27-accent-text);">${escapeCoachHtml(p.price)}</span>
                    `;
                    programsContainer.appendChild(row);
                });
            } else {
                programsContainer.innerHTML = '<p class="text-xs" style="color: var(--rl27-muted);">Belum ada program latihan publik.</p>';
            }
        } catch (e) {
            programsContainer.innerHTML = '<p class="text-xs" style="color: var(--rl27-muted);">Informasi program sedang disiapkan.</p>';
        }

        const modal = document.getElementById('coachPreviewModal');
        if (modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
    }

    function closeCoachPreview() {
        const modal = document.getElementById('coachPreviewModal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    }

    function toggleCardPrograms(coachId) {
        const panel = document.getElementById(`card-programs-${coachId}`);
        const chevron = document.getElementById(`program-chevron-${coachId}`);
        if (!panel) return;

        if (panel.classList.contains('hidden')) {
            panel.classList.remove('hidden');
            if (chevron) chevron.style.transform = 'rotate(180deg)';
        } else {
            panel.classList.add('hidden');
            if (chevron) chevron.style.transform = 'rotate(0deg)';
        }
    }

    function toggleMatcherWidget() {
        const widget = document.getElementById('matcherWidget');
        if (!widget) return;
        widget.classList.toggle('hidden');
        if (!widget.classList.contains('hidden')) {
            widget.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function selectMatcher(type, value, btn) {
        matcherState[type] = value;
        const parent = btn.parentElement;
        parent.querySelectorAll('.matcher-btn').forEach(b => b.classList.remove('is-selected'));
        btn.classList.add('is-selected');
        updateMatcherSummary();
    }

    function updateMatcherSummary() {
        const textEl = document.getElementById('matcherSummaryText');
        if (!textEl) return;
        const goalLabel = matcherState.goal ? matcherState.goal.toUpperCase() : 'Semua Target';
        const methodLabel = matcherState.method ? matcherState.method.toUpperCase() : 'Semua Metode';
        const cityLabel = matcherState.city ? matcherState.city : 'Semua Kota';
        textEl.textContent = `Kriteria terpilih: ${goalLabel} · ${methodLabel} · ${cityLabel}`;
    }

    function resetMatcher() {
        matcherState = { goal: '', method: '', city: '' };
        document.querySelectorAll('.matcher-btn').forEach(b => b.classList.remove('is-selected'));
        updateMatcherSummary();
        resetFilters();
    }

    function applyMatcherAndScroll() {
        if (matcherState.goal) {
            const distanceFilter = document.getElementById('distanceFilter');
            if (distanceFilter) distanceFilter.value = matcherState.goal;
        }
        if (matcherState.method) {
            const methodFilter = document.getElementById('methodFilter');
            if (methodFilter) methodFilter.value = matcherState.method;
            syncMethodSelect();
        }
        if (matcherState.city) {
            const cityFilter = document.getElementById('cityFilter');
            if (cityFilter) cityFilter.value = matcherState.city;
        }
        applyFilters(null, true);
    }

    function setSegmentedMethod(val, btn) {
        const methodFilter = document.getElementById('methodFilter');
        if (methodFilter) methodFilter.value = val;

        const parent = document.getElementById('segmentedMethod');
        if (parent) {
            parent.querySelectorAll('.seg-btn').forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
        }
        applyFilters(null, true);
    }

    function syncMethodSelect() {
        const val = document.getElementById('methodFilter')?.value || '';
        const parent = document.getElementById('segmentedMethod');
        if (!parent) return;

        parent.querySelectorAll('.seg-btn').forEach(b => b.classList.remove('is-active'));
        let targetIndex = 0;
        if (val === 'offline') targetIndex = 1;
        else if (val === 'online') targetIndex = 2;
        else if (val === 'hybrid') targetIndex = 3;

        const btns = parent.querySelectorAll('.seg-btn');
        if (btns[targetIndex]) btns[targetIndex].classList.add('is-active');
    }

    function setQuickGoal(val, btn) {
        const distanceFilter = document.getElementById('distanceFilter');
        if (distanceFilter) distanceFilter.value = val;

        document.querySelectorAll('.quick-goal-btn').forEach(b => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        applyFilters(null, true);
    }

    function syncGoalSelect() {
        const val = document.getElementById('distanceFilter')?.value || '';
        document.querySelectorAll('.quick-goal-btn').forEach(b => b.classList.remove('is-active'));
        const matched = Array.from(document.querySelectorAll('.quick-goal-btn')).find(b => {
            const onclickAttr = b.getAttribute('onclick') || '';
            return onclickAttr.includes(`'${val}'`);
        });
        if (matched) matched.classList.add('is-active');
    }

    function filterByGoalCard(goal, cardEl) {
        document.querySelectorAll('#goalSectionCards .goal-card').forEach(c => c.style.borderColor = '');
        if (cardEl) cardEl.style.borderColor = 'var(--rl27-accent-text)';
        const distanceFilter = document.getElementById('distanceFilter');
        if (distanceFilter) {
            distanceFilter.value = goal;
            syncGoalSelect();
            applyFilters(null, true);
        }
    }

    function filterByCityCard(cityName, cardEl) {
        document.querySelectorAll('#citySectionCards .city-card').forEach(c => c.style.borderColor = '');
        if (cardEl) cardEl.style.borderColor = 'var(--rl27-accent-text)';
        filterByCity(cityName);
    }

    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(function() {
                applyFilters(null, false);
            }, debounceInterval);
        });
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyFilters(null, true);
            }
        });
    }

    function renderSkeletonLoader() {
        return `
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-pulse">
                ${[1, 2, 3].map(() => `
                    <div class="rl27-surface-card p-6 space-y-4">
                        <div class="flex items-center gap-3.5">
                            <div class="w-14 h-14 rounded-full shrink-0" style="background: var(--rl27-card-2);"></div>
                            <div class="space-y-2 flex-1">
                                <div class="h-4 rounded w-3/4" style="background: var(--rl27-card-2);"></div>
                                <div class="h-3 rounded w-1/2" style="background: var(--rl27-card-2);"></div>
                            </div>
                        </div>
                        <div class="h-8 rounded" style="background: var(--rl27-card-2);"></div>
                        <div class="space-y-2">
                            <div class="h-3 rounded w-full" style="background: var(--rl27-card-2);"></div>
                            <div class="h-3 rounded w-4/5" style="background: var(--rl27-card-2);"></div>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }

    function updateActivePills() {
        const container = document.getElementById('activePillsContainer');
        const noFilterText = document.getElementById('noFilterText');
        if (!container) return;

        container.querySelectorAll('.active-filter-pill').forEach(p => p.remove());

        const search = document.getElementById('searchInput')?.value.trim() || '';
        const citySelect = document.getElementById('cityFilter');
        const cityName = citySelect && citySelect.value ? citySelect.options[citySelect.selectedIndex].text : '';
        const distanceSelect = document.getElementById('distanceFilter');
        const distanceName = distanceSelect && distanceSelect.value ? distanceSelect.options[distanceSelect.selectedIndex].text : '';
        const methodSelect = document.getElementById('methodFilter');
        const methodName = methodSelect && methodSelect.value ? methodSelect.options[methodSelect.selectedIndex].text : '';
        const diffSelect = document.getElementById('difficultyFilter');
        const diffName = diffSelect && diffSelect.value ? diffSelect.options[diffSelect.selectedIndex].text : '';

        const activeItems = [];
        if (search) activeItems.push({ label: `Kata Kunci: "${search}"`, field: 'search' });
        if (cityName && citySelect.value) activeItems.push({ label: `Kota: ${cityName}`, field: 'city_id' });
        if (distanceName && distanceSelect.value) activeItems.push({ label: `Target: ${distanceName}`, field: 'distance' });
        if (methodName && methodSelect.value) activeItems.push({ label: `Metode: ${methodName}`, field: 'method' });
        if (diffName && diffSelect.value) activeItems.push({ label: `Level: ${diffName}`, field: 'difficulty' });

        if (activeItems.length > 0) {
            if (noFilterText) noFilterText.style.display = 'none';
            activeItems.forEach(item => {
                const pill = document.createElement('span');
                pill.className = 'active-filter-pill rl27-tool-row-tag inline-flex items-center gap-1.5';
                pill.innerHTML = `
                    <span>${escapeCoachHtml(item.label)}</span>
                    <button type="button" onclick="removeSingleFilter('${item.field}')" class="font-bold cursor-pointer bg-transparent border-0" style="color: var(--rl27-text);">x</button>
                `;
                container.appendChild(pill);
            });
        } else {
            if (noFilterText) noFilterText.style.display = 'inline';
        }
    }

    function removeSingleFilter(field) {
        if (field === 'search') document.getElementById('searchInput').value = '';
        if (field === 'city_id') document.getElementById('cityFilter').value = '';
        if (field === 'distance') {
            document.getElementById('distanceFilter').value = '';
            syncGoalSelect();
        }
        if (field === 'method') {
            document.getElementById('methodFilter').value = '';
            syncMethodSelect();
        }
        if (field === 'difficulty') document.getElementById('difficultyFilter').value = '';
        applyFilters(null, true);
    }

    function applyFilters(pageUrl = null, shouldScroll = true) {
        const container = document.getElementById('coaches-list-container');
        if (!container) return;

        container.innerHTML = renderSkeletonLoader();

        if (shouldScroll) {
            scrollToCoachesDirectory();
        }

        const search = document.getElementById('searchInput')?.value.trim() || '';
        const city_id = document.getElementById('cityFilter')?.value || '';
        const distance = document.getElementById('distanceFilter')?.value || '';
        const difficulty = document.getElementById('difficultyFilter')?.value || '';
        const method = document.getElementById('methodFilter')?.value || '';
        const sort = document.getElementById('sortFilter')?.value || '';

        updateActivePills();

        let fetchUrl = pageUrl || "{{ route('coaches.index') }}";
        const params = new URLSearchParams();

        if (search) params.append('search', search);
        if (city_id) params.append('city_id', city_id);
        if (distance) params.append('distance', distance);
        if (difficulty) params.append('difficulty', difficulty);
        if (method) params.append('method', method);
        if (sort) params.append('sort', sort);

        if (!pageUrl) {
            fetchUrl = params.toString() ? `${fetchUrl}?${params.toString()}` : fetchUrl;
        }

        if (window.history && window.history.pushState) {
            window.history.pushState({ path: fetchUrl }, '', fetchUrl);
        }

        fetch(fetchUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => {
            if (!response.ok) throw new Error('Network error');
            return response.text();
        })
        .then(html => {
            container.innerHTML = html;
            updateSavedUI();
            if (currentViewMode === 'saved') {
                filterSavedCards();
            }
        })
        .catch(err => {
            console.error('Filter error:', err);
            container.innerHTML = `<div class="rl27-tool-card text-center text-xs text-rose-500">Gagal memuat daftar coach. Silakan coba lagi.</div>`;
        });
    }

    function resetFilters() {
        if (document.getElementById('searchInput')) document.getElementById('searchInput').value = '';
        if (document.getElementById('cityFilter')) document.getElementById('cityFilter').value = '';
        if (document.getElementById('distanceFilter')) document.getElementById('distanceFilter').value = '';
        if (document.getElementById('difficultyFilter')) document.getElementById('difficultyFilter').value = '';
        if (document.getElementById('methodFilter')) document.getElementById('methodFilter').value = '';
        if (document.getElementById('sortFilter')) document.getElementById('sortFilter').value = 'latest';

        syncMethodSelect();
        syncGoalSelect();

        document.querySelectorAll('#goalSectionCards .goal-card').forEach(c => c.style.borderColor = '');
        document.querySelectorAll('#citySectionCards .city-card').forEach(c => c.style.borderColor = '');

        applyFilters(null, true);
    }

    function filterByCity(cityName) {
        const cityFilter = document.getElementById('cityFilter');
        if (cityFilter) {
            let found = false;
            for (let i = 0; i < cityFilter.options.length; i++) {
                if (cityFilter.options[i].text.toLowerCase().includes(cityName.toLowerCase())) {
                    cityFilter.selectedIndex = i;
                    found = true;
                    break;
                }
            }
            if (!found) {
                const sInput = document.getElementById('searchInput');
                if (sInput) sInput.value = cityName;
            }
            applyFilters(null, true);
        }
    }

    function scrollToCoachesDirectory() {
        const el = document.getElementById('coaches-directory') || document.getElementById('coaches-list-container');
        if (el) {
            const navbarHeight = 80;
            const elementPosition = el.getBoundingClientRect().top + window.pageYOffset;
            window.scrollTo({
                top: Math.max(0, elementPosition - navbarHeight),
                behavior: 'smooth'
            });
        }
    }

    function toggleFaq(button) {
        const content = button.nextElementSibling;
        const icon = button.querySelector('.faq-icon');
        const isHidden = content.classList.contains('hidden');

        document.querySelectorAll('#faq-accordion .faq-content').forEach(c => c.classList.add('hidden'));
        document.querySelectorAll('#faq-accordion .faq-icon').forEach(i => i.style.transform = 'rotate(0deg)');

        if (isHidden) {
            content.classList.remove('hidden');
            if (icon) icon.style.transform = 'rotate(180deg)';
        }
    }

    function showToast(message) {
        const toast = document.getElementById('coachToast');
        const msgEl = document.getElementById('toastMessage');
        if (!toast || !msgEl) return;

        msgEl.textContent = message;
        toast.classList.remove('hidden');
        setTimeout(() => {
            toast.classList.remove('opacity-0', 'translate-y-2');
            toast.classList.add('opacity-100', 'translate-y-0');
        }, 10);

        setTimeout(() => {
            toast.classList.remove('opacity-100', 'translate-y-0');
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.classList.add('hidden'), 300);
        }, 2500);
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeCoachPreview();
    });

    document.addEventListener('click', function(e) {
        const link = e.target.closest('.pagination-container a');
        if (link) {
            e.preventDefault();
            applyFilters(link.getAttribute('href'), true);
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        updateSavedUI();
        updateActivePills();
    });
</script>
@endpush
@endsection
