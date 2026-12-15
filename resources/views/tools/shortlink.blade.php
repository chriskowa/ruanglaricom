@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@section('title', 'URL Shortener — RuangLari Tools')
@section('meta_description', 'Persingkat tautan event lari, rute Strava, atau link komunitas menjadi URL pendek RuangLari yang rapi dan mudah dibagikan.')

@section('content')
<div class="rl27-page pt-0 min-h-screen">
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('tools.index') }}">Running Tools</a>
                <span>/</span>
                <strong>URL Shortener</strong>
            </nav>
            <div class="rl27-tool-masthead-grid">
                <div>
                    <h1>URL <span class="accent">Shortener.</span></h1>
                    <p>Ubah tautan pendaftaran lomba, aktivitas Strava, atau file rute menjadi link pendek RuangLari yang bersih untuk bio Instagram dan grup WhatsApp.</p>
                </div>
                <div class="rl27-mono text-[11px] text-slate-300">
                    Riwayat tersimpan lokal di browser Anda
                </div>
            </div>
        </div>
    </section>

    @include('tools.partials.tool-quickbar', ['active' => 'shortlink'])

    <section class="rl27-section" style="padding: 40px 0 72px;">
        <div class="rl27-container" style="max-width: 960px;">
            <div class="rl27-tool-card">
                <div class="pb-4 mb-5 border-b border-[var(--rl27-line)] flex items-center justify-between gap-4">
                    <div>
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">01 / Buat Link Pendek</span>
                        <h2 class="text-lg font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Tautan Tujuan</h2>
                    </div>
                    <span class="rl27-tool-row-tag">Instan</span>
                </div>

                <form id="shortenForm" class="space-y-4">
                    @csrf
                    <div>
                        <label for="urlInput" class="block text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--rl27-secondary);">
                            Long URL / Tautan Panjang
                        </label>
                        <div class="flex flex-col md:flex-row gap-3">
                            <input type="url" id="urlInput" name="url" required
                                class="rl27-tool-field flex-1"
                                style="min-height: 48px;"
                                placeholder="https://strava.com/activities/... atau tautan pendaftaran event">
                            <button type="submit" id="submitBtn" class="rl27-btn rl27-btn-primary shrink-0">
                                <span id="btnText">Shorten URL</span>
                                <svg id="loadingSpinner" class="animate-spin h-4 w-4 hidden" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </button>
                        </div>
                        <p id="errorMessage" class="text-rose-500 text-xs font-bold mt-2 hidden"></p>
                    </div>
                </form>

                {{-- Result Area --}}
                <div id="resultArea" class="mt-6 pt-6 border-t border-[var(--rl27-line)] hidden">
                    <div class="rl27-tool-panel flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                        <div class="space-y-1 w-full md:w-auto min-w-0">
                            <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">Tautan Pendek Berhasil Dibuat</span>
                            <div class="text-lg md:text-xl font-bold break-all select-all font-mono" style="color: var(--rl27-text);" id="shortenedUrl"></div>
                            <div class="text-xs truncate max-w-md" style="color: var(--rl27-muted);" id="originalUrlPreview"></div>
                        </div>
                        <div class="flex gap-2 w-full md:w-auto shrink-0">
                            <button type="button" onclick="copyToClipboard()" id="copyBtn" class="rl27-btn rl27-btn-outline flex-1 md:flex-none" style="min-height: 42px; padding: 0 18px;">
                                <span id="copyBtnText">Salin Link</span>
                            </button>
                            <a href="" id="visitBtn" target="_blank" rel="noopener noreferrer" class="rl27-btn rl27-btn-primary flex-1 md:flex-none" style="min-height: 42px; padding: 0 18px;">
                                <span>Buka</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- History Table Card --}}
            <div id="historyCard" class="mt-6 rl27-tool-card hidden">
                <div class="flex items-center justify-between gap-4 mb-5">
                    <div>
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">02 / Riwayat Lokal</span>
                        <h3 class="text-lg font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Tautan Terakhir Anda</h3>
                    </div>
                    <button type="button" onclick="clearHistory()" class="rl27-mono text-[11px] font-bold text-rose-500 hover:underline cursor-pointer bg-transparent border-0">
                        Hapus Semua
                    </button>
                </div>

                <div class="rl27-price-table-wrap">
                    <table class="rl27-price-table">
                        <thead>
                            <tr>
                                <th>Original URL</th>
                                <th>Short URL</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        loadHistory();

        const form = document.getElementById('shortenForm');
        const urlInput = document.getElementById('urlInput');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const errorMessage = document.getElementById('errorMessage');
        const resultArea = document.getElementById('resultArea');
        const shortenedUrl = document.getElementById('shortenedUrl');
        const originalUrlPreview = document.getElementById('originalUrlPreview');
        const visitBtn = document.getElementById('visitBtn');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            errorMessage.classList.add('hidden');
            resultArea.classList.add('hidden');
            submitBtn.disabled = true;
            btnText.textContent = 'Memproses...';
            loadingSpinner.classList.remove('hidden');

            const url = urlInput.value.trim();

            try {
                const response = await fetch('{{ route("tools.shortlink.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ url })
                });

                const data = await response.json();

                if (response.ok) {
                    shortenedUrl.textContent = data.short_url;
                    originalUrlPreview.textContent = url;
                    visitBtn.href = data.short_url;
                    resultArea.classList.remove('hidden');
                    saveToHistory(url, data.short_url, data.code);
                    urlInput.value = '';
                } else {
                    errorMessage.textContent = data.message || 'Gagal menyingkat URL. Silakan periksa kembali.';
                    errorMessage.classList.remove('hidden');
                }
            } catch (err) {
                console.error(err);
                errorMessage.textContent = 'Terjadi kesalahan koneksi. Silakan coba lagi.';
                errorMessage.classList.remove('hidden');
            } finally {
                submitBtn.disabled = false;
                btnText.textContent = 'Shorten URL';
                loadingSpinner.classList.add('hidden');
            }
        });
    });

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getHistory() {
        return JSON.parse(localStorage.getItem('rl_shortlink_history') || '[]');
    }

    function saveToHistory(originalUrl, shortUrl, code) {
        let history = getHistory();
        history = history.filter(item => item.originalUrl !== originalUrl);
        history.unshift({ originalUrl, shortUrl, code, timestamp: Date.now() });
        if (history.length > 10) history.pop();
        localStorage.setItem('rl_shortlink_history', JSON.stringify(history));
        loadHistory();
    }

    function loadHistory() {
        const history = getHistory();
        const historyCard = document.getElementById('historyCard');
        const tbody = document.getElementById('historyTableBody');

        if (history.length === 0) {
            historyCard.classList.add('hidden');
            return;
        }

        historyCard.classList.remove('hidden');
        tbody.innerHTML = '';

        history.forEach((item, index) => {
            const tr = document.createElement('tr');
            let shortOriginal = item.originalUrl;
            if (shortOriginal.length > 56) {
                shortOriginal = shortOriginal.substring(0, 53) + '...';
            }

            tr.innerHTML = `
                <td class="truncate max-w-[200px] md:max-w-sm" style="color: var(--rl27-secondary);" title="${escapeHtml(item.originalUrl)}">
                    ${escapeHtml(shortOriginal)}
                </td>
                <td class="font-mono font-bold">
                    <a href="${escapeHtml(item.shortUrl)}" target="_blank" rel="noopener noreferrer" class="hover:underline" style="color: var(--rl27-accent-text);">${escapeHtml(item.shortUrl)}</a>
                </td>
                <td class="text-right">
                    <div class="inline-flex items-center justify-end gap-2">
                        <button type="button" onclick="copyLink('${escapeHtml(item.shortUrl)}', this)" class="px-2.5 py-1.5 rounded-md border border-[var(--rl27-line-strong)] text-xs font-semibold cursor-pointer" style="background: var(--rl27-card-2); color: var(--rl27-text);" title="Salin Tautan">
                            Salin
                        </button>
                        <button type="button" onclick="deleteHistoryItem(${index})" class="px-2.5 py-1.5 rounded-md border border-[var(--rl27-line)] text-xs font-semibold text-rose-500 cursor-pointer" style="background: var(--rl27-card-2);" title="Hapus">
                            Hapus
                        </button>
                    </div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    function deleteHistoryItem(index) {
        let history = getHistory();
        history.splice(index, 1);
        localStorage.setItem('rl_shortlink_history', JSON.stringify(history));
        loadHistory();
    }

    function clearHistory() {
        if (confirm('Apakah Anda yakin ingin menghapus semua riwayat short link di browser ini?')) {
            localStorage.removeItem('rl_shortlink_history');
            loadHistory();
        }
    }

    function copyToClipboard() {
        const text = document.getElementById('shortenedUrl').textContent;
        navigator.clipboard.writeText(text).then(() => {
            const copyBtnText = document.getElementById('copyBtnText');
            const originalText = copyBtnText.textContent;
            copyBtnText.textContent = 'Tersalin';
            setTimeout(() => {
                copyBtnText.textContent = originalText;
            }, 2000);
        }).catch(err => console.error('Failed to copy: ', err));
    }

    function copyLink(text, btn) {
        navigator.clipboard.writeText(text).then(() => {
            const originalText = btn.textContent;
            btn.textContent = 'Tersalin';
            btn.style.color = 'var(--rl27-accent-text)';
            setTimeout(() => {
                btn.textContent = originalText;
                btn.style.color = 'var(--rl27-text)';
            }, 2000);
        }).catch(err => console.error('Failed to copy: ', err));
    }
</script>
@endpush
