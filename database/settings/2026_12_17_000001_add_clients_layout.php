<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Partner logos: the moving strip (as before) or a fixed grid of the first N logos. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('home.clients_layout', 'marquee');
        $this->migrator->add('home.clients_grid_count', 40);
    }
};
