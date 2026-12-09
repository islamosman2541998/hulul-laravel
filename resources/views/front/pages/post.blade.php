@extends('front.layout')
@section('body')
@php
  $B = $V['blog'];
  $brand = $lang === 'ar' ? 'حلول' : 'Hulul';
  $ld = ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $p->title, 'description' => $p->excerpt, 'datePublished' => $p->published_at?->toDateString(), 'inLanguage' => $lang, 'image' => $p->getFirstMediaUrl('cover'), 'author' => ['@type' => 'Organization', 'name' => $brand], 'publisher' => ['@type' => 'Organization', 'name' => $brand]];
@endphp
<article class="post">
  <header class="phero post__hero">
    <div class="phero__bg">{{ Front::media($p->getFirstMedia('cover'), '', 1920, '', true) }}</div>
    <div class="wrap post__head">
      <nav class="crumbs" aria-label="{{ $T['crumbsAria'] }}"><ol>
        <li><a href="{{ Front::url() }}">{{ $T['home'] }}</a></li>
        <li><a href="{{ Front::url('blog') }}">{{ $B['eyebrow'] }}</a></li>
        <li aria-current="page">{{ $p->title }}</li>
      </ol></nav>
      @include('front.blocks.blog-meta', ['link' => true])
      <h1 class="phero__title post__title">{{ $p->title }}</h1>
      <p class="phero__lead">{{ $p->excerpt }}</p>
    </div>
  </header>
  <div class="sec post__sec">
    <div class="wrap post__grid">
      <div class="prose">
        {!! Front::safeHtml($p->body) !!}
        @if ($svc)
        <aside class="post__svc">
          <span class="post__svc-ic">{{ Front::mascot($svc) }}</span>
          <div><p class="post__svc-h">{{ $B['svcBox'] }}</p><a class="tlink" href="{{ Front::url('services/'.$svc->slug) }}">{{ Front::fmt($B['svcLink'], $svc->name) }}</a></div>
        </aside>
        @endif
      </div>
      <aside class="post__aside">
        @include('front.blocks.share')
        <a class="tlink" href="{{ Front::url('blog') }}">{{ $B['back'] }}</a>
      </aside>
    </div>
  </div>
  <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</article>
<section class="blog blog--related sec" aria-labelledby="related-h">
  <div class="wrap">
    <div class="head head--row"><h2 class="h2" id="related-h">{{ $B['related'] }}</h2><a class="tlink" href="{{ Front::url('blog') }}">{{ $B['back'] }}</a></div>
    <ul class="bgrid">@foreach ($related as $p)@include('front.blocks.blog-card')@endforeach</ul>
  </div>
</section>
@include('front.blocks.cta')
@endsection
