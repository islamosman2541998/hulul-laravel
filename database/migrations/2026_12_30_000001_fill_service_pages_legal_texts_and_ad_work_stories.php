<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SEO content, December 2026 (Search Console review): the privacy and terms pages get their full text, every service
 * page gets a long text and its own questions, and each ad campaign work gets the story behind its numbers from the
 * matching success story. Only what is still empty (or the "added before launch" placeholder) is filled, so anything
 * written in the dashboard is kept; running it twice changes nothing.
 */
return new class extends Migration
{
    /** Ad campaign work (slug) => the success story with the same numbers (slug). */
    private const AD_WORK_STORIES = [
        'ad-campaign-higher-return-on-a-bigger-budget' => 'ecommerce-snapchat-15m-sales',
        'ad-campaign-from-views-to-sales' => 'ecommerce-snapchat-views-to-sales',
        'ad-campaign-from-losing-money-to-making-money' => 'ecommerce-snapchat-losing-to-profit',
        'ad-campaign-donation-season-with-scaled-spend' => 'non-profit-snapchat-donations',
        'ad-campaign-thousands-of-low-cost-conversions' => 'non-profit-tiktok-conversions',
        'ad-campaign-millions-of-views-for-cents' => 'awareness-snapchat-video-views',
        'ad-campaign-95-sales-campaigns-for-egyptian-stores' => 'egypt-ecommerce-meta-sales',
        'ad-campaign-flower-shop-with-low-cost-per-purchase' => 'flower-shop-meta-orders',
        'ad-campaign-phone-store-driving-messages' => 'phone-store-meta-messages',
        'ad-campaign-half-the-cost-per-lead' => 'real-estate-meta-leads',
        'ad-campaign-wide-reach-for-a-restaurant-at-low-cost' => 'restaurant-meta-reach',
        'ad-campaign-sales-and-app-installs-from-one-account' => 'water-delivery-google-youtube',
        'ad-campaign-one-service-offer-on-every-platform' => 'car-services-customer-chats',
        'ad-campaign-clinics-and-medical-centers' => 'medical-clinics-traffic-messages',
    ];

    /** A legal page body shorter than this (tags removed) is the placeholder, not a written policy. */
    private const PLACEHOLDER_MAX = 300;

    public function up(): void
    {
        $this->legalPages();
        $this->servicePages();
        $this->adWorkStories();
    }

    public function down(): void
    {
        // content only: texts filled here are edited in the dashboard from now on
    }

    private function legalPages(): void
    {
        foreach (require database_path('data/legal-pages.php') as $key => $texts) {
            $page = DB::table('pages')->where('key', $key)->first();
            if (! $page) {
                continue;
            }
            $body = $this->decode($page->body);
            $changed = false;
            foreach ($texts as $locale => $html) {
                if (mb_strlen(trim(strip_tags((string) ($body[$locale] ?? '')))) < self::PLACEHOLDER_MAX) {
                    $body[$locale] = $html;
                    $changed = true;
                }
            }
            if ($changed) {
                DB::table('pages')->where('id', $page->id)->update(['body' => $this->encode($body), 'updated_at' => now()]);
            }
        }
    }

    private function servicePages(): void
    {
        foreach (glob(database_path('data/service-pages/*.php')) as $file) {
            $service = DB::table('services')->where('slug', basename($file, '.php'))->whereNull('deleted_at')->first();
            if (! $service) {
                continue;
            }
            $data = require $file;

            $body = $this->decode($service->body);
            $filled = false;
            foreach ($data['body'] as $locale => $html) {
                if (blank(strip_tags((string) ($body[$locale] ?? '')))) {
                    $body[$locale] = $html;
                    $filled = true;
                }
            }
            if ($filled) {
                DB::table('services')->where('id', $service->id)->update(['body' => $this->encode($body), 'updated_at' => now()]);
            }

            if (DB::table('faqs')->where('service_id', $service->id)->exists()) {
                continue;
            }
            foreach ($data['faqs'] as $i => $faq) {
                DB::table('faqs')->insert([
                    'question' => $this->encode(['ar' => $faq['ar'][0], 'en' => $faq['en'][0]]),
                    'answer' => $this->encode(['ar' => $faq['ar'][1], 'en' => $faq['en'][1]]),
                    'show_on_home' => false,
                    'service_id' => $service->id,
                    'status' => 'published',
                    'published_at' => now(),
                    'is_active' => true,
                    'sort_order' => $i + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function adWorkStories(): void
    {
        foreach (self::AD_WORK_STORIES as $workSlug => $storySlug) {
            $work = DB::table('projects')->where('slug', $workSlug)->whereNull('deleted_at')->first();
            $story = DB::table('success_stories')->where('slug', $storySlug)->whereNull('deleted_at')->first();
            if (! $work || ! $story) {
                continue;
            }
            $blocks = $this->decode($work->extra_blocks);
            if (collect($blocks)->contains(fn ($block) => ($block['type'] ?? null) === 'text')) {
                continue; // the work already has its own text
            }
            $body = ['ar' => $this->storyHtml($story, 'ar', $storySlug), 'en' => $this->storyHtml($story, 'en', $storySlug)];
            if (blank(strip_tags($body['ar'])) && blank(strip_tags($body['en']))) {
                continue;
            }
            $blocks[] = ['type' => 'text', 'data' => [
                'title' => ['ar' => 'القصة وراء الأرقام', 'en' => 'The story behind the numbers'],
                'body' => $body,
            ]];
            DB::table('projects')->where('id', $work->id)->update(['extra_blocks' => $this->encode($blocks), 'updated_at' => now()]);
        }
    }

    /** The challenge, what we did, the result and the numbers of a story, then a link to it on the success stories page. */
    private function storyHtml(object $story, string $locale, string $slug): string
    {
        $text = fn (string $field) => trim((string) ($this->decode($story->{$field})[$locale] ?? ''));
        $label = fn (string $key) => __("stories.{$key}", [], $locale);
        $html = '';
        $steps = [
            'challenge' => $label($story->category === 'business' ? 'start' : 'challenge'),
            'solution' => $label('solution'),
            'result' => $label('result'),
        ];
        foreach ($steps as $field => $heading) {
            if (filled($text($field))) {
                $html .= '<h3>'.e($heading).'</h3><p>'.e($text($field)).'</p>';
            }
        }
        $metrics = collect($this->decode($story->metrics)[$locale] ?? [])
            ->filter(fn ($m) => is_array($m) && filled($m['value'] ?? null));
        if ($metrics->isNotEmpty()) {
            $html .= '<h3>'.e($label('numbers')).'</h3><ul>'
                .$metrics->map(fn (array $m) => '<li><strong>'.e($m['value']).'</strong> '.e($m['label'] ?? '').'</li>')->join('')
                .'</ul>';
        }
        if ($html === '') {
            return '';
        }
        $url = ($locale === 'ar' ? '/ar' : '').'/success-stories#'.$slug;
        $more = $locale === 'ar' ? 'اقرأ القصة في صفحة قصص النجاح' : 'Read the story on our success stories page';

        return $html.'<p><a href="'.$url.'">'.$more.'</a></p>';
    }

    /** @return array<array-key, mixed> */
    private function decode(?string $json): array
    {
        $value = $json ? json_decode($json, true) : null;

        return is_array($value) ? $value : [];
    }

    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
};
