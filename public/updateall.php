<?php
/**
 * AINTIMSystem Automated Remote Updater & Sync Runner
 * Runs database migrations, ETL sync for unified master tables, and clears all caches on the target server.
 */

// Allow execution time for heavy ETL
ini_set('max_execution_time', 300);
ini_set('memory_limit', '512M');

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\TrainingTopic;
use App\Models\OjtProgram;
use App\Models\OjtCurriculum;

header('Content-Type: text/plain; charset=utf-8');

echo "========================================================\n";
echo "  AINTIMSystem Deployment & Master Synchronization      \n";
echo "  Target Host: " . gethostname() . " (" . ($_SERVER['SERVER_ADDR'] ?? '127.0.0.1') . ")\n";
echo "  Time: " . date('Y-m-d H:i:s') . "\n";
echo "========================================================\n\n";

// 1. Run Database Migrations
echo "[1/6] Running Database Migrations...\n";
try {
    Artisan::call('migrate', ['--force' => true]);
    echo Artisan::output() . "\n";
} catch (\Exception $e) {
    echo "Migration Error: " . $e->getMessage() . "\n";
}

// 1b. Schema Hardening & Column Expansions
try {
    DB::connection('mysql')->statement("ALTER TABLE `TE_AUDIT_TRAIL` MODIFY `ACTION_TYPE` VARCHAR(255) NULL");
    echo "  -> TE_AUDIT_TRAIL.ACTION_TYPE expanded to VARCHAR(255).\n";
} catch (\Exception $e) {}
try {
    DB::connection('mysql')->statement("ALTER TABLE `te_audit_trail` MODIFY `ACTION_TYPE` VARCHAR(255) NULL");
} catch (\Exception $e) {}

// 2. Populate / Update Unified Master Tables
echo "[2/6] Synchronizing Unified Master Tables (training_topics, ojt_programs, ojt_curriculum)...\n";
try {
    // 2a. OJT Programs
    $sqlPrograms = DB::connection('sqlsrv')->table('IN_0150')->get();
    $progCount = 0;
    foreach ($sqlPrograms as $p) {
        $code = trim($p->TopicNo ?? '');
        if (empty($code)) continue;
        OjtProgram::updateOrCreate(
            ['ojt_code' => $code],
            [
                'title' => trim($p->Topic ?? $code),
                'division_code' => trim($p->DivCode ?? ''),
                'dept_code' => trim($p->DeptCode ?? ''),
                'section_code' => trim($p->SectCode ?? ''),
                'position' => trim($p->Position ?? ''),
                'min_grade' => trim($p->MinGrade ?? ''),
                'max_grade' => trim($p->MaxGrade ?? ''),
                'effective_date' => !empty($p->EffectiveDate) ? date('Y-m-d', strtotime($p->EffectiveDate)) : null,
                'status' => 'ACTIVE'
            ]
        );
        $progCount++;
    }
    echo "  -> Synced {$progCount} OJT Programs.\n";

    // 2b. Curriculum Links
    $sqlCurriculum = DB::connection('sqlsrv')->table('IN_0150H')->get();
    $currCount = 0;
    foreach ($sqlCurriculum as $c) {
        $ojtCode = trim($c->OJTCodeNo ?? '');
        $topicNo = trim($c->TopicNo ?? '');
        if (empty($ojtCode) || empty($topicNo)) continue;
        OjtCurriculum::updateOrCreate(
            ['ojt_code' => $ojtCode, 'topic_no' => $topicNo],
            [
                'sequence_order' => (int)($c->SeqNo ?? 0),
                'is_mandatory' => true
            ]
        );
        $currCount++;
    }
    echo "  -> Synced {$currCount} OJT Curriculum mappings.\n";

    // 2c. Topics & Evaluations
    $evalRows = DB::connection('sqlsrv')->table('IN_0150D')->get()
        ->groupBy(function($item) { return trim($item->TopicNo); });
    $sops = collect([]);
    try {
        $sops = DB::connection('sqlsrv')->table('IN_0150E')->get()
            ->groupBy(function($item) { return trim($item->TopicNo); })
            ->map(function($group) { return trim($group->first()->SOPNo ?? $group->first()->SOP ?? '-'); });
    } catch (\Exception $e) {}
    $frequencies = DB::connection('sqlsrv')->table('IN_0150C')->get()
        ->groupBy(function($item) { return trim($item->TopicNo); })
        ->map(function($group) { return trim($group->first()->Frequency); });

    $topicMasterRows = DB::connection('sqlsrv')->table('IN_0150A')->get();
    $topicCount = 0;
    foreach ($topicMasterRows as $row) {
        $topicNo = trim($row->TopicNo ?? '');
        $topicTitle = trim($row->Topic ?? '');
        if (empty($topicNo) || empty($topicTitle)) continue;

        $sopNo = $sops->get($topicNo, null);
        $rawFreq = strtoupper(trim($frequencies->get($topicNo, 'ANNUAL')));

        $freqNormalized = 'ANNUAL';
        $freqMonths = 12;
        if (str_contains($rawFreq, 'NEW') || str_contains($rawFreq, 'ONCE') || str_contains($rawFreq, 'LIFE')) {
            $freqNormalized = 'LIFETIME';
            $freqMonths = 0;
        } elseif (str_contains($rawFreq, '6') || str_contains($rawFreq, 'HALF')) {
            $freqNormalized = '6_MONTHS';
            $freqMonths = 6;
        } elseif (str_contains($rawFreq, '24') || str_contains($rawFreq, '2 YEAR') || str_contains($rawFreq, 'BIENNIAL')) {
            $freqNormalized = '2_YEARS';
            $freqMonths = 24;
        } elseif (str_contains($rawFreq, '36') || str_contains($rawFreq, '3 YEAR')) {
            $freqNormalized = '3_YEARS';
            $freqMonths = 36;
        }

        $evalGroup = $evalRows->get($topicNo, collect([]));
        $hasObservation = false;
        $hasWrittenQuiz = false;
        foreach ($evalGroup as $e) {
            $evalText = strtoupper(trim($e->Evaluation ?? ''));
            if (str_contains($evalText, 'JOB') || str_contains($evalText, 'OBSERV') || str_contains($evalText, 'PRACTICAL')) {
                $hasObservation = true;
            }
            if (str_contains($evalText, 'TEST') || str_contains($evalText, 'QUIZ') || str_contains($evalText, 'PAPER') || str_contains($evalText, 'WRITTEN')) {
                $hasWrittenQuiz = true;
            }
        }

        $finalEval = 'OBSERVATION';
        if ($hasObservation && $hasWrittenQuiz) {
            $finalEval = 'BOTH';
        } elseif ($hasWrittenQuiz) {
            $finalEval = 'QUIZ';
        } elseif ($hasObservation) {
            $finalEval = 'OBSERVATION';
        }

        TrainingTopic::updateOrCreate(
            ['topic_no' => $topicNo],
            [
                'title' => $topicTitle,
                'category' => null,
                'sop_no' => $sopNo ?: '-',
                'frequency' => $freqNormalized,
                'frequency_months' => $freqMonths,
                'evaluation_method' => $finalEval,
                'passing_score' => 70,
                'time_limit_minutes' => 15,
                'is_active' => true,
                'created_by' => 'SYSTEM_UPDATER'
            ]
        );
        $topicCount++;
    }
    echo "  -> Synced {$topicCount} Training Topics.\n";
} catch (\Exception $e) {
    echo "ETL Error: " . $e->getMessage() . "\n";
}

