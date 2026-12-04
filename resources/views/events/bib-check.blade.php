<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" id="bibThemeColorMeta" content="#ffffff">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>BIB Check - {{ $event->name }}</title>
    <script>
        (function() {
            try {
                var saved = localStorage.getItem('bib_check_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = (saved === 'dark' || saved === 'light') ? saved : (prefersDark ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', theme);
                var meta = document.getElementById('bibThemeColorMeta');
                if (meta) meta.setAttribute('content', theme === 'dark' ? '#020617' : '#ffffff');
            } catch (e) {}
        })();
    </script>
    @php
        $eventFavicon = $event->getFaviconUrl();
    @endphp
    <link rel="icon" href="{{ $eventFavicon }}">
    <link rel="shortcut icon" href="{{ asset('images/green/favicon.ico') }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ $eventFavicon }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Inter+Tight:wght@700;800&family=JetBrains+Mono:wght@600;700&family=Montserrat:wght@400;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        :root {
            color-scheme: light;
            --bib-canvas: #f8fafc;
            --bib-surface: #ffffff;
            --bib-elevated: #f8fafc;
            --bib-subtle: #f1f5f9;
            --bib-border: #e2e8f0;
            --bib-border-strong: #cbd5e1;
            --bib-text: #0f172a;
            --bib-text-secondary: #334155;
            --bib-text-muted: #475569;
            --bib-btn-bg: #ffffff;
            --bib-btn-hover: #f1f5f9;
            --bib-btn-text: #0f172a;
            --bib-btn-border: #cbd5e1;
            --bib-cta-bg: #0f172a;
            --bib-cta-hover: #1e293b;
            --bib-cta-text: #ffffff;
            --bib-cta-border: #0f172a;
            --bib-input-bg: #f8fafc;
            --bib-input-focus-bg: #ffffff;
            --bib-input-focus-border: #0f172a;
            --bib-placeholder: #64748b;
            --bib-modal-head-bg: #0f172a;
            --bib-modal-head-border: #1e293b;
            --bib-modal-stage-bg: #ffffff;
            --bib-modal-foot-bg: #f8fafc;
            --bib-countdown-track: #e2e8f0;
            --bib-countdown-fill: #0f172a;
            --bib-danger-bg: #fef2f2;
            --bib-danger-border: #fca5a5;
            --bib-danger-accent: #dc2626;
            --bib-danger-text: #b91c1c;
            --bib-success-text: #15803d;
            --bib-stage-canvas: #f1f5f9;
            --bib-card-accent-top: #0f172a;
        }
        html[data-theme="dark"] {
            color-scheme: dark;
            --bib-canvas: #020617;
            --bib-surface: #0f172a;
            --bib-elevated: #1e293b;
            --bib-subtle: #1e293b;
            --bib-border: #1e293b;
            --bib-border-strong: #334155;
            --bib-text: #f8fafc;
            --bib-text-secondary: #e2e8f0;
            --bib-text-muted: #cbd5e1;
            --bib-btn-bg: #1e293b;
            --bib-btn-hover: #334155;
            --bib-btn-text: #f8fafc;
            --bib-btn-border: #334155;
            --bib-cta-bg: #ccff00;
            --bib-cta-hover: #d9ff33;
            --bib-cta-text: #020617;
            --bib-cta-border: #ccff00;
            --bib-input-bg: #020617;
            --bib-input-focus-bg: #020617;
            --bib-input-focus-border: #ccff00;
            --bib-placeholder: #94a3b8;
            --bib-modal-head-bg: #0f172a;
            --bib-modal-head-border: #1e293b;
            --bib-modal-stage-bg: #020617;
            --bib-modal-foot-bg: #0f172a;
            --bib-countdown-track: #1e293b;
            --bib-countdown-fill: #ccff00;
            --bib-danger-bg: #450a0a;
            --bib-danger-border: #991b1b;
            --bib-danger-accent: #ef4444;
            --bib-danger-text: #fecaca;
            --bib-success-text: #ccff00;
            --bib-stage-canvas: #020617;
            --bib-card-accent-top: #ccff00;
        }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            background-color: var(--bib-canvas);
            color: var(--bib-text);
            overflow-x: hidden;
            -webkit-tap-highlight-color: transparent;
        }
        .font-heading {
            font-family: 'Inter Tight', 'Sora', system-ui, sans-serif;
            font-weight: 800;
            letter-spacing: -0.03em;
        }
        .font-mono-bib {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            font-variant-numeric: tabular-nums;
        }
        .bib-header {
            background-color: var(--bib-surface);
            border-bottom: 1px solid var(--bib-border);
        }
        .bib-footer {
            background-color: var(--bib-surface);
            border-top: 1px solid var(--bib-border);
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
        }
        .bib-surface {
            background-color: var(--bib-surface);
            border: 1px solid var(--bib-border);
        }
        .bib-elevated {
            background-color: var(--bib-elevated);
            border: 1px solid var(--bib-border);
        }
        .bib-drawer {
            background-color: var(--bib-canvas);
            border-top: 1px solid var(--bib-border);
        }
        .bib-text { color: var(--bib-text); }
        .bib-text-secondary { color: var(--bib-text-secondary); }
        .bib-text-muted { color: var(--bib-text-muted); }
        .bib-divider { border-color: var(--bib-border); }
        .bib-btn {
            background-color: var(--bib-btn-bg);
            border: 1px solid var(--bib-btn-border);
            color: var(--bib-btn-text);
            min-height: 38px;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
        }
        .bib-btn:hover {
            background-color: var(--bib-btn-hover);
        }
        .bib-btn:focus-visible,
        .bib-btn-cta:focus-visible,
        .bib-input:focus-visible,
        .bib-select-wrap:focus-within {
            outline: 2px solid var(--bib-input-focus-border);
            outline-offset: 1px;
        }
        .bib-btn-cta {
            background-color: var(--bib-cta-bg);
            border: 1px solid var(--bib-cta-border);
            color: var(--bib-cta-text);
            min-height: 38px;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
        }
        .bib-btn-cta:hover {
            background-color: var(--bib-cta-hover);
        }
        .bib-btn.hidden,
        .bib-btn-cta.hidden {
            display: none !important;
        }
        .bib-select-wrap {
            background-color: var(--bib-btn-bg);
            border: 1px solid var(--bib-btn-border);
            color: var(--bib-text-secondary);
            min-height: 38px;
        }
        .bib-select-wrap select {
            color: var(--bib-text);
            background-color: transparent;
        }
        .bib-select-wrap select option,
        .bib-input option {
            background-color: var(--bib-surface);
            color: var(--bib-text);
        }
        .bib-input {
            background-color: var(--bib-input-bg);
            border: 1px solid var(--bib-border-strong);
            color: var(--bib-text);
            transition: border-color 150ms ease, background-color 150ms ease;
        }
        .bib-input::placeholder {
            color: var(--bib-placeholder);
        }
        .bib-input:focus {
            border-color: var(--bib-input-focus-border);
            background-color: var(--bib-input-focus-bg);
            outline: none;
        }
        .bib-danger-box {
            background-color: var(--bib-danger-bg);
            border: 1px solid var(--bib-danger-border);
            color: var(--bib-danger-text);
        }
        .bib-notfound-card {
            background-color: var(--bib-surface);
            border: 1px solid var(--bib-danger-border);
            border-top: 4px solid var(--bib-danger-accent);
        }
        .bib-fallback-card {
            background-color: var(--bib-surface);
            border: 1px solid var(--bib-border);
            border-top: 4px solid var(--bib-card-accent-top);
        }
        .bib-toolbar-scroll {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            padding-bottom: 2px;
        }
        .bib-toolbar-scroll::-webkit-scrollbar {
            display: none;
        }
        @media (min-width: 768px) {
            .bib-toolbar-scroll {
                flex-wrap: wrap;
                overflow-x: visible;
                padding-bottom: 0;
            }
        }
        .bib-canvas-stage {
            container-type: inline-size;
            position: relative;
            width: 100%;
            overflow: hidden;
            background-color: var(--bib-stage-canvas);
            border: 1px solid var(--bib-border);
        }
        .bib-main-wrap {
            max-width: 56rem;
            transition: max-width 200ms ease;
        }
        .bib-main-wrap.has-camera {
            max-width: 78rem;
        }
        .bib-workspace {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
            align-items: start;
        }
        @media (min-width: 1024px) {
            .bib-workspace {
                gap: 1.25rem;
            }
            .bib-workspace.has-camera {
                grid-template-columns: 360px minmax(0, 1fr);
            }
        }
        .bib-camera-viewport {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            max-height: 44dvh;
            background: #020617;
            border-radius: 6px;
            overflow: hidden;
        }
        @media (min-width: 1024px) {
            .bib-camera-viewport {
                max-height: none;
            }
        }
        .bib-camera-video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .bib-camera-video.is-mirrored {
            transform: scaleX(-1);
        }
        .bib-camera-reticle {
            position: absolute;
            inset: 14% 16%;
            border: 2px solid rgba(204, 255, 0, 0.88);
            border-radius: 8px;
            pointer-events: none;
            box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.34);
        }
        .bib-camera-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            padding: 2px 8px;
            border-radius: 4px;
            background: rgba(2, 6, 23, 0.9);
            color: #ccff00;
            font-size: 10px;
            font-weight: 700;
            font-family: 'JetBrains Mono', ui-monospace, monospace;
            pointer-events: none;
        }
        @keyframes bibCardReveal {
            0% {
                opacity: 0;
                transform: translateY(16px) scale(0.97);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        @keyframes bibMetaReveal {
            0% {
                opacity: 0;
                transform: translateY(8px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes bibBackdropFade {
            0% { opacity: 0; }
            100% { opacity: 1; }
        }
        @keyframes bibModalPopIn {
            0% {
                opacity: 0;
                transform: translateY(22px) scale(0.94);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        .bib-reveal {
            animation: bibCardReveal 340ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .bib-meta-reveal {
            opacity: 0;
            animation: bibMetaReveal 280ms cubic-bezier(0.16, 1, 0.3, 1) 90ms forwards;
        }
        .bib-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: stretch;
            justify-content: center;
            padding: 0;
            background: rgba(2, 6, 23, 0.96);
            animation: bibBackdropFade 200ms ease forwards;
        }
        .bib-modal-overlay.hidden {
            display: none !important;
        }
        .bib-modal-dialog {
            width: 100vw;
            height: 100vh;
            height: 100dvh;
            max-width: 100vw;
            max-height: 100vh;
            max-height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            background: var(--bib-modal-stage-bg);
            color: var(--bib-text);
            border: none;
            border-radius: 0;
            box-shadow: none;
            animation: bibModalPopIn 340ms cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        .bib-modal-head {
            background-color: var(--bib-modal-head-bg);
            border-bottom: 1px solid var(--bib-modal-head-border);
            color: #ffffff;
            padding-top: max(0.75rem, env(safe-area-inset-top));
        }
        .bib-modal-head.is-notfound {
            background-color: #b91c1c;
            border-bottom-color: #991b1b;
        }
        .bib-modal-body-stage {
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 1rem;
            background: var(--bib-modal-stage-bg);
        }
        @media (min-width: 640px) {
            .bib-modal-body-stage {
                padding: 1.25rem 1.5rem;
            }
        }
        .bib-modal-body-stage.hidden {
            display: none !important;
        }
        .bib-modal-meta-wrap {
            width: 100%;
            max-width: 72rem;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--bib-border);
        }
        .bib-modal-foot {
            background-color: var(--bib-modal-foot-bg);
            border-top: 1px solid var(--bib-border);
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
        }
        .bib-countdown-track {
            width: 100%;
            height: 4px;
            background: var(--bib-countdown-track);
            overflow: hidden;
        }
        .bib-countdown-fill {
            height: 100%;
            width: 100%;
            background: var(--bib-countdown-fill);
            transform-origin: left center;
        }
        @media (prefers-reduced-motion: reduce) {
            .bib-reveal,
            .bib-meta-reveal,
            .bib-modal-overlay,
            .bib-modal-dialog {
                animation: none !important;
                opacity: 1 !important;
            }
        }
    </style>
</head>
<body class="min-h-screen pt-0 flex flex-col antialiased">
    @php
        $logoUrl = $event->getLogoImageUrl();
        $eventDateText = $event->start_at ? $event->start_at->translatedFormat('d M Y') : null;
        $eventMeta = collect([$eventDateText, $event->location_name])->filter()->implode(' / ');
        $hasBibDesign = ! empty($bibDesign) && ! empty($bibDesign['bg_url']);
    @endphp

    <!-- Top Header -->
    <header class="bib-header sticky top-0 z-30 w-full">
        <div class="max-w-5xl mx-auto px-3.5 sm:px-6 py-2.5 sm:py-3 flex flex-col md:flex-row md:items-center md:justify-between gap-2.5 sm:gap-3">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $event->name }}" class="h-9 w-9 sm:h-11 sm:w-11 object-contain rounded-md bg-white border border-slate-300 p-1 shrink-0" width="44" height="44">
                @else
                    <div class="h-9 w-9 sm:h-11 sm:w-11 rounded-md inline-flex bib-btn-cta font-heading text-sm font-bold shrink-0">
                        {{ strtoupper(substr($event->name, 0, 2)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <h1 class="font-heading text-base sm:text-xl font-bold bib-text truncate leading-tight">{{ $event->name }}</h1>
                    @if($eventMeta)
                        <p class="text-xs sm:text-sm bib-text-muted truncate">{{ $eventMeta }}</p>
                    @endif
                </div>
            </div>

            <div class="bib-toolbar-scroll shrink-0">
                <button type="button" id="themeToggleBtn" aria-label="Ganti mode tampilan gelap atau terang" class="inline-flex bib-btn px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer shrink-0 whitespace-nowrap">
                    Mode: Gelap
                </button>

                <button type="button" id="cameraToggleBtn" class="inline-flex bib-btn px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer shrink-0 whitespace-nowrap">
                    Kamera: Off
                </button>

                <label class="bib-select-wrap inline-flex items-center gap-1.5 text-xs rounded-md px-2.5 py-1.5 shrink-0 whitespace-nowrap">
                    <span>Reset:</span>
                    <select id="autoResetSelect" class="font-semibold focus:outline-none cursor-pointer">
                        <option value="5">5 dtk</option>
                        <option value="10" selected>10 dtk</option>
                        <option value="15">15 dtk</option>
                        <option value="30">30 dtk</option>
                        <option value="60">1 mnt</option>
                        <option value="0">Off</option>
                    </select>
                </label>

                <button type="button" id="soundToggleBtn" class="inline-flex bib-btn px-3 py-1.5 rounded-md text-xs font-medium cursor-pointer shrink-0 whitespace-nowrap">
                    Sound: On
                </button>

                @if($canManage)
                    <button type="button" id="toggleFormatPanelBtn" class="inline-flex bib-btn px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer shrink-0 whitespace-nowrap">
                        Atur Format BIB
                    </button>
                    <a href="{{ route('events.bib-check.export-html', $event->slug) }}" class="inline-flex bib-btn-cta px-3 py-1.5 rounded-md text-xs font-semibold shrink-0 whitespace-nowrap" title="Unduh file HTML statis (dengan JSON tertanam) untuk BIB Check 100% offline tanpa server">
                        HTML Offline
                    </a>
                @endif

                <button type="button" id="fullscreenBtn" class="inline-flex bib-btn-cta px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer shrink-0 whitespace-nowrap">
                    Fullscreen
                </button>
            </div>
        </div>

        @if($canManage)
        <!-- EO Format Settings Drawer (Only visible to event owner/admin) -->
        <div id="eoFormatPanel" class="hidden bib-drawer">
            <form id="eoFormatForm" class="max-w-5xl mx-auto px-3.5 sm:px-6 py-3 flex flex-wrap items-end gap-3">
                <div class="w-full sm:w-56">
                    <label for="eoTakeLastInput" class="block text-xs font-semibold bib-text-secondary mb-1">Potong / X Digit Terakhir</label>
                    <input type="text" id="eoTakeLastInput" value="{{ $takeLast }}" placeholder="Misal: 3 atau POLKESMASI-" class="w-full bib-input rounded-md px-3 py-2 text-base sm:text-sm">
                </div>
                <div class="w-full sm:w-44">
                    <label for="eoPrefixInput" class="block text-xs font-semibold bib-text-secondary mb-1">Prefix Baru</label>
                    <input type="text" id="eoPrefixInput" value="{{ $prefix }}" placeholder="Misal: 25" class="w-full bib-input rounded-md px-3 py-2 text-base sm:text-sm">
                </div>
                <div class="flex items-center gap-2.5 w-full sm:w-auto">
                    <button type="submit" id="eoSaveFormatBtn" class="inline-flex bib-btn-cta flex-1 sm:flex-none px-4 py-2 rounded-md text-sm font-bold cursor-pointer">
                        Simpan Format
                    </button>
                    <span id="eoFormatFeedback" class="text-xs font-semibold hidden" style="color: var(--bib-success-text);">Tersimpan</span>
                </div>
            </form>
        </div>
        @endif
    </header>

    <!-- Main Stage -->
    <main id="bibMainWrap" class="bib-main-wrap flex-1 w-full mx-auto px-3.5 sm:px-6 py-4 sm:py-8 flex flex-col justify-start sm:justify-center gap-4 sm:gap-5">
        <!-- Scanner / Manual Input -->
        <section aria-label="Input BIB" class="w-full">
            <form id="bibCheckForm" class="bib-surface rounded-lg p-3.5 sm:p-4">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label for="bibScanInput" class="text-xs sm:text-sm font-semibold bib-text">
                        Scan QR BIB / E-Ticket atau Ketik Nomor BIB
                    </label>
                    <span id="scannerFocusStatus" class="text-xs font-medium bib-text-muted shrink-0">
                        Scanner Siap
                    </span>
                </div>
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input
                        type="text"
                        id="bibScanInput"
                        name="bib"
                        value="{{ $initialQuery }}"
                        placeholder="Scan QR BIB / E-Ticket atau ketik nomor BIB..."
                        autocomplete="off"
                        autocapitalize="off"
                        enterkeyhint="search"
                        spellcheck="false"
                        class="flex-1 bib-input rounded-md px-3.5 sm:px-4 py-3 text-base sm:text-lg font-mono-bib min-h-[48px]"
                    >
                    <div class="grid grid-cols-2 sm:flex gap-2 shrink-0">
                        <button
                            type="button"
                            id="mobileCameraQuickBtn"
                            class="inline-flex sm:hidden bib-btn px-4 py-3 rounded-md font-semibold text-sm min-h-[48px] cursor-pointer"
                        >
                            Scan Kamera
                        </button>
                        <button
                            type="submit"
                            id="bibSubmitBtn"
                            class="inline-flex bib-btn-cta px-6 py-3 rounded-md font-bold text-sm sm:text-base min-h-[48px] cursor-pointer shrink-0"
                        >
                            Cek BIB
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <!-- Workspace: Optional Live Camera + Result Stage -->
        <div id="bibWorkspace" class="bib-workspace w-full">
            <!-- Live Camera Panel (Hidden until Kamera: On) -->
            <aside id="cameraPanel" class="hidden bib-surface rounded-lg p-3.5 sm:p-4 flex flex-col gap-3" aria-label="Kamera Live BIB Check">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-bold uppercase tracking-wider bib-text">Kamera Live</div>
                        <div id="cameraStatusText" class="text-xs bib-text-muted mt-0.5 truncate">Menyiapkan kamera...</div>
                    </div>
                    <button type="button" id="cameraCloseBtn" class="inline-flex bib-btn px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer shrink-0">
                        Tutup
                    </button>
                </div>

                <div class="bib-camera-viewport">
                    <video id="bibCameraVideo" class="bib-camera-video" autoplay playsinline muted></video>
                    <div id="bibCameraReticle" class="bib-camera-reticle"></div>
                    <div id="bibCameraEngineBadge" class="bib-camera-badge">Fast ROI QR</div>
                    <canvas id="bibCameraCanvas" class="hidden"></canvas>
                </div>

                <div id="cameraErrorBox" class="hidden rounded-md bib-danger-box px-3 py-2 text-xs leading-relaxed"></div>

                <div class="space-y-2.5">
                    <div>
                        <label for="cameraDeviceSelect" class="block text-xs font-semibold bib-text-secondary mb-1">Pilih Perangkat Kamera</label>
                        <select id="cameraDeviceSelect" class="w-full bib-input rounded-md px-3 py-2 text-sm sm:text-xs cursor-pointer min-h-[40px]">
                            <option value="">Kamera Default</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" id="cameraAutoScanBtn" class="inline-flex bib-btn-cta px-3 py-2 rounded-md text-xs font-semibold cursor-pointer min-h-[40px]">
                            Scan QR: On
                        </button>
                        <button type="button" id="cameraMirrorBtn" class="inline-flex bib-btn px-3 py-2 rounded-md text-xs font-semibold cursor-pointer min-h-[40px]">
                            Mirror: Off
                        </button>
                    </div>
                    <button type="button" id="cameraTorchBtn" class="hidden inline-flex w-full bib-btn px-3 py-2 rounded-md text-xs font-semibold cursor-pointer min-h-[40px]">
                        Senter: Off
                    </button>
                </div>
            </aside>

            <!-- Result Stage -->
            <section id="bibStage" aria-live="polite" class="w-full min-w-0">
            <!-- Standby State -->
            <div id="stateStandby" class="{{ ($initialResult || $initialNotFound) ? 'hidden' : '' }} bib-surface rounded-lg p-6 sm:p-12 text-center">
                @if($hasBibDesign)
                    <div class="max-w-md mx-auto mb-5 rounded-md overflow-hidden border bib-divider opacity-90">
                        <img src="{{ $bibDesign['bg_url'] }}" alt="{{ $event->name }} BIB" class="w-full h-auto block">
                    </div>
                @elseif($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $event->name }}" class="h-16 sm:h-20 w-auto mx-auto mb-5 object-contain rounded-md bg-white p-1.5">
                @endif
                <h2 class="font-heading text-xl sm:text-3xl font-bold bib-text">
                    Scan QR BIB atau E-Ticket Anda
                </h2>
                <p class="text-sm sm:text-base bib-text-muted mt-2 max-w-lg mx-auto leading-relaxed">
                    Arahkan QR Code pada BIB atau E-Ticket dari email ke scanner untuk menampilkan nomor BIB, nama peserta, gender, dan kategori lomba.
                </p>
            </div>

            <!-- Verified BIB Result Card -->
            <div id="stateResult" class="{{ $initialResult ? '' : 'hidden' }} {{ $initialResult ? 'bib-reveal' : '' }}">
                @if($hasBibDesign)
                    <!-- Exact Print BIB Replica Stage -->
                    <div class="bib-surface rounded-lg p-3 sm:p-5">
                        <div
                            id="digitalBibCanvas"
                            class="bib-canvas-stage mx-auto rounded"
                            style="aspect-ratio: {{ $bibDesign['canvas_width'] }} / {{ $bibDesign['canvas_height'] }}; max-height: 54dvh; max-width: min(100%, calc(54dvh * {{ $bibDesign['canvas_width'] }} / {{ $bibDesign['canvas_height'] }}));"
                        >
                            <img src="{{ $bibDesign['bg_url'] }}" alt="BIB {{ $event->name }}" class="w-full h-full object-fill block select-none">
                            <div id="digitalBibOverlay" class="absolute inset-0 pointer-events-none"></div>
                        </div>

                        <!-- Clean Participant Summary Bar -->
                        <div class="bib-meta-reveal grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 mt-4 pt-4 border-t bib-divider">
                            <div class="bib-elevated rounded-md px-3 sm:px-3.5 py-2.5">
                                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider bib-text-muted">Nomor BIB</div>
                                <div id="resBibNumber" class="font-mono-bib text-base sm:text-xl font-bold bib-text mt-0.5 break-all">
                                    {{ $initialResult['bib_number'] ?? '-' }}
                                </div>
                            </div>
                            <div class="bib-elevated rounded-md px-3 sm:px-3.5 py-2.5">
                                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider bib-text-muted">Nama</div>
                                <div id="resName" class="text-sm sm:text-lg font-bold bib-text mt-0.5 break-words sm:truncate">
                                    {{ $initialResult['name'] ?? '-' }}
                                </div>
                            </div>
                            <div class="bib-elevated rounded-md px-3 sm:px-3.5 py-2.5">
                                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider bib-text-muted">Gender</div>
                                <div id="resGender" class="text-sm sm:text-lg font-bold bib-text mt-0.5">
                                    {{ $initialResult['gender'] ?? '-' }}
                                </div>
                            </div>
                            <div class="bib-elevated rounded-md px-3 sm:px-3.5 py-2.5">
                                <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider bib-text-muted">Kategori</div>
                                <div id="resCategory" class="text-sm sm:text-lg font-bold bib-text mt-0.5 break-words">
                                    {{ $initialResult['category'] ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <!-- Standard BIB Card (Fallback when no BIB background saved) -->
                    <div class="bib-fallback-card rounded-lg p-5 sm:p-10">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b bib-divider">
                            <span class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-semibold bib-text">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Terverifikasi</span>
                            </span>
                            <span class="text-xs sm:text-sm font-medium bib-text-muted">{{ $event->name }}</span>
                        </div>

                        <div class="py-5 sm:py-8 text-center">
                            <div class="text-xs sm:text-sm font-semibold uppercase tracking-wider bib-text-muted">
                                Nomor BIB
                            </div>
                            <div id="resBibNumber" class="font-mono-bib text-5xl sm:text-7xl md:text-8xl font-bold bib-text tracking-tight leading-none mt-2 break-all">
                                {{ $initialResult['bib_number'] ?? '-' }}
                            </div>

                            <div class="mt-5 sm:mt-6">
                                <div class="text-xs sm:text-sm font-semibold uppercase tracking-wider bib-text-muted">
                                    Nama Peserta
                                </div>
                                <div id="resName" class="font-heading text-2xl sm:text-4xl md:text-5xl font-bold bib-text mt-1.5 break-words">
                                    {{ $initialResult['name'] ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="bib-meta-reveal grid grid-cols-2 gap-3 sm:gap-4 pt-5 sm:pt-6 border-t bib-divider">
                            <div class="bib-elevated rounded-lg p-3.5 sm:p-5 text-center sm:text-left">
                                <div class="text-xs font-semibold uppercase tracking-wider bib-text-muted">
                                    Gender
                                </div>
                                <div id="resGender" class="text-lg sm:text-3xl font-bold bib-text mt-1">
                                    {{ $initialResult['gender'] ?? '-' }}
                                </div>
                            </div>

                            <div class="bib-elevated rounded-lg p-3.5 sm:p-5 text-center sm:text-left">
                                <div class="text-xs font-semibold uppercase tracking-wider bib-text-muted">
                                    Kategori
                                </div>
                                <div id="resCategory" class="text-lg sm:text-3xl font-bold bib-text mt-1 break-words">
                                    {{ $initialResult['category'] ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Not Found State -->
            <div id="stateNotFound" class="{{ $initialNotFound ? '' : 'hidden' }} bib-notfound-card rounded-lg p-6 sm:p-12 text-center {{ $initialNotFound ? 'bib-reveal' : '' }}">
                <h2 class="font-heading text-xl sm:text-3xl font-bold bib-text">
                    Nomor BIB Tidak Ditemukan
                </h2>
                <p class="text-sm sm:text-base bib-text-secondary mt-2">
                    Nomor <span id="notFoundQuery" class="font-mono-bib font-semibold" style="color: var(--bib-danger-accent);">{{ $initialQuery }}</span> belum terdaftar pada event ini.
                </p>
                <p class="text-xs sm:text-sm bib-text-muted mt-3">
                    Silakan scan ulang QR atau periksa kembali nomor BIB yang dimasukkan.
                </p>
            </div>
            </section>
        </div>
    </main>

    <!-- Animated Fullscreen Scan Result Modal (Photo-Op Ready) -->
    <div id="bibResultModal" class="bib-modal-overlay hidden" role="dialog" aria-modal="true" aria-labelledby="bibModalTitle">
        <div id="bibResultModalDialog" class="bib-modal-dialog">
            <!-- Modal Header -->
            <div id="bibModalHeader" class="bib-modal-head px-4 sm:px-8 py-3 sm:py-3.5 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $event->name }}" class="h-9 w-9 sm:h-10 sm:w-10 object-contain rounded-md bg-white p-1 shrink-0" width="40" height="40">
                    @endif
                    <div class="min-w-0">
                        <div id="bibModalKicker" class="text-[11px] font-bold uppercase tracking-wider" style="color: #ccff00;">Data BIB Terverifikasi</div>
                        <h2 id="bibModalTitle" class="font-heading text-base sm:text-xl font-bold text-white truncate">{{ $event->name }}</h2>
                    </div>
                </div>
                <button type="button" id="bibModalCloseBtn" aria-label="Tutup hasil BIB" class="w-11 h-11 inline-flex items-center justify-center rounded-md text-slate-200 hover:text-white hover:bg-slate-800 transition duration-150 cursor-pointer shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Auto-Reset Shrinking Countdown Bar -->
            <div id="bibModalCountdownTrack" class="bib-countdown-track hidden shrink-0">
                <div id="bibModalCountdownFill" class="bib-countdown-fill"></div>
            </div>

            <!-- Modal Body: Found State (Full-Viewport Photo Stage) -->
            <div id="bibModalFoundBody" class="bib-modal-body-stage">
                @if($hasBibDesign)
                    <div
                        id="modalDigitalBibCanvas"
                        class="bib-canvas-stage mx-auto rounded-md"
                        style="aspect-ratio: {{ $bibDesign['canvas_width'] }} / {{ $bibDesign['canvas_height'] }}; max-height: 48dvh; max-width: min(94vw, calc(48dvh * {{ $bibDesign['canvas_width'] }} / {{ $bibDesign['canvas_height'] }}));"
                    >
                        <img src="{{ $bibDesign['bg_url'] }}" alt="BIB {{ $event->name }}" class="w-full h-full object-fill block select-none">
                        <div id="modalDigitalBibOverlay" class="absolute inset-0 pointer-events-none"></div>
                    </div>

                    <div class="bib-meta-reveal bib-modal-meta-wrap grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                        <div class="bib-elevated rounded-md px-3.5 sm:px-4 py-2.5 sm:py-3">
                            <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider bib-text-muted">Nomor BIB</div>
                            <div id="modalResBibNumber" class="font-mono-bib text-xl sm:text-3xl font-bold bib-text mt-0.5 break-all">-</div>
                        </div>
                        <div class="bib-elevated rounded-md px-3.5 sm:px-4 py-2.5 sm:py-3">
                            <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider bib-text-muted">Nama Peserta</div>
                            <div id="modalResName" class="text-base sm:text-2xl font-bold bib-text mt-0.5 break-words sm:truncate">-</div>
                        </div>
                        <div class="bib-elevated rounded-md px-3.5 sm:px-4 py-2.5 sm:py-3">
                            <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider bib-text-muted">Gender</div>
                            <div id="modalResGender" class="text-base sm:text-2xl font-bold bib-text mt-0.5">-</div>
                        </div>
                        <div class="bib-elevated rounded-md px-3.5 sm:px-4 py-2.5 sm:py-3">
                            <div class="text-[11px] sm:text-xs font-semibold uppercase tracking-wider bib-text-muted">Kategori</div>
                            <div id="modalResCategory" class="text-base sm:text-2xl font-bold bib-text mt-0.5 break-words">-</div>
                        </div>
                    </div>
                @else
                    <div class="py-4 sm:py-10 text-center w-full max-w-4xl">
                        <div class="text-xs sm:text-base font-semibold uppercase tracking-wider bib-text-muted">Nomor BIB</div>
                        <div id="modalResBibNumber" class="font-mono-bib font-bold bib-text tracking-tight leading-none mt-2 sm:mt-3 break-all" style="font-size: clamp(3.5rem, 15vw, 9.5rem);">-</div>

                        <div class="mt-6 sm:mt-8">
                            <div class="text-xs sm:text-base font-semibold uppercase tracking-wider bib-text-muted">Nama Peserta</div>
                            <div id="modalResName" class="font-heading font-bold bib-text mt-1.5 sm:mt-2 break-words" style="font-size: clamp(1.6rem, 5.5vw, 4rem);">-</div>
                        </div>
                    </div>

                    <div class="bib-meta-reveal bib-modal-meta-wrap grid grid-cols-2 gap-3 sm:gap-4 max-w-3xl">
                        <div class="bib-elevated rounded-lg p-4 sm:p-5 text-center">
                            <div class="text-xs sm:text-sm font-semibold uppercase tracking-wider bib-text-muted">Gender</div>
                            <div id="modalResGender" class="text-xl sm:text-4xl font-bold bib-text mt-1 sm:mt-1.5">-</div>
                        </div>
                        <div class="bib-elevated rounded-lg p-4 sm:p-5 text-center">
                            <div class="text-xs sm:text-sm font-semibold uppercase tracking-wider bib-text-muted">Kategori</div>
                            <div id="modalResCategory" class="text-xl sm:text-4xl font-bold bib-text mt-1 sm:mt-1.5 break-words">-</div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Modal Body: Not Found State -->
            <div id="bibModalNotFoundBody" class="hidden bib-modal-body-stage text-center">
                <div class="font-heading text-2xl sm:text-5xl font-bold bib-text">Data Tidak Ditemukan</div>
                <p class="text-sm sm:text-xl bib-text-secondary mt-3 max-w-xl">
                    Kode <span id="modalNotFoundQuery" class="font-mono-bib font-semibold" style="color: var(--bib-danger-accent);">-</span> belum terdaftar atau belum lunas pada event ini.
                </p>
            </div>

            <!-- Modal Footer -->
            <div class="bib-modal-foot px-4 sm:px-8 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 shrink-0">
                <span id="bibModalCountdownText" class="text-xs sm:text-sm font-medium bib-text-muted font-mono-bib text-center sm:text-left"></span>
                <button type="button" id="bibModalNextBtn" class="inline-flex bib-btn-cta w-full sm:w-auto px-5 py-3 sm:py-2.5 rounded-md text-sm font-bold min-h-[48px] sm:min-h-[40px] cursor-pointer">
                    Scan Berikutnya
                </button>
            </div>
        </div>
    </div>

    <!-- Minimal Footer -->
    <footer class="bib-footer w-full py-3 px-4 sm:px-6">
        <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-2 text-xs bib-text-muted">
            <span>{{ $event->name }} - BIB Check</span>
            <a href="{{ route('events.show', $event->slug) }}" class="bib-text font-semibold hover:underline transition duration-150">
                Halaman Event
            </a>
        </div>
    </footer>

    <script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js"></script>
    <script>
        (function() {
            const lookupUrl = @json(route('api.events.bib-check', $event->slug));
            const bibDesign = @json($bibDesign);
            const initialResult = @json($initialResult);
            const eventSlugKey = @json($event->slug);

            const bibMainWrap = document.getElementById('bibMainWrap');
            const bibWorkspace = document.getElementById('bibWorkspace');
            const form = document.getElementById('bibCheckForm');
            const input = document.getElementById('bibScanInput');
            const submitBtn = document.getElementById('bibSubmitBtn');

            const stateStandby = document.getElementById('stateStandby');
            const stateResult = document.getElementById('stateResult');
            const stateNotFound = document.getElementById('stateNotFound');

            const resBibNumber = document.getElementById('resBibNumber');
            const resName = document.getElementById('resName');
            const resGender = document.getElementById('resGender');
            const resCategory = document.getElementById('resCategory');
            const digitalBibOverlay = document.getElementById('digitalBibOverlay');
            const notFoundQuery = document.getElementById('notFoundQuery');

            const bibResultModal = document.getElementById('bibResultModal');
            const bibResultModalDialog = document.getElementById('bibResultModalDialog');
            const bibModalHeader = document.getElementById('bibModalHeader');
            const bibModalKicker = document.getElementById('bibModalKicker');
            const bibModalFoundBody = document.getElementById('bibModalFoundBody');
            const bibModalNotFoundBody = document.getElementById('bibModalNotFoundBody');
            const modalResBibNumber = document.getElementById('modalResBibNumber');
            const modalResName = document.getElementById('modalResName');
            const modalResGender = document.getElementById('modalResGender');
            const modalResCategory = document.getElementById('modalResCategory');
            const modalDigitalBibOverlay = document.getElementById('modalDigitalBibOverlay');
            const modalNotFoundQuery = document.getElementById('modalNotFoundQuery');
            const bibModalCountdownTrack = document.getElementById('bibModalCountdownTrack');
            const bibModalCountdownFill = document.getElementById('bibModalCountdownFill');
            const bibModalCountdownText = document.getElementById('bibModalCountdownText');
            const bibModalCloseBtn = document.getElementById('bibModalCloseBtn');
            const bibModalNextBtn = document.getElementById('bibModalNextBtn');

            const scannerFocusStatus = document.getElementById('scannerFocusStatus');
            const autoResetSelect = document.getElementById('autoResetSelect');
            const themeToggleBtn = document.getElementById('themeToggleBtn');
            const themeColorMeta = document.getElementById('bibThemeColorMeta');
            const cameraToggleBtn = document.getElementById('cameraToggleBtn');
            const mobileCameraQuickBtn = document.getElementById('mobileCameraQuickBtn');
            const soundToggleBtn = document.getElementById('soundToggleBtn');
            const fullscreenBtn = document.getElementById('fullscreenBtn');
            const isTouchMobile = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

            // Hide fullscreen toggle when unsupported (e.g., iOS Safari)
            if (fullscreenBtn && !document.documentElement.requestFullscreen) {
                fullscreenBtn.classList.add('hidden');
            }

            // Theme management (Light / Dark)
            const themePrefKey = 'bib_check_theme';
            function applyTheme(theme, persist) {
                const resolved = theme === 'dark' ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', resolved);
                if (themeColorMeta) {
                    themeColorMeta.setAttribute('content', resolved === 'dark' ? '#020617' : '#ffffff');
                }
                const label = resolved === 'dark' ? 'Mode: Gelap' : 'Mode: Terang';
                if (themeToggleBtn) {
                    themeToggleBtn.textContent = label;
                    themeToggleBtn.setAttribute('aria-pressed', resolved === 'dark' ? 'true' : 'false');
                }
                if (persist) {
                    try { localStorage.setItem(themePrefKey, resolved); } catch (e) {}
                }
            }
            function toggleTheme() {
                const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
                applyTheme(current === 'dark' ? 'light' : 'dark', true);
                focusScannerInput();
            }
            applyTheme(document.documentElement.getAttribute('data-theme') || 'light', false);
            if (themeToggleBtn) themeToggleBtn.addEventListener('click', toggleTheme);

            const cameraPanel = document.getElementById('cameraPanel');
            const cameraCloseBtn = document.getElementById('cameraCloseBtn');
            const cameraVideo = document.getElementById('bibCameraVideo');
            const cameraCanvas = document.getElementById('bibCameraCanvas');
            const cameraReticle = document.getElementById('bibCameraReticle');
            const cameraEngineBadge = document.getElementById('bibCameraEngineBadge');
            const cameraStatusText = document.getElementById('cameraStatusText');
            const cameraErrorBox = document.getElementById('cameraErrorBox');
            const cameraDeviceSelect = document.getElementById('cameraDeviceSelect');
            const cameraAutoScanBtn = document.getElementById('cameraAutoScanBtn');
            const cameraMirrorBtn = document.getElementById('cameraMirrorBtn');
            const cameraTorchBtn = document.getElementById('cameraTorchBtn');

            const toggleFormatPanelBtn = document.getElementById('toggleFormatPanelBtn');
            const eoFormatPanel = document.getElementById('eoFormatPanel');
            const eoFormatForm = document.getElementById('eoFormatForm');

            let autoResetTimer = null;
            let autoResetTickTimer = null;
            let bibModalOpen = false;
            let soundEnabled = true;
            let activeAbortController = null;
            let audioCtx = null;
            let lastQuery = @json($initialQuery);

            const resetPrefKey = 'bib_check_reset_' + eventSlugKey;
            try {
                const savedReset = localStorage.getItem(resetPrefKey);
                if (savedReset !== null && autoResetSelect && Array.from(autoResetSelect.options).some(o => o.value === savedReset)) {
                    autoResetSelect.value = savedReset;
                }
            } catch (e) {}

            function resolveFontFamily(rawFont) {
                const f = String(rawFont || 'Helvetica').toLowerCase();
                if (f === 'montserrat extrabold' || f === 'montserrat') return "'Montserrat', sans-serif";
                if (f === 'bebas neue' || f === 'bebasneue') return "'Bebas Neue', sans-serif";
                if (f === 'anton') return "'Anton', sans-serif";
                if (f.includes('times') || f === 'serif') return "'Times New Roman', Times, serif";
                if (f.includes('courier') || f === 'monospace') return "'Courier New', Courier, monospace";
                return "Helvetica, Arial, sans-serif";
            }

            function renderDigitalBibOverlay(participant, targetOverlay) {
                const overlayEl = targetOverlay || digitalBibOverlay;
                if (!bibDesign || !overlayEl) return;

                const genderShort = participant.gender === 'Male' ? 'M' : (participant.gender === 'Female' ? 'F' : '-');
                const emName = participant.emergency_contact_name || '-';
                const emNumber = participant.emergency_contact_number || '-';
                const emCombined = `Emergency contact: ${emName} - ${emNumber}`;
                // Replace multi-character tokens containing '#' (like [E#]) BEFORE '#'
                const replacements = [
                    ['[EC]', emCombined],
                    ['{emergency_contact}', emCombined],
                    ['[E#]', emNumber],
                    ['{emergency_contact_number}', emNumber],
                    ['[EN]', emName],
                    ['{emergency_contact_name}', emName],
                    ['[B]', participant.blood_type || '-'],
                    ['{blood_type}', participant.blood_type || '-'],
                    ['[GR]', participant.age_group || '-'],
                    ['{age_group}', participant.age_group || '-'],
                    ['[KP]', participant.coupon_code || '-'],
                    ['{coupon_code}', participant.coupon_code || '-'],
                    ['[NB]', participant.bib_name || participant.name || '-'],
                    ['{bib_name}', participant.bib_name || participant.name || '-'],
                    ['[N]', participant.bib_name || participant.name || '-'],
                    ['{name}', participant.bib_name || participant.name || '-'],
                    ['[C]', participant.category || '-'],
                    ['{category}', participant.category || '-'],
                    ['[G]', genderShort],
                    ['{gender}', participant.gender || '-'],
                    ['{bib_number}', participant.bib_number || '-'],
                    ['#', participant.bib_number || '-'],
                ];

                overlayEl.innerHTML = '';
                const cw = bibDesign.canvas_width || 1;
                const ch = bibDesign.canvas_height || 1;

                (bibDesign.texts || []).forEach(t => {
                    let textVal = String(t.text || '');
                    for (const [key, val] of replacements) {
                        textVal = textVal.replaceAll(key, val);
                    }

                    const el = document.createElement('div');
                    el.textContent = textVal;

                    const leftPct = ((parseFloat(t.left) || 0) / cw) * 100;
                    const topPct = ((parseFloat(t.top) || 0) / ch) * 100;
                    const fontCqw = ((parseFloat(t.fontSize) || 24) / cw) * 100;
                    const tx = (t.originX === 'center') ? '-50%' : '0%';
                    const ty = (t.originY === 'center') ? '-50%' : '0%';
                    const angle = parseFloat(t.angle) || 0;

                    const isExtraBold = String(t.fontFamily || '').toLowerCase() === 'montserrat extrabold';
                    const fontWeight = isExtraBold ? '800' : (t.fontWeight === 'bold' || t.fontWeight === 700 || t.fontWeight === 800 ? '700' : '400');

                    el.style.position = 'absolute';
                    el.style.left = `${leftPct}%`;
                    el.style.top = `${topPct}%`;
                    el.style.transform = `translate(${tx}, ${ty}) rotate(${angle}deg)`;
                    el.style.fontSize = `${fontCqw}cqw`;
                    el.style.lineHeight = '1.15';
                    el.style.whiteSpace = 'nowrap';
                    el.style.color = t.fill || '#000000';
                    el.style.fontFamily = resolveFontFamily(t.fontFamily);
                    el.style.fontWeight = fontWeight;
                    el.style.fontStyle = t.fontStyle || 'normal';
                    el.style.textAlign = t.originX === 'center' ? 'center' : 'left';

                    overlayEl.appendChild(el);
                });
            }

            function playBeep(isSuccess) {
                if (!soundEnabled) return;
                try {
                    const AudioContext = window.AudioContext || window.webkitAudioContext;
                    if (!AudioContext) return;
                    if (!audioCtx) audioCtx = new AudioContext();
                    if (audioCtx.state === 'suspended') audioCtx.resume();

                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(isSuccess ? 880 : 280, audioCtx.currentTime);
                    gain.gain.setValueAtTime(0.08, audioCtx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + (isSuccess ? 0.14 : 0.25));

                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start();
                    osc.stop(audioCtx.currentTime + (isSuccess ? 0.15 : 0.26));
                } catch (e) {}
            }

            function isEditingSettings() {
                return eoFormatPanel && !eoFormatPanel.classList.contains('hidden') && eoFormatPanel.contains(document.activeElement);
            }

            function focusScannerInput() {
                if (!input || isEditingSettings() || isTouchMobile || camActive) return;
                input.focus({ preventScroll: true });
            }

            function updateFocusIndicator(isFocused) {
                if (isFocused) {
                    scannerFocusStatus.textContent = 'Scanner Siap';
                    scannerFocusStatus.className = 'text-xs font-semibold bib-text shrink-0';
                } else {
                    scannerFocusStatus.textContent = isTouchMobile ? 'Ketuk kolom / kamera' : 'Klik layar untuk fokus';
                    scannerFocusStatus.className = 'text-xs font-medium bib-text-muted shrink-0';
                }
            }

            function clearAutoResetTimers() {
                if (autoResetTimer) {
                    clearTimeout(autoResetTimer);
                    autoResetTimer = null;
                }
                if (autoResetTickTimer) {
                    clearInterval(autoResetTickTimer);
                    autoResetTickTimer = null;
                }
            }

            function closeBibResultModal(resetToStandby) {
                clearAutoResetTimers();
                bibModalOpen = false;
                if (bibResultModal) {
                    bibResultModal.classList.add('hidden');
                }
                if (resetToStandby) {
                    stateResult.classList.add('hidden');
                    stateNotFound.classList.add('hidden');
                    stateStandby.classList.remove('hidden');
                    lastQuery = '';
                }
                focusScannerInput();
            }

            function scheduleAutoReset() {
                clearAutoResetTimers();
                const seconds = parseInt(autoResetSelect.value || '0', 10);

                if (seconds > 0) {
                    let remaining = seconds;
                    if (bibModalCountdownText) {
                        bibModalCountdownText.textContent = `Reset otomatis dalam ${remaining} detik`;
                    }
                    if (bibModalCountdownTrack && bibModalCountdownFill) {
                        bibModalCountdownTrack.classList.remove('hidden');
                        bibModalCountdownFill.style.transition = 'none';
                        bibModalCountdownFill.style.transform = 'scaleX(1)';
                        void bibModalCountdownFill.offsetWidth;
                        bibModalCountdownFill.style.transition = `transform ${seconds}s linear`;
                        bibModalCountdownFill.style.transform = 'scaleX(0)';
                    }

                    autoResetTickTimer = setInterval(() => {
                        remaining = Math.max(0, remaining - 1);
                        if (bibModalCountdownText) {
                            bibModalCountdownText.textContent = remaining > 0
                                ? `Reset otomatis dalam ${remaining} detik`
                                : 'Mereset...';
                        }
                    }, 1000);

                    autoResetTimer = setTimeout(() => {
                        closeBibResultModal(true);
                    }, seconds * 1000);
                } else {
                    if (bibModalCountdownTrack) bibModalCountdownTrack.classList.add('hidden');
                    if (bibModalCountdownText) bibModalCountdownText.textContent = 'Auto-reset mati (klik Scan Berikutnya untuk menutup)';
                }
            }

            function triggerModalAnimation() {
                if (!bibResultModal || !bibResultModalDialog) return;
                bibResultModal.classList.remove('hidden');
                bibResultModalDialog.style.animation = 'none';
                void bibResultModalDialog.offsetWidth;
                bibResultModalDialog.style.animation = '';
                const meta = bibResultModalDialog.querySelector('.bib-meta-reveal');
                if (meta) {
                    meta.classList.remove('bib-meta-reveal');
                    void meta.offsetWidth;
                    meta.classList.add('bib-meta-reveal');
                }
            }

            function triggerReveal(el) {
                el.classList.remove('bib-reveal');
                void el.offsetWidth;
                el.classList.add('bib-reveal');
                const meta = el.querySelector('.bib-meta-reveal');
                if (meta) {
                    meta.classList.remove('bib-meta-reveal');
                    void meta.offsetWidth;
                    meta.classList.add('bib-meta-reveal');
                }
            }

            function showResult(participant) {
                resBibNumber.textContent = participant.bib_number || '-';
                resName.textContent = participant.name || '-';
                resGender.textContent = participant.gender || '-';
                resCategory.textContent = participant.category || '-';
                renderDigitalBibOverlay(participant, digitalBibOverlay);

                stateStandby.classList.add('hidden');
                stateNotFound.classList.add('hidden');
                stateResult.classList.remove('hidden');
                triggerReveal(stateResult);

                // Populate & open animated Result Popup Modal
                if (modalResBibNumber) modalResBibNumber.textContent = participant.bib_number || '-';
                if (modalResName) modalResName.textContent = participant.name || '-';
                if (modalResGender) modalResGender.textContent = participant.gender || '-';
                if (modalResCategory) modalResCategory.textContent = participant.category || '-';
                if (bibModalHeader) {
                    bibModalHeader.classList.remove('is-notfound');
                }
                if (bibModalKicker) {
                    bibModalKicker.textContent = 'Data BIB Terverifikasi';
                    bibModalKicker.style.color = '#ccff00';
                }
                if (bibModalNotFoundBody) bibModalNotFoundBody.classList.add('hidden');
                if (bibModalFoundBody) bibModalFoundBody.classList.remove('hidden');

                bibModalOpen = true;
                triggerModalAnimation();
                renderDigitalBibOverlay(participant, modalDigitalBibOverlay);

                playBeep(true);
                scheduleAutoReset();
            }

            function showNotFound(query) {
                notFoundQuery.textContent = query;
                stateStandby.classList.add('hidden');
                stateResult.classList.add('hidden');
                stateNotFound.classList.remove('hidden');
                triggerReveal(stateNotFound);

                if (modalNotFoundQuery) modalNotFoundQuery.textContent = query;
                if (bibModalHeader) {
                    bibModalHeader.classList.add('is-notfound');
                }
                if (bibModalKicker) {
                    bibModalKicker.textContent = 'Tidak Ditemukan';
                    bibModalKicker.style.color = '#fecaca';
                }
                if (bibModalFoundBody) bibModalFoundBody.classList.add('hidden');
                if (bibModalNotFoundBody) bibModalNotFoundBody.classList.remove('hidden');

                bibModalOpen = true;
                triggerModalAnimation();

                playBeep(false);
                scheduleAutoReset();
            }

            if (bibModalCloseBtn) {
                bibModalCloseBtn.addEventListener('click', () => closeBibResultModal(true));
            }
            if (bibModalNextBtn) {
                bibModalNextBtn.addEventListener('click', () => closeBibResultModal(true));
            }
            if (bibResultModal) {
                bibResultModal.addEventListener('click', (e) => {
                    if (e.target === bibResultModal) {
                        closeBibResultModal(true);
                    }
                });
            }
            document.addEventListener('keydown', (e) => {
                if (!bibModalOpen) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeBibResultModal(true);
                }
            });

            async function performLookup(rawQuery) {
                const query = (rawQuery || '').trim();
                if (!query) {
                    focusScannerInput();
                    return;
                }
                if (isTouchMobile && input) input.blur();

                lastQuery = query;

                if (activeAbortController) {
                    activeAbortController.abort();
                }
                activeAbortController = new AbortController();

                submitBtn.disabled = true;
                submitBtn.textContent = 'Mencari...';

                try {
                    const url = `${lookupUrl}?bib=${encodeURIComponent(query)}`;
                    const response = await fetch(url, {
                        method: 'GET',
                        headers: { 'Accept': 'application/json' },
                        signal: activeAbortController.signal
                    });

                    const data = await response.json();
                    if (response.ok && data.found && data.participant) {
                        showResult(data.participant);
                    } else {
                        showNotFound(data.query || query);
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        showNotFound(query);
                    }
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Cek BIB';
                    input.value = '';
                    focusScannerInput();
                }
            }

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                performLookup(input.value);
            });

            input.addEventListener('focus', () => updateFocusIndicator(true));
            input.addEventListener('blur', () => updateFocusIndicator(false));

            document.addEventListener('click', function(e) {
                const interactive = e.target.closest('button, select, option, a, input, #eoFormatPanel, #cameraPanel');
                if (!interactive) {
                    focusScannerInput();
                }
            });

            // =================================================================
            // Live Camera Feed & Fast Native / ROI QR Scanner (Webcam / USB Cam)
            // =================================================================
            const camPrefKey = 'bib_check_cam_' + eventSlugKey;
            let camStream = null;
            let camActive = false;
            let camAutoScan = true;
            let camMirror = !isTouchMobile;
            let camMirrorUserSet = false;
            let camSelectedDeviceId = '';
            let camAnimFrameId = null;
            let camBarcodeDetector = null;
            let camLastDecoded = '';
            let camLastDecodedAt = 0;
            let camLastFrameMs = 0;
            let camBusyDecode = false;
            let camTorchEnabled = false;

            try {
                const savedCam = JSON.parse(localStorage.getItem(camPrefKey) || '{}');
                if (typeof savedCam.autoScan === 'boolean') camAutoScan = savedCam.autoScan;
                if (typeof savedCam.mirror === 'boolean') {
                    camMirror = savedCam.mirror;
                    camMirrorUserSet = true;
                }
                if (typeof savedCam.deviceId === 'string') camSelectedDeviceId = savedCam.deviceId;
            } catch (e) {}

            function saveCameraPrefs() {
                try {
                    localStorage.setItem(camPrefKey, JSON.stringify({
                        autoScan: camAutoScan,
                        mirror: camMirror,
                        deviceId: camSelectedDeviceId,
                    }));
                } catch (e) {}
            }

            function updateCameraControlUi() {
                if (cameraToggleBtn) {
                    cameraToggleBtn.textContent = camActive ? 'Kamera: On' : 'Kamera: Off';
                    cameraToggleBtn.className = 'inline-flex ' + (camActive ? 'bib-btn-cta' : 'bib-btn')
                        + ' px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer shrink-0 whitespace-nowrap';
                }
                if (mobileCameraQuickBtn) {
                    mobileCameraQuickBtn.textContent = camActive ? 'Tutup Kamera' : 'Scan Kamera';
                    mobileCameraQuickBtn.className = 'inline-flex sm:hidden ' + (camActive ? 'bib-btn-cta' : 'bib-btn')
                        + ' px-4 py-3 rounded-md font-semibold text-sm min-h-[48px] cursor-pointer';
                }
                if (cameraAutoScanBtn) {
                    cameraAutoScanBtn.textContent = camAutoScan ? 'Scan QR: On' : 'Scan QR: Off';
                    cameraAutoScanBtn.className = 'inline-flex ' + (camAutoScan ? 'bib-btn-cta' : 'bib-btn')
                        + ' px-3 py-2 rounded-md text-xs font-semibold cursor-pointer min-h-[40px]';
                }
                if (cameraMirrorBtn) {
                    cameraMirrorBtn.textContent = camMirror ? 'Mirror: On' : 'Mirror: Off';
                }
                if (cameraVideo) {
                    cameraVideo.classList.toggle('is-mirrored', camMirror);
                }
                if (cameraReticle) {
                    cameraReticle.classList.toggle('hidden', !camAutoScan);
                }
                if (cameraEngineBadge) {
                    cameraEngineBadge.classList.toggle('hidden', !camAutoScan);
                    cameraEngineBadge.textContent = camBarcodeDetector ? 'Native Fast QR' : 'Fast ROI QR';
                }
                if (cameraStatusText && camActive) {
                    cameraStatusText.textContent = camAutoScan ? 'Arahkan QR BIB / E-Ticket ke kamera...' : 'Kamera aktif (Mode Preview)';
                }
            }

            function setCameraError(msg) {
                if (!cameraErrorBox) return;
                if (!msg) {
                    cameraErrorBox.classList.add('hidden');
                    cameraErrorBox.textContent = '';
                    return;
                }
                cameraErrorBox.textContent = msg;
                cameraErrorBox.classList.remove('hidden');
            }

            async function populateCameraDevices() {
                if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices || !cameraDeviceSelect) return;
                try {
                    const devices = await navigator.mediaDevices.enumerateDevices();
                    const videoInputs = devices.filter(d => d.kind === 'videoinput');
                    const currentVal = camSelectedDeviceId || cameraDeviceSelect.value;

                    cameraDeviceSelect.innerHTML = '';
                    if (!videoInputs.length) {
                        cameraDeviceSelect.innerHTML = '<option value="">Tidak ada kamera terdeteksi</option>';
                        return;
                    }
                    videoInputs.forEach((d, idx) => {
                        const opt = document.createElement('option');
                        opt.value = d.deviceId;
                        opt.textContent = d.label || `Kamera ${idx + 1}`;
                        if (d.deviceId === currentVal) opt.selected = true;
                        cameraDeviceSelect.appendChild(opt);
                    });
                } catch (e) {}
            }

            function stopCameraScanLoop() {
                if (camAnimFrameId) {
                    cancelAnimationFrame(camAnimFrameId);
                    camAnimFrameId = null;
                }
                camBusyDecode = false;
            }

            function handleDecodedFromCamera(decoded) {
                if (!decoded) return;
                const now = Date.now();
                if (decoded !== camLastDecoded || (now - camLastDecodedAt) > 2500) {
                    camLastDecoded = decoded;
                    camLastDecodedAt = now;
                    if (cameraStatusText) {
                        cameraStatusText.textContent = 'Terdeteksi: ' + decoded;
                    }
                    performLookup(decoded);
                }
            }

            function runCameraScanLoop() {
                if (!camActive || !camAutoScan) return;
                camAnimFrameId = requestAnimationFrame(runCameraScanLoop);

                if (bibModalOpen || camBusyDecode || !cameraVideo || cameraVideo.readyState < 2) return;
                const vw = cameraVideo.videoWidth;
                const vh = cameraVideo.videoHeight;
                if (!vw || !vh) return;

                const nowMs = performance.now();
                // Native hardware BarcodeDetector ~25 FPS (<4ms/frame); Fast ROI jsQR ~14 FPS
                const minGap = camBarcodeDetector ? 40 : 70;
                if (nowMs - camLastFrameMs < minGap) return;
                camLastFrameMs = nowMs;

                if (camBarcodeDetector) {
                    camBusyDecode = true;
                    camBarcodeDetector.detect(cameraVideo).then(codes => {
                        camBusyDecode = false;
                        if (!camActive || !camAutoScan) return;
                        if (codes && codes.length && codes[0].rawValue) {
                            handleDecodedFromCamera(String(codes[0].rawValue).trim());
                        }
                    }).catch(() => {
                        camBusyDecode = false;
                    });
                    return;
                }

                if (typeof window.jsQR === 'function' && cameraCanvas) {
                    // Crop center 74% ROI scaled to max 520px for 3x faster JS decoding
                    const roiSize = Math.round(Math.min(vw, vh) * 0.74);
                    const sx = Math.round((vw - roiSize) / 2);
                    const sy = Math.round((vh - roiSize) / 2);
                    const outSize = Math.min(520, roiSize);

                    if (cameraCanvas.width !== outSize || cameraCanvas.height !== outSize) {
                        cameraCanvas.width = outSize;
                        cameraCanvas.height = outSize;
                    }
                    const ctx = cameraCanvas.getContext('2d', { willReadFrequently: true });
                    if (!ctx) return;
                    ctx.drawImage(cameraVideo, sx, sy, roiSize, roiSize, 0, 0, outSize, outSize);
                    const imgData = ctx.getImageData(0, 0, outSize, outSize);
                    const qr = window.jsQR(imgData.data, outSize, outSize, { inversionAttempts: 'dontInvert' });
                    if (qr && qr.data) {
                        handleDecodedFromCamera(String(qr.data).trim());
                    }
                }
            }

            function startCameraScanLoop() {
                stopCameraScanLoop();
                if (!camActive || !camAutoScan) return;
                runCameraScanLoop();
            }

            function stopCameraStream() {
                stopCameraScanLoop();
                camTorchEnabled = false;
                if (camStream) {
                    camStream.getTracks().forEach(t => t.stop());
                    camStream = null;
                }
                if (cameraVideo) {
                    cameraVideo.srcObject = null;
                }
                if (cameraTorchBtn) {
                    cameraTorchBtn.classList.add('hidden');
                    cameraTorchBtn.textContent = 'Senter: Off';
                }
            }

            async function startCamera(deviceId) {
                setCameraError('');
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    setCameraError('Browser tidak mendukung akses kamera atau halaman belum dibuka lewat HTTPS / localhost.');
                    if (cameraStatusText) cameraStatusText.textContent = 'Kamera tidak tersedia';
                    return;
                }

                stopCameraStream();
                if (cameraStatusText) cameraStatusText.textContent = 'Menghubungkan ke kamera...';

                // Initialize hardware-accelerated QR-only BarcodeDetector when available
                if ('BarcodeDetector' in window && !camBarcodeDetector) {
                    try {
                        const supported = typeof window.BarcodeDetector.getSupportedFormats === 'function'
                            ? await window.BarcodeDetector.getSupportedFormats()
                            : ['qr_code'];
                        if (supported.includes('qr_code')) {
                            camBarcodeDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
                        }
                    } catch (e) {
                        camBarcodeDetector = null;
                    }
                }

                const videoConstraints = deviceId
                    ? { deviceId: { exact: deviceId }, width: { ideal: 1280 }, height: { ideal: 720 } }
                    : { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } };

                try {
                    camStream = await navigator.mediaDevices.getUserMedia({ video: videoConstraints, audio: false });
                } catch (firstErr) {
                    try {
                        camStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                    } catch (err) {
                        setCameraError('Gagal mengakses kamera: ' + (err.message || 'Izin kamera ditolak atau perangkat sedang dipakai aplikasi lain.'));
                        if (cameraStatusText) cameraStatusText.textContent = 'Kamera gagal aktif';
                        return;
                    }
                }

                if (cameraVideo) {
                    cameraVideo.srcObject = camStream;
                    await cameraVideo.play().catch(() => {});
                }

                const activeTrack = camStream.getVideoTracks()[0];
                const caps = activeTrack && typeof activeTrack.getCapabilities === 'function' ? activeTrack.getCapabilities() : {};
                const trackSettings = activeTrack && activeTrack.getSettings ? activeTrack.getSettings() : {};
                if (trackSettings.deviceId) {
                    camSelectedDeviceId = trackSettings.deviceId;
                }
                if (!camMirrorUserSet && trackSettings.facingMode) {
                    camMirror = trackSettings.facingMode === 'user';
                }
                if (trackSettings.deviceId) {
                    saveCameraPrefs();
                }
                if (caps && Array.isArray(caps.focusMode) && caps.focusMode.includes('continuous')) {
                    activeTrack.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
                }
                if (cameraTorchBtn) {
                    camTorchEnabled = false;
                    cameraTorchBtn.textContent = 'Senter: Off';
                    cameraTorchBtn.classList.toggle('hidden', !caps.torch);
                }

                await populateCameraDevices();
                updateCameraControlUi();
                startCameraScanLoop();
            }

            if (cameraTorchBtn) {
                cameraTorchBtn.addEventListener('click', async () => {
                    if (!camStream) return;
                    const track = camStream.getVideoTracks()[0];
                    if (!track || !track.applyConstraints) return;
                    try {
                        camTorchEnabled = !camTorchEnabled;
                        await track.applyConstraints({ advanced: [{ torch: camTorchEnabled }] });
                        cameraTorchBtn.textContent = camTorchEnabled ? 'Senter: On' : 'Senter: Off';
                    } catch (e) {
                        camTorchEnabled = false;
                    }
                });
            }

            function setCameraOpen(open) {
                camActive = !!open;
                if (cameraPanel) cameraPanel.classList.toggle('hidden', !camActive);
                if (bibMainWrap) bibMainWrap.classList.toggle('has-camera', camActive);
                if (bibWorkspace) bibWorkspace.classList.toggle('has-camera', camActive);
                updateCameraControlUi();

                if (camActive) {
                    if (isTouchMobile && input) input.blur();
                    startCamera(camSelectedDeviceId);
                } else {
                    stopCameraStream();
                    setCameraError('');
                    focusScannerInput();
                }
            }

            if (cameraToggleBtn) {
                cameraToggleBtn.addEventListener('click', () => setCameraOpen(!camActive));
            }
            if (mobileCameraQuickBtn) {
                mobileCameraQuickBtn.addEventListener('click', () => setCameraOpen(!camActive));
            }
            if (cameraCloseBtn) {
                cameraCloseBtn.addEventListener('click', () => setCameraOpen(false));
            }
            if (cameraDeviceSelect) {
                cameraDeviceSelect.addEventListener('change', () => {
                    camSelectedDeviceId = cameraDeviceSelect.value || '';
                    saveCameraPrefs();
                    if (camActive) startCamera(camSelectedDeviceId);
                });
            }
            if (cameraAutoScanBtn) {
                cameraAutoScanBtn.addEventListener('click', () => {
                    camAutoScan = !camAutoScan;
                    saveCameraPrefs();
                    updateCameraControlUi();
                    if (camAutoScan) startCameraScanLoop();
                    else stopCameraScanLoop();
                });
            }
            if (cameraMirrorBtn) {
                cameraMirrorBtn.addEventListener('click', () => {
                    camMirror = !camMirror;
                    camMirrorUserSet = true;
                    saveCameraPrefs();
                    updateCameraControlUi();
                });
            }
            window.addEventListener('beforeunload', stopCameraStream);
            updateCameraControlUi();
            if (isTouchMobile) {
                updateFocusIndicator(false);
            }

            autoResetSelect.addEventListener('change', function() {
                try { localStorage.setItem(resetPrefKey, this.value); } catch (e) {}
                if (bibModalOpen || stateStandby.classList.contains('hidden')) {
                    scheduleAutoReset();
                }
                focusScannerInput();
            });

            soundToggleBtn.addEventListener('click', function() {
                soundEnabled = !soundEnabled;
                this.textContent = soundEnabled ? 'Sound: On' : 'Sound: Off';
                focusScannerInput();
            });

            fullscreenBtn.addEventListener('click', function() {
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(() => {});
                } else {
                    document.exitFullscreen().catch(() => {});
                }
                focusScannerInput();
            });

            document.addEventListener('fullscreenchange', function() {
                fullscreenBtn.textContent = document.fullscreenElement ? 'Exit Fullscreen' : 'Fullscreen';
                focusScannerInput();
            });

            @if($canManage)
            if (toggleFormatPanelBtn && eoFormatPanel && eoFormatForm) {
                toggleFormatPanelBtn.addEventListener('click', function() {
                    eoFormatPanel.classList.toggle('hidden');
                    if (eoFormatPanel.classList.contains('hidden')) {
                        focusScannerInput();
                    }
                });

                eoFormatForm.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    const saveBtn = document.getElementById('eoSaveFormatBtn');
                    const feedback = document.getElementById('eoFormatFeedback');
                    const takeLast = document.getElementById('eoTakeLastInput').value;
                    const prefix = document.getElementById('eoPrefixInput').value;

                    saveBtn.disabled = true;
                    saveBtn.textContent = 'Menyimpan...';

                    try {
                        const res = await fetch(@json(route('eo.events.participants.bib-check-settings', $event->id)), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: JSON.stringify({ take_last: takeLast, prefix: prefix })
                        });
                        if (res.ok) {
                            feedback.classList.remove('hidden');
                            setTimeout(() => feedback.classList.add('hidden'), 2500);
                            if (lastQuery) {
                                performLookup(lastQuery);
                            }
                        }
                    } finally {
                        saveBtn.disabled = false;
                        saveBtn.textContent = 'Simpan Format';
                    }
                });
            }
            @endif

            if (initialResult) {
                showResult(initialResult);
            }

            window.addEventListener('load', focusScannerInput);
            focusScannerInput();
        })();
    </script>
</body>
</html>
