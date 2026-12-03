<?php
require '../config.php';
require_once __DIR__ . '/../partials/lokasi.php';
require_once __DIR__ . '/../partials/peta.php';
require_once __DIR__ . '/../partials/lokasi_gambar.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $prov = trim($_POST['provinsi'] ?? ''); $kota = trim($_POST['kota'] ?? ''); $wl = $_POST['wilayah'] ?? ''; $ak = isset($_POST['aktif']) ? 1 : 0; $ur = (int)($_POST['urut'] ?? 100);
    $lat = ($_POST['lat'] ?? '') !== '' ? (float)$_POST['lat'] : null; $lon = ($_POST['lon'] ?? '') !== '' ? (float)$_POST['lon'] : null;
    if ($aksi === 'hapus') { $d = $conn->prepare('DELETE FROM lokasi WHERE id=?'); $d->bind_param('i', $id); $d->execute(); flash('Lokasi dihapus.'); }
    elseif ($prov === '' || $kota === '' || !in_array($wl, WILAYAH, true)) flash('Provinsi, kota, dan wilayah wajib diisi.', 'err');
    elseif ($aksi === 'simpan') { $u = $conn->prepare('UPDATE lokasi SET provinsi=?, kota=?, wilayah=?, aktif=?, urut=?, lat=?, lon=? WHERE id=?'); $u->bind_param('sssiiddi', $prov, $kota, $wl, $ak, $ur, $lat, $lon, $id); $u->execute(); $pe = (!empty($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) ? simpan_foto_lokasi($kota, $_FILES['foto']) : ''; flash($pe ? 'Lokasi disimpan, tetapi foto gagal: ' . $pe : 'Lokasi disimpan.', $pe ? 'err' : 'ok'); }
    elseif ($aksi === 'hapusfoto') { hapus_foto_lokasi($kota); flash('Foto dihapus. Gambar ilustrasi dipakai kembali.'); }
    elseif ($aksi === 'tambah') { $u = $conn->prepare('INSERT INTO lokasi (provinsi,kota,wilayah,aktif,urut,lat,lon) VALUES (?,?,?,1,?,?,?)'); $u->bind_param('sssidd', $prov, $kota, $wl, $ur, $lat, $lon); $u->execute(); flash('Lokasi ditambahkan.'); }
    header('Location: lokasi.php'); exit;
}
$rows = $conn->query('SELECT * FROM lokasi ORDER BY urut, id')->fetch_all(MYSQLI_ASSOC);
$aktifN = count(array_filter($rows, fn($r) => $r['aktif']));
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Lokasi — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><link rel="stylesheet" href="../assets/lokasi.css?v=<?= filemtime(__DIR__.'/../assets/lokasi.css') ?>"><link rel="stylesheet" href="../assets/lokasi-gambar.css?v=<?= filemtime(__DIR__.'/../assets/lokasi-gambar.css') ?>"><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a><?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<h2>Lokasi Kopi Tersebar</h2>
<p class="muted">Kota yang aktif tampil di halaman Tentang. Nonaktifkan kota yang belum Anda layani agar informasi di website tetap benar. Saat ini <b><?= $aktifN ?></b> dari <?= count($rows) ?> lokasi aktif.</p><br>
<table><tr><th>Provinsi</th><th>Kota</th><th>Wilayah</th><th>Lintang</th><th>Bujur</th><th>Urut</th><th>Aktif</th><th>Gambar</th><th></th></tr>
<?php foreach ($rows as $r): $fid = 'f' . $r['id']; ?>
<tr><td><input form="<?= $fid ?>" name="provinsi" value="<?= e($r['provinsi']) ?>" required></td>
<td><input form="<?= $fid ?>" name="kota" value="<?= e($r['kota']) ?>" required></td>
<td><select form="<?= $fid ?>" name="wilayah"><?php foreach (WILAYAH as $w): ?><option <?= $r['wilayah'] === $w ? 'selected' : '' ?>><?= e($w) ?></option><?php endforeach; ?></select></td>
<td><input form="<?= $fid ?>" name="lat" value="<?= e((string)$r['lat']) ?>" style="width:90px" placeholder="-6.2"></td><td><input form="<?= $fid ?>" name="lon" value="<?= e((string)$r['lon']) ?>" style="width:90px" placeholder="106.8"></td>
<td><input form="<?= $fid ?>" type="number" name="urut" value="<?= (int)$r['urut'] ?>" style="width:72px"></td>
<td><input form="<?= $fid ?>" type="checkbox" name="aktif" <?= $r['aktif'] ? 'checked' : '' ?>></td>
<td><?php $g = gambar_lokasi($r['kota']); if ($g): ?><img class="thumb-lok" src="../<?= e($g) ?>" alt=""><?php endif; ?><input form="<?= $fid ?>" type="file" name="foto" accept="image/jpeg,image/png,image/webp" style="max-width:170px"><small class="muted"><?= $g && substr($g, -4) === '.svg' ? 'Ilustrasi' : ($g ? 'Foto' : 'Belum ada') ?></small></td>
<td><form id="<?= $fid ?>" method="post" enctype="multipart/form-data" class="sf"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn small" name="aksi" value="simpan">Simpan</button><button class="btn small ghost" name="aksi" value="hapusfoto" formnovalidate title="Kembali memakai ilustrasi">Hapus foto</button><button class="btn small danger" name="aksi" value="hapus" formnovalidate onclick="return confirm('Hapus lokasi ini?')">Hapus</button></form></td></tr>
<?php endforeach; ?></table>
<h2>Tambah Lokasi</h2>
<form class="form" method="post"><input type="hidden" name="aksi" value="tambah"><input type="hidden" name="urut" value="100">
<label>Provinsi<input name="provinsi" required></label><label>Kota<input name="kota" required></label>
<label>Wilayah<select name="wilayah"><?php foreach (WILAYAH as $w): ?><option><?= e($w) ?></option><?php endforeach; ?></select></label>
<label>Lintang (lat)<input name="lat" placeholder="-6.2088"></label><label>Bujur (lon)<input name="lon" placeholder="106.8456"></label>
<button class="btn full">Tambah</button></form><p class="muted">Isi lintang dan bujur agar kota tampil sebagai titik di peta (contoh: Jakarta -6.2088 dan 106.8456).</p>
</div></body></html>
