@php $B = $V['blog']; $wa = ($c['kind'] ?? 'consult') === 'whatsapp'; @endphp
<aside class="pb pb-cta">
  <p>{{ Front::txt(($c['heading'] ?? '') ?: $B['ctaHeading']) }}</p>
  <div class="pb-cta__btns">
    @if ($wa)
      @foreach ($site['branches'] as $b)<a class="pill pill--gold" href="{{ $b['whatsapp'] }}" target="_blank" rel="noopener">{{ Icon::get('whatsapp') }}<span>{{ ($c['button'] ?? '') ?: $B['ctaWhatsapp'] }}@if (count($site['branches']) > 1) · {{ $b['name'][$lang] }}@endif</span></a>@endforeach
    @else
      <a class="pill pill--gold" href="{{ Front::url('start-project') }}" data-track-consultation>{{ ($c['button'] ?? '') ?: $B['ctaConsult'] }}</a>
    @endif
  </div>
</aside>
