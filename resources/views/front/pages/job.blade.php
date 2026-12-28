@extends('front.layout')
@section('body')
@php($J = __('jobs.front'))
@php($jobsTitle = $page?->title ?: $J['eyebrow'])
@include('front.blocks.page-hero', ['eyebrowText' => $job->department ?: $J['eyebrow'], 'heading' => $job->title, 'lead' => $job->summary, 'crumbs' => [['label' => $jobsTitle, 'href' => 'jobs'], ['label' => $job->title]], 'hero' => $page?->getFirstMedia('hero'), 'ringHref' => '#apply', 'ringText' => $J['apply_now']])
<section class="sec jdetail">
  <div class="wrap split">
    <aside class="split__aside jfacts" aria-labelledby="facts-h">
      <h2 class="h3" id="facts-h">{{ $J['facts'] }}</h2>
      <dl class="jfacts__list">
        @if (filled($job->department))<div><dt>{{ __('jobs.vacancies.department') }}</dt><dd>{{ $job->department }}</dd></div>@endif
        @if ($place = $job->place())<div><dt>{{ __('jobs.vacancies.location') }}</dt><dd>{{ $place }}</dd></div>@endif
        <div><dt>{{ __('jobs.vacancies.employment_type') }}</dt><dd>{{ __('jobs.employment_types.'.$job->employment_type) }}</dd></div>
        <div><dt>{{ __('jobs.vacancies.work_mode') }}</dt><dd>{{ __('jobs.work_modes.'.$job->work_mode) }}</dd></div>
        @if ($exp = $job->experienceLabel())<div><dt>{{ __('jobs.front.experience') }}</dt><dd>{{ $exp }}</dd></div>@endif
        @if (filled($job->salary))<div><dt>{{ __('jobs.vacancies.salary') }}</dt><dd>{{ $job->salary }}</dd></div>@endif
        <div><dt>{{ $J['posted'] }}</dt><dd>{{ Front::date(($job->published_at ?? $job->created_at)->toDateString()) }}</dd></div>
        @if ($job->closes_at)<div><dt>{{ $J['closes'] }}</dt><dd>{{ Front::date($job->closes_at->toDateString()) }}</dd></div>@endif
      </dl>
      <a class="pill pill--gold" href="#apply">{{ $J['apply_now'] }}</a>
    </aside>
    <div class="jdetail__body">
      @if (filled($job->description))
      <div class="jdetail__part"><h2 class="h3">{{ $J['about'] }}</h2><div class="prose">{!! Front::safeHtml($job->description) !!}</div></div>
      @endif
      @foreach (['responsibilities', 'requirements', 'benefits'] as $f)
      @if ($lines = $job->lines($f))
      <div class="jdetail__part"><h2 class="h3">{{ $J[$f] }}</h2><ol class="sdetail__list">@foreach ($lines as $k => $line)<li><span dir="ltr">{{ Front::pad($k + 1) }}</span>{{ $line }}</li>@endforeach</ol></div>
      @endif
      @endforeach
    </div>
  </div>
</section>
<section class="sec japply" id="apply" aria-labelledby="apply-h">
  <div class="wrap split">
    <div class="split__aside">
      <p class="eyebrow">{{ $job->title }}</p>
      <h2 class="h2" id="apply-h">{{ $J['apply_title'] }}</h2>
      <p>{{ Front::txt($J['apply_lead']) }}</p>
    </div>
    <div class="japply__box">@include('front.blocks.job-form', ['job' => $job, 'jobs' => collect()])</div>
  </div>
</section>
@if ($others->isNotEmpty())
<section class="sec jobs jobs--more" aria-labelledby="others-h">
  <div class="wrap">
    <div class="head head--row"><div><h2 class="h3" id="others-h">{{ $J['others'] }}</h2></div><a class="tlink" href="{{ Front::url('jobs') }}">{{ $J['all_jobs'] }}</a></div>
    <ul class="jobs__list">@foreach ($others as $o)@include('front.blocks.job-card', ['job' => $o, 'n' => $loop->iteration])@endforeach</ul>
  </div>
</section>
@endif
@endsection
