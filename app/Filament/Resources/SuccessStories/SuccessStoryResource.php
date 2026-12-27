<?php

namespace App\Filament\Resources\SuccessStories;

use App\Filament\Resources\SuccessStories\Pages\CreateSuccessStory;
use App\Filament\Resources\SuccessStories\Pages\EditSuccessStory;
use App\Filament\Resources\SuccessStories\Pages\ListSuccessStories;
use App\Filament\Resources\SuccessStories\Pages\SuccessStoryHistory;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\SuccessStory;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Client success stories on /success-stories (designer brief 2027, section 07), one page of the client's PDF each. */
class SuccessStoryResource extends ContentResource
{
    protected static ?string $model = SuccessStory::class;

    protected static string $langKey = 'success_stories';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'title';

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return collect(SuccessStory::CATEGORIES)->mapWithKeys(fn (string $c) => [$c => __('admin.success_stories.categories.'.$c)])->all();
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('admin.success_stories.'.$k);

        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('title', $l, $t('title'), max: 200),
                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        TextInput::make("sector.{$l}")->label($t('sector'))->maxLength(120),
                        TextInput::make("period.{$l}")->label($t('period'))->helperText($t('period_help'))->maxLength(80),
                        TextInput::make("badge.{$l}")->label($t('badge'))->maxLength(80),
                    ]),
                    Fieldset::make($t('stat_box'))->columns(['default' => 1, 'md' => 3])->schema([
                        TextInput::make("stat.{$l}")->label($t('stat'))->helperText($t('stat_help'))->maxLength(30),
                        TextInput::make("stat_label.{$l}")->label($t('stat_label'))->maxLength(160)->columnSpan(['md' => 2]),
                    ]),
                    Textarea::make("challenge.{$l}")->label($t('challenge'))->helperText($t('challenge_help'))->rows(3),
                    Textarea::make("solution.{$l}")->label($t('solution'))->rows(3),
                    Textarea::make("result.{$l}")->label($t('result'))->rows(2),
                    Repeater::make("metrics.{$l}")->label($t('metrics'))->helperText($t('metrics_help'))
                        ->schema([
                            TextInput::make('value')->label($t('metric_value'))->required()->maxLength(40),
                            TextInput::make('label')->label($t('metric_label'))->maxLength(160),
                        ])
                        ->columns(['default' => 1, 'md' => 2])->maxItems(4)->defaultItems(0)->reorderableWithDragAndDrop()->collapsible(),
                    Textarea::make("note.{$l}")->label($t('note'))->helperText($t('note_help'))->rows(2),
                ], ['title']),
            ]),
        ], [
            ContentForm::publishing(featured: false),
            Section::make(__('admin.common.basics'))->schema([
                Select::make('category')->label($t('category'))->options(self::categoryOptions())
                    ->default('business')->required()->native(false)->helperText($t('category_help')),
                ContentForm::slug('success_stories')->helperText($t('slug_help')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table, [
            TextColumn::make('title')->label(__('admin.success_stories.title'))->searchable(['title', 'sector'])->wrap()->weight('medium')
                ->description(fn (SuccessStory $r) => collect([$r->sector, $r->period])->filter()->join(' · ')),
            TextColumn::make('category')->label(__('admin.success_stories.category'))->badge()->color('gray')
                ->formatStateUsing(fn (string $state) => self::categoryOptions()[$state] ?? $state)->sortable(),
            TextColumn::make('stat')->label(__('admin.success_stories.stat'))->placeholder('—')->toggleable(),
        ], static::tableOptions([
            'featured' => false,
            'filters' => [
                SelectFilter::make('category')->label(__('admin.success_stories.category'))->options(self::categoryOptions()),
            ],
        ]));
    }

    public static function exportColumns(): array
    {
        $t = fn (string $k) => __('admin.success_stories.'.$k);

        return ['title' => $t('title'), 'category' => $t('category'), 'sector' => $t('sector'), 'period' => $t('period'), 'stat' => $t('stat'),
            'stat_label' => $t('stat_label'), 'challenge' => $t('challenge'), 'solution' => $t('solution'), 'result' => $t('result'),
            'is_active' => __('admin.common.is_active'), 'translation' => __('admin.common.translation')];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuccessStories::route('/'),
            'create' => CreateSuccessStory::route('/create'),
            'edit' => EditSuccessStory::route('/{record}/edit'),
            'history' => SuccessStoryHistory::route('/{record}/history'),
        ];
    }
}
