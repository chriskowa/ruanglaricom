@extends('layouts.pacerhub', ['supportsLightTheme' => true])
@php
    $coachAvatar = ($program->coach && $program->coach->avatar)
        ? (str_starts_with($program->coach->avatar, 'http') ? $program->coach->avatar : asset('storage/' . ltrim($program->coach->avatar, '/')))
        : asset('images/profile/17.jpg');
@endphp

@section('title'){{ $seoTitle }}@endsection
@section('meta_title'){{ $seoTitle }}@endsection
@section('meta_description'){{ $seoDesc }}@endsection
@section('og_image'){{ $program->banner_url ?? $program->image_url ?? asset('images/product/program lari ruang lari.webp') }}@endsection

@push('styles')
<style>
    #chatbox-toggle {
        transition: bottom 0.3s ease-in-out, transform 0.3s ease;
    }
    @media (max-width: 1023px) {
        #chatbox-toggle {
            bottom: calc(1rem + env(safe-area-inset-bottom) + 4.5rem) !important;
            z-index: 40 !important;
        }
        #ph-chatbox {
            bottom: calc(1rem + env(safe-area-inset-bottom) + 8rem) !important;
            left: 1rem !important;
            right: 1rem !important;
            width: auto !important;
            z-index: 40 !important;
        }
    }
</style>
@endpush

