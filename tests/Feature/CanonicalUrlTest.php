<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanonicalUrlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://hululeg.com', 'hulul.canonical_redirect' => true]);
        Page::query()->create(['key' => 'about', 'title' => ['ar' => 'من نحن', 'en' => 'About'], 'status' => 'published', 'is_active' => true]);
    }

    public function test_http_www_and_index_php_go_to_one_address(): void
    {
        $this->get('http://hululeg.com/ar')->assertStatus(301)->assertRedirect('https://hululeg.com/ar');
        $this->get('https://www.hululeg.com/about?utm_source=x')->assertStatus(301)->assertRedirect('https://hululeg.com/about?utm_source=x');
        $this->get('http://www.hululeg.com/')->assertStatus(301)->assertRedirect('https://hululeg.com');
        $this->get('https://hululeg.com/index.php/about')->assertStatus(301)->assertRedirect('https://hululeg.com/about');
        $this->get('https://hululeg.com/index.php')->assertStatus(301)->assertRedirect('https://hululeg.com');
    }

    public function test_the_canonical_address_is_served_and_its_canonical_tag_matches(): void
    {
        $this->get('https://hululeg.com/ar/about')->assertOk()->assertSee('<link rel="canonical" href="https://hululeg.com/ar/about">', false);
        $this->get('https://hululeg.com/robots.txt')->assertOk();
    }

    public function test_forms_are_not_redirected_and_the_switch_turns_it_off(): void
    {
        $this->assertNotSame(301, $this->post('http://www.hululeg.com/contact', [])->getStatusCode());
        config(['hulul.canonical_redirect' => false]);
        $this->get('http://www.hululeg.com/ar/about')->assertOk();
    }
}
