<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\Front;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Throwable;

/**
 * Moves the current site content into the database (spec 9): nothing typed by hand.
 * Source: database/data/content.json (exported from the static site) + the works of the old Laravel project.
 * Stock photos are downloaded and stored in the media library, so the site does not depend on outside links.
 */
class ContentSeeder extends Seeder
{
    private array $d;

    private array $svc = []; // slug => Service

    public function run(): void
    {
        config(['queue.default' => 'sync', 'media-library.queue_connection_name' => 'sync']); // make the image sizes now
        $this->d = Front::data();

        $this->services();
        $this->pages();
        $this->branches();
        $this->partnersAndTestimonials();
        $this->faqs();
        $this->posts();
        $this->projects();
        $this->call(LegacyPortfolioSamplesSeeder::class);
        $this->files();
    }

    /** ['ar' => ..., 'en' => ...] from a getter run on each language's content. */
    private function both(callable $get): array
    {
        return ['ar' => $get($this->d['ar']), 'en' => $get($this->d['en'])];
    }

    private function photo(HasMedia $model, int|string $pexelsId, string $collection): void
    {
        try {
            $model->addMediaFromUrl(Front::px($pexelsId, 1920))
                ->usingFileName("{$collection}-{$pexelsId}.jpg")
                ->withCustomProperties(['source' => 'pexels', 'pexels_id' => $pexelsId])
                ->toMediaCollection($collection);
        } catch (Throwable $e) {
            $this->command?->warn("Photo {$pexelsId} not downloaded: ".$e->getMessage());
        }
    }

    private function file(HasMedia $model, string $path, string $collection, array $props = []): void
    {
        if (! is_file($path)) {
            $this->command?->warn("Missing file: {$path}");

            return;
        }
        $model->addMedia($path)->preservingOriginal()->withCustomProperties($props)->toMediaCollection($collection);
    }

    private function services(): void
    {
        $map = ['strategy' => 'other', 'branding' => 'branding', 'digital-marketing' => 'digital', 'social-media' => 'social',
            'content-production' => 'production', 'web-development' => 'web', 'apps' => 'web', 'ai-solutions' => 'other',
            'influencer-marketing' => 'social', 'crm' => 'other'];
        $method = $this->both(fn ($c) => $c['method']);

        foreach ($this->d['ar']['services'] as $i => $ar) {
            $en = $this->d['en']['services'][$i];
            $s = Service::create([
                'slug' => $ar['slug'],
                'name' => ['ar' => $ar['name'], 'en' => $en['name']],
                'short' => ['ar' => $ar['short'], 'en' => $en['short']],
                'intro' => ['ar' => $ar['intro'], 'en' => $en['intro']],
                'items' => ['ar' => $ar['items'], 'en' => $en['items']],
                'cta' => ['ar' => $ar['cta'], 'en' => $en['cta']],
                'method' => $method,
                'work_category' => $map[$ar['slug']] ?? 'other',
                'sort_order' => $i + 1,
                'is_featured' => true,
                'status' => ContentStatus::Published,
                'published_at' => now(),
            ]);
            $this->file($s, public_path('assets/img/mascots/'.Front::MASCOTS[$ar['slug']]), 'mascot');
            $this->photo($s, $ar['img'], 'hero');
            $this->svc[$ar['slug']] = $s;
        }
    }

