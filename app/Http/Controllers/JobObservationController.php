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
use Carbon\Carbon;

/**
 * JobObservationController
 *
 * Mengendalikan aliran kerja penilaian lantai oleh penyelia:
 *  - Hantar pemerhatian baru dengan item senarai semak
 *  - Senaraikan pemerhatian untuk sesuatu sesi/pekerja
 *  - Jadualkan pemerhatian semula
 *
 * Direka untuk menyediakan kedua-dua JSON (untuk API borang mudah alih/tablet)
 * dan paparan Blade sedia ada jika diperlukan.
 */
class JobObservationController extends Controller
{
    /**
     * GET /tms/observations/{userTrainingId}
     * Senaraikan semua pemerhatian bagi pelatih dalam sesuatu sesi.
     */
    public function index(int $userTrainingId): JsonResponse
    {
        $ut = UserTraining::with(['session.module'])->findOrFail($userTrainingId);

        $this->authoriseSupervisorOrAdmin();

        $observations = JobObservation::with('checklists')
            ->where('user_training_id', $userTrainingId)
            ->orderBy('observation_number')
            ->get();

        return response()->json([
            'success'        => true,
            'user_training'  => [
                'id'           => $ut->id,
                'emp_no'       => $ut->emp_no,
                'legacy_trs'   => $ut->legacy_trs,
                'ojt_status'   => $ut->ojt_status,
                'resit_count'  => $ut->resit_count,
            ],
            'observations'   => $observations,
        ]);
    }

    /**
     * POST /tms/observations/submit
     * Hantar pemerhatian baru (mengikut Spesifikasi TMS §3.2).
     *
     * Muatan Data (Payload):
     *  {
     *    "user_training_id": 1,
     *    "evaluation_date": "2026-08-05T09:00:00",
     *    "evaluation_location": "Filling Floor A",
     *    "supervisor_notes": "...",
     *    "checklist": [
     *      { "task_description": "Perform line clearance", "result": "COMPLIANT", "remarks": "" },
     *      ...
     *    ]
     *  }
     */
    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_training_id'    => 'required|integer|exists:tms_user_trainings,id',
            'evaluation_date'     => 'required|date',
            'evaluation_location' => 'nullable|string|max:150',
            'supervisor_notes'    => 'nullable|string',
            'checklist'           => 'required|array|min:1',
            'checklist.*.task_description' => 'required|string|max:500',
            'checklist.*.criteria'         => 'nullable|string|max:500',
            'checklist.*.result'           => 'required|in:COMPLIANT,NON_COMPLIANT,NOT_OBSERVED',
            'checklist.*.remarks'          => 'nullable|string|max:500',
        ]);

        $ut = UserTraining::with('session.module')->findOrFail($validated['user_training_id']);
        $supervisorEmpNo = auth()->user()->EmpNo;

        DB::beginTransaction();
        try {
            // Tentukan nombor pemerhatian seterusnya
            $nextNumber = JobObservation::where('user_training_id', $ut->id)->max('observation_number') + 1;

            // Cipta pengepala pemerhatian
            $observation = JobObservation::create([
                'user_training_id'    => $ut->id,
                'supervisor_emp_no'   => $supervisorEmpNo,
                'supervisor_name'     => auth()->user()->EmpName ?? $supervisorEmpNo,
                'observation_number'  => $nextNumber,
                'evaluation_date'     => Carbon::parse($validated['evaluation_date']),
                'evaluation_location' => $validated['evaluation_location'] ?? null,
                'supervisor_notes'    => $validated['supervisor_notes'] ?? null,
                'overall_result'      => 'PENDING', // Akan dikira semula
            ]);

            // Cipta item senarai semak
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

            // Kira semula kadar pematuhan + overall_result
            $observation->recalculateResult();
            $observation->refresh();

            // Kemas kini medan OJT UserTraining
            $isCompetent = $observation->isCompetent();
            $module = $ut->session?->module;

            $utUpdates = [
                'ojt_status'  => $isCompetent ? 'COMPETENT' : 'NOT_YET_COMPETENT',
                'ojt_remarks' => $validated['supervisor_notes'] ?? null,
                'ojt_score'   => $observation->compliance_rate,
            ];

            if ($isCompetent) {
                $utUpdates['overall_status']    = 'PASSED';
                $utUpdates['completion_date']   = now();
            } else {
                // Semak jika had maksimum ulangan melebihi had
                $maxResits = $module?->max_resits ?? 2;
                if ($ut->resit_count >= $maxResits) {
                    $utUpdates['overall_status'] = 'FAILED';
                    Log::warning("[TMS] EmpNo={$ut->emp_no} exceeded max re-observations ({$maxResits}) for TRS={$ut->legacy_trs}");
                } else {
                    $ut->recordResit($module?->resit_window_days ?? 7);
                    $utUpdates['overall_status'] = 'RE_SIT_REQUIRED';
                }
            }

            $ut->update($utUpdates);

            DB::commit();

            Log::info("[TMS] JobObservation submitted: observation_id={$observation->id}, result={$observation->overall_result}, by={$supervisorEmpNo}");

            return response()->json([
                'status'  => 'success',
                'data'    => [
                    'observation_id'              => $observation->id,
                    'user_training_id'            => $ut->id,
                    'observation_number'          => $observation->observation_number,
                    'result'                      => $observation->overall_result,
                    'compliance_rate'             => $observation->compliance_rate,
                    'updated_overall_status'      => $ut->fresh()->overall_status,
                    'resit_deadline'              => $ut->resit_deadline,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[TMS] JobObservation submit failed: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to submit observation. Please try again.',
            ], 500);
        }
    }

    /**
     * GET /tms/observations/pending
     * Senaraikan pemerhatian tertunggak yang ditugaskan kepada penyelia yang log masuk.
     */
    public function pending(): JsonResponse
    {
        $supervisorEmpNo = auth()->user()->EmpNo;

        $pending = UserTraining::with(['session.module'])
            ->where('overall_status', 'RE_SIT_REQUIRED')
            ->whereHas('session.module', fn($q) => $q->where('sub_type', 'OJT_OBSERVATION'))
            ->get()
            ->map(fn($ut) => [
                'user_training_id' => $ut->id,
                'emp_no'           => $ut->emp_no,
                'legacy_trs'       => $ut->legacy_trs,
                'module_title'     => $ut->session?->module?->title,
                'resit_count'      => $ut->resit_count,
                'resit_deadline'   => $ut->resit_deadline?->format('d/m/Y'),
                'ojt_status'       => $ut->ojt_status,
            ]);

        return response()->json(['success' => true, 'data' => $pending]);
    }

    /**
     * GET /tms/observations/{id}/detail
     * Dapatkan butiran penuh pemerhatian tunggal bersama senarai semak.
     */
    public function show(int $id): JsonResponse
    {
        $observation = JobObservation::with('checklists')->findOrFail($id);
        return response()->json(['success' => true, 'data' => $observation]);
    }

    // ── Pembantu Peribadi ──────────────────────────────────────────────────────

    private function authoriseSupervisorOrAdmin(): void
    {
        $level = auth()->user()->getNumericALevel();
        if ($level < 3 && $level !== 3) {
            abort(403, 'Supervisor or Admin access required.');
        }
    }
}
