<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\AutoSyncMirrorService;
use App\Services\Training\AttendanceClockService;

class SyncAinEduAttendanceWorker extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ainedu:sync-attendance {--trs= : Specific TRS code to sync} {--daemon : Run continuously as a background worker} {--sleep=4 : Seconds to sleep between daemon polls}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Poll AINEdu for attendance, quizzes, and practical evaluations and sync them to AINTIMS and SQL Server';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $trs = $this->option('trs');
        $daemon = (bool)$this->option('daemon');
        $sleep = max(2, (int)$this->option('sleep'));

        if ($daemon) {
            $this->info("AINEdu sync worker started in daemon mode (waiting {$sleep}s between passes).");
            $this->info("Press Ctrl+C to stop.");
            while (true) {
                try {
                    $this->performSync($trs);
                } catch (\Throwable $e) {
                    $this->error("Worker error: " . $e->getMessage());
                }
                sleep($sleep);
            }
        } else {
            $this->info('Running one pass of AINEdu synchronization.');
            return $this->performSync($trs) ? 0 : 1;
        }
    }

    /**
     * Perform the actual synchronization cycle.
     */
    protected function performSync(?string $trs): bool
    {
        // Observations can be submitted long after attendance closes. Poll the portal queue
        // before looking for active sessions so an empty roster or an HG08 failure can't skip it.
        $syncedAll = $this->call('ainedu:sync-observations', $trs === null ? [] : ['--trs' => $trs]) === self::SUCCESS;
        try {
            if (AttendanceClockService::clockStorageReady()) {
                $clockSynced = app(AttendanceClockService::class)->syncPending($trs ? trim($trs) : null);
                $syncedAll = $syncedAll && $clockSynced;
            } else {
                $this->warn('Attendance clock migration has not been applied; clock synchronization is unavailable.');
            }
        } catch (\Throwable $e) {
            Log::error('Attendance clock synchronization could not run.', ['exception' => $e]);
            $this->error('Unable to synchronize attendance clock records.');
            $syncedAll = false;
        }

        $trsList = [];
        if (!empty($trs)) {
            $trsList = [trim($trs)];
        } else {
            // Find active training sessions to check on AINEdu
            try {
                $trsList = DB::table('HR_0026')
                    ->whereIn('Status', ['OPEN', 'IN_PROGRESS', 'Active', 'ACTIVE', 'Yes', 'CONFIRMED'])
                    ->orWhereDate('TSDate', '>=', now()->subDays(14))
                    ->pluck('TRS')
                    ->map(fn($t) => trim($t))
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
            } catch (\Throwable $e) {
                Log::error('AINEdu worker could not load active training sessions.', ['exception' => $e]);
                $this->error('Unable to load active training sessions for AINEdu synchronization.');
                return false;
            }
        }

        foreach ($trsList as $targetTrs) {
            try {
                $res = AutoSyncMirrorService::syncAinEduSessionRecords($targetTrs);
                if (empty($res['success'])) {
                    $syncedAll = false;
                    $this->warn($res['message'] ?? "Sync failed for {$targetTrs}.");
                } elseif (!empty($res['synced_attendance']) || !empty($res['synced_quizzes'])) {
                    $time = now()->toTimeString();
                    $this->info("[{$time}] Synced {$targetTrs}: {$res['synced_attendance']} attendance, {$res['synced_quizzes']} quizzes.");
                }
            } catch (\Throwable $ex) {
                $syncedAll = false;
                $this->warn("Sync error for {$targetTrs}: " . $ex->getMessage());
            }
        }

        return $syncedAll;
    }
}
