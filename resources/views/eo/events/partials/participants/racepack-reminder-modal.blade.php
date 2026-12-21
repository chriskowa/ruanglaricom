<!-- Race Pack Email Reminder Modal -->
<div id="racepackReminderModal" class="fixed inset-0 z-50 hidden overflow-y-auto" style="z-index: 9999;" role="dialog" aria-modal="true" aria-labelledby="rprModalTitle">
    <div class="fixed inset-0 bg-slate-950/85" onclick="closeRacepackReminderModal()"></div>
    <div class="relative z-10 flex min-h-screen items-center justify-center p-3 sm:p-5">
        <div class="w-full max-w-6xl bg-slate-900 border border-slate-800 rounded-lg shadow-xl overflow-hidden flex flex-col max-h-[92vh]">
            <!-- Header -->
            <div class="px-5 py-4 bg-slate-950 border-b border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 id="rprModalTitle" class="text-lg font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                        Reminder Email Pengambilan Race Pack
                    </h3>
                    <p class="text-xs text-slate-300 mt-0.5">
                        Kirim info lokasi, tanggal, dan jam pengambilan race pack secara bertahap (maksimal 70 email/jam) dan pantau log pengiriman.
                    </p>
                </div>
                <div class="flex items-center gap-2 self-end sm:self-center">
                    <div class="inline-flex items-center p-1 rounded-md bg-slate-900 border border-slate-800">
                        <button type="button" id="rprTabBtnCompose" onclick="switchRprTab('compose')" class="px-3 py-1.5 rounded-md text-xs font-bold bg-slate-800 text-white transition">
                            Buat &amp; Kirim
                        </button>
                        <button type="button" id="rprTabBtnLogs" onclick="switchRprTab('logs')" class="px-3 py-1.5 rounded-md text-xs font-semibold text-slate-300 hover:text-white transition flex items-center gap-1.5">
                            <span>Log &amp; Progres</span>
                            <span id="rprLogsTabBadge" class="hidden px-1.5 py-0.5 rounded bg-lime-400 text-slate-950 text-[10px] font-mono font-bold">0</span>
                        </button>
                    </div>
                    <button type="button" onclick="closeRacepackReminderModal()" aria-label="Tutup modal reminder race pack" class="text-slate-300 hover:text-white p-1.5 rounded-md hover:bg-slate-800 transition">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>

            <!-- Body -->
            <div class="p-5 overflow-y-auto flex-1">
                <div id="rprFeedbackBanner" class="hidden mb-4 px-4 py-3 rounded-md text-xs font-medium leading-relaxed"></div>

                <!-- TAB 1: COMPOSE & SEND -->
                <div id="rprPanelCompose" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <!-- Left Column: Form & Rate Limit -->
                    <div class="lg:col-span-7 space-y-4">
                        <form id="rprForm" onsubmit="submitRacepackReminder(event)" class="space-y-4">
                            <!-- Target & Subject -->
                            <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 space-y-3.5">
                                <div class="text-xs font-semibold text-slate-200 uppercase tracking-wide">1. Target Penerima &amp; Subjek</div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label for="rprTargetScope" class="block text-xs font-medium text-slate-200 mb-1.5">Target Peserta (Paid/COD)</label>
                                        <select id="rprTargetScope" onchange="onRprTargetChange()" class="w-full bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white focus:outline-none focus:border-slate-600">
                                            <option value="unpicked_paid">Belum Ambil Race Pack (Paid)</option>
                                            <option value="all_paid">Semua Peserta Paid / COD</option>
                                            <option value="category">Kategori Lomba Tertentu</option>
                                            <option value="selected">Peserta Tercentang di Tabel</option>
                                        </select>
                                    </div>
                                    <div id="rprCategoryWrap" class="hidden">
                                        <label for="rprCategoryId" class="block text-xs font-medium text-slate-200 mb-1.5">Pilih Kategori</label>
                                        <select id="rprCategoryId" onchange="updateRprEstimate()" class="w-full bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white focus:outline-none focus:border-slate-600">
                                            <option value="">-- Pilih Kategori --</option>
                                            @foreach($event->categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div id="rprTargetCountBox" class="flex items-end">
                                        <div class="w-full bg-slate-900 border border-slate-800 rounded-md px-3 py-2 flex items-center justify-between text-xs">
                                            <span class="text-slate-300">Estimasi penerima</span>
                                            <span id="rprTargetCountVal" class="font-mono font-bold text-lime-300">-</span>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label for="rprSubject" class="block text-xs font-medium text-slate-200 mb-1.5">Subjek Email</label>
                                    <input type="text" id="rprSubject" required maxlength="180"
                                        value="Info Pengambilan Race Pack - {{ $event->name }} (BIB @{{bib}})"
                                        oninput="scheduleRprPreview()"
                                        class="w-full bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                                    <p class="text-[11px] text-slate-400 mt-1">Placeholder didukung: <code>@{{name}}</code>, <code>@{{bib}}</code>, <code>@{{category}}</code>, <code>@{{jersey_size}}</code></p>
                                </div>
                            </div>

                            <!-- Theme & Branding (Light / Dark / Branded + Header & Footer Image) -->
                            <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 space-y-3.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs font-semibold text-slate-200 uppercase tracking-wide">2. Gaya Template &amp; Gambar Banner</div>
                                    <span class="text-[11px] text-slate-400">JPG / PNG / WebP, maks 2MB</span>
                                </div>

                                <input type="hidden" id="rprEmailTheme" value="dark">
                                <input type="hidden" id="rprHeaderImageUrl" value="">
                                <input type="hidden" id="rprFooterImageUrl" value="">

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                    <div class="sm:col-span-8">
                                        <label class="block text-xs font-medium text-slate-200 mb-1.5">Pilih Tema Email</label>
                                        <div class="grid grid-cols-3 gap-2">
                                            <button type="button" data-rpr-theme="dark" onclick="setRprEmailTheme('dark')" class="rpr-theme-btn px-2.5 py-2 rounded-md text-xs font-bold bg-slate-800 text-lime-300 border border-lime-400/60 transition">
                                                Dark Athletic
                                            </button>
                                            <button type="button" data-rpr-theme="light" onclick="setRprEmailTheme('light')" class="rpr-theme-btn px-2.5 py-2 rounded-md text-xs font-semibold bg-slate-900 text-slate-300 border border-slate-800 hover:bg-slate-800 transition">
                                                Light Clean
                                            </button>
                                            <button type="button" data-rpr-theme="branded" onclick="setRprEmailTheme('branded')" class="rpr-theme-btn px-2.5 py-2 rounded-md text-xs font-semibold bg-slate-900 text-slate-300 border border-slate-800 hover:bg-slate-800 transition">
                                                Branded
                                            </button>
                                        </div>
                                    </div>
                                    <div class="sm:col-span-4">
                                        <label for="rprAccentColor" class="block text-xs font-medium text-slate-200 mb-1.5">Warna Aksen</label>
                                        <div class="flex items-center gap-2 bg-slate-900 border border-slate-800 rounded-md px-2.5 py-1.5">
                                            <input type="color" id="rprAccentColor" value="{{ preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($event->theme_color ?? '')) ? $event->theme_color : '#ccff00' }}" oninput="onRprAccentColorChange(this.value)" class="w-6 h-6 rounded border-0 bg-transparent cursor-pointer p-0">
                                            <span id="rprAccentColorHex" class="text-xs font-mono text-slate-200 uppercase">{{ preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($event->theme_color ?? '')) ? strtoupper($event->theme_color) : '#CCFF00' }}</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Header & Footer Image Uploaders -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                    <!-- Header Banner -->
                                    <div class="bg-slate-900 border border-slate-800 rounded-md p-3 space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <div>
                                                <div class="text-xs font-semibold text-white">Header Image</div>
                                                <div class="text-[11px] text-slate-400">Rekomendasi 1200x400 px (3:1)</div>
                                            </div>
                                            <button type="button" id="btnRprClearHeaderImg" onclick="clearRprBannerImage('header')" class="hidden text-[11px] font-semibold text-rose-300 hover:text-rose-200 transition">Hapus</button>
                                        </div>
                                        <div id="rprHeaderImgThumbWrap" class="hidden rounded overflow-hidden border border-slate-800 bg-slate-950">
                                            <img id="rprHeaderImgThumb" src="" alt="Preview Header" class="w-full h-20 object-cover">
                                        </div>
                                        <label class="block w-full text-center px-3 py-1.5 rounded-md bg-slate-950 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold cursor-pointer transition">
                                            <span id="rprHeaderUploadLabel">Upload Header Image</span>
                                            <input type="file" id="rprHeaderFileInput" accept="image/jpeg,image/png,image/webp" onchange="uploadRprBannerImage('header', this)" class="hidden">
                                        </label>
                                    </div>

                                    <!-- Footer / Sponsor Banner -->
                                    <div class="bg-slate-900 border border-slate-800 rounded-md p-3 space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <div>
                                                <div class="text-xs font-semibold text-white">Footer / Sponsor Image</div>
                                                <div class="text-[11px] text-slate-400">Rekomendasi 1200x300 px (4:1)</div>
                                            </div>
                                            <button type="button" id="btnRprClearFooterImg" onclick="clearRprBannerImage('footer')" class="hidden text-[11px] font-semibold text-rose-300 hover:text-rose-200 transition">Hapus</button>
                                        </div>
                                        <div id="rprFooterImgThumbWrap" class="hidden rounded overflow-hidden border border-slate-800 bg-slate-950">
                                            <img id="rprFooterImgThumb" src="" alt="Preview Footer" class="w-full h-20 object-cover">
                                        </div>
                                        <label class="block w-full text-center px-3 py-1.5 rounded-md bg-slate-950 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold cursor-pointer transition">
                                            <span id="rprFooterUploadLabel">Upload Footer Image</span>
                                            <input type="file" id="rprFooterFileInput" accept="image/jpeg,image/png,image/webp" onchange="uploadRprBannerImage('footer', this)" class="hidden">
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Schedule & Location -->
                            <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 space-y-3.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs font-semibold text-slate-200 uppercase tracking-wide">3. Jadwal &amp; Lokasi Race Pack</div>
                                    <span id="rprScheduleCountBadge" class="px-2 py-0.5 rounded bg-slate-800 text-lime-300 text-[11px] font-mono font-bold">1 Hari</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                                    <div class="sm:col-span-9">
                                        <label for="rprLocation" class="block text-xs font-medium text-slate-200 mb-1.5">Lokasi Utama Pengambilan Race Pack *</label>
                                        <input type="text" id="rprLocation" required maxlength="255"
                                            value="{{ $event->location_name ?? '' }}"
                                            placeholder="Contoh: Atrium Mall Olympic Garden, Jl. Kawi No. 24, Malang"
                                            oninput="scheduleRprPreview()"
                                            class="w-full bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label for="rprTimezone" class="block text-xs font-medium text-slate-200 mb-1.5">Zona Waktu</label>
                                        <select id="rprTimezone" onchange="scheduleRprPreview()" class="w-full bg-slate-900 border border-slate-800 rounded-md px-2.5 py-2 text-xs text-white focus:outline-none focus:border-slate-600">
                                            <option value="WIB" selected>WIB</option>
                                            <option value="WITA">WITA</option>
                                            <option value="WIT">WIT</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-12">
                                        <label for="rprMapsUrl" class="block text-xs font-medium text-slate-200 mb-1.5">Link Google Maps Utama (Opsional)</label>
                                        <input type="url" id="rprMapsUrl" maxlength="500"
                                            placeholder="https://maps.google.com/..."
                                            oninput="scheduleRprPreview()"
                                            class="w-full bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                                    </div>
                                </div>

                                <div class="pt-2 border-t border-slate-800 space-y-2.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <div class="text-xs font-semibold text-white">Daftar Hari &amp; Jam Pengambilan</div>
                                            <p class="text-[11px] text-slate-300 mt-0.5">Tambahkan lebih dari 1 hari bila pengambilan race pack berlangsung beberapa hari. Lokasi berbeda dapat diatur per hari.</p>
                                        </div>
                                        <button type="button" onclick="addRprScheduleRow()" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-lime-300 border border-slate-700 text-xs font-semibold shrink-0 transition">
                                            + Tambah Hari
                                        </button>
                                    </div>

                                    <div id="rprLegacyDateNote" class="hidden px-3 py-2 rounded-md bg-amber-950 border border-amber-800 text-amber-200 text-[11px] leading-relaxed"></div>

                                    <div id="rprSchedulesList" class="space-y-2.5"></div>
                                </div>
                            </div>

                            <!-- Template Content -->
                            <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 space-y-3.5">
                                <div class="text-xs font-semibold text-slate-200 uppercase tracking-wide">4. Isi Template Pesan</div>
                                <div>
                                    <label for="rprIntroText" class="block text-xs font-medium text-slate-200 mb-1.5">Pesan Pembuka</label>
                                    <textarea id="rprIntroText" rows="3" maxlength="2000" oninput="scheduleRprPreview()"
                                        class="w-full bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">Terima kasih telah mendaftar di {{ $event->name }}. Pengambilan Race Pack (BIB, jersey, dan perlengkapan lomba) sudah dijadwalkan. Mohon hadir sesuai lokasi dan waktu yang tertera di bawah ini.</textarea>
                                </div>
                                <div>
                                    <label for="rprRequirementsText" class="block text-xs font-medium text-slate-200 mb-1.5">Syarat &amp; Ketentuan Pengambilan</label>
                                    <textarea id="rprRequirementsText" rows="4" maxlength="2000" oninput="scheduleRprPreview()"
                                        class="w-full bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">1. Wajib menunjukkan e-ticket / QR code pendaftaran dari email.
