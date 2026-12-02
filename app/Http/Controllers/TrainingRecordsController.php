<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LocalTraining;
use App\Models\LocalParticipant;
use App\Models\Evaluation;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class TrainingRecordsController extends Controller
{
    /**
     * Paparkan halaman utama Rekod Latihan.
     */
    public function index()
    {
        $user = auth()->user();
        $level = (int)substr($user->level, 0, 2);
        
        if ($level < 4) {
            abort(403, 'Unauthorized access to Training Repository.');
        }

        return view('admin.training_records.index');
    }

    /**
     * Dapatkan topik latihan unik daripada te_0001, HR_0026, dan HR_0020.
     */
    public function getTrainings(Request $request)
    {
        $year = (int) ($request->year ?: date('Y'));
        if ($year < 2022) {
            $year = 2022;
        }
        $teeFilter = $request->query('tee_filter', 'all');
        $searchTerm = trim((string)$request->search);
        
        \Log::info("TrainingRecordsController: Fetching training topics for $year with filter $teeFilter, search: '$searchTerm'");

        try {
            $mergedTrainings = collect();

            // 1. Sesi TEE Berautoriti te_0001 (MySQL)
            if ($teeFilter !== 'without_tee') {
                $qTe = DB::table('te_0001')
                    ->select('topic as Title', 'entryin as TSDate', DB::raw('COUNT(*) as total_attended'), DB::raw('MIN(refnum) as min_ref'), DB::raw('MAX(refnum) as max_ref'), DB::raw('MAX(trainer_name) as Trainer'))
                    ->whereYear('entryin', $year);

                if (!empty($searchTerm)) {
                    $qTe->where('topic', 'like', "%{$searchTerm}%");
                }
                
                $teRows = $qTe->groupBy('topic', 'entryin')->orderBy('entryin', 'desc')->get();

                foreach ($teRows as $t) {
                    $formattedDate = $t->TSDate ? \Carbon\Carbon::parse($t->TSDate)->format('Y-m-d') : 'N/A';
                    $key = mb_strtoupper(trim($t->Title)) . '|' . $formattedDate;
                    $refDisplay = trim($t->min_ref) === trim($t->max_ref) ? trim($t->min_ref) : (trim($t->min_ref) . ' - ' . trim($t->max_ref));
                    $mergedTrainings->put($key, (object)[
                        'TRS' => base64_encode(trim($t->Title) . '|' . $formattedDate),
                        'TRS_Raw' => $refDisplay,
                        'Title' => mb_strtoupper(trim($t->Title)),
                        'TName' => mb_strtoupper(trim($t->Title)),
                        'TSDate' => $formattedDate,
                        'total_attended' => $t->total_attended,
                        'has_tee' => true,
                        'source' => 'te_0001'
                    ]);
                }
            }

            // 2. Sesi tempatan HR_0026 (MySQL)
            $q26 = DB::table('HR_0026')
                ->select('TRS', 'TName as Title', 'TSDate', 'Actual as total_attended', 'TEE_Status', 'Trainer', 'Venue')
                ->whereYear('TSDate', $year);

            if (!empty($searchTerm)) {
                $q26->where('TName', 'like', "%{$searchTerm}%");
            }

            if ($teeFilter === 'with_tee') {
                $q26->where('TEE_Status', 'Yes');
            } elseif ($teeFilter === 'without_tee') {
                $q26->where('TEE_Status', 'No');
            }

            $trainings26 = $q26->orderBy('TSDate', 'desc')->get();
            foreach ($trainings26 as $t) {
                $formattedDate = $t->TSDate ? \Carbon\Carbon::parse($t->TSDate)->format('Y-m-d') : 'N/A';
                $key = mb_strtoupper(trim($t->Title)) . '|' . $formattedDate;
                if (!$mergedTrainings->has($key)) {
                    $mergedTrainings->put($key, (object)[
                        'TRS' => base64_encode(trim($t->TRS)),
                        'TRS_Raw' => trim($t->TRS),
                        'Title' => mb_strtoupper(trim($t->Title)),
                        'TName' => mb_strtoupper(trim($t->Title)),
                        'TSDate' => $formattedDate,
                        'total_attended' => $t->total_attended ?: 0,
                        'has_tee' => ($t->TEE_Status === 'Yes'),
                        'source' => 'HR_0026'
                    ]);
                }
            }

            // 3. Rekod Sejarah HR_0020 (SQLSRV / MySQL dengan lajur selamat)
            if ($teeFilter !== 'with_tee') {
                try {
                    $q20 = DB::table('HR_0020')
                        ->select('Title', 'TDate as TSDate', DB::raw('COUNT(EmpNo) as total_attended'), DB::raw('MAX(Venue) as Venue'), DB::raw('MAX(Trainer) as Trainer'))
                        ->whereYear('TDate', $year);

                    if (!empty($searchTerm)) {
                        $q20->where('Title', 'like', "%{$searchTerm}%");
                    }

                    $rows20 = $q20->groupBy('Title', 'TDate')->get();
                    foreach ($rows20 as $lt) {
                        $formattedDate = $lt->TSDate ? \Carbon\Carbon::parse($lt->TSDate)->format('Y-m-d') : 'N/A';
                        $key = mb_strtoupper(trim($lt->Title)) . '|' . $formattedDate;
                        if (!$mergedTrainings->has($key)) {
                            $mergedTrainings->put($key, (object)[
                                'TRS' => base64_encode(trim($lt->Title) . '|' . $formattedDate),
                                'TRS_Raw' => 'Legacy',
                                'Title' => mb_strtoupper(trim($lt->Title)),
                                'TName' => mb_strtoupper(trim($lt->Title)),
                                'TSDate' => $formattedDate,
                                'total_attended' => $lt->total_attended,
                                'has_tee' => false,
                                'source' => 'HR_0020'
                            ]);
                        }
                    }
                } catch (\Exception $ex) {
                    \Log::warning("HR_0020 query skipped in getTrainings: " . $ex->getMessage());
                }
            }

            // Kembalikan semua rekod untuk Free Scroll pantas tanpa pagination
            $sortedCollection = $mergedTrainings->sortByDesc('TSDate')->values();
            $totalCount = $sortedCollection->count();

            $paginatedResults = new \Illuminate\Pagination\LengthAwarePaginator(
                $sortedCollection->all(),
                $totalCount,
                $totalCount > 0 ? $totalCount : 1,
                1,
                ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]
            );

            return response()->json($paginatedResults);

        } catch (\Exception $e) {
            \Log::error("TrainingRecordsController getTrainings Error: " . $e->getMessage());
            return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Dapatkan semua peserta daripada te_0001, HR_0027, atau HR_0020 mengikut kekunci TRS / Topik.
     */
    public function getParticipants($trs)
    {
        $trsCode = base64_decode($trs);
        $participants = collect();

        try {
            if (strpos($trsCode, '|') !== false) {
                // Kekunci Tajuk|Tarikh (Title|TDate)
                list($title, $tdate) = explode('|', $trsCode);
                $title = trim($title);
                $tdate = \Carbon\Carbon::parse($tdate)->format('Y-m-d');

                // 1. Terus daripada te_0001 (Keutamaan untuk rekod TEE)
                $teRows = DB::table('te_0001')
                    ->where(DB::raw('trim(topic)'), $title)
                    ->where('entryin', $tdate)
                    ->orderBy('fullname', 'asc')
                    ->get();

                if ($teRows->count() > 0) {
                    foreach ($teRows as $r) {
                        $empNo = trim($r->empno);
                        $participants->push((object)[
                            'EmpNo' => $empNo,
                            'TDate' => $r->entryin,
                            'formatted_date' => $r->entryin,
                            'TName' => mb_strtoupper(trim($r->topic)),
                            'name' => mb_strtoupper(trim($r->fullname)),
                            'dept' => mb_strtoupper(trim($r->dept ?: 'N/A')),
                            'participant_status' => 'ATTENDED',
                            'evaluation_id' => $r->teid,
                            'evaluation_status' => mb_strtoupper(trim($r->status)),
                            'refnum' => $r->refnum,
                            'totaleffective' => $r->totaleffective
                        ]);
                    }
                } else {
                    // 2. Pertanyaan HR_0020 (SQLSRV dengan sandaran MySQL)
                    try {
                        $h20Rows = DB::connection('sqlsrv')->table('HR_0020 as p')
                            ->leftJoin('SY_0100 as e', DB::raw('trim(p.EmpNo)'), '=', 'e.EmpNo')
                            ->select('p.EmpNo', 'p.TDate', 'p.Title as TName', 'e.EmpName as name', 'e.Dept as dept', 'p.Status as participant_status')
                            ->where('p.Title', $title)
                            ->where('p.TDate', $tdate)
                            ->orderBy('e.EmpName', 'asc')
                            ->get();
                    } catch (\Exception $ex) {
                        $h20Rows = DB::table('HR_0020 as p')
                            ->leftJoin('SY_0100 as e', DB::raw('trim(p.EmpNo)'), '=', 'e.EmpNo')
                            ->select('p.EmpNo', 'p.TDate', 'p.Title as TName', 'e.EmpName as name', 'e.Dept as dept', 'p.Status as participant_status')
                            ->where('p.Title', $title)
                            ->where('p.TDate', $tdate)
                            ->orderBy('e.EmpName', 'asc')
                            ->get();
                    }

                    foreach ($h20Rows as $p) {
                        $empNo = trim($p->EmpNo);
                        $formattedDate = $p->TDate ? \Carbon\Carbon::parse($p->TDate)->format('Y-m-d') : 'N/A';
                        
                        // Padankan dengan te_0001
                        $eval = DB::table('te_0001')
                            ->where(DB::raw('trim(topic)'), trim($p->TName))
                            ->where('empno', $empNo)
                            ->where('entryin', $formattedDate)
                            ->first();

                        $participants->push((object)[
                            'EmpNo' => $empNo,
                            'TDate' => $p->TDate,
                            'formatted_date' => $formattedDate,
                            'TName' => mb_strtoupper(trim($p->TName)),
                            'name' => mb_strtoupper(trim($p->name ?? 'UNKNOWN')),
                            'dept' => mb_strtoupper(trim($p->dept ?? 'N/A')),
                            'participant_status' => mb_strtoupper(trim($p->participant_status ?? 'YES')),
                            'evaluation_id' => $eval ? $eval->teid : null,
                            'evaluation_status' => mb_strtoupper(trim($eval ? $eval->status : 'N/A')),
                            'refnum' => $eval ? $eval->refnum : null,
                            'totaleffective' => $eval ? $eval->totaleffective : null
                        ]);
                    }
                }
            } else {
                // Aliran standard untuk sesi HR_0026/HR_0027 tempatan (kod TRS)
                $session = DB::table('HR_0026')->where('TRS', $trsCode)->first();
                $rows27 = DB::table('HR_0027 as p')
                    ->leftJoin('employees as e', DB::raw('trim(p.EmpNo)'), '=', 'e.emp_no')
                    ->select('p.EmpNo', 'p.Status as participant_status', 'e.name as name', 'e.department_code as dept')
                    ->where('p.TRS', $trsCode)
                    ->get();

                foreach ($rows27 as $p) {
                    $empNo = trim($p->EmpNo);
                    $tDate = $session ? $session->TSDate : null;
                    $formattedDate = $tDate ? \Carbon\Carbon::parse($tDate)->format('Y-m-d') : 'N/A';
                    $tTitle = $session ? $session->TName : '';

                    // Jika nama tiada, semak SY_0100
                    $pName = trim($p->name ?? '');
                    if (empty($pName)) {
                        $sy = DB::table('SY_0100')->where('EmpNo', $empNo)->orWhere('empno', $empNo)->first();
                        if ($sy) $pName = trim($sy->EmpName ?? $sy->empname ?? '');
                    }

                    // Padankan dengan te_0001
                    $eval = DB::table('te_0001')
                        ->where(function($q) use ($trsCode, $tTitle, $empNo) {
                            $q->where('refnum', $trsCode)
                              ->orWhere(function($sub) use ($tTitle, $empNo) {
                                  $sub->where(DB::raw('trim(topic)'), trim($tTitle))
                                      ->where('empno', $empNo);
                              });
                        })
                        ->first();

                    $participants->push((object)[
                        'EmpNo' => $empNo,
                        'TDate' => $tDate,
                        'formatted_date' => $formattedDate,
                        'TName' => mb_strtoupper(trim($tTitle)),
                        'name' => mb_strtoupper(trim($pName ?: 'UNKNOWN')),
                        'dept' => mb_strtoupper(trim($p->dept ?: 'N/A')),
                        'participant_status' => mb_strtoupper(trim($p->participant_status ?? 'YES')),
                        'evaluation_id' => $eval ? $eval->teid : null,
                        'evaluation_status' => mb_strtoupper(trim($eval ? $eval->status : 'N/A')),
                        'refnum' => $eval ? $eval->refnum : null,
                        'totaleffective' => $eval ? $eval->totaleffective : null
                    ]);
                }
            }

            // Kembalikan semua peserta untuk Free Scroll pantas tanpa pagination
            $sortedParticipants = $participants->values();
            $totalCount = $sortedParticipants->count();

            $paginatedResults = new \Illuminate\Pagination\LengthAwarePaginator(
                $sortedParticipants->all(),
                $totalCount,
                $totalCount > 0 ? $totalCount : 1,
                1,
                ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]
            );

            return response()->json($paginatedResults);

        } catch (\Exception $e) {
            \Log::error("TrainingRecordsController getParticipants Error: " . $e->getMessage());
            return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Dapatkan maklumat terperinci daripada cermin SY_0100 tempatan untuk auto-isi.
     */
    public function getDetailedEmployeeInfo($empno)
    {
        $empno = trim($empno);
        $raw = null;

        // Keutamaan 1: Pertanyaan SY_0100 SQL Server (Induk DevDB / AINData / PQData dengan 6,051 rekod pekerja)
        try {
            $raw = DB::connection('sqlsrv')->table('SY_0100')
                ->where('empno', $empno)
                ->orWhere('EmpNo', $empno)
                ->first();
        } catch (\Exception $ex) {}

        if (!$raw) {
            try {
                $raw = DB::connection('sqlsrv_pq')->table('SY_0100')
                    ->where('empno', $empno)
                    ->orWhere('EmpNo', $empno)
                    ->first();
            } catch (\Exception $ex) {}
        }

        // Keutamaan 2: Jadual SY_0100 Tempatan
        if (!$raw) {
            try {
                $raw = DB::table('SY_0100')
                    ->where('EmpNo', $empno)
                    ->orWhere('empno', $empno)
                    ->first();
            } catch (\Exception $ex) {}
        }

        // Keutamaan 3: Model LegacyEmployee
        if (!$raw) {
            try {
                $leg = \App\Models\LegacyEmployee::where('empno', $empno)->orWhere('EmpNo', $empno)->first();
                if ($leg) {
                    $raw = (object)[
                        'empno' => trim($leg->empno ?? $leg->EmpNo ?? $empno),
                        'empname' => trim($leg->empname ?? $leg->fullname ?? $leg->name ?? ''),
                        'deptcode' => trim($leg->deptcode ?? $leg->dept ?? 'N/A'),
                        'DivCode' => 'N/A',
                        'postcode' => trim($leg->position ?? 'N/A'),
                        'seccode' => 'N/A',
                        'Grade' => trim($leg->grade ?? 'N/A'),
                    ];
                }
            } catch (\Exception $ex) {}
        }

        // Keutamaan 4: Model Pengguna (SY_0050)
        if (!$raw) {
            try {
                $usr = \App\Models\User::where('EmpNo', $empno)->orWhere('empno', $empno)->first();
                if ($usr) {
                    $raw = (object)[
                        'empno' => trim($usr->EmpNo),
                        'empname' => trim($usr->EmpName ?? $usr->name ?? ''),
                        'deptcode' => trim($usr->Dept ?? 'N/A'),
                        'DivCode' => 'N/A',
                        'postcode' => 'N/A',
                        'seccode' => 'N/A',
                        'Grade' => 'N/A',
                    ];
                }
            } catch (\Exception $ex) {}
        }

        if (!$raw) {
            return response()->json([
                'EmpNo' => $empno,
                'empno' => $empno,
                'EmpName' => $empno,
                'Grade' => 'N/A',
                'Post' => 'N/A',
                'position' => 'N/A',
                'Division' => 'N/A',
                'Dept' => 'N/A',
                'department' => 'N/A',
                'Section' => 'N/A',
                'supervisor' => 'N/A',
                'supervisor_email' => ''
            ]);
        }

        // Ekstrak nama lajur tepat daripada SY_0100 (6,051 rekod induk)
        $empNoVal = trim($raw->empno ?? $raw->EmpNo ?? $empno);
        $empNameVal = mb_strtoupper(trim($raw->empname ?? $raw->EmpName ?? $raw->fullname ?? $empno));
        $gradeVal = mb_strtoupper(trim($raw->Grade ?? $raw->gradecode ?? $raw->grade ?? 'N/A'));
        $postVal = mb_strtoupper(trim($raw->postcode ?? $raw->titlecode ?? $raw->Post ?? $raw->position ?? 'N/A'));
        $divVal = mb_strtoupper(trim($raw->DivCode ?? $raw->Div ?? $raw->division ?? 'N/A'));
        $deptVal = mb_strtoupper(trim($raw->deptcode ?? $raw->Dept ?? $raw->department ?? 'N/A'));
        $secVal = mb_strtoupper(trim($raw->seccode ?? $raw->Section ?? $raw->section ?? 'N/A'));

        // Dapatkan Nama Penyelia dan E-mel jika supercode wujud
        $supervisor = 'N/A';
        $supervisor_email = '';
        if (!empty(trim($raw->supercode ?? ''))) {
            try {
                $sup = DB::connection('sqlsrv')->table('SY_0100')->where('empno', trim($raw->supercode))->orWhere('EmpNo', trim($raw->supercode))->first();
                if ($sup) {
                    $supervisor = mb_strtoupper(trim($sup->empname ?? $sup->EmpName ?? $raw->supercode));
                    $supervisor_email = mb_strtolower(trim($sup->email ?? $sup->Email ?? ''));
                }
            } catch (\Exception $ex) {}
        }

        return response()->json([
            'EmpNo' => $empNoVal,
            'empno' => $empNoVal,
            'EmpName' => $empNameVal,
            'Grade' => $gradeVal,
            'Post' => $postVal,
            'position' => $postVal,
            'Division' => $divVal,
            'Dept' => $deptVal,
            'department' => $deptVal,
            'Section' => $secVal,
            'supervisor' => $supervisor,
            'supervisor_email' => $supervisor_email
        ]);
    }

    /**
     * Dapatkan sejarah latihan daripada cermin HR_0020 tempatan, HR_0027, dan TE_0001 (Penilaian).
     */
    public function getEmployeeHistory($empNo)
    {
        $empNo = trim($empNo);
        $merged = collect();

        // 1. Dapatkan daripada HR_0026 + HR_0027 SQL Server Warisan (MSSQL)
        try {
            $legacyAttendance = DB::connection('sqlsrv')->table('HR_0027 as p')
                ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
                ->where('p.EmpNo', $empNo)
                ->whereDate('t.TSDate', '>=', '2022-01-01')
                ->select('t.TName as Title', 't.TSDate as TDate', 'p.Status as Status')
                ->get();

            foreach ($legacyAttendance as $la) {
                $formattedDate = $la->TDate ? \Carbon\Carbon::parse($la->TDate)->format('Y-m-d') : 'N/A';
                if ($formattedDate !== 'N/A') {
                    $key = trim($la->Title) . '|' . $formattedDate;
                    $merged->put($key, [
                        'Title' => trim($la->Title),
                        'TDate' => $formattedDate,
                        'participant_status' => trim($la->Status ?: 'Attended'),
                        'source' => 'legacy_attendance'
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Log::warning("Legacy SQLSRV HR_0026/HR_0027 query failed in getEmployeeHistory: " . $e->getMessage());
        }

        // 2. Dapatkan daripada HR_0026 + HR_0027 MySQL Tempatan
        try {
            $localAttendance = DB::table('HR_0027 as p')
                ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
                ->where('p.EmpNo', $empNo)
                ->whereDate('t.TSDate', '>=', '2022-01-01')
                ->select('t.TName as Title', 't.TSDate as TDate', 'p.Status as Status')
                ->get();

            foreach ($localAttendance as $la) {
                $formattedDate = $la->TDate ? \Carbon\Carbon::parse($la->TDate)->format('Y-m-d') : 'N/A';
                if ($formattedDate !== 'N/A') {
                    $key = trim($la->Title) . '|' . $formattedDate;
                    if (!$merged->has($key)) {
                        $merged->put($key, [
                            'Title' => trim($la->Title),
                            'TDate' => $formattedDate,
                            'participant_status' => trim($la->Status ?: 'Attended'),
                            'source' => 'local_attendance'
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::warning("Local HR_0026/HR_0027 query failed in getEmployeeHistory: " . $e->getMessage());
        }

        // 3. Dapatkan daripada HR_0020 SQL Server Warisan
        try {
            $legacyHistory = DB::connection('sqlsrv')->table('HR_0020')
                ->where('EmpNo', $empNo)
                ->whereDate('TDate', '>=', '2022-01-01')
                ->select('Title', 'TDate', 'Status')
                ->get();

            foreach ($legacyHistory as $lh) {
                $formattedDate = $lh->TDate ? \Carbon\Carbon::parse($lh->TDate)->format('Y-m-d') : 'N/A';
                if ($formattedDate !== 'N/A') {
                    $key = trim($lh->Title) . '|' . $formattedDate;
                    if (!$merged->has($key)) {
                        $merged->put($key, [
                            'Title' => trim($lh->Title),
                            'TDate' => $formattedDate,
                            'participant_status' => trim($lh->Status ?: 'Attended'),
                            'source' => 'legacy_history'
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::warning("Legacy SQLSRV HR_0020 query failed in getEmployeeHistory: " . $e->getMessage());
        }

        // 4. Dapatkan daripada HR_0020 MySQL Tempatan
        try {
            $localHistory = DB::table('HR_0020')
                ->where('EmpNo', $empNo)
                ->whereDate('TDate', '>=', '2022-01-01')
                ->select('Title', 'TDate', 'Status')
                ->get();

            foreach ($localHistory as $lh) {
                $formattedDate = $lh->TDate ? \Carbon\Carbon::parse($lh->TDate)->format('Y-m-d') : 'N/A';
                if ($formattedDate !== 'N/A') {
                    $key = trim($lh->Title) . '|' . $formattedDate;
                    if (!$merged->has($key)) {
                        $merged->put($key, [
                            'Title' => trim($lh->Title),
                            'TDate' => $formattedDate,
                            'participant_status' => trim($lh->Status ?: 'Attended'),
                            'source' => 'local_history'
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            \Log::warning("Local HR_0020 query failed in getEmployeeHistory: " . $e->getMessage());
        }

        // 5. Dapatkan Penilaian tempatan dalam te_0001 (Penilaian)
        try {
            $evaluationHistory = Evaluation::where('empno', $empNo)
                ->whereDate('entryin', '>=', '2022-01-01')
                ->select('topic as Title', 'entryin as TDate', 'status as Status', 'teid')
                ->get();

            foreach ($evaluationHistory as $eh) {
                $formattedDate = $eh->TDate ? \Carbon\Carbon::parse($eh->TDate)->format('Y-m-d') : 'N/A';
                if ($formattedDate !== 'N/A') {
                    $key = trim($eh->Title) . '|' . $formattedDate;
                    
                    $merged->put($key, [
                        'Title' => trim($eh->Title),
                        'TDate' => $formattedDate,
                        'participant_status' => trim($eh->Status),
                        'source' => 'evaluation',
                        'evaluation_id' => $eh->teid
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Log::warning("Evaluation query failed in getEmployeeHistory: " . $e->getMessage());
        }

        // Format dan muktamadkan senarai
        $history = $merged->map(function ($item) use ($empNo) {
            $obj = (object) $item;
            
            if (!isset($obj->evaluation_id)) {
                $eval = Evaluation::where(DB::raw('trim(topic)'), trim($obj->Title))
                    ->where('empno', trim($empNo))
                    ->where('entryin', $obj->TDate)
                    ->first();
                $obj->evaluation_id = $eval ? $eval->teid : null;
                $obj->evaluation_status = $eval ? $eval->status : 'N/A';
            } else {
                $obj->evaluation_status = $obj->participant_status;
            }

            $obj->Title = mb_strtoupper(trim($obj->Title ?? ''));
            $obj->TName = $obj->Title;
            $obj->TSDate = $obj->TDate;
            $obj->formatted_date = \Carbon\Carbon::parse($obj->TDate)->format('d/m/Y');
            $obj->TRS = base64_encode($obj->Title . '|' . $obj->TDate);
            $obj->participant_status = mb_strtoupper(trim($obj->participant_status ?? ''));
            $obj->evaluation_status = mb_strtoupper(trim($obj->evaluation_status ?? 'N/A'));

            return $obj;
        })->sortByDesc('TDate')->values();

        return response()->json($history);
    }
}
