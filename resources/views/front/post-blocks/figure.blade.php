@php($src = \App\Filament\RichBlocks\PostBlock::fileUrl($c['image'] ?? null))
@if ($src)<figure class="pb pb-figure"><img src="{{ $src }}" alt="{{ $c['alt'] ?? '' }}" loading="lazy" decoding="async">@if (! empty($c['caption']))<figcaption>{{ $c['caption'] }}</figcaption>@endif</figure>@endif
