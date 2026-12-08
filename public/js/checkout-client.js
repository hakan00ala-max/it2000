// Checkout: fill hidden fields with the screen size, time zone and (where the browser supports it)
// Client Hints, so the shop can see on the order which device it was placed from. Admin-only.
(function () {
  var set = function (k, v) { var el = document.querySelector('[data-client="' + k + '"]'); if (el && v != null) el.value = String(v).slice(0, 60); };
  try {
    var s = window.screen || {};
    set('screen', (s.width || 0) + 'x' + (s.height || 0) + (window.devicePixelRatio ? '@' + Math.round(window.devicePixelRatio * 100) / 100 : ''));
  } catch (e) {}
  try { set('tz', Intl.DateTimeFormat().resolvedOptions().timeZone); } catch (e) {}
  try { if ('ontouchstart' in window || navigator.maxTouchPoints > 0) set('touch', '1'); } catch (e) {}
  try {
    var ua = navigator.userAgentData;
    if (ua && ua.getHighEntropyValues) {
      ua.getHighEntropyValues(['platformVersion', 'model']).then(function (h) {
        set('platform', ua.platform); set('platformVersion', h.platformVersion); set('model', h.model);
      }).catch(function () {});
    }
  } catch (e) {}
})();
