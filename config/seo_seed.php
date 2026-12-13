<?php

/*
 * Values for database/seeders/SeoSeeder.php. They live here (not read with env() in the seeder) so they still
 * work on a server where the config is cached (php artisan config:cache).
 */
return [
    // true replaces texts written in the dashboard; false fills empty fields only
    'force' => (bool) env('SEO_SEED_FORCE', false),
    'indexnow' => (bool) env('SEO_INDEXNOW', true),

    'verification' => [
        'google_verification' => env('SEO_GOOGLE_VERIFICATION'),
        'bing_verification' => env('SEO_BING_VERIFICATION'),
        'yandex_verification' => env('SEO_YANDEX_VERIFICATION'),
    ],

    // null leaves the dashboard setting as it is
    'cookie_banner' => env('TRACKING_COOKIE_BANNER'),

    'platforms' => [
        'gtm' => env('TRACKING_GTM_ID'),
        'ga4' => env('TRACKING_GA4_ID'),
        'google_ads' => env('TRACKING_GOOGLE_ADS_ID'),
        'meta' => env('TRACKING_META_PIXEL_ID'),
        'tiktok' => env('TRACKING_TIKTOK_PIXEL_ID'),
        'snapchat' => env('TRACKING_SNAPCHAT_PIXEL_ID'),
        'x' => env('TRACKING_X_PIXEL_ID'),
        'linkedin' => env('TRACKING_LINKEDIN_PARTNER_ID'),
        'pinterest' => env('TRACKING_PINTEREST_TAG_ID'),
        'clarity' => env('TRACKING_CLARITY_ID'),
    ],

    'events' => [
        'google_ads_lead_label' => env('TRACKING_GOOGLE_ADS_LEAD_LABEL'),
        'google_ads_whatsapp_label' => env('TRACKING_GOOGLE_ADS_WHATSAPP_LABEL'),
        'x_lead_event_id' => env('TRACKING_X_LEAD_EVENT_ID'),
        'x_contact_event_id' => env('TRACKING_X_CONTACT_EVENT_ID'),
        'linkedin_lead_conversion_id' => env('TRACKING_LINKEDIN_LEAD_CONVERSION_ID'),
        'linkedin_contact_conversion_id' => env('TRACKING_LINKEDIN_CONTACT_CONVERSION_ID'),
    ],
];
