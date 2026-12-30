<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * /llms.txt listed services that are gone (apps, AI solutions, CRM) and missed printing and events, because its
 * services list was typed once into the text. The text that still has that generated layout becomes the new default
 * (database/data/llms-txt.php), whose {services} and {services_ar} lists fill themselves from the services on the site.
 * A text written in the dashboard, or left empty to turn the file off, is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $setting = DB::table('settings')->where('group', 'seo')->where('name', 'llms_txt')->first();
        $text = $setting ? json_decode($setting->payload, true) : null;
        if (! is_string($text) || str_contains($text, '{services}')
            || ! str_starts_with(trim($text), '# Hulul (حلول)') || ! preg_match('/^## Services\n- \[/m', str_replace("\r", '', $text))) {
            return;
        }
        $base = preg_match('#\]\((https?://[^\s)]+?)/about\)#', $text, $m) ? $m[1] : rtrim(config('app.url'), '/');
        $new = (require database_path('data/llms-txt.php'))($base);

        DB::table('settings')->where('id', $setting->id)->update(['payload' => json_encode($new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }

    public function down(): void
    {
        // content only: the text is edited in the dashboard from now on
    }
};
