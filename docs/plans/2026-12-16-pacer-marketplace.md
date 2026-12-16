# Rencana: Marketplace Pacer RuangLari (jasa pacing berbayar)

Tanggal: 16 Desember 2026
Status: rencana, belum dikerjakan
Pemilik keputusan: founder RuangLari

---

## 1. Ringkasan

Runner bisa memesan pacer profesional langsung di RuangLari. Pacer menetapkan
tarifnya sendiri, runner memilih layanan (per jarak, per jam, atau per lomba),
dana ditahan RuangLari, dan baru dicairkan ke pacer setelah lomba selesai.
RuangLari mengambil 10% dari nilai transaksi.

Ini menjawab dua hal sekaligus:
- Runner punya jasa yang benar-benar dibutuhkan di lomba (pacing 5K sampai FM).
- Pacer punya jalur penghasilan yang jelas, bukan hanya profil untuk dilihat.

---

## 2. Kondisi sekarang (yang sudah ada di kode)

| Komponen | Status | Catatan |
|---|---|---|
| Tabel `pacers` | ada | profil, `verified`, `seo_slug`, `total_races`, `race_portfolio` |
| Direktori `/pacers` + profil `/pacer/{slug}` | ada | SSR, sudah layak dipakai sebagai katalog |
| Pendaftaran pacer `/pacer-register` | ada | langsung membuat user `role=runner`, `is_pacer=true`, `is_active=false` |
| Verifikasi pacer | **tidak ada** | `verified` hanya dari seeder; tidak ada layar admin |
| Harga | **global satu angka** | `AppSettings.pacer_booking_base_price`, semua pacer sama |
| Booking `pacer_bookings` | ada | status `pending → paid → confirmed → completed` / `cancelled` |
| Escrow | ada | `platform_wallet.locked_balance` + ledger `WalletTransaction` |
| Fee | ada | `platform_fee_percent` global (default 5%) |
| Payout | ada | saldo masuk wallet pacer saat `complete()` |
| Webhook Midtrans | ada | **tanpa verifikasi signature** |
| Notifikasi | ada | in-app `Notification`, WhatsApp `Helpers\WhatsApp::send`, email |

Kesimpulan: pondasi transaksi dan escrow sudah benar. Yang kurang adalah
**variasi harga, verifikasi, addon, notifikasi dua arah, sengketa, dan admin**.

---

## 3. Aturan bisnis (final)

### 3.1 Tarif
- Pacer menetapkan tarif sendiri. Minimal Rp 100.000, maksimal Rp 10.000.000
  per transaksi (mencegah salah input).
- Tiga mode tarif:
  - **Per jarak**: 5K, 10K, HM, FM, atau jarak custom.
  - **Per jam**: untuk latihan bersamaan.
  - **Per paket lomba**: satu harga mencakup briefing, hari lomba, dan hasil.
- Tarif dinyatakan dalam Rupiah penuh, tanpa desimal.

### 3.2 Biaya RuangLari
- Flat **10%** dari nilai transaksi, ditagih ke pacer.
- Disimpan per modul di `fee_configs` (tabel sudah ada, modul `pacer`),
  bukan mengubah `platform_fee_percent` global yang dipakai event dan program.
- Contoh: tarif Rp 500.000 + foto Rp 150.000 = Rp 650.000.
  Pacer terima Rp 585.000, RuangLari Rp 65.000.
- Fee tidak ditampilkan sebagai "biaya tambahan" ke runner. Runner melihat
  satu harga total.

### 3.3 Syarat wajib pacer (kebijakan baru)
Wajib disetujui saat mendaftar dan saat mengaktifkan tarif:
1. **Support drink**: pacer menyediakan dan membawakan minuman runner
   (botol/gelas) di titik yang disepakati. Runner tetap membawa hidrasi sendiri
   bila ingin tambahan.
2. **Mengatur pace sesuai permintaan**: pacer wajib menyesuaikan pace ke target
   runner, bukan pace pribadinya, dan melaporkan pace real saat hasil.
3. **Transaksi hanya di RuangLari**: pacer dilarang mengajak runner bertransaksi
   di luar platform. Pelanggaran pertama: peringatan. Kedua: tarif dinonaktifkan.
