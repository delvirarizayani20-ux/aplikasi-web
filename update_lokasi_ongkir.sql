-- Migrasi fitur deteksi lokasi otomatis + ongkir berbasis jarak.
USE aroma_nusa_kopi;
CREATE TABLE IF NOT EXISTS shipping_settings (
  id TINYINT PRIMARY KEY,
  free_shipping TINYINT NOT NULL DEFAULT 0,
  minimum_purchase INT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
INSERT IGNORE INTO shipping_settings (id,free_shipping,minimum_purchase,is_active) VALUES (1,0,0,1);
-- tarif_kurir sudah menjadi sumber tarif dasar + tarif/km pada proyek ini; tidak dibuat shipping_rates kedua.
