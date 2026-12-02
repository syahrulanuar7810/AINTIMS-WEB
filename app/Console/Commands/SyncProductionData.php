<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SyncProductionData extends Command
{
    protected $signature = 'database:sync-production';
    protected $description = 'Sync tables from production database (AINData) to development database (DevDB)';

    public function handle()
    {
        ini_set('memory_limit', '2048M');
        $this->info("Initializing database synchronization from the configured source to DevDB...");

        foreach (['host', 'database', 'username', 'password'] as $setting) {
            $value = config("database.connections.sqlsrv_source.{$setting}");
            if (!is_string($value) || trim($value) === '') {
                $this->error('Configure DB_SOURCE_HOST, DB_SOURCE_DATABASE, DB_SOURCE_USERNAME and DB_SOURCE_PASSWORD before syncing.');
                return 1;
            }
        }

        $tables = [
            'SY_0040',
            'SY_0050',
            'SY_0055N',
            'SY_0100',
            'SY_0180',
            'IN_0150',
            'IN_0151',
            'IN_0150A',
            'IN_0150B',
            'IN_0150C',
            'IN_0150D',
            'IN_0150E',
            'IN_0150F',
            'IN_0150G',
            'IN_0150H',
            'HR_0020',
            'HR_0026',
            'HR_0027',
        ];

        try {
            // Uji sambungan sumber
            DB::connection('sqlsrv_source')->getPdo();
            $this->info("Successfully connected to the source database.");
        } catch (\Exception $e) {
            $this->error("Connection to source database failed: " . $e->getMessage());
            return 1;
        }

        try {
            DB::connection('sqlsrv')->getPdo();
            $this->info("Successfully connected to target legacy database: DevDB.");
        } catch (\Exception $e) {
            $this->error("Connection to target database failed: " . $e->getMessage());
            return 1;
        }

        foreach ($tables as $tableName) {
            $this->info("\n--- Syncing table: {$tableName} ---");

            try {
                // Dapatkan senarai lajur sasaran untuk menapis lajur yang tiada
                $destColumns = Schema::connection('sqlsrv')->getColumnListing($tableName);
                if (empty($destColumns)) {
                    $this->error("Could not retrieve columns for target table: {$tableName}");
                    continue;
                }
                
                // Dapatkan bilangan rekod daripada jadual sumber
                $count = DB::connection('sqlsrv_source')->table($tableName)->count();
                $this->info("Found {$count} records in source table. Preparing to import into DevDB...");

                // Kosongkan jadual sasaran terlebih dahulu untuk kemasukan bersih
                $this->info("Clearing target table: {$tableName}");
                DB::connection('sqlsrv')->table($tableName)->delete();

                if ($count === 0) {
                    continue;
                }

                $bar = $this->output->createProgressBar($count);
                $bar->start();

                $insertBatch = [];
                
                // Gunakan kursor untuk mengelakkan pemuatan semua struktur Eloquent/koleksi ke dalam memori
                $records = DB::connection('sqlsrv_source')->table($tableName)->cursor();

                $numCols = count($destColumns);
                $batchSize = max(1, min(50, (int) floor(2000 / $numCols)));

                foreach ($records as $record) {
                    $recordArray = (array) $record;
                    
                    // Bersihkan dan tapis kunci secara tidak peka huruf besar/kecil mengikut skema pangkalan data sasaran
                    $cleanRecord = [];
                    foreach ($destColumns as $col) {
                        $matchedKey = null;
                        foreach ($recordArray as $k => $v) {
                            if (strcasecmp($k, $col) === 0) {
                                $matchedKey = $k;
                                break;
                            }
                        }
                        if ($matchedKey !== null) {
                            $val = $recordArray[$matchedKey];
                            if (is_string($val)) {
                                $val = trim($val);
                            }
                            $cleanRecord[$col] = $val;
                        }
                    }

                    $insertBatch[] = $cleanRecord;

                    // Pemasukan pukal secara berkelompok dinamik bagi mengelakkan had parameter SQLSRV 2100
                    if (count($insertBatch) >= $batchSize) {
                        DB::connection('sqlsrv')->table($tableName)->insert($insertBatch);
                        $bar->advance(count($insertBatch));
                        $insertBatch = [];
                    }
                }

                // Masukkan baki rekod
                if (count($insertBatch) > 0) {
                    DB::connection('sqlsrv')->table($tableName)->insert($insertBatch);
                    $bar->advance(count($insertBatch));
                }

                $bar->finish();
                $this->info("\nCompleted sync for {$tableName}.");

            } catch (\Exception $ex) {
                $this->error("\nError syncing table {$tableName}: " . $ex->getMessage());
                Log::error("Production Sync failed for {$tableName}: " . $ex->getMessage());
            }
        }

        $this->info("\nDatabase synchronization completed successfully.");
        return 0;
    }
}
