<?php
require 'config.php';
require_once __DIR__ . '/partials/pembayaran.php';
$kode = strtoupper(trim($_GET['kode'] ?? ''));
$st = $conn->prepare('SELECT kode,nama,status,kurir,resi,dibuat FROM transaksi WHERE kode=? LIMIT 1');
$st->bind_param('s', $kode); $st->execute(); $order = $st->get_result()->fetch_assoc();
$judul='Lacak Pesanan'; $aktif=''; require 'partials/header.php';
?>
<section class="wrap" style="max-width:760px;min-height:55vh;padding-top:35px">
<h2>Lacak Pesanan</h2>
<form method="get" class="form" style="margin:18px 0"><label>Kode pesanan<input name="kode" value="<?= e($kode) ?>" placeholder="Contoh: ANK261204ABCDE" required></label><button class="btn">Lacak sekarang</button></form>
<?php if($kode && !$order): ?><div class="flash err">Kode pesanan tidak ditemukan. Periksa kembali kode pada invoice.</div><?php elseif($order): ?>
<div class="card" style="padding:22px;border-radius:16px"><p><b><?= e($order['kode']) ?></b> · <?= e($order['nama']) ?></p><p>Status: <?= badge($order['status']) ?></p><p>Kurir/layanan: <?= e(KURIR[$order['kurir']][0] ?? $order['kurir']) ?></p><?php if($order['resi']): ?><p>Nomor resi: <b><?= e($order['resi']) ?></b></p><p class="muted">Gunakan nomor resi di situs resmi kurir untuk melihat posisi paket secara langsung.</p><?php else: ?><p class="muted">Nomor resi belum dimasukkan oleh admin. Silakan cek kembali setelah pesanan dikirim.</p><?php endif; ?><p class="muted">Dibuat: <?= e(date('d M Y H:i',strtotime($order['dibuat']))) ?></p></div>
<?php endif; ?></section>
<?php require 'partials/footer.php'; ?>
