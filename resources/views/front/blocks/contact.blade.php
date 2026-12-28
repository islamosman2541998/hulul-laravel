@php($K = $T['contact'])
@php($F = $T['form'])
{{-- the start-project page reuses this exact form, posting to its own route.
     The form comes first, so on phones it shows right under the hero; on laptops the text stays in the first column --}}
@php($id = $formId ?? 'cf')
<section class="contact sec" id="contact" aria-labelledby="contact-h">
  <div class="wrap split split--form">
    <form class="form" action="{{ $formAction ?? route($lang.'.contact.submit') }}" method="post" novalidate data-form data-form-name="{{ $formName ?? 'contact' }}" data-error="{{ __('front_forms.send_error') }}"@if (Content::page('thanks')?->isPublic()) data-thanks="{{ Front::url('thank-you') }}"@endif>
      @csrf
      <div class="form__trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="form__row">
        <div class="field"><label for="{{ $id }}-name">{{ $F['name'] }}</label><input id="{{ $id }}-name" name="name" autocomplete="name" required><p class="err" hidden>{{ $F['nameErr'] }}</p></div>
        <div class="field"><label for="{{ $id }}-company">{{ $F['company'] }}</label><input id="{{ $id }}-company" name="company" autocomplete="organization"></div>
      </div>
      <div class="form__row">
        <div class="field"><label for="{{ $id }}-email">{{ $F['email'] }}</label><input id="{{ $id }}-email" name="email" type="email" dir="ltr" autocomplete="email" data-check><p class="err" hidden>{{ $F['emailErr'] }}</p></div>
        <div class="field"><label for="{{ $id }}-phone">{{ $F['phone'] }}</label><input id="{{ $id }}-phone" name="phone" type="tel" dir="ltr" autocomplete="tel" required><p class="err" hidden>{{ $F['phoneErr'] }}</p></div>
      </div>
      <div class="field"><label for="{{ $id }}-svc">{{ $F['service'] }}</label><select id="{{ $id }}-svc" name="service"><option value="">{{ $F['choose'] }}</option>@include('front.blocks.service-options')</select><p class="err" hidden>{{ $F['serviceErr'] }}</p></div>
      <div class="field"><label for="{{ $id }}-msg">{{ $F['msg'] }}</label><textarea id="{{ $id }}-msg" name="message" rows="4"></textarea><p class="err" hidden>{{ $F['msg'] }}</p></div>
      <label class="form__consent"><input type="checkbox" name="consent" value="1" required><span>{{ $lang === 'ar' ? 'أوافق على' : 'I agree to the' }} <a href="{{ Front::url('privacy') }}">{{ __('front_forms.privacy') }}</a></span></label>
      <p class="err" hidden data-consent-err>{{ __('front_forms.consent_required') }}</p>
      @if (config('services.turnstile.site_key'))<div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>@endif
      <button class="pill pill--gold" type="submit">{{ $F['send'] }}</button>
      <div class="done" hidden tabindex="-1" data-done><strong>{{ $F['doneT'] }}</strong><p>{{ $F['doneP'] }}</p></div>
    </form>
    <div class="split__aside">
      <p class="eyebrow">{{ $V['eyebrows']['contact'] }}</p>
      <h2 class="h2" id="contact-h">{{ $K['h2'] }}</h2>
      <p>{{ Front::txt($K['p']) }}</p>
      <div class="branches">
        @foreach ($site['branches'] as $b)<div class="branch"><h3>{{ $b['name'][$lang] }}</h3><p>{{ Front::txt($b['address'][$lang]) }}</p>
          <ul><li>@foreach ($b['phones'] as $p)@if (! $loop->first)<span aria-hidden="true"> / </span>@endif<a href="{{ $p['href'] }}" dir="ltr">{{ $p['label'] }}</a>@endforeach</li><li><a href="mailto:{{ $b['email'] }}">{{ $b['email'] }}</a></li><li><a href="{{ $b['whatsapp'] }}" target="_blank" rel="noopener">{{ $K['wa'] }}</a></li></ul></div>@endforeach
      </div>
    </div>
  </div>
</section>
