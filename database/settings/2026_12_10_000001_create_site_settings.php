<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Site settings with the current site content as defaults (from database/data/content.json). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $d = json_decode(file_get_contents(database_path('data/content.json')), true);
        $both = fn (callable $get) => ['ar' => $get($d['ar']), 'en' => $get($d['en'])];

        // general
        $this->migrator->add('general.site_name', ['ar' => 'حلول', 'en' => 'Hulul']);
        $this->migrator->add('general.tagline', ['ar' => $d['site']['tagline'], 'en' => 'Solutions beyond expectations']);
        $this->migrator->add('general.footer_tag', $both(fn ($c) => $c['T']['footerTag']));
        $this->migrator->add('general.email', $d['site']['email']);
        $this->migrator->add('general.phone', $d['site']['phone']);
        $this->migrator->add('general.company_profile', null);

        // hero
        $this->migrator->add('hero.eyebrow', $both(fn ($c) => $c['V']['heroEyebrow']));
        $this->migrator->add('hero.line1', $both(fn ($c) => $c['T']['hero']['l1']));
        $this->migrator->add('hero.line2', $both(fn ($c) => $c['T']['hero']['l2']));
        $this->migrator->add('hero.sub', $both(fn ($c) => $c['T']['hero']['sub']));
        $this->migrator->add('hero.body', $both(fn ($c) => $c['T']['hero']['body']));
        $this->migrator->add('hero.primary_text', $both(fn ($c) => $c['T']['hero']['cta2']));
        $this->migrator->add('hero.primary_url', 'start-project');
        $this->migrator->add('hero.secondary_text', $both(fn ($c) => $c['T']['hero']['cta1']));
        $this->migrator->add('hero.video_desktop', $d['heroMedia']['desktop']);
        $this->migrator->add('hero.video_mobile', $d['heroMedia']['mobile']);
        $this->migrator->add('hero.poster', $d['heroMedia']['poster']);

        // home
        $h = fn ($eyebrow, $title, $text = null) => array_filter([
            'eyebrow' => $both($eyebrow), 'title' => $both($title), 'text' => $text ? $both($text) : null,
        ]);
        $this->migrator->add('home.sections', array_map(fn ($k) => ['key' => $k, 'visible' => true], ['about', 'services', 'work', 'clients', 'faq', 'testi', 'cta']));
        $this->migrator->add('home.headings', [
            'services' => $h(fn ($c) => $c['V']['eyebrows']['services'], fn ($c) => $c['T']['svc']['h2'], fn ($c) => $c['T']['svc']['p']),
            'work' => $h(fn ($c) => $c['V']['eyebrows']['work'], fn ($c) => $c['T']['work']['h2'], fn ($c) => $c['T']['work']['p']),
            'clients' => $h(fn ($c) => $c['V']['eyebrows']['clients'], fn ($c) => $c['T']['clients']['h2'], fn ($c) => $c['T']['clients']['p']),
            'faq' => $h(fn ($c) => $c['V']['faq']['eyebrow'], fn ($c) => $c['V']['faq']['h2'], fn ($c) => $c['V']['faq']['p']),
            'testi' => $h(fn ($c) => $c['V']['eyebrows']['testi'], fn ($c) => $c['T']['testi']['h2'], fn ($c) => $c['T']['testi']['p']),
            'cta' => $h(fn ($c) => $c['V']['eyebrows']['contact'], fn ($c) => $c['T']['contact']['h2'], fn ($c) => $c['T']['contact']['p']),
        ]);
        $this->migrator->add('home.services_count', 10);
        $this->migrator->add('home.services_source', 'all');
        $this->migrator->add('home.services_ids', []);
        $this->migrator->add('home.work_count', 6);
        $this->migrator->add('home.work_source', 'latest');
        $this->migrator->add('home.work_ids', []);
        $this->migrator->add('home.faq_count', 10);
        $this->migrator->add('home.testi_count', 10);
        $this->migrator->add('home.testi_interval', 3);
        $this->migrator->add('home.clients_speed', 55);
        $this->migrator->add('home.clients_second_row', true);
        $this->migrator->add('home.numbers', array_map(fn ($n, $i) => [
            'value' => $n['value'], 'prefix' => $n['prefix'], 'suffix' => $n['suffix'],
            'label' => ['ar' => $d['ar']['numbers'][$i]['label'], 'en' => $d['en']['numbers'][$i]['label']],
        ], $d['ar']['numbers'], array_keys($d['ar']['numbers'])));

        // mascots
        $this->migrator->add('mascots.walker', true);
        $this->migrator->add('mascots.whatsapp', true);
        $this->migrator->add('mascots.back_to_top', true);

        // social
        $this->migrator->add('social.links', array_map(fn ($s) => ['name' => $s['name'], 'url' => $s['href'], 'icon' => $s['icon']], $d['site']['social']));
    }
};
