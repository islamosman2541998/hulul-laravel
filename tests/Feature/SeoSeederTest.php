<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Service;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use App\Settings\TrackingSettings;
use App\Support\Favicons;
use Database\Seeders\SeoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_every_text_fits_google_and_is_written_in_both_languages(): void
    {
        $all = SeoSeeder::pages() + SeoSeeder::services() + SeoSeeder::projects() + SeoSeeder::posts() + SeoSeeder::categories();
        $groups = [SeoSeeder::pages(), SeoSeeder::services(), SeoSeeder::projects(), SeoSeeder::posts(), SeoSeeder::categories()];
        $count = array_sum(array_map('count', $groups));
        $this->assertSame(44, $count); // 9 pages (with careers) + services, works, posts, categories

        foreach ($groups as $group) {
            foreach ($group as $id => [$title, $description]) {
                foreach (['ar', 'en'] as $l) {
                    $this->assertNotEmpty($title[$l] ?? null, "$id title $l");
                    $this->assertLessThanOrEqual(60, mb_strlen($title[$l]), "$id title $l is too long for Google: {$title[$l]}");
                    $len = mb_strlen($description[$l] ?? '');
                    $this->assertTrue($len >= 90 && $len <= 160, "$id description $l is $len characters");
                }
                $this->assertMatchesRegularExpression('/\p{Arabic}/u', $title['ar'].$description['ar'], "$id Arabic");
            }
        }
        $this->assertNotEmpty($all);
    }

    public function test_it_fills_empty_fields_and_keeps_dashboard_texts_unless_forced(): void
    {
        $about = Page::query()->create(['key' => 'about', 'title' => ['ar' => 'من نحن', 'en' => 'About'],
            'seo_title' => ['ar' => 'عنوان كتبه المدير'], 'is_active' => true]);
        $service = Service::query()->create(['name' => ['ar' => 'استراتيجية', 'en' => 'Strategy'], 'short' => ['ar' => 'خطة واضحة', 'en' => 'A clear plan'], 'slug' => 'strategy', 'is_active' => true, 'sort_order' => 1]);
        $other = Service::query()->create(['name' => ['ar' => 'أخرى', 'en' => 'Other'], 'slug' => 'not-listed', 'is_active' => true, 'sort_order' => 2]);

        $this->seed(SeoSeeder::class);

        $about->refresh();
        $this->assertSame('عنوان كتبه المدير', $about->getTranslation('seo_title', 'ar'), 'a dashboard text is kept');
        $this->assertSame('About Us | Hulul Marketing & Creative Agency', $about->getTranslation('seo_title', 'en'), 'the empty language is filled');
        $this->assertNotEmpty($about->getTranslation('seo_description', 'ar'));
        $this->assertSame('الاستراتيجية والاستشارات التسويقية | حلول', $service->refresh()->getTranslation('seo_title', 'ar'));
        $this->assertSame('', (string) $other->refresh()->getTranslation('seo_title', 'ar', false), 'unlisted items are left alone');

        $seo = app(SeoSettings::class)->refresh();
        $this->assertTrue($seo->indexnow_enabled);
        $this->assertStringContainsString("## Services\n{services}\n", (string) $seo->llms_txt);
        $this->get('/llms.txt')->assertOk()->assertSee('/services/strategy): A clear plan', false);

        config(['seo_seed.force' => true]);
        $this->seed(SeoSeeder::class);
        $this->assertSame('من نحن: وكالة تسويق وإبداع وتقنية | حلول', $about->refresh()->getTranslation('seo_title', 'ar'), 'force replaces');
    }

    public function test_ad_platform_ids_come_from_the_config_and_bad_ids_are_skipped(): void
    {
        config([
            'seo_seed.platforms' => ['gtm' => 'GTM-REAL1', 'meta' => 'not-a-number', 'ga4' => null],
            'seo_seed.events' => ['google_ads_lead_label' => 'LeadX'],
            'seo_seed.cookie_banner' => 'false',
            'seo_seed.verification' => ['google_verification' => 'gsc-code'],
        ]);

        $this->seed(SeoSeeder::class);

        $t = app(TrackingSettings::class)->refresh();
        $this->assertTrue($t->enabled('gtm'));
        $this->assertSame('GTM-REAL1', $t->id('gtm'));
        $this->assertFalse($t->enabled('meta'));
        $this->assertFalse($t->enabled('ga4'));
        $this->assertSame('LeadX', $t->google_ads_lead_label);
        $this->assertFalse($t->cookie_banner_enabled);
        $this->assertSame('gsc-code', app(SeoSettings::class)->refresh()->google_verification);
    }

    public function test_brand_files_are_installed_once_and_replaced_only_when_forced(): void
    {
        foreach (array_merge(['icon.png', 'og-default.jpg'], array_map(fn ($k) => "og-{$k}.jpg", Page::KEYS),
            array_map(fn ($k) => "og-cat-{$k}.jpg", array_keys(SeoSeeder::categories()))) as $file) {
            $this->assertFileExists(database_path("data/branding/{$file}"));
            [$w, $h] = getimagesize(database_path("data/branding/{$file}"));
            $this->assertSame($file === 'icon.png' ? [1024, 1024] : [1200, 630], [$w, $h], $file);
        }

        $about = Page::query()->create(['key' => 'about', 'title' => ['ar' => 'من نحن', 'en' => 'About'], 'is_active' => true]);
        $cat = Category::query()->create(['name' => ['ar' => 'الهوية', 'en' => 'Branding'], 'slug' => 'branding']);

        $this->seed(SeoSeeder::class);

        $b = app(BrandingSettings::class)->refresh();
        $this->assertSame('branding/icon.png', $b->favicon);
        $this->assertSame('branding/og-default.jpg', $b->default_og);
        Storage::disk('public')->assertExists(['branding/icon.png', 'branding/og-default.jpg']);
        foreach ([...array_map(fn ($s) => "icon-{$s}.png", Favicons::PNG_SIZES), 'apple-touch-icon.png', 'favicon.ico'] as $icon) {
            Storage::disk('public')->assertExists(Favicons::DIR.'/'.$icon);
        }
        $this->assertSame([512, 512], array_slice(getimagesize(Storage::disk('public')->path(Favicons::DIR.'/icon-512.png')), 0, 2));
        $this->assertSame('og-about.jpg', $about->getFirstMedia('og')?->file_name);
        $this->assertSame('og-cat-branding.jpg', $cat->getFirstMedia('og')?->file_name);

        $version = $b->favicon_version;
        $this->seed(SeoSeeder::class);
        $this->assertSame($version, app(BrandingSettings::class)->refresh()->favicon_version, 'a second run changes nothing');
        $this->assertCount(1, $about->refresh()->getMedia('og'));

        $home = $this->get('/')->assertOk();
        $home->assertSee(Storage::disk('public')->url('branding/og-default.jpg'), false);
        $home->assertSee(Favicons::DIR.'/icon-96.png', false);
        $this->get('/about')->assertOk()->assertSee('og-about', false);

        $about->getFirstMedia('og')->delete();
        $b->default_og = 'branding/mine.jpg';
        $b->save();
        Storage::disk('public')->put('branding/mine.jpg', 'x');
        $this->seed(SeoSeeder::class);
        $this->assertSame('branding/mine.jpg', app(BrandingSettings::class)->refresh()->default_og, 'an image chosen in the dashboard is kept');
        $this->assertNotNull($about->refresh()->getFirstMedia('og'), 'a missing page image is added again');

        config(['seo_seed.force' => true]);
        $this->seed(SeoSeeder::class);
        $this->assertSame('branding/og-default.jpg', app(BrandingSettings::class)->refresh()->default_og, 'force replaces');
    }
}
