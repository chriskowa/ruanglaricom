@extends('challenges.layout')

@php
    $coverUrl = $challenge->resolved_cover_url;
    $headline = $challenge->split_headline;
    $metaDesc = \Illuminate\Support\Str::limit(trim((string) ($challenge->tagline ?: strip_tags((string) $challenge->description))), 155)
        ?: 'Ikuti '.$challenge->title.' di RuangLari. '.$challenge->type_label.' target '.$challenge->target_label.'.';
    $canJoin = $challenge->isJoinOpen() && ! $myParticipation;
    $depositFormatted = $challenge->deposit_amount > 0 ? 'Rp'.number_format($challenge->deposit_amount, 0, ',', '.') : 'Gratis';
    $contactLink = $landingData['contact_whatsapp'] ?: 'https://wa.me/6281234567890';
    $galleryItems = $landingData['gallery_items'] ?? [];
    $testimonials = $landingData['testimonials'] ?? [];
    $journeySteps = $landingData['journey_steps'] ?? [];
    $avatars = $challengeMetrics['avatars'] ?? [];
    $totalProgress = (float) ($challengeMetrics['total_progress'] ?? 0);
    $progressUnitLabel = match ($challenge->type) {
        \App\Models\Challenge::TYPE_DISTANCE => 'KM',
        \App\Models\Challenge::TYPE_STREAK => 'HARI',
        \App\Models\Challenge::TYPE_CLUE_HUNT => 'CLUE',
        default => 'UNIT',
    };

    $proofMetrics = [
        ['value' => number_format($challenge->participants_count), 'label' => 'pelari terdaftar'],
        ['value' => $challenge->target_label, 'label' => 'target challenge'],
        [
            'value' => $challenge->prize_pool_total > 0
                ? 'Rp'.number_format($challenge->prize_pool_total, 0, ',', '.')
                : ($challengeMetrics['completed_count'] > 0 ? $challengeMetrics['completion_rate'].'%' : $challenge->duration_days.' Hari'),
            'label' => $challenge->prize_pool_total > 0
                ? 'total pool hadiah'
                : ($challengeMetrics['completed_count'] > 0 ? 'tingkat finisher' : 'durasi periode'),
        ],
    ];
@endphp

@section('title', $challenge->title.' | RuangLari Challenge')
@section('meta_title', $challenge->title.' | RuangLari Challenge')
@section('meta_description', $metaDesc)
@if($coverUrl)
    @section('og_image', $coverUrl)
@endif

@section('nav_links')
    <a href="#journey">Alur</a>
    <a href="#rewards">Hadiah</a>
    @if($showLeaderboard)
        <a href="#leaderboard">Leaderboard</a>
    @endif
    @if(! empty($testimonials))
        <a href="#stories">Cerita</a>
    @endif
    <a href="#faq">FAQ</a>
    <a href="{{ route('challenges.index') }}">Semua Challenge</a>
@endsection

@section('nav_cta')
    @if($myParticipation)
        <a class="ch-btn ch-btn-primary ch-nav-cta" href="#runner-progress-section">Progress Saya ({{ $myParticipation->progress_percent }}%)</a>
    @elseif($canJoin)
        @auth
            <button type="button" data-open-join-modal class="ch-btn ch-btn-primary ch-nav-cta">Join Challenge <span class="ch-btn-arrow">&nearr;</span></button>
        @else
            <a class="ch-btn ch-btn-primary ch-nav-cta" href="{{ route('login', ['redirect' => route('challenges.show', ['slug' => $challenge->slug, 'open_join' => 1])]) }}">Join Challenge <span class="ch-btn-arrow">&nearr;</span></a>
        @endauth
    @else
        <a class="ch-btn ch-btn-ghost ch-nav-cta" href="{{ route('challenges.index') }}">Challenge Lain</a>
    @endif
@endsection

