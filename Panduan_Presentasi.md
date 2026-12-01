# Panduan demonstrasi Resep Nusantara

## Inti aplikasi

Platform resep Nusantara dengan PHP native, arsitektur MVC, MySQL, dan frontend CSS/JavaScript lokal. Website mengutamakan pencarian resep, pengalaman memasak, kontribusi komunitas, serta moderasi.

## Urutan demonstrasi

1. Buka katalog sebagai tamu. Cari bahan, pilih kategori/durasi, lalu buka resep.
2. Tunjukkan bahan yang bisa dicentang, langkah, resep terkait, dan cetak.
3. Masuk sebagai anggota. Simpan favorit, beri nilai, tulis komentar, dan balas.
4. Bagikan resep baru. Tunjukkan status Menunggu di Dapur saya.
5. Masuk sebagai admin. Tinjau resep, setujui/tolak dengan alasan, lalu periksa notifikasi anggota dan poin apresiasi.
6. Tunjukkan toko: keranjang, checkout, pembayaran simulasi, riwayat, dan perubahan status pesanan admin.
7. Catat restok/pengeluaran dan periksa riwayat stok.
8. Tunjukkan donasi simulasi dengan langkah tinjauan dan bukti transaksi.
9. Jelaskan profil, penggantian sandi dengan verifikasi, dan pemulihan token sekali pakai.

## Hal teknis yang dapat dijelaskan

- `index.php` menerima request; `app/routes.php` memilih controller berdasarkan rute dan metode HTTP.
- Controller memvalidasi input dan akses; model menangani katalog serta transaksi; view hanya merender data.
- Prepared statement PDO, CSRF, escaping HTML, hashing sandi, throttling login, dan validasi isi unggahan.
- Checkout mengunci stok dalam transaksi, mengambil harga dari database, dan memakai key unik untuk mencegah pesanan ganda.
- Migrasi CLI mempertahankan data lama; file endpoint lama hanya menjadi adaptor ke MVC.
- Pengujian integrasi memakai database QA terpisah dan mencakup alur utama serta akses antar pengguna.

## Batas demonstrasi

Pembayaran toko, donasi, dan premium adalah demo tanpa uang sungguhan. Email pemulihan memerlukan konfigurasi mail server. Jangan menyatakan adanya gateway, pengiriman barang, refund, atau penyaluran donasi nyata.

Lihat [README](README.md) untuk instalasi dan [audit](docs/AUDIT.md) untuk hasil verifikasi.
