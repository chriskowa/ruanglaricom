# RuangLari Mobile 2027 • PRD v2.0

30 Desember 2026 | Android dahulu | Bahasa Indonesia | Dokumen implementasi untuk Codex, Antigravity dan builder lain

Baca bagian 10 untuk prioritas terbaru. Lihat [status implementasi](../mobile/README.md) untuk fitur yang dapat diuji.

## 1. Keputusan produk

Pelari bisa menemukan race yang sesuai, mendaftar, menyiapkan diri dengan jadwal harian dan menunjukkan tiket di lokasi. Akun, harga, kuota, transaksi, tiket dan program bersumber dari Laravel RuangLari. Website tetap beroperasi. Semua contoh data di bawah adalah sintetis.

**Batas bukti.** Inventaris Laravel berasal dari pemeriksaan kode. Pengujian aplikasi mencakup demo web, logika lokal dan ekspor bundel Android. Integrasi runtime dengan Laravel, gateway, HP fisik dan hak distribusi aset masih harus diverifikasi. “Ada” menandakan temuan di sumber. “Tambah” dan “ubah” menandai kontrak yang diusulkan. Catat penyimpangan P0 di PR dengan ID kebutuhan, alasan, dampak dan tes pengganti.

| Prioritas | Isi | Syarat |
|---|---|---|
| P0 | Bagian 3–8 dan M1 di bagian 10, kecuali P1 | Wajib sebelum beta publik Android |
| P1 | Push jarak jauh, pengingat event tersimpan saat pendaftaran dibuka, penjadwalan ulang, editor PB, pembuatan workout manual, login sosial, klaim tiket tamu otomatis, iOS | Tidak menghalangi P0. Jangan tampilkan kontrol kosong |
| Di luar M1 | GPS/background tracking, wearable selain Garmin, feed, marketplace, panel EO, scanner baru, dompet uang, checkout native, generator baru | Jangan menambah izin, tabel atau dependency untuk fitur ini |

**Pengguna dan hasil yang dinilai**

1. Pengunjung dari Instagram membuka tautan event di HP dan mengetahui tanggal, kota, jarak, harga dan cara mendaftar sebelum login.
2. Pelari yang sudah membayar di web masuk dengan akun yang sama dan dapat membawa tiket ke lokasi tanpa sinyal.
3. Pelari yang punya target lomba membuat program sekali, membuka sesi hari ini dan melihat progres yang sama di web.
4. Pelari tanpa target tetap dapat mencari dan menyimpan event. Tidak wajib mengisi PB, memilih kota atau memberi izin notifikasi.

## 2. Fondasi dan reuse

Gunakan React Native + Expo, TypeScript strict, Expo Router, fetch untuk katalog awal, TanStack Query saat integrasi data akun, state lokal untuk formulir, penyimpanan aman platform untuk token. Gunakan NativeWind jika cocok dengan starter terpilih. Hindari dua sistem styling atau dua cache server. Folder mobile/ terpisah dari resources/ dan node_modules web. Satu lockfile di mobile/. API URL per lingkungan, tanpa secret server di bundle. HP fisik untuk uji, Expo Go untuk tahap yang kompatibel, development build EAS saat perlu native module, preview APK dan production AAB terpisah. Jangan mengandalkan emulator atau build Gradle lokal. Cek ulang ruang sebelum instalasi, hindari clone penuh beberapa starter.