    private function pages(): void
    {
        $img = $this->d['pageImages'];
        $t = fn ($path) => $this->both(fn ($c) => data_get($c, $path));
        $pages = [
            'about' => [
                'title' => $t('T.pages.about.h1'), 'intro' => $t('T.pages.about.lead'),
                'seo_title' => $t('T.pages.about.title'), 'seo_description' => $t('T.pages.about.desc'),
                'sections' => $this->both(fn ($c) => [
                    'lead' => $c['T']['about']['h2'], 'p1' => $c['T']['about']['p1'], 'p2' => $c['T']['about']['p2'],
                    'cta' => $c['T']['about']['cta'],
                    'story_eyebrow' => $c['V']['eyebrows']['story'], 'story_title' => $c['V']['storyH'], 'story_label' => $c['V']['story'],
                    'mission' => $c['T']['about']['mission'], 'mission_text' => $c['T']['about']['missionText'],
                    'vision' => $c['T']['about']['vision'], 'vision_text' => $c['T']['about']['visionText'],
                    'why_title' => $c['T']['why']['h2'], 'why' => $c['why'],
                ]),
                'img' => $img['about'],
            ],
            'services' => [
                'title' => $t('T.pages.services.h1'), 'intro' => $t('T.svc.p'),
                'seo_title' => $t('T.pages.services.title'), 'seo_description' => $t('T.pages.services.desc'),
                'sections' => $this->both(fn ($c) => ['heading' => $c['T']['svc']['h2'], 'innov' => $c['T']['innov']]),
                'img' => $img['services'],
            ],
            'work' => [
                'title' => $t('T.pages.work.h1'), 'intro' => $t('T.work.p'),
                'seo_title' => $t('T.pages.work.title'), 'seo_description' => $t('T.pages.work.desc'),
                'sections' => $this->both(fn ($c) => ['heading' => $c['T']['work']['h2']]),
                'img' => $img['work'],
            ],
            'blog' => [
                'title' => $t('V.blog.eyebrow'), 'intro' => $t('V.blog.lead'),
                'seo_title' => $t('V.blog.pageTitle'), 'seo_description' => $t('V.blog.desc'),
                'sections' => $this->both(fn ($c) => ['heading' => $c['V']['blog']['title']]),
                'img' => $img['blog'],
            ],
            'contact' => [
                'title' => $t('T.pages.contact.h1'), 'intro' => $t('T.pages.contact.lead'),
                'seo_title' => $t('T.pages.contact.title'), 'seo_description' => $t('T.pages.contact.desc'),
                'sections' => $this->both(fn ($c) => ['heading' => $c['T']['contact']['h2']]),
                'img' => $img['contact'],
            ],
            'start' => [
                'title' => $t('T.start.title'), 'intro' => $t('T.start.lead'),
                'seo_title' => $t('T.pages.start.title'), 'seo_description' => $t('T.pages.start.desc'),
                'sections' => $this->both(fn ($c) => ['heading' => $c['T']['start']['title']]),
                'img' => $img['start'],
            ],
        ];
        foreach (['privacy', 'terms'] as $legal) {
            $pages[$legal] = [
                'title' => $t("T.{$legal}"),
                'body' => $this->both(fn ($c) => '<p>'.e(Front::fmt($c['T']['legalText'], $c['T'][$legal])).'</p>'),
                'img' => $img['legal'],
            ];
        }

        $i = 0;
        foreach ($pages as $key => $data) {
            $photo = $data['img'];
            unset($data['img']);
            $page = Page::create($data + ['key' => $key, 'sort_order' => ++$i, 'status' => ContentStatus::Published, 'published_at' => now()]);
            $this->photo($page, $photo, 'hero');
        }
    }

    private function branches(): void
    {
        foreach ($this->d['site']['branches'] as $i => $b) {
            Branch::create([
                'key' => $b['key'],
                'name' => $b['name'],
                'address' => $b['address'],
                'phones' => array_column($b['phones'], 'label'),
                'email' => $b['email'],
                'whatsapp' => preg_replace('/\D/', '', $b['whatsapp']),
                'sort_order' => $i + 1,
            ]);
        }
    }

    private function partnersAndTestimonials(): void
    {
        foreach ($this->d['partners'] as $i => $p) {
            $partner = Partner::create([
                'name' => $p['name'], 'url' => $p['href'] ?: null, 'keep_color' => ! empty($p['color']), 'sort_order' => $i + 1,
            ]);
            $this->file($partner, public_path('assets/img/partners/'.$p['file']), 'logo');
        }

        foreach ($this->d['ar']['testimonials'] as $i => $ar) {
            $en = $this->d['en']['testimonials'][$i];
            $t = Testimonial::create([
                'client_name' => ['ar' => $ar['name'], 'en' => $en['name']],
                // empty until the client approves their own words (never written for them)
                'quote' => ['ar' => $ar['quote'], 'en' => $en['quote']],
                'work_tags' => ['ar' => explode(' · ', $ar['work']), 'en' => explode(' · ', $en['work'])],
                'keep_color' => ! empty($ar['color']),
                'sort_order' => $i + 1,
                'status' => ContentStatus::Published,
                'published_at' => now(),
            ]);
            $this->file($t, public_path('assets/img/partners/'.$ar['logo']), 'logo');
        }
    }

    private function faqs(): void
    {
        foreach ($this->d['faq'] as $i => $f) {
            Faq::create([
                'question' => $f['q'], 'answer' => $f['a'], 'show_on_home' => true, 'sort_order' => $i + 1,
                'status' => ContentStatus::Published, 'published_at' => now(),
            ]);
        }
    }

    /** Static article blocks -> rich editor HTML. */
    private function html(array $blocks): string
    {
        return collect($blocks)->map(function ($b) {
            if (is_string($b)) {
                return '<p>'.e($b).'</p>';
            }
            [$type, $val] = $b;

            return match ($type) {
                'h' => '<h2>'.e($val).'</h2>',
                'ul' => '<ul>'.collect($val)->map(fn ($li) => '<li>'.e($li).'</li>')->join('').'</ul>',
                'quote' => '<blockquote><p>'.e($val).'</p></blockquote>',
            };
        })->join('');
    }

