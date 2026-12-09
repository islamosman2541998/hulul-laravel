<?php

namespace App\Filament\RichBlocks;

use App\Models\Service;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

/** A box that points to one of Hulul's services. */
class ServiceBlock extends PostBlock
{
    public static function getId(): string
    {
        return 'service';
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedBriefcase;
    }

    public static function getPreviewLabel(array $config): string
    {
        $s = Service::find($config['service_id'] ?? null);

        return static::getLabel().($s ? ': '.$s->name : '');
    }

    protected static function fields(): array
    {
        return [
            Select::make('service_id')->label(self::t('service'))->required()->native(false)
                ->options(fn () => Service::query()->orderBy('sort_order')->get()->mapWithKeys(fn (Service $s) => [$s->id => $s->name])->all()),
            Textarea::make('text')->label(self::t('service_text'))->helperText(self::t('service_text_help'))->rows(2)->maxLength(300),
        ];
    }
}
