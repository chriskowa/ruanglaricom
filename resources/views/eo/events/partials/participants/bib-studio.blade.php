<!-- Print BIB Modal -->
<div id="bibModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="bibModalTitle">
    <div class="fixed inset-0" style="background-color: rgba(2, 6, 23, 0.85);" onclick="closeBibModal()"></div>
    <div class="fixed inset-0 z-10 flex items-center justify-center p-3 sm:p-5 overflow-hidden">
        <div class="relative w-full max-w-6xl flex flex-col overflow-hidden rounded-lg bg-slate-950 border border-slate-800 text-left shadow-xl" style="width: min(94vw, 1320px); height: 90vh; max-height: 90vh;">
            <!-- Modal Header -->
            <div class="px-5 py-3 bg-slate-900 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 id="bibModalTitle" class="text-lg font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                        Desain &amp; Cetak BIB
                    </h3>
                    <span id="bibEligibleCountBadge" class="px-2.5 py-1 rounded bg-slate-800 border border-slate-700 text-slate-200 text-xs font-semibold font-mono">
                        Memuat peserta Paid &amp; Approved...
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <label class="flex items-center gap-2 text-xs text-slate-300">
                        <span class="hidden sm:inline">Filter Kategori Cetak:</span>
                        <select id="bibModalCategoryFilter" onchange="onBibModalCategoryChange()" class="bg-slate-950 border border-slate-700 rounded-md px-2.5 py-1.5 text-xs text-white focus:outline-none focus:border-yellow-500">
                            <option value="">Semua Kategori (Paid &amp; Approved)</option>
                            @foreach($event->categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <a href="{{ route('events.bib-check', $event->slug) }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 transition duration-150">
                        Layar BIB Check
                    </a>
                    <button type="button" onclick="closeBibModal()" aria-label="Tutup Desain dan Cetak BIB" class="w-9 h-9 inline-flex items-center justify-center rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition duration-150">
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>

            <!-- Modal Workspace -->
            <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 overflow-y-auto lg:overflow-hidden" style="min-width: 0;">
                <!-- Left Control Rail -->
                <div class="lg:col-span-4 lg:h-full lg:overflow-y-auto p-4 space-y-4 bg-slate-900 border-b lg:border-b-0 lg:border-r border-slate-800" style="min-width: 0;">
                    <!-- 1. Background & Preset -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 space-y-3">
                        <label for="bibBackgroundImage" class="block text-xs font-bold uppercase tracking-wider text-slate-200">1. Desain Background &amp; Preset</label>
                        <input type="file" id="bibBackgroundImage" accept="image/png, image/jpeg" class="w-full bg-slate-900 border border-slate-700 rounded-md p-2 text-xs text-slate-200 focus:outline-none focus:border-yellow-500">
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="saveBibPreset()" class="px-3 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-md text-xs font-semibold transition duration-150">
                                Simpan Desain
                            </button>
                            <button type="button" onclick="loadBibPreset()" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 rounded-md text-xs font-semibold transition duration-150">
                                Muat Desain
                            </button>
                        </div>
                        <button type="button" onclick="saveBibCheckSettings(this)" class="w-full px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 transition duration-150">
                            Simpan Desain ke Layar BIB Check
                        </button>
                    </div>

                    <!-- 2. Elemen Teks & QR -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-200">2. Elemen Teks &amp; QR</span>
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-300 cursor-pointer">
                                <input type="checkbox" id="bibPreviewData" checked onchange="toggleBibPreview()" class="rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Preview Data</span>
                            </label>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="addBibText('#')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Nomor BIB"># (BIB)</button>
                            <button type="button" onclick="addBibText('[N]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Nama Peserta / Nama di BIB">[N] (Nama)</button>
                            <button type="button" onclick="addBibText('[NB]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Nama di BIB (otomatis pakai Nama Peserta jika Nama BIB kosong)">[NB] (Nama BIB)</button>
                            <button type="button" onclick="addBibText('[C]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Kategori Lomba">[C] (Kategori)</button>
                            <button type="button" onclick="addBibText('[G]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Jenis Kelamin (M/F)">[G] (Gender)</button>
                            <button type="button" onclick="addBibText('[B]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Golongan Darah">[B] (Darah)</button>
                            <button type="button" onclick="addBibText('[E#]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="No Darurat">[E#] (No. Darurat)</button>
                            <button type="button" onclick="addBibText('[EN]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Nama Kontak Darurat">[EN] (Nama Darurat)</button>
                            <button type="button" onclick="addBibText('Emergency contact: [EN] - [E#]', 18)" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Emergency contact: [Nama] - [nomor darurat]">[EC] (Emergency Gabung)</button>
                            <button type="button" onclick="addBibText('[GR]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Kelompok Umur">[GR] (Group)</button>
                            <button type="button" onclick="addBibText('[KP]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Kode Kupon">[KP] (Kupon)</button>
                            <button type="button" onclick="addBibQr()" class="px-2.5 py-1.5 bg-yellow-500 text-slate-950 hover:bg-yellow-400 rounded-md text-xs font-bold transition duration-150" title="QR Code Nomor BIB">[qr] (QR BIB)</button>
                        </div>

                        <!-- Selected Element Inspector -->
                        <div id="bibTextSettings" class="hidden pt-3 border-t border-slate-800 space-y-3">
                            <span class="block text-xs font-bold text-yellow-400">Properti Elemen Terpilih</span>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Ukuran</label>
                                    <input type="number" id="bibFontSize" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Warna Teks</label>
                                    <input type="color" id="bibFontColor" class="w-full bg-slate-900 border border-slate-700 rounded-md p-0.5 h-[32px] cursor-pointer">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Posisi X</label>
                                    <input type="number" id="bibPosX" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Posisi Y</label>
                                    <input type="number" id="bibPosY" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Tengahkan Posisi di Kanvas</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" id="bibCenterHorizontal" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md py-1.5 px-2 text-xs text-white font-medium transition duration-150">
                                        Tengah Horizontal
                                    </button>
                                    <button type="button" id="bibCenterVertical" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md py-1.5 px-2 text-xs text-white font-medium transition duration-150">
                                        Tengah Vertikal
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Jenis Font</label>
                                <select id="bibFontFamily" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white">
                                    <option value="Helvetica">Helvetica / Arial</option>
                                    <option value="Times New Roman">Times New Roman</option>
                                    <option value="Courier">Courier</option>
                                    <option value="Montserrat">Montserrat</option>
                                    <option value="Montserrat ExtraBold">Montserrat ExtraBold</option>
                                    <option value="Anton">Anton (Bold)</option>
                                    <option value="Bebas Neue">Bebas Neue</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Perataan Anchor Teks</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" id="bibAlignLeft" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md p-1.5 text-xs text-white transition duration-150">Rata Kiri</button>
                                    <button type="button" id="bibAlignCenter" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md p-1.5 text-xs text-white transition duration-150">Rata Tengah</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" id="bibFontBold" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md p-1.5 text-xs text-white font-bold transition duration-150">B</button>
                                <button type="button" id="bibFontItalic" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md p-1.5 text-xs text-white italic transition duration-150">I</button>
                                <button type="button" onclick="deleteSelectedBibText()" class="bg-rose-950 hover:bg-rose-900 border border-rose-800 rounded-md p-1.5 text-xs text-rose-200 font-semibold transition duration-150">Hapus</button>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Format Nomor & Nama BIB -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 space-y-2.5">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-200">3. Format Nomor &amp; Nama</span>
                        <div>
                            <label class="text-xs text-slate-300 block mb-1">Potong Teks / X Karakter Terakhir</label>
                            <input type="text" id="bibTakeLast" value="4" placeholder="Misal: PAOLORUNFE-2026- atau 4" class="w-full bg-slate-900 border border-slate-700 rounded-md p-2 text-xs text-white disabled:opacity-50">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Prefix Baru</label>
                                <input type="text" id="bibPrefix" placeholder="Misal: 5" class="w-full bg-slate-900 border border-slate-700 rounded-md p-2 text-xs text-white font-mono disabled:opacity-50">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Maks Karakter (0 = Bebas)</label>
                                <input type="number" id="bibMaxNameLength" value="18" min="0" max="255" class="w-full bg-slate-900 border border-slate-700 rounded-md p-2 text-xs text-white font-mono disabled:opacity-50">
                            </div>
                        </div>
                        <div class="space-y-1.5 pt-0.5">
                            <label class="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                                <input type="checkbox" id="bibAutoFormatNumber" checked onchange="onBibNumberFormatModeChange()" class="rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Auto-potong &amp; tambah prefix nomor BIB</span>
                            </label>
                            <label class="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                                <input type="checkbox" id="bibAutoFormatName" onchange="onBibNameFormatModeChange()" class="rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Auto-singkat &amp; batasi karakter nama</span>
                            </label>
                        </div>
                        <p class="text-[11px] text-slate-400">Nonaktifkan untuk mencetak nomor/nama apa adanya. Edit sementara di preview selalu dicetak sesuai input tanpa mengubah database.</p>
                    </div>

                    <!-- 4. Mode Cetak Rentang Nomor (Range) -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 space-y-2.5">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-200">4. Cetak Rentang Nomor (Range)</span>
                        <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                            <input type="checkbox" id="bibCustomRangeMode" onchange="toggleCustomRangeMode()" class="rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                            <span>Aktifkan Mode Rentang Nomor (Range)</span>
                        </label>
                        <div id="bibCustomRangeFields" class="hidden space-y-2.5 pt-1">
                            <div>
                                <label for="bibCustomDataMode" class="text-xs text-slate-300 block mb-1">Sumber Data Rentang</label>
                                <select id="bibCustomDataMode" onchange="onCustomRangeSettingsChange()" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white focus:outline-none focus:border-yellow-500">
                                    <option value="with_data">Dengan Data Peserta (Database)</option>
                                    <option value="without_data">Tanpa Data Peserta (Nomor Urut Saja)</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="bibCustomFrom" class="text-xs text-slate-300 block mb-1">Mulai (From)</label>
                                    <input type="number" id="bibCustomFrom" min="0" placeholder="1" oninput="onCustomRangeSettingsChange()" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                                <div>
                                    <label for="bibCustomTo" class="text-xs text-slate-300 block mb-1">Sampai (To)</label>
                                    <input type="number" id="bibCustomTo" min="0" placeholder="430" oninput="onCustomRangeSettingsChange()" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                            </div>
                            <label id="bibCustomIncludeEmptyWrap" class="flex items-start gap-2 text-xs text-slate-300 cursor-pointer">
                                <input type="checkbox" id="bibCustomIncludeEmpty" onchange="onCustomRangeSettingsChange()" class="mt-0.5 rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Tetap cetak BIB kosong jika nomor di rentang belum ada peserta</span>
                            </label>
                            <p id="bibCustomRangeStatus" class="text-[11px] text-slate-300 leading-relaxed">Masukkan rentang nomor BIB untuk memfilter data peserta.</p>
                        </div>
                    </div>
                </div>

                <!-- Right Main Studio Workspace -->
                <div class="lg:col-span-8 lg:h-full lg:overflow-y-auto p-4 sm:p-5 space-y-4 bg-slate-950" style="min-width: 0;">
                    <!-- Imposition Percetakan (Directly Above BIB Preview) -->
                    <div class="bg-slate-900 border border-slate-800 rounded-lg p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-200">Imposition Percetakan</span>
                            <label id="bibImpCropMarksWrap" class="hidden items-center gap-2 text-xs text-slate-200 cursor-pointer">
                                <input type="checkbox" id="bibImpCropMarks" checked onchange="onBibImpositionChange()" class="rounded border-slate-700 bg-slate-950 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Sertakan Garis Potong (Crop Marks)</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Mode Imposition</label>
                                <select id="bibImpMode" onchange="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white focus:outline-none focus:border-yellow-500">
                                    <option value="single">1. Single (1 BIB / Halaman)</option>
                                    <option value="step-repeat">2. Step &amp; Repeat (Identik / Lembar)</option>
                                    <option value="vdp">3. VDP (Urut Kiri-Kanan per Lembar)</option>
                                    <option value="cut-stack">4. Cut &amp; Stack (Urut Tumpuk Potong)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Ukuran Kertas</label>
                                <select id="bibImpPaper" onchange="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white focus:outline-none focus:border-yellow-500">
                                    <option value="ORIGINAL" id="bibImpPaperOrigOpt">Ukuran Desain Asli</option>
                                    <option value="A3">A3 (420 &times; 297 mm)</option>
                                    <option value="A3+">A3+ (480 &times; 320 mm)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Orientasi Lembar</label>
                                <select id="bibImpOrientation" onchange="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white focus:outline-none focus:border-yellow-500">
                                    <option value="auto">Otomatis Optimal</option>
                                    <option value="L">Landscape</option>
                                    <option value="P">Portrait</option>
                                </select>
                            </div>
                        </div>

                        <div id="bibImpGridFields" class="hidden grid-cols-3 gap-3 pt-1">
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Baris</label>
                                <input type="number" id="bibImpRows" value="2" min="1" max="10" oninput="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Kolom</label>
                                <input type="number" id="bibImpCols" value="2" min="1" max="10" oninput="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Jarak Antar BIB (mm)</label>
                                <input type="number" id="bibImpGap" value="0" min="0" max="30" step="0.5" oninput="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                        </div>

                        <!-- Live Imposition Sheet Simulator -->
                        <div id="bibImpPreviewPanel" class="hidden pt-3 border-t border-slate-800 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p id="bibImpSummaryText" class="text-xs text-slate-200 font-mono">-</p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="text-xs text-slate-300 flex items-center gap-1.5">
                                        <span>Simulasi Total BIB:</span>
                                        <input type="number" id="bibImpSimTotal" value="{{ max(1, (int) ($participants->total() ?? 100)) }}" min="1" max="50000" oninput="onBibSimTotalInput()" class="w-20 bg-slate-950 border border-slate-700 rounded-md px-2 py-1 text-xs text-white font-mono">
                                    </label>
                                    <button type="button" onclick="generateBibPdf(this, false, true)" class="px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 rounded-md text-xs font-semibold transition duration-150">
                                        Test PDF Lembar #1
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <button type="button" onclick="stepImpPreviewSheet(-1)" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-white rounded-md text-xs font-semibold border border-slate-700">Lembar Sebelumnya</button>
                                <span id="bibImpSheetIndicator" class="text-xs font-mono font-bold text-yellow-400">Lembar 1 / 1</span>
                                <button type="button" onclick="stepImpPreviewSheet(1)" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-white rounded-md text-xs font-semibold border border-slate-700">Lembar Berikutnya</button>
                            </div>
                            <div id="bibImpSheetGrid" class="grid gap-2 bg-slate-950 border border-slate-800 rounded-md p-2.5"></div>
                        </div>
                    </div>

                    <!-- Navigation & Quick Participant Search -->
                    <div id="bibNormalNavControls" class="flex flex-wrap items-center justify-between gap-3 bg-slate-900 border border-slate-800 rounded-lg p-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button" onclick="prevBibParticipant()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white rounded-md text-xs font-semibold transition duration-150">Sebelumnya</button>
                            <span id="bibParticipantInfo" class="text-xs text-white font-semibold">Memuat peserta...</span>
                            <button type="button" onclick="nextBibParticipant()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white rounded-md text-xs font-semibold transition duration-150">Berikutnya</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" id="bibModalSearchInput" oninput="onBibModalQuickSearch(this.value)" placeholder="Cari nama / nomor BIB..." class="w-48 sm:w-56 bg-slate-950 border border-slate-700 rounded-md px-3 py-1.5 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-yellow-500">
                            <button type="button" onclick="generateBibPdf(this, true)" class="whitespace-nowrap px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-md text-xs font-bold transition duration-150">
                                Download Preview Satuan
                            </button>
                        </div>
                    </div>

                    <!-- Maximized BIB Canvas Preview -->
                    <div class="w-full max-w-full bg-slate-900 border border-slate-800 rounded-lg p-3 flex justify-center items-center overflow-x-auto relative" style="min-height: 420px; min-width: 0;" id="bibCanvasContainer">
                        <span id="bibCanvasPlaceholder" class="text-slate-400 text-sm absolute pointer-events-none z-0">Upload gambar background BIB di panel kiri terlebih dahulu</span>
                        <canvas id="bibCanvas" class="z-10"></canvas>
                    </div>

                    <!-- Temporary Print Override Form -->
                    <div id="bibTemporaryFormEditor" class="bg-slate-900 border border-slate-800 rounded-lg p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-2">
                            <div class="flex items-center gap-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-200">Edit Data Cetak Sementara (Tanpa Ubah Database)</h4>
                                <span id="bibOverrideActiveBadge" class="hidden px-2 py-0.5 rounded bg-amber-950 text-amber-300 text-[11px] font-semibold">Custom Preview Aktif</span>
                            </div>
                            <button type="button" onclick="resetActiveParticipantOverride()" class="text-xs text-rose-400 hover:text-rose-300 underline font-semibold">Reset ke Default</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 xl:grid-cols-5 gap-3">
                            <div class="sm:col-span-2">
                                <label class="text-xs text-slate-300 block mb-1">Nama di BIB</label>
                                <input type="text" id="bibEditName" oninput="onBibOverrideChange('name', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Nomor BIB</label>
                                <input type="text" id="bibEditBibNumber" oninput="onBibOverrideChange('bib_number', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Kategori</label>
                                <input type="text" id="bibEditCategory" oninput="onBibOverrideChange('category', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Gender (M/F)</label>
                                <input type="text" id="bibEditGender" oninput="onBibOverrideChange('gender', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Golongan Darah</label>
                                <input type="text" id="bibEditBloodType" oninput="onBibOverrideChange('blood_type', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Nama Kontak Darurat</label>
                                <input type="text" id="bibEditEmergencyName" oninput="onBibOverrideChange('emergency_contact_name', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">No. Kontak Darurat</label>
                                <input type="text" id="bibEditEmergencyPhone" oninput="onBibOverrideChange('emergency_contact_number', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Group / Umur</label>
                                <input type="text" id="bibEditAgeGroup" oninput="onBibOverrideChange('age_group', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Kode Kupon</label>
                                <input type="text" id="bibEditCouponCode" oninput="onBibOverrideChange('coupon_code', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-5 py-3.5 bg-slate-900 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <p class="text-xs text-slate-300">
                    Data otomatis difilter khusus peserta berstatus <strong class="text-white">Paid &amp; Approved</strong> (kecuali Mode Rentang Kustom aktif).
                </p>
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" onclick="closeBibModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white rounded-md text-xs sm:text-sm font-semibold transition duration-150">
                        Tutup
                    </button>
                    <button type="button" onclick="generateBibPdf(this, true)" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-md text-xs sm:text-sm font-semibold transition duration-150">
                        Download BIB Satuan
                    </button>
                    <button type="button" onclick="generateBibPdf(this)" class="px-5 py-2 bg-yellow-500 hover:bg-yellow-400 text-slate-950 rounded-md text-xs sm:text-sm font-bold transition duration-150">
                        Generate Semua BIB (PDF)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<!-- Fabric JS & QRCode for BIB Canvas -->
<script src="{{ asset('js/kalender-pelari/qrcode.min.js') }}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
<script>
    let bibCanvas = null;
    let bibImageBase64 = null;
    const eventId = {{ $event->id }};

    function refreshBibCanvasFonts(targetFamily = null) {
        if (!bibCanvas || typeof fabric === 'undefined') return;
        if (fabric.util && fabric.util.clearFabricFontCache) {
            fabric.util.clearFabricFontCache(targetFamily || undefined);
        }
        bibCanvas.getObjects('text').forEach(obj => {
            obj.set({ dirty: true });
            obj.initDimensions();
            obj.setCoords();
        });
        bibCanvas.requestRenderAll();
    }

    function preloadBibFonts() {
        if (!document.fonts || !document.fonts.load) return Promise.resolve();
        const specs = [
            '400 40px "Montserrat"',
            '700 40px "Montserrat"',
            '800 40px "Montserrat"',
            '400 40px "Anton"',
            '400 40px "Bebas Neue"'
        ];
        return Promise.all(specs.map(s => document.fonts.load(s).catch(() => null)))
            .then(() => refreshBibCanvasFonts());
    }

    window.currentParticipantsList = window.currentParticipantsList || [];
    window.bibOverrides = {};
    window.activeParticipantIndex = 0;

    function getBibOverridesStorageKey() {
        return `bib_overrides_event_${eventId}`;
    }

    function cloneBibOverrides(source) {
        if (!source || typeof source !== 'object' || Array.isArray(source)) {
            return {};
        }
        const cleaned = {};
        Object.entries(source).forEach(([participantId, fields]) => {
            if (fields && typeof fields === 'object' && !Array.isArray(fields) && Object.keys(fields).length > 0) {
                cleaned[String(participantId)] = { ...fields };
            }
        });
        return cleaned;
    }

    function saveBibOverridesToStorage() {
        try {
            const payload = cloneBibOverrides(window.bibOverrides);
            window.bibOverrides = payload;
            localStorage.setItem(getBibOverridesStorageKey(), JSON.stringify(payload));
        } catch (e) {
            console.warn('Gagal menyimpan override data cetak BIB ke penyimpanan lokal:', e);
        }
    }

    function loadBibOverridesFromStorage() {
        try {
            const raw = localStorage.getItem(getBibOverridesStorageKey());
            if (raw === null) return null;
            return cloneBibOverrides(JSON.parse(raw));
        } catch (e) {
            console.warn('Gagal membaca override data cetak BIB dari penyimpanan lokal:', e);
            return null;
        }
    }

    window.bibOverrides = loadBibOverridesFromStorage() || {};
    window.allEligibleParticipantsList = [];

    window.getBibCustomDataMode = function() {
        return document.getElementById('bibCustomDataMode')?.value || 'with_data';
    };

    window.isBibCustomRangeActive = function() {
        return Boolean(document.getElementById('bibCustomRangeMode')?.checked);
    };

    window.isBibCustomWithData = function() {
        return window.isBibCustomRangeActive() && window.getBibCustomDataMode() === 'with_data';
    };

    window.isBibCustomWithoutData = function() {
        return window.isBibCustomRangeActive() && window.getBibCustomDataMode() === 'without_data';
    };

    window.extractBibTrailingInt = function(val) {
        let clean = String(val || '').trim();
        if (!clean || clean === '-') return null;
        if (clean.includes('-')) {
            const parts = clean.split('-');
            clean = parts[parts.length - 1];
        }
        const m = clean.match(/(\d+)$/);
        return m ? parseInt(m[1], 10) : null;
    };

    window.matchBibParticipantInRange = function(p, fromNum, toNum) {
        const overrides = (window.bibOverrides && window.bibOverrides[p.id]) ? window.bibOverrides[p.id] : {};
        const hasOvBib = overrides.bib_number !== undefined;
        const rawBib = String(hasOvBib ? overrides.bib_number : (p.bib_number || '')).trim();
        if (!rawBib) return null;

        const rawNum = window.extractBibTrailingInt(rawBib);
        if (rawNum !== null && rawNum >= fromNum && rawNum <= toNum) {
            return rawNum;
        }

        const autoFormatNumber = document.getElementById('bibAutoFormatNumber')?.checked ?? true;
        if (!hasOvBib && autoFormatNumber) {
            const stripVal = (document.getElementById('bibTakeLast')?.value || '').trim();
            const prefixVal = document.getElementById('bibPrefix')?.value || '';
            const categoryQuota = parseInt(overrides.category_quota !== undefined ? overrides.category_quota : (p.category_quota || 0), 10) || 0;
            let dyn = rawBib;

            if (stripVal !== '' && !/^\d+$/.test(stripVal)) {
                dyn = dyn.replaceAll(stripVal, '');
            } else if (dyn.includes('-')) {
                const parts = dyn.split('-');
                dyn = parts[parts.length - 1];
            }
            if (categoryQuota > 0 && /^\d+$/.test(dyn)) {
                dyn = String(dyn).padStart(String(categoryQuota).length, '0');
            }
            if (stripVal !== '' && /^\d+$/.test(stripVal)) {
                const numChars = parseInt(stripVal, 10);
                if (numChars > 0) dyn = dyn.slice(-numChars);
            }
            if (prefixVal !== '') {
                dyn = prefixVal + dyn;
            }
            const fmtNum = window.extractBibTrailingInt(dyn);
            if (fmtNum !== null && fmtNum >= fromNum && fmtNum <= toNum) {
                return fmtNum;
            }
        }
        return null;
    };

    window.applyBibRangeFilter = function(targetParticipantId = null) {
        const baseList = Array.isArray(window.allEligibleParticipantsList) ? window.allEligibleParticipantsList : [];
        const statusEl = document.getElementById('bibCustomRangeStatus');

        if (!window.isBibCustomRangeActive()) {
            window.currentParticipantsList = baseList.slice();
            let targetIdx = 0;
            if (targetParticipantId) {
                const found = window.currentParticipantsList.findIndex(item => Number(item.id) === Number(targetParticipantId));
                if (found !== -1) targetIdx = found;
            }
            window.loadBibParticipant(targetIdx);
            window.syncBibSimTotalFromInputs();
            return;
        }

        const fromRaw = (document.getElementById('bibCustomFrom')?.value || '').trim();
        const toRaw = (document.getElementById('bibCustomTo')?.value || '').trim();
        const hasRange = fromRaw !== '' && toRaw !== '';
        const fromNum = hasRange ? parseInt(fromRaw, 10) : NaN;
        const toNum = hasRange ? parseInt(toRaw, 10) : NaN;
        const validRange = hasRange && !Number.isNaN(fromNum) && !Number.isNaN(toNum) && toNum >= fromNum;

        if (window.isBibCustomWithoutData()) {
            if (statusEl) {
                statusEl.className = 'text-[11px] text-slate-300 leading-relaxed';
                if (validRange) {
                    const count = (toNum - fromNum) + 1;
                    statusEl.textContent = count > 5000
                        ? `Rentang ${count} melebihi batas maksimal 5.000 BIB sekali cetak.`
                        : `Mencetak ${count} nomor urut (${fromNum}–${toNum}) tanpa data peserta.`;
                } else {
                    statusEl.textContent = 'Mencetak urutan angka tanpa data peserta (maks. 5.000 BIB).';
                }
            }
            toggleBibPreview();
            window.syncBibSimTotalFromInputs();
            return;
        }

        // Mode: Rentang Nomor Dengan Data Peserta (Database)
        if (!validRange) {
            window.currentParticipantsList = baseList.slice();
            if (statusEl) {
                statusEl.className = 'text-[11px] text-slate-300 leading-relaxed';
                if (hasRange && toNum < fromNum) {
                    statusEl.className = 'text-[11px] text-amber-300 leading-relaxed';
                    statusEl.textContent = 'Nomor "Sampai (To)" harus lebih besar atau sama dengan "Mulai (From)".';
                } else {
                    const sampleBibs = baseList.slice(0, 3).map(item => item.bib_number).filter(Boolean).join(', ');
                    statusEl.textContent = sampleBibs
                        ? `Isi Mulai & Sampai untuk memfilter peserta (contoh BIB: ${sampleBibs}).`
                        : 'Isi Mulai & Sampai untuk memfilter peserta berdasarkan nomor BIB.';
                }
            }
            window.loadBibParticipant(0);
            window.syncBibSimTotalFromInputs();
            return;
        }

        const includeEmpty = Boolean(document.getElementById('bibCustomIncludeEmpty')?.checked);
        const matched = [];
        baseList.forEach(p => {
            const num = window.matchBibParticipantInRange(p, fromNum, toNum);
            if (num !== null) {
                matched.push({ num, participant: p });
            }
        });
        matched.sort((a, b) => (a.num !== b.num ? a.num - b.num : Number(a.participant.id) - Number(b.participant.id)));

        let resultList = [];
        if (includeEmpty && (toNum - fromNum) <= 5000) {
            const byNum = new Map();
            matched.forEach(item => {
                if (!byNum.has(item.num)) byNum.set(item.num, []);
                byNum.get(item.num).push(item.participant);
            });
            const padLen = String(toNum).length;
            for (let i = fromNum; i <= toNum; i++) {
                if (byNum.has(i)) {
                    byNum.get(i).forEach(realP => resultList.push(realP));
                } else {
                    resultList.push({
                        id: `virtual_${i}`,
                        is_virtual: true,
                        virtual_num: i,
                        bib_number: String(i).padStart(padLen, '0'),
                        name: '-'
                    });
                }
            }
        } else {
            resultList = matched.map(item => item.participant);
        }

        window.currentParticipantsList = resultList;

        if (statusEl) {
            if (matched.length === 0 && !includeEmpty) {
                const sampleBibs = baseList.slice(0, 3).map(item => item.bib_number).filter(Boolean).join(', ');
                statusEl.className = 'text-[11px] text-amber-300 leading-relaxed';
                statusEl.textContent = sampleBibs
                    ? `0 peserta cocok di rentang ${fromNum}–${toNum}. Contoh BIB di event: ${sampleBibs}.`
                    : `0 peserta Paid & Approved cocok di rentang ${fromNum}–${toNum}.`;
            } else if (includeEmpty) {
                const emptyCount = resultList.filter(item => item.is_virtual).length;
                statusEl.className = 'text-[11px] text-slate-200 leading-relaxed';
                statusEl.textContent = `Rentang ${fromNum}–${toNum}: ${matched.length} peserta DB + ${emptyCount} BIB kosong (total ${resultList.length} BIB).`;
            } else {
                statusEl.className = 'text-[11px] text-slate-200 leading-relaxed';
                statusEl.textContent = `Cocok: ${matched.length} peserta Paid & Approved di rentang ${fromNum}–${toNum}.`;
            }
        }

        let targetIdx = 0;
        if (targetParticipantId) {
            const found = resultList.findIndex(item => !item.is_virtual && Number(item.id) === Number(targetParticipantId));
            if (found !== -1) targetIdx = found;
        }
        window.loadBibParticipant(targetIdx);
        window.syncBibSimTotalFromInputs();
    };

    window.setBibNumberInputLocked = function(locked) {
        const bibNumInput = document.getElementById('bibEditBibNumber');
        if (!bibNumInput) return;
        bibNumInput.disabled = locked;
        bibNumInput.placeholder = locked ? 'Otomatis dari Rentang' : '';
        bibNumInput.classList.toggle('opacity-50', locked);
        bibNumInput.classList.toggle('cursor-not-allowed', locked);
    };

    window.loadBibParticipant = function(index) {
        if (!window.currentParticipantsList || window.currentParticipantsList.length === 0) {
            const infoEl = document.getElementById('bibParticipantInfo');
            if (infoEl) {
                infoEl.textContent = window.isBibCustomWithData()
                    ? 'Tidak ada peserta cocok di rentang BIB ini'
                    : 'Tidak ada peserta';
            }
            window.setBibNumberInputLocked(false);
            toggleBibPreview();
            return;
        }
        
        if (index < 0) index = 0;
        if (index >= window.currentParticipantsList.length) index = window.currentParticipantsList.length - 1;
        
        window.activeParticipantIndex = index;
        const p = window.currentParticipantsList[index];
        if (!p) return;

        const infoEl = document.getElementById('bibParticipantInfo');
        const rangePrefix = window.isBibCustomWithData()
            ? `Rentang · `
            : '';

        if (p.is_virtual) {
            if (infoEl) {
                infoEl.textContent = `${rangePrefix}Slot ${index + 1} dari ${window.currentParticipantsList.length}: BIB #${p.bib_number} (Kosong)`;
            }
            window.setBibNumberInputLocked(true);
            window.syncCustomFieldsToEditor();
            toggleBibPreview();
            return;
        }

        window.setBibNumberInputLocked(false);
        
        if (infoEl) {
            const bibTag = p.bib_number ? ` (#${p.bib_number})` : '';
            infoEl.textContent = `${rangePrefix}Peserta ${index + 1} dari ${window.currentParticipantsList.length}: ${p.name}${bibTag}`;
        }
        
        const overrides = window.bibOverrides[p.id] || {};
        const overrideBadge = document.getElementById('bibOverrideActiveBadge');
        if (overrideBadge) {
            overrideBadge.classList.toggle('hidden', Object.keys(overrides).length === 0);
        }
        
        const nameInput = document.getElementById('bibEditName');
        if (nameInput) nameInput.value = overrides.name !== undefined ? overrides.name : (p.name || '');
        
        const bibInput = document.getElementById('bibEditBibNumber');
        if (bibInput) bibInput.value = overrides.bib_number !== undefined ? overrides.bib_number : (p.bib_number || '');
        
        const categoryInput = document.getElementById('bibEditCategory');
        if (categoryInput) categoryInput.value = overrides.category !== undefined ? overrides.category : (p.category || '');
        
        const genderInput = document.getElementById('bibEditGender');
        if (genderInput) genderInput.value = overrides.gender !== undefined ? overrides.gender : (p.gender || '');
        
        const bloodInput = document.getElementById('bibEditBloodType');
        if (bloodInput) bloodInput.value = overrides.blood_type !== undefined ? overrides.blood_type : (p.blood_type || '');
        
        const emNameInput = document.getElementById('bibEditEmergencyName');
        if (emNameInput) emNameInput.value = overrides.emergency_contact_name !== undefined ? overrides.emergency_contact_name : (p.emergency_contact_name || '');
        
        const emPhoneInput = document.getElementById('bibEditEmergencyPhone');
        if (emPhoneInput) emPhoneInput.value = overrides.emergency_contact_number !== undefined ? overrides.emergency_contact_number : (p.emergency_contact_number || '');
        
        const ageGroupInput = document.getElementById('bibEditAgeGroup');
        if (ageGroupInput) ageGroupInput.value = overrides.age_group !== undefined ? overrides.age_group : (p.age_group || '');
        
        const couponInput = document.getElementById('bibEditCouponCode');
        if (couponInput) couponInput.value = overrides.coupon_code !== undefined ? overrides.coupon_code : (p.coupon_code || '');
        
        toggleBibPreview();
    };

    window.prevBibParticipant = function() {
        if (window.activeParticipantIndex > 0) {
            window.loadBibParticipant(window.activeParticipantIndex - 1);
        }
    };
    
    window.nextBibParticipant = function() {
        if (window.currentParticipantsList && window.activeParticipantIndex < window.currentParticipantsList.length - 1) {
            window.loadBibParticipant(window.activeParticipantIndex + 1);
        }
    };

    window.bibCustomFields = {};

    window.syncCustomFieldsToEditor = function() {
        const cf = window.bibCustomFields || {};
        const setVal = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = val !== undefined ? val : '';
        };
        setVal('bibEditName', cf.name || '');
        setVal('bibEditBibNumber', '');
        setVal('bibEditCategory', cf.category || '');
        setVal('bibEditGender', cf.gender || '');
        setVal('bibEditBloodType', cf.blood_type || '');
        setVal('bibEditEmergencyName', cf.emergency_contact_name || '');
        setVal('bibEditEmergencyPhone', cf.emergency_contact_number || '');
        setVal('bibEditAgeGroup', cf.age_group || '');
        setVal('bibEditCouponCode', cf.coupon_code || '');

        const hasAny = Object.values(cf).some(v => String(v || '').trim() !== '');
        const overrideBadge = document.getElementById('bibOverrideActiveBadge');
        if (overrideBadge) overrideBadge.classList.toggle('hidden', !hasAny);
    };

    window.onBibOverrideChange = function(field, value) {
        const activeP = (window.currentParticipantsList && window.currentParticipantsList[window.activeParticipantIndex]) || null;
        if (window.isBibCustomWithoutData() || (activeP && activeP.is_virtual)) {
            window.bibCustomFields[field] = value;
            const hasAny = Object.values(window.bibCustomFields).some(v => String(v || '').trim() !== '');
            const overrideBadge = document.getElementById('bibOverrideActiveBadge');
            if (overrideBadge) overrideBadge.classList.toggle('hidden', !hasAny);
            toggleBibPreview();
            return;
        }

        if (!activeP) return;
        
        if (!window.bibOverrides[activeP.id]) {
            window.bibOverrides[activeP.id] = {};
        }
        window.bibOverrides[activeP.id][field] = value;
        saveBibOverridesToStorage();

        const overrideBadge = document.getElementById('bibOverrideActiveBadge');
        if (overrideBadge) {
            overrideBadge.classList.remove('hidden');
        }

        toggleBibPreview();
    };

    window.onBibNumberFormatModeChange = function() {
        const autoChk = document.getElementById('bibAutoFormatNumber');
        const takeLastInput = document.getElementById('bibTakeLast');
        const prefixInput = document.getElementById('bibPrefix');
        const enabled = autoChk ? autoChk.checked : true;
        if (takeLastInput) takeLastInput.disabled = !enabled;
        if (prefixInput) prefixInput.disabled = !enabled;
        if (window.isBibCustomWithData()) {
            window.applyBibRangeFilter();
        } else {
            updateBibPreviewIfActive();
        }
    };

    window.onBibNameFormatModeChange = function() {
        const autoChk = document.getElementById('bibAutoFormatName');
        const maxLenInput = document.getElementById('bibMaxNameLength');
        if (maxLenInput && autoChk) {
            maxLenInput.disabled = !autoChk.checked;
        }
        updateBibPreviewIfActive();
    };

    window.resetActiveParticipantOverride = function() {
        const activeP = (window.currentParticipantsList && window.currentParticipantsList[window.activeParticipantIndex]) || null;
        if (window.isBibCustomWithoutData() || (activeP && activeP.is_virtual)) {
            window.bibCustomFields = {};
            window.syncCustomFieldsToEditor();
            toggleBibPreview();
            return;
        }

        if (!activeP) return;
        
        if (window.bibOverrides[activeP.id]) {
            delete window.bibOverrides[activeP.id];
            saveBibOverridesToStorage();
        }
        
        window.loadBibParticipant(window.activeParticipantIndex);
    };

    window.onCustomRangeSettingsChange = function() {
        const isCustom = window.isBibCustomRangeActive();
        const isWithoutData = window.isBibCustomWithoutData();
        const normalNavControls = document.getElementById('bibNormalNavControls');
        const temporaryFormEditor = document.getElementById('bibTemporaryFormEditor');
        const includeEmptyWrap = document.getElementById('bibCustomIncludeEmptyWrap');

        if (includeEmptyWrap) {
            includeEmptyWrap.classList.toggle('hidden', isWithoutData);
            includeEmptyWrap.classList.toggle('flex', !isWithoutData);
        }

        if (isCustom && isWithoutData) {
            if (normalNavControls) normalNavControls.classList.add('opacity-50', 'pointer-events-none');
            if (temporaryFormEditor) temporaryFormEditor.classList.remove('opacity-50', 'pointer-events-none');
            window.setBibNumberInputLocked(true);
            const infoEl = document.getElementById('bibParticipantInfo');
            if (infoEl) infoEl.textContent = "Mode Rentang Tanpa Data Aktif (isi teks kustom di bawah bila perlu)";
            window.syncCustomFieldsToEditor();
        } else {
            if (normalNavControls) normalNavControls.classList.remove('opacity-50', 'pointer-events-none');
            if (temporaryFormEditor) temporaryFormEditor.classList.remove('opacity-50', 'pointer-events-none');
            window.setBibNumberInputLocked(false);
        }

        window.applyBibRangeFilter();
    };

    window.toggleCustomRangeMode = function() {
        const isCustom = window.isBibCustomRangeActive();
        const customFields = document.getElementById('bibCustomRangeFields');

        if (customFields) {
            customFields.classList.toggle('hidden', !isCustom);
        }

        window.onCustomRangeSettingsChange();
    };

    /**
     * Generate print imposition mapping for BIB sheets.
     * @param {Object} params - { paperSize: "ORIGINAL|A3|A3+", rows: number, cols: number, mode: "single|step-repeat|vdp|cut-stack", totalBib: number }
     */
    window.generateImpositionMapping = function({
        paperSize = 'A3+',
        rows = 2,
        cols = 2,
        mode = 'single',
        totalBib = 0
    } = {}) {
        const validModes = ['single', 'step-repeat', 'vdp', 'cut-stack'];
        const safeMode = validModes.includes(mode) ? mode : 'single';
        const r = safeMode === 'single' ? 1 : Math.max(1, parseInt(rows, 10) || 1);
        const c = safeMode === 'single' ? 1 : Math.max(1, parseInt(cols, 10) || 1);
        const slotsPerSheet = r * c;
        const total = Math.max(0, parseInt(totalBib, 10) || 0);

        if (total === 0) {
            return { paperSize, rows: r, cols: c, mode: safeMode, totalBib: 0, slotsPerSheet, totalSheets: 0, sheets: [] };
        }

        const sheets = [];
        if (safeMode === 'single' || safeMode === 'step-repeat') {
            for (let n = 1; n <= total; n++) {
                sheets.push({
                    sheet: n,
                    slots: Array(slotsPerSheet).fill(n)
                });
            }
        } else {
            const totalSheets = Math.ceil(total / slotsPerSheet);
            for (let n = 1; n <= totalSheets; n++) {
                const slots = [];
                for (let k = 0; k < slotsPerSheet; k++) {
                    const pos = safeMode === 'cut-stack'
                        ? (n + (k * totalSheets))
                        : ((n - 1) * slotsPerSheet + k + 1);
                    slots.push(pos <= total ? pos : null);
                }
                sheets.push({ sheet: n, slots });
            }
        }

        return {
            paperSize,
            rows: r,
            cols: c,
            mode: safeMode,
            totalBib: total,
            slotsPerSheet,
            totalSheets: sheets.length,
            sheets
        };
    };

    window.bibImpActiveSheetIdx = 0;

    window.getBibImpositionConfig = function() {
        const modeEl = document.getElementById('bibImpMode');
        const paperEl = document.getElementById('bibImpPaper');
        const orientEl = document.getElementById('bibImpOrientation');
        const rowsEl = document.getElementById('bibImpRows');
        const colsEl = document.getElementById('bibImpCols');
        const gapEl = document.getElementById('bibImpGap');
        const cropEl = document.getElementById('bibImpCropMarks');
        const simTotalEl = document.getElementById('bibImpSimTotal');

        const mode = modeEl ? modeEl.value : 'single';
        let paperSize = paperEl ? paperEl.value : 'ORIGINAL';
        if (mode !== 'single' && paperSize === 'ORIGINAL') {
            paperSize = 'A3+';
            if (paperEl) paperEl.value = 'A3+';
        }

        return {
            paperSize: paperSize,
            orientation: orientEl ? orientEl.value : 'auto',
            rows: mode === 'single' ? 1 : Math.max(1, parseInt(rowsEl?.value || '2', 10) || 2),
            cols: mode === 'single' ? 1 : Math.max(1, parseInt(colsEl?.value || '2', 10) || 2),
            mode: mode,
            gapMm: mode === 'single' ? 0 : Math.max(0, parseFloat(gapEl?.value || '0') || 0),
            cropMarks: paperSize !== 'ORIGINAL' ? Boolean(cropEl ? cropEl.checked : true) : false,
            totalBib: Math.max(1, parseInt(simTotalEl?.value || '1', 10) || 1)
        };
    };

    window.syncBibSimTotalFromInputs = function() {
        const simEl = document.getElementById('bibImpSimTotal');
        if (!simEl) return;
        if (window.isBibCustomWithoutData && window.isBibCustomWithoutData()) {
            const f = parseInt(document.getElementById('bibCustomFrom')?.value || '0', 10);
            const t = parseInt(document.getElementById('bibCustomTo')?.value || '0', 10);
            if (!Number.isNaN(f) && !Number.isNaN(t) && t >= f && t > 0) {
                simEl.value = String((t - f) + 1);
            }
        } else if (Array.isArray(window.currentParticipantsList)) {
            simEl.value = String(Math.max(1, window.currentParticipantsList.length));
        }
        window.renderBibImpositionPreview();
    };

    window.onBibSimTotalInput = function() {
        window.bibImpActiveSheetIdx = 0;
        window.renderBibImpositionPreview();
    };

    window.stepImpPreviewSheet = function(delta) {
        const cfg = window.getBibImpositionConfig();
        const plan = window.generateImpositionMapping(cfg);
        if (plan.totalSheets <= 0) return;
        let next = window.bibImpActiveSheetIdx + delta;
        if (next < 0) next = plan.totalSheets - 1;
        if (next >= plan.totalSheets) next = 0;
        window.bibImpActiveSheetIdx = next;
        window.renderBibImpositionPreview();
    };

    window.onBibImpositionChange = function() {
        const modeEl = document.getElementById('bibImpMode');
        const paperEl = document.getElementById('bibImpPaper');
        const origOpt = document.getElementById('bibImpPaperOrigOpt');
        const gridFields = document.getElementById('bibImpGridFields');
        const cropWrap = document.getElementById('bibImpCropMarksWrap');

        const mode = modeEl ? modeEl.value : 'single';
        if (origOpt) {
            origOpt.disabled = (mode !== 'single');
        }
        if (mode !== 'single' && paperEl && paperEl.value === 'ORIGINAL') {
            paperEl.value = 'A3+';
        }
        const paper = paperEl ? paperEl.value : 'ORIGINAL';

        if (gridFields) {
            gridFields.classList.toggle('hidden', mode === 'single');
            gridFields.classList.toggle('grid', mode !== 'single');
        }
        if (cropWrap) {
            cropWrap.classList.toggle('hidden', paper === 'ORIGINAL');
            cropWrap.classList.toggle('flex', paper !== 'ORIGINAL');
        }

        window.bibImpActiveSheetIdx = 0;
        window.renderBibImpositionPreview();
    };

    window.renderBibImpositionPreview = function() {
        const panel = document.getElementById('bibImpPreviewPanel');
        const summaryEl = document.getElementById('bibImpSummaryText');
        const indicatorEl = document.getElementById('bibImpSheetIndicator');
        const gridEl = document.getElementById('bibImpSheetGrid');
        if (!panel || !summaryEl || !indicatorEl || !gridEl) return;

        const cfg = window.getBibImpositionConfig();
        const showPanel = cfg.mode !== 'single' || cfg.paperSize !== 'ORIGINAL';
        panel.classList.toggle('hidden', !showPanel);
        if (!showPanel) return;

        const plan = window.generateImpositionMapping(cfg);
        if (window.bibImpActiveSheetIdx >= plan.totalSheets) {
            window.bibImpActiveSheetIdx = Math.max(0, plan.totalSheets - 1);
        }

        // Estimate physical BIB mm on sheet
        let sizeEstText = '';
        if (cfg.paperSize === 'A3' || cfg.paperSize === 'A3+') {
            const [shortMm, longMm] = cfg.paperSize === 'A3+' ? [320, 480] : [297, 420];
            const marginMm = cfg.cropMarks ? 6 : 4;
            const bgImg = bibCanvas && bibCanvas.backgroundImage ? bibCanvas.backgroundImage : null;
            const aspectW = bgImg ? bgImg.width : 200;
            const aspectH = bgImg ? bgImg.height : 150;
            const fitMm = (wMm, hMm) => {
                const avW = Math.max(10, wMm - 2 * marginMm - (plan.cols - 1) * cfg.gapMm);
                const avH = Math.max(10, hMm - 2 * marginMm - (plan.rows - 1) * cfg.gapMm);
                const sc = Math.min(avW / (plan.cols * aspectW), avH / (plan.rows * aspectH));
                return { bibW: Math.round(aspectW * sc), bibH: Math.round(aspectH * sc), area: (aspectW * sc) * (aspectH * sc), sheetLabel: `${wMm}×${hMm} mm` };
            };
            const land = fitMm(longMm, shortMm);
            const port = fitMm(shortMm, longMm);
            const chosen = cfg.orientation === 'L' ? land : (cfg.orientation === 'P' ? port : (port.area > land.area ? port : land));
            sizeEstText = ` • Kertas ${cfg.paperSize} (${chosen.sheetLabel}) • Est. BIB ~${chosen.bibW}×${chosen.bibH} mm`;
        }

        summaryEl.textContent = `Total: ${plan.totalBib} BIB • Layout: ${plan.rows}×${plan.cols} (${plan.slotsPerSheet}-up) • Hasil: ${plan.totalSheets} Lembar${sizeEstText}`;

        const currentSheet = plan.sheets[window.bibImpActiveSheetIdx] || { sheet: 1, slots: [] };
        indicatorEl.textContent = `Lembar ${currentSheet.sheet} / ${plan.totalSheets}`;

        gridEl.style.gridTemplateColumns = `repeat(${plan.cols}, minmax(0, 1fr))`;
        gridEl.innerHTML = currentSheet.slots.map((pos, k) => {
            const r = Math.floor(k / plan.cols) + 1;
            const c = (k % plan.cols) + 1;
            if (pos === null) {
                return `<div class="rounded border border-slate-800 bg-slate-900/40 p-2.5 text-center">
                    <span class="block text-[10px] text-slate-400 font-mono">Slot R${r}C${c}</span>
                    <span class="block text-xs font-mono text-slate-400 mt-0.5">KOSONG</span>
                </div>`;
            }
            return `<div class="rounded border border-slate-700 bg-slate-900 p-2.5 text-center">
                <span class="block text-[10px] text-slate-400 font-mono">Slot #${k + 1} (R${r}C${c})</span>
                <span class="block text-sm font-mono font-bold text-white mt-0.5">Urut #${pos}</span>
            </div>`;
        }).join('');
    };

    function saveBibPreset(quiet = false) {
        if (!bibCanvas) return;
        
        const objects = bibCanvas.getObjects().filter(obj => obj.type === 'text' || obj.isQrCode);
        const textElements = objects.map(obj => {
            if (obj.isQrCode) {
                return {
                    type: 'qr',
                    text: '[qr]',
                    left: obj.left,
                    top: obj.top,
                    size: Math.round(obj.getScaledWidth()),
                    fontSize: Math.round(obj.getScaledWidth()),
                    fill: '#000000',
                    fontFamily: 'Helvetica',
                    originX: obj.originX,
                    originY: obj.originY,
                    angle: obj.angle || 0
                };
            }
            return {
                type: 'text',
                text: obj.originalText || obj.text,
                left: obj.left,
                top: obj.top,
                fontSize: obj.fontSize * obj.scaleX,
                fill: obj.fill,
                fontFamily: obj.fontFamily,
                customFontFamily: obj.customFontFamily,
                fontWeight: obj.fontWeight,
                fontStyle: obj.fontStyle || 'normal',
                originX: obj.originX,
                originY: obj.originY,
                angle: obj.angle
            };
        });

        const savedOverrides = cloneBibOverrides(window.bibOverrides);
        const preset = {
            take_last: document.getElementById('bibTakeLast').value,
            prefix: document.getElementById('bibPrefix').value,
            auto_format_number: document.getElementById('bibAutoFormatNumber')?.checked ?? true,
            max_name_length: document.getElementById('bibMaxNameLength').value,
            auto_format_name: document.getElementById('bibAutoFormatName')?.checked ?? false,
            canvas_width: bibCanvas.width || null,
            imposition: window.getBibImpositionConfig ? window.getBibImpositionConfig() : undefined,
            texts: textElements,
            overrides: savedOverrides
        };

        if (bibImageBase64) {
            preset.image_base64 = bibImageBase64;
        }

        saveBibOverridesToStorage();

        const overrideCount = Object.keys(savedOverrides).length;
        try {
            localStorage.setItem(`bib_preset_event_${eventId}`, JSON.stringify(preset));
            if (!quiet) {
                alert(overrideCount > 0
                    ? `Desain & edit data cetak (${overrideCount} peserta) berhasil disimpan!`
                    : 'Desain berhasil disimpan!');
            }
        } catch (e) {
            if (e.name === 'QuotaExceededError' || e.code === 22) {
                try {
                    delete preset.image_base64;
                    localStorage.setItem(`bib_preset_event_${eventId}`, JSON.stringify(preset));
                    if (!quiet) {
                        alert(overrideCount > 0
                            ? `Desain & edit data cetak (${overrideCount} peserta) berhasil disimpan (tanpa gambar background karena ukuran gambar terlalu besar).`
                            : 'Desain berhasil disimpan (tanpa gambar background karena ukuran gambar terlalu besar).');
                    }
                } catch (err) {
                    if (!quiet) alert('Gagal menyimpan desain: Penyimpanan lokal penuh.');
                }
            } else {
                if (!quiet) alert('Gagal menyimpan desain: ' + e.message);
            }
        }
    }

    function loadBibPreset(quiet = false) {
        if (!bibCanvas) return;
        const dataStr = localStorage.getItem(`bib_preset_event_${eventId}`);
        if (!dataStr) {
            if (!quiet) alert('Belum ada desain yang disimpan untuk event ini.');
            return;
        }

        try {
            const preset = JSON.parse(dataStr);

            const storedOverrides = loadBibOverridesFromStorage();
            if (!quiet && preset.overrides && typeof preset.overrides === 'object') {
                window.bibOverrides = cloneBibOverrides(preset.overrides);
                saveBibOverridesToStorage();
            } else if (storedOverrides !== null) {
                window.bibOverrides = storedOverrides;
            } else if (preset.overrides && typeof preset.overrides === 'object') {
                window.bibOverrides = cloneBibOverrides(preset.overrides);
                saveBibOverridesToStorage();
            }

            if (preset.take_last !== undefined) {
                document.getElementById('bibTakeLast').value = preset.take_last;
            }
            if (preset.prefix !== undefined) {
                document.getElementById('bibPrefix').value = preset.prefix;
            }
            if (preset.max_name_length !== undefined) {
                document.getElementById('bibMaxNameLength').value = preset.max_name_length;
            }
            const autoNumEl = document.getElementById('bibAutoFormatNumber');
            if (autoNumEl) {
                autoNumEl.checked = preset.auto_format_number !== undefined ? Boolean(preset.auto_format_number) : true;
                if (typeof window.onBibNumberFormatModeChange === 'function') {
                    window.onBibNumberFormatModeChange();
                }
            }
            const autoFormatEl = document.getElementById('bibAutoFormatName');
            if (autoFormatEl) {
                autoFormatEl.checked = preset.auto_format_name !== undefined ? Boolean(preset.auto_format_name) : false;
                if (typeof window.onBibNameFormatModeChange === 'function') {
                    window.onBibNameFormatModeChange();
                }
            }
            if (preset.imposition && typeof preset.imposition === 'object') {
                if (preset.imposition.mode && document.getElementById('bibImpMode')) {
                    document.getElementById('bibImpMode').value = preset.imposition.mode;
                }
                if (preset.imposition.paperSize && document.getElementById('bibImpPaper')) {
                    document.getElementById('bibImpPaper').value = preset.imposition.paperSize;
                }
                if (preset.imposition.orientation && document.getElementById('bibImpOrientation')) {
                    document.getElementById('bibImpOrientation').value = preset.imposition.orientation;
                }
                if (preset.imposition.rows && document.getElementById('bibImpRows')) {
                    document.getElementById('bibImpRows').value = preset.imposition.rows;
                }
                if (preset.imposition.cols && document.getElementById('bibImpCols')) {
                    document.getElementById('bibImpCols').value = preset.imposition.cols;
                }
                if (preset.imposition.gapMm !== undefined && document.getElementById('bibImpGap')) {
                    document.getElementById('bibImpGap').value = preset.imposition.gapMm;
                }
                if (preset.imposition.cropMarks !== undefined && document.getElementById('bibImpCropMarks')) {
                    document.getElementById('bibImpCropMarks').checked = Boolean(preset.imposition.cropMarks);
                }
                if (typeof window.onBibImpositionChange === 'function') {
                    window.onBibImpositionChange();
                }
            }

            // Clear existing texts and QR codes
            const existingObjects = bibCanvas.getObjects().filter(obj => obj.type === 'text' || obj.isQrCode);
            existingObjects.forEach(obj => bibCanvas.remove(obj));

            const addPresetTexts = (ratio = 1) => {
                if (!Array.isArray(preset.texts)) return;
                preset.texts.forEach(rawT => {
                    const t = {
                        ...rawT,
                        left: (rawT.left || 0) * ratio,
                        top: (rawT.top || 0) * ratio,
                        fontSize: (rawT.fontSize || 40) * ratio,
                        size: rawT.size ? Math.round(rawT.size * ratio) : undefined
                    };
                    if (t.type === 'qr' || t.text === '[qr]') {
                        addBibQr(t);
                        return;
                    }
                    const text = new fabric.Text(t.text, {
                        left: t.left,
                        top: t.top,
                        fontFamily: t.fontFamily,
                        customFontFamily: t.customFontFamily,
                        fontSize: t.fontSize,
                        fill: t.fill,
                        fontWeight: t.fontWeight,
                        fontStyle: t.fontStyle || 'normal',
                        originX: t.originX || 'center',
                        originY: t.originY || 'center',
                        angle: t.angle || 0,
                        cornerSize: 12,
                        transparentCorners: false
                    });
                    text.originalText = t.text;

                    if (document.getElementById('bibPreviewData').checked) {
                        const prevData = getPreviewData();
                        let txt = t.text;
                        for (const [placeholder, val] of Object.entries(prevData)) {
                            txt = txt.replaceAll(placeholder, val);
                        }
                        text.set({ text: txt });
                    }

                    bibCanvas.add(text);
                });
                bibCanvas.renderAll();
            };

            // Load background image first so canvas width & scaling ratio are exact
            if (preset.image_base64) {
                bibImageBase64 = preset.image_base64;
                fabric.Image.fromURL(preset.image_base64, function(img) {
                    const containerWidth = window.getSafeBibCanvasMaxWidth ? window.getSafeBibCanvasMaxWidth() : 680;
                    let scale = containerWidth / img.width;
                    if (scale > 1) scale = 1;

                    const w = img.width * scale;
                    const h = img.height * scale;

                    bibCanvas.setWidth(w);
                    bibCanvas.setHeight(h);

                    bibCanvas.setBackgroundImage(img, function() {
                        const ratio = (preset.canvas_width && preset.canvas_width > 0) ? (w / preset.canvas_width) : 1;
                        addPresetTexts(ratio);
                        if (typeof window.renderBibImpositionPreview === 'function') {
                            window.renderBibImpositionPreview();
                        }
                    }, {
                        scaleX: scale,
                        scaleY: scale
                    });

                    document.getElementById('bibCanvasPlaceholder').style.display = 'none';
                });
            } else {
                addPresetTexts(1);
                if (!quiet) {
                    alert('Desain dimuat! Harap upload kembali gambar background jika diperlukan.');
                }
            }

            const isCustomModeActive = document.getElementById('bibCustomRangeMode')?.checked;
            if (!isCustomModeActive && Array.isArray(window.currentParticipantsList) && window.currentParticipantsList.length > 0) {
                window.loadBibParticipant(window.activeParticipantIndex || 0);
            }

            bibCanvas.renderAll();
            if (!quiet) alert('Desain berhasil dimuat!');
        } catch (e) {
            console.error("Error loading preset: ", e);
            if (!quiet) alert('Gagal memuat preset: ' + e.message);
        }
    }

    function formatBibName(name, maxLength = 18) {
        if (!name) return '';
        
        // 1. Clean and Title Case
        name = name.trim().toLowerCase().split(/\s+/).map(word => {
            return word.charAt(0).toUpperCase() + word.slice(1);
        }).join(' ');
        
        // 2. Limit to max 2 words in full, abbreviate the rest
        var words = name.split(/\s+/);
        if (words.length > 2) {
            var formattedWords = [words[0], words[1]];
            for (var i = 2; i < words.length; i++) {
                var firstLetter = words[i].charAt(0);
                if (firstLetter) {
                    formattedWords.push(firstLetter + '.');
                }
            }
            name = formattedWords.join(' ');
        }
        
        // 3. Apply maximum character length truncation with smart initial fallback
        if (name.length <= maxLength) {
            return name;
        }
        
        var truncated = name.substring(0, maxLength);
        var nextChar = name.charAt(maxLength);
        if (!nextChar || nextChar === ' ' || truncated.slice(-1) === ' ') {
            return truncated.trim();
        }
        
        var parts = truncated.split(/\s+/);
        if (parts.length > 0) {
            var lastWordIndex = parts.length - 1;
            var lastWord = parts[lastWordIndex];
            
            if (/^[A-Z]\.$/.test(lastWord)) {
                return parts.join(' ');
            }
            
            var originalWords = name.split(/\s+/);
            if (originalWords[lastWordIndex]) {
                var firstLetter = originalWords[lastWordIndex].charAt(0);
                parts[lastWordIndex] = firstLetter + '.';
            } else {
                var firstLetter = lastWord.charAt(0);
                parts[lastWordIndex] = firstLetter + '.';
            }
            return parts.join(' ');
        }
        
        return truncated;
    }

    function getPreviewData() {
        const activeItem = (window.currentParticipantsList && window.currentParticipantsList[window.activeParticipantIndex || 0]) || null;
        const useVirtualPreview = (window.isBibCustomWithoutData && window.isBibCustomWithoutData())
            || (window.isBibCustomWithData && window.isBibCustomWithData() && (!activeItem || activeItem.is_virtual));

        if (useVirtualPreview) {
            const customFromVal = (activeItem && activeItem.is_virtual && activeItem.bib_number)
                ? activeItem.bib_number
                : (document.getElementById('bibCustomFrom').value || '1');
            const autoFormatNumber = document.getElementById('bibAutoFormatNumber')?.checked ?? true;
            const prefixVal = autoFormatNumber ? (document.getElementById('bibPrefix').value || '') : '';
            const paddedTo = document.getElementById('bibCustomTo').value || '1';
            
            const padLength = paddedTo.length;
            const rawSeq = (activeItem && activeItem.is_virtual && activeItem.bib_number)
                ? String(activeItem.bib_number)
                : String(customFromVal).padStart(padLength, '0');
            const bibNum = prefixVal + rawSeq;

            const cf = window.bibCustomFields || {};
            const cName = String(cf.name || '').trim();
            const cCat = String(cf.category || '').trim();
            const cBlood = String(cf.blood_type || '').trim();
            const cEmName = String(cf.emergency_contact_name || '').trim();
            const cEmPhone = String(cf.emergency_contact_number || '').trim();
            const cAgeGroup = String(cf.age_group || '').trim();
            const cCoupon = String(cf.coupon_code || '').trim();

            let cGender = '';
            const rawG = String(cf.gender || '').trim();
            if (rawG !== '') {
                const gl = rawG.toLowerCase();
                if (['male', 'm', 'laki-laki', 'l', 'men', 'man', 'laki - laki'].includes(gl)) cGender = 'M';
                else if (['female', 'f', 'perempuan', 'p', 'women', 'woman'].includes(gl)) cGender = 'F';
                else cGender = rawG.charAt(0).toUpperCase();
            }

            const combinedEm = (cEmName || cEmPhone)
                ? `Emergency contact: ${cEmName || '-'} - ${cEmPhone || '-'}`
                : 'Emergency contact: [NAMA DARURAT] - [NO. DARURAT]';
            
            return {
                '[EC]': combinedEm,
                '{emergency_contact}': combinedEm,
                '[E#]': cEmPhone || '[NO. DARURAT]',
                '{emergency_contact_number}': cEmPhone || '[NO. DARURAT]',
                '[EN]': cEmName || '[NAMA DARURAT]',
                '{emergency_contact_name}': cEmName || '[NAMA DARURAT]',
                '#': bibNum,
                '{bib_number}': bibNum,
                '{full_bib}': bibNum,
                '[NB]': cName || '[NB]',
                '{bib_name}': cName || '[NB]',
                '[N]': cName || '[N]',
                '{name}': cName || '[N]',
                '[C]': cCat || '[C]',
                '{category}': cCat || '[C]',
                '[G]': cGender || '[G]',
                '{gender}': cGender || '[G]',
                '[B]': cBlood || '[B]',
                '{blood_type}': cBlood || '[B]',
                '[GR]': cAgeGroup || '[GR]',
                '{age_group}': cAgeGroup || '[GR]',
                '[KP]': cCoupon || '[KP]',
                '{coupon_code}': cCoupon || '[KP]'
            };
        }

        if (window.currentParticipantsList && window.currentParticipantsList.length > 0) {
            const index = window.activeParticipantIndex || 0;
            const data = window.currentParticipantsList[index];
            if (data) {
                const overrides = window.bibOverrides[data.id] || {};
                
                const hasOverrideName = overrides.name !== undefined;
                var rawName = hasOverrideName ? String(overrides.name) : String(data.name || '-');
                rawName = rawName.trim() === '' ? '-' : rawName.trim();
                const autoFormatName = document.getElementById('bibAutoFormatName')?.checked ?? false;
                var maxLen = parseInt(document.getElementById('bibMaxNameLength')?.value || '0', 10) || 0;
                if (rawName !== '-' && !hasOverrideName && autoFormatName && maxLen > 0) {
                    rawName = formatBibName(rawName, maxLen);
                }
                const name = rawName;
                const hasOverrideBibName = overrides.bib_name !== undefined;
                let rawBibName = hasOverrideBibName
                    ? String(overrides.bib_name)
                    : (data.bib_name && String(data.bib_name).trim() !== '' ? String(data.bib_name).trim() : rawName);
                rawBibName = rawBibName.trim() === '' ? '-' : rawBibName.trim();
                if (rawBibName !== '-' && !hasOverrideBibName && !hasOverrideName && autoFormatName && maxLen > 0) {
                    rawBibName = formatBibName(rawBibName, maxLen);
                }
                const bibName = rawBibName;
                const category = overrides.category !== undefined ? overrides.category : (data.category || '-');
                const blood_type = overrides.blood_type !== undefined ? overrides.blood_type : (data.blood_type || '-');
                const emergency_contact_number = overrides.emergency_contact_number !== undefined ? overrides.emergency_contact_number : (data.emergency_contact_number || '-');
                const emergency_contact_name = overrides.emergency_contact_name !== undefined ? overrides.emergency_contact_name : (data.emergency_contact_name || '-');
                const age_group = overrides.age_group !== undefined ? overrides.age_group : (data.age_group || '-');
                const coupon_code = overrides.coupon_code !== undefined ? overrides.coupon_code : (data.coupon_code || '-');
                
                let genderVal = '-';
                const gender = overrides.gender !== undefined ? overrides.gender : (data.gender || '');
                if (gender) {
                    const g = gender.toLowerCase().trim();
                    if (['male', 'm', 'laki-laki', 'l', 'men', 'man', 'laki - laki'].includes(g)) {
                        genderVal = 'M';
                    } else if (['female', 'f', 'perempuan', 'p', 'women', 'woman'].includes(g)) {
                        genderVal = 'F';
                    } else {
                        genderVal = gender.charAt(0).toUpperCase();
                    }
                }

                const stripVal = (document.getElementById('bibTakeLast').value || '').trim();
                const prefixVal = document.getElementById('bibPrefix').value || '';
                const autoFormatNumber = document.getElementById('bibAutoFormatNumber')?.checked ?? true;
                const hasOverrideBib = overrides.bib_number !== undefined;
                let rawBibNum = hasOverrideBib ? String(overrides.bib_number) : String(data.bib_number || '-');
                rawBibNum = rawBibNum.trim() === '' ? '-' : rawBibNum.trim();
                let bibNum = rawBibNum;
                const categoryQuota = parseInt(overrides.category_quota !== undefined ? overrides.category_quota : (data.category_quota || 0), 10);

                if (bibNum !== '-' && !hasOverrideBib && autoFormatNumber) {
                    if (stripVal !== '' && !/^\d+$/.test(stripVal)) {
                        // Text-strip mode: remove exact substring (e.g. "PAOLORUNFE-2026-")
                        bibNum = bibNum.replaceAll(stripVal, '');
                    } else if (bibNum.includes('-')) {
                        const parts = bibNum.split('-');
                        bibNum = parts[parts.length - 1];
                    }

                    // Apply quota zero-padding before slicing last N characters
                    if (categoryQuota > 0 && /^\d+$/.test(bibNum)) {
                        const padLength = String(categoryQuota).length;
                        bibNum = String(bibNum).padStart(padLength, '0');
                    }

                    if (stripVal !== '' && /^\d+$/.test(stripVal)) {
                        const numChars = parseInt(stripVal, 10);
                        if (numChars > 0) {
                            bibNum = bibNum.slice(-numChars);
                        }
                    }

                    bibNum = bibNum.trim() === '' ? '-' : prefixVal + bibNum;
                }

                const originalBibNum = String(data.bib_number || '').trim();
                const fullBibNum = originalBibNum !== '' ? originalBibNum : rawBibNum;
                const combinedEmergency = `Emergency contact: ${emergency_contact_name} - ${emergency_contact_number}`;

                return {
                    '[EC]': combinedEmergency,
                    '{emergency_contact}': combinedEmergency,
                    '[E#]': emergency_contact_number,
                    '{emergency_contact_number}': emergency_contact_number,
                    '[EN]': emergency_contact_name,
                    '{emergency_contact_name}': emergency_contact_name,
                    '#': bibNum,
                    '{bib_number}': bibNum,
                    '{full_bib}': fullBibNum,
                    '[NB]': bibName,
                    '{bib_name}': bibName,
                    '[N]': name,
                    '{name}': name,
                    '[C]': category,
                    '{category}': category,
                    '[G]': genderVal,
                    '{gender}': genderVal,
                    '[B]': blood_type,
                    '{blood_type}': blood_type,
                    '[GR]': age_group,
                    '{age_group}': age_group,
                    '[KP]': coupon_code,
                    '{coupon_code}': coupon_code
                };
            }
        }

        const stripVal = document.getElementById('bibTakeLast').value;
        const prefixVal = document.getElementById('bibPrefix').value || '';
        const autoFormatNumber = document.getElementById('bibAutoFormatNumber')?.checked ?? true;
        let bibNum = '10234';
        if (autoFormatNumber) {
            if (stripVal) {
                if (/^\d+$/.test(stripVal)) {
                    const numChars = parseInt(stripVal, 10);
                    bibNum = bibNum.slice(-numChars);
                } else {
                    bibNum = bibNum.replace(stripVal, '');
                }
            }
            bibNum = prefixVal + bibNum;
        }

        var dummyName = 'BUDI SANTOSO';
        if ((document.getElementById('bibAutoFormatName')?.checked ?? false)) {
            var dummyMaxLen = parseInt(document.getElementById('bibMaxNameLength').value || 18, 10);
            if (dummyMaxLen > 0) {
                dummyName = formatBibName(dummyName, dummyMaxLen);
            }
        }

        return {
            '[EC]': 'Emergency contact: SITI AMINAH - 08123456789',
            '{emergency_contact}': 'Emergency contact: SITI AMINAH - 08123456789',
            '[E#]': '08123456789',
            '{emergency_contact_number}': '08123456789',
            '[EN]': 'SITI AMINAH',
            '{emergency_contact_name}': 'SITI AMINAH',
            '#': bibNum,
            '{bib_number}': bibNum,
            '{full_bib}': '10234',
            '[NB]': 'BUDI',
            '{bib_name}': 'BUDI',
            '[N]': dummyName,
            '{name}': dummyName,
            '[C]': '10K',
            '{category}': '10K',
            '[G]': 'M',
            '{gender}': 'M',
            '[B]': 'O',
            '{blood_type}': 'O',
            '[GR]': 'Umum',
            '{age_group}': 'Umum',
            '[KP]': 'DISCOUNT10',
            '{coupon_code}': 'DISCOUNT10'
        };
    }

    function toggleBibPreview() {
        if (!bibCanvas) return;
        const isPreview = document.getElementById('bibPreviewData').checked;
        const data = getPreviewData();

        bibCanvas.getObjects('text').forEach(obj => {
            if (isPreview) {
                if (!obj.originalText) {
                    obj.originalText = obj.text;
                }
                let txt = obj.originalText;
                for (const [placeholder, val] of Object.entries(data)) {
                    txt = txt.replaceAll(placeholder, val);
                }
                obj.set({ text: txt });
            } else {
                if (obj.originalText) {
                    obj.set({ text: obj.originalText });
                }
            }
        });
        bibCanvas.getObjects().filter(obj => obj.isQrCode).forEach(obj => {
            const qrValue = isPreview ? String(data['{full_bib}'] || data['#'] || '10234') : '[qr]';
            const newUrl = createQrDataUrl(qrValue);
            const currentScaleX = obj.scaleX;
            const currentScaleY = obj.scaleY;
            obj.setSrc(newUrl, () => {
                obj.set({ scaleX: currentScaleX, scaleY: currentScaleY });
                obj.setCoords();
                bibCanvas.requestRenderAll();
            });
        });
        bibCanvas.renderAll();
    }

    function updateBibPreviewIfActive() {
        const previewCheckbox = document.getElementById('bibPreviewData');
        if (previewCheckbox && previewCheckbox.checked) {
            toggleBibPreview();
        }
    }


    window.isBibEligibleParticipant = function(p) {
        if (!p) return false;
        const pay = String(p.payment_status || '').toLowerCase();
        const paidOk = ['paid', 'settlement', 'capture'].includes(pay);
        const approvedOk = Boolean(p.isApproved === true || p.isApproved === 1 || p.isApproved === '1');
        const statusStr = String(p.status || '').toLowerCase();
        return paidOk && approvedOk && statusStr !== 'cancelled' && statusStr !== 'rejected';
    };

    window.fetchBibEligibleParticipants = function(targetParticipantId = null) {
        const badgeEl = document.getElementById('bibEligibleCountBadge');
        const catFilterEl = document.getElementById('bibModalCategoryFilter');
        const categoryId = catFilterEl ? catFilterEl.value : '';
        if (badgeEl) {
            badgeEl.textContent = 'Memuat data Paid & Approved...';
        }

        const url = new URL(`{{ route('eo.events.participants.bib-list', $event) }}`, window.location.origin);
        if (categoryId) {
            url.searchParams.set('category_id', categoryId);
        }

        return fetch(url.toString(), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                if (res && res.success && Array.isArray(res.data)) {
                    window.allEligibleParticipantsList = res.data;
                    if (badgeEl) {
                        badgeEl.textContent = `${res.data.length} Peserta Siap Cetak (Paid & Approved)`;
                    }
                    window.applyBibRangeFilter(targetParticipantId);
                }
            })
            .catch(err => {
                console.error('Failed loading BIB participants list:', err);
                if (badgeEl) {
                    badgeEl.textContent = `${window.currentParticipantsList.length} Peserta (Paid & Approved)`;
                }
            });
    };

    window.onBibModalCategoryChange = function() {
        window.activeParticipantIndex = 0;
        window.fetchBibEligibleParticipants();
    };

    window.onBibModalQuickSearch = function(query) {
        const q = String(query || '').trim().toLowerCase();
        if (!q || !window.currentParticipantsList || window.currentParticipantsList.length === 0) return;
        const idx = window.currentParticipantsList.findIndex(p => {
            const ov = (window.bibOverrides && window.bibOverrides[p.id]) ? window.bibOverrides[p.id] : {};
            const nameMatch = (p.name && p.name.toLowerCase().includes(q)) || (p.full_name && p.full_name.toLowerCase().includes(q)) || (ov.name && String(ov.name).toLowerCase().includes(q));
            const bibMatch = (p.bib_number && String(p.bib_number).toLowerCase().includes(q)) || (ov.bib_number && String(ov.bib_number).toLowerCase().includes(q));
            return Boolean(nameMatch || bibMatch);
        });
        if (idx !== -1) {
            window.loadBibParticipant(idx);
        }
    };

    window.getSafeBibCanvasMaxWidth = function() {
        const container = document.getElementById('bibCanvasContainer');
        const rawW = container ? (container.clientWidth - 32) : 680;
        const viewportCap = Math.max(280, Math.floor(window.innerWidth * (window.innerWidth >= 1024 ? 0.56 : 0.84)));
        return Math.max(280, Math.min(rawW > 0 ? rawW : viewportCap, viewportCap, 820));
    };

    function openBibModal(targetParticipantId = null) {
        const storedOverrides = loadBibOverridesFromStorage();
        if (storedOverrides !== null) {
            window.bibOverrides = storedOverrides;
        }

        document.getElementById('bibModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        
        const customModeCheckbox = document.getElementById('bibCustomRangeMode');
        if (customModeCheckbox) {
            customModeCheckbox.checked = false;
            toggleCustomRangeMode();
        }
        
        // Initial quick fallback from DOM filtered strictly to Paid & Approved, then immediately fetch full server list
        const list = [];
        const rows = document.querySelectorAll('#participantsTableBody tr[data-json]');
        rows.forEach(function(row) {
            try {
                const parsed = JSON.parse(row.getAttribute('data-json'));
                if (window.isBibEligibleParticipant(parsed)) {
                    list.push(parsed);
                }
            } catch(e) {
                console.error("Error parsing row json:", e);
            }
        });
        window.allEligibleParticipantsList = list;
        window.currentParticipantsList = list.slice();
        
        if (!bibCanvas) {
            bibCanvas = new fabric.Canvas('bibCanvas', {
                width: window.getSafeBibCanvasMaxWidth(),
                height: 400
            });
            
            bibCanvas.on('selection:created', onBibObjectSelected);
            bibCanvas.on('selection:updated', onBibObjectSelected);
            bibCanvas.on('selection:cleared', onBibObjectCleared);
            bibCanvas.on('object:modified', onBibObjectModified);
            bibCanvas.on('object:moving', onBibObjectMoving);

            const bibTakeLastInput = document.getElementById('bibTakeLast');
            if (bibTakeLastInput) {
                bibTakeLastInput.addEventListener('input', () => {
                    if (window.isBibCustomWithData && window.isBibCustomWithData()) {
                        window.applyBibRangeFilter();
                    } else {
                        updateBibPreviewIfActive();
                    }
                });
            }
            const bibPrefixInput = document.getElementById('bibPrefix');
            if (bibPrefixInput) {
                bibPrefixInput.addEventListener('input', () => {
                    if (window.isBibCustomWithData && window.isBibCustomWithData()) {
                        window.applyBibRangeFilter();
                    } else {
                        updateBibPreviewIfActive();
                    }
                });
            }
            const bibMaxNameLengthInput = document.getElementById('bibMaxNameLength');
            if (bibMaxNameLengthInput) {
                bibMaxNameLengthInput.addEventListener('input', updateBibPreviewIfActive);
            }
            if (typeof window.onBibNumberFormatModeChange === 'function') {
                window.onBibNumberFormatModeChange();
            }
            if (typeof window.onBibNameFormatModeChange === 'function') {
                window.onBibNameFormatModeChange();
            }

            setTimeout(function() {
                loadBibPreset(true);
                window.fetchBibEligibleParticipants(targetParticipantId);
                if (typeof window.onBibImpositionChange === 'function') window.onBibImpositionChange();
                preloadBibFonts();
            }, 100);
        } else {
            window.fetchBibEligibleParticipants(targetParticipantId);
            if (typeof window.onBibImpositionChange === 'function') window.onBibImpositionChange();
            preloadBibFonts();
        }
    }

    function closeBibModal() {
        document.getElementById('bibModal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('bibModal');
            if (modal && !modal.classList.contains('hidden')) {
                closeBibModal();
            }
        }
    });

    document.getElementById('bibBackgroundImage').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function(f) {
            const data = f.target.result;
            bibImageBase64 = data;
            
            fabric.Image.fromURL(data, function(img) {
                const containerWidth = window.getSafeBibCanvasMaxWidth ? window.getSafeBibCanvasMaxWidth() : 680;
                let scale = containerWidth / img.width;
                if (scale > 1) scale = 1;
                
                const w = img.width * scale;
                const h = img.height * scale;
                
                bibCanvas.setWidth(w);
                bibCanvas.setHeight(h);
                
                bibCanvas.setBackgroundImage(img, bibCanvas.renderAll.bind(bibCanvas), {
                    scaleX: scale,
                    scaleY: scale
                });
                
                document.getElementById('bibCanvasPlaceholder').style.display = 'none';
            });
        };
        reader.readAsDataURL(file);
    });

    function addBibText(textValue, initialFontSize = 40) {
        if (!bibCanvas) return;
        const text = new fabric.Text(textValue, {
            left: Math.round(bibCanvas.width / 2),
            top: Math.round(bibCanvas.height / 2),
            fontFamily: 'Helvetica',
            fontSize: initialFontSize,
            fill: '#000000',
            fontWeight: 'bold',
            fontStyle: 'normal',
            originX: 'center',
            originY: 'center',
            textAlign: 'center',
            cornerSize: 12,
            transparentCorners: false
        });
        text.originalText = textValue;

        const previewCheckbox = document.getElementById('bibPreviewData');
        if (previewCheckbox && previewCheckbox.checked) {
            const data = getPreviewData();
            let txt = textValue;
            for (const [placeholder, val] of Object.entries(data)) {
                txt = txt.replaceAll(placeholder, val);
            }
            text.set({ text: txt });
        }

        bibCanvas.add(text);
        bibCanvas.setActiveObject(text);
    }

    function createQrDataUrl(text, size = 200) {
        const tempDiv = document.createElement('div');
        tempDiv.style.position = 'fixed';
        tempDiv.style.left = '-9999px';
        tempDiv.style.top = '-9999px';
        document.body.appendChild(tempDiv);

        new QRCode(tempDiv, {
            text: String(text || '[qr]'),
            width: size,
            height: size,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });

        const qrCanvas = tempDiv.querySelector('canvas');
        const padding = 12;
        const outCanvas = document.createElement('canvas');
        outCanvas.width = size + padding * 2;
        outCanvas.height = size + padding * 2;
        const ctx = outCanvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, outCanvas.width, outCanvas.height);

        if (qrCanvas) {
            ctx.drawImage(qrCanvas, padding, padding, size, size);
        }

        const dataUrl = outCanvas.toDataURL('image/png');
        document.body.removeChild(tempDiv);
        return dataUrl;
    }

    function addBibQr(opts = null) {
        if (!bibCanvas) return;

        const previewCheckbox = document.getElementById('bibPreviewData');
        let qrValue = '[qr]';
        if (previewCheckbox && previewCheckbox.checked) {
            const data = getPreviewData();
            qrValue = String(data['{full_bib}'] || data['#'] || '10234');
        }

        const dataUrl = createQrDataUrl(qrValue);
        fabric.Image.fromURL(dataUrl, function(img) {
            const targetSize = (opts && opts.size) ? parseFloat(opts.size) : 90;
            const scale = targetSize / (img.width || 224);

            img.set({
                left: (opts && opts.left !== undefined) ? opts.left : (bibCanvas.width / 2),
                top: (opts && opts.top !== undefined) ? opts.top : (bibCanvas.height / 2),
                originX: (opts && opts.originX) || 'center',
                originY: (opts && opts.originY) || 'center',
                scaleX: scale,
                scaleY: scale,
                angle: (opts && opts.angle) || 0,
                cornerSize: 12,
                transparentCorners: false,
                lockUniScaling: true
            });
            img.setControlsVisibility({ mt: false, mb: false, ml: false, mr: false });
            img.isQrCode = true;
            img.originalText = '[qr]';

            bibCanvas.add(img);
            if (!opts) {
                bibCanvas.setActiveObject(img);
            }
            bibCanvas.renderAll();
        });
    }

    const textSettingsPanel = document.getElementById('bibTextSettings');
    const fontSizeInput = document.getElementById('bibFontSize');
    const fontColorInput = document.getElementById('bibFontColor');
    const fontBoldBtn = document.getElementById('bibFontBold');
    const fontItalicBtn = document.getElementById('bibFontItalic');
    const fontFamilyInput = document.getElementById('bibFontFamily');
    const alignLeftBtn = document.getElementById('bibAlignLeft');
    const alignCenterBtn = document.getElementById('bibAlignCenter');
    const posXInput = document.getElementById('bibPosX');
    const posYInput = document.getElementById('bibPosY');

    function onBibObjectSelected(e) {
        const obj = e.selected ? e.selected[0] : e.target;
        if (obj && obj.isQrCode) {
            textSettingsPanel.classList.remove('hidden');
            fontSizeInput.value = Math.round(obj.getScaledWidth());
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
            return;
        }
        if (obj && obj.type === 'text') {
            textSettingsPanel.classList.remove('hidden');
            fontSizeInput.value = Math.round(obj.fontSize * obj.scaleX);
            fontColorInput.value = obj.fill;
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
            const displayFont = obj.customFontFamily || obj.fontFamily;
            if (fontFamilyInput.querySelector(`option[value="${displayFont}"]`)) {
                fontFamilyInput.value = displayFont;
            } else if (fontFamilyInput.querySelector(`option[value="${obj.fontFamily}"]`)) {
                fontFamilyInput.value = obj.fontFamily;
            }
            if (obj.fontWeight === 'bold' || obj.fontWeight === 700 || obj.fontWeight === 800) {
                fontBoldBtn.classList.add('bg-slate-700');
            } else {
                fontBoldBtn.classList.remove('bg-slate-700');
            }
            if (obj.fontStyle === 'italic') {
                fontItalicBtn.classList.add('bg-slate-700');
            } else {
                fontItalicBtn.classList.remove('bg-slate-700');
            }
            if (obj.originX === 'left') {
                alignLeftBtn.classList.add('bg-slate-700');
                alignCenterBtn.classList.remove('bg-slate-700');
            } else {
                alignLeftBtn.classList.remove('bg-slate-700');
                alignCenterBtn.classList.add('bg-slate-700');
            }
        }
    }

    function onBibObjectCleared() {
        textSettingsPanel.classList.add('hidden');
    }

    function onBibObjectModified(e) {
        const obj = e.target;
        if (obj && obj.isQrCode) {
            fontSizeInput.value = Math.round(obj.getScaledWidth());
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
            return;
        }
        if (obj && obj.type === 'text') {
            fontSizeInput.value = Math.round(obj.fontSize * obj.scaleX);
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
        }
    }

    function onBibObjectMoving(e) {
        const obj = e.target;
        if (obj && (obj.type === 'text' || obj.isQrCode)) {
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
        }
    }

    fontSizeInput.addEventListener('input', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.isQrCode) {
            const targetSize = Math.max(20, parseInt(this.value, 10) || 90);
            const scale = targetSize / (obj.width || 224);
            obj.set({ scaleX: scale, scaleY: scale });
            bibCanvas.renderAll();
            return;
        }
        if (obj && obj.type === 'text') {
            obj.set({ fontSize: parseInt(this.value, 10), scaleX: 1, scaleY: 1 });
            bibCanvas.renderAll();
        }
    });

    fontColorInput.addEventListener('input', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            obj.set({ fill: this.value });
            bibCanvas.renderAll();
        }
    });

    posXInput.addEventListener('input', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && (obj.type === 'text' || obj.isQrCode)) {
            obj.set({ left: parseFloat(this.value) || 0 });
            bibCanvas.renderAll();
        }
    });

    posYInput.addEventListener('input', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && (obj.type === 'text' || obj.isQrCode)) {
            obj.set({ top: parseFloat(this.value) || 0 });
            bibCanvas.renderAll();
        }
    });

    fontFamilyInput.addEventListener('change', async function() {
        const obj = bibCanvas.getActiveObject();
        if (!obj || obj.type !== 'text') return;

        const selectedFont = this.value;
        let family = selectedFont;
        let weight = fontBoldBtn.classList.contains('bg-slate-700') ? 'bold' : 'normal';
        let customFamily = selectedFont;

        if (selectedFont === 'Montserrat ExtraBold') {
            family = 'Montserrat';
            weight = 800;
            customFamily = 'Montserrat ExtraBold';
        } else if (selectedFont === 'Anton' || selectedFont === 'Bebas Neue') {
            // Display fonts only have regular (400) weight
            weight = 'normal';
            fontBoldBtn.classList.remove('bg-slate-700');
        }

        const canvasFontFamily = (family === 'Courier') ? 'Courier New' : family;

        obj.set({
            fontFamily: canvasFontFamily,
            fontWeight: weight,
            customFontFamily: customFamily,
            dirty: true
        });

        if (document.fonts && document.fonts.load && ['Montserrat', 'Anton', 'Bebas Neue'].includes(family)) {
            const loadWeight = weight === 'bold' ? '700' : (weight === 800 ? '800' : '400');
            try {
                await document.fonts.load(`${loadWeight} 40px "${family}"`);
            } catch (e) {}
        }

        refreshBibCanvasFonts(canvasFontFamily);
    });

    fontBoldBtn.addEventListener('click', async function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            const isBold = obj.fontWeight === 'bold' || obj.fontWeight === 700 || obj.fontWeight === 800;
            const nextWeight = isBold ? 'normal' : 'bold';
            obj.set({ fontWeight: nextWeight, dirty: true });
            if (isBold) {
                this.classList.remove('bg-slate-700');
            } else {
                this.classList.add('bg-slate-700');
            }
            if (document.fonts && document.fonts.load && obj.fontFamily === 'Montserrat') {
                try {
                    await document.fonts.load(`${nextWeight === 'bold' ? '700' : '400'} 40px "Montserrat"`);
                } catch (e) {}
            }
            refreshBibCanvasFonts(obj.fontFamily);
        }
    });

    fontItalicBtn.addEventListener('click', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            const isItalic = obj.fontStyle === 'italic';
            obj.set({ fontStyle: isItalic ? 'normal' : 'italic' });
            if (isItalic) {
                this.classList.remove('bg-slate-700');
            } else {
                this.classList.add('bg-slate-700');
            }
            bibCanvas.renderAll();
        }
    });

    alignLeftBtn.addEventListener('click', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            if (obj.originX !== 'left') {
                const center = obj.getCenterPoint();
                obj.set({ originX: 'left', textAlign: 'left' });
                obj.setPositionByOrigin(center, 'center', 'center');
                bibCanvas.renderAll();
            }
            this.classList.add('bg-slate-700');
            alignCenterBtn.classList.remove('bg-slate-700');
        }
    });

    alignCenterBtn.addEventListener('click', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            if (obj.originX !== 'center') {
                const center = obj.getCenterPoint();
                obj.set({ originX: 'center', textAlign: 'center' });
                obj.setPositionByOrigin(center, 'center', 'center');
                posXInput.value = Math.round(obj.left);
                posYInput.value = Math.round(obj.top);
                obj.setCoords();
                bibCanvas.renderAll();
            }
            this.classList.add('bg-slate-700');
            alignLeftBtn.classList.remove('bg-slate-700');
        }
    });

    const centerHorizBtn = document.getElementById('bibCenterHorizontal');
    const centerVertBtn = document.getElementById('bibCenterVertical');

    if (centerHorizBtn) {
        centerHorizBtn.addEventListener('click', function() {
            if (!bibCanvas) return;
            const obj = bibCanvas.getActiveObject();
            if (!obj || (obj.type !== 'text' && !obj.isQrCode)) return;

            const centerX = Math.round(bibCanvas.width / 2);
            if (obj.type === 'text') {
                const prevCenterY = obj.getCenterPoint().y;
                obj.set({ originX: 'center', textAlign: 'center', left: centerX });
                if (obj.originY !== 'center') {
                    obj.set({ originY: 'center', top: Math.round(prevCenterY) });
                    posYInput.value = Math.round(obj.top);
                }
                alignCenterBtn.classList.add('bg-slate-700');
                alignLeftBtn.classList.remove('bg-slate-700');
            } else {
                obj.set({ originX: 'center', left: centerX });
            }
            obj.setCoords();
            posXInput.value = Math.round(obj.left);
            bibCanvas.requestRenderAll();
        });
    }

    if (centerVertBtn) {
        centerVertBtn.addEventListener('click', function() {
            if (!bibCanvas) return;
            const obj = bibCanvas.getActiveObject();
            if (!obj || (obj.type !== 'text' && !obj.isQrCode)) return;

            const centerY = Math.round(bibCanvas.height / 2);
            const prevCenterX = obj.getCenterPoint().x;
            if (obj.originX !== 'center' && obj.originX !== 'left') {
                obj.set({ originX: 'center', left: Math.round(prevCenterX) });
            }
            obj.set({ originY: 'center', top: centerY });
            obj.setCoords();
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
            bibCanvas.requestRenderAll();
        });
    }

    function deleteSelectedBibText() {
        const obj = bibCanvas.getActiveObject();
        if (obj) {
            bibCanvas.remove(obj);
            textSettingsPanel.classList.add('hidden');
        }
    }

    async function saveBibCheckSettings(btn) {
        const takeLast = document.getElementById('bibTakeLast').value || '';
        const prefix = document.getElementById('bibPrefix').value || '';
        const maxNameLength = parseInt(document.getElementById('bibMaxNameLength')?.value || '18', 10) || 18;
        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        const payload = {
            take_last: takeLast,
            prefix: prefix,
            max_name_length: maxNameLength,
        };

        if (bibImageBase64 && bibCanvas) {
            payload.image_base64 = bibImageBase64;
            payload.canvas_width = bibCanvas.width;
            payload.canvas_height = bibCanvas.height;
            payload.texts = bibCanvas.getObjects('text').map(obj => ({
                text: obj.originalText || obj.text,
                left: obj.left,
                top: obj.top,
                fontSize: obj.fontSize * obj.scaleX,
                fill: obj.fill,
                fontFamily: obj.customFontFamily || obj.fontFamily,
                fontWeight: obj.fontWeight,
                fontStyle: obj.fontStyle || 'normal',
                originX: obj.originX,
                originY: obj.originY,
                angle: obj.angle || 0
            }));
        }

        try {
            const response = await fetch(@json(route('eo.events.participants.bib-check-settings', $event->id)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify(payload)
            });
            if (response.ok) {
                btn.textContent = 'Tersimpan ke BIB Check';
                setTimeout(() => {
                    btn.textContent = originalText;
                }, 2200);
            } else {
                btn.textContent = 'Gagal menyimpan';
                setTimeout(() => {
                    btn.textContent = originalText;
                }, 2200);
            }
        } catch (e) {
            btn.textContent = 'Gagal menyimpan';
            setTimeout(() => {
                btn.textContent = originalText;
            }, 2200);
        } finally {
            btn.disabled = false;
        }
    }

    function generateBibPdf(btn, isSingle = false, previewFirstSheetOnly = false) {
        if (!bibImageBase64) {
            alert('Silakan upload background gambar BIB terlebih dahulu.');
            return;
        }

        // Auto save preset silently
        saveBibPreset(true);

        const objects = bibCanvas.getObjects().filter(obj => obj.type === 'text' || obj.isQrCode);
        const textElements = objects.map(obj => {
            if (obj.isQrCode) {
                return {
                    type: 'qr',
                    text: '[qr]',
                    left: obj.left,
                    top: obj.top,
                    size: Math.round(obj.getScaledWidth()),
                    fontSize: Math.round(obj.getScaledWidth()),
                    fill: '#000000',
                    fontFamily: 'Helvetica',
                    fontWeight: 'normal',
                    fontStyle: 'normal',
                    originX: obj.originX,
                    originY: obj.originY,
                    angle: obj.angle || 0
                };
            }
            return {
                type: 'text',
                text: obj.originalText || obj.text,
                left: obj.left,
                top: obj.top,
                fontSize: obj.fontSize * obj.scaleX,
                fill: obj.fill,
                fontFamily: obj.customFontFamily || obj.fontFamily,
                fontWeight: obj.fontWeight,
                fontStyle: obj.fontStyle || 'normal',
                originX: obj.originX,
                originY: obj.originY,
                angle: obj.angle
            };
        });

        const impCfg = window.getBibImpositionConfig ? window.getBibImpositionConfig() : {
            paperSize: 'ORIGINAL',
            orientation: 'auto',
            rows: 1,
            cols: 1,
            mode: 'single',
            gapMm: 0,
            cropMarks: false
        };

        const effectiveImposition = isSingle
            ? {
                ...impCfg,
                mode: impCfg.mode === 'step-repeat' ? 'step-repeat' : 'single',
                rows: impCfg.mode === 'step-repeat' ? impCfg.rows : 1,
                cols: impCfg.mode === 'step-repeat' ? impCfg.cols : 1,
                previewFirstSheetOnly: false
            }
            : {
                ...impCfg,
                previewFirstSheetOnly: Boolean(previewFirstSheetOnly)
            };

        const bgScale = bibCanvas.backgroundImage.scaleX;
        const payload = {
            image_base64: bibImageBase64,
            bg_width: bibCanvas.backgroundImage.width,
            bg_height: bibCanvas.backgroundImage.height,
            scale: bgScale,
            texts: textElements,
            take_last: document.getElementById('bibTakeLast').value,
            prefix: document.getElementById('bibPrefix').value,
            auto_format_number: document.getElementById('bibAutoFormatNumber')?.checked ? 1 : 0,
            max_name_length: parseInt(document.getElementById('bibMaxNameLength')?.value || '0', 10) || 0,
            auto_format_name: document.getElementById('bibAutoFormatName')?.checked ? 1 : 0,
            overrides: window.bibOverrides || {},
            imposition: effectiveImposition
        };

        const attachPageFilters = () => {
            const filtersForm = document.getElementById('filtersForm');
            if (filtersForm) {
                const formData = new FormData(filtersForm);
                formData.forEach((value, key) => {
                    if (value !== '' && key !== 'payment_status' && key !== 'approval_status') {
                        payload[key] = value;
                    }
                });
            }
            const modalCatEl = document.getElementById('bibModalCategoryFilter');
            if (modalCatEl && modalCatEl.value !== '') {
                payload.category_id = modalCatEl.value;
            }
        };

        const isCustomMode = window.isBibCustomRangeActive && window.isBibCustomRangeActive();
        const customDataMode = window.getBibCustomDataMode ? window.getBibCustomDataMode() : 'without_data';

        if (isCustomMode && customDataMode === 'with_data') {
            if (isSingle) {
                if (!window.currentParticipantsList || window.currentParticipantsList.length === 0) {
                    alert('Tidak ada data peserta yang cocok pada rentang BIB ini.');
                    return;
                }
                const activeParticipant = window.currentParticipantsList[window.activeParticipantIndex];
                if (!activeParticipant) {
                    alert('Peserta aktif tidak ditemukan.');
                    return;
                }
                if (activeParticipant.is_virtual) {
                    payload.is_custom_range = true;
                    payload.custom_data_mode = 'without_data';
                    payload.custom_from = activeParticipant.virtual_num;
                    payload.custom_to = activeParticipant.virtual_num;
                    payload.custom_fields = window.bibCustomFields || {};
                } else {
                    payload.single_participant_id = activeParticipant.id;
                }
            } else {
                const customFromVal = document.getElementById('bibCustomFrom').value;
                const customToVal = document.getElementById('bibCustomTo').value;
                if (!customFromVal || !customToVal) {
                    alert('Silakan isi nomor BIB Mulai (From) dan Sampai (To).');
                    return;
                }
                const fromInt = parseInt(customFromVal, 10);
                const toInt = parseInt(customToVal, 10);
                if (toInt < fromInt) {
                    alert('Nomor BIB sampai dengan harus lebih besar atau sama dengan mulai dari.');
                    return;
                }
                payload.is_custom_range = true;
                payload.custom_data_mode = 'with_data';
                payload.custom_include_empty = Boolean(document.getElementById('bibCustomIncludeEmpty')?.checked);
                payload.custom_from = fromInt;
                payload.custom_to = toInt;
                payload.custom_fields = window.bibCustomFields || {};
                attachPageFilters();
            }
        } else if (isCustomMode) {
            const customFromVal = document.getElementById('bibCustomFrom').value;
            if (!customFromVal) {
                alert('Silakan isi nomor BIB mulai dari.');
                return;
            }
            payload.is_custom_range = true;
            payload.custom_data_mode = 'without_data';
            payload.custom_from = parseInt(customFromVal, 10);
            payload.custom_fields = window.bibCustomFields || {};
            
            if (isSingle) {
                payload.custom_to = parseInt(customFromVal, 10);
            } else {
                const customToVal = document.getElementById('bibCustomTo').value;
                if (!customToVal) {
                    alert('Silakan isi nomor BIB sampai dengan.');
                    return;
                }
                payload.custom_to = parseInt(customToVal, 10);
                if (payload.custom_to < payload.custom_from) {
                    alert('Nomor BIB sampai dengan harus lebih besar atau sama dengan mulai dari.');
                    return;
                }
            }
        } else {
            if (isSingle) {
                if (!window.currentParticipantsList || window.currentParticipantsList.length === 0) {
                    alert('Tidak ada data peserta yang aktif.');
                    return;
                }
                const activeParticipant = window.currentParticipantsList[window.activeParticipantIndex];
                if (!activeParticipant) {
                    alert('Peserta aktif tidak ditemukan.');
                    return;
                }
                payload.single_participant_id = activeParticipant.id;
            } else {
                attachPageFilters();
            }
        }

        const originalText = btn.innerHTML;
        btn.disabled = true;
        const spinnerColor = isSingle ? 'text-white' : 'text-slate-900';
        btn.innerHTML = `<svg class="animate-spin h-5 w-5 ${spinnerColor} inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses PDF...`;

        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '{{ csrf_token() }}';

        fetch(`{{ route('eo.events.participants.print-bib', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            if (res.success && res.download_url) {
                const link = document.createElement('a');
                link.href = res.download_url;
                link.download = res.filename || 'BIB.pdf';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                alert(res.message || 'Gagal menghasilkan PDF');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            console.error(err);
            alert('Terjadi kesalahan saat memproses PDF. Jika data sangat besar, coba filter sebagian peserta terlebih dahulu.');
        });
    }

    function initRightClick() {
        var tbody = document.getElementById('participantsTableBody');
        if (tbody) {
            tbody.removeEventListener('contextmenu', handleRowRightClick);
            tbody.addEventListener('contextmenu', handleRowRightClick);
        }
    }
    
    function handleRowRightClick(e) {
        var tr = e.target.closest('tr');
        if (!tr || !tr.hasAttribute('data-json')) return;
        
        e.preventDefault();
        
        try {
            var data = JSON.parse(tr.getAttribute('data-json'));
            if (typeof window.isBibEligibleParticipant === 'function' && !window.isBibEligibleParticipant(data)) {
                alert('Peserta ini belum berstatus Paid & Approved sehingga belum dapat dicetak BIB-nya.');
                return;
            }
            var catFilterEl = document.getElementById('bibModalCategoryFilter');
            if (catFilterEl) catFilterEl.value = '';
            openBibModal(data.id);
        } catch (err) {
            console.error("Right click load failed:", err);
        }
    }
    

    initRightClick();
    document.addEventListener('DOMContentLoaded', initRightClick);

</script>
@endpush
