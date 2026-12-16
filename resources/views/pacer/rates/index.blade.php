@extends('layouts.pacerhub')
@php
    $withSidebar = true;
@endphp

@section('title', 'Tarif & Addon Pacer | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-5xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Tarif &amp; Addon Pacer
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Atur paket jasa pacing, durasi latihan, serta addon dokumentasi. Fee RuangLari flat {{ number_format($feePercent, 0) }}% dipotong dari sisi pacer.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded text-xs font-mono font-semibold border {{ $pacer->statusEnum()->badgeClass() }}">
                    {{ $pacer->statusEnum()->label() }}
                </span>
                <a href="{{ route('pacer.earnings.index') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Penghasilan
                </a>
                <a href="{{ route('pacer.bookings.inbox') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Inbox Booking
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-sm text-rose-300">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="rounded-md bg-slate-900 border border-rose-500/40 p-4 text-sm text-rose-300">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(! $pacer->isActive())
            <div class="rounded-lg bg-slate-900 border border-amber-800 p-5 text-sm text-amber-200">
                <strong class="block text-amber-300 mb-1">Akun Pacer Belum Aktif di Katalog Publik</strong>
                Kamu sudah dapat menyusun tarif sekarang. Tarif dan tombol pemesanan akan otomatis terbuka bagi runner segera setelah admin menyetujui verifikasi pacer kamu.
                @if($pacer->rejection_note)
                    <div class="mt-2 text-xs text-rose-300">Catatan admin: {{ $pacer->rejection_note }}</div>
                @endif
            </div>
        @endif

        {{-- Form Tambah Tarif Baru --}}
        <section class="rounded-lg bg-slate-900 border border-slate-800 p-6">
            <h2 class="text-lg font-semibold text-white mb-1" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                Tambah Tarif Baru
            </h2>
            <p class="text-xs text-slate-400 mb-5">
                Rentang tarif Rp 100.000 hingga Rp 10.000.000 (Rupiah penuh). Runner hanya melihat satu harga total tanpa biaya tambahan tersembunyi.
            </p>

            <form method="POST" action="{{ route('pacer.rates.store') }}" class="space-y-4" x-data="{ mode: '{{ old('pricing_type', 'distance') }}', dist: '{{ old('distance_code', '10k') }}' }">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="rate_label" class="block text-xs font-medium text-slate-300 mb-1.5">Nama Paket / Tarif</label>
                        <input id="rate_label" name="label" type="text" value="{{ old('label') }}" maxlength="80" required
                               placeholder="Contoh: Pacing 10K Sub-55"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label for="rate_mode" class="block text-xs font-medium text-slate-300 mb-1.5">Mode Tarif</label>
                        <select id="rate_mode" name="pricing_type" x-model="mode"
                                class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                            <option value="distance">Per Jarak (5K / 10K / HM / FM)</option>
                            <option value="hourly">Per Jam (Latihan Bersama)</option>
                            <option value="race_package">Per Paket Lomba</option>
                        </select>
                    </div>
                    <div>
                        <label for="rate_price" class="block text-xs font-medium text-slate-300 mb-1.5">Tarif (Rupiah Penuh)</label>
                        <input id="rate_price" name="price" type="number" min="100000" max="10000000" step="1000" value="{{ old('price', 300000) }}" required
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4" x-show="mode === 'distance'">
                    <div>
                        <label for="rate_distance_code" class="block text-xs font-medium text-slate-300 mb-1.5">Kategori Jarak</label>
                        <select id="rate_distance_code" name="distance_code" x-model="dist"
                                class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                            <option value="5k">5K</option>
                            <option value="10k">10K</option>
                            <option value="hm">Half Marathon (21K)</option>
                            <option value="fm">Full Marathon (42K)</option>
                            <option value="custom">Jarak Kustom</option>
                        </select>
                    </div>
                    <div x-show="dist === 'custom'">
                        <label for="rate_distance_km" class="block text-xs font-medium text-slate-300 mb-1.5">Jarak Kustom (KM)</label>
                        <input id="rate_distance_km" name="distance_km" type="number" step="0.5" min="1" max="200" value="{{ old('distance_km') }}"
                               placeholder="Contoh: 15"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4" x-show="mode === 'hourly'" x-cloak>
                    <div>
                        <label for="rate_duration_minutes" class="block text-xs font-medium text-slate-300 mb-1.5">Durasi Sesi (Menit)</label>
                        <input id="rate_duration_minutes" name="duration_minutes" type="number" min="30" max="600" step="15" value="{{ old('duration_minutes', 60) }}"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                </div>

                @if(! $pacer->drink_support_agreed_at || ! $pacer->terms_agreed_at)
                    <div class="rounded-md bg-slate-950 border border-slate-800 p-4 space-y-2 text-xs text-slate-300">
                        <div class="font-semibold text-white">Syarat Wajib Pacer RuangLari</div>
                        <ul class="list-disc pl-5 space-y-1 text-slate-300">
                            <li>Menyediakan dan membawakan minuman (support drink) runner di titik yang disepakati.</li>
                            <li>Mengatur pace sesuai target runner dan melaporkan pace real setelah selesai.</li>
                            <li>Seluruh transaksi hanya dilakukan di RuangLari (pelanggaran berulang menonaktifkan akun).</li>
                            <li>Merespons permintaan booking maksimal dalam 24 jam.</li>
                        </ul>
                        <label class="flex items-start gap-2.5 pt-2 cursor-pointer text-white font-medium">
                            <input type="checkbox" name="agree_policies" value="1" required class="mt-0.5 rounded bg-slate-900 border-slate-700 text-lime-400">
                            <span>Saya menyetujui seluruh syarat wajib pacer RuangLari dan potongan fee platform {{ number_format($feePercent, 0) }}%.</span>
                        </label>
                    </div>
                @endif

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                        + Simpan Tarif
                    </button>
                </div>
            </form>
        </section>

        {{-- Daftar Tarif & Addon --}}
        <section class="space-y-4">
            <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                Daftar Tarif Aktif ({{ $rates->count() }})
            </h2>

            @forelse($rates as $rate)
                @php
                    $netPacer = (int) round((float) $rate->price * (1 - ($feePercent / 100)));
                @endphp
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-4">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-white">{{ $rate->label }}</h3>
                                <span class="px-2 py-0.5 rounded text-xs font-mono bg-slate-800 text-slate-200">
                                    {{ $rate->pricingTypeLabel() }} • {{ $rate->unitSummary() }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono {{ $rate->is_active ? 'bg-lime-950 text-lime-300' : 'bg-slate-800 text-slate-400' }}">
                                    {{ $rate->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <div class="text-lg font-mono font-bold text-lime-300 tabular-nums">
                                Rp {{ number_format((float) $rate->price, 0, ',', '.') }}
                                <span class="text-xs font-normal text-slate-400 ml-2">
                                    (Kamu terima Rp {{ number_format($netPacer, 0, ',', '.') }} setelah fee {{ number_format($feePercent, 0) }}%)
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <form method="POST" action="{{ route('pacer.rates.update', $rate->id) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="label" value="{{ $rate->label }}">
                                <input type="hidden" name="pricing_type" value="{{ $rate->pricing_type }}">
                                <input type="hidden" name="distance_code" value="{{ $rate->distance_code }}">
                                <input type="hidden" name="distance_km" value="{{ $rate->distance_km }}">
                                <input type="hidden" name="duration_minutes" value="{{ $rate->duration_minutes }}">
                                <input type="hidden" name="price" value="{{ (int) round((float) $rate->price) }}">
                                <input type="hidden" name="is_active" value="{{ $rate->is_active ? 0 : 1 }}">
                                <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-white transition cursor-pointer">
                                    {{ $rate->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('pacer.rates.destroy', $rate->id) }}" onsubmit="return confirm('Hapus tarif ini beserta seluruh addonnya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-950 hover:bg-rose-950 border border-slate-800 text-xs font-semibold text-rose-300 transition cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Addons terikat ke tarif ini --}}
                    <div class="pt-4 border-t border-slate-800 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-300">
                                Addon Layanan Tambahan ({{ $rate->addons->count() }}/5)
                            </span>
                            <span class="text-xs text-slate-400">Terikat ke tarif ini saat checkout</span>
                        </div>

                        @if($rate->addons->isNotEmpty())
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach($rate->addons as $addon)
                                    <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800">
                                        <div class="min-w-0">
                                            <div class="text-sm font-medium text-white truncate">{{ $addon->name }}</div>
                                            <div class="text-xs font-mono text-slate-400">
                                                +Rp {{ number_format((float) $addon->price, 0, ',', '.') }} / {{ $addon->unitLabel() }}
                                            </div>
                                        </div>
                                        <form method="POST" action="{{ route('pacer.rates.addons.destroy', $addon->id) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-rose-300 hover:text-rose-200 font-medium cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($rate->addons->count() < 5)
                            <form method="POST" action="{{ route('pacer.rates.addons.store', $rate->id) }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 pt-1" x-data="{ addonName: '', addonUnit: 'per_race', addonPrice: 150000 }">
                                @csrf
                                <div class="sm:col-span-12 flex flex-wrap gap-1.5 text-xs">
                                    <span class="text-slate-400 py-1">Preset cepat:</span>
                                    @foreach($addonPresets as $preset)
                                        <button type="button"
                                                @click="addonName='{{ $preset['name'] }}'; addonUnit='{{ $preset['unit'] }}'; addonPrice={{ $preset['suggested_price'] }}"
                                                class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 transition cursor-pointer">
                                            + {{ $preset['name'] }}
                                        </button>
                                    @endforeach
                                </div>
                                <div class="sm:col-span-5">
                                    <input name="name" type="text" x-model="addonName" required maxlength="80" placeholder="Nama addon (mis. Dokumentasi Foto)"
                                           class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                                </div>
                                <div class="sm:col-span-3">
                                    <select name="unit" x-model="addonUnit"
                                            class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400">
                                        <option value="per_race">Per Lomba</option>
                                        <option value="per_hour">Per Jam</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <input name="price" type="number" x-model="addonPrice" min="10000" max="5000000" step="5000" required
                                           class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white focus:outline-none focus:border-lime-400">
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="w-full py-2 px-3 rounded-md bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-lime-300 transition cursor-pointer">
                                        Tambah Addon
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-300">
                    Belum ada tarif terpasang. Tambahkan tarif pertamamu di formulir atas agar runner bisa memesan jasa pacing kamu.
                </div>
            @endforelse
        </section>
    </div>
</div>
@endsection
