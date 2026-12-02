<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\LocalTraining;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Carbon\Carbon;

class PublicQuizWebController extends Controller
{
    /**
     * Paparkan Halaman Portal Kuiz QR Awam
     */
    private function getEmpVariations($empNo)
    {
        $empClean = trim($empNo);
        $empUnpadded = ltrim($empClean, '0');
        $empPadded5 = str_pad($empUnpadded, 5, '0', STR_PAD_LEFT);
        $empPadded8 = str_pad($empUnpadded, 8, '0', STR_PAD_LEFT);

        return array_values(array_unique(array_filter([
            $empClean,
            $empUnpadded,
            $empPadded5,
            $empPadded8,
            strtoupper($empClean),
            strtolower($empClean)
        ])));
    }

    private function findParticipantRecord($trs, $empNo)
    {
        $trsClean = trim((string)$trs);
        $empVariations = $this->getEmpVariations($empNo);

        $trsVariations = [$trsClean];
        if (str_starts_with(strtoupper($trsClean), 'TR') && !str_starts_with(strtoupper($trsClean), 'TRS')) {
            $trsVariations[] = 'TRS' . substr($trsClean, 2);
        }
        if (str_starts_with(strtoupper($trsClean), 'TRS')) {
            $trsVariations[] = 'TR' . substr($trsClean, 3);
        }
        $digits = preg_replace('/[^0-9]/', '', $trsClean);
        if (!empty($digits)) {
            $trsVariations[] = 'TRS' . $digits;
            $trsVariations[] = 'TR' . $digits;
            $trsVariations[] = $digits;
        }
        $trsVariations = array_values(array_unique(array_filter($trsVariations)));

        try {
            $rec = DB::table('HR_0027')
                ->where(function($q) use ($trsVariations) {
                    foreach ($trsVariations as $t) {
                        $q->orWhere(DB::raw('TRIM(TRS)'), $t)->orWhere('TRS', $t)->orWhere('TRS', 'LIKE', "%{$t}%");
                    }
                })
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();

            if ($rec) return $rec;
        } catch (\Exception $ex) {}

        try {
            $recSrv = DB::connection('sqlsrv')->table('HR_0027')
                ->where(function($q) use ($trsVariations) {
                    foreach ($trsVariations as $t) {
                        $q->orWhere(DB::raw('TRIM(TRS)'), $t)->orWhere('TRS', $t)->orWhere('TRS', 'LIKE', "%{$t}%");
                    }
                })
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();

            if ($recSrv) {
                try {
                    DB::table('HR_0027')->insertOrIgnore([
                        'TRS' => $recSrv->TRS,
                        'EmpNo' => $recSrv->EmpNo,
                        'Status' => $recSrv->Status ?? 'Registered',
                        'attended' => 0,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                } catch (\Exception $e) {}
                return $recSrv;
            }
        } catch (\Exception $ex) {}

        return null;
    }

    /**
     * Selaraskan skor kuiz ke HR_0027 secara toleran terhadap variasi TRS/EmpNo.
     *
     * Ini menggantikan kemas kini terus `where('TRS',$trs)->where('EmpNo',$empNo)` yang gagal
     * senyap (0 baris) apabila:
     *   - baris peserta HR_0027 belum wujud untuk TRS tersebut, atau
     *   - TRS/EmpNo disimpan dengan padding/format berbeza (TRS vs TR, sifar awalan, casing).
     *
     * Logik: cuba padanan tepat dahulu; jika tiada baris, cuba padanan variasi & TRIM; jika masih
     * tiada, masukkan (upsert) baris peserta baharu supaya skor tidak hilang. Turut menyelaraskan
     * ke SQLSRV. Mengembalikan true jika satu atau lebih baris tempatan dikemas kini/dimasukkan.
     *
     * @param  string  $trs
     * @param  string  $empNo
     * @param  object  $attempt  Rekod QuizAttempt (perlu: percentage, score, total_points)
     * @return bool
     */
    public static function syncQuizScoreToHr0027(string $trs, string $empNo, $attempt): bool
    {
        $trs = trim($trs);
        $empNo = trim($empNo);
        if ($trs === '' || $empNo === '' || !$attempt) {
            return false;
        }

        $scoreString = "{$attempt->percentage}% ({$attempt->score}/{$attempt->total_points})";
        $remarks = 'Online Quiz assessment';

        // Bina variasi TRS (TRS vs TR, sifar awalan, digit sahaja)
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

        $matchQuery = function ($table) use ($trsVariations, $empVariations) {
            return $table
                ->where(function ($q) use ($trsVariations) {
                    foreach ($trsVariations as $t) {
                        $q->orWhere(DB::raw('TRIM(TRS)'), $t)
                          ->orWhere('TRS', $t);
                    }
                })
                ->where(function ($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)
                          ->orWhere('EmpNo', $e);
                    }
                });
        };

        try {
            $updated = $matchQuery(DB::table('HR_0027'))->update([
                'quiz_score'   => $scoreString,
                'quiz_remarks' => $remarks,
                'updated_at'   => Carbon::now(),
            ]);

            // Tiada baris wujud — masukkan baris peserta baharu supaya skor tidak hilang.
            if ($updated === 0) {
                $training = DB::table('HR_0026')->where(DB::raw('TRIM(TRS)'), $trs)->first();
                $canonicalTrs = $training->TRS ?? $trs;
                DB::table('HR_0027')->insert([
                    'TRS'          => $canonicalTrs,
                    'EmpNo'        => $empNo,
                    'Status'       => 'Registered',
                    'attended'     => 1,
                    'quiz_score'   => $scoreString,
                    'quiz_remarks' => $remarks,
                    'created_at'   => Carbon::now(),
                    'updated_at'   => Carbon::now(),
                ]);
                $updated = 1;
            }

            // Selaraskan ke SQL Server warisan jika tersedia (padanan padat)
            try {
                DB::connection('sqlsrv')->table('HR_0027')
                    ->where(function ($q) use ($trsVariations) {
                        foreach ($trsVariations as $t) {
                            $q->orWhere(DB::raw('TRIM(TRS)'), $t)->orWhere('TRS', $t);
                        }
                    })
                    ->where(function ($q) use ($empNo, $empVariations) {
                        foreach ($empVariations as $e) {
                            $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                        }
                    })
                    ->update([
                        'Quiz_Score'   => $scoreString,
                        'Quiz_Remarks' => $remarks,
                    ]);
            } catch (\Throwable $ex) {}

            return $updated > 0;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("syncQuizScoreToHr0027 failed ({$trs}/{$empNo}): " . $e->getMessage());
            return false;
        }
    }

