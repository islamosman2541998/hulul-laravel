{{-- Live preview of the login page inside the settings form --}}
@php
    $look = \App\Support\LoginAppearance::make($s ?? []);
    $locale = app()->getLocale();
    $pick = fn ($field) => filled($s[$field][$locale] ?? null) ? $s[$field][$locale] : ($s[$field][$locale === 'ar' ? 'en' : 'ar'] ?? '');
    $logo = $look['logo'] ?? asset('assets/img/brand/logo-navy.svg');
@endphp
<div class="hl-prev" style="{{ $look['vars'] }}">
    <div class="hl-prev__bg">
        @if ($look['video'])
            <video src="{{ $look['video'] }}" autoplay muted loop playsinline></video>
        @endif
    </div>
    <div class="hl-prev__stage">
        <div class="hl-prev__card">
            <img class="hl-prev__logo" src="{{ $logo }}" alt="">
            <strong class="hl-prev__title">{{ $pick('title') ?: __('filament-panels::auth/pages/login.heading') }}</strong>
            @if (filled($pick('subtitle')))
                <span class="hl-prev__sub">{{ $pick('subtitle') }}</span>
            @endif
            @if (filled($pick('welcome')))
                <span class="hl-prev__welcome">{{ $pick('welcome') }}</span>
            @endif
            <span class="hl-prev__input"></span>
            <span class="hl-prev__input"></span>
            <span class="hl-prev__btn"></span>
        </div>
    </div>
</div>
<style>
    .hl-prev { position: relative; isolation: isolate; aspect-ratio: 4 / 3.2; border-radius: 14px; overflow: hidden; box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .08); }
    .hl-prev__bg { position: absolute; inset: calc(var(--hl-bg-blur) * -1); z-index: -2; background: var(--hl-bg); background-size: cover; background-position: center; filter: blur(calc(var(--hl-bg-blur) / 2)); }
    .hl-prev__bg video { width: 100%; height: 100%; object-fit: cover; display: block; }
    .hl-prev::after { content: ""; position: absolute; inset: 0; z-index: -1; background: var(--hl-overlay); }
    .hl-prev__stage { position: absolute; inset: 0; display: flex; align-items: center; justify-content: var(--hl-justify); padding: 0 6%; }
    .hl-prev__card { width: calc(var(--hl-card-width) * .5); max-width: 78%; display: grid; gap: 7px; justify-items: center; padding: 18px 16px; background: var(--hl-card); -webkit-backdrop-filter: blur(calc(var(--hl-card-blur) / 2)); backdrop-filter: blur(calc(var(--hl-card-blur) / 2)); border-radius: calc(var(--hl-card-radius) / 2); box-shadow: var(--hl-card-shadow); color: #0b0340; text-align: center; }
    .dark .hl-prev__card { background: var(--hl-card-dark); color: #f8fafc; }
    .hl-prev__logo { height: 18px; width: auto; margin-bottom: 4px; }
    .dark .hl-prev__logo { filter: brightness(0) invert(1); }
    .hl-prev__title { font-size: .82rem; line-height: 1.4; }
    .hl-prev__sub { font-size: .66rem; opacity: .7; line-height: 1.5; }
    .hl-prev__welcome { font-size: .62rem; padding: 6px 8px; border-radius: 8px; background: rgba(242, 191, 4, .15); line-height: 1.5; }
    .hl-prev__input { width: 100%; height: 16px; border-radius: 6px; background: rgba(127, 127, 160, .18); }
    .hl-prev__btn { width: 100%; height: 18px; border-radius: 6px; background: #F2BF04; margin-top: 2px; }
</style>
