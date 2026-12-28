<section class="method sec" aria-labelledby="method-h">
  <div class="wrap split">
    <div class="split__aside"><p class="eyebrow">{{ $V['eyebrows']['method'] }}</p><h2 class="h2" id="method-h">{{ $T['method']['h2'] }}</h2><p>{{ Front::txt($T['method']['p']) }}</p></div>
    @include('front.blocks.accordion', ['items' => collect($method)->map(fn ($m, $i) => ['id' => 'm'.$i, 't' => $m['t'] ?? '', 'd' => $m['d'] ?? ''])->all()])
  </div>
</section>
