<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Redirect;
use App\Models\Service;
use App\Settings\ScriptsSettings;
use App\Settings\SeoSettings;
use App\Settings\TrackingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Once;
use Tests\TestCase;

/** Every SEO and tracking setting in the dashboard reaches the right place on the site. */
class SeoWiringTest extends TestCase
{
    use RefreshDatabase;

    private function seoSettings(): void
    {
        $s = app(SeoSettings::class);
        $s->title_template = '%title% %sep% %site%';
        $s->separator = '·';
        $s->site_name = ['ar' => 'حلول تجربة', 'en' => 'Hulul Test'];
        $s->default_description = ['ar' => 'وصف افتراضي للموقع', 'en' => 'Default site description'];
        $s->home_title = ['ar' => 'عنوان الرئيسية من الداشبورد', 'en' => 'Home title from dashboard'];
        $s->home_description = ['ar' => 'وصف الرئيسية من الداشبورد', 'en' => 'Home description from dashboard'];
        $s->alternate_name = 'HululEG';
        $s->org_name = ['ar' => 'مؤسسة حلول', 'en' => 'Hulul Org'];
        $s->org_logo = 'https://example.com/logo.png';
        $s->org_email = 'seo@example.com';
        $s->org_phone = '+201000000000';
        $s->google_verification = 'google-code-123';
        $s->bing_verification = 'bing-code-456';
        $s->yandex_verification = 'yandex-code-789';
        $s->robots_extra = 'Disallow: /private-test/';
        $s->llms_txt = "# Hulul\n> test llms";
        $s->save();
    }

    private function service(array $over = []): Service
    {
        return Service::query()->create(array_merge([
            'name' => ['ar' => 'خدمة', 'en' => 'Service'], 'slug' => 'seo-service', 'short' => ['ar' => 'مختصر', 'en' => 'Short'],
            'intro' => ['ar' => 'مقدمة', 'en' => 'Intro'], 'is_active' => true, 'sort_order' => 1,
        ], $over));
    }

    public function test_site_wide_seo_settings_reach_every_page(): void
    {
        $this->seoSettings();

        $home = $this->get('/ar')->assertOk()->getContent();
        $this->assertStringContainsString('<title>عنوان الرئيسية من الداشبورد</title>', $home);
        $this->assertStringContainsString('<meta name="description" content="وصف الرئيسية من الداشبورد">', $home);
        $this->assertStringContainsString('<meta property="og:site_name" content="حلول تجربة">', $home);
        $this->assertStringContainsString('<meta name="google-site-verification" content="google-code-123">', $home);
        $this->assertStringContainsString('<meta name="msvalidate.01" content="bing-code-456">', $home);
        $this->assertStringContainsString('<meta name="yandex-verification" content="yandex-code-789">', $home);

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $home, $m);
        $graph = collect(json_decode($m[1], true)['@graph'] ?? json_decode($m[1], true));
        $org = $graph->firstWhere('@type', 'Organization');
        $site = $graph->firstWhere('@type', 'WebSite');
        $this->assertSame('مؤسسة حلول', $org['name']);
        $this->assertSame('https://example.com/logo.png', $org['logo']['url']);
        $this->assertSame('seo@example.com', $org['email']);
        $this->assertSame('+201000000000', $org['telephone']);
        $this->assertSame('HululEG', $site['alternateName']);
        $this->assertSame('حلول تجربة', $site['name']);

        $this->get('/')->assertOk()->assertSee('<title>Home title from dashboard</title>', escape: false);

        // a page with no SEO of its own: title template + default description
        Page::query()->create(['key' => 'about', 'title' => ['ar' => 'من نحن', 'en' => 'About'], 'is_active' => true, 'status' => 'published']);
        Once::flush(); // pages are memoized per request; a test makes several
        $about = $this->get('/ar/about')->assertOk()->getContent();
        $this->assertStringContainsString('<title>من نحن · حلول تجربة</title>', $about);
        $this->assertStringContainsString('<meta name="description" content="وصف افتراضي للموقع">', $about);