4. **Ketersediaan**: pacer menjawab permintaan dalam 24 jam. Lewat dari itu,
   permintaan berhak dibatalkan runner.
5. **Verifikasi**: akun pacer aktif setelah lolos verifikasi admin.

### 3.4 Addon
- Addon adalah layanan tambahan yang dipasang pacer ke tarifnya.
- Addon awal yang disediakan sistem:
  - **Dokumentasi foto** (harga per jam atau per lomba).
  - **Dokumentasi video** (harga per lomba).
- Pacer boleh membuat addon sendiri (nama + harga + satuan), maksimal 5.
- Setiap addon terikat ke satu tarif, sehingga harga tidak bisa dipalsukan
  saat checkout (harga selalu dibaca ulang dari database).

### 3.5 Alur transaksi
```
Runner buka profil pacer
  → pilih tarif (dan addon bila ada)
  → isi tanggal lomba, nama lomba, target pace, titik temu
  → bayar (Midtrans: QRIS / VA / e-wallet)
       ↓ dana masuk escrow RuangLari (locked_balance)
  → pacer dapat notifikasi, punya waktu 24 jam untuk menerima
       ├ Tolak / lewat 24 jam → dana dikembalikan penuh ke runner
       └ Terima → status confirmed, runner dapat notifikasi + detail kontak
  → hari lomba selesai
  → runner tandai "selesai" ATAU otomatis 3 hari setelah tanggal lomba
       ↓ dana dicairkan: 90% ke wallet pacer, 10% ke platform
  → pacer bisa tarik ke rekening (alur withdraw yang sudah ada)
```
- Jendela sengketa 3 hari. Runner bisa mengajukan "tidak sesuai" sebelum
  dana cair. Kasus masuk antrean admin.

### 3.6 Pembatalan dan sengketa
| Kondisi | Dana |
|---|---|
| Runner batal sebelum pacer menerima | kembali 100% |
| Pacer menolak / tidak merespons 24 jam | kembali 100% |
| Runner batal setelah diterima, lebih dari 48 jam sebelum lomba | kembali 100% |
| Runner batal kurang dari 48 jam sebelum lomba | kembali 50%, 40% ke pacer, 10% fee |
| Pacer membatalkan setelah menerima | kembali 100%, catatan pelanggaran untuk pacer |
| Runner mengajukan sengketa dalam 3 hari | ditahan sampai admin memutuskan |

Semua keputusan dana masuk `WalletTransaction` agar selalu bisa diaudit.

---

## 4. Perubahan data

### 4.1 Tabel baru

`pacer_rates` — tarif yang dipasang satu pacer
| Kolom | Tipe | Catatan |
|---|---|---|
| id | bigint | |
| pacer_id | FK pacers | cascade |
| label | string(80) | mis. "Pacing 10K", "Latihan 2 jam" |
| pricing_type | string(20) | `distance`, `hourly`, `race_package` |
| distance_code | string(10) null | 5k/10k/hm/fm/custom saat `distance` |
| distance_km | decimal(5,2) null | bila custom |
| duration_minutes | int null | bila `hourly` |
| price | decimal(12,2) | Rupiah penuh |
| is_active | bool | default true |
| sort_order | smallint | urutan tampil |

`pacer_addons` — addon per tarif
| Kolom | Tipe |
|---|---|
| id, pacer_rate_id (FK cascade) | |
| name | string(80) |
| unit | string(20) — `per_race`, `per_hour` |
| price | decimal(12,2) |
| is_active | bool |

`pacer_booking_addons` — salinan addon saat checkout (harga dibekukan)
| id, pacer_booking_id, pacer_addon_id null, name, unit, price |

### 4.2 Kolom tambahan

`pacer_bookings`
- `pacer_rate_id` (FK null)
- `subtotal_amount` — harga tarif
- `addons_amount` — total addon
- `fee_percent` — tarif fee saat transaksi (10)
- `accept_deadline_at`, `auto_complete_at`, `dispute_deadline_at`
- `declined_at`, `dispute_reason` (text null), `dispute_resolution` (string null)
- `requested_pace` — pace yang diminta runner (bisa sama dengan `target_pace`)
- `actual_pace` — diisi pacer saat menutup booking

