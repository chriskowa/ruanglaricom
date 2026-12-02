@php
    $oldAmenities = old('premium_amenities', []);
    $dbAmenities = $event->premium_amenities ?? [];
    
    $isEnabled = function($key) use ($oldAmenities, $dbAmenities) {
        if (!empty($oldAmenities) && is_array($oldAmenities[$key] ?? null) && array_key_exists('enabled', $oldAmenities[$key])) {
            return !empty($oldAmenities[$key]['enabled']);
        }
        if (is_array($dbAmenities[$key] ?? null) && array_key_exists('enabled', $dbAmenities[$key])) {
            return !empty($dbAmenities[$key]['enabled']);
        }
        if ($key === 'surat_kuasa') {
            return !empty($dbAmenities['surat_kuasa']['file_path']) || !empty($dbAmenities['surat_kuasa']['external_url']);
        }
        if ($key === 'rundown') {
            return !empty($dbAmenities['rundown']['items']);
        }
        if ($key === 'benefits') {
            return !empty($dbAmenities['benefits']['items']);
        }
        return false;
    };
@endphp

<div x-data="{
    amenities: {
        jersey: {{ $isEnabled('jersey') ? 'true' : 'false' }},
        medal: {{ $isEnabled('medal') ? 'true' : 'false' }},
        benefits: {{ $isEnabled('benefits') ? 'true' : 'false' }},
        rundown: {{ $isEnabled('rundown') ? 'true' : 'false' }},
        surat_kuasa: {{ $isEnabled('surat_kuasa') ? 'true' : 'false' }},
        faq: {{ $isEnabled('faq') ? 'true' : 'false' }},
        rpc: {{ $isEnabled('rpc') ? 'true' : 'false' }},
        venue: {{ $isEnabled('venue') ? 'true' : 'false' }},
        what_to_bring: {{ $isEnabled('what_to_bring') ? 'true' : 'false' }},
        custom_section: {{ $isEnabled('custom_section') ? 'true' : 'false' }}
    }
}" class="border-b border-slate-700 pb-8">
    <h3 class="text-xl font-bold text-white mb-6 flex items-center gap-2">
        <span class="w-8 h-8 rounded-full bg-yellow-500/20 text-yellow-400 flex items-center justify-center text-sm border border-yellow-500/50">5</span>
        Premium Amenities
    </h3>

    <div class="space-y-4">
        @include('eo.events.partials.amenities.jersey')
        @include('eo.events.partials.amenities.medal')
        @include('eo.events.partials.amenities.benefits')
        @include('eo.events.partials.amenities.rundown')
        @include('eo.events.partials.amenities.surat-kuasa')
        @include('eo.events.partials.amenities.faq')
        @include('eo.events.partials.amenities.rpc')
        @include('eo.events.partials.amenities.venue')
        @include('eo.events.partials.amenities.what-to-bring')
        @include('eo.events.partials.amenities.custom-section')
    </div>

    <!-- Form Fields Configuration (3-State: Sembunyi | Opsional | Wajib) -->
    @php
        $eventForFields = isset($event) && $event instanceof \App\Models\Event ? $event : new \App\Models\Event();
        $resolvedFieldConfig = $eventForFields->getFormFieldConfig();
        $oldFormFields = old('premium_amenities.form_fields');
        $formFieldDefinitions = [
            [
                'key' => 'id_card',
                'label' => 'ID Card (KTP / KIA / SIM)',
                'desc' => 'Nomor identitas peserta. Otomatis Wajib jika aturan NIK/KTP Unik diaktifkan.',
            ],
            [
                'key' => 'address',
                'label' => 'Alamat Lengkap',
                'desc' => 'Alamat tempat tinggal / domisili peserta.',
            ],
            [
                'key' => 'date_of_birth',
                'label' => 'Tanggal Lahir',
                'desc' => 'Tanggal lahir peserta (dipakai juga untuk validasi batas usia kategori).',
            ],
            [
                'key' => 'emergency_contact',
                'label' => 'Kontak Darurat (Nama & No. HP)',
                'desc' => 'Nama serta nomor telepon keluarga atau kerabat saat darurat.',
            ],
            [
                'key' => 'emergency_contact_relation',
                'label' => 'Hubungan Kontak Darurat',
                'desc' => 'Status hubungan: Orang Tua, Pasangan, Saudara, Kerabat, atau Teman.',
            ],
            [
                'key' => 'jersey_size',
                'label' => 'Ukuran Jersey',
                'desc' => 'Pilihan ukuran baju jersey peserta.',
            ],
            [
                'key' => 'blood_type',
                'label' => 'Golongan Darah',
                'desc' => 'Pilihan golongan darah (A, B, AB, O) untuk kebutuhan medis.',
            ],
            [
                'key' => 'medical_history',
                'label' => 'Riwayat Penyakit / Alergi',
                'desc' => 'Catatan medis atau alergi peserta untuk kesiapsiagaan tim medis.',
            ],
            [
                'key' => 'target_time',
                'label' => 'Target Time',
                'desc' => 'Perkiraan waktu tempuh lari format JJ:MM:DD.',
            ],
            [
                'key' => 'strava_activity',
                'label' => 'Strava Activity / Link Strava',
                'desc' => 'Tautan aktivitas Strava peserta untuk kualifikasi atau verifikasi.',
            ],
            [
                'key' => 'bib_name',
                'label' => 'Nama di BIB',
                'desc' => 'Nama panggilan yang dicetak di nomor dada (maks. 30 karakter).',
            ],
        ];
    @endphp
    <div class="mt-8 border-t border-slate-800 pt-6" id="eoFormFieldsSection">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
            <div>
                <h4 class="text-lg font-semibold text-white">Pendaftaran - Form Fields</h4>
                <p class="text-xs text-slate-300 mt-1">Atur status setiap kolom peserta secara dinamis: sembunyikan, tampilkan opsional, atau wajib diisi. Diterapkan penuh pada tema Light Clean dan validasi pendaftaran.</p>
            </div>
            <span id="eoFormFieldsCounter" class="text-xs font-mono text-slate-200 bg-slate-800 border border-slate-700 px-2.5 py-1 rounded">
                0 tampil · 0 wajib
            </span>
        </div>

        <!-- Quick Presets + Core Field Notice -->
        <div class="bg-slate-900 border border-slate-800 rounded-lg overflow-hidden">
            <div class="p-4 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-slate-950">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-300 mr-1">Preset cepat:</span>
                    <button type="button" data-ff-preset="fun_run" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium transition duration-150">
                        Fun Run Ringkas
                    </button>
                    <button type="button" data-ff-preset="race_standard" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium transition duration-150">
                        Race Standar
                    </button>
                    <button type="button" data-ff-preset="challenge" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium transition duration-150">
                        Challenge / Strava
                    </button>
                </div>
                <p class="text-xs text-slate-300">
                    <span class="font-semibold text-white">Field inti selalu wajib:</span> Nama Lengkap, Email, No. WhatsApp, Jenis Kelamin, Kategori.
                </p>
            </div>

            <input type="hidden" name="premium_amenities[form_fields][_configured]" value="1">
            <input type="hidden" name="premium_amenities[form_fields][_modes_v2]" value="1">

            <div class="divide-y divide-slate-800">
                @foreach($formFieldDefinitions as $fieldDef)
                    @php
                        $fKey = $fieldDef['key'];
                        if (is_array($oldFormFields)) {
                            $isShown = !empty($oldFormFields[$fKey]);
                            $isReq = $isShown && !empty($oldFormFields[$fKey . '_required']);
                            $currentMode = !$isShown ? 'hidden' : ($isReq ? 'required' : 'optional');
                        } else {
                            $currentMode = $resolvedFieldConfig[$fKey]['mode'] ?? 'hidden';
                        }
                    @endphp
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 hover:bg-slate-950/60 transition duration-150" data-ff-row="{{ $fKey }}" data-ff-mode="{{ $currentMode }}">
                        <input type="hidden" data-ff-show-input name="premium_amenities[form_fields][{{ $fKey }}]" value="{{ $currentMode === 'hidden' ? '0' : '1' }}">
                        <input type="hidden" data-ff-req-input name="premium_amenities[form_fields][{{ $fKey }}_required]" value="{{ $currentMode === 'required' ? '1' : '0' }}">

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-white">{{ $fieldDef['label'] }}</span>
                                @if($fKey === 'id_card')
                                    <span id="eoIdCardUniqueLockBadge" class="hidden text-[11px] font-medium text-amber-300 bg-slate-800 px-2 py-0.5 rounded">Terkunci Wajib (NIK Unik aktif)</span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">{{ $fieldDef['desc'] }}</p>
                        </div>

                        <div class="inline-flex shrink-0 rounded-md bg-slate-950 border border-slate-800 p-1 gap-1 self-start sm:self-center" role="radiogroup" aria-label="{{ $fieldDef['label'] }}">
                            <button type="button" data-ff-btn="hidden" class="px-3 py-1.5 rounded text-xs font-medium transition duration-150">
                                Sembunyi
                            </button>
                            <button type="button" data-ff-btn="optional" class="px-3 py-1.5 rounded text-xs font-medium transition duration-150">
                                Opsional
                            </button>
                            <button type="button" data-ff-btn="required" class="px-3 py-1.5 rounded text-xs font-medium transition duration-150">
                                Wajib
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <script>
            (function() {
                const section = document.getElementById('eoFormFieldsSection');
                if (!section) return;

                const counterEl = document.getElementById('eoFormFieldsCounter');
                const lockBadge = document.getElementById('eoIdCardUniqueLockBadge');

                const presets = {
                    fun_run: {
                        id_card: 'optional',
                        address: 'hidden',
                        date_of_birth: 'optional',
                        emergency_contact: 'optional',
                        emergency_contact_relation: 'hidden',
                        jersey_size: 'required',
                        blood_type: 'hidden',
                        medical_history: 'hidden',
                        target_time: 'hidden',
                        strava_activity: 'hidden',
                        bib_name: 'optional',
                    },
                    race_standard: {
                        id_card: 'required',
                        address: 'required',
                        date_of_birth: 'required',
                        emergency_contact: 'required',
                        emergency_contact_relation: 'optional',
                        jersey_size: 'required',
                        blood_type: 'optional',
                        medical_history: 'optional',
                        target_time: 'optional',
                        strava_activity: 'hidden',
                        bib_name: 'optional',
                    },
                    challenge: {
                        id_card: 'optional',
                        address: 'hidden',
                        date_of_birth: 'optional',
                        emergency_contact: 'hidden',
                        emergency_contact_relation: 'hidden',
                        jersey_size: 'optional',
                        blood_type: 'hidden',
                        medical_history: 'hidden',
                        target_time: 'optional',
                        strava_activity: 'required',
                        bib_name: 'hidden',
                    },
                };

                function isUniqueIdCardLocked() {
                    const cb = document.querySelector('input[type="checkbox"][name="premium_amenities[registration_rules][unique_id_card]"]');
                    return !!(cb && cb.checked);
                }

                function applyRowMode(row, mode) {
                    const key = row.dataset.ffRow;
                    if (key === 'id_card' && isUniqueIdCardLocked()) {
                        mode = 'required';
                    }

                    row.dataset.ffMode = mode;
                    const showInput = row.querySelector('[data-ff-show-input]');
                    const reqInput = row.querySelector('[data-ff-req-input]');
                    if (showInput) showInput.value = mode === 'hidden' ? '0' : '1';
                    if (reqInput) reqInput.value = mode === 'required' ? '1' : '0';

                    const locked = key === 'id_card' && isUniqueIdCardLocked();
                    if (key === 'id_card' && lockBadge) {
                        lockBadge.classList.toggle('hidden', !locked);
                    }

                    row.querySelectorAll('[data-ff-btn]').forEach(function(btn) {
                        const btnMode = btn.dataset.ffBtn;
                        const active = btnMode === mode;
                        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                        btn.disabled = locked && btnMode !== 'required';

                        btn.className = 'px-3 py-1.5 rounded text-xs transition duration-150 ';
                        if (active) {
                            if (btnMode === 'required') {
                                btn.className += 'bg-lime-400 text-slate-950 font-bold';
                            } else if (btnMode === 'optional') {
                                btn.className += 'bg-slate-700 text-white font-semibold';
                            } else {
                                btn.className += 'bg-slate-800 text-slate-200 font-semibold';
                            }
                        } else if (btn.disabled) {
                            btn.className += 'text-slate-600 cursor-not-allowed opacity-50 font-medium';
                        } else {
                            btn.className += 'text-slate-400 hover:text-white font-medium';
                        }
                    });
                }

                function updateCounter() {
                    let shownCount = 0;
                    let reqCount = 0;
                    section.querySelectorAll('[data-ff-row]').forEach(function(row) {
                        const mode = row.dataset.ffMode;
                        if (mode === 'optional' || mode === 'required') shownCount++;
                        if (mode === 'required') reqCount++;
                    });
                    if (counterEl) {
                        counterEl.textContent = `${shownCount} tampil · ${reqCount} wajib`;
                    }
                }

                function syncAllRows() {
                    section.querySelectorAll('[data-ff-row]').forEach(function(row) {
                        applyRowMode(row, row.dataset.ffMode || 'hidden');
                    });
                    updateCounter();
                }

                section.addEventListener('click', function(e) {
                    const btn = e.target.closest('[data-ff-btn]');
                    if (btn && !btn.disabled) {
                        const row = btn.closest('[data-ff-row]');
                        if (row) {
                            applyRowMode(row, btn.dataset.ffBtn);
                            updateCounter();
                        }
                        return;
                    }

                    const presetBtn = e.target.closest('[data-ff-preset]');
                    if (presetBtn) {
                        const preset = presets[presetBtn.dataset.ffPreset];
                        if (!preset) return;
                        section.querySelectorAll('[data-ff-row]').forEach(function(row) {
                            const key = row.dataset.ffRow;
                            if (preset[key]) {
                                applyRowMode(row, preset[key]);
                            }
                        });
                        updateCounter();
                    }
                });

                window.eoSyncFormFieldRules = function() {
                    syncAllRows();
                };

                document.addEventListener('DOMContentLoaded', syncAllRows);
                syncAllRows();
            })();
        </script>

        <!-- Approval Workflow Configuration -->
        <div class="mt-6 bg-slate-900 border border-slate-800 p-4 rounded-lg">
            <label class="flex items-center gap-3 cursor-pointer group">
                <input type="hidden" name="premium_amenities[requires_approval]" value="0">
                <input type="checkbox" name="premium_amenities[requires_approval]" value="1" 
                    {{ old('premium_amenities.requires_approval', ($event->premium_amenities['requires_approval'] ?? 0)) == 1 ? 'checked' : '' }}
                    class="rounded bg-slate-800 border-slate-700 text-yellow-500 focus:ring-yellow-500 h-5 w-5">
                <div>
                    <span class="text-sm font-bold text-white group-hover:text-yellow-400 transition-colors">Sistem Approval Pendaftaran (Manual Review EO)</span>
                    <p class="text-xs text-slate-300 mt-0.5">Jika diaktifkan, pendaftar tidak langsung menerima email e-Tiket resmi sampai disetujui (Approved) secara manual oleh panitia EO dari menu Peserta.</p>
                </div>
            </label>
        </div>

        <!-- Registration Uniqueness Rules (NIK / Phone / Email) -->
        @php
            $regRulesCfg = is_array($event->premium_amenities['registration_rules'] ?? null)
                ? $event->premium_amenities['registration_rules']
                : [];
            $uniqueIdCardChecked = old('premium_amenities.registration_rules.unique_id_card', $regRulesCfg['unique_id_card'] ?? 0) == 1;
            $uniquePhoneChecked = old('premium_amenities.registration_rules.unique_phone', $regRulesCfg['unique_phone'] ?? 0) == 1;
            $uniqueEmailChecked = old('premium_amenities.registration_rules.unique_email', $regRulesCfg['unique_email'] ?? 0) == 1;
            $singleParticipantChecked = old('premium_amenities.registration_rules.single_participant_only', $regRulesCfg['single_participant_only'] ?? 0) == 1;
            $showKtpOcrDefault = array_key_exists('show_ktp_ocr', $regRulesCfg) ? (! empty($regRulesCfg['show_ktp_ocr']) ? 1 : 0) : 1;
            $showKtpOcrChecked = old('premium_amenities.registration_rules.show_ktp_ocr', $showKtpOcrDefault) == 1;
            $waitingRoomChecked = old('premium_amenities.registration_rules.waiting_room_enabled', $regRulesCfg['waiting_room_enabled'] ?? 0) == 1;
            $waitingRoomMaxActive = (int) old('premium_amenities.registration_rules.waiting_room_max_active', $regRulesCfg['waiting_room_max_active'] ?? 50);
        @endphp
        <div class="mt-6 bg-slate-900 border border-slate-800 p-5 rounded-lg space-y-4">
            <div>
                <h5 class="text-sm font-bold text-white">Aturan Pendaftaran &amp; Keunikan Data</h5>
                <p class="text-xs text-slate-300 mt-0.5">Atur mode formulir pendaftar, ruang tunggu antrean (Redis), serta aturan keunikan (1 data = 1 tiket) pada event ini.</p>
            </div>

            <label class="flex items-start gap-3 p-3.5 rounded-md bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition-colors">
                <input type="hidden" name="premium_amenities[registration_rules][single_participant_only]" value="0">
                <input
                    type="checkbox"
                    name="premium_amenities[registration_rules][single_participant_only]"
                    value="1"
                    {{ $singleParticipantChecked ? 'checked' : '' }}
                    class="mt-0.5 rounded bg-slate-800 border-slate-700 text-yellow-500 focus:ring-yellow-500"
                >
                <div>
                    <span class="block text-xs font-semibold text-white">1 Form Pendaftar Saja (Langsung Tanpa Step PIC &amp; Tambah Peserta)</span>
                    <span class="block text-[11px] text-slate-400 mt-0.5 leading-snug">Menyembunyikan formulir PIC terpisah dan tombol Tambah Peserta agar pendaftar langsung mengisi 1 form data diri. Nama, Email, dan No. WA otomatis disinkronkan sebagai data PIC saat submit tanpa mengubah fungsi multi-peserta di backend.</span>
                </div>
            </label>

            <label class="flex items-start gap-3 p-3.5 rounded-md bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition-colors">
                <input type="hidden" name="premium_amenities[registration_rules][show_ktp_ocr]" value="0">
                <input
                    type="checkbox"
                    name="premium_amenities[registration_rules][show_ktp_ocr]"
                    value="1"
                    {{ $showKtpOcrChecked ? 'checked' : '' }}
                    class="mt-0.5 rounded bg-slate-800 border-slate-700 text-yellow-500 focus:ring-yellow-500"
                >
                <div>
                    <span class="block text-xs font-semibold text-white">Tampilkan Isi Otomatis dari Foto KTP / KIA / SIM (OCR)</span>
                    <span class="block text-[11px] text-slate-400 mt-0.5 leading-snug">Menampilkan kotak unggah foto kartu identitas di formulir pendaftaran agar nama, NIK, tanggal lahir, gender, dan alamat terisi otomatis. Matikan jika formulir ingin lebih ringkas atau tanpa upload foto identitas.</span>
                </div>
            </label>

            <!-- Virtual Waiting Room (Redis) -->
            <div class="p-3.5 rounded-md bg-slate-950 border border-slate-800 space-y-3">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="hidden" name="premium_amenities[registration_rules][waiting_room_enabled]" value="0">
                    <input
                        type="checkbox"
                        name="premium_amenities[registration_rules][waiting_room_enabled]"
                        value="1"
                        {{ $waitingRoomChecked ? 'checked' : '' }}
                        onchange="const box=document.getElementById('eoWaitingRoomLimitBox'); if(box) box.classList.toggle('hidden', !this.checked);"
                        class="mt-0.5 rounded bg-slate-800 border-slate-700 text-yellow-500 focus:ring-yellow-500"
                    >
                    <div>
                        <span class="block text-xs font-semibold text-white">Aktifkan Ruang Tunggu Antrean (Virtual Waiting Room — Redis)</span>
                        <span class="block text-[11px] text-slate-400 mt-0.5 leading-snug">Membatasi jumlah pengunjung aktif bersamaan di halaman pendaftaran. Pengunjung berikutnya otomatis masuk antrean ringan (0 query MySQL) dan langsung masuk begitu ada pendaftar yang selesai.</span>
                    </div>
                </label>

                <div id="eoWaitingRoomLimitBox" class="{{ $waitingRoomChecked ? '' : 'hidden' }} pl-7 pt-2 border-t border-slate-800 flex flex-col sm:flex-row sm:items-center gap-3">
                    <label for="waiting_room_max_active" class="text-xs font-medium text-slate-200">Maks. Pendaftar Aktif Bersamaan:</label>
                    <div class="flex items-center gap-2">
                        <input
                            type="number"
                            id="waiting_room_max_active"
                            name="premium_amenities[registration_rules][waiting_room_max_active]"
                            value="{{ $waitingRoomMaxActive }}"
                            min="5"
                            max="5000"
                            step="5"
                            class="w-28 bg-slate-900 border border-slate-700 rounded-md px-3 py-1.5 text-sm font-mono text-white focus:border-lime-400 focus:outline-none"
                        >
                        <span class="text-xs text-slate-400">orang (rekomendasi: 50–100 untuk 2.000 slot)</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <label class="flex items-start gap-2.5 p-3 rounded-md bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition-colors">
                    <input type="hidden" name="premium_amenities[registration_rules][unique_id_card]" value="0">
                    <input
                        type="checkbox"
                        name="premium_amenities[registration_rules][unique_id_card]"
                        value="1"
                        {{ $uniqueIdCardChecked ? 'checked' : '' }}
                        onchange="if(window.eoSyncFormFieldRules){ window.eoSyncFormFieldRules(); }"
                        class="mt-0.5 rounded bg-slate-800 border-slate-700 text-yellow-500 focus:ring-yellow-500"
                    >
                    <div>
                        <span class="block text-xs font-semibold text-white">NIK / KTP Unik</span>
                        <span class="block text-[11px] text-slate-400 mt-0.5 leading-snug">Satu NIK hanya boleh daftar 1 tiket. Otomatis menampilkan &amp; mewajibkan kolom KTP/SIM.</span>
                    </div>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-md bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition-colors">
                    <input type="hidden" name="premium_amenities[registration_rules][unique_phone]" value="0">
                    <input
                        type="checkbox"
                        name="premium_amenities[registration_rules][unique_phone]"
                        value="1"
                        {{ $uniquePhoneChecked ? 'checked' : '' }}
                        class="mt-0.5 rounded bg-slate-800 border-slate-700 text-yellow-500 focus:ring-yellow-500"
                    >
                    <div>
                        <span class="block text-xs font-semibold text-white">No. HP / WA Unik</span>
                        <span class="block text-[11px] text-slate-400 mt-0.5 leading-snug">Satu nomor HP hanya boleh daftar 1 tiket (format 08 dan 628 disamakan otomatis).</span>
                    </div>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-md bg-slate-950 border border-slate-800 cursor-pointer hover:border-slate-700 transition-colors">
                    <input type="hidden" name="premium_amenities[registration_rules][unique_email]" value="0">
                    <input
                        type="checkbox"
                        name="premium_amenities[registration_rules][unique_email]"
                        value="1"
                        {{ $uniqueEmailChecked ? 'checked' : '' }}
                        class="mt-0.5 rounded bg-slate-800 border-slate-700 text-yellow-500 focus:ring-yellow-500"
                    >
                    <div>
                        <span class="block text-xs font-semibold text-white">Email Peserta Unik</span>
                        <span class="block text-[11px] text-slate-400 mt-0.5 leading-snug">Satu alamat email peserta hanya boleh mendaftar 1 tiket di event ini.</span>
                    </div>
                </label>
            </div>
        </div>

        <!-- Registration Approval Checklist Manager -->
        @php
            $approvalCfg = is_array($event->premium_amenities['approval_checklist'] ?? null)
                ? $event->premium_amenities['approval_checklist']
                : [];
            $approvalEnabled = old('premium_amenities.approval_checklist.enabled', $approvalCfg['enabled'] ?? 0) == 1;
            $approvalItems = old('premium_amenities.approval_checklist.items', $approvalCfg['items'] ?? []);
            if (!is_array($approvalItems)) {
                $approvalItems = [];
            }
            $approvalItems = array_values(array_map(static fn ($v) => (string) $v, $approvalItems));
        @endphp
        <div
            class="mt-6 bg-slate-900 border border-slate-800 p-5 rounded-lg space-y-4"
            x-data="{
                enabled: {{ $approvalEnabled ? 'true' : 'false' }},
                items: @js($approvalItems),
                addItem() {
                    this.items.push('');
                },
                removeItem(index) {
                    this.items.splice(index, 1);
                },
                fillDefaultTemplate() {
                    this.enabled = true;
                    this.items = [
                        'Semua Peserta wajib memakai BIB dan wajib memakai Jersey Official. Jika tidak memakai salah satunya, maka tidak akan mendapatkan medali Finisher.',
                        'Semua peserta wajib mengambil race pack sendiri. Race pack tidak bisa dan tidak boleh diwakilkan. Ketika ambil race pack wajib membawa kartu identitas pribadi yang masih berlaku dan membawa 1 lembar fotokopinya untuk dokumentasi panitia.',
                        'Semua peserta tidak dilindungi Asuransi. Segala bentuk risiko, luka, kecelakaan, bahkan kematian menjadi tanggung jawab peserta masing-masing dan membebaskan panitia dari tanggung jawab tersebut. Panitia tetap menyediakan ambulance dan tim medis di lokasi event secara gratis.',
                        'Satu orang hanya bisa daftar satu tiket. Satu NIK dan satu email hanya bisa daftar satu tiket. Jika diketahui ada peserta yang daftar lebih dari satu, maka semua tiket tidak akan diberikan.'
                    ];
                }
            }"
        >
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <label class="flex items-start gap-3 cursor-pointer group">
                    <input type="hidden" name="premium_amenities[approval_checklist][enabled]" value="0">
                    <input
                        type="checkbox"
                        name="premium_amenities[approval_checklist][enabled]"
                        value="1"
                        x-model="enabled"
                        @change="if (enabled && items.length === 0) items.push('')"
                        class="mt-0.5 rounded bg-slate-800 border-slate-700 text-yellow-500 focus:ring-yellow-500 h-5 w-5"
                    >
                    <div>
                        <span class="block text-sm font-bold text-white group-hover:text-yellow-400 transition-colors">Approval Checklist Waktu Daftar (Persetujuan Poin per Poin)</span>
                        <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                            Tambahkan daftar pernyataan yang wajib dicentang satu per satu oleh peserta saat mendaftar. Jika tidak diaktifkan atau kosong, form pendaftaran tetap memakai 1 centang Syarat &amp; Ketentuan default tanpa mengubah template lama.
                        </p>
                    </div>
                </label>
            </div>

            <div x-show="enabled" x-cloak class="space-y-3 pt-2 border-t border-slate-800">
                <template x-for="(item, idx) in items" :key="idx">
                    <div class="flex items-start gap-2.5 bg-slate-950 border border-slate-800 rounded-md p-3">
                        <span class="mt-2 w-6 h-6 rounded bg-slate-800 text-slate-200 text-xs font-mono font-bold flex items-center justify-center shrink-0" x-text="idx + 1"></span>
                        <textarea
                            name="premium_amenities[approval_checklist][items][]"
                            x-model="items[idx]"
                            rows="2"
                            maxlength="1000"
                            placeholder="Tulis pernyataan persetujuan yang wajib dicentang peserta..."
                            class="flex-1 bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-xs text-white placeholder:text-slate-400 focus:border-yellow-400 focus:outline-none leading-relaxed"
                        ></textarea>
                        <button
                            type="button"
                            @click="removeItem(idx)"
                            class="mt-1 px-2.5 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-medium text-rose-300 hover:text-rose-200 transition-colors shrink-0 cursor-pointer"
                            title="Hapus poin"
                        >
                            Hapus
                        </button>
                    </div>
                </template>

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <button
                        type="button"
                        @click="addItem()"
                        class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white transition-colors cursor-pointer"
                    >
                        + Tambah Poin Checklist
                    </button>
                    <button
                        type="button"
                        @click="fillDefaultTemplate()"
                        class="px-3.5 py-2 rounded-md bg-slate-950 hover:bg-slate-800 border border-slate-700 text-xs font-medium text-slate-200 transition-colors cursor-pointer"
                    >
                        Isi Contoh 4 Poin Standar
                    </button>
                </div>
            </div>
        </div>

        <!-- Hero Layout Option (Light Clean theme) -->
        @php $heroLayoutVal = old('premium_amenities.hero_layout', $event->premium_amenities['hero_layout'] ?? 'split'); @endphp
        <div class="mt-6 bg-slate-900 border border-slate-800 p-5 rounded-lg space-y-3">
            <div>
                <h4 class="text-sm font-bold text-white">Tampilan Hero Halaman Event</h4>
                <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                    Berlaku untuk tema <strong>Light Clean</strong>. Mode latar penuh memakai foto hero sebagai background dengan lapisan gelap otomatis agar teks tetap kontras dan terbaca.
                </p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <label class="flex items-start gap-3 p-3 rounded-md bg-slate-950 border border-slate-700 hover:border-slate-500 cursor-pointer transition">
                    <input type="radio" name="premium_amenities[hero_layout]" value="split" {{ $heroLayoutVal !== 'background' ? 'checked' : '' }} class="mt-0.5 accent-lime-400 cursor-pointer">
                    <span>
                        <span class="block text-sm font-semibold text-white">Teks &amp; Foto Terpisah</span>
                        <span class="block text-xs text-slate-300 mt-0.5">Teks di kiri, kartu foto di kanan (default).</span>
                    </span>
                </label>
                <label class="flex items-start gap-3 p-3 rounded-md bg-slate-950 border border-slate-700 hover:border-slate-500 cursor-pointer transition">
                    <input type="radio" name="premium_amenities[hero_layout]" value="background" {{ $heroLayoutVal === 'background' ? 'checked' : '' }} class="mt-0.5 accent-lime-400 cursor-pointer">
                    <span>
                        <span class="block text-sm font-semibold text-white">Foto Jadi Background</span>
                        <span class="block text-xs text-slate-300 mt-0.5">Foto hero full-width, teks putih di atas lapisan gelap.</span>
                    </span>
                </label>
            </div>
        </div>

        <!-- Dynamic Category Section Labels (Non-Hardcoded per Event) -->
        @php
            $savedLabels = is_array($event->premium_amenities['labels'] ?? null) ? $event->premium_amenities['labels'] : [];
            $lblTerm = old('premium_amenities.labels.category_term', $savedLabels['category_term'] ?? '');
            $lblEyebrow = old('premium_amenities.labels.category_eyebrow', $savedLabels['category_eyebrow'] ?? '');
            $lblHeading = old('premium_amenities.labels.category_heading', $savedLabels['category_heading'] ?? '');
            $lblSubtitle = old('premium_amenities.labels.category_subtitle', $savedLabels['category_subtitle'] ?? '');
        @endphp
        <div
            class="mt-6 bg-slate-900 border border-slate-800 p-5 rounded-lg space-y-4"
            x-data="{
                term: @js((string) $lblTerm),
                eyebrow: @js((string) $lblEyebrow),
                heading: @js((string) $lblHeading),
                subtitle: @js((string) $lblSubtitle),
                showAdvanced: @js($lblEyebrow !== '' || $lblHeading !== '' || $lblSubtitle !== ''),
                presets: ['Lomba', 'Fun Run', 'Race', 'Trail Run', 'Fun Walk', 'Event'],
                effectiveTerm() { return (this.term || '').trim() || 'Lomba'; },
                previewEyebrow() { return (this.eyebrow || '').trim() || ('Pilihan Jarak ' + this.effectiveTerm()); },
                previewHeading() { return (this.heading || '').trim() || ('Kategori ' + this.effectiveTerm()); },
                applyPreset(val) {
                    this.term = val === 'Lomba' ? '' : val;
                    this.eyebrow = '';
                    this.heading = '';
                }
            }"
        >
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div>
                    <h4 class="text-sm font-bold text-white">Label Seksi Kategori Event</h4>
                    <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                        Sesuaikan penyebutan kategori di halaman publik event (misal ubah <strong>Lomba</strong> menjadi <strong>Fun Run</strong>). Kosongkan untuk tetap memakai default <strong>Lomba</strong>.
                    </p>
                </div>
                <div class="shrink-0 rounded-md bg-slate-950 border border-slate-800 px-3 py-2 text-xs">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-lime-400" x-text="previewEyebrow()"></div>
                    <div class="text-sm font-bold text-white mt-0.5" x-text="previewHeading()"></div>
                </div>
            </div>

            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-xs font-medium text-slate-300 mr-1">Preset cepat:</span>
                    <template x-for="preset in presets" :key="preset">
                        <button
                            type="button"
                            @click="applyPreset(preset)"
                            class="px-2.5 py-1 rounded text-xs font-semibold border transition cursor-pointer"
                            :class="(effectiveTerm().toLowerCase() === preset.toLowerCase()) ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-950 text-slate-200 border-slate-700 hover:border-slate-500'"
                            x-text="preset"
                        ></button>
                    </template>
                </div>

                <div>
                    <label for="eo_label_category_term" class="block text-xs font-semibold text-slate-200 mb-1">Istilah Kegiatan</label>
                    <input
                        id="eo_label_category_term"
                        type="text"
                        name="premium_amenities[labels][category_term]"
                        x-model="term"
                        maxlength="40"
                        placeholder="Default: Lomba (contoh: Fun Run, Race, Trail Run)"
                        class="w-full sm:max-w-md bg-slate-950 border border-slate-700 rounded-md px-3 py-2 text-sm text-white placeholder:text-slate-400 focus:border-lime-400 focus:outline-none"
                    >
                </div>

                <div>
                    <button
                        type="button"
                        @click="showAdvanced = !showAdvanced"
                        class="text-xs font-semibold text-slate-300 hover:text-lime-400 transition cursor-pointer"
                        x-text="showAdvanced ? 'Sembunyikan kustomisasi judul & deskripsi' : '+ Kustomisasi teks subjudul, judul & deskripsi (opsional)'"
                    ></button>
                </div>

                <div x-show="showAdvanced" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-800">
                    <div>
                        <label for="eo_label_category_eyebrow" class="block text-xs font-semibold text-slate-200 mb-1">Subjudul Seksi (Opsional)</label>
                        <input
                            id="eo_label_category_eyebrow"
                            type="text"
                            name="premium_amenities[labels][category_eyebrow]"
                            x-model="eyebrow"
                            maxlength="80"
                            :placeholder="'Otomatis: Pilihan Jarak ' + effectiveTerm()"
                            class="w-full bg-slate-950 border border-slate-700 rounded-md px-3 py-2 text-xs text-white placeholder:text-slate-400 focus:border-lime-400 focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="eo_label_category_heading" class="block text-xs font-semibold text-slate-200 mb-1">Judul Seksi (Opsional)</label>
                        <input
                            id="eo_label_category_heading"
                            type="text"
                            name="premium_amenities[labels][category_heading]"
                            x-model="heading"
                            maxlength="80"
                            :placeholder="'Otomatis: Kategori ' + effectiveTerm()"
                            class="w-full bg-slate-950 border border-slate-700 rounded-md px-3 py-2 text-xs text-white placeholder:text-slate-400 focus:border-lime-400 focus:outline-none"
                        >
                    </div>
                    <div class="sm:col-span-2">
                        <label for="eo_label_category_subtitle" class="block text-xs font-semibold text-slate-200 mb-1">Deskripsi Seksi (Opsional)</label>
                        <input
                            id="eo_label_category_subtitle"
                            type="text"
                            name="premium_amenities[labels][category_subtitle]"
                            x-model="subtitle"
                            maxlength="220"
                            placeholder="Kosongkan untuk memakai deskripsi bawaan tema"
                            class="w-full bg-slate-950 border border-slate-700 rounded-md px-3 py-2 text-xs text-white placeholder:text-slate-400 focus:border-lime-400 focus:outline-none"
                        >
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