        $robots = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Disallow: /private-test/', $robots);
        $this->assertStringContainsString('Disallow: /'.trim(config('hulul.admin_path'), '/').'/', $robots);
        $this->assertStringContainsString('Sitemap: '.url('sitemap.xml'), $robots);
        $this->get('/llms.txt')->assertOk()->assertSee('> test llms', escape: false);
        $this->get('/'.app(SeoSettings::class)->indexnow_key.'.txt')->assertOk();
    }

    public function test_an_items_own_seo_fields_win_and_noindex_leaves_the_sitemap(): void
    {
        $this->seoSettings();
        $this->service([
            'seo_title' => ['ar' => 'عنوان SEO خاص', 'en' => 'Own SEO title'],
            'seo_description' => ['ar' => 'وصف SEO خاص', 'en' => 'Own SEO description'],
            'og_title' => ['ar' => 'عنوان المشاركة', 'en' => 'Share title'],
            'og_description' => ['ar' => 'وصف المشاركة', 'en' => 'Share description'],
            'seo_canonical' => 'https://example.com/original',
            'marketing_head_script' => '<script>window.serviceOnly=1</script>',
        ]);
        $tracking = app(TrackingSettings::class);
        $tracking->cookie_banner_enabled = false;
        $tracking->save();

        $html = $this->get('/ar/services/seo-service')->assertOk()->getContent();
        $this->assertStringContainsString('<title>عنوان SEO خاص</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="وصف SEO خاص">', $html);
        $this->assertStringContainsString('<meta property="og:title" content="عنوان المشاركة">', $html);
        $this->assertStringContainsString('<meta property="og:description" content="وصف المشاركة">', $html);
        $this->assertStringContainsString('<meta name="twitter:title" content="عنوان المشاركة">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://example.com/original">', $html);
        $this->assertStringContainsString('window.serviceOnly=1', $html);
        $this->assertStringContainsString('index, follow', $html);
        $this->assertStringContainsString('services/seo-service', $this->get('/sitemap-services.xml')->getContent());

        Service::query()->where('slug', 'seo-service')->sole()->update(['noindex' => true]);
        Cache::flush();
        Once::flush();
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $this->get('/ar/services/seo-service')->getContent());
        $this->assertStringNotContainsString('services/seo-service', $this->get('/sitemap-services.xml')->getContent());
    }

    public function test_seo_fields_filled_in_one_language_stay_in_that_language(): void
    {
        $this->seoSettings();
        $this->service([
            'seo_title' => ['en' => 'English SEO title'],
            'seo_description' => ['en' => 'English SEO description'],
            'og_title' => ['en' => 'English share title'],
        ]);

        $ar = $this->get('/ar/services/seo-service')->assertOk()->getContent();
        $this->assertStringContainsString('<title>خدمة · حلول تجربة</title>', $ar);
        $this->assertStringNotContainsString('English SEO', $ar);
        $this->assertStringNotContainsString('English share title', $ar);

        $en = $this->get('/services/seo-service')->assertOk()->getContent();
        $this->assertStringContainsString('<title>English SEO title</title>', $en);
        $this->assertStringContainsString('<meta property="og:title" content="English share title">', $en);
    }

    public function test_dashboard_redirects_work(): void
    {
        Redirect::query()->create(['from_path' => 'old-page', 'to_path' => '/ar/contact', 'status' => 301, 'is_active' => true]);

        $this->get('/old-page')->assertStatus(301)->assertRedirectContains('/ar/contact');
        $this->assertSame(1, Redirect::query()->sole()->hits);
    }

    /** One valid ID per platform, as the dashboard accepts them. */
    private const IDS = [
        'gtm' => 'GTM-ABC123', 'ga4' => 'G-ABC123', 'google_ads' => 'AW-123456789', 'meta' => '1234567890',
        'tiktok' => 'CABC123', 'snapchat' => '12345678-1234-1234-1234-123456789012', 'x' => 'o1abc',
        'linkedin' => '7654321', 'pinterest' => '2612345678901', 'clarity' => 'abc123xyz',
    ];

    public function test_every_ad_platform_loads_with_its_id_after_consent(): void
    {
        $tracking = app(TrackingSettings::class);
        $tracking->cookie_banner_enabled = true;
        $tracking->platforms = collect(self::IDS)->map(fn ($id) => ['enabled' => true, 'id' => $id])->all();
        $tracking->google_ads_lead_label = 'LeadLabel1';
        $tracking->google_ads_whatsapp_label = 'WaLabel2';
        $tracking->x_lead_event_id = 'tw-o1abc-lead';
        $tracking->linkedin_lead_conversion_id = '111';
        $tracking->save();

        $markers = [
            'gtm' => "'dataLayer','GTM-ABC123'", 'ga4' => 'gtag/js?id=G-ABC123', 'google_ads' => "gtag('config', 'AW-123456789')",
            'meta' => "fbq('init', '1234567890')", 'tiktok' => "ttq.load('CABC123')", 'snapchat' => "snaptr('init','12345678-1234-1234-1234-123456789012')",
            'x' => "twq('config','o1abc')", 'linkedin' => "_linkedin_data_partner_ids.push('7654321')", 'pinterest' => "pintrk('load','2612345678901')",
            'clarity' => "'clarity','script','abc123xyz'",
        ];

        // before consent: no tag at all, and Google consent defaults to denied
        $before = $this->get('/ar')->assertOk()->getContent();
        foreach ($markers as $platform => $marker) {
            $this->assertStringNotContainsString($marker, $before, "$platform loads before consent");
        }
        $this->assertStringContainsString("ad_storage:'denied'", $before);

        $after = $this->withHeader('Cookie', 'hulul_tracking_consent=accepted')->get('/ar')->assertOk()->getContent();
        foreach ($markers as $platform => $marker) {
            $this->assertStringContainsString($marker, $after, "$platform is missing after consent");
        }
        $this->assertStringContainsString("ad_storage:'granted'", $after);
        $this->assertStringContainsString('ns.html?id=GTM-ABC123', $after);
        preg_match("#window.hululTrackingConfig=JSON.parse\('(.*?)'\);#", $after, $cfg);
        $config = json_decode(json_decode('"'.$cfg[1].'"'), true);
        $this->assertTrue($config['active']);
        $this->assertSame('LeadLabel1', $config['googleAdsLeadLabel']);
        $this->assertSame('WaLabel2', $config['googleAdsWhatsappLabel']);
        $this->assertSame('tw-o1abc-lead', $config['xLeadEventId']);
        $this->assertSame('111', $config['linkedinLeadConversionId']);
        $this->assertSame('GTM-ABC123', $config['platforms']['gtm']['id']);

        // tags load on inner pages too
        Page::query()->create(['key' => 'contact', 'title' => ['ar' => 'تواصل', 'en' => 'Contact'], 'is_active' => true, 'status' => 'published']);
        Once::flush();
        $contact = $this->withHeader('Cookie', 'hulul_tracking_consent=accepted')->get('/ar/contact')->assertOk()->getContent();
        $this->assertStringContainsString($markers['meta'], $contact);

        // a platform switched off is not loaded even with an ID
        $tracking->platforms = array_replace($tracking->platforms, ['meta' => ['enabled' => false, 'id' => '1234567890']]);
        $tracking->save();
        $this->assertStringNotContainsString($markers['meta'], $this->withHeader('Cookie', 'hulul_tracking_consent=accepted')->get('/ar')->getContent());
    }

    public function test_tags_load_for_everyone_when_the_cookie_banner_is_off(): void
    {
        $tracking = app(TrackingSettings::class);
        $tracking->cookie_banner_enabled = false;
        $tracking->platforms = array_replace($tracking->platforms, ['meta' => ['enabled' => true, 'id' => '1234567890']]);
        $tracking->save();

        $html = $this->get('/ar')->assertOk()->getContent();
        $this->assertStringContainsString("fbq('init', '1234567890')", $html);
        $this->assertStringNotContainsString('data-consent-banner', $html);
    }

    public function test_custom_script_slots_render_in_their_place(): void
    {
        $tracking = app(TrackingSettings::class);
        $tracking->cookie_banner_enabled = false;
        $tracking->save();
        $scripts = app(ScriptsSettings::class);
        $slots = $scripts->slots;
        foreach (['head_start', 'head_end', 'body_start', 'body_end'] as $slot) {
            $slots[$slot] = ['enabled' => true, 'code' => "<script>window.slot_{$slot}=1</script>"];
        }
        $scripts->slots = $slots;
        $scripts->save();

        $html = $this->get('/ar')->assertOk()->getContent();
        [$head, $body] = explode('</head>', $html, 2);
        $this->assertStringContainsString('window.slot_head_start=1', $head);
        $this->assertStringContainsString('window.slot_head_end=1', $head);
        $this->assertLessThan(strpos($head, '<title>'), strpos($head, 'window.slot_head_start=1'), 'head_start comes before the rest of the head');
        $this->assertStringContainsString('window.slot_body_start=1', $body);
        $this->assertLessThan(strpos($body, '<main'), strpos($body, 'window.slot_body_start=1'));
        $this->assertGreaterThan(strpos($body, '</main>'), strpos($body, 'window.slot_body_end=1'));
    }
}
