<?php

/*
 * Client testimonials for the home page (TestimonialsSeeder).
 *
 * Write what each client actually said (from a message, a call or a review), in their own words.
 * A client with an empty quote is skipped. The seeder does nothing until at least one quote is filled in.
 *
 * - quote:     ar and/or en; a language without a quote does not show this client.
 * - role:      optional, e.g. 'مدير التسويق' / 'Marketing manager'.
 * - work_tags: optional, what Hulul did for them (shown as small tags).
 * - logo:      optional, a file name in database/data/testimonials/ (png, webp, svg).
 * - keep_color: true keeps the logo's colours; false shows it white.
 */
return [
    [
        'client_name' => ['ar' => 'EPD Egy Plan Developments', 'en' => 'EPD Egy Plan Developments'],
        'role' => ['ar' => '', 'en' => ''],
        'quote' => ['ar' => '', 'en' => ''],
        'work_tags' => ['ar' => ['تصميمات السوشيال ميديا'], 'en' => ['Social media designs']],
        'logo' => null,
        'keep_color' => false,
    ],
    [
        'client_name' => ['ar' => 'District 4 Developments', 'en' => 'District 4 Developments'],
        'role' => ['ar' => '', 'en' => ''],
        'quote' => ['ar' => '', 'en' => ''],
        'work_tags' => ['ar' => ['تصميمات السوشيال ميديا'], 'en' => ['Social media designs']],
        'logo' => null,
        'keep_color' => false,
    ],
    [
        'client_name' => ['ar' => 'جمعية إكرام المسنين', 'en' => 'Ekram Elderly Care Association'],
        'role' => ['ar' => '', 'en' => ''],
        'quote' => ['ar' => '', 'en' => ''],
        'work_tags' => ['ar' => ['فيديو تعريفي'], 'en' => ['Promotional video']],
        'logo' => null,
        'keep_color' => false,
    ],
    [
        'client_name' => ['ar' => 'واحة الشوربجي', 'en' => 'El Shorbagy Oasis'],
        'role' => ['ar' => '', 'en' => ''],
        'quote' => ['ar' => '', 'en' => ''],
        'work_tags' => ['ar' => [], 'en' => []],
        'logo' => null,
        'keep_color' => false,
    ],
    [
        'client_name' => ['ar' => 'Tetra Pharma', 'en' => 'Tetra Pharma'],
        'role' => ['ar' => '', 'en' => ''],
        'quote' => ['ar' => '', 'en' => ''],
        'work_tags' => ['ar' => [], 'en' => []],
        'logo' => null,
        'keep_color' => false,
    ],
    [
        'client_name' => ['ar' => 'مطعم لقمة بلدي', 'en' => 'Lokmet Balady Restaurant'],
        'role' => ['ar' => '', 'en' => ''],
        'quote' => ['ar' => '', 'en' => ''],
        'work_tags' => ['ar' => [], 'en' => []],
        'logo' => null,
        'keep_color' => false,
    ],
];
