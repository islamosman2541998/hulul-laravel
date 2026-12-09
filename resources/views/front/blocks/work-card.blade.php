@php
  $svc = collect($C['services'])->firstWhere('slug', $w['svc']);
  $isVideo = $w['type'] === 'video';
  $parts = $isVideo ? explode('/', $w['src']) : [];
  $full = $isVideo ? $w['src'] : Front::px($w['img'], 1920);
@endphp
<li class="wcard" data-cat="{{ $w['cat'] }}" style="--n:{{ $i }}">
    <button type="button" class="wcard__btn" data-open="{{ $w['type'] }}" data-src="{{ $full }}" data-title="{{ $w['title'] }}">
      <span class="wcard__media">@if ($isVideo)<video data-src="{{ $w['src'] }}" poster="{{ asset('assets/img/work/posters/'.$parts[count($parts) - 2].'.jpg') }}" muted playsinline loop preload="none" aria-hidden="true" data-card-video></video>@else{{ Front::img($w['img'], '', 900) }}@endif</span>
      <span class="wcard__shade" aria-hidden="true"></span>
      <span class="wcard__meta">
        <span class="wcard__cat">{{ $svc['name'] }}@if ($isVideo) · {{ $T['work']['video'] }}@endif</span>
        <span class="wcard__title">{{ $w['title'] }}</span>
      </span>
      <span class="wcard__go" aria-hidden="true">{{ Icon::get($isVideo ? 'play' : 'arrowUp') }}</span>
    </button>
  </li>
