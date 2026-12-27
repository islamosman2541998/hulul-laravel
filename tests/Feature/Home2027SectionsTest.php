<?php

namespace Tests\Feature;

use App\Filament\Pages\Settings\ManageHome;
use App\Models\Page;
use App\Models\Project;
use App\Models\User;
use App\Settings\HomeSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Home 2027 (designer brief): six new sections in the brief's order, both languages, editable from the dashboard; work swiper on phones. */
class Home2027SectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sections_follow_the_brief_order(): void
    {
        $keys = collect(app(HomeSettings::class)->sections)->pluck('key')->all();

        $this->assertSame(['mission', 'about', 'audiences', 'services', 'work', 'success', 'ads', 'clients', 'testi', 'why', 'engage', 'faq', 'cta'], $keys);
    }

    public function test_the_arabic_home_shows_the_brief_texts_in_order(): void
    {
        $this->get('/ar')->assertOk()->assertSeeInOrder([
            'id="mission"', 'نفهم', 'نخطط', 'ننفذ', 'شريكك في النمو. من الاستراتيجية إلى التنفيذ.',
            'id="who-we-serve"', 'حلول مرنة تناسب كل نشاط ومرحلة نمو.', 'LEAD', 'الشركات والمؤسسات', 'WHITE LABEL',
            'id="success-stories"', 'قصص نجاح عملائنا', 'العمل الجيد لا يقاس بالمخرجات وحدها', '+3M', 'من صفحة واحدة إلى منصة تبرعات بالملايين', 'قطاع خيري', 'شوف كل قصص النجاح',
            'id="ad-numbers"', 'حملات أدارها فريقنا... بالأرقام.', 'data-count="10.3" data-decimals="1"', 'الأرقام من لوحات المنصات الإعلانية',
            'id="why-hulul"', 'خبرة في سوقين', 'مرونة في التنفيذ',
            'id="how-we-work"', 'طرق التعاون', 'تعاون مستمر', 'كيف نعمل؟', 'نقيس ونطور', 'اطلب عرض سعر',
        ], false)->assertDontSee('قصص حقيقية لعملاء نموا معنا في مصر والسعودية.');
    }

    public function test_the_english_home_shows_the_translations(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Understand')
            ->assertSee('Flexible solutions for every business and every stage of growth.')
            ->assertSee('Client success stories')
            ->assertDontSee('Real stories of clients who grew with us in Egypt and Saudi Arabia.')
            ->assertSee('From 30 to more than 150 bookings a day')
            ->assertSee('Campaigns run by our team… in numbers.')
            ->assertSee('Experience in two markets')
            ->assertSee('Request a quote')
            ->assertDontSee('نفهم');
    }

    public function test_a_hidden_section_is_not_shown(): void
    {
        $home = app(HomeSettings::class);
        $home->sections = array_map(fn (array $s) => $s['key'] === 'ads' ? [...$s, 'visible' => false] : $s, $home->sections);
        $home->save();

        $this->get('/ar')->assertOk()->assertDontSee('id="ad-numbers"', false)->assertSee('id="success-stories"', false);
    }

    public function test_the_buttons_use_their_fallback_links(): void
    {
        $html = $this->get('/ar')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<a class="pill pill--ghost" href="http://[^"]+/ar/success-stories"\s*>شوف كل قصص النجاح#u', $html);
        $this->assertMatchesRegularExpression('#<a class="pill" href="http://[^"]+/ar/start-project" data-track-consultation>اطلب عرض سعر#u', $html);
    }

    public function test_why_hulul_also_shows_on_the_about_page(): void
    {
        Page::query()->create(['key' => 'about', 'title' => ['ar' => 'من نحن', 'en' => 'About'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);

        $this->get('/ar/about')->assertOk()->assertSee('id="why-hulul"', false)->assertSee('قرارات مبنية على البيانات');
    }

    public function test_the_dashboard_edits_the_new_sections(): void
    {
        Role::findOrCreate('super_admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('super_admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Livewire::actingAs($user)->test(ManageHome::class)
            ->assertSee('من صفحة واحدة إلى منصة تبرعات بالملايين')
            ->set('data.success.title.en', 'Results that speak.')
            ->set('data.mission.tagline.ar', 'شريكك في النمو.')
            ->set('data.success.url', ' /ar/success-stories ')
            ->call('save')
            ->assertHasNoFormErrors();

        $home = app(HomeSettings::class);
        $this->assertSame('Results that speak.', $home->success['title']['en']);
        $this->assertSame('شريكك في النمو.', $home->mission['tagline']['ar']);
        $this->assertSame('/ar/success-stories', $home->success['url']);
        // the lists are saved as plain lists (no repeater keys), with their order
        $this->assertTrue(array_is_list($home->why['items']));
        $this->assertSame('globe', $home->why['items'][0]['icon']);
        $this->assertTrue(array_is_list($home->mission['words']));
        $this->assertSame('10.3', $home->ads['items'][5]['value']);

        $this->get('/')->assertOk()->assertSee('Results that speak.');
        $this->get('/ar')->assertOk()->assertSee('href="/ar/success-stories"', false);
    }

    public function test_the_home_work_cards_get_the_phone_swiper(): void
    {
        Storage::fake('public');
        $project = Project::query()->create(['slug' => 'demo-work', 'title' => ['ar' => 'عمل تجريبي', 'en' => 'Demo work'], 'is_featured' => true]);
        $media = $project->media()->create([
            'collection_name' => 'cover_image', 'name' => 'cover', 'file_name' => 'cover.webp', 'mime_type' => 'image/webp',
            'disk' => 'public', 'conversions_disk' => 'public', 'size' => 1, 'manipulations' => [], 'custom_properties' => [],
            'generated_conversions' => [], 'responsive_images' => [],
        ]);
        Storage::disk('public')->put($media->id.'/cover.webp', 'image content');
        // pages are cached per run: create the work page before the first request
        Page::query()->create(['key' => 'work', 'title' => ['ar' => 'أعمالنا', 'en' => 'Our work'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);

        $html = $this->get('/ar')->assertOk()->getContent();
        $this->assertStringContainsString('data-wswipe ', $html);
        $this->assertStringContainsString('data-wswipe-prev aria-label="العمل السابق"', $html);
        $this->assertStringContainsString('data-wswipe-next aria-label="العمل التالي"', $html);
        $this->assertStringContainsString('data-work-data', $html);

        $this->assertStringNotContainsString('data-wswipe', $this->get('/work')->assertOk()->getContent());
    }
}
