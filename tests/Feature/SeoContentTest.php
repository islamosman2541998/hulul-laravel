<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use App\Models\SuccessStory;
use App\Settings\SeoSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Tests\TestCase;

/** SEO content (30 Dec 2026, Search Console review): long service pages with their questions and work, full legal texts, ad works with their stories. */
class SeoContentTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_12_30_000001_fill_service_pages_legal_texts_and_ad_work_stories.php';

    public function test_a_service_page_shows_its_long_text_its_questions_and_its_work(): void
    {
        Storage::fake('public');
        $service = $this->service('branding', body: ['ar' => '<h2>هوية تبقى في الذاكرة</h2><p>نص طويل.</p>', 'en' => '<h2>An identity that stays memorable</h2><p>Long text.</p>']);
        Faq::query()->create(['question' => ['ar' => 'ما الفرق بين الشعار والهوية؟', 'en' => 'Logo or identity?'], 'answer' => ['ar' => 'الشعار جزء من الهوية.', 'en' => 'The logo is part of the identity.'], 'show_on_home' => false, 'service_id' => $service->id]);
        $this->project('elite-identity', 'Elite identity', $service);

        $this->get('/services/branding')->assertOk()
            ->assertSeeInOrder(['<h2>An identity that stays memorable</h2>', 'Our work in Branding', 'Elite identity', 'Questions about Branding', 'Logo or identity?'], false)
            ->assertSee('"@type":"FAQPage"', false);
        Once::flush();
        $this->get('/ar/services/branding')->assertOk()
            ->assertSee('<h2>هوية تبقى في الذاكرة</h2>', false)
            ->assertSee('أسئلة شائعة عن الهوية')
            ->assertSee('الشعار جزء من الهوية.');
    }

    public function test_a_service_without_long_text_or_questions_keeps_its_short_page(): void
    {
        $this->service('strategy');

        $this->get('/services/strategy')->assertOk()
            ->assertDontSee('class="sec sbody"', false)
            ->assertDontSee('FAQPage');
    }

    public function test_service_questions_stay_off_the_home_page(): void
    {
        $service = $this->service('branding');
        Faq::query()->create(['question' => ['ar' => 'سؤال الخدمة؟', 'en' => 'A service question?'], 'answer' => ['ar' => 'جواب.', 'en' => 'Answer.'], 'show_on_home' => false, 'service_id' => $service->id]);

        $this->get('/')->assertOk()->assertDontSee('A service question?');
    }

    public function test_the_migration_fills_only_what_is_still_empty_or_a_placeholder(): void
    {
        Page::query()->updateOrCreate(['key' => 'privacy'], ['title' => ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy'], 'status' => 'published', 'published_at' => now(), 'is_active' => true,
            'body' => ['ar' => '<p>سيُضاف نص سياسة الخصوصية المعتمد هنا قبل الإطلاق.</p>', 'en' => '<p>The approved Privacy Policy text will be added here before launch.</p>']]);
        $written = '<p>'.str_repeat('Our own terms, written by the team. ', 20).'</p>';
        Page::query()->updateOrCreate(['key' => 'terms'], ['title' => ['ar' => 'الشروط', 'en' => 'Terms'], 'status' => 'published', 'published_at' => now(), 'is_active' => true,
            'body' => ['ar' => '<p>سيُضاف النص قبل الإطلاق.</p>', 'en' => $written]]);
        $empty = $this->service('branding');
        $edited = $this->service('strategy', body: ['ar' => '<p>نص كتبه الفريق.</p>']);
        Faq::query()->create(['question' => ['ar' => 'سؤال موجود؟', 'en' => 'Existing?'], 'answer' => ['ar' => 'نعم.', 'en' => 'Yes.'], 'show_on_home' => false, 'service_id' => $edited->id]);

        $this->migrate();
        $this->migrate(); // a second run changes nothing

        $privacy = Page::query()->where('key', 'privacy')->first();
        $this->assertStringContainsString('آخر تحديث: 30 ديسمبر 2026', $privacy->getTranslation('body', 'ar'));
        $this->assertStringContainsString('Last updated: 30 December 2026', $privacy->getTranslation('body', 'en'));
        $terms = Page::query()->where('key', 'terms')->first();
        $this->assertSame($written, $terms->getTranslation('body', 'en'));
        $this->assertStringContainsString('القانون المطبق', $terms->getTranslation('body', 'ar'));

        $this->assertStringContainsString('<h2>Brand identity design', $empty->refresh()->getTranslation('body', 'en'));
        $this->assertSame(5, Faq::query()->where('service_id', $empty->id)->where('show_on_home', false)->count());
        $this->assertSame('<p>نص كتبه الفريق.</p>', $edited->refresh()->getTranslation('body', 'ar'));
        $this->assertStringContainsString('<h2>A marketing strategy', $edited->getTranslation('body', 'en'));
        $this->assertSame(1, Faq::query()->where('service_id', $edited->id)->count());
    }

    public function test_the_legal_pages_show_their_headings_and_links(): void
    {
        Page::query()->updateOrCreate(['key' => 'privacy'], ['title' => ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy'], 'status' => 'published', 'published_at' => now(), 'is_active' => true, 'body' => ['ar' => '<p>قبل الإطلاق.</p>', 'en' => '<p>Before launch.</p>']]);
        $this->migrate();

        $this->get('/privacy')->assertOk()
            ->assertSee('class="wrap legal prose"', false)
            ->assertSee('<h2>Who we are</h2>', false)
            ->assertSee('href="mailto:info&#64;hululeg.com"', false); // the sanitizer writes the @ as an entity
    }

    public function test_an_ad_work_gets_the_story_behind_its_numbers(): void
    {
        Storage::fake('public');
        $service = $this->service('digital-marketing');
        SuccessStory::factory()->category('ads')->create([
            'slug' => 'real-estate-meta-leads', 'challenge' => null,
            'solution' => ['ar' => 'نماذج داخل التطبيق.', 'en' => 'In-app lead forms.'],
            'result' => ['ar' => 'تكلفة أقل.', 'en' => 'A lower cost per lead.'],
            'metrics' => ['ar' => [['value' => '$5.47', 'label' => 'لكل عميل']], 'en' => [['value' => '$5.47', 'label' => 'per lead']]],
        ]);
        $work = $this->project('ad-campaign-half-the-cost-per-lead', 'Half the cost per lead', $service);
        $own = $this->project('ad-campaign-from-views-to-sales', 'From views to sales', $service);
        $own->update(['extra_blocks' => [['type' => 'text', 'data' => ['title' => ['ar' => 'نصنا', 'en' => 'Our own text'], 'body' => ['ar' => '<p>نص.</p>', 'en' => '<p>Text.</p>']]]]]);
        SuccessStory::factory()->category('ads')->create(['slug' => 'ecommerce-snapchat-views-to-sales']);

        $this->migrate();
        $this->migrate();

        $this->assertCount(1, $work->refresh()->extra_blocks);
        $this->assertSame('Our own text', $own->refresh()->extra_blocks[0]['data']['title']['en']);
        $this->assertCount(1, $own->extra_blocks);
        $this->get('/work/ad-campaign-half-the-cost-per-lead')->assertOk()
            ->assertSeeInOrder(['The story behind the numbers', 'What we did', 'In-app lead forms.', 'The result', 'A lower cost per lead.', '$5.47'], false)
            ->assertSee('href="/success-stories#real-estate-meta-leads"', false)
            ->assertDontSee('The challenge');
        Once::flush();
        $this->get('/ar/work/ad-campaign-half-the-cost-per-lead')->assertOk()
            ->assertSee('القصة وراء الأرقام')
            ->assertSee('href="/ar/success-stories#real-estate-meta-leads"', false);
    }

    public function test_every_service_text_is_long_and_has_five_questions_in_both_languages(): void
    {
        foreach (glob(database_path('data/service-pages/*.php')) as $file) {
            $data = require $file;
            // with the intro, the list and the method already on the page (about 280 words), a page reaches 700 to 1,100 words
            foreach (['ar' => 440, 'en' => 580] as $locale => $minimum) {
                $text = strip_tags($data['body'][$locale]).' '.collect($data['faqs'])->map(fn (array $faq) => implode(' ', $faq[$locale]))->join(' ');
                $words = count(preg_split('/\s+/u', trim($text)));
                $this->assertGreaterThan($minimum, $words, basename($file)." ({$locale}) is too short: {$words} words");
                $this->assertStringContainsString($locale === 'ar' ? 'href="/ar/start-project"' : 'href="/start-project"', $data['body'][$locale], basename($file));
            }
            $this->assertCount(5, $data['faqs'], basename($file));
            foreach ($data['faqs'] as $faq) {
                $this->assertNotEmpty($faq['ar'][0] ?? null);
                $this->assertNotEmpty($faq['ar'][1] ?? null);
                $this->assertNotEmpty($faq['en'][0] ?? null);
                $this->assertNotEmpty($faq['en'][1] ?? null);
            }
        }
    }

    public function test_llms_txt_lists_the_services_shown_on_the_site_in_both_languages(): void
    {
        $this->service('branding');
        $this->service('strategy')->update(['is_active' => false]);
        $settings = app(SeoSettings::class);
        $settings->llms_txt = "# Hulul\n\n## Services\n{services}\n\n### الخدمات\n{services_ar}\n";
        $settings->save();

        $this->get('/llms.txt')->assertOk()
            ->assertSee('- [Branding](http://hulul-laravel.test/services/branding): Description', false)
            ->assertSee('- [الهوية](http://hulul-laravel.test/ar/services/branding): وصف', false)
            ->assertDontSee('strategy')
            ->assertDontSee('{services', false);
    }

    public function test_the_old_llms_txt_becomes_the_new_default_but_a_written_one_is_kept(): void
    {
        $this->service('printing');
        $settings = app(SeoSettings::class);
        $settings->llms_txt = "# Hulul (حلول)\n\n> Agency.\n\n## Main pages\n- [About Hulul](https://hululeg.com/about)\n\n## Services\n- [CRM Solutions](https://hululeg.com/services/crm)\n";
        $settings->save();

        (require database_path('migrations/2026_12_30_132446_refresh_llms_txt_services.php'))->up();

        $text = (string) $settings->refresh()->llms_txt;
        $this->assertStringContainsString("## Services\n{services}\n", $text);
        $this->assertStringContainsString('- [Client success stories](https://hululeg.com/success-stories)', $text);
        $this->assertStringNotContainsString('crm', $text);
        $this->get('/llms.txt')->assertOk()->assertSee('/services/printing): Description', false);

        $settings->llms_txt = "# Our own guide\n- [CRM](https://hululeg.com/services/crm)\n";
        $settings->save();
        (require database_path('migrations/2026_12_30_132446_refresh_llms_txt_services.php'))->up();
        $this->assertSame("# Our own guide\n- [CRM](https://hululeg.com/services/crm)\n", $settings->refresh()->llms_txt);
    }

    public function test_the_printing_works_are_filed_under_printing_too(): void
    {
        Storage::fake('public');
        $branding = $this->service('branding');
        $printing = $this->service('printing');
        $billboards = $this->project('rovan-billboards', 'Rovan billboards', $branding);
        $signs = $this->project('lake-west-gate-sign', 'Lake West gate sign', $branding);
        $signs->services()->attach($printing->id);
        $identity = $this->project('epd-brand-identity', 'EPD identity', $branding);

        (require database_path('migrations/2026_12_30_140355_link_printing_works_to_the_printing_service.php'))->up();
        (require database_path('migrations/2026_12_30_140355_link_printing_works_to_the_printing_service.php'))->up();
        Once::flush();

        $this->assertEqualsCanonicalizing([$branding->id, $printing->id], $billboards->services()->pluck('services.id')->all());
        $this->assertSame(1, $signs->services()->where('services.id', $printing->id)->count());
        $this->assertSame([$branding->id], $identity->services()->pluck('services.id')->all());
        $this->get('/services/printing')->assertOk()
            ->assertSee('Our work in Printing')
            ->assertSee('Rovan billboards')
            ->assertDontSee('EPD identity');
    }

    public function test_the_work_page_shows_a_service_linked_after_it_was_cached(): void
    {
        Storage::fake('public');
        Page::query()->create(['key' => 'work', 'title' => ['ar' => 'أعمالنا', 'en' => 'Our work'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);
        $branding = $this->service('branding');
        $printing = $this->service('printing');
        $billboards = $this->project('rovan-billboards', 'Rovan billboards', $branding);
        $this->get('/work')->assertOk()->assertSee('data-services="branding"', false);

        $billboards->services()->attach($printing->id); // no updated_at change, as from a migration or the dashboard
        Once::flush();

        $this->get('/work')->assertOk()->assertSee('data-services="branding printing"', false);
    }

    public function test_llms_txt_shows_the_offices_from_the_dashboard_instead_of_the_old_address(): void
    {
        Branch::query()->create(['key' => 'eg', 'name' => ['ar' => 'مصر', 'en' => 'Egypt'], 'address' => ['ar' => '3 شارع النرجس', 'en' => '3 El Narges St., Dokki'], 'is_active' => true, 'sort_order' => 1]);
        Branch::query()->create(['key' => 'sa', 'name' => ['ar' => 'السعودية', 'en' => 'Saudi Arabia'], 'address' => ['ar' => 'جدة', 'en' => 'Jeddah'], 'is_active' => true, 'sort_order' => 2]);
        Branch::query()->create(['key' => 'old', 'name' => ['ar' => 'قديم', 'en' => 'Closed'], 'is_active' => false, 'sort_order' => 3]);
        $settings = app(SeoSettings::class);
        $settings->llms_txt = "# Hulul (حلول)\n\nOffices: Cairo, Egypt (7 Abdelrahman Hussein St., Dokki) and Jeddah. Email: info@hululeg.com.\n";
        $settings->save();

        (require database_path('migrations/2026_12_30_144855_use_live_offices_in_llms_txt.php'))->up();

        $this->assertSame("# Hulul (حلول)\n\nOffices: {offices}. Email: info@hululeg.com.\n", $settings->refresh()->llms_txt);
        $this->get('/llms.txt')->assertOk()
            ->assertSee('Offices: Egypt (3 El Narges St., Dokki); Saudi Arabia (Jeddah). Email: info@hululeg.com.', false)
            ->assertDontSee('Closed')
            ->assertDontSee('Abdelrahman');
    }

    private function migrate(): void
    {
        (require database_path(self::MIGRATION))->up();
        Once::flush();
    }

    /** @param  array<string, string>  $body */
    private function service(string $slug, array $body = []): Service
    {
        $names = ['branding' => ['ar' => 'الهوية', 'en' => 'Branding'], 'strategy' => ['ar' => 'الاستراتيجية', 'en' => 'Strategy'], 'digital-marketing' => ['ar' => 'الإعلانات', 'en' => 'Ads'], 'printing' => ['ar' => 'الطباعة', 'en' => 'Printing']];

        return Service::query()->create(['slug' => $slug, 'name' => $names[$slug], 'short' => ['ar' => 'وصف', 'en' => 'Description'], 'items' => ['ar' => ['بند'], 'en' => ['Item']], 'body' => $body ?: null]);
    }

    /** A visible work: the public lists only show works that have a cover. */
    private function project(string $slug, string $title, Service $service): Project
    {
        $project = Project::query()->create(['slug' => $slug, 'title' => ['ar' => $title, 'en' => $title]]);
        $media = $project->media()->create([
            'collection_name' => 'cover_image', 'name' => 'cover', 'file_name' => 'cover.webp', 'mime_type' => 'image/webp',
            'disk' => 'public', 'conversions_disk' => 'public', 'size' => 1, 'manipulations' => [], 'custom_properties' => [],
            'generated_conversions' => [], 'responsive_images' => [],
        ]);
        Storage::disk('public')->put($media->id.'/cover.webp', 'image content');
        $project->services()->attach($service->id);

        return $project;
    }
}