`pacers`
- `status` — `draft`, `pending_review`, `active`, `suspended`
- `drink_support_agreed_at`, `terms_agreed_at`
- `response_time_avg_minutes`, `booking_count`, `completed_count`, `avg_rating`

`fee_configs` — mulai dipakai. Modul `pacer`, `fee_percentage = 10.00`.

---

## 5. Halaman dan navigasi

### 5.1 Publik
| Halaman | Route | Isi |
|---|---|---|
| Direktori pacer | `pacer.index` (ada) | tambah filter jarak, kota, harga, kemampuan support drink |
| Profil pacer | `pacer.show` (ada) | tarif, addon, rating, bukti support drink, tombol pesan |
| **Daftar jadi pacer** | `pacer.register` (ada) | form publik 3 langkah: data diri → pengalaman → tarif dan persetujuan syarat |
| Status pendaftaran | `pacer.register.status` (baru) | cek status verifikasi dengan email/OTP |

### 5.2 Runner
| Halaman | Route | Isi |
|---|---|---|
| Pesan pacer (checkout) | `pacer.bookings.store` (ada) | pilih tarif + addon, ringkasan harga |
| Pembayaran | `pacer.bookings.pay` (ada) | Snap Midtrans |
| Daftar booking saya | `runner.pacer-bookings.my` (ada) | status, tombol selesai dan ajukan sengketa |

### 5.3 Pacer
| Halaman | Route | Isi |
|---|---|---|
| Inbox permintaan | `pacer.bookings.inbox` (ada) | tombol terima/tolak, hitung mundur 24 jam |
| Tarif saya | `pacer.rates.index` (baru) | CRUD tarif dan addon |
| Penghasilan | `pacer.earnings.index` (baru) | saldo, riwayat, tarik dana |

### 5.4 Admin
| Halaman | Route | Isi |
|---|---|---|
| Verifikasi pacer | `admin.pacers.index` (baru) | daftar pending, setujui/tolak, catatan |
| Transaksi pacer | `admin.pacer-bookings.index` (baru) | escrow, fee, sengketa |
| Pengaturan fee pacer | `admin.settings` (ada) | ubah 10% dari `fee_configs` |

Navigasi: tambah **"Jadi Pacer"** di menu utama (grup Pacers), dan
**"Penghasilan"** di menu akun pacer.

---

## 6. Rincian teknis

### 6.1 Perbaikan wajib sebelum fitur baru
1. **Verifikasi signature webhook** `pacer-bookings/webhook` mengikuti pola
   `EventTransactionWebhookController` (sha512 + `order_id` + `status_code` +
   `gross_amount` + `server_key`). Saat ini webhook bisa dipalsukan.
2. **Hitung ulang harga di server**: `store` saat ini memakai satu harga global.
   Ganti dengan lookup `pacer_rates` + `pacer_addons` milik pacer tersebut.
3. **Status enum**: ganti string lepas dengan enum PHP
   `PacerBookingStatus` (`pending`, `paid`, `accepted`, `completed`, `cancelled`,
   `declined`, `disputed`, `refunded`, `expired`).
4. **Ledger type**: `pacer_booking_escrow_lock`, `platform_fee_income`,
   `pacer_payout` belum ada di ENUM `wallet_transactions.type`. Jalankan
   migration yang memperlebar kolom menjadi `VARCHAR(40)` sebelum fitur lain.

### 6.2 Service baru
`app/Services/PacerBookingService.php` — satu tempat untuk seluruh transisi:
- `createBooking(runner, pacer, rate, addons[], payload)` → hitung subtotal,
  addon, fee 10%, total; buat booking + salinan addon.
- `lockEscrow(booking)` — ganti isi `ProcessPaidPacerBooking`.
- `accept(booking)` / `decline(booking)` — pacer, dengan batas 24 jam.
- `complete(booking, actualPace)` — cairkan 90/10.
- `dispute(booking, reason)` dan `resolveDispute(booking, decision)`.
- `cancel(booking, actor)` — pakai tabel pembatalan di §3.6.
- Setiap fungsi memakai `DB::transaction` + `lockForUpdate` pada wallet.

### 6.3 Penjadwalan
`routes/console.php`:
- `pacer:expire-pending-requests` tiap 15 menit — tolak otomatis permintaan
  lewat 24 jam dan kembalikan dana.
