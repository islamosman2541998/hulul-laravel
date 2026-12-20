<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** After a successful contact / start-project request the visitor lands on /thank-you (ad conversions count its address). */
class ThankYouPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_thank_you_page_exists_hidden_from_search_engines(): void
    {
        $this->assertTrue(Page::query()->where('key', 'thanks')->where('noindex', true)->exists());

        $this->get('/ar/thank-you')->assertOk()->assertSee('شكرًا لك، وصلنا طلبك.')->assertSee('noindex', false)->assertSee('data-thanks-page', false);
        $this->get('/thank-you')->assertOk()->assertSee('Thank you, we got your request.');
        $this->get('/sitemap-pages.xml')->assertOk()->assertDontSee('thank-you');
    }

    public function test_the_forms_send_the_visitor_to_it(): void
    {
        Page::query()->create(['key' => 'contact', 'title' => ['ar' => 'تواصل معنا', 'en' => 'Contact'], 'status' => 'published', 'published_at' => now(), 'is_active' => true]);

        $this->get('/ar/contact')->assertOk()->assertSee('data-thanks="'.url('/ar/thank-you').'"', false);

        // switched off from the dashboard: no redirect, the form shows its own message as before
        Page::query()->where('key', 'thanks')->update(['is_active' => false]);
        $this->get('/ar/thank-you')->assertNotFound();
    }
}
