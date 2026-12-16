<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The video under the about section, uploaded from the dashboard (empty = the default video). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('home.about_video', null);
        $this->migrator->add('home.about_poster', null);
    }
};
