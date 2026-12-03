<?php
require '../config.php';
require_once __DIR__ . '/../partials/pembayaran.php';
require_once __DIR__ . '/../partials/pesan_skema.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah') {
        $st = $conn->prepare('INSERT INTO produk (nama,asal,kategori,deskripsi,harga,stok) VALUES (?,?,?,?,?,?)');
        $h = (int)$_POST['harga']; $s = (int)$_POST['stok'];
        $st->bind_param('ssssii', $_POST['nama'], $_POST['asal'], $_POST['kategori'], $_POST['deskripsi'], $h, $s);
        $st->execute(); flash('Produk ditambahkan.');
    } elseif ($aksi === 'hapus') {
        $id = (int)$_POST['id'];
        $st = $conn->prepare('DELETE FROM produk WHERE id=?'); $st->bind_param('i', $id); $st->execute();
        flash('Produk dihapus.');
    }
    header('Location: index.php'); exit;
}
$produk = $conn->query('SELECT * FROM produk ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$sk = $conn->query('SELECT COALESCE(SUM(stok BETWEEN 1 AND 9),0) menipis, COALESCE(SUM(stok<=0),0) habis FROM produk')->fetch_assoc();
$pb = $conn->query("SELECT COUNT(*) n, COALESCE(SUM(status='baru'),0) baru FROM pesan_kontak")->fetch_assoc();
$tx = $conn->query("SELECT COUNT(*) n, COALESCE(SUM(status='menunggu_verifikasi'),0) v, COALESCE(SUM(status='menunggu_bayar'),0) b, COALESCE(SUM(CASE WHEN status IN ('dibayar','diproses','dikirim','selesai') THEN total END),0) omzet FROM transaksi")->fetch_assoc();
$hari = []; for ($i = 6; $i >= 0; $i--) $hari[date('Y-m-d', strtotime("-$i day"))] = 0;
$r = $conn->query("SELECT DATE(dibuat) d, SUM(total) t FROM transaksi WHERE status IN ('dibayar','diproses','dikirim','selesai') AND dibuat >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(dibuat)");
while ($r && ($x = $r->fetch_assoc())) if (isset($hari[$x['d']])) $hari[$x['d']] = (int)$x['t'];
$mx = max(1, max($hari)); $tot7 = array_sum($hari);
$sc = []; $r = $conn->query('SELECT status, COUNT(*) n FROM transaksi GROUP BY status'); while ($r && ($x = $r->fetch_assoc())) $sc[$x['status']] = (int)$x['n'];
$smx = max(1, $sc ? max($sc) : 1);
$ringkas = function ($n) { return $n >= 1000000 ? round($n / 1000000, 1) . ' jt' : ($n >= 1000 ? round($n / 1000) . ' rb' : (string)$n); };
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><?= css_bayar('../') ?><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a><?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<?php
$jam = (int)date('G'); $sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
$hr = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']; $bl = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = $hr[(int)date('w')] . ', ' . date('j') . ' ' . $bl[(int)date('n')] . ' ' . date('Y');
$ic = fn($p) => '<span class="ic"><svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg></span>';
?>
<div class="welcome"><div><small><?= e($tgl) ?></small><h2><?= $sapa ?>, <?= e($_SESSION['admin']) ?></h2><p>Berikut ringkasan Aroma Nusa Kopi hari ini.</p></div>
<div class="wact"><a class="btn" href="pesanan.php">Kelola pesanan</a><a class="btn ghost" href="stok.php">Atur stok</a></div></div>
<div class="stat-grid">
  <div class="stat s1"><?= $ic('<circle cx="12" cy="12" r="9"/><path d="M14.5 9.5c0-1-1-1.5-2.5-1.5s-2.5.6-2.5 1.7 1 1.4 2.5 1.8 2.5.8 2.5 1.8-1 1.7-2.5 1.7-2.5-.6-2.5-1.5M12 6v2M12 16v2"/>') ?><span>Omzet (sudah dibayar)</span><b><?= rupiah($tx['omzet']) ?></b><small>7 hari terakhir: <?= rupiah($tot7) ?></small></div>
  <div class="stat s2"><?= $ic('<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>') ?><span>Pesanan</span><b><?= (int)$tx['n'] ?></b><small><?= (int)$tx['v'] ?> menunggu verifikasi, <?= (int)$tx['b'] ?> menunggu bayar</small></div>
  <div class="stat s3"><?= $ic('<path d="M21 16V8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 7L12 12l8.7-5M12 22V12"/>') ?><span>Produk</span><b><?= count($produk) ?></b><small><?= (int)$sk['menipis'] ?> menipis, <?= (int)$sk['habis'] ?> habis</small></div>
  <div class="stat s4"><?= $ic('<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>') ?><span>Pesan baru</span><b><?= (int)$pb['baru'] ?></b><small>dari <?= (int)$pb['n'] ?> pesan masuk</small></div>
</div>
<div class="dash-cols">
  <div class="panel"><h3>Omzet 7 hari terakhir</h3>
    <svg class="chartsvg" viewBox="0 0 560 220" role="img" aria-label="Grafik omzet 7 hari terakhir">
      <defs><linearGradient id="bg1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d9a24a"/><stop offset="1" stop-color="#b17a26"/></linearGradient></defs>
      <line x1="10" y1="180" x2="550" y2="180" stroke="#eadfcc"/>
      <?php $i = 0; foreach ($hari as $d => $v): $h = $v ? max(6, round($v / $mx * 140)) : 3; $x = 20 + $i * 76; $i++; ?>
      <rect x="<?= $x ?>" y="<?= 180 - $h ?>" width="46" height="<?= $h ?>" rx="8" fill="<?= $v ? 'url(#bg1)' : '#eadfcc' ?>"/>
      <?php if ($v): ?><text x="<?= $x + 23 ?>" y="<?= 174 - $h ?>" text-anchor="middle" font-size="12" font-weight="700" fill="#371801"><?= $ringkas($v) ?></text><?php endif; ?>
      <text x="<?= $x + 23 ?>" y="202" text-anchor="middle" font-size="12" fill="#877466"><?= date('d/m', strtotime($d)) ?></text>
      <?php endforeach; ?>
    </svg>
  </div>
  <div class="panel"><h3>Pesanan menurut status</h3>
    <?php foreach (STATUS as $k => $v): $n = $sc[$k] ?? 0; ?><div class="stbar"><span><?= e($v) ?></span><div><i style="width:<?= $n / $smx * 100 ?>%"></i></div><b><?= $n ?></b></div><?php endforeach; ?>
  </div>
</div>
<div class="panel"><h3>Perlu perhatian</h3>
  <ul class="todo">
    <?php if ($tx['v'] > 0): ?><li><a href="pesanan.php?status=menunggu_verifikasi"><span><?= (int)$tx['v'] ?> pembayaran menunggu verifikasi</span><span>Buka</span></a></li><?php endif; ?>
    <?php if ($sk['menipis'] + $sk['habis'] > 0): ?><li><a href="stok.php?f=menipis"><span><?= (int)$sk['menipis'] ?> produk menipis dan <?= (int)$sk['habis'] ?> habis</span><span>Kelola stok</span></a></li><?php endif; ?>
    <?php if ($pb['baru'] > 0): ?><li><a href="pesan.php?status=baru"><span><?= (int)$pb['baru'] ?> pesan baru dari pelanggan</span><span>Balas</span></a></li><?php endif; ?>
    <?php if (!$tx['v'] && !($sk['menipis'] + $sk['habis']) && !$pb['baru']): ?><li class="muted">Tidak ada yang perlu ditindaklanjuti saat ini.</li><?php endif; ?>
  </ul>
</div>
<h2>Produk</h2>
<table><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Stok</th><th></th></tr>
<?php foreach ($produk as $p): ?>
<tr><td><b><?= e($p['nama']) ?></b></td><td><?= e($p['kategori']) ?></td><td><?= rupiah($p['harga']) ?></td>
<td><b><?= (int)$p['stok'] ?></b> <?= $p['stok'] <= 0 ? '<span class="badge m-baru">Habis</span>' : ($p['stok'] < 10 ? '<span class="badge m-baru">Menipis</span>' : '') ?> <a href="stok.php"><small>Kelola</small></a></td>
<td><form method="post" onsubmit="return confirm('Hapus produk ini?')"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn small danger">Hapus</button></form></td></tr>
<?php endforeach; ?></table>
<h2>Tambah Produk</h2>
<form class="form" method="post"><input type="hidden" name="aksi" value="tambah">
<label>Nama <input name="nama" required></label><label>Asal <input name="asal" required></label>
<label>Kategori <select name="kategori"><option>Biji</option><option>Bubuk</option><option>Minuman</option></select></label>
<label>Harga (Rp) <input type="number" name="harga" min="0" required></label>
<label>Stok <input type="number" name="stok" min="0" required></label>
<label class="full">Deskripsi <textarea name="deskripsi" rows="2"></textarea></label>
<button class="btn full">Tambah</button></form>
</div></body></html>
