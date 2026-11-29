@php
    $pageSuffix = request()->has('page') && request('page') > 1 ? ' - Halaman ' . request('page') : '';
    $title = 'Jadwal Lari Indonesia 2026: 5K, 10K & Marathon | Ruang Lari' . $pageSuffix;
    $metaDescription = 'Temukan jadwal lari Indonesia 2026 terbaru: fun run, 5K, 10K, half marathon, marathon, trail run, dan virtual run. Cek tanggal, kota, kategori jarak, serta link pendaftaran resmi di Ruang Lari.';

    $canonicalUrl = request()->url();
    if (request()->has('page') && request('page') > 1) {
        $canonicalUrl .= '?page=' . request('page');
    }

    // Fallback image untuk event card hero placeholder jika event tidak punya cover
    $heroFallbackImg = asset('images/hero/jadwal-lari.webp');
@endphp

@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'navHeight' => '64px'])

@section('title', $title)
@section('meta_title', $title)
@section('meta_description', $metaDescription)
@section('meta_keywords', 'jadwal lari 2026, submit event lari gratis, kalender event lari indonesia, event lari 5k 10k, marathon indonesia, publikasi event lari gratis, registration page event lari, ruang lari eo')
@section('canonical_url', $canonicalUrl)
@section('og_image', 'https://ruanglari.com/storage/blog/media/012cce42-9e25-41b8-9e03-dc3a177fd595.webp')

@push('styles')
<link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer"></noscript>

