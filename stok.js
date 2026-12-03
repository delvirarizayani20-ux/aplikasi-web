(function () {
  if (!document.querySelector('.add')) return;
  var busy = false;
  function ribbon(c, s) {
    var r = c.querySelector('.ribbon'), art = c.querySelector('.art');
    if (s >= 10) { if (r) r.remove(); return; }
    if (!r && art) { r = document.createElement('span'); r.className = 'ribbon'; var f = art.querySelector('.fav'); if (f) f.after(r); else art.prepend(r); }
    if (r) { r.textContent = s <= 0 ? 'Habis' : 'Stok terbatas'; r.classList.toggle('out', s <= 0); }
  }
  function apply(map) {
    document.querySelectorAll('.card').forEach(function (c) {
      var s = map[c.dataset.id]; if (s === undefined) return;
      var b = c.querySelector('.add'), l = c.querySelector('.stok');
      if (b) { b.dataset.stok = s; b.disabled = s <= 0; b.textContent = s <= 0 ? 'Stok habis' : 'Tambah ke keranjang'; }
      if (l) { l.textContent = s <= 0 ? 'Habis' : 'Sisa ' + s; l.classList.toggle('low', s < 10); }
      c.classList.toggle('habis', s <= 0); ribbon(c, s);
    });
    var d = document.getElementById('dadd');
    if (d && map[d.dataset.id] !== undefined) { d.dataset.stok = map[d.dataset.id]; d.disabled = map[d.dataset.id] <= 0; }
    if (typeof cart !== 'undefined') {
      var ch = false;
      Object.keys(cart).forEach(function (id) {
        if (map[id] === undefined) return; var c = cart[id]; c.stok = map[id];
        if (c.qty > map[id]) { c.qty = map[id]; ch = true; }
        if (c.qty < 1) { delete cart[id]; ch = true; }
      });
      if (ch && typeof save === 'function') { save(); if (typeof toast === 'function') toast('Stok berubah, keranjang disesuaikan'); }
    }
  }
  function tarik() {
    if (document.hidden || busy) return; busy = true;
    fetch('api-stok.php', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(apply).catch(function () {}).then(function () { busy = false; });
  }
  tarik(); setInterval(tarik, 15000); document.addEventListener('visibilitychange', tarik);
})();
