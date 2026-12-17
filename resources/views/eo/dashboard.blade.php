@extends('layouts.pacerhub')

@php
    $withSidebar = true;
@endphp

@section('title', 'EO Dashboard')

@section('content')
<div id="eo-dashboard-app" class="min-h-screen pt-0 pb-10 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">

    <!-- Header -->
    <header class="pb-6 border-b border-rl-border mb-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="text-2xl sm:text-3xl font-bold text-rl-text font-heading">
                        {{ auth()->user()->name }}
                    </h1>
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-rl-surface-2 text-rl-text border border-rl-border">
                        Official EO
                    </span>
                    @if(!empty($tierBadgeText))
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-rl-surface-2 text-rl-secondary border border-rl-border">
                        {{ $tierBadgeText }}
                    </span>
                    @endif
                </div>
                <p class="text-sm text-rl-secondary mt-1.5">
                    Event Operations Center — kelola event, peserta, dan pendapatan penyelenggara.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('eo.events.index') }}" class="px-4 py-2.5 rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-rl-text font-semibold text-xs transition-colors">
                    Master Events
                </a>
                <a href="{{ route('eo.events.create') }}" class="px-4 py-2.5 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-xs transition-colors">
                    + Buat Event Baru
                </a>
            </div>
        </div>
    </header>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">

        <!-- Wallet Card -->
        <div class="bg-rl-surface border border-rl-border rounded-lg p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-rl-muted">Saldo Wallet</span>
                <span class="text-xs font-mono text-rl-muted">IDR</span>
            </div>
            <div class="text-2xl font-bold font-mono tabular-nums text-rl-text">
                Rp {{ number_format($walletBalance, 0, ',', '.') }}
            </div>
            <div class="mt-1.5 text-xs text-rl-secondary">Siap ditarik</div>
        </div>

        <!-- Total Revenue -->
        <div class="bg-rl-surface border border-rl-border rounded-lg p-5">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-rl-muted">Total Pendapatan</span>
                <span class="text-xs font-mono text-rl-muted">Lunas</span>
            </div>
            <div class="text-2xl font-bold font-mono tabular-nums text-rl-text">
                Rp {{ number_format($totalEarnings, 0, ',', '.') }}
            </div>
            <div class="mt-1.5 text-xs text-rl-secondary">Dari penjualan tiket lunas</div>
        </div>

        <!-- My Events -->
        <a href="{{ route('eo.events.index') }}" class="block bg-rl-surface border border-rl-border hover:border-rl-border-strong rounded-lg p-5 transition-colors group">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-rl-muted">Total Event</span>
                <span class="text-xs font-medium text-rl-secondary group-hover:text-rl-text transition-colors">Buka &rarr;</span>
            </div>
            <div class="text-2xl font-bold font-mono tabular-nums text-rl-text">
                {{ number_format($totalEvents) }}
            </div>
            <div class="mt-1.5 text-xs text-rl-secondary">Event diselenggarakan</div>
        </a>

        <!-- Participants -->
        <a href="{{ route('eo.events.index') }}" class="block bg-rl-surface border border-rl-border hover:border-rl-border-strong rounded-lg p-5 transition-colors group">
            <div class="flex items-center justify-between gap-2 mb-3">
                <span class="text-xs font-medium text-rl-muted">Total Peserta</span>
                <span class="text-xs font-medium text-rl-secondary group-hover:text-rl-text transition-colors">Buka &rarr;</span>
            </div>
            <div class="text-2xl font-bold font-mono tabular-nums text-rl-text">
                {{ number_format($totalParticipants) }}
            </div>
            <div class="mt-1.5 text-xs text-rl-secondary">Peserta lunas</div>
        </a>
    </div>

    <!-- Main Section: Event yang Dikelola & Sidebar -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- List Event yang Dikelola -->
        @if($upcomingEvents->isNotEmpty())
        <div class="lg:col-span-2 bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-3 border-b border-rl-border">
                <div>
                    <h2 class="text-base font-bold text-rl-text font-heading">Event yang Dikelola</h2>
                    <p class="text-xs text-rl-secondary mt-0.5">Daftar event aktif dan terkini dalam operasional Anda</p>
                </div>
                <a href="{{ route('eo.events.index') }}" class="text-xs font-semibold text-rl-text hover:opacity-80 transition-opacity self-start sm:self-auto">
                    Lihat Semua ({{ $totalEvents }}) &rarr;
                </a>
            </div>

            <div class="space-y-3">
                @foreach($upcomingEvents as $ev)
                <div class="p-4 rounded-lg bg-rl-surface-2 border border-rl-border hover:border-rl-border-strong transition-colors flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                            <a href="{{ route('eo.events.show', $ev->id) }}" class="text-sm font-bold text-rl-text hover:underline truncate max-w-sm sm:max-w-md">
                                {{ $ev->name }}
                            </a>
                            @php
                                $statusBadge = match($ev->status) {
                                    'published' => 'bg-rl-accent text-rl-accent-fg',
                                    'cancelled' => 'bg-red-950 text-red-200 border border-red-800',
                                    default => 'bg-rl-surface text-rl-secondary border border-rl-border',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold capitalize {{ $statusBadge }}">
                                {{ $ev->status }}
                            </span>
                        </div>

                        <div class="flex items-center gap-x-4 gap-y-1 text-xs text-rl-secondary flex-wrap">
                            <span>
                                {{ $ev->start_at ? \Carbon\Carbon::parse($ev->start_at)->translatedFormat('d M Y') : 'Jadwal belum ditentukan' }}
                            </span>

                            @if($ev->location_name)
                            <span class="truncate max-w-[200px] text-rl-muted">
                                {{ $ev->location_name }}
                            </span>
                            @endif

                            <span>
                                <span class="font-mono tabular-nums text-rl-text font-semibold">{{ number_format($ev->participants_count) }}</span> peserta
                            </span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-2 self-start xl:self-center shrink-0">
                        <a href="{{ $ev->public_url }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-md bg-rl-surface hover:bg-rl-surface-hover text-xs font-semibold text-rl-text transition-colors border border-rl-border" title="Buka Halaman Publik Event">
                            Halaman Publik
                        </a>

                        <a href="{{ route('eo.events.participants', $ev->id) }}" class="px-3 py-1.5 rounded-md bg-rl-surface hover:bg-rl-surface-hover text-xs font-semibold text-rl-text transition-colors border border-rl-border">
                            Peserta
                        </a>

                        <a href="{{ route('eo.events.edit', $ev->id) }}" class="px-3 py-1.5 rounded-md bg-rl-surface hover:bg-rl-surface-hover text-xs font-semibold text-rl-text transition-colors border border-rl-border">
                            Edit
                        </a>

                        <a href="{{ route('eo.events.show', $ev->id) }}" class="px-3.5 py-1.5 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-xs font-bold text-rl-accent-fg transition-colors">
                            Kelola
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @else
        <div class="lg:col-span-2 bg-rl-surface border border-rl-border rounded-lg p-6">
            <h2 class="text-base font-bold text-rl-text font-heading mb-4">Event yang Dikelola</h2>
            <div class="h-56 flex items-center justify-center border border-dashed border-rl-border rounded-lg bg-rl-surface-2 p-6">
                <div class="text-center">
                    <p class="text-rl-secondary text-sm font-medium">Belum ada event yang dikelola</p>
                    <a href="{{ route('eo.events.create') }}" class="mt-3 inline-block px-4 py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg text-xs font-bold transition-colors">
                        + Buat Event Sekarang
                    </a>
                </div>
            </div>
        </div>
        @endif

        <!-- Quick Actions Sidebar -->
        <div class="space-y-5">
            <div class="bg-rl-surface border border-rl-border rounded-lg p-5">
                <h3 class="text-rl-text font-bold text-sm font-heading mb-1.5">Operasional Event</h3>
                <p class="text-rl-secondary text-xs mb-4 leading-relaxed">
                    Kelola registrasi peserta, check-in, dan race results secara terpusat.
                </p>
                <a href="{{ route('eo.events.index') }}" class="block w-full py-2.5 bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-center rounded-md transition-colors text-xs">
                    Kelola Semua Event
                </a>
            </div>

            <div class="bg-rl-surface border border-rl-border rounded-lg p-5">
                <h3 class="text-xs font-semibold text-rl-muted mb-3 border-b border-rl-border pb-2">Akses Cepat</h3>
                <div class="space-y-2">
                    <a href="{{ route('eo.events.create') }}" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border transition-colors text-xs font-medium text-rl-text">
                        <span>Buat Event Baru</span>
                        <span class="text-rl-muted">+</span>
                    </a>
                    <a href="{{ route('eo.events.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border transition-colors text-xs font-medium text-rl-text">
                        <span>Daftar Event &amp; Peserta</span>
                        <span class="text-rl-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('eo.email-campaigns.index') }}" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border transition-colors text-xs font-medium text-rl-text">
                        <span>Email Campaigns</span>
                        <span class="text-rl-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('profile.show') }}" class="flex items-center justify-between px-3 py-2.5 rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border transition-colors text-xs font-medium text-rl-text">
                        <span>Profil Penyelenggara</span>
                        <span class="text-rl-muted">&rarr;</span>
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
