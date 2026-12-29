@php
    $podiumService = app(\App\Services\EventCertificateService::class);
    $podiumEnabled = $podiumService->isPodiumSectionEnabled($event);
    $podiumGroups = $podiumService->getPodiumGroups($event);
    $hasPodiumEntries = ! empty($podiumGroups);

    $tpl = strtolower((string) ($event->template ?? ''));
    $variant = $podiumVariant ?? (
        str_contains($tpl, 'beach') ? 'beach'
        : ((str_contains($tpl, 'dark') || str_contains($tpl, 'golden')) ? 'dark' : 'light')
    );

    $themeMap = [
        'beach' => [
            'section' => 'background:#f4f0e6; color:#0f172a; border-top:1px solid #d6d0c4; border-bottom:1px solid #d6d0c4;',
            'card' => 'background:#fffdf8; border:1px solid #d6d0c4; color:#0f172a;',
            'card_top1' => 'background:#fffdf8; border:2px solid #0284c7; color:#0f172a;',
            'inset' => 'background:#ede8db; border:1px solid #d6d0c4; color:#0f172a;',
            'muted' => 'color:#475569;',
            'accent_bg' => 'background:#0284c7; color:#ffffff;',
            'accent_text' => 'color:#0369a1;',
            'border' => 'border-color:#d6d0c4;',
            'btn_primary' => 'background:#0284c7; color:#ffffff;',
            'btn_secondary' => 'background:#fffdf8; color:#0f172a; border:1px solid #94a3b8;',
        ],
        'dark' => [
            'section' => 'background:#0a0f18; color:#f8fafc; border-top:1px solid #1e293b; border-bottom:1px solid #1e293b;',
            'card' => 'background:#111827; border:1px solid #1f2937; color:#f8fafc;',
            'card_top1' => 'background:#111827; border:2px solid #ccff00; color:#f8fafc;',
            'inset' => 'background:#0f172a; border:1px solid #1f2937; color:#f8fafc;',
            'muted' => 'color:#cbd5e1;',
            'accent_bg' => 'background:#ccff00; color:#0a0f18;',
            'accent_text' => 'color:#ccff00;',
            'border' => 'border-color:#1f2937;',
            'btn_primary' => 'background:#ccff00; color:#0a0f18;',
            'btn_secondary' => 'background:#1f2937; color:#f8fafc; border:1px solid #334155;',
        ],
        'light' => [
            'section' => 'background:#f8fafc; color:#0f172a; border-top:1px solid #e2e8f0; border-bottom:1px solid #e2e8f0;',
            'card' => 'background:#ffffff; border:1px solid #e2e8f0; color:#0f172a;',
            'card_top1' => 'background:#ffffff; border:2px solid #0f172a; color:#0f172a;',
            'inset' => 'background:#f1f5f9; border:1px solid #cbd5e1; color:#0f172a;',
            'muted' => 'color:#475569;',
            'accent_bg' => 'background:#0f172a; color:#ffffff;',
            'accent_text' => 'color:#0f172a;',
            'border' => 'border-color:#e2e8f0;',
            'btn_primary' => 'background:#0f172a; color:#ffffff;',
            'btn_secondary' => 'background:#ffffff; color:#0f172a; border:1px solid #cbd5e1;',
        ],
    ];
    $pStyle = $themeMap[$variant] ?? $themeMap['light'];
@endphp

