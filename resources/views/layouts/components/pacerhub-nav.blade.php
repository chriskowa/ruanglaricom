@php $lightMode = $lightMode ?? false; @endphp
<style>
[x-cloak]{display:none !important;}
.rl-search-btn {
    width: 36px;
    height: 36px;
    padding: 0;
    overflow: hidden;
    transition: width 220ms cubic-bezier(0.22, 1, 0.36, 1), padding 220ms ease, border-color 150ms ease, background-color 150ms ease;
}
.rl-search-label {
    display: none;
    max-width: 0;
    opacity: 0;
    overflow: hidden;
    white-space: nowrap;
    transition: max-width 220ms cubic-bezier(0.22, 1, 0.36, 1), opacity 180ms ease, margin-left 220ms ease;
}
@media (min-width: 768px) {
    .rl-search-btn {
        width: 38px;
        height: 38px;
    }
    .rl-search-label {
        display: inline-block;
    }
    .rl-search-btn:hover,
    .rl-search-btn:focus-visible {
        width: 90px;
        padding: 0 12px;
        border-color: var(--rl-border-strong, #334155);
        background-color: var(--rl-surface-2, #1e293b);
    }
    .rl-search-btn:hover .rl-search-label,
    .rl-search-btn:focus-visible .rl-search-label {
        max-width: 48px;
        opacity: 1;
        margin-left: 6px;
    }
}
</style>
<nav id="pacerhub-nav" class="border-b border-rl-border bg-rl-nav fixed w-full z-40">
    @php
        $headerMenu = \Illuminate\Support\Facades\Cache::remember('nav.header_menu_v1', 3600, function () {
            try {
                return \App\Models\Menu::where('location', 'header')
                    ->where('is_active', true)
                    ->with(['items' => function($q) {
                        $q->where(function($sub) {
                            $sub->whereNull('parent_id')->orWhere('parent_id', 0);
                        })
                        ->where('is_active', true)
                        ->with(['children' => function($cq) {
                            $cq->where('is_active', true)->orderBy('order');
                        }])
                        ->orderBy('order');
                    }])
                    ->first();
            } catch (\Throwable $e) {
                return null;
            }
        });

        $hasNavItems = $headerMenu && $headerMenu->items && $headerMenu->items->where('is_active', true)->count() > 0;
    @endphp
    <div class="max-w-7xl mx-auto px-3 sm:px-6">
        <div class="flex items-center justify-between h-16 gap-2">
            <!-- Left Side: Logo & Sidebar Toggle -->
            <div class="flex items-center gap-1.5 sm:gap-2.5 min-w-0 shrink-0">
                @if(isset($isDashboard) && $isDashboard)
                <button id="ph-sidebar-toggle" class="inline-flex items-center justify-center w-9 h-9 rounded-md hover:bg-rl-surface-2 text-rl-secondary hover:text-rl-text transition-colors cursor-pointer shrink-0" title="Toggle Sidebar" aria-label="Toggle Sidebar">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                @endif
                <div class="flex items-center gap-1 nav-logo shrink-0">
                    <img src="{{ asset('images/logo saja ruang lari.png') }}" alt="RuangLari" class="h-6 sm:h-8 w-auto">
                    <a href="{{ url('/') }}"
                        class="text-sm sm:text-lg md:text-xl font-black italic tracking-tighter flex items-center whitespace-nowrap text-rl-text"
                        title="RuangLari Utama">
                        RUANG<span class="pl-0.5 sm:pl-1" style="color: var(--rl-accent);">LARI</span>
                    </a>
                </div>
            </div>
       
            <!-- Tablet (768-1023px) has no room for both this row and the account actions, so the drawer covers it. -->
            <div class="flex-1 hidden lg:flex items-center justify-center gap-0.5 lg:gap-1 min-w-0">
                @if($hasNavItems)
                    @foreach($headerMenu->items as $item)
                        @if($item->children && $item->children->count() > 0)
                            <!-- Dropdown for {{ $item->title }} -->
                            <div class="relative shrink-0" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @keydown.escape.window="open = false" @click.outside="open = false">
                                <button id="nav-{{ Str::slug($item->title) }}-btn" type="button" class="flex items-center gap-1 px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap text-rl-secondary hover:text-rl-accent transition-colors focus:outline-none cursor-pointer" :class="{ 'text-rl-accent': open }" @click="open = !open">
                                    {{ $item->title }}
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>
                                <div x-show="open" 
                                     x-transition:enter="transition ease-out duration-100"
                                     x-transition:enter-start="transform opacity-0 scale-95"
                                     x-transition:enter-end="transform opacity-100 scale-100"
                                     x-transition:leave="transition ease-in duration-75"
                                     x-transition:leave-start="transform opacity-100 scale-100"
                                     x-transition:leave-end="transform opacity-0 scale-95"
                                     x-cloak
                                     style="display: none;"
                                     class="absolute left-0 mt-2 w-52 bg-rl-surface border border-rl-border rounded-lg shadow-lg origin-top-left z-50">
                                    <div class="p-1.5 space-y-0.5">
                                        @foreach($item->children as $child)
                                            <a href="{{ url($child->url) }}" target="{{ $child->target ?: '_self' }}" class="block px-3.5 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                                {{ $child->title }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <!-- Single Link {{ $item->title }} -->
                            <a href="{{ url($item->url) }}" target="{{ $item->target ?: '_self' }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap shrink-0 {{ request()->is(trim($item->url, '/') . '*') ? 'text-rl-accent' : 'text-rl-secondary hover:text-rl-accent' }} transition-colors">
                                {{ $item->title }}
                            </a>
                        @endif
                    @endforeach
                @else
                    <!-- Fallback if no dynamic menu items -->
                    <a href="{{ route('events.index') }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap shrink-0 {{ request()->routeIs('events.*') ? 'text-rl-accent' : 'text-rl-secondary hover:text-rl-accent' }} transition-colors">Race Calendar</a>
                    <a href="{{ route('programs.index') }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap shrink-0 {{ request()->routeIs('programs.*') ? 'text-rl-accent' : 'text-rl-secondary hover:text-rl-accent' }} transition-colors">Training</a>
                    <a href="{{ route('challenges.index') }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap shrink-0 {{ request()->routeIs('challenges.*') ? 'text-rl-accent' : 'text-rl-secondary hover:text-rl-accent' }} transition-colors">Challenge</a>
                    <a href="{{ route('gpx.index') }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap shrink-0 {{ request()->routeIs('gpx.*') ? 'text-rl-accent' : 'text-rl-secondary hover:text-rl-accent' }} transition-colors">Rute GPX</a>
                    <a href="{{ route('run-connect.index') }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap shrink-0 {{ request()->routeIs('run-connect.*') ? 'text-rl-accent' : 'text-rl-secondary hover:text-rl-accent' }} transition-colors">Run Connect</a>
                    <a href="{{ route('marketplace.index') }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap shrink-0 {{ request()->routeIs('marketplace.*') ? 'text-rl-accent' : 'text-rl-secondary hover:text-rl-accent' }} transition-colors">Marketplace</a>
                    <a href="{{ route('blog.index') }}" class="px-2.5 lg:px-3 py-2 text-xs lg:text-sm font-bold whitespace-nowrap shrink-0 {{ request()->routeIs('blog.*') ? 'text-rl-accent' : 'text-rl-secondary hover:text-rl-accent' }} transition-colors">Journal</a>
                @endif
            </div>
         
            
            <!-- Right Side: Navigation & Actions -->
            <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                <button
                    type="button"
                    id="nav-quick-search-btn"
                    class="rl-search-btn group inline-flex items-center justify-center rounded-md bg-transparent border border-transparent hover:bg-rl-surface-2 md:bg-rl-surface md:border-rl-border text-rl-secondary hover:text-rl-text cursor-pointer shrink-0"
                    title="Cari Tools, Event, Program, Blog (Ctrl+K)"
                    aria-label="Cari Tools, Event, Program, Blog"
                >
                    <svg class="w-4 h-4 shrink-0 text-rl-muted group-hover:text-rl-accent transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                    </svg>
                    <span class="rl-search-label text-xs font-semibold text-rl-text">
                        Cari
                    </span>
                </button>

                <!-- Cart Icon -->
                @auth
                <a href="{{ route('marketplace.cart.index') }}" class="inline-flex items-center justify-center w-9 h-9 rounded-md hover:bg-rl-surface-2 text-rl-secondary hover:text-rl-text transition-colors relative shrink-0" title="Cart" aria-label="Cart">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    <span id="nav-cart-count" class="absolute top-0.5 right-0.5 w-4 h-4 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center hidden">0</span>
                </a>
                @endauth

                <!-- Notifications -->
                @auth
                <div class="relative shrink-0" id="notification-container">
                    <button id="nav-bell-btn" class="inline-flex items-center justify-center w-9 h-9 rounded-md hover:bg-rl-surface-2 text-rl-secondary hover:text-rl-text transition-colors relative cursor-pointer" title="Notifications" aria-label="Notifications">
                        @include('layouts.components.svg-bell')
                        <span id="notification-badge" class="absolute top-0.5 right-0.5 min-w-[16px] h-[16px] px-1 bg-red-500 text-[10px] font-bold text-white rounded-full flex items-center justify-center border border-rl-nav hidden"></span>
                    </button>
                    <div id="nav-bell-dropdown" class="fixed sm:absolute left-3 right-3 sm:left-auto sm:right-0 top-16 sm:top-auto sm:mt-3 sm:w-96 bg-rl-surface border border-rl-border shadow-xl rounded-lg hidden overflow-hidden origin-top-right z-50">
                        <div class="p-4 border-b border-rl-border flex justify-between items-center">
                            <h3 class="font-bold text-rl-text text-sm">Notifications</h3>
                            <button id="mark-all-read" class="text-xs text-rl-accent hover:underline transition-colors cursor-pointer">Mark all read</button>
                        </div>
                        <div id="notification-list" class="max-h-[60vh] sm:max-h-[400px] overflow-y-auto">
                            <div class="p-8 text-center text-rl-muted text-sm">Loading...</div>
                        </div>
                        <div class="p-3 border-t border-rl-border bg-rl-surface-2">
                            <a href="{{ route('notifications.index') }}" class="block w-full text-center py-2 rounded-md bg-rl-surface border border-rl-border hover:bg-rl-surface-hover text-rl-text text-xs font-semibold transition-colors">
                                View All Notifications
                            </a>
                        </div>
                    </div>
                </div>
                @endauth
                
                @auth
                <!-- User Profile Dropdown -->
                <div class="relative shrink-0" id="user-menu-container">
                    <button id="user-menu-btn" class="inline-flex items-center gap-1.5 h-9 px-1 sm:px-2 rounded-md hover:bg-rl-surface-2 transition-colors cursor-pointer">
                        <img class="w-7 h-7 sm:w-8 sm:h-8 rounded-full object-cover border border-rl-border-strong" src="{{ auth()->user()->avatar ? (str_starts_with(auth()->user()->avatar, 'http') ? auth()->user()->avatar : (str_starts_with(auth()->user()->avatar, '/storage') ? asset(ltrim(auth()->user()->avatar, '/')) : asset('storage/' . auth()->user()->avatar))) : asset('images/profile/17.jpg') }}" alt="{{ auth()->user()->name }}">
                        @php
                            $name = auth()->user()->name;
                            $initials = collect(explode(' ', $name))
                                ->map(fn($word) => strtoupper(substr($word, 0, 1)))
                                ->implode('');
                        @endphp                            
                        <span class="hidden md:block text-sm font-medium text-rl-text">{{ $initials }}</span>
                        <svg class="hidden sm:block w-4 h-4 text-rl-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    
                    <div id="user-menu-dropdown" class="absolute right-0 mt-3 w-56 bg-rl-surface border border-rl-border shadow-xl rounded-lg hidden origin-top-right z-50">
                        <div class="p-4 border-b border-rl-border">
                            <p class="text-sm font-bold text-rl-text">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-rl-accent font-semibold uppercase tracking-wider mt-0.5">{{ auth()->user()->role }}</p>
                        </div>
                        <div class="p-2 space-y-1">
                            <a href="{{ route(auth()->user()->role . '.dashboard') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" /></svg>
                                Dashboard
                            </a>
                            <a href="{{ Route::has(auth()->user()->role . '.profile') ? route(auth()->user()->role . '.profile') : route('profile.show') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                Profile
                            </a>
                            @if(auth()->user()->isRunner() || auth()->user()->isAdmin())
                            <a href="{{ route('runner.integrations.index') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                <i class="fas fa-plug-circle-check w-4 text-center text-xs"></i>
                                Integrasi Akun
                            </a>
                            @endif
                            @if(auth()->user()->role !== 'eo')
                            <a href="{{ route('chat.index') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                Chat
                            </a>
                            @endif
                            <a href="{{ route('notifications.index') }}" class="flex items-center gap-1 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                                Notifications
                            </a>
                            <div class="h-px bg-rl-border my-1"></div>
                            <a href="{{ route('pacer.index') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                Direktori Pacers
                            </a>
                            <a href="{{ route('runner.pacer-bookings.my') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                                Booking Pacer Saya
                            </a>
                            @if(auth()->user()->is_pacer)
                                <a href="{{ route('pacer.bookings.inbox') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" /></svg>
                                    Inbox Pacer
                                </a>
                                <a href="{{ route('pacer.rates.index') }}" class="flex items-center gap-3 px-3 py-2 text-sm text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z" /></svg>
                                    Tarif Saya
                                </a>
                                <a href="{{ route('pacer.earnings.index') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-semibold text-rl-accent hover:bg-rl-surface-2 rounded-md transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    Penghasilan Pacer
                                </a>
                            @else
                                <a href="{{ route('pacer.register') }}" class="flex items-center gap-3 px-3 py-2 text-sm font-semibold text-rl-accent hover:bg-rl-surface-2 rounded-md transition-colors">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                                    Jadi Pacer
                                </a>
                            @endif
                            <div class="h-px bg-rl-border my-1"></div>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 text-sm text-rose-500 hover:bg-rose-500/10 rounded-md transition-colors cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                                    Logout
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @endauth
                
                @guest
                <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                    <button onclick="openLoginModal()" class="px-2 sm:px-3 h-9 rounded-md text-xs sm:text-sm font-semibold text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2 transition-colors cursor-pointer whitespace-nowrap">Login</button>
                    <button onclick="openRegisterModal()" class="px-2.5 sm:px-4 h-9 text-xs sm:text-sm font-bold bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg rounded-md transition-colors cursor-pointer whitespace-nowrap">Register</button>
                </div>
                @endguest

                @if(!isset($isDashboard) || !$isDashboard)
                <button id="mobile-menu-toggle" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-md bg-rl-surface border border-rl-border hover:bg-rl-surface-2 text-rl-text transition-colors cursor-pointer shrink-0" title="Menu" aria-label="Buka Menu" aria-expanded="false" aria-controls="mobile-menu-panel">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                @endif
            </div>
        </div>
    </div>
</nav>

<div id="mobile-menu-panel" class="lg:hidden hidden fixed top-16 left-0 right-0 z-40 bg-rl-nav border-b border-rl-border rounded-b-lg shadow-xl max-h-[80vh] overflow-y-auto">
    <div class="p-3 grid grid-cols-1 gap-1">
        @if($hasNavItems)
            @foreach($headerMenu->items as $item)
                @if($item->children && $item->children->count() > 0)
                    <!-- Submenu for {{ $item->title }} -->
                    <div class="px-3 py-2">
                        <div class="text-xs font-bold text-rl-muted uppercase mb-2">{{ $item->title }}</div>
                        @foreach($item->children as $child)
                            <a href="{{ url($child->url) }}" target="{{ $child->target ?: '_self' }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                                {{ $child->title }}
                            </a>
                        @endforeach
                    </div>
                @else
                    <!-- Single Link {{ $item->title }} -->
                    <a href="{{ url($item->url) }}" target="{{ $item->target ?: '_self' }}" class="px-3 py-3 rounded-md {{ request()->is(trim($item->url, '/') . '*') ? 'bg-rl-surface-2 text-rl-accent' : 'text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text' }} transition-colors font-bold">
                        {{ $item->title }}
                    </a>
                @endif
            @endforeach
        @else
            <!-- Fallback -->
            <a href="{{ route('events.index') }}" class="px-3 py-3 rounded-md {{ request()->routeIs('events.*') ? 'bg-rl-surface-2 text-rl-accent' : 'text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text' }} transition-colors font-bold">Race Calendar</a>
            <a href="{{ route('programs.index') }}" class="px-3 py-3 rounded-md {{ request()->routeIs('programs.*') ? 'bg-rl-surface-2 text-rl-accent' : 'text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text' }} transition-colors font-bold">Training</a>
            <a href="{{ route('challenges.index') }}" class="px-3 py-3 rounded-md {{ request()->routeIs('challenges.*') ? 'bg-rl-surface-2 text-rl-accent' : 'text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text' }} transition-colors font-bold">Challenge</a>
            <a href="{{ route('gpx.index') }}" class="px-3 py-3 rounded-md {{ request()->routeIs('gpx.*') ? 'bg-rl-surface-2 text-rl-accent' : 'text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text' }} transition-colors font-bold">Rute GPX</a>
            <a href="{{ route('run-connect.index') }}" class="px-3 py-3 rounded-md {{ request()->routeIs('run-connect.*') ? 'bg-rl-surface-2 text-rl-accent' : 'text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text' }} transition-colors font-bold">Run Connect</a>
            <a href="{{ route('marketplace.index') }}" class="px-3 py-3 rounded-md {{ request()->routeIs('marketplace.*') ? 'bg-rl-surface-2 text-rl-accent' : 'text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text' }} transition-colors font-bold">Marketplace</a>
            <a href="{{ route('blog.index') }}" class="px-3 py-3 rounded-md {{ request()->routeIs('blog.*') ? 'bg-rl-surface-2 text-rl-accent' : 'text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text' }} transition-colors font-bold">Journal</a>
        @endif


        @auth
        <div class="px-3 py-2 border-t border-rl-border mt-2">
            <div class="flex items-center gap-3 mb-4 px-2 py-2 bg-rl-surface rounded-md border border-rl-border">
                 <img class="w-10 h-10 rounded-full object-cover border border-rl-border-strong" src="{{ auth()->user()->avatar ? (str_starts_with(auth()->user()->avatar, 'http') ? auth()->user()->avatar : (str_starts_with(auth()->user()->avatar, '/storage') ? asset(ltrim(auth()->user()->avatar, '/')) : asset('storage/' . auth()->user()->avatar))) : asset('images/profile/17.jpg') }}" alt="{{ auth()->user()->name }}">
                 <div>
                     <div class="font-bold text-rl-text text-sm">{{ auth()->user()->name }}</div>
                     <div class="text-xs text-rl-accent font-medium uppercase tracking-wider">{{ auth()->user()->role }}</div>
                 </div>
            </div>

            <div class="text-xs font-bold text-rl-muted uppercase mb-2">Account</div>
            <a href="{{ route(auth()->user()->role . '.dashboard') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                Dashboard
            </a>
            <a href="{{ Route::has(auth()->user()->role . '.profile') ? route(auth()->user()->role . '.profile') : route('profile.show') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                Profile
            </a>
            <a href="{{ route('marketplace.cart.index') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                Cart
                <span id="mobile-cart-count" class="ml-2 bg-rl-accent text-rl-accent-fg text-[10px] font-bold px-1.5 rounded-full hidden">0</span>
            </a>
            <a href="{{ route('chat.index') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                Messages
            </a>
            <a href="{{ route('notifications.index') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                Notifications
                <span id="mobile-notif-count" class="ml-2 bg-red-500 text-white text-[10px] font-bold px-1.5 rounded-full hidden">0</span>
            </a>
            <a href="{{ route('runner.pacer-bookings.my') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                Booking Pacer Saya
            </a>
            @if(auth()->user()->is_pacer)
                <a href="{{ route('pacer.bookings.inbox') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                    Inbox Pacer
                </a>
                <a href="{{ route('pacer.rates.index') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">
                    Tarif Saya
                </a>
                <a href="{{ route('pacer.earnings.index') }}" class="block py-2 text-rl-accent hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors font-semibold">
                    Penghasilan Pacer
                </a>
            @else
                <a href="{{ route('pacer.register') }}" class="block py-2 text-rl-accent hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors font-semibold">
                    Jadi Pacer
                </a>
            @endif
            
            <form action="{{ route('logout') }}" method="POST" class="mt-2">
                @csrf
                <button type="submit" class="w-full text-left block py-2 text-rose-400 hover:text-rose-300 pl-4 border-l border-transparent hover:border-rose-500 transition-colors cursor-pointer">
                    Logout
                </button>
            </form>
        </div>
        @endauth

        @guest
        <div class="px-3 py-2 border-t border-rl-border mt-2">
             <div class="text-xs font-bold text-rl-muted uppercase mb-2">Account</div>
             <a href="{{ route('login') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">Login</a>
             <a href="{{ route('register') }}" class="block py-2 text-rl-secondary hover:text-rl-text pl-4 border-l border-rl-border hover:border-rl-accent transition-colors">Register</a>
        </div>
        @endguest
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const isAuthenticated = {{ auth()->check() ? 'true' : 'false' }};
    const userRole = {!! json_encode(auth()->check() ? auth()->user()->role : null) !!};
    const supportsCart = ['runner', 'coach', 'eo', 'admin'].includes(userRole);
    const supportsNotif = isAuthenticated;

    // Dropdown Toggles
    const toggles = [
        { btn: 'nav-bell-btn', menu: 'nav-bell-dropdown' },
        { btn: 'user-menu-btn', menu: 'user-menu-dropdown' }
    ];

    toggles.forEach(toggle => {
        const btn = document.getElementById(toggle.btn);
        const menu = document.getElementById(toggle.menu);
        
        if (btn && menu) {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isHidden = menu.classList.contains('hidden');
                // Close all first
                toggles.forEach(t => document.getElementById(t.menu)?.classList.add('hidden'));
                
                if (isHidden) {
                    menu.classList.remove('hidden');
                    // Lazy-load notifications when the bell is opened, then auto-mark them as read
                    if (toggle.menu === 'nav-bell-dropdown') {
                        fetchNotifications(true, true);
                    }
                }
            });
        }
    });

    // Close on click outside
    document.addEventListener('click', (e) => {
        toggles.forEach(toggle => {
            const menu = document.getElementById(toggle.menu);
            const btn = document.getElementById(toggle.btn);
            if (menu && !menu.classList.contains('hidden') && !menu.contains(e.target) && !btn.contains(e.target)) {
                menu.classList.add('hidden');
            }
        });
    });

    const notifBadge = document.getElementById('notification-badge');
    const mobileNotifBadge = document.getElementById('mobile-notif-count');
    const notifList = document.getElementById('notification-list');
    const bellDropdown = document.getElementById('nav-bell-dropdown');
    let isMarkingAllRead = false;

    function clearNotifBadges() {
        if (notifBadge) notifBadge.classList.add('hidden');
        if (mobileNotifBadge) mobileNotifBadge.classList.add('hidden');
    }

    function markAllNotificationsRead(refreshList = false) {
        if (!isAuthenticated || !supportsNotif || isMarkingAllRead) return;
        isMarkingAllRead = true;

        return fetch('{{ route("notifications.read-all") }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(res => {
            if (res.ok) {
                clearNotifBadges();
                if (refreshList) {
                    fetchNotifications(false, false);
                }
            }
        })
        .catch(err => console.error('Mark all read error:', err))
        .finally(() => {
            isMarkingAllRead = false;
        });
    }

    function getNotificationUrl(notif) {
        if (notif.reference_type === 'Post' && notif.reference_id) {
            return @json(route('feed.index')) + '#post-' + notif.reference_id;
        }
        if (notif.reference_type === 'EventSubmission' && notif.reference_id && userRole === 'admin') {
            return @json(route('admin.event-submissions.show', ':id')).replace(':id', notif.reference_id);
        }
        if ((notif.reference_type === 'MasterGpx' || notif.type === 'gpx_submission' || notif.type === 'gpx_published' || notif.type === 'gpx_approved' || notif.type === 'gpx_title_suggestion') && notif.reference_id) {
            if (userRole === 'admin') {
                if (notif.type === 'gpx_title_suggestion') {
                    return @json(route('admin.master-gpx.index', ['tab' => 'suggestions']));
                }
                return @json(route('admin.master-gpx.index'));
            }
            return @json(route('gpx.show', ':id')).replace(':id', notif.reference_id);
        }
        if (notif.reference_type === 'App\\Models\\Marketplace\\MarketplaceOrder' || notif.reference_type === 'MarketplaceOrder' || notif.type === 'marketplace_order_paid' || notif.type === 'marketplace_sale') {
            if (userRole === 'admin' && notif.reference_id) {
                return @json(route('admin.marketplace.orders.show', ':id')).replace(':id', notif.reference_id);
            }
            if (notif.reference_id) {
                return @json(route('marketplace.orders.show', ':id')).replace(':id', notif.reference_id);
            }
        }
        if (notif.reference_type === 'App\\Models\\RunningAnalysis\\AnalysisRequest') {
            if (userRole === 'admin' && notif.reference_id) {
                return @json(route('admin.running-analysis.requests.show', ':id')).replace(':id', notif.reference_id);
            }
            if (notif.reference_id) {
                return @json(route('runner.analysis-requests.index'));
            }
        }
        if (notif.reference_type === 'CoachInvoice' || notif.reference_type === 'App\\Models\\CoachInvoice' || notif.type === 'coach_invoice' || notif.type === 'coach_invoice_paid' || notif.type === 'coach_invoice_cancelled') {
            if (notif.reference_id) {
                return @json(route('runner.invoices.show', ':id')).replace(':id', notif.reference_id);
            }
            return @json(route('runner.invoices.index'));
        }
        if (notif.reference_type === 'App\\Models\\PacerBooking' || notif.reference_type === 'PacerBooking' || notif.type === 'pacer_booking') {
            if (userRole === 'admin') {
                return @json(route('admin.pacer-bookings.index'));
            }
            if (String(notif.title || '').toLowerCase().includes('permintaan') || String(notif.title || '').toLowerCase().includes('sengketa')) {
                return @json(route('pacer.bookings.inbox'));
            }
            return @json(route('runner.pacer-bookings.my'));
        }
        return @json(route('notifications.index'));
    }

    function fetchNotifications(showLoading = false, autoMarkRead = false) {
        if (!isAuthenticated || !supportsNotif) return;

        if (showLoading && notifList) {
            notifList.innerHTML =
                '<div class="p-8 text-center">' +
                    '<div class="w-6 h-6 border-2 border-primary border-t-transparent rounded-full animate-spin mx-auto mb-3"></div>' +
                    '<p class="text-slate-400 text-sm">Memuat notifikasi...</p>' +
                '</div>';
        }

        fetch('{{ route("notifications.unread") }}', {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => {
            if (res.status === 401 || res.status === 403) return null;
            return res.json();
        })
        .then(data => {
            if (!data) return; // Stop if no data (e.g. 401)

            if (data.count > 0) {
                if(notifBadge) {
                    notifBadge.classList.remove('hidden');
                    notifBadge.innerText = data.count > 9 ? '9+' : data.count;
                }
                if(mobileNotifBadge) {
                    mobileNotifBadge.classList.remove('hidden');
                    mobileNotifBadge.innerText = data.count > 9 ? '9+' : data.count;
                }
            } else {
                if (notifBadge) notifBadge.classList.add('hidden');
                if (mobileNotifBadge) mobileNotifBadge.classList.add('hidden');
            }

            if (notifList) {
                if (!data.notifications || data.notifications.length === 0) {
                    const keepOpenList = !showLoading && bellDropdown && !bellDropdown.classList.contains('hidden') && notifList.querySelector('a[data-id]');
                    if (!keepOpenList) {
                        notifList.innerHTML =
                            '<div class="p-8 text-center">' +
                                '<div class="w-12 h-12 {{ $lightMode ? "bg-slate-100" : "bg-slate-800" }} rounded-full flex items-center justify-center mx-auto mb-3">' +
                                    '<svg class="w-6 h-6 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">' +
                                        '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>' +
                                    '</svg>' +
                                '</div>' +
                                '<p class="text-slate-400 text-sm">No new notifications</p>' +
                            '</div>';
                    }
                } else {
                    var html = '';
                    data.notifications.forEach(function(n) {
                        var url = getNotificationUrl(n);
                        var title = n.title || 'Notification';
                        var message = n.message || '';
                        var timeText;
                        try { timeText = dayjs(n.created_at).fromNow(); } catch (e) { timeText = n.created_at; }
                        html += '<a href="' + url + '" data-id="' + n.id + '" class="block p-4 border-b {{ $lightMode ? "border-slate-100 hover:bg-slate-50" : "border-slate-800 hover:bg-slate-800/50" }} transition-colors group">';
                        html +=   '<div class="flex gap-3">';
                        html +=     '<div class="mt-1 w-2 h-2 rounded-full bg-primary shrink-0"></div>';
                        html +=     '<div>';
                        html +=       '<p class="text-sm {{ $lightMode ? "text-slate-700" : "text-slate-200" }} group-hover:text-primary transition-colors font-bold">' + title + '</p>';
                        html +=       '<p class="text-xs text-slate-400 mt-1 line-clamp-2">' + message + '</p>';
                        html +=       '<p class="text-[10px] text-slate-500 mt-2">' + timeText + '</p>';
                        html +=     '</div>';
                        html +=   '</div>';
                        html += '</a>';
                    });
                    notifList.innerHTML = html;
                }
            }

            if (autoMarkRead && data.count > 0) {
                markAllNotificationsRead(false);
            }
        })
        .catch(err => console.error('Notif error:', err));
    }

    // Initial fetch and interval (only when authenticated)
    if (notifList) {
        if (isAuthenticated && supportsNotif) {
            fetchNotifications();
            setInterval(fetchNotifications, 30000);
        } else {
            if (notifBadge) notifBadge.classList.add('hidden');
            notifList.innerHTML =
                '<div class="p-8 text-center">' +
                    '<div class="w-12 h-12 {{ $lightMode ? "bg-slate-100" : "bg-slate-800" }} rounded-full flex items-center justify-center mx-auto mb-3">' +
                        '<svg class="w-6 h-6 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">' +
                            '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>' +
                        '</svg>' +
                    '</div>' +
                    '<p class="text-slate-400 text-sm">Login untuk melihat notifikasi</p>' +
                '</div>';
        }
    }

    // Mark as read click handler
    if (notifList) {
        notifList.addEventListener('click', (e) => {
            const link = e.target.closest('a[data-id]');
            if (link) {
                e.preventDefault();
                const id = link.dataset.id;
                
                fetch(`/notifications/${id}/read`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                }).then(() => {
                    const target = link.getAttribute('href') || '{{ route("notifications.index") }}';
                    window.location.href = target;
                });
            }
        });
    }

    // Mark all read
    const markAllBtn = document.getElementById('mark-all-read');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', () => {
            markAllNotificationsRead(true);
        });
    }

    // Cart Count Logic
    const cartBadge = document.getElementById('nav-cart-count');
    const mobileCartBadge = document.getElementById('mobile-cart-count');

    function fetchCartCount() {
        if (!isAuthenticated || !supportsCart) return;

        fetch('{{ route("marketplace.cart.count") }}', {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => {
            if (res.status === 401 || res.status === 403) return null;
            return res.json();
        })
        .then(data => {
            if (!data) return;

            if (data.count > 0) {
                if(cartBadge) {
                    cartBadge.classList.remove('hidden');
                    cartBadge.innerText = data.count > 9 ? '9+' : data.count;
                }
                if(mobileCartBadge) {
                    mobileCartBadge.classList.remove('hidden');
                    mobileCartBadge.innerText = data.count > 9 ? '9+' : data.count;
                }
            } else {
                cartBadge?.classList.add('hidden');
                mobileCartBadge?.classList.add('hidden');
            }
        })
        .catch(err => console.error('Cart error:', err));
    }

    if ((cartBadge || mobileCartBadge) && supportsCart) {
        fetchCartCount();
        window.addEventListener('focus', fetchCartCount);
    } else {
        cartBadge?.classList.add('hidden');
        mobileCartBadge?.classList.add('hidden');
    }

    // Mobile Menu Toggle
    const mobileBtn = document.getElementById('mobile-menu-toggle');
    const mobileMenu = document.getElementById('mobile-menu-panel');
    const mobileMenuLinks = mobileMenu ? mobileMenu.querySelectorAll('a') : [];

    if (mobileBtn && mobileMenu) {
        const setMobileMenu = (open) => {
            mobileMenu.classList.toggle('hidden', !open);
            mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        mobileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            setMobileMenu(mobileMenu.classList.contains('hidden'));
        });

        // Close when clicking a link
        mobileMenuLinks.forEach(link => {
            link.addEventListener('click', () => setMobileMenu(false));
        });

        // Close on click outside
        document.addEventListener('click', (e) => {
             if (!mobileMenu.classList.contains('hidden') && !mobileMenu.contains(e.target) && !mobileBtn.contains(e.target)) {
                setMobileMenu(false);
            }
        });

        // Keyboard: Escape closes and returns focus; resizing past the drawer breakpoint closes it.
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !mobileMenu.classList.contains('hidden')) {
                setMobileMenu(false);
                mobileBtn.focus();
            }
        });
        window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => {
            if (e.matches) setMobileMenu(false);
        });
    }

    // Global Quick Search (Lazy Reveal — 0 network work until clicked)
    const searchTriggerBtn = document.getElementById('nav-quick-search-btn');
    const searchModal = document.getElementById('nav-quick-search-modal');
    const searchInput = document.getElementById('nav-quick-search-input');
    const searchCloseBtn = document.getElementById('nav-quick-search-close');
    const searchResultsEl = document.getElementById('nav-quick-search-results');
    const searchStatusEl = document.getElementById('nav-quick-search-status');

    if (searchTriggerBtn && searchModal && searchInput && searchResultsEl) {
        const searchEndpoint = @json(route('api.quick-search'));
        const localCache = new Map();
        let searchDebounce = null;
        let activeController = null;
        let activeResultIndex = -1;

        const defaultTools = [
            { title: 'Buat Program Lari AI (Coach Ruang Lari)', subtitle: 'Susun jadwal latihan personal VDOT ke kalender', url: @json(route('programs.realistic')), badge: 'Tool' },
            { title: 'Kalkulator Pace & VDOT', subtitle: 'Hitung pace target, race predictor & zona latihan', url: @json(route('calculator')), badge: 'Tool' },
            { title: 'Kalender Pelari Studio (Cetak PDF)', subtitle: 'Desain kalender meja/dinding dengan foto lari 300 DPI', url: @json(\Illuminate\Support\Facades\Route::has('kalender-pelari.landing') ? route('kalender-pelari.landing') : url('/kalender-pelari')), badge: 'Tool' },
            { title: 'Pace Pro Strategy', subtitle: 'Rencana strategi pace per kilometer & elevasi GPX', url: @json(route('tools.pace-pro')), badge: 'Tool' },
            { title: 'Buat Rute Lari & GPX', subtitle: 'Gambar rute lari dan ekspor file GPX', url: @json(route('tools.buat-rute-lari')), badge: 'Tool' },
            { title: 'Direktori Komunitas Lari', subtitle: 'Temukan & daftarkan komunitas lari + jadwal Run Connect', url: @json(route('community.index')), badge: 'Komunitas' },
            { title: 'Kalender Event Lari', subtitle: 'Jadwal lomba lari nasional & komunitas', url: @json(route('calendar.public')), badge: 'Tool' }
        ];

        function escapeSearchHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function renderGroup(label, items) {
            if (!items || !items.length) return '';
            let html = `<div class="mb-3 last:mb-0"><div class="px-2.5 py-1 text-xs font-semibold text-slate-400">${escapeSearchHtml(label)}</div><div class="space-y-1">`;
            items.forEach((item) => {
                html += `<a href="${escapeSearchHtml(item.url)}" class="quick-search-item flex items-center justify-between gap-3 px-3 py-2.5 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-700 hover:bg-slate-800 transition-colors">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-white truncate">${escapeSearchHtml(item.title)}</div>
                        ${item.subtitle ? `<div class="text-xs text-slate-400 truncate mt-0.5">${escapeSearchHtml(item.subtitle)}</div>` : ''}
                    </div>
                    <span class="shrink-0 px-2 py-0.5 rounded bg-slate-800 text-slate-200 text-xs font-medium">${escapeSearchHtml(item.badge || '')}</span>
                </a>`;
            });
            html += '</div></div>';
            return html;
        }

        function renderSearchPayload(data, isDefault) {
            activeResultIndex = -1;
            const sections = [
                renderGroup(isDefault ? 'Akses Cepat Tools' : 'Fitur & Tools', data.tools || []),
                renderGroup('Event Lari', data.events || []),
                renderGroup('Program Latihan', data.programs || []),
                renderGroup('Blog & Journal', data.articles || [])
            ].join('');

            if (!sections) {
                searchResultsEl.innerHTML = `<div class="py-10 text-center text-sm text-slate-400">Tidak ada hasil untuk "<span class="text-white font-semibold">${escapeSearchHtml(searchInput.value.trim())}</span>".</div>`;
                return;
            }
            searchResultsEl.innerHTML = sections;
        }

        function openQuickSearch() {
            searchModal.classList.remove('hidden');
            searchModal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            if (!searchInput.value.trim()) {
                renderSearchPayload({ tools: defaultTools }, true);
                if (searchStatusEl) searchStatusEl.textContent = 'Ketik minimal 2 huruf untuk mencari Event, Program, Blog, atau Tools';
            }
            setTimeout(() => searchInput.focus(), 20);
        }

        function closeQuickSearch() {
            searchModal.classList.add('hidden');
            searchModal.classList.remove('flex');
            document.body.style.overflow = '';
            if (activeController) {
                activeController.abort();
                activeController = null;
            }
        }

        function updateKeyboardHighlight(links) {
            links.forEach((el, idx) => {
                if (idx === activeResultIndex) {
                    el.classList.add('border-rl-accent', 'bg-rl-surface-hover');
                    el.scrollIntoView({ block: 'nearest' });
                } else {
                    el.classList.remove('border-rl-accent', 'bg-rl-surface-hover');
                }
            });
        }

        searchTriggerBtn.addEventListener('click', openQuickSearch);
        searchCloseBtn?.addEventListener('click', closeQuickSearch);
        searchModal.addEventListener('click', (e) => {
            if (e.target === searchModal) closeQuickSearch();
        });

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (searchModal.classList.contains('hidden')) openQuickSearch();
                else closeQuickSearch();
                return;
            }
            if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && !document.activeElement?.isContentEditable) {
                e.preventDefault();
                openQuickSearch();
                return;
            }
            if (!searchModal.classList.contains('hidden')) {
                if (e.key === 'Escape') {
                    closeQuickSearch();
                    return;
                }
                const links = Array.from(searchResultsEl.querySelectorAll('.quick-search-item'));
                if (!links.length) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeResultIndex = (activeResultIndex + 1) % links.length;
                    updateKeyboardHighlight(links);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeResultIndex = (activeResultIndex - 1 + links.length) % links.length;
                    updateKeyboardHighlight(links);
                } else if (e.key === 'Enter' && activeResultIndex >= 0 && links[activeResultIndex]) {
                    e.preventDefault();
                    window.location.href = links[activeResultIndex].getAttribute('href');
                }
            }
        });

        searchInput.addEventListener('input', () => {
            const q = searchInput.value.trim();
            clearTimeout(searchDebounce);

            if (q.length < 2) {
                if (activeController) activeController.abort();
                renderSearchPayload({ tools: defaultTools }, true);
                if (searchStatusEl) searchStatusEl.textContent = 'Ketik minimal 2 huruf untuk mencari Event, Program, Blog, atau Tools';
                return;
            }

            const cacheKey = q.toLowerCase();
            if (localCache.has(cacheKey)) {
                renderSearchPayload(localCache.get(cacheKey), false);
                if (searchStatusEl) searchStatusEl.textContent = 'Hasil instan';
                return;
            }

            if (searchStatusEl) searchStatusEl.textContent = 'Mencari...';
            searchDebounce = setTimeout(() => {
                if (activeController) activeController.abort();
                activeController = new AbortController();

                fetch(searchEndpoint + '?q=' + encodeURIComponent(q), {
                    headers: { 'Accept': 'application/json' },
                    signal: activeController.signal
                })
                .then((res) => res.ok ? res.json() : Promise.reject(res.status))
                .then((data) => {
                    localCache.set(cacheKey, data);
                    renderSearchPayload(data, false);
                    if (searchStatusEl) searchStatusEl.textContent = 'Gunakan panah atas/bawah & Enter untuk membuka';
                })
                .catch((err) => {
                    if (err && err.name === 'AbortError') return;
                    if (searchStatusEl) searchStatusEl.textContent = 'Gagal memuat hasil pencarian';
                });
            }, 220);
        });
    }
});
</script>

