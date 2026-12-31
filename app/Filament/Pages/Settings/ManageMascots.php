<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsBase;
use App\Settings\MascotSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** The animated characters of the site: on or off. */
class ManageMascots extends SettingsBase
{
    use HasPageShield;

    protected static string $settings = MascotSettings::class;

    protected static string $langKey = 'mascots';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFaceSmile;

    protected static ?int $navigationSort = 12;

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.mascots.'.$k);

        return $schema->components([
            Section::make($t('title'))->schema([
                Toggle::make('walker')->label($t('walker'))->helperText($t('walker_help')),
                Toggle::make('whatsapp')->label($t('whatsapp'))->helperText($t('whatsapp_help')),
                Toggle::make('back_to_top')->label($t('back_to_top'))->helperText($t('back_to_top_help')),
            ]),
        ]);
    }
}
