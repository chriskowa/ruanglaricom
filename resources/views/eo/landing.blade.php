@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@php
    $withSidebar = false;
@endphp

@section('title', 'Buat Registration Page & Sistem Ticketing Event Lari | RuangLari EO')
@section('meta_title', 'Buat Registration Page & Sistem Ticketing Event Lari | RuangLari EO')
@section('meta_description', 'Buat registration page dan sistem registrasi event lari tanpa coding. Form pendaftaran multi-kategori, pembayaran otomatis, e-tiket QR, notifikasi WhatsApp, dan dashboard peserta. Tanpa biaya setup maupun langganan bulanan.')
@section('meta_keywords', 'buat registration page event lari, platform registrasi event lari, buat website event lari, sistem ticketing event lari, buat form pendaftaran lari, registrasi event lari otomatis, ruang lari eo, manajemen peserta lari')
@section('canonical_url', url('/event-organizer'))

@push('styles')
<style>
    .eo-landing {
        color: var(--rl-text);
        font-family: var(--rl-font-body, 'Inter', system-ui, sans-serif);
    }

    .eo-landing h1,
    .eo-landing h2,
    .eo-landing h3,
    .eo-landing .eo-heading {
        font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);
        letter-spacing: -0.03em;
    }

    .eo-landing .rl-mono {
        font-family: var(--rl-mono, 'JetBrains Mono', monospace);
        font-variant-numeric: tabular-nums;
    }
</style>
@endpush

