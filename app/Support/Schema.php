<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Vacancy;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Structured data (JSON-LD, spec 6.4). Each method returns one schema.org object; the layout prints
 * Organization + WebSite on every page, then the page's own objects (Seo::$schema).
 * Only facts shown on the page or kept in the dashboard go in; nothing is invented.
 */
class Schema
{
    private static function home(): string
    {
        return Front::url();
    }

    public static function orgId(): string
    {
        return rtrim(Front::url('', 'en'), '/').'/#organization';
    }

    public static function organization(): array
    {
        $s = app(SeoSettings::class);
        $g = app(GeneralSettings::class);
        $logo = $s->org_logo
            ? (str_starts_with($s->org_logo, 'http') ? $s->org_logo : Storage::disk('public')->url($s->org_logo))
            : (Favicons::exists() ? Storage::disk('public')->url(Favicons::DIR.'/icon-512.png') : asset('assets/img/favicon.png'));

        return array_filter([
            '@type' => 'Organization',
            '@id' => self::orgId(),
            'name' => Front::tr($s->org_name),
            'alternateName' => $s->alternate_name,
            'url' => self::home(),
            'logo' => ['@type' => 'ImageObject', 'url' => $logo],
            'email' => $s->org_email ?: $g->email,
            'telephone' => $s->org_phone ?: $g->phone,
            'sameAs' => collect(app(SocialSettings::class)->links)->pluck('url')->filter()->values()->all() ?: null,
        ]);
    }

    public static function website(): array
    {
        $s = app(SeoSettings::class);

        return array_filter([
            '@type' => 'WebSite',
            '@id' => rtrim(self::home(), '/').'/#website',
            'name' => Front::tr($s->site_name),
            'alternateName' => $s->alternate_name,
            'url' => self::home(),
            'inLanguage' => Front::locale(),
            'publisher' => ['@id' => self::orgId()],
        ]);
    }

