<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsBase;
use App\Settings\SocialSettings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** Social links in the header menu and footer, in this order. */
class ManageSocial extends SettingsBase
{
    use HasPageShield;

    protected static string $settings = SocialSettings::class;

    protected static string $langKey = 'social';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?int $navigationSort = 11;

    public function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.social.'.$k);

        return $schema->components([
            Section::make($t('title'))->description($t('help'))->columnSpanFull()->schema([
                Repeater::make('links')->hiddenLabel()
                    ->schema([
                        Select::make('icon')->label($t('icon'))->options(array_combine(SocialSettings::ICONS, array_map('ucfirst', SocialSettings::ICONS)))->required()->native(false),
                        TextInput::make('name')->label($t('name'))->required()->maxLength(40),
                        TextInput::make('url')->label($t('url'))->url()->required()->columnSpan(['md' => 2])->extraInputAttributes(['dir' => 'ltr']),
                    ])
                    ->columns(['default' => 1, 'md' => 4])
                    ->collapsible()
                    ->itemLabel(fn (array $state) => $state['name'] ?? null)
                    ->reorderableWithDragAndDrop()
                    ->addActionLabel($t('add')),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['links'] = array_values($data['links'] ?? []);

        return $data;
    }
}
