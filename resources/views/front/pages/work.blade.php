@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['work'], 'heading' => $T['work']['h2'], 'lead' => $T['work']['p'], 'crumbs' => [['label' => $P['h1']]], 'imgId' => Front::data()['pageImages']['work']])
@include('front.blocks.work', ['heading' => false, 'page' => true])
@include('front.blocks.clients')
@endsection
