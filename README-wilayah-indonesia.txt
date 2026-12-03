FITUR DROPDOWN WILAYAH INDONESIA - AROMA NUSA KOPI

Checkout menggunakan dropdown bertingkat:
Provinsi -> Kabupaten/Kota -> Kecamatan -> Desa/Kelurahan.

Sumber data:
Dataset wilayah administrasi Kepmendagri No. 300.2.2-2138 Tahun 2025,
38 provinsi, 514 kabupaten/kota, 7.285 kecamatan, dan 83.762 desa/kelurahan.
Referensi dataset: https://github.com/prodhokter/dataset-wilayah-indonesia
Sumber upstream dan dataset turunan berlisensi MIT; lihat README sumber untuk atribusi.

Implementasi:
- api-wilayah.php menjadi proxy server untuk mengambil data wilayah sesuai kode induk.
- Hasil API disimpan dalam storage/wilayah selama 30 hari agar pemilihan yang pernah diakses
  tetap dapat digunakan tanpa meminta ulang ke API setiap kali.
- Folder cache dilindungi .htaccess agar file cache tidak dapat diunduh langsung.
- Server hosting memerlukan akses internet keluar (HTTPS) saat cache belum tersedia.
- Pastikan folder storage/wilayah dapat ditulis oleh PHP.

Catatan:
Dataset berasal dari layanan publik pihak ketiga, bukan tabel wilayah yang diimpor ke MySQL.
Data akan di-cache secara lokal di server secara bertahap ketika tiap provinsi/kabupaten/kecamatan
pertama kali dipilih. Jika membutuhkan mode 100% offline sejak instalasi, dataset CSV/SQL lengkap
perlu diunduh dan diimpor sebagai tabel MySQL terpisah.
