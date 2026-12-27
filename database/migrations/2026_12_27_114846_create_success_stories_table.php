<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client success stories (designer brief 2027, section 07) and their page, /success-stories.
 * The page texts are editable under Pages; the stories themselves are added by SuccessStoriesSeeder.
 * The page row is not added again when it already exists; llms.txt lists the page after the work page.
 */
return new class extends Migration
{
    private function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function up(): void
    {
        Schema::create('success_stories', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique(); // the story's anchor on the page: /success-stories#slug
            $t->string('category', 20)->index(); // business | social | ads | partnership
            $t->json('title');
            $t->json('sector')->nullable();
            $t->json('period')->nullable(); // partnership length or time frame
            $t->json('badge')->nullable();
            $t->json('stat')->nullable(); // the key number, e.g. "30x"
            $t->json('stat_label')->nullable();
            $t->json('challenge')->nullable(); // the starting point or the challenge
            $t->json('solution')->nullable(); // what we did
            $t->json('result')->nullable();
            $t->json('metrics')->nullable(); // [{value, label}] per language
            $t->json('note')->nullable();
            $t->string('status', 20)->default('published')->index();
            $t->timestamp('published_at')->nullable()->index();
            $t->boolean('is_active')->default(true)->index();
            $t->boolean('is_featured')->default(false)->index();
            $t->unsignedInteger('sort_order')->default(0)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        // llms.txt: list the page with the other main pages, after the work page
        $llms = DB::table('settings')->where('group', 'seo')->where('name', 'llms_txt')->first();
        $text = $llms ? json_decode($llms->payload, true) : null;
        if (is_string($text) && ! str_contains($text, '/success-stories)') && preg_match('#^- \[Work\]\((.+?)/work\)$#m', $text, $m)) {
            $text = str_replace($m[0], $m[0]."\n- [Client success stories]({$m[1]}/success-stories)", $text);
            DB::table('settings')->where('id', $llms->id)->update(['payload' => json_encode($text, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }

        if (DB::table('pages')->where('key', 'success-stories')->exists()) {
            return;
        }

        $now = now();
        DB::table('pages')->insert([
            'key' => 'success-stories',
            'title' => $this->json(['ar' => 'قصص نجاح عملائنا', 'en' => 'Client success stories']),
            'intro' => $this->json([
                'ar' => 'أرقام حقيقية من حسابات وحملات أدارها فريق حلول. أخفينا أسماء العملاء حفاظا على خصوصيتهم.',
                'en' => "Real numbers from accounts and campaigns run by the Hulul team. We've hidden client names to protect their privacy.",
            ]),
            'sections' => $this->json([
                'ar' => [
                    'stats' => [
                        ['value' => '+34', 'label' => 'قصة نجاح'],
                        ['value' => '3', 'label' => 'محاور'],
                        ['value' => '100%', 'label' => 'أرقام من تقارير العملاء ولوحات المنصات'],
                    ],
                    'tab_all' => 'الكل',
                    'tab_business' => 'نمو الأعمال',
                    'tab_business_text' => 'مبيعات وفروع جديدة وتوسع حقيقي',
                    'tab_social' => 'نمو حسابات السوشيال ميديا',
                    'tab_social_text' => 'جمهور وتفاعل وعملاء',
                    'tab_ads' => 'الحملات الإعلانية',
                    'tab_ads_text' => 'أرقام من حسابات إعلانية حقيقية',
                    'partners_title' => 'سنوات من التعاون والثقة',
                    'partners_text' => 'عملاء استمروا معنا لأن الحضور الثابت هو ما يصنع الفرق.',
                    'pdf_button' => 'حمل ملف قصص النجاح PDF',
                    'cta_button' => 'اطلب جلسة تشخيص مجانية',
                ],
                'en' => [
                    'stats' => [
                        ['value' => '+34', 'label' => 'success stories'],
                        ['value' => '3', 'label' => 'focus areas'],
                        ['value' => '100%', 'label' => 'numbers from client reports and platform dashboards'],
                    ],
                    'tab_all' => 'All',
                    'tab_business' => 'Business growth',
                    'tab_business_text' => 'Sales, new branches and real expansion',
                    'tab_social' => 'Social media growth',
                    'tab_social_text' => 'Audience, engagement and customers',
                    'tab_ads' => 'Ad campaigns',
                    'tab_ads_text' => 'Numbers from real ad accounts',
                    'partners_title' => 'Years of trusted collaboration',
                    'partners_text' => 'Clients who stayed with us, because showing up consistently makes the difference.',
                    'pdf_button' => 'Download the success stories PDF',
                    'cta_button' => 'Request a free diagnosis session',
                ],
            ]),
            'seo_title' => $this->json([
                'ar' => 'قصص نجاح عملاء حلول | نتائج حقيقية في مصر والسعودية',
                'en' => 'Hulul Client Success Stories | Real Results in Egypt & KSA',
            ]),
            'seo_description' => $this->json([
                'ar' => 'أكثر من 34 قصة نجاح لعملاء حلول في مصر والسعودية: نمو الأعمال وحسابات السوشيال ميديا والحملات الإعلانية، بأرقام من تقارير العملاء ولوحات المنصات.',
                'en' => 'More than 34 Hulul client success stories from Egypt and Saudi Arabia: business growth, social media growth and ad campaigns, with numbers from real reports.',
            ]),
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
        DB::table('pages')->where('key', 'success-stories')->delete();
        Schema::dropIfExists('success_stories');
    }
};
