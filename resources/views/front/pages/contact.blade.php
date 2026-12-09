@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['contact'], 'heading' => $T['contact']['h2'], 'lead' => $P['lead'], 'crumbs' => [['label' => $P['h1']]], 'imgId' => Front::data()['pageImages']['contact']])
@include('front.blocks.contact')
@endsection