@section('content')
<div class="eo-landing bg-rl-bg text-rl-text antialiased pt-0">

    {{-- Editorial Split Hero --}}
    <section class="rl-keep-dark relative overflow-hidden border-b border-rl-border" style="background: #101713; color: #f6f4ef;">
        <div class="absolute inset-0 z-0">
            <img src="{{ asset('images/hero/management event lari gratis.webp') }}"
                 alt="Management Event Lari Gratis RuangLari"
                 class="w-full h-full object-cover object-center opacity-35"
                 fetchpriority="high"
                 decoding="async">
            <div class="absolute inset-0" style="background: linear-gradient(100deg, rgba(16, 23, 19, 0.94) 0%, rgba(16, 23, 19, 0.84) 55%, rgba(16, 23, 19, 0.72) 100%);"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 lg:py-20 relative z-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                <div class="lg:col-span-7">
                    <h1 class="eo-heading text-3xl sm:text-4xl lg:text-5xl font-bold leading-[1.08] mb-5" style="color: #f6f4ef;">
                        Buat Registration Page Event Lari Instan, Tanpa Coding, Tanpa Biaya Awal
                    </h1>

                    <p class="text-sm sm:text-base max-w-2xl leading-relaxed mb-4" style="color: #d2d9d3;">
                        RuangLari menyediakan platform registrasi event lari siap pakai dengan form pendaftaran multi-kategori, payment gateway otomatis, E-Ticket QR, notifikasi WhatsApp, dan dashboard peserta real-time.
                    </p>

                    <p class="text-xs sm:text-sm mb-7" style="color: #9ba79e;">
                        Tanpa biaya setup dan tanpa langganan bulanan. Platform fee hanya berlaku saat tiket berhasil terjual.
                    </p>

                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('register', ['role' => 'eo']) }}"
                           class="px-6 py-3 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-sm transition-colors">
                            Buat Registration Page
                        </a>
                        <a href="#fitur-utama"
                           class="px-6 py-3 rounded-md font-semibold text-sm border transition-colors"
                           style="background: #18221c; border-color: #2f3e34; color: #f6f4ef;">
                            Pelajari Fitur Platform
                        </a>
                    </div>

                    {{-- Key Metrics --}}
                    <div class="mt-10 pt-8 border-t grid grid-cols-2 sm:grid-cols-4 gap-5" style="border-color: rgba(255, 255, 255, 0.14);">
                        <div>
                            <div class="rl-mono text-xl font-bold" style="color: #d5ff58;">Rp 0</div>
                            <div class="text-xs mt-1" style="color: #b7c2b9;">Biaya setup &amp; langganan</div>
                        </div>
                        <div>
                            <div class="rl-mono text-xl font-bold" style="color: #f6f4ef;">&lt; 5 Min</div>
                            <div class="text-xs mt-1" style="color: #b7c2b9;">Halaman siap tayang</div>
                        </div>
                        <div>
                            <div class="text-xl font-bold" style="color: #d5ff58;">Otomatis</div>
                            <div class="text-xs mt-1" style="color: #b7c2b9;">Verifikasi QR &amp; WA</div>
                        </div>
                        <div>
                            <div class="text-xl font-bold" style="color: #f6f4ef;">Excel / CSV</div>
                            <div class="text-xs mt-1" style="color: #b7c2b9;">Export data real-time</div>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Solid Operations Preview Card --}}
                <div class="lg:col-span-5">
                    <div class="rounded-lg p-6 border" style="background: #18221c; border-color: #2b3a30;">
                        <div class="flex items-center justify-between pb-4 border-b" style="border-color: #2b3a30;">
                            <div>
                                <div class="rl-mono text-xs font-semibold" style="color: #d5ff58;">EO OPERATIONS</div>
                                <div class="text-base font-bold mt-0.5" style="color: #f6f4ef;">Alur Siap Pakai dalam 1 Dashboard</div>
                            </div>
                            <span class="rl-mono text-xs px-2 py-0.5 rounded" style="background: #202c24; color: #d2d9d3; border: 1px solid #2f3e34;">
                                LIVE
                            </span>
                        </div>

                        <div class="divide-y text-sm mt-2" style="border-color: #25332a;">
                            <div class="py-3.5 flex items-start justify-between gap-4">
                                <div>
                                    <div class="font-semibold" style="color: #f6f4ef;">1. Microsite &amp; Form Multi-Kategori</div>
                                    <div class="text-xs mt-0.5" style="color: #9ba79e;">5K, 10K, HM, FM, jersey &amp; custom field</div>
                                </div>
                                <span class="rl-mono text-xs shrink-0" style="color: #d5ff58;">Siap</span>
                            </div>
                            <div class="py-3.5 flex items-start justify-between gap-4">
                                <div>
                                    <div class="font-semibold" style="color: #f6f4ef;">2. Pembayaran QRIS &amp; Virtual Account</div>
                                    <div class="text-xs mt-0.5" style="color: #9ba79e;">Status lunas terverifikasi otomatis</div>
                                </div>
                                <span class="rl-mono text-xs shrink-0" style="color: #d5ff58;">Auto</span>
                            </div>
                            <div class="py-3.5 flex items-start justify-between gap-4">
                                <div>
                                    <div class="font-semibold" style="color: #f6f4ef;">3. E-Ticket QR, BIB &amp; Scan RPC</div>
                                    <div class="text-xs mt-0.5" style="color: #9ba79e;">Check-in meja panitia &amp; stok jersey live</div>
                                </div>
                                <span class="rl-mono text-xs shrink-0" style="color: #d5ff58;">Real-time</span>
                            </div>
                            <div class="py-3.5 flex items-start justify-between gap-4">
                                <div>
                                    <div class="font-semibold" style="color: #f6f4ef;">4. Laporan &amp; Export Peserta</div>
                                    <div class="text-xs mt-0.5" style="color: #9ba79e;">Link laporan panitia, CSV, XLSX &amp; offline</div>
                                </div>
                                <span class="rl-mono text-xs shrink-0" style="color: #d5ff58;">1-Klik</span>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t flex items-center justify-between gap-3" style="border-color: #2b3a30;">
                            <span class="text-xs" style="color: #b7c2b9;">Sudah punya akun EO?</span>
                            <a href="{{ route('login') }}" class="text-xs font-bold hover:underline" style="color: #d5ff58;">
                                Masuk ke Dashboard &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 01. Problem & Solution Section --}}
    <section class="py-14 sm:py-16 border-b border-rl-border bg-rl-bg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-baseline gap-3 mb-2">
                <span class="rl-mono text-xs font-bold text-rl-muted">01</span>
                <h2 class="eo-heading text-2xl sm:text-3xl font-bold text-rl-text">Masih Pakai Google Form dan Transfer Manual?</h2>
            </div>
            <p class="text-sm text-rl-secondary leading-relaxed mb-8 max-w-2xl">
                Mengelola event lari dengan alat seadanya membuang waktu panitia dan menyulitkan peserta. Berikut perbandingannya.
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Cara Lama --}}
                <div class="p-6 rounded-lg bg-rl-surface border border-rl-border">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-rl-border">
                        <h3 class="text-base font-bold text-rl-text">Cara Lama</h3>
                        <span class="text-xs font-medium text-rl-muted">Manual</span>
                    </div>
                    <ul class="space-y-3 text-sm text-rl-secondary">
                        <li class="flex items-start gap-2.5">
                            <span class="rl-mono text-xs font-bold text-red-500 mt-0.5 shrink-0">x</span>
                            <span>Input manual via Google Form, rawan rekap ganda dan data peserta tercecer.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="rl-mono text-xs font-bold text-red-500 mt-0.5 shrink-0">x</span>
                            <span>Konfirmasi bukti transfer satu per satu hingga larut malam.</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="rl-mono text-xs font-bold text-red-500 mt-0.5 shrink-0">x</span>
                            <span>Biaya mahal membuat website custom di agency (USD 500 - 2.000).</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <span class="rl-mono text-xs font-bold text-red-500 mt-0.5 shrink-0">x</span>
                            <span>Tidak ada notifikasi otomatis, peserta sering menanyakan status pendaftaran.</span>
                        </li>
                    </ul>
                </div>

                {{-- Solusi RuangLari --}}
                <div class="p-6 rounded-lg bg-rl-surface-2 border border-rl-border-strong flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 mb-4 border-b border-rl-border">
                            <h3 class="text-base font-bold text-rl-text">Dengan RuangLari EO</h3>
                            <span class="px-2 py-0.5 rounded text-xs font-semibold bg-rl-accent text-rl-accent-fg">Terintegrasi</span>
                        </div>
                        <ul class="space-y-3 text-sm text-rl-text">
                            <li class="flex items-start gap-2.5">
                                <span class="rl-mono text-xs font-bold text-rl-text mt-0.5 shrink-0">+</span>
                                <span>Form pendaftaran multi-kategori (5K, 10K, HM, FM) langsung online.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="rl-mono text-xs font-bold text-rl-text mt-0.5 shrink-0">+</span>
                                <span>Pembayaran otomatis via VA, QRIS, dan E-Wallet. Status langsung lunas.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="rl-mono text-xs font-bold text-rl-text mt-0.5 shrink-0">+</span>
                                <span>Notifikasi WhatsApp otomatis: konfirmasi, BIB, dan pengingat race pack.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="rl-mono text-xs font-bold text-rl-text mt-0.5 shrink-0">+</span>
                                <span>Export data peserta 1-klik ke Excel/CSV untuk cetak BIB dan jersey.</span>
                            </li>
                        </ul>
                    </div>
                    <div class="mt-6 pt-4 border-t border-rl-border flex flex-wrap items-center justify-between gap-3">
                        <span class="text-xs text-rl-secondary font-semibold">Tanpa biaya langganan bulanan</span>
                        <a href="{{ route('register', ['role' => 'eo']) }}"
                           class="px-4 py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-xs transition-colors">
                            Buat Event
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 02. Key Features Section --}}
    <section id="fitur-utama" class="py-14 sm:py-16 border-b border-rl-border bg-rl-surface">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-baseline gap-3 mb-2">
                <span class="rl-mono text-xs font-bold text-rl-muted">02</span>
                <h2 class="eo-heading text-2xl sm:text-3xl font-bold text-rl-text">Fitur Platform Registrasi Event Lari</h2>
            </div>
            <p class="text-sm text-rl-secondary leading-relaxed mb-8 max-w-2xl">
                Seluruh alat yang dibutuhkan Event Organizer untuk menyelenggarakan event lari skala komunitas hingga marathon.
            </p>

            {{-- Flagship Feature --}}
            <div class="mb-6 p-6 rounded-lg bg-rl-bg border border-rl-border">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="max-w-2xl">
                        <span class="rl-mono text-xs font-semibold text-rl-muted">UTAMA</span>
                        <h3 class="text-lg font-bold text-rl-text mt-1 mb-2">Registration Page Instan &amp; Microsite Event</h3>
                        <p class="text-sm text-rl-secondary leading-relaxed">
                            Halaman pendaftaran event yang responsif di HP dan Desktop, lengkap dengan pilihan tema, informasi kategori, harga tiket, peta lokasi, jersey, medali, dan jadwal. Siap dibagikan dalam hitungan menit.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2 shrink-0">
                        <span class="text-xs font-medium text-rl-text bg-rl-surface-2 border border-rl-border px-3 py-1.5 rounded">Multi-Kategori</span>
                        <span class="text-xs font-medium text-rl-text bg-rl-surface-2 border border-rl-border px-3 py-1.5 rounded">Responsif Mobile</span>
                        <span class="text-xs font-medium text-rl-text bg-rl-surface-2 border border-rl-border px-3 py-1.5 rounded">Custom Field</span>
                    </div>
                </div>
            </div>

            {{-- Feature Matrix --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="p-6 rounded-lg bg-rl-bg border border-rl-border">
                    <div class="rl-mono text-xs text-rl-muted mb-2">02.1 — CHECK-IN</div>
                    <h3 class="text-base font-bold text-rl-text mb-2">E-Ticket QR Code, BIB &amp; Scan RPC</h3>
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        Peserta otomatis mendapatkan E-Ticket QR Code resmi dan nomor BIB unik setelah pembayaran lunas. Panitia tinggal scan QR saat Race Pack Collection sambil memantau sisa stok jersey per ukuran.
                    </p>
                </div>

                <div class="p-6 rounded-lg bg-rl-bg border border-rl-border">
                    <div class="rl-mono text-xs text-rl-muted mb-2">02.2 — KOMUNIKASI</div>
                    <h3 class="text-base font-bold text-rl-text mb-2">Notifikasi WhatsApp &amp; Email Otomatis</h3>
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        Konfirmasi registrasi, nomor BIB, pengingat pembayaran pending, hingga pengingat jadwal pengambilan race pack dikirim otomatis ke peserta tanpa perlu follow-up manual.
                    </p>
                </div>

                <div class="p-6 rounded-lg bg-rl-bg border border-rl-border">
                    <div class="rl-mono text-xs text-rl-muted mb-2">02.3 — PROMOSI</div>
                    <h3 class="text-base font-bold text-rl-text mb-2">Multi-Kupon &amp; Pendaftaran Komunitas</h3>
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        Buat kode kupon diskon komunitas (nominal atau persentase) dengan batas kuota otomatis, serta dukung pendaftaran kolektif komunitas dalam satu alur checkout.
                    </p>
                </div>

                <div class="p-6 rounded-lg bg-rl-bg border border-rl-border">
                    <div class="rl-mono text-xs text-rl-muted mb-2">02.4 — DATA &amp; KEAMANAN</div>
                    <h3 class="text-base font-bold text-rl-text mb-2">Export Excel / CSV &amp; Anti-Oversell</h3>
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        Kontrol kuota real-time mencegah tiket terjual melebihi batas. Unduh data lengkap peserta (ukuran jersey, kontak darurat, golongan darah) kapan saja dalam format Excel, CSV, maupun HTML offline.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 03. Transparency & No Subscription --}}
    <section class="py-14 sm:py-16 border-b border-rl-border bg-rl-bg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="p-6 sm:p-8 rounded-lg bg-rl-surface border border-rl-border flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="max-w-2xl">
                    <div class="flex items-baseline gap-3 mb-2">
                        <span class="rl-mono text-xs font-bold text-rl-muted">03</span>
                        <h2 class="eo-heading text-xl sm:text-2xl font-bold text-rl-text">Model Kerjasama Platform Fee Transparan</h2>
                    </div>
                    <p class="text-sm text-rl-secondary leading-relaxed">
                        RuangLari beroperasi dengan skema <strong class="text-rl-text">Platform Fee kecil per tiket yang berhasil diproses</strong>. Anda bisa langsung mendaftar akun EO, membuat event, dan mempublikasikan registration page hari ini tanpa biaya paket maupun langganan bulanan.
                    </p>
                </div>
                <div class="shrink-0">
                    <a href="{{ route('register', ['role' => 'eo']) }}"
                       class="inline-flex items-center px-6 py-3 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-sm transition-colors">
                        Buat Event Sekarang
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 04. FAQ Section --}}
    <section class="py-14 sm:py-16 bg-rl-bg">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-baseline gap-3 mb-2">
                <span class="rl-mono text-xs font-bold text-rl-muted">04</span>
                <h2 class="eo-heading text-2xl sm:text-3xl font-bold text-rl-text">Pertanyaan Umum Event Organizer</h2>
            </div>
            <p class="text-sm text-rl-secondary mb-8">
                Jawaban atas pertanyaan seputar pembuatan registration page dan sistem registrasi lari di RuangLari.
            </p>

            <div class="space-y-3">
                <details class="group rounded-lg border border-rl-border bg-rl-surface p-4 sm:p-5">
                    <summary class="cursor-pointer list-none flex items-center justify-between gap-4 select-none">
                        <span class="text-rl-text font-semibold text-sm">Bagaimana cara membuat registration page event lari di RuangLari?</span>
                        <svg class="w-4 h-4 text-rl-muted transition-transform group-open:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </summary>
                    <div class="mt-3 text-rl-secondary text-sm leading-relaxed border-t border-rl-border pt-3">
                        Cukup daftar akun Event Organizer (EO) gratis di RuangLari, lalu masuk ke menu "Buat Event Baru". Isikan informasi nama event, kategori lari (5K, 10K, HM, FM), kuota, dan harga tiket. Dalam 5 menit, registration page event lari Anda siap dipublikasikan.
                    </div>
                </details>

                <details class="group rounded-lg border border-rl-border bg-rl-surface p-4 sm:p-5">
                    <summary class="cursor-pointer list-none flex items-center justify-between gap-4 select-none">
                        <span class="text-rl-text font-semibold text-sm">Apakah ada biaya berlangganan atau beli paket di awal?</span>
                        <svg class="w-4 h-4 text-rl-muted transition-transform group-open:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </summary>
                    <div class="mt-3 text-rl-secondary text-sm leading-relaxed border-t border-rl-border pt-3">
                        Tidak ada. Anda tidak perlu membayar paket atau langganan bulanan di awal. RuangLari beroperasi secara transparan dengan skema Platform Fee kecil yang terpotong otomatis hanya saat tiket pendaftaran berhasil diproses.
                    </div>
                </details>

                <details class="group rounded-lg border border-rl-border bg-rl-surface p-4 sm:p-5">
                    <summary class="cursor-pointer list-none flex items-center justify-between gap-4 select-none">
                        <span class="text-rl-text font-semibold text-sm">Metode pembayaran apa saja yang bisa digunakan peserta?</span>
                        <svg class="w-4 h-4 text-rl-muted transition-transform group-open:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </summary>
                    <div class="mt-3 text-rl-secondary text-sm leading-relaxed border-t border-rl-border pt-3">
                        Sistem RuangLari sudah terintegrasi dengan Payment Gateway nasional yang mendukung QRIS, Bank Virtual Account (BCA, Mandiri, BNI, BRI, Permata), serta E-Wallet populer. Pendaftaran langsung terverifikasi lunas secara otomatis tanpa perlu konfirmasi manual.
                    </div>
                </details>

                <details class="group rounded-lg border border-rl-border bg-rl-surface p-4 sm:p-5">
                    <summary class="cursor-pointer list-none flex items-center justify-between gap-4 select-none">
                        <span class="text-rl-text font-semibold text-sm">Apakah bisa mengunduh data peserta untuk pencetakan BIB &amp; Jersey?</span>
                        <svg class="w-4 h-4 text-rl-muted transition-transform group-open:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </summary>
                    <div class="mt-3 text-rl-secondary text-sm leading-relaxed border-t border-rl-border pt-3">
                        Ya. Anda memiliki akses penuh ke Dashboard EO untuk mengunduh laporan peserta real-time dalam format Excel / CSV kapan saja. Data mencakup nomor BIB, ukuran jersey, kontak WhatsApp, data medis, dan info penting lainnya.
                    </div>
                </details>
            </div>

            <div class="mt-10 pt-8 border-t border-rl-border flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="text-base font-bold text-rl-text">Siap meluncurkan halaman registrasi event Anda?</div>
                    <div class="text-xs text-rl-secondary mt-0.5">Daftar akun EO gratis dan publikasikan event pertama Anda hari ini.</div>
                </div>
                <a href="{{ route('register', ['role' => 'eo']) }}"
                   class="inline-flex items-center justify-center px-6 py-3 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-sm transition-colors shrink-0">
                    Buat Registration Page Sekarang
                </a>
            </div>
        </div>
    </section>

