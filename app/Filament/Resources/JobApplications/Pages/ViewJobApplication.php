<?php

namespace App\Filament\Resources\JobApplications\Pages;

use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Models\JobApplication;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewJobApplication extends ViewRecord
{
    protected static string $resource = JobApplicationResource::class;

    /** Opening a new application moves it to "reviewing". */
    public function mount(int|string $record): void
    {
        parent::mount($record);
        $application = $this->getRecord();
        if ($application instanceof JobApplication && $application->status === 'new') {
            $application->update(['status' => 'reviewing', 'read_at' => now(), 'read_by' => auth()->id()]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            JobApplicationResource::downloadCvAction()->color('primary'),
            EditAction::make(),
            Action::make('reply')->label(__('submissions.reply'))->icon(Heroicon::OutlinedEnvelope)->color('gray')
                ->url(fn (JobApplication $record) => 'mailto:'.$record->email.'?subject='.rawurlencode('Re: '.$record->positionLabel())),
            Action::make('whatsapp')->label('WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('gray')
                ->url(fn (JobApplication $record) => 'https://wa.me/'.preg_replace('/\D+/', '', $record->phone))
                ->openUrlInNewTab(),
            Action::make('call')->label(__('submissions.call'))->icon(Heroicon::OutlinedPhone)->color('gray')
                ->url(fn (JobApplication $record) => 'tel:'.$record->phone),
        ];
    }
}
