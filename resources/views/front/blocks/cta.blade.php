@php($K = $T['contact'])
{{-- home: short call-to-action instead of the full contact form --}}
<section class="cta sec" id="contact" aria-labelledby="cta-h">
  <div class="wrap">
    <div class="cta__box">
      <div class="cta__text">
        <p class="eyebrow">{{ $V['eyebrows']['contact'] }}</p>
        <h2 class="h2" id="cta-h">{{ $K['h2'] }}</h2>
        <p>{{ Front::txt($K['p']) }}</p>
      </div>
      <div class="cta__btns">
        <div class="cta__wa" data-cta-wa>
          <button type="button" class="pill pill--gold" aria-expanded="false" aria-controls="cta-wa-menu">{{ Icon::get('whatsapp') }}<span>{{ $K['wa'] }}</span></button>
          <div class="cta__menu" id="cta-wa-menu" hidden>
            <p>{{ Front::txt($T['waChoose']) }}</p>
            @foreach ($site['branches'] as $b)<a href="{{ $b['whatsapp'] }}" target="_blank" rel="noopener">{{ $b['name'][$lang] }}</a>@endforeach
          </div>
        </div>
        <a class="pill pill--ghost" href="{{ Front::url('contact') }}">{{ $T['pages']['contact']['h1'] }}{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</a>
      </div>
    </div>
  </div>
</section>
