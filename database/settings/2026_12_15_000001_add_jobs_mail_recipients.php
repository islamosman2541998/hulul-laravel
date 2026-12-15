<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Job applications go to their own addresses; they start as the contact form's addresses and can be changed from the dashboard. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        // read straight from the table: the settings class already expects the new value
        $payload = DB::table('settings')->where('group', 'mail')->where('name', 'contact_recipients')->value('payload');
        $contact = array_values(array_filter((array) json_decode((string) $payload, true), 'is_string'));

        $this->migrator->add('mail.jobs_recipients', $contact ?: ['info@hululeg.com']);
    }
};
