@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@php
    $isEn = app()->getLocale() === 'en';
    $baseUrl = route('blog.show', $article->slug);
    $enUrl = $baseUrl . '?lang=en';
    $canonicalUrl = $isEn
        ? ($article->canonical_url_en ?: $enUrl)
        : ($article->canonical_url ?: $baseUrl);

    $metaTitle = $article->localized_meta_title ?: $article->localized_title . ' | RuangLari Journal';
    $plainBody = preg_replace('/\s+/', ' ', trim(strip_tags((string) $article->localized_content)));
    $metaDescription = $article->localized_meta_description ?: ($article->localized_excerpt ?: \Illuminate\Support\Str::limit($plainBody, 160));
    $wordCount = str_word_count($plainBody);
    $readingMinutes = max(1, (int) ceil($wordCount / 200));
    $publishedDt = $article->published_at ?: $article->created_at;
    $publishedAtIso = optional($publishedDt)?->toIso8601String();
    $modifiedAtIso = optional($article->updated_at ?: $article->created_at)?->toIso8601String();
    $hasEnglish = ! empty($article->title_en) && ! empty($article->content_en);

    $bgImage = method_exists($article, 'getFeaturedImageUrl')
        ? $article->getFeaturedImageUrl()
        : ($article->featured_image ? (\Illuminate\Support\Str::startsWith($article->featured_image, ['http://', 'https://']) ? $article->featured_image : asset('storage/' . ltrim($article->featured_image, '/'))) : asset('ruanglari.webp'));

    $authorName = $article->user?->name ?? 'Redaksi RuangLari';
    $authorInitial = mb_strtoupper(mb_substr($authorName, 0, 1));

    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Journal', 'item' => route('blog.index')],
    ];
    if ($article->category) {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $article->category->name,
            'item' => route('blog.category', $article->category->slug),
        ];
    }
    $breadcrumbItems[] = [
        '@type' => 'ListItem',
        'position' => count($breadcrumbItems) + 1,
        'name' => $article->localized_title,
        'item' => $canonicalUrl,
    ];

    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
        'headline' => $article->localized_title,
        'description' => $metaDescription,
        'image' => [$bgImage ?: asset('images/ruanglari.webp')],
        'datePublished' => $publishedAtIso,
        'dateModified' => $modifiedAtIso,
        'author' => ['@type' => 'Person', 'name' => $authorName],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'RuangLari',
            'logo' => ['@type' => 'ImageObject', 'url' => asset('images/green/favicon-32x32.png')],
        ],
        'articleSection' => $article->category?->name ?? 'Journal',
        'keywords' => implode(', ', array_filter([$article->localized_meta_keywords, $article->tags->pluck('name')->implode(', ')])),
    ];

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $breadcrumbItems,
    ];
@endphp

@section('html_lang', app()->getLocale())
@section('title', $metaTitle)
@section('meta_title', $metaTitle)
@section('meta_description', $metaDescription)
@section('meta_keywords', $article->localized_meta_keywords ?? '')
@section('canonical_url', $canonicalUrl)
@section('og_type', 'article')
@section('og_url', $canonicalUrl)
@section('article_published_time', $publishedAtIso)
@section('article_modified_time', $modifiedAtIso)
@section('article_author', $authorName)
@section('article_section', $article->category?->name ?? 'Journal')
@section('article_tags', $article->tags->pluck('name')->implode(', '))
@if($bgImage)
    @section('og_image', $bgImage)
@endif

@section('hreflang_tags')
    <link rel="alternate" hreflang="id" href="{{ $baseUrl }}" />
    @if($hasEnglish)
        <link rel="alternate" hreflang="en" href="{{ $enUrl }}" />
    @endif
    <link rel="alternate" hreflang="x-default" href="{{ $baseUrl }}" />
@endsection

@push('styles')
@if($bgImage)
    <link rel="preload" as="image" href="{{ $bgImage }}" fetchpriority="high">
