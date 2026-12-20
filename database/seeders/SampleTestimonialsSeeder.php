<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Removes all testimonials and adds six clearly marked placeholders («نص تجريبي» / "Sample text"), so the home
 * section shows while the real client quotes are collected. Replace each one from the dashboard (Testimonials).
 */
class SampleTestimonialsSeeder extends Seeder
{
    public function run(): void
    {
        $short = [
            'ar' => 'نص تجريبي لرأي عميل، يُستبدل برأي حقيقي من لوحة التحكم.',
            'en' => 'Sample text for a client testimonial, to be replaced with a real one from the dashboard.',
        ];
        $long = [
            'ar' => 'هذا نص تجريبي يوضح شكل رأي العميل في هذا القسم عندما يكون الرأي أطول من سطر أو سطرين، ويُستبدل برأي حقيقي من أحد عملائنا من خلال لوحة التحكم.',
            'en' => 'This is sample text showing how a client testimonial looks in this section when it runs longer than a line or two. Replace it with a real quote from one of our clients in the dashboard.',
        ];
        $tags = [
            ['ar' => ['هوية بصرية', 'سوشيال ميديا'], 'en' => ['Branding', 'Social media']],
            ['ar' => ['تصميم موقع'], 'en' => ['Website design']],
            ['ar' => ['إنتاج فيديو', 'إعلانات ممولة'], 'en' => ['Video production', 'Paid ads']],
        ];

        DB::transaction(function () use ($short, $long, $tags) {
            Testimonial::withTrashed()->get()->each->forceDelete();

            foreach (range(1, 6) as $i) {
                Testimonial::query()->create([
                    'client_name' => ['ar' => 'اسم العميل '.$i, 'en' => 'Client name '.$i],
                    'role' => ['ar' => 'المسمى الوظيفي، اسم الشركة', 'en' => 'Job title, company name'],
                    'quote' => $i % 2 ? $long : $short,
                    'work_tags' => $tags[($i - 1) % 3],
                    'keep_color' => false,
                    'status' => ContentStatus::Published,
                    'published_at' => now(),
                    'is_active' => true,
                    'is_featured' => true,
                    'sort_order' => $i,
                ]);
            }
        });

        $this->command?->info('Testimonials replaced with 6 sample ones: replace them with real client quotes from the dashboard.');
    }
}
