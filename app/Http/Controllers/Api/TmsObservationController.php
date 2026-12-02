<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\JobObservation;
use App\Models\Tms\JobObservationChecklist;
use App\Models\Tms\UserTraining;
use Carbon\Carbon;

/**
 * API TMS — Penghantaran Pemerhatian Kerja
 *
 * POST /api/v1/observations/submit
 *
 * Mengikut Spesifikasi TMS §3.2: Penyelia menghantar penilaian senarai
 * semak berstruktur daripada antara muka lantai mudah alih/tablet.
 * Mencontohi JobObservationController::submit() web tetapi mengembalikan
 * respons REST 201 yang bersih.
 */
class TmsObservationController extends Controller
{
    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_training_id'    => 'required|integer|exists:tms_user_trainings,id',
            'supervisor_emp_no'   => 'required|string|max:30',
            'evaluation_date'     => 'required|date',
            'evaluation_location' => 'nullable|string|max:150',
            'overall_result'      => 'required|in:COMPETENT,NOT_YET_COMPETENT',
            'supervisor_notes'    => 'nullable|string',
            'checklist'           => 'required|array|min:1',
            'checklist.*.task_description' => 'required|string|max:500',
            'checklist.*.criteria'         => 'nullable|string|max:500',
            'checklist.*.is_compliant'     => 'required|boolean',
            'checklist.*.remarks'          => 'nullable|string|max:500',
        ]);

        $ut = UserTraining::with('session.module')->findOrFail($validated['user_training_id']);

        DB::beginTransaction();
        try {
            $nextNumber = JobObservation::where('user_training_id', $ut->id)->max('observation_number') + 1;

            $observation = JobObservation::create([
                'user_training_id'    => $ut->id,
                'supervisor_emp_no'   => $validated['supervisor_emp_no'],
                'supervisor_name'     => null, // Diselesaikan pada bahagian klien atau melalui carian pekerja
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
                    'result'           => $item['is_compliant'] ? 'COMPLIANT' : 'NON_COMPLIANT',
                    'is_compliant'     => $item['is_compliant'],
                    'remarks'          => $item['remarks'] ?? null,
                ]);
            }

            // Kira semula — menghormati senarai semak sebenar, mengabaikan overall_result yang dihantar
            $observation->recalculateResult();
            $observation->refresh();

            // Kemas kini UserTraining
            $module    = $ut->session?->module;
            $maxResits = $module?->max_resits ?? 2;

            $utUpdates = [
                'ojt_status'  => $observation->overall_result,
                'ojt_score'   => $observation->compliance_rate,
                'ojt_remarks' => $validated['supervisor_notes'] ?? null,
            ];

            if ($observation->isCompetent()) {
                $utUpdates['overall_status']  = 'PASSED';
                $utUpdates['completion_date'] = now();
            } elseif ($ut->resit_count >= $maxResits) {
                $utUpdates['overall_status']  = 'FAILED';
            } else {
                $ut->recordResit($module?->resit_window_days ?? 7);
                $utUpdates['overall_status']  = 'RE_SIT_REQUIRED';
            }

            $ut->update($utUpdates);

            DB::commit();

            Log::info("[TMS API] Observation submitted: id={$observation->id}, result={$observation->overall_result}");

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'observation_id'              => $observation->id,
                    'user_training_id'            => $ut->id,
                    'result'                      => $observation->overall_result,
                    'compliance_rate'             => $observation->compliance_rate,
                    'updated_user_training_status'=> $ut->fresh()->overall_status,
                ],
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[TMS API] Observation submit failed: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Submission failed.'], 500);
        }
    }
}
