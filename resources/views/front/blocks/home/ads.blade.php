{{-- Ad campaign numbers (home 2027 brief): six large gold numbers, 3 by 2 on a navy band, counting up when the section shows. --}}
@php
  $AD = $home->ads;
  $items = array_values(array_filter($AD['items'] ?? [], fn ($n) => is_numeric($n['value'] ?? null)));
@endphp
@if ($items)
<section class="ads sec" id="ad-numbers" aria-labelledby="ads-h">
  <div class="wrap">
    <div class="ads__box">
      <div class="head head--center">
        @if (filled($eyebrow = Front::tr($AD['eyebrow'] ?? '')))<p class="eyebrow">{{ $eyebrow }}</p>@endif
        <h2 class="h2" id="ads-h">{{ Front::tr($AD['title'] ?? '') }}</h2>
      </div>
      <dl class="ads__grid">
        @foreach ($items as $n)
        @php
          $value = (string) $n['value'];
          $decimals = str_contains($value, '.') ? strlen(substr(strrchr($value, '.'), 1)) : 0;
        @endphp
        <div class="ads__item"><dt>{{ Front::tr($n['label'] ?? '') }}</dt><dd><span class="ads__num" dir="ltr" data-count="{{ $value }}" data-decimals="{{ $decimals }}" data-prefix="{{ $n['prefix'] ?? '' }}" data-suffix="{{ $n['suffix'] ?? '' }}">{{ $n['prefix'] ?? '' }}{{ number_format((float) $value, $decimals) }}{{ $n['suffix'] ?? '' }}</span></dd></div>
        @endforeach
      </dl>
      @if (filled($note = Front::tr($AD['note'] ?? '')))<p class="ads__note">{{ Front::txt($note) }}</p>@endif
    </div>
  </div>
</section>
@endif
