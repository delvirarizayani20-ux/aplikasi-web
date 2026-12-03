FITUR DETEKSI LOKASI + ONGKIR BERBASIS JARAK

- checkout.php: tombol Deteksi Lokasi Saya, field wilayah, GPS, dan ongkir realtime.
- api-reverse-geocode.php: reverse geocoding OpenStreetMap Nominatim.
- api-ongkir.php: perhitungan ongkir server-side dengan koordinat opsional.
- partials/pengiriman.php: jarak gudang/toko ke GPS pelanggan, tarif dasar + tarif/km, gratis ongkir.
- pesan.php: ongkir dihitung ulang di server sebelum transaksi disimpan.
- admin/tarif.php: pengaturan gudang pusat, faktor jalan, gratis ongkir, minimum pembelian.

Koordinat GPS tidak disimpan permanen. Transaksi tetap menyimpan ongkir dan jarak pengiriman sehingga riwayat tidak berubah saat tarif diubah.
Tarif bawaan adalah contoh dan wajib disesuaikan admin dengan tarif kurir sebenarnya.
