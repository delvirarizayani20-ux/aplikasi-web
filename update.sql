-- Jalankan HANYA jika Anda sudah import database.sql versi sebelumnya (phpMyAdmin > pilih db aroma_nusa_kopi > Import)
USE aroma_nusa_kopi;
CREATE TABLE IF NOT EXISTS pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  telepon VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL,
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE pesanan ADD COLUMN user_id INT NULL AFTER id;
ALTER TABLE pesanan ADD FOREIGN KEY (user_id) REFERENCES pengguna(id) ON DELETE SET NULL;
