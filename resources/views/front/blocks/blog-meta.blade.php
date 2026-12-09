@php($bsvc = collect($C['services'])->firstWhere('slug', $p['svc']))
<span class="bmeta">@if ($link ?? false)<a class="bcat" href="{{ Front::url('services/'.$bsvc['slug']) }}">{{ $bsvc['name'] }}</a>@else<span class="bcat">{{ $bsvc['name'] }}</span>@endif<time datetime="{{ $p['date'] }}">{{ Front::date($p['date']) }}</time><span>{{ Front::fmt($V['blog']['mins'], $p['mins']) }}</span></span>
