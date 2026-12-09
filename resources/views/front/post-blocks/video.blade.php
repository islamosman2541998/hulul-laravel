@php($e = \App\Models\Project::embed($c['url'] ?? ''))
@if ($e)
<figure class="pb pb-video">
  <div class="wmedia__embed" data-embed="{{ $e['src'] }}" @if ($e['thumb']) style="background-image:url('{{ $e['thumb'] }}')" @endif><a class="wmedia__play" href="{{ $c['url'] }}" target="_blank" rel="noopener" aria-label="{{ $T['viewer']['play'] }}">{{ Icon::get('play') }}</a></div>
  @if (! empty($c['caption']))<figcaption>{{ $c['caption'] }}</figcaption>@endif
</figure>
@endif
