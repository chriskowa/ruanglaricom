@php
    $rewardCards = $landingData['reward_items'] ?? [];
    $hasAnySponsor = $sponsorsByTier['utama']->isNotEmpty()
        || $sponsorsByTier['pendukung']->isNotEmpty()
        || $sponsorsByTier['mitra']->isNotEmpty();
    $contactLink = $landingData['contact_whatsapp'] ?: 'https://wa.me/6281234567890';
@endphp

<section class="ch-section ch-rewards-section" id="rewards">
    <div class="ch-container">
        <div class="ch-section-head ch-reveal">
            <div>
                <span class="ch-eyebrow">Diraih lewat konsistensi</span>
                <h2>Bukti atas setiap<br>kilometer <span class="ch-orange">yang kamu tempuh.</span></h2>
            </div>
            <p>
                @if($challenge->prize_pool_total > 0)
                    Total pool hadiah <strong class="text-rl-text font-mono">Rp{{ number_format($challenge->prize_pool_total, 0, ',', '.') }}</strong> bersama dukungan sponsor dan sistem verifikasi transparan.
                @else
                    Setiap garis finis menyimpan cerita. Bawa pulang pengakuan resmi atas konsistensi dan komitmenmu.
                @endif
            </p>
        </div>

        @if(! empty($rewardCards))
            <div class="ch-rewards-grid">
                @foreach(array_slice($rewardCards, 0, 4) as $rIdx => $card)
                    @php
                        $isBig = $rIdx === 0;
                        $visual = $card['visual'] ?? 'badge';
                        $customImg = $card['resolved_image_url'] ?? null;
                    @endphp
                    <article class="ch-reward-card {{ $isBig ? 'is-featured' : '' }} ch-reveal ch-delay-{{ min(3, $rIdx) }}">
                        <span class="ch-reward-tag">{{ $card['tag'] ?: 'Finisher Reward' }}</span>
                        <h3>{{ $card['title'] }}</h3>
                        <p>{{ $card['description'] }}</p>

                        @if($customImg)
                            <img src="{{ $customImg }}" alt="{{ $card['title'] }}" class="ch-reward-custom-img" loading="lazy">
                        @elseif($visual === 'medal')
                            <svg class="ch-medal-art" viewBox="0 0 240 270" fill="none" aria-hidden="true">
                                <defs>
                                    <linearGradient id="chRibbon" x1="0" y1="0" x2="1" y2="1">
                                        <stop stop-color="var(--ch-accent)"/>
                                        <stop offset="1" stop-color="#1e293b"/>
                                    </linearGradient>
                                    <linearGradient id="chGold" x1="0" y1="0" x2="1" y2="1">
                                        <stop stop-color="#fff1bd"/>
                                        <stop offset=".45" stop-color="#f7a84d"/>
                                        <stop offset="1" stop-color="#a94c20"/>
                                    </linearGradient>
                                </defs>
                                <path d="M82 10h32l15 90-26 23-26-23L82 10Z" fill="url(#chRibbon)"/>
                                <path d="M126 10h32l-5 90-26 23-19-23 18-90Z" fill="#ff6b35" opacity=".92"/>
                                <circle cx="120" cy="170" r="76" fill="url(#chGold)"/>
                                <circle cx="120" cy="170" r="63" stroke="#fff0c7" stroke-opacity=".75" stroke-width="2"/>
                                <circle cx="120" cy="170" r="52" stroke="#9a4e22" stroke-opacity=".55" stroke-width="1.5"/>
                                <path d="m120 124 12 25 27 4-20 19 5 27-24-13-24 13 5-27-20-19 27-4 12-25Z" fill="#fff1c6"/>
                                <text x="120" y="219" text-anchor="middle" fill="#713e20" font-family="Inter Tight, Arial, sans-serif" font-size="9" font-weight="800" letter-spacing="2">RUANGLARI</text>
                            </svg>
                        @elseif($visual === 'certificate')
                            <div class="ch-certificate-art" aria-hidden="true"></div>
                        @elseif($visual === 'draw')
                            <div class="ch-draw-art" aria-hidden="true">{{ $challenge->deposit_amount > 0 ? '100%' : 'FREE' }}</div>
                        @else
                            <div class="ch-badge-art" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none">
                                    <path d="m12 2 2.5 5.1 5.6.8-4.05 3.95.95 5.6L12 14.8l-5 2.65.95-5.6L3.9 7.9l5.6-.8L12 2Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                    <path d="m8.5 18-.8 4 4.3-2 4.3 2-.8-4" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif

        <!-- Prize Distribution & Sponsor Pool Breakdown -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mt-8 ch-reveal">
            @if(! empty($prizeDistribution) || $challenge->prize_pool_total > 0)
                <div class="{{ $hasAnySponsor ? 'lg:col-span-6' : 'lg:col-span-7' }} rl-card p-6 space-y-4">
                    <div class="flex items-center justify-between gap-3 border-b border-rl-border pb-3">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-rl-accent">Pembagian Hadiah</span>
                            <h3 class="rl-heading text-lg text-rl-text mt-0.5">Pool Hadiah Podium</h3>
                        </div>
                        @if($challenge->prize_pool_total > 0)
                            <div class="text-right">
                                <span class="text-[11px] text-rl-muted block">Total Pool</span>
                                <span class="font-mono font-bold text-lg text-rl-accent tabular-nums">Rp{{ number_format($challenge->prize_pool_total, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>

                    @if(! empty($prizeDistribution))
                        <div class="divide-y divide-rl-border">
                            @foreach($prizeDistribution as $pr)
                                <div class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                    <span class="font-semibold text-rl-text">{{ $pr['label'] ?: ('Juara '.($pr['rank'] ?? $loop->iteration)) }}</span>
                                    <span class="font-mono font-bold text-rl-accent tabular-nums">
                                        {{ ((int) ($pr['amount'] ?? 0)) > 0 ? 'Rp'.number_format((int) $pr['amount'], 0, ',', '.') : 'Finisher Prize' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <div class="{{ (! empty($prizeDistribution) || $challenge->prize_pool_total > 0) ? ($hasAnySponsor ? 'lg:col-span-6' : 'lg:col-span-5') : 'lg:col-span-12' }} rl-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-3 border-b border-rl-border pb-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-rl-accent">Sponsor Pool</span>
                        <h3 class="rl-heading text-lg text-rl-text mt-0.5">Didukung Oleh</h3>
                    </div>
                    <a href="{{ $contactLink }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-rl-accent hover:underline">
                        Jadi Sponsor &rarr;
                    </a>
                </div>

                @if($hasAnySponsor)
                    <div class="space-y-4">
                        @foreach(['utama' => 'Sponsor Utama', 'pendukung' => 'Sponsor Pendukung', 'mitra' => 'Mitra Komunitas'] as $tierKey => $tierTitle)
                            @if($sponsorsByTier[$tierKey]->isNotEmpty())
                                <div class="space-y-2">
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-rl-muted">{{ $tierTitle }}</div>
                                    <div class="flex flex-wrap gap-2.5">
                                        @foreach($sponsorsByTier[$tierKey] as $sp)
                                            @if($sp->website_url)
                                                <a href="{{ $sp->website_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition-colors">
                                                    @if($sp->resolved_logo_url)
                                                        <img src="{{ $sp->resolved_logo_url }}" alt="Logo {{ $sp->name }}" class="h-6 w-auto max-w-[90px] object-contain">
                                                    @endif
                                                    <span class="text-xs font-semibold text-rl-text">{{ $sp->name }}</span>
                                                </a>
                                            @else
                                                <div class="inline-flex items-center gap-2.5 px-3.5 py-2 rounded-md bg-rl-surface-2 border border-rl-border">
                                                    @if($sp->resolved_logo_url)
                                                        <img src="{{ $sp->resolved_logo_url }}" alt="Logo {{ $sp->name }}" class="h-6 w-auto max-w-[90px] object-contain">
                                                    @endif
                                                    <span class="text-xs font-semibold text-rl-text">{{ $sp->name }}</span>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="rl-panel p-5 space-y-2">
                        <p class="text-sm font-semibold text-rl-text">Belum ada sponsor pada challenge ini.</p>
                        <p class="text-xs text-rl-secondary leading-relaxed">
                            Perkenalkan brand atau produk olahragamu ke ribuan pelari aktif Malang dan Indonesia.
                        </p>
                        <a href="{{ $contactLink }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-rl-accent hover:underline pt-1">
                            Jadi sponsor challenge ini &rarr; hubungi kami
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
