<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** The Hulul characters on the site. */
class MascotSettings extends Settings
{
    public bool $walker;

    public bool $whatsapp;

    public bool $back_to_top;

    public static function group(): string
    {
        return 'mascots';
    }
}
