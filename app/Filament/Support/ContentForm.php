<?php

namespace App\Filament\Support;

use App\Enums\ContentStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/** Shared form pieces: main column + side column, publishing box, SEO box, slug. */
class ContentForm
{
    public static function layout(Schema $schema, array $main, array $aside): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Group::make($main)->columnSpan(['lg' => 2]),
                Group::make($aside)->columnSpan(['lg' => 1]),
            ])->columnSpanFull(),
        ]);
    }

    public static function publishing(bool $status = true, bool $featured = true, array $extra = []): Section
    {
        return Section::make(__('admin.common.publishing'))->schema(array_values(array_filter([
            $status ? ToggleButtons::make('status')->label(__('admin.common.status'))
                ->options(ContentStatus::class)->default(ContentStatus::Published->value)->inline()->required()->live() : null,
            $status ? DateTimePicker::make('published_at')->label(__('admin.common.published_at'))
                ->helperText(__('admin.common.published_at_help'))->seconds(false)->native(false)
                ->required(fn (Get $get) => self::isScheduled($get))
                // a scheduled item needs a time in the future, otherwise it would just be published
                ->rule(fn (Get $get, $record) => self::isScheduled($get) && ! ($record?->status === ContentStatus::Scheduled && $record?->published_at?->isPast()) ? 'after:now' : null)
                ->validationMessages(['after' => __('admin.common.scheduled_future')])
                ->default(now()) : null,
            Toggle::make('is_active')->label(__('admin.common.is_active'))->default(true),
            $featured ? Toggle::make('is_featured')->label(__('admin.common.is_featured')) : null,
            ...$extra,
        ])));
    }

    private static function isScheduled(Get $get): bool
    {
        $status = $get('status');

        return ($status instanceof ContentStatus ? $status->value : $status) === ContentStatus::Scheduled->value;
    }

    public static function seo(): Section
    {
        return Section::make(__('admin.common.seo'))
            ->description(__('admin.common.seo_help'))
            ->collapsed()
            ->schema([
                Lang::tabs(fn (string $l) => [
                    TextInput::make("seo_title.{$l}")->label(__('admin.common.seo_title'))->maxLength(70)
                        ->hint(fn (?string $state) => mb_strlen((string) $state).' / 60'),
                    Textarea::make("seo_description.{$l}")->label(__('admin.common.seo_description'))->rows(3)->maxLength(200)
                        ->hint(fn (?string $state) => mb_strlen((string) $state).' / 160'),
                ], key: 'seo-tabs'),
            ]);
    }

    /** English slug, the same for both languages; filled from the English title while empty. */
    public static function slug(string $table): TextInput
    {
        return TextInput::make('slug')
            ->label(__('admin.common.slug'))
            ->helperText(__('admin.common.slug_help'))
            ->required()
            ->maxLength(120)
            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
            ->unique($table, 'slug', ignoreRecord: true)
            ->dehydrateStateUsing(fn (?string $state) => Str::slug((string) $state));
    }

    /** The main text field of a language: required in Arabic; the English one fills the slug while it is empty. */
    public static function title(string $field, string $locale, string $label, bool $slug = true, int $max = 160): TextInput
    {
        $input = TextInput::make("{$field}.{$locale}")->label($label)->required($locale === 'ar')->maxLength($max);

        return $slug && $locale === 'en' ? self::fillsSlug($input) : $input;
    }

    /** Use on the English title field: fills the slug while it is still empty. */
    public static function fillsSlug(TextInput $field): TextInput
    {
        return $field->live(onBlur: true)->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
            if (blank($get('slug')) && filled($state)) {
                $set('slug', Str::slug($state));
            }
        });
    }
}
