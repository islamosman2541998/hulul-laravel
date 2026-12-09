@php($items = collect($c['items'] ?? [])->filter(fn ($it) => filled($it['q'] ?? null) && filled($it['a'] ?? null))->values())
@if ($items->isNotEmpty())
<section class="pb pb-faq" aria-label="{{ $V['blog']['faq'] }}">
  <h2>{{ $V['blog']['faq'] }}</h2>
  @include('front.blocks.accordion', ['items' => $items->map(fn ($it, $i) => ['id' => 'pfaq'.substr(md5($it['q']), 0, 6).$i, 't' => $it['q'], 'd' => preg_split('/\R{2,}/u', trim($it['a']))])->all(), 'open' => -1])
</section>
@endif
