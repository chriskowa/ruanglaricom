@extends('layouts.pacerhub', ['withSidebar' => true, 'supportsLightTheme' => true])

@section('title', 'Keranjang Belanja — RuangLari')

@section('content')
<div class="min-h-screen pt-0 pb-20 px-4 sm:px-6 lg:px-8 bg-rl-bg text-rl-text">
    <div class="max-w-7xl mx-auto pt-4 md:pt-6 space-y-6">

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-rl-border">
            <div>
                <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-rl-accent">Marketplace &amp; Program</div>
                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text font-display tracking-tight mt-1">
                    Keranjang Belanja
                </h1>
                <p class="text-xs sm:text-sm text-rl-secondary mt-1">
                    Periksa kembali perlengkapan lari atau program latihan pilihan Anda sebelum lanjut ke pembayaran.
                </p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ route('marketplace.index') }}"
                   class="px-4 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                    &larr; Lanjut Belanja
                </a>
                @if($cartItems->isNotEmpty())
                    <form action="{{ route('marketplace.cart.clear') }}" method="POST"
                          onsubmit="return confirm('Kosongkan seluruh keranjang belanja Anda?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3.5 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-red-500 hover:bg-red-500/10 transition cursor-pointer">
                            Kosongkan
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-text flex items-center gap-2.5">
                <span class="px-1.5 py-0.5 rounded bg-rl-accent text-rl-accent-fg font-mono text-[10px] font-bold">OK</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-3.5 rounded-md bg-red-500/10 border border-red-500/30 text-xs font-semibold text-red-500">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Left: Cart Items --}}
            <div class="lg:col-span-8 space-y-4">
                @forelse($cartItems as $item)
                    @php
                        $isProduct = (bool) $item->product_id;
                        $title = $isProduct ? ($item->product->title ?? 'Produk Marketplace') : ($item->program->title ?? 'Program Latihan');
                        $url = $isProduct
                            ? ($item->product ? route('marketplace.show', $item->product->slug) : route('marketplace.index'))
                            : ($item->program ? route('programs.show', $item->program->slug) : route('programs.index'));
                        $subtitle = $isProduct
                            ? ('Penjual: ' . ($item->product->seller->name ?? 'Penjual RuangLari'))
                            : ('Coach: ' . ($item->program->coach->name ?? 'Coach RuangLari'));
                    @endphp

                    <article class="rounded-lg bg-rl-surface border border-rl-border p-4 sm:p-5 transition hover:border-rl-border-strong">
                        <div class="flex flex-col sm:flex-row gap-4 sm:gap-5">
                            {{-- Thumbnail --}}
                            <a href="{{ $url }}"
                               class="w-full sm:w-28 h-32 sm:h-28 rounded-md overflow-hidden shrink-0 border border-rl-border bg-rl-surface-2 flex items-center justify-center p-2">
                                @if($isProduct && $item->product && $item->product->primaryImage)
                                    <img src="{{ asset('storage/' . $item->product->primaryImage->image_path) }}"
                                         alt="{{ $title }}"
                                         class="max-h-full max-w-full object-contain">
                                @elseif(!$isProduct && $item->program)
                                    <img src="{{ $item->program->image_url }}"
                                         alt="{{ $title }}"
                                         class="w-full h-full object-cover rounded">
                                @else
                                    <span class="text-[11px] font-mono text-rl-muted">NO IMG</span>
                                @endif
                            </a>

                            {{-- Item Info --}}
                            <div class="flex-1 min-w-0 flex flex-col justify-between gap-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="inline-block px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono font-bold uppercase text-rl-accent mb-1.5">
                                            {{ $isProduct ? 'Produk Marketplace' : 'Program Latihan' }}
                                        </span>
                                        <h2 class="text-base font-bold text-rl-text leading-snug">
                                            <a href="{{ $url }}" class="hover:underline">{{ $title }}</a>
                                        </h2>
                                        <p class="text-xs text-rl-muted mt-0.5">{{ $subtitle }}</p>

                                        @if($isProduct && $item->product)
                                            <div class="flex flex-wrap gap-1.5 mt-2">
                                                <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[11px] font-mono text-rl-secondary">
                                                    Ukuran: {{ $item->product->size ?: '-' }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[11px] font-mono text-rl-secondary">
                                                    {{ $item->product->condition === 'new' ? 'Baru' : 'Bekas' }}
                                                </span>
                                                @if($item->product->is_sold || $item->product->stock < 1)
                                                    <span class="px-2 py-0.5 rounded bg-red-500/15 border border-red-500/30 text-[11px] font-semibold text-red-500">
                                                        Stok Habis
                                                    </span>
                                                @elseif($item->product->isReservedByOther())
                                                    <span class="px-2 py-0.5 rounded bg-amber-500/15 border border-amber-500/30 text-[11px] font-semibold text-amber-500">
                                                        Di-checkout pembeli lain (sisa {{ $item->product->getReservationRemainingMinutes() }}m)
                                                    </span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <form action="{{ route('marketplace.cart.remove', $item->id) }}" method="POST" class="shrink-0">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-2.5 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-muted hover:text-red-500 hover:border-red-500/40 transition cursor-pointer"
                                                title="Hapus dari keranjang">
                                            Hapus
                                        </button>
                                    </form>
                                </div>

                                <div class="flex items-center justify-between gap-4 pt-3 border-t border-rl-border">
                                    {{-- Quantity Stepper --}}
                                    <div class="inline-flex items-center rounded-md bg-rl-surface-2 border border-rl-border p-0.5">
                                        <button type="button"
                                                onclick="updateQuantity({{ $item->id }}, {{ $item->quantity - 1 }})"
                                                class="w-7 h-7 flex items-center justify-center rounded text-sm font-mono font-bold text-rl-text hover:bg-rl-surface transition cursor-pointer disabled:opacity-40"
                                                {{ $item->quantity <= 1 ? 'disabled' : '' }}>
                                            -
                                        </button>
                                        <span class="w-8 text-center font-mono font-bold text-xs text-rl-text tabular-nums" id="qty-text-{{ $item->id }}">
                                            {{ $item->quantity }}
                                        </span>
                                        <button type="button"
                                                onclick="updateQuantity({{ $item->id }}, {{ $item->quantity + 1 }})"
                                                class="w-7 h-7 flex items-center justify-center rounded text-sm font-mono font-bold text-rl-text hover:bg-rl-surface transition cursor-pointer disabled:opacity-40"
                                                {{ $item->quantity >= 10 ? 'disabled' : '' }}>
                                            +
                                        </button>
                                    </div>

                                    <div class="text-right">
                                        <div class="text-[10px] font-mono uppercase text-rl-muted">Subtotal</div>
                                        <div class="text-base font-bold font-mono text-rl-text tabular-nums">
                                            Rp <span id="subtotal-{{ $item->id }}">{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-10 sm:p-12 text-center space-y-3">
                        <div class="text-xs font-mono uppercase tracking-widest text-rl-muted">Keranjang Kosong</div>
                        <h2 class="text-lg font-bold text-rl-text font-display">Belum Ada Item di Keranjang</h2>
                        <p class="text-xs sm:text-sm text-rl-secondary max-w-md mx-auto">
                            Jelajahi Marketplace RuangLari untuk menemukan perlengkapan lari, jersey komunitas, atau program latihan pilihan.
                        </p>
                        <div class="pt-2 flex flex-wrap justify-center gap-3">
                            <a href="{{ route('marketplace.index') }}"
                               class="px-5 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition">
                                Jelajahi Marketplace
                            </a>
                            <a href="{{ route('programs.index') }}"
                               class="px-5 py-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text text-xs font-bold hover:border-rl-accent transition">
                                Lihat Program Lari
                            </a>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Right: Order Summary --}}
            <aside class="lg:col-span-4 lg:sticky lg:top-20">
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                    <h2 class="text-base font-bold text-rl-text font-display pb-3.5 border-b border-rl-border">
                        Ringkasan Belanja
                    </h2>

                    <div class="space-y-3 text-xs">
                        <div class="flex items-center justify-between text-rl-secondary">
                            <span>Total Item</span>
                            <span class="font-mono font-bold text-rl-text tabular-nums">{{ $cartItems->count() }} item</span>
                        </div>
                        <div class="flex items-center justify-between text-rl-secondary">
                            <span>Subtotal</span>
                            <span class="font-mono font-bold text-rl-text tabular-nums">Rp <span id="cart-subtotal">{{ number_format($subtotal, 0, ',', '.') }}</span></span>
                        </div>
                        <div class="flex items-center justify-between text-rl-secondary">
                            <span>Ongkos Kirim</span>
                            <span class="font-mono text-rl-muted">Dihitung saat checkout</span>
                        </div>
                        <div class="pt-3.5 border-t border-rl-border flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-rl-text">Total Estimasi</span>
                            <span class="text-xl font-extrabold font-mono text-rl-accent tabular-nums">
                                Rp <span id="cart-total">{{ number_format($total, 0, ',', '.') }}</span>
                            </span>
                        </div>
                    </div>

                    @if($cartItems->isNotEmpty())
                        @php
                            $firstProduct = $cartItems->first(fn ($it) => ! empty($it->product_id));
                            $hasPrograms = $cartItems->contains(fn ($it) => ! empty($it->program_id));
                            $isFirstProductBlocked = $firstProduct && $firstProduct->product && (
                                $firstProduct->product->is_sold ||
                                $firstProduct->product->stock < 1 ||
                                $firstProduct->product->isReservedByOther()
                            );
                        @endphp

                        @if($firstProduct)
                            @if($isFirstProductBlocked)
                                <div class="p-3.5 rounded-md bg-amber-500/10 border border-amber-500/30 space-y-2">
                                    <div class="text-xs font-bold text-amber-500">Item Terkunci Sementara</div>
                                    <p class="text-xs text-rl-secondary leading-relaxed">
                                        Stok item sedang dalam proses checkout pembeli lain atau sudah habis.
                                    </p>
                                    <button type="button" disabled
                                            class="w-full py-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-rl-muted text-xs font-bold cursor-not-allowed">
                                        Checkout Tidak Tersedia
                                    </button>
                                </div>
                            @else
                                <form action="{{ route('marketplace.checkout.init') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $firstProduct->product_id }}">
                                    <button type="submit"
                                            class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg text-xs sm:text-sm font-bold hover:opacity-90 transition cursor-pointer">
                                        Lanjut ke Checkout Produk &rarr;
                                    </button>
                                </form>
                            @endif
                        @endif

                        @if($hasPrograms)
                            <a href="{{ route('marketplace.checkout.index') }}"
                               class="block w-full text-center py-3 rounded-md {{ $firstProduct ? 'bg-rl-surface-2 border border-rl-border text-rl-text hover:border-rl-accent' : 'bg-rl-accent text-rl-accent-fg hover:opacity-90' }} text-xs sm:text-sm font-bold transition">
                                Checkout Program Latihan &rarr;
                            </a>
                        @endif
                    @endif

                    <div class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-secondary leading-relaxed">
                        <strong class="text-rl-text block mb-0.5">Escrow Resmi RuangLari</strong>
                        Pembayaran melalui Dompet RuangLari atau gateway resmi ditahan aman hingga barang diterima.
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>

<script>
async function updateQuantity(cartId, newQty) {
    if (newQty < 1) return;
    try {
        const res = await fetch(`/marketplace/cart/${cartId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ quantity: newQty })
        });
        const data = await res.json();
        if (data.success) {
            document.getElementById(`qty-text-${cartId}`).innerText = newQty;
            document.getElementById(`subtotal-${cartId}`).innerText = new Intl.NumberFormat('id-ID').format(data.subtotal);
            document.getElementById('cart-subtotal').innerText = new Intl.NumberFormat('id-ID').format(data.total);
            document.getElementById('cart-total').innerText = new Intl.NumberFormat('id-ID').format(data.total);
        }
    } catch (e) {
        console.error(e);
    }
}
</script>
@endsection