    private function posts(): void
    {
        $author = User::query()->orderBy('id')->value('id');
        // Blog categories: the static site filtered articles by service, so each category starts with that service's name.
        $cats = [];
        foreach ($this->d['ar']['posts'] as $ar) {
            $svc = $this->svc[$ar['svc']];
            $cats[$ar['svc']] ??= Category::create([
                'slug' => $svc->slug,
                'name' => $svc->getTranslations('name'),
                'sort_order' => count($cats) + 1,
            ]);
        }
        foreach ($this->d['ar']['posts'] as $i => $ar) {
            $en = collect($this->d['en']['posts'])->firstWhere('slug', $ar['slug']);
            $post = Post::create([
                'category_id' => $cats[$ar['svc']]->id,
                'slug' => $ar['slug'],
                'title' => ['ar' => $ar['title'], 'en' => $en['title']],
                'excerpt' => ['ar' => $ar['excerpt'], 'en' => $en['excerpt']],
                'body' => ['ar' => $this->html($ar['body']), 'en' => $this->html($en['body'])],
                'author_id' => $author,
                'status' => ContentStatus::Published,
                'published_at' => $ar['date'].' 09:00:00',
                'sort_order' => $i + 1,
            ]);
            $post->forceFill(['reading_minutes' => $ar['mins']])->saveQuietly(); // keep the minutes shown today
            $post->services()->attach($this->svc[$ar['svc']]->id);
            $this->photo($post, $ar['img'], 'cover');
        }
    }

