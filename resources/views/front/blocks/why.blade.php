{{-- the about page's "why" list; another page can pass its own as $whyPage (careers) --}}
@php($about = $whyPage ?? Content::page('about'))
<section class="why" aria-labelledby="why-h">
  <div class="wrap">
    <h2 class="why__h" id="why-h">{{ $about?->section('why_title') ?: $T['why']['h2'] }}</h2>
    <ul class="why__list">
      @foreach ((array) $about?->section('why', []) as $i => $w)<li><span class="why__ic">{{ Icon::why($i % 6) }}</span><h3>{{ $w['t'] ?? '' }}</h3><p>{{ $w['d'] ?? '' }}</p></li>@endforeach
    </ul>
  </div>
</section>
