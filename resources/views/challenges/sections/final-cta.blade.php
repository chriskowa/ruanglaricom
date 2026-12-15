@php
    $depositAmount = (int) $challenge->deposit_amount;
    $depositFormatted = $depositAmount > 0 ? 'Rp'.number_format($depositAmount, 0, ',', '.') : 'Gratis';
    $shortfall = max(0, $depositAmount - (int) $walletBalance);
    $hasEnoughBalance = $depositAmount <= 0 || $shortfall === 0;
    $countdownTarget = null;
    $countdownNote = '';
    if ($effectiveStatus === 'upcoming' && $challenge->start_date) {
        $countdownTarget = $challenge->start_date->toIso8601String();
        $countdownNote = 'Challenge dimulai '.$challenge->start_date->timezone('Asia/Jakarta')->translatedFormat('d F Y · H:i').' WIB';
    } elseif ($effectiveStatus === 'active' && $challenge->end_date) {
        $countdownTarget = $challenge->end_date->toIso8601String();
        $countdownNote = 'Batas akhir challenge '.$challenge->end_date->timezone('Asia/Jakarta')->translatedFormat('d F Y · H:i').' WIB';
    } else {
        $countdownNote = 'Periode challenge: '.$challenge->start_date?->timezone('Asia/Jakarta')->format('d M Y').' – '.$challenge->end_date?->timezone('Asia/Jakarta')->format('d M Y');
    }
@endphp

<section class="ch-final-cta" id="register">
    <div class="ch-container ch-cta-layout">
        <div class="ch-cta-copy ch-reveal">
            <span class="ch-eyebrow">{{ $effectiveStatus === 'finished' ? 'Arsip Challenge RuangLari' : 'Langkah pertamamu dimulai di sini' }}</span>
            <h2>
                @if($effectiveStatus === 'finished')
                    Tuntas bersama<br><span class="ch-accent">komunitas.</span>
                @else
                    Siap melangkah<br>lebih <span class="ch-accent">jauh.</span>
                @endif
            </h2>
            <p>
                {{ $challenge->duration_days }} hari ke depan akan terasa berbeda saat kamu berlari bersama komunitas RuangLari. Bawa pace terbaikmu, kami sediakan sistem verifikasi &amp; momentumnya.
            </p>

            @if($countdownTarget)
                <div class="ch-countdown" data-ch-countdown="{{ $countdownTarget }}" aria-label="Hitung mundur challenge">
                    <div><strong data-cd-days>00</strong><span>Hari</span></div>
                    <div><strong data-cd-hours>00</strong><span>Jam</span></div>
                    <div><strong data-cd-minutes>00</strong><span>Menit</span></div>
                    <div><strong data-cd-seconds>00</strong><span>Detik</span></div>
                </div>
            @endif
            <div class="ch-countdown-note">{{ $countdownNote }}</div>
        </div>

        <div class="ch-action-card ch-reveal ch-delay-1 space-y-5">
            <div class="border-b border-rl-border pb-4">
                <h3 class="rl-heading text-xl text-rl-text">Amankan Garis Startmu</h3>
                <p class="text-xs text-rl-muted mt-1">{{ $challenge->title }} &middot; {{ $challenge->type_label }}</p>
            </div>

            <div class="rl-panel p-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-rl-secondary">Deposit Komitmen</span>
                    <span class="font-mono font-bold text-rl-text tabular-nums">{{ $depositFormatted }}</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-rl-secondary">Kebijakan Refund</span>
                    <span class="font-semibold text-rl-accent">{{ $depositAmount > 0 ? '100% Kembali saat Tuntas' : 'Tanpa Deposit' }}</span>
                </div>
                @auth
                    <div class="flex items-center justify-between gap-3 pt-2 border-t border-rl-border">
                        <span class="text-rl-secondary">Saldo Dompet Kamu</span>
                        <span class="font-mono font-bold tabular-nums {{ $hasEnoughBalance ? 'text-rl-accent' : 'text-amber-500' }}">
                            Rp{{ number_format($walletBalance, 0, ',', '.') }}
                        </span>
                    </div>
                @endauth
            </div>

            <div id="action-rail-state" class="space-y-3">
                @guest
                    <a href="{{ route('login', ['redirect' => route('challenges.show', ['slug' => $challenge->slug, 'open_join' => 1])]) }}" class="ch-btn ch-btn-primary w-full">
                        Login untuk Join Challenge <span class="ch-btn-arrow">&nearr;</span>
                    </a>
                    <p class="text-[11px] text-rl-muted text-center">
                        Belum punya akun? <a href="{{ route('register') }}" class="text-rl-accent font-semibold hover:underline">Daftar gratis di RuangLari</a>.
                    </p>
                @else
                    @if($myParticipation)
                        <div class="rl-panel p-4 space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-rl-secondary">Status Kamu</span>
                                <span id="rail-status-label" class="font-bold text-rl-accent">
                                    {{ $myParticipation->status === 'completed' ? 'Selesai Terverifikasi' : ($myParticipation->status === 'disqualified' ? 'Diskualifikasi' : 'Terdaftar') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-rl-secondary">Progress</span>
                                <span id="rail-progress-label" class="font-mono font-bold text-rl-text tabular-nums">{{ $myParticipation->formatted_progress }}</span>
                            </div>
                            @if($effectiveStatus === 'finished' && $myParticipation->final_rank)
                                <div class="flex items-center justify-between">
                                    <span class="text-rl-secondary">Peringkat Akhir</span>
                                    <span class="font-mono font-bold text-rl-accent tabular-nums">#{{ $myParticipation->final_rank }} dari {{ number_format($challenge->participants_count) }}</span>
                                </div>
                            @endif
                        </div>
                        <a href="#runner-progress-section" class="ch-btn ch-btn-ghost w-full">
                            Kelola Progress &amp; Aktivitas Saya
                        </a>
                    @elseif($canJoin)
                        <button type="button" data-open-join-modal class="ch-btn ch-btn-primary w-full">
                            @if($hasEnoughBalance)
                                Join Challenge Sekarang <span class="ch-btn-arrow">&nearr;</span>
                            @else
                                Join &amp; Bayar Deposit via QRIS <span class="ch-btn-arrow">&nearr;</span>
                            @endif
                        </button>
                        @if(! $hasEnoughBalance)
                            <p class="text-[11px] text-rl-muted text-center">
                                Kekurangan <strong class="font-mono text-rl-text">Rp{{ number_format($shortfall, 0, ',', '.') }}</strong> dapat langsung dibayar via QRIS di modal konfirmasi.
                            </p>
                        @endif
                    @else
                        <div class="rl-panel p-4 text-center text-xs text-rl-muted">
                            Pendaftaran untuk challenge ini sudah ditutup.
                        </div>
                        <a href="{{ route('challenges.index') }}" class="ch-btn ch-btn-ghost w-full">
                            Lihat Challenge Aktif Lainnya
                        </a>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</section>
