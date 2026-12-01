# Migrasi

File SQL bertanggal sebelum peningkatan MVC dipertahankan sebagai riwayat. Untuk instalasi atau peningkatan sekarang, jalankan dari root proyek:

```powershell
php bin/install.php
```

Installer menggunakan `database/schema.sql` dan migrasi aditif `database/migrate.php`. Migrasi tidak dijalankan saat membuka halaman web. Simpan backup sebelum mengubah database pada lingkungan lain.
