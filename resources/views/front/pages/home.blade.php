@extends('front.layout')
@section('body')
@php($H = $T['hero'])
@php($hero = Front::data()['heroMedia'])
<section class="hero" aria-labelledby="hero-h">
  <video class="hero__video" muted loop playsinline preload="none" poster="{{ $hero['poster'] }}" data-hero-video data-src-desktop="{{ $hero['desktop'] }}" data-src-mobile="{{ $hero['mobile'] }}"></video>
  <div class="hero__shade" aria-hidden="true"></div>
  <div class="wrap hero__in">
    <p class="eyebrow">{{ $V['heroEyebrow'] }}</p>
    <h1 class="hero__h" id="hero-h"><span>{{ $H['l1'] }}</span> <span>{{ $H['l2'] }}</span></h1>
    <p class="hero__sub">{{ $H['sub'] }} {{ $H['body'] }}</p>
    <div class="hero__cta">
      <a class="pill" href="{{ Front::url('start-project') }}">{{ $H['cta2'] }}</a>
      <a class="tlink tlink--light" href="{{ asset('assets/files/hulul-company-profile.pdf') }}" target="_blank" rel="noopener">{{ $H['cta1'] }}</a>
    </div>
  </div>
</section>
@include('front.blocks.we-are')
@include('front.blocks.services')
@include('front.blocks.work')
@include('front.blocks.clients')
@include('front.blocks.faq')
@include('front.blocks.testi')
@include('front.blocks.cta')
@endsection
