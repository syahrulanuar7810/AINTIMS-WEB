<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\TrainingRecord;
use App\Models\Evaluation;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

use Illuminate\Support\Facades\DB;

class UserDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $empNo = trim($user->EmpNo);
        $actualLevel = (int) $user->level;
        $level = $actualLevel === 4
            ? (int) $request->input('test_level', session('test_level', $actualLevel))
            : $actualLevel;
        
        // Dapatkan maklumat profil terperinci pengguna semasa daripada SY_0100 / LegacyEmployee
        $employeeDetails = DB::table('SY_0100')->where('EmpNo', $empNo)->first();
        if (!$employeeDetails) {
            try {
                $employeeDetails = DB::connection('sqlsrv')->table('SY_0100')->where('empno', $empNo)->first();
            } catch (\Exception $e) {}
        }
        
        $userProfile = (object)[
            'emp_no' => $empNo,
            'name' => mb_strtoupper(trim($employeeDetails->EmpName ?? $employeeDetails->empname ?? $user->EmpName)),
            'grade' => mb_strtoupper(trim($employeeDetails->Grade ?? $employeeDetails->grade ?? ($user->employee->Grade ?? 'GRADE4'))),
            'position' => mb_strtoupper(trim($employeeDetails->Post ?? $employeeDetails->post ?? ($user->employee->post ?? 'OFFICER'))),
            'division' => mb_strtoupper(trim($employeeDetails->Div ?? $employeeDetails->div ?? ($user->employee->divcode ?? 'MAIN'))),
            'department' => mb_strtoupper(trim($employeeDetails->Dept ?? $employeeDetails->dept ?? ($user->employee->deptcode ?? 'GENERAL'))),
            'section' => mb_strtoupper(trim($employeeDetails->Sec ?? $employeeDetails->sec ?? ($user->employee->seccode ?? 'MAIN'))),
            'join_date' => isset($employeeDetails->JoinDate) && $employeeDetails->JoinDate ? Carbon::parse($employeeDetails->JoinDate)->format('d M Y') : (isset($employeeDetails->djoin) && $employeeDetails->djoin ? Carbon::parse($employeeDetails->djoin)->format('d M Y') : '01 Jan 2020'),
            'access_level' => str_pad($level, 2, '0', STR_PAD_LEFT),
            'email' => mb_strtolower(trim($employeeDetails->Email ?? $employeeDetails->email ?? ($user->employee->email ?? 'user@ainmedicare.com.my'))),
        ];

        // Dapatkan sejarah latihan peribadi terperinci daripada HR_0027, HR_0026, dan te_0001
        $personalTrainings = DB::table('HR_0027 as p')
            ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
            ->leftJoin('te_0001 as e', function($join) use ($empNo) {
                $join->on('t.TName', '=', 'e.topic')
                     ->on('t.TSDate', '=', 'e.entryin')
                     ->where('e.empno', '=', $empNo);
            })
            ->where('p.EmpNo', $empNo)
            ->whereDate('t.TSDate', '>=', '2022-01-01')
            ->select(
                't.TRS as refnum',
                't.TName as topic',
                't.TSDate as entryin',
                't.TEDate as entryout',
                't.TSTime',
                't.TETime',
                't.Venue',
                't.Trainer',
                't.TrainerType',
                'p.Status as participant_status',
                'p.is_verified',
                'p.verification_status',
                'p.quiz_score',
                'p.trainer_rating',
                'p.training_rating',
                'p.verification_remarks',
                'e.status as eval_status',
                'e.totaleffective',
                'e.teid',
                'e.duedate',
                'e.dtissued'
            )
            ->orderBy('t.TSDate', 'DESC')
            ->get();

        // Gabungkan juga rekod warisan HR_0020 yang berasingan jika tiada dalam HR_0026
        $existingTopics = $personalTrainings->pluck('topic')->toArray();
        $legacyRecords = DB::table('HR_0020')
            ->where(function($q) use ($empNo) {
                $q->where('EmpNo', $empNo)
                  ->orWhereRaw("TRIM(EmpNo) = ?", [$empNo]);
            })
            ->whereDate('TDate', '>=', '2022-01-01')
            ->whereNotIn('Title', $existingTopics)
            ->select(
                'Title as topic',
                'TDate as entryin',
                'TopicNo as topic_no',
                'Category as category',
                'Venue as venue',
                'Trainer as trainer'
            )
            ->get();

        foreach ($legacyRecords as $leg) {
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
                'topic' => $leg->topic,
                'entryin' => $leg->entryin,
                'entryout' => $leg->entryin,
                'TSTime' => '09:00 AM',
                'TETime' => '05:00 PM',
                'Venue' => $leg->venue ?: ($isOnline ? 'AINEDU ONLINE PORTAL' : 'Ain Medicare Training Room'),
                'Trainer' => $leg->trainer ?: ($isOnline ? 'AINEDU E-LEARNING' : 'Internal Staff Trainer'),
                'TrainerType' => $isOnline ? 'Online / E-Learning' : ($leg->category ?: 'Internal'),
                'participant_status' => 'Attended',
                'is_verified' => 1,
                'verification_status' => 'VERIFIED',
                'quiz_score' => null,
                'trainer_rating' => null,
                'training_rating' => null,
                'verification_remarks' => $isOnline ? 'Online E-Learning (AINEDU)' : 'Legacy HR Record Verified',
                'eval_status' => 'Completed',
                'totaleffective' => null,
                'teid' => null,
                'duedate' => null,
                'dtissued' => null
            ]);
        }

        // Kira Petunjuk Prestasi Utama (KPI) Peribadi
        $totalAttended = $personalTrainings->count();
        $totalVerified = $personalTrainings->filter(function($item) {
            return (bool)$item->is_verified || strtoupper((string)$item->verification_status) === 'VERIFIED';
        })->count();

        $quizScores = $personalTrainings->pluck('quiz_score')->filter(fn($val) => is_numeric($val) && $val > 0);
        $avgQuizScore = $quizScores->count() > 0 ? round($quizScores->avg(), 1) : null;

        $evalScores = $personalTrainings->pluck('totaleffective')->filter(fn($val) => is_numeric($val) && $val > 0);
        $avgEvalScore = $evalScores->count() > 0 ? round($evalScores->avg(), 1) : null;

        // Tugasan belum selesai & maklumat penyelia bagi Tahap >= 3
        $pendingTasks = collect();
        $subordinateEvaluations = collect();
        $subordinates = collect();

        if (in_array($level, [3, 4], true)) {
            $pendingTasks = Evaluation::where(function($q) use ($empNo) {
                    $q->where('eemp', $empNo)->orWhereRaw("TRIM(eemp) = ?", [$empNo]);
                })
                ->where(function($q) {
                    $q->where('refnum', 'NOT LIKE', 'OJT%')
                      ->orWhereNull('refnum');
                })
                ->whereIn('status', ['To Evaluate', 'TO EVALUATE'])
                ->orderBy('duedate', 'ASC')
                ->get();

            $subordinateEvaluations = Evaluation::where(function($q) use ($empNo) {
                    $q->where('eemp', $empNo)->orWhereRaw("TRIM(eemp) = ?", [$empNo]);
                })
                ->where(function($q) {
                    $q->where('refnum', 'NOT LIKE', 'OJT%')
                      ->orWhereNull('refnum');
                })
                ->whereIn('status', ['To Evaluate', 'TO EVALUATE', 'Overdue', 'OVERDUE'])
                ->orderBy('dtissued', 'ASC')
                ->get();

            $legacySubordinates = collect();
            try {
                $rawSub = DB::table('SY_0100')
                    ->where(function($q) use ($empNo) {
                        $q->where('supercode', $empNo)->orWhereRaw("TRIM(supercode) = ?", [$empNo]);
                    })
                    ->get();

                $legacySubordinates = $rawSub->map(function($sub) {
                    return (object)[
                        'EmpNo' => trim($sub->EmpNo ?? $sub->empno ?? ''),
                        'EmpName' => trim($sub->EmpName ?? $sub->empname ?? $sub->fullname ?? ''),
                        'Dept' => trim($sub->Dept ?? $sub->dept ?? $sub->deptcode ?? ''),
                        'Post' => trim($sub->Post ?? $sub->post ?? $sub->postcode ?? ''),
                    ];
                });
            } catch (\Exception $exSub) {}

            $evalAssignees = Evaluation::where(function($q) use ($empNo) {
                    $q->where('eemp', $empNo)->orWhereRaw("TRIM(eemp) = ?", [$empNo]);
                })
                ->select('empno as EmpNo', 'fullname as EmpName', 'dept as Dept')
                ->distinct()
                ->get();

            $subordinates = $legacySubordinates->concat($evalAssignees)
                ->unique('EmpNo')
                ->sortBy(fn($item) => $item->EmpName ?? $item->empname ?? '')
                ->values();
        }

        // Statistik global untuk kad navigasi / suis togol
        $currentYear = date('Y');
        $toNotifyTopics = Evaluation::where('status', 'To Notify')->pluck('topic')->unique();
        $trainingsToNotifyCount = \App\Models\LocalTraining::whereYear('TSDate', $currentYear)->where('TEE_Status', 'Yes')->whereIn('TName', $toNotifyTopics)->count();
        $trainingsDoneCount = \App\Models\LocalTraining::whereYear('TSDate', $currentYear)->where('TEE_Status', 'Yes')->whereIn('Status', ['CLOSED', 'No', 'CONCLUDED'])->count();
        $trainingsUpcomingCount = \App\Models\LocalTraining::whereYear('TSDate', $currentYear)->where('TEE_Status', 'Yes')->whereIn('Status', ['OPEN', 'Yes', 'ACTIVE', 'CONFIRMED', 'IN_PROGRESS', 'IN-PROGRESS', 'In-Progress'])->count();
        $totalTrainingsYear = \App\Models\LocalTraining::whereYear('TSDate', $currentYear)->where('TEE_Status', 'Yes')->count();

        // 2. Statistik Penilaian Pantas daripada TE_0001 (MySQL) melalui agregat SQL terus
        $totalEvaluations = DB::table('te_0001')->count();
        $readyToFinalizeCount = DB::table('te_0001')->whereRaw("UPPER(TRIM(status)) = 'EVALUATED'")->count();
        $verifiedCount = DB::table('te_0001')->whereRaw("UPPER(TRIM(status)) = 'VERIFIED BY TND'")->count();
        $completedTotalCount = $readyToFinalizeCount + $verifiedCount;
        $pendingEvaluations = max(0, $totalEvaluations - $completedTotalCount);
        $overdueCount = DB::table('te_0001')->whereRaw("UPPER(TRIM(status)) = 'OVERDUE'")->count();

        $stats = [
            'trainings_to_notify' => $trainingsToNotifyCount,
            'trainings_done' => $trainingsDoneCount,
            'trainings_upcoming' => $trainingsUpcomingCount,
            'total_trainings_year' => $totalTrainingsYear,
            'pending_evaluations' => $pendingEvaluations,
            'ready_to_finalize' => $readyToFinalizeCount,
            'verified_count' => $verifiedCount,
            'completed_evaluations' => $completedTotalCount,
            'total_evaluations' => $totalEvaluations,
            'overdue_count' => $overdueCount
        ];

        return view('user.dashboard', compact(
            'userProfile',
            'personalTrainings',
            'totalAttended',
            'totalVerified',
            'avgQuizScore',
            'avgEvalScore',
            'pendingTasks',
            'subordinateEvaluations',
            'subordinates',
            'level',
            'stats'
        ));
    }

    public function flowMenu()
    {
        $currentYear = date('Y');
        
        $toNotifyTopics = Evaluation::where('status', 'To Notify')
            ->pluck('topic')
            ->unique();

        $trainingsToNotifyCount = \App\Models\LocalTraining::whereYear('TSDate', $currentYear)
            ->where('TEE_Status', 'Yes')
            ->whereIn('TName', $toNotifyTopics)
            ->count();

        $trainingsDoneCount = \App\Models\LocalTraining::whereYear('TSDate', $currentYear)
            ->where('TEE_Status', 'Yes')
            ->whereIn('Status', ['CLOSED', 'No', 'CONCLUDED'])
            ->count();

        $trainingsUpcomingCount = \App\Models\LocalTraining::whereYear('TSDate', $currentYear)
            ->where('TEE_Status', 'Yes')
            ->whereIn('Status', ['OPEN', 'Yes', 'ACTIVE', 'CONFIRMED', 'IN_PROGRESS', 'IN-PROGRESS', 'In-Progress'])
            ->count();

        $totalTrainingsYear = \App\Models\LocalTraining::whereYear('TSDate', $currentYear)
            ->where('TEE_Status', 'Yes')
            ->count();

        $totalEvaluations = DB::table('te_0001')->count();
        $readyToFinalizeCount = DB::table('te_0001')->whereRaw("UPPER(TRIM(status)) = 'EVALUATED'")->count();
        $verifiedCount = DB::table('te_0001')->whereRaw("UPPER(TRIM(status)) = 'VERIFIED BY TND'")->count();
        $completedTotalCount = $readyToFinalizeCount + $verifiedCount;
        $pendingEvaluations = max(0, $totalEvaluations - $completedTotalCount);
        $overdueCount = DB::table('te_0001')->whereRaw("UPPER(TRIM(status)) = 'OVERDUE'")->count();

        $attendRecordsCount = 0;
        try {
            $attendRecordsCount = DB::connection('sqlsrv')->table('HR_0020')
                ->whereRaw("UPPER(RTRIM(Status)) = 'ATTEND'")
                ->whereYear('TDate', $currentYear)
                ->count();
        } catch (\Exception $e) {
            try {
                $attendRecordsCount = DB::table('HR_0020')
                    ->whereRaw("UPPER(TRIM(Status)) = 'ATTEND'")
                    ->whereYear('TDate', $currentYear)
                    ->count();
            } catch (\Exception $e2) {}
        }

        $stats = [
            'trainings_to_notify' => $trainingsToNotifyCount,
            'trainings_done' => $trainingsDoneCount,
            'trainings_upcoming' => $trainingsUpcomingCount,
            'total_trainings_year' => $totalTrainingsYear,
            'pending_evaluations' => $pendingEvaluations,
            'ready_to_finalize' => $readyToFinalizeCount,
            'verified_count' => $verifiedCount,
            'completed_evaluations' => $completedTotalCount,
            'total_evaluations' => $evaluations->count(),
            'overdue_count' => $overdueCount,
            'attend_records_count' => $attendRecordsCount
        ];

        return view('admin.flow_menu', compact('stats'));
    }
}

