@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@php
    $year = 2027;
    $waNumber = '6287866950667';
    $contactEmail = \App\Models\AppSettings::get('contact_email') ?: 'admin@ruanglari.com';
    $footerBundle = \App\Models\AppSettings::layoutBundle();
    $igUrl = ($footerBundle['social_instagram'] ?? null) ?: 'https://www.instagram.com/ruanglaricom/';

    $stats = \Illuminate\Support\Facades\Cache::remember('rate_card.factual_stats_v1', 1800, function () {
        try {
            return [
                'events' => \App\Models\Event::count(),
                'articles' => class_exists(\App\Models\Article::class) ? \App\Models\Article::count() : 0,
                'communities' => class_exists(\App\Models\Community::class) ? \App\Models\Community::count() : 0,
                'users' => \App\Models\User::count(),
            ];
        } catch (\Throwable $e) {
            return ['events' => 0, 'articles' => 0, 'communities' => 0, 'users' => 0];
        }
    });

    $waLink = function (string $message) use ($waNumber): string {
        return 'https://wa.me/' . $waNumber . '?text=' . rawurlencode($message);
    };

    $comboPackages = [
        [
            'id' => 'kombo-5k',
            'name' => 'Kombo 5K',
            'subtitle' => 'Untuk fun run, komunitas, dan event baru yang butuh dorongan publikasi cepat.',
            'price' => 100000,
            'price_label' => 'Rp 100.000',
            'normal_label' => 'Normal Rp 130.000',
            'duration' => 'Permanen sampai Hari H',
            'featured' => false,
            'badge' => 'Hemat Rp 30.000',
            'deliverables' => [
                'Listing Event Prioritas di /jadwal-lari (sampai Hari H)',
                '1x Post Feed Instagram @ruanglaricom (permanen)',
                '2x Story Instagram dengan stiker link pendaftaran',
                'Caption, tag akun penyelenggara, dan CTA terarah',
            ],
        ],
        [
            'id' => 'kombo-hm',
            'name' => 'Kombo Half Marathon',
            'subtitle' => 'Paket paling seimbang untuk menggenjot pendaftaran dari fase Early Bird hingga penutupan.',
            'price' => 300000,
            'price_label' => 'Rp 300.000',
            'normal_label' => 'Normal Rp 390.000',
            'duration' => 'Banner 14 Hari',
            'featured' => true,
            'badge' => 'Paling Diminati',
            'deliverables' => [
                'Listing Event Prioritas di /jadwal-lari (sampai Hari H)',
                '3x Post Feed Instagram (dijadwalkan bertahap)',
                '5x Story Instagram dengan link & countdown sticker',
                'Banner Home Page ruanglari.com selama 14 hari',
                'Penanda highlight pada daftar kalender lari',
            ],
        ],
        [
            'id' => 'kombo-marathon',
            'name' => 'Kombo Marathon',
            'subtitle' => 'Eksposur penuh lintas website, Instagram, artikel editorial, dan email pelari.',
            'price' => 550000,
            'price_label' => 'Rp 550.000',
            'normal_label' => 'Normal Rp 655.000',
            'duration' => 'Banner 30 Hari',
            'featured' => false,
            'badge' => 'Hemat Rp 105.000',
            'deliverables' => [
                'Semua fitur Kombo Half Marathon (banner diperpanjang 30 hari)',
                '1x Artikel Preview / Review Event di RuangLari Journal (permanen + SEO)',
                '1x Dedicated Email Blast ke database pelari terdaftar',
                'Penempatan prioritas pada rekomendasi event mendatang',
            ],
        ],
    ];

    $socialPackages = [
        [
            'id' => 'ig-story',
            'name' => '1x Story Instagram (Link Sticker)',
            'detail' => 'Tayang 24 jam dengan stiker link langsung ke halaman pendaftaran event atau brand.',
            'duration' => '24 Jam',
            'price' => 25000,
            'price_label' => 'Rp 25.000',
            'note' => '',
        ],
        [
            'id' => 'ig-feed',
            'name' => '1x Post Feed Instagram (Image / Reel / Carousel)',
            'detail' => 'Tayang permanen di feed @ruanglaricom dengan caption dan CTA sesuai arahan kampanye.',
            'duration' => 'Permanen',
            'price' => 50000,
            'price_label' => 'Rp 50.000',
            'note' => 'Tarif acuan',
        ],
        [
            'id' => 'ig-starter',
            'name' => 'Paket Starter (1x Feed + 2x Story)',
            'detail' => 'Kombinasi ringkas untuk pengumuman pembukaan pendaftaran atau promo Early Bird.',
            'duration' => 'Permanen',
            'price' => 85000,
            'price_label' => 'Rp 85.000',
            'note' => 'Hemat Rp 15.000',
        ],
        [
            'id' => 'ig-community',
            'name' => 'Paket Komunitas (3x Feed + 5x Story)',
            'detail' => 'Penjadwalan bertahap: pengumuman, pengingat slot, dan countdown menuju hari lomba.',
            'duration' => 'Permanen',
            'price' => 225000,
            'price_label' => 'Rp 225.000',
            'note' => 'Hemat Rp 50.000',
        ],
        [
            'id' => 'journal-review',
            'name' => '1x Artikel Ulasan / Preview Event (Journal)',
            'detail' => 'Artikel 1.000 sampai 1.500 kata di ruanglari.com/blog dengan struktur SEO dasar dan tautan resmi.',
            'duration' => 'Permanen',
            'price' => 100000,
            'price_label' => 'Rp 100.000',
            'note' => 'SEO Permanen',
        ],
        [
            'id' => 'email-blast',
            'name' => 'Dedicated Email Blast Pelari',
            'detail' => 'Pengiriman 1x email terkurasi ke akun pelari aktif di ekosistem RuangLari.',
            'duration' => '1x Kirim',
            'price' => 100000,
            'price_label' => 'Rp 100.000',
            'note' => 'Add-on',
        ],
    ];

    $bannerPlacements = [
        [
            'id' => 'banner-home',
            'name' => 'Banner Home Page (Utama / Hero)',
            'detail' => 'Penempatan teratas di halaman depan ruanglari.com dengan eksposur tertinggi.',
            'd7' => 50000,
            'd14' => 85000,
            'd30' => 150000,
        ],
        [
            'id' => 'banner-events',
            'name' => 'Banner Halaman Jadwal Lari (/jadwal-lari)',
            'detail' => 'Menjangkau pelari yang sedang aktif mencari dan membandingkan event mendatang.',
            'd7' => 35000,
            'd14' => 60000,
            'd30' => 110000,
        ],
        [
            'id' => 'banner-blog',
            'name' => 'Banner Halaman Journal / Blog (/blog)',
            'detail' => 'Tampil di kanal artikel latihan, ulasan sepatu, dan berita komunitas lari.',
            'd7' => 30000,
            'd14' => 50000,
            'd30' => 90000,
        ],
        [
            'id' => 'banner-tools',
            'name' => 'Banner Halaman Tools & Ekosistem',
            'detail' => 'Tampil di halaman kalkulator pace, rute GPX, dan direktori komunitas.',
            'd7' => 25000,
            'd14' => 40000,
            'd30' => 75000,
        ],
    ];

    $listingPackages = [
        [
            'id' => 'listing-community',
            'target' => 'Komunitas',
            'name' => 'Listing Komunitas Lari',
            'detail' => 'Profil komunitas di direktori ruanglari.com beserta area lari, jadwal rutin, dan tautan kontak.',
            'duration' => 'Permanen',
            'price' => 0,
            'price_label' => 'GRATIS',
            'cta_url' => route('community.index'),
            'cta_label' => 'Lihat Direktori',
        ],
        [
            'id' => 'listing-event',
            'target' => 'Event',
            'name' => 'Listing Event Prioritas',
            'detail' => 'Publikasi event di /jadwal-lari dengan review cepat, optimasi metadata pencarian, dan tautan daftar langsung.',
            'duration' => 'Sampai Hari H',
            'price' => 30000,
            'price_label' => 'Rp 30.000',
            'cta_url' => null,
            'cta_label' => 'Pesan',
        ],
        [
            'id' => 'listing-runlink',
            'target' => 'Brand / Komunitas',
            'name' => 'Subdomain & RunLink Custom',
            'detail' => 'Halaman link-in-bio khusus di subdomain nama.ruanglari.com untuk event, komunitas, atau kreator lari.',
            'duration' => '1 Tahun',
            'price' => 50000,
            'price_label' => 'Rp 50.000',
            'cta_url' => null,
            'cta_label' => 'Pesan',
        ],
        [
            'id' => 'listing-vendor',
            'target' => 'Vendor / Brand',
            'name' => 'Direktori Vendor Featured',
            'detail' => 'Profil brand lengkap dengan logo, deskripsi layanan, tautan website/media sosial, dan posisi prioritas.',
            'duration' => '1 Tahun',
            'price' => 175000,
            'price_label' => 'Rp 175.000',
            'cta_url' => null,
            'cta_label' => 'Pesan',
        ],
    ];

    $rateCardSchema = [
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
                        'name' => 'Rate Card RuangLari ' . $year,
                        'item' => route('rate-card'),
                    ],
                ],
            ],
            [
                '@type' => 'WebPage',
                '@id' => route('rate-card') . '#webpage',
                'name' => 'Rate Card RuangLari ' . $year,
                'url' => route('rate-card'),
                'description' => 'Daftar tarif promosi event lari, media sosial Instagram @ruanglaricom mulai Rp 50.000/feed, banner website, dan paket bundling RuangLari ' . $year . '.',
            ],
        ],
    ];
