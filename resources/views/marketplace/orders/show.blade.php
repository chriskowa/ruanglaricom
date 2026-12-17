@extends('layouts.pacerhub', ['withSidebar' => true, 'supportsLightTheme' => true])

@section('title', 'Pesanan #' . $order->invoice_number . ' — RuangLari Marketplace')

@section('content')
<div class="pt-0 pb-20 px-4 sm:px-6 lg:px-8 max-w-6xl mx-auto min-h-screen bg-rl-bg text-rl-text">
    <div class="pt-4 md:pt-6 space-y-6">

        {{-- Breadcrumb --}}
        <nav class="flex text-xs text-rl-secondary" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-2">
                <li><a href="{{ route('marketplace.index') }}" class="hover:text-rl-text transition-colors">Marketplace</a></li>
                <li class="text-rl-muted">/</li>
                <li><a href="{{ route('marketplace.orders.index') }}" class="hover:text-rl-text transition-colors">Daftar Pesanan</a></li>
                <li class="text-rl-muted">/</li>
                <li class="text-rl-text font-mono font-bold">#{{ $order->invoice_number }}</li>
            </ol>
        </nav>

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

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            {{-- Left Column: Order Header, Stepper, Items & Shipping --}}
            <div class="lg:col-span-7 space-y-6">

                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pb-4 border-b border-rl-border">
                        <div>
                            <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-rl-accent">Nomor Transaksi</div>
                            <h1 class="text-xl sm:text-2xl font-bold text-rl-text font-mono tracking-tight mt-0.5">
                                #{{ $order->invoice_number }}
                            </h1>
                            <p class="text-xs text-rl-muted mt-1 font-mono">
                                Dibuat: {{ $order->created_at->format('d/m/Y H:i') }}
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded text-xs font-bold uppercase border
                            {{ match($order->status) {
                                'completed' => 'bg-rl-surface-2 text-rl-text border-rl-border',
                                'shipped', 'delivered' => 'bg-sky-500/15 text-sky-400 border-sky-500/30',
                                'paid', 'processing', 'packing' => 'bg-rl-accent text-rl-accent-fg border-transparent',
                                'disputed', 'return_in_progress' => 'bg-red-500/15 text-red-500 border-red-500/30',
                                default => 'bg-amber-500/15 text-amber-500 border-amber-500/30',
                            } }}">
                            {{ $order->status_label }}
                        </span>
                    </div>

                    {{-- Transaction Stepper --}}
                    <div>
                        <p class="text-xs font-semibold text-rl-secondary mb-3">Tahapan Status Pesanan</p>
                        @php
                            $stepOrder = ['paid' => 1, 'processing' => 2, 'packing' => 3, 'shipped' => 4, 'delivered' => 5, 'completed' => 6];
                            $currentStep = $stepOrder[$order->status] ?? 0;
                            if (in_array($order->status, ['disputed', 'return_in_progress', 'refunded'], true)) {
                                $currentStep = 99;
                            }
                        @endphp
                        <div class="grid grid-cols-5 gap-1.5 sm:gap-2 text-center text-[11px] font-mono">
                            <div class="p-2 rounded-md border {{ $currentStep >= 1 ? 'border-rl-accent bg-rl-surface-2 text-rl-text font-bold' : 'border-rl-border bg-rl-surface-2 text-rl-muted' }}">1. Dibayar</div>
                            <div class="p-2 rounded-md border {{ $currentStep >= 2 ? 'border-rl-accent bg-rl-surface-2 text-rl-text font-bold' : 'border-rl-border bg-rl-surface-2 text-rl-muted' }}">2. Proses</div>
                            <div class="p-2 rounded-md border {{ $currentStep >= 3 ? 'border-rl-accent bg-rl-surface-2 text-rl-text font-bold' : 'border-rl-border bg-rl-surface-2 text-rl-muted' }}">3. Kemas</div>
                            <div class="p-2 rounded-md border {{ $currentStep >= 4 ? 'border-rl-accent bg-rl-surface-2 text-rl-text font-bold' : 'border-rl-border bg-rl-surface-2 text-rl-muted' }}">4. Kirim</div>
                            <div class="p-2 rounded-md border {{ $currentStep >= 6 ? 'border-transparent bg-rl-accent text-rl-accent-fg font-bold' : ($currentStep == 5 ? 'border-sky-500/40 bg-sky-500/15 text-sky-400 font-bold' : 'border-rl-border bg-rl-surface-2 text-rl-muted') }}">5. Selesai</div>
                        </div>
                    </div>

                    @if(in_array($order->status, ['disputed', 'return_in_progress', 'refunded']))
                        <div class="p-4 rounded-md border {{ $order->status === 'refunded' ? 'border-rl-border bg-rl-surface-2 text-rl-text' : 'border-red-500/30 bg-red-500/10 text-red-500' }} space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold">
                                    @if($order->status === 'disputed') Komplain Diajukan Pembeli
                                    @elseif($order->status === 'return_in_progress') Pengembalian Barang (Retur)
                                    @elseif($order->status === 'refunded') Transaksi Dibatalkan &amp; Refund Selesai
                                    @endif
                                </span>
                                @if($order->disputed_at)
                                    <span class="font-mono text-[11px] opacity-80">{{ $order->disputed_at->format('d/m/Y H:i') }}</span>
                                @endif
                            </div>
                            <p class="text-rl-secondary">
                                <strong>Alasan:</strong> {{ ucfirst(str_replace('_', ' ', $order->dispute_reason ?: 'Barang tidak sesuai')) }} &mdash; &ldquo;{{ $order->dispute_notes }}&rdquo;
                            </p>
                            @if(!empty($order->dispute_proof_images) && is_array($order->dispute_proof_images))
                                <div class="pt-2">
                                    <p class="text-xs text-rl-text font-semibold mb-1.5">Foto Bukti Fisik:</p>
                                    <div class="flex gap-2">
                                        @foreach($order->dispute_proof_images as $proof)
                                            <a href="{{ asset('storage/' . $proof) }}" target="_blank" class="w-16 h-16 rounded-md overflow-hidden border border-rl-border bg-rl-surface block shrink-0 hover:border-rl-accent transition">
                                                <img src="{{ asset('storage/' . $proof) }}" alt="Bukti" class="w-full h-full object-cover">
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if($order->return_tracking_number)
                                <div class="pt-2 border-t border-rl-border text-rl-text">
                                    <strong>Resi Retur:</strong> <span class="font-bold font-mono text-rl-accent">{{ $order->return_tracking_number }}</span> ({{ strtoupper($order->return_courier ?: 'Ekspedisi') }})
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Items List --}}
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                    <h2 class="text-sm font-bold text-rl-text font-display pb-3 border-b border-rl-border">Daftar Produk Dipesan</h2>
                    <div class="space-y-3">
                        @foreach($order->items as $item)
                            <div class="flex items-center gap-4 p-3.5 rounded-md bg-rl-surface-2 border border-rl-border">
                                <div class="w-14 h-14 rounded-md overflow-hidden bg-rl-surface border border-rl-border shrink-0 flex items-center justify-center p-1">
                                    @if($item->product && $item->product->primaryImage)
                                        <img src="{{ asset('storage/' . $item->product->primaryImage->image_path) }}" class="max-h-full max-w-full object-contain" alt="{{ $item->product_title_snapshot }}">
                                    @else
                                        <span class="text-[10px] text-rl-muted font-mono">NO IMG</span>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-rl-text truncate">{{ $item->product_title_snapshot }}</p>
                                    <p class="text-xs text-rl-muted font-mono mt-0.5">{{ $item->quantity }} x Rp {{ number_format($item->price_snapshot, 0, ',', '.') }}</p>
                                </div>
                                <div class="text-right font-bold text-rl-text font-mono text-sm tabular-nums shrink-0">
                                    Rp {{ number_format($item->price_snapshot * $item->quantity, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Shipping Details --}}
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-3 text-xs">
                    <h2 class="text-sm font-bold text-rl-text font-display pb-3 border-b border-rl-border">Informasi Pengiriman</h2>
                    <div class="space-y-3">
                        <div class="flex justify-between gap-2">
                            <span class="text-rl-muted">Penerima Paket</span>
                            <span class="text-rl-text font-bold text-right">{{ $order->shipping_name ?? '-' }} ({{ $order->shipping_phone ?? '-' }})</span>
                        </div>
                        <div>
                            <span class="text-rl-muted block mb-1">Alamat Tujuan</span>
                            <p class="text-rl-text bg-rl-surface-2 p-3 rounded-md border border-rl-border leading-relaxed">
                                {{ $order->shipping_address ?? '-' }}<br>
                                {{ $order->shipping_city ?? '' }}{{ $order->shipping_postal_code ? ' ' . $order->shipping_postal_code : '' }}
                            </p>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-rl-muted">Layanan Kurir</span>
                            <span class="text-rl-text font-bold uppercase font-mono">
                                {{ $order->shipping_courier ?: '-' }} {{ $order->shipping_service_name ? '(' . $order->shipping_service_name . ')' : '' }}
                            </span>
                        </div>
                        @if($order->shipping_tracking_number)
                            <div class="flex justify-between items-center gap-2">
                                <span class="text-rl-muted">Nomor Resi</span>
                                <span class="text-rl-accent font-mono font-bold text-xs bg-rl-surface-2 px-2.5 py-1 rounded border border-rl-border">
                                    {{ $order->shipping_tracking_number }}
                                </span>
                            </div>
                        @endif
                        @if($order->shipping_note)
                            <div>
                                <span class="text-rl-muted block mb-1">Catatan Pengiriman</span>
                                <p class="text-rl-secondary bg-rl-surface-2 p-2.5 rounded-md border border-rl-border">&ldquo;{{ $order->shipping_note }}&rdquo;</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right Column: Actions & Summary --}}
            <aside class="lg:col-span-5 lg:sticky lg:top-20">
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                    <h2 class="text-sm font-bold text-rl-text font-display pb-3 border-b border-rl-border">
                        Aksi &amp; Pengelolaan Pesanan
                    </h2>

                    @php
                        $isBuyer = (auth()->id() == $order->buyer_id);
                        $isSeller = (auth()->id() == $order->seller_id);
                        $isAdmin = auth()->user()?->isAdmin();
                    @endphp

                    @if($order->status === 'pending')
                        <div class="space-y-3">
                            <p class="text-xs text-amber-500 font-semibold">Menunggu penyelesaian pembayaran oleh pembeli.</p>
                            @if($isBuyer)
                                <button id="pay-now-btn" type="button" onclick="payPurchase({{ $order->id }})"
                                        class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer">
                                    Bayar Sekarang
                                </button>
                            @endif
                        </div>
                    @elseif($order->status === 'paid')
                        <div class="space-y-3">
                            <p class="text-xs text-rl-secondary">Pembayaran dikonfirmasi dan ditampung aman di escrow RuangLari.</p>
                            @if($isSeller || $isAdmin)
                                <form action="{{ route('marketplace.seller.orders.process', $order->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer">
                                        Proses Pesanan
                                    </button>
                                </form>
                            @else
                                <p class="text-xs text-rl-muted">Menunggu penjual memproses pesanan.</p>
                            @endif
                        </div>
                    @elseif($order->status === 'processing')
                        <div class="space-y-3">
                            <p class="text-xs text-rl-secondary">Penjual sedang menyiapkan barang pesanan.</p>
                            @if($isSeller || $isAdmin)
                                <form action="{{ route('marketplace.seller.orders.pack', $order->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text font-semibold text-xs hover:border-rl-accent transition cursor-pointer">
                                        Tandai Sedang Dikemas
                                    </button>
                                </form>
                            @else
                                <p class="text-xs text-rl-muted">Barang sedang disiapkan oleh penjual.</p>
                            @endif
                        </div>
                    @elseif($order->status === 'packing')
                        <div class="space-y-4">
                            <p class="text-xs text-rl-secondary">Barang selesai dikemas dan siap dikirim.</p>
                            @if($isSeller || $isAdmin)
                                <form action="{{ route('marketplace.seller.orders.ship', $order->id) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label class="block text-xs text-rl-secondary font-semibold mb-1">Kurir Pengiriman</label>
                                        <input type="text" name="shipping_courier" value="{{ $order->shipping_courier }}" required placeholder="Contoh: JNE / SiCepat"
                                               class="w-full h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent">
                                    </div>
                                    <div>
                                        <label class="block text-xs text-rl-secondary font-semibold mb-1">Nomor Resi Pengiriman</label>
                                        <input type="text" name="shipping_tracking_number" required placeholder="Nomor Resi / AWB"
                                               class="w-full h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-mono text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent">
                                    </div>
                                    <button type="submit" class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer">
                                        Kirim Pesanan &amp; Input Resi
                                    </button>
                                </form>
                            @else
                                <p class="text-xs text-rl-muted">Menunggu penjual menyerahkan paket ke kurir.</p>
                            @endif
                        </div>
                    @elseif($order->status === 'shipped')
                        <div class="space-y-3">
                            <p class="text-xs text-rl-secondary">Barang sedang dalam pengantaran ekspedisi.</p>
                            @if($isBuyer || $isAdmin)
                                <form action="{{ route('marketplace.orders.delivered', $order->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer">
                                        Konfirmasi Barang Sudah Tiba
                                    </button>
                                </form>
                            @else
                                <p class="text-xs text-rl-muted">Pesanan sedang dalam pengiriman ke pembeli.</p>
                            @endif
                        </div>
                    @elseif($order->status === 'delivered')
                        <div class="space-y-3">
                            <p class="text-xs text-rl-secondary leading-relaxed">Barang telah sampai. Periksa kondisi fisik sebelum menyelesaikan transaksi.</p>
                            @if($isBuyer || $isAdmin)
                                <form action="{{ route('marketplace.orders.completed', $order->id) }}" method="POST"
                                      onsubmit="return confirm('Apakah Anda yakin barang sesuai? Dana akan dicairkan ke penjual.')">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer">
                                        Setujui &amp; Selesaikan Pesanan
                                    </button>
                                </form>
                                <button type="button" onclick="document.getElementById('dispute-modal').classList.remove('hidden')"
                                        class="w-full py-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-rl-secondary hover:text-red-500 font-semibold text-xs transition cursor-pointer">
                                    Barang Tidak Sesuai (Ajukan Komplain)
                                </button>
                            @else
                                <p class="text-xs text-rl-muted">Menunggu pembeli memeriksa barang.</p>
                            @endif
                        </div>
                    @elseif($order->status === 'disputed')
                        <div class="space-y-3">
                            <p class="text-xs text-red-500 font-semibold">Komplain sedang berlangsung. Dana escrow ditahan sementara.</p>
                            @if($isSeller || $isAdmin)
                                <form action="{{ route('marketplace.orders.accept-return', $order->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text font-semibold text-xs hover:border-rl-accent transition cursor-pointer">
                                        Setujui Pengembalian Barang (Retur)
                                    </button>
                                </form>
                            @endif
                        </div>
                    @elseif($order->status === 'return_in_progress')
                        <div class="space-y-3">
                            @if($isBuyer && !$order->return_tracking_number)
                                <form action="{{ route('marketplace.orders.return-tracking', $order->id) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <p class="text-xs text-rl-secondary">Pengajuan retur disetujui. Input nomor resi pengembalian:</p>
                                    <div>
                                        <label class="block text-xs text-rl-secondary font-semibold mb-1">Kurir Retur</label>
                                        <input type="text" name="return_courier" required placeholder="Contoh: JNE / J&T"
                                               class="w-full h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text">
                                    </div>
                                    <div>
                                        <label class="block text-xs text-rl-secondary font-semibold mb-1">Nomor Resi Retur</label>
                                        <input type="text" name="return_tracking_number" required placeholder="Nomor Resi Pengiriman Retur"
                                               class="w-full h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-mono text-rl-text">
                                    </div>
                                    <button type="submit" class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs cursor-pointer">
                                        Simpan Resi Retur
                                    </button>
                                </form>
                            @elseif(($isSeller || $isAdmin) && $order->return_tracking_number)
                                <p class="text-xs text-rl-secondary">Barang retur sedang dikirim kembali oleh pembeli.</p>
                                <form action="{{ route('marketplace.orders.confirm-return', $order->id) }}" method="POST"
                                      onsubmit="return confirm('Konfirmasi barang retur diterima? Dana 100% akan direfund ke pembeli.')">
                                    @csrf
                                    <button type="submit" class="w-full py-3 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs cursor-pointer">
                                        Konfirmasi Retur Diterima (Refund)
                                    </button>
                                </form>
                            @else
                                <p class="text-xs text-rl-muted">Menunggu proses pengiriman barang retur.</p>
                            @endif
                        </div>
                    @elseif($order->status === 'completed')
                        <div class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-center space-y-1">
                            <div class="text-xs font-bold text-rl-accent font-mono uppercase">Selesai</div>
                            <p class="text-xs text-rl-secondary">Dana telah dicairkan ke saldo dompet penjual.</p>
                        </div>
                    @elseif($order->status === 'refunded')
                        <div class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-center space-y-1">
                            <div class="text-xs font-bold text-rl-text font-mono uppercase">Refund Selesai</div>
                            <p class="text-xs text-rl-secondary">Dana 100% telah dikembalikan ke saldo dompet pembeli.</p>
                        </div>
                    @endif

                    {{-- Financial Breakdown --}}
                    <div class="pt-4 border-t border-rl-border space-y-2 text-xs">
                        <div class="flex justify-between text-rl-secondary">
                            <span>Subtotal Produk</span>
                            <span class="text-rl-text font-mono font-bold tabular-nums">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-rl-secondary">
                            <span>Ongkos Kirim</span>
                            <span class="text-rl-text font-mono font-bold tabular-nums">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                        </div>
                        <div class="border-t border-rl-border pt-3 flex justify-between items-center font-bold">
                            <span class="text-rl-text">Total Pembayaran</span>
                            <span class="text-rl-accent font-mono text-base tabular-nums">Rp {{ number_format($order->grand_total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    {{-- Parties Info --}}
                    <div class="pt-4 border-t border-rl-border grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-rl-muted block mb-0.5">Pembeli</span>
                            <span class="text-rl-text font-semibold">{{ $order->buyer->name ?? 'Pembeli' }}</span>
                        </div>
                        <div>
                            <span class="text-rl-muted block mb-0.5">Penjual</span>
                            <span class="text-rl-text font-semibold">{{ $order->seller->name ?? 'Penjual' }}</span>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>

{{-- Dispute Modal --}}
<div id="dispute-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80">
    <div class="bg-rl-surface border border-rl-border rounded-lg p-6 max-w-lg w-full space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-rl-border">
            <h3 class="text-sm font-bold text-rl-text font-display">Ajukan Komplain Barang</h3>
            <button type="button" onclick="document.getElementById('dispute-modal').classList.add('hidden')" class="text-xs font-bold text-rl-muted hover:text-rl-text cursor-pointer">Tutup</button>
        </div>

        <form action="{{ route('marketplace.orders.dispute', $order->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block text-xs text-rl-secondary font-semibold mb-1.5">Jenis Masalah</label>
                <select name="dispute_reason" required class="w-full h-10 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text focus:outline-none focus:border-rl-accent">
                    <option value="not_as_described">Barang Tidak Sesuai Foto / Deskripsi Listing</option>
                    <option value="damaged">Barang Rusak / Cacat Fisik</option>
                    <option value="wrong_item">Salah Kirim Barang / Salah Ukuran</option>
                    <option value="fake">Barang Palsu / Tidak Original</option>
                    <option value="other">Masalah Lainnya</option>
                </select>
            </div>

            <div>
                <label class="block text-xs text-rl-secondary font-semibold mb-1.5">Rincian Penjelasan Masalah</label>
                <textarea name="dispute_notes" rows="3" required placeholder="Jelaskan ketidaksesuaian barang secara jelas..."
                          class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent resize-none"></textarea>
            </div>

            <div>
                <label class="block text-xs text-rl-secondary font-semibold mb-1.5">Upload Foto Bukti Fisik (Maksimal 3 Foto)</label>
                <input type="file" name="dispute_proofs[]" multiple accept="image/*"
                       class="w-full bg-rl-surface-2 border border-rl-border rounded-md p-2 text-xs text-rl-text file:mr-3 file:py-1 file:px-3 file:rounded file:border file:border-rl-border file:text-xs file:font-semibold file:bg-rl-surface file:text-rl-text">
            </div>

            <div class="flex gap-3 pt-3 border-t border-rl-border">
                <button type="button" onclick="document.getElementById('dispute-modal').classList.add('hidden')"
                        class="flex-1 py-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-rl-secondary font-semibold hover:text-rl-text transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="flex-1 py-2.5 rounded-md bg-red-600 hover:bg-red-500 text-white font-bold transition cursor-pointer">
                    Kirim Komplain
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@if($order->status == 'pending')
@push('scripts')
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
<script type="text/javascript">
function payPurchase(orderId) {
    const btn = document.getElementById('pay-now-btn');
    if (btn) { btn.disabled = true; btn.textContent = 'Memproses...'; }
    fetch('{{ route("marketplace.checkout.pay", $order->id) }}', {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.snap_token) {
            window.snap.pay(data.snap_token, {
                onSuccess: () => { window.location.href = "{{ route('marketplace.orders.show', $order->id) }}?payment=success"; },
                onPending: () => { window.location.reload(); },
                onError: () => { alert("Pembayaran gagal."); window.location.reload(); },
                onClose: () => { if (btn) { btn.disabled = false; btn.textContent = 'Bayar Sekarang'; } }
            });
        } else {
            alert('Gagal mengambil sesi pembayaran.');
            if (btn) { btn.disabled = false; btn.textContent = 'Bayar Sekarang'; }
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan koneksi.');
        if (btn) { btn.disabled = false; btn.textContent = 'Bayar Sekarang'; }
    });
}
</script>
@endpush
@endif
