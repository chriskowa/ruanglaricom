@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@php
    $aboutHeroImg = 'https://ruanglari.com/storage/blog/media/3l1BGrryunIsbK1nQitzCXVUXpmwxsQ0vd5ziuA1.webp';

    $factualStats = \Illuminate\Support\Facades\Cache::remember('home.factual_stats_v1', 1800, function () {
        try {
            return [
                'events_count'      => \App\Models\Event::published()->count(),
                'communities_count' => class_exists(\App\Models\Community::class) ? \App\Models\Community::count() : 0,
                'runners_count'     => class_exists(\App\Models\User::class) ? \App\Models\User::count() : 0,
            ];
        } catch (\Throwable $e) {
            return [
                'events_count'      => 0,
                'communities_count' => 0,
                'runners_count'     => 0,
            ];
        }
    });

    $eventsCount = (int) ($factualStats['events_count'] ?? 0);
    $communitiesCount = (int) ($factualStats['communities_count'] ?? 0);
    $runnersCount = (int) ($factualStats['runners_count'] ?? 0);

    $aboutSchema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Beranda',
                        'item' => url('/'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'Tentang RuangLari',
                        'item' => route('about'),
                    ],
                ],
            ],
            [
                '@type' => 'Organization',
                'name' => 'RuangLari',
                'url' => url('/'),
                'logo' => asset('images/ruanglari_green.png'),
                'description' => 'Ekosistem lari Indonesia: kalender dan ticketing event, training lab, challenge terverifikasi Strava, direktori pacer dan coach, rute GPX, serta komunitas pelari.',
            ],
            [
                '@type' => 'AboutPage',
                '@id' => route('about') . '#webpage',
                'name' => 'Tentang RuangLari',
                'url' => route('about'),
                'description' => 'Mengenal visi, misi, prinsip kerja, dan infrastruktur ekosistem RuangLari bagi pelari dan penyelenggara event di Indonesia.',
            ],
        ],
    ];
@endphp

@section('title', 'Tentang RuangLari — Ekosistem Lari & Platform Event Indonesia')
@section('meta_title', 'Tentang RuangLari — Ekosistem Lari, Training Lab & Platform Event Indonesia')
@section('meta_description', 'Mengenal RuangLari: ekosistem lari terintegrasi di Indonesia yang menghubungkan kalender lomba, ticketing event, training lab VDOT, challenge Strava, pacer, coach, dan komunitas.')
@section('canonical_url', route('about'))
@section('og_image', $aboutHeroImg)

@push('styles')
<link rel="preload" as="image" href="{{ $aboutHeroImg }}" fetchpriority="high" media="(min-width: 640px)">
@endpush

