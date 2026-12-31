<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Lang;
use App\Filament\Support\SettingsBase;
use App\Settings\HeroSettings;
use App\Support\HomeImages;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** The home page slider: slides with an image or a video, texts and buttons, changing by themselves. */
class ManageHero extends SettingsBase
{
    use HasPageShield;

    protected static string $settings = HeroSettings::class;

    protected static string $langKey = 'hero';

    protected static ?string $group = 'content';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 3;

    /** media fields of a slide (path on the public disk, or a full link in "{name}__url") */
    private const SLIDE_MEDIA = ['image', 'video', 'video_mobile'];

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.hero.'.$k);
        $video = ['video/mp4', 'video/webm'];
        $image = ['image/jpeg', 'image/png', 'image/webp'];
        $isVideo = fn (Get $get) => $get('media_type') === 'video';

        return $schema->components([
            Section::make($t('settings'))->schema([
                TextInput::make('interval')->label($t('interval'))->helperText($t('interval_help'))
                    ->numeric()->integer()->minValue(3)->maxValue(30)->suffix($t('seconds'))->required()->maxWidth('xs'),
            ]),
            Section::make($t('slides'))->description($t('slides_help'))->schema([
                Repeater::make('slides')->hiddenLabel()->minItems(1)->required()
                    ->itemLabel(fn (array $state) => trim(($state['line1']['ar'] ?? '').' '.($state['line2']['ar'] ?? '')) ?: null)
                    ->collapsible()->collapsed(fn (?array $state) => count($state ?? []) > 1)
                    ->cloneable()->reorderableWithDragAndDrop()
                    ->addActionLabel($t('add'))
                    ->defaultItems(1)
                    ->schema([
                        Section::make($t('media'))->compact()->schema([
                            Grid::make(['default' => 1, 'md' => 2])->schema([
                                ToggleButtons::make('media_type')->label($t('media_type'))->inline()->required()->live()->default('image')
                                    ->options(['image' => $t('type_image'), 'video' => $t('type_video')])
                                    ->icons(['image' => Heroicon::OutlinedPhoto, 'video' => Heroicon::OutlinedFilm]),
                                Toggle::make('grayscale')->label($t('grayscale'))->helperText($t('grayscale_help'))->default(true)->inline(false),
                            ]),
                            Grid::make(['default' => 1, 'md' => 2])->schema([
                                static::mediaField('image', $t('image'), $image, 'settings/hero')->visible(fn (Get $get) => ! $isVideo($get)),
                                static::mediaField('video', $t('video_desktop'), $video, 'settings/hero')->visible($isVideo),
                                static::mediaField('video_mobile', $t('video_mobile'), $video, 'settings/hero')->visible($isVideo),
                            ]),
                        ]),
                        Lang::tabs(fn (string $l) => [
                            TextInput::make("eyebrow.{$l}")->label($t('eyebrow')),
                            Grid::make(['default' => 1, 'md' => 2])->schema([
                                TextInput::make("line1.{$l}")->label($t('line1'))->required($l === 'ar'),
                                TextInput::make("line2.{$l}")->label($t('line2'))->helperText($t('line2_help')),
                            ]),
                            TextInput::make("sub.{$l}")->label($t('sub')),
                            Textarea::make("body.{$l}")->label($t('body'))->rows(3),
                            Grid::make(['default' => 1, 'md' => 3])->schema([
                                TextInput::make("primary_text.{$l}")->label($t('primary_text')),
                                TextInput::make("secondary_text.{$l}")->label($t('secondary_text')),
                                TextInput::make("case_text.{$l}")->label($t('case_text'))->helperText($t('case_text_help')),
                            ]),
                        ], ['line1']),
                        Grid::make(['default' => 1, 'md' => 3])->schema([
                            TextInput::make('primary_url')->label($t('primary_url'))->helperText($t('primary_url_help')),
                            TextInput::make('secondary_url')->label($t('secondary_url'))->helperText($t('secondary_url_help')),
                            TextInput::make('case_url')->label($t('case_url'))->helperText($t('case_url_help')),
                        ]),
                    ]),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['slides'] = array_map(function (array $slide) {
            foreach (self::SLIDE_MEDIA as $name) {
                if (is_string($slide[$name] ?? null) && str_starts_with($slide[$name], 'http')) {
                    $slide[$name.'__url'] = $slide[$name];
                    $slide[$name] = null;
                }
            }

            return $slide;
        }, $data['slides'] ?? []);

        return $data;
    }

    protected function afterSave(): void
    {
        HomeImages::prepareHero();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['slides'] = array_values(array_map(function (array $slide) {
            $video = ($slide['media_type'] ?? 'image') === 'video';
            foreach (self::SLIDE_MEDIA as $name) {
                $value = ($slide[$name] ?? null) ?: (($slide[$name.'__url'] ?? null) ?: null);
                // keep only the media of the chosen type, so a hidden old file does not show up later
                $slide[$name] = ($name === 'image') === ! $video ? $value : null;
                unset($slide[$name.'__url']);
            }
            unset($slide['poster']); // video slides show no picture before the video

            return $slide;
        }, $data['slides'] ?? []));

        return $data;
    }
}
