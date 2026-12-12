@extends('front.layout')
@section('body')
@php
  $H = $T['hero'];
  $hero = app(\App\Settings\HeroSettings::class);
  $primary = preg_match('#^https?://#', $hero->primary_url) ? $hero->primary_url : Front::url($hero->primary_url);
@endphp
<section class="hero" aria-labelledby="hero-h">
  <video class="hero__video" muted loop playsinline preload="none" poster="{{ Front::fileUrl($hero->poster) }}" data-hero-video data-src-desktop="{{ Front::fileUrl($hero->video_desktop) }}" data-src-mobile="{{ Front::fileUrl($hero->video_mobile ?: $hero->video_desktop) }}"></video>
  <div class="hero__shade" aria-hidden="true"></div>
  <div class="wrap hero__in">
    <p class="eyebrow">{{ $V['heroEyebrow'] }}</p>
    <h1 class="hero__h" id="hero-h"><span>{{ $H['l1'] }}</span> <span>{{ $H['l2'] }}</span></h1>
    <p class="hero__sub">{{ $H['sub'] }} {{ $H['body'] }}</p>
    <div class="hero__cta">
      <a class="pill" href="{{ $primary }}" data-track-consultation>{{ $H['cta2'] }}</a>
      <a class="tlink tlink--light" href="{{ $site['company_profile'] }}" target="_blank" rel="noopener" data-track-profile>{{ $H['cta1'] }}</a>
    </div>
  </div>
</section>
{{-- sections in the order and visibility set in the dashboard (home settings) --}}
@foreach ($home->sections as $section)
  @continue(empty($section['visible']))
  @switch($section['key'])
    @case('about') @include('front.blocks.we-are') @break
    @case('services') @include('front.blocks.services', ['services' => Content::homeServices()]) @break
    @case('work') @include('front.blocks.work') @break
    @case('clients') @include('front.blocks.clients') @break
    @case('faq') @if (Content::faqs()->isNotEmpty()) @include('front.blocks.faq') @endif @break
    @case('testi') @include('front.blocks.testi') @break
    @case('cta') @include('front.blocks.cta') @break
  @endswitch
@endforeach
@endsection
