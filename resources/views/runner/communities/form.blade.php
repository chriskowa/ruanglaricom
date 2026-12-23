@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@php
    $isEdit = (bool) $community;
    $activeTab = $isEdit ? request('tab', 'profile') : 'profile';
    $user = auth()->user();

    $initialSchedules = old('schedules', $community?->schedules ?? []);
    if (! is_array($initialSchedules)) {
        $initialSchedules = [];
    }
    $initialCaptains = old('captains', $community?->captains ?? []);
    if (! is_array($initialCaptains)) {
        $initialCaptains = [];
    }
    $initialFaqs = old('faqs', $community?->faqs ?? []);
    if (! is_array($initialFaqs)) {
        $initialFaqs = [];
    }
    $initialAnnouncements = old('announcements', $community?->announcements ?? []);
    if (! is_array($initialAnnouncements)) {
        $initialAnnouncements = [];
    }
    $initialSponsors = old('sponsors', $community?->sponsors ?? []);
    if (! is_array($initialSponsors)) {
        $initialSponsors = [];
    }
    $selectedMerchIds = collect(old('merchandise_product_ids', $community?->merchandise_product_ids ?? []))
        ->map(fn ($id) => (int) $id)
        ->all();

    $defaultLat = old('start_latitude', $community?->city?->latitude ?: -7.9666);
    $defaultLng = old('start_longitude', $community?->city?->longitude ?: 112.6326);
@endphp

