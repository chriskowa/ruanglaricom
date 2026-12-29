@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Integrasi Layanan & Akun - RuangLari')

@push('styles')
<style>
    .rl-int-page {
        background-color: var(--rl-bg);
        color: var(--rl-text);
        font-family: var(--rl-font-body, 'Inter', sans-serif);
    }

    .rl-int-heading {
        font-family: var(--rl-font-heading, 'Inter Tight', 'Sora', sans-serif);
        letter-spacing: -0.025em;
        color: var(--rl-text);
    }

    .rl-int-muted {
        color: var(--rl-muted);
    }

    .rl-int-secondary {
        color: var(--rl-text-secondary);
    }

    .rl-int-divider {
        border-color: var(--rl-border);
    }

    .rl-int-card {
        background-color: var(--rl-surface);
        border: 1px solid var(--rl-border);
        border-radius: 0.5rem;
    }

    .rl-int-inset {
        background-color: var(--rl-surface-2);
        border: 1px solid var(--rl-border);
        border-radius: 0.375rem;
    }

    .rl-int-tile {
        background-color: var(--rl-surface);
        border: 1px solid var(--rl-border);
        border-radius: 0.5rem;
        transition: border-color 150ms ease, background-color 150ms ease;
    }

    .rl-int-tile:hover {
        border-color: var(--rl-border-strong);
        background-color: var(--rl-surface-hover);
    }

    .rl-int-btn-primary {
        background-color: var(--rl-accent);
        color: var(--rl-accent-fg);
        border-radius: 0.375rem;
        transition: background-color 150ms ease;
    }

    .rl-int-btn-primary:hover {
        background-color: var(--rl-accent-hover);
    }

    .rl-int-btn-secondary {
        background-color: var(--rl-surface-2);
        color: var(--rl-text);
        border: 1px solid var(--rl-border-strong);
        border-radius: 0.375rem;
        transition: background-color 150ms ease, border-color 150ms ease;
    }

    .rl-int-btn-secondary:hover {
        background-color: var(--rl-surface-hover);
    }

    .rl-int-btn-danger {
        background-color: var(--rl-surface-2);
        color: #f87171;
        border: 1px solid var(--rl-border-strong);
        border-radius: 0.375rem;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    .rl-int-btn-danger:hover {
        background-color: #7f1d1d;
        border-color: #dc2626;
        color: #ffffff;
    }

    [data-rl-mode="light"] .rl-int-btn-danger {
        color: #b91c1c;
    }

    [data-rl-mode="light"] .rl-int-btn-danger:hover {
        background-color: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    .rl-int-btn-strava {
        background-color: #fc4c02;
        color: #ffffff;
        border-radius: 0.375rem;
        transition: background-color 150ms ease;
    }

    .rl-int-btn-strava:hover {
        background-color: #e04300;
    }

    .rl-int-badge-active {
        background-color: var(--rl-accent);
        color: var(--rl-accent-fg);
        border-radius: 0.25rem;
    }

    .rl-int-badge-idle {
        background-color: var(--rl-surface-2);
        color: var(--rl-text-secondary);
        border: 1px solid var(--rl-border);
        border-radius: 0.25rem;
    }

    .rl-int-badge-warn {
        background-color: #451a03;
        color: #fde68a;
        border: 1px solid #92400e;
        border-radius: 0.25rem;
    }

    [data-rl-mode="light"] .rl-int-badge-warn {
        background-color: #fef3c7;
        color: #92400e;
        border: 1px solid #f59e0b;
    }

    .rl-int-alert-ok {
        background-color: var(--rl-surface);
        border: 1px solid var(--rl-accent);
        color: var(--rl-text);
        border-radius: 0.375rem;
    }

    .rl-int-alert-error {
        background-color: #450a0a;
        border: 1px solid #b91c1c;
        color: #fecaca;
        border-radius: 0.375rem;
    }

    [data-rl-mode="light"] .rl-int-alert-error {
        background-color: #fee2e2;
        border: 1px solid #dc2626;
        color: #7f1d1d;
    }

    .rl-int-alert-info {
        background-color: var(--rl-surface);
        border: 1px solid var(--rl-border-strong);
        color: var(--rl-text);
        border-radius: 0.375rem;
    }

    .rl-int-mark-strava {
        background-color: #fc4c02;
        color: #ffffff;
    }

    .rl-int-mark-garmin {
        background-color: #0284c7;
        color: #ffffff;
    }

    .rl-int-mark-email {
        background-color: var(--rl-surface-2);
        color: var(--rl-text);
        border: 1px solid var(--rl-border-strong);
    }

    .rl-int-mark-wa {
        background-color: #16a34a;
        color: #ffffff;
    }

    .rl-int-text-ok {
        color: var(--rl-accent);
    }

    [data-rl-mode="light"] .rl-int-text-ok {
        color: #166534;
    }

    .rl-int-text-warn {
        color: #fbbf24;
    }

    [data-rl-mode="light"] .rl-int-text-warn {
        color: #92400e;
    }

    .rl-int-link-strava {
        color: #fb923c;
    }

    [data-rl-mode="light"] .rl-int-link-strava {
        color: #c2410c;
    }

    .rl-int-mono {
        font-family: var(--rl-mono, 'JetBrains Mono', monospace);
        font-variant-numeric: tabular-nums;
    }

    .rl-int-page a:focus-visible,
    .rl-int-page button:focus-visible {
        outline: 2px solid var(--rl-accent);
        outline-offset: 2px;
    }
</style>
@endpush

@section('content')
<main class="rl-int-page min-h-screen pt-0 pb-16 px-4 sm:px-6 lg:px-8">
    <div class="max-w-5xl mx-auto space-y-6">

        <header class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 pb-5 border-b rl-int-divider">
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs rl-int-muted mb-2">
                    <a href="{{ route('runner.dashboard') }}" class="hover:underline">Dashboard</a>
                    <span aria-hidden="true">/</span>
                    <span class="rl-int-secondary font-medium">Integrasi</span>
                </nav>
                <h1 class="rl-int-heading text-2xl font-bold">
                    Integrasi Akun &amp; Layanan
                </h1>
                <p class="text-sm rl-int-secondary mt-1 max-w-2xl">
                    Kelola koneksi Strava, Garmin Connect, email utama, dan pengingat WhatsApp dalam satu tempat.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($stravaData['is_connected'])
                    <form action="{{ route('runner.strava.sync') }}" method="POST" onsubmit="this.querySelector('button').disabled = true;">
                        @csrf
                        <button type="submit" class="rl-int-btn-primary px-3.5 py-2 text-xs font-semibold cursor-pointer">
                            Sinkronisasi Strava
                        </button>
                    </form>
                @endif
                <a href="{{ route('runner.profile') }}" class="rl-int-btn-secondary px-3.5 py-2 text-xs font-semibold">
                    Edit Profil
                </a>
            </div>
        </header>

        @if(session('success'))
            <div role="status" class="rl-int-alert-ok px-4 py-3 text-sm leading-relaxed">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div role="alert" class="rl-int-alert-error px-4 py-3 text-sm leading-relaxed">
                {{ session('error') }}
            </div>
        @endif

        @if(session('info'))
            <div role="status" class="rl-int-alert-info px-4 py-3 text-sm leading-relaxed">
                {{ session('info') }}
            </div>
        @endif

        <section aria-label="Ringkasan koneksi" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <a href="#section-strava" class="rl-int-tile p-4 block">
                <div class="text-xs rl-int-muted">Strava</div>
                <div class="text-sm font-semibold mt-1 {{ $stravaData['is_connected'] ? 'rl-int-text-ok' : 'rl-int-secondary' }}">
                    {{ $stravaData['is_connected'] ? 'Terhubung' : 'Belum terhubung' }}
                </div>
            </a>
            <a href="#section-garmin" class="rl-int-tile p-4 block">
                <div class="text-xs rl-int-muted">Garmin Connect</div>
                <div class="text-sm font-semibold mt-1 {{ $garminData['is_connected'] ? 'rl-int-text-ok' : ($garminData['table_ready'] ? 'rl-int-secondary' : 'rl-int-text-warn') }}">
                    {{ $garminData['is_connected'] ? 'Terhubung' : ($garminData['table_ready'] ? 'Belum terhubung' : 'Migrasi pending') }}
                </div>
            </a>
            <a href="#section-email" class="rl-int-tile p-4 block">
                <div class="text-xs rl-int-muted">Email Utama</div>
                <div class="text-sm font-semibold mt-1 {{ $emailData['is_verified'] ? 'rl-int-text-ok' : 'rl-int-text-warn' }}">
                    {{ $emailData['is_verified'] ? 'Terverifikasi' : 'Perlu verifikasi' }}
                </div>
            </a>
            <a href="#section-whatsapp" class="rl-int-tile p-4 block">
                <div class="text-xs rl-int-muted">WhatsApp</div>
                <div class="text-sm font-semibold mt-1 {{ ($waData['has_phone'] && $waData['is_receive_wa']) ? 'rl-int-text-ok' : 'rl-int-secondary' }}">
                    {{ $waData['has_phone'] ? ($waData['is_receive_wa'] ? 'Pengingat aktif' : 'Tersimpan') : 'Belum diatur' }}
                </div>
            </a>
        </section>

        <div class="space-y-6">

            <!-- 1. STRAVA -->
            <section id="section-strava" class="rl-int-card p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-4 border-b rl-int-divider">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="rl-int-mark-strava w-10 h-10 rounded-md flex items-center justify-center shrink-0 text-sm font-bold" aria-hidden="true">
                            ST
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="rl-int-heading text-lg font-semibold">Strava Activity Sync</h2>
                                @if($stravaData['is_connected'])
                                    <span class="rl-int-badge-active px-2 py-0.5 text-xs font-semibold">Terhubung</span>
                                @else
                                    <span class="rl-int-badge-idle px-2 py-0.5 text-xs font-semibold">Belum Terhubung</span>
                                @endif
                            </div>
                            <p class="text-sm rl-int-secondary mt-1">
                                Tarik jarak, waktu gerak, heart rate zone, split per kilometer, dan elevasi dari akun Strava Anda.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($stravaData['is_connected'])
                            <form action="{{ route('runner.strava.disconnect') }}" method="POST" onsubmit="return confirm('Putuskan integrasi dengan Strava?');">
                                @csrf
                                <button type="submit" class="rl-int-btn-danger px-3.5 py-2 text-xs font-semibold cursor-pointer">
                                    Putuskan Koneksi
                                </button>
                            </form>
                        @else
                            <a href="{{ route('runner.strava.connect') }}" class="rl-int-btn-strava px-4 py-2 text-xs font-semibold">
                                Hubungkan Strava
                            </a>
                        @endif
                    </div>
                </div>

                @if($stravaData['is_connected'])
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div class="rl-int-inset p-4">
                            <div class="text-xs rl-int-muted">Total Aktivitas Tersinkron</div>
                            <div class="rl-int-mono text-lg font-bold mt-1">
                                {{ number_format($stravaData['synced_count']) }}
                            </div>
                        </div>

                        <div class="rl-int-inset p-4">
                            <div class="text-xs rl-int-muted">Strava Athlete ID</div>
                            <div class="rl-int-mono text-sm font-semibold mt-1.5 truncate">
                                {{ $stravaData['athlete_id'] ?: '-' }}
                            </div>
                            @if($stravaData['athlete_url'])
                                <a href="{{ $stravaData['athlete_url'] }}" target="_blank" rel="noopener noreferrer" class="rl-int-link-strava text-xs hover:underline inline-block mt-1">
                                    Buka profil Strava
                                </a>
                            @endif
                        </div>

                        <div class="rl-int-inset p-4">
                            <div class="text-xs rl-int-muted">Status Token</div>
                            <div class="text-sm font-semibold mt-1.5 {{ $stravaData['is_expired'] ? 'rl-int-text-warn' : 'rl-int-text-ok' }}">
                                {{ $stravaData['is_expired'] ? 'Perlu refresh otomatis' : 'Aktif & valid' }}
                            </div>
                            @if($stravaData['expires_at'])
                                <div class="rl-int-mono text-xs rl-int-muted mt-1">
                                    Hingga {{ $stravaData['expires_at']->format('d M Y, H:i') }}
                                </div>
                            @endif
                        </div>
                    </div>

                    @if($stravaData['last_activity'])
                        @php
                            $act = $stravaData['last_activity'];
                            $distKm = $act->distance_m ? round(((float) $act->distance_m) / 1000, 2) : 0;
                            $durMins = $act->moving_time_s ? gmdate($act->moving_time_s >= 3600 ? 'H:i:s' : 'i:s', $act->moving_time_s) : '-';
                            $pace = app(\App\Services\StravaApiService::class)->formatPaceFromSpeed($act->average_speed);
                            $dateStr = $act->local_start_date ? $act->local_start_date->format('d M Y, H:i') : ($act->start_date ? $act->start_date->format('d M Y, H:i') : '-');
                        @endphp
                        <div class="rl-int-inset p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1 min-w-0">
                                <div class="text-xs rl-int-muted">Aktivitas terakhir tersinkron</div>
                                <div class="text-sm font-semibold truncate">{{ $act->name }}</div>
                                <div class="rl-int-mono flex flex-wrap items-center gap-x-3 gap-y-1 text-xs rl-int-secondary">
                                    <span>{{ $dateStr }}</span>
                                    <span>{{ $distKm }} km</span>
                                    <span>Pace {{ $pace ?: '-' }}/km</span>
                                    <span>{{ $durMins }}</span>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('runner.calendar') }}" class="rl-int-btn-secondary px-3 py-1.5 text-xs font-semibold">
                                    Buka Kalender
                                </a>
                                @if($act->strava_activity_id)
                                    <a href="https://www.strava.com/activities/{{ $act->strava_activity_id }}" target="_blank" rel="noopener noreferrer" class="rl-int-btn-secondary px-3 py-1.5 text-xs font-semibold">
                                        Lihat di Strava
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                @else
                    <div class="rl-int-inset p-4 text-sm rl-int-secondary space-y-2 leading-relaxed">
                        <div class="font-semibold" style="color: var(--rl-text);">Yang aktif setelah Strava terhubung:</div>
                        <ul class="list-disc list-inside space-y-1">
                            <li>Aktivitas dari Garmin, Coros, Apple Watch, atau ponsel otomatis masuk ke kalender RuangLari.</li>
                            <li>Sesi program latihan ditandai selesai ketika tanggal dan jarak sesuai.</li>
                            <li>Data pace, elevasi, dan zona denyut jantung siap dianalisis di dashboard.</li>
                        </ul>
                    </div>
                @endif
            </section>

            <!-- 2. GARMIN CONNECT & CONNECT IQ -->
            <section id="section-garmin" class="rl-int-card p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-4 border-b rl-int-divider">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="rl-int-mark-garmin w-10 h-10 rounded-md flex items-center justify-center shrink-0 text-sm font-bold" aria-hidden="true">
                            GC
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="rl-int-heading text-lg font-semibold">Garmin Connect &amp; Connect IQ</h2>
                                @if($garminData['is_connected'])
                                    <span class="rl-int-badge-active px-2 py-0.5 text-xs font-semibold">Terhubung</span>
                                @elseif(!$garminData['table_ready'])
                                    <span class="rl-int-badge-warn px-2 py-0.5 text-xs font-semibold">Migrasi Pending</span>
                                @else
                                    <span class="rl-int-badge-idle px-2 py-0.5 text-xs font-semibold">Belum Terhubung</span>
                                @endif
                            </div>
                            <p class="text-sm rl-int-secondary mt-1">
                                Mendukung semua seri jam Garmin (Forerunner, Fenix, Epix, Instinct, Venu, Vivoactive) lewat Garmin Connect. Build Connect IQ <span class="font-semibold" style="color: var(--rl-text);">RuangLari Today</span> saat ini tersedia untuk FR165, FR165 Music, FR265, FR265S, dan FR965.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($garminData['is_connected'])
                            @if($garminData['has_active_program'])
                                <form action="{{ route('runner.garmin.sync-program') }}" method="POST" onsubmit="this.querySelector('button').disabled = true;">
                                    @csrf
                                    <button type="submit" class="rl-int-btn-primary px-3.5 py-2 text-xs font-semibold cursor-pointer">
                                        Sync Program (14 Hari)
                                    </button>
                                </form>
                            @endif
                            @if($garminData['has_self_coaching'])
                                <form action="{{ route('runner.garmin.sync-self-coaching') }}" method="POST" onsubmit="this.querySelector('button').disabled = true;">
                                    @csrf
                                    <button type="submit" class="rl-int-btn-secondary px-3.5 py-2 text-xs font-semibold cursor-pointer">
                                        Sync Self Coaching ({{ $garminData['self_coaching_count'] }})
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('runner.garmin.disconnect') }}" method="POST" onsubmit="return confirm('Putuskan koneksi akun Garmin Connect dari RuangLari?');">
                                @csrf
                                <button type="submit" class="rl-int-btn-danger px-3.5 py-2 text-xs font-semibold cursor-pointer">
                                    Putuskan
                                </button>
                            </form>
                        @elseif($garminData['is_configured'] && $garminData['table_ready'])
                            <a href="{{ route('runner.garmin.connect') }}" class="rl-int-btn-primary px-4 py-2 text-xs font-semibold">
                                Hubungkan Garmin
                            </a>
                        @endif

                        @if($garminData['has_active_program'])
                            <a href="{{ route('runner.garmin.export-ics') }}" class="rl-int-btn-secondary px-3.5 py-2 text-xs font-semibold">
                                Export .ICS
                            </a>
                        @endif
                    </div>
                </div>

                @if(!$garminData['is_configured'])
                    <div class="rl-int-inset p-4 text-sm rl-int-secondary">
                        Kredensial server Garmin (<span class="rl-int-mono">GARMIN_CLIENT_ID</span> / <span class="rl-int-mono">GARMIN_CLIENT_SECRET</span>) belum lengkap. Tombol <strong>Hubungkan Garmin</strong> akan aktif otomatis setelah konfigurasi `.env` terpasang.
                    </div>
                @elseif(!$garminData['table_ready'])
                    <div class="rl-int-inset p-4 text-sm rl-int-secondary">
                        Tabel <span class="rl-int-mono">garmin_connections</span> belum dibuat. Jalankan <span class="rl-int-mono">php artisan migrate</span> untuk mengaktifkan koneksi OAuth Garmin.
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="rl-int-inset p-4">
                        <div class="text-xs rl-int-muted">Program &amp; Self Coaching</div>
                        <div class="text-sm font-semibold mt-1 truncate">
                            {{ $garminData['active_program_title'] ?: ($garminData['has_self_coaching'] ? 'Self Coaching ('.$garminData['self_coaching_count'].' sesi / 14 hari)' : 'Belum ada program aktif') }}
                        </div>
                        @if($garminData['self_coaching_advice'])
                            <div class="rl-int-mono text-xs rl-int-text-ok mt-1.5">
                                Saran pagi: {{ $garminData['self_coaching_advice'] }}
                            </div>
                        @else
                            <div class="text-xs rl-int-muted mt-1.5">
                                Callback: <span class="rl-int-mono break-all">{{ $garminData['redirect_uri'] ?: '-' }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="rl-int-inset p-4">
                        <div class="text-xs rl-int-muted">Status Training API</div>
                        <div class="text-sm font-semibold mt-1 {{ $garminData['training_api_enabled'] ? 'rl-int-text-ok' : 'rl-int-text-warn' }}">
                            {{ $garminData['training_api_enabled'] ? 'Diaktifkan' : 'Menunggu persetujuan Garmin' }}
                        </div>
                        <div class="text-xs rl-int-muted mt-1.5">
                            Kirim langsung ke Garmin Calendar memerlukan izin Training API (WORKOUT_IMPORT / PARTNER_WRITE).
                        </div>
                    </div>

                    <div class="rl-int-inset p-4">
                        <div class="text-xs rl-int-muted">Pairing Connect IQ</div>
                        <div class="text-sm font-semibold mt-1 {{ $garminData['has_watch_token'] ? 'rl-int-text-ok' : 'rl-int-secondary' }}">
                            {{ $garminData['has_watch_token'] ? 'Token aktif' : 'Belum dibuat' }}
                        </div>
                        @if($garminData['watch_token_last_used'])
                            <div class="rl-int-mono text-xs rl-int-muted mt-1.5">
                                Sinkron terakhir: {{ $garminData['watch_token_last_used']->format('d M Y, H:i') }}
                            </div>
                        @else
                            <div class="text-xs rl-int-muted mt-1.5">
                                Token baca terbatas untuk aplikasi jam RuangLari Today.
                            </div>
                        @endif
                    </div>
                </div>

                @if(session('garmin_watch_token'))
                    <div class="rl-int-inset p-4 space-y-2.5" style="border-color: var(--rl-accent);">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-xs font-semibold rl-int-text-ok">
                                Token Pairing Connect IQ (tampil sekali, salin sekarang)
                            </div>
                            <button
                                type="button"
                                class="rl-int-btn-secondary px-3 py-1 text-xs font-semibold cursor-pointer"
                                onclick="navigator.clipboard.writeText(@js(session('garmin_watch_token'))).then(() => { this.textContent = 'Tersalin'; setTimeout(() => { this.textContent = 'Salin Token'; }, 2000); });"
                            >
                                Salin Token
                            </button>
                        </div>
                        <div class="rl-int-mono text-xs p-3 rounded-md border rl-int-divider break-all select-all" style="background-color: var(--rl-bg);">
                            {{ session('garmin_watch_token') }}
                        </div>
                        <p class="text-xs rl-int-secondary leading-relaxed">
                            Tempel token ini pada pengaturan aplikasi <strong>RuangLari Today</strong> di Garmin Connect Mobile (kolom <span class="rl-int-mono">Watch Pairing Token</span>). Token hanya memiliki akses baca ringkasan sesi hari ini.
                        </p>
                    </div>
                @endif

                <div class="rl-int-inset p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="text-sm rl-int-secondary leading-relaxed">
                        <span class="font-semibold" style="color: var(--rl-text);">Token Pairing Jam (Connect IQ):</span>
                        Memungkinkan jam menampilkan sesi hari ini, km 7 hari, saran pagi Self Coaching, dan hitung mundur race tanpa menyimpan password atau secret Garmin di jam.
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <form action="{{ route('runner.garmin.watch-token') }}" method="POST">
                            @csrf
                            <button type="submit" class="rl-int-btn-secondary px-3.5 py-2 text-xs font-semibold cursor-pointer">
                                {{ $garminData['has_watch_token'] ? 'Buat Ulang Token' : 'Buat Token Watch' }}
                            </button>
                        </form>
                        @if($garminData['has_watch_token'])
                            <form action="{{ route('runner.garmin.watch-token.revoke') }}" method="POST" onsubmit="return confirm('Cabut token pairing jam Garmin?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rl-int-btn-danger px-3.5 py-2 text-xs font-semibold cursor-pointer">
                                    Cabut
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </section>

            <!-- 3. EMAIL -->
            <section id="section-email" class="rl-int-card p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-4 border-b rl-int-divider">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="rl-int-mark-email w-10 h-10 rounded-md flex items-center justify-center shrink-0 text-sm font-bold" aria-hidden="true">
                            EM
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="rl-int-heading text-lg font-semibold">Akun Email Utama</h2>
                                @if($emailData['is_verified'])
                                    <span class="rl-int-badge-active px-2 py-0.5 text-xs font-semibold">Terverifikasi</span>
                                @else
                                    <span class="rl-int-badge-warn px-2 py-0.5 text-xs font-semibold">Belum Diverifikasi</span>
                                @endif
                            </div>
                            <p class="text-sm rl-int-secondary mt-1">
                                Identitas login, invoice pembelian program, konfirmasi pembayaran, dan informasi resmi akun.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if(!$emailData['is_verified'])
                            <form action="{{ route('runner.integrations.verify-email') }}" method="POST">
                                @csrf
                                <button type="submit" class="rl-int-btn-primary px-3.5 py-2 text-xs font-semibold cursor-pointer">
                                    Kirim Verifikasi
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('runner.profile') }}" class="rl-int-btn-secondary px-3.5 py-2 text-xs font-semibold">
                            Perbarui Email
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="rl-int-inset p-4">
                        <div class="text-xs rl-int-muted">Alamat Email Terdaftar</div>
                        <div class="rl-int-mono text-sm font-semibold mt-1.5 break-all">
                            {{ $emailData['address'] }}
                        </div>
                    </div>

                    <div class="rl-int-inset p-4">
                        <div class="text-xs rl-int-muted">Status Verifikasi</div>
                        <div class="text-sm font-semibold mt-1.5 {{ $emailData['is_verified'] ? 'rl-int-text-ok' : 'rl-int-text-warn' }}">
                            {{ $emailData['is_verified'] ? 'Email terverifikasi' : 'Menunggu verifikasi' }}
                        </div>
                        @if($emailData['verified_at'])
                            <div class="rl-int-mono text-xs rl-int-muted mt-1">
                                {{ $emailData['verified_at']->format('d M Y, H:i') }}
                            </div>
                        @endif
                    </div>

                    <div class="rl-int-inset p-4">
                        <div class="text-xs rl-int-muted">Terdaftar Sejak</div>
                        <div class="rl-int-mono text-sm font-semibold mt-1.5">
                            {{ $emailData['created_at'] ? $emailData['created_at']->format('d M Y') : '-' }}
                        </div>
                        <div class="text-xs rl-int-muted mt-1">Akun pelari RuangLari</div>
                    </div>
                </div>
            </section>

            <!-- 4. WHATSAPP -->
            <section id="section-whatsapp" class="rl-int-card p-5 sm:p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4 pb-4 border-b rl-int-divider">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <div class="rl-int-mark-wa w-10 h-10 rounded-md flex items-center justify-center shrink-0 text-sm font-bold" aria-hidden="true">
                            WA
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="rl-int-heading text-lg font-semibold">WhatsApp Reminder</h2>
                                @if($waData['has_phone'])
                                    <span class="{{ $waData['is_receive_wa'] ? 'rl-int-badge-active' : 'rl-int-badge-idle' }} px-2 py-0.5 text-xs font-semibold">
                                        {{ $waData['is_receive_wa'] ? 'Pengingat Aktif' : 'Nomor Tersimpan' }}
                                    </span>
                                @else
                                    <span class="rl-int-badge-idle px-2 py-0.5 text-xs font-semibold">Nomor Belum Diatur</span>
                                @endif
                            </div>
                            <p class="text-sm rl-int-secondary mt-1">
                                Pengingat sesi latihan pagi atau sore langsung ke nomor WhatsApp terdaftar.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($waData['has_phone'])
                            <form action="{{ route('runner.profile.toggle-wa') }}" method="POST">
                                @csrf
                                <button type="submit" class="{{ $waData['is_receive_wa'] ? 'rl-int-btn-secondary' : 'rl-int-btn-primary' }} px-3.5 py-2 text-xs font-semibold cursor-pointer">
                                    {{ $waData['is_receive_wa'] ? 'Nonaktifkan Pengingat' : 'Aktifkan Pengingat WA' }}
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('runner.profile') }}" class="rl-int-btn-secondary px-3.5 py-2 text-xs font-semibold">
                            {{ $waData['has_phone'] ? 'Ubah Nomor' : 'Tambah Nomor' }}
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="rl-int-inset p-4">
                        <div class="text-xs rl-int-muted">Nomor WhatsApp Aktif</div>
                        <div class="rl-int-mono text-sm font-semibold mt-1.5">
                            {{ $waData['phone'] ?: 'Belum ditambahkan' }}
                        </div>
                    </div>

                    <div class="rl-int-inset p-4">
                        <div class="text-xs rl-int-muted">Status Langganan Pengingat</div>
                        <div class="text-sm font-semibold mt-1.5 {{ $waData['is_receive_wa'] ? 'rl-int-text-ok' : 'rl-int-secondary' }}">
                            {{ $waData['is_receive_wa'] ? 'Menerima pengingat sesi latihan' : 'Notifikasi dinonaktifkan' }}
                        </div>
                    </div>
                </div>
            </section>

            <footer class="rl-int-inset p-4 text-xs rl-int-secondary leading-relaxed">
                <strong style="color: var(--rl-text);">Privasi Data Telemetri:</strong>
                Data aktivitas, split waktu, dan denyut jantung dari Strava maupun Garmin disimpan secara privat dan terenkripsi di RuangLari. Data hanya dipakai untuk mendukung evaluasi program latihan Anda.
            </footer>

        </div>

    </div>
</main>
@endsection
