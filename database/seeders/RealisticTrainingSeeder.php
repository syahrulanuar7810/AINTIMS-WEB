<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RealisticTrainingSeeder extends Seeder
{
    public function run()
    {
        // Sample Training Data
        $trainings = [
            [
                'TRS' => 'TRS2600001',
                'TName' => 'Fire Safety & First Aid Awareness',
                'TSDate' => Carbon::now()->subDays(10)->format('Y-m-d'),
                'TEDate' => Carbon::now()->subDays(10)->format('Y-m-d'),
                'Venue' => 'Main Canteen',
                'TrainerType' => 'Internal',
                'Trainer' => '00001', // ROSLIZA BINTI ABDULLAH
                'Target' => 20,
                'Actual' => 5,
                'Status' => 'OPEN',
                'TEE_Status' => 'No',
            ],
            [
                'TRS' => 'TRS2600002',
                'TName' => 'ISO 9001:2015 Quality Management System',
                'TSDate' => Carbon::now()->subDays(5)->format('Y-m-d'),
                'TEDate' => Carbon::now()->subDays(4)->format('Y-m-d'),
                'Venue' => 'Training Room A',
                'TrainerType' => 'External',
                'Trainer' => 'Sirajuddin (Consultant)',
                'Target' => 15,
                'Actual' => 4,
                'Status' => 'OPEN',
                'TEE_Status' => 'Yes',
            ],
            [
                'TRS' => 'TRS2600003',
                'TName' => 'Leadership & Conflict Resolution',
                'TSDate' => Carbon::now()->subDays(2)->format('Y-m-d'),
                'TEDate' => Carbon::now()->subDays(2)->format('Y-m-d'),
                'Venue' => 'Conference Hall',
                'TrainerType' => 'External',
                'Trainer' => 'Dr. Wan Azmi',
                'Target' => 10,
                'Actual' => 3,
                'Status' => 'OPEN',
                'TEE_Status' => 'Yes',
            ],
            [
                'TRS' => 'TRS2600004',
                'TName' => 'Forklift Operation Safety & Maintenance',
                'TSDate' => Carbon::now()->subDays(15)->format('Y-m-d'),
                'TEDate' => Carbon::now()->subDays(15)->format('Y-m-d'),
                'Venue' => 'Warehouse Area',
                'TrainerType' => 'Internal',
                'Trainer' => '00002', // RAJA AZMI
                'Target' => 12,
                'Actual' => 4,
                'Status' => 'OPEN',
                'TEE_Status' => 'Yes',
            ],
        ];

        foreach ($trainings as $t) {
            // Insert into local mirror HR_0026
            DB::table('HR_0026')->updateOrInsert(['TRS' => $t['TRS']], array_merge($t, [
                'AddUser' => 'SYSTEM',
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            // Add some participants (HR_0027)
            $participants = ['00003', '00004', '00005'];
            foreach ($participants as $empNo) {
                DB::table('HR_0027')->updateOrInsert(
                    ['TRS' => $t['TRS'], 'EmpNo' => $empNo],
                    [
                        'Status' => 'Registered',
                        'attended' => true,
                        'handout_complete' => false,
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