@section('title', $isEdit ? 'Kelola ' . $community->name . ' — RuangLari' : 'Daftarkan Komunitas — RuangLari')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/dropzone@5/dist/min/dropzone.min.css" />
@if($isEdit)
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endif
<style>
    #community-schedule-map {
        height: 260px;
        width: 100%;
        border-radius: 6px;
        z-index: 1;
    }
    .rl-dropzone {
        border: 1.5px dashed var(--rl-border-strong, #334155) !important;
        background: var(--rl-surface-2, #111a2b) !important;
        border-radius: 0.5rem !important;
        min-height: 120px !important;
        padding: 1rem !important;
        display: flex !important;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .rl-dropzone:hover,
    .rl-dropzone.dz-drag-hover {
        border-color: var(--rl-accent, #c7ff00) !important;
    }
    .rl-dropzone .dz-message {
        margin: 0 !important;
        color: var(--rl-text-secondary, #cbd5e1) !important;
        font-size: 0.75rem !important;
        font-weight: 600;
        text-align: center;
    }
    .rl-dropzone .dz-preview .dz-image {
        border-radius: 0.375rem;
    }
</style>
@endpush

@section('content')
<div class="min-h-screen pt-0 pb-16 px-4 sm:px-6 lg:px-8 bg-rl-bg text-rl-text"
     x-data="{
         tab: '{{ $activeTab }}',
         name: @js(old('name', $community?->name ?? '')),
         slug: @js(old('slug', $community?->slug ?? '')),
         slugTouched: {{ $isEdit ? 'true' : 'false' }},
         landingTemplate: @js(old('landing_template', $community?->landing_template ?? 'dark')),
         themeColor: @js(old('theme_color', $community?->theme_color ?? 'lime')),
         customHex: @js(str_starts_with((string) old('theme_color', $community?->theme_color ?? ''), '#') ? old('theme_color', $community?->theme_color) : '#c7ff00'),
         schedules: @js(array_values($initialSchedules)),
         captains: @js(array_values($initialCaptains)),
         faqs: @js(array_values($initialFaqs)),
         announcements: @js(array_values($initialAnnouncements)),
         sponsors: @js(array_values($initialSponsors)),
         recurrenceType: @js(old('recurrence_type', 'weekly')),
         syncSlug() {
             if (!this.slugTouched) {
                 this.slug = this.name.toLowerCase().trim()
                     .replace(/[^a-z0-9\s-]/g, '')
                     .replace(/\s+/g, '-')
                     .replace(/-+/g, '-');
             }
         }
     }">
    <div class="max-w-5xl mx-auto pt-4 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-rl-border pb-5">
            <div>
                <nav class="text-xs font-mono text-rl-muted mb-1.5 flex items-center gap-2">
                    <a href="{{ route('runner.communities.index') }}" class="hover:text-rl-text">Komunitas Saya</a>
                    <span>/</span>
                    <span class="text-rl-text">{{ $isEdit ? $community->name : 'Daftar Baru' }}</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text tracking-tight font-display">
                    {{ $isEdit ? 'Kelola ' . $community->name : 'Daftarkan Komunitas Lari' }}
                </h1>
                <p class="text-sm text-rl-muted mt-1">
                    {{ $isEdit ? 'Atur tampilan landing page publik serta kelola jadwal lari harian & mingguan via Run Connect.' : 'Lengkapi profil komunitasmu untuk langsung mendapatkan landing page resmi di RuangLari.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($isEdit)
                    <a href="{{ $community->canonicalPublicUrl() }}" target="_blank"
                       class="px-4 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition">
                        {{ $community->hasApprovedSubdomain() ? $community->custom_subdomain.'.ruanglari.com' : 'Lihat Landing Page' }}
                    </a>
                @endif
                <a href="{{ route('runner.communities.index') }}"
                   class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                    Kembali
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-md bg-rl-surface border border-rl-accent text-sm text-rl-text">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-md bg-red-500/10 border border-red-500/30 text-sm text-red-500">
                <div class="font-bold mb-1">Periksa kembali isian formulir:</div>
                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Navigation Tabs (when editing) --}}
        @if($isEdit)
            <div class="grid grid-cols-3 p-1 bg-rl-surface border border-rl-border rounded-lg max-w-2xl gap-1">
                <button type="button"
                        @click="tab = 'profile'"
                        :class="tab === 'profile' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                        class="py-2 px-3 rounded-md text-xs font-bold transition cursor-pointer">
                    Profil &amp; Landing Page
                </button>
                <button type="button"
                        @click="tab = 'members'"
                        :class="tab === 'members' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                        class="py-2 px-3 rounded-md text-xs font-bold transition cursor-pointer">
                    Anggota &amp; Galeri ({{ ($members ?? collect())->count() }})
                </button>
                <button type="button"
                        @click="tab = 'schedules'; $nextTick(() => window.initCommunityScheduleMap && window.initCommunityScheduleMap())"
                        :class="tab === 'schedules' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                        class="py-2 px-3 rounded-md text-xs font-bold transition cursor-pointer">
                    Jadwal RunConnect ({{ $upcomingRuns->count() }})
                </button>
            </div>
        @endif

        {{-- TAB 1: PROFILE & LANDING PAGE FORM --}}
        <div x-show="tab === 'profile'" x-cloak>
            <form method="POST"
                  action="{{ $isEdit ? route('runner.communities.update', $community) : route('runner.communities.store') }}"
                  enctype="multipart/form-data"
                  class="space-y-6">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                {{-- Basic Identity --}}
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                    <h2 class="text-base font-bold text-rl-text font-display border-b border-rl-border pb-3">
                        Identitas &amp; Alamat Halaman
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Nama Komunitas *</label>
                            <input type="text" name="name" x-model="name" @input="syncSlug()" required
                                   placeholder="Contoh: Malang Morning Runners"
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">URL Halaman Komunitas (Slug)</label>
                            <div class="flex items-center h-10 rounded-md bg-rl-surface-2 border border-rl-border overflow-hidden focus-within:border-rl-accent">
                                <span class="px-3 text-xs font-mono text-rl-muted bg-rl-surface border-r border-rl-border h-full flex items-center">/komunitas/</span>
                                <input type="text" name="slug" x-model="slug" @input="slugTouched = true"
                                       placeholder="malang-morning-runners"
                                       class="flex-1 h-full px-3 bg-transparent text-sm font-mono text-rl-text focus:outline-none">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Kota / Kabupaten *</label>
                            <select name="city_id" required
                                    class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                                <option value="">Pilih Kota</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}" {{ (string) old('city_id', $community?->city_id ?? $user->city_id) === (string) $city->id ? 'selected' : '' }}>
                                        {{ $city->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Home Base / Titik Kumpul Utama</label>
                            <input type="text" name="home_base" value="{{ old('home_base', $community?->home_base) }}"
                                   placeholder="Contoh: Lapangan Rampal / GBK Pintu 6"
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Alamat Kantor / Basecamp Lengkap</label>
                        <textarea name="office_address" rows="2"
                                  placeholder="Contoh: Jl. Semeru No. 12, Klojen, Kota Malang, Jawa Timur 65119"
                                  class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">{{ old('office_address', $community?->office_address) }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Tagline Singkat</label>
                        <input type="text" name="tagline" value="{{ old('tagline', $community?->tagline) }}" maxlength="180"
                               placeholder="Contoh: Lari konsisten tiap Selasa, Kamis, dan Minggu pagi di Malang."
                               class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                    </div>

                    <div>
                        <label for="community-description-editor" class="block text-xs font-semibold text-rl-secondary mb-1.5">Tentang Komunitas (Rich Text Editor)</label>
                        <textarea id="community-description-editor" name="description" rows="6"
                                  placeholder="Ceritakan karakter komunitas, pace yang biasa dimainkan, atmosfer latihan, dan cara pelari baru bergabung..."
                                  class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">{{ old('description', $community?->description) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Visi Komunitas</label>
                            <textarea name="vision" rows="3"
                                      placeholder="Contoh: Menjadikan olahraga lari sebagai gaya hidup sehat dan inklusif di kota ini."
                                      class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">{{ old('vision', $community?->vision) }}</textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Misi Komunitas</label>
                            <textarea name="mission" rows="3"
                                      placeholder="Tulis poin misi (satu baris per poin)&#10;Latihan rutin mingguan yang ramah pemula&#10;Berpartisipasi aktif di event lari regional"
                                      class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">{{ old('mission', $community?->mission) }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Template & Theme Color Selector --}}
                @php
                    $templateOptions = [
                        ['key' => 'dark', 'label' => 'Dark Performance', 'desc' => 'Gelap tegas & fokus telemetri', 'bg' => '#0a0f0d', 'fg' => '#f8fafc'],
                        ['key' => 'light', 'label' => 'Editorial Light', 'desc' => 'Kertas hangat & ink editorial', 'bg' => '#f1f0e9', 'fg' => '#101713'],
                        ['key' => 'metal', 'label' => 'Industrial Metal', 'desc' => 'Steel gunmetal & grid presisi', 'bg' => '#141619', 'fg' => '#e5e7eb'],
                        ['key' => 'skena', 'label' => 'Skena Street', 'desc' => 'Kontras tajam & street raw', 'bg' => '#09090b', 'fg' => '#fafafa'],
                        ['key' => 'pink', 'label' => 'Pink / Women Run', 'desc' => 'Blush clean & aksen rose', 'bg' => '#fdf2f8', 'fg' => '#4a044e'],
                    ];
                    $colorOptions = [
                        ['key' => 'lime', 'label' => 'Lime', 'hex' => '#c7ff00'],
                        ['key' => 'orange', 'label' => 'Orange', 'hex' => '#f95716'],
                        ['key' => 'red', 'label' => 'Track Red', 'hex' => '#e11d48'],
                        ['key' => 'sky', 'label' => 'Sky Blue', 'hex' => '#0284c7'],
                        ['key' => 'pink', 'label' => 'Pink Rose', 'hex' => '#db2777'],
                        ['key' => 'violet', 'label' => 'Violet', 'hex' => '#7c3aed'],
                    ];
                @endphp
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                    <div class="border-b border-rl-border pb-3">
                        <h2 class="text-base font-bold text-rl-text font-display">Template &amp; Tema Warna Landing Page</h2>
                        <p class="text-xs text-rl-muted mt-0.5">Pilih karakter visual halaman publik <span class="font-mono">/komunitas/{{ $community?->slug ?: 'slug' }}</span>.</p>
                    </div>

                    <input type="hidden" name="landing_template" :value="landingTemplate">
                    <input type="hidden" name="theme_color" :value="themeColor">

                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-2.5">Gaya Template</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                            @foreach($templateOptions as $tpl)
                                <button type="button"
                                        @click="landingTemplate = '{{ $tpl['key'] }}'"
                                        :class="landingTemplate === '{{ $tpl['key'] }}' ? 'border-rl-accent ring-2 ring-rl-accent bg-rl-surface' : 'border-rl-border bg-rl-surface-2 hover:border-rl-border-strong'"
                                        class="p-3 rounded-lg border text-left transition cursor-pointer">
                                    <div class="h-8 rounded border border-rl-border mb-2 flex items-center justify-between px-2.5 text-[10px] font-mono font-bold"
                                         style="background: {{ $tpl['bg'] }}; color: {{ $tpl['fg'] }};">
                                        <span>Aa / {{ strtoupper($tpl['key']) }}</span>
                                        <span x-show="landingTemplate === '{{ $tpl['key'] }}'">✓</span>
                                    </div>
                                    <div class="text-xs font-bold text-rl-text">{{ $tpl['label'] }}</div>
                                    <div class="text-[11px] text-rl-muted mt-0.5 leading-snug">{{ $tpl['desc'] }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-2.5">Warna Aksen Utama (Preset atau Custom Hex)</label>
                        <div class="flex flex-wrap items-center gap-2.5">
                            @foreach($colorOptions as $clr)
                                <button type="button"
                                        @click="themeColor = '{{ $clr['key'] }}'; customHex = '{{ $clr['hex'] }}'"
                                        :class="themeColor === '{{ $clr['key'] }}' ? 'border-rl-accent ring-2 ring-rl-accent bg-rl-surface text-rl-text' : 'border-rl-border bg-rl-surface-2 text-rl-secondary hover:text-rl-text'"
                                        class="inline-flex items-center gap-2 px-3 py-2 rounded-md border text-xs font-semibold transition cursor-pointer">
                                    <span class="w-3.5 h-3.5 rounded-full border border-black/20 shrink-0" style="background: {{ $clr['hex'] }};"></span>
                                    <span>{{ $clr['label'] }}</span>
                                </button>
                            @endforeach

                            <div class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-md border bg-rl-surface-2 transition"
                                 :class="themeColor.startsWith('#') ? 'border-rl-accent ring-2 ring-rl-accent' : 'border-rl-border'">
                                <input type="color"
                                       x-model="customHex"
                                       @input="themeColor = customHex"
                                       aria-label="Pilih warna custom"
                                       class="w-6 h-6 p-0 border-0 rounded cursor-pointer bg-transparent">
                                <input type="text"
                                       x-model="customHex"
                                       @input="if (/^#[0-9a-fA-F]{6}$/.test(customHex)) themeColor = customHex"
                                       maxlength="7"
                                       placeholder="#C7FF00"
                                       class="w-20 bg-transparent text-xs font-mono text-rl-text focus:outline-none uppercase">
                                <span class="text-[11px] font-semibold text-rl-muted">Custom</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PIC & Media --}}
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                    <h2 class="text-base font-bold text-rl-text font-display border-b border-rl-border pb-3">
                        Narahubung (PIC), Media &amp; Kanal Sosial
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Nama PIC *</label>
                            <input type="text" name="pic_name" value="{{ old('pic_name', $community?->pic_name ?? $user->name) }}" required
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Email PIC *</label>
                            <input type="email" name="pic_email" value="{{ old('pic_email', $community?->pic_email ?? $user->email) }}" required
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">No. WhatsApp PIC *</label>
                            <input type="text" name="pic_phone" value="{{ old('pic_phone', $community?->pic_phone ?? $user->phone) }}" required
                                   placeholder="081234567890"
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Logo Komunitas (Maks 2MB)</label>
                            <div class="mb-2 flex items-center gap-3 {{ $community?->logo_url ? '' : 'hidden' }}" id="logo-preview-wrap">
                                <img id="logo-preview-img" src="{{ $community?->logo_url ?? '' }}" alt="Logo saat ini" class="w-12 h-12 rounded-full object-cover border border-rl-border">
                                <span class="text-xs text-rl-muted">Logo aktif saat ini</span>
                            </div>
                            @if($isEdit)
                                <div id="dz-community-logo" class="dropzone rl-dropzone">
                                    <div class="dz-message">Drop atau klik untuk upload Logo baru</div>
                                </div>
                            @else
                                <input type="file" name="logo" accept="image/*"
                                       class="w-full text-xs text-rl-secondary file:mr-3 file:py-2 file:px-3 file:rounded-md file:border file:border-rl-border file:bg-rl-surface-2 file:text-rl-text file:font-semibold">
                            @endif
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Foto Cover Hero Landing Page (Maks 4MB)</label>
                            <div class="mb-2 {{ $community?->hero_image_url ? '' : 'hidden' }}" id="hero-preview-wrap">
                                <img id="hero-preview-img" src="{{ $community?->hero_image_url ?? '' }}" alt="Cover saat ini" class="h-16 w-32 rounded-md object-cover border border-rl-border">
                            </div>
                            @if($isEdit)
                                <div id="dz-community-hero" class="dropzone rl-dropzone">
                                    <div class="dz-message">Drop atau klik untuk upload Cover Hero baru</div>
                                </div>
                            @else
                                <input type="file" name="hero_image" accept="image/*"
                                       class="w-full text-xs text-rl-secondary file:mr-3 file:py-2 file:px-3 file:rounded-md file:border file:border-rl-border file:bg-rl-surface-2 file:text-rl-text file:font-semibold">
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Link Grup WhatsApp</label>
                            <input type="url" name="wa_group_link" value="{{ old('wa_group_link', $community?->wa_group_link) }}"
                                   placeholder="https://chat.whatsapp.com/..."
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Link Instagram</label>
                            <input type="url" name="instagram_link" value="{{ old('instagram_link', $community?->instagram_link) }}"
                                   placeholder="https://instagram.com/..."
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Link TikTok</label>
                            <input type="url" name="tiktok_link" value="{{ old('tiktok_link', $community?->tiktok_link) }}"
                                   placeholder="https://tiktok.com/@..."
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                    </div>

                    {{-- Connect Strava Club & OAuth --}}
                    <div class="mt-3 p-4 rounded-lg bg-rl-surface-2 border border-rl-border flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex-1 space-y-2">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-rl-text">Integrasi Strava Club</span>
                                @if($user->strava_id)
                                    <span class="px-2 py-0.5 rounded bg-rl-accent text-rl-accent-fg text-[11px] font-bold">Strava Akun Terhubung</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-rl-surface border border-rl-border text-rl-muted text-[11px] font-semibold">Belum Connect Strava</span>
                                @endif
                            </div>
                            <input type="url" name="strava_club_url" value="{{ old('strava_club_url', $community?->strava_club_url) }}"
                                   placeholder="https://www.strava.com/clubs/nama-atau-id-club"
                                   class="w-full h-9 px-3 rounded-md bg-rl-surface border border-rl-border text-xs text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div class="shrink-0">
                            @if(!$user->strava_id)
                                <a href="{{ route('runner.strava.connect') }}"
                                   class="inline-flex items-center px-4 py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg text-xs font-bold transition-colors">
                                    Hubungkan Strava
                                </a>
                            @else
                                <span class="text-xs font-mono text-rl-muted">ID: {{ $user->strava_id }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Weekly Static Agenda --}}
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="text-base font-bold text-rl-text font-display">Agenda Rutin Mingguan (Profil)</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Ringkasan jadwal rutin yang tampil tetap di landing page komunitas.</p>
                        </div>
                        <button type="button" @click="schedules.push({day: '', time: '', activity: '', location: ''})"
                                class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition cursor-pointer">
                            + Tambah Baris
                        </button>
                    </div>

                    <div class="space-y-3" x-show="schedules.length > 0">
                        <template x-for="(row, idx) in schedules" :key="idx">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 p-3 rounded-md bg-rl-surface-2 border border-rl-border items-center">
                                <input type="text" :name="`schedules[${idx}][day]`" x-model="row.day" placeholder="Hari (mis. Selasa)"
                                       class="sm:col-span-2 h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                <input type="text" :name="`schedules[${idx}][time]`" x-model="row.time" placeholder="Jam (05:30 WIB)"
                                       class="sm:col-span-2 h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs font-mono text-rl-text">
                                <input type="text" :name="`schedules[${idx}][activity]`" x-model="row.activity" placeholder="Jenis Sesi (Easy Run 5K)"
                                       class="sm:col-span-4 h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                <input type="text" :name="`schedules[${idx}][location]`" x-model="row.location" placeholder="Lokasi / Titik Kumpul"
                                       class="sm:col-span-3 h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                <button type="button" @click="schedules.splice(idx, 1)"
                                        class="sm:col-span-1 h-9 px-2 rounded bg-red-500/10 border border-red-500/30 text-red-500 text-xs font-bold hover:bg-red-500/20 transition cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </template>
                    </div>
                    <p x-show="schedules.length === 0" class="text-xs text-rl-muted">Belum ada agenda rutin ditambahkan.</p>
                </div>

                {{-- Captains & FAQs --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Captains --}}
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2 border-b border-rl-border pb-3">
                            <h2 class="text-base font-bold text-rl-text font-display">Captain / Pengurus</h2>
                            <button type="button" @click="captains.push({name: '', role: 'Captain', image: ''})"
                                    class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition cursor-pointer">
                                + Tambah
                            </button>
                        </div>
                        <div class="space-y-3">
                            <template x-for="(cap, idx) in captains" :key="idx">
                                <div class="p-3 rounded-md bg-rl-surface-2 border border-rl-border space-y-2">
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" :name="`captains[${idx}][name]`" x-model="cap.name" placeholder="Nama Captain"
                                               class="h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                        <input type="text" :name="`captains[${idx}][role]`" x-model="cap.role" placeholder="Peran (Founder / Pacer)"
                                               class="h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                    </div>
                                    <input type="hidden" :name="`captains[${idx}][existing_image]`" :value="cap.image || ''">
                                    <div class="flex items-center justify-between gap-2">
                                        <input type="file" :name="`captains[${idx}][image]`" accept="image/*"
                                               class="text-[11px] text-rl-muted file:mr-2 file:py-1 file:px-2 file:rounded file:border file:border-rl-border file:bg-rl-surface file:text-rl-text">
                                        <button type="button" @click="captains.splice(idx, 1)" class="text-xs font-bold text-red-500 hover:underline cursor-pointer">Hapus</button>
                                    </div>
                                </div>
                            </template>
                            <p x-show="captains.length === 0" class="text-xs text-rl-muted">Opsional — tampilkan profil kapten atau pacer komunitas.</p>
                        </div>
                    </div>

                    {{-- FAQs --}}
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2 border-b border-rl-border pb-3">
                            <h2 class="text-base font-bold text-rl-text font-display">FAQ Komunitas</h2>
                            <button type="button" @click="faqs.push({question: '', answer: ''})"
                                    class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition cursor-pointer">
                                + Tambah
                            </button>
                        </div>
                        <div class="space-y-3">
                            <template x-for="(faq, idx) in faqs" :key="idx">
                                <div class="p-3 rounded-md bg-rl-surface-2 border border-rl-border space-y-2">
                                    <input type="text" :name="`faqs[${idx}][question]`" x-model="faq.question" placeholder="Pertanyaan (mis. Apakah pemula boleh ikut?)"
                                           class="w-full h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                    <textarea :name="`faqs[${idx}][answer]`" x-model="faq.answer" rows="2" placeholder="Jawaban singkat..."
                                              class="w-full p-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text"></textarea>
                                    <div class="text-right">
                                        <button type="button" @click="faqs.splice(idx, 1)" class="text-xs font-bold text-red-500 hover:underline cursor-pointer">Hapus</button>
                                    </div>
                                </div>
                            </template>
                            <p x-show="faqs.length === 0" class="text-xs text-rl-muted">Opsional — bantu pelari baru memahami aturan gabung komunitas.</p>
                        </div>
                    </div>
                </div>

                {{-- Papan Pengumuman & Partner/Sponsor --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Announcements --}}
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2 border-b border-rl-border pb-3">
                            <div>
                                <h2 class="text-base font-bold text-rl-text font-display">Papan Pengumuman</h2>
                                <p class="text-[11px] text-rl-muted">Tampil di bawah Hero halaman komunitas.</p>
                            </div>
                            <button type="button" @click="announcements.push({title: '', body: '', level: 'info', date: '', active: true})"
                                    class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition cursor-pointer shrink-0">
                                + Tambah
                            </button>
                        </div>
                        <div class="space-y-3">
                            <template x-for="(ann, idx) in announcements" :key="idx">
                                <div class="p-3 rounded-md bg-rl-surface-2 border border-rl-border space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <input type="text" :name="`announcements[${idx}][title]`" x-model="ann.title" placeholder="Judul pengumuman"
                                               class="sm:col-span-2 h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                        <select :name="`announcements[${idx}][level]`" x-model="ann.level"
                                                class="h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                            <option value="info">Info</option>
                                            <option value="event">Event / Race</option>
                                            <option value="urgent">Penting</option>
                                        </select>
                                    </div>
                                    <textarea :name="`announcements[${idx}][body]`" x-model="ann.body" rows="2" placeholder="Isi pengumuman singkat..."
                                              class="w-full p-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text"></textarea>
                                    <div class="flex items-center justify-between gap-2">
                                        <input type="text" :name="`announcements[${idx}][date]`" x-model="ann.date" placeholder="Tanggal / Berlaku s.d. (opsional)"
                                               class="h-8 px-2.5 rounded bg-rl-surface border border-rl-border text-[11px] text-rl-text w-48">
                                        <input type="hidden" :name="`announcements[${idx}][active]`" value="1">
                                        <button type="button" @click="announcements.splice(idx, 1)" class="text-xs font-bold text-red-500 hover:underline cursor-pointer">Hapus</button>
                                    </div>
                                </div>
                            </template>
                            <p x-show="announcements.length === 0" class="text-xs text-rl-muted">Belum ada pengumuman aktif.</p>
                        </div>
                    </div>

                    {{-- Sponsors / Partners --}}
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2 border-b border-rl-border pb-3">
                            <div>
                                <h2 class="text-base font-bold text-rl-text font-display">Partner &amp; Sponsor</h2>
                                <p class="text-[11px] text-rl-muted">Logo otomatis dikonversi ke WebP.</p>
                            </div>
                            <button type="button" @click="sponsors.push({name: '', tier: 'Partner', benefit: '', url: '', logo: ''})"
                                    class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition cursor-pointer shrink-0">
                                + Tambah
                            </button>
                        </div>
                        <div class="space-y-3">
                            <template x-for="(sp, idx) in sponsors" :key="idx">
                                <div class="p-3 rounded-md bg-rl-surface-2 border border-rl-border space-y-2">
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" :name="`sponsors[${idx}][name]`" x-model="sp.name" placeholder="Nama Brand / Kafe / Sponsor"
                                               class="h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                        <input type="text" :name="`sponsors[${idx}][tier]`" x-model="sp.tier" placeholder="Tier (Utama / Partner / Venue)"
                                               class="h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <input type="text" :name="`sponsors[${idx}][benefit]`" x-model="sp.benefit" placeholder="Benefit member (mis. Diskon 15%)"
                                               class="h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                        <input type="url" :name="`sponsors[${idx}][url]`" x-model="sp.url" placeholder="https://website-partner.com"
                                               class="h-9 px-2.5 rounded bg-rl-surface border border-rl-border text-xs text-rl-text">
                                    </div>
                                    <input type="hidden" :name="`sponsors[${idx}][existing_logo]`" :value="sp.logo || ''">
                                    <div class="flex items-center justify-between gap-2">
                                        <input type="file" :name="`sponsors[${idx}][logo]`" accept="image/*"
                                               class="text-[11px] text-rl-muted file:mr-2 file:py-1 file:px-2 file:rounded file:border file:border-rl-border file:bg-rl-surface file:text-rl-text">
                                        <button type="button" @click="sponsors.splice(idx, 1)" class="text-xs font-bold text-red-500 hover:underline cursor-pointer">Hapus</button>
                                    </div>
                                </div>
                            </template>
                            <p x-show="sponsors.length === 0" class="text-xs text-rl-muted">Opsional — tampilkan sponsor atau kafe partner titik kumpul.</p>
                        </div>
                    </div>
                </div>

                {{-- Rekrutmen Anggota & Etalase Merchandise Marketplace --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Recruitment Settings --}}
                    <div id="recruitment-settings" class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                        <div class="border-b border-rl-border pb-3">
                            <h2 class="text-base font-bold text-rl-text font-display">Pendaftaran Anggota Baru</h2>
                            <p class="text-[11px] text-rl-muted">Atur tombol &ldquo;Gabung Komunitas&rdquo; di halaman publik.</p>
                        </div>
                        <div class="space-y-3">
                            <label class="flex items-start gap-3 p-3 rounded-md bg-rl-surface-2 border border-rl-border cursor-pointer">
                                <input type="hidden" name="allow_public_join" value="0">
                                <input type="checkbox" name="allow_public_join" value="1"
                                       {{ old('allow_public_join', $community?->allow_public_join ?? true) ? 'checked' : '' }}
                                       class="mt-0.5 rounded border-rl-border">
                                <div>
                                    <div class="text-xs font-bold text-rl-text">Buka Pendaftaran Publik</div>
                                    <div class="text-[11px] text-rl-muted">Pelari bisa mengajukan bergabung langsung dari halaman komunitas.</div>
                                </div>
                            </label>
                            <label class="flex items-start gap-3 p-3 rounded-md bg-rl-surface-2 border border-rl-border cursor-pointer">
                                <input type="hidden" name="auto_approve_join" value="0">
                                <input type="checkbox" name="auto_approve_join" value="1"
                                       {{ old('auto_approve_join', $community?->auto_approve_join ?? false) ? 'checked' : '' }}
                                       class="mt-0.5 rounded border-rl-border">
                                <div>
                                    <div class="text-xs font-bold text-rl-text">Terima Otomatis (Tanpa Approval Manual)</div>
                                    <div class="text-[11px] text-rl-muted">Jika dimatikan, pendaftar masuk status Menunggu Persetujuan di tab Anggota.</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Linked Marketplace Merchandise --}}
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                        <div class="flex items-center justify-between gap-2 border-b border-rl-border pb-3">
                            <div>
                                <h2 class="text-base font-bold text-rl-text font-display">Etalase Merchandise (Marketplace)</h2>
                                <p class="text-[11px] text-rl-muted">Pembayaran terhubung penuh ke Dompet RuangLari.</p>
                            </div>
                            <a href="{{ Route::has('marketplace.seller.products.create') ? route('marketplace.seller.products.create') : url('/marketplace/seller/products/create') }}"
                               target="_blank"
                               class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition shrink-0">
                                + Produk Baru
                            </a>
                        </div>

                        @if($isEdit && isset($sellerProducts) && $sellerProducts->isNotEmpty())
                            <div class="space-y-2 max-h-56 overflow-y-auto pr-1">
                                @foreach($sellerProducts as $prod)
                                    @php
                                        $prodImg = $prod->primaryImage?->image_path
                                            ? asset('storage/' . ltrim($prod->primaryImage->image_path, '/'))
                                            : asset('images/logo-ruanglari.png');
                                    @endphp
                                    <label class="flex items-center gap-3 p-2.5 rounded-md bg-rl-surface-2 border border-rl-border cursor-pointer hover:border-rl-accent transition">
                                        <input type="checkbox" name="merchandise_product_ids[]" value="{{ $prod->id }}"
                                               {{ in_array((int) $prod->id, $selectedMerchIds, true) ? 'checked' : '' }}
                                               class="rounded border-rl-border shrink-0">
                                        <img src="{{ $prodImg }}" alt="{{ $prod->title }}" class="w-10 h-10 rounded object-cover border border-rl-border shrink-0">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-xs font-bold text-rl-text truncate">{{ $prod->title }}</div>
                                            <div class="text-[11px] text-rl-muted">
                                                Rp {{ number_format((float) $prod->price, 0, ',', '.') }} · Stok {{ (int) $prod->stock }}
                                                @if(!$prod->is_active || $prod->is_sold)
                                                    <span class="text-amber-400">· Nonaktif/Terjual</span>
                                                @endif
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <div class="p-4 rounded-md bg-rl-surface-2 border border-dashed border-rl-border text-xs text-rl-muted">
                                Belum ada produk di Seller Center Marketplace Anda. Klik <strong>+ Produk Baru</strong> untuk menambahkan jersey, singlet, atau merchandise komunitas agar bisa ditautkan ke sini.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('runner.communities.index') }}"
                       class="px-4 py-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-secondary hover:text-rl-text transition">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-6 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg text-xs sm:text-sm font-bold hover:opacity-90 transition cursor-pointer">
                        {{ $isEdit ? 'Simpan Perubahan Landing Page' : 'Daftarkan Komunitas' }}
                    </button>
                </div>
            </form>

            @if($isEdit)
                <div id="subdomain-settings" class="mt-6 rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <h2 class="text-base font-bold text-rl-text font-display">Subdomain Komunitas (Opsional)</h2>
                            <p class="text-xs text-rl-muted mt-0.5">Ajukan alamat pendek resmi <span class="font-mono text-rl-text">namakomunitas.ruanglari.com</span> agar mudah dibagikan. Memerlukan persetujuan admin RuangLari.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded text-xs font-mono border {{ $community->subdomainBadgeClass() }}">
                            {{ $community->subdomainStatusLabel() }}
                        </span>
                    </div>

                    @if($community->custom_subdomain)
                        <div class="rounded-md bg-rl-surface-2 border border-rl-border px-4 py-3 text-xs space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-rl-muted">Subdomain saat ini:</span>
                                @if($community->hasApprovedSubdomain())
                                    <a href="https://{{ $community->custom_subdomain }}.ruanglari.com" target="_blank" rel="noopener"
                                       class="font-mono font-bold text-rl-accent hover:underline">
                                        https://{{ $community->custom_subdomain }}.ruanglari.com
                                    </a>
                                @else
                                    <span class="font-mono font-bold text-rl-text">{{ $community->custom_subdomain }}.ruanglari.com</span>
                                @endif
                            </div>
                            @if($community->subdomain_requested_at)
                                <div class="text-rl-muted">Diajukan: {{ $community->subdomain_requested_at->format('d M Y H:i') }}</div>
                            @endif
                            @if($community->subdomain_note)
                                <div class="text-amber-500">Catatan admin: {{ $community->subdomain_note }}</div>
                            @endif
                        </div>
                    @endif

                    <form method="POST" action="{{ route('runner.communities.subdomain.request', $community->id) }}" class="flex flex-col sm:flex-row gap-3">
                        @csrf
                        <div class="flex items-center flex-1 rounded-md bg-rl-surface-2 border border-rl-border overflow-hidden focus-within:border-rl-accent">
                            <input type="text" name="custom_subdomain"
                                   value="{{ old('custom_subdomain', $community->custom_subdomain ?: \Illuminate\Support\Str::limit($community->slug, 30, '')) }}"
                                   minlength="3" maxlength="30" required placeholder="nama-komunitas"
                                   class="flex-1 bg-transparent px-3 py-2 text-sm font-mono text-rl-text focus:outline-none">
                            <span class="px-3 text-xs font-mono text-rl-muted bg-rl-surface border-l border-rl-border h-full flex items-center">.ruanglari.com</span>
                        </div>
                        <button type="submit"
                                class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition cursor-pointer shrink-0">
                            {{ $community->subdomain_status === 'pending' ? 'Ubah Pengajuan' : 'Ajukan Subdomain' }}
                        </button>
                    </form>

                    @error('custom_subdomain')
                        <p class="text-xs text-red-500">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-rl-muted">
                        <span>Hanya huruf kecil, angka, dan tanda strip (-), 3–30 karakter. Halaman <span class="font-mono">/komunitas/{{ $community->slug }}</span> tetap aktif meski subdomain belum/tidak digunakan.</span>
                        @if($community->custom_subdomain)
                            <form method="POST" action="{{ route('runner.communities.subdomain.cancel', $community->id) }}"
                                  onsubmit="return confirm('Lepas atau batalkan subdomain komunitas ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-md border border-rose-500/40 text-rose-500 hover:bg-rose-500/10 text-xs font-semibold cursor-pointer">
                                    {{ $community->subdomain_status === 'pending' ? 'Batalkan Pengajuan' : 'Lepas Subdomain' }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- TAB 3: ANGGOTA & GALERI KOMUNITAS --}}
        @if($isEdit)
        <div x-show="tab === 'members'" x-cloak class="space-y-6">

            {{-- Galeri Komunitas (Dropzone Multi-Upload) --}}
            <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                <div class="border-b border-rl-border pb-3">
                    <h2 class="text-base font-bold text-rl-text font-display">Galeri Foto Komunitas</h2>
                    <p class="text-xs text-rl-muted mt-0.5">Upload momen lari bersama untuk ditampilkan pada section Gallery di landing page.</p>
                </div>

                <div id="dz-community-gallery" class="dropzone rl-dropzone">
                    <div class="dz-message">Drop beberapa foto atau klik untuk upload ke Galeri (maks 5MB/foto)</div>
                </div>

                <div id="community-gallery-grid" class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-3 pt-2">
                    @foreach(($community->gallery ?? []) as $imgPath)
                        <div class="relative group rounded-lg overflow-hidden border border-rl-border bg-rl-surface-2 aspect-square gallery-item" data-path="{{ $imgPath }}">
                            <img src="{{ asset('storage/' . $imgPath) }}" alt="Galeri {{ $community->name }}" class="w-full h-full object-cover">
                            <button type="button"
                                    onclick="deleteGalleryItem(this, '{{ $imgPath }}')"
                                    class="absolute top-2 right-2 px-2 py-1 rounded bg-red-600 text-white text-[11px] font-bold opacity-90 hover:opacity-100 transition cursor-pointer">
                                Hapus
                            </button>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Tambah Anggota Komunitas --}}
            <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                <div class="border-b border-rl-border pb-3">
                    <h2 class="text-base font-bold text-rl-text font-display">Tambah Anggota &amp; Card Profiling</h2>
                    <p class="text-xs text-rl-muted mt-0.5">Cari langsung dari akun runner RuangLari atau tambahkan anggota secara manual.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Cari Runner RuangLari --}}
                    <div class="p-4 rounded-lg bg-rl-surface-2 border border-rl-border space-y-3">
                        <h3 class="text-sm font-bold text-rl-text">1. Tambah dari User Runner RuangLari</h3>
                        <div>
                            <label for="runner-search-input" class="block text-xs font-semibold text-rl-secondary mb-1.5">Cari Nama / Username / Email</label>
                            <input id="runner-search-input" type="text" autocomplete="off"
                                   placeholder="Ketik minimal 2 huruf..."
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div id="runner-search-results" class="space-y-2 max-h-56 overflow-y-auto"></div>

                        <div id="selected-runner-box" class="hidden p-3 rounded-md bg-rl-surface border border-rl-accent space-y-3">
                            <div class="flex items-center gap-3">
                                <img id="selected-runner-avatar" src="" alt="" class="w-10 h-10 rounded-full object-cover border border-rl-border">
                                <div class="min-w-0 flex-1">
                                    <div id="selected-runner-name" class="text-sm font-bold text-rl-text truncate"></div>
                                    <div id="selected-runner-meta" class="text-xs text-rl-muted truncate"></div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <input id="linked-member-role" type="text" value="Member" placeholder="Peran (Captain / Pacer / Member)"
                                       class="h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text">
                                <input id="linked-member-bio" type="text" placeholder="Catatan singkat / PB (opsional)"
                                       class="h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text">
                            </div>
                            <button type="button" id="btn-add-linked-member"
                                    class="w-full py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg text-xs font-bold transition cursor-pointer">
                                + Tambahkan ke Anggota Komunitas
                            </button>
                        </div>
                    </div>

                    {{-- Tambah Manual --}}
                    <form id="manual-member-form" class="p-4 rounded-lg bg-rl-surface-2 border border-rl-border space-y-3" enctype="multipart/form-data">
                        <h3 class="text-sm font-bold text-rl-text">2. Tambah Anggota Manual</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1">Nama Lengkap *</label>
                                <input type="text" name="name" required placeholder="Nama anggota"
                                       class="w-full h-9 px-3 rounded-md bg-rl-surface border border-rl-border text-xs text-rl-text">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1">Peran / Posisi</label>
                                <input type="text" name="role_title" value="Member" placeholder="Captain / Pacer / Member"
                                       class="w-full h-9 px-3 rounded-md bg-rl-surface border border-rl-border text-xs text-rl-text">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1">Bio Singkat</label>
                                <input type="text" name="bio" placeholder="Pace 5:30 • Half Marathoner"
                                       class="w-full h-9 px-3 rounded-md bg-rl-surface border border-rl-border text-xs text-rl-text">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1">Foto Profil (Opsional)</label>
                                <input type="file" name="photo" accept="image/*"
                                       class="w-full text-[11px] text-rl-muted file:mr-2 file:py-1.5 file:px-2.5 file:rounded file:border file:border-rl-border file:bg-rl-surface file:text-rl-text">
                            </div>
                        </div>
                        <button type="submit"
                                class="w-full py-2 rounded-md bg-rl-surface hover:bg-rl-surface-hover border border-rl-border text-rl-text text-xs font-bold transition cursor-pointer">
                            + Simpan Anggota Manual
                        </button>
                    </form>
                </div>

                {{-- Daftar Anggota Saat Ini --}}
                <div class="pt-4 border-t border-rl-border">
                    <div class="mb-3 p-3 rounded-md bg-rl-surface-2 border border-rl-border flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="text-xs text-rl-secondary">
                            Pendaftaran Publik: <strong class="text-rl-text">{{ $community->allow_public_join ? 'Terbuka' : 'Ditutup' }}</strong>
                            &middot; Persetujuan: <strong class="text-rl-text">{{ $community->auto_approve_join ? 'Otomatis' : 'Manual' }}</strong>
                        </div>
                        <button type="button" @click="tab = 'profile'; $nextTick(() => document.getElementById('recruitment-settings')?.scrollIntoView({behavior: 'smooth'}))"
                                class="text-xs font-bold text-rl-accent hover:underline cursor-pointer shrink-0">
                            Ubah Pengaturan Pendaftaran &rarr;
                        </button>
                    </div>
                    <h3 class="text-sm font-bold text-rl-text mb-3">Daftar Anggota Terdaftar (<span id="members-total-count">{{ ($members ?? collect())->count() }}</span>)</h3>
                    <div id="community-members-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        @forelse(($members ?? collect()) as $member)
                            <div class="p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex items-center gap-3 member-card" id="member-card-{{ $member->id }}">
                                <img src="{{ $member->photo_url }}" alt="{{ $member->name }}" class="w-12 h-12 rounded-full object-cover border border-rl-border shrink-0">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <div class="text-sm font-bold text-rl-text truncate">{{ $member->name }}</div>
                                        @if(($member->status ?? 'approved') === 'pending')
                                            <span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-400 text-[10px] font-bold uppercase shrink-0">Pending</span>
                                        @elseif(($member->status ?? 'approved') === 'rejected')
                                            <span class="px-1.5 py-0.5 rounded bg-red-500/15 text-red-400 text-[10px] font-bold uppercase shrink-0">Ditolak</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-rl-muted truncate">{{ $member->role_title ?: 'Member' }}{{ $member->user?->city?->name ? ' · ' . $member->user->city->name : '' }}{{ $member->pace_note ? ' · Pace ' . $member->pace_note : '' }}</div>
                                    @if($member->bio)
                                        <div class="text-[11px] text-rl-secondary truncate mt-0.5">{{ $member->bio }}</div>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    @if(($member->status ?? 'approved') === 'pending')
                                        <form method="POST" action="{{ route('runner.communities.members.approve', [$community, $member]) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition cursor-pointer">Terima</button>
                                        </form>
                                        <form method="POST" action="{{ route('runner.communities.members.reject', [$community, $member]) }}">
                                            @csrf
                                            <button type="submit" class="px-2 py-1 rounded bg-rl-surface border border-rl-border text-rl-muted text-xs font-semibold hover:text-red-400 transition cursor-pointer">Tolak</button>
                                        </form>
                                    @else
                                        <button type="button"
                                                onclick="deleteCommunityMember('{{ route('runner.communities.members.destroy', [$community, $member]) }}', {{ $member->id }})"
                                                class="px-2.5 py-1 rounded bg-red-500/10 border border-red-500/30 text-red-500 text-xs font-semibold hover:bg-red-500/20 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p id="members-empty-state" class="text-xs text-rl-muted col-span-full">Belum ada anggota terdaftar.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- TAB 2: RUNCONNECT DAILY / WEEKLY SCHEDULES --}}
        @if($isEdit)
        <div x-show="tab === 'schedules'" x-cloak class="space-y-6">

            {{-- Create Schedule Form --}}
            <form method="POST" action="{{ route('runner.communities.schedules.store', $community) }}" enctype="multipart/form-data"
                  class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                @csrf
                <div class="border-b border-rl-border pb-3">
                    <h2 class="text-base sm:text-lg font-bold text-rl-text font-display">
                        Buat Jadwal Lari Komunitas (Terintegrasi Run Connect)
                    </h2>
                    <p class="text-xs text-rl-muted mt-0.5">
                        Jadwal yang dibuat di sini otomatis tampil di landing page <span class="font-mono text-rl-accent">/komunitas/{{ $community->slug }}</span> sekaligus di peta &amp; feed <span class="font-mono text-rl-text">/cari-teman-lari</span>.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Judul Sesi Lari *</label>
                        <input type="text" name="title" value="{{ old('title') }}" required maxlength="100"
                               placeholder="Contoh: Tuesday Easy Run 5K — {{ $community->name }}"
                               class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Tipe Sesi *</label>
                        <select name="type" required
                                class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                            @foreach(['Community Run', 'Casual Run', 'Long Run', 'Speed Session', 'Recovery Run', 'Race Prep'] as $typeOption)
                                <option value="{{ $typeOption }}" {{ old('type', 'Community Run') === $typeOption ? 'selected' : '' }}>{{ $typeOption }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Jarak (km) *</label>
                        <input type="number" name="run_distance_km" step="0.5" min="0.5" max="100" value="{{ old('run_distance_km', 5) }}" required
                               class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Pace Min (mm:ss)</label>
                        <input type="text" name="pace_min" value="{{ old('pace_min', '6:00') }}" placeholder="6:00"
                               class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Pace Max (mm:ss)</label>
                        <input type="text" name="pace_max" value="{{ old('pace_max', '7:30') }}" placeholder="7:30"
                               class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Kuota Peserta *</label>
                        <input type="number" name="quota" min="2" max="200" value="{{ old('quota', 30) }}" required
                               class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Biaya Sesi / Entry Fee (Rp) &mdash; Opsional</label>
                    <input type="number" name="entry_fee" min="0" max="5000000" step="1000" value="{{ old('entry_fee', 0) }}"
                           class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                    <p class="text-[11px] text-rl-muted mt-1">Isi <strong>0</strong> jika gratis. Jika berbayar, peserta membayar lewat Dompet RuangLari dan biaya platform <strong>10% (maks. Rp10.000/peserta)</strong> dipotong otomatis.</p>
                </div>

                {{-- Recurrence Block (Once / Daily / Weekly) --}}
                <div class="p-4 rounded-lg bg-rl-surface-2 border border-rl-border space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Pola Jadwal *</label>
                            <select name="recurrence_type" x-model="recurrenceType"
                                    class="w-full h-10 px-3 rounded-md bg-rl-surface border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                                <option value="none">Sekali Jalan (1 Sesi)</option>
                                <option value="daily">Rutin Harian</option>
                                <option value="weekly">Rutin Mingguan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Tanggal Mulai *</label>
                            <input type="date" name="start_date" value="{{ old('start_date', now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}" required
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface border border-rl-border text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Jam Start (WIB) *</label>
                            <input type="time" name="start_time" value="{{ old('start_time', '05:30') }}" required
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface border border-rl-border text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                    </div>

                    <div x-show="recurrenceType === 'daily'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-rl-border">
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Jumlah Hari Berturut-turut (1–14 hari)</label>
                            <input type="number" name="recurrence_count" min="1" max="14" value="{{ old('recurrence_count', 7) }}"
                                   :disabled="recurrenceType !== 'daily'"
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface border border-rl-border text-sm font-mono text-rl-text">
                        </div>
                        <p class="text-xs text-rl-muted self-end pb-2">
                            Sistem akan otomatis membuat sesi Run Connect setiap hari selama jumlah hari yang dipilih.
                        </p>
                    </div>

                    <div x-show="recurrenceType === 'weekly'" class="space-y-3 pt-2 border-t border-rl-border">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Durasi Pengulangan (1–8 minggu ke depan)</label>
                                <input type="number" name="recurrence_count" min="1" max="8" value="{{ old('recurrence_count', 4) }}"
                                       :disabled="recurrenceType !== 'weekly'"
                                       class="w-full h-10 px-3 rounded-md bg-rl-surface border border-rl-border text-sm font-mono text-rl-text">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Pilih Hari Lari Mingguan</label>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach([1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 0 => 'Min'] as $dayNum => $dayLabel)
                                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded bg-rl-surface border border-rl-border text-xs font-semibold text-rl-text cursor-pointer">
                                            <input type="checkbox" name="recurrence_days[]" value="{{ $dayNum }}"
                                                   {{ in_array($dayNum, old('recurrence_days', [])) ? 'checked' : '' }}>
                                            <span>{{ $dayLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="text-[11px] text-rl-muted mt-1">Kosongkan untuk mengulang di hari yang sama dengan Tanggal Mulai.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Location & Interactive OSM Map Picker --}}
                <div class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                        <div class="sm:col-span-6">
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Nama Titik Kumpul *</label>
                            <input id="schedule-location-name" type="text" name="start_location_name"
                                   value="{{ old('start_location_name', $community->home_base) }}" required maxlength="150"
                                   placeholder="Contoh: Gate Utama Lapangan Rampal"
                                   class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Latitude *</label>
                            <input id="schedule-lat" type="number" step="any" name="start_latitude" value="{{ $defaultLat }}" required
                                   class="w-full h-10 px-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-mono text-rl-text">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Longitude *</label>
                            <input id="schedule-lng" type="number" step="any" name="start_longitude" value="{{ $defaultLng }}" required
                                   class="w-full h-10 px-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-mono text-rl-text">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="button" onclick="searchScheduleMapLocation()"
                                    class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition cursor-pointer">
                                Cari Peta
                            </button>
                        </div>
                    </div>
                    <div id="community-schedule-map" class="border border-rl-border"></div>
                    <p class="text-[11px] text-rl-muted">Klik atau geser pin di peta OpenStreetMap untuk menentukan titik kumpul akurat bagi peta Run Connect.</p>
                </div>

                {{-- Description, Visibility & Flags --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Deskripsi Sesi</label>
                        <textarea name="description" rows="2" maxlength="500"
                                  placeholder="Briefing rute, pacer yang bertugas, dresscode, atau info parkir..."
                                  class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text focus:outline-none focus:border-rl-accent">{{ old('description') }}</textarea>
                    </div>
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Visibilitas *</label>
                                <select name="visibility" class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text">
                                    <option value="public" selected>Publik (Semua Pelari)</option>
                                    <option value="community">Khusus Komunitas</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Upload GPX (Opsional)</label>
                                <input type="file" name="gpx_file" accept=".gpx,application/gpx+xml,text/xml"
                                       class="w-full text-[11px] text-rl-muted file:mr-2 file:py-1.5 file:px-2.5 file:rounded file:border file:border-rl-border file:bg-rl-surface-2 file:text-rl-text">
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-4 pt-1">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-rl-text cursor-pointer">
                                <input type="checkbox" name="is_beginner_friendly" value="1" {{ old('is_beginner_friendly', true) ? 'checked' : '' }}>
                                <span>Ramah Pemula</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-rl-text cursor-pointer">
                                <input type="checkbox" name="is_women_friendly" value="1" {{ old('is_women_friendly') ? 'checked' : '' }}>
                                <span>Ramah Wanita</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-3 border-t border-rl-border">
                    <button type="submit"
                            class="px-6 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg text-xs sm:text-sm font-bold hover:opacity-90 transition cursor-pointer">
                        Publikasikan Jadwal ke Run Connect
                    </button>
                </div>
            </form>

            {{-- Active Upcoming RunConnect Threads --}}
            <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-3 border-b border-rl-border pb-3">
                    <div>
                        <h3 class="text-base font-bold text-rl-text font-display">Jadwal Aktif di Run Connect ({{ $upcomingRuns->count() }})</h3>
                        <p class="text-xs text-rl-muted mt-0.5">Sesi yang akan datang dan tampil di halaman komunitas serta Run Connect.</p>
                    </div>
                </div>

                @if($upcomingRuns->isEmpty())
                    <p class="text-xs text-rl-muted py-4 text-center">Belum ada jadwal lari Run Connect aktif. Buat jadwal pertama Anda di formulir atas.</p>
                @else
                    <div class="divide-y divide-rl-border">
                        @foreach($upcomingRuns as $run)
                            <div class="py-3.5 space-y-3" x-data="{ showCheckin: false }">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center flex-wrap gap-2">
                                            <span class="text-xs font-mono font-bold text-rl-accent">
                                                {{ \Carbon\Carbon::parse($run->start_date)->translatedFormat('D, d M Y') }} &middot; {{ substr((string) $run->start_time, 0, 5) }}
                                            </span>
                                            <span class="px-1.5 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono text-rl-secondary">{{ $run->type }}</span>
                                            @if((int) ($run->entry_fee ?? 0) > 0)
                                                <span class="px-1.5 py-0.5 rounded bg-rl-accent text-rl-accent-fg text-[10px] font-mono font-bold">
                                                    Rp {{ number_format((int) $run->entry_fee, 0, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="px-1.5 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono text-rl-muted">Gratis</span>
                                            @endif
                                            @if($run->is_recurring)
                                                <span class="px-1.5 py-0.5 rounded bg-rl-surface-2 text-[10px] font-mono text-rl-accent">
                                                    {{ $run->recurrence_type === 'daily' ? 'Harian' : 'Mingguan' }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-sm font-bold text-rl-text mt-1">{{ $run->title }}</div>
                                        <div class="text-xs text-rl-muted mt-0.5">
                                            {{ $run->start_location_name }} &middot; {{ rtrim(rtrim(number_format((float) $run->run_distance_km, 1), '0'), '.') }} km &middot; Peserta: <strong class="text-rl-text font-mono">{{ $run->joined_count }}/{{ $run->quota }}</strong>
                                        </div>
                                    </div>
                                    <div class="flex items-center flex-wrap gap-2 shrink-0">
                                        <button type="button" @click="showCheckin = !showCheckin"
                                                class="px-3 py-1.5 rounded bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition cursor-pointer">
                                            Check-In ({{ $run->participants->where('status', 'joined')->count() }})
                                        </button>
                                        <a href="{{ route('run-connect.index', ['thread' => $run->id . '-' . \Illuminate\Support\Str::slug($run->title)]) }}"
                                           target="_blank"
                                           class="px-3 py-1.5 rounded bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                            Buka RunConnect
                                        </a>
                                        <form method="POST" action="{{ route('runner.communities.schedules.destroy', [$community, $run]) }}"
                                              onsubmit="return confirm('Hapus sesi jadwal lari ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded bg-red-500/10 border border-red-500/30 text-red-500 text-xs font-bold hover:bg-red-500/20 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                {{-- Inline Participant Check-In Panel --}}
                                <div x-show="showCheckin" x-cloak class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border space-y-2">
                                    <div class="text-xs font-bold text-rl-text">Daftar Peserta &amp; Check-In Hari-H</div>
                                    @if($run->participants->isEmpty())
                                        <p class="text-xs text-rl-muted">Belum ada peserta yang bergabung.</p>
                                    @else
                                        <div class="divide-y divide-rl-border">
                                            @foreach($run->participants as $part)
                                                <div class="py-2 flex items-center justify-between gap-2">
                                                    <div class="flex items-center gap-2.5 min-w-0">
                                                        <img src="{{ $part->user?->avatar_url ?? asset('images/profile/17.jpg') }}" alt="{{ $part->user?->name ?? 'Runner' }}" class="w-7 h-7 rounded-full object-cover border border-rl-border shrink-0">
                                                        <div class="min-w-0">
                                                            <div class="text-xs font-bold text-rl-text truncate">{{ $part->user?->name ?? 'Runner' }}</div>
                                                            <div class="text-[10px] font-mono text-rl-muted">
                                                                {{ strtoupper($part->status) }}
                                                                @if($part->payment_status === 'paid')
                                                                    &middot; Lunas Rp {{ number_format((int) $part->paid_amount, 0, ',', '.') }}
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="button"
                                                            onclick="toggleRunParticipantCheckin({{ $run->id }}, {{ $part->id }}, this)"
                                                            class="px-2.5 py-1 rounded text-[11px] font-bold transition cursor-pointer shrink-0 {{ $part->checked_in_at ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface border border-rl-border text-rl-text hover:border-rl-accent' }}">
                                                        {{ $part->checked_in_at ? 'Hadir ' . $part->checked_in_at->format('H:i') : 'Check-In' }}
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        @endif

    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.tiny.cloud/1/jmsd06m7clya0xqmr43culaqsx8b77z5djnmhavamejsiypc/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script src="https://unpkg.com/dropzone@5/dist/min/dropzone.min.js"></script>
<script>
    if (typeof Dropzone !== 'undefined') {
        Dropzone.autoDiscover = false;
    }

    document.addEventListener('DOMContentLoaded', function() {
        const isLightMode = document.documentElement.dataset.rlMode === 'light';
        if (typeof tinymce !== 'undefined' && document.getElementById('community-description-editor')) {
            tinymce.init({
                selector: '#community-description-editor',
                height: 260,
                menubar: false,
                skin: isLightMode ? 'oxide' : 'oxide-dark',
                content_css: isLightMode ? 'default' : 'dark',
                plugins: 'lists link autolink',
                toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link | removeformat',
                setup: function(editor) {
                    editor.on('change keyup', function() {
                        editor.save();
                    });
                }
            });
        }

        const profileForm = document.querySelector('form[action*="dashboard/komunitas"]');
        if (profileForm) {
            profileForm.addEventListener('submit', function() {
                if (typeof tinymce !== 'undefined') {
                    tinymce.triggerSave();
                }
            });
        }

        @if($isEdit)
        const csrfToken = '{{ csrf_token() }}';
        const uploadMediaUrl = '{{ route('runner.communities.media.upload', $community) }}';
        const deleteGalleryUrl = '{{ route('runner.communities.gallery.destroy', $community) }}';
        const searchRunnersUrl = '{{ route('runner.communities.runners.search', $community) }}';
        const storeMemberUrl = '{{ route('runner.communities.members.store', $community) }}';

        function createCommunityDropzone(selector, type, maxFiles, onSuccess) {
            const el = document.querySelector(selector);
            if (!el || typeof Dropzone === 'undefined') return;
            new Dropzone(el, {
                url: uploadMediaUrl,
                paramName: 'file',
                maxFilesize: 5,
                maxFiles: maxFiles,
                acceptedFiles: 'image/*',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                sending: function(file, xhr, formData) {
                    formData.append('type', type);
                },
                success: function(file, response) {
                    if (response && response.success) {
                        onSuccess(response);
                    }
                    setTimeout(() => this.removeFile(file), 900);
                }
            });
        }

        createCommunityDropzone('#dz-community-logo', 'logo', 1, function(res) {
            const wrap = document.getElementById('logo-preview-wrap');
            const img = document.getElementById('logo-preview-img');
            if (img) img.src = res.url;
            if (wrap) wrap.classList.remove('hidden');
        });

        createCommunityDropzone('#dz-community-hero', 'hero_image', 1, function(res) {
            const wrap = document.getElementById('hero-preview-wrap');
            const img = document.getElementById('hero-preview-img');
            if (img) img.src = res.url;
            if (wrap) wrap.classList.remove('hidden');
        });

        createCommunityDropzone('#dz-community-gallery', 'gallery', 10, function(res) {
            const grid = document.getElementById('community-gallery-grid');
            if (!grid) return;
            const div = document.createElement('div');
            div.className = 'relative group rounded-lg overflow-hidden border border-rl-border bg-rl-surface-2 aspect-square gallery-item';
            div.dataset.path = res.path;
            div.innerHTML = `<img src="${res.url}" alt="Galeri" class="w-full h-full object-cover"><button type="button" onclick="deleteGalleryItem(this, '${res.path}')" class="absolute top-2 right-2 px-2 py-1 rounded bg-red-600 text-white text-[11px] font-bold opacity-90 hover:opacity-100 transition cursor-pointer">Hapus</button>`;
            grid.appendChild(div);
        });

        window.deleteGalleryItem = async function(btn, path) {
            const res = await fetch(deleteGalleryUrl, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ path }),
            });
            if (res.ok) {
                btn.closest('.gallery-item')?.remove();
            }
        };

        // Runner Search & Member Add
        const searchInput = document.getElementById('runner-search-input');
        const resultsBox = document.getElementById('runner-search-results');
        const selectedBox = document.getElementById('selected-runner-box');
        let selectedRunner = null;
        let searchTimer = null;

        function appendMemberCard(member) {
            const grid = document.getElementById('community-members-grid');
            const emptyEl = document.getElementById('members-empty-state');
            if (emptyEl) emptyEl.remove();
            if (!grid) return;
            const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const card = document.createElement('div');
            card.className = 'p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex items-center gap-3 member-card';
            card.id = `member-card-${member.id}`;
            card.innerHTML = `
                <img src="${esc(member.photo_url)}" alt="${esc(member.name)}" class="w-12 h-12 rounded-full object-cover border border-rl-border shrink-0">
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-bold text-rl-text truncate">${esc(member.name)}</div>
                    <div class="text-xs text-rl-muted truncate">${esc(member.role_title)}${member.city ? ' · ' + esc(member.city) : ''}</div>
                    ${member.bio ? `<div class="text-[11px] text-rl-secondary truncate mt-0.5">${esc(member.bio)}</div>` : ''}
                </div>
                <button type="button" onclick="deleteCommunityMember('${esc(member.delete_url)}', ${member.id})" class="px-2.5 py-1 rounded bg-red-500/10 border border-red-500/30 text-red-500 text-xs font-semibold hover:bg-red-500/20 transition cursor-pointer shrink-0">Hapus</button>
            `;
            grid.prepend(card);
            const cnt = document.getElementById('members-total-count');
            if (cnt) cnt.textContent = String((parseInt(cnt.textContent, 10) || 0) + 1);
        }

        if (searchInput && resultsBox) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimer);
                const q = searchInput.value.trim();
                if (q.length < 2) {
                    resultsBox.innerHTML = '';
                    return;
                }
                searchTimer = setTimeout(async () => {
                    const res = await fetch(`${searchRunnersUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    const runners = data.runners || [];
                    resultsBox.innerHTML = runners.length
                        ? runners.map((r, i) => `
                            <button type="button" data-idx="${i}" class="runner-pick-btn w-full p-2.5 rounded-md bg-rl-surface hover:bg-rl-surface-hover border border-rl-border flex items-center gap-2.5 text-left cursor-pointer">
                                <img src="${r.avatar_url}" alt="" class="w-8 h-8 rounded-full object-cover border border-rl-border shrink-0">
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-rl-text truncate">${r.name}</div>
                                    <div class="text-[11px] text-rl-muted truncate">${r.username ? '@' + r.username : r.role}${r.city ? ' · ' + r.city : ''}</div>
                                </div>
                                <span class="text-xs font-semibold text-rl-text">Pilih</span>
                            </button>
                        `).join('')
                        : '<p class="text-xs text-rl-muted">Runner tidak ditemukan.</p>';

                    resultsBox.querySelectorAll('.runner-pick-btn').forEach(btn => {
                        btn.addEventListener('click', () => {
                            selectedRunner = runners[parseInt(btn.dataset.idx, 10)];
                            document.getElementById('selected-runner-avatar').src = selectedRunner.avatar_url;
                            document.getElementById('selected-runner-name').textContent = selectedRunner.name;
                            document.getElementById('selected-runner-meta').textContent = [selectedRunner.username ? '@' + selectedRunner.username : selectedRunner.role, selectedRunner.city].filter(Boolean).join(' · ');
                            selectedBox.classList.remove('hidden');
                            resultsBox.innerHTML = '';
                        });
                    });
                }, 250);
            });
        }

        const addLinkedBtn = document.getElementById('btn-add-linked-member');
        if (addLinkedBtn) {
            addLinkedBtn.addEventListener('click', async function() {
                if (!selectedRunner) return;
                addLinkedBtn.disabled = true;
                try {
                    const res = await fetch(storeMemberUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            user_id: selectedRunner.id,
                            role_title: document.getElementById('linked-member-role')?.value || 'Member',
                            bio: document.getElementById('linked-member-bio')?.value || '',
                        }),
                    });
                    const data = await res.json();
                    if (res.ok && data.success && data.member) {
                        appendMemberCard(data.member);
                        selectedRunner = null;
                        selectedBox.classList.add('hidden');
                        searchInput.value = '';
                        document.getElementById('linked-member-bio').value = '';
                    }
                } finally {
                    addLinkedBtn.disabled = false;
                }
            });
        }

        const manualForm = document.getElementById('manual-member-form');
        if (manualForm) {
            manualForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = manualForm.querySelector('button[type="submit"]');
                if (btn) btn.disabled = true;
                try {
                    const res = await fetch(storeMemberUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: new FormData(manualForm),
                    });
                    const data = await res.json();
                    if (res.ok && data.success && data.member) {
                        appendMemberCard(data.member);
                        manualForm.reset();
                    }
                } finally {
                    if (btn) btn.disabled = false;
                }
            });
        }

        window.deleteCommunityMember = async function(url, memberId) {
            const res = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
            });
            if (res.ok) {
                document.getElementById(`member-card-${memberId}`)?.remove();
                const cnt = document.getElementById('members-total-count');
                if (cnt) cnt.textContent = String(Math.max(0, (parseInt(cnt.textContent, 10) || 1) - 1));
            }
        };
        @endif
    });
</script>
@endpush

@if($isEdit)
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@include('partials.map-config')
<script>
(function() {
    let map = null;
    let marker = null;

    function updateInputs(lat, lng) {
        const latInput = document.getElementById('schedule-lat');
        const lngInput = document.getElementById('schedule-lng');
        if (latInput) latInput.value = Number(lat).toFixed(6);
        if (lngInput) lngInput.value = Number(lng).toFixed(6);
    }

    window.initCommunityScheduleMap = function() {
        const container = document.getElementById('community-schedule-map');
        if (!container) return;

        if (map) {
            setTimeout(() => map.invalidateSize(), 120);
            return;
        }

        const lat = parseFloat(document.getElementById('schedule-lat')?.value) || -7.9666;
        const lng = parseFloat(document.getElementById('schedule-lng')?.value) || 112.6326;

        map = L.map('community-schedule-map').setView([lat, lng], 14);
        if (typeof window.rlCreateTileLayer === 'function') {
            window.rlCreateTileLayer('bright').addTo(map);
        } else {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        marker = L.marker([lat, lng], { draggable: true }).addTo(map);
        marker.on('dragend', function(e) {
            const pos = e.target.getLatLng();
            updateInputs(pos.lat, pos.lng);
        });

        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            updateInputs(e.latlng.lat, e.latlng.lng);
        });

        setTimeout(() => map.invalidateSize(), 150);
    };

    window.searchScheduleMapLocation = async function() {
        const q = document.getElementById('schedule-location-name')?.value?.trim();
        if (!q) return;
        try {
            const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(q + ', Indonesia')}`);
            const rows = await res.json();
            if (rows && rows.length > 0) {
                const lat = parseFloat(rows[0].lat);
                const lng = parseFloat(rows[0].lon);
                updateInputs(lat, lng);
                if (!map) window.initCommunityScheduleMap();
                if (map && marker) {
                    map.setView([lat, lng], 15);
                    marker.setLatLng([lat, lng]);
                }
            }
        } catch (e) {
            // Silent fallback: user can still click directly on map
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        if (@json($activeTab) === 'schedules') {
            setTimeout(() => window.initCommunityScheduleMap(), 120);
        }
    });
})();

async function toggleRunParticipantCheckin(threadId, participantId, btn) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = '...';
    try {
        const res = await fetch(`/api/run-connect/threads/${threadId}/check-in/${participantId}`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            alert(data.message || 'Gagal memperbarui check-in.');
            btn.textContent = origText;
            btn.disabled = false;
            return;
        }
        if (data.checked_in) {
            btn.className = 'px-2.5 py-1 rounded text-[11px] font-bold transition cursor-pointer shrink-0 bg-rl-accent text-rl-accent-fg';
            btn.textContent = 'Hadir ' + (data.checked_in_at || '');
        } else {
            btn.className = 'px-2.5 py-1 rounded text-[11px] font-bold transition cursor-pointer shrink-0 bg-rl-surface border border-rl-border text-rl-text hover:border-rl-accent';
            btn.textContent = 'Check-In';
        }
    } catch (e) {
        alert('Gagal terhubung ke server.');
        btn.textContent = origText;
    } finally {
        btn.disabled = false;
    }
}
</script>
@endpush
@endif
