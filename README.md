# Hulul — Laravel 13 + Filament 5

The Hulul agency website and its dashboard. Everything follows **[docs/LARAVEL-SPEC.md](docs/LARAVEL-SPEC.md)**.

## Run locally (Laragon)

1. Start MySQL from Laragon (database: `hulul_laravel`).
2. `composer install`
3. Copy `.env.example` to `.env`, then set `APP_KEY` (`php artisan key:generate`), the database, and `ADMIN_*`.
4. `php artisan migrate --seed` (creates the roles and the first Super Admin from `ADMIN_EMAIL` / `ADMIN_PASSWORD`).
5. `php artisan storage:link`
6. `php artisan serve --port=8010` and open `http://localhost:8010/admin`.

> Moving to another machine or picking up later? Read `docs/HANDOFF.md` first (what is left, setup, what is not in git).

## What is done

| Phase (spec section 10) | Status |
|---|---|
| 1. Foundation | Laravel 13, Filament 5, roles (`super_admin`, `editor`, `seo`), Arabic + English dashboard with RTL, dark mode in Hulul navy, Hulul fonts and colors, collapsible sidebar, customizable login page (spec 7.2) |
| 2. Front in Blade | All 25 pages in both languages (English at `/`, Arabic at `/ar`), clean links, old `*.html` links 301 to the new ones. The markup matches the static site tag for tag (checked page by page). Content is read from `database/data/content.json` until phase 3 moves it to the database |
| 3. Content | All content in the database (services, works, articles, categories, FAQ, testimonials, partners, branches, fixed pages, home, hero, site details, social links, characters), imported by `ContentSeeder`. Arabic/English tabs with a "missing translation" badge: an item shows in a language only when its main fields are filled there (spec 3.1). Every table: search, saved filters, select all, bulk on/off/featured, Excel export (columns + language), on/off toggles with a toast, drag to reorder, show/hide columns, thumbnails, trash with undo. Drafts, scheduled publishing, a signed 1-hour preview link (noindex), and a version history per item (last 30, view changes, compare, restore) (spec 7.10) |
| 4. Works and media | Work types; the 3:4 card cover by mode (full-page website shot that scrolls on hover with a browser bar and domain, video cropped at a focus point, video on a blurred fill, image cropped 3:4 in the dashboard, client logo on the brand color, or the first media image); type label, content icons and a "Visit website" button on the card. The media list (images with zoom, video files, YouTube/Vimeo lite embeds, PDFs with download, website shots in a browser frame with an optional phone frame) in any order. Full-screen viewer (thumbnails, arrows, keyboard, swipe, link becomes `/work/{slug}`, Back closes it). Work page `/work/{slug}` with all media, extra blocks (numbers, palette, before/after, quote, text) and similar works. Dashboard form in tabs with a live card preview and checks (website link, alt text, no publishing without a cover or media). Image sizes 400/800/1200/1600 WebP |
| 5. Blog | Article editor: H2/H3, formatting, Hulul text colors, links with "new tab" and "nofollow", images with alt, tables, and six Hulul blocks (image with caption, gallery, YouTube/Vimeo, service box, consultation or WhatsApp button, article questions with FAQPage data). Table of contents from the headings (side on desktop, folding box on mobile, current section marked), reading time, related articles (same category, then shared service). Categories with their own page `/blog/category/{slug}` and the blog filter. Draft, scheduled (published by the scheduler every minute) and published, with preview. RSS at `/feed` and `/ar/feed`. Drafts count next to "Articles" in the dashboard |

