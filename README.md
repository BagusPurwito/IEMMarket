<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## IEMMarket hosting deployment

1. Use PHP 8.3+ with the required Laravel extensions, Composer, and MySQL/MariaDB. Enable GD with WebP support for product and dispute images.
2. Upload the project outside the public web root where possible. Point the domain document root to `public/`; keep `.env`, `vendor/`, and source files private.
3. Set `APP_ENV=production`, `APP_DEBUG=false`, a production `APP_URL`, database credentials, `FILESYSTEM_DISK`, and `RAJAONGKIR_API_KEY` / `RAJAONGKIR_BASE_URL` when courier API rates are enabled. Keep OAuth and payment credentials in `.env` only.
4. Run `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, `php artisan migrate --force`, and `php artisan storage:link`. Set writable permissions for `storage/` and `bootstrap/cache/`.
5. Add a cron entry to run `php artisan schedule:run` every minute. Laravel then runs `iemmarket:sync-states` hourly to cancel unpaid expired orders, expire negotiations, and remove old unreferenced managed images.
6. Configure HTTPS, session and cache storage, email delivery, backups, and payment confirmation for the selected payment methods. The included payment confirmation endpoint is a local/manual workflow; connect a verified payment provider webhook before accepting automatic online payments.

For a VPS, run `php artisan optimize` after deployment and reload PHP-FPM. On shared hosting, build frontend assets locally if Node.js is unavailable on the server, then upload `public/build/` with the release.

### Release package checklist

- Install production PHP dependencies with `composer install --no-dev --optimize-autoloader`.
- Build assets with `npm ci` and `npm run build`, then leave `node_modules/` out of the upload. Keep `public/build/` in the release.
- Run `php artisan optimize:clear` in the release checkout before packaging. Do not package compiled views, framework cache data, test disk files, `public/hot`, or `.phpunit.result.cache`.
- Exclude `.agents/`, `AGENTS.md`, `tests/`, and `phpunit.xml`. The `.gitattributes` export rules omit these local instructions and test files from `git archive` packages.
- Keep `.env` and existing user uploads out of cleanup steps. Install `vendor/` without dev dependencies when Composer is unavailable on the host.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
