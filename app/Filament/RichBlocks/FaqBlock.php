<?php

namespace App\Filament\RichBlocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/** Questions about the article; they also become FAQPage structured data. */
class FaqBlock extends PostBlock
{
    public static function getId(): string
    {
        return 'faq';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedQuestionMarkCircle;
    }

    public static function getPreviewLabel(array $config): string
    {
        return static::getLabel().' ('.count($config['items'] ?? []).')';
    }

    protected static function fields(): array
    {
        return [
            Repeater::make('items')->label(self::t('questions'))->minItems(1)->maxItems(15)->defaultItems(1)
                ->reorderableWithDragAndDrop()->collapsible()->addActionLabel(self::t('add_question'))
                ->itemLabel(fn (array $state) => $state['q'] ?? null)
                ->schema([
                    TextInput::make('q')->label(self::t('question'))->required()->maxLength(250),
                    Textarea::make('a')->label(self::t('answer'))->required()->rows(3)->maxLength(2000),
                ]),
        ];
    }
}
