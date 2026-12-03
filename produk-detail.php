<?php
require 'config.php';
require_once __DIR__ . '/partials/pembayaran.php';
require_once __DIR__ . '/partials/ulasan.php';
$me = me(); $id = (int)($_GET['id'] ?? 0);
$st = $conn->prepare('SELECT * FROM produk WHERE id=?'); $st->bind_param('i', $id); $st->execute();
$p = $st->get_result()->fetch_assoc();
$aktif = 'produk';
if (!$p) { http_response_code(404); $judul = 'Produk tidak ditemukan'; require 'partials/header.php'; ?>
<section class="wrap"><h2>Produk tidak ditemukan</h2><p>Produk ini mungkin sudah tidak dijual.</p><br><a class="btn" href="produk.php">Kembali ke produk</a></section>
<?php require 'partials/footer.php'; exit; }

// eligibilitas ulasan: pembeli yang pesanannya sudah dibayar
$boleh = false;
if ($me) {
    $q = $conn->prepare("SELECT 1 FROM pesanan o JOIN transaksi t ON t.id=o.transaksi_id WHERE o.produk_id=? AND t.user_id=? AND t.status IN ('dibayar','diproses','dikirim','selesai') LIMIT 1");
    $q->bind_param('ii', $id, $me['id']); $q->execute(); $boleh = (bool)$q->get_result()->fetch_row();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if (!$me) { flash('Masuk dulu untuk menulis ulasan.', 'err'); header('Location: masuk.php'); exit; }
    if ($aksi === 'ulasan') {
        $rt = (int)($_POST['rating'] ?? 0); $kom = trim($_POST['komentar'] ?? '');
        if (!$boleh) flash('Ulasan hanya bisa ditulis oleh pembeli yang pesanannya sudah dibayar.', 'err');
        elseif ($rt < 1 || $rt > 5) flash('Pilih rating 1 sampai 5 bintang.', 'err');
        elseif (mb_strlen($kom) > 600) flash('Komentar maksimal 600 karakter.', 'err');
        else {
            $u = $conn->prepare('INSERT INTO ulasan (produk_id,user_id,rating,komentar) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating), komentar=VALUES(komentar), diubah=NOW()');
            $u->bind_param('iiis', $id, $me['id'], $rt, $kom); $u->execute(); flash('Terima kasih, ulasan Anda tersimpan.');
        }
    } elseif ($aksi === 'hapus_ulasan') {
        $d = $conn->prepare('DELETE FROM ulasan WHERE produk_id=? AND user_id=?'); $d->bind_param('ii', $id, $me['id']); $d->execute(); flash('Ulasan Anda dihapus.');
    }
    header('Location: produk-detail.php?id=' . $id . '#ulasan'); exit;
}
$judul = $p['nama'];
$s2 = $conn->prepare('SELECT * FROM produk WHERE kategori=? AND id<>? AND stok>0 ORDER BY RAND() LIMIT 3'); $s2->bind_param('si', $p['kategori'], $id); $s2->execute();
$lain = $s2->get_result()->fetch_all(MYSQLI_ASSOC);
$sebelum = $conn->query('SELECT id, nama FROM produk WHERE id<' . $id . ' ORDER BY id DESC LIMIT 1')->fetch_assoc();
$sesudah = $conn->query('SELECT id, nama FROM produk WHERE id>' . $id . ' ORDER BY id ASC LIMIT 1')->fetch_assoc();
$ik = ['Biji' => '🫘', 'Bubuk' => '☕', 'Minuman' => '🧋'];
$tip = ['Biji' => 'Gilingkan sebelum diseduh. Cocok untuk V60 atau tubruk.', 'Bubuk' => 'Siap diseduh. Cocok untuk tubruk atau french press.', 'Minuman' => 'Siap diminum. Simpan di kulkas dan kocok sebelum diminum.'];
$g = gambar_produk($p['nama']);
$base = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
$url = $base . 'produk-detail.php?id=' . $id;
$wa = 'https://wa.me/?text=' . rawurlencode('Coba ' . $p['nama'] . ' dari Aroma Nusa Kopi (' . rupiah($p['harga']) . '): ' . $url);
// ulasan
$dist = array_fill(1, 5, 0); $r = $conn->query("SELECT rating, COUNT(*) n FROM ulasan WHERE produk_id=$id AND status='tampil' GROUP BY rating");
while ($r && ($x = $r->fetch_assoc())) $dist[(int)$x['rating']] = (int)$x['n'];
$nU = array_sum($dist); $avg = $nU ? array_sum(array_map(fn($k, $v) => $k * $v, array_keys($dist), $dist)) / $nU : 0;
$daftar = $conn->query("SELECT u.*, g.nama AS pembeli FROM ulasan u LEFT JOIN pengguna g ON g.id=u.user_id WHERE u.produk_id=$id AND u.status='tampil' ORDER BY u.id DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
$saya = null; if ($me) { $q = $conn->prepare('SELECT * FROM ulasan WHERE produk_id=? AND user_id=?'); $q->bind_param('ii', $id, $me['id']); $q->execute(); $saya = $q->get_result()->fetch_assoc(); }
$metode = $conn->query('SELECT nama, jenis FROM metode_bayar WHERE aktif=1 ORDER BY urut, id')->fetch_all(MYSQLI_ASSOC);
$jenis = ['bank' => 'Transfer bank', 'ewallet' => 'E-wallet', 'qris' => 'QRIS', 'cod' => 'Bayar di tempat'];
$metodeJ = []; foreach ($metode as $m) $metodeJ[$m['jenis']][] = $m['nama'];
$seduh = [['Tubruk', 15, '92–96 °C', '3–4 menit'], ['V60', 16, '92–96 °C', '2,5–3 menit'], ['French press', 14, '93–96 °C', '4 menit']];
$ld = ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['nama'], 'description' => $p['deskripsi'], 'category' => $p['kategori'], 'url' => $url,
    'offers' => ['@type' => 'Offer', 'priceCurrency' => 'IDR', 'price' => (int)$p['harga'], 'availability' => $p['stok'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => $url]];
if ($g) $ld['image'] = $base . $g;
if ($nU) $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($avg, 1), 'reviewCount' => $nU];
require 'partials/header.php';
?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<section class="wrap">
  <p class="crumb"><a href="index.php">Beranda</a> / <a href="produk.php">Produk</a> / <a href="produk.php#<?= e($p['kategori']) ?>"><?= e($p['kategori']) ?></a> / <?= e($p['nama']) ?></p>
  <div class="detail">
    <div class="t<?= $p['id'] % 4 ?>"><div class="dart"><button class="fav" type="button" data-id="<?= $p['id'] ?>" aria-label="Simpan ke favorit" aria-pressed="false">♡</button><?php if ($g): ?><img src="<?= e($g) ?>" alt="Contoh kemasan <?= e($p['nama']) ?>" width="800" height="600"><?php else: echo $ik[$p['kategori']]; endif; ?></div><?php if ($g): ?><p class="imgnote"><?= substr($g, -4) === '.svg' ? 'Gambar ilustrasi contoh. Kemasan asli dapat berbeda. ' : '' ?>Klik gambar untuk memperbesar.</p><?php endif; ?></div>
    <div>
      <span class="muted"><?= e($p['kategori']) ?> dari <?= e($p['asal']) ?></span>
      <h1><?= e($p['nama']) ?></h1>
      <div class="rate big"><?php if ($nU): ?><?= bintang($avg) ?> <b><?= number_format($avg, 1, ',', '.') ?></b> <a href="#ulasan" data-open-tab="ulasan"><?= $nU ?> ulasan</a><?php else: ?><span class="muted">Belum ada ulasan. </span><a href="#ulasan" data-open-tab="ulasan">Jadilah yang pertama</a><?php endif; ?></div>
      <strong class="harga"><?= rupiah($p['harga']) ?></strong>
      <p><?= e($p['deskripsi']) ?></p>
      <p class="tip"><?= e($tip[$p['kategori']]) ?></p>
      <?php if ($p['stok'] > 0): ?>
      <div class="stokbar <?= $p['stok'] < 10 ? 'low' : '' ?>"><span>Stok tersedia: <b><?= (int)$p['stok'] ?></b><?= $p['stok'] < 10 ? ' · hampir habis' : '' ?></span><div><i style="width:<?= min(100, (int)$p['stok']) ?>%"></i></div></div>
      <div class="buy">
        <div class="qty"><button type="button" id="dm">−</button><span id="dq">1</span><button type="button" id="dp">+</button></div>
        <button class="btn add" id="dadd" data-qty="1" data-id="<?= $p['id'] ?>" data-nama="<?= e($p['nama']) ?>" data-harga="<?= (int)$p['harga'] ?>" data-stok="<?= (int)$p['stok'] ?>">Tambah ke keranjang</button>
      </div>
      <script>(function(){var q=1,max=<?= (int)$p['stok'] ?>,s=document.getElementById('dq'),b=document.getElementById('dadd');
      function u(){s.textContent=q;b.dataset.qty=q}
      document.getElementById('dm').onclick=function(){if(q>1){q--;u()}};
      document.getElementById('dp').onclick=function(){if(q<max){q++;u()}};})();</script>
      <?php else: ?><p class="stok low">Stok habis.</p><?php endif; ?>
      <div class="share"><a class="btn ghost small" target="_blank" rel="noopener" href="<?= e($wa) ?>">Bagikan ke WhatsApp</a><button class="btn ghost small" type="button" id="salinUrl" data-url="<?= e($url) ?>">Salin tautan</button></div>
    </div>
  </div>
  <div class="pn"><?php if ($sebelum): ?><a href="produk-detail.php?id=<?= $sebelum['id'] ?>"><small>Sebelumnya</small><b><?= e($sebelum['nama']) ?></b></a><?php else: ?><span></span><?php endif; ?><?php if ($sesudah): ?><a class="r" href="produk-detail.php?id=<?= $sesudah['id'] ?>"><small>Berikutnya</small><b><?= e($sesudah['nama']) ?></b></a><?php endif; ?></div>
