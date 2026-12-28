{{-- Ways to work together and how we work (home 2027 brief): one section, four model cards, then four numbered steps on one line. --}}
@php
  $E = $home->engage;
  $models = array_values(array_filter($E['models'] ?? [], fn ($c) => filled(Front::tr($c['title'] ?? ''))));
  $steps = array_values(array_filter($E['steps'] ?? [], fn ($c) => filled(Front::tr($c['title'] ?? ''))));
  $url = ($E['url'] ?? null) ?: Front::url('start-project');
@endphp
@if ($models || $steps)
<section class="engage sec" id="how-we-work" aria-labelledby="engage-h">
  <div class="wrap">
    <div class="head">
      @if (filled($eyebrow = Front::tr($E['eyebrow'] ?? '')))<p class="eyebrow">{{ $eyebrow }}</p>@endif
      <h2 class="h2" id="engage-h">{{ Front::tr($E['title'] ?? '') }}</h2>
    </div>
    @if ($models)
    @if (filled($modelsTitle = Front::tr($E['models_title'] ?? '')))<h3 class="engage__sub">{{ $modelsTitle }}</h3>@endif
    <ul class="engage__models" data-inview>
      @foreach ($models as $i => $c)
      <li class="engage__model" style="--i: {{ $i }}">
        <h4>{{ Front::tr($c['title']) }}</h4>
        @if (filled($text = Front::tr($c['text'] ?? '')))<p>{{ Front::txt($text) }}</p>@endif
      </li>
      @endforeach
    </ul>
    @endif
    @if ($steps)
    @if (filled($stepsTitle = Front::tr($E['steps_title'] ?? '')))<h3 class="engage__sub">{{ $stepsTitle }}</h3>@endif
    <ol class="engage__steps" data-inview>
      @foreach ($steps as $i => $c)
      <li class="engage__step" style="--i: {{ $i }}">
        <span class="engage__n" aria-hidden="true">{{ $i + 1 }}</span>
        <h4>{{ Front::tr($c['title']) }}</h4>
        @if (filled($text = Front::tr($c['text'] ?? '')))<p>{{ Front::txt($text) }}</p>@endif
      </li>
      @endforeach
    </ol>
    @endif
    @if (filled($button = Front::tr($E['button'] ?? '')))
    <div class="engage__cta"><a class="pill" href="{{ $url }}" data-track-consultation>{{ $button }}{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</a></div>
    @endif
  </div>
</section>
@endif
