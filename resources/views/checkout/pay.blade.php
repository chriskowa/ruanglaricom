@extends('layouts.pacerhub', ['withSidebar' => true, 'supportsLightTheme' => true])

@section('title', 'Pembayaran Program — RuangLari')

@section('content')
<div class="min-h-screen pt-0 pb-16 px-4 sm:px-6 lg:px-8 bg-rl-bg text-rl-text flex items-center justify-center">
    <div class="max-w-md w-full py-10 space-y-4">
        <a href="{{ route('marketplace.program-orders.show', $order->id) }}" class="inline-block text-xs font-semibold text-rl-secondary hover:text-rl-text">
            &larr; Kembali ke detail order
        </a>

        <div class="rounded-lg bg-rl-surface border border-rl-border p-6 sm:p-8 space-y-5">
            <div class="border-b border-rl-border pb-4">
                <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-rl-accent">Checkout Program</div>
                <h1 class="text-xl sm:text-2xl font-bold text-rl-text font-display mt-1">Pembayaran via Midtrans</h1>
                <p class="text-xs font-mono text-rl-muted mt-1">Order #{{ $order->order_number }}</p>
            </div>

            <div class="p-4 rounded-md bg-rl-surface-2 border border-rl-border text-center">
                <div class="text-[11px] font-mono uppercase tracking-wider text-rl-muted">Total Tagihan</div>
                <div class="text-2xl sm:text-3xl font-extrabold font-mono text-rl-text tabular-nums mt-1">
                    Rp {{ number_format((float) $order->total, 0, ',', '.') }}
                </div>
            </div>

            <p class="text-xs text-rl-secondary leading-relaxed">
                Setelah pembayaran berhasil, order otomatis terkonfirmasi dan program langsung masuk ke kalender latihan Anda.
            </p>

            <button id="pay-button" type="button"
                    class="w-full py-3.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-sm hover:opacity-90 transition cursor-pointer">
                Bayar Sekarang
            </button>
        </div>
    </div>
</div>

<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script type="text/javascript">
function triggerSnapPay() {
    snap.pay(@json($snapToken), {
        onSuccess: function () {
            window.location.href = "{{ route('marketplace.program-orders.show', $order->id) }}?payment=success";
        },
        onPending: function () {
            alert("Pembayaran masih menunggu konfirmasi.");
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
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(triggerSnapPay, 200);
});
</script>
@endsection
