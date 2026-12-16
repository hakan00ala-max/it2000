<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'IT2000')</title>
@include('partials.favicons')
<link rel="stylesheet" href="{{ asset_v('css/tokens.css') }}">
<script>try{if(localStorage.getItem('theme')==='dark')document.documentElement.setAttribute('data-theme','dark')}catch(e){}</script>
<style>
*{box-sizing:border-box}
body{margin:0;font-family:var(--font-sans);background:radial-gradient(circle at 80% 0,var(--c-primary-100),transparent 420px),var(--color-bg);color:var(--color-text);display:flex;flex-direction:column;min-height:100vh;align-items:center;justify-content:center;padding:16px;gap:18px;line-height:1.8}
.brand{display:inline-flex;align-items:center;gap:10px;font-size:28px;font-weight:900;direction:ltr;color:var(--c-primary-900);text-decoration:none}.brand i{font-style:normal;color:var(--c-primary-600)}.brand u{text-decoration:none;color:var(--c-gray-500);font-size:18px}
.card{background:var(--color-surface);border:1px solid var(--color-border);border-radius:var(--radius-xl);box-shadow:var(--shadow-md);padding:32px 28px;width:100%;max-width:420px;display:flex;flex-direction:column;gap:14px}
h1{margin:0;font-size:var(--fs-2xl);color:var(--color-heading);line-height:1.4}
label{font-size:var(--fs-sm);font-weight:700;color:var(--c-gray-700)}
input{height:50px;border:1px solid var(--color-border-strong);border-radius:var(--radius-md);padding:0 14px;font-size:16px;width:100%;font-family:inherit;background:var(--color-surface);color:inherit;transition:border-color var(--dur),box-shadow var(--dur)}
input:focus{outline:none;border-color:var(--c-primary-500);box-shadow:var(--ring)}
button{min-height:50px;border:none;border-radius:var(--radius-md);background:var(--c-primary-600);color:var(--color-on-primary);font-weight:700;font-size:16px;cursor:pointer;font-family:inherit;transition:background var(--dur)}
button:hover{background:var(--c-primary-700)}
:focus-visible{outline:3px solid var(--color-focus);outline-offset:2px}
a{color:var(--color-link)}
.err{background:var(--c-danger-50);color:var(--c-danger-600);border:1px solid #f7c4cf;border-radius:var(--radius-md);padding:10px 14px;font-size:14px}
.ok{background:var(--c-success-50);color:var(--c-success-700);border:1px solid #bfe5cb;border-radius:var(--radius-md);padding:10px 14px;font-size:14px}
.test-code{background:var(--c-warning-50);color:var(--c-warning-700);border-radius:var(--radius-md);padding:10px 14px;font-size:14px}.test-code b{font-size:20px;letter-spacing:3px;unicode-bidi:isolate}
.note{font-size:var(--fs-sm);color:var(--color-text-muted);line-height:1.9;margin:0}
.ltr{direction:ltr;text-align:right}
code{direction:ltr;unicode-bidi:isolate;background:var(--c-gray-50);padding:2px 8px;border-radius:8px;word-break:break-all}
.back{font-size:var(--fs-sm);color:var(--color-text-muted);text-decoration:none}
.brand-mark{width:36px;height:36px;border-radius:22%}
</style>
</head>
<body>
<a class="brand" href="{{ url('/') }}" aria-label="بازگشت به فروشگاه"><img class="brand-mark" src="{{ asset_v('favicon.svg') }}" alt="" width="34" height="34"><span>it<i>2000</i><u>.ir</u></span></a>
<main class="card">
@if (session('status'))<div class="ok" role="status">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="err" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@yield('content')
</main>
<a class="back" href="{{ url('/') }}">← بازگشت به فروشگاه</a>
</body>
</html>
