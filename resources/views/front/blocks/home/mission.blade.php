{{-- "Our mission" (home 2027 brief): the three words large side by side, a short paragraph under them. Dashboard: Home page > New sections. --}}
@php
  $M = $home->mission;
  $words = array_values(array_filter(array_map(fn ($w) => Front::tr($w), $M['words'] ?? []), 'filled'));
@endphp
@if ($words)
<section class="mission sec" id="mission" aria-labelledby="mission-h">
  <div class="wrap mission__in">
    @if (filled($eyebrow = Front::tr($M['eyebrow'] ?? '')))<p class="eyebrow">{{ $eyebrow }}</p>@endif
    <h2 class="mission__words" id="mission-h" data-inview>@foreach ($words as $i => $w)<span class="mission__w mission__w--{{ $i % 3 }}" style="--i: {{ $i }}">{{ $w }}</span>@if (! $loop->last)<span class="sr-only"> · </span>@endif @endforeach</h2>
    @if (filled($text = Front::tr($M['text'] ?? '')))<p class="mission__text">{!! nl2br(e($text)) !!}</p>@endif
    @if (filled($tagline = Front::tr($M['tagline'] ?? '')))<p class="mission__tag">{{ Front::txt($tagline) }}</p>@endif
  </div>
</section>
@endif
