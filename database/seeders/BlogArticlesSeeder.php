<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Replaces every blog article with the ones in database/data/blog (see articles.php there).
 *
 * 1. Checks that every bundled file is there, before anything is removed.
 * 2. Removes the old articles for good (trashed ones too) with their media and the pictures inside their bodies.
 * 3. Adds the new articles in Arabic and English, published, newest first: picture 1 is the cover
 *    (the English one is the main cover, the Arabic one is the cover_ar shown on Arabic pages),
 *    pictures 2 and 3 go inside each language's body as image blocks.
 * 4. Points the links of removed articles (301, both languages) to the closest new article or to the blog,
 *    so links already in Google or shared elsewhere keep working.
 *
 * Categories are kept; a missing category is created from its service. Safe to run again: it starts over.
 *
 * php artisan db:seed --class=BlogArticlesSeeder --force
 */
class BlogArticlesSeeder extends Seeder
{
    /** Folder on the public disk for the pictures inside the bodies. */
    public const BODY_DIR = 'posts/blocks/articles';

    private const LOCALES = ['ar', 'en'];

    /** The articles this replaced (December 2026) => the new article that covers the same ground, or null for the blog page. */
    public const REPLACED = [
        'strategy-before-campaign' => 'importance-of-digital-marketing',
        'brand-identity-more-than-logo' => null,
        'monthly-social-media-plan' => 'social-media-marketing-strategy',
        'first-three-seconds-short-video' => null,
        'website-launch-checklist' => 'professional-website-benefits',
        'ai-customer-service-human-touch' => null,
    ];

    public function run(): void
    {
        config(['queue.default' => 'sync', 'media-library.queue_connection_name' => 'sync']); // make the image sizes now
        $articles = require database_path('data/blog/articles.php');
        $this->checkFiles($articles);

        $removedSlugs = Post::withTrashed()->pluck('slug')->all();
        $removed = $this->removeOldArticles();
        $author = User::query()->orderBy('id')->value('id');
        foreach ($articles as $i => $article) {
            $this->create($article, $i, $author);
        }
        $this->redirect($removedSlugs, array_column($articles, 'slug'));

        $this->command?->info("Removed {$removed} old articles, added ".count($articles).'.');
    }

    private function dir(string $slug): string
    {
        return database_path('data/blog/'.$slug);
    }

    /** @param  list<array<string, mixed>>  $articles */
    private function checkFiles(array $articles): void
    {
        foreach ($articles as $article) {
            foreach (self::LOCALES as $locale) {
                foreach (["{$locale}.html", "{$locale}-1.webp", "{$locale}-2.webp", "{$locale}-3.webp"] as $file) {
                    if (! is_file($path = $this->dir($article['slug']).'/'.$file)) {
                        throw new RuntimeException("Missing file: {$path}. Nothing was changed.");
                    }
                }
            }
        }
    }

    private function removeOldArticles(): int
    {
        $disk = Storage::disk('public');
        $posts = Post::withTrashed()->get();
        foreach ($posts as $post) {
            $disk->delete($this->bodyFiles($post));
            $post->services()->detach();
            $post->forceDelete(); // the media library removes its files too
        }
        $disk->deleteDirectory(self::BODY_DIR);

        return $posts->count();
    }

    /**
     * Files on the public disk used inside an article's bodies: image and gallery blocks, pictures added in the editor.
     *
     * @return list<string>
     */
    private function bodyFiles(Post $post): array
    {
        $html = stripslashes(html_entity_decode(implode(' ', array_filter($post->getTranslations('body')))));
        preg_match_all('#posts/(?:blocks|content)/[\w\-./]+#u', $html, $m);

        return array_values(array_unique(array_filter($m[0], fn (string $path) => ! str_contains($path, '..'))));
    }

