<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Page;
use App\Settings\GeneralSettings;
use App\Settings\HeroSettings;
use App\Settings\HomeSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The December 2026 copy update: old texts are replaced, texts rewritten in the dashboard are kept. */
class SiteCopyMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migrate(): void
    {
        $migration = require database_path('migrations/2026_12_14_000001_update_site_copy_since_2018.php');
        $migration->up();
        foreach ([GeneralSettings::class, HeroSettings::class, HomeSettings::class] as $settings) {
            app($settings)->refresh();
        }
    }

    public function test_old_positioning_and_colloquial_texts_are_replaced_and_custom_texts_kept(): void
    {
        $about = Page::query()->create(['key' => 'about', 'title' => ['ar' => 'من نحن', 'en' => 'About'], 'is_active' => true,
            'sections' => ['ar' => ['p1' => 'من أكثر من 10 سنوات في السوق السعودي والخليجي، وإحنا بنكتسب خبرات ونفهم احتياجات الأعمال في أسواق مختلفة. كل مشروع كان فرصة للتعلم، وكل تحدٍ ساعدنا نشوف الصورة بشكل أوسع.',
                'why' => [['t' => 'خبرة', 'd' => 'نؤمن إن النجاح مش خطوة واحدة، لكن رحلة من المتابعة والتحليل والتطوير المستمر.']], 'lead' => 'نص كتبه المدير'],
                'en' => ['lead' => 'More than 10 years of experience… and a vision that always looks further.']],
            'seo_description' => ['ar' => 'أكثر من 10 سنوات في السوق السعودي والخليجي، نجمع الخبرة التسويقية والإبداعية والتقنية تحت رؤية واحدة.']]);
        $faq = Faq::query()->create(['question' => ['ar' => 'في أي أسواق تعملون؟', 'en' => 'Which markets?'],
            'answer' => ['ar' => 'لدينا أكثر من 10 سنوات من الخبرة في السوق السعودي والخليجي، ولدينا فرعان في مصر والسعودية، ونعمل مع عملاء من مختلف دول المنطقة.', 'en' => 'Custom answer.'], 'is_active' => true]);

        $home = app(HomeSettings::class);
        $headings = $home->headings;
        $headings['faq']['title'] = ['ar' => 'أسئلة بنسمعها كتير.', 'en' => 'Questions we hear often.'];
        $home->headings = $headings;
        $home->save();
        $hero = app(HeroSettings::class);
        $slides = $hero->slides;
        $slides[0]['eyebrow'] = ['ar' => 'أكثر من 10 سنوات في السوق السعودي والخليجي', 'en' => '10+ years in the Saudi and Gulf markets'];
        $slides[0]['line1'] = ['ar' => 'حلول أبعد من المتوقع.', 'en' => 'x'];
        $hero->slides = $slides;
        $hero->save();
        $general = app(GeneralSettings::class);
        $general->footer_tag = ['ar' => 'حلول أبعد من المتوقع.', 'en' => 'Solutions beyond expectations.'];
        $general->save();

        $this->migrate();

        $about->refresh();
        $this->assertStringStartsWith('منذ 2018 بين مصر والسعودية', $about->getTranslation('sections', 'ar')['p1']);
        $this->assertSame('نؤمن أن النجاح ليس خطوة واحدة، بل رحلة من المتابعة والتحليل والتطوير المستمر.', $about->getTranslation('sections', 'ar')['why'][0]['d']);
        $this->assertSame('نص كتبه المدير', $about->getTranslation('sections', 'ar')['lead'], 'a dashboard text is kept');
        $this->assertSame('Experience growing since 2018… and a vision that always looks further.', $about->getTranslation('sections', 'en')['lead']);
        $this->assertStringStartsWith('منذ 2018', $about->getTranslation('seo_description', 'ar'));
        $this->assertStringContainsString('منذ 2018', $faq->refresh()->getTranslation('answer', 'ar'));
        $this->assertSame('Custom answer.', $faq->getTranslation('answer', 'en'));

        $this->assertSame('أسئلة نسمعها كثيرًا.', app(HomeSettings::class)->headings['faq']['title']['ar']);
        $slide = app(HeroSettings::class)->slides[0];
        $this->assertSame(['ar' => 'منذ 2018 بين مصر والسعودية', 'en' => 'Since 2018, across Egypt and Saudi Arabia'], $slide['eyebrow']);
        $this->assertSame('حلول أبعد من المتوقع.', $slide['line1']['ar'], 'the footer line is replaced only in the footer');
        $this->assertSame(['ar' => 'عندك تحدٍّ؟ عندنا حلول.', 'en' => 'Got a challenge? We have solutions.'], app(GeneralSettings::class)->footer_tag);

        $this->migrate(); // running again changes nothing
        $this->assertSame('أسئلة نسمعها كثيرًا.', app(HomeSettings::class)->headings['faq']['title']['ar']);
    }
}
