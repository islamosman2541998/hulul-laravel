{{-- $eyebrowText, $heading, $lead, $crumbs [[label, href?]], $hero (Media|null) --}}
<section class="phero">
  @if (! empty($hero))<div class="phero__bg">{{ Front::media($hero, '', 1600, '', true) }}</div>@endif
  <div class="wrap phero__in">
    <nav class="crumbs" aria-label="{{ $T['crumbsAria'] }}"><ol>
      <li><a href="{{ Front::url() }}">{{ $T['home'] }}</a></li>
      @foreach ($crumbs as $c)@if ($loop->last)<li aria-current="page">{{ $c['label'] }}</li>@else<li><a href="{{ Front::url($c['href']) }}">{{ $c['label'] }}</a></li>@endif @endforeach
    </ol></nav>
    @if (! empty($eyebrowText))<p class="eyebrow">{{ $eyebrowText }}</p>@endif
    <h1 class="phero__title">{{ $heading }}</h1>
    @if (! empty($lead))<p class="phero__lead">{{ $lead }}</p>@endif
    <a class="ring" href="{{ Front::url('start-project') }}"><span>{{ $V['startNow'] }}</span></a>
  </div>
  @if (empty($noSchema))<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org'] + \App\Support\Schema::breadcrumb($crumbs), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>@endif
</section>
