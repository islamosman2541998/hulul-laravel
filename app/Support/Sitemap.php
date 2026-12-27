<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * XML sitemaps (spec 6.3): an index plus pages, services, work, blog and jobs. Each URL lists its other
 * language (hreflang), its last change and its images. Left out: drafts, scheduled, hidden, deleted,
 * noindex, and languages the item is not translated in. Cached; cleared when content is saved.
 */
class Sitemap
{
    public const PARTS = ['pages', 'services', 'work', 'blog', 'jobs'];

    private const PAGE_PATHS = ['about' => 'about', 'services' => 'services', 'work' => 'work', 'blog' => 'blog', 'contact' => 'contact', 'start' => 'start-project', 'privacy' => 'privacy', 'terms' => 'terms', 'jobs' => 'jobs', 'success-stories' => 'success-stories'];

    public static function index(): string
    {
        return Cache::rememberForever('sitemap:index', function () {
            $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
            foreach (self::PARTS as $part) {
                $entries = self::entries($part);
                if (! $entries) {
                    continue;
                }
                $last = collect($entries)->pluck('lastmod')->filter()->max();
                $xml .= '  <sitemap><loc>'.e(url("sitemap-{$part}.xml")).'</loc>'.($last ? '<lastmod>'.$last.'</lastmod>' : '').'</sitemap>'."\n";
            }

            return $xml.'</sitemapindex>'."\n";
        });
    }

    public static function part(string $part): string
    {
        return Cache::rememberForever('sitemap:'.$part, function () use ($part) {
            $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
                .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
            foreach (self::entries($part) as $entry) {
                $links = '';
                foreach ($entry['paths'] as $l => $path) {
                    $links .= '    <xhtml:link rel="alternate" hreflang="'.$l.'" href="'.e(Front::url($path, $l)).'"/>'."\n";
                }
                if (count($entry['paths']) > 1 || isset($entry['paths'][Front::DEFAULT_LOCALE])) {
                    $default = $entry['paths'][Front::DEFAULT_LOCALE] ?? reset($entry['paths']);
                    $links .= '    <xhtml:link rel="alternate" hreflang="x-default" href="'.e(Front::url($default, isset($entry['paths'][Front::DEFAULT_LOCALE]) ? Front::DEFAULT_LOCALE : array_key_first($entry['paths']))).'"/>'."\n";
                }
                foreach ($entry['paths'] as $l => $path) {
                    $xml .= "  <url>\n    <loc>".e(Front::url($path, $l))."</loc>\n";
                    if ($entry['lastmod']) {
                        $xml .= '    <lastmod>'.$entry['lastmod']."</lastmod>\n";
                    }
                    $xml .= $links;
                    foreach ($entry['images'] as $img) {
                        $xml .= '    <image:image><image:loc>'.e($img).'</image:loc></image:image>'."\n";
                    }
                    $xml .= "  </url>\n";
                }
            }

            return $xml.'</urlset>'."\n";
        });
    }

    public static function flush(): void
    {
        Cache::forget('sitemap:index');
        foreach (self::PARTS as $part) {
            Cache::forget('sitemap:'.$part);
        }
    }

    /** @return list<array{paths: array<string, string>, lastmod: ?string, images: list<string>}> */
    public static function entries(string $part): array
    {
        return match ($part) {
            'pages' => self::pages(),
            'services' => self::items(Service::query()->with('media'), 'services/', ['hero']),
            'work' => self::items(Project::query()->with('media'), 'work/', ['cover_image', 'cover_poster', 'cover_screenshot', 'media'], fn (Project $p) => $p->hasCover()),
            'blog' => array_merge(
                self::items(Category::query(), 'blog/category/', [], fn (Category $c, string $l) => Post::query()->visible($l)->where('category_id', $c->id)->where('noindex', false)->exists()),
                self::items(Post::query()->with('media'), 'blog/', ['cover', 'cover_ar']),
            ),
            'jobs' => self::items(Vacancy::query()->open(), 'jobs/', [], fn () => Page::query()->where('key', 'jobs')->where('is_active', true)->published()->exists()),
            default => [],
        };
    }

    private static function pages(): array
    {
        $entries = [['paths' => array_combine(Front::LOCALES, array_fill(0, count(Front::LOCALES), '')), 'lastmod' => null, 'images' => []]];
        $pages = Page::query()->where('is_active', true)->published()->where('noindex', false)->get()->keyBy('key');
        foreach (self::PAGE_PATHS as $key => $path) {
            $page = $pages->get($key);
            if (! $page) {
                continue;
            }
            $paths = [];
            foreach (Front::LOCALES as $l) {
                if ($page->isTranslatedIn($l) && ($key !== 'blog' || Post::query()->visible($l)->exists())) {
                    $paths[$l] = $path;
                }
            }
            if ($paths) {
                $entries[] = ['paths' => $paths, 'lastmod' => $page->updated_at?->toAtomString(), 'images' => self::images($page, ['hero'])];
            }
        }
        $entries[0]['lastmod'] = $pages->max('updated_at')?->toAtomString();

        return $entries;
    }

    /** Public items of one model: one entry each, with the languages it is shown in. */
    private static function items($query, string $prefix, array $imageCollections, ?\Closure $extra = null): array
    {
        $entries = [];
        $query->where('is_active', true)->published()->where('noindex', false)->ordered();
        foreach ($query->get() as $model) {
            $paths = [];
            foreach (Front::LOCALES as $l) {
                if ($model->isTranslatedIn($l) && (! $extra || $extra($model, $l))) {
                    $paths[$l] = $prefix.$model->slug;
                }
            }
            if ($paths) {
                $entries[] = ['paths' => $paths, 'lastmod' => $model->updated_at?->toAtomString(), 'images' => self::images($model, $imageCollections)];
            }
        }

        return $entries;
    }

    private static function images(Model $model, array $collections): array
    {
        if (! method_exists($model, 'getFirstMedia')) {
            return [];
        }

        return collect($collections)->flatMap(fn ($c) => $model->getMedia($c))
            ->filter(fn (Media $m) => str_starts_with((string) $m->mime_type, 'image/'))
            ->map(fn (Media $m) => Front::mediaSet($m, 1200)['src'])->unique()->take(10)->values()->all();
    }
}
