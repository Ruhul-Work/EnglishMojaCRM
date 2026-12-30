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
<title>লগইন · English Moja পার্টনার CRM</title>
@include('partials.head-meta', ['title' => 'লগইন'])
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $v }}">
<style>
  .login-wrap{min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px 16px}
  .login{width:100%;max-width:960px;display:grid;grid-template-columns:1.05fr 1fr;gap:18px;align-items:stretch}
  .login .card{padding:32px}
  .login-intro{display:flex;flex-direction:column;justify-content:space-between;gap:28px}
  .login-intro .big{font-size:40px;line-height:1.1}
  .login-intro ul{list-style:none;display:grid;gap:10px;margin-top:4px}
  .login-intro li{display:flex;gap:10px;align-items:flex-start;color:var(--forest-2);font-size:14px}
  .login-intro li b{width:22px;height:22px;border-radius:50%;background:var(--forest);color:var(--lime);display:grid;place-items:center;font-size:12px;flex:none;margin-top:1px}
  .login-brand{position:relative;display:flex;flex-direction:column;align-items:flex-start;gap:6px}
  .login-brand img{display:block;width:190px;max-width:70%;height:auto}
  .login form{display:grid;gap:16px}
  .login h1{font-size:24px;font-weight:600;letter-spacing:-.01em}
  .pw{position:relative}
  .pw .input{padding-right:48px}
  .pw button{position:absolute;right:4px;top:4px;width:34px;height:34px;border-radius:10px;display:grid;place-items:center;color:var(--muted)}
  .pw button:hover{background:var(--fill)}
  .remember{display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--ink-2);cursor:pointer}
  .remember input{width:16px;height:16px;accent-color:var(--forest)}
  .login .btn-dark{height:48px;font-size:15px}
  .login-foot{text-align:center;color:var(--muted);font-size:12.5px;margin-top:18px}
  @media (max-width:820px){
    .login{grid-template-columns:1fr;max-width:460px}
    .login-intro{order:2;gap:18px}
    .login-intro .big{font-size:30px}
    .login .card{padding:22px}
  }
  @media (max-width:560px){.input{font-size:16px}}
</style>
</head>
<body>
<div class="bg" aria-hidden="true"><i></i><i></i><i></i></div>
<main class="login-wrap">
  <div class="login">
    <section class="lime-card login-intro" aria-hidden="true">
      <svg class="star" viewBox="0 0 100 100" fill="currentColor"><path d="M50 0C53 30 70 47 100 50 70 53 53 70 50 100 47 70 30 53 0 50 30 47 47 30 50 0Z"/></svg>
      <div class="login-brand">
        <img src="{{ asset('images/logo.png') }}" alt="English Moja" width="377" height="86">      </div>
      <div style="position:relative">
        <div class="big">শিক্ষক ও লাইব্রেরির সব কাজ এক জায়গায়</div>
        <ul style="margin-top:18px">
          <li><b>১</b>কল লগ, ফলো-আপ আর WhatsApp বার্তা</li>
          <li><b>২</b>অর্ডার রিসিভ, অর্ডার, ইনভয়েস ও বকেয়া</li>
          <li><b>৩</b>সৌজন্য কপি, অভিযোগ আর বিক্রির রিপোর্ট</li>
        </ul>
      </div>
    </section>

    <section class="card">
      <form method="POST" action="{{ route('login.attempt') }}" novalidate>
        @csrf
        <div>
          <h1>লগইন করুন</h1>
          <p class="label" style="margin-top:4px">অ্যাডমিনের দেওয়া ইউজারনেম (বা মোবাইল নম্বর/ইমেইল) আর পাসওয়ার্ড দিন।</p>
        </div>

        @if ($errors->any())
          <div class="banner warn" role="alert" style="margin:0">
            <svg class="i" viewBox="0 0 24 24"><path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17.5v.5"/></svg>
            <div class="grow"><span>{{ $errors->first() }}</span></div>
          </div>
        @endif

        <label class="field">
          <span>ইউজারনেম, মোবাইল নম্বর বা ইমেইল</span>
          <input class="input en {{ $errors->has('login') ? 'invalid' : '' }}" name="login" value="{{ old('login') }}" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="ইউজারনেম বা 01XXXXXXXXX">
        </label>

        <label class="field">
          <span>পাসওয়ার্ড</span>
          <div class="pw">
            <input class="input en" id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            <button type="button" onclick="const i=document.getElementById('password');i.type=i.type==='password'?'text':'password';this.setAttribute('aria-pressed',i.type==='text')" aria-label="পাসওয়ার্ড দেখুন" aria-pressed="false"><svg class="i" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
          </div>
        </label>

        <label class="remember"><input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> এই ডিভাইসে লগইন থাকুক</label>

        <button class="btn btn-dark" type="submit">
          <svg class="i" viewBox="0 0 24 24"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/></svg>
          লগইন
        </button>

        <p class="label" style="text-align:center">অ্যাকাউন্ট নেই বা পাসওয়ার্ড ভুলে গেছেন? অ্যাডমিনের সাথে যোগাযোগ করুন।</p>
      </form>
    </section>
  </div>
  <p class="login-foot">© {{ date('Y') }} {{ config('crm.brand.site') }} · <a class="dev-credit-inline" href="https://bintelfuturetech.com/" target="_blank" rel="noopener">Developed by <b>BINTEL FUTURE TECH</b></a></p>
</main>
<script>document.querySelector('form').addEventListener('submit',function(){const b=this.querySelector('button[type=submit]');b.disabled=true;});</script>
</body>
</html>
