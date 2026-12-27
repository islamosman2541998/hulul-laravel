<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Settings\BrandingSettings;
use App\Settings\SeoSettings;
use App\Settings\TrackingSettings;
use App\Support\Favicons;
use App\Support\Front;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * SEO data for the whole site, plus the ad platform IDs from .env.
 *
 *   php artisan db:seed --class=SeoSeeder --force
 *
 * - Search titles and descriptions (Arabic and English) for the home page, every fixed page, service, work,
 *   article and blog category, matched by key or slug (items that are not listed are left alone).
 * - By default only EMPTY fields are filled, so anything written in the dashboard is kept.
 *   SEO_SEED_FORCE=true in .env replaces them with the texts below.
 * - Ad platforms, verification codes and the cookie banner come from .env through config/seo_seed.php
 *   (see .env.example); a platform whose ID is missing is left as it is, an invalid ID is skipped with a warning.
 * - Brand files from database/data/branding: the app icon (every favicon size is made from it), the default
 *   share image, and a share image for every fixed page and blog category (only where none is set yet,
 *   unless SEO_SEED_FORCE=true).
 */
class SeoSeeder extends Seeder
{
    private bool $force = false;

    private int $filled = 0;

    public function run(): void
    {
        $this->force = (bool) config('seo_seed.force');

        $this->items(Page::class, 'key', self::pages());
        $this->items(Service::class, 'slug', self::services());
        $this->items(Project::class, 'slug', self::projects());
        $this->items(Post::class, 'slug', self::posts());
        $this->items(Category::class, 'slug', self::categories());
        $this->settings();
        $this->tracking();
        $this->branding();

        $this->command?->info("SEO: {$this->filled} fields filled".($this->force ? ' (SEO_SEED_FORCE: existing texts replaced)' : ' (empty fields only)').'.');
    }

    /** @param  class-string<Model>  $model */
    private function items(string $model, string $key, array $data): void
    {
        foreach ($data as $id => [$title, $description]) {
            $item = $model::query()->where($key, $id)->first();
            if (! $item) {
                continue;
            }
            $changed = false;
            foreach (['seo_title' => $title, 'seo_description' => $description] as $field => $texts) {
                foreach ($texts as $locale => $text) {
                    if ($this->force || blank($item->getTranslation($field, $locale, false))) {
                        $item->setTranslation($field, $locale, $text);
                        $changed = true;
                        $this->filled++;
                    }
                }
            }
            if ($changed) {
                $item->save();
            }
        }
    }

    private function settings(): void
    {
        $s = app(SeoSettings::class);
        $fill = function (string $field, mixed $value) use ($s) {
            $current = $s->{$field};
            $empty = is_array($current) ? collect($current)->filter(fn ($v) => filled($v))->isEmpty() : blank($current);
            if ($this->force || $empty) {
                $s->{$field} = $value;
                $this->filled++;
            }
        };

        $fill('home_title', [
            'ar' => 'حلول | شركة تسويق إلكتروني وتصميم مواقع في مصر والسعودية',
            'en' => 'Hulul | Digital Marketing & Web Design Agency, Egypt & KSA',
        ]);
        $fill('home_description', [
            'ar' => 'حلول شركة تسويق إلكتروني وبرمجة في مصر والسعودية: إدارة السوشيال ميديا والإعلانات الممولة، تصميم المواقع والتطبيقات، الهوية البصرية وإنتاج المحتوى.',
            'en' => 'Hulul is a digital marketing and software agency in Egypt and Saudi Arabia: social media, paid ads, websites and apps, brand identity and content production.',
        ]);
        $fill('default_description', [
            'ar' => 'حلول وكالة تسويق وإبداع وتقنية بين مصر والسعودية منذ 2018: استراتيجية، هوية تجارية، تسويق رقمي، محتوى، مواقع وتطبيقات.',
            'en' => 'Hulul is a marketing, creative and technology agency across Egypt and Saudi Arabia since 2018: strategy, branding, digital marketing, content, websites and apps.',
        ]);
        $fill('site_name', ['ar' => 'حلول', 'en' => 'Hulul']);
        $fill('alternate_name', 'Hulul EG');
        $fill('org_name', ['ar' => 'حلول', 'en' => 'Hulul Media Agency']);
        $fill('llms_txt', self::llms());

        // codes from Google Search Console, Bing Webmaster Tools and Yandex, when given
        foreach ((array) config('seo_seed.verification') as $field => $code) {
            if (filled($code)) {
                $s->{$field} = trim((string) $code);
            }
        }

        // tells Bing/Yandex about new and changed pages right away (it never runs on local or testing)
        $s->indexnow_enabled = (bool) config('seo_seed.indexnow', true);
        $s->save();
    }

