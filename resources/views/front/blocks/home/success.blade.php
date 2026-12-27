{{-- Client success stories (home 2027 brief): four cards, the number first and largest, then the title and the sector.
     The button goes to the link set in the dashboard, else the success stories page (while it is shown), else the case study file, else the work page. --}}
@php
  $S = $home->success;
  $items = array_values(array_filter($S['items'] ?? [], fn ($c) => filled(Front::tr($c['title'] ?? ''))));
  $storiesPage = \App\Support\Content::page('success-stories');
  $url = ($S['url'] ?? null) ?: ($storiesPage?->isPublic() ? Front::url('success-stories') : null) ?: ($site['case_study'] ?? null) ?: Front::url('work');
  $external = str_starts_with($url, 'http') && ! str_starts_with($url, url('/'));
@endphp
@if ($items)
<section class="success sec" id="success-stories" aria-labelledby="success-h">
  <div class="wrap">
    <div class="head head--row">
      <div>
        @if (filled($eyebrow = Front::tr($S['eyebrow'] ?? '')))<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h2 class="h2" id="success-h">{{ Front::tr($S['title'] ?? '') }}</h2>
      </div>
      @if (filled($text = Front::tr($S['text'] ?? '')))<p>{{ $text }}</p>@endif
    </div>
    <ul class="success__grid" data-inview>
      @foreach ($items as $i => $c)
      <li class="success__card" style="--i: {{ $i }}">
        <p class="success__stat"><span class="success__num" dir="ltr">{{ $c['stat'] ?? '' }}</span> <span class="success__lbl">{{ Front::tr($c['stat_label'] ?? '') }}</span></p>
        <h3>{{ Front::tr($c['title']) }}</h3>
        <p class="success__meta">@foreach (array_filter([Front::tr($c['sector'] ?? ''), Front::tr($c['period'] ?? '')], 'filled') as $m)<span>{{ $m }}</span>@endforeach</p>
      </li>
      @endforeach
    </ul>
    @if (filled($button = Front::tr($S['button'] ?? '')))
    <div class="success__more"><a class="pill pill--ghost" href="{{ $url }}" @if ($external || $url === ($site['case_study'] ?? null)) target="_blank" rel="noopener" @endif>{{ $button }}{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</a></div>
    @endif
  </div>
</section>
@endif