    /**
     * Real works from the old Laravel project (C:\laragon\www\Hulul-eg). Their titles in that database
     * were test data, so the titles here are written from the images and flagged "needs review".
     */
    private function projects(): void
    {
        $dir = env('OLD_PORTFOLIO_PATH', base_path('../Hulul-eg/public/attachments/portfolio'));
        $localDir = database_path('data/works/legacy');
        if (! is_dir($dir) && ! is_dir($localDir)) {
            $this->command?->warn('No portfolio files found; no works imported.');

            return;
        }
        $works = [
            ['xoAb8jGQ5Buwpsz6BHgbtGBF7kef95bvbP32qWml.webp', 'design', ['social-media'], 'District 4 Developments',
                'تصميمات سوشيال ميديا لمشروعات District 4', 'Social media designs for District 4 Developments'],
            ['9KsXCWaJ3Inf9kzvHcYaNChxHARvg2t5zwvTBrHY.webp', 'campaign', ['social-media', 'digital-marketing'], 'District 4 Developments',
                'حملة «Upgrade your life» لمشروع Triangle', '“Upgrade your life” campaign for Triangle'],
            ['iw7AWGodKbLfmtgfR2DSkuawwJmalJspBnFQLrpj.webp', 'design', ['social-media'], 'EPD Egy Plan Developments',
                'تصميمات سوشيال ميديا لـ EPD', 'Social media designs for EPD'],
            ['HK4voTv8M5ZPTxMclS0Vi7KSsN9LqntXMI4bL4C3.webp', 'design', ['digital-marketing'], null,
                'إعلان لنظام إدارة العيادات', 'Ad for a clinic management system'],
            ['jsrzm9TQMLkopHQFcWbiR1sBbHZxDjpnU9r7V3I2.webp', 'design', ['social-media'], 'Rest',
                'تصميم صيفي لمياه Rest', 'Summer design for Rest water'],
            ['h7v4mQBkdkhDcVIfnkFxJoLe0Z0DwhzLxJFRKLDP.webp', 'branding', ['branding'], 'TEGIC',
                'تصميم نتيجة بهوية TEGIC', 'Branded calendar for TEGIC'],
            ['Gzq2ZWAgLE9UGh4Fg3dXOWrqlyDag4n2iA3j9ulp.webp', 'branding', ['branding'], 'Medlab',
                'هوية وأدوات مكتبية لـ Medlab', 'Brand identity and stationery for Medlab'],
            ['Q0gNIhnw5HcGc6Ly8dx9gjQVqX9cCdEcBzWJU23T.webp', 'campaign', ['social-media'], null,
                'حملة توعية بالزكاة', 'Zakat awareness campaign'],
            ['Y0GoI85IhA7xlASFBNDKddY2hNeT87LPHaYyCSwE.webp', 'design', ['social-media', 'content-production'], null,
                'تقرير مشروع إفطار صائم في رمضان', 'Ramadan iftar project report'],
            ['xRm6CWiDHSJ9oNY10U4ffRpcuTuJC3JZi3Erit9j.mp4', 'video', ['content-production'], null,
                'فيديو إعلاني قصير', 'Short promo video'],
            ['7EJYkOHMfgbcQJLhTtEZP4fZ2rH2AqhHLChkw8oZ.webp', 'branding', ['branding'], 'Hulul',
                'تطبيق هوية حلول على الأكواب', 'Hulul identity on mugs'],
            ['mRy5nClQMGsYPit9rrrzywFpNt1yOqdn1Nybg8qr.webp', 'website', ['web-development'], 'Hulul',
                'موقع حلول', 'Hulul website'],
            // a 2-page print of the website; stays a draft until its full-page screenshot is uploaded
            ['k5ptRSpllvLm8Qn1icHgggXbcWZpP057ZJ9eUO0m.pdf', 'website', ['web-development'], 'Dalia El-Haggar Florist',
                'موقع مشتل داليا الحجار', 'Dalia El-Haggar Florist website', 'https://daliaelhaggar.com/en', ContentStatus::Draft],
        ];

        // made for this import (database/data/works): a full-page shot of the Hulul site and the promo video's poster
        $extra = database_path('data/works');

        foreach ($works as $i => $w) {
            [$file, $type, $services, $client, $ar, $en] = $w;
            $url = $w[6] ?? ($type === 'website' && $client === 'Hulul' ? 'https://hululeg.com' : null);
            $path = is_file($dir.DIRECTORY_SEPARATOR.$file)
                ? $dir.DIRECTORY_SEPARATOR.$file
                : $localDir.DIRECTORY_SEPARATOR.$file;
            if (! is_file($path)) {
                $this->command?->warn("Portfolio file missing: {$file}");

                continue;
            }
            $ext = pathinfo($file, PATHINFO_EXTENSION);
            $hululSite = $type === 'website' && $client === 'Hulul';

            $project = Project::create([
                'slug' => Str::slug($en),
                'title' => ['ar' => $ar, 'en' => $en],
                'client_name' => $client ? ['ar' => $client, 'en' => $client] : null,
                'type' => $type,
                'website_url' => $url,
                // the promo video is landscape, so it sits on a blurred fill inside the portrait card
                'cover_mode' => match (true) {
                    $ext === 'mp4' => 'video_blur', $type === 'website' => 'website', default => 'image'
                },
                'cover_focus' => 50,
                'needs_review' => true,
                'status' => $w[7] ?? ContentStatus::Published,
                'published_at' => now()->subDays($i),
                'sort_order' => $i + 1,
                'is_featured' => $i < 6,
            ]);
            $project->services()->attach(collect($services)->map(fn ($s) => $this->svc[$s]->id));

            // the media list: each item's files carry its uid (spec 4.4)
            $items = [];
            $item = function (string $kind, array $files, array $data = []) use ($project, &$items) {
                $uid = (string) Str::uuid();
                foreach ($files as $field => $file) {
                    $this->file($project, $file, 'media', ['item' => $uid, 'field' => $field]);
                }
                $items[] = ['type' => $kind, 'data' => ['uid' => $uid] + $data];
            };
            $names = ['ar' => $ar, 'en' => $en];

            if ($ext === 'mp4') {
                $poster = $extra.'/promo-video-poster.webp';
                $this->file($project, $path, 'cover_video');
                $this->file($project, $poster, 'cover_poster');
                $item('video', ['file' => $path, 'poster' => $poster]);
            } elseif ($ext === 'pdf') {
                $item('pdf', ['file' => $path], ['title' => $names]);
            } else {
                if ($hululSite) {
                    $shot = $extra.'/hulul-website-full.webp';
                    $this->file($project, $shot, 'cover_screenshot');
                    $item('website', ['file' => $shot], ['caption' => ['ar' => 'الصفحة الرئيسية', 'en' => 'Home page']]);
                }
                // no cover image: the card uses the first image of the list, cropped from the center (spec 4.3)
                $item('image', ['file' => $path], ['alt' => $names]);
            }
            $project->media_items = $items;
            $project->saveQuietly();
        }
    }

    private function files(): void
    {
        $pdf = public_path('assets/files/hulul-company-profile.pdf');
        if (is_file($pdf)) {
            Storage::disk('public')->put('files/hulul-company-profile.pdf', file_get_contents($pdf));
            $general = app(GeneralSettings::class);
            $general->company_profile = 'files/hulul-company-profile.pdf';
            $general->save();
        }
    }
}
