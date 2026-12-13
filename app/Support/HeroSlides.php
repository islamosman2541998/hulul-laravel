<?php

namespace App\Support;

use App\Settings\HeroSettings;

/** The home slider's slides, ready for the current language. */
class HeroSlides
{
    /** @return list<array<string, mixed>> */
    public static function all(string $profileUrl): array
    {
        $slides = [];
        foreach (app(HeroSettings::class)->slides as $slide) {
            $tr = fn (string $key) => trim(Front::tr($slide[$key] ?? ''));
            $isVideo = ($slide['media_type'] ?? 'image') === 'video';
            $video = $isVideo ? Front::fileUrl($slide['video'] ?? null) : null;

            $slides[] = [
                'video' => $video,
                'video_mobile' => $video ? (Front::fileUrl($slide['video_mobile'] ?? null) ?: $video) : null,
                'image' => $isVideo ? Front::fileUrl($slide['poster'] ?? null) : Front::fileUrl($slide['image'] ?? null),
                'grayscale' => (bool) ($slide['grayscale'] ?? true),
                'eyebrow' => $tr('eyebrow'),
                'line1' => $tr('line1'),
                'line2' => $tr('line2'),
                'text' => trim($tr('sub').' '.$tr('body')),
                'primary_text' => $tr('primary_text'),
                'primary_url' => self::url($slide['primary_url'] ?? null),
                'secondary_text' => $tr('secondary_text'),
                'secondary_url' => self::url($slide['secondary_url'] ?? null) ?? $profileUrl,
                // the company profile opens in a new tab like before; other links stay in the page
                'secondary_external' => blank($slide['secondary_url'] ?? null) || preg_match('#^https?://#', (string) $slide['secondary_url']),
            ];
        }

        return $slides;
    }

    private static function url(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return preg_match('#^(https?:|mailto:|tel:|\#)#', $value) ? $value : Front::url(ltrim($value, '/'));
    }
}
