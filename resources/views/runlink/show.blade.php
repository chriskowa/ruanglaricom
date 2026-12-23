@php
    $fontMap = [
        'inter_tight' => "'Inter Tight', sans-serif",
        'sora' => "'Sora', sans-serif",
        'space_grotesk' => "'Space Grotesk', sans-serif",
    ];
    $headingFontFamily = $fontMap[$page->heading_font] ?? $fontMap['inter_tight'];
    $buttonRadius = match ($page->button_style) {
        'soft' => '12px',
        default => '8px',
    };
    $isOutlineBtn = $page->button_style === 'outline';
    $isLeft = $page->header_layout === 'left';
    $bg = $page->resolvedBackground();
    $socialLinks = is_array($page->social_links) ? $page->social_links : [];
    $socialLabels = [
        'instagram' => 'Instagram',
        'strava' => 'Strava',
        'tiktok' => 'TikTok',
        'youtube' => 'YouTube',
        'threads' => 'Threads',
        'facebook' => 'Facebook',
    ];
    $pbList = array_filter([
        '5K' => $user->pb_5k,
        '10K' => $user->pb_10k,
        'HM' => $user->pb_hm,
        'FM' => $user->pb_fm,
    ], fn ($v) => ! empty($v) && $v !== '-');
    $roleBadge = match ($user->role) {
        'coach' => 'Coach',
        'eo' => 'Official EO',
        default => 'Runner',
    };
    $canonicalUrl = $page->canonicalPublicUrl($user->username);
    $ogImage = $page->cover_image ? asset('storage/'.$page->cover_image) : $user->avatar_url;

    // Rich SEO promoting bio, services, and products
    $offerSummaryParts = [];
    if ($pacer) {
        $offerSummaryParts[] = 'Jasa Pacer '.$pacer->pace_range.'/km';
    }
    if ($coachPrograms->isNotEmpty()) {
        $offerSummaryParts[] = $coachPrograms->count().' Program Latihan Coach';
    }
    if ($digitalProducts->isNotEmpty()) {
        $offerSummaryParts[] = $digitalProducts->count().' Template & Produk Digital';
    }
    if (isset($services) && $services->isNotEmpty()) {
        $offerSummaryParts[] = $services->count().' Layanan & Jasa Lari';
    }
    if ($marketplaceProducts->isNotEmpty()) {
        $offerSummaryParts[] = $marketplaceProducts->count().' Gear Marketplace';
    }
    $cityLabel = $user->city?->name;

    $autoTitle = $user->name.' (@'.$user->username.') — '
        .($page->headline ?: trim($roleBadge.($pacer ? ' & Verified Pacer' : '').($cityLabel ? ' di '.$cityLabel : '')))
        .' | RuangLari';
    $pageTitle = $page->seo_title ?: $autoTitle;

    $autoDescParts = array_filter([
        $page->bio ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($page->bio))), 110, '') : null,
        !empty($offerSummaryParts) ? 'Tersedia: '.implode(', ', $offerSummaryParts).'.' : null,
        !empty($pbList) ? 'PB '.collect($pbList)->map(fn ($v, $k) => $k.' '.$v)->implode(', ').'.' : null,
        'Booking & beli aman via RunLink RuangLari.',
    ]);
    $pageDesc = $page->seo_description ?: \Illuminate\Support\Str::limit(implode(' ', $autoDescParts), 160, '');

    $seoKeywords = implode(', ', array_unique(array_filter(array_merge([
        $user->name,
        $user->username,
        $roleBadge.' lari',
        $pacer ? 'jasa pacer '.$cityLabel : null,
        $coachPrograms->isNotEmpty() ? 'coach lari '.$cityLabel : null,
        $digitalProducts->isNotEmpty() ? 'template lari, training plan pdf' : null,
        $cityLabel ? 'pelari '.$cityLabel : null,
        'RuangLari',
        'RunLink',
    ], $digitalProducts->pluck('title')->take(3)->all()))));

    // Structured Data (JSON-LD @graph): Breadcrumb + ProfilePage/Person + ItemList of Services & Products
    $sameAsUrls = array_values(array_filter($socialLinks, fn ($u) => is_string($u) && preg_match('#^https?://#i', $u)));
    $catalogItems = [];
    $pos = 1;
    if ($pacer) {
        $minPacerRate = $pacer->activeRates->min('price');
        $serviceNode = [
            '@type' => 'Service',
            'name' => 'Jasa Pacer Resmi '.$user->name,
            'description' => 'Pendampingan pace '.$pacer->pace_range.'/km ('.$pacer->category.')'.($cityLabel ? ' di '.$cityLabel : '').'.',
            'url' => route('pacer.show', $pacer->seo_slug),
            'provider' => ['@type' => 'Person', 'name' => $user->name],
        ];
        if ($minPacerRate !== null) {
            $serviceNode['offers'] = [
                '@type' => 'Offer',
                'price' => (int) round((float) $minPacerRate),
                'priceCurrency' => 'IDR',
                'availability' => 'https://schema.org/InStock',
                'url' => route('pacer.show', $pacer->seo_slug),
            ];
        }
        $catalogItems[] = ['@type' => 'ListItem', 'position' => $pos++, 'item' => $serviceNode];
    }
    foreach (($services ?? collect()) as $svc) {
        $svcOffers = $svc->activePackages->map(fn ($pkg) => [
            '@type' => 'Offer',
            'name' => $pkg->name,
            'price' => (int) round((float) $pkg->price),
            'priceCurrency' => 'IDR',
            'availability' => 'https://schema.org/InStock',
            'url' => route('runlink.service', [$user->username, $svc->slug]),
        ])->values()->all();
        $catalogItems[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'item' => array_filter([
                '@type' => 'Service',
                'name' => $svc->title,
                'description' => $svc->summary ?: $svc->categoryLabel(),
                'serviceType' => $svc->categoryLabel(),
                'areaServed' => $svc->service_area ?: $cityLabel,
                'url' => route('runlink.service', [$user->username, $svc->slug]),
                'provider' => ['@type' => 'Person', 'name' => $user->name],
                'hasOfferCatalog' => !empty($svcOffers) ? [
                    '@type' => 'OfferCatalog',
                    'name' => 'Paket '.$svc->title,
                    'itemListElement' => $svcOffers,
                ] : null,
            ]),
        ];
    }
    foreach ($digitalProducts as $dp) {
        $catalogItems[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'item' => [
                '@type' => 'Product',
                'name' => $dp->title,
                'description' => $dp->summary ?: $dp->categoryLabel(),
                'category' => $dp->categoryLabel(),
                'url' => route('runlink.product', [$user->username, $dp->slug]),
                'image' => $dp->thumbnail_path ? asset('storage/'.$dp->thumbnail_path) : $user->avatar_url,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => (int) round((float) $dp->price),
                    'priceCurrency' => 'IDR',
                    'availability' => 'https://schema.org/InStock',
                    'url' => route('runlink.product', [$user->username, $dp->slug]),
                ],
            ],
        ];
    }
    foreach ($coachPrograms as $prog) {
        $catalogItems[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'item' => [
                '@type' => 'Course',
                'name' => $prog->title,
                'description' => \Illuminate\Support\Str::limit(strip_tags((string) $prog->description), 160, ''),
                'url' => route('programs.show', $prog->slug),
                'provider' => ['@type' => 'Person', 'name' => $user->name],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => (int) round((float) $prog->price),
                    'priceCurrency' => 'IDR',
                    'availability' => 'https://schema.org/InStock',
                ],
            ],
        ];
    }
    foreach ($marketplaceProducts as $mp) {
        $imgPath = $mp->primaryImage?->image_path ?? null;
        $catalogItems[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'item' => [
                '@type' => 'Product',
                'name' => $mp->title,
                'url' => route('marketplace.show', $mp->slug),
                'image' => $imgPath ? (str_starts_with($imgPath, 'http') ? $imgPath : asset('storage/'.$imgPath)) : $user->avatar_url,
                'offers' => [
                    '@type' => 'Offer',
                    'price' => (int) round((float) $mp->price),
                    'priceCurrency' => 'IDR',
                    'availability' => 'https://schema.org/InStock',
                    'url' => route('marketplace.show', $mp->slug),
                ],
            ],
        ];
    }

    $jsonLdGraph = [
        '@context' => 'https://schema.org',
        '@graph' => array_values(array_filter([
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $user->name.' (@'.$user->username.')', 'item' => $canonicalUrl],
                ],
            ],
            [
                '@type' => 'ProfilePage',
                'url' => $canonicalUrl,
                'name' => $pageTitle,
                'description' => $pageDesc,
                'mainEntity' => array_filter([
                    '@type' => 'Person',
                    'name' => $user->name,
                    'alternateName' => '@'.$user->username,
                    'jobTitle' => trim($roleBadge.($pacer ? ' & Verified Pacer' : '')),
                    'description' => $page->bio ?: $pageDesc,
                    'image' => $user->avatar_url,
                    'url' => $canonicalUrl,
                    'homeLocation' => $cityLabel ? ['@type' => 'Place', 'name' => $cityLabel] : null,
                    'sameAs' => !empty($sameAsUrls) ? $sameAsUrls : null,
                    'knowsAbout' => array_values(array_filter(['Running', 'Endurance Training', $pacer ? 'Pacing' : null, $user->role === 'coach' ? 'Running Coaching' : null])),
                ]),
            ],
            !empty($catalogItems) ? [
                '@type' => 'ItemList',
                'name' => 'Layanan & Produk '.$user->name,
                'numberOfItems' => count($catalogItems),
                'itemListElement' => $catalogItems,
            ] : null,
        ])),
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDesc }}">
    <meta name="keywords" content="{{ $seoKeywords }}">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="RuangLari">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDesc }}">
    <meta property="og:type" content="profile">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDesc }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <script type="application/ld+json">{!! json_encode($jsonLdGraph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @php
        $headingFontGoogleParam = match ($page->heading_font) {
            'sora' => 'Sora:wght@600;700;800',
            'space_grotesk' => 'Space+Grotesk:wght@600;700',
            default => 'Inter+Tight:wght@600;700;800',
        };
    @endphp
    <link href="https://fonts.googleapis.com/css2?family={{ $headingFontGoogleParam }}&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <style>
        :root {
            --rl-bio-bg: {{ $theme['bg'] }};
            --rl-bio-surface: {{ $theme['surface'] }};
            --rl-bio-surface-alt: {{ $theme['surface_alt'] }};
            --rl-bio-border: {{ $theme['border'] }};
            --rl-bio-text: {{ $theme['text'] }};
            --rl-bio-muted: {{ $theme['muted'] }};
            --rl-bio-accent: {{ $theme['accent'] }};
            --rl-bio-accent-fg: {{ $theme['accent_fg'] }};
            --rl-bio-heading-font: {{ $headingFontFamily }};
            --rl-bio-radius: {{ $buttonRadius }};
        }
        body {
            background: var(--rl-bio-bg);
            color: var(--rl-bio-text);
            font-family: 'Inter', system-ui, sans-serif;
            margin: 0;
        }
        .rl-bio-heading {
            font-family: var(--rl-bio-heading-font);
            letter-spacing: -0.03em;
        }
        .rl-bio-card {
            background: var(--rl-bio-surface);
            border: 1px solid var(--rl-bio-border);
            border-radius: var(--rl-bio-radius);
        }
        .rl-bio-link-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            width: 100%;
            padding: 14px 16px;
            border-radius: var(--rl-bio-radius);
            text-decoration: none;
            transition: opacity 0.15s ease;
            border: 1px solid var(--rl-bio-border);
            background: {{ $isOutlineBtn ? 'transparent' : 'var(--rl-bio-surface)' }};
            color: var(--rl-bio-text);
        }
        .rl-bio-link-btn:hover { opacity: 0.9; }
        .rl-bio-link-btn.is-highlighted {
            background: {{ $isOutlineBtn ? 'transparent' : 'var(--rl-bio-accent)' }};
            color: {{ $isOutlineBtn ? 'var(--rl-bio-accent)' : 'var(--rl-bio-accent-fg)' }};
            border-color: var(--rl-bio-accent);
        }
        .rl-bio-accent-btn {
            background: var(--rl-bio-accent);
            color: var(--rl-bio-accent-fg);
            border-radius: var(--rl-bio-radius);
        }
        .rl-bio-muted { color: var(--rl-bio-muted); }
        .rl-bio-mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
        .rl-bio-pill {
            background: var(--rl-bio-surface-alt);
            color: var(--rl-bio-text);
            border: 1px solid var(--rl-bio-border);
        }
    </style>
</head>
<body class="min-h-screen antialiased">
    @if($bg['is_custom'])
        <div aria-hidden="true" style="position: fixed; inset: 0; z-index: -2; pointer-events: none; {{ $bg['css'] }}"></div>
        @if($bg['overlay_alpha'] > 0)
            <div aria-hidden="true" style="position: fixed; inset: 0; z-index: -1; pointer-events: none; background: rgba(8, 10, 13, {{ $bg['overlay_alpha'] }});"></div>
        @endif
    @endif
    <main class="mx-auto w-full max-w-xl px-4 pt-4 pb-16 space-y-5">
        {{-- Top utility bar --}}
        <nav aria-label="Utilitas halaman" class="flex items-center justify-between gap-2 text-xs">
            <a href="{{ url('/') }}" class="rl-bio-mono font-bold tracking-tight {{ $bg['is_custom'] ? 'rl-bio-pill px-2.5 py-1 rounded' : '' }}" style="color: {{ $bg['is_custom'] ? 'var(--rl-bio-text)' : 'var(--rl-bio-muted)' }}; text-decoration: none;">
                RUANGLARI / RUNLINK
            </a>
            <div class="flex items-center gap-2">
                @if(auth()->check() && (int) auth()->id() === (int) $user->id)
                    <a href="{{ route('runlink.edit') }}" class="rl-bio-accent-btn px-2.5 py-1 text-xs font-bold" style="text-decoration: none;">
                        Edit RunLink
                    </a>
                @endif
                <button type="button" id="rlShareBtn" class="rl-bio-pill px-2.5 py-1 rounded text-xs font-semibold cursor-pointer">
                    Bagikan
                </button>
                <button type="button" id="rlQrBtn" class="rl-bio-pill px-2.5 py-1 rounded text-xs font-semibold cursor-pointer">
                    QR
                </button>
            </div>
        </nav>

        @if(session('success'))
            <div class="rl-bio-card p-3 text-xs font-medium" style="border-color: var(--rl-bio-accent);">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rl-bio-card p-3 text-xs font-medium" style="border-color: #ef4444;">{{ session('error') }}</div>
        @endif

        {{-- Identity Header --}}
        <header class="rl-bio-card overflow-hidden">
            @if($page->cover_image)
                <div class="w-full overflow-hidden" style="aspect-ratio: 3 / 1; border-bottom: 1px solid var(--rl-bio-border);">
                    <img src="{{ asset('storage/'.$page->cover_image) }}" alt="Banner {{ $user->name }}" width="1200" height="400" fetchpriority="high" decoding="async" class="w-full h-full object-cover">
                </div>
            @endif
            <div class="p-5 sm:p-6 {{ $isLeft ? 'text-left' : 'text-center' }}">
                <div class="{{ $isLeft ? 'flex items-center gap-4' : 'flex flex-col items-center gap-3' }} {{ $page->cover_image && !$isLeft ? '-mt-14' : '' }}">
                    <img src="{{ $user->avatar_url }}"
                         alt="Foto profil {{ $user->name }}"
                         width="80" height="80"
                         fetchpriority="high" decoding="async"
                         class="w-20 h-20 rounded-full object-cover shrink-0"
                         style="border: 3px solid var(--rl-bio-surface); background: var(--rl-bio-surface-alt);">
                    <div class="min-w-0">
                        <h1 class="rl-bio-heading text-2xl font-bold leading-tight">{{ $user->name }}</h1>
                        <div class="mt-1 flex flex-wrap {{ $isLeft ? 'justify-start' : 'justify-center' }} items-center gap-1.5 text-xs">
                            <span class="rl-bio-mono rl-bio-muted">{{ '@'.$user->username }}</span>
                            <span class="px-2 py-0.5 rounded font-semibold" style="background: var(--rl-bio-accent); color: var(--rl-bio-accent-fg);">{{ $roleBadge }}</span>
                            @if($pacer)
                                <span class="rl-bio-pill px-2 py-0.5 rounded font-semibold">Verified Pacer</span>
                            @endif
                            @if($cityLabel)
                                <span class="rl-bio-muted">&bull; {{ $cityLabel }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if($page->headline)
                    <p class="mt-3 text-sm font-semibold leading-snug">{{ $page->headline }}</p>
                @endif
                @if($page->bio)
                    <p class="mt-1.5 text-xs sm:text-sm rl-bio-muted leading-relaxed whitespace-pre-line">{{ $page->bio }}</p>
                @endif
            </div>
        </header>

        {{-- Dynamic Ordered Sections --}}
        @foreach($sections as $section)
            @continue(!$section['enabled'])

            @if($section['key'] === 'pb' && !empty($pbList))
                <section class="rl-bio-card p-4" aria-label="Personal Best">
                    <div class="rl-bio-mono text-xs font-bold uppercase rl-bio-muted mb-2.5">Personal Best</div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($pbList as $dist => $time)
                            <div class="p-2.5 rounded-md text-center" style="background: var(--rl-bio-surface-alt); border: 1px solid var(--rl-bio-border);">
                                <div class="rl-bio-mono text-xs rl-bio-muted">{{ $dist }}</div>
                                <div class="rl-bio-mono text-sm font-bold mt-0.5">{{ $time }}</div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($section['key'] === 'links' && $links->isNotEmpty())
                <section class="space-y-2.5" aria-label="Tautan Kustom">
                    @foreach($links as $link)
                        <a href="{{ route('runlink.go', [$user->username, $link->id]) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rl-bio-link-btn {{ $link->is_highlighted ? 'is-highlighted' : '' }}">
                            <div class="min-w-0">
                                <div class="text-sm font-bold truncate">{{ $link->title }}</div>
                                @if($link->subtitle)
                                    <div class="text-xs opacity-80 mt-0.5 truncate">{{ $link->subtitle }}</div>
                                @endif
                            </div>
                            <span class="rl-bio-mono text-xs shrink-0 font-bold">&nearr;</span>
                        </a>
                    @endforeach
                </section>
            @endif

            @if($section['key'] === 'services' && isset($services) && $services->isNotEmpty())
                <section class="space-y-2.5" aria-label="Layanan dan Jasa Berpaket">
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="rl-bio-heading text-base font-bold">Layanan &amp; Jasa</h2>
                        <span class="rl-bio-mono text-xs rl-bio-muted">{{ $services->count() }} layanan</span>
                    </div>
                    <div class="space-y-2.5">
                        @foreach($services as $svc)
                            @php $minSvcPrice = $svc->startingPrice(); @endphp
                            <a href="{{ route('runlink.service', [$user->username, $svc->slug]) }}" class="rl-bio-card p-3.5 block space-y-2.5" style="text-decoration: none; color: inherit;">
                                <div class="flex items-start gap-3">
                                    @if($svc->thumbnail_path)
                                        <img src="{{ asset('storage/'.$svc->thumbnail_path) }}" alt="{{ $svc->title }}" width="64" height="64" loading="lazy" decoding="async" class="w-16 h-16 rounded-md object-cover shrink-0" style="border: 1px solid var(--rl-bio-border);">
                                    @else
                                        <div class="w-16 h-16 rounded-md flex items-center justify-center rl-bio-mono text-xs font-bold shrink-0" style="background: var(--rl-bio-surface-alt); border: 1px solid var(--rl-bio-border);">
                                            JASA
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs rl-bio-muted">{{ $svc->serviceModeLabel() }}{{ $svc->service_area ? ' • '.$svc->service_area : '' }}</div>
                                        <h3 class="text-sm font-bold leading-snug truncate mt-0.5">{{ $svc->title }}</h3>
                                        @if($svc->summary)
                                            <div class="text-xs rl-bio-muted truncate mt-0.5">{{ $svc->summary }}</div>
                                        @endif
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="text-xs rl-bio-muted">Mulai</div>
                                        <div class="rl-bio-mono text-xs font-bold" style="color: var(--rl-bio-accent);">
                                            {{ $minSvcPrice !== null ? 'Rp '.number_format($minSvcPrice, 0, ',', '.') : '-' }}
                                        </div>
                                    </div>
                                </div>
                                @if($svc->activePackages->isNotEmpty())
                                    <div class="flex flex-wrap gap-1.5 pt-1" style="border-top: 1px solid var(--rl-bio-border);">
                                        @foreach($svc->activePackages->take(3) as $pkg)
                                            <span class="rl-bio-pill px-2 py-0.5 rounded text-xs">
                                                {{ $pkg->name }} &bull; <span class="rl-bio-mono font-semibold">Rp {{ number_format((int) round((float) $pkg->price), 0, ',', '.') }}</span>
                                            </span>
                                        @endforeach
                                        @if($svc->activePackages->count() > 3)
                                            <span class="text-xs rl-bio-muted self-center">+{{ $svc->activePackages->count() - 3 }} paket</span>
                                        @endif
                                    </div>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($section['key'] === 'digital_products' && $digitalProducts->isNotEmpty())
                <section class="space-y-2.5" aria-label="Produk Digital dan Template">
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="rl-bio-heading text-base font-bold">Produk Digital &amp; Template</h2>
                        <span class="rl-bio-mono text-xs rl-bio-muted">{{ $digitalProducts->count() }} item</span>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5">
                        @foreach($digitalProducts as $dp)
                            <a href="{{ route('runlink.product', [$user->username, $dp->slug]) }}" class="rl-bio-card p-3.5 flex items-center gap-3.5" style="text-decoration: none; color: inherit;">
                                @if($dp->thumbnail_path)
                                    <img src="{{ asset('storage/'.$dp->thumbnail_path) }}" alt="{{ $dp->title }}" width="64" height="64" loading="lazy" decoding="async" class="w-16 h-16 rounded-md object-cover shrink-0" style="border: 1px solid var(--rl-bio-border);">
                                @else
                                    <div class="w-16 h-16 rounded-md flex items-center justify-center rl-bio-mono text-xs font-bold shrink-0" style="background: var(--rl-bio-surface-alt); border: 1px solid var(--rl-bio-border);">
                                        {{ strtoupper(pathinfo($dp->file_original_name, PATHINFO_EXTENSION) ?: 'FILE') }}
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs rl-bio-muted">{{ $dp->categoryLabel() }}</div>
                                    <h3 class="text-sm font-bold leading-snug truncate mt-0.5">{{ $dp->title }}</h3>
                                    @if($dp->summary)
                                        <div class="text-xs rl-bio-muted truncate mt-0.5">{{ $dp->summary }}</div>
                                    @endif
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="rl-bio-mono text-xs font-bold" style="color: var(--rl-bio-accent);">
                                        {{ $dp->isFree() ? 'GRATIS' : 'Rp '.number_format((int) round((float) $dp->price), 0, ',', '.') }}
                                    </div>
                                    <div class="text-xs rl-bio-muted mt-0.5">Lihat &rarr;</div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($section['key'] === 'pacer' && $pacer)
                <section class="rl-bio-card p-4 space-y-3" aria-label="Jasa Pacer Resmi">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="rl-bio-mono text-xs rl-bio-muted uppercase">Jasa Pacer Resmi</div>
                            <h2 class="rl-bio-heading text-base font-bold mt-0.5">Booking Pacer {{ $user->name }}</h2>
                            <div class="rl-bio-mono text-xs rl-bio-muted mt-1">
                                Range pace: {{ $pacer->pace_range }} /km &bull; {{ $pacer->total_races ?? 0 }} race
                            </div>
                        </div>
                        @if($pacer->avg_rating)
                            <span class="rl-bio-pill px-2 py-0.5 rounded rl-bio-mono text-xs font-bold">{{ number_format((float) $pacer->avg_rating, 1) }}/5</span>
                        @endif
                    </div>
                    <a href="{{ route('pacer.show', $pacer->seo_slug) }}" class="rl-bio-accent-btn block w-full py-2.5 px-4 text-center text-xs font-bold" style="text-decoration: none;">
                        Cek Ketersediaan &amp; Jadwal Pacer &rarr;
                    </a>
                </section>
            @endif

            @if($section['key'] === 'coach_programs' && $coachPrograms->isNotEmpty())
                <section class="space-y-2.5" aria-label="Program Latihan Coach">
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="rl-bio-heading text-base font-bold">Program Latihan Coach</h2>
                        <span class="rl-bio-mono text-xs rl-bio-muted">{{ $coachPrograms->count() }} program</span>
                    </div>
                    <div class="space-y-2">
                        @foreach($coachPrograms as $prog)
                            <a href="{{ route('programs.show', $prog->slug) }}" class="rl-bio-card p-3.5 flex items-center justify-between gap-3" style="text-decoration: none; color: inherit;">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold truncate">{{ $prog->title }}</h3>
                                    <div class="text-xs rl-bio-muted mt-0.5">
                                        {{ $prog->duration_weeks ? $prog->duration_weeks.' minggu' : 'Program Lari' }}
                                        {{ $prog->distance_target ? ' &bull; '.$prog->distance_target : '' }}
                                    </div>
                                </div>
                                <span class="rl-bio-mono text-xs font-bold shrink-0" style="color: var(--rl-bio-accent);">
                                    {{ (float) $prog->price > 0 ? 'Rp '.number_format((int) round((float) $prog->price), 0, ',', '.') : 'Gratis' }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($section['key'] === 'marketplace' && $marketplaceProducts->isNotEmpty())
                <section class="space-y-2.5" aria-label="Produk Marketplace">
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="rl-bio-heading text-base font-bold">Produk Marketplace</h2>
                        <a href="{{ route('marketplace.seller.store', $user->username) }}" class="text-xs font-semibold" style="color: var(--rl-bio-accent); text-decoration: none;">
                            Lihat Semua &rarr;
                        </a>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach($marketplaceProducts as $mp)
                            @php $imgPath = $mp->primaryImage?->image_path ?? null; @endphp
                            <a href="{{ route('marketplace.show', $mp->slug) }}" class="rl-bio-card overflow-hidden block" style="text-decoration: none; color: inherit;">
                                <div class="aspect-square w-full overflow-hidden" style="background: var(--rl-bio-surface-alt);">
                                    @if($imgPath)
                                        <img src="{{ str_starts_with($imgPath, 'http') ? $imgPath : asset('storage/'.$imgPath) }}" alt="{{ $mp->title }}" width="300" height="300" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                    @endif
                                </div>
                                <div class="p-2.5 space-y-1">
                                    <h3 class="text-xs font-bold leading-snug line-clamp-2">{{ $mp->title }}</h3>
                                    <div class="rl-bio-mono text-xs font-bold" style="color: var(--rl-bio-accent);">
                                        Rp {{ number_format((int) round((float) $mp->price), 0, ',', '.') }}
                                    </div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($section['key'] === 'socials' && !empty($socialLinks))
                <section class="flex flex-wrap justify-center gap-2 pt-1" aria-label="Media Sosial">
                    @foreach($socialLinks as $key => $url)
                        @continue(empty($url) || !preg_match('#^https?://#i', (string) $url))
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="rl-bio-pill px-3 py-1.5 rounded-md text-xs font-semibold" style="text-decoration: none;">
                            {{ $socialLabels[$key] ?? ucfirst($key) }}
                        </a>
                    @endforeach
                </section>
            @endif
        @endforeach

        {{-- Footer & Report --}}
        <footer class="pt-4 text-center space-y-2 text-xs rl-bio-muted">
            <div class="flex items-center justify-center gap-3">
                <a href="{{ route('runner.profile.show', $user->username) }}" class="hover:underline" style="color: inherit;">Profil Runner</a>
                <span>&bull;</span>
                <button type="button" id="rlReportToggle" class="bg-transparent border-0 p-0 text-xs underline cursor-pointer" style="color: inherit;">Laporkan Halaman</button>
            </div>
            <div class="rl-bio-mono text-xs">
                Dibuat dengan RunLink di <a href="{{ url('/') }}" style="color: var(--rl-bio-text); text-decoration: none; font-weight: 700;">RuangLari</a>
            </div>
        </footer>

        {{-- Inline Report Form --}}
        <form id="rlReportForm" method="POST" action="{{ route('runlink.report', $user->username) }}" class="rl-bio-card p-4 space-y-3 hidden">
            @csrf
            <div class="text-xs font-bold">Laporkan Halaman RunLink Ini</div>
            <select name="reason" required class="w-full px-3 py-2 rounded-md text-xs" style="background: var(--rl-bio-surface-alt); border: 1px solid var(--rl-bio-border); color: var(--rl-bio-text);">
                @foreach(\App\Models\RunLinkReport::REASONS as $rk => $rl)
                    <option value="{{ $rk }}">{{ $rl }}</option>
                @endforeach
            </select>
            <textarea name="details" rows="2" placeholder="Jelaskan alasan laporan secara singkat..." class="w-full px-3 py-2 rounded-md text-xs" style="background: var(--rl-bio-surface-alt); border: 1px solid var(--rl-bio-border); color: var(--rl-bio-text);"></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" id="rlReportCancel" class="rl-bio-pill px-3 py-1.5 rounded-md text-xs cursor-pointer">Batal</button>
                <button type="submit" class="rl-bio-accent-btn px-3.5 py-1.5 text-xs font-bold border-0 cursor-pointer">Kirim Laporan</button>
            </div>
        </form>
    </main>

    {{-- QR Modal --}}
    <div id="rlQrModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" style="background: rgba(0,0,0,0.75);">
        <div class="rl-bio-card p-6 max-w-xs w-full text-center space-y-3">
            <div class="rl-bio-heading text-base font-bold">QR RunLink</div>
            <div class="inline-block p-3 rounded-lg bg-white">
                <div id="rlQrContainer"></div>
            </div>
            <div class="rl-bio-mono text-xs rl-bio-muted break-all">{{ $canonicalUrl }}</div>
            <button type="button" id="rlQrClose" class="rl-bio-accent-btn w-full py-2 text-xs font-bold border-0 cursor-pointer">Tutup</button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var shareBtn = document.getElementById('rlShareBtn');
            var qrBtn = document.getElementById('rlQrBtn');
            var qrModal = document.getElementById('rlQrModal');
            var qrClose = document.getElementById('rlQrClose');
            var qrContainer = document.getElementById('rlQrContainer');
            var reportToggle = document.getElementById('rlReportToggle');
            var reportForm = document.getElementById('rlReportForm');
            var reportCancel = document.getElementById('rlReportCancel');
            var qrLoading = false;

            function renderQrCode() {
                if (qrContainer && !qrContainer.hasChildNodes() && typeof QRCode !== 'undefined') {
                    new QRCode(qrContainer, { text: @json($canonicalUrl), width: 176, height: 176, colorDark: '#101713', colorLight: '#ffffff' });
                }
            }

            if (shareBtn) {
                shareBtn.addEventListener('click', async function () {
                    var url = @json($canonicalUrl);
                    if (navigator.share) {
                        try { await navigator.share({ title: @json($pageTitle), url: url }); } catch (e) {}
                    } else if (navigator.clipboard) {
                        try { await navigator.clipboard.writeText(url); shareBtn.textContent = 'Disalin'; setTimeout(function(){ shareBtn.textContent = 'Bagikan'; }, 1800); } catch (e) {}
                    }
                });
            }
            if (qrBtn && qrModal) {
                qrBtn.addEventListener('click', function () {
                    qrModal.classList.remove('hidden');
                    qrModal.classList.add('flex');
                    if (typeof QRCode !== 'undefined') {
                        renderQrCode();
                    } else if (!qrLoading) {
                        qrLoading = true;
                        var s = document.createElement('script');
                        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
                        s.onload = renderQrCode;
                        document.head.appendChild(s);
                    }
                });
            }
            if (qrClose && qrModal) {
                qrClose.addEventListener('click', function () { qrModal.classList.add('hidden'); qrModal.classList.remove('flex'); });
            }
            if (reportToggle && reportForm) {
                reportToggle.addEventListener('click', function () { reportForm.classList.toggle('hidden'); });
            }
            if (reportCancel && reportForm) {
                reportCancel.addEventListener('click', function () { reportForm.classList.add('hidden'); });
            }
        });
    </script>
</body>
</html>
