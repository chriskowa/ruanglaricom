@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@php
    $heroSlides = ($homepageContent && ! empty($homepageContent->hero_slides))
        ? $homepageContent->hero_slides
        : [
            'https://ruanglari.com/storage/blog/media/92e97762-78b7-48e4-8b94-176b4e7fdf95.webp',
        ];
    $heroLcpUrl = $heroSlides[0] ?? 'https://ruanglari.com/storage/blog/media/92e97762-78b7-48e4-8b94-176b4e7fdf95.webp';

    // Hero slider: 4 content slides (Media, Buat Program, Portal Registrasi, Pacers).
    // Images come from CMS hero_slides while keeping one permanent H1 for SEO.
    $heroSlideContent = [
        [
            'label' => 'Media Lari',
            'title' => 'Media lari Indonesia.',
            'desc' => 'Ikuti berita lari Indonesia, liputan lomba, ulasan perlengkapan, dan cerita komunitas dari berbagai kota.',
            'primary' => ['label' => 'Baca Berita Lari', 'url' => route('blog.index')],
            'secondary' => ['label' => 'Cari Komunitas', 'url' => route('community.index')],
        ],
        [
            'label' => 'Buat Program',
            'title' => 'Latihan sesuai targetmu.',
            'desc' => 'Buat program latihan lari sendiri berdasarkan catatan waktu, target jarak 5K hingga marathon, dan jadwal mingguanmu.',
            'primary' => ['label' => 'Buat Program Lari', 'url' => route('programs.realistic')],
            'secondary' => ['label' => 'Hitung Pace', 'url' => route('calculator')],
        ],
        [
            'label' => 'Portal Registrasi',
            'title' => 'Ticketing & registrasi event.',
            'desc' => 'Cari jadwal lomba dan daftar langsung. Penyelenggara bisa membuat registration page, menjual tiket, dan mengelola e-tiket QR.',
            'primary' => ['label' => 'Cari Tiket Lomba', 'url' => route('events.index')],
            'secondary' => ['label' => 'Jual Tiket Event', 'url' => route('eo.landing')],
        ],
        [
            'label' => 'Pacers',
            'title' => 'Lari bareng pacer resmi.',
            'desc' => 'Cari dan booking pacer terverifikasi berdasarkan kota dan target pace untuk lomba maupun sesi latihan.',
            'primary' => ['label' => 'Cari Pacer', 'url' => route('pacer.index')],
            'secondary' => ['label' => 'Daftar Jadi Pacer', 'url' => route('pacer.register')],
        ],
    ];

    $heroSlideCount = count($heroSlideContent);
    $heroSlideSources = array_values($heroSlides);
    $heroSlideImages = [];
    for ($si = 0; $si < $heroSlideCount; $si++) {
        $heroSlideImages[] = $heroSlideSources[$si % max(count($heroSlideSources), 1)] ?? $heroLcpUrl;
    }

    $athleteImages = ($homepageContent && ! empty($homepageContent->athlete_images))
        ? $homepageContent->athlete_images
        : [
            'https://ruanglari.com/storage/blog/media/469168c8-1ae3-4f55-ae3d-f30954235ae9.webp',
        ];
    $communityPhoto = $athleteImages[0] ?? $heroLcpUrl;

    $eventsCount = (int) ($factualStats['events_count'] ?? 0);
    $communitiesCount = (int) ($factualStats['communities_count'] ?? 0);
    $runnersCount = (int) ($factualStats['runners_count'] ?? 0);
    $homeEvents = is_array($upcomingEvents ?? null) ? array_slice($upcomingEvents, 0, 12) : [];
    $homeArticles = is_array($latestArticles ?? null) ? array_slice($latestArticles, 0, 3) : [];
@endphp

@section('title', 'RuangLari | Media Lari Indonesia, Program, Ticketing Event & Pacers')
@section('meta_title', 'RuangLari | Media Lari Indonesia, Program, Ticketing Event & Pacers')
@section('meta_description', 'Baca berita lari Indonesia, buat program latihan lari, cari jadwal dan tiket lomba, serta temukan pacer resmi. Untuk event organizer: platform ticketing event lari dengan registration page dan e-tiket QR.')
@section('meta_keywords', 'media lari indonesia, berita lari indonesia, tiket lomba lari, portal registrasi event lari, jasa ticketing event lari, buat program lari, pacer lari indonesia, ruang lari')
@section('canonical_url', url('/'))

