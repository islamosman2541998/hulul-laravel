<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('mail.sender_name', 'Hulul');
        $this->migrator->add('mail.contact_recipients', ['info@hululeg.com', 'info@hololnet.com']);
        $this->migrator->add('mail.start_recipients', ['info@hululeg.com', 'info@hololnet.com']);
        $this->migrator->add('mail.auto_reply_enabled', false);
        $this->migrator->add('mail.auto_reply_subject', [
            'ar' => 'شكرًا لتواصلك مع حلول',
            'en' => 'Thank you for contacting Hulul',
        ]);
        $this->migrator->add('mail.auto_reply_body', [
            'ar' => 'استلمنا رسالتك وسيتواصل معك فريق حلول قريبًا.',
            'en' => 'We received your message and the Hulul team will contact you soon.',
        ]);
        $this->migrator->add('mail.ip_retention_days', 30);
    }
};
