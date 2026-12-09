{{-- Login page background + card styling (render hook: SIMPLE_LAYOUT_START, Login page only) --}}
@php
    $look = \App\Support\LoginAppearance::fromSettings(app(\App\Settings\LoginSettings::class));
@endphp
<style>
    :root { {!! $look['vars'] !!} }
    body.fi-body { background: var(--hl-bg-fallback); }
    .fi-simple-layout { position: relative; isolation: isolate; }
    .hl-login-bg { position: fixed; inset: 0; z-index: -1; overflow: hidden; pointer-events: none; }
    .hl-login-bg__media { position: absolute; inset: calc(var(--hl-bg-blur) * -2); background: var(--hl-bg); background-size: cover; background-position: center; filter: blur(var(--hl-bg-blur)); }
    .hl-login-bg__media video { width: 100%; height: 100%; object-fit: cover; display: block; }
    .hl-login-bg::after { content: ""; position: absolute; inset: 0; background: var(--hl-overlay); }
    .fi-simple-main-ctn { justify-content: var(--hl-justify); padding-inline: clamp(16px, 6vw, 96px); }
    .fi-simple-main {
        max-width: var(--hl-card-width) !important;
        background: var(--hl-card) !important;
        -webkit-backdrop-filter: blur(var(--hl-card-blur));
        backdrop-filter: blur(var(--hl-card-blur));
        border-radius: var(--hl-card-radius) !important;
        box-shadow: var(--hl-card-shadow) !important;
    }
    .dark .fi-simple-main { background: var(--hl-card-dark) !important; }
    .hl-login-welcome { margin: 0 0 4px; padding: 12px 14px; border-radius: 12px; background: rgba(242, 191, 4, .12); color: inherit; font-size: .9rem; line-height: 1.7; text-align: center; }
    .hl-locale--login { position: fixed; top: 18px; inset-inline-end: 18px; z-index: 5; }
</style>
<div class="hl-login-bg" aria-hidden="true">
    <div class="hl-login-bg__media">
        @if ($look['video'])
            <video src="{{ $look['video'] }}" autoplay muted loop playsinline></video>
        @endif
    </div>
</div>
@include('filament.partials.locale-switcher', ['class' => 'hl-locale--login'])
