<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Home page: the client logos move up, right before the services section (the order stays editable in the dashboard). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('home.sections', function (array $sections): array {
            $keys = array_column($sections, 'key');
            $c = array_search('clients', $keys, true);
            if ($c === false || ! in_array('services', $keys, true)) {
                return $sections;
            }
            $clients = $sections[$c];
            array_splice($sections, $c, 1);
            $s = array_search('services', array_column($sections, 'key'), true);
            array_splice($sections, $s, 0, [$clients]);

            return array_values($sections);
        });
    }
};