@endif
@endpush

@push('structured_data')
<script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div class="rl27-page pt-0 min-h-screen">
    <div class="rl27-scroll-progress" id="rl27ReadProgress" aria-hidden="true"></div>

    <article>
        <div class="rl27-container">
            {{-- Breadcrumbs + Optional Language Toggle --}}
            <div class="pt-6 flex flex-wrap items-center justify-between gap-3">
                <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[11px] rl27-mono text-rl-muted">
                    <a href="{{ url('/') }}" class="hover:text-rl-text transition-colors">Beranda</a>
                    <span>/</span>
                    <a href="{{ route('blog.index') }}" class="hover:text-rl-text transition-colors">Journal</a>
                    @if($article->category)
                        <span>/</span>
                        <a href="{{ route('blog.category', $article->category->slug) }}" class="text-rl-text hover:text-rl-accent transition-colors">
                            {{ $article->category->name }}
                        </a>
                    @endif
                </nav>

                @if($hasEnglish)
                    <div class="inline-flex items-center rounded-md border border-rl-border bg-rl-surface p-0.5 text-[11px] rl27-mono">
                        <a href="{{ $baseUrl }}?lang=id" class="px-2.5 py-1 rounded {{ ! $isEn ? 'bg-rl-accent text-rl-accent-fg font-bold' : 'text-rl-muted hover:text-rl-text' }}">ID</a>
                        <a href="{{ $enUrl }}" class="px-2.5 py-1 rounded {{ $isEn ? 'bg-rl-accent text-rl-accent-fg font-bold' : 'text-rl-muted hover:text-rl-text' }}">EN</a>
                    </div>
                @endif
            </div>

            {{-- Editorial Article Header --}}
            <header class="rl27-article-head">
                <div class="rl27-eyebrow justify-center">
                    <span>{{ $article->category?->name ?? 'RuangLari Journal' }}</span>
                </div>
                <h1>{{ $article->localized_title }}</h1>
                @if($article->localized_excerpt)
                    <p class="text-base sm:text-lg text-rl-secondary leading-relaxed max-w-2xl mx-auto">
                        {{ $article->localized_excerpt }}
                    </p>
                @endif

                <div class="mt-6 flex flex-wrap items-center justify-center gap-3 text-[11px] rl27-mono text-rl-muted">
                    <span class="inline-flex items-center gap-2">
                        <span class="w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs" style="background: var(--rl27-ink); color: var(--rl27-hero-accent);">{{ $authorInitial }}</span>
                        <strong class="text-rl-text font-sans text-xs tracking-normal normal-case">{{ $authorName }}</strong>
                    </span>
                    <span>&bull;</span>
                    <time datetime="{{ $publishedAtIso }}">{{ optional($publishedDt)->translatedFormat('d F Y') }}</time>
                    <span>&bull;</span>
                    <span>{{ $readingMinutes }} menit baca</span>
                    <span>&bull;</span>
                    <span>{{ number_format((int) ($article->views_count ?? 0)) }} dibaca</span>
                </div>
            </header>

            {{-- Editorial Cover Image --}}
            @if($bgImage)
                <figure class="rl27-article-cover">
                    <img src="{{ $bgImage }}"
                         alt="{{ $article->localized_title }}"
                         fetchpriority="high"
                         width="1280"
                         height="720"
                         onerror="this.onerror=null; this.src='{{ asset('ruanglari.webp') }}';">
                </figure>
            @endif

            {{-- 3-COLUMN READING LAYOUT (Sticky TOC + Article Body + Promo Rail) --}}
            @php
                $hasTocHeadings = preg_match('/<h[23]\b/i', (string) $article->localized_content) === 1;
            @endphp
            <div id="rl27-article-layout" class="rl27-article-layout {{ $hasTocHeadings ? '' : 'no-toc' }}">
                {{-- Left Column: Auto-Generated Collapsible Table of Contents --}}
                <aside class="rl27-toc {{ $hasTocHeadings ? '' : 'hidden' }}" id="rl27-toc-aside" data-open="true" aria-label="Daftar isi artikel">
                    <button type="button"
                            id="rl27-toc-toggle"
                            aria-expanded="true"
                            aria-controls="rl27-toc-nav"
                            class="w-full flex items-center justify-between gap-2 text-left cursor-pointer bg-transparent border-0 p-0">
                        <span class="rl27-mono text-[10px] font-bold flex items-center gap-1.5" style="color: var(--rl27-accent-text);">
                            <span>Daftar Isi</span>
                            <span id="rl27-toc-count" class="opacity-80"></span>
                        </span>
                        <svg id="rl27-toc-chevron" class="w-4 h-4 transition-transform duration-200 shrink-0" style="color: var(--rl27-secondary);" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <nav id="rl27-toc-nav" class="mt-3"></nav>
                </aside>
                <style>
                    #rl27-toc-aside[data-open="false"] #rl27-toc-nav { display: none; }
                    #rl27-toc-aside[data-open="false"] #rl27-toc-chevron { transform: rotate(-90deg); }
                </style>

                {{-- Center Column: Main Article Body + Share + Author Card --}}
                <div class="min-w-0">
                    <div id="rl27-article-body" class="rl27-article-body">
                        {!! $article->localized_content !!}
                    </div>

                    @if($article->tags && $article->tags->isNotEmpty())
                        <div class="mt-8 pt-6 border-t border-rl-border flex flex-wrap items-center gap-2">
                            <span class="rl27-mono text-[10px] text-rl-muted mr-1">Topik:</span>
                            @foreach($article->tags as $tag)
                                <span class="px-2.5 py-1 rounded bg-rl-surface-2 border border-rl-border text-xs text-rl-secondary">
                                    #{{ $tag->name }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    {{-- Share & Copy-Link Row --}}
                    <div class="mt-8 py-5 border-y border-rl-border flex flex-wrap items-center justify-between gap-3">
                        <span class="rl27-mono text-[10px] text-rl-muted">Bagikan Artikel Ini</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="rl27-web-share-btn" class="px-3 py-1.5 rounded-md border border-rl-border bg-rl-surface text-xs font-semibold text-rl-text hover:border-rl-accent transition-colors cursor-pointer">
                                Share
                            </button>
                            <a href="https://wa.me/?text={{ urlencode($article->localized_title . ' - ' . $canonicalUrl) }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-md border border-rl-border bg-rl-surface text-xs font-semibold text-rl-text hover:border-rl-accent transition-colors">
                                WhatsApp
                            </a>
                            <button type="button" id="rl27-copy-link-btn" data-url="{{ $canonicalUrl }}" class="px-3 py-1.5 rounded-md border border-rl-border bg-rl-surface text-xs font-semibold text-rl-text hover:border-rl-accent transition-colors cursor-pointer">
                                Salin Link
                            </button>
                        </div>
                    </div>

                    {{-- Author Profile Card --}}
                    <section class="mt-8 rounded-lg bg-rl-surface border border-rl-border p-5 flex items-center gap-4" aria-label="Profil Penulis">
                        <div class="w-14 h-14 rounded-full flex items-center justify-center font-bold text-lg shrink-0" style="background: var(--rl27-ink); color: var(--rl27-hero-accent); font-family: var(--rl27-display);">
                            {{ $authorInitial }}
                        </div>
                        <div class="min-w-0">
                            <div class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">Penulis RuangLari</div>
                            <h2 class="text-base font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">{{ $authorName }}</h2>
                            <p class="text-xs text-rl-secondary mt-1 leading-relaxed">
                                Tim editorial dan kontributor komunitas RuangLari yang menyajikan panduan latihan, informasi race, dan kultur lari Indonesia.
                            </p>
                        </div>
                    </section>
                </div>

                {{-- Right Rail: Training Lab Promo + Upcoming Events --}}
                <aside class="rl27-article-rail sticky top-24 space-y-5" aria-label="Rekomendasi fitur dan event">
                    <div class="rounded-lg p-5 text-white space-y-3" style="background: var(--rl27-ink); border: 1px solid #24332a;">
                        <div class="rl27-eyebrow rl27-eyebrow--light">Training Lab</div>
                        <h3 class="text-lg font-bold text-white leading-snug" style="font-family: var(--rl27-display);">
                            Ubah bacaan jadi jadwal latihan.
                        </h3>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Hitung target pace dan bangun program latihan personal di RuangLari.
                        </p>
                        <a href="{{ route('programs.realistic') }}" class="inline-flex items-center gap-2 text-xs font-bold hover:underline" style="color: var(--rl27-hero-accent);">
                            Buat Program Lari &rarr;
                        </a>
                    </div>

                    @if(isset($upcomingEvents) && $upcomingEvents->isNotEmpty())
                        <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-3">
                            <div class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">Race Terdekat</div>
                            <div class="divide-y divide-rl-border">
                                @foreach($upcomingEvents->take(3) as $ue)
                                    <a href="{{ route('running-event.detail', $ue->slug) }}" class="block py-2.5 first:pt-0 last:pb-0 group">
                                        <div class="text-xs font-bold text-rl-text group-hover:text-rl-accent transition-colors line-clamp-2">{{ $ue->name }}</div>
                                        <div class="text-[10px] rl27-mono text-rl-muted mt-1">
                                            {{ optional($ue->start_at)->translatedFormat('d M Y') }} &middot; {{ $ue->city?->name ?? $ue->location_name ?? 'Indonesia' }}
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                            <a href="{{ route('events.index') }}" class="inline-block text-[11px] rl27-mono font-bold text-rl-text hover:text-rl-accent">
                                Semua Jadwal Race &rarr;
                            </a>
                        </div>
                    @endif
                </aside>
            </div>
        </div>
    </article>

    {{-- RELATED STORIES SECTION --}}
    @if(isset($relatedArticles) && $relatedArticles->isNotEmpty())
        <section class="rl27-section rl27-section--alt" aria-label="Artikel Terkait">
            <div class="rl27-container">
                <div class="flex flex-wrap items-end justify-between gap-4 mb-8">
                    <div>
                        <div class="rl27-eyebrow">Baca Selanjutnya</div>
                        <h2 class="text-2xl sm:text-3xl font-bold text-rl-text mt-2" style="font-family: var(--rl27-display);">Artikel Terkait</h2>
                    </div>
                    <a href="{{ route('blog.index') }}" class="text-xs rl27-mono font-bold text-rl-text hover:text-rl-accent">
                        Semua Artikel Journal &rarr;
                    </a>
                </div>

                <div class="rl27-related-grid">
                    @foreach($relatedArticles as $rel)
                        @php
                            $rImg = method_exists($rel, 'getFeaturedImageUrl') ? $rel->getFeaturedImageUrl() : asset('ruanglari.webp');
                            $rDt = $rel->published_at ?: $rel->created_at;
                        @endphp
                        <article class="group rounded-lg bg-rl-surface border border-rl-border hover:border-rl-accent overflow-hidden flex flex-col transition-colors">
                            <a href="{{ route('blog.show', $rel->slug) }}" class="block aspect-[16/10] bg-rl-surface-2 overflow-hidden">
                                <img src="{{ $rImg }}"
                                     alt="{{ $rel->localized_title }}"
                                     loading="lazy"
                                     width="480"
                                     height="300"
                                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                     onerror="this.onerror=null; this.src='{{ asset('ruanglari.webp') }}';">
                            </a>
                            <div class="p-5 flex-1 flex flex-col">
                                <div class="text-[10px] rl27-mono" style="color: var(--rl27-accent-text);">
                                    {{ $rel->category?->name ?? 'Journal' }}
                                </div>
                                <h3 class="mt-2 text-lg font-bold text-rl-text leading-snug group-hover:text-rl-accent transition-colors line-clamp-2" style="font-family: var(--rl27-display);">
                                    <a href="{{ route('blog.show', $rel->slug) }}">{{ $rel->localized_title }}</a>
                                </h3>
                                <div class="mt-auto pt-4 text-[10px] rl27-mono text-rl-muted">
                                    {{ optional($rDt)->translatedFormat('d M Y') }}
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Reading progress bar
    const bar = document.getElementById('rl27ReadProgress');
    const bodyEl = document.getElementById('rl27-article-body');
    if (bar && bodyEl) {
        const updateBar = () => {
            const rect = bodyEl.getBoundingClientRect();
            const total = Math.max(1, bodyEl.offsetHeight - window.innerHeight * 0.6);
            const scrolled = Math.min(total, Math.max(0, -rect.top + 120));
            bar.style.width = ((scrolled / total) * 100) + '%';
        };
        window.addEventListener('scroll', updateBar, { passive: true });
        updateBar();
    }

    // Auto-build Sticky TOC from H2/H3 + Scroll Spy + Mobile Collapsible Toggle
    const articleLayout = document.getElementById('rl27-article-layout');
    const tocAside = document.getElementById('rl27-toc-aside');
    const tocToggle = document.getElementById('rl27-toc-toggle');
    const tocCount = document.getElementById('rl27-toc-count');
    const tocNav = document.getElementById('rl27-toc-nav');
    if (bodyEl && tocAside && tocNav) {
        const setTocOpen = (open) => {
            tocAside.setAttribute('data-open', open ? 'true' : 'false');
            if (tocToggle) tocToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        setTocOpen(window.innerWidth >= 1024);

        if (tocToggle) {
            tocToggle.addEventListener('click', () => {
                const isOpen = tocAside.getAttribute('data-open') === 'true';
                setTocOpen(!isOpen);
            });
        }

        const headings = [...bodyEl.querySelectorAll('h2, h3')];
        if (headings.length === 0) {
            tocAside.classList.add('hidden');
            articleLayout?.classList.add('no-toc');
        } else {
            tocAside.classList.remove('hidden');
            articleLayout?.classList.remove('no-toc');
            if (tocCount) tocCount.textContent = `(${headings.length})`;
            const links = [];
            headings.forEach((h, idx) => {
                if (!h.id) h.id = 'bagian-' + (idx + 1);
                const a = document.createElement('a');
                a.href = '#' + h.id;
                a.textContent = h.textContent.trim();
                if (h.tagName === 'H3') a.style.paddingLeft = '10px';
                a.addEventListener('click', () => {
                    if (window.innerWidth < 1024) setTocOpen(false);
                });
                tocNav.appendChild(a);
                links.push({ id: h.id, el: a });
            });

            if ('IntersectionObserver' in window) {
                const obs = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) return;
                        links.forEach((item) => item.el.classList.toggle('is-active', item.id === entry.target.id));
                    });
                }, { rootMargin: '-96px 0px -65% 0px', threshold: 0 });
                headings.forEach((h) => obs.observe(h));
            }
        }
    }

    // Copy Link & Web Share API
    const copyBtn = document.getElementById('rl27-copy-link-btn');
    copyBtn?.addEventListener('click', async () => {
        const url = copyBtn.dataset.url || window.location.href;
        try {
            await navigator.clipboard.writeText(url);
            copyBtn.textContent = 'Tersalin!';
            setTimeout(() => { copyBtn.textContent = 'Salin Link'; }, 1800);
        } catch (e) {}
    });

    const shareBtn = document.getElementById('rl27-web-share-btn');
    shareBtn?.addEventListener('click', async () => {
        if (navigator.share) {
            try {
                await navigator.share({ title: document.title, url: window.location.href });
                return;
            } catch (e) {}
        }
        copyBtn?.click();
    });
})();
</script>
@endpush
