<a class="skip" href="#main">{{ $T['skip'] }}</a>
<header class="hdr" data-header>
  <div class="wrap hdr__in">
    <a class="hdr__logo" href="{{ Front::url() }}" aria-label="{{ $T['homeAria'] }}"><img src="{{ asset('assets/img/brand/logo-white.svg') }}" alt="{{ $T['logoAlt'] }}" width="140" height="47"></a>
    <div class="hdr__end">
      @include('front.partials.lang-switch')
      <button class="hdr__menu" type="button" aria-label="{{ $V['menu'] }}" aria-expanded="false" aria-controls="menu" data-menu-open>{{ Icon::get('menu') }}<span>{{ $V['menu'] }}</span></button>
    </div>
  </div>
</header>
<div class="menu" id="menu" aria-hidden="true" inert data-menu>
  <span class="menu__word" aria-hidden="true">{{ $V['menuWord'] }}</span>
  <div class="wrap menu__top">
    <img src="{{ asset('assets/img/brand/logo-white.svg') }}" alt="{{ $T['logoAlt'] }}" width="120" height="40">
    <button class="menu__close" type="button" aria-label="{{ $V['close'] }}" data-menu-close>{{ Icon::get('close') }}<span>{{ $V['close'] }}</span></button>
  </div>
  <div class="wrap menu__body">
    <ol class="menu__nav">
      @foreach ($C['nav'] as $i => $n)<li style="--i:{{ $i }}"><a href="{{ Front::url($n['path']) }}"@if ($n['key'] === $active) aria-current="page"@endif><small dir="ltr">{{ Front::pad($i + 1) }}.</small>{{ $n['label'] }}</a></li>@endforeach
    </ol>
    <div class="menu__side" style="--i:{{ count($C['nav']) }}">
      <a class="pill" href="{{ Front::url('start-project') }}">{{ $T['startProject'] }}</a>
      @include('front.partials.lang-switch')
      <ul class="menu__contact">
        @foreach ($site['branches'] as $b)<li><strong>{{ $b['name'][$lang] }}</strong><a href="{{ $b['phones'][0]['href'] }}" dir="ltr">{{ $b['phones'][0]['label'] }}</a><a href="mailto:{{ $b['email'] }}">{{ $b['email'] }}</a></li>@endforeach
      </ul>
      <ul class="social">@include('front.partials.socials')</ul>
    </div>
  </div>
</div>
<aside class="rail" aria-label="{{ $T['socialAria'] }}">
  <ul>@include('front.partials.socials')</ul>
  <span class="rail__line" aria-hidden="true"></span>
  <span class="rail__txt">{{ $V['follow'] }}</span>
</aside>
