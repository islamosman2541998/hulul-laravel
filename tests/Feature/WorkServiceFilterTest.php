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

    public function test_home_work_section_has_the_work_page_filters_and_every_work_behind_them(): void
    {
        $this->seedWork();
        Project::query()->where('slug', 'logo-work')->update(['is_featured' => true]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-work-home', $html);
        // the website service has no featured work, but it is still a filter like on the work page
        $this->assertStringContainsString('data-filter="branding"', $html);
        $this->assertStringContainsString('data-filter="web-development"', $html);
        $this->assertStringNotContainsString('data-filter="crm"', $html);
        // "All" shows the featured work; the other work is there for its service filters, hidden until one is picked
        $this->assertMatchesRegularExpression('#<li class="wcard [^"]*" data-services="branding"\s+data-featured\s#', $html);
        $this->assertMatchesRegularExpression('#<li class="wcard [^"]* is-out" data-services="web-development branding"\s+style=#', $html);
        $this->assertLessThan(strpos($html, 'data-work-open="store-work"'), strpos($html, 'data-work-open="logo-work"'), 'featured works come first');
        $this->assertStringContainsString('"store-work":', $html, 'the viewer can open the extra work');
    }

    public function test_home_work_section_stays_hidden_without_featured_works(): void
    {
        $this->seedWork();

        $this->get('/')->assertOk()->assertDontSee(' data-work-home', false);
    }

    public function test_large_home_galleries_load_the_requested_service_separately_in_the_current_language(): void
    {
        $services = $this->seedWork();
        Project::query()->where('slug', 'logo-work')->update(['is_featured' => true]);
        for ($i = 1; $i <= 8; $i++) {
            $this->project('more-'.$i, 'Other work '.$i, $services['branding']);
        }
        $this->project('inactive', 'Hidden', $services['web'])->update(['is_active' => false]);
        Project::query()->where('slug', 'store-work')->update(['title' => ['en' => 'Shop', 'ar' => 'متجر']]);

        $home = $this->get('/ar')->assertOk()
            ->assertSee('data-work-open="logo-work"', false)
            ->assertSee('data-cards-url="'.url('ar/home/work/web-development').'"', false)
            ->assertDontSee('store-work')->assertDontSee('more-1')
            ->getContent();
        $this->assertSame(1, substr_count($home, 'data-empty>'));
        $this->assertSame(1, substr_count($home, 'data-filter-error>'));

        $response = $this->get('/ar/home/work/web-development')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertJsonCount(1, 'works')
            ->assertJsonPath('works.store-work.title', 'متجر')
            ->assertJsonPath('works.store-work.url', url('ar/work/store-work'));
        $this->assertStringContainsString('data-work-open="store-work"', $response->json('cards'));
        $this->assertStringNotContainsString('inactive', $response->json('cards'));
    }

    public function test_unknown_service_filter_returns_404(): void
    {
        $this->getJson('/home/work/unknown')->assertNotFound();
    }

    public function test_work_page_shows_every_work_without_the_home_marks(): void
    {
        $this->seedWork();

        $html = $this->get('/work')->assertOk()->getContent();
        $this->assertStringNotContainsString('data-work-home', $html);
        $this->assertStringNotContainsString('data-featured', $html);
        $this->assertStringNotContainsString(' is-out"', $html);
    }

    public function test_services_no_longer_have_a_work_category(): void
    {
        $this->assertFalse(Schema::hasColumn('services', 'work_category'));
        $this->assertArrayNotHasKey('workCats', trans('front'));
    }
}
