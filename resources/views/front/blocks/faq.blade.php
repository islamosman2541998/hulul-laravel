@php
  $F = $V['faq']; $faq = Front::data()['faq'];
  $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($it) => ['@type' => 'Question', 'name' => $it['q'][$lang], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $it['a'][$lang]]], $faq)];
@endphp
<section class="faq sec" id="faq" aria-labelledby="faq-h">
  <div class="wrap split">
    <div class="split__aside"><p class="eyebrow">{{ $F['eyebrow'] }}</p><h2 class="h2" id="faq-h">{{ $F['h2'] }}</h2><p>{{ $F['p'] }}</p><a class="pill pill--ghost" href="{{ Front::url('contact') }}">{{ $F['cta'] }}</a></div>
    @include('front.blocks.accordion', ['items' => collect($faq)->map(fn ($it, $i) => ['id' => 'faq'.$i, 't' => $it['q'][$lang], 'd' => $it['a'][$lang]])->all()])
  </div>
  <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</section>
