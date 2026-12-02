<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\TrainingSession;
use App\Models\Tms\UserTraining;
use App\Models\Tms\TmsQuizAttempt;
use App\Models\Tms\TmsQuiz;
use App\Models\LocalTraining;
use App\Models\AuditTrail;
use Carbon\Carbon;

class ExternalQuizResultController extends Controller
{
    /**
     * Mengambil Keputusan Kuiz Luaran (cth. daripada AINEdu atau portal latihan dalam talian)
     *
     * JSON Muatan Dijangkakan:
     * {
     *   "trs": "TRS2600044",
     *   "emp_no": "17127",
     *   "score": 8,
     *   "total_points": 10,
     *   "percentage": 80,
     *   "status": "PASSED",
     *   "attempt_no": 1,
     *   "answers": [],
     *   "remarks": "Auto-submitted from AINEDu"
     * }
     */
    public function submitQuizResult(Request $request)
    {
        // Kendalikan Sambungan Ujian / Permintaan Ping dengan serta-merta
        if ($request->isMethod('get') || $request->input('trs') === 'PING_TEST' || $request->has('ping')) {
            return response()->json([
                'success'     => true,
                'message'     => 'AINTIMSystem API connection test successful! Ready to receive training records.',
                'server_time' => now()->toDateTimeString(),
            ], 200);
        }

        // 1. Pengesahan Muatan
        $validated = $request->validate([
            'trs'          => 'required|string|max:30',
            'emp_no'       => 'required|string|max:30',
            'percentage'   => 'required|numeric|min:0|max:100',
            'status'       => 'required|string|max:30',
            'score'        => 'nullable|numeric',
            'total_points' => 'nullable|numeric',
            'attempt_no'   => 'nullable|integer|min:1',
            'remarks'      => 'nullable|string|max:1000',
            'answers'      => 'nullable|array',
        ]);

        $trs       = trim($validated['trs']);
        $empNo     = trim($validated['emp_no']);
        $pct       = (float)$validated['percentage'];
        $rawStatus = strtoupper(trim($validated['status']));
        $score     = $validated['score'] ?? $pct;
        $totalPts  = $validated['total_points'] ?? 100;
        $attemptNo = $validated['attempt_no'] ?? 1;
        $remarks   = $validated['remarks'] ?? 'Submitted via External API (AINEdu)';

        DB::beginTransaction();
        try {
            // 2. Selesaikan Sesi Latihan
            $session = TrainingSession::where('legacy_trs', $trs)->first();

            if (!$session) {
                // Semakan sandaran dalam HR_0026 legasi
                $legacySession = LocalTraining::where('TRS', $trs)->first();
                if (!$legacySession) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Training session with TRS '{$trs}' not found."
                    ], 404);
                }

                // Cipta pautan sesi TMS secara automatik jika perlu
                $session = TrainingSession::create([
                    'module_id'      => 1, // Modul sandaran
                    'legacy_trs'     => $trs,
                    'start_date'     => $legacySession->TSDate ?: now(),
                    'end_date'       => $legacySession->TEDate ?: now(),
                    'location'       => $legacySession->Venue ?: 'N/A',
                    'status'         => 'COMPLETED',
                    'created_by'     => 'API_INGEST',
                ]);
            }

            // 3. Cari atau Cipta Pendaftaran Latihan Pengguna
            $userTraining = UserTraining::firstOrCreate(
                [
                    'session_id' => $session->id,
                    'emp_no'     => $empNo,
                ],
                [
                    'legacy_trs'        => $trs,
                    'attendance_status' => 'ATTENDED',
                    'overall_status'    => 'IN_PROGRESS',
                    'registered_by'     => 'API_INGEST',
                ]
            );

            // 4. Petakan Status Keseluruhan
            $isPassed = in_array($rawStatus, ['PASSED', 'PASS', 'COMPLETED', 'C', '1']);
            $overallStatus = $isPassed ? 'PASSED' : ($rawStatus === 'FAILED' ? 'FAILED' : 'IN_PROGRESS');

            // 5. Simpan Rekod Percubaan dalam tms_quiz_attempts
            $quiz = TmsQuiz::firstOrCreate(
                ['session_id' => $session->id],
                [
                    'title'               => "External Assessment ({$trs})",
                    'description'         => 'Self-service training assessment ingested via external API.',
                    'passing_score'       => 80.00,
                    'total_marks'         => $totalPts,
                    'is_active'           => true,
                ]
            );

            $attempt = TmsQuizAttempt::create([
                'user_training_id' => $userTraining->id,
                'quiz_id'          => $quiz->id,
                'attempt_number'   => $attemptNo,
                'score_obtained'   => $score,
                'total_marks'      => $totalPts,
                'percentage'       => $pct,
                'status'           => $overallStatus,
                'is_passed'        => $isPassed,
                'is_finalized'     => true,
                'trainer_remarks'  => $remarks,
                'started_at'       => now(),
                'submitted_at'     => now(),
            ]);

            // 6. Kemas kini Rekod Induk Latihan Pengguna
            // Pemerhati (UserTrainingObserver) akan menyelaraskan kemas kini secara automatik ke HR_0027 legasi!
            $userTraining->update([
                'quiz_score'        => $pct,
                'quiz_remarks'      => $remarks,
                'overall_status'    => $overallStatus,
                'attendance_status' => 'ATTENDED',
                'completion_date'   => now(),
            ]);

            // 7. Pengelogan Jejak Audit (Pematuhan GAMP 5)
            AuditTrail::create([
                'user_id'     => 'API_AINEDU',
                'action'      => 'EXTERNAL_QUIZ_INGEST',
                'module'      => 'QUIZ_API',
                'description' => "Received quiz result for TRS={$trs}, EmpNo={$empNo}, Score={$pct}%, Status={$overallStatus}",
                'ip_address'  => $request->ip(),
            ]);

            DB::commit();

            Log::info("[External API] Successfully ingested quiz result for TRS={$trs}, EmpNo={$empNo}, Score={$pct}%");

            return response()->json([
                'success'        => true,
                'message'        => 'Quiz result successfully recorded and synced.',
                'trs'            => $trs,
                'emp_no'         => $empNo,
                'percentage'     => $pct,
                'overall_status' => $overallStatus,
                'attempt_id'     => $attempt->id,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[External API] Error ingesting quiz result for TRS={$trs}, EmpNo={$empNo}: " . $e->getMessage(), [
                'exception' => $e
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while saving the quiz result.',
                'error'   => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
