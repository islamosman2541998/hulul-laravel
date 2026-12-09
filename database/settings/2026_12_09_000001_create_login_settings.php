<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('login.bg_type', 'gradient');
        $this->migrator->add('login.bg_image', null);
        $this->migrator->add('login.bg_video', null);
        $this->migrator->add('login.bg_color', '#0B0340');
        $this->migrator->add('login.gradient_from', '#0B0340');
        $this->migrator->add('login.gradient_to', '#1F1A6E');
        $this->migrator->add('login.gradient_angle', 135);
        $this->migrator->add('login.overlay_color', '#0B0340');
        $this->migrator->add('login.overlay_opacity', 35);
        $this->migrator->add('login.bg_blur', 0);
        $this->migrator->add('login.card_position', 'center');
        $this->migrator->add('login.card_width', 440);
        $this->migrator->add('login.card_color', '#FFFFFF');
        $this->migrator->add('login.card_color_dark', '#140D47');
        $this->migrator->add('login.card_opacity', 92);
        $this->migrator->add('login.card_blur', 14);
        $this->migrator->add('login.card_radius', 24);
        $this->migrator->add('login.card_shadow', true);
        $this->migrator->add('login.logo', null);
        $this->migrator->add('login.title', ['ar' => 'أهلًا بيك في حلول', 'en' => 'Welcome to Hulul']);
        $this->migrator->add('login.subtitle', ['ar' => 'سجّل دخولك عشان تدير محتوى الموقع', 'en' => 'Sign in to manage the website content']);
        $this->migrator->add('login.welcome', ['ar' => '', 'en' => '']);
    }
};
