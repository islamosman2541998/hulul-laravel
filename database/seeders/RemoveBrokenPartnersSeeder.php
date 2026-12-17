<?php

namespace Database\Seeders;

use App\Models\Partner;
use Illuminate\Database\Seeder;

/**
 * Removes the five partner logos that do not work in white (drawn as a solid shape with the name cut out:
 * Petromin, Al-Dawaa, KDK, Loqmet Balady, Mama Sauce), for good, with their logo files.
 * Found by their logo file, so names or links edited in the dashboard do not matter; the other partners are not touched.
 * Safe to run more than once.
 *
 * php artisan db:seed --class=RemoveBrokenPartnersSeeder --force
 */
class RemoveBrokenPartnersSeeder extends Seeder
{
    public const FILES = ['1-3.webp', '10.webp', '40.webp', '67.webp', '69.webp'];

    public function run(): void
    {
        $broken = Partner::withTrashed()
            ->whereHas('media', fn ($q) => $q->where('collection_name', 'logo')->whereIn('file_name', self::FILES))
            ->get();
        $broken->each->forceDelete();

        $this->command?->info('Removed '.$broken->count().' partner logos.');
    }
}
