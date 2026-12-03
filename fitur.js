(function () {
  var $ = function (s) { return document.querySelector(s); };
  var all = function (s) { return [].slice.call(document.querySelectorAll(s)); };
  var rp = function (n) { return 'Rp ' + Number(n).toLocaleString('id-ID'); };
  var ikon = { Biji: '🫘', Bubuk: '☕', Minuman: '🧋' };
  var login = !!window.ANK_LOGIN;
  function el(t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; }
  function post(d) { return fetch('api-favorit.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams(d) }).then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; }); }

  /* ----- Favorit ----- */
  function idOf(b) { return String(b.dataset.id || (b.closest('.card') ? b.closest('.card').dataset.id : '')); }
  function paint() { all('.fav').forEach(function (b) { var on = fav.indexOf(idOf(b)) > -1; b.textContent = on ? '♥' : '♡'; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); }); var n = $('#favCount'); if (n) { n.textContent = fav.length; n.classList.toggle('on', fav.length > 0); } }
  function setFav(list) {
    fav.length = 0; list.forEach(function (x) { fav.push(String(x)); });
    try { localStorage.setItem('ank_fav', JSON.stringify(fav)); } catch (e) {}
    paint(); if (typeof kat !== 'undefined' && kat === 'Favorit' && typeof filter === 'function') filter();
  }
  function toggle(id) {
    var on = fav.indexOf(id) < 0;
    setFav(on ? fav.concat([id]) : fav.filter(function (x) { return x !== id; }));
    if (login) post({ aksi: 'toggle', id: id, on: on ? '1' : '0' });
    toast(on ? (login ? 'Disimpan ke favorit ♥' : 'Disimpan di perangkat ini. Masuk agar tersimpan di akun ♥') : 'Dihapus dari favorit');
    if ($('.favpage') && !on) {
      var c = document.querySelector('.favpage .card[data-id="' + id + '"]');
      if (c) { c.style.transition = 'opacity .3s,transform .3s'; c.style.opacity = 0; c.style.transform = 'scale(.9)'; setTimeout(function () { c.remove(); var n = all('.favpage .card').length, t = $('#favN'); if (t) t.textContent = n; if (!n) location.reload(); }, 300); }
    }
  }
  all('.fav').forEach(function (b) { b.onclick = function (e) { e.preventDefault(); e.stopPropagation(); toggle(idOf(b)); }; });
  paint();
  if (login) {
    fetch('api-favorit.php', { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
      if (!d || !d.ids) return;
      var synced = false; try { synced = localStorage.getItem('ank_fav_synced') === '1'; } catch (e) {}
      if (synced) { setFav(d.ids); return; }
      var extra = fav.filter(function (x) { return d.ids.indexOf(x) < 0; });
      setFav(d.ids.concat(extra)); if (extra.length) post({ aksi: 'gabung', ids: extra.join(',') });
      try { localStorage.setItem('ank_fav_synced', '1'); } catch (e) {}
    }).catch(function () {});
  }

  /* ----- Data produk bersama ----- */
  var cache = null;
  function produk() { return cache || (cache = fetch('api-produk.php').then(function (r) { return r.json(); }).catch(function () { return []; })); }
  function gambar(p, cls) { if (p.img) { var i = el('img'); i.src = p.img; i.alt = ''; i.loading = 'lazy'; return i; } return el('span', cls, ikon[p.kategori] || '☕'); }

  /* ----- Filter harga dan stok di halaman Produk ----- */
  var fs = $('#fStok'), fh = $('#fHarga'), hv = $('#fHargaV');
  if (fs && fh && typeof filter === 'function') {
    var orig = filter;
    filter = function () {
      orig(); var max = +fh.value, only = fs.checked, n = 0;
      all('.card').forEach(function (c) { if (!c.hidden && ((only && c.classList.contains('habis')) || +c.dataset.harga > max)) c.hidden = true; if (!c.hidden) n++; });
      var j = $('#jumlah'); if (j) j.textContent = 'Menampilkan ' + n + ' produk'; var k = $('#kosong'); if (k) k.hidden = n > 0;
    };
    fh.addEventListener('input', function () { hv.textContent = 'sampai ' + rp(+fh.value); filter(); });
    fs.addEventListener('change', filter);
  }

  /* ----- Terakhir dilihat ----- */
  var tw = $('#terakhirWrap'), tk = $('#terakhir');
  if (tw && tk) {
    var ids = []; try { ids = JSON.parse(localStorage.getItem('ank_recent') || '[]'); } catch (e) {}
    var skip = tk.dataset.skip; ids = ids.filter(function (x) { return String(x) !== skip; });
    if (ids.length) produk().then(function (list) {
      var n = 0;
      ids.forEach(function (id) {
        var p = list.filter(function (x) { return String(x.id) === String(id); })[0]; if (!p || n >= 8) return; n++;
        var a = el('a', 'mini'); a.href = 'produk-detail.php?id=' + p.id; a.appendChild(gambar(p, 'em'));
        var d = el('div', 't'); d.appendChild(el('b', '', p.nama)); d.appendChild(el('small', '', rp(p.harga))); a.appendChild(d); tk.appendChild(a);
      });
      if (n) tw.hidden = false;
    });
  }

  /* ----- Pencarian cepat (Ctrl+K) ----- */
  var cmd = $('#cmd'), inp = $('#cmdIn'), res = $('#cmdRes'), sel = 0, rows = [];
  var halaman = [['Beranda', 'index.php', '🏠'], ['Semua produk', 'produk.php', '☕'], ['Favorit saya', 'favorit.php', '♥'], ['Tentang kami', 'tentang.php', '📍'], ['Cara seduh', 'seduh.php', '🫖'], ['Pertanyaan umum', 'faq.php', '❓'], ['Kontak', 'kontak.php', '💬'], ['Akun saya', 'akun.php', '👤']];
  function tandai() { rows.forEach(function (r, i) { r.classList.toggle('on', i === sel); if (i === sel) r.scrollIntoView({ block: 'nearest' }); }); }
  function isi(q) {
    produk().then(function (list) {
      q = q.toLowerCase().trim(); res.textContent = ''; rows = []; sel = 0;
      var ps = list.filter(function (p) { return !q || (p.nama + ' ' + p.asal + ' ' + p.kategori).toLowerCase().indexOf(q) > -1; }).slice(0, q ? 8 : 5);
      var hs = halaman.filter(function (h) { return !q || h[0].toLowerCase().indexOf(q) > -1; }).slice(0, q ? 4 : 8);
      if (ps.length) { res.appendChild(el('div', 'cmd-h', 'Produk')); ps.forEach(function (p) {
        var a = el('a', 'cmd-item'); a.href = 'produk-detail.php?id=' + p.id; a.appendChild(gambar(p, 'em'));
        var d = el('div'); d.appendChild(el('b', '', p.nama)); d.appendChild(el('small', '', p.kategori + ' dari ' + p.asal + (p.stok <= 0 ? ' · Habis' : ''))); a.appendChild(d); a.appendChild(el('span', 'pr', rp(p.harga))); res.appendChild(a); rows.push(a); }); }
      if (hs.length) { res.appendChild(el('div', 'cmd-h', 'Halaman')); hs.forEach(function (h) {
        var a = el('a', 'cmd-item'); a.href = h[1]; a.appendChild(el('span', 'em', h[2])); a.appendChild(el('b', '', h[0])); res.appendChild(a); rows.push(a); }); }
      if (!rows.length) res.appendChild(el('div', 'cmd-h', 'Tidak ada hasil untuk "' + q + '"'));
      tandai();
    });
  }
  function buka() { if (!cmd) return; cmd.hidden = false; inp.value = ''; isi(''); setTimeout(function () { inp.focus(); }, 30); }
  function tutup() { if (cmd) cmd.hidden = true; }
  var os = $('#openSearch'); if (os) os.onclick = buka;
  if (cmd) {
    inp.addEventListener('input', function () { isi(inp.value); });
    cmd.addEventListener('click', function (e) { if (e.target === cmd) tutup(); });
    document.addEventListener('keydown', function (e) {
      var typing = /INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '');
      if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !typing)) { e.preventDefault(); cmd.hidden ? buka() : tutup(); return; }
      if (cmd.hidden) return;
      if (e.key === 'Escape') tutup();
      else if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(sel + 1, rows.length - 1); tandai(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(sel - 1, 0); tandai(); }
      else if (e.key === 'Enter' && rows[sel]) { e.preventDefault(); location.href = rows[sel].getAttribute('href'); }
    });
  }
})();
