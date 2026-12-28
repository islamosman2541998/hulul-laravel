{{-- Work card (spec 4.3): always 3:4; the cover is drawn by its mode. A link to the work page, opened in the viewer by JS. --}}
@php
  $svc = $w->services->first();
  $svcName = $svc ? (Content::service($svc->slug)?->name ?? $svc->name) : '';
  $mode = $w->coverMode();
  $counts = $w->mediaCounts();
  $VW = $T['viewer'];
  $focus = ($w->cover_focus ?? 50).'% 50%';
  $video = $w->getFirstMedia('cover_video');
  $poster = $w->getFirstMedia('cover_poster');
  $posterSrc = $poster ? Front::mediaSet($poster, 800)['src'] : null;
  $embedItem = $w->type === 'video' ? $w->mediaItems()->firstWhere('type', 'embed') : null;
  $embed = $embedItem ? \App\Models\Project::embed($embedItem['data']['url'] ?? '') : null;
  $cardMode = $embed && ! in_array($mode, ['video_crop', 'video_blur'], true) ? 'video_embed' : $mode;
  $embedSrc = $embed ? $embed['src'].($embed['provider'] === 'youtube'
      ? '&mute=1&controls=0&playsinline=1&loop=1&playlist='.$embed['id']
      : '&muted=1&background=1&loop=1') : null;
  $portraitEmbed = $embed && $embed['provider'] === 'youtube';
  $countIcons = ['image' => 'image', 'video' => 'film', 'pdf' => 'doc', 'website' => 'site'];
@endphp
@php($homeExtra = isset($featuredIds) && ! $featuredIds->has($w->id))
<li class="wcard wcard--{{ $cardMode }}{{ $homeExtra ? ' is-out' : '' }}" data-services="{{ $w->services->pluck('slug')->join(' ') }}" @if (isset($featuredIds) && ! $homeExtra) data-featured @endif style="--n:{{ $i }}">
    <a class="wcard__btn" href="{{ Front::url('work/'.$w->slug) }}" data-work-open="{{ $w->slug }}" aria-haspopup="dialog">
      <span class="wcard__media">
        @switch($cardMode)
          @case('website')
            {{ Front::media($w->getFirstMedia('cover_screenshot'), '', 800, 'wcard__shot', false, '(max-width: 800px) 100vw, 400px') }}
            @break
          @case('video_crop')
            <video data-src="{{ $video->getUrl() }}"@if ($posterSrc) poster="{{ $posterSrc }}"@endif muted playsinline loop preload="none" aria-hidden="true" data-card-video style="object-position: {{ $focus }}"></video>
            @break
          @case('video_blur')
            @if ($posterSrc)<img class="wcard__fill" src="{{ $posterSrc }}" {{ Front::imageDimensions($posterSrc) }} alt="" loading="lazy" decoding="async">@endif
            <video class="wcard__fit" data-src="{{ $video->getUrl() }}"@if ($posterSrc) poster="{{ $posterSrc }}"@endif muted playsinline loop preload="none" aria-hidden="true" data-card-video></video>
            @break
          @case('video_embed')
            {{ Front::media($w->coverImage(), '', 800, $portraitEmbed ? 'wcard__poster' : 'wcard__fill', false, '(max-width: 800px) 100vw, 400px') }}
            <iframe class="wcard__embed{{ $portraitEmbed ? ' wcard__embed--portrait' : '' }}" data-card-embed data-src="{{ $embedSrc }}" title="{{ $w->title }}" allow="autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" tabindex="-1" aria-hidden="true"></iframe>
            @break
          @case('brand_logo')
            <span class="wcard__logo" style="background: {{ $w->brand_color ?: '#14056B' }}">{{ Front::media($w->getFirstMedia('client_logo'), '', 800) }}</span>
            @break
          @default
            {{ Front::media($w->coverImage(), '', 800, '', false, '(max-width: 800px) 100vw, 400px', 'object-position: '.$focus) }}
        @endswitch
      </span>
      @if ($mode === 'website')<span class="wcard__bar" aria-hidden="true"><i></i><i></i><i></i><span>{{ $w->domain() }}</span></span>@endif
      <span class="wcard__shade" aria-hidden="true"></span>
      <span class="wcard__chips">
        <span class="wcard__type">{{ $T['workTypes'][$w->type] ?? '' }}</span>
        @foreach ($counts as $kind => $n)@if (isset($countIcons[$kind]))<span class="wcard__count" title="{{ trans_choice('front.T.viewer.count.'.$kind, $n, ['n' => $n]) }}">{{ Icon::get($countIcons[$kind]) }}<span aria-hidden="true">{{ $n }}</span><span class="sr-only">{{ trans_choice('front.T.viewer.count.'.$kind, $n, ['n' => $n]) }}</span></span>@endif @endforeach
      </span>
      <span class="wcard__meta">
        <span class="wcard__cat">{{ $svcName }}</span>
        <span class="wcard__title">{{ $w->title }}</span>
      </span>
      <span class="wcard__go" aria-hidden="true">{{ Icon::get($w->type === 'video' || in_array($mode, ['video_crop', 'video_blur'], true) ? 'play' : 'arrowUp') }}</span>
    </a>
    @if ($w->type === 'website' && $w->website_url)<a class="wcard__visit" href="{{ $w->website_url }}" target="_blank" rel="noopener">{{ $VW['visit'] }} <span aria-hidden="true">↗</span></a>@endif
  </li>
