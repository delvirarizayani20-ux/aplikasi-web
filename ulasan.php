<?php
require '../config.php';
require_once __DIR__ . '/../partials/ulasan.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'sembunyi' || $aksi === 'tampil') { $u = $conn->prepare('UPDATE ulasan SET status=? WHERE id=?'); $u->bind_param('si', $aksi, $id); $u->execute(); flash($aksi === 'tampil' ? 'Ulasan ditampilkan.' : 'Ulasan disembunyikan.'); }
    elseif ($aksi === 'hapus') { $d = $conn->prepare('DELETE FROM ulasan WHERE id=?'); $d->bind_param('i', $id); $d->execute(); flash('Ulasan dihapus.'); }
    header('Location: ulasan.php' . (!empty($_GET['s']) ? '?s=' . urlencode($_GET['s']) : '')); exit;
}
$f = in_array($_GET['s'] ?? '', ['tampil', 'sembunyi'], true) ? $_GET['s'] : '';
$sql = 'SELECT u.*, p.nama AS produk, g.nama AS pembeli FROM ulasan u LEFT JOIN produk p ON p.id=u.produk_id LEFT JOIN pengguna g ON g.id=u.user_id' . ($f ? ' WHERE u.status=?' : '') . ' ORDER BY u.id DESC LIMIT 200';
$st = $conn->prepare($sql); if ($f) $st->bind_param('s', $f); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$c = $conn->query("SELECT COUNT(*) n, COALESCE(SUM(status='tampil'),0) t, COALESCE(SUM(status='sembunyi'),0) s FROM ulasan")->fetch_assoc();
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ulasan — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><link rel="stylesheet" href="../assets/ulasan.css?v=<?= filemtime(__DIR__.'/../assets/ulasan.css') ?>"><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a><?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<h2>Ulasan Produk</h2>
<p class="muted">Ulasan hanya bisa ditulis pembeli yang pesanannya sudah dibayar. Sembunyikan ulasan yang tidak pantas.</p><br>
<div class="chips" style="margin-bottom:18px"><a class="chip <?= $f === '' ? 'on' : '' ?>" href="ulasan.php">Semua (<?= (int)$c['n'] ?>)</a><a class="chip <?= $f === 'tampil' ? 'on' : '' ?>" href="?s=tampil">Tampil (<?= (int)$c['t'] ?>)</a><a class="chip <?= $f === 'sembunyi' ? 'on' : '' ?>" href="?s=sembunyi">Disembunyikan (<?= (int)$c['s'] ?>)</a></div>
<table><tr><th>Produk</th><th>Pembeli</th><th>Rating</th><th>Komentar</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $u): ?><tr><td><b><?= e($u['produk'] ?? '(dihapus)') ?></b></td><td><?= e($u['pembeli'] ?? '-') ?><br><small class="muted"><?= e(date('d M Y', strtotime($u['dibuat']))) ?></small></td><td><?= bintang((float)$u['rating']) ?></td><td style="max-width:320px"><?= nl2br(e($u['komentar'])) ?></td><td><span class="badge <?= $u['status'] === 'tampil' ? 'm-dibalas' : 'm-baru' ?>"><?= $u['status'] === 'tampil' ? 'Tampil' : 'Disembunyikan' ?></span></td>
<td><form method="post" class="sf"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn small ghost" name="aksi" value="<?= $u['status'] === 'tampil' ? 'sembunyi' : 'tampil' ?>"><?= $u['status'] === 'tampil' ? 'Sembunyikan' : 'Tampilkan' ?></button><button class="btn small danger" name="aksi" value="hapus" onclick="return confirm('Hapus ulasan ini?')">Hapus</button></form></td></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">Belum ada ulasan.</td></tr><?php endif; ?></table>
</div></body></html>
