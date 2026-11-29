@forelse($events as $event)
@php
    $regStatus = 'Ditutup';
    $regClass = 'bg-rose-950 text-rose-300 border-rose-800';
    $now = now();
    if ($event->registration_open_at && $now < $event->registration_open_at) {
        $regStatus = 'Segera Dibuka';
        $regClass = 'bg-sky-950 text-sky-300 border-sky-800';
    } elseif ($event->registration_close_at && $now > $event->registration_close_at) {
        $regStatus = 'Ditutup';
        $regClass = 'bg-rose-950 text-rose-300 border-rose-800';
    } else {
        $regStatus = 'Dibuka';
        $regClass = 'bg-slate-950 text-lime-400 border-lime-500/40';
    }

    $cityName = $event->city ? $event->city->name : null;
    $venueName = $event->location_name;
    $locationDisplay = $cityName;
    if ($venueName && $cityName && !str_contains(strtolower($venueName), strtolower($cityName))) {
        $locationDisplay = $venueName . ', ' . $cityName;
    } elseif ($venueName) {
        $locationDisplay = $venueName;
    } elseif (!$locationDisplay) {
        $locationDisplay = 'Indonesia';
    }
@endphp
<article class="bg-slate-900 border border-slate-800 rounded-lg p-4 sm:p-5 hover:border-slate-700 transition-colors duration-150 group event-card">
    <div class="event-card-inner flex flex-col md:flex-row gap-4 sm:gap-5 md:items-center">
        <!-- Event Thumbnail with Date Badge -->
        <a href="{{ $event->public_url }}" class="event-card-thumb relative block flex-shrink-0 w-full md:w-44 h-40 md:h-28 rounded-md overflow-hidden border border-slate-800 bg-slate-950">
            <img src="{{ $event->getHeroImageUrl() ?: asset('images/hero/jadwal-lari.webp') }}"
                 alt="{{ $event->name }}"
                 class="w-full h-full object-cover"
                 loading="lazy">

            <div class="absolute top-2 left-2 bg-slate-950 border border-slate-800 rounded px-2 py-1 text-center min-w-[44px]">
                <span class="block text-[10px] font-bold text-slate-300 uppercase tracking-wider leading-none">{{ $event->event_date->translatedFormat('M') }}</span>
                <span class="block text-base font-extrabold font-mono text-lime-400 leading-none mt-0.5">{{ $event->event_date->format('d') }}</span>
            </div>
        </a>

        <!-- Info -->
        <div class="event-card-body flex-grow space-y-2 min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-2 py-0.5 rounded text-[11px] font-semibold border {{ $regClass }}">
                    {{ $regStatus }}
                </span>
                @if($event->is_featured)
                    <span class="px-2 py-0.5 rounded text-[11px] font-bold bg-lime-400 text-slate-950">
                        Pilihan
                    </span>
                @endif
                @if($event->raceType)
                    <span class="text-xs text-slate-300 font-medium">
                        {{ $event->raceType->name }}
                    </span>
                @endif
            </div>

            <a href="{{ $event->public_url }}" class="block group-hover:text-lime-400 transition-colors duration-150">
                <h3 class="text-base sm:text-lg font-bold text-white group-hover:text-lime-400 transition-colors duration-150 leading-snug">
                    {{ $event->name }}
                </h3>
            </a>

            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs sm:text-sm text-slate-300">
                <span class="font-mono text-slate-200">{{ $event->event_date->translatedFormat('d M Y') }}</span>
                <span class="text-slate-500">&bull;</span>
                <button type="button" onclick="if(window.focusEventOnMap) window.focusEventOnMap({{ $event->id }})" class="text-slate-200 hover:text-lime-400 transition-colors text-left cursor-pointer" title="Lihat di Peta">
                    {{ $locationDisplay }}
                </button>
                @if($event->start_time)
                    <span class="text-slate-500">&bull;</span>
                    <span class="font-mono text-slate-300">{{ $event->start_time->format('H:i') === '00:00' ? '05:00' : $event->start_time->format('H:i') }} WIB</span>
                @endif
            </div>

            @if($event->raceDistances->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                    @foreach($event->raceDistances as $distance)
                        <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-[11px] font-medium text-slate-200">
                            {{ $distance->name }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Action -->
        <div class="event-card-actions flex items-center md:self-center shrink-0 w-full md:w-auto mt-1 md:mt-0">
            <a href="{{ $event->public_url }}" class="w-full md:w-auto min-h-[42px] inline-flex items-center justify-center px-4 rounded-md bg-slate-100 hover:bg-lime-400 text-slate-950 font-bold text-xs sm:text-sm transition-colors duration-150">
                Detail Event
            </a>
        </div>
    </div>
</article>
@empty
<div class="text-center py-14 px-5 bg-slate-900 rounded-lg border border-slate-800">
    <h3 class="text-base font-bold text-white mb-1.5">Belum Ada Event yang Cocok</h3>
    <p class="text-slate-300 text-sm max-w-md mx-auto">Coba ubah rentang tanggal, kota, kategori jarak, atau kata kunci pencarian Anda.</p>
    <button type="button"
            onclick="if(window.resetEventFilters) window.resetEventFilters()"
            class="mt-4 min-h-[42px] inline-flex items-center justify-center px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs sm:text-sm transition cursor-pointer">
        Reset Semua Filter
    </button>
</div>
@endforelse
