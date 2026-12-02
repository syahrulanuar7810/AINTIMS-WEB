<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\OjtChecklistTemplate;

class GenerateMockOjtAssessments extends Command
{
    protected $signature = 'ojt:generate-mock-assessments {--force : Overwrite existing quizzes and checklists}';
    protected $description = 'Generate realistic mock Electronic Quizzes (4 questions x 25 marks) and OJT Observation Criteria for IFT and AHR topics';

    public function handle()
    {
        $this->info('Starting Mock Assessment Generator for Divisions: IFT & AHR...');

        $force = $this->option('force');

        // 1. Ambil semua topik milik bahagian IFT dan AHR
        $topics = DB::table('in_0150a as a')
            ->leftJoin('in_0150b as b', 'a.TopicNo', '=', 'b.TopicNo')
            ->select('a.TopicNo', 'a.Topic', 'b.DivCode', 'b.DeptCode', 'b.SectCode')
            ->whereIn('b.DivCode', ['IFT', 'AHR'])
            ->distinct()
            ->get();

        $this->info("Found {$topics->count()} topic links in IFT and AHR.");

        // Kumpulkan secara unik mengikut TopicNo
        $uniqueTopics = [];
        foreach ($topics as $t) {
            $topicNo = trim($t->TopicNo);
            if (!isset($uniqueTopics[$topicNo])) {
                $uniqueTopics[$topicNo] = [
                    'topic_no' => $topicNo,
                    'title'    => trim($t->Topic),
                    'div'      => trim($t->DivCode),
                    'dept'     => trim($t->DeptCode),
                    'sect'     => trim($t->SectCode),
                ];
            }
        }

        $this->info("Unique Master Topics to process: " . count($uniqueTopics));

        $createdQuizzes = 0;
        $createdChecklists = 0;

        foreach ($uniqueTopics as $topicNo => $tData) {
            $title = $tData['title'];
            $div = $tData['div'];

            // 1. Jana / Kemas kini Kuiz untuk TopicNo
            $quiz = Quiz::where('trs', $topicNo)->orWhere('topic_no', $topicNo)->first();
            if (!$quiz || $force || $quiz->questions()->count() === 0) {
                if (!$quiz) {
                    $quiz = Quiz::create([
                        'trs'                => $topicNo,
                        'topic_no'           => $topicNo,
                        'title'              => $title,
                        'description'        => "Post-Training Assessment for {$title} ({$topicNo})",
                        'passing_score'      => 70,
                        'time_limit_minutes' => 15,
                        'is_active'          => true,
                        'allow_retake'       => true,
                        'created_by'         => 'SYSTEM_GENERATOR',
                    ]);
                } else {
                    $quiz->update([
                        'title'              => $title,
                        'passing_score'      => 70,
                        'time_limit_minutes' => 15,
                        'is_active'          => true,
                    ]);
                    $quiz->questions()->delete();
                }

                // Jana 4 Soalan Kontekstual (25 markah setiap satu)
                $questions = $this->buildQuestionsForTopic($topicNo, $title, $div);
                foreach ($questions as $idx => $q) {
                    QuizQuestion::create([
                        'quiz_id'        => $quiz->id,
                        'question_text'  => $q['question_text'],
                        'question_type'  => 'MCQ',
                        'options'        => $q['options'],
                        'correct_answer' => (string)$q['correct_answer'],
                        'points'         => 25,
                        'sort_order'     => $idx + 1,
                    ]);
                }
                $createdQuizzes++;
            }

            // 2. Jana / Kemas kini Senarai Semak Pemerhatian untuk TopicNo
            $existingChecklist = OjtChecklistTemplate::where('trs', $topicNo)->count();
            if ($existingChecklist === 0 || $force) {
                OjtChecklistTemplate::where('trs', $topicNo)->delete();
                $checklistItems = $this->buildChecklistForTopic($topicNo, $title, $div);
                foreach ($checklistItems as $idx => $item) {
                    OjtChecklistTemplate::create([
                        'trs'              => $topicNo,
                        'sort_order'       => $idx + 1,
                        'task_description' => $item['task_description'],
                        'criteria'         => $item['criteria'],
                    ]);
                }
                $createdChecklists++;
            }

            // 3. Segerakkan juga mana-mana sesi aktif HR_0026 yang dipautkan ke topik ini
            $sessions = DB::table('hr_0026')
                ->where('TName', $title)
                ->get();

            foreach ($sessions as $s) {
                $trs = trim($s->TRS);
                if (empty($trs)) continue;

                // Segerakkan Kuiz ke TRS
                $sessionQuiz = Quiz::where('trs', $trs)->first();
                if (!$sessionQuiz || $force || $sessionQuiz->questions()->count() === 0) {
                    if (!$sessionQuiz) {
                        $sessionQuiz = Quiz::create([
                            'trs'                => $trs,
                            'topic_no'           => $topicNo,
                            'title'              => $title,
                            'description'        => "Assessment Quiz for Training Session {$trs} - {$title}",
                            'passing_score'      => 70,
                            'time_limit_minutes' => 15,
                            'is_active'          => true,
                            'allow_retake'       => true,
                            'created_by'         => 'SYSTEM_GENERATOR',
                        ]);
                    } else {
                        $sessionQuiz->update(['title' => $title, 'passing_score' => 70]);
                        $sessionQuiz->questions()->delete();
                    }

                    $questions = $this->buildQuestionsForTopic($topicNo, $title, $div);
                    foreach ($questions as $idx => $q) {
                        QuizQuestion::create([
                            'quiz_id'        => $sessionQuiz->id,
                            'question_text'  => $q['question_text'],
                            'question_type'  => 'MCQ',
                            'options'        => $q['options'],
                            'correct_answer' => (string)$q['correct_answer'],
                            'points'         => 25,
                            'sort_order'     => $idx + 1,
                        ]);
                    }
                }

                // Segerakkan Senarai Semak ke TRS
                $sessionChecklist = OjtChecklistTemplate::where('trs', $trs)->count();
                if ($sessionChecklist === 0 || $force) {
                    OjtChecklistTemplate::where('trs', $trs)->delete();
                    $checklistItems = $this->buildChecklistForTopic($topicNo, $title, $div);
                    foreach ($checklistItems as $idx => $item) {
                        OjtChecklistTemplate::create([
                            'trs'              => $trs,
                            'sort_order'       => $idx + 1,
                            'task_description' => $item['task_description'],
                            'criteria'         => $item['criteria'],
                        ]);
                    }
                }
            }
        }

        $this->info("Completed! Created/Updated Quizzes: {$createdQuizzes} topics, Observation Checklists: {$createdChecklists} topics.");
        return 0;
    }

