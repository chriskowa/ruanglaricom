<!-- E-Ticket Preview & Print Modal -->
<div id="participantEticketModal" class="fixed inset-0 z-[110] hidden flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm" onclick="closeEticketModal()">
    <div class="relative w-full max-w-2xl bg-slate-900 border border-slate-700 rounded-lg shadow-2xl overflow-hidden flex flex-col" onclick="event.stopPropagation()">
        <!-- Header -->
        <div class="px-5 py-3.5 border-b border-slate-800 bg-slate-950 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                    <span>E-Ticket Peserta</span>
                    <span id="eticketTemplateBadge" class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700"></span>
                </h3>
                <div class="text-xs text-slate-400 mt-0.5" id="eticketSubtitle"></div>
            </div>
            <button type="button" onclick="closeEticketModal()" class="w-7 h-7 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <!-- Content Canvas -->
        <div class="p-5 space-y-3">
            <div class="border border-slate-800 rounded-lg bg-slate-950 p-2 overflow-hidden flex items-center justify-center">
                <canvas id="participantEticketCanvas" width="900" height="450" class="w-full h-auto rounded shadow-inner"></canvas>
            </div>
            <div class="text-[11px] text-slate-400 flex flex-wrap items-center justify-between gap-2">
                <span>E-Ticket resmi dilengkapi QR Code scanner & nomor BIB untuk verifikasi Race Pack Collection.</span>
                <span class="font-mono text-slate-500">Resolusi: 900x450 px</span>
            </div>
        </div>

        <!-- Footer Actions -->
        <div class="px-5 py-3 border-t border-slate-800 bg-slate-950 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button type="button" id="btnEticketPrint" onclick="printEticketCanvas()" class="px-3.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold flex items-center gap-1.5 transition">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                    Cetak E-Ticket
                </button>
                <button type="button" id="btnEticketDownload" onclick="downloadEticketCanvas()" class="px-3.5 py-1.5 rounded-md bg-yellow-500 hover:bg-yellow-400 text-black text-xs font-bold flex items-center gap-1.5 transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    Unduh PNG
                </button>
            </div>
            <button type="button" onclick="closeEticketModal()" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium transition">
                Tutup
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // ========================================================
    // E-Ticket Preview, Canvas Generator, Print & Download
    // ========================================================
    var EVENT_ETICKET_META = {
        name: {!! json_encode($event->name) !!},
        date: {!! json_encode($event->start_at ? $event->start_at->format('d F Y, H:i') : ($event->date_description ?? 'TBA')) !!},
        location: {!! json_encode($event->location_name ?? 'Indonesia') !!},
        template: {!! json_encode($event->template ?: 'modern-dark') !!},
        themeColor: {!! json_encode($event->theme_color ?: '#eab308') !!},
        logo: {!! json_encode($event->logo_image ? asset('storage/' . $event->logo_image) : '') !!}
    };

    var eticketQrCache = {};
    var currentEticketParticipant = null;

    window.openEticketModalFromDetail = function () {
        if (!currentParticipantData) {
            alert('Data peserta tidak tersedia.');
            return;
        }
        window.openEticketModal(currentParticipantData);
    };

    window.openEticketModal = function (p) {
        if (!p) return;
        currentEticketParticipant = p;

        var modal = document.getElementById('participantEticketModal');
        var canvas = document.getElementById('participantEticketCanvas');
        var badge = document.getElementById('eticketTemplateBadge');
        var subtitle = document.getElementById('eticketSubtitle');

        if (badge) {
            badge.textContent = (EVENT_ETICKET_META.template || 'modern-dark').toUpperCase();
        }
        if (subtitle) {
            var bibStr = p.bib_number ? ('BIB: ' + p.bib_number) : 'BIB: BELUM DI-ASSIGN';
            subtitle.textContent = p.name + ' • ' + (p.category || '-') + ' • ' + bibStr;
        }

        if (modal) {
            modal.classList.remove('hidden');
        }

        if (canvas) {
            window.drawEticketOnCanvas(canvas, p);
        }
    };

    window.closeEticketModal = function () {
        var modal = document.getElementById('participantEticketModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    window.drawEticketOnCanvas = function (canvas, p) {
        if (!canvas) return;
        var ctx = canvas.getContext('2d');
        if (!ctx) return;

        var w = canvas.width || 900;
        var h = canvas.height || 450;
        ctx.clearRect(0, 0, w, h);

        var tpl = String(EVENT_ETICKET_META.template || 'modern-dark').toLowerCase();
        var isLight = ['light-clean', 'beach-theme', 'simple-minimal', 'quick-light'].indexOf(tpl) !== -1;
        var isGolden = (tpl === 'golden-run');
        var isBeach = (tpl === 'beach-theme');
        var isPaolo = (tpl === 'paolo-fest' || tpl === 'paolo-fest-dark');
        var themeColor = EVENT_ETICKET_META.themeColor || '#eab308';

        var cfg = {};
        if (isGolden) {
            cfg = {
                bg: '#0d0f14',
                topBar: '#f59e0b',
                border: '#78350f',
                divider: '#b45309',
                cardBg: '#171922',
                cardBorder: '#92400e',
                text: '#ffffff',
                subtext: '#d97706',
                accent: '#fbbf24',
                bibBg: '#f59e0b',
                bibText: '#000000',
                statusText: '#4ade80'
            };
        } else if (isBeach) {
            cfg = {
                bg: '#ffffff',
                topBar: '#0284c7',
                border: '#bae6fd',
                divider: '#38bdf8',
                cardBg: '#f0f9ff',
                cardBorder: '#e0f2fe',
                text: '#0f172a',
                subtext: '#0284c7',
                accent: '#0369a1',
                bibBg: '#0284c7',
                bibText: '#ffffff',
                statusText: '#059669'
            };
        } else if (isLight) {
            var primary = (themeColor && themeColor !== '#eab308') ? themeColor : '#2563eb';
            cfg = {
                bg: '#ffffff',
                topBar: primary,
                border: '#cbd5e1',
                divider: '#94a3b8',
                cardBg: '#f8fafc',
                cardBorder: '#e2e8f0',
                text: '#0f172a',
                subtext: '#64748b',
                accent: primary,
                bibBg: '#0f172a',
                bibText: '#ffffff',
                statusText: '#059669'
            };
        } else if (isPaolo) {
            cfg = {
                bg: '#090d14',
                topBar: '#facc15',
                border: '#1e293b',
                divider: '#334155',
                cardBg: '#111723',
                cardBorder: '#1e293b',
                text: '#ffffff',
                subtext: '#94a3b8',
                accent: '#facc15',
                bibBg: '#facc15',
                bibText: '#000000',
                statusText: '#4ade80'
            };
        } else {
            var accent = themeColor || '#eab308';
            cfg = {
                bg: '#080a0f',
                topBar: accent,
                border: '#1e293b',
                divider: '#334155',
                cardBg: '#101520',
                cardBorder: '#1e293b',
                text: '#ffffff',
                subtext: '#94a3b8',
                accent: accent,
                bibBg: accent,
                bibText: '#000000',
                statusText: '#4ade80'
            };
        }

        // Base canvas & header bar
        ctx.fillStyle = cfg.bg;
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = cfg.topBar;
        ctx.fillRect(0, 0, w, 20);

        // Outer border
        ctx.strokeStyle = cfg.border;
        ctx.lineWidth = 2;
        ctx.strokeRect(1, 1, w - 2, h - 2);

        // Perforated Dotted Separator Line
        var cutX = 555;
        ctx.strokeStyle = cfg.divider;
        ctx.setLineDash([8, 6]);
        ctx.beginPath();
        ctx.moveTo(cutX, 32);
        ctx.lineTo(cutX, h - 32);
        ctx.stroke();
        ctx.setLineDash([]);

        function drawFitted(text, x, y, maxWidth, font, color) {
            ctx.font = font;
            ctx.fillStyle = color;
            var s = String(text || '-');
            if (ctx.measureText(s).width <= maxWidth) {
                ctx.fillText(s, x, y);
                return;
            }
            var ell = '...';
            var i = s.length;
            while (i > 0 && ctx.measureText(s.substring(0, i) + ell).width > maxWidth) {
                i--;
            }
            ctx.fillText(s.substring(0, i) + ell, x, y);
        }

        function drawRounded(x, y, width, height, radius, fillColor, strokeColor) {
            ctx.beginPath();
            if (ctx.roundRect) {
                ctx.roundRect(x, y, width, height, radius);
            } else {
                ctx.rect(x, y, width, height);
            }
            if (fillColor) {
                ctx.fillStyle = fillColor;
                ctx.fill();
            }
            if (strokeColor) {
                ctx.strokeStyle = strokeColor;
                ctx.lineWidth = 1;
                ctx.stroke();
            }
        }

        // LEFT SECTION
        var leftX = 35;
        var leftWidth = cutX - leftX - 25; // ~495px

        ctx.fillStyle = cfg.accent;
        ctx.font = '800 11px sans-serif';
        ctx.fillText('OFFICIAL PARTICIPANT E-TICKET', leftX, 54);

        drawFitted(EVENT_ETICKET_META.name.toUpperCase(), leftX, 86, leftWidth, '800 24px "Inter Tight", "Sora", sans-serif', cfg.text);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('WAKTU & TANGGAL PELAKSANAAN', leftX, 122);
        drawFitted(EVENT_ETICKET_META.date, leftX, 142, leftWidth, '700 14px sans-serif', cfg.text);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('LOKASI VENUE', leftX, 172);
        drawFitted(EVENT_ETICKET_META.location, leftX, 192, leftWidth, '700 14px sans-serif', cfg.text);

        // Participant Box
        var boxY = 214;
        var boxH = 170;
        drawRounded(leftX, boxY, leftWidth, boxH, 8, cfg.cardBg, cfg.cardBorder);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('NAMA PESERTA', leftX + 18, boxY + 28);
        drawFitted(p.name, leftX + 18, boxY + 54, leftWidth - 36, '800 20px "Inter Tight", sans-serif', cfg.text);

        var col1X = leftX + 18;
        var col2X = leftX + Math.floor(leftWidth * 0.55);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('KATEGORI LOMBA', col1X, boxY + 92);
        drawFitted(p.category || '-', col1X, boxY + 116, leftWidth * 0.5 - 20, '800 16px sans-serif', cfg.accent);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('UKURAN JERSEY', col2X, boxY + 92);
        drawFitted(p.jersey_size || '-', col2X, boxY + 116, leftWidth * 0.4 - 20, '800 16px sans-serif', cfg.text);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('NO. REGISTRASI:', col1X, boxY + 150);
        drawFitted(p.public_ref || ('REG-' + p.id), col1X + 105, boxY + 150, leftWidth * 0.45, '700 13px "JetBrains Mono", monospace', cfg.text);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '500 11px sans-serif';
        ctx.fillText('Harap bawa e-ticket ini (cetak / smartphone) saat pengambilan Race Pack.', leftX, 422);

        // RIGHT SECTION (Stub)
        var stubX = cutX + 24; // ~579px
        var stubW = w - stubX - 26; // ~295px
        var stubCenterX = stubX + (stubW / 2);

        var statusLabel = (p.payment_status === 'paid' || p.payment_status === 'settlement' || p.isApproved) ? 'CONFIRMED' : String(p.payment_status || 'PENDING').toUpperCase();
        ctx.fillStyle = cfg.statusText;
        ctx.font = '800 15px sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText('• ' + statusLabel, stubX, 54);

        // BIB NUMBER HIGHLIGHT BADGE (Auto-fitted font to prevent cutoff)
        var bibBoxY = 66;
        var bibBoxH = 60;
        drawRounded(stubX, bibBoxY, stubW, bibBoxH, 6, cfg.bibBg, null);

        ctx.fillStyle = cfg.bibText;
        ctx.font = '700 9px sans-serif';
        ctx.fillText('NOMOR BIB (RACE PACK)', stubX + 14, bibBoxY + 18);

        var bibValue = p.bib_number ? String(p.bib_number).trim() : '';
        if (bibValue) {
            ctx.fillStyle = cfg.bibText;
            var maxBibWidth = stubW - 28;
            var bibFontSize = 24;
            ctx.font = '900 ' + bibFontSize + 'px "JetBrains Mono", monospace';
            while (bibFontSize > 10 && ctx.measureText(bibValue).width > maxBibWidth) {
                bibFontSize--;
                ctx.font = '900 ' + bibFontSize + 'px "JetBrains Mono", monospace';
            }
            ctx.fillText(bibValue, stubX + 14, bibBoxY + 47);
        } else {
            ctx.fillStyle = cfg.bibText;
            ctx.font = '800 13px sans-serif';
            ctx.fillText('BELUM DI-ASSIGN (TBD)', stubX + 14, bibBoxY + 45);
        }

        // QR Code Card Container
        var qrCardY = 138;
        var qrCardH = 245;
        drawRounded(stubX, qrCardY, stubW, qrCardH, 8, '#ffffff', '#e2e8f0');

        var qrSize = 138;
        var qrX = stubX + Math.floor((stubW - qrSize) / 2);
        var qrY = qrCardY + 14;

        // Exact same QR format as email: TICKET-{participant_id}-{transaction_id}
        var qrPayload = (p.id && p.transaction_id) 
            ? `TICKET-${p.id}-${p.transaction_id}` 
            : (p.id ? `TICKET-${p.id}-0` : `TICKET-${p.public_ref || '0'}`);
        var qrDrawn = false;

        if (typeof QRCode !== 'undefined') {
            try {
                var qrHolder = document.createElement('div');
                new QRCode(qrHolder, {
                    text: qrPayload,
                    width: qrSize,
                    height: qrSize,
                    correctLevel: QRCode.CorrectLevel.M
                });
                var qrCanvasEl = qrHolder.querySelector('canvas');
                if (qrCanvasEl) {
                    ctx.drawImage(qrCanvasEl, qrX, qrY, qrSize, qrSize);
                    qrDrawn = true;
                }
            } catch (err) {
                console.warn('Local QRCode generator error:', err);
            }
        }

        if (!qrDrawn) {
            var qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=3&data=${encodeURIComponent(qrPayload)}`;
            if (eticketQrCache[qrUrl] && eticketQrCache[qrUrl].complete) {
                try {
                    ctx.drawImage(eticketQrCache[qrUrl], qrX, qrY, qrSize, qrSize);
                } catch(e) {}
            } else {
                ctx.fillStyle = '#94a3b8';
                ctx.font = '600 11px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('MEMUAT QR CODE...', stubCenterX, qrY + 70);
                ctx.textAlign = 'left';

                var qrImg = new Image();
                qrImg.crossOrigin = 'anonymous';
                qrImg.onload = function () {
                    eticketQrCache[qrUrl] = qrImg;
                    if (currentEticketParticipant && currentEticketParticipant.id === p.id) {
                        window.drawEticketOnCanvas(canvas, p);
                    }
                };
                qrImg.onerror = function () {
                    ctx.fillStyle = '#64748b';
                    ctx.font = '700 10px monospace';
                    ctx.textAlign = 'center';
                    ctx.fillText('QR OFFLINE', stubCenterX, qrY + 70);
                    ctx.textAlign = 'left';
                };
                qrImg.src = qrUrl;
            }
        }

        ctx.fillStyle = '#0f172a';
        ctx.font = '700 11px "JetBrains Mono", monospace';
        ctx.textAlign = 'center';
        ctx.fillText(qrPayload, stubCenterX, qrY + qrSize + 22);

        ctx.fillStyle = '#64748b';
        ctx.font = '700 9px sans-serif';
        ctx.fillText('SCAN DI RACE PACK COLLECTION', stubCenterX, qrY + qrSize + 39);

        ctx.fillStyle = '#94a3b8';
        ctx.font = '600 9px "JetBrains Mono", monospace';
        ctx.fillText('ID: #' + p.id + ' • ' + (p.public_ref || '-'), stubCenterX, qrY + qrSize + 57);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '700 10px sans-serif';
        ctx.fillText('TICKET STUB • RUANGLARI', stubCenterX, 422);
        ctx.textAlign = 'left';
    };

    window.printEticketCanvas = function () {
        var canvas = document.getElementById('participantEticketCanvas');
        if (!canvas) return;
        var p = currentEticketParticipant || currentParticipantData || {};
        var pName = (p.name || 'Peserta').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        var pBib = p.bib_number ? ('BIB: ' + p.bib_number) : '';
        var dataUrl = canvas.toDataURL('image/png');

        var printHtml = `
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>E-Ticket - ${pName} ${pBib}</title>
                <style>
                    @page { size: landscape; margin: 10mm; }
                    body {
                        margin: 0;
                        padding: 20px;
                        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        justify-content: center;
                        background: #ffffff;
                    }
                    .ticket-img {
                        max-width: 100%;
                        width: 820px;
                        height: auto;
                        border: 1px solid #cbd5e1;
                        border-radius: 8px;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
                    }
                    .footer-note {
                        margin-top: 14px;
                        font-size: 11px;
                        color: #64748b;
                        text-align: center;
                    }
                </style>
            </head>
            <body>
                <img src="${dataUrl}" class="ticket-img" alt="E-Ticket" />
                <div class="footer-note">E-Ticket Resmi • Harap dibawa saat pengambilan Race Pack / Tiket</div>
            </body>
            </html>
        `;

        var printWin = window.open('', '_blank');
        if (printWin) {
            printWin.document.write(printHtml);
            printWin.document.write('<script>window.onload = function() { window.print(); window.onafterprint = function() { window.close(); }; };<\/script>');
            printWin.document.close();
        } else {
            var iframe = document.getElementById('eticketPrintIframe');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'eticketPrintIframe';
                iframe.style.position = 'fixed';
                iframe.style.right = '0';
                iframe.style.bottom = '0';
                iframe.style.width = '0';
                iframe.style.height = '0';
                iframe.style.border = '0';
                document.body.appendChild(iframe);
            }
            var doc = iframe.contentWindow.document;
            doc.open();
            doc.write(printHtml);
            doc.close();
            setTimeout(function() {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            }, 300);
        }
    };

    window.downloadEticketCanvas = function () {
        var canvas = document.getElementById('participantEticketCanvas');
        if (!canvas) return;
        var p = currentEticketParticipant || currentParticipantData || {};
        var nameSlug = String(p.name || 'peserta').toLowerCase().replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
        var bibSlug = String(p.bib_number || 'nobib').replace(/[^a-zA-Z0-9]/g, '');
        var filename = `eticket-${bibSlug}-${nameSlug}.png`;

        var link = document.createElement('a');
        link.download = filename;
        link.href = canvas.toDataURL('image/png');
        link.click();
    };

    window.openEticketModalById = function (id) {
        var rows = document.querySelectorAll('#participantsTableBody tr[data-json]');
        for (var i = 0; i < rows.length; i++) {
            try {
                var p = JSON.parse(rows[i].getAttribute('data-json'));
                if (p && String(p.id) === String(id)) {
                    window.openEticketModal(p);
                    return;
                }
            } catch(e) {}
        }
    };

</script>
@endpush
