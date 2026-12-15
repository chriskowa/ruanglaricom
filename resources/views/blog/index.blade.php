@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@php
    $activeSlug = $categorySlug ?? null;
    $isPopular = ($sort ?? 'latest') === 'popular';
    $searchValue = $search ?? '';

    $firstArticle = $articles->first();
    $ogImage = $firstArticle && method_exists($firstArticle, 'getFeaturedImageUrl')
        ? $firstArticle->getFeaturedImageUrl()
        : asset('ruanglari.webp');

    $schemaArticles = [];
    foreach ($articles->take(10) as $idx => $art) {
        $schemaArticles[] = [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'url' => route('blog.show', $art->slug),
            'name' => $art->localized_title,
        ];
    }

    $collectionSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $metaTitle,
        'description' => $metaDescription,
        'url' => $canonicalUrl,
        'inLanguage' => app()->getLocale() === 'en' ? 'en-US' : 'id-ID',
        'mainEntity' => [
            '@type' => 'ItemList',
            'itemListElement' => $schemaArticles,
        ],
    ];

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Beranda',
                'item' => url('/'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Journal & Blog',
                'item' => route('blog.index'),
            ],
        ],
    ];

    if ($activeCategory) {
        $breadcrumbSchema['itemListElement'][] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $activeCategory->name,
            'item' => route('blog.category', $activeCategory->slug),
        ];
    }
@endphp

@section('title', $metaTitle)
@section('meta_title', $metaTitle)
@section('meta_description', $metaDescription)
@section('meta_keywords', $metaKeywords)
@section('canonical_url', $canonicalUrl)
@section('og_image', $ogImage)
@if($isSearch || request()->query('page', 1) > 1)
    @section('meta_robots', 'noindex, follow')
@endif

