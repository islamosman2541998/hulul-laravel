<?php

namespace App\Filament\Resources\Concerns;

use Filament\Notifications\Notification;
use Livewire\Attributes\On;

/** For List pages: the "undo" button in the delete toast restores the soft-deleted rows (spec 7.3) the user may restore. */
trait HasUndoDelete
{
    #[On('hulul-undo-delete')]
    public function undoDelete(array $ids): void
    {
        $model = static::getResource()::getModel();
        $count = $model::onlyTrashed()->whereKey($ids)->get()
            ->filter(fn ($record) => auth()->user()?->can('restore', $record) ?? false)
            ->each->restore()->count();
        Notification::make()->success()->title(__('admin.common.saved_count', ['count' => $count]))->send();
        $this->resetTable();
    }
}
