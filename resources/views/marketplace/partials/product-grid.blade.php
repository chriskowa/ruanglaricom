@if($products->count() > 0)
    <div data-products-total="{{ method_exists($products, 'total') ? $products->total() : $products->count() }}"
         @if(isset($gridClass))
            class="{{ $gridClass }}"
         @else
            class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-5"
            :class="typeof sidebarOpen !== 'undefined' && sidebarOpen ? 'grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-5' : 'grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-5'"
         @endif
    >
        @foreach($products as $product)
        @php
            $isWishlisted = false;
            if (auth()->check()) {
                $isWishlisted = \App\Models\Marketplace\MarketplaceWishlist::where('user_id', auth()->id())->where('product_id', $product->id)->exists();
            }
            $brandName = $product->brand ? $product->brand->name : '';
            $categoryName = $product->category ? $product->category->name : 'Gear';
            $metaHeader = $brandName ? ($brandName . ' · ' . $categoryName) : $categoryName;
            $displayPrice = $product->sale_type === 'auction'
                ? ($product->current_price ?? $product->starting_price ?? $product->price)
                : $product->price;
        @endphp
        <article class="product-card-item rl27-product-card group">

            {{-- Image Section --}}
            <a href="{{ route('marketplace.show', $product->slug) }}" class="product-card-img rl27-product-media">
                @if($product->primaryImage)
                    <img src="{{ asset('storage/' . $product->primaryImage->image_path) }}" alt="{{ $product->title }}" loading="lazy">
                @else
                    <div class="w-full h-full flex flex-col items-center justify-center" style="color: var(--rl27-muted);">
                        <span class="rl27-mono text-[11px] font-bold">No Image</span>
                    </div>
                @endif

                {{-- Single Status Tag --}}
                @if($product->sale_type === 'auction')
                    <span class="absolute top-2.5 left-2.5 z-10 px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-mono text-[10px] font-bold uppercase">
                        Lelang
                    </span>
                @elseif($product->condition == 'used')
                    <span class="rl27-tag-status rl27-tag-status--ink absolute top-2.5 left-2.5 z-10">
                        Bekas
                    </span>
                @else
                    <span class="rl27-tag-status rl27-tag-status--accent absolute top-2.5 left-2.5 z-10">
                        Baru
                    </span>
                @endif

                {{-- Wishlist Action --}}
                <button type="button"
                        onclick="event.preventDefault(); event.stopPropagation(); if(window.quickToggleWishlist) quickToggleWishlist({{ $product->id }}, this);"
                        class="absolute top-2.5 right-2.5 z-20 w-8 h-8 rounded-md border flex items-center justify-center transition cursor-pointer {{ $isWishlisted ? 'text-rose-500 border-rose-500/60' : 'text-white border-white/25 hover:border-white' }}"
                        style="background: rgba(16, 23, 19, 0.86);"
                        title="Simpan ke Wishlist"
                        aria-label="Simpan ke Wishlist">
                    <svg class="w-3.5 h-3.5 {{ $isWishlisted ? 'fill-current' : 'fill-none' }}" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </button>

                {{-- Sold Out Solid Overlay --}}
                @if($product->is_sold || $product->stock < 1)
                <div class="absolute inset-0 flex flex-col items-center justify-center z-30" style="background: rgba(16, 23, 19, 0.84);">
                    <span class="text-white font-mono font-bold text-xs tracking-wider border border-white/40 px-3 py-1 rounded uppercase" style="background: #101713;">
                        {{ $product->is_sold ? 'Terjual' : 'Habis' }}
                    </span>
                </div>
                @endif
            </a>

            {{-- Card Details --}}
            <div class="p-3.5 sm:p-4 flex flex-col flex-1 min-w-0">
                <div class="product-card-meta rl27-mono text-[10px] font-semibold mb-1.5 truncate" style="color: var(--rl27-muted);">
                    {{ $metaHeader }}
                </div>

                <h3 class="product-card-title rl27-product-title line-clamp-2 mb-3">
                    <a href="{{ route('marketplace.show', $product->slug) }}">{{ $product->title }}</a>
                </h3>

                <div class="mt-auto pt-2.5 border-t border-[var(--rl27-line)] flex items-baseline justify-between gap-2 min-w-0">
                    <div class="product-card-price rl27-product-price truncate">
                        Rp {{ number_format($displayPrice, 0, ',', '.') }}
                    </div>

                    @if($product->seller && $product->seller->city)
                    <span class="text-[11px] shrink-0 max-w-[46%] truncate text-right font-medium" style="color: var(--rl27-muted);" title="{{ $product->seller->city->name }}">
                        {{ $product->seller->city->name }}
                    </span>
                    @endif
                </div>

                @if(Auth::check() && (int) $product->user_id === (int) Auth::id())
                    <div class="mt-2.5 pt-1">
                        <a href="{{ route('marketplace.show', $product->slug) }}" class="rl27-btn rl27-btn-outline w-full" style="min-height: 34px; padding: 0 10px; font-size: 11px;">
                            Kelola Produk
                        </a>
                    </div>
                @endif
            </div>
        </article>
        @endforeach
    </div>

    {{-- Pagination --}}
    @if(method_exists($products, 'hasPages') && $products->hasPages())
        <div class="mt-10 pagination-container seller-pagination-wrapper flex justify-center">
            {{ $products->appends(request()->query())->links() }}
        </div>
    @endif
@else
    <div class="empty-state-box rl27-tool-card text-center max-w-md mx-auto my-8 py-12">
        <h3 class="text-lg font-bold mb-1.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">Belum Ada Produk</h3>
        <p class="text-xs sm:text-sm mb-6 leading-relaxed" style="color: var(--rl27-secondary);">
            Produk dengan filter yang Anda pilih belum tersedia. Coba sesuaikan kata kunci atau pasang listing gear Anda.
        </p>
        <a href="{{ auth()->check() ? route('marketplace.seller.products.create') : route('login', ['redirect' => route('marketplace.seller.products.create')]) }}" class="rl27-btn rl27-btn-primary">
            <span>+ Jual Gear Anda</span>
        </a>
    </div>
@endif
