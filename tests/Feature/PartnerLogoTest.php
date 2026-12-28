<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Support\Front;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PartnerLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_large_logos_get_a_smaller_copy_with_intrinsic_dimensions(): void
    {
        Storage::fake('public');
        $partner = Partner::query()->create(['name' => 'Client', 'sort_order' => 1]);
        $media = $partner->addMedia(UploadedFile::fake()->image('logo.png', 1000, 500))->toMediaCollection('logo');
        $this->assertTrue($media->hasGeneratedConversion('logo-small'));

        $url = Front::partnerLogo($media);
        $this->assertStringContainsString('logo-small.webp', $url);
        $this->assertSame('width="288" height="144"', (string) Front::imageDimensions($url));
        $this->assertFileExists($media->getPath());
    }

    public function test_missing_seeded_logo_uses_the_original_design_asset(): void
    {
        $partner = Partner::query()->create(['name' => 'ACDelco', 'sort_order' => 1]);
        $partner->media()->create([
            'collection_name' => 'logo',
            'name' => 'partner-2',
            'file_name' => 'partner-2.webp',
            'mime_type' => 'image/webp',
            'disk' => 'public',
            'conversions_disk' => 'public',
            'size' => 1,
            'manipulations' => [],
            'custom_properties' => [],
            'generated_conversions' => [],
            'responsive_images' => [],
        ]);

        $this->assertSame(asset('assets/img/partners/partner-2.webp'), Front::partnerLogo($partner->getFirstMedia('logo')));
    }
}
