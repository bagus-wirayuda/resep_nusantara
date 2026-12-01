# Resep Nusantara

Aplikasi resep berbasis **PHP native, MVC, PDO, dan MySQL**. Tidak membutuhkan framework, Composer, Node, atau layanan frontend untuk dijalankan.

## Menjalankan

Kebutuhan: PHP 8.1+ dengan `pdo_mysql`, `mbstring`, `fileinfo`, dan `gd` (dukungan WebP), serta MySQL 8.0+. Ekstensi `curl` diperlukan untuk pengujian HTTP.

1. Letakkan proyek di web root Laragon/XAMPP.
2. Bila perlu, salin `config/local.example.php` menjadi `config/local.php` dan sesuaikan koneksi. File ini diabaikan Git dan diblokir dari akses web.
3. Jalankan:

   ```powershell
   php bin/install.php
   ```

4. Buka [Resep Nusantara lokal](http://localhost/resep_nusantara/).

Database proyek yang tersedia sudah dimigrasikan. **Akun lama tetap digunakan**; kata sandi plaintext lama diamankan menjadi hash tanpa mengganti sandinya. Ganti sandi yang lemah melalui halaman akun.

Untuk instalasi kosong dengan contoh resep dan produk:

```powershell
php bin/install.php --seed
```

Seed hanya mengisi tabel kosong. Akun admin baru mendapat sandi acak yang ditampilkan sekali di terminal. Tidak ada kredensial admin bawaan dalam SQL. `resep_db.sql` memuat skema instalasi baru; database lama harus dimigrasikan melalui CLI, bukan ditimpa dengan impor ulang.

Server pengembangan alternatif:

```powershell
php -S 127.0.0.1:8000 router.php
```

`router.php` melindungi direktori internal pada PHP development server. Apache menggunakan `.htaccess`; pastikan `mod_rewrite` dan `AllowOverride` aktif. Untuk server lain, terapkan aturan penolakan direktori internal yang setara.

## Struktur

```text
index.php                Front controller
app/routes.php           Daftar rute dan metode HTTP yang diizinkan
app/Core/                Router, controller dasar, PDO, penanganan error
app/Controllers/         Alur request, validasi, otorisasi, dan respons
app/Models/              Kueri katalog, keranjang, transaksi dan stok
app/Services/            Validasi serta penyimpanan unggahan
app/Views/               Template PHP, layout, dan komponen bersama
config/                  Konfigurasi aplikasi
database/                Skema, migrasi aditif, dan seed idempoten
bin/                     Perintah instalasi dan pemulihan akun
static/                  CSS, JavaScript, gambar, serta unggahan
tests/                   Pengujian integrasi HTTP dan database
storage/                 Log dan backup; tidak dapat diakses lewat web
```

Rute menggunakan `index.php?r=recipe&id=1`, sehingga tidak bergantung pada URL rewrite untuk navigasi. File PHP lama menjadi adaptor kecil ke MVC. Tidak ada kueri database atau logika bisnis di adaptor tersebut. Template hanya membaca data yang disiapkan controller.

## Alur yang tersedia

- Katalog publik, pencarian nama/bahan/daerah, kategori, filter durasi, pengurutan, dan paginasi.
- Detail resep publik, daftar bahan yang dapat dicentang, langkah, cetak resep, serta video YouTube atau video lama yang masih tersedia.
- Registrasi, login dengan pembatasan percobaan, profil, perubahan sandi, dan pemulihan memakai token sekali pakai.
- Favorit, penilaian 1–5, komentar, balasan, serta notifikasi.
- Kirim/edit resep, moderasi admin, alasan penolakan, dan poin apresiasi sekali per resep. Edit pengguna harus ditinjau ulang.
- Toko, keranjang, checkout dengan harga dari database, reservasi stok transaksional, pembayaran simulasi, pembatalan, serta pemrosesan pesanan admin.
- Pengajuan produk terkait resep, moderasi produk, penonaktifan produk, pengeluaran, restok, dan riwayat stok.
- Donasi simulasi untuk panti asuhan, tinjauan sebelum transaksi, pembayaran, bukti cetak, riwayat pribadi, dan riwayat dukungan pembuat dari transaksi lama.
- Panel admin dengan ringkasan, resep, tinjauan, produk, pesanan, donasi, keuangan, dan pengguna.

## Pemulihan akun

Penggantian sandi memerlukan sandi saat ini atau token acak yang di-hash, berlaku 30 menit, dan hanya dapat digunakan sekali. Reset membatalkan sesi login lama.

Pengiriman email memakai `mail()` PHP. Untuk mengaktifkannya, konfigurasi transport email di server serta `mail_from` dan `app_url` di konfigurasi. `app_url` harus alamat tepercaya milik aplikasi. Tanpa transport email, pengelola dapat membuat tautan lokal:

```powershell
php bin/reset-password.php email@domain.com
```

Berikan tautan hanya kepada pemilik akun setelah verifikasi identitas. Token tidak ditulis ke log aplikasi. Mengaktifkan form pemulihan tidak otomatis menyediakan layanan email.

## Pengujian

Pengujian **harus memakai database terpisah** dengan nama `resep_nusantara_qa_*`. Skrip menolak database utama. Contoh, pada terminal pertama:

```powershell
$env:DB_NAME='resep_nusantara_qa_check'
php bin/install.php --seed
php -S 127.0.0.1:8001 router.php
```

Pada terminal kedua:

```powershell
$env:DB_NAME='resep_nusantara_qa_check'
php tests/integration.php http://127.0.0.1:8001
```

Hasil pengujian dan batas verifikasi tercatat di [audit](docs/AUDIT.md). Tabel atau akun QA tidak ditambahkan ke database utama.

## Operasional

- `APP_ENV`, `APP_DEBUG`, `APP_BASE_PATH`, `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, dan `MAIL_FROM` dapat diberikan sebagai environment variable proses PHP. `config/local.php` menimpa nilai bawaan; environment variable eksplisit tetap memiliki prioritas tertinggi.
- `APP_DEBUG` hanya aktif jika bernilai `1`. Default tidak menampilkan detail error; lihat `storage/logs/php.log`.
- Gunakan HTTPS dan akun MySQL dengan hak minimum pada deployment. Jalankan migrasi dengan akun yang memiliki hak perubahan skema.
- Hanya `static/uploads` dan `storage/logs` yang membutuhkan hak tulis aplikasi. Unggahan JPG/PNG/WebP dibatasi 5 MB, diperiksa isinya, lalu di-encode ulang menjadi WebP.
- Pesanan yang belum dibayar dapat dibatalkan oleh pemilik atau admin. Stok dikembalikan tepat sekali. Pembatalan pesanan berbayar tidak disediakan karena belum ada alur refund.
- Toko, donasi, dan aktivasi premium adalah **demo**. Aplikasi tidak terhubung ke payment gateway dan tidak menerima atau menyalurkan uang sungguhan.
- Backup kode awal dan snapshot database tersedia secara lokal di `storage/backups/`. Backup database dibuat setelah migrasi aditif awal; waktu memasak mentah tetap disimpan dalam `legacy_waktu_memasak` bila berasal dari skema lama.

Foto baru dan prompt pembuatannya tercatat di [aset visual](docs/ASSETS.md). Unggahan lama tetap dipertahankan.

## Navigasi akun

Anggota masuk ke `dashboard` dengan tiga kelompok sidebar: Dashboard (Resep saya dan Favorit), Belanja (Bumbu instan, Keranjang, Pesanan saya), dan Penjualan (Pesanan masuk, Produk saya). Admin memiliki Dashboard, Kelola resep, Keuangan, Pesanan, dan Pengguna. Validasi resep, validasi produk, dan produk bumbu berada di Kelola resep; Donasi berada di Keuangan.

Avatar membuka profil dan tombol Keluar. Pengaturan berada di bawah sidebar. Halaman `seller/orders` memfilter setiap item berdasarkan identitas penjual saat checkout, dengan fallback pemilik produk untuk data lama. Total hanya menjumlahkan item penjual tersebut dan alamat baru ditampilkan sesudah pembayaran Paid. Status pemenuhan masih dikelola admin. Produk saya menampilkan produk terbit milik akun dan pengajuannya.

Laporan terbaru tersedia di `output/Laporan_Alur_Resep_Nusantara_Revisi_Diagram.docx`. Gambar revisi PNG dan SVG tersedia dalam `output/Diagram_Resep_Nusantara_Revisi.zip`. Laporan berisi alur aplikasi, flowchart, ERD Chen per modul, diagram konteks, DFD level satu, flowmap, use case, flowgraph checkout, matriks ketetanggaan, dan matriks hak akses.

Sumber laporan berada di `docs/report/`. Jalankan `refined_diagrams.py`, lalu `render_diagrams.cjs`, kemudian `build_report.py Laporan_Alur_Resep_Nusantara_Revisi_Diagram.docx` dengan runtime Python dan Node yang tersedia. `refined_diagrams.py` memeriksa benturan bentuk, teks, serta jalur sebelum menghasilkan SVG; semua konektor menggunakan ruas horizontal dan vertikal. `render_report.py Laporan_Alur_Resep_Nusantara_Revisi_Diagram.docx` mengekspor melalui Microsoft Word di Windows dan menghasilkan PNG halaman untuk pemeriksaan tata letak. Jalankan `package_diagrams.py` untuk memeriksa dan mengemas sembilan diagram revisi. `diagrams.py` merupakan sumber diagram versi awal; gunakan generator revisi untuk flowchart, ERD, dan DFD terbaru.

## Katalog besar dan struktur database

Struktur aktual MySQL diekspor ke `database/exports/resep_db_structure.sql`. Pengisian 1 Desember 2026 berisi satu admin yang dipertahankan, 10 akun anggota contoh, 10 resep terbit, serta 120 produk: 60 bumbu instan, 20 sambal, 12 bumbu dasar, 20 rempah, dan 8 pelengkap dapur. Harga dan akun merupakan data contoh lokal. Setiap produk memiliki ilustrasi kemasan SVG, pemilik, harga, stok, dan satu mutasi stok awal; 94 relasi menghubungkan produk yang relevan dengan resep. Riwayat transaksi, donasi, komentar, dan favorit lama dikosongkan.

Katalog toko memuat 24 produk per halaman. Pencarian menghitung hasil dan mempertahankan kata kunci saat berpindah halaman. Fixture berada di `database/catalog-data.php`. Perintah `php bin/reset-demo-catalog.php` hanya menyiapkan ilustrasi dan menampilkan rencana; penggantian data memerlukan `--apply` serta `--backup` yang menunjuk SQL lengkap. Skrip memakai transaksi dengan pemeriksaan hasil sebelum commit, mempertahankan kata sandi admin, dan mencabut sesi lama. Jangan memakai skrip ini untuk mempertahankan transaksi berjalan.

Backup tepat sebelum penggantian tersedia di `storage/backups/database-before-bulk-final-20261201-135530/resep_db_full.sql`. Rincian hasil dan akses akun baru tersimpan di `storage/seeding/resep_db-20261201-135536/`; folder tersebut dilindungi dari akses HTTP. `php bin/audit-catalog.php http://localhost/resep_nusantara` memeriksa jumlah data, relasi, stok, aset, dan pembagian halaman tanpa membuat pesanan.

## Katalog besar dan struktur database

Struktur aktual MySQL diekspor ke `database/exports/resep_db_structure.sql`. Pengisian 1 Desember 2026 berisi satu admin yang dipertahankan, 10 akun anggota contoh, 10 resep terbit, serta 120 produk: 60 bumbu instan, 20 sambal, 12 bumbu dasar, 20 rempah, dan 8 pelengkap dapur. Harga dan akun merupakan data contoh lokal. Setiap produk memiliki ilustrasi kemasan SVG, pemilik, harga, stok, dan satu mutasi stok awal; 94 relasi menghubungkan produk yang relevan dengan resep. Riwayat transaksi, donasi, komentar, dan favorit lama dikosongkan.

Katalog toko memuat 24 produk per halaman. Pencarian menghitung hasil dan mempertahankan kata kunci saat berpindah halaman. Fixture berada di `database/catalog-data.php`. Perintah `php bin/reset-demo-catalog.php` hanya menyiapkan ilustrasi dan menampilkan rencana; penggantian data memerlukan `--apply` serta `--backup` yang menunjuk SQL lengkap. Skrip memakai transaksi dengan pemeriksaan hasil sebelum commit, mempertahankan kata sandi admin, dan mencabut sesi lama. Jangan memakai skrip ini untuk mempertahankan transaksi berjalan.

Backup tepat sebelum penggantian tersedia di `storage/backups/database-before-bulk-final-20261201-135530/resep_db_full.sql`. Rincian hasil dan akses akun baru tersimpan di `storage/seeding/resep_db-20261201-135536/`; folder tersebut dilindungi dari akses HTTP. `php bin/audit-catalog.php http://localhost/resep_nusantara` memeriksa jumlah data, relasi, stok, aset, dan pembagian halaman tanpa membuat pesanan.

