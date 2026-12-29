@php
    $podiumEndpointBase = $podiumEndpointBase ?? '';
    $podiumVisibilityUrl = $podiumVisibilityUrl ?? '';
    $podiumEnabled = (bool) ($podiumEnabled ?? false);
@endphp

<div id="rlPodiumModal" class="hidden fixed inset-0 z-[120] items-center justify-center p-4" style="background: rgba(15, 23, 42, 0.72);" role="dialog" aria-modal="true" aria-labelledby="rlPodiumModalTitle">
    <div class="w-full max-w-md rounded-lg border p-5 sm:p-6 space-y-4" style="background: var(--rl-surface, #ffffff); border-color: var(--rl-border, #cbd5e1); color: var(--rl-text, #0f172a);">
        <div class="flex items-start justify-between gap-3 pb-3 border-b" style="border-color: var(--rl-border, #e2e8f0);">
            <div>
                <h3 id="rlPodiumModalTitle" class="text-lg font-bold" style="font-family: var(--rl-font-heading, 'Inter Tight', sans-serif); color: var(--rl-text, #0f172a);">
                    Verifikasi Status Juara
                </h3>
                <p id="rlPodiumParticipantMeta" class="text-xs mt-0.5" style="color: var(--rl-muted, #475569);">-</p>
            </div>
            <button type="button" onclick="window.rlClosePodiumModal()" class="px-2.5 py-1 rounded-md text-xs font-semibold border cursor-pointer" style="border-color: var(--rl-border-strong, #cbd5e1); color: var(--rl-text, #0f172a);">
                Tutup
            </button>
        </div>

        <form id="rlPodiumForm" class="space-y-4">
            <div>
                <label for="rlPodiumPos" class="block text-xs font-semibold mb-1.5" style="color: var(--rl-text, #0f172a);">Posisi Juara (1 sampai 10 Besar)</label>
                <select id="rlPodiumPos" class="w-full rounded-md border px-3 py-2 text-sm" style="background: var(--rl-surface-2, #f8fafc); border-color: var(--rl-border-strong, #cbd5e1); color: var(--rl-text, #0f172a);">
                    <option value="">Bukan Juara</option>
                    @for($i = 1; $i <= 10; $i++)
                        <option value="{{ $i }}">Juara {{ $i }}</option>
                    @endfor
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="rlPodiumGroup" class="block text-xs font-semibold mb-1.5" style="color: var(--rl-text, #0f172a);">Grup Podium</label>
                    <input id="rlPodiumGroup" type="text" list="rlPodiumGroupList" maxlength="60" placeholder="Putra / Putri / Master" class="w-full rounded-md border px-3 py-2 text-sm" style="background: var(--rl-surface-2, #f8fafc); border-color: var(--rl-border-strong, #cbd5e1); color: var(--rl-text, #0f172a);">
                    <datalist id="rlPodiumGroupList">
                        <option value="Putra"></option>
                        <option value="Putri"></option>
                        <option value="Umum"></option>
                        <option value="Master 40+"></option>
                        <option value="Master 45+"></option>
                        <option value="50+"></option>
                        <option value="Pelajar 13-17"></option>
                    </datalist>
                </div>

                <div>
                    <label for="rlPodiumTime" class="block text-xs font-semibold mb-1.5" style="color: var(--rl-text, #0f172a);">Waktu Tempuh (opsional)</label>
                    <input id="rlPodiumTime" type="text" maxlength="12" placeholder="HH:MM:SS" class="w-full rounded-md border px-3 py-2 text-sm font-mono" style="background: var(--rl-surface-2, #f8fafc); border-color: var(--rl-border-strong, #cbd5e1); color: var(--rl-text, #0f172a);">
                </div>
            </div>

            <div>
                <label for="rlPodiumLabel" class="block text-xs font-semibold mb-1.5" style="color: var(--rl-text, #0f172a);">Label Podium (opsional)</label>
                <input id="rlPodiumLabel" type="text" maxlength="120" placeholder="Otomatis: Juara X · Kategori Grup" class="w-full rounded-md border px-3 py-2 text-sm" style="background: var(--rl-surface-2, #f8fafc); border-color: var(--rl-border-strong, #cbd5e1); color: var(--rl-text, #0f172a);">
                <p class="text-xs mt-1.5" style="color: var(--rl-muted, #475569);">
                    Kosongkan waktu tempuh jika event tidak menggunakan pencatatan waktu. Sertifikat peserta otomatis menyesuaikan.
                </p>
            </div>

            <div id="rlPodiumError" class="hidden rounded-md border px-3 py-2 text-xs font-semibold" style="background: #fef2f2; border-color: #dc2626; color: #991b1b;"></div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="window.rlClosePodiumModal()" class="px-4 py-2 rounded-md border text-xs font-semibold cursor-pointer" style="border-color: var(--rl-border-strong, #cbd5e1); color: var(--rl-text, #0f172a);">
                    Batal
                </button>
                <button type="submit" id="rlPodiumSaveBtn" class="px-4 py-2 rounded-md text-xs font-semibold cursor-pointer" style="background: var(--rl-accent, #0f172a); color: var(--rl-accent-fg, #ffffff);">
                    Simpan Status
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const base = @js($podiumEndpointBase);
    const visUrl = @js($podiumVisibilityUrl);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let activeId = null;

    const modal = document.getElementById('rlPodiumModal');
    const errBox = document.getElementById('rlPodiumError');
    const posEl = document.getElementById('rlPodiumPos');
    const grpEl = document.getElementById('rlPodiumGroup');
    const timeEl = document.getElementById('rlPodiumTime');
    const lblEl = document.getElementById('rlPodiumLabel');
    const metaEl = document.getElementById('rlPodiumParticipantMeta');
    const saveBtn = document.getElementById('rlPodiumSaveBtn');

    window.rlOpenPodiumModal = function (data) {
        activeId = data.id;
        errBox.classList.add('hidden');
        errBox.textContent = '';
        metaEl.textContent = (data.name || '-') + ' · BIB ' + (data.bib || '-') + ' · ' + (data.category || 'Umum');
        posEl.value = data.position ? String(data.position) : '';
        grpEl.value = data.group || '';
        timeEl.value = data.time || '';
        lblEl.value = data.label || '';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    window.rlClosePodiumModal = function () {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        activeId = null;
    };

    async function submitPodium(forceReplace = false) {
        if (!activeId || !base) return;
        saveBtn.disabled = true;
        errBox.classList.add('hidden');
        try {
            const url = base.replace('__PARTICIPANT_ID__', encodeURIComponent(String(activeId)));
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    podium_position: posEl.value ? Number(posEl.value) : null,
                    podium_group: grpEl.value.trim(),
                    podium_label: lblEl.value.trim(),
                    result_time: timeEl.value.trim(),
                    force_replace: forceReplace,
                }),
            });
            const json = await res.json().catch(() => ({}));
            if (res.status === 409 && json.conflict && !forceReplace) {
                if (confirm(json.message)) {
                    await submitPodium(true);
                }
                return;
            }
            if (!res.ok || !json.success) {
                errBox.textContent = json.message || 'Gagal menyimpan status juara.';
                errBox.classList.remove('hidden');
                return;
            }
            window.rlClosePodiumModal();
            window.location.reload();
        } catch (e) {
            errBox.textContent = 'Terjadi gangguan jaringan saat menyimpan.';
            errBox.classList.remove('hidden');
        } finally {
            saveBtn.disabled = false;
        }
    }

    document.getElementById('rlPodiumForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        submitPodium(false);
    });

    window.rlTogglePodiumVisibility = async function (checkbox) {
        if (!visUrl) return;
        try {
            const res = await fetch(visUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ enabled: Boolean(checkbox.checked) }),
            });
            const json = await res.json().catch(() => ({}));
            if (!res.ok || !json.success) {
                checkbox.checked = !checkbox.checked;
                alert(json.message || 'Gagal mengubah visibilitas podium.');
            }
        } catch (e) {
            checkbox.checked = !checkbox.checked;
            alert('Gagal menghubungi server.');
        }
    };
})();
</script>
