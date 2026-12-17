@extends('layouts.pacerhub', ['withSidebar' => true])

@section('title', 'Program Latihan Saya | Ruang Lari')

@section('content')
<style>
    .rl-programs {
        color: var(--rl-text);
        font-family: var(--rl-font-body, 'Inter', system-ui, sans-serif);
    }

    .rl-programs h1,
    .rl-programs h2,
    .rl-programs h3 {
        font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);
        letter-spacing: -0.03em;
    }

    .rl-programs .rl-mono {
        font-family: var(--rl-mono, 'JetBrains Mono', monospace);
        font-variant-numeric: tabular-nums;
    }

    .rl-programs .rl-card {
        background: var(--rl-surface);
        border: 1px solid var(--rl-border);
        border-radius: 0.5rem;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .rl-programs .rl-card:hover {
        border-color: var(--rl-border-strong);
    }

    .rl-programs .rl-stat-card {
        background: var(--rl-surface);
        border: 1px solid var(--rl-border);
        border-radius: 0.5rem;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .rl-programs .rl-stat-card:hover {
        background: var(--rl-surface-2);
        border-color: var(--rl-border-strong);
    }

    .rl-programs .rl-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0.625rem 1rem;
        border-radius: 0.375rem;
        background: var(--rl-accent);
        color: var(--rl-accent-fg);
        font-size: 0.8125rem;
        font-weight: 700;
        line-height: 1;
        transition: background-color 0.15s ease, opacity 0.15s ease;
    }

    .rl-programs .rl-btn-primary:hover {
        background: var(--rl-accent-hover);
    }

    .rl-programs .rl-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0.625rem 1rem;
        border-radius: 0.375rem;
        background: var(--rl-surface-2);
        border: 1px solid var(--rl-border);
        color: var(--rl-text);
        font-size: 0.8125rem;
        font-weight: 600;
        line-height: 1;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .rl-programs .rl-btn-secondary:hover {
        background: var(--rl-surface-hover);
        border-color: var(--rl-border-strong);
    }

    .rl-programs .rl-btn-danger {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 40px;
        padding: 0.625rem 0.875rem;
        border-radius: 0.375rem;
        font-size: 0.8125rem;
        font-weight: 600;
        line-height: 1;
        border: 1px solid #991b1b;
        background: #450a0a;
        color: #fecaca;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .rl-programs .rl-btn-danger:hover {
        background: #7f1d1d;
        border-color: #dc2626;
        color: #ffffff;
    }

    [data-rl-mode="light"] .rl-programs .rl-btn-danger {
        background: #fef2f2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    [data-rl-mode="light"] .rl-programs .rl-btn-danger:hover {
        background: #fee2e2;
        border-color: #fca5a5;
        color: #991b1b;
    }

    .rl-programs .rl-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        line-height: 1.1;
    }

    /* High-contrast status badges for Dark & Light modes (no emerald) */
    .rl-programs .rl-badge--beginner {
        background: #1a2e05;
        color: #d9f99d;
        border: 1px solid #3f6212;
    }

    .rl-programs .rl-badge--intermediate {
        background: #451a03;
        color: #fde68a;
        border: 1px solid #92400e;
    }

    .rl-programs .rl-badge--advanced,
    .rl-programs .rl-badge--inactive {
        background: #450a0a;
        color: #fecaca;
        border: 1px solid #991b1b;
    }

    .rl-programs .rl-badge--finished {
        background: #172554;
        color: #bfdbfe;
        border: 1px solid #1e40af;
    }

    [data-rl-mode="light"] .rl-programs .rl-badge--beginner {
        background: #ecfccb;
        color: #365314;
        border-color: #bef264;
    }

    [data-rl-mode="light"] .rl-programs .rl-badge--intermediate {
        background: #fef3c7;
        color: #92400e;
        border-color: #fcd34d;
    }

    [data-rl-mode="light"] .rl-programs .rl-badge--advanced,
    [data-rl-mode="light"] .rl-programs .rl-badge--inactive {
        background: #fee2e2;
        color: #991b1b;
        border-color: #fca5a5;
    }

    [data-rl-mode="light"] .rl-programs .rl-badge--finished {
        background: #dbeafe;
        color: #1e40af;
        border-color: #93c5fd;
    }

    .rl-programs .rl-input {
        width: 100%;
        min-height: 42px;
        padding: 0.625rem 0.875rem;
        border-radius: 0.375rem;
        border: 1px solid var(--rl-border-strong);
        background: var(--rl-surface-2);
        color: var(--rl-text);
        font-size: 0.875rem;
        font-weight: 500;
        outline: none;
        color-scheme: dark;
    }

    [data-rl-mode="light"] .rl-programs .rl-input {
        color-scheme: light;
    }

    .rl-programs .rl-input:focus {
        border-color: var(--rl-accent);
        box-shadow: 0 0 0 2px var(--rl-accent-soft);
    }

    .rl-programs .rl-modal-backdrop {
        background: rgba(10, 15, 12, 0.78);
    }

    .rl-programs .rl-modal {
        background: var(--rl-surface);
        border: 1px solid var(--rl-border-strong);
        border-radius: 0.5rem;
    }
