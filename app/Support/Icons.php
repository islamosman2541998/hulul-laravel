<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/** Inline SVG icons of the front site (same paths as the static build). */
class Icons
{
    private static function sv(string $d): string
    {
        return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true" >'.$d.'</svg>';
    }

    private static function ln(string $d): string
    {
        return '<path d="'.$d.'" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>';
    }

    private static ?array $map = null;

    private static function map(): array
    {
        if (self::$map) {
            return self::$map;
        }
        $globe = '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.5"/>'.self::ln('M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z');

        return self::$map = [
            'arrow' => self::sv(self::ln('M19 12H5m6-6-6 6 6 6')),
            'arrowUp' => self::sv(self::ln('M7 17 17 7M9 7h8v8')),
            'close' => self::sv(self::ln('M6 6l12 12M18 6 6 18')),
            'menu' => self::sv(self::ln('M4 8h16M9 13h11M13 18h7')),
            'play' => self::sv('<path d="M9 7.5v9l7.5-4.5z" fill="currentColor"/>'),
            'plus' => self::sv(self::ln('M12 5v14M5 12h14')),
            // work cards and viewer (phase 4)
            'image' => self::sv('<rect x="3.5" y="5" width="17" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/>'.self::ln('m3.5 16 5-5 4 4 2.5-2.5 5.5 5.5').'<circle cx="15.5" cy="9.5" r="1.5" fill="currentColor"/>'),
            'film' => self::sv('<rect x="3.5" y="6" width="12" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/>'.self::ln('m15.5 10.5 5-3v9l-5-3')),
            'doc' => self::sv(self::ln('M14 3.5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8.5zM14 3.5v5h5M9 13h6M9 16.5h4')),
            'site' => self::sv('<rect x="3" y="4.5" width="18" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.5"/>'.self::ln('M3 9h18M6.5 6.8h.01M9 6.8h.01')),
            'download' => self::sv(self::ln('M12 4v11m-4.5-4.5L12 15l4.5-4.5M5 19.5h14')),
            'quote' => '<svg class="i" viewBox="0 0 48 48" aria-hidden="true"><path d="M20 10C11 13 6 20 6 29v9h14V24h-7c0-6 3-9 8-11zm22 0c-9 3-14 10-14 19v9h14V24h-7c0-6 3-9 8-11z" fill="currentColor"/></svg>',
            'chevL' => self::sv(self::ln('m15 6-6 6 6 6')),
            'chevR' => self::sv(self::ln('m9 6 6 6-6 6')),
            'globe' => self::sv($globe),
            'check' => self::sv(self::ln('m5 12.5 4.5 4.5L19 7.5')),
            'whatsapp' => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.4a.5.5 0 0 0 0-.4l-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.3.8 3.2.7a2.7 2.7 0 0 0 1.8-1.3 2.2 2.2 0 0 0 .1-1.3c0-.1-.2-.2-.4-.3z"/></svg>',
            'facebook' => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.8 1.4-3.8 3.9v2.3H8v3h2.5V21z"/></svg>',
            'instagram' => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="17.3" cy="6.7" r="1.1" fill="currentColor"/></svg>',
            'linkedin' => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.75h4V21H3zM9.5 9.75h3.8v1.6h.06c.53-1 1.83-2.05 3.77-2.05 4.03 0 4.77 2.65 4.77 6.1V21h-4v-4.9c0-1.17-.02-2.68-1.63-2.68-1.64 0-1.89 1.28-1.89 2.6V21h-4z"/></svg>',
            'x' => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.8 3h3.1l-6.8 7.7 8 10.3h-6.2l-4.9-6.3L5.4 21H2.3l7.3-8.2L1.9 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z"/></svg>',
            'link' => self::sv(self::ln('M10 14a4.5 4.5 0 0 0 6.4 0l3.2-3.2a4.5 4.5 0 0 0-6.4-6.4L12 5.6M14 10a4.5 4.5 0 0 0-6.4 0l-3.2 3.2a4.5 4.5 0 0 0 6.4 6.4l1.2-1.2')),
            'youtube' => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.6 7.2a2.6 2.6 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.6 2.6 0 0 0 2.4 7.2 27 27 0 0 0 2 12a27 27 0 0 0 .4 4.8 2.6 2.6 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.6 2.6 0 0 0 1.8-1.8A27 27 0 0 0 22 12a27 27 0 0 0-.4-4.8zM10 15.1V8.9l5.2 3.1z"/></svg>',
        ];
    }

    /** An icon; $cls replaces the default "i" class (e.g. "i i--flip"). */
    public static function get(string $name, ?string $cls = null): HtmlString
    {
        $svg = self::map()[$name] ?? '';
        if ($cls) {
            $svg = preg_replace('/class="i"/', 'class="'.e($cls).'"', $svg, 1);
        }

        return new HtmlString($svg);
    }

    /** Icons of the "Why Hulul" band, in order. */
    public static function why(int $i): HtmlString
    {
        $c = fn ($w) => '<circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="'.$w.'"/>';
        $list = [
            self::sv(self::ln('M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z')),
            self::sv($c('1.4').self::ln('M3 12h18M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z')),
            self::sv(self::ln('M12 3 3 8l9 5 9-5-9-5zM3 12.5l9 5 9-5M3 17l9 5 9-5')),
            self::sv($c('1.4').self::ln('m15.5 8.5-2 5-5 2 2-5 5-2z')),
            self::sv(self::ln('M13 3 5 14h6l-1 7 8-11h-6l1-7z')),
            self::sv(self::ln('M8 12.5 11 15.5a1.5 1.5 0 0 0 2.1 0l4.4-4.4M3 9.5 7.5 5l3 1.5L14 5l3.5 1.5L21 9.5 13 17.5M3 9.5 9 15.5')),
        ];

        return new HtmlString($list[$i] ?? '');
    }
}
