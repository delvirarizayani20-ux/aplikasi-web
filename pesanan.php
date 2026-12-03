<?php
require '../config.php';
require_once __DIR__ . '/../partials/pembayaran.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $baru = $_POST['status'] ?? ''; $resi = trim($_POST['resi'] ?? '');
    $s = $conn->prepare('SELECT status FROM transaksi WHERE id=?'); $s->bind_param('i', $id); $s->execute(); $o = $s->get_result()->fetch_assoc();
    $mati = ['dibatalkan', 'kedaluwarsa'];
    if (!$o || !isset(STATUS[$baru])) flash('Data tidak valid.', 'err');
    elseif (in_array($o['status'], $mati, true) && !in_array($baru, $mati, true)) flash('Pesanan yang dibatalkan tidak bisa diaktifkan lagi. Minta pelanggan memesan ulang.', 'err');
    else {
        if (in_array($baru, $mati, true) && !in_array($o['status'], $mati, true)) kembalikan_stok($conn, $id);
        $u = $conn->prepare('UPDATE transaksi SET status=?, resi=?, dibayar_pada=IF(?=\'dibayar\' AND dibayar_pada IS NULL, NOW(), dibayar_pada) WHERE id=?');
        $u->bind_param('sssi', $baru, $resi, $baru, $id); $u->execute(); flash('Pesanan diperbarui.');
    }
    header('Location: pesanan.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : '')); exit;
}
$f = $_GET['status'] ?? '';
$sql = "SELECT t.*, m.nama AS mnama, (SELECT GROUP_CONCAT(CONCAT(k.nama,' × ',p.jumlah) SEPARATOR ', ') FROM pesanan p LEFT JOIN produk k ON k.id=p.produk_id WHERE p.transaksi_id=t.id) AS isi, (SELECT GROUP_CONCAT(CONCAT(a.kota,' (',ROUND(s.jarak_km),' km)') SEPARATOR ', ') FROM pengiriman s JOIN lokasi a ON a.id=s.asal_lokasi_id WHERE s.transaksi_id=t.id) AS dari FROM transaksi t LEFT JOIN metode_bayar m ON m.kode=t.metode" . ($f && isset(STATUS[$f]) ? ' WHERE t.status=?' : '') . ' ORDER BY t.id DESC';
$st = $conn->prepare($sql); if ($f && isset(STATUS[$f])) $st->bind_param('s', $f); $st->execute();
$rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pesanan — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><?= css_bayar('../') ?><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a>
<?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<h2>Pesanan</h2>
<div class="chips" style="margin-bottom:18px"><a class="chip <?= $f === '' ? 'on' : '' ?>" href="pesanan.php">Semua</a>
<?php foreach (STATUS as $k => $v): ?><a class="chip <?= $f === $k ? 'on' : '' ?>" href="?status=<?= $k ?>"><?= e($v) ?></a><?php endforeach; ?></div>
<table><tr><th>Pesanan</th><th>Pelanggan</th><th>Isi</th><th>Pembayaran</th><th>Status dan resi</th></tr>
<?php foreach ($rows as $o): ?>
<tr><td><b><?= e($o['kode']) ?></b><br><small><?= e(date('d M Y H:i', strtotime($o['dibuat']))) ?></small><br><a href="../invoice.php?kode=<?= urlencode($o['kode']) ?>" target="_blank">Invoice</a></td>
<td><?= e($o['nama']) ?><br><small><?= e($o['telepon']) ?><br><?= e($o['alamat']) ?><?= $o['catatan'] ? '<br><i>Catatan: ' . e($o['catatan']) . '</i>' : '' ?></small></td>
<td><?= e($o['isi'] ?? '') ?><br><small><?= e(KURIR[$o['kurir']][0] ?? $o['kurir']) ?></small><?php if (!empty($o['dari'])): ?><br><small><b>Kirim dari:</b> <?= e($o['dari']) ?></small><?php endif; ?></td>
<td><b><?= rupiah($o['total']) ?></b><br><small><?= e($o['mnama'] ?? $o['metode']) ?></small><br>
<?php if ($o['bukti']): ?><a href="../uploads/bukti/<?= e($o['bukti']) ?>" target="_blank"><b>Lihat bukti</b></a><?php else: ?><small class="muted">Belum ada bukti</small><?php endif; ?></td>
<td><form method="post"><input type="hidden" name="id" value="<?= $o['id'] ?>">
<select name="status"><?php foreach (STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
<input name="resi" value="<?= e($o['resi'] ?? '') ?>" placeholder="No. resi" style="margin:6px 0;width:100%"><button class="btn small">Simpan</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">Belum ada pesanan.</td></tr><?php endif; ?></table></div></body></html>
