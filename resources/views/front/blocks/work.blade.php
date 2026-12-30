@php
  $W = $T['work'];
  $heading = $heading ?? true; $page = $page ?? false;
  $all = Content::projects();
  // home: "All" shows the featured works; a service filter shows every work of that service
  $featured = $page ? $all : Content::homeProjects();
  // Keep small galleries instant. For larger collections fetch one service at a time.
  $deferFilters = ! $page && $all->count() > max(9, $featured->count());
  $items = $page ? $all : ($deferFilters ? $featured : $featured->concat($all->whereNotIn('id', $featured->pluck('id')))->values());
  $featuredIds = $page ? null : $featured->pluck('id')->flip();
  $used = $all->flatMap(fn ($p) => $p->services->pluck('slug'))->unique();
  $filters = Content::services()->whereIn('slug', $used->all());
  // work page: the cards and viewer data come from the cache (Content::workPageMarkup); the home page builds its few cards
  $cachedMarkup = $page && $featured->isNotEmpty() ? Content::workPageMarkup($items) : null;
@endphp
@if ($featured->isNotEmpty())
<section class="work sec" id="work" data-work data-step="{{ $page ? 9 : $featured->count() }}" @unless ($page) data-work-home @endunless>
  <div class="wrap">
    @if ($heading)<div class="head head--row"><div><p class="eyebrow">{{ $V['eyebrows']['work'] }}</p><h2 class="h2">{{ $W['h2'] }}</h2></div><a class="tlink" href="{{ Front::url('work') }}">{{ $V['viewAll'] }}</a></div>@endif
    <div class="filter" role="group" aria-label="{{ $W['filtersAria'] }}" data-filters>
      <button type="button" class="is-on" data-filter="all" aria-pressed="true">{{ $W['all'] }}</button>
      @foreach ($filters as $filterService)<span aria-hidden="true">/</span><button type="button" data-filter="{{ $filterService->slug }}"@if ($deferFilters) data-cards-url="{{ route($lang.'.home.work', $filterService->slug) }}"@endif aria-pressed="false">{{ $filterService->name }}</button>@endforeach
    </div>
    <ul class="wgrid" data-grid @unless ($page) data-wswipe aria-label="{{ $W['h2'] }}" @endunless>
      @if ($cachedMarkup){!! $cachedMarkup['cards'] !!}@else @foreach ($items as $i => $w)@include('front.blocks.work-card')@endforeach @endif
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
    @if ($deferFilters)<p class="work__empty" role="status" hidden data-filter-error>{{ $lang === 'ar' ? 'تعذر تحميل الأعمال. اختر الخدمة مرة أخرى لإعادة المحاولة.' : 'Unable to load projects. Select the service again to retry.' }}</p>@endif
    @if ($page)<div class="work__more"><button type="button" class="box-btn" data-more>{{ $V['loadMore'] }}</button></div>@endif
  </div>
  <script type="application/json" data-work-data>{!! $cachedMarkup['json'] ?? Content::viewerJson($items) !!}</script>
</section>
@pushOnce('scripts')<script src="{{ Front::optimizedAsset('assets/js/work-viewer.js', 'assets/js/work-viewer.min.js') }}" defer></script>@endPushOnce
@endif