    /**
     * Bina 4 soalan kontekstual berdasarkan Tajuk Topik dan Bahagian
     */
    private function buildQuestionsForTopic($topicNo, $title, $div)
    {
        $cleanTitle = ucwords(strtolower(trim($title)));
        $upperTitle = strtoupper(trim($title));

        if ($div === 'IFT') {
            return [
                [
                    'question_text' => "What is the primary objective of the Standard Operating Procedure for {$cleanTitle}?",
                    'options' => [
                        "To ensure standard compliance, operational integrity, and data security across company IT systems per {$topicNo}.",
                        "To bypass IT authorization protocols during non-working hours.",
                        "To delegate system administration responsibilities to unauthorized external contractors.",
                        "To eliminate the need for backup verification and routine activity logging."
                    ],
                    'correct_answer' => 0
                ],
                [
                    'question_text' => "When executing tasks under {$cleanTitle}, which mandatory step must always be performed before applying changes?",
                    'options' => [
                        "Proceed without notifying system stakeholders or logging change tickets.",
                        "Verify authorization, consult relevant SOP/WI, and verify backup or system readiness.",
                        "Disable all audit trail mechanisms to improve server throughput.",
                        "Share administrator credentials via unencrypted public channels."
                    ],
                    'correct_answer' => 1
                ],
                [
                    'question_text' => "According to IT data integrity and GAMP 5 principles, how should activity logs and records for {$cleanTitle} be managed?",
                    'options' => [
                        "Records should be routinely deleted every 24 hours to save storage space.",
                        "Manual modifications can be performed without leaving an audit trail.",
                        "All changes and operational actions must be contemporaneously recorded, traceable, and immutable.",
                        "Only failed operations require documentation."
                    ],
                    'correct_answer' => 2
                ],
                [
                    'question_text' => "In the event of an unexpected error, breakdown, or security alert during {$cleanTitle}, what is the correct protocol?",
                    'options' => [
                        "Ignore the error and assume the system will automatically self-resolve.",
                        "Escalate immediately to the IT Supervisor/Manager, log the incident, and execute contingency recovery steps.",
                        "Turn off the power switch immediately without saving active database transactions.",
                        "Modify system parameters arbitrarily until the error prompt disappears."
                    ],
                    'correct_answer' => 1
                ]
            ];
        } else {
            // Bahagian AHR
            return [
                [
                    'question_text' => "What is the key purpose of the company guideline/procedure regarding {$cleanTitle}?",
                    'options' => [
                        "To establish clear standard governance, employee compliance, and operational efficiency within the organization per {$topicNo}.",
                        "To eliminate standard supervisory oversight and departmental accountability.",
                        "To allow individual departments to create contradictory informal procedures.",
                        "To bypass HR documentation and personnel records verification."
                    ],
                    'correct_answer' => 0
                ],
                [
                    'question_text' => "Under {$cleanTitle}, what prerequisite action is required before initiating the standard process?",
                    'options' => [
                        "Ensure relevant forms, required approvals, and applicable SOPs/Work Instructions are verified and ready.",
                        "Execute the task immediately without reviewing employee records or safety guidelines.",
                        "Delegate the entire task to untrained visitors or external parties.",
                        "Discard previous verification records and checklists."
                    ],
                    'correct_answer' => 0
                ],
                [
                    'question_text' => "How must documentation, records, and evidence for {$cleanTitle} be handled for audit compliance?",
                    'options' => [
                        "Keep undocumented notes on personal scratch paper that can be discarded.",
                        "Store all records systematically with accurate dates, authorized signatures, and complete filing in accordance with company retention policy.",
                        "Only document cases where disciplinary or punitive action is taken.",
                        "Share confidential employee/administrative information publicly."
                    ],
                    'correct_answer' => 1
                ],
                [
                    'question_text' => "If an operational irregularity, non-compliance, or discrepancy is observed regarding {$cleanTitle}, what is the appropriate action?",
                    'options' => [
                        "Conceal the discrepancy from department management.",
                        "Blame other departments without conducting an internal review.",
                        "Report the incident immediately to the Head of Department / HR Executive and initiate corrective action.",
                        "Close the file without any verification or follow-up."
                    ],
                    'correct_answer' => 2
                ]
            ];
        }
    }