@section('content')
<div class="rl27-page min-h-screen pt-0 pb-28 lg:pb-16">

    {{-- EDITORIAL MASTHEAD --}}
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('programs.index') }}">Program Lari</a>
                <span>/</span>
                <strong class="truncate max-w-[220px] sm:max-w-md">{{ $program->title }}</strong>
            </nav>

            <div class="flex flex-wrap items-center gap-2 mb-3">
                <span class="rl27-tool-tag-ink">{{ strtoupper($program->distance_target) }}</span>
                <span class="rl27-tool-tag-ink">{{ ucfirst($program->difficulty) }}</span>
                <span class="rl27-tool-tag-ink">{{ $program->duration_weeks }} Minggu</span>
                @if($program->isFree())
                    <span class="rl27-tool-tag-ink">Gratis</span>
                @endif
            </div>

            <div class="rl27-tool-masthead-grid">
                <div class="max-w-3xl">
                    <h1>{{ $program->title }}</h1>
                </div>
                <div class="flex items-center gap-3 text-xs text-slate-300">
                    <img src="{{ $coachAvatar }}" class="w-9 h-9 rounded-full object-cover border border-white/20" alt="Coach {{ $program->coach->name ?? 'Ruang Lari' }}">
                    <div>
                        <span class="rl27-mono text-[10px] text-slate-400 block">Disusun Oleh</span>
                        @if($program->coach)
                            <a href="{{ route('runner.profile.show', $program->coach->username ?? $program->coach->id) }}" class="font-bold text-white hover:underline">
                                Coach {{ $program->coach->name }}
                            </a>
                        @else
                            <span class="font-bold text-white">Coach RuangLari</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="rl27-container pt-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

            {{-- Left / Main Column (8 cols) --}}
            <div class="lg:col-span-8 space-y-6">

                {{-- Feature Cover & Quick Specs --}}
                <div class="rl27-tool-card space-y-5">
                    <div class="relative w-full aspect-[16/9] rounded-md overflow-hidden border border-[var(--rl27-line)]" style="background: var(--rl27-ink);">
                        <img src="{{ $program->banner_url ?? $program->image_url ?? asset('images/product/program lari ruang lari.webp') }}"
                             alt="{{ $program->title }}"
                             class="w-full h-full object-cover">
                    </div>

                    {{-- Rating & Meta Bar --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[var(--rl27-line)] text-xs sm:text-sm">
                        <div class="flex items-center gap-2">
                            @auth
                                @if(auth()->user()->role === 'runner')
                                    <form id="rating-form" action="{{ route('runner.programs.reviews.store', $program->id) }}" method="POST" class="flex text-amber-400">
                                        @csrf
                                        <input type="hidden" name="rating" value="0">
                                        @for($i = 1; $i <= 5; $i++)
                                            <svg data-value="{{ $i }}" class="rating-star w-4 h-4 {{ $i <= round($program->average_rating) ? 'fill-current' : 'text-slate-600' }} cursor-pointer hover:scale-110 transition-transform" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                        @endfor
                                    </form>
                                @else
                                    <div class="flex text-amber-400">
                                        @for($i = 1; $i <= 5; $i++)
                                            <svg class="w-4 h-4 {{ $i <= round($program->average_rating) ? 'fill-current' : 'text-slate-600' }}" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                        @endfor
                                    </div>
                                @endif
                            @endauth
                            @guest
                                <div class="flex text-amber-400">
                                    @for($i = 1; $i <= 5; $i++)
                                        <svg class="w-4 h-4 {{ $i <= round($program->average_rating) ? 'fill-current' : 'text-slate-600' }}" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                    @endfor
                                </div>
                            @endguest
                            <span class="font-mono font-bold" style="color: var(--rl27-text);">{{ number_format($program->average_rating ?: 5, 1) }}</span>
                            <span id="program-review-count" class="font-mono text-xs" style="color: var(--rl27-muted);">({{ $program->total_reviews }} ulasan)</span>
                        </div>

                        <span class="rl27-mono text-[11px]" style="color: var(--rl27-muted);">
                            {{ number_format($program->enrolled_count ?? 0) }} Pelari Terdaftar
                        </span>
                    </div>

                    {{-- Quick 4-Cell Telemetry Strip --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="rl27-surface-sub p-3 text-center">
                            <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Target Jarak</p>
                            <p class="text-sm font-bold mt-1 font-mono" style="color: var(--rl27-text);">{{ strtoupper($program->distance_target) }}</p>
                        </div>
                        <div class="rl27-surface-sub p-3 text-center">
                            <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Tingkat</p>
                            <p class="text-sm font-bold mt-1" style="color: var(--rl27-text);">{{ ucfirst($program->difficulty) }}</p>
                        </div>
                        <div class="rl27-surface-sub p-3 text-center">
                            <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Durasi</p>
                            <p class="text-sm font-bold mt-1 font-mono" style="color: var(--rl27-text);">{{ $program->duration_weeks }} Minggu</p>
                        </div>
                        <div class="rl27-surface-sub p-3 text-center">
                            <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Akses</p>
                            <p class="text-sm font-bold mt-1" style="color: var(--rl27-accent-text);">{{ $program->isFree() ? 'Gratis' : 'Sekali Bayar' }}</p>
                        </div>
                    </div>
                </div>

                {{-- About the Program --}}
                <div class="rl27-tool-card">
                    <div class="pb-3 mb-4 border-b border-[var(--rl27-line)]">
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">01 / Kurikulum</span>
                        <h2 class="text-lg font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                            Tentang Program
                        </h2>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14.5px; line-height: 1.75;">
                        {!! $program->description !!}
                    </div>
                </div>

                {{-- Preview Schedule --}}
                @if($program->program_json && isset($program->program_json['sessions']) && count($program->program_json['sessions']) > 0)
                <div class="rl27-tool-card">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-[var(--rl27-line)]">
                        <div>
                            <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">02 / Sampel Sesi</span>
                            <h2 class="text-lg font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                                Pratinjau Jadwal Latihan
                            </h2>
                        </div>
                        <span class="rl27-tool-row-tag">Minggu 1</span>
                    </div>

                    <div class="space-y-2.5">
                        @foreach(array_slice($program->program_json['sessions'], 0, 7) as $session)
                        <div class="flex items-center gap-3.5 p-3 rl27-surface-sub">
                            <div class="w-11 h-11 rounded border border-[var(--rl27-line)] flex flex-col items-center justify-center shrink-0" style="background: var(--rl27-card);">
                                <span class="rl27-mono text-[9px]" style="color: var(--rl27-muted);">Hari</span>
                                <span class="text-xs sm:text-sm font-bold font-mono" style="color: var(--rl27-text);">{{ $session['day'] ?? '-' }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="font-bold text-xs sm:text-sm truncate" style="color: var(--rl27-text);">{{ ucfirst(str_replace('_', ' ', $session['type'] ?? 'Run')) }}</h3>
                                <p class="text-xs line-clamp-1 mt-0.5" style="color: var(--rl27-secondary);">{{ $session['description'] ?? 'Tidak ada deskripsi' }}</p>
                            </div>
                            <div class="text-right shrink-0 font-mono">
                                <div class="text-xs font-bold" style="color: var(--rl27-text);">{{ $session['distance'] ?? '-' }} km</div>
                                <div class="text-[10px]" style="color: var(--rl27-muted);">{{ $session['duration'] ?? '-' }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Reviews Section --}}
                <div class="rl27-tool-card">
                    <div class="pb-3 mb-4 border-b border-[var(--rl27-line)]">
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">03 / Evaluasi</span>
                        <h2 class="text-lg font-bold mt-0.5" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                            Ulasan Pelari
                        </h2>
                    </div>

                    @auth
                    @if(auth()->user()->role === 'runner')
                    <div class="mb-6 p-4 rl27-surface-sub">
                        <form id="runner-review-form" action="{{ route('runner.programs.reviews.store', $program->id) }}" method="POST" class="space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-bold mb-1" style="color: var(--rl27-secondary);">Beri Rating</label>
                                    <select name="rating" class="rl27-tool-field cursor-pointer">
                                        @for($r = 5; $r >= 1; $r--)
                                            <option value="{{ $r }}">{{ $r }} Bintang</option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold mb-1" style="color: var(--rl27-secondary);">Komentar / Pengalaman</label>
                                    <textarea name="review" rows="2" class="rl27-tool-field py-2.5" style="min-height: 68px;" placeholder="Ceritakan pengalaman latihan Anda..."></textarea>
                                </div>
                            </div>
                            <div class="text-right">
                                <button type="submit" class="rl27-btn rl27-btn-primary" style="min-height: 38px; padding: 0 18px;">
                                    Kirim Ulasan
                                </button>
                            </div>
                        </form>
                    </div>
                    @endif
                    @endauth

                    @if($reviews->count() > 0)
                        <div class="space-y-4">
                            @foreach($reviews as $review)
                            <div class="flex gap-3 pb-4 border-b border-[var(--rl27-line)] last:border-b-0 last:pb-0">
                                <img src="{{ ($review->runner && $review->runner->avatar) ? asset('storage/' . $review->runner->avatar) : asset('images/profile/17.jpg') }}"
                                     class="w-9 h-9 rounded-full object-cover border border-[var(--rl27-line-strong)] shrink-0"
                                     alt="{{ $review->runner->name ?? 'Runner' }}">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-bold text-xs sm:text-sm" style="color: var(--rl27-text);">{{ $review->runner->name ?? 'Runner' }}</span>
                                        <span class="text-[11px] font-mono" style="color: var(--rl27-muted);">{{ $review->created_at->diffForHumans() }}</span>
                                    </div>
                                    <div class="flex text-amber-400 text-xs mb-1.5">
                                        @for($i = 1; $i <= 5; $i++)
                                            <i class="fas fa-star {{ $i <= $review->rating ? '' : 'opacity-25' }}"></i>
                                        @endfor
                                    </div>
                                    <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--rl27-secondary);">{{ $review->review }}</p>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        <div class="mt-4 pt-3 border-t border-[var(--rl27-line)]">
                            {{ $reviews->links() }}
                        </div>
                    @else
                        <div class="text-center py-6 text-xs sm:text-sm" style="color: var(--rl27-muted);">
                            <p>Belum ada ulasan untuk program ini. Jadilah pelari pertama yang membagikan ulasan.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right / Floating Sticky Sidebar (4 cols) --}}
            <div class="lg:col-span-4 rl27-sticky-aside space-y-5">

                {{-- Pricing & Enrollment Card --}}
                <div class="rl27-tool-card">
                    <div class="mb-5">
                        <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Total Biaya Program</p>
                        <p class="text-3xl font-bold mt-1 font-mono tabular-nums" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                            {{ $program->isFree() ? 'GRATIS' : 'Rp ' . number_format($program->price, 0, ',', '.') }}
                        </p>
                    </div>

                    @if($isEnrolled)
                        @if(isset($userEnrollment) && $userEnrollment->status === 'purchased')
                            <div class="bg-amber-500/10 border border-amber-500/30 rounded-md p-3 text-center mb-3">
                                <p class="text-amber-500 font-bold text-xs">
                                    Program Tersimpan di Program Bag
                                </p>
                            </div>
                            <a href="{{ route('runner.dashboard', ['activate_program' => $userEnrollment->id]) }}" class="rl27-btn rl27-btn-primary w-full mb-3">
                                Aktifkan / Pasang Program
                            </a>
                        @else
                            <div class="rl27-surface-sub p-3 text-center mb-3">
                                <p class="font-bold text-xs" style="color: var(--rl27-accent-text);">
                                    Program Sedang Aktif di Kalender
                                </p>
                            </div>
                            <a href="{{ route('runner.calendar') }}" class="rl27-btn rl27-btn-outline w-full mb-3">
                                Buka Jadwal Latihan
                            </a>
                        @endif
                    @else
                        @if($program->isFree())
                            <form action="{{ route('runner.programs.enroll-free', $program->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="rl27-btn rl27-btn-primary w-full mb-3">
                                    Ikuti Program Gratis
                                </button>
                            </form>
                        @else
                            @auth
                                @if(auth()->user()->role === 'runner')
                                    <form action="{{ route('marketplace.cart.add', $program->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="rl27-btn rl27-btn-primary w-full mb-3">
                                            Beli &amp; Checkout
                                        </button>
                                    </form>
                                @else
                                    <div class="text-center p-3 rl27-surface-sub mb-3">
                                        <p class="text-xs" style="color: var(--rl27-secondary);">Silakan login sebagai Runner untuk membeli program.</p>
                                    </div>
                                @endif
                            @endauth
                            @guest
                                <button type="button" onclick="openLoginModal()" class="rl27-btn rl27-btn-primary w-full mb-3">
                                    Login untuk Mengikuti
                                </button>
                            @endguest
                        @endif
                    @endif

                    <div class="text-center pt-3 border-t border-[var(--rl27-line)]">
                        <p class="text-xs" style="color: var(--rl27-muted);">Sinkronisasi langsung ke Kalender Latihan RuangLari</p>
                    </div>
                </div>

                {{-- Verified Coach Card --}}
                <div class="rl27-tool-card">
                    <h3 class="rl27-mono text-[10px] font-bold mb-3 pb-2.5 border-b border-[var(--rl27-line)]" style="color: var(--rl27-muted);">
                        Pelatih Program
                    </h3>
                    <div class="flex items-center gap-3.5 mb-4">
                        <img src="{{ $coachAvatar }}"
                             class="w-12 h-12 rounded-full object-cover border border-[var(--rl27-line-strong)]"
                             alt="Coach {{ $program->coach->name ?? 'Ruang Lari' }}">
                        <div>
                            <h4 class="font-bold text-sm sm:text-base" style="font-family: var(--rl27-display); color: var(--rl27-text);">{{ $program->coach->name ?? 'Coach RuangLari' }}</h4>
                            <p class="rl27-mono text-[10px] font-bold mt-0.5" style="color: var(--rl27-accent-text);">Coach Terverifikasi</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center border-y border-[var(--rl27-line)] py-3 mb-4">
                        <div>
                            <p class="text-sm font-bold font-mono" style="color: var(--rl27-text);">{{ $program->coach ? $program->coach->programs()->count() : 1 }}</p>
                            <p class="rl27-mono text-[9px]" style="color: var(--rl27-muted);">Program</p>
                        </div>
                        <div>
                            <p class="text-sm font-bold font-mono" style="color: var(--rl27-text);">{{ $program->coach ? \App\Models\ProgramEnrollment::whereHas('program', fn($q)=>$q->where('coach_id', $program->coach->id))->count() : 0 }}</p>
                            <p class="rl27-mono text-[9px]" style="color: var(--rl27-muted);">Atlet</p>
                        </div>
                        <div>
                            <p class="text-sm font-bold font-mono" style="color: var(--rl27-text);">{{ number_format($program->average_rating ?: 5, 1) }}</p>
                            <p class="rl27-mono text-[9px]" style="color: var(--rl27-muted);">Rating</p>
                        </div>
                    </div>

                    @if($program->coach)
                    <a href="{{ route('runner.profile.show', $program->coach->username ?? $program->coach->id) }}" class="rl27-btn rl27-btn-outline w-full" style="min-height: 40px;">
                        Lihat Profil Coach
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Solid Opaque Mobile Bottom Action Bar --}}
    <div class="lg:hidden fixed bottom-0 left-0 w-full border-t border-[var(--rl27-line)] px-4 py-3 z-40 pb-safe" style="background: var(--rl27-card);">
        <div class="flex items-center justify-between gap-3 max-w-lg mx-auto">
            <div>
                <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Total Biaya</p>
                <p class="text-base font-bold font-mono" style="color: var(--rl27-text);">
                    {{ $program->isFree() ? 'GRATIS' : 'Rp ' . number_format($program->price, 0, ',', '.') }}
                </p>
            </div>
            <div>
                @if($isEnrolled)
                    @if(isset($userEnrollment) && $userEnrollment->status === 'purchased')
                        <a href="{{ route('runner.dashboard', ['activate_program' => $userEnrollment->id]) }}" class="rl27-btn rl27-btn-primary" style="min-height: 40px; padding: 0 18px;">
                            Aktifkan Program
                        </a>
                    @else
                        <a href="{{ route('runner.calendar') }}" class="rl27-btn rl27-btn-outline" style="min-height: 40px; padding: 0 18px;">
                            Buka Kalender
                        </a>
                    @endif
                @else
                    @if($program->isFree())
                        <form action="{{ route('runner.programs.enroll-free', $program->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="rl27-btn rl27-btn-primary" style="min-height: 40px; padding: 0 18px;">
                                Ikuti Gratis
                            </button>
                        </form>
                    @else
                        @auth
                            @if(auth()->user()->role === 'runner')
                                <form action="{{ route('marketplace.cart.add', $program->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="rl27-btn rl27-btn-primary" style="min-height: 40px; padding: 0 18px;">
                                        Beli Sekarang
                                    </button>
                                </form>
                            @else
                                <span class="text-xs font-semibold px-2" style="color: var(--rl27-muted);">Khusus Runner</span>
                            @endif
                        @endauth
                        @guest
                            <button type="button" onclick="openLoginModal()" class="rl27-btn rl27-btn-primary" style="min-height: 40px; padding: 0 18px;">
                                Login
                            </button>
                        @endguest
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('rating-form');
    if (form) {
        var stars = form.querySelectorAll('.rating-star');
        var input = form.querySelector('input[name="rating"]');
        var countEl = document.getElementById('program-review-count');
        var token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        stars.forEach(function(star){
            star.addEventListener('click', function(){
                var value = parseInt(star.dataset.value);
                input.value = value;
                var fd = new FormData();
                fd.append('rating', value);
                if (token) fd.append('_token', token);
                fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    body: fd
                }).then(function(r){ return r.json(); }).then(function(data){
                    if (data && data.success) {
                        var rounded = parseInt(data.average_rating_rounded || Math.round(data.average_rating || value));
                        stars.forEach(function(s){
                            var v = parseInt(s.dataset.value);
                            if (v <= rounded) { s.classList.add('fill-current'); s.classList.remove('text-slate-600'); }
                            else { s.classList.remove('fill-current'); s.classList.add('text-slate-600'); }
                        });
                        if (countEl && typeof data.total_reviews !== 'undefined') {
                            countEl.textContent = '(' + data.total_reviews + ' ulasan)';
                        }
                    } else {
                        alert((data && data.message) ? data.message : 'Gagal menyimpan rating');
                    }
                }).catch(function(){ alert('Terjadi kesalahan'); });
            });
        });
    }

    var reviewForm = document.getElementById('runner-review-form');
    if (reviewForm) {
        var countEl2 = document.getElementById('program-review-count');
        var token2 = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        reviewForm.addEventListener('submit', function(e){
            e.preventDefault();
            var fd = new FormData(reviewForm);
            if (token2 && !fd.get('_token')) fd.append('_token', token2);
            fetch(reviewForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: fd
            }).then(function(r){ return r.json(); }).then(function(data){
                if (data && data.success) {
                    if (countEl2 && typeof data.total_reviews !== 'undefined') {
                        countEl2.textContent = '(' + data.total_reviews + ' ulasan)';
                    }
                    alert('Review berhasil disimpan');
                } else {
                    alert((data && data.message) ? data.message : 'Gagal menyimpan review');
                }
            }).catch(function(){ alert('Terjadi kesalahan'); });
        });
    }
});
</script>

