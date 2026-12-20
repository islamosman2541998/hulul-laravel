<?php

namespace App\Filament\Resources\FormSubmissions\Pages;

use App\Filament\Resources\FormSubmissions\FormSubmissionResource;
use App\Jobs\SendSubmissionMail;
use App\Models\FormSubmission;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewFormSubmission extends ViewRecord
{
    protected static string $resource = FormSubmissionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $submission = $this->getRecord();
        if ($submission instanceof FormSubmission && $submission->status === 'new') {
            $submission->update(['status' => 'read', 'read_at' => now(), 'read_by' => auth()->id()]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('reply')->label(__('submissions.reply'))->icon(Heroicon::OutlinedEnvelope)
                ->visible(fn (FormSubmission $record) => filled($record->email))
                ->url(fn (FormSubmission $record) => 'mailto:'.$record->email.'?subject='.rawurlencode('Re: '.__('submissions.forms.'.$record->form))),
            Action::make('whatsapp')->label('WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->url(fn (FormSubmission $record) => 'https://wa.me/'.preg_replace('/\D+/', '', $record->phone))
                ->openUrlInNewTab(),
            Action::make('call')->label(__('submissions.call'))->icon(Heroicon::OutlinedPhone)
                ->url(fn (FormSubmission $record) => 'tel:'.$record->phone),
            Action::make('resend')->label(__('submissions.resend'))->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (FormSubmission $record) => $record->mail_status === 'failed')
                ->action(function (FormSubmission $record): void {
                    $record->update(['mail_status' => 'pending', 'mail_error' => null]);
                    SendSubmissionMail::dispatch($record->id);
                    Notification::make()->success()->title(__('submissions.queued'))->send();
                }),
        ];
    }
}
