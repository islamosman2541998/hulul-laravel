<?php

namespace Tests\Feature;

use App\Models\Redirect;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Links of the old sites that Google still crawls lead to their page now instead of a 404. */
class LegacyUrlsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['printing' => 'Printing', 'branding' => 'Branding', 'content-production' => 'Content'] as $slug => $name) {
            Service::query()->create(['slug' => $slug, 'name' => ['ar' => $name, 'en' => $name], 'short' => ['ar' => 'مختصر', 'en' => 'Short'], 'is_active' => true]);
        }
    }

    public function test_old_links_go_to_the_closest_page_in_their_language(): void
    {
        $cases = [
            '/en' => '/',
            '/home/' => '/',
            '/en/about-us' => '/about',
            '/ar/اتصل-بنا/' => '/ar/contact',
            '/en/portfolio?item=6' => '/work',
            '/ar/portfolio-item/الطباعة/feed/' => '/ar/work',
            '/work/maya' => '/work',
            '/en/blogs/19' => '/blog',
            '/ar/category/التسويق/' => '/ar/blog',
            '/ar/خدماتنا/الطباعة/?amp' => '/ar/services/printing',
            '/ar/العلامة-التجارية/amp/' => '/ar/services/branding',
            '/ar/categories-services/media-coverage' => '/ar/services/content-production',
            '/services/audio-production/' => '/services/content-production',
            '/en/services/graphic-design-services' => '/services/branding',
            '/ar/خدماتنا/' => '/ar/services',
            '/training-workshops/' => '/services',
            '/ar/seo/' => '/ar/services', // no digital-marketing service here: its list
        ];
        foreach ($cases as $old => $new) {
            $this->get($old)->assertStatus(301)->assertRedirect(url($new));
        }
    }

    public function test_junk_and_files_stay_missing_and_saved_redirects_win(): void
    {
        $this->get('/ar/dsc02860-2/')->assertNotFound();
        $this->get('/ar/${src}')->assertNotFound();
        $this->get('/wp-content/uploads/2020/photo.jpg')->assertNotFound();
        $this->get('/blog/no-such-article')->assertStatus(301)->assertRedirect(url('/blog'));
        $this->get('/jobs/closed-role')->assertNotFound();

        Redirect::query()->create(['from_path' => 'en/about-us', 'to_path' => 'contact', 'status' => 301, 'is_active' => true]);
        $this->get('/en/about-us')->assertRedirect(url('/contact'));
    }
}
