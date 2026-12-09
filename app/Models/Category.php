<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;

class Category extends Model implements HasMedia
{
    use HasResponsiveImages, IsContent;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'description', 'seo_title', 'seo_description', 'og_title', 'og_description'];

    protected array $requiredTranslations = ['name'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og')->singleFile();
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
