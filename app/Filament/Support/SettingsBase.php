<?php

namespace App\Filament\Support;

use App\Support\Uploads;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * Base of the site settings pages. Labels come from lang/{ar,en}/admin.php under $langKey.
 * A media setting can hold an uploaded file (path on the public disk) or an outside link (full URL).
 */
abstract class SettingsBase extends SettingsPage
{
    protected static string $langKey;

    protected static ?string $group = 'settings';

    /** media settings: [setting => accepted types] */
    protected static array $media = [];

    /** Sections stack at full width (Filament's two columns left half of a one-section page empty). */
    public function defaultForm(Schema $schema): Schema
    {
        return parent::defaultForm($schema)->columns(1);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::$group ? __('admin.nav.'.static::$group) : null;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.'.static::$langKey.'.nav');
    }

    public function getTitle(): string
    {
        return __('admin.'.static::$langKey.'.title');
    }

    /** Upload field + "or a link" field for one media setting. */
    protected static function mediaField(string $name, string $label, array $types, string $directory): Group
    {
        return Group::make([
            FileUpload::make($name)->label($label)->disk('public')->directory($directory)
                ->acceptedFileTypes($types)->maxSize(Uploads::kb(51200))->live(),
            TextInput::make($name.'__url')->label(__('admin.common.or_link'))->url()
                ->hidden(fn (Get $get) => filled($get($name))),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        foreach (array_keys(static::$media) as $name) {
            if (is_string($data[$name] ?? null) && str_starts_with($data[$name], 'http')) {
                $data[$name.'__url'] = $data[$name];
                $data[$name] = null;
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        foreach (array_keys(static::$media) as $name) {
            $data[$name] = ($data[$name] ?? null) ?: (($data[$name.'__url'] ?? null) ?: null);
            unset($data[$name.'__url']);
        }

        return $data;
    }
}
