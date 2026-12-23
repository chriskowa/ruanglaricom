@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', $user->name . ' - Runner Profile')
@section('meta_title', $user->name . ' (@' . ($user->username ?? $user->id) . ') - Profile Pelari & Coach')
@section('meta_description', 'Profil dan performa lari ' . $user->name . ' (@' . ($user->username ?? $user->id) . ') di Ruang Lari. Lihat riwayat aktivitas, statistik komunitas, dan program latihan lari.')
@section('meta_keywords', $user->name . ', pelari indonesia, profil pelari, coach lari, ruang lari')

@push('styles')
<style>
    .rl-runner-profile {
        color: var(--rl-text);
        font-family: var(--rl-font-body, 'Inter', system-ui, sans-serif);
    }

    .rl-runner-profile h1,
    .rl-runner-profile h2,
    .rl-runner-profile h3,
    .rl-runner-profile h4,
    .rl-runner-profile h5 {
        font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);
        letter-spacing: -0.03em;
    }

    .rl-runner-profile .rl-mono {
        font-family: var(--rl-mono, 'JetBrains Mono', monospace);
        font-variant-numeric: tabular-nums;
    }

    .rl-runner-profile .no-scrollbar::-webkit-scrollbar {
        display: none;
    }
    .rl-runner-profile .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>
@endpush

@php
    $roleLabel = match($user->role) {
        'coach' => 'Coach',
        'eo' => 'Official EO',
        default => 'Runner',
    };
    $postsCount = $user->posts()->count();
    $followersCount = $user->followers()->count();
    $followingCount = $user->following()->count();
    $isFollowingUser = auth()->check() && auth()->id() !== $user->id ? auth()->user()->isFollowing($user) : false;
@endphp

