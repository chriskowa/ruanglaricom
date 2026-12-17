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

    $defaultLat = old('start_latitude', $community?->city?->latitude ?: -7.9666);
    $defaultLng = old('start_longitude', $community?->city?->longitude ?: 112.6326);
@endphp

@section('title', $isEdit ? 'Kelola ' . $community->name . ' — RuangLari' : 'Daftarkan Komunitas — RuangLari')

@if($isEdit)
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #community-schedule-map {
        height: 260px;
        width: 100%;
        border-radius: 6px;
        z-index: 1;
    }
</style>
@endpush
@endif

@section('content')
<div class="min-h-screen pt-0 pb-16 px-4 sm:px-6 lg:px-8 bg-rl-bg text-rl-text"
     x-data="{
         tab: '{{ $activeTab }}',
         name: @js(old('name', $community?->name ?? '')),
         slug: @js(old('slug', $community?->slug ?? '')),
         slugTouched: {{ $isEdit ? 'true' : 'false' }},
         schedules: @js(array_values($initialSchedules)),
         captains: @js(array_values($initialCaptains)),
         faqs: @js(array_values($initialFaqs)),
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
                    <a href="{{ route('community.profile', $community->slug) }}" target="_blank"
                       class="px-4 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition">
                        Lihat Landing Page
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
            <div class="grid grid-cols-2 p-1 bg-rl-surface border border-rl-border rounded-lg max-w-md gap-1">
                <button type="button"
                        @click="tab = 'profile'"
                        :class="tab === 'profile' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                        class="py-2 px-3 rounded-md text-xs font-bold transition cursor-pointer">
                    Profil &amp; Landing Page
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
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Tagline Singkat</label>
                        <input type="text" name="tagline" value="{{ old('tagline', $community?->tagline) }}" maxlength="180"
                               placeholder="Contoh: Lari konsisten tiap Selasa, Kamis, dan Minggu pagi di Malang."
                               class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Tentang Komunitas</label>
                        <textarea name="description" rows="4"
                                  placeholder="Ceritakan karakter komunitas, pace yang biasa dimainkan, atmosfer latihan, dan cara pelari baru bergabung..."
                                  class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">{{ old('description', $community?->description) }}</textarea>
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
                            @if($community?->logo_url)
                                <div class="mb-2 flex items-center gap-3">
                                    <img src="{{ $community->logo_url }}" alt="Logo saat ini" class="w-12 h-12 rounded-full object-cover border border-rl-border">
                                    <span class="text-xs text-rl-muted">Logo aktif saat ini</span>
                                </div>
                            @endif
                            <input type="file" name="logo" accept="image/*"
                                   class="w-full text-xs text-rl-secondary file:mr-3 file:py-2 file:px-3 file:rounded-md file:border file:border-rl-border file:bg-rl-surface-2 file:text-rl-text file:font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Foto Cover Hero Landing Page (Maks 4MB)</label>
                            @if($community?->hero_image_url)
                                <div class="mb-2">
                                    <img src="{{ $community->hero_image_url }}" alt="Cover saat ini" class="h-16 w-32 rounded-md object-cover border border-rl-border">
                                </div>
                            @endif
                            <input type="file" name="hero_image" accept="image/*"
                                   class="w-full text-xs text-rl-secondary file:mr-3 file:py-2 file:px-3 file:rounded-md file:border file:border-rl-border file:bg-rl-surface-2 file:text-rl-text file:font-semibold">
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
        </div>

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
                            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center flex-wrap gap-2">
                                        <span class="text-xs font-mono font-bold text-rl-accent">
                                            {{ \Carbon\Carbon::parse($run->start_date)->translatedFormat('D, d M Y') }} &middot; {{ substr((string) $run->start_time, 0, 5) }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono text-rl-secondary">{{ $run->type }}</span>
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
                                <div class="flex items-center gap-2 shrink-0">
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
                                    @if($run->is_recurring)
                                        <form method="POST" action="{{ route('runner.communities.schedules.destroy', [$community, $run]) }}"
                                              onsubmit="return confirm('Hapus SELURUH sesi mendatang dalam rangkaian berulang ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="delete_series" value="1">
                                            <button type="submit" class="px-2.5 py-1.5 rounded bg-rl-surface-2 border border-red-500/30 text-red-500 text-[11px] font-semibold hover:bg-red-500/10 transition cursor-pointer">
                                                Hapus Seri
                                            </button>
                                        </form>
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
</script>
@endpush
@endif
