@extends('front.layout')
@section('body')
@php($B = $V['blog'])
@include('front.blocks.page-hero', ['eyebrowText' => $B['catEyebrow'], 'heading' => $c->name, 'lead' => $c->description ?: Front::fmt($B['catLead'], $c->name), 'crumbs' => [['label' => $B['eyebrow'], 'href' => 'blog'], ['label' => $c->name]], 'hero' => null])
@include('front.blocks.blog', ['posts' => $posts, 'filter' => false])
@include('front.blocks.cta')
@endsection
