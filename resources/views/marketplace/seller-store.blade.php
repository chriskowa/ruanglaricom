@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', ($seller->name ?? 'Seller') . ' Store — Marketplace RuangLari')
@section('meta_description', 'Etalase gear lari dari ' . ($seller->name ?? 'Seller') . ' di Marketplace RuangLari dengan proteksi Rekening Bersama (Escrow).')

@section('content')
<div class="rl27-page min-h-screen pt-0 pb-20">

    {{-- SELLER STOREFRONT EDITORIAL MASTHEAD --}}
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <nav class="rl27-tool-crumb mb-0" aria-label="Breadcrumb">
                    <a href="{{ url('/') }}">Beranda</a>
                    <span>/</span>
                    <a href="{{ route('marketplace.index') }}">Marketplace</a>
                    <span>/</span>
                    <strong>{{ $seller->name }}</strong>
                </nav>

                <button type="button"
                        onclick="openShareModal('Toko {{ e($seller->name) }} di RuangLari Market', '{{ route('marketplace.seller.store', $seller->username ?: $seller->id) }}')"
                        class="rl27-btn rl27-btn-hero-outline"
                        style="min-height: 38px; padding: 0 14px; font-size: 12px;">
                    <span>Bagikan Toko</span>
                </button>
            </div>

            <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div class="flex items-center gap-5 min-w-0">
                    <div class="w-20 h-20 md:w-24 md:h-24 rounded-full border-2 border-white/25 overflow-hidden shrink-0" style="background: var(--rl27-ink-2);">
                        @if($seller->avatar_url)
                            <img src="{{ $seller->avatar_url }}" alt="{{ $seller->name }}" class="w-full h-full object-cover">
                        @else
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($seller->name) }}&background=18221c&color=d5ff58&bold=true" alt="{{ $seller->name }}" class="w-full h-full object-cover">
                        @endif
                    </div>

                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5 mb-1.5">
                            <h1 class="text-2xl md:text-4xl font-bold text-white truncate">{{ $seller->name }}</h1>
                            <span class="rl27-tool-tag-ink">Verified Seller</span>
                        </div>

                        <p class="text-xs md:text-sm text-slate-300 m-0">
                            <span>@<span>{{ $seller->username ?: strtolower(str_replace(' ', '', $seller->name)) }}</span></span>
                            @if($seller->city)
                                <span class="mx-2 text-slate-500">·</span>
                                <span>{{ $seller->city->name }}</span>
                            @endif
                            <span class="mx-2 text-slate-500">·</span>
                            <span>Bergabung {{ $seller->created_at ? $seller->created_at->translatedFormat('F Y') : '2025' }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                    <div class="px-4 py-2.5 rounded-md border border-white/15" style="background: var(--rl27-ink-2);">
                        <div class="rl27-mono text-[10px] text-slate-400">Produk Aktif</div>
                        <div class="text-lg font-bold font-mono text-white tabular-nums mt-0.5" id="seller-products-count">{{ $products->total() }}</div>
                    </div>
                    <div class="px-4 py-2.5 rounded-md border border-white/15" style="background: var(--rl27-ink-2);">
                        <div class="rl27-mono text-[10px] text-slate-400">Total Terjual</div>
                        <div class="text-lg font-bold font-mono tabular-nums mt-0.5" style="color: var(--rl27-hero-accent);">{{ $salesCount }}</div>
                    </div>

                    @auth
                        @if(auth()->id() !== $seller->id)
                            <a href="{{ route('chat.show', $seller->id) }}" class="rl27-btn rl27-btn-hero">
                                <span>Chat Penjual</span>
                            </a>
                        @endif
                    @else
                        <button type="button" onclick="openLoginModal()" class="rl27-btn rl27-btn-hero">
                            <span>Login to Chat</span>
                        </button>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <div class="rl27-container pt-8">
        {{-- Filter & Search Toolbar Card --}}
        <div class="rl27-tool-card mb-8" style="padding: 18px 20px;">
            <form id="seller-filter-form" action="{{ route('marketplace.seller.store', $seller->username ?: $seller->id) }}" method="GET">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-center">
                    <div class="lg:col-span-4">
                        <input type="text" id="seller-search" name="search" value="{{ request('search') }}" placeholder="Cari produk di etalase ini..." class="rl27-tool-field">
                    </div>

                    <div class="lg:col-span-3">
                        <select id="seller-category" name="category" class="rl27-tool-field cursor-pointer">
                            <option value="">Semua Kategori</option>
                            @if(isset($categories))
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->slug }}" {{ request('category') == $cat->slug ? 'selected' : '' }}>{{ $cat->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="lg:col-span-3 rl27-seg-group flex">
                        <label class="flex-1 text-center cursor-pointer">
                            <input type="radio" name="condition" value="" class="hidden" {{ !request('condition') ? 'checked' : '' }}>
                            <span class="rl27-condition-tab block py-1.5 rounded text-xs font-bold transition-colors {{ !request('condition') ? 'rl27-seg-btn is-active' : 'rl27-seg-btn' }}">Semua</span>
                        </label>
                        <label class="flex-1 text-center cursor-pointer">
                            <input type="radio" name="condition" value="new" class="hidden" {{ request('condition') == 'new' ? 'checked' : '' }}>
                            <span class="rl27-condition-tab block py-1.5 rounded text-xs font-bold transition-colors {{ request('condition') == 'new' ? 'rl27-seg-btn is-active' : 'rl27-seg-btn' }}">Baru</span>
                        </label>
                        <label class="flex-1 text-center cursor-pointer">
                            <input type="radio" name="condition" value="used" class="hidden" {{ request('condition') == 'used' ? 'checked' : '' }}>
                            <span class="rl27-condition-tab block py-1.5 rounded text-xs font-bold transition-colors {{ request('condition') == 'used' ? 'rl27-seg-btn is-active' : 'rl27-seg-btn' }}">Bekas</span>
                        </label>
                    </div>

                    <div class="lg:col-span-2">
                        <select id="seller-sort" name="sort" class="rl27-tool-field cursor-pointer">
                            <option value="latest" {{ request('sort') == 'latest' ? 'selected' : '' }}>Terbaru</option>
                            <option value="price_asc" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Harga: Rendah</option>
                            <option value="price_desc" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Harga: Tinggi</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <div class="mb-5 flex items-end justify-between flex-wrap gap-2">
            <h2 class="text-xl md:text-2xl font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text); letter-spacing: -0.03em;">
                Etalase Produk {{ $seller->name }}
            </h2>
            <div id="seller-results-count" class="rl27-mono text-xs" style="color: var(--rl27-muted);">
                Menampilkan {{ $products->count() }} dari {{ $products->total() }} barang
            </div>
        </div>

        {{-- Products Grid Container (AJAX Target) --}}
        <div id="seller-product-grid-container" class="relative min-h-[280px]">
            @include('marketplace.partials.seller-product-grid')
        </div>
    </div>
