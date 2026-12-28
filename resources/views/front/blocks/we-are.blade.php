<section class="we sec" id="about">
  <div class="wrap we__grid">
    <div class="we__text">
      {{-- Arabic: both words stretched with kashida, "حلول" stepping down from where "نحن" ends --}}
      @php($kashida = fn (string $w) => $lang === 'ar' ? strtr($w, ['نحن' => 'نحــن', 'حلول' => 'حلــول']) : $w)
      <h2 class="we__title"@if ($lang === 'ar') aria-label="{{ $V['weAre'] }} {{ $V['brand'] }}"@endif><span class="outline"@if ($lang === 'ar') aria-hidden="true"@endif>{{ $kashida($V['weAre']) }}</span><span class="solid"@if ($lang === 'ar') aria-hidden="true"@endif>{{ $kashida($V['brand']) }}</span></h2>
      <p class="we__lead">{{ Front::txt($T['about']['h2']) }}</p>
      <p>{{ Front::txt($T['about']['p1']) }}</p>
      @if ($withCta ?? true)<a class="tlink" href="{{ Front::url('about') }}">{{ $T['about']['cta'] }}</a>@endif
      <dl class="stats">
        @foreach ($home->numbers as $n)<div><dd><span class="num" data-count="{{ (int) $n['value'] }}" data-prefix="{{ $n['prefix'] ?? '' }}" data-suffix="{{ $n['suffix'] ?? '' }}">{{ $n['prefix'] ?? '' }}{{ number_format((int) $n['value']) }}{{ $n['suffix'] ?? '' }}</span></dd><dt>{{ Front::tr($n['label'] ?? '') }}</dt></div>@endforeach
      </dl>
    </div>
    <div class="we__collage">
      <figure class="we__a"><img src="{{ asset('assets/img/about/hulul-team.webp') }}"
        srcset="{{ asset('assets/img/about/hulul-team-400.webp') }} 400w, {{ asset('assets/img/about/hulul-team-640.webp') }} 640w, {{ asset('assets/img/about/hulul-team-880.webp') }} 880w, {{ asset('assets/img/about/hulul-team.webp') }} 1122w"
        sizes="(max-width: 999px) 66vw, (max-width: 1340px) 32vw, 430px"
        alt="{{ $T['about']['imgAlt'] }}" width="1122" height="1402" loading="lazy" decoding="async"></figure>
      <figure class="we__b"><img src="{{ asset('assets/img/about/hulul-studio.webp') }}" alt="{{ $T['why']['imgAlt'] }}" width="382" height="382" loading="lazy" decoding="async"></figure>
    </div>
  </div>
  {{-- the banner under the about section, set from the dashboard (Home page > Content): an image for each language
       (linking to the work page, as the image says) or the video; empty fields show the defaults --}}
  @if ($home->about_media === 'video')
  @php($aboutPoster = Front::fileUrl($home->about_poster))
  <figure class="wrap we__wide"><video src="{{ Front::fileUrl($home->about_video) ?? Front::asset('assets/video/hulul-about.mp4') }}"@if ($aboutPoster) poster="{{ $aboutPoster }}"@endif muted playsinline loop preload="none" width="1920" height="660" aria-label="{{ $lang === 'ar' ? 'آراء عملاء حلول' : 'What our clients say about Hulul' }}" data-card-video></video></figure>
  @elseif ($home->about_media === 'image')
  @php($aboutImage = Front::fileUrl($lang === 'ar' ? $home->about_image_ar : $home->about_image_en) ?? Front::asset('assets/img/about/hulul-work-banner-'.($lang === 'ar' ? 'ar' : 'en').'.webp'))
  <figure class="wrap we__wide we__wide--img"><a href="{{ Front::url('work') }}"><img src="{{ $aboutImage }}" alt="{{ $lang === 'ar' ? 'أعمال تتحدث عنّا: من مشاريع حلول مع عملائها، وكل الأعمال' : 'Work that speaks for itself: Hulul projects with its clients, and all our work' }}" width="2000" height="866" loading="lazy" decoding="async"></a></figure>
  @endif
</section>
