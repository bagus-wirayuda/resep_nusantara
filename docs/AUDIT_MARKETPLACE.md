# Audit marketplace empat peran

Tanggal: 6 Desember 2026 (Asia/Makassar). Revisi diterapkan pada repository dan database lokal, dengan PHP native MVC dan MySQL tetap digunakan.

## Hasil perubahan

- Empat peran: customer, seller, admin, pimpinan. Router memeriksa sesi, status aktif, versi autentikasi, peran, metode HTTP, dan CSRF.
- Halaman utama mengarahkan pengunjung ke login. Tidak ada katalog/resep publik.
- Desain baru: hijau hutan, kuningan, gading, motif Nusantara pada sidebar, foto masakan, header kaca, formulir login baru, kartu resep/produk, dan tampilan ponsel.
- Seller memiliki profil toko, logo/sampul, deskripsi/kontak/kota/status buka, resep foto/video, produk, stok, relasi resep, dan pengiriman per item miliknya.
- Resep dan perubahan produk seller masuk tinjauan admin. Status/reason penolakan terlihat oleh seller.
- Rekomendasi bumbu hanya memakai relasi eksplisit resep–produk. Produk tidak terkait tidak menjadi rekomendasi otomatis. Produk pembuat resep didahulukan.
- Produk dapat dibaca pada halaman detail, dibeli sesuai kuantitas, dan ditelusuri melalui profil toko.
- Checkout memakai harga/stok database, transaksi, urutan kunci produk, kunci akun, dan request key. Produk yang tidak tersedia dibersihkan dari keranjang dengan pemberitahuan.
- Identitas seller disimpan pada item pesanan. Tiap seller hanya melihat dan memproses item tokonya. Status gabungan menunggu seluruh pengiriman sebelum dapat dikonfirmasi customer.
- Pimpinan memperoleh filter tanggal, penjualan dibayar, performa toko, produk terlaris, pengeluaran, selisih penjualan/pengeluaran, dan CSV dengan perlindungan formula spreadsheet.
- Admin memiliki lima kelompok menu dan dapat mengatur peran, status, serta sandi akun. Akun admin yang sedang dipakai tidak dapat mencabut aksesnya sendiri. Pergantian peran seller dengan pesanan berbayar berjalan ditolak.
- Donasi/premium beserta tampilan dan handler aktifnya dihapus. Tabel sejarah tetap disimpan.

## Pemeriksaan integrasi

`tests/integration.php` mengarah ke `tests/marketplace.php`. **109 pemeriksaan lulus** pada database terpisah `resep_nusantara_qa_marketplace` menggunakan server PHP 8.5.8 lokal.

Cakupan mencakup pintu login, empat akun/peran, pembatasan akses silang, halaman tiap peran, CSRF, metode logout, larangan mendaftar sebagai admin, profil toko, pendaftaran seller, unggah foto dan WebM sungguhan, penolakan video palsu, moderasi resep/produk, favorit idempoten, penilaian, escape komentar, produk/toko, relasi rekomendasi, kepemilikan produk/restok, checkout lintas toko, snapshot seller, reservasi stok, request key ganda, pembayaran ulang, isolasi pemenuhan seller, agregasi pengiriman, penerimaan customer, pengembalian stok satu kali, isolasi pesanan customer, toko tutup, pembersihan keranjang, laporan tanggal, CSV, formula injection, pencabutan sesi, dan perlindungan jalur internal.

Hasil lokal: `storage/qa/marketplace/integration-results.txt`. Fixture WebM di `tests/fixtures/cooking.webm` dibuat dari rekaman canvas lokal untuk menguji unggahan MIME video sebenarnya.

## Pemeriksaan browser

Playwright dengan Microsoft Edge headless pada Apache/PHP lokal: **25 halaman/detail berhasil**, empat peran, tanpa error JavaScript/console yang tercatat. Halaman utama diverifikasi membuka login. Viewport desktop 1440×1000 serta ponsel 390×844 dan 320×750 diperiksa. Tidak ditemukan halaman melebar horizontal pada rute yang diuji. Menu ponsel dan tombol Escape berhasil.

Screenshot login, katalog, resep, produk, seller, admin, pimpinan, dan ponsel ada di `storage/qa/marketplace/`. Manifest: `ui-results.json`.

## Pemeriksaan PHP dan database

- 63 berkas PHP diperiksa menggunakan PHP 8.1.10: nol kesalahan sintaks. Halaman browser berjalan di Apache dengan modul PHP 8.1.
- Installer/migrasi berhasil di database utama dan QA, termasuk pengulangan migrasi tanpa duplikasi toko.
- Audit utama `bin/audit-marketplace.php`: tujuh pemeriksaan lulus (peran, admin aktif, toko seller, pemilik produk, stok/harga, total pesanan, tanggal pembayaran).
- Database utama: 1 admin, 1 pimpinan, 5 customer, 7 seller, 7 toko, 120 produk, 11 resep. Konten/transaksi lama dipertahankan.
- `database/schema.sql` dan `resep_db.sql` diperbarui. Seed ulang anggota versi lama diblokir setelah migrasi empat peran; `bin/audit-catalog.php` mengarah ke audit baru.
- Kode sebelum perubahan: `storage/backups/code-before-marketplace-20261206.zip`. Backup SQL sebelum perubahan akun/skema: `storage/backups/marketplace-20261206-184704/database.sql`.

## Batas implementasi

Pembayaran masih simulasi, belum memakai payment gateway. Pengiriman dicatat sebagai status tanpa integrasi kurir/resi otomatis. Refund pesanan berbayar belum disediakan. Laporan selisih penjualan/pengeluaran bukan laporan laba akuntansi. Pengiriman pemulihan sandi memerlukan konfigurasi email server. Pemeriksaan transaksi dilakukan berurutan dengan kunci database dan uji pengulangan; pengujian beban atau konkurensi besar belum dilakukan. Browser yang diperiksa adalah Edge; Safari/Firefox belum diperiksa.

Laporan Word/diagram lama tetap diarsipkan dan belum diperbarui untuk alur empat peran. Tidak ada push GitHub atau deployment hosting pada pengerjaan ini.
