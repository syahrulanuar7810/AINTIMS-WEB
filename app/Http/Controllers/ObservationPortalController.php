<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\JobObservation;
use App\Models\Tms\JobObservationChecklist;
use App\Models\Tms\UserTraining;
use App\Models\Tms\TrainingSession;
use App\Models\Tms\TrainingModule;
use App\Models\LocalTraining;
use App\Models\LocalParticipant;
use Carbon\Carbon;

/**
 * ObservationPortalController
 *
 * Menyediakan antara muka penilaian lantai penyelia yang mesra mudah alih/tablet.
 * Mencontohi corak PublicQuizWebController — halaman tersendiri tanpa susun atur
 * pentadbir, boleh diakses melalui kod QR atau URL langsung pada tablet.
 *
 * Laluan:
 *   GET  /observation              → halaman pendaratan/log masuk (masukkan TRS + EmpNo penyelia)
 *   GET  /observation/form         → borang penilaian senarai semak
 *   POST /observation/submit       → simpan pemerhatian dan alihkan ke keputusan
 *   GET  /observation/result/{id}  → paparkan kad keputusan selepas penghantaran
 *   GET  /observation/history      → senarai sejarah pemerhatian lalu untuk TRS
 */
class ObservationPortalController extends Controller
{
    // ── Halaman Pendaratan / Pemilih Sesi ─────────────────────────────────────

    public function index(Request $request)
    {
        $trs        = trim($request->query('trs', ''));
        $supervisor = trim($request->query('supervisor', ''));
        $trainee    = trim($request->query('trainee', ''));
        $training   = null;
        $errorMsg   = '';

        if (!empty($trs)) {
            $training = LocalTraining::where('TRS', $trs)->first();
            if (!$training) {
                $errorMsg = "Training session '{$trs}' was not found.";
            }
        }

        return view('observation.index', compact('trs', 'supervisor', 'trainee', 'training', 'errorMsg'));
    }

    // ── Sahkan Penyelia + Pelatih, Muatkan Borang ───────────────────────────

    public function verifyAndLoadForm(Request $request): JsonResponse
    {
        $trs            = trim($request->input('trs', ''));
        $supervisorEmpNo= trim($request->input('supervisor_emp_no', ''));
        $traineeEmpNo   = trim($request->input('trainee_emp_no', ''));

        if (!$supervisorEmpNo || !$traineeEmpNo) {
            return response()->json(['success' => false, 'message' => 'Supervisor and Trainee Employee Numbers are required.'], 422);
        }

        // Sahkan sesi latihan wujud (termasuk carian rekod direct key-in HR_0020 jika tiada TRS)
        $training = null;
        $participant = null;

        if (!empty($trs) && !in_array(strtoupper($trs), ['-', 'N/A', 'NONE', 'NULL', 'DIRECT-KEYIN'])) {
            $training = LocalTraining::where('TRS', $trs)->first();
            if ($training) {
                $participant = LocalParticipant::where('TRS', $trs)->where('EmpNo', $traineeEmpNo)->first();
            }
        }

        if (!$training) {
            try {
                $hr20 = DB::table('HR_0020')->where('EmpNo', $traineeEmpNo)->orderByDesc('TDate')->first();
                if (!$hr20) {
                    $hr20 = DB::connection('sqlsrv')->table('HR_0020')->where('EmpNo', $traineeEmpNo)->orderByDesc('TDate')->first();
                }
                if ($hr20) {
                    $training = (object)[
                        'TRS' => !empty($hr20->TopicNo) ? trim($hr20->TopicNo) : 'DIRECT-KEYIN',
                        'TName' => trim($hr20->Title),
                        'OJTNo' => '',
                        'TSDate' => $hr20->TDate,
                        'TEDate' => $hr20->TDate
                    ];
                    $trs = $training->TRS;
                    $participant = (object)['EmpNo' => $traineeEmpNo];
                }
            } catch (\Exception $eHr) {}
        }

        if (!$training) {
            return response()->json(['success' => false, 'message' => "Training record for {$traineeEmpNo} not found."], 404);
        }

        if (!$participant) {
            // Benarkan jika rekod wujud di HR_0020
            $hasHr20 = DB::table('HR_0020')->where('EmpNo', $traineeEmpNo)->exists();
            if (!$hasHr20) {
                return response()->json(['success' => false, 'message' => "Employee {$traineeEmpNo} is not registered for this training."], 404);
            }
        }

        // Dapatkan nama daripada SY_0100
        $supervisorName = $this->resolveEmpName($supervisorEmpNo);
        $traineeName    = $this->resolveEmpName($traineeEmpNo);

        // Dapatkan rekod UserTraining TMS (cipta jika tiada bagi sesi legasi)
        $ut = UserTraining::where('legacy_trs', $trs)->where('emp_no', $traineeEmpNo)->first();

        // Semak pemerhatian terdahulu
        $previousObservations = $ut
            ? JobObservation::where('user_training_id', $ut->id)->orderBy('observation_number')->get(['id', 'observation_number', 'overall_result', 'compliance_rate', 'evaluation_date'])
            : collect();

        // Muatkan templat senarai semak daripada modul sesi TMS, atau sediakan set lalai
        $checklistTemplate = $this->getChecklistTemplate($trs);

        return response()->json([
            'success'    => true,
            'session'    => [
                'trs'            => $trs,
                'title'          => $training->TName,
                'date'           => Carbon::parse($training->TSDate)->format('d M Y'),
                'venue'          => $training->Venue ?? 'N/A',
            ],
            'supervisor' => ['emp_no' => $supervisorEmpNo, 'name' => $supervisorName],
            'trainee'    => ['emp_no' => $traineeEmpNo,    'name' => $traineeName],
            'user_training_id'      => $ut?->id,
            'previous_observations' => $previousObservations,
            'observation_number'    => $previousObservations->count() + 1,
            'checklist_template'    => $checklistTemplate,
        ]);
    }

