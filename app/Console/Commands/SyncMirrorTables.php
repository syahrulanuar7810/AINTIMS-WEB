<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SyncMirrorTables extends Command
{
    protected $signature = 'sync:mirrors {--table=all : Specific table to sync (SY_0100, SY_0040, HR_0020, HR_0026, HR_0027, SY_0050, SY_0055N)}';
    protected $description = 'Mirror legacy MSSQL tables to local MySQL for faster processing';

    public function handle()
    {
        $table = $this->option('table');

        if ($table === 'all' || $table === 'SY_0100') $this->syncSY0100();
        if ($table === 'all' || $table === 'SY_0040') $this->syncSY0040();
        if ($table === 'all' || $table === 'HR_0020') $this->syncHR0020();
        if ($table === 'all' || $table === 'HR_0026') $this->syncHR0026();
        if ($table === 'all' || $table === 'HR_0027') $this->syncHR0027();
        if ($table === 'all' || $table === 'SY_0050') $this->syncSY0050();
        if ($table === 'all' || $table === 'SY_0055N') $this->syncSY0055N();

        $this->info('Mirror synchronization completed.');
    }

    private function syncSY0100()
    {
        $this->info('Syncing SY_0100 (Employees)...');
        DB::connection('sqlsrv')->table('SY_0100')->orderBy('empno')->chunk(500, function($rows) {
            foreach ($rows as $row) {
                DB::table('SY_0100')->updateOrInsert(
                    ['EmpNo' => trim($row->empno)],
                    [
                        'EmpName' => trim($row->empname),
                        'Dept' => trim($row->deptcode ?? ''),
                        'Div' => trim($row->DivCode ?? ''),
                        'Post' => trim($row->postcode ?? ''), 
                        'JoinDate' => $row->JoinDate ? Carbon::parse($row->JoinDate)->format('Y-m-d') : null,
                        'Email' => trim($row->email ?? '-'),
                        'supercode' => trim($row->supercode ?? ''),
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }

    private function syncSY0040()
    {
        $this->info('Syncing SY_0040 (Sequences)...');
        DB::connection('sqlsrv')->table('SY_0040')->where('MSYO', 'Training Session')->get()->each(function($row) {
            DB::table('SY_0040')->updateOrInsert(
                ['MSYO' => trim($row->MSYO), 'KEYCD1' => trim($row->KEYCD1)],
                [
                    'KEYCD2' => trim($row->KEYCD2),
                    'MSEQ' => $row->MSEQ,
                    'MMIN' => $row->MMIN,
                    'MMAX' => $row->MMAX,
                ]
            );
        });
    }

    private function syncHR0020()
    {
        $this->info('Syncing HR_0020 (Training History) - Pushing local TEE records to Legacy SQL Server...');
        
        DB::table('HR_0020')->orderBy('EmpNo')->chunk(500, function($rows) {
            foreach ($rows as $row) {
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
                }
            }
        });
    }

    private function syncHR0026()
    {
        $this->info('Syncing HR_0026 (Training Sessions)...');
        DB::connection('sqlsrv')->table('HR_0026')->orderBy('TRS')->chunk(500, function($rows) {
            foreach ($rows as $row) {
                DB::table('HR_0026')->updateOrInsert(
                    ['TRS' => trim($row->TRS)],
                    [
                        'TName' => trim($row->TName),
                        'TSDate' => $row->TSDate,
                        'TEDate' => $row->TEDate,
                        'TSTime' => $row->TSTime,
                        'TETime' => $row->TETime,
                        'Venue' => trim($row->Venue),
                        'TrainerType' => trim($row->TrainerType),
                        'Trainer' => trim($row->Trainer),
                        'Target' => $row->Target ?? 0,
                        'Register' => $row->Register ?? 0,
                        'Actual' => $row->Actual ?? 0,
                        'Status' => trim($row->Status),
                        'AddUser' => trim($row->AddUser),
                        'EditUser' => trim($row->EditUser),
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }

    private function syncHR0027()
    {
        $this->info('Syncing HR_0027 (Participants)...');
        DB::connection('sqlsrv')->table('HR_0027')->orderBy('TRS')->chunk(500, function($rows) {
            foreach ($rows as $row) {
                DB::table('HR_0027')->updateOrInsert(
                    ['TRS' => trim($row->TRS), 'EmpNo' => trim($row->EmpNo)],
                    [
                        'Status' => trim($row->Status),
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }

    private function syncSY0050()
    {
        $this->info('Syncing SY_0050 (Users)...');
        DB::connection('sqlsrv')->table('SY_0050')->orderBy('EmpNo')->chunk(500, function($rows) {
            foreach ($rows as $row) {
                DB::table('sy_0050')->updateOrInsert(
                    ['EmpNo' => trim($row->EmpNo)],
                    [
                        'Pass' => trim($row->Pass ?? ''),
                        'EmpName' => trim($row->EmpName ?? ''),
                    ]
                );
            }
        });
    }

    private function syncSY0055N()
    {
        $this->info('Syncing SY_0055N (Access Levels)...');
        DB::connection('sqlsrv')->table('SY_0055N')->orderBy('EmpNo')->chunk(500, function($rows) {
            foreach ($rows as $row) {
                DB::table('sy_0055n')->updateOrInsert(
                    ['EmpNo' => trim($row->EmpNo), 'ProgID' => trim($row->ProgID)],
                    [
                        'ALevel' => trim($row->ALevel ?? ''),
                    ]
                );
            }
        });
    }
}
