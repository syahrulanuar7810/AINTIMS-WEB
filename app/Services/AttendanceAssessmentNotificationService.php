<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Models\Evaluation;
use App\Mail\EvaluationNotification;
use Carbon\Carbon;

class AttendanceAssessmentNotificationService
{
    /**
     * Dispatch supervisor notifications when participant attends a session
     */
    public static function notifySupervisorOnAttendance(string $trs, string $empNo)
    {
        try {
            $training = DB::table('HR_0026')->where(DB::raw('TRIM(TRS)'), trim($trs))->first();
            if (!$training) return;

            // Fetch participant employee and supervisor
            $emp = DB::table('SY_0100')->where('EmpNo', $empNo)->orWhere('empno', $empNo)->first();
            if (!$emp) {
                try {
                    $emp = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $empNo)->first();
                } catch (\Exception $e) {}
            }
            if (!$emp) return;

            $superNo = trim($emp->supercode ?? '');
            if (!$superNo) return;

            $super = DB::table('SY_0100')->where('EmpNo', $superNo)->orWhere('empno', $superNo)->first();
            if (!$super) {
                try {
                    $super = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $superNo)->first();
                } catch (\Exception $e) {}
            }

            $superName = trim($super->EmpName ?? $super->empname ?? 'Supervisor');
            $superEmail = trim($super->Email ?? $super->email ?? '');

            // Assessment flags
            $isOjt = !empty($training->OJTNo) || str_starts_with($training->TRS, 'OJT') || str_contains(strtoupper($training->methodology ?? ''), 'OJT') || str_contains(strtoupper($training->methodology ?? ''), 'JOB');
            $isTee = strtoupper(trim($training->TEE_Status ?? '')) === 'YES' || str_contains(strtoupper($training->methodology ?? ''), 'TEE');

            // Skip if no assessment required (e.g. INHOUSE_EXT without TEE or attendance only)
            if (!$isOjt && !$isTee) {
                return;
            }

            // Calculate due date
            $refDate = Carbon::now();
            if ($isOjt) {
                $ojtDue = $refDate->copy();
                $w = 0;
                while ($w < 7) {
                    $ojtDue->addDay();
                    if (!$ojtDue->isWeekend()) $w++;
                }
                $dueDate = $ojtDue->format('Y-m-d');
                $refnum = trim($training->OJTNo ?? $training->TRS);
                $radiocom = 'On Job Observation (7 Working Days)';
            } else {
                $dueDate = $refDate->copy()->addMonths(6)->format('Y-m-d');
                $refnum = trim($training->TRS);
                $radiocom = '6-Month Training Effectiveness Evaluation';
            }

            // Ensure evaluation record exists in te_0001
            $evaluation = Evaluation::updateOrCreate(
                [
                    'empno'   => $empNo,
                    'topic'   => trim($training->TName ?? 'Training'),
                    'entryin' => $training->TSDate ? Carbon::parse($training->TSDate)->format('Y-m-d') : $refDate->format('Y-m-d'),
                ],
                [
                    'refnum'    => $refnum,
                    'fullname'  => trim($emp->EmpName ?? $emp->empname ?? $empNo),
                    'dept'      => trim($emp->Dept ?? $emp->dept ?? '-'),
                    'sec'       => trim($emp->Sec ?? $emp->seccode ?? '-'),
                    'tcategory' => trim($training->TrainerType ?? 'Internal'),
                    'entryout'  => $training->TEDate ? Carbon::parse($training->TEDate)->format('Y-m-d') : $refDate->format('Y-m-d'),
                    'status'    => 'To Evaluate',
                    'dtissued'  => now()->format('Y-m-d'),
                    'duedate'   => $dueDate,
                    'eemp'      => $superNo,
                    'ename'     => $superName,
                    'eemail'    => $superEmail,
                    'tduration' => '1',
                    'radiocom'  => $radiocom,
                ]
            );

            // Queue notification email
            $targetMail = (config('app.env') === 'local' || config('app.debug'))
                ? 'Syahrul@ainmedicare.com.my'
                : ($superEmail ?: 'Syahrul@ainmedicare.com.my');

            if ($targetMail) {
                Mail::to($targetMail)->queue(new EvaluationNotification($evaluation));
                Log::info("Dispatched post-attendance assessment notification to {$targetMail} for staff {$empNo} on {$trs}");
            }
        } catch (\Exception $e) {
            Log::warning("Failed to dispatch post-attendance assessment notification: " . $e->getMessage());
        }
    }
}
