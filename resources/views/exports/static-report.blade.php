<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>Report Offline - {{ $event->name }}</title>
    <script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js" defer></script>
    <style>
        :root {
            --bg: #020617;
            --surface: #0f172a;
            --surface-2: #0b1120;
            --border: #1e293b;
            --border-strong: #334155;
            --text: #f8fafc;
            --text-2: #cbd5e1;
            --text-3: #94a3b8;
            --accent: #ccff00;
            --accent-ink: #020617;
            --danger: #f43f5e;
            --amber: #f59e0b;
            --green: #22c55e;
        }
        body.light {
            --bg: #f8fafc;
            --surface: #ffffff;
            --surface-2: #f1f5f9;
            --border: #e2e8f0;
            --border-strong: #cbd5e1;
            --text: #0f172a;
            --text-2: #334155;
            --text-3: #64748b;
            --accent: #0f172a;
            --accent-ink: #ffffff;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text-2);
            line-height: 1.5;
            font-size: 14px;
            min-height: 100vh;
        }
        h1, h2, h3 {
            font-family: 'Inter Tight', 'Sora', -apple-system, BlinkMacSystemFont, sans-serif;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--text);
        }
        .mono {
            font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-variant-numeric: tabular-nums;
        }
        .wrap { max-width: 1360px; margin: 0 auto; padding: 20px 16px 48px; }
        .header {
            display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between;
            gap: 16px; padding-bottom: 18px; border-bottom: 1px solid var(--border); margin-bottom: 20px;
        }
        .header h1 { font-size: 24px; line-height: 1.2; }
        .meta { font-size: 12px; color: var(--text-3); margin-top: 6px; display: flex; flex-wrap: wrap; gap: 10px; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 13px; border-radius: 6px; font-size: 12px; font-weight: 700;
            border: 1px solid var(--border-strong); background: var(--surface); color: var(--text);
            cursor: pointer; transition: background 150ms ease, border-color 150ms ease;
        }
        .btn:hover { background: var(--surface-2); }
        .btn-accent { background: #ccff00; color: #020617; border-color: #ccff00; }
        .btn-accent:hover { background: #bef264; }
        .btn-sm { padding: 5px 10px; font-size: 11px; }
        .kpi-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
            gap: 12px; margin-bottom: 20px;
        }
        .card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: 8px; padding: 16px;
        }
        .kpi-label { font-size: 11px; font-weight: 600; color: var(--text-3); text-transform: uppercase; letter-spacing: 0.04em; }
        .kpi-value { font-size: 22px; font-weight: 800; color: var(--text); margin-top: 4px; }
        .kpi-sub { font-size: 11px; color: var(--text-3); margin-top: 2px; }
        .split-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 14px; margin-bottom: 20px;
        }
        .section-title { font-size: 15px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
        .mini-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .mini-table th, .mini-table td { padding: 7px 8px; text-align: left; border-bottom: 1px solid var(--border); }
        .mini-table th { color: var(--text-3); font-weight: 600; font-size: 11px; text-transform: uppercase; }
        .mini-table td.num, .mini-table th.num { text-align: right; }
        .controls {
            background: var(--surface); border: 1px solid var(--border); border-radius: 8px;
            padding: 14px; margin-bottom: 14px; display: grid;
            grid-template-columns: minmax(220px, 2fr) repeat(auto-fit, minmax(140px, 1fr)); gap: 10px;
        }
        .input, .select {
            width: 100%; padding: 8px 11px; border-radius: 6px; font-size: 13px;
            background: var(--surface-2); border: 1px solid var(--border); color: var(--text);
            outline: none;
        }
        .input:focus, .select:focus { border-color: #ccff00; }
        .table-wrap {
            background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden;
        }
        .table-scroll { overflow-x: auto; }
        table.main-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        table.main-table th {
            background: var(--surface-2); color: var(--text-3); font-size: 11px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.04em; text-align: left;
            padding: 10px 12px; border-bottom: 1px solid var(--border); white-space: nowrap;
        }
        table.main-table td {
            padding: 10px 12px; border-bottom: 1px solid var(--border); vertical-align: top; color: var(--text-2);
        }
        table.main-table tr:hover td { background: rgba(148, 163, 184, 0.06); }
        .badge {
            display: inline-block; padding: 2px 7px; border-radius: 4px;
            font-size: 11px; font-weight: 700; text-transform: uppercase;
        }
        .b-paid { background: rgba(204, 255, 0, 0.16); color: #ccff00; }
        body.light .b-paid { background: #ecfccb; color: #365314; }
        .b-pending { background: rgba(245, 158, 11, 0.16); color: #fbbf24; }
        body.light .b-pending { background: #fef3c7; color: #92400e; }
        .b-failed { background: rgba(244, 63, 94, 0.16); color: #fb7185; }
        body.light .b-failed { background: #ffe4e6; color: #9f1239; }
        .b-picked { background: rgba(34, 197, 94, 0.18); color: #4ade80; }
        body.light .b-picked { background: #dcfce7; color: #166534; }
        .b-unpicked { background: rgba(148, 163, 184, 0.16); color: var(--text-3); }
        .pager {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
            gap: 10px; padding: 12px 14px; border-top: 1px solid var(--border); font-size: 12px; color: var(--text-3);
        }
        .staff-bar {
            background: var(--surface); border: 1px solid var(--border); border-radius: 8px;
            padding: 12px 14px; margin-bottom: 14px; display: flex; flex-wrap: wrap;
            align-items: center; justify-content: space-between; gap: 10px; font-size: 12px;
        }
        .staff-bar-left { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .notice-strip {
            background: var(--surface-2); border: 1px solid var(--border); border-radius: 6px;
            padding: 10px 14px; font-size: 12px; color: var(--text-2); margin-bottom: 16px;
            display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px;
        }
        .hidden { display: none !important; }
        .cam-panel {
            background: var(--surface); border: 1px solid var(--border); border-radius: 8px;
            padding: 14px; margin-bottom: 14px;
        }
        .cam-wrap {
            display: flex; flex-wrap: wrap; gap: 14px; align-items: flex-start;
        }
        .cam-viewport {
            position: relative; width: 100%; max-width: 340px; aspect-ratio: 4/3;
            background: #020617; border-radius: 6px; overflow: hidden; border: 1px solid var(--border);
        }
        .cam-viewport video { width: 100%; height: 100%; object-fit: cover; display: block; }
        .cam-reticle {
            position: absolute; inset: 16% 18%; border: 2px solid #ccff00; border-radius: 6px; pointer-events: none;
        }
        .cam-side { flex: 1; min-width: 240px; display: flex; flex-direction: column; gap: 10px; }
        @media print {
            .toolbar, .controls, .staff-bar, .pager, .no-print { display: none !important; }
            body { background: #fff; color: #000; }
            .card, .table-wrap { border: 1px solid #ccc; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="header">
        <div>
            <h1 id="evTitle">{{ $event->name }}</h1>
            <div class="meta">
                <span>Mode Laporan Statis (Offline / Tanpa Database)</span>
                <span>Snapshot: <strong id="evGenerated" class="mono">{{ $dataset['generated_label'] }}</strong></span>
                <span id="evLocation">{{ $dataset['event']['location'] }}</span>
            </div>
        </div>
        <div class="toolbar">
            <button type="button" class="btn btn-accent" id="btnSyncLive">Sync Live Sekarang</button>
            <button type="button" class="btn" id="btnToggleAutoSync">Auto-Sync: On</button>
            @if($externalJsonFilename)
            <button type="button" class="btn" id="btnReloadJson">Muat Ulang JSON</button>
            @endif
            <button type="button" class="btn" id="btnExportCsv">Export CSV (Filter)</button>
            <button type="button" class="btn" id="btnExportPickupJson">Export Log Pickup (JSON)</button>
            <button type="button" class="btn" id="btnDownloadRawJson">Download JSON</button>
            <button type="button" class="btn" id="btnToggleTheme">Mode Terang</button>
            <button type="button" class="btn" onclick="window.print()">Cetak</button>
        </div>
    </header>

    <div class="notice-strip" id="hybridStatusStrip">
        <span id="hybridStatusText">Mode Hybrid: saat online otomatis sinkron antar meja petugas; saat offline/server padat tetap jalan 100% lokal di browser.</span>
        <span class="mono" id="localPickupSummary">Antrean sync: 0 · Terakhir sync: -</span>
    </div>
    <div id="syncConflictBanner" class="notice-strip hidden" style="border-color:var(--amber);color:#fbbf24"></div>

    <section class="kpi-grid" id="kpiGrid"></section>

    <section class="split-grid">
        <div class="card">
            <div class="section-title">
                <h2>Rekap Kategori</h2>
                <span class="mono" style="font-size:11px;color:var(--text-3)" id="catTotalMeta"></span>
            </div>
            <div class="table-scroll">
                <table class="mini-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="num">Paid</th>
                            <th class="num">Pending</th>
                            <th class="num">Diambil</th>
                            <th class="num">Sisa</th>
                        </tr>
                    </thead>
                    <tbody id="catSummaryBody"></tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <h2>Rekap Ukuran Jersey &amp; Sisa Meja</h2>
                <span class="mono" style="font-size:11px;color:var(--text-3)" id="jerseyTotalMeta"></span>
            </div>
            <div class="table-scroll">
                <table class="mini-table">
                    <thead>
                        <tr>
                            <th>Ukuran</th>
                            <th class="num">Peserta</th>
                            <th class="num">Sudah Ambil</th>
                            <th class="num">Belum Ambil</th>
                            <th class="num">Sisa Stok</th>
                        </tr>
                    </thead>
                    <tbody id="jerseySummaryBody"></tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="staff-bar">
        <div class="staff-bar-left">
            <strong style="color:var(--text)">Check-in RPC Lokal:</strong>
            <input type="text" id="staffNameInput" class="input" style="width:190px;padding:6px 10px;font-size:12px" placeholder="Nama Petugas / Meja 1">
            <input type="text" id="qrScanInput" class="input mono" style="width:270px;padding:6px 10px;font-size:12px" placeholder="Scan QR (TICKET-xxx) / BIB + Enter">
            <button type="button" class="btn btn-accent btn-sm" id="btnQuickScan">Tandai Ambil</button>
            <button type="button" class="btn btn-sm" id="btnToggleCamera">Kamera QR: Off</button>
        </div>
        <div id="scanFeedback" style="font-size:12px;color:var(--text-2)"></div>
    </section>

    <section id="reportCamPanel" class="cam-panel hidden">
        <div class="cam-wrap">
            <div class="cam-viewport">
                <video id="reportCamVideo" autoplay playsinline muted></video>
                <div class="cam-reticle"></div>
                <canvas id="reportCamCanvas" class="hidden"></canvas>
            </div>
            <div class="cam-side">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                    <strong style="color:var(--text);font-size:13px">Kamera QR Scanner RPC</strong>
                    <button type="button" class="btn btn-sm" id="btnCloseCamera">Tutup Kamera</button>
                </div>
                <div id="reportCamStatus" style="font-size:12px;color:var(--text-3)">Menyiapkan kamera...</div>
                <select id="reportCamDevice" class="select" style="max-width:300px;font-size:12px">
                    <option value="">Kamera Default (Belakang)</option>
                </select>
                <div id="reportCamError" class="hidden" style="font-size:12px;color:var(--danger);line-height:1.45"></div>
                <div id="reportCamLastResult" style="font-size:13px;font-weight:700;color:var(--text)"></div>
            </div>
        </div>
    </section>

    <section class="controls">
        <input type="search" id="fSearch" class="input" placeholder="Cari Nama, BIB, NIK, Email, No. HP, PIC, Kupon...">
        <select id="fCategory" class="select"><option value="">Semua Kategori</option></select>
        <select id="fStatus" class="select">
            <option value="">Semua Status Bayar</option>
            <option value="paid">Paid / Lunas</option>
            <option value="cod">COD</option>
            <option value="pending">Pending</option>
            <option value="failed">Failed / Expired</option>
        </select>
        <select id="fPickup" class="select">
            <option value="">Semua Status RPC</option>
            <option value="1">Sudah Diambil</option>
            <option value="0">Belum Diambil</option>
        </select>
        <select id="fJersey" class="select"><option value="">Semua Jersey</option></select>
        <select id="fPerPage" class="select">
            <option value="25">25 / hal</option>
            <option value="50" selected>50 / hal</option>
            <option value="100">100 / hal</option>
            <option value="250">250 / hal</option>
        </select>
    </section>

    <section class="table-wrap">
        <div class="table-scroll">
            <table class="main-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>BIB</th>
                        <th>Peserta</th>
                        <th>Kategori</th>
                        <th>Jersey / Gender</th>
                        <th>Pembayaran</th>
                        <th>Kontak / NIK</th>
                        <th>Status RPC</th>
                        <th class="no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody id="participantsBody"></tbody>
            </table>
        </div>
        <div class="pager">
            <div id="pagerInfo" class="mono">Menampilkan 0 peserta</div>
            <div style="display:flex;gap:6px;align-items:center">
                <button type="button" class="btn btn-sm" id="btnPrevPage">Sebelumnya</button>
                <span id="pagerPage" class="mono">1 / 1</span>
                <button type="button" class="btn btn-sm" id="btnNextPage">Berikutnya</button>
            </div>
        </div>
    </section>
</div>

<script id="static-report-data" type="application/json">{!! $jsonPayload !!}</script>
<script>
(function () {
    const EXTERNAL_JSON = @json($externalJsonFilename);
    let DATA = JSON.parse(document.getElementById('static-report-data').textContent || '{}');

    const storageKey = 'rl_static_report_pickups_' + (DATA.event ? DATA.event.id : '0');
    const staffKey = 'rl_static_report_staff_' + (DATA.event ? DATA.event.id : '0');
    const cacheSnapKey = 'rl_static_report_merged_' + (DATA.event ? DATA.event.id : '0');

    // Restore newer locally cached live snapshot if available
    try {
        const cachedSnap = JSON.parse(localStorage.getItem(cacheSnapKey) || 'null');
        if (cachedSnap && Array.isArray(cachedSnap.participants) && cachedSnap.generated_at && (!DATA.generated_at || cachedSnap.generated_at > DATA.generated_at)) {
            DATA.participants = cachedSnap.participants;
            DATA.generated_at = cachedSnap.generated_at;
            if (cachedSnap.generated_label) DATA.generated_label = cachedSnap.generated_label;
            const genEl = document.getElementById('evGenerated');
            if (genEl) genEl.textContent = DATA.generated_label || DATA.generated_at;
        }
    } catch (e) {}

    let localOverrides = {};
    try { localOverrides = JSON.parse(localStorage.getItem(storageKey) || '{}') || {}; } catch (e) { localOverrides = {}; }

    let autoSyncEnabled = true;
    let isSyncing = false;
    let syncBackoffCount = 0;
    let lastSyncLabel = '-';
    let pushDebounceTimer = null;
    let pullTimer = null;

    const staffInput = document.getElementById('staffNameInput');
    try { staffInput.value = localStorage.getItem(staffKey) || ''; } catch (e) {}
    staffInput.addEventListener('input', () => {
        try { localStorage.setItem(staffKey, staffInput.value.trim()); } catch (e) {}
    });

    function updateHybridBar(statusMsg) {
        const pendingCount = Object.keys(localOverrides).length;
        const summaryEl = document.getElementById('localPickupSummary');
        const textEl = document.getElementById('hybridStatusText');
        if (summaryEl) {
            summaryEl.textContent = `Antrean sync: ${pendingCount} · Sync live: ${lastSyncLabel}`;
        }
        if (textEl && statusMsg) {
            textEl.textContent = statusMsg;
        }
    }

    function normalizeRemoteParticipant(r) {
        return {
            id: Number(r.id),
            tx_id: Number(r.tx_id || r.transaction_id || 0),
            category_id: r.race_category_id ? Number(r.race_category_id) : (r.category_id ? Number(r.category_id) : null),
            category_name: r.category_name || '-',
            name: String(r.name || ''),
            bib_name: String(r.bib_name || ''),
            bib_number: String(r.bib_number || ''),
            display_bib: String(r.display_bib_number || r.display_bib || r.bib_number || '-'),
            email: String(r.email || ''),
            phone: String(r.phone || ''),
            id_card: String(r.id_card || ''),
            gender: String(r.gender || '-'),
            dob: String(r.date_of_birth || r.dob || ''),
            age_group: String(r.age_group || '-'),
            jersey_size: String(r.jersey_size || '').toUpperCase(),
            blood_type: String(r.blood_type || '').toUpperCase(),
            address: String(r.address || ''),
            em_name: String(r.emergency_contact_name || r.em_name || ''),
            em_phone: String(r.emergency_contact_number || r.em_phone || ''),
            addons: Array.isArray(r.addons) ? r.addons.map((a) => (typeof a === 'object' && a ? (a.name || '') : String(a || ''))).filter(Boolean) : [],
            payment_status: String(r.payment_status || 'pending').toLowerCase(),
            payment_gateway: String(r.payment_method || r.payment_gateway || '-'),
            payment_channel: String(r.payment_channel || ''),
            final_amount: Number(r.final_amount || 0),
            coupon_code: String(r.coupon_code || ''),
            public_ref: String(r.public_ref || ''),
            pic_name: String(r.pic_name || '-'),
            pic_phone: String(r.pic_phone || '-'),
            is_approved: !!(r.isApproved ?? r.is_approved),
            is_picked_up: !!r.is_picked_up,
            picked_up_at: String(r.picked_up_at || ''),
            picked_up_by: String(r.picked_up_by || ''),
            tx_date: String(r.transaction_date || r.tx_date || '-')
        };
    }

    async function pushOutboxToLive() {
        const syncUrl = DATA.live_sync && DATA.live_sync.sync_url;
        const keys = Object.keys(localOverrides);
        if (!syncUrl || keys.length === 0 || !navigator.onLine) return { ok: true, pushed: 0 };

        const items = keys.map((k) => {
            const ov = localOverrides[k];
            return {
                op_id: ov.op_id || (`static-${ov.participant_id}-${Date.now()}`),
                participant_id: Number(ov.participant_id),
                is_picked_up: !!ov.is_picked_up,
                picked_up_by: ov.picked_up_by || staffInput.value.trim() || 'Offline Staff',
                picked_up_at: ov.picked_up_at || null
            };
        });

        const controller = new AbortController();
        const tid = setTimeout(() => controller.abort(), 8000);
        try {
            const res = await fetch(syncUrl, {
                method: 'POST',
                credentials: 'omit',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ items }),
                signal: controller.signal
            });
            clearTimeout(tid);
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            if (!json || !json.success) throw new Error(json?.message || 'Sync ditolak');

            const conflicts = [];
            const byId = new Map((DATA.participants || []).map((p) => [Number(p.id), p]));

            (json.results || []).forEach((r) => {
                const pid = Number(r.participant_id);
                const pObj = byId.get(pid);
                if (r.status === 'synced' || r.status === 'already_synced') {
                    if (pObj) {
                        pObj.is_picked_up = !!r.is_picked_up;
                        pObj.picked_up_by = r.picked_up_by || '';
                        pObj.picked_up_at = r.picked_up_at || '';
                    }
                    delete localOverrides[String(pid)];
                } else if (r.status === 'conflict') {
                    if (pObj) {
                        pObj.is_picked_up = !!r.is_picked_up;
                        pObj.picked_up_by = r.picked_up_by || '';
                        pObj.picked_up_at = r.picked_up_at || '';
                    }
                    delete localOverrides[String(pid)];
                    conflicts.push(r.message || `Konflik pickup pada peserta #${pid}`);
                }
            });

            saveOverrides();
            const banner = document.getElementById('syncConflictBanner');
            if (banner && conflicts.length > 0) {
                banner.textContent = conflicts.join(' | ');
                banner.classList.remove('hidden');
            }
            return { ok: true, pushed: items.length };
        } catch (err) {
            clearTimeout(tid);
            return { ok: false, error: err.message || 'Offline' };
        }
    }

    async function pullLiveSnapshot(manual) {
        const snapUrl = DATA.live_sync && DATA.live_sync.snapshot_url;
        if (!snapUrl || !navigator.onLine) return { ok: false, error: 'Offline' };

        const controller = new AbortController();
        const tid = setTimeout(() => controller.abort(), 8000);
        try {
            const url = snapUrl + (manual ? '&fresh=1' : '') + '&_t=' + Date.now();
            const res = await fetch(url, {
                method: 'GET',
                credentials: 'omit',
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
                signal: controller.signal
            });
            clearTimeout(tid);
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            if (!json || !Array.isArray(json.participants)) throw new Error('Format snapshot tidak valid');

            DATA.participants = json.participants.map(normalizeRemoteParticipant);
            DATA.generated_at = json.generated_at || new Date().toISOString();
            const now = new Date();
            const pad = (v) => String(v).padStart(2, '0');
            lastSyncLabel = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
            DATA.generated_label = `${pad(now.getDate())}/${pad(now.getMonth()+1)} ${lastSyncLabel}`;
            const genEl = document.getElementById('evGenerated');
            if (genEl) genEl.textContent = DATA.generated_label;

            try {
                localStorage.setItem(cacheSnapKey, JSON.stringify({
                    generated_at: DATA.generated_at,
                    generated_label: DATA.generated_label,
                    participants: DATA.participants
                }));
            } catch (e) {}

            populateFilterOptions();
            return { ok: true };
        } catch (err) {
            clearTimeout(tid);
            return { ok: false, error: err.message || 'Offline' };
        }
    }

    async function runHybridSync(manual) {
        if (isSyncing) return;
        if (!navigator.onLine) {
            updateHybridBar('Offline — semua pencarian & pencatatan pickup tetap jalan 100% lokal.');
            return;
        }
        isSyncing = true;
        const syncBtn = document.getElementById('btnSyncLive');
        if (syncBtn && manual) { syncBtn.disabled = true; syncBtn.textContent = 'Menyinkronkan...'; }
        try {
            const pushRes = await pushOutboxToLive();
            const pullRes = await pullLiveSnapshot(manual);
            if (pushRes.ok && pullRes.ok) {
                syncBackoffCount = 0;
                updateHybridBar('Online · Tersinkron dengan server & petugas meja lain.');
                renderAll();
            } else {
                syncBackoffCount = Math.min(4, syncBackoffCount + 1);
                updateHybridBar('Server tidak terjangkau / padat — otomatis tetap jalan mode lokal (antrean pickup aman tersimpan).');
                renderAll();
            }
        } finally {
            isSyncing = false;
            if (syncBtn && manual) { syncBtn.disabled = false; syncBtn.textContent = 'Sync Live Sekarang'; }
            scheduleNextPull();
        }
    }

    function scheduleNextPull() {
        clearTimeout(pullTimer);
        if (!autoSyncEnabled || document.visibilityState === 'hidden') return;
        const delay = syncBackoffCount > 0
            ? Math.min(120000, 30000 * (syncBackoffCount + 1))
            : 30000;
        pullTimer = setTimeout(() => runHybridSync(false), delay);
    }

    const fmtNum = (n) => Number(n || 0).toLocaleString('id-ID');
    const fmtRp = (n) => 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    let currentPage = 1;
    let lastFiltered = [];

    function isPaidOrCod(p) {
        return p.payment_status === 'paid' || p.payment_status === 'settlement' || p.payment_status === 'capture' || p.payment_status === 'cod';
    }

    function getPickupState(p) {
        const ov = localOverrides[String(p.id)];
        if (ov) {
            return {
                picked: !!ov.is_picked_up,
                at: ov.picked_up_at || '',
                by: ov.picked_up_by || '',
                local: true
            };
        }
        return {
            picked: !!p.is_picked_up,
            at: p.picked_up_at || '',
            by: p.picked_up_by || '',
            local: false
        };
    }

    function saveOverrides() {
        try { localStorage.setItem(storageKey, JSON.stringify(localOverrides)); } catch (e) {}
    }

    function setLocalPickup(participantId, picked) {
        const now = new Date();
        const pad = (v) => String(v).padStart(2, '0');
        const ts = `${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}`;
        localOverrides[String(participantId)] = {
            op_id: `static-${participantId}-${now.getTime()}`,
            participant_id: participantId,
            is_picked_up: !!picked,
            picked_up_at: picked ? ts : '',
            picked_up_by: picked ? (staffInput.value.trim() || 'Offline Staff') : '',
            updated_at: now.toISOString()
        };
        saveOverrides();
        renderAll();
        if (autoSyncEnabled && navigator.onLine) {
            clearTimeout(pushDebounceTimer);
            pushDebounceTimer = setTimeout(() => runHybridSync(false), 1200);
        }
    }

    function populateFilterOptions() {
        const catSel = document.getElementById('fCategory');
        const jerSel = document.getElementById('fJersey');
        const prevCat = catSel.value;
        const prevJer = jerSel.value;

        const cats = new Set();
        const jerseys = new Set();
        (DATA.participants || []).forEach((p) => {
            if (p.category_name) cats.add(p.category_name);
            if (p.jersey_size) jerseys.add(p.jersey_size);
        });

        catSel.innerHTML = '<option value="">Semua Kategori</option>' + Array.from(cats).sort().map((c) => `<option value="${esc(c)}">${esc(c)}</option>`).join('');
        const order = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL'];
        const sortedJ = Array.from(jerseys).sort((a, b) => {
            const ia = order.indexOf(a), ib = order.indexOf(b);
            if (ia !== -1 && ib !== -1) return ia - ib;
            if (ia !== -1) return -1;
            if (ib !== -1) return 1;
            return a.localeCompare(b);
        });
        jerSel.innerHTML = '<option value="">Semua Jersey</option>' + sortedJ.map((j) => `<option value="${esc(j)}">${esc(j)}</option>`).join('');
        catSel.value = prevCat;
        jerSel.value = prevJer;
    }

    function renderSummaries() {
        const list = DATA.participants || [];
        let paid = 0, cod = 0, pending = 0, failed = 0, picked = 0, unpicked = 0;
        const txRevSeen = new Set();
        let revenue = 0;

        const catMap = {};
        const jerseyMap = {};

        list.forEach((p) => {
            const st = p.payment_status;
            const pk = getPickupState(p).picked;
            const eligible = isPaidOrCod(p);

            if (st === 'paid' || st === 'settlement' || st === 'capture') {
                paid++;
                if (!txRevSeen.has(p.tx_id)) {
                    txRevSeen.add(p.tx_id);
                    revenue += Number(p.final_amount || 0);
                }
            } else if (st === 'cod') cod++;
            else if (st === 'pending') pending++;
            else failed++;

            if (eligible) {
                if (pk) picked++;
                else unpicked++;
            }

            const cn = p.category_name || '-';
            if (!catMap[cn]) catMap[cn] = { paid: 0, pending: 0, picked: 0, unpicked: 0 };
            if (eligible) {
                catMap[cn].paid++;
                if (pk) catMap[cn].picked++;
                else catMap[cn].unpicked++;
            } else if (st === 'pending') {
                catMap[cn].pending++;
            }

            if (eligible && p.jersey_size) {
                const sz = p.jersey_size;
                if (!jerseyMap[sz]) jerseyMap[sz] = { total: 0, picked: 0, unpicked: 0 };
                jerseyMap[sz].total++;
                if (pk) jerseyMap[sz].picked++;
                else jerseyMap[sz].unpicked++;
            }
        });

        const totalEligible = paid + cod;
        const pctPicked = totalEligible > 0 ? Math.round((picked / totalEligible) * 100) : 0;

        document.getElementById('kpiGrid').innerHTML = `
            <div class="card"><div class="kpi-label">Total Terdaftar</div><div class="kpi-value mono">${fmtNum(list.length)}</div><div class="kpi-sub">Semua status</div></div>
            <div class="card"><div class="kpi-label">Lunas / COD</div><div class="kpi-value mono" style="color:var(--green)">${fmtNum(totalEligible)}</div><div class="kpi-sub">Paid ${fmtNum(paid)} · COD ${fmtNum(cod)}</div></div>
            <div class="card"><div class="kpi-label">Menunggu Bayar</div><div class="kpi-value mono" style="color:var(--amber)">${fmtNum(pending)}</div><div class="kpi-sub">Gagal/Expired: ${fmtNum(failed)}</div></div>
            <div class="card"><div class="kpi-label">Sudah Pickup RPC</div><div class="kpi-value mono">${fmtNum(picked)}</div><div class="kpi-sub">${pctPicked}% dari peserta lunas</div></div>
            <div class="card"><div class="kpi-label">Belum Pickup</div><div class="kpi-value mono">${fmtNum(unpicked)}</div><div class="kpi-sub">Sisa antrean meja</div></div>
            <div class="card"><div class="kpi-label">Total Revenue</div><div class="kpi-value mono" style="font-size:18px">${fmtRp(revenue)}</div><div class="kpi-sub">Transaksi paid</div></div>
        `;

        updateHybridBar();
        document.getElementById('catTotalMeta').textContent = `${Object.keys(catMap).length} kategori`;

        document.getElementById('catSummaryBody').innerHTML = Object.entries(catMap).map(([name, m]) => `
            <tr>
                <td style="font-weight:600;color:var(--text)">${esc(name)}</td>
                <td class="num mono">${fmtNum(m.paid)}</td>
                <td class="num mono">${fmtNum(m.pending)}</td>
                <td class="num mono">${fmtNum(m.picked)}</td>
                <td class="num mono">${fmtNum(m.unpicked)}</td>
            </tr>
        `).join('') || '<tr><td colspan="5">Tidak ada data</td></tr>';

        const quotas = DATA.jersey_quotas || {};
        const allSizes = Array.from(new Set([...Object.keys(quotas), ...Object.keys(jerseyMap)]));
        const order = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL'];
        allSizes.sort((a, b) => {
            const ia = order.indexOf(a), ib = order.indexOf(b);
            if (ia !== -1 && ib !== -1) return ia - ib;
            if (ia !== -1) return -1;
            if (ib !== -1) return 1;
            return a.localeCompare(b);
        });
        document.getElementById('jerseyTotalMeta').textContent = `${allSizes.length} ukuran`;

        document.getElementById('jerseySummaryBody').innerHTML = allSizes.map((sz) => {
            const m = jerseyMap[sz] || { total: 0, picked: 0, unpicked: 0 };
            const q = quotas[sz];
            const sisaStok = q !== undefined ? Math.max(0, q - m.picked) : '-';
            return `
                <tr>
                    <td style="font-weight:700;color:var(--text)" class="mono">${esc(sz)}</td>
                    <td class="num mono">${fmtNum(m.total)}</td>
                    <td class="num mono">${fmtNum(m.picked)}</td>
                    <td class="num mono">${fmtNum(m.unpicked)}</td>
                    <td class="num mono">${sisaStok === '-' ? '-' : fmtNum(sisaStok)}</td>
                </tr>
            `;
        }).join('') || '<tr><td colspan="5">Tidak ada data jersey</td></tr>';
    }

    function applyFilters() {
        const q = (document.getElementById('fSearch').value || '').trim().toLowerCase();
        const cat = document.getElementById('fCategory').value;
        const st = document.getElementById('fStatus').value;
        const pk = document.getElementById('fPickup').value;
        const jer = document.getElementById('fJersey').value;

        lastFiltered = (DATA.participants || []).filter((p) => {
            if (cat && p.category_name !== cat) return false;
            if (jer && p.jersey_size !== jer) return false;
            if (st) {
                if (st === 'paid' && !['paid', 'settlement', 'capture'].includes(p.payment_status)) return false;
                if (st === 'cod' && p.payment_status !== 'cod') return false;
                if (st === 'pending' && p.payment_status !== 'pending') return false;
                if (st === 'failed' && !['failed', 'expired', 'cancelled'].includes(p.payment_status)) return false;
            }
            const pickupState = getPickupState(p).picked;
            if (pk === '1' && !pickupState) return false;
            if (pk === '0' && pickupState) return false;

            if (q) {
                const hay = [
                    p.name, p.bib_name, p.bib_number, p.display_bib, p.id_card,
                    p.email, p.phone, p.category_name, p.pic_name, p.pic_phone,
                    p.coupon_code, p.public_ref, `ticket-${p.id}-${p.tx_id}`, `ticket-${p.id}`
                ].join(' ').toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });
    }

    function renderTable() {
        applyFilters();
        const perPage = parseInt(document.getElementById('fPerPage').value || '50', 10);
        const total = lastFiltered.length;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (currentPage > totalPages) currentPage = totalPages;
        const start = (currentPage - 1) * perPage;
        const slice = lastFiltered.slice(start, start + perPage);

        const body = document.getElementById('participantsBody');
        body.innerHTML = slice.map((p, idx) => {
            const pk = getPickupState(p);
            const payBadge = ['paid', 'settlement', 'capture'].includes(p.payment_status)
                ? 'b-paid'
                : (p.payment_status === 'pending' || p.payment_status === 'cod' ? 'b-pending' : 'b-failed');
            const addonsTxt = (p.addons && p.addons.length) ? `<div style="font-size:11px;color:var(--text-3);margin-top:2px">Addon: ${esc(p.addons.join(', '))}</div>` : '';
            const bibDisplay = p.display_bib && p.display_bib !== '-' ? p.display_bib : (p.bib_number || '-');
            return `
                <tr>
                    <td class="mono">${start + idx + 1}</td>
                    <td>
                        <div class="mono" style="font-weight:700;color:var(--text)">${esc(bibDisplay)}</div>
                        ${p.bib_number && p.bib_number !== bibDisplay ? `<div class="mono" style="font-size:10px;color:var(--text-3)">${esc(p.bib_number)}</div>` : ''}
                    </td>
                    <td>
                        <div style="font-weight:700;color:var(--text)">${esc(p.name)}</div>
                        ${p.bib_name && p.bib_name !== p.name ? `<div style="font-size:11px;color:var(--text-3)">BIB: ${esc(p.bib_name)}</div>` : ''}
                        <div style="font-size:11px;color:var(--text-3)">PIC: ${esc(p.pic_name)}</div>
                        ${addonsTxt}
                    </td>
                    <td>
                        <div style="font-weight:600;color:var(--text)">${esc(p.category_name)}</div>
                        <div style="font-size:11px;color:var(--text-3)">${esc(p.age_group)}</div>
                    </td>
                    <td>
                        <div class="mono" style="font-weight:700;color:var(--text)">${esc(p.jersey_size || '-')}</div>
                        <div style="font-size:11px;color:var(--text-3)">${esc(p.gender)} · Gol. ${esc(p.blood_type || '-')}</div>
                    </td>
                    <td>
                        <span class="badge ${payBadge}">${esc(p.payment_status)}</span>
                        <div style="font-size:11px;color:var(--text-3);margin-top:3px">${esc(p.payment_channel || p.payment_gateway)}</div>
                        ${p.coupon_code ? `<div class="mono" style="font-size:10px;color:var(--text-3)">Kupon: ${esc(p.coupon_code)}</div>` : ''}
                    </td>
                    <td>
                        <div class="mono" style="font-size:12px">${esc(p.phone || '-')}</div>
                        <div style="font-size:11px;color:var(--text-3)">${esc(p.email || '-')}</div>
                        <div class="mono" style="font-size:11px;color:var(--text-3)">NIK: ${esc(p.id_card || '-')}</div>
                    </td>
                    <td>
                        <span class="badge ${pk.picked ? 'b-picked' : 'b-unpicked'}">${pk.picked ? 'Sudah Ambil' : 'Belum'}</span>
                        ${pk.picked ? `<div style="font-size:11px;color:var(--text-3);margin-top:3px">${esc(pk.at)} ${pk.by ? '· ' + esc(pk.by) : ''}</div>` : ''}
                        ${pk.local ? `<div style="font-size:10px;color:var(--amber)">Lokal (belum sync)</div>` : ''}
                    </td>
                    <td class="no-print">
                        <button type="button" class="btn btn-sm ${pk.picked ? '' : 'btn-accent'}" data-toggle-pickup="${p.id}" data-next="${pk.picked ? '0' : '1'}">
                            ${pk.picked ? 'Batalkan' : 'Tandai Ambil'}
                        </button>
                    </td>
                </tr>
            `;
        }).join('') || '<tr><td colspan="9" style="text-align:center;padding:28px;color:var(--text-3)">Tidak ada peserta yang cocok dengan filter.</td></tr>';

        document.getElementById('pagerInfo').textContent = `Menampilkan ${total === 0 ? 0 : start + 1}-${Math.min(start + perPage, total)} dari ${fmtNum(total)} peserta`;
        document.getElementById('pagerPage').textContent = `${currentPage} / ${totalPages}`;
        document.getElementById('btnPrevPage').disabled = currentPage <= 1;
        document.getElementById('btnNextPage').disabled = currentPage >= totalPages;
    }

    function renderAll() {
        renderSummaries();
        renderTable();
    }

    function playScanBeep(ok) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = ok ? 'sine' : 'sawtooth';
            osc.frequency.value = ok ? 880 : 260;
            gain.gain.value = 0.08;
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + (ok ? 0.13 : 0.24));
        } catch (e) {}
    }

    function normalizeQrCode(raw) {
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

    function handleQuickScan(forcedCode) {
        const input = document.getElementById('qrScanInput');
        const fb = document.getElementById('scanFeedback');
        const camRes = document.getElementById('reportCamLastResult');
        const raw = normalizeQrCode(forcedCode !== undefined ? forcedCode : input.value);
        if (!raw) return;

        let code = raw;
        const ticketMatch = raw.match(/ticket-(\d+)(?:-(\d+))?/i);
        let found = null;
        if (ticketMatch) {
            const pid = parseInt(ticketMatch[1], 10);
            found = (DATA.participants || []).find((p) => p.id === pid);
        }
        if (!found) {
            const low = code.toLowerCase();
            found = (DATA.participants || []).find((p) =>
                (p.bib_number && p.bib_number.toLowerCase() === low)
                || (p.display_bib && p.display_bib.toLowerCase() === low)
                || (p.public_ref && p.public_ref.toLowerCase() === low)
            );
        }

        const setMsg = (color, text) => {
            fb.style.color = color;
            fb.textContent = text;
            if (camRes) { camRes.style.color = color; camRes.textContent = text; }
        };

        if (!found) {
            setMsg('var(--danger)', `Tidak ditemukan: ${raw}`);
            playScanBeep(false);
            if (forcedCode === undefined) input.select();
            return;
        }

        if (!isPaidOrCod(found)) {
            setMsg('var(--amber)', `${found.name} berstatus ${found.payment_status.toUpperCase()} (belum lunas).`);
            playScanBeep(false);
            if (forcedCode === undefined) input.value = '';
            return;
        }

        const already = getPickupState(found).picked;
        if (already) {
            const st = getPickupState(found);
            setMsg('var(--amber)', `${found.name} (${found.display_bib}) SUDAH diambil ${st.at ? 'pada ' + st.at : ''} ${st.by ? 'oleh ' + st.by : ''}.`);
            playScanBeep(false);
        } else {
            setLocalPickup(found.id, true);
            setMsg('var(--green)', `Berhasil: ${found.name} · BIB ${found.display_bib} · Jersey ${found.jersey_size || '-'}`);
            playScanBeep(true);
        }
        if (forcedCode === undefined) {
            input.value = '';
            input.focus();
        }
    }

    // Dual-engine Camera QR Scanner (Native BarcodeDetector + Fast ROI jsQR fallback)
    let repCamStream = null;
    let repCamRaf = null;
    let repCamDetector = null;
    let repCamBusy = false;
    let repCamLastFrame = 0;
    let repCamLastCode = '';
    let repCamLastAt = 0;

    function stopReportCamera() {
        cancelAnimationFrame(repCamRaf);
        repCamRaf = null;
        repCamBusy = false;
        if (repCamStream) { repCamStream.getTracks().forEach((t) => t.stop()); repCamStream = null; }
        const video = document.getElementById('reportCamVideo');
        if (video) video.srcObject = null;
        document.getElementById('reportCamPanel').classList.add('hidden');
        document.getElementById('btnToggleCamera').textContent = 'Kamera QR: Off';
    }

    async function populateReportCameras(selectedId) {
        const sel = document.getElementById('reportCamDevice');
        if (!sel || !navigator.mediaDevices?.enumerateDevices) return;
        try {
            const devs = (await navigator.mediaDevices.enumerateDevices()).filter((d) => d.kind === 'videoinput');
            if (!devs.length) return;
            sel.innerHTML = devs.map((d, idx) => `<option value="${esc(d.deviceId)}" ${d.deviceId === selectedId ? 'selected' : ''}>${esc(d.label || ('Kamera ' + (idx + 1)))}</option>`).join('');
        } catch (e) {}
    }

    async function startReportCamera(deviceId) {
        const panel = document.getElementById('reportCamPanel');
        const errEl = document.getElementById('reportCamError');
        const stEl = document.getElementById('reportCamStatus');
        const video = document.getElementById('reportCamVideo');
        const canvas = document.getElementById('reportCamCanvas');

        panel.classList.remove('hidden');
        errEl.classList.add('hidden');
        document.getElementById('btnToggleCamera').textContent = 'Kamera QR: On';

        if (repCamStream) {
            cancelAnimationFrame(repCamRaf);
            repCamStream.getTracks().forEach((t) => t.stop());
            repCamStream = null;
        }

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            errEl.textContent = 'Browser memblokir akses kamera karena file dibuka lewat file:// atau HTTP biasa. Untuk scan pakai kamera HP/webcam, buka file HTML ini lewat HTTPS (misal https://ruanglari.com/static-exports/...) atau localhost. Scanner QR USB tetap bisa langsung dipakai di kolom input di atas.';
            errEl.classList.remove('hidden');
            stEl.textContent = 'Kamera diblokir (butuh HTTPS / localhost)';
            return;
        }

        if ('BarcodeDetector' in window && !repCamDetector) {
            try {
                const supported = typeof window.BarcodeDetector.getSupportedFormats === 'function'
                    ? await window.BarcodeDetector.getSupportedFormats()
                    : ['qr_code'];
                if (supported.includes('qr_code')) {
                    repCamDetector = new window.BarcodeDetector({ formats: ['qr_code'] });
                }
            } catch (e) { repCamDetector = null; }
        }

        try {
            const constraints = deviceId
                ? { video: { deviceId: { exact: deviceId }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false }
                : { video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } }, audio: false };
            repCamStream = await navigator.mediaDevices.getUserMedia(constraints);
            video.srcObject = repCamStream;
            await video.play();

            const activeTrack = repCamStream.getVideoTracks()[0];
            await populateReportCameras(activeTrack?.getSettings?.().deviceId || deviceId || '');

            const engine = repCamDetector
                ? 'Native Fast QR'
                : (typeof window.jsQR === 'function' ? 'Fast ROI jsQR' : 'Butuh browser Chrome/Edge atau internet untuk jsQR');
            stEl.textContent = `Kamera aktif (${engine}). Arahkan QR E-Ticket / BIB ke kotak kuning...`;

            const onDecoded = (val) => {
                const code = String(val || '').trim();
                const now = Date.now();
                if (code && (code !== repCamLastCode || now - repCamLastAt > 2500)) {
                    repCamLastCode = code;
                    repCamLastAt = now;
                    handleQuickScan(code);
                }
            };

            const loop = () => {
                if (!repCamStream) return;
                repCamRaf = requestAnimationFrame(loop);
                if (repCamBusy || video.readyState < 2) return;
                const vw = video.videoWidth, vh = video.videoHeight;
                if (!vw || !vh) return;

                const nowMs = performance.now();
                if (nowMs - repCamLastFrame < (repCamDetector ? 50 : 80)) return;
                repCamLastFrame = nowMs;

                if (repCamDetector) {
                    repCamBusy = true;
                    repCamDetector.detect(video).then((codes) => {
                        repCamBusy = false;
                        if (codes && codes.length && codes[0].rawValue) onDecoded(codes[0].rawValue);
                    }).catch(() => { repCamBusy = false; });
                    return;
                }

                if (typeof window.jsQR === 'function' && canvas) {
                    const roi = Math.round(Math.min(vw, vh) * 0.74);
                    const sx = Math.round((vw - roi) / 2);
                    const sy = Math.round((vh - roi) / 2);
                    const out = Math.min(480, roi);
                    if (canvas.width !== out || canvas.height !== out) { canvas.width = out; canvas.height = out; }
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                    if (!ctx) return;
                    ctx.drawImage(video, sx, sy, roi, roi, 0, 0, out, out);
                    const imgData = ctx.getImageData(0, 0, out, out);
                    const qr = window.jsQR(imgData.data, out, out, { inversionAttempts: 'dontInvert' });
                    if (qr && qr.data) onDecoded(qr.data);
                }
            };
            repCamRaf = requestAnimationFrame(loop);
        } catch (err) {
            errEl.textContent = 'Gagal membuka kamera: ' + (err.message || err);
            errEl.classList.remove('hidden');
            stEl.textContent = 'Kamera tidak tersedia';
        }
    }

    document.getElementById('btnToggleCamera').addEventListener('click', () => {
        if (repCamStream) stopReportCamera();
        else startReportCamera('');
    });
    document.getElementById('btnCloseCamera').addEventListener('click', stopReportCamera);
    document.getElementById('reportCamDevice').addEventListener('change', (e) => {
        if (repCamStream && e.target.value) startReportCamera(e.target.value);
    });

    function downloadFile(filename, content, mime) {
        const blob = new Blob([content], { type: mime });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
    }

    document.getElementById('participantsBody').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-toggle-pickup]');
        if (!btn) return;
        const pid = parseInt(btn.getAttribute('data-toggle-pickup'), 10);
        const next = btn.getAttribute('data-next') === '1';
        setLocalPickup(pid, next);
    });

    ['fSearch', 'fCategory', 'fStatus', 'fPickup', 'fJersey', 'fPerPage'].forEach((id) => {
        const el = document.getElementById(id);
        el.addEventListener(id === 'fSearch' ? 'input' : 'change', () => {
            currentPage = 1;
            renderTable();
        });
    });

    document.getElementById('btnPrevPage').addEventListener('click', () => { if (currentPage > 1) { currentPage--; renderTable(); } });
    document.getElementById('btnNextPage').addEventListener('click', () => { currentPage++; renderTable(); });
    document.getElementById('btnQuickScan').addEventListener('click', () => handleQuickScan());
    document.getElementById('qrScanInput').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); handleQuickScan(); }
    });

    document.getElementById('btnExportCsv').addEventListener('click', () => {
        const headers = ['No', 'BIB', 'Nama', 'Nama BIB', 'Kategori', 'Gender', 'Jersey', 'Gol Darah', 'Status Bayar', 'Email', 'HP', 'NIK', 'PIC', 'Status RPC', 'Waktu Pickup', 'Petugas'];
        const csvEsc = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
        const lines = [headers.map(csvEsc).join(',')];
        lastFiltered.forEach((p, idx) => {
            const pk = getPickupState(p);
            lines.push([
                idx + 1, p.display_bib, p.name, p.bib_name, p.category_name, p.gender,
                p.jersey_size, p.blood_type, p.payment_status, p.email, p.phone, p.id_card,
                p.pic_name, pk.picked ? 'Sudah Diambil' : 'Belum', pk.at, pk.by
            ].map(csvEsc).join(','));
        });
        downloadFile(`report-${DATA.event.slug || 'event'}.csv`, '\uFEFF' + lines.join('\r\n'), 'text/csv;charset=utf-8');
    });

    document.getElementById('btnExportPickupJson').addEventListener('click', () => {
        const payload = {
            event_id: DATA.event ? DATA.event.id : null,
            exported_at: new Date().toISOString(),
            changes: Object.values(localOverrides)
        };
        downloadFile(`pickup-log-${DATA.event.slug || 'event'}.json`, JSON.stringify(payload, null, 2), 'application/json');
    });

    document.getElementById('btnDownloadRawJson').addEventListener('click', () => {
        downloadFile(`report-data-${DATA.event.slug || 'event'}.json`, JSON.stringify(DATA, null, 2), 'application/json');
    });

    const themeBtn = document.getElementById('btnToggleTheme');
    themeBtn.addEventListener('click', () => {
        const isLight = document.body.classList.toggle('light');
        themeBtn.textContent = isLight ? 'Mode Gelap' : 'Mode Terang';
    });

    const reloadBtn = document.getElementById('btnReloadJson');
    if (reloadBtn && EXTERNAL_JSON) {
        reloadBtn.addEventListener('click', async () => {
            reloadBtn.disabled = true;
            reloadBtn.textContent = 'Memuat...';
            try {
                const r = await fetch(EXTERNAL_JSON + '?v=' + Date.now(), { cache: 'no-store' });
                if (!r.ok) throw new Error('HTTP ' + r.status);
                DATA = await r.json();
                document.getElementById('evGenerated').textContent = DATA.generated_label || DATA.generated_at || '-';
                populateFilterOptions();
                renderAll();
            } catch (err) {
                alert('Gagal memuat JSON eksternal (pastikan dibuka lewat HTTP/HTTPS dan file JSON berada di folder yang sama).');
            } finally {
                reloadBtn.disabled = false;
                reloadBtn.textContent = 'Muat Ulang JSON';
            }
        });
    }

    document.getElementById('btnSyncLive').addEventListener('click', () => runHybridSync(true));
    document.getElementById('btnToggleAutoSync').addEventListener('click', function () {
        autoSyncEnabled = !autoSyncEnabled;
        this.textContent = autoSyncEnabled ? 'Auto-Sync: On' : 'Auto-Sync: Off';
        if (autoSyncEnabled) runHybridSync(false);
        else clearTimeout(pullTimer);
    });
    window.addEventListener('online', () => {
        updateHybridBar('Koneksi kembali online — menyinkronkan data...');
        if (autoSyncEnabled) runHybridSync(false);
    });
    window.addEventListener('offline', () => {
        clearTimeout(pullTimer);
        updateHybridBar('Offline — tetap berjalan 100% lokal (antrean pickup otomatis tersimpan).');
    });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && autoSyncEnabled && navigator.onLine) {
            scheduleNextPull();
        } else {
            clearTimeout(pullTimer);
        }
    });

    populateFilterOptions();
    renderAll();
    if (DATA.live_sync && DATA.live_sync.snapshot_url && navigator.onLine) {
        setTimeout(() => runHybridSync(false), 1500);
    } else {
        updateHybridBar('Offline — berjalan 100% dari snapshot lokal.');
    }
})();
</script>
</body>
</html>
