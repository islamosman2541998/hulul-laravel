@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $page->title, 'heading' => $page->section('heading') ?: $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero')])
@include('front.blocks.blog')
@include('front.blocks.cta')
@endsection
