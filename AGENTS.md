# AINTIMSystem contributor handoff

Use this repository root for Laravel commands. `composer.json` declares Laravel 13. Use the PHP version and extensions required by the locked dependencies in `composer.lock`.

## Application entry points

- `config/database.php` defines the MySQL application database, the legacy SQL Server connection, and the AINEdu database connection. `config/services.php` defines the portal URLs. Use the configured connections for the environment you are working in.
- `App\Models\User` authenticates against legacy `SY_0050` on SQL Server with `EmpNo` as the user key. Program permissions come from `SY_0055N` through `getNumericALevel()`. Follow existing permission checks when changing controllers or menu items.
- TMS models and observers are in `app/Models/Tms/` and `app/Observers/Tms/`. Follow the shared Blade layout and assets in `resources/views/layouts/app.blade.php` and `public/assets/` when editing the UI.

## AINEdu observations and HG15

- `AinEduObservationSyncService` imports pending portal observations and preserves checklist scores. The importer acknowledges portal records after local and legacy writes succeed. Keep retries safe and prevent older observations from overwriting newer results.
- `ainedu:sync-observations` supports `--trs` for a single session. The existing `ainedu:sync-attendance` worker also imports pending observations, including after attendance closes. See `routes/console.php` and `start_ainedu_sync_worker.bat` for its entry points.
- `SupervisorDashboardController::getOjtData()` refreshes portal observations before returning HG15 OJT scores. Keep the Laravel integration and the pinned `Secret_Code_WPPlugin_Copy` checkout in sync when changing the portal contract.
- Run `php artisan test --filter=AinEduObservationSyncTest` for observation changes. The tests use fake portal responses and in-memory SQLite fixtures for the application and legacy tables.

## Legacy TRS allocation

- `LegacyTrsAllocator` assigns TRS codes on demand to eligible legacy `HR_0020` records. The `trs:backfill` command supports targeting by employee or by exact title and date. Use `--dry-run` to preview changes. See [the deployment runbook](DEPLOY_trs_allocator.md) for operational steps.
