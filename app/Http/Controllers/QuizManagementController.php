<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\LocalTraining;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Support\PublicPortal;

class QuizManagementController extends Controller
{
    /**
     * Dapatkan atau Cipta Butiran Kuiz untuk suatu TRS
     */
    public function getQuiz(Request $request, $trs)
    {
        $trs = trim($trs);
        $training = LocalTraining::where('TRS', $trs)->first();

        if (!$training) {
            return response()->json(['success' => false, 'message' => 'Training session not found.'], 404);
        }

        // Tolak senarai peserta terkini ke portal AINEdu supaya semakan pendaftaran (/quiz/verify)
        // berjaya — jika tidak, staff akan tersalah dapat "You Are Not Registered For This Training".
        try {
            \App\Services\AutoSyncMirrorService::pushSessionRosterToAinEdu($trs);
        } catch (\Throwable $exRoster) {
            \Illuminate\Support\Facades\Log::warning("getQuiz roster push failed ({$trs}): " . $exRoster->getMessage());
        }

        $quiz = $this->findQuizForTraining($trs, $training);

        // Jana URL kuiz QR awam (portal dalam talian AINEdu apabila tersedia)
        $quizUrl = PublicPortal::quizUrl($trs);

        return response()->json([
            'success' => true,
            'trs' => $trs,
            'training_title' => $training->TName ?? $training->TTitle ?? '',
            'quiz' => $quiz ? $quiz->load('questions') : null,
            'quiz_url' => $quizUrl,
        ]);
    }

    /**
     * Simpan atau Kemas Kini Kuiz & Soalan untuk suatu TRS
     */
    public function storeQuiz(Request $request, $trs)
    {
        $trs = trim($trs);
        $title = trim($request->input('title', ''));
        $passingScore = (int)$request->input('passing_score', 70);
        $timeLimit = (int)$request->input('time_limit_minutes', 0);
        $allowRetake = $request->boolean('allow_retake', false);
        $isActive = $request->boolean('is_active', true);
        $questionsInput = $request->input('questions', []);

        if (empty($title)) {
            return response()->json(['success' => false, 'message' => 'Quiz title is required.'], 422);
        }

        $quiz = Quiz::updateOrCreate(
            ['trs' => $trs],
            [
                'title' => $title,
                'description' => $request->input('description', ''),
                'passing_score' => $passingScore,
                'time_limit_minutes' => $timeLimit,
                'allow_retake' => $allowRetake,
                'is_active' => $isActive,
                'created_by' => auth()->user()->EmpNo ?? 'SYSTEM',
            ]
        );

        // Gantikan Soalan
        if (is_array($questionsInput)) {
            $quiz->questions()->delete();

            foreach ($questionsInput as $idx => $q) {
                if (empty(trim($q['question_text'] ?? ''))) continue;

                $options = is_array($q['options'] ?? null) ? $q['options'] : explode("\n", $q['options_text'] ?? '');
                $options = array_values(array_filter(array_map('trim', $options)));

                $correctAnswer = $q['correct_answer'] ?? '0';
                if (is_array($correctAnswer)) {
                    $correctAnswer = json_encode(array_values(array_map('intval', $correctAnswer)));
                } else {
                    $correctAnswer = (string)$correctAnswer;
                }

                QuizQuestion::create([
                    'quiz_id'        => $quiz->id,
                    'question_text'  => trim($q['question_text']),
                    'question_type'  => ($q['is_multiple'] ?? false) ? 'MULTIPLE' : ($q['question_type'] ?? 'MCQ'),
                    'options'        => $options,
                    'correct_answer' => $correctAnswer,
                    'points'         => (int)($q['points'] ?? 1),
                    'sort_order'     => $idx + 1,
                ]);

            }
        }

        // Segerakkan soalan kuiz secara automatik ke portal AINEdu (LALUAN REST diutamakan, DB sebagai sandaran).
        $pushResult = $this->pushQuizToAinEdu($quiz->fresh('questions'));

        // Tolak juga senarai peserta supaya semakan pendaftaran (/quiz/verify) berjaya untuk staff.
        try {
            \App\Services\AutoSyncMirrorService::pushSessionRosterToAinEdu($trs);
        } catch (\Throwable $exRoster) {
            \Illuminate\Support\Facades\Log::warning("storeQuiz roster push failed ({$trs}): " . $exRoster->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Quiz assessment saved successfully!',
            'quiz' => $quiz->load('questions'),
            'quiz_url' => PublicPortal::quizUrl($trs),
            'portal_sync' => $pushResult,
        ]);
    }

