@php
    $effectiveStatus = $challenge->effective_status;
    $isJoined = in_array($challenge->id, $joinedChallengeIds ?? [], true);
    $canJoin = $challenge->isJoinOpen() && ! $isJoined;
    $coverUrl = $challenge->resolved_cover_url;
    $topPrize = $challenge->top_prize_label;
    $sponsors = $challenge->sponsors ?? collect();

    $statusBadgeClass = match ($effectiveStatus) {
        'active' => 'bg-rl-accent text-rl-accent-fg',
        default => 'bg-slate-950/90 text-white border border-slate-700',
    };
@endphp

<article class="group ch-discovery-card">
    <a href="{{ route('challenges.show', $challenge->slug) }}" class="block relative aspect-[16/10] bg-slate-950 overflow-hidden">
        @if($coverUrl)
            <img src="{{ $coverUrl }}"
                 alt="Cover {{ $challenge->title }}"
                 width="640"
                 height="400"
                 loading="lazy"
                 onerror="this.onerror=null;this.style.display='none';"
                 class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-[1.04] motion-reduce:transform-none">
        @else
            <div class="w-full h-full flex items-center justify-center bg-rl-surface-2 text-rl-muted">
                <span class="rl-heading text-3xl tracking-tight text-rl-secondary">{{ $challenge->target_label }}</span>
            </div>
        @endif

        <div class="absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-slate-950/90 via-slate-950/40 to-transparent pointer-events-none"></div>

        <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
            <span class="px-2.5 py-1 rounded text-[11px] font-bold uppercase tracking-wider {{ $statusBadgeClass }}">
                {{ $challenge->status_label }}
            </span>
            @if($challenge->is_featured)
                <span class="px-2 py-1 rounded bg-slate-950/90 border border-slate-700 text-[11px] font-bold text-white uppercase tracking-wider">
                    Unggulan
                </span>
            @endif
        </div>

        <div class="absolute bottom-3 left-3 right-3 flex items-end justify-between gap-2">
            <span class="px-2.5 py-1 rounded bg-slate-950/90 text-xs font-mono font-bold text-white tabular-nums">
                {{ $challenge->type_short_label }} &middot; {{ $challenge->target_label }}
            </span>
            @if($isJoined)
                <span class="px-2.5 py-1 rounded bg-rl-accent text-rl-accent-fg text-xs font-bold">Terdaftar</span>
            @endif
        </div>
    </a>

    <div class="p-5 flex-1 flex flex-col">
        <div class="flex items-center justify-between gap-2 text-xs font-mono tabular-nums text-rl-muted">
            <span>{{ $challenge->start_date?->timezone('Asia/Jakarta')->format('d M') }} &ndash; {{ $challenge->end_date?->timezone('Asia/Jakarta')->format('d M Y') }}</span>
            <span>{{ $challenge->duration_days }} Hari</span>
        </div>

        <h3 class="rl-heading text-xl text-rl-text mt-2 line-clamp-2 group-hover:text-rl-accent transition-colors duration-150">
            <a href="{{ route('challenges.show', $challenge->slug) }}" class="focus-visible:outline-none focus-visible:underline">
                {{ $challenge->title }}
            </a>
        </h3>

        @if($challenge->tagline)
            <p class="text-xs text-rl-secondary mt-1.5 line-clamp-2 leading-relaxed">
                {{ $challenge->tagline }}
            </p>
        @endif

        <div class="mt-4 pt-3.5 border-t border-rl-border grid grid-cols-2 gap-3">
            <div class="min-w-0">
                <div class="text-[11px] uppercase tracking-wider text-rl-muted font-semibold">Peserta</div>
                <div class="text-sm font-mono font-bold text-rl-text tabular-nums mt-0.5">{{ number_format($challenge->participants_count) }} pelari</div>
            </div>
            <div class="min-w-0">
                <div class="text-[11px] uppercase tracking-wider text-rl-muted font-semibold">Hadiah Utama</div>
                <div class="text-sm font-mono font-bold text-rl-text tabular-nums truncate mt-0.5">{{ $topPrize ?: 'Finisher Challenge' }}</div>
            </div>
        </div>

        @if($sponsors->isNotEmpty())
            <div class="mt-3.5 pt-3 border-t border-rl-border flex items-center gap-2 min-w-0">
                <span class="text-[11px] uppercase tracking-wider font-semibold text-rl-muted shrink-0">Sponsor</span>
                <div class="flex items-center gap-2 overflow-hidden">
                    @foreach($sponsors->take(3) as $sp)
                        @if($sp->resolved_logo_url)
                            <img src="{{ $sp->resolved_logo_url }}" alt="Logo {{ $sp->name }}" width="24" height="24" loading="lazy" class="h-5 w-auto max-w-[68px] object-contain rounded bg-rl-surface-2 px-1 py-0.5">
                        @else
                            <span class="text-xs text-rl-secondary font-medium truncate">{{ $sp->name }}</span>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mt-auto pt-4 flex items-center justify-between gap-3">
            <div class="text-xs font-mono tabular-nums text-rl-muted">
                @if($challenge->deposit_amount > 0)
                    Deposit <span class="text-rl-text font-semibold">Rp{{ number_format($challenge->deposit_amount, 0, ',', '.') }}</span>
                @else
                    <span class="text-rl-text font-semibold">Gratis</span>
                @endif
            </div>

            @if($canJoin)
                <a href="{{ route('challenges.show', ['slug' => $challenge->slug, 'open_join' => 1]) }}"
                   class="ch-btn ch-btn-primary !min-h-[40px] !px-4 !text-xs">
                    Join Sekarang <span class="ch-btn-arrow">&nearr;</span>
                </a>
            @else
                <a href="{{ route('challenges.show', $challenge->slug) }}"
                   class="ch-btn ch-btn-ghost !min-h-[40px] !px-4 !text-xs">
                    {{ $isJoined ? 'Lihat Progress' : 'Lihat Detail' }}
                </a>
            @endif
        </div>
    </div>
</article>