@endphp

@section('title', 'Rate Card RuangLari ' . $year . ' | Media & Promosi Event Lari')
@section('meta_title', 'Rate Card RuangLari ' . $year . ' | Media & Promosi Event Lari')
@section('meta_description', 'Tarif resmi promosi event lari dan brand di RuangLari ' . $year . '. Post Feed Instagram mulai Rp 50.000, Story Rp 25.000, Banner Website, Paket Kombo, dan Microsite Registrasi EO.')
@section('canonical_url', route('rate-card'))

@push('styles')
<style>
    .rl-rc-page {
        background: var(--rl-bg);
        color: var(--rl-text);
    }

    .rl-rc-wrap {
        max-width: 1200px;
        margin: 0 auto;
        padding-left: 1.25rem;
        padding-right: 1.25rem;
    }

    .rl-rc-heading {
        font-family: var(--rl-font-heading, 'Inter Tight', 'Sora', sans-serif);
        font-weight: 800;
        letter-spacing: -0.03em;
        color: var(--rl-text);
    }

    .rl-rc-mono {
        font-family: var(--rl-mono, 'JetBrains Mono', ui-monospace, monospace);
        font-variant-numeric: tabular-nums;
    }

    .rl-rc-card {
        background: var(--rl-surface);
        border: 1px solid var(--rl-border);
        border-radius: 0.5rem;
    }

    .rl-rc-card-elevated {
        background: var(--rl-surface-2);
        border: 1px solid var(--rl-border-strong);
        border-radius: 0.5rem;
    }

    .rl-rc-card-featured {
        background: var(--rl-surface-2);
        border: 2px solid var(--rl-accent);
        border-radius: 0.5rem;
    }

    .rl-rc-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--rl-accent);
        color: var(--rl-accent-fg);
        font-weight: 700;
        font-size: 0.875rem;
        padding: 0.7rem 1.25rem;
        border-radius: 0.375rem;
        transition: opacity 150ms ease, background-color 150ms ease;
        border: 1px solid transparent;
        cursor: pointer;
    }

    .rl-rc-btn-primary:hover {
        background: var(--rl-accent-hover);
    }

    .rl-rc-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: var(--rl-surface);
        color: var(--rl-text);
        font-weight: 600;
        font-size: 0.875rem;
        padding: 0.7rem 1.25rem;
        border-radius: 0.375rem;
        border: 1px solid var(--rl-border-strong);
        transition: border-color 150ms ease, background-color 150ms ease;
        cursor: pointer;
    }

    .rl-rc-btn-secondary:hover {
        border-color: var(--rl-accent);
        background: var(--rl-surface-hover);
    }

    .rl-rc-btn-primary:focus-visible,
    .rl-rc-btn-secondary:focus-visible,
    .rl-rc-nav-link:focus-visible,
    .rl-rc-pick:focus-visible {
        outline: 2px solid var(--rl-accent);
        outline-offset: 2px;
    }

    .rl-rc-tag {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        font-weight: 700;
        background: var(--rl-accent-soft);
        color: var(--rl-text);
    }

    [data-rl-mode="dark"] .rl-rc-tag {
        color: var(--rl-accent);
    }

    [data-rl-theme="editorial-2027"] .rl-rc-tag {
        background: #e2e8d6;
        color: #1c3a2c;
    }

    .rl-rc-tag-solid {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.55rem;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        font-weight: 700;
        background: var(--rl-accent);
        color: var(--rl-accent-fg);
    }

    .rl-rc-subnav {
        position: sticky;
        top: 64px;
        z-index: 20;
        background: var(--rl-bg);
        border-top: 1px solid var(--rl-border);
        border-bottom: 1px solid var(--rl-border);
    }

    .rl-rc-nav-link {
        white-space: nowrap;
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--rl-text-secondary);
        padding: 0.65rem 0.85rem;
        border-radius: 0.375rem;
        transition: color 150ms ease, background-color 150ms ease;
    }

    .rl-rc-nav-link:hover {
        color: var(--rl-text);
        background: var(--rl-surface);
    }

    .rl-rc-section {
        padding-top: 3.5rem;
        padding-bottom: 3.5rem;
        border-bottom: 1px solid var(--rl-border);
        scroll-margin-top: 120px;
    }

    .rl-rc-btn-sm {
        padding: 0.42rem 0.78rem;
        font-size: 0.75rem;
    }

    .rl-rc-btn-md {
        padding: 0.5rem 0.9rem;
        font-size: 0.75rem;
    }

    .rl-rc-table-wide {
        min-width: 680px;
    }

    .rl-rc-table-banner {
        min-width: 700px;
    }

    .rl-rc-table th {
        text-align: left;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--rl-muted);
        padding: 0.85rem 1rem;
        border-bottom: 1px solid var(--rl-border-strong);
        background: var(--rl-surface-2);
    }

    .rl-rc-table td {
        padding: 0.95rem 1rem;
        border-bottom: 1px solid var(--rl-border);
        vertical-align: top;
        color: var(--rl-text-secondary);
        font-size: 0.875rem;
    }

    .rl-rc-table tr:last-child td {
        border-bottom: 0;
    }

    .rl-rc-pick {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.38rem 0.65rem;
        border-radius: 0.375rem;
        border: 1px solid var(--rl-border-strong);
        background: var(--rl-bg);
        color: var(--rl-text-secondary);
        cursor: pointer;
        transition: border-color 150ms ease, background-color 150ms ease, color 150ms ease;
    }

    .rl-rc-pick:hover {
        border-color: var(--rl-accent);
        color: var(--rl-text);
    }

    .rl-rc-pick[aria-pressed="true"] {
        background: var(--rl-accent);
        color: var(--rl-accent-fg);
        border-color: var(--rl-accent);
    }

    .rl-rc-est-bar {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 40;
        background: var(--rl-surface-2);
        border-top: 2px solid var(--rl-accent);
        padding: 0.85rem 1rem;
        transform: translateY(110%);
        transition: transform 180ms ease;
    }

    .rl-rc-est-bar.is-open {
        transform: translateY(0);
    }

    @media (prefers-reduced-motion: reduce) {
        .rl-rc-est-bar,
        .rl-rc-btn-primary,
        .rl-rc-btn-secondary,
        .rl-rc-nav-link,
        .rl-rc-pick {
            transition: none;
        }
    }

    @media print {
        header,
        nav,
        footer,
        .rl-rc-subnav,
        .rl-rc-no-print,
        .rl-rc-est-bar {
            display: none !important;
        }

        body,
        .rl-rc-page {
            background: #ffffff !important;
            color: #111827 !important;
        }

        .rl-rc-card,
        .rl-rc-card-elevated,
        .rl-rc-card-featured {
            background: #ffffff !important;
            border: 1px solid #d1d5db !important;
            break-inside: avoid;
        }

        .rl-rc-heading,
        .rl-rc-table td,
        .rl-rc-table th,
        p, li, span, div, h1, h2, h3, h4, strong {
            color: #111827 !important;
        }

        .rl-rc-btn-sm {
        padding: 0.42rem 0.78rem;
        font-size: 0.75rem;
    }

    .rl-rc-btn-md {
        padding: 0.5rem 0.9rem;
        font-size: 0.75rem;
    }

    .rl-rc-table-wide {
        min-width: 680px;
    }

    .rl-rc-table-banner {
        min-width: 700px;
    }

    .rl-rc-table th {
            background: #f3f4f6 !important;
        }

        .rl-rc-section {
            padding-top: 1.5rem !important;
            padding-bottom: 1.5rem !important;
            border-bottom: 1px solid #e5e7eb !important;
            break-inside: avoid;
        }

        .rl-rc-wrap {
            max-width: 100% !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
        }

        a[href]::after {
            content: none !important;
        }
    }