@if($podiumEnabled || $hasPodiumEntries)
<section id="hasil-podium" style="{{ $pStyle['section'] }}" class="py-12 md:py-16 px-4 sm:px-6 lg:px-8">
    <div class="max-w-5xl mx-auto space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl md:text-3xl font-bold" style="font-family:'Inter Tight','Sora',sans-serif; letter-spacing:-0.025em;">
                    Hasil &amp; Podium
                </h2>
                <p class="text-sm mt-1 max-w-2xl" style="{{ $pStyle['muted'] }}">
                    Daftar pemenang yang telah diverifikasi panitia. Cari nomor BIB Anda di bawah untuk mengunduh e-certificate JPG siap bagikan ke IG Story.
                </p>
            </div>
            @if($hasPodiumEntries)
                <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold shrink-0" style="{{ $pStyle['accent_bg'] }}">
                    Terverifikasi Panitia
                </span>
            @endif
        </div>

        @if($hasPodiumEntries)
            @php $groupKeys = array_keys($podiumGroups); @endphp
            @if(count($groupKeys) > 1)
                <div class="flex flex-wrap gap-2" role="tablist" aria-label="Kategori podium">
                    @foreach($groupKeys as $idx => $gKey)
                        <button
                            type="button"
                            data-rl-podium-tab="{{ $idx }}"
                            onclick="window.rlSwitchPodiumTab({{ $idx }})"
                            class="px-3.5 py-2 rounded-md text-xs font-semibold cursor-pointer transition"
                            style="{{ $idx === 0 ? $pStyle['btn_primary'] : $pStyle['btn_secondary'] }}"
                        >
                            {{ $gKey }}
                        </button>
                    @endforeach
                </div>
            @endif

            @foreach($groupKeys as $idx => $gKey)
                @php
                    $entries = $podiumGroups[$gKey];
                    $top3 = array_values(array_filter($entries, fn ($e) => $e['position'] <= 3));
                    $rest = array_values(array_filter($entries, fn ($e) => $e['position'] > 3));
                    $pos1 = collect($top3)->firstWhere('position', 1);
                    $pos2 = collect($top3)->firstWhere('position', 2);
                    $pos3 = collect($top3)->firstWhere('position', 3);
                    $displayOrder = array_filter([$pos2, $pos1, $pos3]);
                @endphp
                <div data-rl-podium-panel="{{ $idx }}" class="{{ $idx === 0 ? '' : 'hidden' }} space-y-5">
                    @if(! empty($displayOrder))
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                            @foreach($displayOrder as $item)
                                @php
                                    $isFirst = $item['position'] === 1;
                                    $mobileOrder = $item['position'] === 1 ? 'order-1 md:order-2' : ($item['position'] === 2 ? 'order-2 md:order-1' : 'order-3 md:order-3');
                                @endphp
                                <div class="{{ $mobileOrder }} rounded-lg p-5 {{ $isFirst ? 'md:pb-8' : '' }} space-y-3" style="{{ $isFirst ? $pStyle['card_top1'] : $pStyle['card'] }}">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2.5 py-1 rounded text-xs font-bold font-mono" style="{{ $isFirst ? $pStyle['accent_bg'] : $pStyle['inset'] }}">
                                            JUARA {{ $item['position'] }}
                                        </span>
                                        <span class="text-xs font-mono" style="{{ $pStyle['muted'] }}">
                                            BIB {{ $item['bib_number'] ?: '-' }}
                                        </span>
                                    </div>
                                    <div>
                                        <div class="text-lg font-bold leading-snug" style="font-family:'Inter Tight','Sora',sans-serif;">
                                            {{ $item['name'] }}
                                        </div>
                                        <div class="text-xs mt-1" style="{{ $pStyle['muted'] }}">
                                            {{ $item['label'] }}
                                        </div>
                                    </div>
                                    @if(! empty($item['result_time']))
                                        <div class="text-xl font-bold font-mono pt-1" style="{{ $isFirst ? $pStyle['accent_text'] : '' }}">
                                            {{ $item['result_time'] }}
                                        </div>
                                    @endif
                                    @if(! empty($item['certificate_eligible']))
                                        <div class="flex flex-wrap gap-2 pt-1">
                                            <a href="{{ $item['certificate_story_url'] }}" class="px-3 py-1.5 rounded-md text-xs font-semibold" style="{{ $pStyle['btn_primary'] }}">
                                                IG Story JPG
                                            </a>
                                            <a href="{{ $item['certificate_landscape_url'] }}" class="px-3 py-1.5 rounded-md text-xs font-semibold" style="{{ $pStyle['btn_secondary'] }}">
                                                Sertifikat JPG
                                            </a>
                                        </div>
                                    @else
                                        <div class="text-xs pt-1" style="{{ $pStyle['muted'] }}">
                                            Sertifikat tersedia setelah racepack diambil.
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if(! empty($rest))
                        <div class="rounded-lg overflow-hidden" style="{{ $pStyle['card'] }}">
                            <div class="px-4 py-3 text-xs font-semibold border-b" style="{{ $pStyle['border'] }} {{ $pStyle['muted'] }}">
                                Peringkat 4 sampai 10 · {{ $gKey }}
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <tbody>
                                        @foreach($rest as $row)
                                            <tr class="border-b last:border-b-0" style="{{ $pStyle['border'] }}">
                                                <td class="px-4 py-3 font-mono font-bold whitespace-nowrap">#{{ $row['position'] }}</td>
                                                <td class="px-4 py-3 font-semibold">{{ $row['name'] }}</td>
                                                <td class="px-4 py-3 font-mono whitespace-nowrap" style="{{ $pStyle['muted'] }}">BIB {{ $row['bib_number'] ?: '-' }}</td>
                                                <td class="px-4 py-3 font-mono whitespace-nowrap">
                                                    @if(! empty($row['result_time']))
                                                        {{ $row['result_time'] }}
                                                    @else
                                                        <span class="text-xs" style="{{ $pStyle['muted'] }}">Terverifikasi</span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    @if($row['certificate_eligible'])
                                                        <a href="{{ $row['certificate_story_url'] }}" class="text-xs font-semibold underline" style="{{ $pStyle['accent_text'] }}">
                                                            Unduh JPG
                                                        </a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        @else
            <div class="rounded-lg p-6 text-sm" style="{{ $pStyle['card'] }} {{ $pStyle['muted'] }}">
                Hasil podium sedang diverifikasi panitia dan akan segera ditampilkan.
            </div>
        @endif

        <!-- Cari No. BIB & Unduh E-Certificate -->
        <div class="rounded-lg p-5 sm:p-6 space-y-4" style="{{ $pStyle['card'] }}">
            <div>
                <h3 class="text-lg font-bold" style="font-family:'Inter Tight','Sora',sans-serif;">
                    Cari No. BIB &amp; Unduh E-Certificate
                </h3>
                <p class="text-xs mt-1" style="{{ $pStyle['muted'] }}">
                    Masukkan nomor BIB untuk mencari otomatis. E-certificate JPG tersedia bagi peserta lunas yang sudah mengambil racepack.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5">
                <input
                    id="rlCertBibInput"
                    type="text"
                    inputmode="text"
                    autocomplete="off"
                    placeholder="Masukkan nomor BIB (contoh: 1024)"
                    class="flex-1 rounded-md px-4 py-2.5 text-sm font-mono border"
                    style="{{ $pStyle['inset'] }}"
                    aria-label="Nomor BIB"
                >
                <button
                    type="button"
                    id="rlCertSearchBtn"
                    class="px-5 py-2.5 rounded-md text-sm font-semibold cursor-pointer shrink-0"
                    style="{{ $pStyle['btn_primary'] }}"
                >
                    Cari BIB
                </button>
            </div>

            <div id="rlCertResult" class="hidden rounded-md p-4 space-y-3" style="{{ $pStyle['inset'] }}" aria-live="polite"></div>
        </div>
    </div>
