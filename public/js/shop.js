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
  // click tracking (phone / map links)
  var tok = document.querySelector('meta[name=csrf-token]');
  document.querySelectorAll('[data-track]').forEach(function (a) {
    a.addEventListener('click', function () {
      if (!tok) return;
      var fd = new FormData(); fd.append('event', a.dataset.track); fd.append('_token', tok.content); fd.append('page', location.pathname);
      if (navigator.sendBeacon) navigator.sendBeacon('/track/click', fd);
    });
  });
  // image thumbnails -> main image
  document.querySelectorAll('[data-thumb]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); var big = document.getElementById('bigimg'); if (big) big.src = a.dataset.thumb; });
  });
})();
