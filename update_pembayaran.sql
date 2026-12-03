-- Opsional: berjalan otomatis saat website dibuka. Jalankan manual hanya jika perlu.
USE aroma_nusa_kopi;
CREATE TABLE IF NOT EXISTS transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(24) NOT NULL UNIQUE, user_id INT NULL,
  nama VARCHAR(100) NOT NULL, telepon VARCHAR(20) NOT NULL, alamat TEXT NOT NULL, catatan TEXT NULL,
  kurir VARCHAR(20) NOT NULL, ongkir INT NOT NULL DEFAULT 0, subtotal INT NOT NULL, kode_unik INT NOT NULL DEFAULT 0, total INT NOT NULL,
  metode VARCHAR(20) NOT NULL, status VARCHAR(25) NOT NULL DEFAULT 'menunggu_bayar', bukti VARCHAR(120) NULL, resi VARCHAR(60) NULL,
  batas_bayar DATETIME NULL, dibayar_pada DATETIME NULL, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS metode_bayar (
  id INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(20) NOT NULL UNIQUE, nama VARCHAR(50) NOT NULL,
  jenis ENUM('bank','ewallet','qris','cod') NOT NULL, nomor VARCHAR(50) NOT NULL DEFAULT '', atas_nama VARCHAR(80) NOT NULL DEFAULT '',
  aktif TINYINT NOT NULL DEFAULT 1, urut INT NOT NULL DEFAULT 0
);
ALTER TABLE pesanan ADD COLUMN transaksi_id INT NULL AFTER id;
INSERT IGNORE INTO metode_bayar (kode,nama,jenis,nomor,atas_nama,aktif,urut) VALUES
('bca','Bank BCA','bank','1234567890','Aroma Nusa Kopi',1,1),
('bri','Bank BRI','bank','1234567890','Aroma Nusa Kopi',1,2),
('mandiri','Bank Mandiri','bank','1234567890','Aroma Nusa Kopi',1,3),
('bni','Bank BNI','bank','1234567890','Aroma Nusa Kopi',1,4),
('bsi','Bank Syariah Indonesia (BSI)','bank','1234567890','Aroma Nusa Kopi',1,5),
('dana','DANA','ewallet','081234567890','Aroma Nusa Kopi',1,6),
('ovo','OVO','ewallet','081234567890','Aroma Nusa Kopi',1,7),
('gopay','GoPay','ewallet','081234567890','Aroma Nusa Kopi',1,8),
('shopeepay','ShopeePay','ewallet','081234567890','Aroma Nusa Kopi',1,9),
('qris','QRIS (semua bank dan e-wallet)','qris','','Aroma Nusa Kopi',1,10),
('cod','Bayar di Tempat (COD)','cod','','',1,11);
