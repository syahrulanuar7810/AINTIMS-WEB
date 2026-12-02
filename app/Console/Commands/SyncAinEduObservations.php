<?php

namespace App\Console\Commands;

use App\Services\AinEduObservationSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncAinEduObservations extends Command
{
    protected $signature = 'ainedu:sync-observations {--trs= : Limit synchronization to one training session}';

    protected $description = 'Import pending AINEdu practical evaluations into AINTIMS and SQL Server';

    public function handle(AinEduObservationSyncService $sync): int
    {
        try {
            $count = $sync->sync($this->option('trs'));
        } catch (\Exception $exception) {
            Log::warning('AINEdu practical evaluation sync failed.', ['exception' => $exception]);
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($count > 0) {
            $this->info("Synced {$count} AINEdu practical evaluation(s).");
        }

        return self::SUCCESS;
    }
}
