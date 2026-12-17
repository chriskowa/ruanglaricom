@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', 'Kelola Komunitas Saya — RuangLari')

@section('content')
<div class="min-h-screen pt-0 pb-16 px-4 sm:px-6 lg:px-8 bg-rl-bg text-rl-text">
    <div class="max-w-6xl mx-auto pt-4 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-rl-border pb-5">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text tracking-tight font-display">
                    Komunitas Lari Saya
                </h1>
                <p class="text-sm text-rl-muted mt-1">
                    Daftarkan komunitasmu, atur landing page publik, dan buat jadwal lari harian atau mingguan yang langsung terbit di Run Connect.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('community.index') }}"
                   class="px-4 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                    Lihat Direktori
                </a>
                <a href="{{ route('runner.communities.create') }}"
                   class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                    + Daftarkan Komunitas
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-md bg-rl-surface border border-rl-accent text-sm text-rl-text flex items-center justify-between gap-3">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($communities->isEmpty())
            {{-- Clean Empty State --}}
            <div class="rounded-lg bg-rl-surface border border-rl-border p-8 sm:p-10 text-center max-w-2xl mx-auto">
                <h2 class="text-lg sm:text-xl font-bold text-rl-text font-display">
                    Belum Ada Komunitas Terdaftar
                </h2>
                <p class="text-sm text-rl-muted mt-2 leading-relaxed max-w-lg mx-auto">
                    Punya grup lari bersama teman sekantor, kampus, atau komunitas kota? Daftarkan sekarang agar komunitasmu tampil di direktori <code class="font-mono text-xs text-rl-accent">/komunitas</code>, memiliki landing page sendiri, dan bisa menjadwalkan sesi lari rutin langsung via Run Connect.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-6 text-left">
                    <div class="p-4 rounded-md bg-rl-surface-2 border border-rl-border">
                        <div class="text-xs font-mono font-bold text-rl-accent uppercase">01 / Landing Page</div>
                        <div class="text-sm font-bold text-rl-text mt-1">Halaman Resmi</div>
                        <p class="text-xs text-rl-muted mt-1">URL khusus komunitas lengkap dengan profil, kapten, FAQ, dan link WA/IG.</p>
                    </div>
                    <div class="p-4 rounded-md bg-rl-surface-2 border border-rl-border">
                        <div class="text-xs font-mono font-bold text-rl-accent uppercase">02 / Run Connect</div>
                        <div class="text-sm font-bold text-rl-text mt-1">Jadwal Harian/Mingguan</div>
                        <p class="text-xs text-rl-muted mt-1">Buat jadwal rutin dengan peta titik kumpul, kuota peserta, dan chat sesi.</p>
                    </div>
                    <div class="p-4 rounded-md bg-rl-surface-2 border border-rl-border">
                        <div class="text-xs font-mono font-bold text-rl-accent uppercase">03 / Direktori</div>
                        <div class="text-sm font-bold text-rl-text mt-1">Mudah Ditemukan</div>
                        <p class="text-xs text-rl-muted mt-1">Pelari di kotamu bisa langsung menemukan dan gabung sesi larimu.</p>
                    </div>
                </div>

                <div class="mt-7">
                    <a href="{{ route('runner.communities.create') }}"
                       class="inline-flex items-center justify-center px-6 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg text-sm font-bold hover:opacity-90 transition">
                        + Daftarkan Komunitas Sekarang
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($communities as $community)
                    <article class="rounded-lg bg-rl-surface border border-rl-border overflow-hidden flex flex-col">
                        <div class="p-5 flex items-start gap-4 border-b border-rl-border">
                            @if($community->logo_url)
                                <img src="{{ $community->logo_url }}" alt="{{ $community->name }}" class="w-14 h-14 rounded-full object-cover border border-rl-border shrink-0">
                            @else
                                <div class="w-14 h-14 rounded-full bg-rl-surface-2 border border-rl-border flex items-center justify-center text-sm font-extrabold text-rl-accent shrink-0">
                                    {{ strtoupper(substr($community->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h2 class="text-lg font-bold text-rl-text truncate font-display">{{ $community->name }}</h2>
                                    @if($community->is_verified)
                                        <span class="px-2 py-0.5 rounded bg-rl-accent text-rl-accent-fg text-[10px] font-bold uppercase">Verified</span>
                                    @endif
                                </div>
                                <div class="text-xs text-rl-muted font-mono mt-0.5 truncate">
                                    /komunitas/{{ $community->slug }}
                                    @if($community->city)
                                        &middot; {{ $community->city->name }}
                                    @endif
                                </div>
                                @if($community->tagline)
                                    <p class="text-xs text-rl-secondary mt-2 line-clamp-2">{{ $community->tagline }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-3 divide-x divide-rl-border bg-rl-surface-2 text-center py-3">
                            <div>
                                <div class="text-lg font-extrabold font-mono text-rl-accent">{{ $community->upcoming_run_threads_count }}</div>
                                <div class="text-[11px] text-rl-muted">Sesi Aktif</div>
                            </div>
                            <div>
                                <div class="text-lg font-extrabold font-mono text-rl-text">{{ count($community->schedules ?? []) }}</div>
                                <div class="text-[11px] text-rl-muted">Agenda Rutin</div>
                            </div>
                            <div>
                                <div class="text-lg font-extrabold font-mono text-rl-text">{{ $community->run_threads_count }}</div>
                                <div class="text-[11px] text-rl-muted">Total Sesi</div>
                            </div>
                        </div>

                        <div class="p-4 flex flex-wrap items-center gap-2 mt-auto">
                            <a href="{{ route('runner.communities.edit', ['community' => $community->id, 'tab' => 'schedules']) }}"
                               class="flex-1 text-center py-2 px-3 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                Kelola Jadwal RunConnect
                            </a>
                            <a href="{{ route('runner.communities.edit', ['community' => $community->id, 'tab' => 'profile']) }}"
                               class="py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                Edit Landing Page
                            </a>
                            <a href="{{ route('community.profile', $community->slug) }}"
                               target="_blank"
                               class="py-2 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                                Lihat Publik
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

    </div>
</div>
@endsection