</style>

<div class="rl-programs pt-0 pb-12 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto" x-data="programsManager()">
    <!-- Page Header -->
    <header class="pb-6 border-b border-rl-border">
        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-5">
            <div class="max-w-2xl">
                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text">Program Latihan Saya</h1>
                <p class="text-sm text-rl-secondary mt-2 leading-relaxed">
                    Kelola program yang sedang berjalan, aktifkan program di kantong Anda, dan pantau riwayat latihan.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('runner.calendar') }}" class="rl-btn-secondary">
                    Buka Kalender
                </a>
                <a href="{{ route('programs.realistic') }}" class="rl-btn-secondary">
                    Buat Program Baru
                </a>
                <a href="{{ route('marketplace.index') }}" class="rl-btn-primary">
                    Marketplace Program
                </a>
            </div>
        </div>

        <!-- Quick Status Summary Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 mt-6">
            <a href="#program-aktif" class="rl-stat-card p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-rl-muted">Program Aktif</div>
                    <div class="text-xs text-rl-secondary mt-0.5">Sedang dijalankan di kalender</div>
                </div>
                <div class="rl-mono text-2xl font-bold text-rl-text">{{ $activePrograms->count() }}</div>
            </a>

            <a href="#kantong-program" class="rl-stat-card p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-rl-muted">Kantong Program</div>
                    <div class="text-xs text-rl-secondary mt-0.5">Siap diaktifkan kapan saja</div>
                </div>
                <div class="rl-mono text-2xl font-bold text-rl-text">{{ $programBag->count() }}</div>
            </a>

            <a href="#riwayat-program" class="rl-stat-card p-4 flex items-center justify-between">
                <div>
                    <div class="text-xs font-medium text-rl-muted">Riwayat Selesai</div>
                    <div class="text-xs text-rl-secondary mt-0.5">Program selesai &amp; non-aktif</div>
                </div>
                <div class="rl-mono text-2xl font-bold text-rl-text">{{ $historyPrograms->count() }}</div>
            </a>
        </div>
    </header>

    <!-- 01. Active Programs -->
    <section class="pt-8 pb-10 border-b border-rl-border" id="program-aktif">
        <div class="flex items-center justify-between gap-4 mb-5">
            <div class="flex items-baseline gap-3">
                <span class="rl-mono text-xs font-bold text-rl-muted">01</span>
                <h2 class="text-lg font-semibold text-rl-text">Program Aktif</h2>
            </div>
            @if($activePrograms->count() > 0)
                <span class="rl-mono text-xs text-rl-muted">{{ $activePrograms->count() }} berjalan</span>
            @endif
        </div>

        @if($activePrograms->count() > 0)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach($activePrograms as $active)
                    @php
                        $prog = $active->program;
                        $coach = $prog->coach;
                        $difficulty = strtolower($prog->difficulty ?? 'beginner');
                        $badgeClass = match($difficulty) {
                            'intermediate' => 'rl-badge--intermediate',
                            'advanced' => 'rl-badge--advanced',
                            default => 'rl-badge--beginner',
                        };
                    @endphp

                    <article class="rl-card p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0">
                                    <span class="rl-badge {{ $badgeClass }}">{{ $prog->difficulty ?? 'Beginner' }}</span>
                                    <h3 class="text-xl font-bold text-rl-text mt-3 leading-snug">
                                        {{ $prog->title }}
                                    </h3>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs text-rl-muted">Durasi</div>
                                    <div class="rl-mono text-sm font-semibold text-rl-text mt-0.5">
                                        {{ $prog->duration_weeks ?? 12 }} minggu
                                    </div>
                                </div>
                            </div>

                            @if($coach)
                                <div class="flex items-center gap-3 mt-4 py-3 border-y border-rl-border">
                                    <img
                                        src="{{ $coach->avatar ? (str_starts_with($coach->avatar, 'http') ? $coach->avatar : (str_starts_with($coach->avatar, '/storage') ? asset(ltrim($coach->avatar, '/')) : asset('storage/' . $coach->avatar))) : asset('images/profile/17.jpg') }}"
                                        alt="{{ $coach->name }}"
                                        class="w-9 h-9 rounded-full object-cover border border-rl-border shrink-0">
                                    <div class="min-w-0">
                                        <div class="text-xs text-rl-muted">Pelatih</div>
                                        <div class="text-sm font-semibold text-rl-text truncate">{{ $coach->name }}</div>
                                    </div>
                                </div>
                            @endif

                            <div class="grid grid-cols-2 gap-4 py-3.5 border-b border-rl-border">
                                <div>
                                    <div class="text-xs text-rl-muted">Tanggal Mulai</div>
                                    <div class="rl-mono text-sm font-semibold text-rl-text mt-1">
                                        {{ \Carbon\Carbon::parse($active->start_date)->format('d M Y') }}
                                    </div>
                                </div>
                                <div class="pl-4 border-l border-rl-border">
                                    <div class="text-xs text-rl-muted">Target Selesai</div>
                                    <div class="rl-mono text-sm font-semibold text-rl-text mt-1">
                                        {{ \Carbon\Carbon::parse($active->end_date)->format('d M Y') }}
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <div class="flex items-end justify-between gap-4 mb-2">
                                    <div>
                                        <div class="text-xs text-rl-muted">Progres Latihan</div>
                                        <div class="rl-mono text-xs font-semibold text-rl-secondary mt-0.5">
                                            {{ $active->completed_sessions }} / {{ $active->total_sessions }} sesi selesai
                                        </div>
                                    </div>
                                    <div class="rl-mono text-lg font-bold text-rl-text">
                                        {{ $active->progress_percent }}%
                                    </div>
                                </div>

                                <div class="h-2 w-full rounded-sm overflow-hidden bg-rl-surface-2 border border-rl-border"
                                     role="progressbar"
                                     aria-valuenow="{{ $active->progress_percent }}"
                                     aria-valuemin="0"
                                     aria-valuemax="100"
                                     aria-label="Progres {{ $active->progress_percent }} persen">
                                    <div class="h-full rounded-sm bg-rl-accent transition-all duration-300"
                                         style="width: {{ $active->progress_percent }}%"></div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2.5 mt-6 pt-4 border-t border-rl-border">
                            <a href="{{ route('runner.calendar') }}" class="rl-btn-primary flex-1">
                                Buka Latihan Hari Ini
                            </a>
                            <button
                                type="button"
                                @click="confirmReset({{ $active->id }}, @js($prog->title))"
                                class="rl-btn-danger shrink-0"
                                title="Reset program ke kantong"
                                aria-label="Reset program {{ $prog->title }}">
                                Reset
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rl-card p-6 sm:p-8 max-w-2xl">
                <h3 class="text-base font-semibold text-rl-text">Belum ada program aktif</h3>
                <p class="text-sm text-rl-secondary mt-1.5 leading-relaxed">
                    Aktifkan program yang sudah ada di kantong Anda atau pilih program baru dari katalog untuk mulai menjadwalkan latihan.
                </p>
                <div class="flex flex-wrap items-center gap-2.5 mt-5">
                    @if($programBag->count() > 0)
                        <a href="#kantong-program" class="rl-btn-primary">
                            Lihat Kantong Program
                        </a>
                    @else
                        <a href="{{ route('programs.index') }}" class="rl-btn-primary">
                            Jelajahi Program Coach
                        </a>
                    @endif
                    <a href="{{ route('programs.realistic') }}" class="rl-btn-secondary">
                        Buat Program Mandiri
                    </a>
                </div>
            </div>
        @endif
    </section>

    <!-- 02. Program Bag -->
    <section class="pt-8 pb-10 border-b border-rl-border" id="kantong-program">
        <div class="flex items-center justify-between gap-4 mb-5">
            <div class="flex items-baseline gap-3">
                <span class="rl-mono text-xs font-bold text-rl-muted">02</span>
                <h2 class="text-lg font-semibold text-rl-text">Kantong Program</h2>
            </div>
            <span class="text-xs text-rl-muted">Siap diaktifkan</span>
        </div>

        @if($programBag->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($programBag as $bag)
                    @php
                        $prog = $bag->program;
                        $coach = $prog->coach;
                        $difficulty = strtolower($prog->difficulty ?? 'beginner');
                        $badgeClass = match($difficulty) {
                            'intermediate' => 'rl-badge--intermediate',
                            'advanced' => 'rl-badge--advanced',
                            default => 'rl-badge--beginner',
                        };
                    @endphp

                    <article class="rl-card p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="rl-badge {{ $badgeClass }}">{{ $prog->difficulty ?? 'Beginner' }}</span>
                                <span class="rl-mono text-xs font-medium text-rl-secondary">{{ $prog->duration_weeks ?? 12 }} minggu</span>
                            </div>

                            <h3 class="text-base font-semibold text-rl-text mt-3.5 line-clamp-2 min-h-[2.75rem]">
                                {{ $prog->title }}
                            </h3>

                            @if($coach)
                                <div class="flex items-center gap-2.5 mt-4 pt-3.5 border-t border-rl-border">
                                    <img
                                        src="{{ $coach->avatar ? (str_starts_with($coach->avatar, 'http') ? $coach->avatar : (str_starts_with($coach->avatar, '/storage') ? asset(ltrim($coach->avatar, '/')) : asset('storage/' . $coach->avatar))) : asset('images/profile/17.jpg') }}"
                                        alt="{{ $coach->name }}"
                                        class="w-7 h-7 rounded-full object-cover border border-rl-border shrink-0">
                                    <div class="min-w-0">
                                        <div class="text-xs text-rl-muted">Pelatih</div>
                                        <div class="text-xs font-semibold text-rl-text truncate">{{ $coach->name }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <button
                            type="button"
                            @click="openStartModal({{ $bag->id }}, @js($prog->title))"
                            class="rl-btn-primary w-full mt-5">
                            Mulai Program
                        </button>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rl-card p-5 max-w-2xl">
                <p class="text-sm text-rl-secondary">
                    Kantong program Anda kosong. Program yang sudah diambil atau dibeli akan tersimpan di sini sebelum dijadwalkan ke kalender.
                </p>
            </div>
        @endif
    </section>

    <!-- 03. History -->
    <section class="pt-8 pb-10 border-b border-rl-border" id="riwayat-program">
        <div class="flex items-center justify-between gap-4 mb-5">
            <div class="flex items-baseline gap-3">
                <span class="rl-mono text-xs font-bold text-rl-muted">03</span>
                <h2 class="text-lg font-semibold text-rl-text">Riwayat Program</h2>
            </div>
            <span class="text-xs text-rl-muted">Selesai &amp; non-aktif</span>
        </div>

        @if($historyPrograms->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($historyPrograms as $hist)
                    @php
                        $prog = $hist->program;
                        $coach = $prog->coach;
                    @endphp

                    <article class="rl-card p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="rl-badge {{ $hist->status === 'inactive' ? 'rl-badge--inactive' : 'rl-badge--finished' }}">
                                    {{ $hist->status === 'inactive' ? 'Non-aktif' : 'Selesai' }}
                                </span>
                                <span class="rl-mono text-xs font-medium text-rl-secondary">{{ $prog->duration_weeks ?? 12 }} minggu</span>
                            </div>

                            <h3 class="text-base font-semibold text-rl-text mt-3.5 line-clamp-2 min-h-[2.75rem]">
                                {{ $prog->title }}
                            </h3>

                            @if($coach)
                                <div class="flex items-center gap-2.5 mt-4 pt-3.5 border-t border-rl-border">
                                    <img
                                        src="{{ $coach->avatar ? (str_starts_with($coach->avatar, 'http') ? $coach->avatar : (str_starts_with($coach->avatar, '/storage') ? asset(ltrim($coach->avatar, '/')) : asset('storage/' . $coach->avatar))) : asset('images/profile/17.jpg') }}"
                                        alt="{{ $coach->name }}"
                                        class="w-7 h-7 rounded-full object-cover border border-rl-border shrink-0">
                                    <div class="min-w-0">
                                        <div class="text-xs text-rl-muted">Pelatih</div>
                                        <div class="text-xs font-semibold text-rl-text truncate">{{ $coach->name }}</div>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="mt-5">
                            @if($prog->price == 0)
                                <form action="{{ route('runner.programs.enroll-free', $prog->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="rl-btn-secondary w-full">
                                        Ambil Gratis Lagi
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('marketplace.cart.add', $prog->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="rl-btn-secondary w-full">
                                        Daftar Ulang
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rl-card p-5 max-w-2xl">
                <p class="text-sm text-rl-secondary">Belum ada riwayat program yang selesai atau dinonaktifkan.</p>
            </div>
        @endif
    </section>

    <!-- 04. Marketplace Recommendations -->
    <section class="pt-8">
        <div class="flex items-center justify-between gap-4 mb-5">
            <div class="flex items-baseline gap-3">
                <span class="rl-mono text-xs font-bold text-rl-muted">04</span>
                <h2 class="text-lg font-semibold text-rl-text">Pilihan Program Berikutnya</h2>
            </div>
            <a href="{{ route('marketplace.index') }}" class="text-xs font-semibold text-rl-secondary hover:text-rl-text transition-colors">
                Lihat Semua Program &rarr;
            </a>
        </div>

        @if($marketPrograms->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($marketPrograms as $prog)
                    @php
                        $coach = $prog->coach;
                        $isEnrolled = isset($enrolledProgramIds[$prog->id]);
                        $difficulty = strtolower($prog->difficulty ?? 'beginner');
                        $badgeClass = match($difficulty) {
                            'intermediate' => 'rl-badge--intermediate',
                            'advanced' => 'rl-badge--advanced',
                            default => 'rl-badge--beginner',
                        };
                    @endphp

                    <article class="rl-card overflow-hidden flex flex-col justify-between group">
                        <a href="{{ route('programs.show', $prog->slug) }}" class="block">
                            <div class="aspect-[16/10] w-full overflow-hidden bg-rl-surface-2 border-b border-rl-border">
                                <img src="{{ $prog->image_url }}"
                                     alt="{{ $prog->title }}"
                                     loading="lazy"
                                     class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.02]">
                            </div>

                            <div class="p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rl-badge {{ $badgeClass }}">{{ $prog->difficulty ?? 'Beginner' }}</span>
                                    <span class="rl-mono text-xs text-rl-muted">{{ $prog->duration_weeks ?? 12 }} mgg</span>
                                </div>

                                <h3 class="text-base font-semibold text-rl-text mt-3 line-clamp-2 min-h-[2.75rem]">
                                    {{ $prog->title }}
                                </h3>

                                <div class="text-xs text-rl-muted mt-2 truncate">
                                    {{ $prog->city->name ?? 'Online' }}
                                </div>
                            </div>
                        </a>

                        <div class="px-4 pb-4 pt-3 border-t border-rl-border">
                            <div class="flex items-center justify-between gap-2 mb-3.5">
                                @if($coach)
                                    <div class="flex items-center gap-2 min-w-0">
                                        <img
                                            src="{{ $coach->avatar ? (str_starts_with($coach->avatar, 'http') ? $coach->avatar : (str_starts_with($coach->avatar, '/storage') ? asset(ltrim($coach->avatar, '/')) : asset('storage/' . $coach->avatar))) : asset('images/profile/17.jpg') }}"
                                            alt="{{ $coach->name }}"
                                            class="w-6 h-6 rounded-full object-cover border border-rl-border shrink-0">
                                        <span class="text-xs font-medium text-rl-secondary truncate">{{ $coach->name }}</span>
                                    </div>
                                @else
                                    <span></span>
                                @endif

                                <div class="rl-mono text-sm font-bold text-rl-text shrink-0">
                                    @if($prog->price == 0)
                                        Gratis
                                    @else
                                        Rp{{ number_format($prog->price, 0, ',', '.') }}
                                    @endif
                                </div>
                            </div>

                            @if($isEnrolled)
                                <a href="{{ route('runner.calendar') }}" class="rl-btn-secondary w-full">
                                    Sudah Diambil
                                </a>
                            @elseif($prog->price == 0)
                                <form action="{{ route('runner.programs.enroll-free', $prog->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="rl-btn-primary w-full">
                                        Ambil Gratis
                                    </button>
                                </form>
                            @else
                                <form action="{{ route('marketplace.cart.add', $prog->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="rl-btn-primary w-full">
                                        Beli Program
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="rl-card p-5 max-w-2xl">
                <p class="text-sm text-rl-secondary">Belum ada program rekomendasi saat ini.</p>
            </div>
        @endif
    </section>

    <!-- Start Program Modal -->
    <div
        x-show="showStartModal"
        class="rl-modal-backdrop fixed inset-0 z-50 flex items-center justify-center p-4"
        x-transition.opacity
        x-cloak
        style="display: none;">
        <div class="rl-modal relative w-full max-w-md p-6" @click.away="closeStartModal()">
            <button
                type="button"
                @click="closeStartModal()"
                class="absolute top-4 right-4 w-8 h-8 rounded-md border border-rl-border bg-rl-surface-2 text-rl-secondary hover:text-rl-text transition-colors flex items-center justify-center"
                aria-label="Tutup modal">
                <i class="fas fa-times text-xs" aria-hidden="true"></i>
            </button>

            <h3 class="text-lg font-bold text-rl-text pr-8">Mulai Program Latihan</h3>
            <p class="text-sm text-rl-secondary mt-2 mb-5 leading-relaxed">
                Anda akan mengaktifkan <strong class="text-rl-text" x-text="selectedProgramTitle"></strong>.
                Tentukan tanggal mulai untuk menyusun jadwal di kalender Anda.
            </p>

            <div x-show="errorMessage" class="mb-4 p-3 rounded-md border border-red-800 bg-red-950 text-red-100 text-xs font-medium" x-text="errorMessage"></div>

            <form @submit.prevent="submitStartProgram()">
                <div class="mb-6">
                    <label for="rl-start-date" class="block text-xs font-semibold text-rl-secondary mb-1.5">Tanggal Mulai</label>
                    <input id="rl-start-date" type="date" x-model="startDate" required class="rl-input">
                    <p class="text-xs text-rl-muted mt-2">
                        Memulai pada hari Senin membantu menjaga struktur minggu latihan tetap konsisten.
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    <button type="button" @click="closeStartModal()" class="rl-btn-secondary flex-1">
                        Batal
                    </button>
                    <button type="submit" :disabled="loading" class="rl-btn-primary flex-1 disabled:opacity-50">
                        <span x-show="!loading">Aktifkan Program</span>
                        <span x-show="loading">Memproses...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Program Modal -->
    <div
        x-show="showResetModal"
        class="rl-modal-backdrop fixed inset-0 z-50 flex items-center justify-center p-4"
        x-transition.opacity
        x-cloak
        style="display: none;">
        <div class="rl-modal relative w-full max-w-md p-6" @click.away="closeResetModal()">
            <button
                type="button"
                @click="closeResetModal()"
                class="absolute top-4 right-4 w-8 h-8 rounded-md border border-rl-border bg-rl-surface-2 text-rl-secondary hover:text-rl-text transition-colors flex items-center justify-center"
                aria-label="Tutup modal">
                <i class="fas fa-times text-xs" aria-hidden="true"></i>
            </button>

            <h3 class="text-lg font-bold text-rl-text pr-8">Reset Program Latihan?</h3>
            <p class="text-sm text-rl-secondary mt-2 mb-5 leading-relaxed">
                Program <strong class="text-rl-text" x-text="selectedProgramTitle"></strong> akan dikembalikan ke Kantong Program.
                Seluruh catatan tracking latihan untuk program ini akan dihapus permanen.
            </p>

            <div x-show="errorMessage" class="mb-4 p-3 rounded-md border border-red-800 bg-red-950 text-red-100 text-xs font-medium" x-text="errorMessage"></div>

            <div class="flex items-center gap-2.5">
                <button type="button" @click="closeResetModal()" class="rl-btn-secondary flex-1">
                    Batal
                </button>
                <button
                    type="button"
                    @click="submitResetProgram()"
                    :disabled="loading"
                    class="rl-btn-danger flex-1 disabled:opacity-50">
                    <span x-show="!loading">Reset Program</span>
                    <span x-show="loading">Memproses...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Non-blocking Toast -->
    <div
        x-show="toastMessage"
        x-transition.opacity
        x-cloak
        style="display: none;"
        class="fixed bottom-5 right-5 z-50 max-w-sm px-4 py-3 rounded-md bg-rl-surface border border-rl-border-strong text-rl-text text-sm font-medium shadow-sm">
        <span x-text="toastMessage"></span>
    </div>
</div>

<script>
    function programsManager() {
        return {
            showStartModal: false,
            showResetModal: false,
            loading: false,
            errorMessage: '',
            toastMessage: '',
            selectedEnrollmentId: null,
            selectedProgramTitle: '',
            startDate: new Date().toISOString().split('T')[0],

            notify(message) {
                this.toastMessage = message;
                setTimeout(() => {
                    this.toastMessage = '';
                }, 3200);
            },

            openStartModal(enrollmentId, title) {
                this.errorMessage = '';
                this.selectedEnrollmentId = enrollmentId;
                this.selectedProgramTitle = title;
                this.showStartModal = true;
            },

            closeStartModal() {
                this.showStartModal = false;
                this.errorMessage = '';
                this.selectedEnrollmentId = null;
                this.selectedProgramTitle = '';
            },

            async submitStartProgram() {
                this.loading = true;
                this.errorMessage = '';
                try {
                    const response = await fetch("{{ route('runner.calendar.apply-program') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            enrollment_id: this.selectedEnrollmentId,
                            start_date: this.startDate
                        })
                    });

                    const data = await response.json();
                    if (response.ok && data.success) {
                        this.closeStartModal();
                        this.notify('Program berhasil diaktifkan. Mengalihkan ke Kalender...');
                        window.location.href = "{{ route('runner.calendar') }}";
                    } else {
                        this.errorMessage = data.message || 'Gagal mengaktifkan program.';
                    }
                } catch (error) {
                    console.error('Error applying program:', error);
                    this.errorMessage = 'Terjadi kesalahan sistem. Silakan coba lagi.';
                } finally {
                    this.loading = false;
                }
            },

            confirmReset(enrollmentId, title) {
                this.errorMessage = '';
                this.selectedEnrollmentId = enrollmentId;
                this.selectedProgramTitle = title;
                this.showResetModal = true;
            },

            closeResetModal() {
                this.showResetModal = false;
                this.errorMessage = '';
                this.selectedEnrollmentId = null;
                this.selectedProgramTitle = '';
            },

            async submitResetProgram() {
                this.loading = true;
                this.errorMessage = '';
                try {
                    const response = await fetch("{{ route('runner.calendar.reset-plan') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            enrollment_id: this.selectedEnrollmentId
                        })
                    });

                    const data = await response.json();
                    if (response.ok && data.success) {
                        this.closeResetModal();
                        this.notify('Program berhasil direset ke Kantong Program.');
                        window.location.reload();
                    } else {
                        this.errorMessage = data.message || 'Gagal mereset program.';
                    }
                } catch (error) {
                    console.error('Error resetting program:', error);
                    this.errorMessage = 'Terjadi kesalahan sistem. Silakan coba lagi.';
                } finally {
                    this.loading = false;
                }
            }
        }
    }
</script>
@endsection