</section>

<script>
(() => {
    const lookupUrl = @js(route('api.events.bib-check', ['slug' => $event->slug], false));
    const input = document.getElementById('rlCertBibInput');
    const btn = document.getElementById('rlCertSearchBtn');
    const out = document.getElementById('rlCertResult');
    const btnPrimaryStyle = @js($pStyle['btn_primary']);
    const btnSecondaryStyle = @js($pStyle['btn_secondary']);
    const mutedStyle = @js($pStyle['muted']);
    let timer = null;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[m]));
    }

    async function search() {
        const bib = (input?.value || '').trim();
        if (!bib) {
            out.classList.add('hidden');
            out.innerHTML = '';
            return;
        }
        out.classList.remove('hidden');
        out.innerHTML = '<div class="text-xs" style="' + mutedStyle + '">Mencari nomor BIB...</div>';
        try {
            const res = await fetch(lookupUrl + '?bib=' + encodeURIComponent(bib), { headers: { 'Accept': 'application/json' } });
            const json = await res.json();
            if (!json.found || !json.participant) {
                out.innerHTML = '<div class="text-sm font-semibold">Nomor BIB tidak ditemukan pada event ini. Periksa kembali angka yang dimasukkan.</div>';
                return;
            }
            const p = json.participant;
            const timeHtml = p.result_time_formatted
                ? '<div class="font-mono text-sm font-bold">Waktu tempuh: ' + esc(p.result_time_formatted) + '</div>'
                : '<div class="text-xs" style="' + mutedStyle + '">Peserta telah menyelesaikan lari dan berpartisipasi pada acara ini.</div>';
            const podiumHtml = p.podium_position
                ? '<div class="inline-block px-2 py-0.5 rounded text-xs font-bold font-mono" style="' + btnPrimaryStyle + '">' + esc(p.podium_label || ('Juara ' + p.podium_position)) + '</div>'
                : '';
            const actionsHtml = p.certificate_eligible
                ? '<div class="flex flex-wrap gap-2 pt-1">' +
                    '<a href="' + esc(p.certificate_story_url) + '" class="px-4 py-2 rounded-md text-xs font-semibold" style="' + btnPrimaryStyle + '">Unduh IG Story (JPG)</a>' +
                    '<a href="' + esc(p.certificate_landscape_url) + '" class="px-4 py-2 rounded-md text-xs font-semibold" style="' + btnSecondaryStyle + '">Unduh Sertifikat (JPG)</a>' +
                  '</div>'
                : '<div class="text-xs font-semibold" style="' + mutedStyle + '">E-certificate belum tersedia. Pastikan pembayaran sudah lunas dan racepack telah diambil.</div>';

            out.innerHTML =
                '<div class="space-y-2">' +
                    '<div class="flex flex-wrap items-center justify-between gap-2">' +
                        '<div class="text-base font-bold">' + esc(p.bib_name || p.name) + '</div>' +
                        '<div class="font-mono text-xs font-semibold" style="' + mutedStyle + '">BIB ' + esc(p.bib_number) + ' · ' + esc(p.category) + '</div>' +
                    '</div>' +
                    podiumHtml +
                    timeHtml +
                    actionsHtml +
                '</div>';
        } catch (e) {
            out.innerHTML = '<div class="text-sm font-semibold">Gagal mencari nomor BIB. Coba kembali beberapa saat lagi.</div>';
        }
    }

    input?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 300);
    });
    input?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(timer);
            search();
        }
    });
    btn?.addEventListener('click', search);

    window.rlSwitchPodiumTab = function (activeIdx) {
        document.querySelectorAll('[data-rl-podium-panel]').forEach(el => {
            el.classList.toggle('hidden', Number(el.dataset.rlPodiumPanel) !== activeIdx);
        });
        document.querySelectorAll('[data-rl-podium-tab]').forEach(el => {
            const on = Number(el.dataset.rlPodiumTab) === activeIdx;
            el.setAttribute('style', on ? btnPrimaryStyle : btnSecondaryStyle);
        });
    };
})();
</script>
@endif
