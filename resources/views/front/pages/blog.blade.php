@extends('front.layout')
@section('body')
@php($B = $V['blog'])
@include('front.blocks.page-hero', ['eyebrowText' => $B['eyebrow'], 'heading' => $B['title'], 'lead' => $B['lead'], 'crumbs' => [['label' => $B['eyebrow']]], 'imgId' => Front::data()['pageImages']['blog']])
@include('front.blocks.blog')
@include('front.blocks.cta')
@endsection