    /**
     * Bina 4 kriteria Senarai Semak Pemerhatian praktikal berdasarkan Tajuk Topik dan Bahagian
     */
    private function buildChecklistForTopic($topicNo, $title, $div)
    {
        $cleanTitle = ucwords(strtolower(trim($title)));

        if ($div === 'IFT') {
            return [
                [
                    'task_description' => "Consult SOP & verify authorization for {$cleanTitle}",
                    'criteria'         => "Employee consults relevant SOP/Work Instruction ({$topicNo}), verifies approval ticket, and confirms authorized scope prior to task commencement."
                ],
                [
                    'task_description' => "Verify system prerequisite state & backup readiness",
                    'criteria'         => "Environment checked, toolsets/access credentials verified, and active system backup or fallback state confirmed before making changes."
                ],
                [
                    'task_description' => "Execute operational steps in prescribed sequence",
                    'criteria'         => "Procedure for {$cleanTitle} executed accurately according to established IT guidelines without skipping mandatory parameters."
                ],
                [
                    'task_description' => "Post-execution verification, log entry & audit trail check",
                    'criteria'         => "System functionality verified, activity logged in maintenance/change log, audit trail confirmed, and supervisor notified upon completion."
                ]
            ];
        } else {
            return [
                [
                    'task_description' => "Review SOP & prepare necessary documentation for {$cleanTitle}",
                    'criteria'         => "Employee references SOP ({$topicNo}), prepares standard forms/documents/materials, and ensures proper departmental guidelines are followed."
                ],
                [
                    'task_description' => "Verify compliance with workplace safety & hygiene standards",
                    'criteria'         => "Required uniform/PPE, cleanroom gowning, or security verification checked and confirmed compliant with company policy."
                ],
                [
                    'task_description' => "Conduct standard process execution per guideline",
                    'criteria'         => "Standard operations for {$cleanTitle} executed systematically with attention to detail and zero procedural omissions."
                ],
                [
                    'task_description' => "Complete administrative records, filing & supervisor sign-off",
                    'criteria'         => "All verification records accurately filled out, authorized signatures obtained, documents filed in proper registers, and handover completed."
                ]
            ];
        }
    }
}
