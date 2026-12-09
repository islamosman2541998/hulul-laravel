<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Admin login page look (spec 7.2): full-screen background + the card in the middle.
 * Text fields are ['ar' => ..., 'en' => ...].
 */
class LoginSettings extends Settings
{
    /** image | video | gradient | color */
    public string $bg_type;

    public ?string $bg_image;

    public ?string $bg_video;

    public string $bg_color;

    public string $gradient_from;

    public string $gradient_to;

    public int $gradient_angle;

    public string $overlay_color;

    /** 0 - 100 */
    public int $overlay_opacity;

    /** px */
    public int $bg_blur;

    /** center | start | end */
    public string $card_position;

    /** px */
    public int $card_width;

    public string $card_color;

    /** card color in dark mode */
    public string $card_color_dark;

    /** 0 - 100 */
    public int $card_opacity;

    /** px, glass effect */
    public int $card_blur;

    /** px */
    public int $card_radius;

    public bool $card_shadow;

    public ?string $logo;

    public array $title;

    public array $subtitle;

    public array $welcome;

    public static function group(): string
    {
        return 'login';
    }

    public function text(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $value = $this->{$field}[$locale] ?? null;

        return filled($value) ? $value : ($this->{$field}[$locale === 'ar' ? 'en' : 'ar'] ?? null);
    }
}
