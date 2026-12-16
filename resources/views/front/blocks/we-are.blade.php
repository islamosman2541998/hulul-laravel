<section class="we sec" id="about">
  <div class="wrap we__grid">
    <div class="we__text">
      {{-- Arabic: both words stretched with kashida, "حلول" stepping down from where "نحن" ends --}}
      @php($kashida = fn (string $w) => $lang === 'ar' ? strtr($w, ['نحن' => 'نحــن', 'حلول' => 'حلــول']) : $w)
      <h2 class="we__title"@if ($lang === 'ar') aria-label="{{ $V['weAre'] }} {{ $V['brand'] }}"@endif><span class="outline"@if ($lang === 'ar') aria-hidden="true"@endif>{{ $kashida($V['weAre']) }}</span><span class="solid"@if ($lang === 'ar') aria-hidden="true"@endif>{{ $kashida($V['brand']) }}</span></h2>
      <p class="we__lead">{{ $T['about']['h2'] }}</p>
      <p>{{ $T['about']['p1'] }}</p>
      @if ($withCta ?? true)<a class="tlink" href="{{ Front::url('about') }}">{{ $T['about']['cta'] }}</a>@endif
      <dl class="stats">
        @foreach ($home->numbers as $n)<div><dd><span class="num" data-count="{{ (int) $n['value'] }}" data-prefix="{{ $n['prefix'] ?? '' }}" data-suffix="{{ $n['suffix'] ?? '' }}">{{ $n['prefix'] ?? '' }}{{ number_format((int) $n['value']) }}{{ $n['suffix'] ?? '' }}</span></dd><dt>{{ Front::tr($n['label'] ?? '') }}</dt></div>@endforeach
      </dl>
    </div>
    <div class="we__collage">
      <figure class="we__a"><img src="{{ asset('assets/img/about/hulul-team.webp') }}" alt="{{ $T['about']['imgAlt'] }}" width="1122" height="1402" loading="lazy" decoding="async"></figure>
      <figure class="we__b"><img src="{{ asset('assets/img/about/hulul-studio.png') }}" alt="{{ $T['why']['imgAlt'] }}" width="382" height="382" loading="lazy" decoding="async"></figure>
    </div>
  </div>
  {{-- client testimonials as a looping reel; the services banner until there are testimonials --}}
  @php($reel = Content::testimonials()->filter(fn ($t) => filled($t->quote))->values())
  @if ($reel->isNotEmpty())
  @include('front.blocks.reel', ['reel' => $reel])
  @else
  <figure class="wrap we__wide"><img src="{{ asset('assets/img/about/hulul-services-banner.webp') }}" alt="{{ $lang === 'ar' ? 'خدمات حلول: التسويق الرقمي، التصميم والهوية، المواقع والتطبيقات، الإنتاج الإعلامي، التسويق بالمؤثرين، التغطية الإعلامية، الإعلانات الخارجية، الطباعة، الإنتاج الصوتي، والدورات التدريبية' : 'Hulul services: digital marketing, graphic design and branding, websites and apps, media production, influencer marketing, media coverage, outdoor and indoor advertising, printing, audio production, and training courses' }}" width="2000" height="688" loading="lazy" decoding="async"></figure>
  @endif
</section>
