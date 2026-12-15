@php
    $benefits = $benefits ?? [];
    $eyebrow = $eyebrow ?? 'Lebih dari sekadar jarak';
    $titlePrefix = $titlePrefix ?? 'Bukan cuma';
    $titleAccent = $titleAccent ?? 'kilometer.';
    $subtitle = $subtitle ?? 'Target angka hanyalah pemicu. Kebiasaan, disiplin, dan energi komunitasnya yang bertahan jauh setelah garis finis.';
@endphp

@if(! empty($benefits))
<section class="ch-section" id="why-join">
    <div class="ch-container">
        <div class="ch-section-head ch-reveal">
            <div>
                <span class="ch-eyebrow">{{ $eyebrow }}</span>
                <h2>{{ $titlePrefix }}<br><span class="ch-orange">{{ $titleAccent }}</span></h2>
            </div>
            <p>{{ $subtitle }}</p>
        </div>

        <div class="ch-benefits-grid">
            @foreach($benefits as $bIdx => $item)
                @php
                    $icon = $item['icon'] ?? 'consistency';
                @endphp
                <article class="ch-benefit ch-reveal ch-delay-{{ min(3, $bIdx) }}">
                    <div class="ch-benefit-icon" aria-hidden="true">
                        @if($icon === 'fitness')
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M12 21s-7-4.35-7-10.2A4.1 4.1 0 0 1 12 8.4a4.1 4.1 0 0 1 7 2.4C19 16.65 12 21 12 21Z" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M12 4V2m-8 7H2m20 0h-2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        @elseif($icon === 'accountable')
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M12 3v18M5 8h14M7 8l-3 7h6L7 8Zm10 0-3 7h6l-3-7Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        @elseif($icon === 'community')
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-5A4.5 4.5 0 0 0 2 18.5V20m7-9a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm8-7.5a4 4 0 0 1 0 7.7M22 20v-1.5a4.5 4.5 0 0 0-3.5-4.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M4 13.5 9 18l11-12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M4 5h5M4 9h3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            </svg>
                        @endif
                    </div>
                    <h3>{{ $item['title'] }}</h3>
                    <p>{{ $item['description'] }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
