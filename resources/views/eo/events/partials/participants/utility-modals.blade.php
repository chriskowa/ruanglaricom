<!-- WA Reminder Modal -->
<div id="waReminderModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeWaReminderModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-xl p-6">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h3 class="text-xl font-bold text-white flex items-center gap-2">
                            <svg class="w-6 h-6 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                            Kirim Kustom WA Reminder
                        </h3>
                        <p class="text-xs text-slate-400 mt-1">Kirim pesan WhatsApp kustom ke peserta terpilih.</p>
                    </div>
                    <button type="button" onclick="closeWaReminderModal()" class="text-slate-400 hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-300 mb-2">Templat Pesan</label>
                        <textarea id="waReminderMessage" rows="8" class="w-full bg-slate-900 border border-slate-700 rounded-xl p-4 text-sm text-slate-200 focus:outline-none focus:border-green-500 transition placeholder-slate-600 font-sans" placeholder="Tulis template pesan Anda di sini..."></textarea>
                    </div>

                    <!-- Placeholders list -->
                    <div class="p-4 bg-slate-900 rounded-xl border border-slate-700/50 space-y-2">
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Placeholder yang dapat digunakan:</span>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <span class="text-slate-300"><code class="text-green-400 font-mono bg-slate-950 px-1.5 py-0.5 rounded">{name}</code> : Nama Peserta</span>
                            <span class="text-slate-300"><code class="text-green-400 font-mono bg-slate-950 px-1.5 py-0.5 rounded">{event}</code> : Nama Event</span>
                            <span class="text-slate-300"><code class="text-green-400 font-mono bg-slate-950 px-1.5 py-0.5 rounded">{status}</code> : Status Transaksi</span>
                            <span class="text-slate-300"><code class="text-green-400 font-mono bg-slate-950 px-1.5 py-0.5 rounded">{link}</code> : Link Pembayaran</span>
                        </div>
                    </div>

                    <!-- Default Template suggestion buttons -->
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" onclick="setWaTemplate('pending')" class="px-3 py-1.5 bg-slate-700 hover:bg-slate-600 text-slate-300 hover:text-white rounded-lg text-xs font-bold transition">
                            Template Pending
                        </button>
                        <button type="button" onclick="setWaTemplate('failed')" class="px-3 py-1.5 bg-slate-700 hover:bg-slate-600 text-slate-300 hover:text-white rounded-lg text-xs font-bold transition">
                            Template Failed
                        </button>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-700/50">
                    <button type="button" onclick="closeWaReminderModal()" class="px-4 py-2 rounded-xl border border-slate-700 hover:bg-slate-800 text-slate-300 text-sm font-bold transition">
                        Batal
                    </button>
                    <button type="button" onclick="sendBulkWaReminder(this)" class="px-5 py-2 rounded-xl bg-green-500 hover:bg-green-400 text-slate-950 font-black text-sm transition flex items-center gap-2">
                        Kirim Reminder
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Resend Email Modal with Custom HTML -->
<div id="resendEmailModal" class="fixed inset-0 hidden" style="z-index: 100;" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" style="z-index: 100;" onclick="closeResendEmailModal()"></div>
    <div class="fixed inset-0 overflow-y-auto" style="z-index: 110;">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-xl p-6">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h3 class="text-xl font-bold text-white flex items-center gap-2">
                            <svg class="w-6 h-6 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                            Kirim Ulang Tiket / Konfirmasi
                        </h3>
                        <p class="text-xs text-slate-400 mt-1" id="resendEmailModalSubtitle">Kirim ulang email tiket dengan tambahan informasi kustom.</p>
                    </div>
                    <button type="button" onclick="closeResendEmailModal()" class="text-slate-400 hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-300 mb-2">Tambahan Info (HTML didukung)</label>
                        <textarea id="resendEmailCustomHtml" rows="6" class="w-full bg-slate-900 border border-slate-700 rounded-xl p-4 text-sm text-slate-200 focus:outline-none focus:border-blue-500 transition placeholder-slate-600 font-sans" placeholder="Tulis tambahan informasi di sini, misalnya info pengambilan Racepack. Contoh: <br><b>Info Pengambilan Racepack:</b><br>Tanggal: 1-2 Agustus 2026<br>Tempat: Kantor Utama" oninput="updateResendEmailPreview()"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-300 mb-2">Preview Tambahan Info:</label>
                        <div id="resendEmailHtmlPreview" class="w-full min-h-[60px] max-h-[150px] overflow-y-auto p-4 rounded-xl bg-slate-900 border border-slate-700 text-sm text-slate-200 prose prose-invert"></div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-700/50">
                    <button type="button" onclick="closeResendEmailModal()" class="px-4 py-2 rounded-xl border border-slate-700 hover:bg-slate-800 text-slate-300 text-sm font-bold transition">
                        Batal
                    </button>
                    <button type="button" onclick="executeResendEmail(this)" class="px-5 py-2 rounded-xl bg-blue-500 hover:bg-blue-400 text-white font-black text-sm transition flex items-center gap-2">
                        Kirim Tiket
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>


