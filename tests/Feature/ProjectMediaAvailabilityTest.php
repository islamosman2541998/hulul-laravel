<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectMediaAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_image_is_excluded_until_its_file_is_restored(): void
    {
        Storage::fake('public');
        $project = Project::query()->create([
            'slug' => 'sample-design',
            'title' => ['ar' => 'تصميم', 'en' => 'Design'],
            'type' => 'design',
            'media_items' => [['type' => 'image', 'data' => ['uid' => 'sample-image']]],
        ]);
        $media = $project->media()->create([
            'collection_name' => 'media',
            'name' => 'sample',
            'file_name' => 'sample.webp',
            'mime_type' => 'image/webp',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 1,
            'manipulations' => [],
            'custom_properties' => ['item' => 'sample-image', 'field' => 'file'],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        $this->assertFalse($project->hasCover());
        $this->assertCount(0, $project->mediaItems());

        Storage::disk('public')->put($media->id.'/sample.webp', 'image content');

        $this->assertTrue($project->hasCover());
        $this->assertCount(1, $project->mediaItems());
    }
}
