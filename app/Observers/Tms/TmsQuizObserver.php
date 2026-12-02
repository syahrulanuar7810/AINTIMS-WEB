<?php

namespace App\Observers\Tms;

use App\Models\Tms\TmsQuiz;
use App\Models\Quiz;
use Illuminate\Support\Facades\Log;

/**
 * TmsQuizObserver
 *
 * Memastikan jadual kuiz legasi sentiasa diselaraskan supaya UI kuiz awam sedia ada
 * (PublicQuizWebController + setup_v3.blade.php) terus berfungsi
 * tanpa sebarang pengubahsuaian.
 */
class TmsQuizObserver
{
    public function created(TmsQuiz $tmsQuiz): void
    {
        $this->syncToLegacy($tmsQuiz);
    }

    public function updated(TmsQuiz $tmsQuiz): void
    {
        $this->syncToLegacy($tmsQuiz);
    }

    private function syncToLegacy(TmsQuiz $tmsQuiz): void
    {
        try {
            $session = $tmsQuiz->session;
            if (!$session || !$session->legacy_trs) {
                return;
            }

            $legacyData = [
                'trs'               => $session->legacy_trs,
                'title'             => $tmsQuiz->title,
                'description'       => $tmsQuiz->description,
                'passing_score'     => (int) $tmsQuiz->passing_score,
                'time_limit_minutes'=> $tmsQuiz->time_limit_minutes,
                'is_active'         => $tmsQuiz->is_active,
                'allow_retake'      => $tmsQuiz->allow_retake,
                'created_by'        => $tmsQuiz->created_by,
            ];

            if ($tmsQuiz->legacy_quiz_id) {
                Quiz::where('id', $tmsQuiz->legacy_quiz_id)->update($legacyData);
            } else {
                $legacy = Quiz::create($legacyData);
                $tmsQuiz->updateQuietly(['legacy_quiz_id' => $legacy->id]);
            }

            Log::info("[TMS Sync] TmsQuiz synced to legacy quizzes id={$tmsQuiz->legacy_quiz_id}");
        } catch (\Exception $e) {
            Log::warning("[TMS Sync] Failed to sync TmsQuiz: " . $e->getMessage());
        }
    }
}
