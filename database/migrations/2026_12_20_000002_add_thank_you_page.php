<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The thank-you page (/thank-you) the contact and start-project forms send the visitor to after a successful
 * request, so ad platforms can count a conversion by its address. Hidden from search engines; texts, hero and
 * a marketing script of its own are editable under Pages. Nothing is added when it already exists.
 */
return new class extends Migration
{
    private function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function up(): void
    {
        if (DB::table('pages')->where('key', 'thanks')->exists()) {
            return;
        }

        $now = now();
        DB::table('pages')->insert([
            'key' => 'thanks',
            'title' => $this->json(['ar' => 'شكرًا لتواصلك معنا', 'en' => 'Thank you']),
            'intro' => $this->json([
                'ar' => 'وصلنا طلبك، وسيتواصل معك أحد أعضاء فريقنا خلال يوم عمل واحد عبر الهاتف أو البريد الإلكتروني.',
                'en' => 'We got your request. A member of our team will contact you within one business day by phone or email.',
            ]),
            'sections' => $this->json(['ar' => ['heading' => 'شكرًا لك، وصلنا طلبك.'], 'en' => ['heading' => 'Thank you, we got your request.']]),
            'noindex' => true,
            'status' => 'published',
            'published_at' => $now,
            'is_active' => true,
            'sort_order' => (int) DB::table('pages')->max('sort_order') + 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('key', 'thanks')->delete();
    }
};
