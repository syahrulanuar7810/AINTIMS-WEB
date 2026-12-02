<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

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

## HG08 attendance clocking

The Laravel public attendance page and the updated AINEdu portal alternate clock-in and clock-out for each participant and session, starting with clock-in each day. Before clock-out, staff are shown the time of the current day's clock-in and must confirm. HG08 generates a QR for the separate AINEdu portal; its clock-out flow requires the corresponding WordPress plugin changes to be deployed and configured. HG08 imports portal check-ins and clock events using their original timestamps. Switching tabs does not control QR availability.

Deploy both attendance clock MySQL migrations before using this feature. After the WordPress clock-event endpoint is deployed and verified, configure `AINEDU_CLOCK_EVENTS_TOKEN` to match its secret and enable `AINEDU_CLOCK_EVENTS_ENABLED`. Until then, leave the flag disabled. HG08 polls for portal updates while a session is selected. The existing `ainedu:sync-attendance` scheduler or worker also imports portal attendance and retries pending SQL Server updates; ensure it is running and monitor its logs for synchronization failures. Event history stays in MySQL.

## Credentials and production sync

Set SQL Server passwords in the deployment environment using `DB_MAIN_PASSWORD`, `LEGACY_SQLSRV_PASSWORD`, `DB_PQ_PASSWORD`, and `DB_AINData_PASSWORD` for connections in use. Set `AINEDU_API_TOKEN` to a new secret and configure the same token in the AINEdu integration settings. These credentials have no built-in defaults.

The `database:sync-production` command also requires `DB_SOURCE_HOST`, `DB_SOURCE_DATABASE`, `DB_SOURCE_USERNAME`, and `DB_SOURCE_PASSWORD`; set `DB_SOURCE_PORT` if needed. Store secrets in the server's `.env`, not in source control. Refresh Laravel's configuration cache after changing environment settings.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
