@php($K = $T['contact'])
@php($F = $T['form'])
@php($id = 'cf')
<section class="contact sec" id="contact" aria-labelledby="contact-h">
  <div class="wrap split">
    <div class="split__aside">
      <p class="eyebrow">{{ $V['eyebrows']['contact'] }}</p>
      <h2 class="h2" id="contact-h">{{ $K['h2'] }}</h2>
      <p>{{ $K['p'] }}</p>
      <div class="branches">
        @foreach ($site['branches'] as $b)<div class="branch"><h3>{{ $b['name'][$lang] }}</h3><p>{{ $b['address'][$lang] }}</p>
          <ul><li>@foreach ($b['phones'] as $p)@if (! $loop->first)<span aria-hidden="true"> / </span>@endif<a href="{{ $p['href'] }}" dir="ltr">{{ $p['label'] }}</a>@endforeach</li><li><a href="mailto:{{ $b['email'] }}">{{ $b['email'] }}</a></li><li><a href="{{ $b['whatsapp'] }}" target="_blank" rel="noopener">{{ $K['wa'] }}</a></li></ul></div>@endforeach
      </div>
    </div>
    <form class="form" novalidate data-form>
      <div class="form__row">
        <div class="field"><label for="{{ $id }}-name">{{ $F['name'] }}</label><input id="{{ $id }}-name" name="name" autocomplete="name" required><p class="err" hidden>{{ $F['nameErr'] }}</p></div>
        <div class="field"><label for="{{ $id }}-company">{{ $F['company'] }}</label><input id="{{ $id }}-company" name="company" autocomplete="organization"></div>
      </div>
      <div class="form__row">
        <div class="field"><label for="{{ $id }}-email">{{ $F['email'] }}</label><input id="{{ $id }}-email" name="email" type="email" dir="ltr" autocomplete="email" required><p class="err" hidden>{{ $F['emailErr'] }}</p></div>
        <div class="field"><label for="{{ $id }}-phone">{{ $F['phone'] }}</label><input id="{{ $id }}-phone" name="phone" type="tel" dir="ltr" autocomplete="tel" required><p class="err" hidden>{{ $F['phoneErr'] }}</p></div>
      </div>
      <div class="field"><label for="{{ $id }}-svc">{{ $F['service'] }}</label><select id="{{ $id }}-svc" name="service" required><option value="">{{ $F['choose'] }}</option>@include('front.blocks.service-options')</select><p class="err" hidden>{{ $F['serviceErr'] }}</p></div>
      <div class="field"><label for="{{ $id }}-msg">{{ $F['msg'] }}</label><textarea id="{{ $id }}-msg" name="message" rows="4"></textarea></div>
      <button class="pill pill--gold" type="submit">{{ $F['send'] }}</button>
      <div class="done" hidden tabindex="-1" data-done><strong>{{ $F['doneT'] }}</strong><p>{{ $F['doneP'] }}</p></div>
    </form>
  </div>
</section>
