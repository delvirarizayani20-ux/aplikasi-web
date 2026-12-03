<?php
require '../config.php';
require_once __DIR__ . '/../partials/lokasi.php';
require_once __DIR__ . '/../partials/peta.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
$up = $conn->prepare('INSERT INTO distribusi (lokasi_id,produk_id,jumlah) VALUES (?,?,?) ON DUPLICATE KEY UPDATE jumlah=VALUES(jumlah)');
$ambil = function ($sql) use ($conn) { return $conn->query($sql)->fetch_all(MYSQLI_ASSOC); };
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? ''; $lid = (int)($_POST['lokasi'] ?? 0);
    if ($aksi === 'simpan') {
        foreach (($_POST['j'] ?? []) as $pid => $v) { $pid = (int)$pid; $j = max(0, min(10000000, (int)$v)); $up->bind_param('iii', $lid, $pid, $j); $up->execute(); }
        flash('Distribusi kota disimpan.');
    } elseif ($aksi === 'massal') {
        $wl = $_POST['wilayah'] ?? ''; $pr = (int)($_POST['produk'] ?? 0); $j = max(0, min(10000000, (int)($_POST['jumlah'] ?? 0)));
        $kota = $ambil('SELECT id, wilayah FROM lokasi WHERE aktif=1'); $prod = $ambil('SELECT id FROM produk'); $n = 0;
        foreach ($kota as $k) { if ($wl !== '' && $k['wilayah'] !== $wl) continue; foreach ($prod as $p) { if ($pr && (int)$p['id'] !== $pr) continue; $a = (int)$k['id']; $b = (int)$p['id']; $up->bind_param('iii', $a, $b, $j); $up->execute(); $n++; } }
        flash("Diisi $n data distribusi.");
    } elseif ($aksi === 'demo') {
        $bobot = ['Jawa' => 3, 'Sumatra' => 2, 'Sulawesi' => 1.5, 'Kalimantan' => 1.5, 'Bali & Nusa Tenggara' => 1.2, 'Maluku' => 0.7, 'Papua' => 0.6];
        mt_srand(2026); $kota = $ambil('SELECT id, wilayah FROM lokasi WHERE aktif=1'); $prod = $ambil('SELECT id FROM produk');
        foreach ($kota as $k) foreach ($prod as $p) { $j = (int)round(($bobot[$k['wilayah']] ?? 1) * mt_rand(5, 30)); $a = (int)$k['id']; $b = (int)$p['id']; $up->bind_param('iii', $a, $b, $j); $up->execute(); }
        flash('Data contoh (demo) terisi. Ganti dengan angka sebenarnya sebelum website dipakai.');
    } elseif ($aksi === 'kosong') { $conn->query('DELETE FROM distribusi'); flash('Semua data distribusi dikosongkan.'); }
    header('Location: distribusi.php' . ($lid ? '?l=' . $lid : '')); exit;
}
$kota = $ambil('SELECT l.*, COALESCE((SELECT SUM(jumlah) FROM distribusi d WHERE d.lokasi_id=l.id),0) total FROM lokasi l ORDER BY urut, id');
$produk = $ambil('SELECT id, nama, kategori FROM produk ORDER BY kategori, nama');
$pilih = (int)($_GET['l'] ?? ($kota[0]['id'] ?? 0));
$cur = null; foreach ($kota as $k) if ((int)$k['id'] === $pilih) $cur = $k;
$nilai = []; if ($cur) foreach ($ambil('SELECT produk_id, jumlah FROM distribusi WHERE lokasi_id=' . (int)$cur['id']) as $x) $nilai[$x['produk_id']] = (int)$x['jumlah'];
$wt = []; foreach ($kota as $k) $wt[$k['wilayah']] = ($wt[$k['wilayah']] ?? 0) + (int)$k['total'];
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Distribusi — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><link rel="stylesheet" href="../assets/lokasi.css?v=<?= filemtime(__DIR__.'/../assets/lokasi.css') ?>"><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a><?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<h2>Distribusi Produk ke Wilayah</h2>
<p class="muted">Isi stok tiap produk yang tersedia di tiap kota. Pesanan pelanggan otomatis diambil dari kota mereka, atau kota terdekat yang masih punya stok, lalu stok kota berkurang. Angka ini juga tampil di peta halaman Tentang.</p><br>
<table><tr><th>Wilayah</th><th>Total unit</th></tr><?php foreach (WILAYAH as $w): ?><tr><td><?= e($w) ?></td><td><b><?= number_format($wt[$w] ?? 0, 0, ',', '.') ?></b></td></tr><?php endforeach; ?></table>
<h2>Isi per kota</h2>
<form method="get" class="sf" style="margin-bottom:14px"><select name="l" onchange="this.form.submit()"><?php foreach ($kota as $k): ?><option value="<?= $k['id'] ?>" <?= (int)$k['id'] === $pilih ? 'selected' : '' ?>><?= e($k['kota'] . ' (' . $k['provinsi'] . ')') ?> — <?= number_format($k['total'], 0, ',', '.') ?> unit</option><?php endforeach; ?></select><noscript><button class="btn small">Buka</button></noscript></form>
<?php if ($cur): ?><form method="post"><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="lokasi" value="<?= $cur['id'] ?>">
<table><tr><th>Produk</th><th>Kategori</th><th>Jumlah unit di <?= e($cur['kota']) ?></th></tr>
<?php foreach ($produk as $p): ?><tr><td><?= e($p['nama']) ?></td><td><?= e($p['kategori']) ?></td><td><input type="number" min="0" name="j[<?= $p['id'] ?>]" value="<?= $nilai[$p['id']] ?? 0 ?>" style="width:120px"></td></tr><?php endforeach; ?></table>
<button class="btn">Simpan distribusi <?= e($cur['kota']) ?></button></form><?php endif; ?>
<h2>Isi massal</h2>
<form class="form" method="post"><input type="hidden" name="aksi" value="massal">
<label>Wilayah<select name="wilayah"><option value="">Semua wilayah</option><?php foreach (WILAYAH as $w): ?><option><?= e($w) ?></option><?php endforeach; ?></select></label>
<label>Produk<select name="produk"><option value="0">Semua produk</option><?php foreach ($produk as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['nama']) ?></option><?php endforeach; ?></select></label>
<label>Jumlah unit tiap kota<input type="number" name="jumlah" min="0" value="0" required></label><button class="btn full" onclick="return confirm('Timpa data distribusi yang dipilih?')">Terapkan</button></form>
<h2>Data contoh</h2>
<p class="muted">Untuk uji tampilan atau presentasi. Angka yang dibuat hanyalah contoh, bukan data sebenarnya.</p><br>
<form method="post" class="sf"><button class="btn ghost" name="aksi" value="demo" onclick="return confirm('Isi semua kota dengan data contoh?')">Isi data contoh</button><button class="btn small danger" name="aksi" value="kosong" onclick="return confirm('Hapus semua data distribusi?')">Kosongkan semua</button></form>
</div></body></html>
