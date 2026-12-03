<?php
require '../config.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lama = $_POST['lama'] ?? ''; $baru = $_POST['baru'] ?? ''; $ulang = $_POST['ulang'] ?? '';
    $st = $conn->prepare('SELECT * FROM admin WHERE username=?'); $st->bind_param('s', $_SESSION['admin']); $st->execute();
    $a = $st->get_result()->fetch_assoc();
    if (!$a || !password_verify($lama, $a['password'])) $err = 'Password lama tidak cocok.';
    elseif (strlen($baru) < 8) $err = 'Password baru minimal 8 karakter.';
    elseif ($baru !== $ulang) $err = 'Konfirmasi password baru tidak sama.';
    elseif ($baru === $lama) $err = 'Password baru harus berbeda dari yang lama.';
    else {
        $h = password_hash($baru, PASSWORD_DEFAULT);
        $up = $conn->prepare('UPDATE admin SET password=? WHERE id=?'); $up->bind_param('si', $h, $a['id']); $up->execute();
        flash('Password admin berhasil diganti.');
        header('Location: index.php'); exit;
    }
}
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ganti Password — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a>
<?php require __DIR__ . '/../partials/admin_nav.php'; ?></header>
<div class="admin" style="max-width:520px">
<h2>Ganti Password</h2>
<p class="muted">Masuk sebagai <b><?= e($_SESSION['admin']) ?></b>. Gunakan password yang panjang dan tidak dipakai di tempat lain.</p><br>
<?php if ($err): ?><div class="flash err" style="border-radius:10px;margin-bottom:14px"><?= e($err) ?></div><?php endif; ?>
<form class="auth-form" method="post">
  <label class="fld">Password lama<input type="password" name="lama" autocomplete="current-password" required></label>
  <label class="fld">Password baru<input type="password" name="baru" minlength="8" autocomplete="new-password" required><small class="hint">Minimal 8 karakter</small></label>
  <label class="fld">Ulangi password baru<input type="password" name="ulang" minlength="8" autocomplete="new-password" required></label>
  <button class="btn">Simpan password</button>
</form></div></body></html>
