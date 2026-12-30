@php
    $v = fn (string $file) => @filemtime(public_path($file)) ?: config('crm.brand.version');
    $me = auth()->user();
    $roleName = $me->role->name ?? '—';
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#1B3613">
<meta name="robots" content="noindex,nofollow">
<title>@yield('title', 'ওভারভিউ') · English Moja পার্টনার CRM</title>
@include('partials.head-meta', ['title' => trim($__env->yieldContent('title', 'ওভারভিউ'))])
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $v('css/app.css') }}">
<script>try{if(localStorage.getItem('emcrm_collapsed')==='1')document.documentElement.classList.add('pre-collapsed')}catch(e){}</script>
@stack('head')
</head>
<body @if(session('toast')) data-toast="{{ session('toast') }}" @endif>
<script>if(document.documentElement.classList.contains('pre-collapsed'))document.body.classList.add('collapsed')</script>
<div class="bg" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="scrim" data-nav-close></div>
<div class="shell">
  <aside class="side" id="side">
    <div class="brand">
      <a class="brand-logo" href="{{ route('home') }}" title="English Moja পার্টনার CRM">
        <img class="brand-full" src="{{ asset('images/logo.png') }}" alt="English Moja" width="377" height="86">
        <img class="brand-icon" src="{{ asset('images/favicon.png') }}" alt="English Moja" width="64" height="63">
      </a>
      <button class="collapse-btn" data-collapse aria-label="সাইডবার ছোট/বড় করুন" title="সাইডবার ছোট/বড় করুন"><svg class="i" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16M15 10l-2 2 2 2"/></svg></button>
    </div>
    <nav class="nav" id="nav" aria-label="মেনু">
      @foreach ($nav as $group => $items)
        <div class="nav-group"><div class="nav-label">{{ $group }}</div>
          @foreach ($items as $item)
            <a href="{{ route($item['route']) }}" class="{{ $item['active'] ? 'active' : '' }}" title="{{ $item['label'] }}" @if($item['active']) aria-current="page" @endif>{!! icon($item['icon']) !!}<span>{{ $item['label'] }}</span>@if($item['badge'])<span class="count">{{ bn($item['badge']) }}</span>@endif</a>
          @endforeach
        </div>
      @endforeach
    </nav>
    <div class="side-foot">
      <div class="avatar">{{ initials($me->name) }}</div>
      <div class="who-txt"><b>{{ $me->name }}</b><span>{{ $roleName }}</span></div>
      <button class="collapse-btn" style="margin-left:auto" data-logout title="লগআউট" aria-label="লগআউট">{!! icon('logout') !!}</button>
    </div>
    <a class="dev-credit" href="https://bintelfuturetech.com/" target="_blank" rel="noopener">Developed by <b>BINTEL FUTURE TECH</b></a>
  </aside>

  <main class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" data-nav-open aria-label="মেনু খুলুন"><svg class="i" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
      <button class="search-trigger" data-palette aria-label="খুঁজুন বা কমান্ড দিন">
        {!! icon('search') !!}<span>পার্টনার, অর্ডার নম্বর বা পেজ খুঁজুন…</span><kbd>Ctrl K</kbd>
      </button>
      <div class="top-right">
        @can('orders.create')
          <a class="btn btn-dark btn-sm" href="{{ route('orders.create') }}">{!! icon('plus') !!}<span>নতুন অর্ডার</span></a>
        @elsecan('intake.create')
          <button class="btn btn-dark btn-sm" data-modal="{{ route('intakes.create') }}">{!! icon('inbox') !!}<span>অর্ডার রিসিভ</span></button>
        @endcan
        <button class="icon-btn" id="bellBtn" data-toggle-panel="#notif" aria-label="নোটিফিকেশন">{!! icon('bell') !!}@if(count($notifications))<span class="dot">{{ bn(count($notifications)) }}</span>@endif</button>
        <div class="notif" id="notif">
          <div class="notif-head"><b>নোটিফিকেশন</b><span class="pill">{{ bn(count($notifications)) }}টি</span></div>
          @forelse (array_slice($notifications, 0, 12) as $n)
            <a class="notif-item" href="{{ $n['url'] }}"><div class="ni stat"><div class="ic {{ $n['tone'] }}" style="margin:0">{!! icon($n['icon']) !!}</div></div><div style="min-width:0"><div class="t">{{ $n['title'] }}</div><div class="s">{{ $n['sub'] }}</div></div></a>
          @empty
            <x-empty title="সব কাজ শেষ" sub="এই মুহূর্তে কোনো জরুরি কাজ নেই।" icon="check" />
          @endforelse
        </div>
        <button class="who" id="whoBtn" data-toggle-panel="#userMenu" aria-label="অ্যাকাউন্ট মেনু" aria-haspopup="true">
          <div class="avatar">{{ initials($me->name) }}</div>
          <span class="who-name">{{ $me->name }} · {{ $roleName }}</span>
          <svg class="i" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <div class="notif" id="userMenu" role="menu">
          <div class="notif-head" style="gap:12px;justify-content:flex-start"><div class="avatar">{{ initials($me->name) }}</div><div style="min-width:0"><b>{{ $me->name }}</b><div class="sm"><span class="en">{{ $me->phone }}</span>@if($me->email) · <span class="en">{{ $me->email }}</span>@endif</div></div><span class="pill {{ $me->role->color ?? '' }}" style="margin-left:auto">{{ $roleName }}</span></div>
          <button class="notif-item" data-modal="{{ route('account.password') }}"><div class="ni stat"><div class="ic" style="margin:0">{!! icon('shield') !!}</div></div><div><div class="t">পাসওয়ার্ড পরিবর্তন</div><div class="s">নিজের লগইন পাসওয়ার্ড বদলান</div></div></button>
          <button class="notif-item" data-logout><div class="ni stat"><div class="ic r" style="margin:0">{!! icon('logout') !!}</div></div><div><div class="t">লগআউট</div><div class="s">এই ডিভাইস থেকে বের হন</div></div></button>
        </div>
      </div>
    </header>
    <div id="view" class="enter">
      @yield('content')
    </div>
  </main>
</div>

<div class="overlay" id="overlay"><div class="modal" id="modal" role="dialog" aria-modal="true"></div></div>
<div class="overlay" id="overlay2" style="z-index:120"><div class="modal" id="modal2" role="dialog" aria-modal="true"></div></div>
<div class="palette-overlay" id="palette">
  <div class="palette" role="dialog" aria-modal="true" aria-label="খুঁজুন">
    <div class="palette-in">{!! icon('search') !!}<input id="palIn" placeholder="নাম, মোবাইল, অর্ডার নম্বর বা কাজ লিখুন" autocomplete="off"><kbd>Esc</kbd></div>
    <div class="palette-list" id="palList"></div>
    <div class="palette-foot"><span><kbd>↑</kbd> <kbd>↓</kbd> বাছাই</span><span><kbd>Enter</kbd> খুলুন</span><span><kbd>Esc</kbd> বন্ধ</span></div>
  </div>
</div>
<div class="confirm-overlay" id="confirm"><div class="confirm" id="confirmBody" role="alertdialog" aria-modal="true"></div></div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<form id="logoutForm" method="POST" action="{{ route('logout') }}" class="hide">@csrf</form>

<script type="application/json" id="crm-data">{!! json_encode($crmData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>
<script src="{{ asset('js/app.js') }}?v={{ $v('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
