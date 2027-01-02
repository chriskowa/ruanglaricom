@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Runner Dashboard')

@push('styles')
    @include('runner.calendar.styles')
    <style>
        .tab-btn {
            position: relative;
            cursor: pointer;
        }
        .tab-btn.active {
            background-color: #ccff00 !important;
            color: #121212 !important;
            box-shadow: 0 4px 12px rgba(204, 255, 0, 0.25);
        }

        /* ---------------------------------------------------------
           Runner Dashboard — Performance Workspace
           --------------------------------------------------------- */
        #runner-dashboard-shell {
            --rd-bg: var(--rl-bg, #050a14);
            --rd-panel: var(--rl-surface, #0d131f);
            --rd-panel-soft: var(--rl-surface-2, #111a2b);
            --rd-panel-border: var(--rl-border, #1e293b);
            --rd-line: var(--rl-border, #1e293b);
            --rd-line-strong: var(--rl-border-strong, #334155);
            --rd-text: var(--rl-text, #ffffff);
            --rd-muted: var(--rl-muted, #94a3b8);
            --rd-accent: var(--rl-accent, #c7ff00);
            --rd-accent-fg: var(--rl-accent-fg, #050a14);
            font-variant-numeric: tabular-nums;
        }

        #runner-dashboard-shell h1,
        #runner-dashboard-shell h2,
        #runner-dashboard-shell h3,
        #runner-dashboard-shell h4,
        .runner-name {
            font-family: var(--rl-font-heading, 'Inter Tight', 'Sora', sans-serif);
            letter-spacing: -0.03em;
        }

        .runner-command {
            display: flex;
            flex-direction: column;
            border: 1px solid var(--rd-line-strong);
            background: var(--rd-panel);
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 1.25rem;
            box-shadow: 0 14px 32px -12px rgba(2, 6, 23, 0.55), 0 4px 10px -2px rgba(2, 6, 23, 0.35);
        }

        [data-rl-mode="light"] .runner-command {
            box-shadow: 0 14px 28px -12px rgba(15, 23, 42, 0.18), 0 4px 10px -2px rgba(15, 23, 42, 0.08);
        }

        .runner-command__top {
            order: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            padding: 1.35rem 1.5rem;
            background: linear-gradient(135deg, var(--rl-bg, #050a14) 0%, var(--rl-surface-2, #111a2b) 56%, color-mix(in srgb, var(--rl-accent, #c7ff00) 14%, var(--rl-surface-hover, #1e293b)) 100%);
            border-bottom: 1px solid var(--rd-line-strong);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12), inset 0 -1px 0 rgba(0, 0, 0, 0.45);
        }

        [data-rl-mode="light"] .runner-command__top {
            background: linear-gradient(135deg, var(--rl-surface-hover, #e2e8f0) 0%, var(--rl-bg-2, #f1f5f9) 48%, color-mix(in srgb, var(--rl-accent, #294d3b) 8%, var(--rl-surface, #ffffff)) 100%);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.92), inset 0 -1px 0 rgba(15, 23, 42, 0.08);
        }

        .runner-name {
            color: #ffffff;
            font-size: clamp(1.5rem, 2.8vw, 2.25rem);
            line-height: 1.15;
            font-weight: 800;
            text-shadow: 0 2px 6px rgba(0, 0, 0, 0.4);
        }

        [data-rl-mode="light"] .runner-name {
            color: var(--rl-text, #0f172a);
            text-shadow: 0 1px 0 rgba(255, 255, 255, 0.75);
        }

        .runner-subtitle {
            margin-top: 0.35rem;
            max-width: 40rem;
            color: #e2e8f0;
            font-size: 13px;
            line-height: 1.5;
        }

        [data-rl-mode="light"] .runner-subtitle {
            color: var(--rl-text-secondary, #334155);
        }

        .runner-command__actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 0.5rem;
            flex: 0 0 auto;
        }

        .runner-action {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0 0.95rem;
            border: 1px solid var(--rd-line-strong);
            border-radius: 6px;
            color: var(--rd-text);
            background: var(--rd-panel-soft);
            font-size: 13px;
            font-weight: 600;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        .runner-action:hover {
            color: var(--rd-text);
            border-color: var(--rd-accent);
            background: var(--rl-surface-hover, #334155);
        }

        .runner-action--run {
            color: var(--rd-accent-fg);
            border-color: var(--rd-accent);
            background: var(--rd-accent);
            font-weight: 700;
        }

        .runner-action--run:hover {
            color: var(--rd-accent-fg);
            border-color: var(--rl-accent-hover, var(--rd-accent));
            background: var(--rl-accent-hover, var(--rd-accent));
        }

        .runner-action--coach {
            color: var(--rd-text);
            border-color: var(--rd-accent);
            background: var(--rl-accent-soft, rgba(199, 255, 0, 0.12));
        }

        .runner-action--coach:hover {
            color: var(--rd-accent-fg);
            border-color: var(--rd-accent);
            background: var(--rd-accent);
        }

        .runner-action__status {
            color: #16a34a;
            font-size: 11px;
            font-weight: 700;
        }

        .runner-status-grid {
            order: 2;
            display: grid;
            grid-template-columns: repeat(5, minmax(0,1fr));
            border-top: 1px solid var(--rd-panel-border);
            background: var(--rd-panel);
        }

        .runner-stat {
            min-height: 72px;
            padding: 0.85rem 1rem;
            border-right: 1px solid var(--rd-panel-border);
            background: var(--rd-panel);
            transition: background-color 0.15s ease;
        }

        .runner-stat:last-child {
            border-right: 0;
        }

        a.runner-stat:hover,
        button.runner-stat:hover {
            background: var(--rd-panel-soft);
        }

        .runner-stat__label {
            display: flex;
            align-items: center;
            gap: .45rem;
            color: var(--rd-muted);
            font-size: 9px;
            font-weight: 900;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        .runner-stat__label--accent {
            color: var(--rd-accent);
        }

        .runner-live-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: var(--rd-accent);
            box-shadow: 0 0 0 3px var(--rl-accent-soft, rgba(184,255,0,.08));
        }

        .runner-stat__value {
            margin-top: .42rem;
            color: var(--rd-text);
            font-size: 17px;
            font-weight: 900;
            letter-spacing: -.035em;
        }

        .runner-stat__value > span {
            margin-left: .25rem;
            color: var(--rl-text-secondary, #cbd5e1);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: .035em;
        }

        .runner-stat__value--small {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            gap: .4rem;
            font-size: 12px;
            letter-spacing: 0;
        }

        .runner-stat__divider {
            color: var(--rd-line-strong) !important;
        }

        .runner-switch {
            position: relative;
            width: 30px;
            height: 16px;
            margin-left: auto !important;
            border: 1px solid var(--rd-line-strong);
            background: var(--rd-panel-soft);
            transition: .2s ease;
        }

        .runner-switch > span {
            position: absolute;
            top: 3px;
            left: 3px;
            width: 8px;
            height: 8px;
            margin: 0 !important;
            background: var(--rd-muted);
            transition: .2s ease;
        }

        .runner-switch.is-on {
            border-color: var(--rd-accent);
            background: var(--rd-accent);
        }

        .runner-switch.is-on > span {
            left: 17px;
            background: var(--rd-accent-fg);
        }

        .runner-workspace-nav {
            order: 3;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.75rem 1rem;
            border-top: 1px solid var(--rd-panel-border);
            background: var(--rd-panel-soft);
            flex-wrap: wrap;
        }

        /* Mobile Utility Bar (Run Points & WhatsApp Floating Micro-Chips) */
        .runner-mobile-utility {
            display: none;
        }

        .runner-chip-points,
        .runner-chip-wa {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.35rem 0.6rem;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            text-decoration: none;
            transition: background 0.15s ease, border-color 0.15s ease;
        }

        .runner-chip-points:hover,
        .runner-chip-wa:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.16);
        }

        .runner-chip-points__label,
        .runner-chip-wa__label {
            color: #94a3b8;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .runner-chip-points__val {
            color: #ffffff;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11px;
            font-weight: 800;
        }

        .runner-chip-points__unit {
            color: var(--rd-accent);
            font-size: 8.5px;
            font-weight: 900;
            letter-spacing: 0.1em;
        }

        .runner-switch-mini {
            position: relative;
            width: 22px;
            height: 12px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            transition: 0.2s ease;
        }

        .runner-switch-mini > span {
            position: absolute;
            top: 1px;
            left: 1px;
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.45);
            transition: 0.2s ease;
        }

        .runner-switch-mini.is-on {
            border-color: #34d399;
            background: rgba(52, 211, 153, 0.25);
        }

        .runner-switch-mini.is-on > span {
            left: 11px;
            background: #34d399;
        }

        .runner-chip-wa__status {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.05em;
        }

        .runner-tabs {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem;
            background: var(--rd-bg);
            border: 1px solid var(--rd-panel-border);
            border-radius: 6px;
            max-width: 100%;
            overflow-x: auto;
            scrollbar-width: none;
        }

        .runner-tabs::-webkit-scrollbar { display: none; }

        #runner-dashboard-shell .runner-tab {
            position: relative;
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.45rem 1rem;
            border-radius: 4px;
            background: transparent !important;
            box-shadow: none !important;
            color: var(--rd-muted) !important;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.15s ease;
            border: 1px solid transparent;
        }

        #runner-dashboard-shell .runner-tab:hover {
            color: var(--rd-text) !important;
            background: var(--rd-panel-soft) !important;
        }

        #runner-dashboard-shell .runner-tab.active {
            color: var(--rd-accent-fg) !important;
            background: var(--rd-accent) !important;
            font-weight: 900;
            border-color: var(--rd-accent);
            box-shadow: none !important;
        }

        #runner-dashboard-shell .runner-tab::after {
            display: none;
        }

        .runner-tab__index {
            color: var(--rd-muted);
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 10px;
            font-weight: 700;
        }

        .runner-tab.active .runner-tab__index {
            color: var(--rd-accent-fg);
            opacity: 0.8;
            font-weight: 900;
        }

        /* Theme-aware solid elevated cards inside Overview & Marketplace tabs */
        #tab-content-overview .bg-card\/50 {
            background: var(--rd-panel) !important;
            backdrop-filter: none !important;
            border: 1px solid var(--rd-panel-border) !important;
            border-radius: 8px !important;
            box-shadow: var(--rl-shadow-card, none) !important;
        }

        #tab-content-overview .rounded-3xl,
        #tab-content-overview .rounded-2xl {
            border-radius: 8px !important;
        }

        #tab-content-overview .rounded-xl {
            border-radius: 6px !important;
        }

        #tab-content-overview .bg-slate-900\/40,
        #tab-content-overview .bg-slate-900\/50,
        #tab-content-overview .bg-slate-900\/60,
        #tab-content-overview .bg-slate-900 {
            background: var(--rd-panel) !important;
            border-color: var(--rd-panel-border) !important;
        }

        #tab-content-overview .bg-slate-950\/40,
        #tab-content-overview .bg-slate-950,
        #tab-content-overview .bg-slate-800\/80 {
            background: var(--rd-panel-soft) !important;
            border-color: var(--rd-panel-border) !important;
        }

        #tab-content-overview .border-slate-700\/50,
        #tab-content-overview .border-slate-700\/60,
        #tab-content-overview .border-slate-800\/80,
        #tab-content-overview .border-slate-800 {
            border-color: var(--rd-panel-border) !important;
        }

        #tab-content-overview .from-\[\#FC4C02\]\/20 {
            background: var(--rd-panel) !important;
            border-color: rgba(252, 76, 2, 0.5) !important;
            border-radius: 8px !important;
            box-shadow: var(--rl-shadow-card, none) !important;
        }

        #tab-content-overview .text-slate-500 {
            color: var(--rd-muted) !important;
        }

        #tab-content-overview .text-slate-400 {
            color: var(--rl-text-secondary, var(--rd-muted)) !important;
        }

        #tab-content-overview [class*="shadow-neon"],
        #tab-content-overview [class*="shadow-[#ccff00]"],
        #tab-content-overview [class*="shadow-[#FC4C02]"] {
            box-shadow: none !important;
        }

        #tab-content-overview [class*="hover:scale"],
        #tab-content-overview [class*="group-hover:scale"] {
            transform: none;
        }

        #tab-content-overview h2,
        #tab-content-overview h3,
        #tab-content-overview h4 {
            font-style: normal !important;
        }

        #tab-content-overview .bg-neon {
            box-shadow: none !important;
        }

        /* Solid theme-aware surfaces for Marketplace tab */
        #tab-content-marketplace > div,
        #tab-content-marketplace .bg-\[\#0E1A2D\] {
            background: var(--rd-panel) !important;
            border: 1px solid var(--rd-panel-border) !important;
            border-radius: 8px !important;
            box-shadow: var(--rl-shadow-card, none) !important;
        }

        #tab-content-marketplace .bg-\[\#08111F\] {
            background: var(--rd-panel-soft) !important;
            border: 1px solid var(--rd-panel-border) !important;
            border-radius: 6px !important;
        }

        #tab-content-marketplace .border-\[\#1F2D44\],
        #tab-content-marketplace .border-\[\#1F2D44\]\/70 {
            border-color: var(--rd-panel-border) !important;
        }

        /* Solid surfaces for Modals */
        .fixed .bg-slate-900.border-slate-800 {
            background: var(--rd-panel) !important;
            border: 1px solid var(--rd-panel-border) !important;
            border-radius: 8px !important;
        }
        .fixed .bg-slate-950 {
            background: var(--rd-panel-soft) !important;
            border-color: var(--rd-panel-border) !important;
        }

        .btn-marketplace-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: var(--rd-accent) !important;
            color: var(--rd-accent-fg) !important;
            border: 1px solid var(--rd-accent) !important;
            font-weight: 800 !important;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            transition: all 0.15s ease;
        }

        .btn-marketplace-primary:hover {
            background-color: var(--rl-accent-hover, var(--rd-accent)) !important;
            border-color: var(--rl-accent-hover, var(--rd-accent)) !important;
            color: var(--rd-accent-fg) !important;
        }

        .btn-marketplace-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: var(--rd-panel-soft) !important;
            color: var(--rd-text) !important;
            border: 1px solid var(--rd-line-strong) !important;
            font-weight: 700 !important;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            transition: all 0.15s ease;
        }

        .btn-marketplace-secondary:hover {
            border-color: var(--rd-accent) !important;
            background-color: var(--rl-surface-hover, var(--rd-panel-soft)) !important;
            color: var(--rd-text) !important;
        }

        #calculator-iframe {
            border-top: 1px solid var(--rd-line);
        }

        @media (min-width: 768px) and (max-width: 1023px) {
            .runner-command__top {
                align-items: flex-start;
                flex-direction: column;
            }

            .runner-command__actions {
                justify-content: flex-start;
            }

            .runner-status-grid {
                grid-template-columns: repeat(2, minmax(0,1fr));
            }

            .runner-stat {
                border-bottom: 1px solid var(--rd-line);
            }

            .runner-stat:nth-child(2n) {
                border-right: 0;
            }

            .runner-stat:last-child {
                grid-column: 1 / -1;
                border-bottom: 0;
            }
        }

        @media (max-width: 767px) {
            .runner-command {
                position: relative;
                padding-top: 0;
                margin-bottom: 1rem;
            }

            .runner-mobile-utility {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.5rem;
                padding: 0.65rem 0.9rem;
                background: var(--rd-panel-soft);
                border-bottom: 1px solid var(--rd-panel-border);
                order: 1;
            }

            .runner-command__top {
                order: 2;
                padding: 1rem 0.9rem;
                align-items: flex-start;
                flex-direction: column;
                gap: 0.85rem;
            }

            .runner-command__actions {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.5rem;
            }

            .runner-action {
                min-height: 44px;
                padding: 0 0.75rem;
                font-size: 13px;
                white-space: nowrap;
                justify-content: center;
            }

            .runner-workspace-nav {
                display: none;
            }

            .runner-status-grid {
                order: 3;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                border-top: 1px solid var(--rd-panel-border);
            }

            .runner-stat {
                min-height: 64px;
                padding: 0.75rem 0.9rem;
                border-bottom: 0;
                border-right: 0;
            }

            .runner-stat:nth-child(3) {
                border-right: 1px solid var(--rd-panel-border);
            }
        }

        /* Mobile Bottom Navigation Bar */
        .runner-bottom-nav {
            padding-bottom: max(0.45rem, env(safe-area-inset-bottom));
        }

        .mobile-tab-btn {
            color: var(--rd-muted);
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .mobile-tab-btn.active {
            color: var(--rd-accent);
            background-color: var(--rd-panel-soft);
        }

        #runner-dashboard-shell .runner-command__top {
            background: var(--rd-panel);
            padding-block: 1rem;
        }
        #runner-dashboard-shell .runner-name { font-size: clamp(1.25rem, 3vw, 2rem); overflow-wrap: anywhere; }
        #runner-dashboard-shell :is(button,a,select,input):focus-visible {
            outline: 2px solid var(--rd-text);
            outline-offset: 2px;
        }
        .rd-layout { display: grid; gap: 1rem; color: var(--rd-text); overflow-wrap: anywhere; }
        .rd-layout > * { min-width: 0; }
        .rd-panel, .rd-dialog {
            border: 1px solid var(--rd-line);
            border-radius: .65rem;
            background: var(--rd-panel);
            color: var(--rd-text);
            padding: clamp(1rem, 2vw, 1.5rem);
        }
        .rd-today { border-top: 4px solid var(--rd-accent); }
        .rd-label { font: 600 .78rem var(--rl-mono, monospace); color: var(--rd-muted); letter-spacing: .04em; }
        .rd-title { font-size: clamp(1.5rem, 3vw, 2.4rem); line-height: 1.15; font-weight: 700; }
        .rd-metrics { padding-block: 1rem; border-block: 1px solid var(--rd-line); }
        .rd-metrics > span { display: grid; gap: .25rem; font-size: 1.15rem; }
        .rd-progress { width: 100%; height: .7rem; accent-color: var(--rd-accent); }
        .rd-days { display: grid; grid-template-columns: repeat(7,minmax(44px,1fr)); gap: 4px; overflow-x: auto; padding: 4px; margin-inline: -4px; }
        .rd-days button { display: grid; gap: .25rem; padding: .65rem 0; font-size: .8rem; background: var(--rd-panel-soft); border-radius: .4rem; }
        .rd-days strong { font-size: 1.15rem; }
        .rd-days button[aria-pressed="true"] { background: var(--rd-accent); color: var(--rd-accent-fg); }
        .rd-link { min-height: 44px; font-weight: 600; font-size: .875rem; text-decoration: underline; text-underline-offset: 4px; }
        .rd-dialog { margin: auto; width: min(92vw, 26rem); }
        .rd-dialog::backdrop { background: rgb(0 0 0 / .65); }
        @media (min-width: 1024px) {
            .rd-layout { grid-template-columns: minmax(0,2fr) minmax(0,1fr); gap: 1.5rem; }
        }
        @media (max-width: 767px) {
            .runner-status-grid { display: none; }
            .runner-command__actions .runner-action { white-space: normal; text-align: center; padding-inline: .3rem; }
        }
    </style>
