<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Tests\TestCase;

/** PageSpeed fixes (30 Dec 2026): sized pictures in articles (no layout shift) and the cached work page cards. */
class PerformanceFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_pictures_carry_their_width_and_height(): void
    {
        Storage::fake('public');
        Storage::disk('public')->putFileAs('posts/blocks', UploadedFile::fake()->image('figure.png', 640, 480), 'figure.png');
        Storage::disk('public')->putFileAs('posts/blocks', UploadedFile::fake()->image('gallery.png', 300, 200), 'gallery.png');
        $figure = '<div data-type="customBlock" data-config="'.e(json_encode(['image' => 'posts/blocks/figure.png', 'alt' => 'figure'])).'" data-id="figure"></div>';
        $gallery = '<div data-type="customBlock" data-config="'.e(json_encode(['images' => [['image' => 'posts/blocks/gallery.png', 'alt' => 'gallery']]])).'" data-id="gallery"></div>';
        Post::query()->create([
            'slug' => 'sized-pictures', 'title' => ['ar' => 'صور', 'en' => 'Pictures'],
            'body' => ['ar' => '<p>نص</p>'.$figure.$gallery, 'en' => '<p>Text</p>'.$figure.$gallery],
            'status' => 'published', 'published_at' => now(),
        ]);

        $this->get('/blog/sized-pictures')->assertOk()
            ->assertSee('posts/blocks/figure.png" width="640" height="480" alt="figure"', false)
            ->assertSee('posts/blocks/gallery.png" width="300" height="200" alt="gallery"', false);
    }

    public function test_every_page_preloads_the_body_and_heading_fonts_of_its_language(): void
    {
        Post::query()->create(['slug' => 'fonts', 'title' => ['ar' => 'خطوط', 'en' => 'Fonts'], 'body' => ['ar' => '<p>نص</p>', 'en' => '<p>Text</p>'], 'status' => 'published', 'published_at' => now()]);

        $this->get('/ar/blog/fonts')->assertOk()
            ->assertSee('fonts/HacenTunisia-Bold.woff2" as="font"', false)
            ->assertSee('fonts/HacenTunisia-Light.woff2" as="font"', false);
        $this->get('/blog/fonts')->assertOk()
            ->assertSee('fonts/MyriadPro-Light.woff2" as="font"', false)
            ->assertDontSee('HacenTunisia-Light.woff2" as="font"', false);
    }

    public function test_work_page_cards_are_cached_until_a_work_changes(): void
    {
        Storage::fake('public');
        Page::query()->create(['key' => 'work', 'title' => ['ar' => 'أعمالنا', 'en' => 'Our work'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);
        $service = Service::query()->create(['slug' => 'branding', 'name' => ['ar' => 'الهوية', 'en' => 'Branding'], 'short' => ['ar' => 'وصف', 'en' => 'Description']]);
        $logo = $this->project('logo-work', 'Logo work', $service);

        $this->get('/work')->assertOk()->assertSee('Logo work');

        // a change that does not touch the work's edit time is not seen: the cards come from the cache
        DB::table('projects')->where('id', $logo->id)->update(['title' => json_encode(['ar' => 'Silent', 'en' => 'Silent'])]);
        Once::flush(); // the lists are read once per request; a test makes several
        $this->get('/work')->assertOk()->assertSee('Logo work')->assertDontSee('Silent');

        // a dashboard edit (new edit time) or a new work builds the cards again
        $this->travel(1)->minutes();
        $logo->refresh()->update(['title' => ['ar' => 'Renamed work', 'en' => 'Renamed work']]);
        $this->project('store-work', 'Store work', $service);
        Once::flush();
        $this->get('/work')->assertOk()->assertSee('Renamed work')->assertSee('Store work')->assertDontSee('Logo work');
    }

    /** A visible work: the public lists only show works that have a cover. */
    private function project(string $slug, string $title, Service $service): Project
    {
        $project = Project::query()->create(['slug' => $slug, 'title' => ['ar' => $title, 'en' => $title]]);
        $media = $project->media()->create([
            'collection_name' => 'cover_image', 'name' => 'cover', 'file_name' => 'cover.webp', 'mime_type' => 'image/webp',
            'disk' => 'public', 'conversions_disk' => 'public', 'size' => 1, 'manipulations' => [], 'custom_properties' => [],
            'generated_conversions' => [], 'responsive_images' => [],
        ]);
        Storage::disk('public')->put($media->id.'/cover.webp', 'image content');
        $project->services()->attach($service->id);

        return $project;
    }
}
