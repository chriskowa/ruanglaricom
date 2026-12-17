@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', ($pacer ? 'Edit Profil Pacer' : 'Aktivasi Profil Pacer') . ' | RuangLari')

@section('content')
@php
    $pacerStatusEnum = $pacer ? $pacer->statusEnum() : null;
    $pacerImgRaw = $pacer?->image_url ?: $user->avatar;
    $pacerImgUrl = null;
    if ($pacerImgRaw) {
        if (str_starts_with($pacerImgRaw, 'http')) {
            $pacerImgUrl = $pacerImgRaw;
        } elseif (str_starts_with($pacerImgRaw, '/storage') || str_starts_with($pacerImgRaw, 'storage/')) {
            $pacerImgUrl = asset(ltrim($pacerImgRaw, '/'));
        } else {
            $pacerImgUrl = asset('storage/' . ltrim($pacerImgRaw, '/'));
        }
    }
    $selectedCategory = old('category', $pacer?->category ?? '10K');
    $tagsValue = old('tags', $pacer && is_array($pacer->tags) ? implode(', ', $pacer->tags) : '');
    $portfolioValue = old('race_portfolio', $pacer && is_array($pacer->race_portfolio) ? implode(', ', $pacer->race_portfolio) : '');
@endphp

<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-5xl mx-auto pt-6 space-y-6">

        {{-- Header & Navigasi Workspace Pacer --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    {{ $pacer ? 'Edit Profil Pacer' : 'Aktivasi Profil Pacer Resmi' }}
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Atur nama julukan, range pace yang sanggup ditempuh, foto profil 4:5, PB, dan portofolio lomba agar runner mudah memilih kamu.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($pacerStatusEnum)
                    <span class="px-2.5 py-1 rounded text-xs font-mono font-semibold border {{ $pacerStatusEnum->badgeClass() }}">
                        {{ $pacerStatusEnum->label() }}
                    </span>
                @endif
                @if($pacer && $pacer->seo_slug)
                    <a href="{{ route('pacer.show', $pacer->seo_slug) }}" target="_blank" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-lime-300 transition">
                        Lihat Profil Publik
                    </a>
                @endif
                @if($pacer)
                    <a href="{{ route('pacer.rates.index') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                        Tarif &amp; Addon
                    </a>
                    <a href="{{ route('pacer.bookings.inbox') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                        Inbox Pacer
                    </a>
                    <a href="{{ route('pacer.earnings.index') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                        Penghasilan
                    </a>
                @endif
                <a href="{{ route('runner.dashboard') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-slate-300 hover:text-white transition">
                    Kembali ke Dashboard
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

        @if($pacer && ! $pacer->isActive())
            <div class="rounded-lg bg-slate-900 border border-amber-800 p-5 text-sm text-amber-200">
                <strong class="block text-amber-300 mb-1">Status Pacer: {{ $pacerStatusEnum->label() }}</strong>
                Kamu tetap bisa melengkapi profil pacer dan menyusun tarif sekarang. Halaman profil publik dan tombol booking akan aktif setelah diverifikasi admin.
                @if($pacer->rejection_note)
                    <div class="mt-2 text-xs text-rose-300">Catatan Admin: {{ $pacer->rejection_note }}</div>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('pacer.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Identitas & Foto 4:5 --}}
            <section class="rounded-lg bg-slate-900 border border-slate-800 p-6">
                <h2 class="text-lg font-semibold text-white mb-1" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                    Identitas &amp; Foto Profil Pacer
                </h2>
                <p class="text-xs text-slate-400 mb-5">
                    Foto profil ditampilkan dengan rasio 4:5 di katalog dan detail pacer (fokus crop bagian wajah).
                </p>

                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                    <div class="md:col-span-4 lg:col-span-3">
                        <div class="w-40 aspect-[4/5] rounded-lg overflow-hidden bg-slate-950 border border-slate-800 mx-auto md:mx-0">
                            <img id="pacerPhotoPreview"
                                 src="{{ $pacerImgUrl ?: asset('images/profile/17.jpg') }}"
                                 alt="{{ $user->name }}"
                                 class="w-full h-full object-cover object-top"
                                 style="object-position: 50% 15%;">
                        </div>
                        <label for="pacerPhotoInput" class="mt-3 block w-40 mx-auto md:mx-0 text-center px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-white cursor-pointer transition">
                            Ganti Foto Profil
                        </label>
                        <input id="pacerPhotoInput" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="hidden">
                        <p class="text-xs text-slate-400 mt-1.5 text-center md:text-left">JPG, PNG, WebP (maks. 2MB).</p>
                    </div>

                    <div class="md:col-span-8 lg:col-span-9 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-300 mb-1.5">Nama Akun (Profil Utama)</label>
                            <input type="text" value="{{ $user->name }}" disabled
                                   class="w-full px-3.5 py-2.5 rounded-md bg-slate-950/60 border border-slate-800 text-sm text-slate-400 cursor-not-allowed">
                            <a href="{{ route('runner.profile') }}" class="inline-block text-xs text-lime-400 hover:underline mt-1">Ubah nama akun di Profile Settings &rarr;</a>
                        </div>
                        <div>
                            <label for="pacer_nickname" class="block text-xs font-medium text-slate-300 mb-1.5">Julukan Pacer</label>
                            <input id="pacer_nickname" name="nickname" type="text" value="{{ old('nickname', $pacer?->nickname) }}"
                                   placeholder="Contoh: The Rocket, Sub-50 Captain"
                                   class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                        </div>
                        <div>
                            <label for="pacer_category" class="block text-xs font-medium text-slate-300 mb-1.5">Spesialisasi Kategori <span class="text-rose-400">*</span></label>
                            <select id="pacer_category" name="category" required
                                    class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                                @foreach(['5K', '10K', 'HM (21K)', 'FM (42K)', 'Trail / Ultra'] as $cat)
                                    <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="pacer_city_id" class="block text-xs font-medium text-slate-300 mb-1.5">Kota Domisili</label>
                            <select id="pacer_city_id" name="city_id"
                                    class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                                <option value="">Pilih Kota</option>
                                @foreach($cities as $city)
                                    <option value="{{ $city->id }}" {{ (string) old('city_id', $user->city_id) === (string) $city->id ? 'selected' : '' }}>
                                        {{ $city->name }}{{ $city->province ? ', ' . $city->province->name : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="pacer_whatsapp" class="block text-xs font-medium text-slate-300 mb-1.5">Nomor WhatsApp (Internal Escrow) <span class="text-rose-400">*</span></label>
                            <input id="pacer_whatsapp" name="whatsapp" type="text" required
                                   value="{{ old('whatsapp', $pacer?->whatsapp ?: $user->phone) }}"
                                   placeholder="6281234567890"
                                   class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                            <p class="text-xs text-slate-400 mt-1">Hanya dibuka ke runner setelah booking lunas &amp; diterima.</p>
                        </div>
                        <div>
                            <label for="pacer_total_races" class="block text-xs font-medium text-slate-300 mb-1.5">Total Pengalaman Race / Pacing</label>
                            <input id="pacer_total_races" name="total_races" type="number" min="0" max="500"
                                   value="{{ old('total_races', $pacer?->total_races ?? 0) }}"
                                   class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                        </div>
                    </div>
                </div>
            </section>

            {{-- Range Pace & Personal Best --}}
            <section class="rounded-lg bg-slate-900 border border-slate-800 p-6 space-y-5">
                <div>
                    <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                        Range Pace yang Sanggup &amp; Personal Best
                    </h2>
                    <p class="text-xs text-slate-400 mt-1">
                        Masukkan rentang pace dari yang paling cepat sampai yang paling santai (format mm:ss, contoh 4:30 dan 6:00).
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="pace_min" class="block text-xs font-medium text-slate-300 mb-1.5">Pace Tercepat (/km) <span class="text-rose-400">*</span></label>
                        <input id="pace_min" name="pace_min" type="text" required value="{{ $paceMin }}"
                               placeholder="Contoh: 4:30"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label for="pace_max" class="block text-xs font-medium text-slate-300 mb-1.5">Pace Paling Santai (/km) <span class="text-rose-400">*</span></label>
                        <input id="pace_max" name="pace_max" type="text" required value="{{ $paceMax }}"
                               placeholder="Contoh: 6:00"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 pt-2 border-t border-slate-800">
                    <div>
                        <label for="pb5k" class="block text-xs font-medium text-slate-300 mb-1.5">PB 5K</label>
                        <input id="pb5k" name="pb5k" type="text" value="{{ old('pb5k', $user->pb_5k ?: ($pacer?->stats['pb5k'] ?? '')) }}"
                               placeholder="20:30"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label for="pb10k" class="block text-xs font-medium text-slate-300 mb-1.5">PB 10K</label>
                        <input id="pb10k" name="pb10k" type="text" value="{{ old('pb10k', $user->pb_10k ?: ($pacer?->stats['pb10k'] ?? '')) }}"
                               placeholder="43:15"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label for="pbhm" class="block text-xs font-medium text-slate-300 mb-1.5">PB Half Marathon</label>
                        <input id="pbhm" name="pbhm" type="text" value="{{ old('pbhm', $user->pb_hm ?: ($pacer?->stats['pbhm'] ?? '')) }}"
                               placeholder="1:35:00"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label for="pbfm" class="block text-xs font-medium text-slate-300 mb-1.5">PB Marathon</label>
                        <input id="pbfm" name="pbfm" type="text" value="{{ old('pbfm', $user->pb_fm ?: ($pacer?->stats['pbfm'] ?? '')) }}"
                               placeholder="3:25:00"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                    </div>
                </div>
            </section>

            {{-- Bio, Portfolio & Sosial --}}
            <section class="rounded-lg bg-slate-900 border border-slate-800 p-6 space-y-4">
                <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                    Bio, Portofolio &amp; Tautan Atlet
                </h2>

                <div>
                    <label for="pacer_bio" class="block text-xs font-medium text-slate-300 mb-1.5">Bio Singkat Pacer</label>
                    <textarea id="pacer_bio" name="bio" rows="3"
                              placeholder="Ceritakan pengalaman pacing, gaya lari, dan bagaimana kamu membantu runner mencapai target waktu."
                              class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">{{ old('bio', $pacer?->bio) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="pacer_tags" class="block text-xs font-medium text-slate-300 mb-1.5">Tags Keahlian (pisahkan koma)</label>
                        <input id="pacer_tags" name="tags" type="text" value="{{ $tagsValue }}"
                               placeholder="Sub-50 10K, Negative Split, Long Run"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label for="pacer_portfolio" class="block text-xs font-medium text-slate-300 mb-1.5">Portofolio Race (pisahkan koma)</label>
                        <input id="pacer_portfolio" name="race_portfolio" type="text" value="{{ $portfolioValue }}"
                               placeholder="Jakarta Marathon, Borobudur Marathon, Maybank Bali"
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-800">
                    <div>
                        <label for="strava_url" class="block text-xs font-medium text-slate-300 mb-1.5">URL Profil Strava</label>
                        <input id="strava_url" name="strava_url" type="url" value="{{ old('strava_url', $user->strava_url) }}"
                               placeholder="https://www.strava.com/athletes/..."
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                    <div>
                        <label for="instagram_url" class="block text-xs font-medium text-slate-300 mb-1.5">URL Instagram</label>
                        <input id="instagram_url" name="instagram_url" type="url" value="{{ old('instagram_url', $user->instagram_url) }}"
                               placeholder="https://instagram.com/..."
                               class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                    </div>
                </div>
            </section>

            @if($pacer)
                <section class="rounded-lg bg-slate-900 border border-slate-800 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                            Tarif Layanan &amp; Add-on
                        </h2>
                        <p class="text-xs text-slate-300 mt-1">
                            Saat ini terpasang <strong class="text-white font-mono">{{ $ratesCount ?? 0 }} tarif aktif</strong> dan <strong class="text-white font-mono">{{ $addonsCount ?? 0 }} add-on aktif</strong> (foto, video, atau layanan tambahan).
                        </p>
                    </div>
                    <a href="{{ route('pacer.rates.index') }}" class="px-4 py-2.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-lime-300 shrink-0 text-center transition">
                        Atur Tarif &amp; Add-on &rarr;
                    </a>
                </section>
            @endif

            @if(! $pacer)
                {{-- Aktivasi Baru: Tarif Awal & Komitmen Wajib --}}
                <section class="rounded-lg bg-slate-900 border border-slate-800 p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                        Tarif Awal &amp; Komitmen Pacer
                    </h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="initial_rate_label" class="block text-xs font-medium text-slate-300 mb-1.5">Nama Paket Awal (Opsional)</label>
                            <input id="initial_rate_label" name="initial_rate_label" type="text" value="{{ old('initial_rate_label', 'Pacing 10K') }}"
                                   class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
                        </div>
                        <div>
                            <label for="initial_price" class="block text-xs font-medium text-slate-300 mb-1.5">Tarif Mulai (Opsional, min Rp 100.000)</label>
                            <input id="initial_price" name="initial_price" type="number" min="100000" max="10000000" step="10000" value="{{ old('initial_price', 150000) }}"
                                   class="w-full px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                        </div>
                    </div>

                    <div class="space-y-2.5 pt-2 border-t border-slate-800 text-xs text-slate-300">
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="agree_drink_support" value="1" class="mt-0.5 rounded bg-slate-950 border-slate-700 text-lime-400" {{ old('agree_drink_support') ? 'checked' : '' }} required>
                            <span>Saya bersedia membantu pengambilan air minum/hidrasi (drink support) untuk runner selama sesi lari.</span>
                        </label>
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="agree_pace_commitment" value="1" class="mt-0.5 rounded bg-slate-950 border-slate-700 text-lime-400" {{ old('agree_pace_commitment') ? 'checked' : '' }} required>
                            <span>Saya berkomitmen menjaga pace sesuai rentang dan target pace yang disepakati dengan runner.</span>
                        </label>
                        <label class="flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox" name="agree_platform_only" value="1" class="mt-0.5 rounded bg-slate-950 border-slate-700 text-lime-400" {{ old('agree_platform_only') ? 'checked' : '' }} required>
                            <span>Saya menyetujui seluruh transaksi booking dilakukan melalui sistem escrow RuangLari demi keamanan kedua pihak.</span>
                        </label>
                    </div>
                </section>
            @endif

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                <a href="{{ route('runner.profile') }}" class="text-xs text-slate-400 hover:text-white transition">
                    Butuh ubah email, password, atau rekening bank? Buka Profile Settings &rarr;
                </a>
                <button type="submit" class="px-6 py-3 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                    {{ $pacer ? 'Simpan Profil Pacer' : 'Aktifkan Profil Pacer' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('pacerPhotoInput');
        const preview = document.getElementById('pacerPhotoPreview');
        if (!input || !preview) return;
        input.addEventListener('change', function () {
            const file = input.files && input.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (ev) {
                preview.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    })();
</script>
@endpush