    private function tracking(): void
    {
        $t = app(TrackingSettings::class);
        $platforms = $t->platforms;
        foreach ((array) config('seo_seed.platforms') as $platform => $id) {
            $id = trim((string) $id);
            if ($id === '' || ! isset(TrackingSettings::PATTERNS[$platform])) {
                continue;
            }
            if (! preg_match('/'.TrackingSettings::PATTERNS[$platform].'/', $id)) {
                $this->command?->warn("\"{$id}\" is not a valid {$platform} ID, skipped.");

                continue;
            }
            $platforms[$platform] = ['enabled' => true, 'id' => $id];
        }
        $t->platforms = $platforms;

        foreach ((array) config('seo_seed.events') as $field => $value) {
            if (filled($value)) {
                $t->{$field} = trim((string) $value);
            }
        }
        $banner = config('seo_seed.cookie_banner');
        if ($banner !== null && $banner !== '') {
            $t->cookie_banner_enabled = filter_var($banner, FILTER_VALIDATE_BOOL);
        }
        $t->save();
    }

    /** App icon, default share image and the share images of the fixed pages and blog categories. */
    private function branding(): void
    {
        $dir = database_path('data/branding');
        $disk = Storage::disk('public');
        $b = app(BrandingSettings::class);
        $iconChanged = false;
        foreach (['favicon' => 'icon.png', 'default_og' => 'og-default.jpg'] as $field => $file) {
            $missing = blank($b->{$field}) || ! (str_starts_with($b->{$field}, 'http') || $disk->exists($b->{$field}));
            if (($this->force || $missing) && is_file("{$dir}/{$file}")) {
                $disk->put("branding/{$file}", file_get_contents("{$dir}/{$file}"));
                $b->{$field} = "branding/{$file}";
                $this->filled++;
                $iconChanged = $iconChanged || $field === 'favicon';
            }
        }
        $b->save();
        if ($iconChanged || ! Favicons::exists()) {
            Favicons::generate();
        }

        $images = [
            Page::class => ['key', Page::KEYS, 'og-%s.jpg'],
            Category::class => ['slug', array_keys(self::categories()), 'og-cat-%s.jpg'],
        ];
        foreach ($images as $model => [$key, $ids, $pattern]) {
            foreach ($model::query()->whereIn($key, $ids)->get() as $item) {
                $file = $dir.'/'.sprintf($pattern, $item->{$key});
                if (is_file($file) && ($this->force || ! $item->getFirstMedia('og'))) {
                    $item->addMedia($file)->preservingOriginal()->usingFileName(basename($file))->toMediaCollection('og');
                    $this->filled++;
                }
            }
        }
    }

    /** /llms.txt: a short guide to the site for AI assistants, with links to the main pages. */
    private static function llms(): string
    {
        $lines = [
            '# Hulul (حلول)',
            '',
            '> Hulul is a marketing, creative and technology agency working across Egypt and Saudi Arabia since 2018, with an office in each. The site is in Arabic (/ar) and English (/).',
            '',
            '## Main pages',
            '- [About Hulul]('.Front::url('about', 'en').')',
            '- [Services]('.Front::url('services', 'en').')',
            '- [Work]('.Front::url('work', 'en').')',
            '- [Client success stories]('.Front::url('success-stories', 'en').')',
            '- [Blog]('.Front::url('blog', 'en').')',
            '- [Contact]('.Front::url('contact', 'en').')',
            '- [Start a project]('.Front::url('start-project', 'en').')',
            '- [Careers]('.Front::url('jobs', 'en').')',
            '',
            '## Services',
        ];
        foreach (Service::query()->where('is_active', true)->orderBy('sort_order')->get() as $service) {
            $lines[] = '- ['.$service->getTranslation('name', 'en').']('.Front::url('services/'.$service->slug, 'en').')';
        }
        $lines[] = '';
        $lines[] = '## Arabic';
        $lines[] = '- [الصفحة الرئيسية]('.Front::url('', 'ar').')';

        return implode("\n", $lines)."\n";
    }