</div>
@endsection

@push('structured_data')
@php
    $faqItems = [
        [
            'question' => 'Bagaimana cara membuat registration page event lari di RuangLari?',
            'answer' => 'Cukup daftar akun Event Organizer (EO) gratis di RuangLari, lalu masuk ke menu Buat Event Baru. Isikan informasi nama event, kategori lari (5K, 10K, HM, FM), kuota, dan harga tiket. Dalam 5 menit, registration page event lari Anda siap dipublikasikan.',
        ],
        [
            'question' => 'Apakah ada biaya berlangganan atau beli paket di awal?',
            'answer' => 'Tidak ada. Anda tidak perlu membayar paket atau langganan bulanan di awal. RuangLari beroperasi secara transparan dengan skema Platform Fee kecil yang terpotong otomatis hanya saat tiket pendaftaran berhasil diproses.',
        ],
        [
            'question' => 'Metode pembayaran apa saja yang bisa digunakan peserta?',
            'answer' => 'Sistem RuangLari sudah terintegrasi dengan Payment Gateway nasional yang mendukung QRIS, Bank Virtual Account (BCA, Mandiri, BNI, BRI, Permata), serta E-Wallet populer.',
        ],
        [
            'question' => 'Apakah bisa mengunduh data peserta untuk pencetakan BIB & Jersey?',
            'answer' => 'Ya. Anda memiliki akses penuh ke Dashboard EO untuk mengunduh laporan peserta real-time dalam format Excel / CSV kapan saja.',
        ],
    ];
@endphp
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebPage',
            'name' => 'Buat Registration Page & Sistem Ticketing Event Lari',
            'url' => url('/event-organizer'),
        ],
        [
            '@type' => 'SoftwareApplication',
            'name' => 'RuangLari EO Platform',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'All',
            'offers' => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'IDR',
            ],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(function ($item) {
                return [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $item['answer'],
                    ],
                ];
            }, $faqItems),
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
