@extends('front.layout')
@section('body')
@php $N = $V['notFound']; @endphp
@include('front.blocks.page-hero', ['eyebrowText' => '404', 'heading' => $N['h1'], 'lead' => $N['lead'], 'crumbs' => [['label' => $N['crumb']]], 'noSchema' => true])
<section class="sec nf">
  <div class="wrap nf__in">
    <h2 class="nf__h">{{ $N['h2'] }}</h2>
    <div class="nf__links">
      <a class="pill pill--gold" href="{{ Front::url() }}">{{ $N['home'] }}</a>
      <a class="pill pill--ghost" href="{{ Front::url('services') }}">{{ $N['services'] }}</a>
      <a class="pill pill--ghost" href="{{ Front::url('work') }}">{{ $N['work'] }}</a>
      <a class="pill pill--ghost" href="{{ Front::url('contact') }}">{{ $N['contact'] }}</a>
    </div>
  </div>
</section>
@endsection
