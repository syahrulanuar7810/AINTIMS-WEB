<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Evaluation;
use App\Models\AuditTrail;
use App\Mail\EvaluationNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class EvaluationController extends Controller
{
    public function index(Request $request)
    {
        $currentYear = date('Y');

        // 1. Statistik Latihan daripada HR_0026 Tempatan (MySQL) - Ditapis untuk Keperluan TEE Sahaja
        $toNotifyTopics = DB::table('te_0001')
            ->where('status', 'To Notify')
            ->pluck('topic')
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $trainingsToNotifyCount = 0;
        if (!empty($toNotifyTopics)) {
            $trainingsToNotifyCount = DB::table('HR_0026')
                ->whereYear('TSDate', $currentYear)
                ->where('TEE_Status', 'Yes')
                ->whereIn('TName', $toNotifyTopics)
                ->count();
        }

        $trainingsDoneCount = DB::table('HR_0026')
            ->whereYear('TSDate', $currentYear)
            ->where('TEE_Status', 'Yes')
            ->whereIn('Status', ['CLOSED', 'No', 'CONCLUDED'])
            ->count();

        $trainingsUpcomingCount = DB::table('HR_0026')
            ->whereYear('TSDate', $currentYear)
            ->where('TEE_Status', 'Yes')
            ->whereIn('Status', ['OPEN', 'Yes', 'ACTIVE', 'CONFIRMED', 'IN_PROGRESS', 'IN-PROGRESS', 'In-Progress'])
            ->count();

        $totalTrainingsYear = DB::table('HR_0026')
            ->whereYear('TSDate', $currentYear)
            ->where('TEE_Status', 'Yes')
            ->count();

        // 2. Statistik Penilaian Pantas daripada TE_0001 (MySQL) melalui agregat SQL terus
        $totalEvaluations = DB::table('te_0001')->count();
        
        $readyToFinalizeCount = DB::table('te_0001')
            ->whereRaw("UPPER(TRIM(status)) = 'EVALUATED'")
            ->count();

        $verifiedCount = DB::table('te_0001')
            ->whereRaw("UPPER(TRIM(status)) = 'VERIFIED BY TND'")
            ->count();

        $completedTotalCount = $readyToFinalizeCount + $verifiedCount;
        $pendingEvaluations = max(0, $totalEvaluations - $completedTotalCount);
        
        $avgEffectiveness = DB::table('te_0001')
            ->whereIn(DB::raw("UPPER(TRIM(status))"), ['EVALUATED', 'VERIFIED BY TND'])
            ->avg('totaleffective') ?? 0;
        
        $overdueCount = DB::table('te_0001')
            ->whereRaw("UPPER(TRIM(status)) = 'OVERDUE'")
            ->count();

        // Kumpulkan pecahan status secara logik
        $statusBreakdown = DB::table('te_0001')
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->map(function($s) {
                $statusUpper = strtoupper(trim((string)$s->status));
                $s->normalized = match($statusUpper) {
                    'EVALUATED' => 'Evaluated',
                    'VERIFIED BY TND' => 'Evaluated', // Petakan ke tab Telah Dinilai (Evaluated)
                    'TO EVALUATE' => 'To Evaluate',
                    'OVERDUE' => 'Overdue',
                    'TO NOTIFY' => 'To Notify',
                    default => 'To Evaluate'
                };
                return $s;
            });

        // 3. Bilangan rekod latihan berstatus 'ATTEND' yang dimasukkan oleh jabatan bagi tahun semasa sahaja (perlu tindakan/semakan TND)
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
            'total_evaluations' => $totalEvaluations,
            'avg_effectiveness' => $avgEffectiveness,
            'overdue_count' => $overdueCount,
            'status_breakdown' => $statusBreakdown,
            'attend_records_count' => $attendRecordsCount
        ];

        $this->logAudit('VIEW', 'Admin Lite Dashboard', 'User viewed system summary overview');

        return view('admin.lite_dashboard', compact('stats'));
    }

    public function listAll(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->getNumericALevel() < 4) {
            return redirect()->route('user.dashboard')->with('error', 'Unauthorized access to master evaluation list.');
        }

        Evaluation::whereNotIn('status', ['Evaluated', 'EVALUATED'])
            ->where('duedate', '<', Carbon::now()->format('Y-m-d'))
            ->update(['status' => 'Overdue']);

        $evaluations = Evaluation::all();
        
        $this->logAudit('VIEW', 'Evaluation List Page (Admin)', 'User accessed full evaluation list page');

        return view('evaluations.index', compact('evaluations'));
    }

    public function evaluatorIndex(Request $request)
    {
        $user = Auth::user();
        $empNo = trim((string)$user->EmpNo);
        
        // GAMP 5: Penyelenggaraan status mantap untuk tugasan penyelia
        Evaluation::where('eemp', $empNo)
            ->whereNotIn('status', ['Evaluated', 'EVALUATED', 'Verified by TnD'])
            ->where('duedate', '<', Carbon::now()->format('Y-m-d'))
            ->update(['status' => 'Overdue']);

        // Dapatkan SEMUA penilaian yang ditugaskan kepada penyelia ini
        // Menggunakan gaya pertanyaan yang sama seperti papan pemuka untuk ketekalan
        $evaluations = Evaluation::where('eemp', $empNo)->get();
        
        // Nilai sandaran sekiranya terdapat isu ruang kosong aksara dalam data warisan
        if ($evaluations->isEmpty()) {
            $evaluations = Evaluation::whereRaw("TRIM(eemp) = ?", [$empNo])->get();
        }

        $evalStats = [
            'total_done' => $evaluations->filter(fn($e) => in_array(strtoupper(trim((string)$e->status)), ['EVALUATED', 'VERIFIED BY TND']))->count(),
            'highest_mark' => $evaluations->filter(fn($e) => in_array(strtoupper(trim((string)$e->status)), ['EVALUATED', 'VERIFIED BY TND']))->max('totaleffective') ?? 0,
            'pending' => $evaluations->filter(fn($e) => strtoupper(trim((string)$e->status)) === 'TO EVALUATE')->count(),
            'overdue' => $evaluations->filter(fn($e) => strtoupper(trim((string)$e->status)) === 'OVERDUE')->count(),
        ];

        $this->logAudit('VIEW', 'Evaluation List Page (Evaluator)', 'User accessed evaluation list page (Evaluator)');

        return view('evaluations.evaluator_index', compact('evaluations', 'evalStats'));
    }

    public function createMaster()
    {
        $this->logAudit('VIEW', 'Master Evaluation Form', 'User accessed full entry evaluation form');
        return view('training.master_form');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'dtissued' => 'required|date',
            'empno' => 'required|string',
            'fullname' => 'required|string',
            'div' => 'required|string',
            'dept' => 'required|string',
            'sec' => 'required|string',
            'subsec' => 'required|string',
            'unit' => 'required|string',
            'radiocom2' => 'required|string',
            'topic' => 'nullable|string',
            'topic2' => 'nullable|string',
            'entryin' => 'required|date',
            'entryout' => 'required|date',
            'tduration' => 'required|string',
            'trainer_type' => 'nullable|string',
            'trainer_id' => 'nullable|string',
            'trainer_name' => 'nullable|string',
            'tresult' => 'required|string',
            'radiocom' => 'required|string',
            'status' => 'required|string',
            'duedate' => 'required|date',
            'eemp' => 'required|string',
            'ename' => 'required|string',
            'eemail' => 'required|email',
            'remarkhr' => 'nullable|string',
        ]);

        $topic = $data['topic'] ?: $data['topic2'];
        
        $lastId = Evaluation::max('teid') ?? 0;
        $refnum = 'TEE' . date('y') . ($lastId + 1);

        $evaluation = Evaluation::create(array_merge($data, [
            'refnum' => $refnum,
            'topic' => $topic,
            'tcategory' => $data['radiocom2']
        ]));

        if ($evaluation->status === 'To Evaluate') {
            $this->sendEvaluatorEmail($evaluation);
        }

        $this->logAudit('INSERT', 'Create Evaluation', "Created evaluation record: $refnum for employee: {$data['empno']}");

        return redirect()->route('dashboard')->with('success', "Evaluation $refnum created successfully.");
    }

    public function edit(string $id)
    {
        $evaluation = Evaluation::findOrFail($id);
        
        // GAMP 5: Pra-isi dengan maklumat penyelia terkini daripada Sumber Sahih (SY_0100)
        $employee = \App\Models\LegacyEmployee::with('supervisor')->where('empno', $evaluation->empno)->first();
        if ($employee && $employee->supervisor) {
            $evaluation->eemp = trim($employee->supercode);
            $evaluation->ename = trim($employee->supervisor->empname);
            $evaluation->eemail = trim($employee->supervisor->email);
        }

        $training = \App\Models\LocalTraining::where(DB::raw('trim(TName)'), trim($evaluation->topic))
            ->where('TSDate', \Carbon\Carbon::parse($evaluation->entryin)->format('Y-m-d'))
            ->first();

        $this->logAudit('VIEW', 'Evaluation Edit (Admin)', "User accessed full edit form for record: {$evaluation->refnum}");

        return view('evaluations.edit', compact('evaluation', 'training'));
    }

    public function evaluate(string $id)
    {
        \Log::info("URGENT: TnD REVIEW HIT - ID: $id | User: " . auth()->user()->EmpNo . " | Time: " . now()->toDateTimeString());
        
        try {
            $evaluation = Evaluation::findOrFail($id);
        } catch (\Exception $e) {
            \Log::error("TnD REVIEW ERROR: Could not find evaluation $id. " . $e->getMessage());
            return redirect()->route('training.verification.evaluations')->with('error', 'Evaluation record not found or Database connection lost.');
        }
        
        \Log::info("TnD REVIEW DEBUG: Record Status: '{$evaluation->status}'");
        
        $training = \App\Models\LocalTraining::where(DB::raw('trim(TName)'), trim($evaluation->topic))
            ->where('TSDate', \Carbon\Carbon::parse($evaluation->entryin)->format('Y-m-d'))
            ->first();

        $this->logAudit('VIEW', 'Evaluation Form', "User accessed evaluation form for record: {$evaluation->refnum}");

        $user = auth()->user();
        $userLevelNum = (int)substr($user->level, 0, 2);
        
        // Pemeriksaan Mantap Tahap 04 (Penyelaras/TnD)
        $isLevel04 = ($userLevelNum === 4 || stripos($user->level, 'Admin') !== false || stripos($user->level, 'Coord') !== false);
        $isTnDReview = request()->query('mode') === 'tnd_review';

        \Log::info("TnD REVIEW DEBUG: User: {$user->EmpNo}, Level: '{$user->level}', isLevel04: " . ($isLevel04 ? 'Yes' : 'No') . ", isTnDReview: " . ($isTnDReview ? 'Yes' : 'No'));

        // GAMP 5: Penguatkuasaan Kawalan Akses
        if (!$isLevel04 && in_array($user->level, ['01', '02', '05'])) {
            \Log::warning("TnD REVIEW DEBUG: Access denied for Level 04 check. Redirecting to show.");
            return redirect()->route('evaluations.show', $id);
        }

        $isEvaluator = trim((string)$evaluation->eemp) === trim((string)$user->EmpNo);
        $isLevel03 = ($userLevelNum === 3);

        // Peraturan: Tahap 03 (Penyelia) mestilah penilai yang ditugaskan untuk mengakses borang penilaian
        if ($isLevel03 && !$isEvaluator) {
            \Log::warning("Access denied: User {$user->EmpNo} (Level 03) attempted to access evaluation {$id} but is not the assigned evaluator.");
            return redirect()->route('user.dashboard')->with('error', 'You are not authorized to evaluate this record.');
        }

        // Halang akses tanpa kebenaran jika rekod sudah Dinilai (Evaluated)
        if (strcasecmp(trim($evaluation->status), 'Evaluated') === 0) {
            // Benarkan jika ia adalah semakan TnD (untuk Tahap 04) ATAU jika ia adalah Penilai Tahap 03 yang mengedit semula
            if (!($isTnDReview && $isLevel04) && !($isLevel03 && $isEvaluator)) {
                \Log::warning("TnD REVIEW DEBUG: Access denied for Evaluated record. Redirecting to dashboard.");
                return redirect()->route('user.dashboard')->with('error', 'This evaluation is completed and locked.');
            }
        }

        [$isOjt, $checklistItems, $observation] = $this->resolveOjtDetails($evaluation, $training);

        if (request()->ajax() || request()->query('ajax') == 1) {
            return response(view('evaluations.partials.evaluate_inner', compact('evaluation', 'training', 'isTnDReview', 'isOjt', 'checklistItems', 'observation'))->render());
        }

        return view('evaluations.evaluate', compact('evaluation', 'training', 'isTnDReview', 'isOjt', 'checklistItems', 'observation'));
    }

    public function show(string $id)
    {
        $evaluation = Evaluation::findOrFail($id);
        
        $training = \App\Models\LocalTraining::where(DB::raw('trim(TName)'), trim($evaluation->topic))
            ->where('TSDate', \Carbon\Carbon::parse($evaluation->entryin)->format('Y-m-d'))
            ->first();

        [$isOjt, $checklistItems, $observation] = $this->resolveOjtDetails($evaluation, $training);

        $this->logAudit('VIEW', 'Evaluation View', "User viewed record: {$evaluation->refnum}");

        return view('evaluations.show', compact('evaluation', 'training', 'isOjt', 'checklistItems', 'observation'));
    }

    public function showApi(string $id)
    {
        $evaluation = Evaluation::findOrFail($id);
        return response()->json($evaluation);
    }

    public function print(string $id)
    {
        $evaluation = Evaluation::findOrFail($id);
        
        $training = \App\Models\LocalTraining::where(DB::raw('trim(TName)'), trim($evaluation->topic))
            ->where('TSDate', \Carbon\Carbon::parse($evaluation->entryin)->format('Y-m-d'))
            ->first();

        // Utamakan medan tempatan, gunakan repositori sebagai sandaran jika kosong
        $trainerName = $evaluation->trainer_name;
        if (empty($trainerName)) {
            $trainerName = $training ? $training->Trainer : 'N/A';
        }

        [$isOjt, $checklistItems, $observation] = $this->resolveOjtDetails($evaluation, $training);

        $this->logAudit('PRINT', 'Evaluation Print', "User printed record: {$evaluation->refnum}");
        return view('evaluations.print', compact('evaluation', 'trainerName', 'training', 'isOjt', 'checklistItems', 'observation'));
    }

    /**
     * Resolusi mantap bagi Kriteria Senarai Semak Pemerhatian OJT untuk Paparan & Cetakan Penilaian
     */
    private function resolveOjtDetails(Evaluation $evaluation, ?\App\Models\LocalTraining $training): array
    {
        $refnumUpper = strtoupper(trim((string)$evaluation->refnum));
        
        // Pemerhatian OJT Tulen HANYA berlaku jika rekod tersebut jelas merupakan borang OJT (refnum bermula dengan OJT)
        // atau diminta secara jelas melalui parameter pertanyaan ?view=ojt_observe.
        // Penilaian standard te_0001 TEE (refnum TEE*, TRS*, dll.) SENTIASA menggunakan borang peluncur 6 kriteria.
        $hasSliders = (!empty($evaluation->range) || !empty($evaluation->range2) || !empty($evaluation->range3));
        $isPureOjt = (str_starts_with($refnumUpper, 'OJT') && !$hasSliders) || request()->query('view') === 'ojt_observe';
        $isOjt = $isPureOjt;
        
        $checklistItems = collect();
        $observation = null;

        if ($isOjt || request()->has('include_checklist')) {
            if (!$training) {
                $training = \App\Models\LocalTraining::where(DB::raw('trim(TName)'), trim($evaluation->topic))
                    ->where('TSDate', \Carbon\Carbon::parse($evaluation->entryin)->format('Y-m-d'))
                    ->first();
            }
            if (!$training) {
                $training = \App\Models\LocalTraining::where(DB::raw('trim(TName)'), trim($evaluation->topic))->first();
            }
            if (!$training && !empty($evaluation->refnum)) {
                $training = \App\Models\LocalTraining::where('TRS', trim($evaluation->refnum))->first();
            }

            $trs = $training ? trim($training->TRS) : null;
            $empNo = trim($evaluation->empno);

            // 1. Dapatkan rekod UserTraining dan JobObservation
            $ut = null;
            if ($trs) {
                $ut = \App\Models\Tms\UserTraining::where('emp_no', $empNo)
                    ->where('legacy_trs', $trs)
                    ->first();
            }
            if (!$ut) {
                $ut = \App\Models\Tms\UserTraining::where('emp_no', $empNo)->orderBy('id', 'desc')->first();
            }

            if ($ut) {
                $observation = \App\Models\Tms\JobObservation::where('user_training_id', $ut->id)
                    ->orderBy('observation_number', 'desc')
                    ->first();
            }

            if (!$observation) {
                $observation = \App\Models\Tms\JobObservation::whereHas('userTraining', function($q) use ($empNo) {
                    $q->where('emp_no', $empNo);
                })->orderBy('id', 'desc')->first();
            }

            if ($observation) {
                $checklistItems = \App\Models\Tms\JobObservationChecklist::where('observation_id', $observation->id)
                    ->orderBy('sort_order')
                    ->get();
            }

            // 2. Sandaran: Jika belum ada respons pemerhatian yang diisi, muatkan item templat kriteria
            if ($checklistItems->isEmpty()) {
                $templateTarget = $trs ?: trim($evaluation->topic);
                $obsController = new \App\Http\Controllers\ObservationPortalController();
                $templateData = $obsController->getChecklistTemplatePublic($templateTarget);

                $checklistItems = collect($templateData)->map(function($item, $idx) {
                    return (object)[
                        'sort_order' => $idx + 1,
                        'task_description' => $item['task_description'],
                        'criteria' => $item['criteria'] ?? '-',
                        'result' => 'COMPLIANT',
                        'remarks' => 'Verified'
                    ];
                });
            }
        }

        return [$isOjt, $checklistItems, $observation];
    }

    public function printOnDemand()
    {
        $this->logAudit('VIEW', 'Print TEE on Demand', 'User accessed TEE on demand printing page');
        return view('evaluations.print_on_demand');
    }

    public function update(Request $request, string $id)
    {
        $evaluation = Evaluation::findOrFail($id);
        $user = auth()->user();
        $isEvaluator = trim((string)$evaluation->eemp) === trim((string)$user->EmpNo);
        $isLevel03 = substr($user->level, 0, 2) === '03';

        // Halang penyuntingan jika sudah Dinilai (Evaluated) dan BUKAN kes khas
        if ($evaluation->status === 'Evaluated' && !$request->has('tnd_remarks_update') && !$request->has('full_edit')) {
            // Benarkan jika ia adalah Penilai Tahap 03 yang menyunting semula
            if (!($isLevel03 && $isEvaluator)) {
                return redirect()->route('evaluations')->with('error', 'This evaluation is locked and cannot be modified.');
            }
        }

        // Kendalikan kemas kini Catatan TnD secara berasingan
        if ($request->has('tnd_remarks_update')) {
            $request->validate(['remarkhr' => 'nullable|string|max:1000']);
            
            $remark = trim($request->remarkhr);
            if (empty($remark)) {
                $remark = 'Verified by Training & Development Department';
            }

            $evaluation->update([
                'remarkhr' => $remark,
                'status' => 'Verified by TnD'
            ]);

            // Selaraskan dengan HR_0020 Warisan semasa pengesahan T&D
            $this->syncToLegacy($evaluation);

            $this->logAudit('UPDATE', 'TnD Final Review', "TnD finalized evaluation {$evaluation->refnum}.");
            
            $method = strtoupper(trim((string)$evaluation->radiocom));
            $isOjt = strpos($method, 'JOB') !== false || strpos($method, 'OBSERVATION') !== false || str_starts_with(strtoupper((string)$evaluation->refnum), 'OJT');
            $evalType = $isOjt ? 'On-The-Job (OJT) Observation Assessment' : '6-Month TEE Evaluation';
            
            if ($request->ajax() || $request->query('ajax') == 1) {
                return response()->json([
                    'success' => true,
                    'message' => 'Evaluation verified and closed successfully!',
                    'teid' => $evaluation->teid,
                    'refnum' => $evaluation->refnum,
                    'eval_type' => $evalType,
                    'is_ojt' => $isOjt
                ]);
            }
            
            return redirect()->route('evaluations.evaluate', ['id' => $evaluation->teid, 'mode' => 'tnd_review'])
                ->with('success', 'Evaluation verified and closed successfully.')
                ->with('finalized', true);
        }

        // Kendalikan Suntingan Penuh Pentadbir
        if ($request->has('full_edit')) {
            // Sahkan kewujudan medan terkunci (semakan integriti), tetapi jangan simpan perubahan padanya
            $request->validate([
                'empno' => 'nullable|string',
                'fullname' => 'nullable|string',
                'refnum' => 'nullable|string',
                'div' => 'nullable|string',
                'dept' => 'nullable|string',
                'sec' => 'nullable|string',
                'topic' => 'nullable|string',
                'tcategory' => 'nullable|string',
                'entryin' => 'nullable|date',
                'entryout' => 'nullable|date',
                'tduration' => 'nullable|string',
                'trainer_type' => 'nullable|string',
                'trainer_id' => 'nullable|string',
                'trainer_name' => 'nullable|string',
                'tresult' => 'nullable|string',
            ]);

            // Hanya sahkan dan simpan medan yang boleh disunting
            $data = $request->validate([
                'trainer_type' => 'nullable|string',
                'trainer_id' => 'nullable|string',
                'trainer_name' => 'nullable|string',
                'radiocom' => 'required|string',
                'duedate' => 'required|date',
                'eemp' => 'required|string',
                'ename' => 'required|string',
                'eemail' => 'required|email',
                'range' => 'required|integer|min:1|max:10',
                'range2' => 'required|integer|min:1|max:10',
                'range3' => 'required|integer|min:1|max:10',
                'range4' => 'required|integer|min:1|max:10',
                'range5' => 'required|integer|min:1|max:10',
                'range6' => 'required|integer|min:1|max:10',
                'evaluator' => 'nullable|string',
                'totaleffective' => 'required|numeric',
                'remarkhr' => 'nullable|string',
                'status' => 'nullable|string'
            ]);

            // GAMP 5: Tandakan secara automatik sebagai Telah Dinilai (Evaluated) jika berasal daripada status belum selesai
            if ($evaluation->status === 'To Evaluate' || $evaluation->status === 'Overdue' || $request->status === 'Evaluated') {
                $data['status'] = 'Evaluated';
            }

            $evaluation->update($data);

            // Tetapkan tarikh penilaian jika ia ditandakan sebagai Telah Dinilai sekarang
            if ($evaluation->status === 'Evaluated' && empty($evaluation->dtevaluate)) {
                $evaluation->update(['dtevaluate' => Carbon::now()->format('Y-m-d')]);
            }

            // Selaraskan dengan HR_0020 Warisan jika Telah Dinilai
            if ($evaluation->status === 'Evaluated') {
                $this->syncToLegacy($evaluation);
            }

            $this->logAudit('UPDATE', 'Full Evaluation Edit', "Admin updated full record: {$evaluation->refnum}.");
            
            if ($request->redirect_to === 'supervisor_dashboard') {
                $testLevel = $request->input('test_level') ?? '03';
                $params = ['test_level' => $testLevel];
                if ($request->filled('supervisor_empno')) {
                    $params['supervisor_empno'] = $request->input('supervisor_empno');
                }
                if ($request->filled('active_tab')) {
                    $params['tab'] = $request->input('active_tab');
                } elseif ($request->filled('tab')) {
                    $params['tab'] = $request->input('tab');
                }
                return redirect()->route('supervisor.dashboard', $params)->with('success', "Evaluation record for {$evaluation->refnum} updated successfully.");
            }

            if ($request->redirect_to === 'dashboard') {
                return redirect()->route('user.dashboard')->with('success', "Evaluation record for {$evaluation->refnum} updated successfully.");
            }

            if ($request->redirect_to === 'verification_list') {
                return redirect()->route('training.verification.evaluations')->with('success', "Evaluation record for {$evaluation->refnum} updated successfully.");
            }
            
            return redirect()->route('evaluations.list', ['status' => 'To Evaluate'])->with('evaluation_success', "Evaluation record for {$evaluation->refnum} updated successfully.");
        }

        $data = $request->validate([
            'range' => 'required|integer|min:1|max:10',
            'range2' => 'required|integer|min:1|max:10',
            'range3' => 'required|integer|min:1|max:10',
            'range4' => 'required|integer|min:1|max:10',
            'range5' => 'required|integer|min:1|max:10',
            'range6' => 'required|integer|min:1|max:10',
            'evaluator' => 'nullable|string',
            'totaleffective' => 'required|numeric',
            'status' => 'nullable|string'
        ]);

        $evaluation->update([
            'range' => $data['range'],
            'range2' => $data['range2'],
            'range3' => $data['range3'],
            'range4' => $data['range4'],
            'range5' => $data['range5'],
            'range6' => $data['range6'],
            'evaluator' => $data['evaluator'],
            'totaleffective' => $data['totaleffective'],
            'status' => $data['status'] ?? 'Evaluated',
            'dtevaluate' => $evaluation->dtevaluate ?? Carbon::now()->format('Y-m-d'),
        ]);

        if ($evaluation->status === 'Evaluated') {
            $this->syncToLegacy($evaluation);
        }

        $this->logAudit('UPDATE', 'Evaluation Page', "User evaluated record: {$evaluation->refnum}.");

        if ($request->redirect_to === 'supervisor_dashboard') {
            $testLevel = $request->input('test_level') ?? '03';
            $params = ['test_level' => $testLevel];
            if ($request->filled('supervisor_empno')) {
                $params['supervisor_empno'] = $request->input('supervisor_empno');
            }
            if ($request->filled('active_tab')) {
                $params['tab'] = $request->input('active_tab');
            } elseif ($request->filled('tab')) {
                $params['tab'] = $request->input('tab');
            }
            return redirect()->route('supervisor.dashboard', $params)->with('success', 'Evaluation submitted successfully.');
        }

        if ($request->redirect_to === 'dashboard') {
            return redirect()->route('user.dashboard')->with('success', 'Evaluation submitted successfully.');
        }

        return redirect()->route('evaluations.list', ['status' => 'To Evaluate'])->with('evaluation_success', 'Evaluation submitted successfully.');
    }

    private function syncToLegacy(Evaluation $evaluation)
    {
        try {
            $empNo = trim((string) $evaluation->empno);
            $title = trim((string) ($evaluation->topic ?? ''));
            $completionDate = $evaluation->entryin
                ? \Carbon\Carbon::parse($evaluation->entryin)->format('Y-m-d')
                : now()->format('Y-m-d');
            $teeStatus = trim((string) $evaluation->status); // 'Evaluated' | 'Verified by TnD'

            // Cari sesi sumber HR_0026 (cermin tempatan dahulu, kemudian warisan)
            $session = null;
            $session = DB::table('HR_0026')
                ->where(DB::raw('trim(TName)'), trim($title))
                ->orderByDesc('TSDate')
                ->first();
            if (!$session) {
                try {
                    $session = DB::connection('sqlsrv')->table('HR_0026')
                        ->where(DB::raw('trim(TName)'), trim($title))
                        ->orderByDesc('TSDate')
                        ->first();
                } catch (\Exception $exUp) {
                    \Illuminate\Support\Facades\Log::warning("Legacy HR_0026 lookup failed in syncToLegacy: " . $exUp->getMessage());
                }
            }
            if ($session && empty(trim((string) ($session->TRS ?? '')))) {
                $session->TRS = null;
            }

            // Kawalan sekali: jangan gandakan baris latihan biasa yang telah
            // dimasukkan pada HG08 untuk penyelesaian yang sama ini (tajuk + tarikh + pekerja).
            $normalExisting = DB::table('HR_0020')
                ->where('EmpNo', $empNo)
                ->where('Title', mb_strtoupper(trim($title)))
                ->whereDate('TDate', $completionDate)
                ->first();
            if ($normalExisting) {
                // Baris sedia ada (dimasukkan pada HG08) - naikkan statusnya.
                \App\Models\TrainingRecord::where('EmpNo', $empNo)
                    ->where('Title', mb_strtoupper(trim($title)))
                    ->whereDate('TDate', $completionDate)
                    ->update(['Status' => 'Evaluated', 'TEE_Status' => $teeStatus]);
                DB::table('HR_0020')
                    ->where('EmpNo', $empNo)
                    ->where('Title', mb_strtoupper(trim($title)))
                    ->whereDate('TDate', $completionDate)
                    ->update(['Status' => 'Evaluated', 'TEE_Status' => $teeStatus]);
                return;
            }

            // Jika tidak: tambahkan baris kompetensi bertarikh BARU dalam HR_0020 (setiap
            // latihan / kelayakan mendapat rekod sejarahnya sendiri).
            $service = app(\App\Services\TrainingRecordCompletionService::class);

            // Dapatkan TopicNo untuk baris lejar baharu.
            $topicNo = null;
            if ($session) {
                $trs = trim((string) ($session->TRS ?? ''));
                $ojtNo = trim((string) ($session->OJTNo ?? ''));
                if ($ojtNo !== '') {
                    // OJT -> simpan Nombor Topik OJT (TRxxxx) jika boleh didapati
                    $topicRow = DB::table('IN_0150A as a')
                        ->leftJoin('IN_0150H as h', 'a.TopicNo', '=', 'h.TopicNo')
                        ->where('h.OJTCodeNo', $ojtNo)
                        ->where(DB::raw('trim(a.Topic)'), trim($title))
                        ->select('a.TopicNo')
                        ->first();
                    $topicNo = $topicRow ? trim($topicRow->TopicNo) : $ojtNo;
                } else {
                    $topicNo = $trs;
                }
            }

            $category = 'Internal';
            $venue = $session ? trim((string) ($session->Venue ?? '')) : null;
            $trainer = $session ? trim((string) ($session->Trainer ?? '')) : null;

            $service->recordCompletion(
                $empNo,
                $title,
                $completionDate,
                $topicNo ?: null,
                'Evaluated',
                [
                    'Category'   => $category,
                    'Venue'      => $venue ?: null,
                    'Trainer'    => $trainer ?: null,
                    'TEE_Status' => $teeStatus,
                ],
                'HG10'
            );

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to sync to HR_0020 for {$evaluation->refnum}: " . $e->getMessage());
        }
    }

    public function export(Request $request)
    {
        $selectedIds = $request->selected_records;
        if (!$selectedIds) {
            return back()->with('error', 'No records selected for export.');
        }

        $records = Evaluation::whereIn('teid', $selectedIds)->orderBy('entryin', 'DESC')->get();

        $filename = "training_effectiveness_export_" . date('Y-m-d_H-i-s') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function() use($records) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Ref No', 'Employee No', 'Name', 'Topic', 'Total Rating', 'Status']);
            foreach ($records as $row) {
                fputcsv($file, [$row->refnum, $row->empno, $row->fullname, $row->topic, $row->totaleffective, $row->status]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function sendEvaluatorEmail(Evaluation $evaluation)
    {
        try {
            if (!empty($evaluation->eemail)) {
                Mail::to($evaluation->eemail)->queue(new EvaluationNotification($evaluation));
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to send evaluation email for {$evaluation->refnum}: " . $e->getMessage());
        }
    }

    private function logAudit(string $action, string $page, string $description)
    {
        $user = Auth::user();
        AuditTrail::create([
            'USER_ID' => $user->EmpNo,
            'USER_NAME' => $user->EmpName,
            'ACTION_TYPE' => $action,
            'PAGE_NAME' => $page,
            'DESCRIPTION' => $description,
            'IP_ADDRESS' => request()->ip(),
            'ADDDATE' => Carbon::now()->format('Y-m-d'),
            'ADDTIME' => Carbon::now()->format('H:i:s'),
        ]);
    }

    public function gmpMatrix(Request $request)
    {
        $user = auth()->user();
        $level = (int)substr($user->level, 0, 2);
        if ($level < 2) {
            abort(403, 'Unauthorized access.');
        }

        // 1. Dapatkan Bahagian, Jabatan, dan Seksyen rasmi daripada SY_0180
        $divRows = DB::table('SY_0180')->where('CATEGORY', 'DIVISION')->orderBy('CODE')->get();
        $deptRows = DB::table('SY_0180')->where('CATEGORY', 'DEPARTMENT')->orderBy('CODE')->get();
        $secRows = DB::table('SY_0180')->where('CATEGORY', 'SECTION')->orderBy('CODE')->get();

        $divNames = [];
        foreach ($divRows as $dr) {
            $divNames[trim($dr->CODE)] = trim($dr->CODENAME);
        }

        $deptNames = [];
        foreach ($deptRows as $dpr) {
            $deptNames[trim($dpr->CODE)] = trim($dpr->CODENAME);
        }

        $secNames = [];
        foreach ($secRows as $sr) {
            $secNames[trim($sr->CODE)] = trim($sr->CODENAME);
        }

        // 2. Dapatkan gabungan kakitangan aktif daripada SY_0100 (Div, Dept, seccode)
        $activeStaff = DB::table('SY_0100')
            ->whereRaw("RTRIM(LTRIM(COALESCE(ResignStatus, ''))) != 'YES'")
            ->select('Div', 'Dept', 'seccode as Sec', DB::raw('count(*) as staff_count'))
            ->groupBy('Div', 'Dept', 'seccode')
            ->get();

        // 3. Susun hierarki 3 peringkat: Bahagian -> Jabatan -> Seksyen
        $hierarchy = [];
        foreach ($activeStaff as $row) {
            $divCode = trim($row->Div ?: 'OTHER');
            $deptCode = trim($row->Dept ?: '-');
            $secCode = trim($row->Sec ?: '');
            $count = (int)$row->staff_count;

            if (!isset($hierarchy[$divCode])) {
                $hierarchy[$divCode] = [
                    'code' => $divCode,
                    'name' => $divNames[$divCode] ?? ($divCode === 'OTHER' ? 'GENERAL / UNASSIGNED' : $divCode),
                    'total_staff' => 0,
                    'departments' => []
                ];
            }

            $hierarchy[$divCode]['total_staff'] += $count;

            if ($deptCode !== '-' && !empty($deptCode)) {
                if (!isset($hierarchy[$divCode]['departments'][$deptCode])) {
                    $hierarchy[$divCode]['departments'][$deptCode] = [
                        'code' => $deptCode,
                        'name' => $deptNames[$deptCode] ?? $deptCode,
                        'staff_count' => 0,
                        'sections' => []
                    ];
                }
                $hierarchy[$divCode]['departments'][$deptCode]['staff_count'] += $count;

                if (!empty($secCode) && $secCode !== '-') {
                    if (!isset($hierarchy[$divCode]['departments'][$deptCode]['sections'][$secCode])) {
                        $hierarchy[$divCode]['departments'][$deptCode]['sections'][$secCode] = [
                            'code' => $secCode,
                            'name' => $secNames[$secCode] ?? $secCode,
                            'staff_count' => 0
                        ];
                    }
                    $hierarchy[$divCode]['departments'][$deptCode]['sections'][$secCode]['staff_count'] += $count;
                }
            }
        }

        // Susun bahagian, jabatan, dan seksyen mengikut abjad
        ksort($hierarchy);
        foreach ($hierarchy as &$divItem) {
            ksort($divItem['departments']);
            foreach ($divItem['departments'] as &$deptItem) {
                ksort($deptItem['sections']);
            }
        }

        return view('evaluations.gmp_matrix', compact('hierarchy'));
    }

    public function getGmpMatrixData(Request $request)
    {
        $user = auth()->user();
        $level = (int)substr($user->level, 0, 2);
        if ($level < 2) {
            return response()->json(['error' => 'Unauthorized.'], 403);
        }

        $dept = $request->query('dept');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $category = $request->query('category');

        if (!$dept) {
            return response()->json(['error' => 'Department or Division is required.'], 400);
        }

        // Sokong peringkat Bahagian (DIV:IFT), peringkat Seksyen (SEC:SDM), atau peringkat Jabatan (IFS)
        $isDivision = str_starts_with($dept, 'DIV:');
        $isSection = str_starts_with($dept, 'SEC:');
        
        $empQuery = DB::table('SY_0100')
            ->whereRaw("RTRIM(LTRIM(COALESCE(ResignStatus, ''))) != 'YES'");

        if ($isDivision) {
            $cleanCode = substr($dept, 4);
            $empQuery->where(function($q) use ($cleanCode) {
                $q->where('Div', $cleanCode)
                  ->orWhere('Dept', $cleanCode);
            });
        } elseif ($isSection) {
            $cleanCode = substr($dept, 4);
            $empQuery->where(function($q) use ($cleanCode) {
                $q->where('seccode', $cleanCode)
                  ->orWhere('Dept', $cleanCode);
            });
        } else {
            // Pertanyaan peringkat jabatan (termasuk seksyen di bawahnya)
            $cleanCode = $dept;
            $empQuery->where(function($q) use ($cleanCode) {
                $q->where('Dept', $cleanCode)
                  ->orWhere('seccode', $cleanCode);
            });
        }

        $employees = $empQuery->select('EmpNo', 'EmpName', 'Post as JobTitle', 'Dept', 'Div', 'seccode as Sec')
            ->orderBy('EmpNo')
            ->get();

        $empNos = $employees->pluck('EmpNo')->map(function($item) {
            return trim($item);
        })->toArray();

        if (empty($empNos)) {
            return response()->json([
                'employees' => [],
                'topics' => [],
                'grid' => []
            ]);
        }

        // Bersihkan dan sediakan empNo unik dengan variasi sifar di hadapan untuk cantuman silang jadual yang teguh
        $allEmpNosWithAliases = [];
        foreach ($empNos as $en) {
            $enClean = strtoupper(trim($en));
            $allEmpNosWithAliases[] = $enClean;
            $allEmpNosWithAliases[] = ltrim($enClean, '0');
            if (is_numeric($enClean)) {
                $allEmpNosWithAliases[] = str_pad(ltrim($enClean, '0'), 5, '0', STR_PAD_LEFT);
                $allEmpNosWithAliases[] = str_pad(ltrim($enClean, '0'), 6, '0', STR_PAD_LEFT);
            }
        }
        $allEmpNosWithAliases = array_values(array_filter(array_unique($allEmpNosWithAliases)));

        // 1. Dapatkan rekod penilaian daripada te_0001
        $evalQuery = DB::table('te_0001')
            ->whereIn(DB::raw('trim(empno)'), $allEmpNosWithAliases);

        if ($dateFrom) {
            $evalQuery->where('entryin', '>=', $dateFrom);
        }
        if ($dateTo) {
            $evalQuery->where('entryin', '<=', $dateTo);
        }
        if ($category && in_array($category, ['OJT', 'CLASSROOM', 'EXTERNAL'])) {
            $evalQuery->where('tcategory', $category);
        }

        $evaluations = $evalQuery->get();

        // 2. Dapatkan rekod kehadiran daripada HR_0020 (cermin/langsung MySQL + sandaran SQLSRV)
        $attendanceQuery = DB::table('HR_0020')
            ->whereIn(DB::raw('trim(EmpNo)'), $allEmpNosWithAliases);

        if ($dateFrom) {
            $attendanceQuery->where('TDate', '>=', $dateFrom);
        }
        if ($dateTo) {
            $attendanceQuery->where('TDate', '<=', $dateTo);
        }

        $attendance = $attendanceQuery->get();

        // Gabungkan rekod HR_0020 SQLSRV secara terus bagi menjamin integriti data 100%
        try {
            $srvQuery = DB::connection('sqlsrv')->table('HR_0020')
                ->whereIn(DB::raw('UPPER(LTRIM(RTRIM(EmpNo)))'), array_map('strtoupper', $allEmpNosWithAliases));
            if ($dateFrom) {
                $srvQuery->where('TDate', '>=', $dateFrom);
            }
            if ($dateTo) {
                $srvQuery->where('TDate', '<=', $dateTo);
            }
            $srvAttendance = $srvQuery->get();
            if ($srvAttendance->isNotEmpty()) {
                $attendance = $attendance->concat($srvAttendance)->unique(function($item) {
                    return strtoupper(trim($item->EmpNo ?? '')) . '|' . strtoupper(trim($item->TopicNo ?? '')) . '|' . strtoupper(trim($item->Title ?? '')) . '|' . substr((string)($item->TDate ?? ''), 0, 10);
                })->values();
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning("SQLSRV HR_0020 lookup failed in getGmpMatrixData: " . $e->getMessage());
        }

        // 3. Dapatkan markah penilaian & status OJT daripada HR_0027 yang dicantum dengan HR_0026
        $history27 = DB::table('HR_0027 as p')
            ->leftJoin('HR_0026 as t', 'p.TRS', '=', 't.TRS')
            ->whereIn(DB::raw('trim(p.EmpNo)'), $allEmpNosWithAliases)
            ->select(
                DB::raw('trim(p.EmpNo) as empno'),
                't.TSDate as date_attended',
                't.TName as session_title',
                't.OJTNo as ojt_no',
                't.Trainer as trainer',
                'p.Status as completion_status',
                'p.quiz_score',
                'p.quiz_remarks',
                'p.OJT_Score',
                'p.OJT_Status',
                'p.is_verified',
                'p.verification_status',
                'p.TRS as trs'
            )
            ->get();

        // 4. Definisi Kurikulum: Modul Wajib Umum (14 Modul Pematuhan Korporat)
        $compulsoryTopicNos = [
            'TR0002', 'TR0020', 'TR0021', 'TR0059', 'TR0070', 'TR0205', 
            'TR0213', 'TR0629', 'TR1288', 'TR3394', 'TR3395', 'TR3396', 
            'TR3457', 'TR3458'
        ];

        $compulsoryTopics = DB::table('training_topics')
            ->where('is_active', 1)
            ->where(function($q) use ($compulsoryTopicNos) {
                $q->where('category', 'GMP')
                  ->orWhereIn('topic_no', $compulsoryTopicNos);
            })
            ->orderBy('topic_no')
            ->get();

        // Topik OJT Jabatan / Seksyen untuk skop organisasi ini
        $cleanDeptSecCode = substr($dept, 4) ?: $dept;
        $deptOjtTopics = DB::table('IN_0150H as h')
            ->join('IN_0150A as a', 'h.TopicNo', '=', 'a.TopicNo')
            ->leftJoin('training_topics as tt', 'h.TopicNo', '=', 'tt.topic_no')
            ->select(
                'h.TopicNo as topic_no',
                DB::raw('MAX(a.Topic) as title'),
                DB::raw('MIN(h.OJTCodeNo) as ojt_code_no'),
                DB::raw('MAX(tt.sop_no) as sop_no'),
                DB::raw('MAX(tt.evaluation_method) as evaluation_method')
            )
            ->where(function($q) use ($isDivision, $isSection, $dept, $cleanDeptSecCode) {
                if ($isDivision) {
                    $q->where('h.DivCode', $cleanDeptSecCode);
                } elseif ($isSection) {
                    $q->where('h.SectCode', $cleanDeptSecCode);
                } else {
                    $q->where('h.DeptCode', $dept);
                }
            })
            ->whereNotIn('h.TopicNo', $compulsoryTopicNos)
            ->groupBy('h.TopicNo')
            ->orderBy('h.TopicNo')
            ->get();

        // Himpunkan katalog topik matriks rasmi berdasarkan penapis kategori
        $matrixTopics = collect();
        if ($category === 'OJT') {
            $matrixTopics = $deptOjtTopics;
        } elseif ($category === 'GMP' || $category === 'Compulsory') {
            $matrixTopics = $compulsoryTopics;
        } else {
            // Nilai Lalai: Semua Kategori -> Modul Teras Wajib DAHULU, diikuti Modul OJT Jabatan
            $matrixTopics = $compulsoryTopics->concat($deptOjtTopics);
        }

        // Sinonim kata kunci latihan dan AINEdu yang diselaraskan untuk topik wajib
        $compulsoryKeywords = [
            'TR0002' => ['PRODUK AIN MEDICARE', 'AIN MEDICARE PRODUCT', 'INTRODUCTION TO AIN MEDICARE', 'KUIZ PENGENALAN KEPADA PRODUK AIN MEDICARE'],
            'TR0020' => ['BASIC MICROBIOLOGY', 'ASAS MIKROBIOLOGI', 'MICROBIOLOGY AND CONTAMINATION', 'QUIZ BASIC MICROBIOLOGY'],
            'TR0021' => ['PERANTI PERUBATAN', 'MEDICAL DEVICES', 'ISO 13485', 'ISO13485', 'KUIZ SISTEM PENGURUSAN KUALITI PERANTI PERUBATAN'],
            'TR0059' => ['ALAM SEKITAR', 'ENVIRONMENTAL', 'ISO 14001', 'ISO14001', 'EMS', 'KUIZ PENGURUSAN SISTEM ALAM SEKITAR'],
            'TR0070' => ['INDUCTION', 'INDUKSI'],
            'TR0205' => ['AMALAN PENGILANGAN BAIK', 'GOOD MANUFACTURING PRACTICE', 'CGMP', 'GMP', 'KUIZ AMALAN PENGILANGAN BAIK DAN KUALITI'],
            'TR0213' => ['KESELAMATAN DAN KESIHATAN PEKERJA', 'OCCUPATIONAL SAFETY AND HEALTH', 'SAFETY AND HEALTH', 'OSH', 'KUIZ KESELAMATAN DAN KESIHATAN PEKERJA'],
            'TR0629' => ['PENGURUSAN HALAL', 'JAMINAN HALAL', 'HALAL', 'KUIZ SISTEM PENGURUSAN HALAL'],
            'TR1288' => ['ISO 9001', 'ISO9001'],
            'TR3394' => ['PRODUCT COMPLAINT', 'ADUAN PRODUK'],
            'TR3395' => ['DATA INTEGRITY', 'INTEGRITI DATA', 'BEHAVIOURAL GMP'],
            'TR3396' => ['INTRODUCTION TO IT SERVICES', 'IT SERVICES'],
            'TR3457' => ['GANGGUAN SEKSUAL', 'SEXUAL HARASSMENT'],
            'TR3458' => ['ANTI-BRIBERY', 'ANTI-CORRUPTION', 'RASUAH', 'ABAC'],
        ];

        // Formatkan senarai topik untuk pengepala respons
        $topicsHeaderList = [];
        foreach ($matrixTopics as $mt) {
            $tNo = trim($mt->topic_no ?? '');
            $tTitle = trim($mt->title ?? '');
            $sopNo = trim($mt->sop_no ?? '-');
            $evalMethod = trim($mt->evaluation_method ?? 'BOTH');
            $isComp = in_array($tNo, $compulsoryTopicNos);

            $topicsHeaderList[] = [
                'code' => $tNo,
                'title' => $tTitle,
                'label' => "{$tNo} : {$tTitle}",
                'sop_no' => $sopNo,
                'eval_method' => $evalMethod,
                'is_compulsory' => $isComp
            ];
        }

        $grid = [];
        foreach ($employees as $emp) {
            $empNoClean = strtoupper(trim($emp->EmpNo));
            $empNos = [$empNoClean];

            $row = [
                'empno' => trim($emp->EmpNo),
                'name' => trim($emp->EmpName),
                'job_title' => trim($emp->JobTitle ?: 'Staff'),
                'cells' => []
            ];

            foreach ($topicsHeaderList as $tMeta) {
                $tNo = $tMeta['code'];
                $tTitle = strtoupper($tMeta['title']);
                $targetSop = strtoupper($tMeta['sop_no']);
                $targetKeywords = $compulsoryKeywords[$tNo] ?? [];

                // 1. Padanan pintar dalam HR_0020 (kehadiran atau penamatan kursus) - Tidak peka huruf besar/kecil pada EmpNo
                $m20 = $attendance->filter(function($r) use ($empNos, $tNo, $tTitle, $targetSop, $targetKeywords) {
                    if (!in_array(strtoupper(trim($r->EmpNo)), $empNos)) return false;
                    $rNo = strtoupper(trim($r->TopicNo ?? ''));
                    $rTitle = strtoupper(trim($r->Title ?? ''));
                    $rSop = strtoupper(trim($r->SOPNo ?? ''));

                    // Padanan terus TopicNo (termasuk TR0078 sebagai sinonim Perkhidmatan IT untuk TR3396)
                    if (!empty($rNo) && ($rNo === $tNo || ($tNo === 'TR3396' && $rNo === 'TR0078') || ($tNo === 'TR0078' && $rNo === 'TR3396'))) return true;
                    // Padanan Nombor SOP
                    if (!empty($targetSop) && $targetSop !== '-' && !empty($rSop) && $rSop !== '-' && ($rSop === $targetSop || str_contains($rSop, $targetSop) || str_contains($targetSop, $rSop))) return true;
                    // Padanan Tajuk tepat atau sebahagian teks
                    if (!empty($rTitle) && ($rTitle === $tTitle || str_contains($rTitle, $tTitle) || str_contains($tTitle, $rTitle))) return true;
                    // Padanan kata kunci
                    foreach ($targetKeywords as $kw) {
                        if (str_contains($rTitle, strtoupper($kw))) return true;
                    }
                    return false;
                })->sort(function($a, $b) {
                    // Utamakan rekod dengan status Kompeten atau Selesai berbanding Hadir biasa
                    $statusA = strtoupper(trim($a->Status ?? ''));
                    $statusB = strtoupper(trim($b->Status ?? ''));
                    $isCompA = in_array($statusA, ['COMPETENCE', 'COMPETENT', 'PASSED', 'VERIFIED']);
                    $isCompB = in_array($statusB, ['COMPETENCE', 'COMPETENT', 'PASSED', 'VERIFIED']);
                    if ($isCompA && !$isCompB) return -1;
                    if (!$isCompA && $isCompB) return 1;
                    // Isih sekunder mengikut tarikh menurun
                    return strcmp($b->TDate ?? '', $a->TDate ?? '');
                })->first();

                // 2. Padanan pintar dalam HR_0020 khusus untuk Penilaian Kuiz
                $mQuiz20 = $attendance->filter(function($r) use ($empNos, $tTitle, $targetKeywords) {
                    if (!in_array(strtoupper(trim($r->EmpNo)), $empNos)) return false;
                    $rTitle = strtoupper(trim($r->Title ?? ''));
                    // Cari rekod kuiz atau penamatan AINEdu
                    if (str_starts_with($rTitle, 'KUIZ ') || str_starts_with($rTitle, 'QUIZ ') || str_contains($rTitle, 'KUIZ') || str_contains($rTitle, 'QUIZ')) {
                        foreach ($targetKeywords as $kw) {
                            if (str_contains($rTitle, strtoupper($kw))) return true;
                        }
                        if (str_contains($rTitle, substr($tTitle, 0, 15))) return true;
                    }
                    return false;
                })->sortByDesc('TDate')->first();

                // 3. Padanan pintar dalam HR_0027 (Markah kuiz & pemerhatian OJT)
                $m27 = $history27->filter(function($r) use ($empNos, $tNo, $tTitle) {
                    if (!in_array(strtoupper(trim($r->empno)), $empNos)) return false;
                    $rOjt = strtoupper(trim($r->ojt_no ?? ''));
                    $rTitle = strtoupper(trim($r->session_title ?? ''));
                    return (!empty($rOjt) && ($rOjt === $tNo || ($tNo === 'TR3396' && $rOjt === 'TR0078') || ($tNo === 'TR0078' && $rOjt === 'TR3396'))) ||
                           (!empty($rTitle) && ($rTitle === $tTitle || str_contains($rTitle, $tTitle) || str_contains($tTitle, $rTitle)));
                })->sortByDesc('date_attended')->first();

                // 4. Padanan pintar dalam te_0001 (Penilaian TEE)
                $mTe = $evaluations->filter(function($ev) use ($empNos, $tTitle, $tNo, $targetKeywords) {
                    $evEmp = strtoupper(trim($ev->empno ?? ''));
                    $evEmpLtrim = ltrim($evEmp, '0');
                    $matchedEmp = false;
                    foreach ($empNos as $en) {
                        $enUpper = strtoupper(trim($en));
                        if ($evEmp === $enUpper || $evEmpLtrim === ltrim($enUpper, '0')) {
                            $matchedEmp = true;
                            break;
                        }
                    }
                    if (!$matchedEmp) return false;

                    $evTopic = strtoupper(trim($ev->topic ?? ''));
                    if (empty($evTopic)) return false;

                    if ($evTopic === $tTitle || str_contains($evTopic, $tTitle) || str_contains($tTitle, $evTopic)) return true;
                    if (!empty($tNo) && (str_contains($evTopic, $tNo) || str_starts_with($evTopic, $tNo))) return true;
                    foreach ($targetKeywords as $kw) {
                        if (!empty($kw) && str_contains($evTopic, strtoupper($kw))) return true;
                    }
                    return false;
                })->sortByDesc('entryin')->first();

                $status = 'NA';
                $refnum = null;
                $date_attended = null;
                $date_evaluated = null;
                $evaluator = null;
                $teid = null;
                $quizScore = null;
                $quizPassed = false;
                $ojtStatus = null;
                $trainer = '-';

                // Ekstrak Penilaian Kuiz
                if ($mQuiz20) {
                    $quizPassed = true;
                    $quizScore = 'Passed';
                    if (!$date_attended) $date_attended = $mQuiz20->TDate;
                    if ($trainer === '-') $trainer = trim($mQuiz20->Trainer ?? 'AINEDU E-LEARNING');
                }
                if ($m27 && !empty($m27->quiz_score)) {
                    $quizScore = trim($m27->quiz_score);
                    $quizPassed = (is_numeric($quizScore) ? (float)$quizScore >= 70 : true);
                }

                // Ekstrak Kriteria Pemerhatian OJT
                if ($m27 && !empty($m27->OJT_Status)) {
                    $ojtStatus = trim($m27->OJT_Status);
                }

                // Ekstrak butiran Kehadiran
                if ($m20) {
                    $date_attended = $m20->TDate;
                    $trainer = trim($m20->Trainer ?? '-');
                    // Jika m20 adalah rekod AINEdu/e-pembelajaran selesai atau berstatus Kompeten, kira kuiz sebagai lulus
                    $m20Status = strtoupper(trim($m20->Status ?? ''));
                    if ($m20Status === 'COMPETENCE' || $m20Status === 'COMPETENT' || str_contains(strtoupper($m20->Venue ?? ''), 'AINEDU')) {
                        $quizPassed = true;
                        if (!$quizScore) $quizScore = 'Passed';
                    }
                }
                if ($m27 && $m27->date_attended) {
                    if (!$date_attended || $m27->date_attended > $date_attended) {
                        $date_attended = $m27->date_attended;
                        $trainer = trim($m27->trainer ?? $trainer);
                    }
                }

                // Tentukan status kelayakan dengan mematuhi 4 Jenis Latihan secara ketat:
                // Jenis 1 (OJT): Dinilai melalui Kuiz, Pemerhatian Di Tempat Kerja, atau Kedua-duanya
                // Jenis 2 (Wajib Umum): Dinilai melalui Kuiz (AINEdu atau Dalaman)
                // Jenis 3 (Penceramah Luar / Umum Dalaman): Dinilai melalui Kuiz atau Kehadiran
                // Jenis 4 (Pihak Ke-3 Luaran): Dinilai oleh TEE (te_0001) dalam tempoh tingkap pemerhatian 6 bulan

                $evalMethod = strtoupper(trim($tMeta['eval_method'] ?? 'BOTH'));
                $isCompulsory = (bool)($tMeta['is_compulsory'] ?? false);

                if ($mTe) {
                    // Rekod Jenis 4 / TEE wujud
                    $teid = $mTe->teid;
                    $refnum = $mTe->refnum;
                    if (!$date_attended) $date_attended = $mTe->entryin;
                    $date_evaluated = $mTe->dtevaluate;
                    $evaluator = $mTe->ename;

                    $evalStatus = trim($mTe->status);
                    if (in_array($evalStatus, ['Verified by TnD', 'Verified'])) {
                        $status = 'QUALIFIED';
                    } elseif ($evalStatus === 'Evaluated') {
                        $status = 'EVALUATED';
                    } elseif (in_array($evalStatus, ['Pending', 'Issued', 'Under Evaluation'])) {
                        if ($mTe->duedate && \Carbon\Carbon::parse($mTe->duedate)->isPast()) {
                            $status = 'OVERDUE';
                        } else {
                            $status = 'IN_TRAINING';
                        }
                    } else {
                        $status = 'IN_TRAINING';
                    }
                } elseif ($m27 && ($m27->is_verified || in_array($m27->completion_status, ['Verified', 'Competent']))) {
                    $status = 'QUALIFIED';
                    $evaluator = $m27->trainer;
                    $date_evaluated = $m27->date_attended;
                } elseif ($date_attended) {
                    // Sesi dihadiri: laksanakan keperluan penilaian mengikut evaluation_method
                    $hasPassedQuiz = $quizPassed;
                    $hasPassedOjt = ($ojtStatus && strtolower($ojtStatus) === 'competent');
                    $isCertifiedCompetent = ($m20 && in_array(strtoupper(trim($m20->Status ?? '')), ['COMPETENCE', 'COMPETENT', 'PASSED', 'VERIFIED']));

                    if ($isCompulsory) {
                        // Jenis 2: Wajib Umum -> Kuiz diperlukan
                        if ($hasPassedQuiz || $isCertifiedCompetent) {
                            $status = 'QUALIFIED';
                        } else {
                            $status = 'IN_TRAINING';
                        }
                    } elseif ($evalMethod === 'OBSERVATION') {
                        // Jenis 1: Pemerhatian sahaja
                        if ($hasPassedOjt || $isCertifiedCompetent) {
                            $status = 'QUALIFIED';
                        } else {
                            $status = 'IN_TRAINING';
                        }
                    } elseif ($evalMethod === 'QUIZ') {
                        // Jenis 1/3: Kuiz sahaja
                        if ($hasPassedQuiz || $isCertifiedCompetent) {
                            $status = 'QUALIFIED';
                        } else {
                            $status = 'IN_TRAINING';
                        }
                    } elseif ($evalMethod === 'BOTH') {
                        // Jenis 1: Kedua-dua Kuiz dan Pemerhatian
                        if (($hasPassedQuiz && $hasPassedOjt) || $isCertifiedCompetent) {
                            $status = 'QUALIFIED';
                        } else {
                            $status = 'IN_TRAINING';
                        }
                    } else {
                        // Jenis 3: Kehadiran Sahaja / Umum
                        $status = 'QUALIFIED';
                    }
                } else {
                    // Belum hadir lagi
                    if ($isCompulsory) {
                        $status = 'OVERDUE';
                    } else {
                        $status = 'NA';
                    }
                }

                $cellData = [
                    'topic_no' => $tNo,
                    'topic_title' => $tMeta['title'],
                    'sop_no' => $tMeta['sop_no'],
                    'status' => $status,
                    'quiz_score' => $quizScore,
                    'quiz_passed' => $quizPassed,
                    'ojt_status' => $ojtStatus,
                    'teid' => $teid,
                    'refnum' => $refnum,
                    'date_attended' => $date_attended ? \Carbon\Carbon::parse($date_attended)->format('d/m/Y') : null,
                    'date_evaluated' => $date_evaluated ? \Carbon\Carbon::parse($date_evaluated)->format('d/m/Y') : null,
                    'evaluator' => $evaluator ?: $trainer,
                    'trainer' => $trainer,
                    'is_compulsory' => $tMeta['is_compulsory'],
                    'eval_method' => $tMeta['eval_method']
                ];

                // Sokong kedua-dua kekunci berindeks untuk keserasian lancar bahagian hadapan (frontend)
                $row['cells'][$tNo] = $cellData;
                $row['cells'][$tMeta['label']] = $cellData;
            }

            $grid[] = $row;
        }

        $this->logAudit('VIEW', 'GMP Matrix Report', "User viewed GMP training matrix for department: {$dept}");

        return response()->json([
            'employees' => $employees,
            'topics' => $topicsHeaderList,
            'grid' => $grid
        ]);
    }
}