    /** key => [[ar, en] title, [ar, en] description] */
    public static function pages(): array
    {
        return [
            'about' => [
                ['ar' => 'من نحن: وكالة تسويق وإبداع وتقنية | حلول', 'en' => 'About Us | Hulul Marketing & Creative Agency'],
                ['ar' => 'منذ 2018 بين مصر والسعودية، نجمع الخبرة التسويقية والإبداعية والتقنية تحت رؤية واحدة لنساعد علامتك على النمو بثبات وثقة.', 'en' => 'Since 2018 across Egypt and Saudi Arabia, bringing marketing, creative and technical expertise together under one vision to help your brand grow.'],
            ],
            'services' => [
                ['ar' => 'خدماتنا في التسويق والهوية والمواقع والتطبيقات | حلول', 'en' => 'Our Services: Marketing, Branding, Web & Apps | Hulul'],
                ['ar' => 'عشر خدمات متكاملة تبدأ من الاستراتيجية والهوية التجارية وتمتد إلى التسويق الرقمي والمحتوى والمواقع والتطبيقات وأنظمة إدارة علاقات العملاء.', 'en' => 'Ten integrated services, from strategy and branding to digital marketing, content, websites, apps and CRM systems, all delivered by one team.'],
            ],
            'work' => [
                ['ar' => 'أعمالنا ومشاريعنا | حلول', 'en' => 'Our Work & Projects | Hulul'],
                ['ar' => 'نماذج من مشاريع حلول وحملاتها في الهوية التجارية والتسويق الرقمي وتصميمات منصات التواصل وصناعة المحتوى وتطوير المواقع والتطبيقات.', 'en' => 'A selection of Hulul projects and campaigns in branding, digital marketing, social media design, content production, websites and apps.'],
            ],
            'blog' => [
                ['ar' => 'مدونة حلول: نصائح في التسويق والهوية والمحتوى', 'en' => 'Hulul Blog: Marketing, Branding & Content Tips'],
                ['ar' => 'مقالات ونصائح عملية من فريق حلول عن الاستراتيجية التسويقية والهوية التجارية والتسويق الرقمي والمحتوى والمواقع والذكاء الاصطناعي.', 'en' => 'Practical articles and advice from the Hulul team on marketing strategy, branding, digital marketing, content, websites and AI.'],
            ],
            'contact' => [
                ['ar' => 'تواصل معنا | حلول مصر والسعودية', 'en' => 'Contact Us | Hulul Egypt & Saudi Arabia'],
                ['ar' => 'تواصل مع فريق حلول في مصر والسعودية عبر الهاتف أو البريد الإلكتروني أو WhatsApp أو نموذج التواصل، وابدأ مشروعك القادم معنا.', 'en' => 'Contact the Hulul team in Egypt and Saudi Arabia by phone, email, WhatsApp or the contact form, and start your next project with us.'],
            ],
            'start' => [
                ['ar' => 'ابدأ مشروعك معنا | حلول', 'en' => 'Start Your Project | Hulul'],
                ['ar' => 'أخبرنا عن شركتك والخدمات التي تحتاجها وتفاصيل مشروعك، وسيتواصل معك فريق حلول بخطة واضحة ومقترح يناسب أهدافك.', 'en' => 'Tell us about your company, the services you need and your project details, and the Hulul team will get back to you with a clear plan and proposal.'],
            ],
            'privacy' => [
                ['ar' => 'سياسة الخصوصية | حلول', 'en' => 'Privacy Policy | Hulul'],
                ['ar' => 'تعرّف على كيفية جمع حلول لبياناتك الشخصية واستخدامها وحمايتها عند استخدامك للموقع أو تواصلك معنا، وكيف يمكنك التواصل معنا بشأنها.', 'en' => 'Learn how Hulul collects, uses and protects your personal data when you use the website or contact us, and how to reach us about it.'],
            ],
            'jobs' => [
                ['ar' => 'الوظائف في حلول | انضم إلى فريقنا في مصر والسعودية', 'en' => 'Careers at Hulul | Join Our Team in Egypt & Saudi Arabia'],
                ['ar' => 'تصفح الوظائف المتاحة في حلول في التسويق والإبداع والتقنية، وقدّم طلبك أو أرسل سيرتك الذاتية للانضمام إلى فريقنا في مصر والسعودية.', 'en' => 'Browse open positions at Hulul in marketing, creative and technology, and apply or send your CV to join our team in Egypt and Saudi Arabia.'],
            ],
            'terms' => [
                ['ar' => 'الشروط والأحكام | حلول', 'en' => 'Terms & Conditions | Hulul'],
                ['ar' => 'الشروط والأحكام التي تنظم استخدامك لموقع حلول والمحتوى والخدمات المعروضة عليه، يرجى قراءتها قبل استخدام الموقع.', 'en' => 'The terms and conditions that govern your use of the Hulul website and the content and services on it. Please read them before using the site.'],
            ],
        ];
    }

