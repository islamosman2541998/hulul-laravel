@php($B = $V['blog'])
<div class="share">
      <p class="share__h">{{ $B['share'] }}</p>
      <ul class="share__list">
        @foreach (['whatsapp' => 'WhatsApp', 'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'x' => 'X'] as $net => $label)<li><a href="#" class="share__btn" data-share="{{ $net }}" target="_blank" rel="noopener" aria-label="{{ $label }}">{{ Icon::get($net) }}</a></li>
        @endforeach
        <li><button type="button" class="share__btn" data-copy data-copied="{{ $B['copied'] }}" aria-label="{{ $B['copy'] }}">{{ Icon::get('link') }}</button></li>
      </ul>
      <p class="share__note" role="status" aria-live="polite" data-copy-note></p>
    </div>
