<?php

namespace Database\Seeders;

use App\Models\Partner;
use App\Settings\HomeSettings;
use Illuminate\Database\Seeder;

/**
 * Replaces all partner logos with the set in database/data/partners (one file per logo, named by its number).
 * Old partners are removed for good, with their logo files. The new ones keep the files' number order,
 * show in white (keep_color off) except the few in KEEP_COLOR, and are split in two: the first half in the first row of the strip,
 * the rest in the second row. Names and links can be filled in from the dashboard afterwards.
 *
 * php artisan db:seed --class=PartnersSeeder --force
 */
class PartnersSeeder extends Seeder
{
    /**
     * Logos drawn as a solid shape with the name cut out in another colour (Petromin, Al-Dawaa, KDK,
     * Loqmet Balady, Mama Sauce): in white they turn into a blank white shape, so they keep their colours.
     */
    private const KEEP_COLOR = ['1-3', '10', '40', '67', '69'];

    public function run(): void
    {
        $files = glob(database_path('data/partners/*.webp')) ?: [];
        usort($files, fn (string $a, string $b) => strnatcmp(basename($a, '.webp'), basename($b, '.webp')));
        if (! $files) {
            $this->command?->warn('No logos in database/data/partners.');

            return;
        }

        $old = Partner::withTrashed()->get();
        $old->each->forceDelete();

        $half = (int) ceil(count($files) / 2);
        foreach ($files as $i => $path) {
            $number = basename($path, '.webp');
            $partner = Partner::create([
                'name' => "Partner {$number}",
                'url' => null,
                'marquee_row' => $i < $half ? '1' : '2',
                'keep_color' => in_array($number, self::KEEP_COLOR, true),
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
            $partner->addMedia($path)->preservingOriginal()->toMediaCollection('logo');
        }

        // the second half lives in the second row: make sure it is shown
        $home = app(HomeSettings::class);
        $home->clients_second_row = true;
        $home->save();

        $this->command?->info('Removed '.$old->count().' partners, added '.count($files).' in number order (white, '.count(self::KEEP_COLOR).' in colour).');
    }
}
