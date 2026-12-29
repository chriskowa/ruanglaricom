@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', 'Report Event | ' . $event->name)

@push('styles')
<meta name="robots" content="noindex,nofollow,noarchive">
<style>
    .font-brand-heading {
        font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);
        letter-spacing: -0.03em;
    }
    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

    /* Report Theme Variables mapped to RuangLari 2027 Centralized Theme System */
    :root {
        --rep-canvas: var(--rl-bg, #050a14);
        --rep-card: var(--rl-surface, #0d131f);
        --rep-card-subtle: var(--rl-surface-2, #111a2b);
        --rep-border: var(--rl-border, #1e293b);
        --rep-border-hover: var(--rl-border-strong, #334155);
        --rep-head: var(--rl-text, #ffffff);
        --rep-body: var(--rl-text-secondary, #cbd5e1);
        --rep-muted: var(--rl-muted, #94a3b8);
        --rep-input-bg: var(--rl-surface-2, #111a2b);
        --rep-input-border: var(--rl-border-strong, #334155);
        --rep-input-text: var(--rl-text, #ffffff);
        --rep-th-bg: var(--rl-surface-2, #111a2b);
        --rep-th-text: var(--rl-muted, #94a3b8);
        --rep-tr-hover: var(--rl-surface-hover, rgba(30, 41, 59, 0.45));
        --rep-divider: var(--rl-border, #1e293b);
        --rep-btn-bg: var(--rl-surface-2, #1e293b);
        --rep-btn-hover: var(--rl-surface-hover, #334155);
        --rep-btn-text: var(--rl-text, #f1f5f9);
        --rep-btn-border: var(--rl-border, #334155);
    }

    html[data-rl-mode="light"],
    body.theme-light,
    .theme-light {
        --rep-canvas: var(--rl-bg, #f1f0e9);
        --rep-card: var(--rl-surface, #fbfcf7);
        --rep-card-subtle: var(--rl-surface-2, #e7e8df);
        --rep-border: var(--rl-border, #d4d6cc);
        --rep-border-hover: var(--rl-border-strong, #b8bcb0);
        --rep-head: var(--rl-text, #101713);
        --rep-body: var(--rl-text-secondary, #344038);
        --rep-muted: var(--rl-muted, #657168);
        --rep-input-bg: var(--rl-surface, #ffffff);
        --rep-input-border: var(--rl-border-strong, #cbd5e1);
        --rep-input-text: var(--rl-text, #101713);
        --rep-th-bg: var(--rl-surface-2, #e7e8df);
        --rep-th-text: var(--rl-text-secondary, #344038);
        --rep-tr-hover: var(--rl-surface-2, #e7e8df);
        --rep-divider: var(--rl-border, #d4d6cc);
        --rep-btn-bg: var(--rl-surface-2, #e7e8df);
        --rep-btn-hover: var(--rl-surface-hover, #dcded3);
        --rep-btn-text: var(--rl-text, #101713);
        --rep-btn-border: var(--rl-border-strong, #b8bcb0);
    }

    /* Container Theming (Scoped to #report-page-container — works in Dark & Light presets) */
    #report-page-container {
        background-color: var(--rep-canvas);
        color: var(--rep-body);
        font-family: var(--rl-font-body, 'Inter', system-ui, sans-serif);
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    #report-page-container h1,
    #report-page-container h2,
    #report-page-container h3,
    #report-page-container .font-brand-heading {
        font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);
        letter-spacing: -0.03em;
        color: var(--rep-head);
    }

    #report-page-container .bg-card,
    #report-page-container .rep-card,
    #report-page-container .bg-slate-900 {
        background-color: var(--rep-card) !important;
        border-color: var(--rep-border) !important;
    }

    #report-page-container .bg-slate-950:not(.fixed),
    #report-page-container .rep-card-subtle,
    #report-page-container [class*="bg-slate-950/"],
    #report-page-container [class*="bg-slate-900/"] {
        background-color: var(--rep-card-subtle) !important;
        border-color: var(--rep-border) !important;
    }

    #report-page-container .bg-slate-800,
    #report-page-container [class*="bg-slate-800/"] {
        background-color: var(--rep-btn-bg) !important;
        border-color: var(--rep-btn-border) !important;
        color: var(--rep-btn-text) !important;
    }

    #report-page-container .bg-slate-800:hover {
        background-color: var(--rep-btn-hover) !important;
    }

    #report-page-container .border-slate-800,
    #report-page-container .border-slate-700,
    #report-page-container [class*="border-slate-800/"],
    #report-page-container [class*="border-slate-700/"] {
        border-color: var(--rep-border) !important;
    }

    #report-page-container input:not([type="checkbox"]):not([type="radio"]),
    #report-page-container select,
    #report-page-container textarea {
        background-color: var(--rep-input-bg) !important;
        border-color: var(--rep-input-border) !important;
        color: var(--rep-input-text) !important;
    }

    #report-page-container input:not([type="checkbox"]):not([type="radio"]):focus,
    #report-page-container select:focus,
    #report-page-container textarea:focus {
        border-color: var(--rl-accent, #c7ff00) !important;
        outline: none;
    }

    #report-page-container .bg-lime-400 {
        background-color: var(--rl-accent, #c7ff00) !important;
        color: var(--rl-accent-fg, #050a14) !important;
    }

    #report-page-container .bg-lime-400:hover {
        background-color: var(--rl-accent-hover, #d4ff33) !important;
    }

    #report-page-container .rounded-2xl,
    #report-page-container .rounded-xl {
        border-radius: 0.5rem;
    }

    #report-page-container [class*="backdrop-blur"] {
        -webkit-backdrop-filter: none !important;
        backdrop-filter: none !important;
    }

    #report-page-container table thead {
        background-color: var(--rep-th-bg) !important;
        color: var(--rep-th-text) !important;
    }

    #report-page-container table tbody tr:hover {
        background-color: var(--rep-tr-hover) !important;
    }

    html[data-rl-mode="light"] #report-page-container,
    body.theme-light #report-page-container {
        background-color: var(--rep-canvas) !important;
        color: var(--rep-body) !important;
    }
    html[data-rl-mode="light"] #report-page-container .bg-card,
    html[data-rl-mode="light"] #report-page-container .rep-card,
    body.theme-light #report-page-container .bg-card,
    body.theme-light #report-page-container .rep-card {
        background-color: var(--rep-card) !important;
        border-color: var(--rep-border) !important;
        color: var(--rep-body) !important;
        box-shadow: 0 1px 2px 0 rgba(16, 23, 19, 0.04) !important;
    }
    html[data-rl-mode="light"] #report-page-container .rep-card-subtle,
    html[data-rl-mode="light"] #report-page-container .bg-slate-900\/30,
    html[data-rl-mode="light"] #report-page-container .bg-slate-900\/40,
    html[data-rl-mode="light"] #report-page-container .bg-slate-900\/50,
    html[data-rl-mode="light"] #report-page-container .bg-slate-950\/30,
    html[data-rl-mode="light"] #report-page-container .bg-slate-950\/40,
    html[data-rl-mode="light"] #report-page-container .bg-slate-950\/50,
    html[data-rl-mode="light"] #report-page-container .bg-slate-950\/60,
    html[data-rl-mode="light"] #report-page-container .bg-slate-800\/50,
    html[data-rl-mode="light"] #report-page-container .bg-slate-800\/60,
    body.theme-light #report-page-container .rep-card-subtle,
    body.theme-light #report-page-container .bg-slate-900\/30,
    body.theme-light #report-page-container .bg-slate-900\/40,
    body.theme-light #report-page-container .bg-slate-900\/50,
    body.theme-light #report-page-container .bg-slate-950\/30,
    body.theme-light #report-page-container .bg-slate-950\/40,
    body.theme-light #report-page-container .bg-slate-950\/50,
    body.theme-light #report-page-container .bg-slate-950\/60,
    body.theme-light #report-page-container .bg-slate-800\/50,
    body.theme-light #report-page-container .bg-slate-800\/60 {
        background-color: var(--rep-card-subtle) !important;
        border-color: var(--rep-border) !important;
    }
    html[data-rl-mode="light"] #report-page-container input:not([type="checkbox"]):not([type="radio"]),
    html[data-rl-mode="light"] #report-page-container select,
    html[data-rl-mode="light"] #report-page-container textarea,
    body.theme-light #report-page-container input:not([type="checkbox"]):not([type="radio"]),
    body.theme-light #report-page-container select,
    body.theme-light #report-page-container textarea {
        background-color: var(--rep-input-bg) !important;
        border-color: var(--rep-input-border) !important;
        color: var(--rep-input-text) !important;
        color-scheme: light;
    }
    html[data-rl-mode="light"] #report-page-container input::placeholder,
    html[data-rl-mode="light"] #report-page-container textarea::placeholder,
    body.theme-light #report-page-container input::placeholder,
    body.theme-light #report-page-container textarea::placeholder {
        color: var(--rep-muted) !important;
    }
    html[data-rl-mode="light"] #report-page-container .border-slate-700,
    html[data-rl-mode="light"] #report-page-container .border-slate-800,
    html[data-rl-mode="light"] #report-page-container .border-slate-700\/80,
    html[data-rl-mode="light"] #report-page-container .border-slate-700\/50,
    html[data-rl-mode="light"] #report-page-container .border-slate-800\/60,
    body.theme-light #report-page-container .border-slate-700,
    body.theme-light #report-page-container .border-slate-800,
    body.theme-light #report-page-container .border-slate-700\/80,
    body.theme-light #report-page-container .border-slate-700\/50,
    body.theme-light #report-page-container .border-slate-800\/60 {
        border-color: var(--rep-border) !important;
    }
    html[data-rl-mode="light"] #report-page-container .divide-slate-800 > :not([hidden]) ~ :not([hidden]),
    body.theme-light #report-page-container .divide-slate-800 > :not([hidden]) ~ :not([hidden]) {
        border-color: var(--rep-border) !important;
    }
    html[data-rl-mode="light"] #report-page-container .text-white:not([class*="bg-emerald-"]):not([class*="bg-rose-"]):not([class*="bg-orange-"]):not([class*="bg-cyan-"]):not([class*="bg-indigo-"]):not([class*="bg-blue-"]):not([class*="bg-amber-"]):not([class*="bg-red-"]),
    body.theme-light #report-page-container .text-white:not([class*="bg-emerald-"]):not([class*="bg-rose-"]):not([class*="bg-orange-"]):not([class*="bg-cyan-"]):not([class*="bg-indigo-"]):not([class*="bg-blue-"]):not([class*="bg-amber-"]):not([class*="bg-red-"]) {
        color: var(--rep-head) !important;
    }
    html[data-rl-mode="light"] #report-page-container .text-slate-200,
    html[data-rl-mode="light"] #report-page-container .text-slate-300,
    body.theme-light #report-page-container .text-slate-200,
    body.theme-light #report-page-container .text-slate-300 {
        color: var(--rep-body) !important;
    }
    html[data-rl-mode="light"] #report-page-container .text-slate-400,
    html[data-rl-mode="light"] #report-page-container .text-slate-500,
    body.theme-light #report-page-container .text-slate-400,
    body.theme-light #report-page-container .text-slate-500 {
        color: var(--rep-muted) !important;
    }
    /* Accent & Semantic Status Helpers (Theme-aware across Dark, Editorial 2027, & Light) */
    .rep-badge-ok {
        background-color: rgba(199, 255, 0, 0.14);
        color: #d9f99d;
        border: 1px solid rgba(199, 255, 0, 0.35);
    }
    .rep-badge-warn {
        background-color: rgba(245, 158, 11, 0.14);
        color: #fcd34d;
        border: 1px solid rgba(245, 158, 11, 0.35);
    }
    .rep-badge-err {
        background-color: rgba(244, 63, 94, 0.14);
        color: #fda4af;
        border: 1px solid rgba(244, 63, 94, 0.35);
    }
    .rep-badge-info {
        background-color: rgba(56, 189, 248, 0.14);
        color: #7dd3fc;
        border: 1px solid rgba(56, 189, 248, 0.35);
    }
    .rep-badge-neutral {
        background-color: var(--rep-btn-bg);
        color: var(--rep-btn-text);
        border: 1px solid var(--rep-btn-border);
    }
    .rep-popup-header-ok {
        background-color: var(--rl-accent, #c7ff00) !important;
        color: var(--rl-accent-fg, #050a14) !important;
    }
    .rep-popup-header-warn {
        background-color: #f59e0b !important;
        color: #0f172a !important;
    }
    .rep-popup-header-err {
        background-color: #dc2626 !important;
        color: #ffffff !important;
    }
    html[data-rl-mode="light"] .rep-badge-ok,
    body.theme-light .rep-badge-ok {
        background-color: #ecfccb !important;
        color: #365314 !important;
        border-color: #a3e635 !important;
    }
    html[data-rl-mode="light"] .rep-badge-warn,
    body.theme-light .rep-badge-warn {
        background-color: #fef3c7 !important;
        color: #92400e !important;
        border-color: #f59e0b !important;
    }
    html[data-rl-mode="light"] .rep-badge-err,
    body.theme-light .rep-badge-err {
        background-color: #ffe4e6 !important;
        color: #9f1239 !important;
        border-color: #fb7185 !important;
    }
    html[data-rl-mode="light"] .rep-badge-info,
    body.theme-light .rep-badge-info {
        background-color: #e0f2fe !important;
        color: #075985 !important;
        border-color: #38bdf8 !important;
    }

    /* Standalone proof modal (appended to document.body) */
    #report-proof-modal .rep-modal-card {
        background-color: var(--rep-card) !important;
        border-color: var(--rep-border) !important;
        color: var(--rep-body) !important;
    }
    #report-proof-modal .rep-modal-surface {
        background-color: var(--rep-card-subtle) !important;
        border-color: var(--rep-border) !important;
    }
    #report-proof-modal .text-white {
        color: var(--rep-head) !important;
    }
    #report-proof-modal .text-slate-300 {
        color: var(--rep-body) !important;
    }
    #report-proof-modal .text-slate-400 {
        color: var(--rep-muted) !important;
    }
    #report-proof-modal .bg-slate-800 {
        background-color: var(--rep-btn-bg) !important;
        border: 1px solid var(--rep-btn-border) !important;
        color: var(--rep-btn-text) !important;
    }
    #report-proof-modal .bg-slate-800:hover {
        background-color: var(--rep-btn-hover) !important;
    }

    html[data-rl-mode="light"] #report-page-container .text-lime-300,
    html[data-rl-mode="light"] #report-page-container .text-lime-400,
    body.theme-light #report-page-container .text-lime-300,
    body.theme-light #report-page-container .text-lime-400 {
        color: #3f6212 !important;
    }
    html[data-rl-mode="light"] #report-page-container .text-amber-300,
    html[data-rl-mode="light"] #report-page-container .text-amber-400,
    html[data-rl-mode="light"] #report-page-container .text-yellow-300,
    html[data-rl-mode="light"] #report-page-container .text-yellow-400,
    body.theme-light #report-page-container .text-amber-300,
    body.theme-light #report-page-container .text-amber-400,
    body.theme-light #report-page-container .text-yellow-300,
    body.theme-light #report-page-container .text-yellow-400 {
        color: #92400e !important;
    }
    html[data-rl-mode="light"] #report-page-container .text-emerald-300,
    html[data-rl-mode="light"] #report-page-container .text-emerald-400,
    body.theme-light #report-page-container .text-emerald-300,
    body.theme-light #report-page-container .text-emerald-400 {
        color: #166534 !important;
    }
    html[data-rl-mode="light"] #report-page-container .text-cyan-300,
    html[data-rl-mode="light"] #report-page-container .text-cyan-400,
    html[data-rl-mode="light"] #report-page-container .text-sky-300,
    html[data-rl-mode="light"] #report-page-container .text-sky-400,
    body.theme-light #report-page-container .text-cyan-300,
    body.theme-light #report-page-container .text-cyan-400,
    body.theme-light #report-page-container .text-sky-300,
    body.theme-light #report-page-container .text-sky-400 {
        color: #0369a1 !important;
    }
    html[data-rl-mode="light"] #report-page-container .text-rose-300,
    html[data-rl-mode="light"] #report-page-container .text-rose-400,
    html[data-rl-mode="light"] #report-page-container .text-red-300,
    html[data-rl-mode="light"] #report-page-container .text-red-400,
    body.theme-light #report-page-container .text-rose-300,
    body.theme-light #report-page-container .text-rose-400,
    body.theme-light #report-page-container .text-red-300,
    body.theme-light #report-page-container .text-red-400 {
        color: #b91c1c !important;
    }
    html[data-rl-mode="light"] #report-page-container thead,
    body.theme-light #report-page-container thead {
        background-color: var(--rep-th-bg) !important;
        color: var(--rep-th-text) !important;
    }
    html[data-rl-mode="light"] #report-page-container tr:hover,
    body.theme-light #report-page-container tr:hover {
        background-color: var(--rep-tr-hover) !important;
    }
    html[data-rl-mode="light"] #report-page-container .bg-slate-800,
    body.theme-light #report-page-container .bg-slate-800 {
        background-color: var(--rep-btn-bg) !important;
        color: var(--rep-btn-text) !important;
        border-color: var(--rep-btn-border) !important;
    }
    html[data-rl-mode="light"] #report-page-container .bg-slate-800:hover,
    body.theme-light #report-page-container .bg-slate-800:hover {
        background-color: var(--rep-btn-hover) !important;
    }
    html[data-rl-mode="light"] #report-page-container .bg-slate-900,
    body.theme-light #report-page-container .bg-slate-900 {
        background-color: var(--rep-card) !important;
        border-color: var(--rep-border) !important;
    }
    html[data-rl-mode="light"] #report-page-container .bg-slate-950:not(.fixed),
    body.theme-light #report-page-container .bg-slate-950:not(.fixed) {
        background-color: var(--rep-card-subtle) !important;
    }

    /* Modal surfaces in dark, Editorial 2027, and light modes */
    #report-page-container #doorprizeModalCard,
    #report-page-container #edit-modal > .rep-modal-card,
    #report-page-container #detail-modal > .rep-modal-card,
    #report-page-container #staffIdentityModal .rep-modal-card,
    #report-page-container #qrScanModal .rep-modal-card,
    #report-page-container #qrResultPopupModal .rep-modal-card,
    #report-page-container #coupon-report-modal > .rep-modal-card,
    #report-page-container #activityLogModal .rep-modal-card {
        background-color: var(--rep-card) !important;
        border-color: var(--rep-border) !important;
        color: var(--rep-body) !important;
    }
    html[data-rl-mode="light"] #report-page-container #doorprizeModalCard,
    html[data-rl-mode="light"] #report-page-container #edit-modal > .rep-modal-card,
    html[data-rl-mode="light"] #report-page-container #detail-modal > .rep-modal-card,
    html[data-rl-mode="light"] #report-page-container #staffIdentityModal .rep-modal-card,
    html[data-rl-mode="light"] #report-page-container #qrScanModal .rep-modal-card,
    html[data-rl-mode="light"] #report-page-container #qrResultPopupModal .rep-modal-card,
    html[data-rl-mode="light"] #report-page-container #coupon-report-modal > .rep-modal-card,
    html[data-rl-mode="light"] #report-page-container #activityLogModal .rep-modal-card,
    body.theme-light #report-page-container #doorprizeModalCard,
    body.theme-light #report-page-container #edit-modal > .rep-modal-card,
    body.theme-light #report-page-container #detail-modal > .rep-modal-card,
    body.theme-light #report-page-container #staffIdentityModal .rep-modal-card,
    body.theme-light #report-page-container #qrScanModal .rep-modal-card,
    body.theme-light #report-page-container #qrResultPopupModal .rep-modal-card,
    body.theme-light #report-page-container #coupon-report-modal > .rep-modal-card,
    body.theme-light #report-page-container #activityLogModal .rep-modal-card {
        background-color: var(--rep-card) !important;
        border-color: var(--rep-border) !important;
        color: var(--rep-head) !important;
        box-shadow: 0 16px 32px rgba(16, 23, 19, 0.14) !important;
    }
    html[data-rl-mode="light"] #report-page-container .rep-modal-card .border-b,
    html[data-rl-mode="light"] #report-page-container .rep-modal-card .border-t,
    body.theme-light #report-page-container .rep-modal-card .border-b,
    body.theme-light #report-page-container .rep-modal-card .border-t {
        border-color: var(--rep-border) !important;
    }
    html[data-rl-mode="light"] #report-page-container #qrPopupHeader.rep-popup-header-ok *,
    body.theme-light #report-page-container #qrPopupHeader.rep-popup-header-ok * {
        color: var(--rl-accent-fg, #050a14) !important;
    }
    html[data-rl-mode="light"] #report-page-container #qrPopupHeader.rep-popup-header-warn *,
    body.theme-light #report-page-container #qrPopupHeader.rep-popup-header-warn * {
        color: #0f172a !important;
    }
    html[data-rl-mode="light"] #report-page-container #qrPopupHeader.rep-popup-header-err *,
    body.theme-light #report-page-container #qrPopupHeader.rep-popup-header-err * {
        color: #ffffff !important;
    }
    html[data-rl-mode="light"] #report-page-container #doorprizeModal .text-slate-500,
    html[data-rl-mode="light"] #report-page-container #doorprizeModal .text-slate-600,
    html[data-rl-mode="light"] #report-page-container #activityLogModal .text-slate-500,
    body.theme-light #report-page-container #doorprizeModal .text-slate-500,
    body.theme-light #report-page-container #doorprizeModal .text-slate-600,
    body.theme-light #report-page-container #activityLogModal .text-slate-500 {
        color: var(--rep-muted) !important;
    }

    /* ======================================================================
       Unified Modal Theme System (All 9 modals sit outside #report-page-container)
       Adapts cleanly to Dark presets, Light presets, and Editorial 2027.
       ====================================================================== */
    .rep-modals-root,
    #report-proof-modal {
        font-family: var(--rl-font-body, 'DM Sans', 'Inter', system-ui, sans-serif);
        color: var(--rep-body);
    }
    .rep-modals-root h1,
    .rep-modals-root h2,
    .rep-modals-root h3,
    .rep-modals-root h4,
    .rep-modals-root .font-brand-heading,
    #report-proof-modal .font-brand-heading {
        font-family: var(--rl-font-heading, 'Space Grotesk', 'Inter Tight', system-ui, sans-serif);
        letter-spacing: -0.025em;
    }
    .rep-modals-root .font-mono,
    #report-proof-modal .font-mono {
        font-family: var(--rl-mono, 'DM Mono', 'JetBrains Mono', ui-monospace, monospace);
        font-variant-numeric: tabular-nums;
    }

    /* Solid card & nested surfaces across Dark / Light / Editorial 2027 */
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card {
        background-color: var(--rep-card) !important;
        border: 1px solid var(--rep-border) !important;
        color: var(--rep-body) !important;
        border-radius: 0.5rem;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.bg-slate-900, .bg-card) {
        background-color: var(--rep-card) !important;
        border-color: var(--rep-border) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.bg-slate-950, [class*="bg-slate-950/"], [class*="bg-slate-900/"]) {
        background-color: var(--rep-card-subtle) !important;
        border-color: var(--rep-border) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .bg-slate-800 {
        background-color: var(--rep-btn-bg) !important;
        border-color: var(--rep-btn-border) !important;
        color: var(--rep-btn-text) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .bg-slate-800:hover {
        background-color: var(--rep-btn-hover) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.border-slate-800, .border-slate-700, [class*="border-slate-800/"], [class*="border-slate-700/"]) {
        border-color: var(--rep-border) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .divide-slate-800 > :not([hidden]) ~ :not([hidden]) {
        border-color: var(--rep-border) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea) {
        background-color: var(--rep-input-bg) !important;
        border-color: var(--rep-input-border) !important;
        color: var(--rep-input-text) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea):focus {
        border-color: var(--rl-accent, #c7ff00) !important;
        outline: none;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(input, textarea)::placeholder {
        color: var(--rep-muted) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card table thead {
        background-color: var(--rep-th-bg) !important;
        color: var(--rep-th-text) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card table tbody tr:hover {
        background-color: var(--rep-tr-hover) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .bg-lime-400 {
        background-color: var(--rl-accent, #c7ff00) !important;
        color: var(--rl-accent-fg, #050a14) !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .bg-lime-400:hover {
        background-color: var(--rl-accent-hover, #d4ff33) !important;
    }

    /* Typography contrast inside modals (Light & Editorial 2027) */
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .fixed.inset-0:is(.bg-slate-950\/80, .bg-slate-950\/85),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .fixed.inset-0:is(.bg-slate-950\/80, .bg-slate-950\/85),
    html[data-rl-mode="light"] #report-proof-modal.fixed.inset-0,
    body.theme-light #report-proof-modal.fixed.inset-0,
    html[data-rl-mode="light"] .rep-modals-root :is(#edit-modal, #detail-modal, #coupon-report-modal).fixed.inset-0,
    body.theme-light .rep-modals-root :is(#edit-modal, #detail-modal, #coupon-report-modal).fixed.inset-0 {
        background-color: rgba(16, 23, 19, 0.56) !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card,
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card {
        box-shadow: 0 20px 50px rgba(16, 23, 19, 0.18) !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea) {
        color-scheme: light;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .text-white:not(.bg-rose-600):not(.bg-amber-600):not(.bg-sky-600):not(.bg-red-600):not(.rep-popup-header-err):not(.rep-popup-header-err *),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .text-white:not(.bg-rose-600):not(.bg-amber-600):not(.bg-sky-600):not(.bg-red-600):not(.rep-popup-header-err):not(.rep-popup-header-err *) {
        color: var(--rep-head) !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-slate-200, .text-slate-300):not(.bg-rose-600):not(.bg-red-600),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-slate-200, .text-slate-300):not(.bg-rose-600):not(.bg-red-600) {
        color: var(--rep-body) !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-slate-400, .text-slate-500, .text-slate-600),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-slate-400, .text-slate-500, .text-slate-600) {
        color: var(--rep-muted) !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-lime-300, .text-lime-400),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-lime-300, .text-lime-400) {
        color: #294d3b !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-amber-300, .text-amber-400, .text-yellow-300, .text-yellow-400),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-amber-300, .text-amber-400, .text-yellow-300, .text-yellow-400) {
        color: #92400e !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-sky-300, .text-sky-400, .text-cyan-300, .text-cyan-400),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-sky-300, .text-sky-400, .text-cyan-300, .text-cyan-400) {
        color: #0369a1 !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-rose-300, .text-rose-400, .text-red-300, .text-red-400),
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.text-rose-300, .text-rose-400, .text-red-300, .text-red-400) {
        color: #b91c1c !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .bg-rose-950,
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .bg-rose-950 {
        background-color: #fee2e2 !important;
        border-color: #fca5a5 !important;
        color: #991b1b !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .hover\:text-white:hover,
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .hover\:text-white:hover {
        color: var(--rep-head) !important;
    }
    html[data-rl-mode="light"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .hover\:bg-slate-800:hover,
    body.theme-light :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .hover\:bg-slate-800:hover {
        background-color: var(--rep-btn-hover) !important;
    }

    /* Camera engine badge stays high-contrast dark over live video */
    .rep-modals-root #qrEngineBadge {
        background-color: #101713 !important;
        border-color: #294d3b !important;
        color: #d5ff58 !important;
    }

    /* Signature RuangLari 2027 Editorial Palette (Electric Lime #D5FF58 + Ink #101713 + Forest #294D3B + Paper #F1F0E9) */
    [data-rl-theme="editorial-2027"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .bg-lime-400,
    [data-rl-theme="editorial-2027"] .rep-modals-root #qrPopupHeader.rep-popup-header-ok {
        background-color: #d5ff58 !important;
        color: #101713 !important;
    }
    [data-rl-theme="editorial-2027"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .bg-lime-400:hover {
        background-color: #e2ff89 !important;
    }
    [data-rl-theme="editorial-2027"] .rep-modals-root #qrPopupHeader.rep-popup-header-ok * {
        color: #101713 !important;
    }
    [data-rl-theme="editorial-2027"] .rep-modals-root #doorprizeDrawBoard.border-lime-400 {
        border-color: #294d3b !important;
    }
    [data-rl-theme="editorial-2027"] .rep-badge-ok {
        background-color: #d8e3d2 !important;
        color: #1e3b2d !important;
        border-color: #a5ba9c !important;
    }
    [data-rl-theme="editorial-2027"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .border-slate-800 {
        border-color: #cfd5c9 !important;
    }
    [data-rl-theme="editorial-2027"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .border-slate-700 {
        border-color: #adb7a6 !important;
    }
    [data-rl-theme="editorial-2027"] :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(input:not([type="checkbox"]):not([type="radio"]), select, textarea):focus {
        border-color: #294d3b !important;
    }
    /* Keep white text readable on solid red/rose action buttons (e.g. Stop Undian, Error Popup) */
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.bg-rose-600, .bg-red-600) {
        background-color: #dc2626 !important;
        color: #ffffff !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card :is(.bg-rose-600, .bg-red-600):hover {
        background-color: #b91c1c !important;
    }
    :is(.rep-modals-root, #report-proof-modal) .rep-modal-card .border-lime-400 {
        border-color: var(--rl-accent, #c7ff00) !important;
    }

    #doorprizeModalCard:fullscreen {
        background-color: var(--rep-canvas) !important;
        padding: 2.5rem !important;
        width: 100vw !important;
        height: 100vh !important;
        max-width: none !important;
        max-height: none !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        box-sizing: border-box !important;
    }
    #doorprizeModalCard:fullscreen .grid {
        height: calc(100vh - 8rem);
    }
    #doorprizeModalCard:fullscreen #doorprizeHistorySidebar {
        display: none !important;
    }
    #doorprizeModalCard:fullscreen .grid > div.lg\:col-span-2 {
        grid-column: span 3 / span 3 !important;
    }
    #doorprizeModalCard:fullscreen #doorprizeDrawBoard {
        flex: 1;
        justify-content: center;
        min-height: 380px;
    }

    /* Prevent ancestor overflow-x:hidden from breaking sticky positioning */
    html, body {
        overflow-x: clip !important;
    }

    body.theme-light #report-page-container #mobile-floating-search-dock {
        background-color: #ffffff !important;
        border-color: #cbd5e1 !important;
        box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.18) !important;
    }

    /* Table View Modes (List Compact vs Stacked Cards) */
    .view-mode-list thead {
        display: table-header-group !important;
    }
    .view-mode-list tr.participant-row {
        display: table-row !important;
        background-color: transparent !important;
        margin-bottom: 0 !important;
        padding: 0 !important;
        border-radius: 0 !important;
        border-bottom: 1px solid var(--rep-divider) !important;
    }
    .view-mode-list tr.participant-row td {
        display: table-cell !important;
        padding-top: 0.5rem !important;
        padding-bottom: 0.5rem !important;
        padding-left: 0.75rem !important;
        padding-right: 0.75rem !important;
        white-space: nowrap !important;
    }
    .view-mode-list tr.participant-row td .mobile-label {
        display: none !important;
    }
    .view-mode-list tr.participant-row td .cell-value {
        text-align: left !important;
    }

    .view-mode-stacked thead {
        display: none !important;
    }
    .view-mode-stacked tr.participant-row {
        display: block !important;
        background-color: var(--rep-card-subtle) !important;
        margin-bottom: 0.75rem !important;
        padding: 0.875rem !important;
        border-radius: 0.5rem !important;
        border: 1px solid var(--rep-border) !important;
    }
    .view-mode-stacked tr.participant-row td {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        padding: 0.375rem 0 !important;
        border: none !important;
        white-space: normal !important;
    }
    .view-mode-stacked tr.participant-row td .mobile-label {
        display: inline-block !important;
    }
    .view-mode-stacked tr.participant-row td .cell-value {
        text-align: right !important;
    }
</style>
@endpush

@section('content')
<div id="report-page-container" class="min-h-screen pt-0 pb-24 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between pb-5 border-b border-slate-800">
            <div>
                <h1 class="font-brand-heading text-2xl sm:text-3xl font-bold text-white">
                    {{ $event->name }}
                </h1>
                <div class="text-xs sm:text-sm text-slate-300 mt-1.5 flex flex-wrap items-center gap-2">
                    <span class="font-mono text-slate-400">Event #{{ $event->id }}</span>
                    @if($event->start_at)
                        <span class="text-slate-500">&bull;</span>
                        <span>{{ $event->start_at->translatedFormat('d M Y, H:i') }} WIB</span>
                    @endif
                    <span class="text-slate-500">&bull;</span>
                    <span class="text-slate-400">Laporan Internal Panitia</span>
                </div>
            </div>

            <div class="hidden"></div>
        </div>

        <!-- 6 Key Metric Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
            <div class="bg-card border border-slate-800 rounded-lg p-4">
                <div class="text-xs font-medium text-slate-400">Total Slot</div>
                <div id="stat-total" class="text-2xl font-bold font-mono text-white tabular-nums mt-1">
                    {{ is_string($report['total_slots'] ?? null) ? $report['total_slots'] : number_format((int) ($report['total_slots'] ?? 0)) }}
                </div>
            </div>
            <div class="bg-card border border-slate-800 rounded-lg p-4">
                <div class="text-xs font-medium text-slate-400">Sold (Paid)</div>
                <div id="stat-sold" class="text-2xl font-bold font-mono text-white tabular-nums mt-1">
                    {{ number_format((int) ($report['sold_slots'] ?? 0)) }}
                </div>
            </div>
            <div class="bg-card border border-slate-800 rounded-lg p-4">
                <div class="text-xs font-medium text-slate-400">Pending</div>
                <div id="stat-pending" class="text-2xl font-bold font-mono text-white tabular-nums mt-1">
                    {{ number_format((int) ($report['pending_slots'] ?? 0)) }}
                </div>
            </div>
            <div class="bg-card border border-slate-800 rounded-lg p-4">
                <div class="text-xs font-medium text-slate-400">Sisa Slot</div>
                <div id="stat-remaining" class="text-2xl font-bold font-mono text-white tabular-nums mt-1">
                    {{ is_string($report['remaining_slots'] ?? null) ? $report['remaining_slots'] : number_format((int) ($report['remaining_slots'] ?? 0)) }}
                </div>
                @if(($report['show_warning'] ?? false) === true)
                    <div class="mt-1 text-xs text-amber-400 font-semibold">Sisa slot &lt; 10%</div>
                @endif
            </div>
            <div class="bg-card border border-slate-800 rounded-lg p-4">
                <div class="text-xs font-medium text-slate-400">Picked Up</div>
                <div id="stat-picked" class="text-2xl font-bold font-mono text-lime-400 tabular-nums mt-1">
                    {{ number_format((int) ($report['pickup']['picked_up'] ?? 0)) }}
                </div>
            </div>
            <div class="bg-card border border-slate-800 rounded-lg p-4">
                <div class="text-xs font-medium text-slate-400">Belum Diambil</div>
                <div id="stat-unpicked" class="text-2xl font-bold font-mono text-slate-400 tabular-nums mt-1">
                    {{ number_format((int) ($report['pickup']['not_picked_up'] ?? 0)) }}
                </div>
            </div>
        </div>

        <!-- Sales Chart Card -->
        <div class="bg-card border border-slate-800 rounded-lg p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between pb-3 border-b border-slate-800">
                <div>
                    <h2 class="font-brand-heading text-base font-bold text-white">Penjualan Slot</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Tren transaksi paid vs pending</p>
                </div>
                <form id="sales-filters" class="flex flex-wrap items-end gap-2">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Periode</label>
                        <select id="sales_group" name="sales_group" class="mt-1 rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                            <option value="day" @selected(($filters['sales_group'] ?? 'day') === 'day')>Harian</option>
                            <option value="month" @selected(($filters['sales_group'] ?? 'day') === 'month')>Bulanan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Mulai</label>
                        <input id="sales_start_date" type="date" name="sales_start_date" value="{{ $filters['sales_start_date'] ?? '' }}" class="mt-1 rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider">Akhir</label>
                        <input id="sales_end_date" type="date" name="sales_end_date" value="{{ $filters['sales_end_date'] ?? '' }}" class="mt-1 rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                    </div>
                    <button type="submit" class="px-3.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs border border-slate-700 transition">Terapkan</button>
                    <button type="button" id="sales-reset" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-400 hover:text-white font-semibold text-xs border border-slate-800 transition">Reset</button>
                </form>
            </div>
            <div class="mt-4 grid grid-cols-1 lg:grid-cols-4 gap-4">
                <div class="lg:col-span-3 border border-slate-800 rounded-lg bg-slate-950/40 p-3 min-h-[200px]">
                    <canvas id="salesChart" height="110"></canvas>
                </div>
                <div class="border border-slate-800 rounded-lg bg-slate-950/40 p-4">
                    <div class="text-xs text-slate-400 font-bold uppercase tracking-wider">Insight Penjualan</div>
                    <div id="sales-insights" class="mt-3 space-y-2 text-xs text-slate-300"></div>
                </div>
            </div>
        </div>

        @php
            $rpc = is_array($rpcSummary ?? null) ? $rpcSummary : [];
            $rpcTotals = $rpc['totals'] ?? [
                'total_paid' => (int) (($report['pickup']['picked_up'] ?? 0) + ($report['pickup']['not_picked_up'] ?? 0)),
                'picked_up' => (int) ($report['pickup']['picked_up'] ?? 0),
                'remaining_unpicked' => (int) ($report['pickup']['not_picked_up'] ?? 0),
                'picked_today' => 0,
                'pickup_percent' => 0,
            ];
            $rpcJerseyList = $rpc['jersey_pickup'] ?? [];
            $rpcJerseyTotals = $rpc['jersey_totals'] ?? ['total_paid' => 0, 'picked_up' => 0, 'remaining_unpicked' => 0, 'quota' => null];
            $rpcStaffList = $rpc['staff_breakdown'] ?? [];
            $rpcCategoryList = $rpc['category_pickup'] ?? [];
            $rpcAddonsList = $rpc['addons_pickup'] ?? [];
            $rpcByDate = $rpc['by_date'] ?? [];
        @endphp

        <!-- Laporan Operasional Race Pack (RPC) & Stok Sisa Jersey -->
        <div id="rpc-report-section" class="space-y-4">
            <!-- Header & Global RPC Progress Bar -->
            <div class="bg-card border border-slate-800 rounded-lg p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                    <div>
                        <h2 class="font-brand-heading text-base font-bold text-white">Laporan Operasional Race Pack (RPC)</h2>
                        <p class="text-xs text-slate-300 mt-0.5">Sisa jersey di meja berkurang otomatis saat pickup, rekap per petugas, kategori, dan addons</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" onclick="refreshReportFull()" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold transition">
                            Refresh Rekap
                        </button>
                        <button type="button" onclick="downloadRpcCsvReport()" class="px-3 py-1.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition">
                            Export Rekap RPC (CSV)
                        </button>
                    </div>
                </div>

                <!-- Global Pickup Progress Strip -->
                <div class="mt-4 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-slate-200">
                            <span>Sudah Diambil: <strong id="rpc-total-picked" class="font-mono text-lime-300">{{ number_format($rpcTotals['picked_up']) }}</strong> / <span id="rpc-total-paid" class="font-mono text-white">{{ number_format($rpcTotals['total_paid']) }}</span></span>
                            <span>Sisa Belum Diambil: <strong id="rpc-total-remaining" class="font-mono text-amber-300">{{ number_format($rpcTotals['remaining_unpicked']) }}</strong></span>
                            <span>Hari Ini: <strong id="rpc-total-today" class="font-mono text-white">{{ number_format($rpcTotals['picked_today']) }}</strong></span>
                        </div>
                        <span id="rpc-total-percent" class="font-mono font-bold text-white">{{ number_format((float) $rpcTotals['pickup_percent'], 1) }}%</span>
                    </div>
                    <div class="w-full h-2 bg-slate-800 rounded-sm overflow-hidden">
                        <div id="rpc-total-progress-bar" class="h-full bg-lime-400 rounded-sm transition-all duration-300" style="width: {{ min(100, (float) $rpcTotals['pickup_percent']) }}%"></div>
                    </div>
                </div>
            </div>

            <!-- Jersey Breakdown (Live Sisa di Meja) + Staff Breakdown -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <!-- Jersey Stok & Sisa Pickup -->
                <div class="lg:col-span-7 bg-card border border-slate-800 rounded-lg p-5">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-800">
                        <div>
                            <h3 class="font-brand-heading text-base font-bold text-white">Stok &amp; Sisa Jersey (Live Pickup)</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Kolom Sisa di Meja berkurang otomatis setiap peserta mengambil race pack</p>
                        </div>
                    </div>

                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-800 text-slate-400 uppercase text-[11px]">
                                    <th class="py-2 pr-2 font-semibold">Ukuran</th>
                                    <th class="py-2 px-2 font-semibold text-right">Total Paid</th>
                                    <th class="py-2 px-2 font-semibold text-right">Diambil</th>
                                    <th class="py-2 px-2 font-semibold text-right">Sisa di Meja</th>
                                    <th class="py-2 pl-2 font-semibold text-right">Kuota</th>
                                </tr>
                            </thead>
                            <tbody id="rpc-jersey-tbody" class="divide-y divide-slate-800/80">
                                @forelse($rpcJerseyList as $j)
                                    <tr>
                                        <td class="py-2 pr-2 font-bold text-white">{{ $j['size'] }}</td>
                                        <td class="py-2 px-2 text-right font-mono text-slate-200">{{ number_format($j['total_paid']) }}</td>
                                        <td class="py-2 px-2 text-right font-mono text-slate-300">{{ number_format($j['picked_up']) }}</td>
                                        <td class="py-2 px-2 text-right font-mono font-bold {{ $j['remaining_unpicked'] === 0 ? 'text-slate-400' : ($j['remaining_unpicked'] <= 5 ? 'text-amber-300' : 'text-lime-300') }}">{{ number_format($j['remaining_unpicked']) }}</td>
                                        <td class="py-2 pl-2 text-right font-mono text-slate-400">{{ $j['quota'] !== null ? number_format($j['quota']) : '∞' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-4 text-center text-slate-400">Belum ada data ukuran jersey peserta paid.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-slate-700 font-bold">
                                    <td class="pt-2.5 pr-2 text-slate-300 uppercase">TOTAL</td>
                                    <td id="rpc-jersey-total-paid" class="pt-2.5 px-2 text-right font-mono text-white">{{ number_format($rpcJerseyTotals['total_paid']) }}</td>
                                    <td id="rpc-jersey-total-picked" class="pt-2.5 px-2 text-right font-mono text-slate-200">{{ number_format($rpcJerseyTotals['picked_up']) }}</td>
                                    <td id="rpc-jersey-total-remaining" class="pt-2.5 px-2 text-right font-mono text-lime-300">{{ number_format($rpcJerseyTotals['remaining_unpicked']) }}</td>
                                    <td id="rpc-jersey-total-quota" class="pt-2.5 pl-2 text-right font-mono text-slate-300">{{ $rpcJerseyTotals['quota'] !== null ? number_format($rpcJerseyTotals['quota']) : '∞' }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Rekap Pengambilan per Petugas / Meja -->
                <div class="lg:col-span-5 bg-card border border-slate-800 rounded-lg p-5 flex flex-col">
                    <div class="pb-3 border-b border-slate-800">
                        <h3 class="font-brand-heading text-base font-bold text-white">Rekap per Petugas / Meja</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Jumlah peserta yang sudah dilayani masing-masing petugas</p>
                    </div>
                    <div id="rpc-staff-list" class="mt-3 space-y-2.5 flex-1 max-h-[300px] overflow-y-auto pr-1">
                        @forelse($rpcStaffList as $st)
                            <div class="p-2.5 rounded-md bg-slate-950 border border-slate-800 space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-semibold text-white truncate" title="{{ $st['staff_name'] }}">{{ $st['staff_name'] }}</span>
                                    <span class="font-mono font-bold text-lime-300 shrink-0">{{ number_format($st['total']) }} org</span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-800 rounded-sm overflow-hidden">
                                    <div class="h-full bg-lime-400 rounded-sm" style="width: {{ min(100, (float) $st['percent']) }}%"></div>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-400 font-mono">
                                    <span>Hari ini: {{ number_format($st['today_total']) }} · {{ $st['percent'] }}%</span>
                                    <span>Terakhir: {{ $st['last_picked_at'] }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-xs text-slate-400">Belum ada peserta yang melakukan pengambilan race pack.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Progres per Kategori + Addons + Harian RPC -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                <!-- Progres per Kategori Lomba -->
                <div class="lg:col-span-6 bg-card border border-slate-800 rounded-lg p-5">
                    <div class="pb-3 border-b border-slate-800">
                        <h3 class="font-brand-heading text-base font-bold text-white">Progres Pickup per Kategori</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Pantau sisa BIB &amp; race pack tiap kategori lomba</p>
                    </div>
                    <div id="rpc-category-list" class="mt-3 space-y-2.5">
                        @forelse($rpcCategoryList as $cat)
                            <div class="p-3 rounded-md bg-slate-950 border border-slate-800 space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-semibold text-white">{{ $cat['category_name'] }}</span>
                                    <span class="font-mono text-slate-200">
                                        <strong class="text-lime-300">{{ number_format($cat['picked_up']) }}</strong> / {{ number_format($cat['total_paid']) }}
                                        <span class="text-slate-400">(Sisa {{ number_format($cat['remaining_unpicked']) }})</span>
                                    </span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-800 rounded-sm overflow-hidden">
                                    <div class="h-full bg-lime-400 rounded-sm" style="width: {{ min(100, (float) $cat['percent']) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-xs text-slate-400">Belum ada data kategori.</div>
                        @endforelse
                    </div>
                </div>

                <!-- Rekap Harian RPC & Addons -->
                <div class="lg:col-span-6 bg-card border border-slate-800 rounded-lg p-5 space-y-4">
                    <div>
                        <div class="pb-2.5 border-b border-slate-800">
                            <h3 class="font-brand-heading text-base font-bold text-white">Rekap Pickup Harian &amp; Addons</h3>
                            <p class="text-xs text-slate-400 mt-0.5">Total serah terima per hari RPC dan sisa item tambahan (addon)</p>
                        </div>

                        <div id="rpc-daily-list" class="mt-3 flex flex-wrap gap-2">
                            @forelse($rpcByDate as $d)
                                <div class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs">
                                    <span class="text-slate-300">{{ $d['date_label'] }}:</span>
                                    <strong class="font-mono text-lime-300 ml-1">{{ number_format($d['total']) }}</strong>
                                </div>
                            @empty
                                <span class="text-xs text-slate-400">Belum ada catatan pengambilan harian.</span>
                            @endforelse
                        </div>
                    </div>

                    <div id="rpc-addons-section" class="{{ empty($rpcAddonsList) ? 'hidden' : '' }} pt-3 border-t border-slate-800">
                        <div class="text-xs font-semibold text-slate-200 uppercase tracking-wide mb-2">Stok &amp; Sisa Addons</div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="border-b border-slate-800 text-slate-400 text-[11px] uppercase">
                                        <th class="py-1.5 pr-2 font-semibold">Addon</th>
                                        <th class="py-1.5 px-2 font-semibold text-right">Paid</th>
                                        <th class="py-1.5 px-2 font-semibold text-right">Diambil</th>
                                        <th class="py-1.5 pl-2 font-semibold text-right">Sisa</th>
                                    </tr>
                                </thead>
                                <tbody id="rpc-addons-tbody" class="divide-y divide-slate-800/80">
                                    @foreach($rpcAddonsList as $ad)
                                        <tr>
                                            <td class="py-1.5 pr-2 text-slate-200 font-medium">{{ $ad['addon_name'] }}</td>
                                            <td class="py-1.5 px-2 text-right font-mono text-slate-300">{{ number_format($ad['total_paid']) }}</td>
                                            <td class="py-1.5 px-2 text-right font-mono text-slate-300">{{ number_format($ad['picked_up']) }}</td>
                                            <td class="py-1.5 pl-2 text-right font-mono font-bold {{ $ad['remaining_unpicked'] === 0 ? 'text-slate-400' : 'text-lime-300' }}">{{ number_format($ad['remaining_unpicked']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Participants Section -->
        <div id="participants-section-card" class="bg-card border border-slate-800 rounded-lg p-4 sm:p-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-800">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-brand-heading text-base font-bold text-white">Data Peserta</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Cari peserta, filter lanjutan, scan QR, dan ekspor data</p>
                    </div>
                    <div id="report-loading" class="hidden items-center gap-2 text-xs text-slate-400">
                        <span class="loader"></span>
                        <span>Memuat data&hellip;</span>
                    </div>
                </div>

                <!-- Compact Action & Export Toolbar -->
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="btn-staff-identity" onclick="openStaffIdentityModal()" class="px-3 py-1.5 rounded-md bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/40 text-xs font-semibold flex items-center gap-1.5 transition" title="Atur nama petugas dan meja aktif untuk pencatatan pickup dari tabel maupun Scan QR">
                        <i class="fa-solid fa-user-tag text-xs" aria-hidden="true"></i>
                        <span id="toolbar-staff-label">Set Petugas</span>
                    </button>
                    <button type="button" onclick="refreshReportFull()" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-1.5 transition" title="Sinkronkan ulang statistik global dan daftar peserta">
                        <i class="fa-solid fa-rotate text-xs text-slate-300" aria-hidden="true"></i>
                        <span>Refresh</span>
                    </button>
                    <button type="button" id="btn-offline-mode" onclick="toggleOfflineMode()" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-1.5 transition" title="Unduh data peserta ke perangkat agar pencarian dan scan QR tetap jalan saat internet mati">
                        <i id="offline-mode-icon" class="fa-solid fa-cloud-arrow-down text-xs text-slate-300" aria-hidden="true"></i>
                        <span id="offline-mode-label">Mode Offline</span>
                        <span id="offline-pending-badge" class="hidden px-1.5 py-0.5 rounded bg-amber-500 text-slate-950 text-[10px] font-mono font-bold">0</span>
                    </button>
                    <button type="button" onclick="openQrScanModal()" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-qrcode text-xs text-slate-300" aria-hidden="true"></i>
                        <span>Scan QR</span>
                    </button>
                    <button type="button" onclick="openActivityLogModal()" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-clock-rotate-left text-xs text-slate-300" aria-hidden="true"></i>
                        <span>Log</span>
                        <span id="activity-log-badge" class="px-1.5 py-0.5 rounded bg-slate-800 text-slate-200 text-[10px] font-mono font-bold">0</span>
                    </button>
                    <button type="button" onclick="openDoorprizeModal()" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-gift text-xs text-slate-300" aria-hidden="true"></i>
                        <span>Doorprize</span>
                    </button>
                    <label class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-2 cursor-pointer transition" title="Tampilkan section Podium &amp; E-Certificate di halaman publik event">
                        <input type="checkbox" class="accent-lime-400" {{ app(\App\Services\EventCertificateService::class)->isPodiumSectionEnabled($event) ? 'checked' : '' }} onchange="window.rlTogglePodiumVisibility(this)">
                        <span>Podium Web</span>
                    </label>
                    <a id="export-csv-btn" href="#" onclick="window.location.href=getExportUrl('csv'); return false;" class="px-3 py-1.5 rounded-md bg-green-700 hover:bg-green-600 text-white font-semibold text-xs transition flex items-center gap-1.5 border border-green-600">
                        <i class="fa-solid fa-file-csv text-xs" aria-hidden="true"></i>
                        <span>CSV</span>
                    </a>
                    <a id="export-xlsx-btn" href="#" onclick="window.location.href=getExportUrl('xlsx'); return false;" class="px-3 py-1.5 rounded-md bg-green-700 hover:bg-green-600 text-white font-semibold text-xs transition flex items-center gap-1.5 border border-green-600">
                        <i class="fa-solid fa-file-excel text-xs" aria-hidden="true"></i>
                        <span>XLSX</span>
                    </a>
                    <button type="button" id="btn-download-json" onclick="downloadOfflineJsonBackup()" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-1.5 transition" title="Download backup snapshot peserta dan antrean pickup dalam format JSON">
                        <i class="fa-solid fa-file-code text-xs text-slate-300" aria-hidden="true"></i>
                        <span>JSON</span>
                    </button>
                    <a href="{{ route('report.export-html', $event->id) }}" class="px-3 py-1.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition" title="Unduh file HTML statis lengkap dengan data JSON tertanam agar laporan bisa dibuka 100% tanpa koneksi database/server">
                        HTML Offline
                    </a>
                </div>
            </div>

            <!-- Offline Mode & Auto-Sync Status Bar -->
            <div id="offline-status-bar" class="hidden mt-3 bg-slate-950 border border-slate-800 rounded-md px-3.5 py-2.5 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 text-xs">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span id="offline-status-pill" class="px-2 py-0.5 rounded bg-lime-400 text-slate-950 font-bold uppercase tracking-wide text-[10px]">Offline Siap</span>
                    <span id="offline-snapshot-meta" class="text-slate-200 font-medium">Memuat data lokal...</span>
                    <span id="offline-outbox-meta" class="text-slate-300 font-mono">Antrean sync: 0</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="btn-offline-sync-now" onclick="syncOfflineOutbox(false)" class="px-2.5 py-1 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition">
                        Sync Sekarang
                    </button>
                    <button type="button" id="btn-offline-refresh-snap" onclick="refreshOfflineSnapshot()" class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 font-semibold text-xs transition">
                        Update Data Lokal
                    </button>
                    <button type="button" onclick="downloadOfflineJsonBackup()" class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 font-semibold text-xs transition">
                        Download JSON
                    </button>
                </div>
                <div id="offline-sync-notice" class="hidden w-full pt-2 mt-0.5 border-t border-slate-800 text-amber-300 font-medium leading-relaxed"></div>
            </div>

            <!-- Sticky Quick Search, Filter Toggle & View Mode Switcher -->
            <div id="report-quick-bar" class="mt-4 sticky top-[68px] z-20 bg-slate-900 border border-slate-800 p-2 rounded-lg shadow-md flex flex-wrap sm:flex-nowrap items-center gap-2">
                <div class="relative flex-1 min-w-[180px]">
                    <svg class="w-4 h-4 absolute left-3 top-3 text-slate-400 pointer-events-none" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" id="quick-search-input" autocomplete="off" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, BIB, email, HP, atau ID…" aria-label="Cari peserta"
                        class="w-full min-h-[40px] bg-slate-950 border border-slate-800 rounded-md pl-9 pr-8 py-2 text-xs font-medium text-white placeholder-slate-400 focus-visible:ring-2 focus-visible:ring-slate-500 focus:outline-none transition-colors">
                    <button type="button" id="quick-search-clear" onclick="clearQuickSearch()" aria-label="Bersihkan pencarian" class="{{ !empty($filters['search']) ? '' : 'hidden' }} absolute right-2 top-2 text-slate-300 hover:text-white text-xs font-bold bg-slate-800 rounded w-6 h-6 flex items-center justify-center transition">
                        <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                    <button type="button" id="toggle-filters-btn" onclick="toggleReportFilters()" aria-expanded="false" aria-controls="report-filters" class="inline-flex items-center gap-1.5 min-h-[40px] px-3 py-1.5 rounded-md bg-slate-950 hover:bg-slate-800 text-slate-200 text-xs font-semibold transition border border-slate-800">
                        <i id="toggle-filters-icon" class="fa-solid fa-sliders text-xs text-slate-300" aria-hidden="true"></i>
                        <span id="toggle-filters-text">Filter</span>
                        <span id="active-filters-count" class="hidden px-1.5 py-0.5 rounded bg-yellow-500 text-slate-950 text-[10px] font-mono font-bold">0</span>
                    </button>

                    <!-- View Mode Switcher -->
                    <div class="flex items-center gap-1 bg-slate-950 p-1 rounded-md border border-slate-800 shrink-0">
                        <button type="button" id="btn-view-mode-list" onclick="setTableViewMode('list')" class="px-2.5 py-1.5 rounded-md text-xs font-semibold transition flex items-center gap-1.5 bg-slate-800 text-white" title="Tampilan List Ringkas">
                            <i class="fa-solid fa-list-ul text-xs" aria-hidden="true"></i>
                            <span class="text-[11px] uppercase tracking-wider">List</span>
                        </button>
                        <button type="button" id="btn-view-mode-stacked" onclick="setTableViewMode('stacked')" class="px-2.5 py-1.5 rounded-md text-xs font-semibold transition flex items-center gap-1.5 text-slate-400 hover:text-white" title="Tampilan Kartu">
                            <i class="fa-solid fa-table-cells-large text-xs" aria-hidden="true"></i>
                            <span class="text-[11px] uppercase tracking-wider">Kartu</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Collapsible Advanced Filter Form -->
            <form id="report-filters" class="hidden mt-3 p-3.5 rounded-lg bg-slate-950 border border-slate-800 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                <input type="hidden" name="search" id="report-search-hidden" value="{{ $filters['search'] ?? '' }}">
                <div>
                    <label class="text-xs font-semibold text-slate-300">Status Pembayaran</label>
                    <select name="payment_status" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        @php
                            $paymentStatus = $filters['payment_status'] ?? 'all';
                            $paymentOptions = ['all' => 'Semua Status', 'pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'expired' => 'Expired', 'cod' => 'COD'];
                        @endphp
                        @foreach($paymentOptions as $val => $label)
                            <option value="{{ $val }}" @selected($paymentStatus === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Status Pengambilan</label>
                    <select name="is_picked_up" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <option value="" @selected(($filters['is_picked_up'] ?? '') === '')>Semua Pickup</option>
                        <option value="0" @selected(($filters['is_picked_up'] ?? '') === '0')>Belum Diambil</option>
                        <option value="1" @selected(($filters['is_picked_up'] ?? '') === '1')>Sudah Diambil</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Jenis Kelamin</label>
                    <select name="gender" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <option value="" @selected(($filters['gender'] ?? '') === '')>Semua Gender</option>
                        <option value="male" @selected(($filters['gender'] ?? '') === 'male')>Laki-laki (Male)</option>
                        <option value="female" @selected(($filters['gender'] ?? '') === 'female')>Perempuan (Female)</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Kategori</label>
                    <select name="category_id" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <option value="">Semua Kategori</option>
                        @foreach($event->categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) ($filters['category_id'] ?? 0) === (int) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <div class="flex justify-between items-center">
                        <label class="text-xs font-semibold text-slate-300">Kupon</label>
                        <button type="button" id="btn-show-coupon-report" class="text-[10px] text-sky-400 hover:underline hidden" onclick="triggerManualCouponReport()">
                            Lihat Laporan
                        </button>
                    </div>
                    <select name="coupon_id" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <option value="" @selected(($filters['coupon_id'] ?? '') === '')>Semua Kupon</option>
                        <option value="without" @selected(($filters['coupon_id'] ?? '') === 'without')>Tanpa Kupon</option>
                        <option value="with" @selected(($filters['coupon_id'] ?? '') === 'with')>Dengan Kupon (Apa Saja)</option>
                        @foreach($coupons as $coupon)
                            <option value="{{ $coupon->id }}" @selected((string)($filters['coupon_id'] ?? '') === (string)$coupon->id)>{{ $coupon->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Add-on</label>
                    <select name="addon" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <option value="" @selected(($filters['addon'] ?? '') === '')>Semua Add-on</option>
                        <option value="with" @selected(($filters['addon'] ?? '') === 'with')>Ada Add-on</option>
                        <option value="without" @selected(($filters['addon'] ?? '') === 'without')>Tanpa Add-on</option>
                        @if(!empty($event->addons) && (is_array($event->addons) || is_object($event->addons)))
                            @foreach($event->addons as $addon)
                                @php 
                                    $addonName = is_array($addon) ? ($addon['name'] ?? null) : (is_object($addon) ? ($addon->name ?? ($addon['name'] ?? null)) : $addon); 
                                @endphp
                                @if($addonName)
                                    <option value="{{ $addonName }}" @selected(($filters['addon'] ?? '') === $addonName)>{{ $addonName }}</option>
                                @endif
                            @endforeach
                        @endif
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Ukuran Jersey</label>
                    <select name="jersey_size" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <option value="" @selected(($filters['jersey_size'] ?? '') === '')>Semua Ukuran</option>
                        @foreach(['XXS','XS','S','M','L','XL','2XL','3XL','4XL','5XL'] as $jsz)
                            <option value="{{ $jsz }}" @selected(($filters['jersey_size'] ?? '') === $jsz)>{{ $jsz }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Kelompok Umur</label>
                    <select name="age_group" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <option value="" @selected(($filters['age_group'] ?? '') === '')>Semua Kelompok</option>
                        <option value="Kids 6-12" @selected(($filters['age_group'] ?? '') === 'Kids 6-12')>Kids (6-12)</option>
                        <option value="Pelajar 13-17" @selected(($filters['age_group'] ?? '') === 'Pelajar 13-17')>Pelajar (13-17)</option>
                        <option value="Umum" @selected(($filters['age_group'] ?? '') === 'Umum')>Umum (18-39)</option>
                        <option value="Master" @selected(($filters['age_group'] ?? '') === 'Master')>Master (40-44)</option>
                        <option value="Master 45+" @selected(($filters['age_group'] ?? '') === 'Master 45+')>Master 45+ (45-49)</option>
                        <option value="50+" @selected(($filters['age_group'] ?? '') === '50+')>50+ (&gt;= 50)</option>
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Umur Min / Max</label>
                    <div class="flex gap-2">
                        <input type="number" name="min_age" value="{{ $filters['min_age'] ?? '' }}" placeholder="Min" min="1" max="150" class="mt-1 w-1/2 rounded-md bg-slate-950 border border-slate-800 px-2 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <input type="number" name="max_age" value="{{ $filters['max_age'] ?? '' }}" placeholder="Max" min="1" max="150" class="mt-1 w-1/2 rounded-md bg-slate-950 border border-slate-800 px-2 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Rentang Tanggal</label>
                    <div class="flex gap-2">
                        <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="mt-1 w-1/2 rounded-md bg-slate-950 border border-slate-800 px-2 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="mt-1 w-1/2 rounded-md bg-slate-950 border border-slate-800 px-2 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-300">Per Halaman</label>
                    <select name="per_page" class="mt-1 w-full rounded-md bg-slate-950 border border-slate-800 px-3 py-1.5 text-xs text-white outline-none focus:border-slate-600">
                        @foreach([10,25,50,100] as $pp)
                            <option value="{{ $pp }}" @selected((int) ($filters['per_page'] ?? 25) === $pp)>{{ $pp }} data</option>
                        @endforeach
                    </select>
                </div>

                <!-- Action Buttons Row -->
                <div class="sm:col-span-2 md:col-span-3 lg:col-span-4 flex flex-wrap items-center justify-between gap-2 mt-2 pt-3 border-t border-slate-800">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs border border-slate-700 transition">
                            Terapkan Filter
                        </button>
                        <button id="report-reset" type="button" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 font-semibold text-xs transition border border-slate-800">
                            Reset Filter
                        </button>
                    </div>
                    <button type="button" onclick="toggleReportFilters(false)" class="px-3 py-1.5 rounded-md text-xs font-semibold text-slate-300 hover:text-white transition">
                        Tutup Panel Filter
                    </button>
                </div>
            </form>

            <!-- Participants Table -->
            <div id="participants-table-wrapper" class="mt-4 overflow-x-auto border border-slate-800 rounded-lg view-mode-list">
                <table class="min-w-full text-xs">
                    <thead class="bg-slate-900 text-slate-300 border-b border-slate-800">
                        <tr>
                            <th class="text-left font-semibold px-3 py-2.5">Nama</th>
                            <th class="text-left font-semibold px-3 py-2.5">Email</th>
                            <th class="text-left font-semibold px-3 py-2.5">No Telp</th>
                            <th class="text-left font-semibold px-3 py-2.5">Jersey</th>
                            <th class="text-left font-semibold px-3 py-2.5">No BIB</th>
                            <th class="text-left font-semibold px-3 py-2.5 max-w-[180px]">Addons</th>
                            <th class="text-left font-semibold px-3 py-2.5">Tanggal Registrasi</th>
                            <th class="text-left font-semibold px-3 py-2.5">Status Pembayaran</th>
                            <th class="text-left font-semibold px-3 py-2.5">Bukti</th>
                            <th class="text-left font-semibold px-3 py-2.5 text-center">Picked Up</th>
                            <th class="text-left font-semibold px-3 py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="participants-tbody" class="divide-y divide-slate-800">
                        @foreach($participants as $p)
                            <tr class="participant-row hover:bg-slate-900/40 cursor-pointer" onclick="if(!event.target.closest('button') && !event.target.closest('a') && !event.target.closest('select') && !event.target.closest('.no-click')) openDetailModalFromRow(this)" data-json="{{ json_encode($p) }}">
                                <td class="px-3 py-2 font-semibold text-white">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Nama</span>
                                    <span class="cell-value text-right md:text-left font-bold text-white text-xs sm:text-sm">{{ $p->name }}</span>
                                </td>
                                <td class="px-3 py-2 text-slate-200">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Email</span>
                                    <span class="cell-value text-right md:text-left break-all text-xs text-slate-300">{{ $p->email }}</span>
                                </td>
                                <td class="px-3 py-2 text-slate-300">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">No Telp</span>
                                    <span class="cell-value text-right md:text-left font-mono text-xs">{{ $p->phone ?? '-' }}</span>
                                </td>
                                <td class="px-3 py-2 text-slate-300">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Jersey</span>
                                    <span class="cell-value text-right md:text-left font-mono font-bold text-xs text-slate-200">{{ $p->jersey_size ?? '-' }}</span>
                                </td>
                                <td class="px-3 py-2 text-slate-300">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">No BIB</span>
                                    @php
                                        $bib = $p->bib_number;
                                        if ($bib && strpos($bib, '-') !== false) {
                                            $parts = explode('-', $bib);
                                            $bib = end($parts);
                                        }
                                    @endphp
                                    <span class="cell-value text-right md:text-left font-mono font-bold text-xs text-white">#{{ $bib ?? '-' }}</span>
                                </td>
                                <td class="px-3 py-2 text-slate-200 max-w-[180px]">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Addons</span>
                                    @php $addons = is_array($p->addons) ? $p->addons : []; @endphp
                                    <span class="cell-value text-right md:text-left block max-w-[180px]">
                                        @if(count($addons) > 0)
                                            <span class="inline-flex flex-wrap gap-1 justify-end md:justify-start max-w-full">
                                                @foreach($addons as $a)
                                                    @php $addonName = is_array($a) ? ($a['name'] ?? '-') : ($a->name ?? '-'); @endphp
                                                    <span class="inline-block max-w-full truncate px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-800 text-slate-200" title="{{ $addonName }}">
                                                        {{ $addonName }}
                                                    </span>
                                                @endforeach
                                            </span>
                                        @else
                                            <span class="text-slate-500">-</span>
                                        @endif
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-slate-300">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Tgl Reg</span>
                                    <span class="cell-value text-right md:text-left text-xs font-mono text-slate-400">{{ \Illuminate\Support\Carbon::parse($p->created_at)->format('d/m/y H:i') }}</span>
                                </td>
                                <td class="px-3 py-2 no-click">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Status</span>
                                    <div class="cell-value text-right md:text-left">
                                        <div class="flex flex-wrap items-center gap-1.5 justify-end md:justify-start">
                                            <select onchange="updatePaymentStatus(this, {{ $p->id }}, this.value)" class="bg-slate-950 border border-slate-800 text-xs font-semibold rounded-md px-2 py-1 text-white focus:outline-none focus:border-slate-600 cursor-pointer">
                                                <option value="paid" @selected($p->payment_status === 'paid')>PAID</option>
                                                <option value="pending" @selected($p->payment_status === 'pending')>PENDING</option>
                                                <option value="cod" @selected($p->payment_status === 'cod')>COD</option>
                                                <option value="failed" @selected($p->payment_status === 'failed')>FAILED</option>
                                                <option value="expired" @selected($p->payment_status === 'expired')>EXPIRED</option>
                                                <option value="cancelled" @selected($p->payment_status === 'cancelled')>CANCELLED</option>
                                            </select>
                                            @if($p->payment_status !== 'paid')
                                                <button type="button"
                                                    onclick="approveParticipantPaid(this, {{ $p->id }})"
                                                    class="px-2 py-1 text-xs rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold transition cursor-pointer"
                                                    title="Approve & Tandai Paid">
                                                    Approve
                                                </button>
                                            @endif
                                        </div>
                                        @if($p->coupon_code)
                                            <div class="mt-0.5 text-[10px] font-mono text-amber-400" title="Kupon dipakai">
                                                Kupon: {{ $p->coupon_code }}
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-2 no-click">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Bukti</span>
                                    <div class="cell-value text-right md:text-left">
                                        @if(!empty($p->payment_proof))
                                            <button type="button"
                                                onclick="openProofPreviewModal('{{ asset('storage/' . $p->payment_proof) }}', '{{ addslashes($p->name) }}', '{{ $p->public_ref ?? '' }}', '{{ addslashes($p->proof_notes ?? '') }}')"
                                                class="inline-flex items-center gap-1.5 px-2 py-1 text-xs rounded-md bg-emerald-950 border border-emerald-700 text-emerald-300 hover:bg-emerald-900 font-semibold transition cursor-pointer"
                                                title="Lihat Bukti Transfer">
                                                <img src="{{ asset('storage/' . $p->payment_proof) }}" alt="Bukti" class="w-6 h-6 object-cover rounded border border-emerald-700/60" loading="lazy">
                                                <span>Lihat</span>
                                            </button>
                                        @else
                                            <span class="text-slate-500">-</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-2 text-center no-click">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Picked Up</span>
                                    <div class="cell-value text-right md:text-center">
                                        <button type="button" 
                                            onclick="togglePickup(this, {{ $p->id }}, {{ $p->is_picked_up ? 'true' : 'false' }})"
                                            class="px-2 py-1 text-xs rounded-md font-semibold border transition duration-150 {{ $p->is_picked_up ? 'bg-lime-950/50 text-lime-300 border-lime-500/40 hover:bg-lime-900/50' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700' }}">
                                            {{ $p->is_picked_up ? 'Picked Up' : 'Not Picked' }}
                                        </button>
                                        <div class="pickup-by-label mt-0.5 text-[10px] text-slate-400 truncate max-w-[140px] ml-auto md:mx-auto {{ ($p->is_picked_up && !empty($p->picked_up_by)) ? '' : 'hidden' }}" title="{{ $p->picked_up_by ?? '' }}">{{ $p->is_picked_up ? ($p->picked_up_by ?? '') : '' }}</div>
                                    </div>
                                </td>
                                <td class="px-3 py-2 no-click">
                                    <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Aksi</span>
                                    <div class="cell-value text-right md:text-left flex flex-wrap justify-end md:justify-start gap-1.5">
                                        <button type="button" 
                                            onclick="window.rlOpenPodiumModal({ id: {{ $p->id }}, name: {{ Js::from($p->name) }}, bib: {{ Js::from($p->bib_number ?? '') }}, category: {{ Js::from($p->category?->name ?? 'Umum') }}, position: {{ $p->podium_position ? (int) $p->podium_position : 'null' }}, group: {{ Js::from($p->podium_group ?? '') }}, label: {{ Js::from($p->podium_label ?? '') }}, time: {{ Js::from($p->formatted_result_time ?? '') }} })"
                                            class="px-2 py-1 text-xs rounded-md font-semibold border transition {{ $p->podium_position ? 'bg-lime-400 text-slate-950 border-lime-400 hover:bg-lime-300' : 'bg-slate-800 hover:bg-slate-700 text-slate-200 border-slate-700' }}">
                                            {{ $p->podium_position ? 'Juara '.$p->podium_position : 'Juara' }}
                                        </button>
                                        <button type="button" 
                                            onclick="openDetailModalFromRow(this.closest('tr'))"
                                            class="px-2.5 py-1 text-xs rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-semibold transition">
                                            Detail
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if($participants->isEmpty())
                            <tr>
                                <td colspan="10" class="px-4 py-8 text-center text-slate-400">Tidak ada data peserta yang cocok.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Pagination & Meta -->
            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-slate-800">
                <div id="participants-meta" class="text-xs text-slate-400">
                    Menampilkan <span class="font-mono">{{ $participants->count() }}</span> dari <span class="font-mono">{{ $participants->total() }}</span> peserta
                </div>
                <div id="participants-pagination" class="flex flex-wrap gap-1.5 justify-start sm:justify-end"></div>
            </div>
        </div>

        <!-- Coupon Usage Card -->
        <div class="bg-card border border-slate-800 rounded-lg p-5">
            <div class="pb-3 border-b border-slate-800">
                <h2 class="font-brand-heading text-base font-bold text-white">Kupon Terpakai</h2>
                <p class="text-xs text-slate-400 mt-0.5">Berdasarkan transaksi paid dan pending</p>
            </div>

            <div class="mt-4 overflow-x-auto border border-slate-800 rounded-lg">
                <table class="min-w-full text-xs">
                    <thead class="bg-slate-900 text-slate-300 border-b border-slate-800 hidden md:table-header-group">
                        <tr>
                            <th class="text-left font-semibold px-4 py-2.5">Kode Kupon</th>
                            <th class="text-right font-semibold px-4 py-2.5">Jumlah Digunakan</th>
                            <th class="text-right font-semibold px-4 py-2.5">Total Diskon</th>
                        </tr>
                    </thead>
                    <tbody id="coupon-tbody" class="divide-y divide-slate-800">
                        @foreach($couponUsage as $c)
                            <tr class="hover:bg-slate-900/40 block md:table-row border-b border-slate-800 md:border-none mb-3 md:mb-0 bg-slate-950/20 md:bg-transparent rounded-md md:rounded-none p-3 md:p-0">
                                <td class="px-4 py-2 md:py-2.5 font-mono font-bold text-white block md:table-cell flex justify-between items-center md:block">
                                    <span class="md:hidden text-slate-400 font-bold text-xs uppercase">Kode</span>
                                    <span class="text-right md:text-left">{{ $c->code }}</span>
                                </td>
                                <td class="px-4 py-2 md:py-2.5 text-slate-200 block md:table-cell flex justify-between items-center md:block text-right">
                                    <span class="md:hidden text-slate-400 font-bold text-xs uppercase text-left">Dipakai</span>
                                    <span>{{ number_format((int) $c->total_transactions) }} kali</span>
                                </td>
                                <td class="px-4 py-2 md:py-2.5 text-slate-200 block md:table-cell flex justify-between items-center md:block text-right">
                                    <span class="md:hidden text-slate-400 font-bold text-xs uppercase text-left">Total Diskon</span>
                                    <span>Rp {{ number_format((float) $c->total_discount, 0, ',', '.') }}</span>
                                </td>
                            </tr>
                        @endforeach
                        @if($couponUsage->isEmpty())
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-slate-400">Belum ada kupon yang terpakai.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Mobile Floating Search Dock (accessible anywhere while scrolling) -->
    <div id="mobile-floating-search-dock"
        class="md:hidden fixed inset-x-3 bottom-3 z-40 hidden bg-slate-900 border border-slate-700 rounded-lg p-2 shadow-xl transition-opacity duration-150"
        style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));">
        <div class="flex items-center gap-1.5">
            <div class="relative flex-1 min-w-0">
                <svg class="w-4 h-4 absolute left-3 top-3.5 text-slate-400 pointer-events-none" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                <input type="text" id="floating-search-input" autocomplete="off" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, BIB, HP…" aria-label="Cari peserta cepat"
                    class="w-full min-h-[44px] bg-slate-950 border border-slate-800 rounded-md pl-9 pr-8 py-2 text-xs font-medium text-white placeholder-slate-400 focus-visible:ring-2 focus-visible:ring-slate-500 focus:outline-none">
                <button type="button" id="floating-search-clear" onclick="clearQuickSearch()" aria-label="Bersihkan pencarian"
                    class="{{ !empty($filters['search']) ? '' : 'hidden' }} absolute right-2 top-2.5 text-slate-300 hover:text-white text-xs font-bold bg-slate-800 rounded w-6 h-6 flex items-center justify-center">
                    <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                </button>
            </div>
            <button type="button" onclick="openFiltersFromFloatingDock()" aria-label="Buka filter lanjutan"
                class="relative shrink-0 min-h-[44px] px-3 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 inline-flex items-center gap-1.5">
                <i class="fa-solid fa-sliders text-xs" aria-hidden="true"></i>
                <span>Filter</span>
                <span id="floating-filter-count" class="hidden px-1.5 py-0.5 rounded bg-yellow-500 text-slate-950 text-[10px] font-mono font-bold">0</span>
            </button>
            <button type="button" onclick="openQrScanModal()" aria-label="Scan QR"
                class="shrink-0 min-h-[44px] min-w-[44px] px-2.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white inline-flex items-center justify-center">
                <i class="fa-solid fa-qrcode text-sm" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</div>

<div id="report-modals-root" class="rep-modals-root">
<!-- Doorprize Modal -->
<div id="doorprizeModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-950/80 transition-opacity" onclick="closeDoorprizeModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4 text-center">
            <div id="doorprizeModalCard" class="rep-modal-card relative transform overflow-hidden rounded-lg bg-slate-900 border border-slate-800 text-left shadow-xl transition-all w-full max-w-4xl p-6">
                
                <!-- Action Controls -->
                <div class="absolute top-4 right-4 flex items-center gap-2 z-30">
                    <button type="button" onclick="toggleDoorprizeFullscreen()" class="p-1.5 rounded-md hover:bg-slate-800 text-slate-300 hover:text-white transition" title="Toggle Fullscreen">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" id="fullscreenIcon">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4" />
                        </svg>
                    </button>
                    <button type="button" onclick="closeDoorprizeModal()" class="p-1.5 rounded-md hover:bg-slate-800 text-slate-300 hover:text-white transition" title="Tutup">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Header -->
                <div class="mb-5 pb-3 border-b border-slate-800">
                    <h3 class="font-brand-heading text-xl font-bold text-white flex items-center gap-2">
                        <span>Undian Doorprize Peserta</span>
                    </h3>
                    <p class="text-xs text-slate-300 mt-1">Mengundi pemenang secara acak dari peserta berstatus lunas (Paid) untuk event <strong>{{ $event->name }}</strong>.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <!-- Main Draw Screen (2 Cols) -->
                    <div class="lg:col-span-2 flex flex-col justify-between bg-slate-950 border border-slate-800 rounded-lg p-5">
                        
                        <!-- Draw Name Input -->
                        <div class="mb-4">
                            <label class="block text-xs font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Nama Undian / Hadiah</label>
                            <input type="text" id="doorprizeDrawName" placeholder="Masukkan nama undian (misal: Sepeda Lipat, Smartwatch, Voucher)" class="w-full px-3 py-2 rounded-md border border-slate-800 bg-slate-900 text-white text-xs focus:outline-none focus:border-slate-600 placeholder-slate-400 transition">
                        </div>

                        <!-- Draw Display Board -->
                        <div class="flex flex-col items-center justify-center min-h-[220px] text-center">
                            <div id="doorprizeDrawBoard" class="w-full flex flex-col items-center justify-center p-6 rounded-lg bg-slate-900 border border-slate-800 transition-colors">
                                
                                <!-- Placeholder -->
                                <div id="doorprizePlaceholder" class="text-slate-300 flex flex-col items-center gap-2">
                                    <i class="fa-solid fa-gift text-4xl text-slate-400 mb-1"></i>
                                    <p class="text-xs font-semibold tracking-wide uppercase">Siap untuk memutar undian doorprize</p>
                                </div>

                                <!-- Live Spin State -->
                                <div id="doorprizeLiveSpin" class="hidden w-full space-y-3">
                                    <div class="text-xs font-bold uppercase tracking-wider text-sky-400" id="liveDrawName"></div>
                                    <div class="text-6xl font-extrabold text-white tracking-widest font-mono select-none" id="liveBib">0</div>
                                    <div class="text-xs text-slate-300 font-medium" id="liveStatus">Memutar acak nomor peserta...</div>
                                </div>

                                <!-- Winner State -->
                                <div id="doorprizeWinner" class="hidden w-full space-y-4">
                                    <div class="rep-badge-ok inline-flex items-center gap-1.5 px-3 py-1 rounded text-xs font-bold uppercase tracking-wider">
                                        Pemenang Terpilih
                                    </div>
                                    <div class="text-sm font-bold text-amber-400 uppercase tracking-wider" id="winnerDrawName"></div>
                                    <div>
                                        <div class="text-7xl font-extrabold text-white tracking-widest font-mono" id="winnerBib">0</div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Exclude winners checkbox -->
                        <div class="mt-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 px-1">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer hover:text-white transition">
                                <input type="checkbox" id="doorprizeExcludeWinners" checked class="rounded border-slate-700 bg-slate-900 text-lime-400 focus:ring-0 cursor-pointer">
                                Saring pemenang yang sudah terpilih sebelumnya
                            </label>
                            <div class="text-xs text-slate-400">
                                Total Peserta Paid: <span id="doorprizeTotalPaid" class="font-bold font-mono text-white">-</span>
                            </div>
                        </div>

                        <!-- Action Controls -->
                        <div class="mt-5 flex gap-2.5">
                            <button type="button" id="btnStartDoorprize" onclick="startDoorprizeDraw()" class="flex-1 py-3 bg-lime-400 hover:bg-lime-300 text-slate-950 rounded-md font-bold text-xs tracking-wider uppercase transition flex items-center justify-center gap-1.5">
                                <span>Mulai Undian</span>
                            </button>
                            <button type="button" id="btnStopDoorprize" onclick="stopDoorprizeDraw()" disabled class="flex-1 py-3 bg-slate-800 text-slate-300 border border-slate-700 rounded-md font-bold text-xs tracking-wider uppercase transition cursor-not-allowed flex items-center justify-center gap-1.5">
                                <span>Hentikan Undian</span>
                            </button>
                        </div>

                    </div>

                    <!-- Winner History Sidebar -->
                    <div id="doorprizeHistorySidebar" class="flex flex-col bg-slate-950 border border-slate-800 rounded-lg p-4 h-[380px] lg:h-auto">
                        <div class="flex justify-between items-center mb-3 pb-2 border-b border-slate-800">
                            <h4 class="text-xs font-bold uppercase text-slate-300 tracking-wider">Daftar Pemenang Terpilih</h4>
                            <button type="button" onclick="clearDoorprizeWinners()" class="text-[11px] text-rose-400 hover:underline font-bold transition">Reset</button>
                        </div>

                        <!-- Scrollable Winner List -->
                        <div id="doorprizeWinnerList" class="flex-1 overflow-y-auto space-y-2 pr-1 text-left text-xs">
                            <div class="text-xs text-slate-400 text-center py-8">Belum ada pemenang yang ditarik.</div>
                        </div>

                        <!-- Export Button -->
                        <button type="button" onclick="exportDoorprizeWinners()" class="mt-3 w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-md text-xs font-semibold transition flex items-center justify-center gap-1.5 border border-slate-700">
                            <span>Unduh Pemenang (CSV)</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="edit-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-950/80 p-4" style="z-index: 9998;">
    <div class="rep-modal-card bg-slate-900 w-full max-w-lg rounded-lg border border-slate-800 shadow-xl overflow-hidden">
        <div class="flex items-center justify-between p-4 border-b border-slate-800 bg-slate-950">
            <h3 class="font-brand-heading text-base font-bold text-white">Edit Peserta</h3>
            <button type="button" onclick="closeEditModal()" class="text-slate-300 hover:text-white p-1 rounded-md hover:bg-slate-800 transition" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <form id="edit-form" method="POST" enctype="multipart/form-data" class="p-5 space-y-4 text-xs">
            @csrf
            <input type="hidden" name="participant_id" id="edit-participant-id">
            
            <div>
                <label class="block text-slate-300 mb-1 font-semibold">Nama Peserta</label>
                <div id="edit-name" class="text-sm font-bold text-white"></div>
            </div>

            <div>
                <label class="block text-slate-300 mb-1.5 font-semibold">Status Approved</label>
                <select name="isApproved" id="edit-isApproved" class="w-full bg-slate-950 border border-slate-800 rounded-md px-3 py-2 text-xs text-white focus:outline-none focus:border-slate-600">
                    <option value="1">Yes (Approved)</option>
                    <option value="0">No (Not Approved)</option>
                </select>
            </div>

            <div>
                <label class="block text-slate-300 mb-1.5 font-semibold">Target Time</label>
                <input type="text" name="target_time" id="edit-target-time" class="w-full bg-slate-950 border border-slate-800 rounded-md px-3 py-2 text-xs text-white font-mono focus:outline-none focus:border-slate-600" placeholder="HH:MM:SS">
            </div>

            <div>
                <label class="block text-slate-300 mb-1.5 font-semibold">Foto</label>
                <div class="flex items-center gap-3">
                    <img id="edit-photo-preview" src="" class="w-14 h-14 object-cover rounded-md bg-slate-800 border border-slate-700 hidden">
                    <input type="file" name="photo" id="edit-photo" class="w-full bg-slate-950 border border-slate-800 rounded-md px-3 py-1.5 text-xs text-slate-200">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-800 flex justify-end gap-2">
                <button type="button" onclick="closeEditModal()" class="px-3.5 py-2 rounded-md bg-slate-800 text-slate-200 border border-slate-700 hover:bg-slate-700 transition font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 transition font-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Detail Modal -->
<div id="detail-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-950/80 p-4" style="z-index: 9998;">
    <div class="rep-modal-card bg-slate-900 w-full max-w-2xl rounded-lg border border-slate-800 shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
        <!-- Header -->
        <div class="flex items-center justify-between p-4 border-b border-slate-800 bg-slate-950">
            <div>
                <h3 class="font-brand-heading text-base font-bold text-white">Detail Lengkap Peserta</h3>
                <div class="flex items-center gap-2 text-xs text-slate-300 mt-0.5">
                    <span>No. Registrasi: <span id="dm-public-ref" class="font-mono font-bold text-amber-300 select-all cursor-pointer hover:underline" onclick="copyDmRef()" title="Klik untuk salin">-</span></span>
                    <span class="text-slate-400">·</span>
                    <span>ID: <span id="dm-participant-id" class="font-mono text-slate-200">-</span></span>
                </div>
            </div>
            <button type="button" onclick="closeDetailModal()" class="text-slate-300 hover:text-white p-1 rounded-md hover:bg-slate-800 transition" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <!-- Content -->
        <div class="p-5 overflow-y-auto space-y-5 text-xs text-slate-300">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Personal Info -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 pb-1.5 border-b border-slate-800">Informasi Pribadi</h4>
                    <div>
                        <div class="text-[11px] text-slate-400">Nama Lengkap</div>
                        <div class="text-white font-semibold text-sm mt-0.5" id="dm-name">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">ID Card (KTP/SIM)</div>
                        <div class="text-white font-mono mt-0.5" id="dm-id-card">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Gender & Tanggal Lahir</div>
                        <div class="text-white capitalize mt-0.5" id="dm-gender">-</div>
                        <div class="text-slate-400 text-[11px]" id="dm-dob">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Email & No. Telp</div>
                        <div class="text-white break-all mt-0.5" id="dm-email">-</div>
                        <div class="text-white font-mono" id="dm-phone">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Kontak Darurat</div>
                        <div class="text-white mt-0.5" id="dm-emergency">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Alamat Lengkap</div>
                        <div class="text-white mt-0.5" id="dm-address">-</div>
                    </div>
                </div>

                <!-- Race Info -->
                <div class="space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 pb-1.5 border-b border-slate-800">Informasi Lomba</h4>
                    <div>
                        <div class="text-[11px] text-slate-400">Kategori Lomba</div>
                        <div class="text-white font-bold mt-0.5" id="dm-category">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Nomor BIB</div>
                        <div class="text-white font-mono text-base font-bold mt-0.5" id="dm-bib">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Nama di BIB</div>
                        <div class="text-white font-semibold mt-0.5" id="dm-bib-name">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Ukuran Jersey & Gol. Darah</div>
                        <div class="text-white font-bold mt-0.5" id="dm-jersey">-</div>
                        <div class="text-slate-400 text-[11px]" id="dm-blood-type">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Riwayat Penyakit / Alergi</div>
                        <div class="text-white whitespace-pre-line mt-0.5" id="dm-medical-history">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Kelompok Umur</div>
                        <div class="text-white font-medium mt-0.5" id="dm-age-group">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Target Waktu</div>
                        <div class="text-white font-mono mt-0.5" id="dm-target-time">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Status Pengambilan Race Pack</div>
                        <div class="flex items-center gap-2 mt-1">
                            <div id="dm-pickup-status">-</div>
                            <button type="button" id="dm-pickup-toggle-btn" class="px-2 py-0.5 text-[10px] rounded-md font-bold bg-slate-800 text-slate-300 border border-slate-700 hover:bg-slate-700 transition">
                                Ubah Status
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PIC & Transaction Info -->
            <div class="pt-4 border-t border-slate-800 grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- PIC Info -->
                <div class="space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 pb-1.5 border-b border-slate-800">Informasi Pemesan (PIC)</h4>
                    <div>
                        <div class="text-[11px] text-slate-400">Nama PIC</div>
                        <div class="text-white font-medium mt-0.5" id="dm-pic-name">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Email & Telepon PIC</div>
                        <div class="text-white break-all mt-0.5" id="dm-pic-email">-</div>
                        <div class="text-white font-mono" id="dm-pic-phone">-</div>
                    </div>
                </div>

                <!-- Transaction Info -->
                <div class="space-y-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 pb-1.5 border-b border-slate-800">Detail Transaksi</h4>
                    <div>
                        <div class="text-[11px] text-slate-400">No. Registrasi / Invoice</div>
                        <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-amber-300 font-mono font-bold text-xs select-all" id="dm-trx-ref">-</span>
                            <button type="button" onclick="copyDmRef()" class="px-2 py-0.5 text-[10px] rounded bg-slate-800 text-slate-300 border border-slate-700 hover:bg-slate-700 transition">Salin</button>
                        </div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Tanggal Transaksi</div>
                        <div class="text-white font-mono mt-0.5" id="dm-trx-date">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Metode & Kupon</div>
                        <div class="text-white uppercase font-mono mt-0.5" id="dm-payment-method">-</div>
                        <div class="text-amber-400 font-mono text-[11px]" id="dm-coupon">-</div>
                    </div>
                    <div>
                        <div class="text-[11px] text-slate-400">Status Pembayaran</div>
                        <div class="inline-flex mt-1" id="dm-payment-status">-</div>
                    </div>
                </div>
            </div>

            <!-- Addons Info -->
            <div class="pt-4 border-t border-slate-800">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Add-on Terpilih</h4>
                <div id="dm-addons" class="bg-slate-950/60 p-3 rounded-md border border-slate-800 space-y-1">
                    -
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="bg-slate-950 px-5 py-3 flex justify-end border-t border-slate-800">
            <button type="button" onclick="closeDetailModal()" class="px-4 py-1.5 rounded-md bg-slate-800 text-slate-200 border border-slate-700 hover:bg-slate-700 transition text-xs font-semibold">Tutup</button>
        </div>
    </div>
</div>

<!-- Global Staff Identity Modal -->
<div id="staffIdentityModal" class="fixed inset-0 z-50 hidden overflow-y-auto" style="z-index: 10000;" aria-labelledby="staff-modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 py-8">
        <div class="fixed inset-0 bg-slate-950/80" onclick="closeStaffIdentityModal()"></div>
        <div class="rep-modal-card relative z-10 w-full max-w-md bg-slate-900 border border-slate-800 rounded-lg p-5 shadow-xl">
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-800">
                <div>
                    <h3 id="staff-modal-title" class="font-brand-heading text-base font-bold text-white">Identitas Petugas &amp; Meja</h3>
                    <p id="staff-modal-desc" class="text-xs text-slate-300 mt-1 leading-relaxed">Nama petugas dan meja otomatis dicatat setiap kali Anda menandai pengambilan racepack lewat tabel, detail peserta, maupun Scan QR.</p>
                </div>
                <button type="button" onclick="closeStaffIdentityModal()" class="text-slate-300 hover:text-white p-1 rounded-md hover:bg-slate-800 transition" aria-label="Tutup">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <form id="staff-identity-form" onsubmit="submitStaffIdentityForm(event)" class="mt-4 space-y-3.5">
                <div>
                    <label for="global-staff-desk-input" class="block text-xs font-semibold text-slate-200 mb-1.5">Meja / Loket</label>
                    <input type="text" id="global-staff-desk-input" autocomplete="off" placeholder="Contoh: Meja 1, Loket VIP, atau Gate A"
                        class="w-full bg-slate-950 border border-slate-800 rounded-md px-3 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                </div>
                <div>
                    <label for="global-staff-name-input" class="block text-xs font-semibold text-slate-200 mb-1.5">Nama Petugas</label>
                    <input type="text" id="global-staff-name-input" autocomplete="off" placeholder="Contoh: Budi, Rina"
                        class="w-full bg-slate-950 border border-slate-800 rounded-md px-3 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                </div>
                <p class="text-[11px] text-slate-300 leading-relaxed">Tersimpan di perangkat ini. Anda cukup mengisi satu kali dan bisa mengubahnya kapan saja lewat tombol Petugas di atas tabel.</p>

                <div class="pt-2 flex flex-wrap items-center justify-end gap-2">
                    <button type="button" id="btn-skip-staff-identity" onclick="skipStaffIdentityOnce()" class="hidden px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold transition">
                        Lewati (Admin)
                    </button>
                    <button type="button" onclick="closeStaffIdentityModal()" class="px-3 py-2 rounded-md bg-slate-950 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold transition">
                        Batal
                    </button>
                    <button type="submit" id="btn-save-staff-identity" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition">
                        Simpan Identitas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- QR Scan Modal -->
<div id="qrScanModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true" style="z-index: 9998;">
    <div class="fixed inset-0 bg-slate-950/80 transition-opacity" onclick="closeQrScanModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4 text-center">
            <div class="rep-modal-card relative transform overflow-hidden rounded-lg bg-slate-900 border border-slate-800 text-left shadow-xl transition-all w-full max-w-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                        <div>
                            <h3 class="font-brand-heading text-base font-bold text-white">Verifikasi &amp; Scan QR Pickup</h3>
                            <p class="text-xs text-slate-300 mt-0.5">Scan tiket atau masukkan nomor BIB/ID peserta untuk mencatat pengambilan race pack.</p>
                        </div>
                        <button type="button" onclick="closeQrScanModal()" class="text-slate-300 hover:text-white p-1 rounded-md hover:bg-slate-800 transition" aria-label="Tutup">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <!-- Identitas Meja & Petugas -->
                    <div class="mt-3 p-3 rounded-md bg-slate-950 border border-slate-800">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-[11px] font-semibold text-slate-300">Identitas Meja &amp; Petugas (Tercatat di Database)</span>
                            <span id="staff-identity-badge" class="text-[11px] font-mono text-lime-300"></span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" id="staff-desk-input" oninput="saveStaffIdentity('qr')" placeholder="Meja / Loket (cth: Meja 1)" class="w-full bg-slate-900 border border-slate-800 rounded-md px-2.5 py-1.5 text-xs text-white focus:outline-none focus:border-slate-600">
                            <input type="text" id="staff-name-input" oninput="saveStaffIdentity('qr')" placeholder="Nama Petugas (cth: Budi)" class="w-full bg-slate-900 border border-slate-800 rounded-md px-2.5 py-1.5 text-xs text-white focus:outline-none focus:border-slate-600">
                        </div>
                    </div>

                    <!-- Mode Tabs -->
                    <div class="flex gap-1.5 mt-4 p-1 bg-slate-950 rounded-md border border-slate-800">
                        <button type="button" id="tab-qr-camera" onclick="switchQrMode('camera')" class="flex-1 py-1.5 text-xs font-semibold rounded-md bg-slate-800 text-white transition">Kamera Langsung</button>
                        <button type="button" id="tab-qr-file" onclick="switchQrMode('file')" class="flex-1 py-1.5 text-xs font-semibold rounded-md text-slate-400 hover:text-white transition">Upload Foto QR</button>
                        <button type="button" id="tab-qr-manual" onclick="switchQrMode('manual')" class="flex-1 py-1.5 text-xs font-semibold rounded-md text-slate-400 hover:text-white transition">Input Manual</button>
                    </div>

                    <!-- Mode 1: Camera Scanner (Hardware-Accelerated BarcodeDetector + Fast jsQR ROI Fallback) -->
                    <div id="panel-qr-camera" class="mt-4">
                        <div class="rounded-lg overflow-hidden border border-slate-800 bg-black relative">
                            <div id="html5-qr-reader" class="hidden"></div>
                            <video id="qrVideo" class="w-full h-64 sm:h-72 object-cover block" autoplay playsinline muted></video>
                            <canvas id="qrDecodeCanvas" class="hidden"></canvas>
                            <!-- Crisp Static Aim Frame -->
                            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                                <div class="w-48 h-48 sm:w-52 sm:h-52 border-2 border-lime-400/80 rounded-lg" style="box-shadow: 0 0 0 9999px rgba(2, 6, 23, 0.35);"></div>
                            </div>
                            <div id="qrEngineBadge" class="pointer-events-none absolute top-2.5 left-2.5 px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-[10px] font-mono font-semibold text-lime-300">
                                Fast Scanner
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mt-2.5">
                            <select id="qrCameraSelect" onchange="onQrCameraSelectChange()" aria-label="Pilih kamera scanner" class="bg-slate-950 border border-slate-800 rounded-md px-2.5 py-1 text-xs text-slate-200 focus:outline-none focus:border-slate-600 max-w-[190px]">
                                <option value="">Kamera Belakang</option>
                            </select>
                            <div class="flex items-center gap-1.5">
                                <button type="button" id="btnQrTorch" onclick="toggleQrTorch()" class="hidden px-2.5 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-medium text-amber-300 border border-slate-700 transition">Senter: Off</button>
                                <button type="button" id="btnQrStart" onclick="startQrScan()" class="px-2.5 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-medium text-slate-200 border border-slate-700 transition">Mulai Ulang</button>
                                <button type="button" id="btnQrStop" onclick="stopQrScan()" class="px-2.5 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-medium text-slate-200 border border-slate-700 transition">Hentikan</button>
                            </div>
                        </div>
                    </div>

                    <!-- Mode 2: File Upload Scanner -->
                    <div id="panel-qr-file" class="mt-4 hidden">
                        <div class="border-2 border-dashed border-slate-800 hover:border-slate-600 rounded-lg p-6 text-center cursor-pointer bg-slate-950/60 transition" onclick="document.getElementById('qr-file-input').click()">
                            <input type="file" id="qr-file-input" accept="image/*" class="hidden" onchange="handleQrFileScan(this)">
                            <div class="w-10 h-10 rounded-md bg-slate-800 text-slate-300 flex items-center justify-center mx-auto mb-2">
                                <i class="fa-solid fa-image text-sm"></i>
                            </div>
                            <p class="text-xs font-semibold text-white">Klik untuk memilih gambar atau screenshot QR</p>
                            <p class="text-[11px] text-slate-400 mt-1">Mendukung format JPG, PNG, atau WebP</p>
                        </div>
                    </div>

                    <!-- Mode 3: Manual Input -->
                    <div id="panel-qr-manual" class="mt-4 hidden">
                        <form onsubmit="handleQrManualSubmit(event)" class="space-y-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-300 mb-1.5">Nomor BIB / ID Tiket / Nama / No. HP</label>
                                <div class="flex gap-2">
                                    <input type="text" id="qr-manual-input" placeholder="Contoh: 25338, TICKET-12, atau Budi" class="flex-1 bg-slate-950 border border-slate-800 rounded-md px-3 py-2 text-xs text-white focus:outline-none focus:border-slate-600">
                                    <button type="submit" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition">Verifikasi</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Feedback & Verification Result Card (Inline Fallback) -->
                    <div id="qrScanResultCard" class="mt-4 hidden p-3 rounded-lg border text-xs"></div>
                    <div id="qrScanMsg" class="mt-3 text-xs text-slate-300"></div>
                </div>

                <div class="bg-slate-950 px-6 py-3 border-t border-slate-800 flex justify-end">
                    <button type="button" onclick="closeQrScanModal()" class="px-4 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold border border-slate-700 transition">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dedicated Scan Result Popup Modal (Hero Data: Nama, BIB Print, Jersey, Payment) -->
<div id="qrResultPopupModal" class="fixed inset-0 z-50 hidden overflow-y-auto" style="z-index: 10010;" role="dialog" aria-modal="true" aria-labelledby="qrPopupStatusTitle">
    <div class="fixed inset-0 bg-slate-950/85" onclick="closeQrResultPopup()"></div>
    <div class="relative z-10 flex min-h-screen items-center justify-center p-4">
        <div class="rep-modal-card w-full max-w-md bg-slate-900 border border-slate-800 rounded-lg shadow-xl overflow-hidden">
            <!-- Status Banner -->
            <div id="qrPopupHeader" class="rep-popup-header-ok px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <div id="qrPopupStatusTitle" class="font-brand-heading text-base font-bold uppercase tracking-tight">Verifikasi Pickup Berhasil</div>
                    <div id="qrPopupStatusSub" class="text-xs font-semibold mt-0.5">Race pack siap diserahkan ke peserta</div>
                </div>
                <button type="button" onclick="closeQrResultPopup()" aria-label="Tutup hasil scan" class="p-1 rounded-md hover:bg-black/10 transition">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Body: 4 Primary Fields -->
            <div id="qrPopupParticipantBody" class="p-5 space-y-4">
                <!-- Hero BIB (Print BIB Format) -->
                <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 text-center">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nomor Dada (BIB)</div>
                    <div id="qrPopupBib" class="mt-1 text-4xl sm:text-5xl font-mono font-bold text-lime-300 tracking-tight break-all">-</div>
                    <div id="qrPopupRawBib" class="hidden mt-1 text-[11px] font-mono text-slate-400"></div>
                </div>

                <!-- Hero Name -->
                <div class="bg-slate-950 border border-slate-800 rounded-lg px-4 py-3">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Nama Peserta</div>
                    <div id="qrPopupName" class="mt-0.5 text-xl sm:text-2xl font-bold text-white leading-snug break-words">-</div>
                </div>

                <!-- Hero Jersey Size & Payment Status -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-slate-950 border border-slate-800 rounded-lg px-4 py-3 text-center">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Size Jersey</div>
                        <div id="qrPopupJersey" class="mt-1 text-3xl font-mono font-bold text-white">-</div>
                    </div>
                    <div class="bg-slate-950 border border-slate-800 rounded-lg px-4 py-3 text-center flex flex-col justify-center">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pembayaran</div>
                        <div class="mt-1.5">
                            <span id="qrPopupPayment" class="inline-block px-3 py-1 rounded text-sm font-mono font-bold uppercase bg-lime-400 text-slate-950">PAID</span>
                        </div>
                    </div>
                </div>

                <!-- Secondary Info (Category, Addons, Pickup Audit) -->
                <div id="qrPopupExtraBox" class="bg-slate-950 border border-slate-800 rounded-md px-4 py-3 space-y-1.5 text-xs text-slate-200">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-slate-400">Kategori</span>
                        <span id="qrPopupCategory" class="font-semibold text-white text-right">-</span>
                    </div>
                    <div id="qrPopupAddonsRow" class="hidden flex items-start justify-between gap-2">
                        <span class="text-slate-400 shrink-0">Addons</span>
                        <span id="qrPopupAddons" class="font-medium text-slate-200 text-right">-</span>
                    </div>
                    <div id="qrPopupAuditRow" class="hidden pt-1.5 mt-1.5 border-t border-slate-800 text-amber-300 font-medium leading-relaxed"></div>
                </div>
            </div>

            <!-- Error-only Body (404 Not Found / Network Error) -->
            <div id="qrPopupErrorBody" class="hidden p-5">
                <p id="qrPopupErrorText" class="text-sm text-slate-200 leading-relaxed"></p>
            </div>

            <!-- Action Footer -->
            <div class="px-5 py-3.5 bg-slate-950 border-t border-slate-800 flex items-center gap-2">
                <button type="button" id="btnQrNextScan" onclick="closeQrResultPopup()" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                    Scan Berikutnya (Enter / Spasi)
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Coupon Report Modal -->
<div id="coupon-report-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-950/80 p-4" style="z-index: 9998;">
    <div class="rep-modal-card bg-slate-900 w-full max-w-2xl rounded-lg border border-slate-800 shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between p-4 border-b border-slate-800 bg-slate-950">
            <div>
                <h3 class="font-brand-heading text-base font-bold text-white">Laporan Filter Kupon</h3>
                <div class="text-xs text-slate-300 mt-0.5" id="coupon-modal-subtitle"></div>
            </div>
            <button type="button" onclick="closeCouponReportModal()" class="text-slate-300 hover:text-white p-1 rounded-md hover:bg-slate-800 transition" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        
        <div class="p-5 overflow-y-auto space-y-5 text-xs text-slate-300">
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Ringkasan Ukuran Jersey</h4>
                <div id="coupon-jersey-summary" class="flex flex-wrap gap-2"></div>
            </div>

            <div>
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400">Daftar Nomor BIB dan Jersey</h4>
                    <div class="flex items-center gap-2">
                        <label for="couponModalFilterPickup" class="text-xs text-slate-400 font-semibold uppercase">Filter Picked:</label>
                        <select id="couponModalFilterPickup" onchange="filterCouponModalTable()" class="bg-slate-950 border border-slate-800 rounded-md px-2.5 py-1 text-xs text-white focus:outline-none">
                            <option value="all">Semua Status</option>
                            <option value="1">Picked Up</option>
                            <option value="0">Not Picked</option>
                        </select>
                    </div>
                </div>
                <div class="overflow-x-auto border border-slate-800 rounded-lg">
                    <table class="min-w-full text-xs">
                        <thead class="bg-slate-900 text-slate-300 border-b border-slate-800">
                            <tr>
                                <th class="text-left font-semibold px-3 py-2">Nama</th>
                                <th class="text-left font-semibold px-3 py-2">Nomor BIB</th>
                                <th class="text-left font-semibold px-3 py-2">Ukuran Jersey</th>
                                <th class="text-left font-semibold px-3 py-2">Status Picked</th>
                            </tr>
                        </thead>
                        <tbody id="coupon-participants-tbody" class="divide-y divide-slate-800"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="bg-slate-950 px-5 py-3 flex justify-end border-t border-slate-800">
            <button type="button" onclick="closeCouponReportModal()" class="px-4 py-1.5 rounded-md bg-slate-800 text-slate-200 border border-slate-700 hover:bg-slate-700 transition text-xs font-semibold">Tutup</button>
        </div>
    </div>
</div>

<!-- Activity Log Modal -->
<div id="activityLogModal" class="fixed inset-0 hidden overflow-y-auto p-3 sm:p-4" style="z-index: 10005;">
    <div class="fixed inset-0 bg-slate-950/80" onclick="closeActivityLogModal()"></div>
    <div class="flex min-h-full items-center justify-center relative pointer-events-none">
        <div class="rep-modal-card pointer-events-auto relative bg-slate-900 border border-slate-800 rounded-lg w-full max-w-2xl shadow-xl overflow-hidden flex flex-col max-h-[85vh] text-slate-200">
            <!-- Header -->
            <div class="p-4 border-b border-slate-800 bg-slate-950 flex justify-between items-center shrink-0">
                <div>
                    <h3 class="font-brand-heading text-white font-bold text-sm sm:text-base">
                        Log Aktivitas Operator
                    </h3>
                    <p class="text-[11px] text-slate-300 mt-0.5">Histori scan QR, pengubahan status &amp; approval sesi ini</p>
                </div>
                <button type="button" onclick="closeActivityLogModal()" class="p-1.5 rounded-md bg-slate-800 text-slate-300 hover:text-white border border-slate-700 flex items-center justify-center transition" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <!-- Sub Header -->
            <div class="p-3 bg-slate-950 border-b border-slate-800 space-y-2.5 shrink-0">
                <div class="flex items-center gap-1.5 p-1 bg-slate-900 rounded-md border border-slate-800">
                    <button type="button" id="tab-log-server" onclick="switchActivityLogTab('server')" class="flex-1 py-1.5 px-3 rounded-md text-xs font-semibold bg-slate-800 text-white transition">Semua Petugas (Server)</button>
                    <button type="button" id="tab-log-local" onclick="switchActivityLogTab('local')" class="flex-1 py-1.5 px-3 rounded-md text-xs font-semibold text-slate-300 hover:text-white transition">Perangkat Ini (Lokal)</button>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 justify-between items-center">
                    <div class="relative w-full sm:w-64">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input type="text" id="activity-log-search" oninput="renderActiveLogTab(this.value)" placeholder="Cari BIB / Nama / Petugas..." class="w-full bg-slate-900 border border-slate-800 rounded-md pl-8 pr-3 py-1.5 text-xs text-white placeholder-slate-400 outline-none focus:border-slate-600 transition">
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                        <span id="activity-log-count-summary" class="text-xs text-slate-300 font-mono">0 Log tercatat</span>
                        <button type="button" id="btn-refresh-server-logs" onclick="fetchServerScans()" class="px-2.5 py-1 text-xs rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-semibold transition">
                            Muat Ulang
                        </button>
                        <button type="button" id="btn-clear-local-logs" onclick="clearActivityLogs()" class="hidden px-2.5 py-1 text-xs rounded-md bg-rose-950 hover:bg-rose-900 text-rose-200 border border-rose-800 font-semibold transition flex items-center gap-1">
                            <span>Hapus Log</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="flex-1 overflow-y-auto p-4 space-y-2" id="activity-log-list-container"></div>

            <!-- Footer -->
            <div class="p-3 border-t border-slate-800 bg-slate-950 flex justify-end shrink-0">
                <button type="button" onclick="closeActivityLogModal()" class="px-4 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-semibold text-xs transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
    window.reportSalesChartInstance = null;

    // Theme Management (Dark / Light)
    function applyReportTheme(theme) {
        const isLight = theme === 'light';
        const body = document.body;
        const icon = document.getElementById('theme-toggle-icon');
        const label = document.getElementById('theme-toggle-label');

        if (isLight) {
            body.classList.add('theme-light');
            if (icon) icon.className = 'fa-solid fa-moon text-slate-600';
            if (label) label.textContent = 'Mode Gelap';
            try { localStorage.setItem('ruanglari_report_theme', 'light'); } catch(e) {}
        } else {
            body.classList.remove('theme-light');
            if (icon) icon.className = 'fa-solid fa-sun text-amber-400';
            if (label) label.textContent = 'Mode Terang';
            try { localStorage.setItem('ruanglari_report_theme', 'dark'); } catch(e) {}
        }

        updateSalesChartTheme(isLight);
    }

    function toggleReportTheme() {
        const isLight = document.body.classList.contains('theme-light');
        applyReportTheme(isLight ? 'dark' : 'light');
    }

    function getReportSalesChart() {
        if (window.reportSalesChartInstance && typeof window.reportSalesChartInstance.update === 'function') {
            return window.reportSalesChartInstance;
        }
        if (typeof Chart !== 'undefined' && typeof Chart.getChart === 'function') {
            const existing = Chart.getChart('salesChart');
            if (existing && typeof existing.update === 'function') {
                window.reportSalesChartInstance = existing;
                return existing;
            }
        }
        return null;
    }

    function updateSalesChartTheme(isLight) {
        const chart = getReportSalesChart();
        if (!chart) return;
        const textColor = isLight ? '#475569' : '#94a3b8';
        const gridColor = isLight ? 'rgba(0,0,0,0.06)' : 'rgba(148, 163, 184, 0.15)';

        if (chart.options && chart.options.scales) {
            if (chart.options.scales.x) {
                chart.options.scales.x.ticks.color = textColor;
                chart.options.scales.x.grid.color = gridColor;
            }
            if (chart.options.scales.y) {
                chart.options.scales.y.ticks.color = textColor;
                chart.options.scales.y.grid.color = gridColor;
            }
        }
        if (chart.options && chart.options.plugins && chart.options.plugins.legend && chart.options.plugins.legend.labels) {
            chart.options.plugins.legend.labels.color = isLight ? '#0f172a' : '#e2e8f0';
        }
        chart.update();
    }

    // Auto-init theme preference
    (function() {
        let savedTheme = 'dark';
        try {
            const urlParam = new URLSearchParams(window.location.search).get('theme');
            if (urlParam === 'light' || urlParam === 'dark') {
                savedTheme = urlParam;
            } else {
                savedTheme = (document.documentElement && document.documentElement.dataset && document.documentElement.dataset.rlMode) === 'light' ? 'light' : 'dark';
            }
        } catch(e) {}

        if (savedTheme === 'light') {
            applyReportTheme('light');
        }
    })();

    // Activity Log System
    const activityLogStorageKey = 'report_activity_logs_' + '{{ $event->id }}';

    function getActivityLogs() {
        try {
            const data = localStorage.getItem(activityLogStorageKey);
            return data ? JSON.parse(data) : [];
        } catch(e) {
            return [];
        }
    }

    function updateActivityLogBadge() {
        const logs = getActivityLogs();
        const badge = document.getElementById('activity-log-badge');
        const summary = document.getElementById('activity-log-count-summary');
        if (badge) badge.textContent = logs.length;
        if (summary) summary.textContent = `${logs.length} Log tercatat`;
    }

    function addActivityLog(type, participant, extra = '') {
        if (!participant) return;
        const logs = getActivityLogs();
        
        const now = new Date();
        const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const dateStr = now.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });

        const newLog = {
            id: Date.now() + '_' + Math.random().toString(36).substr(2, 4),
            timestamp: timeStr,
            date: dateStr,
            type: type,
            participant_id: participant.id || participant.participant_id || '-',
            name: participant.name || participant.participant_name || '-',
            bib: participant.bib_number || participant.bib || '-',
            category: participant.category_name || participant.category?.name || '-',
            email: participant.email || '-',
            phone: participant.phone || '-',
            extra: extra
        };

        logs.unshift(newLog);
        if (logs.length > 100) logs.splice(100);

        try {
            localStorage.setItem(activityLogStorageKey, JSON.stringify(logs));
        } catch(e) {}

        updateActivityLogBadge();
    }

    function clearActivityLogs() {
        if (!confirm('Apakah Anda yakin ingin menghapus seluruh riwayat log aktivitas scan/pickup?')) return;
        localStorage.removeItem(activityLogStorageKey);
        updateActivityLogBadge();
        renderActivityLogs();
    }

    function openActivityLogModal() {
        const modal = document.getElementById('activityLogModal');
        if (modal) modal.classList.remove('hidden');
        switchActivityLogTab(activeLogTab || 'server');
    }

    const recentScansEndpoint = "{{ route('report.recent-scans', $event->id) }}" + window.location.search;
    let activeLogTab = 'server';
    let serverScansCache = [];

    function switchActivityLogTab(tab) {
        activeLogTab = tab === 'local' ? 'local' : 'server';
        const btnServer = document.getElementById('tab-log-server');
        const btnLocal = document.getElementById('tab-log-local');
        const btnRefresh = document.getElementById('btn-refresh-server-logs');
        const btnClear = document.getElementById('btn-clear-local-logs');

        if (btnServer && btnLocal) {
            if (activeLogTab === 'server') {
                btnServer.className = 'flex-1 py-1.5 px-3 rounded text-xs font-semibold bg-slate-800 text-white transition';
                btnLocal.className = 'flex-1 py-1.5 px-3 rounded text-xs font-semibold text-slate-400 hover:text-white transition';
            } else {
                btnLocal.className = 'flex-1 py-1.5 px-3 rounded text-xs font-semibold bg-slate-800 text-white transition';
                btnServer.className = 'flex-1 py-1.5 px-3 rounded text-xs font-semibold text-slate-400 hover:text-white transition';
            }
        }
        if (btnRefresh) btnRefresh.classList.toggle('hidden', activeLogTab !== 'server');
        if (btnClear) btnClear.classList.toggle('hidden', activeLogTab !== 'local');

        const query = document.getElementById('activity-log-search')?.value || '';
        if (activeLogTab === 'server') {
            fetchServerScans();
        } else {
            updateActivityLogBadge();
            renderActivityLogs(query);
        }
    }

    function renderActiveLogTab(searchQuery = '') {
        if (activeLogTab === 'server') {
            renderServerScans(searchQuery);
        } else {
            renderActivityLogs(searchQuery);
        }
    }

    function fetchServerScans() {
        const container = document.getElementById('activity-log-list-container');
        if (container && serverScansCache.length === 0) {
            container.innerHTML = '<div class="text-center py-8 text-xs text-slate-400">Memuat riwayat scan dari server...</div>';
        }
        fetch(recentScansEndpoint, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(r => r.json())
        .then(res => {
            if (res && res.success && Array.isArray(res.scans)) {
                serverScansCache = res.scans;
            }
            const query = document.getElementById('activity-log-search')?.value || '';
            renderServerScans(query);
        })
        .catch(() => {
            if (container) {
                container.innerHTML = '<div class="text-center py-8 text-xs text-rose-400">Gagal memuat riwayat scan dari server.</div>';
            }
        });
    }

    function renderServerScans(searchQuery = '') {
        const container = document.getElementById('activity-log-list-container');
        const summary = document.getElementById('activity-log-count-summary');
        if (!container) return;

        const query = (searchQuery || '').toLowerCase().trim();
        const filtered = serverScansCache.filter(item => {
            if (!query) return true;
            return (item.name || '').toLowerCase().includes(query) ||
                   (item.bib || '').toLowerCase().includes(query) ||
                   (item.picked_up_by || '').toLowerCase().includes(query) ||
                   (item.category || '').toLowerCase().includes(query);
        });

        if (summary) summary.textContent = `${filtered.length} Scan terbaru (Server)`;

        if (filtered.length === 0) {
            container.innerHTML = '<div class="text-center py-10 text-xs text-slate-400">Belum ada data pickup tercatat di server.</div>';
            return;
        }

        container.innerHTML = filtered.map(item => `
            <div class="bg-slate-950 border border-slate-800 rounded-md p-3 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                <div>
                    <div class="text-xs font-bold text-white flex flex-wrap items-center gap-2">
                        <span>${item.name}</span>
                        <span class="rep-badge-neutral px-1.5 py-0.5 rounded text-[10px] font-mono font-bold">BIB #${item.bib}</span>
                        <span class="rep-badge-ok px-1.5 py-0.5 rounded text-[10px] font-semibold">Jersey ${item.jersey_size}</span>
                    </div>
                    <div class="text-[11px] text-slate-300 flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-1">
                        <span>${item.category}</span>
                        <span>·</span>
                        <span class="text-lime-300 font-semibold">Petugas/Meja: ${item.picked_up_by}</span>
                    </div>
                </div>
                <div class="text-[11px] font-mono text-slate-300 self-end sm:self-center shrink-0">
                    ${item.picked_up_at}
                </div>
            </div>
        `).join('');
    }

    function closeActivityLogModal() {
        const modal = document.getElementById('activityLogModal');
        if (modal) modal.classList.add('hidden');
    }

    function renderActivityLogs(searchQuery = '') {
        const container = document.getElementById('activity-log-list-container');
        if (!container) return;

        const logs = getActivityLogs();
        const query = (searchQuery || '').toLowerCase().trim();

        const filtered = logs.filter(log => {
            if (!query) return true;
            return (log.name || '').toLowerCase().includes(query) ||
                   (log.bib || '').toLowerCase().includes(query) ||
                   (log.type || '').toLowerCase().includes(query) ||
                   (log.category || '').toLowerCase().includes(query);
        });

        if (filtered.length === 0) {
            container.innerHTML = `
                <div class="text-center py-10 text-slate-400">
                    <i class="fa-solid fa-list-check text-2xl mb-2 text-slate-400 block"></i>
                    <p class="text-xs font-semibold">Belum ada log aktivitas ${query ? 'yang cocok' : 'tercatat'}.</p>
                </div>
            `;
            return;
        }

        container.innerHTML = filtered.map(log => {
            let badgeClass = 'rep-badge-neutral';
            let badgeText = 'ACTIVITY';
            let iconClass = 'fa-info-circle';

            if (log.type === 'pickup_on') {
                badgeClass = 'rep-badge-ok';
                badgeText = 'PICKED UP (Sudah Diambil)';
                iconClass = 'fa-circle-check';
            } else if (log.type === 'pickup_off') {
                badgeClass = 'rep-badge-warn';
                badgeText = 'NOT PICKED (Batal Picked)';
                iconClass = 'fa-rotate-left';
            } else if (log.type === 'qr_scan') {
                badgeClass = 'rep-badge-info';
                badgeText = 'SCAN QR SUCCESS';
                iconClass = 'fa-qrcode';
            } else if (log.type === 'status_update') {
                badgeClass = 'rep-badge-neutral';
                badgeText = 'STATUS UPDATE';
                iconClass = 'fa-pen-to-square';
            }

            return `
                <div class="bg-slate-950 border border-slate-800 rounded-md p-3 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 hover:border-slate-700 transition">
                    <div class="flex items-start gap-2.5">
                        <div class="px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase ${badgeClass} shrink-0 mt-0.5 sm:mt-0 flex items-center gap-1">
                            <i class="fa-solid ${iconClass} text-[9px]"></i>
                            <span>${badgeText}</span>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white flex items-center gap-2">
                                <span>${log.name}</span>
                                <span class="rep-badge-neutral px-1.5 py-0.5 rounded text-[10px] font-mono font-bold">BIB #${log.bib}</span>
                            </div>
                            <div class="text-[11px] text-slate-300 flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
                                <span>${log.category}</span>
                                <span>·</span>
                                <span class="text-slate-400">${log.email !== '-' ? log.email : log.phone}</span>
                                ${log.extra ? `<span class="text-slate-400">· ${log.extra}</span>` : ''}
                            </div>
                        </div>
                    </div>
                    <div class="text-[11px] font-mono text-slate-300 self-end sm:self-center shrink-0">
                        ${log.date} ${log.timestamp}
                    </div>
                </div>
            `;
        }).join('');
    }

    // View Mode Switcher
    const viewModeStorageKey = 'report_table_view_mode';

    function setTableViewMode(mode) {
        const wrapper = document.getElementById('participants-table-wrapper');
        const btnList = document.getElementById('btn-view-mode-list');
        const btnStacked = document.getElementById('btn-view-mode-stacked');

        if (!wrapper) return;

        if (mode === 'stacked') {
            wrapper.classList.remove('view-mode-list');
            wrapper.classList.add('view-mode-stacked');

            if (btnList) {
                btnList.className = 'px-2.5 py-1 rounded-md text-xs font-semibold transition flex items-center gap-1.5 text-slate-400 hover:text-white';
            }
            if (btnStacked) {
                btnStacked.className = 'px-2.5 py-1 rounded-md text-xs font-semibold transition flex items-center gap-1.5 bg-slate-800 text-white';
            }
        } else {
            mode = 'list';
            wrapper.classList.remove('view-mode-stacked');
            wrapper.classList.add('view-mode-list');

            if (btnList) {
                btnList.className = 'px-2.5 py-1 rounded-md text-xs font-semibold transition flex items-center gap-1.5 bg-slate-800 text-white';
            }
            if (btnStacked) {
                btnStacked.className = 'px-2.5 py-1 rounded-md text-xs font-semibold transition flex items-center gap-1.5 text-slate-400 hover:text-white';
            }
        }

        try {
            localStorage.setItem(viewModeStorageKey, mode);
        } catch(e) {}
    }

    function initTableViewMode() {
        let savedMode = 'list';
        try {
            savedMode = localStorage.getItem(viewModeStorageKey) || 'list';
        } catch(e) {}

        setTableViewMode(savedMode);
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateActivityLogBadge();
        initTableViewMode();
    });

    const updateUrlBase = "{{ route('report.participant.update', ['event' => $event->id, 'participant' => ':id']) }}";
    const csrfTokenVal = "{{ csrf_token() }}";

    var html5QrCode = null;
    var qrRunning = false;
    var qrBusy = false;
    var qrLastOkAt = 0;
    var activeQrMode = 'camera';

    const scanQrEndpoint = "{{ route('report.scan-qr', $event->id) }}" + window.location.search;

    window.switchQrMode = function(mode) {
        activeQrMode = mode;
        ['camera', 'file', 'manual'].forEach(m => {
            const btn = document.getElementById('tab-qr-' + m);
            const panel = document.getElementById('panel-qr-' + m);
            if (btn) {
                if (m === mode) {
                    btn.className = 'flex-1 py-1.5 text-xs font-semibold rounded-md bg-slate-800 text-white transition';
                } else {
                    btn.className = 'flex-1 py-1.5 text-xs font-semibold rounded-md text-slate-400 hover:text-white transition';
                }
            }
            if (panel) {
                if (m === mode) panel.classList.remove('hidden');
                else panel.classList.add('hidden');
            }
        });

        if (mode === 'camera') {
            window.startQrScan();
        } else {
            window.stopQrScan();
            if (mode === 'manual') {
                const inp = document.getElementById('qr-manual-input');
                if (inp) inp.focus();
            }
        }
    };

    var qrAudioCtx = null;
    var qrPausedForPopup = false;

    function playQrBeep(type) {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            if (!qrAudioCtx) qrAudioCtx = new Ctx();
            if (qrAudioCtx.state === 'suspended') qrAudioCtx.resume();
            const now = qrAudioCtx.currentTime;
            const osc = qrAudioCtx.createOscillator();
            const gain = qrAudioCtx.createGain();
            osc.type = 'sine';
            if (type === 'success') {
                osc.frequency.setValueAtTime(1046, now);
                gain.gain.setValueAtTime(0.09, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.13);
                osc.connect(gain);
                gain.connect(qrAudioCtx.destination);
                osc.start(now);
                osc.stop(now + 0.14);
            } else {
                osc.frequency.setValueAtTime(280, now);
                gain.gain.setValueAtTime(0.1, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.24);
                osc.connect(gain);
                gain.connect(qrAudioCtx.destination);
                osc.start(now);
                osc.stop(now + 0.25);
            }
        } catch (e) {}
    }

    window.closeQrResultPopup = function() {
        const popup = document.getElementById('qrResultPopupModal');
        if (popup) popup.classList.add('hidden');
        qrPausedForPopup = false;
        qrLastOkAt = Date.now();
        if (activeQrMode === 'manual') {
            const inp = document.getElementById('qr-manual-input');
            if (inp) {
                inp.value = '';
                inp.focus();
            }
        }
    };

    document.addEventListener('keydown', function(e) {
        const popup = document.getElementById('qrResultPopupModal');
        if (!popup || popup.classList.contains('hidden')) return;
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Escape') {
            e.preventDefault();
            window.closeQrResultPopup();
        }
    });

    function setQrResult(data, isError, message) {
        const msgEl = document.getElementById('qrScanMsg');
        if (msgEl) msgEl.textContent = '';

        const popup = document.getElementById('qrResultPopupModal');
        const header = document.getElementById('qrPopupHeader');
        const statusTitle = document.getElementById('qrPopupStatusTitle');
        const statusSub = document.getElementById('qrPopupStatusSub');
        const pBody = document.getElementById('qrPopupParticipantBody');
        const errBody = document.getElementById('qrPopupErrorBody');
        const errText = document.getElementById('qrPopupErrorText');

        const bibEl = document.getElementById('qrPopupBib');
        const rawBibEl = document.getElementById('qrPopupRawBib');
        const nameEl = document.getElementById('qrPopupName');
        const jerseyEl = document.getElementById('qrPopupJersey');
        const paymentEl = document.getElementById('qrPopupPayment');
        const categoryEl = document.getElementById('qrPopupCategory');
        const addonsRow = document.getElementById('qrPopupAddonsRow');
        const addonsEl = document.getElementById('qrPopupAddons');
        const auditRow = document.getElementById('qrPopupAuditRow');

        qrPausedForPopup = true;
        const p = data && data.participant ? data.participant : null;
        const isAlready = !!(data && data.already_picked_up);
        const isOffline = !!(data && data.offline_queued);

        if (!popup) return;

        if (!p) {
            playQrBeep('error');
            if (header) header.className = 'rep-popup-header-err px-5 py-3.5 flex items-center justify-between gap-3';
            if (statusTitle) statusTitle.textContent = 'Verifikasi Gagal';
            if (statusSub) statusSub.textContent = 'Kode tidak ditemukan atau tidak valid';
            if (pBody) pBody.classList.add('hidden');
            if (errBody) errBody.classList.remove('hidden');
            if (errText) errText.textContent = message || 'Kode QR tidak dikenali pada event ini.';
            popup.classList.remove('hidden');
            return;
        }

        const displayBib = p.display_bib_number || p.bib_number || '-';
        const rawBib = p.raw_bib_number || '';
        const payStatus = String(p.payment_status || 'pending').toUpperCase();
        const isPaidOk = payStatus === 'PAID' || payStatus === 'COD' || payStatus === 'SETTLEMENT' || payStatus === 'CAPTURE';

        if (!isError && !isAlready) {
            playQrBeep('success');
            if (header) header.className = 'rep-popup-header-ok px-5 py-3.5 flex items-center justify-between gap-3';
            if (statusTitle) statusTitle.textContent = isOffline ? 'Pickup Dicatat (Mode Offline)' : 'Verifikasi Pickup Berhasil';
            if (statusSub) statusSub.textContent = isOffline ? 'Akan otomatis sinkron saat online' : 'Race pack siap diserahkan ke peserta';
        } else if (isAlready) {
            playQrBeep('error');
            if (header) header.className = 'rep-popup-header-warn px-5 py-3.5 flex items-center justify-between gap-3';
            if (statusTitle) statusTitle.textContent = 'Sudah Pernah Diambil';
            if (statusSub) statusSub.textContent = 'Periksa kembali sebelum menyerahkan race pack';
        } else {
            playQrBeep('error');
            if (header) header.className = 'rep-popup-header-err px-5 py-3.5 flex items-center justify-between gap-3';
            if (statusTitle) statusTitle.textContent = 'Tidak Bisa Pickup';
            if (statusSub) statusSub.textContent = message || 'Status pembayaran belum lunas';
        }

        if (errBody) errBody.classList.add('hidden');
        if (pBody) pBody.classList.remove('hidden');

        if (bibEl) {
            bibEl.textContent = displayBib;
            bibEl.className = (!isError && !isAlready)
                ? 'mt-1 text-4xl sm:text-5xl font-mono font-bold text-lime-300 tracking-tight break-all'
                : (isAlready
                    ? 'mt-1 text-4xl sm:text-5xl font-mono font-bold text-amber-300 tracking-tight break-all'
                    : 'mt-1 text-4xl sm:text-5xl font-mono font-bold text-rose-300 tracking-tight break-all');
        }
        if (rawBibEl) {
            if (rawBib && rawBib !== '-' && rawBib !== displayBib) {
                rawBibEl.textContent = 'Kode DB: ' + rawBib;
                rawBibEl.classList.remove('hidden');
            } else {
                rawBibEl.textContent = '';
                rawBibEl.classList.add('hidden');
            }
        }
        if (nameEl) nameEl.textContent = p.name || '-';
        if (jerseyEl) jerseyEl.textContent = p.jersey_size || '-';
        if (paymentEl) {
            paymentEl.textContent = payStatus;
            paymentEl.className = isPaidOk
                ? 'inline-block px-3 py-1 rounded text-sm font-mono font-bold uppercase bg-lime-400 text-slate-950'
                : 'inline-block px-3 py-1 rounded text-sm font-mono font-bold uppercase bg-rose-600 text-white';
        }
        if (categoryEl) {
            const catTxt = [p.category_name, p.age_group && p.age_group !== '-' ? p.age_group : null].filter(Boolean).join(' · ');
            categoryEl.textContent = catTxt || '-';
        }
        if (addonsRow && addonsEl) {
            const addonsList = Array.isArray(p.addons)
                ? p.addons.map(a => (a && typeof a === 'object' ? (a.name || '') : String(a || ''))).filter(Boolean)
                : [];
            if (addonsList.length) {
                addonsEl.textContent = addonsList.join(', ');
                addonsRow.classList.remove('hidden');
            } else {
                addonsRow.classList.add('hidden');
            }
        }
        if (auditRow) {
            if (isAlready && (p.picked_up_at || p.picked_up_by)) {
                auditRow.textContent = `Sudah diambil pada ${p.picked_up_at || '-'} oleh ${p.picked_up_by || 'Staff'}.`;
                auditRow.className = 'pt-1.5 mt-1.5 border-t border-slate-800 text-amber-300 font-medium leading-relaxed';
                auditRow.classList.remove('hidden');
            } else if (!isError && p.picked_up_by) {
                auditRow.textContent = `Dicatat oleh: ${p.picked_up_by}`;
                auditRow.className = 'pt-1.5 mt-1.5 border-t border-slate-800 text-slate-300 font-medium leading-relaxed';
                auditRow.classList.remove('hidden');
            } else if (isError && message) {
                auditRow.textContent = message;
                auditRow.className = 'pt-1.5 mt-1.5 border-t border-slate-800 text-rose-300 font-medium leading-relaxed';
                auditRow.classList.remove('hidden');
            } else {
                auditRow.classList.add('hidden');
            }
        }

        popup.classList.remove('hidden');
        const nextBtn = document.getElementById('btnQrNextScan');
        if (nextBtn) setTimeout(() => nextBtn.focus(), 40);
    }

    const staffStorageKey = 'ruanglari_report_staff_' + '{{ $event->id }}';
    const staffSkipSessionKey = 'ruanglari_report_staff_skip_' + '{{ $event->id }}';
    let pendingStaffActionCallback = null;

    function readStoredStaffIdentity() {
        try {
            const raw = localStorage.getItem(staffStorageKey);
            const parsed = raw ? JSON.parse(raw) : {};
            return {
                desk: (parsed.desk || '').trim(),
                name: (parsed.name || '').trim(),
            };
        } catch (e) {
            return { desk: '', name: '' };
        }
    }

    function hasStaffIdentity() {
        const current = readStoredStaffIdentity();
        return !!(current.desk || current.name);
    }

    function loadStaffIdentity() {
        const stored = readStoredStaffIdentity();
        const qrDeskEl = document.getElementById('staff-desk-input');
        const qrNameEl = document.getElementById('staff-name-input');
        const globalDeskEl = document.getElementById('global-staff-desk-input');
        const globalNameEl = document.getElementById('global-staff-name-input');

        if (qrDeskEl) qrDeskEl.value = stored.desk;
        if (qrNameEl) qrNameEl.value = stored.name;
        if (globalDeskEl) globalDeskEl.value = stored.desk;
        if (globalNameEl) globalNameEl.value = stored.name;

        updateStaffIdentityBadge();
    }

    function saveStaffIdentity(source) {
        let desk = '';
        let name = '';
        if (source === 'global') {
            desk = (document.getElementById('global-staff-desk-input')?.value || '').trim();
            name = (document.getElementById('global-staff-name-input')?.value || '').trim();
        } else {
            desk = (document.getElementById('staff-desk-input')?.value || '').trim();
            name = (document.getElementById('staff-name-input')?.value || '').trim();
        }

        try {
            localStorage.setItem(staffStorageKey, JSON.stringify({ desk, name }));
        } catch (e) {}

        const qrDeskEl = document.getElementById('staff-desk-input');
        const qrNameEl = document.getElementById('staff-name-input');
        const globalDeskEl = document.getElementById('global-staff-desk-input');
        const globalNameEl = document.getElementById('global-staff-name-input');

        if (source !== 'qr') {
            if (qrDeskEl) qrDeskEl.value = desk;
            if (qrNameEl) qrNameEl.value = name;
        }
        if (source !== 'global') {
            if (globalDeskEl) globalDeskEl.value = desk;
            if (globalNameEl) globalNameEl.value = name;
        }

        updateStaffIdentityBadge();
    }

    function getActiveStaffLabel() {
        let desk = (document.getElementById('global-staff-desk-input')?.value || document.getElementById('staff-desk-input')?.value || '').trim();
        let name = (document.getElementById('global-staff-name-input')?.value || document.getElementById('staff-name-input')?.value || '').trim();
        if (!desk && !name) {
            const stored = readStoredStaffIdentity();
            desk = stored.desk;
            name = stored.name;
        }
        if (desk && name) return `${desk} - ${name}`;
        if (desk) return desk;
        if (name) return name;
        return 'Admin / Petugas';
    }

    function updateStaffIdentityBadge() {
        const hasId = hasStaffIdentity();
        const label = getActiveStaffLabel();

        const qrBadge = document.getElementById('staff-identity-badge');
        if (qrBadge) qrBadge.textContent = hasId ? label : 'Belum diatur (' + label + ')';

        const toolbarBtn = document.getElementById('btn-staff-identity');
        const toolbarLabel = document.getElementById('toolbar-staff-label');
        if (toolbarBtn && toolbarLabel) {
            if (hasId) {
                toolbarBtn.className = 'px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-1.5 transition';
                toolbarLabel.innerHTML = 'Petugas: <span class="text-lime-300 font-bold"></span>';
                const inner = toolbarLabel.querySelector('span');
                if (inner) inner.textContent = label;
            } else {
                toolbarBtn.className = 'px-3 py-1.5 rounded-md bg-amber-500/15 hover:bg-amber-500/25 text-amber-300 border border-amber-500/40 text-xs font-semibold flex items-center gap-1.5 transition';
                toolbarLabel.textContent = 'Set Petugas';
            }
        }
    }

    window.openStaffIdentityModal = function(onComplete) {
        pendingStaffActionCallback = typeof onComplete === 'function' ? onComplete : null;
        loadStaffIdentity();

        const modal = document.getElementById('staffIdentityModal');
        const skipBtn = document.getElementById('btn-skip-staff-identity');
        const saveBtn = document.getElementById('btn-save-staff-identity');
        if (skipBtn) skipBtn.classList.toggle('hidden', !pendingStaffActionCallback);
        if (saveBtn) saveBtn.textContent = pendingStaffActionCallback ? 'Simpan & Lanjutkan' : 'Simpan Identitas';

        if (modal) {
            modal.classList.remove('hidden');
            const deskEl = document.getElementById('global-staff-desk-input');
            const nameEl = document.getElementById('global-staff-name-input');
            if (deskEl && !deskEl.value) deskEl.focus();
            else if (nameEl) nameEl.focus();
        }
    };

    window.closeStaffIdentityModal = function() {
        const modal = document.getElementById('staffIdentityModal');
        if (modal) modal.classList.add('hidden');
        pendingStaffActionCallback = null;
    };

    window.submitStaffIdentityForm = function(e) {
        if (e) e.preventDefault();
        saveStaffIdentity('global');
        const cb = pendingStaffActionCallback;
        closeStaffIdentityModal();
        if (typeof cb === 'function') {
            cb();
        }
    };

    window.skipStaffIdentityOnce = function() {
        try { sessionStorage.setItem(staffSkipSessionKey, '1'); } catch (e) {}
        const cb = pendingStaffActionCallback;
        closeStaffIdentityModal();
        if (typeof cb === 'function') {
            cb();
        }
    };

    function ensureStaffIdentityBeforeAction(proceedFn) {
        if (hasStaffIdentity()) {
            proceedFn();
            return;
        }
        let skipped = false;
        try { skipped = sessionStorage.getItem(staffSkipSessionKey) === '1'; } catch (e) {}
        if (skipped) {
            proceedFn();
            return;
        }
        window.openStaffIdentityModal(proceedFn);
    }

    document.addEventListener('DOMContentLoaded', loadStaffIdentity);

    function verifyQrCodePayload(code) {
        if (!code || qrBusy) return;
        const now = Date.now();
        if (now - qrLastOkAt < 1200) return;

        const handleLocalQrScan = function() {
            const localRes = window.ReportOffline.verifyQrLocally(code, getActiveStaffLabel());
            qrBusy = false;
            if (localRes.success) {
                qrLastOkAt = Date.now();
                setQrResult(localRes, false, localRes.message);
                if (typeof addActivityLog === 'function' && localRes.participant) {
                    addActivityLog('qr_scan', localRes.participant, (localRes.participant.picked_up_by || getActiveStaffLabel()) + ' (Offline)');
                }
                if (typeof adjustPickupStats === 'function') {
                    adjustPickupStats(true);
                }
                if (localRes.participant && typeof adjustRpcOnPickup === 'function') {
                    adjustRpcOnPickup(localRes.participant, true, localRes.participant.picked_up_by || getActiveStaffLabel());
                }
                if (localRes.participant && typeof syncParticipantRowPickupInDom === 'function') {
                    syncParticipantRowPickupInDom(localRes.participant.id, true, localRes.participant);
                }
            } else {
                if (localRes.already_picked_up && localRes.participant && typeof syncParticipantRowPickupInDom === 'function') {
                    syncParticipantRowPickupInDom(localRes.participant.id, true, localRes.participant);
                }
                setQrResult(localRes, true, localRes.message || 'Verifikasi offline gagal');
            }
        };

        qrBusy = true;
        const msgEl = document.getElementById('qrScanMsg');

        if (window.ReportOffline && window.ReportOffline.shouldUseLocal()) {
            if (msgEl) msgEl.textContent = 'Memverifikasi lokal (Mode Offline) #' + code + '…';
            handleLocalQrScan();
            return;
        }

        if (msgEl) msgEl.textContent = 'Memverifikasi data tiket #' + code + '…';

        fetch(scanQrEndpoint, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfTokenVal,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                code: String(code).trim(),
                picked_up_by: getActiveStaffLabel()
            })
        })
        .then(r => r.json())
        .then(res => {
            qrBusy = false;
            if (res.success) {
                qrLastOkAt = Date.now();
                setQrResult(res, false, res.message);
                if (typeof addActivityLog === 'function' && res.participant) {
                    addActivityLog('qr_scan', res.participant, res.participant.picked_up_by || getActiveStaffLabel());
                }
                if (typeof adjustPickupStats === 'function') {
                    adjustPickupStats(true);
                }
                if (res.participant && typeof adjustRpcOnPickup === 'function') {
                    adjustRpcOnPickup(res.participant, true, res.participant.picked_up_by || getActiveStaffLabel());
                }
                if (res.participant && typeof syncParticipantRowPickupInDom === 'function') {
                    syncParticipantRowPickupInDom(res.participant.id, true, res.participant);
                }
                if (res.participant && window.ReportOffline && window.ReportOffline.hasSnapshot()) {
                    window.ReportOffline.patchLocalParticipant(res.participant.id, {
                        is_picked_up: true,
                        picked_up_at: res.participant.picked_up_at || null,
                        picked_up_by: res.participant.picked_up_by || getActiveStaffLabel(),
                    });
                }
            } else {
                if (res.already_picked_up && res.participant && typeof syncParticipantRowPickupInDom === 'function') {
                    syncParticipantRowPickupInDom(res.participant.id, true, res.participant);
                }
                setQrResult(res, true, res.message || 'Verifikasi gagal');
            }
        })
        .catch(err => {
            if (window.ReportOffline && window.ReportOffline.hasSnapshot()) {
                window.ReportOffline.notifyNetworkFallback();
                handleLocalQrScan();
                return;
            }
            qrBusy = false;
            setQrResult(null, true, err.message || 'Terjadi kesalahan jaringan. Aktifkan Mode Offline saat masih ada internet agar tetap bisa scan.');
        });
    }

    window.openQrScanModal = function() {
        var modal = document.getElementById('qrScanModal');
        if (modal) modal.classList.remove('hidden');
        const card = document.getElementById('qrScanResultCard');
        if (card) card.classList.add('hidden');
        const msg = document.getElementById('qrScanMsg');
        if (msg) msg.textContent = '';
        window.switchQrMode('camera');
    };

    window.closeQrScanModal = function() {
        window.stopQrScan();
        var modal = document.getElementById('qrScanModal');
        if (modal) modal.classList.add('hidden');
    };

    var qrCameraStream = null;
    var qrAnimFrameId = null;
    var qrBarcodeDetector = null;
    var qrTorchEnabled = false;
    var qrDecodeInFlight = false;
    var qrLastFrameDecodeMs = 0;
    var qrPreferredDeviceId = '';
    try { qrPreferredDeviceId = localStorage.getItem('ruanglari_qr_cam_id') || ''; } catch (e) {}

    async function populateQrCameraSelect() {
        const sel = document.getElementById('qrCameraSelect');
        if (!sel || !navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const cams = devices.filter(d => d.kind === 'videoinput');
            if (!cams.length) return;
            sel.innerHTML = '';
            cams.forEach((c, idx) => {
                const opt = document.createElement('option');
                opt.value = c.deviceId;
                opt.textContent = c.label || ('Kamera ' + (idx + 1));
                if (c.deviceId === qrPreferredDeviceId) opt.selected = true;
                sel.appendChild(opt);
            });
        } catch (e) {}
    }

    window.onQrCameraSelectChange = function() {
        const sel = document.getElementById('qrCameraSelect');
        qrPreferredDeviceId = sel ? sel.value : '';
        try { localStorage.setItem('ruanglari_qr_cam_id', qrPreferredDeviceId); } catch (e) {}
        window.stopQrScan();
        window.startQrScan();
    };

    window.toggleQrTorch = async function() {
        if (!qrCameraStream) return;
        const track = qrCameraStream.getVideoTracks()[0];
        if (!track || !track.applyConstraints) return;
        try {
            qrTorchEnabled = !qrTorchEnabled;
            await track.applyConstraints({ advanced: [{ torch: qrTorchEnabled }] });
            const btn = document.getElementById('btnQrTorch');
            if (btn) btn.textContent = qrTorchEnabled ? 'Senter: On' : 'Senter: Off';
        } catch (e) {
            qrTorchEnabled = false;
        }
    };

    function runQrDecodeLoop() {
        if (!qrRunning) return;
        qrAnimFrameId = requestAnimationFrame(runQrDecodeLoop);

        if (qrPausedForPopup || qrBusy || qrDecodeInFlight) return;
        const video = document.getElementById('qrVideo');
        if (!video || video.readyState < 2 || !video.videoWidth || !video.videoHeight) return;

        const nowMs = performance.now();
        // Native BarcodeDetector runs at ~25 FPS (<4ms/frame), jsQR ROI runs at ~14 FPS
        const minGap = qrBarcodeDetector ? 40 : 70;
        if (nowMs - qrLastFrameDecodeMs < minGap) return;
        qrLastFrameDecodeMs = nowMs;

        if (qrBarcodeDetector) {
            qrDecodeInFlight = true;
            qrBarcodeDetector.detect(video).then(codes => {
                qrDecodeInFlight = false;
                if (!qrRunning || qrPausedForPopup || qrBusy) return;
                if (codes && codes.length && codes[0].rawValue) {
                    verifyQrCodePayload(codes[0].rawValue);
                }
            }).catch(() => {
                qrDecodeInFlight = false;
            });
            return;
        }

        if (typeof window.jsQR === 'function') {
            const canvas = document.getElementById('qrDecodeCanvas');
            if (!canvas) return;
            const vw = video.videoWidth;
            const vh = video.videoHeight;
            // Crop center 74% ROI and scale to max 520px width for 3x faster JS decoding
            const roiSize = Math.round(Math.min(vw, vh) * 0.74);
            const sx = Math.round((vw - roiSize) / 2);
            const sy = Math.round((vh - roiSize) / 2);
            const outSize = Math.min(520, roiSize);

            if (canvas.width !== outSize || canvas.height !== outSize) {
                canvas.width = outSize;
                canvas.height = outSize;
            }
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            if (!ctx) return;
            ctx.drawImage(video, sx, sy, roiSize, roiSize, 0, 0, outSize, outSize);
            const imgData = ctx.getImageData(0, 0, outSize, outSize);
            const decoded = window.jsQR(imgData.data, outSize, outSize, { inversionAttempts: 'dontInvert' });
            if (decoded && decoded.data) {
                verifyQrCodePayload(decoded.data);
            }
        }
    }

    window.startQrScan = async function() {
        if (qrRunning) return;
        const video = document.getElementById('qrVideo');
        const msgEl = document.getElementById('qrScanMsg');
        const badgeEl = document.getElementById('qrEngineBadge');
        if (!video) return;

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (msgEl) msgEl.textContent = 'Kamera tidak tersedia (pastikan halaman dibuka lewat HTTPS). Gunakan Upload Foto atau Input Manual.';
            return;
        }

        if (msgEl) msgEl.textContent = 'Menyiapkan scanner kecepatan tinggi…';

        // Initialize hardware-accelerated BarcodeDetector (QR-only) when supported
        if ('BarcodeDetector' in window && !qrBarcodeDetector) {
            try {
                const supported = typeof window.BarcodeDetector.getSupportedFormats === 'function'
                    ? await window.BarcodeDetector.getSupportedFormats()
                    : ['qr_code'];
                if (supported.includes('qr_code')) {
                    qrBarcodeDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
                }
            } catch (e) {
                qrBarcodeDetector = null;
            }
        }
        if (badgeEl) {
            badgeEl.textContent = qrBarcodeDetector ? 'Native Fast QR (Hardware)' : 'Fast ROI QR';
        }

        const videoConstraints = qrPreferredDeviceId
            ? { deviceId: { exact: qrPreferredDeviceId }, width: { ideal: 1280 }, height: { ideal: 720 } }
            : { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } };

        try {
            qrCameraStream = await navigator.mediaDevices.getUserMedia({ video: videoConstraints, audio: false });
        } catch (firstErr) {
            try {
                qrCameraStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
            } catch (err) {
                if (msgEl) msgEl.textContent = 'Tidak dapat membuka kamera (' + (err.message || 'Izin kamera ditolak') + '). Gunakan Upload Foto atau Input Manual.';
                return;
            }
        }

        video.srcObject = qrCameraStream;
        await video.play().catch(() => {});

        const track = qrCameraStream.getVideoTracks()[0];
        const caps = track && typeof track.getCapabilities === 'function' ? track.getCapabilities() : {};
        const settings = track && typeof track.getSettings === 'function' ? track.getSettings() : {};
        if (settings.deviceId) {
            qrPreferredDeviceId = settings.deviceId;
        }
        // Enable continuous autofocus if hardware camera supports it
        if (caps && Array.isArray(caps.focusMode) && caps.focusMode.includes('continuous')) {
            track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
        }
        const torchBtn = document.getElementById('btnQrTorch');
        if (torchBtn) {
            qrTorchEnabled = false;
            torchBtn.textContent = 'Senter: Off';
            torchBtn.classList.toggle('hidden', !caps.torch);
        }

        await populateQrCameraSelect();

        qrRunning = true;
        qrPausedForPopup = false;
        if (msgEl) msgEl.textContent = 'Kamera aktif. Arahkan ke QR tiket atau BIB peserta.';
        runQrDecodeLoop();
    };

    window.stopQrScan = function() {
        qrRunning = false;
        qrDecodeInFlight = false;
        qrTorchEnabled = false;
        if (qrAnimFrameId) {
            cancelAnimationFrame(qrAnimFrameId);
            qrAnimFrameId = null;
        }
        if (qrCameraStream) {
            qrCameraStream.getTracks().forEach(t => t.stop());
            qrCameraStream = null;
        }
        const video = document.getElementById('qrVideo');
        if (video) video.srcObject = null;
        if (html5QrCode) {
            try { html5QrCode.stop().catch(() => {}); } catch (e) {}
        }
    };

    window.handleQrFileScan = async function(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const msgEl = document.getElementById('qrScanMsg');
        if (msgEl) msgEl.textContent = 'Membaca gambar QR…';

        try {
            const bitmap = await createImageBitmap(file);
            if ('BarcodeDetector' in window) {
                const det = qrBarcodeDetector || new window.BarcodeDetector({ formats: ['qr_code'] });
                const codes = await det.detect(bitmap);
                if (codes && codes.length && codes[0].rawValue) {
                    bitmap.close();
                    input.value = '';
                    verifyQrCodePayload(codes[0].rawValue);
                    return;
                }
            }
            if (typeof window.jsQR === 'function') {
                const c = document.createElement('canvas');
                const scale = Math.min(1, 1200 / Math.max(bitmap.width, bitmap.height));
                c.width = Math.round(bitmap.width * scale);
                c.height = Math.round(bitmap.height * scale);
                const ctx = c.getContext('2d');
                ctx.drawImage(bitmap, 0, 0, c.width, c.height);
                const imgData = ctx.getImageData(0, 0, c.width, c.height);
                const qr = window.jsQR(imgData.data, c.width, c.height);
                if (qr && qr.data) {
                    bitmap.close();
                    input.value = '';
                    verifyQrCodePayload(qr.data);
                    return;
                }
            }
            bitmap.close();
        } catch (e) {}

        if (typeof Html5Qrcode !== 'undefined') {
            const scanner = new Html5Qrcode("html5-qr-reader");
            scanner.scanFile(file, true)
                .then(decodedText => {
                    input.value = '';
                    verifyQrCodePayload(decodedText);
                })
                .catch(() => {
                    input.value = '';
                    if (msgEl) msgEl.textContent = 'QR tidak ditemukan dalam foto tersebut. Coba foto lain atau gunakan Input Manual.';
                });
        } else {
            input.value = '';
            if (msgEl) msgEl.textContent = 'QR tidak ditemukan dalam foto tersebut.';
        }
    };

    window.handleQrManualSubmit = function(e) {
        e.preventDefault();
        const inp = document.getElementById('qr-manual-input');
        if (!inp || !inp.value.trim()) return;
        verifyQrCodePayload(inp.value.trim());
    };

    async function updateStatus(participantId, value, checkboxEl) {
        const url = updateUrlBase.replace(':id', participantId);
        const original = !value;
        checkboxEl.disabled = true;

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfTokenVal,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ isApproved: value })
            });

            if (!res.ok) {
                throw new Error('Gagal update status');
            }

            const data = await res.json();
            if (!data.success) {
                throw new Error(data.message || 'Gagal update status');
            }

            checkboxEl.checked = value;
            toggleLabel(participantId, value);
        } catch (err) {
            checkboxEl.checked = original;
            toggleLabel(participantId, original);
            alert(err.message || 'Terjadi kesalahan sistem');
        } finally {
            checkboxEl.disabled = false;
        }
    }

    function toggleLabel(id, isChecked) {
        const textEl = document.getElementById('status-text-' + id);
        if (textEl) {
            textEl.textContent = isChecked ? 'Approved' : 'Pending';
        }
    }

    function handleToggle(id, el) {
        const val = el.checked ? 1 : 0;
        toggleLabel(id, el.checked);
        updateStatus(id, val, el);
    }

    function openEditModal(p) {
        document.getElementById('edit-participant-id').value = p.id;
        document.getElementById('edit-name').textContent = p.name;
        document.getElementById('edit-isApproved').value = p.isApproved ? '1' : '0';
        document.getElementById('edit-target-time').value = p.target_time || '';
        
        const preview = document.getElementById('edit-photo-preview');
        if (p.photo_url) {
            preview.src = p.photo_url;
            preview.classList.remove('hidden');
        } else {
            preview.src = '';
            preview.classList.add('hidden');
        }

        const editForm = document.getElementById('edit-form');
        editForm.action = updateUrlBase.replace(':id', p.id);

        document.getElementById('edit-modal').classList.remove('hidden');
    }

    function closeEditModal() {
        document.getElementById('edit-modal').classList.add('hidden');
    }

    function openDetailModalFromRow(tr) {
        var data = JSON.parse(tr.dataset.json || '{}');
        window.currentReportParticipantData = data;

        var regNo = data.public_ref || data.transaction_public_ref || ('REG-' + (data.transaction_id || data.id || '-'));
        var refEl = document.getElementById('dm-public-ref');
        if (refEl) refEl.textContent = regNo;
        var trxRefEl = document.getElementById('dm-trx-ref');
        if (trxRefEl) trxRefEl.textContent = regNo;
        var pIdEl = document.getElementById('dm-participant-id');
        if (pIdEl) pIdEl.textContent = '#' + (data.id || '-');
        
        document.getElementById('dm-name').textContent = data.name || '-';
        document.getElementById('dm-id-card').textContent = data.id_card || '-';
        document.getElementById('dm-gender').textContent = data.gender || '-';
        
        var dob = data.date_of_birth;
        if (dob) {
            try {
                var dateObj = new Date(dob);
                if (!isNaN(dateObj.getTime())) {
                    var options = { day: 'numeric', month: 'short', year: 'numeric' };
                    dob = dateObj.toLocaleDateString('id-ID', options);
                }
            } catch(e) {}
        }
        document.getElementById('dm-dob').textContent = dob || '-';
        
        document.getElementById('dm-email').textContent = data.email || '-';
        document.getElementById('dm-phone').textContent = data.phone || '-';
        
        var emergency = '-';
        if (data.emergency_contact_name || data.emergency_contact_number) {
            emergency = (data.emergency_contact_name || '') + ' (' + (data.emergency_contact_number || '') + ')';
            if (data.emergency_contact_relation) {
                emergency += ' - ' + data.emergency_contact_relation;
            }
        }
        document.getElementById('dm-emergency').textContent = emergency;
        
        var fullAddress = data.address || '';
        var addrParts = [];
        if (data.city) addrParts.push(data.city);
        if (data.province) addrParts.push(data.province);
        if (data.postal_code) addrParts.push(data.postal_code);
        if (addrParts.length > 0) {
            fullAddress += (fullAddress ? ', ' : '') + addrParts.join(', ');
        }
        document.getElementById('dm-address').textContent = fullAddress || '-';
        
        document.getElementById('dm-category').textContent = (data.category && data.category.name) ? data.category.name : (data.category_name || '-');
        document.getElementById('dm-bib').textContent = data.bib_number || '-';
        var dmBibNameEl = document.getElementById('dm-bib-name');
        if (dmBibNameEl) dmBibNameEl.textContent = data.bib_name || '-';
        document.getElementById('dm-jersey').textContent = data.jersey_size || '-';
        document.getElementById('dm-blood-type').textContent = data.blood_type || '-';
        var dmMedEl = document.getElementById('dm-medical-history');
        if (dmMedEl) dmMedEl.textContent = data.medical_history || '-';
        document.getElementById('dm-age-group').textContent = data.age_group || '-';
        document.getElementById('dm-target-time').textContent = data.target_time || '-';
        
        document.getElementById('dm-pickup-status').dataset.participantId = data.id;
        updateModalPickupUi(data);
        
        document.getElementById('dm-pic-name').textContent = data.pic_name || '-';
        document.getElementById('dm-pic-email').textContent = data.pic_email || '-';
        document.getElementById('dm-pic-phone').textContent = data.pic_phone || '-';
        document.getElementById('dm-trx-date').textContent = data.transaction_date || '-';
        document.getElementById('dm-payment-method').textContent = data.payment_method || '-';
        document.getElementById('dm-coupon').textContent = data.coupon_code || '-';
        
        var pStatus = (data.payment_status || '').toLowerCase();
        var pStatusEl = document.getElementById('dm-payment-status');
        pStatusEl.className = 'inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold';
        if (pStatus === 'paid' || pStatus === 'settlement' || pStatus === 'capture' || pStatus === 'cod') {
            pStatusEl.classList.add('rep-badge-ok');
        } else if (pStatus === 'pending') {
            pStatusEl.classList.add('rep-badge-warn');
        } else {
            pStatusEl.classList.add('rep-badge-err');
        }
        pStatusEl.textContent = pStatus.toUpperCase();
        
        var addonsEl = document.getElementById('dm-addons');
        if (data.addons && Array.isArray(data.addons) && data.addons.length > 0) {
            addonsEl.innerHTML = data.addons.map(function(a) {
                var name = a.name || a['name'] || '-';
                var val = a.value || a['value'] || '-';
                return '<div class="flex justify-between text-xs py-1 border-b border-slate-800 last:border-0"><span class="text-slate-300 font-medium">' + name + '</span><span class="text-white font-bold">' + val + '</span></div>';
            }).join('');
        } else {
            addonsEl.innerHTML = '<div class="text-slate-400 italic text-xs text-center py-2">Tidak ada addons</div>';
        }
        
        document.getElementById('detail-modal').classList.remove('hidden');
    }

    function closeDetailModal() {
        document.getElementById('detail-modal').classList.add('hidden');
    }

    window.copyDmRef = function () {
        var ref = (window.currentReportParticipantData && (window.currentReportParticipantData.public_ref || window.currentReportParticipantData.transaction_public_ref))
            ? (window.currentReportParticipantData.public_ref || window.currentReportParticipantData.transaction_public_ref)
            : (document.getElementById('dm-public-ref') ? document.getElementById('dm-public-ref').textContent : '');
        if (!ref || ref === '-') return;

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(ref)
                .then(function () { alert('No. Registrasi berhasil disalin: ' + ref); })
                .catch(function () { prompt('Salin No. Registrasi:', ref); });
            return;
        }
        prompt('Salin No. Registrasi:', ref);
    };

    function performPickupToggle(participantId, nextStatus, callback) {
        const eventId = "{{ $event->id }}";
        const url = `/reports/${eventId}/participants/${participantId}/status`;
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const staffLabel = nextStatus && typeof getActiveStaffLabel === 'function' ? getActiveStaffLabel() : null;

        const handleLocalToggle = function() {
            const localRes = window.ReportOffline.togglePickupLocally(participantId, nextStatus, staffLabel);
            if (!localRes.success) {
                if (callback) callback(localRes);
                return;
            }
            adjustPickupStats(nextStatus);
            if (typeof adjustRpcOnPickup === 'function') {
                const rpcStaff = nextStatus
                    ? ((localRes.participant && localRes.participant.picked_up_by) || staffLabel || 'Offline Report')
                    : ((localRes.participant && localRes.participant.previous_picked_up_by) || (localRes.participant && localRes.participant.picked_up_by) || staffLabel || 'Offline Report');
                adjustRpcOnPickup(localRes.participant || { id: participantId }, nextStatus, rpcStaff);
            }
            if (typeof addActivityLog === 'function') {
                addActivityLog(
                    nextStatus ? 'pickup_on' : 'pickup_off',
                    localRes.participant || { id: participantId, name: 'Participant #' + participantId, bib: '-' },
                    (nextStatus ? 'Racepack Picked Up' : 'Pickup Cancelled') + ' (Offline)'
                );
            }
            if (callback) callback(null, localRes);
        };

        if (window.ReportOffline && window.ReportOffline.shouldUseLocal()) {
            handleLocalToggle();
            return;
        }

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                is_picked_up: nextStatus ? 1 : 0,
                picked_up_by: staffLabel
            })
        })
        .then(r => {
            if (!r.ok) return r.json().then(err => { err._httpStatus = r.status; throw err; });
            return r.json();
        })
        .then(data => {
            if (data.success) {
                adjustPickupStats(nextStatus);
                if (typeof adjustRpcOnPickup === 'function' && data.pickup_changed !== false) {
                    const rpcStaff = nextStatus
                        ? ((data.participant && data.participant.picked_up_by) || staffLabel || 'Public Report')
                        : ((data.participant && data.participant.previous_picked_up_by) || staffLabel || 'Public Report');
                    adjustRpcOnPickup(data.participant || { id: participantId }, nextStatus, rpcStaff);
                }
                if (window.ReportOffline && window.ReportOffline.hasSnapshot()) {
                    window.ReportOffline.patchLocalParticipant(participantId, {
                        is_picked_up: nextStatus,
                        picked_up_at: data.participant ? data.participant.picked_up_at : null,
                        picked_up_by: data.participant ? data.participant.picked_up_by : staffLabel,
                    });
                }
                if (typeof addActivityLog === 'function') {
                    const row = document.querySelector(`tr[data-json*='"id":${participantId}']`) ||
                                document.querySelector(`tr[data-json*='"id":"${participantId}"']`);
                    let pObj = { id: participantId, name: 'Participant #' + participantId, bib: '-' };
                    if (row && row.dataset.json) {
                        try { pObj = JSON.parse(row.dataset.json); } catch(e){}
                    }
                    addActivityLog(nextStatus ? 'pickup_on' : 'pickup_off', pObj, nextStatus ? 'Racepack Picked Up' : 'Pickup Cancelled');
                }
                if (callback) callback(null, data);
            } else {
                if (callback) callback(new Error(data.message || 'Gagal update status pickup'));
            }
        })
        .catch(err => {
            const isNetworkErr = !err || (!err._httpStatus && (err.name === 'TypeError' || !navigator.onLine));
            if (isNetworkErr && window.ReportOffline && window.ReportOffline.hasSnapshot()) {
                window.ReportOffline.notifyNetworkFallback();
                handleLocalToggle();
                return;
            }
            if (callback) callback(err);
        });
    }

    function syncParticipantRowPickupInDom(participantId, isPickedUp, extra) {
        if (!participantId) return;
        const row = document.querySelector(`tr[data-json*='"id":${participantId}']`) ||
                    document.querySelector(`tr[data-json*='"id":"${participantId}"']`);
        if (row) {
            const btnInRow = row.querySelector('button[onclick*="togglePickup"]');
            if (btnInRow) {
                if (isPickedUp) {
                    btnInRow.className = "px-2 py-1 text-xs rounded-md font-semibold border transition duration-150 bg-lime-950/50 text-lime-300 border-lime-500/40 hover:bg-lime-900/50";
                    btnInRow.textContent = 'Picked Up';
                    btnInRow.setAttribute('onclick', `togglePickup(this, ${participantId}, true)`);
                } else {
                    btnInRow.className = "px-2 py-1 text-xs rounded-md font-semibold border transition duration-150 bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700";
                    btnInRow.textContent = 'Not Picked';
                    btnInRow.setAttribute('onclick', `togglePickup(this, ${participantId}, false)`);
                }
            }
            const pickupByEl = row.querySelector('.pickup-by-label');
            if (pickupByEl) {
                const staffTxt = isPickedUp && extra && extra.picked_up_by ? String(extra.picked_up_by) : '';
                if (staffTxt) {
                    pickupByEl.textContent = staffTxt;
                    pickupByEl.title = staffTxt;
                    pickupByEl.classList.remove('hidden');
                } else {
                    pickupByEl.textContent = '';
                    pickupByEl.title = '';
                    pickupByEl.classList.add('hidden');
                }
            }
            if (row.dataset.json) {
                try {
                    let obj = JSON.parse(row.dataset.json);
                    obj.is_picked_up = !!isPickedUp;
                    if (extra && extra.picked_up_at !== undefined) obj.picked_up_at = extra.picked_up_at;
                    if (extra && extra.picked_up_by !== undefined) obj.picked_up_by = extra.picked_up_by;
                    row.dataset.json = JSON.stringify(obj);
                } catch (e) {}
            }
        }
    }

    function adjustPickupStats(isPickedUp) {
        const pickedEl = document.getElementById('stat-picked');
        const unpickedEl = document.getElementById('stat-unpicked');
        
        if (pickedEl) {
            let current = parseInt(pickedEl.textContent.replace(/\D/g, '')) || 0;
            pickedEl.textContent = isPickedUp ? (current + 1).toLocaleString('id-ID') : Math.max(0, current - 1).toLocaleString('id-ID');
        }
        if (unpickedEl) {
            let current = parseInt(unpickedEl.textContent.replace(/\D/g, '')) || 0;
            unpickedEl.textContent = isPickedUp ? Math.max(0, current - 1).toLocaleString('id-ID') : (current + 1).toLocaleString('id-ID');
        }
    }

    window.currentRpcSummary = @json($rpcSummary ?? null);

    function rpcEscHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function rpcFormatNum(val) {
        return (Number(val) || 0).toLocaleString('id-ID');
    }

    function normalizeRpcJerseyKey(rawSize) {
        let key = String(rawSize ?? '').trim().toUpperCase();
        if (!key || key === '-') return 'NO SIZE';
        if (key === 'XXL') return '2XL';
        if (key === 'XXXL') return '3XL';
        return key;
    }

    window.downloadRpcCsvReport = function() {
        const params = new URLSearchParams(window.location.search);
        const form = document.getElementById('report-filters');
        if (form) {
            const fd = new FormData(form);
            const sd = String(fd.get('start_date') || '').trim();
            const ed = String(fd.get('end_date') || '').trim();
            if (sd) params.set('start_date', sd);
            else params.delete('start_date');
            if (ed) params.set('end_date', ed);
            else params.delete('end_date');
        }
        const qs = params.toString();
        const url = "{{ route('report.rpc-export', $event->id) }}" + (qs ? '?' + qs : '');
        window.location.href = url;
    };

    window.renderRpcSummary = function(rpc) {
        if (!rpc || typeof rpc !== 'object') return;
        window.currentRpcSummary = rpc;

        const totals = rpc.totals || {};
        const elPicked = document.getElementById('rpc-total-picked');
        const elPaid = document.getElementById('rpc-total-paid');
        const elRem = document.getElementById('rpc-total-remaining');
        const elToday = document.getElementById('rpc-total-today');
        const elPct = document.getElementById('rpc-total-percent');
        const elBar = document.getElementById('rpc-total-progress-bar');

        const pct = Math.min(100, Math.max(0, Number(totals.pickup_percent) || 0));
        if (elPicked) elPicked.textContent = rpcFormatNum(totals.picked_up);
        if (elPaid) elPaid.textContent = rpcFormatNum(totals.total_paid);
        if (elRem) elRem.textContent = rpcFormatNum(totals.remaining_unpicked);
        if (elToday) elToday.textContent = rpcFormatNum(totals.picked_today);
        if (elPct) elPct.textContent = pct.toFixed(1) + '%';
        if (elBar) elBar.style.width = pct + '%';

        // 1. Jersey table (Live Sisa di Meja)
        const jerseyTbody = document.getElementById('rpc-jersey-tbody');
        const jerseyList = Array.isArray(rpc.jersey_pickup) ? rpc.jersey_pickup : [];
        if (jerseyTbody) {
            if (jerseyList.length === 0) {
                jerseyTbody.innerHTML = '<tr><td colspan="5" class="py-4 text-center text-slate-400">Belum ada data ukuran jersey peserta paid.</td></tr>';
            } else {
                jerseyTbody.innerHTML = jerseyList.map(function(j) {
                    const rem = Number(j.remaining_unpicked) || 0;
                    const remCls = rem === 0 ? 'text-slate-400' : (rem <= 5 ? 'text-amber-300' : 'text-lime-300');
                    const quotaTxt = (j.quota !== null && j.quota !== undefined) ? rpcFormatNum(j.quota) : '∞';
                    return '<tr>'
                        + '<td class="py-2 pr-2 font-bold text-white">' + rpcEscHtml(j.size) + '</td>'
                        + '<td class="py-2 px-2 text-right font-mono text-slate-200">' + rpcFormatNum(j.total_paid) + '</td>'
                        + '<td class="py-2 px-2 text-right font-mono text-slate-300">' + rpcFormatNum(j.picked_up) + '</td>'
                        + '<td class="py-2 px-2 text-right font-mono font-bold ' + remCls + '">' + rpcFormatNum(rem) + '</td>'
                        + '<td class="py-2 pl-2 text-right font-mono text-slate-400">' + quotaTxt + '</td>'
                        + '</tr>';
                }).join('');
            }
        }
        const jt = rpc.jersey_totals || {};
        const elJtPaid = document.getElementById('rpc-jersey-total-paid');
        const elJtPicked = document.getElementById('rpc-jersey-total-picked');
        const elJtRem = document.getElementById('rpc-jersey-total-remaining');
        const elJtQuota = document.getElementById('rpc-jersey-total-quota');
        if (elJtPaid) elJtPaid.textContent = rpcFormatNum(jt.total_paid);
        if (elJtPicked) elJtPicked.textContent = rpcFormatNum(jt.picked_up);
        if (elJtRem) elJtRem.textContent = rpcFormatNum(jt.remaining_unpicked);
        if (elJtQuota) elJtQuota.textContent = (jt.quota !== null && jt.quota !== undefined) ? rpcFormatNum(jt.quota) : '∞';

        // 2. Staff breakdown
        const staffEl = document.getElementById('rpc-staff-list');
        const staffList = Array.isArray(rpc.staff_breakdown) ? rpc.staff_breakdown : [];
        if (staffEl) {
            if (staffList.length === 0) {
                staffEl.innerHTML = '<div class="py-8 text-center text-xs text-slate-400">Belum ada peserta yang melakukan pengambilan race pack.</div>';
            } else {
                staffEl.innerHTML = staffList.map(function(st) {
                    const stPct = Math.min(100, Math.max(0, Number(st.percent) || 0));
                    return '<div class="p-2.5 rounded-md bg-slate-950 border border-slate-800 space-y-1.5">'
                        + '<div class="flex items-center justify-between gap-2 text-xs">'
                        + '<span class="font-semibold text-white truncate" title="' + rpcEscHtml(st.staff_name) + '">' + rpcEscHtml(st.staff_name) + '</span>'
                        + '<span class="font-mono font-bold text-lime-300 shrink-0">' + rpcFormatNum(st.total) + ' org</span>'
                        + '</div>'
                        + '<div class="w-full h-1.5 bg-slate-800 rounded-sm overflow-hidden">'
                        + '<div class="h-full bg-lime-400 rounded-sm" style="width: ' + stPct + '%"></div>'
                        + '</div>'
                        + '<div class="flex items-center justify-between text-[11px] text-slate-400 font-mono">'
                        + '<span>Hari ini: ' + rpcFormatNum(st.today_total) + ' · ' + stPct + '%</span>'
                        + '<span>Terakhir: ' + rpcEscHtml(st.last_picked_at || '-') + '</span>'
                        + '</div>'
                        + '</div>';
                }).join('');
            }
        }

        // 3. Category progress
        const catEl = document.getElementById('rpc-category-list');
        const catList = Array.isArray(rpc.category_pickup) ? rpc.category_pickup : [];
        if (catEl) {
            if (catList.length === 0) {
                catEl.innerHTML = '<div class="py-6 text-center text-xs text-slate-400">Belum ada data kategori.</div>';
            } else {
                catEl.innerHTML = catList.map(function(cat) {
                    const cPct = Math.min(100, Math.max(0, Number(cat.percent) || 0));
                    return '<div class="p-3 rounded-md bg-slate-950 border border-slate-800 space-y-1.5">'
                        + '<div class="flex items-center justify-between gap-2 text-xs">'
                        + '<span class="font-semibold text-white">' + rpcEscHtml(cat.category_name) + '</span>'
                        + '<span class="font-mono text-slate-200">'
                        + '<strong class="text-lime-300">' + rpcFormatNum(cat.picked_up) + '</strong> / ' + rpcFormatNum(cat.total_paid)
                        + ' <span class="text-slate-400">(Sisa ' + rpcFormatNum(cat.remaining_unpicked) + ')</span>'
                        + '</span>'
                        + '</div>'
                        + '<div class="w-full h-1.5 bg-slate-800 rounded-sm overflow-hidden">'
                        + '<div class="h-full bg-lime-400 rounded-sm" style="width: ' + cPct + '%"></div>'
                        + '</div>'
                        + '</div>';
                }).join('');
            }
        }

        // 4. Daily breakdown
        const dailyEl = document.getElementById('rpc-daily-list');
        const dailyList = Array.isArray(rpc.by_date) ? rpc.by_date : [];
        if (dailyEl) {
            if (dailyList.length === 0) {
                dailyEl.innerHTML = '<span class="text-xs text-slate-400">Belum ada catatan pengambilan harian.</span>';
            } else {
                dailyEl.innerHTML = dailyList.map(function(d) {
                    return '<div class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs">'
                        + '<span class="text-slate-300">' + rpcEscHtml(d.date_label) + ':</span>'
                        + '<strong class="font-mono text-lime-300 ml-1">' + rpcFormatNum(d.total) + '</strong>'
                        + '</div>';
                }).join('');
            }
        }

        // 5. Addons breakdown
        const addonsSec = document.getElementById('rpc-addons-section');
        const addonsTbody = document.getElementById('rpc-addons-tbody');
        const addonsList = Array.isArray(rpc.addons_pickup) ? rpc.addons_pickup : [];
        if (addonsSec && addonsTbody) {
            if (addonsList.length === 0) {
                addonsSec.classList.add('hidden');
            } else {
                addonsSec.classList.remove('hidden');
                addonsTbody.innerHTML = addonsList.map(function(ad) {
                    const rem = Number(ad.remaining_unpicked) || 0;
                    const remCls = rem === 0 ? 'text-slate-400' : 'text-lime-300';
                    return '<tr>'
                        + '<td class="py-1.5 pr-2 text-slate-200 font-medium">' + rpcEscHtml(ad.addon_name) + '</td>'
                        + '<td class="py-1.5 px-2 text-right font-mono text-slate-300">' + rpcFormatNum(ad.total_paid) + '</td>'
                        + '<td class="py-1.5 px-2 text-right font-mono text-slate-300">' + rpcFormatNum(ad.picked_up) + '</td>'
                        + '<td class="py-1.5 pl-2 text-right font-mono font-bold ' + remCls + '">' + rpcFormatNum(rem) + '</td>'
                        + '</tr>';
                }).join('');
            }
        }
    };

    window.adjustRpcOnPickup = function(participant, isPickedUp, staffName) {
        if (!window.currentRpcSummary || typeof window.currentRpcSummary !== 'object') return;
        const rpc = window.currentRpcSummary;
        const delta = isPickedUp ? 1 : -1;
        const p = participant || {};

        // 1. Totals
        rpc.totals = rpc.totals || { total_paid: 0, picked_up: 0, remaining_unpicked: 0, picked_today: 0, pickup_percent: 0 };
        const totalPaid = Number(rpc.totals.total_paid) || 0;
        const nextPicked = Math.max(0, (Number(rpc.totals.picked_up) || 0) + delta);
        rpc.totals.picked_up = nextPicked;
        rpc.totals.remaining_unpicked = Math.max(0, totalPaid - nextPicked);
        rpc.totals.picked_today = Math.max(0, (Number(rpc.totals.picked_today) || 0) + delta);
        rpc.totals.pickup_percent = totalPaid > 0 ? Math.round((nextPicked / totalPaid) * 1000) / 10 : 0;

        // 2. Jersey sisa di meja
        const sizeKey = normalizeRpcJerseyKey(p.jersey_size);
        if (Array.isArray(rpc.jersey_pickup)) {
            const jRow = rpc.jersey_pickup.find(function(item) {
                return normalizeRpcJerseyKey(item.size) === sizeKey;
            });
            if (jRow) {
                jRow.picked_up = Math.max(0, (Number(jRow.picked_up) || 0) + delta);
                jRow.remaining_unpicked = Math.max(0, (Number(jRow.total_paid) || 0) - jRow.picked_up);
            }
            let sumPaid = 0, sumPicked = 0, sumRem = 0;
            rpc.jersey_pickup.forEach(function(item) {
                sumPaid += Number(item.total_paid) || 0;
                sumPicked += Number(item.picked_up) || 0;
                sumRem += Number(item.remaining_unpicked) || 0;
            });
            rpc.jersey_totals = rpc.jersey_totals || {};
            rpc.jersey_totals.total_paid = sumPaid;
            rpc.jersey_totals.picked_up = sumPicked;
            rpc.jersey_totals.remaining_unpicked = sumRem;
        }

        // 3. Staff / Meja counter
        const staffLabel = String(staffName || '').trim() || 'Tanpa Nama Petugas';
        rpc.staff_breakdown = Array.isArray(rpc.staff_breakdown) ? rpc.staff_breakdown : [];
        let staffRow = rpc.staff_breakdown.find(function(st) {
            return String(st.staff_name || '').trim().toLowerCase() === staffLabel.toLowerCase();
        });
        if (delta > 0) {
            const nowDt = new Date();
            const hh = String(nowDt.getHours()).padStart(2, '0');
            const mm = String(nowDt.getMinutes()).padStart(2, '0');
            const timeTxt = 'Hari ini ' + hh + ':' + mm;
            if (staffRow) {
                staffRow.total = (Number(staffRow.total) || 0) + 1;
                staffRow.today_total = (Number(staffRow.today_total) || 0) + 1;
                staffRow.last_picked_at = timeTxt;
            } else {
                rpc.staff_breakdown.push({
                    staff_name: staffLabel,
                    total: 1,
                    today_total: 1,
                    percent: 0,
                    last_picked_at: timeTxt,
                });
            }
        } else if (staffRow) {
            staffRow.total = Math.max(0, (Number(staffRow.total) || 0) - 1);
            staffRow.today_total = Math.max(0, (Number(staffRow.today_total) || 0) - 1);
        }
        rpc.staff_breakdown = rpc.staff_breakdown.filter(function(st) { return (Number(st.total) || 0) > 0; });
        const staffGrandTotal = rpc.staff_breakdown.reduce(function(acc, st) { return acc + (Number(st.total) || 0); }, 0);
        rpc.staff_breakdown.forEach(function(st) {
            st.percent = staffGrandTotal > 0 ? Math.round(((Number(st.total) || 0) / staffGrandTotal) * 1000) / 10 : 0;
        });
        rpc.staff_breakdown.sort(function(a, b) { return (Number(b.total) || 0) - (Number(a.total) || 0); });

        // 4. Category progress
        const catName = String(p.category_name || p.category || '').trim().toLowerCase();
        if (catName && Array.isArray(rpc.category_pickup)) {
            const cRow = rpc.category_pickup.find(function(c) {
                return String(c.category_name || '').trim().toLowerCase() === catName;
            });
            if (cRow) {
                const cPaid = Number(cRow.total_paid) || 0;
                cRow.picked_up = Math.max(0, (Number(cRow.picked_up) || 0) + delta);
                cRow.remaining_unpicked = Math.max(0, cPaid - cRow.picked_up);
                cRow.percent = cPaid > 0 ? Math.round((cRow.picked_up / cPaid) * 1000) / 10 : 0;
            }
        }

        // 5. Addons progress
        if (Array.isArray(p.addons) && p.addons.length > 0 && Array.isArray(rpc.addons_pickup)) {
            p.addons.forEach(function(ad) {
                const adName = (ad && typeof ad === 'object' ? String(ad.name || '') : String(ad || '')).trim().toLowerCase();
                if (!adName) return;
                const aRow = rpc.addons_pickup.find(function(a) {
                    return String(a.addon_name || '').trim().toLowerCase() === adName;
                });
                if (aRow) {
                    const aPaid = Number(aRow.total_paid) || 0;
                    aRow.picked_up = Math.max(0, (Number(aRow.picked_up) || 0) + delta);
                    aRow.remaining_unpicked = Math.max(0, aPaid - aRow.picked_up);
                    aRow.percent = aPaid > 0 ? Math.round((aRow.picked_up / aPaid) * 1000) / 10 : 0;
                }
            });
        }

        // 6. Daily counter (today)
        const nowD = new Date();
        const todayIso = nowD.getFullYear() + '-' + String(nowD.getMonth() + 1).padStart(2, '0') + '-' + String(nowD.getDate()).padStart(2, '0');
        rpc.by_date = Array.isArray(rpc.by_date) ? rpc.by_date : [];
        let todayRow = rpc.by_date.find(function(d) { return d.date === todayIso; });
        if (todayRow) {
            todayRow.total = Math.max(0, (Number(todayRow.total) || 0) + delta);
        } else if (delta > 0) {
            rpc.by_date.unshift({ date: todayIso, date_label: 'Hari Ini', total: 1 });
        }
        rpc.by_date = rpc.by_date.filter(function(d) { return (Number(d.total) || 0) > 0; });

        window.renderRpcSummary(rpc);
    };

    function togglePickup(btn, participantId, isPickedUp) {
        const nextStatus = !isPickedUp;
        const executeToggle = function() {
            btn.disabled = true;

            performPickupToggle(participantId, nextStatus, function(err, data) {
                btn.disabled = false;
                if (err) {
                    if (err.already_picked_up) {
                        syncParticipantRowPickupInDom(participantId, true, err.participant || null);
                    }
                    alert(err.message || 'Gagal mengubah status pengambilan.');
                    return;
                }

                syncParticipantRowPickupInDom(participantId, nextStatus, data && data.participant ? data.participant : null);
            });
        };

        if (nextStatus) {
            ensureStaffIdentityBeforeAction(executeToggle);
        } else {
            executeToggle();
        }
    }

    const dmPickupToggleBtn = document.getElementById('dm-pickup-toggle-btn');
    if (dmPickupToggleBtn) {
        dmPickupToggleBtn.addEventListener('click', function() {
            const statusContainer = document.getElementById('dm-pickup-status');
            const participantId = statusContainer.dataset.participantId;
            if (!participantId) return;

            const isCurrentlyPicked = statusContainer.dataset.isPickedUp === 'true';
            const nextStatus = !isCurrentlyPicked;

            const executeModalToggle = function() {
                dmPickupToggleBtn.disabled = true;
                performPickupToggle(participantId, nextStatus, function(err, data) {
                    dmPickupToggleBtn.disabled = false;
                    if (err) {
                        if (err.already_picked_up) {
                            updateModalPickupUi({ id: participantId, is_picked_up: true });
                            syncParticipantRowPickupInDom(participantId, true, err.participant || null);
                        }
                        alert(err.message || 'Gagal mengubah status.');
                        return;
                    }

                    updateModalPickupUi({ id: participantId, is_picked_up: nextStatus });
                    syncParticipantRowPickupInDom(participantId, nextStatus, data && data.participant ? data.participant : null);
                });
            };

            if (nextStatus) {
                ensureStaffIdentityBeforeAction(executeModalToggle);
            } else {
                executeModalToggle();
            }
        });
    }

    function updateModalPickupUi(data) {
        const container = document.getElementById('dm-pickup-status');
        const isPicked = !!data.is_picked_up;
        container.dataset.isPickedUp = isPicked ? 'true' : 'false';

        if (isPicked) {
            container.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-lime-950/50 text-lime-300 border border-lime-500/30">Sudah Diambil (Picked Up)</span>`;
        } else {
            container.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-slate-800 text-slate-300 border border-slate-700">Belum Diambil (Not Picked)</span>`;
        }
    }

    function getExportUrl(format) {
        const form = document.getElementById('report-filters');
        if (!form) return '#';
        const fd = new FormData(form);
        const params = new URLSearchParams();
        for (const [k, v] of fd.entries()) {
            if (typeof v === 'string' && v.trim() !== '') {
                params.set(k, v.trim());
            }
        }
        params.set('format', format);
        return "{{ route('report.export', $event->id) }}?" + params.toString();
    }

    (function () {
        const form = document.getElementById('report-filters');
        const resetBtn = document.getElementById('report-reset');
        const salesForm = document.getElementById('sales-filters');
        const salesResetBtn = document.getElementById('sales-reset');
        const salesGroupEl = document.getElementById('sales_group');
        const salesStartEl = document.getElementById('sales_start_date');
        const salesEndEl = document.getElementById('sales_end_date');
        const salesInsightsEl = document.getElementById('sales-insights');
        const salesChartCanvas = document.getElementById('salesChart');
        const loadingEl = document.getElementById('report-loading');
        const tbody = document.getElementById('participants-tbody');
        const metaEl = document.getElementById('participants-meta');
        const paginationEl = document.getElementById('participants-pagination');
        const couponTbody = document.getElementById('coupon-tbody');

        const statTotal = document.getElementById('stat-total');
        const statSold = document.getElementById('stat-sold');
        const statPending = document.getElementById('stat-pending');
        const statRemaining = document.getElementById('stat-remaining');
        const statPicked = document.getElementById('stat-picked');
        const statUnpicked = document.getElementById('stat-unpicked');
        
        window.currentCouponReport = @json($couponReport ?? null);
        let currentCouponText = '';
        let shouldShowCouponModal = false;
        const initialSales = @json($sales ?? null);
        let salesChartInstance = null;

        function debounce(func, wait) {
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        }

        function csrfToken() {
            const meta = document.querySelector('meta[name="csrf-token"]');
            return meta ? meta.getAttribute('content') : '';
        }

        function setLoading(isLoading) {
            if (!loadingEl) return;
            loadingEl.classList.toggle('hidden', !isLoading);
            loadingEl.classList.toggle('flex', isLoading);
        }

        function formatNumber(n) {
            const num = Number(n || 0);
            return num.toLocaleString('id-ID');
        }

        function formatCurrency(n) {
            const num = Number(n || 0);
            return num.toLocaleString('id-ID', { maximumFractionDigits: 0 });
        }

        function formatDateTime(value) {
            if (!value) return '-';
            try {
                const d = new Date(value);
                return d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
            } catch (e) {
                return value;
            }
        }

        function serializeForm() {
            const fd = new FormData(form);
            const obj = {};
            for (const [k, v] of fd.entries()) {
                obj[k] = typeof v === 'string' ? v.trim() : v;
            }
            return obj;
        }

        function serializeSales() {
            return {
                sales_group: salesGroupEl ? salesGroupEl.value : '',
                sales_start_date: salesStartEl ? salesStartEl.value : '',
                sales_end_date: salesEndEl ? salesEndEl.value : '',
            };
        }

        function serializeAll() {
            return Object.assign({}, serializeForm(), serializeSales());
        }

        function setSalesInsights(sales) {
            if (!salesInsightsEl) return;
            const totals = sales && sales.totals ? sales.totals : { paid: 0, pending: 0, total: 0 };
            const paid = Number(totals.paid || 0);
            const pending = Number(totals.pending || 0);
            const total = Number(totals.total || 0);
            const conversion = total > 0 ? (paid / total) * 100 : 0;

            const days = (sales && Array.isArray(sales.labels)) ? sales.labels.length : 0;
            const avgPaid = days > 0 ? (paid / days) : 0;

            let bestVal = 0;
            let bestLabel = '-';
            if (sales && sales.series && Array.isArray(sales.series.paid) && Array.isArray(sales.labels)) {
                sales.series.paid.forEach((v, idx) => {
                    const num = Number(v || 0);
                    if (num > bestVal) {
                        bestVal = num;
                        bestLabel = sales.labels[idx] || '-';
                    }
                });
            }

            salesInsightsEl.innerHTML = [
                `<div class="flex items-center justify-between"><span class="text-slate-400">Paid</span><span class="font-mono font-bold text-emerald-400">${formatNumber(paid)}</span></div>`,
                `<div class="flex items-center justify-between"><span class="text-slate-400">Pending</span><span class="font-mono font-bold text-amber-400">${formatNumber(pending)}</span></div>`,
                `<div class="flex items-center justify-between"><span class="text-slate-400">Konversi</span><span class="font-mono font-bold text-white">${conversion.toFixed(1)}%</span></div>`,
                `<div class="flex items-center justify-between"><span class="text-slate-400">Rata-rata/hari</span><span class="font-mono font-bold text-white">${avgPaid.toFixed(1)}</span></div>`,
                bestVal ? `<div class="pt-2 border-t border-slate-800 text-[11px] text-slate-400">Puncak: <strong class="text-white">${formatNumber(bestVal)}</strong> (${bestLabel})</div>` : '',
            ].filter(Boolean).join('');
        }

        function renderSalesChart(sales) {
            if (!salesChartCanvas || typeof Chart === 'undefined') return;

            const isLight = document.body.classList.contains('theme-light');
            const labels = sales && Array.isArray(sales.labels) ? sales.labels : [];
            const series = sales && sales.series ? sales.series : {};
            const paid = Array.isArray(series.paid) ? series.paid : [];
            const pending = Array.isArray(series.pending) ? series.pending : [];

            const datasetPaid = {
                label: 'Paid',
                data: paid,
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34, 197, 94, 0.15)',
                tension: 0.25,
                fill: true,
                pointRadius: 2,
            };

            const datasetPending = {
                label: 'Pending',
                data: pending,
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.12)',
                tension: 0.25,
                fill: true,
                pointRadius: 2,
            };

            if (!salesChartInstance) {
                salesChartInstance = new Chart(salesChartCanvas.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [datasetPaid, datasetPending],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                labels: { color: isLight ? '#0f172a' : '#e2e8f0' }
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                            }
                        },
                        scales: {
                            x: {
                                ticks: { color: isLight ? '#475569' : '#94a3b8', maxRotation: 0, autoSkip: true },
                                grid: { color: isLight ? 'rgba(0,0,0,0.06)' : 'rgba(148, 163, 184, 0.15)' },
                            },
                            y: {
                                ticks: { color: isLight ? '#475569' : '#94a3b8' },
                                grid: { color: isLight ? 'rgba(0,0,0,0.06)' : 'rgba(148, 163, 184, 0.15)' },
                                beginAtZero: true,
                            }
                        }
                    }
                });
                window.reportSalesChartInstance = salesChartInstance;
            } else {
                salesChartInstance.data.labels = labels;
                salesChartInstance.data.datasets = [datasetPaid, datasetPending];
                window.reportSalesChartInstance = salesChartInstance;
                updateSalesChartTheme(isLight);
            }

            setSalesInsights(sales);
        }

        function paymentPill(status, couponCode, finalAmount, participantId) {
            const text = (status || '').toString().toLowerCase();
            const statuses = ['paid', 'pending', 'cod', 'failed', 'expired', 'cancelled'];
            let options = statuses.map(s => `<option value="${s}" ${s === text ? 'selected' : ''}>${s.toUpperCase()}</option>`).join('');
            const approveBtn = text !== 'paid'
                ? `<button type="button" onclick="approveParticipantPaid(this, ${participantId})" class="px-2 py-1 text-xs rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold transition cursor-pointer" title="Approve & Tandai Paid">Approve</button>`
                : '';

            let html = `<div class="flex flex-wrap items-center gap-1.5 justify-end md:justify-start"><select onchange="updatePaymentStatus(this, ${participantId}, this.value)" class="bg-slate-950 border border-slate-800 text-xs font-semibold rounded-md px-2 py-1 text-white focus:outline-none focus:border-slate-600 cursor-pointer">${options}</select>${approveBtn}</div>`;
            if (couponCode) {
                html += `<div class="mt-0.5 text-[10px] text-amber-400 font-mono" title="Kupon dipakai">Kupon: ${couponCode}</div>`;
                html += `<div class="text-[10px] text-slate-400">Rp ${formatCurrency(finalAmount)}</div>`;
            }
            return html;
        }

        function proofCellHtml(pObj) {
            const proofPath = pObj && pObj.payment_proof ? pObj.payment_proof : '';
            if (!proofPath) {
                return `<span class="text-slate-500">-</span>`;
            }
            const proofUrl = '/storage/' + encodeURI(String(proofPath));
            const escapedUrl = proofUrl.replace(/'/g, "\\'");
            const escapedName = String((pObj && pObj.name) || '').replace(/'/g, "\\'");
            const escapedRef = String((pObj && pObj.public_ref) || '').replace(/'/g, "\\'");
            const escapedNotes = String((pObj && pObj.proof_notes) || '').replace(/'/g, "\\'");
            return `<button type="button" onclick="openProofPreviewModal('${escapedUrl}', '${escapedName}', '${escapedRef}', '${escapedNotes}')" class="inline-flex items-center gap-1.5 px-2 py-1 text-xs rounded-md bg-emerald-950 border border-emerald-700 text-emerald-300 hover:bg-emerald-900 font-semibold transition cursor-pointer" title="Lihat Bukti Transfer"><img src="${proofUrl}" alt="Bukti" class="w-6 h-6 object-cover rounded border border-emerald-700/60" loading="lazy"><span>Lihat</span></button>`;
        }

        function renderParticipants(paginator) {
            const rows = (paginator && paginator.data) ? paginator.data : [];
            if (!rows.length) {
                tbody.innerHTML = `<tr><td colspan="11" class="px-4 py-8 text-center text-slate-400">Tidak ada data peserta yang cocok.</td></tr>`;
            } else {
                tbody.innerHTML = rows.map((p) => {
                    const addons = Array.isArray(p.addons) ? p.addons : [];
                    const addonsHtml = addons.length
                        ? `<span class="inline-flex flex-wrap gap-1 justify-end md:justify-start max-w-full">${
                            addons.map((a) => {
                                const name = (a && (a.name || a['name'])) || '-';
                                const safeTitle = String(name).replace(/"/g, '&quot;');
                                return `<span class="inline-block max-w-full truncate px-1.5 py-0.5 rounded text-[10px] font-semibold bg-slate-800 text-slate-200" title="${safeTitle}">${name}</span>`;
                            }).join('')
                        }</span>`
                        : `<span class="text-slate-500">-</span>`;

                    const jsonP = JSON.stringify(p).replace(/"/g, '&quot;');
                    let bib = p.bib_number || '-';
                    if (bib && bib.includes('-')) {
                        const parts = bib.split('-');
                        bib = parts[parts.length - 1];
                    }

                    return `
                        <tr class="participant-row hover:bg-slate-900/40 cursor-pointer" onclick="if(!event.target.closest('button') && !event.target.closest('a') && !event.target.closest('select') && !event.target.closest('.no-click')) openDetailModalFromRow(this)" data-json="${jsonP}">
                            <td class="px-3 py-2 font-semibold text-white">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Nama</span>
                                <span class="cell-value text-right md:text-left font-bold text-white text-xs sm:text-sm">${(p.name || '-')}</span>
                            </td>
                            <td class="px-3 py-2 text-slate-200">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Email</span>
                                <span class="cell-value text-right md:text-left break-all text-xs text-slate-300">${(p.email || '-')}</span>
                            </td>
                            <td class="px-3 py-2 text-slate-300">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">No Telp</span>
                                <span class="cell-value text-right md:text-left font-mono text-xs">${(p.phone || '-')}</span>
                            </td>
                            <td class="px-3 py-2 text-slate-300">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Jersey</span>
                                <span class="cell-value text-right md:text-left font-mono font-bold text-xs text-slate-200">${(p.jersey_size || '-')}</span>
                            </td>
                            <td class="px-3 py-2 text-slate-300">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">No BIB</span>
                                <span class="cell-value text-right md:text-left font-mono font-bold text-xs text-white">#${bib}</span>
                            </td>
                            <td class="px-3 py-2 text-slate-200 max-w-[180px]">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Addons</span>
                                <span class="cell-value text-right md:text-left block max-w-[180px]">${addonsHtml}</span>
                            </td>
                            <td class="px-3 py-2 text-slate-300">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Tgl Reg</span>
                                <span class="cell-value text-right md:text-left text-xs font-mono text-slate-400">${formatDateTime(p.created_at)}</span>
                            </td>
                            <td class="px-3 py-2 no-click">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Status</span>
                                <div class="cell-value text-right md:text-left">${paymentPill(p.payment_status, p.coupon_code, p.final_amount, p.id)}</div>
                            </td>
                            <td class="px-3 py-2 no-click">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Bukti</span>
                                <div class="cell-value text-right md:text-left">${proofCellHtml(p)}</div>
                            </td>
                            <td class="px-3 py-2 text-center no-click">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Picked Up</span>
                                <div class="cell-value text-right md:text-center">
                                    <button type="button" 
                                        onclick="togglePickup(this, ${p.id}, ${p.is_picked_up ? 'true' : 'false'})"
                                        class="px-2 py-1 text-xs rounded-md font-semibold border transition duration-150 ${p.is_picked_up ? 'bg-lime-950/50 text-lime-300 border-lime-500/40 hover:bg-lime-900/50' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700'}">
                                        ${p.is_picked_up ? 'Picked Up' : 'Not Picked'}
                                    </button>
                                    <div class="pickup-by-label mt-0.5 text-[10px] text-slate-400 truncate max-w-[140px] ml-auto md:mx-auto ${p.is_picked_up && p.picked_up_by ? '' : 'hidden'}" title="${String(p.picked_up_by || '').replace(/"/g, '&quot;')}">${p.is_picked_up && p.picked_up_by ? String(p.picked_up_by).replace(/</g, '&lt;') : ''}</div>
                                </div>
                            </td>
                            <td class="px-3 py-2 no-click">
                                <span class="mobile-label text-slate-400 font-bold text-xs uppercase">Aksi</span>
                                <div class="cell-value text-right md:text-left">
                                    <button type="button" 
                                        onclick="openDetailModalFromRow(this.closest('tr'))"
                                        class="px-2.5 py-1 text-xs rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-semibold transition">
                                        Detail
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            metaEl.textContent = `Menampilkan ${formatNumber(paginator.to || 0)} dari ${formatNumber(paginator.total || 0)} peserta`;
        }

        function renderPagination(paginator, currentPayload) {
            const current = Number(paginator.current_page || 1);
            const last = Number(paginator.last_page || 1);
            if (last <= 1) {
                paginationEl.innerHTML = '';
                return;
            }

            const pages = [];
            const pushPage = (p) => pages.push(p);

            pushPage(1);
            if (current - 2 > 2) pushPage('…');
            for (let p = Math.max(2, current - 2); p <= Math.min(last - 1, current + 2); p++) pushPage(p);
            if (current + 2 < last - 1) pushPage('…');
            pushPage(last);

            paginationEl.innerHTML = pages.map((p) => {
                if (p === '…') return `<span class="px-2.5 py-1 text-xs text-slate-500">…</span>`;
                const active = p === current;
                const cls = active
                    ? 'px-2.5 py-1 text-xs font-bold rounded-md bg-slate-800 text-white border border-slate-700'
                    : 'px-2.5 py-1 text-xs font-medium rounded-md bg-slate-900 text-slate-300 hover:bg-slate-800 border border-slate-800';
                return `<button type="button" class="${cls}" data-page="${p}">${p}</button>`;
            }).join('');

            paginationEl.querySelectorAll('button[data-page]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const page = Number(btn.getAttribute('data-page'));
                    if (!page || page === current) return;
                    const payload = Object.assign({}, currentPayload, { page });
                    fetchReport(payload, { participantsOnly: true });
                });
            });
        }

        function renderCoupons(coupons) {
            if (!couponTbody) return;
            const list = Array.isArray(coupons) ? coupons : [];
            if (!list.length) {
                couponTbody.innerHTML = `<tr><td colspan="3" class="px-4 py-6 text-center text-slate-400">Belum ada kupon yang terpakai.</td></tr>`;
                return;
            }

            couponTbody.innerHTML = list.map((c) => {
                return `
                    <tr class="hover:bg-slate-900/40 block md:table-row border-b border-slate-800 md:border-none mb-3 md:mb-0 bg-slate-950/20 md:bg-transparent rounded-md md:rounded-none p-3 md:p-0">
                        <td class="px-4 py-2 md:py-2.5 font-mono font-bold text-white block md:table-cell flex justify-between items-center md:block">
                            <span class="md:hidden text-slate-400 font-bold text-xs uppercase">Kode</span>
                            <span class="text-right md:text-left">${c.code}</span>
                        </td>
                        <td class="px-4 py-2 md:py-2.5 text-slate-200 block md:table-cell flex justify-between items-center md:block text-right">
                            <span class="md:hidden text-slate-400 font-bold text-xs uppercase text-left">Dipakai</span>
                            <span>${formatNumber(c.total_transactions)} kali</span>
                        </td>
                        <td class="px-4 py-2 md:py-2.5 text-slate-200 block md:table-cell flex justify-between items-center md:block text-right">
                            <span class="md:hidden text-slate-400 font-bold text-xs uppercase text-left">Total Diskon</span>
                            <span>Rp ${formatCurrency(c.total_discount)}</span>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function renderStats(report) {
            if (!report) return;
            if (statTotal && report.total_slots !== undefined) {
                statTotal.textContent = (typeof report.total_slots === 'string') ? report.total_slots : formatNumber(report.total_slots);
            }
            if (statSold && report.sold_slots !== undefined) {
                statSold.textContent = formatNumber(report.sold_slots);
            }
            if (statPending && report.pending_slots !== undefined) {
                statPending.textContent = formatNumber(report.pending_slots);
            }
            if (statRemaining && report.remaining_slots !== undefined) {
                statRemaining.textContent = (typeof report.remaining_slots === 'string') ? report.remaining_slots : formatNumber(report.remaining_slots);
            }
            if (report.pickup) {
                if (statPicked && report.pickup.picked_up !== undefined) {
                    statPicked.textContent = formatNumber(report.pickup.picked_up);
                }
                if (statUnpicked && report.pickup.not_picked_up !== undefined) {
                    statUnpicked.textContent = formatNumber(report.pickup.not_picked_up);
                }
            }

            if (report.jersey_sizes) {
                const sizes = ['XXS','XS','S','M','L','XL','2XL','3XL','4XL','5XL'];
                let totUsed = 0;
                sizes.forEach(sz => {
                    let u = Number(report.jersey_sizes[sz] || report.jersey_sizes[sz.toLowerCase()] || 0);
                    if (sz === '2XL') u += Number(report.jersey_sizes['XXL'] || report.jersey_sizes['xxl'] || 0);
                    if (sz === '3XL') u += Number(report.jersey_sizes['XXXL'] || report.jersey_sizes['xxxl'] || 0);
                    totUsed += u;

                    const uEl = document.getElementById('stat-jersey-' + sz);
                    if (uEl) uEl.textContent = formatNumber(u);

                    const qEl = document.getElementById('stat-jersey-quota-' + sz);
                    const sEl = document.getElementById('stat-jersey-sisa-' + sz);
                    if (qEl && sEl && report.jersey_stock_quotas && report.jersey_stock_quotas[sz] !== undefined) {
                        const q = Number(report.jersey_stock_quotas[sz]);
                        const s = Math.max(0, q - u);
                        sEl.textContent = s;
                        if (s === 0) {
                            sEl.className = 'text-xs font-mono font-bold text-rose-400';
                        } else if (s <= 5) {
                            sEl.className = 'text-xs font-mono font-bold text-amber-400';
                        } else {
                            sEl.className = 'text-xs font-mono font-bold text-lime-300';
                        }
                    }
                });
                const totUsedEl = document.getElementById('stat-jersey-total-used');
                if (totUsedEl) totUsedEl.textContent = formatNumber(totUsed);
            }
        }

        let activeReportAbortController = null;

        async function fetchReport(payload, opts = {}) {
            const participantsOnly = !!opts.participantsOnly;
            const forceRefresh = !!opts.refresh;

            if (!forceRefresh && window.ReportOffline && window.ReportOffline.shouldUseLocal()) {
                const localPaginator = window.ReportOffline.queryParticipantsLocally(payload);
                renderParticipants(localPaginator);
                renderPagination(localPaginator, payload);
                return;
            }

            if (activeReportAbortController) {
                activeReportAbortController.abort();
            }
            const controller = new AbortController();
            activeReportAbortController = controller;

            setLoading(true);
            const params = new URLSearchParams();
            Object.keys(payload || {}).forEach((k) => {
                const v = payload[k];
                if (v !== null && v !== undefined && String(v) !== '') {
                    params.set(k, String(v));
                }
            });
            if (participantsOnly) {
                params.set('participants_only', '1');
            }
            if (forceRefresh) {
                params.set('refresh', '1');
            }

            try {
                const res = await fetch("{{ route('report.show', $event) }}?" + params.toString(), {
                    signal: controller.signal,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                });
                if (!res.ok) throw new Error('Gagal memuat laporan');
                const data = await res.json();
                if (!data.participants_only) {
                    if (data.report) renderStats(data.report);
                    if (data.rpc_summary && typeof window.renderRpcSummary === 'function') window.renderRpcSummary(data.rpc_summary);
                    if (data.coupon_usage !== undefined) renderCoupons(data.coupon_usage);
                    if (data.sales) renderSalesChart(data.sales);
                }
                renderParticipants(data.participants);
                renderPagination(data.participants, payload);

                if (data.coupon_report) {
                    window.currentCouponReport = data.coupon_report;
                    if (shouldShowCouponModal) {
                        openCouponReportModal(currentCouponText, data.coupon_report);
                        shouldShowCouponModal = false;
                    }
                }
            } catch (e) {
                if (e && e.name === 'AbortError') {
                    return;
                }
                if (window.ReportOffline && window.ReportOffline.hasSnapshot()) {
                    window.ReportOffline.notifyNetworkFallback();
                    const localPaginator = window.ReportOffline.queryParticipantsLocally(payload);
                    renderParticipants(localPaginator);
                    renderPagination(localPaginator, payload);
                } else {
                    console.error(e);
                }
            } finally {
                if (activeReportAbortController === controller) {
                    activeReportAbortController = null;
                    setLoading(false);
                }
            }
        }

        window.refreshReportFull = function() {
            const payload = serializeAll();
            payload.page = 1;
            if (!navigator.onLine && window.ReportOffline && window.ReportOffline.hasSnapshot()) {
                const localPaginator = window.ReportOffline.queryParticipantsLocally(payload);
                renderParticipants(localPaginator);
                renderPagination(localPaginator, payload);
                return;
            }
            fetchReport(payload, { participantsOnly: false, refresh: true });
        };

        // =========================================================================
        // Offline Mode, IndexedDB Snapshot, JSON Backup & Event-Driven Auto-Sync
        // (Zero idle heartbeat: sync triggers on browser 'online' event + outbox-only retry)
        // =========================================================================
        (function initOfflineEngine() {
            const eventId = "{{ $event->id }}";
            const eventSlug = "{{ $event->slug }}";
            const eventName = @json($event->name);
            const snapshotEndpoint = "{{ route('report.offline-snapshot', $event->id) }}" + window.location.search;
            const syncEndpoint = "{{ route('report.offline-sync', $event->id) }}" + window.location.search;

            const ENABLED_KEY = 'rl_report_offline_enabled_' + eventId;
            const OUTBOX_KEY = 'rl_report_offline_outbox_' + eventId;
            const META_KEY = 'rl_report_offline_meta_' + eventId;
            const IDB_NAME = 'rl_report_offline_db_v1';
            const IDB_STORE = 'snapshots';
            const IDB_KEY = 'event_' + eventId;

            let offlineEnabled = false;
            try { offlineEnabled = localStorage.getItem(ENABLED_KEY) === '1'; } catch (e) {}

            let snapshotParticipants = [];
            let snapshotMeta = null;
            let syncInProgress = false;
            let lastNoticeText = '';
            let lastNoticeIsWarning = false;

            function openIdb() {
                return new Promise((resolve, reject) => {
                    if (!('indexedDB' in window)) {
                        reject(new Error('IndexedDB tidak didukung'));
                        return;
                    }
                    const req = indexedDB.open(IDB_NAME, 1);
                    req.onupgradeneeded = (ev) => {
                        const db = ev.target.result;
                        if (!db.objectStoreNames.contains(IDB_STORE)) {
                            db.createObjectStore(IDB_STORE);
                        }
                    };
                    req.onsuccess = () => resolve(req.result);
                    req.onerror = () => reject(req.error || new Error('Gagal membuka IndexedDB'));
                });
            }

            async function idbSave(data) {
                try {
                    const db = await openIdb();
                    await new Promise((resolve, reject) => {
                        const tx = db.transaction(IDB_STORE, 'readwrite');
                        tx.objectStore(IDB_STORE).put(data, IDB_KEY);
                        tx.oncomplete = () => resolve();
                        tx.onerror = () => reject(tx.error);
                    });
                    db.close();
                } catch (e) {
                    console.warn('IndexedDB save fallback (in-memory):', e);
                }
            }

            async function idbLoad() {
                try {
                    const db = await openIdb();
                    const res = await new Promise((resolve, reject) => {
                        const tx = db.transaction(IDB_STORE, 'readonly');
                        const req = tx.objectStore(IDB_STORE).get(IDB_KEY);
                        req.onsuccess = () => resolve(req.result || null);
                        req.onerror = () => reject(req.error);
                    });
                    db.close();
                    return res;
                } catch (e) {
                    return null;
                }
            }

            function getOutbox() {
                try {
                    const raw = localStorage.getItem(OUTBOX_KEY);
                    const parsed = raw ? JSON.parse(raw) : [];
                    return Array.isArray(parsed) ? parsed : [];
                } catch (e) {
                    return [];
                }
            }

            function saveOutbox(items) {
                try {
                    localStorage.setItem(OUTBOX_KEY, JSON.stringify(items || []));
                } catch (e) {}
                updateOfflineUi();
            }

            function saveMeta(meta) {
                snapshotMeta = meta;
                try {
                    localStorage.setItem(META_KEY, JSON.stringify(meta));
                } catch (e) {}
            }

            function loadMeta() {
                try {
                    const raw = localStorage.getItem(META_KEY);
                    return raw ? JSON.parse(raw) : null;
                } catch (e) {
                    return null;
                }
            }

            function overlayOutboxOnParticipants(list) {
                const outbox = getOutbox();
                if (!outbox.length || !Array.isArray(list)) return list;
                const map = new Map();
                outbox.forEach((op) => map.set(Number(op.participant_id), op));
                list.forEach((p) => {
                    const op = map.get(Number(p.id));
                    if (op) {
                        p.is_picked_up = !!op.is_picked_up;
                        p.picked_up_at = op.is_picked_up ? op.picked_up_at : null;
                        p.picked_up_by = op.is_picked_up ? op.picked_up_by : null;
                    }
                });
                return list;
            }

            function formatLocalTime(iso) {
                if (!iso) return '-';
                const d = new Date(iso);
                if (isNaN(d.getTime())) return String(iso);
                return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            }

            function setNotice(msg, isWarning) {
                lastNoticeText = msg || '';
                lastNoticeIsWarning = !!isWarning;
                updateOfflineUi();
            }

            function updateOfflineUi() {
                const btn = document.getElementById('btn-offline-mode');
                const icon = document.getElementById('offline-mode-icon');
                const label = document.getElementById('offline-mode-label');
                const badge = document.getElementById('offline-pending-badge');
                const bar = document.getElementById('offline-status-bar');
                const pill = document.getElementById('offline-status-pill');
                const snapMetaEl = document.getElementById('offline-snapshot-meta');
                const outboxMetaEl = document.getElementById('offline-outbox-meta');
                const noticeEl = document.getElementById('offline-sync-notice');
                const syncBtn = document.getElementById('btn-offline-sync-now');
                const refreshSnapBtn = document.getElementById('btn-offline-refresh-snap');

                const isOnline = navigator.onLine;
                const outbox = getOutbox();
                const pendingCount = outbox.length;
                const hasSnap = snapshotParticipants.length > 0;

                if (btn && label && icon) {
                    if (offlineEnabled || !isOnline) {
                        btn.className = 'px-3 py-1.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 border border-lime-400 text-xs font-bold flex items-center gap-1.5 transition';
                        icon.className = 'fa-solid fa-wifi text-xs text-slate-950';
                        label.textContent = !isOnline ? 'Offline (No Net)' : 'Offline Aktif';
                    } else {
                        btn.className = 'px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold flex items-center gap-1.5 transition';
                        icon.className = 'fa-solid fa-cloud-arrow-down text-xs text-slate-300';
                        label.textContent = 'Mode Offline';
                    }
                }

                if (badge) {
                    if (pendingCount > 0) {
                        badge.textContent = String(pendingCount);
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }

                const showBar = offlineEnabled || !isOnline || pendingCount > 0 || !!lastNoticeText;
                if (bar) {
                    bar.classList.toggle('hidden', !showBar);
                }

                if (pill) {
                    if (!isOnline) {
                        pill.className = 'px-2 py-0.5 rounded bg-amber-500 text-slate-950 font-bold uppercase tracking-wide text-[10px]';
                        pill.textContent = 'Koneksi Terputus';
                    } else if (syncInProgress) {
                        pill.className = 'px-2 py-0.5 rounded bg-slate-700 text-white font-bold uppercase tracking-wide text-[10px]';
                        pill.textContent = 'Menyinkronkan...';
                    } else if (pendingCount > 0) {
                        pill.className = 'px-2 py-0.5 rounded bg-amber-500 text-slate-950 font-bold uppercase tracking-wide text-[10px]';
                        pill.textContent = 'Menunggu Sync';
                    } else if (offlineEnabled) {
                        pill.className = 'px-2 py-0.5 rounded bg-lime-400 text-slate-950 font-bold uppercase tracking-wide text-[10px]';
                        pill.textContent = 'Mode Offline Aktif';
                    } else {
                        pill.className = 'px-2 py-0.5 rounded bg-slate-800 text-slate-200 font-bold uppercase tracking-wide text-[10px]';
                        pill.textContent = 'Online Tersinkron';
                    }
                }

                if (snapMetaEl) {
                    if (hasSnap) {
                        const savedAtStr = snapshotMeta && snapshotMeta.saved_at ? formatLocalTime(snapshotMeta.saved_at) : '-';
                        snapMetaEl.textContent = `Data lokal: ${formatNumber(snapshotParticipants.length)} peserta (diunduh ${savedAtStr})`;
                    } else {
                        snapMetaEl.textContent = 'Data lokal belum diunduh. Klik Mode Offline saat masih ada internet.';
                    }
                }

                if (outboxMetaEl) {
                    outboxMetaEl.textContent = `Antrean sync: ${pendingCount}`;
                    outboxMetaEl.className = pendingCount > 0
                        ? 'text-amber-300 font-mono font-bold'
                        : 'text-slate-300 font-mono';
                }

                if (syncBtn) {
                    syncBtn.disabled = syncInProgress || !isOnline;
                    syncBtn.classList.toggle('opacity-50', syncBtn.disabled);
                }
                if (refreshSnapBtn) {
                    refreshSnapBtn.disabled = !isOnline;
                    refreshSnapBtn.classList.toggle('opacity-50', !isOnline);
                }

                if (noticeEl) {
                    if (lastNoticeText) {
                        noticeEl.textContent = lastNoticeText;
                        noticeEl.className = 'w-full pt-2 mt-0.5 border-t border-slate-800 font-medium leading-relaxed ' + (lastNoticeIsWarning ? 'text-amber-300' : 'text-lime-300');
                        noticeEl.classList.remove('hidden');
                    } else {
                        noticeEl.classList.add('hidden');
                    }
                }
            }

            async function fetchAndStoreSnapshot(fresh) {
                const sep = snapshotEndpoint.includes('?') ? '&' : '?';
                const url = fresh ? (snapshotEndpoint + sep + 'fresh=1') : snapshotEndpoint;
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    }
                });
                if (!res.ok) {
                    throw new Error('Gagal mengunduh snapshot data peserta (HTTP ' + res.status + ').');
                }
                const data = await res.json();
                if (!data || !Array.isArray(data.participants)) {
                    throw new Error('Format snapshot peserta tidak valid.');
                }

                snapshotParticipants = overlayOutboxOnParticipants(data.participants);
                const meta = {
                    event_id: eventId,
                    event_slug: eventSlug,
                    event_name: eventName,
                    generated_at: data.generated_at || new Date().toISOString(),
                    saved_at: new Date().toISOString(),
                    total: snapshotParticipants.length,
                };
                saveMeta(meta);
                await idbSave({ meta, participants: snapshotParticipants });
                updateOfflineUi();
                return data;
            }

            function queuePickupOperation(participant, nextStatus, staffLabel) {
                const nowIso = new Date().toISOString();
                const pid = Number(participant.id);
                const outbox = getOutbox();
                const existingIdx = outbox.findIndex((op) => Number(op.participant_id) === pid);
                const entry = {
                    op_id: 'op_' + pid + '_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7),
                    participant_id: pid,
                    name: participant.name || '-',
                    bib_number: participant.bib_number || '-',
                    is_picked_up: !!nextStatus,
                    picked_up_by: nextStatus ? (staffLabel || 'Offline Staff') : null,
                    picked_up_at: nextStatus ? nowIso : null,
                };
                if (existingIdx >= 0) {
                    outbox[existingIdx] = entry;
                } else {
                    outbox.push(entry);
                }
                saveOutbox(outbox);

                patchLocalParticipant(pid, {
                    is_picked_up: !!nextStatus,
                    picked_up_by: entry.picked_up_by,
                    picked_up_at: entry.picked_up_at,
                });
                return entry;
            }

            function patchLocalParticipant(participantId, patch) {
                const pid = Number(participantId);
                const found = snapshotParticipants.find((p) => Number(p.id) === pid);
                if (found) {
                    Object.assign(found, patch);
                    idbSave({ meta: snapshotMeta || loadMeta(), participants: snapshotParticipants });
                }
            }

            function verifyQrLocally(rawCode, staffLabel) {
                let code = String(rawCode || '').trim();
                if (!code) {
                    return { success: false, message: 'Kode QR kosong.' };
                }
                if (!snapshotParticipants.length) {
                    return { success: false, message: 'Data lokal belum diunduh. Aktifkan Mode Offline saat masih terhubung internet.' };
                }

                // Normalize if scanned QR is a BIB Check URL (e.g. https://.../bib/25338 or ?bib=25338)
                if (/^https?:\/\//i.test(code)) {
                    try {
                        const u = new URL(code);
                        const qBib = u.searchParams.get('bib');
                        if (qBib) {
                            code = qBib.trim();
                        } else {
                            const segs = u.pathname.split('/').filter(Boolean);
                            const lastSeg = segs[segs.length - 1] || '';
                            if (lastSeg && lastSeg !== 'bib-check') {
                                code = decodeURIComponent(lastSeg).trim();
                            }
                        }
                    } catch (e) {}
                }

                let matched = null;
                const ticketMatch = code.match(/ticket-(\d+)(?:-(\d+))?/i);
                const bibMatch = code.match(/bib[:\s-]?([a-z0-9\-]+)/i);
                const qLower = code.toLowerCase();

                if (ticketMatch) {
                    const pid = Number(ticketMatch[1]);
                    matched = snapshotParticipants.find((p) => Number(p.id) === pid) || null;
                } else if (bibMatch) {
                    const bib = bibMatch[1].trim().toLowerCase();
                    matched = snapshotParticipants.find((p) =>
                        String(p.display_bib_number || '').trim().toLowerCase() === bib
                        || String(p.bib_number || '').trim().toLowerCase() === bib
                    ) || null;
                } else if (/^\d+$/.test(code) && Number(code) > 0) {
                    const num = Number(code);
                    matched = snapshotParticipants.find((p) => Number(p.id) === num)
                        || snapshotParticipants.find((p) => String(p.display_bib_number || '').trim().toLowerCase() === qLower)
                        || snapshotParticipants.find((p) => String(p.bib_number || '').trim().toLowerCase() === qLower)
                        || null;
                } else {
                    matched = snapshotParticipants.find((p) =>
                        String(p.display_bib_number || '').trim().toLowerCase() === qLower
                        || String(p.bib_number || '').trim().toLowerCase() === qLower
                        || String(p.phone || '').toLowerCase() === qLower
                        || String(p.id_card || '').toLowerCase() === qLower
                        || String(p.email || '').toLowerCase() === qLower
                        || String(p.name || '').toLowerCase().includes(qLower)
                    ) || null;
                }

                if (!matched) {
                    return {
                        success: false,
                        message: `Peserta dengan kode/BIB/identitas '${code}' tidak ditemukan di data lokal.`,
                    };
                }

                const displayBib = matched.display_bib_number || matched.bib_number || '-';
                const rawBib = matched.bib_number || '-';
                const paymentStatus = String(matched.payment_status || 'pending').toLowerCase();
                if (paymentStatus !== 'paid' && paymentStatus !== 'cod') {
                    return {
                        success: false,
                        message: `Tidak bisa pickup: pembayaran atas nama ${matched.name} belum lunas (Status: ${paymentStatus.toUpperCase()}).`,
                        participant: {
                            id: matched.id,
                            name: matched.name,
                            bib_number: displayBib,
                            display_bib_number: displayBib,
                            raw_bib_number: rawBib,
                            category_name: matched.category_name || '-',
                            jersey_size: matched.jersey_size || '-',
                            payment_status: paymentStatus,
                        },
                    };
                }

                if (matched.is_picked_up) {
                    const originalStaff = matched.picked_up_by || 'Staff';
                    return {
                        success: false,
                        already_picked_up: true,
                        message: `SUDAH DIAMBIL (Lokal): ${matched.name} (BIB: ${displayBib}) sudah diambil oleh ${originalStaff}.`,
                        participant: {
                            id: matched.id,
                            name: matched.name,
                            bib_number: displayBib,
                            display_bib_number: displayBib,
                            raw_bib_number: rawBib,
                            category_name: matched.category_name || '-',
                            jersey_size: matched.jersey_size || '-',
                            is_picked_up: true,
                            picked_up_at: matched.picked_up_at || null,
                            picked_up_by: originalStaff,
                            payment_status: paymentStatus,
                            age_group: matched.age_group || '-',
                            addons: Array.isArray(matched.addons) ? matched.addons.map((a) => (a && a.name) ? a.name : String(a)) : [],
                        },
                    };
                }

                const op = queuePickupOperation(matched, true, staffLabel || 'Offline Scanner');
                setNotice('Scan disimpan di antrean lokal. Akan otomatis sinkron saat internet online.', false);

                return {
                    success: true,
                    already_picked_up: false,
                    offline_queued: true,
                    message: `Verifikasi OFFLINE berhasil untuk ${matched.name} (BIB: ${displayBib}) — menunggu sinkronisasi.`,
                    participant: {
                        id: matched.id,
                        name: matched.name,
                        bib_number: displayBib,
                        display_bib_number: displayBib,
                        raw_bib_number: rawBib,
                        category_name: matched.category_name || '-',
                        jersey_size: matched.jersey_size || '-',
                        is_picked_up: true,
                        picked_up_at: op.picked_up_at,
                        picked_up_by: op.picked_up_by,
                        payment_status: paymentStatus,
                        age_group: matched.age_group || '-',
                        addons: Array.isArray(matched.addons) ? matched.addons.map((a) => (a && a.name) ? a.name : String(a)) : [],
                    },
                };
            }

            function togglePickupLocally(participantId, nextStatus, staffLabel) {
                const pid = Number(participantId);
                let matched = snapshotParticipants.find((p) => Number(p.id) === pid) || null;
                if (!matched) {
                    const row = document.querySelector(`tr[data-json*='"id":${pid}']`) ||
                                document.querySelector(`tr[data-json*='"id":"${pid}"']`);
                    if (row && row.dataset.json) {
                        try { matched = JSON.parse(row.dataset.json); } catch (e) {}
                    }
                }

                if (!matched) {
                    return { success: false, message: 'Data peserta tidak ditemukan di cache lokal.' };
                }

                const paymentStatus = String(matched.payment_status || 'pending').toLowerCase();
                if (nextStatus && paymentStatus !== 'paid' && paymentStatus !== 'cod') {
                    return { success: false, message: 'Tidak bisa pickup: status pembayaran belum paid/cod.' };
                }

                const op = queuePickupOperation(matched, nextStatus, staffLabel || 'Offline Report');
                setNotice('Perubahan status pickup disimpan di antrean lokal. Akan otomatis sinkron saat online.', false);

                return {
                    success: true,
                    offline_queued: true,
                    message: 'Status pickup disimpan lokal (menunggu sinkronisasi).',
                    participant: {
                        id: pid,
                        name: matched.name || '-',
                        bib_number: matched.bib_number || '-',
                        is_picked_up: !!nextStatus,
                        picked_up_at: op.picked_up_at,
                        picked_up_by: op.picked_up_by,
                    },
                };
            }

            function queryParticipantsLocally(payload) {
                const p = payload || {};
                const search = String(p.search || '').trim().toLowerCase();
                const categoryId = p.category_id ? String(p.category_id) : '';
                const isPickedUp = (p.is_picked_up !== undefined && p.is_picked_up !== null && String(p.is_picked_up) !== '') ? String(p.is_picked_up) : '';
                const gender = String(p.gender || '').trim().toLowerCase();
                const jerseySize = String(p.jersey_size || '').trim().toUpperCase();
                const ageGroup = String(p.age_group || '').trim().toLowerCase();
                const paymentStatus = String(p.payment_status || '').trim().toLowerCase();
                const couponId = String(p.coupon_id || '').trim();
                const addon = String(p.addon || '').trim();

                const filtered = snapshotParticipants.filter((item) => {
                    if (categoryId && String(item.race_category_id || '') !== categoryId) return false;
                    if (isPickedUp !== '' && Boolean(item.is_picked_up) !== (isPickedUp === '1')) return false;
                    if (gender && String(item.gender || '').toLowerCase() !== gender) return false;
                    if (paymentStatus && paymentStatus !== 'all' && String(item.payment_status || '').toLowerCase() !== paymentStatus) return false;

                    if (couponId) {
                        if (couponId === 'with' && !item.coupon_id) return false;
                        if (couponId === 'without' && item.coupon_id) return false;
                        if (couponId !== 'with' && couponId !== 'without' && String(item.coupon_id || '') !== couponId) return false;
                    }

                    if (addon) {
                        const addonsArr = Array.isArray(item.addons) ? item.addons : [];
                        if (addon === 'with' && addonsArr.length === 0) return false;
                        if (addon === 'without' && addonsArr.length > 0) return false;
                        if (addon !== 'with' && addon !== 'without') {
                            const hasAddon = addonsArr.some((a) => String((a && a.name) || a || '').toLowerCase() === addon.toLowerCase());
                            if (!hasAddon) return false;
                        }
                    }

                    if (jerseySize) {
                        const sz = String(item.jersey_size || '').trim().toUpperCase();
                        if (jerseySize === '2XL' || jerseySize === 'XXL') {
                            if (sz !== '2XL' && sz !== 'XXL') return false;
                        } else if (jerseySize === '3XL' || jerseySize === 'XXXL') {
                            if (sz !== '3XL' && sz !== 'XXXL') return false;
                        } else if (sz !== jerseySize) {
                            return false;
                        }
                    }

                    if (ageGroup && String(item.age_group || '').toLowerCase() !== ageGroup) return false;

                    if (search) {
                        const hay = [
                            item.name,
                            item.email,
                            item.phone,
                            item.bib_number,
                            item.id_card,
                            item.category_name,
                        ].join(' ').toLowerCase();
                        if (!hay.includes(search)) return false;
                    }

                    return true;
                });

                const perPage = Math.max(10, Math.min(200, Number(p.per_page || 25)));
                const total = filtered.length;
                const lastPage = Math.max(1, Math.ceil(total / perPage));
                const page = Math.max(1, Math.min(lastPage, Number(p.page || 1)));
                const start = (page - 1) * perPage;
                const slice = filtered.slice(start, start + perPage);

                return {
                    data: slice,
                    current_page: page,
                    last_page: lastPage,
                    from: total ? start + 1 : 0,
                    to: start + slice.length,
                    total: total,
                };
            }

            async function syncOfflineOutbox(isAuto) {
                if (syncInProgress) return;
                if (!navigator.onLine) {
                    if (!isAuto) {
                        setNotice('Perangkat masih offline. Antrean akan otomatis sinkron begitu internet kembali aktif.', true);
                    }
                    updateOfflineUi();
                    return;
                }

                const outbox = getOutbox();
                if (!outbox.length) {
                    if (!isAuto) {
                        try {
                            setNotice('Tidak ada antrean pending. Memperbarui data lokal dari server...', false);
                            await fetchAndStoreSnapshot(true);
                            setNotice('Data lokal berhasil diperbarui dari server.', false);
                        } catch (e) {
                            setNotice(e.message || 'Gagal memperbarui data lokal.', true);
                        }
                    }
                    return;
                }

                syncInProgress = true;
                updateOfflineUi();

                try {
                    const res = await fetch(syncEndpoint, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfTokenVal,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ items: outbox }),
                    });

                    if (res.status === 419 || res.status === 403) {
                        setNotice('Sesi kedaluwarsa (HTTP ' + res.status + '). Antrean tetap aman di perangkat. Klik Download JSON untuk backup, lalu muat ulang halaman dan klik Sync Sekarang.', true);
                        return;
                    }

                    if (!res.ok) {
                        throw new Error('Gagal sinkronisasi (HTTP ' + res.status + ').');
                    }

                    const data = await res.json();
                    const results = Array.isArray(data.results) ? data.results : [];
                    const resultMap = new Map();
                    results.forEach((r) => resultMap.set(String(r.op_id), r));

                    const remaining = [];
                    const conflictMessages = [];
                    const errorMessages = [];

                    outbox.forEach((op) => {
                        const r = resultMap.get(String(op.op_id));
                        if (!r) {
                            remaining.push(op);
                            return;
                        }
                        if (r.status === 'synced' || r.status === 'already_synced') {
                            patchLocalParticipant(op.participant_id, {
                                is_picked_up: !!r.is_picked_up,
                                picked_up_by: r.picked_up_by || null,
                                picked_up_at: r.picked_up_at || null,
                            });
                            if (typeof syncParticipantRowPickupInDom === 'function') {
                                syncParticipantRowPickupInDom(op.participant_id, !!r.is_picked_up, r);
                            }
                        } else if (r.status === 'conflict') {
                            conflictMessages.push(r.message || ('Konflik peserta #' + op.participant_id));
                            patchLocalParticipant(op.participant_id, {
                                is_picked_up: true,
                                picked_up_by: r.picked_up_by || null,
                                picked_up_at: r.picked_up_at || null,
                            });
                            if (typeof syncParticipantRowPickupInDom === 'function') {
                                syncParticipantRowPickupInDom(op.participant_id, true, r);
                            }
                            if (typeof addActivityLog === 'function') {
                                addActivityLog('pickup_conflict', { id: op.participant_id, name: r.name || op.name, bib: r.bib_number || op.bib_number }, r.message || 'Konflik Sync');
                            }
                        } else {
                            errorMessages.push((r.name || op.name || ('#' + op.participant_id)) + ': ' + (r.message || 'Error'));
                        }
                    });

                    saveOutbox(remaining);

                    if (conflictMessages.length || errorMessages.length) {
                        const parts = [];
                        if (data.synced_count > 0) parts.push(`${data.synced_count} berhasil disinkronkan.`);
                        if (conflictMessages.length) parts.push(`KONFLIK (${conflictMessages.length}): ` + conflictMessages.slice(0, 3).join(' | '));
                        if (errorMessages.length) parts.push(`Gagal (${errorMessages.length}): ` + errorMessages.slice(0, 2).join(' | '));
                        setNotice(parts.join(' '), true);
                    } else {
                        const syncedTotal = (data.synced_count || 0) + (data.already_synced_count || 0);
                        setNotice(`Sinkronisasi selesai (${syncedTotal} data masuk ke server pada ${formatLocalTime(data.server_time)}).`, false);
                    }

                    if (!offlineEnabled) {
                        const payload = serializeAll();
                        fetchReport(payload, { participantsOnly: false, refresh: true });
                    } else {
                        await fetchAndStoreSnapshot(false).catch(() => {});
                    }
                } catch (e) {
                    if (!isAuto) {
                        setNotice('Sinkronisasi tertunda (jaringan belum stabil). Antrean aman dan akan dicoba ulang otomatis.', true);
                    }
                } finally {
                    syncInProgress = false;
                    updateOfflineUi();
                }
            }

            async function toggleOfflineMode() {
                const btn = document.getElementById('btn-offline-mode');
                if (!offlineEnabled) {
                    if (btn) btn.disabled = true;
                    try {
                        if (navigator.onLine) {
                            setNotice('Mengunduh data peserta untuk Mode Offline...', false);
                            await fetchAndStoreSnapshot(false);
                        } else if (!snapshotParticipants.length) {
                            alert('Internet sedang terputus dan data lokal belum pernah diunduh. Hubungkan internet sebentar lalu klik Mode Offline.');
                            return;
                        }
                        offlineEnabled = true;
                        try { localStorage.setItem(ENABLED_KEY, '1'); } catch (e) {}
                        setNotice(`Mode Offline aktif (${formatNumber(snapshotParticipants.length)} peserta tersimpan lokal). Pencarian & scan QR berjalan tanpa internet dan otomatis sync saat online.`, false);
                        updateOfflineUi();
                    } catch (e) {
                        setNotice(e.message || 'Gagal mengaktifkan Mode Offline.', true);
                    } finally {
                        if (btn) btn.disabled = false;
                    }
                } else {
                    const outbox = getOutbox();
                    if (outbox.length > 0 && navigator.onLine) {
                        await syncOfflineOutbox(false);
                    }
                    offlineEnabled = false;
                    try { localStorage.setItem(ENABLED_KEY, '0'); } catch (e) {}
                    if (getOutbox().length === 0) {
                        setNotice('', false);
                    }
                    updateOfflineUi();
                    if (navigator.onLine) {
                        const payload = serializeAll();
                        fetchReport(payload, { participantsOnly: false, refresh: true });
                    }
                }
            }

            async function refreshOfflineSnapshot() {
                if (!navigator.onLine) {
                    setNotice('Tidak bisa memperbarui data lokal saat internet mati.', true);
                    return;
                }
                try {
                    if (getOutbox().length > 0) {
                        await syncOfflineOutbox(false);
                    }
                    setNotice('Mengunduh snapshot terbaru dari server...', false);
                    await fetchAndStoreSnapshot(true);
                    setNotice(`Data lokal diperbarui (${formatNumber(snapshotParticipants.length)} peserta).`, false);
                    if (offlineEnabled) {
                        const payload = serializeAll();
                        const localPaginator = queryParticipantsLocally(payload);
                        renderParticipants(localPaginator);
                        renderPagination(localPaginator, payload);
                    }
                } catch (e) {
                    setNotice(e.message || 'Gagal memperbarui data lokal.', true);
                }
            }

            async function downloadOfflineJsonBackup() {
                const btn = document.getElementById('btn-download-json');
                if (btn) btn.disabled = true;
                try {
                    if (!snapshotParticipants.length && navigator.onLine) {
                        await fetchAndStoreSnapshot(false);
                    }
                    if (!snapshotParticipants.length) {
                        alert('Belum ada data lokal yang tersimpan dan perangkat sedang offline.');
                        return;
                    }

                    const outbox = getOutbox();
                    const backupObj = {
                        exported_at: new Date().toISOString(),
                        event: {
                            id: Number(eventId),
                            name: eventName,
                            slug: eventSlug,
                        },
                        offline_mode: offlineEnabled,
                        snapshot_generated_at: snapshotMeta ? snapshotMeta.generated_at : null,
                        total_participants: snapshotParticipants.length,
                        pending_outbox_count: outbox.length,
                        pending_outbox: outbox,
                        participants: snapshotParticipants,
                    };

                    const blob = new Blob([JSON.stringify(backupObj, null, 2)], { type: 'application/json;charset=utf-8' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    const stamp = new Date().toISOString().replace(/[:T]/g, '-').slice(0, 16);
                    a.href = url;
                    a.download = `ruanglari-offline-${eventSlug}-${stamp}.json`;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    setTimeout(() => URL.revokeObjectURL(url), 1000);
                } catch (e) {
                    alert(e.message || 'Gagal mengunduh file JSON.');
                } finally {
                    if (btn) btn.disabled = false;
                }
            }

            window.ReportOffline = {
                hasSnapshot: () => snapshotParticipants.length > 0,
                shouldUseLocal: () => (offlineEnabled || !navigator.onLine) && snapshotParticipants.length > 0,
                verifyQrLocally,
                togglePickupLocally,
                queryParticipantsLocally,
                patchLocalParticipant,
                notifyNetworkFallback: () => {
                    setNotice('Koneksi ke server terputus — beralih otomatis ke data lokal. Perubahan akan sinkron otomatis saat online.', true);
                    updateOfflineUi();
                },
            };

            window.toggleOfflineMode = toggleOfflineMode;
            window.syncOfflineOutbox = syncOfflineOutbox;
            window.refreshOfflineSnapshot = refreshOfflineSnapshot;
            window.downloadOfflineJsonBackup = downloadOfflineJsonBackup;

            // Event-driven network listeners (zero idle heartbeat)
            window.addEventListener('online', () => {
                updateOfflineUi();
                if (getOutbox().length > 0) {
                    syncOfflineOutbox(true);
                }
            });
            window.addEventListener('offline', () => {
                setNotice(
                    snapshotParticipants.length > 0
                        ? 'Internet terputus. Pencarian dan scan QR tetap jalan memakai data lokal.'
                        : 'Internet terputus dan data lokal belum diunduh.',
                    true
                );
                updateOfflineUi();
            });

            // Outbox-only safety retry (0 network calls when outbox is empty)
            setInterval(() => {
                if (navigator.onLine && !syncInProgress && getOutbox().length > 0) {
                    syncOfflineOutbox(true);
                }
            }, 25000);

            // Restore IndexedDB snapshot on page load
            (async function restoreSnapshotOnLoad() {
                snapshotMeta = loadMeta();
                const stored = await idbLoad();
                if (stored && Array.isArray(stored.participants) && stored.participants.length > 0) {
                    snapshotParticipants = overlayOutboxOnParticipants(stored.participants);
                    if (stored.meta) snapshotMeta = stored.meta;
                }
                updateOfflineUi();
                if (navigator.onLine && getOutbox().length > 0) {
                    syncOfflineOutbox(true);
                }
            })();
        })();

        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                const payload = serializeAll();
                payload.page = 1;
                const forceRefresh = form.dataset.forceRefresh === '1';
                delete form.dataset.forceRefresh;
                fetchReport(payload, { participantsOnly: false, refresh: forceRefresh });
            });

            form.querySelectorAll('select, input[type="date"], input[type="number"]').forEach((el) => {
                el.addEventListener('change', () => {
                    const couponSelect = form.querySelector('select[name="coupon_id"]');
                    const btnReport = document.getElementById('btn-show-coupon-report');
                    if (couponSelect && btnReport) {
                        const val = couponSelect.value;
                        if (val && val !== 'without') {
                            btnReport.classList.remove('hidden');
                        } else {
                            btnReport.classList.add('hidden');
                        }
                    }

                    if (el.name === 'coupon_id') {
                        const val = el.value;
                        if (val && val !== 'without') {
                            shouldShowCouponModal = true;
                            currentCouponText = el.options[el.selectedIndex]?.text || val;
                        }
                    }

                    if (typeof window.updateActiveFilterCount === 'function') {
                        window.updateActiveFilterCount();
                    }

                    const payload = serializeAll();
                    payload.page = 1;
                    const affectsSummary = el.name === 'start_date' || el.name === 'end_date';
                    fetchReport(payload, { participantsOnly: !affectsSummary });
                });
            });

            const searchInp = form.querySelector('input[name="search"]');
            if (searchInp) {
                searchInp.addEventListener('input', debounce(() => {
                    const payload = serializeAll();
                    payload.page = 1;
                    fetchReport(payload, { participantsOnly: true });
                }, 450));
            }
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                if (form) {
                    form.reset();
                    const hiddenSearch = form.querySelector('input[name="search"]');
                    if (hiddenSearch) hiddenSearch.value = '';
                    const btnReport = document.getElementById('btn-show-coupon-report');
                    if (btnReport) btnReport.classList.add('hidden');
                }
                const qInp = document.getElementById('quick-search-input');
                const fInp = document.getElementById('floating-search-input');
                const qClr = document.getElementById('quick-search-clear');
                const fClr = document.getElementById('floating-search-clear');
                if (qInp) qInp.value = '';
                if (fInp) fInp.value = '';
                if (qClr) qClr.classList.add('hidden');
                if (fClr) fClr.classList.add('hidden');
                if (typeof window.updateActiveFilterCount === 'function') {
                    window.updateActiveFilterCount();
                }
                const payload = serializeAll();
                payload.page = 1;
                fetchReport(payload, { participantsOnly: false });
            });
        }

        if (salesForm) {
            salesForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const payload = serializeAll();
                fetchReport(payload, { participantsOnly: false });
            });
        }

        if (salesResetBtn) {
            salesResetBtn.addEventListener('click', () => {
                if (salesGroupEl) salesGroupEl.value = 'day';
                if (salesStartEl) salesStartEl.value = '';
                if (salesEndEl) salesEndEl.value = '';
                const payload = serializeAll();
                fetchReport(payload, { participantsOnly: false });
            });
        }

        // Coupon Report Modal Logic
        window.triggerManualCouponReport = function() {
            const couponSelect = form ? form.querySelector('select[name="coupon_id"]') : null;
            if (couponSelect && couponSelect.value && couponSelect.value !== 'without') {
                const text = couponSelect.options[couponSelect.selectedIndex]?.text || couponSelect.value;
                if (window.currentCouponReport) {
                    openCouponReportModal(text, window.currentCouponReport);
                } else {
                    shouldShowCouponModal = true;
                    currentCouponText = text;
                    const payload = serializeAll();
                    payload.page = 1;
                    fetchReport(payload, { participantsOnly: true });
                }
            }
        };

        window.openCouponReportModal = function(couponName, reportData) {
            const modal = document.getElementById('coupon-report-modal');
            const subtitle = document.getElementById('coupon-modal-subtitle');
            const summaryContainer = document.getElementById('coupon-jersey-summary');
            const tbody = document.getElementById('coupon-participants-tbody');
            if (!modal) return;

            if (subtitle) subtitle.textContent = 'Kupon: ' + couponName;

            if (summaryContainer && reportData.jersey_totals) {
                summaryContainer.innerHTML = Object.entries(reportData.jersey_totals).map(([size, count]) => {
                    return `<span class="px-2 py-1 bg-slate-800 text-slate-200 border border-slate-700 rounded-md font-mono font-bold text-xs">${size}: ${count}</span>`;
                }).join('');
            }

            renderCouponModalTable(reportData.participants || []);
            modal.classList.remove('hidden');
        };

        window.closeCouponReportModal = function() {
            const modal = document.getElementById('coupon-report-modal');
            if (modal) modal.classList.add('hidden');
        };

        window.filterCouponModalTable = function() {
            if (!window.currentCouponReport || !window.currentCouponReport.participants) return;
            const val = document.getElementById('couponModalFilterPickup')?.value || 'all';
            let list = window.currentCouponReport.participants;
            if (val === '1') {
                list = list.filter(p => p.is_picked_up);
            } else if (val === '0') {
                list = list.filter(p => !p.is_picked_up);
            }
            renderCouponModalTable(list);
        };

        function renderCouponModalTable(participants) {
            const tbody = document.getElementById('coupon-participants-tbody');
            if (!tbody) return;

            if (!participants.length) {
                tbody.innerHTML = `<tr><td colspan="4" class="px-3 py-4 text-center text-slate-400">Tidak ada data.</td></tr>`;
                return;
            }

            tbody.innerHTML = participants.map(p => {
                const pickedBadge = p.is_picked_up 
                    ? `<span class="rep-badge-ok px-1.5 py-0.5 rounded text-[10px] font-bold">Picked Up</span>`
                    : `<span class="rep-badge-neutral px-1.5 py-0.5 rounded text-[10px] font-bold">Not Picked</span>`;

                return `
                    <tr class="hover:bg-slate-900/30">
                        <td class="px-3 py-2 font-medium text-white">${p.name}</td>
                        <td class="px-3 py-2 font-mono text-white font-bold">#${p.bib}</td>
                        <td class="px-3 py-2 font-mono">${p.jersey_size}</td>
                        <td class="px-3 py-2">${pickedBadge}</td>
                    </tr>
                `;
            }).join('');
        }

        // Doorprize Draw System
        window.doorprizeParticipants = [];
        window.doorprizeInterval = null;
        window.doorprizeIsSpinning = false;
        window.doorprizeWinners = [];

        window.toggleDoorprizeFullscreen = function() {
            const card = document.getElementById('doorprizeModalCard');
            if (!card) return;
            
            if (!document.fullscreenElement) {
                card.requestFullscreen().catch(err => {
                    alert(`Gagal mengaktifkan mode Fullscreen: ${err.message}`);
                });
            } else {
                document.exitFullscreen();
            }
        };

        document.addEventListener('fullscreenchange', () => {
            const icon = document.getElementById('fullscreenIcon');
            if (!icon) return;
            if (document.fullscreenElement) {
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4h4v4M20 4h-4v4M4 20h4v-4M20 20h-4v-4" />';
            } else {
                icon.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4" />';
            }
        });

        window.openDoorprizeModal = function() {
            document.getElementById('doorprizeModal').classList.remove('hidden');
            renderDoorprizeWinnersList();
            
            const btnStart = document.getElementById('btnStartDoorprize');
            const totalPaidEl = document.getElementById('doorprizeTotalPaid');
            if (btnStart) {
                btnStart.disabled = true;
                btnStart.classList.add('opacity-50', 'cursor-not-allowed');
                btnStart.innerHTML = `<span>Memuat Data...</span>`;
            }
            if (totalPaidEl) totalPaidEl.textContent = 'Memuat...';
            
            const filters = typeof serializeAll === 'function' ? serializeAll() : {};
            const url = new URL("{{ route('report.doorprize-list', $event) }}", window.location.origin);
            Object.keys(filters).forEach(key => {
                if (filters[key] !== null && filters[key] !== undefined && filters[key] !== '') {
                    url.searchParams.set(key, filters[key]);
                }
            });
            
            fetch(url.toString())
                .then(response => response.json())
                .then(res => {
                    if (res.success) {
                        window.doorprizeParticipants = res.data || [];
                        if (totalPaidEl) totalPaidEl.textContent = window.doorprizeParticipants.length;
                        
                        if (window.doorprizeParticipants.length > 0) {
                            if (btnStart) {
                                btnStart.disabled = false;
                                btnStart.classList.remove('opacity-50', 'cursor-not-allowed');
                                btnStart.innerHTML = `<span>Mulai Undian</span>`;
                            }
                        } else {
                            if (btnStart) {
                                btnStart.innerHTML = `<span>Tidak ada data Paid</span>`;
                            }
                        }
                    } else {
                        alert('Gagal mengambil data peserta: ' + (res.message || 'Error'));
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Gagal mengambil data peserta.');
                });
        };

        window.closeDoorprizeModal = function() {
            if (window.doorprizeIsSpinning) {
                window.stopDoorprizeDraw();
            }
            document.getElementById('doorprizeModal').classList.add('hidden');
        };

        window.startDoorprizeDraw = function() {
            if (window.doorprizeIsSpinning) return;
            
            let pool = [...window.doorprizeParticipants];
            const excludeWinners = document.getElementById('doorprizeExcludeWinners').checked;
            
            if (excludeWinners) {
                const winnersKeys = getDoorprizeWinnersFromStorage().map(w => w.id);
                pool = pool.filter(p => !winnersKeys.includes(p.id));
            }
            
            if (pool.length === 0) {
                alert('Semua peserta paid sudah terpilih atau kolam undian kosong!');
                return;
            }
            
            const drawNameInput = document.getElementById('doorprizeDrawName');
            const drawName = drawNameInput ? drawNameInput.value.trim() : '';
            if (!drawName) {
                alert('Silakan masukkan nama undian terlebih dahulu.');
                if (drawNameInput) drawNameInput.focus();
                return;
            }
            
            window.doorprizeIsSpinning = true;
            
            document.getElementById('doorprizePlaceholder').classList.add('hidden');
            document.getElementById('doorprizeWinner').classList.add('hidden');
            document.getElementById('doorprizeLiveSpin').classList.remove('hidden');
            
            document.getElementById('liveDrawName').textContent = drawName;
            
            const board = document.getElementById('doorprizeDrawBoard');
            board.classList.add('border-sky-500');
            board.classList.remove('border-lime-400');
            
            const btnStart = document.getElementById('btnStartDoorprize');
            const btnStop = document.getElementById('btnStopDoorprize');
            
            btnStart.disabled = true;
            btnStart.classList.add('opacity-50', 'cursor-not-allowed');
            
            btnStop.disabled = false;
            btnStop.classList.remove('bg-slate-800', 'text-slate-300', 'border', 'border-slate-700', 'cursor-not-allowed');
            btnStop.classList.add('bg-rose-600', 'hover:bg-rose-500', 'text-white');
            
            const liveBib = document.getElementById('liveBib');
            
            window.doorprizeInterval = setInterval(() => {
                const randIdx = Math.floor(Math.random() * pool.length);
                const candidate = pool[randIdx];
                if (candidate) {
                    const bib = candidate.bib_number || '';
                    const parts = bib.split('-');
                    const lastPart = parts[parts.length - 1] || '';
                    let processedBib = '-';
                    if (lastPart) {
                        processedBib = lastPart.startsWith('0') ? '5' + lastPart.substring(1) : lastPart;
                    }
                    liveBib.textContent = processedBib;
                }
            }, 50);
        };

        window.stopDoorprizeDraw = function() {
            if (!window.doorprizeIsSpinning) return;
            
            clearInterval(window.doorprizeInterval);
            window.doorprizeIsSpinning = false;
            
            let pool = [...window.doorprizeParticipants];
            const excludeWinners = document.getElementById('doorprizeExcludeWinners').checked;
            if (excludeWinners) {
                const winnersKeys = getDoorprizeWinnersFromStorage().map(w => w.id);
                pool = pool.filter(p => !winnersKeys.includes(p.id));
            }
            
            if (pool.length === 0) {
                alert('Undian tidak valid.');
                return;
            }
            
            const finalWinner = pool[Math.floor(Math.random() * pool.length)];
            const drawName = (document.getElementById('doorprizeDrawName')?.value || 'Undian').trim();
            
            document.getElementById('doorprizeLiveSpin').classList.add('hidden');
            document.getElementById('doorprizeWinner').classList.remove('hidden');
            
            const board = document.getElementById('doorprizeDrawBoard');
            board.classList.remove('border-sky-500');
            board.classList.add('border-lime-400');
            
            document.getElementById('winnerDrawName').textContent = drawName;
            
            const bib = finalWinner.bib_number || '';
            const parts = bib.split('-');
            const lastPart = parts[parts.length - 1] || '';
            let processedBib = '-';
            if (lastPart) {
                processedBib = lastPart.startsWith('0') ? '5' + lastPart.substring(1) : lastPart;
            }
            document.getElementById('winnerBib').textContent = processedBib;
            
            const btnStart = document.getElementById('btnStartDoorprize');
            const btnStop = document.getElementById('btnStopDoorprize');
            
            btnStart.disabled = false;
            btnStart.classList.remove('opacity-50', 'cursor-not-allowed');
            btnStart.innerHTML = `<span>Mulai Undian</span>`;
            
            btnStop.disabled = true;
            btnStop.classList.remove('bg-rose-600', 'hover:bg-rose-500', 'text-white');
            btnStop.classList.add('bg-slate-800', 'text-slate-300', 'border', 'border-slate-700', 'cursor-not-allowed');
            
            saveWinnerToStorage(finalWinner, drawName);
            renderDoorprizeWinnersList();
        };

        function getDoorprizeWinnersFromStorage() {
            try {
                return JSON.parse(localStorage.getItem('doorprize_winners_' + '{{ $event->id }}') || '[]');
            } catch(e) {
                return [];
            }
        }

        function saveWinnerToStorage(winner, drawName) {
            const list = getDoorprizeWinnersFromStorage();
            list.push({
                id: winner.id,
                bib_number: winner.bib_number,
                name: winner.name,
                phone: winner.phone || '-',
                address: winner.address || '-',
                draw_name: drawName,
                drawn_at: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
            });
            try {
                localStorage.setItem('doorprize_winners_' + '{{ $event->id }}', JSON.stringify(list));
            } catch(e) {}
        }

        window.clearDoorprizeWinners = function() {
            if (!confirm('Apakah Anda yakin ingin menghapus seluruh daftar pemenang doorprize?')) return;
            localStorage.removeItem('doorprize_winners_' + '{{ $event->id }}');
            renderDoorprizeWinnersList();
        };

        function renderDoorprizeWinnersList() {
            const container = document.getElementById('doorprizeWinnerList');
            if (!container) return;
            const list = getDoorprizeWinnersFromStorage();
            
            if (list.length === 0) {
                container.innerHTML = '<div class="text-xs text-slate-400 text-center py-8">Belum ada pemenang yang ditarik.</div>';
                return;
            }
            
            let html = '';
            list.slice().reverse().forEach((w) => {
                html += `
                <div class="bg-slate-900 border border-slate-800 rounded-md p-2.5 flex flex-col gap-1 transition hover:border-slate-700">
                    <div class="flex justify-between items-center">
                        <span class="rep-badge-neutral text-[10px] px-1.5 py-0.5 rounded font-bold font-mono">BIB ${w.bib_number}</span>
                        <span class="text-[10px] text-slate-400 font-mono">${w.drawn_at}</span>
                    </div>
                    ${w.draw_name ? `<div class="text-[10px] text-amber-400 font-semibold tracking-wide uppercase">${w.draw_name}</div>` : ''}
                    <div class="text-xs font-bold text-white truncate" title="${w.name}">${w.name}</div>
                    <div class="text-[10px] text-slate-300 flex flex-col gap-0.5 border-t border-slate-800 pt-1">
                        <span class="truncate">Telp: ${w.phone}</span>
                        <span class="truncate" title="${w.address}">Alamat: ${w.address}</span>
                    </div>
                </div>`;
            });
            container.innerHTML = html;
        }

        window.exportDoorprizeWinners = function() {
            const list = getDoorprizeWinnersFromStorage();
            if (list.length === 0) {
                alert('Belum ada pemenang untuk diunduh.');
                return;
            }
            
            let csvContent = "data:text/csv;charset=utf-8,";
            csvContent += "No,Draw Name,BIB Number,Name,Phone,Address,Drawn At\n";
            
            list.forEach((w, idx) => {
                const row = [
                    idx + 1,
                    `"${(w.draw_name || '').replace(/"/g, '""')}"`,
                    `"${w.bib_number}"`,
                    `"${w.name.replace(/"/g, '""')}"`,
                    `"${w.phone}"`,
                    `"${w.address.replace(/"/g, '""')}"`,
                    `"${w.drawn_at}"`
                ].join(",");
                csvContent += row + "\n";
            });
            
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "Doorprize_Winners_" + "{{ Str::slug($event->name) }}" + "_" + new Date().toISOString().slice(0,10) + ".csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        };

        window.toggleReportFilters = function(forceOpen) {
            const formEl = document.getElementById('report-filters');
            const toggleBtn = document.getElementById('toggle-filters-btn');
            const icon = document.getElementById('toggle-filters-icon');
            const text = document.getElementById('toggle-filters-text');
            if (!formEl) return;
            const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : formEl.classList.contains('hidden');
            if (shouldOpen) {
                formEl.classList.remove('hidden');
                if (icon) icon.className = 'fa-solid fa-chevron-up text-xs text-slate-300';
                if (text) text.textContent = 'Tutup Filter';
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
                try { localStorage.setItem('reportFiltersCollapsed', '0'); } catch(e) {}
            } else {
                formEl.classList.add('hidden');
                if (icon) icon.className = 'fa-solid fa-sliders text-xs text-slate-300';
                if (text) text.textContent = 'Filter';
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
                try { localStorage.setItem('reportFiltersCollapsed', '1'); } catch(e) {}
            }
        };

        window.updateActiveFilterCount = function() {
            const formEl = document.getElementById('report-filters');
            if (!formEl) return 0;
            let count = 0;
            const pay = formEl.querySelector('[name="payment_status"]')?.value || 'all';
            if (pay !== 'all') count++;
            ['is_picked_up', 'gender', 'category_id', 'coupon_id', 'addon', 'jersey_size', 'age_group', 'min_age', 'max_age', 'start_date', 'end_date'].forEach((name) => {
                const val = formEl.querySelector(`[name="${name}"]`)?.value || '';
                if (String(val).trim() !== '') count++;
            });
            const perPage = formEl.querySelector('[name="per_page"]')?.value || '25';
            if (String(perPage) !== '25') count++;

            ['active-filters-count', 'floating-filter-count'].forEach((id) => {
                const badge = document.getElementById(id);
                if (!badge) return;
                badge.textContent = String(count);
                badge.classList.toggle('hidden', count === 0);
            });
            return count;
        };

        window.openFiltersFromFloatingDock = function() {
            window.toggleReportFilters(true);
            const quickBar = document.getElementById('report-quick-bar');
            if (quickBar) {
                const y = quickBar.getBoundingClientRect().top + window.scrollY - 76;
                window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
            }
        };

        if (typeof window.openProofPreviewModal !== 'function') {
            window.openProofPreviewModal = function(url, name, ref, notes) {
                let m = document.getElementById('report-proof-modal');
                if (!m) {
                    m = document.createElement('div');
                    m.id = 'report-proof-modal';
                    m.className = 'fixed inset-0 hidden items-center justify-center p-4 bg-slate-950/85';
                    m.style.zIndex = '10020';
                    m.innerHTML = `<div class="rep-modal-card bg-slate-900 border border-slate-800 rounded-lg max-w-lg w-full overflow-hidden shadow-xl">
                        <div class="rep-modal-surface px-4 py-3 border-b border-slate-800 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-brand-heading text-sm font-bold text-white truncate" id="rpm-title">Bukti Pembayaran</div>
                                <div class="text-xs text-slate-400 font-mono mt-0.5" id="rpm-sub"></div>
                            </div>
                            <button type="button" onclick="document.getElementById('report-proof-modal').classList.add('hidden');document.getElementById('report-proof-modal').classList.remove('flex');" class="px-2.5 py-1 rounded-md bg-slate-800 text-xs font-semibold text-slate-200 hover:bg-slate-700 cursor-pointer shrink-0">Tutup</button>
                        </div>
                        <div class="p-4 space-y-3">
                            <div id="rpm-body" class="rep-modal-surface bg-slate-950 border border-slate-800 rounded-md p-2 flex items-center justify-center max-h-[65vh] overflow-auto"></div>
                            <div id="rpm-notes" class="text-xs text-slate-300 hidden leading-relaxed"></div>
                            <div class="flex justify-end gap-2">
                                <a id="rpm-open-new" href="#" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white">Buka Tab Baru</a>
                            </div>
                        </div>
                    </div>`;
                    document.body.appendChild(m);
                }
                document.getElementById('rpm-title').textContent = 'Bukti Pembayaran — ' + (name || 'Peserta');
                document.getElementById('rpm-sub').textContent = ref ? ('No. Reg: ' + ref) : '';
                const notesEl = document.getElementById('rpm-notes');
                if (notes) {
                    notesEl.textContent = 'Catatan: ' + notes;
                    notesEl.classList.remove('hidden');
                } else {
                    notesEl.classList.add('hidden');
                }
                document.getElementById('rpm-open-new').href = url;
                const body = document.getElementById('rpm-body');
                if (url.toLowerCase().endsWith('.pdf')) {
                    body.innerHTML = `<iframe src="${url}" class="w-full h-[55vh] rounded"></iframe>`;
                } else {
                    body.innerHTML = `<img src="${url}" alt="Bukti Pembayaran" class="max-w-full max-h-[60vh] object-contain rounded">`;
                }
                m.classList.remove('hidden');
                m.classList.add('flex');
            };
        }

        window.approveParticipantPaid = function(btn, participantId) {
            if (!confirm('Approve pembayaran ini sebagai PAID dan kirim email e-Ticket ke peserta?')) {
                return;
            }
            const row = btn.closest('tr');
            const selectEl = row ? row.querySelector('select') : null;
            if (selectEl) {
                selectEl.value = 'paid';
            }
            window.updatePaymentStatus(selectEl || btn, participantId, 'paid', true);
        };

        window.updatePaymentStatus = function(selectEl, participantId, newStatus, showSuccessMessage) {
            if (selectEl) selectEl.disabled = true;
            const eventId = "{{ $event->id }}";
            const url = `/reports/${eventId}/participants/${participantId}/status`;
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    payment_status: newStatus
                })
            })
            .then(r => {
                if (!r.ok) return r.json().then(err => { throw err; });
                return r.json();
            })
            .then(data => {
                if (selectEl) selectEl.disabled = false;
                if (data.success) {
                    if (showSuccessMessage && data.message) {
                        alert(data.message);
                    }
                    const filterForm = document.getElementById('report-filters');
                    if (filterForm) {
                        filterForm.dataset.forceRefresh = '1';
                        filterForm.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                    }
                } else {
                    alert(data.message || 'Gagal mengubah status pembayaran.');
                }
            })
            .catch(err => {
                if (selectEl) selectEl.disabled = false;
                alert(err.message || 'Terjadi kesalahan sistem');
            });
        };

        const activeFilterCountOnLoad = typeof window.updateActiveFilterCount === 'function' ? window.updateActiveFilterCount() : 0;
        const savedCollapsed = (() => {
            try { return localStorage.getItem('reportFiltersCollapsed'); } catch(e) { return null; }
        })();
        if (savedCollapsed === '0' || (savedCollapsed === null && activeFilterCountOnLoad > 0)) {
            window.toggleReportFilters(true);
        }

        // Quick Search & Floating Mobile Search Synchronization
        const quickSearchInp = document.getElementById('quick-search-input');
        const floatingSearchInp = document.getElementById('floating-search-input');
        const mainSearchInp = form ? form.querySelector('input[name="search"]') : null;
        const quickClearBtn = document.getElementById('quick-search-clear');
        const floatingClearBtn = document.getElementById('floating-search-clear');

        function syncSearchInputs(val, sourceEl) {
            if (quickSearchInp && sourceEl !== quickSearchInp) quickSearchInp.value = val;
            if (floatingSearchInp && sourceEl !== floatingSearchInp) floatingSearchInp.value = val;
            if (mainSearchInp && sourceEl !== mainSearchInp) mainSearchInp.value = val;
            const hasVal = String(val || '').trim().length > 0;
            if (quickClearBtn) quickClearBtn.classList.toggle('hidden', !hasVal);
            if (floatingClearBtn) floatingClearBtn.classList.toggle('hidden', !hasVal);
        }

        const triggerSearchFetch = debounce(() => {
            const payload = serializeAll();
            payload.page = 1;
            fetchReport(payload, { participantsOnly: true });
        }, 450);

        [quickSearchInp, floatingSearchInp].forEach((inp) => {
            if (!inp) return;
            inp.addEventListener('input', () => {
                syncSearchInputs(inp.value, inp);
                triggerSearchFetch();
            });
            inp.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    const payload = serializeAll();
                    payload.page = 1;
                    fetchReport(payload, { participantsOnly: true });
                    if (inp === floatingSearchInp) {
                        const tableWrap = document.getElementById('participants-table-wrapper');
                        if (tableWrap) {
                            const y = tableWrap.getBoundingClientRect().top + window.scrollY - 128;
                            window.scrollTo({ top: Math.max(0, y), behavior: 'smooth' });
                        }
                    }
                }
            });
        });

        window.clearQuickSearch = function() {
            syncSearchInputs('', null);
            const payload = serializeAll();
            payload.page = 1;
            fetchReport(payload, { participantsOnly: true });
        };

        // Floating Mobile Search visibility via IntersectionObserver
        const quickBarEl = document.getElementById('report-quick-bar');
        const floatingDockEl = document.getElementById('mobile-floating-search-dock');
        if (quickBarEl && floatingDockEl) {
            let quickBarVisible = false;
            const updateFloatingDockVisibility = () => {
                const isInputFocused = floatingSearchInp && document.activeElement === floatingSearchInp;
                floatingDockEl.classList.toggle('hidden', quickBarVisible && !isInputFocused);
            };
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    quickBarVisible = entries.some((entry) => entry.isIntersecting);
                    updateFloatingDockVisibility();
                }, { threshold: 0.1 });
                observer.observe(quickBarEl);
            } else {
                floatingDockEl.classList.remove('hidden');
            }
            if (floatingSearchInp) {
                floatingSearchInp.addEventListener('blur', () => {
                    setTimeout(updateFloatingDockVisibility, 120);
                });
            }
        }

        const initialParticipants = @json($participants);
        renderPagination(initialParticipants, serializeAll());
        renderSalesChart(initialSales);
    })();
</script>
@include('events.partials.podium-verify-modal', [
    'podiumEndpointBase' => route('report.participant.podium', ['event' => $event->id, 'participant' => '__PARTICIPANT_ID__']),
    'podiumVisibilityUrl' => route('report.podium.visibility', ['event' => $event->id]),
    'podiumEnabled' => app(\App\Services\EventCertificateService::class)->isPodiumSectionEnabled($event),
])
@endpush