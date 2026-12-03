<?php
require 'config.php';
if (me()) { header('Location: index.php'); exit; }
$judul = 'Buat Akun'; $sub = 'Daftar gratis untuk memesan kopi dan memantau pesanan Anda.';
$err = ''; $v = ['nama' => '', 'email' => '', 'telepon' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
    if ($v['nama'] === '' || $v['telepon'] === '') $err = 'Nama dan nomor WhatsApp wajib diisi.';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif (strlen($pw) < 6) $err = 'Password minimal 6 karakter.';
    elseif ($pw !== $pw2) $err = 'Konfirmasi password tidak sama.';
    else {
        $c = $conn->prepare('SELECT id FROM pengguna WHERE email=?'); $c->bind_param('s', $v['email']); $c->execute();
        if ($c->get_result()->num_rows) $err = 'Email sudah terdaftar. Silakan masuk.';
        else {
            $h = password_hash($pw, PASSWORD_DEFAULT);
            $st = $conn->prepare('INSERT INTO pengguna (nama,email,telepon,password) VALUES (?,?,?,?)');
            $st->bind_param('ssss', $v['nama'], $v['email'], $v['telepon'], $h); $st->execute();
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $conn->insert_id, 'nama' => $v['nama'], 'email' => $v['email'], 'telepon' => $v['telepon']];
            flash('Akun berhasil dibuat. Selamat datang, ' . $v['nama'] . '!');
            header('Location: index.php'); exit;
        }
    }
}
?>
<?php require 'partials/auth_top.php'; ?>
<?php if ($err): ?><div class="flash err"><?= e($err) ?></div><?php endif; ?>
<form class="auth-form" method="post">
  <label class="fld">Nama lengkap<input name="nama" value="<?= e($v['nama']) ?>" autocomplete="name" required autofocus></label>
  <label class="fld">Email<input type="email" name="email" value="<?= e($v['email']) ?>" autocomplete="email" required></label>
  <label class="fld">No. WhatsApp<input type="tel" name="telepon" value="<?= e($v['telepon']) ?>" autocomplete="tel" placeholder="08xxxxxxxxxx" required></label>
  <div class="row2">
    <label class="fld">Password<span class="pw"><input type="password" name="password" minlength="6" autocomplete="new-password" required><button type="button" aria-label="Tampilkan atau sembunyikan password">Lihat</button></span><small class="hint">Minimal 6 karakter</small></label>
    <label class="fld">Ulangi password<span class="pw"><input type="password" name="password2" minlength="6" autocomplete="new-password" required><button type="button" aria-label="Tampilkan atau sembunyikan password">Lihat</button></span></label>
  </div>
  <button class="btn full">Daftar</button>
</form>
<p class="auth-alt">Sudah punya akun? <a href="masuk.php">Masuk</a></p>
<?php require 'partials/auth_bottom.php'; ?>
