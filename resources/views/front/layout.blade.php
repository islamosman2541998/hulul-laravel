<!doctype html>
<html lang="{{ $T['lang'] }}" dir="{{ $T['dir'] }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<meta name="description" content="{{ $desc }}">
<meta name="theme-color" content="#0B0340">
@if (Front::$preview)<meta name="robots" content="noindex, nofollow">@endif
<meta property="og:title" content="{{ $title }}">
<meta property="og:description" content="{{ $desc }}">
<meta property="og:locale" content="{{ $T['locale'] }}">
<link rel="canonical" href="{{ Front::url(Front::$path) }}">
<link rel="alternate" hreflang="ar" href="{{ Front::url(Front::$path, 'ar') }}">
<link rel="alternate" hreflang="en" href="{{ Front::url(Front::$path, 'en') }}">
<link rel="alternate" hreflang="x-default" href="{{ Front::url(Front::$path, 'en') }}">
<link rel="alternate" type="application/rss+xml" title="{{ $V['blog']['feedTitle'] }}" href="{{ Front::url('feed') }}">
<link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}">
<link rel="preconnect" href="https://images.pexels.com">
<link rel="stylesheet" href="{{ Front::asset('assets/css/main.css') }}">
@stack('head')
</head>
<body class="{{ $cls ?? '' }}">
@if (Front::$preview)<div style="position:fixed;inset-inline:0;bottom:0;z-index:9999;background:#F2BF04;color:#0B0340;text-align:center;font:600 14px/1 sans-serif;padding:8px">{{ $lang === 'ar' ? 'معاينة: الصفحة دي مش ظاهرة للزوار بالشكل ده' : 'Preview: visitors do not see this page like this' }}</div>@endif
@include('front.partials.header')
<main id="main">
@yield('body')
</main>
@include('front.partials.footer')
<script src="{{ Front::asset('assets/js/main.js') }}" defer></script>
@stack('scripts')
</body>
</html>