@section('content')
    <!-- Live AJAX Toast -->
    <div id="challenge-live-toast-wrap" class="fixed top-20 right-4 z-[1200] max-w-md w-[calc(100%-2rem)] pointer-events-none">
        <div id="challenge-live-toast" aria-live="polite" class="hidden pointer-events-auto rounded-md px-4 py-3 text-sm font-medium border shadow-lg"></div>
    </div>

    <!-- SECTION 1: EDITORIAL FULL-BLEED HERO -->
    <section class="ch-hero" id="top">
        <div class="ch-hero-bg" aria-hidden="true">
            @if($coverUrl)
                <img src="{{ $coverUrl }}" alt="Cover {{ $challenge->title }}" fetchpriority="high">
            @endif
        </div>
        <div class="ch-hero-orbit" aria-hidden="true"></div>

        <div class="ch-container">
            <div class="ch-hero-content">
                <div class="ch-hero-meta">
                    <span class="ch-hero-status">{{ $challenge->status_label }}</span>
                    <span>{{ $landingData['hero_kicker'] }}</span>
                    <span>&middot;</span>
                    <span class="font-mono">{{ $challenge->start_date?->timezone('Asia/Jakarta')->format('d M') }} &ndash; {{ $challenge->end_date?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                </div>

                <h1>
                    {{ $headline['line1'] }}
                    <span class="line-two">
                        @if($headline['line2_prefix'] !== '')
                            {{ $headline['line2_prefix'] }}
                        @endif
                        <em>{{ $headline['line2_accent'] }}</em>
                    </span>
                </h1>

                <p class="ch-hero-copy">
                    {{ $challenge->tagline ?: $landingData['overview_summary'] }}
                </p>

                <div class="ch-hero-actions">
                    @guest
                        <a class="ch-btn ch-btn-hero-primary" href="{{ route('login', ['redirect' => route('challenges.show', ['slug' => $challenge->slug, 'open_join' => 1])]) }}">
                            Login &amp; Join Challenge <span class="ch-btn-arrow">&nearr;</span>
                        </a>
                    @else
                        @if($myParticipation)
                            <a class="ch-btn ch-btn-hero-primary" href="#runner-progress-section">
                                Lihat Progress Saya ({{ $myParticipation->progress_percent }}%) <span class="ch-btn-arrow">&darr;</span>
                            </a>
                        @elseif($canJoin)
                            <button type="button" data-open-join-modal class="ch-btn ch-btn-hero-primary">
                                Join Challenge ({{ $depositFormatted }}) <span class="ch-btn-arrow">&nearr;</span>
                            </button>
                        @else
                            <a class="ch-btn ch-btn-hero-primary" href="#leaderboard">
                                Lihat Hasil Akhir <span class="ch-btn-arrow">&darr;</span>
                            </a>
                        @endif
                    @endguest

                    <button class="ch-btn ch-btn-hero-ghost" id="chOverviewOpen" type="button">
                        <span aria-hidden="true">&#9655;</span> Ringkasan Challenge
                    </button>

                    @if(auth()->user()?->isAdmin())
                        <a class="ch-btn ch-btn-hero-ghost" href="{{ route('admin.challenges.edit', $challenge) }}">
                            Edit (Admin)
                        </a>
                    @endif
                </div>

                <div class="ch-hero-footnote">
                    @if(! empty($avatars))
                        <div class="ch-avatar-stack" aria-hidden="true">
                            @foreach($avatars as $av)
                                @if(! empty($av['avatar']))
                                    <img src="{{ $av['avatar'] }}" alt="">
                                @else
                                    <span>{{ mb_strtoupper(mb_substr($av['name'] ?? 'R', 0, 1)) }}</span>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <span>
                        <strong class="text-white" data-participants-count>{{ number_format($challenge->participants_count) }}</strong> pelari sudah bergabung &middot; Deposit {{ $depositFormatted }}@if($challenge->deposit_amount > 0) (100% refundable)@endif.
                    </span>
                </div>
            </div>
        </div>

        <!-- 3 Floating Telemetry Stat Cards -->
        <div class="ch-hero-stat one">
            <i class="ch-stat-mark"></i>
            <strong data-participants-count data-count="{{ $challenge->participants_count }}">{{ number_format($challenge->participants_count) }}</strong>
            <span>Pelari Terdaftar</span>
        </div>
        <div class="ch-hero-stat two">
            <i class="ch-stat-mark ch-stat-mark--orange"></i>
            <strong>{{ $totalProgress > 0 ? $challenge->formatTargetNumber($totalProgress).' '.$progressUnitLabel : $challenge->target_label }}</strong>
            <span>{{ $totalProgress > 0 ? 'Total Tercatat' : 'Target Challenge' }}</span>
        </div>
        <div class="ch-hero-stat three">
            <i class="ch-stat-mark"></i>
            <strong>{{ $challenge->duration_days }} <small class="text-xs font-semibold text-rl-accent">HARI</small></strong>
            <span>{{ $challenge->type_short_label }}</span>
        </div>

        <div class="ch-hero-scroll"><span class="ch-scroll-line"></span> Gulir ke bawah</div>
    </section>

    @if(session('success'))
        <div class="ch-container pt-6">
            <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-sm text-rl-text">{{ session('success') }}</div>
        </div>
    @endif
    @if(session('error'))
        <div class="ch-container pt-6">
            <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-sm text-rose-100">{{ session('error') }}</div>
        </div>
    @endif

    <!-- SECTION 2: PROOF, SPONSOR MARQUEE & RUNNER HIGHLIGHTS -->
    @include('challenges.sections.proof-bar', [
        'proofLabel' => 'Digerakkan oleh komunitas pelari RuangLari',
        'proofMetrics' => $proofMetrics,
        'marqueeSponsors' => $challenge->sponsors,
        'highlights' => $challengeMetrics['highlights'] ?? [],
        'sponsorCtaUrl' => $contactLink,
        'showSponsorPlaceholder' => true,
    ])

    <!-- SECTION 3: RUNNER WORKSPACE (ONLY WHEN REGISTERED OR AFTER AJAX JOIN) -->
    @include('challenges.sections.runner-workspace')

    <!-- SECTION 4: THE JOURNEY TIMELINE -->
    @if(! empty($journeySteps))
    <section class="ch-section" id="journey">
        <div class="ch-container">
            <div class="ch-section-head ch-reveal">
                <div>
                    <span class="ch-eyebrow">Perjalanan {{ $challenge->duration_days }} hari</span>
                    <h2>Langkah kecil.<br><span class="ch-accent">Momentum besar.</span></h2>
                </div>
                <p>Tidak perlu pace sempurna. Cukup ikuti alur yang jelas, catat progresmu secara konsisten, dan tuntaskan bersama komunitas.</p>
            </div>

            <div class="ch-timeline ch-reveal" id="chTimeline">
                <div class="ch-timeline-track"><div class="ch-timeline-fill"></div></div>
                @foreach($journeySteps as $jIdx => $step)
                    <article class="ch-week ch-reveal ch-delay-{{ min(3, $jIdx) }}">
                        <span class="ch-week-index">{{ $step['index'] ?: sprintf('%02d / FASE %d', $jIdx + 1, $jIdx + 1) }}</span>
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['description'] }}</p>
                        @if(! empty($step['meta']))
                            <div class="ch-week-meta">{{ $step['meta'] }}</div>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- SECTION 5: REWARDS BENTO + PRIZE POOL + SPONSORS -->
    @include('challenges.sections.rewards')

    <!-- SECTION 6: LIVE LEADERBOARD + STANDOUT & MILESTONES -->
    @if($showLeaderboard)
        @include('challenges.sections.leaderboard')
    @endif

    <!-- SECTION 7: MOMENTS PHOTO GALLERY (ONLY IF ADMIN UPLOADED REAL PHOTOS) -->
    @if(! empty($galleryItems))
    <section class="ch-section" id="moments">
        <div class="ch-container">
            <div class="ch-section-head ch-reveal">
                <div>
                    <span class="ch-eyebrow">Lebih dari garis finis</span>
                    <h2>Rute berbeda.<br><span class="ch-accent">Energi yang sama.</span></h2>
                </div>
                <p>Lari pagi, sesi sore, loop kota Malang, hingga finis bersama pelari komunitas RuangLari.</p>
            </div>

            <div class="ch-gallery-grid">
                @foreach(array_slice($galleryItems, 0, 4) as $gIdx => $gItem)
                    @php
                        $gTitle = $gItem['title'] ?? 'Momen RuangLari';
                        $gSubtitle = $gItem['subtitle'] ?? '';
                    @endphp
                    <button type="button"
                            class="ch-gallery-item ch-reveal ch-delay-{{ min(3, $gIdx) }}"
                            data-full="{{ $gItem['resolved_image_url'] }}"
                            aria-label="Perbesar foto {{ $gTitle }}">
                        <img src="{{ $gItem['resolved_image_url'] }}" alt="{{ $gTitle }}" loading="lazy">
                        <span class="ch-gallery-caption">
                            <span>{{ $gTitle }}@if($gSubtitle !== '')<small>{{ $gSubtitle }}</small>@endif</span>
                            <span aria-hidden="true">&nearr;</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <!-- SECTION 8: WHY JOIN (4 BENEFIT CARDS) -->
    @include('challenges.sections.benefits', [
        'benefits' => $landingData['benefits'] ?? [],
    ])

    <!-- SECTION 9: RUNNER TESTIMONIALS CAROUSEL (ONLY IF ADMIN ADDED REAL STORIES) -->
    @if(! empty($testimonials))
    <section class="ch-section" id="stories">
        <div class="ch-container">
            <div class="ch-section-head ch-reveal">
                <div>
                    <span class="ch-eyebrow">Catatan dari lintasan</span>
                    <h2>Terasa berbeda<br>saat kamu <span class="ch-accent">memulai.</span></h2>
                </div>
                <p>Cerita nyata pelari RuangLari yang menemukan lebih dari sekadar angka kilometer.</p>
            </div>

            @php
                $firstQuote = $testimonials[0];
            @endphp
            <div class="ch-testimonial-shell ch-reveal" id="chQuoteShell" data-quotes='@json($testimonials)'>
                <div class="ch-quote-mark" aria-hidden="true">&ldquo;</div>
                <div id="chQuoteContent" aria-live="polite">
                    <p class="ch-quote-text">{{ $firstQuote['quote'] }}</p>
                    <div class="ch-quote-person">
                        @if(! empty($firstQuote['resolved_avatar_url']))
                            <img src="{{ $firstQuote['resolved_avatar_url'] }}" alt="Foto {{ $firstQuote['name'] }}">
                        @else
                            <span class="ch-avatar-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($firstQuote['name'] ?? 'R', 0, 1)) }}</span>
                        @endif
                        <div>
                            <strong>{{ $firstQuote['name'] }}</strong>
                            <span>{{ $firstQuote['meta'] ?? '' }}</span>
                        </div>
                    </div>
                </div>
                @if(count($testimonials) > 1)
                    <div class="ch-quote-controls">
                        <button class="ch-quote-arrow" id="chQuotePrev" type="button" aria-label="Testimoni sebelumnya">&larr;</button>
                        <div class="ch-quote-dots" id="chQuoteDots" aria-label="Pilih testimoni">
                            @foreach($testimonials as $tIdx => $t)
                                <button type="button" class="{{ $tIdx === 0 ? 'active' : '' }}" aria-label="Testimoni {{ $tIdx + 1 }}"></button>
                            @endforeach
                        </div>
                        <button class="ch-quote-arrow" id="chQuoteNext" type="button" aria-label="Testimoni berikutnya">&rarr;</button>
                    </div>
                @endif
            </div>
        </div>
    </section>
    @endif

    <!-- SECTION 10: RULES, DEPOSIT TRANSPARENCY & FAQ ACCORDION -->
    @include('challenges.sections.faq-and-rules')

    <!-- SECTION 11: FINAL CTA + COUNTDOWN + LIVE ACTION CARD -->
    @include('challenges.sections.final-cta')
