@php($s = ($m = \App\Models\Service::find($c['service_id'] ?? null)) ? Content::service($m->slug) : null)
@if ($s)
<aside class="pb post__svc">
  <span class="post__svc-ic">{{ Front::mascot($s) }}</span>
  <div><p class="post__svc-h">{{ ($c['text'] ?? '') ?: $V['blog']['svcBox'] }}</p><a class="tlink" href="{{ Front::url('services/'.$s->slug) }}">{{ Front::fmt($V['blog']['svcLink'], $s->name) }}</a></div>
</aside>
@endif
