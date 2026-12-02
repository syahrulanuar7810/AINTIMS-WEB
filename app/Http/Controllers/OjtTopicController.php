<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LocalOjtTopic;
use App\Models\LocalOjtTopicA;
use App\Models\LocalOjtTopicB;
use App\Models\LocalOjtTopicC;
use App\Models\LocalOjtTopicD;
use App\Models\LocalOjtTopicE;
use App\Models\LocalOjtTopicF;
use App\Models\LocalOjtTopicG;
use App\Models\LocalOjtTopicH;
use App\Models\LocalOjtTopicChangeLog;
use App\Models\LegacyOjtTopicChangeLog;
use App\Models\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OjtTopicController extends Controller
{
    public function index(Request $request)
    {
        // Pemulihan kendiri: Semakan penyelarasan jadual cache agar penyelarasan rangkaian hanya berjalan sekali setiap jam dan bukan pada setiap permintaan
        if (!\Illuminate\Support\Facades\Cache::has('ojt_tables_synced_flag')) {
            try {
                \App\Services\AutoSyncMirrorService::ensureTablesSynced(['IN_0150H', 'IN_0150A', 'IN_0150']);
                \Illuminate\Support\Facades\Cache::put('ojt_tables_synced_flag', true, now()->addMinutes(60));
            } catch (\Exception $e) {
                Log::warning("AutoSyncMirrorService sync check warning: " . $e->getMessage());
            }
        }

        $search = trim((string) $request->query('search'));

        $cleanCode = function($raw) {
            $str = trim((string)$raw);
            if (str_contains($str, ':')) {
                $str = explode(':', $str)[0];
            }
            return strtoupper(substr(trim($str), 0, 3));
        };

        $divRaw = trim((string) $request->query('div'));
        $deptRaw = trim((string) $request->query('dept'));
        $sectRaw = trim((string) $request->query('sect'));

        $div = $divRaw !== '' ? $cleanCode($divRaw) : '';
        $dept = $deptRaw !== '' ? $cleanCode($deptRaw) : '';
        $sect = $sectRaw !== '' ? $cleanCode($sectRaw) : '';
        $category = trim((string) $request->query('category'));

        $showList = trim((string) $request->query('show_list'));

        $hasFilters = ($search !== '' || $div !== '' || $dept !== '' || $sect !== '' || $category !== '' || $showList === '1');

        // Data organisasi korporat yang diselaraskan sepadan dengan kakitangan aktif dalam SY_0100 & induk SY_0180
        $orgData = \App\Services\OrganizationHierarchyService::getOrgData();

        // Balut semula tatasusunan biasa kembali ke koleksi agar @foreach Blade berfungsi seperti biasa
        $divisions   = collect($orgData['divisions'])->map(fn($r) => (object) $r);
        $departments = collect($orgData['departments'])->map(fn($r) => (object) $r);
        $sections    = collect($orgData['sections'])->map(fn($r) => (object) $r);
        $subsections = collect($orgData['subsections'])->map(fn($r) => (object) $r);
        $units       = collect($orgData['units'])->map(fn($r) => (object) $r);
        $divSecMap   = $orgData['divSecMap'];
        $divToDept   = $orgData['divToDept'] ?? [];
        $deptToSec   = $orgData['deptToSec'] ?? [];
        $secToSub    = $orgData['secToSub'] ?? [];
        $subToUnit   = $orgData['subToUnit'] ?? [];

        // Utama: baca senarai topik daripada pangkalan data tempatan IN_0150A digabungkan dengan IN_0150H & IN_0150B
        try {
                // Resolusi carian jika pengguna memasukkan kod sesi TRS (cth: TRS2600009 / TRS2600010)
                $matchingTopicNosFromTrs = [];
                if ($search !== '' && preg_match('/^TRS\d+/i', $search)) {
                    $trsRows = DB::table('HR_0026')->where('TRS', 'LIKE', $search . '%')->get();
                    foreach ($trsRows as $tr) {
                        if (!empty($tr->OJTNo) && preg_match('/^TR\d+/i', trim($tr->OJTNo))) {
                            $matchingTopicNosFromTrs[] = trim($tr->OJTNo);
                        }
                        if (!empty($tr->TName)) {
                            $tMatched = DB::table('IN_0150A')
                                ->where(function($sq) use ($tr) {
                                    $sq->where('Topic', 'LIKE', '%' . trim($tr->TName) . '%')
                                       ->orWhereRaw("? LIKE CONCAT('%', TRIM(Topic), '%')", [trim($tr->TName)]);
                                })
                                ->pluck('TopicNo')
                                ->toArray();
                            $matchingTopicNosFromTrs = array_merge($matchingTopicNosFromTrs, $tMatched);
                        }
                    }
                    $matchingTopicNosFromTrs = array_unique(array_filter($matchingTopicNosFromTrs));
                }

                $hSub = DB::table('IN_0150H')
                    ->select(
                        DB::raw('TRIM(TopicNo) as TopicNo'),
                        DB::raw('MIN(NULLIF(TRIM(OJTCodeNo),\'\')) as OJTCodeNo'),
                        DB::raw('MAX(TRIM(DeptCode)) as DeptCode'),
                        DB::raw('MAX(TRIM(SectCode)) as SectCode'),
                        DB::raw('MAX(TRIM(DivCode)) as DivCode'),
                        DB::raw('MAX(TRIM(Position)) as Position')
                    )
                    ->whereNotNull('TopicNo')
                    ->where('TopicNo', '!=', '')
                    ->groupBy(DB::raw('TRIM(TopicNo)'));

                $bSub = DB::table('IN_0150B')
                    ->select(
                        DB::raw('TRIM(TopicNo) as TopicNo'),
                        DB::raw('MAX(TRIM(DeptCode)) as b_DeptCode'),
                        DB::raw('MAX(TRIM(SectCode)) as b_SectCode'),
                        DB::raw('MAX(TRIM(DivCode)) as b_DivCode')
                    )
                    ->whereNotNull('TopicNo')
                    ->where('TopicNo', '!=', '')
                    ->groupBy(DB::raw('TRIM(TopicNo)'));

                $query = DB::table('IN_0150A as a')
                    ->leftJoinSub($hSub, 'h', DB::raw('TRIM(a.TopicNo)'), '=', 'h.TopicNo')
                    ->leftJoinSub($bSub, 'b', DB::raw('TRIM(a.TopicNo)'), '=', 'b.TopicNo')
                    ->leftJoin('IN_0150 as m', DB::raw('TRIM(a.TopicNo)'), '=', DB::raw('TRIM(m.TopicNo)'))
                    ->select(
                        DB::raw('h.OJTCodeNo'),
                        DB::raw('TRIM(a.TopicNo) as TopicNo'),
                        DB::raw('TRIM(a.Topic) as Topic'),
                        DB::raw("COALESCE(h.DeptCode, b.b_DeptCode, 'ALL') as DeptCode"),
                        DB::raw("COALESCE(h.SectCode, b.b_SectCode, 'ALL') as SectCode"),
                        DB::raw("COALESCE(h.DivCode, b.b_DivCode, 'ALL') as DivCode"),
                        DB::raw("COALESCE(h.Position, 'ALL STAFF') as Position"),
                        DB::raw("COALESCE(TRIM(m.Category), 'OJT') as Category"),
                        DB::raw("COALESCE(m.Eva_NR, 0) as Eva_NR"),
                        DB::raw("COALESCE(m.Eva_Practical, 0) as Eva_Practical"),
                        DB::raw("COALESCE(m.Eva_Paper, 0) as Eva_Paper"),
                        DB::raw("COALESCE(m.Eva_OJob, 1) as Eva_OJob")
                    )
                    ->whereNotNull('a.TopicNo')
                    ->where('a.TopicNo', '!=', '');

                if ($search !== '') {
                    $query->where(function($q) use ($search, $matchingTopicNosFromTrs) {
                        $q->where('h.OJTCodeNo', 'like', "%{$search}%")
                          ->orWhere('a.TopicNo', 'like', "%{$search}%")
                          ->orWhere('a.Topic', 'like', "%{$search}%")
                          ->orWhere('h.DeptCode', 'like', "%{$search}%")
                          ->orWhere('b.b_DeptCode', 'like', "%{$search}%")
                          ->orWhere('h.SectCode', 'like', "%{$search}%");
                        if (!empty($matchingTopicNosFromTrs)) {
                            $q->orWhereIn('a.TopicNo', $matchingTopicNosFromTrs);
                        }
                    });
                }

                if ($div !== '') {
                    $deptsInDiv = $divToDept[$div] ?? [];
                    $sectsInDiv = $divSecMap[$div] ?? [];
                    $query->where(function($q) use ($div, $deptsInDiv, $sectsInDiv) {
                        $q->where('h.DivCode', $div)
                          ->orWhere('b.b_DivCode', $div)
                          ->orWhere('h.DeptCode', $div)
                          ->orWhere('b.b_DeptCode', $div);
                        if (!empty($deptsInDiv)) {
                            $q->orWhereIn('h.DeptCode', $deptsInDiv)
                              ->orWhereIn('b.b_DeptCode', $deptsInDiv);
                        }
                        if (!empty($sectsInDiv)) {
                            $q->orWhereIn('h.SectCode', $sectsInDiv)
                              ->orWhereIn('b.b_SectCode', $sectsInDiv)
                              ->orWhereIn('h.DeptCode', $sectsInDiv)
                              ->orWhereIn('b.b_DeptCode', $sectsInDiv);
                        }
                    });
                }

                if ($dept !== '') {
                    $relatedSects = $deptToSec[$dept] ?? [];
                    $query->where(function($q) use ($dept, $relatedSects) {
                        $q->where('h.DeptCode', $dept)
                          ->orWhere('b.b_DeptCode', $dept)
                          ->orWhere('h.DivCode', $dept)
                          ->orWhere('b.b_DivCode', $dept);
                        if (!empty($relatedSects)) {
                            $q->orWhereIn('h.SectCode', $relatedSects)
                              ->orWhereIn('b.b_SectCode', $relatedSects)
                              ->orWhereIn('h.DeptCode', $relatedSects)
                              ->orWhereIn('b.b_DeptCode', $relatedSects);
                        }
                    });
                }

                if ($sect !== '') {
                    $query->where(function($q) use ($sect) {
                        $q->where('h.SectCode', $sect)
                          ->orWhere('b.b_SectCode', $sect)
                          ->orWhere('h.DeptCode', $sect)
                          ->orWhere('b.b_DeptCode', $sect);
                    });
                }

                if ($category === 'OJT') {
                    $query->where(function($q) {
                        $q->where('m.Category', 'OJT')
                          ->orWhereNull('m.Category')
                          ->orWhere('m.Category', '');
                    });
                } elseif ($category !== '') {
                    $query->where('m.Category', $category);
                }

                $topics = $query->orderBy('a.TopicNo')->get();
            } catch (\Exception $e) {
                Log::warning("Local IN_0150H query failed in index(), falling back to IN_0150A: " . $e->getMessage());
                $query = DB::table('IN_0150A as a')
                    ->leftJoin('IN_0150 as m', 'a.TopicNo', '=', 'm.TopicNo')
                    ->leftJoin('IN_0150B as b', 'a.TopicNo', '=', 'b.TopicNo')
                    ->select(
                        'a.TopicNo',
                        'a.Topic',
                        DB::raw("'' as OJTCodeNo"),
                        'm.Category',
                        DB::raw('MAX(b.DeptCode) as DeptCode'),
                        DB::raw('MAX(b.SectCode) as SectCode'),
                        'm.Eva_NR',
                        'm.Eva_Practical',
                        'm.Eva_Paper',
                        'm.Eva_OJob'
                    )
                    ->whereNotNull('a.TopicNo')
                    ->where('a.TopicNo', '!=', '')
                    ->groupBy('a.TopicNo', 'a.Topic', 'm.Category', 'm.Eva_NR', 'm.Eva_Practical', 'm.Eva_Paper', 'm.Eva_OJob');

                if ($search !== '') {
                    $query->where(function($q) use ($search) {
                        $q->where('a.TopicNo', 'like', "%{$search}%")
                          ->orWhere('a.Topic', 'like', "%{$search}%");
                    });
                }

                if ($div !== '') {
                    $query->where('b.DivCode', $div);
                }

                if ($dept !== '') {
                    $query->where('b.DeptCode', $dept);
                }

                if ($sect !== '') {
                    $query->where('b.SectCode', $sect);
                }

                if ($category === 'OJT') {
                    $query->where(function($q) {
                        $q->where('m.Category', 'OJT')
                          ->orWhereNull('m.Category')
                          ->orWhere('m.Category', '');
                    });
                } elseif ($category !== '') {
                    $query->where('m.Category', $category);
                }

                $topics = $query->orderBy('a.TopicNo')->get();
            }

        // ⚡ Respons pantas AJAX untuk penomboran halaman dan penapisan Senarai Topik (< 50ms berbanding muat semula halaman penuh 5-10s)
        if ($request->ajax() || $request->query('ajax_list') === '1') {
            $quizTopicSet = \Illuminate\Support\Facades\Cache::remember('ojt_quiz_topic_set_v2', 86400, function() {
                try {
                    $nos1 = DB::table('IN_0150D')
                        ->whereNotNull('TopicNo')
                        ->where(function($q) {
                            $q->where('Evaluation', 'like', '%PAPER%')
                              ->orWhere('Evaluation', 'like', '%WRITTEN%')
                              ->orWhere('Evaluation', 'like', '%QUIZ%');
                        })
                        ->distinct()->pluck('TopicNo')->map(fn($t) => trim($t))->toArray();
                    $nos2 = DB::table('quizzes')->whereNotNull('topic_no')->distinct()->pluck('topic_no')->map(fn($t) => trim($t))->toArray();
                    return array_flip(array_unique(array_merge($nos1, $nos2)));
                } catch (\Exception $e) {
                    return [];
                }
            });

            $ojtTopicSet = \Illuminate\Support\Facades\Cache::remember('ojt_criteria_topic_set_v2', 86400, function() {
                try {
                    $nos1 = DB::table('IN_0150D')
                        ->whereNotNull('TopicNo')
                        ->where(function($q) {
                            $q->where('Evaluation', 'like', '%ON%JOB%')
                              ->orWhere('Evaluation', 'like', '%OBSERVATION%')
                              ->orWhere('Evaluation', 'like', '%OJT%');
                        })
                        ->distinct()->pluck('TopicNo')->map(fn($t) => trim($t))->toArray();
                    return array_flip($nos1);
                } catch (\Exception $e) {
                    return [];
                }
            });

            $practicalTopicSet = \Illuminate\Support\Facades\Cache::remember('ojt_practical_topic_set_v2', 86400, function() {
                try {
                    $nos1 = DB::table('IN_0150D')
                        ->whereNotNull('TopicNo')
                        ->where('Evaluation', 'like', '%PRACTICAL%')
                        ->distinct()->pluck('TopicNo')->map(fn($t) => trim($t))->toArray();
                    return array_flip($nos1);
                } catch (\Exception $e) {
                    return [];
                }
            });

            return view('training.topics.partials.topic_list_partial', compact('topics', 'quizTopicSet', 'ojtTopicSet', 'practicalTopicSet'));
        }


        // Cache menu pilihan pelatih pekerja selama 24 jam (simpan sebagai tatasusunan biasa untuk pensirilan selamat)
        $employeesRaw = \Illuminate\Support\Facades\Cache::remember('sy0100_trainer_employees_v3', 86400, function() {
            try {
                return DB::connection('sqlsrv')->table('SY_0100')
                    ->selectRaw("LTRIM(RTRIM(empno)) as EmpNo, LTRIM(RTRIM(empname)) as EmpName")
                    ->whereNotNull('empno')->where('empno', '!=', '')
                    ->whereRaw("LTRIM(RTRIM(ISNULL(ResignStatus, ''))) != 'YES'")
                    ->orderBy('empname')
                    ->get()
                    ->map(fn($r) => (array) $r)
                    ->all();
            } catch (\Exception $e) {
                Log::warning("SQLSRV employee query fallback: " . $e->getMessage());
                try {
                    return DB::table('SY_0100')
                        ->selectRaw("TRIM(EmpNo) as EmpNo, TRIM(EmpName) as EmpName")
                        ->whereNotNull('EmpNo')->where('EmpNo', '!=', '')
                        ->whereRaw("TRIM(IFNULL(ResignStatus, '')) != 'YES'")
                        ->orderBy('EmpName')
                        ->get()
                        ->map(fn($r) => (array) $r)
                        ->all();
                } catch (\Exception $e2) {
                    Log::error("MySQL employee fallback failed: " . $e2->getMessage());
                    return [];
                }
            }
        });
        $employees = collect($employeesRaw)->map(fn($r) => (object) $r);

        // Muatkan senarai jawatan daripada SY_0140 (induk jawatan korporat) — dicache 24 jam
        $positionsRaw = \Illuminate\Support\Facades\Cache::remember('sy0140_positions_v1', 86400, function() {
            try {
                return DB::connection('sqlsrv')
                    ->table('SY_0140')
                    ->whereNotNull('TPosition')
                    ->where('TPosition', '!=', '')
                    ->where('TPosition', '!=', 'ALL')
                    ->distinct()
                    ->orderBy('TPosition')
                    ->pluck('TPosition')
                    ->map(fn($p) => (string)$p)
                    ->toArray();
            } catch (\Exception $e) {
                return [];
            }
        });
        $positions = collect($positionsRaw);

        // Cache pemetaan Jawatan ke Gred kakitangan (SY_0140) selama 24 jam
        $positionGradeMap = \Illuminate\Support\Facades\Cache::remember('sy0140_position_grade_map_v2', 86400, function() {
            try {
                return DB::connection('sqlsrv')
                    ->table('SY_0140')
                    ->whereNotNull('TPosition')
                    ->where('TPosition', '!=', '')
                    ->where('TPosition', '!=', 'ALL')
                    ->select('TPosition', 'Grade')
                    ->get()
                    ->groupBy(fn($r) => trim((string)$r->TPosition))
                    ->map(fn($group) => trim((string)($group->first()->Grade ?? '')))
                    ->toArray();
            } catch (\Exception $e) {
                return [];
            }
        });

        // Muatkan senarai induk SOP unik bersama tajuk daripada IN_0150F & IN_0150A (Dicache selamat sebagai tatasusunan selama 24 jam)
        $sopMap = \Illuminate\Support\Facades\Cache::remember('in0150f_sop_map_v3', 86400, function() {
            $map = [];
            try {
                $sopsRaw = DB::connection('sqlsrv')->table('IN_0150F')
                    ->leftJoin('IN_0150A', 'IN_0150F.TopicNo', '=', 'IN_0150A.TopicNo')
                    ->select('IN_0150F.SOPNo', DB::raw('MAX(IN_0150A.Topic) as SOPTitle'))
                    ->whereNotNull('IN_0150F.SOPNo')
                    ->where('IN_0150F.SOPNo', '!=', '')
                    ->groupBy('IN_0150F.SOPNo')
                    ->orderBy('IN_0150F.SOPNo')
                    ->get();

                foreach ($sopsRaw as $s) {
                    $code = trim((string)($s->SOPNo ?? ''));
                    if (!empty($code)) {
                        $title = trim(preg_replace('/\s+/', ' ', (string)($s->SOPTitle ?? '')));
                        $map[$code] = $title;
                    }
                }
            } catch (\Exception $e) {
                $map = [];
            }
            return $map;
        });

        // Cache set topik untuk paparan lencana kaedah penilaian pantas (Kuiz, Pemerhatian OJT & Praktikal)
        $quizTopicSet = \Illuminate\Support\Facades\Cache::remember('ojt_quiz_topic_set_v2', 86400, function() {
            try {
                $nos1 = DB::table('IN_0150D')
                    ->whereNotNull('TopicNo')
                    ->where(function($q) {
                        $q->where('Evaluation', 'like', '%PAPER%')
                          ->orWhere('Evaluation', 'like', '%WRITTEN%')
                          ->orWhere('Evaluation', 'like', '%QUIZ%');
                    })
                    ->distinct()->pluck('TopicNo')->map(fn($t) => trim($t))->toArray();
                $nos2 = DB::table('quizzes')->whereNotNull('topic_no')->distinct()->pluck('topic_no')->map(fn($t) => trim($t))->toArray();
                $all = array_unique(array_merge($nos1, $nos2));
                return array_flip($all);
            } catch (\Exception $e) {
                return [];
            }
        });

        $ojtTopicSet = \Illuminate\Support\Facades\Cache::remember('ojt_criteria_topic_set_v2', 86400, function() {
            try {
                $nos1 = DB::table('IN_0150D')
                    ->whereNotNull('TopicNo')
                    ->where(function($q) {
                        $q->where('Evaluation', 'like', '%ON%JOB%')
                          ->orWhere('Evaluation', 'like', '%OBSERVATION%')
                          ->orWhere('Evaluation', 'like', '%OJT%');
                    })
                    ->distinct()->pluck('TopicNo')->map(fn($t) => trim($t))->toArray();
                return array_flip($nos1);
            } catch (\Exception $e) {
                return [];
            }
        });

        $practicalTopicSet = \Illuminate\Support\Facades\Cache::remember('ojt_practical_topic_set_v2', 86400, function() {
            try {
                $nos1 = DB::table('IN_0150D')
                    ->whereNotNull('TopicNo')
                    ->where('Evaluation', 'like', '%PRACTICAL%')
                    ->distinct()->pluck('TopicNo')->map(fn($t) => trim($t))->toArray();
                return array_flip($nos1);
            } catch (\Exception $e) {
                return [];
            }
        });

        return view('training.topics.index', compact('topics', 'divisions', 'departments', 'sections', 'subsections', 'units', 'employees', 'positions', 'positionGradeMap', 'sopMap', 'search', 'div', 'dept', 'sect', 'category', 'divSecMap', 'divToDept', 'deptToSec', 'secToSub', 'subToUnit', 'quizTopicSet', 'ojtTopicSet', 'practicalTopicSet'));
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'TopicNo' => 'required|string|max:20',
            'Topic' => 'required|string|max:255',
            'Category' => 'nullable|string|max:50',
            'Trainer' => 'nullable|string|max:50',
            'Provider' => 'nullable|string|max:50',
            'applicabilities' => 'nullable|array',
            'positions' => 'nullable|array',
            'frequencies' => 'nullable|array',
            'evaluations' => 'nullable|array',
            'grades' => 'nullable|array',
            'sops' => 'nullable|array',
            'trainers' => 'nullable|array',
        ]);

        $topicNo = trim($request->input('TopicNo'));
        if ($topicNo === 'NEW' || empty($topicNo)) {
            $topicNo = $this->getNextTopicNoFromSequence(true);
        }

        $user = auth()->user();
        $username = $user->EmpNo . '@' . $user->EmpName;
        $nowDate = date('Y-m-d H:i:s');

        // Semak kunci pendua secara tempatan
        if (LocalOjtTopic::where('TopicNo', $topicNo)->exists()) {
            return back()->withInput()->with('error', "Topic No '{$topicNo}' already exists.");
        }

        // Tulis ke Pangkalan Data Tempatan Cermin MySQL
        DB::transaction(function () use ($request, $topicNo, $username, $nowDate) {
            LocalOjtTopic::create([
                'TopicNo' => $topicNo,
                'Topic' => $request->input('Topic'),
                'Category' => $request->input('Category', 'OJT'),
                'Trainer' => $request->input('Trainer', 'SUPERVISOR') ?: 'SUPERVISOR',
                'Provider' => $request->input('Provider', 'INTERNAL') ?: 'INTERNAL',
                'Eva_NR' => $request->has('Eva_NR') ? 1 : 0,
                'Eva_Paper' => $request->has('Eva_Paper') ? 1 : 0,
                'AddUser' => $username,
                'AddDate' => $nowDate,
                'AddTime' => $nowDate
            ]);

            LocalOjtTopicA::create([
                'TopicNo' => $topicNo,
                'Topic' => $request->input('Topic'),
                'AddUser' => $username,
                'AddDate' => $nowDate,
                'AddTime' => $nowDate
            ]);

            // Simpan Kebolehgunaan B
            if ($request->has('applicabilities')) {
                foreach ($request->input('applicabilities') as $app) {
                    LocalOjtTopicB::create([
                        'TopicNo' => $topicNo,
                        'DivCode' => $app['DivCode'] ?? '-',
                        'DeptCode' => $app['DeptCode'] ?? '-',
                        'SectCode' => $app['SectCode'] ?? '-',
                        'SubSectCode' => $app['SubSectCode'] ?? '-',
                        'UnitCode' => $app['UnitCode'] ?? '-',
                        'AddUser' => $username,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate
                    ]);
                }
            }

            // Simpan Kekerapan C
            if ($request->has('frequencies')) {
                foreach ((array) $request->input('frequencies') as $freq) {
                    if (!empty($freq)) {
                        LocalOjtTopicC::create([
                            'TopicNo' => $topicNo,
                            'Frequency' => $freq,
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }
            }

            // Simpan Kaedah Penilaian D
            if ($request->has('evaluations')) {
                foreach ($request->input('evaluations') as $eva) {
                    LocalOjtTopicD::create([
                        'TopicNo' => $topicNo,
                        'Evaluation' => $eva,
                        'AddUser' => $username,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate
                    ]);
                }
            }

            // Simpan Gred E
            if ($request->has('grades')) {
                $rawGrades = (array) $request->input('grades');
                $firstEl = reset($rawGrades);
                if (is_string($firstEl)) {
                    $gradePayload = [
                        'TopicNo'     => $topicNo,
                        'Grade'       => '-',
                        'DivCode'     => '-',
                        'DeptCode'    => '-',
                        'SectCode'    => '-',
                        'SubSectCode' => '-',
                        'UnitCode'    => '-',
                        'AddUser'     => $username,
                        'AddDate'     => $nowDate,
                        'AddTime'     => $nowDate
                    ];
                    for ($i = 1; $i <= 12; $i++) {
                        $hasG = in_array("G$i", $rawGrades) || count(array_filter($rawGrades, fn($rg) => preg_match('/^G' . $i . '[A-Z]?$/i', (string)$rg))) > 0;
                        $gradePayload["G$i"] = $hasG ? 'Y' : '-';
                    }
                    LocalOjtTopicE::create($gradePayload);

                    foreach ($rawGrades as $grCode) {
                        $grCode = trim((string)$grCode);
                        if ($grCode === '') continue;
                        $normGrade = str_starts_with(strtoupper($grCode), 'GRADE') 
                            ? strtoupper($grCode) 
                            : 'GRADE' . strtoupper(substr($grCode, 1));
                        
                        LocalOjtTopicE::create([
                            'TopicNo'     => $topicNo,
                            'Grade'       => $normGrade,
                            'DivCode'     => '-',
                            'DeptCode'    => '-',
                            'SectCode'    => '-',
                            'SubSectCode' => '-',
                            'UnitCode'    => '-',
                            'AddUser'     => $username,
                            'AddDate'     => $nowDate,
                            'AddTime'     => $nowDate,
                        ]);
                    }
                } else {
                    foreach ($rawGrades as $gr) {
                        LocalOjtTopicE::create([
                            'TopicNo' => $topicNo,
                            'Grade' => $gr['Grade'] ?? '-',
                            'DivCode' => $gr['DivCode'] ?? '-',
                            'DeptCode' => $gr['DeptCode'] ?? '-',
                            'SectCode' => $gr['SectCode'] ?? '-',
                            'SubSectCode' => $gr['SubSectCode'] ?? '-',
                            'UnitCode' => $gr['UnitCode'] ?? '-',
                            'G1' => isset($gr['G1']) ? 'Y' : 'N',
                            'G2' => isset($gr['G2']) ? 'Y' : 'N',
                            'G3' => isset($gr['G3']) ? 'Y' : 'N',
                            'G4' => isset($gr['G4']) ? 'Y' : 'N',
                            'G5' => isset($gr['G5']) ? 'Y' : 'N',
                            'G6' => isset($gr['G6']) ? 'Y' : 'N',
                            'G7' => isset($gr['G7']) ? 'Y' : 'N',
                            'G8' => isset($gr['G8']) ? 'Y' : 'N',
                            'G9' => isset($gr['G9']) ? 'Y' : 'N',
                            'G10' => isset($gr['G10']) ? 'Y' : 'N',
                            'G11' => isset($gr['G11']) ? 'Y' : 'N',
                            'G12' => isset($gr['G12']) ? 'Y' : 'N',
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }
            }

            // Simpan SOP F
            if ($request->has('sops')) {
                foreach ($request->input('sops') as $sop) {
                    LocalOjtTopicF::create([
                        'TopicNo' => $topicNo,
                        'SOPNo' => $sop,
                        'AddUser' => $username,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate
                    ]);
                }
            }

            // Simpan Pelatih/Pengajar G
            if ($request->has('trainers')) {
                foreach ($request->input('trainers') as $trainer) {
                    LocalOjtTopicG::create([
                        'TopicNo' => $topicNo,
                        'Trainer' => $trainer,
                        'AddUser' => $username,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate
                    ]);
                }
            }

            // Simpan Jawatan H
            if ($request->has('positions')) {
                foreach ($request->input('positions') as $pos) {
                    LocalOjtTopicH::create([
                        'TopicNo'    => $topicNo,
                        'DivCode'    => $pos['DivCode']    ?? '-',
                        'DeptCode'   => $pos['DeptCode']   ?? '-',
                        'SectCode'   => $pos['SectCode']   ?? '-',
                        'SubSectCode'=> $pos['SubSectCode'] ?? '-',
                        'UnitCode'   => $pos['UnitCode']   ?? '-',
                        'Position'   => $pos['Position']   ?? '-',
                        'OJTCodeNo'  => $pos['OJTCodeNo']  ?? null,
                        'OJTEffDate' => $pos['OJTEffDate'] ?? null,
                        'Grade'      => $pos['Grade']      ?? null,
                        'Status'     => $pos['Status']     ?? 'ACTIVE',
                        'AddUser'    => $username,
                        'AddDate'    => $nowDate,
                        'AddTime'    => $nowDate
                    ]);
                }
            }
        });

        // Tulis ke pangkalan data legasi SQL Server (sqlsrv)
        try {
            DB::connection('sqlsrv')->transaction(function() use ($request, $topicNo, $username, $nowDate) {
                // Jadual IN_0150
                DB::connection('sqlsrv')->table('IN_0150')->insert([
                    'TopicNo' => $topicNo,
                    'Topic' => $request->input('Topic'),
                    'Category' => $request->input('Category', 'OJT'),
                    'Trainer' => $request->input('Trainer', 'SUPERVISOR') ?: 'SUPERVISOR',
                    'Provider' => $request->input('Provider', 'INTERNAL') ?: 'INTERNAL',
                    'Eva_NR' => $request->has('Eva_NR') ? 1 : 0,
                    'Eva_Paper' => $request->has('Eva_Paper') ? 1 : 0,
                    'AddUser' => $username,
                    'AddDate' => $nowDate,
                    'AddTime' => $nowDate
                ]);

                // Jadual IN_0150A
                DB::connection('sqlsrv')->table('IN_0150A')->insert([
                    'TopicNo' => $topicNo,
                    'Topic' => $request->input('Topic'),
                    'AddUser' => $username,
                    'AddDate' => $nowDate,
                    'AddTime' => $nowDate
                ]);

                // B: Kebolehgunaan
                if ($request->has('applicabilities')) {
                    foreach ($request->input('applicabilities') as $app) {
                        DB::connection('sqlsrv')->table('IN_0150B')->insert([
                            'TopicNo' => $topicNo,
                            'DivCode' => $app['DivCode'] ?? '-',
                            'DeptCode' => $app['DeptCode'] ?? '-',
                            'SectCode' => $app['SectCode'] ?? '-',
                            'SubSectCode' => $app['SubSectCode'] ?? '-',
                            'UnitCode' => $app['UnitCode'] ?? '-',
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }

                // C: Kekerapan
                if ($request->has('frequencies')) {
                    foreach ((array) $request->input('frequencies') as $freq) {
                        if (!empty($freq)) {
                            DB::connection('sqlsrv')->table('IN_0150C')->insert([
                                'TopicNo' => $topicNo,
                                'Frequency' => $freq,
                                'AddUser' => $username,
                                'AddDate' => $nowDate,
                                'AddTime' => $nowDate
                            ]);
                        }
                    }
                }

                // D: Kaedah Penilaian
                if ($request->has('evaluations')) {
                    foreach ($request->input('evaluations') as $eva) {
                        DB::connection('sqlsrv')->table('IN_0150D')->insert([
                            'TopicNo' => $topicNo,
                            'Evaluation' => $eva,
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }

                // E: Gred
                if ($request->has('grades')) {
                    $rawGrades = (array) $request->input('grades');
                    $firstEl = reset($rawGrades);
                    if (is_string($firstEl)) {
                        $gradePayload = [
                            'TopicNo'     => $topicNo,
                            'Grade'       => '-',
                            'DivCode'     => '-',
                            'DeptCode'    => '-',
                            'SectCode'    => '-',
                            'SubSectCode' => '-',
                            'UnitCode'    => '-',
                            'AddUser'     => $username,
                            'AddDate'     => $nowDate,
                            'AddTime'     => $nowDate
                        ];
                        for ($i = 1; $i <= 12; $i++) {
                            $hasG = in_array("G$i", $rawGrades) || count(array_filter($rawGrades, fn($rg) => preg_match('/^G' . $i . '[A-Z]?$/i', (string)$rg))) > 0;
                            $gradePayload["G$i"] = $hasG ? 'Y' : '-';
                        }
                        DB::connection('sqlsrv')->table('IN_0150E')->insert($gradePayload);

                        foreach ($rawGrades as $grCode) {
                            $grCode = trim((string)$grCode);
                            if ($grCode === '') continue;
                            $normGrade = str_starts_with(strtoupper($grCode), 'GRADE') 
                                ? strtoupper($grCode) 
                                : 'GRADE' . strtoupper(substr($grCode, 1));

                            DB::connection('sqlsrv')->table('IN_0150E')->insert([
                                'TopicNo'     => $topicNo,
                                'Grade'       => $normGrade,
                                'DivCode'     => '-',
                                'DeptCode'    => '-',
                                'SectCode'    => '-',
                                'SubSectCode' => '-',
                                'UnitCode'    => '-',
                                'AddUser'     => $username,
                                'AddDate'     => $nowDate,
                                'AddTime'     => $nowDate,
                            ]);
                        }
                    } else {
                        foreach ($rawGrades as $gr) {
                            DB::connection('sqlsrv')->table('IN_0150E')->insert([
                                'TopicNo' => $topicNo,
                                'Grade' => $gr['Grade'] ?? '-',
                                'DivCode' => $gr['DivCode'] ?? '-',
                                'DeptCode' => $gr['DeptCode'] ?? '-',
                                'SectCode' => $gr['SectCode'] ?? '-',
                                'SubSectCode' => $gr['SubSectCode'] ?? '-',
                                'UnitCode' => $gr['UnitCode'] ?? '-',
                                'G1' => isset($gr['G1']) ? 'Y' : 'N',
                                'G2' => isset($gr['G2']) ? 'Y' : 'N',
                                'G3' => isset($gr['G3']) ? 'Y' : 'N',
                                'G4' => isset($gr['G4']) ? 'Y' : 'N',
                                'G5' => isset($gr['G5']) ? 'Y' : 'N',
                                'G6' => isset($gr['G6']) ? 'Y' : 'N',
                                'G7' => isset($gr['G7']) ? 'Y' : 'N',
                                'G8' => isset($gr['G8']) ? 'Y' : 'N',
                                'G9' => isset($gr['G9']) ? 'Y' : 'N',
                                'G10' => isset($gr['G10']) ? 'Y' : 'N',
                                'G11' => isset($gr['G11']) ? 'Y' : 'N',
                                'G12' => isset($gr['G12']) ? 'Y' : 'N',
                                'AddUser' => $username,
                                'AddDate' => $nowDate,
                                'AddTime' => $nowDate
                            ]);
                        }
                    }
                }

                // F: SOP
                if ($request->has('sops')) {
                    foreach ($request->input('sops') as $sop) {
                        DB::connection('sqlsrv')->table('IN_0150F')->insert([
                            'TopicNo' => $topicNo,
                            'SOPNo' => $sop,
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }

                // H: Jawatan
                if ($request->has('positions')) {
                    foreach ($request->input('positions') as $pos) {
                        DB::connection('sqlsrv')->table('IN_0150H')->insert([
                            'TopicNo'    => $topicNo,
                            'DivCode'    => $pos['DivCode']    ?? '-',
                            'DeptCode'   => $pos['DeptCode']   ?? '-',
                            'SectCode'   => $pos['SectCode']   ?? '-',
                            'SubSectCode'=> $pos['SubSectCode'] ?? '-',
                            'UnitCode'   => $pos['UnitCode']   ?? '-',
                            'Position'   => $pos['Position']   ?? '-',
                            'OJTCodeNo'  => $pos['OJTCodeNo']  ?? null,
                            'OJTEffDate' => $pos['OJTEffDate'] ?? null,
                            'Grade'      => $pos['Grade']      ?? null,
                            'Status'     => $pos['Status']     ?? 'ACTIVE',
                            'AddUser'    => $username,
                            'AddDate'    => $nowDate,
                            'AddTime'    => $nowDate
                        ]);
                    }
                }

                // G: Pelatih/Pengajar
                if ($request->has('trainers')) {
                    foreach ($request->input('trainers') as $trainer) {
                        DB::connection('sqlsrv')->table('IN_0150G')->insert([
                            'TopicNo' => $topicNo,
                            'Trainer' => $trainer,
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }
            });
        } catch (\Exception $e) {
            Log::error("Legacy DB write failed in OjtTopicController@store: " . $e->getMessage());
        }

        // Pengelogan Jejak Audit
        AuditTrail::create([
            'USER_ID' => $user->EmpNo,
            'USER_NAME' => $user->EmpName,
            'ACTION_TYPE' => 'INSERT',
            'PAGE_NAME' => 'OJT Topics Master',
            'DESCRIPTION' => "Registered new OJT training topic '{$topicNo}' - '{$request->input('Topic')}'",
            'IP_ADDRESS' => $request->ip(),
            'ADDDATE' => date('Y-m-d'),
            'ADDTIME' => date('H:i:s'),
        ]);

        return redirect()->route('training.topics.index')->with('success', "OJT Topic '{$topicNo}' successfully created.");
    }

    public function edit($id, Request $request)
    {
        $id = trim($id);
        // Jika pemanggil menghantar ?ojt=OJT-XXX-XXX-XXX-000, gunakan kod OJT khusus tersebut secara langsung
        $requestedOjt = trim((string) $request->query('ojt', ''));

        // Cari entri topik mengikut TopicNo dahulu, sandaran kepada OJTCodeNo
        $hRow = DB::table('IN_0150H')
            ->where(DB::raw('TRIM(TopicNo)'), $id)
            ->when($requestedOjt !== '', fn($q) => $q->where(DB::raw('TRIM(OJTCodeNo)'), $requestedOjt))
            ->first();

        if (!$hRow) {
            $hRow = DB::table('IN_0150H')
                ->where(DB::raw('TRIM(TopicNo)'), $id)
                ->first();
        }

        if (!$hRow) {
            $hRow = DB::table('IN_0150H')
                ->where(DB::raw('TRIM(OJTCodeNo)'), $id)
                ->first();
        }

        if (!$hRow) {
            try {
                $hRow = DB::connection('sqlsrv')->table('IN_0150H')
                    ->where(DB::raw('RTRIM(TopicNo)'), $id)
                    ->when($requestedOjt !== '', fn($q) => $q->where(DB::raw('RTRIM(OJTCodeNo)'), $requestedOjt))
                    ->first();
                if (!$hRow) {
                    $hRow = DB::connection('sqlsrv')->table('IN_0150H')
                        ->where(DB::raw('RTRIM(OJTCodeNo)'), $id)
                        ->first();
                }
            } catch (\Exception $e) {
                Log::warning("SQL Server IN_0150H fallback failed in edit(): " . $e->getMessage());
            }
        }

        $realTopicNo = $hRow ? trim($hRow->TopicNo) : $id;
        // Utamakan kod OJT yang diminta jika dibekalkan, selainnya ambil daripada baris yang ditemui
        $ojtCodeNo = $requestedOjt !== ''
            ? $requestedOjt
            : (($hRow && trim($hRow->OJTCodeNo) !== '-') ? trim($hRow->OJTCodeNo) : '');

        // Tajuk & butiran topik daripada IN_0150A & IN_0150 tempatan
        $topicTitleRow = DB::table('IN_0150A')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->first();
        $topicBase     = DB::table('IN_0150')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->first();

        if (!$topicTitleRow && !$topicBase) {
            try {
                $topicTitleRow = DB::connection('sqlsrv')->table('IN_0150A')->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)->first();
                $topicBase     = DB::connection('sqlsrv')->table('IN_0150')->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)->first();
            } catch (\Exception $e) {
                Log::warning("SQL Server topic fallback failed in edit(): " . $e->getMessage());
            }
        }

        $topic = (object) [
            'OJTCodeNo' => $ojtCodeNo,
            'TopicNo'   => $realTopicNo,
            'Topic'     => $topicTitleRow ? trim($topicTitleRow->Topic) : ($topicBase ? trim($topicBase->Topic) : $realTopicNo),
            'Category'  => $topicBase ? trim($topicBase->Category ?? 'OJT') : 'OJT',
            'Trainer'   => $topicBase ? trim($topicBase->Trainer ?? 'SUPERVISOR') : 'SUPERVISOR',
            'Provider'  => $topicBase ? trim($topicBase->Provider ?? 'INTERNAL') : 'INTERNAL',
            'Eva_NR'    => $topicBase ? (int) $topicBase->Eva_NR : 0,
            'Eva_Paper' => $topicBase ? (int) $topicBase->Eva_Paper : 0,
        ];

        // Muatkan rekod anak daripada pangkalan data tempatan
        $applicabilities = DB::table('IN_0150B')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->get();
        $frequencies     = DB::table('IN_0150C')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->pluck('Frequency')->map(fn($f) => trim($f))->toArray();
        $evaluations     = DB::table('IN_0150D')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->pluck('Evaluation')->map(fn($e) => trim($e))->toArray();
        $grades          = DB::table('IN_0150E')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->get();
        $sopRows         = DB::table('IN_0150F')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->pluck('SOPNo')->map(fn($s) => trim($s))->toArray();
        $trainers        = DB::table('IN_0150G')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->pluck('Trainer')->map(fn($t) => trim($t))->toArray();
        $positions       = DB::table('IN_0150H')->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)->get();

        if ($positions->isEmpty()) {
            try {
                $positions = DB::connection('sqlsrv')->table('IN_0150H')->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)->get();
            } catch (\Exception $e) {
                Log::warning("Positions SQLSRV fallback failed: " . $e->getMessage());
            }
        }

        // Sandaran untuk jadual anak jika kosong secara tempatan
        try {
            if (empty($frequencies)) {
                $frequencies = DB::connection('sqlsrv')->table('IN_0150C')->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)->pluck('Frequency')->map(fn($f) => trim($f))->toArray();
            }
            if (empty($evaluations)) {
                $evaluations = DB::connection('sqlsrv')->table('IN_0150D')->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)->pluck('Evaluation')->map(fn($e) => trim($e))->toArray();
            }
            if ($grades->isEmpty()) {
                $grades = DB::connection('sqlsrv')->table('IN_0150E')->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)->get();
            }
            if (empty($sopRows)) {
                $sopRows = DB::connection('sqlsrv')->table('IN_0150F')->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)->pluck('SOPNo')->map(fn($s) => trim($s))->toArray();
            }
            if (empty($trainers)) {
                $trainers = DB::connection('sqlsrv')->table('IN_0150G')->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)->pluck('Trainer')->map(fn($t) => trim($t))->toArray();
            }
        } catch (\Exception $e) {
            Log::warning("Child table SQLSRV fallback failed: " . $e->getMessage());
        }

        // Kira gred aktif (kedua-dua lajur legasi Grade cth. GRADE3 dan lajur bendera G1..G12)
        $active_grades = [];
        foreach ($grades as $gRow) {
            $gVal = trim($gRow->Grade ?? '');
            if ($gVal !== '' && $gVal !== '-') {
                $active_grades[] = str_ireplace('GRADE', 'G', $gVal);
            }
            for ($i = 1; $i <= 12; $i++) {
                $colVal = trim($gRow->{"G$i"} ?? '');
                if (strtoupper($colVal) === 'Y' || $colVal === '1') {
                    $active_grades[] = "G$i";
                }
            }
        }

        // Auto-resolve: Sertakan juga gred yang dirangkumi oleh jawatan dalam Skop Organisasi (IN_0150H)
        if (!empty($positions)) {
            $posGradeMap = \Illuminate\Support\Facades\Cache::remember('sy0140_pos_grade_map_v2', 86400, function() {
                try {
                    return DB::connection('sqlsrv')->table('SY_0140')
                        ->where('Grade', '!=', 'ALL')
                        ->select('TPosition', 'Grade')
                        ->get()
                        ->groupBy(fn($r) => trim((string)$r->TPosition))
                        ->map(fn($group) => trim((string)($group->first()->Grade ?? '')))
                        ->toArray();
                } catch (\Exception $e) {
                    return [];
                }
            });

            foreach ($positions as $pRow) {
                $pName = trim((string)($pRow->Position ?? ''));
                $gVal = trim((string)($pRow->Grade ?? ''));
                if (empty($gVal) || $gVal === '-') {
                    $gVal = $posGradeMap[$pName] ?? '';
                }
                if (!empty($gVal) && $gVal !== '-') {
                    $active_grades[] = str_ireplace('GRADE', 'G', $gVal);
                }
            }
        }

        $active_grades = array_values(array_unique($active_grades));
        usort($active_grades, 'strnatcasecmp');

        // Dapatkan butiran SOP (Tajuk, DocRevNo & EffectiveDate) terus daripada Induk QA_0070
        $sops = [];
        if (!empty($sopRows)) {
            $qaDetails = [];
            try {
                $qaRows = DB::connection('sqlsrv')->table('QA_0070')
                    ->whereIn('DocID', $sopRows)
                    ->select('DocID', 'DocName', 'DocRevNo', 'DocStatus', 'EffectiveDate')
                    ->get();
                foreach ($qaRows as $qr) {
                    $key = trim($qr->DocID);
                    $isActive = strtoupper(trim($qr->DocStatus ?? '')) === 'ACTIVE';
                    $effDate = !empty($qr->EffectiveDate) ? strtoupper(date('d-M-Y', strtotime($qr->EffectiveDate))) : '-';

                    // Utamakan rekod ACTIVE jika terdapat pelbagai semakan
                    if (!isset($qaDetails[$key]) || $isActive) {
                        $qaDetails[$key] = [
                            'title'          => trim($qr->DocName ?? ''),
                            'rev'            => trim($qr->DocRevNo ?? ''),
                            'status'         => trim($qr->DocStatus ?? ''),
                            'effective_date' => $effDate
                        ];
                    }
                }
            } catch (\Exception $e) {
                Log::warning("QA_0070 lookup failed: " . $e->getMessage());
            }

            foreach ($sopRows as $sNo) {
                $sNoTrim = trim($sNo);
                $info = $qaDetails[$sNoTrim] ?? null;
                $sops[] = [
                    'id'             => $sNoTrim,
                    'sop_no'         => $sNoTrim,
                    'title'          => $info['title'] ?? '-',
                    'rev'            => $info['rev'] ?? '-',
                    'effective_date' => $info['effective_date'] ?? '-',
                    'status'         => $info['status'] ?? 'ACTIVE'
                ];
            }
        }

        // --- Sesi Latihan (HR_0026) & Sejarah Kompetensi Pelatih (HR_0020) ---
        $training_sessions = [];
        $training_records  = [];
        $participants      = [];

        try {
            $topicTitleStr = trim($topic->Topic ?? '');

            // 1. Dapatkan Sesi HR_0026 (Kelas yang dijalankan untuk topik/OJT ini)
            $titleWords = !empty($topicTitleStr) ? explode(' ', $topicTitleStr) : [];
            $shortTitle = count($titleWords) >= 2 ? ($titleWords[0] . ' ' . $titleWords[1]) : $topicTitleStr;

            $sessionsQuery = DB::table('HR_0026')
                ->where(function($q) use ($realTopicNo, $ojtCodeNo, $topicTitleStr, $shortTitle) {
                    $q->where(DB::raw('TRIM(OJTNo)'), $realTopicNo);
                    if (!empty($ojtCodeNo)) {
                        $q->orWhere(DB::raw('TRIM(OJTNo)'), $ojtCodeNo);
                    }
                    if (!empty($topicTitleStr)) {
                        $q->orWhere(DB::raw('TRIM(TName)'), $topicTitleStr);
                        if (!empty($shortTitle)) {
                            $q->orWhere('TName', 'LIKE', $shortTitle . '%')
                              ->orWhereRaw("? LIKE CONCAT('%', TRIM(TName), '%')", [$topicTitleStr]);
                        }
                    }
                })
                ->whereNull('deleted_at')
                ->orderBy('TSDate', 'desc')
                ->get();

            if ($sessionsQuery->isEmpty()) {
                try {
                    $sessionsQuery = DB::connection('sqlsrv')->table('HR_0026')
                        ->where(function($q) use ($realTopicNo, $ojtCodeNo, $topicTitleStr, $shortTitle) {
                            $q->where(DB::raw('RTRIM(OJTNo)'), $realTopicNo);
                            if (!empty($ojtCodeNo)) {
                                $q->orWhere(DB::raw('RTRIM(OJTNo)'), $ojtCodeNo);
                            }
                            if (!empty($topicTitleStr)) {
                                $q->orWhere(DB::raw('RTRIM(TName)'), $topicTitleStr);
                                if (!empty($shortTitle)) {
                                    $q->orWhere('TName', 'LIKE', $shortTitle . '%')
                                      ->orWhereRaw("? LIKE '%' + RTRIM(TName) + '%'", [$topicTitleStr]);
                                }
                            }
                        })
                        ->orderBy('TSDate', 'desc')
                        ->get();
                } catch (\Exception $ex) {
                    Log::warning("SQLSRV HR_0026 lookup failed: " . $ex->getMessage());
                }
            }

            // 2. Dapatkan Sejarah Kompetensi Pelatih HR_0020 (Penyelesaian kakitangan)
            $recordsQuery = DB::table('HR_0020')
                ->where(function($q) use ($realTopicNo, $topicTitleStr) {
                    $q->where(DB::raw('TRIM(TopicNo)'), $realTopicNo);
                    if (!empty($topicTitleStr)) {
                        $q->orWhere(DB::raw('TRIM(Title)'), $topicTitleStr);
                    }
                })
                ->orderBy('TDate', 'desc')
                ->take(300)
                ->get();

            if ($recordsQuery->isEmpty()) {
                try {
                    $recordsQuery = DB::connection('sqlsrv')->table('HR_0020')
                        ->where(function($q) use ($realTopicNo, $topicTitleStr) {
                            $q->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo);
                            if (!empty($topicTitleStr)) {
                                $q->orWhere(DB::raw('RTRIM(Title)'), $topicTitleStr);
                            }
                        })
                        ->orderBy('TDate', 'desc')
                        ->take(300)
                        ->get();
                } catch (\Exception $ex) {
                    Log::warning("SQLSRV HR_0020 lookup failed: " . $ex->getMessage());
                }
            }

            // 3. Resolusi Pukal Berkelajuan Tinggi bagi Nama Pekerja & Organisasi (Menghapuskan kueri N+1)
            $allEmpIds = collect();
            foreach ($sessionsQuery as $sq) {
                $rawTr = trim($sq->Trainer ?? '');
                if (preg_match('/^\d{4,5}$/', $rawTr)) {
                    $allEmpIds->push($rawTr);
                }
            }
            foreach ($recordsQuery as $rq) {
                $empId = trim($rq->EmpNo ?? $rq->empno ?? '');
                if (!empty($empId)) {
                    $allEmpIds->push($empId);
                }
            }
            $allEmpIds = $allEmpIds->unique()->filter()->values()->all();

            $empMap = [];
            if (!empty($allEmpIds)) {
                $localEmps = DB::table('SY_0100')
                    ->whereIn('EmpNo', $allEmpIds)
                    ->get(['EmpNo', 'EmpName', 'Dept', 'seccode']);
                foreach ($localEmps as $le) {
                    $empMap[trim($le->EmpNo)] = [
                        'name' => trim($le->EmpName ?? ''),
                        'dept' => trim($le->Dept ?? ''),
                        'sec'  => trim($le->seccode ?? '')
                    ];
                }

                $missing = array_diff($allEmpIds, array_keys($empMap));
                if (!empty($missing)) {
                    try {
                        $srvEmps = DB::connection('sqlsrv')->table('SY_0100')
                            ->whereIn('empno', $missing)
                            ->get(['empno', 'empname', 'deptcode', 'seccode']);
                        foreach ($srvEmps as $se) {
                            $eId = trim($se->empno ?? '');
                            $empMap[$eId] = [
                                'name' => trim($se->empname ?? ''),
                                'dept' => trim($se->deptcode ?? ''),
                                'sec'  => trim($se->seccode ?? '')
                            ];
                        }
                    } catch (\Exception $ex) {}
                }
            }

            // 4. Format Sesi untuk Paparan
            foreach ($sessionsQuery as $s) {
                $rawTr = trim($s->Trainer ?? '');
                $trainerName = $empMap[$rawTr]['name'] ?? $rawTr;
                $training_sessions[] = [
                    'TRS'        => trim($s->TRS ?? ''),
                    'TName'      => trim($s->TName ?? ''),
                    'TSDate'     => $s->TSDate ? substr($s->TSDate, 0, 10) : '-',
                    'TEDate'     => $s->TEDate ? substr($s->TEDate, 0, 10) : '-',
                    'TSTime'     => $s->TSTime ? substr($s->TSTime, 0, 5) : '',
                    'TETime'     => $s->TETime ? substr($s->TETime, 0, 5) : '',
                    'Venue'      => trim($s->Venue ?? '-'),
                    'Trainer'    => $trainerName ?: '-',
                    'TrainerId'  => $rawTr,
                    'Target'     => (int) ($s->Target ?? 0),
                    'Actual'     => (int) ($s->Actual ?? 0),
                    'Status'     => trim($s->Status ?? 'OPEN'),
                    'TEE_Status' => trim($s->TEE_Status ?? 'No'),
                    'OJTNo'      => trim($s->OJTNo ?? '')
                ];
            }

            // 5. Format Rekod untuk Paparan
            foreach ($recordsQuery as $r) {
                $eId = trim($r->EmpNo ?? $r->empno ?? '');
                $eInfo = $empMap[$eId] ?? ['name' => $eId, 'dept' => '-', 'sec' => '-'];
                $rawTrainer = trim($r->Trainer ?? '');
                if (strpos($rawTrainer, '@') !== false) {
                    $parts = explode('@', $rawTrainer, 2);
                    $trainerDisplay = $parts[1];
                } else {
                    $trainerDisplay = $rawTrainer;
                }

                $recItem = [
                    'id'         => $r->id ?? null,
                    'EmpNo'      => $eId,
                    'EmpName'    => $eInfo['name'] ?: $eId,
                    'Dept'       => $eInfo['dept'] ?: '-',
                    'Sec'        => $eInfo['sec'] ?: '-',
                    'Title'      => trim($r->Title ?? ''),
                    'TDate'      => $r->TDate ? substr($r->TDate, 0, 10) : '-',
                    'TopicNo'    => trim($r->TopicNo ?? ''),
                    'Trainer'    => $trainerDisplay ?: '-',
                    'Venue'      => trim($r->Venue ?? '-'),
                    'Status'     => trim($r->Status ?? 'Competence'),
                    'SOPNo'      => trim($r->SOPNo ?? '-'),
                    'Period'     => trim($r->Period ?? '-'),
                    'TEE_Status' => trim($r->TEE_Status ?? '-')
                ];
                $training_records[] = $recItem;

                // Tatasusunan peserta legasi untuk keserasian ke belakang
                $participants[] = (object)[
                    'EmpNo'   => $eId,
                    'EmpName' => $eInfo['name'] ?: $eId,
                    'TDate'   => $recItem['TDate'],
                    'Status'  => $recItem['Status']
                ];
            }
        } catch (\Exception $e) {
            Log::warning("Failed to fetch training records in edit(): " . $e->getMessage());
        }

        // --- Log perubahan tajuk ---
        $changeLogs = collect();
        try {
            $changeLogs = DB::connection('sqlsrv')->table('IN_0151')->where('TopicNo', $id)->orderBy('SeqNo', 'desc')->get();
        } catch (\Exception $e) {
            Log::warning("Could not load IN_0151 change logs: " . $e->getMessage());
        }

        // Senarai OJT unik di bawah TopicNo ini
        $ojts = collect($positions)->pluck('OJTCodeNo')
            ->map(fn($o) => trim((string)$o))
            ->filter(fn($o) => !empty($o) && $o !== '-')
            ->unique()
            ->values()
            ->all();

        return response()->json(compact(
            'topic', 'applicabilities', 'frequencies', 'evaluations', 'grades', 'active_grades',
            'sops', 'trainers', 'positions', 'ojts', 'participants',
            'training_sessions', 'training_records', 'changeLogs'
        ));
    }

    /**
     * Carian Topik Latihan AJAX dinamik (HG03).
     * Mencari mengikut TopicNo atau Topic (tajuk topik).
     */
    public function searchTopics(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        try {
            $query = DB::table('IN_0150A as a')
                ->leftJoin('IN_0150 as m', 'a.TopicNo', '=', 'm.TopicNo')
                ->select(
                    'a.TopicNo',
                    'a.Topic',
                    DB::raw("COALESCE(m.Category, 'OJT') as Category")
                );

            $matchingTopicNosFromTrs = [];
            if ($q !== '' && preg_match('/^TRS\d+/i', $q)) {
                $trsRows = DB::table('HR_0026')->where('TRS', 'LIKE', $q . '%')->get();
                foreach ($trsRows as $tr) {
                    if (!empty($tr->OJTNo) && preg_match('/^TR\d+/i', trim($tr->OJTNo))) {
                        $matchingTopicNosFromTrs[] = trim($tr->OJTNo);
                    }
                    if (!empty($tr->TName)) {
                        $tMatched = DB::table('IN_0150A')
                            ->where(function($sq) use ($tr) {
                                $sq->where('Topic', 'LIKE', '%' . trim($tr->TName) . '%')
                                   ->orWhereRaw("? LIKE CONCAT('%', TRIM(Topic), '%')", [trim($tr->TName)]);
                            })
                            ->pluck('TopicNo')
                            ->toArray();
                        $matchingTopicNosFromTrs = array_merge($matchingTopicNosFromTrs, $tMatched);
                    }
                }
                $matchingTopicNosFromTrs = array_unique(array_filter($matchingTopicNosFromTrs));
            }

            if ($q !== '') {
                $query->where(function($sub) use ($q, $matchingTopicNosFromTrs) {
                    $sub->where('a.TopicNo', 'like', "%{$q}%")
                        ->orWhere('a.Topic', 'like', "%{$q}%");
                    if (!empty($matchingTopicNosFromTrs)) {
                        $sub->orWhereIn('a.TopicNo', $matchingTopicNosFromTrs);
                    }
                });
            }

            $rows = $query->orderBy('a.TopicNo')
                ->limit(100)
                ->get();

            // Dapatkan jumlah OJT bagi topik-topik ini
            $topicNos = $rows->pluck('TopicNo')->all();
            $ojtCounts = [];
            if (!empty($topicNos)) {
                $ojtCounts = DB::table('IN_0150H')
                    ->whereIn('TopicNo', $topicNos)
                    ->whereNotNull('OJTCodeNo')
                    ->where('OJTCodeNo', '!=', '')
                    ->where('OJTCodeNo', '!=', '-')
                    ->select('TopicNo', DB::raw('count(distinct OJTCodeNo) as ojt_count'))
                    ->groupBy('TopicNo')
                    ->pluck('ojt_count', 'TopicNo')
                    ->all();
            }

            $results = $rows->map(function($t) use ($ojtCounts) {
                $tNo = trim($t->TopicNo);
                return [
                    'TopicNo'  => $tNo,
                    'Topic'    => trim($t->Topic),
                    'Category' => trim($t->Category),
                    'OjtCount' => $ojtCounts[$tNo] ?? 0,
                ];
            })->values();

            return response()->json(['results' => $results]);
        } catch (\Exception $e) {
            Log::warning("Topic search failed: " . $e->getMessage());
            return response()->json(['results' => [], 'error' => $e->getMessage()]);
        }
    }

    /**
     * Carian SOP AJAX dinamik terhadap QA_0070 (ACTIVE sahaja).
     * Mencari mengikut DocID (No SOP) atau DocName (Tajuk SOP).
     */
    public function searchSops(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', 'all')); // 'no', 'title', or 'all'
        $isModal = $request->boolean('modal') || $request->boolean('all');

        if (!$isModal && strlen($q) < 2) {
            return response()->json(['results' => [], 'total' => 0]);
        }

        try {
            $query = DB::connection('sqlsrv')
                ->table('QA_0070')
                ->where(DB::raw("UPPER(TRIM(DocStatus))"), 'ACTIVE');

            if ($q !== '') {
                if ($type === 'no') {
                    $query->where('DocID', 'LIKE', '%' . $q . '%');
                } elseif ($type === 'title') {
                    $query->where('DocName', 'LIKE', '%' . $q . '%');
                } else {
                    $query->where(function($sub) use ($q) {
                        $sub->where('DocID', 'LIKE', '%' . $q . '%')
                            ->orWhere('DocName', 'LIKE', '%' . $q . '%');
                    });
                }
            }

            $limit = $isModal ? 250 : 30;

            $rows = $query->select('DocID', 'DocName', 'DocRevNo', 'DocDeptCode', 'EffectiveDate')
                ->orderBy('DocID')
                ->take($limit)
                ->get();

            $results = $rows->map(fn($r) => [
                'id'             => trim($r->DocID),
                'sop_no'         => trim($r->DocID),
                'name'           => trim($r->DocName),
                'rev'            => trim($r->DocRevNo ?? ''),
                'dept'           => trim($r->DocDeptCode ?? ''),
                'effective_date' => !empty($r->EffectiveDate) ? strtoupper(date('d-M-Y', strtotime($r->EffectiveDate))) : '-'
            ])->values();

            return response()->json([
                'results' => $results,
                'total'   => $results->count()
            ]);
        } catch (\Exception $e) {
            Log::warning('SOP search failed: ' . $e->getMessage());
            return response()->json(['results' => [], 'total' => 0, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Carian Topik Latihan untuk Topic Listing Grid HG03 (menyokong penapis DIV-DEPT-SEC-CAT, SELECTION TOPIC/SOPNO, dan query pantas).
     */
    public function searchTopicsListing(Request $request)
    {
        $queryStr = trim($request->input('query', $request->input('search', '')));
        $selection = strtoupper(trim($request->input('selection', $request->input('category_type', 'TOPIC'))));
        $optionVal = trim($request->input('option_val', ''));
        $div = strtoupper(trim($request->input('div', '')));
        $dept = strtoupper(trim($request->input('dept', '')));
        $sect = strtoupper(trim($request->input('sect', '')));
        $category = strtoupper(trim($request->input('category', '')));

        try {
            $topicNumbers = null;

            // 1. If selection is SOPNO and optionVal is given (query IN_0150F)
            if ($selection === 'SOPNO' && !empty($optionVal)) {
                try {
                    $sopTopicNos = DB::connection('sqlsrv')->table('IN_0150F')
                        ->where('SOPNo', 'like', "%{$optionVal}%")
                        ->pluck('TopicNo')
                        ->map(fn($v) => trim($v))
                        ->unique()
                        ->filter()
                        ->values()
                        ->all();
                } catch (\Exception $e) {
                    $sopTopicNos = DB::table('IN_0150F')
                        ->where('SOPNo', 'like', "%{$optionVal}%")
                        ->pluck('TopicNo')
                        ->map(fn($v) => trim($v))
                        ->unique()
                        ->filter()
                        ->values()
                        ->all();
                }
                $topicNumbers = $sopTopicNos;
            }

            // 2. If DIV, DEPT, or SECT filters are set
            if (!empty($div) || !empty($dept) || !empty($sect)) {
                $orgQuery = DB::table('IN_0150H')->whereNotNull('TopicNo')->where('TopicNo', '!=', '');
                if (!empty($div)) $orgQuery->where('DivCode', $div);
                if (!empty($dept)) $orgQuery->where('DeptCode', $dept);
                if (!empty($sect)) $orgQuery->where('SectCode', $sect);
                $orgTopicNos = $orgQuery->pluck('TopicNo')->map(fn($v) => trim($v))->unique()->filter()->values()->all();

                $bQuery = DB::table('IN_0150B')->whereNotNull('TopicNo')->where('TopicNo', '!=', '');
                if (!empty($div)) $bQuery->where('DivCode', $div);
                if (!empty($dept)) $bQuery->where('DeptCode', $dept);
                if (!empty($sect)) $bQuery->where('SectCode', $sect);
                $bTopicNos = $bQuery->pluck('TopicNo')->map(fn($v) => trim($v))->unique()->filter()->values()->all();

                $combinedOrgNos = array_unique(array_merge($orgTopicNos, $bTopicNos));
                if ($topicNumbers !== null) {
                    $topicNumbers = array_values(array_intersect($topicNumbers, $combinedOrgNos));
                } else {
                    $topicNumbers = array_values($combinedOrgNos);
                }
            }

            // 3. Query main table IN_0150A joined with IN_0150 & IN_0150H
            $qBuilder = DB::table('IN_0150A as a')
                ->leftJoin('IN_0150 as m', DB::raw('TRIM(a.TopicNo)'), '=', DB::raw('TRIM(m.TopicNo)'))
                ->leftJoin('IN_0150H as h', DB::raw('TRIM(a.TopicNo)'), '=', DB::raw('TRIM(h.TopicNo)'))
                ->whereNotNull('a.TopicNo')
                ->where('a.TopicNo', '!=', '');

            if ($topicNumbers !== null) {
                $qBuilder->whereIn(DB::raw('TRIM(a.TopicNo)'), $topicNumbers);
            }

            if (!empty($category)) {
                if ($category === 'OJT') {
                    $qBuilder->where(function($q) {
                        $q->where('m.Category', 'OJT')
                          ->orWhereNull('m.Category')
                          ->orWhere('m.Category', '');
                    });
                } else {
                    $qBuilder->where('m.Category', $category);
                }
            }

            if (!empty($queryStr)) {
                $qBuilder->where(function($q) use ($queryStr) {
                    $q->where('a.Topic', 'like', "%{$queryStr}%")
                      ->orWhere('a.TopicNo', 'like', "%{$queryStr}%")
                      ->orWhere('h.OJTCodeNo', 'like', "%{$queryStr}%");
                });
            }

            $rows = $qBuilder->select(
                DB::raw("TRIM(a.TopicNo) as TopicNo"),
                DB::raw("COALESCE(TRIM(a.Topic), '-') as Topic"),
                DB::raw("COALESCE(MIN(TRIM(h.OJTCodeNo)), '') as OJTCodeNo")
            )
            ->groupBy(DB::raw("TRIM(a.TopicNo)"), DB::raw("COALESCE(TRIM(a.Topic), '-')"))
            ->orderBy('a.TopicNo')->get();

            if ($rows->isEmpty() && empty($queryStr) && empty($optionVal)) {
                $rows = DB::table('IN_0150A')
                    ->select(
                        DB::raw("TRIM(TopicNo) as TopicNo"),
                        DB::raw("COALESCE(TRIM(Topic), '-') as Topic"),
                        DB::raw("'' as OJTCodeNo")
                    )->orderBy('TopicNo')->get();
            }

            $mappedTopics = $rows->map(function($t) {
                $tNo = trim($t->TopicNo ?? '');
                $oNo = trim($t->OJTCodeNo ?? '');
                return [
                    'OJTNo' => $tNo,
                    'TopicNo' => $tNo,
                    'OJTCodeNo' => $oNo,
                    'Topic' => trim($t->Topic ?? '-')
                ];
            })->values();

            return response()->json(['success' => true, 'topics' => $mappedTopics]);
        } catch (\Exception $e) {
            Log::error("Error searching topics listing for HG03: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Carian SOPNo dari mssql.IN_0150F untuk modal carian SOP HG03 (seperti HG02).
     */
    public function searchSopsCatalog(Request $request)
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
                    DB::raw('COALESCE(RTRIM(a.Topic), \'-\') as Topic')
                ])->orderBy(DB::raw('RTRIM(f.SOPNo)'))->limit(250)->get();
            } catch (\Exception $e) {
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
                    DB::raw('COALESCE(TRIM(a.Topic), \'-\') as Topic')
                ])->orderBy('f.SOPNo')->limit(250)->get();
            }

            return response()->json(['success' => true, 'sops' => $sops]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'Topic' => 'required|string|max:255',
            'Category' => 'nullable|string|max:50',
            'Trainer' => 'nullable|string|max:50',
            'Provider' => 'nullable|string|max:50',
            'applicabilities' => 'nullable|array',
            'frequencies' => 'nullable|array',
            'evaluations' => 'nullable|array',
            'grades' => 'nullable|array',
            'sops' => 'nullable|array',
            'trainers' => 'nullable|array',
            'positions' => 'nullable|array',
        ]);

        $topicNo = trim($id);
        $user = auth()->user();
        $username = $user->EmpNo . '@' . $user->EmpName;
        $nowDate = date('Y-m-d H:i:s');

        // Tulis ke pangkalan data cermin tempatan MySQL
        DB::transaction(function () use ($request, $topicNo, $username, $nowDate) {
            LocalOjtTopic::updateOrCreate(
                ['TopicNo' => $topicNo],
                [
                    'Topic' => $request->input('Topic'),
                    'Category' => $request->input('Category', 'OJT'),
                    'Trainer' => $request->input('Trainer', 'SUPERVISOR') ?: 'SUPERVISOR',
                    'Provider' => $request->input('Provider', 'INTERNAL') ?: 'INTERNAL',
                    'Eva_NR' => $request->has('Eva_NR') ? 1 : 0,
                    'Eva_Paper' => $request->has('Eva_Paper') ? 1 : 0,
                    'EditUser' => $username,
                    'EditDate' => $nowDate,
                    'EditTime' => $nowDate
                ]
            );

            LocalOjtTopicA::where('TopicNo', $topicNo)->update([
                'Topic' => $request->input('Topic'),
                'EditUser' => $username,
                'EditDate' => $nowDate,
                'EditTime' => $nowDate
            ]);

            // Kebolehgunaan
            LocalOjtTopicB::where('TopicNo', $topicNo)->delete();
            if ($request->has('applicabilities')) {
                foreach ($request->input('applicabilities') as $app) {
                    LocalOjtTopicB::create([
                        'TopicNo' => $topicNo,
                        'DivCode' => $app['DivCode'] ?? '-',
                        'DeptCode' => $app['DeptCode'] ?? '-',
                        'SectCode' => $app['SectCode'] ?? '-',
                        'SubSectCode' => $app['SubSectCode'] ?? '-',
                        'UnitCode' => $app['UnitCode'] ?? '-',
                        'AddUser' => $username,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate
                    ]);
                }
            }

            // Kekerapan
            LocalOjtTopicC::where('TopicNo', $topicNo)->delete();
            if ($request->has('frequencies')) {
                foreach ((array) $request->input('frequencies') as $freq) {
                    if (!empty($freq)) {
                        LocalOjtTopicC::create([
                            'TopicNo' => $topicNo,
                            'Frequency' => $freq,
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }
            }

            // Kaedah Penilaian
            LocalOjtTopicD::where('TopicNo', $topicNo)->delete();
            if ($request->has('evaluations')) {
                foreach ($request->input('evaluations') as $eva) {
                    LocalOjtTopicD::create([
                        'TopicNo' => $topicNo,
                        'Evaluation' => $eva,
                        'AddUser' => $username,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate
                    ]);
                }
            }

            // Gred
            LocalOjtTopicE::where('TopicNo', $topicNo)->delete();
            if ($request->has('grades')) {
                $rawGrades = (array) $request->input('grades');
                $firstEl = reset($rawGrades);
                if (is_string($firstEl)) {
                    $gradePayload = [
                        'TopicNo'     => $topicNo,
                        'Grade'       => '-',
                        'DivCode'     => '-',
                        'DeptCode'    => '-',
                        'SectCode'    => '-',
                        'SubSectCode' => '-',
                        'UnitCode'    => '-',
                        'AddUser'     => $username,
                        'AddDate'     => $nowDate,
                        'AddTime'     => $nowDate
                    ];
                    for ($i = 1; $i <= 12; $i++) {
                        $hasG = in_array("G$i", $rawGrades) || count(array_filter($rawGrades, fn($rg) => preg_match('/^G' . $i . '[A-Z]?$/i', (string)$rg))) > 0;
                        $gradePayload["G$i"] = $hasG ? 'Y' : '-';
                    }
                    LocalOjtTopicE::create($gradePayload);

                    foreach ($rawGrades as $grCode) {
                        $grCode = trim((string)$grCode);
                        if ($grCode === '') continue;
                        $normGrade = str_starts_with(strtoupper($grCode), 'GRADE') 
                            ? strtoupper($grCode) 
                            : 'GRADE' . strtoupper(substr($grCode, 1));
                        
                        LocalOjtTopicE::create([
                            'TopicNo'     => $topicNo,
                            'Grade'       => $normGrade,
                            'DivCode'     => '-',
                            'DeptCode'    => '-',
                            'SectCode'    => '-',
                            'SubSectCode' => '-',
                            'UnitCode'    => '-',
                            'AddUser'     => $username,
                            'AddDate'     => $nowDate,
                            'AddTime'     => $nowDate,
                        ]);
                    }
                } else {
                    foreach ($rawGrades as $gr) {
                        LocalOjtTopicE::create([
                            'TopicNo' => $topicNo,
                            'Grade' => $gr['Grade'] ?? '-',
                            'DivCode' => $gr['DivCode'] ?? '-',
                            'DeptCode' => $gr['DeptCode'] ?? '-',
                            'SectCode' => $gr['SectCode'] ?? '-',
                            'SubSectCode' => $gr['SubSectCode'] ?? '-',
                            'UnitCode' => $gr['UnitCode'] ?? '-',
                            'G1' => isset($gr['G1']) ? 'Y' : 'N',
                            'G2' => isset($gr['G2']) ? 'Y' : 'N',
                            'G3' => isset($gr['G3']) ? 'Y' : 'N',
                            'G4' => isset($gr['G4']) ? 'Y' : 'N',
                            'G5' => isset($gr['G5']) ? 'Y' : 'N',
                            'G6' => isset($gr['G6']) ? 'Y' : 'N',
                            'G7' => isset($gr['G7']) ? 'Y' : 'N',
                            'G8' => isset($gr['G8']) ? 'Y' : 'N',
                            'G9' => isset($gr['G9']) ? 'Y' : 'N',
                            'G10' => isset($gr['G10']) ? 'Y' : 'N',
                            'G11' => isset($gr['G11']) ? 'Y' : 'N',
                            'G12' => isset($gr['G12']) ? 'Y' : 'N',
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }
            }

            // SOP
            LocalOjtTopicF::where('TopicNo', $topicNo)->delete();
            if ($request->has('sops')) {
                foreach ($request->input('sops') as $sop) {
                    LocalOjtTopicF::create([
                        'TopicNo' => $topicNo,
                        'SOPNo' => $sop,
                        'AddUser' => $username,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate
                    ]);
                }
            }

            // Pelatih/Pengajar
            LocalOjtTopicG::where('TopicNo', $topicNo)->delete();
            if ($request->has('trainers')) {
                foreach ($request->input('trainers') as $trainer) {
                    LocalOjtTopicG::create([
                        'TopicNo' => $topicNo,
                        'Trainer' => $trainer,
                        'AddUser' => $username,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate
                    ]);
                }
            }

            // Jawatan H
            LocalOjtTopicH::where('TopicNo', $topicNo)->delete();
            if ($request->has('positions')) {
                foreach ($request->input('positions') as $pos) {
                    LocalOjtTopicH::create([
                        'TopicNo'    => $topicNo,
                        'DivCode'    => $pos['DivCode']    ?? '-',
                        'DeptCode'   => $pos['DeptCode']   ?? '-',
                        'SectCode'   => $pos['SectCode']   ?? '-',
                        'SubSectCode'=> $pos['SubSectCode'] ?? '-',
                        'UnitCode'   => $pos['UnitCode']   ?? '-',
                        'Position'   => $pos['Position']   ?? '-',
                        'OJTCodeNo'  => $pos['OJTCodeNo']  ?? null,
                        'OJTEffDate' => $pos['OJTEffDate'] ?? null,
                        'Grade'      => $pos['Grade']      ?? null,
                        'Status'     => $pos['Status']     ?? 'ACTIVE',
                        'AddUser'    => $username,
                        'AddDate'    => $nowDate,
                        'AddTime'    => $nowDate
                    ]);
                }
            }
        });

        // Tulis ke SQL Server legasi (sqlsrv)
        try {
            DB::connection('sqlsrv')->transaction(function() use ($request, $topicNo, $username, $nowDate) {
                DB::connection('sqlsrv')->table('IN_0150')->where('TopicNo', $topicNo)->update([
                    'Topic' => $request->input('Topic'),
                    'Category' => $request->input('Category', 'OJT'),
                    'Trainer' => $request->input('Trainer', 'SUPERVISOR') ?: 'SUPERVISOR',
                    'Provider' => $request->input('Provider', 'INTERNAL') ?: 'INTERNAL',
                    'Eva_NR' => $request->has('Eva_NR') ? 1 : 0,
                    'Eva_Paper' => $request->has('Eva_Paper') ? 1 : 0,
                    'EditUser' => $username,
                    'EditDate' => $nowDate,
                    'EditTime' => $nowDate
                ]);

                DB::connection('sqlsrv')->table('IN_0150A')->where('TopicNo', $topicNo)->update([
                    'Topic' => $request->input('Topic'),
                    'EditUser' => $username,
                    'EditDate' => $nowDate,
                    'EditTime' => $nowDate
                ]);

                // B: Kebolehgunaan
                DB::connection('sqlsrv')->table('IN_0150B')->where('TopicNo', $topicNo)->delete();
                if ($request->has('applicabilities')) {
                    foreach ($request->input('applicabilities') as $app) {
                        DB::connection('sqlsrv')->table('IN_0150B')->insert([
                            'TopicNo' => $topicNo,
                            'DivCode' => $app['DivCode'] ?? '-',
                            'DeptCode' => $app['DeptCode'] ?? '-',
                            'SectCode' => $app['SectCode'] ?? '-',
                            'SubSectCode' => $app['SubSectCode'] ?? '-',
                            'UnitCode' => $app['UnitCode'] ?? '-',
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }

                // C: Kekerapan
                DB::connection('sqlsrv')->table('IN_0150C')->where('TopicNo', $topicNo)->delete();
                if ($request->has('frequencies')) {
                    foreach ((array) $request->input('frequencies') as $freq) {
                        if (!empty($freq)) {
                            DB::connection('sqlsrv')->table('IN_0150C')->insert([
                                'TopicNo' => $topicNo,
                                'Frequency' => $freq,
                                'AddUser' => $username,
                                'AddDate' => $nowDate,
                                'AddTime' => $nowDate
                            ]);
                        }
                    }
                }

                // D: Kaedah Penilaian
                DB::connection('sqlsrv')->table('IN_0150D')->where('TopicNo', $topicNo)->delete();
                if ($request->has('evaluations')) {
                    foreach ($request->input('evaluations') as $eva) {
                        DB::connection('sqlsrv')->table('IN_0150D')->insert([
                            'TopicNo' => $topicNo,
                            'Evaluation' => $eva,
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }

                // E: Gred
                DB::connection('sqlsrv')->table('IN_0150E')->where('TopicNo', $topicNo)->delete();
                if ($request->has('grades')) {
                    $rawGrades = (array) $request->input('grades');
                    $firstEl = reset($rawGrades);
                    if (is_string($firstEl)) {
                        $gradePayload = [
                            'TopicNo'     => $topicNo,
                            'Grade'       => '-',
                            'DivCode'     => '-',
                            'DeptCode'    => '-',
                            'SectCode'    => '-',
                            'SubSectCode' => '-',
                            'UnitCode'    => '-',
                            'AddUser'     => $username,
                            'AddDate'     => $nowDate,
                            'AddTime'     => $nowDate
                        ];
                        for ($i = 1; $i <= 12; $i++) {
                            $hasG = in_array("G$i", $rawGrades) || count(array_filter($rawGrades, fn($rg) => preg_match('/^G' . $i . '[A-Z]?$/i', (string)$rg))) > 0;
                            $gradePayload["G$i"] = $hasG ? 'Y' : '-';
                        }
                        DB::connection('sqlsrv')->table('IN_0150E')->insert($gradePayload);

                        foreach ($rawGrades as $grCode) {
                            $grCode = trim((string)$grCode);
                            if ($grCode === '') continue;
                            $normGrade = str_starts_with(strtoupper($grCode), 'GRADE') 
                                ? strtoupper($grCode) 
                                : 'GRADE' . strtoupper(substr($grCode, 1));

                            DB::connection('sqlsrv')->table('IN_0150E')->insert([
                                'TopicNo'     => $topicNo,
                                'Grade'       => $normGrade,
                                'DivCode'     => '-',
                                'DeptCode'    => '-',
                                'SectCode'    => '-',
                                'SubSectCode' => '-',
                                'UnitCode'    => '-',
                                'AddUser'     => $username,
                                'AddDate'     => $nowDate,
                                'AddTime'     => $nowDate,
                            ]);
                        }
                    } else {
                        foreach ($rawGrades as $gr) {
                            DB::connection('sqlsrv')->table('IN_0150E')->insert([
                                'TopicNo' => $topicNo,
                                'Grade' => $gr['Grade'] ?? '-',
                                'DivCode' => $gr['DivCode'] ?? '-',
                                'DeptCode' => $gr['DeptCode'] ?? '-',
                                'SectCode' => $gr['SectCode'] ?? '-',
                                'SubSectCode' => $gr['SubSectCode'] ?? '-',
                                'UnitCode' => $gr['UnitCode'] ?? '-',
                                'G1' => isset($gr['G1']) ? 'Y' : 'N',
                                'G2' => isset($gr['G2']) ? 'Y' : 'N',
                                'G3' => isset($gr['G3']) ? 'Y' : 'N',
                                'G4' => isset($gr['G4']) ? 'Y' : 'N',
                                'G5' => isset($gr['G5']) ? 'Y' : 'N',
                                'G6' => isset($gr['G6']) ? 'Y' : 'N',
                                'G7' => isset($gr['G7']) ? 'Y' : 'N',
                                'G8' => isset($gr['G8']) ? 'Y' : 'N',
                                'G9' => isset($gr['G9']) ? 'Y' : 'N',
                                'G10' => isset($gr['G10']) ? 'Y' : 'N',
                                'G11' => isset($gr['G11']) ? 'Y' : 'N',
                                'G12' => isset($gr['G12']) ? 'Y' : 'N',
                                'AddUser' => $username,
                                'AddDate' => $nowDate,
                                'AddTime' => $nowDate
                            ]);
                        }
                    }
                }

                // F: SOP
                DB::connection('sqlsrv')->table('IN_0150F')->where('TopicNo', $topicNo)->delete();
                if ($request->has('sops')) {
                    foreach ($request->input('sops') as $sop) {
                        DB::connection('sqlsrv')->table('IN_0150F')->insert([
                            'TopicNo' => $topicNo,
                            'SOPNo' => $sop,
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }

                // G: Pelatih/Pengajar
                DB::connection('sqlsrv')->table('IN_0150G')->where('TopicNo', $topicNo)->delete();
                if ($request->has('trainers')) {
                    foreach ($request->input('trainers') as $trainer) {
                        DB::connection('sqlsrv')->table('IN_0150G')->insert([
                            'TopicNo' => $topicNo,
                            'Trainer' => $trainer,
                            'AddUser' => $username,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate
                        ]);
                    }
                }

                // H: Jawatan
                DB::connection('sqlsrv')->table('IN_0150H')->where('TopicNo', $topicNo)->delete();
                if ($request->has('positions')) {
                    foreach ($request->input('positions') as $pos) {
                        DB::connection('sqlsrv')->table('IN_0150H')->insert([
                            'TopicNo'    => $topicNo,
                            'DivCode'    => $pos['DivCode']    ?? '-',
                            'DeptCode'   => $pos['DeptCode']   ?? '-',
                            'SectCode'   => $pos['SectCode']   ?? '-',
                            'SubSectCode'=> $pos['SubSectCode'] ?? '-',
                            'UnitCode'   => $pos['UnitCode']   ?? '-',
                            'Position'   => $pos['Position']   ?? '-',
                            'OJTCodeNo'  => $pos['OJTCodeNo']  ?? null,
                            'OJTEffDate' => $pos['OJTEffDate'] ?? null,
                            'Grade'      => $pos['Grade']      ?? null,
                            'Status'     => $pos['Status']     ?? 'ACTIVE',
                            'AddUser'    => $username,
                            'AddDate'    => $nowDate,
                            'AddTime'    => $nowDate
                        ]);
                    }
                }
            });
        } catch (\Exception $e) {
            Log::error("Legacy DB write failed in OjtTopicController@update: " . $e->getMessage());
        }

        // Pengelogan Jejak Audit
        AuditTrail::create([
            'USER_ID' => $user->EmpNo,
            'USER_NAME' => $user->EmpName,
            'ACTION_TYPE' => 'UPDATE',
            'PAGE_NAME' => 'OJT Topics Master',
            'DESCRIPTION' => "Updated details and parameters for OJT topic '{$topicNo}' - '{$request->input('Topic')}'",
            'IP_ADDRESS' => $request->ip(),
            'ADDDATE' => date('Y-m-d'),
            'ADDTIME' => date('H:i:s'),
        ]);

        return redirect()->route('training.topics.index')->with('success', "OJT Topic '{$topicNo}' successfully updated.");
    }

    public function destroy(Request $request, $id)
    {
        $topicNo = trim($id);
        $user = auth()->user();

        // Tulis ke pangkalan data cermin tempatan MySQL (pemadaman lembut)
        DB::transaction(function () use ($topicNo) {
            LocalOjtTopic::where('TopicNo', $topicNo)->delete();
            LocalOjtTopicA::where('TopicNo', $topicNo)->delete();
            LocalOjtTopicB::where('TopicNo', $topicNo)->delete();
            LocalOjtTopicC::where('TopicNo', $topicNo)->delete();
            LocalOjtTopicD::where('TopicNo', $topicNo)->delete();
            LocalOjtTopicE::where('TopicNo', $topicNo)->delete();
            LocalOjtTopicF::where('TopicNo', $topicNo)->delete();
            LocalOjtTopicG::where('TopicNo', $topicNo)->delete();
            LocalOjtTopicH::where('TopicNo', $topicNo)->delete();
        });

        // Tulis ke SQL Server legasi (padam secara fizikal atau kekalkan sedia ada, mengikut VB6 legasi yang memadam secara fizikal)
        try {
            DB::connection('sqlsrv')->transaction(function() use ($topicNo) {
                DB::connection('sqlsrv')->table('IN_0150')->where('TopicNo', $topicNo)->delete();
                DB::connection('sqlsrv')->table('IN_0150A')->where('TopicNo', $topicNo)->delete();
                DB::connection('sqlsrv')->table('IN_0150B')->where('TopicNo', $topicNo)->delete();
                DB::connection('sqlsrv')->table('IN_0150C')->where('TopicNo', $topicNo)->delete();
                DB::connection('sqlsrv')->table('IN_0150D')->where('TopicNo', $topicNo)->delete();
                DB::connection('sqlsrv')->table('IN_0150E')->where('TopicNo', $topicNo)->delete();
                DB::connection('sqlsrv')->table('IN_0150F')->where('TopicNo', $topicNo)->delete();
                DB::connection('sqlsrv')->table('IN_0150G')->where('TopicNo', $topicNo)->delete();
                DB::connection('sqlsrv')->table('IN_0150H')->where('TopicNo', $topicNo)->delete();
            });
        } catch (\Exception $e) {
            Log::error("Legacy DB delete failed in OjtTopicController@destroy: " . $e->getMessage());
        }

        // Pengelogan Jejak Audit
        AuditTrail::create([
            'USER_ID' => $user->EmpNo,
            'USER_NAME' => $user->EmpName,
            'ACTION_TYPE' => 'DELETE',
            'PAGE_NAME' => 'OJT Topics Master',
            'DESCRIPTION' => "Soft deleted OJT topic '{$topicNo}' and removed its references.",
            'IP_ADDRESS' => $request->ip(),
            'ADDDATE' => date('Y-m-d'),
            'ADDTIME' => date('H:i:s'),
        ]);

        return redirect()->route('training.topics.index')->with('success', "OJT Topic '{$topicNo}' successfully deleted.");
    }

    public function changeTitle(Request $request)
    {
        $validated = $request->validate([
            'TopicNo' => 'required|string|max:20',
            'NewTopic' => 'required|string|max:255',
            'Reason' => 'required|string|max:255',
            'RequestedBy' => 'required|string|max:100',
            'EffDate' => 'required|date',
        ]);

        $topicNo = trim($request->input('TopicNo'));
        $newTopic = strtoupper(trim($request->input('NewTopic')));
        $reason = trim($request->input('Reason'));
        $requestedBy = trim($request->input('RequestedBy'));
        $effDate = $request->input('EffDate');

        $user = auth()->user();
        $changeBy = $user->EmpNo . '@' . $user->EmpName;
        $nowDate = date('d-M-Y');
        $nowTime = date('H:i');

        try {
            DB::transaction(function() use ($topicNo, $newTopic, $reason, $requestedBy, $changeBy, $nowDate, $nowTime, $effDate) {
                // Cari topik sedia ada secara tempatan
                $localTopicA = LocalOjtTopicA::where('TopicNo', $topicNo)->first();
                if (!$localTopicA) {
                    throw new \Exception("Topic No '{$topicNo}' does not exist.");
                }

                $oldTopicDesc = $localTopicA->Topic;

                // Tentukan SeqNo
                $seqNo = LocalOjtTopicChangeLog::where('TopicNo', $topicNo)->count() + 1;

                // Masukkan log IN_0151 tempatan
                LocalOjtTopicChangeLog::create([
                    'TopicNo' => $topicNo,
                    'SeqNo' => $seqNo,
                    'OldTopicDesc' => $oldTopicDesc,
                    'NewTopicDesc' => $newTopic,
                    'Justification' => $reason,
                    'Requestedby' => $requestedBy,
                    'ChangeBy' => $changeBy,
                    'ChangeDate' => $nowDate,
                    'ChangeTime' => $nowTime,
                    'EffDate' => date('d-M-Y', strtotime($effDate)),
                ]);

                // Kemas kini IN_0150A & IN_0150 tempatan (Induk Topik)
                $localTopicA->update([
                    'Topic' => $newTopic,
                    'EditUser' => $changeBy,
                    'EditDate' => date('Y-m-d H:i:s'),
                    'EditTime' => date('Y-m-d H:i:s'),
                ]);

                $localTopic = LocalOjtTopic::where('TopicNo', $topicNo)->first();
                if ($localTopic) {
                    $localTopic->update([
                        'Topic' => $newTopic,
                        'EditUser' => $changeBy,
                        'EditDate' => date('Y-m-d H:i:s'),
                        'EditTime' => date('Y-m-d H:i:s'),
                    ]);
                }

                // Gandakan penulisan jarak jauh (sqlsrv) untuk penyelarasan
                try {
                    DB::connection('sqlsrv')->table('IN_0150A')
                        ->where('TopicNo', $topicNo)
                        ->update([
                            'Topic' => $newTopic,
                            'EditUser' => $changeBy,
                            'EditDate' => date('Y-m-d H:i:s'),
                            'EditTime' => date('Y-m-d H:i:s'),
                        ]);

                    DB::connection('sqlsrv')->table('IN_0150')
                        ->where('TopicNo', $topicNo)
                        ->update([
                            'Topic' => $newTopic,
                            'EditUser' => $changeBy,
                            'EditDate' => date('Y-m-d H:i:s'),
                            'EditTime' => date('Y-m-d H:i:s'),
                        ]);

                    DB::connection('sqlsrv')->table('IN_0151')->insert([
                        'TopicNo' => $topicNo,
                        'SeqNo' => $seqNo,
                        'OldTopicDesc' => $oldTopicDesc,
                        'NewTopicDesc' => $newTopic,
                        'Justification' => $reason,
                        'Requestedby' => $requestedBy,
                        'ChangeBy' => $changeBy,
                        'ChangeDate' => $nowDate,
                        'ChangeTime' => $nowTime,
                        'EffDate' => date('d-M-Y', strtotime($effDate)),
                    ]);
                } catch (\Exception $e) {
                    Log::warning("SQLSRV synchronization failed during Change Title: " . $e->getMessage());
                }

                // Tulis ke Jejak Audit
                AuditTrail::create([
                    'USER_ID' => $user->EmpNo,
                    'USER_NAME' => $user->EmpName,
                    'ACTION_TYPE' => 'EDIT',
                    'PAGE_NAME' => 'OJT Topics Master',
                    'DESCRIPTION' => "Changed OJT Topic '{$topicNo}' title from '{$oldTopicDesc}' to '{$newTopic}'",
                    'IP_ADDRESS' => request()->ip(),
                    'ADDDATE' => date('Y-m-d'),
                    'ADDTIME' => date('H:i:s'),
                ]);
            });

            return response()->json(['success' => true, 'message' => 'Topic title changed successfully!']);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Dapatkan atau jana nombor topik seterusnya daripada jadual jujukan SY_0040 (Training Topics / KEYCD1=300).
     *
     * @param bool $increment Jika benar, kemas kini MSEQ dalam SY_0040 (SQLSRV & MySQL).
     * @return string Contoh: TR3582
     */
    public function getNextTopicNoFromSequence(bool $increment = false): string
    {
        $user = auth()->user();
        $lockBy = $user ? substr($user->EmpNo . '@' . $user->EmpName, 0, 20) : 'SYSTEM';

        // 1. Dapatkan MSEQ semasa daripada SY_0040 (SQLSRV sebagai punca kebenaran legasi, sandaran MySQL)
        $currentSeq = 0;
        try {
            $seqRow = DB::connection('sqlsrv')->table('SY_0040')
                ->where(function($q) {
                    $q->where('MSYO', 'Training Topics')
                      ->orWhere(function($sub) {
                          $sub->where('KEYCD1', '300')->where('KEYCD2', '1');
                      });
                })
                ->first();

            if ($seqRow && isset($seqRow->MSEQ)) {
                $currentSeq = (int) $seqRow->MSEQ;
            }
        } catch (\Exception $e) {
            Log::warning("SQLSRV SY_0040 query failed: " . $e->getMessage());
        }

        if ($currentSeq === 0) {
            try {
                $localRow = DB::table('sy_0040')
                    ->where(function($q) {
                        $q->where('MSYO', 'Training Topics')
                          ->orWhere(function($sub) {
                              $sub->where('KEYCD1', '300')->where('KEYCD2', '1');
                          });
                    })
                    ->first();
                if ($localRow && isset($localRow->MSEQ)) {
                    $currentSeq = (int) $localRow->MSEQ;
                }
            } catch (\Exception $e) {
                // Ignore
            }
        }

        // 2. Semakan keselamatan: bandingkan dengan nombor maksimum dalam IN_0150A agar tidak berlanggar dengan rekod sedia ada
        $maxInTable = 0;
        try {
            $allTopics = DB::table('IN_0150A')->pluck('TopicNo');
            foreach ($allTopics as $t) {
                $num = (int) preg_replace('/[^0-9]/', '', (string)$t);
                if ($num > $maxInTable) {
                    $maxInTable = $num;
                }
            }
        } catch (\Exception $e) {
            // Ignore
        }

        $baseSeq = max($currentSeq, $maxInTable);
        $nextSeq = $baseSeq + 1;
        $nextTopicNo = 'TR' . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);

        // Pastikan nombor adalah unik
        while (
            DB::table('IN_0150A')->where('TopicNo', $nextTopicNo)->exists() ||
            DB::table('IN_0150')->where('TopicNo', $nextTopicNo)->exists()
        ) {
            $nextSeq++;
            $nextTopicNo = 'TR' . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
        }

        // 3. Jika increment = true, kemas kini MSEQ dalam SY_0040 (SQLSRV & MySQL)
        if ($increment) {
            try {
                DB::connection('sqlsrv')->table('SY_0040')
                    ->where(function($q) {
                        $q->where('MSYO', 'Training Topics')
                          ->orWhere(function($sub) {
                              $sub->where('KEYCD1', '300')->where('KEYCD2', '1');
                          });
                    })
                    ->update([
                        'MSEQ' => $nextSeq,
                        'LOCKBY' => $lockBy,
                    ]);
            } catch (\Exception $e) {
                Log::warning("Failed to update SQLSRV SY_0040: " . $e->getMessage());
            }

            try {
                DB::table('sy_0040')
                    ->where(function($q) {
                        $q->where('MSYO', 'Training Topics')
                          ->orWhere(function($sub) {
                              $sub->where('KEYCD1', '300')->where('KEYCD2', '1');
                          });
                    })
                    ->update([
                        'MSEQ' => $nextSeq,
                        'LOCKBY' => $lockBy,
                    ]);
            } catch (\Exception $e) {
                Log::warning("Failed to update MySQL sy_0040: " . $e->getMessage());
            }
        }

        return $nextTopicNo;
    }

    public function generateNextTopicNo(Request $request)
    {
        $nextTopicNo = $this->getNextTopicNoFromSequence(false);

        return response()->json([
            'success' => true,
            'next_topic_no' => $nextTopicNo,
            'source' => 'SY_0040',
        ]);
    }

    public function migrateTopic(Request $request)
    {
        $currTopicNo = trim((string) $request->input('CurrTopicNo'));
        $manualNew = trim((string) $request->input('ManualNewTopicNo'));
        $selectNew = trim((string) $request->input('NewTopicNo'));
        $newTopicNo = !empty($manualNew) ? $manualNew : $selectNew;

        if (empty($currTopicNo) || empty($newTopicNo)) {
            return response()->json(['success' => false, 'message' => 'Both Source Topic and Target Topic are required.']);
        }

        if (strtoupper($currTopicNo) === strtoupper($newTopicNo)) {
            return response()->json(['success' => false, 'message' => 'Cannot migrate to the same Topic Number.']);
        }

        $user = auth()->user();
        $changeBy = $user->EmpNo . '@' . $user->EmpName;
        $nowDate = date('Y-m-d H:i:s');
        $dateStr = date('d-M-Y');
        $timeStr = date('H:i');

        try {
            DB::transaction(function() use ($currTopicNo, $newTopicNo, $changeBy, $nowDate, $dateStr, $timeStr, $user, $request) {
                // Sahkan punca dan sasaran wujud secara tempatan
                $src = LocalOjtTopicA::where('TopicNo', $currTopicNo)->first();
                $dest = LocalOjtTopicA::where('TopicNo', $newTopicNo)->first();

                if (!$src) {
                    throw new \Exception("Source Topic '{$currTopicNo}' does not exist.");
                }

                $newTitle = trim((string) $request->input('NewDesc'));

                if (!$dest) {
                    // Sasaran ialah nombor topik baharu yang dijana / ditetapkan: cipta secara automatik
                    $srcMaster = LocalOjtTopic::where('TopicNo', $currTopicNo)->first();
                    if (empty($newTitle)) {
                        $newTitle = $src->Topic ?? ($srcMaster->Topic ?? $newTopicNo);
                    }

                    LocalOjtTopic::create([
                        'TopicNo' => $newTopicNo,
                        'Topic' => $newTitle,
                        'Category' => $srcMaster->Category ?? 'OJT',
                        'Trainer' => $srcMaster->Trainer ?? 'SUPERVISOR',
                        'Provider' => $srcMaster->Provider ?? 'INTERNAL',
                        'Division' => $srcMaster->Division ?? null,
                        'Dept' => $srcMaster->Dept ?? null,
                        'Sect' => $srcMaster->Sect ?? null,
                        'Eva_NR' => $srcMaster->Eva_NR ?? 0,
                        'Eva_Practical' => $srcMaster->Eva_Practical ?? 0,
                        'Eva_Paper' => $srcMaster->Eva_Paper ?? 0,
                        'Eva_OJob' => $srcMaster->Eva_OJob ?? 0,
                        'AddUser' => $changeBy,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate,
                    ]);

                    LocalOjtTopicA::create([
                        'TopicNo' => $newTopicNo,
                        'Topic' => $newTitle,
                        'AddUser' => $changeBy,
                        'AddDate' => $nowDate,
                        'AddTime' => $nowDate,
                    ]);

                    try {
                        DB::connection('sqlsrv')->table('IN_0150')->insert([
                            'TopicNo' => $newTopicNo,
                            'Topic' => $newTitle,
                            'Category' => $srcMaster->Category ?? 'OJT',
                            'Trainer' => $srcMaster->Trainer ?? 'SUPERVISOR',
                            'Provider' => $srcMaster->Provider ?? 'INTERNAL',
                            'Division' => $srcMaster->Division ?? null,
                            'Dept' => $srcMaster->Dept ?? null,
                            'Sect' => $srcMaster->Sect ?? null,
                            'Eva_NR' => $srcMaster->Eva_NR ?? 0,
                            'Eva_Practical' => $srcMaster->Eva_Practical ?? 0,
                            'Eva_Paper' => $srcMaster->Eva_Paper ?? 0,
                            'Eva_OJob' => $srcMaster->Eva_OJob ?? 0,
                            'AddUser' => $changeBy,
                            'AddDate' => $dateStr,
                            'AddTime' => $timeStr,
                        ]);
                        DB::connection('sqlsrv')->table('IN_0150A')->insert([
                            'TopicNo' => $newTopicNo,
                            'Topic' => $newTitle,
                            'AddUser' => $changeBy,
                            'AddDate' => $dateStr,
                            'AddTime' => $timeStr,
                        ]);
                    } catch (\Exception $e) {
                        Log::warning("SQLSRV synchronization failed creating new target topic: " . $e->getMessage());
                    }

                    // Kemas kini jujukan SY_0040 jika nombor topik baru melebihi jujukan semasa
                    $numOnly = (int) preg_replace('/[^0-9]/', '', $newTopicNo);
                    if ($numOnly > 0) {
                        try {
                            DB::connection('sqlsrv')->table('SY_0040')
                                ->where(function($q) {
                                    $q->where('MSYO', 'Training Topics')
                                      ->orWhere(function($sub) {
                                          $sub->where('KEYCD1', '300')->where('KEYCD2', '1');
                                      });
                                })
                                ->where('MSEQ', '<', $numOnly)
                                ->update(['MSEQ' => $numOnly, 'LOCKBY' => substr($changeBy, 0, 20)]);

                            DB::table('sy_0040')
                                ->where(function($q) {
                                    $q->where('MSYO', 'Training Topics')
                                      ->orWhere(function($sub) {
                                          $sub->where('KEYCD1', '300')->where('KEYCD2', '1');
                                      });
                                })
                                ->where('MSEQ', '<', $numOnly)
                                ->update(['MSEQ' => $numOnly, 'LOCKBY' => substr($changeBy, 0, 20)]);
                        } catch (\Exception $e) {
                            Log::warning("SY_0040 sequence update warning during migration: " . $e->getMessage());
                        }
                    }
                } else {
                    if (empty($newTitle)) {
                        $newTitle = $dest->Topic;
                    }
                }

                // Migrasi IN_0150B (Kebolehgunaan)
                $apps = DB::table('IN_0150B')->where('TopicNo', $currTopicNo)->get();
                foreach ($apps as $app) {
                    $exists = DB::table('IN_0150B')
                        ->where('TopicNo', $newTopicNo)
                        ->where('DivCode', $app->DivCode)
                        ->where('DeptCode', $app->DeptCode)
                        ->where('SectCode', $app->SectCode)
                        ->where('SubSectCode', $app->SubSectCode)
                        ->exists();

                    if (!$exists) {
                        DB::table('IN_0150B')->insert([
                            'TopicNo' => $newTopicNo,
                            'DivCode' => $app->DivCode,
                            'DeptCode' => $app->DeptCode,
                            'SectCode' => $app->SectCode,
                            'SubSectCode' => $app->SubSectCode,
                            'AddUser' => $changeBy,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate,
                        ]);
                    }
                }
                DB::table('IN_0150B')->where('TopicNo', $currTopicNo)->delete();

                // Migrasi IN_0150C (Kekerapan)
                $freqs = DB::table('IN_0150C')->where('TopicNo', $currTopicNo)->get();
                foreach ($freqs as $freq) {
                    $exists = DB::table('IN_0150C')
                        ->where('TopicNo', $newTopicNo)
                        ->where('Frequency', $freq->Frequency)
                        ->exists();

                    if (!$exists) {
                        DB::table('IN_0150C')->insert([
                            'TopicNo' => $newTopicNo,
                            'Frequency' => $freq->Frequency,
                            'AddUser' => $changeBy,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate,
                        ]);
                    }
                }
                DB::table('IN_0150C')->where('TopicNo', $currTopicNo)->delete();

                // Migrasi IN_0150D (Kaedah Penilaian)
                $evas = DB::table('IN_0150D')->where('TopicNo', $currTopicNo)->get();
                foreach ($evas as $eva) {
                    $exists = DB::table('IN_0150D')
                        ->where('TopicNo', $newTopicNo)
                        ->where('Evaluation', $eva->Evaluation)
                        ->exists();

                    if (!$exists) {
                        DB::table('IN_0150D')->insert([
                            'TopicNo' => $newTopicNo,
                            'Evaluation' => $eva->Evaluation,
                            'AddUser' => $changeBy,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate,
                        ]);
                    }
                }
                DB::table('IN_0150D')->where('TopicNo', $currTopicNo)->delete();

                // Migrasi IN_0150E (Gred)
                $grades = DB::table('IN_0150E')->where('TopicNo', $currTopicNo)->get();
                foreach ($grades as $grade) {
                    if (trim($grade->Grade) === '-') {
                        $exists = DB::table('IN_0150E')
                            ->where('TopicNo', $newTopicNo)
                            ->where('Grade', $grade->Grade)
                            ->where('DivCode', $grade->DivCode)
                            ->where('DeptCode', $grade->DeptCode)
                            ->where('SectCode', $grade->SectCode)
                            ->where('SubSectCode', $grade->SubSectCode)
                            ->exists();
                    } else {
                        $exists = DB::table('IN_0150E')
                            ->where('TopicNo', $newTopicNo)
                            ->where('Grade', $grade->Grade)
                            ->exists();
                    }

                    if (!$exists) {
                        DB::table('IN_0150E')->insert([
                            'TopicNo' => $newTopicNo,
                            'Grade' => $grade->Grade,
                            'DivCode' => $grade->DivCode,
                            'DeptCode' => $grade->DeptCode,
                            'SectCode' => $grade->SectCode,
                            'SubSectCode' => $grade->SubSectCode,
                            'G1' => $grade->G1, 'G2' => $grade->G2, 'G3' => $grade->G3, 'G4' => $grade->G4,
                            'G5' => $grade->G5, 'G6' => $grade->G6, 'G7' => $grade->G7, 'G8' => $grade->G8,
                            'G9' => $grade->G9, 'G10' => $grade->G10, 'G11' => $grade->G11, 'G12' => $grade->G12,
                            'AddUser' => $changeBy,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate,
                        ]);
                    }
                }
                DB::table('IN_0150E')->where('TopicNo', $currTopicNo)->delete();

                // Migrasi IN_0150F (Rujukan SOP)
                $sops = DB::table('IN_0150F')->where('TopicNo', $currTopicNo)->get();
                foreach ($sops as $sop) {
                    $exists = DB::table('IN_0150F')
                        ->where('TopicNo', $newTopicNo)
                        ->where('SOPNo', $sop->SOPNo)
                        ->exists();

                    if (!$exists) {
                        DB::table('IN_0150F')->insert([
                            'TopicNo' => $newTopicNo,
                            'SOPNo' => $sop->SOPNo,
                            'AddUser' => $changeBy,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate,
                        ]);
                    }
                }
                DB::table('IN_0150F')->where('TopicNo', $currTopicNo)->delete();

                // Migrasi IN_0150G (Pelatih/Pengajar)
                $trainers = DB::table('IN_0150G')->where('TopicNo', $currTopicNo)->get();
                foreach ($trainers as $trainer) {
                    $exists = DB::table('IN_0150G')
                        ->where('TopicNo', $newTopicNo)
                        ->where('Trainer', $trainer->Trainer)
                        ->exists();

                    if (!$exists) {
                        DB::table('IN_0150G')->insert([
                            'TopicNo' => $newTopicNo,
                            'Trainer' => $trainer->Trainer,
                            'AddUser' => $changeBy,
                            'AddDate' => $nowDate,
                            'AddTime' => $nowDate,
                        ]);
                    }
                }
                DB::table('IN_0150G')->where('TopicNo', $currTopicNo)->delete();

                // Migrasi Sejarah Latihan Pekerja (HR_0020)
                DB::table('HR_0020')
                    ->where('TopicNo', $currTopicNo)
                    ->update([
                        'TopicNo' => $newTopicNo,
                        'Title' => $newTitle,
                        'EditUser' => $changeBy,
                        'EditDate' => $nowDate,
                        'EditTime' => $nowDate,
                    ]);

                // Migrasi Sesi Latihan (HR_0026)
                DB::table('HR_0026')
                    ->where('OJTNo', $currTopicNo)
                    ->update([
                        'OJTNo' => $newTopicNo,
                        'TName' => $newTitle,
                        'EditUser' => $changeBy,
                        'EditDate' => $nowDate,
                        'EditTime' => $nowDate,
                    ]);

                // Padam rekod induk topik punca
                LocalOjtTopic::where('TopicNo', $currTopicNo)->delete();
                LocalOjtTopicA::where('TopicNo', $currTopicNo)->delete();

                // Penulisan selari ke pangkalan data legasi SQL Server untuk penyelarasan
                try {
                    // Migrasi IN_0150B jarak jauh
                    DB::connection('sqlsrv')->statement("
                        INSERT INTO IN_0150B (TopicNo, DivCode, DeptCode, SectCode, SubSectCode, AddUser, AddDate, AddTime)
                        SELECT ?, DivCode, DeptCode, SectCode, SubSectCode, ?, ?, ?
                        FROM IN_0150B WHERE TopicNo = ?
                    ", [$newTopicNo, $changeBy, $dateStr, $timeStr, $currTopicNo]);
                    DB::connection('sqlsrv')->table('IN_0150B')->where('TopicNo', $currTopicNo)->delete();

                    // Migrasi IN_0150C jarak jauh
                    DB::connection('sqlsrv')->statement("
                        INSERT INTO IN_0150C (TopicNo, Frequency, AddUser, AddDate, AddTime)
                        SELECT ?, Frequency, ?, ?, ?
                        FROM IN_0150C WHERE TopicNo = ?
                    ", [$newTopicNo, $changeBy, $dateStr, $timeStr, $currTopicNo]);
                    DB::connection('sqlsrv')->table('IN_0150C')->where('TopicNo', $currTopicNo)->delete();

                    // Migrasi IN_0150D jarak jauh
                    DB::connection('sqlsrv')->statement("
                        INSERT INTO IN_0150D (TopicNo, Evaluation, AddUser, AddDate, AddTime)
                        SELECT ?, Evaluation, ?, ?, ?
                        FROM IN_0150D WHERE TopicNo = ?
                    ", [$newTopicNo, $changeBy, $dateStr, $timeStr, $currTopicNo]);
                    DB::connection('sqlsrv')->table('IN_0150D')->where('TopicNo', $currTopicNo)->delete();

                    // Migrasi IN_0150E jarak jauh
                    DB::connection('sqlsrv')->statement("
                        INSERT INTO IN_0150E (TopicNo, Grade, DivCode, DeptCode, SectCode, SubSectCode, G1, G2, G3, G4, G5, G6, G7, G8, G9, G10, G11, G12, AddUser, AddDate, AddTime)
                        SELECT ?, Grade, DivCode, DeptCode, SectCode, SubSectCode, G1, G2, G3, G4, G5, G6, G7, G8, G9, G10, G11, G12, ?, ?, ?
                        FROM IN_0150E WHERE TopicNo = ?
                    ", [$newTopicNo, $changeBy, $dateStr, $timeStr, $currTopicNo]);
                    DB::connection('sqlsrv')->table('IN_0150E')->where('TopicNo', $currTopicNo)->delete();

                    // Migrasi IN_0150F jarak jauh
                    DB::connection('sqlsrv')->statement("
                        INSERT INTO IN_0150F (TopicNo, SOPNo, AddUser, AddDate, AddTime)
                        SELECT ?, SOPNo, ?, ?, ?
                        FROM IN_0150F WHERE TopicNo = ?
                    ", [$newTopicNo, $changeBy, $dateStr, $timeStr, $currTopicNo]);
                    DB::connection('sqlsrv')->table('IN_0150F')->where('TopicNo', $currTopicNo)->delete();

                    // Migrasi IN_0150G jarak jauh
                    DB::connection('sqlsrv')->statement("
                        INSERT INTO IN_0150G (TopicNo, Trainer, AddUser, AddDate, AddTime)
                        SELECT ?, Trainer, ?, ?, ?
                        FROM IN_0150G WHERE TopicNo = ?
                    ", [$newTopicNo, $changeBy, $dateStr, $timeStr, $currTopicNo]);
                    DB::connection('sqlsrv')->table('IN_0150G')->where('TopicNo', $currTopicNo)->delete();

                    // Migrasi HR_0020 jarak jauh
                    DB::connection('sqlsrv')->table('HR_0020')
                        ->where('TopicNo', $currTopicNo)
                        ->update([
                            'TopicNo' => $newTopicNo,
                            'Title' => $newTitle,
                            'EditUser' => $changeBy,
                            'EditDate' => $dateStr,
                            'EditTime' => $timeStr,
                        ]);

                    // Migrasi HR_0026 jarak jauh
                    DB::connection('sqlsrv')->table('HR_0026')
                        ->where('OJTNo', $currTopicNo)
                        ->update([
                            'OJTNo' => $newTopicNo,
                            'TName' => $newTitle,
                            'EditUser' => $changeBy,
                            'EditDate' => $dateStr,
                            'EditTime' => $timeStr,
                        ]);

                    // Padamkan induk jarak jauh
                    DB::connection('sqlsrv')->table('IN_0150')->where('TopicNo', $currTopicNo)->delete();
                    DB::connection('sqlsrv')->table('IN_0150A')->where('TopicNo', $currTopicNo)->delete();

                } catch (\Exception $e) {
                    Log::warning("SQLSRV synchronization failed during Topic Migration: " . $e->getMessage());
                }

                // Tulis ke Jejak Audit
                AuditTrail::create([
                    'USER_ID' => $user->EmpNo,
                    'USER_NAME' => $user->EmpName,
                    'ACTION_TYPE' => 'EDIT',
                    'PAGE_NAME' => 'OJT Topics Master',
                    'DESCRIPTION' => "Migrated OJT Topic No '{$currTopicNo}' to '{$newTopicNo}'",
                    'IP_ADDRESS' => request()->ip(),
                    'ADDDATE' => date('Y-m-d'),
                    'ADDTIME' => date('H:i:s'),
                ]);
            });

            return response()->json(['success' => true, 'message' => 'Topic migrated successfully!']);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function getOjtMasterCodes()
    {
        try {
            $rows = DB::table('IN_0150H as h')
                ->leftJoin('IN_0150A as a', 'h.TopicNo', '=', 'a.TopicNo')
                ->select('h.OJTCodeNo', 'h.TopicNo', 'a.Topic', 'h.DeptCode', 'h.SectCode')
                ->whereNotNull('h.OJTCodeNo')
                ->where('h.OJTCodeNo', '!=', '')
                ->where('h.OJTCodeNo', '!=', '-')
                ->orderBy('h.OJTCodeNo')
                ->distinct()
                ->limit(200)
                ->get();

            return response()->json(['data' => $rows]);
        } catch (\Exception $e) {
            return response()->json(['data' => []]);
        }
    }
}
