{{-- Client success stories (designer brief 2027, section 07): hero with three numbers, tabs of story cards
     (sector and period small on top, the title, the key number large); a card opens the full story in a dialog
     (/success-stories#slug opens it too). Long-term partnerships, the PDF and the diagnosis button close the page. --}}
@extends('front.layout')
@section('body')
@php
  $S = __('stories');
  $sec = fn (string $key, string $fallback = '') => $page->section($key) ?: $fallback;
  $dir = fn (?string $value) => preg_match('/\p{Arabic}/u', (string) $value) ? 'rtl' : 'ltr';
  $stats = array_values(array_filter((array) $page->section('stats', []), fn ($s) => is_array($s) && filled($s['value'] ?? null)));
  $tabs = collect(['business', 'social', 'ads'])
      ->filter(fn ($c) => $stories->contains('category', $c))
      ->mapWithKeys(fn ($c) => [$c => ['label' => $sec('tab_'.$c), 'desc' => $sec('tab_'.$c.'_text')]])
      ->filter(fn ($t) => filled($t['label']));
  $pdf = ($site['case_study'] ?? null) ?: asset('assets/files/hulul-success-stories.pdf');
  $ctaUrl = Front::url('start-project');
@endphp
@include('front.blocks.page-hero', ['eyebrowText' => $S['eyebrow'], 'heading' => $page->section('heading') ?: $page->title, 'lead' => $page->intro, 'crumbs' => [['label' => $page->title]], 'hero' => $page->getFirstMedia('hero'), 'ringHref' => '#stories', 'ringText' => $S['browse']])
@if ($stats)
<section class="sstats" aria-label="{{ $page->title }}">
  <div class="wrap">
    <ul class="sstats__list">
      @foreach ($stats as $s)
      <li><strong dir="{{ $dir($s['value']) }}">{{ $s['value'] }}</strong><span>{{ $s['label'] ?? '' }}</span></li>
      @endforeach
    </ul>
  </div>
</section>
@endif

<section class="sec stories" id="stories" aria-label="{{ $page->title }}" data-stories>
  <div class="wrap">
    @if ($tabs->count() > 1)
    <div class="filter stories__tabs" role="group" aria-label="{{ $S['tabs_aria'] }}">
      <button type="button" class="is-on" data-sfilter="all" aria-pressed="true">{{ $sec('tab_all', $lang === 'ar' ? 'الكل' : 'All') }}</button>
      @foreach ($tabs as $cat => $tab)<span aria-hidden="true">/</span><button type="button" data-sfilter="{{ $cat }}" data-desc="{{ $tab['desc'] }}" aria-pressed="false">{{ $tab['label'] }}</button>@endforeach
    </div>
    <p class="stories__desc" data-sdesc aria-live="polite" hidden></p>
    @endif

    @if ($stories->isEmpty())
    <p class="stories__empty">{{ Front::txt($S['empty']) }}</p>
    @else
    <ul class="stories__grid">
      @foreach ($stories as $i => $story)
      <li class="scard" data-cat="{{ $story->category }}" style="--i: {{ $i % 6 }}">
        <p class="scard__meta">@foreach (array_filter([$story->sector, $story->period], 'filled') as $m)<span>{{ $m }}</span>@endforeach</p>
        <h2 class="scard__title">
          @if ($story->hasDetails())<a href="#{{ $story->slug }}" data-story-open="{{ $story->slug }}" aria-haspopup="dialog">{{ $story->title }}</a>@else{{ $story->title }}@endif
        </h2>
        @if (filled($story->stat))
        <p class="scard__stat"><strong dir="{{ $dir($story->stat) }}">{{ $story->stat }}</strong>@if (filled($story->stat_label))<span>{{ $story->stat_label }}</span>@endif</p>
        @endif
        @if ($story->hasDetails())<span class="scard__more" aria-hidden="true">{{ $S['open'] }}{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</span>@endif
      </li>
      @endforeach
    </ul>
    <p class="stories__empty" data-sempty hidden>{{ Front::txt($S['empty']) }}</p>
    @endif
  </div>
</section>

@foreach ($stories->filter->hasDetails() as $story)
<dialog class="sdlg" id="{{ $story->slug }}" aria-labelledby="{{ $story->slug }}-h" data-story="{{ $story->slug }}">
  <div class="sdlg__box">
    <button type="button" class="sdlg__close" data-story-close aria-label="{{ $S['close'] }}">{{ Icon::get('close') }}</button>
    <header class="sdlg__head">
      <p class="scard__meta">@foreach (array_filter([$story->sector, $story->period, $story->badge], 'filled') as $m)<span>{{ $m }}</span>@endforeach</p>
      <h2 class="sdlg__title" id="{{ $story->slug }}-h">{{ $story->title }}</h2>
      @if (filled($story->stat))
      <p class="sdlg__stat"><strong dir="{{ $dir($story->stat) }}">{{ $story->stat }}</strong>@if (filled($story->stat_label))<span>{{ $story->stat_label }}</span>@endif</p>
      @endif
      @if (filled($story->note) && $story->category === 'business')<p class="sdlg__lead">{{ Front::txt($story->note) }}</p>@endif
    </header>
    <div class="sdlg__steps">
      @foreach (['challenge' => $story->category === 'business' ? $S['start'] : $S['challenge'], 'solution' => $S['solution'], 'result' => $S['result']] as $field => $label)
      @if (filled($story->{$field}))
      <div class="sdlg__step"><h3>{{ $label }}</h3><p>{{ $story->{$field} }}</p></div>
      @endif
      @endforeach
    </div>
    @if ($metrics = $story->metricList())
    <div class="sdlg__numbers">
      <h3 class="sr-only">{{ $S['numbers'] }}</h3>
      <ul>@foreach ($metrics as $m)<li><strong dir="{{ $dir($m['value']) }}">{{ $m['value'] }}</strong><span>{{ $m['label'] }}</span></li>@endforeach</ul>
      @if (filled($story->note) && $story->category !== 'business')<p class="sdlg__note">{{ Front::txt($story->note) }}</p>@endif
    </div>
    @endif
    <footer class="sdlg__foot">
      <a class="pill pill--gold" href="{{ $ctaUrl }}">{{ $sec('cta_button', $S['cta_eyebrow']) }}</a>
    </footer>
  </div>
</dialog>
@endforeach

<section class="sec spart" aria-labelledby="spart-h">
  <div class="wrap">
    <div class="head head--row">
      <div>
        <p class="eyebrow">{{ $S['partners_eyebrow'] }}</p>
        <h2 class="h2" id="spart-h">{{ $sec('partners_title') }}</h2>
      </div>
      @if (filled($text = $sec('partners_text')))<p>{{ Front::txt($text) }}</p>@endif
    </div>
    @if ($partners->isNotEmpty())
    <ul class="spart__grid">
      @foreach ($partners as $p)
      <li class="spart__card">
        @if (filled($p->badge))<p class="spart__badge">{{ $p->badge }}</p>@endif
        <h3>{{ $p->title }}</h3>
        <p class="scard__meta">@foreach (array_filter([$p->sector, $p->period], 'filled') as $m)<span>{{ $m }}</span>@endforeach</p>
        @if (filled($p->solution))<p class="spart__text">{{ Front::txt($p->solution) }}</p>@endif
      </li>
      @endforeach
    </ul>
    @endif
    <div class="spart__cta">
      <a class="pill pill--ghost" href="{{ $pdf }}" target="_blank" rel="noopener" download data-track-case-study>{{ $sec('pdf_button') }}{{ Icon::get('download') }}</a>
      <a class="pill pill--gold" href="{{ $ctaUrl }}">{{ $sec('cta_button') }}{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</a>
    </div>
  </div>
</section>
@endsection
@push('head')<link rel="stylesheet" href="{{ Front::asset('assets/css/success-stories.css') }}">@endpush
@pushOnce('scripts')<script src="{{ Front::asset('assets/js/success-stories.js') }}" defer></script>@endPushOnce
