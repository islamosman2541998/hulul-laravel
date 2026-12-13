<?php

namespace App\Filament\RichBlocks;

use App\Support\Uploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/** A small gallery: 2 to 12 images, each with alt text. */
class GalleryBlock extends PostBlock
{
    public static function getId(): string
    {
        return 'gallery';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedSquares2x2;
    }

    public static function getPreviewLabel(array $config): string
    {
        return static::getLabel().' ('.count($config['images'] ?? []).')';
    }

    protected static function fields(): array
    {
        return [
            Repeater::make('images')->label(self::t('images'))->minItems(2)->maxItems(12)->grid(2)->defaultItems(2)
                ->reorderableWithDragAndDrop()->addActionLabel(self::t('add_image'))
                ->schema([
                    FileUpload::make('image')->hiddenLabel()->image()->required()
                        ->disk('public')->directory('posts/blocks')->visibility('public')->maxSize(Uploads::kb(10240)),
                    TextInput::make('alt')->label(self::t('alt'))->required()->maxLength(200),
                ]),
            TextInput::make('caption')->label(self::t('caption'))->maxLength(300),
        ];
    }
}
