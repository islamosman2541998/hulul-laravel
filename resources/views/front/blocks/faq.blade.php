@php
  $F = $V['faq']; $faq = Content::faqs();
  $ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faq->map(fn ($it) => ['@type' => 'Question', 'name' => $it->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $it->answer]])->all()];
@endphp
<section class="faq sec" id="faq" aria-labelledby="faq-h">
  <div class="wrap split">
    <div class="split__aside"><p class="eyebrow">{{ $F['eyebrow'] }}</p><h2 class="h2" id="faq-h">{{ $F['h2'] }}</h2><p>{{ Front::txt($F['p']) }}</p><a class="pill pill--ghost" href="{{ Front::url('contact') }}">{{ $F['cta'] }}</a></div>
    @include('front.blocks.accordion', ['items' => $faq->map(fn ($it, $i) => ['id' => 'faq'.$i, 't' => $it->question, 'd' => $it->answer])->all()])
  </div>
  <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</section>
