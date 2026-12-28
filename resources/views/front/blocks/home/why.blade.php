{{-- "Why Hulul" (home 2027 brief): six cards with an icon, 3 by 2 on laptops; the same block shows on the about page. --}}
@php
  $W = $home->why;
  $items = array_values(array_filter($W['items'] ?? [], fn ($c) => filled(Front::tr($c['title'] ?? ''))));
@endphp
@if ($items)
<section class="why sec" id="why-hulul" aria-labelledby="why-h">
  <div class="wrap">
    <div class="head">
      @if (filled($eyebrow = Front::tr($W['eyebrow'] ?? '')))<p class="eyebrow">{{ $eyebrow }}</p>@endif
      <h2 class="h2" id="why-h">{{ Front::tr($W['title'] ?? '') }}</h2>
    </div>
    <ul class="why__grid" data-inview>
      @foreach ($items as $i => $c)
      <li class="why__card" style="--i: {{ $i }}">
        @php($svg = (string) Icon::get((string) ($c['icon'] ?? '')))
        <span class="why__ic">{!! $svg !== '' ? $svg : Icon::get('check') !!}</span>
        <h3>{{ Front::tr($c['title']) }}</h3>
        @if (filled($text = Front::tr($c['text'] ?? '')))<p>{{ Front::txt($text) }}</p>@endif
      </li>
      @endforeach
    </ul>
  </div>
</section>
@endif
