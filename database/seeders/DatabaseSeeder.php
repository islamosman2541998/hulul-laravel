<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndAdminSeeder::class,
            ContentSeeder::class,
        ]);

        // favicons, app icons and favicon.ico from the bundled mark (spec 6.1); replaced when a square icon is uploaded
        \App\Support\Favicons::generate();
    }
}
