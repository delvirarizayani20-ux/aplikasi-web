CARA MENJALANKAN (XAMPP)
1. Ekstrak folder "aroma-nusa-kopi" ke C:\xampp\htdocs\
2. XAMPP Control Panel -> Start "Apache" dan "MySQL"
3. http://localhost/phpmyadmin -> tab "Import" -> pilih database.sql -> Go
   (Jika sudah pernah import versi sebelumnya, TIDAK perlu import ulang: struktur database tidak berubah.)
4. Buka http://localhost/aroma-nusa-kopi/
5. Admin: http://localhost/aroma-nusa-kopi/admin/login.php  (admin / password -> segera ganti)
6. Ganti nomor WhatsApp toko di config.php (WA_NUMBER, format 62812...).

AKUN PENGGUNA
- Pembeli wajib daftar (/daftar.php) dan masuk (/masuk.php) sebelum memesan; riwayat pesanan ada di /akun.php.
- Sudah import database lama? Jalankan update.sql (Import di phpMyAdmin pada database aroma_nusa_kopi).
  Instalasi baru: cukup import database.sql.

MENU TAMBAHAN
- Instalasi baru: import database.sql (sudah memuat 20 produk).
- Sudah punya database: import produk_tambahan.sql saja (menambah 14 produk, tidak menghapus data lama).
- Harga dan stok adalah contoh; ubah lewat dashboard admin.

HALAMAN WEBSITE
index.php (Beranda), produk.php, produk-detail.php?id=, tentang.php, seduh.php, faq.php, kontak.php,
masuk.php, daftar.php, akun.php, admin/. Header dan footer dipakai bersama dari folder partials/.

BRAND: logo ada di assets/logo.png (juga logo-nav.png dan favicon.png). Panduan visual: /panduan-visual.php

GAMBAR PRODUK: assets/produk/<nama-produk-huruf-kecil-dengan-strip>.svg (atau .jpg/.png/.webp). Ganti dengan foto asli memakai nama file yang sama. Contoh: gayo-highland.jpg

ADMIN: login di /admin/login.php (awal: admin / password). Ganti password lewat dashboard > Ganti Password. Jika tidak bisa masuk, buka http://localhost/aroma-nusa-kopi/admin/atur-ulang.php lalu HAPUS file itu setelah dipakai.

CATATAN ADMIN: jika akun admin dibuat manual di phpMyAdmin dengan password teks biasa atau MD5, login pertama tetap diterima lalu password otomatis diubah menjadi hash aman.

DATABASE LAMA: struktur (tabel pengguna dan kolom pesanan.user_id) diperbarui otomatis saat website dibuka. Tidak perlu import ulang.
