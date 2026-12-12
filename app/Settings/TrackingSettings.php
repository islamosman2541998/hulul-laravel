<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class TrackingSettings extends Settings
{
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
