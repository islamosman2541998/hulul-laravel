@extends('front.layout')
@section('body')
@php
  $slides = \App\Support\HeroSlides::all($site['company_profile'], $site['case_study'] ?? null);
  $many = count($slides) > 1;
  $interval = max(3, (int) app(\App\Settings\HeroSettings::class)->interval);
@endphp
@if (! empty($slides[0]['image']))
  @push('head')
  <link rel="preload" as="image" href="{{ $slides[0]['image'] }}" fetchpriority="high">
  @endpush
@endif
<section class="hero{{ $many ? ' hero--slider' : '' }}" aria-labelledby="hero-h" @if ($many) aria-roledescription="carousel" data-hero-slider style="--hero-interval: {{ $interval }}s" @endif>
  @foreach ($slides as $i => $s)
  <div class="hero__slide{{ $i === 0 ? ' is-active' : '' }}{{ $s['grayscale'] ? '' : ' hero__slide--color' }}" data-slide @if ($many) role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ count($slides) }}" @if ($i > 0) aria-hidden="true" inert @endif @endif>
    @if ($s['video'])
    <video class="hero__video" muted loop playsinline preload="none" aria-hidden="true" @if ($s['image']) poster="{{ $s['image'] }}" @endif data-hero-video data-src-desktop="{{ $s['video'] }}" data-src-mobile="{{ $s['video_mobile'] }}"></video>
    @elseif ($s['image'])
    <img class="hero__video" src="{{ $s['image'] }}" alt="" {{ Front::imageDimensions($s['image']) }} @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @endif
    <div class="hero__shade" aria-hidden="true"></div>
    <div class="wrap hero__in">
      @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
      @if ($i === 0)
      <h1 class="hero__h" id="hero-h"><span>{{ $s['line1'] }}</span> <span>{{ $s['line2'] }}</span></h1>
      @else
      <h2 class="hero__h"><span>{{ $s['line1'] }}</span> <span>{{ $s['line2'] }}</span></h2>
      @endif
      @if ($s['text'])<p class="hero__sub">{{ Front::txt($s['text']) }}</p>@endif
      @if (($s['primary_text'] && $s['primary_url']) || $s['secondary_text'] || $s['case_text'])
      {{-- the text links sit side by side and the main button spans their width under them --}}
      <div class="hero__cta">
        @if ($s['secondary_text'] || $s['case_text'])
        <div class="hero__links">
          @if ($s['secondary_text'])<a class="tlink tlink--light" href="{{ $s['secondary_url'] }}" @if ($s['secondary_external']) target="_blank" rel="noopener" @endif @if ($s['secondary_url'] === $site['company_profile']) data-track-profile @endif>{{ $s['secondary_text'] }}</a>@endif
          @if ($s['case_text'])<a class="tlink tlink--light" href="{{ $s['case_url'] }}" @if ($s['case_external']) target="_blank" rel="noopener" @endif @if ($s['case_url'] === ($site['case_study'] ?? null)) data-track-case-study @endif>{{ $s['case_text'] }}</a>@endif
        </div>
        @endif
        @if ($s['primary_text'] && $s['primary_url'])<a class="pill" href="{{ $s['primary_url'] }}" data-track-consultation data-fly>{{ $s['primary_text'] }}</a>@endif
      </div>
      @endif
    </div>
  </div>
  @endforeach
  @if ($many)
  <div class="hero__nav">
    <button class="hero__arrow" type="button" data-slide-prev aria-label="{{ Front::locale() === 'ar' ? 'الشريحة السابقة' : 'Previous slide' }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></button>
    <div class="hero__dots">
      @foreach ($slides as $i => $s)
      <button class="hero__dot{{ $i === 0 ? ' is-active' : '' }}" type="button" data-slide-to="{{ $i }}" aria-label="{{ (Front::locale() === 'ar' ? 'الشريحة ' : 'Slide ').($i + 1) }}" @if ($i === 0) aria-current="true" @endif><i></i></button>
      @endforeach
    </div>
    <button class="hero__arrow" type="button" data-slide-next aria-label="{{ Front::locale() === 'ar' ? 'الشريحة التالية' : 'Next slide' }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
  </div>
  @endif
</section>
{{-- sections in the order and visibility set in the dashboard (home settings) --}}
@foreach ($home->sections as $section)
  @continue(empty($section['visible']))
  @switch($section['key'])
    @case('mission') @include('front.blocks.home.mission') @break
    @case('about') @include('front.blocks.we-are') @break
    @case('audiences') @include('front.blocks.home.audiences') @break
    @case('success') @include('front.blocks.home.success') @break
    @case('ads') @include('front.blocks.home.ads') @break
    @case('why') @include('front.blocks.home.why') @break
    @case('engage') @include('front.blocks.home.engage') @break
    @case('services') @include('front.blocks.services', ['services' => Content::homeServices()]) @break
    @case('work') @include('front.blocks.work') @break
    @case('clients') @include('front.blocks.clients', ['withText' => false]) @break
    @case('faq') @if (Content::faqs()->isNotEmpty()) @include('front.blocks.faq') @endif @break
    @case('testi') @include('front.blocks.testi') @break
    @case('cta') @include('front.blocks.cta') @break
  @endswitch
@endforeach
@endsection