@endsection

@section('modals')
    <!-- Overview Modal -->
    <div class="ch-modal-backdrop" id="chOverviewModal" role="dialog" aria-modal="true" aria-labelledby="chOverviewTitle" aria-hidden="true">
        <div class="ch-overview-panel">
            <button class="ch-overview-close" id="chOverviewClose" type="button" aria-label="Tutup ringkasan">&times;</button>
            <div class="ch-overview-visual">
                @if($coverUrl)
                    <img src="{{ $coverUrl }}" alt="{{ $challenge->title }}" loading="lazy">
                @endif
                @if(! empty($landingData['overview_video_url']))
                    <a href="{{ $landingData['overview_video_url'] }}" target="_blank" rel="noopener noreferrer" class="absolute inset-0 z-10 flex items-center justify-center" aria-label="Tonton video teaser">
                        <span class="w-16 h-16 rounded-full border border-white/70 bg-black/50 text-white grid place-items-center text-xl pl-1">&#9655;</span>
                    </a>
                @endif
                <div class="absolute z-10 bottom-5 left-6 text-xs font-mono font-bold uppercase tracking-widest text-white">
                    {{ $challenge->duration_days }} Hari &middot; {{ $challenge->target_label }}
                </div>
            </div>
            <div class="p-7 sm:p-9 self-center space-y-4">
                <span class="ch-eyebrow">Ringkasan Challenge</span>
                <h3 id="chOverviewTitle" class="rl-heading text-2xl sm:text-3xl text-rl-text">{{ $challenge->title }}</h3>
                <p class="text-sm text-rl-secondary leading-relaxed">{{ $landingData['overview_summary'] }}</p>
                <div class="grid grid-cols-2 gap-2.5 text-xs pt-2">
                    <div class="rl-panel p-3">
                        <span class="text-rl-muted block">Target</span>
                        <strong class="font-mono text-rl-text">{{ $challenge->target_label }}</strong>
                    </div>
                    <div class="rl-panel p-3">
                        <span class="text-rl-muted block">Deposit</span>
                        <strong class="font-mono text-rl-accent">{{ $depositFormatted }}</strong>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2.5 pt-2">
                    <a class="ch-btn ch-btn-primary" href="#journey" id="chOverviewExplore">Lihat Alur Challenge <span class="ch-btn-arrow">&nearr;</span></a>
                    @if($canJoin && auth()->check())
                        <button type="button" data-open-join-modal class="ch-btn ch-btn-ghost">Langsung Join</button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- All Participants Paginated Modal -->
    <div id="all-participants-modal" role="dialog" aria-modal="true" aria-labelledby="all-participants-title" class="hidden fixed inset-0 z-[1950] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/85">
        <div class="w-full sm:max-w-2xl rl-card rounded-t-lg sm:rounded-lg overflow-hidden max-h-[88vh] flex flex-col">
            <div class="px-6 py-4 border-b border-rl-border flex items-center justify-between gap-3">
                <h2 id="all-participants-title" class="rl-heading text-lg text-rl-text">Semua Peserta Challenge</h2>
                <button type="button" id="close-all-participants-btn" aria-label="Tutup daftar peserta" class="w-9 h-9 inline-flex items-center justify-center rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover text-rl-text font-bold cursor-pointer">&times;</button>
            </div>
            <div id="all-participants-body" class="flex-1 overflow-y-auto divide-y divide-rl-border"></div>
            <div id="all-participants-footer" class="px-6 py-3 border-t border-rl-border flex items-center justify-between text-xs text-rl-secondary"></div>
        </div>
    </div>

    @auth
        @if($canJoin)
            @include('challenges.partials.join-modal')
        @endif
    @endauth
