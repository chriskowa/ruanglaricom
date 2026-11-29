@extends('layouts.pacerhub')
@php($withSidebar = true)

@section('title', 'Create Event')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<div class="min-h-screen pt-4 pb-10 px-4 md:px-8 relative overflow-hidden font-sans">
    
    <!-- Header -->
    <div class="mb-8 flex flex-col md:flex-row justify-between items-end gap-4 relative z-10">
        <div>
            <a href="{{ route('admin.events.index') }}" class="text-slate-400 hover:text-white text-sm mb-2 inline-flex items-center gap-1 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                Back to Events
            </a>
            <h1 class="text-3xl md:text-4xl font-black text-white italic tracking-tighter">
                CREATE EVENT
            </h1>
        </div>
    </div>

    <form action="{{ route('admin.events.store') }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- AI Banner / Poster Auto-Fill -->
                <div id="ai-banner-scanner-card" class="bg-slate-900 border border-slate-800 rounded-lg p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-800">
                        <div>
                            <h2 class="text-base font-bold text-white tracking-tight" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                Isi Otomatis dari Poster / Banner (AI ChatGPT)
                            </h2>
                            <p class="text-xs text-slate-300 mt-0.5">
                                Unggah poster event, seret file, atau tekan <kbd class="px-1.5 py-0.5 rounded bg-slate-800 border border-slate-700 font-mono text-[11px] text-white">Ctrl+V</kbd> untuk menempel gambar. AI akan membaca nama event, tanggal, lokasi (termasuk font latin/dekoratif), link dari QR Code, kategori jarak, kontak, dan menyusun deskripsi otomatis.
                            </p>
                        </div>
                        <span class="self-start sm:self-center px-2 py-0.5 rounded bg-slate-800 text-slate-200 text-xs font-mono">
                            OpenAI Vision
                        </span>
                    </div>

                    <div id="ai-banner-alert" class="hidden rounded-md p-3 text-xs font-medium" role="alert"></div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-stretch">
                        <!-- Dropzone & Preview -->
                        <div class="md:col-span-7">
                            <input type="file" id="ai-banner-file-input" accept="image/jpeg,image/png,image/webp" class="hidden">
                            <div
                                id="ai-banner-dropzone"
                                tabindex="0"
                                role="button"
                                aria-label="Pilih atau tempel gambar poster event"
                                class="h-full min-h-[170px] bg-slate-950 border border-dashed border-slate-700 hover:border-amber-400 rounded-lg p-4 flex flex-col items-center justify-center text-center cursor-pointer transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                            >
                                <div id="ai-banner-empty-state" class="space-y-1.5 pointer-events-none">
                                    <p class="text-sm font-semibold text-white">Klik untuk pilih poster atau drag &amp; drop ke sini</p>
                                    <p class="text-xs text-slate-300">Mendukung JPG, PNG, WebP (maks. 10 MB) atau tempel langsung dari clipboard (Ctrl+V)</p>
                                </div>
                                <div id="ai-banner-preview-state" class="hidden w-full flex flex-col sm:flex-row items-center gap-3 text-left">
                                    <img id="ai-banner-thumb" src="" alt="Preview poster event" width="120" height="90" class="w-28 h-24 object-cover rounded-md border border-slate-800 bg-slate-900 shrink-0">
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <p id="ai-banner-filename" class="text-xs font-semibold text-white truncate">poster.jpg</p>
                                        <p id="ai-banner-filesize" class="text-xs text-slate-400 font-mono">0 KB</p>
                                        <p id="ai-banner-qr-status" class="hidden text-xs text-lime-300 font-mono truncate"></p>
                                        <div class="flex flex-wrap gap-2 pt-1">
                                            <button type="button" id="btn-ai-change-image" class="px-2.5 py-1 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-medium text-slate-200 transition-colors duration-150">
                                                Ganti Gambar
                                            </button>
                                            <button type="button" id="btn-ai-clear-image" class="px-2.5 py-1 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-medium text-rose-300 transition-colors duration-150">
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Actions & Options -->
                        <div class="md:col-span-5 bg-slate-950 border border-slate-800 rounded-lg p-4 flex flex-col justify-between gap-3">
                            <div class="space-y-3">
                                <label for="ai-save-as-banner" class="flex items-start gap-2.5 cursor-pointer select-none">
                                    <input type="checkbox" id="ai-save-as-banner" checked class="mt-0.5 w-4 h-4 rounded bg-slate-900 border-slate-700 text-amber-400 focus:ring-amber-400">
                                    <span class="text-xs text-slate-200 leading-relaxed">
                                        Otomatis simpan gambar ini sebagai <strong class="text-white">Banner Event</strong> di sidebar.
                                    </span>
                                </label>
                                <p class="text-xs text-slate-400 leading-relaxed">
                                    Jika tidak unggah file baru, tombol proses juga bisa membaca URL yang sudah diisi pada kolom Banner Event.
                                </p>
                            </div>

                            <button
                                type="button"
                                id="btn-ai-parse-banner"
                                class="w-full min-h-[42px] px-4 py-2.5 rounded-md bg-amber-400 hover:bg-amber-300 disabled:opacity-60 disabled:cursor-not-allowed text-slate-950 text-xs sm:text-sm font-bold transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300"
                            >
                                Proses Poster &amp; Isi Form Otomatis
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Basic Info -->
                <div class="bg-card/50 backdrop-blur-md border border-slate-700/50 rounded-2xl p-6">
                    <h3 class="text-lg font-bold text-white mb-4">Event Details</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Nama Event</label>
                            <input type="text" name="name" value="{{ old('name') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors" placeholder="Contoh: Jakarta Marathon 2026">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-2">Tanggal Pelaksanaan</label>
                                <input type="date" name="event_date" value="{{ old('event_date') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-2">Jam & Menit</label>
                                <input type="time" name="start_time" value="{{ old('start_time') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-2">Kota / Wilayah Race</label>
                                <select name="city_id" id="city_id" class="w-full bg-slate-900 border border-slate-700 rounded-md px-4 py-3 text-white focus:outline-none focus:border-[#CCFF00] transition-colors">
                                    <option value="" data-lat="" data-lng="">Pilih Kota (Optional)</option>
                                    @foreach($cities as $city)
                                        <option value="{{ $city->id }}" 
                                            data-lat="{{ $city->latitude }}" 
                                            data-lng="{{ $city->longitude }}"
                                            {{ old('city_id') == $city->id ? 'selected' : '' }}>
                                            {{ $city->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-2">Nama Lokasi / Venue</label>
                                <input type="text" name="location_name" id="location_name" value="{{ old('location_name') }}" class="w-full bg-slate-900 border border-slate-700 rounded-md px-4 py-3 text-white focus:outline-none focus:border-[#CCFF00] transition-colors" placeholder="Contoh: GBK Senayan" required>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Alamat Lengkap Venue (Optional)</label>
                            <input type="text" name="location_address" id="location_address" value="{{ old('location_address') }}" placeholder="Alamat jalan, nomor, kecamatan, kelurahan tempat race" class="w-full bg-slate-900 border border-slate-700 rounded-md px-4 py-3 text-white focus:outline-none focus:border-[#CCFF00] transition-colors">
                        </div>

                        <!-- Map Selector Card -->
                        <div class="p-4 bg-slate-950/80 border border-slate-700 rounded-lg space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <span class="text-xs font-mono uppercase text-[#CCFF00] font-semibold tracking-wider">PETA KOORDINAT RACE (MAP SELECT)</span>
                                    <p class="text-xs text-slate-400 mt-0.5">Klik di peta atau geser pin penanda untuk menentukan titik koordinat lat & long secara presisi.</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" id="btn-center-city" class="px-3 py-1.5 text-xs font-medium rounded-md bg-slate-800 text-slate-200 hover:bg-slate-700 hover:text-white border border-slate-700 transition-colors">
                                        Pusatkan ke Kota
                                    </button>
                                </div>
                            </div>

                            <!-- Search Address Bar -->
                            <div class="flex items-center gap-2">
                                <div class="relative flex-1">
                                    <input type="text" id="map_search_input" placeholder="Cari nama lokasi atau jalan di peta..." class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm text-white focus:outline-none focus:border-[#CCFF00] placeholder:text-slate-500">
                                </div>
                                <button type="button" id="btn-search-location" class="px-4 py-2 text-xs font-semibold rounded-md bg-slate-800 text-white hover:bg-slate-700 border border-slate-600 transition-colors">
                                    Cari
                                </button>
                            </div>
                            <div id="search-results-box" class="hidden max-h-44 overflow-y-auto bg-slate-900 border border-slate-700 rounded-md p-1 space-y-1 text-xs"></div>

                            <!-- Interactive Leaflet Map -->
                            <div id="admin_event_map" class="w-full rounded-lg border border-slate-700 bg-slate-900 overflow-hidden relative" style="height: 320px; z-index: 1;"></div>

                            <!-- Coordinates Inputs -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Latitude</label>
                                    <input type="number" step="any" name="location_lat" id="location_lat" value="{{ old('location_lat') }}" placeholder="-6.2088" class="w-full font-mono text-sm bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white focus:outline-none focus:border-[#CCFF00]">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-300 mb-1">Longitude</label>
                                    <input type="number" step="any" name="location_lng" id="location_lng" value="{{ old('location_lng') }}" placeholder="106.8456" class="w-full font-mono text-sm bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white focus:outline-none focus:border-[#CCFF00]">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Deskripsi Event</label>
                            <div class="text-slate-900">
                                <textarea name="description" id="description" rows="5" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors" placeholder="Penjelasan singkat tentang event...">{{ old('description') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Categories -->
                <div class="bg-card/50 backdrop-blur-md border border-slate-700/50 rounded-2xl p-6">
                    <h3 class="text-lg font-bold text-white mb-4">Race Categories</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Jenis Lomba</label>
                            <select name="race_type_id" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors">
                                <option value="">Pilih Jenis Lomba</option>
                                @foreach($raceTypes as $type)
                                    <option value="{{ $type->id }}" {{ old('race_type_id') == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Kategori Jarak (Bisa pilih lebih dari satu)</label>
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                                @foreach($raceDistances as $distance)
                                    <label class="flex items-center gap-2 p-3 rounded-lg bg-slate-800 border border-slate-700 cursor-pointer hover:border-neon transition-colors">
                                        <input type="checkbox" name="race_distances[]" value="{{ $distance->id }}" class="rounded bg-slate-900 border-slate-600 text-neon focus:ring-0" {{ in_array($distance->id, old('race_distances', [])) ? 'checked' : '' }}>
                                        <span class="text-sm text-slate-300">{{ $distance->name }}</span>
                                    </label>
                                @endforeach
                            </div>

                            <div class="mt-4">
                                <label class="block text-sm font-bold text-slate-300 mb-2">Atau Tambahkan Jarak Baru (pisahkan dengan koma)</label>
                                <input type="text" name="custom_distances" value="{{ old('custom_distances') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors" placeholder="Contoh: 7K, 100K, 50 mil">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Links & Contacts -->
                <div class="bg-card/50 backdrop-blur-md border border-slate-700/50 rounded-2xl p-6">
                    <h3 class="text-lg font-bold text-white mb-4">Registration & Contact</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Link Pendaftaran</label>
                            <input type="url" name="registration_link" value="{{ old('registration_link') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors" placeholder="https://...">
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Sosmed Event (URL)</label>
                            <input type="url" name="social_media_link" value="{{ old('social_media_link') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors" placeholder="Instagram/Facebook URL">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-2">Penyelenggara / EO</label>
                                <input type="text" name="organizer_name" value="{{ old('organizer_name') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-2">Kontak Penyelenggara</label>
                                <input type="text" name="organizer_contact" value="{{ old('organizer_contact') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors" placeholder="No HP/WA">
                            </div>
                            <div>
                                <label class="block text-sm font-bold text-slate-300 mb-2">Kontak Contributor</label>
                                <input type="text" name="contributor_contact" value="{{ old('contributor_contact') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors" placeholder="No HP/WA">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Template Event -->
                <div id="template-card" class="bg-card/50 backdrop-blur-md border border-slate-700/50 rounded-2xl p-6">
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4">Template Event</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Pilih Template</label>
                            <select name="template" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors">
                                <option value="paolo-fest" {{ old('template') == 'paolo-fest' ? 'selected' : '' }}>Paolo Fest (Default)</option>
                                <option value="golden-run" {{ old('template') == 'golden-run' ? 'selected' : '' }}>Golden Run</option>
                                <option value="latbar" {{ old('template') == 'latbar' ? 'selected' : '' }}>Latbar</option>
                                <option value="light-clean" {{ old('template') == 'light-clean' ? 'selected' : '' }}>Light Clean</option>
                                <option value="beach-theme" {{ old('template') == 'beach-theme' ? 'selected' : '' }}>Beach Theme</option>
                                <option value="modern-dark" {{ old('template') == 'modern-dark' ? 'selected' : '' }}>Modern Dark</option>
                                <option value="paolo-fest-dark" {{ old('template') == 'paolo-fest-dark' ? 'selected' : '' }}>Paolo Fest Dark</option>
                                <option value="professional-city-run" {{ old('template') == 'professional-city-run' ? 'selected' : '' }}>Professional City Run</option>
                                <option value="simple-minimal" {{ old('template') == 'simple-minimal' ? 'selected' : '' }}>Simple Minimal</option>
                                <option value="quick-light" {{ old('template') == 'quick-light' ? 'selected' : '' }}>Quick Light (Simple)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Publish -->
                <div class="bg-card/50 backdrop-blur-md border border-slate-700/50 rounded-2xl p-6">
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4">Publish</h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Jenis Event</label>
                            <select name="event_kind" id="event_kind_select" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors">
                                <option value="directory" {{ old('event_kind') == 'directory' ? 'selected' : '' }}>Directory (Listing Saja)</option>
                                <option value="managed" {{ old('event_kind') == 'managed' ? 'selected' : '' }}>Managed (Dikelola Ruang Lari)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-300 mb-2">Status</label>
                            <select name="status" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:border-neon transition-colors">
                                <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                <option value="published" {{ old('status') == 'published' ? 'selected' : '' }}>Published</option>
                                <option value="archived" {{ old('status') == 'archived' ? 'selected' : '' }}>Archived</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full py-3 rounded-xl bg-neon text-dark font-black hover:bg-neon/90 transition-all shadow-lg shadow-neon/20">
                            Save Event
                        </button>
                    </div>
                </div>

                <!-- Banner Image -->
                <div class="bg-card/50 backdrop-blur-md border border-slate-700/50 rounded-2xl p-6">
                    <h3 class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-4">Banner Event</h3>
                    <div class="space-y-4">
                        <div class="relative w-full aspect-video bg-slate-900 border-2 border-dashed border-slate-700 rounded-xl overflow-hidden flex items-center justify-center group hover:border-neon transition-colors cursor-pointer" onclick="openMediaLibrary()">
                            <img id="banner-preview" class="absolute inset-0 w-full h-full object-cover hidden">
                            <div class="text-center p-4 pointer-events-none" id="banner-placeholder">
                                <svg class="w-8 h-8 text-slate-500 mx-auto mb-2 group-hover:text-neon transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <span class="text-xs text-slate-400">Select from Library / Cloudinary</span>
                            </div>
                        </div>
                        <input type="hidden" name="banner_image" id="banner-input" value="{{ old('banner_image') }}">
                        <input type="text" id="banner-url-input" value="{{ old('banner_image') }}" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-slate-400 focus:outline-none focus:border-neon transition-colors" placeholder="Or paste URL here..." oninput="updateBannerPreview(this.value)">
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Media Library Modal Container -->
<div id="media-modal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/80 hidden">
    <div class="bg-slate-900 w-11/12 h-5/6 rounded-2xl border border-slate-700 shadow-2xl flex flex-col overflow-hidden">
        <div class="flex justify-between items-center p-4 border-b border-slate-700 bg-slate-800">
            <h3 class="text-white font-bold">Select Banner</h3>
            <button onclick="closeMediaLibrary()" class="text-slate-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div class="flex-1 overflow-hidden relative">
            <iframe id="media-frame" src="" class="w-full h-full border-0"></iframe>
        </div>
    </div>
</div>

@push('scripts')
@php($tinymceKey = config('services.tinymce.api_key') ?: 'jmsd06m7clya0xqmr43culaqsx8b77z5djnmhavamejsiypc')
<script src="https://cdn.tiny.cloud/1/{{ $tinymceKey }}/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
    tinymce.init({
        selector: '#description',
        height: 450,
        plugins: 'advlist autolink lists link image charmap preview anchor pagebreak searchreplace wordcount visualblocks visualchars code fullscreen insertdatetime media table emoticons template help',
        toolbar: 'undo redo | formatselect blocks | bold italic backcolor forecolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | table image link | fullscreen code',
        skin: 'oxide-dark',
        content_css: 'dark',
        document_base_url: '{{ url('/') }}/',
        relative_urls: false,
        remove_script_host: false,
        convert_urls: true,
        images_upload_url: '{{ route("admin.blog.images.upload") }}',
        automatic_uploads: true,
        file_picker_types: 'image',
        images_upload_handler: (blobInfo, progress) => new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.withCredentials = false;
            xhr.open('POST', '{{ route("admin.blog.images.upload") }}');
            xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');

            xhr.upload.onprogress = (e) => {
                progress(e.loaded / e.total * 100);
            };

            xhr.onload = () => {
                if (xhr.status === 403) {
                    reject({ message: 'HTTP Error: ' + xhr.status, remove: true });
                    return;
                }

                if (xhr.status < 200 || xhr.status >= 300) {
                    reject('HTTP Error: ' + xhr.status);
                    return;
                }

                const json = JSON.parse(xhr.responseText);

                if (!json || typeof json.location != 'string') {
                    reject('Invalid JSON: ' + xhr.responseText);
                    return;
                }

                resolve(json.location);
            };

            xhr.onerror = () => {
                reject('Image upload failed due to a XHR Transport error. Code: ' + xhr.status);
            };

            const formData = new FormData();
            formData.append('file', blobInfo.blob(), blobInfo.filename());

            xhr.send(formData);
        })
    });

    function openMediaLibrary() {
        const frame = document.getElementById('media-frame');
        // Always refresh to ensure tabs are correct
        frame.src = "{{ route('admin.blog.media.index') }}?picker=true&t=" + new Date().getTime();
        
        document.getElementById('media-modal').classList.remove('hidden');
        window.addEventListener('message', handleMediaSelect);
    }

    function closeMediaLibrary() {
        document.getElementById('media-modal').classList.add('hidden');
        window.removeEventListener('message', handleMediaSelect);
    }

    function handleMediaSelect(event) {
        if (event.data && event.data.mceAction === 'insertMedia') {
            const url = event.data.url;
            document.getElementById('banner-input').value = url;
            updateBannerPreview(url);
            closeMediaLibrary();
        }
    }

    function updateBannerPreview(url) {
        const preview = document.getElementById('banner-preview');
        const placeholder = document.getElementById('banner-placeholder');
        const input = document.getElementById('banner-input');
        const urlInput = document.getElementById('banner-url-input');
        
        if (url) {
            preview.src = url;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            if (input) input.value = url;
            if (urlInput && urlInput.value !== url) urlInput.value = url;
        } else {
            preview.classList.add('hidden');
            placeholder.classList.remove('hidden');
            if (input) input.value = '';
        }
    }

    // Init preview if value exists
    const initialUrl = document.getElementById('banner-input').value;
    if (initialUrl) updateBannerPreview(initialUrl);

    // Toggle template card based on event kind
    const eventKindSelect = document.getElementById('event_kind_select');
    const templateCard = document.getElementById('template-card');
    function toggleTemplateCard() {
        if (eventKindSelect && templateCard) {
            if (eventKindSelect.value === 'managed') {
                templateCard.style.display = 'block';
            } else {
                templateCard.style.display = 'none';
            }
        }
    }
    if (eventKindSelect) {
        eventKindSelect.addEventListener('change', toggleTemplateCard);
        toggleTemplateCard();
    }
</script>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@include('partials.map-config')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const latInput = document.getElementById('location_lat');
        const lngInput = document.getElementById('location_lng');
        const addrInput = document.getElementById('location_address');
        const locNameInput = document.getElementById('location_name');
        const citySelect = document.getElementById('city_id');
        const mapSearchInput = document.getElementById('map_search_input');
        const btnSearch = document.getElementById('btn-search-location');
        const searchResultsBox = document.getElementById('search-results-box');
        const btnCenterCity = document.getElementById('btn-center-city');

        const existingLat = parseFloat(latInput.value);
        const existingLng = parseFloat(lngInput.value);

        let initialLat = !isNaN(existingLat) ? existingLat : null;
        let initialLng = !isNaN(existingLng) ? existingLng : null;

        if (initialLat === null || initialLng === null) {
            const selectedOpt = citySelect ? citySelect.options[citySelect.selectedIndex] : null;
            if (selectedOpt && selectedOpt.dataset.lat && selectedOpt.dataset.lng) {
                initialLat = parseFloat(selectedOpt.dataset.lat);
                initialLng = parseFloat(selectedOpt.dataset.lng);
            }
        }

        const startLat = (initialLat !== null && !isNaN(initialLat)) ? initialLat : -6.2088;
        const startLng = (initialLng !== null && !isNaN(initialLng)) ? initialLng : 106.8456;
        const startZoom = (!isNaN(existingLat) && latInput.value) ? 15 : (initialLat !== null ? 12 : 5);

        const map = L.map('admin_event_map').setView([startLat, startLng], startZoom);

        if (typeof window.rlGetBaseLayers === 'function') {
            const layerConfig = window.rlGetBaseLayers();
            layerConfig.defaultLayer.addTo(map);
            if (Object.keys(layerConfig.layers).length > 1) {
                L.control.layers(layerConfig.layers, null, { position: 'bottomright' }).addTo(map);
            }
        } else {
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);
        }

        let marker = null;

        function updateMarker(lat, lng, pan = false) {
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', function(e) {
                    const pos = e.target.getLatLng();
                    setCoordinateInputs(pos.lat, pos.lng, true);
                });
            }
            if (pan) {
                map.setView([lat, lng], Math.max(map.getZoom(), 14));
            }
        }

        function setCoordinateInputs(lat, lng, doReverseGeocode = false) {
            latInput.value = Number(lat).toFixed(6);
            lngInput.value = Number(lng).toFixed(6);

            if (doReverseGeocode) {
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data && data.display_name) {
                            if (!addrInput.value.trim()) {
                                addrInput.value = data.display_name;
                            }
                            if (!locNameInput.value.trim()) {
                                locNameInput.value = data.name || (data.address ? (data.address.road || data.address.suburb || data.address.city) : '');
                            }
                        }
                    })
                    .catch(() => {});
            }
        }

        if (!isNaN(existingLat) && latInput.value && !isNaN(existingLng) && lngInput.value) {
            updateMarker(existingLat, existingLng, false);
        }

        map.on('click', function(e) {
            updateMarker(e.latlng.lat, e.latlng.lng, false);
            setCoordinateInputs(e.latlng.lat, e.latlng.lng, true);
        });

        function onManualCoordInput() {
            const lat = parseFloat(latInput.value);
            const lng = parseFloat(lngInput.value);
            if (!isNaN(lat) && !isNaN(lng)) {
                updateMarker(lat, lng, true);
            }
        }
        latInput.addEventListener('input', onManualCoordInput);
        lngInput.addEventListener('input', onManualCoordInput);

        if (citySelect) {
            citySelect.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.dataset.lat && opt.dataset.lng) {
                    const cLat = parseFloat(opt.dataset.lat);
                    const cLng = parseFloat(opt.dataset.lng);
                    if (!isNaN(cLat) && !isNaN(cLng)) {
                        if (!latInput.value || !lngInput.value) {
                            map.setView([cLat, cLng], 12);
                            updateMarker(cLat, cLng, false);
                            setCoordinateInputs(cLat, cLng, false);
                        }
                    }
                }
            });
        }

        if (btnCenterCity && citySelect) {
            btnCenterCity.addEventListener('click', function() {
                const opt = citySelect.options[citySelect.selectedIndex];
                if (opt && opt.dataset.lat && opt.dataset.lng) {
                    const cLat = parseFloat(opt.dataset.lat);
                    const cLng = parseFloat(opt.dataset.lng);
                    if (!isNaN(cLat) && !isNaN(cLng)) {
                        map.setView([cLat, cLng], 13);
                        updateMarker(cLat, cLng, false);
                        setCoordinateInputs(cLat, cLng, false);
                    }
                } else {
                    alert('Silakan pilih kota terlebih dahulu.');
                }
            });
        }

        function executeSearch() {
            const q = mapSearchInput.value.trim();
            if (!q) return;

            btnSearch.disabled = true;
            const originalText = btnSearch.innerText;
            btnSearch.innerText = '...';

            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(q)}&limit=5&countrycodes=id`)
                .then(res => res.json())
                .then(data => {
                    btnSearch.disabled = false;
                    btnSearch.innerText = originalText;
                    searchResultsBox.innerHTML = '';

                    if (!data || data.length === 0) {
                        searchResultsBox.innerHTML = '<div class="p-2 text-slate-400">Lokasi tidak ditemukan di peta. Coba nama kota atau tempat lain.</div>';
                        searchResultsBox.classList.remove('hidden');
                        return;
                    }

                    searchResultsBox.classList.remove('hidden');
                    data.forEach(item => {
                        const row = document.createElement('div');
                        row.className = 'p-2 hover:bg-slate-800 cursor-pointer rounded text-slate-200 border-b border-slate-800 last:border-0 transition-colors';
                        row.textContent = item.display_name;
                        row.addEventListener('click', function() {
                            const lat = parseFloat(item.lat);
                            const lng = parseFloat(item.lon);
                            map.setView([lat, lng], 15);
                            updateMarker(lat, lng, true);
                            setCoordinateInputs(lat, lng, false);
                            if (!addrInput.value.trim()) {
                                addrInput.value = item.display_name;
                            }
                            if (!locNameInput.value.trim()) {
                                locNameInput.value = item.name || '';
                            }
                            searchResultsBox.classList.add('hidden');
                        });
                        searchResultsBox.appendChild(row);
                    });
                })
                .catch(err => {
                    btnSearch.disabled = false;
                    btnSearch.innerText = originalText;
                    console.error('Nominatim error:', err);
                });
        }

        if (btnSearch) {
            btnSearch.addEventListener('click', executeSearch);
        }
        if (mapSearchInput) {
            mapSearchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    executeSearch();
                }
            });
        }

        window.adminEventMapFocus = function(lat, lng, zoom) {
            const parsedLat = parseFloat(lat);
            const parsedLng = parseFloat(lng);
            if (isNaN(parsedLat) || isNaN(parsedLng)) return;
            map.setView([parsedLat, parsedLng], zoom || 13);
            updateMarker(parsedLat, parsedLng, false);
            setCoordinateInputs(parsedLat, parsedLng, false);
        };

        window.adminEventGeocodeVenue = function(query) {
            if (!query || !query.trim()) return;
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query.trim())}&limit=1&countrycodes=id`)
                .then(res => res.json())
                .then(results => {
                    if (Array.isArray(results) && results.length > 0) {
                        const lat = parseFloat(results[0].lat);
                        const lng = parseFloat(results[0].lon);
                        if (!isNaN(lat) && !isNaN(lng)) {
                            map.setView([lat, lng], 15);
                            updateMarker(lat, lng, false);
                            setCoordinateInputs(lat, lng, false);
                        }
                    }
                })
                .catch(() => {});
        };

        setTimeout(function() {
            map.invalidateSize();
        }, 400);
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('ai-banner-file-input');
        const dropzone = document.getElementById('ai-banner-dropzone');
        const emptyState = document.getElementById('ai-banner-empty-state');
        const previewState = document.getElementById('ai-banner-preview-state');
        const thumbImg = document.getElementById('ai-banner-thumb');
        const filenameEl = document.getElementById('ai-banner-filename');
        const filesizeEl = document.getElementById('ai-banner-filesize');
        const qrStatusEl = document.getElementById('ai-banner-qr-status');
        const btnChange = document.getElementById('btn-ai-change-image');
        const btnClear = document.getElementById('btn-ai-clear-image');
        const btnParse = document.getElementById('btn-ai-parse-banner');
        const saveAsBannerCb = document.getElementById('ai-save-as-banner');
        const alertBox = document.getElementById('ai-banner-alert');

        if (!dropzone || !fileInput || !btnParse) return;

        const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
        const MAX_SIZE_BYTES = 10 * 1024 * 1024;
        const PARSE_ENDPOINT = @json(route('admin.events.parse-banner'));
        const CSRF_TOKEN = @json(csrf_token());

        let selectedFile = null;
        let previewObjectUrl = null;
        let detectedQrLinks = [];
        let qrScanPromise = null;

        function formatBytes(bytes) {
            if (!bytes || bytes < 1024) return (bytes || 0) + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        function updateQrStatusUi(links) {
            if (!qrStatusEl) return;
            if (Array.isArray(links) && links.length > 0) {
                qrStatusEl.textContent = 'QR terdeteksi (' + links.length + '): ' + links[0];
                qrStatusEl.title = links.join(' | ');
                qrStatusEl.classList.remove('hidden');
            } else {
                qrStatusEl.textContent = '';
                qrStatusEl.removeAttribute('title');
                qrStatusEl.classList.add('hidden');
            }
        }

        function loadImageForScan(src, useCrossOrigin) {
            return new Promise(function(resolve, reject) {
                const img = new Image();
                if (useCrossOrigin) {
                    img.crossOrigin = 'anonymous';
                }
                img.onload = function() { resolve(img); };
                img.onerror = function() { reject(new Error('Image load failed')); };
                img.src = src;
            });
        }

        function createCropCanvas(sourceCanvas, rx, ry, rw, rh, upscaleMin) {
            const sx = Math.max(0, Math.floor(sourceCanvas.width * rx));
            const sy = Math.max(0, Math.floor(sourceCanvas.height * ry));
            const sw = Math.max(1, Math.min(sourceCanvas.width - sx, Math.ceil(sourceCanvas.width * rw)));
            const sh = Math.max(1, Math.min(sourceCanvas.height - sy, Math.ceil(sourceCanvas.height * rh)));

            let dw = sw;
            let dh = sh;
            if (upscaleMin && Math.min(dw, dh) < upscaleMin) {
                const factor = Math.min(2.5, upscaleMin / Math.max(1, Math.min(dw, dh)));
                dw = Math.round(dw * factor);
                dh = Math.round(dh * factor);
            }
            const maxDim = 1200;
            if (dw > maxDim || dh > maxDim) {
                const ratio = maxDim / Math.max(dw, dh);
                dw = Math.round(dw * ratio);
                dh = Math.round(dh * ratio);
            }

            const c = document.createElement('canvas');
            c.width = Math.max(1, dw);
            c.height = Math.max(1, dh);
            const ctx = c.getContext('2d', { willReadFrequently: true });
            ctx.imageSmoothingEnabled = dw <= sw;
            ctx.drawImage(sourceCanvas, sx, sy, sw, sh, 0, 0, c.width, c.height);
            return c;
        }

        function boostContrastImageData(imgData) {
            const out = new Uint8ClampedArray(imgData.data.length);
            const src = imgData.data;
            for (let i = 0; i < src.length; i += 4) {
                const lum = 0.299 * src[i] + 0.587 * src[i + 1] + 0.114 * src[i + 2];
                const v = lum < 128 ? 0 : 255;
                out[i] = v;
                out[i + 1] = v;
                out[i + 2] = v;
                out[i + 3] = 255;
            }
            return new ImageData(out, imgData.width, imgData.height);
        }

        async function scanQrCodesFromSrc(src, useCrossOrigin) {
            const found = new Set();
            if (!src) return [];

            let img;
            try {
                img = await loadImageForScan(src, useCrossOrigin);
            } catch (_) {
                return [];
            }

            const natW = img.naturalWidth || img.width;
            const natH = img.naturalHeight || img.height;
            if (!natW || !natH) return [];

            // Keep crisp base canvas up to 2400px so small corner QR modules stay readable
            const baseScale = Math.min(1, 2400 / Math.max(natW, natH));
            const baseCanvas = document.createElement('canvas');
            baseCanvas.width = Math.max(1, Math.round(natW * baseScale));
            baseCanvas.height = Math.max(1, Math.round(natH * baseScale));
            const baseCtx = baseCanvas.getContext('2d', { willReadFrequently: true });
            try {
                baseCtx.drawImage(img, 0, 0, baseCanvas.width, baseCanvas.height);
                // Verify canvas is not tainted by CORS
                baseCtx.getImageData(0, 0, 1, 1);
            } catch (_) {
                return [];
            }

            const regions = [
                [0, 0, 1, 1, 0],            // Full image
                [0.45, 0.45, 0.55, 0.55, 500], // Bottom-right quadrant
                [0, 0.45, 0.55, 0.55, 500],    // Bottom-left quadrant
                [0.45, 0, 0.55, 0.55, 500],    // Top-right quadrant
                [0, 0, 0.55, 0.55, 500],       // Top-left quadrant
                [0, 0.58, 1, 0.42, 500],       // Bottom footer strip
                [0.62, 0.62, 0.38, 0.38, 600], // Tight bottom-right corner
                [0, 0.62, 0.38, 0.38, 600],    // Tight bottom-left corner
                [0.62, 0, 0.38, 0.38, 600],    // Tight top-right corner
                [0, 0, 0.38, 0.38, 600],       // Tight top-left corner
                [0.25, 0.55, 0.50, 0.45, 600], // Center-bottom
                [0.25, 0.25, 0.50, 0.50, 500], // Center
            ];

            // Pass 1: Native BarcodeDetector (fast & supports multi-QR on same image)
            if ('BarcodeDetector' in window) {
                try {
                    const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                    const nativeRegions = [regions[0], regions[1], regions[2], regions[3], regions[4], regions[5]];
                    for (let i = 0; i < nativeRegions.length; i++) {
                        const r = nativeRegions[i];
                        const targetCanvas = i === 0 ? baseCanvas : createCropCanvas(baseCanvas, r[0], r[1], r[2], r[3], r[4]);
                        const barcodes = await detector.detect(targetCanvas);
                        if (Array.isArray(barcodes)) {
                            barcodes.forEach(function(bc) {
                                const val = bc && bc.rawValue ? String(bc.rawValue).trim() : '';
                                if (val) found.add(val);
                            });
                        }
                    }
                } catch (_) {
                    // Fall through to jsQR
                }
            }

            // Pass 2: jsQR multi-region scan (works in all browsers + catches corner/inverted/colored QRs)
            if (typeof window.jsQR === 'function') {
                for (let i = 0; i < regions.length; i++) {
                    const r = regions[i];
                    try {
                        const c = createCropCanvas(baseCanvas, r[0], r[1], r[2], r[3], r[4]);
                        const ctx = c.getContext('2d', { willReadFrequently: true });
                        const imgData = ctx.getImageData(0, 0, c.width, c.height);
                        const decoded = window.jsQR(imgData.data, imgData.width, imgData.height, {
                            inversionAttempts: 'attemptBoth',
                        });
                        if (decoded && decoded.data && String(decoded.data).trim()) {
                            found.add(String(decoded.data).trim());
                        } else if (found.size === 0 && i >= 6) {
                            // Binarized high-contrast retry on tight corners & center-bottom for colored/low-contrast QR
                            const boosted = boostContrastImageData(imgData);
                            const decoded2 = window.jsQR(boosted.data, boosted.width, boosted.height, {
                                inversionAttempts: 'attemptBoth',
                            });
                            if (decoded2 && decoded2.data && String(decoded2.data).trim()) {
                                found.add(String(decoded2.data).trim());
                            }
                        }
                    } catch (_) {
                        // Continue next crop
                    }
                }
            }

            return Array.from(found).slice(0, 10);
        }

        function showAlert(type, message) {
            if (!alertBox) return;
            const styles = {
                info: 'bg-slate-800 border border-slate-700 text-slate-100',
                success: 'bg-slate-950 border border-lime-400 text-lime-200',
                error: 'bg-rose-950 border border-rose-700 text-rose-100',
                warning: 'bg-amber-950 border border-amber-700 text-amber-100',
            };
            alertBox.className = 'rounded-md p-3 text-xs font-medium leading-relaxed ' + (styles[type] || styles.info);
            alertBox.textContent = message;
            alertBox.classList.remove('hidden');
        }

        function hideAlert() {
            if (!alertBox) return;
            alertBox.classList.add('hidden');
            alertBox.textContent = '';
        }

        function setSelectedFile(file) {
            if (!file) return;

            if (!ALLOWED_TYPES.includes(file.type)) {
                showAlert('warning', 'Format gambar harus JPG, PNG, atau WebP.');
                return;
            }
            if (file.size > MAX_SIZE_BYTES) {
                showAlert('warning', 'Ukuran file melebihi batas 10 MB. Kompres gambar terlebih dahulu.');
                return;
            }

            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
            }

            selectedFile = file;
            previewObjectUrl = URL.createObjectURL(file);
            detectedQrLinks = [];
            updateQrStatusUi([]);

            thumbImg.src = previewObjectUrl;
            filenameEl.textContent = file.name || 'poster-clipboard.png';
            filesizeEl.textContent = formatBytes(file.size);

            emptyState.classList.add('hidden');
            previewState.classList.remove('hidden');
            hideAlert();

            const currentUrl = previewObjectUrl;
            qrScanPromise = scanQrCodesFromSrc(currentUrl, false).then(function(links) {
                if (previewObjectUrl === currentUrl) {
                    detectedQrLinks = links;
                    updateQrStatusUi(links);
                }
                return links;
            });
        }

        function clearSelectedFile() {
            selectedFile = null;
            detectedQrLinks = [];
            qrScanPromise = null;
            updateQrStatusUi([]);
            fileInput.value = '';
            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }
            thumbImg.removeAttribute('src');
            previewState.classList.add('hidden');
            emptyState.classList.remove('hidden');
        }

        dropzone.addEventListener('click', function(e) {
            if (e.target.closest('#btn-ai-change-image') || e.target.closest('#btn-ai-clear-image')) {
                return;
            }
            fileInput.click();
        });

        dropzone.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });

        if (btnChange) {
            btnChange.addEventListener('click', function(e) {
                e.stopPropagation();
                fileInput.click();
            });
        }

        if (btnClear) {
            btnClear.addEventListener('click', function(e) {
                e.stopPropagation();
                clearSelectedFile();
                hideAlert();
            });
        }

        fileInput.addEventListener('change', function() {
            if (fileInput.files && fileInput.files[0]) {
                setSelectedFile(fileInput.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(function(evtName) {
            dropzone.addEventListener(evtName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('border-amber-400', 'bg-slate-900');
            });
        });

        ['dragleave', 'drop'].forEach(function(evtName) {
            dropzone.addEventListener(evtName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('border-amber-400', 'bg-slate-900');
            });
        });

        dropzone.addEventListener('drop', function(e) {
            const files = e.dataTransfer ? e.dataTransfer.files : null;
            if (files && files[0]) {
                setSelectedFile(files[0]);
            }
        });

        document.addEventListener('paste', function(e) {
            const items = e.clipboardData ? e.clipboardData.items : null;
            if (!items) return;

            for (let i = 0; i < items.length; i++) {
                if (items[i].type && items[i].type.startsWith('image/')) {
                    const blob = items[i].getAsFile();
                    if (blob) {
                        const ext = blob.type === 'image/jpeg' ? 'jpg' : (blob.type === 'image/webp' ? 'webp' : 'png');
                        const pastedFile = new File([blob], 'poster-paste.' + ext, { type: blob.type });
                        setSelectedFile(pastedFile);
                        showAlert('info', 'Gambar berhasil ditempel dari clipboard. Klik "Proses Poster & Isi Form Otomatis" untuk melanjutkan.');
                        break;
                    }
                }
            }
        });

        function setInputValue(selector, value) {
            const el = document.querySelector(selector);
            if (!el || value === null || value === undefined || value === '') return false;
            el.value = value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
            return true;
        }

        function applyExtractedData(d) {
            const filled = [];

            if (setInputValue('input[name="name"]', d.name)) filled.push('Nama Event');
            if (setInputValue('input[name="event_date"]', d.event_date)) filled.push('Tanggal');
            if (setInputValue('input[name="start_time"]', d.start_time)) filled.push('Jam Mulai');

            if (d.city_id) {
                const citySelect = document.getElementById('city_id');
                if (citySelect) {
                    citySelect.value = String(d.city_id);
                    filled.push('Kota');
                }
            }

            if (setInputValue('#location_name', d.location_name)) filled.push('Lokasi / Venue');
            if (setInputValue('#location_address', d.location_address)) filled.push('Alamat');

            if (d.description_html) {
                const descTextarea = document.getElementById('description');
                if (descTextarea) {
                    descTextarea.value = d.description_html;
                }
                if (window.tinymce && tinymce.get('description')) {
                    tinymce.get('description').setContent(d.description_html);
                    tinymce.get('description').save();
                }
                filled.push('Deskripsi');
            }

            if (d.race_type_id) {
                if (setInputValue('select[name="race_type_id"]', String(d.race_type_id))) {
                    filled.push('Jenis Lomba');
                }
            }

            if (Array.isArray(d.race_distance_ids) && d.race_distance_ids.length > 0) {
                const idSet = new Set(d.race_distance_ids.map(String));
                const checkboxes = document.querySelectorAll('input[name="race_distances[]"]');
                let checkedCount = 0;
                checkboxes.forEach(function(cb) {
                    const shouldCheck = idSet.has(String(cb.value));
                    cb.checked = shouldCheck;
                    if (shouldCheck) checkedCount++;
                });
                if (checkedCount > 0) filled.push('Kategori Jarak');
            }

            if (d.custom_distances !== undefined && d.custom_distances !== null) {
                const customInput = document.querySelector('input[name="custom_distances"]');
                if (customInput) {
                    customInput.value = d.custom_distances;
                    if (d.custom_distances !== '') filled.push('Jarak Tambahan');
                }
            }

            if (setInputValue('input[name="registration_link"]', d.registration_link)) filled.push('Link Pendaftaran');
            if (setInputValue('input[name="social_media_link"]', d.social_media_link)) filled.push('Sosmed');
            if (setInputValue('input[name="organizer_name"]', d.organizer_name)) filled.push('Penyelenggara');
            if (setInputValue('input[name="organizer_contact"]', d.organizer_contact)) filled.push('Kontak EO');

            if (d.banner_url && typeof updateBannerPreview === 'function') {
                updateBannerPreview(d.banner_url);
                filled.push('Banner Event');
            }

            if (d.city_lat && d.city_lng && typeof window.adminEventMapFocus === 'function') {
                window.adminEventMapFocus(d.city_lat, d.city_lng, 12);
            }
            if (d.location_name && typeof window.adminEventGeocodeVenue === 'function') {
                const geocodeQuery = d.city_name ? (d.location_name + ', ' + d.city_name) : d.location_name;
                window.adminEventGeocodeVenue(geocodeQuery);
            }

            return filled;
        }

        btnParse.addEventListener('click', async function() {
            const existingBannerUrl = (
                (document.getElementById('banner-url-input') && document.getElementById('banner-url-input').value.trim()) ||
                (document.getElementById('banner-input') && document.getElementById('banner-input').value.trim()) ||
                ''
            );

            if (!selectedFile && !existingBannerUrl) {
                showAlert('warning', 'Pilih atau tempel gambar poster terlebih dahulu, atau isi URL di kolom Banner Event.');
                return;
            }

            const originalLabel = btnParse.textContent;
            btnParse.disabled = true;
            btnParse.textContent = 'Membaca QR & poster dengan AI...';
            showAlert('info', 'Sedang memindai QR Code dan menganalisis poster menggunakan OpenAI Vision. Mohon tunggu sebentar...');

            try {
                let qrLinksToSend = [];
                if (selectedFile) {
                    if (qrScanPromise) {
                        qrLinksToSend = await qrScanPromise.catch(function() { return detectedQrLinks || []; });
                    } else {
                        qrLinksToSend = detectedQrLinks || [];
                    }
                } else if (existingBannerUrl) {
                    qrLinksToSend = await scanQrCodesFromSrc(existingBannerUrl, true).catch(function() { return []; });
                }

                const formData = new FormData();
                if (selectedFile) {
                    formData.append('banner_file', selectedFile, selectedFile.name || 'poster.png');
                } else {
                    formData.append('banner_url', existingBannerUrl);
                }
                formData.append('save_as_banner', (saveAsBannerCb && saveAsBannerCb.checked) ? '1' : '0');
                if (Array.isArray(qrLinksToSend) && qrLinksToSend.length > 0) {
                    formData.append('qr_links', JSON.stringify(qrLinksToSend));
                }

                const response = await fetch(PARSE_ENDPOINT, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const payload = await response.json().catch(function() { return {}; });

                if (!response.ok || !payload.success) {
                    let errMsg = payload.message || 'Gagal memproses poster dengan AI.';
                    if (payload.errors && typeof payload.errors === 'object') {
                        const firstKey = Object.keys(payload.errors)[0];
                        if (firstKey && Array.isArray(payload.errors[firstKey]) && payload.errors[firstKey][0]) {
                            errMsg = payload.errors[firstKey][0];
                        }
                    }
                    showAlert('error', errMsg);
                    return;
                }

                const filled = applyExtractedData(payload.data || {});
                const modelNote = payload.model ? ' (Model: ' + payload.model + ')' : '';
                const qrNote = Array.isArray(payload.qr_links) && payload.qr_links.length > 0
                    ? ' | QR terbaca: ' + payload.qr_links.length + ' link'
                    : '';

                if (filled.length > 0) {
                    showAlert(
                        'success',
                        'Berhasil mengisi otomatis ' + filled.length + ' kolom: ' + filled.join(', ') + '.' + qrNote + modelNote + ' Silakan cek kembali sebelum klik Save Event.'
                    );
                } else {
                    showAlert('warning', 'Poster berhasil dibaca, tetapi tidak ditemukan informasi event yang jelas. Coba gunakan gambar dengan resolusi lebih tajam.');
                }
            } catch (err) {
                showAlert('error', 'Terjadi gangguan koneksi saat memproses poster: ' + (err && err.message ? err.message : 'Unknown error'));
            } finally {
                btnParse.disabled = false;
                btnParse.textContent = originalLabel;
            }
        });
    });
</script>
@endpush
@endsection