@section('content')
<main class="rl-runner-profile min-h-screen bg-rl-bg pt-0 pb-16 px-4 sm:px-6 lg:px-8">
    <div class="max-w-6xl mx-auto">

        <!-- Header / Profile Banner -->
        <section class="bg-rl-surface border border-rl-border rounded-lg overflow-hidden mb-8">
            <div class="h-44 sm:h-56 bg-rl-surface-2 border-b border-rl-border relative overflow-hidden">
                @if($user->banner)
                    <img src="{{ asset('storage/' . $user->banner) }}" alt="Banner {{ $user->name }}" class="w-full h-full object-cover">
                @else
                    <div class="absolute inset-0 bg-rl-surface-2"></div>
                @endif
            </div>

            <div class="px-5 sm:px-7 pb-6 relative -mt-14 sm:-mt-16 flex flex-col md:flex-row md:items-end gap-5">
                <div class="relative shrink-0">
                    <div class="w-28 h-28 sm:w-36 sm:h-36 rounded-lg overflow-hidden border-2 border-rl-border bg-rl-surface">
                        <img loading="lazy" decoding="async" src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                    </div>
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text leading-tight">
                                    {{ $user->name }}
                                </h1>
                                <span class="px-2.5 py-0.5 rounded text-xs font-semibold bg-rl-accent text-rl-accent-fg">
                                    {{ $roleLabel }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs sm:text-sm text-rl-secondary mt-1.5">
                                @if($user->username)
                                    <span class="rl-mono text-rl-muted">{{ '@' . $user->username }}</span>
                                @endif

                                @if($user->city)
                                    <span class="text-rl-muted">&bull;</span>
                                    <span>{{ $user->city->name }}</span>
                                @endif

                                @if($user->gender)
                                    <span class="text-rl-muted">&bull;</span>
                                    <span class="capitalize">{{ $user->gender }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            @if($user->username)
                                <a href="{{ route('runlink.show', $user->username) }}"
                                   class="px-4 py-2.5 bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-rl-text rounded-md text-xs font-semibold transition-colors">
                                    RunLink {{ '@'.$user->username }}
                                </a>
                            @endif
                            @if(auth()->id() !== $user->id)
                                @if(auth()->check())
                                    <button type="button"
                                            id="profile-follow-btn"
                                            data-following="{{ $isFollowingUser ? '1' : '0' }}"
                                            data-follow-url="{{ route('follow', $user) }}"
                                            data-unfollow-url="{{ route('unfollow', $user) }}"
                                            class="px-5 py-2.5 rounded-md text-xs font-bold transition-colors {{ $isFollowingUser ? 'bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-rl-text' : 'bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg' }}">
                                        {{ $isFollowingUser ? 'Mengikuti' : '+ Ikuti' }}
                                    </button>

                                    @if(auth()->user()->role !== 'eo')
                                        <a href="{{ route('chat.show', $user) }}"
                                           class="px-4 py-2.5 bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-rl-text rounded-md text-xs font-semibold transition-colors">
                                            Kirim Pesan
                                        </a>
                                    @endif
                                @else
                                    <a href="{{ route('login') }}"
                                       class="px-5 py-2.5 bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg rounded-md text-xs font-bold transition-colors">
                                        Login untuk Ikuti
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('profile.show') }}"
                                   class="px-5 py-2.5 bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-rl-text rounded-md text-xs font-semibold transition-colors">
                                    Edit Profil
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            <!-- Left Column: Stats & Bio -->
            <div class="space-y-6">
                <!-- Community Stats -->
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6">
                    <h3 class="text-xs font-semibold text-rl-muted pb-3 mb-4 border-b border-rl-border">Statistik Komunitas</h3>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div>
                            <p class="rl-mono text-xl font-bold text-rl-text">{{ number_format($postsCount) }}</p>
                            <p class="text-xs text-rl-muted mt-0.5">Posts</p>
                        </div>
                        <div>
                            <p id="profile-followers-count" class="rl-mono text-xl font-bold text-rl-text">{{ number_format($followersCount) }}</p>
                            <p class="text-xs text-rl-muted mt-0.5">Followers</p>
                        </div>
                        <div>
                            <p class="rl-mono text-xl font-bold text-rl-text">{{ number_format($followingCount) }}</p>
                            <p class="text-xs text-rl-muted mt-0.5">Following</p>
                        </div>
                    </div>
                </div>

                @if($user->role === 'coach')
                @php
                    $coachPublishedPrograms = $user->programs()
                        ->where('is_published', true)
                        ->where('is_active', true)
                        ->where(function ($q) {
                            $q->whereNull('is_self_generated')->orWhere('is_self_generated', false);
                        })
                        ->where(function ($q) {
                            $q->whereNull('is_vdot_generated')->orWhere('is_vdot_generated', false);
                        })
                        ->latest()
                        ->get();
                @endphp
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6">
                    <h3 class="text-xs font-semibold text-rl-muted pb-3 mb-4 border-b border-rl-border">Statistik Pelatih</h3>
                    <div class="text-center pb-4">
                        <p class="rl-mono text-2xl font-bold text-rl-text">{{ $coachPublishedPrograms->count() }}</p>
                        <p class="text-xs text-rl-muted mt-0.5">Program Terbit</p>
                    </div>
                    @if($coachPublishedPrograms->isNotEmpty())
                    <div class="pt-4 border-t border-rl-border">
                        <h4 class="text-xs font-semibold text-rl-muted mb-3">Program Unggulan</h4>
                        <div class="space-y-2.5">
                            @foreach($coachPublishedPrograms->take(3) as $program)
                            <a href="{{ route('programs.show', $program->slug) }}" class="block p-3 rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border transition-colors">
                                <p class="text-sm font-semibold text-rl-text">{{ $program->title }}</p>
                                <p class="rl-mono text-xs text-rl-muted mt-1">{{ strtoupper($program->distance_target ?: 'General') }} &bull; {{ ucfirst($program->difficulty) }}</p>
                            </a>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Bio / Info -->
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6">
                    <h3 class="text-xs font-semibold text-rl-muted pb-3 mb-3 border-b border-rl-border">Tentang</h3>
                    @if($user->bio)
                        <p class="text-sm text-rl-secondary leading-relaxed">{{ $user->bio }}</p>
                    @else
                        <p class="text-sm text-rl-muted">Belum ada bio yang ditambahkan.</p>
                    @endif

                    <div class="mt-4 pt-4 border-t border-rl-border">
                        <div class="rl-mono text-xs text-rl-muted">
                            Bergabung {{ $user->created_at->format('M Y') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Coach Profile, Gallery & Activity -->
            <div class="lg:col-span-2 space-y-6">

                @if($user->role === 'coach')
                @php
                    $rawCerts = $user->certifications;
                    if (is_string($rawCerts)) {
                        $certs = json_decode($rawCerts, true) ?: array_filter(array_map('trim', explode(',', $rawCerts)));
                    } elseif (is_array($rawCerts)) {
                        $certs = $rawCerts;
                    } else {
                        $certs = [];
                    }
                    $certs = array_values(array_filter($certs));

                    $coachPrograms = $coachPublishedPrograms ?? collect();

                    $programSpecialties = $coachPrograms->pluck('distance_target')->filter()->unique()->map(function($dt) {
                        $dt = strtolower($dt);
                        if (in_array($dt, ['21k', 'hm', 'half_marathon'])) return 'Half Marathon Preparation';
                        if (in_array($dt, ['42k', 'fm', 'marathon'])) return 'Marathon Preparation';
                        if ($dt === '5k') return '5K / Speed Development';
                        if ($dt === '10k') return '10K Endurance';
                        return ucfirst($dt) . ' Training';
                    })->values();

                    $realReviews = \App\Models\ProgramReview::whereIn('program_id', $coachPrograms->pluck('id'))
                        ->with('runner')
                        ->latest()
                        ->take(5)
                        ->get();
                @endphp

                <!-- Coach Professional Profile Details -->
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6 space-y-6">
                    <div class="flex items-center justify-between gap-4 pb-4 border-b border-rl-border">
                        <div>
                            <h2 class="text-lg font-bold text-rl-text">Profil Pelatih Profesional</h2>
                            <p class="text-xs text-rl-secondary mt-0.5">Kualifikasi resmi, spesialisasi, dan program latihan</p>
                        </div>
                        @if(auth()->id() === $user->id)
                            <a href="{{ route('profile.show') }}" class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:bg-rl-surface-hover transition-colors">
                                Edit Lisensi
                            </a>
                        @endif
                    </div>

                    <!-- Certifications -->
                    <div>
                        <h4 class="text-xs font-semibold text-rl-muted mb-2.5">Sertifikasi &amp; Lisensi Resmi</h4>
                        @if(!empty($certs))
                            <div class="flex flex-wrap gap-2">
                                @foreach($certs as $cert)
                                    <span class="px-3 py-1.5 bg-rl-surface-2 text-rl-text border border-rl-border rounded text-xs rl-mono font-medium">
                                        {{ $cert }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div class="p-3.5 bg-rl-surface-2 border border-rl-border rounded-md">
                                <p class="text-xs text-rl-secondary">
                                    Belum ada sertifikasi resmi yang dilampirkan pada profil ini.
                                    @if(auth()->id() === $user->id)
                                        <a href="{{ route('profile.show') }}" class="font-semibold text-rl-text underline ml-1">Tambahkan di Pengaturan Profil &rarr;</a>
                                    @endif
                                </p>
                            </div>
                        @endif
                    </div>

                    <!-- Specialties -->
                    @if($programSpecialties->isNotEmpty())
                    <div>
                        <h4 class="text-xs font-semibold text-rl-muted mb-2.5">Spesialisasi Program Latihan</h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach($programSpecialties as $spec)
                                <span class="px-3 py-1.5 bg-rl-surface-2 text-rl-text border border-rl-border rounded text-xs font-medium">
                                    {{ $spec }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Experience & Coaching Bio -->
                    @if(!empty($user->coaching_experience) || !empty($user->bio))
                    <div>
                        <h4 class="text-xs font-semibold text-rl-muted mb-1.5">Pengalaman &amp; Pendekatan Melatih</h4>
                        <p class="text-sm text-rl-secondary leading-relaxed">
                            {{ $user->coaching_experience ?? $user->bio }}
                        </p>
                    </div>
                    @endif

                    <!-- Race Portfolio -->
                    @if($user->is_pacer && $user->pacerProfile && !empty($user->pacerProfile->race_portfolio))
                    <div>
                        <h4 class="text-xs font-semibold text-rl-muted mb-2.5">Portofolio Race &amp; Pacing</h4>
                        <ul class="space-y-1.5 text-sm text-rl-secondary">
                            @foreach($user->pacerProfile->race_portfolio as $race)
                                <li class="flex items-start gap-2">
                                    <span class="rl-mono text-xs text-rl-muted mt-0.5">&bull;</span>
                                    <span>{{ $race }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <!-- Personal Bests (PB) -->
                    @if($user->pb_5k || $user->pb_10k || $user->pb_hm || $user->pb_fm)
                    <div>
                        <h4 class="text-xs font-semibold text-rl-muted mb-2.5">Personal Bests (PB)</h4>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @if($user->pb_5k)
                            <div class="bg-rl-surface-2 rounded-md p-3 border border-rl-border text-center">
                                <p class="text-xs text-rl-muted font-semibold">5K</p>
                                <p class="rl-mono text-sm font-bold text-rl-text mt-1">{{ $user->pb_5k }}</p>
                            </div>
                            @endif
                            @if($user->pb_10k)
                            <div class="bg-rl-surface-2 rounded-md p-3 border border-rl-border text-center">
                                <p class="text-xs text-rl-muted font-semibold">10K</p>
                                <p class="rl-mono text-sm font-bold text-rl-text mt-1">{{ $user->pb_10k }}</p>
                            </div>
                            @endif
                            @if($user->pb_hm)
                            <div class="bg-rl-surface-2 rounded-md p-3 border border-rl-border text-center">
                                <p class="text-xs text-rl-muted font-semibold">Half Marathon</p>
                                <p class="rl-mono text-sm font-bold text-rl-text mt-1">{{ $user->pb_hm }}</p>
                            </div>
                            @endif
                            @if($user->pb_fm)
                            <div class="bg-rl-surface-2 rounded-md p-3 border border-rl-border text-center">
                                <p class="text-xs text-rl-muted font-semibold">Marathon</p>
                                <p class="rl-mono text-sm font-bold text-rl-text mt-1">{{ $user->pb_fm }}</p>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Real Verified Reviews -->
                    @if($realReviews->isNotEmpty())
                    <div>
                        <h4 class="text-xs font-semibold text-rl-muted mb-3">Ulasan Peserta Program</h4>
                        <div class="space-y-3">
                            @foreach($realReviews as $rev)
                                <div class="bg-rl-surface-2 p-4 border border-rl-border rounded-md space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-rl-text">{{ $rev->runner?->name ?? 'Pelari' }}</span>
                                        <span class="rl-mono text-xs font-semibold text-rl-text">{{ (int) $rev->rating }}/5</span>
                                    </div>
                                    <p class="text-xs sm:text-sm text-rl-secondary leading-relaxed">
                                        "{{ $rev->review }}"
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Active Created Programs -->
                    @if($coachPrograms->isNotEmpty())
                    <div>
                        <h4 class="text-xs font-semibold text-rl-muted mb-3">Program Latihan yang Dibuat</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                            @foreach($coachPrograms as $p)
                                <div class="bg-rl-surface-2 hover:bg-rl-surface-hover p-4 border border-rl-border rounded-md flex flex-col justify-between transition-colors">
                                    <div>
                                        <span class="px-2 py-0.5 rounded bg-rl-surface text-xs rl-mono font-semibold text-rl-secondary border border-rl-border">
                                            {{ strtoupper($p->distance_target ?: 'GENERAL') }}
                                        </span>
                                        <h5 class="text-sm font-bold text-rl-text mt-2.5 mb-1">
                                            <a href="{{ route('programs.show', $p->slug) }}" class="hover:underline">{{ $p->title }}</a>
                                        </h5>
                                        <p class="text-xs text-rl-muted mb-3">{{ $p->duration_weeks }} Minggu &bull; {{ $p->sessions_per_week }} Sesi/Minggu</p>
                                    </div>
                                    <div class="flex items-center justify-between mt-2 pt-2.5 border-t border-rl-border">
                                        <span class="rl-mono text-sm font-bold text-rl-text">
                                            {{ $p->price > 0 ? 'Rp ' . number_format($p->price, 0, ',', '.') : 'GRATIS' }}
                                        </span>
                                        <a href="{{ route('programs.show', $p->slug) }}" class="text-xs font-semibold text-rl-text hover:underline">
                                            Detail Program &rarr;
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                </div>
                @endif

                <!-- Gallery Carousel -->
                @if($user->profile_images && count($user->profile_images) > 0)
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6">
                    <h3 class="text-xs font-semibold text-rl-muted mb-4">Galeri Foto</h3>
                    <div class="flex overflow-x-auto gap-3.5 no-scrollbar snap-x snap-mandatory pb-1">
                        @foreach($user->profile_images as $image)
                            <div class="flex-none w-44 h-44 rounded-lg overflow-hidden border border-rl-border bg-rl-surface-2 snap-center">
                                <img src="{{ asset('storage/' . $image) }}" alt="Galeri {{ $user->name }}" loading="lazy" class="w-full h-full object-cover">
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Recent Posts -->
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6">
                    <h3 class="text-base font-bold text-rl-text pb-3 mb-4 border-b border-rl-border">Aktivitas Terbaru</h3>
                    <div class="space-y-4">
                        @forelse($user->posts()->latest()->take(5)->get() as $post)
                            <article class="bg-rl-surface-2 border border-rl-border rounded-lg p-4">
                                <div class="flex items-start gap-3.5">
                                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-10 h-10 rounded-full object-cover border border-rl-border shrink-0">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <h4 class="text-sm font-bold text-rl-text truncate">{{ $user->name }}</h4>
                                            <span class="rl-mono text-xs text-rl-muted shrink-0">{{ $post->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="text-sm text-rl-secondary mt-1.5 leading-relaxed whitespace-pre-wrap">{{ $post->content }}</p>
                                        @if($post->images && count($post->images) > 0)
                                            <div class="mt-3 grid grid-cols-3 gap-2">
                                                @foreach(array_slice($post->images, 0, 3) as $img)
                                                    <img src="{{ asset('storage/' . $img) }}" alt="Aktivitas {{ $user->name }}" loading="lazy" class="rounded-md h-24 w-full object-cover border border-rl-border">
                                                @endforeach
                                            </div>
                                        @endif
                                        <div class="mt-3 rl-mono flex items-center gap-4 text-xs text-rl-muted">
                                            <span>{{ $post->likes_count }} Suka</span>
                                            <span>{{ $post->comments_count }} Komentar</span>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="py-8 text-center text-sm text-rl-muted">
                                Belum ada aktivitas terbaru.
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>

    </div>
</main>
@endsection

@push('scripts')
<script>
    (function() {
        const followBtn = document.getElementById('profile-follow-btn');
        if (!followBtn) return;

        followBtn.addEventListener('click', async function() {
            if (followBtn.disabled) return;
            const isFollowing = followBtn.dataset.following === '1';
            const url = isFollowing ? followBtn.dataset.unfollowUrl : followBtn.dataset.followUrl;
            const followersEl = document.getElementById('profile-followers-count');

            followBtn.disabled = true;
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json',
                    },
                });
                if (res.ok) {
                    const nextState = !isFollowing;
                    followBtn.dataset.following = nextState ? '1' : '0';
                    followBtn.textContent = nextState ? 'Mengikuti' : '+ Ikuti';
                    followBtn.className = nextState
                        ? 'px-5 py-2.5 rounded-md text-xs font-bold transition-colors bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-rl-text'
                        : 'px-5 py-2.5 rounded-md text-xs font-bold transition-colors bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg';

                    if (followersEl) {
                        const current = parseInt(followersEl.textContent.replace(/[^0-9]/g, ''), 10) || 0;
                        followersEl.textContent = Math.max(0, current + (nextState ? 1 : -1)).toLocaleString('en-US');
                    }
                }
            } finally {
                followBtn.disabled = false;
            }
        });
    })();
</script>

@php
    $schemaPerson = [
        "@type" => "Person",
        "name" => $user->name,
        "identifier" => (string)($user->username ?: $user->id),
        "image" => $user->avatar_url,
        "description" => $user->bio ?: ($user->role === 'coach' ? 'Coach Lari Komunitas Ruang Lari' : 'Pelari Komunitas Ruang Lari'),
        "jobTitle" => ($user->role === 'coach' ? 'Running Coach' : 'Athlete / Runner'),
    ];
    if ($user->city) {
        $schemaPerson["address"] = [
            "@type" => "PostalAddress",
            "addressLocality" => $user->city->name,
            "addressCountry" => "ID"
        ];
    }
    $schema = [
        "@context" => "https://schema.org",
        "@graph" => [
            [
                "@type" => "ProfilePage",
                "@id" => route('runner.profile.show', $user->username ?: $user->id) . '#webpage',
                "url" => route('runner.profile.show', $user->username ?: $user->id),
                "name" => $user->name . ' - Profil Pelari & Atlet | Ruang Lari',
                "description" => $user->bio ?: ('Profil performa lari ' . $user->name . ' di platform Ruang Lari.'),
                "mainEntity" => $schemaPerson
            ]
        ]
    ];
@endphp
<script type="application/ld+json">
{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
