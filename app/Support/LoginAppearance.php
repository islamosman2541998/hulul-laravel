<?php

namespace App\Support;

use App\Settings\LoginSettings;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Turns the login settings into CSS variables + media URLs.
 * Used by the real login page and by the live preview in the settings page.
 */
class LoginAppearance
{
    public static function fromSettings(LoginSettings $settings): array
    {
        return static::make($settings->toArray());
    }

    /**
     * @param  array<string, mixed>  $s  raw settings / form state
     * @return array{vars: string, image: ?string, video: ?string, logo: ?string, type: string}
     */
    public static function make(array $s): array
    {
        $type = $s['bg_type'] ?? 'gradient';
        $image = static::url($s['bg_image'] ?? null);
        $video = static::url($s['bg_video'] ?? null);

        $bg = match ($type) {
            'color' => $s['bg_color'] ?? '#0B0340',
            'image' => $image ? "url('{$image}')" : ($s['bg_color'] ?? '#0B0340'),
            'video' => $s['bg_color'] ?? '#0B0340',
            default => sprintf('linear-gradient(%ddeg, %s, %s)', (int) ($s['gradient_angle'] ?? 135), $s['gradient_from'] ?? '#0B0340', $s['gradient_to'] ?? '#1F1A6E'),
        };

        $justify = match ($s['card_position'] ?? 'center') {
            'start' => 'flex-start',
            'end' => 'flex-end',
            default => 'center',
        };

        $cardOpacity = (int) ($s['card_opacity'] ?? 92);

        $vars = [
            '--hl-bg' => $bg,
            '--hl-bg-fallback' => $s['bg_color'] ?? '#0B0340',
            '--hl-bg-blur' => ((int) ($s['bg_blur'] ?? 0)).'px',
            '--hl-overlay' => static::rgba($s['overlay_color'] ?? '#0B0340', (int) ($s['overlay_opacity'] ?? 35)),
            '--hl-justify' => $justify,
            '--hl-card-width' => ((int) ($s['card_width'] ?? 440)).'px',
            '--hl-card' => static::rgba($s['card_color'] ?? '#FFFFFF', $cardOpacity),
            '--hl-card-dark' => static::rgba($s['card_color_dark'] ?? '#140D47', $cardOpacity),
            '--hl-card-blur' => ((int) ($s['card_blur'] ?? 0)).'px',
            '--hl-card-radius' => ((int) ($s['card_radius'] ?? 24)).'px',
            '--hl-card-shadow' => ($s['card_shadow'] ?? true) ? '0 30px 80px -20px rgba(4, 1, 30, .55)' : 'none',
        ];

        return [
            'vars' => collect($vars)->map(fn ($v, $k) => "{$k}: {$v};")->implode(' '),
            'image' => $type === 'image' ? $image : null,
            'video' => $type === 'video' ? $video : null,
            'logo' => static::url($s['logo'] ?? null),
            'type' => $type,
        ];
    }

    /** Stored path, temporary upload (live preview) or array of either -> public URL. */
    public static function url(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value) ?: null;
        }

        if ($value instanceof TemporaryUploadedFile) {
            try {
                return $value->temporaryUrl();
            } catch (\Throwable) {
                return null;
            }
        }

        return filled($value) && is_string($value) ? Storage::disk('public')->url($value) : null;
    }

    public static function rgba(string $hex, int $opacity): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return "rgba(11, 3, 64, ".($opacity / 100).')';
        }
        [$r, $g, $b] = sscanf($hex, '%02x%02x%02x');

        return sprintf('rgba(%d, %d, %d, %s)', $r, $g, $b, max(0, min(100, $opacity)) / 100);
    }
}
