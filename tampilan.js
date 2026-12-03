(function () {
  var d = document, root = d.documentElement; root.classList.add('js');
  var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var bar = d.createElement('div'); bar.id = 'prog'; d.body.appendChild(bar);
  function prog() { var h = root.scrollHeight - innerHeight; bar.style.width = (h > 0 ? scrollY / h * 100 : 0) + '%'; }
  addEventListener('scroll', prog, { passive: true }); prog();

  var sel = '.wrap > h2,.wrap > .lead,.card,.tile,.lok,.points > div,.steps li,.wsum > div,.msg,.suasana > *,.trust > div,.ord,.faq details,.petabox > *,.lokstat > div,.nums > div,.values-box';
  var io = ('IntersectionObserver' in window && !reduce) ? new IntersectionObserver(function (es) {
    es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
  }, { threshold: .12, rootMargin: '0px 0px -6% 0px' }) : null;
  [].slice.call(d.querySelectorAll(sel)).forEach(function (el) {
    var i = [].indexOf.call(el.parentNode.children, el);
    el.style.setProperty('--d', Math.min(i, 8)); el.classList.add('rv');
    if (!io || el.getBoundingClientRect().top < innerHeight * .92) el.classList.add('in'); else io.observe(el);
  });

  var h = d.querySelector('.hero');
  if (h && !reduce) {
    var w = d.createElement('div'); w.className = 'beans'; w.setAttribute('aria-hidden', 'true');
    for (var i = 0; i < 14; i++) {
      var s = d.createElement('span'); s.textContent = '🫘';
      s.style.cssText = 'left:' + (Math.random() * 96) + '%;font-size:' + (14 + Math.random() * 22) + 'px;animation-duration:' + (12 + Math.random() * 14) + 's;animation-delay:-' + (Math.random() * 20) + 's';
      w.appendChild(s);
    }
    h.insertBefore(w, h.firstChild);
    var logo = h.querySelector('.herologo');
    if (logo && matchMedia('(pointer:fine)').matches) {
      h.addEventListener('mousemove', function (e) {
        var r = h.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
        logo.style.transform = 'translate(' + (x * -18) + 'px,' + (y * -14) + 'px) rotate(' + (x * 4) + 'deg)';
      });
      h.addEventListener('mouseleave', function () { logo.style.transform = ''; });
    }
  }
})();
