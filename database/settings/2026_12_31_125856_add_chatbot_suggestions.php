<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /** The quick questions under the chat greeting become editable in the dashboard, starting from the ones the site had. */
    public function up(): void
    {
        $this->migrator->add('chatbot.suggestions', [
            'ar' => ['خدماتكم إيه؟', 'عايز أبدأ مشروع', 'أشوف أعمالكم فين؟', 'فروعكم فين؟'],
            'en' => ['What services do you offer?', 'I want to start a project', 'Where can I see your work?', 'Where are your offices?'],
        ]);
    }

    public function down(): void
    {
        $this->migrator->delete('chatbot.suggestions');
    }
};
