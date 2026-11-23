<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Hemaiah API documentation

Interactive reference (Swagger UI): [public/api-docs](public/api-docs/index.html), served at `/api-docs/` (for example `http://127.0.0.1:8000/api-docs/` after `php artisan serve`).

Guide: [docs/api/README.md](docs/api/README.md)

OpenAPI specification: [docs/api/openapi.json](docs/api/openapi.json)

Regenerate after route or validation changes with `composer docs:api`.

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

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).


## qr code generation is immagic for laravel

should install this on any server 
sudo apt install php8.2-imagick

## Corrective Work Orders - SLA calculation (API fields)

Corrective work orders store SLA targets on the `work_orders` row:

- `target_response_at`
- `target_resolution_at`

Targets are set at creation time from `site_service_slas` (by `site_id + service_type + priority`) and are stored as absolute timestamps.

### SLA freezing (On Hold)

When a work order is set **ON_HOLD**, SLA counting is frozen:

- `on_hold_started_at` is set to the time the hold started
- when leaving hold, the system:
  - adds the hold duration (in minutes) into `sla_frozen_minutes`
  - clears `on_hold_started_at`
  - extends `target_response_at` / `target_resolution_at` forward by the hold duration

This means the stored targets always represent the *real due dates* including pauses.

### Time tracking fields returned by the API

In `CorrectiveWorkOrderResource`, the API returns:

- `time_tracking.total_minutes`:
  - minutes from `created_at` → `completed_at` (or `closed_at`; otherwise `now()` for active)
- `time_tracking.frozen_minutes`:
  - `sla_frozen_minutes` (stored total) +
  - if currently on hold: minutes from `on_hold_started_at` → end time
- `time_tracking.active_sla_minutes`:
  - `total_minutes - frozen_minutes`

This matches the dashboard cards:
`Total Duration = Active SLA Time + Frozen Time`

### SLA performance fields returned by the API

The API returns `sla_performance` for both response and resolution:

- `expected_minutes`:
  - derived from stored targets minus frozen time:
    - `expected_response = diff_minutes(created_at, target_response_at) - frozen_minutes`
    - `expected_resolution = diff_minutes(created_at, target_resolution_at) - frozen_minutes`
  - (targets are extended during holds; subtracting frozen returns the base SLA minutes from site config)
- `actual_minutes`:
  - response: `diff_minutes(created_at, responded_at)`
  - resolution: `diff_minutes(created_at, completed_at)` (or `closed_at`)
- `variance_minutes`:
  - `actual_minutes - expected_minutes` (negative is better)
- `met`:
  - `variance_minutes <= 0`

Notes:
- Response SLA usually happens before any hold; we do not attempt to subtract hold minutes from `actual_response_minutes`.

