<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;

class Post extends Model implements HasMedia
{
    use HasResponsiveImages, IsContent;

    protected $guarded = ['id'];

    public array $translatable = ['title', 'excerpt', 'body', 'seo_title', 'seo_description', 'og_title', 'og_description'];

    protected array $requiredTranslations = ['title', 'body'];

    protected static function booted(): void
    {
        // reading time from the longer language, ~200 words a minute
        static::saving(function (Post $post) {
            // words split on spaces: str_word_count() only counts Latin letters, so it misses Arabic
            $words = collect($post->getTranslations('body'))
                ->map(fn ($html) => count(preg_split('/\s+/u', trim(html_entity_decode(strip_tags(str_replace('<', ' <', (string) $html)))), -1, PREG_SPLIT_NO_EMPTY)))
                ->max() ?? 0;
            $post->reading_minutes = max(1, (int) round($words / 200));
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile();
        $this->addMediaCollection('content');
        $this->addMediaCollection('og')->singleFile();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }
}
