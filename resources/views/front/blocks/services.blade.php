<section class="svcs sec" id="services">
  <div class="wrap">
    @if ($heading ?? true)<div class="head"><p class="eyebrow">{{ $V['eyebrows']['services'] }}</p><h2 class="h2">{{ $T['svc']['h2'] }}</h2><p>{{ $T['svc']['p'] }}</p></div>@endif
    <ul class="svcs__grid">
      @foreach ($services ?? Content::services() as $i => $s)<li class="svcs__card">
        <a href="{{ Front::url('services/'.$s->slug) }}">
          <span class="svcs__ic">{{ Front::mascot($s) }}</span>
          <span class="svcs__num">{{ Front::pad($i + 1) }}</span>
          <h3>{{ $s->name }}</h3>
          <p>{{ $s->short }}</p>
          <span class="more">{{ $V['readMore'] }}</span>
        </a>
      </li>@endforeach
    </ul>
  </div>
</section>