- `pacer:auto-complete` tiap hari — cairkan booking yang lewat
  `auto_complete_at` tanpa sengketa.

### 6.4 Notifikasi (reuse kelas yang ada)
| Momen | Runner | Pacer | Admin |
|---|---|---|---|
| Booking dibayar | in-app + email | in-app + WA + email | - |
| Diterima / ditolak | in-app + WA | in-app | - |
| Lomba selesai, dana cair | in-app + email | in-app + WA | - |
| Sengketa dibuka | in-app | in-app + WA | in-app |
| Permintaan kedaluwarsa | in-app + WA | in-app | - |

Kelas: `Notification::create`, `App\Helpers\WhatsApp::send`,
`App\Mail\*` mengikuti pola `PacerBookingPaid`.

### 6.5 Keamanan
- Hanya pacer dengan `status = active` yang bisa menerima booking.
- Hanya runner dengan booking `paid`/`accepted` yang melihat WhatsApp pacer.
- Rate limit form pesan: 10 permintaan per jam per runner.
- Semua angka uang dihitung ulang dari database, tidak dari hidden input.

---

## 7. Tahapan kerja

**Fase 0 — Perbaikan pondasi (wajib dulu)**
1. Migration: perluas enum ledger, tambah enum status di aplikasi.
2. Verifikasi signature webhook.
3. Service `PacerBookingService` untuk harga dan escrow.
4. Uji alur bayar sampai cair dengan data dummy di sandbox Midtrans.

**Fase 1 — Harga dan tarif**
5. Migration `pacer_rates`, `pacer_addons`, `pacer_booking_addons`.
6. Halaman "Tarif saya" untuk pacer (CRUD + addon).
7. Checkout runner membaca tarif dan addon asli.
8. Ganti `pacer_booking_base_price` dari alur baru (pertahankan sebagai fallback).

**Fase 2 — Verifikasi dan syarat**
9. Kolom status pacer + persetujuan support drink dan transaksi dalam platform.
10. Halaman admin verifikasi pacer.
11. Email/WA setelah pengajuan dan setelah disetujui.

**Fase 3 — Alur uang dua arah**
12. Terima/tolak 24 jam, pembatalan bertingkat, sengketa.
13. Job penjadwalan expire dan auto-complete.
14. Halaman "Penghasilan" pacer dan riwayat runner.
15. Admin transaksi dan sengketa.

**Fase 4 — Konsistensi dan pertumbuhan**
16. Rating dan ulasan setelah booking completed (hanya peserta transaksi).
17. Filter direktori: jarak, kota, harga, support drink, rating.
18. Tautan "Cari pacer" di halaman detail event lomba.
19. SEO: schema `Service` + `AggregateRating` untuk profil pacer.

---

## 8. Keputusan yang harus Anda ambil

1. **Fee 10% ditagih ke pacer** (rencana ini) atau ditambahkan ke runner?
2. **Dana cair 3 hari setelah lomba** cocok, atau langsung setelah runner
   menekan "selesai" saja?
3. Addon foto dan video **dipasang pacer sendiri** atau disediakan
   **fotografer RuangLari** (jasa pihak ketiga)?
4. Batas harga maksimal pacer Rp 10.000.000 per transaksi: cukup?
5. Apakah pacer baru **wajib** diverifikasi admin sebelum bisa memasang tarif,
   atau boleh memasang tarif lebih dulu dan tampil setelah disetujui?

---

## 9. Risiko

- **Pacer melompati platform** dengan memberi kontak langsung. Mitigasi:
  sembunyikan WhatsApp sebelum bayar, beri insentif riwayat dan ulasan di
  platform, sanksi bertingkat.
- **Sengketa hasil lomba** sulit dibuktikan. Mitigasi: pacer wajib mengisi pace
  real, runner boleh melampirkan tangkapan GPS Strava.
- **Refund Midtrans** menambah beban operasional. Mitigasi: refund ke wallet
  RuangLari sebagai opsi default, refund ke sumber dana hanya bila diminta.
- **Beban moderasi** tumbuh setelah jumlah pacer naik. Mitigasi: jendela
  sengketa pendek (3 hari) dan keputusan admin berbasis dua bukti.
