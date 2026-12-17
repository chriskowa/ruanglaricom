@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $supportsLightTheme = true;
@endphp

@section('title', 'Pengaturan Tema & Tampilan | Admin')

@section('content')
<div class="rl-page pt-0 pb-14 px-4 md:px-8 min-h-screen">
    <div class="max-w-6xl mx-auto pt-6 space-y-6">
        <!-- Header -->
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-rl-border pb-5">
            <div>
                <h1 class="rl-heading text-2xl md:text-3xl text-rl-text">Pengaturan Tema &amp; Tampilan</h1>
                <p class="text-sm text-rl-secondary mt-1">
                    Atur palet warna terpusat untuk halaman Publik dan Dashboard secara terpisah. Perubahan langsung aktif tanpa rebuild.
                </p>
            </div>
            <form method="POST" action="{{ route('admin.theme.settings.reset') }}" onsubmit="return confirm('Kembalikan tema Publik dan Dashboard ke Midnight Lime (default)?')">
                @csrf
                <button type="submit" class="rl-btn rl-btn-secondary text-xs">
                    Reset ke Default
                </button>
            </form>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-sm text-rl-text">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-sm text-rose-100">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.theme.settings.update') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            @csrf

            <!-- Left 7 Cols: Theme Selectors -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Public Theme Selection -->
                <section class="rl-card p-6 space-y-5">
                    <div class="border-b border-rl-border pb-3">
                        <h2 class="rl-heading text-lg text-rl-text">1. Tema Halaman Publik</h2>
                        <p class="text-xs text-rl-muted mt-0.5">
                            Berlaku untuk Home, Challenge, Event Listing, Blog, Program, GPX, dan halaman pengunjung (tidak menimpa 9 tema microsite Event EO).
                        </p>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <div class="text-xs font-semibold text-rl-secondary mb-2.5">Preset Dark (Sporty Clean)</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($darkPresets as $key => $preset)
                                    @php $sw = $preset['swatches']; @endphp
                                    <label class="theme-option-card group relative flex items-start gap-3 p-3.5 rounded-lg border cursor-pointer transition-colors duration-150 {{ $config['public'] === $key ? 'border-rl-accent bg-rl-surface-2' : 'border-rl-border bg-rl-surface hover:border-rl-border-strong' }}">
                                        <input type="radio"
                                               name="theme_public"
                                               value="{{ $key }}"
                                               data-preview-target="public"
                                               data-theme-key="{{ $key }}"
                                               @checked(old('theme_public', $config['public']) === $key)
                                               class="mt-1 w-4 h-4 accent-current cursor-pointer shrink-0">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-sm font-bold text-rl-text truncate">{{ $preset['name'] }}</span>
                                                <span class="inline-flex items-center gap-1 shrink-0" aria-hidden="true">
                                                    <span class="w-3.5 h-3.5 rounded border border-slate-600" style="background: {{ $sw['bg'] }}"></span>
                                                    <span class="w-3.5 h-3.5 rounded border border-slate-600" style="background: {{ $sw['surface'] }}"></span>
                                                    <span class="w-3.5 h-3.5 rounded border border-slate-600" style="background: {{ $sw['accent'] }}"></span>
                                                </span>
                                            </div>
                                            <p class="text-xs text-rl-muted mt-1 leading-snug">{{ $preset['subtitle'] }}</p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <span class="text-xs font-semibold text-rl-secondary">Preset Light (Editorial Terang)</span>
                                <span class="text-[11px] text-rl-muted">Otomatis aman di halaman legacy</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($lightPresets as $key => $preset)
                                    @php $sw = $preset['swatches']; @endphp
                                    <label class="theme-option-card group relative flex items-start gap-3 p-3.5 rounded-lg border cursor-pointer transition-colors duration-150 {{ $config['public'] === $key ? 'border-rl-accent bg-rl-surface-2' : 'border-rl-border bg-rl-surface hover:border-rl-border-strong' }}">
                                        <input type="radio"
                                               name="theme_public"
                                               value="{{ $key }}"
                                               data-preview-target="public"
                                               data-theme-key="{{ $key }}"
                                               @checked(old('theme_public', $config['public']) === $key)
                                               class="mt-1 w-4 h-4 accent-current cursor-pointer shrink-0">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-sm font-bold text-rl-text truncate">{{ $preset['name'] }}</span>
                                                <span class="inline-flex items-center gap-1 shrink-0" aria-hidden="true">
                                                    <span class="w-3.5 h-3.5 rounded border border-slate-400" style="background: {{ $sw['bg'] }}"></span>
                                                    <span class="w-3.5 h-3.5 rounded border border-slate-400" style="background: {{ $sw['surface'] }}"></span>
                                                    <span class="w-3.5 h-3.5 rounded border border-slate-400" style="background: {{ $sw['accent'] }}"></span>
                                                </span>
                                            </div>
                                            <p class="text-xs text-rl-muted mt-1 leading-snug">{{ $preset['subtitle'] }}</p>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Dashboard Theme Selection -->
                <section class="rl-card p-6 space-y-5">
                    <div class="border-b border-rl-border pb-3">
                        <h2 class="rl-heading text-lg text-rl-text">2. Tema Area Dashboard</h2>
                        <p class="text-xs text-rl-muted mt-0.5">
                            Berlaku khusus untuk Admin, EO, Coach, dan Runner Dashboard beserta seluruh menu sidebar &amp; kartu workspace (mendukung penuh Dark &amp; Light).
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($presets as $key => $preset)
                            @php $sw = $preset['swatches']; @endphp
                            <label class="theme-option-card group relative flex items-start gap-3 p-3.5 rounded-lg border cursor-pointer transition-colors duration-150 {{ $config['dashboard'] === $key ? 'border-rl-accent bg-rl-surface-2' : 'border-rl-border bg-rl-surface hover:border-rl-border-strong' }}">
                                <input type="radio"
                                       name="theme_dashboard"
                                       value="{{ $key }}"
                                       data-preview-target="dashboard"
                                       data-theme-key="{{ $key }}"
                                       @checked(old('theme_dashboard', $config['dashboard']) === $key)
                                       class="mt-1 w-4 h-4 accent-current cursor-pointer shrink-0">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-bold text-rl-text truncate">{{ $preset['name'] }}</span>
                                        <span class="inline-flex items-center gap-1 shrink-0" aria-hidden="true">
                                            <span class="w-3.5 h-3.5 rounded border border-slate-500" style="background: {{ $sw['bg'] }}"></span>
                                            <span class="w-3.5 h-3.5 rounded border border-slate-500" style="background: {{ $sw['accent'] }}"></span>
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-[11px] font-mono text-rl-muted uppercase">{{ $preset['mode'] }}</span>
                                        <span class="text-xs text-rl-muted truncate">{{ $preset['subtitle'] }}</span>
                                    </div>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </section>

                <div class="flex items-center justify-end gap-3">
                    <button type="submit" class="rl-btn rl-btn-primary px-6 py-3 text-sm">
                        Simpan &amp; Terapkan Tema
                    </button>
                </div>
            </div>

            <!-- Right 5 Cols: Live Interactive Preview -->
            <aside class="lg:col-span-5 lg:sticky lg:top-24 space-y-4">
                <div class="rl-card p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-rl-border pb-3">
                        <h2 class="rl-heading text-base text-rl-text">Pratinjau Langsung</h2>
                        <div class="inline-flex rounded-md border border-rl-border bg-rl-surface-2 p-0.5 text-xs">
                            <button type="button" id="preview-tab-public" class="px-2.5 py-1 rounded bg-rl-accent text-rl-accent-fg font-bold cursor-pointer">Publik</button>
                            <button type="button" id="preview-tab-dashboard" class="px-2.5 py-1 rounded text-rl-secondary font-semibold cursor-pointer">Dashboard</button>
                        </div>
                    </div>

                    <!-- Isolated Scoped Preview Canvas -->
                    <div id="theme-live-preview"
                         data-rl-theme="{{ $config['public'] }}"
                         class="rounded-lg border overflow-hidden transition-colors duration-200"
                         style="background: var(--rl-bg); border-color: var(--rl-border); color: var(--rl-text);">
                        <!-- Mini Navbar -->
                        <div class="px-4 py-3 border-b flex items-center justify-between" style="background: var(--rl-nav-bg); border-color: var(--rl-border);">
                            <div class="text-xs font-black italic tracking-tight" style="color: var(--rl-text);">
                                RUANG<span style="color: var(--rl-accent);">LARI</span>
                            </div>
                            <div class="flex items-center gap-2 text-[11px]" style="color: var(--rl-text-secondary);">
                                <span>Event</span>
                                <span style="color: var(--rl-accent); font-weight: 700;">Challenge</span>
                                <span>Blog</span>
                            </div>
                        </div>

                        <!-- Mini Content -->
                        <div class="p-4 space-y-3.5">
                            <div>
                                <div class="text-[11px] font-mono" style="color: var(--rl-muted);">12 DES - 26 DES 2026</div>
                                <div class="rl-heading text-lg mt-0.5" style="color: var(--rl-text);">Malang 20K Community Run</div>
                                <p class="text-xs mt-1 leading-relaxed" style="color: var(--rl-text-secondary);">
                                    Terverifikasi Strava otomatis dengan deposit komitmen 100% kembali ke dompet.
                                </p>
                            </div>

                            <!-- Mini Telemetry Card -->
                            <div class="rounded-md border p-3 grid grid-cols-3 gap-2" style="background: var(--rl-surface); border-color: var(--rl-border);">
                                <div>
                                    <div class="text-[10px]" style="color: var(--rl-muted);">Target</div>
                                    <div class="text-xs font-mono font-bold" style="color: var(--rl-text);">20 KM</div>
                                </div>
                                <div>
                                    <div class="text-[10px]" style="color: var(--rl-muted);">Peserta</div>
                                    <div class="text-xs font-mono font-bold" style="color: var(--rl-text);">128</div>
                                </div>
                                <div>
                                    <div class="text-[10px]" style="color: var(--rl-muted);">Hadiah</div>
                                    <div class="text-xs font-mono font-bold" style="color: var(--rl-text);">Rp600rb</div>
                                </div>
                            </div>

                            <!-- Mini Progress Bar -->
                            <div class="space-y-1">
                                <div class="flex justify-between text-[11px] font-mono">
                                    <span style="color: var(--rl-text-secondary);">Progress Kamu</span>
                                    <span style="color: var(--rl-accent); font-weight: 700;">68%</span>
                                </div>
                                <div class="h-2 rounded-sm overflow-hidden" style="background: var(--rl-surface-2);">
                                    <div class="h-full rounded-sm" style="width: 68%; background: var(--rl-accent);"></div>
                                </div>
                            </div>

                            <!-- Mini Buttons -->
                            <div class="flex items-center gap-2 pt-1">
                                <span class="px-3.5 py-2 rounded-md text-xs font-bold inline-block" style="background: var(--rl-accent); color: var(--rl-accent-fg);">
                                    Join Challenge
                                </span>
                                <span class="px-3.5 py-2 rounded-md text-xs font-semibold border inline-block" style="background: var(--rl-surface); border-color: var(--rl-border); color: var(--rl-text);">
                                    Lihat Detail
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-md bg-rl-surface-2 border border-rl-border p-3.5 text-xs text-rl-secondary space-y-1.5">
                        <div class="font-semibold text-rl-text">Status Dukungan Tema Dark &amp; Light (Aktif Penuh)</div>
                        <p class="leading-relaxed">
                            Sudah mendukung penuh <strong>Dark &amp; Light</strong>: Shell (Navbar, Sidebar, Footer), Dashboard (Admin, EO, Coach, Runner, Pacer Hub), Home, Challenge, Blog, Daftar Event, Programs, GPX, Marketplace, Wallet, Tools Publik, dan Pengaturan Tema ini.
                        </p>
                        <p class="leading-relaxed text-rl-muted">
                            Pemilihan tema Publik dan tema Dashboard tersimpan terpisah dan langsung aktif di seluruh halaman setelah disimpan.
                        </p>
                    </div>
                </div>
            </aside>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const previewEl = document.getElementById('theme-live-preview');
    const tabPub = document.getElementById('preview-tab-public');
    const tabDash = document.getElementById('preview-tab-dashboard');
    let activeTab = 'public';

    function getSelectedTheme(scope) {
        const checked = document.querySelector('input[name="theme_' + scope + '"]:checked');
        return checked ? checked.value : 'dark-lime';
    }

    function updatePreview() {
        const key = getSelectedTheme(activeTab);
        previewEl.setAttribute('data-rl-theme', key);
    }

    function updateTabButtons() {
        if (activeTab === 'public') {
            tabPub.className = 'px-2.5 py-1 rounded bg-rl-accent text-rl-accent-fg font-bold cursor-pointer';
            tabDash.className = 'px-2.5 py-1 rounded text-rl-secondary font-semibold cursor-pointer';
        } else {
            tabDash.className = 'px-2.5 py-1 rounded bg-rl-accent text-rl-accent-fg font-bold cursor-pointer';
            tabPub.className = 'px-2.5 py-1 rounded text-rl-secondary font-semibold cursor-pointer';
        }
        updatePreview();
    }

    tabPub?.addEventListener('click', () => { activeTab = 'public'; updateTabButtons(); });
    tabDash?.addEventListener('click', () => { activeTab = 'dashboard'; updateTabButtons(); });

    document.querySelectorAll('input[data-preview-target]').forEach((radio) => {
        radio.addEventListener('change', () => {
            activeTab = radio.dataset.previewTarget;
            updateTabButtons();

            // Refresh option card borders for this radio group
            const groupName = radio.name;
            document.querySelectorAll('input[name="' + groupName + '"]').forEach((r) => {
                const card = r.closest('.theme-option-card');
                if (!card) return;
                if (r.checked) {
                    card.classList.add('border-rl-accent', 'bg-rl-surface-2');
                    card.classList.remove('border-rl-border', 'bg-rl-surface');
                } else {
                    card.classList.remove('border-rl-accent', 'bg-rl-surface-2');
                    card.classList.add('border-rl-border', 'bg-rl-surface');
                }
            });
        });
    });
})();
</script>
@endpush
