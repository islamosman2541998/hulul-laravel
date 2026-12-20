<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Home order: ... work, then the call to action ("Let's turn your goal into a plan"), testimonials, FAQ. Show/hide is kept. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('home.sections', function ($sections) {
            $sections = json_decode(json_encode($sections), true);
            $tail = ['cta', 'testi', 'faq'];
            $head = array_values(array_filter($sections, fn ($s) => ! in_array($s['key'], $tail, true)));
            $byKey = array_column($sections, null, 'key');
            foreach ($tail as $key) {
                $head[] = $byKey[$key] ?? ['key' => $key, 'visible' => true];
            }

            return $head;
        });
    }
};
