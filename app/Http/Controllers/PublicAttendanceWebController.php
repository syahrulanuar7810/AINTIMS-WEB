<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\LocalTraining;
use App\Models\Tms\TrainingSession;
use App\Services\Training\AttendanceClockService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PublicAttendanceWebController extends Controller
{
    public function index(Request $request)
    {
        $rawTrs = $request->query('trs') ?? $request->query('TRS') ?? $request->input('trs') ?? '';
        $training = $this->resolveTrainingRecord($rawTrs);
        $trs = $training ? $training->TRS : trim($rawTrs);
        $dateMismatch = false;
        $dateScenario = 'VALID'; // TARIKH_MASA_DEPAN, TARIKH_LEPAS, DITUTUP, SAH
        $errorMessage = '';

        if (!empty($rawTrs)) {
            if ($training) {
                $today = Carbon::now()->startOfDay();
                $sdate = $training->TSDate ? Carbon::parse($training->TSDate)->startOfDay() : $today;
                $edate = $training->TEDate ? Carbon::parse($training->TEDate)->endOfDay() : $today->copy()->endOfDay();

                $sdateStr = $sdate->format('d/m/Y');
                $edateStr = $edate->format('d/m/Y');

                $statusClean = strtoupper(trim($training->Status ?? 'OPEN'));
                $hasRegisteredParticipants = false;
                try {
                    $hasRegisteredParticipants = DB::table('HR_0027')->where(DB::raw('TRIM(TRS)'), $training->TRS)->orWhere('TRS', $training->TRS)->exists();
                } catch (\Exception $e) {}

                if (($statusClean === 'CANCELLED' || $statusClean === 'ARCHIVED' || $statusClean === 'POSTPONED') && !$hasRegisteredParticipants) {
                    $dateMismatch = true;
                    $dateScenario = 'CLOSED';
                    $errorMessage = "This training session is marked as '{$statusClean}'. Attendance verification is not permitted.";
                }


            } else {
                $dateMismatch = true;
                $errorMessage = "Training session '{$rawTrs}' was not found in the system.";
            }
        }

        return view('public.qr_attendance', compact('trs', 'training', 'dateMismatch', 'dateScenario', 'errorMessage'));
    }

    private function resolveTrainingRecord($trs)
    {
        $trsClean = trim((string)$trs);
        if (empty($trsClean)) return null;

        $variations = [$trsClean];
        if (preg_match('/^(?:TRS|TR)?(\d+)$/i', $trsClean, $matches)) {
            $variations[] = 'TRS' . $matches[1];
            $variations[] = 'TR' . $matches[1];
            $variations[] = $matches[1];
        }

        $variations = array_values(array_unique(array_filter($variations)));

        // 1. Selaraskan & kembalikan daripada SQLSRV (Punca kebenaran tunggal)
        try {
            foreach ($variations as $var) {
                $rawSrv = DB::connection('sqlsrv')->table('HR_0026')
                    ->where(DB::raw('TRIM(TRS)'), $var)
                    ->orWhere('TRS', $var)
                    ->first();
                if ($rawSrv) {
                    $sTrs = trim($rawSrv->TRS);
                    $sDate = $rawSrv->TSDate ? Carbon::parse($rawSrv->TSDate)->format('Y-m-d') : null;
                    $eDate = $rawSrv->TEDate ? Carbon::parse($rawSrv->TEDate)->format('Y-m-d') : null;
                    
                    $attributes = [
                            'TName' => trim($rawSrv->TName ?? ''),
                            'TSDate' => $sDate,
                            'TEDate' => $eDate,
                            'TSTime' => $rawSrv->TSTime ? Carbon::parse($rawSrv->TSTime)->format('H:i:s') : '08:00:00',
                            'TETime' => $rawSrv->TETime ? Carbon::parse($rawSrv->TETime)->format('H:i:s') : '17:00:00',
                            'Venue' => trim($rawSrv->Venue ?? ''),
                            'TrainerType' => trim($rawSrv->TrainerType ?? 'IN'),
                            'Trainer' => trim($rawSrv->Trainer ?? ''),
                            'Target' => intval($rawSrv->Target ?? 0),
                            'Register' => intval($rawSrv->Register ?? 0),
                            'Actual' => intval($rawSrv->Actual ?? 0),
                            'Status' => trim($rawSrv->Status ?? 'OPEN'),
                            'OJTNo' => trim($rawSrv->OJTNo ?? ''),
                    ];
                    if (AttendanceClockService::clockStorageReady()
                        && DB::table('training_attendance_clock_events')->where('trs', $sTrs)->where('legacy_sync_pending', true)->exists()
                        && LocalTraining::where('TRS', $sTrs)->exists()) {
                        unset($attributes['Actual'], $attributes['Status']);
                    }
                    LocalTraining::updateOrCreate(['TRS' => $sTrs], $attributes);
                    return LocalTraining::where('TRS', $sTrs)->first();
                }
            }
        } catch (\Exception $ex) {}

        // 2. Kueri HR_0026 Tempatan
        foreach ($variations as $var) {
            $training = LocalTraining::where(DB::raw('TRIM(TRS)'), $var)
                ->orWhere('TRS', $var)
                ->first();
            if ($training) return $training;
        }

        return null;
    }

    private function getEmpVariations($empNo)
    {
        $empClean = trim($empNo);
        $empUnpadded = ltrim($empClean, '0');
        $empPadded5 = str_pad($empUnpadded, 5, '0', STR_PAD_LEFT);
        $empPadded8 = str_pad($empUnpadded, 8, '0', STR_PAD_LEFT);

        return array_values(array_unique(array_filter([
            $empClean,
            $empUnpadded,
            $empPadded5,
            $empPadded8,
            strtoupper($empClean),
            strtolower($empClean)
        ])));
    }

    private function findParticipantRecord($trs, $empNo)
    {
        $trsClean = trim((string)$trs);
        $empVariations = $this->getEmpVariations($empNo);

        // 1. Kueri HR_0027 Tempatan
        $rec = DB::table('HR_0027')
            ->where(DB::raw('TRIM(TRS)'), $trsClean)
            ->whereIn(DB::raw('TRIM(EmpNo)'), $empVariations)
            ->get();

        if ($rec->count() > 1) {
            throw new \RuntimeException('Multiple local participant records match this employee number.');
        }
        if ($rec->isNotEmpty()) return $rec->first();

        // 2. Kueri HR_0027 SQLSRV
        $recSrv = DB::connection('sqlsrv')->table('HR_0027')
            ->where(DB::raw('TRIM(TRS)'), $trsClean)
            ->whereIn(DB::raw('TRIM(EmpNo)'), $empVariations)
            ->get();
        if ($recSrv->count() > 1) {
            throw new \RuntimeException('Multiple legacy participant records match this employee number.');
        }
        if ($recSrv->isNotEmpty()) {
            $recSrv = $recSrv->first();
            DB::table('HR_0027')->insertOrIgnore([
                'TRS' => $recSrv->TRS,
                'EmpNo' => $recSrv->EmpNo,
                'Status' => $recSrv->Status ?? 'Registered',
                'attended' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            return $recSrv;
        }

        return null;
    }

    private function findEmployeeRecord($empNo)
    {
        $empVariations = $this->getEmpVariations($empNo);

        // 1. SY_0100 Tempatan
        try {
            $emp = DB::table('SY_0100')
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();
            if ($emp) return $emp;
        } catch (\Exception $ex) {}

        // 2. SY_0100 SQLSRV
        try {
            $empSrv = DB::connection('sqlsrv')->table('SY_0100')
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();
            if ($empSrv) return $empSrv;
        } catch (\Exception $ex) {}

        // 3. SY_0050 SQLSRV
        try {
            $emp50 = DB::connection('sqlsrv')->table('SY_0050')
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();
            if ($emp50) return $emp50;
        } catch (\Exception $ex) {}

        return null;
    }

    public function verifyEmployee(Request $request)
    {
        $rawTrs = $request->input('trs', '');
        $empNo = trim($request->input('emp_no', ''));

        if (empty($rawTrs) || empty($empNo)) {
            return response()->json(['success' => false, 'message' => 'TRS and Employee Number are required.'], 400);
        }

        $training = $this->resolveTrainingRecord($rawTrs);
        if (!$training) {
            return response()->json(['success' => false, 'message' => "Training session '{$rawTrs}' not found."], 404);
        }

        $trsClean = $training->TRS;
        $today = Carbon::now()->startOfDay();
        $sdate = $training->TSDate ? Carbon::parse($training->TSDate)->startOfDay() : $today;
        $edate = $training->TEDate ? Carbon::parse($training->TEDate)->endOfDay() : $today->copy()->endOfDay();

        $sdateStr = $sdate->format('d/m/Y');
        $edateStr = $edate->format('d/m/Y');

        $statusClean = strtoupper(trim($training->Status ?? 'OPEN'));
        $hasRegisteredParticipants = false;
        try {
            $hasRegisteredParticipants = DB::table('HR_0027')->where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean)->exists();
        } catch (\Exception $e) {}

        if (($statusClean === 'CANCELLED' || $statusClean === 'ARCHIVED' || $statusClean === 'POSTPONED') && !$hasRegisteredParticipants) {
            return response()->json([
                'success' => false,
                'code' => 'CLOSED',
                'date_mismatch' => true,
                'message' => "Attendance Registration Blocked: Session status is '{$statusClean}'."
            ], 400);
        }

        // Semakan Pendaftaran merentasi HR_0027 tempatan & sqlsrv
        $participantRecord = $this->findParticipantRecord($trsClean, $empNo);

        if (!$participantRecord) {
            return response()->json([
                'success' => false,
                'code' => 'NOT_REGISTERED',
                'registered' => false,
                'message' => "Employee '{$empNo}' is not registered in training '{$trsClean}'. Please contact T&D."
            ], 403);
        }

        // Dapatkan butiran Pekerja merentasi SY_0100 & SY_0050
        $emp = $this->findEmployeeRecord($empNo);
        $empName = trim($emp->EmpName ?? $emp->empname ?? $emp->Name ?? $empNo);
        $deptCode = trim($emp->Dept ?? $emp->deptcode ?? $emp->Department ?? '');

        if (empty($deptCode) || $deptCode === '-') {
            try {
                $srvEmp = DB::connection('sqlsrv')->table('SY_0100')
                    ->where(function($q) use ($empNo) {
                        $q->where('EmpNo', $empNo)->orWhere(DB::raw('TRIM(EmpNo)'), $empNo);
                    })
                    ->first();
                if ($srvEmp && !empty(trim($srvEmp->deptcode ?? ''))) {
                    $deptCode = trim($srvEmp->deptcode);
                }
            } catch (\Exception $e) {}
        }

        if (empty($deptCode) || $deptCode === '-') {
            try {
                $srv50 = DB::connection('sqlsrv')->table('SY_0050')
                    ->where(function($q) use ($empNo) {
                        $q->where('EmpNo', $empNo)->orWhere(DB::raw('TRIM(EmpNo)'), $empNo);
                    })
                    ->first();
                if ($srv50 && !empty(trim($srv50->Dept ?? ''))) {
                    $deptCode = trim($srv50->Dept);
                }
            } catch (\Exception $e) {}
        }

        // Resolusi Nama Penuh Jabatan daripada SY_0180
        $displayDept = $deptCode;
        if (!empty($deptCode) && $deptCode !== '-') {
            try {
                $deptRecord = DB::connection('sqlsrv')->table('SY_0180')
                    ->where('CODE', 'like', $deptCode . '%')
                    ->first();
                if ($deptRecord && !empty(trim($deptRecord->CODENAME ?? ''))) {
                    $displayDept = trim($deptRecord->CODENAME) . " (" . $deptCode . ")";
                }
            } catch (\Exception $e) {}
        }

        try {
            $clockState = app(AttendanceClockService::class)->todayState(trim($trsClean), $participantRecord);
        } catch (\Throwable $exception) {
            Log::error('Attendance clock verification failed.', ['trs' => $trsClean, 'emp_no' => $empNo, 'exception' => $exception]);
            return response()->json(['success' => false, 'message' => 'Unable to check clocking status. Please retry or contact T&D.'], 503);
        }

        return response()->json([
            'success' => true,
            'registered' => true,
            'emp_no' => $empNo,
            'name' => mb_strtoupper($empName),
            'department' => mb_strtoupper($displayDept ?: 'N/A'),
            'clock' => $clockState,
        ]);
    }

    public function checkIn(Request $request)
    {
        $validated = $request->validate([
            'trs' => ['required', 'string', 'max:64'],
            'emp_no' => ['required', 'string', 'max:64'],
            'request_id' => ['required', 'uuid'],
            'clock_date' => ['required', 'date_format:Y-m-d'],
            'expected_direction' => ['required', 'in:IN,OUT'],
            'expected_last_event_id' => ['present', 'nullable', 'integer', 'min:1'],
        ]);
        $empNo = trim($validated['emp_no']);
        $training = $this->resolveTrainingRecord($validated['trs']);
        if (!$training) {
            return response()->json(['success' => false, 'message' => 'Training session not found.'], 404);
        }

        $trsClean = trim($training->TRS);
        $participant = $this->findParticipantRecord($trsClean, $empNo);
        if (!$participant) {
            return response()->json(['success' => false, 'message' => 'You are not registered in this training. Please contact T&D.'], 403);
        }
        $emp = $this->findEmployeeRecord($empNo);
        $empName = trim($emp->EmpName ?? $emp->empname ?? $emp->Name ?? $empNo);
        $clock = app(AttendanceClockService::class);
        try {
            $event = $clock->record($trsClean, $participant, $validated['request_id'], [
                'date' => $validated['clock_date'],
                'direction' => $validated['expected_direction'],
                'last_event_id' => isset($validated['expected_last_event_id']) ? (string) $validated['expected_last_event_id'] : null,
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\ConflictHttpException $exception) {
            return response()->json(['success' => false, 'code' => 'CLOCK_STATE_CHANGED', 'message' => $exception->getMessage()], 409);
        } catch (\Throwable $exception) {
            Log::error('Attendance clock recording failed.', ['trs' => $trsClean, 'emp_no' => $empNo, 'exception' => $exception]);
            return response()->json(['success' => false, 'message' => 'Unable to record the scan. Please retry or contact T&D.'], 503);
        }
        $synced = true;
        try {
            $clock->syncLegacy($event);
        } catch (\Throwable $exception) {
            $synced = false;
            Log::warning('Attendance scan saved but legacy synchronization is pending.', ['event_id' => $event->id, 'exception' => $exception]);
        }
        $synced = $synced && !DB::table('training_attendance_clock_events')
            ->where('trs', $trsClean)->where('emp_no', $event->emp_no)
            ->where('legacy_sync_pending', true)->exists();

        if ($event->created_new && $event->legacy_sync_pending) {
            try {
                $tmsSession = TrainingSession::where('legacy_trs', $trsClean)->first();
                if ($tmsSession && $tmsSession->status !== 'IN_PROGRESS' && $tmsSession->status !== 'COMPLETED') {
                    $tmsSession->update(['status' => 'IN_PROGRESS']);
                }
            } catch (\Throwable $exception) {
                Log::error('Attendance session update failed.', ['trs' => $trsClean, 'exception' => $exception]);
            }
            try {
                \App\Services\AttendanceAssessmentNotificationService::notifySupervisorOnAttendance($trsClean, $empNo);
            } catch (\Throwable $exception) {
                Log::error('Attendance notification failed.', ['trs' => $trsClean, 'emp_no' => $empNo, 'exception' => $exception]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => $synced ? 'Attendance scan recorded.' : 'Attendance scan recorded. Legacy synchronization is pending.',
            'legacy_sync_pending' => !$synced,
            'details' => [
                'trs' => $trsClean,
                'title' => $training->TName,
                'emp_no' => $empNo,
                'emp_name' => mb_strtoupper($empName),
                'venue' => $training->Venue,
                'direction' => $event->direction,
                'time' => Carbon::parse($event->scanned_at)->format('d/m/Y H:i:s')
            ]
        ]);
    }
}
