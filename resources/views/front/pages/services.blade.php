@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['services'], 'heading' => $T['svc']['h2'], 'lead' => $T['svc']['p'], 'crumbs' => [['label' => $P['h1']]], 'imgId' => Front::data()['pageImages']['services']])
@include('front.blocks.services', ['heading' => false])
@include('front.blocks.innov')
@include('front.blocks.testi')
@endsection
