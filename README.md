# Resep Nusantara

Aplikasi berbagi resep dan marketplace bumbu dengan **PHP native, MVC, PDO, dan MySQL**. Tampilan memakai hijau hutan, kuningan, gading, motif Nusantara, foto masakan, dan glassmorphism pada bagian terpilih. Semua halaman aplikasi memerlukan login.


## Memperbarui instalasi yang sudah ada

Dari direktori aplikasi di server, jalankan:

```sh
git pull --ff-only
php bin/update-db.php
```

Perintah PHP memakai konfigurasi database aplikasi, membuat tabel yang belum ada, dan menerapkan migrasi skema yang tertunda. Akun, resep, dan pesanan yang sudah ada dipertahankan, dan perintah dapat dijalankan ulang. Gunakan `bin/install.php` untuk instalasi baru yang databasenya belum dibuat.

## Mengisi data demo marketplace

Jalankan dari direktori aplikasi yang sudah memiliki satu akun admin aktif:

```sh
git pull --ff-only
php bin/update-db.php
php bin/seed-demo.php
```

Seeder menambahkan 8 toko, 10 pelanggan, 15 resep, 26 produk, 72 pesanan, dan 18 pengeluaran simulasi. Riwayat mencakup sekitar tiga bulan, dengan ulasan, resep tersimpan, notifikasi, stok, dan kasus moderasi. Gunakan rentang tiga atau empat bulan di laporan pimpinan untuk melihat seluruh riwayat demo. Data yang sudah ada dipertahankan dan pengisian ulang melewati data yang sudah dipasang.

Simpan kata sandi yang dicetak saat proses pertama selesai. Contoh login baru adalah `demo.sari` untuk penjual dan `demo.nabila` untuk pelanggan. Gunakan akun admin dan pimpinan yang sudah ada untuk melihat moderasi dan laporan. Akun demo baru menggunakan alamat email contoh dan semua riwayat pembayaran, harga, dan stok merupakan simulasi.


## Jalankan lokal

Kebutuhan: PHP 8.1+ (`pdo_mysql`, `mbstring`, `fileinfo`, `gd` dengan WebP), MySQL 8.0+, dan Apache atau PHP development server. `curl` diperlukan untuk tes integrasi. Aplikasi tidak membutuhkan framework, Composer, atau Node untuk dijalankan.

```powershell
php bin/install.php --seed
php bin/upgrade-marketplace.php --apply --demo-accounts
```

Buka http://localhost/resep_nusantara/. Alamat utama langsung membuka login. Koneksi berada di `config/local.php` (contoh: `config/local.example.php`) atau environment `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD`.

`--apply` membuat backup SQL sebelum migrasi. **`--demo-accounts` khusus data pengujian lokal: mengganti username dan sandi akun lama sekali**, mempertahankan ID dan relasinya, lalu menyediakan empat peran. Untuk migrasi tanpa reset akun, hilangkan `--demo-accounts`. Seed hanya mengisi tabel kosong.

| Peran | Username utama | Kata sandi pengujian |
|---|---|---|
| Customer | customer | customer123 |
| Seller | seller | seller123 |
| Admin | admin | admin123 |
| Pimpinan | pimpinan | pimpinan123 |

Akun lokal tambahan `customer2`–`customer5` memakai `customer123`; `seller2`–`seller7` memakai `seller123`. Sandi disimpan sebagai hash. Jumlah akun tambahan mengikuti data lokal; instalasi kosong hanya membuat seller utama dan lima customer.

Server alternatif:

```powershell
php -d upload_max_filesize=50M -d post_max_size=60M -S 127.0.0.1:8000 router.php
```

Apache memerlukan `AllowOverride` dan `mod_rewrite`. Batas unggahan disediakan dalam `.htaccess` untuk mod_php dan `.user.ini` untuk FastCGI. Reload layanan PHP jika konfigurasi FastCGI belum terbaca.

## Empat peran

- **Customer:** jelajah/filter resep, video memasak, favorit, penilaian, komentar/balasan, pasar rempah, halaman toko/produk, keranjang, checkout, pembayaran simulasi, pembatalan sebelum dibayar, dan konfirmasi penerimaan.
- **Seller:** dashboard jelajah resep, nama/deskripsi/kota/kontak/logo/sampul/status toko, resep foto dan video MP4/WebM, produk, relasi bumbu ke resep, restok, penonaktifan, serta pemrosesan/pengiriman item pesanan milik tokonya.
- **Admin:** lima kelompok navigasi: dashboard, kelola resep (termasuk validasi resep/produk dan katalog bumbu), keuangan, pesanan, pengguna. Admin dapat mengubah peran/status/sandi akun dengan perlindungan akses admin terakhir. Donasi dan aktivasi premium dihapus dari aplikasi aktif.
- **Pimpinan:** laporan per periode, transaksi dibayar, penjualan, rata-rata transaksi, seller aktif, pengeluaran, selisih penjualan/pengeluaran, produk terlaris, performa toko, dan ekspor CSV.

