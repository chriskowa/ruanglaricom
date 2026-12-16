@extends('layouts.pacerhub')

@section('title', 'Daftar Jadi Pacer Resmi | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4">
    <div class="max-w-4xl mx-auto pt-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-800 pb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Daftar Jadi Pacer Resmi RuangLari
                </h1>
                <p class="text-sm text-slate-300 mt-1.5 max-w-2xl">
                    Tetapkan tarif pacing dan addon sendiri, bantu pelari menembus target waktunya, dan terima pembayaran aman lewat escrow RuangLari (fee flat 10%).
                </p>
            </div>
            <a href="{{ route('pacer.register.status') }}" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-lime-300 transition shrink-0">
                Cek Status Pendaftaran
            </a>
        </div>

        @if($errors->any())
            <div class="rounded-md bg-slate-900 border border-rose-500/50 p-4 text-sm text-rose-300">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('pacer.register.store') }}" enctype="multipart/form-data"
              class="rounded-lg bg-slate-900 border border-slate-800 p-6 sm:p-8 space-y-8"
              x-data="{ step: 1, pricingType: '{{ old('initial_pricing_type', 'distance') }}' }">
            @csrf

            {{-- 3-Step Indicator --}}
            <div class="grid grid-cols-3 gap-2 sm:gap-3 border-b border-slate-800 pb-6">
                <button type="button" @click="step = 1"
                        class="text-left p-3 rounded-md border transition cursor-pointer"
                        :class="step === 1 ? 'bg-slate-950 border-lime-400 text-white' : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-slate-200'">
                    <span class="block text-[11px] font-mono" :class="step === 1 ? 'text-lime-300' : ''">LANGKAH 1</span>
                    <span class="block text-xs sm:text-sm font-semibold mt-0.5">Data Diri &amp; Akun</span>
                </button>
                <button type="button" @click="step = 2"
                        class="text-left p-3 rounded-md border transition cursor-pointer"
                        :class="step === 2 ? 'bg-slate-950 border-lime-400 text-white' : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-slate-200'">
                    <span class="block text-[11px] font-mono" :class="step === 2 ? 'text-lime-300' : ''">LANGKAH 2</span>
                    <span class="block text-xs sm:text-sm font-semibold mt-0.5">Pengalaman &amp; PB</span>
                </button>
                <button type="button" @click="step = 3"
                        class="text-left p-3 rounded-md border transition cursor-pointer"
                        :class="step === 3 ? 'bg-slate-950 border-lime-400 text-white' : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-slate-200'">
                    <span class="block text-[11px] font-mono" :class="step === 3 ? 'text-lime-300' : ''">LANGKAH 3</span>
                    <span class="block text-xs sm:text-sm font-semibold mt-0.5">Tarif &amp; Syarat Wajib</span>
                </button>
            </div>

            {{-- STEP 1: DATA DIRI & AKUN --}}
            <div x-show="step === 1" class="space-y-5">
                <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                    1. Data Diri &amp; Kontak
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Lengkap</label>
                        <input name="name" type="text" value="{{ old('name') }}" required placeholder="Nama sesuai identitas"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Panggilan (Opsional)</label>
                        <input name="nickname" type="text" value="{{ old('nickname') }}" placeholder="Contoh: Coach Budi"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Email</label>
                        <input name="email" type="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Nomor HP / WhatsApp</label>
                        <input name="phone" type="tel" value="{{ old('phone') }}" required placeholder="081234567890"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Password</label>
                        <input name="password" type="password" required minlength="6" placeholder="Minimal 6 karakter"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Konfirmasi Password</label>
                        <input name="password_confirmation" type="password" required minlength="6" placeholder="Ulangi password"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Kota Domisili</label>
                        <select name="city_id" class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                            <option value="">Pilih Kota</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" {{ old('city_id') == $city->id ? 'selected' : '' }}>
                                    {{ $city->name }}{{ $city->province ? ', '.$city->province->name : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Jenis Kelamin</label>
                        <select name="gender" class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                            <option value="">Pilih</option>
                            <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Foto Profil (JPG/PNG/WebP, maks. 1MB)</label>
                    <input name="image" type="file" accept="image/jpeg,image/png,image/webp"
                           class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-slate-300">
                </div>

                <div class="flex justify-end pt-3 border-t border-slate-800">
                    <button type="button" @click="step = 2" class="px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                        Lanjut ke Pengalaman
                    </button>
                </div>
            </div>

            {{-- STEP 2: PENGALAMAN & PB --}}
            <div x-show="step === 2" x-cloak class="space-y-5">
                <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                    2. Pengalaman Lari, Personal Best &amp; Portofolio
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Kategori Utama</label>
                        <select name="category" required class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                            <option value="5K" {{ old('category') === '5K' ? 'selected' : '' }}>5K</option>
                            <option value="10K" {{ old('category', '10K') === '10K' ? 'selected' : '' }}>10K</option>
                            <option value="HM (21K)" {{ old('category') === 'HM (21K)' ? 'selected' : '' }}>HM (21K)</option>
                            <option value="FM (42K)" {{ old('category') === 'FM (42K)' ? 'selected' : '' }}>FM (42K)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Rentang Pace Pacing</label>
                        <input name="pace" type="text" value="{{ old('pace') }}" required placeholder="Contoh: 5:30 - 6:30/km"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Total Race Resmi</label>
                        <input name="total_races" type="number" min="0" value="{{ old('total_races', 5) }}"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">PB 5K</label>
                        <input name="pb5k" value="{{ old('pb5k') }}" placeholder="00:22:30" class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">PB 10K</label>
                        <input name="pb10k" value="{{ old('pb10k') }}" placeholder="00:46:00" class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">PB Half Marathon</label>
                        <input name="pbhm" value="{{ old('pbhm') }}" placeholder="01:45:00" class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">PB Full Marathon</label>
                        <input name="pbfm" value="{{ old('pbfm') }}" placeholder="03:45:00" class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">URL Profil Strava (Disarankan)</label>
                        <input name="strava_url" type="url" value="{{ old('strava_url') }}" placeholder="https://strava.com/athletes/..."
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">URL Instagram</label>
                        <input name="instagram_url" type="url" value="{{ old('instagram_url') }}" placeholder="https://instagram.com/..."
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Portofolio Race (pisahkan dengan koma)</label>
                    <input name="race_portfolio" type="text" value="{{ old('race_portfolio') }}" placeholder="Borobudur Marathon, Jakarta Marathon, Pocari Sweat Run"
                           class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-300 mb-1.5">Bio Singkat &amp; Gaya Pacing</label>
                    <textarea name="bio" rows="3" placeholder="Ceritakan pengalaman pacing, strategi negative split, dan cara kamu mendampingi runner."
                              class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white">{{ old('bio') }}</textarea>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-800">
                    <button type="button" @click="step = 1" class="px-4 py-2.5 rounded-md bg-slate-800 hover:bg-slate-700 text-white text-sm font-semibold cursor-pointer">
                        Kembali
                    </button>
                    <button type="button" @click="step = 3" class="px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                        Lanjut ke Tarif &amp; Syarat
                    </button>
                </div>
            </div>

            {{-- STEP 3: TARIF AWAL & SYARAT WAJIB PACER --}}
            <div x-show="step === 3" x-cloak class="space-y-6">
                <div>
                    <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                        3. Tarif Awal &amp; Persetujuan Kebijakan Pacer
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Kamu bisa memasang tarif awal sekarang (Rp 100.000 - Rp 10.000.000) dan menambah paket/addon dokumentasi di dashboard setelah akun aktif. Fee platform 10% dipotong dari sisi pacer.
                    </p>
                </div>

                <div class="rounded-lg bg-slate-950 border border-slate-800 p-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Tarif Awal</label>
                        <input name="initial_rate_label" type="text" value="{{ old('initial_rate_label', 'Pacing 10K') }}" maxlength="80"
                               class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-800 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Mode Tarif</label>
                        <select name="initial_pricing_type" x-model="pricingType" class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-800 text-sm text-white">
                            <option value="distance">Per Jarak</option>
                            <option value="hourly">Per Jam (Latihan)</option>
                            <option value="race_package">Per Paket Lomba</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-300 mb-1.5">Tarif (Rupiah)</label>
                        <input name="initial_price" type="number" min="100000" max="10000000" step="10000" value="{{ old('initial_price', 300000) }}"
                               class="w-full px-3 py-2 rounded-md bg-slate-900 border border-slate-800 text-sm font-mono text-white">
                    </div>
                </div>

                <div class="rounded-lg bg-slate-950 border border-slate-800 p-5 space-y-3.5 text-sm">
                    <div class="text-xs font-mono font-bold uppercase tracking-wider text-lime-300">
                        Syarat Wajib Pacer RuangLari
                    </div>

                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="agree_drink_support" value="1" {{ old('agree_drink_support') ? 'checked' : '' }} required class="mt-1 rounded bg-slate-900 border-slate-700 text-lime-400">
                        <span class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            <strong class="text-white">Support drink:</strong> Saya bersedia menyediakan dan membawakan minuman (botol/gelas) untuk runner di titik yang disepakati sepanjang lomba atau latihan.
                        </span>
                    </label>

                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="agree_pace_commitment" value="1" {{ old('agree_pace_commitment') ? 'checked' : '' }} required class="mt-1 rounded bg-slate-900 border-slate-700 text-lime-400">
                        <span class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            <strong class="text-white">Pace sesuai permintaan &amp; respons 24 jam:</strong> Saya wajib mengatur pace mengikuti target runner (bukan pace pribadi), melaporkan pace real setelah selesai, dan merespons permintaan booking maksimal 24 jam.
                        </span>
                    </label>

                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" name="agree_platform_only" value="1" {{ old('agree_platform_only') ? 'checked' : '' }} required class="mt-1 rounded bg-slate-900 border-slate-700 text-lime-400">
                        <span class="text-xs sm:text-sm text-slate-200 leading-relaxed">
                            <strong class="text-white">Transaksi di dalam RuangLari &amp; fee 10%:</strong> Saya tidak akan mengajak runner bertransaksi di luar platform RuangLari. Saya memahami fee platform 10% dan akun aktif setelah lolos verifikasi admin.
                        </span>
                    </label>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-slate-800">
                    <button type="button" @click="step = 2" class="w-full sm:w-auto px-4 py-2.5 rounded-md bg-slate-800 hover:bg-slate-700 text-white text-sm font-semibold cursor-pointer">
                        Kembali
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-6 py-3 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                        Kirim Pendaftaran Pacer
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