<!-- Global Quick Search Modal (Hidden & Zero Overhead Until Triggered) -->
<div id="nav-quick-search-modal"
     role="dialog"
     aria-modal="true"
     aria-label="Pencarian Cepat Ruang Lari"
     class="fixed inset-0 z-[120] hidden items-start justify-center bg-slate-950/85 px-3 pt-16 sm:pt-24">
    <div class="w-full max-w-2xl bg-slate-900 border border-slate-800 rounded-lg overflow-hidden shadow-xl">
        <div class="p-3 sm:p-4 border-b border-slate-800 flex items-center gap-2.5 bg-slate-950">
            <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
            </svg>
            <input
                type="search"
                id="nav-quick-search-input"
                autocomplete="off"
                placeholder="Cari fitur tools, event lari, program latihan, atau artikel..."
                class="w-full min-h-[40px] bg-transparent text-sm sm:text-base text-white placeholder-slate-400 focus:outline-none"
            >
            <button
                type="button"
                id="nav-quick-search-close"
                class="px-3 min-h-[36px] rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 hover:text-white transition cursor-pointer shrink-0"
            >
                Tutup
            </button>
        </div>

        <div id="nav-quick-search-results" class="p-3 sm:p-4 max-h-[65vh] overflow-y-auto"></div>

        <div class="px-4 py-2.5 border-t border-slate-800 bg-slate-950 flex items-center justify-between gap-2 text-xs text-slate-400">
            <span id="nav-quick-search-status">Ketik minimal 2 huruf untuk mencari Event, Program, Blog, atau Tools</span>
            <span class="hidden sm:inline font-mono text-slate-300">Ctrl+K</span>
        </div>
    </div>
</div>
@endpush