    /**
     * Tunjang penolakan kuiz ke portal AINEdu.
     * Cuba REST (HTTPS/443) dahulu kerana sambungan MySQL terus (3306) disekat oleh tembok api cPanel AINEdu.
     * Jika REST gagal, sandaran kepada sambungan pangkalan data 'ainedu'. Semua kegagalan DILOG (tidak lagi senyap).
     */
    private function pushQuizToAinEdu(Quiz $quiz): array
    {
        $trs = trim((string) $quiz->trs);

        // Bina senarai soalan ternormal
        $questionsData = [];
        foreach ($quiz->questions as $quest) {
            $opts = is_string($quest->options) ? json_decode($quest->options, true) : $quest->options;
            if (!is_array($opts)) {
                $opts = array_values(array_filter(array_map('trim', explode("\n", (string) $quest->options))));
            }
            $questionsData[] = [
                'id' => $quest->id,
                'question_text' => $quest->question_text,
                'options' => $opts,
                'correct_answer' => (int) $quest->correct_answer,
                'points' => (int) ($quest->points ?: 1),
                'sort_order' => (int) $quest->sort_order,
            ];
        }

        $payload = [
            'trs' => $trs,
            'title' => $quiz->title,
            'description' => $quiz->description,
            'passing_score' => (int) ($quiz->passing_score ?: 70),
            'time_limit_minutes' => (int) ($quiz->time_limit_minutes ?: 15),
            'questions' => $questionsData,
            'is_active' => $quiz->is_active ? 1 : 0,
        ];

        // 1. CUBA REST (HTTPS/443) — laluan utama yang tidak disekat tembok api.
        $portalUrl = rtrim((string) config('services.ainedu.url', 'https://ainedu.ainmedicare.com.my'), '/');
        if (!empty($portalUrl)) {
            try {
                $resp = \Illuminate\Support\Facades\Http::withoutVerifying()
                    ->timeout(15)
                    ->acceptJson()
                    ->post($portalUrl . '/wp-json/scwp/v1/quiz/sync', $payload);

                if ($resp->successful() && ($resp->json('success') ?? false)) {
                    \Illuminate\Support\Facades\Log::info("pushQuizToAinEdu REST OK ({$trs}): " . $resp->json('mode'));
                    return [
                        'success' => true,
                        'channel' => 'rest',
                        'mode' => $resp->json('mode'),
                        'question_count' => $resp->json('question_count', count($questionsData)),
                    ];
                }

                \Illuminate\Support\Facades\Log::warning("pushQuizToAinEdu REST non-OK ({$trs}): HTTP " . $resp->status() . ' ' . mb_substr((string) $resp->body(), 0, 300));
            } catch (\Throwable $eRest) {
                \Illuminate\Support\Facades\Log::warning("pushQuizToAinEdu REST exception ({$trs}): " . $eRest->getMessage());
            }
        }

        // 2. SANDARAN DB 'ainedu'.
        try {
            \Illuminate\Support\Facades\DB::connection('ainedu')->table('aintims_quizzes')->updateOrInsert(
                ['trs' => $trs],
                [
                    'topic_no' => $quiz->topic_no,
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'passing_score' => (int) ($quiz->passing_score ?: 70),
                    'time_limit_minutes' => (int) ($quiz->time_limit_minutes ?: 15),
                    'questions_json' => json_encode($questionsData),
                    'is_active' => $quiz->is_active ? 1 : 0,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            \Illuminate\Support\Facades\Log::info("pushQuizToAinEdu DB OK ({$trs})");
            return [
                'success' => true,
                'channel' => 'db',
                'question_count' => count($questionsData),
            ];
        } catch (\Throwable $eDb) {
            \Illuminate\Support\Facades\Log::error("pushQuizToAinEdu FAILED ({$trs}) REST+DB: " . $eDb->getMessage());
            return [
                'success' => false,
                'channel' => 'none',
                'error' => $eDb->getMessage(),
            ];
        }
    }

    /**
     * Jana Kod QR Kuiz (SVG/PNG)
     */
    public function qrCode(Request $request, $trs)
    {
        $trs = trim($trs);
        $quizUrl = PublicPortal::quizUrl($trs);

        if (class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode')) {
            $qrSvg = QrCode::size(250)
                ->margin(1)
                ->color(255, 159, 67)
                ->backgroundColor(18, 21, 32)
                ->generate($quizUrl);
            return response($qrSvg)->header('Content-Type', 'image/svg+xml');
        }

        // Sandaran API google / sandaran quickchart
        $fallbackUrl = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($quizUrl);
        return redirect($fallbackUrl);
    }

    /**
     * Resolusi Kuiz Menyeluruh untuk Sesi Latihan
     */
    public function printParticipantQuiz(Request $request, $trs, $empNo)
    {
        $trs = trim($trs);
        $empNo = trim($empNo);
        $training = LocalTraining::where('TRS', $trs)->first();

        $employee = null;
        try {
            $employee = \Illuminate\Support\Facades\DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $empNo)->first();
        } catch (\Exception $e) {}
        if (!$employee) {
            $employee = \Illuminate\Support\Facades\DB::table('SY_0100')->where('EmpNo', $empNo)->orWhere('empno', $empNo)->first();
        }

        $attempts = \Illuminate\Support\Facades\DB::table('quiz_attempts')
            ->where('trs', $trs)
            ->where('emp_no', $empNo)
            ->orderBy('submitted_at', 'desc')
            ->get();

        $latestAttempt = $attempts->first();
        $trialCount = $attempts->count();

        $quiz = $this->findQuizForTraining($trs, $training);
        $questions = [];
        if ($latestAttempt && !empty($latestAttempt->answers_json)) {
            $questions = json_decode($latestAttempt->answers_json, true) ?: [];
        } elseif ($quiz) {
            $questions = $quiz->questions->map(fn($q) => [
                'question' => $q->question,
                'selected' => '-',
                'correct' => $q->correct_answer,
                'is_correct' => false,
                'points' => $q->points ?? 1
            ])->toArray();
        }

        return view('training.quiz_print', compact('trs', 'empNo', 'training', 'employee', 'attempts', 'latestAttempt', 'trialCount', 'quiz', 'questions'));
    }

    private function findQuizForTraining($trs, $training = null)
    {
        $trs = trim($trs);
        if (!$training) {
            $training = LocalTraining::where('TRS', $trs)->first();
        }

        // 1. Padanan TRS langsung
        $quiz = Quiz::with('questions')->where('trs', $trs)->where('is_active', true)->first();
        if ($quiz) return $quiz;

        if ($training) {
            $tName = trim($training->TName ?? '');

            // 2. Padanan Tajuk tepat/sebahagian langsung
            if (!empty($tName)) {
                $quiz = Quiz::with('questions')->where('title', 'LIKE', '%' . $tName . '%')->where('is_active', true)->first();
                if ($quiz) return $quiz;
            }

            // 3. Cari TopicNo melalui padanan tajuk topik IN_0150A
            if (!empty($tName)) {
                $topicRow = \Illuminate\Support\Facades\DB::table('IN_0150A')->where(\Illuminate\Support\Facades\DB::raw('TRIM(Topic)'), $tName)->first();
                if (!$topicRow) {
                    $topicRow = \Illuminate\Support\Facades\DB::table('IN_0150A')->where('Topic', 'LIKE', '%' . $tName . '%')->first();
                }
                if ($topicRow) {
                    $topicNo = trim($topicRow->TopicNo);
                    $quiz = Quiz::with('questions')->where('trs', $topicNo)->where('is_active', true)->first();
                    if ($quiz) return $quiz;
                }
            }

            // 4. Padanan topik melalui IN_0150H + IN_0150A (memadankan kedua-dua OJTNo dan nama Topik)
            if (!empty($training->OJTNo) && !empty($tName)) {
                $ojtNo = trim($training->OJTNo);
                $mapping = \Illuminate\Support\Facades\DB::table('IN_0150A as a')
                    ->leftJoin('IN_0150H as h', 'a.TopicNo', '=', 'h.TopicNo')
                    ->where('h.OJTCodeNo', $ojtNo)
                    ->where(function($q) use ($tName) {
                        $q->where(\Illuminate\Support\Facades\DB::raw('TRIM(a.Topic)'), $tName)
                          ->orWhere('a.Topic', 'LIKE', '%' . $tName . '%');
                    })
                    ->select('a.TopicNo', 'a.Topic')
                    ->first();
                if ($mapping) {
                    $topicNo = trim($mapping->TopicNo);
                    $quiz = Quiz::with('questions')->where('trs', $topicNo)->where('is_active', true)->first();
                    if ($quiz) return $quiz;
                }
            }
        }

        return null;
    }
}