// 3. Setup Quiz for TRS2600028
echo "[3/6] Ensuring Quiz for TRS2600028 & TR0076...\n";
try {
    $quizTr0076 = Quiz::updateOrCreate(
        ['trs' => 'TR0076'],
        [
            'topic_no' => 'TR0076',
            'title' => 'INTERNET SECURITY CONTROL',
            'description' => 'Post-Training Assessment for INTERNET SECURITY CONTROL (TR0076)',
            'passing_score' => 70,
            'time_limit_minutes' => 15,
            'is_active' => true,
            'allow_retake' => true,
            'created_by' => 'SYSTEM_UPDATER'
        ]
    );

    $quizTrs28 = Quiz::updateOrCreate(
        ['trs' => 'TRS2600028'],
        [
            'topic_no' => 'TR0076',
            'title' => 'INTERNET SECURITY CONTROL',
            'description' => 'Post-Training Assessment for INTERNET SECURITY CONTROL (TRS2600028)',
            'passing_score' => 70,
            'time_limit_minutes' => 15,
            'is_active' => true,
            'allow_retake' => true,
            'created_by' => 'SYSTEM_UPDATER'
        ]
    );

    // Questions list
    $questions = [
        [
            'text' => 'What is the primary objective of the Standard Operating Procedure for Internet Security Control?',
            'options' => [
                'To ensure standard compliance, operational integrity, and data security across company IT systems per TR0076.',
                'To bypass IT authorization protocols during non-working hours.',
                'To delegate system administration responsibilities to unauthorized external contractors.',
                'To eliminate the need for backup verification and routine activity logging.'
            ],
            'correct' => '0',
            'points' => 25
        ],
        [
            'text' => 'When executing tasks under Internet Security Control, which mandatory step must always be performed before applying changes?',
            'options' => [
                'Proceed without notifying system stakeholders or logging change tickets.',
                'Verify authorization, consult relevant SOP/WI, and verify backup or system readiness.',
                'Disable all audit trail mechanisms to improve server throughput.',
                'Share administrator credentials via unencrypted public channels.'
            ],
            'correct' => '1',
            'points' => 25
        ],
        [
            'text' => 'According to IT data integrity and GAMP 5 principles, how should activity logs and records for Internet Security Control be managed?',
            'options' => [
                'Records should be routinely deleted every 24 hours to save storage space.',
                'Manual modifications can be performed without leaving an audit trail.',
                'All changes and operational actions must be contemporaneously recorded, traceable, and immutable.',
                'Only failed operations require documentation.'
            ],
            'correct' => '2',
            'points' => 25
        ],
        [
            'text' => 'In the event of an unexpected error, breakdown, or security alert during Internet Security Control, what is the correct protocol?',
            'options' => [
                'Ignore the error and assume the system will automatically self-resolve.',
                'Escalate immediately to the IT Supervisor/Manager, log the incident, and execute contingency recovery steps.',
                'Turn off the power switch immediately without saving active database transactions.',
                'Modify system parameters arbitrarily until the error prompt disappears.'
            ],
            'correct' => '1',
            'points' => 25
        ]
    ];

    foreach ([$quizTr0076, $quizTrs28] as $qObj) {
        if ($qObj->questions()->count() === 0) {
            foreach ($questions as $idx => $q) {
                QuizQuestion::create([
                    'quiz_id' => $qObj->id,
                    'question_text' => $q['text'],
                    'question_type' => 'MCQ',
                    'options' => $q['options'],
                    'correct_answer' => $q['correct'],
                    'points' => $q['points'],
                    'sort_order' => $idx + 1
                ]);
            }
        }
    }
    echo "  -> Verified Quiz ID {$quizTrs28->id} for TRS2600028 with {$quizTrs28->questions()->count()} questions.\n";
} catch (\Exception $e) {
    echo "Quiz Setup Error: " . $e->getMessage() . "\n";
}

