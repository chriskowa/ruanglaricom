@php
    $resolvedTheme = \App\Models\AppSettings::resolvePageTheme(false, true);
    $layoutBundle = \App\Models\AppSettings::layoutBundle();
    $siteTitle = ($layoutBundle['site_title'] ?? null) ?: 'RuangLari';
    $gaId = $layoutBundle['google_analytics'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="id" data-rl-theme="{{ $resolvedTheme['key'] }}" data-rl-mode="{{ $resolvedTheme['mode'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $resolvedTheme['meta_color'] ?? '#0B0F19' }}">
    <title>@yield('title', 'Challenge Lari RuangLari')</title>
    <meta name="description" content="@yield('meta_description', 'Ikuti challenge lari komunitas RuangLari di Malang: target jarak, streak, dan clue hunt terverifikasi Strava dengan deposit komitmen 100% refundable.')">
    <meta property="og:type" content="website">
    <meta property="og:title" content="@yield('meta_title', trim($__env->yieldContent('title')) ?: 'Challenge Lari RuangLari')">
    <meta property="og:description" content="@yield('meta_description', 'Challenge lari komunitas RuangLari.')">
    @if(trim($__env->yieldContent('og_image')))
        <meta property="og:image" content="@yield('og_image')">
    @endif
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/green/favicon-32x32.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@600;700;800;900&family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    @if(($resolvedTheme['key'] ?? '') === 'editorial-2027')
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if($gaId)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($gaId));
        </script>
    @endif
    @stack('styles')
</head>
<body class="ch-shell antialiased">
    <div class="ch-scroll-progress" id="chScrollProgress" aria-hidden="true"></div>

    <header class="ch-nav-wrap" id="chSiteNav">
        <nav class="ch-nav ch-container" aria-label="Navigasi Challenge RuangLari">
            <a class="ch-brand" href="{{ route('challenges.index') }}" aria-label="RuangLari Challenge Home">
                <span class="ch-brand-mark" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                        <path d="M3 16.5 8.5 7l3.1 5.1L15 6l6 10.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M3 19h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </span>
                <span>RUANGLARI <span class="ch-brand-sub">CHALLENGE</span></span>
            </a>

            <div class="ch-nav-links" id="chNavLinks">
                @yield('nav_links')
                <a href="{{ url('/') }}">Beranda {{ $siteTitle }}</a>
                @auth
                    <a href="{{ route('wallet.index') }}">Dompet</a>
                    @if(auth()->user()?->isAdmin())
                        <a href="{{ route('admin.challenges.index') }}">Admin</a>
                    @endif
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                @endauth
            </div>

            <div class="ch-nav-cta-wrap">
                @yield('nav_cta')
            </div>

            <button class="ch-menu-toggle" id="chMenuToggle" type="button" aria-label="Buka navigasi" aria-expanded="false">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                    <path d="M4 8h16M4 16h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
            </button>
        </nav>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="ch-footer">
        <div class="ch-container ch-footer-inner">
            <a class="ch-brand" href="{{ route('challenges.index') }}">
                <span class="ch-brand-mark" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none">
                        <path d="M3 16.5 8.5 7l3.1 5.1L15 6l6 10.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M3 19h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </span>
                <span>RUANGLARI <span class="ch-brand-sub">CHALLENGE</span></span>
            </a>
            <div class="text-xs">&copy; {{ date('Y') }} RuangLari Indonesia. Komunitas Lari Malang &amp; Nusantara.</div>
            <div class="ch-footer-links">
                <a href="{{ url('/') }}">RuangLari.com</a>
                <a href="{{ route('challenges.index') }}">Semua Challenge</a>
                <a href="{{ route('events.index') }}">Kalender Event</a>
                <a href="{{ route('legal', ['tab' => 'terms']) }}">Syarat &amp; Ketentuan</a>
            </div>
        </div>
    </footer>

    <button class="ch-back-top" id="chBackTop" type="button" aria-label="Kembali ke atas">&uarr;</button>

    <!-- Shared Lightbox Modal -->
    <div class="ch-modal-backdrop ch-lightbox" id="chLightbox" role="dialog" aria-modal="true" aria-label="Pratinjau foto galeri" aria-hidden="true">
        <button class="ch-lightbox-close" id="chLightboxClose" type="button" aria-label="Tutup foto">&times;</button>
        <img id="chLightboxImage" src="" alt="Foto momen challenge">
    </div>

    @yield('modals')

    @include('challenges.partials.motion-script')
    @stack('scripts')
</body>
</html>
