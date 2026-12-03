<?php
require '../config.php';
require_once __DIR__ . '/../partials/pembayaran.php';
require_once __DIR__ . '/../partials/pesan_skema.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if (empty($_SESSION['skema4'])) {
    $conn->query("CREATE TABLE IF NOT EXISTS stok_log (id INT AUTO_INCREMENT PRIMARY KEY, produk_id INT NOT NULL, perubahan INT NOT NULL, stok_akhir INT NOT NULL, catatan VARCHAR(120) NOT NULL DEFAULT '', dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(produk_id))");
    $_SESSION['skema4'] = 1;
}
const BATAS_MENIPIS = 10;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0); $jml = (int)($_POST['jumlah'] ?? 0); $cat = mb_substr(trim($_POST['catatan'] ?? ''), 0, 120);
    if (!in_array($aksi, ['tambah', 'kurangi', 'atur'], true) || $jml < 0 || $jml > 100000 || ($aksi !== 'atur' && $jml < 1)) flash('Jumlah tidak valid.', 'err');
    else {
        $conn->begin_transaction();
        $s = $conn->prepare('SELECT nama, stok FROM produk WHERE id=? FOR UPDATE'); $s->bind_param('i', $id); $s->execute();
        $p = $s->get_result()->fetch_assoc();
        if (!$p) { $conn->rollback(); flash('Produk tidak ditemukan.', 'err'); }
        else {
            $lama = (int)$p['stok'];
            $baru = $aksi === 'tambah' ? $lama + $jml : ($aksi === 'kurangi' ? max(0, $lama - $jml) : $jml);
            $u = $conn->prepare('UPDATE produk SET stok=? WHERE id=?'); $u->bind_param('ii', $baru, $id); $u->execute();
            $sel = $baru - $lama;
            if ($sel !== 0) { $lg = $conn->prepare('INSERT INTO stok_log (produk_id,perubahan,stok_akhir,catatan) VALUES (?,?,?,?)'); $lg->bind_param('iiis', $id, $sel, $baru, $cat); $lg->execute(); }
            $conn->commit();
            flash('Stok ' . $p['nama'] . ': ' . $lama . ' menjadi ' . $baru . '. Perubahan langsung terlihat oleh pelanggan.');
        }
    }
    header('Location: stok.php' . (!empty($_GET['f']) ? '?f=' . urlencode($_GET['f']) : '')); exit;
}
$f = $_GET['f'] ?? '';
$where = $f === 'menipis' ? 'WHERE stok BETWEEN 1 AND ' . (BATAS_MENIPIS - 1) : ($f === 'habis' ? 'WHERE stok<=0' : '');
$rows = $conn->query("SELECT * FROM produk $where ORDER BY stok ASC, nama")->fetch_all(MYSQLI_ASSOC);
$c = $conn->query('SELECT COUNT(*) n, COALESCE(SUM(stok BETWEEN 1 AND ' . (BATAS_MENIPIS - 1) . '),0) m, COALESCE(SUM(stok<=0),0) h FROM produk')->fetch_assoc();
$log = $conn->query('SELECT l.*, p.nama FROM stok_log l LEFT JOIN produk p ON p.id=l.produk_id ORDER BY l.id DESC LIMIT 25')->fetch_all(MYSQLI_ASSOC);
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Stok Produk — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><link rel="stylesheet" href="../assets/stok.css?v=<?= filemtime(__DIR__.'/../assets/stok.css') ?>"><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a><?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<h2>Stok Produk</h2>
<p class="muted">Tambah atau kurangi stok. Perubahan langsung tampil di toko; halaman pelanggan yang sedang terbuka ikut diperbarui dalam sekitar 15 detik.</p><br>
<div class="chips" style="margin-bottom:18px">
  <a class="chip <?= $f === '' ? 'on' : '' ?>" href="stok.php">Semua (<?= (int)$c['n'] ?>)</a>
  <a class="chip <?= $f === 'menipis' ? 'on' : '' ?>" href="?f=menipis">Menipis (<?= (int)$c['m'] ?>)</a>
  <a class="chip <?= $f === 'habis' ? 'on' : '' ?>" href="?f=habis">Habis (<?= (int)$c['h'] ?>)</a>
</div>
<table><tr><th>Produk</th><th>Sisa</th><th>Ubah stok</th></tr>
<?php foreach ($rows as $p): $s = (int)$p['stok']; $kls = $s <= 0 ? 'out' : ($s < BATAS_MENIPIS ? 'low' : ''); ?>
<tr><td><b><?= e($p['nama']) ?></b><br><small class="muted"><?= e($p['kategori']) ?></small></td>
<td><div class="stk"><b><?= $s ?></b><div><span class="badge <?= $kls ? 'm-baru' : 'm-dibalas' ?>"><?= $s <= 0 ? 'Habis' : ($kls ? 'Menipis' : 'Aman') ?></span><div class="bar <?= $kls ?>"><i style="width:<?= min(100, $s) ?>%"></i></div></div></div></td>
<td><form method="post" class="sf"><input type="hidden" name="id" value="<?= $p['id'] ?>">
<input type="number" name="jumlah" min="0" value="1" aria-label="Jumlah"><input name="catatan" maxlength="120" placeholder="Catatan (opsional)">
<button class="btn small" name="aksi" value="tambah">+ Tambah</button><button class="btn small ghost" name="aksi" value="kurangi">− Kurangi</button><button class="btn small ghost" name="aksi" value="atur" title="Ganti stok menjadi jumlah ini">Atur jadi</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="3">Tidak ada produk pada filter ini.</td></tr><?php endif; ?></table>
<h2>Riwayat perubahan stok</h2>
<table class="hist"><tr><th>Waktu</th><th>Produk</th><th>Perubahan</th><th>Stok akhir</th><th>Catatan</th></tr>
<?php foreach ($log as $l): ?><tr><td><?= e(date('d M Y H:i', strtotime($l['dibuat']))) ?></td><td><?= e($l['nama'] ?? '(dihapus)') ?></td><td class="<?= $l['perubahan'] > 0 ? 'plus' : 'min' ?>"><?= $l['perubahan'] > 0 ? '+' : '' ?><?= (int)$l['perubahan'] ?></td><td><?= (int)$l['stok_akhir'] ?></td><td><?= e($l['catatan']) ?></td></tr><?php endforeach; ?>
<?php if (!$log): ?><tr><td colspan="5">Belum ada perubahan stok manual.</td></tr><?php endif; ?></table>
<p class="muted">Stok juga berkurang otomatis saat pelanggan memesan, dan kembali saat pesanan dibatalkan atau kedaluwarsa.</p>
</div></body></html>
