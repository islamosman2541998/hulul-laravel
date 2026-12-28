@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['services'].' · '.Front::pad($i + 1), 'heading' => $s->name, 'lead' => $s->intro, 'crumbs' => [['label' => $T['servicesH'], 'href' => 'services'], ['label' => $s->name]], 'hero' => $s->getFirstMedia('hero')])
<section class="sdetail sec">
  <div class="wrap split">
    <div class="split__aside"><span class="sdetail__ic">{{ Front::mascot($s) }}</span><h2 class="h2">{{ Front::fmt($T['svc']['included'], $s->name) }}</h2>@if ($s->cta)<a class="pill pill--gold" href="{{ Front::url('start-project') }}?service={{ $s->slug }}">{{ $s->cta }}</a>@endif</div>
    <ol class="sdetail__list">@foreach ((array) $s->items as $k => $it)<li><span>{{ Front::pad($k + 1) }}</span>{{ Front::txt($it) }}</li>@endforeach</ol>
  </div>
</section>
@if ($others->isNotEmpty())
<section class="svcs sec svcs--more">
  <div class="wrap">
    <div class="head head--row"><div><p class="eyebrow">{{ $T['svc']['otherAria'] }}</p></div><a class="tlink" href="{{ Front::url('services') }}">{{ $T['svc']['all'] }}</a></div>
    <ul class="svcs__grid">@foreach ($others as $o)<li class="svcs__card"><a href="{{ Front::url('services/'.$o->slug) }}"><span class="svcs__ic">{{ Front::mascot($o) }}</span><h3>{{ $o->name }}</h3><p>{{ Front::txt($o->short) }}</p><span class="more">{{ $V['readMore'] }}</span></a></li>@endforeach</ul>
  </div>
</section>
@endif
@if (filled($s->method))
@include('front.blocks.method', ['method' => $s->method])
@endif
@endsection
