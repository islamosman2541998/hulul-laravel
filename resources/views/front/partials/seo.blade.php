{{-- <head> SEO (spec 6.1): built by App\Support\Seo in the controllers; pages without one get the defaults. --}}
@php
  $seo ??= \App\Support\Seo::make($title ?? '', $desc ?? null, raw: true);
  $S = app(\App\Settings\SeoSettings::class);
  $ogLocales = ['ar' => 'ar_SA', 'en' => 'en_US'];
  $xDefault = $seo->alternates['en'] ?? (reset($seo->alternates) ?: null);
  $icons = \App\Support\Favicons::exists();
  $schema = array_merge([\App\Support\Schema::organization(), \App\Support\Schema::website()], $seo->schema);
@endphp
<title>{{ $seo->title }}</title>
<meta name="description" content="{{ $seo->description }}">
<meta name="robots" content="{{ $seo->noindex ? (Front::$preview ? 'noindex, nofollow' : 'noindex, follow') : 'index, follow, max-image-preview:large' }}">
@if ($seo->canonical)<link rel="canonical" href="{{ $seo->canonical }}">
@endif
@foreach ($seo->alternates as $l => $u)<link rel="alternate" hreflang="{{ $l }}" href="{{ $u }}">
@endforeach
@if ($xDefault)<link rel="alternate" hreflang="x-default" href="{{ $xDefault }}">
@endif
<meta property="og:type" content="{{ $seo->type }}">
<meta property="og:site_name" content="{{ \App\Support\Front::tr($S->site_name) }}">
<meta property="og:title" content="{{ $seo->ogTitle ?? $seo->title }}">
<meta property="og:description" content="{{ $seo->ogDescription ?? $seo->description }}">
<meta property="og:url" content="{{ $seo->canonical ?: url()->current() }}">
<meta property="og:locale" content="{{ $ogLocales[$lang] }}">
@foreach (array_keys($seo->alternates) as $l)@if ($l !== $lang)<meta property="og:locale:alternate" content="{{ $ogLocales[$l] }}">
@endif @endforeach
<meta property="og:image" content="{{ $seo->image['url'] }}">
@if ($seo->image['width'])<meta property="og:image:width" content="{{ $seo->image['width'] }}">
<meta property="og:image:height" content="{{ $seo->image['height'] }}">
@endif
<meta property="og:image:alt" content="{{ $seo->image['alt'] }}">
@if ($seo->published)<meta property="article:published_time" content="{{ $seo->published }}">
<meta property="article:modified_time" content="{{ $seo->modified }}">
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo->ogTitle ?? $seo->title }}">
<meta name="twitter:description" content="{{ $seo->ogDescription ?? $seo->description }}">
<meta name="twitter:image" content="{{ $seo->image['url'] }}">
@if ($S->google_verification)<meta name="google-site-verification" content="{{ $S->google_verification }}">
@endif
@if ($S->bing_verification)<meta name="msvalidate.01" content="{{ $S->bing_verification }}">
@endif
@if ($S->yandex_verification)<meta name="yandex-verification" content="{{ $S->yandex_verification }}">
@endif
<meta name="theme-color" content="{{ app(\App\Settings\BrandingSettings::class)->theme_color }}">
@if ($icons)
<link rel="icon" href="{{ \App\Support\Favicons::url('favicon.ico') }}" sizes="48x48">
<link rel="icon" type="image/png" sizes="32x32" href="{{ \App\Support\Favicons::url('icon-32.png') }}">
<link rel="icon" type="image/png" sizes="96x96" href="{{ \App\Support\Favicons::url('icon-96.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ \App\Support\Favicons::url('icon-192.png') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ \App\Support\Favicons::url('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ url('site.webmanifest') }}">
@else
<link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}">
@endif
<script type="application/ld+json">{!! \App\Support\Schema::json($schema) !!}</script>
