@php
  // $posts: the articles to list (default: all); $filter: show the category filter (default: on the blog page)
  $B = $V['blog']; $posts ??= Content::posts(); $first = $posts->first(); $rest = $posts->slice(1);
  $filter ??= true;
  $cats = $filter ? Content::categories() : collect();
@endphp
<section class="blog sec" data-blog>
  <div class="wrap">
    @if ($cats->count() > 1)
    <div class="filter" role="group" aria-label="{{ $B['filtersAria'] }}">
      <button type="button" class="is-on" data-bfilter="all" aria-pressed="true">{{ $B['all'] }}</button>
      @foreach ($cats as $c)<span aria-hidden="true">/</span><button type="button" data-bfilter="{{ $c->slug }}" aria-pressed="false">{{ $c->name }}</button>@endforeach
    </div>
    @endif
    @if ($first)
    <article class="bfeat" data-cat="{{ Content::postCategory($first)?->slug }}">
      <a href="{{ Front::url('blog/'.$first->slug) }}">
        @php($cover = $first->coverFor())
        <span class="bfeat__media" @if ($ratio = Front::mediaRatio($cover)) style="--ratio: {{ $ratio }}" @endif>{{ Front::media($cover, '', 1600) }}<span class="bfeat__tag">{{ $B['featured'] }}</span></span>
        <span class="bfeat__body">
          @include('front.blocks.blog-meta', ['p' => $first, 'link' => false])
          <h2>{{ $first->title }}</h2>
          <p>{{ Front::txt($first->excerpt) }}</p>
          <span class="more">{{ $B['read'] }}</span>
        </span>
      </a>
    </article>
    @endif
    <ul class="bgrid">@foreach ($rest as $p)@include('front.blocks.blog-card')@endforeach</ul>
    <p class="work__empty" @if ($posts->isNotEmpty()) hidden @endif data-bempty>{{ $B['empty'] }}</p>
  </div>
</section>
