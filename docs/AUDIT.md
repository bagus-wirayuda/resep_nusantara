# Audit peningkatan Resep Nusantara

Audit dilakukan 30 November–1 Desember 2026, waktu Asia/Makassar. Pengerjaan diterapkan pada repository lokal; tidak ada deployment ke hosting eksternal.

## Hasil arsitektur

PHP native dan MySQL dipertahankan. Seluruh endpoint lama sekarang masuk melalui front controller, daftar rute eksplisit, controller, model, dan template terpisah. Koneksi menggunakan PDO dengan prepared statement native. Pembuatan/perubahan tabel dipindahkan dari request halaman ke installer CLI.

## Temuan dan perbaikan

| Temuan awal | Dampak | Perbaikan |
|---|---|---|
| Reset sandi hanya membutuhkan username/email | Pengambilalihan akun | Token acak 256 bit, hash token, kedaluwarsa 30 menit, sekali pakai, serta pencabutan sesi lama |
| Sejumlah perubahan memakai GET atau tanpa CSRF | Permintaan palsu dan perubahan tanpa sengaja | Rute mutasi hanya POST; verifikasi token terpusat, termasuk logout |
| Kredensial plaintext pada SQL contoh dan fallback login | Kebocoran sandi | Seed baru memakai sandi acak ter-hash; migrasi mengamankan sandi lama; fallback plaintext dihapus |
| Peran/premium hanya dipercaya dari sesi | Status akses dapat basi | Akun dibaca ulang dari database setiap request; versi autentikasi memvalidasi sesi |
| Unggahan diperiksa hanya dari ekstensi | File berbahaya atau file palsu | Pemeriksaan MIME/ukuran/dimensi, nama acak, encode ulang WebP, larangan eksekusi di direktori unggahan |
| Kueri, markup, dan mutasi bercampur pada halaman | Sulit dipelihara dan rentan error | MVC, helper bersama, log error privat, serta penanganan 400/403/404/405/419/429/500 |
| Referensi tabel/kolom tidak konsisten dengan SQL repository | Halaman admin dan transaksi dapat gagal | Skema lengkap, migrasi aditif, kompatibilitas kolom transaksi/poin lama, installer idempoten |
| Durasi resep lama berupa teks bebas | Filter dan pengurutan salah | Normalisasi ke menit; teks asli disimpan di `legacy_waktu_memasak` |
| Satu resep terbit hanya berisi bahan/langkah percobaan | Konten tidak layak di katalog | Dikembalikan ke status Pending dan pemilik diberi notifikasi; data tidak dihapus |
| Detail resep mewajibkan login | Pengunjung sulit menilai isi situs | Detail publik; login untuk interaksi dan akses pribadi |
| Toko hanya tersedia sebagian di admin | Produk/pesanan tidak memiliki alur lengkap | Katalog, keranjang, checkout, status pesanan, pembatalan, moderasi produk, restok dan ledger |
| Tidak ada jaminan stok pada transaksi bersamaan | Stok terjual melebihi ketersediaan | Transaksi InnoDB, row lock, harga dari database, key checkout unik, pengembalian stok sekali saat pembatalan |
| Aktivasi premium mengklaim pembayaran berhasil tanpa gateway | Informasi pembayaran menyesatkan | Aktivasi diberi label demo tanpa penagihan atau langganan berbayar |
| URL aset admin dibentuk dari direktori halaman | Gambar/CSS berisiko salah alamat | Helper path berbasis root aplikasi untuk root dan adaptor admin |
| Desain dan teks tidak konsisten | Tampilan padat dan alur kurang jelas | CSS/JS lokal, komponen bersama, navigasi singkat, tampilan responsif, empty state, serta label form ringkas |

## Penilaian fitur

| Area | Penilaian hasil |
|---|---|
| Katalog dan penemuan resep | Lengkap untuk kebutuhan situs resep; pencarian bahan, filter durasi/daerah, pengurutan, dan paginasi ditambahkan |
| Pengalaman memasak | Checklist bahan tersimpan per sesi browser, langkah, cetak, serta rekomendasi resep terkait |
| Komunitas | Favorit idempoten, satu rating per pengguna/resep, komentar/balasan dengan pemeriksaan kepemilikan |
| Kontribusi | Kirim/edit resep, tinjauan ulang saat perubahan, alasan penolakan dan notifikasi |
| Poin | Saldo dan histori lama dipertahankan; apresiasi persetujuan resep diberikan satu kali |
| Toko | Alur demo end-to-end tersedia, termasuk perubahan status admin dan stok transaksional |
| Donasi | Simulasi end-to-end dan histori pribadi; alokasi pembuat resep lama tetap dapat dibaca |
| Admin | Ringkasan dan navigasi konsisten ke semua modul utama |
| Akun | Validasi, hashing, throttling login, profil, ganti sandi, pemulihan token dan invalidasi sesi |

## Verifikasi

- 107 pemeriksaan integrasi HTTP/database pada instalasi baru dan salinan struktur database lama. Data pengujian ditempatkan di database `resep_nusantara_qa_*`, terpisah dari database utama.
- Cakupan: halaman publik/member/admin, input array dan kata kunci SQL, metode HTTP, CSRF, pemisahan akses, favorit berulang, rating, XSS komentar, balasan, unggahan valid/palsu, submit/edit/hapus resep, moderasi dan poin satu kali, produk, checkout, reservasi/pengembalian stok, pembayaran berulang, privasi transaksi, restok/pengeluaran, serta reset sandi dan pencabutan sesi.
- Pemeriksaan sintaks seluruh PHP dan JavaScript lokal.
- Pemeriksaan browser desktop dan viewport ponsel: katalog, pencarian, detail, navigasi, akun dan admin. Tidak ada gambar rusak atau overflow horizontal pada halaman yang diperiksa.
- Akses HTTP ke `app`, `storage/backups`, SQL, tests, dan `.htaccess` menghasilkan 403 pada Apache lokal.
- Installer dijalankan ulang untuk memverifikasi migrasi idempoten.

