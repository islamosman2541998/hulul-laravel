<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;

/** A work (spec 4). Cover modes and the media list are completed in phase 4. */
class Project extends Model implements HasMedia
{
    use HasResponsiveImages, IsContent;

    public const TYPES = ['website', 'app', 'video', 'design', 'branding', 'campaign'];

    protected $guarded = ['id'];

    public array $translatable = ['title', 'client_name', 'summary', 'seo_title', 'seo_description'];

    protected array $requiredTranslations = ['title'];

    protected function casts(): array
    {
        return ['media_items' => 'array', 'extra_blocks' => 'array', 'needs_review' => 'boolean', 'year' => 'integer', 'cover_focus' => 'integer'];
    }

    public function registerMediaCollections(): void
    {
        foreach (['cover_image', 'cover_video', 'cover_poster', 'cover_screenshot', 'client_logo', 'og'] as $c) {
            $this->addMediaCollection($c)->singleFile();
        }
        $this->addMediaCollection('media');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }
}
