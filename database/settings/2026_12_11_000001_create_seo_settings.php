<?php

use Illuminate\Support\Str;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** SEO and branding settings (spec 6.1 to 6.3), with the values the site uses today. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('seo.title_template', '%title%%sep%%site%');
        $this->migrator->add('seo.separator', ' | ');
        $this->migrator->add('seo.default_description', [
            'ar' => 'حلول وكالة تسويق وإبداع وتقنية في السوق السعودي والخليجي: استراتيجية، هوية، تسويق رقمي، محتوى، مواقع وتطبيقات.',
            'en' => 'Hulul is a marketing, creative and technology agency for Saudi Arabia, the Gulf and Egypt: strategy, branding, digital marketing, content, websites and apps.',
        ]);
        $this->migrator->add('seo.site_name', ['ar' => 'حلول', 'en' => 'Hulul']);
        $this->migrator->add('seo.alternate_name', 'Hulul EG');
        $this->migrator->add('seo.org_name', ['ar' => 'حلول', 'en' => 'Hulul Media Agency']);
        $this->migrator->add('seo.org_logo', null);
        $this->migrator->add('seo.org_email', null);
        $this->migrator->add('seo.org_phone', null);
        $this->migrator->add('seo.google_verification', null);
        $this->migrator->add('seo.bing_verification', null);
        $this->migrator->add('seo.yandex_verification', null);
        $this->migrator->add('seo.robots_extra', null);
        $this->migrator->add('seo.indexnow_key', Str::lower(Str::random(32)));
        $this->migrator->add('seo.indexnow_enabled', false);
        $this->migrator->add('seo.llms_txt', null);

        $this->migrator->add('branding.favicon', null);
        $this->migrator->add('branding.favicon_version', null);
        $this->migrator->add('branding.theme_color', '#0B0340');
        $this->migrator->add('branding.default_og', null);
    }
};