@endpush

@section('content')
<script>
    // Immediate global helper for WA modal triggers
    window._hasWaSub = {{ auth()->user()->hasActiveWaSubscription() ? 'true' : 'false' }};
    window.openWaSubscribeModal = function() {
        var m = document.getElementById('wa-subscribe-modal');
        if (m) {
            m.classList.remove('hidden');
            m.style.setProperty('display', 'flex', 'important');
        }
        try {
            var shell = document.getElementById('runner-dashboard-shell');
            if (shell && shell.__x && shell.__x.$data) {
                shell.__x.$data.showWaSubscribeModal = true;
            }
        } catch(e) {}
    };
    window.closeWaSubscribeModal = function() {
        var m = document.getElementById('wa-subscribe-modal');
        if (m) {
            m.classList.add('hidden');
            m.style.setProperty('display', 'none', 'important');
        }
        try {
            var shell = document.getElementById('runner-dashboard-shell');
            if (shell && shell.__x && shell.__x.$data) {
                shell.__x.$data.showWaSubscribeModal = false;
            }
        } catch(e) {}
    };
    window.openWaHistoryModal = function() {
        var m = document.getElementById('wa-history-modal');
        if (m) {
            m.classList.remove('hidden');
            m.style.setProperty('display', 'flex', 'important');
        }
        try {
            var shell = document.getElementById('runner-dashboard-shell');
            if (shell && shell.__x && shell.__x.$data) {
                shell.__x.$data.showWaHistoryModal = true;
                if (typeof shell.__x.$data.loadWaHistory === 'function') {
                    shell.__x.$data.loadWaHistory();
                    return;
                }
            }
        } catch(e) {}
        if (window.fallbackLoadWaHistory) window.fallbackLoadWaHistory();
    };
    window.closeWaHistoryModal = function() {
        var m = document.getElementById('wa-history-modal');
        if (m) {
            m.classList.add('hidden');
            m.style.setProperty('display', 'none', 'important');
        }
        try {
            var shell = document.getElementById('runner-dashboard-shell');
            if (shell && shell.__x && shell.__x.$data) {
                shell.__x.$data.showWaHistoryModal = false;
            }
        } catch(e) {}
    };
