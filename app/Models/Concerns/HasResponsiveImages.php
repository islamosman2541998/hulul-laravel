<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\CropPosition;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * WebP sizes for every photo on the site (spec 4.4): w400, w800, w1200, w1600, made on the queue.
 * The site falls back to the original file until a size exists. Never enlarges; tall
 * full-page screenshots keep their full height (up to 6 times the width).
 */
trait HasResponsiveImages
{
    use InteractsWithMedia;

    public static array $imageWidths = [400, 800, 1200, 1600];

    /** Collections that get the sizes; logos and mascots are used as they are. */
    protected function responsiveCollections(): array
    {
        return ['hero', 'cover', 'cover_ar', 'cover_image', 'cover_poster', 'cover_screenshot', 'media', 'blocks', 'og', 'content'];
    }

    /** Collections that can give the share image (spec 6.2). */
    protected function shareCollections(): array
    {
        return ['og', 'hero', 'cover', 'cover_ar', 'cover_image', 'cover_poster', 'cover_screenshot', 'media'];
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // share image for WhatsApp, Facebook, LinkedIn and X: 1200 x 630 JPEG; page screenshots keep their top
        $og = $this->addMediaConversion('og')->format('jpg')->quality(82)->performOnCollections(...$this->shareCollections());
        $media?->collection_name === 'cover_screenshot'
            ? $og->width(1200)->crop(1200, 630, CropPosition::Top)
            : $og->fit(Fit::Crop, 1200, 630);

        foreach (self::$imageWidths as $w) {
            $this->addMediaConversion('w'.$w)
                ->fit(Fit::Max, $w, $w * 6)
                ->format('webp')
                ->quality(80)
                ->performOnCollections(...$this->responsiveCollections());
        }
    }
}
