# Donasi Resep Nusantara

Donasi pada aplikasi ini merupakan simulasi. Tidak ada payment gateway, QR aktif, pembayaran uang sungguhan, atau penyaluran ke panti asuhan.

## Alur

1. Buka detail resep, lalu pilih donasi.
2. Isi nominal Rp5.000–Rp100.000.000 dan pesan opsional.
3. Periksa ringkasan. Transaksi baru dibuat setelah konfirmasi.
4. Lanjutkan dengan tombol **Simulasikan pembayaran berhasil**, atau batalkan.
5. Buka bukti cetak dan riwayat akun.

Transaksi baru hanya untuk panti asuhan. Riwayat alokasi pembuat resep dari sistem terdahulu tetap tersedia melalui **Donasi → Dukungan resep saya** dan adaptor `creator_donations.php`.

Semua perubahan memerlukan POST dan CSRF. Bukti/riwayat hanya dapat diakses oleh pemilik transaksi. Update pembayaran dibatasi pada status Pending, sehingga pengulangan tidak menciptakan pembayaran kedua. Admin dapat melihat rekap simulasi dengan perhitungan donasi terpisah dari pendapatan toko.

Jalankan `php bin/install.php` untuk migrasi. Struktur lengkap tersedia di `database/schema.sql`; request halaman tidak melakukan perubahan skema.

Dokumentasi lengkap: [README](README.md) dan [audit](docs/AUDIT.md).
