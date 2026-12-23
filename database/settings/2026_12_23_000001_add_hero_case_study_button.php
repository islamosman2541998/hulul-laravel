<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * A third hero button, "Case study", next to the company profile. It opens the case study PDF uploaded under the
 * site details (or the work page until one is uploaded). Every existing slide gets the button with its default text.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('general.case_study')) {
            $this->migrator->add('general.case_study', null);
        }

        // the stored slides come back as objects; they are saved as plain arrays like the dashboard saves them
        $this->migrator->update('hero.slides', fn (array $slides) => array_map(fn ($slide) => json_decode(json_encode($slide), true) + [
            'case_text' => ['ar' => 'دراسة حالة', 'en' => 'Case study'],
            'case_url' => null,
        ], $slides));
    }
};
