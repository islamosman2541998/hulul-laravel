<?php

namespace App\Filament\RichBlocks;

use App\Models\Project;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/** A YouTube or Vimeo video; the player loads only when the visitor presses play. */
class VideoBlock extends PostBlock
{
    public static function getId(): string
    {
        return 'video';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedPlayCircle;
    }

    protected static function fields(): array
    {
        return [
            TextInput::make('url')->label(self::t('video_url'))->helperText(self::t('video_help'))->required()->url()
                ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                    if (! Project::embed((string) $value)) {
                        $fail(self::t('video_invalid'));
                    }
                }),
            TextInput::make('caption')->label(self::t('caption'))->maxLength(300),
        ];
    }
}