</style>
<script type="application/ld+json">{!! json_encode($rateCardSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div class="rl27-page rl-rc-page pt-0">

    {{-- HERO / INTRO --}}
    <section class="rl-rc-section" style="padding-top: 2.5rem;">
        <div class="rl-rc-wrap">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

                <div class="lg:col-span-7 space-y-5">
                    <nav aria-label="Breadcrumb" class="text-xs rl-rc-no-print" style="color: var(--rl-muted);">
                        <a href="{{ url('/') }}" class="hover:underline" style="color: var(--rl-text-secondary);">Beranda</a>
                        <span class="mx-1.5">/</span>
                        <span>Rate Card {{ $year }}</span>
                    </nav>

                    <h1 class="rl-rc-heading text-3xl sm:text-4xl lg:text-5xl leading-[1.08]">
                        Rate Card RuangLari {{ $year }}
                    </h1>

                    <p class="text-sm sm:text-base leading-relaxed max-w-2xl" style="color: var(--rl-text-secondary);">
                        Panduan tarif resmi promosi event lari, media sosial Instagram <strong style="color: var(--rl-text);">@ruanglaricom</strong>, banner website, dan layanan ekosistem RuangLari. Tarif disusun terjangkau dan transparan untuk penyelenggara event, komunitas, dan brand lari di Indonesia.
                    </p>

                    <div class="flex flex-wrap gap-3 pt-1 rl-rc-no-print">
                        <a href="{{ $waLink('Halo tim RuangLari, saya tertarik diskusi paket promosi Rate Card ' . $year . '.') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rl-rc-btn-primary">
                            Pesan via WhatsApp
                        </a>
                        <button type="button" onclick="window.print()" class="rl-rc-btn-secondary">
                            Cetak / Simpan PDF
                        </button>
                    </div>

                    {{-- Real DB ecosystem stats --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4">
                        <div class="rl-rc-card p-3.5">
                            <div class="rl-rc-mono text-xl font-bold" style="color: var(--rl-text);">
                                {{ number_format((int) $stats['events'], 0, ',', '.') }}+
                            </div>
                            <div class="text-xs mt-1" style="color: var(--rl-muted);">Event Terdata</div>
                        </div>
                        <div class="rl-rc-card p-3.5">
                            <div class="rl-rc-mono text-xl font-bold" style="color: var(--rl-text);">
                                {{ number_format((int) $stats['articles'], 0, ',', '.') }}+
                            </div>
                            <div class="text-xs mt-1" style="color: var(--rl-muted);">Artikel Journal</div>
                        </div>
                        <div class="rl-rc-card p-3.5">
                            <div class="rl-rc-mono text-xl font-bold" style="color: var(--rl-text);">
                                {{ number_format((int) $stats['communities'], 0, ',', '.') }}+
                            </div>
                            <div class="text-xs mt-1" style="color: var(--rl-muted);">Komunitas Terdaftar</div>
                        </div>
                        <div class="rl-rc-card p-3.5">
                            <div class="rl-rc-mono text-xl font-bold" style="color: var(--rl-text);">
                                {{ number_format((int) $stats['users'], 0, ',', '.') }}+
                            </div>
                            <div class="text-xs mt-1" style="color: var(--rl-muted);">Akun Pelari</div>
                        </div>
                    </div>
                </div>

                {{-- 4 value pillars --}}
                <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3">
                    <div class="rl-rc-card p-5">
                        <h2 class="rl-rc-heading text-base">Visibilitas Pencarian Google</h2>
                        <p class="text-sm mt-1 leading-relaxed" style="color: var(--rl-text-secondary);">
                            Halaman event dan artikel terstruktur SEO agar mudah ditemukan saat pelari mencari jadwal lari di kotanya.
                        </p>
                    </div>
                    <div class="rl-rc-card p-5">
                        <h2 class="rl-rc-heading text-base">Audiens Pelari Spesifik</h2>
                        <p class="text-sm mt-1 leading-relaxed" style="color: var(--rl-text-secondary);">
                            Menjangkau pengguna kalender lomba, kalkulator pace, program latihan, dan rute GPX di satu ekosistem.
                        </p>
                    </div>
                    <div class="rl-rc-card p-5">
                        <h2 class="rl-rc-heading text-base">Web dan Instagram Terpadu</h2>
                        <p class="text-sm mt-1 leading-relaxed" style="color: var(--rl-text-secondary);">
                            Promosi berjalan serentak di ruanglari.com dan akun Instagram @ruanglaricom tanpa koordinasi berulang.
                        </p>
                    </div>
                    <div class="rl-rc-card p-5">
                        <h2 class="rl-rc-heading text-base">Laporan Tayang Jelas</h2>
                        <p class="text-sm mt-1 leading-relaxed" style="color: var(--rl-text-secondary);">
                            Setiap penayangan disertai tautan publikasi aktif, bukti unggahan, dan ringkasan klik/impresi untuk paket banner.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    {{-- STICKY SECTION JUMP NAV --}}
    <nav class="rl-rc-subnav rl-rc-no-print" aria-label="Navigasi bagian Rate Card">
        <div class="rl-rc-wrap flex items-center gap-1 overflow-x-auto py-2">
            <a href="#kombo" class="rl-rc-nav-link">Paket Kombo</a>
            <a href="#sosmed" class="rl-rc-nav-link">Media Sosial &amp; Konten</a>
            <a href="#banner" class="rl-rc-nav-link">Banner Website</a>
            <a href="#listing" class="rl-rc-nav-link">Listing Direktori</a>
            <a href="#microsite-eo" class="rl-rc-nav-link">Microsite EO</a>
            <a href="#ketentuan" class="rl-rc-nav-link">Ketentuan</a>
        </div>
    </nav>

    {{-- SECTION 1: PAKET KOMBO --}}
    <section id="kombo" class="rl-rc-section">
        <div class="rl-rc-wrap space-y-6">
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3">
                <div>
                    <h2 class="rl-rc-heading text-2xl sm:text-3xl">Paket Kombo Bundling Campaign</h2>
                    <p class="text-sm mt-1.5 max-w-2xl" style="color: var(--rl-text-secondary);">
                        Satu paket terintegrasi dari pengumuman awal hingga hari lomba dengan harga lebih hemat dibanding pemesanan terpisah.
                    </p>
                </div>
                <span class="rl-rc-tag w-fit">Patokan Feed IG: Rp 50.000</span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                @foreach($comboPackages as $pkg)
                    <article class="{{ $pkg['featured'] ? 'rl-rc-card-featured' : 'rl-rc-card' }} p-6 flex flex-col justify-between gap-6">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="{{ $pkg['featured'] ? 'rl-rc-tag-solid' : 'rl-rc-tag' }}">{{ $pkg['badge'] }}</span>
                                <span class="text-xs rl-rc-mono" style="color: var(--rl-muted);">{{ $pkg['duration'] }}</span>
                            </div>

                            <div>
                                <h3 class="rl-rc-heading text-xl">{{ $pkg['name'] }}</h3>
                                <p class="text-sm mt-1 leading-relaxed" style="color: var(--rl-text-secondary);">
                                    {{ $pkg['subtitle'] }}
                                </p>
                            </div>

                            <div class="pt-3 pb-3" style="border-top: 1px solid var(--rl-border); border-bottom: 1px solid var(--rl-border);">
                                <div class="rl-rc-mono text-2xl font-bold" style="color: var(--rl-text);">
                                    {{ $pkg['price_label'] }}
                                </div>
                                <div class="text-xs mt-0.5 line-through" style="color: var(--rl-muted);">
                                    {{ $pkg['normal_label'] }}
                                </div>
                            </div>

                            <ul class="space-y-2.5 text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                                @foreach($pkg['deliverables'] as $item)
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-2 w-1.5 h-1.5 rounded-sm shrink-0" style="background: var(--rl-accent);" aria-hidden="true"></span>
                                        <span>{{ $item }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="space-y-2 rl-rc-no-print">
                            <a href="{{ $waLink('Halo RuangLari, saya ingin memesan ' . $pkg['name'] . ' (' . $pkg['price_label'] . ').') }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="{{ $pkg['featured'] ? 'rl-rc-btn-primary' : 'rl-rc-btn-secondary' }} w-full">
                                Pesan {{ $pkg['name'] }}
                            </a>
                            <button type="button"
                                    class="rl-rc-pick w-full justify-center"
                                    data-item-id="{{ $pkg['id'] }}"
                                    data-item-name="{{ $pkg['name'] }}"
                                    data-item-price="{{ $pkg['price'] }}"
                                    aria-pressed="false">
                                + Masukkan ke Estimasi
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 2: MEDIA SOSIAL & KONTEN --}}
    <section id="sosmed" class="rl-rc-section">
        <div class="rl-rc-wrap space-y-6">
            <div>
                <h2 class="rl-rc-heading text-2xl sm:text-3xl">Paket Media Sosial &amp; Konten Editorial</h2>
                <p class="text-sm mt-1.5 max-w-2xl" style="color: var(--rl-text-secondary);">
                    Layanan satuan melalui akun Instagram <strong style="color: var(--rl-text);">@ruanglaricom</strong>, RuangLari Journal, dan email blast ke database pelari aktif.
                </p>
            </div>

            <div class="rl-rc-card overflow-x-auto">
                <table class="rl-rc-table rl-rc-table-wide w-full">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Durasi</th>
                            <th style="text-align: right;">Tarif</th>
                            <th class="rl-rc-no-print" style="text-align: right; width: 210px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($socialPackages as $row)
                            <tr>
                                <td>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold" style="color: var(--rl-text);">{{ $row['name'] }}</span>
                                        @if($row['note'])
                                            <span class="{{ $row['id'] === 'ig-feed' ? 'rl-rc-tag-solid' : 'rl-rc-tag' }}">{{ $row['note'] }}</span>
                                        @endif
                                    </div>
                                    <p class="text-xs mt-1 leading-relaxed" style="color: var(--rl-muted);">{{ $row['detail'] }}</p>
                                </td>
                                <td class="rl-rc-mono whitespace-nowrap" style="color: var(--rl-text-secondary);">
                                    {{ $row['duration'] }}
                                </td>
                                <td class="rl-rc-mono font-bold whitespace-nowrap" style="text-align: right; color: var(--rl-text);">
                                    {{ $row['price_label'] }}
                                </td>
                                <td class="rl-rc-no-print" style="text-align: right;">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button"
                                                class="rl-rc-pick"
                                                data-item-id="{{ $row['id'] }}"
                                                data-item-name="{{ $row['name'] }}"
                                                data-item-price="{{ $row['price'] }}"
                                                aria-pressed="false">
                                            + Pilih
                                        </button>
                                        <a href="{{ $waLink('Halo RuangLari, saya ingin memesan ' . $row['name'] . ' (' . $row['price_label'] . ').') }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="text-xs font-bold underline whitespace-nowrap"
                                           style="color: var(--rl-text);">
                                            Pesan
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- SECTION 3: DISPLAY ADS / WEBSITE BANNER --}}
    <section id="banner" class="rl-rc-section">
        <div class="rl-rc-wrap space-y-6">
            <div>
                <h2 class="rl-rc-heading text-2xl sm:text-3xl">Display Ads Website Banner</h2>
                <p class="text-sm mt-1.5 max-w-2xl" style="color: var(--rl-text-secondary);">
                    Pilih lokasi penempatan banner di ruanglari.com dan durasi tayang sesuai jadwal pembukaan registrasi event atau kampanye brand Anda.
                </p>
            </div>

            <div class="rl-rc-card overflow-x-auto">
                <table class="rl-rc-table rl-rc-table-banner w-full">
                    <thead>
                        <tr>
                            <th>Penempatan Banner</th>
                            <th style="text-align: right;">7 Hari</th>
                            <th style="text-align: right;">14 Hari</th>
                            <th style="text-align: right;">30 Hari</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($bannerPlacements as $b)
                            <tr>
                                <td>
                                    <div class="font-semibold" style="color: var(--rl-text);">{{ $b['name'] }}</div>
                                    <p class="text-xs mt-1 leading-relaxed" style="color: var(--rl-muted);">{{ $b['detail'] }}</p>
                                </td>
                                @foreach(['d7' => ['7', '7 Hari'], 'd14' => ['14', '14 Hari'], 'd30' => ['30', '30 Hari']] as $key => [$durKey, $durLabel])
                                    @php
                                        $val = $b[$key];
                                        $fmt = 'Rp ' . number_format($val, 0, ',', '.');
                                    @endphp
                                    <td style="text-align: right;">
                                        <div class="rl-rc-mono font-bold whitespace-nowrap" style="color: var(--rl-text);">{{ $fmt }}</div>
                                        <button type="button"
                                                class="rl-rc-pick mt-1.5 rl-rc-no-print"
                                                data-item-id="{{ $b['id'] }}-{{ $durKey }}"
                                                data-item-name="{{ $b['name'] }} ({{ $durLabel }})"
                                                data-item-price="{{ $val }}"
                                                aria-pressed="false">
                                            + Pilih
                                        </button>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="text-xs leading-relaxed" style="color: var(--rl-muted);">
                Format materi disarankan JPG/WebP dengan rasio lanskap (desktop) dan persegi/4:5 (mobile), ukuran berkas di bawah 500 KB, dan menyertakan tautan tujuan resmi.
            </p>
        </div>
    </section>

    {{-- SECTION 4: LISTING DIREKTORI & EVENT --}}
    <section id="listing" class="rl-rc-section">
        <div class="rl-rc-wrap space-y-6">
            <div>
                <h2 class="rl-rc-heading text-2xl sm:text-3xl">Listing Direktori, Event &amp; Subdomain</h2>
                <p class="text-sm mt-1.5 max-w-2xl" style="color: var(--rl-text-secondary);">
                    Pengajuan komunitas reguler tetap gratis. Tersedia opsi prioritas event, subdomain RunLink, dan direktori vendor unggulan.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($listingPackages as $ls)
                    <article class="rl-rc-card p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rl-rc-tag">{{ $ls['target'] }}</span>
                                <span class="text-xs rl-rc-mono" style="color: var(--rl-muted);">{{ $ls['duration'] }}</span>
                            </div>
                            <h3 class="rl-rc-heading text-lg">{{ $ls['name'] }}</h3>
                            <p class="text-sm leading-relaxed" style="color: var(--rl-text-secondary);">{{ $ls['detail'] }}</p>
                        </div>

                        <div class="pt-3 flex items-center justify-between gap-3" style="border-top: 1px solid var(--rl-border);">
                            <span class="rl-rc-mono text-lg font-bold" style="color: var(--rl-text);">{{ $ls['price_label'] }}</span>

                            <div class="flex items-center gap-2 rl-rc-no-print">
                                @if($ls['price'] > 0)
                                    <button type="button"
                                            class="rl-rc-pick"
                                            data-item-id="{{ $ls['id'] }}"
                                            data-item-name="{{ $ls['name'] }}"
                                            data-item-price="{{ $ls['price'] }}"
                                            aria-pressed="false">
                                        + Pilih
                                    </button>
                                    <a href="{{ $waLink('Halo RuangLari, saya ingin memesan ' . $ls['name'] . ' (' . $ls['price_label'] . ').') }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="rl-rc-btn-secondary rl-rc-btn-sm">
                                        {{ $ls['cta_label'] }}
                                    </a>
                                @else
                                    <a href="{{ $ls['cta_url'] }}" class="rl-rc-btn-secondary rl-rc-btn-sm">
                                        {{ $ls['cta_label'] }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 5: MICROSITE EVENT & REGISTRASI EO --}}
    <section id="microsite-eo" class="rl-rc-section">
        <div class="rl-rc-wrap space-y-6">
            <div>
                <h2 class="rl-rc-heading text-2xl sm:text-3xl">Microsite Event &amp; Sistem Registrasi EO</h2>
                <p class="text-sm mt-1.5 max-w-2xl" style="color: var(--rl-text-secondary);">
                    Tidak perlu membuat website pendaftaran dari nol. Gunakan infrastruktur EO RuangLari untuk halaman event siap pakai, data peserta, hingga e-sertifikat.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-5 rl-rc-card-elevated p-6 flex flex-col justify-between gap-5">
                    <div class="space-y-3">
                        <span class="rl-rc-tag">Siap Pakai EO</span>
                        <h3 class="rl-rc-heading text-xl">Microsite Event RuangLari</h3>
                        <p class="text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                            Satu halaman pendaftaran khusus dengan subdomain atau URL ruanglari.com, terhubung langsung ke panel Event Organizer.
                        </p>
                        <div class="pt-2">
                            <div class="text-xs" style="color: var(--rl-muted);">Mulai dari</div>
                            <div class="rl-rc-mono text-2xl font-bold" style="color: var(--rl-text);">Rp 250.000 <span class="text-xs font-normal" style="color: var(--rl-muted);">/ event</span></div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2.5 rl-rc-no-print">
                        <a href="{{ $waLink('Halo tim EO RuangLari, saya ingin konsultasi microsite event & sistem registrasi.') }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rl-rc-btn-primary">
                            Konsultasi EO
                        </a>
                        <a href="{{ route('events.index') }}" class="rl-rc-btn-secondary">
                            Lihat Kalender Event
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-7 rl-rc-card p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div class="space-y-1.5">
                        <h4 class="rl-rc-heading text-base">Form &amp; Kategori Fleksibel</h4>
                        <p class="text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                            Mendukung banyak kategori jarak, ukuran jersey, kupon promo, serta pendaftaran individu maupun komunitas.
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <h4 class="rl-rc-heading text-base">Verifikasi &amp; QR E-Ticket</h4>
                        <p class="text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                            Peserta menerima status pembayaran dan tiket QR untuk mempercepat proses pengambilan race pack di lokasi.
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <h4 class="rl-rc-heading text-base">Cek BIB &amp; E-Sertifikat</h4>
                        <p class="text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                            Setelah lomba, peserta bisa mencari nomor BIB dan mengunduh sertifikat digital serta tampilan podium pemenang.
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <h4 class="rl-rc-heading text-base">Integrasi Kalender Utama</h4>
                        <p class="text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                            Event otomatis terhubung ke direktori /jadwal-lari lengkap dengan fitur pengingat email bagi pelari.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 6: KETENTUAN & CTA --}}
    <section id="ketentuan" class="rl-rc-section" style="border-bottom: 0; padding-bottom: 6rem;">
        <div class="rl-rc-wrap space-y-8">
            <div class="rl-rc-card p-6">
                <h2 class="rl-rc-heading text-xl">Ketentuan Kerja Sama</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-4 text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                    <div>
                        <strong class="block mb-1" style="color: var(--rl-text);">Materi &amp; Penjadwalan</strong>
                        Materi desain, caption, tautan pendaftaran, dan tanggal tayang dikirim minimal H-2 sebelum jadwal publikasi.
                    </div>
                    <div>
                        <strong class="block mb-1" style="color: var(--rl-text);">Pembayaran &amp; Konfirmasi</strong>
                        Slot dikunci setelah konfirmasi jadwal dan pembayaran diterima. Bukti tayang dikirim setelah konten aktif.
                    </div>
                    <div>
                        <strong class="block mb-1" style="color: var(--rl-text);">Paket Custom &amp; Barter</strong>
                        Untuk kerja sama tahunan, sponsorship seri event, atau barter komunitas lari, silakan diskusikan langsung bersama tim.
                    </div>
                </div>
            </div>

            <div class="rl-rc-card-elevated p-6 sm:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <h2 class="rl-rc-heading text-2xl sm:text-3xl">Siap mempromosikan event atau brand Anda?</h2>
                    <p class="text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                        Kirimkan nama event, jadwal lomba, dan target publikasi. Tim kami bantu menyusun kombinasi penempatan yang sesuai anggaran.
                    </p>
                    <p class="text-xs rl-rc-mono pt-1" style="color: var(--rl-muted);">
                        Email: {{ $contactEmail }} | Instagram: @ruanglaricom | WhatsApp: +62 878-6695-0667
                    </p>
                </div>
                <div class="flex flex-wrap gap-3 rl-rc-no-print">
                    <a href="{{ $waLink('Halo tim RuangLari, saya ingin konsultasi promosi / media partnership untuk event atau brand kami.') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="rl-rc-btn-primary">
                        Hubungi via WhatsApp
                    </a>
                    <a href="mailto:{{ $contactEmail }}?subject={{ rawurlencode('Pertanyaan Rate Card RuangLari ' . $year) }}"
                       class="rl-rc-btn-secondary">
                        Kirim Email
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- FLOATING ESTIMATION BAR (Appears when user selects 1+ items) --}}
    <div id="rlRcEstBar" class="rl-rc-est-bar rl-rc-no-print" role="region" aria-live="polite" aria-label="Ringkasan estimasi paket">
        <div class="rl-rc-wrap flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="text-xs font-semibold" style="color: var(--rl-muted);">
                    <span id="rlRcEstCount">0</span> layanan dipilih
                </div>
                <div class="rl-rc-mono text-lg font-bold" style="color: var(--rl-text);" id="rlRcEstTotal">Rp 0</div>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" id="rlRcEstReset" class="rl-rc-btn-secondary rl-rc-btn-md">
                    Reset
                </button>
                <a id="rlRcEstSend"
                   href="#"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="rl-rc-btn-primary rl-rc-btn-md">
                    Kirim Estimasi ke WhatsApp
                </a>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