    private function findEmployeeRecord($empNo)
    {
        $empVariations = $this->getEmpVariations($empNo);

        try {
            $emp = DB::connection('sqlsrv')->table('SY_0100')
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();
            if ($emp) return $emp;
        } catch (\Exception $ex) {}

        try {
            $empLocal = DB::table('SY_0100')
                ->where(function($q) use ($empVariations) {
                    foreach ($empVariations as $e) {
                        $q->orWhere(DB::raw('TRIM(EmpNo)'), $e)->orWhere('EmpNo', $e);
                    }
                })
                ->first();
            if ($empLocal) return $empLocal;
        } catch (\Exception $ex) {}

        return null;
    }

    private function resolveTrainingRecord($trs)
    {
        $trsClean = trim((string)$trs);
        if (empty($trsClean)) return null;

        // 1. Padanan langsung
        $training = LocalTraining::where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean)->first();
        if ($training) return $training;

        // 2. Normalkan imbuhan awalan TRS vs TR
        $variations = [$trsClean];
        if (str_starts_with(strtoupper($trsClean), 'TR') && !str_starts_with(strtoupper($trsClean), 'TRS')) {
            $variations[] = 'TRS' . substr($trsClean, 2);
        }
        if (str_starts_with(strtoupper($trsClean), 'TRS')) {
            $variations[] = 'TR' . substr($trsClean, 3);
        }
        $digits = preg_replace('/[^0-9]/', '', $trsClean);
        if (!empty($digits)) {
            $variations[] = 'TRS' . $digits;
            $variations[] = 'TR' . $digits;
            $variations[] = $digits;
        }

        $variations = array_values(array_unique(array_filter($variations)));

        foreach ($variations as $var) {
            $training = LocalTraining::where(DB::raw('TRIM(TRS)'), $var)
                ->orWhere('TRS', $var)
                ->orWhere('TRS', 'LIKE', "%{$var}%")
                ->first();
            if ($training) return $training;
        }

        // 3. Sandaran kepada SQLSRV
        try {
            foreach ($variations as $var) {
                $rawSrv = DB::connection('sqlsrv')->table('HR_0026')
                    ->where(DB::raw('TRIM(TRS)'), $var)
                    ->orWhere('TRS', $var)
                    ->orWhere('TRS', 'LIKE', "%{$var}%")
                    ->first();
                if ($rawSrv) {
                    try {
                        $training = LocalTraining::create((array)$rawSrv);
                    } catch (\Exception $e) {
                        $training = LocalTraining::where('TRS', $rawSrv->TRS)->first();
                    }
                    if ($training) return $training;
                }
            }
        } catch (\Exception $ex) {}

