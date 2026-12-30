<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Service;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use App\Support\Favicons;
use App\Support\Front;
use App\Support\Sitemap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Files for search engines and browsers (spec 6.1, 6.3): sitemaps, robots.txt, llms.txt, manifest, IndexNow key. */
class SeoController extends Controller
{
    public function sitemapIndex(): Response
    {
        return $this->xml(Sitemap::index());
    }

    public function sitemap(string $part): Response
    {
        return $this->xml(Sitemap::part($part));
    }

    public function robots(): Response
    {
        $s = app(SeoSettings::class);
        $lines = ['User-agent: *', 'Disallow: /'.trim(config('hulul.admin_path'), '/').'/', 'Disallow: /preview/', 'Disallow: /livewire/'];
        if (filled($s->robots_extra)) {
            $lines[] = '';
            $lines[] = trim(str_replace("\r", '', $s->robots_extra));
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.url('sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(): Response
    {
        $text = app(SeoSettings::class)->llms_txt;
        abort_if(blank($text), 404);

        $text = strtr(str_replace("\r", '', $text), [
            '{services}' => $this->serviceLines('en'),
            '{services_ar}' => $this->serviceLines('ar'),
            '{offices}' => $this->offices(),
        ]);

        return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** The offices shown in the footer and on the contact page, in English: "Egypt (address); Saudi Arabia (address)". */
    private function offices(): string
    {
        return Branch::query()->where('is_active', true)->translatedIn('en')->ordered()->get()
            ->map(fn (Branch $branch) => trim($branch->getTranslation('name', 'en')
                .(filled($address = Str::squish((string) $branch->getTranslation('address', 'en'))) ? " ({$address})" : '')))
            ->join('; ');
    }

    /** The services shown on the site in one language, one Markdown link a line with its short description. */
    private function serviceLines(string $locale): string
    {
        return Service::query()->visible($locale)->ordered()->get()
            ->map(fn (Service $service) => '- ['.$service->getTranslation('name', $locale).']('.Front::url('services/'.$service->slug, $locale).'): '
                .Str::squish(strip_tags($service->getTranslation('short', $locale))))
            ->join("\n");
    }

    public function manifest(): JsonResponse
    {
        $s = app(SeoSettings::class);
        $color = app(BrandingSettings::class)->theme_color;

        return response()->json([
            'name' => Front::tr($s->org_name, 'en'),
            'short_name' => Front::tr($s->site_name, 'en'),
            'start_url' => '/',
            'display' => 'browser',
            'background_color' => $color,
            'theme_color' => $color,
            'icons' => [
                ['src' => Favicons::url('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => Favicons::url('icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function indexNowKey(string $key): Response
    {
        $s = app(SeoSettings::class);
        abort_unless(hash_equals($s->indexnow_key, $key), 404);

        return response($s->indexnow_key, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function xml(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }
}