(function () {
    const waBase = 'https://wa.me/{{ $waNumber }}?text=';
    const selected = new Map();
    const bar = document.getElementById('rlRcEstBar');
    const countEl = document.getElementById('rlRcEstCount');
    const totalEl = document.getElementById('rlRcEstTotal');
    const sendEl = document.getElementById('rlRcEstSend');
    const resetEl = document.getElementById('rlRcEstReset');
    const buttons = document.querySelectorAll('.rl-rc-pick[data-item-id]');

    function formatIdr(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function renderBar() {
        let total = 0;
        const lines = [];
        selected.forEach(function (item) {
            total += item.price;
            lines.push('- ' + item.name + ' (' + formatIdr(item.price) + ')');
        });

        countEl.textContent = String(selected.size);
        totalEl.textContent = formatIdr(total);

        if (selected.size > 0) {
            bar.classList.add('is-open');
            const msg = 'Halo RuangLari, saya tertarik memesan kombinasi Rate Card {{ $year }} berikut:\n'
                + lines.join('\n')
                + '\nEstimasi Total: ' + formatIdr(total)
                + '\nMohon informasi ketersediaan slot.';
            sendEl.setAttribute('href', waBase + encodeURIComponent(msg));
        } else {
            bar.classList.remove('is-open');
        }
    }

    buttons.forEach(function (btn) {
        const defaultText = btn.textContent.trim();
        btn.addEventListener('click', function () {
            const id = btn.getAttribute('data-item-id');
            const name = btn.getAttribute('data-item-name');
            const price = parseInt(btn.getAttribute('data-item-price') || '0', 10);

            if (selected.has(id)) {
                selected.delete(id);
                btn.setAttribute('aria-pressed', 'false');
                btn.textContent = defaultText;
            } else {
                selected.set(id, { name: name, price: price });
                btn.setAttribute('aria-pressed', 'true');
                btn.textContent = 'Dipilih';
            }
            renderBar();
        });
    });

    if (resetEl) {
        resetEl.addEventListener('click', function () {
            selected.clear();
            buttons.forEach(function (btn) {
                btn.setAttribute('aria-pressed', 'false');
                btn.textContent = btn.classList.contains('w-full') ? '+ Masukkan ke Estimasi' : '+ Pilih';
            });
            renderBar();
        });
    }
})();
</script>
@endpush
