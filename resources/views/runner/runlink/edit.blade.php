@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $runlinkUrl = route('runlink.show', $user->username);
    $sections = $page->orderedSections();
    $presetsJson = \App\Models\RunLinkPage::THEME_PRESETS;
    $socials = is_array($page->social_links) ? $page->social_links : [];
    $initialTab = in_array(request('tab'), ['design', 'links', 'services', 'service_orders', 'products', 'sales'], true)
        ? request('tab')
        : session('runlink_tab', 'design');
    $quickSwatches = ['#294D3B', '#CCFF00', '#D5FF58', '#E63946', '#F97316', '#C2410C', '#0F172A', '#38BDF8'];
@endphp

@section('title', 'Editor RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8"
     x-data="{
        tab: @js($initialTab),
        preset: @js($page->theme_preset),
        accent: @js($page->accent_color ?: ''),
        btnStyle: @js($page->button_style),
        layout: @js($page->header_layout),
        headingFont: @js($page->heading_font),
        headline: @js($page->headline ?: ''),
        bio: @js($page->bio ?: ''),
        seoTitle: @js($page->seo_title ?: ''),
        seoDesc: @js($page->seo_description ?: ''),
        presets: @js($presetsJson),
        feePercent: @js((float) $feePercent),
        serviceFeePercent: @js((float) ($serviceFeePercent ?? 5)),
        svcPackages: [{ name: '', price: 50000, duration_label: '', description: '' }],
        svcThumbPreview: '',
        svcThumbDrag: false,
        maxUploadMb: @js((int) $maxUploadMb),
        copied: false,
        prodPrice: 0,
        assetDrag: false,
        assetName: '',
        assetSize: '',
        assetExt: '',
        assetError: '',
        thumbDrag: false,
        thumbPreview: '',
        coverPreview: @js($page->cover_image ? asset('storage/'.$page->cover_image) : ''),
        coverDrag: false,
        avatarPreview: @js($user->avatar_url),
        avatarDrag: false,
        bgType: @js($page->bg_type ?: 'theme'),
        bgColor: @js($page->bg_color ?: ''),
        bgColorEnd: @js($page->bg_color_end ?: '#101713'),
        bgAngle: @js($page->bg_gradient_angle ?: '135deg'),
        bgImagePreview: @js($page->bg_image ? asset('storage/'.$page->bg_image) : ''),
        bgImageMode: @js($page->bg_image_mode ?: 'cover'),
        bgOverlay: @js((int) ($page->bg_overlay_opacity ?? 35)),
        bgImageDrag: false,
        cropOpen: false,
        cropTarget: 'avatar',
        cropSrc: '',
        cropError: '',
        cropZoom: 1,
        cropOffsetX: 0,
        cropOffsetY: 0,
        cropBaseScale: 1,
        cropImgW: 0,
        cropImgH: 0,
        cropStageW: 280,
        cropStageH: 280,
        cropDragging: false,
        cropStartX: 0,
        cropStartY: 0,
        cropStartOffX: 0,
        cropStartOffY: 0,
        get activeTheme() {
            const base = this.presets[this.preset] || this.presets.editorial_paper;
            const out = Object.assign({}, base);
            if (/^#[0-9a-fA-F]{6}$/.test(this.accent)) {
                out.accent = this.accent.toUpperCase();
                const hex = out.accent.slice(1);
                const r = parseInt(hex.slice(0,2), 16), g = parseInt(hex.slice(2,4), 16), b = parseInt(hex.slice(4,6), 16);
                out.accent_fg = ((0.299*r + 0.587*g + 0.114*b)/255) > 0.58 ? '#101713' : '#FFFFFF';
            }
            return out;
        },
        get previewBgStart() {
            return /^#[0-9a-fA-F]{6}$/.test(this.bgColor) ? this.bgColor.toUpperCase() : this.activeTheme.bg;
        },
        get previewBgEnd() {
            return /^#[0-9a-fA-F]{6}$/.test(this.bgColorEnd) ? this.bgColorEnd.toUpperCase() : '#101713';
        },
        get previewBgStyle() {
            if (this.bgType === 'solid') {
                return 'background-color:' + this.previewBgStart + ';';
            }
            if (this.bgType === 'gradient') {
                const g = this.bgAngle === 'radial'
                    ? 'radial-gradient(circle at center, ' + this.previewBgStart + ' 0%, ' + this.previewBgEnd + ' 100%)'
                    : 'linear-gradient(' + this.bgAngle + ', ' + this.previewBgStart + ' 0%, ' + this.previewBgEnd + ' 100%)';
                return 'background-color:' + this.previewBgStart + '; background-image:' + g + ';';
            }
            if (this.bgType === 'image' && this.bgImagePreview) {
                const sr = this.bgImageMode === 'contain'
                    ? 'background-size:contain; background-repeat:no-repeat; background-position:center;'
                    : (this.bgImageMode === 'repeat'
                        ? 'background-size:auto; background-repeat:repeat; background-position:top left;'
                        : 'background-size:cover; background-repeat:no-repeat; background-position:center;');
                return 'background-color:' + this.previewBgStart + '; background-image:url(' + JSON.stringify(this.bgImagePreview) + '); ' + sr;
            }
            return 'background-color:' + this.activeTheme.bg + ';';
        },
        get cropImgStyle() {
            const w = this.cropImgW * this.cropBaseScale * this.cropZoom;
            const h = this.cropImgH * this.cropBaseScale * this.cropZoom;
            const left = (this.cropStageW / 2) + this.cropOffsetX - (w / 2);
            const top = (this.cropStageH / 2) + this.cropOffsetY - (h / 2);
            return 'width:' + w + 'px; height:' + h + 'px; left:' + left + 'px; top:' + top + 'px;';
        },
        get pickerColor() {
            return /^#[0-9a-fA-F]{6}$/.test(this.accent) ? this.accent : this.activeTheme.accent;
        },
        get netEarnings() {
            const p = Math.max(0, Number(this.prodPrice) || 0);
            if (p <= 0) return 0;
            return p - Math.round(p * (this.feePercent / 100));
        },
        get previewSeoTitle() {
            return this.seoTitle || (@js($user->name) + ' (@' + @js($user->username) + ') — ' + (this.headline || 'Profil, Layanan & Produk Lari') + ' | RuangLari');
        },
        get previewSeoDesc() {
            return this.seoDesc || (this.bio || 'RunLink resmi ' + @js($user->name) + ' di RuangLari: biodata lari, program latihan, jasa pacer, produk digital, dan gear pilihan.');
        },
        formatIdr(v) {
            return 'Rp ' + Number(v || 0).toLocaleString('id-ID');
        },
        formatBytes(bytes) {
            if (!bytes) return '';
            if (bytes >= 1048576) return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        },
        setAssetFile(file) {
            this.assetError = '';
            if (!file) return;
            const allowed = ['pdf','xlsx','xls','csv','zip','epub','docx','pptx'];
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!allowed.includes(ext)) {
                this.assetError = 'Format .' + ext.toUpperCase() + ' belum didukung. Gunakan: ' + allowed.join(', ').toUpperCase();
                this.clearAsset();
                return;
            }
            if (file.size > this.maxUploadMb * 1048576) {
                this.assetError = 'Ukuran file melebihi batas maksimal ' + this.maxUploadMb + ' MB.';
                this.clearAsset();
                return;
            }
            this.assetName = file.name;
            this.assetSize = this.formatBytes(file.size);
            this.assetExt = ext.toUpperCase();
        },
        onAssetDrop(e) {
            this.assetDrag = false;
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (!file) return;
            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.assetInput.files = dt.files;
            this.setAssetFile(file);
        },
        clearAsset() {
            if (this.$refs.assetInput) this.$refs.assetInput.value = '';
            this.assetName = '';
            this.assetSize = '';
            this.assetExt = '';
        },
        onThumbFile(file) {
            if (!file || !file.type.startsWith('image/')) return;
            if (this.thumbPreview) URL.revokeObjectURL(this.thumbPreview);
            this.thumbPreview = URL.createObjectURL(file);
        },
        onThumbDrop(e) {
            this.thumbDrag = false;
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (!file) return;
            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.thumbInput.files = dt.files;
            this.onThumbFile(file);
        },
        onAvatarFile(file) {
            if (!file || !file.type.startsWith('image/')) return;
            const url = URL.createObjectURL(file);
            if (this.$refs.avatarPicker) this.$refs.avatarPicker.value = '';
            this.openCropper('avatar', url);
        },
        onAvatarDrop(e) {
            this.avatarDrag = false;
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (!file) return;
            this.onAvatarFile(file);
        },
        onCoverFile(file) {
            if (!file || !file.type.startsWith('image/')) return;
            const url = URL.createObjectURL(file);
            if (this.$refs.coverPicker) this.$refs.coverPicker.value = '';
            this.openCropper('cover', url);
        },
        onCoverDrop(e) {
            this.coverDrag = false;
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (!file) return;
            this.onCoverFile(file);
        },
        onBgImageFile(file) {
            if (!file || !file.type.startsWith('image/')) return;
            this.bgImagePreview = URL.createObjectURL(file);
            this.bgType = 'image';
        },
        onBgImageDrop(e) {
            this.bgImageDrag = false;
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.bgImageInput.files = dt.files;
            this.onBgImageFile(file);
        },
        openCropper(target, src) {
            if (!src) return;
            this.cropError = '';
            this.cropTarget = target;
            this.cropStageW = target === 'avatar' ? 280 : Math.min(480, Math.max(280, window.innerWidth - 72));
            this.cropStageH = target === 'avatar' ? 280 : Math.round(this.cropStageW / 3);
            this.cropZoom = 1;
            this.cropOffsetX = 0;
            this.cropOffsetY = 0;
            this.cropImgW = 0;
            this.cropImgH = 0;
            this.cropSrc = src;
            this.cropOpen = true;
            const img = new Image();
            if (!src.startsWith('blob:') && !src.startsWith('data:')) {
                img.crossOrigin = 'anonymous';
            }
            img.onload = () => {
                this.cropImgW = img.naturalWidth;
                this.cropImgH = img.naturalHeight;
                this.cropBaseScale = Math.max(this.cropStageW / img.naturalWidth, this.cropStageH / img.naturalHeight);
                this._cropImgEl = img;
                this.clampCrop();
            };
            img.onerror = () => {
                this.cropError = 'Gambar tidak dapat dimuat untuk crop (kemungkinan dari server eksternal). Silakan pilih file gambar baru dari perangkat.';
            };
            img.src = src;
        },
        clampCrop() {
            const w = this.cropImgW * this.cropBaseScale * this.cropZoom;
            const h = this.cropImgH * this.cropBaseScale * this.cropZoom;
            const maxX = Math.max(0, (w - this.cropStageW) / 2);
            const maxY = Math.max(0, (h - this.cropStageH) / 2);
            this.cropOffsetX = Math.max(-maxX, Math.min(maxX, this.cropOffsetX));
            this.cropOffsetY = Math.max(-maxY, Math.min(maxY, this.cropOffsetY));
        },
        cropPointerDown(e) {
            this.cropDragging = true;
            this.cropStartX = e.clientX;
            this.cropStartY = e.clientY;
            this.cropStartOffX = this.cropOffsetX;
            this.cropStartOffY = this.cropOffsetY;
            if (e.currentTarget && e.currentTarget.setPointerCapture) {
                e.currentTarget.setPointerCapture(e.pointerId);
            }
        },
        cropPointerMove(e) {
            if (!this.cropDragging) return;
            this.cropOffsetX = this.cropStartOffX + (e.clientX - this.cropStartX);
            this.cropOffsetY = this.cropStartOffY + (e.clientY - this.cropStartY);
            this.clampCrop();
        },
        cropPointerUp() {
            this.cropDragging = false;
        },
        resetCrop() {
            this.cropZoom = 1;
            this.cropOffsetX = 0;
            this.cropOffsetY = 0;
            this.clampCrop();
        },
        applyCrop() {
            if (!this._cropImgEl || !this.cropImgW) return;
            try {
                const outW = this.cropTarget === 'avatar' ? 512 : 1200;
                const outH = this.cropTarget === 'avatar' ? 512 : 400;
                const canvas = document.createElement('canvas');
                canvas.width = outW;
                canvas.height = outH;
                const ctx = canvas.getContext('2d');
                const ratio = outW / this.cropStageW;
                const w = this.cropImgW * this.cropBaseScale * this.cropZoom;
                const h = this.cropImgH * this.cropBaseScale * this.cropZoom;
                const dx = ((this.cropStageW / 2) + this.cropOffsetX - (w / 2)) * ratio;
                const dy = ((this.cropStageH / 2) + this.cropOffsetY - (h / 2)) * ratio;
                ctx.drawImage(this._cropImgEl, dx, dy, w * ratio, h * ratio);
                canvas.toBlob((blob) => {
                    if (!blob) {
                        this.cropError = 'Gagal memproses crop gambar.';
                        return;
                    }
                    const file = new File([blob], this.cropTarget + '-cropped.webp', { type: blob.type || 'image/webp' });
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    const previewUrl = URL.createObjectURL(blob);
                    if (this.cropTarget === 'avatar') {
                        this.$refs.avatarInput.files = dt.files;
                        this.avatarPreview = previewUrl;
                    } else {
                        this.$refs.coverInput.files = dt.files;
                        this.coverPreview = previewUrl;
                    }
                    this.cropOpen = false;
                }, 'image/webp', 0.85);
            } catch (err) {
                this.cropError = 'Tidak bisa memotong gambar eksternal. Pilih file gambar baru dari perangkat kamu.';
            }
        },
        addSvcPackage() {
            if (this.svcPackages.length < 10) {
                this.svcPackages.push({ name: '', price: 50000, duration_label: '', description: '' });
            }
        },
        removeSvcPackage(idx) {
            if (this.svcPackages.length > 1) this.svcPackages.splice(idx, 1);
        },
        onSvcThumbDrop(e) {
            this.svcThumbDrag = false;
            const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.svcThumbInput.files = dt.files;
            this.svcThumbPreview = URL.createObjectURL(file);
        },
        onSvcThumbFile(file) {
            if (!file || !file.type.startsWith('image/')) return;
            this.svcThumbPreview = URL.createObjectURL(file);
        },
        copyLink() {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(@js($runlinkUrl)).then(() => {
                    this.copied = true;
                    setTimeout(() => this.copied = false, 1800);
                });
            }
        }
     }">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    RunLink Saya
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Kelola etalase lari <span class="font-mono text-lime-300">{{ '@'.$user->username }}</span>, produk digital/template, kustomisasi tampilan, dan optimasi SEO agar bio serta layananmu mudah ditemukan di Google.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="copyLink()" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white cursor-pointer transition">
                    <span x-text="copied ? 'Link Disalin' : 'Salin Link'"></span>
                </button>
                <a href="{{ route('runlink.purchases') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Pembelian Digital
                </a>
                <a href="{{ $runlinkUrl }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition">
                    Buka RunLink &nearr;
                </a>
            </div>
        </div>

        @if($page->admin_disabled)
            <div class="rounded-md bg-rose-950/70 border border-rose-800 p-4 text-sm text-rose-200">
                <strong class="block text-rose-300">Halaman RunLink Sedang Dinonaktifkan Admin</strong>
                {{ $page->admin_disabled_reason ?: 'Hubungi tim RuangLari untuk informasi lebih lanjut.' }}
            </div>
        @endif
        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif
        @if(session('info'))
            <div class="rounded-md bg-slate-900 border border-sky-500/40 px-4 py-3 text-sm text-sky-300">{{ session('info') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-md bg-slate-900 border border-rose-500/40 p-4 text-xs text-rose-300 space-y-1">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        {{-- Mini Metrics --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5">
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Kunjungan Halaman</div>
                <div class="text-xl font-mono font-bold text-white tabular-nums mt-1">{{ number_format($page->view_count) }}</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Total Klik Link</div>
                <div class="text-xl font-mono font-bold text-lime-300 tabular-nums mt-1">{{ number_format($links->sum('click_count')) }}</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Produk Digital</div>
                <div class="text-xl font-mono font-bold text-white tabular-nums mt-1">{{ $products->count() }}</div>
            </div>
            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4">
                <div class="text-xs text-slate-400">Fee Produk Digital</div>
                <div class="text-xl font-mono font-bold text-white tabular-nums mt-1">{{ number_format($feePercent, 0) }}%</div>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2">
            @foreach([
                'design' => 'Tampilan, Identitas & SEO',
                'links' => 'Tautan Kustom ('.$links->count().')',
                'services' => 'Layanan & Jasa ('.($services ?? collect())->count().')',
                'service_orders' => 'Pesanan Jasa ('.($serviceOrdersIncoming ?? collect())->count().')',
                'products' => 'Produk Digital ('.$products->count().')',
                'sales' => 'Penjualan Digital ('.$sales->count().')',
            ] as $tk => $tl)
                <button type="button" @click="tab = '{{ $tk }}'"
                        :class="tab === '{{ $tk }}' ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800 hover:text-white'"
                        class="px-4 py-2 rounded-md border text-xs font-bold cursor-pointer transition">
                    {{ $tl }}
                </button>
            @endforeach
        </div>

        {{-- Main Workspace Grid: Editor + Live Mobile Preview --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-5">
                {{-- TAB 1: DESIGN, IDENTITY & SEO --}}
                <form x-show="tab === 'design'" method="POST" action="{{ route('runlink.page.update') }}" enctype="multipart/form-data" class="rounded-lg bg-slate-900 border border-slate-800 p-5 sm:p-6 space-y-6">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
                        <h2 class="text-lg font-semibold text-white">Identitas &amp; Kustomisasi Halaman</h2>
                        <label class="inline-flex items-center gap-2 text-xs text-slate-200 cursor-pointer">
                            <input type="checkbox" name="is_enabled" value="1" @checked($page->is_enabled) class="rounded">
                            <span>Halaman Aktif Publik</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1.5">Username RunLink (url /@username)</label>
                            <div class="flex">
                                <span class="px-3 py-2.5 rounded-l-md bg-slate-800 border border-r-0 border-slate-700 text-xs font-mono text-slate-300">/@</span>
                                <input name="username" type="text" required value="{{ old('username', $user->username) }}"
                                       class="w-full px-3 py-2.5 rounded-r-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                            </div>
                            <span class="block text-xs text-slate-400 mt-1">Cooldown ganti username 30 hari.</span>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-medium text-slate-300">Headline Singkat</label>
                                <span class="text-xs font-mono text-slate-400" x-text="headline.length + '/120'"></span>
                            </div>
                            <input name="headline" type="text" maxlength="120" x-model="headline" value="{{ old('headline', $page->headline) }}"
                                   placeholder="Contoh: Pacer HM Jakarta &amp; Coach Lari Pemula"
                                   class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-medium text-slate-300">Bio (juga dipakai untuk SEO Google)</label>
                            <span class="text-xs font-mono text-slate-400" x-text="bio.length + '/500'"></span>
                        </div>
                        <textarea name="bio" rows="3" maxlength="500" x-model="bio" placeholder="Sebutkan spesialisasi jarak, kota, pengalaman coaching/pacer, atau layanan yang kamu tawarkan..."
                                  class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">{{ old('bio', $page->bio) }}</textarea>
                    </div>

                    {{-- Banner Cover (Full-Width 3:1) & Foto Profil (1:1) --}}
                    <div class="space-y-4 pt-2 border-t border-slate-800">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="text-xs font-semibold text-white">Banner Cover (Rasio 3:1 &bull; 1200 x 400 px)</label>
                                <span class="text-xs text-slate-400">JPG / PNG / WebP, maks 4 MB</span>
                            </div>
                            <input x-ref="coverInput" type="file" name="cover_image" accept="image/*" class="hidden">
                            <input x-ref="coverPicker" type="file" accept="image/*" class="hidden" @change="onCoverFile($event.target.files[0])">
                            <div @dragover.prevent="coverDrag = true"
                                 @dragleave.prevent="coverDrag = false"
                                 @drop.prevent="onCoverDrop($event)"
                                 @click="$refs.coverPicker.click()"
                                 :class="coverDrag ? 'border-lime-400 bg-slate-800' : 'border-slate-700 bg-slate-950 hover:border-slate-500'"
                                 class="w-full rounded-lg border-2 border-dashed overflow-hidden cursor-pointer transition relative flex items-center justify-center"
                                 style="aspect-ratio: 3 / 1; max-height: 220px;">
                                <template x-if="coverPreview">
                                    <img :src="coverPreview" alt="Preview banner" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!coverPreview">
                                    <div class="p-4 text-center space-y-1">
                                        <div class="text-xs font-semibold text-white">Tarik &amp; lepas gambar banner di sini, atau klik untuk memilih</div>
                                        <div class="text-xs text-slate-400">Otomatis dipotong pas 3:1 dan dikonversi ke WebP.</div>
                                    </div>
                                </template>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="$refs.coverPicker.click()"
                                        class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white cursor-pointer transition">
                                    <span x-text="coverPreview ? 'Ganti Banner' : 'Pilih Banner'"></span>
                                </button>
                                <template x-if="coverPreview">
                                    <button type="button" @click="openCropper('cover', coverPreview)"
                                            class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-700 hover:border-lime-400 text-xs font-semibold text-lime-300 cursor-pointer transition">
                                        Sesuaikan Posisi / Zoom / Crop
                                    </button>
                                </template>
                                @if($page->cover_image)
                                    <label class="inline-flex items-center gap-1.5 text-xs text-rose-300 ml-auto cursor-pointer">
                                        <input type="checkbox" name="remove_cover" value="1">
                                        <span>Hapus banner</span>
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div class="rounded-lg bg-slate-950 border border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center gap-4">
                            <input x-ref="avatarInput" type="file" name="avatar_image" accept="image/*" class="hidden">
                            <input x-ref="avatarPicker" type="file" accept="image/*" class="hidden" @change="onAvatarFile($event.target.files[0])">
                            <div @dragover.prevent="avatarDrag = true"
                                 @dragleave.prevent="avatarDrag = false"
                                 @drop.prevent="onAvatarDrop($event)"
                                 @click="$refs.avatarPicker.click()"
                                 :class="avatarDrag ? 'ring-2 ring-lime-400' : ''"
                                 class="relative shrink-0 cursor-pointer self-start sm:self-center rounded-full">
                                <img :src="avatarPreview" alt="Foto profil" class="w-20 h-20 rounded-full object-cover border border-slate-700 bg-slate-900">
                            </div>
                            <div class="min-w-0 flex-1 space-y-2">
                                <div>
                                    <div class="text-xs font-semibold text-white">Foto Profil (Rasio 1:1 &bull; 512 x 512 px)</div>
                                    <div class="text-xs text-slate-400 mt-0.5">Tampil di header RunLink dan profil RuangLari. Format JPG/PNG/WebP, maks 4 MB.</div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click="$refs.avatarPicker.click()"
                                            class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white cursor-pointer transition">
                                        Ganti Foto Profil
                                    </button>
                                    <button type="button" @click="openCropper('avatar', avatarPreview)"
                                            class="px-3 py-1.5 rounded-md bg-slate-900 border border-slate-700 hover:border-lime-400 text-xs font-semibold text-lime-300 cursor-pointer transition">
                                        Sesuaikan Posisi / Zoom / Crop
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Background Customization (Theme / Solid / Gradient / Image) --}}
                    <div class="space-y-3 pt-2 border-t border-slate-800">
                        <div>
                            <div class="text-xs font-semibold text-white">Latar Belakang Halaman (Background)</div>
                            <p class="text-xs text-slate-400 mt-0.5">Pilih warna solid, gradien, atau foto/pola berulang untuk latar halaman publik RunLink.</p>
                        </div>
                        <input type="hidden" name="bg_type" :value="bgType">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach(\App\Models\RunLinkPage::BG_TYPES as $btk => $btl)
                                <button type="button" @click="bgType = '{{ $btk }}'"
                                        :class="bgType === '{{ $btk }}' ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-950 text-slate-300 border-slate-800 hover:text-white'"
                                        class="px-3 py-2 rounded-md border text-xs font-bold cursor-pointer transition">
                                    {{ $btl }}
                                </button>
                            @endforeach
                        </div>

                        {{-- Solid color --}}
                        <div x-show="bgType === 'solid'" x-cloak class="rounded-md bg-slate-950 border border-slate-800 p-3.5 space-y-2">
                            <label class="block text-xs text-slate-300">Pilih Warna Latar Solid</label>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <input type="color" :value="previewBgStart" @input="bgColor = $event.target.value.toUpperCase()" class="w-11 h-9 rounded-md bg-slate-900 border border-slate-700 cursor-pointer p-0.5">
                                <input type="text" :disabled="bgType !== 'solid'" name="bg_color" x-model="bgColor" maxlength="7" placeholder="#080A0D" class="w-32 px-3 py-2 rounded-md bg-slate-900 border border-slate-800 text-xs font-mono text-white">
                                @foreach(['#F1F0E9', '#FFFFFF', '#080A0D', '#0F1F18', '#111827', '#1E1A15'] as $bgs)
                                    <button type="button" @click="bgColor = '{{ $bgs }}'" title="{{ $bgs }}" class="w-6 h-6 rounded border border-slate-700 cursor-pointer" style="background: {{ $bgs }};"></button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Gradient --}}
                        <div x-show="bgType === 'gradient'" x-cloak class="rounded-md bg-slate-950 border border-slate-800 p-3.5 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs text-slate-300 mb-1">Warna Awal</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" :value="previewBgStart" @input="bgColor = $event.target.value.toUpperCase()" class="w-10 h-9 rounded-md bg-slate-900 border border-slate-700 cursor-pointer p-0.5 shrink-0">
                                        <input type="text" :disabled="bgType !== 'gradient'" name="bg_color" x-model="bgColor" maxlength="7" placeholder="#0F1F18" class="w-full px-2.5 py-2 rounded-md bg-slate-900 border border-slate-800 text-xs font-mono text-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-300 mb-1">Warna Akhir</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" :value="previewBgEnd" @input="bgColorEnd = $event.target.value.toUpperCase()" class="w-10 h-9 rounded-md bg-slate-900 border border-slate-700 cursor-pointer p-0.5 shrink-0">
                                        <input type="text" name="bg_color_end" x-model="bgColorEnd" maxlength="7" placeholder="#101713" class="w-full px-2.5 py-2 rounded-md bg-slate-900 border border-slate-800 text-xs font-mono text-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-300 mb-1">Arah Gradien</label>
                                    <select name="bg_gradient_angle" x-model="bgAngle" class="w-full px-2.5 py-2 rounded-md bg-slate-900 border border-slate-800 text-xs text-white">
                                        @foreach(\App\Models\RunLinkPage::BG_GRADIENT_ANGLES as $ak => $al)
                                            <option value="{{ $ak }}">{{ $al }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
                                <span>Preset cepat:</span>
                                @foreach([
                                    ['#0F1F18', '#080A0D', 'Forest Dark'],
                                    ['#1E293B', '#080A0D', 'Slate Night'],
                                    ['#7C2D12', '#1C1917', 'Track Ember'],
                                    ['#F1F0E9', '#DCE2D6', 'Paper Mist'],
                                ] as [$g1, $g2, $gl])
                                    <button type="button" @click="bgColor = '{{ $g1 }}'; bgColorEnd = '{{ $g2 }}'"
                                            class="px-2.5 py-1 rounded border border-slate-700 text-slate-200 cursor-pointer text-xs"
                                            style="background: linear-gradient(135deg, {{ $g1 }}, {{ $g2 }}); color: {{ $g1 === '#F1F0E9' ? '#101713' : '#FFFFFF' }};">
                                        {{ $gl }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Photo / Pattern --}}
                        <div x-show="bgType === 'image'" x-cloak class="rounded-md bg-slate-950 border border-slate-800 p-3.5 space-y-3">
                            <div @dragover.prevent="bgImageDrag = true"
                                 @dragleave.prevent="bgImageDrag = false"
                                 @drop.prevent="onBgImageDrop($event)"
                                 @click="$refs.bgImageInput.click()"
                                 :class="bgImageDrag ? 'border-lime-400 bg-slate-800' : 'border-slate-700 bg-slate-900 hover:border-slate-500'"
                                 class="rounded-md border-2 border-dashed p-3 cursor-pointer transition flex items-center gap-3">
                                <input x-ref="bgImageInput" type="file" name="bg_image" accept="image/*" class="hidden" @change="onBgImageFile($event.target.files[0])">
                                <template x-if="bgImagePreview">
                                    <img :src="bgImagePreview" alt="Preview background" class="w-16 h-12 rounded object-cover border border-slate-700 shrink-0">
                                </template>
                                <div class="text-xs text-slate-300">
                                    <div class="font-semibold text-white">Upload / drop foto latar (maks 6 MB, otomatis WebP)</div>
                                    <div class="text-slate-400 mt-0.5">Cocok untuk foto lintasan, siluet pelari, atau pola tekstur ringan.</div>
                                </div>
                            </div>
                            @if($page->bg_image)
                                <label class="inline-flex items-center gap-1.5 text-xs text-rose-300 cursor-pointer">
                                    <input type="checkbox" name="remove_bg_image" value="1">
                                    <span>Hapus foto background saat disimpan</span>
                                </label>
                            @endif

                            <div class="space-y-1.5">
                                <label class="block text-xs font-medium text-slate-300">Mode Ukuran &amp; Tampilan Foto</label>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    @foreach([
                                        ['cover', 'Penuh (Cover)', 'Memenuhi layar, terpotong proporsional'],
                                        ['contain', 'Pas / Utuh (Fit)', 'Seluruh gambar terlihat tanpa terpotong'],
                                        ['repeat', 'Berulang (Tile / Pola)', 'Diulang berpola memenuhi latar'],
                                    ] as [$mk, $ml, $md])
                                        <label :class="bgImageMode === '{{ $mk }}' ? 'border-lime-400 bg-slate-900' : 'border-slate-800 bg-slate-950 hover:border-slate-600'"
                                               class="rounded-md border p-2.5 cursor-pointer transition space-y-0.5 block">
                                            <div class="flex items-center gap-2">
                                                <input type="radio" name="bg_image_mode" value="{{ $mk }}" x-model="bgImageMode">
                                                <span class="text-xs font-semibold text-white">{{ $ml }}</span>
                                            </div>
                                            <div class="text-xs text-slate-400 pl-5">{{ $md }}</div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <label class="text-slate-300">Lapisan Gelap (Overlay agar teks terbaca)</label>
                                        <span class="font-mono text-white" x-text="bgOverlay + '%'"></span>
                                    </div>
                                    <input type="range" name="bg_overlay_opacity" min="0" max="80" step="5" x-model="bgOverlay" class="w-full">
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-300 mb-1">Warna Dasar (saat Fit / Transparan)</label>
                                    <div class="flex items-center gap-2">
                                        <input type="color" :value="previewBgStart" @input="bgColor = $event.target.value.toUpperCase()" class="w-10 h-8 rounded bg-slate-900 border border-slate-700 cursor-pointer p-0.5">
                                        <input type="text" :disabled="bgType !== 'image'" name="bg_color" x-model="bgColor" maxlength="7" placeholder="#080A0D" class="w-28 px-2.5 py-1.5 rounded-md bg-slate-900 border border-slate-800 text-xs font-mono text-white">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Visual Theme Preset Picker (10 Presets) --}}
                    <div class="space-y-2.5 pt-2 border-t border-slate-800">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-white">Pilih Tema Preset ({{ count(\App\Models\RunLinkPage::THEME_PRESETS) }} Pilihan)</label>
                            <span class="text-xs text-slate-400">5 Light &bull; 5 Dark</span>
                        </div>
                        <input type="hidden" name="theme_preset" :value="preset">
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                            @foreach(\App\Models\RunLinkPage::THEME_PRESETS as $tk => $tv)
                                <button type="button" @click="preset = '{{ $tk }}'"
                                        :class="preset === '{{ $tk }}' ? 'border-lime-400 ring-1 ring-lime-400' : 'border-slate-800 hover:border-slate-600'"
                                        class="rounded-md border p-2.5 text-left transition cursor-pointer bg-slate-950 space-y-2">
                                    <div class="h-10 rounded flex items-center justify-between px-2" style="background: {{ $tv['bg'] }}; border: 1px solid {{ $tv['border'] }};">
                                        <span class="w-3.5 h-3.5 rounded-full" style="background: {{ $tv['accent'] }};"></span>
                                        <span class="text-[10px] font-mono font-bold" style="color: {{ $tv['text'] }};">{{ strtoupper($tv['mode']) }}</span>
                                    </div>
                                    <div class="text-xs font-semibold text-slate-200 truncate">{{ $tv['label'] }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Color Picker + Style Controls --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-800">
                        <div class="sm:col-span-2 space-y-2">
                            <label class="block text-xs font-semibold text-white">Warna Aksen Kustom (Color Picker)</label>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <input type="color"
                                       :value="pickerColor"
                                       @input="accent = $event.target.value.toUpperCase()"
                                       aria-label="Pilih warna aksen"
                                       class="w-11 h-10 rounded-md bg-slate-950 border border-slate-700 cursor-pointer p-0.5 shrink-0">
                                <input type="text"
                                       name="accent_color"
                                       x-model="accent"
                                       placeholder="Ikut tema (atau #CCFF00)"
                                       maxlength="7"
                                       class="w-44 px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white focus:outline-none focus:border-lime-400">
                                <button type="button" @click="accent = ''" class="px-3 py-2.5 rounded-md bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 cursor-pointer">
                                    Ikut Tema
                                </button>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach($quickSwatches as $sw)
                                        <button type="button"
                                                @click="accent = '{{ $sw }}'"
                                                title="{{ $sw }}"
                                                class="w-6 h-6 rounded border border-slate-700 cursor-pointer"
                                                style="background: {{ $sw }};"></button>
                                    @endforeach
                                </div>
                            </div>
                            <p class="text-xs text-slate-400">Warna teks tombol otomatis menyesuaikan agar kontras tetap tinggi.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1.5">Gaya Tombol</label>
                            <select name="button_style" x-model="btnStyle" class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                @foreach(\App\Models\RunLinkPage::BUTTON_STYLES as $bk => $bl)
                                    <option value="{{ $bk }}">{{ $bl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1.5">Font Judul</label>
                            <select name="heading_font" x-model="headingFont" class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                @foreach(\App\Models\RunLinkPage::HEADING_FONTS as $fk => $fl)
                                    <option value="{{ $fk }}">{{ $fl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1.5">Layout Header</label>
                            <select name="header_layout" x-model="layout" class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                <option value="center">Rata Tengah</option>
                                <option value="left">Rata Kiri</option>
                            </select>
                        </div>
                    </div>

                    {{-- Sections visibility & ordering --}}
                    <div class="pt-2 border-t border-slate-800 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-white">Urutan &amp; Tampilan Seksi</span>
                            <span class="text-xs text-slate-400">Gunakan panah untuk menggeser urutan</span>
                        </div>
                        <div id="rlSectionsList" class="space-y-2">
                            @foreach($sections as $sec)
                                <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800" data-sec-item>
                                    <input type="hidden" name="sections_order[]" value="{{ $sec['key'] }}">
                                    <label class="flex items-center gap-2.5 text-xs font-medium text-slate-200 cursor-pointer">
                                        <input type="checkbox" name="sections_enabled[{{ $sec['key'] }}]" value="1" @checked($sec['enabled']) class="rounded">
                                        <span>{{ $sec['label'] }}</span>
                                    </label>
                                    <div class="flex items-center gap-1">
                                        <button type="button" data-move="up" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 cursor-pointer">&uarr;</button>
                                        <button type="button" data-move="down" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 cursor-pointer">&darr;</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Social links --}}
                    <div class="pt-2 border-t border-slate-800 space-y-3">
                        <div class="text-xs font-semibold text-white">Media Sosial (otomatis terhubung ke Google `sameAs`)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach([
                                'instagram' => ['Instagram', 'https://instagram.com/username'],
                                'strava' => ['Strava', 'https://strava.com/athletes/...'],
                                'tiktok' => ['TikTok', 'https://tiktok.com/@username'],
                                'youtube' => ['YouTube', 'https://youtube.com/@channel'],
                                'threads' => ['Threads', 'https://threads.net/@username'],
                            ] as $sk => [$sl, $sph])
                                <div>
                                    <label class="block text-xs text-slate-400 mb-1">{{ $sl }}</label>
                                    <input name="social_{{ $sk }}" type="url" value="{{ old('social_'.$sk, $socials[$sk] ?? '') }}" placeholder="{{ $sph }}"
                                           class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- SEO & Google Snippet Preview --}}
                    <div class="pt-2 border-t border-slate-800 space-y-3">
                        <div>
                            <div class="text-xs font-semibold text-white">Optimasi SEO Pencarian Google</div>
                            <p class="text-xs text-slate-400 mt-0.5">Kosongkan bila ingin otomatis merangkum nama, peran, kota, bio, layanan coach/pacer, dan produkmu.</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="text-xs text-slate-300">SEO Title</label>
                                    <span class="text-xs font-mono text-slate-400" x-text="seoTitle.length + '/120'"></span>
                                </div>
                                <input name="seo_title" type="text" maxlength="120" x-model="seoTitle" value="{{ old('seo_title', $page->seo_title) }}"
                                       placeholder="Otomatis jika dikosongkan"
                                       class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="text-xs text-slate-300">SEO Description</label>
                                    <span class="text-xs font-mono text-slate-400" x-text="seoDesc.length + '/255'"></span>
                                </div>
                                <input name="seo_description" type="text" maxlength="255" x-model="seoDesc" value="{{ old('seo_description', $page->seo_description) }}"
                                       placeholder="Otomatis dari bio, layanan &amp; produk"
                                       class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                            </div>
                        </div>
                        {{-- Live Google Preview Card --}}
                        <div class="rounded-md bg-slate-950 border border-slate-800 p-4 space-y-1">
                            <div class="text-xs font-mono text-slate-400">PREVIEW HASIL PENCARIAN GOOGLE</div>
                            <div class="text-xs text-slate-300 truncate">{{ $runlinkUrl }}</div>
                            <div class="text-sm font-semibold text-sky-300 leading-snug" x-text="previewSeoTitle"></div>
                            <div class="text-xs text-slate-300 leading-relaxed line-clamp-2" x-text="previewSeoDesc"></div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer transition">
                            Simpan Pengaturan RunLink
                        </button>
                    </div>
                </form>

                {{-- Request Custom Subdomain Card (Separate Form) --}}
                <div x-show="tab === 'design'" class="rounded-lg bg-slate-900 border border-slate-800 p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
                        <div>
                            <h2 class="text-base font-semibold text-white">Subdomain Pribadi (Opsional)</h2>
                            <p class="text-xs text-slate-400 mt-0.5">Ajukan alamat singkat seperti <span class="font-mono text-slate-200">{{ $user->username }}.ruanglari.com</span> (perlu persetujuan admin).</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded text-xs font-mono border {{ $page->subdomainBadgeClass() }}">
                            {{ $page->subdomainStatusLabel() }}
                        </span>
                    </div>

                    @if($page->hasApprovedSubdomain())
                        <div class="rounded-md bg-slate-950 border border-lime-500/40 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <a href="https://{{ $page->custom_subdomain }}.ruanglari.com" target="_blank" rel="noopener noreferrer" class="font-mono font-bold text-lime-300 hover:underline">
                                https://{{ $page->custom_subdomain }}.ruanglari.com &nearr;
                            </a>
                            <form method="POST" action="{{ route('runlink.subdomain.cancel') }}" onsubmit="return confirm('Lepas subdomain ini? Halaman tetap aktif di /@{{ $user->username }}.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-300 hover:underline cursor-pointer">Lepas Subdomain</button>
                            </form>
                        </div>
                    @endif

                    @if($page->subdomain_note)
                        <div class="text-xs text-amber-300">Catatan admin: {{ $page->subdomain_note }}</div>
                    @endif

                    <form method="POST" action="{{ route('runlink.subdomain.request') }}" class="flex flex-col sm:flex-row gap-2.5">
                        @csrf
                        <div class="flex flex-1">
                            <input name="custom_subdomain" type="text" required minlength="3" maxlength="30"
                                   value="{{ old('custom_subdomain', $page->custom_subdomain ?: $user->username) }}"
                                   placeholder="nama-kamu"
                                   class="w-full px-3 py-2.5 rounded-l-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                            <span class="px-3 py-2.5 rounded-r-md bg-slate-800 border border-l-0 border-slate-700 text-xs font-mono text-slate-300 shrink-0">.ruanglari.com</span>
                        </div>
                        <button type="submit" class="px-4 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer shrink-0">
                            {{ $page->subdomain_status === 'pending' ? 'Perbarui Pengajuan' : 'Ajukan Subdomain' }}
                        </button>
                    </form>
                    <p class="text-xs text-slate-400">
                        Hanya huruf kecil, angka, dan tanda strip (`-`). Subdomain sistem/infrastruktur seperti `app`, `mail`, `www`, `ftp`, `chris`, `admin`, `bank` otomatis diblokir.
                    </p>
                </div>

                {{-- TAB 2: CUSTOM LINKS --}}
                <div x-show="tab === 'links'" x-cloak class="space-y-4">
                    <form method="POST" action="{{ route('runlink.links.store') }}" class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-3.5">
                        @csrf
                        <h2 class="text-lg font-semibold text-white">Tambah Tautan Kustom</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Jenis</label>
                                <select name="type" class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                    @foreach(\App\Models\RunLinkLink::TYPES as $tk => $tl)
                                        <option value="{{ $tk }}">{{ $tl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs text-slate-300 mb-1">Judul Tombol</label>
                                <input name="title" type="text" required maxlength="100" placeholder="Contoh: Gabung Grup Lari Pagi Senayan"
                                       class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Subjudul (Opsional)</label>
                                <input name="subtitle" type="text" maxlength="160" placeholder="Setiap Sabtu 05:30 WIB"
                                       class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">URL Tujuan (https://...)</label>
                                <input name="url" type="url" required placeholder="https://..."
                                       class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-200 cursor-pointer">
                                <input type="checkbox" name="is_highlighted" value="1" class="rounded">
                                <span>Sorot dengan warna aksen utama</span>
                            </label>
                            <button type="submit" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer">+ Tambah Tautan</button>
                        </div>
                    </form>

                    <div class="space-y-2.5">
                        @forelse($links as $link)
                            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <strong class="text-sm text-white truncate">{{ $link->title }}</strong>
                                        <span class="px-2 py-0.5 rounded text-xs font-mono bg-slate-800 text-slate-200">{{ $link->typeLabel() }}</span>
                                        <span class="px-2 py-0.5 rounded text-xs font-mono {{ $link->is_active ? 'bg-lime-950 text-lime-300' : 'bg-slate-800 text-slate-400' }}">
                                            {{ $link->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-slate-400 truncate mt-1">{{ $link->url }}</div>
                                    <div class="text-xs font-mono text-slate-300 mt-0.5">{{ number_format($link->click_count) }} klik</div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <form method="POST" action="{{ route('runlink.links.update', $link->id) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="toggle_only" value="1">
                                        <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-white cursor-pointer">{{ $link->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('runlink.links.destroy', $link->id) }}" onsubmit="return confirm('Hapus tautan ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-rose-300 cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 text-center text-xs text-slate-400">Belum ada tautan kustom.</div>
                        @endforelse
                    </div>
                </div>

                {{-- TAB: SERVICES (PAKET JASA) --}}
                <div x-show="tab === 'services'" x-cloak class="space-y-4">
                    <form method="POST" action="{{ route('runlink.services.store') }}" enctype="multipart/form-data" class="rounded-lg bg-slate-900 border border-slate-800 p-5 sm:p-6 space-y-4">
                        @csrf
                        <div>
                            <h2 class="text-lg font-semibold text-white">Tambah Layanan &amp; Jasa Berpaket</h2>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Cocok untuk cuci sepatu lari, reglue/reparasi sol, sport massage, fisioterapi, foto race, dll. Fee platform {{ number_format($serviceFeePercent ?? 5, 0) }}%. Dicek otomatis filter regex &amp; AI relevansi lari.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Nama Layanan / Usaha <span class="text-rose-400">*</span></label>
                                <input name="title" type="text" required maxlength="140" placeholder="Contoh: Cuci Sepatu Lari CleanStride"
                                       class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Kategori</label>
                                <select name="category" class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                    @foreach(\App\Models\RunLinkService::CATEGORIES as $ck => $cl)
                                        <option value="{{ $ck }}">{{ $cl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Mode Layanan</label>
                                <select name="service_mode" class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                    @foreach(\App\Models\RunLinkService::SERVICE_MODES as $mk => $ml)
                                        <option value="{{ $mk }}">{{ $ml }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Area / Kota</label>
                                <input name="service_area" type="text" maxlength="120" placeholder="Contoh: Jakarta Selatan"
                                       class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Alur Pemesanan</label>
                                <select name="booking_mode" class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                    @foreach(\App\Models\RunLinkService::BOOKING_MODES as $bk => $bl)
                                        <option value="{{ $bk }}">{{ $bl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Ringkasan Singkat</label>
                            <input name="summary" type="text" maxlength="220" placeholder="Perawatan aman untuk sepatu carbon plate, daily trainer &amp; trail."
                                   class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                        </div>

                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Deskripsi Lengkap</label>
                            <textarea name="description" rows="2" maxlength="4000" placeholder="Jelaskan prosedur, bahan aman, alamat drop-off, atau syarat pick-up..."
                                      class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white"></textarea>
                        </div>

                        {{-- Dynamic Packages --}}
                        <div class="rounded-md bg-slate-950 border border-slate-800 p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-white">Daftar Paket Harga (min 1, maks 10)</span>
                                <button type="button" @click="addSvcPackage()" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-lime-300 cursor-pointer">+ Tambah Paket</button>
                            </div>
                            <template x-for="(pkg, idx) in svcPackages" :key="idx">
                                <div class="rounded-md bg-slate-900 border border-slate-800 p-3 space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                        <input :name="'packages[' + idx + '][name]'" x-model="pkg.name" type="text" required maxlength="100" placeholder="Nama paket (mis. Deep Clean)"
                                               class="sm:col-span-5 px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                        <input :name="'packages[' + idx + '][price]'" x-model="pkg.price" type="number" required min="1000" max="25000000" step="1000" placeholder="Harga (Rp)"
                                               class="sm:col-span-3 px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                                        <input :name="'packages[' + idx + '][duration_label]'" x-model="pkg.duration_label" type="text" maxlength="60" placeholder="Durasi (mis. 2-3 hari)"
                                               class="sm:col-span-3 px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                        <button type="button" @click="removeSvcPackage(idx)" x-show="svcPackages.length > 1" class="sm:col-span-1 px-2 py-2 rounded bg-slate-950 border border-slate-800 text-xs text-rose-300 cursor-pointer">&times;</button>
                                    </div>
                                    <input :name="'packages[' + idx + '][description]'" x-model="pkg.description" type="text" maxlength="255" placeholder="Rincian singkat paket (opsional)"
                                           class="w-full px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-slate-200">
                                </div>
                            </template>
                        </div>

                        {{-- Thumbnail Dropzone --}}
                        <div>
                            <label class="block text-xs text-slate-300 mb-1.5">Foto / Sampul Layanan (Opsional, maks 3 MB &bull; otomatis WebP 70%)</label>
                            <div @dragover.prevent="svcThumbDrag = true" @dragleave.prevent="svcThumbDrag = false" @drop.prevent="onSvcThumbDrop($event)" @click="$refs.svcThumbInput.click()"
                                 :class="svcThumbDrag ? 'border-lime-400 bg-slate-800' : 'border-slate-700 bg-slate-950'"
                                 class="rounded-lg border-2 border-dashed p-3 cursor-pointer flex items-center gap-3">
                                <input x-ref="svcThumbInput" name="thumbnail" type="file" accept="image/*" class="hidden" @change="onSvcThumbFile($event.target.files[0])">
                                <template x-if="svcThumbPreview">
                                    <img :src="svcThumbPreview" alt="Preview layanan" class="w-20 h-16 rounded-md object-cover border border-slate-800 shrink-0">
                                </template>
                                <div class="text-xs text-slate-300">Tarik &amp; lepas foto layanan di sini, atau klik untuk memilih (JPG/PNG/WebP).</div>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer">+ Publikasikan Layanan</button>
                        </div>
                    </form>

                    <div class="space-y-3">
                        @forelse(($services ?? collect()) as $svc)
                            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('runlink.service', [$user->username, $svc->slug]) }}" target="_blank" class="text-sm font-bold text-white hover:text-lime-300">{{ $svc->title }}</a>
                                            <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $svc->moderationBadgeClass() }}">{{ $svc->moderationLabel() }}</span>
                                            <span class="px-2 py-0.5 rounded text-xs font-mono bg-slate-800 text-slate-200">{{ $svc->booking_mode === 'request' ? 'Ajukan Dulu' : 'Pesan Langsung' }}</span>
                                        </div>
                                        <div class="text-xs text-slate-400">
                                            {{ $svc->categoryLabel() }} &bull; {{ $svc->serviceModeLabel() }}{{ $svc->service_area ? ' ('.$svc->service_area.')' : '' }} &bull; {{ $svc->orders_count }} order
                                        </div>
                                        @if($svc->moderation_note)
                                            <div class="text-xs text-amber-300">{{ $svc->moderation_note }}</div>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <form method="POST" action="{{ route('runlink.services.update', $svc->id) }}">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="toggle_only" value="1">
                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-white cursor-pointer">{{ $svc->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('runlink.services.destroy', $svc->id) }}" onsubmit="return confirm('Hapus layanan ini dari etalase?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-rose-300 cursor-pointer">Hapus</button>
                                        </form>
                                    </div>
                                </div>

                                <div class="space-y-1.5 pt-2 border-t border-slate-800">
                                    @foreach($svc->packages as $pkg)
                                        <div class="flex items-center justify-between gap-2 text-xs bg-slate-950 border border-slate-800 rounded px-3 py-2">
                                            <div>
                                                <strong class="text-white">{{ $pkg->name }}</strong>
                                                @if($pkg->duration_label)
                                                    <span class="text-slate-400 ml-1">({{ $pkg->duration_label }})</span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-3">
                                                <span class="font-mono font-bold text-lime-300">Rp {{ number_format((int) round((float) $pkg->price), 0, ',', '.') }}</span>
                                                @if($svc->packages->count() > 1)
                                                    <form method="POST" action="{{ route('runlink.services.packages.destroy', $pkg->id) }}">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="text-rose-300 cursor-pointer">Hapus</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                    <form method="POST" action="{{ route('runlink.services.packages.store', $svc->id) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2 pt-1.5">
                                        @csrf
                                        <input name="name" type="text" required maxlength="100" placeholder="+ Nama paket baru" class="sm:col-span-5 px-2.5 py-1.5 rounded bg-slate-950 border border-slate-800 text-xs text-white">
                                        <input name="price" type="number" required min="1000" max="25000000" step="1000" placeholder="Harga (Rp)" class="sm:col-span-3 px-2.5 py-1.5 rounded bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                                        <input name="duration_label" type="text" maxlength="60" placeholder="Durasi" class="sm:col-span-2 px-2.5 py-1.5 rounded bg-slate-950 border border-slate-800 text-xs text-white">
                                        <button type="submit" class="sm:col-span-2 py-1.5 rounded bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-lime-300 cursor-pointer">Tambah</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 text-center text-xs text-slate-400">Belum ada layanan/jasa berpaket.</div>
                        @endforelse
                    </div>
                </div>

                {{-- TAB: INCOMING SERVICE ORDERS --}}
                <div x-show="tab === 'service_orders'" x-cloak class="space-y-3">
                    @forelse(($serviceOrdersIncoming ?? collect()) as $so)
                        <article class="rounded-lg bg-slate-900 border border-slate-800 p-4 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 text-xs">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono font-bold text-white">{{ $so->invoice_number }}</span>
                                        <span class="px-2 py-0.5 rounded font-mono border {{ $so->statusBadgeClass() }}">{{ $so->statusLabel() }}</span>
                                    </div>
                                    <div class="text-sm font-bold text-white">{{ $so->service_title_snapshot }} — {{ $so->package_name_snapshot }} &times; {{ $so->qty }}</div>
                                    <div class="text-slate-300">Pemesan: <strong class="text-white">{{ $so->buyer?->name ?? '-' }}</strong>{{ $so->preferred_date ? ' • Tgl: '.$so->preferred_date->format('d M Y') : '' }}</div>
                                    @if($so->pickup_address)
                                        <div class="text-slate-300">Alamat: {{ $so->pickup_address }}</div>
                                    @endif
                                    @if($so->customer_note)
                                        <div class="text-slate-400">Catatan: {{ $so->customer_note }}</div>
                                    @endif
                                    <div class="font-mono text-slate-300 pt-0.5">
                                        Total: <strong class="text-white">Rp {{ number_format((float) $so->amount, 0, ',', '.') }}</strong>
                                        &bull; Bersih: <strong class="text-lime-300">Rp {{ number_format((float) $so->seller_amount, 0, ',', '.') }}</strong>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-2 shrink-0 sm:w-52">
                                    @if($so->status === 'requested')
                                        <form method="POST" action="{{ route('runlink.service-orders.approve', $so->id) }}" class="space-y-1.5">
                                            @csrf
                                            <input name="unit_price" type="number" min="1000" max="25000000" step="1000" value="{{ (int) round((float) $so->unit_price) }}" class="w-full px-2.5 py-1.5 rounded bg-slate-950 border border-slate-800 text-xs font-mono text-white" title="Harga per unit (Rp)">
                                            <button type="submit" class="w-full py-2 rounded-md bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Setujui &amp; Kirim Tagihan</button>
                                        </form>
                                        <form method="POST" action="{{ route('runlink.service-orders.decline', $so->id) }}">
                                            @csrf
                                            <button type="submit" class="w-full py-1.5 rounded-md bg-slate-950 border border-slate-800 text-rose-300 text-xs cursor-pointer">Tolak</button>
                                        </form>
                                    @elseif(in_array($so->status, ['paid', 'in_progress'], true))
                                        <form method="POST" action="{{ route('runlink.service-orders.progress', $so->id) }}" class="space-y-1.5">
                                            @csrf
                                            @if($so->status === 'paid')
                                                <button type="submit" name="status" value="in_progress" class="w-full py-2 rounded-md bg-slate-800 text-white font-semibold text-xs cursor-pointer">Tandai Sedang Dikerjakan</button>
                                            @endif
                                            <button type="submit" name="status" value="ready" class="w-full py-2 rounded-md bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Tandai Siap Diambil / Selesai</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-xs text-slate-400">Belum ada pesanan jasa masuk.</div>
                    @endforelse
                </div>

                {{-- TAB 3: DIGITAL PRODUCTS (WITH DRAG & DROPZONE) --}}
                <div x-show="tab === 'products'" x-cloak class="space-y-4">
                    <form method="POST" action="{{ route('runlink.products.store') }}" enctype="multipart/form-data" class="rounded-lg bg-slate-900 border border-slate-800 p-5 sm:p-6 space-y-4">
                        @csrf
                        <div>
                            <h2 class="text-lg font-semibold text-white">Unggah Produk Digital / Template</h2>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Khusus konten terkait olahraga lari. Fee platform {{ number_format($feePercent, 0) }}% (isi Rp 0 untuk gratis). Otomatis dicek filter kata negatif &amp; AI relevansi lari.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs text-slate-300 mb-1">Judul Produk <span class="text-rose-400">*</span></label>
                                <input name="title" type="text" required maxlength="140" placeholder="Contoh: Template Training Log Half Marathon 12 Minggu"
                                       class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                            </div>
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Kategori</label>
                                <select name="category" class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                    @foreach(\App\Models\RunLinkDigitalProduct::CATEGORIES as $ck => $cl)
                                        <option value="{{ $ck }}">{{ $cl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Ringkasan Singkat (tampil di kartu RunLink &amp; Google)</label>
                            <input name="summary" type="text" maxlength="220" placeholder="Spreadsheet otomatis hitung pace, volume mingguan &amp; taper."
                                   class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                        </div>

                        {{-- Price with Quick Presets + Live Net Estimate --}}
                        <div class="rounded-md bg-slate-950 border border-slate-800 p-4 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label class="text-xs font-semibold text-white">Harga Jual (Rp)</label>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach([0 => 'Gratis', 15000 => '15rb', 25000 => '25rb', 49000 => '49rb', 99000 => '99rb', 149000 => '149rb'] as $pv => $pl)
                                        <button type="button" @click="prodPrice = {{ $pv }}"
                                                :class="Number(prodPrice) === {{ $pv }} ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-700 hover:text-white'"
                                                class="px-2.5 py-1 rounded border text-xs font-mono font-semibold cursor-pointer transition">{{ $pl }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                <input name="price" type="number" min="0" max="10000000" step="1000" x-model="prodPrice" required
                                       class="w-full sm:w-48 px-3 py-2 rounded-md bg-slate-900 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                                <div class="text-xs text-slate-300 font-mono">
                                    <span x-show="Number(prodPrice) <= 0">Lead magnet gratis — 0% fee</span>
                                    <span x-show="Number(prodPrice) > 0">
                                        Estimasi bersih kamu: <strong class="text-lime-300" x-text="formatIdr(netEarnings)"></strong>
                                        (setelah fee <span x-text="feePercent"></span>%)
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Deskripsi Lengkap</label>
                            <textarea name="description" rows="3" maxlength="4000" placeholder="Jelaskan isi file, siapa yang cocok memakai, manfaat untuk performa lari, dan format file..."
                                      class="w-full px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs text-slate-300 mb-1">Link Pratinjau Eksternal (Opsional, mis. Google Sheet preview / video demo)</label>
                            <input name="preview_url" type="url" placeholder="https://..."
                                   class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                        </div>

                        {{-- Drag & Dropzone: Asset File --}}
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                            <div class="md:col-span-7 space-y-1.5">
                                <label class="block text-xs font-semibold text-white">File Produk Digital <span class="text-rose-400">*</span></label>
                                <div @dragover.prevent="assetDrag = true"
                                     @dragleave.prevent="assetDrag = false"
                                     @drop.prevent="onAssetDrop($event)"
                                     @click="$refs.assetInput.click()"
                                     :class="assetDrag ? 'border-lime-400 bg-slate-800' : (assetName ? 'border-lime-500/60 bg-slate-950' : 'border-slate-700 bg-slate-950 hover:border-slate-500')"
                                     class="rounded-lg border-2 border-dashed p-5 text-center cursor-pointer transition space-y-2">
                                    <input x-ref="assetInput" name="asset_file" type="file" required
                                           accept=".pdf,.xlsx,.xls,.csv,.zip,.epub,.docx,.pptx"
                                           class="hidden"
                                           @change="setAssetFile($event.target.files[0])">

                                    <template x-if="!assetName">
                                        <div class="space-y-1.5">
                                            <div class="inline-flex w-10 h-10 rounded-lg bg-slate-900 border border-slate-800 items-center justify-center text-lime-300 font-mono text-xs font-bold">
                                                UP
                                            </div>
                                            <div class="text-xs font-semibold text-white">Tarik &amp; lepas file produk ke sini</div>
                                            <div class="text-xs text-slate-400">atau klik untuk memilih dari perangkat</div>
                                            <div class="text-[11px] font-mono text-slate-400 pt-1">
                                                PDF, XLSX, CSV, ZIP, EPUB, DOCX, PPTX &bull; Maks {{ $maxUploadMb }} MB
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="assetName">
                                        <div class="flex items-center justify-between gap-3 text-left bg-slate-900 border border-slate-800 rounded-md p-3" @click.stop>
                                            <div class="flex items-center gap-3 min-w-0">
                                                <span class="px-2 py-1 rounded bg-lime-950 text-lime-300 font-mono text-xs font-bold shrink-0" x-text="assetExt"></span>
                                                <div class="min-w-0">
                                                    <div class="text-xs font-semibold text-white truncate" x-text="assetName"></div>
                                                    <div class="text-[11px] font-mono text-slate-400" x-text="assetSize"></div>
                                                </div>
                                            </div>
                                            <button type="button" @click="clearAsset()" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-rose-950 text-rose-300 text-xs cursor-pointer shrink-0">
                                                Ganti
                                            </button>
                                        </div>
                                    </template>
                                </div>
                                <div x-show="assetError" class="text-xs text-rose-300" x-text="assetError"></div>
                            </div>

                            {{-- Drag & Dropzone: Thumbnail --}}
                            <div class="md:col-span-5 space-y-1.5">
                                <label class="block text-xs font-semibold text-white">Thumbnail Sampul (Opsional)</label>
                                <div @dragover.prevent="thumbDrag = true"
                                     @dragleave.prevent="thumbDrag = false"
                                     @drop.prevent="onThumbDrop($event)"
                                     @click="$refs.thumbInput.click()"
                                     :class="thumbDrag ? 'border-lime-400 bg-slate-800' : 'border-slate-700 bg-slate-950 hover:border-slate-500'"
                                     class="rounded-lg border-2 border-dashed p-3 text-center cursor-pointer transition min-h-[126px] flex flex-col items-center justify-center gap-2">
                                    <input x-ref="thumbInput" name="thumbnail" type="file" accept="image/*" class="hidden" @change="onThumbFile($event.target.files[0])">
                                    <template x-if="thumbPreview">
                                        <img :src="thumbPreview" alt="Preview thumbnail" class="w-full h-24 rounded-md object-cover border border-slate-800">
                                    </template>
                                    <template x-if="!thumbPreview">
                                        <div class="space-y-1">
                                            <div class="text-xs font-semibold text-white">Tarik gambar sampul</div>
                                            <div class="text-[11px] text-slate-400">JPG/PNG/WebP &bull; Maks 3 MB &bull; Otomatis WebP 70%</div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="submit" class="px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer">+ Publikasikan Produk</button>
                        </div>
                    </form>

                    <div class="space-y-2.5">
                        @forelse($products as $dp)
                            <div class="rounded-lg bg-slate-900 border border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('runlink.product', [$user->username, $dp->slug]) }}" target="_blank" class="text-sm font-bold text-white hover:text-lime-300 truncate">{{ $dp->title }}</a>
                                        <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $dp->moderationBadgeClass() }}">{{ $dp->moderationLabel() }}</span>
                                    </div>
                                    <div class="text-xs font-mono text-slate-300">
                                        {{ $dp->isFree() ? 'GRATIS' : 'Rp '.number_format((int) round((float) $dp->price), 0, ',', '.') }}
                                        &bull; {{ $dp->formattedFileSize() }}
                                        &bull; {{ $dp->sales_count }} terjual &bull; {{ $dp->download_count }} unduhan
                                    </div>
                                    @if($dp->moderation_note)
                                        <div class="text-xs text-amber-300">{{ $dp->moderation_note }}</div>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <form method="POST" action="{{ route('runlink.products.update', $dp->id) }}">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="toggle_only" value="1">
                                        <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-white cursor-pointer">{{ $dp->is_active ? 'Sembunyikan' : 'Tampilkan' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('runlink.products.destroy', $dp->id) }}" onsubmit="return confirm('Hapus produk ini dari etalase? Pembeli sebelumnya tetap bisa mengunduh file.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-rose-300 cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 text-center text-xs text-slate-400">Belum ada produk digital.</div>
                        @endforelse
                    </div>
                </div>

                {{-- TAB 4: SALES --}}
                <div x-show="tab === 'sales'" x-cloak class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-3">
                    <h2 class="text-lg font-semibold text-white">Penjualan Produk Digital Terbaru</h2>
                    @forelse($sales as $s)
                        <div class="rounded-md bg-slate-950 border border-slate-800 p-3.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-bold text-white">{{ $s->product?->title ?? '-' }}</div>
                                <div class="text-slate-400 mt-0.5">{{ $s->invoice_number }} &bull; Pembeli: {{ $s->buyer?->name ?? '-' }}</div>
                            </div>
                            <div class="text-right font-mono">
                                <div class="text-lime-300 font-bold">Bersih: Rp {{ number_format((float) $s->seller_amount, 0, ',', '.') }}</div>
                                <div class="text-slate-400">{{ $s->statusLabel() }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-xs text-slate-400 text-center py-6">Belum ada penjualan produk digital.</div>
                    @endforelse
                </div>
            </div>

            {{-- Right Column: Live Mobile Preview --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-6 space-y-4">
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-4 space-y-3">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-mono font-bold text-slate-300">LIVE PREVIEW</span>
                        <span class="font-mono text-slate-400">{{ '/@'.$user->username }}</span>
                    </div>
                    <div class="rounded-lg border border-slate-800 overflow-hidden transition-colors relative"
                         :style="previewBgStyle + ' color:' + activeTheme.text">
                        <template x-if="bgType === 'image' && bgImagePreview && bgOverlay > 0">
                            <div class="absolute inset-0 pointer-events-none" :style="'background: rgba(8,10,13,' + (bgOverlay/100) + ')'"></div>
                        </template>
                        <div class="relative p-4 space-y-3 min-h-[360px]">
                            <div class="rounded-md overflow-hidden"
                                 :class="layout === 'left' ? 'text-left' : 'text-center'"
                                 :style="'background:' + activeTheme.surface + '; border:1px solid ' + activeTheme.border">
                                <template x-if="coverPreview">
                                    <div class="w-full overflow-hidden" :style="'aspect-ratio: 3 / 1; border-bottom:1px solid ' + activeTheme.border">
                                        <img :src="coverPreview" alt="Preview cover" class="w-full h-full object-cover">
                                    </div>
                                </template>
                                <div class="p-4">
                                    <div :class="[layout === 'left' ? 'flex items-center gap-3' : 'flex flex-col items-center gap-2', (coverPreview && layout !== 'left') ? '-mt-10' : '']">
                                        <img :src="avatarPreview" alt="{{ $user->name }}" class="w-14 h-14 rounded-full object-cover shrink-0" :style="'border:3px solid ' + activeTheme.surface + '; background:' + activeTheme.surface_alt">
                                        <div>
                                            <div class="font-bold text-base leading-tight">{{ $user->name }}</div>
                                            <div class="font-mono text-xs mt-0.5" :style="'color:' + activeTheme.muted">{{ '@'.$user->username }}</div>
                                        </div>
                                    </div>
                                    <div class="text-xs font-semibold mt-2.5" x-show="headline" x-text="headline"></div>
                                    <div class="text-xs mt-1 leading-relaxed" :style="'color:' + activeTheme.muted" x-show="bio" x-text="bio"></div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <div class="px-3.5 py-2.5 text-xs font-bold text-center"
                                     :style="(btnStyle === 'outline' ? 'background:transparent; border:1px solid ' + activeTheme.accent + '; color:' + activeTheme.accent : 'background:' + activeTheme.accent + '; color:' + activeTheme.accent_fg) + '; border-radius:' + (btnStyle === 'soft' ? '12px' : '8px')">
                                    Contoh Tombol Utama (Highlight)
                                </div>
                                <div class="px-3.5 py-2.5 text-xs font-semibold text-center"
                                     :style="'background:' + activeTheme.surface + '; border:1px solid ' + activeTheme.border + '; color:' + activeTheme.text + '; border-radius:' + (btnStyle === 'soft' ? '12px' : '8px')">
                                    Contoh Tautan / Produk Digital
                                </div>
                                <div class="px-3.5 py-2.5 text-xs font-semibold text-center"
                                     :style="'background:' + activeTheme.surface + '; border:1px solid ' + activeTheme.border + '; color:' + activeTheme.text + '; border-radius:' + (btnStyle === 'soft' ? '12px' : '8px')">
                                    Marketplace &amp; Program Coach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Shareable QR Card --}}
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-4 text-center space-y-2.5">
                    <div class="text-xs font-mono font-bold text-slate-300">QR RUNLINK SIAP CETAK</div>
                    <div class="inline-block p-2.5 rounded-lg bg-white">
                        <div id="rlEditorQr"></div>
                    </div>
                    <div class="text-xs font-mono text-slate-400 break-all">{{ $runlinkUrl }}</div>
                </div>
            </aside>
        </div>
    </div>
    {{-- Interactive Crop / Zoom / Drag Modal (Avatar 1:1 & Banner 3:1) --}}
    <div x-show="cropOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/90 p-4"
         @keydown.escape.window="cropOpen = false">
        <div class="w-full max-w-xl rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-4">
            <div class="flex items-center justify-between gap-2 border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-semibold text-white" x-text="cropTarget === 'avatar' ? 'Sesuaikan Foto Profil (1:1)' : 'Sesuaikan Banner Cover (3:1)'"></h3>
                    <p class="text-xs text-slate-400 mt-0.5">Geser gambar di dalam bingkai dan atur zoom untuk mendapatkan potongan terbaik.</p>
                </div>
                <button type="button" @click="cropOpen = false" class="px-2.5 py-1 rounded-md bg-slate-800 text-xs text-slate-200 cursor-pointer">Tutup</button>
            </div>

            <div x-show="cropError" class="rounded-md bg-rose-950 border border-rose-800 px-3 py-2 text-xs text-rose-200" x-text="cropError"></div>

            <div class="flex justify-center">
                <div class="relative overflow-hidden bg-slate-950 border border-slate-700 select-none cursor-move"
                     :class="cropTarget === 'avatar' ? 'rounded-full' : 'rounded-md'"
                     :style="'width:' + cropStageW + 'px; height:' + cropStageH + 'px; touch-action:none;'"
                     @pointerdown="cropPointerDown($event)"
                     @pointermove="cropPointerMove($event)"
                     @pointerup="cropPointerUp()"
                     @pointercancel="cropPointerUp()">
                    <template x-if="cropImgW > 0">
                        <img :src="cropSrc" alt="Crop preview" draggable="false"
                             class="absolute max-w-none pointer-events-none select-none"
                             :style="cropImgStyle">
                    </template>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <label class="text-slate-300 font-medium">Zoom</label>
                    <span class="font-mono text-white" x-text="Number(cropZoom).toFixed(2) + 'x'"></span>
                </div>
                <input type="range" min="1" max="3" step="0.02" x-model.number="cropZoom" @input="clampCrop()" class="w-full">
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-800">
                <button type="button" @click="resetCrop()" class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white cursor-pointer">
                    Reset Posisi
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" @click="cropOpen = false" class="px-3.5 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-semibold text-slate-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="applyCrop()" :disabled="!cropImgW || !!cropError"
                            class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 disabled:opacity-40 text-slate-950 text-xs font-bold cursor-pointer">
                        Terapkan Crop
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var list = document.getElementById('rlSectionsList');
    if (list) {
        list.addEventListener('click', function (e) {
            var btn = e.target.closest('button[data-move]');
            if (!btn) return;
            var item = btn.closest('[data-sec-item]');
            if (!item) return;
            if (btn.getAttribute('data-move') === 'up' && item.previousElementSibling) {
                list.insertBefore(item, item.previousElementSibling);
            } else if (btn.getAttribute('data-move') === 'down' && item.nextElementSibling) {
                list.insertBefore(item.nextElementSibling, item);
            }
        });
    }

    var qrEl = document.getElementById('rlEditorQr');
    function renderQr() {
        if (qrEl && !qrEl.hasChildNodes() && typeof QRCode !== 'undefined') {
            new QRCode(qrEl, {
                text: @json($runlinkUrl),
                width: 148,
                height: 148,
                colorDark: '#101713',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    }
    renderQr();
    window.addEventListener('load', renderQr);
});
</script>
@endsection
