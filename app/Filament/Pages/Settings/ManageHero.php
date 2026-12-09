<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Lang;
use App\Filament\Support\SettingsBase;
use App\Settings\HeroSettings;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** The top of the home page: texts, buttons, background videos and poster. */
class ManageHero extends SettingsBase
{
    protected static string $settings = HeroSettings::class;

    protected static string $langKey = 'hero';

    protected static ?string $group = 'content';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 3;

    protected static array $media = ['video_desktop' => 1, 'video_mobile' => 1, 'poster' => 1];

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.hero.'.$k);
        $video = ['video/mp4', 'video/webm'];

        return $schema->components([
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    TextInput::make("eyebrow.{$l}")->label($t('eyebrow')),
                    TextInput::make("line1.{$l}")->label($t('line1'))->required(),
                    TextInput::make("line2.{$l}")->label($t('line2')),
                    TextInput::make("sub.{$l}")->label($t('sub')),
                    Textarea::make("body.{$l}")->label($t('body'))->rows(3),
                    TextInput::make("primary_text.{$l}")->label($t('primary_text')),
                    TextInput::make("secondary_text.{$l}")->label($t('secondary_text')),
                ], ['line1']),
                TextInput::make('primary_url')->label($t('primary_url'))->helperText($t('primary_url_help'))->required(),
            ]),
            Section::make(__('admin.common.media'))->columns(3)->schema([
                static::mediaField('video_desktop', $t('video_desktop'), $video, 'settings/hero'),
                static::mediaField('video_mobile', $t('video_mobile'), $video, 'settings/hero'),
                static::mediaField('poster', $t('poster'), ['image/jpeg', 'image/png', 'image/webp'], 'settings/hero'),
            ]),
        ]);
    }
}
