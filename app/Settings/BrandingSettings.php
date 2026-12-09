<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Brand files (spec 6.1, 6.2). Paths are on the public disk (or full URLs). */
class BrandingSettings extends Settings
{
    /** One square image (512px or larger); the favicons, app icons and manifest are made from it. */
    public ?string $favicon;

    /** Version of the generated icons, changed on every upload (cache busting). */
    public ?string $favicon_version;

    public string $theme_color;

    /** Share image used when a page has none of its own: 1200 x 630, with the Hulul logo. */
    public ?string $default_og;

    public static function group(): string
    {
        return 'branding';
    }
}
