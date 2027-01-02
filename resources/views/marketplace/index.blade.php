@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', 'Marketplace Perlengkapan Lari — RuangLari')
@section('meta_title', 'Marketplace Perlengkapan Lari — RuangLari')
@section('meta_description', 'Jual beli perlengkapan lari original, sepatu lari, jam GPS, jersey, dan slot lomba terpercaya dengan proteksi rekening bersama (escrow) komunitas pelari Indonesia.')
@section('meta_keywords', 'marketplace lari, sepatu lari bekas, running gear indonesia, titip jual sepatu lari, Garmin second, Nike Vaporfly, Adidas Adizero, slot marathon')
@section('og_type', 'website')
@section('og_title', 'Marketplace RuangLari')
@section('og_description', 'Temukan sepatu lari original, jam GPS, jersey, dan aksesori lari berkualitas dari komunitas pelari.')
@section('canonical_url', route('marketplace.index'))

@push('structured_data')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@type": "WebSite",
  "name": "RuangLari Market",
  "url": "{{ route('marketplace.index') }}",
  "potentialAction": {
    "@@type": "SearchAction",
    "target": "{{ route('marketplace.index') }}?search={search_term_string}",
    "query-input": "required name=search_term_string"
  }
}
</script>
@endpush

@section('content')
<div id="marketplace-container"
     x-data="{ sidebarOpen: window.innerWidth >= 1024 }"
     class="rl27-page min-h-screen pt-0 pb-20">

    {{-- EDITORIAL MASTHEAD --}}
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <strong>Marketplace</strong>
            </nav>

            <div class="rl27-tool-masthead-grid">
                <div class="max-w-2xl">
                    <h1>Running Gear <span class="accent">Marketplace.</span></h1>
                    <p>
                        Pasang gratis dengan 0% potongan untuk transaksi langsung via WhatsApp antar pelari, atau gunakan Rekber Escrow opsional untuk pembelian bernilai tinggi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('marketplace.policy') }}" class="rl27-btn rl27-btn-hero-outline" style="min-height: 44px; padding: 0 16px;">
                        <span>Proteksi Escrow</span>
                    </a>

                    <a href="{{ route('marketplace.cart.index') }}" class="rl27-btn rl27-btn-hero-outline relative" style="min-height: 44px; padding: 0 16px;">
                        <span>Keranjang</span>
                        <span id="market-cart-badge" class="min-w-[20px] h-[20px] px-1.5 rounded text-[11px] font-mono font-bold flex items-center justify-center hidden" style="background: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">0</span>
                    </a>

                    <a href="{{ auth()->check() ? route('marketplace.seller.products.create') : route('login', ['redirect' => route('marketplace.seller.products.create')]) }}"
                       class="rl27-btn rl27-btn-hero" style="min-height: 44px;">
                        <span>+ Jual Gear</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- HORIZONTAL CATEGORY SUBNAV --}}
    <div class="rl27-market-subnav">
        <div class="rl27-container">
            <nav class="flex items-center gap-6 overflow-x-auto scrollbar-none" aria-label="Kategori Marketplace">
                @php $currentCat = request('category', ''); @endphp
                <button type="button" onclick="selectCategoryChip('')" data-category=""
                        class="cat-chip-btn rl27-market-cat {{ empty($currentCat) ? 'active-cat' : '' }}">
                    Semua Gear
                </button>
                @foreach($categories as $cat)
                <button type="button" onclick="selectCategoryChip('{{ $cat->slug }}')" data-category="{{ $cat->slug }}"
                        class="cat-chip-btn rl27-market-cat {{ $currentCat == $cat->slug ? 'active-cat' : '' }}">
                    {{ $cat->name }}
                </button>
                @endforeach
            </nav>
        </div>
    </div>

    {{-- STICKY FILTER & SEARCH TOOLBAR --}}
    <div class="rl27-market-toolbar mb-6">
        <div class="rl27-container flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 w-full sm:w-auto flex-grow max-w-lg">
                <button type="button"
                        @click="sidebarOpen = !sidebarOpen"
                        class="rl27-btn rl27-btn-outline shrink-0"
                        style="min-height: 40px; padding: 0 14px; font-size: 12px;">
                    <span>Filter</span>
                </button>

                <div class="relative flex-grow">
                    <input type="text"
                           id="search-top"
                           placeholder="Cari Vaporfly, Adizero, Garmin, Coros, Jersey..."
                           class="rl27-tool-field pr-8"
                           style="min-height: 40px;">
                    <button type="button" id="clear-search-btn" aria-label="Hapus pencarian" class="absolute inset-y-0 right-0 pr-3 flex items-center hidden cursor-pointer bg-transparent border-0" style="color: var(--rl27-muted);">
                        &times;
                    </button>
                </div>
            </div>

            <div class="flex items-center gap-3 w-full sm:w-auto shrink-0 justify-between sm:justify-end">
                <div class="rl27-mono text-xs font-bold" style="color: var(--rl27-text);" id="results-count-label">
                    {{ $products->total() }} Produk
                </div>

                <div class="flex items-center gap-2">
                    <label for="sort-select-top" class="text-xs hidden sm:inline" style="color: var(--rl27-muted);">Urutkan:</label>
                    <select id="sort-select-top" class="rl27-tool-field cursor-pointer" style="min-height: 40px; width: auto;">
                        <option value="latest">Terbaru</option>
                        <option value="price_asc">Harga Terendah</option>
                        <option value="price_desc">Harga Tertinggi</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- MAIN CATALOG LAYOUT --}}
    <div class="rl27-container flex flex-col lg:flex-row gap-7 items-start relative">

        {{-- Mobile Sidebar Overlay Backdrop --}}
        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 z-40 lg:hidden bg-black/75" x-transition:opacity></div>

        {{-- Sidebar Filter Panel --}}
        <div x-show="sidebarOpen"
             id="mobile-sidebar-filter"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-x-4"
             x-transition:enter-end="opacity-100 translate-x-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-x-0"
             x-transition:leave-end="opacity-0 -translate-x-4"
             class="rl27-market-drawer fixed inset-y-0 left-0 z-50 w-80 max-w-[85vw] p-0 overflow-y-auto lg:static lg:w-68 lg:z-20 lg:sticky lg:top-32 border-r lg:border lg:rounded-lg shrink-0">

            <form id="filter-form" action="{{ route('marketplace.index') }}" method="GET">
                <div class="rl27-market-drawer-head sticky top-0 z-10 py-3.5 px-5 flex items-center justify-between">
                    <span class="rl27-mono text-[11px] font-bold" style="color: var(--rl27-text);">
                        Filter Produk
                    </span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('marketplace.index') }}" class="text-xs font-bold underline" style="color: var(--rl27-accent-text);">Reset</a>
                        <button type="button" @click="sidebarOpen = false" class="lg:hidden p-1 text-base font-bold cursor-pointer bg-transparent border-0" style="color: var(--rl27-secondary);">
                            &times;
                        </button>
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <input type="hidden" name="search" id="hidden-search" value="{{ request('search') }}">
                    <input type="hidden" name="sort" id="hidden-sort" value="{{ request('sort') }}">
                    <input type="hidden" name="category" id="hidden-category" value="{{ request('category') }}">

                    <div>
                        <label class="rl27-mono text-[10px] font-bold block mb-1.5" style="color: var(--rl27-secondary);">Kondisi</label>
                        <select name="condition" class="rl27-tool-field cursor-pointer" style="min-height: 40px;">
                            <option value="">Semua Kondisi</option>
                            <option value="new" {{ request('condition') == 'new' ? 'selected' : '' }}>Baru (BNIB)</option>
                            <option value="used" {{ request('condition') == 'used' ? 'selected' : '' }}>Bekas (Used)</option>
                        </select>
                    </div>

                    <div>
                        <label class="rl27-mono text-[10px] font-bold block mb-1.5" style="color: var(--rl27-secondary);">Tipe Layanan</label>
                        <select name="fulfillment_mode" class="rl27-tool-field cursor-pointer" style="min-height: 40px;">
                            <option value="">Semua Layanan</option>
                            <option value="consignment" {{ request('fulfillment_mode') == 'consignment' ? 'selected' : '' }}>Titip Jual Resmi</option>
                            <option value="self_ship" {{ request('fulfillment_mode') == 'self_ship' ? 'selected' : '' }}>Direct Seller</option>
                        </select>
                    </div>

                    <div>
                        <label class="rl27-mono text-[10px] font-bold block mb-1.5" style="color: var(--rl27-secondary);">Brand</label>
                        <select name="brand" id="brand-select" class="rl27-tool-field cursor-pointer" style="min-height: 40px;">
                            <option value="">Semua Brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" data-categories="{{ json_encode($brand->categories->pluck('slug')->toArray()) }}" {{ request('brand') == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="rl27-mono text-[10px] font-bold block mb-1.5" style="color: var(--rl27-secondary);">Ukuran / Size</label>
                        <input type="text" name="size" value="{{ request('size') }}" placeholder="Contoh: 42, 43, M, L..."
                               class="rl27-tool-field" style="min-height: 40px;">
                    </div>

                    <div>
                        <label class="rl27-mono text-[10px] font-bold block mb-1.5" style="color: var(--rl27-secondary);">Lokasi Seller</label>
                        <select name="city" class="rl27-tool-field cursor-pointer" style="min-height: 40px;">
                            <option value="">Semua Kota</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" {{ request('city') == $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="rl27-mono text-[10px] font-bold block mb-1.5" style="color: var(--rl27-secondary);">Rentang Harga (Rp)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="price_min" placeholder="Min" value="{{ request('price_min') }}"
                                   class="rl27-tool-field font-mono" style="min-height: 40px;">
                            <input type="number" name="price_max" placeholder="Max" value="{{ request('price_max') }}"
                                   class="rl27-tool-field font-mono" style="min-height: 40px;">
                        </div>
                    </div>

                    <div class="pt-2 flex gap-2">
                        <button type="submit" class="rl27-btn rl27-btn-primary flex-1" style="min-height: 40px;">Terapkan</button>
                        <a href="{{ route('marketplace.index') }}" class="rl27-btn rl27-btn-outline" style="min-height: 40px; padding: 0 14px;">Reset</a>
                    </div>
                </div>
            </form>
        </div>

        {{-- Product Grid Container (AJAX Target) --}}
        <div class="flex-1 w-full min-w-0" id="marketplace-grid-container">
            @include('marketplace.partials.product-grid')
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchTop = document.getElementById('search-top');
    const sortSelectTop = document.getElementById('sort-select-top');
    const clearSearchBtn = document.getElementById('clear-search-btn');
    const gridContainer = document.getElementById('marketplace-grid-container');
    const resultsCountLabel = document.getElementById('results-count-label');
    const filterForm = document.getElementById('filter-form');
    const brandSelect = document.getElementById('brand-select');

    const hiddenCategory = document.getElementById('hidden-category');
    const hiddenSearch = document.getElementById('hidden-search');
    const hiddenSort = document.getElementById('hidden-sort');

    let searchTimeout = null;

    if (hiddenSearch.value) {
        searchTop.value = hiddenSearch.value;
        if (clearSearchBtn) clearSearchBtn.classList.remove('hidden');
    }
    if (hiddenSort.value) {
        sortSelectTop.value = hiddenSort.value;
    }

    function setActiveCategoryUI(slug) {
        document.querySelectorAll('.cat-chip-btn').forEach(btn => {
            const isMatch = (btn.dataset.category || '') === slug;
            btn.classList.toggle('active-cat', isMatch);
        });
    }

    window.selectCategoryChip = function(slug) {
        slug = slug || '';
        setActiveCategoryUI(slug);
        hiddenCategory.value = slug;
        filterBrands();
        fetchProducts(true);
    };

    const initialCategoryFromUrl = new URLSearchParams(window.location.search).get('category') || hiddenCategory.value || '';
    if (initialCategoryFromUrl) {
        setActiveCategoryUI(initialCategoryFromUrl);
    }

    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function() {
            searchTop.value = '';
            hiddenSearch.value = '';
            clearSearchBtn.classList.add('hidden');
            fetchProducts(true);
        });
    }

    function updateMarketCartBadge() {
        fetch('{{ route("marketplace.cart.count") }}', {
            headers: { 'Accept': 'application/json' }
        })
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('market-cart-badge');
            if (badge) {
                badge.innerText = data.count || 0;
                badge.classList.toggle('hidden', !(data.count > 0));
            }
        })
        .catch(console.error);
    }
    updateMarketCartBadge();

    window.quickToggleWishlist = function(productId, btnEl) {
        const isAuth = {{ auth()->check() ? 'true' : 'false' }};
        if (!isAuth) {
            window.location.href = "{{ route('login') }}";
            return;
        }

        const svgEl = btnEl.querySelector('svg');
        btnEl.disabled = true;

        fetch(`/marketplace/wishlist/toggle/${productId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            if (response.status === 401) {
                window.location.href = "{{ route('login') }}";
                return;
            }
            return response.json();
        })
        .then(data => {
            btnEl.disabled = false;
            if (!data) return;
            if (data.in_wishlist) {
                btnEl.classList.remove('text-white', 'border-white/25');
                btnEl.classList.add('text-rose-500', 'border-rose-500/60');
                if (svgEl) {
                    svgEl.classList.remove('fill-none');
                    svgEl.classList.add('fill-current');
                }
            } else {
                btnEl.classList.remove('text-rose-500', 'border-rose-500/60');
                btnEl.classList.add('text-white', 'border-white/25');
                if (svgEl) {
                    svgEl.classList.remove('fill-current');
                    svgEl.classList.add('fill-none');
                }
            }
        })
        .catch(err => {
            console.error('Wishlist error:', err);
            btnEl.disabled = false;
        });
    };

    function filterBrands() {
        const selectedCategory = hiddenCategory.value || '';
        const options = brandSelect.querySelectorAll('option');

        options.forEach(option => {
            if (option.value === "") return;
            const categories = JSON.parse(option.dataset.categories || '[]');
            if (!selectedCategory || categories.includes(selectedCategory)) {
                option.hidden = false;
                option.disabled = false;
            } else {
                option.hidden = true;
                option.disabled = true;
                if (option.selected) brandSelect.value = "";
            }
        });
    }
    filterBrands();

    function fetchProducts(pushHistory = true) {
        hiddenSearch.value = searchTop.value;
        hiddenSort.value = sortSelectTop.value;

        if (clearSearchBtn) {
            clearSearchBtn.classList.toggle('hidden', !searchTop.value);
        }

        const formData = new FormData(filterForm);
        const params = new URLSearchParams();
        for (const [key, value] of formData.entries()) {
            if (value !== null && value !== undefined && value.toString().trim() !== '') {
                params.append(key, value.toString().trim());
            }
        }

        gridContainer.style.opacity = '0.45';

        const queryString = params.toString();
        const fetchUrl = queryString ? `{{ route('marketplace.index') }}?${queryString}` : `{{ route('marketplace.index') }}`;

        fetch(fetchUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.text())
        .then(html => {
            gridContainer.innerHTML = html;
            gridContainer.style.opacity = '1';

            if (pushHistory) {
                window.history.pushState({}, '', queryString ? `?${queryString}` : window.location.pathname);
            }

            const countEl = gridContainer.querySelector('[data-products-total]');
            if (countEl && resultsCountLabel) {
                resultsCountLabel.innerText = countEl.getAttribute('data-products-total') + ' Produk';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            gridContainer.style.opacity = '1';
        });
    }

    window.addEventListener('popstate', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const categoryFromUrl = urlParams.get('category') || '';
        const searchFromUrl = urlParams.get('search') || '';
        const sortFromUrl = urlParams.get('sort') || 'latest';
        const fulfillmentFromUrl = urlParams.get('fulfillment_mode') || urlParams.get('fulfillment') || '';
        const conditionFromUrl = urlParams.get('condition') || '';
        const cityFromUrl = urlParams.get('city') || '';
        const brandFromUrl = urlParams.get('brand') || '';
        const sizeFromUrl = urlParams.get('size') || '';
        const priceMinFromUrl = urlParams.get('price_min') || '';
        const priceMaxFromUrl = urlParams.get('price_max') || '';

        hiddenCategory.value = categoryFromUrl;
        hiddenSearch.value = searchFromUrl;
        hiddenSort.value = sortFromUrl;
        searchTop.value = searchFromUrl;
        sortSelectTop.value = sortFromUrl;

        const fulfillmentSelect = filterForm.querySelector('select[name="fulfillment_mode"]');
        if (fulfillmentSelect) fulfillmentSelect.value = fulfillmentFromUrl;
        const conditionSelect = filterForm.querySelector('select[name="condition"]');
        if (conditionSelect) conditionSelect.value = conditionFromUrl;
        const citySelect = filterForm.querySelector('select[name="city"]');
        if (citySelect) citySelect.value = cityFromUrl;
        const brandSelectEl = filterForm.querySelector('select[name="brand"]');
        if (brandSelectEl) brandSelectEl.value = brandFromUrl;
        const sizeInput = filterForm.querySelector('input[name="size"]');
        if (sizeInput) sizeInput.value = sizeFromUrl;
        const priceMinInput = filterForm.querySelector('input[name="price_min"]');
        if (priceMinInput) priceMinInput.value = priceMinFromUrl;
        const priceMaxInput = filterForm.querySelector('input[name="price_max"]');
        if (priceMaxInput) priceMaxInput.value = priceMaxFromUrl;

        setActiveCategoryUI(categoryFromUrl);
        filterBrands();
        fetchProducts(false);
    });

    searchTop.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => fetchProducts(true), 350);
    });

    const textInputs = filterForm.querySelectorAll('input[type="number"], input[name="size"]');
    textInputs.forEach(input => {
        input.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => fetchProducts(true), 450);
        });
    });

    const changeInputs = filterForm.querySelectorAll('select');
    changeInputs.forEach(input => {
        input.addEventListener('change', () => fetchProducts(true));
    });

    sortSelectTop.addEventListener('change', () => fetchProducts(true));

    filterForm.addEventListener('submit', (e) => {
        e.preventDefault();
        fetchProducts(true);
    });

    gridContainer.addEventListener('click', (e) => {
        const paginationLink = e.target.closest('.pagination-container a');
        if (paginationLink) {
            e.preventDefault();
            const url = paginationLink.getAttribute('href');
            gridContainer.style.opacity = '0.45';

            fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => response.text())
            .then(html => {
                gridContainer.innerHTML = html;
                gridContainer.style.opacity = '1';
                window.history.pushState({}, '', url);
                window.scrollTo({ top: 120, behavior: 'smooth' });
            });
        }
    });
});
</script>
@endpush
