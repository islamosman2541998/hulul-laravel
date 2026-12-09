<?php

namespace App\Filament\RichBlocks;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;

/** A call-to-action button: free consultation (start-project page) or WhatsApp. */
class CtaBlock extends PostBlock
{
    public static function getId(): string
    {
        return 'cta';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedCursorArrowRays;
    }

    protected static function fields(): array
    {
        return [
            ToggleButtons::make('kind')->label(self::t('cta_kind'))->inline()->required()->default('consult')
                ->options(['consult' => self::t('cta_consult'), 'whatsapp' => self::t('cta_whatsapp')]),
            TextInput::make('heading')->label(self::t('cta_heading'))->helperText(self::t('cta_default_help'))->maxLength(150),
            TextInput::make('button')->label(self::t('cta_button'))->helperText(self::t('cta_default_help'))->maxLength(60),
        ];
    }
}
