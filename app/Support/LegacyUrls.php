<?php

namespace App\Support;

/**
 * Where a link of the old sites lands now (Google still crawls them): the WordPress site
 * ("/ar/خدماتنا/الطباعة/", "/portfolio-item/printing/feed/", "?amp" copies) and the first
 * Laravel site ("/en/blogs/…", "/ar/categories-services/…", "/en/portfolio?item=6").
 * Used for missing pages that have no redirect saved in the dashboard; null keeps the 404.
 */
final class LegacyUrls
{
    /** First word of an old link => the section it now belongs to (jobs are new: a closed one stays missing). */
    private const SECTIONS = [
        'home' => ['home', 'index', 'الرئيسية'],
        'about' => ['about', 'about-us', 'من-نحن'],
        'contact' => ['contact', 'contact-us', 'اتصل-بنا', 'تواصل-معنا'],
        'work' => ['work', 'portfolio', 'portfolio-item', 'portfolio-types', 'projects', 'أعمالنا'],
        'blog' => ['blog', 'blogs', 'المدونة', 'category', 'tag', 'author'],
        'services' => ['services', 'service', 'categories-services', 'خدماتنا'],
    ];

    /** Words in an old link => the service it was about; the first match wins. */
    private const SERVICES = [
        'influencer-marketing' => ['influencer', 'المشاهير'],
        'events' => ['event', 'conference', 'مؤتمرات'],
        'printing' => ['print', 'outdoor', 'outddor', 'gift', 'طباعة', 'لافتات', 'بنرات'],
        'web-development' => ['web', 'mobile-app', 'تطوير-المواقع', 'الواجهات', 'التطبيقات', 'ابلكيشن'],
        'strategy' => ['strateg', 'planning', 'التخطيط', 'التسويق-التقليدي'],
        'social-media' => ['social-media', 'وسائل-التواصل', 'منصات-التواصل', 'السوشيال'],
        'content-production' => ['media', 'content', 'audio', 'photo', 'video', 'محتوى', 'التصوير', 'التغطية', 'مسموع', 'فيديو'],
        'digital-marketing' => ['seo', 'digital-marketing', 'محركات-البحث', 'التسويق'],
        'branding' => ['brand', 'identity', 'logo', 'graphic-design', 'العلامة-التجارية', 'الهوية', 'ماركات', 'تصميم'],
    ];

    /** Words in an old page link about services in general (creative services, training) => the services page. */
    private const ANY_SERVICE = ['service', 'creative', 'training', 'workshop', 'خدمات', 'الدورات'];

    /** Words in an old article link => the article that covers it now. */
    private const POSTS = [
        'sms-marketing' => ['sms', 'رسائل'],
        'how-to-choose-best-digital-marketing-agency' => ['agency', 'شركة-تسويق'],
        'common-seo-mistakes' => ['seo-mistakes', 'أخطاء'],
        'professional-website-benefits' => ['website', 'الموقع'],
        'social-media-marketing-strategy' => ['social-media', 'السوشيال'],
        'importance-of-digital-marketing' => ['importance', 'أهمية'],
    ];

    /** The current path for an old one (without the leading slash, "" for the home page), or null when there is none. */
    public static function target(string $path): ?string
    {
        $segments = array_values(array_filter(explode('/', mb_strtolower($path)), fn (string $s) => $s !== ''));
        $prefix = '';
        if (($segments[0] ?? null) === 'ar') {
            $prefix = 'ar';
            array_shift($segments);
        } elseif (($segments[0] ?? null) === 'en') {
            array_shift($segments);
        }
        while (in_array(end($segments), ['amp', 'feed'], true)) {
            array_pop($segments);
        }

        $first = $segments[0] ?? '';
        $rest = implode('/', array_slice($segments, 1));
        $section = $first === '' ? 'home' : self::section($first);
        $to = match ($section) {
            'home' => '',
            'about', 'contact', 'work' => $section,
            'blog' => ($post = self::match(self::POSTS, $rest)) && Content::post($post) ? 'blog/'.$post : 'blog',
            'services' => self::servicePath($rest) ?? 'services',
            default => self::servicePath($first) ?? (self::match(['services' => self::ANY_SERVICE], $first) ? 'services' : null),
        };
        if ($to === null) {
            return null;
        }
        $target = trim($prefix.'/'.$to, '/');

        return $target === trim($path, '/') ? null : $target;
    }

    private static function section(string $word): ?string
    {
        foreach (self::SECTIONS as $section => $words) {
            if (in_array($word, $words, true)) {
                return $section;
            }
        }

        return null;
    }

    /** The page of the service a text is about, the services page when that service is not shown, or null. */
    private static function servicePath(string $text): ?string
    {
        $slug = self::match(self::SERVICES, $text);
        if ($slug === null) {
            return null;
        }

        return Content::service($slug) ? 'services/'.$slug : 'services';
    }

    /** @param  array<string, list<string>>  $map */
    private static function match(array $map, string $text): ?string
    {
        if ($text === '') {
            return null;
        }
        foreach ($map as $slug => $words) {
            foreach ($words as $word) {
                if (str_contains($text, $word)) {
                    return $slug;
                }
            }
        }

        return null;
    }
}
