<?php

namespace App\Observers\Tms;

use App\Models\Tms\UserTraining;
use App\Models\LocalParticipant;
use Illuminate\Support\Facades\Log;

/**
 * UserTrainingObserver
 *
 * Memastikan HR_0027 legasi (LocalParticipant) sentiasa diselaraskan setiap kali rekod
 * UserTraining TMS dicipta atau dikemaskini. Paparan kehadiran dan markah sedia ada
 * kekal tidak terjejas.
 */
class UserTrainingObserver
{
    public function created(UserTraining $ut): void
    {
        $this->syncToLegacy($ut, 'created');
    }

    public function updated(UserTraining $ut): void
    {
        $this->syncToLegacy($ut, 'updated');
    }

    private function syncToLegacy(UserTraining $ut, string $action): void
    {
        if (!$ut->legacy_trs) {
            return;
        }

        try {
            $statusMap = [
                'IN_PROGRESS'    => 'P',  // Belum Selesai (Pending)
                'PASSED'         => 'C',  // Selesai (Completed)
                'FAILED'         => 'F',  // Gagal
                'RE_SIT_REQUIRED'=> 'R',  // Ujian/Pemerhatian Semula
                'INCOMPLETE'     => 'I',
            ];

            $legacyStatus = $statusMap[$ut->overall_status] ?? 'P';

            // 1. Selaraskan ke jadual MySQL tempatan HR_0027 (Gunakan updateOrInsert terus pada Query Builder untuk mengelakkan isu composite key Eloquent)
            \Illuminate\Support\Facades\DB::table('HR_0027')->updateOrInsert(
                [
                    'TRS'   => trim($ut->legacy_trs),
                    'EmpNo' => trim($ut->emp_no),
                ],
                [
                    'Status'              => $legacyStatus,
                    'attended'            => $ut->attendance_status === 'ATTENDED' ? 1 : 0,
                    'quiz_score'          => $ut->quiz_score,
                    'quiz_remarks'        => $ut->quiz_remarks,
                    'OJT_Score'           => $ut->ojt_score,
                    'OJT_Status'          => $ut->ojt_status,
                    'OJT_Remarks'         => $ut->ojt_remarks,
                    'is_verified'         => $ut->is_verified ? 1 : 0,
                    'verified_by'         => $ut->verified_by,
                    'verified_at'         => $ut->verified_at,
                    'verification_status' => $ut->verification_status,
                    'verification_remarks'=> $ut->verification_remarks,
                    'trainer_rating'      => $ut->trainer_rating,
                    'training_rating'     => $ut->training_rating,
                    'updated_at'          => now(),
                ]
            );

            // 2. Selaraskan ke jadual SQL Server legasi HR_0027 (Sambungan: sqlsrv)
            try {
                \Illuminate\Support\Facades\DB::connection('sqlsrv')->table('HR_0027')->updateOrInsert(
                    [
                        'TRS'   => trim($ut->legacy_trs),
                        'EmpNo' => trim($ut->emp_no),
                    ],
                    [
                        'Status' => $legacyStatus,
                    ]
                );
            } catch (\Exception $exSrv) {
                Log::warning("[TMS Sync] Failed to sync UserTraining {$action} to legacy SQLSRV HR_0027: " . $exSrv->getMessage());
            }

            // 3. Kemaskini jumlah Register / Actual dalam HR_0026
            try {
                $count = LocalParticipant::where('TRS', trim($ut->legacy_trs))
                    ->whereNotIn('Status', ['Absent', 'ABSENT', 'CANCELLED', 'NO', 'No'])
                    ->where('EmpNo', 'NOT LIKE', 'NO PARTICIPANT%')
                    ->where('EmpNo', 'NOT LIKE', '%PARTICIPANTS%')
                    ->count();

                \App\Models\LocalTraining::where('TRS', trim($ut->legacy_trs))
                    ->update([
                        'Register' => $count,
                        'Actual'   => $count,
                    ]);
            } catch (\Exception $exCnt) {
                Log::warning("[TMS Sync] Failed to update count in HR_0026: " . $exCnt->getMessage());
            }

            Log::info("[TMS Sync] UserTraining {$action}: synced to HR_0027 TRS={$ut->legacy_trs} EmpNo={$ut->emp_no}");
        } catch (\Exception $e) {
            Log::warning("[TMS Sync] Failed to sync UserTraining {$action} for TRS={$ut->legacy_trs} EmpNo={$ut->emp_no}: " . $e->getMessage());
        }
    }
}
