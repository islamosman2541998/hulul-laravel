<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Filament\Resources\SuccessStories\Pages\CreateSuccessStory;
use App\Models\Page;
use App\Models\SuccessStory;
use App\Models\User;
use App\Support\Sitemap;
use Database\Seeders\SuccessStoriesSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Once;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Client success stories page (designer brief 2027, section 07): /success-stories and /ar/success-stories. */
class SuccessStoriesPageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_the_seeder_adds_the_34_stories_of_the_pdf(): void
    {
        $this->seed(SuccessStoriesSeeder::class);

        $this->assertSame(34, SuccessStory::query()->count());
        $this->assertSame(['ads' => 14, 'business' => 6, 'partnership' => 4, 'social' => 10], SuccessStory::query()->get()->countBy('category')->sortKeys()->all());
        $this->assertSame([], SuccessStory::query()->get()->flatMap->missingLocales()->all());

        $story = SuccessStory::query()->where('slug', 'medical-complex-daily-bookings')->firstOrFail();
        $this->assertSame('From 30 to 150+ bookings a day', $story->getTranslation('title', 'en'));
        $this->assertSame('5x', $story->getTranslation('stat', 'ar'));
        $this->assertSame(['value' => '150+', 'label' => 'bookings a day on campaign days'], $story->getTranslation('metrics', 'en')[1]);
    }

    public function test_running_the_seeder_again_keeps_dashboard_edits_and_deletions(): void
    {
        $this->seed(SuccessStoriesSeeder::class);
        SuccessStory::query()->where('slug', 'medical-lab-jeddah')->firstOrFail()->setTranslation('title', 'en', 'Edited title')->save();
        SuccessStory::query()->where('slug', 'flower-shop-meta-orders')->firstOrFail()->delete();

        $this->seed(SuccessStoriesSeeder::class);

        $this->assertSame(34, SuccessStory::withTrashed()->count());
        $this->assertSame('Edited title', SuccessStory::query()->where('slug', 'medical-lab-jeddah')->firstOrFail()->getTranslation('title', 'en'));
        $this->assertTrue(SuccessStory::onlyTrashed()->where('slug', 'flower-shop-meta-orders')->exists());
    }

    public function test_the_english_page_shows_the_hero_tabs_cards_dialogs_and_end_of_page(): void
    {
        $this->seed(SuccessStoriesSeeder::class);

        $this->get('/success-stories')->assertOk()->assertSeeInOrder([
            '<h1 class="phero__title">Client success stories</h1>',
            '+34', 'success stories', '100%', 'numbers from client reports and platform dashboards',
            'data-sfilter="all"', 'data-sfilter="business"', 'Business growth', 'data-sfilter="social"', 'data-sfilter="ads"',
            'data-cat="business"', 'Non-profit · Donation platform', 'Partner since 2018',
            'href="#donation-platform-millions" data-story-open="donation-platform-millions"', 'From a simple online store to millions in donations', '30x',
            '<dialog class="sdlg" id="donation-platform-millions"', 'The starting point', 'What we did', 'The result', 'SAR 3M+',
            'Years of trusted collaboration', 'Asian restaurant', 'Jeddah',
            'href="'.asset('assets/files/hulul-success-stories.pdf').'"', 'Download the success stories PDF',
            'href="'.url('start-project').'"', 'Request a free diagnosis session',
        ], false)->assertDontSee('قصص نجاح عملائنا');
    }

    public function test_the_arabic_page_shows_the_arabic_texts(): void
    {
        $this->seed(SuccessStoriesSeeder::class);

        $this->get('/ar/success-stories')->assertOk()->assertSeeInOrder([
            'قصص نجاح عملائنا', 'أرقام حقيقية من حسابات وحملات أدارها فريق حلول.',
            'الكل', 'نمو الأعمال', 'نمو حسابات السوشيال ميديا', 'الحملات الإعلانية',
            'من 30 إلى أكثر من 150 حجزا يوميا', 'البداية', 'ما قمنا به', 'النتيجة',
            'التحدي', 'سنوات من التعاون والثقة', 'حمل ملف قصص النجاح PDF', 'اطلب جلسة تشخيص مجانية',
        ], false)->assertDontSee('Client success stories');
    }

    public function test_hidden_drafts_and_untranslated_stories_are_left_out(): void
    {
        SuccessStory::factory()->create(['slug' => 'shown', 'title' => ['ar' => 'قصة ظاهرة', 'en' => 'Shown story']]);
        SuccessStory::factory()->create(['slug' => 'off', 'title' => ['ar' => 'مخفية', 'en' => 'Hidden story'], 'is_active' => false]);
        SuccessStory::factory()->create(['slug' => 'draft', 'title' => ['ar' => 'مسودة', 'en' => 'Draft story'], 'status' => ContentStatus::Draft]);
        SuccessStory::factory()->arabicOnly()->create(['slug' => 'arabic-only']);

        $this->get('/success-stories')->assertOk()->assertSee('Shown story')
            ->assertDontSee('Hidden story')->assertDontSee('Draft story')->assertDontSee('#arabic-only', false);
        Once::flush(); // the lists are read once per request
        $this->get('/ar/success-stories')->assertOk()->assertSee('قصة ظاهرة')->assertSee('قصة بالعربي فقط');
    }

    public function test_the_page_is_not_found_while_it_is_hidden(): void
    {
        Page::query()->where('key', 'success-stories')->update(['is_active' => false]);

        $this->get('/success-stories')->assertNotFound();
        $this->get('/ar/success-stories')->assertNotFound();
    }

    public function test_the_menu_and_footer_link_the_page_after_work_while_it_is_public(): void
    {
        $this->get('/ar/success-stories')->assertOk()
            ->assertSeeInOrder(['href="'.url('ar/work').'"', 'href="'.url('ar/success-stories').'" aria-current="page"', 'قصص النجاح'], false)
            ->assertSeeInOrder(['class="ftr__links"', 'href="'.url('ar/work').'"', 'href="'.url('ar/success-stories').'">قصص النجاح</a>'], false);

        Once::flush();
        Page::query()->where('key', 'success-stories')->update(['is_active' => false]);

        $this->get('/')->assertOk()->assertDontSee('href="'.url('success-stories').'"', false);
    }

    public function test_seo_head_structured_data_and_sitemap(): void
    {
        $this->seed(SuccessStoriesSeeder::class);
        Sitemap::flush();

        $this->get('/ar/success-stories')->assertOk()
            ->assertSee('<title>قصص نجاح عملاء حلول | نتائج حقيقية في مصر والسعودية</title>', false)
            ->assertSee('<link rel="canonical" href="'.url('ar/success-stories').'">', false)
            ->assertSee('hreflang="en" href="'.url('success-stories').'"', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"url":"'.url('ar/success-stories').'#donation-platform-millions"', false);

        $this->get('/sitemap-pages.xml')->assertOk()
            ->assertSee('<loc>'.url('success-stories').'</loc>', false)
            ->assertSee('<loc>'.url('ar/success-stories').'</loc>', false);
    }

    public function test_the_home_success_button_opens_the_page_until_a_link_is_set_or_the_page_is_hidden(): void
    {
        $this->get('/ar')->assertOk()->assertSee('<div class="success__more"><a class="pill pill--ghost" href="'.url('ar/success-stories').'"', false);

        Page::query()->where('key', 'success-stories')->update(['is_active' => false]);
        $this->get('/ar')->assertOk()->assertSee('<div class="success__more"><a class="pill pill--ghost" href="'.url('ar/work').'"', false);
    }

    public function test_the_dashboard_lists_creates_and_edits_stories_and_the_page_texts(): void
    {
        $user = $this->admin();
        $this->seed(SuccessStoriesSeeder::class);
        $story = SuccessStory::query()->firstOrFail();
        $page = Page::query()->where('key', 'success-stories')->firstOrFail();

        $this->actingAs($user);
        foreach (['/admin/success-stories', '/admin/success-stories/create', "/admin/success-stories/{$story->id}/edit", "/admin/pages/{$page->id}/edit"] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get("/admin/pages/{$page->id}/edit")->assertSee('Download the success stories PDF');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::actingAs($user)->test(CreateSuccessStory::class)
            ->fillForm([
                'title' => ['ar' => 'قصة جديدة', 'en' => 'A new story'],
                'stat' => ['ar' => '9x', 'en' => '9x'],
                'category' => 'ads',
                'slug' => 'a-new-story',
                'status' => ContentStatus::Published->value,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = SuccessStory::query()->where('slug', 'a-new-story')->firstOrFail();
        $this->assertSame('ads', $created->category);
        $this->get('/success-stories')->assertSee('A new story')->assertSee('9x');
    }
}
