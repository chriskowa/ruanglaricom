@php
    $proofLabel = $proofLabel ?? 'Digerakkan oleh komunitas pelari RuangLari';
    $proofMetrics = $proofMetrics ?? [];
    $marqueeSponsors = $marqueeSponsors ?? collect();
    $highlights = $highlights ?? [];
    $sponsorCtaUrl = $sponsorCtaUrl ?? 'https://wa.me/6281234567890';
    $showSponsorPlaceholder = $showSponsorPlaceholder ?? false;
@endphp

<section class="ch-proof" aria-label="Statistik komunitas dan sponsor">
    <div class="ch-container">
        <div class="ch-proof-top ch-reveal">
            <div class="ch-proof-label">{{ $proofLabel }}</div>
            @if(! empty($proofMetrics))
                <div class="ch-proof-numbers">
                    @foreach($proofMetrics as $metric)
                        <div class="ch-proof-number">
                            <strong>{{ $metric['value'] }}</strong>
                            <span>{{ $metric['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if($marqueeSponsors->isNotEmpty())
            <div class="ch-proof-logos ch-reveal ch-delay-1" aria-label="Sponsor dan mitra challenge">
                <div class="ch-logo-track">
                    @for($loopCopy = 0; $loopCopy < 2; $loopCopy++)
                        @foreach($marqueeSponsors as $sp)
                            <div class="ch-logo-item" @if($loopCopy === 1) aria-hidden="true" @endif>
                                @if($sp->resolved_logo_url)
                                    <img src="{{ $sp->resolved_logo_url }}" alt="Logo {{ $sp->name }}" loading="lazy">
                                @endif
                                <span>{{ strtoupper($sp->name) }}</span>
                            </div>
                        @endforeach
                    @endfor
                </div>
            </div>
        @elseif($showSponsorPlaceholder)
            <div class="ch-reveal ch-delay-1 rounded-md border border-dashed border-rl-border-strong bg-rl-surface px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs sm:text-sm text-rl-secondary">
                    Slot sponsor masih terbuka untuk brand olahraga, nutrisi, dan komunitas lari.
                </div>
                <a href="{{ $sponsorCtaUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-rl-accent hover:underline">
                    Jadi sponsor challenge ini &rarr; hubungi kami
                </a>
            </div>
        @endif

        @if(! empty($highlights))
            <div class="ch-highlights ch-reveal ch-delay-2">
                <div class="ch-highlight-intro">
                    <span class="ch-eyebrow">Di balik setiap kilometer</span>
                    <p>Setiap progres punya cerita.<br><strong>Semua capaian tercatat nyata.</strong></p>
                </div>
                @foreach($highlights as $hl)
                    <article class="ch-highlight-person">
                        @if(! empty($hl['avatar']))
                            <img src="{{ $hl['avatar'] }}" alt="Avatar {{ $hl['name'] }}" loading="lazy">
                        @else
                            <span class="ch-avatar-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($hl['name'] ?? 'R', 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <strong>{{ $hl['name'] }}</strong>
                            <span>{{ $hl['subtitle'] }}</span>
                        </div>
                        <b>{{ $hl['metric'] }}</b>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
