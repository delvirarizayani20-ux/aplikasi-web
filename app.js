let fav = []; try { fav = JSON.parse(localStorage.getItem('ank_fav') || '[]'); } catch (e) {}
const dummy = () => ({ value: '', classList: { toggle() {}, add() {}, remove() {} }, style: {}, setAttribute() {}, append() {}, querySelector: dummy });
const $ = s => document.querySelector(s) || dummy(), $$ = s => [...document.querySelectorAll(s)];
const rp = n => 'Rp ' + n.toLocaleString('id-ID');
let cart = {};
try { cart = JSON.parse(localStorage.getItem('ank_cart') || '{}'); } catch (e) {}
const save = () => { try { localStorage.setItem('ank_cart', JSON.stringify(cart)); } catch (e) {} render(); };

function toast(msg) {
  const t = $('#toast'); t.textContent = msg; t.classList.add('show');
  clearTimeout(t._t); t._t = setTimeout(() => t.classList.remove('show'), 2200);
}
function openCart(o) {
  $('#drawer').classList.toggle('open', o); $('#overlay').classList.toggle('open', o);
  $('#drawer').setAttribute('aria-hidden', !o);
}
function render() {
  const box = $('#cartItems'); box.textContent = '';
  const ids = Object.keys(cart); let total = 0, n = 0;
  if (!ids.length) { const p = document.createElement('p'); p.className = 'muted'; p.textContent = 'Keranjang masih kosong. Pilih kopi favorit Anda dulu.'; box.append(p); }
  ids.forEach(id => {
    const c = cart[id]; total += c.harga * c.qty; n += c.qty;
    const row = document.createElement('div'); row.className = 'ci';
    const nm = document.createElement('div'); const b = document.createElement('b'); b.textContent = c.nama;
    const sm = document.createElement('small'); sm.textContent = rp(c.harga); nm.append(b, document.createElement('br'), sm);
    const q = document.createElement('div'); q.className = 'qty';
    [['−', -1], [c.qty, 0], ['+', 1]].forEach(([t, d]) => {
      if (d === 0) { const s = document.createElement('span'); s.textContent = t; q.append(s); return; }
      const bt = document.createElement('button'); bt.type = 'button'; bt.textContent = t;
      bt.onclick = () => {
        c.qty += d;
        if (c.qty > c.stok) { c.qty = c.stok; toast('Stok maksimal tercapai'); }
        if (c.qty < 1) delete cart[id];
        save();
      };
      q.append(bt);
    });
    row.append(nm, q); box.append(row);
  });
  $('#cartTotal').textContent = rp(total);
  $('#cartCount').textContent = n; $('#cartCount').classList.toggle('on', n > 0);
  if ($('#itemsField')) $('#itemsField').value = JSON.stringify(ids.map(id => ({ id: +id, qty: cart[id].qty })));
  {const bar=$('#cartBar');if(bar){bar.classList.toggle('on',n>0);$('#barInfo').textContent=n+' item, '+rp(total);}}
  if ($('#pay')) $('#pay').disabled = !ids.length;
}
$$('.add').forEach(b => b.onclick = () => {
  const id = b.dataset.id, s = +b.dataset.stok;
  const c = cart[id] || (cart[id] = { nama: b.dataset.nama, harga: +b.dataset.harga, stok: s, qty: 0 });
  const n = +(b.dataset.qty || 1); if (c.qty + n > s) return toast('Stok tidak mencukupi');
  c.qty += n; save(); toast(b.dataset.nama + ' ditambahkan 🛒');
  $('#cartCount').classList.remove('pop'); void $('#cartCount').offsetWidth; $('#cartCount').classList.add('pop');
});
$('#openCart').onclick = () => openCart(true);
$('#closeCart').onclick = $('#overlay').onclick = () => openCart(false);
document.addEventListener('keydown', e => e.key === 'Escape' && openCart(false));
render();

// Filter & pencarian
let kat = 'Semua';
function filter() {
  const q = $('#cari').value.toLowerCase().trim(); let v = 0;
  $$('.card').forEach(c => {
    const ok = (kat === 'Semua' || c.dataset.kat === kat || (kat === 'Favorit' && fav.includes(c.dataset.id))) && c.dataset.teks.includes(q);
    c.hidden = !ok; if (ok) v++;
  });
  $('#kosong').hidden = v > 0;
  $('#jumlah').textContent = 'Menampilkan ' + v + ' produk';
}
$$('.chip').forEach(c => c.onclick = () => {
  $$('.chip').forEach(x => x.classList.remove('on')); c.classList.add('on'); kat = c.dataset.kat; filter();
});
$('#cari').oninput = filter;

// Navbar, menu mobile, tombol ke atas
const onScroll = () => { $('#nav').classList.toggle('small', scrollY > 40); $('#toTop').classList.toggle('show', scrollY > 600); };
addEventListener('scroll', onScroll); onScroll();
$('#burger').onclick = () => $('#menu').classList.toggle('open');
$$('#menu a').forEach(a => a.onclick = () => $('#menu').classList.remove('open'));
$('#toTop').onclick = () => scrollTo({ top: 0, behavior: 'smooth' });

