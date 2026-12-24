<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Website works: a plain cover on the card; the desktop and phone frames on their own page (they scroll by themselves). */
class WebsiteWorkDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function file(Project $project, string $collection, string $name, array $props = []): void
    {
        $media = $project->media()->create([
            'collection_name' => $collection, 'name' => $name, 'file_name' => $name.'.webp', 'mime_type' => 'image/webp',
            'disk' => 'public', 'conversions_disk' => 'public', 'size' => 1, 'manipulations' => [],
            'custom_properties' => $props, 'generated_conversions' => [], 'responsive_images' => [],
        ]);
        Storage::disk('public')->put($media->id.'/'.$name.'.webp', 'image content');
    }

    private function websiteWork(): Project
    {
        Storage::fake('public');
        Page::query()->create(['key' => 'work', 'title' => ['ar' => 'أعمالنا', 'en' => 'Our work'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);
        $project = Project::query()->create([
            'slug' => 'sauce-site',
            'title' => ['ar' => 'موقع الصوص', 'en' => 'Sauce site'],
            'type' => 'website',
            'website_url' => 'https://www.sauce.example',
            'media_items' => [['type' => 'website', 'data' => ['uid' => 'home']]],
        ]);
        $this->file($project, 'cover_image', 'mockup');
        $this->file($project, 'media', 'desktop', ['item' => 'home', 'field' => 'file']);
        $this->file($project, 'media', 'phone', ['item' => 'home', 'field' => 'mobile']);

        return $project;
    }

    public function test_a_website_card_shows_its_cover_image_only(): void
    {
        $this->websiteWork();

        $html = $this->get('/work')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<li class="wcard wcard--image"#', $html);
        $this->assertMatchesRegularExpression('#<span class="wcard__media">\s*<img class="" src="[^"]*mockup\.webp"#', $html);
        $this->assertDoesNotMatchRegularExpression('#<span class="wcard__media">(?:(?!</span>\s*<span class="wcard__shade").)*desktop\.webp#s', $html);
    }

    public function test_the_work_page_shows_the_desktop_and_phone_frames(): void
    {
        $this->websiteWork();

        $html = $this->get('/work/sauce-site')->assertOk()->getContent();

        $this->assertStringContainsString('assets/js/work-viewer.js', $html);
        $this->assertMatchesRegularExpression('#<div class="wsite">\s*<div class="wsite__browser">.*desktop\.webp.*</div></div>\s*<div class="wsite__phone"[^>]*><div class="wsite__scroll" tabindex="0"><img[^>]*phone\.webp#s', $html);
    }
}
