<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Daily counts for the small charts on the dashboard stat cards. */
final class DailyCounts
{
    /**
     * Records created on each of the last $days days, oldest first, today last.
     *
     * @return Collection<int, int>
     */
    public static function lastDays(Builder $query, int $days): Collection
    {
        $from = today()->subDays($days - 1);
        $byDay = $query->where('created_at', '>=', $from)->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->format('Y-m-d'));

        return collect(range($days - 1, 0))->map(fn (int $offset) => (int) $byDay->get(today()->subDays($offset)->format('Y-m-d'), 0));
    }
}
