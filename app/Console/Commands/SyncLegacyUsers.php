<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class SyncLegacyUsers extends Command
{
    protected $signature = 'sync:legacy-users';
    protected $description = 'Sync SY_0100 from SQL Server to Local MySQL';

    public function handle()
    {
        $this->info('Starting sync from SQL Server SY_0100...');

        try {
            // 1. Ambil data daripada sistem legasi
            $legacyData = DB::connection('sqlsrv')->table('SY_0100')->get();
            
            if ($legacyData->isEmpty()) {
                $this->error('No data found in legacy SY_0100 table.');
                return;
            }

            // 2. Pastikan jadual tempatan wujud
            if (!Schema::connection('mysql')->hasTable('sy_0100')) {
                $this->info('Creating local sy_0100 table...');
                Schema::connection('mysql')->create('sy_0100', function (Blueprint $table) {
                    $table->string('EmpNo')->primary();
                    $table->string('EmpName')->nullable();
                    $table->string('Dept')->nullable();
                    $table->string('Div')->nullable();
                    $table->string('Post')->nullable();
                    $table->date('JoinDate')->nullable();
                    $table->string('Email')->nullable();
                    $table->string('supercode')->nullable();
                    $table->timestamps();
                });
            }

            // 3. Segerakkan data
            $this->info('Transferring ' . $legacyData->count() . ' records...');
            
            DB::connection('mysql')->table('sy_0100')->truncate();

            foreach ($legacyData as $row) {
                // Tukar ke tatasusunan untuk mengendalikan kunci huruf kecil dengan betul
                $data = (array)$row;
                
                DB::connection('mysql')->table('sy_0100')->updateOrInsert(
                    ['EmpNo' => trim($data['empno'])],
                    [
                        'EmpName' => trim($data['empname']),
                        'Dept' => trim($data['deptcode'] ?? ''),
                        'Div' => trim($data['DivCode'] ?? ''),
                        'Post' => trim($data['postcode'] ?? ''),
                        'JoinDate' => isset($data['JoinDate']) && $data['JoinDate'] ? \Carbon\Carbon::parse($data['JoinDate'])->format('Y-m-d') : null,
                        'Email' => trim($data['email'] ?? ''),
                        'supercode' => trim($data['supercode'] ?? ''),
                        'updated_at' => now(),
                    ]
                );
            }

            $this->info('Sync completed successfully!');
        } catch (\Exception $e) {
            $this->error('Sync failed: ' . $e->getMessage());
        }
    }
}
