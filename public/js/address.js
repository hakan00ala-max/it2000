// New-address form: province -> city dropdowns, "other city" box, and the optional Leaflet map pin.
(function () {
  var dataEl = document.getElementById('iran-regions');
  if (!dataEl) return;
  var regions = {};
  try { regions = JSON.parse(dataEl.textContent); } catch (e) { return; }
  var OTHER = '__other';
  var fa = function (s) { return String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };

  var prov = document.querySelector('[data-province]');
  var city = document.querySelector('[data-city]');
  var cityOther = document.querySelector('[data-city-other]');

  function syncOther() {
    if (!cityOther) return;
    var on = city.value === OTHER;
    cityOther.hidden = !on;
    if (on) cityOther.focus();
  }

  function fillCities() {
    var list = (regions[prov.value] || {}).cities || [];
    city.innerHTML = '';
    list.forEach(function (c) { city.add(new Option(c, c)); });
    city.add(new Option('شهر دیگر…', OTHER));
    city.selectedIndex = 0;
    syncOther();
  }

  if (prov && city) {
    prov.addEventListener('change', function () { fillCities(); if (map && !marker) map.setView(center(), 11); });
    city.addEventListener('change', syncOther);
  }

  // ---- map ----
  var box = document.querySelector('[data-map]');
  var map = null, marker = null;
  if (!box || typeof L === 'undefined') return;
  var canvas = box.querySelector('[data-map-canvas]');
  var latIn = box.querySelector('[data-lat]'), lngIn = box.querySelector('[data-lng]');
  var status = box.querySelector('[data-map-status]');
  var clearBtn = box.querySelector('[data-map-clear]');
  var locateBtn = box.querySelector('[data-map-locate]');

  function center() { return (regions[prov && prov.value] || {}).c || [35.6892, 51.389]; }

  function showState() {
    if (marker) {
      var p = marker.getLatLng();
      status.textContent = 'موقعیت انتخاب شد ✓ (' + fa(p.lat.toFixed(5)) + '، ' + fa(p.lng.toFixed(5)) + ')';
      status.classList.add('ok');
    } else {
      status.textContent = 'هنوز موقعیتی انتخاب نشده است. روی نقشه بزنید.';
      status.classList.remove('ok');
    }
    clearBtn.hidden = !marker;
  }

  function save() {
    var p = marker.getLatLng();
    latIn.value = p.lat.toFixed(7);
    lngIn.value = p.lng.toFixed(7);
    showState();
  }

  function pin(latlng) {
    if (marker) { marker.setLatLng(latlng); } else {
      marker = L.marker(latlng, { draggable: true, autoPan: true }).addTo(map);
      marker.on('dragend', save);
    }
    save();
  }

  function init() {
    if (map) { map.invalidateSize(); return; }
    box.hidden = false;
    var hasOld = latIn.value && lngIn.value;
    map = L.map(canvas, { scrollWheelZoom: false, tap: true }).setView(hasOld ? [+latIn.value, +lngIn.value] : center(), hasOld ? 16 : 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'
    }).addTo(map);
    if (hasOld) pin([+latIn.value, +lngIn.value]);
    map.on('click', function (e) { pin(e.latlng); });
    showState();
  }

  clearBtn.addEventListener('click', function () {
    if (marker) { map.removeLayer(marker); marker = null; }
    latIn.value = ''; lngIn.value = '';
    showState();
  });

  if (!navigator.geolocation) { locateBtn.hidden = true; } else {
    locateBtn.addEventListener('click', function () {
      locateBtn.disabled = true;
      status.textContent = 'در حال پیدا کردن موقعیت شما…';
      navigator.geolocation.getCurrentPosition(function (pos) {
        locateBtn.disabled = false;
        var ll = [pos.coords.latitude, pos.coords.longitude];
        map.setView(ll, 17);
        pin(ll);
      }, function () {
        locateBtn.disabled = false;
        showState();
        status.textContent = 'دسترسی به موقعیت ممکن نشد. لطفاً روی نقشه بزنید.';
      }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
    });
  }

  // checkout: the new-address fields are shown only when "new address" is selected
  var radios = document.querySelectorAll('input[name="address_id"]');
  var newAddr = document.getElementById('newaddr');
  function syncNew() {
    var sel = document.querySelector('input[name="address_id"]:checked');
    var isNew = !radios.length || (sel && sel.value === 'new');
    if (newAddr) newAddr.hidden = !isNew;
    if (isNew) init();
  }
  radios.forEach(function (r) { r.addEventListener('change', syncNew); });
  syncNew();
})();
