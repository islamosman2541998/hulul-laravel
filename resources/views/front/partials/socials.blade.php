@foreach ($site['social'] as $s)<li><a href="{{ $s['href'] }}" target="_blank" rel="noopener" aria-label="{{ $s['name'] }}">{{ Icon::get($s['icon']) }}</a></li>@endforeach
