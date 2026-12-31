<?php

namespace App\Filament\Support;

use App\Enums\ContentStatus;
use App\Filament\Actions\ExcelExport;
use App\Support\Front;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * The table rules every content resource shares (spec 7.3):
 * search, saved filters, select all, bulk actions, Excel export, on/off toggles with a toast,
 * drag-to-reorder, show/hide columns, thumbnails, missing-translation badge, trash with undo.
 */
class ContentTable
{
    /**
     * @param  array  $columns  the resource's own columns (between the thumbnail and the shared ones)
     * @param  array{thumb?: string, featured?: bool, status?: bool, translated?: bool, reorder?: bool, filters?: array, export?: array, exportName?: string, preview?: Closure, history?: Closure}  $o
     */
    public static function configure(Table $table, array $columns, array $o = []): Table
    {
        $o += ['featured' => true, 'status' => true, 'translated' => true, 'reorder' => true, 'filters' => [], 'export' => [], 'exportName' => 'export'];

        $all = [];
        if (! empty($o['thumbColumn'])) {
            $all[] = $o['thumbColumn'];
        } elseif (! empty($o['thumb'])) {
            $table->modifyQueryUsing(fn (Builder $query) => $query->with('media'));
            $all[] = ImageColumn::make('thumb')
                ->label(__('admin.common.image'))
                ->state(function (Model $record) use ($o): ?string {
                    $media = $record->getFirstMedia($o['thumb']);
                    if (! $media) {
                        return null;
                    }

                    if ($o['thumb'] === 'logo') {
                        return Front::partnerLogo($media);
                    }

                    if ($media->disk === 'public' && ! is_file($media->getPath()) && ! $media->getCustomProperty('pexels_id')) {
                        return null;
                    }

                    return Front::mediaSet($media, 400)['src'];
                })
                ->imageHeight(44)
                ->square()
                ->toggleable();
        }
        array_push($all, ...$columns);
        if ($o['translated']) {
            $all[] = self::translationColumn();
        }
        if ($o['status']) {
            $all[] = TextColumn::make('status')->label(__('admin.common.status'))->badge()->sortable()->toggleable();
        }
        if ($o['featured']) {
            $all[] = self::toggle('is_featured', __('admin.common.is_featured'));
        }
        $all[] = self::toggle('is_active', __('admin.common.is_active'));
        $all[] = TextColumn::make('updated_at')->label(__('admin.common.updated_at'))->since()->sortable()->toggleable(isToggledHiddenByDefault: true);

        $table
            ->columns($all)
            ->filters([...self::filters($o), ...$o['filters']])
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make(array_values(array_filter([
                    isset($o['preview']) ? Action::make('preview')->label(__('admin.common.preview'))->icon(Heroicon::OutlinedEye)
                        ->url($o['preview'])->openUrlInNewTab()->hidden(fn (Model $r) => $r->trashed()) : null,
                    isset($o['history']) ? Action::make('history')->label(__('admin.common.history'))->icon(Heroicon::OutlinedClock)
                        ->url($o['history']) : null,
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make()->visible(fn (Model $r) => $r->trashed() && self::isSuperAdmin()),
                ]))),
            ])
            ->toolbarActions([
                BulkActionGroup::make(array_values(array_filter([
                    self::flagBulk('activate', 'is_active', true, Heroicon::OutlinedCheckCircle),
                    self::flagBulk('deactivate', 'is_active', false, Heroicon::OutlinedNoSymbol),
                    $o['featured'] ? self::flagBulk('feature', 'is_featured', true, Heroicon::OutlinedStar) : null,
                    $o['featured'] ? self::flagBulk('unfeature', 'is_featured', false, Heroicon::OutlinedMinusCircle) : null,
                    $o['export'] ? ExcelExport::bulk($o['export'], $o['exportName']) : null,
                    self::deleteBulk(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make()->visible(fn () => self::isSuperAdmin()),
                ]))),
            ]);

        if ($o['reorder']) {
            $table->reorderable('sort_order')->defaultSort('sort_order');
        }

        return $table;
    }

    public static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super_admin');
    }

    /** On/off right from the table, saved at once with a toast. */
    public static function toggle(string $column, string $label): ToggleColumn
    {
        return ToggleColumn::make($column)
            ->label($label)
            ->disabled(fn (Model $record) => ! (auth()->user()?->can('update', $record) ?? false))
            ->afterStateUpdated(fn () => Notification::make()->success()->title(__('filament-actions::edit.single.notifications.saved.title'))->duration(2500)->send())
            ->sortable()
            ->toggleable();
    }

    public static function translationColumn(): TextColumn
    {
        return TextColumn::make('translation')
            ->label(__('admin.common.translation'))
            ->state(fn (Model $r) => ($m = $r->missingLocales()) ? array_map(fn ($l) => __('admin.common.missing_translation_in', ['locales' => strtoupper($l)]), $m) : [__('admin.common.complete')])
            ->badge()
            ->color(fn (string $state) => $state === __('admin.common.complete') ? 'success' : 'danger')
            ->toggleable();
    }

    private static function filters(array $o): array
    {
        $filters = [
            TernaryFilter::make('is_active')->label(__('admin.common.is_active')),
        ];
        if ($o['featured']) {
            $filters[] = TernaryFilter::make('is_featured')->label(__('admin.common.is_featured'));
        }
        if ($o['status']) {
            $filters[] = SelectFilter::make('status')->label(__('admin.common.status'))->options(ContentStatus::class)->multiple();
            $filters[] = Filter::make('published_at')
                ->schema([
                    DatePicker::make('from')->label(__('admin.common.published_at').' ('.__('admin.common.from').')'),
                    DatePicker::make('until')->label(__('admin.common.published_at').' ('.__('admin.common.until').')'),
                ])
                ->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('published_at', '>=', $d))
                    ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('published_at', '<=', $d)))
                ->indicateUsing(fn (array $data) => array_filter([
                    ($data['from'] ?? null) ? __('admin.common.from').' '.$data['from'] : null,
                    ($data['until'] ?? null) ? __('admin.common.until').' '.$data['until'] : null,
                ]));
        }
        if ($o['translated']) {
            $filters[] = SelectFilter::make('missing_translation')
                ->label(__('admin.common.missing_translation'))
                ->options(['any' => __('admin.common.all'), 'ar' => __('admin.lang.ar'), 'en' => __('admin.lang.en')])
                ->query(fn (Builder $query, array $data) => $data['value'] ? $query->missingTranslation($data['value'] === 'any' ? null : $data['value']) : $query);
        }
        $filters[] = TrashedFilter::make();

        return $filters;
    }

    private static function flagBulk(string $name, string $column, bool $value, Heroicon $icon): BulkAction
    {
        return BulkAction::make($name)
            ->label(__('admin.common.'.$name))
            ->icon($icon)
            ->action(function (Collection $records) use ($column, $value) {
                $records->each(fn (Model $r) => $r->update([$column => $value]));
                Notification::make()->success()->title(__('admin.common.saved_count', ['count' => $records->count()]))->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /** Delete (to the trash) with a confirmation, and an "undo" button in the toast. */
    private static function deleteBulk(): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->successNotification(null)
            ->after(function (Collection $records) {
                Notification::make()
                    ->success()
                    ->title(__('filament-actions::delete.multiple.notifications.deleted.title'))
                    ->actions([
                        Action::make('undo')->label(__('admin.common.undo'))->button()
                            ->dispatch('hulul-undo-delete', ['ids' => $records->modelKeys()])->close(),
                    ])
                    ->duration(8000)
                    ->send();
            });
    }
}