</section>

<section class="wrap" style="padding-top:0" id="info">
  <div class="tabs" role="tablist"><button class="on" data-tab="detail" type="button">Detail</button><button data-tab="seduh" type="button">Cara seduh</button><button data-tab="kirim" type="button">Pengiriman dan pembayaran</button><button data-tab="ulasan" type="button">Ulasan (<?= $nU ?>)</button></div>
  <div class="tabpane" data-pane="detail">
    <table class="spek"><tr><th>Kategori</th><td><a href="produk.php"><?= e($p['kategori']) ?></a></td></tr><tr><th>Asal</th><td><?= e($p['asal']) ?></td></tr><tr><th>Stok</th><td><?= $p['stok'] > 0 ? (int)$p['stok'] . ' tersedia' : 'Habis' ?></td></tr><tr><th>Kode produk</th><td>#<?= (int)$p['id'] ?></td></tr></table>
    <p style="margin-top:14px"><?= nl2br(e($p['deskripsi'])) ?></p>
  </div>
  <div class="tabpane" data-pane="seduh" hidden>
    <?php if ($p['kategori'] === 'Minuman'): ?><p><?= e($tip['Minuman']) ?></p><?php else: ?>
    <p class="muted" style="margin-bottom:12px">Takaran awal untuk 250 ml air. Sesuaikan dengan selera Anda.</p>
    <table class="spek"><tr><th>Metode</th><th>Kopi</th><th>Suhu air</th><th>Waktu</th></tr><?php foreach ($seduh as $s): ?><tr><td><?= $s[0] ?></td><td><?= number_format(250 / $s[1], 1, ',', '.') ?> g</td><td><?= $s[2] ?></td><td><?= $s[3] ?></td></tr><?php endforeach; ?></table>
    <p style="margin-top:14px"><a class="btn ghost small" href="seduh.php">Hitung takaran sendiri</a></p><?php endif; ?>
  </div>
  <div class="tabpane" data-pane="kirim" hidden>
    <h3>Pengiriman</h3>
    <p class="muted" style="margin-bottom:10px">Pesanan otomatis dikirim dari kota Anda bila stok ada, atau dari kota terdekat yang punya stok. Ongkir dihitung dari jarak.</p>
    <table class="spek"><?php $tk = $conn->query('SELECT * FROM tarif_kurir WHERE aktif=1 ORDER BY dasar DESC'); while ($tk && ($k = $tk->fetch_assoc())): ?><tr><td><?= e($k['nama']) ?></td><td><?= $k['kode'] === 'ambil' ? 'Gratis' : 'Mulai ' . rupiah($k['dasar']) . ' + ' . rupiah((int)$k['per_km']) . '/km' ?></td><td><?= $k['kode'] === 'ambil' ? 'Jika barang tersedia di kota Anda' : 'Estimasi menurut jarak' ?></td></tr><?php endwhile; ?></table>
    <h3 style="margin-top:18px">Pembayaran</h3>
    <ul class="bayar"><?php foreach ($metodeJ as $j => $ns): ?><li><b><?= $jenis[$j] ?? $j ?>:</b> <?= e(implode(', ', $ns)) ?></li><?php endforeach; ?></ul>
    <p class="muted" style="margin-top:10px">Pembayaran non-COD berlaku 24 jam dan memakai kode unik 3 digit agar mudah dicocokkan.</p>
  </div>
  <div class="tabpane" data-pane="ulasan" id="ulasan" hidden>
    <div class="rsum">
      <div class="rbig"><b><?= $nU ? number_format($avg, 1, ',', '.') : '–' ?></b><?= bintang($avg) ?><small><?= $nU ?> ulasan</small></div>
      <div class="rbars"><?php for ($k = 5; $k >= 1; $k--): ?><div><span><?= $k ?> ★</span><div><i style="width:<?= $nU ? $dist[$k] / $nU * 100 : 0 ?>%"></i></div><b><?= $dist[$k] ?></b></div><?php endfor; ?></div>
    </div>
    <?php if (!$me): ?><p class="tip">Masuk ke akun Anda untuk menulis ulasan. <a href="masuk.php"><b>Masuk</b></a></p>
    <?php elseif (!$boleh): ?><p class="tip">Ulasan hanya bisa ditulis oleh pembeli yang pesanannya sudah dibayar, agar semua ulasan berasal dari pembeli sungguhan.</p>
    <?php else: ?>
    <form method="post" class="rform"><input type="hidden" name="aksi" value="ulasan"><h3><?= $saya ? 'Ubah ulasan Anda' : 'Tulis ulasan Anda' ?></h3>
      <div class="starin"><?php for ($k = 5; $k >= 1; $k--): ?><input type="radio" id="s<?= $k ?>" name="rating" value="<?= $k ?>" <?= ($saya && (int)$saya['rating'] === $k) ? 'checked' : '' ?> required><label for="s<?= $k ?>" title="<?= $k ?> bintang">★</label><?php endfor; ?></div>
      <textarea name="komentar" rows="3" maxlength="600" placeholder="Ceritakan rasa, aroma, dan pengalaman Anda (opsional)"><?= e($saya['komentar'] ?? '') ?></textarea>
      <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn">Kirim ulasan</button><?php if ($saya): ?><button class="btn ghost" name="aksi" value="hapus_ulasan" formnovalidate onclick="return confirm('Hapus ulasan Anda?')">Hapus ulasan</button><?php endif; ?></div>
    </form>
    <?php endif; ?>
    <div class="rlist">
    <?php foreach ($daftar as $u): ?>
      <article class="rev"><div class="rh"><?= bintang((float)$u['rating']) ?><b><?= e(nama_samar($u['pembeli'] ?? 'Pelanggan')) ?></b><span class="vb">Pembeli terverifikasi</span><small class="muted"><?= e(date('d M Y', strtotime($u['dibuat']))) ?></small></div><?php if ($u['komentar'] !== ''): ?><p><?= nl2br(e($u['komentar'])) ?></p><?php endif; ?></article>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><p class="muted">Belum ada ulasan untuk produk ini.</p><?php endif; ?>
    </div>
  </div>
