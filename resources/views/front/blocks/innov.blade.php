@php($I = array_replace_recursive($T['innov'], (array) (Content::page('services')?->section('innov') ?? [])))
<section class="innov sec" aria-labelledby="innov-h">
  <div class="wrap">
    <h2 class="innov__h" id="innov-h"><span class="outline">{{ $I['parts'][0] }}</span> <b>+</b> <span class="outline">{{ $I['parts'][1] }}</span> <b>=</b> <span class="solid">{{ $I['parts'][2] }}</span></h2>
    <div class="innov__row">
      <p>{{ $I['lead'] }}</p>
      <dl>@foreach ($I['pillars'] as $p)<div><dt>{{ $p['t'] }}</dt><dd>{{ $p['d'] }}</dd></div>@endforeach</dl>
    </div>
    <a class="tlink" href="{{ Front::url('services/ai-solutions') }}">{{ $I['cta'] }}</a>
  </div>
</section>
