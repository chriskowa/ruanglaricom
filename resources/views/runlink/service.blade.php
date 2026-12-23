@php
    $serviceUrl = route('runlink.service', [$user->username, $service->slug]);
    $profileUrl = route('runlink.show', $user->username);
    $serviceImage = $service->thumbnail_path ? asset('storage/'.$service->thumbnail_path) : $user->avatar_url;
    $seoTitle = $service->title.' — '.$service->categoryLabel().($service->service_area ? ' '.$service->service_area : '').' | RunLink '.$user->name;
    $seoDesc = \Illuminate\Support\Str::limit(trim(strip_tags((string) ($service->summary ?: $service->description ?: $service->categoryLabel().' oleh '.$user->name))), 158, '');

    $offersList = $service->activePackages->map(fn ($pkg) => [
        '@type' => 'Offer',
        'name' => $pkg->name,
        'description' => $pkg->description ?: $pkg->duration_label,
        'price' => (int) round((float) $pkg->price),
        'priceCurrency' => 'IDR',
        'availability' => $service->isPubliclyVisible() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        'url' => $serviceUrl,
    ])->values()->all();

    $serviceJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $user->name.' (@'.$user->username.')', 'item' => $profileUrl],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $service->title, 'item' => $serviceUrl],
                ],
            ],
            array_filter([
                '@type' => 'Service',
                'name' => $service->title,
                'description' => $seoDesc,
                'serviceType' => $service->categoryLabel(),
                'areaServed' => $service->service_area ?: ($user->city?->name),
                'image' => $serviceImage,
                'url' => $serviceUrl,
                'provider' => ['@type' => 'Person', 'name' => $user->name, 'url' => $profileUrl],
                'hasOfferCatalog' => !empty($offersList) ? [
                    '@type' => 'OfferCatalog',
                    'name' => 'Paket '.$service->title,
                    'itemListElement' => $offersList,
                ] : null,
            ]),
        ],
    ];
    $packagesPayload = $service->activePackages->map(fn ($p) => [
        'id' => $p->id,
        'name' => $p->name,
        'price' => (int) round((float) $p->price),
        'duration' => $p->duration_label ?: '',
    ])->values()->all();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="robots" content="{{ $service->isPubliclyVisible() ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' }}">
    <link rel="canonical" href="{{ $serviceUrl }}">
    <meta property="og:site_name" content="RuangLari">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $serviceUrl }}">
    <meta property="og:image" content="{{ $serviceImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $serviceImage }}">
    <script type="application/ld+json">{!! json_encode($serviceJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @vite(['resources/css/app.css'])
    <style>
        body { background: {{ $theme['bg'] }}; color: {{ $theme['text'] }}; font-family: 'Inter', system-ui, sans-serif; }
        .rl-card { background: {{ $theme['surface'] }}; border: 1px solid {{ $theme['border'] }}; border-radius: 10px; }
        .rl-accent-btn { background: {{ $theme['accent'] }}; color: {{ $theme['accent_fg'] }}; border-radius: 8px; }
        .rl-muted { color: {{ $theme['muted'] }}; }
        .rl-mono { font-family: 'JetBrains Mono', monospace; font-variant-numeric: tabular-nums; }
        .rl-field { width: 100%; padding: 9px 12px; border-radius: 8px; background: {{ $theme['surface_alt'] }}; border: 1px solid {{ $theme['border'] }}; color: {{ $theme['text'] }}; font-size: 13px; }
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
        @if($errors->any())
            <div class="rl-card p-3.5 text-xs space-y-1" style="border-color: #ef4444;">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <article class="rl-card overflow-hidden">
            @if($service->thumbnail_path)
                <div class="aspect-video w-full overflow-hidden" style="background: {{ $theme['surface_alt'] }}; border-bottom: 1px solid {{ $theme['border'] }};">
                    <img src="{{ asset('storage/'.$service->thumbnail_path) }}" alt="{{ $service->title }}" width="750" height="422" fetchpriority="high" decoding="async" class="w-full h-full object-cover">
                </div>
            @endif

            <div class="p-6 space-y-5">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rl-mono px-2 py-0.5 rounded" style="background: {{ $theme['surface_alt'] }}; border: 1px solid {{ $theme['border'] }};">
                        {{ $service->categoryLabel() }}
                    </span>
                    <span class="rl-mono rl-muted">{{ $service->serviceModeLabel() }}</span>
                    @if($service->service_area)
                        <span class="rl-mono rl-muted">&bull; {{ $service->service_area }}</span>
                    @endif
                    @if(!$service->isPubliclyVisible() && $isOwner)
                        <span class="rl-mono px-2 py-0.5 rounded bg-amber-950 text-amber-300 border border-amber-800">
                            {{ $service->moderationLabel() }} (hanya terlihat olehmu)
                        </span>
                    @endif
                </div>

                <div>
                    <h1 class="text-2xl font-bold leading-tight" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                        {{ $service->title }}
                    </h1>
                    @if($service->summary)
                        <p class="text-sm rl-muted mt-1.5">{{ $service->summary }}</p>
                    @endif
                    <div class="text-xs rl-muted mt-2">
                        Penyedia: <strong style="color: {{ $theme['text'] }};">{{ $user->name }}</strong>
                        &bull; {{ $service->orders_count }} pesanan selesai/diproses
                    </div>
                </div>

                @if($service->description)
                    <div class="text-sm leading-relaxed whitespace-pre-line py-3" style="border-top: 1px solid {{ $theme['border'] }}; border-bottom: 1px solid {{ $theme['border'] }};">
                        {{ $service->description }}
                    </div>
                @endif

                @if($isOwner)
                    <a href="{{ route('runlink.edit') }}" class="rl-accent-btn block w-full py-3 px-4 text-center text-sm font-bold" style="text-decoration: none;">
                        Kelola Layanan &amp; Paket di Editor RunLink
                    </a>
                @elseif($service->activePackages->isNotEmpty())
                    <form id="rlServiceOrderForm" method="POST" action="{{ route('runlink.service.order', [$user->username, $service->slug]) }}" class="space-y-4">
                        @csrf
                        <div class="space-y-2">
                            <div class="text-xs font-bold uppercase rl-mono rl-muted">Pilih Paket Layanan</div>
                            @foreach($service->activePackages as $idx => $pkg)
                                <label class="flex items-start justify-between gap-3 p-3.5 rounded-lg cursor-pointer" style="background: {{ $theme['surface_alt'] }}; border: 1px solid {{ $theme['border'] }};">
                                    <span class="flex items-start gap-2.5">
                                        <input type="radio" name="package_id" value="{{ $pkg->id }}" data-pkg-price="{{ (int) round((float) $pkg->price) }}" @checked($idx === 0) required class="mt-0.5">
                                        <span>
                                            <span class="block text-sm font-bold">{{ $pkg->name }}</span>
                                            @if($pkg->duration_label)
                                                <span class="block text-xs rl-mono rl-muted mt-0.5">Estimasi: {{ $pkg->duration_label }}</span>
                                            @endif
                                            @if($pkg->description)
                                                <span class="block text-xs rl-muted mt-0.5">{{ $pkg->description }}</span>
                                            @endif
                                        </span>
                                    </span>
                                    <span class="rl-mono text-sm font-bold shrink-0" style="color: {{ $theme['accent'] }};">
                                        Rp {{ number_format((int) round((float) $pkg->price), 0, ',', '.') }}
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Jumlah (mis. pasang sepatu / sesi)</label>
                                <input id="rlSvcQty" name="qty" type="number" min="1" max="20" value="{{ old('qty', 1) }}" required class="rl-field rl-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold mb-1">Tanggal Layanan / Antar (opsional)</label>
                                <input name="preferred_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('preferred_date') }}" class="rl-field">
                            </div>
                        </div>

                        @if(in_array($service->service_mode, ['pickup_delivery', 'home_service'], true))
                            <div>
                                <label class="block text-xs font-semibold mb-1">Alamat Pick-up / Home Service</label>
                                <input name="pickup_address" type="text" maxlength="255" value="{{ old('pickup_address') }}" placeholder="Tulis alamat lengkap &amp; patokan..." class="rl-field">
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold mb-1">Catatan (merk/ukuran sepatu, kondisi, preferensi)</label>
                            <textarea name="customer_note" rows="2" maxlength="1000" placeholder="Contoh: 2 pasang sepatu lari (Novablast 4 &amp; Vaporfly), noda lumpur ringan." class="rl-field">{{ old('customer_note') }}</textarea>
                        </div>

                        <div class="p-3.5 rounded-lg flex items-center justify-between" style="background: {{ $theme['surface_alt'] }}; border: 1px solid {{ $theme['border'] }};">
                            <span class="text-xs font-semibold">Total Estimasi</span>
                            <span id="rlSvcTotal" class="rl-mono text-xl font-bold" style="color: {{ $theme['accent'] }};">
                                Rp {{ number_format((int) round((float) $service->activePackages->first()->price), 0, ',', '.') }}
                            </span>
                        </div>

                        <button type="submit" class="rl-accent-btn w-full py-3 px-4 text-sm font-bold border-0 cursor-pointer">
                            {{ $service->booking_mode === 'request' ? 'Ajukan Jadwal & Cek Harga' : 'Pesan & Bayar Aman (Escrow)' }}
                        </button>
                        <p class="text-xs rl-muted text-center">
                            @if($service->booking_mode === 'request')
                                Belum ada pembayaran sekarang. Bayar via escrow RuangLari setelah penyedia mengonfirmasi jadwal &amp; harga final.
                            @else
                                Dana ditahan aman di escrow RuangLari dan baru dicairkan ke penyedia setelah layanan selesai kamu terima.
                            @endif
                        </p>
                    </form>
                @endif
            </div>
        </article>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var qtyEl = document.getElementById('rlSvcQty');
            var totalEl = document.getElementById('rlSvcTotal');
            function recalc() {
                var selected = document.querySelector('input[name="package_id"]:checked');
                if (!selected || !qtyEl || !totalEl) return;
                var price = Number(selected.getAttribute('data-pkg-price') || 0);
                var qty = Math.max(1, Math.min(20, Number(qtyEl.value) || 1));
                totalEl.textContent = 'Rp ' + (price * qty).toLocaleString('id-ID');
            }
            document.querySelectorAll('input[name="package_id"]').forEach(function (r) { r.addEventListener('change', recalc); });
            if (qtyEl) qtyEl.addEventListener('input', recalc);
        });
    </script>
</body>
</html>
