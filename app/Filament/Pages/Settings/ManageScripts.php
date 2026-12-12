<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\SettingsBase;
use App\Settings\ScriptsSettings;
use BackedEnum;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageScripts extends SettingsBase
{
    protected static string $settings = ScriptsSettings::class;

    protected static string $langKey = 'scripts';

    protected static ?string $group = 'marketing';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracket;

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(array_map(fn (string $position) => Section::make(__('admin.scripts.'.$position))
            ->schema([
                Toggle::make("slots.{$position}.enabled")->label(__('admin.scripts.enabled')),
                CodeEditor::make("slots.{$position}.code")->label(__('admin.scripts.code'))
                    ->language(Language::Html)->columnSpanFull(),
            ]), ['head_start', 'head_end', 'body_start', 'body_end']));
    }

    protected function afterSave(): void
    {
        activity('settings')
            ->causedBy(auth()->user())
            ->event('updated')
            ->withProperties(['section' => 'marketing_scripts'])
            ->log('Marketing scripts updated');
    }
}
