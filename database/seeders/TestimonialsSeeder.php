<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Replaces all testimonials with the ones in database/data/testimonials.php (real client quotes written
 * there by the Hulul team). Nothing is deleted while that file has no quote yet, so the section never empties by accident.
 */
class TestimonialsSeeder extends Seeder
{
    public function run(): void
    {
        $rows = array_values(array_filter(
            require database_path('data/testimonials.php'),
            fn (array $row) => filled(trim($row['quote']['ar'] ?? '')) || filled(trim($row['quote']['en'] ?? '')),
        ));

        if ($rows === []) {
            $this->command?->warn('No quotes in database/data/testimonials.php yet: write the clients\' quotes there first. Nothing was changed.');

            return;
        }

        DB::transaction(function () use ($rows) {
            Testimonial::withTrashed()->get()->each->forceDelete();

            foreach ($rows as $i => $row) {
                $clean = fn (array $values) => array_filter(array_map(fn ($v) => is_array($v) ? array_values(array_filter(array_map('trim', $v))) : trim((string) $v), $values), fn ($v) => filled($v));
                $t = Testimonial::query()->create([
                    'client_name' => $clean($row['client_name']),
                    'role' => $clean($row['role'] ?? []),
                    'quote' => $clean($row['quote']),
                    'work_tags' => $clean($row['work_tags'] ?? []),
                    'keep_color' => (bool) ($row['keep_color'] ?? false),
                    'status' => ContentStatus::Published,
                    'published_at' => now(),
                    'is_active' => true,
                    'is_featured' => true,
                    'sort_order' => $i + 1,
                ]);

                $logo = filled($row['logo'] ?? null) ? database_path('data/testimonials/'.$row['logo']) : null;
                if ($logo && is_file($logo)) {
                    $t->addMedia($logo)->preservingOriginal()->toMediaCollection('logo');
                }
            }
        });

        $this->command?->info('Testimonials replaced: '.count($rows).'.');
    }
}
