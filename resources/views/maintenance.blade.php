@php
    // Also used by errors/503 (php artisan down during a deploy), so every value has a safe fallback.
    $message ??= \App\Support\Maintenance::DEFAULT_MESSAGE;
    $until ??= null;
    $preview ??= false;
    $phone = setting('phone', '02141603');
    $tel = preg_replace('/\D/', '', digits_en($phone));
@endphp
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<link rel="icon" href="/favicon.ico" sizes="32x32"><link rel="icon" href="/favicon-32x32.png" type="image/png" sizes="32x32"><link rel="apple-touch-icon" href="/apple-touch-icon.png">
<meta http-equiv="refresh" content="120">
<meta name="theme-color" content="#070d24">
<title>در حال به‌روزرسانی | IT2000</title>
<link rel="preload" href="{{ asset('fonts/vazirmatn/Vazirmatn-Variable.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset_v('css/tokens.css') }}">
<style>
*{box-sizing:border-box}
html,body{height:100%}
body{margin:0;font-family:var(--font-sans);color:#fff;line-height:1.9;background:var(--c-ink-950);overflow-x:hidden;
  background-image:radial-gradient(900px 520px at 85% -10%,rgba(58,108,240,.55),transparent 60%),radial-gradient(700px 480px at -10% 110%,rgba(124,58,237,.45),transparent 60%),linear-gradient(160deg,#0d2152 0%,#070d24 70%)}
.grid{position:fixed;inset:0;background-image:linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px);background-size:44px 44px;mask-image:radial-gradient(circle at 50% 40%,#000,transparent 75%);pointer-events:none}
.wrap{position:relative;min-height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:32px 18px;gap:28px;text-align:center}
.brand{display:inline-flex;align-items:center;gap:10px;font-size:30px;font-weight:900;direction:ltr;color:#fff;text-decoration:none;letter-spacing:-.5px}.brand i{font-style:normal;color:#8fb0fa}.brand u{text-decoration:none;color:rgba(255,255,255,.55);font-size:19px}
.card{width:100%;max-width:620px;padding:40px 34px 34px;border-radius:28px;background:linear-gradient(180deg,rgba(255,255,255,.10),rgba(255,255,255,.04));border:1px solid rgba(255,255,255,.14);box-shadow:0 30px 80px rgba(0,0,0,.45),inset 0 1px 0 rgba(255,255,255,.12);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px)}
.art{width:180px;height:150px;margin:0 auto 10px;display:block}
.g1{transform-origin:62px 92px;animation:spin 9s linear infinite}
.g2{transform-origin:122px 56px;animation:spin 6s linear infinite reverse}
@keyframes spin{to{transform:rotate(360deg)}}
.badge{display:inline-flex;align-items:center;gap:8px;padding:4px 14px;border-radius:99px;background:rgba(143,176,250,.14);border:1px solid rgba(143,176,250,.35);color:#bcd0fd;font-size:13px;font-weight:700}
.badge i{width:8px;height:8px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 0 rgba(74,222,128,.7);animation:pulse 1.8s infinite}
@keyframes pulse{70%{box-shadow:0 0 0 9px rgba(74,222,128,0)}100%{box-shadow:0 0 0 0 rgba(74,222,128,0)}}
h1{margin:16px 0 8px;font-size:clamp(24px,5vw,34px);line-height:1.5;font-weight:900;background:linear-gradient(90deg,#fff,#bcd0fd);-webkit-background-clip:text;background-clip:text;color:transparent}
p.msg{margin:0 auto;max-width:480px;color:rgba(255,255,255,.78);font-size:16px;white-space:pre-line}
.bar{height:8px;border-radius:99px;background:rgba(255,255,255,.10);overflow:hidden;margin:26px auto 0;max-width:420px}
.bar span{display:block;height:100%;width:40%;border-radius:inherit;background:linear-gradient(90deg,#3a6cf0,#8b5cf6,#3a6cf0);background-size:200% 100%;animation:slide 2.4s ease-in-out infinite}
@keyframes slide{0%{transform:translateX(160%)}100%{transform:translateX(-260%)}}
.eta{margin-top:18px;display:inline-flex;gap:8px;align-items:center;font-size:14px;color:rgba(255,255,255,.85);background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:6px 14px}
.eta b{color:#fff;font-size:16px}
.help{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;align-items:center;margin-top:26px;padding-top:22px;border-top:1px solid rgba(255,255,255,.10);font-size:14px;color:rgba(255,255,255,.7)}
.help a{display:inline-flex;align-items:center;gap:8px;color:#fff;text-decoration:none;font-weight:700;background:var(--c-primary-600);padding:9px 18px;border-radius:12px;transition:background .2s}
.help a:hover{background:var(--c-primary-500)}
.help a:focus-visible{outline:3px solid #8fb0fa;outline-offset:3px}
.foot{font-size:13px;color:rgba(255,255,255,.45)}
.ltr{direction:ltr;unicode-bidi:isolate}
.pv{position:fixed;top:0;inset-inline:0;z-index:5;text-align:center;font-size:13px;font-weight:700;padding:6px 12px;background:#fbbf24;color:#3b2300}
@media (max-width:520px){.card{padding:30px 20px 26px;border-radius:22px}.art{width:150px;height:125px}p.msg{font-size:15px}}
@media (prefers-reduced-motion:reduce){.g1,.g2,.bar span,.badge i{animation:none}.bar span{width:100%;opacity:.6}}
.brand-mark{width:38px;height:38px;border-radius:22%}
</style>
</head>
<body>
@if ($preview)<div class="pv">پیش‌نمایش برای مدیر: مشتریان همین صفحه را می‌بینند@if (! \App\Support\Maintenance::on()) (سایت الان باز است)@endif</div>@endif
<div class="grid" aria-hidden="true"></div>
<div class="wrap">
<span class="brand" aria-label="it2000.ir"><img class="brand-mark" src="/favicon.svg" alt="" width="38" height="38"><span>it<i>2000</i><u>.ir</u></span></span>
<main class="card">
<svg class="art" viewBox="0 0 180 150" aria-hidden="true">
<defs><linearGradient id="gA" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#8fb0fa"/><stop offset="1" stop-color="#3a6cf0"/></linearGradient>
<linearGradient id="gB" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#c4b5fd"/><stop offset="1" stop-color="#7c3aed"/></linearGradient></defs>
<g class="g1"><path fill="url(#gA)" d="M62 52l7 1 3 10 8 4 9-5 6 5-5 9 3 8 10 3v8l-10 3-3 8 5 9-6 6-9-5-8 3-3 10h-8l-3-10-8-3-9 5-6-6 5-9-3-8-10-3v-8l10-3 3-8-5-9 6-6 9 5 8-3 3-10z"/><circle cx="62" cy="92" r="15" fill="#0d2152"/></g>
<g class="g2"><path fill="url(#gB)" d="M118 26h8l2 8 6 3 7-4 6 6-4 7 3 6 8 2v8l-8 2-3 6 4 7-6 6-7-4-6 3-2 8h-8l-2-8-6-3-7 4-6-6 4-7-3-6-8-2v-8l8-2 3-6-4-7 6-6 7 4 6-3z"/><circle cx="122" cy="56" r="10" fill="#0d2152"/></g>
</svg>
<span class="badge"><i></i>در حال ارتقای فروشگاه</span>
<h1>به‌زودی با تجربه‌ای بهتر برمی‌گردیم</h1>
<p class="msg">{{ $message }}</p>
<div class="bar" role="progressbar" aria-label="در حال به‌روزرسانی"><span></span></div>
@if ($until)<div class="eta">⏱ بازگشت تقریبی: <b>ساعت {{ jd($until, 'H:i') }}</b></div>@endif
<div class="help"><span>سفارش فوری یا سؤالی دارید؟</span><a href="tel:{{ $tel }}">📞 <span class="ltr">{{ fa($phone) }}</span></a></div>
</main>
<div class="foot">از صبوری و همراهی شما سپاسگزاریم 💙 · این صفحه خودکار به‌روز می‌شود</div>
</div>
</body>
</html>