    public static function services(): array
    {
        return [
            'strategy' => [
                ['ar' => 'الاستراتيجية والاستشارات التسويقية | حلول', 'en' => 'Marketing Strategy & Consultancy | Hulul'],
                ['ar' => 'استراتيجية تسويقية مبنية على دراسة السوق والجمهور والمنافسين، تحدد الفرص وأولويات الإنفاق لتتخذ قرارات أذكى وتحقق نموًا مستدامًا.', 'en' => 'A marketing strategy built on market, audience and competitor research that maps opportunities and spending priorities so you make smarter decisions.'],
            ],
            'branding' => [
                ['ar' => 'بناء الهوية التجارية وتصميم الشعار | حلول', 'en' => 'Branding & Brand Identity Design | Hulul'],
                ['ar' => 'نبني هوية تجارية متكاملة تعبّر عن شخصية علامتك: الاسم والشعار والألوان والخطوط ودليل الاستخدام، لتبقى مميزة وسهلة التذكر أمام جمهورك.', 'en' => 'We build complete brand identities that express your personality: name, logo, colours, typography and guidelines, so your brand stands out and stays memorable.'],
            ],
            'digital-marketing' => [
                ['ar' => 'التسويق الرقمي وإدارة الحملات الإعلانية | حلول', 'en' => 'Digital Marketing & Ad Campaigns | Hulul'],
                ['ar' => 'حملات إعلانية مدروسة على جوجل ومنصات التواصل، نستهدف فيها الجمهور المناسب ونتابع الأداء ونحسّن النتائج باستمرار لزيادة العملاء المحتملين.', 'en' => 'Planned ad campaigns on Google and social platforms that reach the right audience, with continuous tracking and optimisation to grow your leads.'],
            ],
            'social-media' => [
                ['ar' => 'إدارة منصات التواصل الاجتماعي | حلول', 'en' => 'Social Media Management | Hulul'],
                ['ar' => 'إدارة متكاملة لحساباتك على منصات التواصل: خطة محتوى شهرية وكتابة وتصميم ونشر وتفاعل مع الجمهور وتقارير أداء واضحة تعكس هوية علامتك.', 'en' => 'End-to-end social media management: a monthly content plan, copywriting, design, publishing, community engagement and clear performance reports.'],
            ],
            'content-production' => [
                ['ar' => 'صناعة المحتوى والإنتاج الإعلامي | حلول', 'en' => 'Content Creation & Media Production | Hulul'],
                ['ar' => 'تصوير فوتوغرافي وفيديوهات إعلانية وموشن جرافيك ومحتوى إبداعي يحكي قصة علامتك ويناسب كل منصة، من الفكرة والسيناريو حتى المونتاج النهائي.', 'en' => 'Photography, promo videos, motion graphics and creative content that tells your brand story and fits every platform, from concept to final edit.'],
            ],
            'web-development' => [
                ['ar' => 'تصميم وتطوير المواقع الإلكترونية | حلول', 'en' => 'Website Design & Development | Hulul'],
                ['ar' => 'مواقع إلكترونية احترافية سريعة ومتجاوبة مع الجوال ومهيأة لمحركات البحث، بتجربة استخدام واضحة تساعد زوارك على التعرف على خدماتك والتواصل معك.', 'en' => 'Professional, fast, mobile-friendly websites built for search engines, with a clear experience that helps visitors understand your services and contact you.'],
            ],
            'apps' => [
                ['ar' => 'تطوير التطبيقات والحلول التقنية | حلول', 'en' => 'App Development & Tech Solutions | Hulul'],
                ['ar' => 'تطبيقات جوال وأنظمة تقنية مصممة لطبيعة عملك، تساعدك على تطوير خدماتك وأتمتة العمليات وإدارة أعمالك بكفاءة أعلى.', 'en' => 'Mobile apps and custom systems designed around your business, helping you improve your services, automate processes and run operations more efficiently.'],
            ],
            'ai-solutions' => [
                ['ar' => 'حلول الذكاء الاصطناعي للأعمال | حلول', 'en' => 'AI Solutions for Business | Hulul'],
                ['ar' => 'نوظف الذكاء الاصطناعي في صناعة الفيديوهات والمحتوى وبناء أدوات ومساعدين أذكياء مخصصين لأعمالك، لتوفير الوقت ورفع جودة تجربة عملائك.', 'en' => 'We use AI to create videos and content and to build custom tools and smart assistants for your business, saving time and improving customer experience.'],
            ],
            'influencer-marketing' => [
                ['ar' => 'التسويق عبر المؤثرين | حلول', 'en' => 'Influencer Marketing | Hulul'],
                ['ar' => 'نختار المؤثرين الأنسب لعلامتك وجمهورك في السعودية والخليج ومصر، ونخطط الحملة وندير التعاون ونقيس النتائج لتعزيز الثقة وتوسيع الانتشار.', 'en' => 'We pick the right influencers for your brand and audience in Saudi Arabia, the Gulf and Egypt, then plan, manage and measure campaigns that build trust.'],
            ],
            'crm' => [
                ['ar' => 'أنظمة إدارة علاقات العملاء CRM | حلول', 'en' => 'CRM Systems & Customer Management | Hulul'],
                ['ar' => 'نطبّق أنظمة CRM تنظّم بيانات عملائك وتتابع رحلة كل عميل من أول تواصل حتى إتمام البيع، مع تقارير تساعد فريق المبيعات على رفع معدلات الإغلاق.', 'en' => 'We set up CRM systems that organise customer data and track each journey from first contact to closed deal, with reports that help your sales team close more.'],
            ],
        ];
    }