@push('structured_data')
<script type="application/ld+json">{!! json_encode($aboutSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div class="rl27-page pt-0 min-h-screen">
    <div class="rl27-scroll-progress" id="rl27AboutProgress" aria-hidden="true"></div>

    {{-- =========================================================
        1. EDITORIAL FULL-BLEED HERO
    ========================================================== --}}
    <header class="rl27-detail-hero" aria-label="Tentang RuangLari">
        <div class="rl27-hero-photo" aria-hidden="true">
            <img src="{{ $aboutHeroImg }}"
                 alt="Komunitas pelari RuangLari berlatih bersama"
                 fetchpriority="high"
                 width="1600"
                 height="900">
        </div>

        <div class="rl27-container space-y-6">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[11px] rl27-mono text-slate-300">
                <a href="{{ url('/') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-white">Tentang RuangLari</span>
            </nav>

            <div class="max-w-3xl">
                <div class="rl27-eyebrow rl27-eyebrow--light">
                    <span>Tentang RuangLari</span>
                </div>
                <h1 class="mt-4 font-bold text-white" style="font-family: var(--rl27-display); font-size: clamp(38px, 6.2vw, 82px); line-height: .92; letter-spacing: -.05em;">
                    Built for runners.<br>
                    <span style="color: var(--rl27-hero-accent);">Built for Indonesia.</span>
                </h1>
                <p class="mt-5 text-sm sm:text-base text-slate-200 leading-relaxed max-w-2xl">
                    RuangLari membangun infrastruktur digital yang tertata untuk kultur lari Indonesia. Kami menghubungkan pelari, komunitas, pelatih, pacer, dan penyelenggara event dalam satu ekosistem yang transparan.
                </p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="#ekosistem" class="rl27-btn rl27-btn-hero">
                        Jelajahi Ekosistem <span class="rl27-arrow">&darr;</span>
                    </a>
                    <a href="{{ route('eo.landing') }}" class="rl27-btn rl27-btn-hero-outline">
                        Solusi Event Organizer <span class="rl27-arrow">&nearr;</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4 sm:gap-8 border-t border-slate-700/80 pt-5 max-w-2xl">
                <div>
                    <div class="text-2xl sm:text-3xl font-bold font-mono tabular-nums text-white" style="font-family: var(--rl27-display);">
                        {{ number_format($eventsCount) }}+
                    </div>
                    <div class="rl27-mono text-[10px] text-slate-300 mt-1">Event Terdaftar</div>
                </div>
                <div>
                    <div class="text-2xl sm:text-3xl font-bold font-mono tabular-nums text-white" style="font-family: var(--rl27-display);">
                        {{ number_format($communitiesCount) }}
                    </div>
                    <div class="rl27-mono text-[10px] text-slate-300 mt-1">Komunitas Lari</div>
                </div>
                <div>
                    <div class="text-2xl sm:text-3xl font-bold font-mono tabular-nums" style="font-family: var(--rl27-display); color: var(--rl27-hero-accent);">
                        {{ number_format($runnersCount) }}+
                    </div>
                    <div class="rl27-mono text-[10px] text-slate-300 mt-1">Pelari Terhubung</div>
                </div>
            </div>
        </div>
    </header>

    {{-- =========================================================
        2. 01 / IDENTITAS, FONDASI & NILAI UTAMA (ASYMMETRIC 7/5)
    ========================================================== --}}
    <section class="rl27-section" aria-labelledby="about-foundation-heading">
        <div class="rl27-container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
                <div class="lg:col-span-7 space-y-6">
                    <div>
                        <div class="rl27-eyebrow">01 / Identitas &amp; Fondasi</div>
                        <h2 id="about-foundation-heading" class="mt-3 font-bold text-rl-text" style="font-family: var(--rl27-display); font-size: clamp(30px, 4.2vw, 52px); line-height: .98; letter-spacing: -.045em;">
                            Dibuat oleh pelari, untuk seluruh ekosistem lari.
                        </h2>
                    </div>

                    <div class="space-y-4 text-sm sm:text-base text-rl-secondary leading-relaxed">
                        <p>
                            RuangLari lahir dari kebutuhan nyata akan fondasi digital yang rapi di dunia lari Indonesia. Pelari memerlukan jadwal lomba yang akurat, alat bantu latihan yang terukur, dan ruang berbagi yang sehat. Di sisi lain, Event Organizer membutuhkan sistem pendaftaran peserta yang cepat, stabil saat trafik tinggi, dan transparan secara finansial.
                        </p>
                        <p>
                            Dari kalkulator VDOT dan generator program latihan, direktori rute GPX, challenge terverifikasi Strava, hingga platform registrasi EO dengan pembayaran QRIS dan Virtual Account, seluruh modul kami dirancang untuk saling terhubung.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3">
                        <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-2">
                            <div class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">SISI PELARI</div>
                            <h3 class="text-base font-bold text-rl-text" style="font-family: var(--rl27-display);">Persiapan Lebih Terarah</h3>
                            <p class="text-xs sm:text-sm text-rl-secondary leading-relaxed">
                                Pendaftaran lomba ringkas, e-ticket otomatis, sinkronisasi Strava, dan perangkat latihan berbasis data yang bisa diakses kapan saja.
                            </p>
                        </div>
                        <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-2">
                            <div class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">SISI PENYELENGGARA</div>
                            <h3 class="text-base font-bold text-rl-text" style="font-family: var(--rl27-display);">Operasional Terkendali</h3>
                            <p class="text-xs sm:text-sm text-rl-secondary leading-relaxed">
                                Kontrol kuota real-time, penomoran BIB otomatis, rekap jersey, dan rekonsiliasi transaksi yang siap diaudit sejak hari pertama.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 space-y-6">
                    <figure class="rounded-lg overflow-hidden border border-rl-border bg-rl-surface">
                        <div class="aspect-[4/3] bg-rl-surface-2 overflow-hidden">
                            <img src="{{ $aboutHeroImg }}"
                                 alt="Pelari komunitas RuangLari di lintasan"
                                 loading="lazy"
                                 width="800"
                                 height="600"
                                 class="w-full h-full object-cover">
                        </div>
                        <figcaption class="p-4 border-t border-rl-border">
                            <div class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">KOMUNITAS &amp; INTEGRITAS</div>
                            <p class="text-xs text-rl-secondary mt-1 leading-relaxed">
                                Mendampingi pelari rekreasi, peserta 5K pertama, hingga pelari maraton di berbagai kota Indonesia.
                            </p>
                        </figcaption>
                    </figure>

                    <div class="rounded-lg bg-rl-surface border border-rl-border p-6">
                        <div class="rl27-mono text-[10px] text-rl-muted mb-1">PRINSIP KERJA</div>
                        <h3 class="text-lg font-bold text-rl-text mb-4" style="font-family: var(--rl27-display);">Nilai Utama RuangLari</h3>
                        <ol class="divide-y divide-rl-border">
                            <li class="py-3.5 first:pt-0 flex items-start gap-3.5">
                                <span class="font-mono text-xs font-bold shrink-0 pt-0.5" style="color: var(--rl27-accent-text);">01</span>
                                <div>
                                    <h4 class="text-sm font-bold text-rl-text">Transparansi Data</h4>
                                    <p class="text-xs text-rl-secondary mt-1 leading-relaxed">Tanggal lomba, jarak, status kuota, dan biaya ditampilkan apa adanya tanpa klaim berlebihan.</p>
                                </div>
                            </li>
                            <li class="py-3.5 flex items-start gap-3.5">
                                <span class="font-mono text-xs font-bold shrink-0 pt-0.5" style="color: var(--rl27-accent-text);">02</span>
                                <div>
                                    <h4 class="text-sm font-bold text-rl-text">Pendekatan Berbasis Sains</h4>
                                    <p class="text-xs text-rl-secondary mt-1 leading-relaxed">Kalkulator pace, VDOT, dan rencana latihan disusun mengikuti prinsip fisiologi olahraga yang teruji.</p>
                                </div>
                            </li>
                            <li class="py-3.5 last:pb-0 flex items-start gap-3.5">
                                <span class="font-mono text-xs font-bold shrink-0 pt-0.5" style="color: var(--rl27-accent-text);">03</span>
                                <div>
                                    <h4 class="text-sm font-bold text-rl-text">Inklusif untuk Semua Pace</h4>
                                    <p class="text-xs text-rl-secondary mt-1 leading-relaxed">Setiap pelari punya ritme masing-masing, dari lari santai akhir pekan hingga target personal best.</p>
                                </div>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        3. 02 / VISI & MISI (DEEP INK EDITORIAL BAND)
    ========================================================== --}}
    <section class="rl27-section rl27-section--ink" aria-labelledby="about-vision-heading">
        <div class="rl27-container">
            <div class="rl27-section-head">
                <div>
                    <div class="rl27-eyebrow rl27-eyebrow--light">02 / Arah &amp; Komitmen</div>
                    <h2 id="about-vision-heading" class="text-white">
                        Visi jelas.<br><span style="color: var(--rl27-hero-accent);">Eksekusi nyata.</span>
                    </h2>
                </div>
                <p>Prinsip jangka panjang yang memandu setiap fitur, publikasi, dan dukungan operasional kami.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                <article class="lg:col-span-5 rounded-lg p-7 flex flex-col justify-between" style="background: var(--rl27-ink-2); border: 1px solid #26362c;">
                    <div>
                        <div class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">VISI</div>
                        <h3 class="mt-3 text-2xl font-bold text-white leading-snug" style="font-family: var(--rl27-display);">
                            Platform ekosistem lari paling tepercaya di Indonesia.
                        </h3>
                        <p class="mt-4 text-sm text-slate-300 leading-relaxed">
                            Menghadirkan infrastruktur kalender lomba, ticketing dinamis, perangkat latihan, dan jaringan komunitas dengan standar data yang rapi, cepat, dan dapat diandalkan di seluruh nusantara.
                        </p>
                    </div>
                    <div class="mt-6 pt-4 border-t border-slate-800 rl27-mono text-[10px] text-slate-400">
                        RUANGLARI INDONESIA &middot; EST. FOR EVERY PACE
                    </div>
                </article>

                <article class="lg:col-span-7 rounded-lg p-7" style="background: var(--rl27-ink-2); border: 1px solid #26362c;">
                    <div class="rl27-mono text-[10px]" style="color: var(--rl27-hero-accent);">MISI</div>
                    <h3 class="mt-3 text-2xl font-bold text-white" style="font-family: var(--rl27-display);">
                        Tiga fokus utama di lapangan
                    </h3>
                    <ol class="mt-5 divide-y divide-slate-800">
                        <li class="py-4 first:pt-0 flex items-start gap-4">
                            <span class="font-mono text-xs font-bold shrink-0 pt-0.5" style="color: var(--rl27-hero-accent);">01</span>
                            <div>
                                <h4 class="text-sm font-bold text-white">Ticketing Event yang Fleksibel &amp; Aman</h4>
                                <p class="text-xs sm:text-sm text-slate-300 mt-1 leading-relaxed">
                                    Mendukung kategori jarak, kontrol kuota real-time, kupon promo, pendaftaran komunitas, checkout multi-peserta, serta pembayaran otomatis QRIS dan Virtual Account.
                                </p>
                            </div>
                        </li>
                        <li class="py-4 flex items-start gap-4">
                            <span class="font-mono text-xs font-bold shrink-0 pt-0.5" style="color: var(--rl27-hero-accent);">02</span>
                            <div>
                                <h4 class="text-sm font-bold text-white">Alat Bantu Latihan, Challenge &amp; Komunitas</h4>
                                <p class="text-xs sm:text-sm text-slate-300 mt-1 leading-relaxed">
                                    Menghubungkan pelari dengan kalkulator pace/VDOT, generator program latihan, direktori pacer &amp; coach, Run Connect, challenge berbasis Strava, serta Journal edukatif.
                                </p>
                            </div>
                        </li>
                        <li class="py-4 last:pb-0 flex items-start gap-4">
                            <span class="font-mono text-xs font-bold shrink-0 pt-0.5" style="color: var(--rl27-hero-accent);">03</span>
                            <div>
                                <h4 class="text-sm font-bold text-white">Operasional Race yang Rapi bagi EO</h4>
                                <p class="text-xs sm:text-sm text-slate-300 mt-1 leading-relaxed">
                                    Menyediakan dashboard peserta, penomoran BIB otomatis, verifikasi race pack, laporan keuangan terperinci, dan ekspor data siap pakai untuk timing system.
                                </p>
                            </div>
                        </li>
                    </ol>
                </article>
            </div>
        </div>
    </section>

    {{-- =========================================================
        4. 03 / INFRASTRUKTUR EKOSISTEM (ASYMMETRIC BENTO)
    ========================================================== --}}
    <section class="rl27-section rl27-section--alt" id="ekosistem" aria-labelledby="about-eco-heading">
        <div class="rl27-container">
            <div class="rl27-section-head">
                <div>
                    <div class="rl27-eyebrow">03 / Infrastruktur Layanan</div>
                    <h2 id="about-eco-heading">
                        Ekosistem<br><span style="color: var(--rl27-accent-text);">RuangLari.</span>
                    </h2>
                </div>
                <p>Setiap modul dibangun untuk menjawab kebutuhan nyata pelari dan panitia lomba, terhubung dalam satu akun.</p>
            </div>

            <div class="rl27-ecosystem-grid">
                {{-- Wide Tile: Pelari, Latihan & Direktori --}}
                <article class="rl27-tile rl27-tile--training">
                    <div>
                        <div class="rl27-tile-kicker">01 / Untuk Pelari &amp; Komunitas</div>
                        <h3>Persiapan race dari latihan hingga garis finis.</h3>
                        <p>Semua perangkat latihan, kalender lomba, rute GPX, dan komunitas pelari dalam satu tempat.</p>
                        <a href="{{ route('events.index') }}" class="rl27-tile-link">
                            Buka Kalender Lari <b>&nearr;</b>
                        </a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <a href="{{ route('programs.realistic') }}" class="p-3.5 rounded-md border border-slate-800 bg-slate-950/70 hover:border-slate-600 transition-colors">
                            <div class="text-xs font-bold text-white">Program Latihan VDOT</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Jadwal 5K hingga Marathon</div>
                        </a>
                        <a href="{{ route('challenges.index') }}" class="p-3.5 rounded-md border border-slate-800 bg-slate-950/70 hover:border-slate-600 transition-colors">
                            <div class="text-xs font-bold text-white">RuangLari Challenge</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Terverifikasi Strava</div>
                        </a>
                        <a href="{{ route('pacer.index') }}" class="p-3.5 rounded-md border border-slate-800 bg-slate-950/70 hover:border-slate-600 transition-colors">
                            <div class="text-xs font-bold text-white">Direktori Pacer</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Pacer per kota &amp; pace</div>
                        </a>
                        <a href="{{ route('blog.index') }}" class="p-3.5 rounded-md border border-slate-800 bg-slate-950/70 hover:border-slate-600 transition-colors">
                            <div class="text-xs font-bold text-white">RuangLari Journal</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">Panduan &amp; warta lari</div>
                        </a>
                    </div>
                </article>

                {{-- Tile 2: Ticketing Event EO --}}
                <article class="rl27-tile rl27-tile--race">
                    <div>
                        <div class="rl27-tile-kicker">02 / Ticketing Event</div>
                        <h3>Registrasi &amp; pembayaran otomatis.</h3>
                        <p>Microsite event kustom, QRIS &amp; VA Midtrans, kode promo, kuota real-time, serta e-ticket QR Code.</p>
                    </div>
                    <a href="{{ route('eo.landing') }}" class="rl27-tile-link">
                        Platform EO <b>&nearr;</b>
                    </a>
                </article>

                {{-- Tile 3: Komunitas & Run Connect --}}
                <article class="rl27-tile rl27-tile--connect">
                    <div>
                        <div class="rl27-tile-kicker">03 / Komunitas</div>
                        <h3>Run Connect &amp; Grup Lari.</h3>
                        <p>Temukan sesi lari bersama di kotamu dan kenali komunitas aktif di berbagai daerah.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('run-connect.index') }}" class="rl27-tile-link">Run Connect <b>&nearr;</b></a>
                        <a href="{{ route('community.index') }}" class="rl27-tile-link">Komunitas <b>&nearr;</b></a>
                    </div>
                </article>

                {{-- Tile 4: Rute GPX & Tools --}}
                <article class="rl27-tile rl27-tile--route">
                    <div>
                        <div class="rl27-tile-kicker">04 / Rute &amp; Tools</div>
                        <h3>GPX &amp; Running Tools.</h3>
                        <p>Database rute lari, kalkulator pace, form analyzer, hingga penghitung split lomba.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        <a href="{{ route('gpx.index') }}" class="rl27-tile-link">Rute GPX <b>&nearr;</b></a>
                        <a href="{{ route('tools.index') }}" class="rl27-tile-link">Tools <b>&nearr;</b></a>
                    </div>
                </article>

                {{-- Tile 5: Operasional Race & Marketplace --}}
                <article class="rl27-tile rl27-tile--gear">
                    <div>
                        <div class="rl27-tile-kicker">05 / Race Ops &amp; Gear</div>
                        <h3>Manajemen BIB &amp; Marketplace.</h3>
                        <p>Distribusi BIB terstruktur, laporan keuangan EO transparan, dan bursa gear sesama pelari.</p>
                    </div>
                    <a href="{{ route('marketplace.index') }}" class="rl27-tile-link">
                        Marketplace <b>&nearr;</b>
                    </a>
                </article>
            </div>

            {{-- Compact Legal & Contact Navigation Strip --}}
            <div class="mt-10 pt-6 border-t border-rl-border flex flex-wrap items-center justify-between gap-4 text-xs">
                <div class="rl27-mono text-[10px] text-rl-muted">INFORMASI RESMI &amp; KEBIJAKAN</div>
                <div class="flex flex-wrap items-center gap-5 font-semibold text-rl-secondary">
                    <a href="{{ route('legal', ['tab' => 'terms']) }}" class="hover:text-rl-accent transition-colors">Syarat &amp; Ketentuan</a>
                    <a href="{{ route('legal', ['tab' => 'privacy']) }}" class="hover:text-rl-accent transition-colors">Kebijakan Privasi</a>
                    <a href="{{ route('legal', ['tab' => 'faq']) }}" class="hover:text-rl-accent transition-colors">FAQ Bantuan</a>
                    <a href="{{ route('marketplace.policy') }}" class="hover:text-rl-accent transition-colors">Kebijakan Marketplace</a>
                    <a href="{{ Route::has('vcard.index') ? route('vcard.index') : url('/card') }}" class="hover:text-rl-accent transition-colors">Hubungi Kami &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
        5. CLOSING EDITORIAL CTA BAND
    ========================================================== --}}
    <section class="rl27-closing-cta">
        <div class="rl27-container rl27-closing-inner">
            <div>
                <div class="rl27-mono text-[11px] font-bold opacity-80">KOLABORASI &amp; EVENT</div>
                <h2>Siap membangun<br>event lari lebih baik?</h2>
            </div>
            <div class="max-w-sm space-y-5">
                <p class="text-sm leading-relaxed opacity-85">
                    Kelola pendaftaran peserta secara terstruktur, pantau kuota real-time, dan hadirkan pengalaman lomba yang rapi bersama RuangLari.
                </p>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('eo.landing') }}" class="rl27-btn rl27-btn-ink">
                        Daftarkan Event Anda <span class="rl27-arrow">&nearr;</span>
                    </a>
                    <a href="{{ route('events.index') }}" class="rl27-btn rl27-btn-ink">
                        Kalender Lari <span class="rl27-arrow">&nearr;</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const progressEl = document.getElementById('rl27AboutProgress');
    if (!progressEl) return;
    const update = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        progressEl.style.width = (max > 0 ? (window.scrollY / max) * 100 : 0) + '%';
    };
    window.addEventListener('scroll', update, { passive: true });
    update();
})();
</script>
@endpush
