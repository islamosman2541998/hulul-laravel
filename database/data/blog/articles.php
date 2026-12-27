<?php

/**
 * The blog articles (from the content team's document, December 2026), newest first.
 * Each article has a folder here named after its slug:
 *   ar.html, en.html: the body; "<!-- image:2 -->" and "<!-- image:3 -->" mark where the body pictures go;
 *   ar-1.webp ... ar-3.webp, en-1.webp ... en-3.webp: the pictures (1 is the cover); their writing is in that language.
 * seo_title: the title for search results (about 60 characters at most), in both languages: an empty one would show the other language's.
 * alt: the alt text of pictures 1, 2 and 3. category and services are slugs of the existing services.
 * Used by Database\Seeders\BlogArticlesSeeder.
 *
 * @return list<array{slug: string, category: string, services: list<string>, title: array{ar: string, en: string}, seo_title: array{ar: string, en: string}, description: array{ar: string, en: string}, alt: array{ar: list<string>, en: list<string>}}>
 */
return [
    [
        'slug' => 'how-to-choose-best-digital-marketing-agency',
        'category' => 'digital-marketing',
        'services' => ['digital-marketing', 'strategy'],
        'title' => [
            'ar' => 'كيف تختار أفضل شركة تسويق إلكتروني؟ 7 معايير تساعدك على اتخاذ القرار',
            'en' => 'How to Choose the Best Digital Marketing Agency: 7 Key Criteria to Guide Your Decision',
        ],
        'seo_title' => [
            'ar' => 'كيف تختار أفضل شركة تسويق إلكتروني؟ 7 معايير مهمة',
            'en' => 'How to Choose the Best Digital Marketing Agency: 7 Criteria',
        ],
        'description' => [
            'ar' => 'اكتشف 7 معايير لاختيار أفضل شركة تسويق إلكتروني في مصر والسعودية، وتعرّف على كيفية تقييم الخبرة والخدمات والأسعار لضمان اختيار الشريك المناسب لنشاطك.',
            'en' => 'Discover 7 criteria for choosing the best digital marketing agency in Egypt and Saudi Arabia, and how to assess its experience, services and pricing.',
        ],
        'alt' => [
            'ar' => [
                'رقعة شطرنج ترمز إلى التخطيط الاستراتيجي واختيار أفضل شركة تسويق إلكتروني',
                'سبع درجات توضح معايير اختيار شركة تسويق إلكتروني مناسبة لنشاطك التجاري',
                'قطع بازل مترابطة توضح تكامل خدمات التسويق الرقمي والتقني في شركة حلول',
            ],
            'en' => [
                'A chessboard symbolizing strategic planning and choosing the best digital marketing agency',
                'Seven ascending steps illustrating the key criteria for choosing the right digital marketing agency for your business',
                'Interconnected puzzle pieces illustrating Hulul’s integrated digital marketing and technology services',
            ],
        ],
    ],
    [
        'slug' => 'sms-marketing',
        'category' => 'digital-marketing',
        'services' => ['digital-marketing'],
        'title' => [
            'ar' => 'التسويق عبر رسائل SMS: أهميته وكيفية استخدامه للوصول إلى العملاء',
            'en' => 'SMS Marketing: Its Benefits and How to Reach Your Customers Effectively',
        ],
        'seo_title' => [
            'ar' => 'التسويق عبر رسائل SMS: أهميته وكيفية استخدامه',
            'en' => 'SMS Marketing: Benefits and How to Reach Your Customers',
        ],
        'description' => [
            'ar' => 'اكتشف أهمية التسويق عبر رسائل SMS في الوصول المباشر إلى العملاء، وتعرّف على كيفية إنشاء حملات رسائل نصية فعالة تدعم المبيعات وتعزز ولاء العملاء.',
            'en' => 'Discover the benefits of SMS marketing and learn to create effective text message campaigns that reach customers, increase sales, and build loyalty.',
        ],
        'alt' => [
            'ar' => [
                'هاتف محمول تنطلق منه رسائل نصية توضح أهمية التسويق عبر رسائل SMS في الوصول المباشر إلى العملاء',
                'هاتف محمول وعناصر ثلاثية الأبعاد توضح خطوات كتابة رسالة SMS تسويقية فعالة',
                'هاتف محمول تحيط به عناصر توضح استخدام التسويق عبر رسائل SMS في مختلف القطاعات التجارية والطبية والعقارية',
            ],
            'en' => [
                'A smartphone sending text messages, illustrating the importance of SMS marketing in reaching customers directly',
                'A smartphone and 3D visual elements illustrating the steps for writing an effective SMS marketing message',
                'Visual elements illustrating the use of SMS marketing across the commercial, healthcare, and real estate sectors',
            ],
        ],
    ],
    [
        'slug' => 'importance-of-digital-marketing',
        'category' => 'digital-marketing',
        'services' => ['digital-marketing'],
        'title' => [
            'ar' => 'أهمية التسويق الرقمي في نجاح الشركات وزيادة المبيعات',
            'en' => 'The Importance of Digital Marketing for Business Success and Sales Growth',
        ],
        'seo_title' => [
            'ar' => 'أهمية التسويق الرقمي في نجاح الشركات وزيادة المبيعات',
            'en' => 'The Importance of Digital Marketing for Business Success',
        ],
        'description' => [
            'ar' => 'اكتشف أهمية التسويق الرقمي في نجاح الشركات، وكيف يساعد على الوصول إلى العملاء وزيادة المبيعات وتعزيز الوعي بالعلامة التجارية وتحقيق نمو مستدام.',
            'en' => 'Discover the importance of digital marketing for business success and how it helps reach customers, increase sales, build awareness, and drive growth.',
        ],
        'alt' => [
            'ar' => [
                'عناصر تسويقية رقمية ورسم بياني متصاعد يوضح أهمية التسويق الرقمي في نجاح الشركات وزيادة المبيعات',
                'ستة عناصر مترابطة توضح فوائد التسويق الرقمي للشركات ودوره في الوصول إلى العملاء وتحقيق النمو',
                'مجموعة من القنوات الرقمية المترابطة توضح تكامل أدوات التسويق الرقمي لتحقيق أهداف الشركات',
            ],
            'en' => [
                'Digital marketing elements and an upward-trending graph illustrating the importance of digital marketing for business success and sales growth',
                'Six interconnected elements illustrating the benefits of digital marketing for businesses and its role in reaching customers and driving growth',
                'A network of interconnected digital channels illustrating how digital marketing tools work together to achieve business objectives',
            ],
        ],
    ],
    [
        'slug' => 'professional-website-benefits',
        'category' => 'web-development',
        'services' => ['web-development'],
        'title' => [
            'ar' => 'كيف يساعد الموقع الإلكتروني الاحترافي في كسب ثقة العملاء وزيادة المبيعات؟',
            'en' => 'How a Professional Website Helps Build Customer Trust and Increase Sales',
        ],
        'seo_title' => [
            'ar' => 'كيف يكسب الموقع الإلكتروني الاحترافي ثقة العملاء؟',
            'en' => 'How a Professional Website Builds Trust and Increases Sales',
        ],
        'description' => [
            'ar' => 'اكتشف كيف يساعد الموقع الإلكتروني الاحترافي على بناء ثقة العملاء، وتعزيز مصداقية علامتك التجارية، وزيادة معدلات التحويل ودعم نمو أعمالك.',
            'en' => 'Discover how a professional website builds customer trust, strengthens brand credibility, attracts new customers, increases conversions, and drives growth.',
        ],
        'alt' => [
            'ar' => [
                'موقع إلكتروني احترافي وعناصر بصرية ترمز إلى بناء ثقة العملاء وزيادة فرص نمو الأعمال',
                'عناصر مترابطة توضح دور التصميم الاحترافي والأمان وتجربة المستخدم في تعزيز ثقة العملاء بالموقع الإلكتروني',
                'مسار رقمي يوضح رحلة العميل من زيارة الموقع الإلكتروني إلى التفاعل مع الخدمات وإتمام عملية الشراء',
            ],
            'en' => [
                'A professional website and visual elements symbolizing customer trust and business growth opportunities',
                'Interconnected visual elements illustrating how professional design, website security, and user experience help build customer trust',
                'A digital customer journey illustrating how website visitors engage with services and progress toward completing a purchase',
            ],
        ],
    ],
    [
        'slug' => 'social-media-marketing-strategy',
        'category' => 'social-media',
        'services' => ['social-media', 'digital-marketing'],
        'title' => [
            'ar' => 'أفضل استراتيجية تسويقية لزيادة مبيعاتك عبر السوشيال ميديا',
            'en' => 'The Best Social Media Marketing Strategy to Increase Your Sales',
        ],
        'seo_title' => [
            'ar' => 'أفضل استراتيجية لزيادة مبيعاتك عبر السوشيال ميديا',
            'en' => 'Best Social Media Marketing Strategy to Increase Sales',
        ],
        'description' => [
            'ar' => 'اكتشف أفضل استراتيجية تسويقية لزيادة مبيعاتك عبر السوشيال ميديا، وتعرّف على خطوات استهداف العملاء وصناعة المحتوى وإدارة الإعلانات وتحسين معدلات التحويل.',
            'en' => 'Discover the best social media marketing strategy to increase sales through audience targeting, engaging content, paid ads, and conversion optimization.',
        ],
        'alt' => [
            'ar' => [
                'منصات التواصل الاجتماعي ورسم بياني متصاعد يوضح دور الاستراتيجية التسويقية في زيادة المبيعات عبر السوشيال ميديا',
                'سبعة عناصر مترابطة توضح خطوات بناء استراتيجية تسويقية فعالة لزيادة المبيعات عبر منصات التواصل الاجتماعي',
                'مسار تسويقي يوضح مراحل تحويل متابعي منصات التواصل الاجتماعي إلى عملاء فعليين من خلال المحتوى والتفاعل والشراء',
            ],
            'en' => [
                'Social media platforms and an upward-trending graph illustrating the role of a marketing strategy in increasing sales through social media',
                'Seven interconnected elements illustrating the steps for building an effective social media marketing strategy to increase sales',
                'A marketing funnel illustrating how social media followers become customers through content, engagement, and purchasing decisions',
            ],
        ],
    ],
    [
        'slug' => 'common-seo-mistakes',
        'category' => 'digital-marketing',
        'services' => ['digital-marketing', 'web-development'],
        'title' => [
            'ar' => 'أشهر 7 أخطاء SEO تؤثر على ترتيب موقعك في محركات البحث',
            'en' => '7 Common SEO Mistakes That Affect Your Website Rankings',
        ],
        'seo_title' => [
            'ar' => 'أشهر 7 أخطاء SEO تؤثر على ترتيب موقعك في محركات البحث',
            'en' => '7 Common SEO Mistakes That Affect Website Rankings',
        ],
        'description' => [
            'ar' => 'تعرّف على أشهر 7 أخطاء SEO تؤثر على ترتيب موقعك في محركات البحث، واكتشف كيفية إصلاحها لتحسين ظهور موقعك في جوجل وزيادة الزيارات العضوية.',
            'en' => 'Discover 7 common SEO mistakes that affect your website rankings and learn how to fix them to improve search visibility and increase organic traffic.',
        ],
        'alt' => [
            'ar' => [
                'شاشة تعرض نتائج محركات البحث ورسمًا بيانيًا متراجعًا يوضح تأثير أخطاء SEO على ترتيب المواقع الإلكترونية',
                'سبعة عناصر تحذيرية توضح أشهر أخطاء تحسين محركات البحث التي تؤثر على ظهور المواقع الإلكترونية وترتيبها',
                'لوحة تحليل رقمية توضح مراحل فحص الموقع الإلكتروني واكتشاف أخطاء SEO وإصلاحها لتحسين الأداء في محركات البحث',
            ],
            'en' => [
                'A screen displaying search engine results and a downward-trending graph illustrating the impact of SEO mistakes on website rankings',
                'Seven warning elements illustrating common SEO mistakes that affect website visibility and search engine rankings',
                'A digital analytics dashboard illustrating the process of auditing a website, identifying SEO mistakes, and resolving issues to improve search performance',
            ],
        ],
    ],
];