<div id="importCsvModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeImportCsvModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl">
                <form id="importCsvForm">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-white">Import Peserta via CSV</h3>
                            <button type="button" onclick="closeImportCsvModal()" class="text-slate-400 hover:text-white">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <div class="rounded-xl border border-slate-700 bg-slate-900/40 p-4 text-xs text-slate-300 space-y-2">
                            <div class="font-bold text-white">Kolom CSV</div>
                            <div class="text-slate-400">Wajib: name (dan jersey_size jika official jersey aktif). Opsional: group_key, pic_name, pic_email, pic_phone, category_id (otomatis ke kategori pertama jika kosong), email, phone, gender, id_card, address, emergency_contact_name, emergency_contact_number, payment_status (default pending), coupon_code, city, province, postal_code, date_of_birth, target_time, jersey_size, blood_type, bib_number (otomatis mengisi nomor BIB yang kosong berurutan).</div>
                            <div class="flex flex-wrap gap-2 pt-2">
                                <a href="{{ route('eo.events.participants.import-template', $event) }}" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-700 hover:bg-slate-600 text-white font-bold">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                    Download Template
                                </a>
                            </div>
                        </div>

                        <div class="mt-5 space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">File CSV</label>
                                <input id="importCsvFile" name="file" type="file" accept=".csv,text/csv" required class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm">
                            </div>

                            <div class="space-y-3 border-t border-slate-700 pt-3">
                                <label class="flex items-start gap-3 text-sm text-slate-200">
                                    <input id="importDryRun" type="checkbox" class="mt-1 w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500" checked>
                                    <span>
                                        <span class="font-bold text-white">Dry Run</span>
                                        <div class="text-xs text-slate-400">Validasi CSV tanpa menyimpan data.</div>
                                    </span>
                                </label>
                                <label class="flex items-start gap-3 text-sm text-slate-200">
                                    <input id="importSendPaidEmail" type="checkbox" class="mt-1 w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500" checked>
                                    <span>
                                        <span class="font-bold text-white">Jika Paid, kirim email otomatis</span>
                                        <div class="text-xs text-slate-400">Khusus transaksi berstatus paid.</div>
                                    </span>
                                </label>
                                <label class="flex items-start gap-3 text-sm text-slate-200">
                                    <input id="importUseQueue" type="checkbox" class="mt-1 w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500" checked>
                                    <span>
                                        <span class="font-bold text-white">Proses via Queue</span>
                                        <div class="text-xs text-slate-400">Disarankan agar tidak timeout (pastikan worker aktif).</div>
                                    </span>
                                </label>
                            </div>

                            <div id="importCsvResult" class="hidden rounded-xl border border-slate-700 bg-slate-900/40 p-4 text-sm text-slate-200"></div>
                        </div>
                    </div>
                    <div class="bg-slate-900/50 px-6 py-4 flex justify-end gap-3">
                        <button type="button" onclick="closeImportCsvModal()" class="px-4 py-2 rounded-lg border border-slate-600 text-slate-300 hover:bg-slate-700 text-sm font-bold">Batal</button>
                        <button id="btnImportCsvSubmit" type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold">Proses Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div id="participantsActionsModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 transition-opacity" style="background-color: rgba(2, 6, 23, 0.85);" onclick="closeParticipantsActionsModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative w-full sm:max-w-md transform overflow-hidden rounded-lg bg-slate-900 border border-slate-800 text-left shadow-xl transition-all">
                <div class="px-5 py-3.5 border-b border-slate-800 flex items-center justify-between">
                    <div class="text-white font-semibold text-sm">Menu Aksi Peserta</div>
                    <button type="button" onclick="closeParticipantsActionsModal()" aria-label="Tutup Menu Aksi Peserta" class="text-slate-300 hover:text-white p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <div class="p-4 space-y-4 max-h-[75vh] overflow-y-auto">
                    <!-- Manajemen Data -->
                    <div>
                        <div class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2 px-1">Manajemen Peserta</div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="closeParticipantsActionsModal(); openAddParticipantModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                + Tambah Peserta
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); openImportCsvModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Import CSV
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); openQrScanModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Scan QR
                            </button>
                            <a href="{{ route('eo.events.participants.export', $event) }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="export-link-btn w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors block">
                                Export CSV
                            </a>
                            <button type="button" onclick="closeParticipantsActionsModal(); openBibModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Desain &amp; Cetak BIB
                            </button>
                            <a href="{{ route('events.bib-check', $event->slug) }}" target="_blank" rel="noopener" onclick="closeParticipantsActionsModal()" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors block">
                                Layar BIB Check
                            </a>
                            <button type="button" onclick="closeParticipantsActionsModal(); openStaticExportModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-lime-300 border border-slate-700 text-xs font-semibold text-left transition-colors">
                                Generate HTML Statis (Report &amp; BIB Check)
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); openDoorprizeModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Doorprize
                            </button>
                        </div>
                    </div>

                    <!-- Komunikasi & Laporan -->
                    <div class="border-t border-slate-800 pt-3">
                        <div class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2 px-1">Komunikasi &amp; Laporan</div>
                        <div class="space-y-2">
                            <a href="{{ route('eo.events.community.index', $event) }}" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors block">
                                Komunitas Event
                            </a>
                            <button type="button" onclick="closeParticipantsActionsModal(); copyReportLink();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Salin Link Laporan
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); regenerateReportLink(this);" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-amber-300 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Buat Ulang Link Laporan
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); openRacepackReminderModal('unpicked_paid');" class="w-full px-3 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold text-left transition-colors">
                                Reminder Email Race Pack (Bertahap)
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); sendBulkPendingReminder(this);" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border border-slate-700 text-xs font-medium text-left transition-colors">
                                Kirim Pengingat Pending (&gt; 1 Hari)
                            </button>
                        </div>
                    </div>

                    <!-- Pembersihan Data -->
                    <div class="border-t border-slate-800 pt-3">
                        <div class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2 px-1">Pembersihan Data</div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="closeParticipantsActionsModal(); clearParticipants(this, false);" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-rose-950 text-slate-200 hover:text-rose-200 border border-slate-700 hover:border-rose-800 text-xs font-medium text-left transition-colors">
                                Hapus Non-Paid
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); clearParticipants(this, true);" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-rose-950 text-rose-300 border border-slate-700 hover:border-rose-800 text-xs font-medium text-left transition-colors">
                                Hapus Semua Peserta
                            </button>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-950 px-4 py-3 flex justify-end border-t border-slate-800">
                    <button type="button" onclick="closeParticipantsActionsModal()" class="px-3.5 py-1.5 rounded-md border border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700 text-xs font-semibold">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- QR Scan Modal -->
