<?php

/**
 * The default /llms.txt: a short guide to the site for AI assistants (llmstxt.org format), used by SeoSeeder and
 * migration 2026_12_30_000002. {services} and {services_ar} are replaced on every request with the services shown
 * on the site (SeoController::llms), so the list never goes stale when a service is added, renamed or hidden.
 *
 * @return Closure(string): string the text, given the site address without a trailing slash
 */
return fn (string $base): string => <<<TXT
# Hulul (حلول)

> Hulul is a marketing, creative and technology agency working across Egypt and Saudi Arabia since 2018, with an office in each. The site is in Arabic (/ar) and English (/).

Offices: Cairo, Egypt (7 Abdelrahman Hussein St., Dokki) and Jeddah, Saudi Arabia (King Fahd Road, Al-Sharafiyah). Email: info@hululeg.com.

## Main pages
- [About Hulul]({$base}/about): who we are and how we work
- [Services]({$base}/services): all our services in one place
- [Work]({$base}/work): our portfolio of branding, social media, ad campaigns, video, websites, printing and exhibition booths
- [Client success stories]({$base}/success-stories): results from client campaigns, with the numbers, by sector
- [Blog]({$base}/blog): articles on marketing, branding, content and websites
- [Contact]({$base}/contact): phone, email, WhatsApp and office addresses
- [Start a project]({$base}/start-project): request a proposal for your project
- [Careers]({$base}/jobs): open jobs at Hulul

## Services
{services}

## Arabic
- [الرئيسية]({$base}/ar)
- [من نحن]({$base}/ar/about)
- [خدماتنا]({$base}/ar/services)
- [أعمالنا]({$base}/ar/work)
- [قصص النجاح]({$base}/ar/success-stories)
- [المدونة]({$base}/ar/blog)
- [تواصل معنا]({$base}/ar/contact)
- [ابدأ مشروعك]({$base}/ar/start-project)

## الخدمات (بالعربية)
{services_ar}

## Optional
- [Privacy policy]({$base}/privacy)
- [Terms and conditions]({$base}/terms)
- [Sitemap]({$base}/sitemap.xml)

TXT;
