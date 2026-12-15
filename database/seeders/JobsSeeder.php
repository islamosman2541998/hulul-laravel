<?php

namespace Database\Seeders;

use App\Models\Vacancy;
use Illuminate\Database\Seeder;

/**
 * Two published positions: Sales Executive and Social Media Specialist.
 * Run on the server: php artisan db:seed --class=JobsSeeder --force
 *
 * Safe to run again: a missing position is created, a draft one (like the example added by the
 * jobs migration) is filled and published, and a position already published is left as it is,
 * so edits made from the dashboard are never overwritten.
 */
class JobsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::positions() as $i => $data) {
            $job = Vacancy::withTrashed()->firstOrNew(['slug' => $data['slug']]);
            if ($job->exists && ! $job->trashed() && $job->status->value !== 'draft') {
                $this->command?->info("Kept (already published): {$data['slug']}");

                continue;
            }

            $job->fill($data + [
                'country' => 'EG',
                'employment_type' => 'full_time',
                'work_mode' => 'onsite',
                'status' => 'published',
                'published_at' => now(),
                'is_active' => true,
                'sort_order' => $i + 1,
            ]);
            $job->deleted_at = null;
            $job->save();
            $this->command?->info("Published: {$data['slug']}");
        }
    }

    public static function positions(): array
    {
        return [
            [
                'slug' => 'sales-executive',
                'title' => ['ar' => 'أخصائي مبيعات', 'en' => 'Sales Executive'],
                'summary' => [
                    'ar' => 'تبني علاقات مع الشركات وأصحاب الأعمال، وتعرض خدمات حلول التسويقية والتقنية، وتحوّل الفرص إلى عقود.',
                    'en' => 'Build relationships with companies and business owners, present Hulul\'s marketing and technology services, and turn opportunities into contracts.',
                ],
                'responsibilities' => [
                    'ar' => implode("\n", [
                        'البحث عن عملاء جدد من الشركات وأصحاب الأعمال والتواصل معهم.',
                        'فهم احتياجات العميل وترشيح الخدمات المناسبة بالتنسيق مع فرق التسويق والتقنية.',
                        'إعداد العروض وعروض الأسعار ومتابعتها حتى توقيع العقد.',
                        'متابعة العملاء الحاليين لبناء علاقات طويلة الأمد وفتح فرص جديدة معهم.',
                        'تحديث بيانات العملاء والفرص في نظام CRM وإعداد تقارير دورية.',
                    ]),
                    'en' => implode("\n", [
                        'Find and reach new clients among companies and business owners.',
                        'Understand each client\'s needs and suggest the right services with the marketing and technology teams.',
                        'Prepare proposals and quotations and follow them up until the contract is signed.',
                        'Follow up with current clients to build long-term relationships and new opportunities.',
                        'Keep client and opportunity data up to date in the CRM and prepare regular reports.',
                    ]),
                ],
                'requirements' => [
                    'ar' => implode("\n", [
                        'خبرة لا تقل عن سنتين في المبيعات، ويفضل في وكالات التسويق أو الخدمات الرقمية.',
                        'مهارات قوية في التواصل والإقناع والتفاوض.',
                        'فهم جيد للتسويق الرقمي وخدماته.',
                        'القدرة على العمل بأهداف شهرية واضحة.',
                        'إجادة اللغة الإنجليزية ميزة إضافية.',
                    ]),
                    'en' => implode("\n", [
                        'At least two years in sales, preferably at a marketing agency or in digital services.',
                        'Strong communication, persuasion and negotiation skills.',
                        'A good understanding of digital marketing and its services.',
                        'Comfortable working towards clear monthly targets.',
                        'Good English is a plus.',
                    ]),
                ],
                'benefits' => [
                    'ar' => implode("\n", [
                        'راتب ثابت وعمولة على المبيعات.',
                        'تدريب مستمر على خدمات حلول وأساليب البيع.',
                        'العمل مع علامات تجارية في مصر والسعودية.',
                    ]),
                    'en' => implode("\n", [
                        'A base salary plus commission on sales.',
                        'Ongoing training on Hulul\'s services and sales methods.',
                        'Work with brands across Egypt and Saudi Arabia.',
                    ]),
                ],
                'department' => ['ar' => 'المبيعات', 'en' => 'Sales'],
                'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
                'salary' => ['ar' => 'راتب ثابت + عمولة', 'en' => 'Base salary + commission'],
                'experience_years' => 2,
                'seo_title' => ['ar' => 'وظيفة أخصائي مبيعات في القاهرة | حلول', 'en' => 'Sales Executive Job in Cairo | Hulul'],
                'seo_description' => [
                    'ar' => 'انضم إلى حلول كأخصائي مبيعات في القاهرة: تبني علاقات مع الشركات وتعرض خدماتنا التسويقية والتقنية مقابل راتب ثابت وعمولة.',
                    'en' => 'Join Hulul as a Sales Executive in Cairo: build relationships with companies and sell our marketing and technology services for a base salary plus commission.',
                ],
            ],
            [
                'slug' => 'social-media-specialist',
                'title' => ['ar' => 'أخصائي إدارة منصات التواصل الاجتماعي', 'en' => 'Social Media Specialist'],
                'summary' => [
                    'ar' => 'تخطط لمحتوى العلامات التجارية على منصات التواصل وتديره، وتتابع الأداء وتحوّل الأرقام إلى قرارات.',
                    'en' => 'Plan and run brand content across social platforms, follow performance and turn numbers into decisions.',
                ],
                'responsibilities' => [
                    'ar' => implode("\n", [
                        'إعداد خطط المحتوى الشهرية لمنصات التواصل بالتنسيق مع فريق الإبداع.',
                        'كتابة المنشورات وإدارة الحسابات ونشر المحتوى يوميًا.',
                        'التفاعل مع الجمهور والرد على الرسائل والتعليقات.',
                        'متابعة مؤشرات الأداء وإعداد تقارير دورية بالتوصيات.',
                        'متابعة الاتجاهات الجديدة على المنصات واقتراح أفكار مبتكرة.',
                    ]),
                    'en' => implode("\n", [
                        'Prepare monthly social media content plans with the creative team.',
                        'Write posts, manage accounts and publish content every day.',
                        'Engage with the audience and reply to messages and comments.',
                        'Track performance and prepare regular reports with recommendations.',
                        'Follow platform trends and suggest fresh ideas.',
                    ]),
                ],
                'requirements' => [
                    'ar' => implode("\n", [
                        'خبرة لا تقل عن سنتين في إدارة منصات التواصل الاجتماعي.',
                        'مهارة قوية في الكتابة باللغة العربية، والإنجليزية ميزة إضافية.',
                        'معرفة بأدوات Meta Business Suite وأدوات الجدولة والتحليل.',
                        'فهم لطبيعة كل منصة وجمهورها.',
                        'نماذج من حسابات أو حملات أدرتها سابقًا.',
                    ]),
                    'en' => implode("\n", [
                        'At least two years managing social media platforms.',
                        'Strong Arabic writing skills; English is a plus.',
                        'Knowledge of Meta Business Suite and scheduling and analytics tools.',
                        'An understanding of each platform and its audience.',
                        'Examples of accounts or campaigns you have managed.',
                    ]),
                ],
                'benefits' => [
                    'ar' => implode("\n", [
                        'العمل على علامات تجارية متنوعة في مصر والسعودية.',
                        'فريق إبداعي يدعمك في التصميم والمحتوى.',
                        'تدريب وتطوير مستمر.',
                    ]),
                    'en' => implode("\n", [
                        'Work on varied brands across Egypt and Saudi Arabia.',
                        'A creative team that supports you with design and content.',
                        'Ongoing training and development.',
                    ]),
                ],
                'department' => ['ar' => 'التسويق', 'en' => 'Marketing'],
                'location' => ['ar' => 'القاهرة', 'en' => 'Cairo'],
                'experience_years' => 2,
                'seo_title' => ['ar' => 'وظيفة أخصائي سوشيال ميديا في القاهرة | حلول', 'en' => 'Social Media Specialist Job in Cairo | Hulul'],
                'seo_description' => [
                    'ar' => 'انضم إلى حلول كأخصائي إدارة منصات التواصل الاجتماعي في القاهرة: تخطط للمحتوى وتديره وتتابع الأداء لعلامات تجارية في مصر والسعودية.',
                    'en' => 'Join Hulul as a Social Media Specialist in Cairo: plan and run content and track performance for brands across Egypt and Saudi Arabia.',
                ],
            ],
        ];
    }
}
