@extends('challenges.layout')

@php
    $featured = $featuredChallenge ?? null;
    $featuredLanding = $featured ? $featured->resolvedLandingData() : \App\Models\Challenge::defaultLandingData();
    $featuredCover = $featured?->resolved_cover_url;
    $featuredHeadline = $featured
        ? $featured->split_headline
        : ['line1' => 'RUANGLARI', 'line2_prefix' => 'RUNNING', 'line2_accent' => 'CHALLENGE'];
    $featuredJoined = $featured && in_array($featured->id, $joinedChallengeIds ?? [], true);
    $featuredCanJoin = $featured && $featured->isJoinOpen() && ! $featuredJoined;

    $totalParticipants = (int) ($homeStats['total_participants'] ?? 0);
    $activeCount = (int) ($homeStats['active_count'] ?? 0);
    $totalPrizePool = (int) ($homeStats['total_prize_pool'] ?? 0);
    $totalDistanceKm = (float) ($homeStats['total_distance_km'] ?? 0);
    $homeSponsors = $homeStats['sponsors'] ?? collect();
    $homeAvatars = $homeStats['avatars'] ?? [];
    $homeHighlights = $homeStats['highlights'] ?? [];

    $proofMetrics = [
        ['value' => number_format($totalParticipants), 'label' => 'pelari bergabung'],
        ['value' => number_format($activeCount), 'label' => 'challenge aktif'],
        [
            'value' => $totalPrizePool > 0
                ? 'Rp'.number_format($totalPrizePool, 0, ',', '.')
                : number_format((int) round($totalDistanceKm)).' KM',
            'label' => $totalPrizePool > 0 ? 'pool hadiah aktif' : 'total jarak tercatat',
        ],
    ];

    $contactWa = $featuredLanding['contact_whatsapp'] ?: 'https://wa.me/6281234567890';
    $homeBenefits = \App\Models\Challenge::defaultLandingData()['benefits'] ?? [];

    $ctaCountdownIso = null;
    $ctaCountdownNote = null;
    if ($featured) {
        if ($featured->effective_status === 'upcoming' && $featured->start_date) {
            $ctaCountdownIso = $featured->start_date->toIso8601String();
            $ctaCountdownNote = 'Menuju start '.$featured->title.' ('.$featured->start_date->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB).';
        } elseif ($featured->effective_status === 'active' && $featured->end_date) {
            $ctaCountdownIso = $featured->end_date->toIso8601String();
            $ctaCountdownNote = 'Batas akhir pendaftaran & verifikasi '.$featured->title.' ('.$featured->end_date->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB).';
        }
    }
@endphp

@section('title', 'Challenge Lari Malang | RuangLari')
@section('meta_title', 'Challenge Lari Malang | RuangLari')
@section('meta_description', 'Ikuti challenge lari komunitas RuangLari di Malang: target jarak, streak harian, dan clue hunt terverifikasi Strava dengan deposit komitmen 100% refundable.')
@if($featuredCover)
    @section('og_image', $featuredCover)
@endif

@section('nav_links')
    <a href="#featured">Unggulan</a>
    <a href="#discover">Jelajahi</a>
    <a href="#why-join">Manfaat</a>
    <a href="#sponsor-cta">Sponsor</a>
@endsection

@section('nav_cta')
    @if($featured)
        <a class="ch-btn ch-btn-primary ch-nav-cta" href="{{ route('challenges.show', $featured->slug) }}">
            {{ $featuredCanJoin ? 'Join Unggulan' : 'Lihat Unggulan' }} <span class="ch-btn-arrow">&nearr;</span>
        </a>
    @else
        <a class="ch-btn ch-btn-primary ch-nav-cta" href="#discover">
            Jelajahi Challenge <span class="ch-btn-arrow">&darr;</span>
        </a>
    @endif
@endsection

