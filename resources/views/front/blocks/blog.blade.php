@php
  $B = $V['blog']; $posts = Content::posts(); $first = $posts->first(); $rest = $posts->slice(1);
  $catIds = $posts->map(fn ($p) => Content::postService($p)?->id)->filter()->unique();
  $cats = Content::services()->whereIn('id', $catIds->all());
@endphp
<section class="blog sec" data-blog>
  <div class="wrap">
    <div class="filter" role="group" aria-label="{{ $B['filtersAria'] }}">
      <button type="button" class="is-on" data-bfilter="all" aria-pressed="true">{{ $B['all'] }}</button>
      @foreach ($cats as $c)<span aria-hidden="true">/</span><button type="button" data-bfilter="{{ $c->slug }}" aria-pressed="false">{{ $c->name }}</button>@endforeach
    </div>
    <article class="bfeat" data-cat="{{ Content::postService($first)?->slug }}">
      <a href="{{ Front::url('blog/'.$first->slug) }}">
        <span class="bfeat__media">{{ Front::media($first->getFirstMedia('cover'), '', 1600) }}<span class="bfeat__tag">{{ $B['featured'] }}</span></span>
        <span class="bfeat__body">
          @include('front.blocks.blog-meta', ['p' => $first, 'link' => false])
          <h2>{{ $first->title }}</h2>
          <p>{{ $first->excerpt }}</p>
          <span class="more">{{ $B['read'] }}</span>
        </span>
      </a>
    </article>
    <ul class="bgrid">@foreach ($rest as $p)@include('front.blocks.blog-card')@endforeach</ul>
    <p class="work__empty" hidden data-bempty>{{ $B['empty'] }}</p>
  </div>
</section>
