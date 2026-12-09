<footer class="ftr">
  <div class="wrap ftr__grid">
    <div class="ftr__brand">
      <img src="{{ asset('assets/img/logo-white.png') }}" alt="{{ $T['logoAlt'] }}" width="150" height="50" loading="lazy">
      <p>{{ $T['footerTag'] }}</p>
      <ul class="social">@include('front.partials.socials')</ul>
    </div>
    <div>
      <h2 class="ftr__h">{{ $V['nav'] }}</h2>
      <ul class="ftr__links">@foreach ($C['nav'] as $n)<li><a href="{{ Front::url($n['path']) }}">{{ $n['label'] }}</a></li>@endforeach</ul>
    </div>
    <div>
      <h2 class="ftr__h">{{ $T['servicesH'] }}</h2>
      <ul class="ftr__links ftr__links--2">@foreach (Content::services() as $s)<li><a href="{{ Front::url('services/'.$s->slug) }}">{{ $s->name }}</a></li>@endforeach</ul>
    </div>
    <div>
      <h2 class="ftr__h">{{ $V['contactCol'] }}</h2>
      @foreach ($site['branches'] as $b)<div class="ftr__branch"><strong>{{ $b['name'][$lang] }}</strong><span>{{ $b['address'][$lang] }}</span>@foreach ($b['phones'] as $p)<a href="{{ $p['href'] }}" dir="ltr">{{ $p['label'] }}</a>@endforeach<a href="mailto:{{ $b['email'] }}">{{ $b['email'] }}</a></div>@endforeach
    </div>
  </div>
  <div class="wrap ftr__bottom">
    <p>{!! Front::fmt($T['rights'], date('Y')) !!}</p>
    <ul><li><a href="{{ Front::url('privacy') }}">{{ $T['privacy'] }}</a></li><li><a href="{{ Front::url('terms') }}">{{ $T['terms'] }}</a></li><li>@include('front.partials.lang-switch')</li></ul>
  </div>
</footer>
<dialog class="lb" data-lightbox aria-label="{{ $T['lightbox'] }}">
  <button class="lb__close" type="button" data-lightbox-close><span class="sr-only">{{ $T['close'] }}</span>{{ Icon::get('close') }}</button>
  <div class="lb__stage" data-lightbox-stage></div>
  <p class="lb__title" data-lightbox-title></p>
</dialog>
@if ($mascots->whatsapp && count($site['branches']))
<div class="wa" data-wa>
  <div class="wa__menu" id="wa-menu" hidden>
    <p>{{ $T['waChoose'] }}</p>
    @foreach ($site['branches'] as $b)<a href="{{ $b['whatsapp'] }}" target="_blank" rel="noopener">{{ $b['name'][$lang] }}</a>@endforeach
  </div>
  <div class="wa__row">
    <button class="wa__btn" type="button" aria-expanded="false" aria-controls="wa-menu" aria-label="{{ $T['waAria'] }}" data-wa-toggle><img class="wa__mascot" src="{{ asset('assets/img/mascots/whatsapp.webp') }}" alt="" width="251" height="300" decoding="async" draggable="false"></button>
  </div>
</div>
@endif
@if ($mascots->back_to_top)
<button type="button" class="totop" aria-label="{{ $lang === 'ar' ? 'العودة إلى أعلى الصفحة' : 'Back to top' }}" data-totop>
  <svg class="totop__ring" viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24" pathLength="100" data-totop-ring/></svg>
  {{ Icon::get('arrow', 'i totop__ic') }}
</button>
@endif
@if ($mascots->walker)
<div class="walker" aria-hidden="true" data-walker data-pose="wave">
  <div class="walker__body" data-walker-body><span class="walker__shadow"></span><span class="walker__fig">@foreach (['stand' => 146, 'walk' => 152, 'wave' => 183, 'jump' => 187] as $pose => $w)<img src="{{ asset('assets/img/mascots/walker-'.$pose.'.webp') }}" alt="" width="{{ $w }}" height="260" decoding="async" draggable="false" data-pose="{{ $pose }}">@endforeach</span></div>
</div>
@endif
<div class="cursor" aria-hidden="true" data-cursor></div>
