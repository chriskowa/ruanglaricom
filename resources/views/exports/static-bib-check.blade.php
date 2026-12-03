<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BIB Check (Offline) - {{ $event->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Inter+Tight:wght@700;800&family=JetBrains+Mono:wght@600;700&family=Montserrat:wght@400;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js" defer></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            line-height: 1.5;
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
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            position: sticky; top: 0; z-index: 30;
        }
        .header-inner {
            max-width: 1120px; margin: 0 auto; padding: 12px 16px;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        }
        .ev-name { font-size: 16px; color: #0f172a; }
        .ev-sub { font-size: 11px; color: #64748b; margin-top: 2px; }
        .controls { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .btn {
            padding: 7px 12px; border-radius: 6px; font-size: 12px; font-weight: 600;
            border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;
            cursor: pointer; transition: background 150ms ease;
        }
        .btn:hover { background: #f1f5f9; }
        .btn-dark { background: #0f172a; border-color: #0f172a; color: #ffffff; }
        .btn-dark:hover { background: #1e293b; }
        .select {
            padding: 6px 10px; border-radius: 6px; font-size: 12px; font-weight: 600;
            border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;
        }
        main {
            flex: 1; width: 100%; max-width: 960px; margin: 0 auto;
            padding: 24px 16px 40px; display: flex; flex-direction: column; justify-content: center; gap: 20px;
        }
        .card {
            background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 18px;
        }
        .scan-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; }
        .scan-input {
            flex: 1; min-width: 220px; padding: 12px 14px; border-radius: 6px;
            border: 1px solid #cbd5e1; background: #f8fafc; font-size: 17px; color: #0f172a;
            outline: none;
        }
        .scan-input:focus { border-color: #0f172a; background: #ffffff; }
        .scan-btn {
            padding: 12px 22px; border-radius: 6px; background: #0f172a; color: #ffffff;
            border: 1px solid #0f172a; font-size: 14px; font-weight: 700; cursor: pointer;
        }
        .scan-btn:hover { background: #1e293b; }
        .standby {
            text-align: center; padding: 48px 20px; color: #475569;
        }
        .standby h2 { font-size: 24px; color: #0f172a; margin-bottom: 8px; }
        .standby p { font-size: 14px; max-width: 480px; margin: 0 auto; }
        .result-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 12px; margin-top: 16px;
        }
        .meta-box {
            background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 14px;
        }
        .meta-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .meta-val { font-size: 18px; font-weight: 800; color: #0f172a; margin-top: 4px; word-break: break-word; }
        .bib-stage {
            position: relative; width: 100%; max-width: 720px; margin: 0 auto;
            border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #0f172a;
            container-type: inline-size;
        }
        .bib-stage img { display: block; width: 100%; height: auto; }
        .bib-overlay { position: absolute; inset: 0; pointer-events: none; }
        .bib-text-el { position: absolute; white-space: pre; line-height: 1; }
        .not-found {
            text-align: center; padding: 36px 20px; border-color: #fecdd3; background: #fff1f2;
        }
        .not-found h2 { color: #9f1239; font-size: 22px; margin-bottom: 6px; }
        .not-found p { color: #881337; font-size: 14px; }
        .camera-wrap {
            display: grid; grid-template-columns: 1fr; gap: 14px;
        }
        .cam-box {
            position: relative; width: 100%; max-width: 420px; margin: 0 auto;
            aspect-ratio: 4/3; background: #0f172a; border-radius: 6px; overflow: hidden;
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
            width: 100vw; height: 100vh; display: flex; flex-direction: column;
            background: #ffffff; overflow-y: auto;
        }
        .modal-head {
            padding: 14px 24px; background: #0f172a; color: #ffffff;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .modal-head.is-err { background: #b91c1c; }
        .modal-body {
            flex: 1; padding: 24px; display: flex; flex-direction: column;
            align-items: center; justify-content: center; gap: 18px;
        }
        .modal-foot {
            padding: 14px 24px; border-top: 1px solid #e2e8f0; background: #f8fafc;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        }
        .progress-track { width: 100%; height: 4px; background: #e2e8f0; overflow: hidden; }
        .progress-fill { height: 100%; width: 100%; background: #0f172a; transform-origin: left; }
        .hidden { display: none !important; }
    </style>
</head>
<body>
<header>
    <div class="header-inner">
        <div>
            <div class="ev-name font-heading">{{ $event->name }}</div>
            <div class="ev-sub">
                BIB Check Statis (Offline · 0 ms) · <span id="totalBadge" class="mono">{{ number_format($dataset['total']) }}</span> peserta · Snapshot <span id="genLabel" class="mono">{{ $dataset['generated_label'] }}</span>
            </div>
        </div>
        <div class="controls">
            <select id="autoResetSelect" class="select" aria-label="Auto reset">
                <option value="0">Auto Reset: Mati</option>
                <option value="3">Reset 3 dtk</option>
                <option value="5" selected>Reset 5 dtk</option>
                <option value="8">Reset 8 dtk</option>
                <option value="10">Reset 10 dtk</option>
            </select>
            <button type="button" id="cameraToggleBtn" class="btn">Kamera: Off</button>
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
            <label for="bibScanInput" style="font-size:13px;font-weight:700;color:#0f172a">
                Scan QR BIB / E-Ticket atau Ketik Nomor BIB
            </label>
            <span id="focusIndicator" style="font-size:12px;font-weight:600;color:#334155">Scanner Siap</span>
        </div>
        <form id="bibCheckForm" class="scan-row">
            <input type="text" id="bibScanInput" class="scan-input mono" placeholder="Scan QR (TICKET-xxx-xxx) atau ketik nomor BIB..." autocomplete="off" autocapitalize="off" spellcheck="false" autofocus>
            <button type="submit" class="scan-btn">Cek BIB</button>
        </form>
    </section>

    <section id="cameraPanel" class="card hidden">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <div>
                <div style="font-size:12px;font-weight:800;text-transform:uppercase">Kamera QR Scanner</div>
                <div id="cameraStatus" style="font-size:12px;color:#64748b">Menyiapkan kamera...</div>
            </div>
            <button type="button" id="cameraCloseBtn" class="btn">Tutup</button>
        </div>
        <div class="cam-box">
            <video id="cameraVideo" class="is-mirrored" autoplay playsinline muted></video>
            <div class="cam-reticle"></div>
            <canvas id="cameraCanvas" class="hidden"></canvas>
        </div>
        <div class="cam-controls">
            <select id="cameraDeviceSelect" class="select" aria-label="Pilih Kamera" style="flex:1;min-width:160px">
                <option value="">Kamera Default</option>
            </select>
            <button type="button" id="cameraMirrorBtn" class="btn">Mirror: On</button>
        </div>
        <div id="cameraErr" class="hidden" style="margin-top:8px;font-size:12px;color:#b91c1c"></div>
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
            <div>
                <div id="modalKicker" style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:#ccff00">Data BIB Terverifikasi</div>
                <div style="font-size:15px;font-weight:700">{{ $event->name }}</div>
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
            <h2 style="font-size:28px;color:#b91c1c">Nomor BIB Tidak Ditemukan</h2>
            <p style="font-size:16px;color:#475569">Query: <strong id="mNfQuery" class="mono"></strong></p>
        </div>
        <div class="modal-foot">
            <span id="modalCountdownText" style="font-size:12px;color:#475569"></span>
            <button type="button" id="modalNextBtn" class="btn btn-dark">Scan Berikutnya</button>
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
        input.focus();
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
        if (!q) { input.focus(); return; }

        // 1. Always check local JSON first (0 ms, 0 server load)
        const found = lookupLocal(q);
        if (found) {
            showFound(found);
            input.value = '';
            input.focus();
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
                    input.focus();
                    return;
                }
            } catch (e) {
                clearTimeout(tid);
            }
        }

        showNotFound(q);
        input.value = '';
        input.focus();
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

    // Keep USB/hardware barcode scanner auto-focused unless user clicks interactive controls
    document.addEventListener('click', (e) => {
        if (!e.target.closest('button, select, option, a, input, #cameraPanel')) {
            input.focus({ preventScroll: true });
        }
    });
    input.addEventListener('focus', () => { document.getElementById('focusIndicator').textContent = 'Scanner Siap'; });
    input.addEventListener('blur', () => { document.getElementById('focusIndicator').textContent = 'Klik layar untuk fokus'; });

    // Dual-engine webcam QR scanner: Native BarcodeDetector (100% offline, ~25 FPS) + Fast ROI jsQR fallback (~14 FPS)
    let camStream = null;
    let camRaf = null;
    let camDetector = null;
    let camBusy = false;
    let camLastFrame = 0;
    let camMirror = true;
    let lastCamCode = '';
    let lastCamAt = 0;

    function stopCamera() {
        cancelAnimationFrame(camRaf);
        camRaf = null;
        camBusy = false;
        if (camStream) { camStream.getTracks().forEach((t) => t.stop()); camStream = null; }
        document.getElementById('cameraVideo').srcObject = null;
        document.getElementById('cameraPanel').classList.add('hidden');
        document.getElementById('cameraToggleBtn').textContent = 'Kamera: Off';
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
        document.getElementById('cameraToggleBtn').textContent = 'Kamera: On';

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
            await populateCameras(activeTrack?.getSettings?.().deviceId || deviceId || '');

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
    document.getElementById('cameraCloseBtn').addEventListener('click', stopCamera);
    document.getElementById('cameraDeviceSelect').addEventListener('change', (e) => {
        if (camStream && e.target.value) startCamera(e.target.value);
    });
    document.getElementById('cameraMirrorBtn').addEventListener('click', function () {
        camMirror = !camMirror;
        this.textContent = camMirror ? 'Mirror: On' : 'Mirror: Off';
        document.getElementById('cameraVideo').classList.toggle('is-mirrored', camMirror);
    });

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
