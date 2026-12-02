<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\SystemCode;
use App\Models\Evaluation;
use Carbon\Carbon;

class TrainingReportController extends Controller
{
    private function formatReportDate(?string $date): string
    {
        return $date && $date !== '-'
            ? Carbon::parse($date)->format(config('app.display_date_format'))
            : '-';
    }

    /**
     * Paparkan halaman laporan berkaitan latihan HGR1 yang berpusat.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $userLevel = (int)substr($user->getALevel('TEVAL'), 0, 2);
        $canViewGmpMatrix = $userLevel >= 2 && $user->hasPermission('training_management');

        // Data organisasi korporat standard yang sepadan dengan kakitangan aktif dalam SY_0100 & induk SY_0180 (standard HG03)
        $orgData = \App\Services\OrganizationHierarchyService::getOrgData();

        $divisions = collect($orgData['divisions'])->map(fn($r) => (object)[
            'CODE' => trim($r['CODE']),
            'DESCRIPT' => trim($r['CODE']) . ' - ' . trim($r['CODENAME'] ?? $r['DESCRIPT'] ?? $r['CODE'])
        ]);

        $departments = collect($orgData['departments'])->map(fn($r) => (object)[
            'CODE' => trim($r['CODE']),
            'DESCRIPT' => trim($r['CODE']) . ' - ' . trim($r['CODENAME'] ?? $r['DESCRIPT'] ?? $r['CODE'])
        ]);

        $sections = collect($orgData['sections'])->map(fn($r) => (object)[
            'CODE' => trim($r['CODE']),
            'DESCRIPT' => trim($r['CODE']) . ' - ' . trim($r['CODENAME'] ?? $r['DESCRIPT'] ?? $r['CODE'])
        ]);

        $divToDept = $orgData['divToDept'] ?? [];
        $deptToSec = $orgData['deptToSec'] ?? [];
        $divSecMap = $orgData['divSecMap'] ?? [];

        // Dapatkan topik sedia ada yang berbeza untuk senarai pilihan auto-lengkap (had masa 2022 ke atas)
        $availableTopics = collect();
        try {
            $t26 = DB::table('HR_0026')->whereNotNull('TName')->where('TName', '!=', '')->whereDate('TSDate', '>=', '2022-01-01')->distinct()->pluck('TName');
            $t20 = DB::table('HR_0020')->whereNotNull('Title')->where('Title', '!=', '')->whereDate('TDate', '>=', '2022-01-01')->distinct()->pluck('Title');
            $tMod = DB::table('training_topics')->whereNotNull('title')->where('title', '!=', '')->pluck('title');
            $tTe = DB::table('te_0001')->whereNotNull('topic')->where('topic', '!=', '')->distinct()->pluck('topic');
            $availableTopics = $t26->concat($t20)->concat($tMod)->concat($tTe)->map(function($t){ return trim($t); })->filter()->unique()->sort()->values();
        } catch (\Exception $e) {}

        return view('evaluations.print_on_demand', compact('departments', 'divisions', 'sections', 'divToDept', 'deptToSec', 'divSecMap', 'userLevel', 'availableTopics', 'canViewGmpMatrix'));
    }

    /**
     * Titik akhir data JSON berpusat untuk pratonton laporan.
     */
    public function getData(Request $request)
    {
        $reportType = $request->query('report_type', 'emp_history');

        switch ($reportType) {
            case 'emp_history':
                return $this->getEmployeeHistory($request);
            case 'by_topic':
                return $this->getTrainingByTopic($request);
            case 'by_date':
                return $this->getTrainingByDateRange($request);
            case 'ojt_matrix':
                return $this->getDepartmentOjtMatrix($request);
            case 'emp_ojt_matrix':
                return $this->getEmployeeOjtMatrix($request);
            case 'transfer_gap':
                return $this->getStaffTransferGap($request);
            case 'manpower_matrix':
                return $this->getManpowerTrainingMatrix($request);
            case 'tee_records':
                return $this->getTeeRecords($request);
            case 'ojt_topics_division':
                return $this->getOjtTopicsCatalog($request, 'division');
            case 'ojt_topics_dept':
                return $this->getOjtTopicsCatalog($request, 'dept');
            case 'ojt_topics_sect':
                return $this->getOjtTopicsCatalog($request, 'sect');
            default:
                return response()->json(['error' => 'Unknown report type'], 400);
        }
    }

    /**
     * Semak sama ada sesuatu topik latihan tergolong dalam Latihan Wajib
     * (BP / Pengetahuan Produk, Sistem Pensijilan cth. ISO/Halal/OSH, GMP, atau portal AINEdu)
     */
    private function isCompulsoryModule($title, $category = '', $venue = '', $trainer = '', $sop = ''): bool
    {
        $t = strtoupper($title . ' ' . $category . ' ' . $venue . ' ' . $trainer . ' ' . $sop);

        // 1. Portal AINEDU / Dalam Talian / E-Pembelajaran
        if (str_contains($t, 'AINEDU') || str_contains($t, 'ONLINE') || str_contains($t, 'E-LEARNING')) {
            return true;
        }

        // 2. Topik GMP & Kualiti
        if (str_contains($t, 'GMP') || str_contains($t, 'MICROBIOLOGY') || str_contains($t, 'CONTAMINATION CONTROL') ||
            str_contains($t, 'DATA INTEGRITY') || str_contains($t, 'CLEANROOM') || str_contains($t, 'GOOD MANUFACTURING') ||
            str_contains($t, 'WEIGHING') || str_contains($t, 'SUBMISSION PRACTICE') || str_contains($t, 'STERILISATION') ||
            str_contains($t, 'AMALAN PENGILANGAN BAIK') || str_contains($t, 'INTEGRITI DATA') || str_contains($t, 'KAWALAN PENCEMARAN')) {
            return true;
        }

        // 3. Sistem Pensijilan & Standard Kawal Selia
        if (str_contains($t, 'ISO') || str_contains($t, 'HALAL') || str_contains($t, 'OCCUPATIONAL SAFETY') ||
            str_contains($t, 'OSH') || str_contains($t, 'ENVIRONMENTAL MANAGEMENT') || str_contains($t, 'KESELAMATAN DAN KESIHATAN') ||
            str_contains($t, 'ALAM SEKITAR') || str_contains($t, 'JAMINAN HALAL') || str_contains($t, 'MS 2424') ||
            str_contains($t, 'MS 2636') || str_contains($t, 'MEDICAL DEVICE') || str_contains($t, 'PERANTI PERUBATAN')) {
            return true;
        }

        // 4. BP (Proses Perniagaan / Pengetahuan Produk)
        if (str_contains($t, 'PRODUCT') || str_contains($t, 'PRODUK') || str_contains($t, 'PRODUK AIN MEDICARE') ||
            str_contains($t, 'BUSINESS PROCESS') || str_contains($t, 'BEHAVIOURAL')) {
            return true;
        }

        return false;
    }

