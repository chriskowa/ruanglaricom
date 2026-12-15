@php
    $isEditorialFirstPage = $articles->currentPage() === 1
        && ! request()->filled('q')
        && $articles->count() >= 4;

    $leadArticle = $isEditorialFirstPage ? $articles->first() : null;
    $editorPicks = $isEditorialFirstPage ? $articles->slice(1, 3)->values() : collect();
    $listArticles = $isEditorialFirstPage ? $articles->slice(4) : $articles;

    $estimateReadTime = static function ($art): int {
        $text = strip_tags((string) ($art->localized_content ?: $art->localized_excerpt ?: ''));
        $words = str_word_count($text);

        return max(2, (int) ceil(($words ?: 300) / 180));
    };
@endphp

@if($articles->isEmpty())
    <div class="rounded-lg border border-rl-border bg-rl-surface p-10 text-center space-y-3">
        <div class="rl27-mono text-[11px] text-rl-muted">TIDAK ADA HASIL</div>
        <h2 class="text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Artikel tidak ditemukan</h2>
        <p class="text-sm text-rl-secondary max-w-md mx-auto">
            Coba gunakan kata kunci pencarian lain atau pilih topik kategori yang berbeda.
        </p>
        <div class="pt-2">
            <a href="{{ route('blog.index') }}" class="rl27-btn rl27-btn-primary !min-h-[42px] !text-xs">
                Reset Filter Artikel
            </a>
        </div>
    </div>
