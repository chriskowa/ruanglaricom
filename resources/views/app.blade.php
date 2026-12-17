@php
    $rlResolved = \App\Models\AppSettings::resolvePageTheme(true);
    $rlThemeKey = $rlResolved['theme'] ?? 'editorial-2027';
    $rlThemeMode = $rlResolved['mode'] ?? 'light';
@endphp
<!DOCTYPE html>
<html lang="id" data-rl-theme="{{ $rlThemeKey }}" data-rl-mode="{{ $rlThemeMode }}" class="{{ $rlThemeMode === 'dark' ? 'dark' : 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title inertia>{{ config('app.name', 'Ruang Lari') }} - Temukan Buddy Lari Terdekat | Run Connect</title>
    <meta name="description" content="Cari teman lari (running buddy) terdekat, buat running thread, dan bergabung dengan komunitas pelari di sekitar Anda secara real-time melalui Run Connect Ruang Lari.">
    <meta name="keywords" content="teman lari, running buddy, komunitas lari, run connect, ruang lari, cari teman lari, peta pelari, jadwal lari">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/images/logo.png">

    <!-- PWA / Web App Meta Tags -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="{{ $rlThemeMode === 'dark' ? '#050a14' : '#101713' }}">

    <!-- iOS / Safari Web App Settings -->
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="RuangLari">
    <link rel="apple-touch-icon" href="/images/ruanglari-512x512.png">

    <!-- OpenGraph (OG) Meta Tags -->
    <meta property="og:title" content="{{ $meta_title ?? 'Ruang Lari - Temukan Buddy Lari Terdekat | Run Connect' }}">
    <meta property="og:description" content="{{ $meta_description ?? 'Cari teman lari (running buddy) terdekat, buat running thread, dan bergabung dengan komunitas pelari di sekitar Anda secara real-time melalui Run Connect Ruang Lari.' }}">
    <meta property="og:image" content="{{ $meta_image ?? url('/images/ruanglari-512x512.png') }}">
    <meta property="og:type" content="website">

    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Ruang Lari - Temukan Buddy Lari Terdekat | Run Connect">
    <meta name="twitter:description" content="Cari teman lari terdekat dan buat running thread melalui platform Run Connect Ruang Lari.">
    <meta name="twitter:image" content="/images/ruanglari-512x512.png">

    <!-- Schema.org JSON-LD -->
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@@type": "WebApplication",
      "name": "Run Connect - Ruang Lari",
      "url": "{{ url()->current() }}",
      "description": "Temukan buddy lari terdekat, buat running thread, dan bergabung dengan komunitas pelari di sekitar Anda secara real-time.",
      "applicationCategory": "HealthApplication",
      "operatingSystem": "All",
      "browserRequirements": "Requires JavaScript. Requires HTML5."
    }
    </script>

    <!-- RuangLari 2027 Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700&family=Inter+Tight:wght@600;700;800&family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">

    <!-- ReCAPTCHA v3 Config -->
    @php($recaptchaSiteKey = config('services.recaptcha.site_key') ?: (env('RECAPTCHA_SITE_KEY_v3') ?: env('RECAPTCHA_SITE_KEY')))
    @if($recaptchaSiteKey)
        <script>
            window.recaptchaSiteKey = "{{ $recaptchaSiteKey }}";
        </script>
    @endif

    <!-- Scripts & Unified RuangLari Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
    @inertiaHead
</head>
<body class="bg-rl-bg text-rl-text font-sans antialiased">
    @inertia
</body>
</html>
