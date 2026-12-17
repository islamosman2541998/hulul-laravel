<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The about banner can be an image for each language (now shown by default) or the video. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('home.about_media', 'image');
        $this->migrator->add('home.about_image_ar', null);
        $this->migrator->add('home.about_image_en', null);
    }
};
