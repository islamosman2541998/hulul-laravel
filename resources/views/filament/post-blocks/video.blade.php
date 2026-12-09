@php($e = \App\Models\Project::embed($c['url'] ?? ''))
<div style="position:relative;max-width:420px;aspect-ratio:16/9;border-radius:6px;background:#000 center/cover no-repeat;{{ $e && $e['thumb'] ? "background-image:url('".e($e['thumb'])."')" : '' }}">
  <span style="position:absolute;inset:0;display:grid;place-items:center;color:#fff;font-size:2rem">&#9654;</span>
</div>
@if (! empty($c['caption']))<p style="margin:6px 0 0;font-size:.85rem;opacity:.7">{{ $c['caption'] }}</p>@endif