<div id="qrScanModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeQrScanModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-white">Scan QR Pickup</h3>
                        <button type="button" onclick="closeQrScanModal()" class="text-slate-400 hover:text-white">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="rounded-2xl overflow-hidden border border-slate-700 bg-black relative">
                        <video id="qrVideo" class="w-full h-72 object-cover" playsinline muted></video>
                        <div class="absolute inset-0 pointer-events-none">
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="w-48 h-48 border-2 border-yellow-400/70 rounded-2xl"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-2">
                        <div id="qrScanMsg" class="text-sm text-slate-300"></div>
                        <div class="text-xs text-slate-500">Arahkan kamera ke QR dari email tiket (format: TICKET-...)</div>
                    </div>
                </div>
                <div class="bg-slate-900/50 px-6 py-4 flex justify-end gap-3">
                    <button type="button" id="btnQrStart" onclick="startQrScan()" class="px-4 py-2 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-sm font-bold">Start</button>
                    <button type="button" id="btnQrStop" onclick="stopQrScan()" class="px-4 py-2 rounded-lg bg-slate-700 hover:bg-slate-600 text-white text-sm font-bold">Stop</button>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $staticPublishedStatus = app(\App\Services\StaticEventExportService::class)->getPublishedStatus($event);
@endphp

