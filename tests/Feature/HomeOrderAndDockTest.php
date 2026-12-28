<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Testimonial;
use App\Settings\HomeSettings;
use Database\Seeders\SampleTestimonialsSeeder;
use Database\Seeders\TestimonialsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Home: the call to action last, after the FAQ (2027 brief); the consultation button docked on every page; no banner under about. */
class HomeOrderAndDockTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_section_order(): void
    {
        $keys = collect(app(HomeSettings::class)->sections)->pluck('key')->all();
        $this->assertSame(['why', 'engage', 'faq', 'cta'], array_values(array_slice($keys, -4)));
    }

    public function test_the_consultation_button_is_docked_on_every_page(): void
    {
        // pages are cached per run: create the inner page before the first request
        Page::query()->create(['key' => 'start', 'title' => ['ar' => 'ابدأ مشروعك', 'en' => 'Start a project'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);
        $home = $this->get('/ar')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a class="pill fcta[^"]*"[^>]*data-fcta\s+hidden/', $home);
        $this->assertStringNotContainsString('class="wrap we__wide', $home);

        $inner = $this->get('/ar/start-project')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a class="pill fcta[^"]*"[^>]*data-fcta\s*>/', $inner);

        // the round "start your project" button of inner pages stays in its hero (no flight)
        $hero = file_get_contents(resource_path('views/front/blocks/page-hero.blade.php'));
        $this->assertStringContainsString('<a class="ring" href=', $hero);
        $this->assertStringNotContainsString('data-fly', $hero);
    }

    public function test_testimonials_seeder_waits_for_real_quotes(): void
    {
        Testimonial::query()->create(['client_name' => ['ar' => 'قديم'], 'quote' => ['ar' => 'نص قديم'], 'status' => 'published', 'published_at' => now()]);

        // the shipped file has no quotes yet: nothing is deleted
        $this->seed(TestimonialsSeeder::class);
        $this->assertSame(1, Testimonial::query()->count());
    }

    public function test_sample_testimonials_replace_the_old_ones_and_show_on_home(): void
    {
        Testimonial::query()->create(['client_name' => ['ar' => 'قديم'], 'quote' => ['ar' => 'نص قديم'], 'status' => 'published', 'published_at' => now()]);

        $this->seed(SampleTestimonialsSeeder::class);
        $this->seed(SampleTestimonialsSeeder::class);

        $this->assertSame(6, Testimonial::query()->count());
        $this->assertSame(0, Testimonial::query()->where('client_name->ar', 'قديم')->count());
        $this->get('/ar')->assertOk()->assertSee('اسم العميل 1')->assertSee('نص تجريبي', false)->assertDontSee('نص قديم');
    }
}