    public static function projects(): array
    {
        return [
            'social-media-designs-for-district-4-developments' => [
                ['ar' => 'تصميمات سوشيال ميديا لـ District 4 | حلول', 'en' => 'District 4 Social Media Designs | Hulul'],
                ['ar' => 'تصميمات منشورات سوشيال ميديا لمشروعات District 4 Developments، نفذها فريق حلول بهوية بصرية موحدة تبرز المشروعات وتجذب المهتمين.', 'en' => 'Social media post designs for District 4 Developments projects, created by Hulul with a consistent visual identity that showcases each project.'],
            ],
            'upgrade-your-life-campaign-for-triangle' => [
                ['ar' => 'حملة Upgrade your life لمشروع Triangle | حلول', 'en' => 'Upgrade Your Life Campaign for Triangle | Hulul'],
                ['ar' => 'حملة «Upgrade your life» الإعلانية لمشروع Triangle من District 4 Developments: فكرة إبداعية وتصميمات ورسائل موحدة نفذها فريق حلول.', 'en' => 'The “Upgrade your life” ad campaign for Triangle by District 4 Developments: a creative concept, designs and consistent messaging by Hulul.'],
            ],
            'social-media-designs-for-epd' => [
                ['ar' => 'تصميمات سوشيال ميديا لـ EPD | حلول', 'en' => 'Social Media Designs for EPD | Hulul'],
                ['ar' => 'تصميمات منشورات سوشيال ميديا لشركة EPD Egy Plan Developments، بأسلوب بصري متناسق يعكس هوية الشركة ويعرض مشروعاتها بوضوح.', 'en' => 'Social media post designs for EPD Egy Plan Developments in a consistent visual style that reflects the brand and presents its projects clearly.'],
            ],
            'ad-for-a-clinic-management-system' => [
                ['ar' => 'إعلان لنظام إدارة العيادات | حلول', 'en' => 'Clinic Management System Ad | Hulul'],
                ['ar' => 'تصميم إعلاني لنظام إدارة العيادات يوضّح مزايا النظام برسالة مباشرة وتصميم جذاب، من أعمال فريق حلول في التصميم والتسويق الرقمي.', 'en' => 'An ad design for a clinic management system that presents its features with a direct message and eye-catching visuals, by the Hulul design team.'],
            ],
            'summer-design-for-rest-water' => [
                ['ar' => 'تصميم صيفي لمياه Rest | حلول', 'en' => 'Summer Design for Rest Water | Hulul'],
                ['ar' => 'تصميم إعلاني صيفي لعلامة مياه Rest بألوان منعشة ورسالة بسيطة تناسب الموسم، من أعمال حلول في تصميم إعلانات منصات التواصل.', 'en' => 'A summer ad design for Rest water with fresh colours and a simple seasonal message, part of Hulul’s social media ad design work.'],
            ],
            'branded-calendar-for-tegic' => [
                ['ar' => 'تصميم نتيجة بهوية TEGIC | حلول', 'en' => 'Branded Calendar Design for TEGIC | Hulul'],
                ['ar' => 'تصميم نتيجة سنوية بهوية TEGIC البصرية، تجمع ألوان العلامة وعناصرها المميزة في منتج مطبوع عملي يرافق العملاء طوال العام.', 'en' => 'An annual calendar designed with TEGIC’s visual identity, bringing the brand’s colours and elements into a practical printed piece used all year.'],
            ],
            'brand-identity-and-stationery-for-medlab' => [
                ['ar' => 'هوية بصرية وأدوات مكتبية لـ Medlab | حلول', 'en' => 'Medlab Brand Identity & Stationery | Hulul'],
                ['ar' => 'هوية بصرية متكاملة لـ Medlab مع تصميم الأدوات المكتبية من بطاقات وأوراق رسمية ومطبوعات، بأسلوب احترافي يعكس الثقة والدقة.', 'en' => 'A complete brand identity for Medlab with stationery design, from business cards to letterheads and print, in a style that conveys trust and precision.'],
            ],
            'zakat-awareness-campaign' => [
                ['ar' => 'حملة توعية بالزكاة | حلول', 'en' => 'Zakat Awareness Campaign | Hulul'],
                ['ar' => 'حملة توعوية عن الزكاة بتصميمات ورسائل واضحة تشرح أهميتها وتشجع على أدائها، من أعمال حلول في الحملات والمحتوى الإبداعي.', 'en' => 'An awareness campaign about zakat with clear designs and messages that explain its importance and encourage giving, by Hulul’s campaigns team.'],
            ],
            'ramadan-iftar-project-report' => [
                ['ar' => 'تقرير مشروع إفطار صائم في رمضان | حلول', 'en' => 'Ramadan Iftar Project Report | Hulul'],
                ['ar' => 'تصميم تقرير مشروع إفطار صائم في رمضان يعرض الأرقام والإنجازات بأسلوب بصري واضح وسهل القراءة، من أعمال حلول في التصميم.', 'en' => 'A Ramadan iftar project report design that presents figures and achievements in a clear, easy-to-read visual layout, by the Hulul design team.'],
            ],
            'short-promo-video' => [
                ['ar' => 'فيديو إعلاني قصير | حلول', 'en' => 'Short Promo Video | Hulul'],
                ['ar' => 'فيديو إعلاني قصير يجذب المشاهد من الثواني الأولى ويوصل الرسالة بسرعة، من أعمال حلول في صناعة المحتوى والإنتاج الإعلامي.', 'en' => 'A short promo video that hooks viewers in the first seconds and delivers the message fast, from Hulul’s content and media production work.'],
            ],
            'hulul-identity-on-mugs' => [
                ['ar' => 'تطبيق هوية حلول على الأكواب | حلول', 'en' => 'Hulul Brand Identity on Mugs | Hulul'],
                ['ar' => 'تطبيق هوية حلول البصرية على الأكواب والهدايا الدعائية، مثال على كيف تبقى العلامة حاضرة ومتناسقة في كل تفصيلة.', 'en' => 'Hulul’s visual identity applied to mugs and branded merchandise, showing how a brand stays present and consistent in every detail.'],
            ],
            'hulul-website' => [
                ['ar' => 'موقع حلول الإلكتروني | حلول', 'en' => 'Hulul Website | Hulul Work'],
                ['ar' => 'تصميم وتطوير موقع حلول بالعربية والإنجليزية: تجربة سريعة ومتجاوبة مع لوحة تحكم كاملة وتهيئة لمحركات البحث.', 'en' => 'Design and development of the Hulul website in Arabic and English: fast and responsive, with a full dashboard and search engine optimisation.'],
            ],
            'dalia-el-haggar-florist-website' => [
                ['ar' => 'موقع مشتل داليا الحجار | حلول', 'en' => 'Dalia El-Haggar Florist Website | Hulul'],
                ['ar' => 'تصميم وتطوير موقع مشتل داليا الحجار لعرض النباتات والخدمات بأسلوب جذاب وسهل التصفح على الجوال، يساعد العملاء على التواصل بسهولة.', 'en' => 'Design and development of the Dalia El-Haggar Florist website, presenting plants and services in an attractive, mobile-friendly layout.'],
            ],
        ];
    }

