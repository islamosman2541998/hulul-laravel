<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTestimonialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_hides_testimonials_without_an_approved_quote(): void
    {
        Testimonial::query()->create([
            'client_name' => ['ar' => 'عميل بلا رأي', 'en' => 'Client without quote'],
            'quote' => ['ar' => '', 'en' => ''],
        ]);

        $this->get('/ar')->assertOk()->assertDontSee('<section class="testi sec"', false);
    }

    public function test_home_shows_a_testimonial_after_its_quote_is_added(): void
    {
        Testimonial::query()->create([
            'client_name' => ['ar' => 'عميل بلا رأي', 'en' => 'Client without quote'],
            'quote' => ['ar' => '', 'en' => ''],
        ]);
        Testimonial::query()->create([
            'client_name' => ['ar' => 'عميل برأي', 'en' => 'Client with quote'],
            'quote' => ['ar' => 'نص رأي معتمد', 'en' => 'Approved quote'],
        ]);

        $this->get('/ar')->assertOk()
            ->assertSee('<section class="testi sec"', false)
            ->assertSee('نص رأي معتمد')
            ->assertDontSee('عميل بلا رأي');
    }
}
