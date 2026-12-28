<?php

namespace App\Models;

use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Partner extends Model implements HasMedia
{
    use InteractsWithMedia, IsContent;

    protected $guarded = ['id'];

    public array $translatable = [];

    protected array $requiredTranslations = [];

    protected function casts(): array
    {
        return ['keep_color' => 'boolean'];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        if (! function_exists('imagewebp') || ($media && ! in_array($media->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true))) {
            return;
        }

        $this->addMediaConversion('logo-small')->fit(Fit::Max, 320, 144)
            ->format('webp')->quality(88)->performOnCollections('logo')->nonQueued();
    }
}
