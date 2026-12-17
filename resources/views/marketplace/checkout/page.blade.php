@extends('layouts.pacerhub', ['withSidebar' => true, 'supportsLightTheme' => true])

@section('title', 'Checkout Marketplace — RuangLari')

@section('content')
<div class="min-h-screen pt-0 pb-20 px-4 sm:px-6 lg:px-8 bg-rl-bg text-rl-text">
    <div class="max-w-6xl mx-auto pt-4 md:pt-6 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-rl-border">
            <div>
                <div class="text-[11px] font-mono font-bold uppercase tracking-widest text-rl-accent">Marketplace Checkout</div>
                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text font-display tracking-tight mt-1">
                    Pengiriman &amp; Pembayaran
                </h1>
                <p class="text-xs sm:text-sm text-rl-secondary mt-1">
                    Lengkapi alamat penerima, pilih layanan kurir, lalu selesaikan pembayaran.
                </p>
            </div>
            <div class="text-left sm:text-right shrink-0">
                <div class="text-[11px] font-mono uppercase tracking-wider text-rl-muted">Invoice</div>
                <div class="text-sm font-mono font-bold text-rl-text">#{{ $order->invoice_number }}</div>
            </div>
        </div>

        @if(session('error'))
            <div class="p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-500 text-xs font-semibold">
                <strong>Transaksi Gagal:</strong> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-md bg-red-500/10 border border-red-500/30 text-red-500 text-xs">
                <p class="font-bold mb-1.5">Mohon periksa data berikut:</p>
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('marketplace.checkout.process', $order->id) }}" method="POST" id="marketplace-checkout-form">
            @csrf

            <input type="hidden" name="destination_city_id" id="destination_city_id" value="{{ old('destination_city_id', $order->destination_city_id) }}">
            <input type="hidden" name="shipping_courier" id="shipping_courier" value="{{ old('shipping_courier', $order->shipping_courier ?? 'jne') }}">
            <input type="hidden" name="shipping_service_name" id="shipping_service_name" value="{{ old('shipping_service_name', $order->shipping_service_name ?? 'REG') }}">
            <input type="hidden" name="shipping_etd" id="shipping_etd" value="{{ old('shipping_etd', $order->shipping_etd ?? '2-3 hari') }}">
            <input type="hidden" name="shipping_cost" id="shipping_cost_input" value="{{ old('shipping_cost', $order->shipping_cost ?? 20000) }}">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                {{-- Left Column: Steps 1 & 2 --}}
                <div class="lg:col-span-8 space-y-6">

                    {{-- Step 1: Alamat & Kurir --}}
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                        <div class="flex items-center gap-3 pb-4 border-b border-rl-border">
                            <span class="w-6 h-6 rounded-md bg-rl-accent text-rl-accent-fg font-mono font-bold text-xs flex items-center justify-center">1</span>
                            <h2 class="text-base font-bold text-rl-text font-display">Alamat &amp; Pengiriman</h2>
                        </div>

                        {{-- Origin Seller Info --}}
                        <div class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[10px] font-mono uppercase tracking-wider text-rl-muted font-semibold">Lokasi Asal Pengiriman (Penjual)</div>
                                <div class="text-sm font-bold text-rl-text truncate mt-0.5">
                                    {{ $order->seller?->name ?? 'Penjual RuangLari' }}
                                    <span class="text-rl-muted font-normal">&middot;</span>
                                    <span class="text-rl-accent">{{ $originCity ?? ($order->seller?->city?->name ?? 'Jakarta Selatan') }}</span>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded bg-rl-surface border border-rl-border text-[10px] font-mono font-bold uppercase text-rl-secondary shrink-0">
                                Asal
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Nama Penerima *</label>
                                <input type="text"
                                       name="shipping_name"
                                       value="{{ old('shipping_name', $order->shipping_name ?? (auth()->user()->name ?? '')) }}"
                                       class="w-full h-10 px-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent"
                                       required>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Nomor HP / WhatsApp *</label>
                                <input type="text"
                                       name="shipping_phone"
                                       value="{{ old('shipping_phone', $order->shipping_phone ?? (auth()->user()->phone ?? '')) }}"
                                       class="w-full h-10 px-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-sm font-mono text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent"
                                       required>
                            </div>

                            <div class="sm:col-span-2 relative" id="checkout-city-autocomplete-wrapper">
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Kota / Kabupaten Tujuan *</label>
                                <div class="relative">
                                    <input type="text"
                                           name="shipping_city"
                                           id="input-shipping-city"
                                           value="{{ old('shipping_city', $order->shipping_city) }}"
                                           placeholder="Ketik kota tujuan (contoh: Malang, Jakarta Selatan, Surabaya)..."
                                           class="w-full h-10 px-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent"
                                           autocomplete="off"
                                           required>
                                    <div id="city-loading-spinner" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-xs font-mono text-rl-muted">
                                        ...
                                    </div>
                                </div>
                                <div id="checkout-city-autocomplete-list"
                                     class="hidden absolute left-0 right-0 top-full mt-1.5 bg-rl-surface border border-rl-border rounded-md shadow-lg z-50 max-h-56 overflow-y-auto divide-y divide-rl-border">
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Alamat Lengkap *</label>
                                <textarea name="shipping_address"
                                          rows="2"
                                          placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan..."
                                          class="w-full p-3 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent resize-none"
                                          required>{{ old('shipping_address', $order->shipping_address) }}</textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Kode Pos (Opsional)</label>
                                <input type="text"
                                       name="shipping_postal_code"
                                       id="input-shipping-postal"
                                       value="{{ old('shipping_postal_code', $order->shipping_postal_code) }}"
                                       placeholder="65111"
                                       class="w-full h-10 px-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-sm font-mono text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-rl-secondary mb-1.5">Catatan Pengiriman (Opsional)</label>
                                <input type="text"
                                       name="shipping_note"
                                       value="{{ old('shipping_note', $order->shipping_note) }}"
                                       placeholder="Misal: Titip di pos satpam"
                                       class="w-full h-10 px-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-sm text-rl-text placeholder:text-rl-muted focus:outline-none focus:border-rl-accent">
                            </div>
                        </div>

                        {{-- Shipping Courier Options --}}
                        <div class="pt-4 border-t border-rl-border space-y-3">
                            <div class="text-xs font-semibold text-rl-secondary">Pilihan Layanan Kurir</div>
                            <div id="shipping-courier-options" class="space-y-2.5">
                                @foreach($shippingOptions as $index => $opt)
                                    @php $isSelected = ($index === 0); @endphp
                                    <label class="courier-card flex items-center justify-between gap-3 p-3.5 rounded-md border bg-rl-surface-2 cursor-pointer transition {{ $isSelected ? 'border-rl-accent' : 'border-rl-border hover:border-rl-border-strong' }}">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <input type="radio"
                                                   name="courier_radio"
                                                   value="{{ $opt['courier_code'] }}"
                                                   data-service="{{ $opt['service'] }}"
                                                   data-cost="{{ $opt['cost'] }}"
                                                   data-etd="{{ $opt['etd'] }}"
                                                   data-courier="{{ $opt['courier_code'] }}"
                                                   class="shrink-0"
                                                   {{ $isSelected ? 'checked' : '' }}>
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-rl-text uppercase">{{ $opt['courier_name'] }} - {{ $opt['service'] }}</div>
                                                <div class="text-xs text-rl-muted truncate">{{ $opt['description'] }} (Estimasi: {{ $opt['etd'] }})</div>
                                            </div>
                                        </div>
                                        <div class="font-bold text-xs text-rl-text font-mono tabular-nums shrink-0">
                                            {{ $opt['formatted_cost'] ?? ('Rp ' . number_format($opt['cost'], 0, ',', '.')) }}
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    @php
                        $initialShippingCost = (float) (old('shipping_cost', $order->shipping_cost ?? ($shippingOptions[0]['cost'] ?? 20000)));
                        $estimatedTotal = $productSubtotal + $initialShippingCost;
                        $walletBalance = (float) ($wallet?->balance ?? 0);
                        $walletSufficient = $walletBalance >= $estimatedTotal;
                    @endphp

                    {{-- Step 2: Metode Pembayaran --}}
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-4">
                        <div class="flex items-center gap-3 pb-4 border-b border-rl-border">
                            <span class="w-6 h-6 rounded-md bg-rl-accent text-rl-accent-fg font-mono font-bold text-xs flex items-center justify-center">2</span>
                            <h2 class="text-base font-bold text-rl-text font-display">Metode Pembayaran</h2>
                        </div>

                        <div class="space-y-3">
                            <label class="flex items-center justify-between gap-3 p-4 rounded-md border border-rl-border bg-rl-surface-2 hover:border-rl-accent cursor-pointer transition">
                                <div class="flex items-center gap-3">
                                    <input type="radio"
                                           name="payment_method"
                                           value="wallet"
                                           class="shrink-0"
                                           {{ old('payment_method', $walletSufficient ? 'wallet' : 'midtrans') === 'wallet' ? 'checked' : '' }}>
                                    <div>
                                        <div class="text-sm font-bold text-rl-text">Saldo Dompet RuangLari</div>
                                        <div class="text-xs text-rl-secondary mt-0.5">
                                            Saldo Anda: <span class="text-rl-accent font-bold font-mono tabular-nums">Rp {{ number_format($walletBalance, 0, ',', '.') }}</span>
                                        </div>
                                    </div>
                                </div>
                            </label>

                            <label class="flex items-center justify-between gap-3 p-4 rounded-md border border-rl-border bg-rl-surface-2 hover:border-rl-accent cursor-pointer transition">
                                <div class="flex items-center gap-3">
                                    <input type="radio"
                                           name="payment_method"
                                           value="midtrans"
                                           class="shrink-0"
                                           {{ old('payment_method', $walletSufficient ? 'wallet' : 'midtrans') === 'midtrans' ? 'checked' : '' }}>
                                    <div>
                                        <div class="text-sm font-bold text-rl-text">Virtual Account / QRIS / GoPay</div>
                                        <div class="text-xs text-rl-muted mt-0.5">BCA, Mandiri, BNI, BRI, QRIS, GoPay, ShopeePay via Midtrans</div>
                                    </div>
                                </div>
                            </label>
                        </div>

                        <button type="submit"
                                id="marketplace-checkout-submit"
                                class="w-full py-3.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-sm hover:opacity-90 transition cursor-pointer">
                            Bayar Sekarang &rarr;
                        </button>
                    </div>
                </div>

                {{-- Right Column: Ringkasan Pembelian --}}
                <aside class="lg:col-span-4 lg:sticky lg:top-20">
                    <div class="rounded-lg bg-rl-surface border border-rl-border p-5 sm:p-6 space-y-5">
                        <h2 class="text-base font-bold text-rl-text font-display pb-3.5 border-b border-rl-border">
                            Ringkasan Pembelian
                        </h2>

                        @php $item = $order->items->first(); @endphp
                        @if($item)
                            <div class="flex gap-3 pb-4 border-b border-rl-border">
                                <div class="w-16 h-16 bg-rl-surface-2 rounded-md overflow-hidden shrink-0 border border-rl-border flex items-center justify-center p-1">
                                    @if($item->product && $item->product->primaryImage)
                                        <img src="{{ asset('storage/' . $item->product->primaryImage->image_path) }}" alt="{{ $item->product_title_snapshot }}" class="max-h-full max-w-full object-contain">
                                    @else
                                        <span class="text-rl-muted text-[10px] font-mono">NO IMG</span>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-bold text-rl-text line-clamp-2 leading-snug">{{ $item->product_title_snapshot }}</p>
                                    <p class="text-xs text-rl-secondary font-semibold font-mono tabular-nums mt-1">
                                        Rp {{ number_format($item->price_snapshot, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        @endif

                        <div class="space-y-2.5 text-xs">
                            <div class="flex justify-between text-rl-secondary">
                                <span>Subtotal Produk</span>
                                <span class="text-rl-text font-bold font-mono tabular-nums">Rp {{ number_format($productSubtotal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-rl-secondary">
                                <span>Ongkos Kirim</span>
                                <span class="text-rl-text font-bold font-mono tabular-nums" id="shipping-cost-display">Rp {{ number_format($initialShippingCost, 0, ',', '.') }}</span>
                            </div>
                            <div class="border-t border-rl-border pt-3 flex justify-between items-center">
                                <span class="text-xs font-bold uppercase text-rl-text">Total Bayar</span>
                                <span class="text-rl-accent font-extrabold font-mono text-lg tabular-nums" id="total-amount-display">Rp {{ number_format($estimatedTotal, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div class="p-3.5 bg-rl-surface-2 rounded-md border border-rl-border text-xs text-rl-secondary leading-relaxed">
                            <strong class="text-rl-text block mb-0.5">Rekening Bersama (Escrow)</strong>
                            Dana aman tersimpan di RuangLari dan baru diteruskan ke penjual setelah barang diterima sesuai pesanan.
                        </div>
                    </div>
                </aside>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const productSubtotal = {{ (int) $productSubtotal }};
    const orderId = {{ (int) $order->id }};
    const cityInput = document.getElementById('input-shipping-city');
    const cityAutoList = document.getElementById('checkout-city-autocomplete-list');
    const cityWrapper = document.getElementById('checkout-city-autocomplete-wrapper');
    const citySpinner = document.getElementById('city-loading-spinner');
    const destCityIdInput = document.getElementById('destination_city_id');
    const postalInput = document.getElementById('input-shipping-postal');

    const courierOptionsContainer = document.getElementById('shipping-courier-options');
    const shippingCostDisplay = document.getElementById('shipping-cost-display');
    const totalAmountDisplay = document.getElementById('total-amount-display');

    const courierCodeInput = document.getElementById('shipping_courier');
    const courierServiceInput = document.getElementById('shipping_service_name');
    const courierEtdInput = document.getElementById('shipping_etd');
    const shippingCostInput = document.getElementById('shipping_cost_input');

    let debounceTimer = null;

    function bindCourierRadios() {
        document.querySelectorAll('input[name="courier_radio"]').forEach(radio => {
            radio.addEventListener('change', function () {
                const cost = parseInt(this.getAttribute('data-cost') || '0', 10);
                const service = this.getAttribute('data-service') || '';
                const etd = this.getAttribute('data-etd') || '';
                const courier = this.getAttribute('data-courier') || '';

                courierCodeInput.value = courier;
                courierServiceInput.value = service;
                courierEtdInput.value = etd;
                shippingCostInput.value = cost;

                const total = productSubtotal + cost;
                shippingCostDisplay.textContent = 'Rp ' + cost.toLocaleString('id-ID');
                totalAmountDisplay.textContent = 'Rp ' + total.toLocaleString('id-ID');

                document.querySelectorAll('.courier-card').forEach(card => {
                    card.classList.remove('border-rl-accent');
                    card.classList.add('border-rl-border');
                });
                const parent = this.closest('.courier-card');
                if (parent) {
                    parent.classList.remove('border-rl-border');
                    parent.classList.add('border-rl-accent');
                }
            });
        });
    }
    bindCourierRadios();

    if (destCityIdInput && destCityIdInput.value) {
        fetchShippingRates(destCityIdInput.value);
    }

    function closeCityAutocomplete() {
        if (cityAutoList) {
            cityAutoList.classList.add('hidden');
            cityAutoList.innerHTML = '';
        }
    }

    function renderCityAutocomplete(cities) {
        if (!cityAutoList) return;
        cityAutoList.innerHTML = '';

        if (!cities || cities.length === 0) {
            cityAutoList.innerHTML = '<div class="px-4 py-3 text-xs text-rl-muted">Kota tidak ditemukan</div>';
            cityAutoList.classList.remove('hidden');
            return;
        }

        cities.forEach(city => {
            const item = document.createElement('div');
            item.className = 'px-4 py-2.5 hover:bg-rl-surface-2 cursor-pointer text-xs text-rl-text transition flex items-center justify-between';
            item.innerHTML = `
                <div>
                    <span class="font-bold text-rl-text">${city.type || 'Kota'} ${city.city_name || ''}</span>
                    <span class="text-rl-muted text-xs block">${city.province || ''}</span>
                </div>
                ${city.postal_code ? `<span class="text-xs text-rl-muted font-mono">${city.postal_code}</span>` : ''}
            `;

            item.addEventListener('click', function () {
                cityInput.value = (city.type ? city.type + ' ' : '') + (city.city_name || '') + (city.province ? ', ' + city.province : '');
                destCityIdInput.value = city.city_id || city.id;
                if (city.postal_code && postalInput && !postalInput.value) {
                    postalInput.value = city.postal_code;
                }
                closeCityAutocomplete();
                fetchShippingRates(city.city_id || city.id);
            });

            cityAutoList.appendChild(item);
        });

        cityAutoList.classList.remove('hidden');
    }

    let activeShippingController = null;

    function fetchShippingRates(cityId) {
        if (!cityId) return;

        if (activeShippingController) activeShippingController.abort();
        activeShippingController = new AbortController();

        const previousOptionsHtml = courierOptionsContainer.innerHTML;
        courierOptionsContainer.innerHTML = `
            <div class="p-4 rounded-md border border-rl-border bg-rl-surface-2 text-center text-xs text-rl-muted">
                Menghitung ongkos kirim...
            </div>
        `;

        fetch('{{ route("marketplace.checkout.shipping-cost") }}', {
            method: 'POST',
            signal: activeShippingController.signal,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ order_id: orderId, destination_city_id: cityId })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.options && data.options.length > 0) {
                let html = '';
                data.options.forEach((opt, idx) => {
                    const isFirst = (idx === 0);
                    html += `
                        <label class="courier-card flex items-center justify-between gap-3 p-3.5 rounded-md border bg-rl-surface-2 cursor-pointer transition ${isFirst ? 'border-rl-accent' : 'border-rl-border hover:border-rl-border-strong'}">
                            <div class="flex items-center gap-3 min-w-0">
                                <input type="radio" name="courier_radio" value="${opt.courier_code}" data-service="${opt.service}" data-cost="${opt.cost}" data-etd="${opt.etd}" data-courier="${opt.courier_code}" class="shrink-0" ${isFirst ? 'checked' : ''}>
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-rl-text uppercase">${opt.courier_name} - ${opt.service}</div>
                                    <div class="text-xs text-rl-muted truncate">${opt.description} (Estimasi: ${opt.etd})</div>
                                </div>
                            </div>
                            <div class="font-bold text-xs text-rl-text font-mono tabular-nums shrink-0">
                                ${opt.formatted_cost || ('Rp ' + opt.cost.toLocaleString('id-ID'))}
                            </div>
                        </label>
                    `;
                });
                courierOptionsContainer.innerHTML = html;
                bindCourierRadios();
                const firstRadio = courierOptionsContainer.querySelector('input[name="courier_radio"]:checked');
                if (firstRadio) firstRadio.dispatchEvent(new Event('change'));
            } else {
                courierOptionsContainer.innerHTML = previousOptionsHtml;
                bindCourierRadios();
            }
        })
        .catch(err => {
            if (err.name !== 'AbortError') {
                courierOptionsContainer.innerHTML = previousOptionsHtml;
                bindCourierRadios();
            }
        });
    }

    if (cityInput) {
        cityInput.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(debounceTimer);
            if (q.length < 2) {
                closeCityAutocomplete();
                return;
            }
            if (citySpinner) citySpinner.classList.remove('hidden');

            debounceTimer = setTimeout(() => {
                fetch('{{ route("marketplace.cities.autocomplete") }}?q=' + encodeURIComponent(q), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(cities => renderCityAutocomplete(cities))
                .catch(err => console.error('City search error:', err))
                .finally(() => { if (citySpinner) citySpinner.classList.add('hidden'); });
            }, 250);
        });

        document.addEventListener('click', function (e) {
            if (cityWrapper && !cityWrapper.contains(e.target)) closeCityAutocomplete();
        });
    }

    const checkoutForm = document.getElementById('marketplace-checkout-form');
    const submitBtn = document.getElementById('marketplace-checkout-submit');
    if (checkoutForm && submitBtn) {
        checkoutForm.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses Transaksi...';
        });
    }
});
</script>
@endpush
