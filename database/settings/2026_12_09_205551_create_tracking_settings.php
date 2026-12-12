<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $platforms = [];
        foreach (['gtm', 'ga4', 'google_ads', 'meta', 'tiktok', 'snapchat', 'x', 'linkedin', 'pinterest', 'clarity'] as $platform) {
            $platforms[$platform] = ['enabled' => false, 'id' => ''];
        }
        $this->migrator->add('tracking.platforms', $platforms);
        $this->migrator->add('tracking.google_ads_lead_label', '');
        $this->migrator->add('tracking.google_ads_whatsapp_label', '');
        $this->migrator->add('tracking.x_lead_event_id', '');
        $this->migrator->add('tracking.x_contact_event_id', '');
        $this->migrator->add('tracking.linkedin_lead_conversion_id', '');
        $this->migrator->add('tracking.linkedin_contact_conversion_id', '');
        $this->migrator->add('tracking.cookie_banner_enabled', true);
    }
};
