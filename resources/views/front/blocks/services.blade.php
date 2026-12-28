{{--
  Services: on laptops a numbered list with a large preview (photo, title, text, link) of the
  service under the pointer; below 1024px the same previews become a two-card slider
  (autoplay, drag and arrows). main.js: [data-svx].
  layout 'cards' (the Services page): all services as plain cards, no slider.
--}}
@php($list = ($services ?? Content::services())->values())
@if ($list->isNotEmpty())
<section class="svcs sec" id="services">
  <div class="wrap">
    @if ($heading ?? true)<div class="head"><p class="eyebrow">{{ $V['eyebrows']['services'] }}</p><h2 class="h2">{{ $T['svc']['h2'] }}</h2><p>{{ Front::txt($T['svc']['p']) }}</p></div>@endif
    @if (($layout ?? 'showcase') === 'cards')
    {{-- the Services page: every service as a card, three per row on laptops, two on smaller screens --}}
    <ul class="svcards">
      @foreach ($list as $i => $s)
      @php($photo = $s->getFirstMedia('cover') ?? $s->getFirstMedia('hero'))
      <li class="svcard">
        <a class="svx__media{{ $photo ? '' : ' svx__media--mascot' }}" href="{{ Front::url('services/'.$s->slug) }}" tabindex="-1" aria-hidden="true">
          @if ($photo){{ Front::media($photo, '', 800, '', false, '(max-width: 1023px) 50vw, 33vw') }}@else{{ Front::mascot($s) }}@endif
          <span class="svx__pnum">{{ Front::pad($i + 1) }}</span>
        </a>
        <div class="svx__body">
          <h3><a href="{{ Front::url('services/'.$s->slug) }}">{{ $s->name }}</a></h3>
          <p>{{ Front::txt($s->short) }}</p>
          <a class="svx__more" href="{{ Front::url('services/'.$s->slug) }}">{{ $T['svc']['details'] }}<span class="sr-only"> — {{ $s->name }}</span></a>
        </div>
      </li>
      @endforeach
    </ul>
    @else
    <div class="svx" data-svx>
      <ol class="svx__list">
        @foreach ($list as $i => $s)<li class="svx__item{{ $i === 0 ? ' is-active' : '' }}">
          <button class="svx__btn" type="button" aria-controls="svx-{{ $s->slug }}" aria-expanded="{{ $i === 0 ? 'true' : 'false' }}"><span class="svx__num">{{ Front::pad($i + 1) }}</span><span class="svx__name">{{ $s->name }}</span></button>
        </li>@endforeach
      </ol>
      <div class="svx__stage">
        <div class="svx__track" data-svx-track>
          @foreach ($list as $i => $s)
          @php($photo = $s->getFirstMedia('cover') ?? $s->getFirstMedia('hero'))
          <article class="svx__panel{{ $i === 0 ? ' is-active' : '' }}" id="svx-{{ $s->slug }}">
            <a class="svx__media{{ $photo ? '' : ' svx__media--mascot' }}" href="{{ Front::url('services/'.$s->slug) }}" tabindex="-1" aria-hidden="true" draggable="false">
              @if ($photo){{ Front::media($photo, '', 1200, '', false, '(max-width: 599px) 85vw, (max-width: 1023px) 50vw, 46vw') }}@else{{ Front::mascot($s) }}@endif
              <span class="svx__pnum">{{ Front::pad($i + 1) }}</span>
            </a>
            <div class="svx__body">
              <h3><a href="{{ Front::url('services/'.$s->slug) }}" draggable="false">{{ $s->name }}</a></h3>
              <p>{{ Front::txt($s->short) }}</p>
              <a class="svx__more" href="{{ Front::url('services/'.$s->slug) }}" draggable="false">{{ $T['svc']['details'] }}<span class="sr-only"> — {{ $s->name }}</span></a>
            </div>
          </article>
          @endforeach
        </div>
      </div>
      <div class="svx__nav">
        <div class="svx__dots" data-svx-dots></div>
        <div class="tslider__arrows">
          <button type="button" class="tslider__btn" data-svx-prev aria-label="{{ $T['svc']['prev'] }}">{{ Icon::get('arrow', $rtl ? 'i i--flip' : null) }}</button>
          <button type="button" class="tslider__btn" data-svx-next aria-label="{{ $T['svc']['next'] }}">{{ Icon::get('arrow', $rtl ? null : 'i i--flip') }}</button>
        </div>
      </div>
    </div>
    @endif
  </div>
</section>
@endif
