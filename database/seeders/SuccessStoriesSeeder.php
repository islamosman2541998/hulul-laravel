<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\SuccessStory;
use Illuminate\Database\Seeder;

/**
 * Adds the client success stories of database/data/success-stories.php (the client's 2027 success stories PDF),
 * published, in the PDF order. Safe on a live site and safe to run again: a story whose slug already exists,
 * also in the trash, is left as it is, so edits and deletions made in the dashboard are kept.
 *
 * php artisan db:seed --class=SuccessStoriesSeeder --force
 */
class SuccessStoriesSeeder extends Seeder
{
    private const TEXTS = ['title', 'sector', 'period', 'badge', 'stat', 'stat_label', 'challenge', 'solution', 'result', 'note'];

    public function run(): void
    {
        $stories = require database_path('data/success-stories.php');
        $existing = SuccessStory::withTrashed()->pluck('slug')->all();
        $added = 0;

        foreach ($stories as $i => $story) {
            if (in_array($story['slug'], $existing, true)) {
                continue;
            }

            SuccessStory::query()->create($this->attributes($story) + [
                'status' => ContentStatus::Published,
                'published_at' => now(),
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
            $added++;
        }

        $this->command?->info("Added {$added} success stories, kept ".(count($stories) - $added).' that already existed.');
    }

    /**
     * @param  array<string, mixed>  $story
     * @return array<string, mixed>
     */
    private function attributes(array $story): array
    {
        $attributes = ['slug' => $story['slug'], 'category' => $story['category']];
        foreach (self::TEXTS as $field) {
            if (isset($story[$field])) {
                $attributes[$field] = array_filter($story[$field], 'filled');
            }
        }
        if (! empty($story['metrics'])) {
            $attributes['metrics'] = [
                'ar' => array_map(fn (array $m) => ['value' => $m[0], 'label' => $m[1]], $story['metrics']),
                'en' => array_map(fn (array $m) => ['value' => $m[2], 'label' => $m[3]], $story['metrics']),
            ];
        }

        return $attributes;
    }
}
