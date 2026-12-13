<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class TrackingSettings extends Settings
{
    /** The ID format of each platform (checked in the dashboard and by the SEO seeder). */
    public const PATTERNS = [
        'gtm' => '^GTM-[A-Z0-9]+$',
        'ga4' => '^G-[A-Z0-9]+$',
        'google_ads' => '^AW-[0-9]+$',
        'meta' => '^[0-9]+$',
        'tiktok' => '^[A-Z0-9]+$',
        'snapchat' => '^[a-fA-F0-9-]{36}$',
        'x' => '^[a-zA-Z0-9]+$',
        'linkedin' => '^[0-9]+$',
        'pinterest' => '^[0-9]+$',
        'clarity' => '^[a-zA-Z0-9]+$',
    ];

    public array $platforms;

    public string $google_ads_lead_label;

    public string $google_ads_whatsapp_label;

    public string $x_lead_event_id;

    public string $x_contact_event_id;

    public string $linkedin_lead_conversion_id;

    public string $linkedin_contact_conversion_id;

    public bool $cookie_banner_enabled;

    public static function group(): string
    {
        return 'tracking';
    }

    public function enabled(string $platform): bool
    {
        return ($this->platforms[$platform]['enabled'] ?? false) && filled($this->platforms[$platform]['id'] ?? null);
    }

    public function id(string $platform): string
    {
        return (string) ($this->platforms[$platform]['id'] ?? '');
    }
}