<!-- Static HTML + JSON Export & Publish Modal -->
<div id="staticExportModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="static-export-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-950/90" onclick="closeStaticExportModal()"></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-xl bg-slate-900 border border-slate-800 rounded-lg overflow-hidden shadow-sm">
            <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <h3 id="static-export-title" class="text-base font-bold text-white">Generate HTML Statis &amp; JSON</h3>
                    <p class="text-xs text-slate-300 mt-0.5">Lepas dari beban PHP &amp; database live (tahan lonjakan trafik dan tetap jalan saat offline).</p>
                </div>
                <button type="button" onclick="closeStaticExportModal()" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition-colors">
                    Tutup
                </button>
            </div>

            <div class="p-6 space-y-5">
                <!-- Publish Static HTTPS Links (Zero PHP) -->
                <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="text-sm font-semibold text-white">Publish ke Link Statis HTTPS (Disarankan untuk Kamera QR)</div>
                            <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                Menyimpan file HTML, JSON, dan gambar desain BIB di folder statis server. Dilayani langsung oleh web server (0 PHP, 0 MySQL) dan kamera HP/webcam langsung bisa dipakai.
                            </p>
                        </div>
                        <button type="button" id="btnPublishStaticAll" onclick="publishStaticHtmlNow('all')" class="shrink-0 px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition-colors">
                            Generate &amp; Publish
                        </button>
                    </div>

                    <div id="staticPublishFeedback" class="hidden text-xs rounded-md px-3 py-2 border"></div>

                    <div class="space-y-2.5 pt-2 border-t border-slate-800">
                        <!-- Report Static Link Row -->
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-slate-200">Link Report Statis (Hybrid Sync Antar Petugas)</span>
                                <span id="staticReportUpdated" class="font-mono text-slate-400">{{ $staticPublishedStatus['report_updated_at'] ? 'Update: ' . $staticPublishedStatus['report_updated_at'] : 'Belum digenerate' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" id="staticReportUrlInput" readonly value="{{ $staticPublishedStatus['report_url'] ?? '' }}" placeholder="Klik Generate & Publish untuk membuat link" class="flex-1 bg-slate-900 border border-slate-800 rounded-md px-3 py-1.5 text-xs font-mono text-slate-200 focus:outline-none">
                                <button type="button" onclick="copyStaticUrl('staticReportUrlInput', this)" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition-colors">Salin</button>
                                <a id="staticReportOpenLink" href="{{ $staticPublishedStatus['report_url'] ?? '#' }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition-colors {{ empty($staticPublishedStatus['report_url']) ? 'pointer-events-none opacity-40' : '' }}">Buka</a>
                            </div>
                        </div>

                        <!-- BIB Check Static Link Row -->
                        <div class="space-y-1">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="font-semibold text-slate-200">Link BIB Check Statis (Publik · 0 PII · Gambar BIB Tertanam)</span>
                                <span id="staticBibUpdated" class="font-mono text-slate-400">{{ $staticPublishedStatus['bib_updated_at'] ? 'Update: ' . $staticPublishedStatus['bib_updated_at'] : 'Belum digenerate' }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" id="staticBibUrlInput" readonly value="{{ $staticPublishedStatus['bib_url'] ?? '' }}" placeholder="Klik Generate & Publish untuk membuat link" class="flex-1 bg-slate-900 border border-slate-800 rounded-md px-3 py-1.5 text-xs font-mono text-slate-200 focus:outline-none">
                                <button type="button" onclick="copyStaticUrl('staticBibUrlInput', this)" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition-colors">Salin</button>
                                <a id="staticBibOpenLink" href="{{ $staticPublishedStatus['bib_url'] ?? '#' }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition-colors {{ empty($staticPublishedStatus['bib_url']) ? 'pointer-events-none opacity-40' : '' }}">Buka</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Direct Download to Device -->
                <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 space-y-3">
                    <div>
                        <div class="text-sm font-semibold text-white">Unduh File HTML ke Laptop / Flashdisk (100% Offline)</div>
                        <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                            Satu file HTML mandiri (data JSON dan desain BIB tertanam). Cocok untuk backup darurat, scanner QR USB, atau upload ke Cloudflare Pages.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <a href="{{ route('eo.events.participants.static-export.download', ['event' => $event, 'type' => 'report']) }}" class="px-3.5 py-2.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs font-semibold text-center transition-colors block">
                            Unduh HTML Report Offline
                        </a>
                        <a href="{{ route('eo.events.participants.static-export.download', ['event' => $event, 'type' => 'bib-check']) }}" class="px-3.5 py-2.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs font-semibold text-center transition-colors block">
                            Unduh HTML BIB Check Offline
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openImportCsvModal() {
        var modal = document.getElementById('importCsvModal');
        if (modal) modal.classList.remove('hidden');
        var resultEl = document.getElementById('importCsvResult');
        if (resultEl) {
            resultEl.classList.add('hidden');
            resultEl.innerHTML = '';
        }
    }

    function closeImportCsvModal() {
        var modal = document.getElementById('importCsvModal');
        if (modal) modal.classList.add('hidden');
    }

    function openParticipantsActionsModal() {
        var modal = document.getElementById('participantsActionsModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeParticipantsActionsModal() {
        var modal = document.getElementById('participantsActionsModal');
        if (modal) modal.classList.add('hidden');
    }

    window.openImportCsvModal = openImportCsvModal;
    window.closeImportCsvModal = closeImportCsvModal;
    window.openParticipantsActionsModal = openParticipantsActionsModal;
    window.closeParticipantsActionsModal = closeParticipantsActionsModal;

    function openStaticExportModal() {
        var modal = document.getElementById('staticExportModal');
        if (modal) modal.classList.remove('hidden');
    }
    function closeStaticExportModal() {
        var modal = document.getElementById('staticExportModal');
        if (modal) modal.classList.add('hidden');
    }
    function copyStaticUrl(inputId, btn) {
        var input = document.getElementById(inputId);
        if (!input || !input.value) return;
        navigator.clipboard?.writeText(input.value).then(function () {
            if (!btn) return;
            var prev = btn.textContent;
            btn.textContent = 'Tersalin';
            setTimeout(function () { btn.textContent = prev; }, 1400);
        }).catch(function () {
            input.select();
            document.execCommand('copy');
        });
    }
    function publishStaticHtmlNow(type) {
        var btn = document.getElementById('btnPublishStaticAll');
        var fb = document.getElementById('staticPublishFeedback');
        var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var prevText = btn ? btn.textContent : '';
        if (btn) { btn.disabled = true; btn.textContent = 'Memproses...'; }
        if (fb) { fb.classList.add('hidden'); }

        fetch('{{ route('eo.events.participants.static-export.publish', $event, false) }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ type: type || 'all' })
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); })
        .then(function (res) {
            if (!res.ok || !res.data || !res.data.success) {
                throw new Error((res.data && res.data.message) ? res.data.message : 'Gagal generate HTML statis.');
            }
            var st = res.data.status || {};
            var repIn = document.getElementById('staticReportUrlInput');
            var repLink = document.getElementById('staticReportOpenLink');
            var repUpd = document.getElementById('staticReportUpdated');
            var bibIn = document.getElementById('staticBibUrlInput');
            var bibLink = document.getElementById('staticBibOpenLink');
            var bibUpd = document.getElementById('staticBibUpdated');

            if (st.report_url && repIn && repLink) {
                repIn.value = st.report_url;
                repLink.href = st.report_url;
                repLink.classList.remove('pointer-events-none', 'opacity-40');
                if (repUpd) repUpd.textContent = 'Update: ' + (st.report_updated_at || 'Baru saja');
            }
            if (st.bib_url && bibIn && bibLink) {
                bibIn.value = st.bib_url;
                bibLink.href = st.bib_url;
                bibLink.classList.remove('pointer-events-none', 'opacity-40');
                if (bibUpd) bibUpd.textContent = 'Update: ' + (st.bib_updated_at || 'Baru saja');
            }
            if (fb) {
                fb.className = 'text-xs rounded-md px-3 py-2 border bg-slate-900 border-slate-700 text-lime-300 font-medium';
                fb.textContent = res.data.message || 'Berhasil digenerate.';
                fb.classList.remove('hidden');
            }
        })
        .catch(function (err) {
            if (fb) {
                fb.className = 'text-xs rounded-md px-3 py-2 border bg-rose-950 border-rose-800 text-rose-200 font-medium';
                fb.textContent = err.message || 'Gagal generate HTML statis.';
                fb.classList.remove('hidden');
            }
        })
        .finally(function () {
            if (btn) { btn.disabled = false; btn.textContent = prevText; }
        });
    }
    window.openStaticExportModal = openStaticExportModal;
    window.closeStaticExportModal = closeStaticExportModal;
    window.copyStaticUrl = copyStaticUrl;
    window.publishStaticHtmlNow = publishStaticHtmlNow;

    (function () {
        var form = document.getElementById('importCsvForm');
        if (!form) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var fileInput = document.getElementById('importCsvFile');
            var btn = document.getElementById('btnImportCsvSubmit');
            var resultEl = document.getElementById('importCsvResult');
            var tokenMeta = document.querySelector('meta[name="csrf-token"]');
            var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';

            var file = fileInput && fileInput.files ? fileInput.files[0] : null;
            if (!file) {
                alert('Pilih file CSV terlebih dahulu.');
                return;
            }

            var original = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<svg class="w-4 h-4 animate-spin mr-2 inline-block" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...';
            }

            var fd = new FormData();
            fd.append('file', file);
            fd.append('dry_run', document.getElementById('importDryRun') && document.getElementById('importDryRun').checked ? '1' : '0');
            fd.append('send_email_if_paid', document.getElementById('importSendPaidEmail') && document.getElementById('importSendPaidEmail').checked ? '1' : '0');
            fd.append('use_queue', document.getElementById('importUseQueue') && document.getElementById('importUseQueue').checked ? '1' : '0');

            fetch('{{ route('eo.events.participants.import-csv', $event, false) }}', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json'
                },
                body: fd
            })
            .then(function (r) {
                return r.json().catch(function () {
                    return { success: false, message: 'Gagal mengurai respons server.' };
                }).then(function (data) {
                    data.__status = r.status;
                    return data;
                });
            })
            .then(function (data) {
                if (!resultEl) return;
                resultEl.classList.remove('hidden');

                var summary = data.summary || {};
                var lines = [];
                lines.push('<div class="font-bold text-white mb-2">Hasil Import</div>');
                lines.push('<div class="text-xs text-slate-300 space-y-1">');
                lines.push('<div>Rows: <span class="font-bold">'+(typeof summary.rows !== 'undefined' ? summary.rows : '-')+'</span></div>');
                lines.push('<div>Groups: <span class="font-bold">'+(typeof summary.groups !== 'undefined' ? summary.groups : '-')+'</span></div>');
                lines.push('<div>Created Transactions: <span class="font-bold">'+(typeof summary.created_transactions !== 'undefined' ? summary.created_transactions : 0)+'</span></div>');
                lines.push('<div>Created Participants: <span class="font-bold">'+(typeof summary.created_participants !== 'undefined' ? summary.created_participants : 0)+'</span></div>');
                lines.push('<div>Emailed Paid: <span class="font-bold">'+(typeof summary.emailed_paid !== 'undefined' ? summary.emailed_paid : 0)+'</span></div>');
                lines.push('<div>Skipped Existing: <span class="font-bold">'+(typeof summary.skipped_existing !== 'undefined' ? summary.skipped_existing : 0)+'</span></div>');
                lines.push('<div>Errors: <span class="font-bold text-red-300">'+(typeof summary.errors !== 'undefined' ? summary.errors : 0)+'</span></div>');
                lines.push('</div>');

                if (Array.isArray(data.errors) && data.errors.length) {
                    lines.push('<div class="mt-3 text-xs text-red-200 font-bold">Contoh Error (maks 10):</div>');
                    lines.push('<ul class="mt-2 text-xs text-red-200 list-disc pl-5 space-y-1">');
                    data.errors.slice(0, 10).forEach(function (er) {
                        var row = (er && typeof er.row !== 'undefined') ? er.row : '-';
                        var msg = (er && typeof er.message !== 'undefined') ? er.message : 'Error';
                        lines.push('<li>Row '+row+': '+msg+'</li>');
                    });
                    lines.push('</ul>');
                }

                resultEl.innerHTML = lines.join('');

                if (data.success && !data.dry_run) {
                    var submitBtn = document.querySelector('#filtersForm button[type="submit"]');
                    if (submitBtn) submitBtn.click();
                }

                if (!data.success && data.__status === 422 && !data.errors) {
                    alert(data.message || 'Import gagal.');
                }
            })
            .catch(function () {
                alert('Terjadi kesalahan saat import CSV.');
            })
            .finally(function () {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = original;
                }
            });
        });
    })();


    window.openWaReminderModal = function() {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            alert('Silakan pilih minimal 1 peserta terlebih dahulu.');
            return;
        }
        
        // Default to pending template
        setWaTemplate('pending');
        
        document.getElementById('waReminderModal').classList.remove('hidden');
    };

    window.closeWaReminderModal = function() {
        document.getElementById('waReminderModal').classList.add('hidden');
    };

    window.setWaTemplate = function(type) {
        const textarea = document.getElementById('waReminderMessage');
        if (type === 'pending') {
            textarea.value = `Halo {name},\n\nKami mengingatkan bahwa pendaftaran Anda untuk event *{event}* masih berstatus *{status}*.\n\nMohon segera selesaikan pembayaran melalui link berikut agar tiket Anda aman:\n{link}\n\nTerima kasih! 🏃‍♂️`;
        } else if (type === 'failed') {
            textarea.value = `Halo {name},\n\nKami menginformasikan bahwa pembayaran pendaftaran Anda untuk event *{event}* terdeteksi *{status}* (Gagal/Kedaluwarsa).\n\nSilakan lakukan pendaftaran ulang atau lanjutkan pembayaran di link berikut:\n{link}\n\nJika butuh bantuan hubungi CS kami. Terima kasih!`;
        }
    };

    window.sendBulkWaReminder = function(btn) {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        const message = document.getElementById('waReminderMessage').value.trim();
        
        if (selected.length === 0) return;
        if (!message) {
            alert('Pesan reminder tidak boleh kosong.');
            return;
        }

        if (!confirm(`Kirim kustom WhatsApp reminder ke ${selected.length} peserta terpilih?`)) return;

        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin h-5 w-5 text-slate-950 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...`;

        fetch(`{{ route('eo.events.remind-whatsapp-custom', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                participant_ids: selected,
                message: message
            })
        })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            if (res.success) {
                alert(res.message);
                closeWaReminderModal();
                window.location.reload();
            } else {
                alert(res.message || 'Gagal mengirim reminder');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            console.error(err);
            alert('Terjadi kesalahan saat mengirim reminder');
        });
    };


    window.resendTarget = null;

    window.openResendEmailModal = function(type, data, displayLabel) {
        window.resendTarget = { type: type, data: data };
        const subtitle = document.getElementById('resendEmailModalSubtitle');
        if (subtitle) {
            if (type === 'single') {
                subtitle.textContent = `Kirim ulang email tiket ke peserta: ${displayLabel}`;
            } else {
                subtitle.textContent = `Kirim ulang email tiket ke ${displayLabel} peserta terpilih`;
            }
        }
        document.getElementById('resendEmailCustomHtml').value = '';
        document.getElementById('resendEmailHtmlPreview').innerHTML = '';
        document.getElementById('resendEmailModal').classList.remove('hidden');
    };

    window.closeResendEmailModal = function() {
        document.getElementById('resendEmailModal').classList.add('hidden');
        window.resendTarget = null;
    };

    window.updateResendEmailPreview = function() {
        const val = document.getElementById('resendEmailCustomHtml').value;
        document.getElementById('resendEmailHtmlPreview').innerHTML = val;
    };

    window.executeResendEmail = function(btn) {
        if (!window.resendTarget) return;

        const customHtml = document.getElementById('resendEmailCustomHtml').value;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin h-5 w-5 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...`;

        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = tokenMeta ? tokenMeta.getAttribute('content') : '{{ csrf_token() }}';

        if (window.resendTarget.type === 'single') {
            const url = '{{ route("eo.events.participants.resend-email", $event, false) }}';
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    participant_id: window.resendTarget.data,
                    custom_html: customHtml
                })
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (res.success) {
                    alert(res.message);
                    closeResendEmailModal();
                    closeDetailModal();
                } else {
                    alert(res.message || 'Gagal mengirim email');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                console.error(err);
                alert('Terjadi kesalahan saat mengirim email');
            });
        } else if (window.resendTarget.type === 'bulk') {
            const url = '{{ route("eo.events.participants.resend-email-bulk", $event, false) }}';
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    participant_ids: window.resendTarget.data,
                    custom_html: customHtml
                })
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (res.success) {
                    alert(res.message);
                    closeResendEmailModal();
                    window.location.reload();
                } else {
                    alert(res.message || 'Gagal mengirim email konfirmasi');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                console.error(err);
                alert('Terjadi kesalahan saat mengirim email konfirmasi');
            });
        }
    };
</script>
@endpush
