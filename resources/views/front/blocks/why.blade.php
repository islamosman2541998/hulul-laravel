<section class="why" aria-labelledby="why-h">
  <div class="wrap">
    <h2 class="why__h" id="why-h">{{ $T['why']['h2'] }}</h2>
    <ul class="why__list">
      @foreach ($C['why'] as $i => $w)<li><span class="why__ic">{{ Icon::why($i) }}</span><h3>{{ $w['t'] }}</h3><p>{{ $w['d'] }}</p></li>@endforeach
    </ul>
  </div>
</section>
