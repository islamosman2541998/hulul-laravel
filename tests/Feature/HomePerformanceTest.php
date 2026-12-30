<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_are_gzipped_for_browsers_that_accept_it(): void
    {
        $response = $this->withHeaders(['Accept-Encoding' => 'gzip, deflate, br'])->get('/ar')->assertOk()
            ->assertHeader('Content-Encoding', 'gzip');

        $this->assertStringContainsString('Accept-Encoding', (string) $response->headers->get('Vary'));
        $html = gzdecode((string) $response->getContent());
        $this->assertIsString($html);
        $this->assertStringContainsString('</html>', $html);
        $this->assertSame((string) strlen((string) $response->getContent()), $response->headers->get('Content-Length'));
    }

    public function test_pages_stay_plain_without_gzip_support(): void
    {
        $this->get('/ar')->assertOk()->assertHeaderMissing('Content-Encoding')->assertSee('</html>', false);
    }

    public function test_compressed_dashboard_login_page_still_includes_livewire_scripts(): void
    {
        $response = $this->withHeaders(['Accept-Encoding' => 'gzip, deflate, br'])
            ->get('/admin/login')
            ->assertOk()
            ->assertHeader('Content-Encoding', 'gzip');

        $html = gzdecode((string) $response->getContent());

        $this->assertIsString($html);
        $this->assertStringContainsString('livewire.js', $html);
        $this->assertStringContainsString('data-update-uri', $html);
        $this->assertStringContainsString('wire:submit="authenticate"', $html);
        $this->assertSame((string) strlen((string) $response->getContent()), $response->headers->get('Content-Length'));
    }

    public function test_the_home_page_carries_its_styles_inline_with_absolute_font_paths(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<style>@font-face', false)
            ->assertSee('url('.asset('assets/fonts/MyriadPro-Bold.woff2').')', false)
            ->assertDontSee('url(../fonts/', false)
            ->assertDontSee('assets/css/home.min.css', false);
    }

    public function test_other_pages_keep_the_shared_stylesheet(): void
    {
        $this->get('/no-such-page')->assertNotFound()
            ->assertSee('assets/css/main.css', false)
            ->assertDontSee('<style>@font-face', false);
    }
}
