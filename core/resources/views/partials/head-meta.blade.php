{{-- Favicon, app icons and link-preview (Open Graph / Twitter) meta, shared by every layout. --}}
@php
    $metaTitle = trim($title ?? '') !== '' ? $title.' · English Moja পার্টনার CRM' : 'English Moja পার্টনার CRM';
    $metaDesc = 'English Moja পার্টনার CRM — শিক্ষক, লাইব্রেরি, অর্ডার, সৌজন্য কপি আর বইয়ের স্টক এক জায়গায়।';
    $ogImage = asset('images/og-image.png');
@endphp
<meta name="description" content="{{ $metaDesc }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
<link rel="icon" type="image/png" sizes="64x64" href="{{ asset('images/favicon.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="English Moja">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDesc }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:width" content="700">
<meta property="og:image:height" content="350">
<meta property="og:image:alt" content="English Moja">
<meta property="og:locale" content="bn_BD">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDesc }}">
<meta name="twitter:image" content="{{ $ogImage }}">
