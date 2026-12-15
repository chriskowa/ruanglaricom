@extends('layouts.pacerhub')

@section('title', $role === 'coach' ? 'Direktori Coach Lari — RuangLari' : 'Run Connect — Direktori Pelari RuangLari')
@section('meta_title', $role === 'coach' ? 'Direktori Coach Lari Indonesia | RuangLari' : 'Run Connect — Temukan Pelari & Komunitas Lari Indonesia | RuangLari')
@section('meta_description', $role === 'coach'
    ? 'Temukan coach lari profesional di RuangLari dan mulai berlatih dengan panduan terstruktur.'
    : 'Jelajahi direktori pelari RuangLari. Temukan rekan lari, coach, dan komunitas dengan kota serta target latihan yang sejalan dengan ritme Anda.')
@section('canonical_url', $role === 'coach' ? route('coaches.index') : route('runners.index'))

@push('styles')
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .rc-page {
        --rc-ink: #101713;
        --rc-ink-2: #18221c;
        --rc-ink-3: #202c24;
        --rc-paper: #f1f0e9;
        --rc-paper-2: #e7e8df;
        --rc-white: #fbfcf7;
        --rc-muted: #9ba79e;
        --rc-muted-dark: #657168;
        --rc-line: rgba(16, 23, 19, .12);
        --rc-line-light: rgba(251, 252, 247, .14);
        --rc-lime: #d5ff58;
        --rc-orange: #ff754e;
        --rc-forest: #294d3b;
        --rc-blue: #a7c7e7;
    }

    .rc-page .rc-btn,
    .rc-page .rc-btn:hover,
    .rc-page .rc-card:hover,
    .rc-page .rc-btn-hero:hover,
    .rc-page .rc-btn-hero-outline:hover {
        transform: none;
    }
    .rc-page .rc-link-tile {
        background: transparent;
        text-decoration: none;
    }

    .rc-page {
        background: var(--rc-paper);
        color: var(--rc-ink);
        font-family: var(--rl-font-body, 'DM Sans', system-ui, sans-serif);
        overflow-x: clip;
    }
    .rc-page * { box-sizing: border-box; }
    .rc-wrap {
        width: min(1280px, calc(100% - 48px));
        margin-inline: auto;
    }
    .rc-page svg { fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }

    .rc-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 10px;
        font-weight: 600;
        letter-spacing: .16em;
        text-transform: uppercase;
        color: var(--rc-muted-dark);
    }
    .rc-eyebrow::before {
        content: "";
        width: 22px;
        height: 1.5px;
        background: currentColor;
        opacity: .55;
    }
    .rc-eyebrow--light { color: var(--rc-lime); }

    /* ---------------------------------------------------------------- HERO */
    .rc-hero {
        position: relative;
        padding: 58px 0 54px;
        background: var(--rc-ink);
        color: var(--rc-white);
        isolation: isolate;
        overflow: hidden;
    }
    .rc-hero::before {
        content: "";
        position: absolute;
        z-index: -1;
        width: 460px;
        height: 460px;
        right: -120px;
        top: -190px;
        border: 1px solid rgba(213, 255, 88, .26);
        border-radius: 50%;
        box-shadow: 0 0 0 44px rgba(213, 255, 88, .035), 0 0 0 96px rgba(213, 255, 88, .025);
    }
    .rc-hero::after {
        content: "";
        position: absolute;
        z-index: -1;
        left: 0;
        right: 0;
        bottom: 0;
        height: 1px;
        background: rgba(213, 255, 88, .16);
    }
    .rc-crumb {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 22px;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 10px;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--rc-muted);
    }
    .rc-crumb a { color: #cbd5cf; text-decoration: none; }
    .rc-crumb a:hover { color: var(--rc-lime); }
    .rc-crumb strong { color: var(--rc-lime); font-weight: 700; }

    .rc-hero-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        gap: 48px;
        align-items: end;
    }
    .rc-hero h1 {
        margin: 14px 0 0;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: clamp(38px, 5.4vw, 68px);
        font-weight: 700;
        line-height: .94;
        letter-spacing: -.045em;
        color: #fff;
    }    .rc-hero h1 em {
        font-style: normal;
        color: var(--rc-lime);
    }
    .rc-hero p.rc-lede {
        margin: 20px 0 0;
        max-width: 560px;
        font-size: 14.5px;
        line-height: 1.7;
        color: #c5d0c8;
    }
    .rc-hero-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 0;
        margin-top: 32px;
        padding-top: 22px;
        border-top: 1px solid var(--rc-line-light);
        max-width: 560px;
    }
    .rc-hero-stat {
        flex: 1 1 0;
        min-width: 110px;
        padding-right: 18px;
    }
    .rc-hero-stat + .rc-hero-stat {
        padding-left: 18px;
        border-left: 1px solid var(--rc-line-light);
    }
    .rc-hero-stat span {
        display: block;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9.5px;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: var(--rc-muted);
    }
    .rc-hero-stat b {
        display: block;
        margin-top: 6px;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 24px;
        line-height: 1;
        letter-spacing: -.04em;
        color: #fff;
    }
    .rc-hero-stat b small {
        font-size: 12px;
        font-weight: 500;
        margin-left: 3px;
        color: var(--rc-muted);
    }
    .rc-hero-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 28px;
    }

    .rc-orbit {
        position: relative;
        width: 232px;
        height: 232px;
        margin-left: auto;
        display: grid;
        place-items: center;
        border: 1px solid rgba(213, 255, 88, .38);
        border-radius: 50%;
        color: var(--rc-lime);
    }
    .rc-orbit::before {
        content: "";
        position: absolute;
        inset: 26px;
        border: 1px dashed rgba(213, 255, 88, .2);
        border-radius: 50%;
    }
    .rc-orbit b {
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 60px;
        font-weight: 700;
        letter-spacing: -.09em;
        line-height: 1;
    }
    .rc-orbit i {
        position: absolute;
        width: 156px;
        height: 1px;
        background: var(--rc-lime);
        opacity: .45;
        transform: rotate(-45deg);
    }
    .rc-orbit small {
        position: absolute;
        bottom: 6px;
        right: -18px;
        padding: 6px 9px;
        background: var(--rc-lime);
        color: var(--rc-ink);
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9px;
        font-weight: 600;
        letter-spacing: .12em;
    }
    .rc-orbit span {
        position: absolute;
        top: -6px;
        left: -10px;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9px;
        letter-spacing: .14em;
        color: rgba(251, 252, 247, .55);
    }

    /* -------------------------------------------------------- TOP RUNNERS */
    .rc-feature {
        padding: 54px 0 0;
    }
    .rc-feature-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 28px;
        margin-bottom: 22px;
    }
    .rc-feature-head h2 {
        margin: 12px 0 0;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: clamp(26px, 3.2vw, 38px);
        font-weight: 700;
        line-height: .98;
        letter-spacing: -.04em;
    }
    .rc-feature-head h2 span { color: var(--rc-forest); }
    .rc-feature-head p {
        margin: 0;
        max-width: 320px;
        font-size: 12.5px;
        line-height: 1.65;
        color: var(--rc-muted-dark);
    }

    .rc-feature-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    .rc-feature-card {
        position: relative;
        display: grid;
        grid-template-columns: 186px minmax(0, 1fr);
        background: var(--rc-white);
        border: 1px solid var(--rc-line);
        border-radius: 4px;
        overflow: hidden;
        transition: border-color .2s ease, box-shadow .25s ease;
    }
    .rc-feature-card:hover {
        border-color: rgba(41, 77, 59, .38);
        box-shadow: 0 18px 38px -26px rgba(16, 23, 19, .5);
    }
    .rc-feature-media {
        position: relative;
        min-height: 210px;
        background: var(--rc-ink-2);
    }
    .rc-feature-media img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .rc-feature-media::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(0deg, rgba(16, 23, 19, .82), rgba(16, 23, 19, .06) 58%);
    }
    .rc-rank {
        position: absolute;
        z-index: 2;
        top: 12px;
        left: 12px;
        padding: 4px 8px;
        background: var(--rc-lime);
        color: var(--rc-ink);
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9.5px;
        font-weight: 700;
        letter-spacing: .1em;
    }
    .rc-feature-city {
        position: absolute;
        z-index: 2;
        left: 12px;
        bottom: 11px;
        display: flex;
        align-items: center;
        gap: 5px;
        color: rgba(251, 252, 247, .9);
        font-size: 10px;
    }
    .rc-feature-city svg { width: 12px; height: 12px; color: var(--rc-lime); }

    .rc-feature-body {
        display: flex;
        flex-direction: column;
        padding: 18px 18px 14px;
        min-width: 0;
    }
    .rc-feature-role {
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: var(--rc-forest);
    }
    .rc-feature-body h3 {
        margin: 7px 0 0;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 21px;
        font-weight: 700;
        line-height: 1.05;
        letter-spacing: -.035em;
    }
    .rc-feature-body h3 a { color: inherit; text-decoration: none; }
    .rc-feature-body h3 a:hover { color: var(--rc-forest); }
    .rc-feature-body p.rc-bio {
        margin: 8px 0 0;
        font-size: 11.5px;
        line-height: 1.6;
        color: var(--rc-muted-dark);
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .rc-feature-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        margin-top: auto;
        padding: 14px 0 12px;
        border-bottom: 1px solid var(--rc-line);
    }
    .rc-feature-stats span {
        display: block;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 8.5px;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--rc-muted-dark);
    }
    .rc-feature-stats b {
        display: block;
        margin-top: 3px;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 17px;
        font-weight: 700;
        letter-spacing: -.04em;
    }
    .rc-feature-stats b small {
        font-size: 9px;
        font-weight: 500;
        color: var(--rc-muted-dark);
        margin-left: 2px;
    }
    .rc-feature-actions {
        display: flex;
        align-items: center;
        gap: 7px;
        padding-top: 12px;
    }

    /* --------------------------------------------------------- DIRECTORY */
    .rc-directory {
        padding: 46px 0 72px;
    }
    .rc-toolbar {
        background: var(--rc-white);
        border: 1px solid var(--rc-line);
        border-radius: 4px;
        padding: 16px;
    }
    .rc-filters {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 190px 180px 150px;
        gap: 10px;
    }
    .rc-field { position: relative; display: block; }
    .rc-field > span {
        display: block;
        margin-bottom: 5px;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9px;
        font-weight: 600;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--rc-muted-dark);
    }
    .rc-input,
    .rc-select {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        border: 1px solid var(--rc-line);
        border-radius: 3px;
        background: var(--rc-paper);
        color: var(--rc-ink);
        font-size: 12.5px;
        font-family: inherit;
        outline: 0;
        transition: border-color .15s ease;
    }
    .rc-input { padding-left: 36px; }
    .rc-input::placeholder { color: #8e9a91; }
    .rc-input:focus,
    .rc-select:focus { border-color: var(--rc-forest); box-shadow: 0 0 0 2px rgba(41, 77, 59, .14); }
    .rc-field svg.rc-field-icon {
        position: absolute;
        left: 12px;
        top: 27px;
        width: 15px;
        height: 15px;
        color: var(--rc-muted-dark);
        pointer-events: none;
    }
    .rc-select {
        appearance: none;
        cursor: pointer;
        background-image: linear-gradient(45deg, transparent 50%, var(--rc-muted-dark) 50%), linear-gradient(135deg, var(--rc-muted-dark) 50%, transparent 50%);
        background-position: calc(100% - 16px) 18px, calc(100% - 11px) 18px;
        background-size: 5px 5px, 5px 5px;
        background-repeat: no-repeat;
    }

    .rc-toolbar-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 13px;
        padding-top: 12px;
        border-top: 1px solid var(--rc-line);
    }
    .rc-result-count {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 11.5px;
        color: var(--rc-muted-dark);
    }
    .rc-result-count b {
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 15px;
        color: var(--rc-ink);
    }
    .rc-reset {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border: 1px solid var(--rc-line);
        border-radius: 3px;
        background: transparent;
        color: var(--rc-muted-dark);
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
        transition: color .15s ease, border-color .15s ease;
    }
    .rc-reset:hover { color: var(--rc-ink); border-color: var(--rc-muted-dark); }
    .rc-reset svg { width: 13px; height: 13px; }

    /* Card grid (Run Connect runner cards) */
    .rc-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-top: 18px;
    }
    .rc-card {
        position: relative;
        display: flex;
        flex-direction: column;
        background: var(--rc-white);
        border: 1px solid var(--rc-line);
        border-radius: 4px;
        overflow: hidden;
        transition: border-color .18s ease, transform .2s cubic-bezier(.2, .75, .2, 1), box-shadow .25s ease;
    }
    .rc-card:hover {
        border-color: rgba(41, 77, 59, .4);
        transform: translateY(-3px);
        box-shadow: 0 20px 36px -26px rgba(16, 23, 19, .55);
    }
    .rc-card-cover {
        height: 78px;
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        padding: 10px 12px;
        position: relative;
        overflow: hidden;
    }
    .rc-card-cover::after {
        content: "";
        position: absolute;
        width: 92px;
        height: 92px;
        right: 18px;
        top: 26px;
        border: 1px solid currentColor;
        border-radius: 50%;
        opacity: .18;
    }
    .rc-card-cover > span {
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 8px;
        letter-spacing: .1em;
        opacity: .8;
    }
    .rc-card-cover > b {
        position: relative;
        z-index: 1;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 11px;
        font-weight: 700;
        line-height: 1.1;
        text-align: right;
        letter-spacing: -.01em;
    }
    .rc-cover-lime { background: var(--rc-lime); color: var(--rc-ink); }
    .rc-cover-forest { background: var(--rc-forest); color: var(--rc-white); }
    .rc-cover-orange { background: var(--rc-orange); color: var(--rc-ink); }
    .rc-cover-paper { background: #d9dfd2; color: var(--rc-forest); }
    .rc-cover-blue { background: var(--rc-blue); color: var(--rc-ink); }
    .rc-cover-dark { background: #26352c; color: var(--rc-lime); }

    .rc-card-avatar {
        position: absolute;
        top: 50px;
        left: 14px;
        width: 56px;
        height: 56px;
        border: 3px solid var(--rc-white);
        border-radius: 50%;
        object-fit: cover;
        background: var(--rc-paper-2);
    }
    .rc-card-body {
        display: flex;
        flex-direction: column;
        flex: 1;
        padding: 30px 14px 13px;
    }
    .rc-name-row {
        display: flex;
        align-items: center;
        gap: 6px;
        min-width: 0;
    }
    .rc-name-row h3 {
        margin: 0;
        min-width: 0;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 15px;
        font-weight: 700;
        letter-spacing: -.025em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rc-name-row h3 a { color: inherit; text-decoration: none; }
    .rc-name-row h3 a:hover { color: var(--rc-forest); }
    .rc-role-tag {
        flex: none;
        padding: 2px 5px;
        border-radius: 2px;
        background: var(--rc-paper-2);
        color: var(--rc-forest);
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 7.5px;
        font-weight: 700;
        letter-spacing: .09em;
    }
    .rc-card-loc {
        margin: 4px 0 0;
        font-size: 10.5px;
        color: var(--rc-muted-dark);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rc-card-loc i { font-style: normal; margin: 0 4px; opacity: .6; }
    .rc-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 10px;
    }
    .rc-chips span {
        padding: 3px 6px;
        border-radius: 2px;
        background: var(--rc-paper);
        color: var(--rc-muted-dark);
        font-size: 9px;
        white-space: nowrap;
    }
    .rc-chips span.rc-chip-accent {
        background: rgba(41, 77, 59, .1);
        color: var(--rc-forest);
        font-weight: 600;
    }
    .rc-card-stats {
        display: flex;
        gap: 16px;
        margin-top: auto;
        padding: 10px 0 11px;
        border-top: 1px solid var(--rc-line);
        margin-top: 12px;
    }
    .rc-card-stats div { min-width: 0; }
    .rc-card-stats b {
        display: block;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 13px;
        font-weight: 700;
        letter-spacing: -.02em;
    }
    .rc-card-stats b span {
        font-size: 9px;
        font-weight: 500;
        color: var(--rc-muted-dark);
        margin-left: 2px;
    }
    .rc-card-stats small {
        display: block;
        margin-top: 1px;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 7.5px;
        letter-spacing: .09em;
        text-transform: uppercase;
        color: var(--rc-muted-dark);
    }
    .rc-card-actions {
        display: flex;
        gap: 7px;
    }

    .rc-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 38px;
        padding: 0 14px;
        border-radius: 3px;
        border: 1px solid transparent;
        font-family: inherit;
        font-size: 11.5px;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        cursor: pointer;
        transition: background-color .16s ease, color .16s ease, border-color .16s ease, transform .2s ease;
    }
    .rc-btn:focus-visible,
    .rc-input:focus-visible,
    .rc-select:focus-visible,
    .rc-reset:focus-visible,
    .rc-icon-btn:focus-visible {
        outline: 3px solid #6d9d31;
        outline-offset: 2px;
    }
    .rc-btn-primary {
        background: var(--rc-ink);
        border-color: var(--rc-ink);
        color: var(--rc-white);
    }
    .rc-btn-primary:hover { background: var(--rc-forest); border-color: var(--rc-forest); }
    .rc-btn-lime {
        background: var(--rc-lime);
        border-color: var(--rc-lime);
        color: var(--rc-ink);
    }
    .rc-btn-lime:hover { filter: brightness(1.05); }
    .rc-btn-hero {
        background: var(--rc-lime);
        border-color: var(--rc-lime);
        color: var(--rc-ink);
        min-height: 46px;
        padding: 0 20px;
        font-size: 12.5px;
    }
    .rc-btn-hero:hover { filter: brightness(1.06); transform: translateY(-1px); }
    .rc-btn-hero-outline {
        background: rgba(16, 23, 19, .65);
        border-color: rgba(251, 252, 247, .3);
        color: var(--rc-white);
        min-height: 46px;
        padding: 0 20px;
        font-size: 12.5px;
    }
    .rc-btn-hero-outline:hover { border-color: var(--rc-lime); color: var(--rc-lime); }
    .rc-btn-outline {
        background: transparent;
        border-color: var(--rc-line);
        color: var(--rc-ink);
    }
    .rc-btn-outline:hover { border-color: var(--rc-forest); color: var(--rc-forest); }
    .rc-btn.is-following {
        background: var(--rc-lime);
        border-color: var(--rc-lime);
        color: var(--rc-ink);
    }
    .rc-btn-block { flex: 1; }
    .rc-btn[disabled] { opacity: .55; cursor: wait; }

    .rc-icon-btn {
        flex: none;
        width: 38px;
        min-height: 38px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--rc-line);
        border-radius: 3px;
        background: transparent;
        color: var(--rc-muted-dark);
        text-decoration: none;
        transition: color .15s ease, border-color .15s ease;
    }
    .rc-icon-btn:hover { color: var(--rc-forest); border-color: var(--rc-forest); }
    .rc-icon-btn svg { width: 15px; height: 15px; }

    .rc-empty {
        margin-top: 18px;
        padding: 54px 20px;
        text-align: center;
        background: var(--rc-white);
        border: 1px solid var(--rc-line);
        border-radius: 4px;
    }
    .rc-empty span {
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9px;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: var(--rc-muted-dark);
    }
    .rc-empty h3 {
        margin: 12px 0 6px;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: 25px;
        letter-spacing: -.04em;
    }
    .rc-empty p {
        margin: 0 auto 18px;
        max-width: 360px;
        font-size: 12px;
        line-height: 1.65;
        color: var(--rc-muted-dark);
    }

    /* Pagination */
    .rc-pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 30px;
    }
    .rc-page-link {
        min-width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 10px;
        border: 1px solid var(--rc-line);
        border-radius: 3px;
        background: var(--rc-white);
        color: var(--rc-ink);
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 11.5px;
        text-decoration: none;
        transition: border-color .15s ease, background-color .15s ease, color .15s ease;
    }
    .rc-page-link:hover { border-color: var(--rc-forest); color: var(--rc-forest); }
    .rc-page-link.is-current {
        background: var(--rc-ink);
        border-color: var(--rc-ink);
        color: var(--rc-white);
    }
    .rc-page-link.is-disabled {
        opacity: .4;
        pointer-events: none;
    }
    .rc-page-gap {
        padding: 0 4px;
        color: var(--rc-muted-dark);
        font-size: 11px;
    }
    .rc-page-summary {
        width: 100%;
        text-align: center;
        margin-top: 4px;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9.5px;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--rc-muted-dark);
    }

    /* ------------------------------------------------------------ BAND */
    .rc-band {
        background: var(--rc-forest);
        color: var(--rc-white);
        padding: 52px 0;
    }
    .rc-band-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
        gap: 44px;
        align-items: center;
    }
    .rc-band h2 {
        margin: 12px 0 0;
        font-family: var(--rl-font-heading, 'Space Grotesk', system-ui, sans-serif);
        font-size: clamp(25px, 3.4vw, 38px);
        font-weight: 700;
        line-height: .98;
        letter-spacing: -.045em;
        color: #fff;
    }
    .rc-band h2 em { font-style: normal; color: var(--rc-lime); }
    .rc-band p {
        margin: 14px 0 0;
        max-width: 480px;
        font-size: 12.5px;
        line-height: 1.7;
        color: rgba(251, 252, 247, .68);
    }
    .rc-links {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
    .rc-link-tile {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 14px;
        border: 1px solid rgba(251, 252, 247, .18);
        border-radius: 3px;
        color: var(--rc-white);
        text-decoration: none;
        font-size: 12px;
        font-weight: 600;
        transition: border-color .16s ease, background-color .16s ease, color .16s ease;
    }
    .rc-link-tile:hover {
        border-color: var(--rc-lime);
        background: rgba(213, 255, 88, .07);
        color: var(--rc-lime);
    }
    .rc-link-tile span.rc-link-meta {
        display: block;
        margin-top: 2px;
        font-family: var(--rl-mono, 'DM Mono', ui-monospace, monospace);
        font-size: 9px;
        letter-spacing: .1em;
        text-transform: uppercase;
        opacity: .65;
        font-weight: 400;
    }

    /* ---------------------------------------------------------- RESPONSIVE */
    @media (max-width: 1100px) {
        .rc-hero-grid { grid-template-columns: minmax(0, 1fr); gap: 30px; }
        .rc-orbit { display: none; }
        .rc-feature-card { grid-template-columns: 160px minmax(0, 1fr); }
        .rc-filters { grid-template-columns: minmax(0, 1fr) 170px 160px 140px; }
        .rc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 900px) {
        .rc-feature-grid { grid-template-columns: minmax(0, 1fr); }
        .rc-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rc-band-grid { grid-template-columns: minmax(0, 1fr); gap: 26px; }
    }
    @media (max-width: 760px) {
        .rc-wrap { width: calc(100% - 32px); }
        .rc-hero { padding: 40px 0 38px; }
        .rc-hero-stats { margin-top: 26px; padding-top: 18px; }
        .rc-hero-stat { min-width: 92px; padding-right: 12px; }
        .rc-hero-stat + .rc-hero-stat { padding-left: 12px; }
        .rc-hero-stat b { font-size: 20px; }
        .rc-feature { padding-top: 38px; }
        .rc-feature-head { flex-direction: column; align-items: flex-start; gap: 12px; }
        .rc-directory { padding: 30px 0 54px; }
        .rc-toolbar { padding: 13px; }
        .rc-filters { grid-template-columns: minmax(0, 1fr); }
        .rc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .rc-band { padding: 38px 0; }
        .rc-links { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 560px) {
        .rc-wrap { width: calc(100% - 26px); }
        .rc-hero h1 { font-size: 37px; }
        .rc-hero p.rc-lede { font-size: 12.5px; }
        .rc-hero-actions .rc-btn { width: 100%; }
        .rc-feature-card { grid-template-columns: minmax(0, 1fr); }
        .rc-feature-media { min-height: 168px; }
        .rc-feature-body { padding: 15px 14px 12px; }
        .rc-feature-body h3 { font-size: 19px; }
        .rc-grid { grid-template-columns: minmax(0, 1fr); }
        .rc-card-body { padding: 30px 13px 12px; }
        .rc-name-row h3 { font-size: 15.5px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .rc-page *,
        .rc-page *::before,
        .rc-page *::after {
            transition-duration: .01ms !important;
            animation-duration: .01ms !important;
            transform: none !important;
        }
    }
</style>
@endpush

@php
    use Illuminate\Support\Str;

    $isCoachDirectory = $role === 'coach';

    $directoryRoute = $isCoachDirectory ? route('coaches.index') : route('runners.index');

    $activeFilters = collect($filters)->except('sort')->filter(fn ($value) => filled($value));
    $hasActiveFilters = $activeFilters->isNotEmpty();

    $sortOptions = [
        'active' => 'Paling aktif',
        'newest' => 'Terbaru bergabung',
        'name' => 'Nama A–Z',
        'followed' => 'Followers terbanyak',
    ];

    $coverClasses = ['rc-cover-lime', 'rc-cover-forest', 'rc-cover-orange', 'rc-cover-paper', 'rc-cover-blue', 'rc-cover-dark'];
    $coverWords = ['RUN / CONNECT', 'FIND YOUR PACE', 'EVERY MILE', 'RUN TOGETHER', 'KEEP MOVING', 'LONG RUN CLUB'];

    $formatPb = function ($pb) {
        if (blank($pb)) {
            return null;
        }

        $parts = array_map('intval', explode(':', (string) $pb));
        $seconds = 0;
        foreach ($parts as $part) {
            $seconds = $seconds * 60 + $part;
        }

        if ($seconds <= 0) {
            return null;
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $secs)
            : sprintf('%d:%02d', $minutes, $secs);
    };

    $pbCards = function ($user) use ($formatPb) {
        return collect([
            ['label' => '5K', 'value' => $formatPb($user->pb_5k ?? null)],
            ['label' => '10K', 'value' => $formatPb($user->pb_10k ?? null)],
            ['label' => 'HM', 'value' => $formatPb($user->pb_hm ?? null)],
            ['label' => 'FM', 'value' => $formatPb($user->pb_fm ?? null)],
        ])->filter(fn ($pb) => ! is_null($pb['value']))->values();
    };

    $cityLabel = function ($user) {
        $city = $user->city?->name;
        $province = $user->city?->province?->name;

        if ($city && $province && Str::lower($province) !== Str::lower($city)) {
            return $city.', '.$province;
        }

        return $city ?: 'Lokasi belum diisi';
    };

    $targetLabel = function ($user) use ($formatPb) {
        $targets = [
            'Marathon' => $formatPb($user->pb_fm ?? null),
            'Half Marathon' => $formatPb($user->pb_hm ?? null),
            '10K' => $formatPb($user->pb_10k ?? null),
            '5K' => $formatPb($user->pb_5k ?? null),
        ];

        foreach ($targets as $label => $pb) {
            if (! is_null($pb)) {
                return $label;
            }
        }

        return null;
    };

    $roleLabel = fn ($user) => match ($user->role) {
        'coach' => 'COACH',
        'eo' => 'EO',
        default => 'RUNNER',
    };
@endphp

@section('content')
<div class="rc-page">
    <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
        <symbol id="rc-i-search" viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></symbol>
        <symbol id="rc-i-pin" viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
        <symbol id="rc-i-message" viewBox="0 0 24 24"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></symbol>
        <symbol id="rc-i-arrow" viewBox="0 0 24 24"><path d="M7 17 17 7M9 7h8v8"/></symbol>
        <symbol id="rc-i-reset" viewBox="0 0 24 24"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></symbol>
    </svg>

    {{-- HERO --}}
    <section class="rc-hero">
        <div class="rc-wrap">
            <nav class="rc-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span aria-hidden="true">/</span>
                <strong>{{ $isCoachDirectory ? 'Direktori Coach' : 'Run Connect' }}</strong>
            </nav>

            <div class="rc-hero-grid">
                <div>
                    <span class="rc-eyebrow rc-eyebrow--light">RUN CONNECT / DIREKTORI PELARI</span>
                    <h1>{{ $isCoachDirectory ? 'Belajar dari' : 'Kilometermu,' }}<br><em>{{ $isCoachDirectory ? 'pelatih yang tepat.' : 'orang-orangnya.' }}</em></h1>
                    <p class="rc-lede">
                        @if($isCoachDirectory)
                            Telusuri coach lari yang aktif di RuangLari, bandingkan kota domisili dan rekam jejak program sebelum memulai sesi latihan.
                        @else
                            Temukan rekan lari berdasarkan kota, target jarak, dan ritme latihan. Data di halaman ini diambil langsung dari profil pelari yang terdaftar di RuangLari.
                        @endif
                    </p>

                    <div class="rc-hero-stats">
                        <div class="rc-hero-stat">
                            <span>{{ $isCoachDirectory ? 'Coach terdaftar' : 'Pelari terdaftar' }}</span>
                            <b>{{ number_format($totalRunners, 0, ',', '.') }}</b>
                        </div>
                        <div class="rc-hero-stat">
                            <span>Kota pada halaman ini</span>
                            <b>{{ number_format($users->pluck('city_id')->filter()->unique()->count(), 0, ',', '.') }}<small> kota</small></b>
                        </div>
                        <div class="rc-hero-stat">
                            <span>Halaman ini</span>
                            <b>{{ number_format($users->firstItem() ?? 0, 0, ',', '.') }}–{{ number_format($users->lastItem() ?? 0, 0, ',', '.') }}</b>
                        </div>
                    </div>
                    <div class="rc-hero-actions">
                        <a href="#direktori" class="rc-btn rc-btn-hero">Cari pelari <span aria-hidden="true">↓</span></a>
                        @auth
                            <a href="{{ route('runner.profile.show', auth()->user()->username ?: auth()->id()) }}" class="rc-btn rc-btn-hero-outline">Profil saya</a>
                        @else
                            <a href="{{ route('runner.register') }}" class="rc-btn rc-btn-hero-outline">Gabung sebagai pelari</a>
                        @endauth
                    </div>
                </div>

                <div class="rc-orbit" aria-hidden="true">
                    <span>COMMUNITY</span>
                    <b>RL</b>
                    <i></i>
                    <small>RUN CONNECT</small>
                </div>
            </div>
        </div>
    </section>

    {{-- TOP PERFORMANCE --}}
    @if($topRunners->isNotEmpty() && !$hasActiveFilters)
        <section class="rc-feature" aria-labelledby="rcFeatureTitle">
            <div class="rc-wrap">
                <div class="rc-feature-head">
                    <div>
                        <span class="rc-eyebrow">01 / TOP PERFORMANCE</span>
                        <h2 id="rcFeatureTitle">Pelari dengan <span>volume mingguan tertinggi.</span></h2>
                    </div>
                    <p>Diurutkan berdasarkan volume lari mingguan yang dilaporkan pada profil masing-masing pelari.</p>
                </div>

                <div class="rc-feature-grid">
                    @foreach($topRunners as $index => $runner)
                        @php
                            $runnerUrl = route('runner.profile.show', $runner->username ?: $runner->id);
                            $runnerPbs = $pbCards($runner);
                        @endphp
                        <article class="rc-feature-card">
                            <div class="rc-feature-media">
                                <span class="rc-rank">RUNNER / 0{{ $index + 1 }}</span>
                                <img src="{{ $runner->avatar_url }}"
                                     alt="Foto profil {{ $runner->name }}"
                                     loading="lazy"
                                     decoding="async"
                                     onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($runner->name) }}&background=18221c&color=d5ff58&bold=true&size=400';">
                                <span class="rc-feature-city">
                                    <svg aria-hidden="true"><use href="#rc-i-pin"/></svg>
                                    {{ $cityLabel($runner) }}
                                </span>
                            </div>

                            <div class="rc-feature-body">
                                <span class="rc-feature-role">{{ $roleLabel($runner) }} · {{ $runner->followers_count ?? 0 }} followers</span>
                                <h3><a href="{{ $runnerUrl }}">{{ $runner->name }}</a></h3>
                                <p class="rc-bio">
                                    {{ $runner->bio ?: 'Profil pelari RuangLari. Belum menuliskan cerita lari di profilnya.' }}
                                </p>

                                <div class="rc-feature-stats">
                                    <div>
                                        <span>Mingguan</span>
                                        <b>
                                            {{ $runner->weekly_volume !== null ? number_format((float) $runner->weekly_volume, 1, ',', '.') : '—' }}
                                            @if($runner->weekly_volume !== null)<small>km</small>@endif
                                        </b>
                                    </div>
                                    <div>
                                        <span>Run points</span>
                                        <b>{{ number_format((int) $runner->run_points, 0, ',', '.') }}</b>
                                    </div>
                                    <div>
                                        <span>PB terbaik</span>
                                        <b style="font-size:14px">{{ $runnerPbs->first()['label'] ?? '—' }}</b>
                                    </div>
                                </div>

                                <div class="rc-feature-actions">
                                    @auth
                                        @if(auth()->id() === $runner->id)
                                            <a href="{{ $runnerUrl }}" class="rc-btn rc-btn-lime rc-btn-block">Lihat profil saya</a>
                                        @else
                                            <button type="button"
                                                    class="rc-btn rc-btn-primary rc-btn-block js-follow {{ $runner->is_following ? 'is-following' : '' }}"
                                                    data-user-id="{{ $runner->id }}"
                                                    data-user-name="{{ $runner->name }}"
                                                    aria-pressed="{{ $runner->is_following ? 'true' : 'false' }}">
                                                {{ $runner->is_following ? 'Following' : 'Follow' }}
                                            </button>
                                            <a href="{{ route('chat.show', $runner->id) }}" class="rc-icon-btn" aria-label="Kirim pesan ke {{ $runner->name }}">
                                                <svg aria-hidden="true"><use href="#rc-i-message"/></svg>
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('login') }}" class="rc-btn rc-btn-primary rc-btn-block">Follow <span aria-hidden="true">+</span></a>
                                        <a href="{{ $runnerUrl }}" class="rc-icon-btn" aria-label="Lihat profil {{ $runner->name }}">
                                            <svg aria-hidden="true"><use href="#rc-i-arrow"/></svg>
                                        </a>
                                    @endauth
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- DIRECTORY --}}
    <section id="direktori" class="rc-directory" aria-labelledby="rcDirectoryTitle">
        <div class="rc-wrap">
            <div class="rc-feature-head" style="margin-bottom:18px">
                <div>
                    <span class="rc-eyebrow">02 / {{ $isCoachDirectory ? 'DIREKTORI COACH' : 'DIREKTORI PELARI' }}</span>
                    <h2 id="rcDirectoryTitle">
                        {{ $isCoachDirectory ? 'Temukan coach' : 'Temukan rekan lari' }}
                        <span>{{ $hasActiveFilters ? 'yang cocok.' : 'di seluruh Indonesia.' }}</span>
                    </h2>
                </div>
                <p>Saring berdasarkan nama, kota domisili, atau gender. Semua tautan filter dapat dibagikan karena tersimpan di URL.</p>
            </div>

            <form method="GET" action="{{ $directoryRoute }}" class="rc-toolbar" role="search">
                @if(request('role'))
                    <input type="hidden" name="role" value="{{ request('role') }}">
                @endif

                <div class="rc-filters">
                    <label class="rc-field" for="rcSearch">
                        <span>Cari nama atau username</span>
                        <svg class="rc-field-icon" aria-hidden="true"><use href="#rc-i-search"/></svg>
                        <input id="rcSearch"
                               class="rc-input"
                               type="search"
                               name="q"
                               value="{{ $filters['q'] ?? '' }}"
                               placeholder="Contoh: alya, runner-bandung"
                               autocomplete="off">
                    </label>

                    <label class="rc-field" for="rcCity">
                        <span>Kota</span>
                        <select id="rcCity" name="city_id" class="rc-select">
                            <option value="">Semua kota</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" @selected((string) ($filters['city_id'] ?? '') === (string) $city->id)>
                                    {{ $city->name }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="rc-field" for="rcGender">
                        <span>Gender</span>
                        <select id="rcGender" name="gender" class="rc-select">
                            <option value="">Semua</option>
                            <option value="male" @selected(($filters['gender'] ?? '') === 'male')>Pria</option>
                            <option value="female" @selected(($filters['gender'] ?? '') === 'female')>Wanita</option>
                        </select>
                    </label>

                    <label class="rc-field" for="rcSort">
                        <span>Urutkan</span>
                        <select id="rcSort" name="sort" class="rc-select">
                            @foreach($sortOptions as $value => $sortLabel)
                                <option value="{{ $value }}" @selected($sort === $value)>{{ $sortLabel }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div class="rc-toolbar-foot">
                    <p class="rc-result-count">
                        <b>{{ number_format($users->total(), 0, ',', '.') }}</b>
                        {{ $isCoachDirectory ? 'coach ditemukan' : 'pelari ditemukan' }}
                        @if($hasActiveFilters)
                            <span>· filter aktif</span>
                        @endif
                    </p>
                    <div style="display:flex; align-items:center; gap:8px">
                        @if($hasActiveFilters || $sort !== 'active')
                            <a href="{{ $directoryRoute }}" class="rc-reset">
                                <svg aria-hidden="true"><use href="#rc-i-reset"/></svg>
                                Reset filter
                            </a>
                        @endif
                        <button type="submit" class="rc-btn rc-btn-primary">Terapkan</button>
                    </div>
                </div>
            </form>

            @if($users->isEmpty())
                <div class="rc-empty">
                    <span>NO RUNNERS FOUND</span>
                    <h3>Belum ada yang cocok.</h3>
                    <p>Coba ubah kata kunci pencarian atau hapus filter kota dan gender untuk melihat lebih banyak pelari.</p>
                    <a href="{{ $directoryRoute }}" class="rc-btn rc-btn-primary">Reset filter</a>
                </div>
            @else
                <div class="rc-grid">
                    @foreach($users as $index => $user)
                        @php
                            $userUrl = route('runner.profile.show', $user->username ?: $user->id);
                            $pbs = $pbCards($user);
                            $target = $targetLabel($user);
                            $cover = $coverClasses[$loop->index % count($coverClasses)];
                            $coverWord = $coverWords[$loop->index % count($coverWords)];
                            $avatarFallback = 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=18221c&color=d5ff58&bold=true&size=256';
                            $cityName = $user->city?->name ?? 'Indonesia';
                            $genderLabel = match ($user->gender) {
                                'male' => 'Pria',
                                'female' => 'Wanita',
                                default => null,
                            };
                        @endphp

                        <article class="rc-card">
                            <div class="rc-card-cover {{ $cover }}" aria-hidden="true">
                                <span>RL / {{ str_pad($users->firstItem() + $loop->index, 2, '0', STR_PAD_LEFT) }}</span>
                                <b>{{ $coverWord }}</b>
                            </div>
                            <img class="rc-card-avatar"
                                 src="{{ $user->avatar_url }}"
                                 alt="Foto profil {{ $user->name }}"
                                 loading="lazy"
                                 decoding="async"
                                 onerror="this.onerror=null;this.src='{{ $avatarFallback }}';">

                            <div class="rc-card-body">
                                <div class="rc-name-row">
                                    <h3><a href="{{ $userUrl }}">{{ $user->name }}</a></h3>
                                    <span class="rc-role-tag">{{ $roleLabel($user) }}</span>
                                </div>
                                <p class="rc-card-loc">
                                    {{ $cityLabel($user) }}
                                    @if($user->username)
                                        <i aria-hidden="true">·</i><span>{{ '@'.$user->username }}</span>
                                    @endif
                                </p>

                                @if($target || $pbs->isNotEmpty() || $user->followers_count)
                                    <div class="rc-chips">
                                        @if($genderLabel)
                                            <span>{{ $genderLabel }}</span>
                                        @endif
                                        @if($target)
                                            <span class="rc-chip-accent">Target {{ $target }}</span>
                                        @endif
                                        @foreach($pbs->take(2) as $pb)
                                            <span>PB {{ $pb['label'] }} · {{ $pb['value'] }}</span>
                                        @endforeach
                                        @if(($user->followers_count ?? 0) > 0)
                                            <span>{{ number_format($user->followers_count, 0, ',', '.') }} followers</span>
                                        @endif
                                    </div>
                                @else
                                    <div class="rc-chips">
                                        <span>Profil baru</span>
                                        <span>Lengkapi target lari</span>
                                    </div>
                                @endif

                                <div class="rc-card-stats">
                                    <div>
                                        <b>
                                            {{ $user->weekly_volume !== null ? number_format((float) $user->weekly_volume, 1, ',', '.') : '—' }}
                                            <span>km</span>
                                        </b>
                                        <small>Volume / minggu</small>
                                    </div>
                                    <div>
                                        <b>{{ number_format((int) $user->run_points, 0, ',', '.') }}</b>
                                        <small>Run points</small>
                                    </div>
                                    <div>
                                        <b>{{ number_format($user->following_count ?? 0, 0, ',', '.') }}</b>
                                        <small>Following</small>
                                    </div>
                                </div>

                                <div class="rc-card-actions">
                                    @auth
                                        @if(auth()->id() === $user->id)
                                            <a href="{{ $userUrl }}" class="rc-btn rc-btn-outline rc-btn-block">Profil saya</a>
                                        @else
                                            <button type="button"
                                                    class="rc-btn rc-btn-primary rc-btn-block js-follow {{ $user->is_following ? 'is-following' : '' }}"
                                                    data-user-id="{{ $user->id }}"
                                                    data-user-name="{{ $user->name }}"
                                                    aria-pressed="{{ $user->is_following ? 'true' : 'false' }}">
                                                {{ $user->is_following ? 'Following' : 'Follow' }}
                                            </button>
                                            <a href="{{ route('chat.show', $user->id) }}" class="rc-icon-btn" aria-label="Kirim pesan ke {{ $user->name }}">
                                                <svg aria-hidden="true"><use href="#rc-i-message"/></svg>
                                            </a>
                                            <a href="{{ $userUrl }}" class="rc-icon-btn" aria-label="Lihat profil {{ $user->name }}">
                                                <svg aria-hidden="true"><use href="#rc-i-arrow"/></svg>
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('login') }}" class="rc-btn rc-btn-primary rc-btn-block">Follow <span aria-hidden="true">+</span></a>
                                        <a href="{{ $userUrl }}" class="rc-icon-btn" aria-label="Lihat profil {{ $user->name }}">
                                            <svg aria-hidden="true"><use href="#rc-i-arrow"/></svg>
                                        </a>
                                    @endauth
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($users->hasPages())
                    <nav class="rc-pagination" aria-label="Navigasi halaman direktori">
                        @if($users->onFirstPage())
                            <span class="rc-page-link is-disabled" aria-hidden="true">‹</span>
                        @else
                            <a class="rc-page-link" href="{{ $users->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">‹</a>
                        @endif

                        @foreach($users->getUrlRange(max(1, $users->currentPage() - 2), min($users->lastPage(), $users->currentPage() + 2)) as $page => $url)
                            @if($page === $users->currentPage())
                                <span class="rc-page-link is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="rc-page-link" href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if($users->hasMorePages())
                            <a class="rc-page-link" href="{{ $users->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">›</a>
                        @else
                            <span class="rc-page-link is-disabled" aria-hidden="true">›</span>
                        @endif

                        <span class="rc-page-summary">
                            Halaman {{ $users->currentPage() }} dari {{ $users->lastPage() }}
                            &nbsp;·&nbsp; {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }}
                        </span>
                    </nav>
                @endif
            @endif
        </div>
    </section>

    {{-- EXPLORE BAND --}}
    <section class="rc-band" aria-labelledby="rcBandTitle">
        <div class="rc-wrap">
            <div class="rc-band-grid">
                <div>
                    <span class="rc-eyebrow rc-eyebrow--light">03 / LANJUTKAN</span>
                    <h2 id="rcBandTitle">Setiap profil adalah <em>titik awal.</em></h2>
                    <p>Lengkapi profil lari Anda — kota, target jarak, dan personal best — supaya pelari lain dengan ritme yang sama lebih mudah menemukan Anda di direktori ini.</p>
                </div>

                <div class="rc-links">
                    <a class="rc-link-tile" href="{{ route('run-connect.index') }}">
                        <span style="display:flex;flex-direction:column;gap:2px">
                            Cari teman lari
                            <span class="rc-link-meta">Run Connect</span>
                        </span>
                        <span aria-hidden="true">↗</span>
                    </a>
                    <a class="rc-link-tile" href="{{ route('coaches.index') }}">
                        Direktori coach
                        <span aria-hidden="true">↗</span>
                    </a>
                    <a class="rc-link-tile" href="{{ route('events.index') }}">
                        <span style="display:flex;flex-direction:column;gap:2px">
                            Kalender lari
                            <span class="rc-link-meta">Race Indonesia</span>
                        </span>
                        <span aria-hidden="true">↗</span>
                    </a>
                    @guest
                        <a class="rc-link-tile" href="{{ route('runner.register') }}">
                            Daftar sebagai pelari
                            <span aria-hidden="true">↗</span>
                        </a>
                    @else
                        <a class="rc-link-tile" href="{{ route('runner.profile.show', auth()->user()->username ?: auth()->id()) }}">
                            Profil publik saya
                            <span aria-hidden="true">↗</span>
                        </a>
                    @endguest
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

    const syncButton = (button, following) => {
        button.classList.toggle('is-following', following);
        button.setAttribute('aria-pressed', following ? 'true' : 'false');
        button.textContent = following ? 'Following' : 'Follow';
    };

    const post = (path) => fetch(path, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'X-CSRF-TOKEN': csrf,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    });

    document.querySelectorAll('.js-follow').forEach((button) => {
        if (!button.dataset.userId) return;

        button.addEventListener('click', async () => {
            const id = button.dataset.userId;
            const wasFollowing = button.getAttribute('aria-pressed') === 'true';

            button.disabled = true;

            try {
                // Root-relative so the request survives any nested or trailing-slash directory URL.
                const response = await post(`/${wasFollowing ? 'unfollow' : 'follow'}/${encodeURIComponent(id)}`);

                // Only trust the server: a rejected request keeps the button in its previous state.
                if (!response.ok) {
                    throw new Error('Request failed');
                }

                const next = !wasFollowing;

                document.querySelectorAll(`.js-follow[data-user-id="${id}"]`).forEach((twin) => {
                    syncButton(twin, next);
                });
            } catch (error) {
                button.textContent = 'Coba lagi';
                setTimeout(() => syncButton(button, wasFollowing), 2200);
            } finally {
                button.disabled = false;
            }
        });
    });
})();
</script>
@endpush
