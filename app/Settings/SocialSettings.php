<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Social links: [['name' => 'Instagram', 'url' => ..., 'icon' => 'instagram'], ...]. Also used for schema sameAs. */
class SocialSettings extends Settings
{
    public array $links;

    public const ICONS = ['facebook', 'instagram', 'linkedin', 'youtube', 'x', 'whatsapp'];

    public static function group(): string
    {
        return 'social';
    }
}
