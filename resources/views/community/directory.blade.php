@extends('layouts.pacerhub', [
    'skipHeavyAssets' => true,
    'skipLoader' => true,
    'supportsLightTheme' => true,
])

@php
    $seoTitle = 'Direktori Komunitas Lari Indonesia | Jadwal Lari & Run Connect | RuangLari';
    $seoDesc = 'Temukan komunitas lari aktif di seluruh Indonesia, lihat agenda lari harian & mingguan via Run Connect, atau daftarkan komunitas larimu dan miliki landing page resmi di RuangLari.';
@endphp

@section('title', $seoTitle)
@section('meta_title', $seoTitle)
@section('meta_description', $seoDesc)

@push('styles')
<style>
    .rl-comm-hero {
        position: relative;
        background-color: var(--rl27-ink, #101713);
        color: #fbfcf7;
        overflow: hidden;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .rl-comm-hero-media {
        position: absolute;
        inset: 0;
        background-image: url('https://images.unsplash.com/photo-1552674605-469455965637?auto=format&fit=crop&w=1800&q=80');
        background-size: cover;
        background-position: center 35%;
        opacity: 0.28;
    }
    .rl-comm-hero-scrim {
        position: absolute;
        inset: 0;
        background: linear-gradient(105deg, rgba(16, 23, 19, 0.96) 0%, rgba(16, 23, 19, 0.84) 55%, rgba(41, 77, 59, 0.62) 100%);
    }
    .rl-comm-card {
        background-color: var(--rl-surface);
        border: 1px solid var(--rl-border);
        border-radius: 8px;
        overflow: hidden;
        transition: border-color 0.2s ease, transform 0.2s ease;
    }
    .rl-comm-card:hover {
        border-color: var(--rl-border-strong);
        transform: translateY(-2px);
    }
    .rl-comm-cover {
        position: relative;
        height: 148px;
        background-color: #18221c;
        overflow: hidden;
    }
    .rl-comm-cover-fallback {
        background: linear-gradient(135deg, #101713 0%, #294d3b 100%);
    }
    .rl-comm-logo {
        width: 52px;
        height: 52px;
        border-radius: 9999px;
        border: 2px solid var(--rl-surface);
        background-color: var(--rl-surface-2);
        object-fit: cover;
    }
    @media (prefers-reduced-motion: reduce) {
        .rl-comm-card { transition: none; }
        .rl-comm-card:hover { transform: none; }
    }
</style>
@endpush

@section('content')
<div class="rl27-page pt-0 min-h-screen">

    {{-- Editorial Hero --}}
    <section class="rl-comm-hero rl-keep-dark py-12 md:py-16">
        <div class="rl-comm-hero-media" aria-hidden="true"></div>
        <div class="rl-comm-hero-scrim" aria-hidden="true"></div>
        <div class="rl27-container relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-end">
                <div class="lg:col-span-8">
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white leading-[1.08]" style="font-family: var(--rl27-display);">
                        Direktori Komunitas Lari &amp; Jadwal Lari Bersama Indonesia.
                    </h1>
                    <p class="mt-4 text-sm sm:text-base text-slate-200 max-w-2xl leading-relaxed">
                        Temukan grup lari di kotamu, ikuti jadwal latihan rutin harian maupun mingguan yang terhubung langsung ke Run Connect, atau daftarkan komunitasmu untuk memiliki halaman publik sendiri.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ auth()->check() ? route('runner.communities.create') : route('login', ['redirect' => route('runner.communities.create')]) }}"
                           class="inline-flex items-center justify-center px-5 py-2.5 rounded-md text-xs sm:text-sm font-bold transition"
                           style="background-color: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                            + Daftarkan Komunitas
                        </a>
                        @auth
                            <a href="{{ route('runner.communities.index') }}"
                               class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-semibold text-white border border-slate-600 hover:border-slate-400 transition">
                                Kelola Komunitas Saya
                            </a>
                        @endauth
                        <a href="{{ route('run-connect.index') }}"
                           class="inline-flex items-center justify-center px-4 py-2.5 rounded-md text-xs sm:text-sm font-semibold text-slate-200 hover:text-white border border-slate-700 hover:border-slate-500 transition">
                            Buka Peta Run Connect
                        </a>
                    </div>
                </div>

                {{-- Live Database Telemetry --}}
                <div class="lg:col-span-4">
                    <div class="grid grid-cols-3 gap-3 p-4 rounded-lg border border-slate-700/80" style="background-color: rgba(16, 23, 19, 0.88);">
                        <div>
                            <div class="text-2xl sm:text-3xl font-extrabold font-mono text-white tabular-nums">{{ number_format($totalCommunities) }}</div>
                            <div class="text-[11px] text-slate-300 mt-1">Komunitas</div>
                        </div>
                        <div class="border-l border-slate-700/80 pl-3">
                            <div class="text-2xl sm:text-3xl font-extrabold font-mono text-white tabular-nums">{{ number_format($totalCities) }}</div>
                            <div class="text-[11px] text-slate-300 mt-1">Kota Aktif</div>
                        </div>
                        <div class="border-l border-slate-700/80 pl-3">
                            <div class="text-2xl sm:text-3xl font-extrabold font-mono tabular-nums" style="color: var(--rl27-hero-accent);">{{ number_format($totalActiveRuns) }}</div>
                            <div class="text-[11px] text-slate-300 mt-1">Sesi RunConnect</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Filter Bar --}}
    <section class="border-b border-rl-border bg-rl-surface py-4">
        <div class="rl27-container">
            <form method="GET" action="{{ route('community.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="lg:col-span-4">
                    <label for="comm-search" class="block text-xs font-semibold text-rl-secondary mb-1.5">Cari Komunitas</label>
                    <input id="comm-search" type="text" name="search" value="{{ $search }}"
                           placeholder="Nama komunitas, kota, atau titik kumpul..."
                           class="w-full h-10 px-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                </div>

                <div class="lg:col-span-3">
                    <label for="comm-city" class="block text-xs font-semibold text-rl-secondary mb-1.5">Kota</label>
                    <select id="comm-city" name="city_id"
                            class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                        <option value="">Semua Kota</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}" {{ (string) $cityId === (string) $city->id ? 'selected' : '' }}>
                                {{ $city->name }} ({{ $city->communities_count }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="comm-sort" class="block text-xs font-semibold text-rl-secondary mb-1.5">Urutkan</label>
                    <select id="comm-sort" name="sort"
                            class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text focus:outline-none focus:border-rl-accent">
                        <option value="active" {{ $sort === 'active' ? 'selected' : '' }}>Paling Aktif</option>
                        <option value="schedules" {{ $sort === 'schedules' ? 'selected' : '' }}>Jadwal Terbanyak</option>
                        <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="az" {{ $sort === 'az' ? 'selected' : '' }}>Nama A–Z</option>
                    </select>
                </div>

                <div class="lg:col-span-3 flex items-center gap-2">
                    <label class="inline-flex items-center gap-2 h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary cursor-pointer shrink-0">
                        <input type="checkbox" name="has_schedule" value="1" {{ $hasSchedule ? 'checked' : '' }} class="rounded">
                        <span>Ada Sesi Aktif</span>
                    </label>
                    <button type="submit"
                            class="flex-1 h-10 px-4 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs uppercase tracking-wider hover:opacity-90 transition cursor-pointer">
                        Terapkan
                    </button>
                    @if($search !== '' || $cityId || $hasSchedule || $sort !== 'active')
                        <a href="{{ route('community.index') }}"
                           class="h-10 px-3 inline-flex items-center justify-center rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </section>

    {{-- Community Grid --}}
    <section class="py-10 md:py-14">
        <div class="rl27-container">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-7">
                <div>
                    <div class="rl27-eyebrow mb-1.5">Direktori Komunitas</div>
                    <h2 class="text-xl sm:text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                        Daftar Komunitas Lari
                    </h2>
                </div>
                <div class="text-xs font-mono text-rl-muted">
                    Menampilkan {{ $communities->firstItem() ?? 0 }}–{{ $communities->lastItem() ?? 0 }} dari {{ $communities->total() }} komunitas
                </div>
            </div>

            @if($communities->isEmpty())
                <div class="rounded-lg bg-rl-surface border border-rl-border p-10 text-center max-w-xl mx-auto">
                    <h3 class="text-lg font-bold text-rl-text mb-2">Belum ada komunitas yang cocok</h3>
                    <p class="text-sm text-rl-muted mb-5">
                        Coba ubah kata kunci atau filter kota, atau daftarkan komunitas larimu agar muncul di direktori RuangLari.
                    </p>
                    <div class="flex flex-wrap justify-center gap-3">
                        <a href="{{ route('community.index') }}" class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition">
                            Reset Filter
                        </a>
                        <a href="{{ auth()->check() ? route('runner.communities.create') : route('login', ['redirect' => route('runner.communities.create')]) }}"
                           class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                            + Daftarkan Komunitas
                        </a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($communities as $community)
                        @php
                            $nextRun = $community->upcomingRunThreads->first();
                            $weeklyCount = count($community->schedules ?? []);
                        @endphp
                        <article class="rl-comm-card flex flex-col">
                            {{-- Cover + Logo --}}
                            <div class="rl-comm-cover {{ $community->hero_image_url ? '' : 'rl-comm-cover-fallback' }}">
                                @if($community->hero_image_url)
                                    <img src="{{ $community->hero_image_url }}"
                                         alt="Cover {{ $community->name }}"
                                         loading="lazy"
                                         class="w-full h-full object-cover opacity-85">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                                @endif
                                <div class="absolute top-3 left-3 flex items-center gap-1.5">
                                    @if($community->city)
                                        <span class="px-2 py-0.5 rounded text-[11px] font-mono font-semibold bg-slate-950/85 text-white">
                                            {{ $community->city->name }}
                                        </span>
                                    @endif
                                    @if($community->is_verified)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider"
                                              style="background-color: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                                            Verified
                                        </span>
                                    @endif
                                </div>
                                @if($community->upcoming_run_threads_count > 0)
                                    <span class="absolute top-3 right-3 px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-950/90 text-white">
                                        {{ $community->upcoming_run_threads_count }} Sesi Aktif
                                    </span>
                                @endif
                            </div>

                            <div class="p-5 flex-1 flex flex-col">
                                <div class="flex items-start gap-3 -mt-10 mb-3 relative z-10">
                                    @if($community->logo_url)
                                        <img src="{{ $community->logo_url }}"
                                             alt="Logo {{ $community->name }}"
                                             class="rl-comm-logo shrink-0">
                                    @else
                                        <div class="rl-comm-logo shrink-0 flex items-center justify-center font-extrabold text-sm text-rl-accent" style="font-family: var(--rl27-display);">
                                            {{ strtoupper(substr($community->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div class="pt-6 min-w-0">
                                        <h3 class="text-base font-bold text-rl-text leading-snug truncate" style="font-family: var(--rl27-display);">
                                            <a href="{{ route('community.profile', $community->slug) }}" class="hover:text-rl-accent transition-colors">
                                                {{ $community->name }}
                                            </a>
                                        </h3>
                                        @if($community->home_base)
                                            <p class="text-xs text-rl-muted truncate mt-0.5">{{ $community->home_base }}</p>
                                        @endif
                                    </div>
                                </div>

                                <p class="text-xs sm:text-sm text-rl-secondary leading-relaxed line-clamp-2 mb-4">
                                    {{ $community->tagline ?: \Illuminate\Support\Str::limit(strip_tags((string) $community->description), 120) ?: 'Komunitas lari aktif di RuangLari.' }}
                                </p>

                                {{-- Next RunConnect Schedule Preview --}}
                                @if($nextRun)
                                    <div class="mb-4 p-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs">
                                        <div class="flex items-center justify-between gap-2 text-[10px] font-mono uppercase text-rl-accent font-bold">
                                            <span>Jadwal Terdekat</span>
                                            <span>{{ \Carbon\Carbon::parse($nextRun->start_date)->translatedFormat('D, d M') }} &middot; {{ substr((string) $nextRun->start_time, 0, 5) }}</span>
                                        </div>
                                        <div class="font-semibold text-rl-text mt-1 truncate">{{ $nextRun->title }}</div>
                                        <div class="text-[11px] text-rl-muted mt-0.5 flex items-center justify-between gap-2">
                                            <span class="truncate">{{ $nextRun->start_location_name }}</span>
                                            <span class="font-mono shrink-0">{{ rtrim(rtrim(number_format((float) $nextRun->run_distance_km, 1), '0'), '.') }}K</span>
                                        </div>
                                    </div>
                                @elseif($weeklyCount > 0)
                                    <div class="mb-4 p-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs">
                                        <div class="text-[10px] font-mono uppercase text-rl-muted font-bold">Agenda Rutin</div>
                                        <div class="font-semibold text-rl-text mt-0.5">{{ $weeklyCount }} jadwal lari mingguan terdaftar</div>
                                    </div>
                                @endif

                                <div class="mt-auto pt-3 border-t border-rl-border flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-3 text-xs text-rl-muted font-mono">
                                        <span>{{ $community->upcoming_run_threads_count }} RunConnect</span>
                                        @if($community->wa_group_link)
                                            <a href="{{ $community->wa_group_link }}" target="_blank" rel="noopener noreferrer" class="text-rl-secondary hover:text-rl-accent transition-colors">WA Group</a>
                                        @endif
                                    </div>
                                    <a href="{{ route('community.profile', $community->slug) }}"
                                       class="px-3.5 py-1.5 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition shrink-0">
                                        Lihat Halaman
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($communities->hasPages())
                    <div class="mt-8">
                        {{ $communities->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>

    {{-- Live Upcoming Community Runs from RunConnect --}}
    @if($upcomingCommunityRuns->isNotEmpty())
    <section class="py-10 md:py-14 border-t border-rl-border bg-rl-surface">
        <div class="rl27-container">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-7">
                <div>
                    <div class="rl27-eyebrow mb-1.5">Terintegrasi Run Connect</div>
                    <h2 class="text-xl sm:text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                        Jadwal Lari Komunitas Terdekat
                    </h2>
                    <p class="text-xs sm:text-sm text-rl-muted mt-1">
                        Sesi lari harian &amp; mingguan resmi yang dibuat langsung oleh pengurus komunitas.
                    </p>
                </div>
                <a href="{{ route('run-connect.index') }}"
                   class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-bold text-rl-text hover:border-rl-accent transition shrink-0">
                    Lihat Semua di Run Connect
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($upcomingCommunityRuns as $run)
                    @php
                        $joinedCount = $run->participants->where('status', 'joined')->count();
                    @endphp
                    <div class="rounded-lg bg-rl-bg border border-rl-border p-5 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <a href="{{ route('community.profile', $run->community->slug) }}"
                                   class="text-xs font-bold text-rl-accent hover:underline truncate">
                                    {{ $run->community->name }}
                                </a>
                                <span class="px-2 py-0.5 rounded bg-rl-surface border border-rl-border text-[10px] font-mono text-rl-secondary uppercase shrink-0">
                                    {{ $run->type }}
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-rl-text leading-snug mb-1.5">{{ $run->title }}</h3>
                            <p class="text-xs text-rl-muted truncate mb-3">{{ $run->start_location_name }}</p>

                            <div class="grid grid-cols-3 gap-2 p-2.5 rounded-md bg-rl-surface border border-rl-border text-center">
                                <div>
                                    <div class="text-[10px] font-mono uppercase text-rl-muted">Jadwal</div>
                                    <div class="text-xs font-bold text-rl-text mt-0.5">{{ \Carbon\Carbon::parse($run->start_date)->translatedFormat('d M') }} {{ substr((string) $run->start_time, 0, 5) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-mono uppercase text-rl-muted">Jarak</div>
                                    <div class="text-xs font-bold font-mono text-rl-text mt-0.5">{{ rtrim(rtrim(number_format((float) $run->run_distance_km, 1), '0'), '.') }} km</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-mono uppercase text-rl-muted">Kuota</div>
                                    <div class="text-xs font-bold font-mono text-rl-text mt-0.5">{{ $joinedCount }}/{{ $run->quota }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('community.profile', $run->community->slug) }}#runconnect-schedules"
                               class="flex-1 text-center py-2 px-3 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                Detail &amp; Gabung
                            </a>
                            <a href="{{ route('run-connect.index', ['thread' => $run->id . '-' . \Illuminate\Support\Str::slug($run->title)]) }}"
                               class="py-2 px-3 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                                Peta
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Collective Event Registration & Community Owner CTA --}}
    <section class="py-12 border-t border-rl-border">
        <div class="rl27-container">
            <div class="rounded-lg bg-rl-surface border border-rl-border p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-2xl">
                    <div class="rl27-eyebrow mb-2">Untuk Pengurus &amp; Kapten Komunitas</div>
                    <h2 class="text-xl sm:text-2xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                        Kelola Landing Page Komunitas &amp; Registrasi Kolektif Race.
                    </h2>
                    <p class="text-sm text-rl-secondary mt-2 leading-relaxed">
                        Setiap komunitas terdaftar mendapatkan URL khusus <code class="text-xs font-mono text-rl-accent">/komunitas/nama-komunitas</code>, manajemen jadwal lari harian/mingguan yang langsung terbit di Run Connect, serta akses pendaftaran kolektif event lari.
                    </p>
                </div>
                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="{{ auth()->check() ? route('runner.communities.create') : route('login', ['redirect' => route('runner.communities.create')]) }}"
                       class="px-5 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg text-xs sm:text-sm font-bold hover:opacity-90 transition">
                        + Daftarkan Komunitas
                    </a>
                    <a href="{{ route('community.register.index') }}"
                       class="px-5 py-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs sm:text-sm font-semibold text-rl-text hover:border-rl-accent transition">
                        Daftar Kolektif Event
                    </a>
                </div>
            </div>
        </div>
    </section>

</div>
@endsection
