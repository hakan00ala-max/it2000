<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>به‌زودی برمی‌گردیم | {{ setting('store_name', 'IT2000') }}</title>
@if ($fav = upload_url(setting('favicon')))<link rel="icon" href="{{ $fav }}">@endif
<link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-Variable.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset_v('css/tokens.css') }}">
<meta name="theme-color" content="#0d2152">
<style>
*{box-sizing:border-box}
html,body{margin:0;min-height:100%}
body{font-family:var(--font-sans);color:#e8eefc;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:28px 18px;
  background:radial-gradient(1200px 600px at 85% -10%,rgba(58,108,240,.55),transparent 60%),radial-gradient(900px 520px at -10% 110%,rgba(219,39,119,.35),transparent 60%),linear-gradient(160deg,#0b1636 0%,#0d2152 55%,#13348a 100%);overflow-x:hidden}
.dots{position:fixed;inset:0;pointer-events:none;background-image:radial-gradient(rgba(255,255,255,.08) 1px,transparent 1px);background-size:26px 26px;mask-image:linear-gradient(180deg,#000,transparent 85%)}
.box{position:relative;width:100%;max-width:640px;text-align:center;padding:40px 28px 30px;border-radius:28px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.14);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);box-shadow:0 30px 80px rgba(3,8,28,.45)}
.logo{display:flex;width:max-content;margin:0 auto;align-items:center;gap:10px;font-weight:800;font-size:1.25rem;color:#fff;text-decoration:none;direction:ltr}
.logo .mk{display:grid;place-items:center;width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#3a6cf0,#7c3aed);font-size:1rem;letter-spacing:.5px}
.logo i{font-style:normal;color:#8fb0fa}.logo u{text-decoration:none;color:#9fb3df;font-weight:600}
.logo img{max-height:52px;max-width:200px}
.art{display:block;margin:22px auto 8px;width:200px;height:150px}
.g1{transform-origin:84px 78px;animation:spin 9s linear infinite}
.g2{transform-origin:140px 52px;animation:spin 6s linear infinite reverse}
.spark{animation:blink 2.4s ease-in-out infinite}.spark.b{animation-delay:.8s}.spark.c{animation-delay:1.6s}
@keyframes spin{to{transform:rotate(360deg)}}
@keyframes blink{0%,100%{opacity:.25;transform:scale(.8)}50%{opacity:1;transform:scale(1)}}
.pill{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;font-size:.8125rem;font-weight:700;color:#fde68a;background:rgba(245,158,11,.14);border:1px solid rgba(245,158,11,.35)}
.pill i{width:8px;height:8px;border-radius:50%;background:#f59e0b;box-shadow:0 0 0 0 rgba(245,158,11,.7);animation:pulse 1.8s infinite}
@keyframes pulse{70%{box-shadow:0 0 0 10px rgba(245,158,11,0)}100%{box-shadow:0 0 0 0 rgba(245,158,11,0)}}
h1{margin:16px 0 10px;font-size:clamp(1.5rem,4.6vw,2.1rem);line-height:1.6;font-weight:800;color:#fff}
h1 span{background:linear-gradient(90deg,#8fb0fa,#f0abfc);-webkit-background-clip:text;background-clip:text;color:transparent}
.lead{margin:0 auto;max-width:480px;font-size:1rem;line-height:2.1;color:#c7d4f2}
.note{margin:18px auto 0;max-width:480px;padding:12px 16px;border-radius:14px;background:rgba(255,255,255,.08);border:1px dashed rgba(255,255,255,.25);font-size:.9375rem;line-height:2;color:#fff}
.eta{display:flex;justify-content:center;gap:10px;margin:22px 0 4px}
.eta div{min-width:74px;padding:10px 8px;border-radius:14px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14)}
.eta b{display:block;font-size:1.6rem;font-weight:800;color:#fff;font-variant-numeric:tabular-nums}
.eta small{font-size:.75rem;color:#9fb3df}
.eta-t{font-size:.8125rem;color:#9fb3df;margin:0}
.bar{height:6px;border-radius:99px;background:rgba(255,255,255,.1);overflow:hidden;margin:24px auto 0;max-width:320px}
.bar i{display:block;height:100%;width:40%;border-radius:inherit;background:linear-gradient(90deg,#3a6cf0,#a855f7,#ec4899);animation:load 2.2s ease-in-out infinite}
@keyframes load{0%{transform:translateX(160%)}100%{transform:translateX(-260%)}}
.foot{margin-top:26px;padding-top:18px;border-top:1px solid rgba(255,255,255,.12);display:flex;flex-wrap:wrap;gap:10px 18px;justify-content:center;font-size:.875rem;color:#9fb3df}
.foot a{color:#fff;text-decoration:none;font-weight:700}
.foot a:hover{text-decoration:underline}
.ltr{direction:ltr;unicode-bidi:isolate;display:inline-block}
@media (prefers-reduced-motion:reduce){.g1,.g2,.spark,.pill i,.bar i{animation:none}}
@media (max-width:480px){.box{padding:30px 18px 24px;border-radius:22px}.art{width:170px;height:128px}.eta div{min-width:64px}}
</style>
</head>
<body>
<div class="dots" aria-hidden="true"></div>
<main class="box">
<a class="logo" href="{{ url('/') }}" aria-label="{{ setting('store_name', 'IT2000') }}">
@if (setting('logo_light'))<img src="{{ upload_url(setting('logo_light')) }}" alt="{{ setting('store_name', 'IT2000') }}">@else<span class="mk">IT</span><span>it<i>2000</i><u>.ir</u></span>@endif
</a>

<svg class="art" viewBox="0 0 200 150" fill="none" aria-hidden="true">
<defs><linearGradient id="mg1" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3a6cf0"/><stop offset="1" stop-color="#7c3aed"/></linearGradient>
<linearGradient id="mg2" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ec4899"/><stop offset="1" stop-color="#f59e0b"/></linearGradient></defs>
<rect x="22" y="112" width="156" height="10" rx="5" fill="rgba(255,255,255,.12)"/>
<g class="g1"><path fill="url(#mg1)" d="M84 40l7 1 3 10 8 4 9-5 6 5-4 9 4 8 10 3 1 8-10 3-3 8 5 9-5 6-9-4-8 4-3 10h-8l-3-10-8-3-9 5-6-6 5-9-4-8-10-3v-8l10-3 3-8-5-9 6-6 9 5 8-4z"/><circle cx="84" cy="78" r="13" fill="#0d2152"/></g>
<g class="g2"><path fill="url(#mg2)" d="M140 26l5 1 1 6 5 2 5-3 4 3-3 5 2 5 6 1v5l-6 2-2 5 3 5-3 4-5-3-5 2-1 6h-5l-2-6-5-2-5 3-3-4 3-5-2-5-6-2v-5l6-1 2-5-3-5 3-3 5 3 5-2z"/><circle cx="140" cy="52" r="8" fill="#0d2152"/></g>
<circle class="spark" cx="34" cy="34" r="4" fill="#8fb0fa"/><circle class="spark b" cx="176" cy="96" r="3" fill="#f0abfc"/><circle class="spark c" cx="170" cy="18" r="2.5" fill="#fde68a"/>
</svg>

<span class="pill"><i></i>در حال به‌روزرسانی</span>
<h1>داریم سایت را <span>بهتر از قبل</span> می‌کنیم</h1>
<p class="lead">برای اینکه خریدی سریع‌تر، ساده‌تر و دلنشین‌تر داشته باشید، چند لحظه‌ای مشغول به‌روزرسانی هستیم. خیلی زود با امکانات تازه برمی‌گردیم؛ از صبر و همراهی‌تان صمیمانه سپاسگزاریم.</p>
@if (! empty($m['message']))<p class="note">{{ $m['message'] }}</p>@endif

@if ($until)
<div class="eta" id="eta" data-until="{{ $until->getTimestampMs() }}" data-now="{{ now()->getTimestampMs() }}" aria-live="polite">
<div><b data-h>{{ fa(str_pad((string) intdiv((int) now()->diffInMinutes($until), 60), 2, '0', STR_PAD_LEFT)) }}</b><small>ساعت</small></div>
<div><b data-m>{{ fa(str_pad((string) ((int) now()->diffInMinutes($until) % 60), 2, '0', STR_PAD_LEFT)) }}</b><small>دقیقه</small></div>
<div><b data-s>{{ fa('00') }}</b><small>ثانیه</small></div>
</div>
<p class="eta-t">زمان تقریبی برگشت: ساعت {{ fa($until->copy()->setTimezone(\App\Support\Jalali::tz())->format('H:i')) }} به وقت تهران</p>
@else
<div class="bar" aria-hidden="true"><i></i></div>
@endif

<div class="foot">
@if (setting('phone'))<span>کار فوری دارید؟ تماس بگیرید: <a class="ltr" href="tel:{{ preg_replace('/[^0-9+]/', '', (string) setting('phone')) }}">{{ fa(setting('phone')) }}</a></span>@endif
<span>{{ setting('company', 'تامین اندیشه میهن') }}</span>
</div>
</main>
@if ($until)
<script>
(function () {
  var box = document.getElementById('eta'); if (!box) { return; }
  var end = Number(box.dataset.until), skew = Number(box.dataset.now) - Date.now();
  var fa = function (n) { return String(n).padStart(2, '0').replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
  var h = box.querySelector('[data-h]'), m = box.querySelector('[data-m]'), s = box.querySelector('[data-s]');
  (function tick() {
    var left = Math.max(0, Math.floor((end - Date.now() - skew) / 1000));
    h.textContent = fa(Math.floor(left / 3600)); m.textContent = fa(Math.floor(left % 3600 / 60)); s.textContent = fa(left % 60);
    if (left === 0) { setTimeout(function () { location.reload(); }, 15000); return; }
    setTimeout(tick, 1000);
  })();
})();
</script>
@endif
</body>
</html>
