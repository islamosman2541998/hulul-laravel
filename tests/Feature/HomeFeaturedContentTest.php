<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeFeaturedContentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The home page follows the featured toggles even when legacy source settings request all or latest.
     */
    public function test_home_shows_only_featured_services_and_projects(): void
    {
        Storage::fake('public');

        Service::query()->create([
            'slug' => 'featured-service',
            'name' => ['ar' => 'خدمة مميزة', 'en' => 'Featured service'],
            'short' => ['ar' => 'وصف مميز', 'en' => 'Featured description'],
            'is_featured' => true,
        ]);
        Service::query()->create([
            'slug' => 'regular-service',
            'name' => ['ar' => 'خدمة عادية', 'en' => 'Regular service'],
            'short' => ['ar' => 'وصف عادي', 'en' => 'Regular description'],
            'is_featured' => false,
        ]);

        $featuredProject = Project::query()->create([
            'slug' => 'featured-project',
            'title' => ['ar' => 'عمل مميز', 'en' => 'Featured project'],
            'is_featured' => true,
        ]);
        $regularProject = Project::query()->create([
            'slug' => 'regular-project',
            'title' => ['ar' => 'عمل عادي', 'en' => 'Regular project'],
            'is_featured' => false,
        ]);
        foreach ([$featuredProject, $regularProject] as $project) {
            $media = $project->media()->create([
                'collection_name' => 'cover_image',
                'name' => 'cover',
                'file_name' => 'cover.webp',
                'mime_type' => 'image/webp',
                'disk' => 'public',
                'conversions_disk' => 'public',
                'size' => 1,
                'manipulations' => [],
                'custom_properties' => [],
                'generated_conversions' => [],
                'responsive_images' => [],
            ]);
            Storage::disk('public')->put($media->id.'/cover.webp', 'image content');
        }

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<span class="svx__name">Featured service</span>', false)
            ->assertDontSee('<span class="svx__name">Regular service</span>', false)
            ->assertSee('Featured project');
        // other works are only there for the service filters: hidden under "All"
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('#<li class="wcard [^"]*"[^>]*data-featured[^>]*>\s*<a [^>]*data-work-open="featured-project"#', $html);
        $this->assertMatchesRegularExpression('#<li class="wcard [^"]* is-out"(?:(?!data-featured)[^>])*>\s*<a [^>]*data-work-open="regular-project"#', $html);
    }
}
