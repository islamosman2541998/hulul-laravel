<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Home page sections (spec 7.4): order, show/hide, headings and counts. */
class HomeSettings extends Settings
{
    /** [['key' => 'services', 'visible' => true], ...] in display order. */
    public array $sections;

    /** ['services' => ['eyebrow' => [ar, en], 'title' => [...], 'text' => [...]], ...] */
    public array $headings;

    public int $services_count;

    /** Legacy setting retained for existing settings records. */
    public string $services_source;

    public array $services_ids;

    public int $work_count;

    /** Legacy setting retained for existing settings records. */
    public string $work_source;

    public array $work_ids;

    public int $faq_count;

    public int $testi_count;

    /** seconds between slides */
    public int $testi_interval;

    /** seconds for one loop of the logos strip */
    public int $clients_speed;

    public bool $clients_second_row;

    /** how the partner logos show: 'marquee' (moving strip) or 'grid' (fixed grid) */
    public string $clients_layout;

    /** grid: how many logos, the first ones in the partners' order */
    public int $clients_grid_count;

    /** [['value' => 1256, 'prefix' => '+', 'suffix' => '', 'label' => [ar, en]], ...] */
    public array $numbers;

    /** video under the about section (path on the public disk, or a full link); empty = the default video in public/assets/video */
    public ?string $about_video;

    /** image shown before the about video plays (optional) */
    public ?string $about_poster;

    /** what shows under the about section: 'none', 'image' (one per language) or 'video' */
    public string $about_media;

    /** the about banner image for each language (empty = the default one in public/assets/img/about) */
    public ?string $about_image_ar;

    public ?string $about_image_en;

    /** "Our mission" (after the hero): ['eyebrow' => [ar, en], 'words' => [[ar, en], ...], 'text' => [...], 'tagline' => [...]] */
    public array $mission;

    /** "Who we serve": eyebrow, title, note, items [['tag' => 'LEAD', 'title' => [ar, en], 'text' => [...]], ...] */
    public array $audiences;

    /** client success stories: eyebrow, title, text, button, url, items [['stat' => '5x', 'stat_label', 'title', 'sector', 'period' => [ar, en]], ...] */
    public array $success;

    /** ad campaign numbers: eyebrow, title, note, items [['prefix' => '+', 'value' => '10.3', 'suffix' => 'M', 'label' => [ar, en]], ...] */
    public array $ads;

    /** "Why Hulul" (home and about page): eyebrow, title, items [['icon' => 'globe', 'title' => [ar, en], 'text' => [...]], ...] */
    public array $why;

    /** ways to work together and how we work: eyebrow, title, models_title, models, steps_title, steps, button, url */
    public array $engage;

    public static function group(): string
    {
        return 'home';
    }

    public const SECTIONS = ['mission', 'about', 'audiences', 'services', 'work', 'success', 'ads', 'clients', 'testi', 'why', 'engage', 'faq', 'cta'];
}
