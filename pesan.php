<?php
require '../config.php';
require_once __DIR__ . '/../partials/pembayaran.php';
require_once __DIR__ . '/../partials/pesan_skema.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($aksi === 'balas') {
        $isi = trim($_POST['isi'] ?? '');
        if ($isi === '' || mb_strlen($isi) > 2000) flash('Tulis balasan (maksimal 2000 karakter).', 'err');
        else {
            $a = $conn->prepare('INSERT INTO balasan_kontak (pesan_id,isi) VALUES (?,?)'); $a->bind_param('is', $id, $isi); $a->execute();
            $b = $conn->prepare("UPDATE pesan_kontak SET status='dibalas' WHERE id=?"); $b->bind_param('i', $id); $b->execute();
            flash('Balasan terkirim. Pelanggan melihatnya di halaman Akun.');
        }
    } elseif ($aksi === 'dibaca') {
        $b = $conn->prepare("UPDATE pesan_kontak SET status='dibaca' WHERE id=? AND status='baru'"); $b->bind_param('i', $id); $b->execute(); flash('Ditandai sudah dibaca.');
    } elseif ($aksi === 'hapus') {
        $a = $conn->prepare('DELETE FROM balasan_kontak WHERE pesan_id=?'); $a->bind_param('i', $id); $a->execute();
        $b = $conn->prepare('DELETE FROM pesan_kontak WHERE id=?'); $b->bind_param('i', $id); $b->execute(); flash('Pesan dihapus.');
    }
    header('Location: pesan.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : '')); exit;
}
$f = $_GET['status'] ?? ''; if (!isset(STATUS_PESAN[$f])) $f = '';
$cnt = ['' => 0, 'baru' => 0, 'dibaca' => 0, 'dibalas' => 0];
$cr = $conn->query('SELECT status, COUNT(*) n FROM pesan_kontak GROUP BY status');
while ($cr && ($x = $cr->fetch_assoc())) { $cnt[$x['status']] = (int)$x['n']; $cnt[''] += (int)$x['n']; }
$sql = 'SELECT k.*, u.telepon FROM pesan_kontak k LEFT JOIN pengguna u ON u.id=k.user_id' . ($f ? ' WHERE k.status=?' : '') . " ORDER BY (k.status='baru') DESC, k.id DESC";
$st = $conn->prepare($sql); if ($f) $st->bind_param('s', $f); $st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$bal = balasan_per_pesan($conn, array_column($rows, 'id'));
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pesan Masuk — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><?= css_bayar('../') ?><?= css_pesan('../') ?><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a>
<?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<h2>Pesan Masuk</h2>
<div class="chips" style="margin-bottom:18px">
  <a class="chip <?= $f === '' ? 'on' : '' ?>" href="pesan.php">Semua (<?= $cnt[''] ?>)</a>
  <?php foreach (STATUS_PESAN as $k => $v): ?><a class="chip <?= $f === $k ? 'on' : '' ?>" href="?status=<?= $k ?>"><?= $v ?> (<?= $cnt[$k] ?>)</a><?php endforeach; ?>
</div>
<?php foreach ($rows as $m): $tel = wa_nomor($m['telepon'] ?? ''); ?>
<article class="msg">
  <div class="mh"><b><?= e($m['nama']) ?></b><span class="muted"><?= e($m['email']) ?><?= $tel ? ' · ' . e($m['telepon']) : '' ?></span>
    <span class="badge m-<?= e($m['status']) ?>"><?= e(STATUS_PESAN[$m['status']] ?? $m['status']) ?></span><small class="muted"><?= e(date('d M Y H:i', strtotime($m['dibuat']))) ?></small></div>
  <div class="thread">
    <div class="q"><?= nl2br(e($m['pesan'])) ?></div>
    <?php foreach ($bal[$m['id']] ?? [] as $b): ?><div class="a"><small>Balasan admin, <?= e(date('d M Y H:i', strtotime($b['dibuat']))) ?></small><?= nl2br(e($b['isi'])) ?></div><?php endforeach; ?>
  </div>
  <form method="post" class="rf"><input type="hidden" name="aksi" value="balas"><input type="hidden" name="id" value="<?= $m['id'] ?>">
    <textarea name="isi" rows="2" maxlength="2000" placeholder="Tulis balasan untuk <?= e($m['nama']) ?>" required></textarea><div><button class="btn small">Kirim balasan</button></div></form>
  <div class="mact">
    <?php if ($tel): ?><a class="btn ghost small" target="_blank" rel="noopener" href="https://wa.me/<?= $tel ?>?text=<?= rawurlencode('Halo ' . $m['nama'] . ', kami dari Aroma Nusa Kopi. Terkait pesan Anda: "' . mb_substr($m['pesan'], 0, 120) . '"') ?>">Balas lewat WhatsApp</a><?php endif; ?>
    <a class="btn ghost small" href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Balasan dari Aroma Nusa Kopi') ?>">Email</a>
    <?php if ($m['status'] === 'baru'): ?><form method="post"><input type="hidden" name="aksi" value="dibaca"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn ghost small">Tandai dibaca</button></form><?php endif; ?>
    <form method="post" onsubmit="return confirm('Hapus pesan ini beserta balasannya?')"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn small danger">Hapus</button></form>
  </div>
</article>
<?php endforeach; ?>
<?php if (!$rows): ?><p class="muted">Belum ada pesan<?= $f ? ' dengan status ini' : '' ?>.</p><?php endif; ?>
</div></body></html>
