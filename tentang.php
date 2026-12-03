<?php
require 'config.php';
require_once __DIR__ . '/partials/lokasi.php';
require_once __DIR__ . '/partials/peta.php';
require_once __DIR__ . '/partials/owner.php';
require_once __DIR__ . '/partials/lokasi_gambar.php';
$judul = 'Tentang Kami'; $aktif = 'tentang'; $sub = 'Dari kebun petani sampai ke cangkir Anda.';
$st = $conn->query("SELECT (SELECT COUNT(*) FROM produk) p, (SELECT COUNT(*) FROM pesanan) o, (SELECT COUNT(DISTINCT asal) FROM produk) a")->fetch_assoc();
$lok = $conn->query('SELECT * FROM lokasi WHERE aktif=1 ORDER BY urut, id')->fetch_all(MYSQLI_ASSOC);
$wil = []; $wilId = []; foreach ($lok as $l) { $wil[$l['wilayah']] = ($wil[$l['wilayah']] ?? 0) + 1; $wilId[$l['id']] = $l['wilayah']; }
$jProv = count(array_unique(array_column($lok, 'provinsi')));
$per = []; $tot = []; $wt = []; $wk = [];
$dr = $conn->query('SELECT d.lokasi_id, p.nama, p.kategori, d.jumlah FROM distribusi d JOIN produk p ON p.id=d.produk_id JOIN lokasi l ON l.id=d.lokasi_id WHERE l.aktif=1 AND d.jumlah>0 ORDER BY d.jumlah DESC');
while ($dr && ($x = $dr->fetch_assoc())) {
    $id = $x['lokasi_id']; $w = $wilId[$id] ?? null; if (!$w) continue;
    $per[$id][] = [$x['nama'], $x['kategori'], (int)$x['jumlah']]; $tot[$id] = ($tot[$id] ?? 0) + (int)$x['jumlah'];
    $wt[$w] = ($wt[$w] ?? 0) + (int)$x['jumlah']; $wk[$w][$x['kategori']] = ($wk[$w][$x['kategori']] ?? 0) + (int)$x['jumlah'];
}
$semua = array_sum($tot);
$js = [];
foreach ($lok as $l) $js[$l['id']] = ['k' => $l['kota'], 'p' => $l['provinsi'], 'w' => $l['wilayah'], 't' => $tot[$l['id']] ?? 0, 'i' => $per[$l['id']] ?? [], 'g' => gambar_lokasi($l['kota'])];
require 'partials/header.php';
?>
<link rel="stylesheet" href="assets/lokasi.css?v=<?= filemtime(__DIR__ . '/assets/lokasi.css') ?>">
<link rel="stylesheet" href="assets/peta.css?v=<?= filemtime(__DIR__ . '/assets/peta.css') ?>">
<link rel="stylesheet" href="assets/owner.css?v=<?= filemtime(__DIR__ . '/assets/owner.css') ?>">
<link rel="stylesheet" href="assets/lokasi-gambar.css?v=<?= filemtime(__DIR__ . '/assets/lokasi-gambar.css') ?>">
<section class="wrap" style="padding-bottom:0"><figure class="banner"><img src="assets/kafe-lebar.jpg" alt="Suasana kafe Aroma Nusa: papan logo, bar kopi hangat, meja kayu, dan tanaman hijau" width="1400" height="672" loading="lazy"></figure></section>
<section class="wrap about">
  <div>
    <h2>Kopi yang jelas asalnya, petani yang jelas bayarannya.</h2>
    <div class="nums reveal">
      <div><b data-count="<?= (int)$st['p'] ?>">0</b><span>varian kopi</span></div>
      <div><b data-count="<?= (int)$st['a'] ?>">0</b><span>daerah asal</span></div>
      <div><b data-count="<?= (int)$st['o'] ?>">0</b><span>pesanan terlayani</span></div>
    </div>
  </div>
  <div class="points">
    <div><h3>Langsung dari petani</h3><p>Kami membeli dari kebun yang kami kenal, dengan harga yang adil bagi petani.</p></div>
    <div><h3>Disangrai dalam jumlah kecil</h3><p>Sangrai dilakukan setiap pekan agar aroma masih segar saat tiba di rumah Anda.</p></div>
    <div><h3>Dikemas rapat</h3><p>Kemasan bervalve satu arah menjaga aroma selama pengiriman.</p></div>
  </div>
