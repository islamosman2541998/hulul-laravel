<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('chatbot.enabled', false);
        $this->migrator->add('chatbot.provider', 'claude');
        $this->migrator->addEncrypted('chatbot.claude_key', null);
        $this->migrator->add('chatbot.claude_model', 'claude-opus-5-6');
        $this->migrator->addEncrypted('chatbot.openai_key', null);
        $this->migrator->add('chatbot.openai_model', '');
        $this->migrator->addEncrypted('chatbot.gemini_key', null);
        $this->migrator->add('chatbot.gemini_model', '');
        $this->migrator->add('chatbot.name', ['ar' => 'حلول', 'en' => 'Hulul']);
        $this->migrator->add('chatbot.welcome', [
            'ar' => 'أهلاً بيك! أنا حلول، المساعد بتاع الموقع. تحب أساعدك في إيه؟',
            'en' => "Hi! I'm Hulul, the site assistant. How can I help you today?",
        ]);
        $this->migrator->add('chatbot.knowledge', '');
    }
};
