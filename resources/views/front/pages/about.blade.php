@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['about'], 'heading' => $P['lead'], 'lead' => null, 'crumbs' => [['label' => $P['h1']]], 'imgId' => Front::data()['pageImages']['about']])
@include('front.blocks.we-are', ['withCta' => false])
@include('front.blocks.story')
@include('front.blocks.why')
@include('front.blocks.clients')
@include('front.blocks.testi')
@endsection
