@php
    $formId = $formId ?? 'pacerRegisterForm';
    $citiesList = $cities ?? collect();
    $isModal = (bool) ($isModal ?? false);
@endphp

<form id="{{ $formId }}"
      method="POST"
      action="{{ route('pacer.register.store') }}"
      enctype="multipart/form-data"
      class="rl27-pacer-reg-form space-y-6"
      data-pacer-register-form>
    @csrf

    {{-- Inline Error Box (AJAX + Server Fallback) --}}
    <div data-reg-errors class="{{ $errors->any() ? '' : 'hidden' }} rounded-md bg-rose-500/15 border border-rose-500/40 p-4 text-xs text-rose-400">
        <ul data-reg-errors-list class="list-disc pl-5 space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>

    <div data-reg-success class="hidden rounded-md bg-rl-surface-2 border border-rl-accent p-4 text-xs text-rl-text"></div>

    {{-- 3-Step Indicator --}}
    <div class="grid grid-cols-3 gap-2 sm:gap-3 border-b border-rl-border pb-5">
        <button type="button" data-reg-step-tab="1"
                class="rl27-reg-step-btn text-left p-3 rounded-md border transition-colors cursor-pointer bg-rl-surface-2 border-rl-accent text-rl-text">
            <span class="block text-[10px] rl27-mono font-bold" style="color: var(--rl27-accent-text);">01 / LANGKAH</span>
            <span class="block text-xs sm:text-sm font-bold mt-0.5 truncate" style="font-family: var(--rl27-display);">Data Diri &amp; Akun</span>
        </button>
        <button type="button" data-reg-step-tab="2"
                class="rl27-reg-step-btn text-left p-3 rounded-md border transition-colors cursor-pointer bg-rl-surface-2 border-rl-border text-rl-secondary hover:text-rl-text">
            <span class="block text-[10px] rl27-mono font-bold text-rl-muted">02 / LANGKAH</span>
            <span class="block text-xs sm:text-sm font-bold mt-0.5 truncate" style="font-family: var(--rl27-display);">Range Pace &amp; PB</span>
        </button>
        <button type="button" data-reg-step-tab="3"
                class="rl27-reg-step-btn text-left p-3 rounded-md border transition-colors cursor-pointer bg-rl-surface-2 border-rl-border text-rl-secondary hover:text-rl-text">
            <span class="block text-[10px] rl27-mono font-bold text-rl-muted">03 / LANGKAH</span>
            <span class="block text-xs sm:text-sm font-bold mt-0.5 truncate" style="font-family: var(--rl27-display);">Tarif &amp; Syarat</span>
        </button>
    </div>

    {{-- STEP 1: DATA DIRI & AKUN --}}
    <div data-reg-panel="1" class="space-y-4">
        <div>
            <div class="rl27-mono text-[10px] text-rl-muted">LANGKAH 01</div>
            <h2 class="text-lg font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">Data Diri &amp; Kontak Pacer</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                <input name="name" type="text" value="{{ old('name') }}" required placeholder="Nama sesuai identitas"
                       class="rl27-tool-field !min-h-[42px]">
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Nama Panggilan (Opsional)</label>
                <input name="nickname" type="text" value="{{ old('nickname') }}" placeholder="Contoh: Coach Budi"
                       class="rl27-tool-field !min-h-[42px]">
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Email <span class="text-rose-500">*</span></label>
                <input name="email" type="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                       class="rl27-tool-field !min-h-[42px]">
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Nomor HP / WhatsApp <span class="text-rose-500">*</span></label>
                <input name="phone" type="tel" value="{{ old('phone') }}" required placeholder="081234567890"
                       class="rl27-tool-field !min-h-[42px] font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Password <span class="text-rose-500">*</span></label>
                <input name="password" type="password" required minlength="6" placeholder="Minimal 6 karakter"
                       class="rl27-tool-field !min-h-[42px]">
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Konfirmasi Password <span class="text-rose-500">*</span></label>
                <input name="password_confirmation" type="password" required minlength="6" placeholder="Ulangi password"
                       class="rl27-tool-field !min-h-[42px]">
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Kota Domisili</label>
                <select name="city_id" class="rl27-tool-field !min-h-[42px]">
                    <option value="">Pilih Kota</option>
                    @foreach($citiesList as $city)
                        <option value="{{ $city->id }}" {{ old('city_id') == $city->id ? 'selected' : '' }}>
                            {{ $city->name }}{{ $city->province ? ', '.$city->province->name : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Jenis Kelamin</label>
                <select name="gender" class="rl27-tool-field !min-h-[42px]">
                    <option value="">Pilih</option>
                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Laki-laki</option>
                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Perempuan</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-rl-text mb-1.5">Foto Profil (JPG/PNG/WebP, maks. 1MB)</label>
            <input name="image" type="file" accept="image/jpeg,image/png,image/webp"
                   class="rl27-tool-field !min-h-[42px] !py-2 text-xs">
        </div>

        <div class="flex items-center justify-between gap-3 pt-4 border-t border-rl-border">
            <a href="{{ route('pacer.register.status') }}" class="text-xs font-semibold hover:underline" style="color: var(--rl27-accent-text);">
                Sudah daftar? Cek Status &rarr;
            </a>
            <button type="button" data-reg-next="2" class="rl27-btn rl27-btn-primary !min-h-[42px] !px-5 !text-xs">
                Lanjut ke Range Pace <span class="rl27-arrow">&rarr;</span>
            </button>
        </div>
    </div>

    {{-- STEP 2: RANGE PACE & PENGALAMAN --}}
    <div data-reg-panel="2" class="hidden space-y-4">
        <div>
            <div class="rl27-mono text-[10px] text-rl-muted">LANGKAH 02</div>
            <h2 class="text-lg font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">Range Pace Sanggup &amp; Pengalaman</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Kategori Utama <span class="text-rose-500">*</span></label>
                <select name="category" required class="rl27-tool-field !min-h-[42px]">
                    <option value="5K" {{ old('category') === '5K' ? 'selected' : '' }}>5K</option>
                    <option value="10K" {{ old('category', '10K') === '10K' ? 'selected' : '' }}>10K</option>
                    <option value="HM (21K)" {{ old('category') === 'HM (21K)' ? 'selected' : '' }}>HM (21K)</option>
                    <option value="FM (42K)" {{ old('category') === 'FM (42K)' ? 'selected' : '' }}>FM (42K)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Total Race Resmi</label>
                <input name="total_races" type="number" min="0" max="500" value="{{ old('total_races', 5) }}"
                       class="rl27-tool-field !min-h-[42px] font-mono">
            </div>
        </div>

        {{-- Range Pace yang Sanggup --}}
        <div class="rounded-lg bg-rl-surface-2 border border-rl-border p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="text-xs font-bold text-rl-text">Range Pace yang Kamu Sanggup (menit/km) <span class="text-rose-500">*</span></div>
                    <p class="text-[11px] text-rl-muted mt-0.5">Isi pace tercepat sampai paling santai yang sanggup kamu jaga dengan stabil.</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] rl27-mono text-rl-muted mb-1">PACE TERCEPAT</label>
                    <div class="relative">
                        <input name="pace_min" type="text" value="{{ old('pace_min') }}" required placeholder="4:30"
                               class="rl27-tool-field !min-h-[42px] font-mono pr-11">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] rl27-mono text-rl-muted">/km</span>
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] rl27-mono text-rl-muted mb-1">PACE TERSANTAI</label>
                    <div class="relative">
                        <input name="pace_max" type="text" value="{{ old('pace_max') }}" required placeholder="6:00"
                               class="rl27-tool-field !min-h-[42px] font-mono pr-11">
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] rl27-mono text-rl-muted">/km</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <span class="text-[11px] text-rl-muted mr-1">Preset cepat:</span>
                @foreach([['4:00', '5:00'], ['4:30', '5:45'], ['5:00', '6:30'], ['6:00', '7:30']] as [$pMin, $pMax])
                    <button type="button"
                            data-pace-preset-min="{{ $pMin }}"
                            data-pace-preset-max="{{ $pMax }}"
                            class="px-2.5 py-1 rounded bg-rl-surface border border-rl-border hover:border-rl-accent text-[11px] font-mono text-rl-text cursor-pointer transition-colors">
                        {{ $pMin }} - {{ $pMax }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs text-rl-muted mb-1">PB 5K</label>
                <input name="pb5k" value="{{ old('pb5k') }}" placeholder="00:22:30" class="rl27-tool-field !min-h-[38px] !text-xs font-mono">
            </div>
            <div>
                <label class="block text-xs text-rl-muted mb-1">PB 10K</label>
                <input name="pb10k" value="{{ old('pb10k') }}" placeholder="00:46:00" class="rl27-tool-field !min-h-[38px] !text-xs font-mono">
            </div>
            <div>
                <label class="block text-xs text-rl-muted mb-1">PB Half Marathon</label>
                <input name="pbhm" value="{{ old('pbhm') }}" placeholder="01:45:00" class="rl27-tool-field !min-h-[38px] !text-xs font-mono">
            </div>
            <div>
                <label class="block text-xs text-rl-muted mb-1">PB Full Marathon</label>
                <input name="pbfm" value="{{ old('pbfm') }}" placeholder="03:45:00" class="rl27-tool-field !min-h-[38px] !text-xs font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">URL Profil Strava (Disarankan)</label>
                <input name="strava_url" type="url" value="{{ old('strava_url') }}" placeholder="https://strava.com/athletes/..."
                       class="rl27-tool-field !min-h-[40px] !text-xs">
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">URL Instagram</label>
                <input name="instagram_url" type="url" value="{{ old('instagram_url') }}" placeholder="https://instagram.com/..."
                       class="rl27-tool-field !min-h-[40px] !text-xs">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-rl-text mb-1.5">Portofolio Race (pisahkan dengan koma)</label>
            <input name="race_portfolio" type="text" value="{{ old('race_portfolio') }}" placeholder="Borobudur Marathon, Jakarta Marathon, Pocari Sweat Run"
                   class="rl27-tool-field !min-h-[40px]">
        </div>

        <div>
            <label class="block text-xs font-bold text-rl-text mb-1.5">Bio Singkat &amp; Gaya Pacing</label>
            <textarea name="bio" rows="3" placeholder="Ceritakan pengalaman pacing, strategi negative split, dan cara kamu mendampingi runner."
                      class="rl27-tool-field !min-h-[84px] py-2.5">{{ old('bio') }}</textarea>
        </div>

        <div class="flex items-center justify-between gap-3 pt-4 border-t border-rl-border">
            <button type="button" data-reg-next="1" class="rl27-btn rl27-btn-outline !min-h-[42px] !px-4 !text-xs">
                &larr; Kembali
            </button>
            <button type="button" data-reg-next="3" class="rl27-btn rl27-btn-primary !min-h-[42px] !px-5 !text-xs">
                Lanjut ke Tarif &amp; Syarat <span class="rl27-arrow">&rarr;</span>
            </button>
        </div>
    </div>

    {{-- STEP 3: TARIF AWAL & SYARAT WAJIB --}}
    <div data-reg-panel="3" class="hidden space-y-5">
        <div>
            <div class="rl27-mono text-[10px] text-rl-muted">LANGKAH 03</div>
            <h2 class="text-lg font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">Tarif Awal &amp; Persetujuan Kebijakan Pacer</h2>
            <p class="text-xs text-rl-secondary mt-1">
                Pasang tarif awal (Rp 100.000 - Rp 10.000.000) dan tambah paket/addon di dashboard setelah aktif. Fee platform 10% dipotong dari sisi pacer.
            </p>
        </div>

        <div class="rounded-lg bg-rl-surface-2 border border-rl-border p-4 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Nama Tarif Awal</label>
                <input name="initial_rate_label" type="text" value="{{ old('initial_rate_label', 'Pacing 10K') }}" maxlength="80"
                       class="rl27-tool-field !min-h-[40px]">
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Mode Tarif</label>
                <select name="initial_pricing_type" class="rl27-tool-field !min-h-[40px]">
                    <option value="distance" {{ old('initial_pricing_type', 'distance') === 'distance' ? 'selected' : '' }}>Per Jarak</option>
                    <option value="hourly" {{ old('initial_pricing_type') === 'hourly' ? 'selected' : '' }}>Per Jam (Latihan)</option>
                    <option value="race_package" {{ old('initial_pricing_type') === 'race_package' ? 'selected' : '' }}>Per Paket Lomba</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-rl-text mb-1.5">Tarif (Rupiah)</label>
                <input name="initial_price" type="number" min="100000" max="10000000" step="10000" value="{{ old('initial_price', 300000) }}"
                       class="rl27-tool-field !min-h-[40px] font-mono">
            </div>
        </div>

        <div class="rounded-lg bg-rl-surface-2 border border-rl-border p-4 sm:p-5 space-y-3.5">
            <div class="text-[11px] rl27-mono font-bold uppercase tracking-wider" style="color: var(--rl27-accent-text);">
                Syarat Wajib Pacer RuangLari
            </div>

            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="agree_drink_support" value="1" {{ old('agree_drink_support') ? 'checked' : '' }} required class="mt-1 rounded">
                <span class="text-xs text-rl-secondary leading-relaxed">
                    <strong class="text-rl-text">Support drink:</strong> Saya bersedia menyediakan dan membawakan minuman (botol/gelas) untuk runner di titik yang disepakati sepanjang lomba atau latihan.
                </span>
            </label>

            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="agree_pace_commitment" value="1" {{ old('agree_pace_commitment') ? 'checked' : '' }} required class="mt-1 rounded">
                <span class="text-xs text-rl-secondary leading-relaxed">
                    <strong class="text-rl-text">Pace sesuai permintaan &amp; respons 24 jam:</strong> Saya wajib mengatur pace mengikuti target runner dalam rentang kemampuan saya, melaporkan pace real setelah selesai, dan merespons booking maksimal 24 jam.
                </span>
            </label>

            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="agree_platform_only" value="1" {{ old('agree_platform_only') ? 'checked' : '' }} required class="mt-1 rounded">
                <span class="text-xs text-rl-secondary leading-relaxed">
                    <strong class="text-rl-text">Transaksi di dalam RuangLari &amp; fee 10%:</strong> Saya tidak akan mengajak runner bertransaksi di luar platform RuangLari. Saya memahami fee platform 10% dan akun aktif setelah lolos verifikasi admin.
                </span>
            </label>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-rl-border">
            <button type="button" data-reg-next="2" class="rl27-btn rl27-btn-outline w-full sm:w-auto !min-h-[42px] !px-4 !text-xs">
                &larr; Kembali
            </button>
            <button type="submit" data-reg-submit class="rl27-btn rl27-btn-primary w-full sm:w-auto !min-h-[44px] !px-6 !text-sm">
                Kirim Pendaftaran Pacer <span class="rl27-arrow">&rarr;</span>
            </button>
        </div>
    </div>
</form>

@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-pacer-register-form]').forEach(function (form) {
        if (form.dataset.regBound === '1') return;
        form.dataset.regBound = '1';

        const tabs = Array.from(form.querySelectorAll('[data-reg-step-tab]'));
        const panels = Array.from(form.querySelectorAll('[data-reg-panel]'));
        const errBox = form.querySelector('[data-reg-errors]');
        const errList = form.querySelector('[data-reg-errors-list]');
        const successBox = form.querySelector('[data-reg-success]');
        const submitBtn = form.querySelector('[data-reg-submit]');
        let currentStep = 1;

        function setStep(step) {
            currentStep = step;
            panels.forEach(function (panel) {
                panel.classList.toggle('hidden', parseInt(panel.dataset.regPanel, 10) !== step);
            });
            tabs.forEach(function (tab) {
                const active = parseInt(tab.dataset.regStepTab, 10) === step;
                tab.classList.toggle('border-rl-accent', active);
                tab.classList.toggle('border-rl-border', !active);
                tab.classList.toggle('text-rl-text', active);
                tab.classList.toggle('text-rl-secondary', !active);
                const kicker = tab.querySelector('.rl27-mono');
                if (kicker) {
                    kicker.style.color = active ? 'var(--rl27-accent-text)' : '';
                }
            });
        }

        function showErrors(messages) {
            if (!errBox || !errList) return;
            errList.innerHTML = '';
            messages.forEach(function (msg) {
                const li = document.createElement('li');
                li.textContent = msg;
                errList.appendChild(li);
            });
            errBox.classList.remove('hidden');
            errBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        function hideErrors() {
            if (errBox) errBox.classList.add('hidden');
        }

        function validatePanel(step) {
            const panel = form.querySelector(`[data-reg-panel="${step}"]`);
            if (!panel) return true;
            const fields = Array.from(panel.querySelectorAll('input, select, textarea'));
            for (let i = 0; i < fields.length; i++) {
                const el = fields[i];
                if (!el.checkValidity()) {
                    el.reportValidity();
                    return false;
                }
            }
            return true;
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                const target = parseInt(tab.dataset.regStepTab, 10) || 1;
                if (target > currentStep && !validatePanel(currentStep)) return;
                hideErrors();
                setStep(target);
            });
        });

        form.querySelectorAll('[data-reg-next]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = parseInt(btn.dataset.regNext, 10) || 1;
                if (target > currentStep && !validatePanel(currentStep)) return;
                hideErrors();
                setStep(target);
            });
        });

        form.querySelectorAll('[data-pace-preset-min]').forEach(function (presetBtn) {
            presetBtn.addEventListener('click', function () {
                const minInput = form.querySelector('input[name="pace_min"]');
                const maxInput = form.querySelector('input[name="pace_max"]');
                if (minInput) minInput.value = presetBtn.dataset.pacePresetMin || '';
                if (maxInput) maxInput.value = presetBtn.dataset.pacePresetMax || '';
            });
        });

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            hideErrors();

            for (let s = 1; s <= 3; s++) {
                const p = form.querySelector(`[data-reg-panel="${s}"]`);
                if (!p) continue;
                const invalid = Array.from(p.querySelectorAll('input, select, textarea')).find(el => !el.checkValidity());
                if (invalid) {
                    setStep(s);
                    invalid.reportValidity();
                    return;
                }
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.dataset.origHtml = submitBtn.innerHTML;
                submitBtn.textContent = 'Mengirim Pendaftaran...';
            }

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: new FormData(form)
                });

                const data = await res.json().catch(() => ({}));

                if (res.ok && data.success) {
                    if (successBox) {
                        successBox.textContent = data.message || 'Pendaftaran berhasil! Mengarahkan...';
                        successBox.classList.remove('hidden');
                    }
                    if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                        return;
                    }
                }

                if (res.status === 422 && data.errors) {
                    const msgs = [];
                    let jumpStep = 1;
                    const step2Fields = ['category', 'pace_min', 'pace_max', 'total_races', 'pb5k', 'pb10k', 'pbhm', 'pbfm', 'strava_url', 'instagram_url', 'race_portfolio', 'bio'];
                    const step3Fields = ['initial_rate_label', 'initial_pricing_type', 'initial_price', 'agree_drink_support', 'agree_pace_commitment', 'agree_platform_only'];

                    Object.keys(data.errors).forEach(function (field) {
                        (data.errors[field] || []).forEach(m => msgs.push(m));
                        if (step3Fields.includes(field)) jumpStep = Math.max(jumpStep, 3);
                        else if (step2Fields.includes(field)) jumpStep = Math.max(jumpStep, 2);
                    });

                    setStep(jumpStep);
                    showErrors(msgs.length ? msgs : ['Periksa kembali data pendaftaran Anda.']);
                } else {
                    showErrors([data.message || 'Gagal memproses pendaftaran. Silakan coba lagi.']);
                }
            } catch (err) {
                showErrors(['Terjadi gangguan koneksi saat mengirim pendaftaran.']);
            } finally {
                if (submitBtn && submitBtn.dataset.origHtml) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = submitBtn.dataset.origHtml;
                }
            }
        });

        setStep(1);
    });
});
</script>
@endpush
@endonce
