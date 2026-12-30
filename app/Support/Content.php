<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\SuccessStory;
use App\Models\Testimonial;
use App\Models\Vacancy;
use App\Settings\HomeSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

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
            ->filter(fn (Project $p) => $p->hasCover())->values());
    }

    public static function project(string $slug): ?Project
    {
        return self::projects()->firstWhere('slug', $slug);
    }

    /** Up to $n works sharing a service with this one, then the latest others. */
    public static function relatedProjects(Project $project, int $n = 3): Collection
    {
        $ids = $project->services->pluck('id');
        $others = self::projects()->reject(fn (Project $p) => $p->id === $project->id);
        $same = fn (Project $p) => $p->services->pluck('id')->intersect($ids)->isNotEmpty();

        return $others->filter($same)->concat($others->reject($same))->take($n)->values();
    }

    /** Up to $n works filed under this service, in the work page order. */
    public static function serviceProjects(Service $service, int $n = 6): Collection
    {
        return self::projects()->filter(fn (Project $p) => $p->services->contains('id', $service->id))->take($n)->values();
    }

    /** The questions answered on a service page (FAQs linked to the service in the dashboard). */
    public static function serviceFaqs(Service $service): Collection
    {
        return Faq::query()->visible()->where('service_id', $service->id)->ordered()->get();
    }

    /** What the work viewer shows for one work (spec 4.5), as plain data for JSON. */
    public static function viewerData(Project $p): array
    {
        $loc = app()->getLocale();
        $V = __('front.T.viewer');
        $thumb = fn ($m) => $m ? Front::mediaSet($m, 400)['src'] : null;

        $items = $p->mediaItems()->map(function (array $it) use ($p, $loc, $thumb) {
            $f = $it['files'];
            $d = $it['data'];
            $base = ['type' => $it['type'], 'caption' => Project::txt($d['caption'] ?? null, $loc)];

            return $base + match ($it['type']) {
                'image' => Front::mediaSet($f['file'], 1600) + ['alt' => Project::txt($d['alt'] ?? null, $loc) ?: $p->title, 'thumb' => $thumb($f['file'])],
                'video' => ['src' => $f['file']->getUrl(), 'poster' => isset($f['poster']) ? Front::mediaSet($f['poster'], 1200)['src'] : null, 'thumb' => $thumb($f['poster'] ?? null)],
                'embed' => (Project::embed($d['url']) ?? []) + ['thumb' => Project::embed($d['url'])['thumb'] ?? null],
                'pdf' => ['src' => $f['file']->getUrl(), 'title' => Project::txt($d['title'] ?? null, $loc) ?: $f['file']->name, 'cover' => isset($f['cover']) ? Front::mediaSet($f['cover'], 800)['src'] : null, 'thumb' => $thumb($f['cover'] ?? null)],
                'website' => ['src' => Front::mediaSet($f['file'], 1600)['src'], 'mobile' => isset($f['mobile']) ? Front::mediaSet($f['mobile'], 800)['src'] : null, 'thumb' => $thumb($f['file'])],
                default => [],
            };
        })->values()->all();

        // a work with no media list still opens with its cover
        if (! $items && ($cover = $p->getFirstMedia('cover_video'))) {
            $items[] = ['type' => 'video', 'caption' => '', 'src' => $cover->getUrl(), 'poster' => $p->getFirstMediaUrl('cover_poster') ?: null, 'thumb' => $thumb($p->getFirstMedia('cover_poster'))];
        } elseif (! $items && ($img = $p->coverImage() ?? $p->getFirstMedia('cover_screenshot'))) {
            $items[] = ['type' => 'image', 'caption' => '', 'alt' => $p->title, 'thumb' => $thumb($img)] + Front::mediaSet($img, 1600);
        }

        return [
            'slug' => $p->slug,
            'url' => Front::url('work/'.$p->slug),
            'title' => $p->title,
            'type' => __('front.T.workTypes.'.$p->type),
            'client' => $p->client_name,
            'services' => $p->services->map(fn ($s) => self::service($s->slug)?->name ?? $s->name)->filter()->values()->all(),
            'year' => $p->year,
            'summary' => $p->summary,
            'website' => $p->website_url,
            'domain' => $p->domain(),
            'appStore' => $p->app_store_url,
            'playStore' => $p->play_store_url,
            'items' => $items,
        ];
    }

    /** JSON for the viewer script: labels + the works on the page, keyed by slug. Safe inside <script>. */
    public static function viewerJson(Collection $works): string
    {
        return json_encode([
            'labels' => __('front.T.viewer'),
            'works' => $works->mapWithKeys(fn (Project $p) => [$p->slug => self::viewerData($p)]),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /**
     * Cards and viewer data of the full work page, cached: building them for every work takes about 2s on the live server.
     * The key is a fingerprint of what they are built from (the works shown, their media, the services each is filed under
     * (linking one does not change the work's updated_at), the services, the language,
     * the site address and the template/code files), so an edit in the dashboard or a deploy gets a fresh copy without any cache clearing.
     *
     * @param  Collection<int, Project>  $works
     * @return array{cards: string, json: string}
     */
    public static function workPageMarkup(Collection $works): array
    {
        $fingerprint = $works->map(fn (Project $p): string => $p->id.'@'.$p->updated_at?->timestamp.':'.$p->media->map(fn ($m): string => $m->id.'@'.$m->updated_at?->timestamp)->implode(',')
            .':'.$p->services->pluck('id')->sort()->implode(','))->implode('|')
            .'#'.self::services()->map(fn (Service $s): string => $s->id.'@'.$s->updated_at?->timestamp)->implode(',')
            .'#'.collect([
                resource_path('views/front/blocks/work-card.blade.php'),
                app_path('Support/Content.php'),
                app_path('Support/Front.php'),
                lang_path(app()->getLocale().'/front.php'),
            ])->map(fn (string $file): int => (int) @filemtime($file))->implode(',');

        return Cache::remember('work-page:'.app()->getLocale().':'.md5(request()->getSchemeAndHttpHost().'#'.$fingerprint), now()->addWeek(), fn (): array => [
            'cards' => $works->values()->map(fn (Project $w, int $i): string => view('front.blocks.work-card', ['w' => $w, 'i' => $i, 'featuredIds' => null])->render())->implode(''),
            'json' => self::viewerJson($works),
        ]);
    }

    /** Featured works for the home page, newest first. */
    public static function homeProjects(): Collection
    {
        return self::projects()
            ->where('is_featured', true)
            ->sortByDesc('published_at')
            ->take(app(HomeSettings::class)->work_count)
            ->values();
    }

    public static function homeServices(): Collection
    {
        return self::services()
            ->where('is_featured', true)
            ->take(app(HomeSettings::class)->services_count)
            ->values();
    }

    public static function posts(): Collection
    {
        return once(fn () => Post::query()->visible()->with(['media', 'services', 'category'])->orderByDesc('published_at')->orderByDesc('id')->get());
    }

    /** Blog categories shown in this language that have at least one visible article, in the dashboard order. */
    public static function categories(): Collection
    {
        return once(function () {
            $ids = self::posts()->pluck('category_id')->filter()->unique()->all();

            return Category::query()->visible()->whereIn('id', $ids)->ordered()->get();
        });
    }

    public static function category(string $slug): ?Category
    {
        return self::categories()->firstWhere('slug', $slug);
    }

    /** The article's category, when it is shown in this language. */
    public static function postCategory(Post $post): ?Category
    {
        return $post->category_id ? self::categories()->firstWhere('id', $post->category_id) : null;
    }

    /** Up to $n other articles: same category first, then a shared service, then the newest (spec 7.7). */
    public static function relatedPosts(Post $post, int $n = 3): Collection
    {
        $others = self::posts()->reject(fn (Post $q) => $q->id === $post->id);
        $svc = $post->services->pluck('id');
        $score = fn (Post $q) => ($post->category_id && $q->category_id === $post->category_id ? 2 : 0)
            + ($q->services->pluck('id')->intersect($svc)->isNotEmpty() ? 1 : 0);

        return $others->sortByDesc($score)->take($n)->values();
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

    /** Client success stories shown in this language, in the dashboard order. */
    public static function successStories(): Collection
    {
        return once(fn () => SuccessStory::query()->visible()->ordered()->get());
    }

    public static function partners(): Collection
    {
        return once(fn () => Partner::query()->where('is_active', true)->ordered()->with('media')->get());
    }

    public static function branches(): Collection
    {
        return once(fn () => Branch::query()->where('is_active', true)->translatedIn()->ordered()->get());
    }

    /** Open positions on /jobs: visible in this language and not past their closing date. */
    public static function vacancies(): Collection
    {
        return once(fn () => Vacancy::query()->visible()->open()->ordered()->get());
    }

    public static function vacancy(string $slug): ?Vacancy
    {
        return self::vacancies()->firstWhere('slug', $slug);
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
