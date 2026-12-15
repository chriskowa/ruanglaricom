@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@section('title', 'QR Code Generator — RuangLari Tools')
@section('meta_description', 'Buat QR Code resolusi tinggi hingga 1000px untuk registrasi event lari, tautan rute GPX, atau profil komunitas dengan unduhan PNG instan.')

@section('content')
<div class="rl27-page pt-0 min-h-screen">
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('tools.index') }}">Running Tools</a>
                <span>/</span>
                <strong>QR Generator</strong>
            </nav>
            <div class="rl27-tool-masthead-grid">
                <div>
                    <h1>QR Code <span class="accent">Generator.</span></h1>
                    <p>Hasilkan QR Code tajam hingga 1000px untuk poster lomba, race pack, rute GPX, atau halaman registrasi komunitas. Diproses lokal di browser tanpa batas.</p>
                </div>
                <div class="rl27-mono text-[11px] text-slate-300">
                    Output: PNG · Error Correction L / M / Q / H
                </div>
            </div>
        </div>
    </section>

    @include('tools.partials.tool-quickbar', ['active' => 'qr'])

    <section class="rl27-section" style="padding: 40px 0 72px;">
        <div class="rl27-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- Control Column --}}
                <div class="lg:col-span-7 rl27-tool-card space-y-6">
                    <div class="pb-4 border-b border-[var(--rl27-line)] flex items-center justify-between gap-4">
                        <div>
                            <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">01 / Konfigurasi</span>
                            <h2 class="text-lg font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Konten &amp; Spesifikasi Cetak</h2>
                        </div>
                        <span class="rl27-tool-row-tag">Live Render</span>
                    </div>

                    <div>
                        <label for="qrText" class="block text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--rl27-secondary);">
                            Tautan / Konten QR
                        </label>
                        <input type="text" id="qrText" value="https://ruanglari.com" class="rl27-tool-field font-mono" placeholder="Masukkan URL event, link Strava, atau teks...">
                        <div class="flex flex-wrap gap-2 mt-2.5">
                            <button type="button" onclick="applyQrPreset('https://ruanglari.com/jadwal-lari')" class="rl27-tool-pill" style="padding: 4px 10px; font-size: 10px;">Jadwal Lari</button>
                            <button type="button" onclick="applyQrPreset('https://ruanglari.com/buat-program-lari')" class="rl27-tool-pill" style="padding: 4px 10px; font-size: 10px;">Program VDOT</button>
                            <button type="button" onclick="applyQrPreset('https://ruanglari.com/gpx')" class="rl27-tool-pill" style="padding: 4px 10px; font-size: 10px;">Database GPX</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="qrSize" class="block text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--rl27-secondary);">Resolusi Output</label>
                            <select id="qrSize" onchange="generateQR()" class="rl27-tool-field cursor-pointer">
                                <option value="200">Small — 200 x 200 px (Web)</option>
                                <option value="300" selected>Medium — 300 x 300 px (Standard)</option>
                                <option value="500">Large — 500 x 500 px (Poster)</option>
                                <option value="1000">Extra Large — 1000 x 1000 px (Cetak BIB/Banner)</option>
                            </select>
                        </div>
                        <div>
                            <label for="qrLevel" class="block text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--rl27-secondary);">Error Correction</label>
                            <select id="qrLevel" onchange="generateQR()" class="rl27-tool-field cursor-pointer">
                                <option value="L">Low (7% pemulihan)</option>
                                <option value="M">Medium (15% pemulihan)</option>
                                <option value="Q">Quartile (25% pemulihan)</option>
                                <option value="H" selected>High (30% — aman untuk cetak outdoor)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--rl27-secondary);">Warna Latar QR</label>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button" onclick="setBg('#ffffff')" aria-label="Latar Putih Solid" class="w-10 h-10 rounded-md bg-white border border-[var(--rl27-line-strong)] cursor-pointer"></button>
                            <button type="button" onclick="setBg('#f1f0e9')" aria-label="Latar Warm Paper" class="w-10 h-10 rounded-md border border-[var(--rl27-line-strong)] cursor-pointer" style="background: #f1f0e9;"></button>
                            <button type="button" onclick="setBg('#f8fafc')" aria-label="Latar Abu Terang" class="w-10 h-10 rounded-md bg-slate-100 border border-[var(--rl27-line-strong)] cursor-pointer"></button>
                            <button type="button" onclick="setBg('transparent')" aria-label="Latar Transparan" class="w-10 h-10 rounded-md border border-[var(--rl27-line-strong)] flex items-center justify-center cursor-pointer" style="background: var(--rl27-card-2); color: var(--rl27-secondary);">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                            <label class="inline-flex items-center gap-2 px-3 h-10 rounded-md border border-[var(--rl27-line-strong)] cursor-pointer text-xs font-semibold" style="background: var(--rl27-card-2); color: var(--rl27-secondary);">
                                <input type="color" id="customBg" value="#ffffff" aria-label="Pilih warna latar custom" class="w-5 h-5 rounded border-0 p-0 cursor-pointer bg-transparent" onchange="setBg(this.value)">
                                <span>Custom</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="button" onclick="generateQR()" class="rl27-btn rl27-btn-primary w-full">
                            <span>Perbarui QR Code</span>
                        </button>
                    </div>
                </div>

                {{-- Preview Stage Column --}}
                <div class="lg:col-span-5 rl27-tool-card flex flex-col items-center justify-between gap-6">
                    <div class="w-full pb-4 border-b border-[var(--rl27-line)] flex items-center justify-between">
                        <div>
                            <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">02 / Preview</span>
                            <h2 class="text-lg font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Siap Dipindai</h2>
                        </div>
                        <span id="qrSpecLabel" class="rl27-mono text-[11px]" style="color: var(--rl27-muted);">300px · H</span>
                    </div>

                    <div class="w-full rl27-tool-panel flex flex-col items-center justify-center py-8 px-4">
                        <div id="qrcode-container" class="bg-white p-4 rounded-md border border-slate-300">
                            <div id="qrcode"></div>
                        </div>
                        <p id="qrPreviewText" class="mt-4 text-xs font-mono truncate max-w-full px-2" style="color: var(--rl27-muted);">https://ruanglari.com</p>
                    </div>

                    <button type="button" onclick="downloadQR()" class="rl27-btn rl27-btn-primary w-full">
                        <span>Download PNG Resolusi Penuh</span>
                    </button>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    let qrcode = null;
    let currentBg = "#ffffff";

    function applyQrPreset(url) {
        const input = document.getElementById('qrText');
        if (input) {
            input.value = url;
            generateQR();
        }
    }

    function setBg(color) {
        currentBg = color;
        if (color !== 'transparent' && color.startsWith('#')) {
            document.getElementById('customBg').value = color;
        }
        generateQR();
    }

    function generateQR() {
        const text = document.getElementById('qrText').value.trim() || 'https://ruanglari.com';
        const size = parseInt(document.getElementById('qrSize').value, 10);
        const level = document.getElementById('qrLevel').value;

        const container = document.getElementById('qrcode');
        const specLabel = document.getElementById('qrSpecLabel');
        const previewText = document.getElementById('qrPreviewText');
        container.innerHTML = '';

        if (specLabel) specLabel.textContent = size + 'px · ' + level;
        if (previewText) previewText.textContent = text;

        const wrapper = document.getElementById('qrcode-container');
        if (currentBg === 'transparent') {
            wrapper.style.backgroundColor = 'transparent';
            wrapper.classList.remove('bg-white');
            wrapper.style.backgroundImage = 'linear-gradient(45deg, #ccc 25%, transparent 25%), linear-gradient(-45deg, #ccc 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #ccc 75%), linear-gradient(-45deg, transparent 75%, #ccc 75%)';
            wrapper.style.backgroundSize = '20px 20px';
            wrapper.style.backgroundPosition = '0 0, 0 10px, 10px -10px, -10px 0px';
        } else {
            wrapper.style.backgroundColor = currentBg;
            wrapper.style.backgroundImage = 'none';
        }

        try {
            qrcode = new QRCode(container, {
                text: text,
                width: size,
                height: size,
                colorDark: "#000000",
                colorLight: currentBg === 'transparent' ? "rgba(0,0,0,0)" : currentBg,
                correctLevel: QRCode.CorrectLevel[level]
            });

            setTimeout(() => {
                const canvas = container.querySelector('canvas');
                const img = container.querySelector('img');
                if (canvas) {
                    canvas.style.width = '100%';
                    canvas.style.height = 'auto';
                    canvas.style.maxWidth = '260px';
                }
                if (img) {
                    img.style.width = '100%';
                    img.style.height = 'auto';
                    img.style.maxWidth = '260px';
                }
            }, 50);
        } catch (e) {
            console.error(e);
        }
    }

    function downloadQR() {
        const container = document.getElementById('qrcode');
        const img = container.querySelector('img');
        if (img && img.src) {
            const link = document.createElement('a');
            link.download = 'ruanglari-qrcode-' + Date.now() + '.png';
            link.href = img.src;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        } else {
            const canvas = container.querySelector('canvas');
            if (canvas) {
                const link = document.createElement('a');
                link.download = 'ruanglari-qrcode-' + Date.now() + '.png';
                link.href = canvas.toDataURL('image/png');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        }
    }

    window.addEventListener('load', generateQR);

    let timeout = null;
    document.getElementById('qrText').addEventListener('input', () => {
        clearTimeout(timeout);
        timeout = setTimeout(generateQR, 450);
    });
</script>
@endpush
