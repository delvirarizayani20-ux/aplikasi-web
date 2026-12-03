<?php
require '../config.php';
require_once __DIR__ . '/../partials/pembayaran.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['aksi'] ?? '') === 'simpan') {
        $id = (int)$_POST['id']; $no = trim($_POST['nomor'] ?? ''); $an = trim($_POST['atas_nama'] ?? ''); $ak = isset($_POST['aktif']) ? 1 : 0; $ur = (int)($_POST['urut'] ?? 0);
        $u = $conn->prepare('UPDATE metode_bayar SET nomor=?, atas_nama=?, aktif=?, urut=? WHERE id=?'); $u->bind_param('ssiii', $no, $an, $ak, $ur, $id); $u->execute(); flash('Metode pembayaran disimpan.');
    } elseif (($_POST['aksi'] ?? '') === 'tambah') {
        $nama = trim($_POST['nama'] ?? ''); $jenis = $_POST['jenis'] ?? 'bank'; $kode = trim(preg_replace('/[^a-z0-9]+/', '', strtolower($nama)));
        if ($nama === '' || $kode === '' || !in_array($jenis, ['bank', 'ewallet', 'qris', 'cod'], true)) flash('Nama dan jenis wajib diisi.', 'err');
        else { $u = $conn->prepare('INSERT IGNORE INTO metode_bayar (kode,nama,jenis,nomor,atas_nama,aktif,urut) VALUES (?,?,?,?,?,1,50)'); $no = trim($_POST['nomor'] ?? ''); $an = trim($_POST['atas_nama'] ?? ''); $u->bind_param('sssss', $kode, $nama, $jenis, $no, $an); $u->execute(); flash('Metode ditambahkan.'); }
    }
    header('Location: metode.php'); exit;
}
$rows = $conn->query('SELECT * FROM metode_bayar ORDER BY urut,id')->fetch_all(MYSQLI_ASSOC);
$contoh = array_filter($rows, fn($m) => $m['aktif'] && in_array($m['jenis'], ['bank', 'ewallet'], true) && in_array($m['nomor'], ['1234567890', '081234567890'], true));
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Metode Pembayaran — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><?= css_bayar('../') ?><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a>
<?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<h2>Metode Pembayaran</h2>
<?php if ($contoh): ?><div class="flash err" style="border-radius:10px;text-align:left;margin-bottom:16px"><b>Perhatian:</b> <?= count($contoh) ?> metode masih memakai nomor contoh. Ganti dengan rekening atau nomor e-wallet Anda yang sebenarnya, atau nonaktifkan, sebelum website dipakai pelanggan.</div><?php endif; ?>
<p class="muted">Untuk QRIS, simpan gambar kode QRIS Anda sebagai <code>assets/qris.png</code>.</p><br>
<table><tr><th>Metode</th><th>Nomor rekening atau e-wallet</th><th>Atas nama</th><th>Urut</th><th>Aktif</th><th></th></tr>
<?php foreach ($rows as $m): $fid = 'f' . $m['id']; ?>
<tr><td><b><?= e($m['nama']) ?></b><br><small><?= e($m['jenis']) ?></small></td>
<td><input form="<?= $fid ?>" name="nomor" value="<?= e($m['nomor']) ?>" <?= in_array($m['jenis'], ['qris', 'cod'], true) ? 'disabled placeholder="Tidak diperlukan"' : '' ?>></td>
<td><input form="<?= $fid ?>" name="atas_nama" value="<?= e($m['atas_nama']) ?>"></td>
<td><input form="<?= $fid ?>" type="number" name="urut" value="<?= (int)$m['urut'] ?>" style="width:70px"></td>
<td><input form="<?= $fid ?>" type="checkbox" name="aktif" <?= $m['aktif'] ? 'checked' : '' ?>></td>
<td><form id="<?= $fid ?>" method="post"><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn small">Simpan</button></form></td></tr>
<?php endforeach; ?></table>
<h2>Tambah Metode</h2>
<form class="form" method="post"><input type="hidden" name="aksi" value="tambah">
<label>Nama (mis. Bank Aceh Syariah)<input name="nama" required></label>
<label>Jenis<select name="jenis"><option value="bank">Bank</option><option value="ewallet">E-wallet</option><option value="qris">QRIS</option><option value="cod">COD</option></select></label>
<label>Nomor<input name="nomor"></label><label>Atas nama<input name="atas_nama"></label>
<button class="btn full">Tambah</button></form></div></body></html>
