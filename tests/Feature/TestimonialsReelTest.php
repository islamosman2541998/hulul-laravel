<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestimonialsReelTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_services_banner_shows_until_there_are_testimonials(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('hulul-services-banner.webp', false)
            ->assertDontSee('data-reel', false);
    }

    public function test_testimonials_play_as_a_reel_in_place_of_the_banner(): void
    {
        Testimonial::query()->create([
            'client_name' => ['ar' => 'شركة النور', 'en' => 'Al Nour Co.'],
            'role' => ['ar' => 'مدير التسويق', 'en' => 'Marketing Manager'],
            'quote' => ['ar' => 'تجربة رائعة مع فريق محترف.', 'en' => 'A great experience with a professional team.'],
            'status' => 'published',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('data-reel', false)
            ->assertSee('A great experience with a professional team.')
            ->assertDontSee('hulul-services-banner.webp', false);

        $this->get('/ar')->assertOk()
            ->assertSee('تجربة رائعة مع فريق محترف.');
    }
}
