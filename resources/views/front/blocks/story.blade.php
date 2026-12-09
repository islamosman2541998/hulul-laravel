@php($about = Content::page('about'))
<section class="method sec" aria-labelledby="story-h">
  <div class="wrap split">
    <div class="split__aside"><p class="eyebrow">{{ $about?->section('story_eyebrow') ?: $V['eyebrows']['story'] }}</p><h2 class="h2" id="story-h">{{ $about?->section('story_title') ?: $V['storyH'] }}</h2></div>
    @include('front.blocks.accordion', ['items' => [
      ['id' => 's1', 't' => $about?->section('story_label') ?: $V['story'], 'd' => array_values(array_filter([$T['about']['p1'], $T['about']['p2']]))],
      ['id' => 's2', 't' => $T['about']['mission'], 'd' => $T['about']['missionText']],
      ['id' => 's3', 't' => $T['about']['vision'], 'd' => $T['about']['visionText']],
    ]])
  </div>
</section>
