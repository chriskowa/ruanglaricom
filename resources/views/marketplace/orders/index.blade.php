@extends('layouts.pacerhub', ['withSidebar' => true, 'supportsLightTheme' => true])

@section('title', 'Riwayat Pesanan & Penjualan — RuangLari')

@section('content')
<div class="pt-0 pb-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto min-h-screen bg-rl-bg text-rl-text">
    <div class="pt-4 md:pt-6 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-rl-border">
            <div>
                <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-rl-accent">Transaksi &amp; Toko</div>
                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text font-display tracking-tight mt-1">
                    Riwayat Pesanan
                </h1>
                <p class="text-xs sm:text-sm text-rl-secondary mt-1">
                    Pantau transaksi belanja barang, program latihan, dan kelola penjualan marketplace Anda.
                </p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ route('marketplace.index') }}"
                   class="px-4 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                    Katalog Market
                </a>
                @if(Auth::user()->is_seller)
                    <a href="{{ route('marketplace.seller.products.index') }}"
                       class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                        Dashboard Penjual
                    </a>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-md bg-rl-surface border border-rl-border text-rl-text text-xs font-semibold flex items-center gap-2.5">
                <span class="px-1.5 py-0.5 rounded bg-rl-accent text-rl-accent-fg font-mono text-[10px] font-bold">OK</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="p-3.5 rounded-md bg-red-500/10 border border-red-500/30 text-red-500 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif
        @if(session('info'))
            <div class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-rl-secondary text-xs font-semibold">
                {{ session('info') }}
            </div>
        @endif

        <div x-data="{ tab: '{{ request()->query('tab', $cartItems->count() > 0 ? 'cart' : 'purchases') }}' }" class="space-y-6">

            {{-- Tab Navigation --}}
            <div class="bg-rl-surface rounded-lg p-1.5 border border-rl-border inline-flex flex-wrap gap-1.5">
                <button type="button" @click="tab = 'cart'"
                        class="px-4 py-2 rounded-md text-xs font-bold transition cursor-pointer inline-flex items-center gap-2"
                        :class="tab === 'cart' ? 'bg-rl-accent text-rl-accent-fg' : 'text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2'">
                    <span>Keranjang</span>
                    @if($cartItems->count() > 0)
                        <span class="px-1.5 py-0.5 text-[10px] font-mono font-bold rounded"
                              :class="tab === 'cart' ? 'bg-slate-950 text-white' : 'bg-red-500 text-white'">{{ $cartItems->count() }}</span>
                    @endif
                </button>
                <button type="button" @click="tab = 'programs'"
                        class="px-4 py-2 rounded-md text-xs font-bold transition cursor-pointer"
                        :class="tab === 'programs' ? 'bg-rl-accent text-rl-accent-fg' : 'text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2'">
                    Program Latihan
                </button>
                <button type="button" @click="tab = 'purchases'"
                        class="px-4 py-2 rounded-md text-xs font-bold transition cursor-pointer"
                        :class="tab === 'purchases' ? 'bg-rl-accent text-rl-accent-fg' : 'text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2'">
                    Pembelian Produk
                </button>
                <button type="button" @click="tab = 'sales'"
                        class="px-4 py-2 rounded-md text-xs font-bold transition cursor-pointer"
                        :class="tab === 'sales' ? 'bg-rl-accent text-rl-accent-fg' : 'text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2'">
                    Penjualan Toko
                </button>
            </div>

            {{-- TAB: CART --}}
            <div x-show="tab === 'cart'" x-cloak class="space-y-4">
                @if($cartItems->count() > 0)
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-8 space-y-4">
                            <div class="flex justify-end">
                                <form action="{{ route('marketplace.cart.clear') }}" method="POST"
                                      onsubmit="return confirm('Apakah Anda yakin ingin mengosongkan keranjang belanja?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-red-500 hover:underline font-semibold cursor-pointer">
                                        Kosongkan Keranjang
                                    </button>
                                </form>
                            </div>

                            @foreach($cartItems as $item)
                                @php
                                    $isProduct = (bool) $item->product_id;
                                    $title = $isProduct ? ($item->product->title ?? 'Produk Marketplace') : ($item->program->title ?? 'Program Latihan');
                                    $url = $isProduct ? route('marketplace.show', $item->product->slug ?? '#') : ($item->program ? route('programs.show', $item->program->slug) : '#');
                                    $subtitle = $isProduct ? ('Penjual: ' . ($item->product->seller->name ?? 'Penjual')) : ('Coach: ' . ($item->program->coach->name ?? 'Coach'));
                                @endphp
                                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-3" id="cart-row-{{ $item->id }}">
                                    <div class="flex justify-between items-start gap-4">
                                        <div>
                                            <h3 class="text-base font-bold text-rl-text">
                                                <a href="{{ $url }}" class="hover:underline">{{ $title }}</a>
                                            </h3>
                                            <p class="text-xs text-rl-muted mt-0.5">{{ $subtitle }}</p>
                                            @if($isProduct && $item->product)
                                                <div class="flex flex-wrap gap-1.5 mt-2">
                                                    <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[11px] font-mono text-rl-secondary">Size: {{ $item->product->size ?: '-' }}</span>
                                                    <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[11px] font-mono text-rl-secondary">{{ $item->product->condition === 'new' ? 'Baru' : 'Bekas' }}</span>
                                                </div>
                                            @elseif($item->program)
                                                <div class="flex flex-wrap gap-1.5 mt-2">
                                                    <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[11px] font-mono text-rl-secondary">{{ $item->program->distance_target }}</span>
                                                    <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[11px] font-mono text-rl-secondary">{{ ucfirst($item->program->difficulty) }}</span>
                                                </div>
                                            @endif
                                        </div>
                                        <form action="{{ route('marketplace.cart.remove', $item->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-muted hover:text-red-500 cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                    <div class="flex justify-between items-end pt-3 border-t border-rl-border">
                                        <span class="text-xs text-rl-secondary font-mono">Jumlah: {{ $item->quantity }}</span>
                                        <div class="text-right">
                                            <div class="text-[10px] font-mono uppercase text-rl-muted">Subtotal</div>
                                            <div class="text-base font-bold font-mono text-rl-text tabular-nums">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <aside class="lg:col-span-4 lg:sticky lg:top-20">
                            <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                                <h3 class="text-base font-bold text-rl-text font-display pb-3 border-b border-rl-border">Ringkasan Pesanan</h3>
                                <div class="space-y-2.5 text-xs">
                                    <div class="flex justify-between text-rl-secondary">
                                        <span>Subtotal Item</span>
                                        <span class="font-mono font-bold text-rl-text tabular-nums">Rp {{ number_format($cartSubtotal, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="pt-3 border-t border-rl-border flex justify-between items-center">
                                        <span class="font-bold text-rl-text">Total Pembayaran</span>
                                        <span class="text-lg font-extrabold font-mono text-rl-accent tabular-nums">Rp {{ number_format($cartTotal, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                                @php $firstProductItem = $cartItems->first(fn ($it) => ! empty($it->product_id)); @endphp
                                @if($firstProductItem)
                                    <form action="{{ route('marketplace.checkout.init') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $firstProductItem->product_id }}">
                                        <button type="submit" class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer">
                                            Lanjut ke Pembayaran &rarr;
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('marketplace.checkout.index') }}" class="block w-full text-center py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition">
                                        Lanjut ke Pembayaran &rarr;
                                    </a>
                                @endif
                                <a href="{{ route('marketplace.index') }}" class="block w-full text-center py-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition">
                                    Kembali ke Katalog
                                </a>
                            </div>
                        </aside>
                    </div>
                @else
                    <div class="text-center py-14 rounded-lg bg-rl-surface border border-rl-border space-y-3">
                        <h3 class="text-base font-bold text-rl-text font-display">Keranjang belanja kosong</h3>
                        <p class="text-xs text-rl-secondary max-w-sm mx-auto">Anda belum menambahkan program latihan atau barang apa pun ke keranjang belanja.</p>
                        <a href="{{ route('marketplace.index') }}" class="inline-block px-5 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition">
                            Eksplor Marketplace
                        </a>
                    </div>
                @endif
            </div>

            {{-- TAB: PROGRAMS --}}
            <div x-show="tab === 'programs'" x-cloak class="space-y-4">
                @forelse($programOrders as $order)
                    @php $firstItem = $order->items->first(); @endphp
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="px-2.5 py-0.5 rounded text-[11px] font-bold uppercase {{ $order->payment_status === 'paid' ? 'bg-rl-accent text-rl-accent-fg' : 'bg-amber-500/15 text-amber-500 border border-amber-500/30' }}">
                                    {{ $order->payment_status === 'paid' ? 'Lunas' : 'Menunggu Bayar' }}
                                </span>
                                <span class="text-xs font-mono text-rl-muted">{{ $order->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <span class="text-xs font-mono font-bold text-rl-secondary">#{{ $order->order_number }}</span>
                        </div>

                        <div>
                            <h3 class="text-base font-bold text-rl-text">{{ $firstItem ? $firstItem->program_title : 'Pembelian Program Latihan' }}</h3>
                            @if($order->items->count() > 1)
                                <p class="text-xs text-rl-muted mt-0.5">+ {{ $order->items->count() - 1 }} program lainnya</p>
                            @endif
                            @if($firstItem && $firstItem->program && $firstItem->program->coach)
                                <p class="text-xs text-rl-secondary mt-0.5">Coach: {{ $firstItem->program->coach->name }}</p>
                            @endif
                        </div>

                        <div class="pt-3 border-t border-rl-border flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <div class="text-[10px] font-mono uppercase text-rl-muted">Total Pembayaran</div>
                                <div class="text-lg font-bold font-mono text-rl-text tabular-nums">Rp {{ number_format($order->total, 0, ',', '.') }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($order->payment_status == 'pending')
                                    <form action="{{ route('marketplace.program-orders.destroy', $order->id) }}" method="POST"
                                          onsubmit="return confirm('Batalkan pesanan program ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3.5 py-2 rounded-md bg-red-500/10 border border-red-500/30 text-red-500 text-xs font-semibold cursor-pointer">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif
                                @if($order->payment_status == 'pending' && $order->payment_method === 'midtrans')
                                    <button type="button" onclick="payProgram({{ $order->id }}, this)" class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold cursor-pointer">
                                        Bayar Sekarang
                                    </button>
                                @endif
                                <a href="{{ route('marketplace.program-orders.show', $order->id) }}" class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text text-xs font-semibold hover:border-rl-accent transition">
                                    Rincian
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-14 rounded-lg bg-rl-surface border border-rl-border space-y-3">
                        <h3 class="text-base font-bold text-rl-text font-display">Belum ada pesanan program</h3>
                        <p class="text-xs text-rl-secondary max-w-sm mx-auto">Tingkatkan performa latihan Anda dengan program terstruktur dari pelatih lari RuangLari.</p>
                        <a href="{{ route('programs.index') }}" class="inline-block px-5 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition">
                            Cari Program Latihan
                        </a>
                    </div>
                @endforelse
            </div>

            {{-- TAB: PURCHASES --}}
            <div x-show="tab === 'purchases'" x-cloak class="space-y-4">
                @forelse($purchases as $order)
                    @php
                        $firstItem = $order->items->first();
                        $productImage = $firstItem?->product?->primaryImage?->image_path;
                    @endphp
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 flex flex-col sm:flex-row gap-5">
                        <div class="w-full sm:w-28 h-28 shrink-0 bg-rl-surface-2 rounded-md overflow-hidden border border-rl-border flex items-center justify-center p-2">
                            @if($productImage)
                                <img src="{{ asset('storage/' . $productImage) }}" class="max-w-full max-h-full object-contain" alt="Product">
                            @else
                                <span class="text-rl-muted text-xs font-mono">NO IMG</span>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="px-2.5 py-0.5 rounded text-[11px] font-bold uppercase {{ match($order->status) {
                                            'paid' => 'bg-rl-accent text-rl-accent-fg',
                                            'shipped' => 'bg-sky-500/15 text-sky-400 border border-sky-500/30',
                                            'completed' => 'bg-rl-surface-2 text-rl-text border border-rl-border',
                                            'cancelled' => 'bg-red-500/15 text-red-500 border border-red-500/30',
                                            default => 'bg-amber-500/15 text-amber-500 border border-amber-500/30'
                                        } }}">{{ ucfirst($order->status) }}</span>
                                        <span class="text-xs font-mono text-rl-muted">{{ $order->created_at->format('d M Y, H:i') }}</span>
                                    </div>
                                    <span class="text-xs font-mono font-bold text-rl-secondary">#{{ $order->invoice_number }}</span>
                                </div>

                                <h3 class="text-base font-bold text-rl-text">{{ $firstItem?->product_title_snapshot ?? 'Produk Marketplace' }}</h3>
                                @if($order->items->count() > 1)
                                    <p class="text-xs text-rl-muted mt-0.5">+ {{ $order->items->count() - 1 }} barang lainnya</p>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-rl-border flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <div class="text-[10px] font-mono uppercase text-rl-muted">Total Belanja</div>
                                    <div class="text-lg font-bold font-mono text-rl-text tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if($order->status == 'pending')
                                        <form action="{{ route('marketplace.orders.destroy', $order->id) }}" method="POST"
                                              onsubmit="return confirm('Batalkan pesanan produk ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3.5 py-2 rounded-md bg-red-500/10 border border-red-500/30 text-red-500 text-xs font-semibold cursor-pointer">
                                                Batalkan
                                            </button>
                                        </form>
                                        @if(empty($order->shipping_address))
                                            <a href="{{ route('marketplace.checkout.show', $order->id) }}" class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold">
                                                Lengkapi Pengiriman
                                            </a>
                                        @else
                                            <button type="button" onclick="payPurchase({{ $order->id }}, this)" class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold cursor-pointer">
                                                Bayar Sekarang
                                            </button>
                                        @endif
                                    @endif
                                    <a href="{{ route('marketplace.orders.show', $order->id) }}" class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text text-xs font-semibold hover:border-rl-accent transition">
                                        Rincian
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-14 rounded-lg bg-rl-surface border border-rl-border space-y-3">
                        <h3 class="text-base font-bold text-rl-text font-display">Belum ada pembelian produk</h3>
                        <p class="text-xs text-rl-secondary max-w-sm mx-auto">Dapatkan sepatu lari, aksesoris, dan perlengkapan original dari komunitas RuangLari.</p>
                        <a href="{{ route('marketplace.index') }}" class="inline-block px-5 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition">
                            Mulai Belanja
                        </a>
                    </div>
                @endforelse
            </div>

            {{-- TAB: SALES --}}
            <div x-show="tab === 'sales'" x-cloak class="space-y-4">
                @forelse($sales as $order)
                    @php
                        $firstItem = $order->items->first();
                        $productImage = $firstItem?->product?->primaryImage?->image_path;
                    @endphp
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 flex flex-col sm:flex-row gap-5">
                        <div class="w-full sm:w-28 h-28 shrink-0 bg-rl-surface-2 rounded-md overflow-hidden border border-rl-border flex items-center justify-center p-2">
                            @if($productImage)
                                <img src="{{ asset('storage/' . $productImage) }}" class="max-w-full max-h-full object-contain" alt="Product">
                            @else
                                <span class="text-rl-muted text-xs font-mono">NO IMG</span>
                            @endif
                        </div>

                        <div class="flex-1 min-w-0 flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="px-2.5 py-0.5 rounded text-[11px] font-bold uppercase bg-rl-surface-2 border border-rl-border text-rl-text">
                                            {{ ucfirst($order->status) }}
                                        </span>
                                        <span class="text-xs text-rl-secondary">Pembeli: {{ $order->buyer->name }}</span>
                                    </div>
                                    <span class="text-xs font-mono font-bold text-rl-secondary">#{{ $order->invoice_number }}</span>
                                </div>
                                <h3 class="text-base font-bold text-rl-text">{{ $firstItem?->product_title_snapshot ?? 'Produk Marketplace' }}</h3>
                                @if($order->items->count() > 1)
                                    <p class="text-xs text-rl-muted mt-0.5">+ {{ $order->items->count() - 1 }} barang lainnya</p>
                                @endif
                            </div>

                            <div class="pt-3 border-t border-rl-border flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <div class="text-[10px] font-mono uppercase text-rl-muted">Pendapatan Bersih Anda</div>
                                    <div class="text-lg font-bold font-mono text-rl-text tabular-nums">Rp {{ number_format($order->seller_amount, 0, ',', '.') }}</div>
                                </div>
                                <a href="{{ route('marketplace.orders.show', $order->id) }}" class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                    Kelola Pesanan
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-14 rounded-lg bg-rl-surface border border-rl-border space-y-3">
                        <h3 class="text-base font-bold text-rl-text font-display">Belum ada penjualan</h3>
                        <p class="text-xs text-rl-secondary max-w-sm mx-auto">Mulai jual perlengkapan lari atau merchandise komunitas Anda di Marketplace RuangLari.</p>
                        @if(Auth::user()->is_seller)
                            <a href="{{ route('marketplace.seller.products.create') }}" class="inline-block px-5 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition">
                                Jual Barang Sekarang
                            </a>
                        @else
                            <a href="{{ route('marketplace.seller.register') }}" class="inline-block px-5 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition">
                                Daftar Sebagai Penjual
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
function payProgram(orderId, button) {
    if (button) { button.disabled = true; button.innerHTML = 'Memproses...'; }
    fetch('{{ url("marketplace/checkout/program") }}/' + orderId + '/pay', {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.snap_token) {
            window.snap.pay(data.snap_token, {
                onSuccess: () => { window.location.href = "{{ route('marketplace.orders.index') }}?tab=programs&payment=success"; },
                onPending: () => { alert("Menunggu pembayaran Anda."); window.location.reload(); },
                onError: () => { alert("Pembayaran gagal."); window.location.reload(); },
                onClose: () => { if (button) { button.disabled = false; button.innerHTML = 'Bayar Sekarang'; } }
            });
        } else {
            alert('Gagal mengambil token pembayaran.');
            if (button) { button.disabled = false; button.innerHTML = 'Bayar Sekarang'; }
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan koneksi.');
        if (button) { button.disabled = false; button.innerHTML = 'Bayar Sekarang'; }
    });
}

function payPurchase(orderId, button) {
    if (button) { button.disabled = true; button.innerHTML = 'Memproses...'; }
    fetch('{{ url("marketplace/checkout") }}/' + orderId + '/pay', {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.snap_token) {
            window.snap.pay(data.snap_token, {
                onSuccess: () => { window.location.href = "{{ route('marketplace.orders.index') }}?tab=purchases&payment=success"; },
                onPending: () => { alert("Menunggu pembayaran Anda."); window.location.reload(); },
                onError: () => { alert("Pembayaran gagal."); window.location.reload(); },
                onClose: () => { if (button) { button.disabled = false; button.innerHTML = 'Bayar Sekarang'; } }
            });
        } else {
            alert('Gagal mengambil token pembayaran.');
            if (button) { button.disabled = false; button.innerHTML = 'Bayar Sekarang'; }
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan koneksi.');
        if (button) { button.disabled = false; button.innerHTML = 'Bayar Sekarang'; }
    });
}
</script>
@endpush
@endsection
