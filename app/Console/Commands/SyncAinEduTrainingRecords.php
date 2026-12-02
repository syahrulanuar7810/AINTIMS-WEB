<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AutoSyncMirrorService;

class SyncAinEduTrainingRecords extends Command
{
    /**
     * Nama dan tandatangan arahan konsol.
     *
     * @var string
     */
    protected $signature = 'ainedu:sync';

    /**
     * Keterangan arahan konsol.
     *
     * @var string
     */
    protected $description = 'Synchronize completed online training quizzes and courses from AINEdu into HR_0020 master ledger';

    /**
     * Laksanakan arahan konsol.
     */
    public function handle()
    {
        $this->info("Connecting to AINEdu Portal (https://ainedu.ainmedicare.com.my)...");
        $res = AutoSyncMirrorService::syncAinEduRecords();

        if ($res['success'] ?? false) {
            $this->info("✔ " . ($res['message'] ?? 'Synchronization completed successfully.'));
            $this->table(
                ['Source', 'Destination', 'Scanned Passing Completions', 'Newly Imported Records', 'Elapsed Time'],
                [[
                    $res['source'] ?? 'https://ainedu.ainmedicare.com.my',
                    $res['mysql_table'] ?? 'HR_0020',
                    number_format($res['records_count'] ?? 0),
                    number_format($res['newly_imported'] ?? 0),
                    ($res['time_ms'] ?? 0) . ' ms'
                ]]
            );
            return 0;
        }

        $this->error("Failed to sync from AINEdu: " . ($res['message'] ?? 'Unknown error'));
        return 1;
    }
}