@push('structured_data')
<script type="application/ld+json">{!! json_encode($collectionSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div class="rl27-page pt-0 pb-16 min-h-screen">
    <div class="rl27-scroll-progress" id="rl27BlogProgress" aria-hidden="true"></div>

    <div class="rl27-container">
        {{-- EDITORIAL MASTHEAD --}}
        <header class="rl27-journal-intro">
            <div>
                <div class="rl27-eyebrow">
                    <span>{{ $activeCategory ? 'Topik · '.$activeCategory->name : 'RuangLari Journal' }}</span>
                </div>
                <h1>
                    @if($activeCategory)
                        {{ $activeCategory->name }}
                    @else
                        Stories for<br><span style="color: var(--rl27-accent-text);">every stride.</span>
                    @endif
                </h1>
            </div>

            <div class="space-y-4 max-w-md lg:justify-self-end w-full">
                <p class="text-sm text-rl-secondary leading-relaxed">
                    {{ $pageSubheading }}
                </p>

                <form id="blog-search-form" method="GET" action="{{ $activeCategory ? route('blog.category', $activeCategory->slug) : route('blog.index') }}" class="rl27-search-box">
                    <label for="blog-search-input" class="sr-only">Cari artikel lari</label>
                    <svg class="w-4 h-4 text-rl-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                    </svg>
                    <input id="blog-search-input"
                           type="search"
                           name="q"
                           value="{{ $searchValue }}"
                           autocomplete="off"
                           placeholder="Cari panduan latihan, sepatu, nutrisi…">
                    <input type="hidden" name="sort" id="blog-sort-input" value="{{ $sort }}">
                    <span class="rl27-mono text-[10px] text-rl-muted hidden sm:inline">/</span>
                </form>
            </div>
        </header>

        {{-- HORIZONTAL TOPIC CHIPS + SORT BAR --}}
        <section class="rl27-topic-bar" aria-label="Filter topik artikel">
            <span class="rl27-mono text-[10px] text-rl-muted shrink-0">Topik</span>
            <div class="rl27-topic-list flex-1">
                <a href="{{ route('blog.index', array_filter(['q' => $searchValue, 'sort' => $isPopular ? 'popular' : null])) }}"
                   class="rl27-topic-chip {{ ! $activeSlug ? 'is-active' : '' }}"
                   @if(! $activeSlug) aria-current="page" @endif>
                    Semua Artikel
                </a>
                @foreach($categories as $cat)
                    @php $isCurr = $activeSlug === $cat->slug; @endphp
                    <a href="{{ route('blog.category', ['slug' => $cat->slug] + array_filter(['q' => $searchValue, 'sort' => $isPopular ? 'popular' : null])) }}"
                       class="rl27-topic-chip {{ $isCurr ? 'is-active' : '' }}"
                       @if($isCurr) aria-current="page" @endif>
                        <span>{{ $cat->name }}</span>
                        <span class="rl27-mono text-[10px] opacity-75">{{ $cat->published_articles_count }}</span>
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <label for="blog-sort-select" class="rl27-mono text-[10px] text-rl-muted hidden sm:inline">Urutkan</label>
                <select id="blog-sort-select" class="min-h-[38px] px-3 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-text cursor-pointer">
                    <option value="latest" @selected(! $isPopular)>Terbaru</option>
                    <option value="popular" @selected($isPopular)>Terpopuler</option>
                </select>
            </div>
        </section>

        {{-- MAIN EDITORIAL LAYOUT + SIDEBAR --}}
        <div class="rl27-latest-layout pt-8">
            <main class="min-w-0">
                <div id="blog-results-skeleton" class="hidden space-y-5" aria-live="polite">
                    @for($sk = 0; $sk < 3; $sk++)
                        <div class="rl27-article-row animate-pulse motion-reduce:animate-none">
                            <div class="rl27-article-thumb bg-rl-surface-2"></div>
                            <div class="space-y-3">
                                <div class="h-3 w-28 bg-rl-surface-2 rounded"></div>
                                <div class="h-5 w-4/5 bg-rl-surface-2 rounded"></div>
                                <div class="h-4 w-3/5 bg-rl-surface-2 rounded"></div>
                            </div>
                        </div>
                    @endfor
                </div>

                <div id="blog-results-container">
                    @include('blog.partials.results', ['articles' => $articles])
                </div>
            </main>

            <aside class="space-y-8" aria-label="Sidebar artikel populer dan fitur RuangLari">
                {{-- Most Read Ranked List --}}
                @if(isset($trending) && $trending->isNotEmpty())
                    <section class="pb-6 border-b border-rl-border">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-lg font-bold text-rl-text" style="font-family: var(--rl27-display);">Paling Banyak Dibaca</h2>
                            <span class="rl27-mono text-[10px] text-rl-muted">TOP {{ $trending->count() }}</span>
                        </div>
                        <ol class="rl27-trending-list">
                            @foreach($trending as $tr)
                                <li>
                                    <div class="min-w-0">
                                        <a href="{{ route('blog.show', $tr->slug) }}" class="text-sm font-bold text-rl-text hover:text-rl-accent transition-colors leading-snug block" style="font-family: var(--rl27-display);">
                                            {{ $tr->localized_title }}
                                        </a>
                                        <span class="block mt-1.5 text-[10px] rl27-mono text-rl-muted">
                                            {{ $tr->category?->name ?? 'Journal' }} &middot; {{ number_format((int) ($tr->views_count ?? 0)) }} views
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                {{-- Training Lab Cross-Promo --}}
                <section class="rounded-lg p-6 text-white space-y-3" style="background: var(--rl27-ink); border: 1px solid #24332a;">
                    <div class="rl27-eyebrow rl27-eyebrow--light">Training Lab</div>
                    <h2 class="text-2xl font-bold leading-tight text-white" style="font-family: var(--rl27-display);">
                        Susun program latihan sesuai pace aktualmu.
                    </h2>
                    <p class="text-xs text-slate-300 leading-relaxed">
                        Hitung VDOT, zona Easy hingga Interval, dan buat jadwal latihan 5K, 10K, sampai Marathon secara gratis.
                    </p>
                    <div class="pt-2 flex flex-col gap-2">
                        <a href="{{ route('programs.realistic') }}" class="rl27-btn rl27-btn-hero !min-h-[42px] !text-xs w-full">
                            Buat Program Lari <span class="rl27-arrow">&nearr;</span>
                        </a>
                        <a href="{{ route('calculator') }}" class="rl27-btn rl27-btn-hero-outline !min-h-[40px] !text-xs w-full">
                            Pace &amp; VDOT Calculator
                        </a>
                    </div>
                </section>

                {{-- Challenge Cross-Promo --}}
                <section class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-2.5">
                    <div class="rl27-eyebrow">RuangLari Challenge</div>
                    <h3 class="text-lg font-bold text-rl-text" style="font-family: var(--rl27-display);">
                        Uji konsistensi dengan Strava &amp; deposit refundable.
                    </h3>
                    <p class="text-xs text-rl-secondary leading-relaxed">
                        Tuntaskan target jarak atau streak bersama komunitas pelari dan rebut pool hadiah resmi.
                    </p>
                    <a href="{{ route('challenges.index') }}" class="inline-flex items-center gap-2 pt-1 text-xs rl27-mono font-bold text-rl-accent hover:underline">
                        Lihat Challenge Aktif &rarr;
                    </a>
                </section>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const progressEl = document.getElementById('rl27BlogProgress');
    if (progressEl) {
        const update = () => {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            progressEl.style.width = (max > 0 ? (window.scrollY / max) * 100 : 0) + '%';
        };
        window.addEventListener('scroll', update, { passive: true });
        update();
    }

    const form = document.getElementById('blog-search-form');
    const searchInput = document.getElementById('blog-search-input');
    const sortInput = document.getElementById('blog-sort-input');
    const sortSelect = document.getElementById('blog-sort-select');
    const resultsContainer = document.getElementById('blog-results-container');
    const skeleton = document.getElementById('blog-results-skeleton');

    if (!form || !resultsContainer) return;

    let abortCtrl = null;
    let timer = null;

    function buildTargetUrl(customHref) {
        if (customHref) return new URL(customHref, window.location.origin);
        const u = new URL(form.action, window.location.origin);
        const q = searchInput.value.trim();
        const sort = sortSelect ? sortSelect.value : 'latest';
        if (q) u.searchParams.set('q', q);
        if (sort && sort !== 'latest') u.searchParams.set('sort', sort);
        return u;
    }

    async function loadResults(customHref) {
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        const targetUrl = buildTargetUrl(customHref);
        resultsContainer.classList.add('hidden');
        skeleton?.classList.remove('hidden');

        try {
            const res = await fetch(targetUrl.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const html = await res.text();
            resultsContainer.innerHTML = html;
            window.history.replaceState({}, '', targetUrl.pathname + targetUrl.search);
            bindPagination();
        } catch (err) {
            if (err.name !== 'AbortError') window.location.href = targetUrl.toString();
        } finally {
            skeleton?.classList.add('hidden');
            resultsContainer.classList.remove('hidden');
        }
    }

    function bindPagination() {
        resultsContainer.querySelectorAll('.blog-ajax-pagination a').forEach((link) => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                loadResults(link.href);
                window.scrollTo({ top: 180, behavior: 'smooth' });
            });
        });
    }

    searchInput?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => loadResults(), 300);
    });
    sortSelect?.addEventListener('change', () => {
        if (sortInput) sortInput.value = sortSelect.value;
        loadResults();
    });
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        loadResults();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && document.activeElement !== searchInput && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            e.preventDefault();
            searchInput?.focus();
        }
    });
    bindPagination();
})();
</script>
@endpush