@endsection

@push('scripts')
<script>
(function () {
    const csrfToken = '{{ csrf_token() }}';
    const joinUrl = '{{ route("challenges.join", $challenge->slug) }}';
    const qrisDepositUrl = '{{ route("challenges.qris-deposit", $challenge->slug) }}';
    const syncUrl = '{{ route("challenges.sync-progress", $challenge->slug) }}';
    const clueUrl = '{{ route("challenges.clues.store", $challenge->slug) }}';
    const participantsUrl = '{{ route("challenges.participants", $challenge->slug) }}';

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function formatRupiah(num) {
        return 'Rp' + Number(num || 0).toLocaleString('id-ID');
    }

    function showPageToast(msg, isError) {
        const el = document.getElementById('challenge-live-toast');
        if (!el) return;
        el.textContent = msg;
        el.className = 'pointer-events-auto rounded-md px-4 py-3 text-sm font-medium border shadow-lg ' + (isError
            ? 'bg-rose-950 border-rose-800 text-rose-100'
            : 'bg-rl-surface border-rl-accent text-rl-text');
        el.classList.remove('hidden');
        setTimeout(() => el.classList.add('hidden'), 6500);
    }

    function applyJoinedUI(payload) {
        const p = payload.participant || {};
        if (typeof payload.participants_count !== 'undefined') {
            document.querySelectorAll('[data-participants-count]').forEach((el) => {
                el.textContent = Number(payload.participants_count).toLocaleString('id-ID');
            });
        }

        const progressSection = document.getElementById('runner-progress-section');
        if (progressSection) progressSection.classList.remove('hidden');
        updateProgressDOM(p);

        const railState = document.getElementById('action-rail-state');
        if (railState) {
            railState.innerHTML =
                '<div class="rl-panel p-4 space-y-2 text-xs">' +
                    '<div class="flex items-center justify-between"><span class="text-rl-secondary">Status Kamu</span><span id="rail-status-label" class="font-bold text-rl-accent">Terdaftar</span></div>' +
                    '<div class="flex items-center justify-between"><span class="text-rl-secondary">Progress</span><span id="rail-progress-label" class="font-mono font-bold text-rl-text tabular-nums">' + escapeHtml(p.formatted_progress || '0') + '</span></div>' +
                '</div>' +
                '<a href="#runner-progress-section" class="ch-btn ch-btn-ghost w-full">Kelola Progress &amp; Aktivitas Saya</a>';
        }

        showPageToast(payload.message || 'Kamu berhasil terdaftar pada challenge ini.', false);
    }

    function updateProgressDOM(p) {
        const lbl = document.getElementById('runner-progress-label');
        const pct = document.getElementById('runner-progress-pct');
        const bar = document.getElementById('runner-progress-bar');
        const chip = document.getElementById('runner-status-chip');
        const railProg = document.getElementById('rail-progress-label');
        const railSt = document.getElementById('rail-status-label');

        if (lbl && p.formatted_progress) lbl.textContent = p.formatted_progress;
        if (pct && typeof p.progress_percent !== 'undefined') pct.textContent = p.progress_percent + '%';
        if (bar && typeof p.progress_percent !== 'undefined') bar.style.width = p.progress_percent + '%';
        if (railProg && p.formatted_progress) railProg.textContent = p.formatted_progress;

        if (chip && p.status) {
            if (p.status === 'completed') {
                chip.textContent = 'Selesai Terverifikasi';
                chip.className = 'px-3 py-1 rounded text-xs font-bold bg-rl-accent text-rl-accent-fg';
                if (railSt) railSt.textContent = 'Selesai Terverifikasi';
            } else if (p.status === 'disqualified') {
                chip.textContent = 'Diskualifikasi';
                chip.className = 'px-3 py-1 rounded text-xs font-bold bg-rose-900 text-rose-100';
                if (railSt) railSt.textContent = 'Diskualifikasi';
            } else {
                chip.textContent = 'Terdaftar';
                chip.className = 'px-3 py-1 rounded text-xs font-bold bg-rl-surface-2 text-rl-text border border-rl-border';
            }
        }
    }

    // AJAX Join Modal + Direct Midtrans QRIS Flow
    const joinModal = document.getElementById('challenge-join-modal');
    const stepConfirm = document.getElementById('join-step-confirm');
    const stepQris = document.getElementById('join-step-qris');
    const stepSuccess = document.getElementById('join-step-success');
    const agreeCheckbox = document.getElementById('agree_terms_checkbox');
    const joinErrorEl = document.getElementById('join-modal-error');
    const walletJoinBtn = document.getElementById('join-wallet-btn');
    const qrisJoinBtn = document.getElementById('join-qris-btn');
    const qrisErrorBox = document.getElementById('qris-error-box');
    const qrisStatusText = document.getElementById('qris-status-text');
    const qrisSpinner = document.getElementById('qris-spinner');
    const qrisImgWrap = document.getElementById('qris-image-container');
    const qrisSnapWrap = document.getElementById('qris-snap-container');
    const qrisImg = document.getElementById('qris-qr-img');
    const qrisDownload = document.getElementById('qris-download-link');
    const qrisOrderEl = document.getElementById('qris-order-id');
    const qrisAmtEl = document.getElementById('qris-amount-display');
    const qrisExpiryEl = document.getElementById('qris-expiry-label');
    const qrisBackBtn = document.getElementById('qris-back-btn');
    const qrisCheckNowBtn = document.getElementById('qris-check-now-btn');
    const qrisOpenSnapBtn = document.getElementById('qris-open-snap-btn');

    let qrisPollTimer = null;
    let activeStatusUrl = null;
    let activeSnapToken = null;
    let activeSnapJsUrl = null;
    let activeClientKey = null;

    function stopQrisPolling() {
        if (qrisPollTimer) { clearInterval(qrisPollTimer); qrisPollTimer = null; }
    }

    function showJoinStep(step) {
        if (!stepConfirm) return;
        stepConfirm.classList.toggle('hidden', step !== 'confirm');
        stepQris.classList.toggle('hidden', step !== 'qris');
        stepSuccess.classList.toggle('hidden', step !== 'success');
    }

    function openJoinModal() {
        if (!joinModal) return;
        const ov = document.getElementById('chOverviewModal');
        if (ov?.classList.contains('open')) {
            ov.classList.remove('open');
            ov.setAttribute('aria-hidden', 'true');
        }
        joinModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeJoinModal() {
        if (!joinModal) return;
        stopQrisPolling();
        joinModal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-open-join-modal]').forEach((btn) => btn.addEventListener('click', openJoinModal));
    document.querySelectorAll('[data-close-join-modal]').forEach((btn) => btn.addEventListener('click', closeJoinModal));
    if (joinModal) {
        joinModal.addEventListener('click', (e) => { if (e.target === joinModal) closeJoinModal(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !joinModal.classList.contains('hidden')) closeJoinModal(); });
    }

    function requireTermsChecked() {
        joinErrorEl.classList.add('hidden');
        if (!agreeCheckbox || !agreeCheckbox.checked) {
            joinErrorEl.textContent = 'Centang persetujuan syarat & ketentuan terlebih dahulu.';
            joinErrorEl.classList.remove('hidden');
            agreeCheckbox?.focus();
            return false;
        }
        return true;
    }

    if (walletJoinBtn) {
        walletJoinBtn.addEventListener('click', async () => {
            if (!requireTermsChecked()) return;
            const origText = walletJoinBtn.textContent;
            walletJoinBtn.disabled = true;
            walletJoinBtn.textContent = 'Memproses pendaftaran…';
            try {
                const res = await fetch(joinUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ agree_terms: 1 })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    document.getElementById('join-success-msg').textContent = data.message || 'Kamu berhasil terdaftar.';
                    showJoinStep('success');
                    applyJoinedUI(data);
                    return;
                }
                if (data.code === 'insufficient_balance' && data.can_qris) {
                    await startQrisPaymentFlow();
                    return;
                }
                joinErrorEl.textContent = data.message || 'Pendaftaran gagal.';
                joinErrorEl.classList.remove('hidden');
            } catch (err) {
                joinErrorEl.textContent = 'Koneksi bermasalah. Silakan coba lagi.';
                joinErrorEl.classList.remove('hidden');
            } finally {
                walletJoinBtn.disabled = false;
                walletJoinBtn.textContent = origText;
            }
        });
    }

    function loadSnapScript(src, clientKey, callback) {
        if (window.snap) { callback(); return; }
        const script = document.createElement('script');
        script.src = src;
        if (clientKey) script.setAttribute('data-client-key', clientKey);
        script.onload = callback;
        document.head.appendChild(script);
    }

    function launchSnapPopup() {
        if (!activeSnapToken) return;
        loadSnapScript(activeSnapJsUrl, activeClientKey, () => {
            if (!window.snap) return;
            window.snap.pay(activeSnapToken, {
                onSuccess: () => pollQrisStatusOnce(),
                onPending: () => startQrisPolling(),
                onError: () => {
                    qrisErrorBox.textContent = 'Pembayaran dibatalkan atau gagal. Silakan coba lagi.';
                    qrisErrorBox.classList.remove('hidden');
                }
            });
        });
    }

    async function pollQrisStatusOnce() {
        if (!activeStatusUrl) return;
        try {
            const res = await fetch(activeStatusUrl, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (data.status === 'joined') {
                stopQrisPolling();
                document.getElementById('join-success-msg').textContent = data.message || 'Pembayaran QRIS terverifikasi dan kamu langsung terdaftar!';
                showJoinStep('success');
                applyJoinedUI(data);
                return;
            }
            if (data.status === 'expired' || data.status === 'paid_but_join_failed') {
                stopQrisPolling();
                qrisSpinner.classList.add('hidden');
                qrisErrorBox.textContent = data.message || 'Pembayaran QRIS berakhir.';
                qrisErrorBox.classList.remove('hidden');
                return;
            }
            qrisStatusText.textContent = data.message || 'Menunggu pembayaran QRIS…';
        } catch (e) {}
    }

    function startQrisPolling() {
        stopQrisPolling();
        qrisSpinner.classList.remove('hidden');
        qrisPollTimer = setInterval(pollQrisStatusOnce, 3000);
    }

    async function startQrisPaymentFlow() {
        if (!requireTermsChecked()) return;
        const triggerBtn = qrisJoinBtn || walletJoinBtn;
        const origText = triggerBtn ? triggerBtn.textContent : '';
        if (triggerBtn) { triggerBtn.disabled = true; triggerBtn.textContent = 'Membuat kode QRIS…'; }
        qrisErrorBox.classList.add('hidden');

        try {
            const res = await fetch(qrisDepositUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ agree_terms: 1 })
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                joinErrorEl.textContent = data.message || 'Gagal membuat pembayaran QRIS.';
                joinErrorEl.classList.remove('hidden');
                return;
            }
            if (data.status === 'joined') {
                document.getElementById('join-success-msg').textContent = data.message || 'Kamu berhasil terdaftar!';
                showJoinStep('success');
                applyJoinedUI(data);
                return;
            }

            activeStatusUrl = data.status_url;
            qrisAmtEl.textContent = formatRupiah(data.amount);
            qrisOrderEl.textContent = data.order_id || '-';
            qrisExpiryEl.textContent = data.expiry_time ? ('Berlaku sampai ' + data.expiry_time) : 'Berlaku 30 menit';

            if (data.channel === 'qris' && (data.qr_url || data.qr_string)) {
                const qrSrc = data.qr_url || ('https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=' + encodeURIComponent(data.qr_string));
                qrisImg.src = qrSrc;
                qrisImgWrap.classList.remove('hidden');
                qrisSnapWrap.classList.add('hidden');
                qrisDownload.href = qrSrc;
                qrisDownload.classList.remove('hidden');
                showJoinStep('qris');
                startQrisPolling();
            } else if (data.channel === 'snap' && data.snap_token) {
                activeSnapToken = data.snap_token;
                activeSnapJsUrl = data.snap_js_url;
                activeClientKey = data.client_key;
                qrisImgWrap.classList.add('hidden');
                qrisSnapWrap.classList.remove('hidden');
                qrisDownload.classList.add('hidden');
                showJoinStep('qris');
                launchSnapPopup();
                startQrisPolling();
            } else {
                joinErrorEl.textContent = 'Metode QRIS tidak tersedia saat ini.';
                joinErrorEl.classList.remove('hidden');
            }
        } catch (err) {
            joinErrorEl.textContent = 'Gagal menghubungi gateway pembayaran. Silakan coba lagi.';
            joinErrorEl.classList.remove('hidden');
        } finally {
            if (triggerBtn) { triggerBtn.disabled = false; triggerBtn.textContent = origText; }
        }
    }

    if (qrisJoinBtn) qrisJoinBtn.addEventListener('click', startQrisPaymentFlow);
    qrisBackBtn?.addEventListener('click', () => { stopQrisPolling(); showJoinStep('confirm'); });
    qrisCheckNowBtn?.addEventListener('click', async () => {
        qrisCheckNowBtn.disabled = true;
        qrisCheckNowBtn.textContent = 'Mengecek…';
        await pollQrisStatusOnce();
        qrisCheckNowBtn.disabled = false;
        qrisCheckNowBtn.textContent = 'Saya Sudah Bayar';
    });
    qrisOpenSnapBtn?.addEventListener('click', launchSnapPopup);

    @if(! empty($openJoinModal) && $canJoin)
        openJoinModal();
    @endif

    // AJAX Strava Progress Sync
    const syncBtn = document.getElementById('btn-sync-strava');
    const syncFb = document.getElementById('sync-strava-feedback');
    const activitiesList = document.getElementById('runner-activities-list');

    if (syncBtn) {
        syncBtn.addEventListener('click', async () => {
            const orig = syncBtn.textContent;
            syncBtn.disabled = true;
            syncBtn.textContent = 'Menyinkronkan…';
            syncFb.classList.add('hidden');

            try {
                const res = await fetch(syncUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken } });
                const data = await res.json();
                if (res.ok && data.success) {
                    if (data.participant) updateProgressDOM(data.participant);
                    if (Array.isArray(data.activities) && activitiesList) {
                        activitiesList.innerHTML = data.activities.length === 0
                            ? '<div class="px-4 py-5 text-center text-xs text-rl-muted">Belum ada aktivitas lari Strava yang tercatat pada periode challenge ini.</div>'
                            : data.activities.map((a) =>
                                '<div class="px-4 py-3 flex items-center justify-between gap-3 text-xs">' +
                                    '<div class="min-w-0"><div class="font-semibold text-rl-text truncate">' + escapeHtml(a.name) + '</div><div class="text-rl-muted font-mono tabular-nums mt-0.5">' + escapeHtml(a.date_label) + '</div></div>' +
                                    '<div class="text-right font-mono tabular-nums shrink-0"><div class="font-bold text-rl-text">' + escapeHtml(a.distance_km) + ' km</div><div class="text-rl-muted">' + escapeHtml(a.duration_label) + '</div></div>' +
                                '</div>'
                            ).join('');
                    }
                    syncFb.textContent = data.message || 'Progress diperbarui.';
                    syncFb.className = 'text-xs px-3.5 py-2.5 rounded-md border bg-rl-surface border-rl-accent text-rl-text';
                    syncFb.classList.remove('hidden');
                } else {
                    syncFb.textContent = data.message || 'Gagal menyinkronkan Strava.';
                    syncFb.className = 'text-xs px-3.5 py-2.5 rounded-md border bg-rose-950 border-rose-800 text-rose-100';
                    syncFb.classList.remove('hidden');
                }
            } catch (e) {
                syncFb.textContent = 'Gagal terhubung ke server saat sinkronisasi.';
                syncFb.className = 'text-xs px-3.5 py-2.5 rounded-md border bg-rose-950 border-rose-800 text-rose-100';
                syncFb.classList.remove('hidden');
            } finally {
                syncBtn.disabled = false;
                syncBtn.textContent = orig;
            }
        });
    }

    // Clue Hunt Dropzone Submission
    const clueDz = document.getElementById('clue-dropzone');
    const clueFileInput = document.getElementById('clue-photo-input');
    const cluePrevWrap = document.getElementById('clue-preview-wrap');
    const cluePrevImg = document.getElementById('clue-preview-img');
    const clueFileName = document.getElementById('clue-file-name');
    const clueEmptyWrap = document.getElementById('clue-empty-wrap');
    const clueForm = document.getElementById('clue-submit-form');
    const clueFb = document.getElementById('clue-form-feedback');
    const clueBtn = document.getElementById('clue-submit-btn');
    const clueList = document.getElementById('clue-submissions-list');

    function previewClueFile(file) {
        if (!file || !file.type.startsWith('image/')) return;
        cluePrevImg.src = URL.createObjectURL(file);
        clueFileName.textContent = file.name;
        cluePrevWrap.classList.remove('hidden');
        clueEmptyWrap.classList.add('hidden');
    }

    if (clueDz && clueFileInput) {
        clueDz.addEventListener('click', () => clueFileInput.click());
        clueFileInput.addEventListener('change', () => { if (clueFileInput.files?.[0]) previewClueFile(clueFileInput.files[0]); });
        ['dragenter', 'dragover'].forEach((ev) => clueDz.addEventListener(ev, (e) => { e.preventDefault(); clueDz.classList.add('is-dragover'); }));
        ['dragleave', 'drop'].forEach((ev) => clueDz.addEventListener(ev, (e) => { e.preventDefault(); clueDz.classList.remove('is-dragover'); }));
        clueDz.addEventListener('drop', (e) => {
            const file = e.dataTransfer?.files?.[0];
            if (file) {
                const dt = new DataTransfer();
                dt.items.add(file);
                clueFileInput.files = dt.files;
                previewClueFile(file);
            }
        });
    }

    if (clueForm) {
        clueForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            clueFb.classList.add('hidden');
            if (!clueFileInput?.files?.length) {
                clueFb.textContent = 'Pilih foto bukti clue terlebih dahulu.';
                clueFb.className = 'text-xs px-3 py-2 rounded-md border bg-rose-950 border-rose-800 text-rose-100';
                clueFb.classList.remove('hidden');
                return;
            }
            const orig = clueBtn.textContent;
            clueBtn.disabled = true;
            clueBtn.textContent = 'Mengunggah bukti…';

            try {
                const fd = new FormData(clueForm);
                const res = await fetch(clueUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }, body: fd });
                const data = await res.json();
                if (res.ok && data.success) {
                    clueFb.textContent = data.message;
                    clueFb.className = 'text-xs px-3 py-2 rounded-md border bg-rl-surface border-rl-accent text-rl-text';
                    clueFb.classList.remove('hidden');
                    if (data.submission && clueList) {
                        const s = data.submission;
                        const row = document.createElement('div');
                        row.className = 'rl-panel px-4 py-3 flex items-center justify-between gap-3 text-xs';
                        row.innerHTML =
                            '<div class="flex items-center gap-3 min-w-0">' +
                                (s.photo_url ? '<img src="' + escapeHtml(s.photo_url) + '" alt="Bukti Clue" width="40" height="40" class="w-10 h-10 object-cover rounded border border-rl-border shrink-0">' : '') +
                                '<div class="min-w-0"><div class="font-semibold text-rl-text">Clue #' + s.clue_index + '</div><div class="text-rl-muted font-mono tabular-nums">' + escapeHtml(s.submitted_at) + '</div></div>' +
                            '</div>' +
                            '<span class="px-2 py-0.5 rounded font-semibold shrink-0 bg-rl-surface border border-rl-border text-rl-secondary">Menunggu</span>';
                        clueList.prepend(row);
                    }
                    clueForm.reset();
                    cluePrevWrap.classList.add('hidden');
                    clueEmptyWrap.classList.remove('hidden');
                } else {
                    clueFb.textContent = data.message || 'Gagal mengunggah bukti clue.';
                    clueFb.className = 'text-xs px-3 py-2 rounded-md border bg-rose-950 border-rose-800 text-rose-100';
                    clueFb.classList.remove('hidden');
                }
            } catch (err) {
                clueFb.textContent = 'Koneksi gagal saat mengunggah foto.';
                clueFb.className = 'text-xs px-3 py-2 rounded-md border bg-rose-950 border-rose-800 text-rose-100';
                clueFb.classList.remove('hidden');
            } finally {
                clueBtn.disabled = false;
                clueBtn.textContent = orig;
            }
        });
    }

    // All Participants Paginated Modal
    const allModal = document.getElementById('all-participants-modal');
    const openAllBtn = document.getElementById('open-all-participants-btn');
    const closeAllBtn = document.getElementById('close-all-participants-btn');
    const allBody = document.getElementById('all-participants-body');
    const allFooter = document.getElementById('all-participants-footer');

    async function loadParticipantsPage(page) {
        allBody.innerHTML = '<div class="p-6 text-center text-xs text-rl-muted">Memuat peserta…</div>';
        try {
            const res = await fetch(participantsUrl + '?page=' + page, { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            const rows = json.data || [];
            if (!rows.length) {
                allBody.innerHTML = '<div class="p-8 text-center text-xs text-rl-muted">Belum ada peserta terdaftar.</div>';
                allFooter.innerHTML = '';
                return;
            }
            allBody.innerHTML = rows.map((r) => {
                const avatarHtml = r.avatar
                    ? '<img src="' + escapeHtml(r.avatar) + '" alt="Avatar ' + escapeHtml(r.name) + '" width="32" height="32" class="w-8 h-8 rounded-full object-cover bg-rl-surface-2 shrink-0">'
                    : '<div class="w-8 h-8 rounded-full bg-rl-surface-2 border border-rl-border text-rl-text text-xs font-bold inline-flex items-center justify-center shrink-0">' + escapeHtml((r.name || 'R').charAt(0).toUpperCase()) + '</div>';
                return '<div class="px-6 py-3 flex items-center justify-between gap-3 text-xs">' +
                    '<div class="flex items-center gap-3 min-w-0">' +
                        '<span class="font-mono font-bold text-rl-secondary tabular-nums w-8">#' + r.rank + '</span>' +
                        avatarHtml +
                        '<span class="font-semibold text-rl-text truncate">' + escapeHtml(r.name) + '</span>' +
                    '</div>' +
                    '<span class="font-mono font-bold text-rl-text tabular-nums shrink-0">' + escapeHtml(r.result_text) + '</span>' +
                '</div>';
            }).join('');

            const meta = json.meta || {};
            allFooter.innerHTML =
                '<span>Halaman ' + meta.current_page + ' dari ' + meta.last_page + ' (' + meta.total + ' peserta)</span>' +
                '<div class="flex gap-2">' +
                    (meta.current_page > 1 ? '<button type="button" data-p-page="' + (meta.current_page - 1) + '" class="px-3 py-1.5 rounded bg-rl-surface-2 border border-rl-border text-rl-text font-semibold cursor-pointer">Sebelumnya</button>' : '') +
                    (meta.current_page < meta.last_page ? '<button type="button" data-p-page="' + (meta.current_page + 1) + '" class="px-3 py-1.5 rounded bg-rl-surface-2 border border-rl-border text-rl-text font-semibold cursor-pointer">Berikutnya</button>' : '') +
                '</div>';
            allFooter.querySelectorAll('[data-p-page]').forEach((b) => {
                b.addEventListener('click', () => loadParticipantsPage(Number(b.dataset.pPage)));
            });
        } catch (err) {
            allBody.innerHTML = '<div class="p-6 text-center text-xs text-rose-400">Gagal memuat daftar peserta.</div>';
        }
    }

    if (openAllBtn && allModal) {
        openAllBtn.addEventListener('click', () => { allModal.classList.remove('hidden'); loadParticipantsPage(1); });
        closeAllBtn?.addEventListener('click', () => allModal.classList.add('hidden'));
        allModal.addEventListener('click', (e) => { if (e.target === allModal) allModal.classList.add('hidden'); });
    }
})();
</script>
@endpush
