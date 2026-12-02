<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\TmsQuizAttempt;
use App\Models\Tms\TmsQuizResponse;
use App\Models\Tms\UserTraining;
use App\Models\QuizAttempt as LegacyAttempt;

/**
 * API TMS — Penggredan Kuiz
 *
 * POST /api/v1/quizzes/attempts/{attempt_id}/grade
 *
 * Mengikut Spesifikasi TMS §3.1: Jurulatih menggred jawapan pendek secara
 * manual, mengira semula jumlah skor, dan memuktamadkan percubaan.
 * Juga mencetuskan logik ujian semula jika pelatih gagal dan modul membenarkannya.
 */
class TmsQuizGradingController extends Controller
{
    public function grade(Request $request, int $attemptId): JsonResponse
    {
        $attempt = TmsQuizAttempt::with(['quiz.session.module', 'userTraining', 'responses.question'])
            ->findOrFail($attemptId);

        if ($attempt->is_finalized) {
            return response()->json([
                'status'  => 'error',
                'message' => 'This attempt has already been finalised.',
            ], 422);
        }

        $validated = $request->validate([
            'trainer_emp_no'  => 'required|string|max:30',
            'trainer_remarks' => 'nullable|string',
            'grades'          => 'required|array|min:1',
            'grades.*.response_id'    => 'required|integer|exists:tms_quiz_responses,id',
            'grades.*.marks_awarded'  => 'required|numeric|min:0',
            'grades.*.grader_note'    => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // Terapkan setiap gred kepada responsnya
            foreach ($validated['grades'] as $grade) {
                $response = TmsQuizResponse::findOrFail($grade['response_id']);

                // Keselamatan: pastikan respons adalah milik percubaan ini
                if ($response->attempt_id !== $attempt->id) {
                    DB::rollBack();
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Response #{$grade['response_id']} does not belong to this attempt.",
                    ], 422);
                }

                // Hadkan markah pada maksimum soalan
                $maxMarks    = $response->question->points ?? 0;
                $marksAwarded = min((float) $grade['marks_awarded'], $maxMarks);

                $response->update([
                    'marks_awarded' => $marksAwarded,
                    'is_correct'    => $marksAwarded >= ($maxMarks * 0.5), // ≥50% = betul
                    'grader_note'   => $grade['grader_note'] ?? null,
                ]);
            }

            // Kira semula jumlah skor percubaan
            $attempt->recalculateScore();
            $attempt->refresh();

            // Tandakan dimuktamadkan jika semua jawapan pendek telah digred
            if ($attempt->allShortAnswersGraded()) {
                $attempt->update([
                    'is_finalized'      => true,
                    'marked_by_emp_no'  => $validated['trainer_emp_no'],
                    'marked_at'         => now(),
                    'trainer_remarks'   => $validated['trainer_remarks'] ?? null,
                ]);
            }

            // ── Selaraskan ke quiz_attempts legasi ───────────────────────────────
            if ($attempt->legacy_attempt_id) {
                LegacyAttempt::where('id', $attempt->legacy_attempt_id)->update([
                    'score'        => $attempt->score_obtained,
                    'total_points' => $attempt->total_marks,
                    'percentage'   => $attempt->percentage,
                    'status'       => $attempt->status,
                    'is_finalized' => $attempt->is_finalized ? 1 : 0,
                ]);
            }

            // ── Kemas kini medan kuiz UserTraining ─────────────────────────────
            $ut     = $attempt->userTraining;
            $module = $attempt->quiz?->session?->module;

            $utUpdates = [
                'quiz_score'   => $attempt->percentage,
                'quiz_status'  => $attempt->status,
                'quiz_remarks' => $validated['trainer_remarks'] ?? $ut->quiz_remarks,
            ];

            if ($attempt->is_passed) {
                $utUpdates['overall_status']  = 'PASSED';
                $utUpdates['completion_date'] = now();
            } else {
                // Logik ujian semula
                $maxResits = $module?->max_resits ?? 2;
                if ($ut->resit_count >= $maxResits) {
                    $utUpdates['overall_status'] = 'FAILED';
                } else {
                    $ut->recordResit($module?->resit_window_days ?? 5);
                    $utUpdates['overall_status'] = 'RE_SIT_REQUIRED';
                }
            }

            $ut->update($utUpdates);

            DB::commit();

            Log::info("[TMS API] Quiz attempt #{$attemptId} graded by {$validated['trainer_emp_no']}. Score: {$attempt->percentage}% — {$attempt->status}");

            return response()->json([
                'status'  => 'success',
                'message' => 'Quiz attempt graded successfully.',
                'data'    => [
                    'attempt_id'            => $attempt->id,
                    'user_training_id'      => $ut->id,
                    'total_score'           => $attempt->percentage,
                    'passing_score'         => $attempt->quiz->passing_score,
                    'is_passed'             => $attempt->is_passed,
                    'is_finalized'          => $attempt->is_finalized,
                    'overall_status'        => $ut->fresh()->overall_status,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[TMS API] Quiz grading failed for attempt #{$attemptId}: " . $e->getMessage());
            return response()->json([
                'status'  => 'error',
                'message' => 'Grading failed. Please try again.',
            ], 500);
        }
    }

    /**
     * GET /api/v1/quizzes/attempts/{attempt_id}/pending-grades
     * Senaraikan semua respons jawapan pendek yang belum digred untuk dinilai oleh jurulatih.
     */
    public function pendingGrades(int $attemptId): JsonResponse
    {
        $attempt = TmsQuizAttempt::with([
            'responses' => fn($q) => $q->whereHas('question', fn($qq) =>
                $qq->where('question_type', 'SHORT_ANSWER')
            )->whereNull('is_correct'),
            'responses.question',
        ])->findOrFail($attemptId);

        return response()->json([
            'success'           => true,
            'attempt_id'        => $attempt->id,
            'attempt_number'    => $attempt->attempt_number,
            'is_finalized'      => $attempt->is_finalized,
            'pending_responses' => $attempt->responses->map(fn($r) => [
                'response_id'       => $r->id,
                'question_id'       => $r->question_id,
                'question_text'     => $r->question?->question_text,
                'max_marks'         => $r->question?->points,
                'text_response'     => $r->text_response,
                'marks_awarded'     => $r->marks_awarded,
                'is_correct'        => $r->is_correct,
                'model_answer'      => $r->question?->correct_answer,
            ]),
        ]);
    }
}
