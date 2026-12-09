# Hulul — Laravel 13 + Filament 5

The Hulul agency website and its dashboard. Everything follows **[docs/LARAVEL-SPEC.md](docs/LARAVEL-SPEC.md)**.

## Run locally (Laragon)

1. Start MySQL from Laragon (database: `hulul_laravel`).
2. `composer install`
3. Copy `.env.example` to `.env`, then set `APP_KEY` (`php artisan key:generate`), the database, and `ADMIN_*`.
4. `php artisan migrate --seed` (creates the roles and the first Super Admin from `ADMIN_EMAIL` / `ADMIN_PASSWORD`).
5. `php artisan storage:link`
6. `php artisan serve --port=8010` and open `http://localhost:8010/admin`.

## What is done

| Phase (spec section 10) | Status |
|---|---|
| 1. Foundation | Laravel 13, Filament 5, roles (`super_admin`, `editor`, `seo`), Arabic + English dashboard with RTL, dark mode in Hulul navy, Hulul fonts and colors, collapsible sidebar, customizable login page (spec 7.2) |
| 2. Front in Blade | All 25 pages in both languages (English at `/`, Arabic at `/ar`), clean links, old `*.html` links 301 to the new ones. The markup matches the static site tag for tag (checked page by page). Content is read from `database/data/content.json` until phase 3 moves it to the database |
| 3. Content | All content in the database (services, works, articles, categories, FAQ, testimonials, partners, branches, fixed pages, home, hero, site details, social links, characters), imported by `ContentSeeder`. Arabic/English tabs with a "missing translation" badge: an item shows in a language only when its main fields are filled there (spec 3.1). Every table: search, saved filters, select all, bulk on/off/featured, Excel export (columns + language), on/off toggles with a toast, drag to reorder, show/hide columns, thumbnails, trash with undo. Drafts, scheduled publishing, a signed 1-hour preview link (noindex), and a version history per item (last 30, view changes, compare, restore) (spec 7.10) |

## Notes

- Front views: `resources/views/front` (layout, partials, blocks, pages). Helpers: `App\Support\Front` (links, images, dates) and `App\Support\Icons`. Front CSS/JS/images: `public/assets` (copied from the static site as is).
- `database/data/export-static.mjs` exported the static site content to `content.json` (`node database/data/export-static.mjs ../hulul-v2`). It is a one-time bridge; the database replaces it in phase 3.

- Dashboard styling is plain CSS in `public/css/admin.css` (no build step on the server, spec 8.2).
- Fonts: `public/fonts`, one family `Hulul` (Myriad for Latin, Hacen Tunisia for Arabic) in `public/css/admin-fonts.css`.
- Phase 3 shared dashboard pieces: `app/Filament/Support` (`ContentTable`, `ContentForm`, `ContentResource`, `Lang`, `HistoryPage`, `SettingsBase`, base pages in `Pages/`) and `app/Filament/Actions/ExcelExport.php`. A new content type needs a model using `IsContent`, a resource extending `ContentResource`, and four one-line page classes.
- Content seeding: `php artisan migrate:fresh --seed` rebuilds everything (Pexels images are downloaded, works come from `OLD_PORTFOLIO_PATH`, default `../Hulul-eg/public/attachments/portfolio`). Run `php artisan queue:work` for image sizes of later uploads.
- Imported works are flagged "needs review" (their titles were written from the images). Articles, FAQ answers and testimonial quotes also need a review by the Hulul team; testimonials stay hidden on the site until a quote is added.
- Works to import in phase 4: real work images, one video and a PDF from the old project, `C:\laragon\www\Hulul-eg\public\attachments\portfolio`. Their titles in that database are test data, so the titles need writing.