<style>
    #events-page {
        --ep-bg: #020617;
        --ep-surface: #0f172a;
        --ep-input: #020617;
        --ep-line: #1e293b;
        --ep-line-strong: #334155;
        --ep-accent: #a3e635;
        --ep-accent-hover: #bef264;
        min-height: 100vh;
        background: var(--ep-bg);
        color: #f8fafc;
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        font-variant-numeric: tabular-nums;
    }

    #events-page * { box-sizing: border-box; }
    #events-page .ep-shell { max-width: 1280px; margin: 0 auto; padding: 0 1rem; }
    @media (min-width: 640px) {
        #events-page .ep-shell { padding: 0 1.5rem; }
    }
    @media (min-width: 1024px) {
        #events-page .ep-shell { padding: 0 2rem; }
    }

    #events-page h1,
    #events-page h2,
    #events-page h3 {
        font-family: 'Inter Tight', 'Sora', -apple-system, BlinkMacSystemFont, sans-serif;
        letter-spacing: -0.025em;
    }

    #events-page .ep-btn {
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0 1.15rem;
        border: 1px solid var(--ep-line-strong);
        border-radius: 6px;
        color: #f8fafc;
        background: #0f172a;
        font-size: 13px;
        font-weight: 600;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        text-decoration: none;
        cursor: pointer;
    }
    #events-page .ep-btn:hover {
        background: #1e293b;
        border-color: #475569;
        color: #ffffff;
    }
    #events-page .ep-btn--primary {
        background: var(--ep-accent);
        border-color: var(--ep-accent);
        color: #020617 !important;
        font-weight: 700 !important;
    }
    #events-page .ep-btn--primary:hover {
        background: var(--ep-accent-hover);
        border-color: var(--ep-accent-hover);
    }

    /* OPERATIONS STRIP (BELOW EVENT RESULTS) */
    #events-page .ep-ops {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        padding: 1.25rem 1.5rem;
        border: 1px solid var(--ep-line);
        border-radius: 8px;
        background: var(--ep-surface);
        margin-top: 2.5rem;
    }
    @media (min-width: 768px) {
        #events-page .ep-ops {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
        }
    }
    #events-page .ep-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.65rem;
    }

    /* STICKY SEARCH & FILTER BAR */
    #events-page .ep-sticky-bar {
        position: sticky;
        top: 64px;
        z-index: 30;
        background: #020617;
        border-bottom: 1px solid var(--ep-line);
    }
    #events-page .ep-sticky-bar.is-stuck {
        box-shadow: 0 6px 20px rgba(2, 6, 23, 0.7);
    }
    #events-page .ep-scroll-row {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        overflow-x: auto;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
    }
    #events-page .ep-scroll-row::-webkit-scrollbar { display: none; }

    #events-page .ep-chip-btn {
        flex: 0 0 auto;
        min-height: 34px;
        padding: 0 0.75rem;
        border: 1px solid var(--ep-line);
        border-radius: 6px;
        background: var(--ep-surface);
        color: #cbd5e1;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    #events-page .ep-chip-btn:hover {
        border-color: var(--ep-line-strong);
        color: #ffffff;
    }
    #events-page .ep-chip-btn.is-active {
        background: var(--ep-accent);
        border-color: var(--ep-accent);
        color: #020617;
        font-weight: 700;
    }

    /* FILTER FORM CONTROLS */
    #events-page .ep-control,
    #filter-drawer-modal .ep-control {
        width: 100%;
        height: 44px;
        padding: 0 0.85rem;
        border: 1px solid var(--ep-line-strong);
        border-radius: 6px;
        background: #0f172a;
        color: #f8fafc;
        font-size: 13px;
        font-family: inherit;
        outline: none;
        color-scheme: dark;
        transition: border-color 0.15s ease;
    }
    #events-page .ep-control:focus,
    #filter-drawer-modal .ep-control:focus {
        border-color: var(--ep-accent);
        box-shadow: 0 0 0 1px var(--ep-accent);
    }
    #events-page .ep-control::placeholder,
    #filter-drawer-modal .ep-control::placeholder {
        color: #94a3b8;
    }
    #filter-drawer-modal .ep-drawer-option {
        min-height: 40px;
        padding: 0.45rem 0.75rem;
        border: 1px solid #334155;
        border-radius: 6px;
        background: #020617;
        color: #cbd5e1;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    #filter-drawer-modal .ep-drawer-option:hover {
        border-color: #64748b;
        color: #ffffff;
    }
    #filter-drawer-modal .ep-drawer-option.is-active {
        background: #a3e635;
        border-color: #a3e635;
        color: #020617;
        font-weight: 700;
    }

    /* MAP */
    #events-page .ep-section { padding-top: 1.5rem; }
    #events-page .ep-map-shell {
        border: 1px solid var(--ep-line);
        border-radius: 8px;
        background: var(--ep-surface);
        overflow: hidden;
    }
    #events-page .ep-map-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.65rem 0.85rem;
        border-bottom: 1px solid var(--ep-line);
        background: #020617;
    }
    #events-page .ep-map-tools { display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; }
    #events-page .ep-tool-btn {
        min-height: 36px;
        padding: 0 0.75rem;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        border: 1px solid var(--ep-line-strong);
        border-radius: 6px;
        color: #e2e8f0;
        background: #0f172a;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    #events-page .ep-tool-btn:hover { color: #ffffff; background: #1e293b; border-color: #475569; }
    #events-page #events-explorer-map { height: clamp(380px, 50vh, 460px); background: #020617; }
    #events-page .ep-map-filter {
        display: flex;
        gap: 0.4rem;
        overflow-x: auto;
        padding: 0.65rem 0.85rem;
        border-top: 1px solid var(--ep-line);
        background: #020617;
        scrollbar-width: none;
    }
    #events-page .ep-map-filter::-webkit-scrollbar { display: none; }
    #events-page .btn-event-map-pill {
        flex: 0 0 auto;
        min-height: 34px;
        padding: 0 0.75rem;
        border: 1px solid var(--ep-line);
        border-radius: 6px;
        background: #0f172a;
        color: #cbd5e1;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    #events-page .btn-event-map-pill:hover {
        border-color: var(--ep-line-strong);
        color: #ffffff;
    }
    #events-page .btn-event-map-pill.is-active {
        background: var(--ep-accent);
        border-color: var(--ep-accent);
        color: #020617;
        font-weight: 700;
    }

    /* EVENT LIST & VIEW SWITCHER */
    #events-page .ep-list-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .ep-view-switcher {
        display: inline-flex;
        align-items: center;
        background: #0f172a;
        border: 1px solid var(--ep-line-strong);
        border-radius: 6px;
        padding: 2px;
        gap: 2px;
        flex-shrink: 0;
    }
    .ep-view-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        min-height: 34px;
        padding: 0 11px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 600;
        color: #cbd5e1;
        background: transparent;
        border: 1px solid transparent;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
        user-select: none;
    }
    .ep-view-btn:hover {
        color: #ffffff;
        background: #1e293b;
    }
    .ep-view-btn.is-active {
        background: #a3e635;
        color: #020617;
        border-color: #a3e635;
        font-weight: 700;
    }
    .ep-view-btn svg {
        flex-shrink: 0;
    }

    /* DEFAULT LIST VIEW */
    #events-page #events-container {
        display: flex;
        flex-direction: column;
        gap: 0.9rem;
    }

    /* CARD VIEW (GRID) */
    #events-page #events-container.view-card {
        display: grid;
        grid-template-columns: repeat(1, minmax(0, 1fr));
        gap: 1.25rem;
    }
    @media (min-width: 640px) {
        #events-page #events-container.view-card {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (min-width: 1024px) {
        #events-page #events-container.view-card {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    #events-page #events-container.view-card .event-card {
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    #events-page #events-container.view-card .event-card-inner {
        flex-direction: column !important;
        align-items: stretch !important;
        height: 100%;
        gap: 1rem !important;
    }
    #events-page #events-container.view-card .event-card-thumb {
        width: 100% !important;
        height: 185px !important;
    }
    #events-page #events-container.view-card .event-card-body {
        display: flex;
        flex-direction: column;
        flex-grow: 1;
    }
    #events-page #events-container.view-card .event-card-body h3 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 2.8rem;
    }
    #events-page #events-container.view-card .event-card-actions {
        width: 100% !important;
        margin-top: auto !important;
        padding-top: 0.9rem !important;
        border-top: 1px solid #1e293b;
        flex-direction: row !important;
        align-items: center !important;
    }
    #events-page #events-container.view-card .event-card-actions a {
        flex: 1 1 0%;
        text-align: center;
    }
    #events-page #events-container.view-card > div:only-child {
        grid-column: 1 / -1;
    }

    /* SEO DIRECTORY */
    #events-page .ep-seo {
        margin-top: 3rem;
        padding-top: 2.25rem;
        border-top: 1px solid var(--ep-line);
    }
    #events-page .ep-directory {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.5rem;
        margin-top: 0.85rem;
    }
    #events-page .ep-directory a {
        min-height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0.5rem 0.75rem;
        border: 1px solid var(--ep-line);
        border-radius: 6px;
        background: var(--ep-surface);
        color: #e2e8f0;
        font-size: 12px;
        font-weight: 500;
        text-align: center;
        line-height: 1.3;
        text-decoration: none;
        transition: border-color 0.15s ease, color 0.15s ease, background-color 0.15s ease;
    }
    #events-page .ep-directory a:hover {
        color: var(--ep-accent);
        border-color: var(--ep-accent);
        background: #1e293b;
    }
    #events-page .ep-copy-panel {
        margin-top: 2rem;
        padding: 1.5rem;
        border: 1px solid var(--ep-line);
        border-radius: 8px;
        background: var(--ep-surface);
    }
    #events-page .ep-copy-panel p {
        color: #cbd5e1;
        font-size: 14px;
        line-height: 1.7;
    }
    #events-page .ep-faq {
        margin-top: 2rem;
    }
    #events-page .ep-faq-item {
        border: 1px solid var(--ep-line);
        border-radius: 8px;
        background: var(--ep-surface);
        margin-bottom: 0.5rem;
        overflow: hidden;
    }
    #events-page .ep-faq-item button {
        width: 100%;
        min-height: 48px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.8rem 1rem;
        color: #ffffff;
        background: transparent;
        border: none;
        text-align: left;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }
    #events-page .ep-faq-answer {
        padding: 0.75rem 1rem 1rem;
        color: #cbd5e1;
        font-size: 13px;
        line-height: 1.65;
        border-top: 1px solid var(--ep-line);
    }

    /* MODAL SUBMIT EVENT */
    #submit-event-modal .ep-modal {
        width: 100%;
        max-width: 1040px;
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        border: 1px solid #1e293b;
        border-radius: 8px;
        background: #020617;
        color: #ffffff;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.85);
        overflow: hidden;
    }
    #submit-event-modal .ep-modal-head {
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #1e293b;
        background: #0f172a;
    }
    #submit-event-modal .ep-modal-foot {
        flex: 0 0 auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem 1.25rem;
        border-top: 1px solid #1e293b;
        background: #0f172a;
        z-index: 10;
    }
    #submit-event-modal .ep-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        padding: 1.25rem;
        background: #020617;
    }
    #submit-event-modal .ep-form-section {
        padding: 1.25rem;
        border: 1px solid #1e293b;
        border-radius: 8px;
        background: #0f172a;
    }
    #submit-event-modal .ep-form-section-title {
        padding-bottom: 0.5rem;
        margin-bottom: 0.85rem;
        border-bottom: 1px solid #1e293b;
        color: #a3e635;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
    }
    #submit-event-modal label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #e2e8f0;
        margin-bottom: 5px;
    }
    #submit-event-modal input[type="text"],
    #submit-event-modal input[type="date"],
    #submit-event-modal input[type="time"],
    #submit-event-modal input[type="email"],
    #submit-event-modal select,
    #submit-event-modal textarea {
        width: 100%;
        height: 40px;
        padding: 6px 12px;
        background: #020617;
        border: 1px solid #334155;
        border-radius: 6px;
        color: #ffffff;
        font-size: 13px;
        font-family: inherit;
        outline: none;
        box-sizing: border-box;
        transition: border-color 0.15s ease;
        color-scheme: dark;
    }
    #submit-event-modal textarea {
        height: auto;
        min-height: 68px;
        resize: vertical;
    }
    #submit-event-modal input:focus,
    #submit-event-modal select:focus,
    #submit-event-modal textarea:focus {
        border-color: #a3e635;
        box-shadow: 0 0 0 1px #a3e635;
    }
    #submit-event-modal .race-distance-cb {
        width: 15px;
        height: 15px;
        accent-color: #a3e635;
        cursor: pointer;
    }
    #submit-event-modal .ep-form-section label.race-distance-item {
        display: flex;
        align-items: center;
        gap: 8px;
        border: 1px solid #334155;
        background: #020617;
        border-radius: 6px;
        padding: 8px 10px;
        color: #f1f5f9;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        margin-bottom: 0 !important;
        user-select: none;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    #submit-event-modal .ep-form-section label.race-distance-item:hover {
        border-color: #a3e635;
        background: #1e293b;
    }
    #submit-event-modal #banner-dropzone {
        border: 1.5px dashed #334155;
        border-radius: 6px;
        background: #020617;
        padding: 1.25rem;
        text-align: center;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    #submit-event-modal #banner-dropzone:hover {
        border-color: #a3e635;
        background: #1e293b;
    }
    #submit-event-modal #map-search-results {
        background: #0f172a;
        border: 1px solid #334155;
        border-radius: 6px;
        max-height: 160px;
        overflow-y: auto;
        color: #ffffff;
        font-size: 12px;
        margin-top: 4px;
    }
    #submit-event-modal #map-search-results div {
        padding: 8px 12px;
        border-bottom: 1px solid #1e293b;
        cursor: pointer;
    }
    #submit-event-modal #map-search-results div:hover {
        background: #1e293b;
        color: #a3e635;
    }
    #submit-event-modal #event-map {
        border-radius: 6px;
        border: 1px solid #334155;
    }
    #submit-event-modal #btn-submit-event-cancel,
    #submit-event-modal #btn-submit-event-send-otp {
        background: #1e293b !important;
        color: #f8fafc !important;
        border: 1px solid #334155 !important;
        font-weight: 600 !important;
        padding: 8px 16px !important;
        border-radius: 6px !important;
        cursor: pointer !important;
        transition: background-color 0.15s ease !important;
    }
    #submit-event-modal #btn-submit-event-cancel:hover,
    #submit-event-modal #btn-submit-event-send-otp:hover {
        background: #334155 !important;
        color: #ffffff !important;
    }
    #submit-event-modal #btn-submit-event-submit {
        background: #a3e635 !important;
        color: #020617 !important;
        border: 1px solid #a3e635 !important;
        font-weight: 700 !important;
        padding: 8px 20px !important;
        border-radius: 6px !important;
        cursor: pointer !important;
        transition: background-color 0.15s ease !important;
    }
    #submit-event-modal #btn-submit-event-submit:hover {
        background: #bef264 !important;
        border-color: #bef264 !important;
    }

    /* MAPBOX & LEAFLET CUSTOM STYLES */
    .mapboxgl-ctrl-bottom-right, .mapboxgl-ctrl-bottom-left, .mapboxgl-ctrl-logo, .mapboxgl-ctrl-attrib { display: none !important; }
    .mapboxgl-ctrl-group {
        background: #020617 !important;
        border: 1px solid var(--ep-line) !important;
        border-radius: 6px !important;
        overflow: hidden;
    }
    .mapboxgl-ctrl-group button { border-bottom: 1px solid var(--ep-line) !important; }
    .mapboxgl-ctrl-group button .mapboxgl-ctrl-icon { filter: invert(1) brightness(2); }
    .mapboxgl-popup { max-width: min(270px, 86vw) !important; z-index: 1000 !important; }
    .mapboxgl-popup-content {
        background: #0f172a !important;
        color: #ffffff !important;
        border-radius: 8px !important;
        border: 1px solid #334155 !important;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.75) !important;
        padding: 0 !important;
        overflow: hidden !important;
        scroll-margin: 5rem;
    }
    .mapboxgl-popup-anchor-top .mapboxgl-popup-tip { border-bottom-color: #0f172a !important; }
    .mapboxgl-popup-anchor-bottom .mapboxgl-popup-tip { border-top-color: #0f172a !important; }
    .mapboxgl-popup-anchor-left .mapboxgl-popup-tip { border-right-color: #0f172a !important; }
    .mapboxgl-popup-anchor-right .mapboxgl-popup-tip { border-left-color: #0f172a !important; }
    .mapboxgl-popup-close-button {
        color: #ffffff !important;
        font-size: 13px !important;
        padding: 3px 6px !important;
        background: rgba(2, 6, 23, 0.85) !important;
        border-radius: 0 0 0 6px !important;
        right: 0 !important;
        top: 0 !important;
        z-index: 10 !important;
        line-height: 1 !important;
    }
    .mapboxgl-popup-close-button:hover { color: var(--ep-accent) !important; }
    .leaflet-popup-content-wrapper {
        background: #0f172a !important;
        color: #ffffff !important;
        padding: 0 !important;
        border-radius: 6px !important;
        border: 1px solid #334155 !important;
        box-shadow: 0 10px 24px rgba(0, 0, 0, 0.75) !important;
    }
    .leaflet-popup-content { margin: 0 !important; width: auto !important; }
    .leaflet-popup-tip { background: #0f172a !important; }
    .leaflet-container a.leaflet-popup-close-button { color: #ffffff !important; top: 4px !important; right: 4px !important; }

    @media (max-width: 1023px) {
        #events-page .ep-directory { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        #events-page #events-explorer-map { height: clamp(320px, 52vh, 420px); }
    }
    @media (max-width: 639px) {
        #events-page .ep-actions { display: grid; grid-template-columns: 1fr; width: 100%; }
        #events-page .ep-btn { width: 100%; }
        #events-page .ep-directory { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>
@endpush

@section('content')
<div id="events-page" class="pt-0 pb-16">

    @php
        $upcomingRaceList = (isset($featuredEvents) && $featuredEvents->isNotEmpty())
            ? $featuredEvents
            : ((isset($events) && $events->isNotEmpty()) ? $events->take(3) : collect());

        $monthsId = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $thisMonthYm = now()->format('Y-m');
        $nextMonthYm = now()->addMonth()->format('Y-m');
        $rawMonthReq = (string) request('month', '');
        $selectedMonthNum = '';
        if (preg_match('/^\d{4}-(\d{2})$/', $rawMonthReq, $mMatch)) {
            $selectedMonthNum = (string) ((int) $mMatch[1]);
        } elseif ($rawMonthReq !== '' && ctype_digit($rawMonthReq)) {
            $selectedMonthNum = (string) ((int) $rawMonthReq);
        }
    @endphp

    <!-- Hero Section: Compact, Solid, Zero Vanity Metrics -->
    <section class="bg-slate-950 border-b border-slate-800">
        <div class="ep-shell py-6 sm:py-8 lg:py-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-10 items-start lg:items-center">

                <!-- Left Column: Direct Headline & Actions -->
                <div class="lg:col-span-7 max-w-2xl">
                    <h1 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold text-white leading-tight">
                        Jadwal Lari Indonesia
                        <span class="block text-lime-400 mt-1">Kalender Race Terbaru</span>
                    </h1>

                    <p class="mt-3 sm:mt-4 text-sm sm:text-base text-slate-300 leading-relaxed max-w-xl">
                        Temukan jadwal fun run, 5K, 10K, half marathon, marathon, hingga trail run di seluruh Indonesia lengkap dengan tanggal, lokasi, kategori jarak, dan link pendaftaran resmi.
                    </p>

                    <div class="mt-5 sm:mt-6 grid grid-cols-2 sm:flex sm:flex-wrap gap-2.5 sm:gap-3">
                        <button type="button"
                                id="btn-hero-focus-search"
                                class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold px-4 sm:px-5 text-xs sm:text-sm transition duration-150 focus:outline-none focus:ring-2 focus:ring-lime-400 focus:ring-offset-2 focus:ring-offset-slate-950 cursor-pointer">
                            Cari Event
                        </button>

                        <button type="button"
                                id="btn-open-submit-event"
                                class="w-full sm:w-auto min-h-[44px] inline-flex items-center justify-center gap-1.5 rounded-md bg-slate-900 border border-slate-700 hover:bg-slate-800 hover:border-slate-600 text-white font-semibold px-4 sm:px-5 text-xs sm:text-sm transition duration-150 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 focus:ring-offset-slate-950 cursor-pointer">
                            <span class="text-lime-400 font-bold leading-none">+</span>
                            <span>Submit Event</span>
                        </button>
                    </div>

                    @if($upcomingRaceList->isNotEmpty())
                        @php $mobileLeadRace = $upcomingRaceList->first(); @endphp
                        <!-- Compact Upcoming Race Strip on Mobile (keeps search & results above the fold) -->
                        <a href="{{ $mobileLeadRace->public_url }}"
                           class="mt-5 flex lg:hidden items-center gap-3 p-2.5 rounded-lg bg-slate-900 border border-slate-800 hover:border-slate-700 transition duration-150">
                            <img src="{{ $mobileLeadRace->getHeroImageUrl() ?: $heroFallbackImg }}"
                                 alt="{{ $mobileLeadRace->name }}"
                                 loading="lazy"
                                 class="w-14 h-14 rounded-md object-cover shrink-0 bg-slate-950 border border-slate-800">
                            <div class="min-w-0 flex-1">
                                <div class="text-[11px] font-semibold text-lime-400 uppercase tracking-wide">Race Terdekat</div>
                                <div class="text-sm font-bold text-white truncate mt-0.5">{{ $mobileLeadRace->name }}</div>
                                <div class="text-xs text-slate-300 truncate mt-0.5">
                                    {{ $mobileLeadRace->start_at ? $mobileLeadRace->start_at->translatedFormat('d M Y') : 'Segera' }}
                                    &bull;
                                    {{ $mobileLeadRace->city?->name ?: ($mobileLeadRace->location_name ?: 'Indonesia') }}
                                </div>
                            </div>
                            <span class="shrink-0 px-2.5 py-1.5 rounded-md bg-slate-800 text-xs font-semibold text-white">Lihat</span>
                        </a>
                    @endif
                </div>

                <!-- Right Column: Upcoming Race Card (Desktop Only so Mobile Jumps Straight to Filter & Results) -->
                <div class="hidden lg:flex lg:col-span-5 justify-end">
                    @if($upcomingRaceList->isNotEmpty())
                        <div class="w-full max-w-[450px]"
                             x-data="{
                                 currentIndex: 0,
                                 total: {{ $upcomingRaceList->count() }},
                                 next() { this.currentIndex = (this.currentIndex + 1) % this.total; },
                                 prev() { this.currentIndex = (this.currentIndex - 1 + this.total) % this.total; }
                             }">

                            <div class="relative bg-slate-900 border border-slate-800 rounded-lg p-5">
                                <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-slate-800">
                                    <span class="text-xs font-semibold text-slate-200 uppercase tracking-wider">
                                        Race Mendatang
                                    </span>

                                    @if($upcomingRaceList->count() > 1)
                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="prev()" aria-label="Race sebelumnya"
                                                    class="w-8 h-8 rounded-md bg-slate-950 border border-slate-700 hover:border-slate-500 text-slate-200 hover:text-white flex items-center justify-center text-xs transition cursor-pointer">
                                                <i class="fas fa-chevron-left"></i>
                                            </button>
                                            <span class="text-xs font-semibold text-slate-300 px-2 font-mono tabular-nums"
                                                  x-text="(currentIndex + 1) + '/' + total"></span>
                                            <button type="button" @click="next()" aria-label="Race selanjutnya"
                                                    class="w-8 h-8 rounded-md bg-slate-950 border border-slate-700 hover:border-slate-500 text-slate-200 hover:text-white flex items-center justify-center text-xs transition cursor-pointer">
                                                <i class="fas fa-chevron-right"></i>
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                <div class="relative overflow-hidden mt-4">
                                    @foreach($upcomingRaceList as $idx => $race)
                                        @php
                                            $raceCover = $race->getHeroImageUrl() ?: $heroFallbackImg;
                                            $daysUntil = $race->start_at ? (int) now()->startOfDay()->diffInDays($race->start_at->copy()->startOfDay(), false) : null;
                                        @endphp
                                        <div x-show="currentIndex === {{ $idx }}"
                                             x-cloak
                                             class="space-y-3.5">

                                            <a href="{{ $race->public_url }}"
                                               class="block relative aspect-[16/9] w-full rounded-md overflow-hidden bg-slate-950 border border-slate-800">
                                                <img src="{{ $raceCover }}"
                                                     alt="{{ $race->name }}"
                                                     loading="lazy"
                                                     class="w-full h-full object-cover">
                                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent"></div>

                                                @if($race->raceDistances && $race->raceDistances->isNotEmpty())
                                                    <div class="absolute bottom-2.5 left-2.5 flex flex-wrap gap-1.5 z-10">
                                                        @foreach($race->raceDistances->take(4) as $d)
                                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-950 border border-slate-700 text-white">
                                                                {{ $d->name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if($daysUntil !== null && $daysUntil >= 0)
                                                    <div class="absolute top-2.5 right-2.5 z-10">
                                                        @if($daysUntil > 0)
                                                            <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-slate-950 border border-slate-700 text-lime-400">
                                                                H-{{ $daysUntil }}
                                                            </span>
                                                        @else
                                                            <span class="px-2 py-0.5 rounded bg-rose-950 border border-rose-700 text-rose-200 text-[11px] font-bold">
                                                                HARI INI
                                                            </span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </a>

                                            <div>
                                                <a href="{{ $race->public_url }}"
                                                   class="block text-base font-bold text-white hover:text-lime-400 transition line-clamp-1">
                                                    {{ $race->name }}
                                                </a>

                                                <div class="mt-2.5 space-y-1 text-sm">
                                                    <div class="flex gap-3">
                                                        <span class="w-16 text-slate-400 font-medium shrink-0">Tanggal</span>
                                                        <span class="text-slate-200">
                                                            {{ $race->start_at ? $race->start_at->translatedFormat('l, d F Y') : 'Segera diumumkan' }}
                                                        </span>
                                                    </div>
                                                    <div class="flex gap-3">
                                                        <span class="w-16 text-slate-400 font-medium shrink-0">Lokasi</span>
                                                        <span class="text-slate-200 line-clamp-1">
                                                            {{ $race->city?->name ?: ($race->location_name ?: 'Indonesia') }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="pt-1">
                                                <a href="{{ $race->public_url }}"
                                                   class="w-full min-h-[42px] inline-flex items-center justify-center rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold px-4 text-sm transition duration-150">
                                                    Lihat Detail Race
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

            </div>
        </div>
    </section>

    <!-- Sticky Mobile-First Search & Filter Command Bar -->
    <div id="events-sticky-filter" class="ep-sticky-bar">
        <div class="ep-shell py-3">
            <form id="filter-form" autocomplete="off">
                @if(request('city'))
                    <input type="hidden" name="city" value="{{ request('city') }}">
                @endif
                @if(request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <input type="hidden" name="time" id="filter-input-time" value="{{ request('time') === 'all' ? 'all' : '' }}">
                <input type="hidden" name="month" id="filter-input-month" value="{{ request('month') }}">
                <input type="hidden" name="date_from" id="filter-input-date-from" value="{{ request('date_from') }}">
                <input type="hidden" name="date_to" id="filter-input-date-to" value="{{ request('date_to') }}">
                <input type="hidden" name="city_id" id="filter-input-city-id" value="{{ request('city_id') }}">
                <input type="hidden" name="race_distance_id" id="filter-input-distance-id" value="{{ request('race_distance_id') }}">
                <input type="hidden" name="race_type_id" id="filter-input-type-id" value="{{ request('race_type_id') }}">

                <!-- Primary Command Row: Always Accessible on Mobile & Desktop -->
                <div class="flex items-center gap-2">
                    <div class="relative flex-1 min-w-0">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                        </svg>
                        <input type="search"
                               name="search"
                               id="filter-search-input"
                               value="{{ request('search') }}"
                               enterkeyhint="search"
                               placeholder="Cari nama event, kota, atau lokasi..."
                               aria-label="Cari nama event, kota, atau lokasi"
                               class="ep-control !pl-10 !pr-10">
                        <button type="button"
                                id="btn-clear-search"
                                aria-label="Hapus pencarian"
                                class="{{ request('search') ? '' : 'hidden' }} absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-md text-slate-400 hover:text-white hover:bg-slate-800 flex items-center justify-center transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Desktop Inline Quick Dropdowns -->
                    <div class="hidden lg:flex items-center gap-2 shrink-0">
                        <select id="desktop-month-select" aria-label="Filter bulan" class="ep-control !w-36">
                            <option value="">Semua Bulan</option>
                            @foreach($monthsId as $mNum => $mLabel)
                                <option value="{{ $mNum }}" @selected($selectedMonthNum === (string) $mNum)>{{ $mLabel }}</option>
                            @endforeach
                        </select>

                        <select id="desktop-city-select" aria-label="Filter kota" class="ep-control !w-40">
                            <option value="">Semua Kota</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" @selected((string) request('city_id') === (string) $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </select>

                        <select id="desktop-distance-select" aria-label="Filter jarak" class="ep-control !w-36">
                            <option value="">Semua Jarak</option>
                            @foreach($raceDistances as $distance)
                                <option value="{{ $distance->id }}" @selected((string) request('race_distance_id') === (string) $distance->id)>{{ $distance->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filter Drawer Trigger (Mobile: All Filters | Desktop: Date Range & Race Type) -->
                    <button type="button"
                            id="btn-open-filter-drawer"
                            aria-haspopup="dialog"
                            aria-controls="filter-drawer-modal"
                            class="h-11 px-3.5 rounded-md bg-slate-900 border border-slate-700 hover:border-slate-500 text-white text-xs sm:text-sm font-semibold inline-flex items-center gap-2 shrink-0 transition duration-150 cursor-pointer">
                        <svg class="w-4 h-4 text-slate-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span class="lg:hidden">Filter</span>
                        <span class="hidden lg:inline">Tanggal &amp; Filter</span>
                        <span id="filter-active-badge" class="hidden px-1.5 py-0.5 rounded bg-lime-400 text-slate-950 font-mono text-[11px] font-bold leading-none">0</span>
                    </button>
                </div>

                <!-- Quick Horizontal Presets: 1-Tap Time & Distance -->
                <div class="ep-scroll-row mt-2.5" id="quick-presets-row">
                    <button type="button" class="ep-chip-btn quick-time-btn {{ !request('month') && !request('date_from') && !request('date_to') && request('time') !== 'all' ? 'is-active' : '' }}" data-quick-time="upcoming">Mendatang</button>
                    <button type="button" class="ep-chip-btn quick-time-btn {{ request('month') === $thisMonthYm ? 'is-active' : '' }}" data-quick-month="{{ $thisMonthYm }}">Bulan Ini</button>
                    <button type="button" class="ep-chip-btn quick-time-btn {{ request('month') === $nextMonthYm ? 'is-active' : '' }}" data-quick-month="{{ $nextMonthYm }}">Bulan Depan</button>
                    <button type="button" class="ep-chip-btn quick-time-btn {{ request('time') === 'all' ? 'is-active' : '' }}" data-quick-time="all">Semua Waktu</button>

                    <span class="w-px h-4 bg-slate-800 mx-1 shrink-0" aria-hidden="true"></span>

                    @foreach($raceDistances as $distance)
                        <button type="button"
                                class="ep-chip-btn quick-filter-btn {{ (string) request('race_distance_id') === (string) $distance->id ? 'is-active' : '' }}"
                                data-filter-type="distance"
                                data-value="{{ $distance->id }}">
                            {{ $distance->name }}
                        </button>
                    @endforeach
                </div>

                <!-- Active Filter Chips Summary (Visible only when user has active filters) -->
                <div id="active-filter-chips-bar" class="hidden mt-2.5 pt-2.5 border-t border-slate-800 flex items-center gap-2 flex-wrap">
                    <div id="active-filter-chips" class="flex items-center gap-1.5 flex-wrap"></div>
                    <button type="button"
                            id="btn-reset-all-filters"
                            class="text-xs font-semibold text-slate-300 hover:text-lime-400 px-2 py-1 rounded transition cursor-pointer ml-auto">
                        Reset semua
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Results Section -->
    <section id="events-results-anchor" class="ep-section ep-shell">
        <div class="ep-list-head flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="text-lg sm:text-xl font-bold text-white">Kalender Event Lari</h2>
                <p id="events-result-summary" class="text-xs sm:text-sm text-slate-300 mt-0.5">
                    Menampilkan <span class="font-mono font-semibold text-white">{{ $events->total() }}</span> jadwal event
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                <button type="button" id="btn-toggle-explorer-map"
                        class="inline-flex items-center gap-2 h-9 px-3.5 rounded-md bg-slate-900 border border-slate-700 hover:border-lime-400 text-xs font-semibold text-slate-200 hover:text-white transition cursor-pointer">
                    <span id="label-toggle-explorer-map">Lihat Peta</span>
                    <span id="events-map-count" class="font-mono text-[11px] text-lime-400">({{ count($mapEvents ?? []) }})</span>
                </button>
                <div class="ep-view-switcher" role="group" aria-label="Pilihan tampilan jadwal">
                    <button type="button" id="btn-view-list" class="ep-view-btn is-active" onclick="setEventsView('list')" title="Tampilan List" aria-pressed="true">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span>List</span>
                    </button>
                    <button type="button" id="btn-view-card" class="ep-view-btn" onclick="setEventsView('card')" title="Tampilan Card" aria-pressed="false">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Card</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Lazy-loaded Map Explorer (Hidden by default until user clicks "Lihat Peta") --}}
        <div id="events-explorer-map-wrap" class="hidden mb-6">
            <div id="events-explorer-map-section" class="ep-map-shell">
                <div class="ep-map-toolbar" id="btn-toggle-events-map">
                    <div class="ep-map-tools">
                        <div id="events-map-layer-dropdown-wrap" class="relative inline-block">
                            <button type="button" id="btn-toggle-events-map-layer" class="ep-tool-btn" onclick="toggleEventsMapLayerMenu()">
                                <i class="fas fa-layer-group text-lime-400"></i>
                                <span id="label-events-active-layer">Streets</span>
                                <i class="fas fa-chevron-down text-[8px] opacity-70 ml-0.5"></i>
                            </button>

                            <div id="events-map-layer-menu" class="hidden absolute left-0 top-full mt-1.5 z-[9999] min-w-[170px] border border-slate-700 bg-slate-900 rounded-md shadow-xl overflow-hidden divide-y divide-slate-800">
                                @foreach([
                                    'streets' => 'Liberty (Default)',
                                    'outdoors' => 'Bright',
                                    'dark' => 'Dark Mode',
                                    'satellite' => 'Fiord (Dark Blue)',
                                ] as $layerKey => $layerLabel)
                                    <button type="button"
                                            onclick="setEventsMapLayer('{{ $layerKey }}')"
                                            class="w-full px-3.5 py-2.5 text-left text-xs font-semibold text-slate-200 hover:text-white hover:bg-slate-800 transition flex items-center justify-between">
                                        <span>{{ $layerLabel }}</span>
                                        <i class="fas fa-check text-lime-400 text-[10px] layer-check-icon {{ $layerKey === 'streets' ? '' : 'hidden' }}" data-layer="{{ $layerKey }}"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <button type="button" id="btn-events-map-locate-me" class="ep-tool-btn">
                            <i class="fas fa-location-crosshairs text-lime-400"></i>
                            Lokasi Saya
                        </button>
                        <button type="button" id="btn-events-map-recenter" class="ep-tool-btn">
                            Pusatkan
                        </button>
                    </div>

                    <button type="button" id="btn-events-map-minimize-toggle" class="ep-tool-btn">
                        <span id="label-events-map-toggle">Sembunyikan</span>
                        <i id="icon-events-map-toggle" class="fas fa-chevron-up text-[8px]"></i>
                    </button>
                </div>

                <div id="events-map-collapse-wrap">
                    <div id="events-explorer-map"></div>

                    <div class="ep-map-filter">
                        <button type="button"
                                onclick="setEventsMapTypeFilter('')"
                                class="btn-event-map-pill is-active"
                                data-map-type="">
                            Semua
                        </button>

                        @foreach($raceTypes as $rType)
                            <button type="button"
                                    onclick="setEventsMapTypeFilter('{{ $rType->id }}')"
                                    class="btn-event-map-pill"
                                    data-map-type="{{ $rType->id }}">
                                {{ $rType->name }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Subtle Skeleton Loader during AJAX filter/search --}}
        <div id="loading-indicator" class="hidden space-y-3.5 mb-4" aria-live="polite" aria-label="Memuat jadwal">
            @for($sk = 0; $sk < 3; $sk++)
                <div class="bg-slate-900 border border-slate-800 rounded-lg p-4 sm:p-5 animate-pulse">
                    <div class="flex flex-col md:flex-row gap-4 md:items-center">
                        <div class="w-full md:w-44 h-36 md:h-28 rounded-md bg-slate-800 shrink-0"></div>
                        <div class="flex-1 space-y-2.5">
                            <div class="flex gap-2">
                                <div class="h-5 w-16 rounded bg-slate-800"></div>
                                <div class="h-5 w-20 rounded bg-slate-800"></div>
                            </div>
                            <div class="h-5 w-3/4 rounded bg-slate-800"></div>
                            <div class="h-4 w-1/2 rounded bg-slate-800"></div>
                            <div class="flex gap-1.5 pt-1">
                                <div class="h-5 w-10 rounded bg-slate-800"></div>
                                <div class="h-5 w-12 rounded bg-slate-800"></div>
                            </div>
                        </div>
                        <div class="h-10 w-full md:w-28 rounded-md bg-slate-800 shrink-0"></div>
                    </div>
                </div>
            @endfor
        </div>

        <div id="events-container">
            @include('events.partials.list', ['events' => $events])
        </div>

        <div id="pagination-container" class="mt-8">
            {{ $events->links() }}
        </div>

        <!-- EO Strip placed below event list so runners reach search & results first -->
        <div class="ep-ops">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-lime-400">Untuk Penyelenggara Event</div>
                <h2 class="text-base font-bold text-white mt-1">Publikasikan event dan buka pendaftaran tanpa biaya awal</h2>
                <p class="text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                    Listing event, halaman pendaftaran mandiri, tiket QR, notifikasi WhatsApp, dan pembayaran online dalam satu alur terpusat.
                </p>
            </div>

            <div class="ep-actions shrink-0">
                <a href="{{ route('eo.landing') }}" class="ep-btn ep-btn--primary">Buat Registration Page</a>
                <button type="button" onclick="document.getElementById('btn-open-submit-event').click()" class="ep-btn">Submit Event Gratis</button>
            </div>
        </div>
    </section>

    <section class="ep-seo ep-shell">
        @php
            $months = [
                1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
            ];

            $seoCities = [
                'jakarta'=>'Jakarta','bandung'=>'Bandung','surabaya'=>'Surabaya','yogyakarta'=>'Yogyakarta',
                'malang'=>'Malang','bali'=>'Bali','semarang'=>'Semarang','bogor'=>'Bogor',
                'makassar'=>'Makassar','medan'=>'Medan','balikpapan'=>'Balikpapan','batam'=>'Batam'
            ];

            $seoCategories = [
                '5k'=>'Jadwal lari 5K','10k'=>'Jadwal lari 10K','half-marathon'=>'Jadwal half marathon',
                'marathon'=>'Jadwal marathon','trail-run'=>'Jadwal trail run','fun-run'=>'Jadwal fun run',
                'virtual-run'=>'Jadwal virtual run','ultra-marathon'=>'Jadwal ultra marathon'
            ];
        @endphp

        <div class="mb-10">
            <h2 class="text-base font-semibold text-white mb-3">Jadwal Lari Berdasarkan Bulan</h2>

            <div class="ep-directory">
                @foreach($months as $num => $monthName)
                    <a href="{{ route('events.index') }}?month={{ sprintf('%04d-%02d', 2026, $num) }}">
                        Jadwal Lari {{ $monthName }} 2026
                    </a>
                @endforeach
            </div>
        </div>

        <div class="mb-10">
            <h2 class="text-base font-semibold text-white mb-3">Jadwal Lari Berdasarkan Kota</h2>

            <div class="ep-directory">
                @foreach($seoCities as $slug => $cityName)
                    <a href="/event-lari-di-{{ $slug }}">Event Lari di {{ $cityName }}</a>
                @endforeach
            </div>
        </div>

        <div>
            <h2 class="text-base font-semibold text-white mb-3">Jadwal Lari Berdasarkan Kategori</h2>

            <div class="ep-directory">
                @foreach($seoCategories as $slug => $label)
                    <a href="/jadwal-{{ $slug }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>

        <div class="ep-copy-panel">
            <h2 class="text-base font-semibold text-white mb-3">Panduan Memilih Event Lari</h2>

            <div class="max-w-4xl space-y-3 text-sm text-slate-300 leading-relaxed">
                <p>
                    Sebelum mendaftar lomba lari, sesuaikan pilihan rute dengan tingkat kebugaran,
                    target latihan, jarak tempuh, lokasi, dan kesiapan fisik. Pelari pemula disarankan
                    memulai dari fun run atau 5K, sedangkan pelari berpengalaman dapat mempersiapkan
                    10K, half marathon, marathon, maupun trail run.
                </p>
                <p>
                    Perhatikan cut-off time (COT), elevasi rute, fasilitas race pack, titik hidrasi (water station),
                    keamanan medis, serta rekam jejak penyelenggara lomba agar pengalaman race berjalan aman
                    dan terukur.
                </p>
            </div>
        </div>

        @php
            $faqs = [
                ['q'=>'Apa itu jadwal lari?','a'=>'Jadwal lari adalah kalender informasi event lomba lari yang disusun berdasarkan tanggal pelaksanaan, lokasi kota, kategori jarak, dan jenis perlombaan seperti fun run, 5K, 10K, half marathon, marathon, trail run, hingga virtual run.'],
                ['q'=>'Bagaimana cara mencari event lari terdekat?','a'=>'Gunakan filter kota, bulan pelaksanaan, kategori jarak, atau peta interaktif di Ruang Lari untuk menemukan perlombaan yang sesuai dengan lokasi dan jadwal latihan Anda.'],
                ['q'=>'Apa saja kategori jarak lomba lari yang tersedia?','a'=>'Kategori umum mencakup 5K, 10K, half marathon (21.1 km), marathon (42.2 km), ultra marathon, trail run, fun run keluarga, hingga virtual run.'],
                ['q'=>'Apakah data jadwal lari di Ruang Lari selalu diperbarui?','a'=>'Ya. Kalender event diperbarui secara teratur berdasarkan informasi resmi dari penyelenggara lomba, komunitas, dan kanal pendaftaran terverifikasi.'],
                ['q'=>'Bagaimana cara mengajukan event lari ke Ruang Lari?','a'=>'Gunakan tombol Submit Event Gratis untuk melengkapi nama lomba, tanggal, lokasi, kategori jarak, banner, dan tautan pendaftaran resmi tanpa dipungut biaya.'],
            ];
        @endphp

        <div class="ep-faq" x-data="{active:null}">
            <h2 class="text-base font-semibold text-white mb-3 pt-6">Pertanyaan Umum Seputar Jadwal Lari</h2>

            @foreach($faqs as $i => $faq)
                <div class="ep-faq-item">
                    <button type="button" @click="active = active === {{ $i }} ? null : {{ $i }}">
                        <span>{{ $faq['q'] }}</span>
                        <i class="fas fa-plus text-xs text-lime-400 transition-transform duration-150"
                           :class="active === {{ $i }} ? 'rotate-45' : ''"></i>
                    </button>
                    <div x-show="active === {{ $i }}" x-collapse x-cloak class="ep-faq-answer">
                        {{ $faq['a'] }}
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</div>

{{-- Mobile Bottom Sheet & Desktop Filter Modal --}}
<div id="filter-drawer-modal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="filter-drawer-title">
    <div id="filter-drawer-backdrop" class="fixed inset-0 bg-slate-950/80"></div>

    <div class="relative min-h-screen flex items-end sm:items-center justify-center sm:p-4 pointer-events-none">
        <div class="pointer-events-auto w-full sm:max-w-lg max-h-[88dvh] bg-slate-900 border-t sm:border border-slate-800 rounded-t-lg sm:rounded-lg flex flex-col overflow-hidden shadow-2xl">
            <div class="sm:hidden pt-2.5 pb-1 flex justify-center shrink-0">
                <span class="w-10 h-1 rounded-sm bg-slate-700"></span>
            </div>

            <div class="px-5 py-3.5 border-b border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 id="filter-drawer-title" class="text-base font-bold text-white">Filter Jadwal Lari</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Atur rentang tanggal, kota, jarak, atau jenis lomba.</p>
                </div>
                <button type="button" id="btn-close-filter-drawer" aria-label="Tutup filter"
                        class="w-9 h-9 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-600 text-slate-300 hover:text-white flex items-center justify-center transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="px-5 py-4 overflow-y-auto space-y-5 flex-1">
                <!-- 1. Periode Cepat -->
                <div>
                    <span class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Waktu Pelaksanaan</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <button type="button" class="ep-drawer-option drawer-time-btn" data-drawer-time="upcoming">Mendatang</button>
                        <button type="button" class="ep-drawer-option drawer-time-btn" data-drawer-month="{{ $thisMonthYm }}">Bulan Ini</button>
                        <button type="button" class="ep-drawer-option drawer-time-btn" data-drawer-month="{{ $nextMonthYm }}">Bulan Depan</button>
                        <button type="button" class="ep-drawer-option drawer-time-btn" data-drawer-time="all">Semua Waktu</button>
                    </div>
                </div>

                <!-- 2. Bulan & Rentang Tanggal -->
                <div class="space-y-3 pt-1 border-t border-slate-800">
                    <div>
                        <label for="drawer-month-select" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Pilih Bulan</label>
                        <select id="drawer-month-select" class="ep-control">
                            <option value="">Semua Bulan</option>
                            @foreach($monthsId as $mNum => $mLabel)
                                <option value="{{ $mNum }}">{{ $mLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <span class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Atau Rentang Tanggal Spesifik</span>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label for="drawer-date-from" class="block text-[11px] text-slate-400 mb-1">Dari Tanggal</label>
                                <input type="date" id="drawer-date-from" class="ep-control">
                            </div>
                            <div>
                                <label for="drawer-date-to" class="block text-[11px] text-slate-400 mb-1">Sampai Tanggal</label>
                                <input type="date" id="drawer-date-to" class="ep-control">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Kota -->
                <div class="pt-1 border-t border-slate-800">
                    <label for="drawer-city-select" class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Kota / Lokasi</label>
                    <select id="drawer-city-select" class="ep-control">
                        <option value="">Semua Kota</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Kategori Jarak -->
                <div class="pt-1 border-t border-slate-800">
                    <span class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Kategori Jarak</span>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="ep-drawer-option drawer-distance-btn" data-value="">Semua Jarak</button>
                        @foreach($raceDistances as $distance)
                            <button type="button" class="ep-drawer-option drawer-distance-btn" data-value="{{ $distance->id }}">{{ $distance->name }}</button>
                        @endforeach
                    </div>
                </div>

                <!-- 5. Jenis Lomba -->
                <div class="pt-1 border-t border-slate-800">
                    <span class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2">Jenis Lomba</span>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="ep-drawer-option drawer-type-btn" data-value="">Semua Jenis</button>
                        @foreach($raceTypes as $type)
                            <button type="button" class="ep-drawer-option drawer-type-btn" data-value="{{ $type->id }}">{{ $type->name }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="px-5 py-3.5 border-t border-slate-800 bg-slate-900 grid grid-cols-2 gap-3 shrink-0">
                <button type="button" id="btn-drawer-reset"
                        class="h-11 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 font-semibold text-sm transition cursor-pointer">
                    Reset Filter
                </button>
                <button type="button" id="btn-drawer-apply"
                        class="h-11 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                    Terapkan Filter
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Submit Event modal: IDs retained for existing JS --}}
<div id="submit-event-modal" class="fixed inset-0 z-[9999] hidden overflow-y-auto">
    <div class="fixed inset-0 bg-slate-950/85"></div>

    <div class="relative min-h-screen flex items-center justify-center p-3 sm:p-6">
        <div class="ep-modal">
            <div class="ep-modal-head">
                <div>
                    <h3 class="text-lg font-bold text-white">Ajukan Event Lari Baru</h3>
                    <p class="text-xs text-slate-400 mt-0.5">Daftarkan event lari Anda untuk ditayangkan gratis di kalender Ruang Lari.</p>
                </div>
                <button type="button" id="btn-close-submit-event" class="w-9 h-9 rounded-md border border-slate-700 text-slate-300 hover:text-white hover:border-slate-500 flex items-center justify-center transition cursor-pointer" aria-label="Tutup modal">
                    <i class="fas fa-times text-sm"></i>
                </button>
            </div>

            <div id="submit-event-alert" class="hidden px-5 pt-4"></div>

            <form id="submit-event-form" class="ep-modal-body">
                <input type="text" name="website" id="submit_event_website" class="hidden" tabindex="-1" autocomplete="off">
                <input type="hidden" name="started_at" id="submit_event_started_at" value="0">
                <input type="hidden" name="otp_id" id="submit_event_otp_id" value="">

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="space-y-4">
                        <section class="ep-form-section">
                            <div class="ep-form-section-title">01 / Informasi Utama</div>

                            <div class="space-y-3">
                                <div>
                                    <label for="submit_event_name">Nama Event *</label>
                                    <input type="text" name="event_name" id="submit_event_name" placeholder="Contoh: Jakarta City Run 2026" required>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="submit_event_date">Tanggal Event *</label>
                                        <input type="date" name="event_date" id="submit_event_date" required>
                                    </div>
                                    <div>
                                        <label for="submit_event_time">Jam Mulai</label>
                                        <input type="time" name="start_time" id="submit_event_time" value="05:00">
                                    </div>
                                </div>

                                <div>
                                    <label for="submit_event_race_type_id">Jenis Lomba</label>
                                    <select name="race_type_id" id="submit_event_race_type_id">
                                        <option value="">Pilih Jenis</option>
                                        @foreach($raceTypes as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section class="ep-form-section">
                            <div class="ep-form-section-title">02 / Banner Event</div>

                            <div id="banner-dropzone">
                                <input type="file" name="banner" id="submit_event_banner" accept="image/png,image/jpeg,image/jpg,image/webp" class="hidden">

                                <div id="banner-dropzone-default">
                                    <i class="fas fa-arrow-up-from-bracket text-xl text-lime-400"></i>
                                    <p class="mt-2 text-xs font-semibold text-white">Upload Banner Landscape</p>
                                    <p class="mt-1 text-xs text-slate-400">PNG, JPG, WEBP · Maksimum 2MB</p>
                                </div>

                                <div id="banner-dropzone-preview" class="hidden">
                                    <img id="banner-preview-img" src="" class="max-h-36 mx-auto object-cover rounded-md">
                                    <span id="banner-filename" class="block mt-2 text-xs text-slate-300"></span>
                                    <button type="button" id="btn-remove-banner" class="mt-2 text-xs font-semibold text-red-400 hover:text-red-300 transition">Ganti Banner</button>
                                </div>
                            </div>
                        </section>

                        <section class="ep-form-section">
                            <div class="ep-form-section-title">03 / Kategori Jarak</div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                @foreach($raceDistances as $distance)
                                    <label class="race-distance-item">
                                        <input type="checkbox" name="race_distance_ids[]" value="{{ $distance->id }}" class="race-distance-cb">
                                        <span>{{ $distance->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="mt-3">
                                <label for="submit_event_custom_distances">Jarak Custom (Opsional)</label>
                                <input type="text" name="custom_distances" id="submit_event_custom_distances" placeholder="Contoh: 7K, 100K, 50 mil">
                            </div>
                        </section>
                    </div>

                    <div class="space-y-4">
                        <section class="ep-form-section">
                            <div class="flex items-center justify-between gap-2 pb-2 mb-3 border-b border-slate-800">
                                <div class="ep-form-section-title !mb-0 !pb-0 !border-0">04 / Lokasi Event</div>
                                <button type="button" id="btn-toggle-modal-map" class="h-8 px-3 rounded bg-slate-900 border border-slate-700 hover:border-lime-400 text-[11px] font-semibold text-slate-200 transition">
                                    Tandai di Peta (Opsional)
                                </button>
                            </div>

                            <div id="modal-map-collapse" class="hidden mb-3">
                                <div class="flex gap-2 mb-2.5">
                                    <input type="text" id="submit_map_search_input" placeholder="Cari venue atau alamat di peta..." autocomplete="off">
                                    <button type="button" id="btn-geolocation" class="ep-btn !min-h-[40px] shrink-0" title="Gunakan Lokasi Saya">
                                        <i class="fas fa-crosshairs text-lime-400"></i>
                                    </button>
                                </div>

                                <button type="button" id="btn-clear-map-search" class="hidden"></button>
                                <i id="map-search-icon" class="hidden"></i>
                                <div id="map-search-results" class="hidden"></div>

                                <div class="relative">
                                    <div id="event-map" class="w-full h-44 bg-slate-950"></div>
                                    <div id="map-geocoding-status" class="absolute left-2 bottom-2 text-[11px] px-2 py-0.5 rounded bg-slate-950 text-lime-400"></div>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <div>
                                    <label for="submit_event_city_id">Kota / Kabupaten</label>
                                    <select name="city_id" id="submit_event_city_id">
                                        <option value="">Pilih Kota</option>
                                        @foreach($cities as $city)
                                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="submit_event_location">Nama Venue *</label>
                                    <input type="text" name="location_name" id="submit_event_location" placeholder="Contoh: Plaza Parkir Timur GBK Senayan" required>
                                </div>
                                <div>
                                    <label for="submit_event_address">Alamat Lengkap</label>
                                    <input type="text" name="location_address" id="submit_event_address" placeholder="Contoh: Jl. Pintu Satu Senayan, Gelora, Jakarta Pusat">
                                </div>
                            </div>
                        </section>

                        <section class="ep-form-section">
                            <div class="ep-form-section-title">05 / Tautan & Penyelenggara</div>
                            <div class="space-y-3">
                                <div>
                                    <label for="submit_event_registration_link">Link Pendaftaran Resmi</label>
                                    <input type="text" name="registration_link" id="submit_event_registration_link" placeholder="https://...">
                                </div>
                                <div>
                                    <label for="submit_event_social_media_link">Instagram / Media Sosial Event</label>
                                    <input type="text" name="social_media_link" id="submit_event_social_media_link" placeholder="@jakartarun / https://instagram.com/...">
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="submit_event_organizer_name">Penyelenggara / EO</label>
                                        <input type="text" name="organizer_name" id="submit_event_organizer_name" placeholder="Nama EO / Komunitas">
                                    </div>
                                    <div>
                                        <label for="submit_event_organizer_contact">Kontak EO</label>
                                        <input type="text" name="organizer_contact" id="submit_event_organizer_contact" placeholder="Email / No. WA">
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="ep-form-section">
                            <div class="ep-form-section-title">06 / Verifikasi Kontributor</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="submit_event_contributor_name">Nama Pengirim</label>
                                    <input type="text" name="contributor_name" id="submit_event_contributor_name" placeholder="Nama Anda">
                                </div>
                                <div>
                                    <label for="submit_event_contributor_email">Email Verifikasi *</label>
                                    <input type="email" name="contributor_email" id="submit_event_contributor_email" placeholder="email@domain.com" required>
                                </div>
                            </div>

                            <div class="mt-3">
                                <label for="submit_event_notes">Catatan Tambahan</label>
                                <textarea name="notes" id="submit_event_notes" rows="2" placeholder="Informasi biaya pendaftaran, racepack, atau detail penting lainnya..."></textarea>
                            </div>

                            <div class="grid grid-cols-[1fr_auto] gap-2 mt-3 items-end">
                                <div>
                                    <label for="submit_event_otp_code">Kode OTP *</label>
                                    <input type="text" inputmode="numeric" maxlength="6" name="otp_code" id="submit_event_otp_code" placeholder="6 digit kode OTP">
                                </div>
                                <button type="button" id="btn-submit-event-send-otp" class="ep-btn !min-h-[38px] shrink-0">Kirim OTP</button>
                            </div>
                        </section>
                    </div>
                </div>
            </form>

            <div class="ep-modal-foot flex-col sm:flex-row !items-stretch sm:!items-center">
                <div class="text-xs text-slate-400">Kode OTP dikirim ke email untuk verifikasi keabsahan data.</div>
                <div class="grid grid-cols-2 sm:flex gap-2">
                    <button type="button" id="btn-submit-event-cancel" class="ep-btn !h-10">Batal</button>
                    <button type="button" id="btn-submit-event-submit" class="ep-btn ep-btn--primary !h-10">Submit Event</button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
@include('partials.map-config', ['rlDeferMaplibrePlugin' => true])
<script>
document.addEventListener('DOMContentLoaded', function () {
    const mapboxToken = window.RL_MAPBOX_TOKEN || '';
    const useLeafletOsm = !mapboxToken;
    let mapboxLoadPromise = null;
    let leafletLoadPromise = null;

    function loadScriptSequential(src) {
        return new Promise(function (resolve, reject) {
            const existing = document.querySelector('script[src="' + src + '"]');
            if (existing) {
                resolve();
                return;
            }
            const script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = resolve;
            script.onerror = reject;
            document.head.appendChild(script);
        });
    }

    function loadLeafletAssets() {
        if (typeof L !== 'undefined' && typeof L.maplibreGL === 'function') {
            return Promise.resolve();
        }
        if (leafletLoadPromise) return leafletLoadPromise;

        if (!document.querySelector('link[href*="leaflet.css"]')) {
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(link);
        }
        if (!document.querySelector('link[href*="maplibre-gl.css"]')) {
            const mlCss = document.createElement('link');
            mlCss.rel = 'stylesheet';
            mlCss.href = 'https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css';
            document.head.appendChild(mlCss);
        }

        leafletLoadPromise = loadScriptSequential('https://unpkg.com/leaflet@1.9.4/dist/leaflet.js')
            .then(function () { return loadScriptSequential('https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js'); })
            .then(function () { return loadScriptSequential('https://unpkg.com/@maplibre/maplibre-gl-leaflet@0.1.4/leaflet-maplibre-gl.js'); })
            .catch(function (err) {
                console.warn('MapLibre GL plugin fallback to raster OSM:', err);
            });

        return leafletLoadPromise;
    }

    function loadMapboxAssets() {
        if (useLeafletOsm) {
            return loadLeafletAssets();
        }
        if (typeof mapboxgl !== 'undefined') {
            if (mapboxToken) mapboxgl.accessToken = mapboxToken;
            return Promise.resolve();
        }
        if (mapboxLoadPromise) return mapboxLoadPromise;

        mapboxLoadPromise = new Promise(function (resolve, reject) {
            if (!document.querySelector('link[href*="mapbox-gl.css"]')) {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css';
                document.head.appendChild(link);
            }
            const script = document.createElement('script');
            script.src = 'https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js';
            script.async = true;
            script.onload = function () {
                if (typeof mapboxgl !== 'undefined' && mapboxToken) {
                    mapboxgl.accessToken = mapboxToken;
                }
                resolve();
            };
            script.onerror = reject;
            document.head.appendChild(script);
        });

        return mapboxLoadPromise;
    }

    // ----------------------------------------------------
    // 1. EXPLORER MAP ENGINE (OPENSTREETMAP / MAPBOX GL)
    // ----------------------------------------------------
    let initialEvents = @json($mapEvents ?? []);
    let currentMapEvents = Array.isArray(initialEvents) ? initialEvents : [];
    let eventsExplorerMap = null;
    let leafletTileLayer = null;
    let leafletMarkersLayer = null;
    let leafletMarkersById = {};
    let userLocationMarker = null;
    let activePopup = null;
    let activeLayerKey = 'streets';
    let activeTypeFilter = '';

    const CLUSTER_SOURCE_ID = 'events-cluster-source';
    const LAYER_CLUSTERS = 'events-layer-clusters';
    const LAYER_CLUSTER_COUNT = 'events-layer-cluster-count';
    const LAYER_UNCLUSTERED = 'events-layer-unclustered';
    const LAYER_UNCLUSTERED_INNER = 'events-layer-unclustered-inner';

    const mapStyles = {
        streets: 'mapbox://styles/mapbox/streets-v12',
        outdoors: 'mapbox://styles/mapbox/outdoors-v12',
        dark: 'mapbox://styles/mapbox/dark-v11',
        satellite: 'mapbox://styles/mapbox/satellite-streets-v12'
    };

    function renderLeafletExplorerMarkers() {
        if (!eventsExplorerMap || !leafletMarkersLayer || typeof L === 'undefined') return;
        leafletMarkersLayer.clearLayers();
        leafletMarkersById = {};

        const geojson = buildEventsGeoJson(currentMapEvents);
        geojson.features.forEach(f => {
            const props = f.properties;
            const [lng, lat] = f.geometry.coordinates;
            const marker = L.circleMarker([lat, lng], {
                radius: props.is_featured ? 8 : 7,
                color: props.is_featured ? '#07101c' : '#ccff00',
                weight: 2,
                fillColor: props.is_featured ? '#ccff00' : '#0b1522',
                fillOpacity: 1
            });
            let distances = [];
            try { distances = typeof props.distances === 'string' ? JSON.parse(props.distances) : []; } catch (e) {}
            marker.bindPopup(buildEventPopupHtml({
                id: props.id,
                name: props.name,
                url: props.url,
                hero_image: props.hero_image,
                start_at: props.start_at,
                city: props.city,
                location_name: props.location_name,
                race_type: props.race_type,
                distances: distances,
                is_featured: props.is_featured
            }), { maxWidth: 270 });
            marker.addTo(leafletMarkersLayer);
            leafletMarkersById[String(props.id)] = marker;
        });
    }

    function initEventsExplorerMap() {
        const mapContainer = document.getElementById('events-explorer-map');
        if (!mapContainer || eventsExplorerMap) return;

        if (useLeafletOsm) {
            if (typeof L === 'undefined') return;
            eventsExplorerMap = L.map('events-explorer-map', { zoomControl: true }).setView([-2.5489, 118.0149], 5);
            leafletTileLayer = window.rlCreateTileLayer(activeLayerKey === 'streets' ? 'street' : activeLayerKey).addTo(eventsExplorerMap);
            leafletMarkersLayer = L.layerGroup().addTo(eventsExplorerMap);
            renderLeafletExplorerMarkers();
            fitMapToBounds();
            return;
        }

        if (typeof mapboxgl === 'undefined' || !mapboxToken) return;

        const defaultCenter = [118.0149, -2.5489]; // [lng, lat] Indonesia Center
        const defaultZoom = 4.2;

        eventsExplorerMap = new mapboxgl.Map({
            container: 'events-explorer-map',
            style: mapStyles[activeLayerKey],
            center: defaultCenter,
            zoom: defaultZoom
        });

        eventsExplorerMap.addControl(new mapboxgl.NavigationControl({ showCompass: true }), 'top-right');

        eventsExplorerMap.on('load', function () {
            setupMapClusterLayers();
            fitMapToBounds();
        });
    }

    function buildEventsGeoJson(events) {
        let filtered = events;
        if (activeTypeFilter) {
            filtered = events.filter(e => String(e.race_type_id) === String(activeTypeFilter));
        }

        const features = [];
        filtered.forEach(event => {
            const lat = parseFloat(event.lat);
            const lng = parseFloat(event.lng);
            if (isNaN(lat) || isNaN(lng)) return;

            features.push({
                type: 'Feature',
                geometry: {
                    type: 'Point',
                    coordinates: [lng, lat]
                },
                properties: {
                    id: event.id,
                    name: event.name || 'Event Lari',
                    url: event.url || event.public_url || '#',
                    hero_image: event.hero_image || '',
                    start_at: event.start_at || '',
                    city: event.city || '',
                    location_name: event.location_name || '',
                    race_type: event.race_type || 'Road Run',
                    distances: Array.isArray(event.distances) ? JSON.stringify(event.distances) : '[]',
                    is_featured: !!event.is_featured,
                    lat: lat,
                    lng: lng
                }
            });
        });

        return {
            type: 'FeatureCollection',
            features: features
        };
    }

    function buildEventPopupHtml(event) {
        const heroImg = event.hero_image || '{{ asset("images/hero/jadwal-lari.webp") }}';
        const dateStr = event.start_at || '';
        const locStr = event.location_name || event.city || 'Indonesia';
        const raceType = event.race_type || 'Road Run';

        return `
            <div style="background:#12161F; color:#fff; padding:10px 12px; font-family:inherit; width:260px; max-width:calc(100vw - 64px); box-sizing:border-box;">
                <div style="display:flex; gap:10px; align-items:flex-start;">
                    <img src="${heroImg}" 
                         style="width:50px; height:50px; border-radius:6px; object-fit:cover; flex-shrink:0; background:#080A0D; border:1px solid rgba(255,255,255,0.12);" 
                         alt="${event.name || 'Event'}">
                    <div style="flex:1; min-width:0;">
                        <span style="font-size:8px; font-weight:800; color:#ccff00; text-transform:uppercase; letter-spacing:0.06em; display:block; line-height:1; margin-bottom:3px;">
                            ${raceType}
                        </span>
                        <div style="font-size:11px; font-weight:800; color:#ffffff; line-height:1.25; max-height:2.5em; overflow:hidden; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical;" title="${event.name}">
                            ${event.name}
                        </div>
                        <div style="font-size:9.5px; color:#94a3b8; margin-top:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            ${dateStr} &bull; ${locStr}
                        </div>
                    </div>
                </div>
                <div style="margin-top:8px;">
                    <a href="${event.url || event.public_url || '#'}"
                       style="display:block; text-align:center; padding:5px 8px; background:#ccff00; color:#080A0D; font-weight:800; font-size:10px; border-radius:4px; text-decoration:none; text-transform:uppercase; letter-spacing:0.04em;">
                        Detail Event &rarr;
                    </a>
                </div>
            </div>
        `;
    }

    function showClusterLeavesPopup(coordinates, leaves) {
        if (activePopup) activePopup.remove();

        eventsExplorerMap.flyTo({
            center: coordinates,
            zoom: Math.min(eventsExplorerMap.getZoom() + 1, 15),
            speed: 1.2,
            essential: true
        });

        let itemsHtml = leaves.slice(0, 8).map(leaf => {
            const p = leaf.properties;
            const heroImg = p.hero_image || '{{ asset("images/hero/jadwal-lari.webp") }}';
            const url = p.url || p.public_url || '#';
            return `
                <div style="display:flex; gap:8px; align-items:center; padding:6px 0; border-bottom:1px solid rgba(255,255,255,0.08);">
                    <img src="${heroImg}" style="width:34px; height:34px; border-radius:4px; object-fit:cover; flex-shrink:0; background:#080a0d;" alt="">
                    <div style="flex:1; min-width:0;">
                        <div style="font-size:8px; font-weight:800; color:#ccff00; text-transform:uppercase; line-height:1;">${p.race_type || 'Road Run'}</div>
                        <div style="font-size:10.5px; font-weight:700; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="${p.name}">${p.name}</div>
                        <div style="font-size:9px; color:#94a3b8;">${p.start_at || ''}</div>
                    </div>
                    <a href="${url}" style="padding:3px 7px; background:#ccff00; color:#080a0d; font-size:9px; font-weight:800; border-radius:3px; text-decoration:none; flex-shrink:0;">
                        Detail
                    </a>
                </div>
            `;
        }).join('');

        const popupHtml = `
            <div style="background:#12161F; color:#fff; padding:10px 12px; max-height:200px; overflow-y:auto; font-family:inherit; width:270px; max-width:calc(100vw - 64px); box-sizing:border-box;">
                <div style="font-size:9.5px; font-weight:800; color:#ccff00; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:4px;">
                    ${leaves.length} Event di Lokasi Ini
                </div>
                ${itemsHtml}
            </div>
        `;

        activePopup = new mapboxgl.Popup({ offset: 12, closeButton: true, maxWidth: '280px' })
            .setLngLat(coordinates)
            .setHTML(popupHtml)
            .addTo(eventsExplorerMap);

        focusPopupElement();
    }

    function setupMapClusterLayers() {
        if (!eventsExplorerMap) return;

        const geojsonData = buildEventsGeoJson(currentMapEvents);

        if (eventsExplorerMap.getSource(CLUSTER_SOURCE_ID)) {
            eventsExplorerMap.getSource(CLUSTER_SOURCE_ID).setData(geojsonData);
            return;
        }

        eventsExplorerMap.addSource(CLUSTER_SOURCE_ID, {
            type: 'geojson',
            data: geojsonData,
            cluster: true,
            clusterMaxZoom: 14,
            clusterRadius: 50
        });

        // Layer 1: Cluster Bubbles
        eventsExplorerMap.addLayer({
            id: LAYER_CLUSTERS,
            type: 'circle',
            source: CLUSTER_SOURCE_ID,
            filter: ['has', 'point_count'],
            paint: {
                'circle-color': [
                    'step',
                    ['get', 'point_count'],
                    '#0b1522', // < 10
                    10,
                    '#121e2e', // 10 - 25
                    25,
                    '#1a2a3d'  // 25+
                ],
                'circle-radius': [
                    'step',
                    ['get', 'point_count'],
                    16, // < 10
                    10,
                    20, // 10 - 25
                    25,
                    25  // 25+
                ],
                'circle-stroke-width': 2.5,
                'circle-stroke-color': '#ccff00'
            }
        });

        // Layer 2: Cluster Count Text
        eventsExplorerMap.addLayer({
            id: LAYER_CLUSTER_COUNT,
            type: 'symbol',
            source: CLUSTER_SOURCE_ID,
            filter: ['has', 'point_count'],
            layout: {
                'text-field': '{point_count_abbreviated}',
                'text-font': ['DIN Offc Pro Bold', 'Arial Unicode MS Bold'],
                'text-size': 11
            },
            paint: {
                'text-color': '#ccff00'
            }
        });

        // Layer 3: Unclustered Individual Event Pin (Outer Ring)
        eventsExplorerMap.addLayer({
            id: LAYER_UNCLUSTERED,
            type: 'circle',
            source: CLUSTER_SOURCE_ID,
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-color': [
                    'case',
                    ['boolean', ['get', 'is_featured'], false],
                    '#ccff00',
                    '#0b1522'
                ],
                'circle-radius': 8,
                'circle-stroke-width': 2,
                'circle-stroke-color': [
                    'case',
                    ['boolean', ['get', 'is_featured'], false],
                    '#07101c',
                    '#ccff00'
                ]
            }
        });

        // Layer 4: Unclustered Inner Dot
        eventsExplorerMap.addLayer({
            id: LAYER_UNCLUSTERED_INNER,
            type: 'circle',
            source: CLUSTER_SOURCE_ID,
            filter: ['!', ['has', 'point_count']],
            paint: {
                'circle-color': [
                    'case',
                    ['boolean', ['get', 'is_featured'], false],
                    '#07101c',
                    '#ccff00'
                ],
                'circle-radius': 3
            }
        });

        // Click on Cluster -> Zoom to expand or show multi-events popup
        eventsExplorerMap.on('click', LAYER_CLUSTERS, function (e) {
            const features = eventsExplorerMap.queryRenderedFeatures(e.point, { layers: [LAYER_CLUSTERS] });
            if (!features.length) return;
            const clusterId = features[0].properties.cluster_id;
            const coords = features[0].geometry.coordinates.slice();

            eventsExplorerMap.getSource(CLUSTER_SOURCE_ID).getClusterExpansionZoom(clusterId, function (err, zoom) {
                if (err) return;
                const curZoom = eventsExplorerMap.getZoom();
                if (zoom <= curZoom || curZoom >= 14) {
                    eventsExplorerMap.getSource(CLUSTER_SOURCE_ID).getClusterLeaves(clusterId, 30, 0, function (err, leaves) {
                        if (err || !leaves.length) return;
                        eventsExplorerMap.flyTo({
                            center: coords,
                            zoom: Math.min(curZoom + 1, 15),
                            speed: 1.2
                        });
                        showClusterLeavesPopup(coords, leaves);
                    });
                } else {
                    eventsExplorerMap.easeTo({
                        center: coords,
                        zoom: zoom + 0.5,
                        duration: 500
                    });
                }
            });
        });

        // Click on Unclustered Event -> ZOOM MAP CENTER TO DETAIL EVENT + OPEN POPUP
        eventsExplorerMap.on('click', LAYER_UNCLUSTERED, function (e) {
            if (!e.features.length) return;
            const feature = e.features[0];
            const coordinates = feature.geometry.coordinates.slice();
            const props = feature.properties;

            let distances = [];
            try {
                distances = typeof props.distances === 'string' ? JSON.parse(props.distances) : (props.distances || []);
            } catch (err) {
                distances = [];
            }

            const eventData = {
                id: props.id,
                name: props.name,
                url: props.url,
                hero_image: props.hero_image,
                start_at: props.start_at,
                city: props.city,
                location_name: props.location_name,
                race_type: props.race_type,
                distances: distances,
                is_featured: props.is_featured
            };

            // ZOOM MAP CENTER TO DETAIL EVENT
            eventsExplorerMap.flyTo({
                center: coordinates,
                zoom: 14,
                speed: 1.2,
                curve: 1.2,
                essential: true
            });

            if (activePopup) activePopup.remove();

            activePopup = new mapboxgl.Popup({ offset: 12, closeButton: true, maxWidth: '270px' })
                .setLngLat(coordinates)
                .setHTML(buildEventPopupHtml(eventData))
                .addTo(eventsExplorerMap);

            focusPopupElement();
        });

        // Hover pointer cursor
        eventsExplorerMap.on('mouseenter', LAYER_CLUSTERS, () => { eventsExplorerMap.getCanvas().style.cursor = 'pointer'; });
        eventsExplorerMap.on('mouseleave', LAYER_CLUSTERS, () => { eventsExplorerMap.getCanvas().style.cursor = ''; });
        eventsExplorerMap.on('mouseenter', LAYER_UNCLUSTERED, () => { eventsExplorerMap.getCanvas().style.cursor = 'pointer'; });
        eventsExplorerMap.on('mouseleave', LAYER_UNCLUSTERED, () => { eventsExplorerMap.getCanvas().style.cursor = ''; });
    }

    function fitMapToBounds() {
        if (!eventsExplorerMap) return;
        const geojson = buildEventsGeoJson(currentMapEvents);
        if (!geojson.features.length) return;

        if (useLeafletOsm && typeof L !== 'undefined') {
            try {
                const latLngs = geojson.features.map(f => [f.geometry.coordinates[1], f.geometry.coordinates[0]]);
                eventsExplorerMap.fitBounds(L.latLngBounds(latLngs), { padding: [40, 40], maxZoom: 12 });
            } catch (err) {}
            return;
        }

        try {
            const bounds = new mapboxgl.LngLatBounds();
            geojson.features.forEach(f => bounds.extend(f.geometry.coordinates));
            eventsExplorerMap.fitBounds(bounds, { padding: 50, maxZoom: 12 });
        } catch (err) {}
    }

    function updateMapData(shouldFitBounds = false) {
        if (!eventsExplorerMap) return;

        if (useLeafletOsm) {
            renderLeafletExplorerMarkers();
            if (shouldFitBounds) {
                fitMapToBounds();
            }
            return;
        }

        const geojsonData = buildEventsGeoJson(currentMapEvents);
        const source = eventsExplorerMap.getSource(CLUSTER_SOURCE_ID);

        if (source) {
            source.setData(geojsonData);
        } else if (eventsExplorerMap.isStyleLoaded()) {
            setupMapClusterLayers();
        }

        if (shouldFitBounds && geojsonData.features.length > 0) {
            fitMapToBounds();
        }
    }

    function renderMapMarkers(events, shouldFitBounds = false) {
        if (Array.isArray(events)) {
            currentMapEvents = events;
        }
        updateMapData(shouldFitBounds);
    }

    // Auto-focus & scroll browser viewport to .mapboxgl-popup-content on mobile
    function focusPopupElement() {
        setTimeout(() => {
            const popupContent = document.querySelector('.mapboxgl-popup-content');
            if (popupContent) {
                const rect = popupContent.getBoundingClientRect();
                const isInViewport = (
                    rect.top >= 70 &&
                    rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) - 20
                );
                if (!isInViewport) {
                    popupContent.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        }, 260);
    }

    // Global: Focus event on map from list card
    window.focusEventOnMap = function (eventId) {
        const event = currentMapEvents.find(e => String(e.id) === String(eventId));
        if (!event) return;

        const lat = parseFloat(event.lat);
        const lng = parseFloat(event.lng);
        if (isNaN(lat) || isNaN(lng)) return;

        // Expand map if collapsed
        const mapCollapseWrap = document.getElementById('events-map-collapse-wrap');
        if (mapCollapseWrap && mapCollapseWrap.classList.contains('hidden')) {
            const btnMinimize = document.getElementById('btn-events-map-minimize-toggle');
            if (btnMinimize) btnMinimize.click();
        }

        // Scroll to map section smoothly
        const mapSection = document.getElementById('events-explorer-map-section');
        if (mapSection) {
            mapSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        if (eventsExplorerMap) {
            if (useLeafletOsm) {
                eventsExplorerMap.setView([lat, lng], 14, { animate: true });
                const marker = leafletMarkersById[String(event.id)];
                if (marker) {
                    marker.openPopup();
                } else if (typeof L !== 'undefined') {
                    L.popup({ maxWidth: 270 })
                        .setLatLng([lat, lng])
                        .setContent(buildEventPopupHtml(event))
                        .openOn(eventsExplorerMap);
                }
                return;
            }

            // ZOOM MAP CENTER TO DETAIL EVENT
            eventsExplorerMap.flyTo({
                center: [lng, lat],
                zoom: 14,
                speed: 1.2,
                curve: 1.2,
                essential: true
            });

            if (activePopup) activePopup.remove();

            activePopup = new mapboxgl.Popup({ offset: 12, closeButton: true, maxWidth: '270px' })
                .setLngLat([lng, lat])
                .setHTML(buildEventPopupHtml(event))
                .addTo(eventsExplorerMap);

            focusPopupElement();
        }
    };

    // Map Layer Switcher
    window.toggleEventsMapLayerMenu = function () {
        const menu = document.getElementById('events-map-layer-menu');
        if (menu) menu.classList.toggle('hidden');
    };

    window.setEventsMapLayer = function (layerKey) {
        if (!eventsExplorerMap) return;
        activeLayerKey = layerKey;

        if (useLeafletOsm) {
            if (leafletTileLayer) eventsExplorerMap.removeLayer(leafletTileLayer);
            leafletTileLayer = window.rlCreateTileLayer(layerKey === 'streets' ? 'street' : layerKey).addTo(eventsExplorerMap);
        } else {
            if (!mapStyles[layerKey]) return;
            eventsExplorerMap.setStyle(mapStyles[layerKey]);
            eventsExplorerMap.once('style.load', function () {
                setupMapClusterLayers();
            });
        }

        const label = document.getElementById('label-events-active-layer');
        if (label) {
            const labels = useLeafletOsm
                ? { streets: 'Liberty', outdoors: 'Bright', dark: 'Dark Mode', satellite: 'Fiord' }
                : { streets: 'Streets', outdoors: 'Outdoors Terrain', dark: 'Dark Tactical', satellite: 'Satelit' };
            label.textContent = labels[layerKey] || layerKey;
        }

        // Update active check icon in layer menu
        document.querySelectorAll('.layer-check-icon').forEach(icon => {
            if (icon.getAttribute('data-layer') === layerKey) {
                icon.classList.remove('hidden');
            } else {
                icon.classList.add('hidden');
            }
        });

        const menu = document.getElementById('events-map-layer-menu');
        if (menu) menu.classList.add('hidden');
    };

    // Close layer menu when clicked outside
    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('events-map-layer-dropdown-wrap');
        const btn = document.getElementById('btn-toggle-events-map-layer');
        const menu = document.getElementById('events-map-layer-menu');
        if (menu && !menu.classList.contains('hidden')) {
            if (wrap && !wrap.contains(e.target) && btn && !btn.contains(e.target)) {
                menu.classList.add('hidden');
            }
        }
    });

    // Map Type Filter Pills
    window.setEventsMapTypeFilter = function (typeId) {
        activeTypeFilter = typeId ? String(typeId) : '';
        document.querySelectorAll('.btn-event-map-pill').forEach(btn => {
            const btnType = btn.getAttribute('data-map-type') || '';
            if (btnType === activeTypeFilter) {
                btn.classList.add('is-active');
            } else {
                btn.classList.remove('is-active');
            }
        });
        updateMapData(true);
    };

    // Recenter
    const btnRecenter = document.getElementById('btn-events-map-recenter');
    if (btnRecenter) {
        btnRecenter.addEventListener('click', function (e) {
            e.stopPropagation();
            fitMapToBounds();
        });
    }

    // Locate Me
    const btnLocateMe = document.getElementById('btn-events-map-locate-me');
    if (btnLocateMe) {
        btnLocateMe.addEventListener('click', function (e) {
            e.stopPropagation();
            if (!navigator.geolocation) {
                alert('Geolokasi tidak didukung oleh browser Anda.');
                return;
            }
            btnLocateMe.innerHTML = '<i class="fas fa-spinner fa-spin text-lime-400"></i> Mencari...';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    btnLocateMe.innerHTML = '<i class="fas fa-location-crosshairs text-lime-400"></i> Lokasi Saya';
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    if (eventsExplorerMap) {
                        if (useLeafletOsm && typeof L !== 'undefined') {
                            eventsExplorerMap.setView([lat, lng], 12, { animate: true });
                            if (userLocationMarker) eventsExplorerMap.removeLayer(userLocationMarker);
                            userLocationMarker = L.circleMarker([lat, lng], {
                                radius: 8,
                                color: '#ffffff',
                                weight: 3,
                                fillColor: '#3b82f6',
                                fillOpacity: 1
                            }).addTo(eventsExplorerMap);
                        } else {
                            eventsExplorerMap.flyTo({ center: [lng, lat], zoom: 12 });
                            if (userLocationMarker) userLocationMarker.remove();

                            const el = document.createElement('div');
                            el.style.width = '16px';
                            el.style.height = '16px';
                            el.style.borderRadius = '9999px';
                            el.style.background = '#3b82f6';
                            el.style.border = '3px solid #fff';
                            el.style.boxShadow = '0 0 10px rgba(59,130,246,0.8)';

                            userLocationMarker = new mapboxgl.Marker({ element: el })
                                .setLngLat([lng, lat])
                                .addTo(eventsExplorerMap);
                        }
                    }
                },
                function () {
                    btnLocateMe.innerHTML = '<i class="fas fa-location-crosshairs text-lime-400"></i> Lokasi Saya';
                    alert('Tidak dapat mengakses lokasi Anda. Pastikan izin lokasi aktif.');
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        });
    }

    // Collapse / Expand Map Toggle
    const btnMinimize = document.getElementById('btn-events-map-minimize-toggle');
    const mapCollapseWrap = document.getElementById('events-map-collapse-wrap');
    const labelMinimize = document.getElementById('label-events-map-toggle');
    const iconMinimize = document.getElementById('icon-events-map-toggle');

    if (btnMinimize && mapCollapseWrap) {
        btnMinimize.addEventListener('click', function (e) {
            e.stopPropagation();
            if (mapCollapseWrap.classList.contains('hidden')) {
                mapCollapseWrap.classList.remove('hidden');
                if (labelMinimize) labelMinimize.textContent = 'Sembunyikan';
                if (iconMinimize) iconMinimize.className = 'fas fa-chevron-up text-[8px]';
                setTimeout(() => {
                    if (eventsExplorerMap) {
                        if (typeof eventsExplorerMap.invalidateSize === 'function') eventsExplorerMap.invalidateSize();
                        else if (typeof eventsExplorerMap.resize === 'function') eventsExplorerMap.resize();
                    }
                }, 150);
            } else {
                mapCollapseWrap.classList.add('hidden');
                if (labelMinimize) labelMinimize.textContent = 'Tampilkan';
                if (iconMinimize) iconMinimize.className = 'fas fa-chevron-down text-[8px]';
            }
        });
    }

    // Lazy-Load Explorer Map only when user clicks "Lihat Peta"
    const btnToggleExplorerMap = document.getElementById('btn-toggle-explorer-map');
    const labelToggleExplorerMap = document.getElementById('label-toggle-explorer-map');
    const explorerMapWrap = document.getElementById('events-explorer-map-wrap');

    if (btnToggleExplorerMap && explorerMapWrap) {
        btnToggleExplorerMap.addEventListener('click', function () {
            const willShow = explorerMapWrap.classList.contains('hidden');
            explorerMapWrap.classList.toggle('hidden', !willShow);
            if (labelToggleExplorerMap) {
                labelToggleExplorerMap.textContent = willShow ? 'Tutup Peta' : 'Lihat Peta';
            }
            if (willShow) {
                loadMapboxAssets().then(function () {
                    initEventsExplorerMap();
                    if (eventsExplorerMap) {
                        setTimeout(function () {
                            if (typeof eventsExplorerMap.invalidateSize === 'function') eventsExplorerMap.invalidateSize();
                            else if (typeof eventsExplorerMap.resize === 'function') eventsExplorerMap.resize();
                        }, 80);
                    }
                });
            }
        });
    }

    // ----------------------------------------------------
    // 2. LIVE AJAX FILTERING ENGINE + STICKY BAR + BOTTOM SHEET
    // ----------------------------------------------------
    const stickyBar = document.getElementById('events-sticky-filter');
    const resultsAnchor = document.getElementById('events-results-anchor');
    const filterForm = document.getElementById('filter-form');
    const searchInput = document.getElementById('filter-search-input');
    const btnClearSearch = document.getElementById('btn-clear-search');
    const btnHeroFocusSearch = document.getElementById('btn-hero-focus-search');

    const inputTime = document.getElementById('filter-input-time');
    const inputMonth = document.getElementById('filter-input-month');
    const inputDateFrom = document.getElementById('filter-input-date-from');
    const inputDateTo = document.getElementById('filter-input-date-to');
    const inputCityId = document.getElementById('filter-input-city-id');
    const inputDistanceId = document.getElementById('filter-input-distance-id');
    const inputTypeId = document.getElementById('filter-input-type-id');

    const desktopMonthSelect = document.getElementById('desktop-month-select');
    const desktopCitySelect = document.getElementById('desktop-city-select');
    const desktopDistanceSelect = document.getElementById('desktop-distance-select');

    const btnOpenDrawer = document.getElementById('btn-open-filter-drawer');
    const filterActiveBadge = document.getElementById('filter-active-badge');
    const drawerModal = document.getElementById('filter-drawer-modal');
    const drawerBackdrop = document.getElementById('filter-drawer-backdrop');
    const btnCloseDrawer = document.getElementById('btn-close-filter-drawer');
    const btnDrawerReset = document.getElementById('btn-drawer-reset');
    const btnDrawerApply = document.getElementById('btn-drawer-apply');

    const drawerMonthSelect = document.getElementById('drawer-month-select');
    const drawerDateFrom = document.getElementById('drawer-date-from');
    const drawerDateTo = document.getElementById('drawer-date-to');
    const drawerCitySelect = document.getElementById('drawer-city-select');

    const activeChipsBar = document.getElementById('active-filter-chips-bar');
    const activeChipsContainer = document.getElementById('active-filter-chips');
    const btnResetAllFilters = document.getElementById('btn-reset-all-filters');

    const eventsContainer = document.getElementById('events-container');
    const paginationContainer = document.getElementById('pagination-container');
    const loadingIndicator = document.getElementById('loading-indicator');
    const mapCountEl = document.getElementById('events-map-count');
    const resultSummaryEl = document.getElementById('events-result-summary');

    const monthLabelsId = {
        '1': 'Januari', '2': 'Februari', '3': 'Maret', '4': 'April',
        '5': 'Mei', '6': 'Juni', '7': 'Juli', '8': 'Agustus',
        '9': 'September', '10': 'Oktober', '11': 'November', '12': 'Desember'
    };

    const thisMonthYm = '{{ $thisMonthYm }}';
    const nextMonthYm = '{{ $nextMonthYm }}';

    let searchDebounceTimer = null;
    let activeFetchController = null;
    let draftDrawerState = { time: '', month: '', date_from: '', date_to: '', city_id: '', race_distance_id: '', race_type_id: '' };

    function parseMonthNumber(val) {
        if (!val) return '';
        const match = String(val).match(/^\d{4}-(\d{2})$/);
        if (match) return String(parseInt(match[1], 10));
        return /^\d+$/.test(String(val)) ? String(parseInt(val, 10)) : '';
    }

    function formatMonthBadge(val) {
        if (!val) return '';
        if (val === thisMonthYm) return 'Bulan Ini';
        if (val === nextMonthYm) return 'Bulan Depan';
        const match = String(val).match(/^(\d{4})-(\d{2})$/);
        if (match) {
            const mName = monthLabelsId[String(parseInt(match[2], 10))] || match[2];
            return `${mName} ${match[1]}`;
        }
        return monthLabelsId[String(parseInt(val, 10))] || val;
    }

    function formatShortDateId(iso) {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return iso || '';
        const [y, m, d] = iso.split('-');
        const shortM = (monthLabelsId[String(parseInt(m, 10))] || m).slice(0, 3);
        return `${parseInt(d, 10)} ${shortM} ${y}`;
    }

    function getSelectText(selectEl, val) {
        if (!selectEl || !val) return '';
        const opt = Array.from(selectEl.options).find(o => String(o.value) === String(val));
        return opt ? opt.textContent.trim() : '';
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    // Subtle elevation shadow only while sticky bar is pinned
    if (stickyBar) {
        window.addEventListener('scroll', function () {
            const rect = stickyBar.getBoundingClientRect();
            stickyBar.classList.toggle('is-stuck', rect.top <= 65);
        }, { passive: true });
    }

    function focusSearchResults(forceScroll = false) {
        if (!resultsAnchor) return;
        const navHeight = 64;
        const barHeight = stickyBar ? stickyBar.offsetHeight : 0;
        const targetTop = Math.max(0, resultsAnchor.getBoundingClientRect().top + window.scrollY - navHeight - barHeight - 8);
        if (forceScroll || window.scrollY < targetTop - 40 || window.scrollY > targetTop + 240) {
            window.scrollTo({ top: targetTop, behavior: 'smooth' });
        }
    }

    if (btnHeroFocusSearch && searchInput) {
        btnHeroFocusSearch.addEventListener('click', function () {
            if (stickyBar) {
                const top = Math.max(0, stickyBar.getBoundingClientRect().top + window.scrollY - 64);
                window.scrollTo({ top: top, behavior: 'smooth' });
            }
            setTimeout(function () {
                searchInput.focus({ preventScroll: true });
            }, 280);
        });
    }

    function syncVisibleControlsFromCanonical() {
        const sVal = searchInput ? searchInput.value.trim() : '';
        const tVal = inputTime ? inputTime.value : '';
        const mVal = inputMonth ? inputMonth.value : '';
        const dfVal = inputDateFrom ? inputDateFrom.value : '';
        const dtVal = inputDateTo ? inputDateTo.value : '';
        const cVal = inputCityId ? inputCityId.value : '';
        const dVal = inputDistanceId ? inputDistanceId.value : '';
        const tyVal = inputTypeId ? inputTypeId.value : '';

        if (btnClearSearch) {
            btnClearSearch.classList.toggle('hidden', sVal === '');
        }
        if (desktopMonthSelect) {
            desktopMonthSelect.value = parseMonthNumber(mVal);
        }
        if (desktopCitySelect) {
            desktopCitySelect.value = cVal;
        }
        if (desktopDistanceSelect) {
            desktopDistanceSelect.value = dVal;
        }

        // Sync Quick Time Chips
        const isDefaultUpcoming = !mVal && !dfVal && !dtVal && tVal !== 'all';
        document.querySelectorAll('.quick-time-btn').forEach(btn => {
            const qt = btn.getAttribute('data-quick-time');
            const qm = btn.getAttribute('data-quick-month');
            let active = false;
            if (qt === 'upcoming') active = isDefaultUpcoming;
            else if (qt === 'all') active = (tVal === 'all' && !mVal && !dfVal && !dtVal);
            else if (qm) active = (mVal === qm && !dfVal && !dtVal);
            btn.classList.toggle('is-active', active);
        });

        // Sync Quick Distance Chips
        document.querySelectorAll('.quick-filter-btn[data-filter-type="distance"]').forEach(btn => {
            const val = btn.getAttribute('data-value') || '';
            btn.classList.toggle('is-active', val !== '' && String(val) === String(dVal));
        });

        // Build Active Filter Chips & Badge Count
        const chips = [];
        if (sVal) {
            chips.push({ key: 'search', label: `Cari: "${sVal}"` });
        }
        if (dfVal || dtVal) {
            let dateLabel = '';
            if (dfVal && dtVal) dateLabel = `${formatShortDateId(dfVal)} - ${formatShortDateId(dtVal)}`;
            else if (dfVal) dateLabel = `Mulai ${formatShortDateId(dfVal)}`;
            else dateLabel = `Sampai ${formatShortDateId(dtVal)}`;
            chips.push({ key: 'date_range', label: dateLabel });
        } else if (mVal) {
            chips.push({ key: 'month', label: formatMonthBadge(mVal) });
        } else if (tVal === 'all') {
            chips.push({ key: 'time', label: 'Semua Waktu' });
        }
        if (cVal) {
            const cityLabel = getSelectText(drawerCitySelect || desktopCitySelect, cVal);
            if (cityLabel) chips.push({ key: 'city_id', label: cityLabel });
        }
        if (dVal) {
            const distLabel = getSelectText(desktopDistanceSelect, dVal);
            if (distLabel) chips.push({ key: 'race_distance_id', label: distLabel });
        }
        if (tyVal) {
            const typeBtn = document.querySelector(`.drawer-type-btn[data-value="${CSS.escape(tyVal)}"]`);
            const typeLabel = typeBtn ? typeBtn.textContent.trim() : '';
            if (typeLabel) chips.push({ key: 'race_type_id', label: typeLabel });
        }

        // Count non-search filters for Filter Drawer button badge
        const drawerFilterCount = chips.filter(c => c.key !== 'search').length;
        if (filterActiveBadge) {
            filterActiveBadge.textContent = String(drawerFilterCount);
            filterActiveBadge.classList.toggle('hidden', drawerFilterCount === 0);
        }
        if (btnOpenDrawer) {
            btnOpenDrawer.classList.toggle('border-lime-400', drawerFilterCount > 0);
            btnOpenDrawer.classList.toggle('text-lime-300', drawerFilterCount > 0);
        }

        if (activeChipsBar && activeChipsContainer) {
            if (chips.length > 0) {
                activeChipsContainer.innerHTML = chips.map(chip => `
                    <button type="button"
                            data-remove-chip="${chip.key}"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded bg-slate-900 border border-slate-700 hover:border-slate-500 text-xs font-medium text-slate-200 transition cursor-pointer">
                        <span>${escapeHtml(chip.label)}</span>
                        <span class="text-slate-400 hover:text-white font-bold leading-none" aria-hidden="true">&times;</span>
                    </button>
                `).join('');
                activeChipsBar.classList.remove('hidden');
            } else {
                activeChipsContainer.innerHTML = '';
                activeChipsBar.classList.add('hidden');
            }
        }
    }

    function updateResultSummary(total) {
        if (!resultSummaryEl || total === undefined) return;
        const sVal = searchInput ? searchInput.value.trim() : '';
        if (sVal) {
            resultSummaryEl.innerHTML = `Ditemukan <span class="font-mono font-semibold text-white">${total}</span> jadwal untuk "<span class="text-lime-400">${escapeHtml(sVal)}</span>"`;
        } else {
            resultSummaryEl.innerHTML = `Menampilkan <span class="font-mono font-semibold text-white">${total}</span> jadwal event`;
        }
    }

    function fetchEvents(url, shouldFocusResults = false) {
        if (!eventsContainer) return;

        if (activeFetchController) {
            activeFetchController.abort();
        }
        activeFetchController = new AbortController();

        if (loadingIndicator) loadingIndicator.classList.remove('hidden');
        eventsContainer.classList.add('hidden');

        fetch(url, {
            signal: activeFetchController.signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (loadingIndicator) loadingIndicator.classList.add('hidden');
            eventsContainer.classList.remove('hidden');

            if (data.html !== undefined) {
                eventsContainer.innerHTML = data.html;
            }
            if (paginationContainer) {
                paginationContainer.innerHTML = data.pagination || '';
            }
            if (mapCountEl && Array.isArray(data.mapEvents)) {
                mapCountEl.textContent = `(${data.mapEvents.length})`;
            }
            if (data.total !== undefined) {
                updateResultSummary(data.total);
            }
            if (Array.isArray(data.mapEvents)) {
                currentMapEvents = data.mapEvents;
                renderMapMarkers(currentMapEvents, false);
            }

            window.history.replaceState(null, '', url);
            if (shouldFocusResults) {
                focusSearchResults(true);
            }
        })
        .catch(err => {
            if (err && err.name === 'AbortError') return;
            console.error('Fetch events error:', err);
            if (loadingIndicator) loadingIndicator.classList.add('hidden');
            eventsContainer.classList.remove('hidden');
        });
    }

    function triggerFilter(shouldFocusResults = false) {
        if (!filterForm) return;
        syncVisibleControlsFromCanonical();

        const formData = new FormData(filterForm);
        const params = new URLSearchParams();

        for (const [key, value] of formData.entries()) {
            const trimmed = String(value).trim();
            if (trimmed !== '') {
                params.append(key, trimmed);
            }
        }

        const baseUrl = window.location.pathname;
        const targetUrl = params.toString() ? `${baseUrl}?${params.toString()}` : baseUrl;
        fetchEvents(targetUrl, shouldFocusResults);
    }

    window.resetEventFilters = function () {
        if (searchInput) searchInput.value = '';
        if (inputTime) inputTime.value = '';
        if (inputMonth) inputMonth.value = '';
        if (inputDateFrom) inputDateFrom.value = '';
        if (inputDateTo) inputDateTo.value = '';
        if (inputCityId) inputCityId.value = '';
        if (inputDistanceId) inputDistanceId.value = '';
        if (inputTypeId) inputTypeId.value = '';
        triggerFilter(true);
    };

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            if (btnClearSearch) {
                btnClearSearch.classList.toggle('hidden', this.value.trim() === '');
            }
            clearTimeout(searchDebounceTimer);
            searchDebounceTimer = setTimeout(function () {
                triggerFilter(false);
            }, 350);
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchDebounceTimer);
                searchInput.blur();
                triggerFilter(true);
            }
        });
    }

    if (btnClearSearch && searchInput) {
        btnClearSearch.addEventListener('click', function () {
            searchInput.value = '';
            clearTimeout(searchDebounceTimer);
            triggerFilter(true);
            searchInput.focus();
        });
    }

    // Desktop Inline Selects
    if (desktopMonthSelect) {
        desktopMonthSelect.addEventListener('change', function () {
            if (inputMonth) inputMonth.value = this.value;
            if (this.value) {
                if (inputDateFrom) inputDateFrom.value = '';
                if (inputDateTo) inputDateTo.value = '';
                if (inputTime) inputTime.value = '';
            }
            triggerFilter(true);
        });
    }
    if (desktopCitySelect) {
        desktopCitySelect.addEventListener('change', function () {
            if (inputCityId) inputCityId.value = this.value;
            triggerFilter(true);
        });
    }
    if (desktopDistanceSelect) {
        desktopDistanceSelect.addEventListener('change', function () {
            if (inputDistanceId) inputDistanceId.value = this.value;
            triggerFilter(true);
        });
    }

    // Quick Time Preset Chips (1-Tap)
    document.querySelectorAll('.quick-time-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const qt = this.getAttribute('data-quick-time');
            const qm = this.getAttribute('data-quick-month');

            if (inputDateFrom) inputDateFrom.value = '';
            if (inputDateTo) inputDateTo.value = '';

            if (qt === 'upcoming') {
                if (inputTime) inputTime.value = '';
                if (inputMonth) inputMonth.value = '';
            } else if (qt === 'all') {
                if (inputTime) inputTime.value = 'all';
                if (inputMonth) inputMonth.value = '';
            } else if (qm) {
                if (inputTime) inputTime.value = '';
                if (inputMonth) inputMonth.value = qm;
            }
            triggerFilter(true);
        });
    });

    // Quick Distance Chips (1-Tap Toggle)
    document.querySelectorAll('.quick-filter-btn[data-filter-type="distance"]').forEach(btn => {
        btn.addEventListener('click', function () {
            const filterVal = this.getAttribute('data-value') || '';
            const currentVal = inputDistanceId ? inputDistanceId.value : '';
            if (inputDistanceId) {
                inputDistanceId.value = (String(currentVal) === String(filterVal)) ? '' : filterVal;
            }
            triggerFilter(true);
        });
    });

    // Active Filter Chip Removal
    if (activeChipsContainer) {
        activeChipsContainer.addEventListener('click', function (e) {
            const chipBtn = e.target.closest('[data-remove-chip]');
            if (!chipBtn) return;
            const key = chipBtn.getAttribute('data-remove-chip');
            if (key === 'search' && searchInput) searchInput.value = '';
            else if (key === 'date_range') {
                if (inputDateFrom) inputDateFrom.value = '';
                if (inputDateTo) inputDateTo.value = '';
            } else if (key === 'month' && inputMonth) inputMonth.value = '';
            else if (key === 'time' && inputTime) inputTime.value = '';
            else if (key === 'city_id' && inputCityId) inputCityId.value = '';
            else if (key === 'race_distance_id' && inputDistanceId) inputDistanceId.value = '';
            else if (key === 'race_type_id' && inputTypeId) inputTypeId.value = '';
            triggerFilter(true);
        });
    }

    if (btnResetAllFilters) {
        btnResetAllFilters.addEventListener('click', function () {
            window.resetEventFilters();
        });
    }

    // Filter Bottom Sheet / Drawer Logic
    function syncDrawerUiFromDraft() {
        const isDefaultUpcoming = !draftDrawerState.month && !draftDrawerState.date_from && !draftDrawerState.date_to && draftDrawerState.time !== 'all';

        document.querySelectorAll('.drawer-time-btn').forEach(btn => {
            const dt = btn.getAttribute('data-drawer-time');
            const dm = btn.getAttribute('data-drawer-month');
            let active = false;
            if (dt === 'upcoming') active = isDefaultUpcoming;
            else if (dt === 'all') active = (draftDrawerState.time === 'all' && !draftDrawerState.month && !draftDrawerState.date_from && !draftDrawerState.date_to);
            else if (dm) active = (draftDrawerState.month === dm && !draftDrawerState.date_from && !draftDrawerState.date_to);
            btn.classList.toggle('is-active', active);
        });

        if (drawerMonthSelect) drawerMonthSelect.value = parseMonthNumber(draftDrawerState.month);
        if (drawerDateFrom) drawerDateFrom.value = draftDrawerState.date_from;
        if (drawerDateTo) drawerDateTo.value = draftDrawerState.date_to;
        if (drawerCitySelect) drawerCitySelect.value = draftDrawerState.city_id;

        document.querySelectorAll('.drawer-distance-btn').forEach(btn => {
            const val = btn.getAttribute('data-value') || '';
            btn.classList.toggle('is-active', String(val) === String(draftDrawerState.race_distance_id));
        });

        document.querySelectorAll('.drawer-type-btn').forEach(btn => {
            const val = btn.getAttribute('data-value') || '';
            btn.classList.toggle('is-active', String(val) === String(draftDrawerState.race_type_id));
        });
    }

    function openFilterDrawer() {
        if (!drawerModal) return;
        draftDrawerState = {
            time: inputTime ? inputTime.value : '',
            month: inputMonth ? inputMonth.value : '',
            date_from: inputDateFrom ? inputDateFrom.value : '',
            date_to: inputDateTo ? inputDateTo.value : '',
            city_id: inputCityId ? inputCityId.value : '',
            race_distance_id: inputDistanceId ? inputDistanceId.value : '',
            race_type_id: inputTypeId ? inputTypeId.value : ''
        };
        syncDrawerUiFromDraft();
        drawerModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    function closeFilterDrawer() {
        if (!drawerModal) return;
        drawerModal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    if (btnOpenDrawer) btnOpenDrawer.addEventListener('click', openFilterDrawer);
    if (btnCloseDrawer) btnCloseDrawer.addEventListener('click', closeFilterDrawer);
    if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeFilterDrawer);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && drawerModal && !drawerModal.classList.contains('hidden')) {
            closeFilterDrawer();
        }
    });

    document.querySelectorAll('.drawer-time-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const dt = this.getAttribute('data-drawer-time');
            const dm = this.getAttribute('data-drawer-month');
            draftDrawerState.date_from = '';
            draftDrawerState.date_to = '';
            if (dt === 'upcoming') {
                draftDrawerState.time = '';
                draftDrawerState.month = '';
            } else if (dt === 'all') {
                draftDrawerState.time = 'all';
                draftDrawerState.month = '';
            } else if (dm) {
                draftDrawerState.time = '';
                draftDrawerState.month = dm;
            }
            syncDrawerUiFromDraft();
        });
    });

    if (drawerMonthSelect) {
        drawerMonthSelect.addEventListener('change', function () {
            draftDrawerState.month = this.value;
            if (this.value) {
                draftDrawerState.date_from = '';
                draftDrawerState.date_to = '';
                draftDrawerState.time = '';
            }
            syncDrawerUiFromDraft();
        });
    }

    if (drawerDateFrom) {
        drawerDateFrom.addEventListener('change', function () {
            draftDrawerState.date_from = this.value;
            if (this.value) {
                draftDrawerState.month = '';
                draftDrawerState.time = '';
                if (draftDrawerState.date_to && draftDrawerState.date_to < this.value) {
                    draftDrawerState.date_to = this.value;
                }
            }
            syncDrawerUiFromDraft();
        });
    }

    if (drawerDateTo) {
        drawerDateTo.addEventListener('change', function () {
            draftDrawerState.date_to = this.value;
            if (this.value) {
                draftDrawerState.month = '';
                draftDrawerState.time = '';
                if (draftDrawerState.date_from && draftDrawerState.date_from > this.value) {
                    draftDrawerState.date_from = this.value;
                }
            }
            syncDrawerUiFromDraft();
        });
    }

    if (drawerCitySelect) {
        drawerCitySelect.addEventListener('change', function () {
            draftDrawerState.city_id = this.value;
        });
    }

    document.querySelectorAll('.drawer-distance-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            draftDrawerState.race_distance_id = this.getAttribute('data-value') || '';
            syncDrawerUiFromDraft();
        });
    });

    document.querySelectorAll('.drawer-type-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            draftDrawerState.race_type_id = this.getAttribute('data-value') || '';
            syncDrawerUiFromDraft();
        });
    });

    if (btnDrawerReset) {
        btnDrawerReset.addEventListener('click', function () {
            draftDrawerState = { time: '', month: '', date_from: '', date_to: '', city_id: '', race_distance_id: '', race_type_id: '' };
            syncDrawerUiFromDraft();
        });
    }

    if (btnDrawerApply) {
        btnDrawerApply.addEventListener('click', function () {
            if (inputTime) inputTime.value = draftDrawerState.time;
            if (inputMonth) inputMonth.value = draftDrawerState.month;
            if (inputDateFrom) inputDateFrom.value = draftDrawerState.date_from;
            if (inputDateTo) inputDateTo.value = draftDrawerState.date_to;
            if (inputCityId) inputCityId.value = draftDrawerState.city_id;
            if (inputDistanceId) inputDistanceId.value = draftDrawerState.race_distance_id;
            if (inputTypeId) inputTypeId.value = draftDrawerState.race_type_id;
            closeFilterDrawer();
            triggerFilter(true);
        });
    }

    // Initial UI sync on page load (handles deep links like ?month=2026-05&city_id=3)
    syncVisibleControlsFromCanonical();

    // Pagination Link Clicks Delegation
    if (paginationContainer) {
        paginationContainer.addEventListener('click', function (e) {
            const link = e.target.closest('a');
            if (link && link.href) {
                e.preventDefault();
                fetchEvents(link.href, true);
            }
        });
    }

    // ----------------------------------------------------
    // VIEW SWITCHER (LIST vs CARD)
    // ----------------------------------------------------
    window.setEventsView = function (mode) {
        const eventsContainer = document.getElementById('events-container');
        const btnList = document.getElementById('btn-view-list');
        const btnCard = document.getElementById('btn-view-card');

        if (mode === 'card') {
            if (eventsContainer) eventsContainer.classList.add('view-card');
            if (btnCard) {
                btnCard.classList.add('is-active');
                btnCard.setAttribute('aria-pressed', 'true');
            }
            if (btnList) {
                btnList.classList.remove('is-active');
                btnList.setAttribute('aria-pressed', 'false');
            }
            try {
                localStorage.setItem('ruanglari_events_view', 'card');
            } catch (e) {}
        } else {
            if (eventsContainer) eventsContainer.classList.remove('view-card');
            if (btnList) {
                btnList.classList.add('is-active');
                btnList.setAttribute('aria-pressed', 'true');
            }
            if (btnCard) {
                btnCard.classList.remove('is-active');
                btnCard.setAttribute('aria-pressed', 'false');
            }
            try {
                localStorage.setItem('ruanglari_events_view', 'list');
            } catch (e) {}
        }
    };

    // Load saved view preference
    try {
        const savedEventsView = localStorage.getItem('ruanglari_events_view') || 'list';
        setEventsView(savedEventsView);
    } catch (e) {}

    // ----------------------------------------------------
    // 3. SUBMIT EVENT MODAL & MINI MAP (MAPBOX GL)
    // ----------------------------------------------------
    const submitModal = document.getElementById('submit-event-modal');
    const btnOpenSubmit = document.getElementById('btn-open-submit-event');
    const btnCloseSubmit = document.getElementById('btn-close-submit-event');
    const btnCancelSubmit = document.getElementById('btn-submit-event-cancel');
    let modalMap = null;
    let modalMarker = null;

    function openSubmitModal() {
        if (!submitModal) return;
        submitModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    const btnToggleModalMap = document.getElementById('btn-toggle-modal-map');
    const modalMapCollapse = document.getElementById('modal-map-collapse');
    if (btnToggleModalMap && modalMapCollapse) {
        btnToggleModalMap.addEventListener('click', function () {
            const willShow = modalMapCollapse.classList.contains('hidden');
            modalMapCollapse.classList.toggle('hidden', !willShow);
            btnToggleModalMap.textContent = willShow ? 'Sembunyikan Peta' : 'Tandai di Peta (Opsional)';
            if (willShow) {
                loadMapboxAssets().then(function () {
                    setTimeout(function () { initSubmitModalMap(); }, 80);
                });
            }
        });
    }

    function closeSubmitModal() {
        if (!submitModal) return;
        submitModal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    if (btnOpenSubmit) btnOpenSubmit.addEventListener('click', openSubmitModal);
    if (btnCloseSubmit) btnCloseSubmit.addEventListener('click', closeSubmitModal);
    if (btnCancelSubmit) btnCancelSubmit.addEventListener('click', closeSubmitModal);

    function initSubmitModalMap() {
        const container = document.getElementById('event-map');
        if (!container) return;

        if (modalMap) {
            if (typeof modalMap.invalidateSize === 'function') modalMap.invalidateSize();
            else if (typeof modalMap.resize === 'function') modalMap.resize();
            return;
        }

        const defaultLat = -6.2088;
        const defaultLng = 106.8456; // Jakarta

        if (useLeafletOsm) {
            if (typeof L === 'undefined') return;
            modalMap = L.map('event-map', { zoomControl: true }).setView([defaultLat, defaultLng], 13);
            window.rlCreateTileLayer('street').addTo(modalMap);
            modalMarker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(modalMap);
            modalMarker.on('dragend', function () {
                const pos = modalMarker.getLatLng();
                reverseGeocode(pos.lat, pos.lng);
            });
            modalMap.on('click', function (e) {
                modalMarker.setLatLng(e.latlng);
                reverseGeocode(e.latlng.lat, e.latlng.lng);
            });
            return;
        }

        if (typeof mapboxgl === 'undefined' || !mapboxToken) return;

        modalMap = new mapboxgl.Map({
            container: 'event-map',
            style: 'mapbox://styles/mapbox/streets-v12',
            center: [defaultLng, defaultLat],
            zoom: 13
        });

        modalMap.addControl(new mapboxgl.NavigationControl({ showCompass: false }), 'top-right');

        modalMarker = new mapboxgl.Marker({
            draggable: true,
            color: '#b8ff00'
        })
        .setLngLat([defaultLng, defaultLat])
        .addTo(modalMap);

        modalMarker.on('dragend', function () {
            const pos = modalMarker.getLngLat();
            reverseGeocode(pos.lat, pos.lng);
        });

        modalMap.on('click', function (e) {
            modalMarker.setLngLat(e.lngLat);
            reverseGeocode(e.lngLat.lat, e.lngLat.lng);
        });
    }

    function reverseGeocode(lat, lng) {
        const statusEl = document.getElementById('map-geocoding-status');
        if (statusEl) statusEl.textContent = 'Mendapatkan alamat...';

        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`)
            .then(res => res.json())
            .then(data => {
                if (statusEl) statusEl.textContent = '';
                if (data && data.display_name) {
                    const addrInput = document.getElementById('submit_event_address');
                    const locInput = document.getElementById('submit_event_location');
                    if (addrInput && !addrInput.value) addrInput.value = data.display_name;
                    if (locInput && !locInput.value && data.name) locInput.value = data.name;
                }
            })
            .catch(() => {
                if (statusEl) statusEl.textContent = '';
            });
    }

    // Modal Map Geolocation Button
    const btnModalGeo = document.getElementById('btn-geolocation');
    if (btnModalGeo) {
        btnModalGeo.addEventListener('click', function () {
            if (!navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(pos => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                if (modalMap) {
                    if (useLeafletOsm) {
                        modalMap.setView([lat, lng], 15);
                        if (modalMarker) modalMarker.setLatLng([lat, lng]);
                    } else {
                        modalMap.flyTo({ center: [lng, lat], zoom: 15 });
                        if (modalMarker) modalMarker.setLngLat([lng, lat]);
                    }
                    reverseGeocode(lat, lng);
                }
            });
        });
    }

    // Modal Location Search
    const searchMapInput = document.getElementById('submit_map_search_input');
    const searchMapResults = document.getElementById('map-search-results');
    let nominatimTimer = null;

    if (searchMapInput && searchMapResults) {
        searchMapInput.addEventListener('input', function () {
            clearTimeout(nominatimTimer);
            const q = this.value.trim();
            if (q.length < 3) {
                searchMapResults.classList.add('hidden');
                return;
            }

            nominatimTimer = setTimeout(() => {
                fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&countrycodes=id&limit=5`)
                    .then(res => res.json())
                    .then(data => {
                        if (!Array.isArray(data) || !data.length) {
                            searchMapResults.classList.add('hidden');
                            return;
                        }

                        searchMapResults.innerHTML = data.map(item => `
                            <div class="p-2 border-b border-white/10 text-[10px] text-white/80 hover:bg-white/10 cursor-pointer"
                                 data-lat="${item.lat}" data-lng="${item.lon}" data-name="${item.display_name}">
                                ${item.display_name}
                            </div>
                        `).join('');
                        searchMapResults.classList.remove('hidden');
                    });
            }, 400);
        });

        searchMapResults.addEventListener('click', function (e) {
            const item = e.target.closest('[data-lat]');
            if (item) {
                const lat = parseFloat(item.getAttribute('data-lat'));
                const lng = parseFloat(item.getAttribute('data-lng'));
                const name = item.getAttribute('data-name');

                if (modalMap) {
                    if (useLeafletOsm) {
                        modalMap.setView([lat, lng], 15);
                        if (modalMarker) modalMarker.setLatLng([lat, lng]);
                    } else {
                        modalMap.flyTo({ center: [lng, lat], zoom: 15 });
                        if (modalMarker) modalMarker.setLngLat([lng, lat]);
                    }
                }
                const locInput = document.getElementById('submit_event_location');
                if (locInput && !locInput.value) locInput.value = name.split(',')[0];
                const addrInput = document.getElementById('submit_event_address');
                if (addrInput) addrInput.value = name;

                searchMapResults.classList.add('hidden');
            }
        });
    }

    // Banner Dropzone & Upload Preview
    const bannerInput = document.getElementById('submit_event_banner');
    const bannerDropzone = document.getElementById('banner-dropzone');
    const bannerDefault = document.getElementById('banner-dropzone-default');
    const bannerPreview = document.getElementById('banner-dropzone-preview');
    const bannerPreviewImg = document.getElementById('banner-preview-img');
    const bannerFilename = document.getElementById('banner-filename');
    const btnRemoveBanner = document.getElementById('btn-remove-banner');

    if (bannerDropzone && bannerInput) {
        bannerDropzone.addEventListener('click', () => bannerInput.click());
        bannerInput.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    if (bannerPreviewImg) bannerPreviewImg.src = e.target.result;
                    if (bannerFilename) bannerFilename.textContent = file.name;
                    if (bannerDefault) bannerDefault.classList.add('hidden');
                    if (bannerPreview) bannerPreview.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            }
        });
    }

    if (btnRemoveBanner && bannerInput) {
        btnRemoveBanner.addEventListener('click', function (e) {
            e.stopPropagation();
            bannerInput.value = '';
            if (bannerDefault) bannerDefault.classList.remove('hidden');
            if (bannerPreview) bannerPreview.classList.add('hidden');
        });
    }

    // OTP Send & Form Submission
    const btnSendOtp = document.getElementById('btn-submit-event-send-otp');
    const submitForm = document.getElementById('submit-event-form');
    const btnSubmitForm = document.getElementById('btn-submit-event-submit');
    const submitAlert = document.getElementById('submit-event-alert');

    if (btnSendOtp) {
        btnSendOtp.addEventListener('click', function () {
            const emailInput = document.getElementById('submit_event_contributor_email');
            const email = emailInput ? emailInput.value.trim() : '';
            if (!email) {
                alert('Silakan masukkan email terlebih dahulu.');
                if (emailInput) emailInput.focus();
                return;
            }

            btnSendOtp.disabled = true;
            btnSendOtp.textContent = 'Mengirim...';

            fetch('{{ route("events.submissions.request-otp") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email: email })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const otpIdInput = document.getElementById('submit_event_otp_id');
                    if (otpIdInput && data.otp_id) otpIdInput.value = data.otp_id;
                    alert('Kode OTP telah dikirim ke email kamu. Silakan periksa inbox/spam.');
                    
                    let count = 60;
                    const timer = setInterval(() => {
                        count--;
                        btnSendOtp.textContent = `Kirim Ulang (${count}s)`;
                        if (count <= 0) {
                            clearInterval(timer);
                            btnSendOtp.disabled = false;
                            btnSendOtp.textContent = 'Kirim OTP';
                        }
                    }, 1000);
                } else {
                    btnSendOtp.disabled = false;
                    btnSendOtp.textContent = 'Kirim OTP';
                    alert(data.message || 'Gagal mengirim OTP.');
                }
            })
            .catch(() => {
                btnSendOtp.disabled = false;
                btnSendOtp.textContent = 'Kirim OTP';
                alert('Terjadi kesalahan jaringan.');
            });
        });
    }

    if (btnSubmitForm && submitForm) {
        btnSubmitForm.addEventListener('click', function () {
            submitForm.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        });

        submitForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(submitForm);

            if (modalMarker) {
                const pos = typeof modalMarker.getLngLat === 'function' ? modalMarker.getLngLat() : modalMarker.getLatLng();
                formData.append('latitude', pos.lat);
                formData.append('longitude', pos.lng);
            }

            btnSubmitForm.disabled = true;
            btnSubmitForm.textContent = 'Menyimpan...';

            fetch('{{ route("events.submissions.store") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btnSubmitForm.disabled = false;
                btnSubmitForm.textContent = 'Submit Event';
                if (data.success) {
                    alert('Event berhasil diajukan! Tim kami akan melakukan kurasi dan mempublikasikannya.');
                    closeSubmitModal();
                    submitForm.reset();
                } else {
                    if (submitAlert) {
                        submitAlert.innerHTML = `<div class="p-3 bg-red-950/80 border border-red-600 rounded text-red-200 text-xs">${data.message || 'Terjadi kesalahan.'}</div>`;
                        submitAlert.classList.remove('hidden');
                    } else {
                        alert(data.message || 'Gagal mengajukan event.');
                    }
                }
            })
            .catch(() => {
                btnSubmitForm.disabled = false;
                btnSubmitForm.textContent = 'Submit Event';
                alert('Terjadi kesalahan pengiriman form.');
            });
        });
    }
});
</script>
@endpush

@push('structured_data')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "CollectionPage",
  "name": "Jadwal Lari 2026 Indonesia",
  "description": "Kalender event lari Indonesia 2026 berisi jadwal fun run, 5K, 10K, half marathon, marathon, trail run, dan virtual run.",
  "url": "https://ruanglari.com/jadwal-lari",
  "isPartOf": {
    "@type": "WebSite",
    "name": "Ruang Lari",
    "url": "https://ruanglari.com"
  }
}
</script>

<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "ItemList",
  "name": "Daftar Jadwal Lari 2026 Indonesia",
  "itemListElement": [
    @foreach($events as $index => $event)
    {
      "@type": "ListItem",
      "position": {{ $index + 1 }},
      "url": "{{ $event->public_url }}",
      "name": "{{ e($event->name) }}"
    }{{ !$loop->last ? ',' : '' }}
    @endforeach
  ]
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
    }
  ]
}
</script>
@endpush
@endsection
