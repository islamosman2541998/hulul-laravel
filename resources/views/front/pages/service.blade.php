@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['services'].' · '.Front::pad($i + 1), 'heading' => $s->name, 'lead' => $s->intro, 'crumbs' => [['label' => $T['servicesH'], 'href' => 'services'], ['label' => $s->name]], 'hero' => $s->getFirstMedia('hero')])
<section class="sdetail sec">
  <div class="wrap split">
    <div class="split__aside"><span class="sdetail__ic">{{ Front::mascot($s) }}</span><h2 class="h2">{{ Front::fmt($T['svc']['included'], $s->name) }}</h2>@if ($s->cta)<a class="pill pill--gold" href="{{ Front::url('start-project') }}?service={{ $s->slug }}">{{ $s->cta }}</a>@endif</div>
    <ol class="sdetail__list">@foreach ((array) $s->items as $k => $it)<li><span>{{ Front::pad($k + 1) }}</span>{{ Front::txt($it) }}</li>@endforeach</ol>
  </div>
</section>
{{-- the long text of the service (dashboard: Services > About the service); it brings its own headings --}}
@if (filled($s->body))
<section class="sec sbody">
  <div class="wrap"><div class="prose">{{ Front::safeHtml($s->body) }}</div></div>
</section>
@endif
@if ($works->isNotEmpty())
<section class="work sec" aria-labelledby="swork-h">
  <div class="wrap">
    <div class="head head--row"><div><p class="eyebrow">{{ $V['eyebrows']['work'] }}</p><h2 class="h2" id="swork-h">{{ Front::fmt($T['svc']['work'], $s->name) }}</h2></div><a class="tlink" href="{{ Front::url('work') }}">{{ $V['viewAll'] }}</a></div>
    <ul class="wgrid">
      @foreach ($works as $i => $w)@include('front.blocks.work-card')@endforeach
    </ul>
  </div>
  <script type="application/json" data-work-data>{!! Content::viewerJson($works) !!}</script>
</section>
@pushOnce('scripts')<script src="{{ Front::asset('assets/js/work-viewer.js') }}" defer></script>@endPushOnce
@endif
@if (filled($s->method))
@include('front.blocks.method', ['method' => $s->method])
@endif
@if ($faqs->isNotEmpty())
@php($faqLd = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($it) => ['@type' => 'Question', 'name' => $it->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $it->answer]])->all()])
<section class="faq sec" id="faq" aria-labelledby="faq-h">
  <div class="wrap split">
    <div class="split__aside"><p class="eyebrow">{{ $V['faq']['eyebrow'] }}</p><h2 class="h2" id="faq-h">{{ Front::fmt($T['svc']['faq'], $s->name) }}</h2><a class="pill pill--ghost" href="{{ Front::url('contact') }}">{{ $V['faq']['cta'] }}</a></div>
    @include('front.blocks.accordion', ['items' => $faqs->map(fn ($it, $k) => ['id' => 'sfaq'.$k, 't' => $it->question, 'd' => $it->answer])->all()])
  </div>
  <script type="application/ld+json">{!! json_encode($faqLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</section>
@endif
@if ($others->isNotEmpty())
<section class="svcs sec svcs--more">
  <div class="wrap">
    <div class="head head--row"><div><p class="eyebrow">{{ $T['svc']['otherAria'] }}</p></div><a class="tlink" href="{{ Front::url('services') }}">{{ $T['svc']['all'] }}</a></div>
    <ul class="svcs__grid">@foreach ($others as $o)<li class="svcs__card"><a href="{{ Front::url('services/'.$o->slug) }}"><span class="svcs__ic">{{ Front::mascot($o) }}</span><h3>{{ $o->name }}</h3><p>{{ Front::txt($o->short) }}</p><span class="more">{{ $V['readMore'] }}</span></a></li>@endforeach</ul>
  </div>
</section>
@endif
@endsection
