<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class MailSettings extends Settings
{
    public string $sender_name;

    public array $contact_recipients;

    public array $start_recipients;

    public array $jobs_recipients;

    public bool $auto_reply_enabled;

    public array $auto_reply_subject;

    public array $auto_reply_body;

    public int $ip_retention_days;

    public static function group(): string
    {
        return 'mail';
    }
}
