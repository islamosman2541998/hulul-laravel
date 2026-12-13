<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** The home page's search title and description, editable from the SEO settings (they were fixed in the language files). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $both = fn (string $key) => ['ar' => trans($key, [], 'ar'), 'en' => trans($key, [], 'en')];

        $this->migrator->add('seo.home_title', $both('front.T.pages.home.title'));
        $this->migrator->add('seo.home_description', $both('front.T.pages.home.desc'));
    }
};