    /**
     * 1. Sejarah Latihan Pekerja (Transkrip Komprehensif)
     */
    private function getEmployeeHistory(Request $request)
    {
        $empno = trim($request->query('empno', ''));
        if (empty($empno)) {
            return response()->json(['error' => 'Employee number is required.'], 400);
        }

        // 1. Profil pekerja
        $emp = DB::table('SY_0100')
            ->where('EmpNo', $empno)
            ->orWhere('EmpNo', trim($empno))
            ->first();

        if (!$emp) {
            try {
                $emp = DB::connection('sqlsrv')->table('SY_0100')
                    ->where('EmpNo', $empno)
                    ->first();
            } catch (\Exception $e) {}
        }

        if ($emp) {
            $empno = trim($emp->EmpNo ?? $emp->empno ?? $empno);
        }

        $employeeInfo = [
            'EmpNo' => $empno,
            'EmpName' => $emp ? trim($emp->EmpName ?? $emp->empname ?? 'N/A') : $empno,
            'Dept' => $emp ? trim($emp->Dept ?? $emp->dept ?? 'N/A') : 'N/A',
            'Div' => $emp ? trim($emp->Div ?? $emp->div ?? 'N/A') : 'N/A',
            'Sec' => $emp ? trim($emp->Sec ?? $emp->seccode ?? 'N/A') : 'N/A',
            'Post' => $emp ? trim($emp->Post ?? $emp->post ?? 'N/A') : 'N/A',
            'Grade' => $emp ? trim($emp->Grade ?? $emp->grade ?? 'N/A') : 'N/A',
        ];

        // 2. Dapatkan rekod dari cermin tempatan HR_0020 (Carian terindeks, had masa >= 2022)
        $history20 = DB::table('HR_0020')
            ->where('EmpNo', $empno)
            ->whereDate('TDate', '>=', '2022-01-01')
            ->select('TDate', 'Title', 'Category', 'Trainer', 'Venue', 'Status', 'TopicNo', 'SOPNo')
            ->get();

        // Jika cermin tempatan HR_0020 kosong untuk pekerja ini, gunakan sandaran ke SQLSRV
        if ($history20->isEmpty()) {
            try {
                $history20 = DB::connection('sqlsrv')->table('HR_0020')
                    ->where('EmpNo', $empno)
                    ->whereDate('TDate', '>=', '2022-01-01')
                    ->select('TDate', 'Title', 'Category', 'Trainer', 'Venue', 'Status', 'TopicNo', 'SOPNo')
                    ->get();
            } catch (\Exception $e) {}
        }

        // 3. Dapatkan rekod dari sesi HR_0027 / HR_0026 (Gabungan terindeks, had masa >= 2022)
        $history27 = DB::table('HR_0027 as p')
            ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
            ->where('p.EmpNo', $empno)
            ->whereDate('t.TSDate', '>=', '2022-01-01')
            ->select(
                't.TSDate as TDate',
                't.TName as Title',
                't.OJTNo',
                't.Trainer',
                't.Venue',
                't.methodology',
                'p.Status',
                'p.quiz_score',
                'p.quiz_remarks',
                'p.OJT_Score',
                'p.OJT_Status',
                'p.OJT_Remarks',
                'p.verification_status'
            )
            ->get();

        // 4. Dapatkan Penilaian TEE dari te_0001
        $evals = DB::table('te_0001')
            ->where('empno', $empno)
            ->whereDate('entryin', '>=', '2022-01-01')
            ->get();

        // 5. Tentukan Topik Wajib untuk Jabatan/Bahagian/Seksyen Pekerja ini
        $empDept = strtoupper(trim($employeeInfo['Dept'] ?? ''));
        $empDiv  = strtoupper(trim($employeeInfo['Div'] ?? ''));
        $empSec  = strtoupper(trim($employeeInfo['Sec'] ?? ''));

        // Kod topik teras wajib seluruh syarikat (dari IN_0150B di mana DeptCode = 'ALL')
        $companyWideCoreTopicNos = [
            'TR0002', // AIN MEDICARE PRODUCT
            'TR0020', // BASIC MICROBIOLOGY AND CONTAMINATION CONTROL
            'TR0021', // QUALITY MANAGEMENT SYSTEM FOR MEDICAL DEVICES (ISO 13485)
            'TR0059', // FOUNDATION ISO 14001 ENVIRONMENTAL MANAGEMENT SYSTEM
            'TR0070', // INDUCTION TRAINING
            'TR0205', // QUALITY AWARENESS AND GOOD MANUFACTURING PRACTICE (GMP)
            'TR0213', // OCCUPATIONAL SAFETY AND HEALTH
            'TR0629', // SISTEM JAMINAN HALAL (HALAL MANAGEMENT SYSTEM)
            'TR1288', // QUALITY MANAGEMENT SYSTEM AWARENESS (ISO 9001)
            'TR3394', // PRODUCT COMPLAINT KNOWLEDGE
            'TR3395', // DATA INTEGRITY AWARENESS TRAINING
            'TR3396', // INTRODUCTION TO IT SERVICES
            'TR3457', // KESEDARAN GANGGUAN SEKSUAL DI TEMPAT KERJA
            'TR3458', // ANTI-BRIBERY & ANTI-CORRUPTION AWARENESS
        ];
        $compulsoryTopicNos = collect($companyWideCoreTopicNos);

        try {
            $deptCompulsory = DB::connection('sqlsrv')->table('IN_0150B')
                ->where('DeptCode', 'ALL')
                ->orWhere('DivCode', 'ALL')
                ->pluck('TopicNo')
                ->map(function($t) { return strtoupper(trim($t)); })
                ->filter();
            $compulsoryTopicNos = $compulsoryTopicNos->concat($deptCompulsory)->unique()->values();
        } catch (\Exception $e) {}

        // Pembantu: semak sama ada sesuatu topik adalah wajib untuk pekerja khusus ini
        $isEmployeeCompulsory = function($title, $topicNo) use ($compulsoryTopicNos) {
            $tNoUpper = strtoupper(trim($topicNo ?? ''));
            if (!empty($tNoUpper) && $compulsoryTopicNos->contains($tNoUpper)) {
                return true;
            }
            
            $tUpper = strtoupper(trim($title));
            // Semak subjek teras wajib seluruh syarikat berdasarkan kata kunci tajuk
            if (str_contains($tUpper, 'AIN MEDICARE PRODUCT') || str_contains($tUpper, 'PRODUK AIN MEDICARE') ||
                (str_contains($tUpper, 'GOOD MANUFACTURING') && str_contains($tUpper, 'GMP')) ||
                (str_contains($tUpper, 'BASIC MICROBIOLOGY') && str_contains($tUpper, 'CONTAMINATION')) ||
                (str_contains($tUpper, 'OCCUPATIONAL SAFETY') && str_contains($tUpper, 'HEALTH')) ||
                (str_contains($tUpper, 'BEHAVIOURAL GMP') && str_contains($tUpper, 'DATA INTEGRITY')) ||
                (str_contains($tUpper, 'MEDICAL DEVICE') && str_contains($tUpper, '13485')) ||
                str_contains($tUpper, 'HALAL MANAGEMENT SYSTEM') || str_contains($tUpper, 'SISTEM JAMINAN HALAL') ||
                str_contains($tUpper, '9001') || str_contains($tUpper, 'ISO 9001') ||
                (str_contains($tUpper, 'ENVIRONMENTAL MANAGEMENT SYSTEM') && str_contains($tUpper, '14001')) ||
                str_contains($tUpper, 'PRODUCT COMPLAINT') ||
                str_contains($tUpper, 'GANGGUAN SEKSUAL') ||
                str_contains($tUpper, 'ANTI-BRIBERY') ||
                str_contains($tUpper, 'INTRODUCTION TO IT SERVICES')) {
                return true;
            }

            return false;
        };

        // 6. Asingkan rekod Kuiz daripada rekod Kursus dalam HR_0020
        $rawQuizzes = [];
        $rawCourses = [];

        foreach ($history20 as $r) {
            $title = trim($r->Title);
            $topicNo = trim($r->TopicNo ?? '');
            $isQuiz = preg_match('/^(kuiz|quiz)\b/i', $title) || (strtoupper($topicNo) === 'AINEDU' && preg_match('/(kuiz|quiz)/i', $title));
            
            if ($isQuiz) {
                $rawQuizzes[] = $r;
            } else {
                $rawCourses[] = $r;
            }
        }

        // 7. Pengagregat Kursus Kanonikal (Hapuskan pendua & lampirkan penilaian)
        $coursesMap = [];

        $getCourseKey = function($title, $tdate) {
            $u = strtoupper(trim($title));
            if (str_contains($u, '9001')) $u = 'ISO 9001 AWARENESS';
            if (str_contains($u, 'PRODUK') || str_contains($u, 'AIN MEDICARE PRODUCT')) $u = 'AIN MEDICARE PRODUCT';
            return $u . '|' . ($tdate ? Carbon::parse($tdate)->format('Y-m-d') : '');
        };

        // Bina pemetaan kurikulum OJT jabatan aktif pekerja: TopicNo => Kod Program OJT paling sepadan
        $employeeOjtMap = collect();
        try {
            $curricMatches = DB::table('ojt_curriculum as c')
                ->join('ojt_programs as p', 'c.ojt_code', '=', 'p.ojt_code')
                ->where(function($q) use ($empDiv, $empDept) {
                    $q->where('p.division_code', $empDiv)
                      ->orWhere('p.dept_code', $empDept);
                })
                ->select('c.topic_no', 'p.ojt_code', 'p.title', 'p.division_code', 'p.dept_code', 'p.section_code', 'p.position')
                ->get();

            $empPost = strtoupper(trim($employeeInfo['Post'] ?? ''));
            $groupedByTopic = $curricMatches->groupBy(function($r) {
                return strtoupper(trim($r->topic_no));
            });

            foreach ($groupedByTopic as $tNo => $matches) {
                $best = $matches->sortByDesc(function($p) use ($empDept, $empSec, $empPost, $empDiv) {
                    $score = 0;
                    if (!empty($p->dept_code) && strtoupper(trim($p->dept_code)) === $empDept) $score += 10;
                    if (!empty($p->section_code) && strtoupper(trim($p->section_code)) === $empSec) $score += 5;
                    if (!empty($empPost) && (!empty($p->position) && stripos($p->position, $empPost) !== false)) $score += 3;
                    if (!empty($p->division_code) && strtoupper(trim($p->division_code)) === $empDiv) $score += 2;
                    return $score;
                })->first();

                if ($best) {
                    $employeeOjtMap->put($tNo, $best->ojt_code);
                }
            }
        } catch (\Exception $e) {}

        $resolveOjtNumber = function($rawOjtNo, $topicNo) use ($employeeOjtMap) {
            // 1. Jika sesi mempunyai kod OJT yang eksplisit (bermula dengan 'OJT')
            if (!empty($rawOjtNo)) {
                $trimmed = trim($rawOjtNo);
                if (str_starts_with(strtoupper($trimmed), 'OJT')) {
                    return $trimmed;
                }
            }
            // 2. Jika topicNo dipetakan kepada program OJT aktif dalam kurikulum jabatan pekerja
            $tNoUpper = strtoupper(trim($topicNo ?? ''));
            if (!empty($tNoUpper) && $employeeOjtMap->has($tNoUpper)) {
                return $employeeOjtMap->get($tNoUpper);
            }
            return null;
        };

        // Masukkan sesi HR_0027
        foreach ($history27 as $row) {
            $fDate = $row->TDate ? Carbon::parse($row->TDate)->format('Y-m-d') : '';
            $key = $getCourseKey($row->Title, $fDate);
            
            $rawOjtNo = (!empty($row->OJTNo) && trim($row->OJTNo) !== 'N/A' && trim($row->OJTNo) !== '-') ? trim($row->OJTNo) : null;
            $isComp = $isEmployeeCompulsory($row->Title, $rawOjtNo);
            
            $isOjt = false;
            $ojtNo = null;
            if (!$isComp) {
                $resolved = $resolveOjtNumber($rawOjtNo, $rawOjtNo);
                if ($resolved) {
                    $isOjt = true;
                    $ojtNo = $resolved;
                }
            }

            $coursesMap[$key] = (object)[
                'TDate' => $fDate,
                'Title' => trim($row->Title),
                'TopicNo' => (!empty($rawOjtNo) && str_starts_with(strtoupper($rawOjtNo), 'TR')) ? $rawOjtNo : null,
                'OJTNo' => $ojtNo,
                'is_compulsory' => $isComp,
                'is_ojt' => $isOjt,
                'raw_category' => $isOjt ? 'OJT' : 'General Training',
                'Trainer' => trim($row->Trainer ?? '-'),
                'Venue' => trim($row->Venue ?? '-'),
                'SOPNo' => '',
                'methodology' => trim($row->methodology ?? ''),
                'Status' => trim($row->Status ?? 'COMPLETED'),
                'quiz' => (!empty($row->quiz_score) || !empty($row->quiz_remarks)) ? [
                    'score' => trim($row->quiz_score ?? ''),
                    'remarks' => trim($row->quiz_remarks ?? ''),
                    'title' => ''
                ] : null,
                'ojt_observe' => $isOjt ? [
                    'score' => trim($row->OJT_Score ?? ''),
                    'status' => trim($row->OJT_Status ?? 'OBSERVED')
                ] : null,
            ];
        }

        // Masukkan kursus HR_0020
        foreach ($rawCourses as $row) {
            $fDate = $row->TDate ? Carbon::parse($row->TDate)->format('Y-m-d') : '';
            $key = $getCourseKey($row->Title, $fDate);
            
            $rawTopicNo = (!empty($row->TopicNo) && trim($row->TopicNo) !== 'N/A' && trim($row->TopicNo) !== '-') ? trim($row->TopicNo) : null;
            $isComp = $isEmployeeCompulsory($row->Title, $rawTopicNo);
            
            $isOjt = false;
            $ojtNo = null;
            if (!$isComp) {
                $resolved = $resolveOjtNumber(null, $rawTopicNo);
                if ($resolved) {
                    $isOjt = true;
                    $ojtNo = $resolved;
                }
            }

            if (!isset($coursesMap[$key])) {
                $coursesMap[$key] = (object)[
                    'TDate' => $fDate,
                    'Title' => trim($row->Title),
                    'TopicNo' => $rawTopicNo,
                    'OJTNo' => $ojtNo,
                    'is_compulsory' => $isComp,
                    'is_ojt' => $isOjt,
                    'raw_category' => $isOjt ? 'OJT' : trim($row->Category ?? 'General Training'),
                    'Trainer' => trim($row->Trainer ?? '-'),
                    'Venue' => trim($row->Venue ?? '-'),
                    'SOPNo' => trim($row->SOPNo ?? ''),
                    'methodology' => '',
                    'Status' => trim($row->Status ?? 'COMPLETED'),
                    'quiz' => null,
                    'ojt_observe' => $isOjt ? [
                        'score' => '',
                        'status' => trim($row->Status ?? 'COMPETENT')
                    ] : null,
                ];
            } else {
                if (empty($coursesMap[$key]->TopicNo) && !empty($rawTopicNo)) {
                    $coursesMap[$key]->TopicNo = $rawTopicNo;
                }
                if (empty($coursesMap[$key]->OJTNo) && !empty($ojtNo)) {
                    $coursesMap[$key]->OJTNo = $ojtNo;
                    $coursesMap[$key]->is_ojt = true;
                }
                if (empty($coursesMap[$key]->SOPNo) && !empty($row->SOPNo)) {
                    $coursesMap[$key]->SOPNo = trim($row->SOPNo);
                }
                $coursesMap[$key]->is_compulsory = $coursesMap[$key]->is_compulsory || $isComp;
            }
        }

        // 8. Padankan Kuiz kepada Kursus Induk
        $matchQuizToCourseKey = function($quizTitle, $cMap) {
            $qUpper = strtoupper($quizTitle);
            
            $rules = [
                'PRODUK' => ['PRODUK', 'PRODUCT'],
                'KESELAMATAN' => ['OCCUPATIONAL SAFETY', 'KESELAMATAN', 'OSH'],
                'PERANTI PERUBATAN' => ['13485', 'MEDICAL DEVICE', 'PERANTI PERUBATAN'],
                'HALAL' => ['HALAL'],
                'PENGILANGAN BAIK' => ['GOOD MANUFACTURING', 'CGMP', 'PENGILANGAN BAIK'],
                'ALAM SEKITAR' => ['14001', 'ALAM SEKITAR', 'ENVIRONMENTAL'],
                'MICROBIOLOGY' => ['MICROBIOLOGY'],
                '9001' => ['9001', 'ISO 9001'],
                'DATA INTEGRITY' => ['DATA INTEGRITY', 'INTEGRITI DATA']
            ];

            foreach ($rules as $quizKey => $courseKeys) {
                if (str_contains($qUpper, $quizKey)) {
                    foreach ($cMap as $k => $c) {
                        $cUpper = strtoupper($c->Title);
                        foreach ($courseKeys as $ck) {
                            if (str_contains($cUpper, $ck)) {
                                return $k;
                            }
                        }
                    }
                }
            }
            return null;
        };

        foreach ($rawQuizzes as $q) {
            $parentKey = $matchQuizToCourseKey($q->Title, $coursesMap);
            if ($parentKey && isset($coursesMap[$parentKey])) {
                $statusLower = strtolower(trim($q->Status ?? ''));
                $quizScore = in_array($statusLower, ['competence', 'pass']) ? '100%' : (is_numeric($q->Status) ? $q->Status . '%' : '100%');
                $quizRemarks = in_array($statusLower, ['competence']) ? 'COMPETENT' : strtoupper(trim($q->Status ?? 'COMPLETED'));
                
                $coursesMap[$parentKey]->quiz = [
                    'title' => trim($q->Title),
                    'score' => $quizScore,
                    'remarks' => $quizRemarks,
                    'date' => $q->TDate
                ];
            }
        }

        // 9. Perkasa dengan Penilaian TEE & Klasifikasi Akhir
        foreach ($coursesMap as $key => $item) {
            $titleUpper = strtoupper(trim($item->Title));
            $eval = $evals->first(function($ev) use ($titleUpper) {
                $evTopic = strtoupper(trim($ev->topic));
                return $evTopic === $titleUpper || str_contains($evTopic, $titleUpper) || str_contains($titleUpper, $evTopic);
            });

            if ($eval) {
                $item->evaluation_id = $eval->teid;
                $item->tee_ref = $eval->refnum;
                $item->tee_score = (!empty($eval->totaleffective) && is_numeric($eval->totaleffective)) ? number_format((float)$eval->totaleffective, 1) : null;
                $item->evaluation_status = strtoupper(trim($eval->status ?: 'TO EVALUATE'));
                $item->tee_status = $item->evaluation_status;
                $item->tee_evaluator = trim($eval->ename ?? '');
                $item->tee_method = trim($eval->radiocom ?? '');
                $item->tee = [
                    'refnum' => $eval->refnum,
                    'score' => $item->tee_score,
                    'status' => $item->tee_status,
                    'evaluator' => $item->tee_evaluator,
                    'method' => $item->tee_method
                ];
            } else {
                $item->evaluation_id = null;
                $item->tee_ref = null;
                $item->tee_score = null;
                $item->evaluation_status = 'NO TEE';
                $item->tee_status = 'NO TEE';
                $item->tee_evaluator = null;
                $item->tee_method = null;
                $item->tee = null;
            }

            // Pengesanan Mod Penyampaian (portal AINEDU / dalam talian vs Bersemuka)
            $vUpper = strtoupper(trim($item->Venue ?? ''));
            $mUpper = strtoupper(trim($item->methodology ?? ''));
            $tUpper = strtoupper(trim($item->Title ?? ''));
            $trUpper = strtoupper(trim($item->Trainer ?? ''));
            
            $isOnline = str_contains($vUpper, 'AINEDU') || str_contains($vUpper, 'ONLINE') || str_contains($vUpper, 'E-LEARNING') || str_contains($vUpper, 'PORTAL')
                || str_contains($mUpper, 'AINEDU') || str_contains($mUpper, 'ONLINE') || str_contains($mUpper, 'E-LEARNING')
                || str_contains($tUpper, 'AINEDU') || str_contains($tUpper, 'ONLINE')
                || str_contains($trUpper, 'AINEDU') || str_contains($trUpper, 'ONLINE');

            $item->delivery_mode = $isOnline ? 'Online (AINEDU)' : 'Face to Face';

            // Peraturan Ketat: OJT MESTI mempunyai Nombor OJT / Topik. Jika tiada, ia BUKAN OJT.
            $hasValidOjtNumber = !empty($item->OJTNo) && trim($item->OJTNo) !== 'N/A' && trim($item->OJTNo) !== '-';

            if (!$hasValidOjtNumber) {
                $item->is_ojt = false;
                $item->OJTNo = null;
                $item->ojt_observe = null;
            }

            // Tentukan kategori
            if ($item->is_compulsory) {
                $item->Category = 'Compulsory Training';
            } elseif ($hasValidOjtNumber && ($item->is_ojt || strtoupper($item->raw_category ?? '') === 'OJT')) {
                $item->Category = 'OJT';
            } elseif ($item->delivery_mode === 'Online (AINEDU)') {
                $item->Category = 'E-Learning';
            } elseif (strtoupper($item->raw_category ?? '') === 'EXTERNAL') {
                $item->Category = 'External';
            } else {
                $item->Category = 'General Training';
            }

            // Sandaran untuk kursus dalam talian dengan status Kompeten / Lulus jika tiada kuiz dipadankan secara eksplisit
            if (!$item->quiz && in_array(strtolower($item->Status), ['competence', 'pass']) && $item->delivery_mode === 'Online (AINEDU)') {
                $item->quiz = [
                    'title' => 'Module Assessment',
                    'score' => is_numeric($item->Status) ? $item->Status . '%' : '100%',
                    'remarks' => strtoupper($item->Status),
                    'date' => $item->TDate
                ];
            }

            // Medan peringkat atas untuk keserasian ke belakang dengan UI
            $item->quiz_score = $item->quiz['score'] ?? '';
            $item->quiz_remarks = $item->quiz['remarks'] ?? '';
            $item->quiz_title = $item->quiz['title'] ?? '';
            $item->OJT_Score = $item->ojt_observe['score'] ?? '';
            $item->OJT_Status = $item->ojt_observe['status'] ?? '';
            $item->SOPNo = trim($item->SOPNo ?? '');

            // Pengelasan kepada jenis latihan khusus
            if ($item->is_compulsory) {
                $item->training_type_code = 'COMPULSORY_TRAINING';
                $item->training_type_label = $isOnline 
                    ? 'Compulsory Training (Online / AINEDU)' 
                    : 'Compulsory Training (Face to Face)';
            } elseif ($item->Category === 'OJT') {
                $item->training_type_code = 'OJT_CERTIFICATION';
                $item->training_type_label = 'On-the-Job Training (OJT)';
            } elseif ($item->tee) {
                $item->training_type_code = 'TEE';
                $item->training_type_label = 'Training Effectiveness Evaluation (TEE)';
            } elseif ($item->quiz) {
                $item->training_type_code = 'TRAINING_QUIZ';
                $item->training_type_label = 'Training with Quiz';
            } else {
                $item->training_type_code = 'GENERAL_TRAINING';
                $item->training_type_label = 'General Training';
            }
        }

        $finalList = collect(array_values($coursesMap))->sortByDesc('TDate')->values();
        $finalList->each(function ($record) {
            $record->TDateDisplay = $this->formatReportDate($record->TDate);
        });

        // Kira statistik ringkasan
        $stats = [
            'total_courses' => $finalList->count(),
            'compulsory_count' => $finalList->where('training_type_code', 'COMPULSORY_TRAINING')->count(),
            'ojt_count' => $finalList->filter(function($i) { return str_contains($i->training_type_code, 'OJT') || $i->Category === 'OJT'; })->count(),
            'gmp_count' => $finalList->filter(function($i) { return str_contains(strtoupper($i->Title), 'GMP') || str_contains(strtoupper($i->Title), 'MICROBIOLOGY') || str_contains(strtoupper($i->Title), 'CONTAMINATION'); })->count(),
            'evaluated_count' => $finalList->where('evaluation_status', 'EVALUATED')->count() + $finalList->where('evaluation_status', 'VERIFIED BY TND')->count(),
        ];

        return response()->json([
            'employee' => $employeeInfo,
            'records' => $finalList,
            'stats' => $stats
        ]);
    }