</div>

@include('marketplace.partials.share-modal')
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var form = document.getElementById('seller-filter-form');
        var container = document.getElementById('seller-product-grid-container');
        var searchInput = document.getElementById('seller-search');
        var categorySelect = document.getElementById('seller-category');
        var sortSelect = document.getElementById('seller-sort');
        var conditionInputs = form ? form.querySelectorAll('input[name="condition"]') : [];
        var searchTimeout = null;

        function syncConditionUI() {
            conditionInputs.forEach(function(inp) {
                var span = inp.nextElementSibling;
                if (!span) return;
                if (inp.checked) span.classList.add('is-active');
                else span.classList.remove('is-active');
            });
        }

        function fetchFilteredProducts(url) {
            if (!form || !container) return;
            var fetchUrl = url || form.action + '?' + new URLSearchParams(new FormData(form)).toString();
            container.style.opacity = '0.45';

            fetch(fetchUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function(res) { return res.text(); })
            .then(function(html) {
                container.innerHTML = html;
                container.style.opacity = '1';
                window.history.pushState({}, '', fetchUrl);
            })
            .catch(function(err) {
                console.error('AJAX Filter error:', err);
                container.style.opacity = '1';
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function() {
                    fetchFilteredProducts();
                }, 350);
            });
        }

        if (categorySelect) categorySelect.addEventListener('change', function() { fetchFilteredProducts(); });
        if (sortSelect) sortSelect.addEventListener('change', function() { fetchFilteredProducts(); });
        conditionInputs.forEach(function(input) {
            input.addEventListener('change', function() {
                syncConditionUI();
                fetchFilteredProducts();
            });
        });

        document.addEventListener('click', function(e) {
            var pageLink = e.target.closest('.seller-pagination-wrapper a, .pagination-container a');
            if (pageLink && pageLink.href) {
                e.preventDefault();
                fetchFilteredProducts(pageLink.href);
            }
        });
    });
</script>
@endpush
