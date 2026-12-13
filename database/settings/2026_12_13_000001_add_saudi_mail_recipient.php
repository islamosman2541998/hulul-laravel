<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Both site emails (Egypt + Saudi branch) receive form messages by default. Adds them without removing anything set from the dashboard. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $merge = fn (array $current): array => array_values(array_unique([...$current, 'info@hululeg.com', 'info@hololnet.com']));

        $this->migrator->update('mail.contact_recipients', $merge);
        $this->migrator->update('mail.start_recipients', $merge);
    }
};
