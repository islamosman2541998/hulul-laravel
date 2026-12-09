@php($S = $T['testi'])
<section class="testi sec" aria-labelledby="testi-h">
  <div class="wrap" data-tslider>
    <div class="head head--row testi__head">
      <div><p class="eyebrow">{{ $V['eyebrows']['testi'] }}</p><h2 class="h2" id="testi-h">{{ $S['h2'] }}</h2></div>
      <div class="testi__side">
        <p>{{ $S['p'] }}</p>
        <div class="tslider__arrows">
          <button type="button" class="tslider__btn" data-prev aria-label="{{ $S['prev'] }}">{{ Icon::get('arrow', $rtl ? 'i i--flip' : null) }}</button>
          <button type="button" class="tslider__btn" data-next aria-label="{{ $S['next'] }}">{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</button>
        </div>
      </div>
    </div>
    <div class="tslider" aria-roledescription="carousel" aria-label="{{ $S['aria'] }}">
      <ul class="tslider__track" data-track>
        @foreach ($C['testimonials'] as $i => $t)<li class="tcard" aria-roledescription="slide" aria-label="{{ Front::fmt($S['of'], $i + 1, count($C['testimonials'])) }}">
          <div class="tcard__top">
            <span class="tcard__logo{{ ! empty($t['color']) ? ' is-color' : '' }}"><img src="{{ asset('assets/img/partners/'.$t['logo']) }}" alt="" loading="lazy" decoding="async" draggable="false"></span>
            <span class="tcard__q">{{ Icon::get('quote') }}</span>
          </div>
          <p class="tcard__text{{ $t['quote'] ? '' : ' is-pending' }}">{{ $t['quote'] ?: Front::fmt($S['pending'], $t['name']) }}</p>
          <div class="tcard__who">
            <strong>{{ $t['name'] }}</strong>
            <span class="tcard__lbl">{{ preg_replace('/:$/', '', $S['delivered']) }}</span>
            <ul class="tcard__tags">@foreach (explode(' · ', $t['work']) as $w)<li>{{ $w }}</li>@endforeach</ul>
          </div>
        </li>@endforeach
      </ul>
    </div>
  </div>
</section>
