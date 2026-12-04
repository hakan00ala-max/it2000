<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'IT2000')</title>
<style>
body{margin:0;font-family:Vazirmatn,Tahoma,sans-serif;background:#eaf0fa;color:#14213d;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:16px;box-sizing:border-box}
.card{background:#fff;border-radius:22px;box-shadow:0 10px 30px rgba(13,33,82,.12);padding:28px;width:100%;max-width:420px;display:flex;flex-direction:column;gap:14px}
h1{margin:0;font-size:22px;color:#0d2152}
label{font-size:13px;font-weight:700;color:#4a5568}
input{height:48px;border:2px solid #d6deec;border-radius:12px;padding:0 14px;font-size:16px;width:100%;box-sizing:border-box;font-family:inherit}
button{height:50px;border:none;border-radius:12px;background:linear-gradient(135deg,#2f7df6,#1b4fd8);color:#fff;font-weight:800;font-size:16px;cursor:pointer;font-family:inherit}
.err{background:#ffe9ec;color:#be123c;border-radius:12px;padding:10px 14px;font-size:14px}
.ok{background:#e3f6ea;color:#166534;border-radius:12px;padding:10px 14px;font-size:14px}
.note{font-size:13px;color:#4a5568;line-height:1.9}
.ltr{direction:ltr;text-align:right}
code{direction:ltr;unicode-bidi:isolate;background:#f1f5fc;padding:2px 8px;border-radius:8px;word-break:break-all}
</style>
</head>
<body>
<main class="card">
@if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="err">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@yield('content')
</main>
</body>
</html>
