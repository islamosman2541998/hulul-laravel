<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

/** Dashboard home: today's date, a link to the site, and the widgets each role may see (app/Filament/Widgets). */
class Dashboard extends BaseDashboard
{
    public function getSubheading(): string
    {
        return now()->locale(app()->getLocale())->translatedFormat(app()->getLocale() === 'ar' ? 'l، j F Y' : 'l, j F Y');
    }

    /** @return int|array<string, int> */
    public function getColumns(): int|array
    {
        return ['md' => 2];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('visit_site')->label(__('admin.dashboard.visit_site'))
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(url('/'), shouldOpenInNewTab: true),
        ];
    }
}