@push('styles')
<link rel="preload" as="image" href="{{ $heroLcpUrl }}" fetchpriority="high" media="(min-width: 640px)">
<style>
    /* =====================================================================
       HERO SLIDER — Media / Buat Program / Portal Registrasi / Pacers
       Scoped to .rl27-hero--slider so the shared hero styles stay untouched.
       ===================================================================== */
    .rl27-hero--slider {
        display: flex;
        min-height: 560px;
        padding: 56px 0 64px;
    }
    .rl27-hero--slider .rl27-hero-inner {
        grid-template-columns: minmax(0, 1.45fr) minmax(260px, .52fr);
        align-items: end;
        gap: 44px;
    }

    /* Background crossfade layers */
    .rl27-hero--slider .rl27-hero-photo { z-index: -3; }
    .rl27-hero-bg {
        position: absolute;
        inset: 0;
        opacity: 0;
        transition: opacity .9s ease;
        will-change: opacity;
    }
    .rl27-hero-bg.is-active { opacity: 1; }
    .rl27-hero--slider .rl27-hero-bg img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center 42%;
        filter: saturate(.82) contrast(1.05);
        transform: scale(1.06);
        transition: transform 9s linear;
    }
    .rl27-hero-bg.is-active img { transform: scale(1); }

    /* Permanent H1 + slide counter */
    .rl27-hero--slider .rl27-hero-masthead {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 24px;
    }
    .rl27-hero--slider .rl27-hero-h1 {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        padding: 0;
        font-family: var(--rl27-mono);
        font-size: 12px;
        font-weight: 700;
        line-height: 1.4;
        letter-spacing: .19em;
        text-transform: uppercase;
        color: #dfe7e1;
    }
    .rl27-hero--slider .rl27-hero-h1::before {
        content: "";
        flex: none;
        width: 26px;
        height: 2px;
        background: var(--rl27-hero-accent);
    }
    .rl27-hero-count {
        flex: none;
        font-family: var(--rl27-mono);
        font-size: 10px;
        letter-spacing: .12em;
        color: #a6b2a9;
    }
    .rl27-hero-count b { color: #ffffff; font-weight: 700; }

    /* Text slides: stacked in one grid cell so the height never jumps */
    .rl27-hero-slides { display: grid; }
    .rl27-hero-slide {
        grid-area: 1 / 1;
        opacity: 0;
        visibility: hidden;
        transform: translateY(16px);
        pointer-events: none;
        transition: opacity .5s ease, transform .7s cubic-bezier(.2, .75, .2, 1), visibility 0s linear .6s;
    }
    .rl27-hero-slide.is-active {
        opacity: 1;
        visibility: visible;
        transform: none;
        pointer-events: auto;
        transition-delay: .08s, .08s, 0s;
    }
    .rl27-hero-kicker {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        font-family: var(--rl27-mono);
        font-size: 10px;
        font-weight: 600;
        letter-spacing: .16em;
        text-transform: uppercase;
        color: #c5d0c8;
    }
    .rl27-hero-kicker span {
        display: grid;
        place-items: center;
        width: 22px;
        height: 22px;
        border: 1px solid rgba(251, 252, 247, .32);
        border-radius: 50%;
        font-size: 9px;
        color: #ffffff;
    }
    .rl27-hero--slider .rl27-hero-slide h2 {
        margin: 14px 0 18px;
        font-family: var(--rl27-display);
        font-weight: 700;
        font-size: clamp(40px, 6vw, 80px);
        line-height: .96;
        letter-spacing: -.045em;
        color: #ffffff;
        max-width: 15ch;
        text-wrap: balance;
    }
    .rl27-hero--slider .rl27-hero-desc {
        margin: 0 0 26px;
        max-width: 54ch;
        color: #dbe3dd;
        font-size: 15px;
        line-height: 1.7;
    }

    /* Live counts, in normal flow under the hero. */
    .rl27-hero-facts {
        background: var(--rl27-card);
        border-bottom: 1px solid var(--rl27-line);
    }
    .rl27-hero-facts-inner {
        display: flex;
        align-items: baseline;
        gap: 40px;
        flex-wrap: wrap;
        padding: 16px 0;
    }
    .rl27-hero-fact {
        display: flex;
        align-items: baseline;
        gap: 8px;
    }
    .rl27-hero-fact strong {
        font-family: var(--rl27-display);
        font-weight: 700;
        font-size: 20px;
        font-variant-numeric: tabular-nums;
        color: var(--rl27-text);
    }
    .rl27-hero-fact span {
        font-family: var(--rl27-mono);
        font-size: 10px;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--rl27-secondary);
    }

    /* Navigator aside */
    .rl27-hero--slider .rl27-hero-aside {
        display: block;
        justify-self: end;
        width: min(100%, 300px);
        padding: 0;
        border-top: 0;
    }
    .rl27-hero-tabs {
        display: grid;
        margin: 14px 0 18px;
        border-top: 1px solid rgba(251, 252, 247, .18);
    }
    .rl27-hero-tab {
        position: relative;
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        min-height: 48px;
        padding: 11px 0 11px 14px;
        border: 0;
        border-bottom: 1px solid rgba(251, 252, 247, .14);
        background: none;
        color: #a6b2a9;
        text-align: left;
        cursor: pointer;
        transition: color .2s ease, padding-left .25s ease;
    }
    .rl27-hero-tab::before {
        content: "";
        position: absolute;
        left: 0;
        top: 50%;
        width: 2px;
        height: 0;
        background: var(--rl27-hero-accent);
        transform: translateY(-50%);
        transition: height .25s ease;
    }
    .rl27-hero-tab span {
        font-family: var(--rl27-mono);
        font-size: 9.5px;
        letter-spacing: .1em;
    }
    .rl27-hero-tab b {
        font-family: var(--rl27-display);
        font-size: 14px;
        font-weight: 600;
        letter-spacing: -.01em;
    }
    .rl27-hero-tab:hover { color: #ffffff; }
    .rl27-hero-tab.is-active { color: #ffffff; padding-left: 18px; }
    .rl27-hero-tab.is-active::before { height: 22px; }
    .rl27-hero-tab.is-active b { color: var(--rl27-hero-accent); }

    .rl27-hero-controls { display: flex; gap: 6px; }
    .rl27-hero-ctrl {
        width: 48px;
        height: 48px;
        display: grid;
        place-items: center;
        border: 1px solid rgba(251, 252, 247, .22);
        border-radius: 4px;
        background: rgba(10, 17, 13, .45);
        color: #dfe7e1;
        font-family: var(--rl27-mono);
        font-size: 12px;
        line-height: 1;
        cursor: pointer;
        transition: border-color .15s ease, color .15s ease, background-color .15s ease;
    }
    .rl27-hero-ctrl:hover {
        border-color: var(--rl27-hero-accent);
        color: var(--rl27-hero-accent);
    }
    .rl27-hero-ctrl[aria-pressed="true"] {
        background: var(--rl27-hero-accent);
        border-color: var(--rl27-hero-accent);
        color: var(--rl27-hero-accent-fg);
    }
    .rl27-hero-tab:focus-visible,
    .rl27-hero-ctrl:focus-visible {
        outline: 2px solid var(--rl27-hero-accent);
        outline-offset: 3px;
    }

    @media (max-width: 1080px) {
        .rl27-hero--slider .rl27-hero-inner {
            grid-template-columns: minmax(0, 1fr);
            gap: 26px;
        }
        .rl27-hero--slider .rl27-hero-aside {
            display: block;
            justify-self: start;
            width: 100%;
            max-width: 640px;
        }
        .rl27-hero-count { display: none; }
        .rl27-hero-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin: 14px 0 12px;
            border-top: 0;
        }
        .rl27-hero-tab {
            width: auto;
            padding: 8px 12px;
            border: 1px solid rgba(251, 252, 247, .22);
            border-radius: 4px;
        }
        .rl27-hero-tab::before { display: none; }
        .rl27-hero-tab.is-active {
            padding-left: 12px;
            border-color: var(--rl27-hero-accent);
            background: rgba(213, 255, 88, .12);
        }
    }

    @media (max-width: 640px) {
        .rl27-hero--slider { min-height: 0; padding: 32px 0 40px; }
        .rl27-hero--slider .rl27-hero-inner { gap: 20px; }
        .rl27-hero--slider .rl27-hero-slide h2 { font-size: clamp(30px, 8.6vw, 42px); }
        .rl27-hero-actions { gap: 8px; }
        .rl27-hero--slider .rl27-hero-actions .rl27-btn { width: 100%; }
        .rl27-hero-facts-inner { gap: 14px 22px; padding: 14px 0; }
        .rl27-hero-fact strong { font-size: 17px; }
    }

    /* ---------------------------------------------------- WARTA PILIHAN */
    .rl27-warta {
        padding: 34px 0 26px;
        background: var(--rl27-bg);
        border-bottom: 1px solid var(--rl27-line);
    }
    .rl27-warta-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 24px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }
    .rl27-warta-head h2 {
        margin: 10px 0 0;
        font-family: var(--rl27-display);
        font-size: clamp(22px, 2.6vw, 30px);
        font-weight: 700;
        line-height: 1.05;
        letter-spacing: -.04em;
        color: var(--rl27-text);
    }
    .rl27-warta-links {
        display: flex;
        gap: 18px;
    }
    .rl27-warta-links a {
        font-family: var(--rl27-mono);
        font-size: 10.5px;
        font-weight: 600;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--rl27-accent-text);
        text-decoration: none;
        border-bottom: 1px solid transparent;
        padding-bottom: 2px;
        transition: border-color .15s ease;
    }
    .rl27-warta-links a:hover { border-color: currentColor; }

    .rl27-warta-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.25fr) minmax(0, .85fr) minmax(0, 1fr);
        gap: 14px;
        align-items: stretch;
    }
    .rl27-warta-card {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: var(--rl27-card);
        border: 1px solid var(--rl27-line);
        border-radius: 0.5rem;
        transition: border-color .18s ease;
    }
    .rl27-warta-card:hover { border-color: var(--rl27-accent-text); }
    .rl27-warta-thumb {
        display: block;
        position: relative;
        overflow: hidden;
        aspect-ratio: 16 / 9;
        background: var(--rl27-card-2);
    }
    .rl27-warta-card.is-lead .rl27-warta-thumb { aspect-ratio: 16 / 8; }
    .rl27-warta-thumb img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform .4s var(--rl27-ease);
    }
    .rl27-warta-card:hover .rl27-warta-thumb img { transform: scale(1.03); }
    .rl27-warta-body {
        padding: 14px 16px 16px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .rl27-warta-tag {
        font-family: var(--rl27-mono);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--rl27-accent-text);
    }
    .rl27-warta-card h3,
    .rl27-warta-list a {
        margin: 0;
        font-family: var(--rl27-display);
        font-weight: 700;
        letter-spacing: -.025em;
        line-height: 1.22;
        color: var(--rl27-text);
        text-decoration: none;
    }
    .rl27-warta-card h3 { font-size: 17px; }
    .rl27-warta-card.is-lead h3 { font-size: clamp(19px, 2vw, 23px); }
    .rl27-warta-card h3 a:hover,
    .rl27-warta-list a:hover { color: var(--rl27-accent-text); }
    .rl27-warta-meta {
        margin: 0;
        font-size: 11px;
        color: var(--rl27-muted);
    }
    .rl27-warta-list {
        margin: 0;
        padding: 0;
        list-style: none;
        display: grid;
        gap: 0;
        background: var(--rl27-card);
        border: 1px solid var(--rl27-line);
        border-radius: 0.5rem;
    }
    .rl27-warta-list li {
        display: grid;
        gap: 5px;
        padding: 13px 15px;
        border-bottom: 1px solid var(--rl27-line);
    }
    .rl27-warta-list li:last-child { border-bottom: 0; }
    .rl27-warta-list a { font-size: 14px; }
    .rl27-warta-empty {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        padding: 18px 20px;
        background: var(--rl27-card);
        border: 1px dashed var(--rl27-line-strong);
        border-radius: 0.5rem;
    }
    .rl27-warta-empty p {
        margin: 0;
        font-size: 13px;
        color: var(--rl27-secondary);
    }
    .rl27-warta-empty a {
        font-family: var(--rl27-mono);
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--rl27-accent-text);
        text-decoration: none;
        border-bottom: 1px solid currentColor;
    }

    /* -------------------------------------- ORGANIZER: TICKETING & RACE */
    .rl27-org {
        margin-top: 16px;
        padding: 24px;
        border: 1px solid var(--rl27-line);
        border-radius: 0.5rem;
        background: var(--rl27-card-2);
    }
    .rl27-org-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 18px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .rl27-org-head h3 {
        margin: 0;
        font-family: var(--rl27-display);
        font-size: 18px;
        font-weight: 700;
        letter-spacing: -.02em;
        color: var(--rl27-text);
    }
    .rl27-org-head p {
        margin: 0;
        font-size: 12.5px;
        line-height: 1.6;
        color: var(--rl27-secondary);
        max-width: 420px;
    }
    .rl27-org-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .rl27-org-card {
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: var(--rl27-card);
        border: 1px solid var(--rl27-line);
        border-radius: 0.5rem;
        color: var(--rl27-accent-text);
        transition: border-color .18s ease;
    }
    .rl27-org-card:hover { border-color: var(--rl27-accent-text); }

    .rl27-org-visual {
        background: var(--rl27-ink);
        color: var(--rl27-accent);
        aspect-ratio: 16 / 6;
        min-height: 150px;
        overflow: hidden;
    }
    .rl27-org-visual svg {
        display: block;
        width: 100%;
        height: 100%;
    }
    .rl27-org-body {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
        padding: 16px;
        color: var(--rl27-text);
    }
    .rl27-org-body h4 {
        margin: 0;
        font-family: var(--rl27-display);
        font-size: 17px;
        font-weight: 700;
        letter-spacing: -.02em;
        color: var(--rl27-text);
    }
    .rl27-org-body p {
        margin: 0;
        font-size: 12.5px;
        line-height: 1.65;
        color: var(--rl27-secondary);
    }
    .rl27-org-list {
        display: grid;
        gap: 4px;
        margin: 2px 0 0;
        padding: 0;
        list-style: none;
        font-family: var(--rl27-mono);
        font-size: 10px;
        letter-spacing: .03em;
        color: var(--rl27-muted);
    }
    .rl27-org-list li::before {
        content: "";
        display: inline-block;
        width: 5px;
        height: 5px;
        margin-right: 6px;
        vertical-align: middle;
        background: var(--rl27-accent-text);
    }
    .rl27-org-cta { margin-top: auto; }
    .rl27-service-tile {
        background: var(--rl27-card);
        color: var(--rl27-text);
        min-height: 290px;
    }
    .rl27-service-tile--ticketing {
        --rl27-text: #101713;
        --rl27-secondary: #46574a;
        --rl27-accent-text: #294d3b;
        --rl27-line: #c7cbbd;
        background: #e7e8df;
    }
    .rl27-service-tile--timing {
        --rl27-text: #fbfcf7;
        --rl27-secondary: #e0e8df;
        --rl27-accent-text: #d5ff58;
        --rl27-line: #557361;
        background: #294d3b;
    }
    .rl27-service-tile .rl27-btn-outline {
        color: var(--rl27-text);
        border-color: var(--rl27-line);
    }
    .rl27-service-tile .rl27-btn-outline:hover {
        background: var(--rl27-text);
        color: var(--rl27-card);
    }
    .rl27-service-tile--ticketing { --rl27-card: #e7e8df; }
    .rl27-service-tile--timing { --rl27-card: #294d3b; }
    .rl27-home-ribbon {
        position: relative;
        background: #18221c;
        color: #f1f0e9;
        padding-right: 64px;
    }
    .rl27-home-ribbon .rl27-ticker-track {
        width: max-content;
        gap: 0;
        animation-duration: 80s;
    }
    .rl27-home-ribbon .rl27-ticker-item {
        justify-content: space-around;
        min-width: 100vw;
        padding-right: 28px;
    }
    .rl27-home-ribbon .rl27-ticker-item i { color: #d5ff58; font-style: normal; }
    .rl27-home-ribbon:hover .rl27-ticker-track,
    .rl27-home-ribbon:focus-within .rl27-ticker-track,
    .rl27-home-ribbon.is-paused .rl27-ticker-track { animation-play-state: paused; }
    .rl27-ribbon-pause {
        position: absolute;
        inset: 0 0 0 auto;
        width: 64px;
        min-height: 44px;
        background: #18221c;
        color: #f1f0e9;
        border: 0;
        cursor: pointer;
        font-size: 12px;
    }
    .rl27-ribbon-pause:hover { text-decoration: underline; }
    .rl27-ribbon-pause:focus-visible { outline: 2px solid #d5ff58; outline-offset: -4px; }
    @media (max-width: 640px), (prefers-reduced-motion: reduce) {
        .rl27-home-ribbon { padding-right: 0; }
        .rl27-home-ribbon .rl27-ticker-track { animation: none; width: 100%; }
        .rl27-home-ribbon .rl27-ticker-item { min-width: 0; width: 100%; gap: 8px; padding: 0 12px; font-size: 9px; letter-spacing: .02em; }
        .rl27-home-ribbon .rl27-ticker-item[aria-hidden],
        .rl27-home-ribbon .rl27-ribbon-pause { display: none; }
    }
    .rl27-service-tile .rl27-org-body {
        display: contents;
    }
    .rl27-service-tile .rl27-org-body h3 {
        max-width: 19ch;
        margin-right: 72px;
    }
    .rl27-service-tile .rl27-org-body p {
        font-size: 13px;
        max-width: 42ch;
    }
    .rl27-service-tile .rl27-org-visual {
        position: absolute;
        right: 12px;
        top: 16px;
        width: 94px;
        height: 64px;
        min-height: 0;
        background: transparent;
        color: var(--rl27-accent-text);
    }
    .rl27-service-tile .rl27-org-list { display: none; }
    .rl27-service-tile .rl27-org-cta {
        align-self: flex-start;
        margin-top: 24px;
        width: auto;
        max-width: 100%;
    }
    .rl27-service-tile svg * { animation: none; }
    .rl27-service-tile .org-ticket-pulse,
    .rl27-service-tile .org-pay-check { stroke-dashoffset: 0; }
    .rl27-service-tile:hover .org-pay-check {
        animation: org-pay-confirm .7s ease both;
    }
    .rl27-service-tile:hover .org-runner-a {
        animation: org-run-top .7s ease both;
    }
    .rl27-hero--slider::before {
        background: linear-gradient(90deg, rgba(10,17,13,.94), rgba(10,17,13,.72) 48%, rgba(10,17,13,.24)),
                    linear-gradient(0deg, rgba(10,17,13,.9), transparent 40%);
    }
    @media (min-width: 1081px) {
        #ecosystem .rl27-ecosystem-grid { grid-template-rows: auto; }
        .rl27-service-tile:last-child { grid-column: span 2; }
        .rl27-service-tile:last-child .rl27-org-visual {
            width: 180px;
            height: 110px;
            top: 30px;
            right: 26px;
        }
        .rl27-service-tile:last-child .rl27-org-body p { max-width: 55%; }
    }

    /* Motion tells one story per card: a confirmed payment, and runners reaching the line. */
    .org-ticket-pulse {
        stroke-dasharray: 380;
        stroke-dashoffset: 380;
        animation: org-ticket-trace 6s var(--rl27-ease) infinite;
    }
    .org-qr { transform-origin: 12px 12px; animation: org-qr-scan 3.4s ease-in-out infinite; }
    .org-pay-check {
        stroke-dasharray: 18;
        stroke-dashoffset: 18;
        animation: org-pay-confirm 6s ease-in-out infinite;
    }
    .org-runner-a, .org-runner-b { animation-duration: 5s; animation-timing-function: cubic-bezier(.45, .05, .3, 1); animation-iteration-count: infinite; }
    .org-runner-a { animation-name: org-run-top; }
    .org-runner-b { animation-name: org-run-bottom; }

    @keyframes org-ticket-trace {
        0%, 12% { stroke-dashoffset: 380; }
        55%, 72% { stroke-dashoffset: 0; }
        100% { stroke-dashoffset: -380; }
    }
    @keyframes org-qr-scan {
        0%, 40%, 100% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.14); opacity: .7; }
    }
    @keyframes org-pay-confirm {
        0%, 52% { stroke-dashoffset: 18; }
        68%, 100% { stroke-dashoffset: 0; }
    }
    @keyframes org-run-top {
        0% { transform: translateX(0); }
        75%, 100% { transform: translateX(214px); }
    }
    @keyframes org-run-bottom {
        0%, 8% { transform: translateX(0); }
        84%, 100% { transform: translateX(214px); }
    }

    @media (max-width: 1080px) {
        .rl27-org-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 640px) {
        .rl27-org { padding: 18px; }
        .rl27-org-head { flex-direction: column; gap: 6px; }
        .rl27-org-visual { aspect-ratio: 16 / 8; }
        .rl27-org-cta { width: 100%; }
    }
    @media (prefers-reduced-motion: reduce) {
        .rl27-service-tile:hover svg * { animation: none; }
        .org-ticket-pulse,
        .org-qr,
        .org-pay-check,
        .org-runner-a,
        .org-runner-b { animation: none; }
        .org-ticket-pulse { stroke-dashoffset: 0; }
        .org-pay-check { stroke-dashoffset: 0; }
    }

    @media (max-width: 1080px) {
        .rl27-warta-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        .rl27-warta-list { grid-column: 1 / -1; }
    }
    @media (max-width: 640px) {
        .rl27-warta { padding: 26px 0 20px; }
        .rl27-warta-grid { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        .rl27-warta-card.is-lead .rl27-warta-thumb { aspect-ratio: 16 / 9; }
        .rl27-warta-card h3,
        .rl27-warta-card.is-lead h3 { font-size: 16px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .rl27-hero-bg,
        .rl27-hero--slider .rl27-hero-bg img,
        .rl27-hero-slide,
        .rl27-hero-tab,
        .rl27-hero-ctrl {
            transition: none !important;
        }
        .rl27-hero-bg img { transform: none !important; }
    }
</style>
@endpush

@section('content')
<div class="rl27-page pt-0">
    <div class="rl27-scroll-progress" id="rl27HomeProgress" aria-hidden="true"></div>

    {{-- =========================================================
        HERO: MEDIA / PROGRAM / REGISTRASI / PACERS SLIDER
    ========================================================== --}}
    <section class="rl27-hero rl27-hero--slider" id="home"
             aria-roledescription="karusel"
             aria-label="Sorotan RuangLari"
             data-hero-carousel
             data-hero-interval="7000">
        <div class="rl27-hero-photo" aria-hidden="true">
            @foreach($heroSlideImages as $bgIndex => $bgImage)
                <div class="rl27-hero-bg {{ $bgIndex === 0 ? 'is-active' : '' }}" data-hero-bg="{{ $bgIndex }}">
                    <img src="{{ $bgImage }}"
                         alt=""
                         width="1600"
                         height="900"
                         decoding="async"
                         onerror="this.onerror=null;this.src='{{ $heroLcpUrl }}';"
                         @if($bgIndex === 0) fetchpriority="high" @else loading="lazy" @endif>
                </div>
            @endforeach
        </div>

        <div class="rl27-container rl27-hero-inner">
            <div class="rl27-hero-main">
                {{-- Permanent H1 for SEO: never swapped by the slider --}}
                <div class="rl27-hero-masthead">
                    <h1 class="rl27-hero-h1" id="hero-title">Media &amp; Platform Lari Indonesia</h1>
                    <span class="rl27-hero-count" aria-hidden="true">
                        <b data-hero-current>01</b> / {{ str_pad((string) $heroSlideCount, 2, '0', STR_PAD_LEFT) }}
                    </span>
                </div>

                <div class="rl27-hero-slides">
                    @foreach($heroSlideContent as $slideIndex => $slide)
                        <article class="rl27-hero-slide {{ $slideIndex === 0 ? 'is-active' : '' }}"
                                 data-hero-slide="{{ $slideIndex }}"
                                 role="group"
                                 aria-roledescription="sorotan"
                                 aria-label="{{ $slideIndex + 1 }} dari {{ $heroSlideCount }}: {{ $slide['label'] }}"
                                 @if($slideIndex !== 0) aria-hidden="true" @endif>
                            <span class="rl27-hero-kicker">
                                <span>{{ str_pad((string) ($slideIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                {{ $slide['label'] }}
                            </span>
                            <h2>{{ $slide['title'] }}</h2>
                            <p class="rl27-hero-desc">{{ $slide['desc'] }}</p>
                            <div class="rl27-hero-actions">
                                <a class="rl27-btn rl27-btn-hero" href="{{ $slide['primary']['url'] }}">
                                    {{ $slide['primary']['label'] }} <span class="rl27-arrow">&nearr;</span>
                                </a>
                                <a class="rl27-btn rl27-btn-hero-outline" href="{{ $slide['secondary']['url'] }}">
                                    {{ $slide['secondary']['label'] }} <span class="rl27-arrow">&nearr;</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>

            <aside class="rl27-hero-aside rl27-hero-nav" aria-label="Navigasi hero">
                <div class="rl27-hero-aside-label">Jelajahi</div>

                <div class="rl27-hero-tabs" role="group" aria-label="Pilih sorotan">
                    @foreach($heroSlideContent as $tabIndex => $slide)
                        <button type="button"
                                class="rl27-hero-tab {{ $tabIndex === 0 ? 'is-active' : '' }}"
                                data-hero-to="{{ $tabIndex }}"
                                aria-current="{{ $tabIndex === 0 ? 'true' : 'false' }}">
                            <span>{{ str_pad((string) ($tabIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <b>{{ $slide['label'] }}</b>
                        </button>
                    @endforeach
                </div>

                <div class="rl27-hero-controls">
                    <button type="button" class="rl27-hero-ctrl" data-hero-prev aria-label="Sorotan sebelumnya">
                        <span aria-hidden="true">&larr;</span>
                    </button>
                    <button type="button" class="rl27-hero-ctrl" data-hero-pause aria-label="Jeda pergantian otomatis" aria-pressed="false">
                        <span aria-hidden="true" data-hero-pause-icon>&#10074;&#10074;</span>
                    </button>
                    <button type="button" class="rl27-hero-ctrl" data-hero-next aria-label="Sorotan berikutnya">
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </div>
            </aside>
        </div>

    </section>

    {{-- Counts sit below the hero, not over it: on mobile the old overlay covered
         the newest links. Values are live counts, so they are only shown when real. --}}
    @if($eventsCount || $communitiesCount || $runnersCount)
        <div class="rl27-hero-facts">
            <div class="rl27-container rl27-hero-facts-inner">
                @if($eventsCount)
                    <div class="rl27-hero-fact">
                        <strong>{{ number_format($eventsCount) }}</strong>
                        <span>Event terdaftar</span>
                    </div>
                @endif
                @if($communitiesCount)
                    <div class="rl27-hero-fact">
                        <strong>{{ number_format($communitiesCount) }}</strong>
                        <span>Komunitas</span>
                    </div>
                @endif
                @if($runnersCount)
                    <div class="rl27-hero-fact">
                        <strong>{{ number_format($runnersCount) }}</strong>
                        <span>Pelari terhubung</span>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- =========================================================
        01 / WARTA PILIHAN (event & editorial terbaru)
    ========================================================== --}}
    @if($wartaLead->isNotEmpty())
        @php
            $wartaLeadItem = $wartaLead->first();
            $wartaSecond = $wartaLead->get(1);
        @endphp
        <section class="rl27-warta" aria-labelledby="warta-title">
            <div class="rl27-container">
                <div class="rl27-warta-head">
                    <div>
                        <span class="rl27-eyebrow">Baru di RuangLari</span>
                        <h2 id="warta-title">Event dan berita lari terbaru.</h2>
                    </div>
                    <div class="rl27-warta-links">
                        <a href="{{ route('events.index') }}">Semua event</a>
                        <a href="{{ route('blog.index') }}">Semua berita</a>
                    </div>
                </div>

                <div class="rl27-warta-grid">
                    <article class="rl27-warta-card is-lead">
                        <a class="rl27-warta-thumb" href="{{ $wartaLeadItem['url'] }}" aria-label="{{ $wartaLeadItem['title'] }}">
                            <img src="{{ $wartaLeadItem['image'] }}" alt="" width="960" height="540" loading="eager" decoding="async"
                                 onerror="this.onerror=null;this.src='{{ $heroLcpUrl }}';">
                        </a>
                        <div class="rl27-warta-body">
                            <span class="rl27-warta-tag">{{ $wartaLeadItem['tag'] }}</span>
                            <h3><a href="{{ $wartaLeadItem['url'] }}">{{ $wartaLeadItem['title'] }}</a></h3>
                            <p class="rl27-warta-meta">{{ $wartaLeadItem['meta'] }} &middot; {{ $wartaLeadItem['date'] }}</p>
                        </div>
                    </article>

                    @if($wartaSecond)
                        <article class="rl27-warta-card">
                            <a class="rl27-warta-thumb" href="{{ $wartaSecond['url'] }}" aria-label="{{ $wartaSecond['title'] }}">
                                <img src="{{ $wartaSecond['image'] }}" alt="" width="640" height="420" loading="eager" decoding="async"
                                     onerror="this.onerror=null;this.src='{{ $heroLcpUrl }}';">
                            </a>
                            <div class="rl27-warta-body">
                                <span class="rl27-warta-tag">{{ $wartaSecond['tag'] }}</span>
                                <h3><a href="{{ $wartaSecond['url'] }}">{{ $wartaSecond['title'] }}</a></h3>
                                <p class="rl27-warta-meta">{{ $wartaSecond['meta'] }} &middot; {{ $wartaSecond['date'] }}</p>
                            </div>
                        </article>
                    @endif

                    @if($wartaRest->isNotEmpty())
                        <ul class="rl27-warta-list">
                            @foreach($wartaRest as $item)
                                <li>
                                    <span class="rl27-warta-tag">{{ $item['tag'] }}</span>
                                    <a href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                                    <span class="rl27-warta-meta">{{ $item['meta'] }} &middot; {{ $item['date'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </section>
    @else
        <section class="rl27-warta" aria-labelledby="warta-empty-title">
            <div class="rl27-container">
                <div class="rl27-warta-head">
                    <div>
                        <span class="rl27-eyebrow">Baru di RuangLari</span>
                        <h2 id="warta-empty-title">Event dan berita lari terbaru.</h2>
                    </div>
                </div>
                <div class="rl27-warta-empty">
                    <p>Belum ada event atau berita yang bisa ditampilkan saat ini.</p>
                    <a href="{{ route('events.index') }}">Buka kalender lomba</a>
                </div>
            </div>
        </section>
    @endif

    {{-- =========================================================
        MARQUEE VALUE TICKER
    ========================================================== --}}
    <div class="rl27-ticker rl27-home-ribbon" aria-label="Nilai RuangLari">
        <div class="rl27-ticker-track">
            @for($tk = 0; $tk < 2; $tk++)
                <div class="rl27-ticker-item" @if($tk === 1) aria-hidden="true" @endif>
                    <span>Run together</span>
                    <i aria-hidden="true">&bull;</i>
                    <span>Train smarter</span>
                    <i aria-hidden="true">&bull;</i>
                    <span>Race better</span>
                </div>
            @endfor
        </div>
        <button type="button" class="rl27-ribbon-pause" aria-label="Jeda gerakan sabuk" aria-pressed="false"
                onclick="const paused = this.parentElement.classList.toggle('is-paused'); this.setAttribute('aria-pressed', String(paused)); this.setAttribute('aria-label', paused ? 'Lanjutkan gerakan sabuk' : 'Jeda gerakan sabuk'); this.textContent = paused ? 'Putar' : 'Jeda';">Jeda</button>
    </div>

    {{-- =========================================================
        02 / The ecosystem
    ========================================================== --}}
    <section class="rl27-section" id="ecosystem">
        <div class="rl27-container">
            <div class="rl27-section-head">
                <div>
                    <div class="rl27-eyebrow">01 / The ecosystem</div>
                    <h2>Everything running.<br><span style="color: var(--rl27-accent-text);">In one place.</span></h2>
                </div>
                <p>Lebih dari sekadar kalender lomba. RuangLari menyatukan training lab, kalender race, challenge, rute GPX, komunitas, dan journal dalam satu pengalaman.</p>
            </div>

            <div class="rl27-ecosystem-grid">
                {{-- Tile 1: Training Lab (2 cols wide) --}}
                <article class="rl27-tile rl27-tile--training">
                    <div>
                        <div class="rl27-tile-kicker">01 / Training &amp; performance</div>
                        <h3>Train with a plan. Not a guess.</h3>
                        <p>Kenali kapasitas aerobikmu, hitung zona pace yang akurat, dan bangun program latihan 5K hingga marathon secara gratis.</p>
                        <a class="rl27-tile-link" href="{{ route('programs.realistic') }}">
                            Buat Program Lari <b>&nearr;</b>
                        </a>
                    </div>
                    <div class="rl27-pace-panel" aria-label="Contoh zona pace latihan">
                        <div class="rl27-pace-head">
                            <span>Training snapshot</span>
                            <strong>ZONA PACE</strong>
                        </div>
                        <div class="rl27-pace-val">05:12 <small>/km</small></div>
                        <div class="rl27-pace-bars">
                            <div class="rl27-pace-bar">
                                <span>EASY</span>
                                <div class="track"><div class="fill" style="width: 78%"></div></div>
                                <span>05:45</span>
                            </div>
                            <div class="rl27-pace-bar">
                                <span>TEMPO</span>
                                <div class="track"><div class="fill" style="width: 61%"></div></div>
                                <span>04:50</span>
                            </div>
                            <div class="rl27-pace-bar">
                                <span>INTERVAL</span>
                                <div class="track"><div class="fill" style="width: 44%"></div></div>
                                <span>04:18</span>
                            </div>
                        </div>
                    </div>
                </article>

                {{-- Tile 2: Race Calendar --}}
                <article class="rl27-tile rl27-tile--race">
                    <div>
                        <div class="rl27-tile-kicker">02 / Race calendar</div>
                        <h3>Your next start line is out there.</h3>
                        <p>Jelajahi agenda road race, trail run, dan fun run dari berbagai kota di Indonesia.</p>
                    </div>
                    <div class="rl27-race-mini" aria-hidden="true"><span>26.2</span></div>
                    <a class="rl27-tile-link" href="{{ route('events.index') }}">
                        Buka Kalender Race <b>&nearr;</b>
                    </a>
                </article>

                {{-- Tile 3: Run Connect & Challenges --}}
                <article class="rl27-tile rl27-tile--connect">
                    <div>
                        <div class="rl27-tile-kicker">03 / Run connect &amp; challenge</div>
                        <h3>Good miles.<br>Better company.</h3>
                        <p>Temukan teman lari di kotamu, sewa pacer untuk lomba atau latihan, atau ikuti challenge terverifikasi Strava dengan deposit 100% refundable.</p>
                        <div class="rl27-connect-avatars">
                            <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&q=80" alt="Anggota komunitas pelari" width="34" height="34" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/profile/17.jpg') }}';">
                            <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=100&q=80" alt="Anggota komunitas pelari" width="34" height="34" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/profile/10.jpg') }}';">
                            <img src="https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?w=100&q=80" alt="Anggota komunitas pelari" width="34" height="34" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('images/profile/11.jpg') }}';">
                            <span>+{{ number_format($runnersCount ?: 7700) }} pelari</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <a class="rl27-tile-link" href="{{ route('run-connect.index') }}">
                            Run Connect <b>&nearr;</b>
                        </a>
                        <a class="rl27-tile-link" href="{{ route('challenges.index') }}">
                            Challenge <b>&nearr;</b>
                        </a>
                        <a class="rl27-tile-link" href="{{ route('pacer.index') }}">
                            Cari Pacer <b>&nearr;</b>
                        </a>
                    </div>
                </article>

                {{-- Tile 4: Route Library --}}
                <article class="rl27-tile rl27-tile--route">
                    <div>
                        <div class="rl27-tile-kicker">04 / Route library</div>
                        <h3>Know the route before the run.</h3>
                        <p>Jelajahi profil elevasi, jarak akurat, dan file GPX dari pelari seluruh Indonesia.</p>
                    </div>
                    <div class="rl27-route-art" aria-hidden="true">
                        <svg viewBox="0 0 220 110">
                            <path d="M4 84 C35 82 28 22 67 35 S91 93 121 69 149 12 178 32 196 63 216 8"/>
                            <circle cx="4" cy="84" r="5"/>
                            <circle cx="216" cy="8" r="5"/>
                        </svg>
                    </div>
                    <a class="rl27-tile-link" href="{{ route('gpx.index') }}">
                        Eksplorasi Rute GPX <b>&nearr;</b>
                    </a>
                </article>

                {{-- Tile 5: Running Gear / Marketplace --}}
                <article class="rl27-tile rl27-tile--gear rl-keep-dark">
                    <div class="rl27-tile-bg" aria-hidden="true">
                        <img src="https://images.unsplash.com/photo-1533561052604-c3beb6d55b8d?w=900&q=85"
                             alt="Perlengkapan lari RuangLari"
                             width="640"
                             height="420"
                             loading="lazy"
                             onerror="this.onerror=null; this.src='{{ asset('images/hero/runner-hero.jpg') }}';">
                    </div>
                    <div>
                        <div class="rl27-tile-kicker">05 / Running gear</div>
                        <h3>Gear that keeps you moving.</h3>
                        <p>Temukan sepatu lari, jam GPS, dan perlengkapan baru maupun pre-loved dari sesama pelari.</p>
                    </div>
                    <a class="rl27-tile-link" href="{{ route('marketplace.index') }}">
                        Buka Marketplace <b>&nearr;</b>
                    </a>
                </article>
                    <article class="rl27-tile rl27-service-tile rl27-service-tile--ticketing">
                        <div class="rl27-org-visual" aria-hidden="true">
                            <svg viewBox="0 0 320 170" preserveAspectRatio="xMidYMid slice" focusable="false">
                                <defs>
                                    <pattern id="org-ticket-noise" width="6" height="6" patternUnits="userSpaceOnUse">
                                        <path d="M0 6 L6 0" stroke="currentColor" stroke-width=".5" opacity=".25"/>
                                    </pattern>
                                </defs>
                                <rect width="320" height="170" fill="currentColor" opacity=".04"/>
                                <g class="org-ticket" transform="translate(34 30)">
                                    <rect width="176" height="110" rx="8" fill="currentColor" opacity=".1"/>
                                    <rect class="org-ticket-pulse" width="176" height="110" rx="8" fill="none" stroke="currentColor" stroke-width="1.4"/>
                                    <line x1="128" y1="8" x2="128" y2="102" stroke="currentColor" stroke-dasharray="4 5" stroke-width="1.2" opacity=".55"/>
                                    <rect x="16" y="18" width="64" height="9" rx="2" fill="currentColor" opacity=".75"/>
                                    <rect x="16" y="34" width="42" height="6" rx="2" fill="currentColor" opacity=".4"/>
                                    <rect x="16" y="60" width="88" height="6" rx="2" fill="currentColor" opacity=".28"/>
                                    <rect x="16" y="72" width="70" height="6" rx="2" fill="currentColor" opacity=".28"/>
                                    <g class="org-qr" transform="translate(138 22)">
                                        <rect width="24" height="24" rx="3" fill="none" stroke="currentColor" stroke-width="1.6"/>
                                        <rect x="4" y="4" width="6" height="6" fill="currentColor"/>
                                        <rect x="14" y="4" width="6" height="6" fill="currentColor"/>
                                        <rect x="4" y="14" width="6" height="6" fill="currentColor"/>
                                        <rect x="14" y="14" width="3" height="3" fill="currentColor"/>
                                        <rect x="19" y="19" width="1.5" height="1.5" fill="currentColor"/>
                                    </g>
                                    <text x="138" y="62" font-family="monospace" font-size="7" fill="currentColor" opacity=".7">E-TIKET</text>
                                    <text x="16" y="98" font-family="monospace" font-size="7" fill="currentColor" opacity=".55">RACE PACK READY</text>
                                </g>
                                <g class="org-pay" transform="translate(196 96)">
                                    <rect width="112" height="42" rx="8" fill="currentColor" opacity=".14"/>
                                    <rect width="112" height="42" rx="8" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".5"/>
                                    <circle cx="22" cy="21" r="11" fill="none" stroke="currentColor" stroke-width="1.4" opacity=".8"/>
                                    <path class="org-pay-check" d="M17 21.5 L20.5 25 L28 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <rect x="42" y="12" width="54" height="6" rx="2" fill="currentColor" opacity=".6"/>
                                    <rect x="42" y="24" width="34" height="6" rx="2" fill="currentColor" opacity=".35"/>
                                </g>
                            </svg>
                        </div>

                        <div class="rl27-org-body">
                            <div class="rl27-tile-kicker">06 / Ticketing</div>
                            <h3>Pendaftaran dan e-tiket QR.</h3>
                            <p>Terbitkan halaman pendaftaran lomba dengan pembayaran otomatis, lalu kirim e-tiket QR dan nomor BIB ke peserta.</p>
                            <ul class="rl27-org-list">
                                <li>Pembayaran QRIS dan virtual account</li>
                                <li>E-tiket QR untuk race pack collection</li>
                            </ul>
                            <a class="rl27-btn rl27-btn-outline rl27-org-cta" href="{{ route('eo.landing') }}">
                                Buat registration page lomba
                            </a>
                        </div>
                    </article>

                    <article class="rl27-tile rl27-service-tile rl27-service-tile--timing">
                        <div class="rl27-org-visual" aria-hidden="true">
                            <svg viewBox="0 0 320 170" preserveAspectRatio="xMidYMid slice" focusable="false">
                                <rect width="320" height="170" fill="currentColor" opacity=".04"/>
                                <g transform="translate(34 40)" opacity=".4">
                                    <line x1="0" y1="0" x2="252" y2="0" stroke="currentColor" stroke-width="1" stroke-dasharray="3 6"/>
                                    <line x1="0" y1="60" x2="252" y2="60" stroke="currentColor" stroke-width="1" stroke-dasharray="3 6"/>
                                </g>
                                <g class="org-split" transform="translate(34 40)">
                                    <line x1="0" y1="0" x2="252" y2="0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                    <circle class="org-runner-a" cx="0" cy="0" r="5" fill="currentColor"/>
                                    <circle class="org-runner-b" cx="0" cy="60" r="5" fill="currentColor" opacity=".55"/>
                                </g>
                                <g transform="translate(34 118)">
                                    <rect width="252" height="30" rx="6" fill="currentColor" opacity=".1"/>
                                    <text x="12" y="19" font-family="monospace" font-size="9" fill="currentColor" opacity=".75">CATAT WAKTU FINIS</text>
                                    <rect x="196" y="10" width="44" height="10" rx="2" fill="currentColor" opacity=".55"/>
                                </g>
                                <g transform="translate(34 28)">
                                    <text x="0" y="0" font-family="monospace" font-size="7" fill="currentColor" opacity=".5">RACE MASTER PRO</text>
                                </g>
                            </svg>
                        </div>

                        <div class="rl27-org-body">
                            <div class="rl27-tile-kicker">07 / Race management</div>
                            <h3>Waktu finis dan hasil lomba.</h3>
                            <p>Kelola sesi lomba, catat waktu finis, dan publikasikan klasemen dengan Race Master Pro.</p>
                            <ul class="rl27-org-list">
                                <li>Sesi dan kategori lomba terpusat</li>
                                <li>Halaman hasil yang bisa dibagikan</li>
                            </ul>
                            <a class="rl27-btn rl27-btn-outline rl27-org-cta" href="{{ route('tools.race-master') }}">
                                Buka Race Master Pro
                            </a>
                        </div>
                    </article>
            </div>
        </div>
    </section>

    {{-- =========================================================
        04 / TRAINING LAB + INTERACTIVE VDOT QUICK CALCULATOR
    ========================================================== --}}
    <section class="rl27-section rl27-section--ink" id="vdot-section">
        <div class="rl27-container rl27-split-2col">
            <div>
                <div class="rl27-eyebrow rl27-eyebrow--light">02 / Training lab</div>
                <h2 class="mt-4 font-bold text-white" style="font-family: var(--rl27-display); font-size: clamp(36px, 5vw, 66px); line-height: .94; letter-spacing: -.045em;">
                    Make every<br>kilometer <span style="color: var(--rl27-hero-accent);">count.</span>
                </h2>
                <p class="mt-5 text-sm leading-relaxed text-slate-300 max-w-md">
                    Latihan yang efektif bukan soal berlari paling keras setiap hari. Masukkan catatan waktu terakhirmu untuk memperkirakan zona Easy, Tempo, dan Interval, lalu susun rencana latihan yang realistis.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a class="rl27-btn rl27-btn-hero" href="{{ route('calculator') }}">
                        Buka Kalkulator Lengkap <span class="rl27-arrow">&nearr;</span>
                    </a>
                    <a class="rl27-btn rl27-btn-hero-outline" href="{{ route('tools.index') }}">
                        Semua Running Tools
                    </a>
                </div>
            </div>

            <div class="rl27-perf-ui" aria-label="Kalkulator cepat VDOT dan zona pace">
                <div class="flex items-center justify-between gap-3 border-b border-slate-800 pb-4">
                    <strong class="text-sm font-bold text-white" style="font-family: var(--rl27-display);">Quick VDOT &amp; Pace Estimator</strong>
                    <span class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">INTERAKTIF</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-4">
                    <div>
                        <label for="rl27-vdot-dist" class="block text-[11px] rl27-mono text-slate-400 mb-1">Jarak Uji</label>
                        <select id="rl27-vdot-dist" class="w-full min-h-[42px] px-3 rounded-md bg-slate-950 border border-slate-700 text-xs font-semibold text-white">
                            <option value="5">5K (5 km)</option>
                            <option value="10" selected>10K (10 km)</option>
                            <option value="21.0975">Half Marathon</option>
                        </select>
                    </div>
                    <div>
                        <label for="rl27-vdot-min" class="block text-[11px] rl27-mono text-slate-400 mb-1">Menit</label>
                        <input id="rl27-vdot-min" type="number" min="12" max="240" value="48" class="w-full min-h-[42px] px-3 rounded-md bg-slate-950 border border-slate-700 text-xs font-mono font-bold text-white">
                    </div>
                    <div>
                        <label for="rl27-vdot-sec" class="block text-[11px] rl27-mono text-slate-400 mb-1">Detik</label>
                        <input id="rl27-vdot-sec" type="number" min="0" max="59" value="30" class="w-full min-h-[42px] px-3 rounded-md bg-slate-950 border border-slate-700 text-xs font-mono font-bold text-white">
                    </div>
                </div>

                <div class="rl27-perf-metrics">
                    <div class="rl27-perf-metric">
                        <span>Race Pace</span>
                        <strong id="rl27-out-race">4:51</strong>
                    </div>
                    <div class="rl27-perf-metric">
                        <span>Easy Zone</span>
                        <strong id="rl27-out-easy">5:52</strong>
                    </div>
                    <div class="rl27-perf-metric">
                        <span>Threshold</span>
                        <strong id="rl27-out-tempo">4:56</strong>
                    </div>
                </div>

                <div class="rl27-perf-chart-wrap" aria-label="Ilustrasi tren beban latihan mingguan">
                    <div class="rl27-perf-chart-label">
                        <span>Weekly training load</span>
                        <span>6 MINGGU TERAKHIR</span>
                    </div>
                    <div class="rl27-perf-chart">
                        <svg viewBox="0 0 600 130" preserveAspectRatio="none" aria-hidden="true">
                            <defs>
                                <linearGradient id="rl27HomeLoadFill" x1="0" x2="0" y1="0" y2="1">
                                    <stop offset="0" stop-color="#d5ff58" stop-opacity=".26"/>
                                    <stop offset="1" stop-color="#d5ff58" stop-opacity="0"/>
                                </linearGradient>
                            </defs>
                            <path class="gridline" d="M0 30H600 M0 65H600 M0 100H600"/>
                            <path fill="url(#rl27HomeLoadFill)" d="M0 105 C45 100 55 88 98 94 S152 72 195 78 240 52 290 64 335 38 386 48 430 28 478 38 538 14 600 20 L600 130 L0 130Z"/>
                            <path class="curve" d="M0 105 C45 100 55 88 98 94 S152 72 195 78 240 52 290 64 335 38 386 48 430 28 478 38 538 14 600 20"/>
                        </svg>
                    </div>
                    <div class="rl27-perf-chart-foot">
                        <span>WEEK 01</span>
                        <span>WEEK 03</span>
                        <span>WEEK 06</span>
                        <strong>+18% LOAD</strong>
                    </div>
                </div>

                <div class="flex items-center justify-between text-[11px] rl27-mono text-slate-400 pt-3 mt-4 border-t border-slate-800">
                    <span>Estimasi referensi latihan</span>
                    <a href="{{ route('programs.realistic') }}" class="font-bold hover:underline" style="color: var(--rl27-hero-accent);">
                        Generate Program &rarr;
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        03 / RACE CALENDAR PREVIEW (REAL UPCOMING EVENTS)
    ========================================================== --}}
    <section class="rl27-section rl27-section--alt" id="races">
        <div class="rl27-container">
            <div class="rl27-section-head">
                <div>
                    <div class="rl27-eyebrow">03 / Race calendar</div>
                    <h2>Pick a date.<br>Find your <span style="color: var(--rl27-orange);">distance.</span></h2>
                </div>
                <p>Agenda event lari terverifikasi dari berbagai kota di Indonesia. Filter jarak populer atau buka kalender penuh.</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-y border-rl-border py-3.5 mb-6">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filter jarak cepat">
                    @foreach(['all' => 'Semua Race', '5k' => '5K', '10k' => '10K', '21' => 'Half Marathon', '42' => 'Marathon', 'trail' => 'Trail'] as $fk => $fl)
                        <button type="button"
                                data-home-race-filter="{{ $fk }}"
                                class="home-race-filter-btn px-3 py-1.5 rounded-md text-xs rl27-mono font-semibold border transition-colors cursor-pointer {{ $fk === 'all' ? 'bg-rl-accent text-rl-accent-fg border-rl-accent' : 'bg-rl-surface text-rl-secondary border-rl-border hover:border-rl-accent' }}">
                            {{ $fl }}
                        </button>
                    @endforeach
                </div>
                <a href="{{ route('events.index') }}" class="text-xs rl27-mono font-bold text-rl-text hover:text-rl-accent transition-colors">
                    Lihat Semua {{ number_format($eventsCount) }} Event &rarr;
                </a>
            </div>

            <div class="rl27-race-grid-home" id="rl27HomeRaceGrid">
                {{-- Lead Featured Directory Card --}}
                <article class="rl27-home-race-card is-featured rl-keep-dark">
                    <div class="rl27-featured-race-bg" aria-hidden="true">
                        <img src="https://images.unsplash.com/photo-1476480862126-209bfaa8edc8?w=1100&q=85"
                             alt="Pelari pada lomba road race"
                             width="800"
                             height="600"
                             loading="lazy"
                             onerror="this.onerror=null; this.src='{{ asset('images/hero/marathon-hero-cinematic.jpg') }}';">
                    </div>
                    <div>
                        <div class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">Direktori Race Nasional</div>
                        <div class="rl27-mono text-xs text-slate-300 mt-2">{{ date('Y') }} / NEXT START LINE</div>
                        <h3 class="mt-3 text-3xl font-bold text-white leading-tight" style="font-family: var(--rl27-display);">
                            One calendar.<br>Hundreds of start lines.
                        </h3>
                        <p class="mt-3 text-sm text-slate-200 leading-relaxed">
                            Dari road race kota hingga lintasan trail pegunungan di seluruh Indonesia.
                        </p>
                    </div>
                    <div class="pt-6 border-t border-slate-800 flex items-center justify-between gap-3">
                        <span class="rl27-mono text-xs text-slate-200">{{ number_format($eventsCount) }} Event Aktif</span>
                        <a href="{{ route('events.index') }}" class="rl27-btn rl27-btn-hero !min-h-[40px] !px-4 !text-xs">
                            Buka Kalender <span class="rl27-arrow">&nearr;</span>
                        </a>
                    </div>
                </article>

                @forelse($homeEvents as $evIdx => $ev)
                    @php
                        $distStr = strtolower(trim(implode(' ', array_merge($ev['distances'] ?? [], [$ev['race_type'] ?? '', $ev['name'] ?? '']))));
                    @endphp
                    <article class="rl27-home-race-card home-race-item {{ $evIdx >= 4 ? 'hidden' : '' }}" data-distances="{{ $distStr }}">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">
                                    {{ $ev['is_eo'] ? 'Registrasi RuangLari' : ($ev['race_type'] ?: 'Direktori Event') }}
                                </span>
                                <span class="rl27-mono text-[11px] text-rl-muted">
                                    {{ $ev['day'] }} {{ $ev['month'] }} {{ $ev['year'] }}
                                </span>
                            </div>
                            <h3 class="mt-3 text-xl font-bold text-rl-text leading-snug" style="font-family: var(--rl27-display);">
                                <a href="{{ $ev['url'] }}" class="hover:text-rl-accent transition-colors">
                                    {{ $ev['name'] }}
                                </a>
                            </h3>
                            <p class="mt-1.5 text-xs text-rl-muted truncate">{{ $ev['location'] }}</p>
                        </div>

                        <div class="pt-4 mt-5 border-t border-rl-border flex items-center justify-between gap-3">
                            <div class="flex flex-wrap gap-1.5">
                                @foreach(array_slice($ev['distances'] ?? [], 0, 3) as $d)
                                    <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] rl27-mono text-rl-secondary">{{ $d }}</span>
                                @endforeach
                            </div>
                            <a href="{{ $ev['url'] }}" aria-label="Lihat detail {{ $ev['name'] }}" class="w-8 h-8 rounded-md border border-rl-border flex items-center justify-center text-sm text-rl-text hover:bg-rl-accent hover:text-rl-accent-fg hover:border-rl-accent transition-colors shrink-0">
                                &nearr;
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="rl27-home-race-card md:col-span-2 items-center justify-center text-center">
                        <p class="text-sm text-rl-secondary">Belum ada jadwal race aktif yang ditampilkan saat ini.</p>
                        <a href="{{ route('events.index') }}" class="rl27-btn rl27-btn-primary mt-4">Lihat Kalender Event</a>
                    </div>
                @endforelse

                {{-- Dynamic Empty/AJAX Container for Home Race Filter --}}
                <div id="rl27-home-race-dynamic" class="contents"></div>
                <div id="rl27-home-race-empty" class="hidden rl27-home-race-card md:col-span-2 items-center justify-center text-center">
                    <p class="text-sm font-semibold text-rl-text">Belum ada jadwal pada kategori jarak ini di ringkasan terdekat.</p>
                    <p class="text-xs text-rl-secondary mt-1">Lihat seluruh arsip dan jadwal event lengkap di Kalender Race.</p>
                    <div class="flex flex-wrap justify-center gap-2.5 mt-4">
                        <button type="button" id="rl27-home-race-reset" class="rl27-btn rl27-btn-outline !min-h-[40px] !px-4 !text-xs">Tampilkan Semua</button>
                        <a href="{{ route('events.index', ['time' => 'all']) }}" class="rl27-btn rl27-btn-primary !min-h-[40px] !px-4 !text-xs">Buka Kalender Penuh &nearr;</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        04 / COMMUNITY & CHALLENGES SPLIT
    ========================================================== --}}
    <section class="rl27-section" id="community">
        <div class="rl27-container rl27-split-2col">
            <div class="relative rounded-lg overflow-hidden border border-rl-border aspect-[4/3] bg-slate-950 rl-keep-dark">
                <img src="{{ $communityPhoto }}"
                     alt="Komunitas pelari RuangLari"
                     loading="lazy"
                     width="800"
                     height="600"
                     class="w-full h-full object-cover"
                     onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1552674605-db6ffd4facb5?w=1400&q=88';">
                <div class="absolute inset-x-0 bottom-0 p-6 bg-gradient-to-t from-slate-950/90 via-slate-950/50 to-transparent text-white">
                    <div class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">Komunitas &amp; Challenge</div>
                    <strong class="block text-2xl sm:text-3xl font-bold mt-1" style="font-family: var(--rl27-display);">
                        {{ number_format($runnersCount) }}+ Pelari Aktif
                    </strong>
                </div>
            </div>

            <div>
                <div class="rl27-eyebrow">04 / Community &amp; challenges</div>
                <h2 class="mt-4 font-bold text-rl-text" style="font-family: var(--rl27-display); font-size: clamp(34px, 4.8vw, 62px); line-height: .94; letter-spacing: -.045em;">
                    Run alone to think.<br>Run together to <span style="color: var(--rl27-accent-text);">last.</span>
                </h2>
                <p class="mt-4 text-sm text-rl-secondary leading-relaxed max-w-md">
                    Konsistensi lebih mudah dijaga bersama. Cari teman lari di kotamu lewat Run Connect, sewa pacer untuk lomba maupun sesi latihan, atau uji komitmenmu di RuangLari Challenge terverifikasi Strava.
                </p>

                <div class="mt-6 border-t border-rl-border divide-y divide-rl-border">
                    <a href="{{ route('pacer.index') }}" class="flex items-center justify-between py-3.5 text-sm font-semibold text-rl-text hover:text-rl-accent transition-colors">
                        <span>Cari Pacer — Lomba &amp; Latihan</span>
                        <span class="rl27-mono text-[11px] text-rl-muted">Tarif per Jarak / Jam &rarr;</span>
                    </a>
                    <a href="{{ route('challenges.index') }}" class="flex items-center justify-between py-3.5 text-sm font-semibold text-rl-text hover:text-rl-accent transition-colors">
                        <span>RuangLari Running Challenges</span>
                        <span class="rl27-mono text-[11px] text-rl-muted">Strava + Refundable Deposit &rarr;</span>
                    </a>
                    <a href="{{ route('run-connect.index') }}" class="flex items-center justify-between py-3.5 text-sm font-semibold text-rl-text hover:text-rl-accent transition-colors">
                        <span>Run Connect — Cari Teman Lari</span>
                        <span class="rl27-mono text-[11px] text-rl-muted">Sesi Lari &amp; Match &rarr;</span>
                    </a>
                    <a href="{{ route('community.index') }}" class="flex items-center justify-between py-3.5 text-sm font-semibold text-rl-text hover:text-rl-accent transition-colors">
                        <span>Direktori Komunitas Lari</span>
                        <span class="rl27-mono text-[11px] text-rl-muted">{{ number_format($communitiesCount) }} Komunitas &rarr;</span>
                    </a>
                </div>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('pacer.index') }}" class="rl27-btn rl27-btn-primary">
                        Cari Pacer <span class="rl27-arrow">&nearr;</span>
                    </a>
                    <a href="{{ route('challenges.index') }}" class="rl27-btn rl27-btn-outline">
                        Ikuti Challenge
                    </a>
                    <a href="{{ route('run-connect.index') }}" class="rl27-btn rl27-btn-outline">
                        Buka Run Connect
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        05 / ROUTE LIBRARY (TOPOGRAPHIC GPX PREVIEW)
    ========================================================== --}}
    <section class="rl27-section rl27-section--alt" id="routes">
        <div class="rl27-container rl27-split-2col">
            <div>
                <div class="rl27-eyebrow">05 / Route library</div>
                <h2 class="mt-4 font-bold text-rl-text" style="font-family: var(--rl27-display); font-size: clamp(34px, 4.8vw, 62px); line-height: .94; letter-spacing: -.045em;">
                    Every route<br>has a <span style="color: var(--rl27-accent-text);">story.</span>
                </h2>
                <p class="mt-4 text-sm text-rl-secondary leading-relaxed max-w-md">
                    Rencanakan eksplorasi sebelum mengikat tali sepatu. Kenali jarak, profil elevasi, dan karakter lintasan melalui referensi rute komunitas dan file GPX siap unduh.
                </p>
                <div class="flex flex-wrap gap-8 mt-6 mb-7">
                    <div>
                        <strong class="block text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">GPX</strong>
                        <span class="rl27-mono text-[10px] text-rl-muted">File Rute Siap Pakai</span>
                    </div>
                    <div>
                        <strong class="block text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Elevasi</strong>
                        <span class="rl27-mono text-[10px] text-rl-muted">Profil Tanjakan Akurat</span>
                    </div>
                    <div>
                        <strong class="block text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Kota</strong>
                        <span class="rl27-mono text-[10px] text-rl-muted">Rute Lari Indonesia</span>
                    </div>
                </div>
                <a href="{{ route('gpx.index') }}" class="rl27-btn rl27-btn-primary">
                    Eksplorasi Route Library <span class="rl27-arrow">&nearr;</span>
                </a>
            </div>

            <div class="rl27-map-card" aria-label="Pratinjau peta rute GPX">
                <div class="rl27-map-grid" aria-hidden="true"></div>
                <div class="relative z-10 flex items-center justify-between text-[10px] rl27-mono opacity-80">
                    <span>Route preview / Indonesia</span>
                    <span>07&deg; 58&apos; S &middot; 112&deg; 37&apos; E</span>
                </div>
                <div class="rl27-map-visual">
                    <svg viewBox="0 0 620 360" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
                        <path class="terrain" d="M10 230 C90 180 130 200 180 135 S280 80 350 118 460 72 610 18 M0 295 C90 255 160 275 210 200 S330 135 400 175 510 135 620 90 M10 72 C120 100 150 28 240 50 S390 82 470 32 560 18 620 0 M20 340 C120 295 200 330 270 265 S400 220 480 255 560 220 620 190"/>
                        <path class="route-line" d="M72 280 C110 250 125 212 175 220 S245 174 275 148 340 162 370 124 425 110 460 84 510 106 548 54"/>
                        <circle class="pin" cx="72" cy="280" r="8"/>
                        <circle class="pin" cx="548" cy="54" r="8"/>
                    </svg>
                </div>
                <div class="relative z-10 flex items-end justify-between gap-4">
                    <div>
                        <span class="rl27-mono text-[10px] opacity-75 block">Sample route / Elevation profile</span>
                        <strong class="text-xl font-bold block mt-1" style="font-family: var(--rl27-display);">City loop &middot; 12.4 km</strong>
                    </div>
                    <div class="text-right rl27-mono text-[10px] opacity-80">
                        <strong class="block text-sm font-bold">+184 m</strong>
                        <span>Elevation gain</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        06 / FOR EVENT ORGANIZERS
    ========================================================== --}}
    <section class="rl27-section rl27-section--ink-2" id="organizer">
        <div class="rl27-container rl27-split-2col">
            <div>
                <div class="rl27-eyebrow rl27-eyebrow--light">06 / For event organizers</div>
                <h2 class="mt-4 font-bold text-white" style="font-family: var(--rl27-display); font-size: clamp(34px, 4.6vw, 58px); line-height: .95; letter-spacing: -.045em;">
                    Kelola event lari<br>tanpa <span style="color: var(--rl27-hero-accent);">ribet.</span>
                </h2>
                <p class="mt-4 text-sm text-slate-300 leading-relaxed max-w-md">
                    Dari microsite pendaftaran peserta, pembayaran QRIS/VA otomatis, pembagian nomor BIB, hingga verifikasi race pack &mdash; dirancang khusus untuk EO lari Indonesia.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('eo.landing') }}" class="rl27-btn rl27-btn-hero">
                        Pelajari Platform EO <span class="rl27-arrow">&nearr;</span>
                    </a>
                    <a href="{{ route('gpx.index') }}" class="rl27-btn rl27-btn-hero-outline">
                        Direktori Rute GPX
                    </a>
                </div>
            </div>

            <div class="rounded-lg bg-slate-950 border border-slate-800 p-6 space-y-5 text-white">
                <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                    <span class="text-xs font-bold tracking-wider uppercase" style="font-family: var(--rl27-display);">RuangLari Event Ops</span>
                    <span class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">EO DASHBOARD</span>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="rounded-md bg-slate-900 border border-slate-800 p-3.5">
                        <div class="rl27-mono text-[10px] text-slate-400">Registrasi</div>
                        <div class="text-lg font-bold mt-1" style="font-family: var(--rl27-display);">Otomatis</div>
                    </div>
                    <div class="rounded-md bg-slate-900 border border-slate-800 p-3.5">
                        <div class="rl27-mono text-[10px] text-slate-400">Pembayaran</div>
                        <div class="text-lg font-bold mt-1" style="font-family: var(--rl27-display);">QRIS &amp; VA</div>
                    </div>
                    <div class="rounded-md bg-slate-900 border border-slate-800 p-3.5">
                        <div class="rl27-mono text-[10px] text-slate-400">BIB &amp; RPC</div>
                        <div class="text-lg font-bold mt-1" style="font-family: var(--rl27-display);">Siap Cetak</div>
                    </div>
                </div>
                <div class="rounded-md bg-slate-900 border border-slate-800 divide-y divide-slate-800 text-xs">
                    <div class="flex items-center justify-between px-4 py-2.5 text-slate-300">
                        <span>Microsite Event Kustom</span>
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">AKTIF</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-slate-300">
                        <span>Rekonsiliasi Keuangan &amp; Jersey Breakdown</span>
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">REAL-TIME</span>
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 text-slate-300">
                        <span>Peta Rute &amp; Profil Elevasi GPX</span>
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">TERINTEGRASI</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        07 / RUANGLARI JOURNAL (ASYMMETRIC 3-CARD EDITORIAL)
    ========================================================== --}}
    @if(! empty($homeArticles))
    <section class="rl27-section rl27-section--alt" id="journal">
        <div class="rl27-container">
            <div class="rl27-section-head">
                <div>
                    <div class="rl27-eyebrow">07 / RuangLari journal</div>
                    <h2>Stories for<br><span style="color: var(--rl27-accent-text);">every stride.</span></h2>
                </div>
                <div>
                    <p>Panduan latihan berbasis sains, ulasan sepatu, nutrisi, pemulihan, dan cerita kultur lari Indonesia.</p>
                    <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-2 mt-3 text-xs rl27-mono font-bold text-rl-text hover:text-rl-accent transition-colors">
                        Buka Semua Artikel &rarr;
                    </a>
                </div>
            </div>

            <div class="rl27-home-journal-grid">
                @foreach($homeArticles as $idx => $art)
                    <article class="group flex flex-col">
                        <a href="{{ $art['url'] }}" class="block overflow-hidden rounded-lg border border-rl-border bg-rl-surface-2 {{ $idx === 0 ? 'aspect-[16/11]' : 'aspect-[16/10]' }}">
                            @php
                                $artFallback = match($idx) {
                                    0 => asset('images/hero/marathon-hero-cinematic.jpg'),
                                    1 => asset('images/hero/vdot-runner-training.jpg'),
                                    default => asset('images/hero/runner-hero.jpg'),
                                };
                            @endphp
                            <img src="{{ ! empty($art['image']) ? $art['image'] : $artFallback }}"
                                 alt="{{ $art['title'] }}"
                                 loading="lazy"
                                 width="640"
                                 height="420"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                 onerror="this.onerror=null; this.src='{{ $artFallback }}';">
                        </a>
                        <div class="flex items-center justify-between gap-2 mt-4 mb-2 text-[11px] rl27-mono text-rl-muted">
                            <span style="color: var(--rl27-accent-text);">{{ $art['category'] }}</span>
                            <span>{{ $art['date'] }}</span>
                        </div>
                        <h3 class="font-bold text-rl-text leading-snug group-hover:text-rl-accent transition-colors {{ $idx === 0 ? 'text-2xl' : 'text-lg' }}" style="font-family: var(--rl27-display);">
                            <a href="{{ $art['url'] }}">{{ $art['title'] }}</a>
                        </h3>
                        <a href="{{ $art['url'] }}" class="inline-flex items-center gap-2 mt-3 text-xs rl27-mono font-bold text-rl-secondary group-hover:text-rl-accent transition-colors">
                            Baca Artikel &rarr;
                        </a>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- =========================================================
        OPTIONAL: LATEST RUNNING GEAR (MARKETPLACE)
    ========================================================== --}}
    @if(isset($latestMarketplaceProducts) && $latestMarketplaceProducts->isNotEmpty())
    <section class="rl27-section">
        <div class="rl27-container">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-rl-border pb-5 mb-7">
                <div>
                    <div class="rl27-eyebrow">Running gear</div>
                    <h2 class="text-2xl sm:text-3xl font-bold text-rl-text mt-2" style="font-family: var(--rl27-display);">Pilihan Gear di Marketplace</h2>
                </div>
                <a href="{{ route('marketplace.index') }}" class="text-xs rl27-mono font-bold text-rl-text hover:text-rl-accent transition-colors">
                    Lihat Marketplace &rarr;
                </a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($latestMarketplaceProducts as $prod)
                    @php
                        $pImg = $prod->primaryImage?->image_path ?? $prod->images->first()?->image_path ?? null;
                        if ($pImg && ! str_starts_with($pImg, 'http')) {
                            $pImg = asset('storage/'.$pImg);
                        }
                    @endphp
                    <a href="{{ route('marketplace.show', $prod->slug) }}" class="group rounded-lg bg-rl-surface border border-rl-border hover:border-rl-accent overflow-hidden flex flex-col transition-colors">
                        <div class="aspect-square bg-rl-surface-2 overflow-hidden">
                            @if($pImg)
                                <img src="{{ $pImg }}" alt="{{ $prod->title }}" loading="lazy" width="400" height="400" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-300">
                            @endif
                        </div>
                        <div class="p-3.5 flex-1 flex flex-col">
                            <div class="text-[10px] rl27-mono text-rl-muted truncate">{{ $prod->brand?->name ?? $prod->category?->name ?? 'Gear' }}</div>
                            <h3 class="text-sm font-bold text-rl-text line-clamp-2 mt-1 group-hover:text-rl-accent transition-colors">{{ $prod->title }}</h3>
                            <div class="mt-auto pt-2.5 text-sm font-mono font-bold text-rl-text tabular-nums">
                                Rp{{ number_format((int) $prod->price, 0, ',', '.') }}
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- =========================================================
        CLOSING EDITORIAL CTA BAND
    ========================================================== --}}
    <section class="rl27-closing-cta">
        <div class="rl27-container rl27-closing-inner">
            <div>
                <div class="rl27-mono text-[11px] font-bold opacity-80">RUANGLARI ECOSYSTEM</div>
                <h2>Start your<br>next chapter.</h2>
            </div>
            <div class="max-w-sm space-y-5">
                <p class="text-sm leading-relaxed opacity-85">
                    Pilih jadwal race berikutnya, susun program latihan yang tepat, atau ikuti challenge bersama ribuan pelari Indonesia.
                </p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('events.index') }}" class="rl27-btn rl27-btn-ink">
                        Cari Race <span class="rl27-arrow">&nearr;</span>
                    </a>
                    <a href="{{ route('challenges.index') }}" class="rl27-btn rl27-btn-ink">
                        Ikuti Challenge <span class="rl27-arrow">&nearr;</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Scroll progress bar
    const progressEl = document.getElementById('rl27HomeProgress');
    if (progressEl) {
        const updateProgress = () => {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            progressEl.style.width = (max > 0 ? (window.scrollY / max) * 100 : 0) + '%';
        };
        window.addEventListener('scroll', updateProgress, { passive: true });
        updateProgress();
    }

    // Quick VDOT / Training Zone Estimator
    const distEl = document.getElementById('rl27-vdot-dist');
    const minEl = document.getElementById('rl27-vdot-min');
    const secEl = document.getElementById('rl27-vdot-sec');
    const outRace = document.getElementById('rl27-out-race');
    const outEasy = document.getElementById('rl27-out-easy');
    const outTempo = document.getElementById('rl27-out-tempo');

    function fmtPace(secPerKm) {
        if (!isFinite(secPerKm) || secPerKm <= 0) return '-';
        const m = Math.floor(secPerKm / 60);
        const s = Math.round(secPerKm % 60);
        return s === 60 ? `${m + 1}:00` : `${m}:${String(s).padStart(2, '0')}`;
    }

    function recalcZones() {
        if (!distEl || !minEl || !secEl) return;
        const km = parseFloat(distEl.value) || 10;
        const totalSec = Math.max(60, (parseInt(minEl.value, 10) || 0) * 60 + (parseInt(secEl.value, 10) || 0));
        const racePace = totalSec / km;
        const easyFactor = km <= 5.5 ? 1.24 : (km <= 10.5 ? 1.20 : 1.15);
        const tempoFactor = km <= 5.5 ? 1.06 : (km <= 10.5 ? 1.02 : 0.97);
        if (outRace) outRace.textContent = fmtPace(racePace);
        if (outEasy) outEasy.textContent = fmtPace(racePace * easyFactor);
        if (outTempo) outTempo.textContent = fmtPace(racePace * tempoFactor);
    }

    [distEl, minEl, secEl].forEach((el) => el?.addEventListener('input', recalcZones));
    recalcZones();

    // Quick Race Distance Filter on Homepage Preview (Instant SSR + Live AJAX fallback from /jadwal-lari)
    const filterBtns = document.querySelectorAll('.home-race-filter-btn');
    const raceItems = [...document.querySelectorAll('.home-race-item')];
    const emptyCard = document.getElementById('rl27-home-race-empty');
    const dynamicWrap = document.getElementById('rl27-home-race-dynamic');
    const categoryQueryMap = { '5k': '5k', '10k': '10k', '21': 'half-marathon', '42': 'marathon', 'trail': 'trail' };
    const escHtml = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function matchDistanceKey(d, key) {
        if (key === 'all') return true;
        if (key === '5k') return /\b5\s?k\b/.test(d);
        if (key === '10k') return /\b10\s?k\b/.test(d);
        if (key === '21') return /\b21(\.1)?\s?k\b|\bhm\b|half\s*marathon/.test(d);
        if (key === '42') return /\b42(\.2)?\s?k\b|\bfm\b|full\s*marathon|\bmarathon\b/.test(d) && !/half\s*marathon/.test(d);
        if (key === 'trail') return /trail|ultra/.test(d);
        return d.includes(key);
    }

    async function applyHomeRaceFilter(key) {
        filterBtns.forEach((b) => {
            const active = (b.dataset.homeRaceFilter || 'all') === key;
            b.className = 'home-race-filter-btn px-3 py-1.5 rounded-md text-xs rl27-mono font-semibold border transition-colors cursor-pointer ' +
                (active
                    ? 'bg-rl-accent text-rl-accent-fg border-rl-accent'
                    : 'bg-rl-surface text-rl-secondary border-rl-border hover:border-rl-accent');
        });

        if (dynamicWrap) dynamicWrap.innerHTML = '';
        emptyCard?.classList.add('hidden');

        let shown = 0;
        raceItems.forEach((card) => {
            const d = (card.dataset.distances || '').toLowerCase();
            const match = matchDistanceKey(d, key);
            if (match && shown < 4) {
                card.classList.remove('hidden');
                shown++;
            } else {
                card.classList.add('hidden');
            }
        });

        if (shown > 0 || key === 'all') return;

        // Live AJAX lookup from /jadwal-lari when SSR preview has 0 matches for this distance
        try {
            const url = new URL(@json(route('events.index')), window.location.origin);
            url.searchParams.set('time', 'all');
            if (categoryQueryMap[key]) {
                url.searchParams.set('category', categoryQueryMap[key]);
            }
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();
            const list = Array.isArray(data.mapEvents) ? data.mapEvents.slice(0, 4) : [];
            if (list.length > 0 && dynamicWrap) {
                dynamicWrap.innerHTML = list.map((ev) => {
                    const badges = (ev.distances || []).slice(0, 3).map((d) => `<span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] rl27-mono text-rl-secondary">${escHtml(d)}</span>`).join('');
                    return `<article class="rl27-home-race-card">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">${escHtml(ev.race_type || 'Direktori Event')}</span>
                                <span class="rl27-mono text-[11px] text-rl-muted">${escHtml(ev.start_at || '')}</span>
                            </div>
                            <h3 class="mt-3 text-xl font-bold text-rl-text leading-snug" style="font-family: var(--rl27-display);">
                                <a href="${escHtml(ev.url)}" class="hover:text-rl-accent transition-colors">${escHtml(ev.name)}</a>
                            </h3>
                            <p class="mt-1.5 text-xs text-rl-muted truncate">${escHtml(ev.city || ev.location_name || 'Indonesia')}</p>
                        </div>
                        <div class="pt-4 mt-5 border-t border-rl-border flex items-center justify-between gap-3">
                            <div class="flex flex-wrap gap-1.5">${badges}</div>
                            <a href="${escHtml(ev.url)}" aria-label="Lihat detail ${escHtml(ev.name)}" class="w-8 h-8 rounded-md border border-rl-border flex items-center justify-center text-sm text-rl-text hover:bg-rl-accent hover:text-rl-accent-fg hover:border-rl-accent transition-colors shrink-0">&nearr;</a>
                        </div>
                    </article>`;
                }).join('');
                return;
            }
        } catch (e) {}

        emptyCard?.classList.remove('hidden');
    }

    filterBtns.forEach((btn) => {
        btn.addEventListener('click', () => applyHomeRaceFilter(btn.dataset.homeRaceFilter || 'all'));
    });
    document.getElementById('rl27-home-race-reset')?.addEventListener('click', () => applyHomeRaceFilter('all'));

    // ---------------------------------------------------------------
    // Hero slider: Media / Buat Program / Portal Registrasi / Pacers
    // Vanilla JS only — no slider library.
    // ---------------------------------------------------------------
    (function initHeroSlider() {
        const root = document.querySelector('[data-hero-carousel]');
        if (!root) return;

        const slides = Array.from(root.querySelectorAll('[data-hero-slide]'));
        const backgrounds = Array.from(root.querySelectorAll('[data-hero-bg]'));
        const tabs = Array.from(root.querySelectorAll('[data-hero-to]'));
        const prevBtn = root.querySelector('[data-hero-prev]');
        const nextBtn = root.querySelector('[data-hero-next]');
        const pauseBtn = root.querySelector('[data-hero-pause]');
        const pauseIcon = root.querySelector('[data-hero-pause-icon]');
        const counter = root.querySelector('[data-hero-current]');
        const total = slides.length;

        if (total < 2 || backgrounds.length === 0) return;

        const interval = Math.max(3000, parseInt(root.dataset.heroInterval, 10) || 7000);
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

        let index = 0;
        let timer = null;
        let userPaused = false;
        let hoverPaused = false;
        let focusPaused = false;

        const paint = (next) => {
            index = ((next % total) + total) % total;

            slides.forEach((slide, i) => {
                const isActive = i === index;
                slide.classList.toggle('is-active', isActive);
                slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
                if ('inert' in slide) slide.inert = !isActive;
            });
            backgrounds.forEach((bg, i) => bg.classList.toggle('is-active', i === index));
            tabs.forEach((tab, i) => {
                tab.classList.toggle('is-active', i === index);
                tab.setAttribute('aria-current', i === index ? 'true' : 'false');
            });

            if (counter) counter.textContent = String(index + 1).padStart(2, '0');
        };

        const stop = () => {
            if (timer) {
                window.clearTimeout(timer);
                timer = null;
            }
        };

        const schedule = () => {
            stop();
            if (reduceMotion || userPaused || hoverPaused || focusPaused || document.hidden) return;

            timer = window.setTimeout(() => {
                paint(index + 1);
                schedule();
            }, interval);
        };

        const goTo = (next, restart = true) => {
            paint(next);
            if (restart) schedule();
        };

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => goTo(parseInt(tab.dataset.heroTo, 10) || 0));
        });

        prevBtn?.addEventListener('click', () => goTo(index - 1));
        nextBtn?.addEventListener('click', () => goTo(index + 1));

        pauseBtn?.addEventListener('click', () => {
            userPaused = !userPaused;
            pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false');
            pauseBtn.setAttribute('aria-label', userPaused ? 'Lanjutkan pergantian otomatis' : 'Jeda pergantian otomatis');
            if (pauseIcon) pauseIcon.innerHTML = userPaused ? '&#9654;' : '&#10074;&#10074;';
            if (userPaused) stop();
            else schedule();
        });

        root.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                goTo(index - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                goTo(index + 1);
            }
        });

        if (canHover) {
            root.addEventListener('mouseenter', () => { hoverPaused = true; stop(); });
            root.addEventListener('mouseleave', () => { hoverPaused = false; schedule(); });
        }
        root.addEventListener('focusin', () => { focusPaused = true; stop(); });
        root.addEventListener('focusout', (event) => {
            if (root.contains(event.relatedTarget)) return;
            focusPaused = false;
            schedule();
        });

        let startX = 0;
        let startY = 0;
        let tracking = false;

        root.addEventListener('touchstart', (event) => {
            if (event.touches.length !== 1) return;
            startX = event.touches[0].clientX;
            startY = event.touches[0].clientY;
            tracking = true;
        }, { passive: true });

        root.addEventListener('touchend', (event) => {
            if (!tracking) return;
            tracking = false;

            const touch = event.changedTouches[0];
            const dx = touch.clientX - startX;
            const dy = touch.clientY - startY;

            if (Math.abs(dx) < 48 || Math.abs(dx) < Math.abs(dy) * 1.2) return;

            goTo(index + (dx < 0 ? 1 : -1));
        }, { passive: true });

        root.addEventListener('touchcancel', () => { tracking = false; }, { passive: true });

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) stop();
            else schedule();
        });

        paint(0);
        schedule();
    })();

})();
</script>
@endpush
