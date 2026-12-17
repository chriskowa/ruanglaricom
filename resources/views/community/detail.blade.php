@extends('layouts.pacerhub', [
    'skipHeavyAssets' => true,
    'skipLoader' => true,
    'supportsLightTheme' => true,
])

@php
    $cityName = $community->city->name ?? 'Indonesia';
    $seoTitle = $community->name . ' — Komunitas Lari ' . $cityName . ' | RuangLari';
    $seoDesc = $community->tagline
        ?: \Illuminate\Support\Str::limit(strip_tags((string) $community->description), 155)
        ?: 'Halaman resmi komunitas lari ' . $community->name . ' di ' . $cityName . '. Lihat jadwal lari harian & mingguan via Run Connect dan gabung lari bersama.';
    $currentUserId = auth()->id();

    $jsonLdGraph = [
        [
            '@type' => 'SportsClub',
            '@id' => route('community.profile', $community->slug) . '#club',
            'name' => $community->name,
            'description' => $seoDesc,
            'url' => route('community.profile', $community->slug),
            'sport' => 'Running',
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $community->office_address ?: $community->home_base,
                'addressLocality' => $cityName,
                'addressCountry' => 'ID',
            ]),
            'sameAs' => array_values(array_filter([
                $community->instagram_link,
                $community->tiktok_link,
                $community->strava_club_url,
            ])),
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Komunitas Lari', 'item' => route('community.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $community->name, 'item' => route('community.profile', $community->slug)],
            ],
        ],
    ];
    if ($community->logo_url) {
        $jsonLdGraph[0]['logo'] = $community->logo_url;
    }
    if ($community->hero_image_url) {
        $jsonLdGraph[0]['image'] = $community->hero_image_url;
    }
    if ($faqs->isNotEmpty()) {
        $jsonLdGraph[] = [
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']],
            ])->all(),
        ];
    }
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => $jsonLdGraph,
    ];
@endphp

@section('title', $seoTitle)
@section('meta_title', $seoTitle)
@section('meta_description', $seoDesc)
@section('canonical_url', route('community.profile', $community->slug))
@if($community->hero_image_url || $community->logo_url)
    @section('meta_image', $community->hero_image_url ?: $community->logo_url)
@endif

