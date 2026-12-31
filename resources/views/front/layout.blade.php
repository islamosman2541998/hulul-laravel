@php
  $tracking = app(\App\Settings\TrackingSettings::class);
  $scripts = app(\App\Settings\ScriptsSettings::class);
  $accepted = preg_match('/(?:^|;\s*)hulul_tracking_consent=accepted(?:;|$)/', (string) request()->header('Cookie')) === 1;
  $marketingAllowed = ! Front::$preview && (! $tracking->cookie_banner_enabled || $accepted);
  $googleTracking = $tracking->enabled('gtm') || $tracking->enabled('ga4') || $tracking->enabled('google_ads');
  $isHome = ($cls ?? '') === 'home';
@endphp
<!doctype html>
<html lang="{{ $T['lang'] }}" dir="{{ $T['dir'] }}">
<head>
@if ($googleTracking)
@php($consentState = $marketingAllowed ? 'granted' : 'denied')
{{-- the value must not be HTML-escaped: &#039; here is a JavaScript error that stops gtag (GA4 / Google Ads) completely --}}
<script>
window.dataLayer=window.dataLayer||[];
function gtag(){dataLayer.push(arguments)}
gtag('consent','default',{
  ad_storage:'{{ $consentState }}',
  ad_user_data:'{{ $consentState }}',
  ad_personalization:'{{ $consentState }}',
  analytics_storage:'{{ $consentState }}'
});
</script>
@endif
@if ($marketingAllowed){!! $scripts->code('head_start') !!}@endif
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
{{-- every page: the body and heading fonts load with the stylesheet, so the text does not jump when they arrive (CLS) --}}
@foreach (['Bold', 'Light'] as $weight)
<link rel="preload" href="{{ asset('assets/fonts/'.($lang === 'ar' ? 'HacenTunisia' : 'MyriadPro').'-'.$weight.'.woff2') }}" as="font" type="font/woff2" crossorigin>
@endforeach
@if ($isHome)
{{-- home: its slim stylesheet goes inside the page, so the first paint does not wait for another request --}}
@if ($homeCss = Front::inlineCss('assets/css/main.css', 'assets/css/home.min.css'))
<style>{{ $homeCss }}</style>
@else
<link rel="stylesheet" href="{{ Front::asset('assets/css/main.css') }}">
@endif
@else
<link rel="stylesheet" href="{{ Front::asset('assets/css/main.css') }}">
<link rel="stylesheet" href="{{ Front::asset('assets/css/notyf.min.css') }}">
<link rel="preconnect" href="https://images.pexels.com">
@endif
@include('front.partials.seo')
<link rel="alternate" type="application/rss+xml" title="{{ $V['blog']['feedTitle'] }}" href="{{ Front::url('feed') }}">
@if ($marketingAllowed)
@include('front.partials.tracking-tags')
{!! $seo->model?->marketing_head_script !!}
@endif
@stack('head')
@if ($marketingAllowed){!! $scripts->code('head_end') !!}@endif
</head>
<body class="{{ $cls ?? '' }}">
@if ($marketingAllowed && $tracking->enabled('gtm'))
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ rawurlencode($tracking->id('gtm')) }}" height="0" width="0" style="display:none;visibility:hidden" title="Google Tag Manager"></iframe></noscript>
@endif
@if ($marketingAllowed){!! $scripts->code('body_start') !!}@endif
@if (Front::$preview)<div style="position:fixed;inset-inline:0;bottom:0;z-index:9999;background:#F2BF04;color:#0B0340;text-align:center;font:600 14px/1 sans-serif;padding:8px">{{ $lang === 'ar' ? 'معاينة: الصفحة دي مش ظاهرة للزوار بالشكل ده' : 'Preview: visitors do not see this page like this' }}</div>@endif
@include('front.partials.header')
<main id="main">
@yield('body')
</main>
@include('front.partials.footer')
@if ($tracking->cookie_banner_enabled && ! Front::$preview)
@include('front.partials.cookie-consent')
@endif
@include('front.partials.chatbot')
<script>window.hululTrackingConfig={{ \Illuminate\Support\Js::from([
  'active' => $marketingAllowed,
  'consentRequired' => $tracking->cookie_banner_enabled,
  'platforms' => $tracking->platforms,
  'googleAdsLeadLabel' => $tracking->google_ads_lead_label,
  'googleAdsWhatsappLabel' => $tracking->google_ads_whatsapp_label,
  'xLeadEventId' => $tracking->x_lead_event_id,
  'xContactEventId' => $tracking->x_contact_event_id,
  'linkedinLeadConversionId' => $tracking->linkedin_lead_conversion_id,
  'linkedinContactConversionId' => $tracking->linkedin_contact_conversion_id,
]) }};</script>
@unless ($isHome)
@if (config('services.turnstile.site_key'))<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endif
<script src="{{ Front::asset('assets/js/notyf.min.js') }}" defer></script>
@endunless
<script src="{{ Front::optimizedAsset('assets/js/tracking.js', 'assets/js/tracking.min.js') }}" defer></script>
<script src="{{ Front::optimizedAsset('assets/js/main.js', 'assets/js/main.min.js') }}" defer></script>
@stack('scripts')
@if ($marketingAllowed)
{!! $seo->model?->marketing_body_script !!}
{!! $scripts->code('body_end') !!}
@endif
</body>
</html>