    public static function posts(): array
    {
        return [
            'strategy-before-campaign' => [
                ['ar' => 'لماذا تأتي الاستراتيجية التسويقية قبل أول حملة؟', 'en' => 'Why Strategy Comes Before Your First Campaign | Hulul'],
                ['ar' => 'الحملة بلا استراتيجية تشبه السفر بلا خريطة. تعرّف على دور الاستراتيجية في تحديد الجمهور والرسالة والميزانية قبل إطلاق أول حملة.', 'en' => 'A campaign without a strategy is like travelling without a map. Learn how strategy sets your audience, message and budget before the first campaign.'],
            ],
            'brand-identity-more-than-logo' => [
                ['ar' => 'الهوية التجارية أكبر من الشعار: 5 عناصر تصنع الفرق', 'en' => 'Brand Identity Is More Than a Logo: 5 Key Elements'],
                ['ar' => 'الشعار أول ما يراه العميل، لكن الهوية هي ما يتذكره. تعرّف على خمسة عناصر تبني علامة تجارية متماسكة يسهل تمييزها وتذكرها.', 'en' => 'The logo is what customers see first, but the identity is what they remember. Here are five elements that build a consistent, memorable brand.'],
            ],
            'monthly-social-media-plan' => [
                ['ar' => 'كيف تبني خطة محتوى شهرية لمنصات التواصل؟', 'en' => 'How to Build a Monthly Social Media Content Plan'],
                ['ar' => 'النشر العشوائي يستهلك الوقت ولا يبني جمهورًا. خطوات عملية لبناء خطة محتوى شهرية واضحة تحقق الاستمرارية وتحسّن نتائج منصات التواصل.', 'en' => 'Random posting eats time without building an audience. Practical steps to build a clear monthly content plan that keeps you consistent and improves results.'],
            ],
            'first-three-seconds-short-video' => [
                ['ar' => 'أول 3 ثوانٍ: كيف تشد المشاهد في الفيديو القصير؟', 'en' => 'The First 3 Seconds: Hooking Viewers in Short Videos'],
                ['ar' => 'في الفيديوهات القصيرة يقرر المشاهد بسرعة: يتوقف أو يكمل التمرير. أساليب عملية تزيد فرص توقفه ومشاهدته للفيديو حتى النهاية.', 'en' => 'In short videos viewers decide fast: stop or keep scrolling. Practical techniques that improve the odds they stop and watch your video to the end.'],
            ],
            'website-launch-checklist' => [
                ['ar' => 'قائمة فحص قبل إطلاق موقعك: 8 أشياء لا تتجاهلها', 'en' => 'Website Launch Checklist: 8 Things Not to Skip | Hulul'],
                ['ar' => 'الإطلاق ليس نهاية المشروع لكنه لحظة مهمة. قائمة من 8 نقاط تراجعها قبل إطلاق موقعك ليبدأ بداية قوية في السرعة والظهور وتجربة الزائر.', 'en' => 'Launch is not the end of the project, but it matters. An 8-point checklist to review before going live so your website starts strong.'],
            ],
            'ai-customer-service-human-touch' => [
                ['ar' => 'الذكاء الاصطناعي في خدمة العملاء مع لمسة بشرية', 'en' => 'AI in Customer Service Without Losing the Human Touch'],
                ['ar' => 'الذكاء الاصطناعي يرد في ثوانٍ وعلى مدار الساعة، والنجاح في معرفة أين يساعد وأين يتدخل الإنسان. كيف توازن بينهما في خدمة عملائك؟', 'en' => 'AI replies in seconds, around the clock. Success lies in knowing where it helps and where a person should step in. How to balance both in customer service.'],
            ],
        ];
    }

