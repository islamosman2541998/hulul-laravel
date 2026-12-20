<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** No banner under the about section any more (the dashboard can still bring back the image or the video). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('home.about_media', fn () => 'none');
    }
};
