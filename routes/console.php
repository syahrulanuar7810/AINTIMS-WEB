<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Warisan: Hantar peringatan penilaian secara automatik kepada penyelia setiap hari jam 8:00 PG
Schedule::command('evaluations:send-reminders')->dailyAt('08:00');

// ── Kerja Latar Belakang Automatik TMS (Fasa 5) ───────────────────────────────────
//
// §4.1 — Jadualkan TEE dengan tempoh pemerhatian minimum enam bulan.
//         Dijalankan jam 07:00 setiap hari bagi memastikan TEE sedia sebelum peringatan dihantar.
Schedule::command('tms:trigger-tee')
    ->dailyAt('07:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/tms_trigger_tee.log'))
    ->onFailure(function () {
        \Illuminate\Support\Facades\Log::error('[TMS Scheduler] tms:trigger-tee failed.');
    });

// §4.2 — Hantar e-mel peringatan TEE berperingkat (14, 7, 3, 0 hari sebelum tarikh matang)
//         Dijalankan jam 08:00 setiap hari, selepas trigger-tee selesai.
Schedule::command('tms:send-tee-reminders')
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/tms_tee_reminders.log'))
    ->onFailure(function () {
        \Illuminate\Support\Facades\Log::error('[TMS Scheduler] tms:send-tee-reminders failed.');
    });

// §4.3 — Tandakan TEE BELUM SELESAI (PENDING) yang melepasi tempoh sebagai TERTUNGGAK (OVERDUE)
//         Dijalankan jam 08:30 setiap hari, selepas peringatan selesai diagihkan.
Schedule::command('tms:mark-tee-overdue')
    ->dailyAt('08:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/tms_tee_overdue.log'))
    ->onFailure(function () {
        \Illuminate\Support\Facades\Log::error('[TMS Scheduler] tms:mark-tee-overdue failed.');
    });

// ── Penyelarasan Automatik Portal AINEdu (QR Kehadiran & Kuiz) ─────────────────────
// Selaraskan rekod kehadiran dan penilaian kuiz dari ainedu.ainmedicare.com.my ke pangkalan data tempatan & SQLSRV setiap minit.
Schedule::command('ainedu:sync-attendance')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground();