    /**
     * 2. Latihan mengikut Topik (Senarai Peserta & Statistik Kehadiran)
     */
    private function getTrainingByTopic(Request $request)
    {
        $topic = trim($request->query('topic', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        if (empty($topic)) {
            return response()->json(['error' => 'Training topic is required.'], 400);
        }

        // Pertanyaan HR_0020 (had masa >= 2022)
        $cutoffDate = '2022-01-01';
        $actualFrom = ($dateFrom && $dateFrom > $cutoffDate) ? $dateFrom : $cutoffDate;

        $query20 = DB::table('HR_0020 as h')
            ->leftJoin('SY_0100 as e', DB::raw('trim(h.EmpNo)'), '=', DB::raw('trim(e.EmpNo)'))
            ->where('h.Title', 'like', "%{$topic}%")
            ->where('h.TDate', '>=', $actualFrom)
            ->select('h.EmpNo', 'e.EmpName', 'e.Dept', 'e.seccode as Sec', 'e.Post', 'h.TDate', 'h.Title', 'h.Category', 'h.Trainer', 'h.Venue', 'h.Status');

        if ($dateTo) {
            $query20->where('h.TDate', '<=', $dateTo);
        }

        $records20 = $query20->get();

        // Pertanyaan HR_0027 / HR_0026 (had masa >= 2022)
        $query27 = DB::table('HR_0027 as p')
            ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
            ->leftJoin('SY_0100 as e', DB::raw('trim(p.EmpNo)'), '=', DB::raw('trim(e.EmpNo)'))
            ->where('t.TName', 'like', "%{$topic}%")
            ->where('t.TSDate', '>=', $actualFrom)
            ->select('p.EmpNo', 'e.EmpName', 'e.Dept', 'e.seccode as Sec', 'e.Post', 't.TSDate as TDate', 't.TName as Title', DB::raw("IF(t.OJTNo IS NOT NULL AND t.OJTNo != '', 'OJT', 'TRAINING') as Category"), 't.Trainer', 't.Venue', 'p.Status');

        if ($dateTo) {
            $query27->where('t.TSDate', '<=', $dateTo);
        }

        $records27 = $query27->get();

        // Gabung dan hapuskan pendua mengikut EmpNo + Title + Date
        $merged = collect();
        $seen = [];

        foreach ($records27->concat($records20) as $row) {
            $empNo = trim($row->EmpNo);
            $formattedDate = $row->TDate ? Carbon::parse($row->TDate)->format('Y-m-d') : '';
            $key = $empNo . '|' . strtoupper(trim($row->Title)) . '|' . $formattedDate;

            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $merged->push((object)[
                    'EmpNo' => $empNo,
                    'EmpName' => trim($row->EmpName ?? 'UNKNOWN'),
                    'Dept' => trim($row->Dept ?? '-'),
                    'Sec' => trim($row->Sec ?? '-'),
                    'Post' => trim($row->Post ?? '-'),
                    'TDate' => $formattedDate,
                    'TDateDisplay' => $this->formatReportDate($formattedDate),
                    'Title' => trim($row->Title),
                    'Category' => trim($row->Category ?? 'TRAINING'),
                    'Trainer' => trim($row->Trainer ?? '-'),
                    'Venue' => trim($row->Venue ?? '-'),
                    'Status' => strtoupper(trim($row->Status ?: 'COMPLETED'))
                ]);
            }
        }

        $sorted = $merged->sortBy('EmpName')->values();

        $stats = [
            'topic_title' => $topic,
            'total_participants' => $sorted->count(),
            'distinct_depts' => $sorted->pluck('Dept')->filter(function($d){ return $d !== '-'; })->unique()->count(),
            'earliest_date' => $sorted->min('TDate') ?: '-',
            'latest_date' => $sorted->max('TDate') ?: '-',
        ];
        $stats['latest_date_display'] = $this->formatReportDate($stats['latest_date']);

        return response()->json([
            'stats' => $stats,
            'participants' => $sorted
        ]);
    }

    /**
     * 3. Latihan mengikut Julat Tarikh (Ringkasan Eksekutif Berkala)
     */
    private function getTrainingByDateRange(Request $request)
    {
        $dateFrom = $request->query('date_from', Carbon::now()->startOfMonth()->format('Y-m-d'));
        if ($dateFrom < '2022-01-01') {
            $dateFrom = '2022-01-01';
        }
        $dateTo = $request->query('date_to', Carbon::now()->format('Y-m-d'));
        $category = $request->query('category', 'ALL');

        $query = DB::table('HR_0020')
            ->whereBetween('TDate', [$dateFrom, $dateTo]);

        if ($category !== 'ALL' && !empty($category)) {
            $query->where('Category', $category);
        }

        $rawSessions = $query->select('Title', 'TDate', 'Category', 'Trainer', 'Venue', DB::raw('COUNT(EmpNo) as attendees'))
            ->groupBy('Title', 'TDate', 'Category', 'Trainer', 'Venue')
            ->orderBy('TDate', 'desc')
            ->get();

        $formatted = $rawSessions->map(function($s) {
            return [
                'Title' => trim($s->Title),
                'TDate' => $s->TDate ? Carbon::parse($s->TDate)->format('Y-m-d') : '-',
                'TDateDisplay' => $this->formatReportDate($s->TDate),
                'Category' => trim($s->Category ?: 'GENERAL'),
                'Trainer' => trim($s->Trainer ?: 'INTERNAL'),
                'Venue' => trim($s->Venue ?: '-'),
                'attendees' => (int)$s->attendees
            ];
        });

        $stats = [
            'total_sessions' => $formatted->count(),
            'total_attendees' => $formatted->sum('attendees'),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'date_from_display' => $this->formatReportDate($dateFrom),
            'date_to_display' => $this->formatReportDate($dateTo),
            'category_filter' => $category
        ];

        return response()->json([
            'stats' => $stats,
            'sessions' => $formatted
        ]);
    }

    /**
     * 4. Matriks OJT mengikut Jabatan (Grid Kompetensi Tab Silang dengan Pengiraan Tempoh Sah)
     */
    private function getDepartmentOjtMatrix(Request $request)
    {
        $dept = trim($request->query('dept', ''));
        $division = trim($request->query('division', ''));
        if (strtoupper($division) === 'ALL') {
            $division = '';
        }
        if ($dept === '' && $division === '') {
            return response()->json(['error' => 'Please select a division or department for the OJT Matrix.'], 400);
        }

        $divisionOnly = $dept === '';
        $scopeCode = $divisionOnly ? $division : $dept;
        $scopeType = $divisionOnly ? 'division' : 'department';

        $deptUpper = strtoupper($dept);

        // Pemetaan menyeluruh Jabatan ke Bahagian dan Sub-jabatan
        $deptMap = [
            'IFT'  => ['div' => 'IFT', 'depts' => ['IFT', 'IFS', 'ITO', 'DIG']],
            'IFS'  => ['div' => 'IFT', 'depts' => ['IFS', 'SDM', 'DNS', 'MMD']],
            'ITO'  => ['div' => 'IFT', 'depts' => ['ITO', 'TSM']],
            'DIG'  => ['div' => 'IFT', 'depts' => ['DIG']],
            'SDM'  => ['div' => 'IFT', 'depts' => ['SDM', 'IFS']],
            'ACC'  => ['div' => 'FIN', 'depts' => ['ACC', 'FIN', 'ACT']],
            'FIN'  => ['div' => 'FIN', 'depts' => ['ACC', 'FIN', 'ACT']],
            'AHR'  => ['div' => 'ADP', 'depts' => ['AHR', 'HR', 'ADP']],
            'PRO'  => ['div' => 'ADP', 'depts' => ['PRO', 'ADP']],
            'SFH'  => ['div' => 'ADP', 'depts' => ['SFH', 'SAFETY', 'ADP']],
            'CEL'  => ['div' => 'QEM', 'depts' => ['CEL', 'QEM', 'QC']],
            'QMT'  => ['div' => 'QEM', 'depts' => ['QMT', 'QEM', 'QA', 'QM']],
            'QES'  => ['div' => 'QEM', 'depts' => ['QES', 'QEM']],
            'SEL'  => ['div' => 'QEM', 'depts' => ['SEL', 'QEM']],
            'QEM'  => ['div' => 'QEM', 'depts' => ['CEL', 'QMT', 'QES', 'SEL', 'QEM', 'QA', 'QC']],
            'END'  => ['div' => 'ENG', 'depts' => ['END', 'ENG', 'MNT']],
            'ENG'  => ['div' => 'ENG', 'depts' => ['END', 'ENG', 'MNT']],
            'MAN'  => ['div' => 'MAN', 'depts' => ['MAN', 'PR1', 'PR2', 'PRJ', 'RAF', 'RDV', 'PRD']],
            'PR1'  => ['div' => 'MAN', 'depts' => ['PR1', 'MAN', 'PRD']],
            'PR2'  => ['div' => 'MAN', 'depts' => ['PR2', 'MAN', 'PRD']],
            'PRJ'  => ['div' => 'MAN', 'depts' => ['PRJ', 'MAN', 'PRD']],
            'RAF'  => ['div' => 'MAN', 'depts' => ['RAF', 'MAN', 'PRD']],
            'RDV'  => ['div' => 'MAN', 'depts' => ['RDV', 'MAN', 'PRD']],
            'LOG1' => ['div' => 'BDV', 'depts' => ['LOG1', 'LOG', 'BDV', 'WHS']],
            'CSS'  => ['div' => 'BDV', 'depts' => ['CSS', 'BDV', 'MKT']],
            'BDV'  => ['div' => 'BDV', 'depts' => ['CSS', 'LOG1', 'BDV']]
        ];

        if ($divisionOnly) {
            $divisionUpper = strtoupper($division);
            $orgData = \App\Services\OrganizationHierarchyService::getOrgData();
            $deptInfo = ['div' => $divisionUpper, 'depts' => $orgData['divToDept'][$divisionUpper] ?? []];
        } else {
            $deptInfo = $deptMap[$deptUpper] ?? ['div' => $deptUpper, 'depts' => [$deptUpper]];
        }

        // 1. Pekerja dalam jabatan / bahagian ini
        $employees = DB::table('SY_0100')
            ->where(function($q) use ($deptInfo, $divisionOnly) {
                if ($divisionOnly) {
                    $q->whereRaw('UPPER(TRIM(' . $q->getGrammar()->wrap('Div') . ')) = ?', [$deptInfo['div']]);
                } else {
                    $q->whereIn('Dept', $deptInfo['depts'])
                      ->orWhere('Div', $deptInfo['div'])
                      ->orWhereIn('seccode', $deptInfo['depts']);
                }
            })
            ->select('EmpNo', 'EmpName', 'Post', 'Dept', 'seccode as Sec')
            ->orderBy('EmpNo')
            ->get();

        $empNos = $employees->pluck('EmpNo')->map(function($e) { return trim($e); })->toArray();

        if (empty($empNos)) {
            return response()->json([
                'dept' => $dept,
                'scope_type' => $scopeType,
                'scope_code' => $scopeCode,
                'topics' => [],
                'rows' => [],
                'stats' => ['total_staff' => 0, 'total_topics' => 0, 'overall_competency' => '0%', 'valid_count' => 0, 'lapsed_count' => 0, 'pending_count' => 0]
            ]);
        }

        if ($divisionOnly) {
            $deptInfo['depts'] = array_values(array_unique(array_merge(
                $deptInfo['depts'],
                $employees->pluck('Dept')->map(fn($value) => strtoupper(trim($value ?? '')))->filter()->all()
            )));
        }

        // 2. Dapatkan Topik OJT: Utamakan Kurikulum OJT moden (kod TR... dari training_topics & ojt_curriculum)
        $ojtProgs = DB::table('ojt_programs')
            ->where(function($q) use ($deptInfo) {
                $q->whereIn('dept_code', $deptInfo['depts'])
                  ->orWhereIn('division_code', $deptInfo['depts'])
                  ->orWhere('division_code', $deptInfo['div']);
            })
            ->pluck('ojt_code')
            ->toArray();

        $curricTopicNos = [];
        if (!empty($ojtProgs)) {
            $curricTopicNos = DB::table('ojt_curriculum')
                ->whereIn('ojt_code', $ojtProgs)
                ->pluck('topic_no')
                ->unique()
                ->toArray();
        }

        $topicsCollection = collect();
        if (!empty($curricTopicNos)) {
            $modernTopics = DB::table('training_topics')
                ->whereIn('topic_no', $curricTopicNos)
                ->where('is_active', 1)
                ->orderBy('topic_no')
                ->get();

            foreach ($modernTopics as $t) {
                $freqLabel = 'Lifetime';
                $freqMonths = (int)$t->frequency_months;
                if ($freqMonths > 0) {
                    $freqLabel = ($freqMonths % 12 === 0) ? ($freqMonths / 12) . ' Yr' : $freqMonths . ' Mos';
                } elseif (strtoupper($t->frequency) === 'ANNUAL') {
                    $freqLabel = 'Annual';
                    $freqMonths = 12;
                }

                $topicsCollection->push((object)[
                    'TopicNo' => trim($t->topic_no),
                    'Topic' => trim($t->title),
                    'Dept' => $divisionOnly ? '' : $deptUpper,
                    'Division' => $deptInfo['div'] ?? $deptUpper,
                    'FreqLabel' => $freqLabel,
                    'FreqMonths' => $freqMonths,
                    'SOPNo' => trim($t->sop_no ?? '')
                ]);
            }
        }

        // Jika tiada topik kurikulum moden ditemui, gunakan sandaran ke jadual induk IN_0150
        if ($topicsCollection->isEmpty()) {
            $inTopics = DB::table('IN_0150')
                ->where(function($q) use ($deptInfo) {
                    $q->whereIn('Dept', $deptInfo['depts'])
                      ->orWhere('Division', $deptInfo['div']);
                })
                ->select('TopicNo', 'Topic', 'Dept', 'Division', 'F_New', 'F_Year', 'F_WR', 'F_Oth', 'F_ONote')
                ->orderBy('TopicNo')
                ->get();

            foreach ($inTopics as $t) {
                $freqLabel = 'New Staff';
                $freqMonths = 0;
                if (trim($t->F_Year) === '1') {
                    $freqLabel = 'Annual';
                    $freqMonths = 12;
                } elseif (trim($t->F_WR) === '1') {
                    $freqLabel = 'When Required';
                } elseif (trim($t->F_Oth) === '1') {
                    $note = trim($t->F_ONote ?? '');
                    $freqLabel = $note ?: 'Periodic';
                    if (preg_match('/(\d+)\s*(month|mth|m)/i', $note, $m)) {
                        $freqMonths = (int)$m[1];
                    } elseif (preg_match('/(\d+)\s*(year|yr|y)/i', $note, $m)) {
                        $freqMonths = (int)$m[1] * 12;
                    } else {
                        $freqMonths = 24;
                    }
                }

                $topicsCollection->push((object)[
                    'TopicNo' => trim($t->TopicNo),
                    'Topic' => trim($t->Topic),
                    'Dept' => trim($t->Dept),
                    'Division' => trim($t->Division),
                    'FreqLabel' => $freqLabel,
                    'FreqMonths' => $freqMonths,
                    'SOPNo' => ''
                ]);
            }
        }

        if ($topicsCollection->isEmpty()) {
            // Sandaran: dapatkan topik latihan sejarah berbeza yang diselesaikan oleh kakitangan dalam jabatan ini
            $fallbackTopics = DB::table('HR_0020')
                ->whereIn(DB::raw('trim(EmpNo)'), $empNos)
                ->distinct()
                ->pluck('Title')
                ->map(function($t) { return trim($t); })
                ->filter()
                ->take(20)
                ->toArray();

            $topicsCollection = collect($fallbackTopics)->map(function($t, $idx) use ($deptUpper, $deptInfo, $divisionOnly) {
                return (object)[
                    'TopicNo' => 'TR' . str_pad($idx + 1, 4, '0', STR_PAD_LEFT),
                    'Topic' => $t,
                    'Dept' => $deptUpper,
                    'Division' => $divisionOnly ? $deptInfo['div'] : '-',
                    'FreqLabel' => 'General',
                    'FreqMonths' => 0,
                    'SOPNo' => ''
                ];
            });
        }

        // Bersihkan dan sediakan empNo unik
        $allEmpNosWithAliases = array_values(array_unique(array_map('strtoupper', array_map('trim', $empNos))));

        // 3. Sejarah latihan pekerja dari HR_0020 dan HR_0027/HR_0026 (tempatan + SQLSRV, had masa >= 2022)
        $records20 = DB::table('HR_0020')
            ->whereIn(DB::raw('UPPER(TRIM(EmpNo))'), array_map('strtoupper', $allEmpNosWithAliases))
            ->whereDate('TDate', '>=', '2022-01-01')
            ->select('EmpNo', 'Title', 'TDate', 'Category', 'Status', 'TopicNo', 'SOPNo')
            ->get();

        try {
            $srvRecords20 = DB::connection('sqlsrv')->table('HR_0020')
                ->whereIn(DB::raw('UPPER(LTRIM(RTRIM(EmpNo)))'), array_map('strtoupper', $allEmpNosWithAliases))
                ->whereDate('TDate', '>=', '2022-01-01')
                ->select('EmpNo', 'Title', 'TDate', 'Category', 'Status', 'TopicNo', 'SOPNo')
                ->get();
            $records20 = $records20->concat($srvRecords20)->unique(function($item) {
                return strtoupper(trim($item->EmpNo ?? '')) . '|' . strtoupper(trim($item->TopicNo ?? '')) . '|' . strtoupper(trim($item->Title ?? '')) . '|' . substr((string)($item->TDate ?? ''), 0, 10);
            })->values();
        } catch (\Exception $e) {}

        $records27 = DB::table('HR_0027 as p')
            ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
            ->whereIn(DB::raw('UPPER(TRIM(p.EmpNo))'), array_map('strtoupper', $allEmpNosWithAliases))
            ->whereDate('t.TSDate', '>=', '2022-01-01')
            ->select('p.EmpNo', 't.TName as Title', 't.OJTNo', 't.TSDate as TDate', 'p.Status')
            ->get();

        // 4. Bina Grid Matriks & Kira Tempoh Sah / Luput
        $matrixRows = [];
        $totalCells = count($employees) * count($topicsCollection);
        $validCells = 0;
        $lapsedCells = 0;
        $pendingCells = 0;

        $topicsMetadata = [];
        foreach ($topicsCollection as $t) {
            $topicsMetadata[] = [
                'topic_no' => $t->TopicNo,
                'topic' => $t->Topic,
                'dept' => $t->Dept,
                'frequency' => $t->FreqLabel,
                'sop_no' => $t->SOPNo ?? ''
            ];
        }

        foreach ($employees as $emp) {
            $eNo = trim($emp->EmpNo);
            $eNoClean = strtoupper($eNo);
            $staffEmpNos = [$eNoClean];

            $staff20 = $records20->filter(function($r) use ($staffEmpNos) { return in_array(strtoupper(trim($r->EmpNo)), $staffEmpNos); });
            $staff27 = $records27->filter(function($r) use ($staffEmpNos) { return in_array(strtoupper(trim($r->EmpNo)), $staffEmpNos); });

            $cells = [];
            $staffValid = 0;
            $staffLapsed = 0;

            foreach ($topicsCollection as $top) {
                $tNo = strtoupper(trim($top->TopicNo));
                $tTitle = strtoupper(trim($top->Topic));

                // Pemadanan tajuk pintar terhadap HR_0020
                $m20 = $staff20->filter(function($r) use ($tTitle, $tNo) {
                    $t = strtoupper(trim($r->Title));
                    $rNo = strtoupper(trim($r->TopicNo ?? ''));
                    if (!empty($rNo) && ($rNo === $tNo || ($tNo === 'TR3396' && $rNo === 'TR0078') || ($tNo === 'TR0078' && $rNo === 'TR3396'))) return true;
                    return $t === $tTitle || str_contains($t, $tTitle) || str_contains($tTitle, $t);
                })->sort(function($a, $b) {
                    $statusA = strtoupper(trim($a->Status ?? ''));
                    $statusB = strtoupper(trim($b->Status ?? ''));
                    $isCompA = in_array($statusA, ['COMPETENCE', 'COMPETENT', 'PASSED', 'VERIFIED']);
                    $isCompB = in_array($statusB, ['COMPETENCE', 'COMPETENT', 'PASSED', 'VERIFIED']);
                    if ($isCompA && !$isCompB) return -1;
                    if (!$isCompA && $isCompB) return 1;
                    return strcmp($b->TDate ?? '', $a->TDate ?? '');
                })->first();

                // Pemadanan pintar terhadap HR_0027
                $m27 = $staff27->filter(function($r) use ($tTitle, $tNo) {
                    $t = strtoupper(trim($r->Title));
                    $o = strtoupper(trim($r->OJTNo ?? ''));
                    return $t === $tTitle || str_contains($t, $tTitle) || str_contains($tTitle, $t) || 
                           (!empty($tNo) && ($o === $tNo || ($tNo === 'TR3396' && $o === 'TR0078') || ($tNo === 'TR0078' && $o === 'TR3396')));
                })->sortByDesc('TDate')->first();

                $latestDate = null;
                if ($m20 && $m20->TDate) $latestDate = $m20->TDate;
                if ($m27 && $m27->TDate) {
                    if (!$latestDate || $m27->TDate > $latestDate) $latestDate = $m27->TDate;
                }

                if ($latestDate) {
                    $validityMonths = $top->FreqMonths > 0 ? (int)$top->FreqMonths : null;
                    $formattedDate = Carbon::parse($latestDate)->format('Y-m-d');
                    $monthsElapsed = Carbon::parse($latestDate)->diffInMonths(Carbon::now());

                    if ($validityMonths !== null && $monthsElapsed > $validityMonths) {
                        $cells[$tNo] = [
                            'status' => 'LAPSED',
                            'badge_class' => 'badge-danger',
                            'label' => 'LAPSED',
                            'date' => $formattedDate,
                            'date_display' => $this->formatReportDate($formattedDate),
                            'freq' => $top->FreqLabel,
                            'months_ago' => round($monthsElapsed, 1),
                            'overdue_info' => 'Validity exceeded (' . $validityMonths . 'm limit, trained ' . round($monthsElapsed, 1) . 'm ago)'
                        ];
                        $lapsedCells++;
                        $staffLapsed++;
                    } else {
                        $cells[$tNo] = [
                            'status' => 'PASSED',
                            'badge_class' => 'badge-success',
                            'label' => 'QUALIFIED',
                            'date' => $formattedDate,
                            'date_display' => $this->formatReportDate($formattedDate),
                            'freq' => $top->FreqLabel,
                            'months_ago' => round($monthsElapsed, 1),
                            'overdue_info' => 'Valid (Trained ' . round($monthsElapsed, 1) . 'm ago)'
                        ];
                        $validCells++;
                        $staffValid++;
                    }
                } else {
                    $cells[$tNo] = [
                        'status' => 'NOT_STARTED',
                        'badge_class' => 'badge-secondary',
                        'label' => 'PENDING',
                        'date' => '-',
                        'freq' => '-',
                        'months_ago' => null,
                        'overdue_info' => 'Not trained'
                    ];
                    $pendingCells++;
                }
            }

            $matrixRows[] = [
                'EmpNo' => $eNo,
                'EmpName' => trim($emp->EmpName),
                'Post' => trim($emp->Post ?? 'STAFF'),
                'Dept' => trim($emp->Dept ?? '-'),
                'Sec' => trim($emp->Sec ?? '-'),
                'qualified_count' => $staffValid,
                'lapsed_count' => $staffLapsed,
                'completion_pct' => count($topicsCollection) > 0 ? round(($staffValid / count($topicsCollection)) * 100) : 0,
                'cells' => $cells
            ];
        }

        $overallPct = $totalCells > 0 ? round(($validCells / $totalCells) * 100, 1) : 0;

        return response()->json([
            'dept' => $dept,
            'scope_type' => $scopeType,
            'scope_code' => $scopeCode,
            'topics' => $topicsCollection->pluck('Topic')->map(function($t){ return trim($t); })->toArray(),
            'topics_meta' => $topicsMetadata,
            'rows' => $matrixRows,
            'stats' => [
                'total_staff' => count($employees),
                'total_topics' => count($topicsCollection),
                'valid_count' => $validCells,
                'lapsed_count' => $lapsedCells,
                'pending_count' => $pendingCells,
                'overall_competency' => $overallPct . '%'
            ]
        ]);
    }

    /**
     * 10. Matriks Latihan Di Tempat Kerja (OJT) mengikut No Pekerja (HGR1-10)
     * Matriks Kompetensi Tab Silang Individu yang disesuaikan untuk pekerja tunggal.
     */
    private function getEmployeeOjtMatrix(Request $request)
    {
        $empno = trim($request->query('empno', ''));
        if (empty($empno)) {
            return response()->json(['error' => 'Employee number is required.'], 400);
        }

        // 1. Profil Pekerja
        $emp = DB::table('SY_0100')
            ->where('EmpNo', $empno)
            ->orWhere('EmpNo', trim($empno))
            ->first();

        if (!$emp) {
            try {
                $emp = DB::connection('sqlsrv')->table('SY_0100')
                    ->where('EmpNo', $empno)
                    ->first();
            } catch (\Exception $e) {}
        }

        if (!$emp) {
            return response()->json(['error' => "Employee '{$empno}' not found in employee records."], 404);
        }

        $empno = trim($emp->EmpNo ?? $emp->empno ?? $empno);
        $empDept = strtoupper(trim($emp->Dept ?? $emp->dept ?? ''));
        $empDiv = strtoupper(trim($emp->Div ?? $emp->div ?? ''));
        $empSec = strtoupper(trim($emp->seccode ?? $emp->Sec ?? $emp->sec ?? ''));
        $empPost = strtoupper(trim($emp->Post ?? $emp->post ?? 'STAFF'));
        $empGrade = strtoupper(trim($emp->Grade ?? $emp->grade ?? ''));
        $joinDate = $emp->D_Join ?? $emp->d_join ?? $emp->JoinDate ?? null;

        $employeeInfo = [
            'EmpNo' => $empno,
            'EmpName' => trim($emp->EmpName ?? $emp->empname ?? 'N/A'),
            'Dept' => $empDept ?: 'N/A',
            'Div' => $empDiv ?: 'N/A',
            'Sec' => $empSec ?: 'N/A',
            'Post' => $empPost ?: 'N/A',
            'Grade' => $empGrade ?: 'N/A',
            'JoinDate' => $joinDate ? $this->formatReportDate($joinDate) : 'N/A'
        ];

        // 2. Pemetaan Sinonim Jabatan (Struktur IT aktif: IFT, IFS, ITO, DIG, SDM)
        $deptCodes = [$empDept];
        if (in_array($empDept, ['IFT', 'IFS', 'ITO', 'DIG', 'SDM'])) {
            $deptCodes = array_unique(array_filter([$empDept, $empSec, 'IFS', 'ITO', 'DIG', 'IFT']));
        } elseif (in_array($empDept, ['CEL', 'QMT', 'QES', 'SEL', 'QEM', 'QA', 'QC'])) {
            $deptCodes = ['CEL', 'QMT', 'QES', 'SEL', 'QEM', 'QA', 'QC'];
        } elseif (in_array($empDept, ['MAN', 'PR1', 'PR2', 'PRJ', 'RAF', 'RDV', 'PRD'])) {
            $deptCodes = ['MAN', 'PR1', 'PR2', 'PRJ', 'RAF', 'RDV', 'PRD'];
        }

        // 3. Dapatkan Sejarah Selesai untuk Pekerja ini (had masa >= 2022)
        $empNos = [strtoupper(trim($empno))];

        $history20 = DB::table('HR_0020')
            ->whereIn(DB::raw('UPPER(TRIM(EmpNo))'), $empNos)
            ->whereDate('TDate', '>=', '2022-01-01')
            ->select('TDate', 'Title', 'Category', 'Trainer', 'Venue', 'Status', 'TopicNo', 'SOPNo')
            ->get();

        try {
            $srvHistory20 = DB::connection('sqlsrv')->table('HR_0020')
                ->whereIn(DB::raw('UPPER(LTRIM(RTRIM(EmpNo)))'), $empNos)
                ->whereDate('TDate', '>=', '2022-01-01')
                ->select('TDate', 'Title', 'Category', 'Trainer', 'Venue', 'Status', 'TopicNo', 'SOPNo')
                ->get();
            $history20 = $history20->concat($srvHistory20)->unique(function($item) {
                return strtoupper(trim($item->TopicNo ?? '')) . '|' . strtoupper(trim($item->Title ?? '')) . '|' . substr((string)($item->TDate ?? ''), 0, 10);
            });
        } catch (\Exception $e) {}

        // 3b. Dapatkan Rekod Selesai Secara Langsung dari AINEdu (Kedua-dua Kursus & Kuiz)
        try {
            $ainUser = DB::connection('ainedu')->table('users')
                ->where('user_login', $empno)
                ->orWhere('user_login', strtolower($empno))
                ->first();

            if ($ainUser) {
                // Kursus yang telah selesai
                $ainCourses = DB::connection('ainedu')->table('comments as c')
                    ->join('posts as cp', 'c.comment_post_ID', '=', 'cp.ID')
                    ->where('c.user_id', $ainUser->ID)
                    ->where('c.comment_type', 'course_completed')
                    ->select('cp.post_title as Title', 'c.comment_date as TDate')
                    ->get();

                foreach ($ainCourses as $ac) {
                    $history20->push((object)[
                        'TDate' => substr($ac->TDate, 0, 10),
                        'Title' => trim($ac->Title),
                        'Category' => 'Online / E-Learning',
                        'Trainer' => 'AINEdu E-Learning',
                        'Venue' => 'AINEdu Online Portal',
                        'Status' => 'Competence',
                        'TopicNo' => 'AINEDU',
                        'SOPNo' => 'AINEDU-LMS'
                    ]);
                }

                // Kuiz yang lulus
                $prefix = DB::connection('ainedu')->getTablePrefix();
                $qaAlias = !empty($prefix) ? $prefix . 'qa' : 'qa';
                $ainQuizzes = DB::connection('ainedu')->table('tutor_quiz_attempts as qa')
                    ->join('posts as qp', 'qa.quiz_id', '=', 'qp.ID')
                    ->where('qa.user_id', $ainUser->ID)
                    ->where('qa.attempt_status', 'attempt_ended')
                    ->whereRaw("{$qaAlias}.earned_marks >= ({$qaAlias}.total_marks * 0.5)")
                    ->select('qp.post_title as Title', 'qa.attempt_ended_at as TDate')
                    ->get();

                foreach ($ainQuizzes as $aq) {
                    $history20->push((object)[
                        'TDate' => substr($aq->TDate, 0, 10),
                        'Title' => trim($aq->Title),
                        'Category' => 'Online / E-Learning',
                        'Trainer' => 'AINEdu E-Learning',
                        'Venue' => 'AINEdu Online Portal',
                        'Status' => 'Competence',
                        'TopicNo' => 'AINEDU',
                        'SOPNo' => 'AINEDU-LMS'
                    ]);
                }
            }
        } catch (\Exception $e) {}

        $history27 = DB::table('HR_0027 as p')
            ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
            ->whereIn(DB::raw('UPPER(TRIM(p.EmpNo))'), $empNos)
            ->whereDate('t.TSDate', '>=', '2022-01-01')
            ->select(
                't.TSDate as TDate',
                't.TName as Title',
                't.OJTNo',
                't.Trainer',
                't.Venue',
                'p.Status',
                'p.quiz_score',
                'p.quiz_remarks',
                'p.OJT_Score',
                'p.OJT_Status'
            )
            ->get();

        $evals = DB::table('te_0001')
            ->whereIn(DB::raw('UPPER(TRIM(empno))'), $empNos)
            ->get();

        // 4. Dapatkan Topik OJT Teras Am (DivCode = 'ALL' -> 14 topik pematuhan korporat)
        $genTopicNos = DB::table('IN_0150B')
            ->where('DivCode', 'ALL')
            ->pluck('TopicNo')
            ->map(fn($t) => trim($t))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (empty($genTopicNos)) {
            try {
                $genTopicNos = DB::connection('sqlsrv')->table('IN_0150B')
                    ->where('DivCode', 'ALL')
                    ->pluck('TopicNo')
                    ->map(fn($t) => trim($t))
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
            } catch (\Exception $e) {}
        }

        $generalTopicsQuery = DB::table('training_topics')
            ->where('is_active', 1)
            ->whereIn('topic_no', $genTopicNos)
            ->orderBy('topic_no')
            ->get();

        // Sandaran ke IN_0150A untuk sebarang topik am yang tiada dalam training_topics tempatan
        $foundGenNos = $generalTopicsQuery->pluck('topic_no')->map(fn($t) => trim($t))->toArray();
        $missingGenNos = array_diff($genTopicNos, $foundGenNos);
        if (!empty($missingGenNos)) {
            $inA = DB::table('IN_0150A')->whereIn(DB::raw('trim(TopicNo)'), $missingGenNos)->get();
            if ($inA->isEmpty()) {
                try {
                    $inA = DB::connection('sqlsrv')->table('IN_0150A')->whereIn(DB::raw('trim(TopicNo)'), $missingGenNos)->get();
                } catch (\Exception $e) {}
            }
            $extraGen = $inA->map(function($a) {
                return (object)[
                    'topic_no' => trim($a->TopicNo),
                    'title' => trim($a->Topic),
                    'sop_no' => '-',
                    'frequency' => 'LIFETIME',
                    'frequency_months' => 0
                ];
            });
            $generalTopicsQuery = $generalTopicsQuery->concat($extraGen);
        }

        $generalTopics = $generalTopicsQuery->unique('topic_no')->sortBy('topic_no')->values();

        // 5. Dapatkan Topik OJT Teknikal Jabatan / Seksyen
        // Sumber Utama: Padanan tepat jawatan & seksyen dalam IN_0150H (cth. OJT-OFR-IFS-SDM-162)
        $ojtHTopics = DB::table('IN_0150H')
            ->where(function($q) use ($empDiv) {
                if ($empDiv && $empDiv !== 'N/A') $q->where('DivCode', $empDiv);
            })
            ->where(function($q) use ($empDept) {
                if ($empDept && $empDept !== 'N/A') $q->where('DeptCode', $empDept);
            })
            ->where(function($q) use ($empSec) {
                if ($empSec && $empSec !== 'N/A' && $empSec !== '-') $q->where('SectCode', $empSec);
            })
            ->where(function($q) use ($empPost) {
                if ($empPost && $empPost !== 'N/A') $q->where('Position', $empPost);
            })
            ->pluck('TopicNo')
            ->map(fn($t) => trim($t))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (empty($ojtHTopics)) {
            try {
                $ojtHTopics = DB::connection('sqlsrv')->table('IN_0150H')
                    ->where(function($q) use ($empDiv) {
                        if ($empDiv && $empDiv !== 'N/A') $q->where('DivCode', $empDiv);
                    })
                    ->where(function($q) use ($empDept) {
                        if ($empDept && $empDept !== 'N/A') $q->where('DeptCode', $empDept);
                    })
                    ->where(function($q) use ($empSec) {
                        if ($empSec && $empSec !== 'N/A' && $empSec !== '-') $q->where('SectCode', $empSec);
                    })
                    ->where(function($q) use ($empPost) {
                        if ($empPost && $empPost !== 'N/A') $q->where('Position', $empPost);
                    })
                    ->pluck('TopicNo')
                    ->map(fn($t) => trim($t))
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
            } catch (\Exception $e) {}
        }

        $allowedDeptTopicNos = [];
        if (!empty($ojtHTopics)) {
            $allowedDeptTopicNos = $ojtHTopics;
        } else {
            // Sandaran: Semak IN_0150B dan tapis mengikut kelayakan Gred dari IN_0150E
            $deptTopicNos = DB::table('IN_0150B')
                ->whereIn('DeptCode', $deptCodes)
                ->where('DivCode', '!=', 'ALL')
                ->distinct()
                ->pluck('TopicNo')
                ->map(fn($t) => trim($t))
                ->toArray();

            if (!empty($deptTopicNos)) {
                $gradeIdx = null;
                if (preg_match('/GRADE\s*(\d+)/i', $empGrade, $gm)) {
                    $gradeIdx = (int)$gm[1];
                }

                if ($gradeIdx && $gradeIdx >= 1 && $gradeIdx <= 12) {
                    $gradeCol = 'G' . $gradeIdx;
                    $matchingGradeTopics = DB::table('IN_0150E')
                        ->whereIn(DB::raw('trim(TopicNo)'), $deptTopicNos)
                        ->where(function($q) use ($gradeCol) {
                            $q->where($gradeCol, 'Y')
                              ->orWhere('Grade', '-')
                              ->orWhereNull('Grade');
                        })
                        ->pluck('TopicNo')
                        ->map(fn($t) => trim($t))
                        ->unique()
                        ->toArray();

                    $allowedDeptTopicNos = !empty($matchingGradeTopics) ? $matchingGradeTopics : $deptTopicNos;
                } else {
                    $allowedDeptTopicNos = $deptTopicNos;
                }
            }
        }

        $deptTopicsQuery = DB::table('training_topics')
            ->where('is_active', 1)
            ->whereIn('topic_no', $allowedDeptTopicNos)
            ->whereNotIn('topic_no', $generalTopics->pluck('topic_no')->toArray())
            ->orderBy('topic_no')
            ->get();

        // Sandaran ke IN_0150A jika ada topik jabatan yang tiada dalam training_topics tempatan
        $foundDeptNos = $deptTopicsQuery->pluck('topic_no')->map(fn($t) => trim($t))->toArray();
        $missingDeptNos = array_diff($allowedDeptTopicNos, $foundDeptNos);
        if (!empty($missingDeptNos)) {
            $inA = DB::table('IN_0150A')->whereIn(DB::raw('trim(TopicNo)'), $missingDeptNos)->get();
            if ($inA->isEmpty()) {
                try {
                    $inA = DB::connection('sqlsrv')->table('IN_0150A')->whereIn(DB::raw('trim(TopicNo)'), $missingDeptNos)->get();
                } catch (\Exception $e) {}
            }
            $extraDept = $inA->map(function($a) {
                return (object)[
                    'topic_no' => trim($a->TopicNo),
                    'title' => trim($a->Topic),
                    'sop_no' => '-',
                    'frequency' => 'LIFETIME',
                    'frequency_months' => 0
                ];
            });
            $deptTopicsQuery = $deptTopicsQuery->concat($extraDept);
        }

        $deptTopics = $deptTopicsQuery->unique('topic_no')->sortBy('topic_no')->values();

        // Dapatkan nombor SOP rasmi lebih awal daripada IN_0150F
        $allTopicNosToMap = array_unique(array_merge(
            $generalTopics->pluck('topic_no')->map(fn($t) => trim($t))->toArray(),
            $deptTopics->pluck('topic_no')->map(fn($t) => trim($t))->toArray()
        ));
        $sopMap = [];
        try {
            $sopRows = DB::table('IN_0150F')->whereIn(DB::raw('trim(TopicNo)'), $allTopicNosToMap)->get();
            if ($sopRows->isEmpty()) {
                $sopRows = DB::connection('sqlsrv')->table('IN_0150F')->whereIn(DB::raw('trim(TopicNo)'), $allTopicNosToMap)->get();
            }
            foreach ($sopRows as $sr) {
                $sopMap[trim($sr->TopicNo)] = trim($sr->SOPNo);
            }
        } catch (\Exception $e) {}

        // Sinonim kata kunci tajuk Kursus dan Kuiz AINEdu bagi topik wajib
        $aineduKeywords = [
            'TR0002' => ['PRODUK AIN MEDICARE', 'AIN MEDICARE PRODUCT', 'INTRODUCTION TO AIN MEDICARE'],
            'TR0020' => ['BASIC MICROBIOLOGY', 'ASAS MIKROBIOLOGI', 'MICROBIOLOGY AND CONTAMINATION'],
            'TR0021' => ['PERANTI PERUBATAN', 'MEDICAL DEVICES', 'ISO 13485', 'ISO13485'],
            'TR0059' => ['ALAM SEKITAR', 'ENVIRONMENTAL', 'ISO 14001', 'ISO14001', 'EMS'],
            'TR0070' => ['INDUCTION', 'INDUKSI'],
            'TR0205' => ['AMALAN PENGILANGAN BAIK', 'GOOD MANUFACTURING PRACTICE', 'CGMP', 'GMP'],
            'TR0213' => ['KESELAMATAN DAN KESIHATAN PEKERJA', 'OCCUPATIONAL SAFETY AND HEALTH', 'SAFETY AND HEALTH', 'OSH'],
            'TR0629' => ['PENGURUSAN HALAL', 'JAMINAN HALAL', 'HALAL'],
            'TR1288' => ['ISO 9001', 'ISO9001'],
            'TR3394' => ['PRODUCT COMPLAINT', 'ADUAN PRODUK'],
            'TR3395' => ['DATA INTEGRITY', 'INTEGRITI DATA', 'BEHAVIOURAL GMP'],
            'TR3396' => ['INTRODUCTION TO IT SERVICES', 'IT SERVICES'],
            'TR0078' => ['INTRODUCTION TO IT SERVICES', 'IT SERVICES'],
            'TR3457' => ['GANGGUAN SEKSUAL', 'SEXUAL HARASSMENT'],
            'TR3458' => ['ANTI-BRIBERY', 'ANTI-CORRUPTION', 'RASUAH', 'ABAC'],
        ];

        // Penutup Penilai Pembantu
        $evaluateTopics = function($topicsList, $history20, $history27, $evals, $categoryLabel) use ($sopMap, $aineduKeywords) {
            $rows = [];
            foreach ($topicsList as $t) {
                $tNo = strtoupper(trim($t->topic_no));
                $tTitle = strtoupper(trim($t->title));
                $targetSop = $sopMap[$tNo] ?? trim($t->sop_no ?? '');
                $targetKeywords = $aineduKeywords[$tNo] ?? [];

                // 1. Padanan pintar dalam HR_0020 (mengikut TopicNo, SOPNo, Tajuk, atau kata kunci AINEdu)
                $m20 = $history20->filter(function($r) use ($tNo, $tTitle, $targetSop, $targetKeywords) {
                    $rNo = strtoupper(trim($r->TopicNo ?? ''));
                    $rTitle = strtoupper(trim($r->Title ?? ''));
                    $rSop = strtoupper(trim($r->SOPNo ?? ''));

                    // Padanan TopicNo langsung (termasuk TR0078 sebagai sinonim Perkhidmatan IT untuk TR3396)
                    if (!empty($rNo) && ($rNo === $tNo || ($tNo === 'TR3396' && $rNo === 'TR0078') || ($tNo === 'TR0078' && $rNo === 'TR3396'))) return true;
                    if (!empty($targetSop) && $targetSop !== '-' && !empty($rSop) && $rSop !== '-' && ($rSop === strtoupper($targetSop) || str_contains($rSop, strtoupper($targetSop)) || str_contains(strtoupper($targetSop), $rSop))) return true;
                    if (!empty($rTitle) && ($rTitle === $tTitle || str_contains($rTitle, $tTitle) || str_contains($tTitle, $rTitle))) return true;
                    foreach ($targetKeywords as $kw) {
                        if (str_contains($rTitle, strtoupper($kw))) return true;
                    }
                    return false;
                })->sort(function($a, $b) {
                    $statusA = strtoupper(trim($a->Status ?? ''));
                    $statusB = strtoupper(trim($b->Status ?? ''));
                    $isCompA = in_array($statusA, ['COMPETENCE', 'COMPETENT', 'PASSED', 'VERIFIED']);
                    $isCompB = in_array($statusB, ['COMPETENCE', 'COMPETENT', 'PASSED', 'VERIFIED']);
                    if ($isCompA && !$isCompB) return -1;
                    if (!$isCompA && $isCompB) return 1;
                    return strcmp($b->TDate ?? '', $a->TDate ?? '');
                })->first();

                // Semak juga HR_0020 untuk rekod kuiz khusus
                $mQuiz20 = $history20->filter(function($r) use ($tTitle, $targetKeywords) {
                    $rTitle = strtoupper(trim($r->Title ?? ''));
                    if (str_starts_with($rTitle, 'KUIZ ') || str_starts_with($rTitle, 'QUIZ ') || str_contains($rTitle, 'KUIZ') || str_contains($rTitle, 'QUIZ')) {
                        foreach ($targetKeywords as $kw) {
                            if (str_contains($rTitle, strtoupper($kw))) return true;
                        }
                        if (str_contains($rTitle, substr($tTitle, 0, 15))) return true;
                    }
                    return false;
                })->sortByDesc('TDate')->first();

                // 2. Padanan pintar dalam HR_0027
                $m27 = $history27->filter(function($r) use ($tNo, $tTitle) {
                    $rNo = strtoupper(trim($r->OJTNo ?? ''));
                    $rTitle = strtoupper(trim($r->Title ?? ''));
                    return (!empty($rNo) && ($rNo === $tNo || ($tNo === 'TR3396' && $rNo === 'TR0078') || ($tNo === 'TR0078' && $rNo === 'TR3396'))) || 
                           (!empty($rTitle) && ($rTitle === $tTitle || str_contains($rTitle, $tTitle) || str_contains($tTitle, $rTitle)));
                })->sortByDesc('TDate')->first();

                // 3. Padanan pintar dalam te_0001 (penilaian TEE)
                $mTe = $evals->filter(function($ev) use ($tTitle) {
                    $evTopic = strtoupper(trim($ev->topic ?? ''));
                    return !empty($evTopic) && ($evTopic === $tTitle || str_contains($evTopic, $tTitle) || str_contains($tTitle, $evTopic));
                })->sortByDesc('entryin')->first();

                $latestDate = null;
                $trainer = '-';
                $remarks = '';
                $quizScore = '';
                $ojtStatus = '';
                $sopNo = trim($t->sop_no ?? '');
                if (empty($sopNo) || $sopNo === '-') {
                    $sopNo = $sopMap[$tNo] ?? trim($m20->SOPNo ?? '-');
                }

                if ($mQuiz20) {
                    $quizScore = 'Passed';
                    if (!$latestDate) $latestDate = $mQuiz20->TDate;
                    if ($trainer === '-') $trainer = trim($mQuiz20->Trainer ?? 'AINEdu E-Learning');
                }

                if ($m20 && $m20->TDate) {
                    $latestDate = $m20->TDate;
                    $trainer = trim($m20->Trainer ?? '-');
                    $remarks = trim($m20->Status ?? 'Competence');
                    $m20Status = strtoupper(trim($m20->Status ?? ''));
                    if ($m20Status === 'COMPETENCE' || $m20Status === 'COMPETENT' || str_contains(strtoupper($m20->Venue ?? ''), 'AINEDU')) {
                        if (empty($quizScore)) $quizScore = 'Passed';
                    }
                }

                if ($m27 && $m27->TDate) {
                    if (!$latestDate || $m27->TDate > $latestDate) {
                        $latestDate = $m27->TDate;
                        $trainer = trim($m27->Trainer ?? $trainer);
                        $remarks = trim($m27->Status ?? $remarks);
                    }
                    if (!empty($m27->quiz_score)) $quizScore = trim($m27->quiz_score);
                    if (!empty($m27->OJT_Status)) $ojtStatus = trim($m27->OJT_Status);
                }

                if ($mTe && $mTe->entryin) {
                    if (!$latestDate || $mTe->entryin > $latestDate) {
                        $latestDate = $mTe->entryin;
                        $trainer = trim($mTe->ename ?: ($mTe->trainer_name ?? $trainer));
                        $remarks = 'TEE ' . strtoupper(trim($mTe->status ?? ''));
                    }
                }

                // Pengiraan Berkala & Tempoh Sah
                $freq = strtoupper(trim($t->frequency ?? 'LIFETIME'));
                $freqMonths = (int)($t->frequency_months ?? 0);
                if ($freq === 'ANNUAL' && $freqMonths === 0) $freqMonths = 12;

                $status = 'PENDING';
                $statusLabel = 'NOT TRAINED';
                $badgeClass = 'badge-secondary';
                $formattedDate = '-';
                $validityNote = 'Training Required';

                if ($latestDate) {
                    $formattedDate = Carbon::parse($latestDate)->format('Y-m-d');
                    $monthsElapsed = Carbon::parse($latestDate)->diffInMonths(Carbon::now());

                    if ($freqMonths > 0 && $monthsElapsed > $freqMonths) {
                        $status = 'LAPSED';
                        $statusLabel = 'LAPSED / DUE';
                        $badgeClass = 'badge-danger';
                        $validityNote = "Validity {$freqMonths}m exceeded (completed " . round($monthsElapsed, 1) . "m ago)";
                    } else {
                        $status = 'QUALIFIED';
                        $statusLabel = 'QUALIFIED';
                        $badgeClass = 'badge-success';
                        $validityNote = $freqMonths > 0 ? "Valid (completed " . round($monthsElapsed, 1) . "m ago)" : "Lifetime Qualification";
                    }
                }

                $rows[] = [
                    'topic_no' => $tNo,
                    'title' => trim($t->title),
                    'sop_no' => $sopNo ?: '-',
                    'category' => $categoryLabel,
                    'frequency' => $freq ?: 'LIFETIME',
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'badge_class' => $badgeClass,
                    'completion_date' => $formattedDate,
                    'completion_date_display' => $this->formatReportDate($formattedDate),
                    'validity_note' => $validityNote,
                    'trainer' => $trainer,
                    'remarks' => $remarks ?: '-',
                    'quiz_score' => $quizScore,
                    'ojt_status' => $ojtStatus
                ];
            }
            return $rows;
        };

        $generalEvaluated = $evaluateTopics($generalTopics, $history20, $history27, $evals, 'General Core');
        $deptEvaluated = $evaluateTopics($deptTopics, $history20, $history27, $evals, 'Technical OJT');

        $allTopics = array_merge($generalEvaluated, $deptEvaluated);
        $totalModules = count($allTopics);
        $qualifiedCount = count(array_filter($allTopics, fn($x) => $x['status'] === 'QUALIFIED'));
        $lapsedCount = count(array_filter($allTopics, fn($x) => $x['status'] === 'LAPSED'));
        $pendingCount = count(array_filter($allTopics, fn($x) => $x['status'] === 'PENDING'));
        $competencyRate = $totalModules > 0 ? round(($qualifiedCount / $totalModules) * 100, 1) : 0;

        $stats = [
            'total_modules' => $totalModules,
            'general_count' => count($generalEvaluated),
            'dept_count' => count($deptEvaluated),
            'qualified_count' => $qualifiedCount,
            'lapsed_count' => $lapsedCount,
            'pending_count' => $pendingCount,
            'competency_rate' => $competencyRate . '%'
        ];

        return response()->json([
            'employee' => $employeeInfo,
            'stats' => $stats,
            'general_topics' => $generalEvaluated,
            'dept_topics' => $deptEvaluated
        ]);
    }

    /**
     * 5. Matriks Jurang Pemindahan Kakitangan (Analisis Jurang Pemindahan)
     */
    private function getStaffTransferGap(Request $request)
    {
        $empno = trim($request->query('empno', ''));
        $targetDept = trim($request->query('target_dept', ''));
        $targetSection = trim($request->query('target_section', ''));

        if (empty($empno) || empty($targetDept)) {
            return response()->json(['error' => 'Employee number and target department are required.'], 400);
        }

        // Sokong sinonim IFT / IFS
        $targetDeptList = [$targetDept];
        if (in_array(strtoupper($targetDept), ['IFT', 'IFS', 'IT'])) {
            $targetDeptList = ['IFT', 'IFS', 'ITO', 'IT'];
        }

        // 1. Maklumat Pekerja Semasa
        $emp = DB::table('SY_0100')
            ->where('EmpNo', $empno)
            ->orWhere('empno', $empno)
            ->first();

        $employeeInfo = [
            'EmpNo' => $empno,
            'EmpName' => $emp ? trim($emp->EmpName ?? $emp->empname ?? 'N/A') : $empno,
            'CurrentDept' => $emp ? trim($emp->Dept ?? 'N/A') : 'N/A',
            'CurrentPost' => $emp ? trim($emp->Post ?? 'N/A') : 'N/A',
            'CurrentSec' => $emp ? trim($emp->seccode ?? $emp->Sec ?? 'N/A') : 'N/A',
            'TargetDept' => $targetDept,
            'TargetSec' => $targetSection ?: 'ALL'
        ];

        // 2. Semua OJT yang telah diselesaikan oleh pekerja ini (dari HR_0020 dan HR_0027/HR_0026, had masa >= 2022)
        $completed20 = DB::table('HR_0020')
            ->where(DB::raw('trim(EmpNo)'), $empno)
            ->whereDate('TDate', '>=', '2022-01-01')
            ->select('Title', 'TDate', 'Category')
            ->get();

        $completed27 = DB::table('HR_0027 as p')
            ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
            ->where(DB::raw('trim(p.EmpNo)'), $empno)
            ->whereDate('t.TSDate', '>=', '2022-01-01')
            ->select('t.TName as Title', 't.OJTNo', 't.TSDate as TDate')
            ->get();

        $completedList = collect();
        foreach ($completed20 as $c) {
            $completedList->push([
                'title' => trim($c->Title),
                'date' => $c->TDate ? Carbon::parse($c->TDate)->format('Y-m-d') : 'PASSED',
                'category' => trim($c->Category ?? 'OJT')
            ]);
        }
        foreach ($completed27 as $c) {
            $completedList->push([
                'title' => trim($c->Title),
                'date' => $c->TDate ? Carbon::parse($c->TDate)->format('Y-m-d') : 'PASSED',
                'category' => 'OJT'
            ]);
        }

        // 3. Topik OJT yang Diperlukan dalam Jabatan Sasaran (Utamakan kod Kurikulum OJT moden TR...)
        $ojtProgs = DB::table('ojt_programs')
            ->where(function($q) use ($targetDeptList, $targetDept) {
                $q->whereIn('dept_code', $targetDeptList)
                  ->orWhereIn('division_code', $targetDeptList)
                  ->orWhere('dept_code', $targetDept)
                  ->orWhere('division_code', $targetDept);
            })
            ->pluck('ojt_code')
            ->toArray();

        $targetTopics = [];
        if (!empty($ojtProgs)) {
            $curricTopicNos = DB::table('ojt_curriculum')
                ->whereIn('ojt_code', $ojtProgs)
                ->pluck('topic_no')
                ->unique()
                ->toArray();

            if (!empty($curricTopicNos)) {
                $targetTopics = DB::table('training_topics')
                    ->whereIn('topic_no', $curricTopicNos)
                    ->where('is_active', 1)
                    ->pluck('title')
                    ->map(function($t) { return trim($t); })
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();
            }
        }

        // Sandaran ke IN_0150
        if (empty($targetTopics)) {
            $requiredTargetQuery = DB::table('IN_0150')
                ->whereIn('Dept', $targetDeptList);

            if (!empty($targetSection)) {
                $requiredTargetQuery->where(function($q) use ($targetSection) {
                    $q->where('Sect', $targetSection)->orWhereNull('Sect');
                });
            }

            $targetTopics = $requiredTargetQuery->pluck('Topic')
                ->map(function($t) { return trim($t); })
                ->filter()
                ->unique()
                ->values()
                ->toArray();
        }

        if (empty($targetTopics)) {
            // Sandaran: dapatkan topik berbeza yang pernah diselesaikan oleh kakitangan dalam jabatan sasaran
            $targetStaff = DB::table('SY_0100')->whereIn('Dept', $targetDeptList)->pluck('EmpNo')->toArray();
            $targetTopics = DB::table('HR_0020')
                ->whereIn(DB::raw('trim(EmpNo)'), $targetStaff)
                ->distinct()
                ->pluck('Title')
                ->map(function($t) { return trim($t); })
                ->take(15)
                ->toArray();
        }

        // 4. Pengiraan Perbezaan Set / Jurang:
        $qualified = [];
        $gaps = [];

        foreach ($targetTopics as $topic) {
            $tUpper = strtoupper(trim($topic));
            $matched = $completedList->filter(function($c) use ($tUpper) {
                $cUpper = strtoupper($c['title']);
                return $cUpper === $tUpper || str_contains($cUpper, $tUpper) || str_contains($tUpper, $cUpper);
            })->sortByDesc('date')->first();

            if ($matched) {
                $qualified[] = [
                    'topic' => $topic,
                    'status' => 'QUALIFIED',
                    'date_completed' => $matched['date'],
                    'date_completed_display' => $matched['date'] === 'PASSED' ? 'PASSED' : $this->formatReportDate($matched['date']),
                    'badge' => 'badge-success'
                ];
            } else {
                $gaps[] = [
                    'topic' => $topic,
                    'status' => 'TRAINING GAP',
                    'action' => 'Must complete OJT training before deployment',
                    'badge' => 'badge-danger'
                ];
            }
        }

        $totalRequired = count($targetTopics);
        $totalQualified = count($qualified);
        $totalGaps = count($gaps);
        $readinessPct = $totalRequired > 0 ? round(($totalQualified / $totalRequired) * 100) : 0;

        return response()->json([
            'employee' => $employeeInfo,
            'qualified' => $qualified,
            'gaps' => $gaps,
            'stats' => [
                'required_topics' => $totalRequired,
                'qualified_topics' => $totalQualified,
                'gap_count' => $totalGaps,
                'readiness_percentage' => $readinessPct . '%'
            ]
        ]);
    }

    /**
     * Khas: Cetak Rekod TEE (Senarai Penilaian TEE Langsung)
     */
    private function getTeeRecords(Request $request)
    {
        $search = trim($request->query('search', ''));
        $empno = trim($request->query('empno', ''));
        $topic = trim($request->query('topic', ''));
        $status = trim($request->query('status', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = DB::table('te_0001 as t')
            ->leftJoin('SY_0100 as e', DB::raw('trim(t.empno)'), '=', DB::raw('trim(e.EmpNo)'))
            ->leftJoin('SY_0100 as ev', DB::raw('trim(t.eemp)'), '=', DB::raw('trim(ev.EmpNo)'))
            ->select(
                't.teid', 't.refnum', 't.empno', 't.fullname', 'e.EmpName as trainee_name', 
                't.dept', 'e.Dept as trainee_dept', 't.sec',
                't.topic', 't.entryin as training_date', 't.tcategory', 't.radiocom', 't.totaleffective', 't.status',
                't.eemp as evaluator_no', 't.ename as eval_name_raw', 'ev.EmpName as evaluator_name', 't.dtevaluate as eval_date'
            );

        // 1. Tapis mengikut Nombor / Nama Pekerja (Carian Kakitangan Dinamik)
        if (!empty($empno)) {
            $query->where(function($q) use ($empno) {
                $q->where('t.empno', $empno)
                  ->orWhere(DB::raw('trim(t.empno)'), $empno)
                  ->orWhere('t.empno', 'like', "%{$empno}%")
                  ->orWhere('t.fullname', 'like', "%{$empno}%")
                  ->orWhere('e.EmpName', 'like', "%{$empno}%");
            });
        }

        // 2. Tapis mengikut Topik Latihan / Nombor Rujukan
        if (!empty($topic)) {
            $query->where(function($q) use ($topic) {
                $q->where('t.topic', 'like', "%{$topic}%")
                  ->orWhere('t.refnum', 'like', "%{$topic}%");
            });
        }

        // 3. Sandaran Carian Umum
        if (!empty($search) && empty($topic) && empty($empno)) {
            $query->where(function($q) use ($search) {
                $q->where('t.empno', 'like', "%{$search}%")
                  ->orWhere('t.fullname', 'like', "%{$search}%")
                  ->orWhere('e.EmpName', 'like', "%{$search}%")
                  ->orWhere('t.refnum', 'like', "%{$search}%")
                  ->orWhere('t.topic', 'like', "%{$search}%");
            });
        }

        // 4. Penapis Status
        if (!empty($status) && $status !== 'ALL') {
            if (strcasecmp($status, 'Evaluated') === 0) {
                $query->where(function($q) {
                    $q->where('t.status', 'like', '%Evaluated%')
                      ->orWhere('t.status', 'like', '%VERIFIED%');
                });
            } elseif (strcasecmp($status, 'To Evaluate') === 0) {
                $query->where('t.status', 'like', '%To Evaluate%');
            } elseif (strcasecmp($status, 'Overdue') === 0) {
                $query->where('t.status', 'like', '%Overdue%');
            } else {
                $query->where('t.status', $status);
            }
        }

        if ($dateFrom) {
            $query->where('t.entryin', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('t.entryin', '<=', $dateTo);
        }

        $records = $query->orderBy('t.entryin', 'desc')->take(500)->get();

        $formatted = $records->map(function($r) {
            $traineeName = trim($r->fullname ?: ($r->trainee_name ?? $r->empno));
            $evalName = trim($r->eval_name_raw ?: ($r->evaluator_name ?? $r->evaluator_no ?? 'UNASSIGNED'));
            $dept = trim($r->dept ?: ($r->trainee_dept ?? '-'));
            
            return [
                'teid' => $r->teid,
                'refnum' => trim($r->refnum ?: 'TEE-' . $r->teid),
                'empno' => trim($r->empno),
                'trainee_name' => $traineeName,
                'trainee_dept' => $dept,
                'topic' => trim($r->topic),
                'training_date' => $r->training_date ? Carbon::parse($r->training_date)->format('Y-m-d') : '-',
                'category' => trim($r->tcategory ?? 'OJT'),
                'method' => trim($r->radiocom ?: 'OJT Observation'),
                'score' => $r->totaleffective ? number_format((float)$r->totaleffective, 2) : '-',
                'status' => strtoupper(trim($r->status)),
                'evaluator_name' => $evalName,
                'print_url' => route('evaluations.print', $r->teid)
            ];
        });

        return response()->json([
            'total' => $formatted->count(),
            'records' => $formatted
        ]);
    }

    /**
     * 6. Matriks Tenaga Kerja vs Latihan Teras Am (HR_ManpowerTrainingDtN.rpt)
     * Tab silang menyeluruh semua kakitangan dalam Jabatan / Bahagian terhadap Topik Wajib Teras.
     */
    private function getManpowerTrainingMatrix(Request $request)
    {
        $dept = trim($request->query('dept', ''));
        $division = trim($request->query('division', ''));

        $deptUpper = strtoupper($dept);
        $divUpper = strtoupper($division);

        // Pemetaan sinonim jabatan (Struktur IT aktif: IFT, IFS, ITO, DIG, SDM)
        $deptMap = [
            'IFT'  => ['div' => 'IFT', 'depts' => ['IFT', 'IFS', 'ITO', 'DIG']],
            'IFS'  => ['div' => 'IFT', 'depts' => ['IFS', 'SDM', 'DNS', 'MMD']],
            'ITO'  => ['div' => 'IFT', 'depts' => ['ITO', 'TSM']],
            'DIG'  => ['div' => 'IFT', 'depts' => ['DIG']],
            'SDM'  => ['div' => 'IFT', 'depts' => ['SDM', 'IFS']],
            'ACC'  => ['div' => 'FIN', 'depts' => ['ACC', 'FIN', 'ACT']],
            'FIN'  => ['div' => 'FIN', 'depts' => ['ACC', 'FIN', 'ACT']],
            'AHR'  => ['div' => 'ADP', 'depts' => ['AHR', 'HR', 'ADP']],
            'PRO'  => ['div' => 'ADP', 'depts' => ['PRO', 'ADP']],
            'SFH'  => ['div' => 'ADP', 'depts' => ['SFH', 'SAFETY', 'ADP']],
            'CEL'  => ['div' => 'QEM', 'depts' => ['CEL', 'QEM', 'QC']],
            'QMT'  => ['div' => 'QEM', 'depts' => ['QMT', 'QEM', 'QA', 'QM']],
            'QES'  => ['div' => 'QEM', 'depts' => ['QES', 'QEM']],
            'SEL'  => ['div' => 'QEM', 'depts' => ['SEL', 'QEM']],
            'QEM'  => ['div' => 'QEM', 'depts' => ['CEL', 'QMT', 'QES', 'SEL', 'QEM', 'QA', 'QC']],
            'END'  => ['div' => 'ENG', 'depts' => ['END', 'ENG', 'MNT']],
            'ENG'  => ['div' => 'ENG', 'depts' => ['END', 'ENG', 'MNT']],
            'MAN'  => ['div' => 'MAN', 'depts' => ['MAN', 'PR1', 'PR2', 'PRJ', 'RAF', 'RDV', 'PRD']],
            'PR1'  => ['div' => 'MAN', 'depts' => ['PR1', 'MAN', 'PRD']],
            'PR2'  => ['div' => 'MAN', 'depts' => ['PR2', 'MAN', 'PRD']],
            'PRJ'  => ['div' => 'MAN', 'depts' => ['PRJ', 'MAN', 'PRD']],
            'RAF'  => ['div' => 'MAN', 'depts' => ['RAF', 'MAN', 'PRD']],
            'RDV'  => ['div' => 'MAN', 'depts' => ['RDV', 'MAN', 'PRD']],
            'LOG1' => ['div' => 'BDV', 'depts' => ['LOG1', 'LOG', 'BDV', 'WHS']],
            'CSS'  => ['div' => 'BDV', 'depts' => ['CSS', 'BDV', 'MKT']],
            'BDV'  => ['div' => 'BDV', 'depts' => ['CSS', 'LOG1', 'BDV']]
        ];

        $deptInfo = (!empty($deptUpper) && isset($deptMap[$deptUpper])) 
            ? $deptMap[$deptUpper] 
            : ['div' => $divUpper ?: $deptUpper, 'depts' => array_filter([$deptUpper])];

        // 1. Dapatkan pekerja aktif
        $empQuery = DB::table('SY_0100')
            ->where(function($q) {
                $q->whereNull('ResignStatus')
                  ->orWhere('ResignStatus', '!=', 'YES')
                  ->orWhere('ResignStatus', 'NO');
            });

        if (!empty($deptInfo['depts'])) {
            $empQuery->where(function($q) use ($deptInfo) {
                $q->whereIn('Dept', $deptInfo['depts'])
                  ->orWhere('Div', $deptInfo['div'])
                  ->orWhereIn('seccode', $deptInfo['depts']);
            });
        } elseif (!empty($divUpper)) {
            $empQuery->where('Div', $divUpper);
        }

        $employees = $empQuery->select('EmpNo', 'EmpName', 'Post', 'Dept', 'Div', 'Grade', 'seccode as Sec')
            ->orderBy('EmpNo')
            ->get();

        if ($employees->isEmpty()) {
            try {
                $empQuerySrv = DB::connection('sqlsrv')->table('SY_0100')
                    ->where(function($q) {
                        $q->whereNull('ResignStatus')
                          ->orWhere('ResignStatus', '!=', 'YES')
                          ->orWhere('ResignStatus', 'NO');
                    });
                if (!empty($deptInfo['depts'])) {
                    $empQuerySrv->where(function($q) use ($deptInfo) {
                        $q->whereIn('Dept', $deptInfo['depts'])
                          ->orWhere('Div', $deptInfo['div'])
                          ->orWhereIn('seccode', $deptInfo['depts']);
                    });
                } elseif (!empty($divUpper)) {
                    $empQuerySrv->where('Div', $divUpper);
                }
                $employees = $empQuerySrv->select('EmpNo', 'EmpName', 'Post', 'Dept', 'Div', 'Grade', 'seccode as Sec')
                    ->orderBy('EmpNo')
                    ->get();
            } catch (\Exception $e) {}
        }

        $empNos = $employees->pluck('EmpNo')->map(fn($e) => trim($e))->toArray();

        // 2. Dapatkan Topik Teras Am & Wajib Seluruh Syarikat
        $genTopicNos = DB::table('IN_0150B')
            ->where('DivCode', 'ALL')
            ->distinct()
            ->pluck('TopicNo')
            ->toArray();

        $generalTopicsQuery = DB::table('training_topics')
            ->where('is_active', 1)
            ->where(function($q) use ($genTopicNos) {
                if (!empty($genTopicNos)) {
                    $q->whereIn('topic_no', $genTopicNos);
                }
                $q->orWhere('category', 'like', '%GMP%')
                  ->orWhere('category', 'like', '%GENERAL%');
            })
            ->orderBy('topic_no')
            ->get();

        $coreTopicsList = $generalTopicsQuery->unique('topic_no')->values();

        // Sandaran ke topik teras standard jika pangkalan data mengembalikan kosong
        if ($coreTopicsList->isEmpty()) {
            $standardCoreNos = [
                'TR0002' => ['title' => 'AIN MEDICARE PRODUCT', 'sop' => 'VV-SAMP-001'],
                'TR0020' => ['title' => 'BASIC MICROBIOLOGY & CONTAMINATION CONTROL', 'sop' => 'VV-BMCC-005'],
                'TR0021' => ['title' => 'QUALITY MANAGEMENT SYSTEM FOR MEDICAL DEVICES (ISO 13485)', 'sop' => 'VV-ISO13485-007'],
                'TR0059' => ['title' => 'FOUNDATION ISO 14001 EMS', 'sop' => 'VV-EMS14001-006'],
                'TR0070' => ['title' => 'INDUCTION TRAINING', 'sop' => 'VV-INDTRN-003'],
                'TR0205' => ['title' => 'QUALITY AWARENESS & GMP', 'sop' => 'VV-KXGMP-004'],
                'TR0213' => ['title' => 'OCCUPATIONAL SAFETY AND HEALTH', 'sop' => 'VV-EXP-008'],
                'TR0629' => ['title' => 'SISTEM JAMINAN HALAL', 'sop' => 'VV-HALAL-010'],
                'TR1288' => ['title' => 'QUALITY MANAGEMENT SYSTEM AWARENESS (ISO 9001)', 'sop' => 'VV-ISO9001A-010'],
                'TR2204' => ['title' => 'PRODUCT COMPLAINT KNOWLEDGE', 'sop' => 'VV-PROKNOW-016'],
                'TR2205' => ['title' => 'DATA INTEGRITY AWARENESS TRAINING', 'sop' => 'VV-DATAINT-015'],
                'TR2458' => ['title' => 'ANTI-BRIBERY & ANTI-CORRUPTION AWARENESS', 'sop' => 'VV-ABAC-018'],
                'TR5396' => ['title' => 'INTRODUCTION TO IT SERVICES', 'sop' => 'VV-ITSERV-017'],
                'TR5457' => ['title' => 'KESEDARAN GANGGUAN SEKSUAL DI TEMPAT KERJA', 'sop' => 'VV-KEGSEK-019']
            ];
            $coreTopics = [];
            foreach ($standardCoreNos as $cNo => $cMeta) {
                $coreTopics[] = (object)[
                    'topic_no' => $cNo,
                    'title' => $cMeta['title'],
                    'sop_no' => $cMeta['sop'],
                    'frequency' => 'Lifetime',
                    'category' => 'CORE MANDATORY'
                ];
            }
            $coreTopicsList = collect($coreTopics);
        }

        $coreTopicsFormatted = $coreTopicsList->map(function($t) {
            return [
                'topic_no' => trim($t->topic_no),
                'title' => strtoupper(trim($t->title ?? $t->topic_title ?? $t->name ?? 'GENERAL MODULE')),
                'sop_no' => trim($t->sop_no ?? $t->sop_code ?? '-'),
                'frequency' => trim($t->frequency ?? $t->periodicity ?? 'Lifetime')
            ];
        })->values()->toArray();

        $coreTopicNos = array_column($coreTopicsFormatted, 'topic_no');
        $totalCoreTopics = count($coreTopicsFormatted);

        // 3. Dapatkan Rekod Latihan dari HR_0020 untuk semua kakitangan (had masa >= 2022)
        $records20 = DB::table('HR_0020')
            ->whereIn(DB::raw('trim(EmpNo)'), $empNos)
            ->whereDate('TDate', '>=', '2022-01-01')
            ->where(function($q) use ($coreTopicNos) {
                $q->whereIn(DB::raw('trim(TopicNo)'), $coreTopicNos);
            })
            ->select('EmpNo', 'TopicNo', 'Title', 'TDate', 'Status', 'Trainer')
            ->get();

        if ($records20->isEmpty() && !empty($empNos)) {
            try {
                $records20 = DB::connection('sqlsrv')->table('HR_0020')
                    ->whereIn(DB::raw('trim(EmpNo)'), $empNos)
                    ->whereDate('TDate', '>=', '2022-01-01')
                    ->whereIn(DB::raw('trim(TopicNo)'), $coreTopicNos)
                    ->select('EmpNo', 'TopicNo', 'Title', 'TDate', 'Status', 'Trainer')
                    ->get();
            } catch (\Exception $e) {}
        }

        // Kumpulkan mengikut EmpNo -> TopicNo
        $attendanceMap = [];
        foreach ($records20 as $rec) {
            $eNo = trim($rec->EmpNo);
            $tNo = trim($rec->TopicNo);
            if (!isset($attendanceMap[$eNo])) {
                $attendanceMap[$eNo] = [];
            }
            if (!isset($attendanceMap[$eNo][$tNo]) || strtotime($rec->TDate) > strtotime($attendanceMap[$eNo][$tNo]->TDate)) {
                $attendanceMap[$eNo][$tNo] = $rec;
            }
        }

        // 4. Bina Baris Kakitangan & Kira Pematuhan
        $rows = [];
        $totalQualifiedCells = 0;
        $totalLapsedCells = 0;
        $totalPendingCells = 0;
        $fullyCompliantStaffCount = 0;
        $sumCompliancePct = 0;

        foreach ($employees as $emp) {
            $eNo = trim($emp->EmpNo);
            $eName = trim($emp->EmpName);
            $cells = [];
            $completedForStaff = 0;

            foreach ($coreTopicsFormatted as $cTopic) {
                $tNo = $cTopic['topic_no'];
                $att = $attendanceMap[$eNo][$tNo] ?? null;

                if ($att && !empty($att->TDate)) {
                    $completedDate = Carbon::parse($att->TDate);
                    $statusUpper = strtoupper(trim($att->Status ?? 'COMPLETED'));

                    if (str_contains($statusUpper, 'FAIL') || str_contains($statusUpper, 'LAPSED')) {
                        $cells[$tNo] = [
                            'status' => 'LAPSED',
                            'label' => 'LAPSED',
                            'date' => $completedDate->format('d-M-y'),
                            'date_display' => $completedDate->format(config('app.display_date_format')),
                            'trainer' => trim($att->Trainer ?? '-')
                        ];
                        $totalLapsedCells++;
                    } else {
                        $cells[$tNo] = [
                            'status' => 'QUALIFIED',
                            'label' => 'QUALIFIED',
                            'date' => $completedDate->format('d-M-y'),
                            'date_display' => $completedDate->format(config('app.display_date_format')),
                            'trainer' => trim($att->Trainer ?? '-')
                        ];
                        $completedForStaff++;
                        $totalQualifiedCells++;
                    }
                } else {
                    $cells[$tNo] = [
                        'status' => 'PENDING',
                        'label' => 'PENDING',
                        'date' => '-',
                        'trainer' => '-'
                    ];
                    $totalPendingCells++;
                }
            }

            $compliancePct = ($totalCoreTopics > 0) ? round(($completedForStaff / $totalCoreTopics) * 100, 1) : 0;
            if ($compliancePct >= 100) {
                $fullyCompliantStaffCount++;
            }
            $sumCompliancePct += $compliancePct;

            $rows[] = [
                'EmpNo' => $eNo,
                'EmpName' => $eName,
                'Post' => trim($emp->Post ?? 'STAFF'),
                'Dept' => trim($emp->Dept ?? 'N/A'),
                'Div' => trim($emp->Div ?? 'N/A'),
                'Grade' => trim($emp->Grade ?? 'N/A'),
                'completed_count' => $completedForStaff,
                'compliance_pct' => $compliancePct,
                'cells' => $cells
            ];
        }

        $totalStaff = count($rows);
        $avgCompliance = ($totalStaff > 0) ? round($sumCompliancePct / $totalStaff, 1) . '%' : '0%';
        $deptLabel = !empty($dept) ? $dept : (!empty($division) ? "DIVISION: $division" : "ALL DEPARTMENTS");

        return response()->json([
            'department' => $dept ?: 'ALL',
            'division' => $division ?: ($deptInfo['div'] ?? 'ALL'),
            'dept_label' => $deptLabel,
            'core_topics' => $coreTopicsFormatted,
            'rows' => $rows,
            'stats' => [
                'total_manpower' => $totalStaff,
                'total_core_topics' => $totalCoreTopics,
                'fully_compliant_count' => $fullyCompliantStaffCount,
                'average_compliance' => $avgCompliance,
                'valid_count' => $totalQualifiedCells,
                'lapsed_count' => $totalLapsedCells,
                'pending_count' => $totalPendingCells
            ]
        ]);
    }

    /**
     * Laporan 9, 10, 11: Katalog Topik Latihan Di Tempat Kerja (OJT)
     * HGR1-09 (Mengikut Bahagian), HGR1-10 (Mengikut Jabatan), HGR1-11 (Mengikut Seksyen)
     * Selaras dengan standard HG03 (OjtTopicController):
     * - Sumber: IN_0150H (Pemetaan Kurikulum Jawatan/OJT) digabungkan dengan IN_0150A dan IN_0150
     * - Penapis OJT Ketat: TopicNo SEPERTI 'TR%' DAN OJTCodeNo sah (bukan kosong/null/-)
     * - Pramuat pukal jadual anak (IN_0150C, IN_0150D, IN_0150E, IN_0150F, IN_0150G) untuk prestasi tinggi
     */
    private function getOjtTopicsCatalog(Request $request, string $scopeType)
    {
        $division = trim($request->query('division', ''));
        $dept = trim($request->query('dept', ''));
        $sect = trim($request->query('sect', ''));
        $category = trim($request->query('category', ''));
        $search = trim($request->query('search', ''));

        // Pertanyaan Asas pada IN_0150H (Induk Kurikulum OJT)
        $query = DB::table('IN_0150H as h')
            ->leftJoin('IN_0150A as a', 'h.TopicNo', '=', 'a.TopicNo')
            ->leftJoin('IN_0150 as m', 'h.TopicNo', '=', 'm.TopicNo')
            ->whereNotNull('h.OJTCodeNo')
            ->where('h.OJTCodeNo', '!=', '')
            ->where('h.OJTCodeNo', '!=', '-')
            ->whereNotNull('h.TopicNo')
            ->where('h.TopicNo', '!=', '')
            ->where('h.TopicNo', 'LIKE', 'TR%');

        $scopeLabel = 'ALL';
        $filterValue = '';

        if ($scopeType === 'division') {
            if (!empty($division) && $division !== 'ALL') {
                $query->where(function($q) use ($division) {
                    $q->where('h.DivCode', $division)
                      ->orWhere('h.DeptCode', $division);
                    if ($division === 'IFT') {
                        $q->orWhereIn('h.DeptCode', ['IFS', 'ITO', 'SDM', 'SSD', 'STD']);
                    }
                });
                $scopeLabel = "DIVISION: $division";
                $filterValue = $division;
            } else {
                $scopeLabel = "ALL DIVISIONS";
                $filterValue = 'ALL';
            }
        } elseif ($scopeType === 'dept') {
            if (!empty($dept) && $dept !== 'ALL') {
                $relatedSects = [];
                if ($dept === 'ITO') {
                    $relatedSects = ['TSM', 'ITM'];
                } elseif ($dept === 'IFS') {
                    $relatedSects = ['DNS', 'MMD', 'SDM', 'SSD', 'STD'];
                } else {
                    try {
                        $relatedSects = DB::table('SY_0100')
                            ->where('Dept', $dept)
                            ->whereNotNull('seccode')
                            ->where('seccode', '!=', '')
                            ->where('seccode', '!=', '-')
                            ->distinct()
                            ->pluck('seccode')
                            ->toArray();
                    } catch (\Exception $e) {}
                }

                $query->where(function($q) use ($dept, $relatedSects) {
                    $q->where('h.DeptCode', $dept)
                      ->orWhere('h.DivCode', $dept);
                    if (!empty($relatedSects)) {
                        $q->orWhereIn('h.SectCode', $relatedSects)
                          ->orWhereIn('h.DeptCode', $relatedSects);
                    }
                });
                $scopeLabel = "DEPARTMENT: $dept";
                $filterValue = $dept;
            } else {
                $scopeLabel = "ALL DEPARTMENTS";
                $filterValue = 'ALL';
            }
        } elseif ($scopeType === 'sect') {
            if (!empty($sect) && $sect !== 'ALL') {
                $query->where('h.SectCode', $sect);
                $scopeLabel = "SECTION: $sect";
                $filterValue = $sect;
            } else {
                $scopeLabel = "ALL SECTIONS";
                $filterValue = 'ALL';
            }
            if (!empty($dept) && $dept !== 'ALL') {
                $query->where(function($q) use ($dept) {
                    $q->where('h.DeptCode', $dept)
                      ->orWhere('h.DivCode', $dept);
                });
                $scopeLabel .= " (DEPT: $dept)";
            }
        }

        // Penapis Kategori (Mencerminkan standard HG03: OJT merangkumi 'OJT', NULL, atau '')
        if ($category === 'OJT') {
            $query->where(function($q) {
                $q->where('m.Category', 'OJT')
                  ->orWhereNull('m.Category')
                  ->orWhere('m.Category', '');
            });
        } elseif (!empty($category) && $category !== 'ALL') {
            $query->where('m.Category', $category);
        }

        // Penapis Carian
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('h.OJTCodeNo', 'LIKE', "%$search%")
                  ->orWhere('h.TopicNo', 'LIKE', "%$search%")
                  ->orWhere('a.Topic', 'LIKE', "%$search%")
                  ->orWhere('h.DeptCode', 'LIKE', "%$search%")
                  ->orWhere('h.SectCode', 'LIKE', "%$search%");
            });
        }

        $rawTopics = $query->select(
            DB::raw('MIN(NULLIF(TRIM(h.OJTCodeNo),\'\')) as OJTCodeNo'),
            DB::raw('TRIM(h.TopicNo) as TopicNo'),
            DB::raw('MAX(TRIM(a.Topic)) as Topic'),
            DB::raw('MAX(TRIM(h.DeptCode)) as DeptCode'),
            DB::raw('MAX(TRIM(h.SectCode)) as SectCode'),
            DB::raw('MAX(TRIM(h.DivCode)) as DivCode'),
            DB::raw('MAX(TRIM(h.Position)) as Position'),
            DB::raw('COALESCE(NULLIF(MAX(TRIM(m.Category)), \'\'), \'OJT\') as Category'),
            DB::raw('MAX(m.Eva_NR) as Eva_NR'),
            DB::raw('MAX(m.Eva_Practical) as Eva_Practical'),
            DB::raw('MAX(m.Eva_Paper) as Eva_Paper'),
            DB::raw('MAX(m.Eva_OJob) as Eva_OJob'),
            DB::raw('MAX(TRIM(m.Provider)) as Provider'),
            DB::raw('MAX(TRIM(m.Trainer)) as LegacyTrainer')
        )
        ->groupBy('h.TopicNo')
        ->orderBy('h.TopicNo')
        ->get();

        $topicNos = $rawTopics->pluck('TopicNo')->filter()->values()->toArray();

        // Pramuat pukal berprestasi tinggi dari jadual anak
        $frequenciesByTopic = [];
        $evaluationsByTopic = [];
        $gradesByTopic = [];
        $sopsByTopic = [];
        $trainersByTopic = [];

        if (!empty($topicNos)) {
            try {
                $frequenciesByTopic = DB::table('IN_0150C')->whereIn('TopicNo', $topicNos)->get()->groupBy(fn($r) => trim($r->TopicNo));
            } catch (\Exception $e) {}

            try {
                $evaluationsByTopic = DB::table('IN_0150D')->whereIn('TopicNo', $topicNos)->get()->groupBy(fn($r) => trim($r->TopicNo));
            } catch (\Exception $e) {}

            try {
                $gradesByTopic = DB::table('IN_0150E')->whereIn('TopicNo', $topicNos)->get()->groupBy(fn($r) => trim($r->TopicNo));
            } catch (\Exception $e) {}

            try {
                $sopsByTopic = DB::table('IN_0150F')->whereIn('TopicNo', $topicNos)->get()->groupBy(fn($r) => trim($r->TopicNo));
            } catch (\Exception $e) {}

            try {
                $trainersByTopic = DB::table('IN_0150G')->whereIn('TopicNo', $topicNos)->get()->groupBy(fn($r) => trim($r->TopicNo));
            } catch (\Exception $e) {}
        }

        // Kumpul semua nombor pekerja jurulatih untuk carian nama secara pukal dari SY_0100
        $trainerEmpNos = [];
        foreach ($rawTopics as $t) {
            $tNo = $t->TopicNo;
            if (isset($trainersByTopic[$tNo])) {
                foreach ($trainersByTopic[$tNo] as $trRow) {
                    $trVal = trim($trRow->Trainer ?? '');
                    if (!empty($trVal) && (is_numeric($trVal) || strlen($trVal) <= 6)) {
                        $trainerEmpNos[] = $trVal;
                    }
                }
            }
            $legacyTr = trim($t->LegacyTrainer ?? '');
            if (!empty($legacyTr) && (is_numeric($legacyTr) || strlen($legacyTr) <= 6)) {
                $trainerEmpNos[] = $legacyTr;
            }
        }
        $trainerEmpNos = array_values(array_unique($trainerEmpNos));
        $empNames = [];
        if (!empty($trainerEmpNos)) {
            try {
                $empNames = DB::table('SY_0100')
                    ->whereIn('EmpNo', $trainerEmpNos)
                    ->pluck('EmpName', 'EmpNo')
                    ->toArray();
            } catch (\Exception $e) {}
        }

        $transformed = [];
        $newcomerCount = 0;
        $annualCount = 0;
        $observationCount = 0;
        $quizCount = 0;

        foreach ($rawTopics as $t) {
            $topicNo = trim($t->TopicNo ?? '');
            $ojtCode = trim($t->OJTCodeNo ?? '');
            $topicTitle = trim($t->Topic ?? $topicNo);
            $cat = trim($t->Category ?? 'OJT');
            $div = trim($t->DivCode ?? '-');
            $dp = trim($t->DeptCode ?? '-');
            $sec = trim($t->SectCode ?? '-');

            // Kekerapan dari IN_0150C
            $freqBadges = [];
            $freqRows = $frequenciesByTopic[$topicNo] ?? collect();
            foreach ($freqRows as $fRow) {
                $fVal = strtoupper(trim($fRow->Frequency ?? ''));
                if (empty($fVal) || $fVal === '-') continue;
                if ($fVal === 'NEW' || str_contains($fVal, 'NEWCOMER')) {
                    $freqBadges[] = 'NEWCOMER';
                } elseif ($fVal === 'YEAR' || str_contains($fVal, 'ANNUAL') || str_contains($fVal, '1 YEAR')) {
                    $freqBadges[] = 'ANNUAL';
                } elseif ($fVal === 'WR' || str_contains($fVal, 'WHEN REQUIRED') || str_contains($fVal, 'REQUIRED')) {
                    $freqBadges[] = 'WHEN REQUIRED';
                } elseif (str_contains($fVal, 'PERIODIC') || str_contains($fVal, 'MONTH') || str_contains($fVal, 'YEARS')) {
                    $freqBadges[] = $fVal;
                } elseif ($fVal === 'OTHERS' || $fVal === 'OTHER') {
                    $freqBadges[] = 'OTHER';
                } else {
                    $freqBadges[] = $fVal;
                }
            }
            $freqBadges = array_values(array_unique($freqBadges));
            if (empty($freqBadges)) {
                $freqBadges[] = 'STANDARD';
            }

            // Penjejakan KPI Kekerapan
            $freqUpper = strtoupper(implode(' ', $freqBadges));
            if (str_contains($freqUpper, 'NEWCOMER') || str_contains($freqUpper, 'NEW')) {
                $newcomerCount++;
            }
            if (str_contains($freqUpper, 'ANNUAL') || str_contains($freqUpper, 'YEAR')) {
                $annualCount++;
            }
            $freqText = implode(', ', $freqBadges);

            // Penilaian dari penanda IN_0150D & IN_0150
            $evalBadges = [];
            $evalRows = $evaluationsByTopic[$topicNo] ?? collect();
            foreach ($evalRows as $eRow) {
                $eVal = strtoupper(trim($eRow->Evaluation ?? ''));
                if (empty($eVal) || $eVal === '-') continue;
                if (str_contains($eVal, 'OBSERVATION') || str_contains($eVal, 'ON JOB') || str_contains($eVal, 'OJT')) {
                    $evalBadges[] = 'OBSERVATION';
                } elseif (str_contains($eVal, 'PRACTICAL')) {
                    $evalBadges[] = 'PRACTICAL';
                } elseif (str_contains($eVal, 'PAPER') || str_contains($eVal, 'QUIZ') || str_contains($eVal, 'WRITTEN') || str_contains($eVal, 'ASSESSMENT')) {
                    $evalBadges[] = 'WRITTEN QUIZ';
                } elseif (str_contains($eVal, 'NOT REQUIRED')) {
                    $evalBadges[] = 'NOT REQUIRED';
                } else {
                    $evalBadges[] = $eVal;
                }
            }
            if (!empty($t->Eva_OJob)) $evalBadges[] = 'OBSERVATION';
            if (!empty($t->Eva_Practical)) $evalBadges[] = 'PRACTICAL';
            if (!empty($t->Eva_Paper)) $evalBadges[] = 'WRITTEN QUIZ';
            if (!empty($t->Eva_NR)) $evalBadges[] = 'NOT REQUIRED';

            $evalBadges = array_values(array_unique($evalBadges));
            if (empty($evalBadges)) {
                $evalBadges[] = 'OBSERVATION';
            }

            // Penjejakan KPI Penilaian
            $evalUpper = strtoupper(implode(' ', $evalBadges));
            if (str_contains($evalUpper, 'OBSERVATION') || str_contains($evalUpper, 'PRACTICAL')) {
                $observationCount++;
            }
            if (str_contains($evalUpper, 'QUIZ') || str_contains($evalUpper, 'PAPER') || str_contains($evalUpper, 'WRITTEN')) {
                $quizCount++;
            }
            $evalText = implode(' & ', $evalBadges);

            // Gred dari IN_0150E
            $gradeRows = $gradesByTopic[$topicNo] ?? collect();
            $grades = [];
            foreach ($gradeRows as $g) {
                $gCol = trim($g->Grade ?? '');
                if ($gCol !== '' && $gCol !== '-') {
                    $grades[] = str_ireplace('GRADE', 'G', $gCol);
                }
                for ($i = 1; $i <= 12; $i++) {
                    $v = trim($g->{"G$i"} ?? '');
                    if (strtoupper($v) === 'Y' || $v === '1') {
                        $grades[] = "G$i";
                    }
                }
            }
            $grades = array_values(array_unique($grades));
            usort($grades, fn($a, $b) => ((int)preg_replace('/[^0-9]/', '', $a)) - ((int)preg_replace('/[^0-9]/', '', $b)));
            $gradesText = !empty($grades) ? implode(', ', $grades) : 'ALL GRADES';

            // SOP dari IN_0150F
            $sopRows = $sopsByTopic[$topicNo] ?? collect();
            $sops = $sopRows->pluck('SOPNo')->map(fn($s) => trim($s))->filter()->unique()->values()->all();
            if (empty($sops)) {
                $prov = trim($t->Provider ?? '');
                if (!empty($prov) && $prov !== '-') {
                    $sops[] = $prov;
                }
            }
            $sopText = !empty($sops) ? implode(', ', $sops) : '-';

            // Jurulatih dari IN_0150G & SY_0100
            $trainerList = [];
            $trainerRows = $trainersByTopic[$topicNo] ?? collect();
            foreach ($trainerRows as $trRow) {
                $tr = trim($trRow->Trainer ?? '');
                if (!empty($tr)) {
                    if (isset($empNames[$tr])) {
                        $trainerList[] = $empNames[$tr] . " ($tr)";
                    } else {
                        $trainerList[] = $tr;
                    }
                }
            }
            if (empty($trainerList)) {
                $legTr = trim($t->LegacyTrainer ?? '');
                if (!empty($legTr)) {
                    if (isset($empNames[$legTr])) {
                        $trainerList[] = $empNames[$legTr] . " ($legTr)";
                    } else {
                        $trainerList[] = $legTr;
                    }
                }
            }
            $trainerDisplay = !empty($trainerList) ? implode('; ', array_unique($trainerList)) : '-';

            $displayTopicNo = !empty($ojtCode) ? "$ojtCode ($topicNo)" : $topicNo;

            $transformed[] = [
                'topic_no' => $displayTopicNo,
                'ojt_code' => $ojtCode,
                'raw_topic_no' => $topicNo,
                'topic_title' => $topicTitle,
                'category' => $cat,
                'division' => $div,
                'dept' => $dp,
                'sect' => $sec,
                'scope' => "$div / $dp / $sec",
                'frequency_badges' => $freqBadges,
                'frequency_text' => $freqText,
                'eval_method_text' => $evalText,
                'grades_text' => $gradesText,
                'provider_sop' => $sopText,
                'trainer_display' => $trainerDisplay,
            ];
        }

        return response()->json([
            'scope_type' => $scopeType,
            'scope_label' => $scopeLabel,
            'filter_value' => $filterValue,
            'kpis' => [
                'total_topics' => count($transformed),
                'newcomer_count' => $newcomerCount,
                'annual_count' => $annualCount,
                'observation_count' => $observationCount,
                'quiz_count' => $quizCount,
            ],
            'topics' => $transformed,
        ]);
    }

    /**
     * Eksport Penstriman CSV 1-Klik Segera untuk sebarang laporan.
     */
    public function exportCsv(Request $request)
    {
        $reportType = $request->query('report_type', 'emp_history');
        $fileName = 'AINTRIMS_Report_' . strtoupper($reportType) . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        return response()->stream(function() use ($request, $reportType) {
            $handle = fopen('php://output', 'w');
            
            // Output Sepanduk Tajuk CSV
            fputcsv($handle, ['AIN MEDICARE SDN. BHD. - TRAINING MANAGEMENT INFORMATION SYSTEM']);
            fputcsv($handle, ['REPORT TYPE:', strtoupper(str_replace('_', ' ', $reportType))]);
            fputcsv($handle, ['GENERATED DATE:', date('Y-m-d H:i:s')]);
            fputcsv($handle, []); // Baris pemisah kosong

            // Dapatkan data dari pengendali dalaman
            $dataResponse = $this->getData($request);
            $data = $dataResponse->getData(true);

            if ($reportType === 'emp_history') {
                $emp = $data['employee'] ?? [];
                fputcsv($handle, ['EMPLOYEE NO:', $emp['EmpNo'] ?? '', 'NAME:', $emp['EmpName'] ?? '', 'DEPT:', $emp['Dept'] ?? '']);
                fputcsv($handle, []);
                fputcsv($handle, ['Date', 'Course / Topic Title', 'Category', 'Trainer', 'Venue', 'Status', 'TEE Status']);
                foreach ($data['records'] ?? [] as $r) {
                    fputcsv($handle, [$r['TDate'], $r['Title'], $r['Category'], $r['Trainer'], $r['Venue'], $r['Status'], $r['evaluation_status']]);
                }
            } elseif ($reportType === 'by_topic') {
                fputcsv($handle, ['TOPIC:', $data['stats']['topic_title'] ?? '']);
                fputcsv($handle, []);
                fputcsv($handle, ['Staff No', 'Employee Name', 'Department', 'Section', 'Designation', 'Date', 'Status']);
                foreach ($data['participants'] ?? [] as $p) {
                    fputcsv($handle, [$p['EmpNo'], $p['EmpName'], $p['Dept'], $p['Sec'], $p['Post'], $p['TDate'], $p['Status']]);
                }
            } elseif ($reportType === 'by_date') {
                fputcsv($handle, ['Date', 'Course / Session Title', 'Category', 'Trainer', 'Venue', 'Total Attendees']);
                foreach ($data['sessions'] ?? [] as $s) {
                    fputcsv($handle, [$s['TDate'], $s['Title'], $s['Category'], $s['Trainer'], $s['Venue'], $s['attendees']]);
                }
            } elseif ($reportType === 'transfer_gap') {
                $emp = $data['employee'] ?? [];
                fputcsv($handle, ['EMPLOYEE:', ($emp['EmpNo'] ?? '') . ' - ' . ($emp['EmpName'] ?? '')]);
                fputcsv($handle, ['CURRENT DEPT:', $emp['CurrentDept'] ?? '', 'TARGET DEPT:', $emp['TargetDept'] ?? '']);
                fputcsv($handle, ['READINESS:', $data['stats']['readiness_percentage'] ?? '0%']);
                fputcsv($handle, []);
                fputcsv($handle, ['OJT Topic Title', 'Requirement Status', 'Action / Verification']);
                foreach ($data['qualified'] ?? [] as $q) {
                    fputcsv($handle, [$q['topic'], 'QUALIFIED (TRANSFERRED)', 'Certified on ' . $q['date_completed']]);
                }
                foreach ($data['gaps'] ?? [] as $g) {
                    fputcsv($handle, [$g['topic'], 'TRAINING GAP', $g['action']]);
                }
            } elseif ($reportType === 'emp_ojt_matrix') {
                $emp = $data['employee'] ?? [];
                fputcsv($handle, ['EMPLOYEE NO:', $emp['EmpNo'] ?? '', 'NAME:', $emp['EmpName'] ?? '', 'DEPT:', $emp['Dept'] ?? '', 'GRADE:', $emp['Grade'] ?? '', 'DESIGNATION:', $emp['Post'] ?? '']);
                fputcsv($handle, ['TOTAL OJT MODULES:', $data['stats']['total_modules'] ?? 0, 'QUALIFIED:', $data['stats']['qualified_count'] ?? 0, 'LAPSED:', $data['stats']['lapsed_count'] ?? 0, 'PENDING:', $data['stats']['pending_count'] ?? 0, 'COMPETENCY RATE:', $data['stats']['competency_rate'] ?? '0%']);
                fputcsv($handle, []);

                // Bahagian A
                fputcsv($handle, ['SECTION A: GENERAL & MANDATORY OJT TOPICS']);
                fputcsv($handle, ['No', 'Topic Code', 'Topic Title', 'SOP No', 'Frequency', 'Date Completed', 'Status', 'Trainer', 'Remarks']);
                foreach ($data['general_topics'] ?? [] as $idx => $t) {
                    fputcsv($handle, [$idx + 1, $t['topic_no'], $t['title'], $t['sop_no'], $t['frequency'], $t['completion_date'], $t['status_label'], $t['trainer'], $t['remarks']]);
                }
                fputcsv($handle, []);

                // Bahagian B
                fputcsv($handle, ['SECTION B: DEPARTMENTAL & TECHNICAL OJT TOPICS']);
                fputcsv($handle, ['No', 'Topic Code', 'Topic Title', 'SOP No', 'Frequency', 'Date Completed', 'Status', 'Trainer', 'Remarks']);
                foreach ($data['dept_topics'] ?? [] as $idx => $t) {
                    fputcsv($handle, [$idx + 1, $t['topic_no'], $t['title'], $t['sop_no'], $t['frequency'], $t['completion_date'], $t['status_label'], $t['trainer'], $t['remarks']]);
                }
            } elseif ($reportType === 'manpower_matrix') {
                fputcsv($handle, ['DEPARTMENT:', $data['department'] ?? '', 'DIVISION:', $data['division'] ?? '']);
                fputcsv($handle, ['TOTAL MANPOWER:', $data['stats']['total_manpower'] ?? 0, 'CORE MODULES:', $data['stats']['total_core_topics'] ?? 0, 'AVG COMPLIANCE:', $data['stats']['average_compliance'] ?? '0%', '100% COMPLIANT STAFF:', $data['stats']['fully_compliant_count'] ?? 0]);
                fputcsv($handle, []);

                // Baris pengepala: No Staf, Nama, Jab, Jawatan, Gred, % Pematuhan + setiap topik
                $headerRow = ['Staff No', 'Employee Name', 'Department', 'Designation', 'Grade', 'Compliance %'];
                foreach ($data['core_topics'] ?? [] as $top) {
                    $headerRow[] = $top['topic_no'] . ' (' . $top['title'] . ')';
                }
                fputcsv($handle, $headerRow);

                foreach ($data['rows'] ?? [] as $r) {
                    $row = [$r['EmpNo'], $r['EmpName'], $r['Dept'], $r['Post'], $r['Grade'], $r['compliance_pct'] . '%'];
                    foreach ($data['core_topics'] ?? [] as $top) {
                        $c = $r['cells'][$top['topic_no']] ?? null;
                        $row[] = ($c && $c['status'] === 'QUALIFIED') ? 'QUALIFIED (' . $c['date'] . ')' : ($c['label'] ?? 'PENDING');
                    }
                    fputcsv($handle, $row);
                }
            } elseif ($reportType === 'tee_records') {
                $empVal = trim($request->query('empno', ''));
                if (!empty($empVal)) {
                    fputcsv($handle, ['FILTERED BY STAFF NO / NAME:', $empVal]);
                    fputcsv($handle, []);
                }
                fputcsv($handle, ['TEID', 'Ref No', 'Staff No', 'Trainee Name', 'Department', 'Topic', 'Training Date', 'Method', 'Evaluator', 'Score', 'Status']);
                foreach ($data['records'] ?? [] as $t) {
                    fputcsv($handle, [$t['teid'], $t['refnum'], $t['empno'], $t['trainee_name'], $t['trainee_dept'], $t['topic'], $t['training_date'], $t['method'], $t['evaluator_name'], $t['score'], $t['status']]);
                }
            } elseif (in_array($reportType, ['ojt_topics_division', 'ojt_topics_dept', 'ojt_topics_sect'])) {
                fputcsv($handle, ['SCOPE:', $data['scope_label'] ?? 'ALL']);
                fputcsv($handle, [
                    'TOTAL TOPICS:', $data['kpis']['total_topics'] ?? 0,
                    'NEWCOMER:', $data['kpis']['newcomer_count'] ?? 0,
                    'OBSERVATION:', $data['kpis']['observation_count'] ?? 0,
                    'QUIZ:', $data['kpis']['quiz_count'] ?? 0
                ]);
                fputcsv($handle, []);
                fputcsv($handle, ['#', 'OJT Code', 'Topic No', 'Topic Title', 'Category', 'Division', 'Dept', 'Section', 'Frequency', 'Evaluation Method', 'Target Grades', 'SOP / Provider', 'Trainer']);
                foreach ($data['topics'] ?? [] as $idx => $t) {
                    fputcsv($handle, [
                        $idx + 1,
                        $t['ojt_code'] ?? '',
                        $t['raw_topic_no'] ?? $t['topic_no'],
                        $t['topic_title'],
                        $t['category'],
                        $t['division'],
                        $t['dept'],
                        $t['sect'],
                        $t['frequency_text'],
                        $t['eval_method_text'],
                        $t['grades_text'],
                        $t['provider_sop'],
                        $t['trainer_display']
                    ]);
                }
            }

            fclose($handle);
        }, 200, $headers);
    }
}
