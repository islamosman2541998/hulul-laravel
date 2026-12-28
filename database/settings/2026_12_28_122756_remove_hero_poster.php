<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Video slides of the home hero no longer show a picture before the video: the poster is taken out of every
 * stored slide. The uploaded file stays on the disk.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        // the stored slides come back as objects; they are saved as plain arrays like the dashboard saves them
        $this->migrator->update('hero.slides', fn (array $slides) => array_map(function ($slide) {
            $slide = json_decode(json_encode($slide), true);
            unset($slide['poster']);

            return $slide;
        }, $slides));
    }
};
