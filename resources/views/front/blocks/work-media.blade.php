{{-- One media item on the work page (spec 4.6). $it from Project::mediaItems(); $at (its place in that list) and
     $cols when it sits in the side-by-side grid, where a picture opens the viewer at itself. --}}
@php
  $at = $at ?? null;
  $sizes = match ($cols ?? 0) {
      1 => '(max-width: 640px) 100vw, 560px',
      2 => '(max-width: 640px) 50vw, 380px',
      3 => '(max-width: 999px) 50vw, 400px',
      4 => '(max-width: 640px) 50vw, (max-width: 999px) 33vw, 300px',
      default => '(max-width: 1240px) 100vw, 1200px',
  };
  $f = $it['files']; $d = $it['data'];
  $cap = \App\Models\Project::txt($d['caption'] ?? null);
  $VW = $T['viewer'];
@endphp
@switch($it['type'])
  @case('image')
    @php($img = Front::media($f['file'], \App\Models\Project::txt($d['alt'] ?? null) ?: $p->title, 1600, '', false, $sizes))
    <figure class="wmedia wmedia--image">@if ($at !== null)<a class="wmedia__open" href="{{ Front::mediaSet($f['file'], 1600)['src'] }}" data-work-open="{{ $p->slug }}" data-work-at="{{ $at }}" data-work-stay>{{ $img }}</a>@else{{ $img }}@endif @if ($cap)<figcaption>{{ $cap }}</figcaption>@endif</figure>
    @break
  @case('video')
    <figure class="wmedia wmedia--video"><video src="{{ $f['file']->getUrl() }}" @isset($f['poster']) poster="{{ Front::mediaSet($f['poster'], 1600)['src'] }}" @endisset controls playsinline preload="none"></video>@if ($cap)<figcaption>{{ $cap }}</figcaption>@endif</figure>
    @break
  @case('embed')
    @php($e = \App\Models\Project::embed($d['url'] ?? ''))
    @if ($e)<figure class="wmedia wmedia--embed"><div class="wmedia__embed" data-embed="{{ $e['src'] }}" @if ($e['thumb']) style="background-image:url('{{ $e['thumb'] }}')" @endif><a class="wmedia__play" href="{{ $d['url'] }}" target="_blank" rel="noopener" aria-label="{{ $VW['play'] }}">{{ Icon::get('play') }}</a></div>@if ($cap)<figcaption>{{ $cap }}</figcaption>@endif</figure>@endif
    @break
  @case('pdf')
    @php($title = \App\Models\Project::txt($d['title'] ?? null) ?: $f['file']->name)
    <figure class="wmedia wmedia--pdf">
      <iframe src="{{ $f['file']->getUrl() }}#view=FitH" title="{{ $title }}" loading="lazy"></iframe>
      <figcaption><span>{{ Icon::get('doc') }} {{ $title }}</span><a class="tlink" href="{{ $f['file']->getUrl() }}" download>{{ $VW['download'] }}</a></figcaption>
    </figure>
    @break
  @case('website')
    <figure class="wmedia wmedia--site">
      <div class="wsite">
        <div class="wsite__browser"><div class="wsite__bar" aria-hidden="true"><i></i><i></i><i></i><span>{{ $p->domain() }}</span></div><div class="wsite__scroll" tabindex="0">{{ Front::media($f['file'], $cap ?: $p->title, 1600, '', false, '(max-width: 1240px) 100vw, 900px') }}</div></div>
        @isset($f['mobile'])<div class="wsite__phone" aria-label="{{ $VW['mobile'] }}"><div class="wsite__scroll" tabindex="0">{{ Front::media($f['mobile'], '', 400, '', false, '300px') }}</div></div>@endisset
      </div>
      @if ($cap)<figcaption>{{ $cap }}</figcaption>@endif
    </figure>
    @break
@endswitch
