<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $slots = [];
        foreach (['head_start', 'head_end', 'body_start', 'body_end'] as $position) {
            $slots[$position] = ['enabled' => false, 'code' => ''];
        }
        $this->migrator->add('scripts.slots', $slots);
    }
};
