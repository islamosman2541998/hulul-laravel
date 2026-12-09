@php
  $svc = $w->services->first();
  $svcName = $svc ? (Content::service($svc->slug)?->name ?? $svc->name) : '';
  $video = $w->getFirstMedia('cover_video');
  $cover = $w->getFirstMedia('cover_image');
  $poster = $w->getFirstMedia('cover_poster');
  $isVideo = (bool) $video;
  $full = $isVideo ? $video->getUrl() : ($cover->hasGeneratedConversion('w1920') ? $cover->getUrl('w1920') : $cover->getUrl());
@endphp
<li class="wcard" data-cat="{{ $svc->work_category ?? 'other' }}" style="--n:{{ $i }}">
    <button type="button" class="wcard__btn" data-open="{{ $isVideo ? 'video' : 'image' }}" data-src="{{ $full }}" data-title="{{ $w->title }}">
      <span class="wcard__media">@if ($isVideo)<video data-src="{{ $video->getUrl() }}"@if ($poster) poster="{{ $poster->getUrl() }}"@endif muted playsinline loop preload="none" aria-hidden="true" data-card-video></video>@else{{ Front::media($cover, '', 960) }}@endif</span>
      <span class="wcard__shade" aria-hidden="true"></span>
      <span class="wcard__meta">
        <span class="wcard__cat">{{ $svcName }}@if ($isVideo) · {{ $T['work']['video'] }}@endif</span>
        <span class="wcard__title">{{ $w->title }}</span>
      </span>
      <span class="wcard__go" aria-hidden="true">{{ Icon::get($isVideo ? 'play' : 'arrowUp') }}</span>
    </button>
  </li>
