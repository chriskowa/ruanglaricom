@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $supportsLightTheme = true;
    $isEdit = $challenge->exists;
    $existingCoverUrl = $challenge->resolved_cover_url;
    $landing = $challenge->resolvedLandingData();
    $savedLanding = is_array($challenge->landing_data) ? $challenge->landing_data : [];

    $prizes = old('prize_ranks')
        ? collect(old('prize_ranks'))->map(fn ($r, $i) => [
            'rank' => $r,
            'label' => old('prize_labels')[$i] ?? '',
            'amount' => old('prize_amounts')[$i] ?? 0,
        ])->all()
        : (is_array($challenge->prize_distribution) && count($challenge->prize_distribution)
            ? $challenge->prize_distribution
            : [
                ['rank' => 1, 'label' => 'Juara 1', 'amount' => 300000],
                ['rank' => 2, 'label' => 'Juara 2', 'amount' => 200000],
                ['rank' => 3, 'label' => 'Juara 3', 'amount' => 100000],
            ]);

    $journeySteps = old('landing.journey_steps', $landing['journey_steps']);
    $rewardItems = old('landing.reward_items', $landing['reward_items']);
    $galleryItems = old('landing.gallery_items', $landing['gallery_items']);
    $benefitItems = old('landing.benefits', $landing['benefits']);
    $testimonialItems = old('landing.testimonials', $landing['testimonials']);
    $faqItems = old('landing.faqs', $landing['faqs']);

    $defaultPresets = [
        'distance' => \App\Models\Challenge::defaultLandingData('distance', (float) ($challenge->target_value ?: 20), (int) ($challenge->deposit_amount ?? 15000), $challenge->duration_days),
        'streak' => \App\Models\Challenge::defaultLandingData('streak', (float) ($challenge->target_value ?: 14), (int) ($challenge->deposit_amount ?? 15000), $challenge->duration_days),
        'clue_hunt' => \App\Models\Challenge::defaultLandingData('clue_hunt', (float) ($challenge->target_value ?: 5), (int) ($challenge->deposit_amount ?? 15000), $challenge->duration_days),
    ];
@endphp
@section('title', ($isEdit ? 'Edit Challenge' : 'Buat Challenge').' | Admin')

@push('styles')
<style>
    .dropzone-box {
        transition: border-color 150ms ease, background-color 150ms ease;
    }
    .dropzone-box.is-dragover {
        border-color: var(--rl-accent);
        background-color: var(--rl-surface-hover);
    }
    .tox-tinymce {
        border-color: var(--rl-border) !important;
        border-radius: 0.375rem !important;
    }
    .ch-admin-tab[aria-selected="true"] {
        background-color: var(--rl-accent);
        color: var(--rl-accent-fg);
        border-color: var(--rl-accent);
    }
</style>
@endpush