</section>

<section class="wrap owner" id="pemilik">
  <div class="owner-foto">
    <img src="assets/owner.jpg" alt="Pemilik Aroma Nusa Kopi berapron hitam bersandar di meja bar kopi" width="880" height="1173" loading="lazy">
    <span class="owner-tag">Owner</span>
  </div>
  <div>
    <h2>Di balik Aroma Nusa Kopi</h2>
    <p class="nama"><?= e(OWNER_NAMA) ?></p>
    <p class="peran"><?= e(OWNER_PERAN) ?></p>
    <?php foreach (OWNER_TEKS as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
    <div class="aksi"><a class="btn" href="https://wa.me/<?= WA_NUMBER ?>" target="_blank" rel="noopener">Chat langsung dengan kami</a><a class="btn ghost" href="produk.php">Lihat produk</a></div>
  </div>
</section>

<section class="wrap" id="lokasi-kami">
  <h2>Tersebar di kota besar seluruh Indonesia</h2>
  <p class="lead">Pilih titik kota di peta untuk melihat lokasinya dan jumlah produk yang sudah kami distribusikan ke sana.</p>
  <div class="lokstat"><div><b><?= $jProv ?></b><span>provinsi</span></div><div><b><?= count($lok) ?></b><span>kota besar</span></div><div><b><?= number_format($semua, 0, ',', '.') ?></b><span>unit produk terdistribusi</span></div></div>
  <div class="petabox">
    <div class="sea">
      <svg class="petasvg" viewBox="0 0 <?= PETA_W ?> <?= PETA_H ?>" role="img" aria-label="Peta ilustrasi sebaran kota Aroma Nusa Kopi di Indonesia">
        <g class="darat"><?php foreach (PETA_LUAR as $d): ?><path class="luar" d="<?= $d ?>"/><?php endforeach; ?><?php foreach (PETA_PULAU as $d): ?><path d="<?= $d ?>"/><?php endforeach; ?></g>
        <?php foreach ($lok as $l): if ($l['lat'] === null || $l['lon'] === null) continue; [$x, $y] = peta_xy((float)$l['lon'], (float)$l['lat']); $t = $tot[$l['id']] ?? 0; $r = 5 + min(8, log10($t + 1) * 2.6); $c = PETA_WARNA[$l['wilayah']] ?? '#371801'; ?>
        <g class="dot" data-id="<?= $l['id'] ?>" tabindex="0" role="button" aria-label="<?= e($l['kota'] . ', ' . $l['provinsi']) ?>" style="color:<?= $c ?>"><title><?= e($l['kota'] . ', ' . $l['provinsi'] . ': ' . $t . ' unit') ?></title><circle class="ring" cx="<?= $x ?>" cy="<?= $y ?>" r="<?= round($r, 1) ?>" stroke="<?= $c ?>"/><circle class="pt" cx="<?= $x ?>" cy="<?= $y ?>" r="<?= round($r, 1) ?>" fill="<?= $c ?>"/><text x="<?= $x ?>" y="<?= $y - $r - 5 ?>" text-anchor="middle"><?= e($l['kota']) ?></text></g>
        <?php endforeach; ?>
      </svg>
      <div class="legenda"><?php foreach (PETA_WARNA as $n => $c): if (empty($wil[$n])) continue; ?><span><i style="background:<?= $c ?>"></i><?= e($n) ?></span><?php endforeach; ?><span>Ukuran titik menunjukkan jumlah unit. Peta ilustrasi, bukan untuk navigasi.</span></div>
    </div>
    <aside class="petainfo" id="petaInfo" aria-live="polite"><h3>Pilih kota</h3><small class="muted">Klik atau arahkan kursor ke titik di peta, atau pilih kota dari daftar di bawah.</small></aside>
  </div>
  <h3 style="margin-bottom:12px">Jumlah produk per wilayah</h3>
  <div class="wsum">
    <?php foreach (WILAYAH as $w): if (empty($wil[$w])) continue; $t = $wt[$w] ?? 0; $kb = $wk[$w]['Biji'] ?? 0; $ku = $wk[$w]['Bubuk'] ?? 0; $km = $wk[$w]['Minuman'] ?? 0; ?>
    <div><h4><i style="background:<?= PETA_WARNA[$w] ?? '#371801' ?>"></i><?= e($w) ?></h4><div class="n"><?= number_format($t, 0, ',', '.') ?></div><small>unit di <?= $wil[$w] ?> kota</small>
      <div class="sb"><?php if ($t): ?><i class="b" style="width:<?= $kb / $t * 100 ?>%"></i><i class="u" style="width:<?= $ku / $t * 100 ?>%"></i><i class="m" style="width:<?= $km / $t * 100 ?>%"></i><?php endif; ?></div>
      <small>Biji <?= number_format($kb, 0, ',', '.') ?> · Bubuk <?= number_format($ku, 0, ',', '.') ?> · Minuman <?= number_format($km, 0, ',', '.') ?></small></div>
    <?php endforeach; ?>
  </div>
  <h3 style="margin-bottom:12px">Daftar kota</h3>
  <div class="lokbar">
    <div class="chips">
      <button class="lchip on" data-wil="Semua">Semua<i><?= count($lok) ?></i></button>
      <?php foreach (WILAYAH as $w): if (empty($wil[$w])) continue; ?><button class="lchip" data-wil="<?= e($w) ?>"><?= e($w) ?><i><?= $wil[$w] ?></i></button><?php endforeach; ?>
    </div>
    <input type="search" id="lokCari" placeholder="Cari kota atau provinsi" aria-label="Cari lokasi">
  </div>
  <p id="lokJumlah" class="muted" style="margin-bottom:12px"></p>
  <div class="lokgrid">
    <?php foreach ($lok as $l): ?><div class="lok" data-id="<?= $l['id'] ?>" data-wil="<?= e($l['wilayah']) ?>" data-teks="<?= e(strtolower($l['kota'] . ' ' . $l['provinsi'])) ?>"><?php if ($g = gambar_lokasi($l['kota'])): ?><img class="lok-img" src="<?= e($g) ?>" alt="Gambar <?= e($l['kota']) ?>" width="800" height="500" loading="lazy"><?php endif; ?><div class="lt"><span class="pin" aria-hidden="true">📍</span><div><b><?= e($l['kota']) ?></b><small><?= e($l['provinsi']) ?> · <?= number_format($tot[$l['id']] ?? 0, 0, ',', '.') ?> unit</small></div></div></div><?php endforeach; ?>
  </div>
  <p id="lokKosong" class="muted" hidden>Lokasi tidak ditemukan. Coba kata kunci lain.</p>
</section>

<section class="wrap">
  <h2>Cara memesan</h2>
  <ol class="steps">
    <li>Pilih kopi dan masukkan ke keranjang.</li>
    <li>Masuk ke akun Anda, isi alamat, lalu pilih kurir dan metode pembayaran.</li>
    <li>Bayar dan unggah bukti. Kami konfirmasi, sangrai, lalu kirim.</li>
  </ol>
</section>
<script>window.LOK = <?= json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="assets/peta.js?v=<?= filemtime(__DIR__ . '/assets/peta.js') ?>"></script>
<script>
(function () {
  var w = 'Semua', q = '', cards = [].slice.call(document.querySelectorAll('.lok'));
  function f() {
    var n = 0;
    cards.forEach(function (c) { var ok = (w === 'Semua' || c.dataset.wil === w) && c.dataset.teks.indexOf(q) > -1; c.hidden = !ok; if (ok) n++; });
    document.getElementById('lokJumlah').textContent = 'Menampilkan ' + n + ' kota';
    document.getElementById('lokKosong').hidden = n > 0;
  }
  document.querySelectorAll('.lchip').forEach(function (b) {
    b.addEventListener('click', function () { document.querySelectorAll('.lchip').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); w = b.dataset.wil; f(); });
  });
  document.getElementById('lokCari').addEventListener('input', function (e) { q = e.target.value.toLowerCase().trim(); f(); });
  f();
})();
</script>
<?php require 'partials/footer.php'; ?>
