<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

class Service extends Model implements HasMedia
{
    use HasResponsiveImages, IsContent;

    /** Filter groups of the work page. */
    public const WORK_CATEGORIES = ['branding', 'digital', 'social', 'production', 'web', 'other'];

    protected $guarded = ['id'];

    public array $translatable = ['name', 'short', 'intro', 'body', 'items', 'cta', 'method', 'seo_title', 'seo_description', 'og_title', 'og_description'];

    protected array $requiredTranslations = ['name', 'short'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('mascot')->singleFile();
        $this->addMediaCollection('hero')->singleFile();
        // photo of the service in the services section (home + /services); falls back to the hero photo
        $this->addMediaCollection('cover')->singleFile();
        $this->addMediaCollection('og')->singleFile();
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class);
    }
}
