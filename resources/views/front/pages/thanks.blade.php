@extends('front.layout')
@section('body')
{{-- shown after a successful contact / start-project request (ad conversions count this address); main.js fires the Lead event here --}}
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['contact'], 'heading' => $page->section('heading') ?: $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero'), 'ring' => false, 'compact' => true])
<section class="sec thanks" data-thanks-page>
  <div class="wrap thanks__actions">
    <a class="pill" href="{{ Front::url('work') }}">{{ $lang === 'ar' ? 'تصفّح أعمالنا' : 'See our work' }}</a>
    <a class="pill pill--ghost" href="{{ Front::url('') }}">{{ $lang === 'ar' ? 'العودة إلى الصفحة الرئيسية' : 'Back to the home page' }}</a>
  </div>
</section>
@endsection
