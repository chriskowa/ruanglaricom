@forelse($events as $event)
@php
    $now = now();
    $regStatus = 'Dibuka';
    $regBadgeClass = 'bg-rl-accent text-rl-accent-fg';
    if ($event->event_date && $event->event_date->lt($now->copy()->startOfDay())) {
        $regStatus = 'Selesai';
        $regBadgeClass = 'bg-rl-surface-2 text-rl-muted border border-rl-border';
    } elseif ($event->registration_open_at && $now < $event->registration_open_at) {
        $regStatus = 'Segera Dibuka';
        $regBadgeClass = 'bg-rl-surface-2 text-rl-text border border-rl-border-strong';
    } elseif ($event->registration_close_at && $now > $event->registration_close_at) {
        $regStatus = 'Ditutup';
        $regBadgeClass = 'bg-rose-950 text-rose-100 border border-rose-800';
    }

    $cityName = $event->city ? $event->city->name : null;
    $venueName = $event->location_name;
    $locationDisplay = $cityName;
    if ($venueName && $cityName && ! str_contains(strtolower($venueName), strtolower($cityName))) {
        $locationDisplay = $venueName . ', ' . $cityName;
    } elseif ($venueName) {
        $locationDisplay = $venueName;
    } elseif (! $locationDisplay) {
        $locationDisplay = 'Indonesia';
    }

    $distances = $event->raceDistances->isNotEmpty()
        ? $event->raceDistances->pluck('name')
        : ($event->categories ? $event->categories->pluck('name') : collect());
    $cover = $event->getHeroImageUrl() ?: asset('images/hero/jadwal-lari.webp');

    $plainShort = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($event->short_description ?? '')))));
    $plainFull = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($event->full_description ?? '')))));
    $rawSnippet = $plainShort !== '' ? $plainShort : $plainFull;
    $excerptText = $rawSnippet !== '' ? \Illuminate\Support\Str::limit($rawSnippet, 150, '...') : '';
@endphp

<article class="rl27-event-row group">
    {{-- Thumbnail --}}
    <a href="{{ $event->public_url }}" class="rl27-event-row-img block">
        <img src="{{ $cover }}"
             alt="{{ $event->name }}"
             loading="lazy"
             width="376"
             height="260"
             onerror="this.onerror=null; this.src='{{ asset('images/hero/jadwal-lari.webp') }}';">
        @if($event->raceType)
            <span class="absolute left-2.5 bottom-2.5 px-2 py-1 rounded text-[10px] rl27-mono font-bold" style="background: var(--rl27-hero-accent); color: var(--rl27-hero-accent-fg);">
                {{ $event->raceType->name }}
            </span>
        @endif
        @if($event->is_featured)
            <span class="absolute right-2.5 top-2.5 px-2 py-0.5 rounded text-[10px] rl27-mono font-bold" style="background: var(--rl27-orange); color: #101713;">
                Pilihan
            </span>
        @endif
    </a>

    {{-- Bold Day / Month Column --}}
    <div class="rl27-event-row-date">
        <strong>{{ $event->event_date ? $event->event_date->format('d') : '--' }}</strong>
        <span>{{ $event->event_date ? $event->event_date->translatedFormat('M Y') : 'TBA' }}</span>
    </div>

    {{-- Main Event Metadata & CTA --}}
    <div class="min-w-0 flex flex-col justify-between py-1">
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] rl27-mono">
                <span class="text-rl-muted truncate">{{ $cityName ?: 'Indonesia' }}</span>
                <span class="px-2 py-0.5 rounded font-bold {{ $regBadgeClass }}">{{ $regStatus }}</span>
            </div>

            <h3 class="mt-2 text-lg sm:text-xl font-bold text-rl-text leading-snug group-hover:text-rl-accent transition-colors" style="font-family: var(--rl27-display);">
                <a href="{{ $event->public_url }}">{{ $event->name }}</a>
            </h3>

            <p class="mt-1 text-xs text-rl-secondary truncate">
                {{ $locationDisplay }}
                @if($event->start_time)
                    &middot; <span class="font-mono">{{ $event->start_time->format('H:i') === '00:00' ? '05:00' : $event->start_time->format('H:i') }} WIB</span>
                @endif
            </p>

            @if($excerptText !== '')
                <p class="mt-2 text-xs text-rl-muted leading-relaxed line-clamp-2">
                    {{ $excerptText }}
                </p>
            @endif
        </div>

        <div class="mt-4 pt-3 border-t border-rl-border flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-1.5">
                @forelse($distances->take(5) as $dist)
                    <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] rl27-mono text-rl-text">
                        {{ $dist }}
                    </span>
                @empty
                    <span class="text-[11px] text-rl-muted">Cek kategori di halaman detail</span>
                @endforelse
            </div>

            <a href="{{ $event->public_url }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-md border border-rl-border-strong bg-rl-surface-2 hover:bg-rl-accent hover:text-rl-accent-fg hover:border-rl-accent text-xs font-bold text-rl-text transition-colors shrink-0">
                Detail &nearr;
            </a>
        </div>
    </div>
</article>
@empty
<div class="rounded-lg border border-rl-border bg-rl-surface p-12 text-center space-y-3">
    <div class="rl27-mono text-[11px] text-rl-muted">KOSONG</div>
    <h3 class="text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">Belum Ada Event yang Cocok</h3>
    <p class="text-sm text-rl-secondary max-w-md mx-auto">
        Coba ubah rentang tanggal, kota, kategori jarak, atau kata kunci pencarian Anda.
    </p>
    <div class="pt-2">
        <button type="button"
                onclick="if(window.resetEventFilters) window.resetEventFilters()"
                class="rl27-btn rl27-btn-primary !min-h-[42px] !text-xs">
            Reset Semua Filter
        </button>
    </div>
</div>
@endforelse
