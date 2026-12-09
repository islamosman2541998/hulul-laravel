{{-- Live preview of the work card (spec 4.8), in black and white and in color. Self-contained styles. --}}
@php
  $s = $state;
  $labels = ['image' => __('admin.projects.items.image'), 'video' => __('admin.projects.items.video'), 'pdf' => 'PDF', 'website' => __('admin.projects.items.website')];
  $mode = $s['mode'];
  $hasMedia = match ($mode) {
      'website' => (bool) $s['screenshot'],
      'video_crop', 'video_blur' => (bool) ($s['video'] || $s['poster']),
      'brand_logo' => (bool) $s['logo'],
      default => (bool) $s['image'],
  };
@endphp
<style>
  .hp-wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .hp-card { position: relative; aspect-ratio: 3 / 4; overflow: hidden; border-radius: 10px; background: #0B0340; color: #F8FAFC; font-size: 11px; isolation: isolate; }
  .hp-media, .hp-media img, .hp-media video { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .hp-bw .hp-media img, .hp-bw .hp-media video, .hp-bw .hp-media .hp-logo { filter: grayscale(1) contrast(1.08); }
  .hp-site { position: absolute; inset: 0; overflow: hidden; }
  .hp-site img { position: absolute; inset: 22px 0 auto; width: 100%; height: auto; object-fit: initial; }
  .hp-bar { position: absolute; top: 0; inset-inline: 0; height: 22px; background: #1d1660; display: flex; align-items: center; gap: 4px; padding: 0 8px; z-index: 2; }
  .hp-bar i { width: 6px; height: 6px; border-radius: 50%; background: rgba(255,255,255,.35); }
  .hp-bar span { margin-inline-start: 6px; background: rgba(255,255,255,.12); border-radius: 8px; padding: 1px 8px; font-size: 9px; direction: ltr; }
  .hp-blur { filter: blur(14px) brightness(.7); transform: scale(1.2); }
  .hp-fit { object-fit: contain !important; }
  .hp-logo { position: absolute; inset: 0; display: grid; place-items: center; }
  .hp-logo img { position: static; width: 55%; height: auto; max-height: 45%; object-fit: contain; }
  .hp-shade { position: absolute; inset: 0; background: linear-gradient(to top, rgba(7,1,43,.92) 0%, rgba(7,1,43,.1) 55%, transparent); z-index: 1; }
  .hp-type { position: absolute; top: 30px; inset-inline-start: 8px; z-index: 3; background: rgba(7,1,43,.75); border: 1px solid rgba(255,255,255,.25); border-radius: 20px; padding: 2px 8px; font-size: 10px; }
  .hp-card:not(.hp-site-card) .hp-type { top: 8px; }
  .hp-counts { position: absolute; top: 30px; inset-inline-end: 8px; z-index: 3; display: flex; gap: 4px; }
  .hp-card:not(.hp-site-card) .hp-counts { top: 8px; }
  .hp-counts span { background: rgba(7,1,43,.75); border-radius: 20px; padding: 2px 6px; font-size: 9px; }
  .hp-meta { position: absolute; inset-inline: 10px; bottom: 10px; z-index: 3; display: grid; gap: 2px; }
  .hp-meta strong { font-size: 12px; line-height: 1.35; }
  .hp-visit { justify-self: start; margin-top: 4px; background: #F2BF04; color: #0B0340; border-radius: 20px; padding: 2px 8px; font-size: 9px; font-weight: 600; }
  .hp-empty { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; padding: 12px; color: rgba(255,255,255,.55); font-size: 11px; }
  .hp-cap { text-align: center; font-size: 11px; opacity: .7; margin-top: 4px; }
</style>
<div class="hp-wrap">
  @foreach (['hp-bw' => __('admin.projects.preview_bw'), 'hp-color' => __('admin.projects.preview_color')] as $cls => $cap)
    <div>
      <div class="hp-card {{ $cls }} {{ $mode === 'website' ? 'hp-site-card' : '' }}">
        <div class="hp-media">
          @if (! $hasMedia)
            <div class="hp-empty">{{ __('admin.projects.preview_empty') }}</div>
          @elseif ($mode === 'website')
            <div class="hp-site"><img src="{{ $s['screenshot'] }}" alt=""></div>
          @elseif ($mode === 'video_blur')
            <img class="hp-blur" src="{{ $s['poster'] }}" alt="">
            @if ($s['video'])<video class="hp-fit" src="{{ $s['video'] }}" poster="{{ $s['poster'] }}" muted autoplay loop playsinline></video>@else<img class="hp-fit" src="{{ $s['poster'] }}" alt="">@endif
          @elseif ($mode === 'video_crop')
            @if ($s['video'])<video src="{{ $s['video'] }}" poster="{{ $s['poster'] }}" muted autoplay loop playsinline style="object-position: {{ $s['focus'] }}% 50%"></video>@else<img src="{{ $s['poster'] }}" alt="" style="object-position: {{ $s['focus'] }}% 50%">@endif
          @elseif ($mode === 'brand_logo')
            <div class="hp-logo" style="background: {{ $s['color'] }}"><img src="{{ $s['logo'] }}" alt=""></div>
          @else
            <img src="{{ $s['image'] }}" alt="" style="object-position: {{ $s['focus'] }}% 50%">
          @endif
        </div>
        @if ($mode === 'website')<div class="hp-bar"><i></i><i></i><i></i><span>{{ $s['domain'] ?: 'example.com' }}</span></div>@endif
        <div class="hp-shade"></div>
        @if ($s['type'])<span class="hp-type">{{ __('front.T.workTypes.'.$s['type']) }}</span>@endif
        @if ($s['counts'])<span class="hp-counts">@foreach ($s['counts'] as $k => $n)@if (isset($labels[$k]))<span>{{ $n }} {{ $labels[$k] }}</span>@endif @endforeach</span>@endif
        <div class="hp-meta">
          <strong>{{ $s['title'] ?: __('admin.projects.title') }}</strong>
          @if ($s['type'] === 'website' && $s['domain'])<span class="hp-visit">{{ __('front.T.viewer.visit') }} ↗</span>@endif
        </div>
      </div>
      <div class="hp-cap">{{ $cap }}</div>
    </div>
  @endforeach
</div>
