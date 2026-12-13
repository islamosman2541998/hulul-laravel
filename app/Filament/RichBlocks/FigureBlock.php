<?php

namespace App\Filament\RichBlocks;

use App\Support\Uploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/** An image with alt text and a caption. */
class FigureBlock extends PostBlock
{
    public static function getId(): string
    {
        return 'figure';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
    }

    protected static function fields(): array
    {
        return [
            FileUpload::make('image')->label(self::t('image'))->image()->imageEditor()->required()
                ->disk('public')->directory('posts/blocks')->visibility('public')->maxSize(Uploads::kb(10240)),
            TextInput::make('alt')->label(self::t('alt'))->helperText(self::t('alt_help'))->required()->maxLength(200),
            TextInput::make('caption')->label(self::t('caption'))->maxLength(300),
        ];
    }
}
