@extends('layouts.pacerhub', ['withSidebar' => true, 'supportsLightTheme' => true])

@section('title', 'Pembayaran Marketplace — RuangLari')

@section('content')
<div class="min-h-screen pt-0 pb-16 px-4 sm:px-6 lg:px-8 bg-rl-bg text-rl-text flex items-center justify-center">
    <div class="max-w-md w-full py-10">
        <div class="rounded-lg bg-rl-surface border border-rl-border p-6 sm:p-8 space-y-6">
            <div class="border-b border-rl-border pb-4">
                <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-rl-accent">Pembayaran Resmi</div>
                <h1 class="text-xl sm:text-2xl font-bold text-rl-text font-display mt-1">Selesaikan Pembayaran</h1>
                <p class="text-xs font-mono text-rl-muted mt-1">Invoice #{{ $order->invoice_number }}</p>
            </div>

            <div class="p-4 sm:p-5 rounded-md bg-rl-surface-2 border border-rl-border text-center">
                <div class="text-[11px] font-mono uppercase tracking-wider text-rl-muted">Total Tagihan</div>
                <div class="text-2xl sm:text-3xl font-extrabold font-mono text-rl-text tabular-nums mt-1">
                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                </div>
            </div>

            <button id="pay-button" type="button"
                    class="w-full py-3.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-sm hover:opacity-90 transition cursor-pointer">
                Bayar Sekarang via Midtrans
            </button>

            <div class="flex items-center justify-between text-xs pt-2 border-t border-rl-border">
                <a href="{{ route('marketplace.orders.show', $order->id) }}" class="text-rl-secondary hover:text-rl-text font-semibold">
                    &larr; Detail Pesanan
                </a>
                <span class="font-mono text-rl-muted">Secured by Midtrans</span>
            </div>
        </div>
    </div>
</div>

<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script type="text/javascript">
function triggerSnapPay() {
    snap.pay('{{ $order->snap_token }}', {
        onSuccess: function () {
            window.location.href = "{{ route('marketplace.orders.index') }}?payment=success";
        },
        onPending: function () {
            alert("Menunggu konfirmasi pembayaran Anda.");
            window.location.reload();
        },
        onError: function () {
            alert("Pembayaran gagal. Silakan coba lagi.");
            window.location.reload();
        },
        onClose: function () {}
    });
}
document.getElementById('pay-button').onclick = triggerSnapPay;
document.addEventListener('DOMContentLoaded', function () {
    setTimeout(triggerSnapPay, 200);
});
</script>
@endsection
