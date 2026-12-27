<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Home 2027 (designer brief): six new sections with their texts in Arabic and English, and the brief's section order.
 * Mission after the hero; who we serve after the numbers; success stories and ad numbers after the work; why Hulul and
 * ways to work together after the clients, before the FAQ and the call to action. Show/hide of existing sections is kept.
 */
return new class extends SettingsMigration
{
    /** the brief's order; the testimonials (not in the brief) follow the client logos */
    private const ORDER = ['mission', 'about', 'audiences', 'services', 'work', 'success', 'ads', 'clients', 'testi', 'why', 'engage', 'faq', 'cta'];

    public function up(): void
    {
        foreach (self::content() as $key => $value) {
            $this->migrator->add('home.'.$key, $value);
        }

        $this->migrator->update('home.sections', function ($sections) {
            $byKey = array_column(json_decode(json_encode($sections), true), null, 'key');
            $ordered = array_map(fn (string $key) => $byKey[$key] ?? ['key' => $key, 'visible' => true], self::ORDER);
            // a section added later than this list keeps its place at the end
            foreach ($byKey as $key => $section) {
                if (! in_array($key, self::ORDER, true)) {
                    $ordered[] = $section;
                }
            }

            return $ordered;
        });
    }

    /** @return array<string, array<string, mixed>> */
    public static function content(): array
    {
        $t = fn (string $ar, string $en) => ['ar' => $ar, 'en' => $en];

        return [
            'mission' => [
                'eyebrow' => $t('رسالتنا', 'Our mission'),
                'words' => [$t('نفهم', 'Understand'), $t('نخطط', 'Plan'), $t('ننفذ', 'Execute')],
                'text' => $t(
                    "النمو لا يبدأ بإعلان. يبدأ بفهم حقيقي للنشاط والسوق والجمهور.\nلذلك نبدأ بالاستماع والتحليل ثم نضع الاستراتيجية ونجمع لها الإبداع والتقنية والتنفيذ.",
                    "Growth doesn't start with an ad. It starts with a real understanding of the business, the market and the audience.\nThat's why we start by listening and analysing, then set the strategy and bring creativity, technology and execution together behind it.",
                ),
                'tagline' => $t('شريكك في النمو. من الاستراتيجية إلى التنفيذ.', 'Your growth partner. From strategy to execution.'),
            ],
            'audiences' => [
                'eyebrow' => $t('من نخدم', 'Who we serve'),
                'title' => $t('حلول مرنة تناسب كل نشاط ومرحلة نمو.', 'Flexible solutions for every business and every stage of growth.'),
                'items' => [
                    ['tag' => 'LEAD', 'title' => $t('الشركات والمؤسسات', 'Companies & institutions'), 'text' => $t('حضور مؤسسي أقوى وحلول استراتيجية وتقنية متكاملة.', 'A stronger corporate presence, with integrated strategic and technical solutions.')],
                    ['tag' => 'BUILD · GROW', 'title' => $t('العلامات التجارية والمتاجر', 'Brands & online stores'), 'text' => $t('عملاء جدد باستمرار وتحسين الحملات وتجربة شراء أفضل.', 'A steady flow of new customers, better campaigns and a better buying experience.')],
                    ['tag' => 'START', 'title' => $t('المشروعات الناشئة', 'Startups'), 'text' => $t('هوية واضحة وحضور رقمي وانطلاقة بخطة وخطوات عملية.', 'A clear identity, a digital presence and a launch built on a plan and practical steps.')],
                    ['tag' => 'WHITE LABEL', 'title' => $t('الوكالات وشركات الخدمات', 'Agencies & service companies'), 'text' => $t('فريق تنفيذ متخصص بنظام White Label مع الحفاظ على سرية العلاقة مع العميل.', 'A specialised delivery team working White Label, keeping your relationship with your client confidential.')],
                ],
                'note' => $t('مهما كانت نقطة البداية نساعدك في تحديد خطوتك القادمة.', "Wherever you're starting from, we'll help you define your next step."),
            ],
            'success' => [
                'eyebrow' => $t('قصص نجاح عملائنا', 'Client success stories'),
                'title' => $t('العمل الجيد لا يقاس بالمخرجات وحدها... بل بأثرها.', "Good work isn't measured by its deliverables alone… but by its impact."),
                'text' => $t('قصص حقيقية لعملاء نموا معنا في مصر والسعودية. أخفينا الأسماء حفاظا على خصوصية شركائنا.', "Real stories of clients who grew with us in Egypt and Saudi Arabia. We've left out the names to protect our partners' privacy."),
                'items' => [
                    ['stat' => '+3M', 'stat_label' => $t('ريال تبرعات شهرية', 'SAR in monthly donations'), 'title' => $t('من صفحة واحدة إلى منصة تبرعات بالملايين', 'From a single page to a donations platform raising millions'), 'sector' => $t('قطاع خيري', 'Charity sector'), 'period' => $t('شراكة منذ 2018', 'Partners since 2018')],
                    ['stat' => '100%', 'stat_label' => $t('من الوحدات بيعت', 'of the units sold'), 'title' => $t('من أول مشروع عقاري إلى بيع وحداته بالكامل', 'From a first real-estate project to selling every unit'), 'sector' => $t('تطوير عقاري', 'Real-estate development'), 'period' => $t('شراكة منذ 2021', 'Partners since 2021')],
                    ['stat' => '5x', 'stat_label' => $t('حجوزات', 'bookings'), 'title' => $t('من 30 إلى أكثر من 150 حجزا يوميا', 'From 30 to more than 150 bookings a day'), 'sector' => $t('قطاع طبي', 'Healthcare sector'), 'period' => $t('شراكة منذ 2019', 'Partners since 2019')],
                    ['stat' => '+4', 'stat_label' => $t('مراكز', 'centres'), 'title' => $t('من حضور رقمي ضعيف إلى افتتاح 4 مراكز جديدة', 'From a weak digital presence to opening 4 new centres'), 'sector' => $t('خدمات السيارات', 'Car services'), 'period' => $t('سنة ونصف من التعاون', 'A year and a half of partnership')],
                ],
                'button' => $t('شوف كل قصص النجاح', 'See all success stories'),
                'url' => null,
            ],
            'ads' => [
                'eyebrow' => $t('أرقام حملاتنا الإعلانية', 'Our ad campaigns in numbers'),
                'title' => $t('حملات أدارها فريقنا... بالأرقام.', 'Campaigns run by our team… in numbers.'),
                'items' => [
                    ['prefix' => '+', 'value' => '3', 'suffix' => 'M$', 'label' => $t('إنفاق إعلاني على سناب شات', 'ad spend on Snapchat')],
                    ['prefix' => '+', 'value' => '21', 'suffix' => 'M$', 'label' => $t('قيمة مشتريات منسوبة للحملات', 'in purchases attributed to the campaigns')],
                    ['prefix' => '~', 'value' => '7', 'suffix' => 'x', 'label' => $t('متوسط العائد على سناب شات', 'average return on Snapchat')],
                    ['prefix' => '+', 'value' => '400', 'suffix' => 'K', 'label' => $t('عملية شراء على سناب شات', 'purchases on Snapchat')],
                    ['prefix' => '', 'value' => '34200', 'suffix' => '', 'label' => $t('عملية شراء على ميتا لمتاجر مصرية', 'purchases on Meta for Egyptian stores')],
                    ['prefix' => '', 'value' => '10.3', 'suffix' => 'M', 'label' => $t('جنيه مبيعات من حملات ميتا', 'EGP in sales from Meta campaigns')],
                ],
                'note' => $t('الأرقام من لوحات المنصات الإعلانية حسب نموذج الإسناد في كل منصة.', "Figures from the ad platforms' dashboards, based on each platform's attribution model."),
            ],
            'why' => [
                'eyebrow' => $t('لماذا حلول', 'Why Hulul'),
                'title' => $t('شريك يرى الصورة كاملة... من الفكرة إلى النتيجة.', 'A partner who sees the whole picture… from idea to result.'),
                'items' => [
                    ['icon' => 'globe', 'title' => $t('خبرة في سوقين', 'Experience in two markets'), 'text' => $t('فهم لطبيعة الجمهور واحتياجات الأعمال في مصر والسعودية.', 'An understanding of the audience and of business needs in Egypt and Saudi Arabia.')],
                    ['icon' => 'team', 'title' => $t('فريق متكامل يلبي احتياجاتك', 'One complete team for your needs'), 'text' => $t('استراتيجية وتسويق وتصميم وإنتاج وتقنية بفريق واحد يفهم مشروعك.', 'Strategy, marketing, design, production and technology, from one team that understands your project.')],
                    ['icon' => 'search', 'title' => $t('نفهم قبل أن نسوق', 'We understand before we market'), 'text' => $t('نحلل السوق والمنافسين والجمهور قبل أي خطوة تنفيذ.', 'We analyse the market, the competitors and the audience before any step of execution.')],
                    ['icon' => 'steps', 'title' => $t('تنفيذ منظم', 'Organised execution'), 'text' => $t('نطاق عمل واضح ومسؤوليات ومراحل محددة من البداية.', 'A clear scope of work, responsibilities and phases defined from the start.')],
                    ['icon' => 'chart', 'title' => $t('قرارات مبنية على البيانات', 'Data-driven decisions'), 'text' => $t('نقيس الأداء ونحلل النتائج بلا وعود مبالغ فيها.', 'We measure performance and analyse results, with no exaggerated promises.')],
                    ['icon' => 'sliders', 'title' => $t('مرونة في التنفيذ', 'Flexible execution'), 'text' => $t('نختار طريقة التنفيذ وحجم الفريق المناسب لكل مشروع.', 'We choose the way of working and the team size that suit each project.')],
                ],
            ],
            'engage' => [
                'eyebrow' => $t('طرق التعاون وكيف نعمل', 'How we work with you'),
                'title' => $t('نموذج تعاون يناسبك... ومنهجية واضحة للتنفيذ.', 'A way of working together that suits you… and a clear method of execution.'),
                'models_title' => $t('طرق التعاون', 'Ways to work together'),
                'models' => [
                    ['title' => $t('تعاون مستمر', 'Ongoing partnership'), 'text' => $t('إدارة متواصلة للتسويق أو المحتوى أو التقنية بالمدة التي تناسبك.', 'Continuous management of your marketing, content or technology, for as long as suits you.')],
                    ['title' => $t('مشروع محدد', 'Defined project'), 'text' => $t('هدف واضح بنطاق ومدة متفق عليها.', 'A clear goal with an agreed scope and timeline.')],
                    ['title' => $t('فريق تنفيذ مخصص', 'Dedicated delivery team'), 'text' => $t('دعم مستمر للوكالات والشركات بنظام White Label.', 'Ongoing White Label support for agencies and companies.')],
                    ['title' => $t('استشارة وتدريب', 'Consulting & training'), 'text' => $t('تشخيص التحديات وتطوير فريقك الداخلي.', 'Diagnosing challenges and developing your in-house team.')],
                ],
                'steps_title' => $t('كيف نعمل؟', 'How do we work?'),
                'steps' => [
                    ['title' => $t('نفهم', 'Understand'), 'text' => $t('نشاطك وأهدافك وتحدياتك وجمهورك.', 'Your business, goals, challenges and audience.')],
                    ['title' => $t('نخطط', 'Plan'), 'text' => $t('النطاق والقنوات والجدول ومؤشرات النجاح.', 'The scope, channels, timeline and indicators of success.')],
                    ['title' => $t('ننفذ', 'Execute'), 'text' => $t('بخطة ومخرجات ومواعيد متفق عليها.', 'With an agreed plan, deliverables and deadlines.')],
                    ['title' => $t('نقيس ونطور', 'Measure & improve'), 'text' => $t('نشارك النتائج ونقترح التحسين.', 'We share the results and suggest improvements.')],
                ],
                'button' => $t('اطلب عرض سعر', 'Request a quote'),
                'url' => null,
            ],
        ];
    }
};
