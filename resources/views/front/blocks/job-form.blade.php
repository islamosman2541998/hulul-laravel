{{-- application form: $job (Vacancy|null: an open application), $jobs (open positions, for the choice when $job is null) --}}
@php($J = __('jobs.front'))
@php($F = $T['form'])
@php($opt = '<small class="opt">'.e($J['optional']).'</small>')
<form class="form jform" action="{{ route($lang.'.jobs.apply') }}" method="post" enctype="multipart/form-data" novalidate data-form data-form-name="job_application" data-error="{{ $J['send_error'] }}">
  @csrf
  <div class="form__trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
  @if ($job)
  <input type="hidden" name="vacancy" value="{{ $job->slug }}">
  @elseif ($jobs->isNotEmpty())
  <div class="field"><label for="ja-vacancy">{{ $J['position'] }}</label><select id="ja-vacancy" name="vacancy"><option value="">{{ $J['position_general'] }}</option>@foreach ($jobs as $o)<option value="{{ $o->slug }}">{{ $o->title }}</option>@endforeach</select></div>
  @endif
  <div class="form__row">
    <div class="field"><label for="ja-name">{{ $J['name'] }}</label><input id="ja-name" name="name" autocomplete="name" maxlength="150" required><p class="err" hidden>{{ $J['name_err'] }}</p></div>
    <div class="field"><label for="ja-email">{{ $F['email'] }}</label><input id="ja-email" name="email" type="email" dir="ltr" autocomplete="email" maxlength="255" required><p class="err" hidden>{{ $F['emailErr'] }}</p></div>
  </div>
  <div class="form__row">
    <div class="field"><label for="ja-phone">{{ $F['phone'] }}</label><input id="ja-phone" name="phone" type="tel" dir="ltr" autocomplete="tel" maxlength="40" required><p class="err" hidden>{{ $F['phoneErr'] }}</p></div>
    <div class="field"><label for="ja-city">{{ $J['city'] }} {!! $opt !!}</label><input id="ja-city" name="city" autocomplete="address-level2" maxlength="150"></div>
  </div>
  <div class="form__row">
    <div class="field"><label for="ja-exp">{{ $J['experience'] }} {!! $opt !!}</label><input id="ja-exp" name="experience_years" type="number" inputmode="numeric" min="0" max="60" placeholder="{{ $J['experience_ph'] }}"></div>
    <div class="field"><label for="ja-salary">{{ $J['salary'] }} {!! $opt !!}</label><input id="ja-salary" name="expected_salary" maxlength="150"></div>
  </div>
  <div class="form__row">
    <div class="field"><label for="ja-linkedin">{{ $J['linkedin'] }} {!! $opt !!}</label><input id="ja-linkedin" name="linkedin_url" type="url" dir="ltr" placeholder="{{ $J['url_ph'] }}" maxlength="500" data-check><p class="err" hidden>{{ $J['url_err'] }}</p></div>
    <div class="field"><label for="ja-portfolio">{{ $J['portfolio'] }} {!! $opt !!}</label><input id="ja-portfolio" name="portfolio_url" type="url" dir="ltr" placeholder="{{ $J['url_ph'] }}" maxlength="500" data-check><p class="err" hidden>{{ $J['url_err'] }}</p></div>
  </div>
  <div class="field"><label for="ja-message">{{ $J['message'] }} {!! $opt !!}</label><textarea id="ja-message" name="message" rows="4" maxlength="5000" placeholder="{{ $J['message_ph'] }}"></textarea></div>
  <div class="field">
    <span class="field__label" id="ja-cv-label">{{ $J['cv'] }}</span>
    <label class="file" data-file>
      <input id="ja-cv" name="cv" type="file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" data-max="{{ \App\Http\Requests\StoreJobApplicationRequest::CV_MAX_KB * 1024 }}" aria-labelledby="ja-cv-label" aria-describedby="ja-cv-hint" required>
      <span class="file__btn">{{ Icon::get('doc', 'i file__ic') }}{{ $J['cv_choose'] }}</span>
      <span class="file__name" id="ja-cv-hint" data-file-name>{{ $J['cv_hint'] }}</span>
    </label>
    <p class="err" hidden>{{ $J['cv_err'] }}</p>
  </div>
  <label class="form__consent"><input type="checkbox" name="consent" value="1" required><span>{{ $lang === 'ar' ? 'أوافق على' : 'I agree to the' }} <a href="{{ Front::url('privacy') }}">{{ __('front_forms.privacy') }}</a></span></label>
  <p class="err" hidden data-consent-err>{{ __('front_forms.consent_required') }}</p>
  @if (config('services.turnstile.site_key'))<div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>@endif
  <button type="submit" class="pill pill--gold">{{ $J['send'] }}</button>
  <div class="done" hidden tabindex="-1" data-done><strong>{{ $J['done_title'] }}</strong><p>{{ $J['done_text'] }}</p></div>
</form>
