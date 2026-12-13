<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Site-wide SEO (spec 6.3). Texts are ['ar' => .., 'en' => ..]. */
class SeoSettings extends Settings
{
    /** "%title%" is the page title, "%sep%" the separator, "%site%" the site name. */
    public string $title_template;

    public string $separator;

    public array $default_description;

    /** The home page's full title (no template) and description. */
    public array $home_title;

    public array $home_description;

    /** WebSite.name and alternateName for Google. */
    public array $site_name;

    public ?string $alternate_name;

    /** Organization: name, logo (square, 112px or larger, path on the public disk or a URL), email, phone. */
    public array $org_name;

    public ?string $org_logo;

    public ?string $org_email;

    public ?string $org_phone;

    /** Search engine verification codes (the content of the meta tag). */
    public ?string $google_verification;

    public ?string $bing_verification;

    public ?string $yandex_verification;

    /** Extra lines for robots.txt; the sitemap line and "Disallow: /admin" are added automatically. */
    public ?string $robots_extra;

    public string $indexnow_key;

    public bool $indexnow_enabled;

    /** Optional /llms.txt. */
    public ?string $llms_txt;

    public static function group(): string
    {
        return 'seo';
    }
}
