@extends('layouts.pacerhub', ['withSidebar' => true, 'supportsLightTheme' => true])

@section('title', 'Checkout Program — RuangLari')

@section('content')
<div class="min-h-screen pt-0 pb-20 px-4 sm:px-6 lg:px-8 bg-rl-bg text-rl-text">
    <div class="max-w-6xl mx-auto pt-4 md:pt-6 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-rl-border">
            <div>
                <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-rl-accent">Checkout Program Latihan</div>
                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text font-display tracking-tight mt-1">
                    Pilih Metode Pembayaran
                </h1>
                <p class="text-xs sm:text-sm text-rl-secondary mt-1">
                    Program otomatis masuk ke kalender latihan setelah pembayaran terkonfirmasi.
                </p>
            </div>
            <a href="{{ route('marketplace.cart.index') }}" class="text-xs font-semibold text-rl-secondary hover:text-rl-text">
                &larr; Kembali ke Keranjang
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-5">
                @if(session('error'))
                    <div class="p-4 rounded-md bg-red-500/10 border border-red-500/30 text-xs font-semibold text-red-500">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="p-4 rounded-md bg-red-500/10 border border-red-500/30 text-xs text-red-500">
                        <p class="font-bold mb-1.5">Periksa kembali data berikut:</p>
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('marketplace.checkout.store') }}" method="POST" id="checkout-form" class="space-y-5">
                    @csrf

                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-rl-border">
                            <span class="w-6 h-6 rounded-md bg-rl-accent text-rl-accent-fg font-mono font-bold text-xs flex items-center justify-center">1</span>
                            <h2 class="text-base font-bold text-rl-text font-display">Metode Pembayaran</h2>
                        </div>

                        <div class="space-y-3">
                            <label class="block cursor-pointer">
                                <div class="p-4 rounded-md border border-rl-border bg-rl-surface-2 hover:border-rl-accent transition flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <input type="radio" name="payment_method" value="wallet" class="shrink-0" checked>
                                        <div>
                                            <div class="text-sm font-bold text-rl-text">Dompet RuangLari</div>
                                            <div class="text-xs text-rl-secondary mt-0.5">
                                                Saldo tersedia: <span class="font-mono font-bold text-rl-accent">Rp {{ number_format($walletBalance, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @if($walletBalance < $total)
                                    <p class="text-xs text-red-500 mt-1.5">
                                        Saldo dompet tidak mencukupi.
                                        <a href="{{ route('wallet.index') }}" class="underline font-bold">Top-up Dompet</a> atau pilih Midtrans.
                                    </p>
                                @endif
                            </label>

                            <label class="block cursor-pointer">
                                <div class="p-4 rounded-md border border-rl-border bg-rl-surface-2 hover:border-rl-accent transition flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <input type="radio" name="payment_method" value="midtrans" class="shrink-0">
                                        <div>
                                            <div class="text-sm font-bold text-rl-text">Virtual Account / QRIS / GoPay (Midtrans)</div>
                                            <div class="text-xs text-rl-muted mt-0.5">Pembayaran instan terverifikasi otomatis</div>
                                        </div>
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-3">
                        <div class="flex items-center gap-3 pb-3 border-b border-rl-border">
                            <span class="w-6 h-6 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text font-mono font-bold text-xs flex items-center justify-center">2</span>
                            <h2 class="text-base font-bold text-rl-text font-display">Catatan untuk Coach (Opsional)</h2>
                        </div>
                        <textarea name="notes" rows="3"
                                  class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent resize-none"
                                  placeholder="Contoh: prefer jadwal latihan malam hari atau riwayat cedera..."></textarea>
                    </div>

                    <button type="submit" id="submit-btn"
                            class="w-full py-3.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-sm hover:opacity-90 transition cursor-pointer disabled:opacity-50">
                        Bayar Sekarang &rarr;
                    </button>
                </form>
            </div>

            <aside class="lg:col-span-4 lg:sticky lg:top-20">
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                    <h2 class="text-base font-bold text-rl-text font-display pb-3 border-b border-rl-border">Ringkasan Order</h2>

                    <div class="space-y-3">
                        @foreach($cartItems as $item)
                            <div class="flex justify-between items-start gap-3 pb-3 border-b border-rl-border text-xs">
                                <div class="min-w-0">
                                    <div class="font-bold text-rl-text truncate">{{ $item->program->title }}</div>
                                    <div class="text-rl-muted mt-0.5">Coach {{ $item->program->coach->name ?? 'RuangLari' }}</div>
                                </div>
                                <div class="font-mono font-bold text-rl-text tabular-nums shrink-0">
                                    Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between text-rl-secondary">
                            <span>Subtotal</span>
                            <span class="font-mono font-bold text-rl-text tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-rl-secondary">
                            <span>Biaya Layanan</span>
                            <span class="font-mono font-bold text-rl-text tabular-nums">Rp {{ number_format($tax, 0, ',', '.') }}</span>
                        </div>
                        <div class="pt-3 border-t border-rl-border flex justify-between items-center">
                            <span class="font-bold text-rl-text uppercase text-xs">Total Pembayaran</span>
                            <span class="text-xl font-extrabold font-mono text-rl-accent tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('checkout-form');
    const submitBtn = document.getElementById('submit-btn');
    if (form && submitBtn) {
        form.addEventListener('submit', function() {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses Pembayaran...';
        });
    }
});
</script>
@endpush