        return null;
    }

    public function index(Request $request)
    {
        $rawTrs = $request->query('trs') ?? $request->query('TRS') ?? $request->input('trs') ?? '';
        $training = $this->resolveTrainingRecord($rawTrs);
        $trs = $training ? $training->TRS : trim($rawTrs);
        $quiz = null;
        $errorMessage = '';
        $dateMismatch = false;

        if (!empty($rawTrs)) {
            if ($training) {
                $quiz = $this->findQuizForTraining($trs, $training);

                if (!$quiz) {
                    $errorMessage = "No active quiz assessment has been set up for Training Session '{$trs}'. Please check with your Trainer.";
                }
            } else {
                $dateMismatch = true;
                $errorMessage = "Training session '{$rawTrs}' was not found in the system.";
            }
        } else {
            $errorMessage = "Missing Training Session parameter (TRS). Please scan a valid Quiz QR Code.";
        }

        return view('public.qr_quiz', compact('trs', 'training', 'quiz', 'errorMessage', 'dateMismatch'));
    }

    public function verifyEmployee(Request $request)
    {
        $rawTrs = $request->input('trs', '');
        $empNo = trim($request->input('emp_no', ''));

        if (empty($rawTrs) || empty($empNo)) {
            return response()->json(['success' => false, 'message' => 'TRS and Employee Number are required.'], 400);
        }

        $training = $this->resolveTrainingRecord($rawTrs);
        if (!$training) {
            return response()->json(['success' => false, 'message' => "Training session '{$rawTrs}' not found."], 404);
        }

        $trs = $training->TRS;

        // 1. Sahkan Kuiz
        $quiz = $this->findQuizForTraining($trs, $training);

        if (!$quiz) {
            return response()->json(['success' => false, 'message' => 'No active quiz session found for this training.'], 404);
        }

        // 2. Semakan Pendaftaran dalam HR_0027
        $participantRecord = $this->findParticipantRecord($trs, $empNo);

        if (!$participantRecord) {
            return response()->json([
                'success' => false,
                'code' => 'NOT_REGISTERED',
                'message' => 'You are not registered as a participant for this training session.'
            ], 403);
        }

        // 3. Kira percubaan & semak pemuktamadan
        $attemptsCount = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('emp_no', $empNo)
            ->count();

        if ($attemptsCount >= 5) {
            $bestAttempt = QuizAttempt::where('quiz_id', $quiz->id)
                ->where('emp_no', $empNo)
                ->orderBy('percentage', 'desc')
                ->first();
            return response()->json([
                'success' => true,
                'code' => 'MAX_ATTEMPTS_REACHED_VIEW',
                'already_passed' => true,
                'score' => $bestAttempt ? $bestAttempt->percentage : 0,
                'score_string' => $bestAttempt ? "{$bestAttempt->percentage}% ({$bestAttempt->score}/{$bestAttempt->total_points})" : '',
                'attempts_count' => $attemptsCount,
                'max_attempts' => 5,
                'detailed_results' => $bestAttempt ? $bestAttempt->answers_json : null,
                'message' => "You have completed the maximum 5 attempts for this quiz. Your best score is " . ($bestAttempt ? $bestAttempt->percentage : 0) . "%."
            ]);
        }

        // 4. Dapatkan Butiran Pekerja
        $emp = $this->findEmployeeRecord($empNo);
        if (!$emp) {
            return response()->json([
                'success' => false,
                'code' => 'EMP_NOT_FOUND',
                'message' => "Employee number '{$empNo}' was not found in the master staff directory."
            ], 404);
        }

        $empName = trim($emp->EmpName ?? $emp->empname ?? $empNo);
        $deptCode = trim($emp->Dept ?? $emp->deptcode ?? '-');

        $empNameClean = mb_convert_encoding($empName, 'UTF-8', 'UTF-8');
        $deptCodeClean = mb_convert_encoding($deptCode, 'UTF-8', 'UTF-8');

        return response()->json([
            'success' => true,
            'quiz_id' => $quiz->id,
            'title' => $quiz->title,
            'time_limit' => $quiz->time_limit_minutes,
            'passing_score' => $quiz->passing_score,
            'emp_no' => $empNo,
            'name' => mb_strtoupper($empNameClean),
            'department' => mb_strtoupper($deptCodeClean),
            'attempts_count' => $attemptsCount,
            'max_attempts' => 5,
        ]);
    }

    /**
     * Dapatkan Soalan Kuiz (Tidak termasuk jawapan betul untuk mengelakkan penipuan)
     */
    public function fetchQuestions(Request $request)
    {
        $quizId = $request->input('quiz_id');
        $quiz = Quiz::with('questions')->find($quizId);

        if (!$quiz) {
            return response()->json(['success' => false, 'message' => 'Quiz not found.'], 404);
        }

        $questions = $quiz->questions->map(function ($q) {
            return [
                'id' => $q->id,
                'question_text' => $q->question_text,
                'question_type' => $q->question_type,
                'options' => $q->options ?? [],
                'points' => $q->points,
            ];
        });

        return response()->json([
            'success' => true,
            'questions' => $questions,
            'time_limit_minutes' => $quiz->time_limit_minutes,
            'passing_score' => $quiz->passing_score,
        ]);
    }

    /**
     * Hantar Jawapan, Gred Automatik, dan Selaraskan Skor ke HR_0027
     */
    public function submitQuiz(Request $request)
    {
        $trs = trim($request->input('trs', ''));
        $empNo = trim($request->input('emp_no', ''));
        $quizId = $request->input('quiz_id');
        $userAnswers = $request->input('answers', []); // [ id_soalan => indeks_pilihan_dipilih ]

        if (empty($trs) || empty($empNo) || empty($quizId)) {
            return response()->json(['success' => false, 'message' => 'Invalid submission data.'], 400);
        }

        $quiz = Quiz::with('questions')->find($quizId);
        if (!$quiz) {
            return response()->json(['success' => false, 'message' => 'Quiz assessment record not found.'], 404);
        }

        $totalPoints = 0;
        $earnedScore = 0;
        $detailedResults = [];

        foreach ($quiz->questions as $q) {
            $points = $q->points > 0 ? $q->points : 1;
            $totalPoints += $points;

            $selected = isset($userAnswers[$q->id]) ? $userAnswers[$q->id] : null;
            if (is_array($selected)) {
                sort($selected, SORT_NUMERIC);
                $selected = json_encode(array_values(array_map('intval', $selected)));
            } else {
                $selected = $selected !== null ? (string)$selected : null;
            }

            $correct = (string)$q->correct_answer;

            $isCorrect = ($selected !== null && $selected === $correct);
            if ($isCorrect) {
                $earnedScore += $points;
            }

            $detailedResults[] = [
                'question_id' => $q->id,
                'question' => $q->question_text,
                'selected' => $selected,
                'correct' => $correct,
                'is_correct' => $isCorrect,
                'points' => $points,
            ];
        }


        $percentage = $totalPoints > 0 ? round(($earnedScore / $totalPoints) * 100, 1) : 0;
        $passed = $percentage >= $quiz->passing_score;
        $status = $passed ? 'PASSED' : 'FAILED';
        $scoreString = "{$percentage}% ({$earnedScore}/{$totalPoints})";

        // Simpan percubaan
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'trs' => $trs,
            'emp_no' => $empNo,
            'score' => $earnedScore,
            'total_points' => $totalPoints,
            'percentage' => $percentage,
            'status' => $status,
            'answers_json' => $detailedResults,
            'started_at' => Carbon::now()->subMinutes(2),
            'submitted_at' => Carbon::now(),
        ]);

        // Jangan kemas kini HR_0027 pada percubaan sementara. Hanya kemas kini pada penghantaran akhir (finalizeQuiz).

        $attemptsCount = QuizAttempt::where('quiz_id', $quiz->id)
            ->where('emp_no', $empNo)
            ->count();

        return response()->json([
            'success' => true,
            'percentage' => $percentage,
            'earned_score' => $earnedScore,
            'total_points' => $totalPoints,
            'status' => $status,
            'passing_score' => $quiz->passing_score,
            'score_string' => $scoreString,
            'attempts_count' => $attemptsCount,
            'max_attempts' => 5,
            'detailed_results' => $detailedResults,
            'message' => $passed
                ? "Congratulations! You scored {$percentage}%."
                : "You scored {$percentage}%. The required passing score is {$quiz->passing_score}%."
        ]);
    }

    /**
     * Muktamadkan Penilaian Kuiz dan Kunci Percubaan Seterusnya
     */
    public function finalizeQuiz(Request $request)
    {
        $trs = trim($request->input('trs', ''));
        $empNo = trim($request->input('emp_no', ''));
        $quizId = $request->input('quiz_id');

        if (empty($trs) || empty($empNo) || empty($quizId)) {
            return response()->json(['success' => false, 'message' => 'Invalid request data.'], 400);
        }

        // 1. Tandakan semua percubaan untuk pekerja dan kuiz ini sebagai dimuktamadkan
        QuizAttempt::where('quiz_id', $quizId)
            ->where('emp_no', $empNo)
            ->update(['is_finalized' => true]);

        // 2. Dapatkan percubaan terbaik untuk diselaraskan ke HR_0027
        $bestAttempt = QuizAttempt::where('quiz_id', $quizId)
            ->where('emp_no', $empNo)
            ->orderBy('percentage', 'desc')
            ->first();

        if ($bestAttempt) {
            // Selaraskan ke HR_0027 menggunakan padanan toleran + upsert (tidak lagi gagal senyap
            // apabila baris peserta tiada atau berkunci dengan format TRS/EmpNo berbeza).
            self::syncQuizScoreToHr0027($trs, $empNo, $bestAttempt);

            // 3. Kemas kini rekod induk UserTraining TMS
            try {
                $session = \App\Models\Tms\TrainingSession::where('legacy_trs', $trs)->first();
                if ($session) {
                    $ut = \App\Models\Tms\UserTraining::where('session_id', $session->id)
                        ->where('emp_no', $empNo)
                        ->first();
                    if ($ut) {
                        $passed = $bestAttempt->status === 'PASSED' || $bestAttempt->percentage >= 80;
                        $ut->update([
                            'quiz_score'        => $bestAttempt->percentage,
                            'quiz_remarks'      => 'Online Quiz assessment PWA',
                            'overall_status'    => $passed ? 'PASSED' : 'FAILED',
                            'attendance_status' => 'ATTENDED',
                            'completion_date'   => Carbon::now(),
                        ]);
                    }
                }
            } catch (\Exception $eUt) {}
        }

        return response()->json([
            'success' => true,
            'message' => 'Your assessment has been finalized successfully.'
        ]);
    }

    /**
     * Resolusi Kuiz Menyeluruh untuk Sesi Latihan
     */
    private function findQuizForTraining($trs, $training = null)
    {
        $trs = trim($trs);
        if (!$training) {
            $training = LocalTraining::where('TRS', $trs)->first();
        }

        // 1. Padanan TRS langsung
        $quiz = Quiz::withCount('questions')->where('trs', $trs)->where('is_active', true)->first();
        if ($quiz) return $quiz;

        if ($training) {
            $tName = trim($training->TName ?? '');

            // 2. Padanan Tajuk tepat/sebahagian langsung
            if (!empty($tName)) {
                $quiz = Quiz::withCount('questions')->where('title', 'LIKE', '%' . $tName . '%')->where('is_active', true)->first();
                if ($quiz) return $quiz;
            }

            // 3. Cari TopicNo melalui padanan tajuk topik IN_0150A
            if (!empty($tName)) {
                $topicRow = DB::table('IN_0150A')->where(DB::raw('TRIM(Topic)'), $tName)->first();
                if (!$topicRow) {
                    $topicRow = DB::table('IN_0150A')->where('Topic', 'LIKE', '%' . $tName . '%')->first();
                }
                if ($topicRow) {
                    $topicNo = trim($topicRow->TopicNo);
                    $quiz = Quiz::withCount('questions')->where('trs', $topicNo)->where('is_active', true)->first();
                    if ($quiz) return $quiz;
                }
            }

            // 4. Padanan topik melalui IN_0150H + IN_0150A (memadankan kedua-dua OJTNo dan nama Topik)
            if (!empty($training->OJTNo) && !empty($tName)) {
                $ojtNo = trim($training->OJTNo);
                $mapping = DB::table('IN_0150A as a')
                    ->leftJoin('IN_0150H as h', 'a.TopicNo', '=', 'h.TopicNo')
                    ->where('h.OJTCodeNo', $ojtNo)
                    ->where(function($q) use ($tName) {
                        $q->where(DB::raw('TRIM(a.Topic)'), $tName)
                          ->orWhere('a.Topic', 'LIKE', '%' . $tName . '%');
                    })
                    ->select('a.TopicNo', 'a.Topic')
                    ->first();
                if ($mapping) {
                    $topicNo = trim($mapping->TopicNo);
                    $quiz = Quiz::withCount('questions')->where('trs', $topicNo)->where('is_active', true)->first();
                    if ($quiz) return $quiz;
                }
            }
        }

        return null;
    }
}
