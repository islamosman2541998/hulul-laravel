{{-- Optional blocks of the work page (spec 4.7). $b = ['type' => ..., 'data' => [...]] --}}
@php($d = $b['data'] ?? []) @php($VW = $T['viewer'])
@switch($b['type'] ?? null)
  @case('kpis')
    <div class="wextra wextra--kpis"><h3 class="wextra__h">{{ $VW['kpis'] }}</h3><dl class="wkpis">
      @foreach ((array) ($d['items'] ?? []) as $k)<div><dd><span class="num" data-count="{{ (int) ($k['value'] ?? 0) }}" data-prefix="{{ $k['prefix'] ?? '' }}" data-suffix="{{ $k['suffix'] ?? '' }}">{{ $k['prefix'] ?? '' }}{{ number_format((int) ($k['value'] ?? 0)) }}{{ $k['suffix'] ?? '' }}</span></dd><dt>{{ Front::tr($k['label'] ?? '') }}</dt></div>@endforeach
    </dl></div>
    @break
  @case('palette')
    <div class="wextra wextra--palette"><h3 class="wextra__h">{{ $VW['palette'] }}</h3>
      <ul class="wpalette">@foreach ((array) ($d['colors'] ?? []) as $c)@php($hex = is_array($c) ? ($c['hex'] ?? '') : $c)<li><span style="background: {{ $hex }}"></span><code>{{ $hex }}</code></li>@endforeach</ul>
      @if (! empty($d['fonts']))<ul class="wfonts">@foreach ($d['fonts'] as $font)<li><strong>{{ $font['name'] ?? '' }}</strong>@if (! empty($font['sample']))<span>{{ $font['sample'] }}</span>@endif</li>@endforeach</ul>@endif
    </div>
    @break
  @case('before_after')
    @php($files = $p->getMedia('blocks')->filter(fn ($m) => $m->getCustomProperty('item') === ($d['uid'] ?? null))->keyBy(fn ($m) => $m->getCustomProperty('field')))
    @if (isset($files['before'], $files['after']))
    <div class="wextra wextra--ba">@if ($t = Front::tr($d['title'] ?? ''))<h3 class="wextra__h">{{ $t }}</h3>@endif
      <div class="wba"><figure>{{ Front::media($files['before'], $VW['before'], 1200) }}<figcaption>{{ $VW['before'] }}</figcaption></figure><figure>{{ Front::media($files['after'], $VW['after'], 1200) }}<figcaption>{{ $VW['after'] }}</figcaption></figure></div>
    </div>
    @endif
    @break
  @case('quote')
    @php($t = ! empty($d['testimonial_id']) ? Content::testimonials()->firstWhere('id', (int) $d['testimonial_id']) : null)
    @php($text = $t ? $t->quote : Front::tr($d['text'] ?? ''))
    @if ($text)<figure class="wextra wquote"><span aria-hidden="true">{{ Icon::get('quote') }}</span><blockquote>{{ $text }}</blockquote><figcaption><strong>{{ $t ? $t->client_name : ($d['name'] ?? '') }}</strong>@if ($role = $t ? $t->role : ($d['role'] ?? null))<span>{{ $role }}</span>@endif</figcaption></figure>@endif
    @break
  @case('text')
    <div class="wextra wextra--text">@if ($t = Front::tr($d['title'] ?? ''))<h3 class="wextra__h">{{ $t }}</h3>@endif<div class="prose">{{ Front::safeHtml(Front::tr($d['body'] ?? '')) }}</div></div>
    @break
@endswitch