## Batas dan tindak lanjut operasional

1. Pembayaran toko/donasi/premium tetap simulasi; tidak ada gateway, settlement, pengiriman fisik, refund, atau penyaluran uang. Label ini dipertahankan pada alur terkait.
2. Email pemulihan membutuhkan transport email server dan konfigurasi pengirim/alamat aplikasi. Pengiriman email eksternal belum diverifikasi; CLI pemulihan tersedia.
3. Uji konkurensi beban tinggi belum dilakukan. Kunci baris dan transaksi sudah diterapkan dan pengulangan pembayaran/checkout diuji; stress test diperlukan sebelum trafik produksi besar.
4. Reservasi pesanan Pending dipulihkan lewat pembatalan pemilik/admin. Pembersihan otomatis pesanan kedaluwarsa dan integrasi logistik dapat ditambahkan saat toko beralih dari demo ke transaksi nyata.
5. Data resep lama yang kosong durasinya memakai fallback 30 menit. Nilai asli tersimpan untuk peninjauan admin. Asal daerah lama yang belum diisi menggunakan Nusantara, sehingga filter daerah lebih bermanfaat setelah metadata dilengkapi.
6. Isi, kecocokan, dan ketersediaan video pihak ketiga belum diaudit secara editorial; tautan baru dibatasi ke YouTube, dan iframe memakai domain privacy-enhanced.
7. Backup database dibuat setelah migrasi awal yang aditif. Struktur waktu memasak mentah tetap disimpan sebelum normalisasi. Backup bukan pengganti strategi backup server berkala.

Petunjuk instalasi dan operasional tersedia di [README](../README.md).

## Pembaruan navigasi dan laporan 1 Desember 2026

### Pengisian katalog akhir

Struktur aktual 24 tabel diekspor ke `database/exports/resep_db_structure.sql`. Backup awal berhasil dipulihkan ke database QA sebelum uji penggantian. Backup penuh terbaru juga dibuat tepat sebelum penggantian pada database utama. Penggantian memakai DELETE berurutan dengan foreign key tetap aktif, dalam satu transaksi; struktur tabel dan riwayat migrasi dipertahankan.

Hasil utama: 1 admin dengan identitas dan kata sandi tetap, 10 anggota baru, 10 resep terbit, 120 produk aktif, 120 mutasi stok awal, 94 relasi resep dan produk, 10 pengajuan produk yang telah disetujui, serta 10 catatan poin persetujuan. Transaksi, donasi, komentar, favorit, reset sandi, percobaan login, dan data lama lain dikosongkan. Akun QA tidak masuk ke database utama. Pembagian produk: bumbu instan 60, sambal 20, bumbu dasar 12, rempah 20, pelengkap dapur 8.

Audit katalog lolos 206 pemeriksaan pada database QA dan database utama. Seluruh foreign key, pemilik produk, kepemilikan pengajuan, hash sandi, dan kesesuaian stok diperiksa. Lima halaman masing-masing memuat 24 produk tanpa duplikasi, pencarian dan batas nomor halaman diperiksa melalui HTTP, serta 10 detail resep menghasilkan HTTP 200. Regresi aplikasi pada database QA lolos 124 pemeriksaan. File akses akun baru menghasilkan HTTP 403. Pratinjau visual browser pada tahap ini tidak berhasil karena layanan browser tidak merespons; verifikasi halaman memakai HTTP dan pemeriksaan SVG.

- Sidebar anggota memiliki tiga kelompok dan sidebar admin lima kelompok. Navigasi akun horizontal dihapus; avatar menuju profil, logout berada di profil, dan Pengaturan berada di bawah sidebar. Menu ponsel menggunakan tombol dengan `aria-expanded` serta dapat ditutup melalui Escape.
- Dashboard anggota, Pengaturan, daftar produk terbit milik akun, dan Pesanan masuk penjual tersedia. Pesanan campuran difilter per item dengan snapshot `seller_user_id`; pemilik produk hanya menjadi fallback data lama. Total penjual tidak mencakup penjual lain. Alamat penerima tersembunyi sebelum Paid. Pemenuhan pesanan masih dikelola admin.
- Pengujian integrasi akhir: **124 pemeriksaan lolos** pada `resep_nusantara_qa_navigation`, termasuk kepemilikan item pesanan, total per penjual, privasi alamat, serta penggantian kata sandi dan versi sesi melalui Pengaturan. Syntax lint aplikasi dan pengujian lolos dengan PHP 8.1. Data QA tidak dibuat pada database utama.
- Navigasi anggota dan admin diperiksa melalui browser pada desktop dan viewport 390 px tanpa overflow horizontal. Bidang panel akun menggunakan putih solid, sementara motif timbul tetap terlihat pada latar.
- Laporan Word di `output/Laporan_Alur_Resep_Nusantara.docx` terdiri dari 11 halaman. Seluruh halaman dirender melalui Microsoft Word lalu diperiksa sebagai PNG. Dokumen memuat penjelasan alur, flowchart, ERD, DFD konteks dan level satu, flowmap, use case, flowgraph, matriks ketetanggaan, dan matriks hak akses. Gambar diagram tertanam di Word; sumber pembuatnya tersedia di `docs/report/`.

