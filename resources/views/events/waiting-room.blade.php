<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Ruang Tunggu Antrean — {{ $event->name }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #020617;
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            line-height: 1.5;
        }
        .card {
            width: 100%;
            max-width: 520px;
            background-color: #0f172a;
            border: 1px solid #1e293b;
            border-radius: 10px;
            padding: 28px;
        }
        .brand {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #ccff00;
            margin-bottom: 10px;
        }
        h1 {
            font-family: 'Inter Tight', 'Sora', -apple-system, BlinkMacSystemFont, sans-serif;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.15;
            color: #ffffff;
            margin-bottom: 8px;
        }
        .subtitle {
            font-size: 14px;
            color: #cbd5e1;
            margin-bottom: 22px;
        }
        .position-box {
            background-color: #020617;
            border: 1px solid #1e293b;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin-bottom: 18px;
        }
        .position-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            margin-bottom: 6px;
        }
        .position-number {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 46px;
            font-weight: 800;
            color: #ccff00;
            line-height: 1.05;
        }
        .position-meta {
            margin-top: 10px;
            font-size: 13px;
            color: #e2e8f0;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .stat-item {
            background-color: #020617;
            border: 1px solid #1e293b;
            border-radius: 8px;
            padding: 12px 14px;
        }
        .stat-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 4px;
        }
        .stat-value {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-variant-numeric: tabular-nums;
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
        }
        .progress-track {
            width: 100%;
            height: 6px;
            background-color: #1e293b;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 16px;
        }
        .progress-fill {
            height: 100%;
            width: 35%;
            background-color: #ccff00;
            border-radius: 3px;
            transition: width 0.4s ease;
        }
        .notice {
            background-color: #1e293b;
            border-radius: 6px;
            padding: 12px 14px;
            font-size: 13px;
            color: #e2e8f0;
            margin-bottom: 16px;
        }
        .footer-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            color: #94a3b8;
        }
        .status-text { color: #cbd5e1; }
        .btn-refresh {
            background-color: #1e293b;
            color: #ffffff;
            border: 1px solid #334155;
            border-radius: 6px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 150ms ease;
        }
        .btn-refresh:hover { background-color: #334155; }
        @media (max-width: 480px) {
            .card { padding: 20px; }
            .position-number { font-size: 38px; }
            .footer-row { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
    <main class="card" role="main" aria-live="polite">
        <div class="brand">RuangLari · Ruang Tunggu Pendaftaran</div>
        <h1>{{ $event->name }}</h1>
        <p class="subtitle">
            Antusiasme pendaftaran sedang tinggi. Anda berada di ruang tunggu agar proses pendaftaran tetap lancar dan stabil.
        </p>

        <div class="position-box">
            <div class="position-label">Posisi Antrean Anda</div>
            <div class="position-number" id="wrPosition">#{{ number_format($waitingState['position'] ?? 1) }}</div>
            <div class="position-meta" id="wrEta">
                Estimasi tunggu sekitar {{ $waitingState['estimated_minutes'] ?? 1 }} menit
            </div>
        </div>

        <div class="progress-track" aria-hidden="true">
            <div class="progress-fill" id="wrProgress"></div>
        </div>

        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-label">Sedang Mendaftar</div>
                <div class="stat-value" id="wrActive">{{ $waitingState['active_count'] ?? 0 }} / {{ $waitingState['max_active'] ?? 50 }}</div>
            </div>
            <div class="stat-item">
                <div class="stat-label">Total Dalam Antrean</div>
                <div class="stat-value" id="wrQueueSize">{{ number_format($waitingState['queue_size'] ?? 1) }}</div>
            </div>
        </div>

        <div class="notice">
            Halaman ini akan otomatis masuk ke formulir pendaftaran saat giliran Anda tiba. <strong>Jangan tutup tab ini</strong> agar nomor antrean tetap terjaga.
        </div>

        <div class="footer-row">
            <span class="status-text" id="wrStatus">Memeriksa antrean otomatis...</span>
            <button type="button" class="btn-refresh" id="wrManualCheck">Cek Sekarang</button>
        </div>
    </main>

    <script>
        (function() {
            const statusUrl = @json(route('api.events.waiting-room.status', $event->slug));
            const posEl = document.getElementById('wrPosition');
            const etaEl = document.getElementById('wrEta');
            const activeEl = document.getElementById('wrActive');
            const queueEl = document.getElementById('wrQueueSize');
            const statusEl = document.getElementById('wrStatus');
            const progressEl = document.getElementById('wrProgress');
            const manualBtn = document.getElementById('wrManualCheck');

            let initialPosition = Math.max(1, Number(@json((int) ($waitingState['position'] ?? 1))));
            let isChecking = false;
            let pollTimer = null;
            let consecutiveFailures = 0;
            let lastManualClickAt = 0;

            function updateProgress(pos) {
                if (!progressEl) return;
                if (pos > initialPosition) initialPosition = pos;
                const pct = initialPosition <= 1 ? 85 : Math.min(95, Math.max(15, Math.round(((initialPosition - pos + 1) / initialPosition) * 100)));
                progressEl.style.width = pct + '%';
            }

            function scheduleNextPoll(forceBackoff) {
                clearTimeout(pollTimer);
                if (document.visibilityState === 'hidden') return;
                // 15 - 22s jittered interval to keep server EP light; exponential backoff on overload
                let delay;
                if (forceBackoff || consecutiveFailures > 0) {
                    const step = Math.min(3, Math.max(1, consecutiveFailures));
                    delay = Math.min(60000, (18000 * step) + Math.floor(Math.random() * 8000));
                } else {
                    delay = 15000 + Math.floor(Math.random() * 7000);
                }
                pollTimer = setTimeout(checkStatus, delay);
            }

            async function checkStatus() {
                if (isChecking) return;
                if (document.visibilityState === 'hidden') return;
                isChecking = true;
                let hadOverload = false;
                if (statusEl) statusEl.textContent = 'Memeriksa giliran...';

                try {
                    const res = await fetch(statusUrl, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store'
                    });

                    if (res.status === 429 || res.status === 502 || res.status === 503 || res.status === 508) {
                        consecutiveFailures++;
                        hadOverload = true;
                        if (statusEl) statusEl.textContent = 'Server sedang sangat padat, mencoba ulang otomatis...';
                        return;
                    }

                    const data = await res.json().catch(() => null);

                    if (res.ok && data) {
                        consecutiveFailures = 0;
                        if (data.allowed) {
                            if (statusEl) statusEl.textContent = 'Giliran Anda tiba! Membuka formulir...';
                            if (progressEl) progressEl.style.width = '100%';
                            window.location.replace(window.location.href);
                            return;
                        }

                        const pos = Number(data.position || 1);
                        if (posEl) posEl.textContent = '#' + pos.toLocaleString('id-ID');
                        if (etaEl) etaEl.textContent = 'Estimasi tunggu sekitar ' + Number(data.estimated_minutes || 1) + ' menit';
                        if (activeEl) activeEl.textContent = (data.active_count ?? 0) + ' / ' + (data.max_active ?? 50);
                        if (queueEl) queueEl.textContent = Number(data.queue_size || pos).toLocaleString('id-ID');
                        updateProgress(pos);

                        const now = new Date();
                        const hh = String(now.getHours()).padStart(2, '0');
                        const mm = String(now.getMinutes()).padStart(2, '0');
                        const ss = String(now.getSeconds()).padStart(2, '0');
                        if (statusEl) statusEl.textContent = 'Terakhir dicek ' + hh + ':' + mm + ':' + ss + ' (otomatis tiap ~18 dtk)';
                    } else {
                        consecutiveFailures++;
                        hadOverload = true;
                        if (statusEl) statusEl.textContent = 'Antrean padat, mencoba ulang otomatis...';
                    }
                } catch (e) {
                    consecutiveFailures++;
                    hadOverload = true;
                    if (statusEl) statusEl.textContent = 'Koneksi lambat, mencoba ulang otomatis...';
                } finally {
                    isChecking = false;
                    scheduleNextPoll(hadOverload);
                }
            }

            updateProgress(initialPosition);
            if (manualBtn) {
                manualBtn.addEventListener('click', function() {
                    const nowMs = Date.now();
                    if (nowMs - lastManualClickAt < 5000) return;
                    lastManualClickAt = nowMs;
                    manualBtn.disabled = true;
                    setTimeout(function() { manualBtn.disabled = false; }, 5000);
                    clearTimeout(pollTimer);
                    checkStatus();
                });
            }
            document.addEventListener('visibilitychange', function() {
                if (document.visibilityState === 'visible') {
                    clearTimeout(pollTimer);
                    pollTimer = setTimeout(checkStatus, 1000 + Math.floor(Math.random() * 2500));
                } else {
                    clearTimeout(pollTimer);
                }
            });
            scheduleNextPoll(false);
        })();
    </script>
</body>
</html>
