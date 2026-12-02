<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\TeeEvaluation;
use App\Models\Evaluation as LegacyEvaluation;

/**
 * API TMS — Penilaian Keberkesanan Latihan (TEE)
 *
 * PUT /api/v1/tee/{tee_id}/evaluate
 *
 * Mengikut Spesifikasi TMS §3.3: Penyelia menghantar penarafan untuk TEE.
 * Mengira semula jumlah skor dan label keputusan,
 * kemudian menyelaraskan ke jadual te_0001 legasi.
 *
 * GET /api/v1/tee/{tee_id}
 * Dapatkan rekod TEE tunggal (untuk diisi oleh penyelia).
 *
 * GET /api/v1/tee/pending
 * Senaraikan semua TEE yang belum selesai untuk penyelia yang sedang log masuk.
 */
class TmsTeeController extends Controller
{
    /**
     * GET /api/v1/tee/{tee_id}
     */
    public function show(int $teeId): JsonResponse
    {
        $tee = TeeEvaluation::with([
            'userTraining.session.module',
        ])->findOrFail($teeId);

        return response()->json([
            'success' => true,
            'data'    => $this->formatTee($tee),
        ]);
    }

    /**
     * PUT /api/v1/tee/{tee_id}/evaluate
     */
    public function evaluate(Request $request, int $teeId): JsonResponse
    {
        $tee = TeeEvaluation::with('userTraining.session.module')->findOrFail($teeId);

        if ($tee->status === 'COMPLETED') {
            return response()->json([
                'status'  => 'error',
                'message' => 'This TEE has already been completed.',
            ], 422);
        }

        $completionDate = $tee->userTraining?->completion_date;
        if (!$completionDate || now()->startOfDay()->lt($completionDate->copy()->startOfDay()->addMonthsNoOverflow(6))) {
            return response()->json([
                'status' => 'error',
                'message' => 'A minimum six-month observation period is required before evaluation.',
            ], 422);
        }

        $validated = $request->validate([
            'supervisor_emp_no'              => 'required|string|max:30',
            'kpi_impact_rating'              => 'required|integer|min:1|max:5',
            'skill_application_rating'       => 'required|integer|min:1|max:5',
            'knowledge_retention_rating'     => 'nullable|integer|min:1|max:5',
            'attitude_rating'                => 'nullable|integer|min:1|max:5',
            'overall_effectiveness_rating'   => 'nullable|integer|min:1|max:5',
            'supervisor_comments'            => 'nullable|string',
            'recommended_followup'           => 'nullable|string',
        ]);

        $tee->update([
            'supervisor_emp_no'             => $validated['supervisor_emp_no'],
            'kpi_impact_rating'             => $validated['kpi_impact_rating'],
            'skill_application_rating'      => $validated['skill_application_rating'],
            'knowledge_retention_rating'    => $validated['knowledge_retention_rating'] ?? null,
            'attitude_rating'               => $validated['attitude_rating'] ?? null,
            'overall_effectiveness_rating'  => $validated['overall_effectiveness_rating'] ?? null,
            'supervisor_comments'           => $validated['supervisor_comments'] ?? null,
            'recommended_followup'          => $validated['recommended_followup'] ?? null,
        ]);

        // Kira semula skor + keputusan + tandakan sebagai COMPLETED
        $tee->recalculateScore();
        $tee->refresh();

        // ── Selaraskan ke te_0001 legasi ────────────────────────────────────
        $this->syncToLegacy($tee);

        Log::info("[TMS API] TEE #{$teeId} evaluated by {$validated['supervisor_emp_no']}. Score: {$tee->total_score} → {$tee->result}");

        return response()->json([
            'status'  => 'success',
            'message' => 'TEE evaluation submitted successfully.',
            'data'    => [
                'tee_id'        => $tee->id,
                'total_score'   => $tee->total_score,
                'result'        => $tee->result,
                'status'        => $tee->status,
                'evaluated_at'  => $tee->evaluated_at?->toDateTimeString(),
            ],
        ]);
    }

    /**
     * GET /api/v1/tee/pending?supervisor_emp_no=E0001
     * Senaraikan TEE yang belum selesai untuk penyelia (digunakan oleh papan pemuka penyelia).
     */
    public function pending(Request $request): JsonResponse
    {
        $empNo = $request->query('supervisor_emp_no', auth()->user()?->EmpNo);

        $pending = TeeEvaluation::with(['userTraining.session.module'])
            ->where('supervisor_emp_no', $empNo)
            ->whereIn('status', ['PENDING', 'OVERDUE'])
            ->orderBy('due_date')
            ->get()
            ->map(fn($tee) => $this->formatTee($tee));

        return response()->json(['success' => true, 'data' => $pending]);
    }

    // ── Pembantu Peribadi ────────────────────────────────────────────────────

    private function formatTee(TeeEvaluation $tee): array
    {
        $ut     = $tee->userTraining;
        $module = $ut?->session?->module;

        return [
            'tee_id'            => $tee->id,
            'status'            => $tee->status,
            'due_date'          => $tee->due_date?->format('d/m/Y'),
            'days_until_due'    => $tee->days_until_due,
            'is_overdue'        => $tee->isOverdue(),
            'emp_no'            => $ut?->emp_no,
            'module_title'      => $module?->title,
            'module_sub_type'   => $module?->sub_type_label,
            'legacy_trs'        => $ut?->legacy_trs,
            'kpi_impact_rating'            => $tee->kpi_impact_rating,
            'skill_application_rating'     => $tee->skill_application_rating,
            'knowledge_retention_rating'   => $tee->knowledge_retention_rating,
            'attitude_rating'              => $tee->attitude_rating,
            'overall_effectiveness_rating' => $tee->overall_effectiveness_rating,
            'total_score'       => $tee->total_score,
            'result'            => $tee->result,
            'supervisor_comments'   => $tee->supervisor_comments,
            'recommended_followup'  => $tee->recommended_followup,
            'evaluated_at'      => $tee->evaluated_at?->toDateTimeString(),
        ];
    }

    private function syncToLegacy(TeeEvaluation $tee): void
    {
        if (!$tee->legacy_teid) {
            return;
        }

        try {
            // Petakan penarafan 5 paksi ke medan julat legasi (range = kpi, range2 = kemahiran, dll.)
            LegacyEvaluation::where('teid', $tee->legacy_teid)->update([
                'range'          => $tee->kpi_impact_rating,
                'range2'         => $tee->skill_application_rating,
                'range3'         => $tee->knowledge_retention_rating,
                'range4'         => $tee->attitude_rating,
                'range5'         => $tee->overall_effectiveness_rating,
                'totaleffective' => $tee->total_score,
                'tresult'        => $tee->result,
                'remarkhr'       => $tee->supervisor_comments,
                'status'         => 'Completed',
                'dtevaluate'     => $tee->evaluated_at?->toDateString(),
            ]);
        } catch (\Exception $e) {
            Log::warning("[TMS Sync] Failed to sync TEE to te_0001 teid={$tee->legacy_teid}: " . $e->getMessage());
        }
    }
}