    /** One LocalBusiness per branch (Egypt, Saudi Arabia). */
    public static function localBusinesses(): array
    {
        return Content::branches()->map(fn (Branch $b) => array_filter([
            '@type' => 'ProfessionalService',
            '@id' => rtrim(self::home(), '/').'/#branch-'.$b->key,
            'name' => Front::tr(app(SeoSettings::class)->site_name).' — '.$b->name,
            'parentOrganization' => ['@id' => self::orgId()],
            'url' => Front::url('contact'),
            'image' => Seo::defaultImage()['url'],
            'email' => $b->email,
            'telephone' => collect($b->phones ?? [])->first(),
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => (string) $b->address ?: null,
                'addressCountry' => strtoupper($b->key) === 'SA' ? 'SA' : (strtoupper($b->key) === 'EG' ? 'EG' : null),
            ]),
            'hasMap' => $b->map_url,
            'openingHours' => $b->opening_hours ? (array) Front::tr($b->opening_hours) : null,
        ]))->values()->all();
    }

    /** @param  list<array{label: string, href?: string}>  $crumbs  without Home (added here) */
    public static function breadcrumb(array $crumbs): array
    {
        $items = [['name' => __('front.T.home'), 'url' => self::home()]];
        foreach ($crumbs as $c) {
            $items[] = ['name' => $c['label'], 'url' => isset($c['href']) ? Front::url($c['href']) : Front::url(Front::$path)];
        }

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn ($it, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['name'], 'item' => $it['url']])->all(),
        ];
    }

    public static function service(Service $s, Seo $seo): array
    {
        return array_filter([
            '@type' => 'Service',
            'name' => $s->name,
            'description' => $seo->description,
            'url' => $seo->canonical,
            'image' => $seo->image['url'],
            'serviceType' => $s->name,
            'provider' => ['@id' => self::orgId()],
            'areaServed' => [['@type' => 'Country', 'name' => 'Saudi Arabia'], ['@type' => 'Country', 'name' => 'Egypt']],
        ]);
    }

    public static function creativeWork(Project $p, Seo $seo): array
    {
        $video = self::projectVideo($p);

        return array_filter([
            '@type' => 'CreativeWork',
            'name' => $p->title,
            'description' => $seo->description,
            'url' => $seo->canonical,
            'image' => $seo->image['url'],
            'dateCreated' => $p->year ? (string) $p->year : null,
            'creator' => ['@id' => self::orgId()],
            'sourceOrganization' => $p->client_name ? ['@type' => 'Organization', 'name' => (string) $p->client_name] : null,
            'genre' => __('front.T.workTypes.'.$p->type),
            'sameAs' => $p->website_url,
            'video' => $video,
        ]);
    }

    /** VideoObject for the work's main video (a video file or a YouTube/Vimeo item). */
    public static function projectVideo(Project $p): ?array
    {
        foreach ($p->mediaItems() as $it) {
            if ($it['type'] === 'video' && isset($it['files']['file'])) {
                $poster = $it['files']['poster'] ?? $p->getFirstMedia('cover_poster');

                return array_filter([
                    '@type' => 'VideoObject',
                    'name' => $p->title,
                    'description' => Seo::clip((string) ($p->summary ?: $p->title)),
                    'thumbnailUrl' => $poster ? Front::mediaSet($poster, 1200)['src'] : Seo::defaultImage()['url'],
                    'uploadDate' => ($p->published_at ?? $p->created_at)?->toAtomString(),
                    'contentUrl' => $it['files']['file']->getUrl(),
                ]);
            }
            if ($it['type'] === 'embed' && ($e = Project::embed($it['data']['url'] ?? ''))) {
                return array_filter([
                    '@type' => 'VideoObject',
                    'name' => $p->title,
                    'description' => Seo::clip((string) ($p->summary ?: $p->title)),
                    'thumbnailUrl' => $e['thumb'] ?: Seo::defaultImage()['url'],
                    'uploadDate' => ($p->published_at ?? $p->created_at)?->toAtomString(),
                    'embedUrl' => $e['src'],
                ]);
            }
        }

        return null;
    }

    public static function blogPosting(Post $p, Seo $seo): array
    {
        $cat = Content::postCategory($p);

        return array_filter([
            '@type' => 'BlogPosting',
            'headline' => Seo::clip((string) $p->title, 110),
            'description' => $seo->description,
            'url' => $seo->canonical,
            'mainEntityOfPage' => $seo->canonical,
            'image' => $seo->image['url'],
            'datePublished' => $p->published_at?->toAtomString(),
            'dateModified' => ($p->updated_at ?? $p->published_at)?->toAtomString(),
            'inLanguage' => Front::locale(),
            'articleSection' => $cat?->name,
            'wordCount' => null,
            'author' => ['@id' => self::orgId()],
            'publisher' => ['@id' => self::orgId()],
        ]);
    }

    /**
     * JobPosting (Google job search). Only what the position page shows: title, text, dates, place, type.
     * Remote positions name the country the applicant must live in instead of an office.
     */
    public static function jobPosting(Vacancy $v, Seo $seo): array
    {
        $html = collect([
            (string) $v->description,
            ...collect(['responsibilities', 'requirements', 'benefits'])->filter(fn ($f) => $v->lines($f))
                ->map(fn ($f) => '<h3>'.e(__('jobs.front.'.$f)).'</h3><ul>'.collect($v->lines($f))->map(fn ($l) => '<li>'.e($l).'</li>')->implode('').'</ul>')->all(),
        ])->filter()->implode('');
        $org = Front::tr(app(SeoSettings::class)->org_name);
        $remote = $v->work_mode === 'remote';

        return array_filter([
            '@type' => 'JobPosting',
            'title' => $v->title,
            'description' => $html ?: e($seo->description),
            'url' => $seo->canonical,
            'datePosted' => ($v->published_at ?? $v->created_at)?->toDateString(),
            'validThrough' => $v->closes_at?->copy()->endOfDay()->toAtomString(),
            'employmentType' => Vacancy::EMPLOYMENT_TYPES[$v->employment_type] ?? null,
            'hiringOrganization' => ['@type' => 'Organization', '@id' => self::orgId(), 'name' => $org, 'sameAs' => self::home(), 'logo' => self::organization()['logo']['url'] ?? null],
            'jobLocationType' => $remote ? 'TELECOMMUTE' : null,
            'applicantLocationRequirements' => $remote && $v->country ? ['@type' => 'Country', 'name' => $v->country] : null,
            'jobLocation' => $remote ? null : ['@type' => 'Place', 'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => (string) $v->location ?: null,
                'addressCountry' => $v->country ?: null,
            ])],
            'experienceRequirements' => $v->experience_years ? ['@type' => 'OccupationalExperienceRequirements', 'monthsOfExperience' => $v->experience_years * 12] : null,
            'directApply' => true,
            'identifier' => ['@type' => 'PropertyValue', 'name' => $org, 'value' => 'job-'.$v->id],
        ]);
    }

    /** CollectionPage with an ItemList of the URLs listed on it (works, blog, a category). */
    public static function collection(string $name, string $description, Collection $urls): array
    {
        return [
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => $description,
            'url' => Front::url(Front::$path),
            'isPartOf' => ['@id' => rtrim(self::home(), '/').'/#website'],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $urls->count(),
                'itemListElement' => $urls->values()->map(fn ($u, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $u])->all(),
            ],
        ];
    }

    /** All objects as one JSON-LD graph, safe inside <script>. */
    public static function json(array $items): string
    {
        return json_encode(['@context' => 'https://schema.org', '@graph' => array_values(array_filter($items))], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /**
     * One item as JSON-LD with its @context. Views call this instead of writing the key themselves:
     * Blade reads "@context" in a template as its own directive and prints PHP code in its place.
     */
    public static function item(array $item): string
    {
        return json_encode(['@context' => 'https://schema.org'] + $item, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
