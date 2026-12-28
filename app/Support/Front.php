<?php

namespace App\Support;

use App\Models\Service;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use IntlDateFormatter;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Front-end content and URL helpers.
 *
 * Phase 2: content comes from database/data/content.json (exported from the static site).
 * Phase 3 replaces the content source with the database; the views keep the same shape.
 */
class Front
{
    public const LOCALES = ['en', 'ar'];

    public const DEFAULT_LOCALE = 'en';

    private static ?array $data = null;

    /** The current page path without the language prefix, e.g. "services/branding" ('' for home). */
    public static string $path = '';

    /** True while rendering a signed preview (noindex + "preview" bar). */
    public static bool $preview = false;

    public static function data(): array
    {
        return self::$data ??= json_decode(file_get_contents(database_path('data/content.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function locale(): string
    {
        return in_array(app()->getLocale(), self::LOCALES, true) ? app()->getLocale() : self::DEFAULT_LOCALE;
    }

    public static function other(): string
    {
        return self::locale() === 'ar' ? 'en' : 'ar';
    }

    /** Content of the current language: T (UI strings), V, nav, services, cats, work, numbers, method, why, testimonials, posts. */
    public static function content(?string $locale = null): array
    {
        return self::data()[$locale ?? self::locale()];
    }

    /** A page URL in a language. "" is the home page. English sits at the root, Arabic under /ar. */
    public static function url(string $path = '', ?string $locale = null): string
    {
        $locale ??= self::locale();
        $path = trim($path, '/');
        $prefix = $locale === self::DEFAULT_LOCALE ? '' : $locale;

        return url(trim($prefix.'/'.$path, '/') ?: '/');
    }

    /** Convert an old static link ("about.html", "index.html") to a page path. */
    public static function pathFromHtml(string $href): string
    {
        $path = preg_replace('/\.html$/', '', $href);

        return $path === 'index' ? '' : $path;
    }

    /** Fill :p1, :p2 … placeholders. */
    public static function fmt(string $text, ...$args): string
    {
        foreach ($args as $i => $arg) {
            $text = str_replace(':p'.($i + 1), (string) $arg, $text);
        }

        return $text;
    }

    public static function pad(int $n): string
    {
        return str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }

    public static function px(int|string $id, int $w = 1600): string
    {
        return "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?auto=compress&cs=tinysrgb&w={$w}";
    }

    /** Responsive stock image, same markup as the static site. */
    public static function img(int|string $id, string $alt = '', int $w = 1200, string $cls = '', bool $eager = false): HtmlString
    {
        $half = (int) round($w / 2);
        $load = $eager ? 'fetchpriority="high"' : 'loading="lazy"';

        return new HtmlString(sprintf(
            '<img class="%s" src="%s" srcset="%s %dw, %s %dw" sizes="(max-width: 800px) 100vw, 50vw" alt="%s" %s decoding="async">',
            e($cls), e(self::px($id, $w)), e(self::px($id, $half)), $half, e(self::px($id, $w)), $w, e($alt), $load
        ));
    }

    public static function date(string $iso, ?string $locale = null): string
    {
        $locale ??= self::locale();
        $intl = $locale === 'ar' ? 'ar-EG@numbers=latn' : 'en-GB';

        return (new IntlDateFormatter($intl, IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', null, 'd MMMM y'))
            ->format(new \DateTimeImmutable($iso.' 00:00:00', new \DateTimeZone('UTC')));
    }

    /** Mascot illustration per service. */
    public const MASCOTS = [
        'strategy' => 'presentation.png',
        'branding' => 'palette.png',
        'digital-marketing' => 'billboard.png',
        'social-media' => 'reporter.png',
        'content-production' => 'video-camera.png',
        'web-development' => 'laptop-phone.png',
        'apps' => 'apps-phone.webp',
        'ai-solutions' => 'ai.webp',
        'influencer-marketing' => 'selfie.png',
        'crm' => 'crm-dashboard.webp',
    ];

    /** URL of a service mascot, falling back to the original design asset. */
    public static function mascotUrl(Service|string $service): string
    {
        $slug = is_string($service) ? $service : $service->slug;
        $media = is_string($service) ? null : $service->getFirstMedia('mascot');
        $url = asset('assets/img/mascots/'.(self::MASCOTS[$slug] ?? 'presentation.png'));

        if ($media && ($media->disk !== 'public' || is_file($media->getPath()))) {
            $url = $media->disk === 'public'
                ? asset(ltrim((string) parse_url($media->getUrl(), PHP_URL_PATH), '/'))
                : $media->getUrl();
        }

        return $url;
    }

    /** Mascot illustration of a service (media "mascot", else the built-in file by slug). */
    public static function mascot(Service|string $service): HtmlString
    {
        return new HtmlString('<img src="'.e(self::mascotUrl($service)).'" alt="" width="150" height="150" loading="lazy" decoding="async">');
    }

    /** Use the original partner artwork when a seeded logo is missing from storage. */
    public static function partnerLogo(?Media $media): ?string
    {
        if (! $media) {
            return null;
        }

        if ($media->disk !== 'public') {
            return $media->getUrl();
        }

        if ($media->hasGeneratedConversion('logo-small') && ($media->conversions_disk ?: $media->disk) === 'public') {
            $small = $media->getPath('logo-small');
            if (is_file($small) && filesize($small) < $media->size) {
                return asset(ltrim((string) parse_url($media->getUrl('logo-small'), PHP_URL_PATH), '/'));
            }
        }

        if (is_file($media->getPath())) {
            return asset(ltrim((string) parse_url($media->getUrl(), PHP_URL_PATH), '/'));
        }

        $original = 'assets/img/partners/'.basename($media->file_name);

        return is_file(public_path($original)) ? asset($original) : null;
    }

    /** Reserve the natural aspect ratio without opening remote URLs. */
    public static function imageDimensions(string $url): HtmlString
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (! is_string($path) || ! preg_match('~^/(assets|storage)/~', $path) || str_contains($path, '..')) {
            return new HtmlString('');
        }

        $file = str_starts_with($path, '/storage/')
            ? Storage::disk('public')->path(substr($path, 9))
            : public_path(ltrim($path, '/'));
        $size = is_file($file) ? @getimagesize($file) : false;

        return new HtmlString($size ? 'width="'.$size[0].'" height="'.$size[1].'"' : '');
    }

    /**
     * Responsive image from the media library, same markup as img(). Uses the WebP sizes (w400/w800/w1200/w1600)
     * that exist, and the original file until they are made. With no $alt given, the file's own "alt" (custom property) is used.
     */
    public static function media(?Media $media, string $alt = '', int $w = 1200, string $cls = '', bool $eager = false, string $sizes = '(max-width: 800px) 100vw, 50vw', string $style = ''): HtmlString
    {
        if (! $media) {
            return new HtmlString('');
        }
        if ($alt === '') {
            $alt = (string) $media->getCustomProperty('alt', '');
        }
        ['src' => $src, 'srcset' => $srcset] = self::mediaSet($media, $w);
        $load = $eager ? 'fetchpriority="high"' : 'loading="lazy"';

        return new HtmlString(sprintf(
            '<img class="%s" src="%s"%s alt="%s"%s %s decoding="async" %s>',
            e($cls), e($src), $srcset ? ' srcset="'.e($srcset).'" sizes="'.e($sizes).'"' : '', e($alt), $style ? ' style="'.e($style).'"' : '', $load, self::imageDimensions($src)
        ));
    }

    /** Width / height of a picture in the media library, read from its file; null when unknown. */
    public static function mediaRatio(?Media $media): ?float
    {
        if (! $media || ! is_file($path = $media->getPath()) || ! ($size = @getimagesize($path)) || ! $size[1]) {
            return null;
        }

        return round($size[0] / $size[1], 4);
    }

    /**
     * src + srcset of a media file from its WebP sizes (w400/w800/w1200/w1600); the original until they exist.
     * $w is the width wanted for src.
     */
    public static function mediaSet(Media $media, int $w = 1200): array
    {
        $pexelsId = $media->getCustomProperty('pexels_id');

        if ($media->disk === 'public' && ! is_file($media->getPath()) && $pexelsId) {
            $half = (int) round($w / 2);

            return [
                'src' => self::px($pexelsId, $w),
                'srcset' => self::px($pexelsId, $half).' '.$half.'w, '.self::px($pexelsId, $w).' '.$w.'w',
            ];
        }

        $set = [];
        foreach ([400, 800, 1200, 1600] as $width) { // the sizes made by HasResponsiveImages
            if ($media->hasGeneratedConversion('w'.$width)
                && ($media->disk !== 'public' || is_file($media->getPath('w'.$width)))) {
                $set[$width] = $media->getUrl('w'.$width);
            }
        }

        return [
            'src' => $set ? (collect($set)->first(fn ($u, $width) => $width >= $w) ?? end($set)) : $media->getUrl(),
            'srcset' => $set ? collect($set)->map(fn ($u, $width) => $u.' '.$width.'w')->join(', ') : '',
        ];
    }

    /** HTML from the rich editor, cleaned (no scripts, no event attributes). */
    public static function safeHtml(?string $html): HtmlString
    {
        return new HtmlString($html ? Str::sanitizeHtml($html) : '');
    }

    /** Text from a settings field ['ar' => .., 'en' => ..]; falls back to the other language (spec 3.1). */
    /** Plain text from a dashboard field: each line break shows as a line break and **word** shows bold. Escaped. */
    public static function txt(mixed $value): HtmlString
    {
        $html = e(trim(str_replace(["\r\n", "\r"], "\n", (string) $value)));
        $html = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $html);

        return new HtmlString(nl2br($html, false));
    }

    public static function tr(mixed $value, ?string $locale = null): string
    {
        if (! is_array($value)) {
            return (string) $value;
        }
        $locale ??= self::locale();
        $other = $locale === 'ar' ? 'en' : 'ar';

        return (string) (filled($value[$locale] ?? null) ? $value[$locale] : ($value[$other] ?? ''));
    }

    /** URL of a settings media field: a stored path on the public disk, or a full URL. */
    public static function fileUrl(?string $value): ?string
    {
        if (! $value) {
            return null;
        }

        return preg_match('#^https?://#', $value) ? $value : Storage::disk('public')->url($value);
    }

    /** Use a build only while it matches its source, including after direct edits on the server. */
    public static function optimizedAsset(string $source, string $build): string
    {
        return self::asset(self::buildIsCurrent($source, $build) ? $build : $source);
    }

    /**
     * A current CSS build's rules, ready to put in a <style> tag: the page then paints without waiting for a separate
     * stylesheet request. Relative url() paths are made absolute, since the rules no longer sit in assets/css.
     * Null while the build is missing or older than its source (the page links the source file instead).
     */
    public static function inlineCss(string $source, string $build): ?HtmlString
    {
        if (! self::buildIsCurrent($source, $build)) {
            return null;
        }

        $css = (string) file_get_contents(public_path($build), false, null, 20);
        $base = rtrim(asset(dirname(dirname($build))), '/').'/';

        return new HtmlString(str_ireplace(['url(../', '</style'], ['url('.$base, '<\/style'], trim($css)));
    }

    /** True while a build made by tools/build-front.mjs starts with the hash of its current source. */
    private static function buildIsCurrent(string $source, string $build): bool
    {
        $path = public_path($build);
        if (! is_file($path) || ! is_file(public_path($source))) {
            return false;
        }

        $hash = substr(hash_file('sha256', public_path($source)), 0, 16);

        return file_get_contents($path, false, null, 0, 20) === '/*'.$hash.'*/';
    }

    /** Cache-busted asset URL for files we edit (css/js). */
    public static function asset(string $file): string
    {
        $full = public_path($file);

        return asset($file).(is_file($full) ? '?v='.filemtime($full) : '');
    }
}
