<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class ScriptsSettings extends Settings
{
    public array $slots;

    public static function group(): string
    {
        return 'scripts';
    }

    public function code(string $position): ?string
    {
        $slot = $this->slots[$position] ?? [];

        return ($slot['enabled'] ?? false) && filled($slot['code'] ?? null) ? $slot['code'] : null;
    }
}
