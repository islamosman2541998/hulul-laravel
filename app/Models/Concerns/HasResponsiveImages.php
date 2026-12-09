<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * WebP sizes for photo collections (spec 4.4): w480, w960, w1920, made on the queue.
 * The site falls back to the original file until a size exists.
 */
trait HasResponsiveImages
{
    use InteractsWithMedia;

    public static array $imageWidths = [480, 960, 1920];

    /** Collections that get the sizes; logos and mascots are used as they are. */
    protected function responsiveCollections(): array
    {
        return ['hero', 'cover', 'cover_image', 'cover_poster', 'media', 'og', 'content'];
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::$imageWidths as $w) {
            $this->addMediaConversion('w'.$w)
                ->fit(Fit::Max, $w, $w * 3)
                ->format('webp')
                ->quality(80)
                ->performOnCollections(...$this->responsiveCollections());
        }
    }
}
