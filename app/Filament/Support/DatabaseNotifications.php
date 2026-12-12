<?php

namespace App\Filament\Support;

use Filament\Notifications\Livewire\DatabaseNotifications as BaseDatabaseNotifications;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;

class DatabaseNotifications extends BaseDatabaseNotifications
{
    public ?string $lastSeenId = null;

    public function mount(): void
    {
        $this->lastSeenId = $this->getUnreadNotificationsQuery()->latest()->value('id');
    }

    public function render(): View
    {
        $latest = $this->getUnreadNotificationsQuery()->latest()->first();
        if ($latest && $this->lastSeenId !== $latest->id) {
            Notification::fromDatabase($latest)->send();
            $this->lastSeenId = $latest->id;
        }

        return parent::render();
    }
}