@else
    {{-- 1. CINEMATIC FEATURED STORY (Page 1 Editorial Lead) --}}
    @if($leadArticle)
        @php
            $leadImg = method_exists($leadArticle, 'getFeaturedImageUrl')
                ? $leadArticle->getFeaturedImageUrl()
                : asset('ruanglari.webp');
            $leadDt = $leadArticle->published_at ?: $leadArticle->created_at;
        @endphp
        <article class="rl27-featured-story mb-8">
            <div class="rl27-featured-photo" aria-hidden="true">
                <img src="{{ $leadImg }}"
                     alt="{{ $leadArticle->localized_title }}"
                     fetchpriority="high"
                     width="1200"
                     height="700"
                     onerror="this.onerror=null; this.src='{{ asset('ruanglari.webp') }}';">
            </div>
            <div class="rl27-featured-copy">
                <div class="rl27-eyebrow rl27-eyebrow--light">
                    <span>{{ $leadArticle->category?->name ?? 'Featured Story' }}</span>
                </div>
                <h2>
                    <a href="{{ route('blog.show', $leadArticle->slug) }}" class="hover:underline decoration-2 underline-offset-4">
                        {{ $leadArticle->localized_title }}
                    </a>
                </h2>
                <p>
                    {{ $leadArticle->localized_excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $leadArticle->localized_content), 165) }}
                </p>
                <div class="flex flex-wrap items-center gap-3 text-[11px] rl27-mono text-slate-300 mb-6">
                    <span>{{ optional($leadDt)->translatedFormat('d M Y') }}</span>
                    <span>&bull;</span>
                    <span>{{ $estimateReadTime($leadArticle) }} menit baca</span>
                    <span>&bull;</span>
                    <span>{{ number_format((int) ($leadArticle->views_count ?? 0)) }} dibaca</span>
                </div>
                <a href="{{ route('blog.show', $leadArticle->slug) }}" class="rl27-btn rl27-btn-hero !min-h-[44px] !px-5 !text-xs">
                    Baca Artikel Utama <span class="rl27-arrow">&nearr;</span>
                </a>
            </div>
        </article>
    @endif

    {{-- 2. ASYMMETRIC EDITOR'S PICKS (1 Large + 2 Compact Stacked) --}}
    @if($editorPicks->isNotEmpty())
        @php
            $pickMain = $editorPicks->get(0);
            $pickSide = $editorPicks->slice(1);
        @endphp
        <section class="mb-10" aria-label="Pilihan Editor">
            <div class="flex items-end justify-between gap-4 border-b border-rl-border pb-3 mb-5">
                <div>
                    <div class="rl27-eyebrow">Pilihan Editor</div>
                    <h2 class="text-2xl font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">Bacaan Unggulan</h2>
                </div>
                <span class="rl27-mono text-[10px] text-rl-muted">CURATED READS</span>
            </div>

            <div class="rl27-editors-grid">
                @if($pickMain)
                    @php
                        $pmImg = method_exists($pickMain, 'getFeaturedImageUrl') ? $pickMain->getFeaturedImageUrl() : asset('ruanglari.webp');
                        $pmDt = $pickMain->published_at ?: $pickMain->created_at;
                    @endphp
                    <article class="rl27-editor-feature group">
                        <a href="{{ route('blog.show', $pickMain->slug) }}" class="block w-full h-full">
                            <img src="{{ $pmImg }}"
                                 alt="{{ $pickMain->localized_title }}"
                                 loading="lazy"
                                 width="760"
                                 height="520"
                                 onerror="this.onerror=null; this.src='{{ asset('ruanglari.webp') }}';">
                            <div class="absolute inset-x-0 bottom-0 p-6 sm:p-7">
                                <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-hero-accent);">
                                    {{ $pickMain->category?->name ?? 'Editorial' }}
                                </span>
                                <h3 class="mt-2 text-2xl sm:text-3xl font-bold text-white leading-tight group-hover:underline" style="font-family: var(--rl27-display);">
                                    {{ $pickMain->localized_title }}
                                </h3>
                                <p class="mt-2 text-xs sm:text-sm text-slate-300 line-clamp-2 max-w-lg">
                                    {{ $pickMain->localized_excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $pickMain->localized_content), 130) }}
                                </p>
                                <div class="mt-3 text-[11px] rl27-mono text-slate-400">
                                    {{ optional($pmDt)->translatedFormat('d M Y') }} &middot; {{ number_format((int) ($pickMain->views_count ?? 0)) }} dibaca
                                </div>
                            </div>
                        </a>
                    </article>
                @endif

                <div class="rl27-editor-stack">
                    @foreach($pickSide as $ps)
                        @php
                            $psImg = method_exists($ps, 'getFeaturedImageUrl') ? $ps->getFeaturedImageUrl() : asset('ruanglari.webp');
                            $psDt = $ps->published_at ?: $ps->created_at;
                        @endphp
                        <article class="rl27-editor-small group">
                            <a href="{{ route('blog.show', $ps->slug) }}" class="block h-full min-h-[160px] bg-rl-surface-2 overflow-hidden">
                                <img src="{{ $psImg }}"
                                     alt="{{ $ps->localized_title }}"
                                     loading="lazy"
                                     width="320"
                                     height="240"
                                     class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                     onerror="this.onerror=null; this.src='{{ asset('ruanglari.webp') }}';">
                            </a>
                            <div class="p-4 flex flex-col justify-center">
                                <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">
                                    {{ $ps->category?->name ?? 'Journal' }}
                                </span>
                                <h3 class="mt-1.5 text-base font-bold text-rl-text leading-snug line-clamp-2 group-hover:text-rl-accent transition-colors" style="font-family: var(--rl27-display);">
                                    <a href="{{ route('blog.show', $ps->slug) }}">{{ $ps->localized_title }}</a>
                                </h3>
                                <div class="mt-2.5 text-[10px] rl27-mono text-rl-muted">
                                    {{ optional($psDt)->translatedFormat('d M Y') }} &middot; {{ number_format((int) ($ps->views_count ?? 0)) }} dibaca
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 3. LATEST STORIES READABLE EDITORIAL LIST --}}
    @if($listArticles->isNotEmpty())
        <section aria-label="Daftar Artikel Terbaru">
            <div class="flex items-center justify-between gap-4 border-b border-rl-border pb-3 mb-2">
                <h2 class="text-lg font-bold text-rl-text" style="font-family: var(--rl27-display);">
                    {{ $isEditorialFirstPage ? 'Artikel Terbaru Lainnya' : 'Daftar Artikel' }}
                </h2>
                <span class="rl27-mono text-[10px] text-rl-muted">
                    Hal. {{ $articles->currentPage() }} dari {{ $articles->lastPage() }} &middot; {{ number_format($articles->total()) }} artikel
                </span>
            </div>

            <div class="flex flex-col">
                @foreach($listArticles as $a)
                    @php
                        $img = method_exists($a, 'getFeaturedImageUrl') ? $a->getFeaturedImageUrl() : asset('ruanglari.webp');
                        $dt = $a->published_at ?: $a->created_at;
                    @endphp
                    <article class="rl27-article-row group">
                        <a href="{{ route('blog.show', $a->slug) }}" class="rl27-article-thumb block">
                            <img src="{{ $img }}"
                                 alt="{{ $a->localized_title }}"
                                 loading="lazy"
                                 width="392"
                                 height="270"
                                 onerror="this.onerror=null; this.src='{{ asset('ruanglari.webp') }}';">
                        </a>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-[10px] rl27-mono">
                                <span class="font-bold" style="color: var(--rl27-accent-text);">
                                    {{ $a->category?->name ?? 'Journal' }}
                                </span>
                                <span class="text-rl-muted">&bull;</span>
                                <time datetime="{{ optional($dt)->toIso8601String() }}" class="text-rl-muted">
                                    {{ optional($dt)->translatedFormat('d M Y') }}
                                </time>
                            </div>
                            <h3 class="mt-1.5 text-lg sm:text-xl font-bold text-rl-text leading-snug group-hover:text-rl-accent transition-colors" style="font-family: var(--rl27-display);">
                                <a href="{{ route('blog.show', $a->slug) }}">{{ $a->localized_title }}</a>
                            </h3>
                            <p class="mt-1.5 text-xs sm:text-sm text-rl-secondary leading-relaxed line-clamp-2">
                                {{ $a->localized_excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $a->localized_content), 145) }}
                            </p>
                            <div class="mt-3 flex items-center justify-between gap-3 text-[11px] rl27-mono text-rl-muted">
                                <span>{{ $estimateReadTime($a) }} mnt baca &middot; {{ number_format((int) ($a->views_count ?? 0)) }} dibaca</span>
                                <a href="{{ route('blog.show', $a->slug) }}" class="font-bold text-rl-text group-hover:text-rl-accent transition-colors">
                                    Baca &nearr;
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if($articles->hasPages())
        <div class="mt-10 flex justify-center w-full blog-ajax-pagination">
            {{ $articles->links('partials.pagination-circle') }}
        </div>
    @endif
@endif
