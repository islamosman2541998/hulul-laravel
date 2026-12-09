@php
  $W = $T['work'];
  $limit = $limit ?? 6; $heading = $heading ?? true; $page = $page ?? false;
  $cats = collect($C['cats'])->filter(fn ($c) => collect($C['work'])->contains('cat', $c['key']));
  $items = $page ? $C['work'] : array_slice($C['work'], 0, $limit);
@endphp
<section class="work sec" id="work" data-work data-step="{{ $page ? 9 : $limit }}">
  <div class="wrap">
    @if ($heading)<div class="head head--row"><div><p class="eyebrow">{{ $V['eyebrows']['work'] }}</p><h2 class="h2">{{ $W['h2'] }}</h2></div><a class="tlink" href="{{ Front::url('work') }}">{{ $V['viewAll'] }}</a></div>@endif
    <div class="filter" role="group" aria-label="{{ $W['filtersAria'] }}" data-filters>
      <button type="button" class="is-on" data-filter="all" aria-pressed="true">{{ $W['all'] }}</button>
      @foreach ($cats as $c)<span aria-hidden="true">/</span><button type="button" data-filter="{{ $c['key'] }}" aria-pressed="false">{{ $c['label'] }}</button>@endforeach
    </div>
    <ul class="wgrid" data-grid>
      @foreach ($items as $i => $w)@include('front.blocks.work-card')@endforeach
    </ul>
    <p class="work__empty" hidden data-empty>{{ $W['empty'] }}</p>
    @if ($page)<div class="work__more"><button type="button" class="box-btn" data-more>{{ $V['loadMore'] }}</button></div>@endif
  </div>
</section>
