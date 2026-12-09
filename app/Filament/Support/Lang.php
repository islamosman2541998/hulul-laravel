<?php

namespace App\Filament\Support;

use App\Support\Front;
use Closure;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Arabic / English tabs for translated fields. Fields are named "field.ar" / "field.en".
 * The tab of a language shows a "missing" badge while one of its required fields is empty
 * (a warning only, saving is not blocked: spec 3.1).
 */
class Lang
{
    /**
     * @param  Closure(string $locale): array  $fields  builds the fields of one language
     * @param  list<string>  $required  translated fields that must be filled for the item to show in a language
     */
    public static function tabs(Closure $fields, array $required = [], ?string $key = null): Tabs
    {
        return Tabs::make($key ?? 'lang')
            ->key($key ?? 'lang-tabs')
            ->contained(false)
            ->tabs(array_map(fn (string $locale) => Tab::make(__('admin.lang.'.$locale))
                ->schema($fields($locale))
                ->extraAttributes(['dir' => $locale === 'ar' ? 'rtl' : 'ltr'])
                ->badge(fn (Get $get) => collect($required)->contains(fn ($f) => blank($get("{$f}.{$locale}"))) ? __('admin.lang.missing') : null)
                ->badgeColor('danger'), ['ar', 'en']));
    }

    public static function locales(): array
    {
        return Front::LOCALES;
    }
}
