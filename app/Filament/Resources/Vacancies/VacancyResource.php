<?php

namespace App\Filament\Resources\Vacancies;

use App\Enums\ContentStatus;
use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Filament\Resources\Vacancies\Pages\CreateVacancy;
use App\Filament\Resources\Vacancies\Pages\EditVacancy;
use App\Filament\Resources\Vacancies\Pages\ListVacancies;
use App\Filament\Resources\Vacancies\Pages\VacancyHistory;
use App\Filament\Support\ContentForm;
use App\Filament\Support\ContentResource;
use App\Filament\Support\ContentTable;
use App\Filament\Support\Lang;
use App\Models\Vacancy;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Open positions on /jobs: texts in both languages, details for Google job search, closing date. */
class VacancyResource extends ContentResource
{
    protected static ?string $model = Vacancy::class;

    protected static string $langKey = 'vacancies';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.jobs');
    }

    public static function getModelLabel(): string
    {
        return __('jobs.vacancies.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('jobs.vacancies.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('jobs.vacancies.nav');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Vacancy::query()->where('status', ContentStatus::Draft)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('jobs.vacancies.drafts_badge');
    }

    /** Select options from a lang list: jobs.employment_types, jobs.work_modes, jobs.countries. */
    public static function options(string $list): array
    {
        return (array) __('jobs.'.$list);
    }

    public static function form(Schema $schema): Schema
    {
        $t = fn (string $k) => __('jobs.vacancies.'.$k);

        return ContentForm::layout($schema, [
            Section::make(__('admin.common.texts'))->schema([
                Lang::tabs(fn (string $l) => [
                    ContentForm::title('title', $l, $t('title'), max: 160),
                    Textarea::make("summary.{$l}")->label($t('summary'))->helperText($t('summary_help'))->rows(2)->maxLength(300),
                    Grid::make(['default' => 1, 'md' => 2])->schema([
                        TextInput::make("department.{$l}")->label($t('department'))->maxLength(100),
                        TextInput::make("location.{$l}")->label($t('location'))->maxLength(100),
                    ]),
                    RichEditor::make("description.{$l}")->label($t('description'))
                        ->toolbarButtons([['bold', 'italic', 'link'], ['h3'], ['bulletList', 'orderedList'], ['undo', 'redo']]),
                    Textarea::make("responsibilities.{$l}")->label($t('responsibilities'))->helperText($t('lines_help'))->rows(5),
                    Textarea::make("requirements.{$l}")->label($t('requirements'))->helperText($t('lines_help'))->rows(5),
                    Textarea::make("benefits.{$l}")->label($t('benefits'))->helperText($t('lines_help'))->rows(4),
                    TextInput::make("salary.{$l}")->label($t('salary'))->helperText($t('salary_help'))->maxLength(150),
                ], ['title']),
            ]),
            ContentForm::seo('title', 'summary'),
        ], [
            ContentForm::publishing(extra: [
                DatePicker::make('closes_at')->label($t('closes_at'))->helperText($t('closes_at_help'))->native(false),
            ]),
            Section::make($t('details'))->schema([
                ContentForm::slug('vacancies'),
                Select::make('employment_type')->label($t('employment_type'))->options(self::options('employment_types'))
                    ->default('full_time')->required()->native(false),
                Select::make('work_mode')->label($t('work_mode'))->options(self::options('work_modes'))
                    ->default('onsite')->required()->native(false),
                Select::make('country')->label($t('country'))->options(self::options('countries'))->default('EG')->native(false),
                TextInput::make('experience_years')->label($t('experience_years'))->integer()->minValue(0)->maxValue(40),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $t = fn (string $k) => __('jobs.vacancies.'.$k);

        return ContentTable::configure($table->modifyQueryUsing(fn (Builder $query) => $query->withCount('applications')), [
            TextColumn::make('title')->label($t('title'))->searchable()->sortable()->weight('medium')->limit(60)
                ->description(fn (Vacancy $r) => $r->department ?: $r->slug),
            TextColumn::make('employment_type')->label($t('employment_type'))->badge()->color('gray')
                ->formatStateUsing(fn (string $state) => __('jobs.employment_types.'.$state))->toggleable(),
            TextColumn::make('work_mode')->label($t('work_mode'))->formatStateUsing(fn (string $state) => __('jobs.work_modes.'.$state))->toggleable(),
            TextColumn::make('closes_at')->label($t('closes_at'))->date('Y-m-d')->sortable()->placeholder('—')
                ->color(fn (Vacancy $r) => $r->isOpen() ? null : 'danger')
                ->description(fn (Vacancy $r) => $r->isOpen() ? null : $t('closed')),
            TextColumn::make('applications_count')->label($t('applications'))->badge()->color('info')->sortable()
                ->url(fn (Vacancy $r) => JobApplicationResource::getUrl('index', ['filters' => ['vacancy_id' => ['value' => $r->id]]])),
        ], static::tableOptions([
            'filters' => [
                SelectFilter::make('employment_type')->label($t('employment_type'))->options(self::options('employment_types')),
                TernaryFilter::make('open')->label($t('availability'))
                    ->trueLabel($t('open'))->falseLabel($t('closed'))
                    ->queries(true: fn (Builder $query) => $query->open(), false: fn (Builder $query) => $query->whereDate('closes_at', '<', today())),
            ],
        ]));
    }

    public static function exportColumns(): array
    {
        $t = fn (string $k) => __('jobs.vacancies.'.$k);

        return [
            'title' => $t('title'), 'slug' => __('admin.common.slug'), 'department' => $t('department'), 'location' => $t('location'),
            'country' => $t('country'), 'employment_type' => $t('employment_type'), 'work_mode' => $t('work_mode'),
            'experience_years' => $t('experience_years'), 'closes_at' => $t('closes_at'), 'status' => __('admin.common.status'),
            'is_active' => __('admin.common.is_active'), 'translation' => __('admin.common.translation'),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVacancies::route('/'),
            'create' => CreateVacancy::route('/create'),
            'edit' => EditVacancy::route('/{record}/edit'),
            'history' => VacancyHistory::route('/{record}/history'),
        ];
    }
}
