<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Partner logos section title: «شركاء النجاح.» / "Partners in success." (still editable in the dashboard). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('home.headings', function ($headings): array {
            $headings = json_decode(json_encode($headings), true) ?: [];
            $headings['clients']['title'] = ['ar' => 'شركاء النجاح.', 'en' => 'Partners in success.'];

            return $headings;
        });
    }
};
