{{-- The site chat assistant (on every page once it is switched on in the dashboard). The chat itself lives on the server; chat.js talks to it. --}}
@php($chatbot = app(\App\Support\Chatbot\Chatbot::class))
@if (! Front::$preview && $chatbot->isReady())
@php($chatName = $chatbot->name())
@php($chatWelcome = app(\App\Settings\ChatbotSettings::class)->welcome[$lang] ?? '')
<link rel="stylesheet" href="{{ Front::asset('assets/css/chat.css') }}">
<div class="hchat" data-chat data-config="{{ json_encode([
  'endpoint' => route($lang.'.chat'),
  'leadEndpoint' => route($lang.'.chat.lead'),
  'csrf' => csrf_token(),
  'storageKey' => 'hulul-chat-'.$lang,
  'welcome' => $chatWelcome,
  'typing' => __('chatbot.typing'),
  'network' => __('chatbot.network'),
  'tooFast' => __('chatbot.too_fast'),
  'error' => __('chatbot.error'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
  <button class="hchat__launch" type="button" aria-expanded="false" aria-controls="hchat-panel" data-chat-toggle aria-label="{{ __('chatbot.open', ['name' => $chatName]) }}">
    <img class="hchat__launch-img" src="{{ asset('assets/img/mascots/chat-avatar.webp') }}" alt="" width="192" height="192" decoding="async" loading="lazy" draggable="false">
    <svg class="hchat__launch-x" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
  </button>
  <section class="hchat__panel" id="hchat-panel" role="dialog" aria-label="{{ __('chatbot.open', ['name' => $chatName]) }}" hidden>
    <header class="hchat__head">
      <img class="hchat__avatar" src="{{ asset('assets/img/mascots/chat-avatar.webp') }}" alt="" width="44" height="44" decoding="async" loading="lazy">
      <div class="hchat__who"><strong>{{ $chatName }}</strong><span><i aria-hidden="true"></i>{{ __('chatbot.online') }}</span></div>
      <button class="hchat__icon" type="button" data-chat-reset aria-label="{{ __('chatbot.reset') }}" title="{{ __('chatbot.reset') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.4-5.7M4 4v4h4"/></svg></button>
      <button class="hchat__icon" type="button" data-chat-close aria-label="{{ __('chatbot.close') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
    </header>
    <div class="hchat__log" data-chat-log aria-live="polite"></div>
    <div class="hchat__chips" data-chat-chips>
      @foreach (__('chatbot.suggestions') as $suggestion)<button type="button" data-chat-chip>{{ $suggestion }}</button>@endforeach
    </div>
    <form class="hchat__form" data-chat-form>
      <textarea name="message" rows="1" maxlength="1000" required placeholder="{{ __('chatbot.placeholder') }}" aria-label="{{ __('chatbot.placeholder') }}" dir="auto"></textarea>
      <button type="submit" aria-label="{{ __('chatbot.send') }}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12l16-8-6 16-2.5-6.5z"/></svg></button>
    </form>
  </section>
  <template data-chat-lead>
    <form class="hchat__lead" data-chat-lead-form novalidate>
      <p>{{ __('chatbot.lead_title') }}</p>
      <input name="name" type="text" maxlength="150" required autocomplete="name" placeholder="{{ __('chatbot.lead_name') }}" aria-label="{{ __('chatbot.lead_name') }}">
      <input name="phone" type="tel" maxlength="40" required autocomplete="tel" inputmode="tel" dir="ltr" placeholder="{{ __('chatbot.lead_phone') }}" aria-label="{{ __('chatbot.lead_phone') }}">
      <input class="hchat__hp" name="website" type="text" tabindex="-1" autocomplete="off" aria-hidden="true">
      <button type="submit">{{ __('chatbot.lead_send') }}</button>
      <small>{!! __('chatbot.lead_consent', ['link' => '<a href="'.e(Front::url('privacy')).'" target="_blank" rel="noopener">'.e(__('front_forms.privacy')).'</a>']) !!}</small>
    </form>
  </template>
  <template data-chat-wa>
    <div class="hchat__wa">
      <p>{{ __('chatbot.whatsapp_title') }}</p>
      @foreach ($site['branches'] as $branch)@if ($branch['whatsapp'])<a href="{{ $branch['whatsapp'] }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3z"/></svg>{{ $branch['name'][$lang] }}</a>@endif @endforeach
    </div>
  </template>
</div>
<script src="{{ Front::asset('assets/js/chat.js') }}" defer></script>
@endif
