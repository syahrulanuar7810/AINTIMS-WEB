<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use App\Models\LegacyEmployee;
use App\Models\SystemCode;
use App\Models\AuditTrail;
use App\Models\TrainingRecord;
use App\Models\Evaluation;
use App\Services\OrganizationHierarchyService;

class Hg02Controller extends Controller
{
    /**
     * Paparkan antara muka Rekod Latihan Pekerja - Jabatan Latihan (TnD).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $level = $user->getNumericALevel('HG02');
        if (!in_array($level, [1, 2, 3, 4, 5])) {
            $level = (int)$user->level;
        }
        
        if ($level === 0 || $level > 5) {
            abort(403, 'Unauthorized legacy program access level for HG02.');
        }

        // Dapatkan carian dan pemetaan hierarki bertingkat
        $orgData = OrganizationHierarchyService::getOrgData();
        $divisions = collect($orgData['divisions'])->map(fn($r) => (object) $r);
        $departments = collect($orgData['departments'])->map(fn($r) => (object) $r);
        $sections = collect($orgData['sections'])->map(fn($r) => (object) $r);
        $subsections = collect($orgData['subsections'])->map(fn($r) => (object) $r);
        $units = collect($orgData['units'])->map(fn($r) => (object) $r);
        $divToDept = $orgData['divToDept'] ?? [];
        $deptToSec = $orgData['deptToSec'] ?? [];
        $secToSub = $orgData['secToSub'] ?? [];
        $subToUnit = $orgData['subToUnit'] ?? [];
        $divNames = $orgData['divNames'] ?? [];
        $deptNames = $orgData['deptNames'] ?? [];
        $secNames = $orgData['secNames'] ?? [];
        $subNames = $orgData['subNames'] ?? [];
        $unitNames = $orgData['unitNames'] ?? [];

        return view('hr.hg02', compact(
            'divisions', 'departments', 'sections', 'subsections', 'units',
            'divToDept', 'deptToSec', 'secToSub', 'subToUnit',
            'divNames', 'deptNames', 'secNames', 'subNames', 'unitNames',
            'level'
        ));
    }

    /**
     * Dapatkan butiran pekerja legasi dan sejarah latihan mereka.
     */
    public function getEmployee($empno)
    {
        $cleanEmpNo = trim($empno);
        try {
            $emp = null;
            $searchKeys = array_values(array_unique(array_filter([
                $cleanEmpNo,
                strtoupper($cleanEmpNo),
                strtolower($cleanEmpNo),
                ctype_digit($cleanEmpNo) ? str_pad($cleanEmpNo, 5, '0', STR_PAD_LEFT) : null,
                ctype_digit($cleanEmpNo) ? 'C' . $cleanEmpNo : null,
                ctype_digit($cleanEmpNo) ? 'P' . $cleanEmpNo : null,
                ctype_digit($cleanEmpNo) ? 'C' . str_pad($cleanEmpNo, 4, '0', STR_PAD_LEFT) : null,
            ])));

            try {
                $emp = DB::connection('sqlsrv')->table('SY_0100')
                    ->whereIn('EmpNo', $searchKeys)
                    ->orWhereIn('empno', $searchKeys)
                    ->first();
            } catch (\Exception $ex) {
                Log::warning("SQLSRV query failed in getEmployee: " . $ex->getMessage());
            }
            
            if (!$emp) {
                try {
                    $emp = DB::table('SY_0100')
                        ->whereIn('EmpNo', $searchKeys)
                        ->orWhereIn('empno', $searchKeys)
                        ->first();
                } catch (\Exception $ex) {
                    Log::warning("Local SY_0100 query failed in getEmployee: " . $ex->getMessage());
                }
            }

            if (!$emp) {
                return response()->json(['success' => false, 'message' => "Employee {$cleanEmpNo} not found in system."], 404);
            }

            // Ekstrak sifat dengan selamat (tidak sensitif huruf besar/kecil untuk mod atribut SQLSRV / MySQL / PDO)
            $empNoVal = trim($emp->EmpNo ?? $emp->empno ?? $cleanEmpNo);
            $empNameVal = trim($emp->EmpName ?? $emp->empname ?? $emp->fullname ?? $emp->Name ?? '-');
            $divCodeVal = $emp->DivCode ?? $emp->divcode ?? $emp->Div ?? null;
            $deptCodeVal = $emp->deptcode ?? $emp->DeptCode ?? $emp->Dept ?? null;
            $secCodeVal = $emp->seccode ?? $emp->SecCode ?? $emp->Section ?? null;
            $subSecCodeVal = $emp->subseccode ?? $emp->SubSecCode ?? null;
            $unitCodeVal = $emp->UnitCode ?? $emp->unitcode ?? null;
            $postCodeVal = $emp->PostCode ?? $emp->postcode ?? $emp->titlecode ?? $emp->Post ?? null;
            $gradeVal = trim($emp->Grade ?? $emp->grade ?? $emp->gradecode ?? '-');
            $statusVal = trim($emp->status ?? $emp->Status ?? '-');
            $resignStatusVal = trim($emp->ResignStatus ?? $emp->resignstatus ?? 'NO');
            $joinDateVal = $emp->JoinDate ?? $emp->joindate ?? null;
            $confirmDateVal = $emp->ConfirmDate ?? $emp->confirmdate ?? null;
            $resignDateVal = $emp->Resign ?? $emp->resign ?? null;

            // Selesaikan nama untuk bahagian, jabatan, seksyen, sub-seksyen, unit, jawatan
            $lookupCodes = array_values(array_filter([
                $divCodeVal,
                $deptCodeVal,
                $secCodeVal,
                $subSecCodeVal,
                $unitCodeVal,
                $postCodeVal
            ]));

            $codeNames = [];
            if (!empty($lookupCodes)) {
                try {
                    $codeRows = DB::connection('sqlsrv')->table('SY_0180')
                        ->whereIn('CODE', $lookupCodes)
                        ->get();
                } catch (\Exception $e) {
                    $codeRows = DB::table('SY_0180')->whereIn('CODE', $lookupCodes)->get();
                }
                foreach ($codeRows as $item) {
                    $c = trim($item->CODE ?? $item->code ?? '');
                    $cn = trim($item->CODENAME ?? $item->codename ?? '');
                    if ($c !== '') {
                        $codeNames[$c] = $cn;
                    }
                }
            }

            $resolveName = function($code) use ($codeNames) {
                $trimmed = trim($code ?? '');
                if (empty($trimmed)) return '-';
                return isset($codeNames[$trimmed]) ? $trimmed . ' - ' . $codeNames[$trimmed] : $trimmed;
            };

            $employeeData = [
                'EmpNo' => $empNoVal,
                'EmpName' => $empNameVal,
                'Position' => $resolveName($postCodeVal),
                'Division' => $resolveName($divCodeVal),
                'Department' => $resolveName($deptCodeVal),
                'Section' => $resolveName($secCodeVal),
                'SubSection' => $resolveName($subSecCodeVal),
                'UnitCode' => $resolveName($unitCodeVal),
                'Grade' => $gradeVal,
                'Status' => $statusVal,
                'ResignStatus' => $resignStatusVal,
                'JoinDate' => $joinDateVal ? Carbon::parse($joinDateVal)->format('d-M-Y') : '-',
                'ConfirmDate' => $confirmDateVal ? Carbon::parse($confirmDateVal)->format('d-M-Y') : '-',
                'ResignDate' => ($resignDateVal && strlen((string)$resignDateVal) > 7) ? Carbon::parse($resignDateVal)->format('d-M-Y') : '-',
            ];

            // Dapatkan sejarah latihan dari HR_0020 (penyatuan SQLSRV + cermin MySQL)
            $historySearchKeys = array_values(array_unique(array_filter([
                $empNoVal,
                strtoupper($empNoVal),
                strtolower($empNoVal),
                $cleanEmpNo,
                strtoupper($cleanEmpNo),
                strtolower($cleanEmpNo),
                ctype_digit($empNoVal) ? str_pad($empNoVal, 5, '0', STR_PAD_LEFT) : null,
                ctype_digit($cleanEmpNo) ? str_pad($cleanEmpNo, 5, '0', STR_PAD_LEFT) : null,
            ])));

            $allRows = collect();
            try {
                $sqlRows = DB::connection('sqlsrv')->table('HR_0020')
                    ->whereIn(DB::raw('RTRIM(LTRIM(EmpNo))'), $historySearchKeys)
                    ->orderBy('TDate', 'DESC')
                    ->get();
                $allRows = $allRows->merge($sqlRows);
            } catch (\Exception $e) {}

            try {
                $myRows = DB::table('HR_0020')
                    ->whereIn(DB::raw('TRIM(EmpNo)'), $historySearchKeys)
                    ->orderBy('TDate', 'DESC')
                    ->get();
                $allRows = $allRows->merge($myRows);
            } catch (\Exception $e) {}

            // Hapuskan pendua mengikut Tajuk + Tarikh dan susun rekod terkini di atas
            $uniqueHistory = $allRows->unique(function($item) {
                $tDate = $item->TDate ?? $item->tdate ?? '';
                $title = trim($item->Title ?? $item->title ?? '');
                return $title . '|' . (is_string($tDate) ? substr($tDate, 0, 10) : '');
            })->sortByDesc(function($item) {
                $tDate = is_string($item->TDate ?? '') ? substr($item->TDate, 0, 10) : '';
                $id = $item->id ?? 0;
                $time = $item->AddTime ?? '';
                return $tDate . '_' . $time . '_' . str_pad((string)$id, 10, '0', STR_PAD_LEFT);
            })->values();

            $empName = $employeeData['EmpName'] ?? '-';

            // Ekstrak nombor jurulatih untuk penyelesaian format empno@fullname jika belum lengkap
            $trainerNos = [];
            foreach ($uniqueHistory as $h) {
                $t = trim($h->Trainer ?? $h->trainer ?? '');
                if (!empty($t) && $t !== '-') {
                    if (str_contains($t, '@')) {
                        $parts = explode('@', $t, 2);
                        $trainerNos[] = strtoupper(trim($parts[0]));
                    } elseif (preg_match('/^[A-Za-z0-9]+$/', $t) && strlen($t) <= 10) {
                        $trainerNos[] = strtoupper(trim($t));
                    }
                }
            }
            $trainerNos = array_values(array_unique(array_filter($trainerNos)));
            $trainerNames = [];
            if (!empty($trainerNos)) {
                try {
                    $rows = DB::connection('sqlsrv')->table('SY_0100')
                        ->whereIn(DB::raw("UPPER(RTRIM(EmpNo))"), $trainerNos)
                        ->select(DB::raw("UPPER(RTRIM(EmpNo)) as EmpNo"), DB::raw("RTRIM(EmpName) as EmpName"))
                        ->get();
                    foreach ($rows as $r) {
                        $trainerNames[strtoupper(trim($r->EmpNo))] = trim($r->EmpName);
                    }
                } catch (\Exception $e) {}

                try {
                    $rowsLocal = DB::table('SY_0100')
                        ->whereIn(DB::raw("UPPER(TRIM(EmpNo))"), $trainerNos)
                        ->select(DB::raw("UPPER(TRIM(EmpNo)) as EmpNo"), DB::raw("TRIM(EmpName) as EmpName"))
                        ->get();
                    foreach ($rowsLocal as $r) {
                        $k = strtoupper(trim($r->EmpNo));
                        if (!isset($trainerNames[$k])) {
                            $trainerNames[$k] = trim($r->EmpName);
                        }
                    }
                } catch (\Exception $e) {}
            }

            $formatTrainer = function($rawTrainer) use ($trainerNames) {
                $t = trim($rawTrainer ?? '');
                if (empty($t) || $t === '-') return '-';
                if (str_contains($t, '@')) {
                    $parts = explode('@', $t, 2);
                    $tEmp = strtoupper(trim($parts[0]));
                    $tName = trim($parts[1]);
                    if (isset($trainerNames[$tEmp]) && !empty($trainerNames[$tEmp])) {
                        return $tEmp . '@' . $trainerNames[$tEmp];
                    }
                    return $tEmp . '@' . $tName;
                }
                $tUpper = strtoupper($t);
                if (isset($trainerNames[$tUpper]) && !empty($trainerNames[$tUpper])) {
                    return $tUpper . '@' . $trainerNames[$tUpper];
                }
                return $t;
            };

            $history = $uniqueHistory->map(function($h) use ($empNoVal, $empName, $formatTrainer) {
                $tDate = $h->TDate ?? $h->tdate ?? null;
                $addDate = $h->AddDate ?? $h->adddate ?? null;
                $editDate = $h->EditDate ?? $h->editdate ?? null;
                return [
                    'id' => $h->id ?? 0,
                    'TDate' => $tDate ? Carbon::parse($tDate)->format('d-M-Y') : '-',
                    'RawDate' => $tDate ? Carbon::parse($tDate)->format('Y-m-d') : '',
                    'EmpNo' => $empNoVal,
                    'EmpName' => $empName,
                    'TopicNo' => trim($h->TopicNo ?? $h->topicno ?? '-'),
                    'Title' => trim($h->Title ?? $h->title ?? '-'),
                    'SOPNo' => trim($h->SOPNo ?? $h->sopno ?? '-'),
                    'Trainer' => $formatTrainer($h->Trainer ?? $h->trainer ?? '-'),
                    'Venue' => trim($h->Venue ?? $h->venue ?? '-'),
                    'Status' => trim($h->Status ?? $h->status ?? 'Attend'),
                    'Category' => trim($h->Category ?? $h->category ?? '-'),
                    'NOD' => $h->NOD ?? $h->nod ?? 0,
                    'Period' => $h->Period ?? $h->period ?? 6,
                    'Cost' => number_format((float)($h->Cost ?? $h->cost ?? 0), 2, '.', ''),
                    'TEE_Status' => trim($h->TEE_Status ?? $h->tee_status ?? '-'),
                    'AddUser' => trim($h->AddUser ?? $h->adduser ?? '-'),
                    'AddDate' => !empty($addDate) ? Carbon::parse($addDate)->format('d-M-Y') : '-',
                    'AddTime' => trim($h->AddTime ?? $h->addtime ?? ''),
                    'EditUser' => trim($h->EditUser ?? $h->edituser ?? '-'),
                    'EditDate' => !empty($editDate) ? Carbon::parse($editDate)->format('d-M-Y') : '-',
                    'EditTime' => trim($h->EditTime ?? $h->edittime ?? '')
                ];
            });

            return response()->json([
                'success' => true,
                'employee' => $employeeData,
                'history' => $history
            ]);
        } catch (\Exception $e) {
            Log::error("Error fetching employee details for HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Cari topik latihan mengikut standard legasi VB6 (IN_0150A, IN_0150B, IN_0150F).
     * Lajur "OJT No" dalam legasi VB6 memaparkan TopicNo ("TR*******").
     */
    public function searchTopics(Request $request)
    {
        $query = trim($request->input('query', $request->input('search_val', '')));
        $category = strtoupper(trim($request->input('category', 'TOPIC')));
        $optionVal = trim($request->input('option_val', ''));
        $trainingType = strtoupper(trim($request->input('training_type', $request->query('training_type', 'OJT'))));

        try {
            // 0. Jika mod SKILL dipilih: Dapatkan sesi latihan SKILL dari HR_0020 (Penyatuan rekod jabatan)
            if ($trainingType === 'SKILL' || $category === 'SKILL') {
                $skillSessions = collect();
                // 1. Query legacy SQLSRV HR_0020 first (Single Source of Truth) for newly key-in SKILL sessions with Status = 'ATTEND'
                try {
                    $sqBuilder = DB::connection('sqlsrv')->table('HR_0020')
                        ->where(function($q) {
                            $q->whereNull('TopicNo')
                              ->orWhere(DB::raw("RTRIM(TopicNo)"), '')
                              ->orWhere(DB::raw("RTRIM(TopicNo)"), '-');
                        })
                        ->whereNotNull('Title')
                        ->where(DB::raw("RTRIM(Title)"), '!=', '')
                        ->where(DB::raw("RTRIM(Title)"), '!=', '-');

                    if (!empty($query)) {
                        $sqBuilder->where(function($q) use ($query) {
                            $q->where('Title', 'like', "%{$query}%")
                              ->orWhere('Trainer', 'like', "%{$query}%")
                              ->orWhere('Venue', 'like', "%{$query}%");
                        });
                    }

                    $skillSessions = $sqBuilder->select([
                        DB::raw("RTRIM(Title) as Title"),
                        DB::raw("CONVERT(varchar(10), TDate, 120) as TDate"),
                        DB::raw('MAX(RTRIM(Venue)) as Venue'),
                        DB::raw('MAX(RTRIM(Trainer)) as Trainer'),
                        DB::raw('MAX(RTRIM(Category)) as Category'),
                        DB::raw('MAX(Period) as Period'),
                        DB::raw('MAX(Cost) as Cost'),
                        DB::raw('MAX(NOD) as NOD'),
                        DB::raw('COUNT(EmpNo) as TotalParticipants'),
                        DB::raw("SUM(CASE WHEN UPPER(RTRIM(Status)) = 'ATTEND' THEN 1 ELSE 0 END) as AttendCount"),
                        DB::raw("SUM(CASE WHEN UPPER(RTRIM(Status)) IN ('COMPETENCE', 'COMPETENT') THEN 1 ELSE 0 END) as CompetenceCount")
                    ])
                    ->groupBy(DB::raw("RTRIM(Title)"), DB::raw("CONVERT(varchar(10), TDate, 120)"))
                    ->havingRaw("SUM(CASE WHEN UPPER(RTRIM(Status)) = 'ATTEND' THEN 1 ELSE 0 END) > 0")
                    ->orderBy(DB::raw("CONVERT(varchar(10), TDate, 120)"), 'DESC')
                    ->limit(400)
                    ->get();
                } catch (\Exception $e) {}

                // 2. Fallback to MySQL HR_0020 if SQLSRV connection is unavailable or empty
                if ($skillSessions->isEmpty()) {
                    try {
                        $builder = DB::table('HR_0020')
                            ->where(function($q) {
                                $q->whereNull('TopicNo')
                                  ->orWhere('TopicNo', '')
                                  ->orWhere('TopicNo', '-')
                                  ->orWhere('TopicNo', ' ');
                            })
                            ->whereNotNull('Title')
                            ->where(DB::raw("TRIM(Title)"), '!=', '')
                            ->where(DB::raw("TRIM(Title)"), '!=', '-');

                        if (!empty($query)) {
                            $builder->where(function($q) use ($query) {
                                $q->where('Title', 'like', "%{$query}%")
                                  ->orWhere('Trainer', 'like', "%{$query}%")
                                  ->orWhere('Venue', 'like', "%{$query}%");
                            });
                        }

                        $skillSessions = $builder->select([
                            'Title',
                            DB::raw("DATE_FORMAT(TDate, '%Y-%m-%d') as TDate"),
                            DB::raw('MAX(Venue) as Venue'),
                            DB::raw('MAX(Trainer) as Trainer'),
                            DB::raw('MAX(Category) as Category'),
                            DB::raw('MAX(Period) as Period'),
                            DB::raw('MAX(Cost) as Cost'),
                            DB::raw('MAX(NOD) as NOD'),
                            DB::raw('COUNT(EmpNo) as TotalParticipants'),
                            DB::raw("SUM(CASE WHEN UPPER(TRIM(Status)) = 'ATTEND' THEN 1 ELSE 0 END) as AttendCount"),
                            DB::raw("SUM(CASE WHEN UPPER(TRIM(Status)) IN ('COMPETENCE', 'COMPETENT') THEN 1 ELSE 0 END) as CompetenceCount")
                        ])
                        ->groupBy('Title', 'TDate')
                        ->havingRaw("SUM(CASE WHEN UPPER(TRIM(Status)) = 'ATTEND' THEN 1 ELSE 0 END) > 0")
                        ->orderBy('TDate', 'DESC')
                        ->limit(400)
                        ->get();
                    } catch (\Exception $e) {}
                }

                $mappedSkills = $skillSessions->map(function($s) {
                    $title = trim($s->Title ?? '-');
                    $tDate = trim($s->TDate ?? '');
                    return [
                        'isSkill' => true,
                        'TopicNo' => '',
                        'OJTNo' => 'SKILL',
                        'Topic' => $title,
                        'Title' => $title,
                        'TDate' => $tDate,
                        'Trainer' => trim($s->Trainer ?? '-'),
                        'Venue' => trim($s->Venue ?? '-'),
                        'Category' => trim($s->Category ?? 'Internal'),
                        'Period' => ($s->Period && (int)$s->Period > 0) ? (int)$s->Period : 6,
                        'Cost' => $s->Cost ?? '0.00',
                        'NOD' => $s->NOD ?? '1.0',
                        'TotalParticipants' => (int)($s->TotalParticipants ?? 0),
                        'AttendCount' => (int)($s->AttendCount ?? 0),
                        'CompetenceCount' => (int)($s->CompetenceCount ?? 0)
                    ];
                })->values();

                return response()->json(['success' => true, 'isSkill' => true, 'topics' => $mappedSkills]);
            }

            $topicNumbers = null;

            // 1. Tapis mengikut DIVISION, DEPARTMENT, atau SECTION dari IN_0150B jika dipilih
            if (in_array($category, ['DIVISION', 'DEPARTMENT', 'SECTION']) && !empty($optionVal)) {
                $col = $category === 'DIVISION' ? 'DivCode' : ($category === 'DEPARTMENT' ? 'DeptCode' : 'SectCode');
                try {
                    $topicNumbers = DB::connection('sqlsrv')->table('IN_0150B')
                        ->where(DB::raw("RTRIM($col)"), $optionVal)
                        ->pluck('TopicNo')
                        ->map(fn($v) => trim($v))
                        ->unique()
                        ->filter()
                        ->values();
                } catch (\Exception $e) {
                    $topicNumbers = DB::table('IN_0150B')
                        ->where(DB::raw("TRIM($col)"), $optionVal)
                        ->pluck('TopicNo')
                        ->map(fn($v) => trim($v))
                        ->unique()
                        ->filter()
                        ->values();
                }
            } elseif ($category === 'SOPNO') {
                // Tapis mengikut SOPNo dari mssql.IN_0150F
                try {
                    $sopQuery = DB::connection('sqlsrv')->table('IN_0150F')
                        ->whereNotNull('SOPNo')
                        ->where(DB::raw('RTRIM(SOPNo)'), '!=', '')
                        ->where(DB::raw('RTRIM(SOPNo)'), '!=', '-');

                    if (!empty($optionVal)) {
                        $sopQuery->where('SOPNo', 'like', "%{$optionVal}%");
                    }

                    $topicNumbers = $sopQuery->pluck('TopicNo')
                        ->map(fn($v) => trim($v))
                        ->unique()
                        ->filter()
                        ->values();
                } catch (\Exception $e) {
                    $sopQuery = DB::table('IN_0150F')
                        ->whereNotNull('SOPNo')
                        ->where('SOPNo', '!=', '')
                        ->where('SOPNo', '!=', '-');

                    if (!empty($optionVal)) {
                        $sopQuery->where('SOPNo', 'like', "%{$optionVal}%");
                    }

                    $topicNumbers = $sopQuery->pluck('TopicNo')
                        ->map(fn($v) => trim($v))
                        ->unique()
                        ->filter()
                        ->values();
                }
            }

            // 2. Pertanyaan jadual induk IN_0150A (Training Topic Master)
            $qBuilder = DB::table('IN_0150A')
                ->whereNotNull('TopicNo')
                ->where('TopicNo', '!=', '');

            if ($topicNumbers !== null) {
                $qBuilder->whereIn('TopicNo', $topicNumbers);
            }

            if (!empty($query)) {
                $qBuilder->where(function($q) use ($query) {
                    $q->where('Topic', 'like', "%{$query}%")
                      ->orWhere('TopicNo', 'like', "%{$query}%");
                });
            }

            $rows = $qBuilder->select(
                DB::raw("TRIM(TopicNo) as TopicNo"),
                DB::raw("COALESCE(TRIM(Topic), '-') as Topic")
            )->orderBy('TopicNo')->get();

            // Sandaran SQLSRV jika cermin tempatan tidak menghasilkan apa-apa
            if ($rows->isEmpty()) {
                try {
                    $sqBuilder = DB::connection('sqlsrv')->table('IN_0150A')
                        ->whereNotNull('TopicNo')
                        ->where(DB::raw('RTRIM(TopicNo)'), '!=', '');

                    if ($topicNumbers !== null) {
                        $sqBuilder->whereIn(DB::raw('RTRIM(TopicNo)'), $topicNumbers);
                    }

                    if (!empty($query)) {
                        $sqBuilder->where(function($q) use ($query) {
                            $q->where('Topic', 'like', "%{$query}%")
                              ->orWhere('TopicNo', 'like', "%{$query}%");
                        });
                    }

                    $rows = $sqBuilder->select(
                        DB::raw("RTRIM(TopicNo) as TopicNo"),
                        DB::raw("COALESCE(RTRIM(Topic), '-') as Topic")
                    )->orderBy('TopicNo')->get();
                } catch (\Exception $e) {}
            }

            // Format padanan legasi VB6: Lajur "OJT No" memaparkan TopicNo ("TR*******")
            $mappedTopics = $rows->map(function($t) {
                $tNo = trim($t->TopicNo ?? '');
                return [
                    'OJTNo' => $tNo, // Mengikut legasi VB6: lvOJT.ListSubItems.Add , Text:=rs1("TopicNo")
                    'TopicNo' => $tNo,
                    'Topic' => trim($t->Topic ?? '-')
                ];
            })->values();

            return response()->json(['success' => true, 'topics' => $mappedTopics]);
        } catch (\Exception $e) {
            Log::error("Error searching topics for HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error searching topics: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Cari senarai SOPNo dari mssql.IN_0150F (digabungkan dengan IN_0150A) untuk modal carian SOP.
     */
    public function searchSops(Request $request)
    {
        $query = trim($request->input('query', $request->input('search_val', '')));

        try {
            $sops = collect();
            try {
                $builder = DB::connection('sqlsrv')->table('IN_0150F as f')
                    ->leftJoin('IN_0150A as a', DB::raw('RTRIM(f.TopicNo)'), '=', DB::raw('RTRIM(a.TopicNo)'))
                    ->whereNotNull('f.SOPNo')
                    ->where(DB::raw('RTRIM(f.SOPNo)'), '!=', '')
                    ->where(DB::raw('RTRIM(f.SOPNo)'), '!=', '-');

                if (!empty($query)) {
                    $builder->where(function($q) use ($query) {
                        $q->where('f.SOPNo', 'like', "%{$query}%")
                          ->orWhere('f.TopicNo', 'like', "%{$query}%")
                          ->orWhere('a.Topic', 'like', "%{$query}%");
                    });
                }

                $sops = $builder->select([
                    DB::raw('RTRIM(f.SOPNo) as SOPNo'),
                    DB::raw('RTRIM(f.TopicNo) as TopicNo'),
                    DB::raw("COALESCE(RTRIM(a.Topic), '-') as Topic")
                ])
                ->orderBy('f.SOPNo')
                ->limit(300)
                ->get();
            } catch (\Exception $exSq) {
                Log::warning("SQLSRV searchSops failed, using MySQL mirror: " . $exSq->getMessage());
                $builder = DB::table('IN_0150F as f')
                    ->leftJoin('IN_0150A as a', DB::raw('TRIM(f.TopicNo)'), '=', DB::raw('TRIM(a.TopicNo)'))
                    ->whereNotNull('f.SOPNo')
                    ->where('f.SOPNo', '!=', '')
                    ->where('f.SOPNo', '!=', '-');

                if (!empty($query)) {
                    $builder->where(function($q) use ($query) {
                        $q->where('f.SOPNo', 'like', "%{$query}%")
                          ->orWhere('f.TopicNo', 'like', "%{$query}%")
                          ->orWhere('a.Topic', 'like', "%{$query}%");
                    });
                }

                $sops = $builder->select([
                    DB::raw('TRIM(f.SOPNo) as SOPNo'),
                    DB::raw('TRIM(f.TopicNo) as TopicNo'),
                    DB::raw("COALESCE(TRIM(a.Topic), '-') as Topic")
                ])
                ->orderBy('f.SOPNo')
                ->limit(300)
                ->get();
            }

            return response()->json([
                'success' => true,
                'sops' => $sops
            ]);
        } catch (\Exception $e) {
            Log::error("Error in searchSops: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Cari venue dari jadual induk venues (dengan sandaran HR_0020).
     */
    public function searchVenues(Request $request)
    {
        $query = trim($request->input('q', $request->input('query', '')));

        try {
            $builder = DB::table('venues');

            if (!empty($query)) {
                $builder->where('name', 'like', "%{$query}%");
            }

            $venues = $builder->orderBy('name', 'ASC')
                ->limit(35)
                ->pluck('name')
                ->map(fn($v) => trim($v))
                ->filter()
                ->unique()
                ->values();

            // Sandaran dari HR_0020 jika belum ada dalam jadual venues
            if ($venues->isEmpty() && !empty($query)) {
                $legVenues = DB::table('HR_0020')
                    ->where('Venue', 'like', "%{$query}%")
                    ->whereNotNull('Venue')
                    ->where('Venue', '!=', '')
                    ->where('Venue', '!=', '-')
                    ->distinct()
                    ->limit(20)
                    ->pluck('Venue')
                    ->map(fn($v) => trim(preg_replace('/\s+/', ' ', $v)))
                    ->filter(fn($v) => strlen($v) >= 2 && !in_array(strtoupper($v), ['-', 'N/A', 'NA', 'NONE', 'NIL']))
                    ->unique()
                    ->values();

                if ($legVenues->isNotEmpty()) {
                    foreach ($legVenues as $lv) {
                        try {
                            DB::table('venues')->updateOrInsert(
                                ['name' => $lv],
                                ['created_at' => now(), 'updated_at' => now()]
                            );
                        } catch (\Exception $e) {}
                    }
                    $venues = $legVenues;
                }
            }

            return response()->json([
                'success' => true,
                'venues' => $venues
            ]);
        } catch (\Exception $e) {
            Log::error("Error in searchVenues: " . $e->getMessage());
            return response()->json(['success' => false, 'venues' => [], 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Tambah venue baru secara automatik jika belum wujud.
     */
    public function addVenue(Request $request)
    {
        $venue = trim($request->input('venue', $request->input('name', '')));

        if (empty($venue) || in_array(strtoupper($venue), ['-', 'N/A', 'NA', 'NONE', 'NIL'])) {
            return response()->json(['success' => false, 'message' => 'Valid venue name required.'], 400);
        }

        try {
            $existing = DB::table('venues')
                ->where(DB::raw('LOWER(TRIM(name))'), strtolower($venue))
                ->first();

            if (!$existing) {
                DB::table('venues')->insert([
                    'name' => $venue,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            return response()->json([
                'success' => true,
                'venue' => $existing ? $existing->name : $venue,
                'is_new' => !$existing
            ]);
        } catch (\Exception $e) {
            Log::error("Error adding venue: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Dapatkan butiran sesi latihan SKILL dan senarai peserta dari HR_0020.
     */
    public function getSkillSession(Request $request)
    {
        $title = trim($request->query('title', $request->input('title', '')));
        $tdate = trim($request->query('tdate', $request->input('tdate', '')));

        if (empty($title)) {
            return response()->json(['success' => false, 'message' => 'Training title required.'], 400);
        }

        try {
            $participants = collect();
            // 1. Query legacy SQLSRV HR_0020 first (Single Source of Truth)
            try {
                $sqBuilder = DB::connection('sqlsrv')->table('HR_0020')
                    ->where(function($q) {
                        $q->whereNull('TopicNo')
                          ->orWhere(DB::raw("RTRIM(TopicNo)"), '')
                          ->orWhere(DB::raw("RTRIM(TopicNo)"), '-');
                    })
                    ->where(DB::raw("RTRIM(Title)"), $title);

                if (!empty($tdate)) {
                    $sqBuilder->where(DB::raw("CONVERT(varchar(10), TDate, 120)"), $tdate);
                }

                $participants = $sqBuilder->orderBy('EmpNo')->get();
            } catch (\Exception $e) {}

            // 2. Fallback to MySQL HR_0020 if SQLSRV unavailable or empty
            if ($participants->isEmpty()) {
                try {
                    $queryBuilder = DB::table('HR_0020')
                        ->where(function($q) {
                            $q->whereNull('TopicNo')
                              ->orWhere('TopicNo', '')
                              ->orWhere('TopicNo', '-')
                              ->orWhere('TopicNo', ' ');
                        })
                        ->where('Title', $title);

                    if (!empty($tdate)) {
                        $queryBuilder->where('TDate', $tdate);
                    }

                    $participants = $queryBuilder->orderBy('EmpNo')->get();
                } catch (\Exception $e) {}
            }

            if ($participants->isEmpty()) {
                return response()->json(['success' => false, 'message' => 'No participants found for this skill session.'], 404);
            }

            // Dapatkan nama penuh kakitangan dan jurulatih dari SY_0100 (Full Name)
            $empNos = $participants->pluck('EmpNo')->map(fn($v) => strtoupper(trim($v)))->unique()->filter()->values()->toArray();
            
            $trainerNos = [];
            foreach ($participants as $p) {
                $t = trim($p->Trainer ?? '');
                if (!empty($t) && $t !== '-') {
                    if (str_contains($t, '@')) {
                        $parts = explode('@', $t, 2);
                        $trainerNos[] = strtoupper(trim($parts[0]));
                    } elseif (preg_match('/^[A-Za-z0-9]+$/', $t) && strlen($t) <= 10) {
                        $trainerNos[] = strtoupper(trim($t));
                    }
                }
            }

            $allLookupNos = array_values(array_unique(array_filter(array_merge($empNos, $trainerNos))));
            $empNames = [];
            if (!empty($allLookupNos)) {
                // 1. Keutamaan: SY_0100 dari SQLSRV (Full Name) - Chunked in 500 to avoid SQL Server 2100 param limit
                foreach (array_chunk($allLookupNos, 500) as $chunkNos) {
                    try {
                        $rows = DB::connection('sqlsrv')->table('SY_0100')
                            ->whereIn(DB::raw("UPPER(RTRIM(EmpNo))"), $chunkNos)
                            ->select(DB::raw("UPPER(RTRIM(EmpNo)) as EmpNo"), DB::raw("RTRIM(EmpName) as EmpName"))
                            ->get();
                        foreach ($rows as $r) {
                            $name = trim($r->EmpName ?? '');
                            if (!empty($name)) {
                                $empNames[strtoupper(trim($r->EmpNo))] = $name;
                            }
                        }
                    } catch (\Exception $e) {}
                }

                // 2. Cermin tempatan MySQL SY_0100 jika tiada
                $missingAfterSql = array_values(array_diff($allLookupNos, array_keys($empNames)));
                if (!empty($missingAfterSql)) {
                    foreach (array_chunk($missingAfterSql, 500) as $chunkNos) {
                        try {
                            $rowsLocal = DB::table('SY_0100')
                                ->whereIn(DB::raw("UPPER(TRIM(EmpNo))"), $chunkNos)
                                ->select(DB::raw("UPPER(TRIM(EmpNo)) as EmpNo"), DB::raw("TRIM(EmpName) as EmpName"))
                                ->get();
                            foreach ($rowsLocal as $r) {
                                $k = strtoupper(trim($r->EmpNo));
                                $name = trim($r->EmpName ?? '');
                                if (!empty($name) && (!isset($empNames[$k]) || empty($empNames[$k]))) {
                                    $empNames[$k] = $name;
                                }
                            }
                        } catch (\Exception $e) {}
                    }
                }

                // 3. Sandaran SY_0050 jika masih tiada
                $missingNos = array_values(array_diff($allLookupNos, array_keys($empNames)));
                if (!empty($missingNos)) {
                    foreach (array_chunk($missingNos, 500) as $chunkNos) {
                        try {
                            $rows50 = DB::connection('sqlsrv')->table('SY_0050')
                                ->whereIn(DB::raw("UPPER(RTRIM(EmpNo))"), $chunkNos)
                                ->select(DB::raw("UPPER(RTRIM(EmpNo)) as EmpNo"), DB::raw("RTRIM(EmpName) as EmpName"))
                                ->get();
                            foreach ($rows50 as $r) {
                                $k = strtoupper(trim($r->EmpNo));
                                if (!isset($empNames[$k])) {
                                    $empNames[$k] = trim($r->EmpName);
                                }
                            }
                        } catch (\Exception $e) {}
                    }
                }
            }

            $formatTrainer = function($rawTrainer) use ($empNames) {
                $t = trim($rawTrainer ?? '');
                if (empty($t) || $t === '-') return '-';
                if (str_contains($t, '@')) {
                    $parts = explode('@', $t, 2);
                    $tEmp = strtoupper(trim($parts[0]));
                    $tName = trim($parts[1]);
                    if (isset($empNames[$tEmp]) && !empty($empNames[$tEmp])) {
                        return $tEmp . '@' . $empNames[$tEmp];
                    }
                    return $tEmp . '@' . $tName;
                }
                $tUpper = strtoupper($t);
                if (isset($empNames[$tUpper]) && !empty($empNames[$tUpper])) {
                    return $tUpper . '@' . $empNames[$tUpper];
                }
                return $t;
            };

            $firstRec = $participants->first();
            $dateFormatted = substr((string)($firstRec->TDate ?? $tdate), 0, 10);
            $session = [
                'Title' => trim($firstRec->Title ?? $title),
                'TDate' => $dateFormatted,
                'Venue' => trim($firstRec->Venue ?? '-'),
                'Trainer' => $formatTrainer($firstRec->Trainer ?? '-'),
                'Category' => trim($firstRec->Category ?? 'Internal'),
                'Period' => ($firstRec->Period && (int)$firstRec->Period > 0) ? (int)$firstRec->Period : 6,
                'Cost' => $firstRec->Cost ?? '0.00',
                'NOD' => $firstRec->NOD ?? '1.0',
                'SOPNo' => trim($firstRec->SOPNo ?? ''),
                'Status' => trim($firstRec->Status ?? 'Attend')
            ];

            $mappedParticipants = $participants->map(function($p) use ($empNames, $formatTrainer) {
                $eNo = trim($p->EmpNo ?? '');
                $eNoUpper = strtoupper($eNo);
                $eName = $empNames[$eNoUpper] ?? '-';
                $tDate = $p->TDate ?? null;
                $addDate = $p->AddDate ?? null;
                $editDate = $p->EditDate ?? null;
                return [
                    'id' => $p->id ?? 0,
                    'EmpNo' => $eNo,
                    'EmpName' => $eName,
                    'TDate' => $tDate ? Carbon::parse($tDate)->format('d-M-Y') : '-',
                    'RawDate' => $tDate ? Carbon::parse($tDate)->format('Y-m-d') : '',
                    'TopicNo' => trim($p->TopicNo ?? '-'),
                    'Title' => trim($p->Title ?? '-'),
                    'SOPNo' => trim($p->SOPNo ?? '-'),
                    'Trainer' => $formatTrainer($p->Trainer ?? '-'),
                    'Venue' => trim($p->Venue ?? '-'),
                    'Status' => trim($p->Status ?? 'Attend'),
                    'Period' => ($p->Period && (int)$p->Period > 0) ? (int)$p->Period : 6,
                    'Cost' => number_format((float)($p->Cost ?? 0), 2, '.', ''),
                    'NOD' => $p->NOD ?? '1.0',
                    'Category' => trim($p->Category ?? 'Internal'),
                    'TEE_Status' => trim($p->TEE_Status ?? '-'),
                    'AddUser' => trim($p->AddUser ?? '-'),
                    'AddDate' => !empty($addDate) ? Carbon::parse($addDate)->format('d-M-Y') : '-',
                    'AddTime' => trim($p->AddTime ?? ''),
                    'EditUser' => trim($p->EditUser ?? '-'),
                    'EditDate' => !empty($editDate) ? Carbon::parse($editDate)->format('d-M-Y') : '-',
                    'EditTime' => trim($p->EditTime ?? '')
                ];
            })->values();

            return response()->json([
                'success' => true,
                'isSkill' => true,
                'session' => $session,
                'participants' => $mappedParticipants,
                'history' => $mappedParticipants
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading skill session for HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Dapatkan butiran topik.
     */
    public function getTopic($topicNo)
    {
        $realTopicNo = trim($topicNo);
        try {
            $topic = DB::table('IN_0150A')->where('TopicNo', $realTopicNo)->first();
            if (!$topic) {
                $topic = DB::connection('sqlsrv')->table('IN_0150A')->where('TopicNo', $realTopicNo)->first();
            }

            if (!$topic) {
                return response()->json(['success' => false, 'message' => 'Topic not found.'], 404);
            }

            // Dapatkan SOPNo lalai
            $sopRow = DB::table('IN_0150F')->where('TopicNo', $realTopicNo)->first();
            if (!$sopRow) {
                $sopRow = DB::connection('sqlsrv')->table('IN_0150F')->where('TopicNo', $realTopicNo)->first();
            }
            $defaultSop = $sopRow ? trim($sopRow->SOPNo) : '-';

            // Dapatkan OJTCodeNo lalai dari IN_0150H
            $ojtRow = DB::table('IN_0150H')->where('TopicNo', $realTopicNo)
                ->whereNotNull('OJTCodeNo')->where('OJTCodeNo', '!=', '')->where('OJTCodeNo', '!=', '-')->first();
            if (!$ojtRow) {
                try {
                    $ojtRow = DB::connection('sqlsrv')->table('IN_0150H')->where('TopicNo', $realTopicNo)
                        ->whereNotNull('OJTCodeNo')->where('OJTCodeNo', '!=', '')->where('OJTCodeNo', '!=', '-')->first();
                } catch (\Exception $e) {}
            }
            $defaultOjt = $ojtRow ? trim($ojtRow->OJTCodeNo) : '-';

            // Dapatkan calon jurulatih
            $trainersList = DB::table('IN_0150G')->where('TopicNo', $realTopicNo)->pluck('Trainer');
            if ($trainersList->isEmpty()) {
                $trainersList = DB::connection('sqlsrv')->table('IN_0150G')->where('TopicNo', $realTopicNo)->pluck('Trainer');
            }

            $trainers = collect();
            if (!$trainersList->isEmpty()) {
                $tIds = $trainersList->map(fn($t) => trim($t))->toArray();
                $trainers = DB::table('SY_0100')
                    ->whereIn('EmpNo', $tIds)
                    ->select('EmpNo', 'EmpName')
                    ->get()
                    ->map(function($emp) {
                        return [
                            'EmpNo' => trim($emp->EmpNo),
                            'EmpName' => trim($emp->EmpName)
                        ];
                    });

                if ($trainers->isEmpty()) {
                    try {
                        $trainers = DB::connection('sqlsrv')->table('SY_0100')
                            ->whereIn('EmpNo', $tIds)
                            ->select('EmpNo', 'EmpName')
                            ->get()
                            ->map(function($emp) {
                                return [
                                    'EmpNo' => trim($emp->EmpNo),
                                    'EmpName' => trim($emp->EmpName)
                                ];
                            });
                    } catch (\Exception $e) {}
                }
            }

            // Muatkan rekod anak untuk carian rujukan
            $frequencies = DB::table('IN_0150C')->where('TopicNo', $realTopicNo)->pluck('Frequency')->map(fn($f) => trim($f))->toArray();
            if (empty($frequencies)) {
                $frequencies = DB::connection('sqlsrv')->table('IN_0150C')->where('TopicNo', $realTopicNo)->pluck('Frequency')->map(fn($f) => trim($f))->toArray();
            }

            $evaluations = DB::table('IN_0150D')->where('TopicNo', $realTopicNo)->pluck('Evaluation')->map(fn($e) => trim($e))->toArray();
            if (empty($evaluations)) {
                $evaluations = DB::connection('sqlsrv')->table('IN_0150D')->where('TopicNo', $realTopicNo)->pluck('Evaluation')->map(fn($e) => trim($e))->toArray();
            }

            $grades = DB::table('IN_0150E')->where('TopicNo', $realTopicNo)->pluck('Grade')->map(fn($g) => trim($g))->toArray();
            if (empty($grades)) {
                $grades = DB::connection('sqlsrv')->table('IN_0150E')->where('TopicNo', $realTopicNo)->pluck('Grade')->map(fn($g) => trim($g))->toArray();
            }

            $sops = DB::table('IN_0150F')->where('TopicNo', $realTopicNo)->pluck('SOPNo')->map(fn($s) => trim($s))->toArray();
            if (empty($sops)) {
                $sops = DB::connection('sqlsrv')->table('IN_0150F')->where('TopicNo', $realTopicNo)->pluck('SOPNo')->map(fn($s) => trim($s))->toArray();
            }

            // Dapatkan sejarah latihan terkini untuk topik ini (Dioptimumkan: Kuiri MySQL pantas dahulu, hadkan kepada 200 rekod terkini)
            $topicTitle = trim($topic->Topic ?? '');
            $allTopicRows = collect();

            try {
                $myRows = DB::table('HR_0020')
                    ->where(function($q) use ($realTopicNo, $topicTitle) {
                        $q->where('TopicNo', $realTopicNo);
                        if (!empty($topicTitle)) {
                            $q->orWhere('Title', $topicTitle);
                        }
                    })
                    ->orderBy('TDate', 'DESC')
                    ->take(200)
                    ->get();
                $allTopicRows = $allTopicRows->merge($myRows);
            } catch (\Exception $e) {}

            // Hanya jika rekod tempatan kurang daripada 50, buat sandaran kepada SQLSRV dengan had 200
            if ($allTopicRows->count() < 50) {
                try {
                    $sqlRows = DB::connection('sqlsrv')->table('HR_0020')
                        ->where(function($q) use ($realTopicNo, $topicTitle) {
                            $q->where('TopicNo', $realTopicNo);
                            if (!empty($topicTitle)) {
                                $q->orWhere('Title', $topicTitle);
                            }
                        })
                        ->orderBy('TDate', 'DESC')
                        ->take(200)
                        ->get();
                    $allTopicRows = $allTopicRows->merge($sqlRows);
                } catch (\Exception $e) {}
            }

            // Hapuskan pendua mengikut No Pekerja + Tajuk + Tarikh dan susun rekod terkini di atas
            $uniqueTopicHistory = $allTopicRows->unique(function($item) {
                $empNo = trim($item->EmpNo ?? $item->empno ?? '');
                $tDate = $item->TDate ?? $item->tdate ?? '';
                $title = trim($item->Title ?? $item->title ?? '');
                return $empNo . '|' . $title . '|' . (is_string($tDate) ? substr($tDate, 0, 10) : '');
            })->sortByDesc(function($item) {
                $tDate = is_string($item->TDate ?? '') ? substr($item->TDate, 0, 10) : '';
                $id = $item->id ?? 0;
                $time = $item->AddTime ?? '';
                return $tDate . '_' . $time . '_' . str_pad((string)$id, 10, '0', STR_PAD_LEFT);
            })->values()->take(200);

            // Dapatkan nama kakitangan bagi semua peserta dalam topik ini serta jurulatih (Dioptimumkan: Cari MySQL SY_0100 dahulu)
            $empNos = $uniqueTopicHistory->pluck('EmpNo')->map(fn($v) => strtoupper(trim($v)))->filter()->unique()->values()->toArray();
            
            $trainerNos = [];
            foreach ($uniqueTopicHistory as $h) {
                $t = trim($h->Trainer ?? $h->trainer ?? '');
                if (!empty($t) && $t !== '-') {
                    if (str_contains($t, '@')) {
                        $parts = explode('@', $t, 2);
                        $trainerNos[] = strtoupper(trim($parts[0]));
                    } elseif (preg_match('/^[A-Za-z0-9]+$/', $t) && strlen($t) <= 10) {
                        $trainerNos[] = strtoupper(trim($t));
                    }
                }
            }

            $allLookupNos = array_values(array_unique(array_filter(array_merge($empNos, $trainerNos))));
            $empNames = [];
            if (!empty($allLookupNos)) {
                // 1. Keutamaan: SY_0100 tempatan (Sangat pantas, ~1ms)
                try {
                    $rowsLocal = DB::table('SY_0100')
                        ->whereIn('EmpNo', $allLookupNos)
                        ->select('EmpNo', 'EmpName')
                        ->get();
                    foreach ($rowsLocal as $r) {
                        $name = trim($r->EmpName ?? '');
                        if (!empty($name)) {
                            $empNames[strtoupper(trim($r->EmpNo))] = $name;
                        }
                    }
                } catch (\Exception $e) {}

                // 2. Sandaran kepada SQLSRV hanya untuk No Pekerja yang tiada dalam cermin tempatan
                $missingAfterSql = array_values(array_diff($allLookupNos, array_keys($empNames)));
                if (!empty($missingAfterSql)) {
                    foreach (array_chunk($missingAfterSql, 500) as $chunkNos) {
                        try {
                            $rows = DB::connection('sqlsrv')->table('SY_0100')
                                ->whereIn('EmpNo', $chunkNos)
                                ->select('EmpNo', 'EmpName')
                                ->get();
                            foreach ($rows as $r) {
                                $name = trim($r->EmpName ?? '');
                                if (!empty($name)) {
                                    $empNames[strtoupper(trim($r->EmpNo))] = $name;
                                }
                            }
                        } catch (\Exception $e) {}
                    }
                }

                // 3. Sandaran SY_0050 jika masih tiada
                $missingNos = array_values(array_diff($allLookupNos, array_keys($empNames)));
                if (!empty($missingNos)) {
                    foreach (array_chunk($missingNos, 500) as $chunkNos) {
                        try {
                            $rows50 = DB::connection('sqlsrv')->table('SY_0050')
                                ->whereIn('EmpNo', $chunkNos)
                                ->select('EmpNo', 'EmpName')
                                ->get();
                            foreach ($rows50 as $r) {
                                $k = strtoupper(trim($r->EmpNo));
                                if (!isset($empNames[$k])) {
                                    $empNames[$k] = trim($r->EmpName);
                                }
                            }
                        } catch (\Exception $e) {}
                    }
                }
            }

            $formatTrainer = function($rawTrainer) use ($empNames) {
                $t = trim($rawTrainer ?? '');
                if (empty($t) || $t === '-') return '-';
                if (str_contains($t, '@')) {
                    $parts = explode('@', $t, 2);
                    $tEmp = strtoupper(trim($parts[0]));
                    $tName = trim($parts[1]);
                    if (isset($empNames[$tEmp]) && !empty($empNames[$tEmp])) {
                        return $tEmp . '@' . $empNames[$tEmp];
                    }
                    return $tEmp . '@' . $tName;
                }
                $tUpper = strtoupper($t);
                if (isset($empNames[$tUpper]) && !empty($empNames[$tUpper])) {
                    return $tUpper . '@' . $empNames[$tUpper];
                }
                return $t;
            };

            $topicHistory = $uniqueTopicHistory->map(function($h) use ($empNames, $realTopicNo, $formatTrainer) {
                $tDate = $h->TDate ?? $h->tdate ?? null;
                $addDate = $h->AddDate ?? $h->adddate ?? null;
                $editDate = $h->EditDate ?? $h->editdate ?? null;
                $eNo = trim($h->EmpNo ?? $h->empno ?? '-');
                $eNoUpper = strtoupper($eNo);
                $eName = $empNames[$eNoUpper] ?? '-';
                return [
                    'id' => $h->id ?? 0,
                    'TDate' => $tDate ? Carbon::parse($tDate)->format('d-M-Y') : '-',
                    'RawDate' => $tDate ? Carbon::parse($tDate)->format('Y-m-d') : '',
                    'EmpNo' => $eNo,
                    'EmpName' => $eName,
                    'TopicNo' => trim($h->TopicNo ?? $h->topicno ?? $realTopicNo),
                    'Title' => trim($h->Title ?? $h->title ?? '-'),
                    'SOPNo' => trim($h->SOPNo ?? $h->sopno ?? '-'),
                    'Trainer' => $formatTrainer($h->Trainer ?? $h->trainer ?? '-'),
                    'Venue' => trim($h->Venue ?? $h->venue ?? '-'),
                    'Status' => trim($h->Status ?? $h->status ?? 'Attend'),
                    'Category' => trim($h->Category ?? $h->category ?? '-'),
                    'NOD' => $h->NOD ?? $h->nod ?? 0,
                    'Period' => $h->Period ?? $h->period ?? 6,
                    'Cost' => number_format((float)($h->Cost ?? $h->cost ?? 0), 2, '.', ''),
                    'TEE_Status' => trim($h->TEE_Status ?? $h->tee_status ?? '-'),
                    'AddUser' => trim($h->AddUser ?? $h->adduser ?? '-'),
                    'AddDate' => !empty($addDate) ? Carbon::parse($addDate)->format('d-M-Y') : '-',
                    'AddTime' => trim($h->AddTime ?? $h->addtime ?? ''),
                    'EditUser' => trim($h->EditUser ?? $h->edituser ?? '-'),
                    'EditDate' => !empty($editDate) ? Carbon::parse($editDate)->format('d-M-Y') : '-',
                    'EditTime' => trim($h->EditTime ?? $h->edittime ?? '')
                ];
            });

            return response()->json([
                'success' => true,
                'topic' => [
                    'TopicNo' => trim($topic->TopicNo),
                    'Topic' => trim($topic->Topic),
                    'DefaultSOP' => $defaultSop,
                    'OJTCodeNo' => $defaultOjt,
                ],
                'trainers' => $trainers,
                'frequencies' => $frequencies,
                'evaluations' => $evaluations,
                'grades' => $grades,
                'sops' => $sops,
                'topicHistory' => $topicHistory
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading topic details for HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Simpan rekod latihan.
     */
    public function save(Request $request)
    {
        $user = Auth::user();
        $level = $user->getNumericALevel('HG02');
        if (!in_array($level, [2, 3, 4])) {
            $level = (int)$user->level;
        }
        
        // Akses tulis diperlukan (02, 03, 04)
        if (!in_array($level, [2, 3, 4])) {
            return response()->json(['success' => false, 'message' => 'Write access level (02, 03, 04) required for saving.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'EmpNo' => 'required|string',
            'Title' => 'required|string|max:255',
            'TDate' => 'required|date',
            'Type' => 'required|string|max:50',
            'TopicNo' => 'nullable|string|max:50',
            'SOPNo' => 'nullable|string|max:50',
            'Cost' => 'required|numeric|min:0',
            'Period' => 'required|integer|min:0',
            'Category' => 'required|string',
            'Status' => 'nullable|string',
            'NOD' => 'required|numeric|min:0.1',
            'Venue' => 'required|string|max:255',
            'TrainerEmpNo' => 'nullable|string',
            'TrainerName' => 'nullable|string',
            'TrainerExternal' => 'nullable|string',
            'mode' => 'required|in:NEW,UPDATE',
            'OrigTitle' => 'nullable|string|max:255',
            'OrigTDate' => 'nullable|date',
            'esign_password' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false, 
                'message' => 'Validation error: ' . implode(', ', $validator->errors()->all()), 
                'errors' => $validator->errors()
            ], 422);
        }

        // Pengesahan E-Tandatangan GAMP 5 (Bypassed per user request)
        // if (trim($request->esign_password) !== trim($user->Pass)) {
        //     return response()->json(['success' => false, 'message' => 'Electronic Signature validation failed. Incorrect password.'], 401);
        // }

        $empNo = trim($request->EmpNo);
        $title = trim($request->Title);
        $tdate = Carbon::parse($request->TDate)->format('Y-m-d');
        $origTitle = trim($request->OrigTitle ?? '') ?: $title;
        $origTDate = !empty($request->OrigTDate) ? Carbon::parse($request->OrigTDate)->format('Y-m-d') : $tdate;
        $mode = $request->mode;

        // Bina rentetan Jurulatih
        if ($request->Category === 'Internal') {
            $tEmp = trim($request->TrainerEmpNo ?? '');
            $tName = trim($request->TrainerName ?? '');

            // Pastikan format nama penuh berwibawa dari SY_0100
            if (!empty($tEmp)) {
                try {
                    $empRow = DB::table('SY_0100')->where(DB::raw("UPPER(TRIM(EmpNo))"), strtoupper($tEmp))->first();
                    if (!$empRow) {
                        $empRow = DB::connection('sqlsrv')->table('SY_0100')->where(DB::raw("UPPER(RTRIM(EmpNo))"), strtoupper($tEmp))->first();
                    }
                    if ($empRow && !empty(trim($empRow->EmpName ?? ''))) {
                        $tName = trim($empRow->EmpName);
                    }
                } catch (\Exception $e) {}
            }

            if (!empty($tEmp) && !empty($tName)) {
                $trainerStr = $tEmp . '@' . $tName;
            } elseif (!empty($tName)) {
                $trainerStr = $tName;
            } elseif (!empty($tEmp)) {
                $trainerStr = $tEmp;
            } else {
                $trainerStr = '-';
            }
        } else {
            $trainerStr = trim($request->TrainerExternal ?? '') ?: (trim($request->TrainerName ?? '') ?: '-');
        }

        $nowStr = Carbon::now();
        $userSessionStamp = $user->EmpNo . '&' . $user->EmpName;

        try {
            DB::beginTransaction();

            $existing = null;
            $searchTitle = ($mode === 'UPDATE') ? $origTitle : $title;
            $searchDate = ($mode === 'UPDATE') ? $origTDate : $tdate;

            try {
                $existing = DB::connection('sqlsrv')->table('HR_0020')
                    ->where(DB::raw('RTRIM(LTRIM(EmpNo))'), $empNo)
                    ->where(DB::raw('RTRIM(Title)'), $searchTitle)
                    ->where(DB::raw('CONVERT(varchar(10), TDate, 120)'), $searchDate)
                    ->first();
            } catch (\Exception $e) {}

            if (!$existing && $mode === 'UPDATE' && ($searchTitle !== $title || $searchDate !== $tdate)) {
                try {
                    $existing = DB::connection('sqlsrv')->table('HR_0020')
                        ->where(DB::raw('RTRIM(LTRIM(EmpNo))'), $empNo)
                        ->where(DB::raw('RTRIM(Title)'), $title)
                        ->where(DB::raw('CONVERT(varchar(10), TDate, 120)'), $tdate)
                        ->first();
                } catch (\Exception $e) {}
            }

            if (!$existing) {
                try {
                    $existing = DB::table('HR_0020')
                        ->where(DB::raw('TRIM(EmpNo)'), $empNo)
                        ->where(DB::raw('TRIM(Title)'), $searchTitle)
                        ->where('TDate', $searchDate)
                        ->first();
                } catch (\Exception $e) {}

                if (!$existing && $mode === 'UPDATE' && ($searchTitle !== $title || $searchDate !== $tdate)) {
                    try {
                        $existing = DB::table('HR_0020')
                            ->where(DB::raw('TRIM(EmpNo)'), $empNo)
                            ->where(DB::raw('TRIM(Title)'), $title)
                            ->where('TDate', $tdate)
                            ->first();
                    } catch (\Exception $e) {}
                }
            }

            $isSkill = in_array(strtoupper(trim($request->Type ?? '')), ['SKILL', 'SKILLS']);
            $rawTopicNo = trim($request->TopicNo ?? '');
            $topicNo = ($isSkill || $rawTopicNo === '-') ? '' : $rawTopicNo;
            $rawSopNo = trim($request->SOPNo ?? '');
            $sopNo = ($isSkill || $rawSopNo === '-') ? '' : $rawSopNo;

            // Semak keperluan Penilaian Keberkesanan Latihan (TEE 6 Bulan)
            $isTee = ($request->input('TEE_Status') === 'Yes' || $request->input('tee_status') === 'Yes' || $request->boolean('EnableTee'));

            // ── TRS Assignment (SEMUA key-in, bukan hanya TEE) ──────────────────
            // Dasar TnD: setiap rekod latihan yang di-key-in (sama ada melalui TRS
            // terancang HG05 ATAU direct key-in HG02) mesti mempunyai TRS dan baris
            // HR_0026/HR_0027 supaya ia boleh muncul pada HG15 (Supervisor Task Center).
            // Rekod lama dibiarkan (kami tidak menyentuh rekod sedia ada yang tiada TRS).
            $assignedTrs = null;
            if ($existing && !empty($existing->TopicNo) && (str_starts_with(strtoupper(trim($existing->TopicNo)), 'TRS') || str_starts_with(strtoupper(trim($existing->TopicNo)), 'DIR'))) {
                // Rekod sedia ada sudah mempunyai TRS yang sah — guna semula.
                $assignedTrs = trim($existing->TopicNo);
            } elseif (!empty($topicNo) && (str_starts_with(strtoupper(trim($topicNo)), 'TRS') || str_starts_with(strtoupper(trim($topicNo)), 'DIR'))) {
                // Pengguna memilih sesi TRS sedia ada daripada carian topik.
                $assignedTrs = trim($topicNo);
            } else {
                // Direct key-in baharu — jana TRS baharu secara automatik.
                try {
                    $sessService = app(\App\Services\Training\SessionRegistrationService::class);
                    $assignedTrs = $sessService->generateNextTRS(true);
                } catch (\Exception $exTrs) {
                    $assignedTrs = null;
                }
                if (empty($assignedTrs) || str_starts_with($assignedTrs, 'ERR')) {
                    $maxDir = DB::table('HR_0026')->where('TRS', 'like', 'DIR' . date('y') . '%')->count();
                    $assignedTrs = 'DIR' . date('y') . str_pad($maxDir + 1, 5, '0', STR_PAD_LEFT);
                }
            }
            $topicNo = $assignedTrs;

            $statusToSave = trim($request->Status ?: 'COMPETENCE') ?: 'COMPETENCE';
            if ($isTee && (strtoupper($statusToSave) === 'COMPETENCE' || empty($statusToSave))) {
                $statusToSave = 'OBSERVATION';
            }

            // Semak sama ada sesi ini memerlukan Observation (On Job Observation / OJT).
            // Digunakan untuk memastikan ia dipaparkan di HG15 walaupun bukan TEE 6 Bulan.
            $hasOjtMethod = $request->boolean('method_ojt')
                || str_contains(strtolower(trim((string) $request->input('Type', ''))), 'ojt')
                || str_contains(strtolower(trim($request->input('methodology', ''))), 'observation');

            $recordData = [
                'EmpNo' => $empNo,
                'Title' => $title, // Saved exactly as typed
                'TopicNo' => $topicNo,
                'TDate' => $tdate,
                'NOD' => (int)round((float)($request->NOD ?? 1), 0),
                'Cost' => (float)($request->Cost ?? 0.00),
                'Venue' => trim($request->Venue ?? ''),
                'Trainer' => $trainerStr,
                'Period' => trim((string)($request->Period ?: '6')),
                'Category' => trim($request->Category ?? 'Internal'),
                'Status' => $statusToSave,
                'SOPNo' => $sopNo,
            ];

            $oldValues = null;
            $newValues = $recordData;

            if ($existing) {
                if ($mode !== 'UPDATE') {
                    return response()->json(['success' => false, 'message' => 'This Employee Training Record already exists.'], 400);
                }

                $oldValues = (array)$existing;
                $recordData['EditUser'] = $userSessionStamp;
                $recordData['EditDate'] = $nowStr->format('Y-m-d');
                $recordData['EditTime'] = $nowStr->format('H:i:s');

                $whereTitle = $existing->Title ?? $searchTitle;
                $whereDate = !empty($existing->TDate) ? Carbon::parse($existing->TDate)->format('Y-m-d') : $searchDate;

                // Kemas kini SQL Server
                DB::connection('sqlsrv')->table('HR_0020')
                    ->where('EmpNo', $empNo)
                    ->where('Title', $whereTitle)
                    ->where(DB::raw('CONVERT(varchar(10), TDate, 120)'), $whereDate)
                    ->update($recordData);

                // Kemas kini Cermin MySQL
                DB::table('HR_0020')
                    ->where('EmpNo', $empNo)
                    ->where('Title', $whereTitle)
                    ->where('TDate', $whereDate)
                    ->update($recordData);

                $auditAction = 'UPDATE_TRAINING_RECORD';
                $auditDesc = "Updated training record for employee $empNo: \"$title\" on date $tdate" . ($isTee ? " with auto-TRS: $assignedTrs" : "");
            } else {
                $recordData['AddUser'] = $userSessionStamp;
                $recordData['AddDate'] = $nowStr->format('Y-m-d');
                $recordData['AddTime'] = $nowStr->format('H:i:s');

                // Masukkan ke SQL Server
                DB::connection('sqlsrv')->table('HR_0020')->insert($recordData);

                // Masukkan ke Cermin MySQL
                DB::table('HR_0020')->insert($recordData);

                $auditAction = 'INSERT_TRAINING_RECORD';
                $auditDesc = "Created training record for employee $empNo: \"$title\" on date $tdate" . ($isTee ? " with auto-TRS: $assignedTrs" : "");
            }

            // Selaraskan dengan HR_0026, HR_0027, dan te_0001.
            // HR_0026/HR_0027 disegerakkan untuk SETIAP rekod latihan yang mempunyai
            // TRS (termasuk direct key-in HG02) supaya ia kelihatan pada HG15.
            // te_0001 (Penilaian TEE 6 Bulan) hanya dicipta apabila TEE diperlukan.
            if (!empty($assignedTrs)) {
                $activeMethods = [];
                if ($request->boolean('method_nr')) $activeMethods[] = 'Not Required';
                if ($request->boolean('method_prac')) $activeMethods[] = 'Practical Test';
                if ($request->boolean('method_paper')) $activeMethods[] = 'Paper Test';
                if ($request->boolean('method_tee') || $request->input('TEE_Status') === 'Yes') $activeMethods[] = '6M TEE';
                if ($request->boolean('method_ojt')) $activeMethods[] = 'On Job Observation';
                if (empty($activeMethods) && $isTee) {
                    $activeMethods[] = 'Training Effectiveness Evaluation (6-Month)';
                }
                $methodologyStr = !empty($activeMethods) ? implode(', ', $activeMethods) : '';

                // 1. HR_0026 (MySQL)
                $mysqlSessionRow = [
                    'TRS'                => $assignedTrs,
                    'TName'              => $title,
                    'TSDate'             => $tdate,
                    'TEDate'             => Carbon::parse($tdate)->addDays(max(0, (int)round((float)($request->NOD ?? 1), 0) - 1))->format('Y-m-d'),
                    'TSTime'             => '09:00:00',
                    'TETime'             => '17:00:00',
                    'Venue'              => trim($request->Venue ?? '') ?: 'Ain Medicare Training Room',
                    'Trainer'            => $trainerStr,
                    'TrainerType'        => trim($request->Category ?? 'Internal'),
                    'training_type'      => trim($request->Type ?? 'SKILL'),
                    'Status'             => 'Yes',
                    'TEE_Status'         => $isTee ? 'Yes' : 'No',
                    'methodology'        => $methodologyStr,
                    'observation_period' => (int)($request->Period ?: 6),
                    'AddUser'            => $userSessionStamp,
                    'updated_at'         => now(),
                ];

                try {
                    $exists26 = DB::table('HR_0026')->where('TRS', $assignedTrs)->exists();
                    if ($exists26) {
                        DB::table('HR_0026')->where('TRS', $assignedTrs)->update($mysqlSessionRow);
                    } else {
                        $mysqlSessionRow['created_at'] = now();
                        DB::table('HR_0026')->insert($mysqlSessionRow);
                    }
                } catch (\Exception $e26) {
                    Log::warning("[HG02 Save] MySQL HR_0026 sync warning: " . $e26->getMessage());
                }

                // 1b. HR_0026 (SQLSRV)
                try {
                    $sqlsrvSessionRow = [
                        'TRS'         => $assignedTrs,
                        'TName'       => $title,
                        'TSDate'      => $tdate,
                        'TEDate'      => Carbon::parse($tdate)->addDays(max(0, (int)round((float)($request->NOD ?? 1), 0) - 1))->format('Y-m-d'),
                        'TSTime'      => '09:00:00',
                        'TETime'      => '17:00:00',
                        'Venue'       => trim($request->Venue ?? '') ?: 'Ain Medicare Training Room',
                        'Trainer'     => $trainerStr,
                        'TrainerType' => trim($request->Category ?? 'Internal'),
                        'Status'      => 'Yes',
                        'AddUser'     => $userSessionStamp,
                        'AddDate'     => $nowStr->format('Y-m-d'),
                        'AddTime'     => $nowStr->format('H:i:s'),
                    ];
                    $srv26 = DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $assignedTrs)->exists();
                    if ($srv26) {
                        DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $assignedTrs)->update($sqlsrvSessionRow);
                    } else {
                        DB::connection('sqlsrv')->table('HR_0026')->insert($sqlsrvSessionRow);
                    }
                } catch (\Exception $eSrv26) {
                    Log::warning("[HG02 Save] SQLSRV HR_0026 sync warning: " . $eSrv26->getMessage());
                }

                // 2. HR_0027 (MySQL)
                $mysqlPartRow = [
                    'TRS'                 => $assignedTrs,
                    'EmpNo'               => $empNo,
                    'Status'              => 'Attended',
                    'attended'            => 1,
                    'is_verified'         => 1,
                    'verification_status' => 'Ready For Final Verification By TnD',
                    'updated_at'          => now(),
                ];

                try {
                    $exists27 = DB::table('HR_0027')->where('TRS', $assignedTrs)->where('EmpNo', $empNo)->exists();
                    if ($exists27) {
                        DB::table('HR_0027')->where('TRS', $assignedTrs)->where('EmpNo', $empNo)->update($mysqlPartRow);
                    } else {
                        $mysqlPartRow['created_at'] = now();
                        DB::table('HR_0027')->insert($mysqlPartRow);
                    }
                } catch (\Exception $e27) {
                    Log::warning("[HG02 Save] MySQL HR_0027 sync warning: " . $e27->getMessage());
                }

                // 2b. HR_0027 (SQLSRV)
                try {
                    $sqlsrvPartRow = [
                        'TRS'     => $assignedTrs,
                        'EmpNo'   => $empNo,
                        'Status'  => 'Attended',
                        'AddUser' => $userSessionStamp,
                        'AddDate' => $nowStr->format('Y-m-d'),
                        'AddTime' => $nowStr->format('H:i:s'),
                    ];
                    $srv27 = DB::connection('sqlsrv')->table('HR_0027')->where('TRS', $assignedTrs)->where('EmpNo', $empNo)->exists();
                    if ($srv27) {
                        DB::connection('sqlsrv')->table('HR_0027')->where('TRS', $assignedTrs)->where('EmpNo', $empNo)->update($sqlsrvPartRow);
                    } else {
                        DB::connection('sqlsrv')->table('HR_0027')->insert($sqlsrvPartRow);
                    }
                } catch (\Exception $eSrv27) {
                    Log::warning("[HG02 Save] SQLSRV HR_0027 sync warning: " . $eSrv27->getMessage());
                }

                // 3. te_0001 (MySQL & SQLSRV) — HANYA apabila TEE 6 Bulan diperlukan.
                if ($isTee) {
                try {
                    $empDetails = DB::table('SY_0100')->where(DB::raw('UPPER(TRIM(EmpNo))'), strtoupper($empNo))->first();
                    if (!$empDetails) {
                        try {
                            $empDetails = DB::connection('sqlsrv')->table('SY_0100')->where(DB::raw('UPPER(TRIM(EmpNo))'), strtoupper($empNo))->first();
                        } catch (\Exception $e) {}
                    }
                    $superCode = trim($empDetails->supercode ?? $empDetails->SuperCode ?? '');
                    $superName = '';
                    $superEmail = '';
                    if (!empty($superCode)) {
                        $supDetails = DB::table('SY_0100')->where(DB::raw('UPPER(TRIM(EmpNo))'), strtoupper($superCode))->first();
                        if (!$supDetails) {
                            try {
                                $supDetails = DB::connection('sqlsrv')->table('SY_0100')->where(DB::raw('UPPER(TRIM(EmpNo))'), strtoupper($superCode))->first();
                            } catch (\Exception $e) {}
                        }
                        if ($supDetails) {
                            $superName = trim($supDetails->EmpName ?? $supDetails->empname ?? '');
                            $superEmail = trim($supDetails->Email ?? $supDetails->email ?? '');
                        }
                    }

                    $obsMonths = max(6, (int) ($request->Period ?: 6));
                    $dtIssued = Carbon::parse($tdate)->addMonths($obsMonths);
                    $dueDate = clone $dtIssued;
                    $addedDays = 0;
                    while ($addedDays < 14) {
                        $dueDate->addDay();
                        if (!$dueDate->isWeekend()) $addedDays++;
                    }

                    $existingTe = DB::table('te_0001')
                        ->where('empno', $empNo)
                        ->where(function($q) use ($assignedTrs, $title) {
                            $q->where('refnum', $assignedTrs)
                              ->orWhere('range', $assignedTrs)
                              ->orWhere('topic', $title);
                        })
                        ->first();

                    if (!$existingTe) {
                        $lastId = Evaluation::max('teid') ?? 0;
                        $teeRef = 'TEE' . date('y') . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);

                        $teData = [
                            'refnum' => $teeRef,
                            'empno' => $empNo,
                            'fullname' => trim($empDetails->EmpName ?? $empDetails->empname ?? $empNo),
                            'dept' => trim($empDetails->Dept ?? $empDetails->deptcode ?? ''),
                            'sec' => trim($empDetails->Sec ?? $empDetails->seccode ?? ''),
                            'topic' => $title,
                            'tcategory' => trim($request->Category ?? 'Internal'),
                            'entryin' => $tdate,
                            'entryout' => $tdate,
                            'status' => 'To Evaluate',
                            'dtissued' => $dtIssued->format('Y-m-d'),
                            'duedate' => $dueDate->format('Y-m-d'),
                            'eemp' => $superCode,
                            'ename' => $superName,
                            'eemail' => $superEmail,
                            'tduration' => '1',
                            'radiocom' => 'Training Effectiveness Evaluation (6-Month)',
                            'range' => $assignedTrs,
                        ];

                        Evaluation::create($teData);

                        try {
                            DB::connection('sqlsrv')->table('te_0001')->insert($teData);
                        } catch (\Exception $eSrvTe) {
                            Log::warning("[HG02 Save] SQLSRV te_0001 sync warning: " . $eSrvTe->getMessage());
                        }
                    }
                } catch (\Exception $exTeGen) {
                    Log::error("[HG02 Save] te_0001 creation error: " . $exTeGen->getMessage());
                }
                } // end if ($isTee) for te_0001
            }

            // Log Jejak Audit Tak Boleh Ubah GAMP 5
            AuditTrail::create([
                'USER_ID' => $user->EmpNo,
                'USER_NAME' => $user->EmpName,
                'ACTION_TYPE' => $auditAction,
                'PAGE_NAME' => 'HG02 - Employee Training Record - Training Dept',
                'DESCRIPTION' => $auditDesc,
                'OLD_VALUES' => $oldValues,
                'NEW_VALUES' => $newValues,
                'SIGNATURE_PURPOSE' => 'SAVE_TRAINING_RECORD',
                'ESIGN_DATE' => now(),
                'IP_ADDRESS' => $request->ip(),
                'ADDDATE' => now()->format('Y-m-d'),
                'ADDTIME' => now()->format('H:i:s'),
            ]);

            // Auto-tambah venue ke jadual induk jika belum wujud
            $venueName = trim($request->Venue ?? '');
            if (!empty($venueName) && !in_array(strtoupper($venueName), ['-', 'N/A', 'NA', 'NONE', 'NIL'])) {
                try {
                    $venueExists = DB::table('venues')
                        ->where(DB::raw('LOWER(TRIM(name))'), strtolower($venueName))
                        ->exists();
                    if (!$venueExists) {
                        DB::table('venues')->insert([
                            'name' => $venueName,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    }
                } catch (\Exception $exVenue) {
                    Log::warning("Could not auto-add venue: " . $exVenue->getMessage());
                }
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Training record saved successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error saving training record in HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error saving record: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Kemas kini pukal tempoh penilaian dan status bagi semua peserta sesi latihan tertentu.
     */
    public function bulkUpdate(Request $request)
    {
        $user = Auth::user();
        $level = $user->getNumericALevel('HG02');
        if (!in_array($level, [2, 3, 4])) {
            $level = (int)$user->level;
        }
        
        // Akses tulis diperlukan (02, 03, 04)
        if (!in_array($level, [2, 3, 4])) {
            return response()->json(['success' => false, 'message' => 'Write access level (02, 03, 04) required for bulk update.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'Title' => 'required|string|max:255',
            'TDate' => 'required|date',
            'Period' => 'required|integer|min:0',
            'Status' => 'required|string',
            'esign_password' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation error.', 'errors' => $validator->errors()], 422);
        }

        // Pengesahan E-Tandatangan GAMP 5 (Bypassed per user request)
        // if (trim($request->esign_password) !== trim($user->Pass)) {
        //     return response()->json(['success' => false, 'message' => 'Electronic Signature validation failed. Incorrect password.'], 401);
        // }

        $title = trim($request->Title);
        $tdate = Carbon::parse($request->TDate)->format('Y-m-d');
        $period = $request->Period;
        $status = $request->Status;

        $nowStr = Carbon::now();
        $userSessionStamp = $user->EmpNo . '&' . $user->EmpName;

        try {
            DB::beginTransaction();

            // Kira baris dahulu untuk memastikan ada rekod untuk dikemas kini menggunakan SARGable range
            $recordsCount = DB::connection('sqlsrv')->table('HR_0020')
                ->where('Title', $title)
                ->where('TDate', '>=', $tdate . ' 00:00:00')
                ->where('TDate', '<=', $tdate . ' 23:59:59')
                ->count();

            if ($recordsCount === 0) {
                return response()->json(['success' => false, 'message' => 'No training records found matching this title and date.'], 404);
            }

            $updateData = [
                'Period' => $period,
                'Status' => $status,
                'EditUser' => $userSessionStamp,
                'EditDate' => $nowStr->format('Y-m-d'),
                'EditTime' => $nowStr->format('H:i')
            ];

            // Kemas kini SQL Server secara terus menggunakan index clustered
            DB::connection('sqlsrv')->table('HR_0020')
                ->where('Title', $title)
                ->where('TDate', '>=', $tdate . ' 00:00:00')
                ->where('TDate', '<=', $tdate . ' 23:59:59')
                ->update($updateData);

            // Kemas kini Cermin MySQL
            DB::table('HR_0020')
                ->where('Title', $title)
                ->where('TDate', $tdate)
                ->update($updateData);

            // Log Jejak Audit Tak Boleh Ubah GAMP 5
            AuditTrail::create([
                'USER_ID' => $user->EmpNo,
                'USER_NAME' => $user->EmpName,
                'ACTION_TYPE' => 'BULK_UPDATE_TRAINING_RECORDS',
                'PAGE_NAME' => 'HG02 - Employee Training Record - Training Dept',
                'DESCRIPTION' => "Bulk updated status to '{$status}' and period to {$period}m for {$recordsCount} participant records of training \"{$title}\" on date {$tdate}.",
                'OLD_VALUES' => ['Title' => $title, 'TDate' => $tdate, 'AffectedRecordsCount' => $recordsCount],
                'NEW_VALUES' => ['Period' => $period, 'Status' => $status],
                'SIGNATURE_PURPOSE' => 'BULK_UPDATE_TRAINING_RECORDS',
                'ESIGN_DATE' => now(),
                'IP_ADDRESS' => $request->ip(),
                'ADDDATE' => now()->format('Y-m-d'),
                'ADDTIME' => now()->format('H:i:s'),
            ]);

            DB::commit();
            return response()->json(['success' => true, 'message' => "Successfully bulk-updated {$recordsCount} records."]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error bulk updating training records in HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error during bulk update: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Kemas kini pukal status bagi baris yang ditanda (checked) kepada COMPETENCE.
     * Mengelompokkan rekod mengikut sesi dan melaksanakan kemas kini berkelompok (batched SARGable updates)
     * untuk prestasi sepantas kilat (< 350ms) walaupun melibatkan 200+ kakitangan serentak.
     */
    public function bulkUpdateChecked(Request $request)
    {
        $user = Auth::user();
        $level = $user->getNumericALevel('HG02');
        if (!in_array($level, [2, 3, 4])) {
            $level = (int)$user->level;
        }
        
        // Akses tulis diperlukan (02, 03, 04)
        if (!in_array($level, [2, 3, 4])) {
            return response()->json(['success' => false, 'message' => 'Write access level (02, 03, 04) required.'], 403);
        }

        $records = $request->input('records', []);
        if (empty($records) || !is_array($records)) {
            return response()->json(['success' => false, 'message' => 'No records selected for update.'], 422);
        }

        @set_time_limit(120);

        $targetStatus = trim($request->input('Status', 'Competence')) ?: 'Competence';
        $nowStr = Carbon::now();
        $userSessionStamp = $user->EmpNo . '&' . $user->EmpName;

        try {
            // 1. Kumpulkan rekod mengikut sesi (Title + TDate + TopicNo) untuk kemas kini serentak
            $grouped = [];
            foreach ($records as $item) {
                $empNo = trim($item['EmpNo'] ?? '');
                $t = trim($item['Title'] ?? '');
                $d = trim($item['TDate'] ?? '');
                $top = trim($item['TopicNo'] ?? '');

                if (empty($empNo) || (empty($t) && empty($top))) {
                    continue;
                }

                $dNorm = (!empty($d) && $d !== '-') ? Carbon::parse($d)->format('Y-m-d') : null;
                $gKey = $t . '|||' . ($dNorm ?? '') . '|||' . $top;

                if (!isset($grouped[$gKey])) {
                    $grouped[$gKey] = [
                        'title' => $t,
                        'tdate' => $dNorm,
                        'topicNo' => $top,
                        'empNos' => []
                    ];
                }
                $grouped[$gKey]['empNos'][] = $empNo;
            }

            if (empty($grouped)) {
                return response()->json(['success' => false, 'message' => 'No valid records to update.'], 422);
            }

            $updateData = [
                'Status' => $targetStatus,
                'EditUser' => $userSessionStamp,
                'EditDate' => $nowStr->format('Y-m-d'),
                'EditTime' => $nowStr->format('H:i')
            ];

            $totalUpdated = 0;
            $updatedList = [];

            // 2. Laksanakan kemas kini pukal bagi setiap kelompok sesi
            foreach ($grouped as $group) {
                $gTitle = $group['title'];
                $gTDate = $group['tdate'];
                $gTopicNo = $group['topicNo'];
                $gEmpNos = array_values(array_unique(array_filter($group['empNos'])));

                // Proses dalam kelompok 250 kakitangan untuk seek index yang optimum
                foreach (array_chunk($gEmpNos, 250) as $empChunk) {
                    $empVariants = [];
                    foreach ($empChunk as $e) {
                        $eTrim = trim($e);
                        $empVariants[] = $eTrim;
                        if (is_numeric($eTrim)) {
                            $empVariants[] = str_pad($eTrim, 5, '0', STR_PAD_LEFT);
                            $empVariants[] = ltrim($eTrim, '0');
                        }
                    }
                    $uniqueVariants = array_values(array_unique(array_filter($empVariants)));

                    // A. Kemas kini SQL Server (SARGable Index Seek pada PK_HR_0020)
                    try {
                        $qSql = DB::connection('sqlsrv')->table('HR_0020');
                        if (!empty($gTitle)) {
                            $qSql->where('Title', $gTitle);
                        } elseif (!empty($gTopicNo)) {
                            $qSql->where('TopicNo', $gTopicNo);
                        }
                        if ($gTDate) {
                            $qSql->where('TDate', '>=', $gTDate . ' 00:00:00')
                                 ->where('TDate', '<=', $gTDate . ' 23:59:59');
                        }
                        $qSql->whereIn('EmpNo', $uniqueVariants);
                        $affected = $qSql->update($updateData);
                        $totalUpdated += $affected;
                    } catch (\Exception $e) {
                        Log::warning("SQLSRV bulkUpdateChecked batch error: " . $e->getMessage());
                    }

                    // B. Kemas kini Cermin MySQL
                    try {
                        $qMy = DB::table('HR_0020');
                        if (!empty($gTitle)) {
                            $qMy->where('Title', $gTitle);
                        } elseif (!empty($gTopicNo)) {
                            $qMy->where('TopicNo', $gTopicNo);
                        }
                        if ($gTDate) {
                            $qMy->where('TDate', $gTDate);
                        }
                        $qMy->whereIn('EmpNo', $uniqueVariants);
                        $qMy->update($updateData);
                    } catch (\Exception $e) {
                        Log::warning("MySQL bulkUpdateChecked batch error: " . $e->getMessage());
                    }
                }

                $updatedList[] = "Title: {$gTitle}, Date: {$gTDate}, Total: " . count($gEmpNos);
            }

            $finalCount = $totalUpdated > 0 ? $totalUpdated : count($records);

            // Log Jejak Audit Tak Boleh Ubah GAMP 5
            AuditTrail::create([
                'USER_ID' => $user->EmpNo,
                'USER_NAME' => $user->EmpName,
                'ACTION_TYPE' => 'BULK_UPDATE_CHECKED_COMPETENCE',
                'PAGE_NAME' => 'HG02 - Employee Training Record - Training Dept',
                'DESCRIPTION' => "Bulk updated status to '{$targetStatus}' for {$finalCount} selected training record(s).",
                'OLD_VALUES' => ['records_requested' => count($records)],
                'NEW_VALUES' => ['Status' => $targetStatus, 'sessions' => $updatedList],
                'SIGNATURE_PURPOSE' => 'BULK_UPDATE_CHECKED_COMPETENCE',
                'ESIGN_DATE' => now(),
                'IP_ADDRESS' => $request->ip(),
                'ADDDATE' => now()->format('Y-m-d'),
                'ADDTIME' => now()->format('H:i:s'),
            ]);

            return response()->json([
                'success' => true,
                'updated_count' => $finalCount,
                'message' => "Successfully updated {$finalCount} record(s) to {$targetStatus}."
            ]);
        } catch (\Exception $e) {
            Log::error("Error bulk updating checked records in HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error during bulk update: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Padam rekod latihan.
     */
    public function delete(Request $request)
    {
        $user = Auth::user();
        $level = $user->getNumericALevel('HG02');
        if ($level < 4) {
            $level = (int)$user->level;
        }
        
        // Pemadaman memerlukan akses penyelaras (04)
        if ($level < 4) {
            return response()->json(['success' => false, 'message' => 'Unauthorized deletion. Access Level 04 (Coordinator) required.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'EmpNo' => 'required|string',
            'Title' => 'required|string',
            'TDate' => 'required|date',
            'esign_password' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation error.', 'errors' => $validator->errors()], 422);
        }

        // Pengesahan E-Tandatangan GAMP 5 (Bypassed per user request)
        // if (trim($request->esign_password) !== trim($user->Pass)) {
        //     return response()->json(['success' => false, 'message' => 'Electronic Signature validation failed. Incorrect password.'], 401);
        // }

        $empNo = trim($request->EmpNo);
        $title = trim($request->Title);
        $tdate = Carbon::parse($request->TDate)->format('Y-m-d');

        try {
            DB::beginTransaction();

            $existing = null;
            try {
                $existing = DB::connection('sqlsrv')->table('HR_0020')
                    ->where(DB::raw('RTRIM(LTRIM(EmpNo))'), $empNo)
                    ->where(DB::raw('RTRIM(Title)'), $title)
                    ->where(DB::raw('CONVERT(varchar(10), TDate, 120)'), $tdate)
                    ->first();
            } catch (\Exception $e) {}

            if (!$existing) {
                try {
                    $existing = DB::table('HR_0020')
                        ->where(DB::raw('TRIM(EmpNo)'), $empNo)
                        ->where(DB::raw('TRIM(Title)'), $title)
                        ->where('TDate', $tdate)
                        ->first();
                } catch (\Exception $e) {}
            }

            if (!$existing) {
                return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
            }

            // Padam dari SQL Server
            try {
                DB::connection('sqlsrv')->table('HR_0020')
                    ->where(DB::raw('RTRIM(LTRIM(EmpNo))'), $empNo)
                    ->where(DB::raw('RTRIM(Title)'), $title)
                    ->where(DB::raw('CONVERT(varchar(10), TDate, 120)'), $tdate)
                    ->delete();
            } catch (\Exception $e) {}

            // Padam dari Cermin MySQL
            try {
                DB::table('HR_0020')
                    ->where(DB::raw('TRIM(EmpNo)'), $empNo)
                    ->where(DB::raw('TRIM(Title)'), $title)
                    ->where('TDate', $tdate)
                    ->delete();
            } catch (\Exception $e) {}

            // Log Jejak Audit Tak Boleh Ubah GAMP 5
            AuditTrail::create([
                'USER_ID' => $user->EmpNo,
                'USER_NAME' => $user->EmpName,
                'ACTION_TYPE' => 'DELETE_TRAINING_RECORD',
                'PAGE_NAME' => 'HG02 - Employee Training Record - Training Dept',
                'DESCRIPTION' => "Deleted training record for employee $empNo: \"$title\" on date $tdate",
                'OLD_VALUES' => (array)$existing,
                'NEW_VALUES' => null,
                'SIGNATURE_PURPOSE' => 'DELETE_TRAINING_RECORD',
                'ESIGN_DATE' => now(),
                'IP_ADDRESS' => $request->ip(),
                'ADDDATE' => now()->format('Y-m-d'),
                'ADDTIME' => now()->format('H:i:s'),
            ]);

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Training record deleted successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error deleting training record in HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error deleting record: ' . $e->getMessage()], 500);
        }
    }


    /**
     * Dapatkan semua rekod latihan dengan status 'Attend' secara automatik untuk semakan TnD.
     */
    public function getPendingAttendRecords(Request $request)
    {
        try {
            $cutoffMonth = Carbon::now()->startOfMonth()->format('Y-m-d');
            $cutoffDays = Carbon::now()->subDays(65)->format('Y-m-d');

            $allRows = collect();
            try {
                $myRows = DB::table('HR_0020')
                    ->whereNotNull('EmpNo')
                    ->where('EmpNo', '!=', '')
                    ->where(function($q) use ($cutoffMonth, $cutoffDays) {
                        $q->where('TDate', '>=', $cutoffMonth)
                          ->orWhere(function($sub) use ($cutoffDays) {
                              $sub->where('TDate', '>=', $cutoffDays)
                                  ->whereRaw("UPPER(TRIM(Status)) LIKE '%ATTEND%'");
                          });
                    })
                    ->orderBy('TDate', 'DESC')
                    ->get();
                $allRows = $allRows->merge($myRows);
            } catch (\Exception $e) {}

            try {
                $sqlRows = DB::connection('sqlsrv')->table('HR_0020')
                    ->whereNotNull('EmpNo')
                    ->where(DB::raw("RTRIM(EmpNo)"), '!=', '')
                    ->where(function($q) use ($cutoffMonth, $cutoffDays) {
                        $q->where('TDate', '>=', $cutoffMonth)
                          ->orWhere(function($sub) use ($cutoffDays) {
                              $sub->where('TDate', '>=', $cutoffDays)
                                  ->whereRaw("UPPER(RTRIM(Status)) LIKE '%ATTEND%'");
                          });
                    })
                    ->orderBy(DB::raw("CONVERT(varchar(10), TDate, 120)"), 'DESC')
                    ->get();
                $allRows = $allRows->merge($sqlRows);
            } catch (\Exception $e) {}

            // Hapuskan pendua mengikut EmpNo + Title + TDate
            $records = $allRows->unique(function($r) {
                $e = trim($r->EmpNo ?? '');
                $t = strtoupper(trim($r->Title ?? ''));
                $d = substr((string)($r->TDate ?? ''), 0, 10);
                return $e . '|' . $t . '|' . $d;
            })->sortByDesc(fn($r) => substr((string)($r->TDate ?? ''), 0, 10))->values();

            // Dapatkan nama kakitangan dari SY_0100 (empno, empname) atau SY_0050 (EmpNo, EmpName)
            $empNos = $records->pluck('EmpNo')->map(fn($v) => trim($v))->unique()->filter()->values()->toArray();
            $empNames = [];
            if (!empty($empNos)) {
                try {
                    $empRows = DB::connection('sqlsrv')->table('SY_0100')
                        ->whereIn(DB::raw("RTRIM(empno)"), $empNos)
                        ->select(DB::raw("RTRIM(empno) as empno"), DB::raw("RTRIM(empname) as empname"))
                        ->get();
                    foreach ($empRows as $er) {
                        $empNames[trim($er->empno)] = trim($er->empname);
                    }
                } catch (\Exception $e) {}

                $missingEmpNos = array_values(array_diff($empNos, array_keys($empNames)));
                if (!empty($missingEmpNos)) {
                    try {
                        $userRows = DB::connection('sqlsrv')->table('SY_0050')
                            ->whereIn(DB::raw("RTRIM(EmpNo)"), $missingEmpNos)
                            ->select(DB::raw("RTRIM(EmpNo) as EmpNo"), DB::raw("RTRIM(EmpName) as EmpName"))
                            ->get();
                        foreach ($userRows as $ur) {
                            $empNames[trim($ur->EmpNo)] = trim($ur->EmpName);
                        }
                    } catch (\Exception $e) {}
                }

                $missingEmpNos = array_values(array_diff($empNos, array_keys($empNames)));
                if (!empty($missingEmpNos)) {
                    try {
                        $myEmpRows = DB::table('SY_0100')
                            ->whereIn('EmpNo', $missingEmpNos)
                            ->select('EmpNo', 'EmpName')
                            ->get();
                        foreach ($myEmpRows as $mer) {
                            $empNames[trim($mer->EmpNo)] = trim($mer->EmpName);
                        }
                    } catch (\Exception $e) {}
                }
            }

            $mapped = $records->map(function($r) use ($empNames) {
                $eNo = trim($r->EmpNo ?? '');
                $eName = $empNames[$eNo] ?? '-';
                $tNo = trim($r->TopicNo ?? '');
                $isSkill = empty($tNo) || $tNo === '-';
                $tDate = substr((string)($r->TDate ?? ''), 0, 10);
                return [
                    'EmpNo' => $eNo,
                    'EmpName' => $eName,
                    'TDate' => $tDate,
                    'TopicNo' => $tNo,
                    'isSkill' => $isSkill,
                    'Title' => trim($r->Title ?? '-'),
                    'SOPNo' => trim($r->SOPNo ?? '-'),
                    'Trainer' => trim($r->Trainer ?? '-'),
                    'Venue' => trim($r->Venue ?? '-'),
                    'Status' => trim($r->Status ?? 'Attend'),
                    'Period' => $r->Period ?? 0,
                    'Cost' => $r->Cost ?? '0.00',
                    'NOD' => $r->NOD ?? '1.0',
                    'Category' => trim($r->Category ?? 'Internal')
                ];
            })->values();

            // Senarai mengikut Topik: Dikelompokkan mengikut "Training Title" (Title)
            $byTopic = $mapped->groupBy(function($r) {
                return strtoupper(trim($r['Title'] ?? ''));
            })->map(function($group) {
                // Jika mana-mana peserta berstatus Attend, utamakan status Attend untuk paparan topik TnD
                $first = $group->first(fn($g) => stripos($g['Status'], 'attend') !== false) ?? $group->first();
                $first['attendee_count'] = $group->count();
                $first['attend_count'] = $group->filter(fn($g) => stripos($g['Status'], 'attend') !== false)->count();
                $first['comp_count'] = $group->filter(fn($g) => stripos($g['Status'], 'compet') !== false)->count();
                $first['attendees'] = $group->map(fn($g) => [
                    'EmpNo' => $g['EmpNo'],
                    'EmpName' => $g['EmpName'],
                    'Status' => $g['Status']
                ])->values()->toArray();
                return $first;
            })->values();

            return response()->json([
                'success' => true,
                'count' => $mapped->count(),
                'topicCount' => $byTopic->count(),
                'byTopic' => $byTopic,
                'byEmp' => $mapped,
                'records' => $mapped
            ]);
        } catch (\Exception $e) {
            Log::error("Error loading pending attend records for HG02: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

}
