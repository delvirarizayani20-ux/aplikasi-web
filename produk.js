(function () {
  /* Kartu produk: klik gambar membuka halaman detail, tombol Cepat membuka tampilan cepat */
  document.querySelectorAll('.card').forEach(function (c) {
    var art = c.querySelector('.art'); if (!art) return;
    var old = art.onclick; art.onclick = null; var id = c.dataset.id;
    var q = art.querySelector('.qv-btn');
    if (q) q.addEventListener('click', function (e) {
      e.stopPropagation(); e.preventDefault(); if (old) old.call(art, e);
      var l = document.getElementById('qvLink'); if (l) l.href = 'produk-detail.php?id=' + id;
    });
    art.addEventListener('click', function (e) { if (e.target.closest('.fav,.qv-btn')) return; location.href = 'produk-detail.php?id=' + id; });
  });
  var l = document.getElementById('qvLink'); if (l && l.getAttribute('href') === '#') l.addEventListener('click', function (e) { e.preventDefault(); });

  /* Halaman detail: tab, perbesar gambar, bilah beli lengket */
  var tabs = [].slice.call(document.querySelectorAll('.tabs [data-tab]'));
  function show(n) { tabs.forEach(function (b) { b.classList.toggle('on', b.dataset.tab === n); }); [].forEach.call(document.querySelectorAll('.tabpane'), function (p) { p.hidden = p.dataset.pane !== n; }); }
  tabs.forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.tab); }); });
  [].forEach.call(document.querySelectorAll('[data-open-tab]'), function (a) { a.addEventListener('click', function () { show(a.dataset.openTab); var i = document.getElementById('info'); if (i) i.scrollIntoView({ behavior: 'smooth' }); }); });
  if (tabs.length && location.hash === '#ulasan') { show('ulasan'); var i = document.getElementById('info'); if (i) setTimeout(function () { i.scrollIntoView(); }, 50); }
  var im = document.querySelector('.dart img'), lb = document.getElementById('lb');
  if (im && lb) {
    im.style.cursor = 'zoom-in';
    im.addEventListener('click', function () { lb.querySelector('img').src = im.src; lb.hidden = false; });
    lb.addEventListener('click', function () { lb.hidden = true; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') lb.hidden = true; });
  }
  var buy = document.querySelector('.buy'), st = document.getElementById('sticky');
  if (buy && st && 'IntersectionObserver' in window) new IntersectionObserver(function (es) { st.classList.toggle('on', !es[0].isIntersecting && es[0].boundingClientRect.top < 0); }).observe(buy);
})();