@push('styles')
<style>
    /* 5 Community Landing Page Templates */
    .rl-comm-page[data-comm-template="dark"] {
        --rl-bg: #0a0f0d;
        --rl-surface: #121916;
        --rl-surface-2: #19231f;
        --rl-surface-hover: #212e29;
        --rl-border: #26332d;
        --rl-border-strong: #374a41;
        --rl-text: #f8fafc;
        --rl-text-secondary: #cbd5e1;
        --rl-muted: #94a3b8;
    }

    .rl-comm-page[data-comm-template="light"] {
        --rl-bg: #f1f0e9;
        --rl-surface: #fbfcf7;
        --rl-surface-2: #e7e8df;
        --rl-surface-hover: #dcded3;
        --rl-border: #d4d6cc;
        --rl-border-strong: #b8bcb0;
        --rl-text: #101713;
        --rl-text-secondary: #344038;
        --rl-muted: #526057;
    }

    .rl-comm-page[data-comm-template="metal"] {
        --rl-bg: #141619;
        --rl-surface: #1b1f24;
        --rl-surface-2: #232830;
        --rl-surface-hover: #2c333d;
        --rl-border: #343b46;
        --rl-border-strong: #4b5563;
        --rl-text: #f1f5f9;
        --rl-text-secondary: #cbd5e1;
        --rl-muted: #9aa5b4;
    }

    .rl-comm-page[data-comm-template="skena"] {
        --rl-bg: #09090b;
        --rl-surface: #141417;
        --rl-surface-2: #1d1d22;
        --rl-surface-hover: #27272e;
        --rl-border: #32323c;
        --rl-border-strong: #52525b;
        --rl-text: #fafafa;
        --rl-text-secondary: #d4d4d8;
        --rl-muted: #a1a1aa;
    }

    .rl-comm-page[data-comm-template="pink"] {
        --rl-bg: #fdf2f8;
        --rl-surface: #ffffff;
        --rl-surface-2: #fce7f3;
        --rl-surface-hover: #fbcfe8;
        --rl-border: #f5d0fe;
        --rl-border-strong: #e879f9;
        --rl-text: #4a044e;
        --rl-text-secondary: #701a75;
        --rl-muted: #86198f;
    }

    /* Color Theme Accents */
    .rl-comm-page[data-comm-color="lime"],
    .rl-comm-page[data-comm-color="neon"] {
        --rl-accent: #c7ff00;
        --rl-accent-hover: #d4ff33;
        --rl-accent-fg: #0a0f0d;
    }

    .rl-comm-page[data-comm-color="orange"] {
        --rl-accent: #f95716;
        --rl-accent-hover: #ff6e33;
        --rl-accent-fg: #ffffff;
    }

    .rl-comm-page[data-comm-color="red"] {
        --rl-accent: #e11d48;
        --rl-accent-hover: #f43f5e;
        --rl-accent-fg: #ffffff;
    }

    .rl-comm-page[data-comm-color="sky"],
    .rl-comm-page[data-comm-color="blue"] {
        --rl-accent: #0284c7;
        --rl-accent-hover: #0ea5e9;
        --rl-accent-fg: #ffffff;
    }

    .rl-comm-page[data-comm-color="pink"] {
        --rl-accent: #db2777;
        --rl-accent-hover: #ec4899;
        --rl-accent-fg: #ffffff;
    }

    .rl-comm-page[data-comm-color="violet"] {
        --rl-accent: #7c3aed;
        --rl-accent-hover: #8b5cf6;
        --rl-accent-fg: #ffffff;
    }

    .rl-comm-page {
        background-color: var(--rl-bg) !important;
        color: var(--rl-text) !important;
        --rl27-paper: var(--rl-bg);
        --rl27-white: var(--rl-surface);
        --rl27-ink: var(--rl-text);
        --rl27-muted: var(--rl-muted);
        --rl27-line: var(--rl-border);
        --rl27-accent: var(--rl-accent);
        scroll-behavior: smooth;
    }

    .rl-comm-page .rl27-eyebrow {
        color: var(--rl-accent) !important;
    }

    .rl-comm-page section:not(.rl-cd-hero) h2,
    .rl-comm-page section:not(.rl-cd-hero) h3,
    .rl-comm-page section:not(.rl-cd-hero) h4 {
        color: var(--rl-text) !important;
    }

    .rl-comm-page .text-rl-text { color: var(--rl-text) !important; }
    .rl-comm-page .text-rl-secondary { color: var(--rl-text-secondary) !important; }
    .rl-comm-page .text-rl-muted { color: var(--rl-muted) !important; }
    .rl-comm-page .bg-rl-bg { background-color: var(--rl-bg) !important; }
    .rl-comm-page .bg-rl-surface { background-color: var(--rl-surface) !important; }
    .rl-comm-page .bg-rl-surface-2 { background-color: var(--rl-surface-2) !important; }
    .rl-comm-page .border-rl-border { border-color: var(--rl-border) !important; }
    .rl-comm-page .divide-rl-border > :not([hidden]) ~ :not([hidden]) { border-color: var(--rl-border) !important; }
    .rl-comm-page .bg-rl-accent {
        background-color: var(--rl-accent) !important;
        color: var(--rl-accent-fg) !important;
    }
    .rl-comm-page .text-rl-accent { color: var(--rl-accent) !important; }
    .rl-comm-page .text-rl-accent-fg { color: var(--rl-accent-fg) !important; }

    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

    .rl-comm-prose p { margin-bottom: 0.75rem; }
    .rl-comm-prose ul { list-style: disc; padding-left: 1.25rem; margin-bottom: 0.75rem; }
    .rl-comm-prose ol { list-style: decimal; padding-left: 1.25rem; margin-bottom: 0.75rem; }
    .rl-comm-prose a { color: var(--rl-accent); text-decoration: underline; }

    .rl-cd-hero {
        position: relative;
        background-color: var(--rl27-ink, #101713);
        color: #fbfcf7;
        overflow: hidden;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .rl-cd-hero-bg {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center 35%;
        opacity: 0.34;
    }
    .rl-cd-hero-scrim {
        position: absolute;
        inset: 0;
        background: linear-gradient(100deg, rgba(16, 23, 19, 0.96) 0%, rgba(16, 23, 19, 0.85) 55%, rgba(41, 77, 59, 0.58) 100%);
    }
    .rl-cd-avatar {
        width: 72px;
        height: 72px;
        border-radius: 9999px;
        border: 2px solid rgba(255, 255, 255, 0.25);
        object-fit: cover;
        background-color: #18221c;
    }
    details.rl-cd-faq > summary {
        list-style: none;
        cursor: pointer;
    }
    details.rl-cd-faq > summary::-webkit-details-marker {
        display: none;
    }
    details.rl-cd-faq[open] .rl-cd-faq-icon {
        transform: rotate(45deg);
    }
</style>
@endpush

@section('content')
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

@php
    $commTemplate = in_array($community->landing_template, ['light', 'dark', 'metal', 'skena', 'pink'], true)
        ? $community->landing_template
        : 'dark';
    $isDarkTemplate = in_array($commTemplate, ['dark', 'metal', 'skena'], true);
    $rawColor = (string) ($community->theme_color ?: ($commTemplate === 'pink' ? 'pink' : 'lime'));
    $isCustomHex = (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $rawColor);
    $commColor = $isCustomHex
        ? 'custom'
        : (in_array($rawColor, ['lime', 'orange', 'red', 'sky', 'pink', 'violet', 'neon', 'blue', 'dark'], true) ? $rawColor : 'lime');
    $customAccentStyle = '';
    if ($isCustomHex) {
        $r = hexdec(substr($rawColor, 1, 2));
        $g = hexdec(substr($rawColor, 3, 2));
        $b = hexdec(substr($rawColor, 5, 2));
        $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        $fg = $lum > 0.6 ? '#0a0f0d' : '#ffffff';
        $customAccentStyle = "--rl-accent: {$rawColor}; --rl-accent-hover: {$rawColor}; --rl-accent-fg: {$fg};";
    }
@endphp
<div class="rl-comm-page rl27-page pt-0 min-h-screen {{ $isDarkTemplate ? 'rl-keep-dark' : '' }}"
     data-comm-template="{{ $commTemplate }}"
     data-comm-color="{{ $commColor }}"
     @if($customAccentStyle) style="{{ $customAccentStyle }}" @endif>

    {{-- Editorial Hero Band --}}
    <section class="rl-cd-hero rl-keep-dark py-10 md:py-14">
        <div class="rl-cd-hero-bg"
             style="background-image: url('{{ $community->hero_image_url ?: 'https://images.unsplash.com/photo-1552674605-469455965637?auto=format&fit=crop&w=1800&q=80' }}');"
             aria-hidden="true"></div>
        <div class="rl-cd-hero-scrim" aria-hidden="true"></div>

        <div class="rl27-container relative z-10">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="flex items-center flex-wrap gap-2 text-xs text-slate-300 mb-6 font-mono">
                <a href="{{ route('community.index') }}" class="hover:text-white transition-colors">Komunitas</a>
                <span aria-hidden="true">/</span>
                <span>{{ $cityName }}</span>
                <span aria-hidden="true">/</span>
                <span class="text-white">{{ $community->name }}</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
                <div class="lg:col-span-8">
                    <div class="flex items-start sm:items-center gap-4 mb-4">
                        @if($community->logo_url)
                            <img src="{{ $community->logo_url }}" alt="Logo {{ $community->name }}" class="rl-cd-avatar shrink-0">
                        @else
                            <div class="rl-cd-avatar shrink-0 flex items-center justify-center text-xl font-extrabold"
                                 style="font-family: var(--rl27-display); color: var(--rl27-hero-accent);">
                                {{ strtoupper(substr($community->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.08]" style="font-family: var(--rl27-display);">
                                {{ $community->name }}
                            </h1>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-200 font-mono">
                                <span>{{ $cityName }}</span>
                                @if($community->home_base)
                                    <span>&middot; Base: {{ $community->home_base }}</span>
                                @endif
                                @if($community->is_verified)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                          style="background-color: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                                        Terverifikasi
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($community->tagline)
                        <p class="text-base sm:text-lg font-medium text-slate-100 max-w-2xl leading-relaxed">
                            {{ $community->tagline }}
                        </p>
                    @endif

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="#runconnect-schedules"
                           class="inline-flex items-center justify-center px-5 py-2.5 rounded-md text-xs sm:text-sm font-bold transition"
                           style="background-color: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                            Lihat Jadwal Lari ({{ $upcomingRuns->count() }})
                        </a>

                        @if($community->allow_public_join)
                            @auth
                                @if($currentMembership && $currentMembership->status === 'approved')
                                    <span class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-bold bg-slate-800 text-white border border-slate-600">
                                        Anggota Terdaftar
                                    </span>
                                @elseif($currentMembership && $currentMembership->status === 'pending')
                                    <span class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40">
                                        Menunggu Persetujuan
                                    </span>
                                @else
                                    <button type="button" onclick="openJoinCommunityModal()"
                                            class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-bold text-white bg-slate-800 border border-slate-500 hover:border-white transition cursor-pointer">
                                        + Gabung Komunitas
                                    </button>
                                @endif
                            @else
                                <a href="{{ route('login') }}"
                                   class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-bold text-white bg-slate-800 border border-slate-500 hover:border-white transition">
                                    Login untuk Gabung
                                </a>
                            @endauth
                        @endif

                        @if($community->wa_group_link)
                            <a href="{{ $community->wa_group_link }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-semibold text-white border border-slate-600 hover:border-slate-300 transition">
                                Gabung Grup WhatsApp
                            </a>
                        @endif

                        @if($community->strava_club_url)
                            <a href="{{ $community->strava_club_url }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-semibold text-white bg-orange-600 hover:bg-orange-500 transition">
                                Strava Club &rarr;
                            </a>
                        @endif

                        @if($canManage)
                            <a href="{{ route('runner.communities.edit', $community) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-semibold text-white bg-slate-800 border border-slate-600 hover:border-slate-400 transition">
                                Kelola Halaman &amp; Jadwal
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Hero Summary Stats --}}
                <div class="lg:col-span-4">
                    <div class="grid grid-cols-3 gap-3 p-4 rounded-lg border border-slate-700/80" style="background-color: rgba(16, 23, 19, 0.88);">
                        <div>
                            <div class="text-2xl font-extrabold font-mono tabular-nums" style="color: var(--rl27-hero-accent);">{{ $upcomingRuns->count() }}</div>
                            <div class="text-[11px] text-slate-300 mt-0.5">Sesi RunConnect</div>
                        </div>
                        <div class="border-l border-slate-700/80 pl-3">
                            <div class="text-2xl font-extrabold font-mono text-white tabular-nums">{{ $schedules->count() }}</div>
                            <div class="text-[11px] text-slate-300 mt-0.5">Agenda Rutin</div>
                        </div>
                        <div class="border-l border-slate-700/80 pl-3">
                            <div class="text-2xl font-extrabold font-mono text-white tabular-nums">{{ $captains->count() }}</div>
                            <div class="text-[11px] text-slate-300 mt-0.5">Pengurus</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section Jump Navigation Bar --}}
    <nav id="comm-section-nav" aria-label="Navigasi Seksi Komunitas" class="border-b border-rl-border bg-rl-surface sticky top-16 z-30">
        <div class="rl27-container">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-2.5">
                <a href="#runconnect-schedules" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition shrink-0">
                    Jadwal Lari ({{ $upcomingRuns->count() }})
                </a>
                @if($schedules->isNotEmpty())
                    <a href="#weekly-agenda" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        Agenda Rutin
                    </a>
                @endif
                <a href="#about-community" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                    Tentang
                </a>
                @if($community->vision || $community->mission)
                    <a href="#community-vision-mission" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        Visi &amp; Misi
                    </a>
                @endif
                @if(!empty($community->gallery) && is_array($community->gallery))
                    <a href="#community-gallery" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        Galeri
                    </a>
                @endif
                @if($community->members->isNotEmpty())
                    <a href="#community-members" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        Anggota ({{ $community->members->count() }})
                    </a>
                @endif
                @if(isset($stravaLeaderboard) && $stravaLeaderboard->isNotEmpty())
                    <a href="#community-leaderboard" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        Leaderboard
                    </a>
                @endif
                @if(isset($merchandiseProducts) && $merchandiseProducts->isNotEmpty())
                    <a href="#community-merchandise" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        Merchandise ({{ $merchandiseProducts->count() }})
                    </a>
                @endif
                @if(isset($sponsors) && $sponsors->isNotEmpty())
                    <a href="#community-sponsors" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        Partner
                    </a>
                @endif
                @if($faqs->isNotEmpty())
                    <a href="#community-faq" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        FAQ
                    </a>
                @endif
                <a href="#community-contact" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                    Kontak
                </a>
                @if(!empty($upcomingRaces) && $upcomingRaces->isNotEmpty())
                    <a href="#community-races" class="lg:hidden px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition shrink-0">
                        Race Terdekat
                    </a>
                @endif
            </div>
        </div>
    </nav>

    {{-- Pinned Announcements --}}
    @if(isset($announcements) && $announcements->isNotEmpty())
    <section id="community-announcements" class="pt-6">
        <div class="rl27-container space-y-2.5">
            @foreach($announcements as $ann)
                @php
                    $badgeClass = match($ann['level']) {
                        'urgent' => 'bg-red-500/15 text-red-400 border-red-500/30',
                        'event' => 'bg-amber-500/15 text-amber-400 border-amber-500/30',
                        default => 'bg-rl-accent text-rl-accent-fg border-transparent',
                    };
                    $badgeLabel = match($ann['level']) {
                        'urgent' => 'Penting',
                        'event' => 'Event',
                        default => 'Info',
                    };
                @endphp
                <div class="rounded-lg bg-rl-surface border border-rl-border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase tracking-wide shrink-0 mt-0.5 {{ $badgeClass }}">{{ $badgeLabel }}</span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-rl-text">{{ $ann['title'] }}</h3>
                            @if($ann['body'] !== '')
                                <p class="text-xs text-rl-secondary mt-0.5 leading-relaxed">{{ $ann['body'] }}</p>
                            @endif
                        </div>
                    </div>
                    @if($ann['date'] !== '')
                        <span class="text-[11px] font-mono text-rl-muted shrink-0">{{ $ann['date'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- Main 2-Column Editorial Content --}}
    <section class="py-10 md:py-14">
        <div class="rl27-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                {{-- Left / Main Content --}}
                <div class="lg:col-span-8 space-y-10">

                    {{-- 1. Live RunConnect Schedules --}}
                    <div id="runconnect-schedules" class="scroll-mt-24">
                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
                            <div>
                                <div class="rl27-eyebrow mb-1">Run Connect Live Schedule</div>
                                <h2 class="text-xl sm:text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                                    Jadwal Lari Terdekat
                                </h2>
                                <p class="text-xs sm:text-sm text-rl-muted mt-1">
                                    Daftar langsung untuk ikut sesi lari komunitas, cek rute peta, dan koordinasi di grup chat Run Connect.
                                </p>
                            </div>
                            @if($canManage)
                                <a href="{{ route('runner.communities.edit', ['community' => $community->id, 'tab' => 'schedules']) }}"
                                   class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition shrink-0">
                                    + Buat Jadwal Baru
                                </a>
                            @endif
                        </div>

                        @if($upcomingRuns->isEmpty())
                            <div class="rounded-lg bg-rl-surface border border-rl-border p-7 text-center">
                                <p class="text-sm font-semibold text-rl-text">Belum ada sesi Run Connect terjadwal untuk minggu ini.</p>
                                <p class="text-xs text-rl-muted mt-1">
                                    Cek agenda rutin mingguan di bawah atau hubungi pengurus komunitas melalui grup WhatsApp.
                                </p>
                                @if($canManage)
                                    <a href="{{ route('runner.communities.edit', ['community' => $community->id, 'tab' => 'schedules']) }}"
                                       class="inline-flex mt-4 px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                        + Jadwalkan Sesi Harian / Mingguan
                                    </a>
                                @endif
                            </div>
                        @else
                            <div class="space-y-4">
                                @foreach($upcomingRuns as $run)
                                    @php
                                        $joinedList = $run->participants->where('status', 'joined');
                                        $joinedCount = $joinedList->count();
                                        $isJoined = $currentUserId && $joinedList->contains('user_id', $currentUserId);
                                        $isPending = $currentUserId && $run->participants->where('status', 'pending')->contains('user_id', $currentUserId);
                                        $isCreator = $currentUserId && (int) $run->creator_id === (int) $currentUserId;
                                        $isFull = $joinedCount >= $run->quota;
                                        $paceLabel = ($run->pace_min && $run->pace_max) ? ($run->pace_min . '–' . $run->pace_max . ' /km') : 'All Pace';
                                        $recurrenceBadge = match($run->recurrence_type) {
                                            'daily' => 'Rutin Harian',
                                            'weekly' => 'Rutin Mingguan',
                                            default => null,
                                        };
                                    @endphp
                                    <article class="rounded-lg bg-rl-surface border border-rl-border p-5 transition hover:border-rl-border-strong"
                                             data-thread-card="{{ $run->id }}">
                                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                            <div class="flex items-start gap-4 min-w-0">
                                                {{-- Date Block --}}
                                                <div class="w-14 shrink-0 rounded-md bg-rl-surface-2 border border-rl-border py-2 text-center">
                                                    <div class="text-[10px] font-mono uppercase text-rl-accent font-bold">
                                                        {{ \Carbon\Carbon::parse($run->start_date)->translatedFormat('D') }}
                                                    </div>
                                                    <div class="text-xl font-extrabold font-mono text-rl-text leading-tight">
                                                        {{ \Carbon\Carbon::parse($run->start_date)->format('d') }}
                                                    </div>
                                                    <div class="text-[10px] font-mono uppercase text-rl-muted">
                                                        {{ \Carbon\Carbon::parse($run->start_date)->translatedFormat('M') }}
                                                    </div>
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                                        <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono font-bold uppercase text-rl-text">
                                                            {{ $run->type }}
                                                        </span>
                                                        @if((int) ($run->entry_fee ?? 0) > 0)
                                                            <span class="px-2 py-0.5 rounded bg-rl-accent text-rl-accent-fg text-[10px] font-mono font-bold">
                                                                Rp {{ number_format((int) $run->entry_fee, 0, ',', '.') }} &middot; Dompet
                                                            </span>
                                                        @else
                                                            <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono font-semibold text-rl-muted">
                                                                Gratis
                                                            </span>
                                                        @endif
                                                        @if($recurrenceBadge)
                                                            <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono font-semibold text-rl-accent">
                                                                {{ $recurrenceBadge }}
                                                            </span>
                                                        @endif
                                                        @if($run->is_beginner_friendly)
                                                            <span class="px-2 py-0.5 rounded bg-rl-surface-2 text-[10px] font-semibold text-rl-secondary">Ramah Pemula</span>
                                                        @endif
                                                        @if($run->is_women_friendly)
                                                            <span class="px-2 py-0.5 rounded bg-rl-surface-2 text-[10px] font-semibold text-rl-secondary">Ramah Wanita</span>
                                                        @endif
                                                    </div>

                                                    <h3 class="text-base font-bold text-rl-text leading-snug">
                                                        {{ $run->title }}
                                                    </h3>

                                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-rl-secondary font-mono">
                                                        <span>{{ substr((string) $run->start_time, 0, 5) }} WIB</span>
                                                        <span>{{ rtrim(rtrim(number_format((float) $run->run_distance_km, 1), '0'), '.') }} km</span>
                                                        <span>Pace {{ $paceLabel }}</span>
                                                    </div>

                                                    <p class="mt-1.5 text-xs text-rl-muted">
                                                        Titik Kumpul: <span class="text-rl-secondary font-medium">{{ $run->start_location_name }}</span>
                                                    </p>

                                                    @if($run->description)
                                                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">{{ $run->description }}</p>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- Actions & Quota --}}
                                            <div class="sm:w-44 shrink-0 flex flex-col justify-between gap-2.5 sm:text-right border-t sm:border-t-0 pt-3 sm:pt-0 border-rl-border">
                                                <div>
                                                    <div class="text-xs font-mono font-bold text-rl-text">
                                                        <span data-joined-count="{{ $run->id }}">{{ $joinedCount }}</span> / {{ $run->quota }} Pelari
                                                    </div>
                                                    <div class="w-full h-1.5 bg-rl-surface-2 rounded-sm overflow-hidden mt-1.5">
                                                        <div class="h-full bg-rl-accent rounded-sm"
                                                             data-quota-bar="{{ $run->id }}"
                                                             style="width: {{ min(100, $run->quota > 0 ? round(($joinedCount / $run->quota) * 100) : 0) }}%;"></div>
                                                    </div>
                                                </div>

                                                <div class="flex sm:flex-col gap-2">
                                                    @auth
                                                        @if($isCreator)
                                                            <span class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-accent">
                                                                Host Sesi
                                                            </span>
                                                        @elseif($isJoined)
                                                            @if((int) ($run->entry_fee ?? 0) > 0)
                                                                <span class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-accent">
                                                                    Terdaftar (Lunas)
                                                                </span>
                                                            @else
                                                                <button type="button"
                                                                        onclick="toggleRunJoin({{ $run->id }}, 'leave', this)"
                                                                        class="flex-1 py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-red-500 hover:text-red-500 transition cursor-pointer">
                                                                    Terdaftar (Batal)
                                                                </button>
                                                            @endif
                                                        @elseif($isPending)
                                                            <span class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-muted">
                                                                Menunggu Approval
                                                            </span>
                                                        @elseif($isFull)
                                                            <span class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-muted">
                                                                Kuota Penuh
                                                            </span>
                                                        @else
                                                            <button type="button"
                                                                    onclick="toggleRunJoin({{ $run->id }}, 'join', this)"
                                                                    class="flex-1 py-2 px-3 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition cursor-pointer">
                                                                {{ (int) ($run->entry_fee ?? 0) > 0 ? 'Bayar Rp ' . number_format((int) $run->entry_fee, 0, ',', '.') : 'Gabung Sesi' }}
                                                            </button>
                                                        @endif
                                                    @else
                                                        <a href="{{ route('login', ['redirect' => route('community.profile', $community->slug)]) }}"
                                                           class="flex-1 text-center py-2 px-3 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                                            Login untuk Gabung
                                                        </a>
                                                    @endauth

                                                    <a href="{{ route('run-connect.index', ['thread' => $run->id . '-' . \Illuminate\Support\Str::slug($run->title)]) }}"
                                                       class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                                                        Peta &amp; Chat
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- 2. Weekly Static Agenda --}}
                    @if($schedules->isNotEmpty())
                    <div id="weekly-agenda">
                        <div class="rl27-eyebrow mb-1">Agenda Mingguan</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Jadwal Rutin Komunitas
                        </h2>
                        <div class="rounded-lg bg-rl-surface border border-rl-border divide-y divide-rl-border overflow-hidden">
                            @foreach($schedules as $sched)
                                <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="flex items-center gap-4">
                                        <span class="w-24 shrink-0 text-xs font-mono font-bold uppercase text-rl-accent">
                                            {{ $sched['day'] ?: 'Rutin' }}
                                        </span>
                                        <div>
                                            <div class="text-sm font-bold text-rl-text">{{ $sched['type'] ?: 'Latihan Bersama' }}</div>
                                            @if($sched['loc'])
                                                <div class="text-xs text-rl-muted mt-0.5">{{ $sched['loc'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @if($sched['time'])
                                        <span class="text-xs font-mono font-semibold text-rl-secondary shrink-0">
                                            {{ $sched['time'] }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 3. About Community & Alamat Kantor --}}
                    <div id="about-community">
                        <div class="rl27-eyebrow mb-1">Profil Komunitas</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Tentang {{ $community->name }}
                        </h2>
                        <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                            <div class="rl-comm-prose text-sm text-rl-secondary leading-relaxed">
                                @if($community->description)
                                    {!! $community->description !!}
                                @else
                                    <p>{{ $community->name }} adalah komunitas lari di {{ $cityName }} yang terbuka bagi pelari pemula hingga berpengalaman untuk berlatih dan mengikuti event bersama.</p>
                                @endif
                            </div>

                            @if($community->office_address || $community->home_base)
                                <div class="pt-4 border-t border-rl-border grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                                    @if($community->home_base)
                                        <div>
                                            <div class="font-mono uppercase text-rl-muted mb-1">Home Base / Titik Kumpul</div>
                                            <div class="font-semibold text-rl-text text-sm">{{ $community->home_base }}</div>
                                        </div>
                                    @endif
                                    @if($community->office_address)
                                        <div>
                                            <div class="font-mono uppercase text-rl-muted mb-1">Alamat Kantor / Basecamp</div>
                                            <div class="font-medium text-rl-secondary text-sm leading-relaxed">{{ $community->office_address }}</div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- 3A. Visi & Misi Komunitas --}}
                    @if($community->vision || $community->mission)
                    <div id="community-vision-mission">
                        <div class="rl27-eyebrow mb-1">Arah &amp; Tujuan</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Visi &amp; Misi
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @if($community->vision)
                                <div class="rounded-lg bg-rl-surface border border-rl-border p-5">
                                    <div class="text-xs font-mono font-bold uppercase text-rl-accent mb-2">Visi</div>
                                    <p class="text-sm text-rl-secondary leading-relaxed">{{ $community->vision }}</p>
                                </div>
                            @endif
                            @if($community->mission)
                                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 {{ !$community->vision ? 'md:col-span-2' : '' }}">
                                    <div class="text-xs font-mono font-bold uppercase text-rl-accent mb-2">Misi</div>
                                    <ul class="space-y-2 text-sm text-rl-secondary">
                                        @foreach(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $community->mission))) as $mLine)
                                            <li class="flex items-start gap-2">
                                                <span class="font-mono text-xs text-rl-accent mt-0.5">&bull;</span>
                                                <span>{{ ltrim($mLine, "-•* ") }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    {{-- 3B. Gallery Section (with Lightbox) --}}
                    @if(!empty($community->gallery) && is_array($community->gallery))
                    <div id="community-gallery">
                        <div class="rl27-eyebrow mb-1">Dokumentasi</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Galeri {{ $community->name }}
                        </h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3.5">
                            @foreach($community->gallery as $gIdx => $imgPath)
                                <button type="button"
                                        onclick="openGalleryLightbox({{ $gIdx }})"
                                        class="block aspect-[4/3] rounded-lg overflow-hidden border border-rl-border bg-rl-surface-2 group cursor-pointer focus:outline-none focus:ring-2 focus:ring-rl-accent">
                                    <img src="{{ asset('storage/' . $imgPath) }}"
                                         alt="Galeri {{ $community->name }} {{ $gIdx + 1 }}"
                                         loading="lazy"
                                         decoding="async"
                                         class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                                </button>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 3C. Member Profiling Cards (Circular Avatar + 1-Row Slider) --}}
                    @if($community->members->isNotEmpty())
                    <div id="community-members">
                        <div class="flex items-end justify-between gap-4 mb-4">
                            <div>
                                <div class="rl27-eyebrow mb-1">Member Directory</div>
                                <h2 class="text-xl sm:text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                                    Anggota Komunitas ({{ $community->members->count() }})
                                </h2>
                            </div>
                            <div class="hidden sm:flex items-center gap-1.5 shrink-0">
                                <button type="button" onclick="document.getElementById('members-slider').scrollBy({left: -280, behavior: 'smooth'})"
                                        class="w-8 h-8 rounded-md bg-rl-surface border border-rl-border text-rl-text hover:border-rl-accent transition flex items-center justify-center cursor-pointer"
                                        aria-label="Geser kiri">&larr;</button>
                                <button type="button" onclick="document.getElementById('members-slider').scrollBy({left: 280, behavior: 'smooth'})"
                                        class="w-8 h-8 rounded-md bg-rl-surface border border-rl-border text-rl-text hover:border-rl-accent transition flex items-center justify-center cursor-pointer"
                                        aria-label="Geser kanan">&rarr;</button>
                            </div>
                        </div>

                        <div id="members-slider" class="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-2 no-scrollbar">
                            @foreach($community->members as $member)
                                @php
                                    $memberProfileUrl = $member->user
                                        ? route('runner.profile.show', $member->user->username ?: $member->user->id)
                                        : null;
                                @endphp
                                <article class="w-56 sm:w-60 shrink-0 snap-start rounded-lg bg-rl-surface border border-rl-border p-4 flex flex-col justify-between text-center">
                                    <div>
                                        <div class="w-20 h-20 mx-auto rounded-full overflow-hidden border-2 border-rl-border bg-rl-surface-2 mb-3">
                                            <img src="{{ $member->photo_url }}"
                                                 alt="{{ $member->name }}"
                                                 loading="lazy"
                                                 class="w-full h-full object-cover object-top">
                                        </div>
                                        <span class="inline-block px-2 py-0.5 rounded bg-rl-accent text-rl-accent-fg text-[10px] font-bold uppercase">
                                            {{ $member->role_title ?: 'Member' }}
                                        </span>
                                        <h3 class="text-sm font-bold text-rl-text truncate mt-2">{{ $member->name }}</h3>
                                        @if($member->user?->city?->name)
                                            <div class="text-[11px] font-mono text-rl-muted truncate mt-0.5">{{ $member->user->city->name }}</div>
                                        @endif
                                        @if($member->bio)
                                            <p class="text-xs text-rl-secondary line-clamp-2 mt-1.5">{{ $member->bio }}</p>
                                        @endif
                                        @if($member->user && ($member->user->pb_5k || $member->user->pb_10k))
                                            <div class="mt-2 flex flex-wrap justify-center gap-1.5 font-mono text-[10px] text-rl-muted">
                                                @if($member->user->pb_5k)<span>5K {{ $member->user->pb_5k }}</span>@endif
                                                @if($member->user->pb_10k)<span>10K {{ $member->user->pb_10k }}</span>@endif
                                            </div>
                                        @endif
                                    </div>
                                    @if($memberProfileUrl)
                                        <div class="mt-3 pt-2.5 border-t border-rl-border">
                                            <a href="{{ $memberProfileUrl }}" class="text-xs font-semibold text-rl-text hover:underline">
                                                Lihat Profil &rarr;
                                            </a>
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 4. Captains & Organizers --}}
                    @if($captains->isNotEmpty())
                    <div>
                        <div class="rl27-eyebrow mb-1">Pengurus &amp; Pacer</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Captain Komunitas
                        </h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                            @foreach($captains as $cap)
                                <div class="rounded-lg bg-rl-surface border border-rl-border overflow-hidden">
                                    <div class="aspect-[4/5] bg-rl-surface-2 overflow-hidden">
                                        <img src="{{ $cap['img'] }}"
                                             alt="{{ $cap['name'] }}"
                                             onerror="this.src='{{ asset('images/default-male.svg') }}'"
                                             class="w-full h-full object-cover object-top">
                                    </div>
                                    <div class="p-3.5">
                                        <div class="text-sm font-bold text-rl-text truncate">{{ $cap['name'] }}</div>
                                        <div class="text-xs text-rl-muted font-mono mt-0.5 truncate">{{ $cap['role'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 4b. Monthly Strava Member Leaderboard --}}
                    @if(isset($stravaLeaderboard) && $stravaLeaderboard->isNotEmpty())
                    <div id="community-leaderboard">
                        <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
                            <div>
                                <div class="rl27-eyebrow mb-1">Strava Sync &middot; {{ now()->translatedFormat('F Y') }}</div>
                                <h2 class="text-xl sm:text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                                    Leaderboard Kilometer Bulan Ini
                                </h2>
                            </div>
                        </div>

                        <div class="rounded-lg bg-rl-surface border border-rl-border overflow-hidden">
                            <div class="divide-y divide-rl-border">
                                @foreach($stravaLeaderboard as $idx => $row)
                                    @php
                                        $km = round(((float) $row->total_distance_m) / 1000, 1);
                                        $hours = floor(((int) $row->total_moving_time_s) / 3600);
                                        $mins = floor((((int) $row->total_moving_time_s) % 3600) / 60);
                                        $u = $row->user;
                                    @endphp
                                    <div class="p-3.5 sm:px-5 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="w-7 h-7 rounded-md flex items-center justify-center text-xs font-mono font-bold shrink-0 {{ $idx === 0 ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface-2 text-rl-secondary border border-rl-border' }}">
                                                #{{ $idx + 1 }}
                                            </span>
                                            <img src="{{ $u?->avatar_url ?? asset('images/profile/17.jpg') }}" alt="{{ $u?->name ?? 'Runner' }}" class="w-9 h-9 rounded-full object-cover border border-rl-border shrink-0">
                                            <div class="min-w-0">
                                                <div class="text-sm font-bold text-rl-text truncate">{{ $u?->name ?? 'Runner' }}</div>
                                                <div class="text-[11px] font-mono text-rl-muted">{{ (int) $row->runs_count }} sesi &middot; {{ $hours }}j {{ $mins }}m</div>
                                            </div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="text-base font-extrabold font-mono text-rl-text tabular-nums">{{ number_format($km, 1) }} km</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- 4c. Merchandise Komunitas (Terhubung Marketplace & Dompet RuangLari) --}}
                    @if(isset($merchandiseProducts) && $merchandiseProducts->isNotEmpty())
                    <div id="community-merchandise">
                        <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
                            <div>
                                <div class="rl27-eyebrow mb-1">Marketplace Resmi &middot; Dompet RuangLari</div>
                                <h2 class="text-xl sm:text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                                    Merchandise &amp; Jersey Komunitas
                                </h2>
                            </div>
                            <a href="{{ route('marketplace.index') }}" class="text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                                Buka Marketplace &rarr;
                            </a>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach($merchandiseProducts as $prod)
                                @php
                                    $imgPath = $prod->primaryImage?->image_path ?? $prod->images->first()?->image_path;
                                    $imgUrl = $imgPath ? asset('storage/' . ltrim($imgPath, '/')) : asset('images/logo-ruanglari.png');
                                    $inStock = (int) $prod->stock > 0 && ! $prod->is_sold;
                                @endphp
                                <a href="{{ route('marketplace.show', $prod->slug) }}"
                                   class="group rounded-lg bg-rl-surface border border-rl-border overflow-hidden hover:border-rl-accent transition flex flex-col">
                                    <div class="aspect-[4/3] bg-rl-surface-2 overflow-hidden relative">
                                        <img src="{{ $imgUrl }}" alt="{{ $prod->title }}" loading="lazy" decoding="async"
                                             class="w-full h-full object-cover group-hover:scale-[1.02] transition duration-200">
                                        <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $inStock ? 'bg-rl-accent text-rl-accent-fg' : 'bg-slate-800 text-slate-200' }}">
                                            {{ $inStock ? 'Stok ' . (int) $prod->stock : 'Habis' }}
                                        </span>
                                    </div>
                                    <div class="p-4 flex-1 flex flex-col justify-between gap-2">
                                        <div>
                                            @if($prod->category)
                                                <div class="text-[10px] font-mono uppercase text-rl-muted">{{ $prod->category->name }}</div>
                                            @endif
                                            <h3 class="text-sm font-bold text-rl-text line-clamp-2 mt-0.5">{{ $prod->title }}</h3>
                                        </div>
                                        <div class="pt-2 border-t border-rl-border flex items-center justify-between gap-2">
                                            <div class="text-sm font-extrabold font-mono text-rl-text tabular-nums">
                                                Rp {{ number_format((float) $prod->price, 0, ',', '.') }}
                                            </div>
                                            <span class="text-xs font-bold text-rl-secondary group-hover:text-rl-text">Beli &rarr;</span>
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 4d. Partner & Sponsor Komunitas --}}
                    @if(isset($sponsors) && $sponsors->isNotEmpty())
                    <div id="community-sponsors">
                        <div class="rl27-eyebrow mb-1">Dukungan Ekosistem</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Partner &amp; Sponsor Komunitas
                        </h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                            @foreach($sponsors as $sp)
                                <div class="rounded-lg bg-rl-surface border border-rl-border p-4 flex items-center gap-3.5">
                                    @if($sp['logo_url'])
                                        <img src="{{ $sp['logo_url'] }}" alt="{{ $sp['name'] }}" loading="lazy" class="w-12 h-12 rounded-md object-contain bg-rl-surface-2 border border-rl-border p-1 shrink-0">
                                    @else
                                        <div class="w-12 h-12 rounded-md bg-rl-surface-2 border border-rl-border flex items-center justify-center text-sm font-bold text-rl-text shrink-0">
                                            {{ strtoupper(substr($sp['name'], 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[10px] font-mono uppercase text-rl-muted">{{ $sp['tier'] }}</div>
                                        @if($sp['url'])
                                            <a href="{{ $sp['url'] }}" target="_blank" rel="noopener noreferrer" class="text-sm font-bold text-rl-text hover:underline truncate block">{{ $sp['name'] }}</a>
                                        @else
                                            <div class="text-sm font-bold text-rl-text truncate">{{ $sp['name'] }}</div>
                                        @endif
                                        @if($sp['benefit'])
                                            <div class="text-xs text-rl-secondary truncate mt-0.5">{{ $sp['benefit'] }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 5. FAQs --}}
                    @if($faqs->isNotEmpty())
                    <div id="community-faq">
                        <div class="rl27-eyebrow mb-1">Informasi Anggota Baru</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Pertanyaan Umum (FAQ)
                        </h2>
                        <div class="space-y-3">
                            @foreach($faqs as $faq)
                                <details class="rl-cd-faq rounded-lg bg-rl-surface border border-rl-border">
                                    <summary class="p-4 sm:p-5 flex items-center justify-between gap-4 text-sm font-bold text-rl-text">
                                        <span>{{ $faq['question'] }}</span>
                                        <span class="rl-cd-faq-icon text-lg font-mono text-rl-accent transition-transform shrink-0">+</span>
                                    </summary>
                                    <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-0 text-sm text-rl-secondary leading-relaxed border-t border-rl-border mt-1 pt-3">
                                        {{ $faq['answer'] }}
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 6. Contact & Sekretariat Section --}}
                    @php
                        $rawWaPhone = preg_replace('/\D+/', '', (string) ($community->pic_phone ?? ''));
                        if (str_starts_with($rawWaPhone, '0')) {
                            $rawWaPhone = '62' . substr($rawWaPhone, 1);
                        }
                        $waPicUrl = $rawWaPhone ? 'https://wa.me/' . $rawWaPhone : null;
                    @endphp
                    <div id="community-contact">
                        <div class="rl27-eyebrow mb-1">Hubungi Kami</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Kontak &amp; Sekretariat
                        </h2>
                        <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                                @if($community->pic_name)
                                    <div>
                                        <div class="text-xs font-mono uppercase text-rl-muted mb-1">Narahubung (PIC)</div>
                                        <div class="font-bold text-rl-text">{{ $community->pic_name }}</div>
                                    </div>
                                @endif
                                @if($community->pic_email)
                                    <div>
                                        <div class="text-xs font-mono uppercase text-rl-muted mb-1">Email Resmi</div>
                                        <a href="mailto:{{ $community->pic_email }}" class="font-semibold text-rl-text hover:underline break-all">
                                            {{ $community->pic_email }}
                                        </a>
                                    </div>
                                @endif
                                @if($community->office_address || $community->home_base)
                                    <div class="sm:col-span-2">
                                        <div class="text-xs font-mono uppercase text-rl-muted mb-1">Sekretariat / Titik Kumpul</div>
                                        <div class="text-rl-secondary leading-relaxed">
                                            {{ $community->office_address ?: $community->home_base }}
                                            @if($cityName) &mdash; {{ $cityName }} @endif
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-4 border-t border-rl-border flex flex-wrap items-center gap-2.5">
                                @if($waPicUrl)
                                    <a href="{{ $waPicUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                        Chat WhatsApp PIC
                                    </a>
                                @endif
                                @if($community->wa_group_link)
                                    <a href="{{ $community->wa_group_link }}" target="_blank" rel="noopener noreferrer"
                                       class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                        Grup WhatsApp
                                    </a>
                                @endif
                                @if($community->instagram_link)
                                    <a href="{{ $community->instagram_link }}" target="_blank" rel="noopener noreferrer"
                                       class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                        Instagram
                                    </a>
                                @endif
                                @if($community->strava_club_url)
                                    <a href="{{ $community->strava_club_url }}" target="_blank" rel="noopener noreferrer"
                                       class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                        Strava Club
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right / Sticky Sidebar --}}
                <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                        <h3 class="text-sm font-bold uppercase tracking-wider font-mono text-rl-text border-b border-rl-border pb-3">
                            Info &amp; Kanal Resmi
                        </h3>

                        <dl class="space-y-3 text-xs">
                            <div class="flex justify-between gap-3">
                                <dt class="text-rl-muted">Kota</dt>
                                <dd class="font-semibold text-rl-text text-right">{{ $cityName }}</dd>
                            </div>
                            @if($community->home_base)
                                <div class="flex justify-between gap-3">
                                    <dt class="text-rl-muted">Home Base</dt>
                                    <dd class="font-semibold text-rl-text text-right">{{ $community->home_base }}</dd>
                                </div>
                            @endif
                            @if($community->pic_name)
                                <div class="flex justify-between gap-3">
                                    <dt class="text-rl-muted">PIC / Narahubung</dt>
                                    <dd class="font-semibold text-rl-text text-right">{{ $community->pic_name }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="pt-3 border-t border-rl-border space-y-2">
                            @if($community->wa_group_link)
                                <a href="{{ $community->wa_group_link }}" target="_blank" rel="noopener noreferrer"
                                   class="w-full inline-flex items-center justify-center py-2.5 px-4 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                    Gabung Grup WhatsApp
                                </a>
                            @endif
                            @if($community->instagram_link)
                                <a href="{{ $community->instagram_link }}" target="_blank" rel="noopener noreferrer"
                                   class="w-full inline-flex items-center justify-center py-2 px-4 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                    Instagram Komunitas
                                </a>
                            @endif
                            @if($community->tiktok_link)
                                <a href="{{ $community->tiktok_link }}" target="_blank" rel="noopener noreferrer"
                                   class="w-full inline-flex items-center justify-center py-2 px-4 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                    TikTok Komunitas
                                </a>
                            @endif
                            <button type="button" id="copy-comm-link-btn"
                                    onclick="copyCommunityUrl()"
                                    class="w-full inline-flex items-center justify-center py-2 px-4 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition cursor-pointer">
                                Salin Link Halaman
                            </button>
                        </div>
                    </div>

                    {{-- Race Terdekat --}}
                    @if(!empty($upcomingRaces) && $upcomingRaces->isNotEmpty())
                    <div id="community-races" class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-3.5">
                        <div class="flex items-center justify-between gap-2 border-b border-rl-border pb-3">
                            <h3 class="text-sm font-bold uppercase tracking-wider font-mono text-rl-text">
                                Race Terdekat
                            </h3>
                            <a href="{{ route('events.index') }}" class="text-xs font-semibold text-rl-accent hover:underline">Semua &rarr;</a>
                        </div>
                        <div class="space-y-3">
                            @foreach($upcomingRaces as $race)
                                <a href="{{ $race->public_url }}" class="block p-3 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition">
                                    <div class="text-[11px] font-mono text-rl-accent font-semibold">
                                        {{ $race->start_at ? $race->start_at->translatedFormat('d M Y') : 'Segera' }}
                                        @if($race->city?->name)
                                            &middot; {{ $race->city->name }}
                                        @endif
                                    </div>
                                    <div class="text-xs font-bold text-rl-text mt-1 line-clamp-2">{{ $race->name }}</div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-3">
                        <div class="text-xs font-mono font-bold uppercase text-rl-accent">Layanan Komunitas</div>
                        <h3 class="text-sm font-bold text-rl-text">Ikut Lomba Bareng Komunitas?</h3>
                        <p class="text-xs text-rl-muted leading-relaxed">
                            Gunakan jalur pendaftaran kolektif untuk mendapatkan harga grup dan manajemen peserta satu pintu.
                        </p>
                        <a href="{{ route('community.register.index') }}"
                           class="w-full inline-flex items-center justify-center py-2 px-4 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition">
                            Daftar Kolektif Event
                        </a>
                    </div>
                </aside>

            </div>
        </div>
    </section>

    {{-- Related Communities --}}
    @if($otherCommunities->isNotEmpty())
    <section class="py-10 border-t border-rl-border bg-rl-surface">
        <div class="rl27-container">
            <div class="flex items-center justify-between gap-4 mb-6">
                <h2 class="text-lg sm:text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                    Komunitas Lari Lainnya
                </h2>
                <a href="{{ route('community.index') }}" class="text-xs font-bold text-rl-accent hover:underline">
                    Lihat Semua Komunitas
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach($otherCommunities as $other)
                    <a href="{{ route('community.profile', $other->slug) }}"
                       class="rounded-lg bg-rl-bg border border-rl-border p-4 hover:border-rl-accent transition flex items-center gap-3.5">
                        @if($other->logo_url)
                            <img src="{{ $other->logo_url }}" alt="{{ $other->name }}" class="w-12 h-12 rounded-full object-cover border border-rl-border shrink-0">
                        @else
                            <div class="w-12 h-12 rounded-full bg-rl-surface border border-rl-border flex items-center justify-center text-xs font-extrabold text-rl-accent shrink-0">
                                {{ strtoupper(substr($other->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-rl-text truncate">{{ $other->name }}</div>
                            <div class="text-xs text-rl-muted truncate mt-0.5">
                                {{ $other->city->name ?? 'Indonesia' }}
                                @if($other->upcoming_run_threads_count > 0)
                                    &middot; {{ $other->upcoming_run_threads_count }} Sesi Aktif
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

</div>

{{-- Join Community Modal --}}
@auth
@if($community->allow_public_join && (!$currentMembership || $currentMembership->status === 'rejected'))
<div id="join-community-modal" class="fixed inset-0 z-[200] hidden items-center justify-center bg-slate-950/80 p-4" role="dialog" aria-modal="true" aria-labelledby="join-modal-title">
    <div class="w-full max-w-md rounded-lg bg-rl-surface border border-rl-border p-6 space-y-4">
        <div class="flex items-start justify-between gap-3 border-b border-rl-border pb-3">
            <div>
                <h3 id="join-modal-title" class="text-base font-bold text-rl-text font-display">Gabung {{ $community->name }}</h3>
                <p class="text-xs text-rl-muted mt-0.5">Lengkapi data singkat pelari untuk pendaftaran anggota.</p>
            </div>
            <button type="button" onclick="closeJoinCommunityModal()" class="text-xs font-bold text-rl-muted hover:text-rl-text cursor-pointer">Tutup</button>
        </div>
        <form id="join-community-form" onsubmit="submitCommunityJoin(event)" class="space-y-3">
            <div>
                <label class="block text-xs font-semibold text-rl-secondary mb-1">Nomor WhatsApp</label>
                <input type="text" name="phone" value="{{ auth()->user()->phone }}" placeholder="0812..."
                       class="w-full h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-rl-secondary mb-1">Pace Nyaman</label>
                    <input type="text" name="pace_note" placeholder="mis. 5:30 - 6:15"
                           class="w-full h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-rl-secondary mb-1">Ukuran Jersey</label>
                    <select name="jersey_size" class="w-full h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text">
                        <option value="">Pilih</option>
                        <option value="S">S</option>
                        <option value="M">M</option>
                        <option value="L">L</option>
                        <option value="XL">XL</option>
                        <option value="XXL">XXL</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-rl-secondary mb-1">Catatan Singkat (Opsional)</label>
                <textarea name="bio" rows="2" placeholder="Target lari atau asal kota..."
                          class="w-full p-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text"></textarea>
            </div>
            <div id="join-community-feedback" class="hidden text-xs font-semibold p-2.5 rounded-md"></div>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeJoinCommunityModal()" class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-secondary cursor-pointer">Batal</button>
                <button type="submit" id="join-community-submit" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 cursor-pointer">Kirim Pendaftaran</button>
            </div>
        </form>
    </div>
</div>
@endif
@endauth

{{-- Gallery Lightbox Modal --}}
@if(!empty($community->gallery) && is_array($community->gallery))
<div id="gallery-lightbox" class="hidden fixed inset-0 z-[200] bg-black/90 flex items-center justify-center p-4" onclick="if(event.target===this) closeGalleryLightbox()">
    <button type="button" onclick="closeGalleryLightbox()" class="absolute top-4 right-4 px-3 py-1.5 rounded-md bg-slate-900 border border-slate-700 text-white text-xs font-bold cursor-pointer">Tutup</button>
    <button type="button" onclick="stepGalleryLightbox(-1)" class="absolute left-3 sm:left-6 px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-white text-sm font-bold cursor-pointer" aria-label="Sebelumnya">&larr;</button>
    <img id="gallery-lightbox-img" src="" alt="Preview Galeri" class="max-h-[85vh] max-w-[90vw] rounded-lg object-contain border border-slate-700">
    <button type="button" onclick="stepGalleryLightbox(1)" class="absolute right-3 sm:right-6 px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-white text-sm font-bold cursor-pointer" aria-label="Berikutnya">&rarr;</button>
</div>
@endif
@endsection

@push('scripts')
<script>
const commGalleryImages = @json(collect($community->gallery ?? [])->map(fn ($p) => asset('storage/' . $p))->values()->all());
let commGalleryIndex = 0;

function openGalleryLightbox(idx) {
    if (!commGalleryImages.length) return;
    commGalleryIndex = idx;
    const modal = document.getElementById('gallery-lightbox');
    const img = document.getElementById('gallery-lightbox-img');
    if (modal && img) {
        img.src = commGalleryImages[commGalleryIndex];
        modal.classList.remove('hidden');
    }
}

function closeGalleryLightbox() {
    document.getElementById('gallery-lightbox')?.classList.add('hidden');
}

function stepGalleryLightbox(delta) {
    if (!commGalleryImages.length) return;
    commGalleryIndex = (commGalleryIndex + delta + commGalleryImages.length) % commGalleryImages.length;
    const img = document.getElementById('gallery-lightbox-img');
    if (img) img.src = commGalleryImages[commGalleryIndex];
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeGalleryLightbox();
});

// Auto-slide for Members 1-row carousel
document.addEventListener('DOMContentLoaded', function() {
    const slider = document.getElementById('members-slider');
    if (!slider) return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    let paused = false;
    slider.addEventListener('mouseenter', () => { paused = true; });
    slider.addEventListener('mouseleave', () => { paused = false; });
    slider.addEventListener('touchstart', () => { paused = true; }, { passive: true });
    slider.addEventListener('touchend', () => { setTimeout(() => { paused = false; }, 2500); }, { passive: true });
    slider.addEventListener('focusin', () => { paused = true; });
    slider.addEventListener('focusout', () => { paused = false; });

    setInterval(function() {
        if (paused) return;
        if (slider.scrollWidth <= slider.clientWidth + 4) return;
        const atEnd = slider.scrollLeft + slider.clientWidth >= slider.scrollWidth - 8;
        if (atEnd) {
            slider.scrollTo({ left: 0, behavior: 'smooth' });
        } else {
            slider.scrollBy({ left: 260, behavior: 'smooth' });
        }
    }, 3200);
});
function copyCommunityUrl() {
    const btn = document.getElementById('copy-comm-link-btn');
    navigator.clipboard?.writeText(window.location.href).then(() => {
        if (btn) {
            const orig = btn.textContent;
            btn.textContent = 'Link Tersalin';
            setTimeout(() => { btn.textContent = orig; }, 2000);
        }
    });
}

function loadMidtransSnapJs(snapJsUrl, clientKey) {
    return new Promise((resolve, reject) => {
        if (window.snap) return resolve(window.snap);
        const existing = document.querySelector('script[data-rl-midtrans-snap="1"]');
        if (existing) {
            existing.addEventListener('load', () => resolve(window.snap));
            existing.addEventListener('error', reject);
            return;
        }
        const s = document.createElement('script');
        s.src = snapJsUrl;
        s.setAttribute('data-client-key', clientKey);
        s.setAttribute('data-rl-midtrans-snap', '1');
        s.onload = () => resolve(window.snap);
        s.onerror = () => reject(new Error('Gagal memuat Midtrans Snap.js'));
        document.head.appendChild(s);
    });
}

async function openRunConnectSnap(threadId, btn, origText, csrf) {
    btn.textContent = 'Menyiapkan QRIS / GoPay...';
    const snapRes = await fetch(`/api/run-connect/threads/${threadId}/snap-payment`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({})
    });
    const snapData = await snapRes.json();
    if (!snapRes.ok) {
        alert(snapData.message || 'Gagal menyiapkan pembayaran Snap QRIS/GoPay.');
        btn.disabled = false;
        btn.textContent = origText;
        return;
    }
    if (!snapData.snap_token) {
        window.location.reload();
        return;
    }

    await loadMidtransSnapJs(snapData.snap_js_url, snapData.client_key);

    const verifyPayment = async () => {
        btn.textContent = 'Memverifikasi...';
        const vRes = await fetch(snapData.verify_url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({})
        });
        const vData = await vRes.json();
        if (vRes.ok) {
            window.location.reload();
        } else {
            alert(vData.message || 'Pembayaran masih menunggu konfirmasi.');
            btn.disabled = false;
            btn.textContent = origText;
        }
    };

    window.snap.pay(snapData.snap_token, {
        onSuccess: verifyPayment,
        onPending: verifyPayment,
        onError: () => {
            alert('Pembayaran QRIS / GoPay gagal atau dibatalkan.');
            btn.disabled = false;
            btn.textContent = origText;
        },
        onClose: () => {
            btn.disabled = false;
            btn.textContent = origText;
        }
    });
}

async function toggleRunJoin(threadId, action, btn) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = action === 'join' ? 'Memproses...' : 'Membatalkan...';

    try {
        const res = await fetch(`/api/run-connect/threads/${threadId}/${action}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({})
        });
        const data = await res.json();
        if (!res.ok) {
            if (res.status === 402 && data.requires_topup) {
                await openRunConnectSnap(threadId, btn, origText, csrf);
                return;
            }
            alert(data.message || 'Gagal memproses permintaan.');
            btn.disabled = false;
            btn.textContent = origText;
            return;
        }
        window.location.reload();
    } catch (e) {
        alert('Terjadi gangguan jaringan. Silakan coba lagi.');
        btn.disabled = false;
        btn.textContent = origText;
    }
}

function openJoinCommunityModal() {
    const modal = document.getElementById('join-community-modal');
    if (!modal) return;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeJoinCommunityModal() {
    const modal = document.getElementById('join-community-modal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

async function submitCommunityJoin(e) {
    e.preventDefault();
    const form = e.target;
    const btn = document.getElementById('join-community-submit');
    const feedback = document.getElementById('join-community-feedback');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    btn.disabled = true;
    btn.textContent = 'Mengirim...';
    feedback.classList.add('hidden');

    const payload = Object.fromEntries(new FormData(form).entries());

    try {
        const res = await fetch('{{ route('community.join', $community->slug) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        feedback.classList.remove('hidden');
        if (!res.ok || !data.ok) {
            feedback.className = 'text-xs font-semibold p-2.5 rounded-md bg-red-500/15 text-red-400 border border-red-500/30';
            feedback.textContent = data.message || 'Gagal mengirim pendaftaran.';
            btn.disabled = false;
            btn.textContent = 'Kirim Pendaftaran';
            return;
        }
        feedback.className = 'text-xs font-semibold p-2.5 rounded-md bg-rl-accent text-rl-accent-fg';
        feedback.textContent = data.message;
        setTimeout(() => window.location.reload(), 900);
    } catch (err) {
        feedback.classList.remove('hidden');
        feedback.className = 'text-xs font-semibold p-2.5 rounded-md bg-red-500/15 text-red-400 border border-red-500/30';
        feedback.textContent = 'Terjadi gangguan jaringan. Silakan coba lagi.';
        btn.disabled = false;
        btn.textContent = 'Kirim Pendaftaran';
    }
}
</script>
@endpush
