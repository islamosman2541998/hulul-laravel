@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['services'], 'heading' => $page->section('heading') ?: $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero')])
@include('front.blocks.services', ['heading' => false])
@include('front.blocks.innov')
@include('front.blocks.testi')
@endsection
