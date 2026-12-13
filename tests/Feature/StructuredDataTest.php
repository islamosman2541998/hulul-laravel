<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Every JSON-LD block on the main page types is valid JSON with a schema.org context (Google ignores broken ones). */
class StructuredDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_json_ld_block_is_valid(): void
    {
        Storage::fake('public');
        $this->seed(ContentSeeder::class);

        $urls = ['/', '/ar', '/about', '/ar/services', '/work', '/blog', '/contact', '/ar/start-project',
            '/services/'.Service::query()->value('slug'),
            '/ar/work/'.Project::query()->where('status', 'published')->value('slug'),
            '/blog/'.Post::query()->where('status', 'published')->value('slug'),
            '/ar/blog/category/'.Category::query()->value('slug'),
        ];
        $types = [];
        foreach ($urls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
            $this->assertNotEmpty($m[1], "$url has no structured data");
            foreach ($m[1] as $json) {
                $data = json_decode($json, true);
                $this->assertIsArray($data, "$url: invalid JSON-LD: ".substr($json, 0, 120));
                $this->assertSame('https://schema.org', $data['@context'] ?? null, "$url: missing @context");
                $this->assertStringNotContainsString('<?php', $json, $url);
                foreach ($data['@graph'] ?? [$data] as $item) {
                    $types[] = $item['@type'];
                }
            }
        }
        foreach (['Organization', 'WebSite', 'BreadcrumbList', 'Service', 'BlogPosting'] as $type) {
            $this->assertContains($type, $types);
        }
    }
}