| Sumber | Pakai untuk | Jangan ikut dipindah |
|---|---|---|
| [Expo Tabs 58.0.41](https://www.npmjs.com/package/expo-template-tabs/v/58.0.41) | Fondasi M0 terpilih. Adaptasi Expo Router, splash, navigasi, pemuatan font dan konfigurasi. Lihat [catatan G0](../mobile/THIRD_PARTY.md) | Layar contoh, merek dan aset bawaan |
| [Evoria](https://github.com/kavinduumayanga/evoria-event-management-system) frontend | Pembanding untuk daftar, detail, booking, tiket dan navigasi | Backend Express, API produksi bawaan, auth, payment, aset pihak lain |
| [Obytes](https://github.com/obytes/react-native-template-obytes) | Alternatif struktur bila Evoria sulit dipisahkan, konfigurasi dan pengujian | Tooling atau modul native yang tidak dibutuhkan |
| [Couch to MCG](https://github.com/nzicecool/couch-to-mcg) | Referensi kalender dan statistik | Mesin latihan, Firebase, salinan data pengguna |
| ruanglari-2027-master-template/ruanglari-2027-template/ | Baca AGENTS.md, ANTIGRAVITY_START_HERE.md dan DESIGN_SYSTEM.md. Adaptasi races/index.html, races/event.html, buat-program-lari/index.html | Jangan mengubah template asli atau membungkus seluruh situs dalam WebView |

**G0 • Sebelum memilih starter**. Periksa LICENSE pada commit yang dipakai, asal foto/font/icon dan lisensi dependensi. Evoria dan Obytes kandidat MIT, cek lagi pada versi terkunci. Perlakukan Couch sebagai referensi visual sampai izin kode terverifikasi. Simpan URL, SHA, path asal, perubahan, atribusi dan pemberitahuan lisensi di mobile/THIRD_PARTY.md. Bandingkan screenshot dengan referensi, audit konfigurasi jaringan, versi Expo/Node, izin dan native module. Uji satu daftar → detail dengan fixture lokal di HP. Pilih satu fondasi yang lolos build, navigasi kembali, tema dan pemisahan API. Bila gagal, catat sebab dan adaptasi komponen berlisensi dari kandidat lain. Jangan mencampur tiga starter atau memulai dengan template kosong tanpa evaluasi. Jangan mengirim data ke layanan contoh.

## 3. Navigasi, tampilan dan interaksi

**UX1 • Peta layar.** Root memulihkan sesi dan tujuan tautan. Lima tab berurutan Hari ini / Jelajah / Mulai / Latihan / Saya. Tiket diakses dari Beranda dan Saya. Stack turunan menyembunyikan tab saat formulir atau tiket penuh. Tombol kembali Android menutup modal, lalu detail, lalu kembali ke asal dengan posisi gulir dan filter utuh. Ketuk tab aktif untuk kembali ke awal stack. Buka tautan dingin langsung ke tujuan dengan jalur kembali ke tab induk. Tautan tidak valid menampilkan “Halaman tidak tersedia” dan tombol ke Event. Jangan otomatis membuka pembayaran dari tautan.

| Tab | Rute aplikasi usulan | Layar turunan |
|---|---|---|
| Hari ini | / | /notifications, pintasan ke sesi, race, transaksi |
| Jelajah | /explore | /nearby, /journeys, /events/[slug], /filters, /saved, /checkout/[ref] |
| Mulai | /start | /activity, /record (M2) |
| Latihan | /training | /plan/new, /plan/preview, /session/[key], /progress |
| Saya | /profile | /tickets, /wallet (M2), /edit-profile, /settings, /help, /account/delete |
| Tiket (pintasan) | /tickets | /orders/[ref], /tickets/[id] |
| Modal bersama | /login | /register, /forgot-password |

**UX2 • Identitas.** Paper #F1F0E9 kanvas awal, White #FBFCF7 permukaan, Ink #101713 teks dan kanvas gelap, #18221C permukaan gelap, Forest #294D3B identitas, Lime #D5FF58 aksi utama bertulisan Ink, Orange #FF754E sorotan dengan label. Jangan gunakan Lime untuk teks di Paper. Mode terang default, pilihan Gelap dan Ikuti sistem bertahan setelah restart. Space Grotesk 700 judul 28–34 dan angka 32–44, DM Sans 16 isi dan tombol, DM Mono 12–14 metadata. Skala mengikuti ukuran teks OS. Gunakan aset berizin dan fallback font sistem.

**UX3 • Komposisi.** Gunakan satuan dp, grid 4/8, margin 16–20, jarak bagian 24, radius 12–24 untuk permukaan yang benar-benar terpisah. Satu aksi utama per layar. Safe area atas/bawah, CTA tidak menutupi konten atau keyboard. Foto lomba lokal lebar 16:9 dengan titik fokus pelari, poster asli utuh dalam penampil ketuk/perbesar. Gunakan placeholder monogram ketika gambar gagal. Hindari deretan kartu seragam. Ikon garis dengan label. Animasi 150–250 ms, ikuti preferensi pengurangan gerak. Area sentuh minimal 48×48, kontras teks normal ≥4,5:1, urutan TalkBack sesuai visual, status selalu teks + ikon. Uji lebar 320/360/412 dan teks 200%.

| Referensi | Keputusan layar dan urutan baca |
|---|---|
| Nike Run Club | Beranda memakai foto editorial, judul besar dan satu aksi di area pertama |
| Runna | Latihan memakai strip tujuh hari, sesi terpilih, urutan blok dan aksi selesai |
| Strava | Progres mengutamakan angka, satuan, grafik mingguan dan ringkasan tekstual |
| Airbnb | Event memakai pencarian tetap, chip filter aktif, panel filter dari bawah, bookmark |
| Eventbrite | Detail menyandingkan waktu, lokasi, kategori dan harga dengan CTA tetap |
| Apple Wallet | Satu tiket per peserta, QR dominan di bidang putih dan nama event selalu terlihat |

Gunakan pola interaksi saja. Semua logo, foto, teks, ikon dan komponen harus milik RuangLari atau berizin.

**UX4 • Keadaan bersama.** Saat pertama dimuat tampilkan skeleton sesuai struktur. Refresh mempertahankan data dan posisi. Bedakan hasil kosong, belum login, offline, gagal, data lama dan akses dicabut. Tampilkan waktu sinkronisasi terakhir pada salinan. Sediakan “Coba lagi” tanpa kehilangan input nonrahasia. Nonaktifkan aksi selama pengiriman. Aksi sukses mengubah data terkait di semua tab. Kesalahan satu bagian tidak memblokir bagian lain. Format id-ID, Rp150.000, 5,2 km, 06:15/km, tanggal lengkap dan zona waktu event. Tanggal latihan adalah tanggal lokal tanpa konversi UTC. Gunakan zona profil atau zona HP bila kosong. Hari pertama Senin. Uji pergantian bulan, tahun dan tengah malam.

## 4. Kebutuhan fungsional dan hasil uji

Setiap baris merupakan kontrak perilaku. Uji jalur normal dan pengecualian. Semua operasi privat perlu autentikasi dan pemeriksaan kepemilikan di server.

### Akun dan beranda

| ID | Perilaku | Bukti lulus |
|---|---|---|
| A1 | Mulai sebagai tamu. Simpan, daftar internal, latihan personal dan tiket membuka login dengan tujuan asal. Tamu dapat melihat detail dan mengikuti tautan EO eksternal | Login dari bookmark menyimpan event sekali, batal kembali ke detail. Login dari checkout kembali ke ringkasan untuk konfirmasi |
| A2 | Daftar nama, email, sandi minimal 8 dan konfirmasi lokal. Login email/sandi, tampil/sembunyi sandi, lupa sandi lewat email. Gunakan syarat dan privasi web. Tangani verifikasi bila disyaratkan server | Kesalahan per kolom, email duplikat tidak membuat akun kedua, reset menampilkan pesan netral, masuk ulang memuat /me |
| A3 | Pulihkan token, validasi saat online. 401 mengakhiri sesi dan meminta login sekali. Logout mencabut token saat online, selalu hapus data lokal, pengingat dan navigasi privat. Saat offline jelaskan pencabutan server belum terkonfirmasi | Akun B tidak melihat cache, QR, profil, rekomendasi atau notifikasi A setelah ganti akun |
| A4 | Profil memuat nama, foto jika ada, kota, PB tersedia, tautan RunLink jika ada, riwayat race dan tersimpan. Edit nama, telepon dan kota dari master kota. Pengaturan tema, pengingat, bantuan, privasi, hapus akun dan keluar | Penyimpanan berhasil tercermin di Beranda. Batal tidak mengubah profil. Permintaan hapus memakai alur web terautentikasi dengan konfirmasi dan status, sediakan alur server bila belum ada |
| H1 | Tamu melihat pencarian, event pilihan dan ajakan masuk. Pelari aktif melihat sesi hari ini dan aksi “Lihat latihan”. Tanpa program tampilkan “Buat program”. Hari istirahat tampilkan sesi berikutnya | Program aktif tanpa sesi hari ini tidak dianggap belum punya program. Bila ada beberapa sesi, tampilkan yang belum selesai dahulu dan jumlah sisanya |
| H2 | Tampilkan transaksi tertunda, hitung mundur race terdekat terkonfirmasi, progres minggu ini, rekomendasi kota lalu nasional, dan pendaftaran baru dibuka. Maksimal 5 per bagian, deduplikasi ID, sembunyikan bagian kosong | H-0 menjadi “Hari ini”, race lampau hilang. Urutan pembukaan berdasarkan registration_open_at dalam 7 hari terakhir, bukan created_at. Kota manual tanpa izin GPS |

### Penemuan dan pendaftaran race

| ID | Perilaku | Bukti lulus |
|---|---|---|
| E1 | Daftar awal race aktif hari ini dan mendatang, tanggal terdekat lalu ID. Cari nama/deskripsi setelah jeda 350 ms. Batalkan respons usang. Muat 15 per halaman dan tarik untuk refresh | Pencarian cepat menampilkan kueri terakhir. Tidak ada ID ganda, kegagalan halaman berikutnya dapat diulang tanpa menghapus halaman pertama |
| E2 | Filter kota, tanggal awal–akhir inklusif, kategori 5K/10K/HM/FM, medan Trail, gratis atau rentang harga, registrasi terbuka. Pilih beberapa jarak dengan aturan salah satu, antar kelompok wajib semuanya. Terapkan, hapus per chip dan reset | Harga dan jarak cocok pada kategori yang sama. Harga kosong tidak dianggap gratis. Tolak rentang terbalik. Hasil dihitung server sebelum pagination. Hasil kosong menawarkan reset |
| E3 | Ganti daftar ↔ kalender bulanan tanpa kehilangan pencarian. Tandai tanggal mulai event dengan jumlah, pilih tanggal untuk daftar hari itu. Navigasi bulan dan “Hari ini” | Jumlah mencakup seluruh halaman. Gunakan tanggal lokal penyelenggara. Tanggal belum pasti masuk bagian terpisah di daftar umum, tanpa titik kalender atau countdown |
| E4 | Kartu memuat poster, nama, tanggal, kota, kategori, harga mulai jika pasti dan status. Detail memuat foto, penyelenggara, deskripsi, waktu, alamat/peta, kategori, harga berlaku, slot bila diketahui, fasilitas, race pack, rute, syarat, kontak, bagikan URL resmi | Bagian opsional kosong disembunyikan. Konten HTML disanitasi. Lokasi tanpa koordinat tetap menampilkan alamat. Event dihapus menampilkan pesan dan kembali ke daftar |
| E5 | Simpan/lepas dari kartu atau detail. Sinkronkan tab, daftar tersimpan dan web. Urutkan mendatang dahulu, pisahkan yang berlalu | Ketuk ganda menghasilkan satu perubahan. Timeout toggle diikuti baca ulang sebelum mencoba lagi. Saat offline tombol dinonaktifkan dengan alasan |
| E6 | Tentukan CTA menurut tabel di bawah. Buka halaman luar di browser sistem dengan nama domain dan informasi bahwa tiket dikelola EO | Event eksternal tidak membuat order internal. Tolak URL selain HTTPS, domain tidak valid atau pengalihan ke skema aplikasi yang tidak disetujui |

**Aturan CTA berdasarkan keputusan server, urutan pertama yang cocok berlaku.** Tampilkan akses ke pesanan yang sudah ada terpisah dari status penjualan.

| Keadaan | Aksi |
|---|---|
| Dinonaktifkan, dibatalkan atau selesai | Tampilkan status, hentikan pendaftaran, tetap sediakan bantuan transaksi lama |
| Status tidak dapat diverifikasi atau offline | “Periksa lagi”, tanpa janji ketersediaan |
| Belum buka / sudah tutup | Tampilkan waktu pembukaan / “Pendaftaran ditutup” |
| Habis semua kategori | “Kuota habis”, tampilkan daftar tunggu hanya bila web mendukung |
| Eksternal dengan tautan valid | “Daftar di situs EO” |
| Internal terbuka | Pilih kategori tersedia → “Lanjut daftar”. Bila antrean aktif ikuti waiting room web |
| Hanya informasi | “Lihat info penyelenggara” bila tersedia, tanpa tombol bayar |

**R1 • Checkout P0 melalui web RuangLari.** Pilih kategori → login bila perlu → ringkasan event, kategori dan estimasi → lanjut ke browser sistem lewat serah terima sesi terotorisasi → antrean bila ada → formulir peserta web → verifikasi keunikan, kuota, kode promo, add-on, waiver dan persetujuan → rincian subtotal, diskon, biaya, total final dan batas bayar → gateway existing → kembali ke pesanan. Pertahankan aturan event untuk jumlah peserta, ukuran jersey, kontak darurat dan field khusus. Jangan meminta ulang data di app yang akan diisi di web. Kategori yang dipilih diprefill hanya bila masih valid. Perubahan harga/kuota wajib ditampilkan sebelum komitmen. Bila kategori habis, kembali pilih kategori tanpa membuat tagihan. Order gratis mengikuti konfirmasi server tanpa gateway.

**R2 • Identitas browser.** Token app tidak otomatis membuat sesi web. Backend membuat kode acak sekali pakai, berlaku 90 detik, terikat pada akun, tujuan allowlist, slug dan kategori. Tukar di HTTPS RuangLari, hapus kode lewat redirect bersih sebelum sumber eksternal, redaksi log, tolak penggunaan ulang. Rotasi sesi web dan pertahankan proteksi CSRF. Bila akun browser berbeda, minta konfirmasi atau login ulang sesuai akun app sebelum lanjut. Dilarang mengirim Bearer atau PII dalam URL. Alternatif bila penukaran gagal adalah login web eksplisit dan pemeriksaan kecocokan pemilik. Simpan referensi alur nonrahasia untuk pemulihan. Pembatalan sebelum order terbentuk kembali ke detail.

**R3 • Pembayaran.** Satu ketukan menghasilkan satu niat transaksi, server mencegah duplikasi saat ketuk ulang atau timeout termasuk pada submit web. Callback gateway diproses oleh backend existing. App Link HTTPS milik RuangLari hanya memicu pengambilan ulang. Saat app aktif kembali, restart, pengguna menutup browser, atau tautan gagal, cari pesanan melalui referensi alur dan daftar pesanan. Bila belum final, periksa setiap 5 detik maksimal 60 detik saat layar aktif, patuhi Retry-After, lalu tampilkan “Cek status” dan akses bantuan. Hentikan polling saat keluar layar. Jangan pernah menetapkan lunas lewat parameter redirect.

| Status normalisasi | Tampilan dan transisi |
|---|---|
| created / pending | Menunggu pembayaran, total dan deadline server, lanjutkan transaksi yang sama bila diizinkan. Saat jam habis cek server ulang |
| processing / unknown | Sedang diverifikasi, tanpa QR atau instruksi membayar ulang |
| paid / confirmed | Ambil tiket peserta. Bila belum terbit tampilkan “Tiket sedang disiapkan” dan refresh |
| failed / expired / cancelled | Alasan tersedia, kembali ke detail dan cek ulang kuota sebelum pesanan baru |
| refunded / revoked | Status dan bantuan, nonaktifkan dan hapus QR lokal setelah sinkronisasi |

Status tersebut merupakan enum aplikasi. Backend memetakan payment_status, status peserta dan validitas tiket secara terpisah. Tangani pembayaran terlambat, callback berulang atau tidak berurutan dengan membaca status otoritatif. Pembatalan satu peserta tidak membatalkan tiket saudara.

### Tiket dan penggunaan di lokasi

| ID | Perilaku | Bukti lulus |
|---|---|---|
| T1 | Tab Mendatang, Menunggu dan Riwayat. Kelompokkan setiap pesanan per event lalu satu tiket per participant. Tampilkan pesanan web yang terhubung ke akun dan pesanan mobile | Dua peserta satu order punya QR berbeda. Filter, pagination dan refresh tidak menghilangkan tiket. Pembelian tamu yang belum tertaut diarahkan ke bantuan dengan bukti kepemilikan |
| T2 | Detail menampilkan event, nama peserta, kategori, BIB bila terbit, lokasi/waktu pengambilan, persyaratan, status check-in, kode cadangan resmi bila ada. QR benar-benar berasal dari format scanner existing | Petugas dapat memindai QR dari HP dan mendeteksi penggunaan kedua. QR hitam di putih, ruang kosong tepi, tanpa overlay atau inversi dark mode. Jangan membuat QR dari ID transaksi |
| T3 | Setelah tiket valid dimuat online, unduh data minimum secara terenkripsi dan tampilkan “Tersedia offline” hanya setelah berhasil. Cache per akun, kunci di penyimpanan aman perangkat. Valid sampai batas offline server atau akhir event, yang lebih awal | Mode pesawat dan restart tetap bisa menampilkan tiket valid yang tersimpan. Tampilkan waktu sinkronisasi dan “Validasi akhir oleh petugas”. Tanpa cache atau cache kedaluwarsa minta koneksi. Saat online refresh dan hapus tiket yang dicabut |
| T4 | Bila format QR dinamis, sepakati payload offline dengan sistem scanner atau blokir rilis fitur sampai lolos tes lapangan. Logout, 401 terkonfirmasi, hapus akun dan ganti akun membersihkan salinan | Tidak ada QR di galeri, log, analytics, notifikasi atau backup terbuka. Gangguan jaringan tidak dianggap 401. Jangan menjanjikan deteksi pencabutan saat offline |

### Latihan dan pengingat

| ID | Perilaku | Bukti lulus |
|---|---|---|
| L1 | Baca enrollment aktif sebelum menawarkan program baru. Pilih program jika lebih dari satu. Tanpa program tawarkan “Buat program” atau pilih target dari event tersimpan/terdaftar | Tanggal dan kategori race terisi bila cocok. Pengguna bisa mengubah target tanpa mengubah pendaftaran. Penyimpanan target tidak memesan slot |
| L2 | Gunakan generator web existing melalui mekanisme R2 dengan tujuan program, termasuk screening, validasi, preview dan simpan. Tampilkan sasaran, durasi, hari latihan, perkiraan volume dan contoh minggu pertama sebelum aktivasi | Input invalid kembali ke kolom terkait. Batal atau generator gagal mempertahankan program lama. Minta persetujuan jelas sebelum mengganti program dan pertahankan riwayat. Submit ulang tidak menggandakan enrollment |
| L3 | Setelah sukses, refresh daftar aktif, bulan dan hari. Strip Senin–Minggu dengan tanda hari ini, terpilih, selesai, istirahat dan terlewat. Navigasi minggu dan kembali ke hari ini. Tanggal terjadwal ulang mengalahkan tanggal asal | Minggu lintas bulan memuat kedua bulan. Sesi dengan hari yang sama dapat dibedakan. Tampilkan aktivitas lain sebagai baca saja dengan label sumber |
| L4 | Detail berisi nama, tanggal, jenis latihan, durasi, jarak, pace, pemanasan, inti, pengulangan, recovery dan pendinginan bila disediakan. Jangan mengarang data yang kosong | Hari istirahat tanpa tombol selesai. Sesi program yang berhak memiliki aksi meskipun tracking belum terbentuk. Menu kembali mempertahankan minggu |
| L5 | “Tandai selesai” membuka konfirmasi dengan RPE opsional 1–10 dan catatan maksimal 500 karakter. Simpan online dan refresh semua agregat. Jangan menimpa timestamp selesai saat retry | Ketuk dua kali, respons hilang atau dua perangkat tetap menghasilkan satu penyelesaian. Gagal mempertahankan isian dan menawarkan coba lagi. Sesi milik akun lain ditolak |
| L6 | Tampilkan progres program dan minggu terpilih. Persentase = jumlah sesi latihan selesai / sesi latihan terjadwal × 100 dibulatkan. Kecualikan rest, batal, custom workout, race dan impor Strava. Gunakan tanggal efektif dan ID unik | 3 dari 4 = 75%. Nol sesi tampil “Belum ada sesi”. Pisahkan km rencana dari jarak aktual terverifikasi. Tanpa rekaman aktual tampil “Belum ada data”, bukan jarak rencana |
| N1 | Pengingat lokal opsional untuk latihan dan race terkonfirmasi. Minta izin saat diaktifkan, default mati. Usulan pukul 06.00 hari latihan dan H-1 pukul 18.00 zona event, jam bisa diubah. Kotak masuk menampilkan notifikasi server dan aksi baca | Penolakan izin tidak memblokir fitur. Jadwalkan ulang saat sync, perubahan zona/jam atau pembatalan. Satu pengingat per akun, objek dan waktu. Ketuk membuka detail yang sah. Tidak menjadwalkan waktu lampau |

**Batas generator.** Ikuti cabang yang dipakai halaman web saat ini. SelfGeneratedProgramController memiliki validasi berbeda. Jalur klasik mencakup pb_distance, pb_time, target_distance, target_date, goal_time, weekly_mileage 5–200, frequency 3–7, runner_level dan age. Jalur screening memakai start_date, target_date setelah mulai, frequency 3–6 dan screening termasuk volume, waktu tersedia serta kesiapan. Jangan gabungkan syarat kedua jalur. Pertahankan semua pertanyaan, batas dan peringatan web. Jangan meminta app menghitung pace, mengabaikan screening, atau mengirim program buatan klien sebagai hasil tepercaya. Jika pengguna tidak memenuhi syarat, tampilkan penjelasan server dan pilihan mengubah input.

## 5. Peta backend dan kontrak integrasi

Baca routes/api.php, routes/web.php, bootstrap/app.php, app/Http/Controllers/Api/V1/, app/Http/Resources/Api/V1/RunningEventResource.php dan docs/mobile_api_v1.md. Jika berbeda, uji rute, controller dan respons staging sebelum mengubah dokumentasi. Prefix di bawah /api/v1 kecuali disebut web. Alias auth:sanctum mengarah ke AuthenticateApiToken kustom. Gunakan Accept: application/json dan Authorization: Bearer <token> untuk data privat. Jangan asumsikan cookie SPA. BaseApiController memakai {success,message,data} dan {success:false,message,errors?}. Adapter juga harus menangani 401 middleware, error validasi framework dan respons non-JSON.

### 5.1 Inventaris yang ditemukan

| Area | Rute ada | Hal yang harus dibuktikan |
|---|---|---|
| A1–A4 | POST /auth/register, /auth/login, /auth/forgot-password, /auth/logout. GET /me. PUT /me/profile, /me/paces | token dari data.token, role dan masa berlaku, atribut profil, verifikasi email, master kota. Jangan gunakan social-login hanya berdasarkan contoh dokumen |
| E1–E4 | GET /events dan /events/{slug} | EventCalendarApiController membaca Event. search, month=YYYY-MM, city_id atau city, category, featured, page, per_page. data.events dan data.pagination berisi total, per_page, current_page, last_page. Filter is_active dan urutan tanggal belum menjamin hanya mendatang |
| E4–E6 | RunningEventResource | id, slug, name, short_description, start_at, end_at, city_name, location_address, image, status, registration_open_at, registration_close_at, external_registration_link, web_url, categories[]. Jangan menyamakan slot_quota dengan sisa slot atau early_bird_price dengan harga aktif |
| E5 | POST /events/{id}/bookmark, GET /me/saved-events | Toggle memakai ID, mengembalikan event_id dan is_saved. Periksa konsistensi audit_history dengan web dan perubahan serentak |
| L3–L6 | GET /calendar/month?month=YYYY-MM dan /calendar/day/{date}. POST /calendar/sessions/{id}/complete dan /calendar/sessions/{id}/reschedule | RunnerScheduleApiController menggabungkan beberapa sumber. Buktikan bentuk data harian terhadap bulanan. Endpoint complete menerima int dan mendukung notes, rpe, feeling, strava_link. Reschedule menerima new_date |
| N1 | GET /notifications, POST /notifications/{id}/read, /notifications/read-all | Verifikasi nama rute GET, pagination dan tujuan tautan. Jangan otomatis membuka URL arbitrer |
| R1–R3, T1–T4 | Web GET/POST /event/{slug}/register, POST suffix /coupon, /quota, /check-unique. GET /api/events/{slug}/waiting-room/status dan /api/events/{slug}/tickets/{transaction} | EventRegistrationController, EventPaymentRecoveryController, PublicEventController. Audit hubungan Transaction.user_id → Participant.transaction_id, tiket, scanner dan status. Endpoint recovery per transaksi tidak membuktikan hak daftar seluruh tiket |
| L1–L2 | Web POST /api/programs/generate dan /api/programs/generate-screened | Periksa form web aktif, penyimpanan hasil, konfirmasi replace, hak akses dan CSRF. Jangan memanggil rute web langsung dengan asumsi token v1 diterima |

### 5.2 Kontrak tambahan yang diusulkan

Cari padanan terlebih dahulu. Tambahkan field secara kompatibel atau buat adapter, jangan mengganti respons klien lama. Semua path baru berikut adalah usulan, belum tersedia berdasarkan pemeriksaan ini. Bekukan OpenAPI, contoh sukses/gagal dan tes kontrak sebelum integrasi. Objek ID diperlakukan sebagai string di UI, angka uang rupiah utuh, waktu ISO 8601 ber-offset dan zona IANA, tanggal YYYY-MM-DD, properti kosong null. Semua daftar paginasi mengikuti bentuk events dengan nama koleksi yang sesuai. Server membatasi per_page 1–50.

| ID | Operasi dan input | Data minimum dan aturan |
|---|---|---|
| B1 | Perluas GET /events dengan upcoming, from, to, distances[], terrain, min_price, max_price, registration, opened_since, sort=start atau opened. GET /events-calendar?month=... dengan filter sama. GET /cities?search=... | events[] dengan timezone, local_date, price_from, registration_state, registration_mode, distance_codes. Agregat days[{date,count}] dari query sama, cities[{id,name,province}]. Agregasi lintas semua halaman |
| B2 | Perluas GET /events/{slug} | Tambah description, facilities, race_pack, route_url, terms_url, contact, timezone, registration_mode internal/external/info, registration_state, categories[{id,name,distance_code,active_price,remaining,availability}], web_url. Server menghitung eligibility dan mengulangi saat submit |
| B3 | POST /me/web-flows dengan purpose checkout/plan/delete_account, event_id?, category_id?, target_date?, target_distance?. GET /me/web-flows/{ref} | POST 201 {ref,launch_url,expires_at}. GET {state,order_ref?,enrollment_id?}. Bedakan expiry kode dengan masa alur. Verifikasi tujuan, simpan relasi akun dan order secara persisten. Tidak menerima return_url bebas |
| B4 | GET /me/orders?bucket=pending/upcoming/history&page=1 dan /me/orders/{ref} | orders[{ref,event,amount,payment_state,expires_at,can_resume,updated_at,ticket_ids}]. POST /me/orders/{ref}/resume mengembalikan launch_url sekali pakai bila eligible. Rekonsiliasi dengan gateway lewat server |
| B5 | GET /me/tickets?bucket=upcoming/history dan /me/tickets/{id} | Ringkasan tickets[{id,order_ref,event,participant_name,category,bib,status}]. Detail menambah pickup, checkin_state, qr_payload, offline_until, updated_at. Payload hanya untuk tiket valid, respons private/no-store. Simpan hanya melalui modul terenkripsi T3 |
| B6 | GET /me/enrollments?status=active dan perluas item kalender | enrollments[{id,title,start_date,target_date,target_distance,status,progress}]. Sesi memuat session_key, enrollment_id, tracking_id nullable, scheduled_date, type, title, blocks[], planned_km, actual_km nullable, status, can_complete. Sertakan progres minggu/durasi program atau endpoint agregasi ekuivalen |
| B7 | PUT /me/program-sessions/{session_key}/completion dengan {rpe?,notes?} | 200 {session_key,status,completed_at,progress}. Validasi pemilik, enrollment, sesi nyata dan hak menyelesaikan. Buat tracking bila belum ada dalam transaksi. Retry mengembalikan hasil pertama |
| B8 | Sediakan tujuan web untuk penghapusan akun dan bantuan jika belum tersedia | Verifikasi ulang identitas, jelaskan dampak pada tiket aktif dan data yang tetap disimpan, konfirmasi eksplisit, nomor permintaan, status dan logout setelah penutupan |

**Risiko prioritas tinggi.** Kalender bulanan dapat menghasilkan ID seperti prog_17_d4 ketika belum ada ProgramSessionTracking. Jangan parseInt atau menyembunyikan tombol. Untuk B7, gunakan kunci sesi stabil yang dikeluarkan server sejak sebelum tracking, tetap sama setelah selesai atau dipindah. Periksa kemungkinan beberapa sesi pada satu session_day. Jika ada, butuh identitas per sesi di program_json dan pemetaan tracking yang aman sebelum migrasi. Jangan menerapkan unique(enrollment_id, session_day) tanpa bukti satu sesi per hari. Uji data lama dan sediakan rollback.

**Contoh fixture B3–B7** (bagian data saja, nilai lokal, tidak bisa dipakai untuk pembayaran).

~~~json
{
  "flow": {"ref":"f1","state":"ordered","order_ref":"o1","enrollment_id":null},
  "order": {"ref":"o1","event":{"id":"e1","name":"Race Contoh","slug":"race-contoh"},"amount":150000,"payment_state":"paid","expires_at":null,"can_resume":false,"updated_at":"2027-02-01T10:00:00+07:00","ticket_ids":["t1","t2"]},
  "ticket": {"id":"t1","order_ref":"o1","event":{"id":"e1","name":"Race Contoh"},"participant_name":"Pelari Demo","category":"5K","bib":null,"status":"valid","pickup":null,"checkin_state":"unused","qr_payload":"FIXTURE_ONLY","offline_until":"2027-03-07T12:00:00+07:00","updated_at":"2027-02-01T10:01:00+07:00"},
  "session": {"session_key":"s1","enrollment_id":"17","tracking_id":null,"scheduled_date":"2027-02-04","type":"program_session","title":"Easy run","blocks":[],"planned_km":5,"actual_km":null,"status":"pending","can_complete":true}
}
~~~

**Semantik kegagalan.** 401 → A3. 403/404 → tolak akses tanpa membocorkan pemilik. 409 → baca ulang kuota, harga atau status dan minta konfirmasi. 410 → buat ulang kode kedaluwarsa setelah memastikan tidak ada pesanan. 422 → tampilkan kesalahan kolom. 429 → ikuti Retry-After. Timeout/5xx → retry GET maksimal dua kali dengan jeda meningkat, tombol manual sesudahnya. Jangan retry otomatis POST toggle atau pembayaran. Gunakan Idempotency-Key yang sama untuk niat yang sama pada B3, resume dan komitmen checkout, simpan hasil di server per akun, endpoint dan hash body selama minimal 24 jam. Body berbeda dengan kunci sama ditolak. Tetap periksa order aktif setelah masa tersebut.

## 6. Data, mutu dan operasional

- **Q1 • Cache.** Query privat diberi namespace akun dan environment. Cache daftar publik 5 menit dan kalender personal 1 menit di memori. Refresh pada fokus, login, kembali dari web dan setelah mutasi. Status bayar, kuota dan hak tiket selalu divalidasi online sebelum aksi. Offline hanya baca data tersedia. Tidak ada antrean mutasi offline. Tampilkan banner dan tombol muat ulang saat kembali online.
- **Q2 • Privasi.** HTTPS, otorisasi per objek, tanpa kredensial gateway di klien. Jangan catat body autentikasi, kode web, QR, data peserta, jawaban screening, email atau nomor HP. Batasi izin ke notifikasi opsional. Gunakan pemilih kota manual. Bersihkan data saat logout termasuk cache gambar privat. Jangan tampilkan QR di pratinjau recent apps. Jalankan uji lintas akun hanya di staging dengan akun demo.
- **Q3 • Kinerja usulan.** Ukur release build di satu Android RAM 4 GB dan satu perangkat lebih baru, dokumentasikan versi OS. Dalam 20 percobaan pada jaringan 10 Mbps, latensi 100 ms, target p95 cold start ke tampilan interaktif ≤4 detik, daftar pertama ≤3 detik sejak permintaan, tiket tersimpan ≤2 detik. Virtualisasi daftar, thumbnail alih-alih poster penuh, lazy load layar sekunder. Uji scroll 150 event dan 10 kali buka-tutup QR tanpa crash.
- **Q4 • Observabilitas.** Simpan request_id, versi app, platform, layar, kelas error dan durasi. Gunakan ID analitik pseudonim sesuai pengaturan privasi. Peristiwa event_list_view, event_detail_view, bookmark_changed, checkout_started, external_opened, order_confirmed, ticket_opened, plan_started, plan_activated, session_completed, reminder_opened. Parameter sebatas sumber, kategori, mode online/offline dan hasil. Konfirmasi order dan aktivasi oleh server sekali per objek. Jangan mengirim kueri pencarian mentah.
- **Q5 • Ukuran keberhasilan.** Setiap minggu ukur pengguna unik detail / daftar, akun dengan order terkonfirmasi / akun yang memulai checkout internal dalam 7 hari, aktivasi / mulai generator dalam 7 hari dan akun menyelesaikan ≥1 sesi / akun dengan sesi terjadwal minggu itu. Kunjungan eksternal dipisahkan. Denominator nol = tidak tersedia. Pisahkan staging dan produksi. Tetapkan baseline dua minggu pertama, lalu target bisnis bersama pemilik. Pantau crash, pembayaran ganda, kegagalan scan dan tiket hilang harian.

## 7. Pembagian kerja dan urutan serah terima

| Tahap | Pemilik dan area | Hasil yang harus ada sebelum lanjut |
|---|---|---|
| 0 | Codex + Antigravity, masing-masing satu laporan | Codex verifikasi rute, fixture dan gap B1–B8. Antigravity evaluasi G0 dan screenshot starter. Catat pilihan di mobile/README.md |
| 1 | Codex memegang mobile/src/api, domain, mocks, auth, konfigurasi, lockfile dan Laravel | OpenAPI dan tipe DTO, adapter, mock server serta akun demo A/B. Kontrak dibekukan sebelum UI terhubung. Tes kontrak dan contoh setiap state |
| 2 | Antigravity memegang mobile/app, src/ui, src/features, theme dan assets | Prototype interaktif dengan fixture, lima tab, tampilan terang/gelap. Review awal Beranda, Event, Detail, Latihan, Tiket pada 360 dp sebelum memperluas semua keadaan |
| 3 | Codex, backend dan integrasi | B1–B2 + auth → B3–B5 checkout/tiket → B6–B7 latihan → B8 dan N1. Uji regresi web dan versi API lama. Gunakan flag per modul |
| 4 | Antigravity UI, Codex integrasi dan QA | Sambungkan adapter staging per modul, validasi semua tes pada bagian 8. Lampirkan screenshot, laporan perangkat, waktu dan kegagalan |
| 5 | Pemilik produk dan QA | APK internal → beta terbatas → AAB setelah persetujuan rilis. Tidak menerbitkan ke store atau menjalankan pembayaran riil selama development |

**Aturan kolaborasi.** Satu branch terpisah per paket pekerjaan, satu penulis per file. Minta perubahan kontrak lewat PR tipe/fixture dahulu, lalu frontend. Jangan memodifikasi template asli, .env produksi, transaksi nyata atau data pengguna. Tidak memasang library ganda. PR mencantumkan ID, hasil tes, screenshot bila UI, risiko, rollback dan atribusi. Builder berikut membaca dokumen ini, docs/mobile_api_v1.md dan log keputusan sebelum mulai. Bila rute yang setara ditemukan, pertahankan rute itu dan perbarui pemetaan.

**Brief siap pakai untuk Antigravity**

> Baca PRD ini dan aturan desain pada template RuangLari 2027. Kerjakan G0 lebih dahulu, tunjukkan komponen yang dipakai ulang beserta commit dan lisensinya. Implementasikan UX1–UX4 dan layar A1–N1 menggunakan adapter mock yang disepakati. Prioritaskan alur cari race → detail → daftar → pending → tiket dan program → hari ini → selesai. Simulasikan offline, kosong, error, akun tanpa program, dua peserta dan QR dicabut. Jangan mengubah Laravel, API client, lockfile atau template sumber. Lampirkan screenshot dua tema dan daftar ID yang sudah/belum lolos.

## 8. Uji penerimaan dan gerbang rilis

Gunakan sandbox pembayaran, data sintetis dan scanner uji. Untuk setiap kasus catat build, akun, langkah, ekspektasi, hasil aktual, bukti dan pemilik perbaikan. Tes unit untuk pemetaan, status dan perhitungan. Tes fitur Laravel untuk auth/otorisasi, transaksi dan idempotensi. Tes komponen untuk tiap state. Jalankan alur ujung ke ujung di HP, lalu uji manual browser, tautan, notifikasi dan scanner.

| Tes | ID | Skenario dan hasil wajib |
|---|---|---|
| QA01 | UX1, A1–A2 | Tautan dingin ke event → simpan → daftar/login → kembali ke event yang sama dan tersimpan sekali. Ulangi dengan batal, sandi salah dan reset |
| QA02 | A3–A4, Q2 | Ubah kota lalu restart. Putus jaringan, buka tiket, logout dan masuk akun B. Tidak ada data A. Server menolak akses objek akun A melalui sesi B di fixture |
| QA03 | H1–H2 | Bandingkan tamu, akun kosong, hari istirahat, dua program dan race hari ini. Satu bagian gagal sementara lainnya berfungsi |
| QA04 | E1–E3, B1 | Sediakan 31 event satu bulan termasuk dua zona waktu. Cari, filter gratis + 5K, pindah kalender dan kembali. Hitungan dan hasil seluruh halaman sama |
| QA05 | E4–E6, B2 | Uji poster rusak, field kosong, early bird habis, event ditutup, eksternal dan URL invalid. Cek tidak ada order untuk link luar. Timeout bookmark diselesaikan lewat refetch |
| QA06 | R1–R2, B3 | Browser berbeda akun, kode kedaluwarsa, antrean aktif, promo invalid, slot terakhir, perubahan harga, order gratis. Tidak ada order salah pemilik atau melebihi kuota |
| QA07 | R3, B4 | Uji pending, tutup aplikasi, buka ulang, lanjut bayar, callback terlambat dan ganda. Satu tagihan. Tautan sukses tanpa konfirmasi tetap pending. Ulangi untuk expired, failed dan refund |
| QA08 | T1–T4, B5 | Transaksi web dua peserta, QR unik. Muat online, mode pesawat, restart dan scan di lokasi uji. Tolak scan kedua. Cabut satu tiket, sinkronkan, tiket lain tetap ada. Periksa cache kedaluwarsa |
| QA09 | L1–L2, B6 | Buat program dari race tersimpan. Screening invalid, preview, batal replace, aktifkan dan ulang submit. Riwayat tersedia, satu enrollment baru dan tampilan web sama |
| QA10 | L3–L6, B7 | Sesi tanpa tracking, dua sesi sehari, rest, sesi pindah bulan dan aktivitas Strava. Selesaikan dari dua perangkat. Satu pencatatan dan progres sama di Beranda, Latihan dan web |
| QA11 | N1, UX1 | Tolak lalu izinkan pengingat, ubah waktu, ganti zona, ketuk notifikasi dan logout. Tidak ada duplikat, pengingat lama atau tujuan privat bocor |
| QA12 | UX2–UX4, Q1–Q3 | Uji dua tema, layar kecil, keyboard, teks 200%, TalkBack, offline, 401/422/429/500 dan batas kinerja. Semua tombol utama tetap dapat dijangkau |
| QA13 | A4, B8, Q4–Q5 | Coba batal dan konfirmasi permintaan hapus pada akun demo. Verifikasi dampak dijelaskan, log bebas data privat, funnel tidak menghitung order ganda |
| QA14 | G0, Q1–Q5 | Instal baru dan upgrade dari preview sebelumnya. Pastikan konfigurasi lingkungan, atribusi, migrasi cache, deep link, flag rollback dan web lama tetap berfungsi |

**Definition of Done.** Semua P0 mempunyai bukti lulus, typecheck/lint/test hijau, tidak ada crash pemblokir, akses lintas akun, tagihan ganda, QR salah atau kehilangan data. Verifikasi lisensi, identitas paket, domain App Links, kebijakan privasi, kontak bantuan, penghapusan akun, signing dan konfigurasi EAS sebelum rilis. Simpan kredensial di pengelola rahasia. Periksa ulang dokumentasi platform terkini saat akan submit. Tidak ada data fixture atau host demo di build produksi.

**Rollback.** Matikan flag fitur gagal di server. Checkout dan generator kembali ke web resmi dengan login eksplisit bila aman. Tetap tampilkan akses ke transaksi tertunda dan tiket yang sah. Jika integritas QR diragukan hentikan penerbitan baru, arahkan ke bantuan resmi dan rekonsiliasi sebelum membuka kembali. Pertahankan endpoint lama selama versi yang memakainya masih aktif. Setiap migrasi perlu pengujian pemulihan.

**Keputusan yang perlu diverifikasi selama tahap 0.** Belum ada bukti runtime mengenai cara menautkan transaksi tamu, format QR dan masa offline, domain kembali gateway, hubungan beberapa sesi per hari, generator aktif serta halaman penghapusan. Penanggung jawab backend memverifikasi dengan fixture dan pemilik produk sebelum modul terkait dirilis. Selama belum terjawab gunakan mock, jangan membuat klaim kepemilikan berbasis kecocokan email saja, memalsukan QR atau mengganti program otomatis.

## 9. Tambahan desain v1.1 • Target mingguan dan Workout Library

**Status** Usulan dari prototype interaktif. Belum terhubung ke Laravel. Pertahankan definisi kepatuhan program L6 secara terpisah. Target personal dapat tercapai sebelum program selesai.

- **G1** Beranda menampilkan jarak aktual, jumlah sesi lari selesai dan jumlah gerakan unik minggu ini. Setiap metrik punya cincin, angka, satuan, label dan tanda tercapai. Detail menampilkan sisa, persentase, riwayat dan editor. Progres visual dibatasi 100%, angka aktual tetap dapat melebihi target. Tampilkan perayaan ketika status berubah dari belum tercapai menjadi tercapai setelah pencatatan. Jangan mengirim hadiah atau poin.
- **G2** Ruang lingkup waktu mengikuti Senin–Minggu dalam zona akun. Tanggal demo 4–10 Januari 2027. Contoh 10 km, 2 sesi, 3 gerakan adalah data simulasi. Saat produksi beri pilihan melewati target dan sesuaikan batas dengan ketersediaan konten. Pembaruan target tidak mengubah data historis. Jarak hanya dari catatan yang dikonfirmasi atau aktivitas yang ditautkan, satu aktivitas satu sumber.
- **W1** Masuk dari Beranda, Latihan atau Profil. Cari berdasarkan nama, area otot atau tipe. Filter Semua, Strength, Mobilitas dan Favorit. Halaman detail memuat loop, jeda, kecepatan setengah, simpan favorit, uraian, jumlah set, aksi selesai dan ekspor GIF. Hormati preferensi pengurangan gerak. Tampilkan instruksi teks saat media gagal. Detail demonstrasi dalam motion.js menggunakan ilustrasi Canvas asli dan gifshot.js dari proyek. Untuk Expo, render aset versi final sebelumnya agar HP tidak perlu mengonversi setiap frame.
- **W2** Simpan hanya setelah seluruh set dikonfirmasi. Hitung satu kali per ID gerakan per minggu. Simpan pengulangan sebagai riwayat terpisah tanpa menambah capaian gerakan unik. Gerakan tidak menambah sesi lari, jarak atau kepatuhan program. Sebelum rilis, minta pelatih memeriksa teknik, instruksi, repetisi dan kelayakan konten termasuk bila menggunakan video AI. Catat versi, asal media dan hak penggunaan.
- **B9** Audit MasterWorkout, CustomWorkout dan data profil lebih dahulu. Petakan katalog, favorit, target mingguan, log aktual, serta agregat per akun. Perluas B7 dengan jarak aktual opsional yang tervalidasi. Usulan GET /workouts, PUT /me/workouts/{id}/favorite dengan boolean, POST /me/workout-logs dengan workout_id, sets, completed_at dan kunci idempotensi, GET/PUT /me/weekly-goals dengan week_start, timezone, target dan capaian hasil hitung server. PUT tidak menerima angka capaian dari klien. Cegah duplikasi antar perangkat.
- **QA15** Ubah target, cek batas input, capai dua target dalam satu sesi dan verifikasi setelah sinkronisasi. Ulangi transaksi, periksa pergantian minggu dan akun. Pastikan sesi selesai tanpa jarak aktual tidak menambah kilometer.
- **QA16** Cari squat, favoritkan, jeda, ubah kecepatan, buka GIF, selesaikan dua set dan ulangi gerakan. Capaian unik bertambah sekali. Periksa kondisi tanpa hasil, media gagal, mode gelap dan ukuran 360 dp. Demo menyimpan data hanya dalam memori selama halaman terbuka.

## 10. Arah produk v2 dan rencana rilis

**Keputusan produk per 30 Desember 2026.** Fokus pada pelari Indonesia yang ingin menuntaskan race pertama atau berlatih konsisten bersama orang lain. Hipotesis utama adalah pelari kembali karena tahu apa yang harus dilakukan hari ini, bisa mengubah rencana saat berhalangan, dan punya teman satu tujuan. Prioritaskan hasil latihan dan hubungan sosial di atas waktu layar. Aplikasi tetap berguna tanpa jam, sponsor atau donasi.

| Pilar | Pekerjaan yang ingin diselesaikan | Aksi berikutnya |
|---|---|---|
| Train | Menyiapkan jadwal yang cocok dengan kemampuan dan waktu | Ikuti sesi, sinkronkan atau atur ulang |
| Achieve | Menyiapkan diri sampai hari lomba dan melihat hasil | Pilih race, tinjau target atau buka tiket |
| Connect | Menemukan kelompok yang cocok tanpa membagikan posisi pribadi | Temukan sesi, ajukan ikut, koordinasi |
| Earn | Menemukan peluang reward yang syarat dan nilainya jelas | Lihat kelayakan, ikuti, klaim |
| Give | Mendukung perjalanan sosial meskipun tinggal di kota lain | Ikut etape, jadi relawan atau donasi ke mitra |

**Prioritas rilis**. P0 pada bagian 3–8 mengikat beta publik, bukan definisi selesai untuk tiap iterasi internal. ID di bawah melengkapi, dan bila bertentangan menggantikan, ketentuan lama. Satu iterasi boleh memakai fixture dengan label jelas. Setiap rilis ke pengguna wajib menyembunyikan fitur yang belum siap. Lihat ../mobile/README.md untuk cakupan build saat ini.

| Milestone | Keluarannya | Batas kelulusan |
|---|---|---|
| M0 • Uji internal | Expo Android dan web. Welcome, eksplorasi tamu, target race, sesi, progres lokal, Run Connect, tantangan dua hari dan contoh Run for Good | Peserta dapat mencapai aksi pertama tanpa bantuan, status konsisten setelah refresh, tidak ada uang atau permintaan gabung nyata |
| M1 • Beta inti | A1–N1, G1–G2, W1–W2, O1–O3, RC1–RC3, TR1–TR3, AC1. Garmin hanya bila izin dan tes lulus | QA01–16 dan QA17–20. Pengguna tanpa jam tetap bisa menuntaskan program |
| M2 • Komunitas | AC2, ER1–ER2, SO1–SO2, WT1, kegiatan sosial dan sponsor dengan batas anggaran | Pilot satu kota, QA21–23, uji ulang akses data, denyut GPS dan biaya reward |
| M3 • Donasi | SO3–SO5, mitra penyelenggara dan pelaporan | QA24–26, perjanjian, izin, pembayaran dan penyaluran terverifikasi. Jangan menerima dana pada M0–M2 |

### 10.1 Pengalaman awal dan penggunaan berulang

- **O1** Splash hanya saat aset dan sesi dimuat. Welcome memberi opsi persiapan race, bangun kebiasaan, cari teman, atau jelajahi. Login setelah ada manfaat untuk disimpan. Pengguna lama langsung ke tujuan asal. Deep link event dan campaign tidak wajib melewati pertanyaan latihan. Pengguna tanpa login dapat meninjau info publik dan agenda contoh.
- **O2** Pilih target, hari yang tersedia, pengalaman dan catatan waktu jika ada. Izinkan “Belum tahu”. Arahkan pemula ke alur screening yang sesuai, jangan mengarang PB. Pertanyaan yang tidak mengubah hasil dihilangkan. Data event terpilih mengisi target dan tanggal, tetap bisa diedit. Preview mendahului login. Draf tetap ada bila kembali dari login, pembatalan atau jaringan terputus.
- **O3** Beranda hanya satu aksi dominan. Prioritas hari lomba dan tiket sah, pembayaran segera berakhir, sesi hari ini, rekap setelah selesai, lalu ajakan memilih target. Hari istirahat tidak dihitung gagal. Tampilkan satu rekomendasi sesi bersama yang cocok, tanpa mengharuskan ikut. Pengguna tanpa program bisa langsung mencari teman.
- **TR1** Saat melewatkan sesi tawarkan lihat perubahan, geser, lewati atau lanjut. Preview membandingkan jadwal lama dan baru. Terapkan setelah konfirmasi tanpa menumpuk sesi intensitas tinggi. Backend generator menjadi sumber keputusan. Sinkronisasi harus menghormati versi jadwal dan menghindari duplikasi.
- **TR2** Hubungkan Garmin dengan consent per izin. Integrasikan GarminService::syncEnrollment, syncSelfCoaching dan ingestActivityWebhook melalui adapter privat. Tampilkan belum terhubung, tersambung tanpa izin tulis, terkirim ke Connect, gagal sebagian, waktu terakhir dan coba lagi. Bedakan sukses di Connect dari sukses di jam. Pada penggantian program, tangani hanya sesi mendatang milik RL. Putus koneksi menghentikan pengiriman berikutnya. Jika Training API tidak tersedia, tampilkan kalender/ICS tanpa menjanjikan workout di jam.
- **TR3** Pustaka mendukung ilustrasi pemanasan, drill, easy, cepat dan recovery dari docs/motion.js. Pisahkan pratinjau animasi dari completion. Konten tervalidasi dan berlisensi, video dengan poster dan teks alternatif, jeda, kontrol 0,5× dan tanpa autoplay bagi pengguna yang mengurangi gerak. Sesi lari tidak menambah jumlah gerakan strength.
- **AC1** Riwayat privat dengan asal manual, Garmin atau layanan yang diizinkan. Jarak, durasi dan pace berasal dari data nyata. Tanpa koordinat tidak ada rute, tanpa split tidak ada interpolasi. Impor ganda dipadankan sebelum agregasi. Tampilkan konflik untuk dikonfirmasi. Jangan menghitung satu hasil beberapa kali.
- **AC2** Run menjadi perekam setelah GPS teruji. Izin diminta saat mulai, sediakan mode manual. Mulai, jeda, lanjut, selesai, simpan atau buang dengan konfirmasi. Simpan titik lokal saat offline, pulihkan setelah crash, uji layar mati dan hemat baterai. Peta OSM gaya Positron bersih, atribusi terlihat. Privasi awal hanya saya. Pisahkan trek pribadi dari checkpoint publik. Uji minimal satu lari 30 menit pada dua perangkat Android sebelum membuka flag.

### 10.2 Run Connect

- **RC1** Buka Jelajah → Cari teman atau rekomendasi Beranda. Cari berdasarkan area manual atau lokasi sekali pakai, radius, hari, jarak, pace serta preferensi ramah pemula. Daftar dan peta memakai kueri yang sama. Prioritaskan sesi publik berstatus terbuka yang belum dimulai dan masih tersedia. Jika kosong, tawarkan perluas jarak atau ubah waktu. Peta menampilkan titik kumpul publik, tanpa koordinat pribadi pelari.
- **RC2** Detail memuat penyelenggara, kecocokan, waktu lokal, titik kumpul, kapasitas, aturan dan biaya. Join dengan login → menunggu/diterima/ditolak/batal/penuh. Hanya penyelenggara menyetujui. Validasi ulang kapasitas secara atomik. Batasi chat pada anggota disetujui, hapus akses saat keluar. Sediakan blokir, lapor, batal dan riwayat. Thread komunitas hanya dapat diakses oleh pengguna yang berhak. Sesi berbayar mengikuti mekanisme web setelah pembayaran terverifikasi.
- **RC3** Status siap lari membutuhkan persetujuan dan waktu kedaluwarsa. Kandidat hanya yang memilih ikut, tidak diblokir dan rentang waktunya cocok. Rangking berdasarkan waktu, pace, jarak, kedekatan titik kumpul dan preferensi. Tampilkan alasan kecocokan. Tidak ada lokasi rumah, rute harian atau nomor HP di respons publik. Saat izin ditolak pertahankan area manual.
- **B10** Audit dan perbaiki kesesuaian API v1 dengan RunThread. Model menggunakan creator_id, quota, pace_min, pace_max, is_beginner_friendly dan is_women_friendly. Hindari query user_id pada thread induk, target_pace berbasis LIKE dan women_only yang berbeda arti. Periksa migrasi staging dan klien lama sebelum mengganti kontrak. Buat tes otorisasi sebelum mengaktifkan join/chat di aplikasi.

### 10.3 Campaign, Wallet dan Run for Good

- **ER1** Pisahkan misi sponsor, referral dan pekerjaan berbayar dari kegiatan amal. Tampilkan penerbit, tindakan yang diakui, syarat, periode, kuota tersisa, reward pasti atau bersyarat, waktu klaim dan kanal keberatan. Reservasi tahan pengulangan dan tidak melebihi anggaran. Tidak ada janji uang per km tanpa kontrak sponsor.
- **ER2** Satu aktivitas bisa menambah sejumlah tujuan berbeda bila diizinkan. Cegah hitung ganda untuk tujuan yang sama. Utamakan verifikasi check-in resmi atau data yang diizinkan untuk masing-masing tujuan. Jangan menerbitkan data Strava peserta kepada orang lain. Review syarat setiap sumber sebelum penggunaan komersial. Transaksi mencurigakan masuk review dan bisa diajukan banding.
- **WT1** Saldo personal, poin, voucher dan mutasi terpisah dari dana sosial. Pembayaran dan top-up melalui alur server existing, idempotensi dan rekonsiliasi seperti R3. Tidak pernah menghitung komitmen sponsor sebagai saldo yang dapat ditarik.
- **SO1** Jenis solo, estafet, komunitas atau virtual. Kampanye bergerak dari draf, verifikasi, terbit, berlangsung, jeda, selesai/dibatalkan sampai laporan. Halaman publik tanpa login memuat pelari, tujuan, penerima manfaat, mitra, rute ilustrasi atau terkonfirmasi, tanggal, progres km, update checkpoint dan tombol bagikan. Lokasi publik tertunda atau checkpoint saja. Tampilkan waktu pembaruan. Tim pendukung dengan izin terbatas dapat mengelola jadwal dan pembatalan.
- **SO2** Join the Journey. Pengguna memilih etape terdekat dan peran pelari, volunteer, dokumentasi atau water station. Hubungkan campaign → etape → RunThread. Cegah duplikat dan konflik peran, penuhi RC2. Notifikasi perubahan hanya ke peserta terkait. Dukungan virtual dihitung terpisah dari jarak pelari utama. Kontribusi sponsor = minimum dari batas komitmen dan km sah dikali tarif. Tampilkan terpisah nilai dijanjikan, diterima dan disalurkan.
- **SO3** Verifikasi organisasi berizin, rekening, penerima manfaat, kewenangan, wilayah/periode pengumpulan, tujuan dan bukti yang boleh dipublikasikan. Tunda kampanye bermasalah. Penyedia pembayaran dan pengelolaan dana adalah mitra yang memenuhi syarat. RuangLari tidak menahan donasi dengan escrow tiket, pacer atau RunLink. Utamakan biaya teknologi dibayar sponsor. Jika ada biaya lain, tinjau legal dan kontrak dahulu, ungkap biaya, nominal bersih dan pihak penerima sebelum konfirmasi.
- **SO4** Donatur membuka laman resmi mitra dari URL tepercaya, boleh tampil anonim. Catat hanya status tervalidasi, referensi transaksi mitra dan nominal minimum yang diperlukan. Verifikasi callback serta rekonsiliasi, tangani duplikasi dan refund. Tidak menganggap redirect sebagai pembayaran sukses. Kebijakan saat pelari berhenti, perjalanan ditunda, target tidak tercapai atau penerima berubah wajib dijelaskan sebelum donasi. Tidak menekan pelari untuk melanjutkan perjalanan demi dana.
- **SO5** Mitra menerbitkan bukti penyaluran yang disunting untuk privasi, jumlah bersih, tanggal, tujuan dan laporan akhir. Sediakan laporan penyalahgunaan dan jejak audit. Admin peninjau dan pelaksana penyaluran harus berbeda. Tangguhkan donasi saat izin kedaluwarsa atau laporan disengketakan.

### 10.4 Verifikasi sebelum rilis

| ID | Skenario dan hasil lulus |
|---|---|
| QA17 | Tamu dari Instagram membuka detail, pilih sasaran, lewati pertanyaan opsional, lanjut setelah login. Restart memulihkan target tanpa mengulang welcome |
| QA18 | Jadwal berubah, satu sesi selesai, dua sumber mengirim aktivitas sama. Kalender, target dan riwayat hanya menghitung sekali. Uji izin Garmin ditolak, gagal parsial dan sinkronisasi pada FR165 |
| QA19 | Lokasi ditolak, pilih area manual. Tidak ada sesi privat atau posisi pribadi. Sesi lampau dan penuh tertangani. Dua akun berebut slot terakhir, hanya satu berhasil |
| QA20 | Penyelenggara menyetujui, anggota buka chat, kemudian keluar. Chat ditolak setelah keluar. Akun diblokir tidak muncul kembali |
| QA21 | Mode pesawat, layar mati, jeda dan restart saat merekam. Pulihkan tanpa segmen fiktif atau unggahan ganda. Profil publik tidak menampilkan trek privat |
| QA22 | Klaim ganda, kuota sponsor habis dan pembatalan. Saldo dan batas biaya tetap konsisten. Tidak ada mutasi saat callback tak sah |
| QA23 | Etape pindah waktu, volunteer membatalkan, pengguna virtual ikut. Hitung dukungan, jarak utama dan kontribusi sponsor secara terpisah |
| QA24 | Tolak mitra tanpa dokumen, izin habis dan URL yang tidak disetujui. Tidak ada tombol donasi aktif sebelum persetujuan |
| QA25 | Webhook ganda, refund dan penundaan perjalanan. Rekonsiliasi laporan sama dengan data mitra. Tidak ada penambahan saldo pelari |
| QA26 | Laporan publik menyembunyikan identitas privat. Admin tidak bisa menyetujui penyalurannya sendiri. Sengketa menghentikan donasi baru |

**Validasi kebutuhan.** Pilot 10–15 pelari beragam perangkat. Ukur waktu sampai tindakan pertama, pengguna yang kembali menyelesaikan sesi pada minggu kedua, permintaan bergabung yang menjadi kehadiran terkonfirmasi, dan kampanye yang menghasilkan partisipasi nyata. Catat hambatan dengan wawancara, bukan sekadar jumlah instalasi. Hipotesis M0 layak dilanjutkan bila minimal 8 dari 10 penguji dapat memilih tujuan dan menemukan tindakan berikutnya tanpa bantuan dalam dua menit. Pisahkan semua metrik demo dari produksi.
