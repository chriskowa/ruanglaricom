@extends('layouts.pacerhub', [
    'skipHeavyAssets' => true,
    'skipLoader' => true,
    'supportsLightTheme' => true,
])

@php
    $cityName = $community->city->name ?? 'Indonesia';
    $seoTitle = $community->name . ' — Komunitas Lari ' . $cityName . ' | RuangLari';
    $seoDesc = $community->tagline
        ?: \Illuminate\Support\Str::limit(strip_tags((string) $community->description), 155)
        ?: 'Halaman resmi komunitas lari ' . $community->name . ' di ' . $cityName . '. Lihat jadwal lari harian & mingguan via Run Connect dan gabung lari bersama.';
    $currentUserId = auth()->id();

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'SportsClub',
        'name' => $community->name,
        'description' => $seoDesc,
        'url' => route('community.profile', $community->slug),
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => $cityName,
            'addressCountry' => 'ID',
        ],
    ];
    if ($community->logo_url) {
        $jsonLd['logo'] = $community->logo_url;
    }
@endphp

@section('title', $seoTitle)
@section('meta_title', $seoTitle)
@section('meta_description', $seoDesc)

@push('styles')
<style>
    .rl-cd-hero {
        position: relative;
        background-color: var(--rl27-ink, #101713);
        color: #fbfcf7;
        overflow: hidden;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .rl-cd-hero-bg {
        position: absolute;
        inset: 0;
        background-size: cover;
        background-position: center 35%;
        opacity: 0.34;
    }
    .rl-cd-hero-scrim {
        position: absolute;
        inset: 0;
        background: linear-gradient(100deg, rgba(16, 23, 19, 0.96) 0%, rgba(16, 23, 19, 0.85) 55%, rgba(41, 77, 59, 0.58) 100%);
    }
    .rl-cd-avatar {
        width: 72px;
        height: 72px;
        border-radius: 9999px;
        border: 2px solid rgba(255, 255, 255, 0.25);
        object-fit: cover;
        background-color: #18221c;
    }
    details.rl-cd-faq > summary {
        list-style: none;
        cursor: pointer;
    }
    details.rl-cd-faq > summary::-webkit-details-marker {
        display: none;
    }
    details.rl-cd-faq[open] .rl-cd-faq-icon {
        transform: rotate(45deg);
    }
</style>
@endpush

@section('content')
<script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

<div class="rl27-page pt-0 min-h-screen">

    {{-- Editorial Hero Band --}}
    <section class="rl-cd-hero rl-keep-dark py-10 md:py-14">
        <div class="rl-cd-hero-bg"
             style="background-image: url('{{ $community->hero_image_url ?: 'https://images.unsplash.com/photo-1552674605-469455965637?auto=format&fit=crop&w=1800&q=80' }}');"
             aria-hidden="true"></div>
        <div class="rl-cd-hero-scrim" aria-hidden="true"></div>

        <div class="rl27-container relative z-10">
            {{-- Breadcrumb --}}
            <nav aria-label="Breadcrumb" class="flex items-center flex-wrap gap-2 text-xs text-slate-300 mb-6 font-mono">
                <a href="{{ route('community.index') }}" class="hover:text-white transition-colors">Komunitas</a>
                <span aria-hidden="true">/</span>
                <span>{{ $cityName }}</span>
                <span aria-hidden="true">/</span>
                <span class="text-white">{{ $community->name }}</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
                <div class="lg:col-span-8">
                    <div class="flex items-start sm:items-center gap-4 mb-4">
                        @if($community->logo_url)
                            <img src="{{ $community->logo_url }}" alt="Logo {{ $community->name }}" class="rl-cd-avatar shrink-0">
                        @else
                            <div class="rl-cd-avatar shrink-0 flex items-center justify-center text-xl font-extrabold"
                                 style="font-family: var(--rl27-display); color: var(--rl27-hero-accent);">
                                {{ strtoupper(substr($community->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.08]" style="font-family: var(--rl27-display);">
                                {{ $community->name }}
                            </h1>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-200 font-mono">
                                <span>{{ $cityName }}</span>
                                @if($community->home_base)
                                    <span>&middot; Base: {{ $community->home_base }}</span>
                                @endif
                                @if($community->is_verified)
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                          style="background-color: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                                        Terverifikasi
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($community->tagline)
                        <p class="text-base sm:text-lg font-medium text-slate-100 max-w-2xl leading-relaxed">
                            {{ $community->tagline }}
                        </p>
                    @endif

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="#runconnect-schedules"
                           class="inline-flex items-center justify-center px-5 py-2.5 rounded-md text-xs sm:text-sm font-bold transition"
                           style="background-color: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                            Lihat Jadwal Lari ({{ $upcomingRuns->count() }})
                        </a>

                        @if($community->wa_group_link)
                            <a href="{{ $community->wa_group_link }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-semibold text-white border border-slate-600 hover:border-slate-300 transition">
                                Gabung Grup WhatsApp
                            </a>
                        @endif

                        @if($canManage)
                            <a href="{{ route('runner.communities.edit', $community) }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-semibold text-white bg-slate-800 border border-slate-600 hover:border-slate-400 transition">
                                Kelola Halaman &amp; Jadwal
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Hero Summary Stats --}}
                <div class="lg:col-span-4">
                    <div class="grid grid-cols-3 gap-3 p-4 rounded-lg border border-slate-700/80" style="background-color: rgba(16, 23, 19, 0.88);">
                        <div>
                            <div class="text-2xl font-extrabold font-mono tabular-nums" style="color: var(--rl27-hero-accent);">{{ $upcomingRuns->count() }}</div>
                            <div class="text-[11px] text-slate-300 mt-0.5">Sesi RunConnect</div>
                        </div>
                        <div class="border-l border-slate-700/80 pl-3">
                            <div class="text-2xl font-extrabold font-mono text-white tabular-nums">{{ $schedules->count() }}</div>
                            <div class="text-[11px] text-slate-300 mt-0.5">Agenda Rutin</div>
                        </div>
                        <div class="border-l border-slate-700/80 pl-3">
                            <div class="text-2xl font-extrabold font-mono text-white tabular-nums">{{ $captains->count() }}</div>
                            <div class="text-[11px] text-slate-300 mt-0.5">Pengurus</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Main 2-Column Editorial Content --}}
    <section class="py-10 md:py-14">
        <div class="rl27-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                {{-- Left / Main Content --}}
                <div class="lg:col-span-8 space-y-10">

                    {{-- 1. Live RunConnect Schedules --}}
                    <div id="runconnect-schedules" class="scroll-mt-24">
                        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5">
                            <div>
                                <div class="rl27-eyebrow mb-1">Run Connect Live Schedule</div>
                                <h2 class="text-xl sm:text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                                    Jadwal Lari Terdekat
                                </h2>
                                <p class="text-xs sm:text-sm text-rl-muted mt-1">
                                    Daftar langsung untuk ikut sesi lari komunitas, cek rute peta, dan koordinasi di grup chat Run Connect.
                                </p>
                            </div>
                            @if($canManage)
                                <a href="{{ route('runner.communities.edit', ['community' => $community->id, 'tab' => 'schedules']) }}"
                                   class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition shrink-0">
                                    + Buat Jadwal Baru
                                </a>
                            @endif
                        </div>

                        @if($upcomingRuns->isEmpty())
                            <div class="rounded-lg bg-rl-surface border border-rl-border p-7 text-center">
                                <p class="text-sm font-semibold text-rl-text">Belum ada sesi Run Connect terjadwal untuk minggu ini.</p>
                                <p class="text-xs text-rl-muted mt-1">
                                    Cek agenda rutin mingguan di bawah atau hubungi pengurus komunitas melalui grup WhatsApp.
                                </p>
                                @if($canManage)
                                    <a href="{{ route('runner.communities.edit', ['community' => $community->id, 'tab' => 'schedules']) }}"
                                       class="inline-flex mt-4 px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                        + Jadwalkan Sesi Harian / Mingguan
                                    </a>
                                @endif
                            </div>
                        @else
                            <div class="space-y-4">
                                @foreach($upcomingRuns as $run)
                                    @php
                                        $joinedList = $run->participants->where('status', 'joined');
                                        $joinedCount = $joinedList->count();
                                        $isJoined = $currentUserId && $joinedList->contains('user_id', $currentUserId);
                                        $isPending = $currentUserId && $run->participants->where('status', 'pending')->contains('user_id', $currentUserId);
                                        $isCreator = $currentUserId && (int) $run->creator_id === (int) $currentUserId;
                                        $isFull = $joinedCount >= $run->quota;
                                        $paceLabel = ($run->pace_min && $run->pace_max) ? ($run->pace_min . '–' . $run->pace_max . ' /km') : 'All Pace';
                                        $recurrenceBadge = match($run->recurrence_type) {
                                            'daily' => 'Rutin Harian',
                                            'weekly' => 'Rutin Mingguan',
                                            default => null,
                                        };
                                    @endphp
                                    <article class="rounded-lg bg-rl-surface border border-rl-border p-5 transition hover:border-rl-border-strong"
                                             data-thread-card="{{ $run->id }}">
                                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                                            <div class="flex items-start gap-4 min-w-0">
                                                {{-- Date Block --}}
                                                <div class="w-14 shrink-0 rounded-md bg-rl-surface-2 border border-rl-border py-2 text-center">
                                                    <div class="text-[10px] font-mono uppercase text-rl-accent font-bold">
                                                        {{ \Carbon\Carbon::parse($run->start_date)->translatedFormat('D') }}
                                                    </div>
                                                    <div class="text-xl font-extrabold font-mono text-rl-text leading-tight">
                                                        {{ \Carbon\Carbon::parse($run->start_date)->format('d') }}
                                                    </div>
                                                    <div class="text-[10px] font-mono uppercase text-rl-muted">
                                                        {{ \Carbon\Carbon::parse($run->start_date)->translatedFormat('M') }}
                                                    </div>
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                                                        <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono font-bold uppercase text-rl-text">
                                                            {{ $run->type }}
                                                        </span>
                                                        @if($recurrenceBadge)
                                                            <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono font-semibold text-rl-accent">
                                                                {{ $recurrenceBadge }}
                                                            </span>
                                                        @endif
                                                        @if($run->is_beginner_friendly)
                                                            <span class="px-2 py-0.5 rounded bg-rl-surface-2 text-[10px] font-semibold text-rl-secondary">Ramah Pemula</span>
                                                        @endif
                                                        @if($run->is_women_friendly)
                                                            <span class="px-2 py-0.5 rounded bg-rl-surface-2 text-[10px] font-semibold text-rl-secondary">Ramah Wanita</span>
                                                        @endif
                                                    </div>

                                                    <h3 class="text-base font-bold text-rl-text leading-snug">
                                                        {{ $run->title }}
                                                    </h3>

                                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-rl-secondary font-mono">
                                                        <span>{{ substr((string) $run->start_time, 0, 5) }} WIB</span>
                                                        <span>{{ rtrim(rtrim(number_format((float) $run->run_distance_km, 1), '0'), '.') }} km</span>
                                                        <span>Pace {{ $paceLabel }}</span>
                                                    </div>

                                                    <p class="mt-1.5 text-xs text-rl-muted">
                                                        Titik Kumpul: <span class="text-rl-secondary font-medium">{{ $run->start_location_name }}</span>
                                                    </p>

                                                    @if($run->description)
                                                        <p class="mt-2 text-xs text-rl-secondary leading-relaxed">{{ $run->description }}</p>
                                                    @endif
                                                </div>
                                            </div>

                                            {{-- Actions & Quota --}}
                                            <div class="sm:w-44 shrink-0 flex flex-col justify-between gap-2.5 sm:text-right border-t sm:border-t-0 pt-3 sm:pt-0 border-rl-border">
                                                <div>
                                                    <div class="text-xs font-mono font-bold text-rl-text">
                                                        <span data-joined-count="{{ $run->id }}">{{ $joinedCount }}</span> / {{ $run->quota }} Pelari
                                                    </div>
                                                    <div class="w-full h-1.5 bg-rl-surface-2 rounded-sm overflow-hidden mt-1.5">
                                                        <div class="h-full bg-rl-accent rounded-sm"
                                                             data-quota-bar="{{ $run->id }}"
                                                             style="width: {{ min(100, $run->quota > 0 ? round(($joinedCount / $run->quota) * 100) : 0) }}%;"></div>
                                                    </div>
                                                </div>

                                                <div class="flex sm:flex-col gap-2">
                                                    @auth
                                                        @if($isCreator)
                                                            <span class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-accent">
                                                                Host Sesi
                                                            </span>
                                                        @elseif($isJoined)
                                                            <button type="button"
                                                                    onclick="toggleRunJoin({{ $run->id }}, 'leave', this)"
                                                                    class="flex-1 py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-red-500 hover:text-red-500 transition cursor-pointer">
                                                                Terdaftar (Batal)
                                                            </button>
                                                        @elseif($isPending)
                                                            <span class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-muted">
                                                                Menunggu Approval
                                                            </span>
                                                        @elseif($isFull)
                                                            <span class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-muted">
                                                                Kuota Penuh
                                                            </span>
                                                        @else
                                                            <button type="button"
                                                                    onclick="toggleRunJoin({{ $run->id }}, 'join', this)"
                                                                    class="flex-1 py-2 px-3 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition cursor-pointer">
                                                                Gabung Sesi
                                                            </button>
                                                        @endif
                                                    @else
                                                        <a href="{{ route('login', ['redirect' => route('community.profile', $community->slug)]) }}"
                                                           class="flex-1 text-center py-2 px-3 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                                            Login untuk Gabung
                                                        </a>
                                                    @endauth

                                                    <a href="{{ route('run-connect.index', ['thread' => $run->id . '-' . \Illuminate\Support\Str::slug($run->title)]) }}"
                                                       class="flex-1 text-center py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                                                        Peta &amp; Chat
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- 2. Weekly Static Agenda --}}
                    @if($schedules->isNotEmpty())
                    <div id="weekly-agenda">
                        <div class="rl27-eyebrow mb-1">Agenda Mingguan</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Jadwal Rutin Komunitas
                        </h2>
                        <div class="rounded-lg bg-rl-surface border border-rl-border divide-y divide-rl-border overflow-hidden">
                            @foreach($schedules as $sched)
                                <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="flex items-center gap-4">
                                        <span class="w-24 shrink-0 text-xs font-mono font-bold uppercase text-rl-accent">
                                            {{ $sched['day'] ?: 'Rutin' }}
                                        </span>
                                        <div>
                                            <div class="text-sm font-bold text-rl-text">{{ $sched['type'] ?: 'Latihan Bersama' }}</div>
                                            @if($sched['loc'])
                                                <div class="text-xs text-rl-muted mt-0.5">{{ $sched['loc'] }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    @if($sched['time'])
                                        <span class="text-xs font-mono font-semibold text-rl-secondary shrink-0">
                                            {{ $sched['time'] }}
                                        </span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 3. About Community --}}
                    <div>
                        <div class="rl27-eyebrow mb-1">Profil Komunitas</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Tentang {{ $community->name }}
                        </h2>
                        <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 text-sm text-rl-secondary leading-relaxed whitespace-pre-line">
                            {{ $community->description ?: $community->name . ' adalah komunitas lari di ' . $cityName . ' yang terbuka bagi pelari pemula hingga berpengalaman untuk berlatih dan mengikuti event bersama.' }}
                        </div>
                    </div>

                    {{-- 4. Captains & Organizers --}}
                    @if($captains->isNotEmpty())
                    <div>
                        <div class="rl27-eyebrow mb-1">Pengurus &amp; Pacer</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Captain Komunitas
                        </h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                            @foreach($captains as $cap)
                                <div class="rounded-lg bg-rl-surface border border-rl-border overflow-hidden">
                                    <div class="aspect-[4/5] bg-rl-surface-2 overflow-hidden">
                                        <img src="{{ $cap['img'] }}"
                                             alt="{{ $cap['name'] }}"
                                             onerror="this.src='{{ asset('images/default-male.svg') }}'"
                                             class="w-full h-full object-cover object-top">
                                    </div>
                                    <div class="p-3.5">
                                        <div class="text-sm font-bold text-rl-text truncate">{{ $cap['name'] }}</div>
                                        <div class="text-xs text-rl-muted font-mono mt-0.5 truncate">{{ $cap['role'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- 5. FAQs --}}
                    @if($faqs->isNotEmpty())
                    <div>
                        <div class="rl27-eyebrow mb-1">Informasi Anggota Baru</div>
                        <h2 class="text-xl sm:text-2xl font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">
                            Pertanyaan Umum (FAQ)
                        </h2>
                        <div class="space-y-3">
                            @foreach($faqs as $faq)
                                <details class="rl-cd-faq rounded-lg bg-rl-surface border border-rl-border">
                                    <summary class="p-4 sm:p-5 flex items-center justify-between gap-4 text-sm font-bold text-rl-text">
                                        <span>{{ $faq['question'] }}</span>
                                        <span class="rl-cd-faq-icon text-lg font-mono text-rl-accent transition-transform shrink-0">+</span>
                                    </summary>
                                    <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-0 text-sm text-rl-secondary leading-relaxed border-t border-rl-border mt-1 pt-3">
                                        {{ $faq['answer'] }}
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>

                {{-- Right / Sticky Sidebar --}}
                <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                        <h3 class="text-sm font-bold uppercase tracking-wider font-mono text-rl-text border-b border-rl-border pb-3">
                            Info &amp; Kanal Resmi
                        </h3>

                        <dl class="space-y-3 text-xs">
                            <div class="flex justify-between gap-3">
                                <dt class="text-rl-muted">Kota</dt>
                                <dd class="font-semibold text-rl-text text-right">{{ $cityName }}</dd>
                            </div>
                            @if($community->home_base)
                                <div class="flex justify-between gap-3">
                                    <dt class="text-rl-muted">Home Base</dt>
                                    <dd class="font-semibold text-rl-text text-right">{{ $community->home_base }}</dd>
                                </div>
                            @endif
                            @if($community->pic_name)
                                <div class="flex justify-between gap-3">
                                    <dt class="text-rl-muted">PIC / Narahubung</dt>
                                    <dd class="font-semibold text-rl-text text-right">{{ $community->pic_name }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="pt-3 border-t border-rl-border space-y-2">
                            @if($community->wa_group_link)
                                <a href="{{ $community->wa_group_link }}" target="_blank" rel="noopener noreferrer"
                                   class="w-full inline-flex items-center justify-center py-2.5 px-4 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                    Gabung Grup WhatsApp
                                </a>
                            @endif
                            @if($community->instagram_link)
                                <a href="{{ $community->instagram_link }}" target="_blank" rel="noopener noreferrer"
                                   class="w-full inline-flex items-center justify-center py-2 px-4 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                    Instagram Komunitas
                                </a>
                            @endif
                            @if($community->tiktok_link)
                                <a href="{{ $community->tiktok_link }}" target="_blank" rel="noopener noreferrer"
                                   class="w-full inline-flex items-center justify-center py-2 px-4 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                    TikTok Komunitas
                                </a>
                            @endif
                            <button type="button" id="copy-comm-link-btn"
                                    onclick="copyCommunityUrl()"
                                    class="w-full inline-flex items-center justify-center py-2 px-4 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition cursor-pointer">
                                Salin Link Halaman
                            </button>
                        </div>
                    </div>

                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-3">
                        <div class="text-xs font-mono font-bold uppercase text-rl-accent">Layanan Komunitas</div>
                        <h3 class="text-sm font-bold text-rl-text">Ikut Lomba Bareng Komunitas?</h3>
                        <p class="text-xs text-rl-muted leading-relaxed">
                            Gunakan jalur pendaftaran kolektif untuk mendapatkan harga grup dan manajemen peserta satu pintu.
                        </p>
                        <a href="{{ route('community.register.index') }}"
                           class="w-full inline-flex items-center justify-center py-2 px-4 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition">
                            Daftar Kolektif Event
                        </a>
                    </div>
                </aside>

            </div>
        </div>
    </section>

    {{-- Related Communities --}}
    @if($otherCommunities->isNotEmpty())
    <section class="py-10 border-t border-rl-border bg-rl-surface">
        <div class="rl27-container">
            <div class="flex items-center justify-between gap-4 mb-6">
                <h2 class="text-lg sm:text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                    Komunitas Lari Lainnya
                </h2>
                <a href="{{ route('community.index') }}" class="text-xs font-bold text-rl-accent hover:underline">
                    Lihat Semua Komunitas
                </a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                @foreach($otherCommunities as $other)
                    <a href="{{ route('community.profile', $other->slug) }}"
                       class="rounded-lg bg-rl-bg border border-rl-border p-4 hover:border-rl-accent transition flex items-center gap-3.5">
                        @if($other->logo_url)
                            <img src="{{ $other->logo_url }}" alt="{{ $other->name }}" class="w-12 h-12 rounded-full object-cover border border-rl-border shrink-0">
                        @else
                            <div class="w-12 h-12 rounded-full bg-rl-surface border border-rl-border flex items-center justify-center text-xs font-extrabold text-rl-accent shrink-0">
                                {{ strtoupper(substr($other->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-rl-text truncate">{{ $other->name }}</div>
                            <div class="text-xs text-rl-muted truncate mt-0.5">
                                {{ $other->city->name ?? 'Indonesia' }}
                                @if($other->upcoming_run_threads_count > 0)
                                    &middot; {{ $other->upcoming_run_threads_count }} Sesi Aktif
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

</div>
@endsection

@push('scripts')
<script>
function copyCommunityUrl() {
    const btn = document.getElementById('copy-comm-link-btn');
    navigator.clipboard?.writeText(window.location.href).then(() => {
        if (btn) {
            const orig = btn.textContent;
            btn.textContent = 'Link Tersalin';
            setTimeout(() => { btn.textContent = orig; }, 2000);
        }
    });
}

async function toggleRunJoin(threadId, action, btn) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = action === 'join' ? 'Memproses...' : 'Membatalkan...';

    try {
        const res = await fetch(`/api/run-connect/threads/${threadId}/${action}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({})
        });
        const data = await res.json();
        if (!res.ok) {
            alert(data.message || 'Gagal memproses permintaan.');
            btn.disabled = false;
            btn.textContent = origText;
            return;
        }
        window.location.reload();
    } catch (e) {
        alert('Terjadi gangguan jaringan. Silakan coba lagi.');
        btn.disabled = false;
        btn.textContent = origText;
    }
}
</script>
@endpush
