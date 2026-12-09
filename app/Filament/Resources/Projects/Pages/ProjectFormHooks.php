<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Enums\ContentStatus;
use App\Models\Project;
use Filament\Notifications\Notification;

/**
 * Checks and housekeeping for the work form (spec 4.8):
 *  - a work that will show on the site needs a cover or at least one media item;
 *  - files of removed list items and blocks are deleted.
 */
trait ProjectFormHooks
{
    protected function checkPublishable(): void
    {
        $d = $this->data ?? [];
        $status = $d['status'] ?? null;
        $status = $status instanceof ContentStatus ? $status->value : $status;
        if (! ($d['is_active'] ?? false) || $status === ContentStatus::Draft->value) {
            return;
        }

        $hasCover = collect(['cover_image', 'cover_video', 'cover_screenshot', 'client_logo'])->contains(fn ($f) => filled($d[$f] ?? null));
        if (! $hasCover && empty($d['media_items'])) {
            Notification::make()->danger()->title(__('admin.projects.needs_cover'))->body(__('admin.projects.needs_cover_body'))->persistent()->send();
            $this->halt();
        }
    }

    protected function beforeSave(): void
    {
        $this->checkPublishable();
    }

    protected function beforeCreate(): void
    {
        $this->checkPublishable();
    }

    protected function afterSave(): void
    {
        $this->removeOrphanFiles();
        parent::afterSave();
    }

    protected function afterCreate(): void
    {
        $this->removeOrphanFiles();
        parent::afterCreate();
    }

    private function removeOrphanFiles(): void
    {
        /** @var Project $record */
        $record = $this->getRecord()->refresh();
        foreach (['media' => 'media_items', 'blocks' => 'extra_blocks'] as $collection => $column) {
            $uids = collect($record->{$column} ?? [])->pluck('data.uid')->filter()->all();
            $record->getMedia($collection)
                ->reject(fn ($m) => in_array($m->getCustomProperty('item'), $uids, true))
                ->each->delete();
        }
    }
}
