<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Settings\HomeSettings;
use Illuminate\Support\Collection;

/**
 * What the public site shows, read from the database (one query per list per request).
 * Every list applies the visibility rule: active, published, and translated in the page language (spec 3.1).
 */
class Content
{
    public static function services(): Collection
    {
        return once(fn () => Service::query()->visible()->ordered()->with('media')->get());
    }

    public static function service(string $slug): ?Service
    {
        return self::services()->firstWhere('slug', $slug);
    }

    public static function projects(): Collection
    {
        return once(fn () => Project::query()->visible()->ordered()->with(['media', 'services'])->get()
            ->filter(fn (Project $p) => $p->getFirstMedia('cover_image') || $p->getFirstMedia('cover_video'))->values());
    }

    /** Works for the home page, by the source chosen in the home settings. */
    public static function homeProjects(): Collection
    {
        $h = app(HomeSettings::class);
        $all = self::projects();
        $list = match ($h->work_source) {
            'featured' => $all->where('is_featured', true),
            'manual' => collect($h->work_ids)->map(fn ($id) => $all->firstWhere('id', (int) $id))->filter(),
            default => $all->sortByDesc('published_at'),
        };

        return $list->take($h->work_count)->values();
    }

    public static function homeServices(): Collection
    {
        $h = app(HomeSettings::class);
        $all = self::services();
        $list = match ($h->services_source) {
            'featured' => $all->where('is_featured', true),
            'manual' => collect($h->services_ids)->map(fn ($id) => $all->firstWhere('id', (int) $id))->filter(),
            default => $all,
        };

        return $list->take($h->services_count)->values();
    }

    public static function posts(): Collection
    {
        return once(fn () => Post::query()->visible()->with(['media', 'services'])->orderByDesc('published_at')->orderByDesc('id')->get());
    }

    public static function post(string $slug): ?Post
    {
        return self::posts()->firstWhere('slug', $slug);
    }

    public static function faqs(bool $home = true): Collection
    {
        return once(fn () => Faq::query()->visible()->when($home, fn ($q) => $q->where('show_on_home', true))->ordered()->get())
            ->take($home ? app(HomeSettings::class)->faq_count : PHP_INT_MAX)->values();
    }

    public static function testimonials(): Collection
    {
        return once(fn () => Testimonial::query()->visible()->ordered()->with('media')->get());
    }

    public static function partners(): Collection
    {
        return once(fn () => Partner::query()->where('is_active', true)->ordered()->with('media')->get());
    }

    public static function branches(): Collection
    {
        return once(fn () => Branch::query()->where('is_active', true)->translatedIn()->ordered()->get());
    }

    public static function page(string $key): ?Page
    {
        return once(fn () => Page::query()->with('media')->get()->keyBy('key'))->get($key);
    }

    /** The service a post belongs to (first linked one). */
    public static function postService(Post $post): ?Service
    {
        $first = $post->services->first();

        return $first ? self::service($first->slug) : null;
    }
}
