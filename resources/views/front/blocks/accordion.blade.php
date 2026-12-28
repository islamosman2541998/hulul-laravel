{{-- $items: [id, t, d (html)], $open (default 0) --}}
<div class="acc" data-acc>
  @foreach ($items as $i => $it)<div class="acc__item{{ $i === ($open ?? 0) ? ' is-open' : '' }}">
    <h3><button type="button" class="acc__btn" aria-expanded="{{ $i === ($open ?? 0) ? 'true' : 'false' }}" aria-controls="acc-{{ $it['id'] }}"><span class="acc__n">{{ $i + 1 }}</span><span class="acc__t">{{ $it['t'] }}</span><span class="acc__ic">{{ Icon::get('plus') }}</span></button></h3>
    <div class="acc__panel" id="acc-{{ $it['id'] }}"@if ($i !== ($open ?? 0)) hidden @endif><div>@foreach ((array) $it['d'] as $para)<p>{{ Front::txt($para) }}</p>@endforeach</div></div>
  </div>@endforeach
</div>
