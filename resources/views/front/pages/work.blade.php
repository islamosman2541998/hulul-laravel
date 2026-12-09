@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['work'], 'heading' => $page->section('heading') ?: $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero')])
@include('front.blocks.work', ['heading' => false, 'page' => true])
@include('front.blocks.clients')
@endsection
