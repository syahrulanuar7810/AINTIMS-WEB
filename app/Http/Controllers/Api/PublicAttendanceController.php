<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\LocalTraining;
use App\Models\Tms\TrainingSession;
use App\Models\AuditTrail;
use Carbon\Carbon;

class PublicAttendanceController extends Controller
{
    private function verifyToken(Request $request): bool
    {
        $token = $request->header('X-Gatekeeper-Token');
        $expected = config('services.gatekeeper.token');
        if (empty($expected)) {
            return true;
        }
        return $token === $expected;
    }

    private function resolveTrainingRecord($trs)
    {
        $trsClean = trim((string)$trs);
        if (empty($trsClean)) return null;

        // 1. Padanan langsung
        $training = LocalTraining::where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean)->first();
        if ($training) return $training;

        // 2. Normalkan imbuhan awalan TRS vs TR
        $variations = [$trsClean];
        if (str_starts_with(strtoupper($trsClean), 'TR') && !str_starts_with(strtoupper($trsClean), 'TRS')) {
            $variations[] = 'TRS' . substr($trsClean, 2);
        }
        if (str_starts_with(strtoupper($trsClean), 'TRS')) {
            $variations[] = 'TR' . substr($trsClean, 3);
        }
        $digits = preg_replace('/[^0-9]/', '', $trsClean);
        if (!empty($digits)) {
            $variations[] = 'TRS' . $digits;
            $variations[] = 'TR' . $digits;
            $variations[] = $digits;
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
                    
                    LocalTraining::updateOrCreate(
                        ['TRS' => $sTrs],
                        [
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
                        ]
                    );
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

    public function getSessionDetails(Request $request): JsonResponse
    {
        if (!$this->verifyToken($request)) {
            return response()->json(['error' => 'Unauthorized Access.'], 401);
        }

        $rawTrs = $request->query('trs');
        if (empty($rawTrs)) {
            return response()->json(['error' => 'TRS parameter is required.'], 400);
        }

        $training = $this->resolveTrainingRecord($rawTrs);
        if (!$training) {
            return response()->json(['error' => "Training session '{$rawTrs}' not found."], 404);
        }

        if (in_array(strtoupper(trim($training->Status)), ['CANCELLED', 'ARCHIVED', 'POSTPONED'])) {
            return response()->json(['error' => "This training session is marked as '{$training->Status}'."], 400);
        }

        // Semakan tarikh: tempoh tangguh 30 hari
        $today = Carbon::now()->startOfDay();
        $sdate = $training->TSDate ? Carbon::parse($training->TSDate)->startOfDay() : $today;
        $edate = $training->TEDate ? Carbon::parse($training->TEDate)->endOfDay() : $today->copy()->endOfDay();

        $sdateStr = $sdate->format('d/m/Y');
        $edateStr = $edate->format('d/m/Y');

        if (Carbon::now()->gt($edate->copy()->addDays(30))) {
            return response()->json([
                'success' => false,
                'code' => 'PAST_DATE',
                'date_mismatch' => true,
                'message' => "Training Session Expired. This session ended on {$edateStr}. Attendance registration is closed."
            ], 400);
        }

        return response()->json([
            'success' => true,
            'trs' => $training->TRS,
            'title' => $training->TName,
            'venue' => $training->Venue,
            'date' => $training->TSDate,
            'time' => $training->TSTime . ' - ' . $training->TETime,
            'trainer' => $training->Trainer,
            'ojt_no' => $training->OJTNo,
        ]);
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

        $trsVariations = [$trsClean];
        if (str_starts_with(strtoupper($trsClean), 'TR') && !str_starts_with(strtoupper($trsClean), 'TRS')) {
            $trsVariations[] = 'TRS' . substr($trsClean, 2);
        }
        if (str_starts_with(strtoupper($trsClean), 'TRS')) {
            $trsVariations[] = 'TR' . substr($trsClean, 3);
        }
        $digits = preg_replace('/[^0-9]/', '', $trsClean);
        if (!empty($digits)) {
            $trsVariations[] = 'TRS' . $digits;
            $trsVariations[] = 'TR' . $digits;
            $trsVariations[] = $digits;
        }
        $trsVariations = array_values(array_unique(array_filter($trsVariations)));

        // 1. HR_0027 Tempatan
        try {
            $rec = DB::table('HR_0027')
                ->where(function($q) use ($trsVariations) {
                    foreach ($trsVariations as $t) {
                        $q->orWhere(DB::raw('TRIM(TRS)'), $t)->orWhere('TRS', $t)->orWhere('TRS', 'LIKE', "%{$t}%");
                    }
                })
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();

            if ($rec) return $rec;
        } catch (\Exception $ex) {}

        // 2. HR_0027 SQLSRV
        try {
            $recSrv = DB::connection('sqlsrv')->table('HR_0027')
                ->where(function($q) use ($trsVariations) {
                    foreach ($trsVariations as $t) {
                        $q->orWhere(DB::raw('TRIM(TRS)'), $t)->orWhere('TRS', $t)->orWhere('TRS', 'LIKE', "%{$t}%");
                    }
                })
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();

            if ($recSrv) {
                try {
                    DB::table('HR_0027')->insertOrIgnore([
                        'TRS' => $recSrv->TRS,
                        'EmpNo' => $recSrv->EmpNo,
                        'Status' => $recSrv->Status ?? 'Registered',
                        'attended' => 0,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                } catch (\Exception $e) {}
                return $recSrv;
            }
        } catch (\Exception $ex) {}

        return null;
    }

    private function findEmployeeRecord($empNo)
    {
        $empVariations = $this->getEmpVariations($empNo);

        // 1. SY_0100 SQLSRV
        try {
            $emp = DB::connection('sqlsrv')->table('SY_0100')
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();
            if ($emp) return $emp;
        } catch (\Exception $ex) {}

        // 2. SY_0100 Tempatan
        try {
            $empLocal = DB::table('SY_0100')
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();
            if ($empLocal) return $empLocal;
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

    public function verifyEmployee(Request $request): JsonResponse
    {
        if (!$this->verifyToken($request)) {
            return response()->json(['error' => 'Unauthorized Access.'], 401);
        }

        $trsClean = trim($request->input('trs', ''));
        $empNo = trim($request->input('emp_no', ''));
        if (empty($empNo)) {
            return response()->json(['error' => 'Employee number is required.'], 400);
        }

        // Semakan tarikh jika TRS dibekalkan
        if (!empty($trsClean)) {
            $training = $this->resolveTrainingRecord($trsClean);

            if ($training) {
                $trsClean = $training->TRS;
                $today = Carbon::now()->startOfDay();
                $sdate = $training->TSDate ? Carbon::parse($training->TSDate)->startOfDay() : $today;
                $edate = $training->TEDate ? Carbon::parse($training->TEDate)->endOfDay() : $today->copy()->endOfDay();

                $sdateStr = $sdate->format('d/m/Y');
                $edateStr = $edate->format('d/m/Y');

                $statusClean = strtoupper(trim($training->Status ?? 'OPEN'));
                if ($statusClean === 'CANCELLED' || $statusClean === 'ARCHIVED' || $statusClean === 'POSTPONED') {
                    return response()->json([
                        'success' => false,
                        'code' => 'CLOSED',
                        'date_mismatch' => true,
                        'message' => "Attendance Registration Blocked: Session status is '{$statusClean}'."
                    ], 400);
                }

                if (Carbon::now()->gt($edate->copy()->addDays(30))) {
                    return response()->json([
                        'success' => false,
                        'code' => 'PAST_DATE',
                        'date_mismatch' => true,
                        'message' => "Training Session Expired. Session ended on {$edateStr}."
                    ], 400);
                }

                // Semakan pendaftaran: Sahkan jika kakitangan berdaftar dalam HR_0027
                $participantRecord = $this->findParticipantRecord($trsClean, $empNo);

                if (!$participantRecord) {
                    return response()->json([
                        'success' => false,
                        'code' => 'NOT_REGISTERED',
                        'registered' => false,
                        'message' => "Employee '{$empNo}' is not registered in training '{$trsClean}'. Please contact T&D."
                    ], 403);
                }

                $pStatus = strtoupper(trim($participantRecord->Status ?? ''));
                $isAttended = ($participantRecord->attended ?? 0) == 1
                    || in_array($pStatus, ['ATTENDED', 'VERIFIED', 'PRESENT', 'QR'])
                    || in_array(trim($participantRecord->EditUser ?? ''), ['QR_CHECKIN', 'AINEDU_QR', 'AINEDU_QUIZ']);

                if ($isAttended) {
                    return response()->json([
                        'success' => true,
                        'code' => 'ALREADY_ATTENDED',
                        'already_attended' => true,
                        'message' => 'You have already registered your attendance for this training session.'
                    ]);
                }
            }
        }

        $employee = $this->findEmployeeRecord($empNo);

        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Active employee record not found.'], 404);
        }

        $empName = trim($employee->EmpName ?? $employee->empname ?? $employee->Name ?? $empNo);
        $deptCode = trim($employee->Dept ?? $employee->deptcode ?? $employee->Department ?? '-');
        $superCode = trim($employee->supercode ?? $employee->SupervisorNo ?? '');

        $supervisorName = 'N/A';
        if (!empty($superCode)) {
            $superEmp = $this->findEmployeeRecord($superCode);
            if ($superEmp) {
                $supervisorName = trim($superEmp->EmpName ?? $superEmp->empname ?? $superEmp->Name ?? 'N/A');
            }
        }

        $empNoClean = mb_convert_encoding(trim($employee->EmpNo ?? $employee->empno ?? $empNo), 'UTF-8', 'UTF-8');
        $nameClean = mb_convert_encoding(mb_strtoupper($empName), 'UTF-8', 'UTF-8');
        $deptClean = mb_convert_encoding(mb_strtoupper($deptCode), 'UTF-8', 'UTF-8');
        $superClean = mb_convert_encoding(mb_strtoupper($supervisorName), 'UTF-8', 'UTF-8');

        return response()->json([
            'success' => true,
            'registered' => true,
            'emp_no' => $empNoClean,
            'name' => $nameClean,
            'department' => $deptClean,
            'supervisor' => $superClean,
        ]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        if (!$this->verifyToken($request)) {
            return response()->json(['error' => 'Unauthorized Access.'], 401);
        }

        $trsClean = trim($request->input('trs', ''));
        $empNo = trim($request->input('emp_no', ''));

        if (empty($trsClean) || empty($empNo)) {
            return response()->json(['error' => 'TRS and Employee Number are required.'], 400);
        }

        $training = LocalTraining::where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean)->first();
        if (!$training) {
            return response()->json(['error' => 'Training session not found.'], 404);
        }

        $employeeExists = $this->findEmployeeRecord($empNo);
        if (!$employeeExists) {
            return response()->json(['error' => 'Employee is not active or does not exist.'], 404);
        }

        $empName = trim($employeeExists->EmpName ?? $employeeExists->empname ?? $employeeExists->Name ?? $empNo);
        $empVariations = $this->getEmpVariations($empNo);

        DB::beginTransaction();
        try {
            $participant = $this->findParticipantRecord($trsClean, $empNo);

            if ($participant) {
                // Kemas kini HR_0027 Tempatan: tandakan attended=1 dan Status=ATTENDED (Menunggu Kuiz/Pengesahan)
                DB::table('HR_0027')
                    ->where(function($q) use ($trsClean) {
                        $q->where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean);
                    })
                    ->where(function($q) use ($empVariations) {
                        foreach ($empVariations as $e) {
                            $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                        }
                    })
                    ->update([
                        'attended'   => 1,
                        'Status'     => 'ATTENDED',
                        'updated_at' => now()
                    ]);
            } else {
                // Pekerja hadir terus tetapi tidak diprapendaftaran — tambah sebagai hadir
                DB::table('HR_0027')->insert([
                    'TRS'              => $trsClean,
                    'EmpNo'            => $empNo,
                    'Status'           => 'ATTENDED',
                    'attended'         => 1,
                    'handout_complete' => 0,
                    'Registered'       => Carbon::now()->format('Y-m-d'),
                    'created_at'       => now(),
                    'updated_at'       => now()
                ]);
            }

            // Selaraskan ke HR_0027 SQL Server
            try {
                DB::connection('sqlsrv')->table('HR_0027')
                    ->where(function($q) use ($trsClean) {
                        $q->where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean);
                    })
                    ->where(function($q) use ($empVariations) {
                        foreach ($empVariations as $e) {
                            $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                        }
                    })
                    ->update([
                        'Status'   => 'ATTENDED',
                        'EditUser' => 'QR_CHECKIN',
                        'EditDate' => now()->format('Y-m-d'),
                        'EditTime' => now()->format('H:i:s'),
                    ]);
            } catch (\Exception $e) {
                Log::warning("Main SQLSRV HR_0027 check-in sync failed: " . $e->getMessage());
            }

            // Kira bilangan yang hadir
            $attendedCount = DB::table('HR_0027')
                ->where(function($q) use ($trsClean) {
                    $q->where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean);
                })
                ->where(function($q) {
                    $q->where('attended', 1)->orWhereIn(DB::raw('TRIM(Status)'), ['YES', 'VERIFIED', 'ATTENDED', 'QR', 'Yes']);
                })
                ->count();

            // Kemas kini bilangan Sebenar & Status HR_0026 Tempatan
            DB::table('HR_0026')->where(DB::raw('TRIM(TRS)'), $trsClean)->update([
                'Actual' => $attendedCount,
                'Status' => 'IN_PROGRESS'
            ]);

            // Selaraskan ke HR_0026 SQL Server
            try {
                DB::connection('sqlsrv')->table('HR_0026')
                    ->where(DB::raw('TRIM(TRS)'), $trsClean)
                    ->update(['Actual' => $attendedCount, 'Status' => 'IN_PROGRESS']);
            } catch (\Exception $e) {}

            // 2. Selaraskan ke sambungan MySQL AINEdu jika dikonfigurasikan
            try {
                if (config('database.connections.ainedu.database')) {
                    DB::connection('ainedu')->table('HR_0027')
                        ->where('EmpNo', $empNo)
                        ->update(['attended' => 1, 'updated_at' => now()]);

                    DB::connection('ainedu')->table('HR_0026')
                        ->where('TRS', $trsClean)
                        ->update(['Actual' => $attendedCount]);
                }
            } catch (\Exception $e) {}

            AuditTrail::create([
                'USER_ID' => $empNo,
                'USER_NAME' => $empName,
                'ACTION_TYPE' => 'QR_CHECKIN',
                'PAGE_NAME' => 'WP Attendance Portal',
                'DESCRIPTION' => "Employee self-registered attendance via QR Code scan for TRS: {$trsClean}",
                'IP_ADDRESS' => $request->ip(),
                'ADDDATE' => Carbon::now()->format('Y-m-d'),
                'ADDTIME' => Carbon::now()->format('H:i:s'),
            ]);

            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'Attendance registered successfully.',
                'details' => [
                    'trs' => $trsClean,
                    'title' => $training->TName,
                    'emp_no' => $empNo,
                    'emp_name' => $empName,
                    'venue' => $training->Venue,
                    'time' => Carbon::now()->format('d/m/Y H:i:s')
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("QR Self Check-in Error: " . $e->getMessage());
            return response()->json(['error' => 'Database error recording check-in.'], 500);
        }
    }
}
