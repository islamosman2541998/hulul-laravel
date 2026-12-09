<?php

namespace App\Filament\Resources\Concerns;

use Filament\Notifications\Notification;

/**
 * For Create/Edit pages of translated models: loads every language into the form ("title.ar", "title.en")
 * and warns after saving when a language is missing a required field (spec 3.1, warning only).
 */
trait HasTranslatableForm
{
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        foreach ($record->getTranslatableAttributes() as $attribute) {
            $data[$attribute] = $record->getTranslations($attribute);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $this->warnMissingTranslations();
    }

    protected function afterCreate(): void
    {
        $this->warnMissingTranslations();
    }

    protected function warnMissingTranslations(): void
    {
        $record = $this->getRecord();
        if (! method_exists($record, 'missingLocales') || ! ($missing = $record->missingLocales())) {
            return;
        }
        $names = collect($missing)->map(fn ($l) => __('admin.lang.'.$l))->join('، ');
        Notification::make()
            ->warning()
            ->title(__('admin.common.missing_translation_in', ['locales' => $names]))
            ->body(__('admin.common.missing_translation_body', ['locales' => $names]))
            ->persistent()
            ->send();
    }
}