Seller dan customer dipisah. Pendaftaran mandiri hanya dapat memilih kedua peran tersebut; admin mengatur peran pengelola. Avatar membuka profil dan logout. Pengaturan ada di bagian bawah sidebar.

## Aturan transaksi dan konten

Resep dan produk seller harus disetujui admin. Perubahan informasi produk atau resep mengembalikannya ke tinjauan. Gambar JPG/PNG/WebP maksimal 5 MB diperiksa MIME/dimensi dan di-encode ulang. Video MP4/WebM maksimal 50 MB diperiksa MIME dan disimpan dengan nama acak; server harus mengizinkan batas tersebut. Video unggahan diprioritaskan atas tautan YouTube. Tidak ada paywall premium.

Rekomendasi detail resep berasal **hanya dari relasi `recipe_products`**, dengan produk pembuat resep diutamakan. Hanya produk disetujui, aktif, milik seller aktif dan toko buka yang ditampilkan. Produk lain tersedia lewat pencarian manual pasar rempah.

Harga dan stok checkout dibaca ulang di dalam transaksi dengan kunci database. Stok direservasi saat checkout dan dikembalikan sekali ketika dibatalkan. `request_key` mencegah pesanan ganda. Identitas seller disimpan pada setiap item; seller lain tidak dapat mengelola atau membaca item toko tersebut. Status pesanan gabungan menjadi Dikirim setelah seluruh item dikirim, lalu customer mengonfirmasi penerimaan.

Pembayaran adalah **simulasi**, belum terhubung payment gateway. Pengeluaran dicatat admin; selisih penjualan/pengeluaran bukan perhitungan laba akuntansi. Pesanan berbayar tidak memiliki alur refund. Tabel donasi/premium lama dipertahankan sebagai arsip agar migrasi tidak menghapus riwayat.

## Struktur

```text
index.php              Front controller
app/routes.php         Rute dan metode HTTP
app/Core/              Router, controller dasar, PDO, error
app/Controllers/       Validasi, otorisasi, alur aplikasi
app/Models/            Katalog, keranjang, transaksi, stok
app/Services/          Penyimpanan media
app/Views/             Layout dan template PHP
static/css/marketplace.css  Desain aktif
static/uploads/        Gambar unggahan
static/videos/         Video unggahan
config/                Konfigurasi privat
database/              Skema, migrasi, seed
bin/                   Installer, migrasi, audit, reset sandi
tests/                 Tes terpisah dari database utama
storage/               Backup, log, hasil QA privat
```

`database/schema.sql` dan `resep_db.sql` menyediakan struktur instalasi baru. Database lama dimigrasikan melalui CLI. SQL aplikasi menggunakan prepared statement. Mutasi hanya POST dengan CSRF. Login dibatasi percobaannya; perubahan sandi/peran dan penonaktifan akun mencabut sesi lama. Direktori internal diblokir dari HTTP.

## Pengujian

Gunakan database terpisah dengan awalan `resep_nusantara_qa_`. Skrip integrasi menolak database utama.

Terminal pertama:

```powershell
$env:DB_NAME='resep_nusantara_qa_marketplace'
php bin/install.php --seed
php bin/upgrade-marketplace.php --apply --demo-accounts
php -d upload_max_filesize=50M -d post_max_size=60M -S 127.0.0.1:8013 router.php
```

Terminal kedua:

```powershell
$env:DB_NAME='resep_nusantara_qa_marketplace'
php tests/marketplace.php http://127.0.0.1:8013
```

Audit database tanpa mutasi: `php bin/audit-marketplace.php`. Pemeriksaan browser: `node tests/marketplace-ui.cjs` dengan Playwright dan Edge tersedia; runtime Node hanya dipakai alat QA. Hasil visual disimpan di `storage/qa/marketplace/`. Catatan verifikasi terbaru: `docs/AUDIT_MARKETPLACE.md`.

Pemulihan email memakai `mail()` dengan `MAIL_FROM`, `APP_URL`, dan transport email server. Tanpa konfigurasi email, pengelola dapat membuat tautan sekali pakai melalui `php bin/reset-password.php email@domain.com`. Backup lokal berada dalam `storage/backups/`.

## Arsip laporan

Laporan Word, PDF, diagram, dan sumber di `output/` serta `docs/report/` dipertahankan sebagai dokumentasi versi sebelumnya. Diagram lama belum menggambarkan empat peran pada revisi marketplace ini. Perintah seed ulang dan audit katalog versi lama tidak dipakai untuk migrasi marketplace.