<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@@graph": [
    {
      "@@type": "Product",
      "@@id": "{{ url('/programs/' . $program->slug) }}#product",
      "name": {!! json_encode($seoTitle) !!},
      "description": {!! json_encode(Str::limit(strip_tags($program->description), 200)) !!},
      "image": "{{ $program->image_url ?? $program->banner_url ?? asset('images/product/program lari ruang lari.webp') }}",
      "category": "Sports",
      "brand": {
        "@@type": "Brand",
        "name": "Ruang Lari"
      },
      "provider": {
        "@@type": "Person",
        "name": {!! json_encode($coachName) !!},
        "url": "{{ $program->coach ? route('runner.profile.show', $program->coach->username ?? $program->coach->id) : '#' }}"
      },
      "offers": {
        "@@type": "Offer",
        "url": "{{ url('/programs/' . $program->slug) }}",
        "priceCurrency": "IDR",
        "price": "{{ $program->price }}",
        "availability": "{{ $program->is_active ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock' }}"
      }
      @if($program->average_rating && $program->total_reviews > 0)
      ,"aggregateRating": {
        "@@type": "AggregateRating",
        "ratingValue": "{{ $program->average_rating }}",
        "reviewCount": "{{ $program->total_reviews }}"
      }
      @endif
      @if($reviews->count() > 0)
      ,"review": [
        @foreach($reviews as $rev)
        {
          "@@type": "Review",
          "author": {
            "@@type": "Person",
            "name": {!! json_encode($rev->runner->name ?? 'Runner') !!}
          },
          "datePublished": "{{ $rev->created_at->toIso8601String() }}",
          "reviewBody": {!! json_encode($rev->review) !!},
          "reviewRating": {
            "@@type": "Rating",
            "ratingValue": "{{ $rev->rating }}"
          }
        }{{ !$loop->last ? ',' : '' }}
        @endforeach
      ]
      @endif
    },
    {
      "@@type": "BreadcrumbList",
      "@@id": "{{ url('/programs/' . $program->slug) }}#breadcrumb",
      "itemListElement": [
        {
          "@@type": "ListItem",
          "position": 1,
          "name": "Home",
          "item": "{{ url('/') }}"
        },
        {
          "@@type": "ListItem",
          "position": 2,
          "name": "Programs",
          "item": "{{ url('/programs') }}"
        },
        {
          "@@type": "ListItem",
          "position": 3,
          "name": {!! json_encode($program->title) !!},
          "item": "{{ url('/programs/' . $program->slug) }}"
        }
      ]
    }
  ]
}
</script>
@endpush
