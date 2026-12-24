<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The work's own page shows its pictures side by side; each one opens the viewer at itself. */
class WorkShowMediaGridTest extends TestCase
{
    use RefreshDatabase;

    private function image(Project $project, string $uid): void
    {
        $media = $project->media()->create([
            'collection_name' => 'media', 'name' => $uid, 'file_name' => $uid.'.webp', 'mime_type' => 'image/webp',
            'disk' => 'public', 'conversions_disk' => 'public', 'size' => 1, 'manipulations' => [],
            'custom_properties' => ['item' => $uid, 'field' => 'file'], 'generated_conversions' => [], 'responsive_images' => [],
        ]);
        Storage::disk('public')->put($media->id.'/'.$uid.'.webp', 'image content');
    }

    public function test_pictures_in_a_row_share_a_grid_and_wide_media_keep_the_full_width(): void
    {
        Storage::fake('public');
        $project = Project::query()->create([
            'slug' => 'ramadan-posts',
            'title' => ['ar' => 'تصميمات رمضان', 'en' => 'Ramadan posts'],
            'type' => 'design',
            'media_items' => [
                ['type' => 'image', 'data' => ['uid' => 'one']],
                ['type' => 'image', 'data' => ['uid' => 'two']],
                ['type' => 'image', 'data' => ['uid' => 'three']],
                ['type' => 'embed', 'data' => ['uid' => 'clip', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']],
                ['type' => 'image', 'data' => ['uid' => 'four']],
            ],
        ]);
        foreach (['one', 'two', 'three', 'four'] as $uid) {
            $this->image($project, $uid);
        }

        $html = $this->get('/work/ramadan-posts')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<div class="wgal wgal--3">(?:(?!</div>\s*<figure class="wmedia wmedia--embed").)*data-work-at="0"(?:.(?!wgal))*data-work-at="1"(?:.(?!wgal))*data-work-at="2"#s', $html);
        $this->assertMatchesRegularExpression('#data-work-at="2".*<figure class="wmedia wmedia--embed">.*<div class="wgal wgal--1">\s*<figure class="wmedia wmedia--image"><a class="wmedia__open"[^>]*data-work-open="ramadan-posts" data-work-at="4" data-work-stay>#s', $html);
        $this->assertSame(4, substr_count($html, 'class="wmedia__open"'));
        $this->assertStringContainsString('"ramadan-posts":{', $html, 'the viewer has this work');
        $this->assertStringContainsString('assets/js/work-viewer.js', $html);
    }
}
