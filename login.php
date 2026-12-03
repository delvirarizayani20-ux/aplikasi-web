<?php
require '../config.php';
if (!empty($_SESSION['admin'])) { header('Location: index.php'); exit; }
$judul = 'Masuk Admin'; $sub = 'Khusus pengelola Aroma Nusa Kopi.'; $base = '../';
$sidetext = 'Kelola produk, pesanan, dan pesan pelanggan dari satu dashboard.';
$err = ''; $user = '';
if (($_SESSION['kunci'] ?? 0) > time()) {
    $err = 'Terlalu banyak percobaan. Coba lagi dalam ' . ($_SESSION['kunci'] - time()) . ' detik.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $st = $conn->prepare('SELECT * FROM admin WHERE username=?');
    $st->bind_param('s', $user); $st->execute();
    $a = $st->get_result()->fetch_assoc();
    $pw = $_POST['password'] ?? ''; $tersimpan = $a['password'] ?? ''; $ok = false; $naikkan = false;
    if ($a) {
        if (password_verify($pw, $tersimpan)) { $ok = true; }
        elseif (!preg_match('/^\$2[aby]\$/', $tersimpan)) {
            // Password yang dimasukkan manual lewat phpMyAdmin (teks biasa atau MD5): diterima sekali, lalu otomatis diamankan.
            if (hash_equals($tersimpan, $pw) || (preg_match('/^[a-f0-9]{32}$/i', $tersimpan) && hash_equals(strtolower($tersimpan), md5($pw)))) { $ok = true; $naikkan = true; }
        }
    }
    if ($ok) {
        if ($naikkan) {
            $h = password_hash($pw, PASSWORD_DEFAULT);
            $up = $conn->prepare('UPDATE admin SET password=? WHERE id=?'); $up->bind_param('si', $h, $a['id']); $up->execute();
        }
        session_regenerate_id(true);
        $_SESSION['admin'] = $a['username'];
        unset($_SESSION['gagal'], $_SESSION['kunci']);
        header('Location: index.php'); exit;
    }
    $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
    if ($_SESSION['gagal'] >= 5) { $_SESSION['kunci'] = time() + 60; $_SESSION['gagal'] = 0; }
    $err = 'Username atau password salah.';
}
require '../partials/auth_top.php';
?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<form class="auth-form" method="post">
  <label class="fld">Username<input name="username" value="<?= e($user) ?>" autocomplete="username" required autofocus></label>
  <label class="fld">Password<span class="pw"><input type="password" name="password" autocomplete="current-password" required><button type="button" aria-label="Tampilkan atau sembunyikan password">Lihat</button></span></label>
  <button class="btn full">Masuk</button>
</form>
<p class="auth-alt"><a href="../index.php">Kembali ke situs</a></p>
<p class="hint" style="text-align:center;margin-top:14px">Lupa password? Buka <code>admin/atur-ulang.php</code> dari komputer server.</p>
<?php require '../partials/auth_bottom.php'; ?>
