@php
    $lightMode = $lightMode ?? false;
    $inactiveClass = 'text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2';
    $activeClass = 'text-rl-text bg-rl-surface-2 border border-rl-border font-semibold';
    $linkBaseClass = 'group flex items-center gap-3 px-3 py-2 rounded-md text-sm transition-colors duration-150';
@endphp

<aside id="ph-sidebar" class="bg-rl-sidebar border-rl-border text-rl-secondary border-r flex flex-col h-screen">
    
    <!-- Branding Header -->
    <div id="ph-sidebar-brand" class="h-16 flex items-center px-6 border-b shrink-0" style="background-color: var(--rl-nav-bg, #050a14); border-color: var(--rl-border, #1e293b); color: #ffffff;">
        <div class="flex items-center gap-2">
            <img src="{{ asset('images/logo saja ruang lari.png') }}" alt="RuangLari" class="h-8 w-auto">
            <a href="{{ auth()->check() ? route(auth()->user()->role === 'user' ? 'dashboard' : auth()->user()->role . '.dashboard') : route('home') }}"
                class="text-lg font-black italic tracking-tighter flex items-center text-white">
                RUANG<span class="pl-0.5" style="color: var(--rl-accent);">LARI</span>
            </a>
        </div>
    </div>

    <!-- Scrollable Navigation Area -->
    <nav class="flex-grow overflow-y-auto px-4 py-6 scrollbar-thin" role="navigation" aria-label="Sidebar">
        <ul class="space-y-1.5">
            @auth
                @if(auth()->user()->isRunner())
                    @php
                        $isTrainingActive = request()->routeIs('self-coaching.*', 'runner.calendar*', 'runner.programs*', 'calculator', 'kalender-pelari.*');
                        $isActivityActive = request()->routeIs('activities.*', 'runner.analysis-requests.*', 'runner.gpx.*', 'runner.contributions.*', 'runner.strava.*', 'runner.integrations.*') || request()->is('calendar*');
                        $sidebarPacer = auth()->user()->pacer;
                        $isRunnerPacer = (bool) (auth()->user()->is_pacer || $sidebarPacer);
                        $pacerInboxPendingCount = $sidebarPacer
                            ? \App\Models\PacerBooking::where('pacer_id', $sidebarPacer->id)
                                ->whereIn('status', [
                                    \App\Enums\PacerBookingStatus::REQUESTED->value,
                                    \App\Enums\PacerBookingStatus::PAID->value,
                                ])
                                ->count()
                            : 0;
                    @endphp

                    <li class="px-3 pb-1 text-[10px] font-extrabold text-rl-muted uppercase tracking-widest">Main</li>

                    <li>
                        <a href="{{ route('runner.dashboard') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.dashboard') ? $activeClass : $inactiveClass }}">
                            <span class="w-5 text-center text-xs"><i class="fas fa-th-large"></i></span>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('runlink.edit') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runlink.edit', 'runlink.purchases', 'runlink.orders.*') ? $activeClass : $inactiveClass }}">
                            <span class="w-5 text-center text-xs"><i class="fas fa-link"></i></span>
                            <span class="flex items-center justify-between w-full">
                                <span>RunLink Saya</span>
                                @if(auth()->user()->username)
                                    <span class="text-[9px] bg-rl-surface-2 text-rl-secondary border border-rl-border px-1.5 py-0.5 rounded font-mono">{{ '@'.\Illuminate\Support\Str::limit(auth()->user()->username, 12, '') }}</span>
                                @endif
                            </span>
                        </a>
                    </li>

                    <!-- GRUP: LATIHAN & PERFORMA -->
                    <li class="space-y-1" x-data="{ open: {{ $isTrainingActive ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-[11px] font-bold text-rl-text uppercase tracking-wider hover:bg-rl-surface-2 rounded-md transition-colors group">
                            <span class="flex items-center gap-2.5">
                                <i class="fas fa-person-running text-xs text-rl-text"></i>
                                <span>Latihan & Performa</span>
                            </span>
                            <i class="fas fa-chevron-down text-[10px] text-rl-muted group-hover:text-rl-text transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                        </button>
                        <ul x-show="open" x-transition.opacity.duration.150ms class="space-y-1 pl-2 border-l border-rl-border ml-3.5 my-1">
                            <li>
                                <button type="button" onclick="openGlobalPbModal()" class="{{ $linkBaseClass }} {{ $inactiveClass }} w-full text-left">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-stopwatch"></i></span>
                                    <span class="flex items-center justify-between w-full">
                                        <span>Update PB</span>
                                        <span class="text-[9px] bg-rl-surface-2 text-rl-secondary border border-rl-border px-1.5 py-0.5 rounded font-bold">Rekor</span>
                                    </span>
                                </button>
                            </li>
                            <li>
                                <a href="{{ route('runner.calendar') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.calendar.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-calendar-alt"></i></span>
                                    <span>Kalender Latihan</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('self-coaching.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('self-coaching.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-book-open" aria-hidden="true"></i></span>
                                    <span>Self Coaching</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('kalender-pelari.my-projects') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('kalender-pelari.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-print"></i></span>
                                    <span class="flex items-center justify-between w-full">
                                        <span>Manajemen Kalender</span>
                                        @php
                                            $userKalenderCount = \App\Models\KalenderPelari\CalendarProject::where('user_id', auth()->id())->count();
                                        @endphp
                                        @if($userKalenderCount > 0)
                                            <span class="text-[9px] bg-red-600 text-white px-1.5 py-0.5 rounded font-bold font-mono">{{ $userKalenderCount }}</span>
                                        @else
                                            <span class="text-[9px] bg-rl-surface-2 text-rl-secondary border border-rl-border px-1.5 py-0.5 rounded font-bold">Cetak</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('runner.programs') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.programs*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-clipboard-list"></i></span>
                                    <span>Program Latihan</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('calculator') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('calculator') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-calculator"></i></span>
                                    <span>Kalkulator Pace</span>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- GRUP: AKTIVITAS & RUTE -->
                    <li class="space-y-1" x-data="{ open: {{ $isActivityActive ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-[11px] font-bold text-rl-text uppercase tracking-wider hover:bg-rl-surface-2 rounded-md transition-colors group">
                            <span class="flex items-center gap-2.5">
                                <i class="fas fa-route text-xs text-rl-text"></i>
                                <span>Aktivitas & Rute</span>
                            </span>
                            <i class="fas fa-chevron-down text-[10px] text-rl-muted group-hover:text-rl-text transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                        </button>
                        <ul x-show="open" x-transition.opacity.duration.150ms class="space-y-1 pl-2 border-l border-rl-border ml-3.5 my-1">
                            <li>
                                <a href="{{ route('activities.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('activities.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-running"></i></span>
                                    <span>Aktivitas Lari</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('calendar.public') }}#strava" class="{{ $linkBaseClass }} {{ request()->is('calendar*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fab fa-strava"></i></span>
                                    <span class="flex items-center justify-between w-full">
                                        <span>Strava Activity</span>
                                        @if(auth()->user()->strava_access_token)
                                            <span class="text-[9px] bg-rl-surface-2 text-rl-secondary border border-rl-border px-1.5 py-0.5 rounded font-bold">Sync</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                            <li>
                                @if(auth()->user()->strava_access_token)
                                    <a href="{{ route('runner.strava.disconnect') }}" onclick="return confirm('Apakah Anda yakin ingin melepaskan koneksi (Unauthorize) Strava?');" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.strava.*') ? $activeClass : $inactiveClass }}" title="Klik untuk melepaskan otorisasi Strava">
                                        <span class="w-5 text-center text-xs"><i class="fab fa-strava"></i></span>
                                        <span class="flex items-center justify-between w-full">
                                            <span>Strava Connected</span>
                                            <span class="text-[9px] bg-rl-surface-2 text-rl-secondary border border-rl-border px-1.5 py-0.5 rounded font-bold group-hover:bg-rose-900 group-hover:text-white group-hover:border-rose-700 transition">Disconnect</span>
                                        </span>
                                    </a>
                                @else
                                    <a href="{{ route('runner.strava.connect') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.strava.*') ? $activeClass : $inactiveClass }}">
                                        <span class="w-5 text-center text-xs"><i class="fab fa-strava"></i></span>
                                        <span class="flex items-center justify-between w-full">
                                            <span>Koneksi Strava</span>
                                            <span class="text-[9px] bg-rl-surface-2 text-rl-secondary border border-rl-border px-1.5 py-0.5 rounded font-bold">Connect</span>
                                        </span>
                                    </a>
                                @endif
                            </li>
                            <li>
                                <a href="{{ route('runner.analysis-requests.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.analysis-requests.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-chart-line"></i></span>
                                    <span>Analisis Lari</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('runner.gpx.index') }}" class="{{ $linkBaseClass }} {{ (request()->routeIs('runner.gpx.*') && request()->query('tab') !== 'saved') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-map-marked-alt"></i></span>
                                    <span>My GPX</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('runner.gpx.index', ['tab' => 'saved']) }}" class="{{ $linkBaseClass }} {{ (request()->routeIs('runner.gpx.index') && request()->query('tab') === 'saved') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-bookmark"></i></span>
                                    <span class="flex-1">Saved Routes</span>
                                    @php
                                        $sidebarSavedGpxCount = auth()->user()->savedGpxRoutes()->where('is_published', true)->count();
                                    @endphp
                                    @if($sidebarSavedGpxCount > 0)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-rl-surface-2 text-rl-text">{{ $sidebarSavedGpxCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('runner.contributions.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.contributions.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-trophy"></i></span>
                                    <span class="flex-1">Event &amp; Poin</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-rl-surface-2 text-rl-text">{{ (int) (auth()->user()->run_points ?? 0) }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('runner.integrations.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.integrations.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-plug-circle-check"></i></span>
                                    <span class="flex items-center justify-between w-full">
                                        <span>Integrasi Akun</span>
                                        @if(auth()->user()->strava_access_token)
                                            <span class="text-[9px] bg-green-950 text-green-300 border border-green-800 px-1.5 py-0.5 rounded font-bold font-mono">Connected</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <!-- GRUP: PACER MARKETPLACE -->
                    @php
                        $isPacerMenuActive = request()->routeIs('runner.pacer-bookings.*', 'pacer.profile.*', 'pacer.bookings.*', 'pacer.rates.*', 'pacer.earnings.*', 'pacer.register*');
                    @endphp
                    <li class="space-y-1" x-data="{ open: {{ $isPacerMenuActive ? 'true' : 'false' }} }">
                        <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-[11px] font-bold text-rl-text uppercase tracking-wider hover:bg-rl-surface-2 rounded-md transition-colors group">
                            <span class="flex items-center gap-2.5">
                                <i class="fas fa-stopwatch text-xs text-rl-text"></i>
                                <span>Pacer Marketplace</span>
                            </span>
                            <div class="flex items-center gap-1.5">
                                @if($pacerInboxPendingCount > 0)
                                    <span class="text-[9px] font-bold bg-rl-accent text-rl-accent-fg px-1.5 py-0.5 rounded font-mono">{{ $pacerInboxPendingCount }}</span>
                                @endif
                                <i class="fas fa-chevron-down text-[10px] text-rl-muted group-hover:text-rl-text transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                            </div>
                        </button>
                        <ul x-show="open" x-transition.opacity.duration.150ms class="space-y-1 pl-2 border-l border-rl-border ml-3.5 my-1">
                            <li>
                                <a href="{{ route('pacer.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('pacer.index') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-users"></i></span>
                                    <span>Cari Pacer</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('runner.pacer-bookings.my') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.pacer-bookings.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-receipt"></i></span>
                                    <span>Booking Pacer Saya</span>
                                </a>
                            </li>
                            @if($isRunnerPacer)
                                <li>
                                    <a href="{{ route('pacer.profile.edit') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('pacer.profile.*') ? $activeClass : $inactiveClass }}">
                                        <span class="w-5 text-center text-xs text-rl-accent"><i class="fas fa-id-badge"></i></span>
                                        <span>Edit Profil Pacer</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('pacer.bookings.inbox') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('pacer.bookings.inbox') ? $activeClass : $inactiveClass }}">
                                        <span class="w-5 text-center text-xs"><i class="fas fa-inbox"></i></span>
                                        <span class="flex items-center justify-between w-full">
                                            <span>Inbox Pacer</span>
                                            @if($pacerInboxPendingCount > 0)
                                                <span class="text-[9px] font-bold bg-rl-accent text-rl-accent-fg px-1.5 py-0.5 rounded font-mono">{{ $pacerInboxPendingCount }}</span>
                                            @endif
                                        </span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('pacer.rates.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('pacer.rates.*') ? $activeClass : $inactiveClass }}">
                                        <span class="w-5 text-center text-xs"><i class="fas fa-tags"></i></span>
                                        <span>Tarif Saya</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('pacer.earnings.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('pacer.earnings.*') ? $activeClass : $inactiveClass }}">
                                        <span class="w-5 text-center text-xs"><i class="fas fa-coins"></i></span>
                                        <span>Penghasilan Pacer</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('pacer.register.status', ['email' => auth()->user()->email]) }}" class="{{ $linkBaseClass }} {{ request()->routeIs('pacer.register.status') ? $activeClass : $inactiveClass }}">
                                        <span class="w-5 text-center text-xs"><i class="fas fa-shield-alt"></i></span>
                                        <span>Status Verifikasi</span>
                                    </a>
                                </li>
                            @else
                                <li>
                                    <a href="{{ route('pacer.profile.edit') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('pacer.profile.*', 'pacer.register') ? $activeClass : $inactiveClass }}">
                                        <span class="w-5 text-center text-xs text-rl-accent"><i class="fas fa-user-plus"></i></span>
                                        <span class="text-rl-accent font-semibold">Jadi Pacer</span>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @else
                <!-- SECTION: MAIN -->
                <li class="pb-3 mb-1 border-b border-rl-border">
                    <ul class="space-y-1">
                        <li class="px-3 mb-2 text-[10px] font-extrabold text-rl-muted uppercase tracking-widest">Main</li>
                        
                        @if(auth()->user()->isAdmin())
                            <li>
                                <a href="{{ route('admin.dashboard') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.dashboard') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-th-large"></i></span>
                                    <span>Dashboard</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.running-analysis.sessions.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.running-analysis.sessions.*', 'admin.running-analysis.trials.*', 'admin.running-analysis.capture', 'admin.running-analysis.upload-video.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-person-running"></i></span>
                                    <span>Analisis Lari</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.running-analysis.requests.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.running-analysis.requests.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-clipboard-list"></i></span>
                                    <span>Permintaan Analisis</span>
                                    @php
                                        $pendingReqCount = \App\Models\RunningAnalysis\AnalysisRequest::where('status', 'pending')->count();
                                    @endphp
                                    @if ($pendingReqCount > 0)
                                        <span class="ml-auto text-[10px] font-bold bg-rl-accent text-rl-accent-fg rounded px-1.5 py-0.5 font-mono">{{ $pendingReqCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.events.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.events.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-calendar-check"></i></span>
                                    <span>Event Management</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.challenges.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.challenges.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-trophy"></i></span>
                                    <span>Challenge Komunitas</span>
                                </a>
                            </li>

                            <!-- SECTION: KALENDER PELARI ADMIN -->
                            <li class="pt-2 pb-1">
                                <div class="px-3 mb-1.5 text-[10px] font-extrabold text-rl-accent uppercase tracking-widest flex items-center justify-between">
                                    <span>Kalender Pelari</span>
                                    <i class="fas fa-calendar-alt text-xs text-rl-accent"></i>
                                </div>
                            </li>
                            <li>
                                <a href="{{ route('admin.kalender-pelari.projects.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.kalender-pelari.projects.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-print"></i></span>
                                    <span>Manajemen Kalender & Cetak</span>
                                    @php
                                        $readyPrintCount = \App\Models\KalenderPelari\CalendarProject::where('status', \App\Models\KalenderPelari\CalendarProject::STATUS_PRODUCTION_ACTIVE)->count();
                                    @endphp
                                    @if($readyPrintCount > 0)
                                        <span class="ml-auto text-[10px] font-bold bg-green-600 text-white rounded-md px-1.5 py-0.5" title="{{ $readyPrintCount }} siap dicetak">{{ $readyPrintCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.kalender-pelari.templates.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.kalender-pelari.templates.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-images"></i></span>
                                    <span>Template Idola Lari</span>
                                </a>
                            </li>

                            <!-- SECTION: MARKETPLACE MANAGEMENT -->
                            <li class="pt-2 pb-1">
                                <div class="px-3 mb-1.5 text-[10px] font-extrabold text-rl-accent uppercase tracking-widest flex items-center justify-between">
                                    <span>Marketplace Admin</span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-rl-accent animate-pulse"></span>
                                </div>
                            </li>
                            <li>
                                <a href="{{ route('admin.marketplace.orders.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.marketplace.orders.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-shopping-bag"></i></span>
                                    <span>Orders & Dispute</span>
                                    @php
                                        $disputedCount = \App\Models\Marketplace\MarketplaceOrder::where('status', 'disputed')->count();
                                    @endphp
                                    @if($disputedCount > 0)
                                        <span class="ml-auto text-[10px] font-black bg-rose-500 text-white rounded-full px-1.5 py-0.5 animate-pulse">{{ $disputedCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.transactions.index', ['tab' => 'withdrawals']) }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.transactions.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-wallet"></i></span>
                                    <span>Penarikan Dana (WD)</span>
                                    @php
                                        $pendingWdCount = \App\Models\WalletWithdrawal::where('status', 'pending')->count();
                                    @endphp
                                    @if($pendingWdCount > 0)
                                        <span class="ml-auto text-[10px] font-bold bg-rl-accent text-rl-accent-fg rounded px-1.5 py-0.5 font-mono">{{ $pendingWdCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.marketplace.products.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.marketplace.products.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-boxes"></i></span>
                                    <span>Moderasi Produk</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.marketplace.reports.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.marketplace.reports.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-flag"></i></span>
                                    <span>Laporan Produk</span>
                                    @php
                                        $pendingMpReports = \Illuminate\Support\Facades\Schema::hasTable('marketplace_reports')
                                            ? \App\Models\Marketplace\MarketplaceReport::where('status', 'pending')->count()
                                            : 0;
                                    @endphp
                                    @if($pendingMpReports > 0)
                                        <span class="ml-auto text-[10px] font-bold bg-rose-500 text-white rounded px-1.5 py-0.5 font-mono">{{ $pendingMpReports }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.pacers.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.pacers.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-user-check"></i></span>
                                    <span>Verifikasi Pacer</span>
                                    @php
                                        $pendingPacerCount = \App\Models\Pacer::where('status', \App\Enums\PacerStatus::PENDING_REVIEW->value)->count();
                                    @endphp
                                    @if($pendingPacerCount > 0)
                                        <span class="ml-auto text-[10px] font-bold bg-rl-accent text-rl-accent-fg rounded px-1.5 py-0.5 font-mono">{{ $pendingPacerCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.pacer-bookings.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.pacer-bookings.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-stopwatch"></i></span>
                                    <span>Transaksi Pacer</span>
                                    @php
                                        $disputedPacerCount = \App\Models\PacerBooking::where('status', \App\Enums\PacerBookingStatus::DISPUTED->value)->count();
                                    @endphp
                                    @if($disputedPacerCount > 0)
                                        <span class="ml-auto text-[10px] font-bold bg-rose-500 text-white rounded px-1.5 py-0.5 font-mono">{{ $disputedPacerCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.runlink.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.runlink.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-link"></i></span>
                                    <span>RunLink Admin</span>
                                    @php
                                        $runlinkQueueCount = \App\Models\RunLinkDigitalProduct::where('moderation_status', 'pending')->count()
                                            + \App\Models\RunLinkService::where('moderation_status', 'pending')->count()
                                            + \App\Models\RunLinkPage::where('subdomain_status', 'pending')->count()
                                            + \App\Models\Community::where('subdomain_status', 'pending')->count()
                                            + \App\Models\Event::where('subdomain_status', 'pending')->count()
                                            + \App\Models\RunLinkReport::where('status', 'open')->count()
                                            + \App\Models\RunLinkDigitalOrder::where('status', 'disputed')->count()
                                            + \App\Models\RunLinkServiceOrder::where('status', 'disputed')->count();
                                    @endphp
                                    @if($runlinkQueueCount > 0)
                                        <span class="ml-auto text-[10px] font-bold bg-amber-400 text-slate-950 rounded px-1.5 py-0.5 font-mono">{{ $runlinkQueueCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.programs.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.programs.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-list-check"></i></span>
                                    <span>Program Management</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.event-submissions.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.event-submissions.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-clipboard-check"></i></span>
                                    <span>Event Approval</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.master-gpx.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.master-gpx.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-map-marked-alt"></i></span>
                                    <span>Master GPX</span>
                                    @php
                                        $pendingGpxSugCount = \App\Models\GpxTitleSuggestion::pending()->count();
                                    @endphp
                                    @if ($pendingGpxSugCount > 0)
                                        <span class="ml-auto text-[10px] font-bold bg-rl-accent text-rl-accent-fg rounded px-1.5 py-0.5 font-mono" title="{{ $pendingGpxSugCount }} saran penamaan rute baru">{{ $pendingGpxSugCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.strength-exercises.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.strength-exercises.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-dumbbell"></i></span>
                                    <span>Strength Exercises</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.races.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.races.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-flag-checkered"></i></span>
                                    <span>Race Master</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.race-sessions.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.race-sessions.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-stopwatch"></i></span>
                                    <span>Sesi Balap (Sessions)</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.users.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.users.*') && request('tab') !== 'top_active' ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-users"></i></span>
                                    <span>Manage Users</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.users.index', ['tab' => 'top_active']) }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.users.index') && request('tab') === 'top_active' ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-trophy"></i></span>
                                    <span>User Teraktif</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.challenge.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.challenge.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-check-circle"></i></span>
                                    <span>Approval Setoran</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.blog.articles.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.blog.articles.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-newspaper"></i></span>
                                    <span>Blog Articles</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.pages.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.pages.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-file-alt"></i></span>
                                    <span>Pages</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.homepage.content') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.homepage.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-home"></i></span>
                                    <span>Homepage Hero</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.strava.config') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.strava.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fab fa-strava"></i></span>
                                    <span>Strava Config</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.blog.media.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.blog.media.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-images"></i></span>
                                    <span>Media Library</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.menus.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.menus.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-bars"></i></span>
                                    <span>Menu Manager</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.email-reports.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.email-reports.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-envelope-open-text"></i></span>
                                    <span>Email Report</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.email-monitoring.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.email-monitoring.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-chart-line"></i></span>
                                    <span>Email Monitoring</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.whatsapp-logs.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.whatsapp-logs.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fab fa-whatsapp"></i></span>
                                    <span>WhatsApp Logs</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.integration.settings') }}?tab=whatsapp" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.integration.*') && request('tab') === 'whatsapp' ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-server"></i></span>
                                    <span>WhatsApp Gateway</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.reports.event-finance.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.reports.event-finance.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-coins"></i></span>
                                    <span>Event Finance</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.integration.settings') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.integration.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-cog"></i></span>
                                    <span>Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.vcard.settings') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.vcard.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-id-card"></i></span>
                                    <span>V-Card</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.seo.settings') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.seo.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-search"></i></span>
                                    <span>SEO Settings</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.theme.settings') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.theme.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-palette"></i></span>
                                    <span>Theme &amp; Tampilan</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.point.settings') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.point.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-coins"></i></span>
                                    <span>Poin Kontribusi</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.transactions.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.transactions.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-exchange-alt"></i></span>
                                    <span>Transactions</span>
                                </a>
                            </li>
                        @elseif(auth()->user()->isCoach())
                            <li>
                                <a href="{{ route('coach.dashboard') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('coach.dashboard') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-th-large"></i></span>
                                    <span>Dashboard</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('self-coaching.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('self-coaching.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-book-open" aria-hidden="true"></i></span>
                                    <span>Self Coaching</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('coach.programs.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('coach.programs.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-clipboard-list"></i></span>
                                    <span>Programs</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('coach.master-workouts.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('coach.master-workouts.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-dumbbell"></i></span>
                                    <span>Workout Library</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('coach.athletes.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('coach.athletes.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-users"></i></span>
                                    <span>Manage Athlete</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('coach.finance.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('coach.finance.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-wallet"></i></span>
                                    <span>Keuangan & Saldo</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('coach.invoices.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('coach.invoices.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-file-invoice-dollar"></i></span>
                                    <span>Tagihan Atlet</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('coach.withdrawals.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('coach.withdrawals.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-money-bill-transfer"></i></span>
                                    <span>Penarikan Dana</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('runlink.edit') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runlink.edit', 'runlink.purchases', 'runlink.orders.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-link"></i></span>
                                    <span>RunLink Saya</span>
                                </a>
                            </li>
                        @elseif(auth()->user()->isEventOrganizer())
                            <li>
                                <a href="{{ route('eo.dashboard') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('eo.dashboard') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-th-large"></i></span>
                                    <span>Dashboard</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('eo.events.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('eo.events.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-calendar-alt"></i></span>
                                    <span>Manage Event</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('eo.coupons.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('eo.coupons.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-ticket-alt"></i></span>
                                    <span>Master Kupon</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('eo.community.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('eo.community.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-users"></i></span>
                                    <span>Community Participants</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('eo.email-reports.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('eo.email-reports.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-envelope-open-text"></i></span>
                                    <span>Email Laporan</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('eo.email-monitoring.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('eo.email-monitoring.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-chart-line"></i></span>
                                    <span>Email Monitoring</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('eo.email-campaigns.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('eo.email-campaigns.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-paper-plane"></i></span>
                                    <span>Email Campaigns</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('eo.blasts.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('eo.blasts.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-bullhorn"></i></span>
                                    <span>Email Blasts (CSV)</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </li>

                <!-- SECTION: POPUP MANAGEMENT (ADMIN ONLY) -->
                @if(auth()->user()->isAdmin())
                    <li class="pb-3 mb-1 border-b border-rl-border">
                        <ul class="space-y-1">
                            <li class="px-3 mb-2 text-[10px] font-extrabold text-rl-muted uppercase tracking-widest">Popup Management</li>
                            <li>
                                <a href="{{ route('admin.popups.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.popups.index') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-window-maximize"></i></span>
                                    <span>All Popups</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.popups.create') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.popups.create') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-plus-circle"></i></span>
                                    <span>Create New Popup</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.popups.scheduled') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.popups.scheduled') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-clock"></i></span>
                                    <span>Scheduled Popups</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.popups.analytics') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.popups.analytics') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-chart-bar"></i></span>
                                    <span>Analytics</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.popups.settings') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.popups.settings') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-sliders-h"></i></span>
                                    <span>Settings</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endif
                @endif

                <!-- SECTION: FINANCE -->
                @php
                    $isFinanceActive = request()->routeIs('wallet.*', 'runner.invoices.*');
                    $pendingInvoicesCount = 0;
                    if (auth()->check()) {
                        $pendingInvoicesCount = \App\Models\CoachInvoice::where('runner_id', auth()->id())
                            ->whereIn('payment_status', ['unpaid', 'overdue'])
                            ->count();
                    }
                @endphp
                <li class="space-y-1" x-data="{ open: {{ $isFinanceActive ? 'true' : 'false' }} }">
                    <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-[11px] font-bold text-rl-text uppercase tracking-wider hover:bg-rl-surface-2 rounded-md transition-colors group">
                        <span class="flex items-center gap-2.5">
                            <i class="fas fa-wallet text-xs text-rl-text"></i>
                            <span>Keuangan</span>
                        </span>
                        <div class="flex items-center gap-1.5">
                            @if($pendingInvoicesCount > 0)
                                <span class="text-[9px] font-bold bg-amber-400 text-slate-950 px-1.5 py-0.5 rounded">{{ $pendingInvoicesCount }}</span>
                            @endif
                            <i class="fas fa-chevron-down text-[10px] text-rl-muted group-hover:text-rl-text transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                        </div>
                    </button>
                    <ul x-show="open" x-transition.opacity.duration.150ms class="space-y-1 pl-2 border-l border-rl-border ml-3.5 my-1">
                        <li>
                            <a href="{{ route('wallet.index', ['action' => 'deposit']) }}" class="{{ $linkBaseClass }} {{ request()->routeIs('wallet.*') && request('action') === 'deposit' ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-arrow-down"></i></span>
                                <span>Deposit</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('wallet.index', ['action' => 'withdraw']) }}#withdraw-form" class="{{ $linkBaseClass }} {{ request()->routeIs('wallet.*') && request('action') === 'withdraw' ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-arrow-up"></i></span>
                                <span>Withdraw</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('runner.invoices.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.invoices.*') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-file-invoice-dollar"></i></span>
                                <span class="flex items-center justify-between w-full">
                                    <span>Tagihan Coach</span>
                                    @if($pendingInvoicesCount > 0)
                                        <span class="text-[9px] font-bold bg-amber-400 text-slate-950 px-1.5 py-0.5 rounded">{{ $pendingInvoicesCount }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- SECTION: COMMERCE -->
                @php
                    $isCommerceActive = request()->routeIs('marketplace.*', 'admin.marketplace.*', 'runlink.edit', 'runlink.purchases', 'runlink.orders.*');
                @endphp
                <li class="space-y-1" x-data="{ open: {{ $isCommerceActive ? 'true' : 'false' }} }">
                    <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-[11px] font-bold text-rl-text uppercase tracking-wider hover:bg-rl-surface-2 rounded-md transition-colors group">
                        <span class="flex items-center gap-2.5">
                            <i class="fas fa-shopping-bag text-xs text-rl-text"></i>
                            <span>Marketplace</span>
                        </span>
                        <i class="fas fa-chevron-down text-[10px] text-rl-muted group-hover:text-rl-text transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                    </button>
                    <ul x-show="open" x-transition.opacity.duration.150ms class="space-y-1 pl-2 border-l border-rl-border ml-3.5 my-1">
                        @if(auth()->user()->isAdmin())
                            <li>
                                <a href="{{ route('admin.marketplace.categories.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.marketplace.categories.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-tags"></i></span>
                                    <span>Categories</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('admin.marketplace.brands.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('admin.marketplace.brands.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-copyright"></i></span>
                                    <span>Brands</span>
                                </a>
                            </li>
                        @endif

                        <li>
                            <a href="{{ route('marketplace.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('marketplace.index') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-store"></i></span>
                                <span>Katalog Produk</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('marketplace.orders.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('marketplace.orders.*') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-shopping-cart"></i></span>
                                <span>Pesanan Saya</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('marketplace.seller.products.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('marketplace.seller.*') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-box-open"></i></span>
                                <span>My Products</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('runlink.purchases') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runlink.purchases') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-file-arrow-down"></i></span>
                                <span>Pembelian Digital</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('marketplace.wishlist.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('marketplace.wishlist.*') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-heart"></i></span>
                                <span>Wishlist Saya</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- SECTION: COMMUNITY -->
                @php
                    $isCommunityActive = request()->routeIs('feed.*', 'chat.*', 'notifications.*', 'runner.communities.*', 'community.index', 'community.profile');
                    $ownedCommunityCount = auth()->user()->ownedCommunities()->count();
                @endphp
                <li class="space-y-1" x-data="{ open: {{ $isCommunityActive ? 'true' : 'false' }} }">
                    <button type="button" @click="open = !open" class="w-full flex items-center justify-between px-3 py-2 text-[11px] font-bold text-rl-text uppercase tracking-wider hover:bg-rl-surface-2 rounded-md transition-colors group">
                        <span class="flex items-center gap-2.5">
                            <i class="fas fa-users text-xs text-rl-text"></i>
                            <span>Komunitas</span>
                        </span>
                        <i class="fas fa-chevron-down text-[10px] text-rl-muted group-hover:text-rl-text transition-transform duration-200" :class="open ? 'rotate-180' : ''"></i>
                    </button>
                    <ul x-show="open" x-transition.opacity.duration.150ms class="space-y-1 pl-2 border-l border-rl-border ml-3.5 my-1">
                        <li>
                            <a href="{{ route('runner.communities.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('runner.communities.*') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-flag"></i></span>
                                <span class="flex-1">{{ $ownedCommunityCount > 0 ? 'Kelola Komunitas' : 'Daftar Komunitas' }}</span>
                                @if($ownedCommunityCount > 0)
                                    <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-rl-accent">{{ $ownedCommunityCount }}</span>
                                @endif
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('community.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('community.index', 'community.profile') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-compass"></i></span>
                                <span>Direktori Komunitas</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('feed.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('feed.index') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-hashtag"></i></span>
                                <span>Feed Komunitas</span>
                            </a>
                        </li>
                        @if(auth()->user()->role !== 'eo')
                            <li>
                                <a href="{{ route('chat.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('chat.*') ? $activeClass : $inactiveClass }}">
                                    <span class="w-5 text-center text-xs"><i class="fas fa-comments"></i></span>
                                    <span>Pesan & Chat</span>
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{ route('notifications.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('notifications.*') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs"><i class="fas fa-bell"></i></span>
                                <span>Notifikasi</span>
                            </a>
                        </li>
                    </ul>
                </li>
            @else
                <!-- GUEST VIEW -->
                <li>
                    <ul class="space-y-1">
                        <li class="px-3 mb-2 text-[10px] font-extrabold text-rl-muted uppercase tracking-widest">Main</li>
                        <li>
                            <a href="{{ route('home') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('home') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-home"></i></span>
                                <span>Home</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('calendar.public') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('calendar.public') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-calendar-alt"></i></span>
                                <span>Calendar</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('calculator') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('calculator') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-calculator"></i></span>
                                <span>Calculator</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('gpx.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('gpx.*') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-map-marked-alt"></i></span>
                                <span>Database GPX</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('programs.index') }}" class="{{ $linkBaseClass }} {{ request()->routeIs('programs.index') ? $activeClass : $inactiveClass }}">
                                <span class="w-5 text-center text-xs group-hover:scale-105 transition-transform"><i class="fas fa-shopping-bag"></i></span>
                                <span>Marketplace</span>
                            </a>
                        </li>
                        
                    </ul>
                </li>
            @endauth
        </ul>
    </nav>

    <!-- User Profile Footer Section -->
    @auth
        <div class="p-4 border-t border-rl-border bg-rl-surface/60 shrink-0">
            <div class="flex items-center gap-3">
                <a href="{{ Route::has(auth()->user()->role . '.profile') ? route(auth()->user()->role . '.profile') : route('profile.show') }}" class="shrink-0">
                    <img class="w-9 h-9 rounded-full object-cover border border-rl-border hover:opacity-80 transition" 
                        src="{{ auth()->user()->avatar ? (str_starts_with(auth()->user()->avatar, 'http') ? auth()->user()->avatar : (str_starts_with(auth()->user()->avatar, '/storage') ? asset(ltrim(auth()->user()->avatar, '/')) : asset('storage/' . auth()->user()->avatar))) : asset('images/profile/17.jpg') }}" 
                        alt="{{ auth()->user()->name }}">
                </a>
                <div class="min-w-0 flex-1">
                    <a href="{{ Route::has(auth()->user()->role . '.profile') ? route(auth()->user()->role . '.profile') : route('profile.show') }}" class="block text-xs font-bold truncate text-rl-text hover:text-rl-accent transition">
                        {{ auth()->user()->name }}
                    </a>
                    <div class="text-[9px] text-rl-muted uppercase font-semibold tracking-wider truncate">
                        {{ auth()->user()->role }}
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" class="p-1.5 rounded-md text-rl-muted hover:text-rose-500 hover:bg-rl-surface-2 transition-colors cursor-pointer" title="Logout">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="p-4 border-t border-rl-border flex flex-col gap-2 shrink-0">
            <a href="{{ route('login') }}" class="text-center text-xs font-bold py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg transition">Login</a>
            <a href="{{ route('register') }}" class="text-center text-xs font-bold py-2 rounded-md border border-rl-border text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text transition">Register</a>
        </div>
    @endauth

</aside>

@include('layouts.partials.update-pb-modal')
