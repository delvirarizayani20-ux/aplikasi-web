<?php
require '../config.php';
$lokal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (!$lokal) { http_response_code(403); die('Halaman ini hanya bisa dibuka dari komputer server (localhost).'); }
$pesan = ''; $ok = false; $user = 'admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
    if ($user === '' || strlen($pw) < 8) { $pesan = 'Isi username dan password minimal 8 karakter.'; }
    else {
        $h = password_hash($pw, PASSWORD_DEFAULT);
        $c = $conn->prepare('SELECT id FROM admin WHERE username=?'); $c->bind_param('s', $user); $c->execute();
        if ($c->get_result()->num_rows) { $q = $conn->prepare('UPDATE admin SET password=? WHERE username=?'); }
        else { $q = $conn->prepare('INSERT INTO admin (password, username) VALUES (?, ?)'); }
        $q->bind_param('ss', $h, $user); $q->execute();
        $ok = true; $pesan = 'Berhasil. Akun admin "' . $user . '" siap dipakai. Sekarang HAPUS file admin/atur-ulang.php demi keamanan.';
    }
}
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Atur Ulang Admin — Admin Aroma Nusa Kopi</title><link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>"><link rel="icon" href="../assets/favicon.png"></head><body>
<header class="nav"><a class="brand" href="index.php"><img src="../assets/logo-nav.png" alt="" width="46" height="46">Aroma Nusa <span>Admin</span></a>
<div class="actions"><a class="user-link" href="index.php">Dashboard</a><a class="user-link" href="../index.php">Lihat Situs</a><a class="user-link" href="logout.php">Keluar</a></div></header>
<div class="admin" style="max-width:520px">
<h2>Atur Ulang Akun Admin</h2>
<p class="muted">Membuat akun admin baru atau mengganti password akun yang ada. Hanya bisa dibuka dari komputer ini.</p><br>
<?php if ($pesan): ?><div class="flash <?= $ok ? 'ok' : 'err' ?>" style="border-radius:10px;margin-bottom:14px"><?= e($pesan) ?></div><?php endif; ?>
<form class="auth-form" method="post">
  <label class="fld">Username<input name="username" value="<?= e($user) ?>" required></label>
  <label class="fld">Password baru<input type="password" name="password" minlength="8" autocomplete="new-password" required><small class="hint">Minimal 8 karakter</small></label>
  <button class="btn">Simpan</button>
</form><p style="margin-top:18px"><a href="login.php"><b>Ke halaman masuk admin</b></a></p></div></body></html>
