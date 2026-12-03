CREATE DATABASE IF NOT EXISTS aroma_nusa_kopi CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE aroma_nusa_kopi;

CREATE TABLE IF NOT EXISTS admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS produk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  asal VARCHAR(100) NOT NULL,
  kategori ENUM('Biji','Bubuk','Minuman') NOT NULL DEFAULT 'Biji',
  deskripsi TEXT,
  harga INT NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  telepon VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL,
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(20) NOT NULL,
  alamat TEXT NOT NULL,
  produk_id INT NULL,
  jumlah INT NOT NULL,
  total INT NOT NULL,
  status ENUM('baru','diproses','dikirim','selesai') NOT NULL DEFAULT 'baru',
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (produk_id) REFERENCES produk(id) ON DELETE SET NULL,
  FOREIGN KEY (user_id) REFERENCES pengguna(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS pesan_kontak (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  pesan TEXT NOT NULL,
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Login admin: username "admin", password "password" (SEGERA GANTI!)
INSERT INTO admin (username, password) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok) VALUES
('Gayo Highland', 'Aceh Tengah, Aceh', 'Biji', 'Body tebal, aroma rempah, aftertaste cokelat gelap. Kopi andalan dataran tinggi Gayo.', 95000, 50),
('Kintamani Bali', 'Bangli, Bali', 'Biji', 'Keasaman segar dengan sentuhan jeruk dan madu. Cocok untuk pour over.', 90000, 40),
('Toraja Sapan', 'Tana Toraja, Sulawesi', 'Biji', 'Rasa kompleks, manis karamel, dengan sedikit karakter herbal.', 105000, 30),
('Flores Bajawa', 'Ngada, Flores', 'Biji', 'Seimbang dengan aroma floral dan rasa cokelat susu.', 98000, 35),
('Kopi Bubuk Nusa Blend', 'Campuran Nusantara', 'Bubuk', 'Racikan khas Aroma Nusa, siap seduh untuk tubruk atau french press.', 65000, 80),
('Es Kopi Susu Nusa', 'Racikan Rumah', 'Minuman', 'Espresso, susu segar, dan gula aren dalam kemasan botol 250 ml.', 22000, 100);

-- Menu tambahan
INSERT INTO produk (nama, asal, kategori, deskripsi, harga, stok) VALUES
('Mandailing Sumatra', 'Mandailing Natal, Sumatra Utara', 'Biji', 'Body penuh dengan rasa earthy, cokelat pekat, dan sentuhan rempah.', 92000, 45),
('Java Preanger', 'Preanger, Jawa Barat', 'Biji', 'Aroma floral, manis lembut, dan keasaman rendah. Mudah dinikmati sehari-hari.', 88000, 40),
('Wamena Papua', 'Wamena, Papua', 'Biji', 'Bersih dengan manis gula merah dan keasaman lembut dari dataran tinggi Papua.', 110000, 25),
('Ijen Raung', 'Bondowoso, Jawa Timur', 'Biji', 'Rasa cokelat dan kacang dengan sedikit nuansa buah. Seimbang dan bersih.', 96000, 30),
('Robusta Lampung', 'Lampung', 'Biji', 'Pahit tegas dengan crema tebal. Pas untuk espresso dan kopi susu.', 70000, 60),
('Gayo Bubuk Halus', 'Aceh Tengah, Aceh', 'Bubuk', 'Kopi Gayo digiling halus untuk tubruk dan kopi saring ala warung.', 75000, 60),
('Robusta Lampung Bubuk', 'Lampung', 'Bubuk', 'Pahit mantap, nikmat dengan gula atau susu. Cocok untuk tubruk.', 55000, 70),
('Toraja Bubuk Giling Sedang', 'Tana Toraja, Sulawesi', 'Bubuk', 'Digiling sedang untuk french press dan seduh manual. Manis karamel dan rempah.', 85000, 40),
('Kopi Rempah Jahe', 'Racikan Rumah', 'Bubuk', 'Kopi bubuk dengan jahe dan kayu manis. Hangat untuk diseduh di sore hari.', 60000, 50),
('Cold Brew Gayo', 'Racikan Rumah', 'Minuman', 'Diseduh dingin dari kopi Gayo. Halus, manis alami, dan rendah pahit. Botol 250 ml.', 28000, 60),
('Americano Botol', 'Racikan Rumah', 'Minuman', 'Espresso dan air, tanpa gula. Segar dan tegas. Botol 250 ml.', 20000, 80),
('Latte Karamel Botol', 'Racikan Rumah', 'Minuman', 'Espresso, susu, dan saus karamel. Manis lembut. Botol 250 ml.', 26000, 70),
('Kopi Susu Pandan', 'Racikan Rumah', 'Minuman', 'Kopi susu dengan aroma pandan yang wangi. Botol 250 ml.', 24000, 70),
('Kopi Jahe Botol', 'Racikan Rumah', 'Minuman', 'Kopi dengan sari jahe, hangat di tenggorokan. Botol 250 ml.', 22000, 60);
