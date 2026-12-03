<?php
require 'config.php';
if (me()) { header('Location: index.php'); exit; }
$judul = 'Masuk'; $sub = 'Selamat datang kembali. Masuk untuk memesan dan melihat pesanan Anda.';
$err = ''; $email = '';
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $st = $conn->prepare('SELECT * FROM pengguna WHERE email=?'); $st->bind_param('s', $email); $st->execute();
    $u = $st->get_result()->fetch_assoc();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'telepon' => $u['telepon']];
        flash('Selamat datang kembali, ' . $u['nama'] . '!');
        header('Location: index.php'); exit;
    }
    $err = 'Email atau password salah.';
}
?>
<?php require 'partials/auth_top.php'; ?>
<?php if ($flash && !$err): ?><div class="flash <?= $flash[1] ?>"><?= e($flash[0]) ?></div><?php endif; ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<form class="auth-form" method="post">
  <label class="fld">Email<input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus></label>
  <label class="fld">Password<span class="pw"><input type="password" name="password" autocomplete="current-password" required><button type="button" aria-label="Tampilkan atau sembunyikan password">Lihat</button></span></label>
  <button class="btn full">Masuk</button>
</form>
<p class="auth-alt">Belum punya akun? <a href="daftar.php">Daftar sekarang</a></p>
<?php require 'partials/auth_bottom.php'; ?>
