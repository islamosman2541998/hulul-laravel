<ol style="margin:0;padding-inline-start:1.2em;display:grid;gap:6px">
  @foreach ((array) ($c['items'] ?? []) as $it)<li><strong>{{ $it['q'] ?? '' }}</strong><div style="font-size:.85rem;opacity:.75">{{ \Illuminate\Support\Str::limit($it['a'] ?? '', 140) }}</div></li>@endforeach
</ol>
