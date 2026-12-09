@php($src = \App\Filament\RichBlocks\PostBlock::fileUrl($c['image'] ?? null))
<figure style="margin:0;display:grid;gap:6px;justify-items:center">
  @if ($src)<img src="{{ $src }}" alt="{{ $c['alt'] ?? '' }}" style="max-width:100%;max-height:320px;border-radius:6px">@endif
  @if (! empty($c['caption']))<figcaption style="font-size:.85rem;opacity:.7">{{ $c['caption'] }}</figcaption>@endif
</figure>