@section('content')
<div class="rl-page pt-0 pb-16 px-4 md:px-8 min-h-screen">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-rl-border pb-5">
            <div>
                <h1 class="rl-heading text-2xl md:text-3xl text-rl-text">{{ $isEdit ? 'Edit Master Challenge' : 'Buat Challenge Baru' }}</h1>
                <p class="text-sm text-rl-secondary mt-1">Kelola info utama, jadwal, deposit, serta seluruh seksi landing (Hero, Journey, Hadiah, Galeri, Benefits, FAQ, Testimoni, Sponsor).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @if($isEdit)
                    <a href="{{ route('challenges.show', $challenge->slug) }}" target="_blank" class="rl-btn rl-btn-secondary">
                        Preview Halaman
                    </a>
                    <a href="{{ route('admin.challenges.participants', $challenge) }}" class="rl-btn rl-btn-secondary !text-rl-accent">
                        Peserta ({{ $challenge->participants_count }})
                    </a>
                @endif
                <a href="{{ route('admin.challenges.index') }}" class="rl-btn rl-btn-secondary">
                    Kembali
                </a>
                <button type="submit" form="challenge-admin-form" class="rl-btn rl-btn-primary">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Challenge' }}
                </button>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-sm text-rl-text">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-sm text-rose-100">{{ session('error') }}</div>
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

        <!-- 4-Tab Master Challenge Navigation -->
        <div role="tablist" aria-label="Bagian Master Challenge" class="flex flex-wrap gap-2 border-b border-rl-border pb-3">
            <button type="button" role="tab" aria-selected="true" data-tab-btn="main" class="ch-admin-tab px-4 py-2.5 rounded-md border border-rl-border bg-rl-surface text-xs font-bold text-rl-secondary hover:text-rl-text transition-colors cursor-pointer">
                1. Info Utama, Jadwal &amp; Deposit
            </button>
            <button type="button" role="tab" aria-selected="false" data-tab-btn="journey" class="ch-admin-tab px-4 py-2.5 rounded-md border border-rl-border bg-rl-surface text-xs font-bold text-rl-secondary hover:text-rl-text transition-colors cursor-pointer">
                2. Journey, Overview &amp; Benefits
            </button>
            <button type="button" role="tab" aria-selected="false" data-tab-btn="rewards" class="ch-admin-tab px-4 py-2.5 rounded-md border border-rl-border bg-rl-surface text-xs font-bold text-rl-secondary hover:text-rl-text transition-colors cursor-pointer">
                3. Hadiah, Galeri &amp; Sponsor
            </button>
            <button type="button" role="tab" aria-selected="false" data-tab-btn="faq" class="ch-admin-tab px-4 py-2.5 rounded-md border border-rl-border bg-rl-surface text-xs font-bold text-rl-secondary hover:text-rl-text transition-colors cursor-pointer">
                4. FAQ, Testimoni &amp; Kontak
            </button>
        </div>

        <form id="challenge-admin-form" method="POST" action="{{ $isEdit ? route('admin.challenges.update', $challenge) : route('admin.challenges.store') }}" enctype="multipart/form-data">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <!-- =========================================================
                 TAB 1: INFO UTAMA, JADWAL, COVER & DEPOSIT
            ========================================================== -->
            <div data-tab-panel="main" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div class="lg:col-span-8 space-y-6">
                    <div class="rl-card p-6 space-y-5">
                        <div class="border-b border-rl-border pb-3">
                            <h2 class="rl-heading text-base text-rl-text">Identitas &amp; Hero Challenge</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Menentukan tampilan Hero utama pada halaman detail serta kartu di Home Challenge.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="ch-title" class="block text-xs font-semibold text-rl-secondary mb-1.5">Judul Challenge (Baris 1 Hero)</label>
                                <input id="ch-title" type="text" name="title" value="{{ old('title', $challenge->title) }}" required placeholder="Contoh: Malang 30K Run Beyond" class="rl-input">
                            </div>
                            <div>
                                <label for="ch-slug" class="block text-xs font-semibold text-rl-secondary mb-1.5">Slug URL (otomatis jika kosong)</label>
                                <input id="ch-slug" type="text" name="slug" value="{{ old('slug', $challenge->slug) }}" placeholder="malang-30k-run-beyond" spellcheck="false" class="rl-input font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="ch-hero-kicker" class="block text-xs font-semibold text-rl-secondary mb-1.5">Hero Kicker Badge</label>
                                <input id="ch-hero-kicker" type="text" name="landing[hero_kicker]" value="{{ old('landing.hero_kicker', $savedLanding['hero_kicker'] ?? $landing['hero_kicker']) }}" placeholder="Contoh: Pengalaman Lari 30 Hari · Malang" class="rl-input">
                            </div>
                            <div>
                                <label for="ch-hero-accent" class="block text-xs font-semibold text-rl-secondary mb-1.5">Hero Baris 2 (Outline &amp; Aksen, opsional)</label>
                                <input id="ch-hero-accent" type="text" name="landing[hero_accent_line]" value="{{ old('landing.hero_accent_line', $savedLanding['hero_accent_line'] ?? '') }}" placeholder="Contoh: Lampaui Batasmu." class="rl-input">
                            </div>
                        </div>

                        <div>
                            <label for="ch-tagline" class="block text-xs font-semibold text-rl-secondary mb-1.5">Tagline Singkat (Copy di bawah H1 Hero &amp; Preview Card)</label>
                            <textarea id="ch-tagline" name="tagline" rows="2" placeholder="Tiga puluh hari membangun ritme lari, memperkuat kebiasaan, dan melaju bersama komunitas RuangLari Malang." class="rl-input !min-h-0">{{ old('tagline', $challenge->tagline) }}</textarea>
                        </div>

                        <div>
                            <label for="challenge_description_editor" class="block text-xs font-semibold text-rl-secondary mb-1.5">Deskripsi Lengkap Challenge (Aturan, Cara Verifikasi, Info Hadiah)</label>
                            <textarea id="challenge_description_editor" name="description" class="js-challenge-editor">{{ old('description', $challenge->description) }}</textarea>
                        </div>

                        <div>
                            <label for="challenge_terms_editor" class="block text-xs font-semibold text-rl-secondary mb-1.5">Syarat &amp; Ketentuan (Collapsible)</label>
                            <textarea id="challenge_terms_editor" name="terms_and_conditions" class="js-challenge-terms-editor">{{ old('terms_and_conditions', $challenge->terms_and_conditions) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-4 space-y-6">
                    <!-- Cover Image Dropzone -->
                    <div class="rl-card p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="rl-heading text-base text-rl-text">Cover Hero Challenge</h2>
                            <span class="text-xs text-rl-muted">16:9 / max 4 MB</span>
                        </div>

                        <input type="hidden" id="cover_image_url_input" name="cover_image_url" value="{{ old('cover_image_url', $challenge->cover_image_url) }}">

                        <div id="cover-dropzone" class="dropzone-box relative border-2 border-dashed border-rl-border-strong rounded-lg bg-rl-surface-2 p-4 text-center cursor-pointer hover:border-rl-accent">
                            <input type="file" id="cover-file-input" name="cover_image" accept="image/jpeg,image/png,image/webp" class="hidden">

                            <div id="cover-preview-wrap" class="{{ $existingCoverUrl ? '' : 'hidden' }} space-y-3">
                                <div class="aspect-[16/9] w-full rounded-md overflow-hidden bg-rl-surface border border-rl-border">
                                    <img id="cover-preview-img" src="{{ $existingCoverUrl ?: '' }}" alt="Preview cover challenge" class="w-full h-full object-cover">
                                </div>
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span id="cover-file-label" class="text-rl-secondary truncate min-w-0">{{ $challenge->cover_image_url ? basename($challenge->cover_image_url) : 'Cover terpasang' }}</span>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button" id="cover-change-btn" class="px-2.5 py-1 rounded bg-rl-surface border border-rl-border hover:bg-rl-surface-hover text-rl-text font-semibold cursor-pointer">Ganti</button>
                                        <button type="button" id="cover-remove-btn" class="px-2.5 py-1 rounded bg-rose-900 hover:bg-rose-800 text-rose-100 font-semibold cursor-pointer">Hapus</button>
                                    </div>
                                </div>
                            </div>

                            <div id="cover-empty-wrap" class="{{ $existingCoverUrl ? 'hidden' : '' }} py-6 px-2 space-y-2">
                                <svg class="w-8 h-8 mx-auto text-rl-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                                </svg>
                                <p class="text-sm font-semibold text-rl-text">Tarik &amp; lepas foto cover di sini</p>
                                <p class="text-xs text-rl-muted">atau klik untuk memilih JPG, PNG, WEBP</p>
                            </div>

                            <div id="cover-progress-wrap" class="hidden mt-3 space-y-1.5">
                                <div class="h-1.5 w-full bg-rl-border rounded-sm overflow-hidden">
                                    <div id="cover-progress-bar" class="h-full bg-rl-accent w-0 transition-all duration-150"></div>
                                </div>
                                <p id="cover-progress-text" class="text-xs text-rl-secondary">Mengunggah cover…</p>
                            </div>
                        </div>

                        <p id="cover-upload-error" role="alert" class="hidden text-xs text-rose-500"></p>

                        <div>
                            <label for="cover-url-manual" class="block text-xs text-rl-muted mb-1">Atau tempel URL gambar eksternal</label>
                            <input id="cover-url-manual" type="url" value="{{ str_starts_with((string) old('cover_image_url', $challenge->cover_image_url), 'http') ? old('cover_image_url', $challenge->cover_image_url) : '' }}" placeholder="https://…" spellcheck="false" class="rl-input !min-h-[40px] !py-1.5 !text-xs">
                        </div>
                    </div>

                    <!-- Publication & Criteria -->
                    <div class="rl-card p-5 space-y-4">
                        <h2 class="rl-heading text-base text-rl-text border-b border-rl-border pb-2.5">Konfigurasi &amp; Jadwal</h2>

                        <div>
                            <label for="ch-status" class="block text-xs font-semibold text-rl-secondary mb-1.5">Status Publikasi</label>
                            <select id="ch-status" name="status" required class="rl-input">
                                @foreach(['draft' => 'Draft (Belum Publik)', 'upcoming' => 'Akan Datang', 'active' => 'Sedang Berjalan', 'finished' => 'Selesai (Arsip)', 'closed' => 'Ditutup'] as $stVal => $stLbl)
                                    <option value="{{ $stVal }}" @selected(old('status', $challenge->status) === $stVal)>{{ $stLbl }}</option>
                                @endforeach
                            </select>
                        </div>

                        <label class="flex items-start gap-2.5 p-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text cursor-pointer">
                            <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $challenge->is_featured)) class="mt-0.5 w-4 h-4 rounded accent-current">
                            <span>
                                <strong class="block">Jadikan Featured di Home Challenge</strong>
                                <span class="text-rl-muted">Tampil besar di Hero halaman /challenges.</span>
                            </span>
                        </label>

                        <div>
                            <label for="ch-type" class="block text-xs font-semibold text-rl-secondary mb-1.5">Jenis Challenge</label>
                            <select id="ch-type" name="type" required class="rl-input">
                                <option value="distance" @selected(old('type', $challenge->type) === 'distance')>Jarak (Total KM)</option>
                                <option value="streak" @selected(old('type', $challenge->type) === 'streak')>Streak (Hari Berturut-turut)</option>
                                <option value="clue_hunt" @selected(old('type', $challenge->type) === 'clue_hunt')>Clue Hunt (Jumlah Titik Clue)</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label id="target-label" for="ch-target" class="block text-xs font-semibold text-rl-secondary mb-1.5">Target (km)</label>
                                <input id="ch-target" type="number" step="0.5" min="1" name="target_value" value="{{ old('target_value', $challenge->target_value) }}" required class="rl-input font-mono tabular-nums">
                            </div>
                            <div id="min-daily-wrap">
                                <label for="ch-min-daily" class="block text-xs font-semibold text-rl-secondary mb-1.5">Min. km/hari</label>
                                <input id="ch-min-daily" type="number" step="0.5" min="0.1" name="min_daily_distance_km" value="{{ old('min_daily_distance_km', $challenge->min_daily_distance_km ?? 1) }}" class="rl-input font-mono tabular-nums">
                            </div>
                        </div>

                        <div>
                            <label for="ch-start" class="block text-xs font-semibold text-rl-secondary mb-1.5">Tanggal &amp; Jam Mulai (WIB)</label>
                            <input id="ch-start" type="datetime-local" name="start_date" value="{{ old('start_date', $challenge->start_date?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required class="rl-input font-mono tabular-nums">
                        </div>

                        <div>
                            <label for="ch-end" class="block text-xs font-semibold text-rl-secondary mb-1.5">Tanggal &amp; Jam Selesai (WIB)</label>
                            <input id="ch-end" type="datetime-local" name="end_date" value="{{ old('end_date', $challenge->end_date?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required class="rl-input font-mono tabular-nums">
                        </div>
                    </div>

                    <!-- Deposit & Refund Policy -->
                    <div class="rl-card p-5 space-y-4">
                        <h2 class="rl-heading text-base text-rl-text border-b border-rl-border pb-2.5">Deposit &amp; Refund</h2>

                        <div>
                            <label for="ch-deposit" class="block text-xs font-semibold text-rl-secondary mb-1.5">Nominal Deposit Komitmen (Rp)</label>
                            <input id="ch-deposit" type="number" min="0" step="1000" name="deposit_amount" value="{{ old('deposit_amount', $challenge->deposit_amount ?? 15000) }}" required class="rl-input font-mono tabular-nums">
                        </div>

                        <div>
                            <label for="ch-refund-note" class="block text-xs font-semibold text-rl-secondary mb-1.5">Catatan Pengembalian Deposit</label>
                            <textarea id="ch-refund-note" name="refund_policy_note" rows="2" placeholder="Deposit 100% dikembalikan otomatis H+1 setelah challenge selesai dan terverifikasi." class="rl-input !min-h-0 !text-xs">{{ old('refund_policy_note', $challenge->refund_policy_note) }}</textarea>
                        </div>

                        <div class="space-y-3 pt-1">
                            <label class="flex items-start gap-2.5 text-xs text-rl-secondary cursor-pointer min-h-[36px]">
                                <input type="checkbox" name="auto_refund_on_complete" value="1" @checked(old('auto_refund_on_complete', $challenge->exists ? $challenge->auto_refund_on_complete : true)) class="mt-0.5 w-4 h-4 rounded accent-current">
                                <span>Aktifkan refund deposit otomatis setelah selesai &amp; terverifikasi</span>
                            </label>
                            <label class="flex items-start gap-2.5 text-xs text-rl-secondary cursor-pointer min-h-[36px]">
                                <input type="checkbox" name="is_join_open_override" value="1" @checked(old('is_join_open_override', $challenge->is_join_open_override)) class="mt-0.5 w-4 h-4 rounded accent-current">
                                <span>Buka paksa pendaftaran (override tanggal selesai)</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =========================================================
                 TAB 2: JOURNEY TIMELINE, OVERVIEW MODAL & BENEFITS
            ========================================================== -->
            <div data-tab-panel="journey" class="hidden space-y-6">
                <!-- Overview Modal Content -->
                <div class="rl-card p-6 space-y-4">
                    <div class="border-b border-rl-border pb-3">
                        <h2 class="rl-heading text-base text-rl-text">Modal Ringkasan ("Lihat Overview")</h2>
                        <p class="text-xs text-rl-muted mt-0.5">Muncul saat pelari klik tombol sekunder di Hero Detail Challenge.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                        <div class="md:col-span-7">
                            <label for="ch-overview-summary" class="block text-xs font-semibold text-rl-secondary mb-1.5">Ringkasan Singkat Challenge</label>
                            <textarea id="ch-overview-summary" name="landing[overview_summary]" rows="3" class="rl-input !min-h-0">{{ old('landing.overview_summary', $landing['overview_summary']) }}</textarea>
                        </div>
                        <div class="md:col-span-5">
                            <label for="ch-overview-video" class="block text-xs font-semibold text-rl-secondary mb-1.5">URL Video Teaser / Reels (Opsional)</label>
                            <input id="ch-overview-video" type="url" name="landing[overview_video_url]" value="{{ old('landing.overview_video_url', $landing['overview_video_url']) }}" placeholder="https://www.youtube.com/watch?v=... atau Instagram Reels" class="rl-input">
                            <p class="text-xs text-rl-muted mt-1.5">Jika diisi, tombol Play di modal Overview akan membuka tautan video ini.</p>
                        </div>
                    </div>
                </div>

                <!-- 4-Step Journey Timeline -->
                <div class="rl-card p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="rl-heading text-base text-rl-text">Timeline Perjalanan (The Journey — 4 Fase)</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Tampil sebagai 4 kolom fase dengan garis progres animasi di halaman Detail Challenge.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btn-reset-journey-default" class="rl-btn rl-btn-secondary !min-h-[38px] !px-3 !py-1.5 !text-xs">
                                Isi Template Otomatis
                            </button>
                            <button type="button" id="btn-add-journey" class="rl-btn rl-btn-secondary !min-h-[38px] !px-3 !py-1.5 !text-xs">
                                + Tambah Fase
                            </button>
                        </div>
                    </div>

                    <div id="journey-rows" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($journeySteps as $jIdx => $jStep)
                            <div class="journey-row rl-panel p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-mono font-bold text-rl-accent">Fase #{{ $jIdx + 1 }}</span>
                                    <button type="button" onclick="removeRepeaterRow(this, '.journey-row', 1)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <input type="text" name="landing[journey_steps][{{ $jIdx }}][index]" value="{{ $jStep['index'] ?? '' }}" placeholder="01 / FASE SATU" class="rl-input !min-h-[40px] !text-xs font-mono">
                                    <input type="text" name="landing[journey_steps][{{ $jIdx }}][meta]" value="{{ $jStep['meta'] ?? '' }}" placeholder="Hari 01–07 · Bangun ritme" class="rl-input !min-h-[40px] !text-xs">
                                </div>
                                <input type="text" name="landing[journey_steps][{{ $jIdx }}][title]" value="{{ $jStep['title'] ?? '' }}" placeholder="Judul Fase" class="rl-input !min-h-[40px] !text-xs font-semibold">
                                <textarea name="landing[journey_steps][{{ $jIdx }}][description]" rows="2" placeholder="Deskripsi singkat fase ini..." class="rl-input !min-h-0 !text-xs">{{ $jStep['description'] ?? '' }}</textarea>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- 4 Benefit Cards -->
                <div class="rl-card p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="rl-heading text-base text-rl-text">4 Kartu Benefit ("Kenapa Ikut Challenge Ini")</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Tampil sebagai grid 4 kartu dengan ikon fungsional.</p>
                        </div>
                        <button type="button" id="btn-add-benefit" class="rl-btn rl-btn-secondary !min-h-[38px] !px-3 !py-1.5 !text-xs">
                            + Tambah Benefit
                        </button>
                    </div>

                    <div id="benefit-rows" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($benefitItems as $bIdx => $bItem)
                            <div class="benefit-row rl-panel p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <select name="landing[benefits][{{ $bIdx }}][icon]" class="rl-input !w-auto !min-h-[36px] !py-1 !text-xs">
                                        @foreach(['consistency' => 'Ikon: Konsistensi', 'fitness' => 'Ikon: Kebugaran', 'accountable' => 'Ikon: Akuntabel', 'community' => 'Ikon: Komunitas'] as $icVal => $icLbl)
                                            <option value="{{ $icVal }}" @selected(($bItem['icon'] ?? 'consistency') === $icVal)>{{ $icLbl }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button" onclick="removeRepeaterRow(this, '.benefit-row', 1)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                </div>
                                <input type="text" name="landing[benefits][{{ $bIdx }}][title]" value="{{ $bItem['title'] ?? '' }}" placeholder="Judul Benefit" class="rl-input !min-h-[40px] !text-xs font-semibold">
                                <textarea name="landing[benefits][{{ $bIdx }}][description]" rows="2" placeholder="Penjelasan singkat..." class="rl-input !min-h-0 !text-xs">{{ $bItem['description'] ?? '' }}</textarea>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- =========================================================
                 TAB 3: HADIAH BENTO, PRIZE POOL, GALERI MOMENTS & SPONSOR
            ========================================================== -->
            <div data-tab-panel="rewards" class="hidden space-y-6">
                <!-- Prize Pool & Distribution -->
                <div class="rl-card p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="rl-heading text-base text-rl-text">Pool Hadiah Tunai &amp; Pembagian Juara</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Kosongkan nominal jika challenge non-tunai (hanya medali / e-certificate).</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <label for="ch-prize-pool" class="text-xs font-semibold text-rl-secondary">Total Pool (Rp)</label>
                            <input id="ch-prize-pool" type="number" min="0" name="prize_pool_total" value="{{ old('prize_pool_total', $challenge->prize_pool_total ?? 0) }}" class="rl-input !w-44 !min-h-[40px] !py-1.5 font-mono tabular-nums">
                        </div>
                    </div>

                    <div id="prize-rows" class="space-y-2.5">
                        @foreach($prizes as $idx => $pr)
                            <div class="prize-row grid grid-cols-12 gap-2 items-center">
                                <input type="number" min="1" name="prize_ranks[]" value="{{ $pr['rank'] ?? ($idx + 1) }}" placeholder="Rank" aria-label="Peringkat" class="col-span-2 rl-input !min-h-[42px] !px-2.5 !text-xs font-mono tabular-nums">
                                <input type="text" name="prize_labels[]" value="{{ $pr['label'] ?? '' }}" placeholder="Label (Juara 1)" aria-label="Label Juara" class="col-span-5 rl-input !min-h-[42px] !px-2.5 !text-xs">
                                <input type="number" min="0" name="prize_amounts[]" value="{{ $pr['amount'] ?? 0 }}" placeholder="Nominal (Rp)" aria-label="Nominal Hadiah" class="col-span-4 rl-input !min-h-[42px] !px-2.5 !text-xs font-mono tabular-nums">
                                <button type="button" onclick="removePrizeRow(this)" aria-label="Hapus baris hadiah" class="col-span-1 min-h-[42px] rounded-md bg-rl-surface-2 border border-rl-border hover:bg-rose-900 hover:text-white text-rl-secondary text-xs font-bold transition-colors duration-150 cursor-pointer">&times;</button>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" onclick="addPrizeRow()" class="rl-btn rl-btn-secondary !min-h-[40px] !px-3.5 !py-2 !text-xs">
                        + Tambah Peringkat Hadiah
                    </button>
                </div>

                <!-- 4 Bento Reward Cards -->
                <div class="rl-card p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="rl-heading text-base text-rl-text">Bento Kartu Rewards (4 Slot Visual)</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Kartu #1 otomatis tampil besar (span 2 baris) seperti Finisher Medal di template. Bisa pakai ilustrasi bawaan atau upload foto custom.</p>
                        </div>
                        <button type="button" id="btn-add-reward-card" class="rl-btn rl-btn-secondary !min-h-[38px] !px-3 !py-1.5 !text-xs">
                            + Tambah Kartu Reward
                        </button>
                    </div>

                    <div id="reward-card-rows" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($rewardItems as $rIdx => $rItem)
                            @php
                                $rImg = \App\Models\Challenge::resolveMediaUrl($rItem['image_url'] ?? null);
                            @endphp
                            <div class="reward-card-row rl-panel p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-mono font-bold text-rl-accent">Kartu #{{ $rIdx + 1 }}{{ $rIdx === 0 ? ' (Featured Besar)' : '' }}</span>
                                    <button type="button" onclick="removeRepeaterRow(this, '.reward-card-row', 1)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <input type="text" name="landing[reward_items][{{ $rIdx }}][tag]" value="{{ $rItem['tag'] ?? '' }}" placeholder="Tag kecil (Tanda Finisher)" class="rl-input !min-h-[38px] !text-xs">
                                    <select name="landing[reward_items][{{ $rIdx }}][visual]" class="rl-input !min-h-[38px] !text-xs">
                                        @foreach(['medal' => 'Ilustrasi: Medali', 'certificate' => 'Ilustrasi: Sertifikat', 'badge' => 'Ilustrasi: Badge', 'draw' => 'Ilustrasi: Bonus / Refund', 'image' => 'Foto Custom Upload'] as $vVal => $vLbl)
                                            <option value="{{ $vVal }}" @selected(($rItem['visual'] ?? 'badge') === $vVal)>{{ $vLbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input type="text" name="landing[reward_items][{{ $rIdx }}][title]" value="{{ $rItem['title'] ?? '' }}" placeholder="Judul Reward" class="rl-input !min-h-[40px] !text-xs font-semibold">
                                <textarea name="landing[reward_items][{{ $rIdx }}][description]" rows="2" placeholder="Deskripsi singkat reward..." class="rl-input !min-h-0 !text-xs">{{ $rItem['description'] ?? '' }}</textarea>
                                <div class="js-inline-dropzone flex items-center gap-2.5 p-2.5 rounded-md bg-rl-surface border border-dashed border-rl-border-strong cursor-pointer" data-folder="rewards">
                                    <input type="hidden" name="landing[reward_items][{{ $rIdx }}][image_url]" value="{{ $rItem['image_url'] ?? '' }}" class="js-dz-hidden">
                                    <input type="file" accept="image/*" class="hidden js-dz-file">
                                    <img src="{{ $rImg ?: '' }}" alt="" class="js-dz-preview w-10 h-10 rounded object-cover bg-rl-surface-2 shrink-0 {{ $rImg ? '' : 'hidden' }}">
                                    <span class="js-dz-label text-xs text-rl-muted truncate flex-1">{{ $rImg ? basename((string) ($rItem['image_url'] ?? '')) : 'Opsional: upload foto medali/hadiah (Dropzone)' }}</span>
                                    <span class="text-xs font-semibold text-rl-accent shrink-0">Upload</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Photo Gallery Moments (4-Photo Asymmetric Grid) -->
                <div class="rl-card p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="rl-heading text-base text-rl-text">Galeri Momen Komunitas (Opsional · Ideal 4 Foto)</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Jika dibiarkan kosong, seksi Galeri otomatis disembunyikan agar tidak menampilkan foto kosong.</p>
                        </div>
                        <button type="button" id="btn-add-gallery" class="rl-btn rl-btn-secondary !min-h-[38px] !px-3 !py-1.5 !text-xs">
                            + Tambah Foto Galeri
                        </button>
                    </div>

                    <div id="gallery-rows" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($galleryItems as $gIdx => $gItem)
                            @php
                                $gImg = \App\Models\Challenge::resolveMediaUrl($gItem['image_url'] ?? null);
                            @endphp
                            <div class="gallery-row rl-panel p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-mono font-bold text-rl-accent">Foto #{{ $gIdx + 1 }}</span>
                                    <button type="button" onclick="removeRepeaterRow(this, '.gallery-row', 0)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                </div>
                                <div class="js-inline-dropzone flex items-center gap-3 p-3 rounded-md bg-rl-surface border border-dashed border-rl-border-strong cursor-pointer" data-folder="gallery">
                                    <input type="hidden" name="landing[gallery_items][{{ $gIdx }}][image_url]" value="{{ $gItem['image_url'] ?? '' }}" class="js-dz-hidden">
                                    <input type="file" accept="image/*" class="hidden js-dz-file">
                                    <img src="{{ $gImg ?: '' }}" alt="" class="js-dz-preview w-16 h-12 rounded object-cover bg-rl-surface-2 shrink-0 {{ $gImg ? '' : 'hidden' }}">
                                    <span class="js-dz-label text-xs text-rl-muted truncate flex-1">{{ $gImg ? basename((string) ($gItem['image_url'] ?? '')) : 'Tarik / klik untuk upload foto momen…' }}</span>
                                    <span class="text-xs font-semibold text-rl-accent shrink-0">Pilih</span>
                                </div>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <input type="text" name="landing[gallery_items][{{ $gIdx }}][title]" value="{{ $gItem['title'] ?? '' }}" placeholder="Judul Foto (cth: Start Pagi Ijen)" class="rl-input !min-h-[38px] !text-xs">
                                    <input type="text" name="landing[gallery_items][{{ $gIdx }}][subtitle]" value="{{ $gItem['subtitle'] ?? '' }}" placeholder="Kategori (cth: Komunitas / Race Day)" class="rl-input !min-h-[38px] !text-xs">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if(! $isEdit)
                    <div class="rl-card p-5 text-xs text-rl-secondary">
                        Simpan challenge terlebih dahulu untuk menambahkan logo &amp; tier Sponsor (Utama, Pendukung, Mitra).
                    </div>
                @endif
            </div>

            <!-- =========================================================
                 TAB 4: FAQ ACCORDION, TESTIMONI & KONTAK
            ========================================================== -->
            <div data-tab-panel="faq" class="hidden space-y-6">
                <!-- Contact CTA Link -->
                <div class="rl-card p-6 space-y-3">
                    <h2 class="rl-heading text-base text-rl-text">Kontak Tim / Sponsor (Tampil di FAQ &amp; Sponsor Slot)</h2>
                    <input type="text" name="landing[contact_whatsapp]" value="{{ old('landing.contact_whatsapp', $landing['contact_whatsapp']) }}" placeholder="https://wa.me/6281234567890 atau mailto:admin@ruanglari.com" class="rl-input">
                </div>

                <!-- FAQ Repeater -->
                <div class="rl-card p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="rl-heading text-base text-rl-text">Pertanyaan Umum (FAQ Accordion)</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Menjawab pertanyaan peserta soal Strava, deposit, dan aturan challenge.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btn-reset-faq-default" class="rl-btn rl-btn-secondary !min-h-[38px] !px-3 !py-1.5 !text-xs">
                                Muat FAQ Default
                            </button>
                            <button type="button" id="btn-add-faq" class="rl-btn rl-btn-secondary !min-h-[38px] !px-3 !py-1.5 !text-xs">
                                + Tambah FAQ
                            </button>
                        </div>
                    </div>

                    <div id="faq-rows" class="space-y-3">
                        @foreach($faqItems as $fIdx => $fItem)
                            <div class="faq-row rl-panel p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-mono font-bold text-rl-accent">FAQ #{{ $fIdx + 1 }}</span>
                                    <button type="button" onclick="removeRepeaterRow(this, '.faq-row', 0)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                </div>
                                <input type="text" name="landing[faqs][{{ $fIdx }}][question]" value="{{ $fItem['question'] ?? '' }}" placeholder="Pertanyaan..." class="rl-input !min-h-[40px] !text-xs font-semibold">
                                <textarea name="landing[faqs][{{ $fIdx }}][answer]" rows="2" placeholder="Jawaban lengkap..." class="rl-input !min-h-0 !text-xs">{{ $fItem['answer'] ?? '' }}</textarea>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Runner Testimonials Repeater -->
                <div class="rl-card p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="rl-heading text-base text-rl-text">Cerita &amp; Testimoni Pelari (Carousel · Opsional)</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Hanya isi testimoni nyata peserta RuangLari. Jika kosong, seksi testimoni otomatis disembunyikan.</p>
                        </div>
                        <button type="button" id="btn-add-testimonial" class="rl-btn rl-btn-secondary !min-h-[38px] !px-3 !py-1.5 !text-xs">
                            + Tambah Testimoni
                        </button>
                    </div>

                    <div id="testimonial-rows" class="space-y-3">
                        @foreach($testimonialItems as $tIdx => $tItem)
                            @php
                                $tAv = \App\Models\Challenge::resolveMediaUrl($tItem['avatar_url'] ?? null);
                            @endphp
                            <div class="testimonial-row rl-panel p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-mono font-bold text-rl-accent">Testimoni #{{ $tIdx + 1 }}</span>
                                    <button type="button" onclick="removeRepeaterRow(this, '.testimonial-row', 0)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>
                                </div>
                                <textarea name="landing[testimonials][{{ $tIdx }}][quote]" rows="2" placeholder="Kutipan pengalaman peserta..." class="rl-input !min-h-0 !text-xs">{{ $tItem['quote'] ?? '' }}</textarea>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 items-center">
                                    <input type="text" name="landing[testimonials][{{ $tIdx }}][name]" value="{{ $tItem['name'] ?? '' }}" placeholder="Nama Runner (cth: Raka Pratama)" class="rl-input !min-h-[38px] !text-xs">
                                    <input type="text" name="landing[testimonials][{{ $tIdx }}][meta]" value="{{ $tItem['meta'] ?? '' }}" placeholder="Keterangan (cth: Finisher 20K · Malang)" class="rl-input !min-h-[38px] !text-xs">
                                    <div class="js-inline-dropzone flex items-center gap-2 p-2 rounded-md bg-rl-surface border border-dashed border-rl-border-strong cursor-pointer" data-folder="testimonials">
                                        <input type="hidden" name="landing[testimonials][{{ $tIdx }}][avatar_url]" value="{{ $tItem['avatar_url'] ?? '' }}" class="js-dz-hidden">
                                        <input type="file" accept="image/*" class="hidden js-dz-file">
                                        <img src="{{ $tAv ?: '' }}" alt="" class="js-dz-preview w-8 h-8 rounded-full object-cover bg-rl-surface-2 shrink-0 {{ $tAv ? '' : 'hidden' }}">
                                        <span class="js-dz-label text-xs text-rl-muted truncate flex-1">{{ $tAv ? basename((string) ($tItem['avatar_url'] ?? '')) : 'Avatar (opsional)' }}</span>
                                        <span class="text-xs font-semibold text-rl-accent shrink-0">Pilih</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Persistent Bottom Save Bar -->
            <div class="mt-6 rl-card p-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-rl-muted">Semua perubahan di Tab 1 sampai Tab 4 disimpan bersamaan saat klik tombol Simpan.</p>
                <button type="submit" class="rl-btn rl-btn-primary !min-h-[46px] px-7">
                    {{ $isEdit ? 'Simpan Perubahan Challenge' : 'Simpan & Lanjutkan ke Sponsor' }}
                </button>
            </div>
        </form>

        @if($isEdit)
            <!-- Sponsor Management with Dropzone Logo (visible cleanly below main form or on Tab 3) -->
            <section id="sponsor-manager-section" class="rl-card p-6 space-y-5">
                <div class="border-b border-rl-border pb-3">
                    <h2 class="rl-heading text-lg text-rl-text">Kelola Sponsor Challenge (Tampil di Marquee &amp; Pool Hadiah)</h2>
                    <p class="text-xs text-rl-muted mt-0.5">Tambahkan logo sponsor berdasarkan tier Utama, Pendukung, atau Mitra.</p>
                </div>

                <form method="POST" action="{{ route('admin.challenges.sponsors.store', $challenge) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                    @csrf
                    <input type="hidden" id="sponsor_logo_url_input" name="logo_url" value="">
                    <div class="md:col-span-3">
                        <label for="sp-name" class="block text-xs font-semibold text-rl-secondary mb-1.5">Nama Sponsor</label>
                        <input id="sp-name" type="text" name="name" required placeholder="Contoh: Isoplus Malang" class="rl-input">
                    </div>
                    <div class="md:col-span-2">
                        <label for="sp-tier" class="block text-xs font-semibold text-rl-secondary mb-1.5">Tier</label>
                        <select id="sp-tier" name="tier" required class="rl-input">
                            <option value="utama">Utama</option>
                            <option value="pendukung">Pendukung</option>
                            <option value="mitra">Mitra</option>
                        </select>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Logo Sponsor (Dropzone)</label>
                        <div id="sponsor-dropzone" class="dropzone-box min-h-[44px] flex items-center justify-between gap-2 px-3 py-2 rounded-md bg-rl-surface-2 border border-dashed border-rl-border-strong hover:border-rl-accent cursor-pointer">
                            <input type="file" id="sponsor-file-input" name="logo_file" accept="image/png,image/jpeg,image/webp,image/svg+xml" class="hidden">
                            <div class="flex items-center gap-2 min-w-0">
                                <img id="sponsor-preview-img" src="" alt="Preview logo sponsor" class="hidden w-7 h-7 object-contain rounded bg-rl-surface p-0.5 shrink-0">
                                <span id="sponsor-file-label" class="text-xs text-rl-secondary truncate">Tarik / pilih logo…</span>
                            </div>
                            <span class="text-xs font-semibold text-rl-accent shrink-0">Pilih</span>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label for="sp-web" class="block text-xs font-semibold text-rl-secondary mb-1.5">Website (opsional)</label>
                        <input id="sp-web" type="url" name="website_url" placeholder="https://…" spellcheck="false" class="rl-input">
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="rl-btn rl-btn-primary w-full">
                            + Tambah
                        </button>
                    </div>
                </form>

                @if($challenge->sponsors->isNotEmpty())
                    <div class="divide-y divide-rl-border border-t border-rl-border pt-2">
                        @foreach($challenge->sponsors as $sp)
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if($sp->resolved_logo_url)
                                        <img src="{{ $sp->resolved_logo_url }}" alt="Logo {{ $sp->name }}" class="w-11 h-11 object-contain rounded bg-rl-surface-2 border border-rl-border p-1.5 shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-rl-text truncate">{{ $sp->name }}</div>
                                        <div class="text-xs text-rl-muted truncate">{{ $sp->tier_label }} @if($sp->website_url) &middot; {{ $sp->website_url }} @endif</div>
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('admin.challenges.sponsors.destroy', [$challenge, $sp]) }}" onsubmit="return confirm('Hapus sponsor ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-md bg-rose-900 hover:bg-rose-800 text-rose-100 text-xs font-semibold transition-colors duration-150 cursor-pointer">Hapus</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-rl-muted">Belum ada sponsor yang terdaftar untuk challenge ini.</p>
                @endif
            </section>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.tiny.cloud/1/jmsd06m7clya0xqmr43culaqsx8b77z5djnmhavamejsiypc/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function () {
    const csrfToken = '{{ csrf_token() }}';
    const tinymceUploadUrl = '{{ route("admin.blog.images.upload") }}';
    const dropzoneUploadUrl = '{{ route("admin.challenges.upload-image") }}';
    const defaultPresets = @json($defaultPresets);

    function escapeAttr(val) {
        return String(val ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    // 1. 4-Tab Switcher
    const tabBtns = document.querySelectorAll('[data-tab-btn]');
    const tabPanels = document.querySelectorAll('[data-tab-panel]');
    function switchTab(name) {
        tabBtns.forEach((btn) => {
            btn.setAttribute('aria-selected', btn.dataset.tabBtn === name ? 'true' : 'false');
        });
        tabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.tabPanel !== name);
        });
    }
    tabBtns.forEach((btn) => btn.addEventListener('click', () => switchTab(btn.dataset.tabBtn)));

    // 2. TinyMCE Editors
    const imageUploadHandler = (blobInfo, progress) => new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', tinymceUploadUrl);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        xhr.upload.onprogress = (e) => {
            if (e.lengthComputable) progress((e.loaded / e.total) * 100);
        };
        xhr.onload = () => {
            if (xhr.status < 200 || xhr.status >= 300) {
                reject('Upload gagal (HTTP ' + xhr.status + ')');
                return;
            }
            try {
                const json = JSON.parse(xhr.responseText);
                if (!json || typeof json.location !== 'string') {
                    reject('Respon upload tidak valid.');
                    return;
                }
                resolve(json.location);
            } catch (e) {
                reject('Respon JSON tidak valid.');
            }
        };
        xhr.onerror = () => reject('Koneksi upload gagal.');
        const fd = new FormData();
        fd.append('file', blobInfo.blob(), blobInfo.filename());
        xhr.send(fd);
    });

    if (typeof tinymce !== 'undefined') {
        const isLightTheme = document.documentElement.getAttribute('data-rl-mode') === 'light';
        tinymce.init({
            selector: '.js-challenge-editor',
            height: 360,
            menubar: false,
            plugins: 'advlist autolink lists link image charmap preview code fullscreen table',
            toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link image table | removeformat code fullscreen',
            skin: isLightTheme ? 'oxide' : 'oxide-dark',
            content_css: isLightTheme ? 'default' : 'dark',
            automatic_uploads: true,
            images_upload_handler: imageUploadHandler,
        });

        tinymce.init({
            selector: '.js-challenge-terms-editor',
            height: 220,
            menubar: false,
            plugins: 'autolink lists link code',
            toolbar: 'undo redo | bold italic | bullist numlist | link | removeformat code',
            skin: isLightTheme ? 'oxide' : 'oxide-dark',
            content_css: isLightTheme ? 'default' : 'dark',
        });
    }

    const adminForm = document.getElementById('challenge-admin-form');
    if (adminForm) {
        adminForm.addEventListener('submit', () => {
            if (typeof tinymce !== 'undefined') {
                tinymce.triggerSave();
            }
        });
    }

    // 3. Dynamic Type UI
    const typeSelect = document.getElementById('ch-type');
    const targetLabel = document.getElementById('target-label');
    const minDailyWrap = document.getElementById('min-daily-wrap');
    function syncTypeUI() {
        if (!typeSelect) return;
        const val = typeSelect.value;
        if (val === 'distance') {
            targetLabel.textContent = 'Target Jarak (km)';
            minDailyWrap.classList.add('opacity-50');
        } else if (val === 'streak') {
            targetLabel.textContent = 'Target Hari (Streak)';
            minDailyWrap.classList.remove('opacity-50');
        } else {
            targetLabel.textContent = 'Jumlah Titik Clue';
            minDailyWrap.classList.add('opacity-50');
        }
    }
    if (typeSelect) {
        typeSelect.addEventListener('change', syncTypeUI);
        syncTypeUI();
    }

    // 4. Generic AJAX Dropzone Uploader
    function uploadDropzoneFile(file, folder, onProgress, onSuccess, onError) {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('folder', folder);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', dropzoneUploadUrl);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.upload.onprogress = (e) => {
            if (e.lengthComputable && onProgress) onProgress(Math.round((e.loaded / e.total) * 100));
        };
        xhr.onload = () => {
            try {
                const json = JSON.parse(xhr.responseText);
                if (xhr.status >= 200 && xhr.status < 300 && json.success) onSuccess(json);
                else onError(json.message || 'Gagal mengunggah gambar.');
            } catch (err) {
                onError('Respon server tidak valid.');
            }
        };
        xhr.onerror = () => onError('Koneksi gagal saat mengunggah gambar.');
        xhr.send(fd);
    }

    function bindInlineDropzone(box) {
        if (!box || box.dataset.dzBound === '1') return;
        box.dataset.dzBound = '1';
        const folder = box.dataset.folder || 'gallery';
        const fileInput = box.querySelector('.js-dz-file');
        const hiddenInput = box.querySelector('.js-dz-hidden');
        const preview = box.querySelector('.js-dz-preview');
        const label = box.querySelector('.js-dz-label');

        function handleFile(file) {
            if (!file || !file.type.startsWith('image/')) return;
            if (label) label.textContent = 'Mengunggah…';
            if (preview) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
            }
            uploadDropzoneFile(
                file,
                folder,
                null,
                (res) => {
                    if (hiddenInput) hiddenInput.value = res.path;
                    if (preview) {
                        preview.src = res.url;
                        preview.classList.remove('hidden');
                    }
                    if (label) label.textContent = file.name;
                    if (fileInput) fileInput.value = '';
                },
                (err) => {
                    if (label) label.textContent = 'Gagal: ' + err;
                }
            );
        }

        box.addEventListener('click', () => fileInput?.click());
        fileInput?.addEventListener('change', () => {
            if (fileInput.files?.[0]) handleFile(fileInput.files[0]);
        });
        ['dragenter', 'dragover'].forEach((evt) => box.addEventListener(evt, (e) => { e.preventDefault(); box.classList.add('is-dragover'); }));
        ['dragleave', 'drop'].forEach((evt) => box.addEventListener(evt, (e) => { e.preventDefault(); box.classList.remove('is-dragover'); }));
        box.addEventListener('drop', (e) => {
            const file = e.dataTransfer?.files?.[0];
            if (file) handleFile(file);
        });
    }
    document.querySelectorAll('.js-inline-dropzone').forEach(bindInlineDropzone);

    // 5. Repeaters (Prize, Journey, Benefits, Reward Cards, Gallery, FAQ, Testimonials)
    window.removeRepeaterRow = function (btn, selector, minCount) {
        const row = btn.closest(selector);
        const parent = row?.parentElement;
        if (!parent) return;
        if (parent.querySelectorAll(selector).length <= minCount) return;
        row.remove();
    };

    window.addPrizeRow = function () {
        const container = document.getElementById('prize-rows');
        const nextRank = container.querySelectorAll('.prize-row').length + 1;
        const row = document.createElement('div');
        row.className = 'prize-row grid grid-cols-12 gap-2 items-center';
        row.innerHTML =
            '<input type="number" min="1" name="prize_ranks[]" value="' + nextRank + '" placeholder="Rank" class="col-span-2 rl-input !min-h-[42px] !px-2.5 !text-xs font-mono tabular-nums">' +
            '<input type="text" name="prize_labels[]" value="Juara ' + nextRank + '" placeholder="Label" class="col-span-5 rl-input !min-h-[42px] !px-2.5 !text-xs">' +
            '<input type="number" min="0" name="prize_amounts[]" value="0" placeholder="Nominal (Rp)" class="col-span-4 rl-input !min-h-[42px] !px-2.5 !text-xs font-mono tabular-nums">' +
            '<button type="button" onclick="removePrizeRow(this)" class="col-span-1 min-h-[42px] rounded-md bg-rl-surface-2 border border-rl-border hover:bg-rose-900 hover:text-white text-rl-secondary text-xs font-bold cursor-pointer">&times;</button>';
        container.appendChild(row);
    };

    window.removePrizeRow = function (btn) {
        window.removeRepeaterRow(btn, '.prize-row', 1);
    };

    let journeyIdx = document.querySelectorAll('#journey-rows .journey-row').length;
    function appendJourneyRow(item = {}) {
        const container = document.getElementById('journey-rows');
        const i = journeyIdx++;
        const el = document.createElement('div');
        el.className = 'journey-row rl-panel p-4 space-y-3';
        el.innerHTML =
            '<div class="flex items-center justify-between gap-2"><span class="text-xs font-mono font-bold text-rl-accent">Fase #' + (container.children.length + 1) + '</span><button type="button" onclick="removeRepeaterRow(this, \'.journey-row\', 1)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button></div>' +
            '<div class="grid grid-cols-2 gap-2.5">' +
                '<input type="text" name="landing[journey_steps][' + i + '][index]" value="' + escapeAttr(item.index || '') + '" placeholder="0' + (container.children.length + 1) + ' / FASE" class="rl-input !min-h-[40px] !text-xs font-mono">' +
                '<input type="text" name="landing[journey_steps][' + i + '][meta]" value="' + escapeAttr(item.meta || '') + '" placeholder="Hari · Keterangan" class="rl-input !min-h-[40px] !text-xs">' +
            '</div>' +
            '<input type="text" name="landing[journey_steps][' + i + '][title]" value="' + escapeAttr(item.title || '') + '" placeholder="Judul Fase" class="rl-input !min-h-[40px] !text-xs font-semibold">' +
            '<textarea name="landing[journey_steps][' + i + '][description]" rows="2" placeholder="Deskripsi singkat fase ini..." class="rl-input !min-h-0 !text-xs">' + escapeAttr(item.description || '') + '</textarea>';
        container.appendChild(el);
    }
    document.getElementById('btn-add-journey')?.addEventListener('click', () => appendJourneyRow());
    document.getElementById('btn-reset-journey-default')?.addEventListener('click', () => {
        const t = typeSelect?.value || 'distance';
        const steps = (defaultPresets[t] || defaultPresets.distance).journey_steps || [];
        const container = document.getElementById('journey-rows');
        container.innerHTML = '';
        steps.forEach((s) => appendJourneyRow(s));
    });

    let benefitIdx = document.querySelectorAll('#benefit-rows .benefit-row').length;
    document.getElementById('btn-add-benefit')?.addEventListener('click', () => {
        const container = document.getElementById('benefit-rows');
        const i = benefitIdx++;
        const el = document.createElement('div');
        el.className = 'benefit-row rl-panel p-4 space-y-3';
        el.innerHTML =
            '<div class="flex items-center justify-between gap-2">' +
                '<select name="landing[benefits][' + i + '][icon]" class="rl-input !w-auto !min-h-[36px] !py-1 !text-xs">' +
                    '<option value="consistency">Ikon: Konsistensi</option><option value="fitness">Ikon: Kebugaran</option><option value="accountable">Ikon: Akuntabel</option><option value="community">Ikon: Komunitas</option>' +
                '</select>' +
                '<button type="button" onclick="removeRepeaterRow(this, \'.benefit-row\', 1)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button>' +
            '</div>' +
            '<input type="text" name="landing[benefits][' + i + '][title]" placeholder="Judul Benefit" class="rl-input !min-h-[40px] !text-xs font-semibold">' +
            '<textarea name="landing[benefits][' + i + '][description]" rows="2" placeholder="Penjelasan singkat..." class="rl-input !min-h-0 !text-xs"></textarea>';
        container.appendChild(el);
    });

    let rewardIdx = document.querySelectorAll('#reward-card-rows .reward-card-row').length;
    document.getElementById('btn-add-reward-card')?.addEventListener('click', () => {
        const container = document.getElementById('reward-card-rows');
        const i = rewardIdx++;
        const el = document.createElement('div');
        el.className = 'reward-card-row rl-panel p-4 space-y-3';
        el.innerHTML =
            '<div class="flex items-center justify-between gap-2"><span class="text-xs font-mono font-bold text-rl-accent">Kartu #' + (container.children.length + 1) + '</span><button type="button" onclick="removeRepeaterRow(this, \'.reward-card-row\', 1)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button></div>' +
            '<div class="grid grid-cols-2 gap-2.5">' +
                '<input type="text" name="landing[reward_items][' + i + '][tag]" placeholder="Tag kecil" class="rl-input !min-h-[38px] !text-xs">' +
                '<select name="landing[reward_items][' + i + '][visual]" class="rl-input !min-h-[38px] !text-xs"><option value="medal">Ilustrasi: Medali</option><option value="certificate">Ilustrasi: Sertifikat</option><option value="badge" selected>Ilustrasi: Badge</option><option value="draw">Ilustrasi: Bonus / Refund</option><option value="image">Foto Custom Upload</option></select>' +
            '</div>' +
            '<input type="text" name="landing[reward_items][' + i + '][title]" placeholder="Judul Reward" class="rl-input !min-h-[40px] !text-xs font-semibold">' +
            '<textarea name="landing[reward_items][' + i + '][description]" rows="2" placeholder="Deskripsi singkat..." class="rl-input !min-h-0 !text-xs"></textarea>' +
            '<div class="js-inline-dropzone flex items-center gap-2.5 p-2.5 rounded-md bg-rl-surface border border-dashed border-rl-border-strong cursor-pointer" data-folder="rewards">' +
                '<input type="hidden" name="landing[reward_items][' + i + '][image_url]" value="" class="js-dz-hidden">' +
                '<input type="file" accept="image/*" class="hidden js-dz-file">' +
                '<img src="" alt="" class="js-dz-preview hidden w-10 h-10 rounded object-cover bg-rl-surface-2 shrink-0">' +
                '<span class="js-dz-label text-xs text-rl-muted truncate flex-1">Opsional: upload foto medali/hadiah (Dropzone)</span>' +
                '<span class="text-xs font-semibold text-rl-accent shrink-0">Upload</span>' +
            '</div>';
        container.appendChild(el);
        bindInlineDropzone(el.querySelector('.js-inline-dropzone'));
    });

    let galleryIdx = document.querySelectorAll('#gallery-rows .gallery-row').length;
    document.getElementById('btn-add-gallery')?.addEventListener('click', () => {
        const container = document.getElementById('gallery-rows');
        const i = galleryIdx++;
        const el = document.createElement('div');
        el.className = 'gallery-row rl-panel p-4 space-y-3';
        el.innerHTML =
            '<div class="flex items-center justify-between gap-2"><span class="text-xs font-mono font-bold text-rl-accent">Foto #' + (container.children.length + 1) + '</span><button type="button" onclick="removeRepeaterRow(this, \'.gallery-row\', 0)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button></div>' +
            '<div class="js-inline-dropzone flex items-center gap-3 p-3 rounded-md bg-rl-surface border border-dashed border-rl-border-strong cursor-pointer" data-folder="gallery">' +
                '<input type="hidden" name="landing[gallery_items][' + i + '][image_url]" value="" class="js-dz-hidden">' +
                '<input type="file" accept="image/*" class="hidden js-dz-file">' +
                '<img src="" alt="" class="js-dz-preview hidden w-16 h-12 rounded object-cover bg-rl-surface-2 shrink-0">' +
                '<span class="js-dz-label text-xs text-rl-muted truncate flex-1">Tarik / klik untuk upload foto momen…</span>' +
                '<span class="text-xs font-semibold text-rl-accent shrink-0">Pilih</span>' +
            '</div>' +
            '<div class="grid grid-cols-2 gap-2.5">' +
                '<input type="text" name="landing[gallery_items][' + i + '][title]" placeholder="Judul Foto" class="rl-input !min-h-[38px] !text-xs">' +
                '<input type="text" name="landing[gallery_items][' + i + '][subtitle]" placeholder="Kategori (cth: Race Day)" class="rl-input !min-h-[38px] !text-xs">' +
            '</div>';
        container.appendChild(el);
        bindInlineDropzone(el.querySelector('.js-inline-dropzone'));
    });

    let faqIdx = document.querySelectorAll('#faq-rows .faq-row').length;
    function appendFaqRow(item = {}) {
        const container = document.getElementById('faq-rows');
        const i = faqIdx++;
        const el = document.createElement('div');
        el.className = 'faq-row rl-panel p-4 space-y-2.5';
        el.innerHTML =
            '<div class="flex items-center justify-between gap-2"><span class="text-xs font-mono font-bold text-rl-accent">FAQ #' + (container.children.length + 1) + '</span><button type="button" onclick="removeRepeaterRow(this, \'.faq-row\', 0)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button></div>' +
            '<input type="text" name="landing[faqs][' + i + '][question]" value="' + escapeAttr(item.question || '') + '" placeholder="Pertanyaan..." class="rl-input !min-h-[40px] !text-xs font-semibold">' +
            '<textarea name="landing[faqs][' + i + '][answer]" rows="2" placeholder="Jawaban lengkap..." class="rl-input !min-h-0 !text-xs">' + escapeAttr(item.answer || '') + '</textarea>';
        container.appendChild(el);
    }
    document.getElementById('btn-add-faq')?.addEventListener('click', () => appendFaqRow());
    document.getElementById('btn-reset-faq-default')?.addEventListener('click', () => {
        const t = typeSelect?.value || 'distance';
        const faqs = (defaultPresets[t] || defaultPresets.distance).faqs || [];
        const container = document.getElementById('faq-rows');
        container.innerHTML = '';
        faqs.forEach((f) => appendFaqRow(f));
    });

    let testIdx = document.querySelectorAll('#testimonial-rows .testimonial-row').length;
    document.getElementById('btn-add-testimonial')?.addEventListener('click', () => {
        const container = document.getElementById('testimonial-rows');
        const i = testIdx++;
        const el = document.createElement('div');
        el.className = 'testimonial-row rl-panel p-4 space-y-3';
        el.innerHTML =
            '<div class="flex items-center justify-between gap-2"><span class="text-xs font-mono font-bold text-rl-accent">Testimoni #' + (container.children.length + 1) + '</span><button type="button" onclick="removeRepeaterRow(this, \'.testimonial-row\', 0)" class="text-xs text-rose-400 hover:underline cursor-pointer">Hapus</button></div>' +
            '<textarea name="landing[testimonials][' + i + '][quote]" rows="2" placeholder="Kutipan pengalaman peserta..." class="rl-input !min-h-0 !text-xs"></textarea>' +
            '<div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 items-center">' +
                '<input type="text" name="landing[testimonials][' + i + '][name]" placeholder="Nama Runner" class="rl-input !min-h-[38px] !text-xs">' +
                '<input type="text" name="landing[testimonials][' + i + '][meta]" placeholder="Finisher 20K · Malang" class="rl-input !min-h-[38px] !text-xs">' +
                '<div class="js-inline-dropzone flex items-center gap-2 p-2 rounded-md bg-rl-surface border border-dashed border-rl-border-strong cursor-pointer" data-folder="testimonials">' +
                    '<input type="hidden" name="landing[testimonials][' + i + '][avatar_url]" value="" class="js-dz-hidden">' +
                    '<input type="file" accept="image/*" class="hidden js-dz-file">' +
                    '<img src="" alt="" class="js-dz-preview hidden w-8 h-8 rounded-full object-cover bg-rl-surface-2 shrink-0">' +
                    '<span class="js-dz-label text-xs text-rl-muted truncate flex-1">Avatar (opsional)</span>' +
                    '<span class="text-xs font-semibold text-rl-accent shrink-0">Pilih</span>' +
                '</div>' +
            '</div>';
        container.appendChild(el);
        bindInlineDropzone(el.querySelector('.js-inline-dropzone'));
    });

    // 6. Cover Dropzone
    const coverDz = document.getElementById('cover-dropzone');
    const coverFileInput = document.getElementById('cover-file-input');
    const coverHiddenInput = document.getElementById('cover_image_url_input');
    const coverManualUrl = document.getElementById('cover-url-manual');
    const coverPreviewWrap = document.getElementById('cover-preview-wrap');
    const coverPreviewImg = document.getElementById('cover-preview-img');
    const coverFileLabel = document.getElementById('cover-file-label');
    const coverEmptyWrap = document.getElementById('cover-empty-wrap');
    const coverProgressWrap = document.getElementById('cover-progress-wrap');
    const coverProgressBar = document.getElementById('cover-progress-bar');
    const coverProgressText = document.getElementById('cover-progress-text');
    const coverErrorEl = document.getElementById('cover-upload-error');
    const coverChangeBtn = document.getElementById('cover-change-btn');
    const coverRemoveBtn = document.getElementById('cover-remove-btn');

    function showCoverPreview(url, label) {
        coverPreviewImg.src = url;
        coverFileLabel.textContent = label || 'Cover terpasang';
        coverPreviewWrap.classList.remove('hidden');
        coverEmptyWrap.classList.add('hidden');
    }

    function clearCoverPreview() {
        coverPreviewImg.src = '';
        coverHiddenInput.value = '';
        if (coverManualUrl) coverManualUrl.value = '';
        if (coverFileInput) coverFileInput.value = '';
        coverPreviewWrap.classList.add('hidden');
        coverEmptyWrap.classList.remove('hidden');
    }

    function handleCoverFile(file) {
        if (!file) return;
        coverErrorEl.classList.add('hidden');
        if (!file.type.startsWith('image/')) {
            coverErrorEl.textContent = 'File harus berupa gambar (JPG, PNG, WEBP).';
            coverErrorEl.classList.remove('hidden');
            return;
        }
        if (file.size > 4 * 1024 * 1024) {
            coverErrorEl.textContent = 'Ukuran maksimal gambar 4 MB.';
            coverErrorEl.classList.remove('hidden');
            return;
        }
        showCoverPreview(URL.createObjectURL(file), file.name);
        coverProgressWrap.classList.remove('hidden');
        coverProgressBar.style.width = '10%';
        coverProgressText.textContent = 'Mengunggah cover… 10%';

        uploadDropzoneFile(
            file,
            'covers',
            (pct) => {
                coverProgressBar.style.width = pct + '%';
                coverProgressText.textContent = 'Mengunggah cover… ' + pct + '%';
            },
            (res) => {
                coverHiddenInput.value = res.path;
                if (coverManualUrl) coverManualUrl.value = '';
                coverFileInput.value = '';
                showCoverPreview(res.url, file.name);
                coverProgressWrap.classList.add('hidden');
            },
            (errMsg) => {
                coverProgressWrap.classList.add('hidden');
                coverErrorEl.textContent = errMsg;
                coverErrorEl.classList.remove('hidden');
            }
        );
    }

    if (coverDz && coverFileInput) {
        coverDz.addEventListener('click', (e) => {
            if (e.target.closest('#cover-remove-btn')) return;
            coverFileInput.click();
        });
        coverChangeBtn?.addEventListener('click', (e) => { e.stopPropagation(); coverFileInput.click(); });
        coverRemoveBtn?.addEventListener('click', (e) => { e.stopPropagation(); clearCoverPreview(); });
        coverFileInput.addEventListener('change', () => { if (coverFileInput.files?.[0]) handleCoverFile(coverFileInput.files[0]); });
        ['dragenter', 'dragover'].forEach((evt) => coverDz.addEventListener(evt, (e) => { e.preventDefault(); coverDz.classList.add('is-dragover'); }));
        ['dragleave', 'drop'].forEach((evt) => coverDz.addEventListener(evt, (e) => { e.preventDefault(); coverDz.classList.remove('is-dragover'); }));
        coverDz.addEventListener('drop', (e) => { const file = e.dataTransfer?.files?.[0]; if (file) handleCoverFile(file); });
    }

    if (coverManualUrl) {
        coverManualUrl.addEventListener('input', () => {
            const url = coverManualUrl.value.trim();
            if (url.startsWith('http://') || url.startsWith('https://')) {
                coverHiddenInput.value = url;
                showCoverPreview(url, 'URL Eksternal');
            }
        });
    }

    // 7. Sponsor Logo Dropzone
    const spDz = document.getElementById('sponsor-dropzone');
    const spFileInput = document.getElementById('sponsor-file-input');
    const spLabel = document.getElementById('sponsor-file-label');
    const spPreview = document.getElementById('sponsor-preview-img');
    const spHidden = document.getElementById('sponsor_logo_url_input');

    function handleSponsorFile(file) {
        if (!file) return;
        spLabel.textContent = 'Mengunggah…';
        uploadDropzoneFile(
            file,
            'sponsors',
            null,
            (res) => {
                spHidden.value = res.url;
                spPreview.src = res.url;
                spPreview.classList.remove('hidden');
                spLabel.textContent = file.name;
                spFileInput.value = '';
            },
            () => {
                spPreview.src = URL.createObjectURL(file);
                spPreview.classList.remove('hidden');
                spLabel.textContent = file.name;
            }
        );
    }

    if (spDz && spFileInput) {
        spDz.addEventListener('click', () => spFileInput.click());
        spFileInput.addEventListener('change', () => { if (spFileInput.files?.[0]) handleSponsorFile(spFileInput.files[0]); });
        ['dragenter', 'dragover'].forEach((evt) => spDz.addEventListener(evt, (e) => { e.preventDefault(); spDz.classList.add('is-dragover'); }));
        ['dragleave', 'drop'].forEach((evt) => spDz.addEventListener(evt, (e) => { e.preventDefault(); spDz.classList.remove('is-dragover'); }));
        spDz.addEventListener('drop', (e) => { const file = e.dataTransfer?.files?.[0]; if (file) handleSponsorFile(file); });
    }
})();
</script>
@endpush
