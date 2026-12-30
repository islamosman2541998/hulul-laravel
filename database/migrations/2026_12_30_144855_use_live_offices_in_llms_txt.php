<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * /llms.txt had the Egypt office at an old address (7 Abdelrahman Hussein St.). Its offices line now reads {offices},
 * filled on every request from the offices in the dashboard, the same ones the footer and contact page show.
 * A text that no longer has that old line is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $setting = DB::table('settings')->where('group', 'seo')->where('name', 'llms_txt')->first();
        $text = $setting ? json_decode($setting->payload, true) : null;
        if (! is_string($text) || ! preg_match('/^Offices: .*Abdelrahman Hussein.*$/m', $text, $line)) {
            return;
        }
        $text = str_replace($line[0], 'Offices: {offices}. Email: info@hululeg.com.', $text);

        DB::table('settings')->where('id', $setting->id)->update(['payload' => json_encode($text, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
    }

    public function down(): void
    {
        // content only: the text is edited in the dashboard from now on
    }
};
