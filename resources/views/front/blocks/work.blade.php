@php
  $W = $T['work'];
  $heading = $heading ?? true; $page = $page ?? false;
  $all = Content::projects();
  // home: "All" shows the featured works; a service filter shows every work of that service
  $featured = $page ? $all : Content::homeProjects();
  $items = $page ? $all : $featured->concat($all->whereNotIn('id', $featured->pluck('id')))->values();
  $featuredIds = $page ? null : $featured->pluck('id')->flip();
  $used = $all->flatMap(fn ($p) => $p->services->pluck('slug'))->unique();
  $filters = Content::services()->whereIn('slug', $used->all());
@endphp
@if ($featured->isNotEmpty())
<section class="work sec" id="work" data-work data-step="{{ $page ? 9 : $featured->count() }}" @unless ($page) data-work-home @endunless>
  <div class="wrap">
    @if ($heading)<div class="head head--row"><div><p class="eyebrow">{{ $V['eyebrows']['work'] }}</p><h2 class="h2">{{ $W['h2'] }}</h2></div><a class="tlink" href="{{ Front::url('work') }}">{{ $V['viewAll'] }}</a></div>@endif
    <div class="filter" role="group" aria-label="{{ $W['filtersAria'] }}" data-filters>
      <button type="button" class="is-on" data-filter="all" aria-pressed="true">{{ $W['all'] }}</button>
      @foreach ($filters as $filterService)<span aria-hidden="true">/</span><button type="button" data-filter="{{ $filterService->slug }}" aria-pressed="false">{{ $filterService->name }}</button>@endforeach
    </div>
    <ul class="wgrid" data-grid @unless ($page) data-wswipe aria-label="{{ $W['h2'] }}" @endunless>
      @foreach ($items as $i => $w)@include('front.blocks.work-card')@endforeach
    </ul>
    @unless ($page)
    {{-- phones: the cards become a swiper (drag or swipe, arrows, autoplay that stops on touch); main.js [data-wswipe] --}}
    <div class="wswipe__nav" data-wswipe-nav hidden>
      <span class="wswipe__count" aria-hidden="true" data-wswipe-count></span>
      <span class="wswipe__bar" aria-hidden="true"><i data-wswipe-bar></i></span>
      <div class="wswipe__arrows">
        <button type="button" class="wswipe__btn" data-wswipe-prev aria-label="{{ $lang === 'ar' ? 'العمل السابق' : 'Previous work' }}">{{ Icon::get('arrow', $rtl ? 'i i--flip' : null) }}</button>
        <button type="button" class="wswipe__btn" data-wswipe-next aria-label="{{ $lang === 'ar' ? 'العمل التالي' : 'Next work' }}">{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</button>
      </div>
    </div>
    @endunless
    <p class="work__empty" hidden data-empty>{{ Front::txt($W['empty']) }}</p>
    @if ($page)<div class="work__more"><button type="button" class="box-btn" data-more>{{ $V['loadMore'] }}</button></div>@endif
  </div>
  <script type="application/json" data-work-data>{!! Content::viewerJson($items) !!}</script>
</section>
@pushOnce('scripts')<script src="{{ Front::asset('assets/js/work-viewer.js') }}" defer></script>@endPushOnce
@endif
