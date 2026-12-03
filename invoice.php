<?php
require 'config.php';
require_once __DIR__ . '/partials/pembayaran.php';
$me = me(); $admin = !empty($_SESSION['admin']);
$q = $conn->prepare('SELECT t.*, m.nama AS mnama FROM transaksi t LEFT JOIN metode_bayar m ON m.kode=t.metode WHERE t.kode=?'); $kode = $_GET['kode'] ?? '';
$q->bind_param('s', $kode); $q->execute(); $t = $q->get_result()->fetch_assoc();
if (!$t || (!$admin && (!$me || (int)$t['user_id'] !== (int)$me['id']))) { http_response_code(404); die('Invoice tidak ditemukan.'); }
$it = $conn->prepare('SELECT p.jumlah, p.total, k.nama FROM pesanan p LEFT JOIN produk k ON k.id=p.produk_id WHERE p.transaksi_id=?');
$it->bind_param('i', $t['id']); $it->execute(); $items = $it->get_result()->fetch_all(MYSQLI_ASSOC);
$kir = $conn->query('SELECT s.*, a.kota FROM pengiriman s JOIN lokasi a ON a.id=s.asal_lokasi_id WHERE s.transaksi_id=' . (int)$t['id'])->fetch_all(MYSQLI_ASSOC);
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Invoice <?= e($t['kode']) ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>"><?= css_bayar() ?></head><body class="inv">
<div class="invbox">
  <div class="invhead"><div><img src="assets/logo-nav.png" width="64" height="64" alt=""><h1>Invoice</h1></div><div style="text-align:right"><b><?= e($t['kode']) ?></b><br><?= e(date('d M Y H:i', strtotime($t['dibuat']))) ?><br><?= badge($t['status']) ?></div></div>
  <p><b>Aroma Nusa Kopi</b><br><span class="muted">Kopi pilihan Nusantara</span></p><br>
  <p><b>Ditagihkan kepada</b><br><?= e($t['nama']) ?>, <?= e($t['telepon']) ?><br><?= nl2br(e($t['alamat'])) ?></p><br>
  <table class="gtable"><tr><th>Produk</th><th>Jumlah</th><th style="text-align:right">Subtotal</th></tr>
  <?php foreach ($items as $x): ?><tr><td><?= e($x['nama'] ?? '(produk dihapus)') ?></td><td><?= (int)$x['jumlah'] ?></td><td style="text-align:right"><?= rupiah($x['total']) ?></td></tr><?php endforeach; ?>
  <tr><td colspan="2">Ongkos kirim (<?= e(KURIR[$t['kurir']][0] ?? $t['kurir']) ?>)</td><td style="text-align:right"><?= rupiah($t['ongkir']) ?></td></tr>
  <?php if ($t['kode_unik']): ?><tr><td colspan="2">Kode unik</td><td style="text-align:right"><?= (int)$t['kode_unik'] ?></td></tr><?php endif; ?>
  <tr><th colspan="2">Total</th><th style="text-align:right"><?= rupiah($t['total']) ?></th></tr></table><br>
  <?php if ($kir): ?><p class="muted">Dikirim dari: <?= e(implode(', ', array_map(fn($s) => $s['kota'] . ' (' . number_format($s['jarak_km'], 0, ',', '.') . ' km)', $kir))) ?></p><?php endif; ?>
  <p class="muted">Metode pembayaran: <?= e($t['mnama'] ?? $t['metode']) ?><?= $t['resi'] ? ' · Resi: ' . e($t['resi']) : '' ?></p>
  <p class="noprint" style="margin-top:20px"><button class="btn" onclick="print()">Cetak atau simpan PDF</button></p>
</div></body></html>
