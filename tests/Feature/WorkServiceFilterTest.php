<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The work page filters by service (the separate work categories were removed on 22 Dec 2026). */
class WorkServiceFilterTest extends TestCase
{
    use RefreshDatabase;

    private function service(string $slug, string $ar, string $en, int $order): Service
    {
        return Service::query()->create([
            'slug' => $slug,
            'name' => ['ar' => $ar, 'en' => $en],
            'short' => ['ar' => 'وصف', 'en' => 'Description'],
            'sort_order' => $order,
        ]);
    }

    /** A visible project: the public lists only show works that have a cover. */
    private function project(string $slug, string $title, Service ...$services): Project
    {
        $project = Project::query()->create(['slug' => $slug, 'title' => ['ar' => $title, 'en' => $title]]);
        $media = $project->media()->create([
            'collection_name' => 'cover_image', 'name' => 'cover', 'file_name' => 'cover.webp', 'mime_type' => 'image/webp',
            'disk' => 'public', 'conversions_disk' => 'public', 'size' => 1, 'manipulations' => [], 'custom_properties' => [],
            'generated_conversions' => [], 'responsive_images' => [],
        ]);
        Storage::disk('public')->put($media->id.'/cover.webp', 'image content');
        $project->services()->attach(collect($services)->pluck('id'));

        return $project;
    }

    /**
     * @return array{branding: Service, web: Service, empty: Service}
     */
    private function seedWork(): array
    {
        Storage::fake('public');
        Page::query()->create(['key' => 'work', 'title' => ['ar' => 'أعمالنا', 'en' => 'Our work'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);
        $web = $this->service('web-development', 'المواقع', 'Websites', 2);
        $branding = $this->service('branding', 'الهوية', 'Branding', 1);
        $empty = $this->service('crm', 'إدارة العملاء', 'CRM Solutions', 3);
        $this->project('logo-work', 'Logo work', $branding);
        $this->project('store-work', 'Store work', $web, $branding);

        return ['branding' => $branding, 'web' => $web, 'empty' => $empty];
    }

    public function test_work_page_filters_by_the_services_that_have_works_in_their_order(): void
    {
        $this->seedWork();

        $this->get('/work')->assertOk()
            ->assertSeeInOrder([
                'data-filter="all"',
                '<button type="button" data-filter="branding" aria-pressed="false">Branding</button>',
                '<button type="button" data-filter="web-development" aria-pressed="false">Websites</button>',
            ], false)
            ->assertDontSee('data-filter="crm"', false)
            ->assertDontSee('data-cat=', false)
            ->assertDontSee('Content &amp; Production', false);
    }

    public function test_each_card_carries_every_service_of_its_work(): void
    {
        $this->seedWork();

        $this->get('/work')->assertOk()
            ->assertSee('data-services="branding"', false)
            ->assertSee('data-services="web-development branding"', false);
    }

    public function test_arabic_work_page_names_the_filters_in_arabic(): void
    {
        $this->seedWork();

        $this->get('/ar/work')->assertOk()
            ->assertSee('<button type="button" data-filter="branding" aria-pressed="false">الهوية</button>', false)
            ->assertSee('<button type="button" data-filter="web-development" aria-pressed="false">المواقع</button>', false);
    }

    public function test_home_work_section_uses_the_same_service_filters(): void
    {
        $services = $this->seedWork();
        Project::query()->update(['is_featured' => true]);

        $this->get('/')->assertOk()
            ->assertSee('data-filter="'.$services['branding']->slug.'"', false)
            ->assertDontSee('data-filter="crm"', false);
    }

    public function test_services_no_longer_have_a_work_category(): void
    {
        $this->assertFalse(Schema::hasColumn('services', 'work_category'));
        $this->assertArrayNotHasKey('workCats', trans('front'));
    }
}