2. Wajib membawa kartu identitas asli (KTP / SIM / Kartu Pelajar).
3. Pengambilan yang diwakilkan wajib membawa surat kuasa bertanda tangan dan fotokopi KTP peserta.
4. Race pack tidak dapat diambil di luar jadwal yang ditentukan.</textarea>
                                </div>
                            </div>

                            <!-- Throttled Rate Limit Control -->
                            <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs font-semibold text-slate-200 uppercase tracking-wide">5. Batas Pengiriman Bertahap (Anti-Beban Server)</div>
                                    <span id="rprRateMaxBadge" class="px-2 py-0.5 rounded bg-slate-800 text-amber-300 text-[10px] font-mono font-bold">MAKS 70 EMAIL / JAM</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                    <div>
                                        <label for="rprRateLimit" class="block text-xs font-medium text-slate-200 mb-1.5">Kecepatan Kirim (Email per Jam)</label>
                                        <div class="flex items-center gap-2">
                                            <input type="number" id="rprRateLimit" required min="1" max="300" value="50"
                                                oninput="onRprRateLimitInput()"
                                                class="w-24 bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-sm font-mono font-bold text-white focus:outline-none focus:border-slate-600">
                                            <span class="text-xs text-slate-300">email / jam</span>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 sm:justify-end">
                                        <button type="button" onclick="setRprRatePreset(30)" class="px-2.5 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-mono font-semibold transition">30/jam</button>
                                        <button type="button" onclick="setRprRatePreset(50)" class="px-2.5 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-lime-300 border border-slate-700 text-xs font-mono font-bold transition">50/jam</button>
                                        <button type="button" id="rprRateMaxPresetBtn" onclick="setRprRatePreset('max')" class="px-2.5 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-amber-300 border border-slate-800 text-xs font-mono font-semibold transition">70/jam (Maks)</button>
                                    </div>
                                </div>

                                <div id="rprEstimateBox" class="px-3 py-2.5 rounded-md bg-slate-900 border border-slate-800 text-xs text-slate-200 font-mono leading-relaxed">
                                    Interval: 1 email setiap 72 detik.
                                </div>
                            </div>

                            <!-- Test Email & Primary Action -->
                            <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-2 flex-1">
                                    <input type="email" id="rprTestEmail" value="{{ auth()->user()?->email ?? '' }}" placeholder="Email tujuan test..."
                                        class="flex-1 min-w-0 bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                                    <button type="button" id="btnRprSendTest" onclick="sendRacepackTestEmail()" class="px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold shrink-0 transition">
                                        Kirim Test
                                    </button>
                                </div>
                                <button type="submit" id="btnRprSubmit" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold shrink-0 transition">
                                    Jadwalkan &amp; Kirim Bertahap
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Right Column: Live Email Preview & Delivery Progress -->
                    <div class="lg:col-span-5 space-y-4">
                        <!-- Live Preview -->
                        <div class="bg-slate-950 border border-slate-800 rounded-lg overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-slate-800 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-semibold text-white">Preview Template Email</span>
                                        <span id="rprPreviewStatus" class="hidden px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-mono"></span>
                                    </div>
                                    <div id="rprPreviewSubject" class="text-[11px] text-slate-400 truncate max-w-[260px]">Subjek akan tampil di sini</div>
                                </div>
                                <button type="button" onclick="refreshRprPreview()" class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold transition shrink-0">
                                    Refresh
                                </button>
                            </div>
                            <div id="rprPreviewError" class="hidden px-3 py-2 bg-rose-950 border-b border-rose-800 text-rose-200 text-[11px] leading-relaxed"></div>
                            <div class="bg-slate-100">
                                <iframe id="rprPreviewFrame" title="Preview Email Race Pack" class="w-full h-[460px] border-0 bg-white"></iframe>
                            </div>
                        </div>

                        <!-- Campaign Progress & History -->
                        <div class="bg-slate-950 border border-slate-800 rounded-lg p-4">
                            <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-800">
                                <div class="text-xs font-semibold text-white">Antrean &amp; Riwayat Pengiriman</div>
                                <button type="button" onclick="loadRacepackReminderStatus()" class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-[11px] font-semibold transition">
                                    Cek Progres
                                </button>
                            </div>
                            <div id="rprCampaignsList" class="mt-3 space-y-2.5 max-h-[260px] overflow-y-auto text-xs">
                                <div class="text-slate-400 py-4 text-center">Memuat riwayat pengiriman...</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: DELIVERY LOGS & LIVE PROGRESS -->
                <div id="rprPanelLogs" class="hidden space-y-4">
                    <!-- Campaign Selector & Auto-Refresh Controls -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2 flex-1 min-w-0">
                            <label for="rprLogCampaignSelect" class="text-xs font-semibold text-slate-300 shrink-0">Pilih Pengiriman:</label>
                            <select id="rprLogCampaignSelect" onchange="onRprLogCampaignChange()" class="flex-1 min-w-0 bg-slate-900 border border-slate-800 rounded-md px-3 py-2 text-xs text-white focus:outline-none focus:border-slate-600">
                                <option value="">Belum ada pengiriman</option>
                            </select>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-300 cursor-pointer select-none px-2.5 py-1.5 rounded-md bg-slate-900 border border-slate-800">
                                <input type="checkbox" id="rprAutoRefreshToggle" checked onchange="syncRprAutoRefresh()" class="rounded border-slate-700 bg-slate-950 text-lime-400 focus:ring-0">
                                <span>Auto-refresh 15d</span>
                            </label>
                            <button type="button" onclick="loadRprDeliveries()" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 text-slate-200 border border-slate-800 text-xs font-semibold transition">
                                Refresh Log
                            </button>
                        </div>
                    </div>

                    <!-- Live Progress Summary Card -->
                    <div id="rprLogProgressCard" class="hidden bg-slate-950 border border-slate-800 rounded-lg p-4 space-y-3.5">
                        <div class="flex flex-col md:flex-row md:items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span id="rprLogStatusBadge" class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-lime-400 text-slate-950">Diproses</span>
                                    <span id="rprLogRateMeta" class="text-xs font-mono text-slate-300">Batas 50/jam</span>
                                    <span id="rprLogFinishMeta" class="text-xs text-slate-400"></span>
                                </div>
                                <div id="rprLogSubjectTitle" class="text-sm font-bold text-white mt-1.5 break-words"></div>
                            </div>
                            <div id="rprLogActions" class="flex flex-wrap items-center gap-2 shrink-0"></div>
                        </div>

                        <!-- Progress Bar -->
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="text-slate-300 font-medium">Progres Pengiriman</span>
                                <span id="rprLogProgressText" class="font-mono font-bold text-white">0 / 0 (0%)</span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-800 rounded-sm overflow-hidden">
                                <div id="rprLogProgressBar" class="h-full bg-lime-400 rounded-sm transition-all duration-300" style="width: 0%"></div>
                            </div>
                        </div>

                        <!-- 4 Compact Counters -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div class="bg-slate-900 border border-slate-800 rounded-md px-3 py-2">
                                <div class="text-[11px] text-slate-400">Terkirim</div>
                                <div id="rprLogCountSent" class="text-base font-mono font-bold text-lime-300 mt-0.5">0</div>
                            </div>
                            <div class="bg-slate-900 border border-slate-800 rounded-md px-3 py-2">
                                <div class="text-[11px] text-slate-400">Dalam Antrean</div>
                                <div id="rprLogCountQueued" class="text-base font-mono font-bold text-white mt-0.5">0</div>
                            </div>
                            <div class="bg-slate-900 border border-slate-800 rounded-md px-3 py-2">
                                <div class="text-[11px] text-slate-400">Gagal</div>
                                <div id="rprLogCountFailed" class="text-base font-mono font-bold text-rose-400 mt-0.5">0</div>
                            </div>
                            <div class="bg-slate-900 border border-slate-800 rounded-md px-3 py-2">
                                <div class="text-[11px] text-slate-400">Dilewati / Batal</div>
                                <div id="rprLogCountSkipped" class="text-base font-mono font-bold text-slate-300 mt-0.5">0</div>
                            </div>
                        </div>
                    </div>

                    <!-- Filter & Search Bar -->
                    <div id="rprLogFilterRow" class="hidden flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" data-rpr-status="all" onclick="setRprLogStatusFilter('all')" class="rpr-status-pill px-2.5 py-1.5 rounded-md text-xs font-bold bg-slate-800 text-white border border-slate-700 transition">Semua</button>
                            <button type="button" data-rpr-status="sent" onclick="setRprLogStatusFilter('sent')" class="rpr-status-pill px-2.5 py-1.5 rounded-md text-xs font-semibold bg-slate-950 text-slate-300 border border-slate-800 hover:bg-slate-800 transition">Terkirim</button>
                            <button type="button" data-rpr-status="queued_all" onclick="setRprLogStatusFilter('queued_all')" class="rpr-status-pill px-2.5 py-1.5 rounded-md text-xs font-semibold bg-slate-950 text-slate-300 border border-slate-800 hover:bg-slate-800 transition">Antrean</button>
                            <button type="button" data-rpr-status="failed" onclick="setRprLogStatusFilter('failed')" class="rpr-status-pill px-2.5 py-1.5 rounded-md text-xs font-semibold bg-slate-950 text-slate-300 border border-slate-800 hover:bg-slate-800 transition">Gagal</button>
                            <button type="button" data-rpr-status="skipped" onclick="setRprLogStatusFilter('skipped')" class="rpr-status-pill px-2.5 py-1.5 rounded-md text-xs font-semibold bg-slate-950 text-slate-300 border border-slate-800 hover:bg-slate-800 transition">Dilewati</button>
                        </div>
                        <div class="w-full sm:w-64">
                            <input type="search" id="rprLogSearchInput" oninput="scheduleRprLogSearch()" placeholder="Cari nama, email, atau BIB..."
                                class="w-full bg-slate-950 border border-slate-800 rounded-md px-3 py-1.5 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                        </div>
                    </div>

                    <!-- Delivery Recipient List Table -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-900 border-b border-slate-800 text-slate-300 uppercase text-[11px]">
                                        <th class="px-3.5 py-2.5 font-semibold">Peserta &amp; BIB</th>
                                        <th class="px-3.5 py-2.5 font-semibold">Email</th>
                                        <th class="px-3.5 py-2.5 font-semibold">Status</th>
                                        <th class="px-3.5 py-2.5 font-semibold">Jadwal Kirim</th>
                                        <th class="px-3.5 py-2.5 font-semibold">Waktu Terkirim</th>
                                        <th class="px-3.5 py-2.5 font-semibold">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody id="rprLogTableBody" class="divide-y divide-slate-800 text-slate-200">
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-slate-400">Pilih pengiriman di atas untuk melihat daftar log email peserta.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div id="rprLogPaginationBar" class="hidden px-4 py-2.5 bg-slate-900 border-t border-slate-800 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-300">
                            <span id="rprLogPageMeta" class="font-mono">Menampilkan 0 dari 0</span>
                            <div class="flex items-center gap-1.5">
                                <button type="button" id="rprLogPrevBtn" onclick="stepRprLogPage(-1)" class="px-2.5 py-1 rounded-md bg-slate-950 hover:bg-slate-800 text-slate-200 border border-slate-800 font-semibold disabled:opacity-40 transition">Sebelumnya</button>
                                <span id="rprLogPageNum" class="px-2 font-mono text-slate-300">1 / 1</span>
                                <button type="button" id="rprLogNextBtn" onclick="stepRprLogPage(1)" class="px-2.5 py-1 rounded-md bg-slate-950 hover:bg-slate-800 text-slate-200 border border-slate-800 font-semibold disabled:opacity-40 transition">Berikutnya</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const statusUrl = @json(route('eo.events.racepack-reminders.status', $event));
    const previewUrl = @json(route('eo.events.racepack-reminders.preview', $event));
    const uploadImageUrl = @json(route('eo.events.racepack-reminders.upload-image', $event));
    const testUrl = @json(route('eo.events.racepack-reminders.test', $event));
    const sendUrl = @json(route('eo.events.racepack-reminders.send', $event));
    const deliveriesUrlTemplate = @json(route('eo.events.racepack-reminders.deliveries', ['event' => $event, 'campaign' => '__CID__']));
    const toggleUrlTemplate = @json(route('eo.events.racepack-reminders.toggle', ['event' => $event, 'campaign' => '__CID__']));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

    let rprCounts = { all_paid: 0, unpicked_paid: 0 };
    let rprMaxPerHour = 70;
    let rprCampaignsCache = [];
    let rprActiveTab = 'compose';
    let rprSelectedLogCampaignId = null;
    let rprLogStatusFilter = 'all';
    let rprLogPage = 1;
    let rprLogLastPage = 1;
    let rprLogSearchTimer = null;
    let rprAutoRefreshTimer = null;
    let rprSelectedCampaignLiveStatus = null;
    let rprPreviewTimer = null;
    let rprPreviewReqId = 0;
    let rprHasLoadedSavedContent = false;
    const defaultRprDate = @json($event->start_at ? $event->start_at->copy()->subDay()->format('Y-m-d') : now()->format('Y-m-d'));
    let rprSchedules = [
        {
            label: 'Hari 1',
            date: defaultRprDate,
            date_text: '',
            time_start: '10:00',
            time_end: '18:00',
            location: '',
            maps_url: '',
            show_override: false,
        }
    ];
    let rprForceLoop = {
        running: false,
        stopRequested: false,
        campaignId: null,
        batchNum: 0,
        totalSent: 0,
        totalFailed: 0,
    };

    function getSelectedParticipantIds() {
        return Array.from(document.querySelectorAll('.participant-checkbox:checked'))
            .map(cb => Number(cb.value))
            .filter(id => id > 0);
    }

    function setRprBanner(msg, type) {
        const el = document.getElementById('rprFeedbackBanner');
        if (!el) return;
        if (!msg) {
            el.classList.add('hidden');
            el.textContent = '';
            return;
        }
        el.textContent = msg;
        if (type === 'error') {
            el.className = 'mb-4 px-4 py-3 rounded-md text-xs font-medium leading-relaxed bg-rose-950 border border-rose-800 text-rose-200';
        } else if (type === 'warning') {
            el.className = 'mb-4 px-4 py-3 rounded-md text-xs font-medium leading-relaxed bg-amber-950 border border-amber-800 text-amber-200';
        } else {
            el.className = 'mb-4 px-4 py-3 rounded-md text-xs font-medium leading-relaxed bg-slate-800 border border-lime-500/40 text-lime-300';
        }
        el.classList.remove('hidden');
    }

    function addDaysIso(isoDate, days) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(String(isoDate || ''))) return defaultRprDate;
        const parts = isoDate.split('-').map(Number);
        const d = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
        d.setUTCDate(d.getUTCDate() + days);
        const yyyy = d.getUTCFullYear();
        const mm = String(d.getUTCMonth() + 1).padStart(2, '0');
        const dd = String(d.getUTCDate()).padStart(2, '0');
        return `${yyyy}-${mm}-${dd}`;
    }

    function formatRprDateId(isoDate) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(String(isoDate || ''))) return '';
        const parts = isoDate.split('-').map(Number);
        const d = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
        try {
            return new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
                timeZone: 'UTC',
            }).format(d);
        } catch (e) {
            return isoDate;
        }
    }

    function buildLegacyDateSummary(rows) {
        if (!rows.length) return '';
        const firstText = rows[0].date ? formatRprDateId(rows[0].date) : (rows[0].date_text || '');
        if (rows.length === 1) return firstText;
        const last = rows[rows.length - 1];
        const lastText = last.date ? formatRprDateId(last.date) : (last.date_text || '');
        return `${firstText} s/d ${lastText} (${rows.length} hari)`;
    }

    function renderRprSchedules() {
        const listEl = document.getElementById('rprSchedulesList');
        const badgeEl = document.getElementById('rprScheduleCountBadge');
        if (badgeEl) {
            badgeEl.textContent = `${rprSchedules.length} Hari`;
        }
        if (!listEl) return;

        const canRemove = rprSchedules.length > 1;
        listEl.innerHTML = rprSchedules.map((row, idx) => {
            const readableDate = row.date ? formatRprDateId(row.date) : (row.date_text || '');
            const hasTimeIssue = row.time_start && row.time_end && row.time_end <= row.time_start;
            return `
                <div class="bg-slate-900 border border-slate-800 rounded-md p-3 space-y-2.5" data-rpr-schedule-idx="${idx}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0 flex-1">
                            <input type="text" maxlength="60"
                                value="${escapeHtmlRpr(row.label || ('Hari ' + (idx + 1)))}"
                                placeholder="Hari ${idx + 1}"
                                oninput="updateRprScheduleField(${idx}, 'label', this.value, true)"
                                class="w-28 sm:w-32 bg-slate-950 border border-slate-800 rounded-md px-2.5 py-1 text-xs font-semibold text-white focus:outline-none focus:border-slate-600">
                            <span id="rprSchedPreview-${idx}" class="text-[11px] text-slate-300 truncate">${escapeHtmlRpr(readableDate || 'Pilih tanggal')}</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" onclick="duplicateRprScheduleRow(${idx})" class="px-2 py-1 rounded-md bg-slate-950 hover:bg-slate-800 text-slate-200 border border-slate-800 text-[11px] font-semibold transition">
                                Duplikat
                            </button>
                            ${canRemove ? `<button type="button" onclick="removeRprScheduleRow(${idx})" class="px-2 py-1 rounded-md bg-slate-950 hover:bg-rose-950 text-rose-300 border border-slate-800 text-[11px] font-semibold transition">Hapus</button>` : ''}
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                        <div class="sm:col-span-6">
                            <label class="block text-[11px] font-medium text-slate-300 mb-1">Tanggal *</label>
                            <input type="date" required
                                value="${escapeHtmlRpr(row.date || '')}"
                                onchange="updateRprScheduleDate(${idx}, this.value)"
                                class="w-full bg-slate-950 border border-slate-800 rounded-md px-2.5 py-1.5 text-xs text-white font-mono focus:outline-none focus:border-slate-600">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-medium text-slate-300 mb-1">Jam Mulai *</label>
                            <input type="time" required
                                value="${escapeHtmlRpr(row.time_start || '')}"
                                onchange="updateRprScheduleField(${idx}, 'time_start', this.value, true); checkRprScheduleTime(${idx})"
                                class="w-full bg-slate-950 border border-slate-800 rounded-md px-2.5 py-1.5 text-xs text-white font-mono focus:outline-none focus:border-slate-600">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-medium text-slate-300 mb-1">Jam Selesai *</label>
                            <input type="time" required
                                value="${escapeHtmlRpr(row.time_end || '')}"
                                onchange="updateRprScheduleField(${idx}, 'time_end', this.value, true); checkRprScheduleTime(${idx})"
                                class="w-full bg-slate-950 border ${hasTimeIssue ? 'border-rose-700' : 'border-slate-800'} rounded-md px-2.5 py-1.5 text-xs text-white font-mono focus:outline-none focus:border-slate-600">
                        </div>
                    </div>

                    <div id="rprSchedTimeWarn-${idx}" class="${hasTimeIssue ? '' : 'hidden'} text-[11px] text-rose-300">
                        Jam selesai harus lebih besar dari jam mulai.
                    </div>

                    <div class="flex items-center justify-between">
                        <button type="button" onclick="toggleRprScheduleOverride(${idx})" class="text-[11px] font-semibold text-lime-300 hover:underline transition">
                            ${row.show_override ? 'Sembunyikan lokasi khusus' : 'Lokasi / Maps berbeda untuk hari ini?'}
                        </button>
                    </div>

                    <div class="${row.show_override ? '' : 'hidden'} grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-slate-800">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-300 mb-1">Lokasi Khusus (Opsional)</label>
                            <input type="text" maxlength="255"
                                value="${escapeHtmlRpr(row.location || '')}"
                                placeholder="Kosongkan jika sama dengan lokasi utama"
                                oninput="updateRprScheduleField(${idx}, 'location', this.value, true)"
                                class="w-full bg-slate-950 border border-slate-800 rounded-md px-2.5 py-1.5 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-300 mb-1">Link Google Maps Khusus (Opsional)</label>
                            <input type="url" maxlength="500"
                                value="${escapeHtmlRpr(row.maps_url || '')}"
                                placeholder="https://maps.google.com/..."
                                oninput="updateRprScheduleField(${idx}, 'maps_url', this.value, true)"
                                class="w-full bg-slate-950 border border-slate-800 rounded-md px-2.5 py-1.5 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-slate-600">
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    window.addRprScheduleRow = function () {
        if (rprSchedules.length >= 14) {
            setRprBanner('Maksimal 14 hari jadwal pengambilan race pack dalam satu reminder.', 'warning');
            return;
        }
        const prev = rprSchedules[rprSchedules.length - 1] || {
            date: defaultRprDate,
            time_start: '10:00',
            time_end: '18:00',
        };
        const nextNum = rprSchedules.length + 1;
        rprSchedules.push({
            label: `Hari ${nextNum}`,
            date: addDaysIso(prev.date || defaultRprDate, 1),
            date_text: '',
            time_start: prev.time_start || '10:00',
            time_end: prev.time_end || '18:00',
            location: '',
            maps_url: '',
            show_override: false,
        });
        renderRprSchedules();
        refreshRprPreview();
    };

    window.duplicateRprScheduleRow = function (idx) {
        if (rprSchedules.length >= 14) {
            setRprBanner('Maksimal 14 hari jadwal pengambilan race pack dalam satu reminder.', 'warning');
            return;
        }
        const src = rprSchedules[idx];
        if (!src) return;
        const copy = {
            label: `Hari ${rprSchedules.length + 1}`,
            date: addDaysIso(src.date || defaultRprDate, 1),
            date_text: '',
            time_start: src.time_start || '10:00',
            time_end: src.time_end || '18:00',
            location: src.location || '',
            maps_url: src.maps_url || '',
            show_override: !!(src.location || src.maps_url),
        };
        rprSchedules.splice(idx + 1, 0, copy);
        renderRprSchedules();
        refreshRprPreview();
    };

    window.removeRprScheduleRow = function (idx) {
        if (rprSchedules.length <= 1) return;
        rprSchedules.splice(idx, 1);
        renderRprSchedules();
        refreshRprPreview();
    };

    window.toggleRprScheduleOverride = function (idx) {
        if (!rprSchedules[idx]) return;
        rprSchedules[idx].show_override = !rprSchedules[idx].show_override;
        renderRprSchedules();
    };

    window.updateRprScheduleField = function (idx, field, value, triggerPreview) {
        if (!rprSchedules[idx]) return;
        rprSchedules[idx][field] = value;
        if (triggerPreview) scheduleRprPreview();
    };

    window.updateRprScheduleDate = function (idx, value) {
        if (!rprSchedules[idx]) return;
        rprSchedules[idx].date = value;
        rprSchedules[idx].date_text = value ? formatRprDateId(value) : '';
        const previewEl = document.getElementById(`rprSchedPreview-${idx}`);
        if (previewEl) {
            previewEl.textContent = rprSchedules[idx].date_text || 'Pilih tanggal';
        }
        refreshRprPreview();
    };

    window.checkRprScheduleTime = function (idx) {
        const row = rprSchedules[idx];
        if (!row) return;
        const invalid = row.time_start && row.time_end && row.time_end <= row.time_start;
        const warnEl = document.getElementById(`rprSchedTimeWarn-${idx}`);
        if (warnEl) warnEl.classList.toggle('hidden', !invalid);
    };

    function collectTemplatePayload() {
        const cleanedSchedules = rprSchedules.map((row, idx) => ({
            label: (row.label || '').trim() || `Hari ${idx + 1}`,
            date: (row.date || '').trim(),
            date_text: row.date ? formatRprDateId(row.date) : (row.date_text || '').trim(),
            time_start: (row.time_start || '').trim(),
            time_end: (row.time_end || '').trim(),
            location: (row.location || '').trim(),
            maps_url: (row.maps_url || '').trim(),
        }));
        const first = cleanedSchedules[0] || { time_start: '', time_end: '' };
        const last = cleanedSchedules[cleanedSchedules.length - 1] || first;

        return {
            subject: (document.getElementById('rprSubject')?.value || '').trim(),
            email_theme: document.getElementById('rprEmailTheme')?.value || 'dark',
            accent_color: document.getElementById('rprAccentColor')?.value || '#ccff00',
            header_image_url: (document.getElementById('rprHeaderImageUrl')?.value || '').trim(),
            footer_image_url: (document.getElementById('rprFooterImageUrl')?.value || '').trim(),
            racepack_location: (document.getElementById('rprLocation')?.value || '').trim(),
            racepack_date: buildLegacyDateSummary(cleanedSchedules),
            racepack_time_start: first.time_start || '',
            racepack_time_end: last.time_end || '',
            racepack_timezone: document.getElementById('rprTimezone')?.value || 'WIB',
            racepack_schedules: cleanedSchedules,
            maps_url: (document.getElementById('rprMapsUrl')?.value || '').trim(),
            intro_text: (document.getElementById('rprIntroText')?.value || '').trim(),
            requirements_text: (document.getElementById('rprRequirementsText')?.value || '').trim(),
        };
    }

    // Initialize default schedule row on script load
    renderRprSchedules();

    function applyRprBannerThumb(slot, url) {
        const isHeader = slot === 'header';
        const urlInp = document.getElementById(isHeader ? 'rprHeaderImageUrl' : 'rprFooterImageUrl');
        const thumbWrap = document.getElementById(isHeader ? 'rprHeaderImgThumbWrap' : 'rprFooterImgThumbWrap');
        const thumbImg = document.getElementById(isHeader ? 'rprHeaderImgThumb' : 'rprFooterImgThumb');
        const clearBtn = document.getElementById(isHeader ? 'btnRprClearHeaderImg' : 'btnRprClearFooterImg');
        const labelEl = document.getElementById(isHeader ? 'rprHeaderUploadLabel' : 'rprFooterUploadLabel');

        const cleanUrl = String(url || '').trim();
        if (urlInp) urlInp.value = cleanUrl;
        if (thumbImg) thumbImg.src = cleanUrl;
        if (thumbWrap) thumbWrap.classList.toggle('hidden', !cleanUrl);
        if (clearBtn) clearBtn.classList.toggle('hidden', !cleanUrl);
        if (labelEl) labelEl.textContent = cleanUrl ? (isHeader ? 'Ganti Header Image' : 'Ganti Footer Image') : (isHeader ? 'Upload Header Image' : 'Upload Footer Image');
    }

    function setRprEmailTheme(theme, skipPreview) {
        const valid = ['dark', 'light', 'branded'].includes(theme) ? theme : 'dark';
        const hidden = document.getElementById('rprEmailTheme');
        if (hidden) hidden.value = valid;

        document.querySelectorAll('.rpr-theme-btn').forEach((btn) => {
            const active = btn.getAttribute('data-rpr-theme') === valid;
            btn.className = active
                ? 'rpr-theme-btn px-2.5 py-2 rounded-md text-xs font-bold bg-slate-800 text-lime-300 border border-lime-400/60 transition'
                : 'rpr-theme-btn px-2.5 py-2 rounded-md text-xs font-semibold bg-slate-900 text-slate-300 border border-slate-800 hover:bg-slate-800 transition';
        });

        if (!skipPreview) {
            refreshRprPreview();
        }
    }
    window.setRprEmailTheme = setRprEmailTheme;

    window.onRprAccentColorChange = function (hex) {
        const lbl = document.getElementById('rprAccentColorHex');
        if (lbl) lbl.textContent = String(hex || '').toUpperCase();
        scheduleRprPreview();
    };

    window.uploadRprBannerImage = async function (slot, inputEl) {
        const file = inputEl && inputEl.files ? inputEl.files[0] : null;
        if (!file) return;

        if (file.size > 2 * 1024 * 1024) {
            setRprBanner('Ukuran gambar maksimal 2MB agar ringan dibuka di inbox peserta.', 'warning');
            inputEl.value = '';
            return;
        }

        const labelEl = document.getElementById(slot === 'header' ? 'rprHeaderUploadLabel' : 'rprFooterUploadLabel');
        if (labelEl) labelEl.textContent = 'Mengunggah...';
        setRprBanner('', '');

        try {
            const fd = new FormData();
            fd.append('slot', slot);
            fd.append('image', file);

            const res = await fetch(uploadImageUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: fd,
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal mengunggah gambar.');
                setRprBanner(msg, 'error');
                applyRprBannerThumb(slot, document.getElementById(slot === 'header' ? 'rprHeaderImageUrl' : 'rprFooterImageUrl')?.value || '');
                return;
            }

            applyRprBannerThumb(slot, data.url);
            setRprBanner(data.message || 'Gambar berhasil diunggah.', 'success');
            refreshRprPreview();
        } catch (e) {
            setRprBanner('Terjadi kesalahan jaringan saat mengunggah gambar.', 'error');
            applyRprBannerThumb(slot, document.getElementById(slot === 'header' ? 'rprHeaderImageUrl' : 'rprFooterImageUrl')?.value || '');
        } finally {
            inputEl.value = '';
        }
    };

    window.clearRprBannerImage = function (slot) {
        applyRprBannerThumb(slot, '');
        refreshRprPreview();
    };

    function clampRateLimit() {
        const inp = document.getElementById('rprRateLimit');
        if (!inp) return 50;
        let val = parseInt(inp.value, 10);
        if (isNaN(val) || val < 1) val = 1;
        if (val > rprMaxPerHour) {
            val = rprMaxPerHour;
            inp.value = String(rprMaxPerHour);
        }
        return val;
    }

    function applyRprMaxPerHourUi(maxVal) {
        const parsed = Math.max(1, parseInt(maxVal, 10) || 70);
        rprMaxPerHour = parsed;
        const inp = document.getElementById('rprRateLimit');
        if (inp) inp.max = String(parsed);
        const badge = document.getElementById('rprRateMaxBadge');
        if (badge) badge.textContent = `MAKS ${parsed} EMAIL / JAM`;
        const presetBtn = document.getElementById('rprRateMaxPresetBtn');
        if (presetBtn) presetBtn.textContent = `${parsed}/jam (Maks)`;
    }

    function updateRprEstimate() {
        const rate = clampRateLimit();
        const intervalSec = Math.ceil(3600 / rate);
        const scope = document.getElementById('rprTargetScope')?.value || 'unpicked_paid';
        const countEl = document.getElementById('rprTargetCountVal');
        const box = document.getElementById('rprEstimateBox');

        let count = null;
        if (scope === 'unpicked_paid') count = rprCounts.unpicked_paid;
        else if (scope === 'all_paid') count = rprCounts.all_paid;
        else if (scope === 'selected') count = getSelectedParticipantIds().length;

        if (countEl) {
            countEl.textContent = count !== null ? (count.toLocaleString('id-ID') + ' email') : 'Sesuai kategori';
        }

        if (box) {
            if (count !== null && count > 0) {
                const totalSec = Math.max(0, (count - 1) * intervalSec);
                const hrs = Math.floor(totalSec / 3600);
                const mins = Math.ceil((totalSec % 3600) / 60);
                const durText = hrs > 0 ? `${hrs} jam ${mins} menit` : `${Math.max(1, mins)} menit`;
                box.textContent = `Interval: 1 email setiap ${intervalSec} detik (${rate} email/jam) · Estimasi selesai untuk ${count.toLocaleString('id-ID')} penerima: ~${durText}.`;
            } else if (count === 0) {
                box.textContent = `Interval: 1 email setiap ${intervalSec} detik (${rate} email/jam) · Belum ada penerima yang cocok dengan target ini.`;
            } else {
                box.textContent = `Interval: 1 email setiap ${intervalSec} detik (${rate} email/jam, maks ${rprMaxPerHour}/jam).`;
            }
        }
    }

    function renderCampaignsList(campaigns) {
        const container = document.getElementById('rprCampaignsList');
        if (!container) return;
        const list = Array.isArray(campaigns) ? campaigns : [];
        if (!list.length) {
            container.innerHTML = '<div class="text-slate-400 py-4 text-center">Belum ada pengiriman reminder race pack untuk event ini.</div>';
            return;
        }

        container.innerHTML = list.map((c) => {
            const total = Math.max(1, Number(c.target_count || 0));
            const sent = Number(c.sent_count || 0);
            const pct = Math.min(100, Math.round((sent / total) * 100));

            let statusLabel = 'Diproses';
            let statusCls = 'bg-lime-400 text-slate-950';
            if (c.cancelled) {
                statusLabel = 'Dibatalkan';
                statusCls = 'bg-rose-900 text-rose-200';
            } else if (c.status === 'completed') {
                statusLabel = 'Selesai';
                statusCls = 'bg-slate-800 text-lime-300';
            } else if (c.status === 'paused') {
                statusLabel = 'Dijeda';
                statusCls = 'bg-amber-500 text-slate-950';
            } else if (c.status === 'failed') {
                statusLabel = 'Gagal';
                statusCls = 'bg-rose-900 text-rose-200';
            }

            const viewLogBtn = `<button type="button" onclick="openRprCampaignLog(${c.id})" class="px-2 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 text-[11px] font-semibold transition">Lihat Log</button>`;
            let actionsHtml = viewLogBtn;
            const remainingCount = (c.pending_count || 0) + (c.queued_count || 0);
            const isLoopingThis = rprForceLoop.running && Number(rprForceLoop.campaignId) === Number(c.id);
            if (isLoopingThis) {
                actionsHtml += `<button type="button" onclick="stopRprAutoBatch()" class="px-2 py-1 rounded-md bg-rose-600 hover:bg-rose-500 text-white text-[11px] font-bold transition">${rprForceLoop.stopRequested ? 'Menghentikan...' : 'Stop Auto-Batch'}</button>`;
            } else if (!c.cancelled && remainingCount > 0) {
                actionsHtml += `<button type="button" onclick="startRprAutoBatch(${c.id})" class="px-2 py-1 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-[11px] font-bold transition">Force Lanjutkan</button>`;
            }
            if (!isLoopingThis && !c.cancelled && c.status === 'processing' && remainingCount > 0) {
                actionsHtml += `
                    <button type="button" onclick="toggleRacepackCampaign(${c.id}, 'pause', this)" class="px-2 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-amber-300 border border-slate-700 text-[11px] font-semibold transition">Jeda</button>
                    <button type="button" onclick="toggleRacepackCampaign(${c.id}, 'cancel', this)" class="px-2 py-1 rounded-md bg-slate-800 hover:bg-rose-950 text-rose-300 border border-slate-700 text-[11px] font-semibold transition">Batalkan</button>
                `;
            } else if (!isLoopingThis && !c.cancelled && c.status === 'paused' && remainingCount > 0) {
                actionsHtml += `
                    <button type="button" onclick="toggleRacepackCampaign(${c.id}, 'resume', this)" class="px-2 py-1 rounded-md bg-slate-800 hover:bg-slate-700 text-lime-300 border border-slate-700 text-[11px] font-semibold transition">Lanjutkan</button>
                    <button type="button" onclick="toggleRacepackCampaign(${c.id}, 'cancel', this)" class="px-2 py-1 rounded-md bg-slate-800 hover:bg-rose-950 text-rose-300 border border-slate-700 text-[11px] font-semibold transition">Batalkan</button>
                `;
            }

            const safeSubj = String(c.subject || c.name || '').replace(/</g, '&lt;');

            return `
                <div class="p-3 rounded-md bg-slate-900 border border-slate-800 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-semibold text-white truncate" title="${safeSubj}">${safeSubj}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">${c.created_at} · Batas ${c.rate_limit_per_hour}/jam</div>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase shrink-0 ${statusCls}">${statusLabel}</span>
                    </div>
                    <div class="w-full h-1.5 bg-slate-800 rounded-sm overflow-hidden">
                        <div class="h-full bg-lime-400 rounded-sm transition-all" style="width:${pct}%"></div>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-mono text-slate-300">
                        <span>Terkirim: <strong class="text-white">${sent}/${c.target_count}</strong> · Antrean: ${c.pending_count + c.queued_count}${c.failed_count ? ' · Gagal: ' + c.failed_count : ''}</span>
                        <div class="flex items-center gap-1.5">${actionsHtml}</div>
                    </div>
                    ${c.estimated_finish_at && c.status === 'processing' ? `<div class="text-[11px] text-slate-400">Estimasi selesai: ${c.estimated_finish_at}</div>` : ''}
                </div>
            `;
        }).join('');
    }

    function escapeHtmlRpr(str) {
        return String(str === null || str === undefined ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function populateRprCampaignSelector(campaigns) {
        const sel = document.getElementById('rprLogCampaignSelect');
        const tabBadge = document.getElementById('rprLogsTabBadge');
        const list = Array.isArray(campaigns) ? campaigns : [];
        rprCampaignsCache = list;

        if (tabBadge) {
            if (list.length > 0) {
                tabBadge.textContent = String(list.length);
                tabBadge.classList.remove('hidden');
            } else {
                tabBadge.classList.add('hidden');
            }
        }

        if (!sel) return;
        if (!list.length) {
            sel.innerHTML = '<option value="">Belum ada pengiriman reminder race pack</option>';
            rprSelectedLogCampaignId = null;
            return;
        }

        const exists = list.some((c) => Number(c.id) === Number(rprSelectedLogCampaignId));
        if (!exists) {
            rprSelectedLogCampaignId = Number(list[0].id);
        }

        sel.innerHTML = list.map((c) => {
            const label = `${c.created_at} — ${c.subject} (${c.sent_count}/${c.target_count})`;
            const selectedAttr = Number(c.id) === Number(rprSelectedLogCampaignId) ? 'selected' : '';
            return `<option value="${c.id}" ${selectedAttr}>${escapeHtmlRpr(label)}</option>`;
        }).join('');
    }

    function stopRprAutoRefresh() {
        if (rprAutoRefreshTimer) {
            clearInterval(rprAutoRefreshTimer);
            rprAutoRefreshTimer = null;
        }
    }

    function syncRprAutoRefresh() {
        stopRprAutoRefresh();
        const modal = document.getElementById('racepackReminderModal');
        const toggle = document.getElementById('rprAutoRefreshToggle');
        const modalOpen = modal && !modal.classList.contains('hidden');
        if (!rprForceLoop.running && modalOpen && rprActiveTab === 'logs' && toggle && toggle.checked && rprSelectedLogCampaignId && rprSelectedCampaignLiveStatus === 'processing') {
            rprAutoRefreshTimer = setInterval(() => {
                loadRprDeliveries(true);
            }, 15000);
        }
    }

    function renderRprDeliveryBadge(status) {
        switch (status) {
            case 'sent':
                return '<span class="px-2 py-0.5 rounded bg-lime-950/60 text-lime-300 border border-lime-500/40 text-[10px] font-bold uppercase">Terkirim</span>';
            case 'queued':
                return '<span class="px-2 py-0.5 rounded bg-slate-800 text-amber-300 border border-amber-500/40 text-[10px] font-bold uppercase">Mengirim</span>';
            case 'pending':
                return '<span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 border border-slate-700 text-[10px] font-bold uppercase">Antrean</span>';
            case 'failed':
                return '<span class="px-2 py-0.5 rounded bg-rose-950 text-rose-300 border border-rose-800 text-[10px] font-bold uppercase">Gagal</span>';
            case 'skipped':
                return '<span class="px-2 py-0.5 rounded bg-slate-900 text-slate-400 border border-slate-800 text-[10px] font-bold uppercase">Dilewati</span>';
            default:
                return `<span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-bold uppercase">${escapeHtmlRpr(status)}</span>`;
        }
    }

    async function loadRprDeliveries(silent) {
        const tbody = document.getElementById('rprLogTableBody');
        const progressCard = document.getElementById('rprLogProgressCard');
        const filterRow = document.getElementById('rprLogFilterRow');
        const pagBar = document.getElementById('rprLogPaginationBar');

        if (!rprSelectedLogCampaignId) {
            if (progressCard) progressCard.classList.add('hidden');
            if (filterRow) filterRow.classList.add('hidden');
            if (pagBar) pagBar.classList.add('hidden');
            if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada pengiriman reminder race pack untuk ditampilkan.</td></tr>';
            rprSelectedCampaignLiveStatus = null;
            stopRprAutoRefresh();
            return;
        }

        if (!silent && tbody) {
            tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Memuat log pengiriman...</td></tr>';
        }

        const searchVal = (document.getElementById('rprLogSearchInput')?.value || '').trim();
        const params = new URLSearchParams({
            status: rprLogStatusFilter,
            page: String(rprLogPage),
            per_page: '25',
        });
        if (searchVal) params.set('search', searchVal);

        const url = deliveriesUrlTemplate.replace('__CID__', String(rprSelectedLogCampaignId)) + '?' + params.toString();

        try {
            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (!res.ok || !data.success) return;

            const c = data.campaign;
            const d = data.deliveries;
            rprSelectedCampaignLiveStatus = c.cancelled ? 'cancelled' : c.status;
            rprLogLastPage = Math.max(1, Number(d.last_page || 1));

            if (progressCard) progressCard.classList.remove('hidden');
            if (filterRow) filterRow.classList.remove('hidden');
            if (pagBar) pagBar.classList.remove('hidden');

            const badge = document.getElementById('rprLogStatusBadge');
            if (badge) {
                if (c.cancelled) {
                    badge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-900 text-rose-200';
                    badge.textContent = 'Dibatalkan';
                } else if (c.status === 'completed') {
                    badge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-slate-800 text-lime-300';
                    badge.textContent = 'Selesai';
                } else if (c.status === 'paused') {
                    badge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-500 text-slate-950';
                    badge.textContent = 'Dijeda';
                } else {
                    badge.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-lime-400 text-slate-950';
                    badge.textContent = 'Sedang Mengirim';
                }
            }

            const rateMeta = document.getElementById('rprLogRateMeta');
            if (rateMeta) rateMeta.textContent = `Batas ${c.rate_limit_per_hour} email/jam`;
            const finishMeta = document.getElementById('rprLogFinishMeta');
            if (finishMeta) finishMeta.textContent = (c.estimated_finish_at && c.status === 'processing') ? `Estimasi selesai: ${c.estimated_finish_at}` : `Dibuat: ${c.created_at}`;
            const subjTitle = document.getElementById('rprLogSubjectTitle');
            if (subjTitle) subjTitle.textContent = c.subject || c.name || '-';

            const progText = document.getElementById('rprLogProgressText');
            if (progText) progText.textContent = `${Number(c.sent_count).toLocaleString('id-ID')} / ${Number(c.target_count).toLocaleString('id-ID')} (${c.percent}%)`;
            const progBar = document.getElementById('rprLogProgressBar');
            if (progBar) progBar.style.width = `${c.percent}%`;

            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = Number(val || 0).toLocaleString('id-ID'); };
            setTxt('rprLogCountSent', c.sent_count);
            setTxt('rprLogCountQueued', (c.pending_count || 0) + (c.queued_count || 0));
            setTxt('rprLogCountFailed', c.failed_count);
            setTxt('rprLogCountSkipped', c.skipped_count);

            const actionsEl = document.getElementById('rprLogActions');
            if (actionsEl) {
                let btns = '';
                const remainingCount = (c.pending_count || 0) + (c.queued_count || 0);
                const isLoopingThis = rprForceLoop.running && Number(rprForceLoop.campaignId) === Number(c.id);
                if (isLoopingThis) {
                    btns += `<button type="button" onclick="stopRprAutoBatch()" class="px-3 py-1.5 rounded-md bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition">${rprForceLoop.stopRequested ? 'Menghentikan...' : 'Stop Auto-Batch'}</button>`;
                } else if (!c.cancelled && remainingCount > 0) {
                    btns += `<button type="button" onclick="startRprAutoBatch(${c.id})" class="px-2.5 py-1.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition">Force Lanjutkan (Auto-Batch)</button>`;
                }
                if (!isLoopingThis && !c.cancelled && c.status === 'processing' && remainingCount > 0) {
                    btns += `<button type="button" onclick="toggleRacepackCampaign(${c.id}, 'pause', this)" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-amber-300 border border-slate-700 text-xs font-semibold transition">Jeda</button>`;
                    btns += `<button type="button" onclick="toggleRacepackCampaign(${c.id}, 'cancel', this)" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-rose-950 text-rose-300 border border-slate-700 text-xs font-semibold transition">Batalkan</button>`;
                } else if (!isLoopingThis && !c.cancelled && c.status === 'paused' && remainingCount > 0) {
                    btns += `<button type="button" onclick="toggleRacepackCampaign(${c.id}, 'resume', this)" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-lime-300 border border-slate-700 text-xs font-semibold transition">Lanjutkan</button>`;
                    btns += `<button type="button" onclick="toggleRacepackCampaign(${c.id}, 'cancel', this)" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-rose-950 text-rose-300 border border-slate-700 text-xs font-semibold transition">Batalkan</button>`;
                }
                if (!isLoopingThis && (c.failed_count || 0) > 0) {
                    btns += `<button type="button" onclick="toggleRacepackCampaign(${c.id}, 'retry_failed', this)" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-lime-300 border border-lime-500/40 text-xs font-bold transition">Ulangi ${c.failed_count} Gagal</button>`;
                }
                actionsEl.innerHTML = btns;
            }

            const rows = Array.isArray(d.data) ? d.data : [];
            if (tbody) {
                if (!rows.length) {
                    tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Tidak ada data email yang cocok dengan filter ini.</td></tr>';
                } else {
                    tbody.innerHTML = rows.map((r) => `
                        <tr class="hover:bg-slate-900/70">
                            <td class="px-3.5 py-2.5">
                                <div class="font-semibold text-white">${escapeHtmlRpr(r.to_name)}</div>
                                <div class="text-[11px] font-mono text-slate-400 mt-0.5">BIB: ${escapeHtmlRpr(r.bib_number)} · ${escapeHtmlRpr(r.category_name)}</div>
                            </td>
                            <td class="px-3.5 py-2.5 font-mono text-slate-200 break-all">${escapeHtmlRpr(r.to_email)}</td>
                            <td class="px-3.5 py-2.5">${renderRprDeliveryBadge(r.status)}</td>
                            <td class="px-3.5 py-2.5 font-mono text-slate-300 whitespace-nowrap">${escapeHtmlRpr(r.scheduled_at)}</td>
                            <td class="px-3.5 py-2.5 font-mono text-slate-200 whitespace-nowrap">${escapeHtmlRpr(r.sent_at)}</td>
                            <td class="px-3.5 py-2.5 text-[11px] ${r.error_message ? 'text-rose-300' : 'text-slate-400'} max-w-[220px] break-words">
                                ${r.error_message ? escapeHtmlRpr(r.error_message) : (r.status === 'sent' ? 'Terkirim (' + (r.attempts || 1) + 'x)' : (r.status === 'pending' ? 'Menunggu jadwal' : '-'))}
                            </td>
                        </tr>
                    `).join('');
                }
            }

            const pageMeta = document.getElementById('rprLogPageMeta');
            if (pageMeta) pageMeta.textContent = `Menampilkan ${d.from || 0}-${d.to || 0} dari ${Number(d.total || 0).toLocaleString('id-ID')} penerima`;
            const pageNum = document.getElementById('rprLogPageNum');
            if (pageNum) pageNum.textContent = `${d.current_page} / ${rprLogLastPage}`;
            const prevBtn = document.getElementById('rprLogPrevBtn');
            const nextBtn = document.getElementById('rprLogNextBtn');
            if (prevBtn) prevBtn.disabled = Number(d.current_page) <= 1;
            if (nextBtn) nextBtn.disabled = Number(d.current_page) >= rprLogLastPage;

            syncRprAutoRefresh();
        } catch (e) {
            console.error(e);
        }
    }

    function switchRprTab(tab) {
        rprActiveTab = tab === 'logs' ? 'logs' : 'compose';
        const pCompose = document.getElementById('rprPanelCompose');
        const pLogs = document.getElementById('rprPanelLogs');
        const bCompose = document.getElementById('rprTabBtnCompose');
        const bLogs = document.getElementById('rprTabBtnLogs');

        if (pCompose) pCompose.classList.toggle('hidden', rprActiveTab !== 'compose');
        if (pLogs) pLogs.classList.toggle('hidden', rprActiveTab !== 'logs');

        if (bCompose && bLogs) {
            if (rprActiveTab === 'compose') {
                bCompose.className = 'px-3 py-1.5 rounded-md text-xs font-bold bg-slate-800 text-white transition';
                bLogs.className = 'px-3 py-1.5 rounded-md text-xs font-semibold text-slate-300 hover:text-white transition flex items-center gap-1.5';
            } else {
                bCompose.className = 'px-3 py-1.5 rounded-md text-xs font-semibold text-slate-300 hover:text-white transition';
                bLogs.className = 'px-3 py-1.5 rounded-md text-xs font-bold bg-slate-800 text-white transition flex items-center gap-1.5';
            }
        }

        if (rprActiveTab === 'logs') {
            loadRprDeliveries(false);
        } else {
            stopRprAutoRefresh();
        }
    }

    window.switchRprTab = switchRprTab;
    window.loadRprDeliveries = loadRprDeliveries;
    window.syncRprAutoRefresh = syncRprAutoRefresh;

    window.openRprCampaignLog = function (campaignId) {
        rprSelectedLogCampaignId = Number(campaignId);
        rprLogStatusFilter = 'all';
        rprLogPage = 1;
        const sel = document.getElementById('rprLogCampaignSelect');
        if (sel) sel.value = String(campaignId);
        setRprLogStatusFilter('all', true);
        switchRprTab('logs');
    };

    window.onRprLogCampaignChange = function () {
        const sel = document.getElementById('rprLogCampaignSelect');
        rprSelectedLogCampaignId = sel && sel.value ? Number(sel.value) : null;
        rprLogPage = 1;
        loadRprDeliveries(false);
    };

    function setRprLogStatusFilter(status, skipFetch) {
        rprLogStatusFilter = status || 'all';
        rprLogPage = 1;
        document.querySelectorAll('.rpr-status-pill').forEach((btn) => {
            const active = btn.getAttribute('data-rpr-status') === rprLogStatusFilter;
            btn.className = active
                ? 'rpr-status-pill px-2.5 py-1.5 rounded-md text-xs font-bold bg-slate-800 text-white border border-slate-700 transition'
                : 'rpr-status-pill px-2.5 py-1.5 rounded-md text-xs font-semibold bg-slate-950 text-slate-300 border border-slate-800 hover:bg-slate-800 transition';
        });
        if (!skipFetch) {
            loadRprDeliveries(false);
        }
    }
    window.setRprLogStatusFilter = setRprLogStatusFilter;

    window.scheduleRprLogSearch = function () {
        clearTimeout(rprLogSearchTimer);
        rprLogSearchTimer = setTimeout(() => {
            rprLogPage = 1;
            loadRprDeliveries(false);
        }, 350);
    };

    window.stepRprLogPage = function (delta) {
        const next = rprLogPage + delta;
        if (next < 1 || next > rprLogLastPage) return;
        rprLogPage = next;
        loadRprDeliveries(false);
    };

    async function loadRacepackReminderStatus() {
        try {
            const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (!res.ok || !data.success) return;

            rprCounts = data.counts || rprCounts;
            if (data.max_per_hour) {
                applyRprMaxPerHourUi(data.max_per_hour);
            }
            renderCampaignsList(data.campaigns || []);
            populateRprCampaignSelector(data.campaigns || []);

            if (rprActiveTab === 'logs') {
                loadRprDeliveries(true);
            }

            if (!rprHasLoadedSavedContent && Array.isArray(data.campaigns) && data.campaigns.length > 0) {
                const latest = data.campaigns[0];
                const c = latest.content || {};
                if (latest.subject) document.getElementById('rprSubject').value = latest.subject;
                if (c.email_theme) setRprEmailTheme(c.email_theme, true);
                if (c.accent_color) {
                    const accEl = document.getElementById('rprAccentColor');
                    const accLbl = document.getElementById('rprAccentColorHex');
                    if (accEl) accEl.value = c.accent_color;
                    if (accLbl) accLbl.textContent = String(c.accent_color).toUpperCase();
                }
                if (c.header_image_url) applyRprBannerThumb('header', c.header_image_url);
                if (c.footer_image_url) applyRprBannerThumb('footer', c.footer_image_url);
                if (c.racepack_location) document.getElementById('rprLocation').value = c.racepack_location;
                if (c.racepack_timezone) document.getElementById('rprTimezone').value = c.racepack_timezone;
                if (c.maps_url) document.getElementById('rprMapsUrl').value = c.maps_url;
                if (c.intro_text) document.getElementById('rprIntroText').value = c.intro_text;
                if (c.requirements_text) document.getElementById('rprRequirementsText').value = c.requirements_text;
                if (latest.rate_limit_per_hour) document.getElementById('rprRateLimit').value = String(Math.min(rprMaxPerHour, latest.rate_limit_per_hour));

                const legacyNote = document.getElementById('rprLegacyDateNote');
                if (Array.isArray(c.racepack_schedules) && c.racepack_schedules.length > 0) {
                    rprSchedules = c.racepack_schedules.map((row, idx) => ({
                        label: row.label || `Hari ${idx + 1}`,
                        date: row.date || '',
                        date_text: row.date_text || '',
                        time_start: row.time_start || '10:00',
                        time_end: row.time_end || '18:00',
                        location: row.location || '',
                        maps_url: row.maps_url || '',
                        show_override: !!(row.location || row.maps_url),
                    }));
                    if (legacyNote) legacyNote.classList.add('hidden');
                } else {
                    rprSchedules = [{
                        label: 'Hari 1',
                        date: defaultRprDate,
                        date_text: c.racepack_date || '',
                        time_start: c.racepack_time_start || '10:00',
                        time_end: c.racepack_time_end || '18:00',
                        location: '',
                        maps_url: '',
                        show_override: false,
                    }];
                    if (legacyNote && c.racepack_date) {
                        legacyNote.textContent = `Jadwal reminder sebelumnya (format teks lama): "${c.racepack_date}". Silakan pilih tanggal yang sesuai di bawah ini atau tambahkan hari baru.`;
                        legacyNote.classList.remove('hidden');
                    }
                }
                renderRprSchedules();
                rprHasLoadedSavedContent = true;
            }

            updateRprEstimate();
            refreshRprPreview();
        } catch (e) {
            console.error(e);
        }
    }

    function setRprPreviewState(statusText, statusCls, errorText) {
        const statusEl = document.getElementById('rprPreviewStatus');
        const errEl = document.getElementById('rprPreviewError');
        if (statusEl) {
            if (statusText) {
                statusEl.textContent = statusText;
                statusEl.className = statusCls || 'px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-mono';
            } else {
                statusEl.className = 'hidden';
            }
        }
        if (errEl) {
            if (errorText) {
                errEl.textContent = errorText;
                errEl.classList.remove('hidden');
            } else {
                errEl.textContent = '';
                errEl.classList.add('hidden');
            }
        }
    }

    async function refreshRprPreview() {
        clearTimeout(rprPreviewTimer);
        const payload = collectTemplatePayload();
        const schedules = Array.isArray(payload.racepack_schedules) ? payload.racepack_schedules : [];

        if (!payload.subject) {
            setRprPreviewState('Belum lengkap', 'px-1.5 py-0.5 rounded bg-amber-950 text-amber-200 text-[10px] font-mono', 'Subjek email belum diisi.');
            return;
        }
        if (!payload.racepack_location) {
            setRprPreviewState('Belum lengkap', 'px-1.5 py-0.5 rounded bg-amber-950 text-amber-200 text-[10px] font-mono', 'Lokasi utama pengambilan race pack belum diisi.');
            return;
        }
        if (schedules.length === 0) {
            setRprPreviewState('Belum lengkap', 'px-1.5 py-0.5 rounded bg-amber-950 text-amber-200 text-[10px] font-mono', 'Minimal harus ada 1 jadwal pengambilan.');
            return;
        }
        for (let i = 0; i < schedules.length; i++) {
            const s = schedules[i];
            const label = s.label || ('Hari ' + (i + 1));
            if (!s.date && !s.date_text) {
                setRprPreviewState('Perlu cek', 'px-1.5 py-0.5 rounded bg-amber-950 text-amber-200 text-[10px] font-mono', `Tanggal pada "${label}" belum dipilih.`);
                return;
            }
            if (!s.time_start || !s.time_end) {
                setRprPreviewState('Perlu cek', 'px-1.5 py-0.5 rounded bg-amber-950 text-amber-200 text-[10px] font-mono', `Jam mulai dan selesai pada "${label}" wajib diisi.`);
                return;
            }
            if (s.time_end <= s.time_start) {
                setRprPreviewState('Perlu cek', 'px-1.5 py-0.5 rounded bg-amber-950 text-amber-200 text-[10px] font-mono', `Jam selesai pada "${label}" harus lebih besar dari jam mulai.`);
                return;
            }
        }

        const reqId = ++rprPreviewReqId;
        setRprPreviewState('Memuat...', 'px-1.5 py-0.5 rounded bg-slate-800 text-slate-300 text-[10px] font-mono', '');

        try {
            const res = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (reqId !== rprPreviewReqId) return;

            if (!res.ok || !data.success) {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal memuat preview email.');
                setRprPreviewState('Gagal', 'px-1.5 py-0.5 rounded bg-rose-950 text-rose-200 text-[10px] font-mono', msg);
                return;
            }

            const subjEl = document.getElementById('rprPreviewSubject');
            const frame = document.getElementById('rprPreviewFrame');
            if (subjEl) subjEl.textContent = 'Subjek: ' + data.subject;
            if (frame) frame.srcdoc = data.html;
            setRprPreviewState(
                `${schedules.length} Jadwal`,
                'px-1.5 py-0.5 rounded bg-slate-800 text-lime-300 text-[10px] font-mono font-bold',
                ''
            );
        } catch (e) {
            if (reqId !== rprPreviewReqId) return;
            console.error(e);
            setRprPreviewState('Error', 'px-1.5 py-0.5 rounded bg-rose-950 text-rose-200 text-[10px] font-mono', 'Gagal menghubungi server saat memuat preview.');
        }
    }

    function scheduleRprPreview() {
        clearTimeout(rprPreviewTimer);
        rprPreviewTimer = setTimeout(refreshRprPreview, 500);
    }

    window.openRacepackReminderModal = function (defaultScope) {
        const modal = document.getElementById('racepackReminderModal');
        if (!modal) return;
        setRprBanner('', '');

        const scopeEl = document.getElementById('rprTargetScope');
        if (scopeEl && defaultScope) {
            scopeEl.value = defaultScope;
        } else if (scopeEl && getSelectedParticipantIds().length > 0 && defaultScope !== 'unpicked_paid') {
            scopeEl.value = 'selected';
        }
        onRprTargetChange();
        modal.classList.remove('hidden');
        loadRacepackReminderStatus();
    };

    window.closeRacepackReminderModal = function () {
        if (rprForceLoop.running) {
            rprForceLoop.stopRequested = true;
        }
        stopRprAutoRefresh();
        const modal = document.getElementById('racepackReminderModal');
        if (modal) modal.classList.add('hidden');
    };

    window.onRprTargetChange = function () {
        const scope = document.getElementById('rprTargetScope')?.value || 'unpicked_paid';
        const catWrap = document.getElementById('rprCategoryWrap');
        if (catWrap) catWrap.classList.toggle('hidden', scope !== 'category');
        updateRprEstimate();
    };

    window.onRprRateLimitInput = function () {
        updateRprEstimate();
    };

    window.setRprRatePreset = function (val) {
        const inp = document.getElementById('rprRateLimit');
        const target = val === 'max' ? rprMaxPerHour : (Number(val) || rprMaxPerHour);
        if (inp) inp.value = String(Math.max(1, Math.min(rprMaxPerHour, target)));
        updateRprEstimate();
    };

    window.scheduleRprPreview = scheduleRprPreview;
    window.refreshRprPreview = refreshRprPreview;
    window.loadRacepackReminderStatus = loadRacepackReminderStatus;
    window.updateRprEstimate = updateRprEstimate;

    window.sendRacepackTestEmail = async function () {
        const testEmail = (document.getElementById('rprTestEmail')?.value || '').trim();
        if (!testEmail) {
            setRprBanner('Masukkan alamat email tujuan untuk mengirim email test.', 'warning');
            return;
        }
        const btn = document.getElementById('btnRprSendTest');
        if (btn) { btn.disabled = true; btn.textContent = 'Mengirim...'; }
        setRprBanner('', '');

        try {
            const payload = Object.assign(collectTemplatePayload(), { test_email: testEmail });
            const res = await fetch(testUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal mengirim email test.');
                setRprBanner(msg, 'error');
                return;
            }
            setRprBanner(data.message, 'success');
        } catch (e) {
            setRprBanner('Terjadi kesalahan jaringan saat mengirim email test.', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Kirim Test'; }
        }
    };

    window.submitRacepackReminder = async function (e) {
        e.preventDefault();
        const scope = document.getElementById('rprTargetScope')?.value || 'unpicked_paid';
        const rate = clampRateLimit();
        const selectedIds = getSelectedParticipantIds();

        if (scope === 'selected' && selectedIds.length === 0) {
            setRprBanner('Belum ada peserta yang dicentang di tabel.', 'warning');
            return;
        }

        for (let i = 0; i < rprSchedules.length; i++) {
            const row = rprSchedules[i];
            if (!row.date && !row.date_text) {
                setRprBanner(`Tanggal pada jadwal "${row.label || 'Hari ' + (i + 1)}" wajib diisi.`, 'warning');
                return;
            }
            if (!row.time_start || !row.time_end) {
                setRprBanner(`Jam mulai dan selesai pada jadwal "${row.label || 'Hari ' + (i + 1)}" wajib diisi.`, 'warning');
                return;
            }
            if (row.time_end <= row.time_start) {
                setRprBanner(`Jam selesai pada jadwal "${row.label || 'Hari ' + (i + 1)}" harus lebih besar dari jam mulai.`, 'warning');
                return;
            }
        }

        if (!confirm(`Jadwalkan pengiriman email reminder race pack secara bertahap dengan batas ${rate} email/jam?`)) {
            return;
        }

        const btn = document.getElementById('btnRprSubmit');
        if (btn) { btn.disabled = true; btn.textContent = 'Menjadwalkan...'; }
        setRprBanner('', '');

        try {
            const payload = Object.assign(collectTemplatePayload(), {
                target_scope: scope,
                category_id: scope === 'category' ? (document.getElementById('rprCategoryId')?.value || null) : null,
                participant_ids: scope === 'selected' ? selectedIds : [],
                rate_limit_per_hour: rate,
            });

            const res = await fetch(sendUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal menjadwalkan email.');
                setRprBanner(msg, 'error');
                return;
            }

            setRprBanner(data.message, 'success');
            if (data.campaign_id) {
                rprSelectedLogCampaignId = Number(data.campaign_id);
            }
            await loadRacepackReminderStatus();
            if (data.campaign_id) {
                openRprCampaignLog(data.campaign_id);
            }
        } catch (err) {
            setRprBanner('Terjadi kesalahan jaringan saat menjadwalkan reminder.', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.textContent = 'Jadwalkan & Kirim Bertahap'; }
        }
    };

    window.stopRprAutoBatch = function () {
        if (!rprForceLoop.running) return;
        rprForceLoop.stopRequested = true;
        setRprBanner('Menghentikan Auto-Batch setelah batch yang sedang berjalan selesai...', 'warning');
        renderCampaignsList(rprCampaignsCache);
        const actionsEl = document.getElementById('rprLogActions');
        if (actionsEl) {
            const stopBtn = actionsEl.querySelector('button[onclick="stopRprAutoBatch()"]');
            if (stopBtn) {
                stopBtn.disabled = true;
                stopBtn.textContent = 'Menghentikan...';
            }
        }
    };

    window.startRprAutoBatch = async function (campaignId) {
        if (rprForceLoop.running) return;

        rprForceLoop = {
            running: true,
            stopRequested: false,
            campaignId: Number(campaignId),
            batchNum: 0,
            totalSent: 0,
            totalFailed: 0,
        };

        stopRprAutoRefresh();
        if (rprActiveTab !== 'logs' || Number(rprSelectedLogCampaignId) !== Number(campaignId)) {
            openRprCampaignLog(campaignId);
        } else {
            await loadRprDeliveries(true);
        }

        const url = toggleUrlTemplate.replace('__CID__', String(campaignId));
        let stopNotice = '';
        let stopType = 'success';

        try {
            while (!rprForceLoop.stopRequested) {
                rprForceLoop.batchNum += 1;
                setRprBanner(
                    `Auto-Batch #${rprForceLoop.batchNum} sedang mengirim 10 email... Total sesi ini: ${rprForceLoop.totalSent} terkirim${rprForceLoop.totalFailed ? ', ' + rprForceLoop.totalFailed + ' gagal' : ''}. Jangan tutup modal atau klik Stop Auto-Batch untuk berhenti.`,
                    'warning'
                );

                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ action: 'force_continue', batch_size: 10 }),
                });

                const data = await res.json();
                if (!res.ok || !data.success) {
                    stopNotice = data.message || 'Auto-Batch berhenti karena server mengembalikan error.';
                    stopType = 'error';
                    break;
                }

                rprForceLoop.totalSent += Number(data.sent_now || 0);
                rprForceLoop.totalFailed += Number(data.failed_now || 0);
                const remaining = Number(data.remaining || 0);

                await loadRacepackReminderStatus();
                await loadRprDeliveries(true);

                if (data.should_stop) {
                    stopNotice = data.stop_reason || data.message || 'Auto-Batch dihentikan otomatis.';
                    stopType = data.stop_reason ? 'error' : 'success';
                    break;
                }

                if (remaining <= 0) {
                    stopNotice = `Auto-Batch selesai! Total sesi ini: ${rprForceLoop.totalSent} email terkirim${rprForceLoop.totalFailed ? ', ' + rprForceLoop.totalFailed + ' gagal' : ''}. Seluruh antrean tuntas.`;
                    stopType = 'success';
                    break;
                }

                if (rprForceLoop.stopRequested) {
                    stopNotice = `Auto-Batch dihentikan manual. Total sesi ini: ${rprForceLoop.totalSent} email terkirim, sisa ${remaining} dalam antrean.`;
                    stopType = 'warning';
                    break;
                }

                setRprBanner(
                    `Batch #${rprForceLoop.batchNum} selesai (${rprForceLoop.totalSent} terkirim, sisa ${remaining}). Melanjutkan batch berikutnya...`,
                    'success'
                );
                await new Promise((resolve) => setTimeout(resolve, 1200));
            }

            if (!stopNotice && rprForceLoop.stopRequested) {
                stopNotice = `Auto-Batch dihentikan manual. Total sesi ini: ${rprForceLoop.totalSent} email terkirim.`;
                stopType = 'warning';
            }
        } catch (e) {
            stopNotice = `Auto-Batch terhenti karena gangguan jaringan (${e && e.message ? e.message : 'timeout'}). Total sesi ini: ${rprForceLoop.totalSent} terkirim. Klik Force Lanjutkan lagi untuk meneruskan sisa antrean.`;
            stopType = 'error';
        } finally {
            rprForceLoop.running = false;
            rprForceLoop.stopRequested = false;
            rprForceLoop.campaignId = null;

            if (stopNotice) {
                setRprBanner(stopNotice, stopType);
            }
            await loadRacepackReminderStatus();
            if (rprActiveTab === 'logs') {
                await loadRprDeliveries(true);
            }
            syncRprAutoRefresh();
        }
    };

    window.toggleRacepackCampaign = async function (campaignId, action, btnEl) {
        if (action === 'force_continue') {
            startRprAutoBatch(campaignId);
            return;
        }
        if (action === 'cancel' && !confirm('Batalkan seluruh sisa antrean email yang belum terkirim?')) {
            return;
        }
        const origText = btnEl ? btnEl.textContent : '';
        if (btnEl) {
            btnEl.disabled = true;
        }
        const url = toggleUrlTemplate.replace('__CID__', String(campaignId));
        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ action }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                setRprBanner(data.message || 'Gagal memperbarui status pengiriman.', 'error');
                return;
            }
            setRprBanner(data.message, 'success');
            await loadRacepackReminderStatus();
            if (rprActiveTab === 'logs') {
                await loadRprDeliveries(true);
            }
        } catch (e) {
            setRprBanner('Gagal menghubungi server.', 'error');
        } finally {
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = origText;
            }
        }
    };
})();
</script>
@endpush
