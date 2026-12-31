<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Spatie\Activitylog\Models\Activity;

/**
 * Version history of one record (spec 7.10): who saved, when, what changed,
 * view the changes of a version, and restore it (the restore is saved as a new version).
 * Each resource adds a small subclass that sets $resource.
 */
abstract class HistoryPage extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    /** Never restored: keys and bookkeeping columns. */
    private const SKIP = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        static::authorizeResourceAccess();
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.history.title', ['title' => static::getResource()::getRecordTitle($this->getRecord())]);
    }

    public function getBreadcrumb(): string
    {
        return __('admin.common.history');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Activity::query()
                ->where('subject_type', $this->getRecord()->getMorphClass())
                ->where('subject_id', $this->getRecord()->getKey())
                ->with('causer'))
            ->defaultSort('id', 'desc')
            ->paginated([10, 30])
            ->columns([
                TextColumn::make('id')->label(__('admin.history.version'))->prefix('#'),
                TextColumn::make('created_at')->label(__('admin.history.when'))->dateTime('Y-m-d H:i')->description(fn (Activity $a) => $a->created_at?->diffForHumans()),
                TextColumn::make('causer.name')->label(__('admin.history.who'))->placeholder(__('admin.history.system')),
                TextColumn::make('event')->label(__('admin.history.event'))->badge()
                    ->formatStateUsing(fn (?string $state) => __('admin.history.events.'.$state))
                    ->color(fn (?string $state) => match ($state) {
                        'created' => 'success', 'deleted' => 'danger', default => 'info'
                    }),
                TextColumn::make('changes_list')->label(__('admin.history.changes'))
                    ->state(fn (Activity $a) => array_map(fn ($k) => $this->fieldLabel($k), array_keys($this->changed($a))))
                    ->badge()->color('gray')->limitList(4)->expandableLimitedList(),
            ])
            ->recordActions([
                Action::make('view')->label(__('admin.history.view'))->icon(Heroicon::OutlinedEye)
                    ->modalHeading(fn (Activity $a) => __('admin.history.version').' #'.$a->id)
                    ->modalContent(fn (Activity $a) => $this->diffTable($this->changed($a)))
                    ->modalSubmitAction(false),
                Action::make('compare')->label(__('admin.history.compare'))->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->modalHeading(__('admin.history.compare'))
                    ->modalContent(fn (Activity $a) => $this->diffTable($this->againstCurrent($a)))
                    ->modalSubmitAction(false),
                Action::make('restore')->label(__('admin.history.restore'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('warning')
                    ->requiresConfirmation()->modalDescription(__('admin.history.restore_confirm'))
                    ->hidden(fn (Activity $a) => empty($a->properties['attributes']) || ! static::getResource()::canEdit($this->getRecord()))
                    ->action(function (Activity $a) {
                        $record = $this->getRecord();
                        $record->fill(Arr::except($a->properties['attributes'], self::SKIP))->save();
                        Notification::make()->success()->title(__('admin.history.restored'))->send();
                        $this->resetTable();
                    }),
            ]);
    }

    /** Fields changed in a version: [field => [before, after]]. */
    private function changed(Activity $a): array
    {
        $new = (array) ($a->properties['attributes'] ?? []);
        $old = (array) ($a->properties['old'] ?? []);
        $out = [];
        foreach ($new as $k => $v) {
            if (! in_array($k, self::SKIP, true) && ($a->event === 'created' ? filled($v) : $this->show($old[$k] ?? null) !== $this->show($v))) {
                $out[$k] = [$old[$k] ?? null, $v];
            }
        }

        return $out;
    }

    /** Differences between a version and the record as it is now. */
    private function againstCurrent(Activity $a): array
    {
        $record = $this->getRecord();
        $out = [];
        foreach ((array) ($a->properties['attributes'] ?? []) as $k => $v) {
            if (in_array($k, self::SKIP, true)) {
                continue;
            }
            $now = $record->isTranslatableAttribute($k) ? $record->getTranslations($k) : $record->getRawOriginal($k);
            if ($this->show($now) !== $this->show($v)) {
                $out[$k] = [$v, $now];
            }
        }

        return $out;
    }

    private function fieldLabel(string $key): string
    {
        $group = str(static::getResource()::getModel())->classBasename()->plural()->snake()->toString();
        foreach (["admin.{$group}.{$key}", "admin.common.{$key}"] as $k) {
            if (__($k) !== $k) {
                return __($k);
            }
        }

        return $key;
    }

    private function show(mixed $v): string
    {
        if (is_array($v)) {
            if (array_intersect(array_keys($v), ['ar', 'en'])) {
                return collect($v)->map(fn ($x, $l) => strtoupper($l).': '.(is_array($x) ? json_encode($x, JSON_UNESCAPED_UNICODE) : strip_tags((string) $x)))->join("\n");
            }

            return json_encode($v, JSON_UNESCAPED_UNICODE);
        }

        if (is_string($v) && preg_match('/^\d{4}-\d\d-\d\d[T ]\d\d:\d\d/', $v)) {
            return Carbon::parse($v)->timezone(config('app.timezone'))->format('Y-m-d H:i');
        }

        return is_bool($v) ? ($v ? __('admin.common.yes') : __('admin.common.no')) : (string) $v;
    }

    private function diffTable(array $changes): HtmlString
    {
        $rows = collect($changes)->map(fn ($pair, $k) => '<tr style="vertical-align:top;border-top:1px solid rgba(127,127,127,.2)">'
            .'<td class="p-2" style="font-weight:600;white-space:nowrap">'.e($this->fieldLabel($k)).'</td>'
            .'<td class="p-2" style="white-space:pre-line;word-break:break-word;background:rgba(239,68,68,.08)">'.e(str($this->show($pair[0]))->limit(600)).'</td>'
            .'<td class="p-2" style="white-space:pre-line;word-break:break-word;background:rgba(34,197,94,.10)">'.e(str($this->show($pair[1]))->limit(600)).'</td></tr>')->join('');

        return new HtmlString('<div class="overflow-x-auto"><table class="w-full text-sm text-start"><thead><tr>'
            .'<th class="p-2 text-start">'.e(__('admin.history.field')).'</th><th class="p-2 text-start">'.e(__('admin.history.before')).'</th><th class="p-2 text-start">'.e(__('admin.history.after')).'</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table></div>');
    }
}
