<?php
require '../config.php';
require_once __DIR__ . '/../partials/pembayaran.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'wilayah_tambah') {
        $pr=trim($_POST['provinsi']??''); $ka=trim($_POST['kabupaten']??''); $ke=trim($_POST['kecamatan']??''); $de=trim($_POST['desa']??''); $ta=max(0,(int)($_POST['tambahan']??0));
        if ($ka==='') flash('Kabupaten/kota wajib diisi.','err'); else { $st=$conn->prepare('INSERT INTO tarif_wilayah (provinsi,kabupaten,kecamatan,desa,tambahan,aktif) VALUES (?,?,?,?,?,1)'); $st->bind_param('ssssi',$pr,$ka,$ke,$de,$ta); $st->execute(); flash('Tarif wilayah ditambahkan.'); }
    } elseif ($aksi === 'wilayah_hapus') { $id=(int)($_POST['id']??0); $st=$conn->prepare('DELETE FROM tarif_wilayah WHERE id=?'); $st->bind_param('i',$id); $st->execute(); flash('Tarif wilayah dihapus.');
    } elseif ($aksi === 'tarif') {
        $kode = $_POST['kode'] ?? ''; $das = max(0, (int)($_POST['dasar'] ?? 0)); $pk = max(0, (float)($_POST['per_km'] ?? 0)); $kh = max(1, (int)($_POST['km_per_hari'] ?? 400)); $ak = isset($_POST['aktif']) ? 1 : 0;
        $u = $conn->prepare('UPDATE tarif_kurir SET dasar=?, per_km=?, km_per_hari=?, aktif=? WHERE kode=?'); $u->bind_param('idiis', $das, $pk, $kh, $ak, $kode); $u->execute(); flash('Tarif disimpan.');
    } elseif ($aksi === 'umum') {
        simpan_pengaturan($conn, 'gudang_pusat', (string)(int)($_POST['pusat'] ?? 0));
        simpan_pengaturan($conn, 'faktor_jalan', (string)max(1, min(3, (float)($_POST['faktor'] ?? 1.2))));
        $free = isset($_POST['free_shipping']) ? 1 : 0;
        $minimum = max(0, (int)($_POST['minimum_purchase'] ?? 0));
        simpan_shipping_settings($conn, $free, $minimum, 1);
        flash('Pengaturan pengiriman disimpan.');
    }
    header('Location: tarif.php'); exit;
}
$wilayahTarif = $conn->query('SELECT * FROM tarif_wilayah ORDER BY provinsi,kabupaten,kecamatan,desa')->fetch_all(MYSQLI_ASSOC);
$tarif = $conn->query('SELECT * FROM tarif_kurir ORDER BY dasar DESC')->fetch_all(MYSQLI_ASSOC);
$lok = $conn->query('SELECT id,kota,provinsi,lat,lon FROM lokasi WHERE aktif=1 AND lat IS NOT NULL AND lon IS NOT NULL ORDER BY urut,id')->fetch_all(MYSQLI_ASSOC);
$faktor = max(1, (float)pengaturan($conn, 'faktor_jalan', 1.2)); $pusat = (int)pengaturan($conn, 'gudang_pusat', 0); $shipSet = shipping_settings($conn);
if (!$pusat) foreach ($lok as $l) if ($l['kota'] === 'Banda Aceh') $pusat = (int)$l['id'];
$A = (int)($_GET['asal'] ?? 0); $T = (int)($_GET['tujuan'] ?? 0); $sim = null;
if ($A && $T) { $a = $b = null; foreach ($lok as $l) { if ((int)$l['id'] === $A) $a = $l; if ((int)$l['id'] === $T) $b = $l; } if ($a && $b) $sim = ['a' => $a, 'b' => $b, 'km' => jarak_lokasi($a, $b, $faktor)]; }
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Tarif Kirim — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><link rel="stylesheet" href="../assets/mobile.css?v=<?= filemtime(__DIR__.'/../assets/mobile.css') ?>"><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a><?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); if ($flash): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<div class="admin">
<h2>Tarif Pengiriman</h2>
<p class="muted">Ongkos kirim dihitung dari jarak kota pengirim ke kota tujuan: <b>tarif dasar + tarif per km × jarak</b>, dibulatkan ke atas per Rp100, untuk setiap pengiriman. Tarif di bawah adalah contoh, sesuaikan dengan tarif kurir Anda.</p><br>
<div class="table-scroll"><table><tr><th>Kurir</th><th>Tarif dasar (Rp)</th><th>Per km (Rp)</th><th>Kecepatan (km per hari)</th><th>Aktif</th><th></th></tr>
<?php foreach ($tarif as $t): $f = 'f' . $t['kode']; ?><tr><td><b><?= e($t['nama']) ?></b></td>
<td><input form="<?= $f ?>" type="number" name="dasar" min="0" value="<?= (int)$t['dasar'] ?>" style="width:110px"></td>
<td><input form="<?= $f ?>" type="number" name="per_km" min="0" step="0.5" value="<?= e($t['per_km']) ?>" style="width:90px"></td>
<td><input form="<?= $f ?>" type="number" name="km_per_hari" min="1" value="<?= (int)$t['km_per_hari'] ?>" style="width:90px"></td>
<td><input form="<?= $f ?>" type="checkbox" name="aktif" <?= $t['aktif'] ? 'checked' : '' ?>></td>
<td><form id="<?= $f ?>" method="post"><input type="hidden" name="aksi" value="tarif"><input type="hidden" name="kode" value="<?= e($t['kode']) ?>"><button class="btn small">Simpan</button></form></td></tr><?php endforeach; ?></table></div>
<p class="muted">Opsi "Ambil di tempat" hanya muncul bila semua barang dikirim dari kota yang sama dengan tujuan.</p>
<h2>Tarif tambahan per wilayah</h2>
<p class="muted">Atur tarif khusus sampai tingkat kabupaten, kecamatan, atau desa. Kolom yang dikosongkan berlaku untuk seluruh tingkat di bawahnya. Prioritas otomatis: desa → kecamatan → kabupaten. Nominal ini ditambahkan ke ongkir kurir, bukan menggantikan tarif jarak.</p>
<form class="form" method="post"><input type="hidden" name="aksi" value="wilayah_tambah">
<label>Provinsi (opsional)<input name="provinsi" placeholder="Aceh"></label><label>Kabupaten/Kota *<input name="kabupaten" required placeholder="Kabupaten/Kota"></label>
<label>Kecamatan (opsional)<input name="kecamatan" placeholder="Nama kecamatan"></label><label>Desa/Kelurahan (opsional)<input name="desa" placeholder="Nama desa/kelurahan"></label>
<label>Tambahan ongkir (Rp)<input type="number" name="tambahan" min="0" step="500" value="0" required></label><button class="btn full">Tambah tarif wilayah</button></form>
<?php if ($wilayahTarif): ?><div class="table-scroll"><table><tr><th>Provinsi</th><th>Kabupaten/Kota</th><th>Kecamatan</th><th>Desa/Kelurahan</th><th>Tambahan</th><th></th></tr>
<?php foreach ($wilayahTarif as $w): ?><tr><td><?= e($w['provinsi'] ?: 'Semua') ?></td><td><?= e($w['kabupaten']) ?></td><td><?= e($w['kecamatan'] ?: 'Semua') ?></td><td><?= e($w['desa'] ?: 'Semua') ?></td><td><b><?= rupiah($w['tambahan']) ?></b></td><td><form method="post" onsubmit="return confirm('Hapus tarif wilayah ini?')"><input type="hidden" name="aksi" value="wilayah_hapus"><input type="hidden" name="id" value="<?= (int)$w['id'] ?>"><button class="btn small danger">Hapus</button></form></td></tr><?php endforeach; ?></table></div><?php else: ?><p class="muted">Belum ada tarif khusus. Sistem memakai tarif dasar berdasarkan jarak sampai admin menambahkan aturan wilayah.</p><?php endif; ?>
<h2>Pengaturan umum</h2>
<form class="form" method="post"><input type="hidden" name="aksi" value="umum">
<label>Gudang pusat (dipakai bila stok kota tidak ada)<select name="pusat"><?php foreach ($lok as $l): ?><option value="<?= $l['id'] ?>" <?= (int)$l['id'] === $pusat ? 'selected' : '' ?>><?= e($l['kota'] . ', ' . $l['provinsi']) ?></option><?php endforeach; ?></select></label>
<label>Faktor jarak jalan (1 sampai 3)<input type="number" name="faktor" min="1" max="3" step="0.05" value="<?= e($faktor) ?>"></label>
<label><span><input type="checkbox" name="free_shipping" <?= (int)$shipSet['free_shipping'] ? 'checked' : '' ?>> Aktifkan gratis ongkir</span></label>
<label>Minimum pembelian gratis ongkir (Rp)<input type="number" name="minimum_purchase" min="0" value="<?= (int)$shipSet['minimum_purchase'] ?>"></label>
<button class="btn full">Simpan pengaturan</button></form>
<p class="muted">Jika pelanggan mengizinkan GPS, jarak dihitung dari koordinat gudang/toko pengirim ke titik GPS pelanggan. Tanpa GPS, sistem memakai pusat kota tujuan. Faktor jarak jalan dipakai agar jarak garis lurus lebih mendekati rute darat.</p>
<h2>Simulasi ongkir</h2>
<form class="form" method="get"><label>Kota pengirim<select name="asal"><?php foreach ($lok as $l): ?><option value="<?= $l['id'] ?>" <?= (int)$l['id'] === $A ? 'selected' : '' ?>><?= e($l['kota']) ?></option><?php endforeach; ?></select></label>
<label>Kota tujuan<select name="tujuan"><?php foreach ($lok as $l): ?><option value="<?= $l['id'] ?>" <?= (int)$l['id'] === $T ? 'selected' : '' ?>><?= e($l['kota']) ?></option><?php endforeach; ?></select></label><button class="btn full">Hitung</button></form><br>
<?php if ($sim): ?><table><tr><th colspan="3">Jarak <?= e($sim['a']['kota']) ?> ke <?= e($sim['b']['kota']) ?>: <b><?= number_format($sim['km'], 1, ',', '.') ?> km</b></th></tr>
<?php foreach ($tarif as $t): if ($t['kode'] === 'ambil') continue; $h = (int)ceil($sim['km'] / max(1, (int)$t['km_per_hari'])) + 1; ?><tr><td><?= e($t['nama']) ?></td><td><b><?= rupiah(ongkir_tarif($t, $sim['km'])) ?></b></td><td>Estimasi <?= $h ?>–<?= $h + 1 ?> hari</td></tr><?php endforeach; ?></table><?php endif; ?>
</div></body></html>