// Animasi muncul saat scroll & hitung angka
const io = new IntersectionObserver(es => es.forEach(e => {
  if (!e.isIntersecting) return; e.target.classList.add('in'); io.unobserve(e.target);
  e.target.querySelectorAll('[data-count]').forEach(el => {
    const to = +el.dataset.count, t0 = performance.now();
    const step = t => { const p = Math.min((t - t0) / 1200, 1); el.textContent = Math.round(to * p); if (p < 1) requestAnimationFrame(step); };
    requestAnimationFrame(step);
  });
}), { threshold: .15 });
$$('.reveal').forEach(el => io.observe(el));
const fl = $('#flash'); if (fl) setTimeout(() => fl.classList.add('hide'), 6000);

// Urutkan produk
$('#urut').onchange = e => {
  const g = $('#grid'), v = e.target.value, nm = c => c.querySelector('h3').textContent;
  [...g.children].sort((a, b) => v === 'asc' ? a.dataset.harga - b.dataset.harga : v === 'desc' ? b.dataset.harga - a.dataset.harga : v === 'nama' ? nm(a).localeCompare(nm(b)) : a.dataset.i - b.dataset.i).forEach(c => g.append(c));
};
// Lihat detail produk
let cur = null; const qv = $('#qv'), closeQv = () => qv.classList.remove('open');
$$('.card .art').forEach(el => el.onclick = () => {
  const c = cur = el.closest('.card');
  { const im = c.querySelector('.art img'), qa = $('#qvArt'); qa.textContent = ''; qa.classList.toggle('img', !!im); if (im) qa.append(im.cloneNode()); else qa.textContent = c.querySelector('.art i').textContent; } $('#qvKat').textContent = c.querySelector('.kat').textContent + ' dari ' + c.querySelector('.origin').textContent;
  $('#qvNama').textContent = c.querySelector('h3').textContent; $('#qvDesc').textContent = c.querySelector('p').textContent; $('#qvHarga').textContent = c.querySelector('strong').textContent;
  $('#qvTip').textContent = {Biji: 'Gilingkan sebelum diseduh. Cocok untuk V60 atau tubruk.', Bubuk: 'Siap diseduh. Cocok untuk tubruk atau french press.', Minuman: 'Siap diminum. Simpan di kulkas dan kocok sebelum diminum.'}[c.dataset.kat] || '';
  $('#qvLink').href = 'produk-detail.php?id=' + c.dataset.id;
  qv.classList.add('open');
});
$('#qvAdd').onclick = () => { cur.querySelector('.add').click(); closeQv(); };
$('#qvX').onclick = closeQv; qv.onclick = e => e.target === qv && closeQv();
document.addEventListener('keydown', e => e.key === 'Escape' && closeQv());
$('#cartBar').onclick = () => openCart(true);

// Favorit
const paintFav = () => $$('.card').forEach(c => { const on = fav.includes(c.dataset.id), b = c.querySelector('.fav'); b.textContent = on ? '♥' : '♡'; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on); });
$$('.fav').forEach(b => b.onclick = e => {
  e.stopPropagation(); const id = b.closest('.card').dataset.id;
  fav = fav.includes(id) ? fav.filter(x => x !== id) : [...fav, id];
  try { localStorage.setItem('ank_fav', JSON.stringify(fav)); } catch (er) {}
  paintFav(); if (kat === 'Favorit') filter(); toast(fav.includes(id) ? 'Disimpan ke favorit' : 'Dihapus dari favorit');
});
paintFav();
// Kalkulator seduh
const M = { tubruk: [15, '92–96 °C', '3–4 menit', 'Halus, seperti bubuk kasar'], v60: [16, '92–96 °C', '2,5–3 menit', 'Sedang, seperti garam meja'], fp: [14, '93–96 °C', '4 menit', 'Kasar, seperti garam laut'] };
let mt = 'tubruk';
function brew() {
  const air = +$('#air').value, m = M[mt];
  $('#airVal').textContent = air + ' ml'; $('#gram').textContent = (air / m[0]).toFixed(1).replace('.', ',') + ' g';
  $('#suhu').textContent = m[1]; $('#waktu').textContent = m[2]; $('#gil').textContent = m[3];
}
$$('.mchip').forEach(c => c.onclick = () => { $$('.mchip').forEach(x => x.classList.remove('on')); c.classList.add('on'); mt = c.dataset.m; brew(); });
$('#air').oninput = brew; brew();
// Penanda menu aktif
const spy = new IntersectionObserver(es => es.forEach(e => e.isIntersecting && $$('#menu a').forEach(a => a.classList.toggle('on', a.getAttribute('href') === '#' + e.target.id))), { rootMargin: '-40% 0px -55% 0px' });
['produk', 'tentang', 'cara', 'seduh', 'faq', 'kontak'].forEach(i => { const el = document.getElementById(i); el && spy.observe(el); });

filter();
