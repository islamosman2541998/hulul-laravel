<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Home hero slider. Each slide: media_type (image|video), image, video, video_mobile, poster (a path on the public
 * disk or a full URL), grayscale, texts per language (eyebrow, line1, line2, sub, body, primary_text,
 * secondary_text, case_text), primary_url, secondary_url and case_url (a page path like "start-project" or a full
 * URL; an empty secondary_url opens the company profile, an empty case_url the case study PDF or the work page).
 */
class HeroSettings extends Settings
{
    public array $slides;

    /** Seconds each slide stays before the next one. */
    public int $interval;

    public static function group(): string
    {
        return 'hero';
    }
}
