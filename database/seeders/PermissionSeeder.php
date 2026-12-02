<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $levels = ['01', '02', '03', '04', '05'];
        $modules = [
            'dashboard', 
            'evaluation_list', 
            'evaluation_create', 
            'evaluation_edit',
            'evaluation_delete',
            'evaluation_request',
            'evaluation_print',
            'training_management', 
            'attendance_entry',
            'tnd_final_verification',
            'kiv_dev_form',
            'audit_trail', 
            'system_settings'
        ];

        // Default Permissions
        $defaults = [
            '04' => $modules, // Everything (RWED)
            '03' => [
                'dashboard', 'evaluation_list', 'evaluation_create', 'evaluation_edit', 
                'evaluation_request', 'evaluation_print', 'training_management', 
                'attendance_entry', 'kiv_dev_form'
            ], // RWE
            '02' => [
                'dashboard', 'evaluation_list', 'evaluation_create', 
                'evaluation_request', 'evaluation_print', 'training_management', 
                'attendance_entry'
            ], // RW
            '01' => ['dashboard', 'evaluation_list', 'evaluation_print', 'attendance_entry'], // Read
            '05' => ['dashboard'], // Report Only
        ];

        foreach ($levels as $level) {
            foreach ($modules as $module) {
                \App\Models\Permission::updateOrCreate(
                    ['role' => $level, 'module' => $module],
                    ['is_allowed' => in_array($module, $defaults[$level])]
                );
            }
        }
    }
}
