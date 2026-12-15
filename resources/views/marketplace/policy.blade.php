@extends('layouts.pacerhub', ['skipHeavyAssets' => true, 'skipLoader' => true, 'supportsLightTheme' => true])

@section('title', 'Kebijakan & Keamanan Marketplace — RuangLari Indonesia')
@section('meta_title', 'Kebijakan & Keamanan Marketplace — RuangLari Indonesia')
@section('meta_description', 'Panduan resmi keamanan bertransaksi di Marketplace RuangLari: sistem escrow rekening bersama, garansi keaslian gear lari, transfer slot BIB, lelang, pengiriman, dan resolusi komplain.')
@section('canonical_url', route('marketplace.policy'))

@section('content')
<div class="rl27-page min-h-screen pt-0 pb-20">

    {{-- EDITORIAL MASTHEAD --}}
    <header class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('marketplace.index') }}">Marketplace</a>
                <span>/</span>
                <strong>Kebijakan Transaksi</strong>
            </nav>

            <div class="rl27-tool-masthead-grid">
                <div class="max-w-3xl">
                    <h1>Kebijakan &amp; <span class="accent">Keamanan Transaksi.</span></h1>
                    <p>
                        Standar perlindungan pembeli dan penjual di ekosistem RuangLari: sistem rekening bersama (escrow), komitmen 100% originalitas gear lari, dan kepastian alur resolusi sengketa.
                    </p>
                </div>
                <div>
                    <span class="rl27-tool-tag-ink">Versi 2.1 · Berlaku Efektif</span>
                </div>
            </div>

            {{-- 3 Core Pillars --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-8 pt-6 border-t border-white/15">
                <div class="p-4 rounded-lg border border-white/15" style="background: var(--rl27-ink-2);">
                    <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-hero-accent);">01 / Escrow</span>
                    <h2 class="text-sm font-bold text-white mt-1 mb-1.5" style="font-family: var(--rl27-display);">Sistem Rekening Bersama</h2>
                    <p class="text-xs text-slate-300 leading-relaxed m-0">
                        Dana pembayaran pembeli disimpan di rekening bersama RuangLari dan baru dilepas ke penjual setelah pesanan dikonfirmasi sesuai.
                    </p>
                </div>

                <div class="p-4 rounded-lg border border-white/15" style="background: var(--rl27-ink-2);">
                    <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-hero-accent);">02 / Authentic</span>
                    <h2 class="text-sm font-bold text-white mt-1 mb-1.5" style="font-family: var(--rl27-display);">Garansi 100% Original</h2>
                    <p class="text-xs text-slate-300 leading-relaxed m-0">
                        Nol toleransi terhadap barang tiruan (KW/replika). Pengembalian dana penuh 100% apabila produk terbukti tidak orisinil.
                    </p>
                </div>

                <div class="p-4 rounded-lg border border-white/15" style="background: var(--rl27-ink-2);">
                    <span class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-hero-accent);">03 / Dispute</span>
                    <h2 class="text-sm font-bold text-white mt-1 mb-1.5" style="font-family: var(--rl27-display);">Mediasi Sengketa Objektif</h2>
                    <p class="text-xs text-slate-300 leading-relaxed m-0">
                        Tim admin independen siap menengahi komplain transaksi berdasarkan bukti video unboxing utuh dan riwayat resi.
                    </p>
                </div>
            </div>
        </div>
    </header>

    {{-- MAIN BODY (STICKY TOC + 10 PASAL) --}}
    <div class="rl27-container pt-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

            {{-- Sticky Table of Contents --}}
            <aside class="lg:col-span-4 rl27-sticky-aside space-y-5">
                <div class="rl27-tool-card">
                    <h3 class="rl27-mono text-[10px] font-bold mb-3 pb-2.5 border-b border-[var(--rl27-line)]" style="color: var(--rl27-muted);">
                        Daftar Pasal Kebijakan
                    </h3>
                    @php
                        $pasalLinks = [
                            ['id' => 'pasal-1-escrow', 'label' => '1. Rekening Bersama (Escrow)'],
                            ['id' => 'pasal-2-originalitas', 'label' => '2. Jaminan Keaslian & Anti-Palsu'],
                            ['id' => 'pasal-3-slot-bib', 'label' => '3. Ketentuan Slot Lari & Transfer BIB'],
                            ['id' => 'pasal-4-lelang', 'label' => '4. Aturan Lelang (Auctions)'],
                            ['id' => 'pasal-5-konsinyasi', 'label' => '5. Titip Jual & Kurasi (Consignment)'],
                            ['id' => 'pasal-6-pengiriman', 'label' => '6. Standar Pengiriman & Resi'],
                            ['id' => 'pasal-7-refund', 'label' => '7. Retur & Pengembalian Dana'],
                            ['id' => 'pasal-8-sengketa', 'label' => '8. Mediasi & Resolusi Sengketa'],
                            ['id' => 'pasal-9-larangan', 'label' => '9. Barang yang Dilarang'],
                            ['id' => 'pasal-10-sanksi', 'label' => '10. Sanksi & Keamanan Akun'],
                        ];
                    @endphp
                    <nav class="space-y-1 text-xs" aria-label="Daftar Isi Kebijakan">
                        @foreach($pasalLinks as $pl)
                            <a href="#{{ $pl['id'] }}"
                               class="block px-3 py-2 rounded-md font-semibold hover:underline transition-colors"
                               style="color: var(--rl27-secondary);">
                                {{ $pl['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </div>

                <div class="rl27-tool-card space-y-3">
                    <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">Bantuan Transaksi</span>
                    <h3 class="font-bold text-base" style="font-family: var(--rl27-display); color: var(--rl27-text);">Pusat Resolusi</h3>
                    <p class="text-xs leading-relaxed" style="color: var(--rl27-secondary);">
                        Mengalami kendala pengiriman atau indikasi ketidaksesuaian produk? Tim mediasi RuangLari siap membantu.
                    </p>
                    <div class="pt-1 flex flex-col gap-2">
                        <a href="{{ route('marketplace.orders.index') }}" class="rl27-btn rl27-btn-outline w-full" style="min-height: 40px;">
                            Cek Status Pesanan Saya
                        </a>
                        <a href="{{ Route::has('vcard.index') ? route('vcard.index') : url('/card') }}" class="rl27-btn rl27-btn-primary w-full" style="min-height: 40px;">
                            Hubungi Tim Support
                        </a>
                    </div>
                </div>
            </aside>

            {{-- Detailed Policy Content --}}
            <div class="lg:col-span-8 space-y-6">

                <section id="pasal-1-escrow" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">1. Sistem Rekening Bersama (Escrow Protection)</h2>
                        <span class="rl27-tool-row-tag">Keamanan Finansial</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <p>RuangLari memberlakukan sistem Rekening Bersama (Escrow) secara wajib untuk seluruh transaksi di dalam Marketplace guna meniadakan risiko penipuan antara pembeli dan penjual:</p>
                        <ul>
                            <li><strong>Alur Penahanan Dana:</strong> Saat pembeli menyelesaikan pembayaran (Virtual Account, E-Wallet, atau QRIS Midtrans), dana masuk ke rekening escrow resmi RuangLari dan tidak pernah ditransfer langsung ke penjual sebelum pesanan selesai.</li>
                            <li><strong>Pelepasan Dana ke Penjual:</strong> Dana baru diteruskan ke Wallet penjual setelah pembeli mengklik tombol <strong>"Konfirmasi Pesanan Selesai"</strong>, atau otomatis <strong>48 jam kerja</strong> sejak status resi dinyatakan <em>Delivered</em> tanpa adanya komplain sengketa.</li>
                            <li><strong>Pencairan Dana (Withdrawal):</strong> Saldo dompet yang telah cair dapat ditarik penjual ke rekening bank terverifikasi pada hari kerja.</li>
                        </ul>
                    </div>
                </section>

                <section id="pasal-2-originalitas" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">2. Jaminan Keaslian Produk &amp; Anti-Barang Palsu</h2>
                        <span class="rl27-tool-row-tag">100% Original</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <p>RuangLari memberlakukan kebijakan <strong>Nol Toleransi terhadap Barang Tiruan</strong> (Zero-Tolerance Anti-Counterfeit Policy).</p>
                        <div class="rl27-surface-sub p-4 my-3">
                            <p class="rl27-mono text-[10px] font-bold mb-2" style="color: var(--rl27-accent-text);">Kewajiban Penjual dalam Listing Produk</p>
                            <ul style="margin-bottom: 0;">
                                <li><strong>Sepatu Lari:</strong> Wajib mencantumkan kondisi riil (BNIB / BNWB / Pre-loved), estimasi jarak tempuh (km), foto outsole, insole, dan size tag yang jelas.</li>
                                <li><strong>Jam Tangan GPS &amp; Sensor:</strong> Wajib melampirkan foto layar menyala, kesehatan baterai, fungsi sensor optik, kelengkapan kabel charger, dan status garansi.</li>
                                <li><strong>Larangan Eufemisme KW:</strong> Dilarang menggunakan istilah "Grade Ori", "Mirror 1:1", "Premium Authentic", atau "Replika Super".</li>
                            </ul>
                        </div>
                        <p>Jika produk terbukti tidak original, transaksi dibatalkan, pembeli menerima <strong>pengembalian dana 100%</strong>, dan akun penjual dibekukan permanen.</p>
                    </div>
                </section>

                <section id="pasal-3-slot-bib" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">3. Ketentuan Khusus Slot Lari &amp; Transfer BIB</h2>
                        <span class="rl27-tool-row-tag">Race Slots</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <ul>
                            <li><strong>Kepatuhan Regulasi EO:</strong> Penjual dan pembeli wajib mematuhi aturan resmi penyelenggara event terkait pemindahan slot atau perubahan data peserta.</li>
                            <li><strong>Pengalihan Data Resmi:</strong> Apabila event menyediakan fasilitas transfer peserta resmi, penjual wajib memfasilitasi perubahan data hingga tuntas.</li>
                            <li><strong>Bukti Kepemilikan Sah:</strong> Penjual wajib memiliki invoice atau email konfirmasi lunas resmi. Dilarang memperjualbelikan slot fiktif atau belum lunas.</li>
                            <li><strong>Anti-Scalping:</strong> Dilarang melakukan penimbunan slot massal untuk spekulasi harga tidak wajar yang merugikan komunitas pelari.</li>
                        </ul>
                    </div>
                </section>

                <section id="pasal-4-lelang" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">4. Aturan Lelang Perlengkapan Lari (Auctions)</h2>
                        <span class="rl27-tool-row-tag">Lelang Terbuka</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <ul>
                            <li><strong>Tawaran Mengikat (Binding Bid):</strong> Setiap bid bersifat final dan tidak dapat dibatalkan sepihak.</li>
                            <li><strong>Batas Pelunasan:</strong> Pemenang lelang wajib menyelesaikan checkout dan pembayaran maksimal <strong>24 jam</strong> setelah lelang ditutup.</li>
                            <li><strong>Sanksi Bid and Run:</strong> Pemenang yang mangkir dikenakan pembekuan akses lelang hingga penonaktifan akun.</li>
                            <li><strong>Larangan Shill Bidding:</strong> Penjual dilarang memakai akun kedua atau pihak terafiliasi untuk memanipulasi kenaikan harga bid.</li>
                        </ul>
                    </div>
                </section>

                <section id="pasal-5-konsinyasi" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">5. Layanan Titip Jual &amp; Kurasi (Consignment)</h2>
                        <span class="rl27-tool-row-tag">Consignment</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <ul>
                            <li><strong>Inspeksi Fisik:</strong> Barang dikirim ke fasilitas kurasi RuangLari untuk diverifikasi keaslian, kebersihan, dan fungsi teknisnya.</li>
                            <li><strong>Label Verified:</strong> Produk yang lolos inspeksi memperoleh penanda resmi sehingga meningkatkan kepercayaan pembeli.</li>
                            <li><strong>Komisi Transparan:</strong> Biaya kurasi dan pengemasan dipotong otomatis dari harga jual akhir sesuai kesepakatan awal.</li>
                        </ul>
                    </div>
                </section>

                <section id="pasal-6-pengiriman" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">6. Standar Pengiriman, Resi &amp; Logistik</h2>
                        <span class="rl27-tool-row-tag">Logistik</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <ul>
                            <li><strong>Batas Waktu Kirim:</strong> Penjual wajib menyerahkan paket ke ekspedisi dan menginput nomor resi valid maksimal <strong>2 x 24 jam kerja</strong> setelah pembayaran terkonfirmasi.</li>
                            <li><strong>Pengemasan Aman:</strong> Sepatu wajib dilapisi pelindung box (double box / bubble wrap tebal), dan jam GPS wajib dilindungi peredam benturan.</li>
                            <li><strong>Asuransi Ekspedisi:</strong> Sangat disarankan untuk transaksi di atas Rp 1.000.000 guna melindungi risiko kehilangan saat transit kurir.</li>
                        </ul>
                    </div>
                </section>

                <section id="pasal-7-refund" class="rl27-tool-card scroll-mt-24 space-y-4">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">7. Kebijakan Retur &amp; Pengembalian Dana (Refund)</h2>
                        <span class="rl27-tool-row-tag">Komplain &amp; Retur</span>
                    </div>

                    <div class="p-4 rounded-md bg-rose-500/10 border border-rose-500/35 text-xs leading-relaxed">
                        <strong class="text-rose-500 block mb-1 uppercase font-mono">Syarat Wajib Klaim Komplain / Retur</strong>
                        <span style="color: var(--rl27-text);">Pembeli <strong>wajib merekam video unboxing utuh tanpa jeda</strong> sejak paket masih tersegel di semua sisi hingga produk diperiksa detail. Tanpa bukti video unboxing utuh, klaim ketidaksesuaian fisik tidak dapat diproses.</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="rl27-surface-sub p-4 space-y-2">
                            <h4 class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-accent-text);">Alasan Retur Diterima</h4>
                            <ul class="list-disc pl-4 space-y-1.5" style="color: var(--rl27-secondary);">
                                <li>Produk terbukti tidak orisinil (palsu/KW).</li>
                                <li>Kondisi fisik berbeda nyata dari foto &amp; deskripsi listing.</li>
                                <li>Kerusakan sensor elektronik/GPS yang tidak diinformasikan.</li>
                                <li>Penjual salah mengirimkan ukuran atau varian.</li>
                            </ul>
                        </div>
                        <div class="rl27-surface-sub p-4 space-y-2">
                            <h4 class="rl27-mono text-[10px] font-bold" style="color: var(--rl27-muted);">Alasan Retur Ditolak</h4>
                            <ul class="list-disc pl-4 space-y-1.5" style="color: var(--rl27-muted);">
                                <li>Pembeli salah memilih ukuran padahal barang sesuai deskripsi.</li>
                                <li>Berubah pikiran setelah barang dikirim (change of mind).</li>
                                <li>Kerusakan akibat pemakaian setelah paket dibuka.</li>
                                <li>Klaim tanpa video unboxing utuh.</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <section id="pasal-8-sengketa" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">8. Alur Mediasi &amp; Resolusi Sengketa</h2>
                        <span class="rl27-tool-row-tag">Resolusi Admin</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <ol>
                            <li><strong>Pembekuan Dana Sementara:</strong> Saat tombol "Ajukan Komplain" ditekan sebelum pesanan selesai, pelepasan dana escrow otomatis ditangguhkan.</li>
                            <li><strong>Pengumpulan Bukti:</strong> Pembeli mengunggah video unboxing dan penjual diberi waktu 24 jam untuk melampirkan bukti foto pengemasan awal.</li>
                            <li><strong>Keputusan Objektif:</strong> Tim Admin meninjau bukti kedua belah pihak. Jika disetujui, barang diretur dengan resi valid dan dana dikembalikan 100% ke pembeli.</li>
                        </ol>
                    </div>
                </section>

                <section id="pasal-9-larangan" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">9. Barang yang Dilarang Diperjualbelikan</h2>
                        <span class="rl27-tool-row-tag">Prohibited</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <ul>
                            <li>Barang tiruan/palsu (sepatu KW, jersey bajakan, jam replika).</li>
                            <li>Zat doping, steroid, atau substansi terlarang dalam daftar WADA.</li>
                            <li>Suplemen dan obat tanpa izin edar resmi BPOM.</li>
                            <li>Slot lari hasil peretasan akun atau nomor BIB tanpa hak sah.</li>
                            <li>Perlengkapan bekas yang tidak higienis/belum dibersihkan.</li>
                        </ul>
                    </div>
                </section>

                <section id="pasal-10-sanksi" class="rl27-tool-card scroll-mt-24 space-y-3">
                    <div class="pb-3 border-b border-[var(--rl27-line)] flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">10. Sanksi, Penalti &amp; Keamanan Akun</h2>
                        <span class="rl27-tool-row-tag">Sanksi</span>
                    </div>
                    <div class="rl27-article-body" style="font-size: 14px; line-height: 1.75;">
                        <ul>
                            <li><strong>Peringatan &amp; Penurunan Reputasi:</strong> Keterlambatan pengiriman berulang atau pembatalan pesanan sepihak.</li>
                            <li><strong>Pembekuan Saldo Sementara:</strong> Selama proses investigasi sengketa aktif.</li>
                            <li><strong>Pemblokiran Permanen &amp; Blacklist:</strong> Terbukti menjual barang tiruan, manipulasi lelang, atau tindak penipuan.</li>
                        </ul>
                    </div>
                </section>

                <div class="rl27-tool-card flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">Siap Bertransaksi dengan Aman?</h3>
                        <p class="text-xs mt-1" style="color: var(--rl27-secondary);">Jelajahi koleksi sepatu, jam GPS, apparel, dan slot lomba original dari komunitas pelari.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <a href="{{ route('marketplace.index') }}" class="rl27-btn rl27-btn-primary">
                            Buka Marketplace
                        </a>
                        <a href="{{ route('legal', ['tab' => 'terms']) }}" class="rl27-btn rl27-btn-outline">
                            Syarat Umum
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
