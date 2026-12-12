@extends('front.layout')
@section('body')
@php($S = $T['start'])
@php($F = $T['form'])
@include('front.blocks.page-hero', ['eyebrowText' => $V['eyebrows']['contact'], 'heading' => $page->section('heading') ?: $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero')])
<section class="sec start">
  <div class="wrap start__wrap">
    <ol class="stepper" data-stepper-nav>@foreach ($S['steps'] as $i => $t)<li{!! $i === 0 ? ' class="is-current" aria-current="step"' : '' !!}><span>{{ Front::pad($i + 1) }}</span>{{ $t }}</li>@endforeach</ol>
    <form class="form" action="{{ route($lang.'.start.submit') }}" method="post" novalidate data-stepper data-error="{{ __('front_forms.send_error') }}">
      @csrf
      <div class="form__trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
      <fieldset class="step is-current" data-step="0">
        <legend class="h3">{{ $S['steps'][0] }}</legend>
        <div class="form__row">
          <div class="field"><label for="sp-company">{{ $S['company'] }}</label><input id="sp-company" name="company" autocomplete="organization" required><p class="err" hidden>{{ $S['companyErr'] }}</p></div>
          <div class="field"><label for="sp-sector">{{ $S['sector'] }}</label><input id="sp-sector" name="sector" placeholder="{{ $S['sectorPh'] }}" required><p class="err" hidden>{{ $S['sectorErr'] }}</p></div>
        </div>
        <div class="form__row">
          <div class="field"><label for="sp-name">{{ $S['name'] }}</label><input id="sp-name" name="name" autocomplete="name" required><p class="err" hidden>{{ $S['nameErr'] }}</p></div>
          <div class="field"><label for="sp-email">{{ $F['email'] }}</label><input id="sp-email" name="email" type="email" dir="ltr" autocomplete="email" required><p class="err" hidden>{{ $F['emailErr'] }}</p></div>
        </div>
        <div class="field"><label for="sp-phone">{{ $F['phone'] }}</label><input id="sp-phone" name="phone" type="tel" dir="ltr" autocomplete="tel" required><p class="err" hidden>{{ $F['phoneErr'] }}</p></div>
        <div class="step__nav"><button type="button" class="pill" data-next-step>{{ $S['next1'] }}</button></div>
      </fieldset>
      <fieldset class="step" data-step="1" hidden>
        <legend class="h3">{{ $S['steps'][1] }}</legend>
        <p class="step__hint">{{ $S['hint'] }}</p>
        <div class="choices">@foreach (Content::services() as $s)<label class="choice"><input type="checkbox" name="services[]" value="{{ $s->slug }}"><span>{{ $s->name }}</span></label>@endforeach</div>
        <p class="err" hidden data-services-err>{{ $S['servicesErr'] }}</p>
        <div class="step__nav"><button type="button" class="pill pill--ghost" data-prev-step>{{ $S['back'] }}</button><button type="button" class="pill" data-next-step>{{ $S['next2'] }}</button></div>
      </fieldset>
      <fieldset class="step" data-step="2" hidden>
        <legend class="h3">{{ $S['steps'][2] }}</legend>
        <div class="field"><label for="sp-details">{{ $S['details'] }}</label><textarea id="sp-details" name="details" rows="6" required></textarea><p class="err" hidden>{{ $S['detailsErr'] }}</p></div>
        <label class="form__consent"><input type="checkbox" name="consent" value="1" required><span>{{ $lang === 'ar' ? 'أوافق على' : 'I agree to the' }} <a href="{{ Front::url('privacy') }}">{{ __('front_forms.privacy') }}</a></span></label>
        <p class="err" hidden data-consent-err>{{ __('front_forms.consent_required') }}</p>
        @if (config('services.turnstile.site_key'))<div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>@endif
        <div class="step__nav"><button type="button" class="pill pill--ghost" data-prev-step>{{ $S['back'] }}</button><button type="submit" class="pill pill--gold">{{ $S['send'] }}</button></div>
      </fieldset>
      <div class="done" hidden tabindex="-1" data-done><strong>{{ $F['doneT'] }}</strong><p>{{ $S['doneP'] }}</p></div>
    </form>
  </div>
</section>
@endsection
