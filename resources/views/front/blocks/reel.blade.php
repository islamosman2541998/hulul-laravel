{{--
  Testimonials reel, in place of the services banner (about section, home + About page):
  cards from the dashboard's testimonials come in, stay, and give way to the next ones, like a
  ~10 second looping video. 3 cards at a time on laptops, 2 on tablets, 1 on phones. main.js: [data-reel].
--}}
@php($S = $T['testi'])
<div class="wrap we__wide">
  <div class="reel" data-reel aria-roledescription="carousel" aria-label="{{ $S['aria'] }}">
    <div class="reel__side">
      <span class="reel__mark">{{ Icon::get('quote') }}</span>
      <p class="reel__eyebrow">{{ $V['eyebrows']['testi'] }}</p>
      <p class="reel__title">{{ $S['h2'] }}</p>
      <span class="reel__bar" aria-hidden="true"><span data-reel-bar></span></span>
    </div>
    <ul class="reel__stage">
      @foreach ($reel as $t)
      <li class="reel__card">
        <div class="reel__top">
          @if ($logo = Front::partnerLogo($t->getFirstMedia('logo')))<span class="reel__logo{{ $t->keep_color ? ' is-color' : '' }}"><img src="{{ $logo }}" alt="" loading="lazy" decoding="async"></span>@endif
          <span class="reel__q">{{ Icon::get('quote') }}</span>
        </div>
        <p class="reel__text">{{ $t->quote }}</p>
        <p class="reel__who"><strong>{{ $t->client_name }}</strong>@if ($t->role)<span>{{ $t->role }}</span>@endif</p>
      </li>
      @endforeach
    </ul>
  </div>
</div>
