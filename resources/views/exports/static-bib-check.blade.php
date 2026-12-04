<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" id="bibThemeColorMeta" content="#ffffff">
    <title>BIB Check (Offline) - {{ $event->name }}</title>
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Inter+Tight:wght@700;800&family=JetBrains+Mono:wght@600;700&family=Montserrat:wght@400;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js" defer></script>
    <style>
        :root {
            color-scheme: light;
            --bg-canvas: #f8fafc;
            --bg-surface: #ffffff;
            --bg-elevated: #f8fafc;
            --border-subtle: #e2e8f0;
            --border-strong: #cbd5e1;
            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #475569;
            --btn-bg: #ffffff;
            --btn-hover: #f1f5f9;
            --btn-text: #0f172a;
            --btn-border: #cbd5e1;
            --cta-bg: #0f172a;
            --cta-hover: #1e293b;
            --cta-text: #ffffff;
            --cta-border: #0f172a;
            --input-bg: #f8fafc;
            --input-focus-bg: #ffffff;
            --input-focus-border: #0f172a;
            --modal-stage-bg: #ffffff;
            --modal-foot-bg: #f8fafc;
            --progress-track: #e2e8f0;
            --progress-fill: #0f172a;
            --err-bg: #fff1f2;
            --err-border: #fecdd3;
            --err-title: #9f1239;
            --err-text: #881337;
        }
        html[data-theme="dark"] {
            color-scheme: dark;
            --bg-canvas: #020617;
            --bg-surface: #0f172a;
            --bg-elevated: #1e293b;
            --border-subtle: #1e293b;
            --border-strong: #334155;
            --text-primary: #f8fafc;
            --text-secondary: #e2e8f0;
            --text-muted: #cbd5e1;
            --btn-bg: #1e293b;
            --btn-hover: #334155;
            --btn-text: #f8fafc;
            --btn-border: #334155;
            --cta-bg: #ccff00;
            --cta-hover: #d9ff33;
            --cta-text: #020617;
            --cta-border: #ccff00;
            --input-bg: #020617;
            --input-focus-bg: #020617;
            --input-focus-border: #ccff00;
            --modal-stage-bg: #020617;
            --modal-foot-bg: #0f172a;
            --progress-track: #1e293b;
            --progress-fill: #ccff00;
            --err-bg: #0f172a;
            --err-border: #991b1b;
            --err-title: #f8fafc;
            --err-text: #fecaca;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-canvas);
            color: var(--text-primary);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            line-height: 1.5;
            overflow-x: hidden;
            -webkit-tap-highlight-color: transparent;
        }
        h1, h2, h3, .font-heading {
            font-family: 'Inter Tight', 'Sora', -apple-system, BlinkMacSystemFont, sans-serif;
            font-weight: 800;
            letter-spacing: -0.03em;
        }
        .mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }
        header {
            background: var(--bg-surface);
            border-bottom: 1px solid var(--border-subtle);
            position: sticky; top: 0; z-index: 30;
        }
        .header-inner {
            max-width: 1120px; margin: 0 auto; padding: 10px 14px;
            display: flex; flex-direction: column; gap: 10px;
        }
        .header-top {
            display: flex; align-items: center; justify-content: space-between; gap: 10px; min-width: 0;
        }
        .ev-name { font-size: 16px; color: var(--text-primary); line-height: 1.2; }
        .ev-sub { font-size: 11px; color: var(--text-muted); margin-top: 2px; }
        .controls {
            display: flex; align-items: center; gap: 8px;
            overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none;
            padding-bottom: 2px;
        }
        .controls::-webkit-scrollbar { display: none; }
        @media (min-width: 768px) {
            .header-inner {
                padding: 12px 16px;
                flex-direction: row; align-items: center; justify-content: space-between;
            }
            .controls { flex-wrap: wrap; overflow-x: visible; padding-bottom: 0; }
        }
        .btn {
            padding: 8px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;
            border: 1px solid var(--btn-border); background: var(--btn-bg); color: var(--btn-text);
            cursor: pointer; transition: background 150ms ease, border-color 150ms ease;
            min-height: 38px; white-space: nowrap; flex-shrink: 0;
        }
        .btn:hover { background: var(--btn-hover); }
        .btn-dark { background: var(--cta-bg); border-color: var(--cta-border); color: var(--cta-text); font-weight: 700; }
        .btn-dark:hover { background: var(--cta-hover); }
        .select {
            padding: 8px 10px; border-radius: 6px; font-size: 12px; font-weight: 600;
            border: 1px solid var(--btn-border); background: var(--btn-bg); color: var(--btn-text);
            min-height: 38px; flex-shrink: 0;
        }
        .select option { background: var(--bg-surface); color: var(--text-primary); }
        main {
            flex: 1; width: 100%; max-width: 960px; margin: 0 auto;
            padding: 16px 14px 32px; display: flex; flex-direction: column; justify-content: flex-start; gap: 16px;
        }
        @media (min-width: 640px) {
            main { padding: 24px 16px 40px; justify-content: center; gap: 20px; }
        }
        .card {
            background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 16px;
        }
        @media (min-width: 640px) { .card { padding: 18px; } }
        .scan-label { font-size: 13px; font-weight: 700; color: var(--text-primary); }
        .scan-status { font-size: 12px; font-weight: 600; color: var(--text-muted); white-space: nowrap; }
        .scan-row { display: flex; flex-direction: column; gap: 10px; margin-top: 8px; }
        .scan-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        @media (min-width: 640px) {
            .scan-row { flex-direction: row; }
            .scan-actions { display: flex; }
            .mobile-only { display: none !important; }
        }
        .scan-input {
            flex: 1; min-width: 0; padding: 12px 14px; border-radius: 6px; min-height: 48px;
            border: 1px solid var(--border-strong); background: var(--input-bg); font-size: 16px; color: var(--text-primary);
            outline: none;
        }
        .scan-input:focus { border-color: var(--input-focus-border); background: var(--input-focus-bg); }
        .scan-btn {
            padding: 12px 22px; border-radius: 6px; background: var(--cta-bg); color: var(--cta-text);
            border: 1px solid var(--cta-border); font-size: 14px; font-weight: 700; cursor: pointer;
            min-height: 48px; white-space: nowrap;
        }
        .scan-btn:hover { background: var(--cta-hover); }
        .standby {
            text-align: center; padding: 36px 18px; color: var(--text-muted);
        }
        .standby h2 { font-size: 22px; color: var(--text-primary); margin-bottom: 8px; }
        .standby p { font-size: 14px; max-width: 480px; margin: 0 auto; color: var(--text-muted); }
        .result-grid {
            display: grid; grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px; margin-top: 14px;
        }
        @media (min-width: 640px) {
            .result-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 16px; }
        }
        .meta-box {
            background: var(--bg-elevated); border: 1px solid var(--border-subtle); border-radius: 6px; padding: 10px 12px;
        }
        .meta-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); }
        .meta-val { font-size: 16px; font-weight: 800; color: var(--text-primary); margin-top: 4px; word-break: break-word; }
        @media (min-width: 640px) { .meta-val { font-size: 18px; } }
        .bib-stage {
            position: relative; width: 100%; max-width: 720px; margin: 0 auto;
            border: 1px solid var(--border-subtle); border-radius: 8px; overflow: hidden; background: #020617;
            container-type: inline-size;
        }
        .bib-stage img { display: block; width: 100%; height: auto; }
        .bib-overlay { position: absolute; inset: 0; pointer-events: none; }
        .bib-text-el { position: absolute; white-space: pre; line-height: 1; }
        .not-found {
            text-align: center; padding: 32px 18px; border-color: var(--err-border); border-top: 4px solid #dc2626; background: var(--err-bg);
        }
        .not-found h2 { color: var(--err-title); font-size: 22px; margin-bottom: 6px; }
        .not-found p { color: var(--err-text); font-size: 14px; }
        .cam-box {
            position: relative; width: 100%; max-width: 420px; margin: 0 auto;
            aspect-ratio: 4/3; max-height: 44dvh; background: #020617; border-radius: 6px; overflow: hidden;
        }
        .cam-box video { width: 100%; height: 100%; object-fit: cover; display: block; }
        .cam-box video.is-mirrored { transform: scaleX(-1); }
        .cam-reticle {
            position: absolute; inset: 16% 18%; border: 2px solid #ccff00; border-radius: 8px; pointer-events: none;
        }
        .cam-controls {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 10px;
        }
        .modal-overlay {
            position: fixed; inset: 0; z-index: 9999; background: rgba(2, 6, 23, 0.96);
            display: flex; align-items: stretch; justify-content: center;
        }
        .modal-dialog {
            width: 100vw; height: 100vh; height: 100dvh; display: flex; flex-direction: column;
            background: var(--modal-stage-bg); color: var(--text-primary); overflow-y: auto;
        }
        .modal-head {
            padding: max(12px, env(safe-area-inset-top)) 16px 12px; background: #0f172a; color: #ffffff;
            border-bottom: 1px solid #1e293b;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .modal-head.is-err { background: #b91c1c; border-bottom-color: #991b1b; }
        .modal-body {
            flex: 1; padding: 16px; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 14px; background: var(--modal-stage-bg);
        }
        @media (min-width: 640px) { .modal-body { padding: 24px; gap: 18px; } }
        .modal-foot {
            padding: 12px 16px max(12px, env(safe-area-inset-bottom));
            border-top: 1px solid var(--border-subtle); background: var(--modal-foot-bg);
            display: flex; flex-direction: column; align-items: stretch; gap: 10px;
        }
        @media (min-width: 640px) {
            .modal-foot {
                padding: 14px 24px;
                flex-direction: row; align-items: center; justify-content: space-between;
            }
        }
        .modal-next-btn { min-height: 48px; }
        @media (min-width: 640px) { .modal-next-btn { min-height: 40px; } }
        .progress-track { width: 100%; height: 4px; background: var(--progress-track); overflow: hidden; }
        .progress-fill { height: 100%; width: 100%; background: var(--progress-fill); transform-origin: left; }
        .hidden { display: none !important; }
    </style>
</head>
<body>
<header>
    <div class="header-inner">
        <div class="header-top">
            <div style="min-width:0">
                <div class="ev-name font-heading">{{ $event->name }}</div>
                <div class="ev-sub">
                    BIB Check Statis (Offline · 0 ms) · <span id="totalBadge" class="mono">{{ number_format($dataset['total']) }}</span> peserta · Snapshot <span id="genLabel" class="mono">{{ $dataset['generated_label'] }}</span>
                </div>
            </div>
        </div>
        <div class="controls">
            <button type="button" id="themeToggleBtn" class="btn">Mode: Gelap</button>
            <button type="button" id="cameraToggleBtn" class="btn">Kamera: Off</button>
            <select id="autoResetSelect" class="select" aria-label="Auto reset">
                <option value="0">Auto Reset: Mati</option>
                <option value="3">Reset 3 dtk</option>
                <option value="5" selected>Reset 5 dtk</option>
                <option value="8">Reset 8 dtk</option>
                <option value="10">Reset 10 dtk</option>
                <option value="15">Reset 15 dtk</option>
                <option value="30">Reset 30 dtk</option>
                <option value="60">Reset 1 mnt</option>
            </select>
            <button type="button" id="soundToggleBtn" class="btn">Sound: On</button>
            @if($externalJsonFilename)
            <button type="button" id="reloadJsonBtn" class="btn">Muat Ulang JSON</button>
            @endif
            <button type="button" id="fullscreenBtn" class="btn btn-dark">Fullscreen</button>
        </div>
    </div>
</header>

<main>
    <section class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
            <label for="bibScanInput" class="scan-label">
                Scan QR BIB / E-Ticket atau Ketik Nomor BIB
            </label>
            <span id="focusIndicator" class="scan-status">Scanner Siap</span>
        </div>
        <form id="bibCheckForm" class="scan-row">
            <input type="text" id="bibScanInput" class="scan-input mono" placeholder="Scan QR (TICKET-xxx-xxx) atau ketik nomor BIB..." autocomplete="off" autocapitalize="off" enterkeyhint="search" spellcheck="false">
            <div class="scan-actions">
                <button type="button" id="mobileCameraQuickBtn" class="btn mobile-only" style="min-height:48px;font-size:14px">Scan Kamera</button>
                <button type="submit" class="scan-btn">Cek BIB</button>
            </div>
        </form>
    </section>

    <section id="cameraPanel" class="card hidden">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <div>
                <div style="font-size:12px;font-weight:800;text-transform:uppercase;color:var(--text-primary)">Kamera QR Scanner</div>
                <div id="cameraStatus" style="font-size:12px;color:var(--text-muted)">Menyiapkan kamera...</div>
            </div>
            <button type="button" id="cameraCloseBtn" class="btn">Tutup</button>
        </div>
        <div class="cam-box">
            <video id="cameraVideo" autoplay playsinline muted></video>
            <div class="cam-reticle"></div>
            <canvas id="cameraCanvas" class="hidden"></canvas>
        </div>
        <div class="cam-controls">
            <select id="cameraDeviceSelect" class="select" aria-label="Pilih Kamera" style="flex:1;min-width:160px">
                <option value="">Kamera Default</option>
            </select>
            <button type="button" id="cameraMirrorBtn" class="btn">Mirror: Off</button>
        </div>
        <div id="cameraErr" class="hidden" style="margin-top:8px;font-size:12px;color:#ef4444"></div>
    </section>

    <section id="stateStandby" class="card standby">
        <h2>Siap Memindai BIB</h2>
        <p>Arahkan QR scanner ke kartu BIB atau E-Ticket peserta, atau ketik nomor BIB pada kolom di atas. Pencarian berjalan 100% lokal tanpa koneksi server.</p>
    </section>

    <section id="stateResult" class="card hidden">
        <div id="inlineBibStageWrap" class="hidden" style="margin-bottom:16px">
            <div class="bib-stage" id="inlineBibStage">
                <img id="inlineBibBg" src="" alt="Desain BIB">
                <div class="bib-overlay" id="inlineBibOverlay"></div>
            </div>
        </div>
        <div class="result-grid">
            <div class="meta-box"><div class="meta-lbl">Nomor BIB</div><div class="meta-val mono" id="resBib">-</div></div>
            <div class="meta-box"><div class="meta-lbl">Nama Peserta</div><div class="meta-val" id="resName">-</div></div>
            <div class="meta-box"><div class="meta-lbl">Kategori</div><div class="meta-val" id="resCategory">-</div></div>
            <div class="meta-box"><div class="meta-lbl">Gender</div><div class="meta-val" id="resGender">-</div></div>
        </div>
    </section>

    <section id="stateNotFound" class="card not-found hidden">
        <h2>Nomor BIB Tidak Ditemukan</h2>
        <p>Data untuk <strong id="nfQuery" class="mono"></strong> tidak ditemukan pada snapshot event ini.</p>
    </section>
</main>

<div id="bibModal" class="modal-overlay hidden" role="dialog" aria-modal="true">
    <div class="modal-dialog">
        <div id="modalHead" class="modal-head">
            <div style="min-width:0">
                <div id="modalKicker" style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:#ccff00">Data BIB Terverifikasi</div>
                <div style="font-size:15px;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $event->name }}</div>
            </div>
            <button type="button" id="modalCloseBtn" class="btn">Tutup</button>
        </div>
        <div id="modalCountdownTrack" class="progress-track hidden">
            <div id="modalCountdownFill" class="progress-fill"></div>
        </div>
        <div id="modalFoundBody" class="modal-body">
            <div id="modalBibStageWrap" class="hidden" style="width:100%;max-width:780px">
                <div class="bib-stage" id="modalBibStage">
                    <img id="modalBibBg" src="" alt="Desain BIB">
                    <div class="bib-overlay" id="modalBibOverlay"></div>
                </div>
            </div>
            <div class="result-grid" style="width:100%;max-width:860px">
                <div class="meta-box"><div class="meta-lbl">Nomor BIB</div><div class="meta-val mono" id="mResBib">-</div></div>
                <div class="meta-box"><div class="meta-lbl">Nama Peserta</div><div class="meta-val" id="mResName">-</div></div>
                <div class="meta-box"><div class="meta-lbl">Kategori</div><div class="meta-val" id="mResCategory">-</div></div>
                <div class="meta-box"><div class="meta-lbl">Gender</div><div class="meta-val" id="mResGender">-</div></div>
            </div>
        </div>
        <div id="modalNotFoundBody" class="modal-body hidden">
            <h2 style="font-size:26px;color:var(--err-title)">Nomor BIB Tidak Ditemukan</h2>
            <p style="font-size:15px;color:var(--text-muted)">Query: <strong id="mNfQuery" class="mono" style="color:var(--err-text)"></strong></p>
        </div>
        <div class="modal-foot">
            <span id="modalCountdownText" style="font-size:12px;color:var(--text-muted);text-align:center"></span>
            <button type="button" id="modalNextBtn" class="btn btn-dark modal-next-btn">Scan Berikutnya</button>
        </div>
    </div>
</div>

<script id="static-bib-data" type="application/json">{!! $jsonPayload !!}</script>
<script>
(function () {
    const EXTERNAL_JSON = @json($externalJsonFilename);
    let DATA = JSON.parse(document.getElementById('static-bib-data').textContent || '{}');

    let indexByRaw = new Map();
    let indexByDisplay = new Map();
    let indexById = new Map();
    let indexByTicket = new Map();

    function buildIndexes() {
        indexByRaw = new Map();
        indexByDisplay = new Map();
        indexById = new Map();
        indexByTicket = new Map();

        (DATA.participants || []).forEach((p) => {
            if (p.id) indexById.set(String(p.id), p);
            if (p.id && p.tx_id) indexByTicket.set(`ticket-${p.id}-${p.tx_id}`, p);
            if (p.raw_bib) indexByRaw.set(String(p.raw_bib).trim().toLowerCase(), p);
            if (p.bib_number && p.bib_number !== '-') indexByDisplay.set(String(p.bib_number).trim().toLowerCase(), p);
        });

        document.getElementById('totalBadge').textContent = Number((DATA.participants || []).length).toLocaleString('id-ID');
        document.getElementById('genLabel').textContent = DATA.generated_label || DATA.generated_at || '-';

        const design = DATA.bib_design;
        const hasDesign = !!(design && design.bg_url && design.canvas_width && design.canvas_height);
        document.getElementById('inlineBibStageWrap').classList.toggle('hidden', !hasDesign);
        document.getElementById('modalBibStageWrap').classList.toggle('hidden', !hasDesign);
        if (hasDesign) {
            document.getElementById('inlineBibBg').src = design.bg_url;
            document.getElementById('modalBibBg').src = design.bg_url;
        }
    }

    function normalizeInput(raw) {
        let s = String(raw || '').trim();
        if (!s) return '';
        if (/^https?:\/\//i.test(s)) {
            try {
                const u = new URL(s);
                const bibParam = u.searchParams.get('bib');
                if (bibParam) return bibParam.trim();
                const segs = u.pathname.split('/').filter(Boolean);
                const last = segs[segs.length - 1];
                if (last && last !== 'bib-check') return decodeURIComponent(last).trim();
            } catch (e) {}
        }
        return s;
    }

    function lookupLocal(rawQuery) {
        const q = normalizeInput(rawQuery);
        if (!q) return null;
        const low = q.toLowerCase();

        const tMatch = low.match(/^ticket-(\d+)(?:-(\d+))?$/i);
        if (tMatch) {
            if (tMatch[2] && indexByTicket.has(`ticket-${tMatch[1]}-${tMatch[2]}`)) {
                return indexByTicket.get(`ticket-${tMatch[1]}-${tMatch[2]}`);
            }
            if (indexById.has(tMatch[1])) return indexById.get(tMatch[1]);
        }

        if (indexByRaw.has(low)) return indexByRaw.get(low);
        if (indexByDisplay.has(low)) return indexByDisplay.get(low);

        // Fallback: strip leading zeros comparison for numeric BIB
        const digits = low.replace(/^0+/, '');
        if (digits && indexByDisplay.has(digits)) return indexByDisplay.get(digits);
        return null;
    }

    function resolveFontFamily(rawFont) {
        const f = String(rawFont || 'Helvetica').toLowerCase();
        if (f === 'montserrat extrabold' || f === 'montserrat') return "'Montserrat', sans-serif";
        if (f === 'bebas neue' || f === 'bebasneue') return "'Bebas Neue', sans-serif";
        if (f === 'anton') return "'Anton', sans-serif";
        if (f.includes('times') || f === 'serif') return "'Times New Roman', Times, serif";
        if (f.includes('courier') || f === 'monospace') return "'Courier New', Courier, monospace";
        return "Helvetica, Arial, sans-serif";
    }

    function renderOverlay(p, container) {
        container.innerHTML = '';
        const design = DATA.bib_design;
        if (!design || !Array.isArray(design.texts) || !design.canvas_width || !design.canvas_height) return;

        const genderShort = p.gender === 'Male' ? 'M' : (p.gender === 'Female' ? 'F' : '-');
        const emName = p.emergency_contact_name || '-';
        const emNumber = p.emergency_contact_number || '-';
        const emCombined = `Emergency contact: ${emName} - ${emNumber}`;
        const replacements = [
            ['[EC]', emCombined],
            ['{emergency_contact}', emCombined],
            ['[E#]', emNumber],
            ['{emergency_contact_number}', emNumber],
            ['[EN]', emName],
            ['{emergency_contact_name}', emName],
            ['[B]', p.blood_type || '-'],
            ['{blood_type}', p.blood_type || '-'],
            ['[GR]', p.age_group || '-'],
            ['{age_group}', p.age_group || '-'],
            ['[KP]', p.coupon_code || '-'],
            ['{coupon_code}', p.coupon_code || '-'],
            ['[NB]', p.bib_name || p.name || '-'],
            ['{bib_name}', p.bib_name || p.name || '-'],
            ['[N]', p.bib_name || p.name || '-'],
            ['{name}', p.bib_name || p.name || '-'],
            ['[C]', p.category || '-'],
            ['{category}', p.category || '-'],
            ['[G]', genderShort],
            ['{gender}', p.gender || '-'],
            ['{bib_number}', p.bib_number || '-'],
            ['#', p.bib_number || '-'],
        ];

        const cw = Number(design.canvas_width) || 1;
        const ch = Number(design.canvas_height) || 1;

        design.texts.forEach((t) => {
            if (!t || t.type === 'qr') return;
            let textVal = String(t.text || '');
            for (const [key, val] of replacements) {
                textVal = textVal.split(key).join(val);
            }

            const el = document.createElement('div');
            el.textContent = textVal;

            const leftPx = parseFloat(t.left ?? t.x ?? 0) || 0;
            const topPx = parseFloat(t.top ?? t.y ?? 0) || 0;
            const leftPct = (leftPx / cw) * 100;
            const topPct = (topPx / ch) * 100;
            const fontCqw = ((parseFloat(t.fontSize) || 24) / cw) * 100;
            const tx = (t.originX === 'center' || t.align === 'center') ? '-50%' : (t.originX === 'right' || t.align === 'right' ? '-100%' : '0%');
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
            el.style.textAlign = (t.originX === 'center' || t.align === 'center') ? 'center' : 'left';
            container.appendChild(el);
        });
    }

    let soundOn = true;
    let resetTimer = null;
    let tickTimer = null;
    const input = document.getElementById('bibScanInput');
    const modal = document.getElementById('bibModal');
    const isTouchMobile = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    const themeBtn = document.getElementById('themeToggleBtn');
    const themeMeta = document.getElementById('bibThemeColorMeta');
    const fullscreenBtn = document.getElementById('fullscreenBtn');
    const mobileCamBtn = document.getElementById('mobileCameraQuickBtn');

    if (fullscreenBtn && !document.documentElement.requestFullscreen) {
        fullscreenBtn.classList.add('hidden');
    }

    function applyTheme(theme, persist) {
        const resolved = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', resolved);
        if (themeMeta) themeMeta.setAttribute('content', resolved === 'dark' ? '#020617' : '#ffffff');
        if (themeBtn) {
            themeBtn.textContent = resolved === 'dark' ? 'Mode: Gelap' : 'Mode: Terang';
            themeBtn.setAttribute('aria-pressed', resolved === 'dark' ? 'true' : 'false');
        }
        if (persist) {
            try { localStorage.setItem('bib_check_theme', resolved); } catch (e) {}
        }
    }
    applyTheme(document.documentElement.getAttribute('data-theme') || 'light', false);
    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            const cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            applyTheme(cur === 'dark' ? 'light' : 'dark', true);
        });
    }

    function safeFocusInput() {
        if (!input || isTouchMobile || camStream) return;
        input.focus({ preventScroll: true });
    }

    function beep(ok) {
        if (!soundOn) return;
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = ok ? 'sine' : 'sawtooth';
            osc.frequency.value = ok ? 880 : 240;
            gain.gain.value = 0.08;
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (ok ? 0.14 : 0.25));
        } catch (e) {}
    }

    function clearTimers() {
        clearTimeout(resetTimer);
        clearInterval(tickTimer);
    }

    function closeModal(resetStandby) {
        clearTimers();
        modal.classList.add('hidden');
        if (resetStandby) {
            document.getElementById('stateResult').classList.add('hidden');
            document.getElementById('stateNotFound').classList.add('hidden');
            document.getElementById('stateStandby').classList.remove('hidden');
        }
        safeFocusInput();
    }

    function startResetCountdown() {
        clearTimers();
        const sec = parseInt(document.getElementById('autoResetSelect').value || '0', 10);
        const track = document.getElementById('modalCountdownTrack');
        const fill = document.getElementById('modalCountdownFill');
        const txt = document.getElementById('modalCountdownText');

        if (sec > 0) {
            let rem = sec;
            txt.textContent = `Reset otomatis dalam ${rem} detik`;
            track.classList.remove('hidden');
            fill.style.transition = 'none';
            fill.style.transform = 'scaleX(1)';
            void fill.offsetWidth;
            fill.style.transition = `transform ${sec}s linear`;
            fill.style.transform = 'scaleX(0)';
            tickTimer = setInterval(() => {
                rem = Math.max(0, rem - 1);
                txt.textContent = rem > 0 ? `Reset otomatis dalam ${rem} detik` : 'Mereset...';
            }, 1000);
            resetTimer = setTimeout(() => closeModal(true), sec * 1000);
        } else {
            track.classList.add('hidden');
            txt.textContent = 'Auto-reset mati (klik Scan Berikutnya untuk menutup)';
        }
    }

    function showFound(p) {
        document.getElementById('resBib').textContent = p.bib_number || '-';
        document.getElementById('resName').textContent = p.name || '-';
        document.getElementById('resCategory').textContent = p.category || '-';
        document.getElementById('resGender').textContent = p.gender || '-';
        renderOverlay(p, document.getElementById('inlineBibOverlay'));

        document.getElementById('stateStandby').classList.add('hidden');
        document.getElementById('stateNotFound').classList.add('hidden');
        document.getElementById('stateResult').classList.remove('hidden');

        document.getElementById('mResBib').textContent = p.bib_number || '-';
        document.getElementById('mResName').textContent = p.name || '-';
        document.getElementById('mResCategory').textContent = p.category || '-';
        document.getElementById('mResGender').textContent = p.gender || '-';
        renderOverlay(p, document.getElementById('modalBibOverlay'));

        document.getElementById('modalHead').className = 'modal-head';
        document.getElementById('modalKicker').textContent = 'Data BIB Terverifikasi';
        document.getElementById('modalKicker').style.color = '#ccff00';
        document.getElementById('modalNotFoundBody').classList.add('hidden');
        document.getElementById('modalFoundBody').classList.remove('hidden');
        modal.classList.remove('hidden');
        beep(true);
        startResetCountdown();
    }

    function showNotFound(q) {
        document.getElementById('nfQuery').textContent = q;
        document.getElementById('mNfQuery').textContent = q;
        document.getElementById('stateStandby').classList.add('hidden');
        document.getElementById('stateResult').classList.add('hidden');
        document.getElementById('stateNotFound').classList.remove('hidden');

        document.getElementById('modalHead').className = 'modal-head is-err';
        document.getElementById('modalKicker').textContent = 'Tidak Ditemukan';
        document.getElementById('modalKicker').style.color = '#fecaca';
        document.getElementById('modalFoundBody').classList.add('hidden');
        document.getElementById('modalNotFoundBody').classList.remove('hidden');
        modal.classList.remove('hidden');
        beep(false);
        startResetCountdown();
    }

    async function runLookup(raw) {
        const q = normalizeInput(raw);
        if (!q) { safeFocusInput(); return; }
        if (isTouchMobile && input) input.blur();

        // 1. Always check local JSON first (0 ms, 0 server load)
        const found = lookupLocal(q);
        if (found) {
            showFound(found);
            input.value = '';
            safeFocusInput();
            return;
        }

        // 2. Hybrid fallback: if online and not yet in local snapshot (e.g. walk-in / late registrant), check live API once
        if (navigator.onLine && DATA.live_lookup_url) {
            const controller = new AbortController();
            const tid = setTimeout(() => controller.abort(), 3500);
            try {
                const r = await fetch(`${DATA.live_lookup_url}?bib=${encodeURIComponent(q)}`, {
                    method: 'GET',
                    credentials: 'omit',
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store',
                    signal: controller.signal
                });
                clearTimeout(tid);
                const json = await r.json().catch(() => null);
                if (r.ok && json && json.found && json.participant) {
                    const liveP = json.participant;
                    // Cache in local memory so re-scanning this BIB is 0 ms
                    if (liveP.raw_bib) indexByRaw.set(String(liveP.raw_bib).trim().toLowerCase(), liveP);
                    if (liveP.bib_number && liveP.bib_number !== '-') indexByDisplay.set(String(liveP.bib_number).trim().toLowerCase(), liveP);
                    showFound(liveP);
                    input.value = '';
                    safeFocusInput();
                    return;
                }
            } catch (e) {
                clearTimeout(tid);
            }
        }

        showNotFound(q);
        input.value = '';
        safeFocusInput();
    }

    document.getElementById('bibCheckForm').addEventListener('submit', (e) => {
        e.preventDefault();
        runLookup(input.value);
    });
    document.getElementById('modalCloseBtn').addEventListener('click', () => closeModal(true));
    document.getElementById('modalNextBtn').addEventListener('click', () => closeModal(true));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal(true); });

    document.getElementById('soundToggleBtn').addEventListener('click', function () {
        soundOn = !soundOn;
        this.textContent = soundOn ? 'Sound: On' : 'Sound: Off';
    });
    document.getElementById('fullscreenBtn').addEventListener('click', () => {
        if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
        else document.exitFullscreen?.();
    });

    // Keep USB/hardware barcode scanner auto-focused unless user clicks interactive controls (desktop only)
    document.addEventListener('click', (e) => {
        if (!e.target.closest('button, select, option, a, input, #cameraPanel')) {
            safeFocusInput();
        }
    });
    input.addEventListener('focus', () => { document.getElementById('focusIndicator').textContent = 'Scanner Siap'; });
    input.addEventListener('blur', () => { document.getElementById('focusIndicator').textContent = isTouchMobile ? 'Ketuk kolom / kamera' : 'Klik layar untuk fokus'; });
    if (isTouchMobile) {
        document.getElementById('focusIndicator').textContent = 'Ketuk kolom / kamera';
    } else {
        safeFocusInput();
    }

    // Dual-engine webcam QR scanner: Native BarcodeDetector (100% offline, ~25 FPS) + Fast ROI jsQR fallback (~14 FPS)
    let camStream = null;
    let camRaf = null;
    let camDetector = null;
    let camBusy = false;
    let camLastFrame = 0;
    let camMirror = !isTouchMobile;
    let camMirrorUserSet = false;
    let lastCamCode = '';
    let lastCamAt = 0;

    function syncCameraBtnUi(isOpen) {
        const camBtn = document.getElementById('cameraToggleBtn');
        if (camBtn) {
            camBtn.textContent = isOpen ? 'Kamera: On' : 'Kamera: Off';
            camBtn.className = isOpen ? 'btn btn-dark' : 'btn';
        }
        if (mobileCamBtn) {
            mobileCamBtn.textContent = isOpen ? 'Tutup Kamera' : 'Scan Kamera';
            mobileCamBtn.className = isOpen ? 'btn btn-dark mobile-only' : 'btn mobile-only';
        }
        const mirBtn = document.getElementById('cameraMirrorBtn');
        if (mirBtn) mirBtn.textContent = camMirror ? 'Mirror: On' : 'Mirror: Off';
        document.getElementById('cameraVideo').classList.toggle('is-mirrored', camMirror);
    }

    function stopCamera() {
        cancelAnimationFrame(camRaf);
        camRaf = null;
        camBusy = false;
        if (camStream) { camStream.getTracks().forEach((t) => t.stop()); camStream = null; }
        document.getElementById('cameraVideo').srcObject = null;
        document.getElementById('cameraPanel').classList.add('hidden');
        syncCameraBtnUi(false);
        safeFocusInput();
    }

    async function populateCameras(selectedId) {
        const sel = document.getElementById('cameraDeviceSelect');
        if (!sel || !navigator.mediaDevices?.enumerateDevices) return;
        try {
            const list = (await navigator.mediaDevices.enumerateDevices()).filter((d) => d.kind === 'videoinput');
            if (!list.length) return;
            sel.innerHTML = list.map((d, idx) => `<option value="${d.deviceId}" ${d.deviceId === selectedId ? 'selected' : ''}>${d.label || ('Kamera ' + (idx + 1))}</option>`).join('');
        } catch (e) {}
    }

    function handleCameraCode(rawVal) {
        const val = String(rawVal || '').trim();
        const now = Date.now();
        if (val && (val !== lastCamCode || now - lastCamAt > 2500)) {
            lastCamCode = val;
            lastCamAt = now;
            document.getElementById('cameraStatus').textContent = 'Terdeteksi: ' + val;
            runLookup(val);
        }
    }

    async function startCamera(deviceId) {
        const panel = document.getElementById('cameraPanel');
        const errBox = document.getElementById('cameraErr');
        const status = document.getElementById('cameraStatus');
        const video = document.getElementById('cameraVideo');
        const canvas = document.getElementById('cameraCanvas');
        panel.classList.remove('hidden');
        errBox.classList.add('hidden');
        if (isTouchMobile && input) input.blur();
        syncCameraBtnUi(true);

        if (camStream) {
            cancelAnimationFrame(camRaf);
            camStream.getTracks().forEach((t) => t.stop());
            camStream = null;
        }

        if (!navigator.mediaDevices?.getUserMedia) {
            errBox.textContent = 'Browser tidak mendukung akses kamera atau halaman belum dibuka lewat HTTPS / localhost.';
            errBox.classList.remove('hidden');
            status.textContent = 'Kamera tidak tersedia';
            return;
        }

        if ('BarcodeDetector' in window && !camDetector) {
            try {
                const supported = typeof window.BarcodeDetector.getSupportedFormats === 'function'
                    ? await window.BarcodeDetector.getSupportedFormats()
                    : ['qr_code'];
                if (supported.includes('qr_code')) {
                    camDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
                }
            } catch (e) { camDetector = null; }
        }

        try {
            const constraints = deviceId
                ? { video: { deviceId: { exact: deviceId }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false }
                : { video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false };
            camStream = await navigator.mediaDevices.getUserMedia(constraints);
            video.srcObject = camStream;
            await video.play();

            const activeTrack = camStream.getVideoTracks()[0];
            const trackSettings = activeTrack?.getSettings?.() || {};
            if (!camMirrorUserSet && trackSettings.facingMode) {
                camMirror = trackSettings.facingMode === 'user';
                syncCameraBtnUi(true);
            }
            await populateCameras(trackSettings.deviceId || deviceId || '');

            const engineLabel = camDetector
                ? 'Native Fast QR'
                : (typeof window.jsQR === 'function' ? 'Fast ROI jsQR' : 'Scanner USB / Manual');
            status.textContent = `Arahkan QR BIB / E-Ticket ke kotak kuning (${engineLabel})...`;

            const scanLoop = () => {
                if (!camStream) return;
                camRaf = requestAnimationFrame(scanLoop);
                if (!modal.classList.contains('hidden') || camBusy || video.readyState < 2) return;
                const vw = video.videoWidth, vh = video.videoHeight;
                if (!vw || !vh) return;

                const nowMs = performance.now();
                if (nowMs - camLastFrame < (camDetector ? 40 : 70)) return;
                camLastFrame = nowMs;

                if (camDetector) {
                    camBusy = true;
                    camDetector.detect(video).then((codes) => {
                        camBusy = false;
                        if (codes && codes.length && codes[0].rawValue) handleCameraCode(codes[0].rawValue);
                    }).catch(() => { camBusy = false; });
                    return;
                }

                if (typeof window.jsQR === 'function' && canvas) {
                    const roi = Math.round(Math.min(vw, vh) * 0.74);
                    const sx = Math.round((vw - roi) / 2);
                    const sy = Math.round((vh - roi) / 2);
                    const out = Math.min(520, roi);
                    if (canvas.width !== out || canvas.height !== out) { canvas.width = out; canvas.height = out; }
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                    if (!ctx) return;
                    ctx.drawImage(video, sx, sy, roi, roi, 0, 0, out, out);
                    const imgData = ctx.getImageData(0, 0, out, out);
                    const qr = window.jsQR(imgData.data, out, out, { inversionAttempts: 'dontInvert' });
                    if (qr && qr.data) handleCameraCode(qr.data);
                }
            };
            camRaf = requestAnimationFrame(scanLoop);
        } catch (err) {
            errBox.textContent = 'Gagal membuka kamera: ' + (err.message || err);
            errBox.classList.remove('hidden');
            status.textContent = 'Kamera tidak tersedia';
        }
    }

    document.getElementById('cameraToggleBtn').addEventListener('click', () => {
        if (camStream) stopCamera();
        else startCamera('');
    });
    if (mobileCamBtn) {
        mobileCamBtn.addEventListener('click', () => {
            if (camStream) stopCamera();
            else startCamera('');
        });
    }
    document.getElementById('cameraCloseBtn').addEventListener('click', stopCamera);
    document.getElementById('cameraDeviceSelect').addEventListener('change', (e) => {
        if (camStream && e.target.value) startCamera(e.target.value);
    });
    document.getElementById('cameraMirrorBtn').addEventListener('click', function () {
        camMirror = !camMirror;
        camMirrorUserSet = true;
        syncCameraBtnUi(Boolean(camStream));
    });
    syncCameraBtnUi(false);

    const reloadBtn = document.getElementById('reloadJsonBtn');
    if (reloadBtn && EXTERNAL_JSON) {
        reloadBtn.addEventListener('click', async () => {
            reloadBtn.disabled = true;
            reloadBtn.textContent = 'Memuat...';
            try {
                const r = await fetch(EXTERNAL_JSON + '?v=' + Date.now(), { cache: 'no-store' });
                if (!r.ok) throw new Error('HTTP ' + r.status);
                DATA = await r.json();
                buildIndexes();
            } catch (e) {
                alert('Gagal memuat JSON eksternal.');
            } finally {
                reloadBtn.disabled = false;
                reloadBtn.textContent = 'Muat Ulang JSON';
            }
        });
    }

    buildIndexes();

    // Support initial ?bib=... or #bib=... on static URL
    const params = new URLSearchParams(window.location.search);
    const initialBib = params.get('bib') || (window.location.hash.startsWith('#bib=') ? decodeURIComponent(window.location.hash.slice(5)) : '');
    if (initialBib) runLookup(initialBib);
})();
</script>
</body>
</html>
