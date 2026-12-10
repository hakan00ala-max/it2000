// countdown timers: <span data-countdown="2026-12-10T23:59:00+03:30">
(function () {
  var fa = function (s) { return String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
  var els = document.querySelectorAll('[data-countdown]');
  function tick() {
    els.forEach(function (el) {
      var left = Math.floor((new Date(el.dataset.countdown).getTime() - Date.now()) / 1000);
      if (left <= 0) { el.textContent = fa('00 : 00 : 00'); if (!el.dataset.done) { el.dataset.done = 1; setTimeout(function () { location.reload(); }, 1500); } return; }
      var d = Math.floor(left / 86400), h = Math.floor(left % 86400 / 3600), m = Math.floor(left % 3600 / 60), s = left % 60;
      var p = function (n) { return (n < 10 ? '0' : '') + n; };
      el.textContent = fa((d ? d + ' روز ' : '') + p(h) + ' : ' + p(m) + ' : ' + p(s));
    });
  }
  if (els.length) { tick(); setInterval(tick, 1000); }
  // promo banner dismiss
  var pb = document.getElementById('promo');
  if (pb) {
    try { if (localStorage.getItem('promo_x_' + pb.dataset.id) === '1') pb.remove(); } catch (e) {}
    var x = pb.querySelector('.x');
    if (x) x.addEventListener('click', function () { try { localStorage.setItem('promo_x_' + pb.dataset.id, '1'); } catch (e) {} pb.remove(); });
  }
  // copy link / native share
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var url = b.dataset.copy;
      (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function () { b.textContent = 'کپی شد ✓'; }, function () { prompt('لینک را کپی کنید:', url); });
    });
  });
  document.querySelectorAll('[data-native-share]').forEach(function (b) {
    if (!navigator.share) { b.style.display = 'none'; return; }
    b.addEventListener('click', function () { navigator.share({ title: b.dataset.title, url: b.dataset.nativeShare }); });
  });
  var tok = document.querySelector('meta[name=csrf-token]');
  // confirm this page view from a real browser: bots that only download pages never run this
  (function () {
    var pv = document.querySelector('meta[name=pv]');
    if (!pv || !tok || navigator.webdriver) return;
    var sent = false;
    function send() {
      if (sent || document.visibilityState !== 'visible') return;
      sent = true;
      var fd = new FormData(); fd.append('t', pv.content); fd.append('_token', tok.content);
      if (navigator.sendBeacon) { navigator.sendBeacon('/track/view', fd); } else { fetch('/track/view', { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }); }
    }
    setTimeout(send, 1500);
    document.addEventListener('visibilitychange', function () { setTimeout(send, 1500); });
  })();
  // click tracking (phone / map links)
  document.querySelectorAll('[data-track]').forEach(function (a) {
    a.addEventListener('click', function () {
      if (!tok) return;
      var fd = new FormData(); fd.append('event', a.dataset.track); fd.append('_token', tok.content); fd.append('page', location.pathname);
      if (navigator.sendBeacon) navigator.sendBeacon('/track/click', fd);
    });
  });
  // image thumbnails -> main image
  document.querySelectorAll('[data-thumb]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      var big = document.getElementById('bigimg'); if (big) big.src = a.dataset.thumb;
      document.querySelectorAll('[data-thumb]').forEach(function (t) { t.setAttribute('aria-current', t === a ? 'true' : 'false'); });
    });
  });

  // ---- slide-in panels (mobile menu + mobile filter sheet) ----
  // Opens a panel, traps nothing but moves focus in, closes on Escape / backdrop / close button,
  // and returns focus to the button that opened it.
  function panel(el, openers, closers, backdrop) {
    if (!el) return;
    var last = null;
    function open(btn) {
      last = btn || null;
      el.hidden = false; if (backdrop) backdrop.hidden = false;
      requestAnimationFrame(function () { el.classList.add('open'); if (backdrop) backdrop.classList.add('show'); });
      openers.forEach(function (o) { o.setAttribute('aria-expanded', 'true'); });
      document.body.classList.add('no-scroll');
      var f = el.querySelector('button, a, input, summary'); if (f) f.focus();
    }
    function close() {
      el.classList.remove('open'); if (backdrop) backdrop.classList.remove('show');
      openers.forEach(function (o) { o.setAttribute('aria-expanded', 'false'); });
      document.body.classList.remove('no-scroll');
      if (el.dataset.hideWhenClosed) setTimeout(function () { if (!el.classList.contains('open')) { el.hidden = true; if (backdrop) backdrop.hidden = true; } }, 260);
      else if (backdrop) setTimeout(function () { if (!el.classList.contains('open')) backdrop.hidden = true; }, 260);
      if (last) last.focus();
    }
    openers.forEach(function (o) { o.addEventListener('click', function () { open(o); }); });
    closers.forEach(function (c) { c.addEventListener('click', close); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && el.classList.contains('open')) close(); });
    window.addEventListener('resize', function () { if (el.classList.contains('open') && window.matchMedia('(min-width: 981px)').matches) close(); });
  }
  var drawer = document.getElementById('drawer');
  if (drawer) {
    drawer.dataset.hideWhenClosed = '1';
    panel(drawer, [].slice.call(document.querySelectorAll('[data-drawer-open]')), [].slice.call(document.querySelectorAll('[data-drawer-close]')), document.querySelector('.drawer-bg'));
  }
  var filters = document.getElementById('filters');
  if (filters) {
    var fbg = document.querySelector('[data-filter-bg]');
    panel(filters, [].slice.call(document.querySelectorAll('[data-filter-open]')), [].slice.call(document.querySelectorAll('[data-filter-close]')), fbg);
  }

  // price filter inputs: accept Persian/Arabic digits and thousands separators, send plain numbers
  document.querySelectorAll('[data-price]').forEach(function (inp) {
    var en = function (s) { return String(s).replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); }).replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }); };
    var fmt = function () { var raw = en(inp.value).replace(/[^0-9]/g, ''); inp.value = raw ? Number(raw).toLocaleString('en-US') : ''; };
    fmt();
    inp.addEventListener('input', fmt);
    if (inp.form && !inp.form.dataset.priceHooked) {
      inp.form.dataset.priceHooked = '1';
      inp.form.addEventListener('submit', function () {
        inp.form.querySelectorAll('[data-price]').forEach(function (i) { i.value = en(i.value).replace(/[^0-9]/g, ''); });
      });
    }
  });
})();
// horizontal scroll cue (home category row on mobile): arrows + page dots, RTL-aware
(function () {
  document.querySelectorAll('[data-scroller]').forEach(function (box) {
    var track = box.querySelector('[data-scroller-track]'), nav = box.querySelector('[data-scroller-nav]');
    var dotsEl = box.querySelector('[data-scroller-dots]');
    var prev = box.querySelector('[data-scroll=prev]'), next = box.querySelector('[data-scroll=next]');
    if (!track || !nav) return;
    var rtl = getComputedStyle(track).direction === 'rtl';
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var pages = 0;
    // distance scrolled from the start edge (right edge in RTL), always >= 0
    function pos() { return Math.abs(track.scrollLeft); }
    function max() { return track.scrollWidth - track.clientWidth; }
    function step() { return Math.max(track.clientWidth * 0.8, 100); }
    function update() {
      var m = max(), over = m > 4;
      nav.hidden = !over;
      box.classList.toggle('has-more', over);
      if (!over) return;
      var n = Math.min(Math.ceil(track.scrollWidth / track.clientWidth), 8);
      if (n !== pages) { pages = n; dotsEl.innerHTML = new Array(n + 1).join('<i></i>'); }
      var p = pos(), atStart = p <= 4, atEnd = p >= m - 4;
      var idx = atEnd ? n - 1 : Math.round(p / m * (n - 1));
      dotsEl.querySelectorAll('i').forEach(function (d, i) { d.classList.toggle('on', i === idx); });
      prev.disabled = atStart; next.disabled = atEnd;
      box.classList.toggle('at-end', atEnd);
    }
    function go(dir) {
      var dx = step() * dir * (rtl ? -1 : 1);
      track.scrollBy({ left: dx, behavior: reduce ? 'auto' : 'smooth' });
    }
    prev.addEventListener('click', function () { go(-1); });
    next.addEventListener('click', function () { go(1); });
    var raf;
    track.addEventListener('scroll', function () { cancelAnimationFrame(raf); raf = requestAnimationFrame(update); }, { passive: true });
    window.addEventListener('resize', update);
    update();
  });
})();

// theme toggle (light <-> dark neon). The saved choice is applied early by an inline script in the layout <head>.
(function () {
  var root = document.documentElement;
  document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
    var sync = function () {
      var dark = root.getAttribute('data-theme') === 'dark';
      b.setAttribute('aria-pressed', dark ? 'true' : 'false');
      b.setAttribute('aria-label', dark ? 'تم روشن' : 'تم تیره');
      b.title = dark ? 'تم روشن' : 'تم تیره';
    };
    sync();
    b.addEventListener('click', function () {
      var dark = root.getAttribute('data-theme') !== 'dark';
      if (dark) root.setAttribute('data-theme', 'dark'); else root.removeAttribute('data-theme');
      try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}
      document.querySelectorAll('[data-theme-toggle]').forEach(function (x) { x.dispatchEvent(new Event('theme:sync')); });
    });
    b.addEventListener('theme:sync', sync);
  });
})();
