<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Site identity texts and main contacts. Text fields are ['ar' => ..., 'en' => ...]. */
class GeneralSettings extends Settings
{
    public array $site_name;

    public array $tagline;

    /** Short line under the logo in the footer. */
    public array $footer_tag;

    public string $email;

    public string $phone;

    /** Company profile PDF, path on the public disk. */
    public ?string $company_profile;

    /** Case study PDF opened by the hero "Case study" button, path on the public disk. */
    public ?string $case_study;

    public static function group(): string
    {
        return 'general';
    }
}
