<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Start a project" now uses the same one-step form as "Contact us", so its intro no longer
 * talks about three steps. Only the old wording is replaced; a text edited in the dashboard stays.
 */
return new class extends Migration
{
    private const TEXTS = [
        'ar' => ['ثلاث خطوات قصيرة، وسنعود إليك خلال يوم عمل.', 'أخبرنا عن مشروعك، وسنعود إليك خلال يوم عمل.'],
        'en' => ["Three short steps, and we'll get back to you within one business day.", "Tell us about your project, and we'll get back to you within one business day."],
    ];

    public function up(): void
    {
        $this->swap(0, 1);
    }

    public function down(): void
    {
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        $page = DB::table('pages')->where('key', 'start')->first(['id', 'intro']);
        $intro = $page ? json_decode((string) $page->intro, true) : null;
        if (! is_array($intro)) {
            return;
        }

        $changed = false;
        foreach (self::TEXTS as $locale => $texts) {
            if (($intro[$locale] ?? null) === $texts[$from]) {
                $intro[$locale] = $texts[$to];
                $changed = true;
            }
        }

        if ($changed) {
            DB::table('pages')->where('id', $page->id)->update(['intro' => json_encode($intro, JSON_UNESCAPED_UNICODE)]);
        }
    }
};
