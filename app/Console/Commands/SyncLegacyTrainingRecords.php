<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SyncLegacyTrainingRecords extends Command
{
    /**
     * Nama dan tandatangan arahan konsol.
     *
     * @var string
     */
    protected $signature = 'sync:legacy-training {year? : The year to sync (default: current year)}';

    /**
     * Keterangan arahan konsol.
     *
     * @var string
     */
    protected $description = 'Sync training history from legacy HR_0020 (MSSQL) to local HR_0020 (MySQL)';

    /**
     * Laksanakan arahan konsol.
     */
    public function handle()
    {
        $year = $this->argument('year') ?: Carbon::now()->year;
        $this->info("Starting sync for year $year - Pushing local TEE records to Legacy SQL Server...");

        $startDate = "$year-01-01 00:00:00";
        $endDate = "$year-12-31 23:59:59";

        // 1. Dapatkan rekod daripada HR_0020 MySQL tempatan
        $localRecords = DB::table('HR_0020')
            ->whereBetween('TDate', [$startDate, $endDate])
            ->get();

        $count = $localRecords->count();
        if ($count === 0) {
            $this->warn("No local TEE records found for $year.");
            return;
        }

        $this->info("Found $count local records. Syncing missing ones to legacy SQL Server...");

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $insertedCount = 0;
        foreach ($localRecords as $row) {
            $exists = DB::connection('sqlsrv')->table('HR_0020')
                ->where('EmpNo', trim($row->EmpNo))
                ->where('Title', trim($row->Title))
                ->where('TDate', $row->TDate)
                ->exists();

            if (!$exists) {
                DB::connection('sqlsrv')->table('HR_0020')->insert([
                    'EmpNo' => trim($row->EmpNo),
                    'Title' => trim($row->Title),
                    'TDate' => $row->TDate,
                    'TopicNo' => trim($row->TopicNo ?? ''),
                    'Venue' => trim($row->Venue ?? 'N/A'),
                    'Trainer' => trim($row->Trainer ?? 'N/A'),
                    'Category' => trim($row->Category ?? ''),
                    'Status' => trim($row->Status ?? 'Evaluated'),
                    'SOPNo' => trim($row->SOPNo ?? ''),
                    'TEE_Status' => trim($row->TEE_Status ?? 'No'),
                ]);
                $insertedCount++;
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Sync completed for year $year! Successfully pushed $insertedCount new records to legacy SQL Server.");
    }
}
