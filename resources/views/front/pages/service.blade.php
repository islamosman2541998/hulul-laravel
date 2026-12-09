@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['services'].' · '.Front::pad($i + 1), 'heading' => $s['name'], 'lead' => $s['intro'], 'crumbs' => [['label' => $T['servicesH'], 'href' => 'services'], ['label' => $s['name']]], 'imgId' => $s['img']])
<section class="sdetail sec">
  <div class="wrap split">
    <div class="split__aside"><span class="sdetail__ic">{{ Front::mascot($s['slug']) }}</span><h2 class="h2">{{ Front::fmt($T['svc']['included'], $s['name']) }}</h2><a class="pill pill--gold" href="{{ Front::url('start-project') }}?service={{ $s['slug'] }}">{{ $s['cta'] }}</a></div>
    <ol class="sdetail__list">@foreach ($s['items'] as $k => $it)<li><span>{{ Front::pad($k + 1) }}</span>{{ $it }}</li>@endforeach</ol>
  </div>
</section>
<section class="svcs sec svcs--more">
  <div class="wrap">
    <div class="head head--row"><div><p class="eyebrow">{{ $T['svc']['otherAria'] }}</p></div><a class="tlink" href="{{ Front::url('services') }}">{{ $T['svc']['all'] }}</a></div>
    <ul class="svcs__grid">@foreach ($others as $o)<li class="svcs__card"><a href="{{ Front::url('services/'.$o['slug']) }}"><span class="svcs__ic">{{ Front::mascot($o['slug']) }}</span><h3>{{ $o['name'] }}</h3><p>{{ $o['short'] }}</p><span class="more">{{ $V['readMore'] }}</span></a></li>@endforeach</ul>
  </div>
</section>
@include('front.blocks.method')
@endsection
