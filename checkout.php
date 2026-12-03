<?php
require 'config.php';
require_once __DIR__ . '/partials/pembayaran.php';
$me = me();
if (!$me) { flash('Masuk atau daftar dulu untuk melanjutkan pembayaran.', 'err'); header('Location: masuk.php'); exit; }
$items = json_decode($_POST['items'] ?? '[]', true);
$rows = []; $subtotal = 0;
foreach (is_array($items) ? $items : [] as $it) {
    $id = (int)($it['id'] ?? 0); $q = (int)($it['qty'] ?? 0);
    $st = $conn->prepare('SELECT id,nama,harga,stok FROM produk WHERE id=?'); $st->bind_param('i', $id); $st->execute();
    $p = $st->get_result()->fetch_assoc();
    if (!$p || $q < 1) continue;
    $q = min($q, (int)$p['stok']); if ($q < 1) continue;
    $rows[] = [$p, $q]; $subtotal += $p['harga'] * $q;
}
if (!$rows) { flash('Keranjang kosong atau stok tidak tersedia.', 'err'); header('Location: produk.php'); exit; }
$json = json_encode(array_map(fn($r) => ['id' => (int)$r[0]['id'], 'qty' => $r[1]], $rows));
$metode = $conn->query('SELECT * FROM metode_bayar WHERE aktif=1 ORDER BY urut,id')->fetch_all(MYSQLI_ASSOC);
$grup = ['bank' => 'Transfer bank', 'ewallet' => 'E-wallet', 'qris' => 'QRIS', 'cod' => 'Bayar di tempat'];
$kota = $conn->query('SELECT id,kota,provinsi,wilayah,lat,lon FROM lokasi WHERE aktif=1 AND lat IS NOT NULL AND lon IS NOT NULL ORDER BY urut,id')->fetch_all(MYSQLI_ASSOC);
$pre = 0; $rp = $conn->query('SELECT lokasi_id FROM pengguna WHERE id=' . (int)$me['id']); if ($rp && ($x = $rp->fetch_row())) $pre = (int)$x[0];
$judul = 'Checkout'; $aktif = '';
require 'partials/header.php';
?><link rel="stylesheet" href="assets/pembayaran.css?v=<?= filemtime(__DIR__ . '/assets/pembayaran.css') ?>"><link rel="stylesheet" href="assets/pengiriman.css?v=<?= filemtime(__DIR__ . '/assets/pengiriman.css') ?>"><link rel="stylesheet" href="assets/mobile.css?v=<?= filemtime(__DIR__ . '/assets/mobile.css') ?>">
<section class="wrap">
  <h2>Checkout</h2>
  <form class="checkout" method="post" action="pesan.php" id="coForm">
    <input type="hidden" name="items" value="<?= e($json) ?>">
    <input type="hidden" name="target_lat" id="targetLat" value="">
    <input type="hidden" name="target_lon" id="targetLon" value="">
    <div>
      <h3>1. Data penerima</h3><p class="muted" style="margin:4px 0 12px">Lengkapi alamat hingga tingkat desa agar ongkir lebih akurat.</p>
      <div class="form" style="margin:12px 0 28px">
        <label>Nama penerima<input value="<?= e($me['nama']) ?>" disabled></label>
        <label>No. WhatsApp<input name="telepon" value="<?= e($me['telepon']) ?>" required></label>
        <label>Provinsi<input name="provinsi" id="provinsi" placeholder="Provinsi" autocomplete="address-level1"></label>
        <label>Kabupaten/Kota<input name="kota_pengiriman" id="kotaPengiriman" placeholder="Kabupaten/Kota" autocomplete="address-level2"></label>
        <label>Kecamatan<input name="kecamatan" id="kecamatan" placeholder="Kecamatan" autocomplete="address-level3"></label>
        <label>Kelurahan/Desa<input name="kelurahan" id="kelurahan" placeholder="Kelurahan/Desa"></label>
        <label>Kode Pos<input name="kode_pos" id="kodePos" inputmode="numeric" maxlength="10" placeholder="Kode pos"></label>
        <label class="full">Alamat lengkap<textarea name="alamat" id="alamatLengkap" rows="3" placeholder="Jalan, nomor rumah, patokan, dll." required></textarea></label>
        <label class="full">Catatan (opsional)<input name="catatan" placeholder="Contoh: digiling untuk V60"></label>
      </div>
      <h3>2. Lokasi pengiriman</h3>
      <p class="muted" style="margin:6px 0 10px">Pilih kota tujuan dan isi provinsi, kabupaten, kecamatan, serta desa dengan benar. Tarif khusus wilayah akan otomatis ditambahkan jika admin sudah mengaturnya. GPS bersifat opsional.</p>
      <select name="tujuan" id="tujuan" required><option value="">Pilih kota tujuan</option>
        <?php $gw = null; foreach ($kota as $k): if ($gw !== $k['wilayah']) { if ($gw !== null) echo '</optgroup>'; echo '<optgroup label="' . e($k['wilayah']) . '">'; $gw = $k['wilayah']; } ?>
        <option value="<?= $k['id'] ?>" data-lat="<?= e($k['lat']) ?>" data-lon="<?= e($k['lon']) ?>" <?= (int)$k['id'] === $pre ? 'selected' : '' ?>><?= e($k['kota'] . ', ' . $k['provinsi']) ?></option>
        <?php endforeach; if ($gw !== null) echo '</optgroup>'; ?>
      </select>
      <button class="btn ghost small geo" type="button" id="geo">Deteksi Lokasi Saya</button> <small class="muted" id="geoMsg"></small>
      <h3 style="margin-top:28px">3. Pengiriman</h3>
      <div id="kirimInfo" class="kirim-box muted">Pilih kota tujuan untuk melihat kota pengirim dan ongkos kirim.</div>
      <div class="opts" id="kurirList"></div>
      <h3 style="margin-top:28px">4. Metode pembayaran</h3>
      <?php foreach ($grup as $j => $judulGrup): $ada = array_filter($metode, fn($m) => $m['jenis'] === $j); if (!$ada) continue; ?>
        <p class="muted" style="margin:14px 0 6px"><?= $judulGrup ?></p>
        <div class="opts">
        <?php foreach ($ada as $m): ?>
          <label class="opt"><input type="radio" name="metode" value="<?= e($m['kode']) ?>" data-jenis="<?= $j ?>" required><span><b><?= e($m['nama']) ?></b></span></label>
        <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$metode): ?><p class="flash err">Belum ada metode pembayaran aktif. Hubungi admin.</p><?php endif; ?>
    </div>
    <aside class="sumbox">
      <h3>Ringkasan</h3>
      <?php foreach ($rows as $r): ?><div class="sr"><span><?= e($r[0]['nama']) ?> × <?= $r[1] ?></span><b><?= rupiah($r[0]['harga'] * $r[1]) ?></b></div><?php endforeach; ?>
      <div class="sr"><span>Subtotal</span><b><?= rupiah($subtotal) ?></b></div>
      <div class="sr"><span>Ongkos kirim</span><b id="ongkirTxt">Pilih kota</b></div>
      <div class="sr" id="unikRow"><span>Kode unik</span><b>3 digit, ditambahkan otomatis</b></div>
      <div class="sr tot"><span>Total</span><b id="totalTxt"><?= rupiah($subtotal) ?></b></div>
      <p class="muted" style="font-size:.82rem;margin:8px 0 14px">Ongkir dihitung server dari tarif dasar + tarif per km × jarak. Jika gratis ongkir aktif dan syarat terpenuhi, ongkir menjadi Rp 0.</p>
      <button class="btn full" id="buat" disabled>Buat pesanan</button>
    </aside>
  </form>
