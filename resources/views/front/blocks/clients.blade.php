@php
  $all = Content::partners();
  // the dashboard picks the moving strip (rows below) or a fixed grid of the first N logos
  $grid = $home->clients_layout === 'grid';
  $gridItems = $grid ? $all->take(max(1, (int) $home->clients_grid_count))->values() : collect();
  $rows = [$all->whereIn('marquee_row', ['both', '1'])->values()->all()];
  if ($home->clients_second_row) {
      // the same logos as the first row run backwards; a row of its own keeps its order
      $second = $all->whereIn('marquee_row', ['both', '2'])->values()->all();
      $rows[] = $all->contains('marquee_row', '2') ? $second : array_reverse($second);
  }
  // the speed setting is seconds per 10 logos, so the strip moves at the same pace however many there are
  $pace = max(1, (int) $home->clients_speed) / 10;
  $rows = $grid ? array_filter([$gridItems->all()]) : array_values(array_filter($rows));
@endphp
@if ($rows)
@if ($heading ?? true)
<section class="clients sec" aria-labelledby="clients-h">
  <div class="wrap">
    <div class="head head--center"><p class="eyebrow">{{ $V['eyebrows']['clients'] }}</p><h2 class="h2" id="clients-h">{{ $T['clients']['h2'] }}</h2>@if ($withText ?? true)<p>{{ Front::txt($T['clients']['p']) }}</p>@endif</div>
  </div>
@else
{{-- home: the logo rows alone --}}
<section class="clients clients--bare" aria-label="{{ $T['clients']['h2'] }}">
@endif
  @if ($grid)
  <div class="wrap">
    <ul class="lgrid" data-lgrid>@foreach ($gridItems as $i => $p)<li{!! $p->keep_color ? ' class="is-color"' : '' !!} style="--i: {{ $i }}">@if ($p->url)<a href="{{ $p->url }}" target="_blank" rel="noopener">@endif@if ($logo = Front::partnerLogo($p->getFirstMedia('logo')))<img src="{{ $logo }}" {{ Front::imageDimensions($logo) }} alt="{{ $p->name }}" loading="lazy" decoding="async">@endif@if ($p->url)</a>@endif</li>@endforeach</ul>
  </div>
  @else
  <div class="marquees">
    {{-- a row = the logos twice (wide enough for large screens), then the same set again for the seamless loop --}}
    @foreach ($rows as $r => $row)
    <div class="marquee{{ $r ? ' marquee--rev' : '' }}" style="--speed: {{ round(max(5, $pace * count($row)), 1) }}s">
      <div class="marquee__track">
        @foreach ([$r > 0, true] as $u => $hideAll)
        <ul class="logos"@if ($u === 1 || $r) aria-hidden="true"@endif>@foreach (array_merge($row, $row) as $k => $p)@php($hidden = $hideAll || $k >= count($row))<li{!! $p->keep_color ? ' class="is-color"' : '' !!}@if ($hidden) aria-hidden="true"@endif>@if ($p->url)<a href="{{ $p->url }}" target="_blank" rel="noopener"@if ($hidden) tabindex="-1"@endif>@endif@if ($logo = Front::partnerLogo($p->getFirstMedia('logo')))<img src="{{ $logo }}" {{ Front::imageDimensions($logo) }} alt="{{ $hidden ? '' : $p->name }}" loading="lazy" decoding="async">@endif@if ($p->url)</a>@endif</li>@endforeach</ul>
        @endforeach
      </div>
    </div>
    @endforeach
  </div>
  @endif
</section>
@endif
