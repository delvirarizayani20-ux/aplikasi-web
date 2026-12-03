<?php
require 'config.php';
require_once __DIR__ . '/partials/pembayaran.php';
$me = me(); $admin = !empty($_SESSION['admin']);
$kode = $_GET['kode'] ?? '';
$q = $conn->prepare('SELECT t.*, TIMESTAMPDIFF(SECOND,NOW(),t.batas_bayar) AS sisa, m.nama AS mnama, m.jenis, m.nomor, m.atas_nama FROM transaksi t LEFT JOIN metode_bayar m ON m.kode=t.metode WHERE t.kode=?');
$q->bind_param('s', $kode); $q->execute();
$t = $q->get_result()->fetch_assoc();
if (!$t || (!$admin && (!$me || (int)$t['user_id'] !== (int)$me['id']))) {
    http_response_code(404); $judul = 'Pesanan tidak ditemukan'; $aktif = ''; require 'partials/header.php';
    echo '<section class="wrap"><h2>Pesanan tidak ditemukan</h2><p>Periksa kode pesanan atau masuk dengan akun yang benar.</p><br><a class="btn" href="akun.php">Ke akun saya</a></section>';
    require 'partials/footer.php'; exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'batal' && $t['status'] === 'menunggu_bayar') {
        kembalikan_stok($conn, $t['id']);
        $u = $conn->prepare("UPDATE transaksi SET status='dibatalkan' WHERE id=?"); $u->bind_param('i', $t['id']); $u->execute();
        flash('Pesanan dibatalkan.');
    } elseif ($aksi === 'upload' && in_array($t['status'], ['menunggu_bayar', 'menunggu_verifikasi'], true)) {
        $f = $_FILES['bukti'] ?? null;
        $tipe = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) flash('Pilih file bukti pembayaran terlebih dahulu.', 'err');
        elseif ($f['size'] > 3 * 1024 * 1024) flash('Ukuran file maksimal 3 MB.', 'err');
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset($tipe[$mime])) flash('Format harus JPG, PNG, WEBP, atau PDF.', 'err');
            else {
                $dir = __DIR__ . '/uploads/bukti'; if (!is_dir($dir)) mkdir($dir, 0775, true);
                $nama = $t['kode'] . '-' . bin2hex(random_bytes(4)) . '.' . $tipe[$mime];
                if (move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) {
                    $u = $conn->prepare("UPDATE transaksi SET bukti=?, status='menunggu_verifikasi' WHERE id=?"); $u->bind_param('si', $nama, $t['id']); $u->execute();
                    flash('Bukti pembayaran terkirim. Admin akan memverifikasi segera.');
                } else flash('Gagal menyimpan file. Coba lagi.', 'err');
            }
        }
    }
    header('Location: bayar.php?kode=' . urlencode($kode)); exit;
}
$it = $conn->prepare('SELECT p.jumlah, p.total, k.nama FROM pesanan p LEFT JOIN produk k ON k.id=p.produk_id WHERE p.transaksi_id=?');
$it->bind_param('i', $t['id']); $it->execute(); $items = $it->get_result()->fetch_all(MYSQLI_ASSOC);
$kir = $conn->query('SELECT s.*, a.kota, a.provinsi FROM pengiriman s JOIN lokasi a ON a.id=s.asal_lokasi_id WHERE s.transaksi_id=' . (int)$t['id'])->fetch_all(MYSQLI_ASSOC);
$tjn = $t['tujuan_lokasi_id'] ? $conn->query('SELECT kota, provinsi FROM lokasi WHERE id=' . (int)$t['tujuan_lokasi_id'])->fetch_assoc() : null;
$judul = 'Pembayaran ' . $t['kode']; $aktif = '';
$langkah = ['menunggu_bayar' => 'Pesanan dibuat', 'menunggu_verifikasi' => 'Verifikasi', 'dibayar' => 'Dibayar', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai'];
$kunci = array_keys($langkah); $pos = array_search($t['status'], $kunci, true);
$batal = in_array($t['status'], ['dibatalkan', 'kedaluwarsa'], true);
$rpTotal = rupiah($t['total']); $j = $t['jenis'];
$wa = 'https://wa.me/' . WA_NUMBER . '?text=' . rawurlencode('Halo Aroma Nusa Kopi, saya sudah membayar pesanan ' . $t['kode'] . ' sebesar ' . $rpTotal . '. Mohon dikonfirmasi.');
if ($j === 'cod') $cara = ['Pesanan Anda menunggu konfirmasi admin lewat WhatsApp.', 'Siapkan uang pas sebesar ' . $rpTotal . ' saat pesanan tiba.', 'Bayar langsung kepada kurir atau saat mengambil pesanan.'];
elseif ($j === 'qris') $cara = ['Buka aplikasi bank atau e-wallet yang mendukung QRIS.', 'Pindai kode QRIS di bawah ini.', 'Pastikan nominal tepat ' . $rpTotal . ', lalu bayar.', 'Unggah bukti pembayaran di bawah.'];
elseif ($j === 'ewallet') $cara = ['Buka aplikasi ' . $t['mnama'] . '.', 'Pilih kirim atau transfer ke nomor ' . $t['nomor'] . ' a.n. ' . $t['atas_nama'] . '.', 'Masukkan nominal tepat ' . $rpTotal . ' (sudah termasuk kode unik).', 'Unggah tangkapan layar bukti pembayaran di bawah.'];
else $cara = ['Buka aplikasi mobile banking atau ATM ' . $t['mnama'] . '.', 'Transfer ke rekening ' . $t['nomor'] . ' a.n. ' . $t['atas_nama'] . '.', 'Masukkan nominal tepat ' . $rpTotal . ' (sudah termasuk kode unik).', 'Simpan bukti transfer dan unggah di bawah.'];
require 'partials/header.php';
?>
<?= css_bayar() ?><link rel="stylesheet" href="assets/pengiriman.css?v=<?= filemtime(__DIR__ . '/assets/pengiriman.css') ?>"><section class="wrap">
  <p class="crumb"><a href="akun.php">Akun saya</a> / <?= e($t['kode']) ?></p>
  <h2>Pesanan <?= e($t['kode']) ?> <?= badge($t['status']) ?></h2>
  <?php if ($batal): ?><div class="flash err" style="border-radius:10px;margin-bottom:18px;text-align:left">Pesanan ini <?= strtolower(e(STATUS[$t['status']])) ?>. Stok sudah dikembalikan. Silakan buat pesanan baru bila masih ingin membeli.</div>
  <?php else: ?><ol class="tl"><?php foreach ($langkah as $k => $nm): $i = array_search($k, $kunci, true); ?><li class="<?= $i < $pos ? 'done' : ($i === $pos ? 'now' : '') ?>"><?= $nm ?></li><?php endforeach; ?></ol><?php endif; ?>
  <div class="paygrid">
    <div>
      <?php if (in_array($t['status'], ['menunggu_bayar', 'menunggu_verifikasi'], true)): ?>
      <div class="amt">
        <span class="muted">Total yang harus dibayar</span>
        <strong><?= $rpTotal ?></strong>
        <?php if ($t['kode_unik']): ?><small>Sudah termasuk kode unik <b><?= (int)$t['kode_unik'] ?></b>. Transfer sampai digit terakhir agar mudah dicek.</small><?php endif; ?>
        <button class="btn ghost small" type="button" data-copy="<?= (int)$t['total'] ?>">Salin nominal</button>
        <?php if ($t['batas_bayar'] && $t['status'] === 'menunggu_bayar'): ?><p class="cd">Bayar sebelum: <b id="cd" data-sisa="<?= max(0, (int)$t['sisa']) ?>">--:--:--</b></p><?php endif; ?>
      </div>
      <h3>Cara membayar dengan <?= e($t['mnama']) ?></h3>
      <?php if (in_array($j, ['bank', 'ewallet'], true)): ?><div class="rek"><span><?= e($t['mnama']) ?></span><b><?= e($t['nomor']) ?></b><small>a.n. <?= e($t['atas_nama']) ?></small><button class="btn ghost small" type="button" data-copy="<?= e(preg_replace('/\s+/', '', $t['nomor'])) ?>">Salin nomor</button></div><?php endif; ?>
      <?php if ($j === 'qris'): ?><?php if (is_file(__DIR__ . '/assets/qris.png')): ?><img class="qris" src="assets/qris.png" alt="Kode QRIS Aroma Nusa Kopi"><?php else: ?><p class="muted">Kode QRIS belum diunggah admin. Hubungi kami lewat WhatsApp.</p><?php endif; ?><?php endif; ?>
      <ol class="cara"><?php foreach ($cara as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ol>
      <?php if ($j !== 'cod'): ?>
      <h3>Unggah bukti pembayaran</h3>
      <?php if ($t['bukti']): ?><p class="tip">Bukti sudah terkirim dan menunggu verifikasi admin. Anda boleh mengunggah ulang bila salah file.</p><?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="upl"><input type="hidden" name="aksi" value="upload"><input type="file" name="bukti" accept="image/*,application/pdf" required><button class="btn">Kirim bukti</button></form>
      <small class="muted">JPG, PNG, WEBP, atau PDF. Maksimal 3 MB.</small>
      <?php endif; ?>
      <p style="margin-top:18px"><a class="btn ghost" href="<?= e($wa) ?>" target="_blank" rel="noopener">Konfirmasi lewat WhatsApp</a></p>
      <?php if ($t['status'] === 'menunggu_bayar'): ?><form method="post" onsubmit="return confirm('Batalkan pesanan ini?')" style="margin-top:12px"><input type="hidden" name="aksi" value="batal"><button class="btn small danger">Batalkan pesanan</button></form><?php endif; ?>
      <?php elseif ($t['status'] === 'dikirim' && $t['resi']): ?><div class="tip">Pesanan dikirim dengan <?= e(KURIR[$t['kurir']][0] ?? $t['kurir']) ?>. Nomor resi: <b><?= e($t['resi']) ?></b></div>
      <?php elseif (!$batal): ?><p class="tip">Pembayaran diterima. Kami sedang menyiapkan pesanan Anda.</p><?php endif; ?>
    </div>
    <aside class="sumbox">
      <h3>Ringkasan</h3>
      <?php foreach ($items as $x): ?><div class="sr"><span><?= e($x['nama'] ?? '(produk dihapus)') ?> × <?= (int)$x['jumlah'] ?></span><b><?= rupiah($x['total']) ?></b></div><?php endforeach; ?>
      <div class="sr"><span>Subtotal</span><b><?= rupiah($t['subtotal']) ?></b></div>
      <div class="sr"><span>Ongkir (<?= e(KURIR[$t['kurir']][0] ?? $t['kurir']) ?>)</span><b><?= $t['ongkir'] ? rupiah($t['ongkir']) : 'Gratis' ?></b></div>
      <?php if ($t['kode_unik']): ?><div class="sr"><span>Kode unik</span><b><?= (int)$t['kode_unik'] ?></b></div><?php endif; ?>
      <div class="sr tot"><span>Total</span><b><?= $rpTotal ?></b></div>
      <?php if ($kir): ?><div class="kirim-box" style="margin-top:14px"><h4>Pengiriman</h4><?php foreach ($kir as $s): ?><div class="ship"><span class="pin">📦</span><div><b>Dari <?= e($s['kota']) ?>, <?= e($s['provinsi']) ?></b><small><?= $s['jarak_km'] > 0 ? '±' . number_format($s['jarak_km'], 0, ',', '.') . ' km' . ($tjn ? ' ke ' . e($tjn['kota']) : '') : 'Satu kota dengan tujuan' ?> · <?= $s['ongkir'] ? rupiah($s['ongkir']) : 'Gratis' ?></small></div></div><?php endforeach; ?></div><?php endif; ?>
      <p class="muted" style="font-size:.85rem;margin-top:10px"><b>Dikirim ke:</b><br><?= e($t['nama']) ?>, <?= e($t['telepon']) ?><br><?= nl2br(e($t['alamat'])) ?></p>
      <a class="btn ghost full" style="margin-top:12px" href="invoice.php?kode=<?= urlencode($t['kode']) ?>" target="_blank">Lihat invoice</a>
    </aside>
  </div>
</section>
<script>
document.querySelectorAll('[data-copy]').forEach(function (b) { b.onclick = function () { navigator.clipboard && navigator.clipboard.writeText(b.dataset.copy); var o = b.textContent; b.textContent = 'Tersalin'; setTimeout(function () { b.textContent = o; }, 1500); }; });
var cd = document.getElementById('cd');
if (cd) { var s = +cd.dataset.sisa; (function t() { if (s <= 0) { cd.textContent = 'waktu habis'; setTimeout(function () { location.reload(); }, 1500); return; } var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), d = s % 60; cd.textContent = [h, m, d].map(function (x) { return String(x).padStart(2, '0'); }).join(':'); s--; setTimeout(t, 1000); })(); }
</script>
<?php require 'partials/footer.php'; ?>