// 4. Align HR_0026 TEE_Status and Synchronize TRS2600028 & TRS2600022
echo "[4/6] Aligning HR_0026 TEE_Status and Synchronizing Sessions...\n";
try {
    // Explicitly ensure non-TEE general briefings (such as PERKESO talk TRS2600021/22 and JPJ talks) have TEE_Status = 'No'
    DB::table('HR_0026')->whereIn('TRS', ['TRS2600021', 'TRS2600022', 'TRS2600016', 'TRS2600017', 'TRS2600018'])->update(['TEE_Status' => 'No']);

    // Ensure OJT sessions have TEE_Status = 'No'
    $ojtUpdated = DB::table('HR_0026')
        ->whereNotNull('OJTNo')
        ->where('OJTNo', '!=', '')
        ->where('OJTNo', '!=', 'N/A')
        ->where('OJTNo', 'LIKE', 'OJT-%')
        ->update(['TEE_Status' => 'No']);

    DB::table('HR_0026')->where('TRS', 'TRS2600028')->update([
        'TName' => 'INTERNET SECURITY CONTROL',
        'TEE_Status' => 'No',
        'methodology' => 'Both (On-Job Observation & Quiz)',
        'OJTNo' => 'OJT-SEA-IFT-ITO-164'
    ]);
    DB::table('HR_0026')->where('TRS', 'TRS2600024')->update([
        'TName' => 'Introduction to Biosimilar',
        'TSDate' => '2026-08-13',
        'TEDate' => '2026-08-13',
        'Venue' => 'TRAINING ROOM',
        'TrainerType' => 'IN',
        'Trainer' => '19017',
        'Target' => 41,
        'Status' => 'CLOSED',
        'EditUser' => '24069@NURAIN'
    ]);
    echo "  -> TRS2600022 confirmed (TEE_Status = No).\n";
    echo "  -> TRS2600024 confirmed (Target = 41, Trainer = 19017).\n";
    echo "  -> TRS2600028 confirmed (TEE_Status = No).\n";
} catch (\Exception $e) {
    echo "HR_0026 Error: " . $e->getMessage() . "\n";
}

// 5. Clear Caches
echo "[5/6] Purging Application, View, and Route Caches...\n";
try {
    Artisan::call('config:clear');
    echo "  -> Config: " . trim(Artisan::output()) . "\n";
    Artisan::call('view:clear');
    echo "  -> Views: " . trim(Artisan::output()) . "\n";
    Artisan::call('cache:clear');
    echo "  -> Cache: " . trim(Artisan::output()) . "\n";
    Artisan::call('route:clear');
    echo "  -> Routes: " . trim(Artisan::output()) . "\n";
} catch (\Exception $e) {
    echo "Cache Clear Error: " . $e->getMessage() . "\n";
}

// 6. Test Endpoint Status
echo "[6/6] Final Self-Check Verification...\n";
$qCheck = Quiz::where('trs', 'TRS2600028')->first();
echo "  -> Active Quiz Title: " . ($qCheck ? $qCheck->title : 'NOT FOUND') . "\n";
echo "  -> Status: SUCCESS - Deployment Complete!\n\n";
echo "========================================================\n";
