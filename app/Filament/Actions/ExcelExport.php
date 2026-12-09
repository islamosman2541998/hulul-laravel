<?php

namespace App\Filament\Actions;

use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Excel (XLSX) export of the selected rows or of the whole table, with a choice of columns
 * and of the text language (spec 7.3). The file downloads right away (no queue needed).
 *
 * Columns: ['title' => 'Title', 'services' => 'Services', ...]. Values are read from the model:
 * translated fields in the chosen language, relations as names, enums as labels, booleans as yes/no.
 */
class ExcelExport
{
    public static function bulk(array $columns, string $name): BulkAction
    {
        return BulkAction::make('excel')
            ->label(__('admin.export.action'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->schema(self::schema($columns))
            ->action(fn (EloquentCollection $records, array $data) => self::download($records, $columns, $data, $name))
            ->deselectRecordsAfterCompletion();
    }

    /** @param  callable(): Builder  $query */
    public static function all(array $columns, string $name, callable $query): Action
    {
        return Action::make('excelAll')
            ->label(__('admin.export.action'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->schema(self::schema($columns))
            ->action(fn (array $data) => self::download($query()->get(), $columns, $data, $name));
    }

    private static function schema(array $columns): array
    {
        return [
            CheckboxList::make('columns')->label(__('admin.export.columns'))
                ->options($columns)->default(array_keys($columns))->columns(2)->bulkToggleable()->required(),
            ToggleButtons::make('locale')->label(__('admin.export.language'))
                ->options(['ar' => __('admin.lang.ar'), 'en' => __('admin.lang.en')])
                ->default(app()->getLocale() === 'en' ? 'en' : 'ar')->inline()->required(),
        ];
    }

    private static function download(Collection $records, array $columns, array $data, string $name): BinaryFileResponse
    {
        $locale = $data['locale'] ?? 'ar';
        $keys = array_values(array_intersect(array_keys($columns), $data['columns'] ?? array_keys($columns)));
        $path = tempnam(sys_get_temp_dir(), 'xlsx');

        $writer = new Writer;
        $writer->openToFile($path);
        if ($locale === 'ar') {
            $writer->getCurrentSheet()->setSheetView((new SheetView)->setRightToLeft(true));
        }
        $writer->addRow(Row::fromValues(array_map(fn ($k) => $columns[$k], $keys), (new Style)->setFontBold()));
        foreach ($records as $record) {
            $writer->addRow(Row::fromValues(array_map(fn ($k) => self::value($record, $k, $locale), $keys)));
        }
        $writer->close();

        $file = Str::slug($name).'-'.now()->format('Y-m-d-His').'.xlsx';

        return response()->download($path, $file)->deleteFileAfterSend();
    }

    private static function value(Model $record, string $key, string $locale): string|int|float|null
    {
        if (method_exists($record, 'isTranslatableAttribute') && $record->isTranslatableAttribute($key)) {
            $value = $record->getTranslation($key, $locale, false);

            return is_array($value) ? collect($value)->map(fn ($v) => is_array($v) ? implode(': ', $v) : $v)->join(' | ') : strip_tags((string) $value);
        }
        if ($key === 'translation' && method_exists($record, 'missingLocales')) {
            $missing = $record->missingLocales();

            return $missing ? __('admin.common.missing_translation_in', ['locales' => strtoupper(implode(', ', $missing))]) : __('admin.common.complete');
        }
        if (method_exists($record, $key) && ! array_key_exists($key, $record->getAttributes())) {
            $related = $record->{$key};

            return $related instanceof Collection
                ? $related->map(fn ($m) => self::label($m, $locale))->join(', ')
                : ($related instanceof Model ? self::label($related, $locale) : null);
        }
        $value = $record->getAttribute($key);

        // coded values with a label in admin.php (work type, logo row)
        $list = ['type' => 'types', 'marquee_row' => 'rows'][$key] ?? null;
        if ($list && is_scalar($value) && __($k = "admin.{$record->getTable()}.{$list}.{$value}") !== $k) {
            return __($k);
        }

        return match (true) {
            $value instanceof HasLabel => $value->getLabel(),
            $value instanceof BackedEnum => $value->value,
            $value instanceof CarbonInterface => $value->format('Y-m-d H:i'),
            is_bool($value) => $value ? __('admin.common.yes') : __('admin.common.no'),
            is_array($value) => implode(', ', array_map(fn ($v) => is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE), $value)),
            default => $value,
        };
    }

    private static function label(Model $model, string $locale): string
    {
        foreach (['name', 'title', 'client_name'] as $field) {
            if (array_key_exists($field, $model->getAttributes())) {
                return method_exists($model, 'isTranslatableAttribute') && $model->isTranslatableAttribute($field)
                    ? (string) $model->getTranslation($field, $locale)
                    : (string) $model->getAttribute($field);
            }
        }

        return (string) $model->getKey();
    }
}