    // ── Hantar Pemerhatian ───────────────────────────────────────────────────

    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'trs'                 => 'required|string',
            'supervisor_emp_no'   => 'required|string|max:30',
            'trainee_emp_no'      => 'required|string|max:30',
            'evaluation_date'     => 'required|date',
            'evaluation_location' => 'nullable|string|max:150',
            'supervisor_notes'    => 'nullable|string',
            'checklist'           => 'required|array|min:1',
            'checklist.*.task_description' => 'required|string|max:500',
            'checklist.*.criteria'         => 'nullable|string|max:500',
            'checklist.*.result'           => 'required|in:COMPLIANT,NON_COMPLIANT,NOT_OBSERVED',
            'checklist.*.remarks'          => 'nullable|string|max:500',
        ]);

        $trs         = $validated['trs'];
        $traineeEmpNo= $validated['trainee_emp_no'];
        $supervisorEmpNo = $validated['supervisor_emp_no'];

        DB::beginTransaction();
        try {
            // Dapatkan atau cipta UserTraining TMS untuk sesi legasi ini
            $ut = $this->getOrCreateUserTraining($trs, $traineeEmpNo);

            $nextNumber = JobObservation::where('user_training_id', $ut->id)->max('observation_number') + 1;

            $observation = JobObservation::create([
                'user_training_id'    => $ut->id,
                'supervisor_emp_no'   => $supervisorEmpNo,
                'supervisor_name'     => $this->resolveEmpName($supervisorEmpNo),
                'observation_number'  => $nextNumber,
                'evaluation_date'     => Carbon::parse($validated['evaluation_date']),
                'evaluation_location' => $validated['evaluation_location'] ?? null,
                'supervisor_notes'    => $validated['supervisor_notes'] ?? null,
                'overall_result'      => 'PENDING',
            ]);

            foreach ($validated['checklist'] as $idx => $item) {
                JobObservationChecklist::create([
                    'observation_id'   => $observation->id,
                    'sort_order'       => $idx + 1,
                    'task_description' => $item['task_description'],
                    'criteria'         => $item['criteria'] ?? null,
                    'result'           => $item['result'],
                    'is_compliant'     => $item['result'] === 'COMPLIANT',
                    'remarks'          => $item['remarks'] ?? null,
                ]);
            }

            $observation->recalculateResult();
            $observation->refresh();

            // Kemas kini status OJT UserTraining
            $isCompetent = $observation->isCompetent();
            $ut->update([
                'ojt_status'  => $isCompetent ? 'COMPETENT' : 'NOT_YET_COMPETENT',
                'ojt_score'   => $observation->compliance_rate,
                'ojt_remarks' => $validated['supervisor_notes'] ?? null,
                'overall_status' => $isCompetent ? 'PASSED' : 'RE_SIT_REQUIRED',
                'completion_date' => $isCompetent ? now() : null,
            ]);

            // Selaraskan kembali ke jadual legasi HR_0027 (padanan toleran + upsert).
            self::syncOjtScoreToHr0027(
                $trs,
                $traineeEmpNo,
                $isCompetent ? 'COMPETENT' : 'NOT_YET_COMPETENT',
                $observation->compliance_rate,
                $validated['supervisor_notes'] ?? null,
                $isCompetent
            );

            // Kemas kini te_0001 (jadual penilaian) kepada 'Evaluated' agar TnD dapat menjalankan Pengesahan Akhir
            try {
                $training = DB::table('HR_0026')->where('TRS', $trs)->first();
                if ($training) {
                    $formattedDate = \Carbon\Carbon::parse($training->TSDate)->format('Y-m-d');
                    DB::table('te_0001')
                        ->where('empno', $traineeEmpNo)
                        ->where('topic', trim($training->TName))
                        ->where('entryin', $formattedDate)
                        ->update([
                            'status' => 'Evaluated',
                            'totaleffective' => $observation->compliance_rate / 10,
                            'dtevaluate' => now()->format('Y-m-d')
                        ]);
                }
            } catch (\Exception $exTe) {
                Log::warning("Failed to update te_0001 status in ObservationPortalController: " . $exTe->getMessage());
            }


            DB::commit();

            Log::info("[OBS PORTAL] Observation #{$observation->id} submitted. TRS={$trs}, Trainee={$traineeEmpNo}, Result={$observation->overall_result}");

            return response()->json([
                'success'          => true,
                'observation_id'   => $observation->id,
                'result'           => $observation->overall_result,
                'compliance_rate'  => $observation->compliance_rate,
                'compliant_tasks'  => $observation->compliant_tasks,
                'total_tasks'      => $observation->total_tasks,
                'is_competent'     => $observation->isCompetent(),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[OBS PORTAL] Submission failed: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Submission failed. Please try again.'], 500);
        }
    }

    // ── Simpan Borang Rasmi Pemerhatian Kerja & Penilaian Kompetensi ─────────

    public function saveOfficialForm(Request $request): JsonResponse
    {
        // Tapis sebarang indeks 0 atau nilai null jika dihantar sebagai tatasusunan JSON berindeks sifar
        $inputScores = $request->input('scores', []);
        if (is_array($inputScores)) {
            $filteredScores = [];
            foreach ($inputScores as $k => $v) {
                $intKey = (int)$k;
                if ($intKey >= 1 && $intKey <= 10 && $v !== null && $v !== '') {
                    $filteredScores[$intKey] = (int)$v;
                }
            }
            $request->merge(['scores' => $filteredScores]);
        }

        $validated = $request->validate([
            'trs'                 => 'nullable|string',
            'emp_no'              => 'required|string|max:30',
            'topic'               => 'nullable|string',
            'scores'              => 'required|array|min:1',
            'scores.*'            => 'required|integer|min:1|max:4',
            'total_score'         => 'required|numeric',
            'overall_result'      => 'nullable|string',
            'supervisor_comments' => 'nullable|string',
            'supervisor_emp_no'   => 'nullable|string|max:30',
            'supervisor_name'     => 'nullable|string|max:100',
        ]);

        $rawTrs       = trim((string)($validated['trs'] ?? ''));
        $trs          = (!empty($rawTrs) && !in_array(strtoupper($rawTrs), ['-', 'N/A', 'NONE', 'NULL'])) ? $rawTrs : 'DIRECT-KEYIN';
        $traineeEmpNo = trim($validated['emp_no']);
        $scores       = $validated['scores'];
        $totalScore   = (int) $validated['total_score'];
        $comments     = $validated['supervisor_comments'] ?? '';

        $supervisorEmpNo = trim($validated['supervisor_emp_no'] ?? (auth()->user()?->EmpNo ?? ''));
        $supervisorName  = trim($validated['supervisor_name'] ?? (auth()->user()?->EmpName ?? (auth()->user()?->name ?? $this->resolveEmpName($supervisorEmpNo))));

        // Peraturan Rubrik Piawai TnD:
        // Skor 21 - 40: COMPETENT (Meets / Exceeds Expectations)
        // Skor 1 - 20: NOT_YET_COMPETENT (Re-training Required)
        $overallResult  = ($totalScore >= 21) ? 'COMPETENT' : 'NOT_YET_COMPETENT';
        $complianceRate = round(($totalScore / 40) * 100, 1);
        $isCompetent    = ($overallResult === 'COMPETENT');

        $standardCriteria = [
            1 => [
                'title' => 'Understands the objective and purpose of the training',
                'desc'  => 'Employee can explain the purpose, objective and expected outcome of the task/process'
            ],
            2 => [
                'title' => 'Understands the process flow and work procedure',
                'desc'  => 'Employee can explain the sequence of activities and key steps required to perform the task'
            ],
            3 => [
                'title' => 'Performs the task according to the applicable SOP / Work Instruction',
                'desc'  => 'Employee performs the task correctly and follows the current approved SOP/WI or established work process'
            ],
            4 => [
                'title' => 'Demonstrates correct use of system, tools or equipment',
                'desc'  => 'Employee can correctly use the relevant system, equipment, tools or forms required to perform the task'
            ],
            5 => [
                'title' => 'Applies Good Documentation Practice (GDocP) and Data Integrity requirements',
                'desc'  => 'Employee records information accurately, completely, legibly and contemporaneously, where applicable'
            ],
            6 => [
                'title' => 'Completes the task accurately and within the required timeframe',
                'desc'  => 'Employee completes the assigned task correctly within the expected time without compromising quality or compliance'
            ],
            7 => [
                'title' => 'Demonstrates ability to identify and respond to errors/deviations',
                'desc'  => 'Employee knows what to do when an error, discrepancy, abnormal condition or deviation is identified, including escalation where required'
            ],
            8 => [
                'title' => 'Performs the task with minimal supervision',
                'desc'  => 'Employee is able to perform the task correctly with minimal guidance after training'
            ],
            9 => [
                'title' => 'Demonstrates understanding of safety and compliance requirements',
                'desc'  => 'Employee follows applicable safety, GMP, regulatory and departmental requirements related to the task'
            ],
            10 => [
                'title' => 'Overall competency demonstrated',
                'desc'  => 'Employee demonstrates sufficient knowledge, skill and understanding to perform the assigned task independently'
            ],
        ];

        DB::beginTransaction();
        try {
            // 1. Dapatkan atau cipta UserTraining TMS
            $ut = $this->getOrCreateUserTraining($trs, $traineeEmpNo);

            // 2. Semak jika sudah ada rekod JobObservation
            $existingObservation = JobObservation::where('user_training_id', $ut->id)
                ->orderBy('observation_number', 'desc')
                ->first();

            $compliantCount = 0;
            foreach ($scores as $s) {
                if ((int)$s >= 3) {
                    $compliantCount++;
                }
            }

            if ($existingObservation && $existingObservation->ainedu_observation_id === null) {
                $observation = $existingObservation;
                $observation->update([
                    'supervisor_emp_no'   => $supervisorEmpNo ?: $observation->supervisor_emp_no,
                    'supervisor_name'     => $supervisorName ?: $observation->supervisor_name,
                    'evaluation_date'     => now(),
                    'evaluation_location' => $observation->evaluation_location ?: 'Ain Medicare Sdn. Bhd.',
                    'supervisor_notes'    => $comments,
                    'overall_result'      => $overallResult,
                    'compliance_rate'     => $complianceRate,
                    'compliant_tasks'     => $compliantCount,
                    'total_tasks'         => 10,
                ]);
                JobObservationChecklist::where('observation_id', $observation->id)->delete();
            } else {
                $nextNumber = JobObservation::where('user_training_id', $ut->id)->max('observation_number') + 1;
                $observation = JobObservation::create([
                    'user_training_id'    => $ut->id,
                    'supervisor_emp_no'   => $supervisorEmpNo,
                    'supervisor_name'     => $supervisorName,
                    'observation_number'  => $nextNumber,
                    'evaluation_date'     => now(),
                    'evaluation_location' => 'Ain Medicare Sdn. Bhd.',
                    'supervisor_notes'    => $comments,
                    'overall_result'      => $overallResult,
                    'compliance_rate'     => $complianceRate,
                    'compliant_tasks'     => $compliantCount,
                    'total_tasks'         => 10,
                ]);
            }

            // 3. Simpan perincian kriteria
            for ($i = 1; $i <= 10; $i++) {
                $itemScore = isset($scores[$i]) ? (int)$scores[$i] : 0;
                $taskMeta  = $standardCriteria[$i] ?? [
                    'title' => "Assessment Criteria {$i}",
                    'desc'  => ''
                ];
                JobObservationChecklist::create([
                    'observation_id'   => $observation->id,
                    'sort_order'       => $i,
                    'task_description' => $taskMeta['title'],
                    'criteria'         => $taskMeta['desc'],
                    'result'           => ($itemScore >= 3) ? 'COMPLIANT' : 'NON_COMPLIANT',
                    'is_compliant'     => ($itemScore >= 3),
                    'remarks'          => "Score: {$itemScore}",
                ]);
            }

            // 4. Kemas kini UserTraining
            $ut->update([
                'ojt_status'      => $overallResult,
                'ojt_score'       => $complianceRate,
                'ojt_remarks'     => $comments,
                'overall_status'  => $isCompetent ? 'PASSED' : 'RE_SIT_REQUIRED',
                'completion_date' => $isCompetent ? now() : null,
            ]);

            // 5. Kemas kini HR_0027 (MySQL + SQLSRV) secara toleran + upsert.
            self::syncOjtScoreToHr0027(
                $trs,
                $traineeEmpNo,
                $overallResult,
                $complianceRate,
                $comments,
                $isCompetent
            );

            // 7. Kemas kini te_0001 (Evaluation)
            try {
                $evalUpdate = [
                    'status'         => 'Evaluated',
                    'totaleffective' => round($complianceRate / 10, 1),
                    'dtevaluate'     => now()->format('Y-m-d'),
                    'remarkhr'       => $comments,
                ];
                if (!empty($supervisorName)) {
                    $evalUpdate['ename'] = $supervisorName;
                }
                if (!empty($supervisorEmpNo)) {
                    $evalUpdate['eemp'] = $supervisorEmpNo;
                }

                $affected = DB::table('te_0001')
                    ->where('empno', $traineeEmpNo)
                    ->where(function($q) use ($trs) {
                        $q->where('refnum', $trs)->orWhere('topic', $trs);
                    })
                    ->update($evalUpdate);

                if ($affected === 0) {
                    $training = DB::table('HR_0026')->where('TRS', $trs)->first();
                    if ($training) {
                        DB::table('te_0001')
                            ->where('empno', $traineeEmpNo)
                            ->where('topic', trim($training->TName))
                            ->update($evalUpdate);
                    }
                }
            } catch (\Exception $exTe) {
                Log::warning("saveOfficialForm te_0001 update warning: " . $exTe->getMessage());
            }

            DB::commit();

            Log::info("[OFFICIAL OBS FORM] Saved: TRS={$trs}, Trainee={$traineeEmpNo}, Score={$totalScore}/40, Result={$overallResult}");

            return response()->json([
                'success'         => true,
                'message'         => 'Assessment saved successfully.',
                'trs'             => $trs,
                'emp_no'          => $traineeEmpNo,
                'overall_result'  => $overallResult,
                'compliance_rate' => $complianceRate,
                'total_score'     => $totalScore,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[OFFICIAL OBS FORM] Save failed: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to save assessment: ' . $e->getMessage()
            ], 500);
        }
    }

    // ── Halaman Keputusan ───────────────────────────────────────────────────

    public function result(int $observationId)
    {
        $observation = JobObservation::with('checklists')->findOrFail($observationId);
        return view('observation.result', compact('observation'));
    }

    // ── Halaman Sejarah ──────────────────────────────────────────────────────

    public function history(Request $request)
    {
        $trs      = trim($request->query('trs', ''));
        $empNo    = trim($request->query('emp_no', ''));
        $training = $trs ? LocalTraining::where('TRS', $trs)->first() : null;

        $observations = collect();
        if ($trs && $empNo) {
            $ut = UserTraining::where('legacy_trs', $trs)->where('emp_no', $empNo)->first();
            if ($ut) {
                $observations = JobObservation::with('checklists')
                    ->where('user_training_id', $ut->id)
                    ->orderBy('observation_number')
                    ->get();
            }
        }

        return view('observation.history', compact('trs', 'empNo', 'training', 'observations'));
    }

    // ── Pembantu Peribadi ────────────────────────────────────────────────────

    /**
     * Selaraskan keputusan OJT ke HR_0027 secara toleran terhadap variasi TRS/EmpNo.
     *
     * Menggantikan kemas kini terus `where('TRS',$trs)->where('EmpNo',$empNo)` yang gagal senyap
     * (0 baris) apabila baris peserta tiada atau TRS/EmpNo disimpan dengan format berbeza
     * (TRS vs TR, sifar awalan, casing, padding). Jika tiada baris padan, masukkan (upsert)
     * supaya keputusan pemerhatian tidak hilang dan HG15 (yang membaca HR_0027) dapat memaparkannya.
     *
     * @return bool true jika satu atau lebih baris tempatan dikemas kini/dimasukkan.
     */
    public static function syncOjtScoreToHr0027(
        string $trs,
        string $empNo,
        string $ojtStatus,
        $ojtScore,
        ?string $remarks,
        bool $isCompetent
    ): bool {
        $trs = trim($trs);
        $empNo = trim($empNo);
        if ($trs === '' || $empNo === '') {
            return false;
        }

        // Bina variasi TRS (TRS vs TR, digit sahaja)
        $trsVariations = [$trs];
        $upperTrs = strtoupper($trs);
        if (str_starts_with($upperTrs, 'TRS')) {
            $trsVariations[] = 'TR' . substr($trs, 3);
        } elseif (str_starts_with($upperTrs, 'TR')) {
            $trsVariations[] = 'TRS' . substr($trs, 2);
        }
        $trsDigits = preg_replace('/[^0-9]/', '', $trs);
        if ($trsDigits !== '') {
            $trsVariations[] = 'TRS' . $trsDigits;
            $trsVariations[] = 'TR' . $trsDigits;
        }
        $trsVariations = array_values(array_unique(array_filter($trsVariations)));

        // Bina variasi EmpNo (padding sifar 5/8, casing)
        $empBase = ltrim($empNo, '0');
        $empVariations = array_values(array_unique(array_filter([
            $empNo,
            $empBase,
            str_pad($empBase === '' ? '0' : $empBase, 5, '0', STR_PAD_LEFT),
            strtoupper($empNo),
        ])));

        $payload = [
            'OJT_Status'  => $ojtStatus,
            'OJT_Score'   => $ojtScore,
            'OJT_Remarks' => $remarks,
            'Status'      => $isCompetent ? 'C' : 'R',
            'updated_at'  => now(),
        ];

        $applyMatch = function ($table) use ($trsVariations, $empVariations) {
            return $table
                ->where(function ($q) use ($trsVariations) {
                    foreach ($trsVariations as $t) {
                        $q->orWhere(DB::raw('TRIM(TRS)'), $t)->orWhere('TRS', $t);
                    }
                })
                ->where(function ($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                });
        };

        try {
            $updated = $applyMatch(DB::table('HR_0027'))->update($payload);

            // Tiada baris wujud — masukkan baris peserta baharu supaya keputusan tidak hilang.
            if ($updated === 0) {
                $training = DB::table('HR_0026')->where(DB::raw('TRIM(TRS)'), $trs)->first();
                $canonicalTrs = $training->TRS ?? $trs;
                DB::table('HR_0027')->insert([
                    'TRS'         => $canonicalTrs,
                    'EmpNo'       => $empNo,
                    'Status'      => $isCompetent ? 'C' : 'R',
                    'attended'    => 1,
                    'OJT_Status'  => $ojtStatus,
                    'OJT_Score'   => $ojtScore,
                    'OJT_Remarks' => $remarks,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
                $updated = 1;
            }

            // Selaraskan status ke SQL Server warisan (padanan toleran).
            try {
                $applyMatch(DB::connection('sqlsrv')->table('HR_0027'))
                    ->update(['Status' => $isCompetent ? 'C' : 'R']);
            } catch (\Throwable $exSrv) {
                Log::warning("Legacy SQLSRV HR_0027 sync failed (OJT): " . $exSrv->getMessage());
            }

            return $updated > 0;
        } catch (\Throwable $e) {
            Log::warning("syncOjtScoreToHr0027 failed ({$trs}/{$empNo}): " . $e->getMessage());
            return false;
        }
    }

    private function resolveEmpName(string $empNo): string
    {
        try {
            $emp = DB::connection('mysql')->table('SY_0100')->where('EmpNo', trim($empNo))->orWhere('empno', trim($empNo))->first();
            return $emp ? trim($emp->EmpName ?? $emp->empname ?? $emp->fullname ?? $empNo) : $empNo;
        } catch (\Exception $e) {
            return $empNo;
        }
    }

    private function getOrCreateUserTraining(string $trs, string $empNo): UserTraining
    {
        // Cari mengikut legacy_trs + emp_no terlebih dahulu
        $ut = UserTraining::where('legacy_trs', $trs)->where('emp_no', $empNo)->first();

        if (!$ut) {
            // Cari atau tentukan session_id — guna sesi pemegang tempat jika sesi TMS belum dipautkan
            $session = TrainingSession::where('legacy_trs', $trs)->first();

            if (!$session) {
                // Cuba cari sesi latihan legasi
                $legacy = LocalTraining::where('TRS', $trs)->first();
                if ($legacy) {
                    // Petakan TrainerType legasi (IN/EX) ke kanonikal INTERNAL/EXTERNAL
                    $trainerTypeLegacy = strtoupper(trim($legacy->TrainerType ?? ''));
                    $category = 'INTERNAL';
                    if ($trainerTypeLegacy === 'EX' || $trainerTypeLegacy === 'EXTERNAL') {
                        $category = 'EXTERNAL';
                    }

                    // Cari atau cipta TrainingModule
                    $module = TrainingModule::where('title', trim($legacy->TName))->first();
                    if (!$module) {
                        $words = explode(' ', preg_replace('/[^A-Za-z0-9 ]/', '', $legacy->TName));
                        $code = '';
                        foreach ($words as $w) {
                            if (!empty($w)) {
                                $code .= strtoupper(substr($w, 0, 1));
                            }
                        }
                        $code = substr($code, 0, 8);
                        if (empty($code)) {
                            $code = 'MOD';
                        }
                        $code .= '-' . str_pad(TrainingModule::count() + 1, 3, '0', STR_PAD_LEFT);

                        $module = TrainingModule::create([
                            'code'          => $code,
                            'title'         => trim($legacy->TName),
                            'category'      => $category,
                            'sub_type'      => 'OJT_OBSERVATION',
                            'passing_score' => 80.0,
                            'is_active'     => true,
                        ]);
                    }

                    // Cipta TrainingSession
                    $session = TrainingSession::create([
                        'module_id'        => $module->id,
                        'legacy_trs'       => $trs,
                        'trainer_emp_no'   => $legacy->Trainer ?: '',
                        'trainer_type'     => $category,
                        'location'         => $legacy->Venue ?: 'N/A',
                        'start_date'       => Carbon::parse($legacy->TSDate),
                        'end_date'         => Carbon::parse($legacy->TEDate ?: $legacy->TSDate),
                        'start_time'       => $legacy->TSTime ?: '09:00:00',
                        'end_time'         => $legacy->TETime ?: '17:00:00',
                        'status'           => 'COMPLETED',
                    ]);
                }
            }

            if ($session) {
                $ut = UserTraining::create([
                    'session_id'        => $session->id,
                    'emp_no'            => $empNo,
                    'legacy_trs'        => $trs,
                    'attendance_status' => 'ATTENDED',
                    'overall_status'    => 'IN_PROGRESS',
                ]);
            } else {
                // Fallback untuk rekod direct key-in dari HG02 atau sesi tanpa nombor TRS
                $directTitle = 'DIRECT TRAINING RECORD';
                try {
                    $hr20 = DB::table('HR_0020')->where('EmpNo', $empNo)->orderByDesc('TDate')->first();
                    if ($hr20 && !empty($hr20->Title)) {
                        $directTitle = trim($hr20->Title);
                    }
                } catch (\Exception $e) {}

                $module = TrainingModule::firstOrCreate(
                    ['title' => $directTitle],
                    [
                        'code'          => 'MOD-DIR-' . substr(md5($directTitle), 0, 5),
                        'category'      => 'INTERNAL',
                        'sub_type'      => 'OJT_OBSERVATION',
                        'passing_score' => 80.0,
                        'is_active'     => true,
                    ]
                );

                $session = TrainingSession::create([
                    'module_id'        => $module->id,
                    'legacy_trs'       => $trs ?: 'DIRECT-KEYIN',
                    'trainer_emp_no'   => '',
                    'trainer_type'     => 'INTERNAL',
                    'location'         => 'Ain Medicare Sdn. Bhd.',
                    'start_date'       => now(),
                    'end_date'         => now(),
                    'start_time'       => '09:00:00',
                    'end_time'         => '17:00:00',
                    'status'           => 'COMPLETED',
                ]);

                $ut = UserTraining::create([
                    'session_id'        => $session->id,
                    'emp_no'            => $empNo,
                    'legacy_trs'        => $trs ?: 'DIRECT-KEYIN',
                    'attendance_status' => 'ATTENDED',
                    'overall_status'    => 'IN_PROGRESS',
                ]);
            }
        }

        return $ut;
    }

    public function getChecklistTemplatePublic(string $trs): array
    {
        return $this->getChecklistTemplate($trs);
    }

    private function getChecklistTemplate(string $trs): array
    {
        $trs = trim($trs);
        
        // Selesaikan TopicNo induk terlebih dahulu untuk memeriksa pewarisan templat
        $topicNo = $trs;
        $training = \App\Models\LocalTraining::where('TRS', $trs)->first();
        if ($training && $training->OJTNo) {
            $mapping = null;
            if ($training->TName) {
                $mapping = \Illuminate\Support\Facades\DB::table('IN_0150A as a')
                    ->leftJoin('IN_0150H as h', 'a.TopicNo', '=', 'h.TopicNo')
                    ->where('h.OJTCodeNo', trim($training->OJTNo))
                    ->where(\Illuminate\Support\Facades\DB::raw('TRIM(a.Topic)'), trim($training->TName))
                    ->select('a.TopicNo')
                    ->first();
            }
            if ($mapping) {
                $topicNo = trim($mapping->TopicNo);
            } else {
                $mapping = \Illuminate\Support\Facades\DB::table('IN_0150H')->where('OJTCodeNo', trim($training->OJTNo))->first();
                if ($mapping) {
                    $topicNo = trim($mapping->TopicNo);
                } else {
                    $topicNo = trim($training->OJTNo);
                }
            }
        }

        $customTemplates = \App\Models\OjtChecklistTemplate::where('trs', $trs)->orderBy('sort_order')->get();
        if ($customTemplates->isEmpty() && $topicNo !== $trs) {
            $customTemplates = \App\Models\OjtChecklistTemplate::where('trs', $topicNo)->orderBy('sort_order')->get();
        }

        if ($customTemplates->isNotEmpty()) {
            return $customTemplates->map(function ($item) {
                return [
                    'task_description' => $item->task_description,
                    'criteria' => $item->criteria ?? '',
                ];
            })->toArray();
        }

        // Jika tiada templat tersuai ditentukan, kembalikan 10 kriteria piawai TnD (JOB OBSERVATION & COMPETENCY ASSESSMENT FORM)
        return [
            [
                'task_description' => 'Understands the objective and purpose of the training',
                'criteria' => 'Employee can explain the purpose, objective and expected outcome of the task/process',
            ],
            [
                'task_description' => 'Understands the process flow and work procedure',
                'criteria' => 'Employee can explain the sequence of activities and key steps required to perform the task',
            ],
            [
                'task_description' => 'Performs the task according to the applicable SOP / Work Instruction',
                'criteria' => 'Employee performs the task correctly and follows the current approved SOP/WI or established work process',
            ],
            [
                'task_description' => 'Demonstrates correct use of system, tools or equipment',
                'criteria' => 'Employee can correctly use the relevant system, equipment, tools or forms required to perform the task',
            ],
            [
                'task_description' => 'Applies Good Documentation Practice (GDocP) and Data Integrity requirements',
                'criteria' => 'Employee records information accurately, completely, legibly and contemporaneously, where applicable',
            ],
            [
                'task_description' => 'Completes the task accurately and within the required timeframe',
                'criteria' => 'Employee completes the assigned task correctly within the expected time without compromising quality or compliance',
            ],
            [
                'task_description' => 'Demonstrates ability to identify and respond to errors/deviations',
                'criteria' => 'Employee knows what to do when an error, discrepancy, abnormal condition or deviation is identified, including escalation where required',
            ],
            [
                'task_description' => 'Performs the task with minimal supervision',
                'criteria' => 'Employee is able to perform the task correctly with minimal guidance after training',
            ],
            [
                'task_description' => 'Demonstrates understanding of safety and compliance requirements',
                'criteria' => 'Employee follows applicable safety, GMP, regulatory and departmental requirements related to the task',
            ],
            [
                'task_description' => 'Overall competency demonstrated',
                'criteria' => 'Employee demonstrates sufficient knowledge, skill and understanding to perform the assigned task independently',
            ],
        ];
    }

    /**
     * Paparkan Borang Rasmi Pemerhatian Kerja & Penilaian Kompetensi TnD (Job Observation & Competency Assessment Form)
     * Format cetakan dan paparan web menepati templat 2-halaman rasmi Ain Medicare.
     */
    public function showOfficialForm(Request $request)
    {
        $mode         = $request->query('mode', 'filled');
        $trs          = trim((string) $request->query('trs', $request->query('refnum', '')));
        $empNo        = trim((string) $request->query('emp_no', $request->query('trainee', '')));
        $evaluationId = $request->query('evaluation_id', null);

        $isSessionAssessment = $mode === 'evaluate';
        $hasSessionReference = $trs !== '' && !in_array(strtoupper($trs), ['-', 'N/A', 'NONE', 'NULL', 'DIRECT-KEYIN'], true);
        $strictSession = $isSessionAssessment || $mode === 'print' || preg_match('/^(?:TRS|DIR)\d+$/i', $trs);
        if ($isSessionAssessment) {
            abort_if($trs === '' || $empNo === '', 404);
            $evaluationId = null;
        }

        $employeeName       = '';
        $employeeNo         = $empNo;
        $department         = '';
        $section            = '';
        $trainingTitle      = '';
        $dateStart          = '';
        $timeStart          = '';
        $dateEnd            = '';
        $timeEnd            = '';
        $totalDays          = '';
        $totalTime          = '';
        $scores             = [];
        $totalScore         = null;
        $overallResult      = '';
        $supervisorComments = '';
        $checkedByName      = '';
        $checkedByDate      = '';
        $approvedByName     = '';
        $approvedByDate     = '';
        $portalObservation  = false;
        $recordedCriteria   = [];

        if ($mode === 'blank') {
            return view('observation.job_observation_form', compact(
                'trs', 'employeeName', 'employeeNo', 'department', 'section',
                'trainingTitle', 'dateStart', 'timeStart', 'dateEnd', 'timeEnd',
                'totalDays', 'totalTime', 'scores', 'totalScore', 'overallResult',
                'supervisorComments', 'checkedByName', 'checkedByDate', 'approvedByName', 'approvedByDate'
            ));
        }

        // 1. Selesaikan melalui rekod Evaluation jika disediakan
        $evaluation = null;
        $topicQuery = trim((string) $request->query('topic', $request->query('title', '')));

        if (!empty($evaluationId)) {
            $evaluation = \App\Models\Evaluation::find($evaluationId);
        } elseif ($hasSessionReference && $empNo !== '') {
            $evaluation = \App\Models\Evaluation::where('refnum', $trs)->where('empno', $empNo)->first();
            if (!$evaluation && !$strictSession) {
                $evaluation = \App\Models\Evaluation::where('empno', $empNo)->where('topic', $trs)->first();
            }
        }

        // Sandaran carian jika tiada nombor TRS (cth: kemasukan terus melalui HG02)
        if (!$strictSession && !$evaluation && !empty($empNo)) {
            $qEval = \App\Models\Evaluation::where('empno', $empNo);
            if (!empty($topicQuery)) {
                $qEval->where('topic', 'LIKE', "%$topicQuery%");
            }
            $evaluation = $qEval->orderByDesc('entryin')->first();
        }

        if ($evaluation) {
            $employeeNo    = trim($evaluation->empno);
            $employeeName  = trim($evaluation->fullname);
            $department    = trim($evaluation->dept);
            $section       = trim($evaluation->sec);
            $trainingTitle = trim($evaluation->topic);
            $trs           = !empty($evaluation->refnum) ? trim($evaluation->refnum) : ($trs ?: 'DIRECT-KEYIN');

            if ($evaluation->entryin) {
                $dateStart = Carbon::parse($evaluation->entryin)->format('d/m/Y');
            }
            if ($evaluation->entryout) {
                $dateEnd = Carbon::parse($evaluation->entryout)->format('d/m/Y');
            } elseif ($dateStart) {
                $dateEnd = $dateStart;
            }

            if ($evaluation->tduration) {
                $totalTime = trim($evaluation->tduration) . ' Hours';
            }

            $supervisorComments = $evaluation->remarkhr ?? '';
            $checkedByName      = $evaluation->ename ?? '';
            if ($evaluation->dtevaluate) {
                $checkedByDate = Carbon::parse($evaluation->dtevaluate)->format('d/m/Y');
            }
        }

        // Sandaran ke HR_0020 jika rekod dimasukkan terus di HG02 tanpa nombor TRS
        if (!$strictSession && empty($trainingTitle) && !empty($empNo)) {
            try {
                $qHr20 = DB::table('HR_0020')->where('EmpNo', $empNo);
                if (!empty($topicQuery)) {
                    $qHr20->where('Title', 'LIKE', "%$topicQuery%");
                }
                $hr20 = $qHr20->orderByDesc('TDate')->first();
                if (!$hr20) {
                    $qHr20Srv = DB::connection('sqlsrv')->table('HR_0020')->where('EmpNo', $empNo);
                    if (!empty($topicQuery)) {
                        $qHr20Srv->where('Title', 'LIKE', "%$topicQuery%");
                    }
                    $hr20 = $qHr20Srv->orderByDesc('TDate')->first();
                }

                if ($hr20) {
                    $trainingTitle = trim($hr20->Title);
                    if ($hr20->TDate) {
                        $dateStart = Carbon::parse($hr20->TDate)->format('d/m/Y');
                        $dateEnd   = $dateStart;
                    }
                    if (!empty($hr20->NOD)) {
                        $totalDays = (int)$hr20->NOD . ' Day' . ((int)$hr20->NOD > 1 ? 's' : '');
                    }
                    if (empty($trs) || in_array(strtoupper($trs), ['-', 'N/A', 'NONE', 'NULL'])) {
                        $trs = !empty($hr20->TopicNo) ? trim($hr20->TopicNo) : 'DIRECT-KEYIN';
                    }
                }
            } catch (\Exception $eHr20) {}
        }

        if (empty($trs) || in_array(strtoupper($trs), ['-', 'N/A', 'NONE', 'NULL'])) {
            $trs = 'DIRECT-KEYIN';
        }

        // 2. Selesaikan butiran sesi latihan daripada LocalTraining
        if (!empty($trs)) {
            $training = LocalTraining::where('TRS', $trs)->first();
            if ($training) {
                if (empty($trainingTitle)) {
                    $trainingTitle = $training->TName;
                }
                if (empty($dateStart) && $training->TSDate) {
                    $dateStart = Carbon::parse($training->TSDate)->format('d/m/Y');
                }
                if (empty($dateEnd) && $training->TEDate) {
                    $dateEnd = Carbon::parse($training->TEDate)->format('d/m/Y');
                }
                if ($training->TSTime) {
                    $timeStart = Carbon::parse($training->TSTime)->format('h:i A');
                }
                if ($training->TETime) {
                    $timeEnd = Carbon::parse($training->TETime)->format('h:i A');
                }
                if ($training->TSDate && $training->TEDate) {
                    $d1 = Carbon::parse($training->TSDate);
                    $d2 = Carbon::parse($training->TEDate);
                    $days = $d1->diffInDays($d2) + 1;
                    $totalDays = $days . ($days > 1 ? ' Days' : ' Day');
                }
                if (empty($totalTime) && !empty($training->TDuration)) {
                    $totalTime = $training->TDuration . ' Hours';
                }
            }
        }

        // 3. Selesaikan butiran pekerja jika masih kosong
        if (!empty($employeeNo) && (empty($employeeName) || empty($department) || empty($section))) {
            $participant = LocalParticipant::where('EmpNo', $employeeNo)
                ->when(!empty($trs), function ($q) use ($trs) {
                    $q->where('TRS', $trs);
                })
                ->first();

            if ($participant) {
                if (empty($employeeName)) $employeeName = $participant->Name;
                if (empty($department))   $department   = $participant->Dept;
            }

            foreach (array_unique([DB::getDefaultConnection(), 'sqlsrv']) as $connection) {
                if ($employeeName !== '' && $department !== '' && $section !== '') {
                    break;
                }
                try {
                    $employee = DB::connection($connection)->table('SY_0100')->where('EmpNo', $employeeNo)->first();
                    $profile = array_change_key_case((array) $employee, CASE_LOWER);
                    $employeeName = $employeeName ?: trim($profile['empname'] ?? '');
                    $department = $department ?: trim($profile['dept'] ?? $profile['deptcode'] ?? '');
                    $section = $section ?: trim($profile['seccode'] ?? $profile['sectcode'] ?? '');
                } catch (\Exception $e) {
                    Log::warning("Could not query employee on {$connection}: " . $e->getMessage());
                }
            }
        }

        // 4. Selesaikan markah pemerhatian (JobObservation) jika telah disimpan
        $ut = null;
        if (!empty($trs) && !empty($employeeNo)) {
            $ut = UserTraining::where('legacy_trs', $trs)->where('emp_no', $employeeNo)->first();
        }
        if (!$strictSession && !$ut && !empty($employeeNo)) {
            $ut = UserTraining::where('emp_no', $employeeNo)->orderBy('id', 'desc')->first();
        }

        if ($ut) {
            $jobObservation = JobObservation::where('user_training_id', $ut->id)
                ->orderByDesc('evaluation_date')
                ->orderByRaw('CASE WHEN ainedu_observation_id IS NULL THEN 1 ELSE 0 END DESC')
                ->orderByDesc('ainedu_observation_id')
                ->orderByDesc('id')
                ->first();

            if ($jobObservation) {
                $portalObservation = $jobObservation->ainedu_observation_id !== null;
                $overallResult = $jobObservation->overall_result;
                if ($portalObservation) {
                    $supervisorComments = $jobObservation->supervisor_notes ?? '';
                    $checkedByName = $jobObservation->supervisor_name ?: $jobObservation->supervisor_emp_no;
                    $checkedByDate = $jobObservation->evaluation_date?->format('d/m/Y') ?? '';
                    $dateEnd = $checkedByDate;
                    $dateStart = $timeStart = $timeEnd = $totalDays = $totalTime = '';
                } elseif (empty($supervisorComments) && !empty($jobObservation->supervisor_notes)) {
                    $supervisorComments = $jobObservation->supervisor_notes;
                }
                if (empty($checkedByName) && !empty($jobObservation->supervisor_name)) {
                    $checkedByName = $jobObservation->supervisor_name;
                }
                if (empty($checkedByDate) && !empty($jobObservation->evaluation_date)) {
                    $checkedByDate = Carbon::parse($jobObservation->evaluation_date)->format('d/m/Y');
                }

                foreach ($jobObservation->checklists as $chk) {
                    $order = (int) $chk->sort_order;
                    if ($portalObservation) {
                        $recordedCriteria[$order] = $chk;
                        $scores[$order] = $chk->portal_score;
                        continue;
                    }
                    if ($order >= 1 && $order <= 10) {
                        $val = null;
                        if (preg_match('/\b([1-4])\b/', (string)$chk->remarks, $m)) {
                            $val = (int)$m[1];
                        } elseif ($chk->result === 'COMPLIANT') {
                            $val = 4;
                        } elseif ($chk->result === 'NON_COMPLIANT') {
                            $val = 1;
                        }
                        if ($val) {
                            $scores[$order] = $val;
                        }
                    }
                }

                if (!empty($scores)) {
                    $totalScore = array_sum($scores);
                }
            }
        }

        return view('observation.job_observation_form', compact(
            'trs', 'employeeName', 'employeeNo', 'department', 'section',
            'trainingTitle', 'dateStart', 'timeStart', 'dateEnd', 'timeEnd',
            'totalDays', 'totalTime', 'scores', 'totalScore', 'overallResult',
            'supervisorComments', 'checkedByName', 'checkedByDate', 'approvedByName', 'approvedByDate',
            'portalObservation', 'recordedCriteria'
        ));
    }
}
