<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Service;
use App\Settings\SeoSettings;
use App\Settings\TrackingSettings;
use Database\Seeders\SeoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_text_fits_google_and_is_written_in_both_languages(): void
    {
        $all = SeoSeeder::pages() + SeoSeeder::services() + SeoSeeder::projects() + SeoSeeder::posts() + SeoSeeder::categories();
        $groups = [SeoSeeder::pages(), SeoSeeder::services(), SeoSeeder::projects(), SeoSeeder::posts(), SeoSeeder::categories()];
        $count = array_sum(array_map('count', $groups));
        $this->assertSame(43, $count);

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
        $service = Service::query()->create(['name' => ['ar' => 'استراتيجية', 'en' => 'Strategy'], 'slug' => 'strategy', 'is_active' => true, 'sort_order' => 1]);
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
        $this->assertStringContainsString('services/strategy', (string) $seo->llms_txt);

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
}
