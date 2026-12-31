<?php

namespace App\Filament\Support;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Settings\SeoSettings;
use App\Support\Front;
use App\Support\Seo;
use App\Support\Uploads;
use Filament\Actions\Action;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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

    /**
     * SEO box (spec 6.2, 7.11): search title and description, share title, description and image,
     * canonical, noindex, a Google result preview and a WhatsApp card preview per language,
     * and a button that opens the Facebook Sharing Debugger for the saved page.
     *
     * @param  string  $titleField  the item's main title field (used when the SEO title is empty)
     * @param  string|null  $descField  the item's short text (used when the SEO description is empty)
     */
    public static function seo(string $titleField = 'title', ?string $descField = null, bool $marketingScripts = true): Section
    {
        $t = fn (string $k) => __('admin.seo_box.'.$k);

        return Section::make(__('admin.common.seo'))
            ->description(__('admin.common.seo_help'))
            ->collapsed()
            ->headerActions([
                Action::make('facebookDebugger')->label($t('fb_debugger'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')->size('sm')
                    ->url(fn ($record) => $record ? 'https://developers.facebook.com/tools/debug/?q='.urlencode((string) self::publicUrl($record, $record->slug ?? null, 'ar')) : null)
                    ->openUrlInNewTab()
                    ->visible(fn ($record) => $record?->exists && self::publicUrl($record, $record->slug ?? null, 'ar')),
            ])
            ->schema([
                Lang::tabs(fn (string $l) => [
                    TextInput::make("seo_title.{$l}")->label(__('admin.common.seo_title'))->maxLength(70)->live(debounce: 600)
                        ->hint(fn (?string $state) => mb_strlen((string) $state).' / 60'),
                    Textarea::make("seo_description.{$l}")->label(__('admin.common.seo_description'))->rows(3)->maxLength(200)->live(debounce: 600)
                        ->hint(fn (?string $state) => mb_strlen((string) $state).' / 160'),
                    TextInput::make("og_title.{$l}")->label($t('og_title'))->helperText($t('og_title_help'))->maxLength(95)->live(debounce: 600),
                    Textarea::make("og_description.{$l}")->label($t('og_description'))->rows(2)->maxLength(200)->live(debounce: 600),
                    View::make('filament.seo-preview')->viewData(fn (Get $get, $record) => self::preview($get, $record, $l, $titleField, $descField)),
                ], key: 'seo-tabs'),
                SpatieMediaLibraryFileUpload::make('og')->label($t('og_image'))->helperText($t('og_image_help'))
                    ->collection('og')->image()->imageEditor()->imageEditorAspectRatioOptions(['1.91:1'])->maxSize(Uploads::kb(10240)),
                Grid::make(['default' => 1, 'md' => 2])->schema([
                    TextInput::make('seo_canonical')->label($t('canonical'))->helperText($t('canonical_help'))->url()->maxLength(255),
                    Toggle::make('noindex')->label($t('noindex'))->helperText($t('noindex_help'))->inline(false)->live(),
                ]),
                ...($marketingScripts ? [Section::make(__('admin.scripts.title'))->description(__('admin.scripts.page_help'))
                    ->schema([
                        CodeEditor::make('marketing_head_script')->label(__('admin.scripts.page_head'))->language(Language::Html),
                        CodeEditor::make('marketing_body_script')->label(__('admin.scripts.page_body'))->language(Language::Html),
                    ])
                    ->visible(fn () => auth()->user()?->can('View:ManageScripts') ?? false)
                    ->dehydratedWhenHidden(false)] : []),
            ]);
    }

    /** Public link of an item in a language (null when it has none or no slug yet). */
    public static function publicUrl($record, ?string $slug, string $locale): ?string
    {
        if ($record instanceof Page) {
            $path = $record->key === 'start' ? 'start-project' : $record->key;
        } else {
            $prefix = $record && method_exists($record, 'publicPrefix') ? $record::publicPrefix() : null;
            if (! $prefix || blank($slug)) {
                return null;
            }
            $path = $prefix.$slug;
        }

        return Front::url($path, $locale);
    }

    /** What Google and WhatsApp would show, from the form as it is now. */
    private static function preview(Get $get, $record, string $l, string $titleField, ?string $descField): array
    {
        $seo = app(SeoSettings::class);
        $site = Front::tr($seo->site_name, $l);
        $name = (string) $get("{$titleField}.{$l}");
        $title = filled($get("seo_title.{$l}")) ? (string) $get("seo_title.{$l}")
            : ($name !== '' ? strtr($seo->title_template, ['%title%' => $name, '%sep%' => $seo->separator, '%site%' => $site]) : '');
        $desc = filled($get("seo_description.{$l}")) ? (string) $get("seo_description.{$l}")
            : (($descField && filled($get("{$descField}.{$l}"))) ? (string) $get("{$descField}.{$l}") : Front::tr($seo->default_description, $l));

        return [
            'l' => $l,
            'title' => $title,
            'desc' => Seo::clip($desc),
            'ogTitle' => filled($get("og_title.{$l}")) ? (string) $get("og_title.{$l}") : $title,
            'ogDesc' => Seo::clip(filled($get("og_description.{$l}")) ? (string) $get("og_description.{$l}") : $desc, 200),
            'url' => self::publicUrl($record, $get('slug'), $l) ?? Front::url('', $l),
            'host' => parse_url(url('/'), PHP_URL_HOST),
            'image' => $record?->exists ? Seo::image($record, $title)['url'] : Seo::defaultImage()['url'],
            'noindex' => (bool) $get('noindex'),
        ];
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

    /** The main text field of a language, required in Arabic. With $slug it also fills the slug (see fillsSlug). */
    public static function title(string $field, string $locale, string $label, bool $slug = true, int $max = 160): TextInput
    {
        $input = TextInput::make("{$field}.{$locale}")->label($label)->required($locale === 'ar')->maxLength($max);

        return $slug ? self::fillsSlug($input, $field) : $input;
    }

    /**
     * The slug follows the name while typing: from the English name, or the Arabic one transliterated while there is
     * no English name. On create it keeps following until the slug is edited by hand. On edit it is only filled when
     * empty, so a live link never changes by itself.
     */
    public static function fillsSlug(TextInput $input, string $field): TextInput
    {
        $isArabic = str_ends_with($input->getName(), '.ar');

        return $input->live(debounce: 600)->afterStateUpdated(function (Get $get, Set $set, ?string $old, string $operation) use ($field, $isArabic) {
            $slug = (string) $get('slug');
            $en = trim((string) $get("{$field}.en"));
            $ar = trim((string) $get("{$field}.ar"));

            // what the slug was when it was still automatic, before this change
            $auto = array_filter([
                Str::slug($isArabic ? (string) $old : $ar, '-', 'ar'),
                Str::slug($isArabic ? $en : (string) $old),
            ]);
            $isAuto = $slug === '' || in_array($slug, $auto, true);
            if (! $isAuto || ($operation !== 'create' && $slug !== '')) {
                return;
            }

            $set('slug', $en !== '' ? Str::slug($en) : Str::slug($ar, '-', 'ar'));
        });
    }
}
