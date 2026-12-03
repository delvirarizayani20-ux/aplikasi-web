<?php
require 'config.php';
$judul = 'Cara Seduh'; $aktif = 'seduh'; $sub = 'Hitung takaran kopi, suhu, dan waktu seduh sesuai metode favorit Anda.'; require 'partials/header.php';
?>
<section class="wrap">
  <h2>Hitung takaran seduh Anda</h2>
  <div class="brew">
    <div>
      <div class="chips" id="metode">
        <button class="mchip on" data-m="tubruk">Tubruk</button><button class="mchip" data-m="v60">V60</button><button class="mchip" data-m="fp">French press</button>
      </div>
      <label class="air">Banyak air <output id="airVal">300 ml</output>
        <input type="range" id="air" min="150" max="1000" step="50" value="300"></label>
      <p class="muted">Takaran ini titik awal. Tambah atau kurangi kopi sedikit sesuai selera Anda.</p>
    </div>
    <div class="result">
      <div><span>Kopi</span><b id="gram">20 g</b></div>
      <div><span>Suhu air</span><b id="suhu">92–96 °C</b></div>
      <div><span>Waktu seduh</span><b id="waktu">3–4 menit</b></div>
      <div><span>Gilingan</span><b id="gil">Halus</b></div>
    </div>
  </div>
</section>

<?php require 'partials/footer.php'; ?>