</script>
<div class="min-h-screen pt-0 pb-24 md:pb-10 px-3.5 sm:px-6 md:px-8 relative overflow-hidden font-sans bg-slate-950">
    <div id="runner-dashboard-shell" class="max-w-7xl mx-auto pt-3 md:pt-4" x-data="dashboardComponent()">
        <!-- RUNNER COMMAND HEADER -->
        <section class="runner-command">
            <!-- MOBILE UTILITY BAR: RUN POINTS & DAILY WA -->
            <div class="runner-mobile-utility md:hidden">
                <a href="{{ route('wallet.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold min-h-[36px]" style="color: var(--rd-text);">
                    <i class="fa-solid fa-coins text-amber-400 text-xs"></i>
                    <span class="font-mono font-bold">{{ number_format(auth()->user()->run_points ?? 0) }}</span>
                    <span style="color: var(--rd-muted);">PTS</span>
                    <span aria-hidden="true" style="color: var(--rd-muted);">·</span>
                    <span class="font-mono font-bold">Rp {{ number_format($walletBalance ?? 0, 0, ',', '.') }}</span>
                </a>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        id="btn-aktifkan-wa-mobile"
                        @click.stop="toggleReceiveWa()"
                        onclick="if(!window._hasWaSub) { window.openWaSubscribeModal(); } else if(window._toggleReceiveWa) { window._toggleReceiveWa(); }"
                        class="inline-flex items-center gap-1.5 px-2.5 min-h-[36px] rounded-md bg-slate-900 border border-slate-800 text-xs font-semibold text-slate-200 cursor-pointer"
                        :title="hasWaSubscription ? 'Toggle Notifikasi Program WhatsApp Harian' : 'Berlangganan Notifikasi WA (Rp 20.000/bln)'"
                    >
                        <i class="fab fa-whatsapp text-green-400 text-xs"></i>
                        <span>WA</span>
                        <span class="runner-switch-mini" :class="isReceiveWa && hasWaSubscription ? 'is-on' : ''">
                            <span></span>
                        </span>
                        <span
                            class="text-xs font-mono font-semibold"
                            :class="isReceiveWa && hasWaSubscription ? 'text-green-400' : 'text-slate-300'"
                            x-text="hasWaSubscription ? (isReceiveWa ? 'ON' : 'OFF') : '20K'"
                        >{{ auth()->user()->hasActiveWaSubscription() ? (auth()->user()->is_receive_wa ? 'ON' : 'OFF') : '20K' }}</span>
                    </button>
                    <button 
                        type="button" 
                        id="btn-riwayat-wa-mobile"
                        @click.stop="openWaHistoryModal()" 
                        onclick="window.openWaHistoryModal();"
                        class="inline-flex items-center justify-center w-9 h-9 rounded-md bg-slate-900 border border-slate-800 text-xs text-slate-300 hover:text-white cursor-pointer"
                        title="Riwayat Langganan WA">
                        <i class="fas fa-receipt text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="runner-command__top">
                <div class="min-w-0">
                    <p class="runner-subtitle">{{ $greeting }}</p>
                    <h1 class="runner-name">{{ auth()->user()->name }}</h1>
                </div>

                <div class="runner-command__actions">
                    <a href="{{ route('run.free') }}" class="runner-action runner-action--run">
                        <span>Rekam lari</span>
                    </a>

                    <a href="{{ route('programs.realistic') }}" class="runner-action runner-action--coach">
                        <span>Coach Ruang Lari</span>
                    </a>

                    @if(auth()->user()->strava_access_token)
                        <a
                            href="{{ route('runner.strava.disconnect') }}"
                            onclick="return confirm('Apakah Anda yakin ingin melepaskan otorisasi (Unauthorize) Strava?');"
                            class="runner-action"
                            title="Lepaskan koneksi Strava"
                        >
                            <i class="fab fa-strava text-orange-500"></i>
                            <span>Strava</span>
                            <span class="runner-action__status">Aktif</span>
                        </a>
                    @else
                        <a href="{{ route('runner.strava.connect') }}" class="runner-action">
                            <i class="fab fa-strava text-orange-500"></i>
                            <span>Hubungkan Strava</span>
                        </a>
                    @endif

                    @if(!empty($garminConnected))
                        <a href="{{ route('runner.integrations.index') }}" class="runner-action" title="Kelola sinkronisasi Garmin Connect">
                            <span>Garmin</span>
                            <span class="runner-action__status">Aktif</span>
                        </a>
                    @else
                        <a href="{{ route('runner.integrations.index') }}" class="runner-action" title="Hubungkan akun Garmin Connect">
                            <span>Sync Garmin</span>
                        </a>
                    @endif

                    <a href="{{ route('runner.programs') }}" class="runner-action">
                        <span>Program saya</span>
                    </a>

                    @if(auth()->user()->is_pacer || !empty($pacerProfile))
                        <a href="{{ route('pacer.profile.edit') }}" class="runner-action">
                            <span>Profil Pacer</span>
                            @if(($pacerInboxCount ?? 0) > 0)
                                <span class="px-1.5 py-0.5 rounded bg-lime-400 text-slate-950 font-mono text-[10px] font-bold">{{ $pacerInboxCount }}</span>
                            @endif
                        </a>
                    @endif
                </div>
            </div>

            <!-- OPERATING STATUS -->
            <div class="runner-status-grid">
                <a href="{{ route('wallet.index') }}" class="runner-stat group hidden md:block" title="Buka Dompet & Riwayat Points">
                    <div class="runner-stat__label">
                        <i class="fa-solid fa-coins text-amber-400"></i>
                        Points &amp; Saldo
                    </div>
                    <div class="runner-stat__value font-mono">
                        {{ number_format(auth()->user()->run_points ?? 0) }}
                        <span>PTS</span>
                    </div>
                    <div class="mt-0.5 text-xs font-mono font-semibold" style="color: var(--rl-text-secondary);">
                        Rp {{ number_format($walletBalance ?? 0, 0, ',', '.') }}
                        <span class="ml-1 font-sans text-[11px] group-hover:underline" style="color: var(--rd-muted);">→</span>
                    </div>
                </a>

                <div class="runner-stat hidden md:block">
                    <div class="runner-stat__label">Waktu lokal</div>
                    <div class="runner-stat__value runner-stat__value--small">
                        <span id="runner-dashboard-date"></span>
                        <span class="runner-stat__divider">/</span>
                        <span id="runner-dashboard-time" class="font-mono"></span>
                    </div>
                </div>

                <button type="button" onclick="openGlobalPbModal()" class="runner-stat group text-left">
                    <div class="runner-stat__label runner-stat__label--accent">
                        <span class="runner-live-dot"></span>
                        Kebugaran
                    </div>
                    <div class="runner-stat__value runner-stat__value--small">
                        {{ auth()->user()->vdot ? 'VDOT '.number_format(auth()->user()->vdot, 1) : 'Isi rekor' }}
                        <span class="group-hover:text-lime-400">Update PB &rarr;</span>
                    </div>
                </button>

                @if(!empty($nextWorkout))
                    <button type="button" onclick="switchTab('calendar')" class="runner-stat group text-left">
                        <div class="runner-stat__label">Next session</div>
                        <div class="runner-stat__value runner-stat__value--small">
                            <strong>{{ ucwords(str_replace('_', ' ', (string) ($nextWorkout['type'] ?? 'Run'))) }}</strong>
                            @if(!empty($nextWorkout['distance']))
                                <span>{{ $nextWorkout['distance'] }} km</span>
                            @endif
                            @if(!empty($nextWorkout['date_label']))
                                <span>{{ $nextWorkout['date_label'] }}</span>
                            @endif
                        </div>
                    </button>
                @else
                    <div class="runner-stat">
                        <div class="runner-stat__label">Next session</div>
                        <div class="runner-stat__value runner-stat__value--small">
                            <strong>Recovery / Open</strong>
                            <span>No scheduled workout</span>
                        </div>
                    </div>
                @endif

                <div class="runner-stat text-left hidden md:flex flex-col justify-between">
                    <div class="flex items-center justify-between w-full">
                        <div class="runner-stat__label">
                            Jadwal WhatsApp
                        </div>
                        <button type="button" 
                                id="btn-riwayat-wa-desktop"
                                @click.stop="openWaHistoryModal()" 
                                onclick="window.openWaHistoryModal();"
                                class="text-[10px] text-slate-400 hover:text-white transition underline cursor-pointer"
                                title="Lihat Riwayat Transaksi Langganan">
                            Riwayat
                        </button>
                    </div>

                    <div class="flex items-center justify-between gap-3 mt-1.5">
                        <div class="min-w-0">
                            <strong class="text-xs block text-white font-bold truncate">WhatsApp H-1</strong>
                            <span x-show="hasWaSubscription" class="text-[11px] block" :class="isReceiveWa ? 'text-green-400' : 'text-slate-400'" {!! auth()->user()->hasActiveWaSubscription() ? '' : 'style="display: none;"' !!}>
                                <span x-text="isReceiveWa ? 'Aktif' : 'Pause'">{{ auth()->user()->is_receive_wa ? 'Aktif' : 'Pause' }}</span>
                                <span x-show="waExpiresAt && !isWaWhitelisted" class="text-slate-500" x-text="'(s/d ' + waExpiresAt + ')'">
                                    @if(auth()->user()->wa_subscription_expires_at && !auth()->user()->is_wa_whitelisted)
                                        (s/d {{ auth()->user()->wa_subscription_expires_at->translatedFormat('d M Y') }})
                                    @endif
                                </span>
                                <span x-show="isWaWhitelisted" class="text-amber-400 font-semibold">(VIP Admin)</span>
                            </span>
                            <button type="button" 
                                    id="btn-aktifkan-wa-desktop"
                                    x-show="!hasWaSubscription" 
                                    {!! auth()->user()->hasActiveWaSubscription() ? 'style="display: none;"' : '' !!}
                                    @click.stop="openWaSubscribeModal()" 
                                    onclick="window.openWaSubscribeModal();"
                                    class="text-[11px] text-green-400 hover:text-green-300 font-semibold text-left underline cursor-pointer block">
                                Aktifkan (20rb/bln)
                            </button>
                        </div>

                        <button type="button"
                                @click.stop="toggleReceiveWa()"
                                onclick="if(!window._hasWaSub) { window.openWaSubscribeModal(); } else if(window._toggleReceiveWa) { window._toggleReceiveWa(); }"
                                class="shrink-0 cursor-pointer focus:outline-none"
                                :title="hasWaSubscription ? 'Toggle Notifikasi WA' : 'Berlangganan Notifikasi WA'">
                            <span class="runner-switch" :class="isReceiveWa && hasWaSubscription ? 'is-on' : ''">
                                <span></span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- WORKSPACE NAV -->
            <div class="runner-workspace-nav">
                <div class="runner-tabs">
                    <button onclick="switchTab('overview')" id="tab-btn-overview" class="tab-btn runner-tab active">
                        <span class="runner-tab__index" aria-hidden="true">01</span>
                        <span>Ringkasan</span>
                    </button>

                    <button onclick="switchTab('calendar')" id="tab-btn-calendar" class="tab-btn runner-tab">
                        <span class="runner-tab__index" aria-hidden="true">02</span>
                        <span>Kalender</span>
                    </button>

                    <button onclick="switchTab('calculator')" id="tab-btn-calculator" class="tab-btn runner-tab">
                        <span class="runner-tab__index" aria-hidden="true">03</span>
                        <span>Kalkulator</span>
                    </button>

                    <button onclick="switchTab('marketplace')" id="tab-btn-marketplace" class="tab-btn runner-tab">
                        <span class="runner-tab__index" aria-hidden="true">04</span>
                        <span>Marketplace</span>
                    </button>
                </div>


            </div>
        </section>

        @php
            $unpaidCoachInvoicesCount = \App\Models\CoachInvoice::where('runner_id', auth()->id())
                ->whereIn('payment_status', ['unpaid', 'overdue'])
                ->count();
        @endphp
        @if($unpaidCoachInvoicesCount > 0)
            <div class="mt-4 p-4 rounded-lg bg-amber-950/60 border border-amber-800 text-amber-200 text-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-md">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-md bg-amber-900/80 border border-amber-700 flex items-center justify-center text-amber-300 shrink-0">
                        <i class="fas fa-file-invoice-dollar text-sm"></i>
                    </span>
                    <div>
                        <div class="font-bold text-white text-xs">Pemberitahuan Tagihan Pelatih</div>
                        <div class="text-[11px] text-amber-200/90 mt-0.5">
                            Anda memiliki <strong>{{ $unpaidCoachInvoicesCount }} invoice tagihan</strong> latihan yang menunggu penyelesaian.
                        </div>
                    </div>
                </div>
                <a href="{{ route('runner.invoices.index') }}" class="px-3.5 py-1.5 rounded-md bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold transition text-xs whitespace-nowrap self-start sm:self-auto">
                    Lihat Tagihan &rarr;
                </a>
            </div>
        @endif

        <!-- Tab Content Overview -->
        <div id="tab-content-overview" class="tab-content mt-4 sm:mt-6">

        @if($weeklyReports->isNotEmpty())
            <section id="weekly-reports" aria-labelledby="weekly-reports-heading" class="mb-5 rounded-lg border border-rl-border bg-rl-surface p-4 text-rl-text">
                <h2 id="weekly-reports-heading" class="font-display text-lg font-bold">Evaluasi mingguan dari coach</h2>
                @foreach($weeklyReports as $report)
                    <details id="weekly-report-{{ $report->id }}" class="border-b border-rl-border last:border-0">
                        <summary class="min-h-[44px] cursor-pointer py-3 text-sm font-semibold focus-visible:outline focus-visible:outline-2">
                            {{ $activeEnrollments->firstWhere('id', $report->enrollment_id)?->program?->title }} &middot; Pekan {{ $report->week_number }}
                            <span class="ml-2 text-xs font-normal text-rl-muted">{{ $report->updated_at?->translatedFormat('d M Y') }}</span>
                        </summary>
                        <p class="whitespace-pre-wrap break-words pb-4 text-sm leading-relaxed">{{ $report->report_text }}</p>
                    </details>
                @endforeach
            </section>
        @endif

        @if (session('success'))
            <div class="mb-4 p-4 rounded-md bg-green-950 border border-green-800 text-green-200">
                <div class="font-semibold text-sm">{{ session('success') }}</div>
            </div>
        @endif
        @if (session('error'))
            <div class="mb-4 p-4 rounded-md bg-red-950 border border-red-800 text-red-200">
                <div class="font-semibold text-sm">{{ session('error') }}</div>
            </div>
        @endif

        <div class="rd-layout">
            <section class="rd-panel rd-today">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="rd-label">Latihan hari ini</h2>
                    <time class="text-sm">{{ now()->locale('id')->translatedFormat('j F Y') }}</time>
                </div>
                <div class="mt-4">



                    @if(!empty($todayWorkout))
                        @php $todayStatus = $todayWorkout['status'] ?? 'pending'; @endphp
                        <div class="flex flex-col gap-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="rd-title">
                                        {{ ucwords(str_replace('_', ' ', (string) ($todayWorkout['type'] ?? 'Run'))) }}
                                    </div>
                                    <span class="text-xs px-2 py-0.5 rounded font-semibold {{ $todayStatus === 'completed' ? 'bg-green-950 text-green-300' : ($todayStatus === 'started' ? 'bg-amber-950 text-amber-300' : 'bg-slate-800 text-slate-200') }}">
                                        {{ match ($todayStatus) { 'completed' => 'Selesai', 'started' => 'Berlangsung', 'pending' => 'Terjadwal', default => ucfirst($todayStatus) } }}
                                    </span>
                                    @if(!empty($todayWorkoutCount) && $todayWorkoutCount > 1)
                                        <span class="text-xs px-2 py-0.5 rounded bg-lime-950 text-lime-300 font-semibold">
                                            {{ number_format((int) $todayWorkoutCount) }} sesi
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1.5 text-xs text-slate-300 flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-slate-200">{{ (string) ($todayWorkout['program_title'] ?? 'Training') }}</span>
                                    @if(!empty($todayWorkout['week_number']) && !empty($todayWorkout['session_day']))
                                        <span class="px-2 py-0.5 rounded bg-slate-800 text-xs text-slate-200 font-mono">Minggu {{ $todayWorkout['week_number'] }} &middot; Hari {{ $todayWorkout['session_day'] }}</span>
                                    @endif
                                </div>
                                <div class="rd-metrics mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-300">
                                    @if(!empty($todayWorkout['distance']))
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="text-slate-400 text-xs">Jarak</span>
                                            <span class="font-mono font-bold text-white">{{ $todayWorkout['distance'] }} km</span>
                                        </span>
                                    @endif
                                    @if(!empty($todayWorkout['duration']))
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="text-slate-400 text-xs">Durasi</span>
                                            <span class="font-mono font-bold text-white">{{ $todayWorkout['duration'] }}</span>
                                        </span>
                                    @endif
                                    @if(!empty($todayWorkout['target_pace']))
                                        <span>
                                            <span class="text-slate-400 text-xs">Target pace</span>
                                            <span class="font-mono font-bold text-white">{{ $todayWorkout['target_pace'] }}</span>
                                        </span>
                                    @endif
                                    @if(!empty($todayWorkout['strava_link']))
                                        <a href="{{ $todayWorkout['strava_link'] }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-orange-400 hover:underline">
                                            Strava
                                        </a>
                                    @endif
                                </div>

                                @if(!empty($todayWorkout['description']))
                                    <div class="mt-3 text-sm text-slate-200 bg-slate-950 border border-slate-800 rounded-md p-3.5 leading-relaxed whitespace-pre-line">
                                        {{ $todayWorkout['description'] }}
                                    </div>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2.5 pt-1">
                                <a href="{{ route('runner.calendar') }}" class="px-4 min-h-[44px] rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition flex items-center justify-center">
                                    {{ $todayStatus === 'completed' ? 'Lihat Detail' : 'Mulai Latihan' }}
                                </a>
                                <a href="{{ route('chat.index') }}" class="px-4 min-h-[44px] rounded-md bg-slate-800 hover:bg-slate-700 text-white font-semibold text-sm transition flex items-center justify-center">
                                    Tanya Coach
                                </a>
                                <button type="button" onclick="switchTab('calendar')" class="col-span-2 sm:col-span-1 px-4 min-h-[44px] rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 text-slate-200 hover:text-white font-semibold text-sm transition flex items-center justify-center cursor-pointer">
                                    Buka Kalender
                                </button>
                            </div>
                        </div>
                        @if($activeEnrollments->count() <= 0)
                            @if($programBag->count() > 0)
                                @php $pendingProgram = $programBag->first(); @endphp
                                <div class="mt-5 bg-slate-950 border border-slate-800 rounded-lg p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                                    <div>
                                        <span class="inline-block px-2 py-0.5 rounded bg-lime-950 text-lime-300 font-semibold text-xs mb-2">
                                            Program Baru Dibeli
                                        </span>
                                        <h3 class="text-lg font-bold text-white">Program {{ $pendingProgram->program->title }} Siap Dimulai</h3>
                                        <p class="text-sm text-slate-300 mt-1 max-w-lg leading-relaxed">
                                            Anda telah membeli program ini dari Coach {{ $pendingProgram->program->coach->name }}. Tentukan tanggal mulai latihan untuk memasang jadwal ke kalender.
                                        </p>
                                    </div>
                                    <div class="shrink-0 w-full md:w-auto">
                                        <button onclick="triggerApplyProgram({{ $pendingProgram->id }})" class="w-full md:w-auto px-5 min-h-[44px] rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition flex items-center justify-center cursor-pointer">
                                            Aktifkan Sekarang
                                        </button>
                                    </div>
                                </div>
                            @else
                                <div class="mt-5 bg-slate-950 border border-slate-800 rounded-lg p-5">
                                    <div class="mb-5">
                                        <h3 class="text-lg font-bold text-white">Mulai Program Latihanmu</h3>
                                        <p class="text-sm text-slate-300 mt-1">Pilih program terstruktur dari Coach atau buat program personal bersama Coach Ruang Lari.</p>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <!-- Card 1: AI VDOT Generator -->
                                        <button @click="openGenerateModal = true" class="group rounded-lg bg-slate-900 border border-slate-800 hover:border-slate-700 p-5 text-left transition cursor-pointer">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="px-2 py-0.5 rounded bg-lime-400 text-slate-950 text-xs font-bold">Coach AI VDOT</span>
                                            </div>
                                            <div class="mt-3">
                                                <h4 class="text-base font-semibold text-white group-hover:text-lime-400 transition-colors">AI Program Generator</h4>
                                                <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                                                    Buat program latihan periodisasi personal (5K hingga Full Marathon) berbasis algoritma Jack Daniels' VDOT.
                                                </p>
                                            </div>
                                            <div class="mt-4 text-xs text-lime-400 font-semibold">
                                                Buat Program Sekarang &rarr;
                                            </div>
                                        </button>

                                        <!-- Card 2: Coach Programs -->
                                        <a href="{{ route('runner.programs') }}" class="group rounded-lg bg-slate-900 border border-slate-800 hover:border-slate-700 p-5 text-left transition">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 text-xs font-semibold">Coach Berlisensi</span>
                                            </div>
                                            <div class="mt-3">
                                                <h4 class="text-base font-semibold text-white group-hover:text-lime-400 transition-colors">Program Latihan Coach</h4>
                                                <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">
                                                    Daftar program latihan terstruktur yang disusun langsung oleh pelatih berpengalaman.
                                                </p>
                                            </div>
                                            <div class="mt-4 text-xs text-lime-400 font-semibold">
                                                Pilih Program Coach &rarr;
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            @endif
                        @endif
                        @else
                            <div class="bg-slate-950 border border-slate-800 rounded-md p-4 sm:p-5">
                                <div class="text-base font-semibold text-white">Belum ada latihan hari ini</div>
                                <div class="text-sm text-slate-300 mt-1">Cek jadwal 7 hari ke depan, tambah latihan kustom, atau buat program bersama Coach Ruang Lari.</div>
                                <div class="mt-4 grid grid-cols-1 sm:flex sm:flex-wrap gap-2.5">
                                    <button type="button" onclick="switchTab('calendar')" class="px-4 min-h-[44px] rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition flex items-center justify-center cursor-pointer">
                                        Buka Kalender Latihan
                                    </button>
                                    <a href="{{ route('runner.calendar') }}?action=add_custom" class="px-4 min-h-[44px] rounded-md bg-slate-800 hover:bg-slate-700 text-white text-sm font-semibold transition flex items-center justify-center">
                                        + Tambah Latihan Kustom
                                    </a>
                                    <a href="{{ route('programs.realistic') }}" class="px-4 min-h-[44px] rounded-md bg-slate-900 border border-slate-800 hover:border-slate-700 text-slate-200 hover:text-white text-sm font-semibold transition flex items-center justify-center">
                                        Buat Program AI
                                    </a>
                                </div>
                            </div>
                        @endif
                        @if($activeEnrollments->isNotEmpty() && $programBag->isNotEmpty())
                            <button type="button" class="rd-link mt-2" onclick="triggerApplyProgram({{ $programBag->first()->id }})">
                                Ganti program ({{ $programBag->count() }} tersedia)
                            </button>
                        @endif
                </div>
            </section>
            @php
                $targetKm = (float) ($trainingProfile['weekly_km_target'] ?? $weeklyPlannedKm ?? 0);
                $doneKm = (float) ($weeklyCompletedKm ?? 0);
                $remainingKm = max(0, $targetKm - $doneKm);
            @endphp
            <section class="rd-panel flex flex-col gap-4">
                <h2 class="rd-label">Target minggu ini</h2>
                <div>
                    <strong class="rd-title">{{ number_format($doneKm, 1, ',', '.') }}</strong>
                    @if($targetKm > 0)
                        / {{ number_format($targetKm, 1, ',', '.') }} km
                        <progress class="rd-progress" aria-label="Progres jarak mingguan" value="{{ min($doneKm, $targetKm) }}" max="{{ $targetKm }}"></progress>
                        <p class="text-sm mt-2">{{ $remainingKm > 0 ? 'Sisa '.number_format($remainingKm, 1, ',', '.').' km' : 'Target tercapai' }}</p>
                    @else
                        km
                        <p class="text-sm mt-2">Belum ada target jarak minggu ini.</p>
                    @endif
                </div>
                <p class="text-sm">{{ $weeklySessionsCompleted }} dari {{ $weeklySessionsPlanned }} sesi selesai</p>
                <div class="mt-auto flex items-center justify-between gap-2 border-t border-slate-800 pt-2">
                    <button type="button" class="rd-link" onclick="switchTab('calendar', true)">Buka kalender</button>
                </div>
            </section>
            <div class="min-w-0 space-y-4 sm:space-y-6">
                <section class="rd-panel" x-data="{ selectedDay: 0 }">
                    <h2 class="text-lg font-bold mb-3">Jadwal 7 hari</h2>
                    <div class="rd-days">
                        @foreach($weekStrip as $day)
                            <button type="button" @click="selectedDay = {{ $loop->index }}"
                                    :aria-pressed="selectedDay === {{ $loop->index }}"
                                    aria-label="{{ $day['date'] }}, {{ $day['items_count'] }} sesi">
                                {{ $day['day_short'] }}
                                <strong>{{ $day['day_num'] }}</strong>
                                <span aria-hidden="true">{{ match($day['status']) { 'completed' => '✓', 'started' => '▶', 'pending' => '●', default => '–' } }}</span>
                            </button>
                        @endforeach
                    </div>
                    <div aria-live="polite" class="mt-3 text-sm">
                        @foreach($weekStrip as $day)
                            <p x-show="selectedDay === {{ $loop->index }}" @if(!$loop->first) x-cloak @endif>
                                <strong>{{ $day['is_today'] ? 'Hari ini' : $day['day_short'].' '.$day['day_num'] }}</strong>
                                @if($day['primary'])
                                    &middot; {{ ucwords(str_replace('_', ' ', $day['primary']['type'])) }}
                                    @if(!empty($day['primary']['distance'])) &middot; {{ $day['primary']['distance'] }} km @endif
                                    @if($day['items_count'] > 1) + {{ $day['items_count'] - 1 }} sesi lain @endif
                                    &middot; {{ $day['completed_count'] }}/{{ $day['items_count'] }} selesai
                                @else
                                    &middot; Tidak ada sesi terjadwal
                                @endif
                            </p>
                        @endforeach
                    </div>
                </section>

                @if(!empty($nextRace))
                    @php $daysLeft = (int) today()->diffInDays($nextRace->start_at->copy()->startOfDay()); @endphp
                    <a class="rd-panel block" href="{{ route('events.show', $nextRace->slug) }}">
                        <span class="rd-label">Lomba terdekat &middot; {{ $daysLeft ? $daysLeft.' hari lagi' : 'Hari ini' }}</span>
                        <strong class="block text-xl mt-2">{{ $nextRace->name }} &rarr;</strong>
                        <span class="text-sm">{{ $nextRace->start_at->locale('id')->translatedFormat('j F Y') }} {{ $nextRace->location_name }}</span>
                    </a>
                @endif
                <!-- Event Lari Terdaftar (Compact) -->
                @if($eventRegistrations->isNotEmpty())
                    <div x-data="{ collapsed: window.innerWidth < 768 }" class="bg-slate-900 border border-slate-800 rounded-lg p-5">
                        <div class="flex items-center justify-between gap-4 cursor-pointer select-none" @click="collapsed = !collapsed">
                            <div class="flex items-center gap-2 min-w-0">
                                <h2 class="text-base font-semibold text-white">Event Lari Terdaftar</h2>
                                <span class="text-xs font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-200">{{ $eventRegistrations->count() }}</span>
                                <svg class="w-4 h-4 text-slate-400 transform transition-transform duration-200" :class="collapsed ? '-rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                            <a href="{{ route('events.index') }}" class="text-xs text-lime-400 hover:underline font-semibold shrink-0" @click.stop>
                                Cari Event &rarr;
                            </a>
                        </div>

                        <div x-show="!collapsed" x-transition class="mt-3.5 space-y-2.5">
                            @foreach($eventRegistrations->take(2) as $reg)
                                @php $evt = $reg->event; @endphp
                                @if(!$evt) @continue @endif
                                <div class="bg-slate-950 border border-slate-800 hover:border-slate-700 rounded-md p-3.5 flex items-center justify-between gap-3 transition">
                                    <div class="min-w-0">
                                        <a href="{{ route('events.show', $evt->slug) }}" class="text-sm font-semibold text-white hover:text-lime-400 transition truncate block">
                                            {{ $evt->name }}
                                        </a>
                                        <div class="text-xs text-slate-300 mt-0.5 flex items-center gap-2">
                                            <span class="font-mono">{{ $evt->start_at ? $evt->start_at->format('d M Y') : '-' }}</span>
                                            <span>&middot;</span>
                                            <span class="truncate">{{ $evt->location_name ?? '-' }}</span>
                                        </div>
                                    </div>
                                    <div class="shrink-0 flex items-center gap-2">
                                        @if($reg->payment_status === 'paid' || $reg->payment_status === 'settlement' || $reg->payment_status === 'capture')
                                            <span class="px-2.5 py-1 rounded bg-slate-800 text-green-300 text-xs font-semibold">Lunas</span>
                                        @elseif($reg->payment_status === 'pending')
                                            <a href="{{ route('events.show', $evt->slug) }}" class="px-3 min-h-[36px] inline-flex items-center rounded-md bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs transition">Bayar</a>
                                        @else
                                            <span class="px-2.5 py-1 rounded bg-slate-800 text-slate-300 text-xs">{{ ucfirst($reg->payment_status) }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Aktivitas Lari Terakhir (Recent Runs) -->
                <div x-data="{ collapsed: window.innerWidth < 768 }" class="bg-slate-900 border border-slate-800 rounded-lg p-5">
                    <div class="flex items-center justify-between gap-4 cursor-pointer select-none" @click="collapsed = !collapsed">
                        <div class="flex items-center gap-2 min-w-0">
                            <h2 class="text-base font-semibold text-white">Aktivitas Lari Terakhir</h2>
                            <svg class="w-4 h-4 text-slate-400 transform transition-transform duration-200" :class="collapsed ? '-rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                        <a href="{{ route('activities.index') }}" class="text-xs text-orange-400 hover:underline font-semibold shrink-0" @click.stop>
                            Semua Riwayat &rarr;
                        </a>
                    </div>

                    <div x-show="!collapsed" x-transition class="mt-3.5">
                        @if(isset($userActivities) && $userActivities->count() > 0)
                            <div class="space-y-2.5">
                                @foreach($userActivities->take(3) as $act)
                                    <a href="{{ route('activities.show', $act->id) }}" class="block bg-slate-950 border border-slate-800 hover:border-slate-700 rounded-md p-3.5 transition group">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-white group-hover:text-orange-400 transition truncate">
                                                    {{ $act->title }}
                                                </div>
                                                <div class="text-xs text-slate-400 font-mono mt-0.5">
                                                    {{ $act->start_time ? $act->start_time->format('d M Y, H:i') : $act->created_at->format('d M Y') }}
                                                    @if($act->masterGpx)
                                                        <span class="text-slate-400">&middot; {{ $act->masterGpx->title }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="shrink-0 text-right">
                                                <div class="text-sm font-bold font-mono text-white">
                                                    {{ number_format((float)$act->distance_km, 2) }} km
                                                </div>
                                                <div class="text-xs font-mono text-orange-400">
                                                    {{ $act->formatted_avg_pace }}/km
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <div class="bg-slate-950 border border-slate-800 rounded-md p-4 text-center space-y-3">
                                <p class="text-sm text-slate-300 leading-relaxed">
                                    Belum ada sesi lari yang tersimpan. Mulai rekam latihan Anda dengan GPS.
                                </p>
                                <a href="{{ route('run.free') }}" class="inline-flex items-center justify-center px-4 min-h-[44px] rounded-md bg-orange-600 hover:bg-orange-500 text-white font-semibold text-sm transition">
                                    Mulai Lari (GPS)
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Latihan Berikutnya -->
                <div x-data="{ collapsed: window.innerWidth < 768 }" class="bg-slate-900 border border-slate-800 rounded-lg p-5">
                    <div class="flex items-center justify-between gap-4 cursor-pointer select-none" @click="collapsed = !collapsed">
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-semibold text-white">Latihan Berikutnya</h3>
                            <svg class="w-4 h-4 text-slate-400 transform transition-transform duration-200" :class="collapsed ? '-rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                        <button type="button" onclick="switchTab('calendar')" class="text-xs text-lime-400 hover:underline font-semibold cursor-pointer" @click.stop>Kalender &rarr;</button>
                    </div>

                    <div x-show="!collapsed" x-transition>
                        @php $rows = array_slice($upcomingWorkouts ?? [], 0, 3); @endphp
                        <div class="mt-3.5 space-y-2">
                            @forelse($rows as $w)
                                <div class="flex items-start justify-between gap-3 bg-slate-950 border border-slate-800 rounded-md px-3.5 py-3">
                                    <div class="min-w-0">
                                        <div class="text-xs text-slate-400 font-mono">{{ $w['date_label'] ?? '' }}</div>
                                        <div class="text-sm font-semibold text-white truncate mt-0.5">
                                            {{ ucwords(str_replace('_', ' ', (string) ($w['type'] ?? 'Run'))) }}
                                            <span class="text-slate-400 font-normal text-xs">&middot; {{ $w['program_title'] ?? 'Training' }}</span>
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        @if(!empty($w['distance'])) <span class="text-sm font-bold text-slate-200 font-mono">{{ $w['distance'] }} km</span> @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-sm text-slate-400 py-2">Belum ada jadwal 7 hari ke depan.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                @if($programBag->count() > 0)
                <!-- Program Bag Sidebar Widget -->
                <div x-data="{ collapsed: window.innerWidth < 768 }" class="bg-slate-900 border border-slate-800 rounded-lg p-5">
                    <div class="flex items-center justify-between gap-4 cursor-pointer select-none" @click="collapsed = !collapsed">
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-semibold text-white">Program Bag</h3>
                            <span class="text-xs font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-200">{{ $programBag->count() }}</span>
                            <svg class="w-4 h-4 text-slate-400 transform transition-transform duration-200" :class="collapsed ? '-rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                        <button onclick="switchTab('calendar')" class="text-xs text-lime-400 hover:underline font-semibold cursor-pointer" @click.stop>Lihat Semua &rarr;</button>
                    </div>

                    <div x-show="!collapsed" x-transition class="mt-3.5">
                        <div class="space-y-2.5">
                            @foreach($programBag as $bg)
                                <div class="p-3.5 rounded-md bg-slate-950 border border-slate-800 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-white font-semibold text-sm truncate">{{ $bg->program->title }}</div>
                                        <div class="text-xs text-slate-400 mt-0.5">Coach {{ $bg->program->coach->name }}</div>
                                    </div>
                                    <button onclick="triggerApplyProgram({{ $bg->id }})" class="shrink-0 px-3.5 min-h-[40px] rounded-md bg-lime-400 text-slate-950 font-bold text-xs hover:bg-lime-300 transition cursor-pointer">
                                        Aktifkan
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <div class="space-y-4 sm:space-y-6">

                <!-- VDOT & Paces Card -->
                <div x-data="{ collapsed: window.innerWidth < 768 }" class="bg-slate-900 border border-slate-800 rounded-lg p-5">
                    <div class="flex items-center justify-between cursor-pointer select-none" @click="collapsed = !collapsed">
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-semibold text-white">VDOT & Target Pace</h3>
                            <svg class="w-4 h-4 text-slate-400 transform transition-transform duration-200" :class="collapsed ? '-rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </div>
                        @if(auth()->user()->vdot)
                            <div class="px-2 py-0.5 rounded bg-lime-400 text-slate-950 font-bold text-xs font-mono" @click.stop>
                                VDOT {{ round(auth()->user()->vdot, 1) }}
                            </div>
                        @endif
                    </div>

                    <div x-show="!collapsed" x-transition>
                        @if(auth()->user()->vdot && auth()->user()->training_paces)
                            @php $p = auth()->user()->training_paces; @endphp
                            <div class="mt-3.5 space-y-2.5 text-sm">
                                <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                    <span class="text-slate-300">Easy &middot; Lari santai</span>
                                    <span class="font-semibold text-white font-mono bg-slate-950 px-2.5 py-1 rounded">
                                        {{ sprintf('%d:%02d', floor($p['E']), round(($p['E'] - floor($p['E'])) * 60)) }} /km
                                    </span>
                                </div>
                                <div class="flex items-center justify-between border-b border-slate-800 pb-2">
                                    <span class="text-slate-300">Threshold &middot; Tempo stabil</span>
                                    <span class="font-semibold text-white font-mono bg-slate-950 px-2.5 py-1 rounded">
                                        {{ sprintf('%d:%02d', floor($p['T']), round(($p['T'] - floor($p['T'])) * 60)) }} /km
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-300">Interval &middot; Repetisi cepat</span>
                                    <span class="font-semibold text-white font-mono bg-slate-950 px-2.5 py-1 rounded">
                                        {{ sprintf('%d:%02d', floor($p['I']), round(($p['I'] - floor($p['I'])) * 60)) }} /km
                                    </span>
                                </div>
                            </div>
                        @else
                            <div class="mt-3.5 bg-slate-950 border border-slate-800 rounded-md p-3.5 text-center">
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    Atur Personal Best untuk memunculkan target pace latihan otomatis.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                <section class="rd-panel">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-bold">Rekor pribadi</h2>
                        <button type="button" class="rd-link" @click="$refs.pbEditor.showModal()">Ubah rekor</button>
                    </div>
                    @foreach(['5K' => 'pb_5k', '10K' => 'pb_10k', 'Half marathon' => 'pb_hm', 'Maraton' => 'pb_fm'] as $label => $field)
                        <div class="flex justify-between py-2 text-sm">
                            {{ $label }} <strong class="font-mono">{{ auth()->user()->{$field} ?: '—' }}</strong>
                        </div>
                    @endforeach
                    <dialog class="rd-dialog" x-ref="pbEditor" aria-labelledby="pb-heading">
                        <div class="flex items-center justify-between mb-3">
                            <h2 id="pb-heading" class="font-bold">Ubah rekor pribadi</h2>
                            <button class="rd-link" type="button" @click="$refs.pbEditor.close()">Tutup</button>
                        </div>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1.5">Jarak / Tes</label>
                                <select aria-label="Jarak atau tes" x-model="card_pb_distance" class="w-full px-3 min-h-[42px] bg-slate-950 border border-slate-800 rounded-md text-white text-sm focus:outline-none focus:border-lime-400 transition-colors cursor-pointer">
                                    <option value="5k">5 Kilometer (5K)</option>
                                    <option value="10k">10 Kilometer (10K)</option>
                                    <option value="21k">Half Marathon (21K)</option>
                                    <option value="42k">Full Marathon (42K)</option>
                                    <option value="balke">Balke Test (15 Menit Run)</option>
                                </select>
                            </div>

                            <div x-show="card_pb_distance !== 'balke'" class="space-y-1">
                                <label class="block text-xs font-medium text-slate-300 mb-1.5">Catatan Waktu (PB)</label>
                                <div class="grid grid-cols-3 gap-2">
                                    <input aria-label="Jam" x-model="card_pb_hours" type="number" min="0" max="99" class="w-full px-2.5 min-h-[42px] bg-slate-950 border border-slate-800 rounded-md text-white text-center font-mono font-semibold text-sm" placeholder="Jam">
                                    <input aria-label="Menit" x-model="card_pb_minutes" type="number" min="0" max="59" class="w-full px-2.5 min-h-[42px] bg-slate-950 border border-slate-800 rounded-md text-white text-center font-mono font-semibold text-sm" placeholder="Menit">
                                    <input aria-label="Detik" x-model="card_pb_seconds" type="number" min="0" max="59" class="w-full px-2.5 min-h-[42px] bg-slate-950 border border-slate-800 rounded-md text-white text-center font-mono font-semibold text-sm" placeholder="Detik">
                                </div>
                            </div>

                            <div x-show="card_pb_distance === 'balke'" class="space-y-1">
                                <label class="block text-xs font-medium text-slate-300 mb-1.5">Jarak (15 Menit)</label>
                                <input aria-label="Jarak dalam meter" x-model="card_pb_balke" type="number" min="0" max="10000" class="w-full px-3 min-h-[42px] bg-slate-950 border border-slate-800 rounded-md text-white font-mono font-semibold text-sm" placeholder="Contoh: 3200 Meter">
                            </div>

                            <button @click="submitCardPb()" :disabled="card_pb_loading" class="w-full min-h-[44px] rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition flex items-center justify-center cursor-pointer">
                                <span x-show="!card_pb_loading">Hitung Ulang VDOT</span>
                                <span x-show="card_pb_loading">Memproses...</span>
                            </button>
                        </div>
                        <p role="status" class="mt-3 text-sm" x-text="notification?.message"></p>
                    </dialog>
                </section>

                <!-- Pacer Profile & Marketplace Card -->
                @if(auth()->user()->is_pacer || !empty($pacerProfile))
                    @php
                        $dashPacerStatus = $pacerProfile ? $pacerProfile->statusEnum() : null;
                    @endphp
                    <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs text-slate-400">Pacer Hub</div>
                                <h3 class="text-base font-semibold text-white mt-0.5">Profil &amp; Layanan Pacer</h3>
                            </div>
                            @if($dashPacerStatus)
                                <span class="px-2 py-0.5 rounded text-[11px] font-mono font-semibold border {{ $dashPacerStatus->badgeClass() }}">
                                    {{ $dashPacerStatus->label() }}
                                </span>
                            @endif
                        </div>

                        @if($pacerProfile)
                            <div class="grid grid-cols-2 gap-2.5 text-xs">
                                <div class="p-3 rounded-md bg-slate-950 border border-slate-800">
                                    <div class="text-slate-400">Kategori &amp; Range Pace</div>
                                    <div class="font-mono font-semibold text-white mt-1">
                                        {{ $pacerProfile->category }} &middot; {{ $pacerProfile->pace_range }}/km
                                    </div>
                                </div>
                                <div class="p-3 rounded-md bg-slate-950 border border-slate-800">
                                    <div class="text-slate-400">Booking Masuk</div>
                                    <div class="font-mono font-semibold {{ ($pacerInboxCount ?? 0) > 0 ? 'text-lime-300' : 'text-white' }} mt-1">
                                        {{ number_format((int) ($pacerInboxCount ?? 0)) }} Menunggu
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="p-3 rounded-md bg-slate-950 border border-slate-800 text-xs text-slate-300">
                                Akun Pacer Anda aktif, lengkapi data profil dan range pace agar tampil di direktori pacer.
                            </div>
                        @endif

                        <div class="grid grid-cols-2 gap-2.5">
                            <a href="{{ route('pacer.profile.edit') }}" class="col-span-2 px-4 min-h-[42px] rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs flex items-center justify-center transition">
                                Edit Profil Pacer
                            </a>
                            <a href="{{ route('pacer.bookings.inbox') }}" class="px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 text-xs font-semibold text-white flex items-center justify-between transition">
                                <span>Inbox Pacer</span>
                                @if(($pacerInboxCount ?? 0) > 0)
                                    <span class="px-1.5 py-0.5 rounded bg-lime-400 text-slate-950 font-mono text-[10px] font-bold">{{ $pacerInboxCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('pacer.rates.index') }}" class="px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 text-xs font-semibold text-white flex items-center justify-center transition">
                                Tarif &amp; Addon
                            </a>
                            <a href="{{ route('pacer.earnings.index') }}" class="px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 text-xs font-semibold text-white flex items-center justify-center transition">
                                Penghasilan
                            </a>
                            @if($pacerProfile && $pacerProfile->seo_slug)
                                <a href="{{ route('pacer.show', $pacerProfile->seo_slug) }}" class="px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 text-xs font-semibold text-lime-300 flex items-center justify-center transition">
                                    Profil Publik
                                </a>
                            @else
                                <a href="{{ route('pacer.register.status', ['email' => auth()->user()->email]) }}" class="px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 text-xs font-semibold text-slate-200 flex items-center justify-center transition">
                                    Cek Status
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 space-y-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs text-slate-400">Pacer Marketplace</div>
                                <h3 class="text-base font-semibold text-white mt-0.5">Butuh Pacer atau Jadi Pacer?</h3>
                            </div>
                        </div>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Cari pacer terverifikasi sesuai range pace lomba atau aktifkan profil pacer resmi langsung dari akun runner Anda.
                        </p>
                        <div class="grid grid-cols-2 gap-2.5">
                            <a href="{{ route('pacer.index') }}" class="px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 text-xs font-semibold text-white text-center transition">
                                Cari Pacer
                            </a>
                            <a href="{{ route('runner.pacer-bookings.my') }}" class="px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 text-xs font-semibold text-white text-center transition">
                                Booking Saya{{ ($myPacerBookingsCount ?? 0) > 0 ? ' (' . $myPacerBookingsCount . ')' : '' }}
                            </a>
                            <a href="{{ route('pacer.profile.edit') }}" class="col-span-2 px-4 min-h-[40px] rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs flex items-center justify-center transition">
                                Daftar Jadi Pacer
                            </a>
                        </div>
                    </div>
                @endif

                <!-- Quick Links -->
                <div x-data="{ collapsed: window.innerWidth < 768 }" class="bg-slate-900 border border-slate-800 rounded-lg p-5">
                    <div class="flex items-center justify-between cursor-pointer select-none" @click="collapsed = !collapsed">
                        <h3 class="text-base font-semibold text-white">Akses Cepat</h3>
                        <svg class="w-4 h-4 text-slate-400 transform transition-transform duration-200" :class="collapsed ? '-rotate-90' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>

                    <div x-show="!collapsed" x-transition>
                    <div class="mt-3.5 grid grid-cols-2 gap-2.5">
                        <a href="{{ route('runner.calendar') }}" class="p-3.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 transition">
                            <div class="text-xs text-slate-400">Training</div>
                            <div class="text-sm font-semibold text-white mt-0.5">Calendar</div>
                        </a>
                        <a href="{{ route('programs.realistic') }}" class="p-3.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 transition">
                            <div class="text-xs text-slate-400">AI Coach</div>
                            <div class="text-sm font-semibold text-white mt-0.5">Buat Program</div>
                        </a>
                        <a href="{{ route('wallet.index') }}" class="p-3.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 transition">
                            <div class="text-xs text-slate-400">Finance</div>
                            <div class="text-sm font-semibold text-white mt-0.5">Wallet</div>
                        </a>
                        <a href="{{ route('profile.show') }}" class="p-3.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 transition">
                            <div class="text-xs text-slate-400">Account</div>
                            <div class="text-sm font-semibold text-white mt-0.5">Profile</div>
                        </a>
                        @if(auth()->user()->is_pacer || !empty($pacerProfile))
                            <a href="{{ route('pacer.profile.edit') }}" class="col-span-2 p-3.5 rounded-md bg-slate-950 border border-slate-800 hover:border-lime-400/60 transition flex items-center justify-between">
                                <div>
                                    <div class="text-xs text-slate-400">Pacer</div>
                                    <div class="text-sm font-semibold text-lime-300 mt-0.5">Edit Profil Pacer</div>
                                </div>
                                <span class="text-xs font-mono text-lime-400">&rarr;</span>
                            </a>
                        @endif
                    </div>
                    </div>
                </div>

                <details class="bg-slate-900 border border-slate-800 rounded-lg p-0 overflow-hidden">
                    <summary class="cursor-pointer px-5 py-4 flex items-center justify-between">
                        <div>
                            <div class="text-xs text-slate-400">Integrasi</div>
                            <div class="text-base font-semibold text-white mt-0.5">Strava Sync</div>
                        </div>
                        <div class="text-xs font-medium text-slate-300">Buka</div>
                    </summary>
                    <div x-data="{ syncing:false, result:null, error:null }" class="px-5 pb-5">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-slate-950 border border-slate-800 rounded-md p-3.5">
                                <div class="text-xs text-slate-400">Minggu Ini</div>
                                <div class="text-xl font-bold font-mono text-white mt-0.5">{{ $stravaWeekDistanceKm ?? 0 }} <span class="text-xs font-medium text-slate-400">km</span></div>
                                <div class="text-xs text-slate-400 mt-1">{{ $lastStravaSyncAt ? $lastStravaSyncAt->format('d M H:i') : 'Belum sync' }}</div>
                            </div>
                            <div class="bg-slate-950 border border-slate-800 rounded-md p-3.5">
                                <div class="text-xs text-slate-400">Aktivitas Terakhir</div>
                                <div class="text-sm font-semibold text-white truncate mt-0.5">{{ optional($lastStravaActivity)->name ?? '-' }}</div>
                                <div class="text-xs text-slate-400 mt-1 font-mono">
                                    @if($lastStravaActivity && $lastStravaActivity->start_date)
                                        {{ $lastStravaActivity->start_date->format('d M') }} &middot; {{ number_format(((float) ($lastStravaActivity->distance_m ?? 0)) / 1000, 1) }} km
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2">
                            @if($stravaConnected)
                                <button
                                    type="button"
                                    @click="syncing=true; result=null; error=null; fetch('{{ route('runner.strava.sync') }}', { method:'POST', headers:{ 'X-CSRF-TOKEN':'{{ csrf_token() }}', 'Accept':'application/json' } }).then(r=>r.json().then(j=>({ok:r.ok, j}))).then(({ok,j})=>{ if(ok && j.success){ result=j; } else { error=j.message||'Sync gagal'; } }).catch(()=>{ error='Sync gagal'; }).finally(()=>{ syncing=false; })"
                                    class="flex-1 px-4 min-h-[44px] rounded-md bg-lime-400 text-slate-950 font-bold text-sm hover:bg-lime-300 transition disabled:opacity-60 cursor-pointer"
                                    :disabled="syncing"
                                >
                                    <span x-show="!syncing">Sync Strava</span>
                                    <span x-show="syncing">Menyinkronkan...</span>
                                </button>
                                <a href="{{ route('runner.integrations.index') }}" class="px-4 min-h-[44px] rounded-md bg-slate-800 border border-slate-700 text-white hover:bg-slate-700 transition font-semibold text-sm flex items-center justify-center">
                                    {{ !empty($garminConnected) ? 'Garmin Aktif' : 'Sync Garmin' }}
                                </a>
                                <a href="{{ route('runner.calendar') }}" class="px-4 min-h-[44px] rounded-md bg-slate-800 border border-slate-700 text-white hover:bg-slate-700 transition font-semibold text-sm flex items-center justify-center">
                                    Calendar
                                </a>
                            @else
                                <a href="{{ route('runner.strava.connect') }}" class="flex-1 px-4 min-h-[44px] rounded-md bg-orange-600 text-white font-semibold text-sm hover:bg-orange-500 transition flex items-center justify-center">
                                    Hubungkan Strava
                                </a>
                                <a href="{{ route('runner.integrations.index') }}" class="px-4 min-h-[44px] rounded-md bg-slate-800 border border-slate-700 text-white hover:bg-slate-700 transition font-semibold text-sm flex items-center justify-center">
                                    {{ !empty($garminConnected) ? 'Garmin Aktif' : 'Sync Garmin' }}
                                </a>
                                <a href="{{ route('runner.calendar') }}" class="px-4 min-h-[44px] rounded-md bg-slate-800 border border-slate-700 text-white hover:bg-slate-700 transition font-semibold text-sm flex items-center justify-center">
                                    Calendar
                                </a>
                            @endif
                        </div>

                        <div x-show="result" x-cloak class="mt-4 bg-slate-950 border border-slate-800 rounded-md p-3.5 text-slate-200">
                            <div class="text-xs text-slate-400">Hasil Sync</div>
                            <div class="text-sm font-semibold">Imported <span x-text="result?.imported ?? 0"></span> activities &middot; Linked <span x-text="result?.linked_sessions ?? 0"></span> sessions</div>
                        </div>
                        <div x-show="error" x-cloak class="mt-4 bg-red-950 border border-red-800 rounded-md p-3.5 text-red-200">
                            <div class="text-sm font-semibold" x-text="error"></div>
                        </div>

                        @if(isset($recentStravaActivities) && count($recentStravaActivities) > 0)
                            <div class="mt-5 border-t border-slate-800 pt-4">
                                <div class="text-xs font-semibold text-slate-400 mb-3">Aktivitas Strava Terbaru</div>
                                <div class="space-y-2">
                                    @foreach($recentStravaActivities as $act)
                                        <div onclick="window.dispatchEvent(new CustomEvent('open-strava-detail', {detail: {id: '{{ $act->strava_activity_id }}', name: {{ Js::from($act->name) }}, date: '{{ $act->start_date ? $act->start_date->format('Y-m-d') : '' }}'}}))" class="bg-slate-950 border border-slate-800 rounded-md p-3 flex items-center justify-between cursor-pointer hover:border-slate-700 transition">
                                            <div class="min-w-0 pr-3">
                                                <div class="text-sm font-semibold text-white truncate">{{ $act->name }}</div>
                                                <div class="text-xs text-slate-400 font-mono mt-0.5">
                                                    {{ $act->start_date->format('D, d M H:i') }}
                                                    @if($act->distance_km > 0) &middot; {{ $act->distance_km }} km @endif
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <div class="text-xs font-mono text-slate-200">{{ $act->formatted_duration }}</div>
                                                @if($act->pace_min_km !== '-') <div class="text-xs font-mono text-slate-400">{{ $act->pace_min_km }} /km</div> @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </details>
            </div>
        </div>
    </div>

    <!-- Konfirmasi Memulai Program Lari Modal -->
    <div x-show="openGenerateModal" 
         x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/75"
         @keydown.escape.window="openGenerateModal = false">
        
        <div class="relative w-full max-w-xl bg-rl-surface border border-rl-border rounded-lg shadow-xl overflow-hidden p-5 sm:p-6 text-rl-text"
             @click.outside="openGenerateModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <!-- Close Button -->
            <button type="button" @click="openGenerateModal = false" class="absolute top-4 right-4 w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text flex items-center justify-center text-xs transition z-20" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>

            <!-- Header -->
            <div class="mb-5 pr-8">
                <span class="inline-block text-[10px] font-mono font-bold text-rl-accent uppercase tracking-wider mb-1">Mulai Latihan</span>
                <h3 class="text-lg font-bold text-rl-text font-display tracking-tight">Belum Ada Program Aktif</h3>
                <p class="text-xs text-rl-secondary mt-1 leading-relaxed">
                    Kalender latihan Anda masih kosong. Silakan pilih program dari coach profesional pilihan RuangLari atau buat program latihan mandiri berbasis VDOT.
                </p>
            </div>

            <!-- 2 Options Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-5">
                <!-- Opsi 1: Beli Program dari Coach -->
                <div class="p-4 rounded-lg bg-rl-surface-2 border border-rl-border hover:border-rl-border-strong transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="px-2 py-0.5 rounded bg-rl-surface border border-rl-border text-rl-secondary text-[10px] font-mono font-semibold uppercase">Opsi 1</span>
                            <span class="text-[11px] text-rl-muted font-medium">Pelatih Berlisensi</span>
                        </div>
                        <h4 class="text-sm font-bold text-rl-text mb-1.5">Program dari Coach</h4>
                        <p class="text-xs text-rl-muted leading-relaxed mb-3">
                            Pilih program latihan terstruktur yang dirancang langsung oleh pelatih lari profesional untuk target 5K, 10K, HM, hingga FM.
                        </p>
                        <div class="space-y-1.5 pt-2 border-t border-rl-border text-[11px] text-rl-secondary mb-4">
                            <div class="flex items-center gap-1.5">
                                <span class="text-rl-accent font-bold">✓</span>
                                <span>Periodisasi latihan teruji &amp; terarah</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-rl-accent font-bold">✓</span>
                                <span>Target pace &amp; evaluasi beban terukur</span>
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('programs.index') }}" class="w-full py-2.5 px-3 rounded-md bg-rl-surface hover:border-rl-accent text-rl-text font-semibold text-xs text-center border border-rl-border transition block no-underline">
                        Lihat Program Coach
                    </a>
                </div>

                <!-- Opsi 2: Generate Sendiri -->
                <div class="p-4 rounded-lg bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="px-2 py-0.5 rounded bg-rl-surface text-rl-accent text-[10px] font-mono font-bold uppercase border border-rl-border">Opsi 2</span>
                            <span class="text-[11px] text-rl-accent font-semibold">Instan &amp; Mandiri</span>
                        </div>
                        <h4 class="text-sm font-bold text-rl-text mb-1.5">Generate Program Sendiri</h4>
                        <p class="text-xs text-rl-muted leading-relaxed mb-3">
                            Buat program latihan otomatis berbasis Jack Daniels' VDOT Formula yang disesuaikan dengan rekor waktu lari (PB) Anda.
                        </p>
                        <div class="space-y-1.5 pt-2 border-t border-rl-border text-[11px] text-rl-secondary mb-4">
                            <div class="flex items-center gap-1.5">
                                <span class="text-rl-accent font-bold">✓</span>
                                <span>Perhitungan VDOT presisi &amp; instan</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span class="text-rl-accent font-bold">✓</span>
                                <span>Sesuai target lomba &amp; hari latihan</span>
                            </div>
                        </div>
                    </div>
                    <a href="{{ url('/buat-program-lari') }}" class="w-full py-2.5 px-3 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-bold text-xs text-center transition block no-underline shadow-sm">
                        Generate Program Sendiri
                    </a>
                </div>
            </div>

            <!-- Footer Action -->
            <div class="pt-3 border-t border-rl-border flex items-center justify-between">
                <span class="text-[11px] text-rl-muted">Anda dapat mengubah atau menambah program kapan saja.</span>
                <button type="button" @click="openGenerateModal = false" class="text-xs text-rl-muted hover:text-rl-text transition font-medium">
                    Nanti Saja
                </button>
            </div>
        </div>
    </div>

    <!-- Required Phone Number Update Modal -->
    <div x-show="showPhoneModal" 
         x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/75">
        
        <div class="relative w-full max-w-md bg-rl-surface border border-rl-border rounded-lg shadow-xl overflow-hidden p-6 text-rl-text"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="flex items-start gap-3.5 mb-4">
                <div class="w-11 h-11 rounded-lg bg-rl-surface-2 border border-rl-border text-rl-accent flex items-center justify-center shrink-0">
                    <i class="fas fa-mobile-alt text-lg"></i>
                </div>
                <div>
                    <span class="inline-block text-[11px] font-mono font-semibold text-rl-accent uppercase tracking-wider">Verifikasi Akun</span>
                    <h3 class="text-base sm:text-lg font-bold text-rl-text font-display tracking-tight mt-0.5">Nomor Handphone Wajib Diisi</h3>
                </div>
            </div>

            <p class="text-xs text-rl-secondary leading-relaxed mb-5">
                Demi keamanan akun dan kelancaran pendaftaran event, coaching, serta transaksi di RuangLari, silakan masukkan nomor handphone aktif Anda.
            </p>

            <form @submit.prevent="submitPhoneNumber()">
                <div class="mb-5">
                    <label class="block text-xs font-semibold text-rl-secondary mb-2">Nomor Handphone (WhatsApp)</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-rl-muted">
                            <i class="fas fa-phone text-xs"></i>
                        </span>
                        <input type="tel" 
                               x-model="inputPhone" 
                               required
                               placeholder="Contoh: 081234567890" 
                               class="w-full pl-10 pr-4 py-2.5 bg-rl-surface-2 border border-rl-border rounded-md text-rl-text font-medium text-sm focus:outline-none focus:border-rl-accent transition"
                               pattern="[0-9+ ]{8,20}">
                    </div>
                    <p class="text-[11px] text-rl-muted mt-1.5">Gunakan format angka saja, minimal 8 digit.</p>
                </div>

                <!-- Actions -->
                <div class="flex flex-col gap-2">
                    <button type="submit" 
                            :disabled="submittingPhone"
                            class="w-full py-3 bg-rl-accent hover:opacity-90 disabled:opacity-50 text-rl-accent-fg font-bold text-xs rounded-md transition text-center tracking-wider uppercase flex items-center justify-center gap-2">
                        <span x-show="!submittingPhone">Simpan &amp; Lanjutkan</span>
                        <span x-show="submittingPhone" class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Menyimpan...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Complete Profile Suggestion Modal -->
    <div x-show="showProfileCompletionModal" 
         x-cloak
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/75"
         @keydown.escape.window="showProfileCompletionModal = false">
        
        <div class="relative w-full max-w-md bg-rl-surface border border-rl-border rounded-lg shadow-xl overflow-hidden p-6 text-rl-text"
             @click.outside="showProfileCompletionModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">
            
            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-lg bg-rl-surface-2 border border-rl-border text-rl-accent flex items-center justify-center shrink-0">
                        <i class="fas fa-user-circle text-xl"></i>
                    </div>
                    <div>
                        <span class="inline-block text-[11px] font-mono font-semibold text-rl-accent uppercase tracking-wider">Profil Pelari</span>
                        <h3 class="text-base sm:text-lg font-bold text-rl-text font-display tracking-tight mt-0.5">Lengkapi Profil Anda</h3>
                    </div>
                </div>
                <button type="button" 
                        @click="showProfileCompletionModal = false; sessionStorage.setItem('dismiss_profile_modal', 'true')"
                        class="text-rl-muted hover:text-rl-text p-1.5 rounded bg-rl-surface-2 border border-rl-border transition"
                        aria-label="Tutup modal">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <p class="text-xs text-rl-secondary leading-relaxed mb-5">
                Lengkapi profil Anda untuk mengaktifkan sinkronisasi kalender latihan, analisis pace rekomendasi AI Coach, dan verifikasi slot race.
            </p>

            <!-- Status List -->
            <div class="space-y-3 mb-6">
                <div class="flex items-center justify-between p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-md bg-rl-surface border border-rl-border flex items-center justify-center text-rl-secondary text-sm shrink-0">
                            <i class="fas fa-camera"></i>
                        </div>
                        <div>
                            <div class="text-xs font-semibold text-rl-text">Foto Profil (Avatar)</div>
                            <div class="text-[11px] text-rl-muted">Identitas akun pelari</div>
                        </div>
                    </div>
                    @if(auth()->user()->avatar)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-[10px] font-bold bg-rl-surface text-rl-accent border border-rl-border">
                            <i class="fas fa-check text-[9px]"></i> Lengkap
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/30">
                            <i class="fas fa-clock text-[9px]"></i> Belum Ada
                        </span>
                    @endif
                </div>
                
                <div class="flex items-center justify-between p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-md bg-rl-surface border border-rl-border flex items-center justify-center text-rl-secondary text-sm shrink-0">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div>
                            <div class="text-xs font-semibold text-rl-text">Nomor Handphone</div>
                            <div class="text-[11px] text-rl-muted">Notifikasi &amp; pendaftaran event</div>
                        </div>
                    </div>
                    @if(auth()->user()->phone)
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-[10px] font-bold bg-rl-surface text-rl-accent border border-rl-border">
                            <i class="fas fa-check text-[9px]"></i> Lengkap
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-[10px] font-bold bg-amber-500/10 text-amber-600 border border-amber-500/30">
                            <i class="fas fa-clock text-[9px]"></i> Belum Ada
                        </span>
                    @endif
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-col gap-2.5">
                <a href="{{ route('profile.show') }}" class="w-full py-3 bg-rl-accent hover:opacity-90 text-rl-accent-fg font-bold text-xs rounded-md transition text-center tracking-wider uppercase shadow-sm">
                    Lengkapi Profil Sekarang
                </a>
                <button type="button" 
                        @click="showProfileCompletionModal = false; sessionStorage.setItem('dismiss_profile_modal', 'true')" 
                        class="w-full py-2.5 bg-rl-surface-2 border border-rl-border text-rl-secondary hover:text-rl-text font-medium text-xs rounded-md transition text-center">
                    Nanti Saja
                </button>
            </div>
        </div>
    </div>

    <!-- Notification Toast -->
    <div x-show="notification" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed top-24 right-4 z-[110] max-w-sm w-full"
         x-cloak>
        <div :class="notification?.type === 'error' ? 'bg-red-950 border-red-500/40 text-red-200' : 'bg-green-950 border-green-500/40 text-green-200'" 
             class="p-4 rounded-xl border backdrop-blur-md shadow-2xl flex items-start gap-3">
            <i :class="notification?.type === 'error' ? 'fas fa-exclamation-circle text-rose-400 text-sm' : 'fas fa-check-circle text-neon text-sm'"></i>
            <div class="flex-1 text-xs font-semibold leading-snug" x-text="notification?.message"></div>
            <button @click="notification = null" class="text-slate-400 hover:text-slate-200">✕</button>
        </div>
    </div>

        <!-- Tab Content Calendar (Vue.js component wrapper) -->
        <div id="tab-content-calendar" class="tab-content mt-6 hidden" x-ignore>
            @include('runner.calendar.html', ['dashboardCalendar' => true])
        </div>

        <!-- Tab Content Calculator (Iframe loader) -->
        <div id="tab-content-calculator" class="tab-content mt-6 hidden" x-ignore>
            <iframe id="calculator-iframe" data-src="/tools/calculator?embed=1" class="w-full min-h-[800px] border-0 bg-transparent" scrolling="no"></iframe>
        </div>

        <!-- Tab Content Marketplace (Purchases History & Wishlist) -->
        <div id="tab-content-marketplace" class="max-w-7xl mx-auto tab-content mt-6 space-y-5 sm:space-y-6 hidden">
            <!-- Marketplace Quick Header -->
            <div class="bg-[#0E1A2D] border border-[#1F2D44] rounded-lg p-3.5 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3.5 shadow-sm overflow-hidden">
                <div class="min-w-0">
                    <div class="text-[10px] sm:text-xs text-[#B8FF00] font-mono font-bold uppercase tracking-wider mb-1">Katalog & Belanja Pelari</div>
                    <h2 class="text-base sm:text-lg md:text-xl font-bold text-white uppercase tracking-tight">RuangLari Marketplace</h2>
                    <p class="text-xs text-slate-400 mt-0.5 leading-relaxed">Perlengkapan lari terkurasi, sepatu, jam GPS, jersey, dan slot race.</p>
                </div>
                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto shrink-0 pt-1 sm:pt-0">
                    <a href="{{ route('marketplace.index') }}" class="btn-marketplace-primary col-span-2 sm:col-span-1 px-3 py-2 rounded-md text-xs whitespace-nowrap" style="background-color: #B8FF00 !important; color: #08111f !important;">
                        Katalog Toko
                    </a>
                    <a href="{{ route('marketplace.seller.products.index') }}" class="btn-marketplace-secondary col-span-1 px-3 py-2 rounded-md text-xs text-center whitespace-nowrap" style="background-color: #111F35 !important; color: #ffffff !important;">
                        My Products
                    </a>
                    <a href="{{ route('marketplace.cart.index') }}" class="btn-marketplace-secondary col-span-1 px-3 py-2 rounded-md text-xs text-center whitespace-nowrap" style="background-color: #111F35 !important; color: #ffffff !important;">
                        Keranjang
                    </a>
                </div>
            </div>

            <!-- Riwayat Pembelian Marketplace -->
            <div class="bg-[#0E1A2D] border border-[#1F2D44] rounded-lg p-3.5 sm:p-5">
                <div class="flex items-center justify-between gap-2 mb-3.5 pb-2.5 border-b border-[#1F2D44]/70">
                    <h3 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">
                        Riwayat Pembelian Barang
                    </h3>
                    <a href="{{ route('marketplace.orders.index') }}" class="text-[11px] sm:text-xs text-[#B8FF00] font-mono hover:underline whitespace-nowrap">
                        Semua Order &rarr;
                    </a>
                </div>

                @if(isset($marketplacePurchases) && $marketplacePurchases->count() > 0)
                    <div class="space-y-3">
                        @foreach($marketplacePurchases as $pur)
                            <div class="bg-[#08111F] border border-[#1F2D44] rounded-md p-3 sm:p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                <div class="min-w-0 w-full sm:w-auto">
                                    <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                        <span class="text-xs font-mono font-bold text-white">{{ $pur->invoice_number }}</span>
                                        <?php
                                            $st = $pur->status;
                                            $stMap = [
                                                'paid' => 'bg-slate-800 text-slate-200 border-slate-700',
                                                'shipped' => 'bg-blue-950 text-blue-300 border-blue-700/50',
                                                'completed' => 'bg-green-950 text-green-300 border-green-700/50',
                                                'cancelled' => 'bg-rose-950 text-rose-300 border-rose-700/50',
                                            ];
                                            $stClass = $stMap[$st] ?? 'bg-amber-950 text-amber-300 border-amber-700/50';
                                        ?>
                                        <span class="px-1.5 py-0.5 border text-[10px] font-bold rounded uppercase font-mono {{ $stClass }}">
                                            {{ strtoupper($st) }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-400 mb-2">
                                        Penjual: <strong class="text-white font-medium">{{ $pur->seller->name ?? 'Seller' }}</strong> • {{ $pur->created_at->translatedFormat('d M Y, H:i') }}
                                    </div>
                                    <div class="space-y-1">
                                        @foreach($pur->items as $it)
                                            <div class="text-[11px] sm:text-xs text-slate-300 flex items-start justify-between gap-2">
                                                <span class="truncate flex-1">• {{ $it->product_title_snapshot }}</span>
                                                <span class="text-slate-400 font-mono text-[11px] shrink-0">x{{ $it->quantity }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="w-full sm:w-auto flex flex-row sm:flex-col items-center sm:items-end justify-between gap-2.5 border-t sm:border-t-0 pt-2.5 sm:pt-0 border-[#1F2D44]/70 shrink-0">
                                    <div class="text-left sm:text-right leading-tight">
                                        <span class="text-[10px] text-slate-400 block uppercase tracking-wider">Total</span>
                                        <span class="text-xs sm:text-sm font-bold text-[#B8FF00] font-mono">
                                            Rp {{ number_format($pur->total_amount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                    <a href="{{ route('marketplace.orders.show', $pur->id) }}" class="btn-marketplace-secondary inline-flex items-center justify-center px-3 py-1.5 rounded-md text-[11px] whitespace-nowrap" style="background-color: #111F35 !important; color: #ffffff !important;">
                                        Detail Order
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-6 text-slate-400 text-xs font-mono">
                        Anda belum memiliki riwayat pembelian barang di marketplace.
                    </div>
                @endif
            </div>

            <!-- Wishlist Produk Pelari -->
            <div class="bg-[#0E1A2D] border border-[#1F2D44] rounded-lg p-3.5 sm:p-5">
                <div class="flex items-center justify-between gap-2 mb-3.5 pb-2.5 border-b border-[#1F2D44]/70">
                    <h3 class="text-xs sm:text-sm font-bold text-white uppercase tracking-wider">
                        Wishlist Produk Saya
                    </h3>
                    <a href="{{ route('marketplace.index') }}" class="text-[11px] sm:text-xs text-[#B8FF00] font-mono hover:underline whitespace-nowrap">
                        Tambah Wishlist &rarr;
                    </a>
                </div>

                @if(isset($wishlistedProducts) && $wishlistedProducts->count() > 0)
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2.5 sm:gap-4">
                        @foreach($wishlistedProducts as $wl)
                            @if($wl->product)
                                <div class="bg-[#08111F] border border-[#1F2D44] rounded-lg p-2.5 sm:p-3 flex flex-col justify-between h-full">
                                    <div>
                                        <a href="{{ route('marketplace.show', $wl->product->slug) }}" class="block aspect-square bg-[#0E1A2D] rounded-md overflow-hidden mb-2">
                                            @if($wl->product->primaryImage)
                                                <img src="{{ asset('storage/' . $wl->product->primaryImage->image_path) }}" alt="{{ $wl->product->title }}" class="w-full h-full object-cover">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-slate-500 text-[11px]">No Image</div>
                                            @endif
                                        </a>
                                        <div class="text-[9.5px] text-[#B8FF00] font-bold uppercase tracking-wider truncate mb-0.5">
                                            {{ $wl->product->brand ? $wl->product->brand->name : 'Gear' }}
                                        </div>
                                        <h4 class="text-xs font-bold text-white truncate mb-1" title="{{ $wl->product->title }}">
                                            <a href="{{ route('marketplace.show', $wl->product->slug) }}" class="hover:text-[#B8FF00] transition-colors">{{ $wl->product->title }}</a>
                                        </h4>
                                        <div class="text-xs font-bold text-white font-mono mb-2.5">
                                            Rp {{ number_format($wl->product->price, 0, ',', '.') }}
                                        </div>
                                    </div>
                                    <a href="{{ route('marketplace.show', $wl->product->slug) }}" class="btn-marketplace-secondary w-full py-1.5 text-[10px] sm:text-[11px] rounded-md text-center block" style="background-color: #111F35 !important; color: #ffffff !important;">
                                        Lihat Produk
                                    </a>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-6 text-slate-400 text-xs font-mono">
                        Belum ada barang yang disimpan di wishlist Anda.
                    </div>
                @endif
            </div>
        </div>

    <!-- Program Conflict / Replacement Confirmation Modal (Global Shell Level) -->
    <div x-show="showConflictModal" 
         x-cloak
         class="fixed inset-0 z-[160] overflow-y-auto flex items-center justify-center p-4"
         @keydown.escape.window="closeConflictModal()">
        
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-950/80 transition-opacity" 
             @click="closeConflictModal()"></div>

        <!-- Modal Box -->
        <div class="relative w-full max-w-lg bg-slate-900 border border-slate-800 rounded-lg p-5 sm:p-6 shadow-2xl z-10 space-y-4"
             @click.stop>
            
            <!-- Header -->
            <div class="flex items-start justify-between gap-3 border-b border-slate-800 pb-3">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-amber-500/10 border border-amber-500/30 text-amber-400 text-[11px] font-semibold uppercase tracking-wider mb-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        Program Aktif Terdeteksi
                    </div>
                    <h3 class="text-lg font-bold text-white tracking-tight" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                        Konfirmasi Pergantian Program
                    </h3>
                </div>
                <button @click="closeConflictModal()" 
                        class="p-1.5 rounded-md bg-slate-800 text-slate-400 hover:text-white hover:bg-slate-700 transition cursor-pointer"
                        title="Tutup">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Description -->
            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                Anda saat ini sedang memiliki program latihan aktif. Tentukan apakah Anda ingin mengganti program aktif dengan program baru ini, atau tetap menyimpannya di <strong class="text-white">Program Bag</strong>.
            </p>

            <!-- Comparison Cards -->
            <div class="space-y-2.5">
                <!-- Active Program Card -->
                <div class="p-3 rounded-md bg-slate-950 border border-slate-800">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider">Program Aktif Saat Ini</span>
                        <span class="px-1.5 py-0.5 rounded bg-green-500/10 text-green-400 text-[10px] font-semibold">Sedang Berjalan</span>
                    </div>
                    <div class="text-sm font-bold text-white truncate" x-text="conflictData.activeTitle"></div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-400">
                        <span x-show="conflictData.activeCoach">Coach: <span class="text-slate-200" x-text="conflictData.activeCoach"></span></span>
                        <span x-show="conflictData.activePeriod">Periode: <span class="text-slate-200" x-text="conflictData.activePeriod"></span></span>
                    </div>
                </div>

                <!-- New Program Card -->
                <div class="p-3 rounded-md bg-slate-950 border border-slate-800">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="text-[10px] font-bold text-neon uppercase tracking-wider">Program Baru</span>
                        <span class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-semibold">Dari Program Bag</span>
                    </div>
                    <div class="text-sm font-bold text-white truncate" x-text="conflictData.newTitle"></div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-400">
                        <span x-show="conflictData.newCoach">Coach: <span class="text-slate-200" x-text="conflictData.newCoach"></span></span>
                        <span x-show="conflictData.newDuration">Durasi: <span class="text-slate-200" x-text="conflictData.newDuration + ' Minggu'"></span></span>
                    </div>
                </div>
            </div>

            <!-- Start Date Selector for New Program -->
            <div class="p-3 rounded-md bg-slate-950 border border-slate-800">
                <label class="block text-xs font-semibold text-slate-300 mb-1.5">
                    Tanggal Mulai Program Baru:
                </label>
                <input type="date" 
                       x-model="conflictStartDate" 
                       class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-700 text-white text-xs focus:outline-none focus:border-slate-500 font-mono">
                <p class="text-[11px] text-slate-400 mt-1">
                    Jadwal latihan program baru akan disusun mulai tanggal ini.
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="space-y-2 pt-2 border-t border-rl-border">
                <!-- Option 1: Replace Active Program -->
                <button type="button"
                        @click="executeConflictAction('replace')"
                        :disabled="conflictLoading"
                        class="w-full py-2.5 px-4 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                    <span x-show="!conflictLoading">Ganti Program Aktif (Replace)</span>
                    <span x-show="conflictLoading">Memproses Pergantian...</span>
                </button>
                <p class="text-[11px] text-rl-muted text-center -mt-1 mb-2">
                    Program aktif saat ini akan disimpan kembali ke Program Bag dan digantikan dengan program baru.
                </p>

                <!-- Option 2: Keep in Bag -->
                <button type="button"
                        @click="executeConflictAction('keep_bag')"
                        :disabled="conflictLoading"
                        class="w-full py-2.5 px-4 rounded-md bg-rl-surface-2 hover:text-rl-text text-rl-secondary font-semibold text-xs transition border border-rl-border cursor-pointer disabled:opacity-50">
                    Simpan Dulu dalam Program Bag
                </button>
                <p class="text-[11px] text-slate-400 text-center -mt-1">
                    Program aktif Anda tetap berjalan saat ini. Program baru tetap tersimpan di Program Bag untuk diaktifkan nanti.
                </p>
            </div>

        </div>
    </div>

        <!-- MODAL SUBSCRIBE WHATSAPP PROGRAM (RP 20.000 / BULAN) -->
        <div id="wa-subscribe-modal"
             x-show="showWaSubscribeModal" 
             style="display: none;"
             class="fixed inset-0 z-[200] overflow-y-auto flex items-center justify-center p-4"
             @keydown.escape.window="closeWaSubscribeModal()">
            
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-black/75 transition-opacity" 
                 onclick="window.closeWaSubscribeModal();"
                 @click="closeWaSubscribeModal()"></div>

            <!-- Modal Box -->
            <div class="relative z-10 bg-rl-surface border border-rl-border rounded-lg max-w-md w-full p-6 shadow-xl space-y-5 text-rl-text"
                 onclick="event.stopPropagation();"
                 @click.stop>
                
                <div class="flex items-start justify-between gap-3 border-b border-rl-border pb-4">
                    <div>
                        <div class="text-[11px] font-mono text-rl-accent uppercase tracking-widest font-semibold">Notifikasi Harian</div>
                        <h3 class="text-lg font-bold text-rl-text font-display">Pengingat Program WhatsApp</h3>
                    </div>
                    <button type="button" 
                            onclick="window.closeWaSubscribeModal();"
                            @click="closeWaSubscribeModal()" 
                            class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text flex items-center justify-center transition-colors cursor-pointer"
                            aria-label="Tutup Modal">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                <div class="space-y-3.5 text-xs text-rl-secondary">
                    <p class="leading-relaxed">
                        Dapatkan jadwal latihan, target pace personal, dan instruksi menu latihan harian yang dikirim otomatis langsung ke WhatsApp Anda setiap malam H-1 sebelum sesi lari.
                    </p>

                    <div class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-rl-muted">Biaya Langganan</span>
                            <span class="font-bold font-mono text-rl-text text-sm">Rp 20.000 <span class="text-[11px] text-rl-muted font-normal">/ 30 hari</span></span>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-2 border-t border-rl-border">
                            <span class="text-rl-muted">Nomor WhatsApp</span>
                            <span class="font-mono text-rl-text">{{ auth()->user()->phone ?? 'Belum Diisi' }}</span>
                        </div>
                    </div>

                    @if(empty(auth()->user()->phone))
                        <div class="p-3 rounded-md bg-amber-500/10 border border-amber-500/30 text-amber-600 text-[11px]">
                            Nomor telepon Anda belum terdaftar. Silakan lengkapi nomor WhatsApp terlebih dahulu agar pesan dapat dikirim.
                        </div>
                    @endif
                </div>

                <div class="space-y-2 pt-2 border-t border-rl-border">
                    <button type="button"
                            id="btn-wa-checkout-submit"
                            onclick="window.startWaCheckoutStandalone();"
                            @click="startWaCheckout"
                            :disabled="waCheckoutLoading"
                            class="w-full py-2.5 px-4 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                        <span id="btn-wa-checkout-text" x-show="!waCheckoutLoading">Bayar &amp; Aktifkan Sekarang (Rp 20.000)</span>
                        <span id="btn-wa-checkout-loading" x-show="waCheckoutLoading" class="hidden">Menghubungkan Gateway...</span>
                    </button>
                    
                    <button type="button"
                            onclick="window.closeWaSubscribeModal();"
                            @click="closeWaSubscribeModal()"
                            class="w-full py-2 px-4 rounded-md bg-rl-surface-2 hover:text-rl-text text-rl-secondary text-xs transition border border-rl-border cursor-pointer">
                        Nanti Saja
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL RIWAYAT TRANSAKSI LANGGANAN WA -->
        <div id="wa-history-modal"
             x-show="showWaHistoryModal" 
             style="display: none;"
             class="fixed inset-0 z-[200] overflow-y-auto flex items-center justify-center p-4"
             @keydown.escape.window="closeWaHistoryModal()">
            
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-black/75 transition-opacity" 
                 onclick="window.closeWaHistoryModal();"
                 @click="closeWaHistoryModal()"></div>

            <!-- Modal Box -->
            <div class="relative z-10 bg-rl-surface border border-rl-border rounded-lg max-w-xl w-full p-6 shadow-xl space-y-4 text-rl-text"
                 onclick="event.stopPropagation();"
                 @click.stop>
                
                <div class="flex items-start justify-between gap-3 border-b border-rl-border pb-3">
                    <div>
                        <div class="text-[11px] font-mono text-rl-accent uppercase tracking-widest font-semibold">Riwayat Transaksi</div>
                        <h3 class="text-base font-bold text-rl-text font-display">Langganan Notifikasi WhatsApp</h3>
                    </div>
                    <button type="button" 
                            onclick="window.closeWaHistoryModal();"
                            @click="closeWaHistoryModal()" 
                            class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text flex items-center justify-center transition-colors cursor-pointer"
                            aria-label="Tutup Modal">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>

                <!-- Current Status Card -->
                <div class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[11px] text-rl-muted">Status Saat Ini</div>
                        <div class="text-xs font-bold text-rl-text mt-0.5">
                            @if(auth()->user()->is_wa_whitelisted)
                                <span class="text-amber-600">Akses Penuh VIP (Diberikan oleh Admin)</span>
                            @elseif(auth()->user()->hasActiveWaSubscription())
                                <span class="text-rl-accent">Aktif hingga {{ auth()->user()->wa_subscription_expires_at?->translatedFormat('d M Y') ?? '-' }}</span>
                            @else
                                <span class="text-rl-muted">Belum Berlangganan / Expired</span>
                            @endif
                        </div>
                    </div>
                    @if(!auth()->user()->is_wa_whitelisted)
                        <button type="button" 
                                onclick="window.closeWaHistoryModal(); window.openWaSubscribeModal();"
                                @click="closeWaHistoryModal(); openWaSubscribeModal();" 
                                class="px-3 py-1.5 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-bold text-xs transition cursor-pointer shrink-0">
                            Perpanjang (+30 Hari)
                        </button>
                    @endif
                </div>

                <!-- History Table -->
                <div class="border border-slate-800 rounded-md overflow-hidden max-h-60 overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-950/70 text-slate-400 border-b border-slate-800 text-[10px] uppercase font-mono">
                            <tr>
                                <th class="px-3.5 py-2.5">Order ID</th>
                                <th class="px-3.5 py-2.5">Nominal</th>
                                <th class="px-3.5 py-2.5">Status</th>
                                <th class="px-3.5 py-2.5">Masa Berlaku</th>
                            </tr>
                        </thead>
                        <tbody id="wa-history-tbody-fallback" class="divide-y divide-slate-800 text-slate-300">
                            <template x-if="waHistoryLoading">
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-400">
                                        Memuat riwayat transaksi...
                                    </td>
                                </tr>
                            </template>
                            <template x-if="!waHistoryLoading && waSubscriptions.length === 0">
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-slate-500">
                                        Belum ada riwayat transaksi langganan WhatsApp.
                                    </td>
                                </tr>
                            </template>
                            <template x-for="item in waSubscriptions" :key="item.id">
                                <tr class="hover:bg-slate-800/40 transition">
                                    <td class="px-3.5 py-2.5 font-mono text-[11px] text-white" x-text="item.order_id"></td>
                                    <td class="px-3.5 py-2.5 font-mono text-white font-semibold" x-text="item.amount_formatted"></td>
                                    <td class="px-3.5 py-2.5">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold"
                                              :class="item.status === 'paid' ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-slate-800 text-slate-400'"
                                              x-text="item.status === 'paid' ? 'Lunas' : item.status"></span>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-[11px] text-slate-400" x-text="item.subscribed_until || '-'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="pt-2 text-right">
                    <button type="button"
                            onclick="window.closeWaHistoryModal();"
                            @click="closeWaHistoryModal()"
                            class="px-4 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs transition border border-slate-700 cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

    </div> <!-- closes max-w-7xl mx-auto -->

    <!-- MOBILE BOTTOM NAVIGATION BAR -->
    <nav id="runner-mobile-bottom-nav" aria-label="Navigasi Dashboard Pelari" class="runner-bottom-nav md:hidden fixed bottom-0 inset-x-0 z-40 bg-slate-950 border-t border-slate-800 px-2 pt-1.5">
        <div class="grid grid-cols-4 gap-1 max-w-md mx-auto">
            <button type="button" onclick="switchTab('overview', true)" id="mobile-tab-btn-overview" class="mobile-tab-btn active flex flex-col items-center justify-center min-h-[48px] rounded-md px-1 text-xs font-semibold cursor-pointer">
                <i class="fas fa-home text-sm mb-0.5"></i>
                <span>Ringkasan</span>
            </button>
            <button type="button" onclick="switchTab('calendar', true)" id="mobile-tab-btn-calendar" class="mobile-tab-btn flex flex-col items-center justify-center min-h-[48px] rounded-md px-1 text-xs font-semibold cursor-pointer">
                <i class="fas fa-calendar-alt text-sm mb-0.5"></i>
                <span>Kalender</span>
            </button>
            <button type="button" onclick="switchTab('calculator', true)" id="mobile-tab-btn-calculator" class="mobile-tab-btn flex flex-col items-center justify-center min-h-[48px] rounded-md px-1 text-xs font-semibold cursor-pointer">
                <i class="fas fa-calculator text-sm mb-0.5"></i>
                <span>Kalkulator</span>
            </button>
            <button type="button" onclick="switchTab('marketplace', true)" id="mobile-tab-btn-marketplace" class="mobile-tab-btn flex flex-col items-center justify-center min-h-[48px] rounded-md px-1 text-xs font-semibold cursor-pointer">
                <i class="fas fa-compass text-sm mb-0.5"></i>
                <span>Marketplace</span>
            </button>
        </div>
    </nav>
</div> <!-- closes wrapper -->
@push('scripts')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
    (function () {
        function pad2(n) {
            return String(n).padStart(2, '0');
        }

        function updateDateTime() {
            var now = new Date();
            var dateEl = document.getElementById('runner-dashboard-date');
            var timeEl = document.getElementById('runner-dashboard-time');
            if (dateEl) {
                try {
                    dateEl.textContent = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'short' }).format(now);
                } catch (e) {
                    dateEl.textContent = now.toDateString();
                }
            }
            if (timeEl) {
                timeEl.textContent = pad2(now.getHours()) + ':' + pad2(now.getMinutes());
            }
        }

        updateDateTime();
        setInterval(updateDateTime, 30000);
    })();

    // Standalone fallback functions for WA subscription
    window.startWaCheckoutStandalone = async function() {
        var shell = document.getElementById('runner-dashboard-shell');
        if (shell && shell.__x && shell.__x.$data && typeof shell.__x.$data.startWaCheckout === 'function') {
            return await shell.__x.$data.startWaCheckout();
        }
        var btn = document.getElementById('btn-wa-checkout-submit');
        var btnText = document.getElementById('btn-wa-checkout-text');
        var btnLoading = document.getElementById('btn-wa-checkout-loading');
        if (btn) btn.disabled = true;
        if (btnText) btnText.classList.add('hidden');
        if (btnLoading) btnLoading.classList.remove('hidden');

        try {
            const res = await fetch('{{ route("runner.wa-subscription.checkout") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({})
            });
            const data = await res.json();
            if (!data.ok) {
                alert(data.message || 'Gagal memulai transaksi.');
                return;
            }
            if (data.testing) {
                alert(data.message || 'Langganan WhatsApp berhasil diaktifkan!');
                window.location.reload();
                return;
            }
            if (data.snap_token && typeof window.snap !== 'undefined') {
                window.snap.pay(data.snap_token, {
                    onSuccess: function (result) {
                        window.confirmWaPaymentStandalone(data.order_id);
                    },
                    onPending: function (result) {
                        window.confirmWaPaymentStandalone(data.order_id);
                    },
                    onError: function (result) {
                        alert('Pembayaran gagal atau dibatalkan.');
                    },
                    onClose: function () {
                        window.confirmWaPaymentStandalone(data.order_id);
                    }
                });
            } else if (!data.snap_token) {
                alert('Token pembayaran tidak valid.');
            } else {
                alert('Modul pembayaran Midtrans belum termuat. Silakan refresh halaman.');
            }
        } catch (e) {
            console.error('WA Checkout error:', e);
            alert('Terjadi kesalahan saat memproses checkout.');
        } finally {
            if (btn) btn.disabled = false;
            if (btnText) btnText.classList.remove('hidden');
            if (btnLoading) btnLoading.classList.add('hidden');
        }
    };

    window.confirmWaPaymentStandalone = async function(orderId) {
        if (!orderId) return;
        try {
            const res = await fetch('{{ route("runner.wa-subscription.confirm") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ order_id: orderId })
            });
            const data = await res.json();
            if (data.ok && data.status === 'paid') {
                alert(data.message || 'Langganan WhatsApp aktif!');
                window.location.reload();
            } else if (data.ok) {
                alert(data.message || 'Menunggu konfirmasi pembayaran.');
                window.location.reload();
            }
        } catch (e) {
            console.error('Confirmation check error:', e);
        }
    };

    window.fallbackLoadWaHistory = async function() {
        var tbody = document.getElementById('wa-history-tbody-fallback');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">Memuat riwayat transaksi...</td></tr>';
        try {
            const res = await fetch('{{ route("runner.wa-subscription.history") }}', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data.ok && data.subscriptions && data.subscriptions.length > 0) {
                tbody.innerHTML = data.subscriptions.map(function(item) {
                    var badge = item.status === 'paid' 
                        ? '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-green-500/10 text-green-400 border border-green-500/20">Lunas</span>'
                        : '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-400">' + (item.status || '-') + '</span>';
                    return '<tr class="hover:bg-slate-800/40 transition">' +
                        '<td class="px-3.5 py-2.5 font-mono text-[11px] text-white">' + (item.order_id || '-') + '</td>' +
                        '<td class="px-3.5 py-2.5 font-mono text-white font-semibold">' + (item.amount_formatted || 'Rp 20.000') + '</td>' +
                        '<td class="px-3.5 py-2.5">' + badge + '</td>' +
                        '<td class="px-3.5 py-2.5 text-[11px] text-slate-400">' + (item.subscribed_until || '-') + '</td>' +
                        '</tr>';
                }).join('');
            } else {
                tbody.innerHTML = '<tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat transaksi langganan WhatsApp.</td></tr>';
            }
        } catch(e) {
            tbody.innerHTML = '<tr><td colspan="4" class="px-4 py-6 text-center text-red-400">Gagal memuat riwayat.</td></tr>';
        }
    };

    window._toggleReceiveWa = async function() {
        var shell = document.getElementById('runner-dashboard-shell');
        if (shell && shell.__x && shell.__x.$data && typeof shell.__x.$data.toggleReceiveWa === 'function') {
            return await shell.__x.$data.toggleReceiveWa();
        }
        if (!window._hasWaSub) {
            window.openWaSubscribeModal();
            return;
        }
        try {
            const response = await fetch('{{ route("runner.profile.toggle-wa") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ is_receive_wa: !window._isReceiveWa })
            });
            const data = await response.json();
            if (data.success) {
                window._isReceiveWa = data.is_receive_wa;
                window.location.reload();
            } else if (data.require_subscription) {
                window._hasWaSub = false;
                window.openWaSubscribeModal();
            } else {
                alert(data.message || 'Gagal mengubah pengaturan.');
            }
        } catch (e) {
            alert('Terjadi kesalahan koneksi.');
        }
    };

    // Delegated click listener as fail-safe backup for button clicks
    document.addEventListener('click', function(e) {
        var btnSub = e.target.closest('#btn-aktifkan-wa-desktop, #btn-aktifkan-wa-mobile, [data-open-wa-modal]');
        if (btnSub) {
            e.preventDefault();
            e.stopPropagation();
            window.openWaSubscribeModal();
        }
        var btnHist = e.target.closest('#btn-riwayat-wa-desktop, #btn-riwayat-wa-mobile, [data-open-wa-history]');
        if (btnHist) {
            e.preventDefault();
            e.stopPropagation();
            window.openWaHistoryModal();
        }
    });

    function dashboardComponent() {
        return {
            openGenerateModal: {{ ($activeEnrollments->count() ?? 0) <= 0 ? 'true' : 'false' }},
            showPhoneModal: {{ empty(auth()->user()->phone) ? 'true' : 'false' }},
            showProfileCompletionModal: {{ (empty(auth()->user()->avatar) && !empty(auth()->user()->phone)) ? 'true' : 'false' }},
            inputPhone: '{{ auth()->user()->phone ?? "" }}',
            submittingPhone: false,
            step: 1,
            loading: false,
            saving: false,
            notification: null,
            isReceiveWa: {{ auth()->user()->is_receive_wa ? 'true' : 'false' }},
            hasWaSubscription: {{ auth()->user()->hasActiveWaSubscription() ? 'true' : 'false' }},
            isWaWhitelisted: {{ auth()->user()->is_wa_whitelisted ? 'true' : 'false' }},
            waExpiresAt: {{ auth()->user()->wa_subscription_expires_at ? Js::from(auth()->user()->wa_subscription_expires_at->translatedFormat('d M Y')) : 'null' }},
            showWaSubscribeModal: false,
            showWaHistoryModal: false,
            waCheckoutLoading: false,
            waHistoryLoading: false,
            waSubscriptions: [],

            // Conflict / Replace Program Modal State
            conflictData: {
                activeEnrollmentId: {{ $activeEnrollments->first()?->id ?? 'null' }},
                activeTitle: {{ Js::from($activeEnrollments->first()?->program?->title ?? 'Program Aktif') }},
                activeCoach: {{ Js::from($activeEnrollments->first()?->program?->coach?->name ?? 'Coach') }},
                activePeriod: {{ Js::from(($activeEnrollments->first()?->start_date ? \Carbon\Carbon::parse($activeEnrollments->first()->start_date)->format('d M Y') : '') . ($activeEnrollments->first()?->end_date ? ' s/d ' . \Carbon\Carbon::parse($activeEnrollments->first()->end_date)->format('d M Y') : '')) }},
                newEnrollmentId: {{ $pendingProgramToActivate?->id ?? ($programBag->first()?->id ?? 'null') }},
                newTitle: {{ Js::from($pendingProgramToActivate?->program?->title ?? ($programBag->first()?->program?->title ?? '')) }},
                newCoach: {{ Js::from($pendingProgramToActivate?->program?->coach?->name ?? ($programBag->first()?->program?->coach?->name ?? '')) }},
                newDuration: {{ (int) ($pendingProgramToActivate?->program?->duration_weeks ?? ($programBag->first()?->program?->duration_weeks ?? 12)) }},
            },
            showConflictModal: {{ $shouldShowConflictModal ? 'true' : 'false' }},
            conflictStartDate: new Date().toISOString().slice(0, 10),
            conflictLoading: false,

            card_pb_distance: '5k',
            card_pb_hours: '',
            card_pb_minutes: '',
            card_pb_seconds: '',
            card_pb_balke: '',
            card_pb_loading: false,
            pbs: {
                '5k': '{{ auth()->user()->pb_5k ?? "" }}',
                '10k': '{{ auth()->user()->pb_10k ?? "" }}',
                '21k': '{{ auth()->user()->pb_hm ?? "" }}',
                '42k': '{{ auth()->user()->pb_fm ?? "" }}',
                'balke': '{{ auth()->user()->pb_balke ?? "" }}'
            },

            onCardPbDistanceChange() {
                const dist = this.card_pb_distance;
                const value = this.pbs[dist] || '';
                if (dist === 'balke') {
                    this.card_pb_balke = value;
                } else {
                    if (value && value.includes(':')) {
                        const parts = value.split(':');
                        this.card_pb_hours = parts[0] || '';
                        this.card_pb_minutes = parts[1] || '';
                        this.card_pb_seconds = parts[2] || '';
                    } else {
                        this.card_pb_hours = '';
                        this.card_pb_minutes = '';
                        this.card_pb_seconds = '';
                    }
                }
            },

            async toggleReceiveWa() {
                if (!this.hasWaSubscription) {
                    this.openWaSubscribeModal();
                    return;
                }

                try {
                    const response = await fetch('{{ route("runner.profile.toggle-wa") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ is_receive_wa: !this.isReceiveWa })
                    });
                    const data = await response.json();
                    if (data.success) {
                        this.isReceiveWa = data.is_receive_wa;
                        this.showNotification(data.message || 'Pengaturan WhatsApp diperbarui.', 'success');
                    } else if (data.require_subscription) {
                        this.hasWaSubscription = false;
                        this.isReceiveWa = false;
                        this.openWaSubscribeModal();
                    } else {
                        this.showNotification(data.message || 'Gagal mengubah pengaturan.', 'error');
                    }
                } catch (e) {
                    console.error(e);
                    this.showNotification('Terjadi kesalahan koneksi.', 'error');
                }
            },

            init() {
                window._hasWaSub = this.hasWaSubscription;
                window.openWaSubscribeModal = () => {
                    this.openWaSubscribeModal();
                };
                window.openWaHistoryModal = () => {
                    this.openWaHistoryModal();
                };
            },

            openWaSubscribeModal() {
                this.showWaSubscribeModal = true;
            },

            closeWaSubscribeModal() {
                this.showWaSubscribeModal = false;
            },

            openWaHistoryModal() {
                this.showWaHistoryModal = true;
                this.loadWaHistory();
            },

            closeWaHistoryModal() {
                this.showWaHistoryModal = false;
            },

            async loadWaHistory() {
                this.waHistoryLoading = true;
                try {
                    const res = await fetch('{{ route("runner.wa-subscription.history") }}', {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const data = await res.json();
                    if (data.ok) {
                        this.waSubscriptions = data.subscriptions || [];
                        this.hasWaSubscription = data.is_active;
                        this.isWaWhitelisted = data.is_whitelisted;
                        this.waExpiresAt = data.expires_at;
                        this.isReceiveWa = data.is_receive_wa;
                    }
                } catch (e) {
                    console.error('Failed to load WA history:', e);
                } finally {
                    this.waHistoryLoading = false;
                }
            },

            async startWaCheckout() {
                if (this.waCheckoutLoading) return;
                this.waCheckoutLoading = true;

                try {
                    const res = await fetch('{{ route("runner.wa-subscription.checkout") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({})
                    });

                    const data = await res.json();

                    if (!data.ok) {
                        if (data.need_phone) {
                            this.showWaSubscribeModal = false;
                            this.showPhoneModal = true;
                        }
                        this.showNotification(data.message || 'Gagal memulai transaksi.', 'error');
                        return;
                    }

                    // Testing mode: instant completion
                    if (data.testing) {
                        this.hasWaSubscription = true;
                        this.isReceiveWa = true;
                        this.waExpiresAt = data.expires_at;
                        this.showWaSubscribeModal = false;
                        this.showNotification(data.message || 'Langganan WhatsApp berhasil diaktifkan!', 'success');
                        return;
                    }

                    // Snap modal
                    if (data.snap_token && typeof window.snap !== 'undefined') {
                        const self = this;
                        window.snap.pay(data.snap_token, {
                            onSuccess: function (result) {
                                self.confirmWaPayment(data.order_id);
                            },
                            onPending: function (result) {
                                self.confirmWaPayment(data.order_id);
                            },
                            onError: function (result) {
                                self.showNotification('Pembayaran gagal atau dibatalkan.', 'error');
                            },
                            onClose: function () {
                                self.confirmWaPayment(data.order_id);
                            }
                        });
                    } else if (!data.snap_token) {
                        this.showNotification('Token pembayaran tidak valid.', 'error');
                    } else {
                        this.showNotification('Modul pembayaran Midtrans belum termuat. Silakan refresh halaman.', 'error');
                    }
                } catch (e) {
                    console.error('WA Checkout error:', e);
                    this.showNotification('Terjadi kesalahan saat memproses checkout.', 'error');
                } finally {
                    this.waCheckoutLoading = false;
                }
            },

            async confirmWaPayment(orderId) {
                if (!orderId) return;
                try {
                    const res = await fetch('{{ route("runner.wa-subscription.confirm") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ order_id: orderId })
                    });
                    const data = await res.json();
                    if (data.ok && data.status === 'paid') {
                        this.hasWaSubscription = true;
                        this.isReceiveWa = true;
                        this.waExpiresAt = data.expires_at;
                        this.showWaSubscribeModal = false;
                        this.showNotification(data.message || 'Langganan WhatsApp aktif!', 'success');
                    } else if (data.ok) {
                        this.showNotification(data.message || 'Menunggu konfirmasi pembayaran.', 'info');
                    }
                } catch (e) {
                    console.error('Confirmation check error:', e);
                }
            },

            async submitCardPb() {
                this.card_pb_loading = true;
                
                const payload = {};
                if (this.card_pb_distance === 'balke') {
                    if (!this.card_pb_balke || parseInt(this.card_pb_balke) <= 0) {
                        this.showNotification('Harap masukkan jarak balke test yang valid dalam meter!', 'error');
                        this.card_pb_loading = false;
                        return;
                    }
                    payload.pb_balke = parseInt(this.card_pb_balke);
                } else {
                    const h = String(this.card_pb_hours || 0).padStart(2, '0');
                    const m = String(this.card_pb_minutes || 0).padStart(2, '0');
                    const s = String(this.card_pb_seconds || 0).padStart(2, '0');
                    const pb_time = `${h}:${m}:${s}`;
                    
                    if (parseInt(h) === 0 && parseInt(m) === 0 && parseInt(s) === 0) {
                        this.showNotification('Harap isi waktu parameter test/PB!', 'error');
                        this.card_pb_loading = false;
                        return;
                    }

                    if (this.card_pb_distance === '5k') payload.pb_5k = pb_time;
                    if (this.card_pb_distance === '10k') payload.pb_10k = pb_time;
                    if (this.card_pb_distance === '21k') payload.pb_hm = pb_time;
                    if (this.card_pb_distance === '42k') payload.pb_fm = pb_time;
                }

                try {
                    const response = await fetch('{{ route("runner.calendar.update-pb") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });

                    const data = await response.json();
                    
                    if (data.success) {
                        this.showNotification('Personal Best / Parameter Test berhasil diperbarui!', 'success');
                        
                        if (this.card_pb_distance === 'balke') {
                            this.pbs['balke'] = this.card_pb_balke;
                        } else {
                            const h = String(this.card_pb_hours || 0).padStart(2, '0');
                            const m = String(this.card_pb_minutes || 0).padStart(2, '0');
                            const s = String(this.card_pb_seconds || 0).padStart(2, '0');
                            const pb_time = `${h}:${m}:${s}`;
                            this.pbs[this.card_pb_distance] = pb_time;
                        }

                        setTimeout(() => {
                            window.location.reload();
                        }, 1200);
                    } else {
                        this.showNotification(data.message || 'Gagal memperbarui Personal Best.', 'error');
                    }
                } catch (e) {
                    console.error(e);
                    this.showNotification('Terjadi kesalahan sistem saat memperbarui Personal Best.', 'error');
                } finally {
                    this.card_pb_loading = false;
                }
            },
            
            pb_distance: '5k',
            pb_hours: '',
            pb_minutes: '',
            pb_seconds: '',
            
            target_distance: '10k',
            target_date: '',
            
            goal_hours: '',
            goal_minutes: '',
            goal_seconds: '',
            
            weekly_mileage: 30,
            frequency: 4,
            gender: '{{ auth()->user()->gender ?? 'male' }}',
            age: {{ auth()->user()->date_of_birth ? \Carbon\Carbon::parse(auth()->user()->date_of_birth)->age : 25 }},
            runner_level: 'intermediate',
            long_run_day: 'sunday',
            is_tropical: false,
            
            result: null,
            errors: null,

            async submitPhoneNumber() {
                if (!this.inputPhone || this.inputPhone.trim().length < 8) {
                    this.showNotification('Masukkan nomor handphone yang valid (minimal 8 digit)!', 'error');
                    return;
                }
                this.submittingPhone = true;
                try {
                    const response = await fetch('{{ route("profile.update-phone") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            phone: this.inputPhone
                        })
                    });
                    const data = await response.json();
                    if (response.ok && data.success) {
                        this.showNotification(data.message || 'Nomor HP berhasil disimpan!', 'success');
                        this.showPhoneModal = false;
                        @if(empty(auth()->user()->avatar))
                            this.showProfileCompletionModal = true;
                        @endif
                    } else {
                        this.showNotification(data.message || 'Gagal memperbarui nomor HP.', 'error');
                    }
                } catch (e) {
                    console.error(e);
                    this.showNotification('Terjadi kesalahan saat menyimpan nomor HP.', 'error');
                } finally {
                    this.submittingPhone = false;
                }
            },

            showNotification(message, type = 'success') {
                this.notification = { message, type };
                setTimeout(() => {
                    this.notification = null;
                }, 5000);
            },

            openProgramConflictModal(newEnrollmentId, newTitle = '', newCoach = '', newDuration = 12) {
                if (newEnrollmentId) {
                    this.conflictData.newEnrollmentId = newEnrollmentId;
                    try { sessionStorage.removeItem('dismiss_conflict_' + newEnrollmentId); } catch (e) {}
                }
                if (newTitle) this.conflictData.newTitle = newTitle;
                if (newCoach) this.conflictData.newCoach = newCoach;
                if (newDuration) this.conflictData.newDuration = newDuration;
                this.conflictStartDate = new Date().toISOString().slice(0, 10);
                this.showConflictModal = true;
            },

            closeConflictModal() {
                this.showConflictModal = false;
                if (this.conflictData && this.conflictData.newEnrollmentId) {
                    try { sessionStorage.setItem('dismiss_conflict_' + this.conflictData.newEnrollmentId, 'true'); } catch (e) {}
                }
                const url = new URL(window.location);
                if (url.searchParams.has('activate_program')) {
                    url.searchParams.delete('activate_program');
                    window.history.replaceState({}, '', url);
                }
            },

            async executeConflictAction(actionType) {
                if (actionType === 'keep_bag') {
                    this.closeConflictModal();
                    this.showNotification('Program tetap tersimpan di Program Bag. Anda dapat mengaktifkannya kapan saja.', 'success');
                    return;
                }

                if (actionType === 'replace') {
                    if (!this.conflictData.newEnrollmentId) {
                        this.showNotification('ID Program tidak ditemukan.', 'error');
                        return;
                    }
                    if (!this.conflictStartDate) {
                        this.showNotification('Silakan pilih tanggal mulai program.', 'error');
                        return;
                    }

                    this.conflictLoading = true;
                    try {
                        const res = await fetch('{{ route("runner.calendar.apply-program") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                enrollment_id: this.conflictData.newEnrollmentId,
                                start_date: this.conflictStartDate,
                                action: 'replace'
                            })
                        });

                        const data = await res.json();
                        if (data.success) {
                            window.location.href = '{{ route("runner.dashboard", ["tab" => "calendar"]) }}';
                        } else {
                            this.showNotification(data.message || 'Gagal mengganti program aktif.', 'error');
                        }
                    } catch (e) {
                        console.error(e);
                        this.showNotification('Terjadi kesalahan saat memproses pergantian program.', 'error');
                    } finally {
                        this.conflictLoading = false;
                    }
                }
            },

            init() {
                this.onCardPbDistanceChange();
                this.$watch('card_pb_distance', () => this.onCardPbDistanceChange());

                // Auto suggest target time when pb or target distance changes
                this.$watch('pb_hours', () => this.suggestGoalTime());
                this.$watch('pb_minutes', () => this.suggestGoalTime());
                this.$watch('pb_seconds', () => this.suggestGoalTime());
                this.$watch('pb_distance', () => { this.suggestGoalTime(); this.recommendMileage(); });
                this.$watch('target_distance', () => { this.suggestGoalTime(); this.recommendMileage(); });
                this.$watch('runner_level', () => { this.suggestGoalTime(); this.recommendMileage(); });

                // Check profile modal dismissal state in session storage
                if (sessionStorage.getItem('dismiss_profile_modal') === 'true') {
                    this.showProfileCompletionModal = false;
                }

                // Check conflict modal dismissal state in session storage (only if not explicit URL param activate_program)
                const urlParams = new URLSearchParams(window.location.search);
                if (!urlParams.has('activate_program') && this.showConflictModal && this.conflictData && this.conflictData.newEnrollmentId) {
                    if (sessionStorage.getItem('dismiss_conflict_' + this.conflictData.newEnrollmentId) === 'true') {
                        this.showConflictModal = false;
                    }
                }

                // Listen for program conflict modal open requests
                window.addEventListener('open-program-conflict-modal', (e) => {
                    const d = e.detail || {};
                    this.openProgramConflictModal(d.id, d.title, d.coach, d.duration);
                });
            },

            get distanceKm() {
                return {
                    '5k': 5,
                    '10k': 10,
                    '21k': 21.0975,
                    '42k': 42.195
                };
            },

            get distanceMeters() {
                return {
                    '5k': 5000,
                    '10k': 10000,
                    '21k': 21097.5,
                    '42k': 42195,
                    'cooper12': 3200
                };
            },

            getRatioForDistance(distanceKey, vdot) {
                const ratios = {
                    '5k': 0.957,
                    '10k': 0.915,
                    '21k': 0.865,
                    '42k': 0.815,
                    'cooper12': 0.99
                };
                const base = ratios[distanceKey] ?? 0.957;
                return base + (vdot - 50) * 0.0005;
            },

            vvo2FromVDOT(vdot) {
                const a = 0.000104;
                const b = 0.182258;
                const c = -4.6 - vdot;
                return (-b + Math.sqrt(b * b - 4 * a * c)) / (2 * a);
            },

            calculateVDOTFromPerformance(distanceKey, totalSeconds) {
                if (!totalSeconds || totalSeconds < 600) return 0;
                const distMeters = this.distanceMeters[distanceKey];
                if (!distMeters) return 0;
                const velocityMin = (distMeters / totalSeconds) * 60;
                let vdot = 50;
                for (let i = 0; i < 5; i++) {
                    const ratio = Math.max(0.01, this.getRatioForDistance(distanceKey, vdot));
                    const vvo2max = velocityMin / ratio;
                    const newVdot = -4.6 + 0.182258 * vvo2max + 0.000104 * vvo2max * vvo2max;
                    if (Math.abs(newVdot - vdot) < 0.01) {
                        vdot = newVdot;
                        break;
                    }
                    vdot = newVdot;
                }
                return Math.max(10, Math.min(85, Number(vdot.toFixed(4))));
            },

            predictRaceTimeSeconds(vdot, distanceKey) {
                if (!vdot || vdot <= 0) return 0;
                const distMeters = this.distanceMeters[distanceKey];
                if (!distMeters) return 0;
                const vvo2max = this.vvo2FromVDOT(vdot);
                const ratio = this.getRatioForDistance(distanceKey, vdot);
                const velocity = vvo2max * ratio;
                if (!velocity || velocity <= 0) return 0;
                return Math.round((distMeters / velocity) * 60);
            },

            get weeksUntilRace() {
                if (!this.target_date) return 12;
                const target = new Date(this.target_date);
                if (isNaN(target.getTime())) return 12;
                const diffDays = Math.ceil((target.getTime() - Date.now()) / (1000 * 60 * 60 * 24));
                const weeks = Math.ceil(diffDays / 7);
                return Math.min(24, Math.max(8, weeks || 12));
            },

            get current_vdot() {
                const t = (parseInt(this.pb_hours || 0) * 3600) + (parseInt(this.pb_minutes || 0) * 60) + parseInt(this.pb_seconds || 0);
                return this.calculateVDOTFromPerformance(this.pb_distance, t);
            },

            get target_vdot() {
                const t = (parseInt(this.goal_hours || 0) * 3600) + (parseInt(this.goal_minutes || 0) * 60) + parseInt(this.goal_seconds || 0);
                return this.calculateVDOTFromPerformance(this.target_distance, t);
            },

            get recommendedImprovementPercent() {
                const base = {
                    '5k': 0.06,
                    '10k': 0.05,
                    '21k': 0.04,
                    '42k': 0.03,
                    'cooper12': 0.07
                };
                const levelFactor = {
                    'beginner': 0.85,
                    'intermediate': 1,
                    'advanced': 1.1
                };
                const basePct = base[this.target_distance] ?? 0.04;
                const scale = Math.min(1.2, Math.max(0.4, this.weeksUntilRace / 16));
                const pct = basePct * scale * (levelFactor[this.runner_level] ?? 1);
                return Math.min(0.08, Math.max(0.015, pct));
            },

            get recommendedTargetVdot() {
                const cv = this.current_vdot;
                if (!cv || cv <= 0) return 0;
                const target = cv * (1 + this.recommendedImprovementPercent);
                return Math.min(target, cv + 3.0);
            },

            suggestGoalTime() {
                const cv = this.current_vdot;
                if (!cv || cv <= 0) return;
                const targetVdot = this.recommendedTargetVdot;
                const predictedSeconds = this.predictRaceTimeSeconds(targetVdot, this.target_distance);
                if (predictedSeconds > 0) {
                    this.goal_hours = Math.floor(predictedSeconds / 3600);
                    this.goal_minutes = Math.floor((predictedSeconds % 3600) / 60);
                    this.goal_seconds = Math.floor(predictedSeconds % 60);
                }
            },

            get realism() {
                const cv = this.current_vdot;
                const tv = this.target_vdot;
                if (!cv || !tv) return null;
                const diff = tv - cv;
                const diffPercent = diff / cv;
                const rec = this.recommendedImprovementPercent;
                const diffLabel = Math.max(0, diffPercent) * 100;
                const recLabel = rec * 100;

                if (diff < 0) {
                    return { label: 'Mudah', color: 'bg-green-950 border-green-500/40 text-green-400', description: 'Target ini berada di bawah performa terbaik Anda saat ini.' };
                }
                if (diffPercent <= rec * 1.1) {
                    return { label: 'Realistis', color: 'bg-blue-950 border-blue-500/40 text-blue-400', description: `Target setara peningkatan ${diffLabel.toFixed(1)}% dari VDOT. Rentang realistis saat ini ~${recLabel.toFixed(1)}%.` };
                }
                if (diffPercent <= rec * 1.6) {
                    return { label: 'Ambisius', color: 'bg-orange-950 border-orange-500/40 text-orange-400', description: `Peningkatan ${diffLabel.toFixed(1)}% tergolong menantang untuk jarak ini.` };
                }
                return { label: 'Sangat Ambisius', color: 'bg-red-950 border-red-500/40 text-red-400', description: `Peningkatan ${diffLabel.toFixed(1)}% terlalu agresif untuk target ini.` };
            },

            get idealMileage() {
                const map = { '5k': 30, '10k': 45, '21k': 65, '42k': 85, 'cooper12': 20 };
                const levelFactor = {
                    'beginner': 0.9,
                    'intermediate': 1,
                    'advanced': 1.1
                };
                const base = map[this.target_distance] || 30;
                const adjusted = base * (levelFactor[this.runner_level] ?? 1);
                const rounded = Math.round(adjusted / 5) * 5;
                return Math.min(120, Math.max(15, rounded));
            },

            recommendMileage() {
                this.weekly_mileage = this.idealMileage;
            },

            get sessionsByWeek() {
                if (!this.result || !this.result.sessions) return {};
                const totalWeeks = this.result.weeks || 8;
                const freeWeeks = Math.max(1, Math.floor(totalWeeks / 2));
                const freePreviewSessions = this.result.sessions.filter(s => s.week <= freeWeeks);
                
                const weeks = {};
                freePreviewSessions.forEach(s => {
                    if (!weeks[s.week]) weeks[s.week] = [];
                    weeks[s.week].push(s);
                });
                return weeks;
            },

            get freeWeeksCount() {
                if (!this.result) return 0;
                return Math.max(1, Math.floor(this.result.weeks / 2));
            },

            getPaceColor(type) {
                const colors = {
                    'E': 'text-slate-200',
                    'M': 'text-sky-300',
                    'T': 'text-amber-300',
                    'I': 'text-orange-300',
                    'R': 'text-rose-300'
                };
                return colors[type] || 'text-slate-400';
            },

            getPaceLabel(type) {
                const labels = {
                    'E': 'Easy Pace (Aerobic)',
                    'M': 'Marathon Pace',
                    'T': 'Threshold Pace (Tempo)',
                    'I': 'Interval Pace (VO2max)',
                    'R': 'Repetition Pace'
                };
                return labels[type] || type;
            },

            formatPace(minPerKm) {
                if (!minPerKm) return '-';
                const m = Math.floor(minPerKm);
                const s = Math.round((minPerKm - m) * 60);
                return `@ ${m}:${String(s).padStart(2, '0')}/km`;
            },

            getSessionClass(type) {
                const classes = {
                    'rest': 'bg-slate-900/30 border-slate-800/80 text-slate-500',
                    'easy_run': 'bg-slate-900 border-slate-700 text-slate-200',
                    'long_run': 'bg-blue-950/40 border-blue-600/30 text-blue-300',
                    'threshold': 'bg-amber-950/40 border-amber-600/30 text-amber-300',
                    'interval': 'bg-orange-950/40 border-orange-600/30 text-orange-300',
                    'repetition': 'bg-rose-950/40 border-rose-600/30 text-rose-300',
                    'hill': 'bg-rose-950/40 border-rose-600/30 text-rose-300',
                    'hill_repeats': 'bg-rose-950/40 border-rose-600/30 text-rose-300',
                    'marathon': 'bg-cyan-950/40 border-cyan-600/30 text-cyan-300',
                    'tempo': 'bg-amber-950/40 border-amber-600/30 text-amber-300'
                };
                return classes[type] || 'bg-slate-900/30 border-slate-800/80 text-slate-500';
            },

            getSessionIcon(type) {
                const labels = {
                    'rest': 'REST',
                    'easy_run': 'EASY',
                    'long_run': 'LONG',
                    'threshold': 'TEMPO',
                    'interval': 'INTERVAL',
                    'repetition': 'REP',
                    'hill': 'REP',
                    'hill_repeats': 'REP',
                    'marathon': 'RACE',
                    'tempo': 'TEMPO'
                };
                return labels[type] || 'RUN';
            },

            async generateProgram() {
                this.errors = null;
                
                const h = String(this.pb_hours || 0).padStart(2, '0');
                const m = String(this.pb_minutes || 0).padStart(2, '0');
                const s = String(this.pb_seconds || 0).padStart(2, '0');
                const pb_time = `${h}:${m}:${s}`;

                const gh = String(this.goal_hours || 0).padStart(2, '0');
                const gm = String(this.goal_minutes || 0).padStart(2, '0');
                const gs = String(this.goal_seconds || 0).padStart(2, '0');
                const goal_time = `${gh}:${gm}:${gs}`;

                if (parseInt(this.pb_hours || 0) === 0 && parseInt(this.pb_minutes || 0) === 0 && parseInt(this.pb_seconds || 0) === 0) {
                    this.showNotification('Harap isi waktu parameter test/PB!', 'error');
                    return;
                }

                if (parseInt(this.goal_hours || 0) === 0 && parseInt(this.goal_minutes || 0) === 0 && parseInt(this.goal_seconds || 0) === 0) {
                    this.showNotification('Harap isi target waktu lomba!', 'error');
                    return;
                }

                if (!this.target_date) {
                    this.showNotification('Harap lengkapi target tanggal lomba!', 'error');
                    return;
                }

                this.loading = true;
                try {
                    const response = await fetch('{{ route("generator.generate") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            pb_distance: this.pb_distance,
                            pb_time: pb_time,
                            target_distance: this.target_distance,
                            target_date: this.target_date,
                            goal_time: goal_time,
                            weekly_mileage: this.weekly_mileage,
                            frequency: this.frequency,
                            gender: this.gender,
                            age: this.age,
                            runner_level: this.runner_level,
                            long_run_day: this.long_run_day,
                            is_tropical: this.is_tropical
                        })
                    });

                    const data = await response.json();
                    
                    if (data.success) {
                        this.result = data.data;
                        this.step = 2;
                    } else {
                        this.errors = data.errors;
                        this.showNotification(data.message || 'Gagal memproses data. Silakan cek input Anda.', 'error');
                    }
                } catch (e) {
                    console.error(e);
                    this.showNotification('Terjadi kesalahan sistem.', 'error');
                } finally {
                    this.loading = false;
                }
            },

            async saveAndOpenCalendar() {
                this.saving = true;
                
                const h = String(this.pb_hours || 0).padStart(2, '0');
                const m = String(this.pb_minutes || 0).padStart(2, '0');
                const s = String(this.pb_seconds || 0).padStart(2, '0');
                const pb_time = `${h}:${m}:${s}`;

                const gh = String(this.goal_hours || 0).padStart(2, '0');
                const gm = String(this.goal_minutes || 0).padStart(2, '0');
                const gs = String(this.goal_seconds || 0).padStart(2, '0');
                const goal_time = `${gh}:${gm}:${gs}`;

                const formPayload = {
                    pb_distance: this.pb_distance,
                    pb_time: pb_time,
                    target_distance: this.target_distance,
                    target_date: this.target_date,
                    goal_time: goal_time,
                    weekly_mileage: this.weekly_mileage,
                    frequency: this.frequency,
                    gender: this.gender,
                    age: this.age,
                    runner_level: this.runner_level,
                    long_run_day: this.long_run_day,
                    is_tropical: this.is_tropical
                };

                try {
                    const response = await fetch('{{ route("generator.save") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            form: formPayload,
                            result: this.result
                        })
                    });

                    const data = await response.json();
                    if (data.success) {
                        this.showNotification('Program berhasil disimpan! Memuat ulang halaman...', 'success');
                        setTimeout(() => {
                            window.location.reload();
                        }, 1500);
                    } else {
                        this.showNotification(data.message || 'Gagal menyimpan program.', 'error');
                    }
                } catch (e) {
                    console.error(e);
                    this.showNotification('Terjadi kesalahan saat menyimpan.', 'error');
                } finally {
                    this.saving = false;
                }
            }
        };
    }
