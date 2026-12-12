<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LegacyPortfolioSamplesSeeder extends Seeder
{
    public function run(): void
    {
        config(['queue.default' => 'sync', 'media-library.queue_connection_name' => 'sync']);

        $dir = database_path('data/works/legacy');
        $nextSortOrder = (int) Project::query()->max('sort_order') + 1;
        $samples = [
            ['ac-delco-service-center-website', 'website', 'AC Delco Service Center', 'تصميم وتطوير موقع مركز خدمة AC Delco', 'Website Design & Development for AC Delco Service Center', '6uaZXQOkH4CpDqEQGvET9v0xMXJNeo5aO2p3rnOp.webp', 'web-development', 'https://acdelco.e1s.me/en'],
            ['golden-mastery-elevators-website', 'website', 'Golden Mastery Elevators', 'تصميم وتطوير موقع Golden Mastery Elevators', 'Website Design & Development for Golden Mastery Elevators', 'NviUvLAQdtNkOuh49hDmilgFZGGyzxqFcBRHdTim.webp', 'web-development', 'https://itqan-elevators.com/ar'],
            ['al-malhaan-mall-social-media', 'design', 'Al Malhaan Mall', 'تصميمات سوشيال ميديا لمول الملحان', 'Social Media Designs for Al Malhaan Mall', 'AOjVQSytkwqEiXw9b72bKRL8c8MN6vfi4fQTW1fd.webp', 'social-media'],
            ['qasr-al-rayhan-social-media', 'design', 'Qasr Al Rayhan', 'تصميمات سوشيال ميديا لقصر الريحان', 'Social Media Designs for Qasr Al Rayhan', '5QzFJ0lvKU46JE5RgeUOmfe86xEqh3LMqkrbyC5I.webp', 'social-media'],
            ['larrison-international-brand-identity', 'branding', 'Larrison International', 'تصميم هوية بصرية لـ Larrison International', 'Brand Identity Design for Larrison International', 'WnhjjgElnMsqWcPK7ua9KZXGte3lWJWpNCk86rcJ.webp', 'branding'],
            ['parts-52-brand-identity', 'branding', 'Parts 52', 'تصميم هوية بصرية لـ Parts 52', 'Brand Identity Design for Parts 52', 'UvOViU1yS4anocVDysoFVqYNl2kHqvJGWR5u2zwK.webp', 'branding'],
            ['commercial-kiosk-branding-signage', 'design', null, 'تنفيذ هوية ولافتات كشك تجاري', 'Commercial Kiosk Branding & Signage', 'Ziw6rTVlkv4pLOa2ZFCiWq5DdDVMGKpwK6B3svcX.webp', 'branding'],
            ['exterior-cladding-installation', 'design', null, 'تنفيذ كسوة واجهة خارجية', 'Exterior Cladding Installation', 'HSkjmYBbxOsYDLkEgqDKDQgOBZG4nCiHNJxMaZJQ.webp', 'branding'],
            ['district-4-developments-promotional-video', 'video', 'District 4 Developments', 'فيديو ترويجي لـ District 4 Developments', 'Promotional Video for District 4 Developments', 'district-4-video.jpg', 'content-production', null, 'https://www.youtube.com/shorts/A2fM9o5T-Mg'],
            ['epd-developments-promotional-video', 'video', 'EPD Developments', 'فيديو ترويجي لـ EPD Developments', 'Promotional Video for EPD Developments', 'epd-video.jpg', 'content-production', null, 'https://www.youtube.com/watch?v=1flVPsNrfdo'],
        ];

        foreach ($samples as $index => $sample) {
            [$slug, $type, $client, $ar, $en, $file, $serviceSlug, $websiteUrl, $embedUrl] = array_pad($sample, 9, null);
            $existing = Project::query()->where('slug', $slug)->first();
            if ($existing) {
                $this->addWebsiteScreenshot($existing, $dir);

                continue;
            }

            $path = $dir.DIRECTORY_SEPARATOR.$file;
            $service = Service::query()->where('slug', $serviceSlug)->first();
            if (! is_file($path) || ! $service) {
                $this->command?->warn("Missing file or service for legacy work: {$slug}");

                continue;
            }

            $project = Project::create([
                'slug' => $slug,
                'title' => ['ar' => $ar, 'en' => $en],
                'client_name' => $client ? ['ar' => $client, 'en' => $client] : null,
                'type' => $type,
                'website_url' => $websiteUrl,
                'cover_mode' => $type === 'website' ? 'website' : 'image',
                'needs_review' => true,
                'status' => ContentStatus::Published,
                'published_at' => now(),
                'sort_order' => $nextSortOrder++,
                'is_featured' => $index < 6 || $type === 'video',
            ]);
            $project->services()->attach($service->id);
            $project->addMedia($path)->preservingOriginal()->toMediaCollection('cover_image');

            $uid = (string) Str::uuid();
            if ($embedUrl) {
                $items = [['type' => 'embed', 'data' => ['uid' => $uid, 'url' => $embedUrl, 'caption' => ['ar' => $ar, 'en' => $en]]]];
            } else {
                $project->addMedia($path)->preservingOriginal()
                    ->withCustomProperties(['item' => $uid, 'field' => 'file'])
                    ->toMediaCollection('media');
                $items = [['type' => 'image', 'data' => ['uid' => $uid, 'alt' => ['ar' => $ar, 'en' => $en]]]];
            }

            if ($slug === 'larrison-international-brand-identity') {
                $pdfPath = $dir.DIRECTORY_SEPARATOR.'larrison-identity.pdf';
                if (is_file($pdfPath)) {
                    $pdfUid = (string) Str::uuid();
                    $project->addMedia($pdfPath)->preservingOriginal()
                        ->withCustomProperties(['item' => $pdfUid, 'field' => 'file'])
                        ->toMediaCollection('media');
                    $items[] = ['type' => 'pdf', 'data' => ['uid' => $pdfUid, 'title' => ['ar' => $ar, 'en' => $en]]];
                }
            }

            $project->media_items = $items;
            $project->saveQuietly();
            $this->addWebsiteScreenshot($project, $dir);
        }
    }

    private function addWebsiteScreenshot(Project $project, string $dir): void
    {
        $file = match ($project->slug) {
            'ac-delco-service-center-website' => 'ac-delco-full.png',
            'golden-mastery-elevators-website' => 'golden-mastery-full.png',
            default => null,
        };
        if (! $file || $project->getFirstMedia('cover_screenshot')) {
            return;
        }

        $path = $dir.DIRECTORY_SEPARATOR.$file;
        if (! is_file($path)) {
            $this->command?->warn("Missing website screenshot: {$path}");

            return;
        }

        $project->addMedia($path)->preservingOriginal()->toMediaCollection('cover_screenshot');
        $uid = (string) Str::uuid();
        $project->addMedia($path)->preservingOriginal()
            ->withCustomProperties(['item' => $uid, 'field' => 'file'])
            ->toMediaCollection('media');
        $items = $project->media_items ?? [];
        array_unshift($items, ['type' => 'website', 'data' => ['uid' => $uid, 'caption' => $project->getTranslations('title')]]);
        $project->media_items = $items;
        $project->cover_mode = 'website';
        $project->saveQuietly();
    }
}
