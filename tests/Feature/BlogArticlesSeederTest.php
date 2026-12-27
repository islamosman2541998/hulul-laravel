<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\Service;
use Database\Seeders\BlogArticlesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

/** The blog seeder replaces every article, with their files, by the bundled ones in Arabic and English, and redirects the old links. */
class BlogArticlesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_replaces_the_old_articles_with_the_bundled_ones(): void
    {
        Storage::fake('public');
        Queue::fake(); // the image sizes are not needed here
        foreach (['strategy' => 'Strategy', 'digital-marketing' => 'Digital Marketing', 'social-media' => 'Social Media', 'web-development' => 'Website Development'] as $slug => $name) {
            Service::query()->create(['slug' => $slug, 'name' => ['ar' => $name, 'en' => $name]]);
        }
        $old = $this->oldArticle('old-article');
        $this->oldArticle('trashed-article')->delete();
        $oldCover = $old->getFirstMedia('cover');

        $this->seed(BlogArticlesSeeder::class);
        $this->seed(BlogArticlesSeeder::class); // runs again from the start

        $articles = require database_path('data/blog/articles.php');
        $this->assertSame(array_column($articles, 'slug'), Post::withTrashed()->orderByDesc('published_at')->pluck('slug')->all());
        $this->assertNull(Media::query()->find($oldCover->id));
        Storage::disk('public')->assertMissing('posts/blocks/old-article.webp');
        $this->assertSame(1, Category::query()->where('slug', 'digital-marketing')->count());

        $post = Post::query()->where('slug', 'sms-marketing')->with('services')->firstOrFail();
        $this->assertSame([], $post->missingLocales());
        $this->assertSame(['digital-marketing'], $post->services->pluck('slug')->all());
        $this->assertSame('sms-marketing.webp', $post->coverFor('en')->file_name);
        $this->assertSame('sms-marketing-ar.webp', $post->coverFor('ar')->file_name);
        $this->assertSame(6, Media::query()->where('model_type', Post::class)->where('collection_name', 'cover')->count());
        foreach (['ar', 'en'] as $locale) {
            $this->assertSame(2, substr_count($post->getTranslation('body', $locale), 'data-id="figure"'));
            Storage::disk('public')->assertExists(BlogArticlesSeeder::BODY_DIR."/sms-marketing-{$locale}-2.webp");
        }

        $this->get('/ar/blog/common-seo-mistakes')->assertOk()
            ->assertSee('<title>أشهر 7 أخطاء SEO تؤثر على ترتيب موقعك في محركات البحث</title>', false);
        $this->get('/ar/blog/sms-marketing')->assertOk()
            ->assertSee('التسويق عبر رسائل SMS: أهميته وكيفية استخدامه للوصول إلى العملاء')
            ->assertSee('sms-marketing-ar.webp', false)
            ->assertSee('sms-marketing-ar-2.webp', false)
            ->assertSee('href="/ar/contact"', false);
        $this->get('/blog/sms-marketing')->assertOk()
            ->assertSee('SMS Marketing: Its Benefits and How to Reach Your Customers Effectively')
            ->assertSee('<title>SMS Marketing: Benefits and How to Reach Your Customers</title>', false)
            ->assertSee('sms-marketing-en-3.webp', false)
            ->assertDontSee('sms-marketing-ar.webp', false);

        // old links: to the closest new article, or to the blog; never away from a new article
        $this->get('/blog/monthly-social-media-plan')->assertStatus(301)->assertRedirect(url('/blog/social-media-marketing-strategy'));
        $this->get('/ar/blog/website-launch-checklist')->assertStatus(301)->assertRedirect(url('/ar/blog/professional-website-benefits'));
        $this->get('/ar/blog/old-article')->assertStatus(301)->assertRedirect(url('/ar/blog'));
        $this->get('/blog/trashed-article')->assertStatus(301)->assertRedirect(url('/blog'));
        $this->assertFalse(Redirect::query()->where('from_path', 'blog/sms-marketing')->exists());
    }

    private function oldArticle(string $slug): Post
    {
        Storage::disk('public')->put("posts/blocks/{$slug}.webp", 'old picture');
        $figure = '<div data-type="customBlock" data-config="'.e(json_encode(['image' => "posts/blocks/{$slug}.webp", 'alt' => 'old'])).'" data-id="figure"></div>';
        $post = Post::query()->create(['slug' => $slug, 'title' => ['ar' => 'قديم', 'en' => 'Old'], 'body' => ['ar' => '<p>قديم</p>'.$figure, 'en' => '<p>Old</p>']]);
        $post->addMedia(UploadedFile::fake()->image('old.jpg'))->toMediaCollection('cover');

        return $post;
    }
}
