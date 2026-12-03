<?php
require 'config.php';
require_once __DIR__ . '/partials/pesan_skema.php';
$me = me();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$me) { flash('Masuk atau daftar dulu untuk mengirim pesan.', 'err'); header('Location: masuk.php'); exit; }
    $pesan = trim($_POST['pesan'] ?? '');
    if (!empty($_POST['website'])) { header('Location: kontak.php'); exit; }
    if (mb_strlen($pesan) < 5 || mb_strlen($pesan) > 2000) flash('Tulis pesan antara 5 sampai 2000 karakter.', 'err');
    elseif (time() - ($_SESSION['kontak_t'] ?? 0) < 20) flash('Mohon tunggu sebentar sebelum mengirim pesan lagi.', 'err');
    else {
        $st = $conn->prepare('INSERT INTO pesan_kontak (user_id,nama,email,pesan) VALUES (?,?,?,?)');
        $st->bind_param('isss', $me['id'], $me['nama'], $me['email'], $pesan); $st->execute();
        $_SESSION['kontak_t'] = time();
        flash('Pesan terkirim. Balasan kami akan muncul di halaman Akun, bagian Pesan saya.');
    }
    header('Location: kontak.php'); exit;
}
$judul = 'Kontak'; $aktif = 'kontak'; $sub = 'Kami senang mendengar pertanyaan dan permintaan Anda.';
require 'partials/header.php';
?>
<section class="weave"><div class="wrap kontak">
  <div><h2>Punya pertanyaan atau pesanan khusus?</h2><p>Tulis pesan Anda di sini dan kami balas di halaman Akun, atau langsung chat kami di WhatsApp.</p>
  <a class="btn" href="https://wa.me/<?= WA_NUMBER ?>" target="_blank" rel="noopener">Chat WhatsApp</a></div>
  <?php if ($me): ?>
  <form class="form" method="post" action="kontak.php">
    <p class="full muted" style="margin:0">Mengirim sebagai <b><?= e($me['nama']) ?></b> (<?= e($me['email']) ?>)</p>
    <input type="text" name="website" tabindex="-1" autocomplete="off" style="display:none" aria-hidden="true">
    <label class="full">Pesan<textarea name="pesan" rows="5" maxlength="2000" placeholder="Tulis pertanyaan atau permintaan Anda" required></textarea></label>
    <button class="btn full">Kirim pesan</button>
    <p class="full muted" style="margin:0;font-size:.85rem">Sudah pernah bertanya? Lihat balasan di <a href="akun.php#pesan"><b>Akun saya</b></a>.</p>
  </form>
  <?php else: ?>
  <div class="form"><p class="full">🔒 Untuk mengirim pesan dan menerima balasan, silakan masuk atau buat akun terlebih dahulu.</p>
    <a class="btn" href="masuk.php">Masuk</a><a class="btn ghost" href="daftar.php">Daftar</a></div>
  <?php endif; ?>
</div></section>
<?php require 'partials/footer.php'; ?>
