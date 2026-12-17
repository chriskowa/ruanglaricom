@php
    $isDashboard = (isset($withSidebar) && $withSidebar) || request()->is('admin/*', 'runner/*', 'coach/*', 'eo/*', 'admin', 'runner', 'coach', 'eo');
    $supportsLight = $isDashboard || !empty($supportsLightTheme) || (isset($lightMode) && $lightMode);
    if (!empty($forceDarkTheme)) {
        $supportsLight = false;
    }
    $resolvedTheme = \App\Models\AppSettings::resolvePageTheme($isDashboard, $supportsLight);
    $lightMode = $resolvedTheme['mode'] === 'light';
@endphp
<!DOCTYPE html>
<html lang="@yield('html_lang', app()->getLocale() ?: 'id')" data-rl-theme="{{ $resolvedTheme['key'] }}" data-rl-mode="{{ $resolvedTheme['mode'] }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $layoutBundle = \App\Models\AppSettings::layoutBundle();
        $gsc = $layoutBundle['google_search_console'] ?? null;
        $bsc = $layoutBundle['bing_search_console'] ?? null;
        $ga = $layoutBundle['google_analytics'] ?? null;
        $gads = $layoutBundle['google_ads_tag'] ?? null;
    @endphp

    @if($isDashboard)
    <script>
        (function() {
            var state = localStorage.getItem('sidebar_expanded');
            if (state === 'false') {
                document.documentElement.classList.add('sidebar-collapsed');
            } else {
                document.documentElement.classList.remove('sidebar-collapsed');
            }
        })();
    </script>
    @endif

    @if($gsc)
    <meta name="google-site-verification" content="{{ $gsc }}" />
    @endif
    @if($bsc)
    <meta name="msvalidate.01" content="{{ $bsc }}" />
    @endif

    @if($ga || $gads)
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        @if($ga)
        gtag('config', '{{ $ga }}');
        window.phGaId = @json($ga);
        @endif
        @if($gads)
        gtag('config', '{{ $gads }}');
        window.phGadsId = @json($gads);
        @endif
    </script>
    @endif

    @php
        $defaultTitle = ($layoutBundle['seo_meta_title_default'] ?? null) ?: 'Ruang Lari | Media Lari Indonesia, Race, Training & Running Tools';
        $defaultDesc = ($layoutBundle['seo_meta_description_default'] ?? null) ?: 'Ruang Lari adalah media dan platform lari Indonesia. Temukan berita running, program latihan gratis, kalender race, rute lari, komunitas, coach, dan running tools.';
        $defaultKeywords = ($layoutBundle['seo_meta_keywords_default'] ?? null) ?: 'ruang lari, media lari indonesia, info lari, tips latihan lari, program latihan 5k, program marathon, event running indonesia, kalender lari, running tools';
    @endphp

    <!-- Primary Meta Tags -->
    <title>@yield('title', $defaultTitle)</title>
    <meta name="title" content="@yield('meta_title', $defaultTitle)">
    <meta name="description" content="@yield('meta_description', $defaultDesc)">

    <!-- Keywords -->
    <meta name="keywords" content="@yield('meta_keywords', $defaultKeywords)">

    <!-- Author -->
    <meta name="author" content="Ruang Lari Indonesia">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('og_url', trim($__env->yieldContent('canonical_url')) ?: url()->current())">
    <meta property="og:site_name" content="Ruang Lari">
    <meta property="og:title" content="@yield('meta_title', $defaultTitle)">
    <meta property="og:description" content="@yield('meta_description', $defaultDesc)">
    <meta property="og:image" content="@yield('og_image', 'https://ruanglari.id/assets/images/ruanglari-cover.jpg')">
    @if(trim($__env->yieldContent('article_published_time')))
    <meta property="article:published_time" content="@yield('article_published_time')">
    @endif
    @if(trim($__env->yieldContent('article_modified_time')))
    <meta property="article:modified_time" content="@yield('article_modified_time')">
    @endif
    @if(trim($__env->yieldContent('article_author')))
    <meta property="article:author" content="@yield('article_author')">
    @endif
    @if(trim($__env->yieldContent('article_section')))
    <meta property="article:section" content="@yield('article_section')">
    @endif
    @if(trim($__env->yieldContent('article_tags')))
    <meta property="article:tag" content="@yield('article_tags')">
    @endif

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="@yield('og_url', trim($__env->yieldContent('canonical_url')) ?: url()->current())">
    <meta name="twitter:title" content="@yield('meta_title', $defaultTitle)">
    <meta name="twitter:description" content="@yield('meta_description', $defaultDesc)">
    <meta name="twitter:image" content="@yield('og_image', 'https://ruanglari.id/assets/images/ruanglari-cover.jpg')">
    @if(trim($__env->yieldContent('meta_robots')))
    <meta name="robots" content="@yield('meta_robots')">
    @endif

    <!-- Canonical -->
    <link rel="canonical" href="@yield('canonical_url', url()->current())">
    @yield('hreflang_tags')   

    <!-- Favicon default -->
    <link rel="icon" href="{{ asset('images/green/favicon.ico') }}" type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset('images/green/favicon.ico') }}" type="image/x-icon">

    <!-- Versi PNG -->
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/green/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/green/favicon-16x16.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('images/favicon-96x96.png') }}">

    <!-- Versi Apple Touch -->
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/green/apple-touch-icon.png') }}">

    <!-- Versi Android/Manifest -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#1e293b">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" sizes="192x192" href="/images/android-icon-192x192.png">
    
    <!-- Preconnect & Preload for Speed -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <!-- Vite Built Assets (Tailwind CSS v4 + App JS) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @if(empty($skipHeavyAssets))
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    @endif

    @php($recaptchaSiteKeyV3 = config('services.recaptcha.site_key') ?: (env('RECAPTCHA_SITE_KEY_v3') ?: env('RECAPTCHA_SITE_KEY')))
    <script>
        window.recaptchaSiteKey = @json($recaptchaSiteKeyV3);
        window.loadRecaptcha = function(action) {
            return new Promise(function(resolve) {
                var siteKey = window.recaptchaSiteKey;
                if (!siteKey || siteKey.indexOf('your_') !== -1 || siteKey.indexOf('placeholder') !== -1 || siteKey.indexOf('dummy') !== -1) {
                    return resolve('');
                }

                function executeAction() {
                    if (typeof grecaptcha === 'undefined' || !grecaptcha.ready) {
                        return resolve('');
                    }
                    grecaptcha.ready(function() {
                        if (!action) {
                            return resolve(true);
                        }
                        grecaptcha.execute(siteKey, { action: action }).then(function(token) {
                            resolve(token || '');
                        }).catch(function(err) {
                            console.error('reCAPTCHA error:', err);
                            resolve('');
                        });
                    });
                }

                if (typeof grecaptcha !== 'undefined' && grecaptcha.ready) {
                    return executeAction();
                }

                var existingScript = document.querySelector('script[src*="recaptcha/api.js"]');
                if (existingScript) {
                    var attempts = 0;
                    var interval = setInterval(function() {
                        attempts++;
                        if (typeof grecaptcha !== 'undefined' && grecaptcha.ready) {
                            clearInterval(interval);
                            executeAction();
                        } else if (attempts > 60) {
                            clearInterval(interval);
                            resolve('');
                        }
                    }, 100);
                    return;
                }

                var script = document.createElement('script');
                script.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(siteKey);
                script.async = true;
                script.onload = function() {
                    executeAction();
                };
                script.onerror = function() {
                    console.error('Failed to load reCAPTCHA script');
                    resolve('');
                };
                document.head.appendChild(script);
            });
        };
    </script>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>
    
    @if(empty($skipHeavyAssets) && (!empty($needCalendar) || (isset($isDashboard) && $isDashboard)))
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>
    
    <script src="https://cdn.jsdelivr.net/npm/dayjs@1/dayjs.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/dayjs@1/plugin/duration.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/dayjs@1/plugin/relativeTime.js"></script>
    <script>
        dayjs.extend(window.dayjs_plugin_duration);
        dayjs.extend(window.dayjs_plugin_relativeTime);
    </script>
    @endif

    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer"></noscript>
    <link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@600;700;800;900&family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    @if(($resolvedTheme['key'] ?? '') === 'editorial-2027')
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif
    
    <style>
        .loader-overlay { position: fixed; inset: 0; background: var(--rl-bg, #050a14); z-index: 9999; display: flex; justify-content: center; align-items: center; transition: opacity 0.5s; }
        .animate-pulse { animation: loaderPulse 1.5s ease-in-out infinite; }
        @keyframes loaderPulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.6;transform:scale(.98)} }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: var(--rl-bg, #050a14); }
        ::-webkit-scrollbar-thumb { background: var(--rl-border-strong, #334155); border-radius: 4px; }
        
        /* FullCalendar Customization */
        :root {
            --fc-border-color: var(--rl-border, #334155);
            --fc-page-bg-color: transparent;
            --fc-neutral-bg-color: var(--rl-surface, #1e293b);
            --fc-list-event-hover-bg-color: var(--rl-surface-hover, #334155);
            --fc-today-bg-color: var(--rl-accent-soft, rgba(204, 255, 0, 0.08));
        }
        .fc-toolbar-title { color: var(--rl-text, #ffffff); font-family: var(--rl-font-heading, 'Inter Tight', sans-serif); font-weight: 800; }
        .fc-col-header-cell-cushion { color: var(--rl-accent, #ccff00); text-decoration: none; }
        .fc-daygrid-day-number { color: var(--rl-muted, #94a3b8); font-family: 'JetBrains Mono', monospace; text-decoration: none; }
        .fc-event { cursor: pointer; border: none !important; }
        .fc-button-primary { background-color: var(--rl-surface, #1e293b) !important; border-color: var(--rl-border, #475569) !important; color: var(--rl-text-secondary, #cbd5e1) !important; }
        .fc-button-active { background-color: var(--rl-accent, #ccff00) !important; color: var(--rl-accent-fg, #0f172a) !important; }

        .loader {
            border: 3px solid rgba(148,163,184,0.2);
            border-radius: 50%;
            border-top: 3px solid var(--rl-accent, #ccff00);
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

        [x-cloak] { display: none !important; }

        /* Hide reCAPTCHA v3 badge */
        .grecaptcha-badge { visibility: hidden !important; }

        /* Fixed full-height sidebar layout */
        @if($isDashboard)
        #ph-sidebar {
            position: fixed !important;
            top: 0 !important;
            bottom: 0 !important;
            left: 0 !important;
            width: 16rem !important;
            height: 100vh !important;
            z-index: 50 !important;
            transform: translateX(-100%);
            transition: transform 0.2s ease-in-out, width 0.2s ease-in-out;
        }
        #ph-sidebar.show {
            transform: translateX(0) !important;
        }
        #pacerhub-nav {
            transition: left 0.2s ease-in-out, width 0.2s ease-in-out;
        }
        #main-content-wrapper {
            transition: padding-left 0.2s ease-in-out;
        }

        @media (min-width: 1024px) {
            #ph-sidebar {
                transform: translateX(0) !important;
            }
            html.sidebar-collapsed #ph-sidebar {
                transform: translateX(-100%) !important;
            }
            html:not(.sidebar-collapsed) #main-content-wrapper {
                padding-left: 16rem !important;
            }
            html:not(.sidebar-collapsed) #pacerhub-nav {
                left: 16rem !important;
                width: calc(100% - 16rem) !important;
            }
            html:not(.sidebar-collapsed) #pacerhub-nav .nav-logo {
                opacity: 0 !important;
                visibility: hidden !important;
                width: 0 !important;
                margin-right: 0 !important;
                padding-left: 0 !important;
                overflow: hidden !important;
            }
        }
        @endif
        html, body {
            overflow-x: clip !important;
        }
    </style>
    @stack('styles')
    @stack('structured_data')
</head>
<body class="bg-rl-bg text-rl-text font-sans antialiased flex flex-col min-h-screen">

    @if(empty($skipLoader))
    <div id="loader" class="loader-overlay">
        <div class="text-4xl font-black italic tracking-tighter animate-pulse text-rl-text">
            RUANG<span style="color: var(--rl-accent);">LARI</span>
        </div>
    </div>
    @endif

    <div id="app" class="flex flex-col min-h-screen">
        
        @if($isDashboard)
            <!-- Sidebar backdrop for mobile -->
            <div id="ph-sidebar-backdrop" class="fixed inset-0 bg-black/40 z-40 hidden lg:hidden"></div>
            @include('layouts.components.pacerhub-sidebar', ['lightMode' => $lightMode])
        @endif

        <div id="main-content-wrapper" class="flex flex-col min-h-screen flex-grow">
            @if(!isset($hideNav) || !$hideNav)
                @include('layouts.components.pacerhub-nav', ['lightMode' => $lightMode, 'isDashboard' => $isDashboard])
            @endif

            <main class="flex-grow w-full {{ (!isset($hideNav) || !$hideNav) ? (isset($navHeight) ? 'pt-['.$navHeight.']' : 'pt-16') : '' }} {{ ($isDashboard || !empty($themeAdapt)) && empty($disableThemeAdapt) ? 'rl-theme-adapt' : '' }}">
                @yield('content')
            </main>

            @if(!isset($hideFooter) || !$hideFooter)
                @include('layouts.components.pacerhub-footer', ['lightMode' => $lightMode])
            @endif
        </div>

    </div>

    @include('layouts.components.auth-modal')

    @auth
    @if((!isset($hideChat) || !$hideChat) && auth()->user()->role !== 'eo' && !request()->routeIs('chat.*', 'programs.realistic'))
    <button id="chatbox-toggle" aria-label="Buka Chat" class="fixed bottom-5 right-6 z-50 w-13 h-13 rounded-full bg-rl-accent text-rl-accent-fg border border-rl-border shadow-md flex items-center justify-center hover:opacity-90 transition cursor-pointer">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h6m-7 8l4-4h8a4 4 0 004-4V6a4 4 0 00-4-4H7a4 4 0 00-4 4v10a4 4 0 004 4z"/></svg>
        <span id="ph-chat-badge" class="hidden absolute -top-1 -right-1 min-w-[20px] h-5 px-1 bg-red-600 text-white text-[10px] font-mono font-bold rounded-full flex items-center justify-center">0</span>
    </button>
    <div id="ph-chatbox" class="fixed bottom-20 right-6 z-50 w-80 sm:w-96 bg-rl-surface border border-rl-border rounded-lg shadow-lg overflow-hidden hidden">
        <div class="flex items-center justify-between px-4 py-3 bg-rl-surface-2 border-b border-rl-border">
            <div class="flex items-center gap-2.5 min-w-0">
                <div id="ph-chat-avatar" class="w-8 h-8 rounded-full bg-rl-surface border border-rl-border overflow-hidden shrink-0"></div>
                <div class="min-w-0">
                    <div id="ph-chat-title" class="text-sm font-bold text-rl-text truncate">Pesan RuangLari</div>
                    <div id="ph-chat-status" class="text-[11px] font-mono text-rl-muted">Online</div>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button id="ph-chat-back" type="button" class="px-2.5 py-1 rounded-md bg-rl-surface border border-rl-border text-rl-text text-xs font-semibold hover:border-rl-accent transition cursor-pointer hidden">Kembali</button>
                <button id="ph-chat-close" type="button" class="px-2.5 py-1 rounded-md bg-rl-surface border border-rl-border text-rl-secondary hover:text-rl-text text-xs font-semibold transition cursor-pointer">Tutup</button>
            </div>
        </div>
        <div>
            <div id="ph-chat-conv" class="max-h-80 overflow-y-auto divide-y divide-rl-border bg-rl-surface">
                <div class="p-4 text-center text-rl-muted text-xs">Memuat percakapan...</div>
            </div>
            <div id="ph-chat-msg" class="hidden bg-rl-surface">
                <div id="ph-chat-msg-body" class="max-h-64 overflow-y-auto p-3.5 space-y-2.5 bg-rl-bg"></div>
                <div class="border-t border-rl-border p-3 bg-rl-surface-2">
                    <div class="flex items-end gap-2">
                        <textarea id="ph-chat-input" class="flex-1 bg-rl-surface border border-rl-border rounded-md px-3 py-2 text-rl-text placeholder:text-rl-muted text-xs leading-relaxed focus:outline-none focus:border-rl-accent resize-none" rows="2" placeholder="Tulis pesan..."></textarea>
                        <button id="ph-chat-send" type="button" class="px-3.5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer shrink-0">Kirim</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
    @endauth

    @stack('scripts')
    @if(empty($skipHeavyAssets))
    <script defer src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    @endif
    <script>
        @if(empty($skipHeavyAssets))
        try {
            if (window.AOS && typeof window.AOS.init === 'function') {
                window.AOS.init({
                    duration: 400,
                    once: true,
                    disable: function() { return window.location.pathname === '/' || window.innerWidth < 768; }
                });
            }
        } catch (e) {}
        @endif
        
        (function () {
            function hideLoader() {
                var loader = document.getElementById('loader');
                if (!loader) return;
                if (loader.dataset.hidden === '1') return;
                loader.style.opacity = '0';
                setTimeout(function () {
                    loader.dataset.hidden = '1';
                    try { loader.remove(); } catch (e) { loader.style.display = 'none'; }
                }, 500);
            }

            window.phHideLoader = hideLoader;
            window.addEventListener('load', hideLoader);
            document.addEventListener('DOMContentLoaded', hideLoader);
            window.addEventListener('pageshow', hideLoader);
        })();
        (function(){
            var btn = document.getElementById('ph-sidebar-toggle');
            var sidebar = document.getElementById('ph-sidebar');
            var backdrop = document.getElementById('ph-sidebar-backdrop');
            
            function toggleSidebar() {
                if (window.innerWidth >= 1024) {
                    var isCollapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                    localStorage.setItem('sidebar_expanded', isCollapsed ? 'false' : 'true');
                } else {
                    if (sidebar) {
                        if (sidebar.classList.contains('show')) {
                            sidebar.classList.remove('show');
                            if (backdrop) backdrop.classList.add('hidden');
                        } else {
                            sidebar.classList.add('show');
                            if (backdrop) backdrop.classList.remove('hidden');
                        }
                    }
                }
            }

            function closeMobileSidebar() {
                if (sidebar) sidebar.classList.remove('show');
                if (backdrop) backdrop.classList.add('hidden');
            }

            if (btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleSidebar();
                });
            }
            if (backdrop) {
                backdrop.addEventListener('click', closeMobileSidebar);
            }
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeMobileSidebar();
                }
            });
        })();
    </script>
    <script>
        (function(){
            var toggle = document.getElementById('chatbox-toggle');
            if(!toggle) return;
            var box = document.getElementById('ph-chatbox');
            var convList = document.getElementById('ph-chat-conv');
            var msgPanel = document.getElementById('ph-chat-msg');
            var msgBody = document.getElementById('ph-chat-msg-body');
            var input = document.getElementById('ph-chat-input');
            var sendBtn = document.getElementById('ph-chat-send');
            var backBtn = document.getElementById('ph-chat-back');
            var closeBtn = document.getElementById('ph-chat-close');
            var titleEl = document.getElementById('ph-chat-title');
            var avatarEl = document.getElementById('ph-chat-avatar');
            var statusEl = document.getElementById('ph-chat-status');
            var metaCsrf = document.querySelector('meta[name="csrf-token"]');
            var csrf = metaCsrf ? metaCsrf.getAttribute('content') : '';
            var baseUrl = @json(url('/'));
            var storageBase = @json(asset('storage/'));
            var defaultAvatar17 = @json(asset('images/profile/17.jpg'));
            var authId = @json(auth()->id() ?: 0);
            var isAuthenticated = {{ auth()->check() ? 'true' : 'false' }};
            var poll;
            var currentUserId = null;
            function getAvatarUrl(path) {
                if (!path) return defaultAvatar17;
                if (path.indexOf('http') === 0) return path;
                // If path already contains storage/, use baseUrl instead of storageBase
                if (path.indexOf('storage/') === 0 || path.indexOf('/storage/') === 0) {
                     var cleanPath = path.indexOf('/') === 0 ? path.substring(1) : path;
                     return baseUrl + '/' + cleanPath;
                }
                
                // Ensure slash between storageBase and path
                var prefix = storageBase;
                if (prefix.slice(-1) !== '/') prefix += '/';
                var cleanPath = path.indexOf('/') === 0 ? path.substring(1) : path;
                
                return prefix + cleanPath;
            }
            function showBox(){ box.classList.remove('hidden'); }
            function hideBox(){ box.classList.add('hidden'); stopPoll(); setOpen(''); }
            function showConversations(){ convList.classList.remove('hidden'); msgPanel.classList.add('hidden'); backBtn.classList.add('hidden'); }
            function showMessages(){ convList.classList.add('hidden'); msgPanel.classList.remove('hidden'); backBtn.classList.remove('hidden'); }
            function stopPoll(){ if(poll){ clearInterval(poll); poll=null; } }
            function formatTime(iso){ try{ return dayjs(iso).fromNow(); }catch(e){ return iso; } }
            function setDraft(userId, text){ try{ sessionStorage.setItem('phChatDraft:'+userId, text||''); }catch(e){} }
            function getDraft(userId){ try{ return sessionStorage.getItem('phChatDraft:'+userId)||''; }catch(e){ return ''; } }
            function setOpen(userId){ try{ sessionStorage.setItem('phChatOpen', String(userId||'')); }catch(e){} }
            function getOpen(){ try{ return sessionStorage.getItem('phChatOpen')||''; }catch(e){ return ''; } }
            function fetchConversations(){
                if(!isAuthenticated){
                    convList.innerHTML = '<div class="p-4 text-center text-slate-400 text-sm">Login untuk menggunakan chat</div>';
                    return;
                }
                fetch(@json(route('chat.conversations')), { headers:{'Accept':'application/json'} })
                .then(function(r){ if(!r.ok) throw new Error('err'); return r.json(); })
                .then(function(data){
                    convList.innerHTML = '';
                    var list = (data && data.conversations) ? data.conversations : [];
                    var badge = document.getElementById('ph-chat-badge');
                    var unread = 0;
                    for(var i=0;i<list.length;i++){ if(list[i] && list[i].unread_count) unread += Number(list[i].unread_count)||0; }
                    if(badge){ if(unread>0){ badge.textContent = unread>99 ? '99+' : String(unread); badge.classList.remove('hidden'); } else { badge.classList.add('hidden'); } }
                    if(!list.length){ convList.innerHTML = '<div class="p-4 text-center text-rl-muted text-xs">Belum ada percakapan</div>'; return; }
                    list.forEach(function(conv){
                        var li = document.createElement('div');
                        li.className = 'p-3 hover:bg-rl-surface-2 cursor-pointer flex items-center gap-2.5 transition-colors';
                        var avatar = getAvatarUrl(conv.user_avatar);
                        var last = String(conv.last_message || '').replace(/\s+/g, ' ').trim();
                        var preview = last.length > 36 ? (last.substring(0, 36) + '...') : last;
                        li.innerHTML = '<img src="'+avatar+'" class="w-9 h-9 rounded-full object-cover border border-rl-border shrink-0"><div class="flex-1 min-w-0"><div class="text-xs text-rl-text font-bold truncate">'+conv.user_name+'</div><div class="text-[11px] text-rl-muted truncate mt-0.5">'+preview+'</div></div>'+(conv.unread_count>0?'<span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-red-600 text-white shrink-0">'+conv.unread_count+'</span>':'');
                        li.addEventListener('click', function(){ openChat(conv.user_id, conv.user_name, conv.user_avatar); });
                        convList.appendChild(li);
                    });
                })
                .catch(function(){ convList.innerHTML = '<div class="p-4 text-center text-red-500 text-xs">Gagal memuat percakapan</div>'; });
            }
            function loadMessages(userId, silent){
                if(!isAuthenticated) return;
                fetch(baseUrl+'/api/chat/'+userId+'/messages', { headers:{'Accept':'application/json'} })
                .then(function(r){ if(!r.ok) throw new Error('err'); return r.json(); })
                .then(function(data){
                    var msgs = (data && data.messages) ? data.messages : [];
                    msgBody.innerHTML = '';
                    msgs.forEach(function(m){
                        var own = Number(m.sender_id) === Number(authId);
                        var row = document.createElement('div');
                        row.className = 'flex '+(own?'justify-end':'justify-start');
                        var bubble = document.createElement('div');
                        bubble.className = 'max-w-[78%] px-3 py-2 rounded-md text-xs leading-relaxed '+(own?'bg-rl-accent text-rl-accent-fg font-medium':'bg-rl-surface border border-rl-border text-rl-text');
                        bubble.innerHTML = m.message.replace(/\n/g,'<br>')+'<div class="text-[10px] font-mono mt-1 opacity-75">'+formatTime(m.created_at)+'</div>';
                        row.appendChild(bubble);
                        msgBody.appendChild(row);
                    });
                    var saved = sessionStorage.getItem('phChatScroll:'+userId);
                    if(saved){ var v = Number(saved)||0; msgBody.scrollTop = v; } else { msgBody.scrollTop = msgBody.scrollHeight; }
                })
                .catch(function(){});
            }
            function sendMessage(){
                if(!isAuthenticated) return;
                if(!currentUserId) return;
                var text = (input.value||'').trim();
                if(!text) return;
                
                // Show loading state if it's AI Coach (usually a specific ID or name)
                var isAiCoach = titleEl.textContent.toLowerCase().includes('coach') || titleEl.textContent.toLowerCase().includes('ai');
                var loadingEl = null;
                
                if(isAiCoach) {
                    loadingEl = document.createElement('div');
                    loadingEl.id = 'ph-chat-loading';
                    loadingEl.className = 'flex justify-start';
                    loadingEl.innerHTML = '<div class="max-w-[78%] px-3 py-2 rounded-md text-xs bg-rl-surface border border-rl-border text-rl-secondary flex items-center gap-2"><div class="loader w-3.5 h-3.5"></div><span class="italic">Coach sedang mengetik...</span></div>';
                    msgBody.appendChild(loadingEl);
                    msgBody.scrollTop = msgBody.scrollHeight;
                }

                input.disabled = true; sendBtn.disabled = true;
                fetch(baseUrl+'/chat/'+currentUserId, {
                    method:'POST',
                    headers:{'X-CSRF-TOKEN': csrf, 'Content-Type':'application/json', 'Accept':'application/json'},
                    body: JSON.stringify({ message: text })
                })
                .then(function(r){ return r.json(); })
                .then(function(res){
                    if(res && res.success){
                        input.value = '';
                        setDraft(currentUserId, '');
                        loadMessages(currentUserId);
                        fetchConversations();
                    }
                })
                .finally(function(){ 
                    if(loadingEl) loadingEl.remove();
                    input.disabled = false; sendBtn.disabled = false; input.focus(); 
                });
            }
            function openChat(userId, name, avatar, initialMessage){
                currentUserId = userId;
                titleEl.textContent = name || 'Chat';
                statusEl.textContent = 'Online';
                var avatarUrl = getAvatarUrl(avatar);
                avatarEl.innerHTML = '<a href="'+avatarUrl+'" target="_blank" rel="noopener"><img src="'+avatarUrl+'" class="w-8 h-8"></a>';
                showMessages();
                showBox();
                loadMessages(userId);
                input.value = initialMessage || getDraft(userId);
                setOpen(userId);
                stopPoll();
                poll = setInterval(function(){ loadMessages(userId, true); }, 4000);
            }
            window.openChat = openChat;
            toggle.addEventListener('click', function(){
                if(box.classList.contains('hidden')){ showBox(); showConversations(); fetchConversations(); } else { hideBox(); }
            });
            backBtn.addEventListener('click', function(){ showConversations(); stopPoll(); currentUserId=null; setOpen(''); });
            closeBtn.addEventListener('click', function(){ hideBox(); });
            sendBtn.addEventListener('click', sendMessage);
            input.addEventListener('keydown', function(e){
                if(e.key === 'Enter' && !e.shiftKey){
                    e.preventDefault();
                    sendMessage();
                }
            });
            input.addEventListener('input', function(){ if(currentUserId) setDraft(currentUserId, input.value); });
            msgBody.addEventListener('scroll', function(){ if(currentUserId){ sessionStorage.setItem('phChatScroll:'+currentUserId, String(msgBody.scrollTop)); } });
            document.addEventListener('keydown', function(e){ if(e.key==='Escape'){ hideBox(); } });
            var reopen = getOpen();
            var canAutoOpen = false;
            try { canAutoOpen = window.matchMedia && window.matchMedia('(min-width: 768px)').matches; } catch (e) { canAutoOpen = false; }
            if(reopen && isAuthenticated && canAutoOpen){ fetch(baseUrl+'/api/chat/'+reopen+'/messages', { headers:{'Accept':'application/json'} }).then(function(r){ if(r.ok){ r.json().then(function(j){ openChat(Number(reopen), (j && j.user && j.user.name) ? j.user.name : 'Chat', (j && j.user && j.user.avatar) ? j.user.avatar : null); }); } }); }
        })();
    </script>
    <script>
        (function(){
            if (window.location.pathname.startsWith('/admin')) return;
            var meta = document.querySelector('meta[name="csrf-token"]');
            var csrf = meta ? meta.getAttribute('content') : '';
            var baseUrl = @json(url('/'));
            var styleId = 'ph-popup-runtime-style';
            if (!document.getElementById(styleId)) {
                var style = document.createElement('style');
                style.id = styleId;
                style.textContent = '.ph-popup-overlay{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;padding:20px;opacity:0;transition:opacity .2s ease;z-index:1000}.ph-popup-overlay.show{opacity:1}.ph-popup{max-width:640px;width:100%;border-radius:24px;box-shadow:0 30px 80px rgba(0,0,0,.45);transform:translateY(16px) scale(.98);opacity:0;transition:transform .25s ease,opacity .25s ease}.ph-popup.show{transform:translateY(0) scale(1);opacity:1}.ph-popup-top{align-items:flex-start;padding-top:80px}.ph-popup-bottom{align-items:flex-end;padding-bottom:80px}.ph-popup-close{position:absolute;top:16px;right:16px;width:36px;height:36px;border-radius:999px;background:rgba(15,23,42,.7);color:#e2e8f0;display:flex;align-items:center;justify-content:center}.ph-popup-block img{width:100%;border-radius:16px}.ph-popup-block button,.ph-popup-block a{display:inline-flex;align-items:center;justify-content:center;padding:10px 18px;border-radius:999px;font-weight:700}.ph-popup-input{width:100%;padding:10px 14px;border-radius:12px;background:#0f172a;border:1px solid #334155;color:#e2e8f0}';
                document.head.appendChild(style);
            }
            function safeUrl(url) {
                try {
                    var u = new URL(url, baseUrl);
                    if (u.protocol === 'http:' || u.protocol === 'https:') return u.href;
                    return '';
                } catch (e) {
                    return '';
                }
            }
            function getFrequencyKey(popup) {
                return 'ph_popup_shown_' + (popup.slug || popup.id);
            }
            function canShow(popup) {
                var freq = popup.rules && popup.rules.frequency ? popup.rules.frequency : { mode: 'session', interval_hours: 24 };
                var mode = freq.mode || 'session';
                var key = getFrequencyKey(popup);
                if (mode === 'session') {
                    return !sessionStorage.getItem(key);
                }
                if (mode === 'day') {
                    var today = new Date().toDateString();
                    return localStorage.getItem(key) !== today;
                }
                var interval = Number(freq.interval_hours || 24) * 60 * 60 * 1000;
                var last = Number(localStorage.getItem(key) || 0);
                return Date.now() - last > interval;
            }
            function markShown(popup) {
                var freq = popup.rules && popup.rules.frequency ? popup.rules.frequency : { mode: 'session', interval_hours: 24 };
                var mode = freq.mode || 'session';
                var key = getFrequencyKey(popup);
                if (mode === 'session') {
                    sessionStorage.setItem(key, '1');
                } else if (mode === 'day') {
                    localStorage.setItem(key, new Date().toDateString());
                } else {
                    localStorage.setItem(key, String(Date.now()));
                }
            }
            function track(popup, event) {
                fetch(baseUrl + '/popups/' + popup.id + '/track', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ event: event })
                });
            }
            function createBlock(block, accent) {
                var wrap = document.createElement('div');
                wrap.className = 'ph-popup-block mb-3';
                if (block.type === 'text') {
                    var text = document.createElement('div');
                    text.textContent = block.content || '';
                    var style = block.style || {};
                    var sizeMap = { sm: '0.9rem', md: '1rem', lg: '1.25rem', xl: '1.5rem' };
                    text.style.fontSize = sizeMap[style.size] || '1rem';
                    text.style.fontWeight = style.weight === 'bold' ? '700' : '400';
                    text.style.textAlign = style.align || 'left';
                    wrap.appendChild(text);
                } else if (block.type === 'image') {
                    var img = document.createElement('img');
                    img.src = safeUrl(block.content || '');
                    img.alt = block.style && block.style.alt ? block.style.alt : 'Popup image';
                    wrap.appendChild(img);
                } else if (block.type === 'button') {
                    var link = document.createElement('a');
                    var href = safeUrl(block.style && block.style.url ? block.style.url : '#');
                    link.href = href || '#';
                    link.textContent = block.content || 'Action';
                    link.setAttribute('data-popup-action', 'click');
                    link.style.background = accent || '#ccff00';
                    link.style.color = '#0f172a';
                    wrap.appendChild(link);
                } else if (block.type === 'form') {
                    var label = document.createElement('div');
                    label.textContent = block.content || 'Form';
                    label.style.fontWeight = '700';
                    label.style.marginBottom = '8px';
                    wrap.appendChild(label);
                    var fields = (block.style && block.style.fields) || ['email'];
                    fields.forEach(function(field) {
                        var input = document.createElement('input');
                        input.className = 'ph-popup-input mb-2';
                        input.placeholder = field;
                        input.type = field.toLowerCase().includes('email') ? 'email' : 'text';
                        wrap.appendChild(input);
                    });
                    var submit = document.createElement('button');
                    submit.type = 'button';
                    submit.textContent = block.style && block.style.submit_label ? block.style.submit_label : 'Submit';
                    submit.style.background = accent || '#ccff00';
                    submit.style.color = '#0f172a';
                    submit.setAttribute('data-popup-action', 'conversion');
                    wrap.appendChild(submit);
                }
                return wrap;
            }
            function showPopup(popup) {
                if (!canShow(popup)) return;
                var settings = popup.settings || {};
                var overlay = document.createElement('div');
                overlay.className = 'ph-popup-overlay';
                if (settings.position === 'top') overlay.classList.add('ph-popup-top');
                if (settings.position === 'bottom') overlay.classList.add('ph-popup-bottom');
                overlay.style.background = settings.overlay || 'rgba(15, 23, 42, 0.7)';
                overlay.style.zIndex = settings.z_index || 1000;
                var dialog = document.createElement('div');
                dialog.className = 'ph-popup';
                dialog.setAttribute('role', 'dialog');
                dialog.setAttribute('aria-modal', 'true');
                dialog.setAttribute('aria-label', popup.name || 'Popup');
                dialog.style.background = settings.background || '#0f172a';
                dialog.style.color = settings.text_color || '#e2e8f0';
                dialog.style.padding = '28px';
                dialog.style.position = 'relative';
                var closeBtn = document.createElement('button');
                closeBtn.className = 'ph-popup-close';
                closeBtn.setAttribute('aria-label', 'Close popup');
                closeBtn.innerHTML = '&times;';
                closeBtn.addEventListener('click', function(){ overlay.remove(); });
                dialog.appendChild(closeBtn);
                var content = document.createElement('div');
                var blocks = popup.content && Array.isArray(popup.content.blocks) ? popup.content.blocks : [];
                blocks.forEach(function(block){ content.appendChild(createBlock(block, settings.accent)); });
                dialog.appendChild(content);
                overlay.appendChild(dialog);
                document.body.appendChild(overlay);
                setTimeout(function(){ overlay.classList.add('show'); dialog.classList.add('show'); }, 20);
                markShown(popup);
                track(popup, 'view');
                overlay.addEventListener('click', function(e){
                    if (e.target === overlay && settings.close_on_backdrop !== false) overlay.remove();
                });
                document.addEventListener('keydown', function(e){
                    if (e.key === 'Escape' && settings.close_on_esc !== false) overlay.remove();
                }, { once: true });
                overlay.addEventListener('click', function(e){
                    var action = e.target.getAttribute('data-popup-action');
                    if (action === 'click') track(popup, 'click');
                    if (action === 'conversion') track(popup, 'conversion');
                });
                var focusable = dialog.querySelectorAll('button, a, input, textarea, select, [tabindex]');
                var first = focusable[0];
                var last = focusable[focusable.length - 1];
                if (first) first.focus();
                dialog.addEventListener('keydown', function(e){
                    if (e.key === 'Tab' && focusable.length) {
                        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
                    }
                });
            }
            fetch(baseUrl + '/popups/active?path=' + encodeURIComponent(window.location.pathname), { headers: { 'Accept': 'application/json' } })
                .then(function(r){ return r.ok ? r.json() : null; })
                .then(function(data){
                    if (!data || !Array.isArray(data.popups)) return;
                    var popup = data.popups[0];
                    if (popup) showPopup(popup);
                }).catch(function(){});
        })();
    </script>
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('{{ asset('sw.js') }}').then(function(registration) {
                    console.log('ServiceWorker registration successful with scope: ', registration.scope);
                }, function(err) {
                    console.log('ServiceWorker registration failed: ', err);
                });
            });
        }
    </script>
    <script>
        (function() {
            var gaId = window.phGaId || window.phGadsId;
            if (!gaId) return;
            var s = document.createElement('script');
            s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(gaId);
            document.head.appendChild(s);
        })();
    </script>
</body>
</html>
