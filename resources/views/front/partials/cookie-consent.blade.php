<section class="cookie-consent" role="dialog" aria-modal="false" aria-label="{{ __('marketing.title') }}" data-consent-banner hidden>
  <div class="cookie-consent__copy">
    <strong>{{ __('marketing.title') }}</strong>
    <p>{{ __('marketing.description') }} <a href="{{ Front::url('privacy') }}">{{ __('marketing.policy') }}</a></p>
  </div>
  <div class="cookie-consent__actions">
    <button type="button" class="pill pill--ghost" data-consent-reject>{{ __('marketing.reject') }}</button>
    <button type="button" class="pill pill--gold" data-consent-accept>{{ __('marketing.accept') }}</button>
  </div>
</section>
