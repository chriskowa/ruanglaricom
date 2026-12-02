<!-- Add Participant Modal -->
<div id="addParticipantModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeAddParticipantModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl">
                <form id="addParticipantForm" method="POST" action="{{ route('eo.events.participants.store', $event) }}">
                    @csrf
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-white">Tambah Peserta Manual</h3>
                            <button type="button" onclick="closeAddParticipantModal()" class="text-slate-400 hover:text-white">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <div id="addParticipantAjaxError" class="hidden mb-4 rounded-md border border-rose-700/60 bg-rose-950 p-3 text-sm text-rose-200"></div>

                        @if ($errors->any())
                            <div class="mb-4 rounded-lg border border-red-500/40 bg-red-900/20 p-3 text-sm text-red-200">
                                <div class="font-bold mb-1">Periksa kembali input:</div>
                                <ul class="list-disc pl-5 space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="add_name" class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap</label>
                                <input id="add_name" name="name" value="{{ old('name') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="Nama peserta">
                            </div>
                            <div>
                                <label for="add_bib_name" class="block text-xs font-medium text-slate-300 mb-1">Nama di BIB (Opsional)</label>
                                <input id="add_bib_name" name="bib_name" value="{{ old('bib_name') }}" maxlength="30" class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="Kosongkan untuk pakai nama lengkap (maks. 30 karakter)">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Gender</label>
                                <select name="gender" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                                    <option value="">-</option>
                                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Email</label>
                                <input name="email" type="email" value="{{ old('email') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="email@domain.com">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Nomor Telepon</label>
                                <input name="phone" value="{{ old('phone') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="08xxxxxxxxxx">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">ID Card (Opsional)</label>
                                <input name="id_card" value="{{ old('id_card') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="Nomor identitas (opsional)">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-slate-400 mb-1">Alamat</label>
                                <textarea name="address" required maxlength="500" rows="3" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="Alamat peserta">{{ old('address') }}</textarea>
                            </div>
                            <div>
                                <label for="add_category_id" class="block text-xs font-medium text-slate-300 mb-1">Kategori</label>
                                <select id="add_category_id" name="category_id" required class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white text-sm focus:border-lime-400 focus:outline-none">
                                    <option value="" data-price="0">Pilih kategori</option>
                                    @foreach($event->categories as $cat)
                                        @php
                                            $catActivePrice = (int) ($cat->price_regular ?? 0);
                                            if ((int) ($cat->price_early ?? 0) > 0 && (!$cat->early_bird_end_at || now()->lte($cat->early_bird_end_at))) {
                                                $catActivePrice = (int) $cat->price_early;
                                            } elseif ($catActivePrice === 0 && (int) ($cat->price_late ?? 0) > 0) {
                                                $catActivePrice = (int) $cat->price_late;
                                            }
                                        @endphp
                                        <option value="{{ $cat->id }}" data-price="{{ $catActivePrice }}" {{ (string) old('category_id') === (string) $cat->id ? 'selected' : '' }}>
                                            {{ $cat->name }} — Rp {{ number_format($catActivePrice, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-medium text-slate-400">BIB Number</label>
                                    <div class="flex gap-2 text-xs">
                                        <button type="button" onclick="document.getElementById('add_bib_number').value='{{ $nextBibNumber }}'" class="text-yellow-500 hover:text-yellow-400 cursor-pointer">Auto</button>
                                        <button type="button" onclick="document.getElementById('add_bib_number').value=''" class="text-slate-500 hover:text-slate-300 cursor-pointer">Clear</button>
                                    </div>
                                </div>
                                <input id="add_bib_number" name="bib_number" value="{{ old('bib_number', $nextBibNumber) }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none font-mono text-yellow-400" placeholder="Auto (or manual)">
                            </div>
                            <div>
                                <label for="add_coupon_id" class="block text-xs font-medium text-slate-300 mb-1">Kupon (Opsional)</label>
                                <select id="add_coupon_id" name="coupon_id" class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white text-sm focus:border-lime-400 focus:outline-none">
                                    <option value="" data-type="" data-value="0">-- Pilih Kupon --</option>
                                    @foreach($coupons as $coupon)
                                        <option value="{{ $coupon->id }}" data-type="{{ $coupon->type }}" data-value="{{ (float) $coupon->value }}" {{ old('coupon_id') == $coupon->id ? 'selected' : '' }}>
                                            {{ $coupon->code }} ({{ $coupon->type == 'percent' ? (float)$coupon->value . '%' : 'Rp ' . number_format($coupon->value, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Tanggal Lahir</label>
                                <input name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Target Time (HH:MM:SS)</label>
                                <input name="target_time" value="{{ old('target_time') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="01:30:00">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Jersey Size</label>
                                <input name="jersey_size" value="{{ old('jersey_size') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="S / M / L / XL">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Golongan Darah</label>
                                <select name="blood_type" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                                    <option value="">Pilih Golongan Darah</option>
                                    <option value="A" {{ old('blood_type') == 'A' ? 'selected' : '' }}>A</option>
                                    <option value="B" {{ old('blood_type') == 'B' ? 'selected' : '' }}>B</option>
                                    <option value="AB" {{ old('blood_type') == 'AB' ? 'selected' : '' }}>AB</option>
                                    <option value="O" {{ old('blood_type') == 'O' ? 'selected' : '' }}>O</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Emergency Contact Name</label>
                                <input name="emergency_contact_name" value="{{ old('emergency_contact_name') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-slate-400 mb-1">Emergency Contact Number</label>
                                <input name="emergency_contact_number" value="{{ old('emergency_contact_number') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="08xxxxxxxxxx">
                            </div>
                            <!-- Metode Pembayaran Offline / Midtrans QRIS -->
                            <div class="md:col-span-2 border-t border-slate-700 pt-4 mt-1 space-y-3">
                                <div>
                                    <span class="block text-xs font-semibold text-slate-200 uppercase tracking-wider mb-2">Metode Pembayaran</span>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <label class="add-pay-option flex items-start gap-3 p-3 rounded-md bg-slate-950 border border-lime-400 cursor-pointer transition" data-pay-card="manual">
                                            <input type="radio" name="payment_mode" value="manual" checked class="mt-0.5 accent-lime-400 cursor-pointer">
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-white">Manual / Tunai</span>
                                                <span class="block text-xs text-slate-300 mt-0.5">Langsung lunas dan kirim e-ticket sekarang.</span>
                                            </span>
                                        </label>

                                        <label class="add-pay-option flex items-start gap-3 p-3 rounded-md bg-slate-900 border border-slate-700 hover:border-slate-500 cursor-pointer transition" data-pay-card="midtrans_qris">
                                            <input type="radio" name="payment_mode" value="midtrans_qris" class="mt-0.5 accent-lime-400 cursor-pointer">
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-white">Midtrans QRIS / Online</span>
                                                <span class="block text-xs text-slate-300 mt-0.5">Buat QRIS &amp; link bayar untuk peserta. E-ticket terkirim otomatis saat lunas.</span>
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                <div id="addMidtransFeePreview" class="hidden rounded-md bg-slate-950 border border-slate-800 p-3.5 text-xs space-y-1.5">
                                    <div class="flex items-center justify-between text-slate-300">
                                        <span>Harga Kategori</span>
                                        <span id="previewTicketPrice" class="font-mono text-white">Rp 0</span>
                                    </div>
                                    <div id="previewDiscountRow" class="hidden flex items-center justify-between text-slate-300">
                                        <span>Diskon Kupon</span>
                                        <span id="previewDiscountAmount" class="font-mono text-lime-400">- Rp 0</span>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-300">
                                        <span>Biaya Platform (ke Peserta)</span>
                                        <span id="previewPlatformFee" class="font-mono text-white">Rp {{ number_format((int) ($event->platform_fee ?? 0), 0, ',', '.') }}</span>
                                    </div>
                                    <div class="pt-2 mt-1 border-t border-slate-800 flex items-center justify-between text-sm font-bold">
                                        <span class="text-white">Total Tagihan QRIS</span>
                                        <span id="previewTotalAmount" class="font-mono text-lime-400">Rp 0</span>
                                    </div>
                                    <p id="previewFreeNote" class="hidden text-xs text-amber-300 pt-1">
                                        Nominal Rp 0 (gratis / diskon 100%). Transaksi akan langsung dicatat lunas tanpa Midtrans.
                                    </p>
                                </div>
                            </div>

                            <div class="md:col-span-2 space-y-3 border-t border-slate-700 pt-3 mt-1">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="use_queue" name="use_queue" type="checkbox" value="1" class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500 focus:ring-yellow-500 focus:ring-offset-slate-800">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="use_queue" class="font-medium text-white">Kirim Notifikasi via Queue (Background Process)</label>
                                        <p class="text-slate-400 text-xs">Centang jika ingin proses simpan lebih cepat. Email akan dikirim di latar belakang (pastikan worker aktif).</p>
                                    </div>
                                </div>
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="send_whatsapp" name="send_whatsapp" type="checkbox" value="1" checked class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500 focus:ring-yellow-500 focus:ring-offset-slate-800">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="send_whatsapp" class="font-medium text-white">Kirim Notifikasi WhatsApp</label>
                                        <p class="text-slate-400 text-xs">Uncheck jika tidak ingin mengirim notifikasi WhatsApp ke peserta.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-900 px-6 py-4 border-t border-slate-800 flex justify-end gap-3">
                        <button type="button" onclick="closeAddParticipantModal()" class="px-4 py-2 rounded-md border border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700 text-sm font-semibold cursor-pointer">Batal</button>
                        <button type="submit" id="btnAddParticipantSubmit" class="px-5 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-sm font-bold cursor-pointer transition">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Offline Midtrans QRIS / Snap Payment Modal -->
<div id="offlinePaymentModal" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="opmTitle">
    <div class="fixed inset-0 bg-slate-950/85" onclick="closeOfflinePaymentModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end sm:items-center justify-center p-3 sm:p-4">
            <div class="relative w-full max-w-md rounded-lg bg-slate-900 border border-slate-800 text-left shadow-xl overflow-hidden">
                <!-- Header -->
                <div class="px-5 py-4 border-b border-slate-800 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 id="opmTitle" class="text-base font-bold text-white">Pembayaran Midtrans</h3>
                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                            <span id="opmRef" class="text-xs font-mono text-slate-300">-</span>
                            <span id="opmStatusBadge" class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-950 text-amber-300 border border-amber-700">Menunggu Pembayaran</span>
                            <span id="opmSandboxBadge" class="hidden px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-800 text-slate-300">SANDBOX</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeOfflinePaymentModal()" aria-label="Tutup modal pembayaran"
                            class="w-9 h-9 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-600 text-slate-300 hover:text-white flex items-center justify-center transition cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto">
                    <div id="opmErrorBox" class="hidden rounded-md bg-rose-950 border border-rose-800 p-3 text-xs text-rose-200"></div>

                    <!-- Participant & Total Summary -->
                    <div class="rounded-md bg-slate-950 border border-slate-800 p-4 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div id="opmParticipantName" class="text-sm font-bold text-white truncate">-</div>
                                <div id="opmParticipantMeta" class="text-xs text-slate-300 truncate mt-0.5">-</div>
                            </div>
                            <span id="opmCategoryName" class="px-2 py-0.5 rounded bg-slate-800 text-xs font-semibold text-slate-200 shrink-0">-</span>
                        </div>

                        <div class="pt-2 border-t border-slate-800 space-y-1 text-xs">
                            <div class="flex justify-between text-slate-300">
                                <span>Harga Tiket</span>
                                <span id="opmBaseAmount" class="font-mono text-white">Rp 0</span>
                            </div>
                            <div id="opmDiscountRow" class="hidden flex justify-between text-slate-300">
                                <span>Diskon Kupon</span>
                                <span id="opmDiscountAmount" class="font-mono text-lime-400">- Rp 0</span>
                            </div>
                            <div class="flex justify-between text-slate-300">
                                <span>Biaya Platform</span>
                                <span id="opmAdminFee" class="font-mono text-white">Rp 0</span>
                            </div>
                            <div class="pt-1.5 border-t border-slate-800 flex items-baseline justify-between">
                                <span class="text-xs font-semibold text-slate-200">Total Tagihan</span>
                                <span id="opmFinalAmount" class="text-xl font-bold font-mono text-lime-400">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Paid Success Banner -->
                    <div id="opmPaidBanner" class="hidden rounded-md bg-slate-950 border border-lime-500/60 p-4 text-center space-y-1.5">
                        <div class="text-sm font-bold text-lime-400">Pembayaran Lunas</div>
                        <p class="text-xs text-slate-200 leading-relaxed">Transaksi sudah diverifikasi oleh Midtrans. E-ticket sedang dikirim otomatis ke email dan WhatsApp peserta.</p>
                    </div>

                    <!-- Fallback Notice (shown only when Core API QRIS fell back to Snap) -->
                    <div id="opmFallbackNotice" class="hidden rounded-md bg-slate-950 border border-slate-700 p-3 text-xs text-slate-300 leading-relaxed">
                        Mode <span class="font-semibold text-white">Midtrans Snap Link</span> aktif. Peserta dapat scan QR di bawah atau klik link untuk membayar lewat QRIS, Virtual Account, atau e-wallet.
                    </div>

                    <!-- Scannable QR Box -->
                    <div id="opmQrSection" class="space-y-3">
                        <div class="rounded-md bg-white p-4 flex flex-col items-center justify-center">
                            <img id="opmQrImg" src="" alt="QRIS Pembayaran Midtrans" class="hidden w-56 h-56 object-contain">
                            <div id="opmQrCanvas" class="hidden flex items-center justify-center"></div>
                            <div id="opmQrLoading" class="hidden py-10 text-xs font-semibold text-slate-700">Menyiapkan kode QR...</div>
                        </div>
                        <p id="opmQrHint" class="text-xs text-slate-300 text-center leading-relaxed">
                            Scan QRIS menggunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking.
                        </p>
                        <div id="opmExpiryWrap" class="text-center text-xs text-slate-400 font-mono"></div>
                    </div>

                    <!-- Action Buttons -->
                    <div id="opmActionsWrap" class="space-y-2.5 pt-1">
                        <div class="grid grid-cols-2 gap-2.5">
                            <a id="opmBtnWa" href="#" target="_blank" rel="noopener"
                               class="min-h-[42px] px-3 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs flex items-center justify-center text-center transition">
                                Kirim ke WhatsApp
                            </a>
                            <button type="button" id="opmBtnDownload" onclick="downloadOfflineQrImage()"
                                    class="min-h-[42px] px-3 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white font-semibold text-xs flex items-center justify-center transition cursor-pointer">
                                Download QRIS
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <button type="button" id="opmBtnCopy" onclick="copyOfflinePaymentLink()"
                                    class="min-h-[40px] px-3 rounded-md bg-slate-950 hover:bg-slate-800 border border-slate-700 text-slate-200 font-semibold text-xs flex items-center justify-center transition cursor-pointer">
                                Salin Link Bayar
                            </button>
                            <button type="button" id="opmBtnSnapPopup" onclick="openOfflineSnapPopup()"
                                    class="hidden min-h-[40px] px-3 rounded-md bg-slate-950 hover:bg-slate-800 border border-lime-500/50 text-lime-400 font-semibold text-xs flex items-center justify-center transition cursor-pointer">
                                Buka Popup Midtrans
                            </button>
                            <button type="button" id="opmBtnSwitchSnap" onclick="regenerateOfflinePayment('snap')"
                                    class="hidden min-h-[40px] px-3 rounded-md bg-slate-950 hover:bg-slate-800 border border-slate-700 text-slate-200 font-semibold text-xs flex items-center justify-center transition cursor-pointer">
                                Link Snap (VA/E-Wallet)
                            </button>
                        </div>

                        <button type="button" id="opmBtnRegenerate" onclick="regenerateOfflinePayment('hybrid')"
                                class="hidden w-full min-h-[42px] px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs flex items-center justify-center transition cursor-pointer">
                            Buat Ulang QRIS Baru
                        </button>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-5 py-3.5 border-t border-slate-800 bg-slate-950 flex items-center justify-between gap-3">
                    <button type="button" id="opmBtnCheckStatus" onclick="pollOfflinePaymentStatus(true)"
                            class="min-h-[38px] px-3 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-semibold transition cursor-pointer">
                        Cek Status Bayar
                    </button>
                    <button type="button" onclick="closeOfflinePaymentModal()"
                            class="min-h-[38px] px-4 rounded-md bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    window.openAddParticipantModal = function () {
        var modal = document.getElementById('addParticipantModal');
        if (modal) modal.classList.remove('hidden');
    };

    window.closeAddParticipantModal = function () {
        var modal = document.getElementById('addParticipantModal');
        if (modal) modal.classList.add('hidden');
    };

    // ====================================================
    // EO OFFLINE REGISTRATION — MIDTRANS HYBRID QRIS / SNAP
    // ====================================================
    ;(function () {
        var eventPlatformFee = {{ (int) ($event->platform_fee ?? 0) }};
        var csrfToken = '{{ csrf_token() }}';
        var generatePaymentUrlTemplate = @json(route('eo.events.transactions.midtrans-payment', ['event' => $event->slug, 'transaction' => '__TX_ID__']));
        var initialFlashPayload = @json(session('offline_payment_payload'));

        var currentOfflinePayment = null;
        var offlinePollTimer = null;
        var offlineNeedsReloadOnClose = false;
        var loadedSnapScriptUrl = null;

        function formatIdr(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        }

        function normalizeWaPhone(phone) {
            var digits = String(phone || '').replace(/\D+/g, '');
            if (!digits) return '';
            if (digits.startsWith('0')) return '62' + digits.slice(1);
            if (!digits.startsWith('62')) return '62' + digits;
            return digits;
        }

        function updateAddParticipantPaymentUi() {
            var checked = document.querySelector('#addParticipantForm input[name="payment_mode"]:checked');
            var mode = checked ? checked.value : 'manual';
            var isMidtrans = (mode === 'midtrans_qris');

            document.querySelectorAll('#addParticipantForm .add-pay-option').forEach(function (card) {
                var cardMode = card.getAttribute('data-pay-card');
                var active = (cardMode === mode);
                card.classList.toggle('border-lime-400', active);
                card.classList.toggle('bg-slate-950', active);
                card.classList.toggle('border-slate-700', !active);
                card.classList.toggle('bg-slate-900', !active);
            });

            var previewBox = document.getElementById('addMidtransFeePreview');
            var submitBtn = document.getElementById('btnAddParticipantSubmit');
            if (previewBox) previewBox.classList.toggle('hidden', !isMidtrans);

            var catSelect = document.getElementById('add_category_id');
            var couponSelect = document.getElementById('add_coupon_id');
            var selectedCatOpt = catSelect ? catSelect.options[catSelect.selectedIndex] : null;
            var basePrice = selectedCatOpt ? Number(selectedCatOpt.getAttribute('data-price') || 0) : 0;

            var discount = 0;
            var selectedCouponOpt = couponSelect ? couponSelect.options[couponSelect.selectedIndex] : null;
            if (selectedCouponOpt && selectedCouponOpt.value) {
                var cType = selectedCouponOpt.getAttribute('data-type') || '';
                var cVal = Number(selectedCouponOpt.getAttribute('data-value') || 0);
                if (cType === 'percent') {
                    discount = Math.round(basePrice * (cVal / 100));
                } else {
                    discount = Math.round(cVal);
                }
                if (discount > basePrice) discount = basePrice;
            }

            var afterDiscount = Math.max(0, basePrice - discount);
            var fee = afterDiscount > 0 ? eventPlatformFee : 0;
            var total = afterDiscount + fee;

            var elBase = document.getElementById('previewTicketPrice');
            var elDiscRow = document.getElementById('previewDiscountRow');
            var elDisc = document.getElementById('previewDiscountAmount');
            var elFee = document.getElementById('previewPlatformFee');
            var elTotal = document.getElementById('previewTotalAmount');
            var elFreeNote = document.getElementById('previewFreeNote');

            if (elBase) elBase.textContent = formatIdr(basePrice);
            if (elDiscRow) elDiscRow.classList.toggle('hidden', discount <= 0);
            if (elDisc) elDisc.textContent = '- ' + formatIdr(discount);
            if (elFee) elFee.textContent = formatIdr(fee);
            if (elTotal) elTotal.textContent = formatIdr(total);
            if (elFreeNote) elFreeNote.classList.toggle('hidden', !(isMidtrans && selectedCatOpt && selectedCatOpt.value && afterDiscount === 0));

            if (submitBtn) {
                if (isMidtrans && afterDiscount > 0) {
                    submitBtn.textContent = 'Simpan & Buat QRIS';
                } else {
                    submitBtn.textContent = 'Simpan';
                }
            }
        }

        function bindAddParticipantForm() {
            var form = document.getElementById('addParticipantForm');
            if (!form) return;

            form.querySelectorAll('input[name="payment_mode"]').forEach(function (radio) {
                radio.addEventListener('change', updateAddParticipantPaymentUi);
            });
            var catSelect = document.getElementById('add_category_id');
            var couponSelect = document.getElementById('add_coupon_id');
            if (catSelect) catSelect.addEventListener('change', updateAddParticipantPaymentUi);
            if (couponSelect) couponSelect.addEventListener('change', updateAddParticipantPaymentUi);

            updateAddParticipantPaymentUi();

            form.addEventListener('submit', function (e) {
                var checked = form.querySelector('input[name="payment_mode"]:checked');
                var mode = checked ? checked.value : 'manual';
                if (mode !== 'midtrans_qris') {
                    return; // Keep default manual form submission intact
                }

                e.preventDefault();
                var errBox = document.getElementById('addParticipantAjaxError');
                var submitBtn = document.getElementById('btnAddParticipantSubmit');
                if (errBox) {
                    errBox.classList.add('hidden');
                    errBox.innerHTML = '';
                }

                var origText = submitBtn ? submitBtn.textContent : 'Simpan & Buat QRIS';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Membuat QRIS...';
                }

                var fd = new FormData(form);

                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: fd
                })
                .then(function (res) {
                    return res.json().then(function (data) {
                        return { ok: res.ok, status: res.status, data: data };
                    });
                })
                .then(function (result) {
                    if (!result.ok || !result.data.success) {
                        var msgs = [];
                        if (result.data && result.data.errors) {
                            Object.keys(result.data.errors).forEach(function (k) {
                                var list = result.data.errors[k];
                                if (Array.isArray(list)) msgs = msgs.concat(list);
                            });
                        } else if (result.data && result.data.message) {
                            msgs.push(result.data.message);
                        } else {
                            msgs.push('Gagal memproses pendaftaran Midtrans.');
                        }
                        if (errBox) {
                            errBox.innerHTML = '<div class="font-bold mb-1">Periksa kembali:</div><ul class="list-disc pl-5 space-y-0.5">' +
                                msgs.map(function (m) { return '<li>' + String(m).replace(/</g, '&lt;') + '</li>'; }).join('') +
                                '</ul>';
                            errBox.classList.remove('hidden');
                        }
                        return;
                    }

                    form.reset();
                    updateAddParticipantPaymentUi();
                    if (typeof closeAddParticipantModal === 'function') {
                        closeAddParticipantModal();
                    }

                    offlineNeedsReloadOnClose = true;
                    if (result.data.payment) {
                        openOfflinePaymentModal(result.data.payment);
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function (err) {
                    console.error('Offline Midtrans store error:', err);
                    if (errBox) {
                        errBox.textContent = 'Terjadi kesalahan koneksi saat menghubungi server.';
                        errBox.classList.remove('hidden');
                    }
                })
                .finally(function () {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = origText;
                    }
                });
            });
        }

        function stopOfflinePolling() {
            if (offlinePollTimer) {
                clearInterval(offlinePollTimer);
                offlinePollTimer = null;
            }
        }

        function startOfflinePolling() {
            stopOfflinePolling();
            if (!currentOfflinePayment || currentOfflinePayment.payment_status !== 'pending') return;
            offlinePollTimer = setInterval(function () {
                pollOfflinePaymentStatus(false);
            }, 5000);
        }

        function renderOfflineQr(payment) {
            var qrImg = document.getElementById('opmQrImg');
            var qrCanvas = document.getElementById('opmQrCanvas');
            var qrLoading = document.getElementById('opmQrLoading');
            var qrHint = document.getElementById('opmQrHint');

            if (qrLoading) qrLoading.classList.add('hidden');
            if (qrImg) {
                qrImg.classList.add('hidden');
                qrImg.src = '';
            }
            if (qrCanvas) {
                qrCanvas.classList.add('hidden');
                qrCanvas.innerHTML = '';
            }

            if (payment.channel === 'qris') {
                if (qrHint) {
                    qrHint.textContent = 'Scan QRIS menggunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking.';
                }
                if (payment.qr_string && typeof QRCode !== 'undefined' && qrCanvas) {
                    qrCanvas.classList.remove('hidden');
                    new QRCode(qrCanvas, {
                        text: payment.qr_string,
                        width: 224,
                        height: 224,
                        colorDark: '#020617',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } else if (payment.qr_url && qrImg) {
                    qrImg.src = payment.qr_url;
                    qrImg.classList.remove('hidden');
                }
            } else {
                if (qrHint) {
                    qrHint.textContent = 'Scan QR ini dari HP peserta untuk membuka halaman pembayaran Midtrans (QRIS, Virtual Account, E-Wallet).';
                }
                if (payment.redirect_url && typeof QRCode !== 'undefined' && qrCanvas) {
                    qrCanvas.classList.remove('hidden');
                    new QRCode(qrCanvas, {
                        text: payment.redirect_url,
                        width: 224,
                        height: 224,
                        colorDark: '#020617',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                }
            }
        }

        function renderOfflinePaymentModal(payment) {
            currentOfflinePayment = payment;

            var elRef = document.getElementById('opmRef');
            var elBadge = document.getElementById('opmStatusBadge');
            var elSandbox = document.getElementById('opmSandboxBadge');
            var elErr = document.getElementById('opmErrorBox');
            var elName = document.getElementById('opmParticipantName');
            var elMeta = document.getElementById('opmParticipantMeta');
            var elCat = document.getElementById('opmCategoryName');
            var elBase = document.getElementById('opmBaseAmount');
            var elDiscRow = document.getElementById('opmDiscountRow');
            var elDisc = document.getElementById('opmDiscountAmount');
            var elFee = document.getElementById('opmAdminFee');
            var elFinal = document.getElementById('opmFinalAmount');
            var elPaidBanner = document.getElementById('opmPaidBanner');
            var elFallbackNotice = document.getElementById('opmFallbackNotice');
            var elQrSection = document.getElementById('opmQrSection');
            var elExpiry = document.getElementById('opmExpiryWrap');
            var elActions = document.getElementById('opmActionsWrap');
            var btnWa = document.getElementById('opmBtnWa');
            var btnSnap = document.getElementById('opmBtnSnapPopup');
            var btnSwitchSnap = document.getElementById('opmBtnSwitchSnap');
            var btnRegen = document.getElementById('opmBtnRegenerate');
            var btnCheck = document.getElementById('opmBtnCheckStatus');

            if (elErr) elErr.classList.add('hidden');
            if (elRef) elRef.textContent = payment.public_ref || ('TX-' + payment.transaction_id);
            if (elSandbox) elSandbox.classList.toggle('hidden', payment.midtrans_mode !== 'sandbox');
            if (elName) elName.textContent = payment.participant_name || '-';
            if (elMeta) elMeta.textContent = [payment.participant_phone, payment.participant_email].filter(Boolean).join(' • ') || '-';
            if (elCat) elCat.textContent = payment.category_name || '-';
            if (elBase) elBase.textContent = formatIdr(payment.total_original);
            if (elDiscRow) elDiscRow.classList.toggle('hidden', !(Number(payment.discount_amount || 0) > 0));
            if (elDisc) elDisc.textContent = '- ' + formatIdr(payment.discount_amount);
            if (elFee) elFee.textContent = formatIdr(payment.admin_fee);
            if (elFinal) elFinal.textContent = formatIdr(payment.final_amount);

            var status = payment.payment_status || 'pending';
            var isPaid = (status === 'paid');
            var isExpiredOrFailed = (status === 'expired' || status === 'failed');

            if (elBadge) {
                if (isPaid) {
                    elBadge.textContent = 'Lunas';
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-bold bg-lime-400 text-slate-950';
                } else if (isExpiredOrFailed) {
                    elBadge.textContent = status === 'expired' ? 'Kedaluwarsa' : 'Gagal';
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-950 text-rose-300 border border-rose-700';
                } else {
                    elBadge.textContent = 'Menunggu Pembayaran';
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-950 text-amber-300 border border-amber-700';
                }
            }

            if (elPaidBanner) elPaidBanner.classList.toggle('hidden', !isPaid);
            if (elQrSection) elQrSection.classList.toggle('hidden', isPaid || isExpiredOrFailed);
            if (elActions) elActions.classList.toggle('hidden', isPaid);
            if (btnCheck) btnCheck.classList.toggle('hidden', isPaid);
            if (elFallbackNotice) elFallbackNotice.classList.toggle('hidden', !(payment.channel === 'snap' && !isPaid && !isExpiredOrFailed));

            if (!isPaid && !isExpiredOrFailed) {
                renderOfflineQr(payment);
                if (elExpiry) {
                    elExpiry.textContent = payment.expiry_time ? ('Berlaku hingga: ' + payment.expiry_time) : '';
                }
            }

            if (btnSnap) btnSnap.classList.toggle('hidden', !(payment.snap_token && !isPaid && !isExpiredOrFailed));
            if (btnSwitchSnap) btnSwitchSnap.classList.toggle('hidden', !(payment.channel === 'qris' && !payment.snap_token && !isPaid && !isExpiredOrFailed));
            if (btnRegen) btnRegen.classList.toggle('hidden', !isExpiredOrFailed);

            if (btnWa) {
                var shareUrl = payment.redirect_url || payment.qr_url || '';
                var waText = 'Halo ' + (payment.participant_name || 'Peserta') + ',\n\n' +
                    'Berikut detail pembayaran registrasi *' + (payment.event_name || 'Event') + '*:\n' +
                    '- Kategori: ' + (payment.category_name || '-') + '\n' +
                    '- Kode Referensi: ' + (payment.public_ref || '-') + '\n' +
                    '- Total Tagihan: *' + formatIdr(payment.final_amount) + '*\n' +
                    (payment.expiry_time ? ('- Berlaku hingga: ' + payment.expiry_time + '\n') : '') +
                    (shareUrl ? ('\nLink Pembayaran / QRIS:\n' + shareUrl + '\n') : '') +
                    '\nSetelah pembayaran berhasil, e-ticket akan otomatis dikirim ke email & WhatsApp Anda. Terima kasih.';

                var waPhone = normalizeWaPhone(payment.participant_phone);
                btnWa.href = waPhone
                    ? ('https://wa.me/' + waPhone + '?text=' + encodeURIComponent(waText))
                    : ('https://wa.me/?text=' + encodeURIComponent(waText));
            }

            if (isPaid) {
                stopOfflinePolling();
                offlineNeedsReloadOnClose = true;
            } else if (!isExpiredOrFailed) {
                startOfflinePolling();
            } else {
                stopOfflinePolling();
            }
        }

        window.openOfflinePaymentModal = function (payment) {
            var modal = document.getElementById('offlinePaymentModal');
            if (!modal || !payment) return;
            renderOfflinePaymentModal(payment);
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        };

        window.closeOfflinePaymentModal = function () {
            stopOfflinePolling();
            var modal = document.getElementById('offlinePaymentModal');
            if (modal) modal.classList.add('hidden');
            document.body.style.overflow = '';
            if (offlineNeedsReloadOnClose) {
                offlineNeedsReloadOnClose = false;
                window.location.reload();
            }
        };

        window.openOfflinePaymentForTransaction = function (transactionId, preferredMode) {
            var modal = document.getElementById('offlinePaymentModal');
            var qrLoading = document.getElementById('opmQrLoading');
            var qrImg = document.getElementById('opmQrImg');
            var qrCanvas = document.getElementById('opmQrCanvas');
            var errBox = document.getElementById('opmErrorBox');

            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
            if (errBox) errBox.classList.add('hidden');
            if (qrImg) qrImg.classList.add('hidden');
            if (qrCanvas) { qrCanvas.classList.add('hidden'); qrCanvas.innerHTML = ''; }
            if (qrLoading) qrLoading.classList.remove('hidden');

            var url = generatePaymentUrlTemplate.replace('__TX_ID__', String(transactionId));
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    preferred_mode: preferredMode || 'hybrid',
                    force_new: false
                })
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success || !data.payment) {
                    if (errBox) {
                        errBox.textContent = (data && data.message) ? data.message : 'Gagal memuat QRIS Midtrans.';
                        errBox.classList.remove('hidden');
                    }
                    if (qrLoading) qrLoading.classList.add('hidden');
                    return;
                }
                renderOfflinePaymentModal(data.payment);
            })
            .catch(function (err) {
                console.error('Load offline Midtrans payment error:', err);
                if (errBox) {
                    errBox.textContent = 'Gagal menghubungi server Midtrans.';
                    errBox.classList.remove('hidden');
                }
                if (qrLoading) qrLoading.classList.add('hidden');
            });
        };

        window.regenerateOfflinePayment = function (preferredMode) {
            if (!currentOfflinePayment || !currentOfflinePayment.generate_url) return;
            stopOfflinePolling();
            var errBox = document.getElementById('opmErrorBox');
            var qrLoading = document.getElementById('opmQrLoading');
            var qrSection = document.getElementById('opmQrSection');
            var qrImg = document.getElementById('opmQrImg');
            var qrCanvas = document.getElementById('opmQrCanvas');

            if (errBox) errBox.classList.add('hidden');
            if (qrSection) qrSection.classList.remove('hidden');
            if (qrImg) qrImg.classList.add('hidden');
            if (qrCanvas) { qrCanvas.classList.add('hidden'); qrCanvas.innerHTML = ''; }
            if (qrLoading) qrLoading.classList.remove('hidden');

            fetch(currentOfflinePayment.generate_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    preferred_mode: preferredMode || 'hybrid',
                    force_new: true
                })
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success || !data.payment) {
                    if (errBox) {
                        errBox.textContent = (data && data.message) ? data.message : 'Gagal membuat ulang QRIS.';
                        errBox.classList.remove('hidden');
                    }
                    if (qrLoading) qrLoading.classList.add('hidden');
                    return;
                }
                offlineNeedsReloadOnClose = true;
                renderOfflinePaymentModal(data.payment);
            })
            .catch(function (err) {
                console.error('Regenerate offline Midtrans payment error:', err);
                if (errBox) {
                    errBox.textContent = 'Gagal menghubungi server.';
                    errBox.classList.remove('hidden');
                }
                if (qrLoading) qrLoading.classList.add('hidden');
            });
        };

        window.pollOfflinePaymentStatus = function (isManualClick) {
            if (!currentOfflinePayment || !currentOfflinePayment.status_url) return;
            var btn = document.getElementById('opmBtnCheckStatus');
            if (isManualClick && btn) {
                btn.disabled = true;
                btn.textContent = 'Mengecek...';
            }

            fetch(currentOfflinePayment.status_url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.payment) {
                    var prevStatus = currentOfflinePayment.payment_status;
                    renderOfflinePaymentModal(data.payment);
                    if (data.payment.payment_status === 'paid' && prevStatus !== 'paid') {
                        offlineNeedsReloadOnClose = true;
                    }
                }
            })
            .catch(function (err) {
                console.warn('Poll Midtrans status error:', err);
            })
            .finally(function () {
                if (isManualClick && btn) {
                    btn.disabled = false;
                    btn.textContent = 'Cek Status Bayar';
                }
            });
        };

        window.copyOfflinePaymentLink = function () {
            if (!currentOfflinePayment) return;
            var link = currentOfflinePayment.redirect_url || currentOfflinePayment.qr_url || currentOfflinePayment.qr_string || '';
            if (!link) return;
            var btn = document.getElementById('opmBtnCopy');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(link).then(function () {
                    if (btn) {
                        var old = btn.textContent;
                        btn.textContent = 'Tersalin';
                        setTimeout(function () { btn.textContent = old; }, 1800);
                    }
                });
            }
        };

        window.downloadOfflineQrImage = function () {
            if (!currentOfflinePayment) return;
            var filename = 'QRIS-' + (currentOfflinePayment.public_ref || currentOfflinePayment.transaction_id) + '.png';
            var canvas = document.querySelector('#opmQrCanvas canvas');
            if (canvas) {
                var outCanvas = document.createElement('canvas');
                var pad = 24;
                outCanvas.width = canvas.width + pad * 2;
                outCanvas.height = canvas.height + pad * 2;
                var ctx = outCanvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, outCanvas.width, outCanvas.height);
                ctx.drawImage(canvas, pad, pad);
                var link = document.createElement('a');
                link.download = filename;
                link.href = outCanvas.toDataURL('image/png');
                link.click();
                return;
            }
            if (currentOfflinePayment.qr_url) {
                window.open(currentOfflinePayment.qr_url, '_blank', 'noopener');
            }
        };

        function loadMidtransSnapScript(snapJsUrl, clientKey) {
            return new Promise(function (resolve, reject) {
                if (typeof window.snap !== 'undefined' && loadedSnapScriptUrl === snapJsUrl) {
                    resolve();
                    return;
                }
                var existing = document.querySelector('script[data-eo-midtrans-snap="1"]');
                if (existing) existing.remove();
                var s = document.createElement('script');
                s.src = snapJsUrl;
                s.setAttribute('data-client-key', clientKey || '');
                s.setAttribute('data-eo-midtrans-snap', '1');
                s.onload = function () {
                    loadedSnapScriptUrl = snapJsUrl;
                    resolve();
                };
                s.onerror = reject;
                document.head.appendChild(s);
            });
        }

        window.openOfflineSnapPopup = function () {
            if (!currentOfflinePayment || !currentOfflinePayment.snap_token) return;
            loadMidtransSnapScript(currentOfflinePayment.snap_js_url, currentOfflinePayment.client_key)
                .then(function () {
                    if (typeof window.snap === 'undefined') return;
                    window.snap.pay(currentOfflinePayment.snap_token, {
                        onSuccess: function () { pollOfflinePaymentStatus(true); },
                        onPending: function () { pollOfflinePaymentStatus(false); },
                        onError: function () { pollOfflinePaymentStatus(false); },
                        onClose: function () { pollOfflinePaymentStatus(false); }
                    });
                })
                .catch(function () {
                    if (currentOfflinePayment.redirect_url) {
                        window.open(currentOfflinePayment.redirect_url, '_blank', 'noopener');
                    }
                });
        };

        document.addEventListener('DOMContentLoaded', function () {
            bindAddParticipantForm();
            if (initialFlashPayload && initialFlashPayload.transaction_id) {
                openOfflinePaymentModal(initialFlashPayload);
            }
        });
    })();
</script>
@endpush
