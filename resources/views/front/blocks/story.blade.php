<section class="method sec" aria-labelledby="story-h">
  <div class="wrap split">
    <div class="split__aside"><p class="eyebrow">{{ $V['eyebrows']['story'] }}</p><h2 class="h2" id="story-h">{{ $V['storyH'] }}</h2></div>
    @include('front.blocks.accordion', ['items' => [
      ['id' => 's1', 't' => $V['story'], 'd' => [$T['about']['p1'], $T['about']['p2']]],
      ['id' => 's2', 't' => $T['about']['mission'], 'd' => $T['about']['missionText']],
      ['id' => 's3', 't' => $T['about']['vision'], 'd' => $T['about']['visionText']],
    ]])
  </div>
</section>
