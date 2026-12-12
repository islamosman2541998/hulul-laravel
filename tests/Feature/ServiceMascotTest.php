<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Support\Front;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceMascotTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_uploaded_mascot_uses_the_original_design_asset(): void
    {
        $service = Service::query()->create([
            'slug' => 'strategy',
            'name' => ['ar' => 'الاستراتيجية', 'en' => 'Strategy'],
        ]);
        $service->media()->create([
            'collection_name' => 'mascot',
            'name' => 'missing-mascot',
            'file_name' => 'missing-mascot.png',
            'mime_type' => 'image/png',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 1,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        $html = Front::mascot($service)->toHtml();

        $this->assertStringContainsString('/assets/img/mascots/presentation.png', $html);
        $this->assertStringNotContainsString('/storage/', $html);
    }

    public function test_missing_seeded_hero_uses_the_original_design_photo(): void
    {
        $service = Service::query()->create([
            'slug' => 'strategy',
            'name' => ['ar' => 'الاستراتيجية', 'en' => 'Strategy'],
        ]);
        $hero = $service->media()->create([
            'collection_name' => 'hero',
            'name' => 'missing-hero',
            'file_name' => 'missing-hero.jpg',
            'mime_type' => 'image/jpeg',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 1,
            'manipulations' => [],
            'custom_properties' => ['source' => 'pexels', 'pexels_id' => 7693745],
            'generated_conversions' => ['og' => true],
            'responsive_images' => [],
        ]);

        $html = Front::media($hero, '', 1600)->toHtml();

        $this->assertStringContainsString('https://images.pexels.com/photos/7693745/pexels-photo-7693745.jpeg', $html);
        $this->assertStringNotContainsString('/storage/', $html);

        $shareImage = Seo::image($service, 'Strategy');
        $this->assertStringContainsString('https://images.pexels.com/photos/7693745/pexels-photo-7693745.jpeg', $shareImage['url']);
        $this->assertStringNotContainsString('/storage/', $shareImage['url']);
    }
}
