@extends('front.layout')
@section('body')
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['contact'], 'heading' => $page->section('heading') ?: $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero'), 'ring' => false, 'compact' => true])
@include('front.blocks.contact', ['formAction' => route($lang.'.start.submit'), 'formName' => 'start_project', 'formId' => 'sp'])
@endsection
