<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Browser protection headers on the site, the dashboard and error pages; https-only (HSTS) over https. */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_the_protection_headers(): void
    {
        foreach (['/', '/ar', '/admin/login', '/no-such-page'] as $url) {
            $this->get($url)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
    }

    public function test_https_only_is_sent_over_https_and_not_over_http(): void
    {
        $this->get('https://localhost/ar')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/ar')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    }
}
