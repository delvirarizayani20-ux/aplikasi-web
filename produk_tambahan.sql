-- Menambah 14 produk baru (aman dijalankan ulang: produk yang sudah ada dilewati)
USE aroma_nusa_kopi;
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Mandailing Sumatra', 'Mandailing Natal, Sumatra Utara', 'Biji', 'Body penuh dengan rasa earthy, cokelat pekat, dan sentuhan rempah.', 92000, 45 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Mandailing Sumatra');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Java Preanger', 'Preanger, Jawa Barat', 'Biji', 'Aroma floral, manis lembut, dan keasaman rendah. Mudah dinikmati sehari-hari.', 88000, 40 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Java Preanger');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Wamena Papua', 'Wamena, Papua', 'Biji', 'Bersih dengan manis gula merah dan keasaman lembut dari dataran tinggi Papua.', 110000, 25 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Wamena Papua');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Ijen Raung', 'Bondowoso, Jawa Timur', 'Biji', 'Rasa cokelat dan kacang dengan sedikit nuansa buah. Seimbang dan bersih.', 96000, 30 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Ijen Raung');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Robusta Lampung', 'Lampung', 'Biji', 'Pahit tegas dengan crema tebal. Pas untuk espresso dan kopi susu.', 70000, 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Robusta Lampung');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Gayo Bubuk Halus', 'Aceh Tengah, Aceh', 'Bubuk', 'Kopi Gayo digiling halus untuk tubruk dan kopi saring ala warung.', 75000, 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Gayo Bubuk Halus');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Robusta Lampung Bubuk', 'Lampung', 'Bubuk', 'Pahit mantap, nikmat dengan gula atau susu. Cocok untuk tubruk.', 55000, 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Robusta Lampung Bubuk');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Toraja Bubuk Giling Sedang', 'Tana Toraja, Sulawesi', 'Bubuk', 'Digiling sedang untuk french press dan seduh manual. Manis karamel dan rempah.', 85000, 40 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Toraja Bubuk Giling Sedang');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Kopi Rempah Jahe', 'Racikan Rumah', 'Bubuk', 'Kopi bubuk dengan jahe dan kayu manis. Hangat untuk diseduh di sore hari.', 60000, 50 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Kopi Rempah Jahe');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Cold Brew Gayo', 'Racikan Rumah', 'Minuman', 'Diseduh dingin dari kopi Gayo. Halus, manis alami, dan rendah pahit. Botol 250 ml.', 28000, 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Cold Brew Gayo');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Americano Botol', 'Racikan Rumah', 'Minuman', 'Espresso dan air, tanpa gula. Segar dan tegas. Botol 250 ml.', 20000, 80 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Americano Botol');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Latte Karamel Botol', 'Racikan Rumah', 'Minuman', 'Espresso, susu, dan saus karamel. Manis lembut. Botol 250 ml.', 26000, 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Latte Karamel Botol');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Kopi Susu Pandan', 'Racikan Rumah', 'Minuman', 'Kopi susu dengan aroma pandan yang wangi. Botol 250 ml.', 24000, 70 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Kopi Susu Pandan');
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok)
SELECT 'Kopi Jahe Botol', 'Racikan Rumah', 'Minuman', 'Kopi dengan sari jahe, hangat di tenggorokan. Botol 250 ml.', 22000, 60 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM produk WHERE nama='Kopi Jahe Botol');
