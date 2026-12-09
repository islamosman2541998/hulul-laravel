@php
  $B = $V['blog']; $first = $C['posts'][0]; $rest = array_slice($C['posts'], 1);
  $cats = collect($C['services'])->filter(fn ($v) => collect($C['posts'])->contains('svc', $v['slug']));
@endphp
<section class="blog sec" data-blog>
  <div class="wrap">
    <div class="filter" role="group" aria-label="{{ $B['filtersAria'] }}">
      <button type="button" class="is-on" data-bfilter="all" aria-pressed="true">{{ $B['all'] }}</button>
      @foreach ($cats as $c)<span aria-hidden="true">/</span><button type="button" data-bfilter="{{ $c['slug'] }}" aria-pressed="false">{{ $c['name'] }}</button>@endforeach
    </div>
    <article class="bfeat" data-cat="{{ $first['svc'] }}">
      <a href="{{ Front::url('blog/'.$first['slug']) }}">
        <span class="bfeat__media">{{ Front::img($first['img'], '', 1400) }}<span class="bfeat__tag">{{ $B['featured'] }}</span></span>
        <span class="bfeat__body">
          @include('front.blocks.blog-meta', ['p' => $first, 'link' => false])
          <h2>{{ $first['title'] }}</h2>
          <p>{{ $first['excerpt'] }}</p>
          <span class="more">{{ $B['read'] }}</span>
        </span>
      </a>
    </article>
    <ul class="bgrid">@foreach ($rest as $p)@include('front.blocks.blog-card')@endforeach</ul>
    <p class="work__empty" hidden data-bempty>{{ $B['empty'] }}</p>
  </div>
</section>