</section>
<?php if ($lain): ?><section class="wrap" style="padding-top:0"><h2>Kopi lain yang mungkin Anda suka</h2>
<div class="grid"><?php foreach ($lain as $i => $x) kartu($x, $i + 1); ?></div></section><?php endif; ?>
<section class="wrap" id="terakhirWrap" hidden style="padding-top:0"><h2>Terakhir Anda lihat</h2><div id="terakhir" class="minis" data-skip="<?= $p['id'] ?>"></div></section>
<div class="lb" id="lb" hidden><img alt="" src=""><button type="button" aria-label="Tutup">✕</button></div>
<?php if ($p['stok'] > 0): ?><div class="stickybuy" id="sticky"><div><b><?= e($p['nama']) ?></b><span><?= rupiah($p['harga']) ?></span></div><button class="btn add" data-id="<?= $p['id'] ?>" data-nama="<?= e($p['nama']) ?>" data-harga="<?= (int)$p['harga'] ?>" data-stok="<?= (int)$p['stok'] ?>">Tambah</button></div><?php endif; ?>
<script>
try{var r=JSON.parse(localStorage.getItem('ank_recent')||'[]').filter(function(x){return String(x)!=='<?= $p['id'] ?>'});r.unshift('<?= $p['id'] ?>');localStorage.setItem('ank_recent',JSON.stringify(r.slice(0,10)))}catch(e){}
document.getElementById('salinUrl').onclick=function(){var b=this;if(navigator.clipboard)navigator.clipboard.writeText(b.dataset.url);var o=b.textContent;b.textContent='Tersalin';setTimeout(function(){b.textContent=o},1500)};
</script>
<?php require 'partials/footer.php'; ?>
