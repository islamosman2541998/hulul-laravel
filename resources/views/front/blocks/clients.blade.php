@php
  $all = Content::partners();
  $rows = [$all->whereIn('marquee_row', ['both', '1'])->values()->all()];
  if ($home->clients_second_row) {
      $rows[] = array_reverse($all->whereIn('marquee_row', ['both', '2'])->values()->all());
  }
  $rows = array_values(array_filter($rows));
@endphp
@if ($rows)
@if ($heading ?? true)
<section class="clients sec" aria-labelledby="clients-h">
  <div class="wrap">
    <div class="head head--center"><p class="eyebrow">{{ $V['eyebrows']['clients'] }}</p><h2 class="h2" id="clients-h">{{ $T['clients']['h2'] }}</h2><p>{{ $T['clients']['p'] }}</p></div>
  </div>
@else
{{-- home: the logo rows alone --}}
<section class="clients clients--bare" aria-label="{{ $T['clients']['h2'] }}">
@endif
  <div class="marquees" style="--speed: {{ max(5, (int) $home->clients_speed) }}s">
    {{-- a row = the logos twice (wide enough for large screens), then the same set again for the seamless loop --}}
    @foreach ($rows as $r => $row)
    <div class="marquee{{ $r ? ' marquee--rev' : '' }}">
      <div class="marquee__track">
        @foreach ([$r > 0, true] as $u => $hideAll)
        <ul class="logos"@if ($u === 1 || $r) aria-hidden="true"@endif>@foreach (array_merge($row, $row) as $k => $p)@php($hidden = $hideAll || $k >= count($row))<li{!! $p->keep_color ? ' class="is-color"' : '' !!}@if ($hidden) aria-hidden="true"@endif>@if ($p->url)<a href="{{ $p->url }}" target="_blank" rel="noopener"@if ($hidden) tabindex="-1"@endif>@endif@if ($logo = Front::partnerLogo($p->getFirstMedia('logo')))<img src="{{ $logo }}" alt="{{ $hidden ? '' : $p->name }}" loading="lazy" decoding="async">@endif@if ($p->url)</a>@endif</li>@endforeach</ul>
        @endforeach
      </div>
    </div>
    @endforeach
  </div>
</section>
@endif
