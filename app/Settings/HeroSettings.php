<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Home hero (spec 3.2 HeroSettings). Media fields hold a path on the public disk or a full URL. */
class HeroSettings extends Settings
{
    public array $eyebrow;

    public array $line1;

    public array $line2;

    public array $sub;

    public array $body;

    public array $primary_text;

    /** Page path ("start-project") or a full URL. */
    public string $primary_url;

    /** Second link: the company profile PDF. */
    public array $secondary_text;

    public ?string $video_desktop;

    public ?string $video_mobile;

    public ?string $poster;

    public static function group(): string
    {
        return 'hero';
    }
}
