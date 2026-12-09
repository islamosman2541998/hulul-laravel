@extends('front.layout')
@section('body')
@php
  $VW = $T['viewer'];
  $mode = $p->coverMode();
  $hero = $p->getFirstMedia('cover_poster') ?? $p->coverImage() ?? $p->getFirstMedia('cover_screenshot');
  $services = $p->services->map(fn ($s) => Content::service($s->slug))->filter();
@endphp
@include('front.blocks.page-hero', ['eyebrowText' => $T['workTypes'][$p->type] ?? '', 'heading' => $p->title, 'lead' => $p->summary, 'crumbs' => [['label' => $VW['crumbs'], 'href' => 'work'], ['label' => $p->title]], 'hero' => $hero])

<section class="wshow sec" aria-labelledby="wshow-h">
  <div class="wrap">
    <h2 class="sr-only" id="wshow-h">{{ $p->title }}</h2>
    <div class="wshow__head">
      <dl class="wshow__facts">
        @if ($p->client_name)<div><dt>{{ $VW['client'] }}</dt><dd>{{ $p->client_name }}</dd></div>@endif
        @if ($services->isNotEmpty())<div><dt>{{ $VW['services'] }}</dt><dd>@foreach ($services as $s)<a href="{{ Front::url('services/'.$s->slug) }}">{{ $s->name }}</a>@if (! $loop->last)<span aria-hidden="true">، </span>@endif @endforeach</dd></div>@endif
        @if ($p->year)<div><dt>{{ $VW['year'] }}</dt><dd>{{ $p->year }}</dd></div>@endif
      </dl>
      <div class="wshow__links">
        @if ($p->website_url)<a class="pill pill--gold" href="{{ $p->website_url }}" target="_blank" rel="noopener">{{ $VW['visit'] }} {{ Icon::get('arrowUp') }}</a>@endif
        @if ($p->app_store_url)<a class="pill pill--ghost" href="{{ $p->app_store_url }}" target="_blank" rel="noopener">{{ $VW['appStore'] }}</a>@endif
        @if ($p->play_store_url)<a class="pill pill--ghost" href="{{ $p->play_store_url }}" target="_blank" rel="noopener">{{ $VW['playStore'] }}</a>@endif
      </div>
    </div>

    {{-- every media item, one under the other, at its natural size --}}
    <div class="wshow__media">
      @foreach ($p->mediaItems() as $it)@include('front.blocks.work-media', ['it' => $it])@endforeach
      @if ($p->mediaItems()->isEmpty() && $mode === 'website' && ($shot = $p->getFirstMedia('cover_screenshot')))
        @include('front.blocks.work-media', ['it' => ['type' => 'website', 'data' => [], 'files' => ['file' => $shot]]])
      @elseif ($p->mediaItems()->isEmpty() && ($video = $p->getFirstMedia('cover_video')))
        <figure class="wmedia wmedia--video"><video src="{{ $video->getUrl() }}" @if ($poster = $p->getFirstMedia('cover_poster')) poster="{{ Front::mediaSet($poster, 1600)['src'] }}" @endif controls playsinline preload="metadata"></video></figure>
      @endif
    </div>

    @foreach ((array) $p->extra_blocks as $block)@include('front.blocks.work-extra', ['b' => $block])@endforeach
  </div>
</section>

@if ($related->isNotEmpty())
<section class="work sec wshow__related" aria-labelledby="related-h">
  <div class="wrap">
    <div class="head head--row"><div><p class="eyebrow">{{ $V['eyebrows']['work'] }}</p><h2 class="h2" id="related-h">{{ $VW['related'] }}</h2></div><a class="tlink" href="{{ Front::url('work') }}">{{ $V['viewAll'] }}</a></div>
    <ul class="wgrid">
      @foreach ($related as $i => $w)@include('front.blocks.work-card')@endforeach
    </ul>
  </div>
  <script type="application/json" data-work-data>{!! Content::viewerJson($related) !!}</script>
</section>
@pushOnce('scripts')<script src="{{ Front::asset('assets/js/work-viewer.js') }}" defer></script>@endPushOnce
@endif
@include('front.blocks.cta')
@endsection
