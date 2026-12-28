<?php

namespace App\Support;

use App\Settings\HeroSettings;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;
use Throwable;

class HomeImages
{
    /** Keep originals and external URLs intact. Never run a conversion on a front-end request. */
    public static function heroUrl(?string $path): ?string
    {
        $variant = self::variant($path);

        return Front::fileUrl($variant && is_file(Storage::disk('public')->path($variant)) ? $variant : $path);
    }

    private static function variant(?string $path): ?string
    {
        if (! $path || ! preg_match('~^settings/hero/[\w.-]+\.(?:jpe?g|png)$~iD', $path)) {
            return null;
        }

        $source = Storage::disk('public')->path($path);

        return is_file($source) ? $path.'.'.filemtime($source).'.webp' : null;
    }

    public static function prepareHero(): int
    {
        $count = 0;
        $disk = Storage::disk('public');
        foreach (app(HeroSettings::class)->slides as $slide) {
            $path = $slide[($slide['media_type'] ?? 'image') === 'video' ? 'poster' : 'image'] ?? null;
            $variant = self::variant($path);
            if (! $variant || is_file($disk->path($variant))) {
                continue;
            }

            $source = $disk->path($path);
            $size = @getimagesize($source);
            if (! $size || $size[0] * $size[1] > 12000000) {
                continue;
            }

            try {
                $image = Image::useImageDriver('gd')->loadFile($source)->fit(Fit::Max, 1920, 1920)->quality(85);
                $bytes = $image->base64('webp', false);
                $webp = base64_decode($bytes, true);
                if ($webp && strlen($webp) < filesize($source) && $disk->put($variant, $webp)) {
                    $count++;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $count;
    }
}
