# Aset visual

Dibuat menggunakan **ImageGen built-in**, kemudian disalin ke repository. Gambar unggahan lama tetap dipertahankan. Seluruh aset runtime dilayani lokal.

| Aset | Lokasi | Penggunaan |
|---|---|---|
| Foto rendang | `static/images/rendang-editorial.webp` | Hero dan halaman autentikasi |
| Foto cobek dan daun jeruk | `static/images/admin-cobek.webp` | Latar dashboard admin |
| Foto rempah | `static/images/rempah-editorial.webp` | Pasar Rempah dan fallback gambar |
| Atlas enam foto makanan | `static/images/recipe-atlas.png` | Foto resep pada seed instalasi baru; panel ditampilkan melalui CSS |
| Foto rendang lama | `static/images/recipes/rendang.jpg` | Seed resep rendang, disalin dari aset yang telah tersedia |
| Foto tumpeng | `static/images/recipes/tumpeng.png` | Seed resep tumpeng, salinan foto utama |
| Foto produk contoh | `static/images/recipes/bumbu-rendang.webp`, `bumbu-soto.webp`, `sambal.webp` | Katalog Pasar Rempah |
| Favicon | `static/images/favicon.svg` | Identitas situs |

## Prompt foto tumpeng untuk resep

> Use case: photorealistic-natural. Asset type: hero food photograph for an Indonesian recipes website. A beautifully appetizing authentic Indonesian nasi tumpeng feast on a banana leaf and a round woven bamboo serving tray: small cone of turmeric yellow rice, chicken, fried tempeh, urap vegetables, sambal and cucumber, with a small ceramic bowl of rich dark beef rendang nearby. Natural editorial food photography shot from a 45 degree overhead angle, casually imperfect and tactile, warm window light, deep forest green linen on a dark wooden table, a few red chillies and lime. Rich but realistic colors, beautiful food details, artisanal contemporary Indonesian cookbook aesthetic. Landscape composition 3:2. Food fills composition. No people, no writing, no graphics, no watermark.

## Prompt atlas resep

> A 3-column by 2-row atlas of six independent square food photographs with no gutters, no borders, no text. Top left Indonesian nasi goreng with a fried egg; top middle soto ayam yellow chicken broth with half boiled egg; top right satay ayam skewers with peanut sauce; bottom left green klepon rice balls with shredded coconut; bottom middle gado-gado vegetables and tofu with peanut sauce; bottom right clear glass of wedang jahe ginger tea. Natural authentic editorial Indonesian cookbook photography, warm daylight, ceramic plates and dark wood tables, appetizing tactile detail, no people or writing, equal rectangular panels touching exactly, landscape 3:2 image.

## Gambar dan video data demo

- Foto kemasan Bamboe diambil dari [katalog produk Blibli](https://www.blibli.com/jual/bumbu-bamboe-all-varian) dan dipotong dari [foto kemasan](https://www.static-src.com/wcsstore/Indraprastha/images/catalog/full/catalog-image/109/MTA-116868439/brd-44261_bumbu-instan-bamboe-all-varian-1-pcs_full01-eccf9a96.jpg).
- Foto Desaku dan Ladaku dipotong dari [foto kemasan pengecer di Shopee](https://down-id.img.susercontent.com/file/id-11134207-8224p-mh77nsw90h7196). Rujukan merek dan jenis rempah tersedia di [katalog Motasa Indonesia](https://www.motasaindonesia.com/products.php).
- Foto masakan dan rempah curah tambahan dibuat menggunakan ImageGen. Berkas WebP disimpan bersama aplikasi di `static/images/recipes`.
- ID video YouTube dan kecocokannya dengan hidangan dicatat di `database/demo-marketplace.php`. Video ditampilkan melalui pemutar YouTube dengan tautan ke halaman video aslinya.

Nama merek dan kemasan tampil sebagai referensi katalog demo. Harga, stok, toko, dan transaksi di aplikasi adalah simulasi.
