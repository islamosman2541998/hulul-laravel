<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The /jobs page (texts editable under Pages) and three example positions saved as drafts,
 * so the dashboard shows how a position is filled in. Drafts are never shown on the site.
 * Nothing is added when the page or any position already exists.
 */
return new class extends Migration
{
    private function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function up(): void
    {
        $now = now();

        if (! DB::table('pages')->where('key', 'jobs')->exists()) {
            DB::table('pages')->insert([
                'key' => 'jobs',
                'title' => $this->json(['ar' => 'الوظائف', 'en' => 'Careers']),
                'intro' => $this->json([
                    'ar' => 'نبحث دائمًا عن أشخاص شغوفين بالتسويق والإبداع والتقنية، يرغبون في التعلم وصناعة أثر حقيقي مع علامات تجارية في مصر والسعودية.',
                    'en' => 'We are always looking for people who love marketing, creativity and technology, and want to learn and make a real impact with brands across Egypt and Saudi Arabia.',
                ]),
                'sections' => $this->json([
                    'ar' => [
                        'heading' => 'انضم إلى فريق حلول',
                        'list_title' => 'الوظائف المتاحة',
                        'empty' => 'لا توجد وظائف متاحة حاليًا، لكن يسعدنا أن نتعرف عليك. أرسل سيرتك الذاتية وسنتواصل معك عند توفر فرصة مناسبة.',
                        'why_title' => 'لماذا تعمل مع حلول؟',
                        'why' => [
                            ['t' => 'مشاريع حقيقية ومتنوعة', 'd' => 'تعمل على علامات تجارية من قطاعات مختلفة في مصر والسعودية، فتتسع خبرتك مع كل مشروع.'],
                            ['t' => 'فريق يتعلم معًا', 'd' => 'نتشارك المعرفة ونراجع العمل معًا، ونشجع كل فرد على تطوير مهاراته باستمرار.'],
                            ['t' => 'مساحة للأفكار', 'd' => 'نستمع لكل فكرة جيدة، ونمنحك المسؤولية لتجربة حلول جديدة وقياس نتائجها.'],
                            ['t' => 'نمو واضح', 'd' => 'نحدد معك أهدافًا واضحة، ونتابع تقدمك لتعرف دائمًا أين تقف وإلى أين تتجه.'],
                        ],
                        'apply_title' => 'لم تجد الوظيفة المناسبة؟',
                        'apply_text' => 'أرسل لنا سيرتك الذاتية، وسنحتفظ بها ونتواصل معك عندما تتوفر فرصة تناسب خبرتك.',
                    ],
                    'en' => [
                        'heading' => 'Join the Hulul team',
                        'list_title' => 'Open positions',
                        'empty' => 'There are no open positions right now, but we would love to meet you. Send your CV and we will contact you when a suitable role opens.',
                        'why_title' => 'Why work at Hulul?',
                        'why' => [
                            ['t' => 'Real, varied projects', 'd' => 'You work on brands from different sectors in Egypt and Saudi Arabia, and your experience grows with every project.'],
                            ['t' => 'A team that learns together', 'd' => 'We share what we know, review work together, and help everyone keep building their skills.'],
                            ['t' => 'Room for ideas', 'd' => 'Every good idea is heard, and you get the ownership to try new solutions and measure their results.'],
                            ['t' => 'Clear growth', 'd' => 'We set clear goals with you and follow your progress, so you always know where you stand and where you are heading.'],
                        ],
                        'apply_title' => 'Didn\'t find the right role?',
                        'apply_text' => 'Send us your CV. We will keep it on file and contact you when a role that fits your experience opens.',
                    ],
                ]),
                'seo_title' => $this->json([
                    'ar' => 'الوظائف في حلول | انضم إلى فريقنا في مصر والسعودية',
                    'en' => 'Careers at Hulul | Join Our Team in Egypt & Saudi Arabia',
                ]),
                'seo_description' => $this->json([
                    'ar' => 'تصفح الوظائف المتاحة في حلول في التسويق والإبداع والتقنية، وقدّم طلبك أو أرسل سيرتك الذاتية للانضمام إلى فريقنا في مصر والسعودية.',
                    'en' => 'Browse open positions at Hulul in marketing, creative and technology, and apply or send your CV to join our team in Egypt and Saudi Arabia.',
                ]),
                'status' => 'published',
                'published_at' => $now,
                'is_active' => true,
                'sort_order' => (int) DB::table('pages')->max('sort_order') + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // llms.txt: list the careers page with the other main pages
        $llms = DB::table('settings')->where('group', 'seo')->where('name', 'llms_txt')->first();
        $text = $llms ? json_decode($llms->payload, true) : null;
        if (is_string($text) && ! str_contains($text, '/jobs)') && preg_match('#^- \[Start a project\]\((.+?)/start-project\)$#m', $text, $m)) {
            $text = str_replace($m[0], $m[0]."\n- [Careers]({$m[1]}/jobs)", $text);
            DB::table('settings')->where('id', $llms->id)->update(['payload' => json_encode($text, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }

        if (DB::table('vacancies')->exists()) {
            return;
        }

        $samples = [
            [
                'slug' => 'social-media-specialist',
                'title' => ['ar' => 'أخصائي إدارة منصات التواصل الاجتماعي', 'en' => 'Social Media Specialist'],
                'summary' => ['ar' => 'تخطط لمحتوى العلامات التجارية على منصات التواصل وتديره، وتتابع الأداء وتحوّل الأرقام إلى قرارات.', 'en' => 'Plan and run brand content across social platforms, follow performance and turn numbers into decisions.'],
                'responsibilities' => ['ar' => "إعداد خطط المحتوى الشهرية بالتنسيق مع فريق الإبداع.\nإدارة الحسابات والرد على الجمهور.\nمتابعة الأداء وإعداد تقارير دورية بالتوصيات.", 'en' => "Prepare monthly content plans with the creative team.\nManage accounts and engage with the audience.\nTrack performance and prepare regular reports with recommendations."],
                'requirements' => ['ar' => "خبرة لا تقل عن سنتين في إدارة منصات التواصل.\nمهارة جيدة في الكتابة باللغة العربية.\nمعرفة بأدوات الجدولة والتحليل.", 'en' => "At least two years managing social platforms.\nStrong Arabic writing skills.\nKnowledge of scheduling and analytics tools."],
                'department' => ['ar' => 'التسويق', 'en' => 'Marketing'],
                'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
                'country' => 'EG', 'work_mode' => 'onsite', 'experience_years' => 2,
            ],
            [
                'slug' => 'graphic-designer',
                'title' => ['ar' => 'مصمم جرافيك', 'en' => 'Graphic Designer'],
                'summary' => ['ar' => 'تصمم هويات بصرية ومحتوى للحملات والمنصات الرقمية بجودة تعكس كل علامة تجارية.', 'en' => 'Design visual identities and content for campaigns and digital platforms that reflect each brand.'],
                'responsibilities' => ['ar' => "تصميم محتوى منصات التواصل والحملات الإعلانية.\nالمشاركة في بناء الهويات البصرية للعملاء.\nتجهيز الملفات النهائية للطباعة والنشر.", 'en' => "Design social media and campaign content.\nTake part in building client visual identities.\nPrepare final files for print and publishing."],
                'requirements' => ['ar' => "خبرة لا تقل عن سنتين في التصميم الجرافيكي.\nإتقان Adobe Illustrator وPhotoshop.\nمعرض أعمال يوضح مستواك.", 'en' => "At least two years of graphic design experience.\nStrong Adobe Illustrator and Photoshop skills.\nA portfolio that shows your work."],
                'department' => ['ar' => 'الإبداع', 'en' => 'Creative'],
                'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
                'country' => 'EG', 'work_mode' => 'hybrid', 'experience_years' => 2,
            ],
            [
                'slug' => 'laravel-developer',
                'title' => ['ar' => 'مطور Laravel', 'en' => 'Laravel Developer'],
                'summary' => ['ar' => 'تبني مواقع وأنظمة ويب سريعة وآمنة لعملائنا باستخدام Laravel.', 'en' => 'Build fast, secure websites and web systems for our clients with Laravel.'],
                'responsibilities' => ['ar' => "تطوير المواقع ولوحات التحكم باستخدام Laravel.\nربط الأنظمة بالخدمات الخارجية وواجهات API.\nكتابة اختبارات والحفاظ على جودة الكود.", 'en' => "Develop websites and dashboards with Laravel.\nIntegrate systems with external services and APIs.\nWrite tests and keep the code quality high."],
                'requirements' => ['ar' => "خبرة لا تقل عن ثلاث سنوات في PHP وLaravel.\nمعرفة جيدة بقواعد بيانات MySQL.\nخبرة في Git والعمل ضمن فريق.", 'en' => "At least three years with PHP and Laravel.\nGood knowledge of MySQL databases.\nExperience with Git and working in a team."],
                'department' => ['ar' => 'التقنية', 'en' => 'Technology'],
                'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
                'country' => 'EG', 'work_mode' => 'hybrid', 'experience_years' => 3,
            ],
        ];

        foreach ($samples as $i => $s) {
            DB::table('vacancies')->insert([
                'slug' => $s['slug'],
                'title' => $this->json($s['title']),
                'summary' => $this->json($s['summary']),
                'responsibilities' => $this->json($s['responsibilities']),
                'requirements' => $this->json($s['requirements']),
                'department' => $this->json($s['department']),
                'location' => $this->json($s['location']),
                'country' => $s['country'],
                'employment_type' => 'full_time',
                'work_mode' => $s['work_mode'],
                'experience_years' => $s['experience_years'],
                'status' => 'draft',
                'published_at' => $now,
                'is_active' => true,
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('pages')->where('key', 'jobs')->delete();
    }
};