    public static function categories(): array
    {
        return [
            'strategy' => [
                ['ar' => 'مقالات الاستراتيجية التسويقية | مدونة حلول', 'en' => 'Marketing Strategy Articles | Hulul Blog'],
                ['ar' => 'مقالات ونصائح عملية من فريق حلول عن بناء الاستراتيجية التسويقية وفهم السوق والجمهور وتخطيط الحملات قبل الإنفاق عليها.', 'en' => 'Practical articles from the Hulul team on building a marketing strategy, understanding your market and audience, and planning campaigns.'],
            ],
            'branding' => [
                ['ar' => 'مقالات الهوية التجارية | مدونة حلول', 'en' => 'Branding Articles | Hulul Blog'],
                ['ar' => 'مقالات عن بناء الهوية التجارية وتصميم الشعار والألوان والخطوط وكيف تصنع علامة متماسكة يتذكرها جمهورك.', 'en' => 'Articles on building a brand identity, logo design, colours and typography, and how to create a consistent brand your audience remembers.'],
            ],
            'social-media' => [
                ['ar' => 'مقالات إدارة منصات التواصل | مدونة حلول', 'en' => 'Social Media Articles | Hulul Blog'],
                ['ar' => 'نصائح عملية لإدارة حسابات علامتك على منصات التواصل: خطط المحتوى والنشر والتفاعل مع الجمهور وقياس الأداء.', 'en' => 'Practical tips for managing your brand’s social media accounts: content plans, publishing, community engagement and measuring performance.'],
            ],
            'content-production' => [
                ['ar' => 'مقالات صناعة المحتوى والفيديو | مدونة حلول', 'en' => 'Content & Video Articles | Hulul Blog'],
                ['ar' => 'مقالات عن صناعة المحتوى والفيديوهات القصيرة والتصوير والإنتاج الإعلامي، وكيف تجذب انتباه جمهورك من الثواني الأولى.', 'en' => 'Articles on content creation, short videos, photography and media production, and how to catch your audience’s attention from the first seconds.'],
            ],
            'web-development' => [
                ['ar' => 'مقالات تطوير المواقع | مدونة حلول', 'en' => 'Website Development Articles | Hulul Blog'],
                ['ar' => 'مقالات عن تصميم المواقع الإلكترونية وتطويرها وإطلاقها وتهيئتها لمحركات البحث وتحسين سرعتها وتجربة زوارها.', 'en' => 'Articles on designing, building and launching websites, optimising them for search engines and improving speed and visitor experience.'],
            ],
            'ai-solutions' => [
                ['ar' => 'مقالات الذكاء الاصطناعي للأعمال | مدونة حلول', 'en' => 'AI for Business Articles | Hulul Blog'],
                ['ar' => 'مقالات عن استخدام الذكاء الاصطناعي في التسويق وصناعة المحتوى وخدمة العملاء، وكيف تستفيد منه أعمالك دون أن تفقد اللمسة البشرية.', 'en' => 'Articles on using AI in marketing, content creation and customer service, and how your business can benefit without losing the human touch.'],
            ],
        ];
    }
}
