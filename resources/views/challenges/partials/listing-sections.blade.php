@php
    $hasActiveFilter = ($filters['status'] ?? '') !== ''
        || ($filters['type'] ?? '') !== ''
        || ($filters['date_from'] ?? '') !== ''
        || ($filters['date_to'] ?? '') !== ''
        || ($filters['q'] ?? '') !== '';

    $activeCollection = $activeChallenges ? $activeChallenges->getCollection() : collect();
@endphp

@if($totalVisible === 0)
    <section class="rl-card px-6 py-16 text-center space-y-4">
        <h3 class="rl-heading text-xl text-rl-text">
            {{ $hasActiveFilter ? 'Tidak ada challenge yang cocok dengan filter ini.' : 'Belum ada challenge. Ikuti Instagram kami untuk update.' }}
        </h3>
        <p class="text-sm text-rl-secondary max-w-md mx-auto leading-relaxed">
            {{ $hasActiveFilter
                ? 'Coba ubah jenis challenge, rentang tanggal, atau kata kunci pencarian.'
                : 'Jadwal challenge lari terbaru komunitas Malang diumumkan lebih dulu di Instagram resmi RuangLari.' }}
        </p>
        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            @if($hasActiveFilter)
                <button type="button" data-reset-filters class="ch-btn ch-btn-ghost !min-h-[44px]">
                    Reset Filter
                </button>
            @endif
            <a href="https://instagram.com/ruanglari" target="_blank" rel="noopener noreferrer" class="ch-btn ch-btn-primary !min-h-[44px]">
                Ikuti @ruanglari di Instagram <span class="ch-btn-arrow">&nearr;</span>
            </a>
        </div>
    </section>
@else
    @if($activeChallenges && $activeCollection->isNotEmpty())
        <section class="space-y-5" aria-label="Daftar Challenge Aktif">
            <div class="flex items-baseline justify-between gap-4 border-b border-rl-border pb-3">
                <div>
                    <h3 class="rl-heading text-xl text-rl-text">Challenge Aktif</h3>
                    <p class="text-xs text-rl-muted mt-0.5">Terbuka untuk pendaftaran dan sinkronisasi progres langsung via Strava.</p>
                </div>
                <span class="text-xs font-mono font-bold tabular-nums text-rl-accent">{{ $activeChallenges->total() }} aktif</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($activeCollection as $challenge)
                    @include('challenges.partials.card', ['challenge' => $challenge, 'joinedChallengeIds' => $joinedChallengeIds])
                @endforeach
            </div>

            @if($activeChallenges->hasPages())
                <div class="pt-2 challenge-ajax-pagination">
                    {{ $activeChallenges->links() }}
                </div>
            @endif
        </section>
    @endif

    @if($archivedChallenges && $archivedChallenges->isNotEmpty())
        <!-- Archive Section: Compact Athletic Race Rows -->
        <section class="space-y-5 pt-4" aria-label="Arsip Challenge Selesai">
            <div class="flex items-baseline justify-between gap-4 border-b border-rl-border pb-3">
                <div>
                    <h3 class="rl-heading text-xl text-rl-text">Arsip Challenge Selesai</h3>
                    <p class="text-xs text-rl-muted mt-0.5">Rekam jejak challenge, finisher, dan leaderboard edisi sebelumnya.</p>
                </div>
                <span class="text-xs font-mono font-bold tabular-nums text-rl-muted">{{ $archivedChallenges->total() }} arsip</span>
            </div>

            <div class="rl-card divide-y divide-rl-border overflow-hidden">
                @foreach($archivedChallenges as $arch)
                    <a href="{{ route('challenges.show', $arch->slug) }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:px-5 hover:bg-rl-surface-2 transition-colors duration-150 group">
                        <div class="flex items-center gap-4 min-w-0">
                            <div class="w-20 aspect-[16/10] rounded bg-rl-surface-2 overflow-hidden shrink-0 border border-rl-border">
                                @if($arch->resolved_cover_url)
                                    <img src="{{ $arch->resolved_cover_url }}" alt="Cover {{ $arch->title }}" width="80" height="50" loading="lazy" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-xs font-mono text-rl-muted">{{ $arch->target_label }}</div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs font-mono text-rl-muted">
                                    <span class="text-rl-secondary font-semibold">{{ $arch->type_short_label }}</span>
                                    <span>&middot;</span>
                                    <span class="tabular-nums">{{ $arch->start_date?->timezone('Asia/Jakarta')->format('d M') }} &ndash; {{ $arch->end_date?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                                </div>
                                <h4 class="rl-heading text-base text-rl-text truncate mt-0.5 group-hover:text-rl-accent transition-colors duration-150">
                                    {{ $arch->title }}
                                </h4>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-6 shrink-0 pl-24 sm:pl-0">
                            <div class="text-left sm:text-right">
                                <div class="text-[11px] uppercase tracking-wider text-rl-muted font-semibold">Peserta</div>
                                <div class="text-sm font-mono font-bold text-rl-text tabular-nums">{{ number_format($arch->participants_count) }}</div>
                            </div>
                            <div class="text-left sm:text-right min-w-[100px]">
                                <div class="text-[11px] uppercase tracking-wider text-rl-muted font-semibold">Hadiah</div>
                                <div class="text-sm font-mono font-bold text-rl-text tabular-nums">{{ $arch->prize_pool_total > 0 ? 'Rp'.number_format($arch->prize_pool_total, 0, ',', '.') : 'Finisher' }}</div>
                            </div>
                            <span class="px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text group-hover:border-rl-accent group-hover:text-rl-accent transition-colors duration-150">
                                Hasil &rarr;
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            @if($archivedChallenges->hasPages())
                <div class="pt-2 challenge-ajax-pagination">
                    {{ $archivedChallenges->links() }}
                </div>
            @endif
        </section>
    @endif
@endif