</section>
<script>
(function () {
  var items=<?= $json ?>,sub=<?= (int)$subtotal ?>,ongkir=0;
  var sel=document.getElementById('tujuan'),box=document.getElementById('kirimInfo'),list=document.getElementById('kurirList'),btn=document.getElementById('buat');
  var latInput=document.getElementById('targetLat'),lonInput=document.getElementById('targetLon'),geoBtn=document.getElementById('geo'),geoMsg=document.getElementById('geoMsg');
  var rp=function(n){return 'Rp '+n.toLocaleString('id-ID');};
  function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e;}
  function total(){var m=document.querySelector('input[name=metode]:checked');document.getElementById('ongkirTxt').textContent=list.querySelector('input[name=kurir]:checked')?(ongkir?rp(ongkir):'Gratis'):'Pilih lokasi';document.getElementById('totalTxt').textContent=rp(sub+ongkir);document.getElementById('unikRow').style.display=m&&m.dataset.jenis==='cod'?'none':'';btn.disabled=!document.querySelector('input[name=kurir]:checked');}
  function render(d){box.textContent='';list.textContent='';ongkir=0;box.classList.remove('muted');if(!d.ok){box.className='kirim-box flash err';box.textContent=d.error||'Gagal menghitung ongkos kirim.';total();return;}box.className='kirim-box';box.appendChild(el('h4','',d.target_gps?'Jarak dihitung dari titik GPS Anda':'Jarak dihitung dari pusat kota tujuan'));d.pengiriman.forEach(function(s){var r=el('div','ship');r.appendChild(el('span','pin','📦'));var c=el('div');c.appendChild(el('b','',s.kota+', '+s.provinsi+(s.km?' (±'+s.km.toLocaleString('id-ID')+' km)':' (satu lokasi)')));c.appendChild(el('small','',s.items.map(function(i){return i.nama+' × '+i.qty;}).join(', ')));if(s.dari_pusat){c.appendChild(document.createElement('br'));c.appendChild(el('span','tag pusat','Stok gudang pusat'));}else{c.appendChild(document.createElement('br'));c.appendChild(el('span','tag','Stok kota'));}r.appendChild(c);box.appendChild(r);});if(d.tambahan_wilayah>0)box.appendChild(el('small','muted','Tambahan wilayah '+(d.wilayah_tarif||'')+': '+rp(d.tambahan_wilayah)));if(d.pengiriman.length>1)box.appendChild(el('small','muted','Pesanan dipecah menjadi '+d.pengiriman.length+' pengiriman karena stok tersebar di beberapa kota.'));var first=null;d.kurir.forEach(function(k){var l=el('label','opt'+(k.tersedia?'':' off')),i=el('input');i.type='radio';i.name='kurir';i.value=k.kode;i.required=true;i.disabled=!k.tersedia;i.dataset.total=k.total;var sp=el('span');sp.appendChild(el('b','',k.nama));sp.appendChild(el('small','',k.tersedia?k.est:k.alasan));l.appendChild(i);l.appendChild(sp);l.appendChild(el('em','',k.tersedia?(k.total?rp(k.total):'Gratis'):'-'));i.addEventListener('change',function(){ongkir=+i.dataset.total;total();});list.appendChild(l);if(k.tersedia&&!first)first=i;});if(first){first.checked=true;ongkir=+first.dataset.total;}total();}
  function muat(){if(!sel.value){box.className='kirim-box muted';box.textContent='Pilih kota tujuan untuk melihat pengiriman.';list.textContent='';ongkir=0;total();return;}box.className='kirim-box muted';box.textContent='Menghitung pengiriman...';list.textContent='';var url='api-ongkir.php?tujuan='+encodeURIComponent(sel.value)+'&items='+encodeURIComponent(JSON.stringify(items));[['provinsi','provinsi'],['kotaPengiriman','kabupaten'],['kecamatan','kecamatan'],['kelurahan','desa']].forEach(function(a){url+='&'+a[1]+'='+encodeURIComponent(document.getElementById(a[0]).value);});if(latInput.value&&lonInput.value)url+='&lat='+encodeURIComponent(latInput.value)+'&lon='+encodeURIComponent(lonInput.value);fetch(url,{credentials:'same-origin'}).then(function(r){return r.json();}).then(render).catch(function(){render({ok:false,error:'Gagal menghubungi server. Coba lagi.'});});}
  ['provinsi','kotaPengiriman','kecamatan','kelurahan'].forEach(function(id){document.getElementById(id).addEventListener('change',muat);});
  sel.addEventListener('change',function(){latInput.value='';lonInput.value='';geoMsg.textContent='Mode manual aktif.';muat();});
  document.querySelectorAll('input[name=metode]').forEach(function(r){r.addEventListener('change',total);});
  function setAddress(a){document.getElementById('provinsi').value=a.province||'';document.getElementById('kotaPengiriman').value=a.city||'';document.getElementById('kecamatan').value=a.district||'';document.getElementById('kelurahan').value=a.village||'';document.getElementById('kodePos').value=a.postal_code||'';if(a.display&&!document.getElementById('alamatLengkap').value.trim())document.getElementById('alamatLengkap').value=a.display;}
  function reverseGeocode(lat,lon){var fd=new FormData();fd.append('lat',lat);fd.append('lon',lon);return fetch('api-reverse-geocode.php',{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});}
  geoBtn.addEventListener('click',function(){if(!navigator.geolocation){geoMsg.textContent='Browser tidak mendukung lokasi. Isi alamat manual.';return;}geoBtn.disabled=true;geoMsg.textContent='Meminta izin lokasi dan mendeteksi alamat...';navigator.geolocation.getCurrentPosition(function(p){latInput.value=Number(p.coords.latitude).toFixed(6);lonInput.value=Number(p.coords.longitude).toFixed(6);reverseGeocode(latInput.value,lonInput.value).then(function(d){if(d.ok)setAddress(d.address||{});var best=null,bd=Infinity;[].forEach.call(sel.options,function(o){if(!o.dataset.lat)return;var la=+o.dataset.lat,lo=+o.dataset.lon,x=(la-+latInput.value)*Math.PI/180,y=(lo-+lonInput.value)*Math.PI/180,h=Math.sin(x/2)**2+Math.cos(+latInput.value*Math.PI/180)*Math.cos(la*Math.PI/180)*Math.sin(y/2)**2,dkm=2*6371*Math.asin(Math.sqrt(h));if(dkm<bd){bd=dkm;best=o;}});if(best)sel.value=best.value;geoMsg.textContent=d.ok?'Lokasi terdeteksi. Jarak ongkir dihitung dari titik GPS Anda.':(d.error||'Alamat otomatis gagal, isi manual.');muat();}).catch(function(){geoMsg.textContent='Lokasi ditemukan, tetapi alamat otomatis gagal. Isi alamat manual jika perlu.';muat();});},function(err){latInput.value='';lonInput.value='';geoBtn.disabled=false;var msg=err.code===1?'Izin lokasi ditolak.':(err.code===2?'Lokasi tidak tersedia.':'Deteksi lokasi melebihi batas waktu.');geoMsg.textContent=msg+' Silakan isi alamat dan pilih kota secara manual.';muat();},{enableHighAccuracy:true,timeout:12000,maximumAge:60000});});
  if(sel.value)muat();else total();
})();
</script>
<?php require 'partials/footer.php'; ?>
