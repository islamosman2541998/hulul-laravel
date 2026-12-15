<?php

namespace App\Models;

use App\Models\Concerns\HasResponsiveImages;
use App\Models\Concerns\IsContent;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

/** Fixed pages (about, services, work, blog, contact, start, privacy, terms, jobs) and their texts. */
class Page extends Model implements HasMedia
{
    use HasResponsiveImages, IsContent;

    public const KEYS = ['about', 'services', 'work', 'blog', 'contact', 'start', 'privacy', 'terms', 'jobs'];

    protected $guarded = ['id'];

    public array $translatable = ['title', 'intro', 'body', 'sections', 'seo_title', 'seo_description', 'og_title', 'og_description'];

    protected array $requiredTranslations = ['title'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('hero')->singleFile();
        $this->addMediaCollection('og')->singleFile();
    }

    public static function byKey(string $key): ?self
    {
        return once(fn () => static::query()->where('key', $key)->first());
    }

    /** A text from the page's sections in the current language, e.g. section('mission'). */
    public function section(string $key, mixed $default = null): mixed
    {
        return data_get($this->getTranslation('sections', app()->getLocale()), $key, $default);
    }
}
