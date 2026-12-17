<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Project;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Throwable;

/**
 * Adds the promotional video made for Ekram Elderly Care Association (Makkah region) to the works:
 * a video work under "content production", featured on the home page and shown first.
 * The video file is bundled in database/data/projects. Skipped if the work is already there.
 *
 * php artisan db:seed --class=EkramProjectSeeder --force
 */
class EkramProjectSeeder extends Seeder
{
    private const SLUG = 'promotional-video-for-ekram-elderly-care-association';

    public function run(): void
    {
        $file = database_path('data/projects/ekram-elderly-video.mp4');
        if (Project::withTrashed()->where('slug', self::SLUG)->exists()) {
            $this->command?->info('The Ekram work is already there.');

            return;
        }
        if (! is_file($file)) {
            $this->command?->warn("Missing file: {$file}");

            return;
        }

        $uid = (string) Str::uuid();
        $project = Project::create([
            'slug' => self::SLUG,
            'title' => ['ar' => 'فيديو تعريفي لجمعية إكرام المسنين', 'en' => 'Promotional video for Ekram Elderly Care Association'],
            'client_name' => ['ar' => 'جمعية إكرام المسنين بمنطقة مكة المكرمة', 'en' => 'Ekram Elderly Care Association, Makkah Region'],
            'summary' => [
                'ar' => 'فيديو عمودي يعرض تصوّرًا لمركز رعاية متكامل لكبار السن: المبنى من الجو، وصالات الجلوس، والفحوص الطبية، والعلاج الطبيعي، والمسبح، وقاعة الطعام، ويختتم بهوية الجمعية.',
                'en' => 'A vertical video presenting a vision of an integrated care centre for older adults: the building from the air, lounges, medical check-ups, physiotherapy, the pool and the dining hall, closing on the association\'s identity.',
            ],
            'year' => 2026,
            'type' => 'video',
            'website_url' => 'https://ekrammosineen.org.sa/ar',
            'cover_mode' => 'video_crop',
            'cover_focus' => 50,
            'media_items' => [['type' => 'video', 'data' => ['uid' => $uid, 'caption' => ['ar' => 'الفيديو كاملًا', 'en' => 'Full video']]]],
            'status' => ContentStatus::Published,
            'published_at' => now(),
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 0,
        ]);

        // a half-made work (no video) would block the next run: remove it if the files cannot be added
        try {
            $project->addMedia($file)->preservingOriginal()->usingFileName('ekram-elderly-video.mp4')->toMediaCollection('cover_video');
            $project->addMedia($file)->preservingOriginal()->usingFileName('ekram-elderly-video.mp4')
                ->withCustomProperties(['item' => $uid, 'field' => 'file'])->toMediaCollection('media');
        } catch (Throwable $e) {
            $project->forceDelete();

            throw $e;
        }

        $service = Service::query()->where('slug', 'content-production')->first();
        if ($service) {
            $project->services()->sync([$service->id]);
        }

        $this->command?->info('Added the Ekram video work (featured, first on the home page).');
    }
}
