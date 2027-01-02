@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', $product->title . ' — RuangLari Market')
@section('meta_title', $product->title . ' | Verified Running Gear')
@section('meta_description', Str::limit(strip_tags($product->description), 160))

@section('content')
@php
    $displayPrice = $product->sale_type === 'auction'
        ? ($product->current_price ?? $product->starting_price ?? $product->price)
        : $product->price;
@endphp
<div class="rl27-page min-h-screen pt-0 pb-20"
     x-data="{
         activeImage: '{{ $product->primaryImage ? asset('storage/' . $product->primaryImage->image_path) : ($product->images->first() ? asset('storage/' . $product->images->first()->image_path) : '') }}',
         qty: 1,
         wishlisted: false,
         lightboxOpen: false,
         lightboxIndex: 0,
         reportOpen: false,
         reportSubmitting: false,
         reportReason: 'scam',
         reportDetails: '',
         reportContact: '',
         reportFeedback: '',
         reportFeedbackType: 'success',
         async submitReport() {
             this.reportFeedback = '';
             if (!this.reportDetails || this.reportDetails.trim().length < 10) {
                 this.reportFeedbackType = 'error';
                 this.reportFeedback = 'Tuliskan kronologi singkat minimal 10 karakter.';
                 return;
             }
             this.reportSubmitting = true;
             try {
                 const res = await fetch('{{ route('marketplace.report', $product->slug) }}', {
                     method: 'POST',
                     headers: {
                         'Content-Type': 'application/json',
                         'Accept': 'application/json',
                         'X-CSRF-TOKEN': '{{ csrf_token() }}'
                     },
                     body: JSON.stringify({
                         reason: this.reportReason,
                         details: this.reportDetails,
                         reporter_contact: this.reportContact
                     })
                 });
                 const data = await res.json();
                 if (res.ok && data.success) {
                     this.reportFeedbackType = 'success';
                     this.reportFeedback = data.message || 'Laporan berhasil dikirim.';
                     this.reportDetails = '';
                 } else {
                     this.reportFeedbackType = 'error';
                     this.reportFeedback = data.message || 'Gagal mengirim laporan. Periksa kembali isian kamu.';
                 }
             } catch (e) {
                 this.reportFeedbackType = 'error';
                 this.reportFeedback = 'Koneksi bermasalah. Coba kirim ulang beberapa saat lagi.';
             } finally {
                 this.reportSubmitting = false;
             }
         },
         imagesList: [
             @foreach($product->images as $img)
                 '{{ asset('storage/' . $img->image_path) }}',
             @endforeach
         ],
         openLightbox(src) {
             const foundIdx = this.imagesList.indexOf(src);
             this.lightboxIndex = foundIdx !== -1 ? foundIdx : 0;
             this.lightboxOpen = true;
         },
         closeLightbox() {
             this.lightboxOpen = false;
         },
         nextImage() {
             if (this.imagesList.length > 0) {
                 this.lightboxIndex = (this.lightboxIndex + 1) % this.imagesList.length;
                 this.activeImage = this.imagesList[this.lightboxIndex];
             }
         },
         prevImage() {
             if (this.imagesList.length > 0) {
                 this.lightboxIndex = (this.lightboxIndex - 1 + this.imagesList.length) % this.imagesList.length;
                 this.activeImage = this.imagesList[this.lightboxIndex];
             }
         }
     }"
     @keydown.escape.window="closeLightbox(); reportOpen = false;"
     @keydown.arrow-right.window="lightboxOpen && nextImage()"
     @keydown.arrow-left.window="lightboxOpen && prevImage()">

    {{-- COMPACT EDITORIAL MASTHEAD --}}
    <section class="rl27-tool-masthead" style="padding: 24px 0;">
        <div class="rl27-container flex flex-wrap items-center justify-between gap-4">
            <nav class="rl27-tool-crumb mb-0" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('marketplace.index') }}">Marketplace</a>
                <span>/</span>
                <a href="{{ route('marketplace.index', ['category' => optional($product->category)->slug]) }}">{{ $product->category ? $product->category->name : 'Gear' }}</a>
                <span>/</span>
                <strong class="truncate max-w-[180px] sm:max-w-xs">{{ $product->title }}</strong>
            </nav>

            <a href="{{ route('marketplace.index') }}" class="rl27-btn rl27-btn-hero-outline" style="min-height: 38px; padding: 0 14px; font-size: 12px;">
                <span>&lt;- Kembali ke Katalog</span>
            </a>
        </div>
    </section>

    <div class="rl27-container pt-8">
        {{-- Main Product Layout Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 mb-16 items-start">

            {{-- Left Column: Sticky Gallery --}}
            <div class="lg:col-span-6 rl27-sticky-aside space-y-3">
                <div class="relative aspect-square w-full rounded-lg overflow-hidden border border-[var(--rl27-line)] group flex items-center justify-center cursor-zoom-in"
                     style="background: var(--rl27-card-2);"
                     @click="openLightbox(activeImage)">
                    @if($product->primaryImage || $product->images->count() > 0)
                        <img :src="activeImage"
                             alt="{{ $product->title }}"
                             class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center" style="color: var(--rl27-muted);">
                            <span class="rl27-mono text-xs font-bold">Gambar Tidak Tersedia</span>
                        </div>
                    @endif

                    {{-- Top Left Badges --}}
                    <div class="absolute top-3.5 left-3.5 flex flex-col gap-1.5 z-10">
                        @if($product->condition === 'new')
                            <span class="rl27-tag-status rl27-tag-status--accent">Baru</span>
                        @else
                            <span class="rl27-tag-status rl27-tag-status--ink">Bekas</span>
                        @endif

                        @if($product->is_sold)
                            <span class="px-2.5 py-1 rounded bg-rose-600 text-white font-mono text-[10px] font-bold uppercase">
                                Terjual
                            </span>
                        @endif

                        @if($product->sale_type === 'auction')
                            <span class="px-2.5 py-1 rounded bg-amber-400 text-slate-950 font-mono text-[10px] font-bold uppercase">
                                Lelang
                            </span>
                        @endif

                        @if($product->fulfillment_mode === 'consignment')
                            <span class="rl27-tag-status rl27-tag-status--ink">Titip Jual Resmi</span>
                        @endif

                        @if($product->isFeaturedActive())
                            <span class="rl27-tag-status rl27-tag-status--accent">Featured</span>
                        @endif
                    </div>

                    {{-- Top Right Share Action --}}
                    <div class="absolute top-3.5 right-3.5 flex items-center gap-2 z-10" @click.stop>
                        <button type="button"
                                @click="window.openShareModal ? window.openShareModal('{{ addslashes($product->title) }}', '{{ route('marketplace.show', $product->slug) }}') : (navigator.clipboard.writeText(window.location.href) && alert('Link produk disalin!'))"
                                class="w-9 h-9 rounded-md border border-white/25 text-white flex items-center justify-center transition cursor-pointer hover:border-white"
                                style="background: rgba(16, 23, 19, 0.86);"
                                title="Bagikan Produk"
                                aria-label="Bagikan Produk">
                            <i class="fas fa-share-alt text-xs"></i>
                        </button>
                    </div>

                    {{-- Bottom Right Zoom Label --}}
                    <div class="absolute bottom-3.5 right-3.5 z-10 pointer-events-none">
                        <span class="px-2.5 py-1 rounded border border-white/25 text-white font-mono text-[10px] font-bold uppercase" style="background: rgba(16, 23, 19, 0.86);">
                            Perbesar Foto
                        </span>
                    </div>
                </div>

                {{-- Thumbnails --}}
                @if($product->images && $product->images->count() > 1)
                    <div class="flex items-center gap-2.5 overflow-x-auto pb-1 scrollbar-none">
                        @foreach($product->images as $img)
                            <button type="button"
                                    @click="activeImage = '{{ asset('storage/' . $img->image_path) }}'"
                                    class="w-20 h-20 rounded-md overflow-hidden border-2 transition-all shrink-0 cursor-pointer"
                                    style="background: var(--rl27-card-2);"
                                    :style="activeImage === '{{ asset('storage/' . $img->image_path) }}' ? 'border-color: var(--rl27-accent-text); opacity: 1;' : 'border-color: var(--rl27-line); opacity: 0.72;'">
                                <img src="{{ asset('storage/' . $img->image_path) }}" alt="Thumbnail produk" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right Column: Specs, Seller & Checkout --}}
            <div class="lg:col-span-6 space-y-5">

                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--rl27-line)] pb-4">
                    <span class="rl27-tool-row-tag">
                        {{ $product->brand ? $product->brand->name : 'Genuine Gear' }} · {{ $product->category ? $product->category->name : 'Running' }}
                    </span>
                    <span class="rl27-mono text-[11px]" style="color: var(--rl27-muted);">
                        {{ number_format($product->views_count ?? 0) }} dilihat
                    </span>
                </div>

                <h1 class="text-2xl sm:text-4xl font-bold leading-tight" style="font-family: var(--rl27-display); color: var(--rl27-text); letter-spacing: -0.035em;">
                    {{ $product->title }}
                </h1>

                {{-- Price Box --}}
                <div class="rl27-tool-card space-y-3">
                    <div class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-muted);">
                        {{ $product->sale_type === 'auction' ? 'Current Bid (Penawaran Tertinggi)' : 'Harga Listing' }}
                    </div>

                    <div class="text-3xl sm:text-4xl font-bold font-mono tabular-nums" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                        Rp {{ number_format($displayPrice, 0, ',', '.') }}
                    </div>

                    @if($product->is_sold)
                        <div class="pt-3 border-t border-[var(--rl27-line)] text-rose-500 text-xs font-bold uppercase font-mono">
                            Item ini sudah terjual {{ $product->sold_channel ? '(' . strtoupper($product->sold_channel) . ')' : '' }}
                        </div>
                    @elseif($product->stock > 0)
                        <div class="pt-3 border-t border-[var(--rl27-line)] flex items-center justify-between text-xs font-semibold">
                            @if($product->isReservedByOther())
                                <span class="text-amber-500 flex items-center gap-1.5 font-bold">
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                    Sedang Diproses Pembeli Lain (Sisa {{ $product->getReservationRemainingMinutes() }} Menit)
                                </span>
                            @else
                                <span class="flex items-center gap-1.5 font-bold" style="color: var(--rl27-text);">
                                    <span class="w-2 h-2 rounded-full" style="background: var(--rl27-accent-text);"></span>
                                    Stok Siap Kirim ({{ $product->stock }} Unit)
                                </span>
                            @endif
                            @if(optional($product->seller)->city)
                                <span style="color: var(--rl27-muted);">
                                    {{ $product->seller->city->name }}
                                </span>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Auction Info --}}
                @if($product->sale_type === 'auction' && !$product->is_sold)
                    <div class="p-4 rounded-lg bg-amber-500/10 border border-amber-500/30 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-amber-500 uppercase font-mono font-bold">Status Lelang</span>
                            <span class="font-semibold font-mono" style="color: var(--rl27-text);">Kelipatan Bid: Rp {{ number_format($product->min_increment ?? 50000, 0, ',', '.') }}</span>
                        </div>
                        @if($product->auction_end_at)
                            <p class="text-xs" style="color: var(--rl27-secondary);">
                                Berakhir pada: <strong style="color: var(--rl27-text);">{{ $product->auction_end_at->format('d M Y, H:i') }} WIB</strong>
                            </p>
                        @endif
                    </div>
                @endif

                {{-- Key Specifications Grid --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div class="rl27-surface-sub p-3.5">
                        <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Kondisi</span>
                        <span class="block text-sm font-bold mt-1" style="color: var(--rl27-text);">{{ $product->condition === 'new' ? 'Baru' : 'Bekas' }}</span>
                    </div>

                    <div class="rl27-surface-sub p-3.5">
                        <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Ukuran / Size</span>
                        <span class="block text-sm font-bold font-mono mt-1" style="color: var(--rl27-text);">{{ $product->size ?: '-' }}</span>
                        @if(!empty($product->meta_data['shoe_sizes']))
                            <div class="flex flex-wrap gap-1 mt-2 pt-2 border-t border-[var(--rl27-line)]">
                                @if(!empty($product->meta_data['shoe_sizes']['us']))
                                    <span class="rl27-tool-row-tag">US {{ $product->meta_data['shoe_sizes']['us'] }}</span>
                                @endif
                                @if(!empty($product->meta_data['shoe_sizes']['uk']))
                                    <span class="rl27-tool-row-tag">UK {{ $product->meta_data['shoe_sizes']['uk'] }}</span>
                                @endif
                                @if(!empty($product->meta_data['shoe_sizes']['eu']))
                                    <span class="rl27-tool-row-tag">EU {{ $product->meta_data['shoe_sizes']['eu'] }}</span>
                                @endif
                                @if(!empty($product->meta_data['shoe_sizes']['cm']))
                                    <span class="rl27-tool-row-tag">{{ $product->meta_data['shoe_sizes']['cm'] }} CM</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="rl27-surface-sub p-3.5">
                        <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Brand</span>
                        <span class="block text-sm font-bold mt-1 truncate" style="color: var(--rl27-text);">{{ optional($product->brand)->name ?: '-' }}</span>
                    </div>

                    <div class="rl27-surface-sub p-3.5">
                        <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Kategori</span>
                        <span class="block text-sm font-bold mt-1 truncate" style="color: var(--rl27-text);">{{ optional($product->category)->name ?: '-' }}</span>
                    </div>

                    <div class="rl27-surface-sub p-3.5">
                        <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Tipe Gear</span>
                        <span class="block text-sm font-bold mt-1 truncate" style="color: var(--rl27-text);">{{ $product->type ?: 'Running Gear' }}</span>
                    </div>

                    <div class="rl27-surface-sub p-3.5">
                        <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Lokasi Seller</span>
                        <span class="block text-sm font-bold mt-1 truncate" style="color: var(--rl27-text);">{{ optional(optional($product->seller)->city)->name ?: 'Indonesia' }}</span>
                    </div>
                </div>

                {{-- Confirmed Fraud Warning --}}
                @if(!empty($sellerTrust['confirmed_fraud']))
                    <div class="p-4 rounded-lg bg-rose-600 text-white space-y-1">
                        <div class="text-xs font-bold uppercase font-mono">Peringatan Keamanan Tinggi</div>
                        <p class="text-xs leading-relaxed">
                            Akun atau nomor WhatsApp penjual ini memiliki laporan penipuan terkonfirmasi. Jangan lakukan transfer langsung ke penjual ini.
                        </p>
                    </div>
                @endif

                {{-- Seller Profile & Real Trust Signals Card --}}
                <div class="rl27-tool-card p-4 space-y-3.5">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-full overflow-hidden border border-[var(--rl27-line-strong)] shrink-0" style="background: var(--rl27-card-2);">
                                <img src="{{ optional($product->seller)->avatar_url }}"
                                     alt="{{ optional($product->seller)->name ?? 'Seller' }}"
                                     class="w-full h-full object-cover">
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold" style="color: var(--rl27-text);">{{ optional($product->seller)->name ?? 'Runner' }}</p>
                                    @if(!empty($sellerTrust['strava_connected']))
                                        <span class="rl27-tag-status rl27-tag-status--accent">Strava Terhubung</span>
                                    @elseif(!empty($sellerTrust['is_new_account']))
                                        <span class="px-2 py-0.5 rounded bg-amber-500 text-slate-950 font-mono text-[10px] font-bold uppercase">Akun Baru</span>
                                    @endif
                                </div>
                                <p class="text-xs mt-0.5" style="color: var(--rl27-muted);">
                                    {{ optional(optional($product->seller)->city)->name ?: 'Indonesia' }}
                                    @if(!empty($sellerTrust['member_since']))
                                        · Anggota sejak {{ $sellerTrust['member_since'] }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if($product->seller)
                            <a href="{{ route('marketplace.seller.store', $product->seller->username ?: $product->seller->id) }}"
                               class="rl27-btn rl27-btn-outline shrink-0" style="min-height: 36px; padding: 0 12px; font-size: 12px;">
                                Profil Seller
                            </a>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-3 border-t border-[var(--rl27-line)] text-xs">
                        <div>
                            <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">WhatsApp</span>
                            <span class="font-semibold" style="color: var(--rl27-text);">{{ !empty($sellerTrust['has_wa']) ? 'Terdata' : 'Belum Ada' }}</span>
                        </div>
                        <div>
                            <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Produk Aktif</span>
                            <span class="font-semibold font-mono" style="color: var(--rl27-text);">{{ $sellerTrust['active_listings'] ?? 0 }}</span>
                        </div>
                        <div>
                            <span class="block rl27-mono text-[10px]" style="color: var(--rl27-muted);">Escrow Selesai</span>
                            <span class="font-semibold font-mono" style="color: var(--rl27-text);">{{ $sellerTrust['completed_sales'] ?? 0 }}</span>
                        </div>
                    </div>
                </div>

                {{-- Hybrid Primary Actions: Direct WA First + Optional Escrow --}}
                @if(!$product->is_sold && $product->stock > 0)
                    <div class="space-y-3 pt-1">
                        @if(auth()->check() && auth()->id() === $product->user_id)
                            <div class="rl27-surface-sub p-4 text-center">
                                <span class="text-xs" style="color: var(--rl27-secondary);">Ini adalah listing produk milik Anda sendiri.</span>
                                <div class="mt-2">
                                    <a href="{{ route('marketplace.seller.products.edit', $product->id) }}" class="text-xs font-bold hover:underline" style="color: var(--rl27-accent-text);">
                                        Edit Produk Ini -&gt;
                                    </a>
                                </div>
                            </div>
                        @else
                            @if(!empty($sellerTrust['wa_url']) && empty($sellerTrust['confirmed_fraud']))
                                <a href="{{ $sellerTrust['wa_url'] }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="rl27-btn rl27-btn-primary w-full">
                                    Chat Penjual via WhatsApp (0% Potongan)
                                </a>
                            @endif

                            @auth
                                @if($product->isReservedByOther())
                                    <div class="p-3.5 rounded-lg bg-amber-500/10 border border-amber-500/30 space-y-1">
                                        <div class="text-xs font-bold text-amber-500 uppercase font-mono">
                                            Sedang Dalam Proses Escrow Pembeli Lain
                                        </div>
                                        <p class="text-xs leading-relaxed" style="color: var(--rl27-secondary);">
                                            Sisa waktu reservasi checkout: <strong style="color: var(--rl27-text);">{{ $product->getReservationRemainingMinutes() }} menit</strong>.
                                        </p>
                                    </div>
                                @else
                                    <div class="flex flex-col sm:flex-row gap-2.5">
                                        <form method="POST" action="{{ route('marketplace.checkout.init') }}" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <button type="submit" class="rl27-btn {{ !empty($sellerTrust['wa_url']) && empty($sellerTrust['confirmed_fraud']) ? 'rl27-btn-outline' : 'rl27-btn-primary' }} w-full">
                                                Beli Aman via Escrow (Opsional)
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('marketplace.cart.add-product', $product->id) }}">
                                            @csrf
                                            <button type="submit" class="rl27-btn rl27-btn-outline w-full sm:w-auto" style="padding: 0 16px;">
                                                + Keranjang
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            @else
                                <a href="{{ route('login', ['redirect' => route('marketplace.show', $product->slug)]) }}" class="rl27-btn rl27-btn-outline w-full">
                                    Beli Aman via Escrow (Perlu Login)
                                </a>
                            @endauth

                            {{-- Adaptive 1-line Safety Warning + Report Trigger --}}
                            <div class="p-3.5 rounded-lg border text-xs leading-relaxed space-y-2 {{ !empty($sellerTrust['confirmed_fraud']) ? 'bg-rose-500/10 border-rose-500' : (!empty($sellerTrust['is_high_risk']) ? 'bg-amber-500/10 border-amber-500/40' : 'border-[var(--rl27-line)]') }}"
                                 @if(empty($sellerTrust['is_high_risk'])) style="background: var(--rl27-card);" @endif>
                                <p style="color: var(--rl27-secondary);">
                                    @if(!empty($sellerTrust['confirmed_fraud']))
                                        <strong class="text-rose-400">Hati-hati:</strong> Jangan transfer dana langsung. Laporkan bila menemukan aktivitas mencurigakan.
                                    @elseif(!empty($sellerTrust['high_price']) || !empty($sellerTrust['is_new_account']) || empty($sellerTrust['strava_connected']))
                                        <strong style="color: var(--rl27-text);">Tips aman:</strong> Untuk barang di atas Rp 500rb, akun baru, atau belum terhubung Strava, utamakan COD di tempat ramai atau gunakan Escrow RuangLari.
                                    @else
                                        <strong style="color: var(--rl27-text);">Transaksi langsung:</strong> Pembelian langsung via WA menjadi kesepakatan pembeli dan penjual. Gunakan Escrow bila ingin proteksi dana.
                                    @endif
                                </p>
                                <div class="flex items-center justify-between gap-3 pt-1">
                                    <a href="{{ route('marketplace.policy') }}" class="font-semibold hover:underline" style="color: var(--rl27-muted);">
                                        Kebijakan &amp; Panduan Aman
                                    </a>
                                    <button type="button"
                                            @click="reportOpen = true; reportFeedback = '';"
                                            class="font-bold text-rose-400 hover:underline bg-transparent border-0 cursor-pointer p-0">
                                        Laporkan Iklan / Penjual
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Product Description --}}
                <div class="rl27-tool-card space-y-3">
                    <h2 class="rl27-mono text-[11px] font-bold border-b border-[var(--rl27-line)] pb-3" style="color: var(--rl27-text);">
                        Deskripsi &amp; Detail Produk
                    </h2>
                    <div class="text-sm leading-relaxed whitespace-pre-line" style="color: var(--rl27-secondary);">
                        {{ $product->description }}
                    </div>
                </div>
            </div>
        </div>

        {{-- Related Products --}}
        @if(isset($relatedProducts) && $relatedProducts->count() > 0)
            <div class="mt-16 pt-10 border-t border-[var(--rl27-line)]">
                <div class="flex items-end justify-between mb-6 gap-4">
                    <div>
                        <span class="rl27-eyebrow">Koleksi Terkait</span>
                        <h2 class="text-2xl sm:text-3xl font-bold mt-2" style="font-family: var(--rl27-display); color: var(--rl27-text); letter-spacing: -0.03em;">
                            Gear Serupa Lainnya
                        </h2>
                    </div>
                    <a href="{{ route('marketplace.index', ['category' => optional($product->category)->slug]) }}" class="rl27-mono text-xs font-bold hover:underline" style="color: var(--rl27-accent-text);">
                        Lihat Semua -&gt;
                    </a>
                </div>

                @include('marketplace.partials.product-grid', [
                    'products' => $relatedProducts,
                    'gridClass' => 'grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-5'
                ])
            </div>
        @endif
    </div>

    {{-- Fullscreen Solid Lightbox Modal --}}
    <div x-show="lightboxOpen"
         x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex flex-col justify-between p-4 sm:p-6 select-none"
         style="background: rgba(10, 17, 13, 0.96);"
         @click.self="closeLightbox()">

        <div class="flex items-center justify-between z-10">
            <div class="flex items-center gap-3">
                <span class="px-3 py-1 rounded-md border border-white/20 text-white text-xs font-mono font-bold" style="background: #18221c;">
                    <span x-text="lightboxIndex + 1"></span> / <span x-text="imagesList.length || 1"></span>
                </span>
                <span class="text-xs font-bold text-white truncate max-w-[200px] sm:max-w-md">
                    {{ $product->title }}
                </span>
            </div>

            <button type="button" @click="closeLightbox()"
                    class="w-10 h-10 rounded-md border border-white/25 hover:border-white text-white flex items-center justify-center transition cursor-pointer"
                    style="background: #18221c;"
                    title="Tutup (ESC)"
                    aria-label="Tutup Lightbox">
                &times;
            </button>
        </div>

        <div class="relative my-auto flex items-center justify-center max-h-[75vh] w-full">
            <button type="button"
                    x-show="imagesList.length > 1"
                    @click.stop="prevImage()"
                    class="absolute left-2 sm:left-6 z-20 w-11 h-11 rounded-md border border-white/25 hover:border-white text-white flex items-center justify-center transition cursor-pointer"
                    style="background: #18221c;"
                    title="Foto Sebelumnya">
                &lt;-
            </button>

            <div class="max-w-4xl max-h-[72vh] rounded-lg overflow-hidden flex items-center justify-center p-2">
                <img :src="imagesList[lightboxIndex] || activeImage"
                     :alt="'Foto ' + (lightboxIndex + 1)"
                     class="max-w-full max-h-[70vh] object-contain rounded-md">
            </div>

            <button type="button"
                    x-show="imagesList.length > 1"
                    @click.stop="nextImage()"
                    class="absolute right-2 sm:right-6 z-20 w-11 h-11 rounded-md border border-white/25 hover:border-white text-white flex items-center justify-center transition cursor-pointer"
                    style="background: #18221c;"
                    title="Foto Berikutnya">
                -&gt;
            </button>
        </div>

        <div class="flex items-center justify-center gap-2 overflow-x-auto py-2 z-10 scrollbar-none">
            <template x-for="(imgSrc, idx) in imagesList" :key="idx">
                <button type="button"
                        @click="lightboxIndex = idx"
                        class="w-14 h-14 rounded-md overflow-hidden border-2 transition-all shrink-0 cursor-pointer"
                        style="background: #18221c;"
                        :style="lightboxIndex === idx ? 'border-color: #d5ff58; opacity: 1;' : 'border-color: #26352c; opacity: 0.6;'">
                    <img :src="imgSrc" alt="Thumb" class="w-full h-full object-cover">
                </button>
            </template>
        </div>
    </div>
    {{-- Report Listing / Seller Modal --}}
    <div x-show="reportOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         style="background: rgba(10, 17, 13, 0.88);"
         @click.self="reportOpen = false">
        <div class="w-full max-w-md rounded-lg border border-[var(--rl27-line-strong)] p-6 space-y-4"
             style="background: var(--rl27-card); color: var(--rl27-text);"
             role="dialog"
             aria-modal="true"
             aria-labelledby="mp-report-title">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 id="mp-report-title" class="text-lg font-bold" style="color: var(--rl27-text);">Laporkan Iklan / Penjual</h3>
                    <p class="text-xs mt-1" style="color: var(--rl27-muted);">
                        Laporan akan ditinjau admin RuangLari. Nomor yang terbukti menipu akan ditandai dan dibatasi dari listing baru.
                    </p>
                </div>
                <button type="button" @click="reportOpen = false" class="text-xl leading-none bg-transparent border-0 cursor-pointer" style="color: var(--rl27-muted);" aria-label="Tutup">&times;</button>
            </div>

            <form @submit.prevent="submitReport()" class="space-y-3">
                <div>
                    <label for="mp-report-reason" class="block text-xs font-semibold mb-1.5" style="color: var(--rl27-secondary);">Alasan Laporan</label>
                    <select id="mp-report-reason" x-model="reportReason" class="rl27-tool-field w-full">
                        @foreach($reportReasons as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="mp-report-details" class="block text-xs font-semibold mb-1.5" style="color: var(--rl27-secondary);">Kronologi / Bukti Singkat</label>
                    <textarea id="mp-report-details"
                              x-model="reportDetails"
                              rows="3"
                              placeholder="Contoh: meminta transfer di luar aplikasi dan menolak video call barang asli."
                              class="rl27-tool-field w-full"></textarea>
                </div>

                <div>
                    <label for="mp-report-contact" class="block text-xs font-semibold mb-1.5" style="color: var(--rl27-secondary);">Kontak Pelapor (Opsional)</label>
                    <input id="mp-report-contact"
                           type="text"
                           x-model="reportContact"
                           placeholder="WhatsApp atau email untuk konfirmasi admin"
                           class="rl27-tool-field w-full">
                </div>

                <template x-if="reportFeedback">
                    <div class="p-3 rounded-md text-xs font-medium border"
                         :class="reportFeedbackType === 'success' ? 'border-lime-400 text-lime-400 bg-slate-900' : 'border-rose-500 text-rose-400 bg-slate-900'"
                         x-text="reportFeedback"></div>
                </template>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="reportOpen = false" class="rl27-btn rl27-btn-outline" style="min-height: 40px; padding: 0 14px;">
                        Tutup
                    </button>
                    <button type="submit" :disabled="reportSubmitting" class="rl27-btn rl27-btn-primary" style="min-height: 40px; padding: 0 16px;">
                        <span x-text="reportSubmitting ? 'Mengirim...' : 'Kirim Laporan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('marketplace.partials.share-modal')
@endsection
