@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => null, 'heading' => $heading, 'lead' => null, 'crumbs' => [['label' => $heading]], 'imgId' => Front::data()['pageImages']['legal']])
<section class="sec"><div class="wrap legal"><p>{{ Front::fmt($T['legalText'], $heading) }}</p></div></section>
@endsection
