@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['about'], 'heading' => $page->intro ?: $page->title, 'lead' => null, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero')])
@include('front.blocks.we-are', ['withCta' => false])
@include('front.blocks.story')
@include('front.blocks.home.why')
@include('front.blocks.clients')
@include('front.blocks.testi')
@endsection
