@php
  $W = $T['work'];
  $heading = $heading ?? true; $page = $page ?? false;
  $all = Content::projects();
  $items = $page ? $all : ($projects ?? Content::homeProjects());
  $used = $items->map(fn ($p) => $p->services->first()?->work_category ?? 'other')->unique();
  $cats = collect(__('front.workCats') ?: [])->only($used->all());
@endphp
@if ($items->isNotEmpty())
<section class="work sec" id="work" data-work data-step="{{ $page ? 9 : $items->count() }}">
  <div class="wrap">
    @if ($heading)<div class="head head--row"><div><p class="eyebrow">{{ $V['eyebrows']['work'] }}</p><h2 class="h2">{{ $W['h2'] }}</h2></div><a class="tlink" href="{{ Front::url('work') }}">{{ $V['viewAll'] }}</a></div>@endif
    <div class="filter" role="group" aria-label="{{ $W['filtersAria'] }}" data-filters>
      <button type="button" class="is-on" data-filter="all" aria-pressed="true">{{ $W['all'] }}</button>
      @foreach ($cats as $key => $label)<span aria-hidden="true">/</span><button type="button" data-filter="{{ $key }}" aria-pressed="false">{{ $label }}</button>@endforeach
    </div>
    <ul class="wgrid" data-grid>
      @foreach ($items as $i => $w)@include('front.blocks.work-card')@endforeach
    </ul>
    <p class="work__empty" hidden data-empty>{{ $W['empty'] }}</p>
    @if ($page)<div class="work__more"><button type="button" class="box-btn" data-more>{{ $V['loadMore'] }}</button></div>@endif
  </div>
  <script type="application/json" data-work-data>{!! Content::viewerJson($items) !!}</script>
</section>
@pushOnce('scripts')<script src="{{ Front::asset('assets/js/work-viewer.js') }}" defer></script>@endPushOnce
@endif
