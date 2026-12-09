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

## Notes

- Dashboard styling is plain CSS in `public/css/admin.css` (no build step on the server, spec 8.2).
- Fonts: `public/fonts`, one family `Hulul` (Myriad for Latin, Hacen Tunisia for Arabic) in `public/css/admin-fonts.css`.
- Works to import in phase 4: real work images, one video and a PDF from the old project, `C:\laragon\www\Hulul-eg\public\attachments\portfolio`. Their titles in that database are test data, so the titles need writing.
