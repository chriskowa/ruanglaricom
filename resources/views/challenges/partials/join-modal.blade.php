@php
    $depositAmount = (int) $challenge->deposit_amount;
    $shortfall = max(0, $depositAmount - (int) $walletBalance);
    $hasEnoughBalance = $depositAmount <= 0 || $shortfall === 0;
    $qrisAmount = max(1000, $shortfall);
@endphp

<div id="challenge-join-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="join-modal-title"
     class="hidden fixed inset-0 z-[1950] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-950/80">
    <div class="w-full sm:max-w-lg rl-card rounded-t-lg sm:rounded-lg overflow-hidden shadow-lg max-h-[92vh] overflow-y-auto">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-rl-border flex items-center justify-between gap-4">
            <div class="min-w-0">
                <h2 id="join-modal-title" class="rl-heading text-lg text-rl-text truncate">Join Challenge</h2>
                <p class="text-xs text-rl-muted truncate mt-0.5">{{ $challenge->title }}</p>
            </div>
            <button type="button"
                    data-close-join-modal
                    aria-label="Tutup modal pendaftaran"
                    class="w-9 h-9 inline-flex items-center justify-center rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover text-rl-text text-lg font-bold shrink-0 transition-colors duration-150 cursor-pointer">
                &times;
            </button>
        </div>

        <!-- STEP 1: Confirmation & Balance Check -->
        <div id="join-step-confirm" class="p-6 space-y-5">
            <div class="rl-panel p-4 space-y-2.5 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <span class="text-rl-secondary">Deposit Komitmen</span>
                    <span class="font-mono font-bold text-rl-text tabular-nums">
                        {{ $depositAmount > 0 ? 'Rp'.number_format($depositAmount, 0, ',', '.') : 'Gratis' }}
                    </span>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <span class="text-rl-secondary">Saldo Dompet Saat Ini</span>
                    <span id="join-modal-wallet-balance" class="font-mono font-bold tabular-nums {{ $hasEnoughBalance ? 'text-rl-accent' : 'text-amber-500' }}">
                        Rp{{ number_format($walletBalance, 0, ',', '.') }}
                    </span>
                </div>
                @if(! $hasEnoughBalance)
                    <div class="flex items-center justify-between gap-4 pt-2.5 border-t border-rl-border">
                        <span class="text-amber-500 font-semibold">Kekurangan (Bayar QRIS)</span>
                        <span id="join-modal-shortfall" class="font-mono font-bold text-rl-text tabular-nums">
                            Rp{{ number_format($qrisAmount, 0, ',', '.') }}
                        </span>
                    </div>
                @endif
            </div>

            <div class="rl-panel p-3.5 text-xs text-rl-secondary leading-relaxed space-y-1">
                <p class="font-semibold text-rl-text">Ketentuan Refund Deposit</p>
                <p>{{ $challenge->refund_policy_note ?: 'Deposit 100% dikembalikan ke dompet RuangLari setelah periode challenge selesai dan aktivitas kamu terverifikasi.' }}</p>
            </div>

            @if(! $hasEnoughBalance)
                <div class="rl-panel border-amber-500/50 p-3.5 text-xs text-rl-secondary leading-relaxed">
                    Saldo dompet belum mencukupi. Bayar kekurangan <strong class="font-mono text-rl-text">Rp{{ number_format($qrisAmount, 0, ',', '.') }}</strong> langsung lewat <strong class="text-rl-text">QRIS</strong> di sini. Setelah pembayaran masuk, pendaftaran challenge otomatis selesai.
                </div>
            @endif

            <label for="agree_terms_checkbox" class="flex items-start gap-3 p-3 rl-panel cursor-pointer min-h-[48px]">
                <input id="agree_terms_checkbox"
                       type="checkbox"
                       name="agree_terms"
                       value="1"
                       class="mt-0.5 w-5 h-5 rounded accent-current shrink-0 cursor-pointer">
                <span class="text-xs text-rl-secondary leading-relaxed">
                    Saya setuju dengan syarat &amp; ketentuan challenge, mekanisme verifikasi aktivitas, serta ketentuan deposit komitmen.
                </span>
            </label>

            <div id="join-modal-error" role="alert" class="hidden rounded-md bg-rose-950 border border-rose-800 px-3.5 py-2.5 text-xs text-rose-100"></div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-end gap-2.5 pt-1">
                <button type="button" data-close-join-modal class="rl-btn rl-btn-secondary">
                    Batal
                </button>

                @if($hasEnoughBalance)
                    <button type="button" id="join-wallet-btn" class="rl-btn rl-btn-primary sm:flex-1">
                        {{ $depositAmount > 0 ? 'Konfirmasi & Join (Rp'.number_format($depositAmount, 0, ',', '.').')' : 'Konfirmasi & Join Challenge' }}
                    </button>
                @else
                    <button type="button" id="join-qris-btn" class="rl-btn rl-btn-primary sm:flex-1">
                        Bayar Rp{{ number_format($qrisAmount, 0, ',', '.') }} via QRIS
                    </button>
                @endif
            </div>
        </div>

        <!-- STEP 2: Direct QRIS Payment Stage -->
        <div id="join-step-qris" class="hidden p-6 space-y-5">
            <div class="rl-panel px-4 py-3 flex items-center justify-between gap-3">
                <div>
                    <div class="text-xs text-rl-muted">Nominal Pembayaran QRIS</div>
                    <div id="qris-amount-display" class="text-xl font-mono font-bold text-rl-text tabular-nums mt-0.5">Rp{{ number_format($qrisAmount, 0, ',', '.') }}</div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-rl-muted">Order ID</div>
                    <div id="qris-order-id" class="text-xs font-mono text-rl-secondary mt-0.5">-</div>
                </div>
            </div>

            <div id="qris-image-container" class="bg-white border border-slate-200 rounded-md p-5 flex flex-col items-center justify-center text-center space-y-3">
                <div class="text-xs font-bold tracking-wider uppercase text-slate-900">Scan QRIS (GoPay, OVO, DANA, ShopeePay, M-Banking)</div>
                <div class="w-56 h-56 flex items-center justify-center bg-slate-100 rounded overflow-hidden">
                    <img id="qris-qr-img" src="" alt="Kode QRIS Pembayaran Deposit Challenge" width="224" height="224" class="w-full h-full object-contain">
                </div>
                <div id="qris-expiry-label" class="text-xs font-mono text-slate-700"></div>
            </div>

            <div id="qris-snap-container" class="hidden rl-panel p-5 text-center space-y-3">
                <p class="text-sm text-rl-secondary">Jendela pembayaran Midtrans QRIS siap dibuka.</p>
                <button type="button" id="qris-open-snap-btn" class="rl-btn rl-btn-primary">
                    Buka Pembayaran QRIS
                </button>
            </div>

            <div id="qris-poll-status" aria-live="polite" class="rl-panel px-4 py-3 flex items-center justify-between gap-3 text-xs text-rl-secondary">
                <span id="qris-status-text">Menunggu pembayaran QRIS… status dicek otomatis setiap 3 detik.</span>
                <span id="qris-spinner" class="w-4 h-4 border-2 border-rl-accent border-t-transparent rounded-full animate-spin shrink-0"></span>
            </div>

            <div id="qris-error-box" role="alert" class="hidden rounded-md bg-rose-950 border border-rose-800 px-3.5 py-2.5 text-xs text-rose-100"></div>

            <div class="flex flex-wrap items-center justify-between gap-2.5">
                <button type="button" id="qris-back-btn" class="rl-btn rl-btn-secondary !text-xs">
                    Kembali
                </button>
                <div class="flex items-center gap-2">
                    <a id="qris-download-link" href="#" download="qris-ruanglari.png" target="_blank" rel="noopener noreferrer" class="hidden rl-btn rl-btn-secondary !text-xs">
                        Download QR
                    </a>
                    <button type="button" id="qris-check-now-btn" class="rl-btn rl-btn-primary !text-xs">
                        Saya Sudah Bayar
                    </button>
                </div>
            </div>
        </div>

        <!-- STEP 3: Instant Joined Confirmation -->
        <div id="join-step-success" class="hidden p-6 text-center space-y-4">
            <div class="w-12 h-12 mx-auto rounded-md bg-rl-accent text-rl-accent-fg flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div class="space-y-1">
                <h3 class="rl-heading text-xl text-rl-text">Kamu Resmi Terdaftar</h3>
                <p id="join-success-msg" class="text-sm text-rl-secondary">Deposit komitmen telah diamankan. Lari dan sinkronkan aktivitas Strava kamu selama periode challenge.</p>
            </div>
            <div class="pt-2">
                <button type="button" data-close-join-modal class="rl-btn rl-btn-primary w-full">
                    Mulai Pantau Progress
                </button>
            </div>
        </div>
    </div>
</div>
