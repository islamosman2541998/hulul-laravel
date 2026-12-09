<?php

namespace App\Filament\Resources\Faqs;

use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\FaqHistory;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Faq;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class FaqResource extends ContentResource
{
    protected static ?string $model = Faq::class;

    protected static string $langKey = 'faqs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'question';

    public static function form(Schema $schema): Schema
    {
        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('question', $l, __('admin.faqs.question'), slug: false, max: 250),
                    Textarea::make("answer.{$l}")->label(__('admin.faqs.answer'))->rows(5)->required($l === 'ar'),
                ], ['question', 'answer']),
            ]),
        ], [
            ContentForm::publishing(featured: false, extra: [
                Toggle::make('show_on_home')->label(__('admin.faqs.show_on_home'))->default(true),
            ]),
            Section::make(__('admin.common.basics'))->schema([
                Select::make('service_id')->label(__('admin.faqs.service'))->relationship('service', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)->preload()->native(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ContentTable::configure($table->modifyQueryUsing(fn ($query) => $query->with('service')), [
            TextColumn::make('question')->label(__('admin.faqs.question'))->searchable(['question', 'answer'])->wrap()->weight('medium'),
            TextColumn::make('service.name')->label(__('admin.faqs.service'))->state(fn (Faq $r) => $r->service?->name)->badge()->color('gray')->toggleable(),
            ContentTable::toggle('show_on_home', __('admin.faqs.show_on_home')),
        ], static::tableOptions([
            'featured' => false,
            'filters' => [
                TernaryFilter::make('show_on_home')->label(__('admin.faqs.show_on_home')),
                SelectFilter::make('service_id')->label(__('admin.faqs.service'))->relationship('service', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->name),
            ],
        ]));
    }

    public static function exportColumns(): array
    {
        return ['question' => __('admin.faqs.question'), 'answer' => __('admin.faqs.answer'), 'service' => __('admin.faqs.service'),
            'show_on_home' => __('admin.faqs.show_on_home'), 'is_active' => __('admin.common.is_active'), 'translation' => __('admin.common.translation')];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqs::route('/'),
            'create' => CreateFaq::route('/create'),
            'edit' => EditFaq::route('/{record}/edit'),
            'history' => FaqHistory::route('/{record}/history'),
        ];
    }
}
