<?php

namespace Database\Seeders;

use App\Models\Service;
use App\Support\Front;
use Illuminate\Database\Seeder;
use Throwable;

/**
 * Photos of the services section (home + /services), the same Pexels photos as the reference design
 * (hulul-v1.e1s.me). Stored on the site, in each service's "services section photo".
 * Run on the server: php artisan db:seed --class=ServiceCoversSeeder --force
 *
 * Safe to run again: a service that already has a photo (for example one uploaded from the
 * dashboard) is left as it is.
 */
class ServiceCoversSeeder extends Seeder
{
    /** service slug => Pexels photo id */
    public const PHOTOS = [
        'strategy' => 7693745,
        'branding' => 7598021,
        'digital-marketing' => 7109316,
        'social-media' => 13929769,
        'content-production' => 29043652,
        'web-development' => 36747234,
        'apps' => 11780441,
        'ai-solutions' => 16323581,
        'influencer-marketing' => 13929323,
        'crm' => 7709196,
    ];

    public function run(): void
    {
        foreach (self::PHOTOS as $slug => $id) {
            $service = Service::query()->where('slug', $slug)->first();
            if (! $service) {
                $this->command?->warn("No service: {$slug}");

                continue;
            }
            if ($service->hasMedia('cover')) {
                $this->command?->info("Kept: {$slug}");

                continue;
            }

            try {
                // the same photo is often already on disk as the page header photo; copy it instead of downloading
                $hero = $service->getFirstMedia('hero');
                if ($hero && (int) $hero->getCustomProperty('pexels_id') === $id && is_file($hero->getPath())) {
                    $service->addMedia($hero->getPath())->preservingOriginal()
                        ->usingFileName("cover-{$id}.jpg")
                        ->withCustomProperties(['source' => 'pexels', 'pexels_id' => $id])
                        ->toMediaCollection('cover');
                } else {
                    $service->addMediaFromUrl(Front::px($id, 1920))
                        ->usingFileName("cover-{$id}.jpg")
                        ->withCustomProperties(['source' => 'pexels', 'pexels_id' => $id])
                        ->toMediaCollection('cover');
                }
                $this->command?->info("Photo added: {$slug}");
            } catch (Throwable $e) {
                $this->command?->warn("Photo {$id} for {$slug} not added: ".$e->getMessage());
            }
        }
    }
}
