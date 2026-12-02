<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Evaluation;
use App\Models\AuditTrail;
use App\Services\AinEduObservationSyncService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SupervisorDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $actualLevel = (int)$user->level;
        $level = $actualLevel === 4
            ? (int) $request->input('test_level', session('test_level', $actualLevel))
            : $actualLevel;

        $empNo = trim($user->EmpNo ?? '');
        if ($actualLevel === 4 && $request->has('supervisor_empno')) {
            $empNo = trim($request->input('supervisor_empno'));
        }

        // Dapatkan maklumat profil terperinci bagi penyelia semasa daripada SY_0100 tempatan atau sandaran pengguna Auth
        $employeeDetails = null;
        try {
            $employeeDetails = DB::table('SY_0100')->where('EmpNo', $empNo)->orWhere('empno', $empNo)->first();
        } catch (\Exception $e) {}

        if (!$employeeDetails && !\Illuminate\Support\Facades\Cache::get('sqlsrv_offline')) {
            try {
                $employeeDetails = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $empNo)->orWhere('empno', $empNo)->first();
            } catch (\Exception $e) {}
        }

        $userProfile = (object)[
            'emp_no' => $empNo,
            'name' => mb_strtoupper(trim($employeeDetails->EmpName ?? $employeeDetails->empname ?? $employeeDetails->fullname ?? $user->EmpName ?? 'SUPERVISOR')),
            'position' => mb_strtoupper(trim($employeeDetails->Post ?? $employeeDetails->post ?? $employeeDetails->position ?? 'SUPERVISOR / EVALUATOR')),
            'division' => mb_strtoupper(trim($employeeDetails->Div ?? $employeeDetails->div ?? $employeeDetails->divcode ?? 'MAIN')),
            'department' => mb_strtoupper(trim($employeeDetails->Dept ?? $employeeDetails->dept ?? $employeeDetails->deptcode ?? 'PRODUCTION')),
            'section' => mb_strtoupper(trim($employeeDetails->Sec ?? $employeeDetails->sec ?? $employeeDetails->seccode ?? 'MAIN')),
            'join_date' => isset($employeeDetails->JoinDate) && $employeeDetails->JoinDate ? Carbon::parse($employeeDetails->JoinDate)->format('d M Y') : (isset($employeeDetails->joindate) && $employeeDetails->joindate ? Carbon::parse($employeeDetails->joindate)->format('d M Y') : '01 Jan 2020'),
            'access_level' => '0' . $level,
            'email' => mb_strtolower(trim($employeeDetails->Email ?? $employeeDetails->email ?? 'supervisor@ainmedicare.com.my')),
        ];

        // 1. Dapatkan Pekerja Bawahan untuk Penyelia (padanan supercode atau jabatan + seksyen)
        $subordinates = $this->resolveSubordinates($empNo, $employeeDetails);
        $subordinateEmpNos = $subordinates->pluck('emp_no')->toArray();

        // Rekonsiliasi skor kuiz QR yang telah dimuktamadkan ke HR_0027 sebelum memaparkan (muat awal).
        $this->reconcileFinalizedQuizScores($empNo, $employeeDetails);

        // 2. Dapatkan Rekod Latihan Pekerja Bawahan (dengan keselamatan collation)
        $subordinateTrainings = collect();
        try {
            $query = DB::table('HR_0027 as p')
                ->join('HR_0026 as t', 't.TRS', '=', 'p.TRS')
                ->leftJoin('SY_0100 as s', 'p.EmpNo', '=', 's.EmpNo');

            if (!empty($subordinateEmpNos)) {
                $query->whereIn('p.EmpNo', $subordinateEmpNos);
            } else {
                $query->where('s.supercode', $empNo);
            }

            $query->whereDate('t.TSDate', '>=', '2026-01-01');

            $subordinateTrainings = $query->select(
                    'p.TRS as refnum',
                    'p.EmpNo as emp_no',
                    DB::raw('COALESCE(s.EmpName, p.EmpNo) as emp_name'),
                    't.TName as topic',
                    't.TSDate as entryin',
                    't.TSTime as TSTime',
                    't.Venue as Venue',
                    't.Trainer as Trainer',
                    't.TrainerType as TrainerType',
                    't.training_type as training_type',
                    't.OJTNo as ojt_no',
                    't.methodology as methodology',
                    'p.quiz_score as quiz_score',
                    'p.quiz_remarks as quiz_remarks',
                    'p.verification_status as verification_status',
                    'p.OJT_Status as ojt_status',
                    'p.OJT_Score as ojt_score'
                )
                ->orderBy('t.TSDate', 'desc')
                ->limit(100)
                ->get();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("SupervisorDashboard subordinateTrainings error: " . $e->getMessage());
        }

        // Tab 1: Senarai OJT (Penilaian Di Tempat Kerja)
        $ojtEvaluationsList = $this->filterOjtEvaluations($subordinateTrainings);

        // 3. Pengiraan Peringatan Tindakan Perlu Dibuat (To-Do)
        $pendingOjtCount = $ojtEvaluationsList->filter(function($item) {
            $hasScore = ($item->ojt_score !== null && $item->ojt_score !== '' && is_numeric($item->ojt_score));
            $isDone = $hasScore || in_array(strtoupper(trim((string)($item->ojt_status ?? ''))), ['COMPETENT', 'PASSED', 'PASS']);
            return !$isDone;
        })->count();

        $pendingTeeCount = 0;
        try {
            $pendingTeeCount = Evaluation::where(function($q) use ($subordinateEmpNos, $empNo) {
                    if (!empty($subordinateEmpNos)) {
                        $q->whereIn('empno', $subordinateEmpNos)->orWhere('eemp', $empNo)->orWhereRaw("TRIM(eemp) = ?", [$empNo]);
                    } else {
                        $q->where('eemp', $empNo)->orWhereRaw("TRIM(eemp) = ?", [$empNo]);
                    }
                })
                ->where(function($q) {
                    $q->where('refnum', 'NOT LIKE', 'OJT%')
                      ->orWhereNull('refnum');
                })
                ->where(function($q) {
                    $q->whereNotIn(DB::raw("UPPER(TRIM(status))"), ['EVALUATED', 'VERIFIED BY TND'])
                      ->orWhereNull('status');
                })
                ->count();
        } catch (\Exception $e) {}

        $pendingQuizMarkingCount = $subordinateTrainings->filter(function($item) {
            return $item->quiz_score === null || $item->quiz_score == 0;
        })->count();

        // Jumlah Penilaian Belum Selesai
        $totalPendingEvaluations = $pendingOjtCount + $pendingTeeCount;

        // Sandaran Pratonton Luar Talian Tempatan
        if ($ojtEvaluationsList->isEmpty()) {
            $ojtEvaluationsList = collect([
                (object)[
                    'refnum' => 'TRS2026-001',
                    'emp_no' => 'E1001',
                    'emp_name' => 'AHMAD FAIZAL BIN HASSAN',
                    'topic' => 'GOOD MANUFACTURING PRACTICE (GMP) IN PRODUCTION',
                    'entryin' => '2026-08-25',
                    'ojt_status' => 'PENDING',
                    'ojt_score' => null,
                    'verification_status' => 'VERIFIED',
                ],
                (object)[
                    'refnum' => 'TRS2026-002',
                    'emp_no' => 'E1002',
                    'emp_name' => 'SITI NURHALIZA BINTI ZAINAL',
                    'topic' => 'CLEANROOM SANITIZATION & PROTOCOL HG14',
                    'entryin' => '2026-08-26',
                    'ojt_status' => 'PENDING',
                    'ojt_score' => null,
                    'verification_status' => 'VERIFIED',
                ],
                (object)[
                    'refnum' => 'TRS2026-003',
                    'emp_no' => 'E1003',
                    'emp_name' => 'MOHD SHAHRIL BIN AZMI',
                    'topic' => 'ASEPTIC TECHNIQUE & AIRFLOW OPERATIONS',
                    'entryin' => '2026-08-28',
                    'ojt_status' => 'EVALUATED',
                    'ojt_score' => '88.5',
                    'verification_status' => 'VERIFIED',
                ],
            ]);
        }

        // Tab 2: Senarai TEE (Penilaian Keberkesanan 6 Bulan) (Tidak termasuk rekod OJT*)
        $teeEvaluationsList = collect();
        try {
            $teeEvaluationsList = Evaluation::where(function($q) use ($subordinateEmpNos, $empNo) {
                    if (!empty($subordinateEmpNos)) {
                        $q->whereIn('empno', $subordinateEmpNos)->orWhere('eemp', $empNo)->orWhereRaw("TRIM(eemp) = ?", [$empNo]);
                    } else {
                        $q->where('eemp', $empNo)->orWhereRaw("TRIM(eemp) = ?", [$empNo]);
                    }
                })
                ->where(function($q) {
                    $q->where('refnum', 'NOT LIKE', 'OJT%')
                      ->orWhereNull('refnum');
                })
                ->orderBy('teid', 'desc')
                ->get();

            if ($teeEvaluationsList->isEmpty()) {
                $teeEvaluationsList = Evaluation::where(function($q) use ($empNo) {
                        $q->where('eemp', $empNo)->orWhereRaw("TRIM(eemp) = ?", [$empNo]);
                    })
                    ->where(function($q) {
                        $q->where('refnum', 'NOT LIKE', 'OJT%')
                          ->orWhereNull('refnum');
                    })
                    ->orderBy('teid', 'desc')
                    ->limit(20)
                    ->get();
            }
        } catch (\Exception $e) {}

        // 5. Sesi Latihan Akan Datang yang Tersedia untuk Pendaftaran Pekerja Bawahan
        $upcomingSessions = collect();
        try {
            $upcomingSessions = DB::table('HR_0026')
                ->whereIn('Status', ['OPEN', 'Yes', 'ACTIVE', 'CONFIRMED', 'IN_PROGRESS', 'IN-PROGRESS', 'In-Progress'])
                ->orWhere('TSDate', '>=', date('Y-m-d'))
                ->select('TRS as refnum', 'TName as topic', 'TSDate as entryin', 'TSTime', 'Venue', 'Trainer', 'TrainerType')
                ->orderBy('TSDate', 'asc')
                ->limit(20)
                ->get();
        } catch (\Exception $e) {}

        // 6. Rekod Sejarah Latihan Peribadi Penyelia (HR_0027 + HR_0020 + te_0001)
        $personalTrainings = collect();
        $personalEmpNo = $empNo;
        try {
            $personalTrainings = DB::table('HR_0027 as p')
                ->join('HR_0026 as t', function($join) {
                    $join->on(DB::raw("TRIM(p.TRS)"), '=', DB::raw("TRIM(t.TRS)"));
                })
                ->leftJoin('te_0001 as e', function($join) use ($personalEmpNo) {
                    $join->on(DB::raw("TRIM(t.TName)"), '=', DB::raw("TRIM(e.topic)"))
                         ->where(function($q) use ($personalEmpNo) {
                             $q->where('e.empno', $personalEmpNo)
                               ->orWhereRaw("TRIM(e.empno) = ?", [$personalEmpNo]);
                         });
                })
                ->where(function($q) use ($personalEmpNo) {
                    $q->where('p.EmpNo', $personalEmpNo)
                      ->orWhereRaw("TRIM(p.EmpNo) = ?", [$personalEmpNo]);
                })
                ->select(
                    DB::raw("TRIM(t.TRS) as refnum"),
                    't.TName as topic',
                    't.TSDate as entryin',
                    't.TEDate as entryout',
                    't.TSTime as TSTime',
                    't.TETime as TETime',
                    't.Venue as Venue',
                    't.Trainer as Trainer',
                    't.TrainerType as TrainerType',
                    'p.Quiz_Score as quiz_score',
                    'p.is_verified as is_verified',
                    'p.Verification_Status as verification_status',
                    'p.verification_remarks as verification_remarks',
                    'e.status as eval_status',
                    'e.totaleffective as totaleffective',
                    'e.teid as teid',
                    'e.duedate as duedate',
                    'e.dtissued as dtissued'
                )
                ->orderBy('t.TSDate', 'desc')
                ->get();
        } catch (\Exception $e) {}

        // Sandaran: Jika tiada rekod bagi penyelia atas-nama yang dipilih, semak pengguna yang log masuk
        $userEmpNo = trim($user->EmpNo ?? '');
        if ($personalTrainings->isEmpty() && $personalEmpNo !== $userEmpNo) {
            try {
                $personalTrainings = DB::table('HR_0027 as p')
                    ->join('HR_0026 as t', function($join) {
                        $join->on(DB::raw("TRIM(p.TRS)"), '=', DB::raw("TRIM(t.TRS)"));
                    })
                    ->leftJoin('te_0001 as e', function($join) use ($userEmpNo) {
                        $join->on(DB::raw("TRIM(t.TName)"), '=', DB::raw("TRIM(e.topic)"))
                             ->where(function($q) use ($userEmpNo) {
                                 $q->where('e.empno', $userEmpNo)
                                   ->orWhereRaw("TRIM(e.empno) = ?", [$userEmpNo]);
                             });
                    })
                    ->where(function($q) use ($userEmpNo) {
                        $q->where('p.EmpNo', $userEmpNo)
                          ->orWhereRaw("TRIM(p.EmpNo) = ?", [$userEmpNo]);
                    })
                    ->select(
                        DB::raw("TRIM(t.TRS) as refnum"),
                        't.TName as topic',
                        't.TSDate as entryin',
                        't.TEDate as entryout',
                        't.TSTime as TSTime',
                        't.TETime as TETime',
                        't.Venue as Venue',
                        't.Trainer as Trainer',
                        't.TrainerType as TrainerType',
                        'p.Quiz_Score as quiz_score',
                        'p.is_verified as is_verified',
                        'p.Verification_Status as verification_status',
                        'p.verification_remarks as verification_remarks',
                        'e.status as eval_status',
                        'e.totaleffective as totaleffective',
                        'e.teid as teid',
                        'e.duedate as duedate',
                        'e.dtissued as dtissued'
                    )
                    ->orderBy('t.TSDate', 'desc')
                    ->get();
                if ($personalTrainings->isNotEmpty()) {
                    $personalEmpNo = $userEmpNo;
                }
            } catch (\Exception $e) {}
        }

        // Gabungkan sejarah latihan selesai warisan daripada HR_0020
        $existingTopics = $personalTrainings->pluck('topic')->map(fn($t) => strtoupper(trim((string)$t)))->toArray();
        try {
            $legacyRecords = DB::table('HR_0020')
                ->where(function($q) use ($personalEmpNo, $userEmpNo) {
                    $q->where('EmpNo', $personalEmpNo)
                      ->orWhereRaw("TRIM(EmpNo) = ?", [$personalEmpNo])
                      ->orWhere('EmpNo', $userEmpNo)
                      ->orWhereRaw("TRIM(EmpNo) = ?", [$userEmpNo]);
                })
                ->select(
                    'Title as topic',
                    'TDate as entryin',
                    'TopicNo as topic_no',
                    'Trainer as trainer',
                    'Venue as venue',
                    'Category as category',
                    'Status as status'
                )
                ->orderBy('TDate', 'desc')
                ->get();

            foreach ($legacyRecords as $leg) {
                $legTopic = trim((string)$leg->topic);
                if (!empty($legTopic) && !in_array(strtoupper($legTopic), $existingTopics)) {
                    $existingTopics[] = strtoupper($legTopic);

                    $isOnline = (
                        strcasecmp(trim((string)($leg->topic_no ?? '')), 'AINEDU') === 0 ||
                        stripos((string)($leg->category ?? ''), 'Online') !== false ||
                        stripos((string)($leg->category ?? ''), 'E-Learning') !== false ||
                        stripos((string)($leg->venue ?? ''), 'AINEDU') !== false ||
                        stripos((string)($leg->trainer ?? ''), 'AINEDU') !== false
                    );

                    if ($isOnline) {
                        $refCode = 'AINEDU';
                    } elseif (!empty($leg->topic_no) && trim($leg->topic_no) !== '-') {
                        $refCode = trim($leg->topic_no);
                    } else {
                        $refCode = 'HR-RECORD';
                    }

                    $personalTrainings->push((object)[
                        'refnum' => $refCode,
                        'topic' => $legTopic,
                        'entryin' => $leg->entryin ? Carbon::parse($leg->entryin)->format('Y-m-d') : null,
                        'entryout' => $leg->entryin ? Carbon::parse($leg->entryin)->format('Y-m-d') : null,
                        'TSTime' => '09:00 AM',
                        'TETime' => '05:00 PM',
                        'Venue' => $leg->venue ?: ($isOnline ? 'AINEDU ONLINE PORTAL' : 'Ain Medicare Training Room'),
                        'Trainer' => $leg->trainer ?: ($isOnline ? 'AINEDU E-LEARNING' : 'Internal Staff Trainer'),
                        'TrainerType' => $isOnline ? 'Online / E-Learning' : ($leg->category ?: 'Internal'),
                        'quiz_score' => null,
                        'is_verified' => 1,
                        'verification_status' => 'VERIFIED',
                        'verification_remarks' => $isOnline ? 'Online E-Learning (AINEDU)' : 'Legacy HR Record Verified',
                        'eval_status' => 'COMPLETED',
                        'totaleffective' => null,
                        'teid' => null,
                        'duedate' => null,
                        'dtissued' => null
                    ]);
                }
            }
        } catch (\Exception $e) {}

        // Gabungkan sesi penilaian daripada te_0001 (di mana pengguna merupakan peserta)
        try {
            $teRecords = DB::table('te_0001')
                ->where(function($q) use ($personalEmpNo, $userEmpNo) {
                    $q->where('empno', $personalEmpNo)
                      ->orWhereRaw("TRIM(empno) = ?", [$personalEmpNo])
                      ->orWhere('empno', $userEmpNo)
                      ->orWhereRaw("TRIM(empno) = ?", [$userEmpNo]);
                })
                ->select(
                    'refnum',
                    'topic',
                    'entryin',
                    'entryout',
                    'trainer_name as Trainer',
                    'trainer_type as TrainerType',
                    'status as eval_status',
                    'totaleffective',
                    'teid',
                    'duedate',
                    'dtissued'
                )
                ->orderBy('entryin', 'desc')
                ->get();

            foreach ($teRecords as $te) {
                $teTopic = trim((string)$te->topic);
                if (!empty($teTopic) && !in_array(strtoupper($teTopic), $existingTopics)) {
                    $existingTopics[] = strtoupper($teTopic);
                    $personalTrainings->push((object)[
                        'refnum' => trim((string)$te->refnum) ?: 'TEE',
                        'topic' => $teTopic,
                        'entryin' => $te->entryin ? Carbon::parse($te->entryin)->format('Y-m-d') : null,
                        'entryout' => $te->entryout ? Carbon::parse($te->entryout)->format('Y-m-d') : null,
                        'TSTime' => '09:00 AM',
                        'TETime' => '05:00 PM',
                        'Venue' => 'Ain Medicare Training Room',
                        'Trainer' => $te->Trainer ?: 'Internal Staff Trainer',
                        'TrainerType' => $te->TrainerType ?: 'Internal',
                        'quiz_score' => null,
                        'is_verified' => 1,
                        'verification_status' => 'VERIFIED',
                        'verification_remarks' => 'Evaluation Record',
                        'eval_status' => strtoupper(trim((string)$te->eval_status)) ?: 'EVALUATED',
                        'totaleffective' => $te->totaleffective,
                        'teid' => $te->teid,
                        'duedate' => $te->duedate,
                        'dtissued' => $te->dtissued
                    ]);
                }
            }
        } catch (\Exception $e) {}

        // Sandaran cermin SQLSRV jika masih kosong
        if ($personalTrainings->isEmpty() && !\Illuminate\Support\Facades\Cache::get('sqlsrv_offline')) {
            try {
                $sqlsrvRecords = DB::connection('sqlsrv')->table('HR_0020')
                    ->where(function($q) use ($personalEmpNo, $userEmpNo) {
                        $q->where('EmpNo', $personalEmpNo)
                          ->orWhereRaw("TRIM(EmpNo) = ?", [$personalEmpNo])
                          ->orWhere('EmpNo', $userEmpNo)
                          ->orWhereRaw("TRIM(EmpNo) = ?", [$userEmpNo]);
                    })
                    ->select('Title as topic', 'TDate as entryin', 'TopicNo as topic_no', 'Trainer as trainer', 'Venue as venue', 'Category as category')
                    ->orderBy('TDate', 'desc')
                    ->get();

                foreach ($sqlsrvRecords as $leg) {
                    $legTopic = trim((string)$leg->topic);
                    if (!empty($legTopic) && !in_array(strtoupper($legTopic), $existingTopics)) {
                        $existingTopics[] = strtoupper($legTopic);

                        $isOnline = (
                            strcasecmp(trim((string)($leg->topic_no ?? '')), 'AINEDU') === 0 ||
                            stripos((string)($leg->category ?? ''), 'Online') !== false ||
                            stripos((string)($leg->category ?? ''), 'E-Learning') !== false ||
                            stripos((string)($leg->venue ?? ''), 'AINEDU') !== false ||
                            stripos((string)($leg->trainer ?? ''), 'AINEDU') !== false
                        );

                        if ($isOnline) {
                            $refCode = 'AINEDU';
                        } elseif (!empty($leg->topic_no) && trim($leg->topic_no) !== '-') {
                            $refCode = trim($leg->topic_no);
                        } else {
                            $refCode = 'HR-RECORD';
                        }

                        $personalTrainings->push((object)[
                            'refnum' => $refCode,
                            'topic' => $legTopic,
                            'entryin' => $leg->entryin ? Carbon::parse($leg->entryin)->format('Y-m-d') : null,
                            'entryout' => $leg->entryin ? Carbon::parse($leg->entryin)->format('Y-m-d') : null,
                            'TSTime' => '09:00 AM',
                            'TETime' => '05:00 PM',
                            'Venue' => $leg->venue ?: ($isOnline ? 'AINEDU ONLINE PORTAL' : 'Ain Medicare Training Room'),
                            'Trainer' => $leg->trainer ?: ($isOnline ? 'AINEDU E-LEARNING' : 'Internal Staff Trainer'),
                            'TrainerType' => $isOnline ? 'Online / E-Learning' : ($leg->category ?: 'Internal'),
                            'quiz_score' => null,
                            'is_verified' => 1,
                            'verification_status' => 'VERIFIED',
                            'verification_remarks' => $isOnline ? 'Online E-Learning (AINEDU)' : 'Legacy HR Record Verified',
                            'eval_status' => 'COMPLETED',
                            'totaleffective' => null,
                            'teid' => null,
                            'duedate' => null,
                            'dtissued' => null
                        ]);
                    }
                }
            } catch (\Exception $e) {}
        }

        // Isih semua rekod latihan peribadi secara menurun mengikut tarikh mula
        $personalTrainings = $personalTrainings->sortByDesc(function($item) {
            return $item->entryin ?? '1970-01-01';
        })->values();

        // 7. Senarai Sesi Latihan Terkini untuk Tab Markah Kuiz Bagi Latihan
        $latestTrainings = collect();
        try {
            $latestTrainings = DB::table('HR_0026 as t')
                ->where(function($q) use ($empNo, $userProfile) {
                    $q->where('t.Trainer', $empNo)
                      ->orWhere('t.Trainer', 'LIKE', "%{$empNo}%")
                      ->orWhere(DB::raw('UPPER(TRIM(t.Trainer))'), strtoupper(trim($userProfile->name)));
                })
                ->whereDate('t.TSDate', '>=', '2022-01-01')
                ->select(
                    DB::raw('TRIM(t.TRS) as refnum'),
                    't.TName as topic',
                    't.TSDate as entryin',
                    't.TSTime as TSTime',
                    't.Venue as Venue',
                    't.Trainer as Trainer',
                    't.TrainerType as TrainerType'
                )
                ->orderBy('t.TSDate', 'desc')
                ->limit(40)
                ->get();
        } catch (\Exception $e) {}

        // Sandaran: Jika jurulatih tiada sesi langsung sebagai jurulatih utama, paparkan semua sesi latihan aktif terkini
        if ($latestTrainings->isEmpty()) {
            try {
                $latestTrainings = DB::table('HR_0026 as t')
                    ->whereDate('t.TSDate', '>=', '2022-01-01')
                    ->select(
                        DB::raw('TRIM(t.TRS) as refnum'),
                        't.TName as topic',
                        't.TSDate as entryin',
                        't.TSTime as TSTime',
                        't.Venue as Venue',
                        't.Trainer as Trainer',
                        't.TrainerType as TrainerType'
                    )
                    ->orderBy('t.TSDate', 'desc')
                    ->limit(20)
                    ->get();
            } catch (\Exception $e) {}
        }

        $allTrainingAttendees = collect();
        if ($latestTrainings->isNotEmpty()) {
            $trsList = array_map('trim', $latestTrainings->pluck('refnum')->toArray());
            
            $dbAttendees = collect();
            try {
                $dbAttendees = DB::table('HR_0027 as p')
                    ->leftJoin('SY_0100 as s', 'p.EmpNo', '=', 's.EmpNo')
                    ->whereIn('p.TRS', $trsList)
                    ->select(
                        DB::raw('TRIM(p.TRS) as refnum'),
                        DB::raw('TRIM(p.EmpNo) as emp_no'),
                        DB::raw('COALESCE(s.empname, p.EmpNo) as emp_name'),
                        DB::raw('COALESCE(s.Post, "STAFF") as position'),
                        DB::raw('COALESCE(s.DEPT, "PRODUCTION") as department'),
                        'p.quiz_score as quiz_score',
                        'p.quiz_remarks as quiz_remarks',
                        'p.verification_status as verification_status'
                    )
                    ->orderBy('s.empname', 'asc')
                    ->get();

                // Dapatkan cubaan kuiz dalam talian daripada jadual quiz_attempts untuk melengkapkan markah & catatan kuiz
                $onlineAttempts = DB::table('quiz_attempts')
                    ->whereIn(DB::raw('TRIM(trs)'), $trsList)
                    ->where('is_finalized', true)
                    ->get()
                    ->groupBy(fn($item) => trim($item->trs) . '_' . trim($item->emp_no));

                foreach ($dbAttendees as $att) {
                    $key = trim($att->refnum) . '_' . trim($att->emp_no);
                    if ($onlineAttempts->has($key)) {
                        $attempt = $onlineAttempts->get($key)->first();
                        if (($att->quiz_score === null || $att->quiz_score === '') && isset($attempt->percentage)) {
                            $att->quiz_score = round($attempt->percentage, 1);
                        }
                        $att->quiz_remarks = 'Online Quiz Assessment (' . round($attempt->percentage ?? 0, 1) . '%)';
                    }
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("SupervisorDashboard dbAttendees error: " . $e->getMessage());
            }

            $groupedDbAttendees = $dbAttendees->groupBy(fn($item) => trim($item->refnum));

            $allTrainingAttendees = $latestTrainings->mapWithKeys(function($t) use ($groupedDbAttendees) {
                $trs = trim($t->refnum);
                $attendees = $groupedDbAttendees->get($trs, collect());
                $t->total_attendees = $attendees->count();
                $t->pending_marks = $attendees->filter(function($a) { return $a->quiz_score === null || $a->quiz_score === ''; })->count();
                return [$trs => $attendees->values()];
            });
        }
        $subordinateCount = $subordinates->count();
        $completedEvaluationsCount = 0;
        try {
            $completedEvaluationsCount = Evaluation::whereIn('empno', $subordinateEmpNos)
                ->whereIn('status', ['EVALUATED', 'VERIFIED BY TND', 'COMPLETED'])
                ->count();
        } catch (\Exception $e) {}

        $scores = $subordinateTrainings->pluck('quiz_score')->map(function($val) {
            if ($val === null || $val === '') return null;
            if (preg_match('/([0-9\.]+)/', (string)$val, $matches)) {
                return (float)$matches[1];
            }
            return null;
        })->filter(function($val) {
            return $val !== null && $val > 0;
        });
        $avgQuizScore = $scores->count() > 0 ? round($scores->avg(), 1) : null;

        // Dapatkan kandungan penilaian ID 46 untuk disematkan dalam tab Penilaian TEE (Minimum 6 Bulan)
        $evaluation = Evaluation::find(46);
        $training = null;
        if ($evaluation) {
            $employee = \App\Models\LegacyEmployee::with('supervisor')->where('empno', $evaluation->empno)->first();
            if ($employee && $employee->supervisor) {
                $evaluation->eemp = trim($employee->supercode);
                $evaluation->ename = trim($employee->supervisor->empname);
                $evaluation->eemail = trim($employee->supervisor->email);
            }
            $training = \App\Models\LocalTraining::where(DB::raw('trim(TName)'), trim($evaluation->topic))
                ->where('TSDate', \Carbon\Carbon::parse($evaluation->entryin)->format('Y-m-d'))
                ->first();
        }

        // Dapatkan senarai penyelia/penilai untuk pilihan penyelia atas-nama bagi Pentadbir
        $supervisorList = collect();
        try {
            $supervisorList = DB::table('SY_0100')
                ->select('EmpNo as emp_no', 'EmpName as name', 'Dept as dept', 'Post as position')
                ->where('EmpName', 'NOT LIKE', '%FARAHA%')
                ->where('EmpName', 'NOT LIKE', 'NO PARTICIPANT%')
                ->orderBy('EmpName', 'asc')
                ->get();
        } catch (\Exception $e) {}

        if ($supervisorList->isEmpty()) {
            $supervisorList = collect([
                (object)['emp_no' => 'C1002', 'name' => 'SUPERVISOR EVALUATOR', 'dept' => 'PRODUCTION', 'position' => 'SUPERVISOR'],
                (object)['emp_no' => 'C1001', 'name' => 'AHMAD RAZALI BIN MAHMUD', 'dept' => 'PRODUCTION', 'position' => 'LEAD EVALUATOR'],
            ]);
        }

        return view('supervisor.dashboard', compact(
            'userProfile',
            'level',
            'supervisorList',
            'subordinates',
            'subordinateCount',
            'subordinateTrainings',
            'pendingOjtCount',
            'pendingTeeCount',
            'pendingQuizMarkingCount',
            'totalPendingEvaluations',
            'completedEvaluationsCount',
            'avgQuizScore',
            'ojtEvaluationsList',
            'teeEvaluationsList',
            'upcomingSessions',
            'personalTrainings',
            'latestTrainings',
            'allTrainingAttendees',
            'evaluation',
            'training'
        ));
    }

    // Titik Akhir AJAX: Daftarkan Pekerja Bawahan untuk Latihan
    public function registerSubordinate(Request $request)
    {
        $request->validate([
            'emp_no' => 'required|string',
            'trs_code' => 'required|string',
        ]);

        $empNo = trim($request->emp_no);
        $trs = trim($request->trs_code);

        // Dapatkan nama pekerja daripada SY_0100
        $emp = DB::table('SY_0100')->where('EmpNo', $empNo)->orWhere('empno', $empNo)->first();
        $empName = $emp ? trim($emp->EmpName ?? $emp->empname ?? $emp->fullname ?? 'STAFF') : 'STAFF';

        // Semak jika sudah berdaftar dalam HR_0027
        $exists = DB::table('HR_0027')->where('TRS', $trs)->where('EmpNo', $empNo)->exists();
        if ($exists) {
            return response()->json(['success' => false, 'message' => 'Employee is already registered for this session.']);
        }

        DB::table('HR_0027')->insert([
            'TRS' => $trs,
            'EmpNo' => $empNo,
            'EmpName' => $empName,
            'Status' => 'Registered',
            'attended' => 0,
            'Verification_Status' => 'REGISTERED',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'message' => 'Subordinate registered successfully for training!']);
    }

    /**
     * Titik Akhir AJAX (HG15): Tugaskan TRS kepada rekod HR_0020 lama milik pekerja bawahan
     * yang belum mempunyai TRS, supaya rekod tersebut boleh dinilai (OJT/TEE) dan dipaparkan
     * dalam Supervisor Task Center.
     *
     * On-demand sahaja — hanya dicetuskan apabila penyelia menekan butang "Assign TRS".
     */
    public function assignLegacyTrs(Request $request)
    {
        $request->validate([
            'emp_no' => 'required|string',
        ]);

        $empNo = trim((string) $request->input('emp_no'));
        if ($empNo === '') {
            return response()->json(['success' => false, 'message' => 'Invalid employee number.'], 422);
        }

        try {
            $allocator = app(\App\Services\Training\LegacyTrsAllocator::class);
            $result = $allocator->backfillForEmployee($empNo, 20, 36);

            $assigned = (int) ($result['assigned'] ?? 0);

            if ($assigned > 0) {
                \Illuminate\Support\Facades\Log::info("[HG15 assignLegacyTrs] emp={$empNo} assigned={$assigned} by " . (Auth::user()->EmpNo ?? 'unknown'));
            }

            $message = $assigned > 0
                ? "Assigned {$assigned} legacy training record(s) with a new TRS. Refresh to view them."
                : 'No legacy records required a TRS assignment.';

            return response()->json([
                'success'  => true,
                'assigned' => $assigned,
                'records'  => $result['records'] ?? [],
                'message'  => $message,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("[HG15 assignLegacyTrs] error emp={$empNo}: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to assign legacy TRS: ' . $e->getMessage()], 500);
        }
    }

    // Titik Akhir AJAX: Masukkan/Kemas Kini Markah Kuiz
    public function updateQuizMarks(Request $request)
    {
        $request->validate([
            'emp_no' => 'required|string',
            'trs_code' => 'required|string',
            'quiz_score' => 'required|numeric|min:0|max:100',
            'quiz_remarks' => 'nullable|string',
        ]);

        $empNo = trim($request->emp_no);
        $trs = trim($request->trs_code);
        $score = (float)$request->quiz_score;
        $remarks = $request->quiz_remarks ?? 'Quiz marking saved by Trainer / Supervisor';

        DB::table('HR_0027')
            ->where('TRS', $trs)
            ->where('EmpNo', $empNo)
            ->update([
                'quiz_score' => $score . '%',
                'quiz_remarks' => $remarks,
                'updated_at' => now(),
            ]);

        // Selaraskan ke jadual SQL Server warisan jika tersedia
        try {
            DB::connection('sqlsrv')->table('HR_0027')
                ->where('TRS', $trs)
                ->where('EmpNo', $empNo)
                ->update([
                    'Quiz_Score' => $score . '%',
                    'Quiz_Remarks' => $remarks,
                ]);
        } catch (\Exception $ex) {}

        return response()->json(['success' => true, 'message' => 'Quiz marks saved successfully!']);
    }

    // Titik Akhir AJAX: Hantar Penilaian Di Tempat Kerja OJT
    public function submitOjtEval(Request $request)
    {
        $request->validate([
            'emp_no' => 'required|string',
            'trs_code' => 'required|string',
            'ojt_score' => 'required|numeric|min:0|max:100',
            'ojt_remarks' => 'nullable|string',
        ]);

        $empNo = trim($request->emp_no);
        $trs = trim($request->trs_code);
        $score = (float)$request->ojt_score;
        $isCompetent = $score >= 60;
        $status = $isCompetent ? 'COMPETENT' : 'NOT_YET_COMPETENT';
        $remarks = $request->ojt_remarks ?? 'OJT Practical Evaluation completed.';

        DB::table('HR_0027')
            ->where('TRS', $trs)
            ->where(function($q) use ($empNo) {
                $q->where('EmpNo', $empNo)->orWhereRaw("TRIM(EmpNo) = ?", [$empNo]);
            })
            ->update([
                'OJT_Score' => $score,
                'OJT_Status' => $status,
                'OJT_Remarks' => $remarks,
                'updated_at' => now(),
            ]);

        // Selaraskan ke jadual SQL Server warisan jika tersedia
        try {
            DB::connection('sqlsrv')->table('HR_0027')
                ->where('TRS', $trs)
                ->where(function($q) use ($empNo) {
                    $q->where('EmpNo', $empNo)->orWhereRaw("TRIM(EmpNo) = ?", [$empNo]);
                })
                ->update([
                    'Status' => $isCompetent ? 'C' : 'R',
                ]);
        } catch (\Exception $ex) {}

        // Kemas kini te_0001 (jadual penilaian) kepada 'Evaluated' supaya TnD boleh membuat Pengesahan Akhir
        try {
            $training = DB::table('HR_0026')->where('TRS', $trs)->first();
            if ($training) {
                DB::table('te_0001')
                    ->where(function($q) use ($empNo) {
                        $q->where('empno', $empNo)->orWhereRaw("TRIM(empno) = ?", [$empNo]);
                    })
                    ->where(function($q) use ($training, $trs) {
                        $q->where('topic', trim($training->TName))
                          ->orWhere('refnum', $trs);
                    })
                    ->update([
                        'status' => 'Evaluated',
                        'tresult' => $isCompetent ? 'COMPETENT' : 'NOT YET COMPETENT',
                        'totaleffective' => number_format($score / 10, 2),
                        'dtevaluate' => now()->format('Y-m-d')
                    ]);
            }
        } catch (\Exception $ex) {
            \Illuminate\Support\Facades\Log::warning("submitOjtEval te_0001 update warning: " . $ex->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => "OJT Practical evaluation saved successfully. Trainee status updated to {$status} ({$score}%).",
            'ojt_status' => $status,
            'ojt_score' => $score
        ]);
    }

    public function getOjtData(Request $request, AinEduObservationSyncService $observations)
    {
        $user = Auth::user();
        $actualLevel = (int)$user->level;
        $level = $actualLevel === 4 ? (int) $request->input('test_level', $actualLevel) : $actualLevel;

        $empNo = trim($user->EmpNo ?? '');
        if ($actualLevel === 4 && $request->has('supervisor_empno')) {
            $empNo = trim($request->input('supervisor_empno'));
        }

        $employeeDetails = null;
        try {
            $employeeDetails = DB::table('SY_0100')->where('EmpNo', $empNo)->orWhere('empno', $empNo)->first();
        } catch (\Exception $e) {}

        if (!$employeeDetails) {
            try {
                $employeeDetails = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $empNo)->orWhere('empno', $empNo)->first();
            } catch (\Exception $e) {}
        }

        $subordinates = $this->resolveSubordinates($empNo, $employeeDetails);
        $subordinateEmpNos = $subordinates->pluck('emp_no')->toArray();

        // Like the HG08 roster refresh, refresh the portal feed before reading the local scores.
        if (Cache::add('ainedu:observation-web-poll', true, 2)) {
            try {
                $imported = $observations->sync();
                if ($imported > 0) {
                    Log::info('HG15 imported AINEdu practical evaluations.', ['count' => $imported]);
                }
            } catch (\Exception $exception) {
                Log::warning('HG15 could not refresh AINEdu practical evaluations.', ['error' => $exception->getMessage()]);
            }
        }

        // Rekonsiliasi hampir masa-nyata: bawa skor kuiz QR yang telah dimuktamadkan ke HR_0027
        // supaya keputusan kuiz melalui HG08 muncul di sini dalam kitaran tinjauan (polling) seterusnya.
        $this->reconcileFinalizedQuizScores($empNo, $employeeDetails);

        // Dapatkan Rekod Latihan Pekerja Bawahan (Pertanyaan Berindeks Pantas)
        $subordinateTrainings = collect();
        try {
            $query = DB::table('HR_0027 as p')
                ->join('HR_0026 as t', 't.TRS', '=', 'p.TRS')
                ->leftJoin('SY_0100 as s', 'p.EmpNo', '=', 's.EmpNo');

            if (!empty($subordinateEmpNos)) {
                $query->whereIn('p.EmpNo', $subordinateEmpNos);
            } else {
                $query->where('s.supercode', $empNo);
            }

            $query->whereDate('t.TSDate', '>=', '2026-01-01');

            $subordinateTrainings = $query->select(
                    'p.TRS as refnum',
                    'p.EmpNo as emp_no',
                    DB::raw('COALESCE(s.EmpName, p.EmpNo) as emp_name'),
                    't.TName as topic',
                    't.TSDate as entryin',
                    't.TrainerType as TrainerType',
                    't.training_type as training_type',
                    't.OJTNo as ojt_no',
                    't.methodology as methodology',
                    'p.quiz_score as quiz_score',
                    'p.quiz_remarks as quiz_remarks',
                    'p.verification_status as verification_status',
                    'p.OJT_Status as ojt_status',
                    'p.OJT_Score as ojt_score'
                )
                ->orderBy('t.TSDate', 'desc')
                ->limit(100)
                ->get();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("getOjtData error: " . $e->getMessage());
        }

        $ojtEvaluationsList = $this->filterOjtEvaluations($subordinateTrainings);

        return response()->json(['success' => true, 'data' => $ojtEvaluationsList]);
    }

    /**
     * Rekonsiliasi skor kuiz QR (yang telah dimuktamadkan) ke HR_0027 untuk penyelia semasa.
     *
     * Tujuan: memastikan jawapan kuiz yang dihantar melalui QR HG08 (portal awam) muncul di HG15
     * dalam masa hampir nyata, walaupun langkah finalize tidak dijalankan atau baris HR_0027 tiada
     * atau berkunci dengan format TRS/EmpNo berbeza. Dipanggil pada setiap tinjauan 5-saat.
     */
    private function reconcileFinalizedQuizScores(string $empNo, $employeeDetails): void
    {
        try {
            $subordinates = $this->resolveSubordinates($empNo, $employeeDetails);
            $subordinateEmpNos = $subordinates->pluck('emp_no')->all();
            if (empty($subordinateEmpNos)) {
                return;
            }

            // Hadkan kepada percubaan yang dimuktamadkan dalam tempoh 7 hari lepas untuk elak kerja berlebihan.
            $recentFinalized = DB::table('quiz_attempts')
                ->where('is_finalized', true)
                ->where('submitted_at', '>=', now()->subDays(7))
                ->whereIn('emp_no', $subordinateEmpNos)
                ->orderByDesc('percentage')
                ->get();

            if ($recentFinalized->isEmpty()) {
                return;
            }

            // Kumpulkan percubaan terbaik setiap (trs, emp_no).
            $bestByKey = [];
            foreach ($recentFinalized as $attempt) {
                $key = trim((string) $attempt->trs) . '|' . trim((string) $attempt->emp_no);
                if (!isset($bestByKey[$key]) || $attempt->percentage > $bestByKey[$key]->percentage) {
                    $bestByKey[$key] = $attempt;
                }
            }

            foreach ($bestByKey as $attempt) {
                $trs = trim((string) $attempt->trs);
                $trainee = trim((string) $attempt->emp_no);
                if ($trs === '' || $trainee === '') {
                    continue;
                }

                // Semak sama ada HR_0027 sudah mengandungi skor yang setara; jika ya, langkau.
                $current = DB::table('HR_0027')
                    ->where(function ($q) use ($trs) {
                        $q->where(DB::raw('TRIM(TRS)'), $trs)->orWhere('TRS', $trs);
                    })
                    ->where(function ($q) use ($trainee) {
                        $q->where(DB::raw('TRIM(EmpNo)'), $trainee)->orWhere('EmpNo', $trainee);
                    })
                    ->select('quiz_score')
                    ->first();

                $hasScore = $current && $current->quiz_score !== null && trim((string) $current->quiz_score) !== '';
                if ($hasScore) {
                    // Jika skor sedia ada sudah mencerminkan catatan percubaan dalam talian, langkau.
                    if (str_contains((string) $current->quiz_score, (string) round($attempt->percentage, 1))) {
                        continue;
                    }
                }

                \App\Http\Controllers\PublicQuizWebController::syncQuizScoreToHr0027($trs, $trainee, $attempt);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug("reconcileFinalizedQuizScores skip: " . $e->getMessage());
        }
    }

    /**
     * Selesaikan senarai pekerja bawahan bagi penyelia mengikut supercode atau jabatan + seksyen.
     */
    private function resolveSubordinates(string $empNo, $employeeDetails)
    {
        $dept = trim((string)($employeeDetails->Dept ?? $employeeDetails->dept ?? $employeeDetails->deptcode ?? ''));
        $sec  = trim((string)($employeeDetails->seccode ?? $employeeDetails->Sec ?? $employeeDetails->sec ?? ''));

        $subordinates = collect();
        try {
            $rawSubs = DB::table('SY_0100')
                ->where(function($q) use ($empNo, $dept, $sec) {
                    $q->where('supercode', $empNo)
                      ->orWhere('supercode', 'LIKE', "%{$empNo}%");

                    if (!empty($dept) && $dept !== '-') {
                        $q->orWhere(function($subQ) use ($dept, $sec) {
                            $subQ->where(DB::raw('UPPER(TRIM(Dept))'), strtoupper($dept));
                            if (!empty($sec) && $sec !== '-') {
                                $subQ->where(DB::raw('UPPER(TRIM(seccode))'), strtoupper($sec));
                            }
                        });
                    }
                })
                ->where('EmpNo', '!=', $empNo)
                ->get();

            $subordinates = $rawSubs->filter(function($item) {
                $name = strtoupper(trim($item->EmpName ?? $item->empname ?? $item->fullname ?? ''));
                $resign = strtoupper(trim($item->ResignStatus ?? 'NO'));
                return !str_contains($name, 'FARAHA') && $resign !== 'YES';
            })->map(function($item) {
                return (object)[
                    'emp_no' => trim($item->EmpNo ?? $item->empno ?? ''),
                    'name' => mb_strtoupper(trim($item->EmpName ?? $item->empname ?? $item->fullname ?? '')),
                    'position' => mb_strtoupper(trim($item->Post ?? $item->post ?? $item->position ?? '-')),
                    'department' => mb_strtoupper(trim($item->Dept ?? $item->dept ?? $item->deptcode ?? '-')),
                    'division' => mb_strtoupper(trim($item->Div ?? $item->div ?? $item->divcode ?? '-')),
                ];
            })->values();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("resolveSubordinates error: " . $e->getMessage());
        }

        return $subordinates;
    }

    /**
     * Tapis rekod latihan untuk hanya memaparkan sesi yang memerlukan penilaian OJT aktif.
     */
    private function filterOjtEvaluations($subordinateTrainings)
    {
        return $subordinateTrainings->filter(function($item) {
            $rawTrainerType = strtoupper(trim((string)($item->TrainerType ?? '')));
            $isExternal = in_array($rawTrainerType, ['EXI', 'EXTERNAL', 'INHOUSE_EXT', 'EX', 'EXT']);
            if ($isExternal) {
                return false;
            }

            $rawOjt = strtoupper(trim((string)($item->ojt_no ?? '')));
            $isPlaceholderOjt = empty($rawOjt) || in_array($rawOjt, ['-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']);

            $meth = strtoupper(trim((string)($item->methodology ?? '')));
            $ref = strtoupper(trim((string)($item->refnum ?? '')));

            if ($meth === 'NOT REQUIRED' || $meth === 'NONE' || $meth === 'N/A') {
                return false;
            }

            $hasValidOjtCode = !$isPlaceholderOjt && (str_starts_with($rawOjt, 'OJT-') || preg_match('/^TR\d+/i', $rawOjt));
            $isOjtRef = str_starts_with($ref, 'OJT');

            $hasOjtMethodology = str_contains($meth, 'OJT')
                || str_contains($meth, 'ON JOB')
                || str_contains($meth, 'ON-JOB')
                || str_contains($meth, 'OBSERVATION');

            $trType = strtoupper(trim((string)($item->training_type ?? '')));
            $isOjtType = ($trType === 'OJT' || $trType === 'BRIEFING');

            return $isOjtType || $hasValidOjtCode || $isOjtRef || $hasOjtMethodology;
        })->values();
    }
}
