<?php
require 'config.php';
$judul = 'Produk'; $aktif = 'produk'; $sub = 'Biji, bubuk, dan minuman kopi pilihan dari berbagai daerah.';
require 'partials/header.php';
$list = $conn->query('SELECT * FROM produk ORDER BY (stok<=0), id')->fetch_all(MYSQLI_ASSOC);
$maks = max(50000, (int)(ceil(max(array_column($list, 'harga') ?: [50000]) / 5000) * 5000));
?>
<section class="wrap">
  <div class="toolbar">
    <div class="chips">
      <button class="chip on" data-kat="Semua">Semua</button><button class="chip" data-kat="Biji">Biji</button>
      <button class="chip" data-kat="Bubuk">Bubuk</button><button class="chip" data-kat="Minuman">Minuman</button><button class="chip" data-kat="Favorit">♥ Favorit</button>
    </div>
    <div class="tools">
      <input type="search" id="cari" placeholder="Cari nama atau daerah" aria-label="Cari produk">
      <select id="urut" aria-label="Urutkan"><option value="">Urutan awal</option><option value="asc">Harga terendah</option><option value="desc">Harga tertinggi</option><option value="nama">Nama A–Z</option></select>
    </div>
  </div>
  <div class="filters">
    <label class="sw"><input type="checkbox" id="fStok"> Tersedia saja</label>
    <label class="rng">Harga <output id="fHargaV">sampai <?= rupiah($maks) ?></output><input type="range" id="fHarga" min="0" max="<?= $maks ?>" step="5000" value="<?= $maks ?>"></label>
  </div>
  <p id="jumlah" class="muted" style="margin:-4px 0 16px"></p>
  <div class="grid" id="grid"><?php foreach ($list as $i => $p) kartu($p, $i); ?></div>
  <p id="kosong" class="muted" hidden>Belum ada kopi yang cocok. Coba kata kunci lain atau ubah filter.</p>
</section>
<section class="wrap" id="terakhirWrap" hidden style="padding-top:0"><h2>Terakhir Anda lihat</h2><div id="terakhir" class="minis"></div></section>
<?php require 'partials/footer.php'; ?>