| 6. SEO | Every page: title from a template, description (falls back to the page's short text, then the site default), canonical, robots, hreflang only for the languages the page exists in, Open Graph and X card with a 1200x630 share image (the item's own, then its main image, then a default with the Hulul logo), favicon set and `site.webmanifest` made from one square image. JSON-LD: Organization and WebSite everywhere, a LocalBusiness per branch on home and contact, BreadcrumbList on inner pages, Service, CreativeWork (with VideoObject), BlogPosting, FAQPage, CollectionPage with ItemList on works, blog and categories. Sitemaps `/sitemap.xml` (pages, services, work, blog; hreflang, lastmod, images; no drafts, scheduled, noindex or untranslated items), dynamic `robots.txt`, optional `llms.txt`, IndexNow. 404 page in both languages with a 404 log; redirects (dashboard, with hits) and an automatic 301 when a slug changes. Dashboard: SEO settings, brand and icons, redirects, 404 log with "make a redirect", and an SEO box on every content form (share title, description and image, canonical, noindex, Google and WhatsApp previews, Facebook debugger button) |

## Notes

- Front views: `resources/views/front` (layout, partials, blocks, pages). Helpers: `App\Support\Front` (links, images, dates) and `App\Support\Icons`. Front CSS/JS/images: `public/assets` (copied from the static site as is).
- `database/data/export-static.mjs` exported the static site content to `content.json` (`node database/data/export-static.mjs ../hulul-v2`). It is a one-time bridge; the database replaces it in phase 3.

- Dashboard styling is plain CSS in `public/css/admin.css` (no build step on the server, spec 8.2).
- Fonts: `public/fonts`, one family `Hulul` (Myriad for Latin, Hacen Tunisia for Arabic) in `public/css/admin-fonts.css`.
- Phase 3 shared dashboard pieces: `app/Filament/Support` (`ContentTable`, `ContentForm`, `ContentResource`, `Lang`, `HistoryPage`, `SettingsBase`, base pages in `Pages/`) and `app/Filament/Actions/ExcelExport.php`. A new content type needs a model using `IsContent`, a resource extending `ContentResource`, and four one-line page classes.
- Content seeding: `php artisan migrate:fresh --seed` rebuilds everything (Pexels images are downloaded, works come from `OLD_PORTFOLIO_PATH`, default `../Hulul-eg/public/attachments/portfolio`). Run `php artisan queue:work` for image sizes of later uploads.
- Imported works are flagged "needs review" (their titles were written from the images). Articles, FAQ answers and testimonial quotes also need a review by the Hulul team; testimonials stay hidden on the site until a quote is added.
- Work files: each media-list item keeps a `uid`; its files are in the work's `media` collection with the custom properties `item` (that uid) and `field` (file, poster, cover, mobile). Files of removed items are deleted on save. Extra-block images use the `blocks` collection the same way.
- Scheduler: on the server, run `php artisan schedule:run` every minute (cron). It publishes scheduled articles and works (`content:publish-scheduled`) and rebuilds the sitemaps nightly (`seo:sitemap`).
- Article blocks are stored inside the body of each language (Filament custom blocks), so their texts are in that language. Their images are in `storage/app/public/posts/blocks`; images attached in the text are in `posts/content`.
- `database/data/works` holds two files made for the import: a full-page screenshot of the Hulul site (cover of the "Hulul website" work) and the promo video's poster (taken from the video, since there is no ffmpeg on the server).
- Works imported from the old project (`OLD_PORTFOLIO_PATH`): 11 images, one video and a PDF. Their titles in that database were test data, so the titles were written from the images and every work is flagged "needs review". The Dalia El-Haggar website work stays a draft until its full-page screenshot is uploaded.
- SEO: `App\Support\Seo` builds the head of each page (controllers pass `seo`), `App\Support\Schema` the JSON-LD, `App\Support\Sitemap` the cached sitemaps (cleared on every content save), `App\Support\NotFound` the redirect lookup, 404 log and 404 page. Share images are the `og` conversion (1200x630 JPEG, made on the queue; until it exists the 1200px WebP is used).
- Icons: upload a square PNG (512px or larger) in Brand and icons; `App\Support\Favicons` makes favicon.ico, 16 to 512 PNGs and the iPhone icon in `storage/app/public/branding/icons` (also copied to `public/favicon.ico`). The seeder makes them from the small bundled mark until then.
- External checks (Rich Results Test, Facebook Sharing Debugger, WhatsApp preview) need the site on a public address; run them after deployment (phase 10).
