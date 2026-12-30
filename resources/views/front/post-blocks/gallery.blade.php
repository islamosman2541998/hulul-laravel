@php($images = collect($c['images'] ?? [])->map(fn ($im) => ['src' => \App\Filament\RichBlocks\PostBlock::fileUrl($im['image'] ?? null), 'alt' => $im['alt'] ?? ''])->filter(fn ($im) => $im['src']))
@if ($images->isNotEmpty())
<figure class="pb pb-gallery">
  <ul>@foreach ($images as $im)<li><a href="{{ $im['src'] }}" target="_blank" rel="noopener"><img src="{{ $im['src'] }}" {{ Front::imageDimensions($im['src']) }} alt="{{ $im['alt'] }}" loading="lazy" decoding="async"></a></li>@endforeach</ul>
  @if (! empty($c['caption']))<figcaption>{{ $c['caption'] }}</figcaption>@endif
</figure>
@endif