@section('content')
    <!-- SECTION 1: EDITORIAL FULL-BLEED FEATURED CHALLENGE HERO -->
    <section class="ch-hero" id="featured">
        <div class="ch-hero-bg" aria-hidden="true">
            @if($featuredCover)
                <img src="{{ $featuredCover }}" alt="Cover {{ $featured->title }}" fetchpriority="high">
            @endif
        </div>
        <div class="ch-hero-orbit" aria-hidden="true"></div>

        <div class="ch-container">
            <div class="ch-hero-content">
                <div class="ch-hero-meta">
                    @if($featured)
                        <span class="ch-hero-status">{{ $featured->status_label }}</span>
                        <span>{{ $featured->is_featured ? 'Challenge Unggulan' : $featuredLanding['hero_kicker'] }}</span>
                        <span>&middot;</span>
                        <span class="font-mono">{{ $featured->type_short_label }} {{ $featured->target_label }}</span>
                        <span>&middot;</span>
                        <span class="font-mono">{{ $featured->start_date?->timezone('Asia/Jakarta')->format('d M') }} &ndash; {{ $featured->end_date?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                    @else
                        <span class="ch-hero-status">Komunitas Malang</span>
                        <span>RuangLari Running Challenge</span>
                    @endif
                </div>

                <h1>
                    {{ $featuredHeadline['line1'] }}
                    <span class="line-two">
                        @if($featuredHeadline['line2_prefix'] !== '')
                            {{ $featuredHeadline['line2_prefix'] }}
                        @endif
                        <em>{{ $featuredHeadline['line2_accent'] }}</em>
                    </span>
                </h1>

                <p class="ch-hero-copy">
                    @if($featured)
                        {{ $featured->tagline ?: $featuredLanding['overview_summary'] }}
                    @else
                        Target jarak, streak harian, hingga clue hunt di Malang. Terhubung otomatis ke Strava dengan deposit komitmen yang kembali 100% saat target tuntas.
                    @endif
                </p>

                <div class="ch-hero-actions">
                    @if($featured)
                        @if($featuredCanJoin)
                            <a class="ch-btn ch-btn-hero-primary" href="{{ route('challenges.show', ['slug' => $featured->slug, 'open_join' => 1]) }}">
                                Join Challenge Unggulan <span class="ch-btn-arrow">&nearr;</span>
                            </a>
                            <a class="ch-btn ch-btn-hero-ghost" href="{{ route('challenges.show', $featured->slug) }}">
                                Lihat Detail
                            </a>
                        @else
                            <a class="ch-btn ch-btn-hero-primary" href="{{ route('challenges.show', $featured->slug) }}">
                                {{ $featuredJoined ? 'Lihat Progress Saya' : 'Lihat Detail Challenge' }} <span class="ch-btn-arrow">&nearr;</span>
                            </a>
                        @endif
                        <a class="ch-btn ch-btn-hero-ghost" href="#discover">
                            Semua Challenge <span class="ch-btn-arrow">&darr;</span>
                        </a>
                    @else
                        <a class="ch-btn ch-btn-hero-primary" href="https://instagram.com/ruanglari" target="_blank" rel="noopener noreferrer">
                            Ikuti @ruanglari <span class="ch-btn-arrow">&nearr;</span>
                        </a>
                        @if(auth()->user()?->isAdmin())
                            <a class="ch-btn ch-btn-hero-ghost" href="{{ route('admin.challenges.create') }}">
                                Buat Challenge Baru
                            </a>
                        @endif
                    @endif
                </div>

                <div class="ch-hero-footnote">
                    @if(! empty($homeAvatars))
                        <div class="ch-avatar-stack" aria-hidden="true">
                            @foreach($homeAvatars as $av)
                                @if(! empty($av['avatar']))
                                    <img src="{{ $av['avatar'] }}" alt="Avatar {{ $av['name'] }}" width="28" height="28">
                                @else
                                    <span>{{ mb_strtoupper(mb_substr($av['name'] ?? 'R', 0, 1)) }}</span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <span>
                        @if($totalParticipants > 0)
                            <strong class="text-white font-mono">{{ number_format($totalParticipants) }}</strong> pelari sudah ikut bergerak di RuangLari Challenge
                        @else
                            Terverifikasi otomatis via Strava &middot; Deposit komitmen 100% refundable
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <!-- Floating Athletic Telemetry Stats -->
        <div class="ch-hero-stat one" aria-label="Total pelari terdaftar">
            <span class="ch-stat-mark" aria-hidden="true"></span>
            <strong data-count="{{ $totalParticipants }}">{{ number_format($totalParticipants) }}</strong>
            <span>Pelari Terdaftar</span>
        </div>
        <div class="ch-hero-stat two" aria-label="Total jarak atau target">
            <span class="ch-stat-mark ch-stat-mark--orange" aria-hidden="true"></span>
            @if($totalDistanceKm > 0)
                <strong data-count="{{ (int) round($totalDistanceKm) }}" data-suffix=" KM">{{ number_format((int) round($totalDistanceKm)) }} KM</strong>
                <span>Total Jarak Tercatat</span>
            @elseif($featured)
                <strong>{{ $featured->target_label }}</strong>
                <span>Target Challenge Unggulan</span>
            @else
                <strong>100%</strong>
                <span>Refundable Deposit</span>
            @endif
        </div>
        <div class="ch-hero-stat three" aria-label="Challenge aktif">
            <span class="ch-stat-mark" aria-hidden="true"></span>
            <strong data-count="{{ $activeCount }}">{{ number_format($activeCount) }}</strong>
            <span>Challenge Aktif</span>
        </div>

        <div class="ch-hero-scroll" aria-hidden="true">
            <span class="ch-scroll-line"></span>
            <span>Scroll untuk jelajahi</span>
        </div>
    </section>

    <!-- SECTION 2: COMMUNITY PROOF & SPONSOR MARQUEE -->
    @include('challenges.sections.proof-bar', [
        'proofLabel' => 'Digerakkan oleh komunitas pelari & sponsor RuangLari',
        'proofMetrics' => $proofMetrics,
        'marqueeSponsors' => $homeSponsors,
        'highlights' => $homeHighlights,
        'sponsorCtaUrl' => $contactWa,
        'showSponsorPlaceholder' => true,
    ])

    <!-- SECTION 3: INTERACTIVE CHALLENGE DISCOVERY (100% AJAX) -->
    <section class="ch-section" id="discover" aria-label="Katalog dan filter challenge">
        <div class="ch-container space-y-8">
            <div class="ch-section-head ch-reveal !mb-0">
                <div>
                    <span class="ch-eyebrow">Kalender &amp; Katalog</span>
                    <h2>Pilih tantangan<br><span class="ch-orange">berikutnya.</span></h2>
                </div>
                <p>Filter berdasarkan target jarak, streak konsistensi, atau clue hunt. Progres lari tercatat otomatis dari Strava dan deposit kembali penuh saat selesai.</p>
            </div>

            <!-- Compact Athletic Filter Toolbar (100% AJAX) -->
            <div class="space-y-3 ch-reveal ch-delay-1">
                <form id="challenge-filter-form" method="GET" action="{{ route('challenges.index') }}" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <input type="hidden" name="type" id="filter-type" value="{{ $filters['type'] }}">
                    <input type="hidden" name="status" id="filter-status" value="{{ $filters['status'] }}">

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center bg-rl-surface border border-rl-border rounded-md p-1" role="group" aria-label="Filter jenis challenge">
                            @foreach(['' => 'Semua', 'distance' => 'Jarak', 'streak' => 'Streak', 'clue_hunt' => 'Clue Hunt'] as $val => $lbl)
                                <button type="button"
                                        data-type-tab="{{ $val }}"
                                        class="type-tab min-h-[36px] px-3 py-1.5 rounded text-xs font-semibold transition-colors duration-150 cursor-pointer {{ $filters['type'] === $val ? 'bg-rl-accent text-rl-accent-fg font-bold' : 'text-rl-secondary hover:text-rl-text' }}">
                                    {{ $lbl }}
                                </button>
                            @endforeach
                        </div>

                        <div class="inline-flex items-center bg-rl-surface border border-rl-border rounded-md p-1" role="group" aria-label="Filter status challenge">
                            @foreach(['' => 'Semua Status', 'active' => 'Aktif', 'finished' => 'Selesai'] as $val => $lbl)
                                <button type="button"
                                        data-status-tab="{{ $val }}"
                                        class="status-tab min-h-[36px] px-3 py-1.5 rounded text-xs font-semibold transition-colors duration-150 cursor-pointer {{ $filters['status'] === $val ? 'bg-rl-surface-2 text-rl-text font-bold' : 'text-rl-muted hover:text-rl-text' }}">
                                    {{ $lbl }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                        <div class="relative flex-1 sm:w-56">
                            <label for="filter-q" class="sr-only">Cari judul challenge</label>
                            <input id="filter-q"
                                   type="search"
                                   name="q"
                                   value="{{ $filters['q'] }}"
                                   autocomplete="off"
                                   placeholder="Cari challenge…"
                                   class="rl-input !min-h-[42px] !bg-rl-surface">
                        </div>

                        <label for="filter-sort" class="sr-only">Urutkan</label>
                        <select id="filter-sort"
                                name="sort"
                                class="rl-input !w-auto !min-h-[42px] !bg-rl-surface !text-xs font-semibold cursor-pointer">
                            <option value="newest" @selected($filters['sort'] === 'newest')>Terbaru</option>
                            <option value="most_participants" @selected($filters['sort'] === 'most_participants')>Terbanyak Peserta</option>
                            <option value="biggest_prize" @selected($filters['sort'] === 'biggest_prize')>Hadiah Terbesar</option>
                        </select>

                        <button type="button"
                                id="toggle-date-filter"
                                aria-expanded="{{ ($filters['date_from'] || $filters['date_to']) ? 'true' : 'false' }}"
                                class="rl-btn rl-btn-secondary !min-h-[42px] !px-3.5 !py-2 !text-xs">
                            Tanggal{{ ($filters['date_from'] || $filters['date_to']) ? ' (Aktif)' : '' }}
                        </button>
                    </div>
                </form>

                <div id="date-filter-panel" class="{{ ($filters['date_from'] || $filters['date_to']) ? '' : 'hidden' }} rl-card p-4 flex flex-wrap items-end gap-3">
                    <div>
                        <label for="filter-date-from" class="block text-xs text-rl-secondary mb-1">Dari Tanggal</label>
                        <input id="filter-date-from" type="date" form="challenge-filter-form" name="date_from" value="{{ $filters['date_from'] }}" class="rl-input !min-h-[40px] !py-1.5 !text-xs font-mono">
                    </div>
                    <div>
                        <label for="filter-date-to" class="block text-xs text-rl-secondary mb-1">Sampai Tanggal</label>
                        <input id="filter-date-to" type="date" form="challenge-filter-form" name="date_to" value="{{ $filters['date_to'] }}" class="rl-input !min-h-[40px] !py-1.5 !text-xs font-mono">
                    </div>
                    <button type="button" id="apply-date-btn" class="ch-btn ch-btn-primary !min-h-[40px] !px-4 !text-xs">
                        Terapkan
                    </button>
                    <button type="button" data-reset-filters class="ch-btn ch-btn-ghost !min-h-[40px] !px-3.5 !text-xs">
                        Reset Semua
                    </button>
                </div>
            </div>

            <!-- Matched Skeleton Loader -->
            <div id="challenge-listing-skeleton" class="hidden space-y-6" aria-live="polite" aria-label="Memuat daftar challenge">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @for($i = 0; $i < 3; $i++)
                        <div class="ch-discovery-card animate-pulse motion-reduce:animate-none">
                            <div class="aspect-[16/10] bg-rl-surface-2"></div>
                            <div class="p-5 space-y-3">
                                <div class="h-3 w-28 bg-rl-surface-2 rounded"></div>
                                <div class="h-5 w-4/5 bg-rl-surface-2 rounded"></div>
                                <div class="grid grid-cols-2 gap-3 pt-3 border-t border-rl-border">
                                    <div class="h-8 bg-rl-surface-2 rounded"></div>
                                    <div class="h-8 bg-rl-surface-2 rounded"></div>
                                </div>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>

            <!-- AJAX Replaceable Content Container -->
            <div id="challenge-listing-content" class="space-y-12">
                @include('challenges.partials.listing-sections')
            </div>
        </div>
    </section>

    <!-- SECTION 4: WHY JOIN RUANGLARI CHALLENGE -->
    @include('challenges.sections.benefits', [
        'benefits' => $homeBenefits,
        'eyebrow' => 'Kenapa ikut RuangLari Challenge',
        'titlePrefix' => 'Bukan cuma',
        'titleAccent' => 'kilometer.',
        'subtitle' => 'Sistem deposit komitmen refundable, sinkronisasi Strava otomatis, dan komunitas lari Malang yang menjaga ritme latihanmu tetap konsisten.',
    ])

    <!-- SECTION 5: FINAL CTA & SPONSOR PARTNERSHIP -->
    <section class="ch-final-cta" id="sponsor-cta" aria-label="Ajakan gabung dan kolaborasi sponsor">
        <div class="ch-container">
            <div class="ch-cta-layout">
                <div class="ch-cta-copy ch-reveal">
                    <span class="ch-eyebrow">Komunitas &amp; Kolaborasi Brand</span>
                    <h2>Mulai lari<br><span class="ch-accent">hari ini.</span></h2>
                    <p>
                        Bergabung dengan ribuan pelari aktif RuangLari Malang. Pilih target challenge yang sesuai levelmu atau hadirkan brand kamu sebagai sponsor resmi di pool hadiah berikutnya.
                    </p>

                    @if($ctaCountdownIso)
                        <div class="ch-countdown" data-ch-countdown="{{ $ctaCountdownIso }}" aria-label="Hitung mundur challenge unggulan">
                            <div><strong data-cd-days>00</strong><span>Hari</span></div>
                            <div><strong data-cd-hours>00</strong><span>Jam</span></div>
                            <div><strong data-cd-minutes>00</strong><span>Menit</span></div>
                            <div><strong data-cd-seconds>00</strong><span>Detik</span></div>
                        </div>
                        <div class="ch-countdown-note">{{ $ctaCountdownNote }}</div>
                    @endif
                </div>

                <div class="ch-action-card ch-reveal ch-delay-1 space-y-5">
                    <div class="space-y-2">
                        <span class="ch-eyebrow">Aksi Cepat</span>
                        <h3 class="rl-heading text-xl text-rl-text">Siap Kunci Target Bulan Ini?</h3>
                        <p class="text-xs text-rl-secondary leading-relaxed">
                            Daftar langsung pakai saldo Dompet RuangLari atau QRIS instan tanpa pindah aplikasi.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-2.5">
                        @if($featured)
                            <a href="{{ route('challenges.show', $featured->slug) }}" class="ch-btn ch-btn-primary flex-1">
                                {{ $featuredCanJoin ? 'Join Challenge Unggulan' : 'Lihat Unggulan' }} <span class="ch-btn-arrow">&nearr;</span>
                            </a>
                        @else
                            <a href="#discover" class="ch-btn ch-btn-primary flex-1">
                                Lihat Katalog Challenge <span class="ch-btn-arrow">&uarr;</span>
                            </a>
                        @endif

                        @auth
                            <a href="{{ route('wallet.index') }}" class="ch-btn ch-btn-ghost">
                                Dompet Saya
                            </a>
                        @else
                            <a href="{{ route('login', ['redirect' => route('challenges.index')]) }}" class="ch-btn ch-btn-ghost">
                                Masuk Akun
                            </a>
                        @endauth
                    </div>

                    <div class="pt-5 border-t border-rl-border space-y-2.5">
                        <div class="text-xs font-bold uppercase tracking-wider text-rl-text">Jadi Sponsor Challenge</div>
                        <p class="text-xs text-rl-secondary leading-relaxed">
                            Brand olahraga, nutrisi, klinik fisioterapi, atau coffee shop lokal bisa masuk slot sponsor utama maupun pool hadiah untuk 14.300+ followers RuangLari Malang.
                        </p>
                        <div class="flex flex-wrap items-center gap-3 pt-1">
                            <a href="{{ $contactWa }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-rl-accent hover:underline">
                                Hubungi Tim Sponsor &rarr;
                            </a>
                            <a href="https://instagram.com/ruanglari" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-rl-secondary hover:text-rl-text">
                                Instagram @ruanglari
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('challenge-filter-form');
    const contentEl = document.getElementById('challenge-listing-content');
    const skeletonEl = document.getElementById('challenge-listing-skeleton');
    const discoverSection = document.getElementById('discover');
    const typeInput = document.getElementById('filter-type');
    const statusInput = document.getElementById('filter-status');
    const searchInput = document.getElementById('filter-q');
    const sortSelect = document.getElementById('filter-sort');
    const dateToggleBtn = document.getElementById('toggle-date-filter');
    const datePanel = document.getElementById('date-filter-panel');
    const dateFromInput = document.getElementById('filter-date-from');
    const dateToInput = document.getElementById('filter-date-to');
    const applyDateBtn = document.getElementById('apply-date-btn');

    if (!form || !contentEl) return;

    let abortCtrl = null;
    let searchTimer = null;

    function buildUrl(customHref) {
        if (customHref) return new URL(customHref, window.location.origin);
        const u = new URL(form.action, window.location.origin);
        const params = new URLSearchParams();
        if (typeInput.value) params.set('type', typeInput.value);
        if (statusInput.value) params.set('status', statusInput.value);
        if (searchInput.value.trim()) params.set('q', searchInput.value.trim());
        if (sortSelect.value && sortSelect.value !== 'newest') params.set('sort', sortSelect.value);
        if (dateFromInput.value) params.set('date_from', dateFromInput.value);
        if (dateToInput.value) params.set('date_to', dateToInput.value);
        u.search = params.toString();
        return u;
    }

    function syncActiveTabStyles() {
        document.querySelectorAll('.type-tab').forEach((btn) => {
            const active = btn.dataset.typeTab === typeInput.value;
            btn.className = 'type-tab min-h-[36px] px-3 py-1.5 rounded text-xs font-semibold transition-colors duration-150 cursor-pointer ' +
                (active ? 'bg-rl-accent text-rl-accent-fg font-bold' : 'text-rl-secondary hover:text-rl-text');
        });
        document.querySelectorAll('.status-tab').forEach((btn) => {
            const active = btn.dataset.statusTab === statusInput.value;
            btn.className = 'status-tab min-h-[36px] px-3 py-1.5 rounded text-xs font-semibold transition-colors duration-150 cursor-pointer ' +
                (active ? 'bg-rl-surface-2 text-rl-text font-bold' : 'text-rl-muted hover:text-rl-text');
        });
        const hasDate = Boolean(dateFromInput.value || dateToInput.value);
        dateToggleBtn.textContent = hasDate ? 'Tanggal (Aktif)' : 'Tanggal';
    }

    async function fetchListing(customHref) {
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        const targetUrl = buildUrl(customHref);
        const fetchUrl = new URL(targetUrl.toString());
        fetchUrl.searchParams.set('partial', '1');

        contentEl.classList.add('hidden');
        skeletonEl.classList.remove('hidden');

        try {
            const res = await fetch(fetchUrl.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal
            });
            const data = await res.json();
            if (res.ok && data.success) {
                contentEl.innerHTML = data.html;
                window.history.replaceState({}, '', targetUrl.pathname + targetUrl.search);
                bindDynamicHandlers();
            }
        } catch (err) {
            if (err.name !== 'AbortError') window.location.href = targetUrl.toString();
        } finally {
            skeletonEl.classList.add('hidden');
            contentEl.classList.remove('hidden');
        }
    }

    function resetAllFilters() {
        typeInput.value = '';
        statusInput.value = '';
        searchInput.value = '';
        sortSelect.value = 'newest';
        dateFromInput.value = '';
        dateToInput.value = '';
        datePanel.classList.add('hidden');
        dateToggleBtn.setAttribute('aria-expanded', 'false');
        syncActiveTabStyles();
        fetchListing();
    }

    function bindDynamicHandlers() {
        contentEl.querySelectorAll('[data-reset-filters]').forEach((btn) => {
            btn.addEventListener('click', resetAllFilters);
        });
        contentEl.querySelectorAll('.challenge-ajax-pagination a').forEach((link) => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                fetchListing(link.href);
                if (discoverSection) {
                    discoverSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    }

    document.querySelectorAll('.type-tab').forEach((btn) => {
        btn.addEventListener('click', () => {
            typeInput.value = btn.dataset.typeTab;
            syncActiveTabStyles();
            fetchListing();
        });
    });

    document.querySelectorAll('.status-tab').forEach((btn) => {
        btn.addEventListener('click', () => {
            statusInput.value = btn.dataset.statusTab;
            syncActiveTabStyles();
            fetchListing();
        });
    });

    sortSelect.addEventListener('change', () => fetchListing());
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => fetchListing(), 280);
    });
    form.addEventListener('submit', (e) => { e.preventDefault(); fetchListing(); });
    dateToggleBtn.addEventListener('click', () => {
        const isHidden = datePanel.classList.toggle('hidden');
        dateToggleBtn.setAttribute('aria-expanded', String(!isHidden));
    });
    applyDateBtn.addEventListener('click', () => { syncActiveTabStyles(); fetchListing(); });
    document.querySelectorAll('[data-reset-filters]').forEach((btn) => btn.addEventListener('click', resetAllFilters));
    bindDynamicHandlers();
})();
</script>
@endpush
