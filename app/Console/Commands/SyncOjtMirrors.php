<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncOjtMirrors extends Command
{
    protected $signature = 'database:sync-ojt-mirrors';
    protected $description = 'Sync OJT tables from DevDB (SQL Server) to local MySQL';

    public function handle()
    {
        $this->info("Syncing OJT master tables from DevDB (SQL Server) to local MySQL...");

        $tables = [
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
        ];

        foreach ($tables as $table) {
            try {
                $sourceCount = DB::connection('sqlsrv')->table($table)->count();
                $this->info("Table {$table}: {$sourceCount} records found in SQL Server.");

                // Dapatkan senarai lajur tempatan untuk menapis ketidakpadanan lajur
                $localColumns = Schema::connection('mysql')->getColumnListing($table);

                $this->info("Clearing local MySQL table {$table}...");
                DB::connection('mysql')->table($table)->truncate();

                $records = DB::connection('sqlsrv')->table($table)->get();
                
                $batch = [];
                $bar = $this->output->createProgressBar($sourceCount);
                $bar->start();

                foreach ($records as $r) {
                    $recordArray = (array) $r;
                    $cleanRecord = [];
                    foreach ($localColumns as $col) {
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
                    $batch[] = $cleanRecord;

                    if (count($batch) >= 200) {
                        DB::connection('mysql')->table($table)->insert($batch);
                        $bar->advance(count($batch));
                        $batch = [];
                    }
                }

                if (count($batch) > 0) {
                    DB::connection('mysql')->table($table)->insert($batch);
                    $bar->advance(count($batch));
                }

                $bar->finish();
                $destCount = DB::connection('mysql')->table($table)->count();
                $this->info("\nTable {$table} sync finished. Local MySQL has {$destCount} records.\n");

            } catch (\Exception $ex) {
                $this->error("\nError syncing table {$table}: " . $ex->getMessage() . "\n");
            }
        }

        $this->info("OJT mirror synchronization completed successfully.");
        return 0;
    }
}
