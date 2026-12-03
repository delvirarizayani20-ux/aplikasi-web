<?php
require 'config.php';
$me = me();
if (!$me) { flash('Masuk atau daftar dulu untuk menyimpan dan melihat favorit Anda.', 'err'); header('Location: masuk.php'); exit; }
$conn->query("CREATE TABLE IF NOT EXISTS favorit (user_id INT NOT NULL, produk_id INT NOT NULL, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (user_id, produk_id))");
$st = $conn->prepare('SELECT p.* FROM favorit f JOIN produk p ON p.id=f.produk_id WHERE f.user_id=? ORDER BY f.dibuat DESC');
$st->bind_param('i', $me['id']); $st->execute(); $list = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$judul = 'Favorit Saya'; $aktif = 'favorit'; $sub = 'Kopi pilihan yang Anda simpan, tersedia di semua perangkat.';
require 'partials/header.php';
?>
<section class="wrap favpage">
<?php if ($list): ?>
  <div class="favbar"><p class="muted"><b id="favN"><?= count($list) ?></b> produk favorit</p><button class="btn" id="semuaKeranjang" type="button">Tambah semua ke keranjang</button></div>
  <div class="grid" id="grid"><?php foreach ($list as $i => $p) kartu($p, $i); ?></div>
<?php else: ?>
  <div class="vazio"><div class="hati">♡</div><h2 style="margin:8px 0">Belum ada favorit</h2><p class="muted" style="margin-bottom:18px">Tekan ikon hati pada produk untuk menyimpannya di sini.</p><a class="btn" href="produk.php">Jelajahi produk</a></div>
<?php endif; ?>
</section>
<script>document.addEventListener('DOMContentLoaded',function(){var b=document.getElementById('semuaKeranjang');if(!b)return;b.onclick=function(){var n=0;document.querySelectorAll('.favpage .add:not([disabled])').forEach(function(x){x.click();n++});if(n){toast(n+' produk ditambahkan ke keranjang');openCart(true)}else toast('Semua favorit sedang habis')}});</script>
<?php require 'partials/footer.php'; ?>
