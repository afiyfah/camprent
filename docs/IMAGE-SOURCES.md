# Sumber gambar CampRent

Gambar pada project awal diambil dari URL Unsplash yang disimpan di database, terutama pada kolom `equipment.image_url` dan `articles.cover_image`. File `pages/home.php`, `pages/equipment.php`, dan `pages/equipment-detail.php` hanya membaca URL tersebut untuk menampilkan gambar; file PHP tersebut tidak menentukan foto produknya.

## Gambar produk setelah pembaruan

| Produk | Sumber foto | URL |
|---|---|---|
| Tenda Dome 4 Orang | Unsplash (foto camping/tenda) | https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?auto=format&fit=crop&w=1200&q=85 |
| Tenda Ultralight 2 Orang | Unsplash (foto camping/tenda) | https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=1200&q=85 |
| Sleeping Bag Polar | Woolworths (foto produk sleeping bag) | https://cdn0.woolworths.media/content/wowproductimages/large/1126034027_1.jpg |
| Matras Camping | ALPS Brands (foto matras foam camping) | https://alpsbrands.com/media/catalog/product/cache/82993b826f53f0c8a273bcbbf13e44d3/c/e/cedar_ridge_foam_mat_large_2023-rolled_2.jpg |
| Kompor Portable Set | South Rim Outfitters (foto portable gas stove) | https://southrimoutfitters.com/cdn/shop/files/SROProducts-20-Portablegasstove.jpg?v=1759710953&width=1946 |
| Lampu Tenda LED | PR Times / Coleman (foto lantern LED di dalam tenda) | https://prtimes.jp/i/32148/79/ogp/d32148-79-536486-0.jpg |
| Paket Camping Starter 2 Orang | The Army & Navy Stores (foto perlengkapan camping) | https://www.thearmynavystores.com/cdn/shop/articles/camping.png?v=1764715586&width=1500 |
| Paket Camping Family 4 Orang | RBK Life (foto tenda dome outdoor) | https://s0.rbk.ru/v6_top_pics/media/img/2/12/346831925508122.webp |

## Sampul artikel

| Artikel | Sumber foto |
|---|---|
| Tips Memilih Tenda untuk Pemula | Unsplash (foto camping/tenda): https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?auto=format&fit=crop&w=1200&q=85 |
| Checklist Alat Camping: Jangan Sampai Tertinggal | The Army & Navy Stores (foto perlengkapan camping): https://www.thearmynavystores.com/cdn/shop/articles/camping.png?v=1764715586&width=1500 |
| Camping Pertama: Etika Menjaga Alam | Unsplash (foto hutan): https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=1200&q=85 |

## File yang diubah

- `database/camprent.sql`: URL gambar pada data awal untuk produk dan artikel diperbarui. Gunakan untuk instalasi database baru.
- `database/phase2_content.sql`: URL sampul artikel pada seed Fase 2 diperbarui.
- `database/update_images.sql`: skrip migrasi untuk database `camprent` yang sudah terlanjur di-import. Skrip ini hanya memperbarui URL gambar dan tidak menghapus data pengguna atau booking.

## Cara menerapkan pada database yang sudah ada

1. Buka `http://localhost/phpmyadmin`.
2. Pilih database `camprent`.
3. Buka tab **SQL**.
4. Buka file `database/update_images.sql`, salin seluruh isinya, lalu tempel ke kotak SQL.
5. Klik **Go/Kirim**.
6. Refresh website dengan `Ctrl + F5`.

Jangan import ulang `camprent.sql` pada database yang sudah berisi data pengujian, karena file seed utama dapat membuat ulang tabel dan menghapus data lama.

## Catatan lisensi dan hosting

URL gambar tetap mengarah ke situs penyedia masing-masing, jadi koneksi internet diperlukan saat gambar dimuat. Untuk penggunaan publik/produksi, pastikan syarat lisensi dan izin hotlink dari masing-masing penyedia dipenuhi. Jika ingin sepenuhnya mandiri, unduh foto yang memang diizinkan untuk digunakan, simpan di folder `assets/images/`, lalu ganti URL pada database dengan path lokal.
