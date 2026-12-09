<?php

namespace App\Filament\Support;

use App\Http\Controllers\PreviewController;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/** Base of the content resources: labels from lang/{ar,en}/admin.php, trashed records reachable, preview + history links. */
abstract class ContentResource extends Resource
{
    /** Key in admin.php: "services", "projects", ... */
    protected static string $langKey;

    /** Columns offered in the Excel export: [attribute => label]. */
    public static function exportColumns(): array
    {
        return [];
    }

    public static function getModelLabel(): string
    {
        return __('admin.'.static::$langKey.'.single');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.'.static::$langKey.'.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.'.static::$langKey.'.nav');
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function hasPreview(): bool
    {
        return in_array(static::getModel(), PreviewController::TYPES, true);
    }

    public static function previewUrl(Model $record): ?string
    {
        return static::hasPreview() ? PreviewController::url($record) : null;
    }

    public static function historyUrl(Model $record): string
    {
        return static::getUrl('history', ['record' => $record]);
    }

    /** Options for ContentTable::configure(): preview, history, export. */
    public static function tableOptions(array $extra = []): array
    {
        return $extra + array_filter([
            'preview' => static::hasPreview() ? fn (Model $r) => static::previewUrl($r) : null,
            'history' => fn (Model $r) => static::historyUrl($r),
            'export' => static::exportColumns(),
            'exportName' => static::$langKey,
        ]);
    }
}
