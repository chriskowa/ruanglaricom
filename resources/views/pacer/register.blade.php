@extends('layouts.pacerhub', [
    'skipHeavyAssets' => true,
    'skipLoader' => true,
    'supportsLightTheme' => true,
])

@section('title', 'Daftar Jadi Pacer Resmi | RuangLari')
@section('meta_title', 'Daftar Jadi Pacer Resmi Indonesia | RuangLari')
@section('meta_description', 'Daftarkan diri menjadi pacer dan partner lari resmi di RuangLari. Atur range pace yang kamu sanggup, pasang tarif sendiri, dan terima pembayaran aman via escrow.')
@section('canonical_url', route('pacer.register'))

@section('content')
<div class="rl27-page min-h-screen pt-0">
    {{-- 1. Dark Editorial Header --}}
    <header class="rl27-detail-hero rl-keep-dark">
        <div class="rl27-hero-photo" aria-hidden="true">
            <img src="{{ asset('images/hero/jadwal-lari.webp') }}" alt="Daftar Jadi Pacer Resmi RuangLari" fetchpriority="high" width="1600" height="900" onerror="this.onerror=null; this.style.display='none';">
        </div>

        <div class="rl27-container space-y-6">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[11px] rl27-mono text-slate-300">
                <a href="{{ url('/') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Beranda</a>
                <span>/</span>
                <a href="{{ route('pacer.index') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Cari Pacer &amp; Partner Lari</a>
                <span>/</span>
                <span class="text-white">Daftar Jadi Pacer</span>
            </nav>

            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
                <div class="max-w-2xl">
                    <h1>Jadi Pacer Resmi<br><em>RuangLari.</em></h1>
                    <p class="rl27-hero-desc">
                        Tentukan range pace yang sanggup kamu jaga, atur tarif dan paket addon sendiri, lalu bantu pelari menembus target finis dengan sistem escrow yang aman.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3 shrink-0">
                    <a href="{{ route('pacer.register.status') }}" class="rl27-btn rl27-btn-hero-outline">
                        Cek Status Pendaftaran &rarr;
                    </a>
                </div>
            </div>
        </div>
    </header>

    {{-- 2. Main 2-Column Content (Form + Guidelines) --}}
    <section class="rl27-section">
        <div class="rl27-container rl27-detail-layout">
            <div class="rl27-surface-card p-5 sm:p-8">
                @include('pacer.partials.register-form', [
                    'cities' => $cities,
                    'formId' => 'pacerRegisterPageForm',
                    'isModal' => false,
                ])
            </div>

            <aside class="rl27-sticky-aside space-y-5">
                <div class="rl27-surface-card p-6 space-y-4">
                    <div class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">KEUNTUNGAN PACER RESMI</div>
                    <h2 class="text-xl font-bold text-rl-text" style="font-family: var(--rl27-display);">
                        Jadwal terukur, penghasilan transparan.
                    </h2>
                    <div class="divide-y divide-rl-border text-xs">
                        <div class="py-3">
                            <strong class="block text-rl-text">Range Pace Fleksibel</strong>
                            <p class="text-rl-secondary mt-1 leading-relaxed">Tampilkan rentang pace yang sanggup kamu jaga agar pelari lebih mudah mencocokkan targetnya.</p>
                        </div>
                        <div class="py-3">
                            <strong class="block text-rl-text">Escrow &amp; Fee Flat 10%</strong>
                            <p class="text-rl-secondary mt-1 leading-relaxed">Dana booking dibayar di muka lewat Midtrans dan cair otomatis setelah sesi lomba selesai.</p>
                        </div>
                        <div class="py-3">
                            <strong class="block text-rl-text">Paket &amp; Add-on Bebas Atur</strong>
                            <p class="text-rl-secondary mt-1 leading-relaxed">Atur tarif per jarak (5K–42K), per jam latihan, serta add-on dokumentasi atau recovery di dashboard.</p>
                        </div>
                    </div>
                    <div class="pt-2 flex flex-col gap-2">
                        <a href="{{ route('pacer.index') }}" class="rl27-btn rl27-btn-outline w-full !min-h-[40px] !text-xs">
                            &larr; Kembali ke Direktori Pacer
                        </a>
                    </div>
                </div>
            </aside>
        </div>
    </section>
</div>
@endsection
