-- CampRent: pembaruan URL gambar produk dan sampul artikel
-- Jalankan pada database camprent yang SUDAH ada melalui phpMyAdmin > SQL.
-- File ini hanya mengubah kolom gambar; tidak menghapus data booking/pengguna.
USE camprent;

UPDATE equipment SET image_url = CASE id
    WHEN 3 THEN 'https://cdn0.woolworths.media/content/wowproductimages/large/1126034027_1.jpg'
    WHEN 4 THEN 'https://alpsbrands.com/media/catalog/product/cache/82993b826f53f0c8a273bcbbf13e44d3/c/e/cedar_ridge_foam_mat_large_2023-rolled_2.jpg'
    WHEN 5 THEN 'https://southrimoutfitters.com/cdn/shop/files/SROProducts-20-Portablegasstove.jpg?v=1759710953&width=1946'
    WHEN 6 THEN 'https://prtimes.jp/i/32148/79/ogp/d32148-79-536486-0.jpg'
    WHEN 7 THEN 'https://www.thearmynavystores.com/cdn/shop/articles/camping.png?v=1764715586&width=1500'
    WHEN 8 THEN 'https://s0.rbk.ru/v6_top_pics/media/img/2/12/346831925508122.webp'
    ELSE image_url
END
WHERE id IN (3,4,5,6,7,8);

UPDATE articles SET cover_image = CASE slug
    WHEN 'checklist-alat-camping' THEN 'https://www.thearmynavystores.com/cdn/shop/articles/camping.png?v=1764715586&width=1500'
    WHEN 'etika-menjaga-alam-saat-camping' THEN 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=1200&q=85'
    ELSE cover_image
END
WHERE slug IN ('checklist-alat-camping', 'etika-menjaga-alam-saat-camping');

-- Catatan: foto produk dan sampul artikel tetap dimuat dari URL eksternal.
-- Jika penyedia mengubah URL atau membatasi hotlink, unggah salinan berlisensi ke server sendiri
-- lalu ubah nilai image_url/cover_image ke path lokal.
