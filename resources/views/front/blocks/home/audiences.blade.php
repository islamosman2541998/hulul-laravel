{{-- "Who we serve" (home 2027 brief): four cards of the same size, the English word small above each title as in the profile. --}}
@php
  $A = $home->audiences;
  $items = array_values(array_filter($A['items'] ?? [], fn ($c) => filled(Front::tr($c['title'] ?? ''))));
@endphp
@if ($items)
<section class="aud sec" id="who-we-serve" aria-labelledby="aud-h">
  <div class="wrap">
    <div class="head">
      @if (filled($eyebrow = Front::tr($A['eyebrow'] ?? '')))<p class="eyebrow">{{ $eyebrow }}</p>@endif
      <h2 class="h2" id="aud-h">{{ Front::tr($A['title'] ?? '') }}</h2>
    </div>
    <ul class="aud__grid" data-inview>
      @foreach ($items as $i => $c)
      <li class="aud__card" style="--i: {{ $i }}">
        @if (filled($c['tag'] ?? null))<span class="aud__tag" lang="en" dir="ltr">{{ $c['tag'] }}</span>@endif
        <h3>{{ Front::tr($c['title']) }}</h3>
        @if (filled($text = Front::tr($c['text'] ?? '')))<p>{{ Front::txt($text) }}</p>@endif
      </li>
      @endforeach
    </ul>
    @if (filled($note = Front::tr($A['note'] ?? '')))<p class="aud__note">{{ Front::txt($note) }}</p>@endif
  </div>
</section>
@endif
