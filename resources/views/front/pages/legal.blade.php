@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => null, 'heading' => $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero')])
<section class="sec"><div class="wrap legal prose">{!! Front::safeHtml($page->body) !!}</div></section>
@endsection
