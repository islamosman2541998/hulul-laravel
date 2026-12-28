<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Settings\GeneralSettings;
use App\Settings\HomeSettings;
use App\Settings\MascotSettings;
use App\Settings\SocialSettings;
use App\Support\Content;
use App\Support\Front;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sets the site language from the route group (en at the root, ar under /ar) and shares with the views:
 * T / V (fixed texts from lang/{ar,en}/front.php with the editable values from the dashboard on top),
 * nav, and site (branches, social links, settings).
 */
class SetFrontLocale
{
    public function handle(Request $request, Closure $next, string $locale = Front::DEFAULT_LOCALE): Response
    {
        self::apply($locale, $request->path());

        return $next($request);
    }

    /** Language from the first path segment (for pages outside the route groups, like the 404 page). */
    public static function localeFromPath(string $path): string
    {
        $first = explode('/', trim($path, '/'))[0];

        return in_array($first, Front::LOCALES, true) && $first !== Front::DEFAULT_LOCALE ? $first : Front::DEFAULT_LOCALE;
    }

    /** Sets the language and the page path, and shares the view data. Also used by the 404 page. */
    public static function apply(string $locale, string $requestPath): void
    {
        app()->setLocale($locale);

        $path = trim($requestPath, '/');
        if ($locale !== Front::DEFAULT_LOCALE) {
            $path = trim(preg_replace('#^'.preg_quote($locale, '#').'(/|$)#', '', $path), '/');
        }
        Front::$path = $path;

        [$T, $V] = self::texts();

        View::share([
            'T' => $T,
            'V' => $V,
            'C' => ['nav' => self::nav()],
            'site' => self::site(),
            'lang' => $locale,
            'rtl' => $T['dir'] === 'rtl',
            'home' => app(HomeSettings::class),
            'mascots' => app(MascotSettings::class),
        ]);
    }

    /**
     * Menu links; Careers only while its page is public (it can be hidden from the dashboard).
     * The success stories page comes after Work, also only while it is public.
     */
    private static function nav(): array
    {
        $nav = array_values(array_filter((array) __('front.nav'), fn (array $n) => $n['key'] !== 'jobs' || (bool) Content::page('jobs')?->isPublic()));

        $stories = Content::page('success-stories');
        if ($stories?->isPublic()) {
            $at = array_search('work', array_column($nav, 'key'), true);
            array_splice($nav, $at === false ? count($nav) : $at + 1, 0, [['key' => 'success-stories', 'label' => __('stories.nav'), 'path' => 'success-stories']]);
        }

        return $nav;
    }

    /** Fixed texts with the dashboard values on top. */
    private static function texts(): array
    {
        $T = __('front.T');
        $V = __('front.V');
        $tr = fn ($v) => Front::tr($v);

        $general = app(GeneralSettings::class);
        $T['footerTag'] = $tr($general->footer_tag);

        // section headings (home settings) -> where the views read them
        $map = [
            'services' => [['V', 'eyebrows.services'], ['T', 'svc.h2'], ['T', 'svc.p']],
            'work' => [['V', 'eyebrows.work'], ['T', 'work.h2'], ['T', 'work.p']],
            'clients' => [['V', 'eyebrows.clients'], ['T', 'clients.h2'], ['T', 'clients.p']],
            'faq' => [['V', 'faq.eyebrow'], ['V', 'faq.h2'], ['V', 'faq.p']],
            'testi' => [['V', 'eyebrows.testi'], ['T', 'testi.h2'], ['T', 'testi.p']],
            'cta' => [['V', 'eyebrows.contact'], ['T', 'contact.h2'], ['T', 'contact.p']],
        ];
        $headings = app(HomeSettings::class)->headings;
        foreach ($map as $section => $targets) {
            foreach (['eyebrow', 'title', 'text'] as $k => $field) {
                $value = $headings[$section][$field] ?? null;
                if ($value && filled($tr($value))) {
                    [$which, $key] = $targets[$k];
                    $which === 'T' ? data_set($T, $key, $tr($value)) : data_set($V, $key, $tr($value));
                }
            }
        }

        // about texts (about page) are used on home too
        if ($about = Content::page('about')) {
            foreach (['lead' => 'h2', 'p1' => 'p1', 'p2' => 'p2', 'cta' => 'cta', 'mission' => 'mission', 'mission_text' => 'missionText', 'vision' => 'vision', 'vision_text' => 'visionText'] as $from => $to) {
                if (filled($v = $about->section($from))) {
                    $T['about'][$to] = $v;
                }
            }
        }

        return [$T, $V];
    }

    /** Contacts in the shape the layout uses. */
    private static function site(): array
    {
        $general = app(GeneralSettings::class);

        return [
            'email' => $general->email,
            'phone' => $general->phone,
            'company_profile' => Front::fileUrl($general->company_profile) ?? asset('assets/files/hulul-company-profile.pdf'),
            'case_study' => Front::fileUrl($general->case_study),
            'branches' => Content::branches()->map(fn (Branch $b) => [
                'key' => $b->key,
                'name' => [app()->getLocale() => $b->name],
                'address' => [app()->getLocale() => (string) $b->address],
                'phones' => collect($b->phones ?? [])->map(fn ($p) => ['label' => $p, 'href' => Branch::tel($p)])->all(),
                'email' => $b->email,
                'whatsapp' => $b->whatsappUrl(),
            ])->all(),
            'social' => collect(app(SocialSettings::class)->links)
                ->filter(fn ($s) => filled($s['url'] ?? null))
                ->map(fn ($s) => ['name' => $s['name'], 'href' => $s['url'], 'icon' => $s['icon']])->values()->all(),
        ];
    }
}
