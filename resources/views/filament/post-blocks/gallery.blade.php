<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(90px,1fr));gap:6px">
  @foreach ((array) ($c['images'] ?? []) as $im)@if ($src = \App\Filament\RichBlocks\PostBlock::fileUrl($im['image'] ?? null))<img src="{{ $src }}" alt="{{ $im['alt'] ?? '' }}" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:4px">@endif @endforeach
</div>
@if (! empty($c['caption']))<p style="margin:6px 0 0;font-size:.85rem;opacity:.7">{{ $c['caption'] }}</p>@endif
