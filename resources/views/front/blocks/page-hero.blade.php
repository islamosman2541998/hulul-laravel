{{-- $eyebrowText, $heading, $lead, $crumbs [[label, href?]], $hero (Media|null), optional $ringHref / $ringText,
     $ring = false (no round button), $compact = true (a short hero, so a form right under it is reached quickly) --}}
<section class="phero{{ ($compact ?? false) ? ' phero--compact' : '' }}">
  @if (! empty($hero))<div class="phero__bg">{{ Front::media($hero, '', 1600, '', true) }}</div>@endif
  <div class="wrap phero__in">
    <nav class="crumbs" aria-label="{{ $T['crumbsAria'] }}"><ol>
      <li><a href="{{ Front::url() }}">{{ $T['home'] }}</a></li>
      @foreach ($crumbs as $c)@if ($loop->last)<li aria-current="page">{{ $c['label'] }}</li>@else<li><a href="{{ Front::url($c['href']) }}">{{ $c['label'] }}</a></li>@endif @endforeach
    </ol></nav>
    @if (! empty($eyebrowText))<p class="eyebrow">{{ $eyebrowText }}</p>@endif
    <h1 class="phero__title">{{ $heading }}</h1>
    @if (! empty($lead))<p class="phero__lead">{{ Front::txt($lead) }}</p>@endif
    @if ($ring ?? true)<a class="ring" href="{{ $ringHref ?? Front::url('start-project') }}"><span>{{ $ringText ?? $V['startNow'] }}</span></a>@endif
  </div>
  @if (empty($noSchema))<script type="application/ld+json">{!! \App\Support\Schema::item(\App\Support\Schema::breadcrumb($crumbs)) !!}</script>@endif
</section>
