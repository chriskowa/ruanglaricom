@php
    $productUrl = route('runlink.product', [$user->username, $product->slug]);
    $profileUrl = route('runlink.show', $user->username);
    $productImage = $product->thumbnail_path ? asset('storage/'.$product->thumbnail_path) : $user->avatar_url;
    $seoTitle = $product->title.' — '.$product->categoryLabel().' oleh '.$user->name.' | RunLink RuangLari';
    $seoDesc = \Illuminate\Support\Str::limit(trim(strip_tags((string) ($product->summary ?: $product->description ?: $product->categoryLabel().' untuk pelari oleh '.$user->name.'.'))), 158, '');
    $productJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $user->name.' (@'.$user->username.')', 'item' => $profileUrl],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $product->title, 'item' => $productUrl],
                ],
            ],
            [
                '@type' => 'Product',
                'name' => $product->title,
                'description' => $seoDesc,
                'category' => $product->categoryLabel(),
                'image' => $productImage,
                'url' => $productUrl,
                'brand' => ['@type' => 'Person', 'name' => $user->name, 'url' => $profileUrl],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => (int) round((float) $product->price),
                    'priceCurrency' => 'IDR',
                    'availability' => $product->isPubliclyVisible() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'url' => $productUrl,
                ],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="robots" content="{{ $product->isPubliclyVisible() ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' }}">
    <link rel="canonical" href="{{ $productUrl }}">
    <meta property="og:site_name" content="RuangLari">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $productUrl }}">
    <meta property="og:image" content="{{ $productImage }}">
    <meta property="product:price:amount" content="{{ (int) round((float) $product->price) }}">
    <meta property="product:price:currency" content="IDR">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $productImage }}">
    <script type="application/ld+json">{!! json_encode($productJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @vite(['resources/css/app.css'])
    <style>
        body { background: {{ $theme['bg'] }}; color: {{ $theme['text'] }}; font-family: 'Inter', system-ui, sans-serif; }
        .rl-card { background: {{ $theme['surface'] }}; border: 1px solid {{ $theme['border'] }}; border-radius: 10px; }
        .rl-accent-btn { background: {{ $theme['accent'] }}; color: {{ $theme['accent_fg'] }}; border-radius: 8px; }
        .rl-muted { color: {{ $theme['muted'] }}; }
        .rl-mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="min-h-screen antialiased">
    <div class="mx-auto max-w-2xl px-4 py-8 space-y-5">
        <a href="{{ $profileUrl }}" class="inline-flex items-center gap-1.5 text-xs font-semibold rl-muted" style="text-decoration: none;">
            &larr; Kembali ke RunLink {{ '@'.$user->username }}
        </a>

        @if(session('error'))
            <div class="rl-card p-3.5 text-xs" style="border-color: #ef4444;">{{ session('error') }}</div>
        @endif

        <article class="rl-card overflow-hidden">
            @if($product->thumbnail_path)
                <div class="aspect-video w-full overflow-hidden" style="background: {{ $theme['surface_alt'] }}; border-bottom: 1px solid {{ $theme['border'] }};">
                    <img src="{{ asset('storage/'.$product->thumbnail_path) }}" alt="{{ $product->title }}" width="750" height="422" fetchpriority="high" decoding="async" class="w-full h-full object-cover">
                </div>
            @endif
            <div class="p-6 space-y-4">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rl-mono px-2 py-0.5 rounded" style="background: {{ $theme['surface_alt'] }}; border: 1px solid {{ $theme['border'] }};">
                        {{ $product->categoryLabel() }}
                    </span>
                    <span class="rl-mono rl-muted">
                        {{ strtoupper(pathinfo($product->file_original_name, PATHINFO_EXTENSION) ?: 'FILE') }} &bull; {{ $product->formattedFileSize() }}
                    </span>
                    @if(!$product->isPubliclyVisible() && $isOwner)
                        <span class="rl-mono px-2 py-0.5 rounded bg-amber-950 text-amber-300 border border-amber-800">
                            {{ $product->moderationLabel() }} (hanya terlihat olehmu)
                        </span>
                    @endif
                </div>

                <div>
                    <h1 class="text-2xl font-bold leading-tight" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                        {{ $product->title }}
                    </h1>
                    @if($product->summary)
                        <p class="text-sm rl-muted mt-1.5">{{ $product->summary }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 py-3" style="border-top: 1px solid {{ $theme['border'] }}; border-bottom: 1px solid {{ $theme['border'] }};">
                    <div>
                        <div class="text-xs rl-muted">Harga Produk Digital</div>
                        <div class="rl-mono text-2xl font-bold" style="color: {{ $theme['accent'] }};">
                            {{ $product->isFree() ? 'GRATIS' : 'Rp '.number_format((int) round((float) $product->price), 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-right text-xs rl-muted">
                        <div>Oleh <strong style="color: {{ $theme['text'] }};">{{ $user->name }}</strong></div>
                        <div class="rl-mono mt-0.5">{{ $product->sales_count }} terjual &bull; {{ $product->download_count }} unduhan</div>
                    </div>
                </div>

                @if($product->description)
                    <div class="text-sm leading-relaxed whitespace-pre-line">{{ $product->description }}</div>
                @endif

                @if($product->preview_url)
                    <div>
                        <a href="{{ $product->preview_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold underline" style="color: {{ $theme['accent'] }};">
                            Lihat Pratinjau Produk &nearr;
                        </a>
                    </div>
                @endif

                <div class="pt-2 space-y-2">
                    @if($existingOrder)
                        <a href="{{ route('runlink.orders.download', $existingOrder->id) }}" class="rl-accent-btn block w-full py-3 px-4 text-center text-sm font-bold" style="text-decoration: none;">
                            Unduh File Sekarang ({{ $existingOrder->download_count }}/{{ $existingOrder->max_downloads }})
                        </a>
                    @elseif($isOwner)
                        <a href="{{ route('runlink.edit') }}" class="rl-accent-btn block w-full py-3 px-4 text-center text-sm font-bold" style="text-decoration: none;">
                            Kelola Produk Ini di Editor RunLink
                        </a>
                    @else
                        <form method="POST" action="{{ route('runlink.product.buy', [$user->username, $product->slug]) }}">
                            @csrf
                            <button type="submit" class="rl-accent-btn w-full py-3 px-4 text-sm font-bold border-0 cursor-pointer">
                                {{ $product->isFree() ? 'Unduh Gratis Sekarang' : 'Beli & Unduh via Midtrans' }}
                            </button>
                        </form>
                    @endif
                    <p class="text-xs rl-muted text-center">
                        File disimpan privat &amp; aman di RuangLari. Pembelian berbayar dilindungi escrow sampai kamu memastikan file dapat dibuka.
                    </p>
                </div>
            </div>
        </article>
    </div>
</body>
</html>
