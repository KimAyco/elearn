# elearning

University SaaS e-learning system built with Laravel. Includes enrollment, billing, PayMongo (GCash/Maya) payments, grades, and LMS features.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. This project uses Laravel for:

- [Simple, fast routing engine](https://laravel.com/docs/routing)
- [Database ORM (Eloquent)](https://laravel.com/docs/eloquent) and [migrations](https://laravel.com/docs/migrations)
- [Session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage

## Setup

1. Clone the repo and `cd` into the project.
2. Copy `.env.example` to `.env` and set your database and API keys (e.g. `PAYMONGO_SECRET_KEY`, `PAYMONGO_PUBLIC_KEY`).
3. Run `composer install`, `php artisan key:generate`, and `php artisan migrate`.
4. For document uploads (enrollment, registrar, AI setup, quiz attachments), set `upload_max_filesize` and `post_max_size` in `php.ini` to at least **25M** (and match any reverse-proxy body size limit) so large files reach Laravel validation.

## Hostinger Deployment (public_html + eduplatform)

This project includes a packaging script that prepares a Hostinger-ready folder structure without changing local development layout.

1. From the project root, run:
   - `powershell -ExecutionPolicy Bypass -File .\scripts\build-hostinger-package.ps1`
2. The script creates:
   - `dist-hostinger/public_html` (upload all contents to Hostinger `public_html`)
   - `dist-hostinger/eduplatform` (upload as sibling folder named `eduplatform`)
3. On Hostinger, ensure `public_html/index.php` can access `../eduplatform/vendor/autoload.php`.
4. In the `eduplatform` folder on the server:
   - Create/update `.env` with production values.
   - Run `php artisan key:generate --force` (only if app key is missing).
   - Run `php artisan migrate --force`.
   - Run `php artisan config:cache` and `php artisan route:cache`.
5. Ensure writable permissions for:
   - `eduplatform/storage`
   - `eduplatform/bootstrap/cache`

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
