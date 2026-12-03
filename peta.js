(function () {
  var D = window.LOK || {}, info = document.getElementById('petaInfo');
  if (!info) return;
  function el(t, c, x) { var e = document.createElement(t); if (c) e.className = c; if (x != null) e.textContent = x; return e; }
  function rp(n) { return n.toLocaleString('id-ID'); }
  function show(id) {
    var d = D[id]; if (!d) return;
    document.querySelectorAll('.dot,.lok').forEach(function (x) { x.classList.toggle('on', x.dataset.id == id); });
    info.textContent = '';
    if (d.g) { var im = el('img', 'info-img'); im.src = d.g; im.alt = 'Gambar ' + d.k; info.appendChild(im); if (/\.svg$/.test(d.g)) info.appendChild(el('small', 'foto-note', 'Gambar ilustrasi kota')); }
    info.appendChild(el('h3', '', d.k)); info.appendChild(el('small', 'muted', d.p + ' · ' + d.w));
    info.appendChild(el('div', 'tot', rp(d.t))); info.appendChild(el('small', 'muted', d.t ? 'unit produk terdistribusi' : 'Data distribusi belum diisi'));
    if (d.i.length) { var ul = el('ul'); d.i.forEach(function (r) { var li = el('li'); li.appendChild(el('span', '', r[0] + ' (' + r[1] + ')')); li.appendChild(el('b', '', rp(r[2]))); ul.appendChild(li); }); info.appendChild(ul); }
  }
  document.querySelectorAll('.dot').forEach(function (d) {
    d.addEventListener('click', function () { show(d.dataset.id); });
    d.addEventListener('mouseenter', function () { show(d.dataset.id); });
    d.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); show(d.dataset.id); } });
  });
  document.querySelectorAll('.lok').forEach(function (c) { c.addEventListener('click', function () { show(c.dataset.id); }); });
})();
