<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Site copy, December 2026: the positioning "since 2018, between Egypt and Saudi Arabia" (instead of
 * "more than 10 years in the Saudi and Gulf markets"), formal Arabic for the texts that were colloquial, and the
 * footer line from the 2027 profile. A value is replaced only when it is still exactly the old text, so anything
 * rewritten in the dashboard is kept.
 */
return new class extends Migration
{
    private const PAIRS = [
        'أكثر من 10 سنوات في السوق السعودي والخليجي' => 'منذ 2018 بين مصر والسعودية',
        'أكثر من 10 سنوات من الخبرة… ورؤية تتطلع دائمًا إلى أبعد.' => 'خبرة تنمو منذ 2018… ورؤية تتطلع دائمًا إلى أبعد.',
        'رحلة بدأت من أكثر من 10 سنوات… وما زالت تتطلع إلى أبعد.' => 'من 2018 إلى اليوم… خطوة بخطوة.',
        'من أكثر من 10 سنوات في السوق السعودي والخليجي، وإحنا بنكتسب خبرات ونفهم احتياجات الأعمال في أسواق مختلفة. كل مشروع كان فرصة للتعلم، وكل تحدٍ ساعدنا نشوف الصورة بشكل أوسع.' => 'منذ 2018 بين مصر والسعودية، نبني خبرتنا مع شركات وعلامات تجارية في أسواق مختلفة. كل مشروع فرصة نتعلم منها، وكل تحدٍّ يوسّع رؤيتنا.',
        'خبرتنا في السوق السعودي والخليجي تمنحنا فهمًا أوسع لاختلاف الأسواق والجمهور واحتياجاته.' => 'خبرتنا بين السوقين المصري والسعودي تمنحنا فهمًا أوسع لاختلاف الأسواق والجمهور واحتياجاته.',
        'لدينا أكثر من 10 سنوات من الخبرة في السوق السعودي والخليجي، ولدينا فرعان في مصر والسعودية، ونعمل مع عملاء من مختلف دول المنطقة.' => 'نعمل منذ 2018 بين مصر والسعودية، ولدينا فرع في كل منهما، ونخدم عملاء من مختلف دول المنطقة.',
        'أكثر من 10 سنوات في السوق السعودي والخليجي، نجمع الخبرة التسويقية والإبداعية والتقنية تحت رؤية واحدة.' => 'منذ 2018 بين مصر والسعودية، نجمع الخبرة التسويقية والإبداعية والتقنية تحت رؤية واحدة.',
        'أكثر من 10 سنوات في السوق السعودي والخليجي، نجمع فيها الخبرة التسويقية والإبداعية والتقنية تحت رؤية واحدة لنساعد علامتك على النمو.' => 'منذ 2018 بين مصر والسعودية، نجمع الخبرة التسويقية والإبداعية والتقنية تحت رؤية واحدة لنساعد علامتك على النمو بثبات وثقة.',
        'حلول وكالة تسويق وإبداع وتقنية في السوق السعودي والخليجي: استراتيجية، هوية، تسويق رقمي، محتوى، مواقع وتطبيقات.' => 'حلول وكالة تسويق وإبداع وتقنية بين مصر والسعودية منذ 2018: استراتيجية، هوية، تسويق رقمي، محتوى، مواقع وتطبيقات.',
        'حلول وكالة تسويق وإبداع وتقنية في السوق السعودي والخليجي: استراتيجية، هوية تجارية، تسويق رقمي، محتوى، مواقع وتطبيقات.' => 'حلول وكالة تسويق وإبداع وتقنية بين مصر والسعودية منذ 2018: استراتيجية، هوية تجارية، تسويق رقمي، محتوى، مواقع وتطبيقات.',
        '10+ years in the Saudi and Gulf markets' => 'Since 2018, across Egypt and Saudi Arabia',
        'More than 10 years of experience… and a vision that always looks further.' => 'Experience growing since 2018… and a vision that always looks further.',
        'A journey that started more than 10 years ago… and still looks further.' => 'From 2018 to today… step by step.',
        'For more than 10 years in the Saudi and Gulf markets, we\'ve been building expertise and learning what businesses need across different markets. Every project was a chance to learn, and every challenge helped us see the bigger picture.' => 'Since 2018, across Egypt and Saudi Arabia, we\'ve been building our experience with companies and brands in different markets. Every project is a chance to learn, and every challenge widens our view.',
        'Our experience in the Saudi and Gulf markets gives us a broader understanding of how markets and audiences differ.' => 'Our experience across the Egyptian and Saudi markets gives us a broader understanding of how markets and audiences differ.',
        'We have more than 10 years of experience in the Saudi and Gulf markets, with branches in Egypt and Saudi Arabia, and we work with clients across the region.' => 'We have been working across Egypt and Saudi Arabia since 2018, with a branch in each, and we serve clients across the region.',
        'More than 10 years in the Saudi and Gulf markets, bringing marketing, creative and technical expertise together under one vision.' => 'Since 2018 across Egypt and Saudi Arabia, bringing marketing, creative and technical expertise together under one vision.',
        'More than 10 years in the Saudi and Gulf markets, bringing marketing, creative and technical expertise together under one vision to help your brand grow.' => 'Since 2018 across Egypt and Saudi Arabia, bringing marketing, creative and technical expertise together under one vision to help your brand grow.',
        'Hulul is a marketing, creative and technology agency serving the Saudi and Gulf markets: strategy, branding, digital marketing, content, websites and apps.' => 'Hulul is a marketing, creative and technology agency across Egypt and Saudi Arabia since 2018: strategy, branding, digital marketing, content, websites and apps.',
        'Hulul is a marketing, creative and technology agency for Saudi Arabia, the Gulf and Egypt: strategy, branding, digital marketing, content, websites and apps.' => 'Hulul is a marketing, creative and technology agency across Egypt and Saudi Arabia since 2018: strategy, branding, digital marketing, content, websites and apps.',
        'خلينا نبدأ من فكرتك، ونكتشف سوا الفرص اللي ممكن توصل لها.' => 'أخبرنا عن مشروعك، وسنعود إليك بخطة واضحة وخطوات عملية.',
        'جاهز تشوف علامتك بشكل أبعد؟' => 'لنحوّل هدفك إلى خطة.',
        'Let\'s start from your idea and discover together the opportunities you can reach.' => 'Tell us about your project, and we\'ll come back with a clear plan and practical steps.',
        'Ready to see your brand go further?' => 'Let\'s turn your goal into a plan.',
        'جمعنا هنا إجابات أكثر الأسئلة اللي بتوصلنا. لو سؤالك مش موجود، تواصل معنا وهنرد عليك بسرعة.' => 'جمعنا هنا إجابات أكثر الأسئلة التي تصلنا. إن لم تجد سؤالك، تواصل معنا وسنرد عليك سريعًا.',
        'أسئلة بنسمعها كتير.' => 'أسئلة نسمعها كثيرًا.',
        'من بناء الهوية إلى الحملات التسويقية والحلول الرقمية، كل مشروع بنشتغل عليه بيبدأ بفهم التحدي، وينتهي بحل يعكس شخصية العلامة وأهدافها.' => 'من بناء الهوية إلى الحملات التسويقية والحلول الرقمية، يبدأ كل مشروع نعمل عليه بفهم التحدي، وينتهي بحل يعكس شخصية العلامة وأهدافها.',
        'كل علامة ليها قصة… وإحنا بنساعدك تحكيها بشكل مختلف.' => 'لكل علامة قصة… ونساعدك على أن ترويها بشكل مختلف.',
        'من التخطيط والاستراتيجية إلى الإبداع والتكنولوجيا والتنفيذ، بنوفر لك مجموعة متكاملة من الخدمات اللي تساعد علامتك تبدأ صح، وتكبر بثبات، وتوصل لجمهورها بشكل أقوى.' => 'من التخطيط والاستراتيجية إلى الإبداع والتقنية والتنفيذ، نقدم لك خدمات متكاملة تساعد علامتك على أن تبدأ بشكل صحيح، وتنمو بثبات، وتصل إلى جمهورها بقوة أكبر.',
        'طموحك أكبر من خدمة واحدة… وحلولنا بتغطي كل الطريق.' => 'طموحك أكبر من خدمة واحدة… وحلولنا تغطي الطريق كله.',
        'ثقة عملائنا وتجاربهم جزء أساسي من رحلتنا، ونسعى دائمًا إن كل تعاون يضيف قيمة حقيقية لأعمالهم.' => 'ثقة عملائنا وتجاربهم جزء أساسي من رحلتنا، ونسعى دائمًا إلى أن يضيف كل تعاون قيمة حقيقية لأعمالهم.',
        'شريك يساعد علامتك تفكر بشكل مختلف، وتتحرك بثقة، وتحقق نموًا حقيقيًا.' => 'شريك يساعد علامتك على التفكير بشكل مختلف، والتحرك بثقة، وتحقيق نمو حقيقي.',
        'واليوم، بنجمع الخبرة التسويقية والإبداعية والتقنية تحت رؤية واحدة، عشان نكون شريكًا يساعد علامتك تفكر بشكل مختلف، وتتحرك بثقة، وتحقق نموًا حقيقيًا.' => 'واليوم نجمع الخبرة التسويقية والإبداعية والتقنية تحت رؤية واحدة، لنكون شريكًا يساعد علامتك على التفكير بشكل مختلف، والتحرك بثقة، وتحقيق نمو حقيقي.',
        'ندرس طبيعة مشروعك واحتياجاته قبل ما نقترح أي حل، عشان تكون قراراتنا مبنية على فهم حقيقي.' => 'ندرس طبيعة مشروعك واحتياجاته قبل أن نقترح أي حل، لتكون قراراتنا مبنية على فهم حقيقي.',
        'ما بنبدأش بالتنفيذ قبل ما نحدد الهدف والطريق الأنسب للوصول له.' => 'لا نبدأ التنفيذ قبل أن نحدد الهدف والطريق الأنسب للوصول إليه.',
        'نؤمن إن النجاح مش خطوة واحدة، لكن رحلة من المتابعة والتحليل والتطوير المستمر.' => 'نؤمن أن النجاح ليس خطوة واحدة، بل رحلة من المتابعة والتحليل والتطوير المستمر.',
        'ثلاث خطوات قصيرة، وهنرجع لك خلال يوم عمل.' => 'ثلاث خطوات قصيرة، وسنعود إليك خلال يوم عمل.',
        'مقالات عملية عن التسويق والهوية والمحتوى والتقنية، تساعدك تتخذ قرارات أوضح لعلامتك.' => 'مقالات عملية عن التسويق والهوية والمحتوى والتقنية، تساعدك على اتخاذ قرارات أوضح لعلامتك.',
        'احكِ لنا عن شركتك والخدمات اللي محتاجها وتفاصيل مشروعك، وهنرجع لك بخطة واضحة.' => 'أخبرنا عن شركتك والخدمات التي تحتاجها وتفاصيل مشروعك، وسيتواصل معك فريق حلول بخطة واضحة ومقترح يناسب أهدافك.',
        'نبدأ بفهم مشروعك والسوق والجمهور، ونحدد الفرص والتحديات. نضع استراتيجية واضحة تساعدك تاخد قرارات أذكى وتحقق أهدافك.' => 'نبدأ بفهم مشروعك والسوق والجمهور، ونحدد الفرص والتحديات. ثم نضع استراتيجية واضحة تساعدك على اتخاذ قرارات أذكى وتحقيق أهدافك.',
        'كل قرار تسويقي ناجح يبدأ بفهم واضح. نساعدك تفهم السوق وتحدد فرص النمو، من خلال استراتيجيات مبنية على البحث والتحليل وتخطيط واضح لأهدافك.' => 'كل قرار تسويقي ناجح يبدأ بفهم واضح. نساعدك على فهم السوق وتحديد فرص النمو، من خلال استراتيجيات مبنية على البحث والتحليل وتخطيط واضح لأهدافك.',
        'نبني هوية تعبر عن شخصية علامتك وتخليها مميزة وسط المنافسين. من الاسم والشعار إلى الألوان والخطوط والتطبيقات البصرية.' => 'نبني هوية تعبّر عن شخصية علامتك وتميّزها بين المنافسين، من الاسم والشعار إلى الألوان والخطوط والتطبيقات البصرية.',
        'الهوية مش مجرد شعار أو ألوان، لكنها الطريقة اللي الناس بتشوف وتحس بيها علامتك. نبني هوية متكاملة تعكس شخصيتها وتساعدها تتميز وتترك انطباعًا واضحًا لدى جمهورها.' => 'الهوية ليست مجرد شعار أو ألوان، بل هي الطريقة التي يرى بها الناس علامتك ويشعرون بها. نبني هوية متكاملة تعكس شخصيتها وتساعدها على التميز وترك انطباع واضح لدى جمهورها.',
        'نوصل علامتك للجمهور المناسب من خلال خطط تسويقية مدروسة. ندير الحملات الإعلانية ونحلل الأداء لتحسين النتائج باستمرار.' => 'نوصل علامتك إلى الجمهور المناسب من خلال خطط تسويقية مدروسة، وندير الحملات الإعلانية ونحلل الأداء لتحسين النتائج باستمرار.',
        'مش الهدف مجرد الوصول لعدد أكبر من الناس، لكن الوصول للجمهور المناسب في الوقت المناسب. نخطط وننفذ حملات رقمية تساعد علامتك على جذب العملاء وتحقيق نتائج قابلة للقياس.' => 'ليس الهدف مجرد الوصول إلى عدد أكبر من الناس، بل الوصول إلى الجمهور المناسب في الوقت المناسب. نخطط وننفذ حملات رقمية تساعد علامتك على جذب العملاء وتحقيق نتائج قابلة للقياس.',
        'الحضور القوي على السوشيال ميديا محتاج أكثر من مجرد نشر محتوى. بنبني استراتيجية تواصل تعكس شخصية علامتك، وتقدم محتوى مناسب لجمهورك، وتساعدك تحافظ على حضور مستمر ومؤثر.' => 'الحضور القوي على منصات التواصل الاجتماعي يحتاج إلى أكثر من مجرد نشر المحتوى. نبني استراتيجية تواصل تعكس شخصية علامتك، وتقدم محتوى مناسبًا لجمهورك، وتساعدك على الحفاظ على حضور مستمر ومؤثر.',
        'كل علامة عندها قصة تستحق إنها تتحكي بشكل مميز. نحول الأفكار إلى محتوى بصري وإبداعي يعبر عن علامتك ويجذب انتباه جمهورك.' => 'لكل علامة قصة تستحق أن تُروى بشكل مميز. نحوّل الأفكار إلى محتوى بصري وإبداعي يعبّر عن علامتك ويجذب انتباه جمهورك.',
        'نصمم ونطور مواقع تجمع بين الشكل الاحترافي وسهولة الاستخدام، وتقدم لعملائك تجربة رقمية تساعدهم يتعرفوا على خدماتك ويتواصلوا معاك.' => 'نصمم ونطور مواقع تجمع بين الشكل الاحترافي وسهولة الاستخدام، وتقدم لعملائك تجربة رقمية تساعدهم على التعرف على خدماتك والتواصل معك.',
        'نطور تطبيقات وأنظمة تقنية تناسب طبيعة عملك واحتياجاته، وتساعدك تطور خدماتك وتدير أعمالك بكفاءة أكبر.' => 'نطور تطبيقات وأنظمة تقنية تناسب طبيعة عملك واحتياجاته، وتساعدك على تطوير خدماتك وإدارة أعمالك بكفاءة أكبر.',
        'التكنولوجيا المناسبة تقدر تغير طريقة إدارة أعمالك وتقديم خدماتك. نطور تطبيقات وأنظمة تقنية مخصصة تساعد الشركات على تحسين عملياتها وتقديم خدمات أكثر كفاءة.' => 'التقنية المناسبة قادرة على تغيير طريقة إدارة أعمالك وتقديم خدماتك. نطور تطبيقات وأنظمة تقنية مخصصة تساعد الشركات على تحسين عملياتها وتقديم خدمات أكثر كفاءة.',
        'نوظف تقنيات الذكاء الاصطناعي في صناعة محتوى وتجارب وحلول مبتكرة، من فيديوهات AI إلى أدوات مخصصة تساعدك تستكشف إمكانيات جديدة.' => 'نوظف تقنيات الذكاء الاصطناعي في صناعة محتوى وتجارب وحلول مبتكرة، من فيديوهات AI إلى أدوات مخصصة تساعدك على استكشاف إمكانيات جديدة.',
        'الذكاء الاصطناعي بيفتح أبواب جديدة للإبداع والتطور. نوظف تقنياته في صناعة محتوى وتجارب وحلول مبتكرة تساعد علامتك تستفيد من إمكانيات التكنولوجيا بشكل عملي.' => 'الذكاء الاصطناعي يفتح أبوابًا جديدة للإبداع والتطور. نوظف تقنياته في صناعة محتوى وتجارب وحلول مبتكرة تساعد علامتك على الاستفادة من إمكانيات التقنية بشكل عملي.',
        'التأثير الحقيقي مش مرتبط بعدد المتابعين فقط، لكنه بالثقة والتواصل مع الجمهور المناسب. نساعد علامتك تتواصل مع جمهورها من خلال اختيار المؤثرين المناسبين وإدارة حملات تحقق انتشارًا وتأثيرًا.' => 'التأثير الحقيقي لا يرتبط بعدد المتابعين فقط، بل بالثقة والتواصل مع الجمهور المناسب. نساعد علامتك على التواصل مع جمهورها من خلال اختيار المؤثرين المناسبين وإدارة حملات تحقق انتشارًا وتأثيرًا.',
        'نساعدك تنظم بيانات العملاء وتتابع رحلة كل عميل بسهولة، من أول تواصل لحد إتمام البيع وبناء علاقة مستمرة معاه.' => 'نساعدك على تنظيم بيانات العملاء ومتابعة رحلة كل عميل بسهولة، من أول تواصل حتى إتمام البيع وبناء علاقة مستمرة معه.',
        'العلاقة مع العميل لا تنتهي عند أول تواصل. نساعدك تنظم بيانات العملاء وتدير رحلة العميل والمبيعات من أول تواصل وحتى ما بعد البيع، من خلال حلول تساعد فريقك يشتغل بكفاءة أكبر.' => 'العلاقة مع العميل لا تنتهي عند أول تواصل. نساعدك على تنظيم بيانات العملاء وإدارة رحلة العميل والمبيعات من أول تواصل حتى ما بعد البيع، من خلال حلول تساعد فريقك على العمل بكفاءة أكبر.',
    ];

    /** substrings, only in the generated llms.txt */
    private const LLMS = [
        'with more than 10 years in the Saudi and Gulf markets, with offices in Egypt and Saudi Arabia' => 'working across Egypt and Saudi Arabia since 2018, with an office in each',
    ];

    /** footer line, only in general.footer_tag: locale => [old, new] */
    private const FOOTER = [
        'ar' => ['حلول أبعد من المتوقع.', 'عندك تحدٍّ؟ عندنا حلول.'],
        'en' => ['Solutions beyond expectations.', 'Got a challenge? We have solutions.'],
    ];

    /** Translatable / JSON columns that hold texts shown on the site. */
    private const COLUMNS = [
        'pages' => ['intro', 'sections', 'seo_title', 'seo_description', 'og_title', 'og_description'],
        'services' => ['short', 'intro', 'items', 'seo_title', 'seo_description', 'og_title', 'og_description'],
        'faqs' => ['question', 'answer'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $columns = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
            foreach (DB::table($table)->get(array_merge(['id'], $columns)) as $row) {
                $update = [];
                foreach ($columns as $column) {
                    $value = $row->{$column};
                    $data = is_string($value) ? json_decode($value, true) : null;
                    if (! is_array($data)) {
                        continue;
                    }
                    $new = $this->replace($data);
                    if ($new !== $data) {
                        $update[$column] = json_encode($new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    }
                }
                if ($update) {
                    DB::table($table)->where('id', $row->id)->update($update);
                }
            }
        }

        foreach (DB::table('settings')->get() as $setting) {
            $data = json_decode($setting->payload, true);
            $new = $this->replace($data);
            if ($setting->group === 'seo' && $setting->name === 'llms_txt' && is_string($new)) {
                $new = strtr($new, self::LLMS);
            }
            if ($setting->group === 'general' && $setting->name === 'footer_tag' && is_array($new)) {
                foreach (self::FOOTER as $locale => [$old, $text]) {
                    if (($new[$locale] ?? null) === $old) {
                        $new[$locale] = $text;
                    }
                }
            }
            // "+10 years of experience" contradicts "since 2018": 8 years (still editable under the home numbers)
            if ($setting->group === 'home' && $setting->name === 'numbers' && is_array($new)) {
                foreach ($new as $i => $number) {
                    if (($number['label']['ar'] ?? null) === 'سنوات خبرة' && (int) ($number['value'] ?? 0) === 10) {
                        $new[$i]['value'] = 8;
                    }
                }
            }
            if ($new !== $data) {
                DB::table('settings')->where('id', $setting->id)->update(['payload' => json_encode($new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        }
    }

    /** Every string that is exactly an old text becomes the new one (any depth). */
    private function replace(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => $this->replace($v), $value);
        }

        return is_string($value) && array_key_exists($value, self::PAIRS) ? self::PAIRS[$value] : $value;
    }
};