    /** @param  array<string, mixed>  $article */
    private function create(array $article, int $i, ?int $author): void
    {
        $slug = $article['slug'];
        $post = Post::create([
            'slug' => $slug,
            'category_id' => $this->category($article['category'])?->id,
            'title' => $article['title'],
            'seo_title' => $article['seo_title'],
            'excerpt' => $article['description'],
            'seo_description' => $article['description'],
            'body' => collect(self::LOCALES)->mapWithKeys(fn (string $l) => [$l => $this->body($article, $l)])->all(),
            'author_id' => $author,
            'status' => ContentStatus::Published,
            'published_at' => now()->startOfDay()->subDays($i), // the first article is the newest
            'is_active' => true,
            'sort_order' => $i + 1,
        ]);

        // a half-made article (no cover) would show broken: remove it if the pictures cannot be added
        try {
            foreach (['en' => 'cover', 'ar' => 'cover_ar'] as $locale => $collection) {
                $post->addMedia($this->dir($slug)."/{$locale}-1.webp")->preservingOriginal()
                    ->usingName($article['alt'][$locale][0])
                    ->usingFileName($locale === 'en' ? "{$slug}.webp" : "{$slug}-ar.webp")
                    ->withCustomProperties(['alt' => $article['alt'][$locale][0]])
                    ->toMediaCollection($collection);
            }
        } catch (Throwable $e) {
            $post->forceDelete();

            throw $e;
        }

        $post->services()->sync(Service::query()->whereIn('slug', $article['services'])->pluck('id'));
    }

    /** The body of one language, with pictures 2 and 3 copied to the public disk and put in as image blocks. */
    private function body(array $article, string $locale): string
    {
        $slug = $article['slug'];
        $html = trim((string) file_get_contents($this->dir($slug)."/{$locale}.html"));

        return preg_replace_callback('/<!--\s*image:([23])\s*-->/', function (array $m) use ($article, $slug, $locale): string {
            $n = (int) $m[1];
            $path = Storage::disk('public')->putFileAs(self::BODY_DIR, new File($this->dir($slug)."/{$locale}-{$n}.webp"), "{$slug}-{$locale}-{$n}.webp");
            $config = ['image' => $path, 'alt' => $article['alt'][$locale][$n - 1], 'caption' => null];

            return '<div data-type="customBlock" data-config="'.e(json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)).'" data-id="figure"></div>';
        }, $html);
    }

    /**
     * 301s from the removed articles' links to the closest new article or the blog, in both languages.
     * Older redirects to a removed article now go straight to the new target; one that would hide a new article is removed.
     *
     * @param  list<string>  $removedSlugs
     * @param  list<string>  $newSlugs
     */
    private function redirect(array $removedSlugs, array $newSlugs): void
    {
        $targets = self::REPLACED + array_fill_keys($removedSlugs, null);
        foreach (['ar' => 'ar/', 'en' => ''] as $prefix) {
            Redirect::query()->whereIn('from_path', array_map(fn (string $slug) => $prefix.'blog/'.$slug, $newSlugs))->delete();
            foreach ($targets as $old => $new) {
                if (in_array($old, $newSlugs, true)) {
                    continue;
                }
                $to = $prefix.'blog'.($new ? '/'.$new : '');
                Redirect::query()->where('to_path', $prefix.'blog/'.$old)->update(['to_path' => $to]); // no chains
                Redirect::query()->updateOrCreate(['from_path' => $prefix.'blog/'.$old], [
                    'to_path' => $to,
                    'status' => 301,
                    'is_active' => true,
                    'note' => 'auto: article replaced',
                ]);
            }
        }
    }

    /** The category with this slug; created from the service of the same slug when missing. */
    private function category(string $slug): ?Category
    {
        $category = Category::withTrashed()->where('slug', $slug)->first();
        if ($category) {
            if ($category->trashed()) {
                $category->restore();
            }

            return $category;
        }
        $service = Service::query()->where('slug', $slug)->first();

        return $service ? Category::create([
            'slug' => $slug,
            'name' => $service->getTranslations('name'),
            'sort_order' => (int) Category::query()->max('sort_order') + 1,
        ]) : null;
    }
}
