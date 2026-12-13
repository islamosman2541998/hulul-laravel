<?php

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The home hero becomes a slider. The current hero (texts, buttons, video, poster) becomes the first slide,
 * so the page looks the same until more slides are added.
 */
return new class extends SettingsMigration
{
    private const OLD = ['eyebrow', 'line1', 'line2', 'sub', 'body', 'primary_text', 'primary_url', 'secondary_text', 'video_desktop', 'video_mobile', 'poster'];

    public function up(): void
    {
        $old = DB::table('settings')->where('group', 'hero')->pluck('payload', 'name')
            ->map(fn ($payload) => json_decode((string) $payload, true));
        $text = fn (string $key) => is_array($old[$key] ?? null) ? $old[$key] : ['ar' => '', 'en' => ''];

        $slide = [
            'media_type' => 'video',
            'image' => null,
            'video' => $old['video_desktop'] ?? null,
            'video_mobile' => $old['video_mobile'] ?? null,
            'poster' => $old['poster'] ?? null,
            'grayscale' => true,
            'eyebrow' => $text('eyebrow'),
            'line1' => $text('line1'),
            'line2' => $text('line2'),
            'sub' => $text('sub'),
            'body' => $text('body'),
            'primary_text' => $text('primary_text'),
            'primary_url' => $old['primary_url'] ?? 'start-project',
            'secondary_text' => $text('secondary_text'),
            'secondary_url' => null,
        ];

        $this->migrator->add('hero.slides', [$slide]);
        $this->migrator->add('hero.interval', 7);

        foreach (self::OLD as $name) {
            if ($old->has($name)) {
                $this->migrator->delete('hero.'.$name);
            }
        }
    }
};
