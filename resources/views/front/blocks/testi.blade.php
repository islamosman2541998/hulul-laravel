@php($S = $T['testi'])
@php($list = Content::testimonials())
{{-- testimonials without a quote in this language are not shown; no testimonials = no section (spec 3.2) --}}
@if ($list->isNotEmpty())
<section class="testi sec" aria-labelledby="testi-h">
  <div class="wrap" data-tslider data-interval="{{ max(1, (int) $home->testi_interval) }}">
    <div class="head head--row testi__head">
      <div><p class="eyebrow">{{ $V['eyebrows']['testi'] }}</p><h2 class="h2" id="testi-h">{{ $S['h2'] }}</h2></div>
      <div class="testi__side">
        <p>{{ Front::txt($S['p']) }}</p>
        <div class="tslider__arrows">
          <button type="button" class="tslider__btn" data-prev aria-label="{{ $S['prev'] }}">{{ Icon::get('arrow', $rtl ? 'i i--flip' : null) }}</button>
          <button type="button" class="tslider__btn" data-next aria-label="{{ $S['next'] }}">{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</button>
        </div>
      </div>
    </div>
    <div class="tslider" aria-roledescription="carousel" aria-label="{{ $S['aria'] }}">
      <ul class="tslider__track" data-track>
        @foreach ($list->take($home->testi_count) as $i => $t)<li class="tcard" aria-roledescription="slide" aria-label="{{ Front::fmt($S['of'], $i + 1, min($list->count(), $home->testi_count)) }}">
          <div class="tcard__top">
            <span class="tcard__logo{{ $t->keep_color ? ' is-color' : '' }}">@if ($logo = Front::partnerLogo($t->getFirstMedia('logo')))<img src="{{ $logo }}" {{ Front::imageDimensions($logo) }} alt="" loading="lazy" decoding="async" draggable="false">@endif</span>
            <span class="tcard__q">{{ Icon::get('quote') }}</span>
          </div>
          <p class="tcard__text">{{ Front::txt($t->quote) }}</p>
          <div class="tcard__who">
            <strong>{{ $t->client_name }}</strong>
            @if ($t->role)<span class="tcard__lbl">{{ $t->role }}</span>@endif
            @if ($tags = array_filter((array) $t->work_tags))
            @unless ($t->role)<span class="tcard__lbl">{{ preg_replace('/:$/', '', $S['delivered']) }}</span>@endunless
            <ul class="tcard__tags">@foreach ($tags as $w)<li>{{ $w }}</li>@endforeach</ul>
            @endif
          </div>
        </li>@endforeach
      </ul>
    </div>
  </div>
</section>
@endif
