<?php
require 'config.php';
require_once __DIR__ . '/partials/pembayaran.php';
require_once __DIR__ . '/partials/pesan_skema.php';
$me = me();
if (!$me) { flash('Silakan masuk terlebih dahulu.', 'err'); header('Location: masuk.php'); exit; }
$st = $conn->prepare("SELECT t.*, (SELECT GROUP_CONCAT(CONCAT(k.nama,' × ',p.jumlah) SEPARATOR ', ') FROM pesanan p LEFT JOIN produk k ON k.id=p.produk_id WHERE p.transaksi_id=t.id) AS isi FROM transaksi t WHERE t.user_id=? ORDER BY t.id DESC");
$st->bind_param('i', $me['id']); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$ps = $conn->prepare('SELECT * FROM pesan_kontak WHERE user_id=? OR email=? ORDER BY id DESC');
$ps->bind_param('is', $me['id'], $me['email']); $ps->execute(); $pesan = $ps->get_result()->fetch_all(MYSQLI_ASSOC);
$bal = balasan_per_pesan($conn, array_column($pesan, 'id'));
$judul = 'Akun Saya'; $aktif = ''; $sub = $me['nama'] . ', ' . $me['email'] . ', ' . $me['telepon'];
require 'partials/header.php';
?><?= css_bayar() ?><?= css_pesan() ?>
<section class="wrap">
  <h2>Riwayat pesanan</h2>
  <?php foreach ($rows as $o): ?>
  <div class="ord">
    <div><b><?= e($o['kode']) ?></b> <?= badge($o['status']) ?><br><span class="muted"><?= e(date('d M Y H:i', strtotime($o['dibuat']))) ?></span></div>
    <div class="isi"><?= e($o['isi'] ?? '') ?><?php if ($o['status'] === 'dikirim' && $o['resi']): ?><br><small>Resi: <b><?= e($o['resi']) ?></b></small><?php endif; ?></div>
    <div style="text-align:right"><b><?= rupiah($o['total']) ?></b><br>
      <a class="btn small" href="bayar.php?kode=<?= urlencode($o['kode']) ?>"><?= $o['status'] === 'menunggu_bayar' ? 'Bayar sekarang' : 'Lihat detail' ?></a>
      <a class="btn small ghost" href="invoice.php?kode=<?= urlencode($o['kode']) ?>" target="_blank">Invoice</a></div>
  </div>
  <?php endforeach; ?>
  <?php if (!$rows): ?><p class="muted">Belum ada pesanan. <a href="produk.php"><b>Mulai belanja</b></a></p><?php endif; ?>
</section>
<section class="wrap" id="pesan" style="padding-top:0">
  <h2>Pesan saya</h2>
  <?php foreach ($pesan as $m): ?>
  <article class="msg">
    <div class="mh"><span class="badge m-<?= e($m['status']) ?>"><?= e(STATUS_PESAN[$m['status']] ?? $m['status']) ?></span><small class="muted"><?= e(date('d M Y H:i', strtotime($m['dibuat']))) ?></small></div>
    <div class="thread">
      <div class="q"><?= nl2br(e($m['pesan'])) ?></div>
      <?php foreach ($bal[$m['id']] ?? [] as $b): ?><div class="a"><small>Balasan Aroma Nusa Kopi, <?= e(date('d M Y H:i', strtotime($b['dibuat']))) ?></small><?= nl2br(e($b['isi'])) ?></div><?php endforeach; ?>
      <?php if (empty($bal[$m['id']])): ?><p class="muted" style="margin-left:22px;font-size:.9rem">Menunggu balasan dari kami.</p><?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
  <?php if (!$pesan): ?><p class="muted">Belum ada pesan. Kirim pertanyaan lewat halaman <a href="kontak.php"><b>Kontak</b></a>.</p><?php else: ?><p><a class="btn ghost" href="kontak.php">Kirim pesan baru</a></p><?php endif; ?>
</section>
<?php require 'partials/footer.php'; ?>