</script>

<script>
    function triggerApplyProgram(enrollmentId) {
        switchTab('calendar');
        // Give time for calendar tab to show and Vue instance to mount/be ready
        const tryApply = (attempts = 0) => {
            if (window.runnerCalendarInstance && typeof window.runnerCalendarInstance.applyProgram === 'function') {
                window.runnerCalendarInstance.applyProgram(enrollmentId);
            } else if (attempts < 20) {
                setTimeout(() => tryApply(attempts + 1), 100);
            } else {
                console.warn("Runner calendar instance not ready or applyProgram method not found.");
            }
        };
        tryApply();
    }

    function switchTab(tabName, scrollToTop = false) {
        // Hide all tab contents
        document.querySelectorAll('.tab-content').forEach(el => el.classList.add('hidden'));
        
        // Show target tab content
        const targetContent = document.getElementById('tab-content-' + tabName);
        if (targetContent) targetContent.classList.remove('hidden');

        // Update active class on desktop tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        const targetBtn = document.getElementById('tab-btn-' + tabName);
        if (targetBtn) targetBtn.classList.add('active');

        // Update active class on mobile bottom nav buttons
        document.querySelectorAll('.mobile-tab-btn').forEach(btn => btn.classList.remove('active'));
        const mobileBtn = document.getElementById('mobile-tab-btn-' + tabName);
        if (mobileBtn) mobileBtn.classList.add('active');
        document.querySelectorAll('.tab-btn, .mobile-tab-btn').forEach(btn => {
            btn.setAttribute('aria-pressed', String(btn === targetBtn || btn === mobileBtn));
        });

        // Update URL query parameter
        const url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        window.history.pushState({}, '', url);

        // Smooth scroll to top when user switches tab on mobile
        if (scrollToTop && window.innerWidth < 768) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        // If calendar tab, trigger window resize event to force FullCalendar to re-render
        if (tabName === 'calendar') {
            setTimeout(() => {
                window.dispatchEvent(new Event('resize'));
            }, 100);
        }

        // Lazy load Calculator iframe
        if (tabName === 'calculator') {
            const iframe = document.getElementById('calculator-iframe');
            if (iframe && !iframe.getAttribute('src')) {
                iframe.setAttribute('src', iframe.getAttribute('data-src'));
            }
        }
    }

    // Auto-switch based on URL parameter on load
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab === 'calendar' || urlParams.has('apply_enrollment') || urlParams.has('activate_program')) {
            switchTab('calendar');
        } else if (tab === 'calculator') {
            switchTab('calculator');
        } else if (tab === 'marketplace') {
            switchTab('marketplace');
        } else {
            switchTab('overview');
        }
    });

    // Listen for iframe height adjustments to make it look native
    window.addEventListener('message', function(e) {
        if (e.data && e.data.type === 'resize-iframe-calculator') {
            const iframe = document.getElementById('calculator-iframe');
            if (iframe && e.data.height) {
                const newHeight = Math.max(e.data.height + 20, 650);
                const currentHeight = parseInt(iframe.style.height) || 0;
                if (Math.abs(currentHeight - newHeight) > 10) {
                    iframe.style.height = newHeight + 'px';
                }
            }
        }
    }, false);
</script>
@include('runner.calendar.scripts')
@endpush
@endsection
