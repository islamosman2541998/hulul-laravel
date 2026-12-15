@extends('front.layout')
@section('body')
@php($J = __('jobs.front'))
@php($depts = $jobs->pluck('department')->filter()->unique()->values())
@include('front.blocks.page-hero', ['eyebrowText' => $J['eyebrow'], 'heading' => $page->section('heading') ?: $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero'), 'ringHref' => '#apply', 'ringText' => $J['apply_now']])
<section class="sec jobs" id="openings" aria-labelledby="jobs-h" data-jobs>
  <div class="wrap">
    <div class="head head--row">
      <div><p class="eyebrow">{{ $J['join'] }}</p><h2 class="h2" id="jobs-h">{{ $page->section('list_title') ?: $J['list_title'] }}</h2></div>
      @if ($jobs->isNotEmpty())<a class="tlink" href="#apply">{{ $J['general_cta'] }}</a>@endif
    </div>
    @if ($jobs->isEmpty())
    <div class="jobs__empty"><p>{{ $page->section('empty') ?: $J['empty'] }}</p><a class="pill pill--gold" href="#apply">{{ $J['general_cta'] }}</a></div>
    @else
    @if ($depts->count() > 1)
    <div class="filter" role="group" aria-label="{{ $J['filters_aria'] }}">
      <button type="button" class="is-on" data-jfilter="all" aria-pressed="true">{{ $J['all'] }}</button>
      @foreach ($depts as $d)<span aria-hidden="true">/</span><button type="button" data-jfilter="{{ substr(md5($d), 0, 8) }}" aria-pressed="false">{{ $d }}</button>@endforeach
    </div>
    @endif
    <ul class="jobs__list">@foreach ($jobs as $job)@include('front.blocks.job-card', ['job' => $job, 'n' => $loop->iteration])@endforeach</ul>
    @endif
  </div>
</section>
@if (count((array) $page->section('why', [])))
@include('front.blocks.why', ['whyPage' => $page])
@endif
<section class="sec japply" id="apply" aria-labelledby="apply-h">
  <div class="wrap split">
    <div class="split__aside">
      <p class="eyebrow">{{ $J['eyebrow'] }}</p>
      <h2 class="h2" id="apply-h">{{ $page->section('apply_title') ?: $J['general_title'] }}</h2>
      <p>{{ $page->section('apply_text') ?: $J['general_text'] }}</p>
    </div>
    <div class="japply__box">@include('front.blocks.job-form', ['job' => null, 'jobs' => $jobs])</div>
  </div>
</section>
@endsection
