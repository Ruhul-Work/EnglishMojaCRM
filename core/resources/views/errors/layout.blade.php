@php
    $v = @filemtime(public_path('css/app.css')) ?: config('crm.brand.version');
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#1B3613">
<meta name="robots" content="noindex,nofollow">
<title>@yield('code') · English Moja পার্টনার CRM</title>
@include('partials.head-meta', ['title' => trim($__env->yieldContent('code'))])
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $v }}">
<style>
  .err-wrap{min-height:100vh;min-height:100dvh;display:grid;place-items:center;padding:24px 16px}
  .err{width:100%;max-width:480px;text-align:center;padding:36px 28px}
  .err .code{display:inline-flex;align-items:center;gap:8px;background:var(--forest);color:var(--lime);border-radius:999px;padding:4px 14px;font-family:'Outfit';font-weight:600;font-size:13px;letter-spacing:.04em}
  .err h1{font-size:24px;font-weight:600;margin:18px 0 6px;letter-spacing:-.01em}
  .err p{color:var(--muted);font-size:14.5px}
  .err .acts{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:24px}
  .err-logo{display:block;width:180px;height:auto;margin:0 auto 20px}
</style>
</head>
<body>
<div class="bg" aria-hidden="true"><i></i><i></i><i></i></div>
<main class="err-wrap">
  <div class="card err">
    <img class="err-logo" src="{{ asset('images/logo.png') }}" alt="English Moja" width="377" height="86">
    <span class="code">@yield('code')</span>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <div class="acts">
      <button type="button" class="btn btn-line" onclick="history.length>1?history.back():location.href='{{ url('/') }}'">আগের পেজ</button>
      <a class="btn btn-dark" href="{{ url('/') }}">ওভারভিউতে যান</a>
    </div>
  </div>
</main>
</body>
</html>
