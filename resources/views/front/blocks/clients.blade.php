@php($partners = Front::data()['partners'])
<section class="clients sec" aria-labelledby="clients-h">
  <div class="wrap">
    <div class="head head--center"><p class="eyebrow">{{ $V['eyebrows']['clients'] }}</p><h2 class="h2" id="clients-h">{{ $T['clients']['h2'] }}</h2><p>{{ $T['clients']['p'] }}</p></div>
  </div>
  <div class="marquees">
    {{-- a row = the logos twice (wide enough for large screens), then the same set again for the seamless loop --}}
    @foreach ([$partners, array_reverse($partners)] as $r => $row)
    <div class="marquee{{ $r ? ' marquee--rev' : '' }}">
      <div class="marquee__track">
        @foreach ([$r > 0, true] as $u => $hideAll)
        <ul class="logos"@if ($u === 1 || $r) aria-hidden="true"@endif>@foreach (array_merge($row, $row) as $k => $p)@php($hidden = $hideAll || $k >= count($row))<li{!! ! empty($p['color']) ? ' class="is-color"' : '' !!}@if ($hidden) aria-hidden="true"@endif>@if (! empty($p['href']))<a href="{{ $p['href'] }}" target="_blank" rel="noopener"@if ($hidden) tabindex="-1"@endif>@endif<img src="{{ asset('assets/img/partners/'.$p['file']) }}" alt="{{ $hidden ? '' : $p['name'] }}" loading="lazy" decoding="async">@if (! empty($p['href']))</a>@endif</li>@endforeach</ul>
        @endforeach
      </div>
    </div>
    @endforeach
  </div>
</section>
