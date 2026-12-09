@php($welcome = app(\App\Settings\LoginSettings::class)->text('welcome'))
@if (filled($welcome))
    <p class="hl-login-welcome">{{ $welcome }}</p>
@endif
