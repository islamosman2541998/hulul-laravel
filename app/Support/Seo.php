<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Everything the <head> of a page needs (spec 6.1, 6.2): title from the template, description,
 * canonical, robots, hreflang (only for languages the page exists in), Open Graph and X card,
 * plus the page's own JSON-LD. Built by the controllers, rendered by front/partials/seo.blade.php.
 */
final class Seo
{
    public string $title;

    public ?Model $model = null;

    public string $description;

    public string $canonical;

    public bool $noindex = false;

    public string $type = 'website';

    /** @var array{url: string, width: ?int, height: ?int, alt: string} */
    public array $image;

    /** @var array<string, string> locale => URL */
    public array $alternates = [];

    public ?string $ogTitle = null;

    public ?string $ogDescription = null;

    public ?string $published = null;

    public ?string $modified = null;

    /** @var list<array<string, mixed>> */
    public array $schema = [];

    private function __construct() {}

    /**
     * @param  string  $title  page title; the template is applied unless $raw
     * @param  Model|null  $model  the content shown (service, work, article, category, page)
     */
    public static function make(string $title, ?string $description = null, ?Model $model = null, bool $raw = false): self
    {
        $seo = new self;
        $seo->model = $model;
        $settings = app(SeoSettings::class);
        $locale = Front::locale();

        $seo->title = self::own($model, 'seo_title') ?? ($raw ? $title : self::template($title));
        $seo->description = self::clip(self::own($model, 'seo_description') ?? ($description ?: Front::tr($settings->default_description)));
        $seo->canonical = self::own($model, 'seo_canonical') ?? Front::url(Front::$path);
        $seo->noindex = Front::$preview || (bool) ($model->noindex ?? false);
        $seo->ogTitle = self::own($model, 'og_title');
        $seo->ogDescription = ($og = self::own($model, 'og_description')) ? self::clip($og, 200) : null;

        foreach (Front::LOCALES as $l) {
            if (! $model || ! method_exists($model, 'isTranslatedIn') || $model->isTranslatedIn($l)) {
                $seo->alternates[$l] = Front::url(Front::$path, $l);
            }
        }
        if (! isset($seo->alternates[$locale])) {
            $seo->alternates[$locale] = Front::url(Front::$path, $locale);
        }

        $seo->image = self::image($model, $title);
        if ($model instanceof Post) {
            $seo->type = 'article';
            $seo->published = $model->published_at?->toAtomString();
            $seo->modified = $model->updated_at?->toAtomString();
        }

        return $seo;
    }

    /**
     * A field the editor filled for this page, or null. Translated fields are read in the current language only:
     * one filled in English alone must not show on the Arabic page (the default comes instead).
     */
    private static function own(?Model $model, string $field): ?string
    {
        if (! $model) {
            return null;
        }
        $value = method_exists($model, 'isTranslatableAttribute') && $model->isTranslatableAttribute($field)
            ? $model->getTranslation($field, Front::locale(), false)
            : ($model->{$field} ?? null);

        return filled($value) ? (string) $value : null;
    }

    /** "%title% | Hulul" from the settings. */
    public static function template(string $title): string
    {
        $s = app(SeoSettings::class);

        return strtr($s->title_template, ['%title%' => $title, '%sep%' => $s->separator, '%site%' => Front::tr($s->site_name)]);
    }

    public function schema(array ...$items): self
    {
        foreach ($items as $item) {
            if ($item) {
                $this->schema[] = $item;
            }
        }

        return $this;
    }

    /** Plain text, at most $max characters, cut on a word. */
    public static function clip(string $text, int $max = 155): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text))));

        return Str::limit($text, $max, '…', preserveWords: true);
    }

    /** Share image by priority (spec 6.2): its own og, then the page's main image, then the default with the logo. */
    public static function image(?Model $model, string $alt): array
    {
        $media = null;
        if ($model && method_exists($model, 'getFirstMedia')) {
            $order = match (true) {
                $model instanceof Service => ['og', 'hero'],
                $model instanceof Project => ['og', 'cover_image', 'cover_poster', 'cover_screenshot'],
                $model instanceof Post => ['og', 'cover_'.Front::locale(), 'cover'],
                $model instanceof Category, $model instanceof Page => ['og'],
                default => ['og'],
            };
            foreach ($order as $collection) {
                if ($media = $model->getFirstMedia($collection)) {
                    break;
                }
            }
            if (! $media && $model instanceof Project) {
                $media = $model->getMedia('media')->first(fn (Media $m) => str_starts_with((string) $m->mime_type, 'image/'));
            }
        }
        if ($media) {
            return $media->hasGeneratedConversion('og') && ($media->conversions_disk !== 'public' || is_file($media->getPath('og')))
                ? ['url' => $media->getUrl('og'), 'width' => 1200, 'height' => 630, 'alt' => $alt]
                : ['url' => Front::mediaSet($media, 1200)['src'], 'width' => null, 'height' => null, 'alt' => $alt];
        }

        return self::defaultImage();
    }

    public static function defaultImage(): array
    {
        $custom = app(BrandingSettings::class)->default_og;
        $url = $custom
            ? (str_starts_with($custom, 'http') ? $custom : \Storage::disk('public')->url($custom))
            : asset('assets/img/og-default.jpg');

        return ['url' => $url, 'width' => 1200, 'height' => 630, 'alt' => Front::tr(app(SeoSettings::class)->site_name)];
    }
}
