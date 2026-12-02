<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Tms\TrainingModule;
use App\Models\Tms\TrainingSession;
use App\Models\Tms\UserTraining;
use Carbon\Carbon;

class MigrateLegacyToTms extends Command
{
    /**
     * Nama dan tandatangan arahan konsol.
     *
     * @var string
     */
    protected $signature = 'tms:migrate-legacy {--fresh : Truncate TMS tables before migrating}';

    /**
     * Keterangan arahan konsol.
     *
     * @var string
     */
    protected $description = 'Migrate legacy HR_0026 (Sessions) and HR_0027 (Participants) data into new TMS relational tables.';

    /**
     * Laksanakan arahan konsol.
     */
    public function handle()
    {
        $this->info("=================================================");
        $this->info("    STARTING HISTORICAL TMS DATA MIGRATION      ");
        $this->info("=================================================");

        if ($this->option('fresh')) {
            $this->warn("Option --fresh detected. Truncating TMS tables...");
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            UserTraining::truncate();
            TrainingSession::truncate();
            TrainingModule::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            $this->info("TMS tables truncated.");
        }

        // Nyahaktifkan penyiap acara semasa migrasi bagi mengoptimumkan prestasi
        UserTraining::unsetEventDispatcher();
        TrainingSession::unsetEventDispatcher();

        // Langkah 1: Migrasi / Petakan Modul Latihan
        $this->info("\n[1/3] Migrating Training Modules from HR_0026...");
        $moduleMap = $this->migrateModules();
        $this->info("Modules processing complete. Total modules mapped: " . count($moduleMap));

        // Langkah 2: Migrasi Sesi Latihan
        $this->info("\n[2/3] Migrating Training Sessions from HR_0026...");
        $sessionMap = $this->migrateSessions($moduleMap);
        $this->info("Sessions processing complete. Total sessions mapped: " . count($sessionMap));

        // Langkah 3: Migrasi Rekod Peserta (Latihan Pengguna)
        $this->info("\n[3/3] Migrating User Training Records from HR_0027...");
        $userTrainingCount = $this->migrateUserTrainings($sessionMap);
        $this->info("User Trainings processing complete. Total participant records created/updated: {$userTrainingCount}");

        $this->newLine();
        $this->info("=================================================");
        $this->info("    TMS MIGRATION COMPLETED SUCCESSFULLY!        ");
        $this->info("=================================================");

        return Command::SUCCESS;
    }

    private function migrateModules(): array
    {
        $uniqueTitles = DB::table('HR_0026')
            ->select('TName', DB::raw('MAX(TrainerType) as sample_trainer_type'))
            ->whereNotNull('TName')
            ->where('TName', '!=', '')
            ->groupBy('TName')
            ->get();

        $bar = $this->output->createProgressBar($uniqueTitles->count());
        $bar->start();

        $moduleMap = [];
        $moduleIndex = 1;

        foreach ($uniqueTitles as $item) {
            $title = trim($item->TName);
            if (empty($title)) {
                $bar->advance();
                continue;
            }

            // Periksa sama ada modul telah wujud mengikut tajuk
            $module = TrainingModule::where('title', $title)->first();

            if (!$module) {
                $trainerType = strtoupper(trim($item->sample_trainer_type ?? ''));
                $isExternal = in_array($trainerType, ['EXTERNAL', 'EXT', 'E', 'THIRD PARTY']);
                $category = $isExternal ? 'EXTERNAL' : 'INTERNAL';
                $subType = $isExternal ? 'EXTERNAL_GENERAL' : 'OJT_QUIZ';

                // Penjanaan kod
                $codePrefix = $isExternal ? 'EXT' : 'INT';
                $code = sprintf("%s-%04d", $codePrefix, $moduleIndex++);

                // Semak semula keunikan kod
                while (TrainingModule::where('code', $code)->exists()) {
                    $code = sprintf("%s-%04d", $codePrefix, $moduleIndex++);
                }

                $module = TrainingModule::create([
                    'code'          => $code,
                    'title'         => $title,
                    'description'   => "Imported legacy training module: {$title}",
                    'category'      => $category,
                    'sub_type'      => $subType,
                    'passing_score' => 80.00,
                    'max_resits'    => 2,
                    'resit_window_days' => 5,
                    'tee_required'  => $isExternal,
                    'tee_due_days'  => 60,
                    'is_active'     => true,
                    'created_by'    => 'SYSTEM_MIGRATE',
                ]);
            }

            $moduleMap[$title] = $module->id;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        return $moduleMap;
    }

    private function migrateSessions(array $moduleMap): array
    {
        $legacySessions = DB::table('HR_0026')->get();

        $bar = $this->output->createProgressBar($legacySessions->count());
        $bar->start();

        $sessionMap = [];

        foreach ($legacySessions as $row) {
            $trs = trim($row->TRS);
            if (empty($trs)) {
                $bar->advance();
                continue;
            }

            $title = trim($row->TName ?? 'Untitled Session');
            $moduleId = $moduleMap[$title] ?? null;

            if (!$moduleId) {
                // Cipta modul sandaran lalai
                $fallbackModule = TrainingModule::firstOrCreate(
                    ['title' => $title ?: "Legacy Training {$trs}"],
                    [
                        'code' => 'LEG-' . strtoupper(Str::random(6)),
                        'category' => 'INTERNAL',
                        'sub_type' => 'OJT_QUIZ',
                        'created_by' => 'SYSTEM_MIGRATE',
                    ]
                );
                $moduleId = $fallbackModule->id;
            }

            // Petakan Status
            $rawStatus = strtoupper(trim($row->Status ?? 'O'));
            $statusMap = [
                'O' => 'PLANNED',
                'OPEN' => 'PLANNED',
                'C' => 'COMPLETED',
                'COMPLETED' => 'COMPLETED',
                'X' => 'CANCELLED',
                'CANCELLED' => 'CANCELLED',
                'P' => 'POSTPONED',
                'POSTPONED' => 'POSTPONED',
            ];
            $status = $statusMap[$rawStatus] ?? 'PLANNED';

            // Menghurai tarikh & masa dengan selamat
            $startDate = $this->parseDate($row->TSDate) ?: Carbon::now()->toDateString();
            $endDate   = $this->parseDate($row->TEDate) ?: $startDate;

            $startTime = !empty($row->TSTime) ? trim($row->TSTime) : '08:00:00';
            $endTime   = !empty($row->TETime) ? trim($row->TETime) : '17:00:00';

            // Pengendalian maklumat pelatih
            $rawTrainer = !empty($row->Trainer) ? trim($row->Trainer) : null;
            $trainerEmpNo = null;
            $externalProvider = null;

            if ($rawTrainer) {
                if (strlen($rawTrainer) <= 30 && (preg_match('/^[A-Za-z0-9_-]+$/', $rawTrainer) || strlen($rawTrainer) <= 10)) {
                    $trainerEmpNo = $rawTrainer;
                } else {
                    $trainerEmpNo = substr($rawTrainer, 0, 30);
                    $externalProvider = substr($rawTrainer, 0, 150);
                }
            }

            $session = TrainingSession::updateOrCreate(
                ['legacy_trs' => $trs],
                [
                    'module_id'              => $moduleId,
                    'trainer_emp_no'         => $trainerEmpNo,
                    'trainer_type'           => !empty($row->TrainerType) ? (str_contains(strtoupper($row->TrainerType), 'EXT') ? 'EXTERNAL' : 'INTERNAL') : 'INTERNAL',
                    'external_provider_name' => $externalProvider,
                    'location'               => !empty($row->Venue) ? substr(trim($row->Venue), 0, 150) : 'N/A',
                    'start_date'             => $startDate,
                    'end_date'               => $endDate,
                    'start_time'             => $startTime,
                    'end_time'               => $endTime,
                    'target_pax'             => (int)($row->Target ?? 0),
                    'registered_pax'         => (int)($row->Register ?? 0),
                    'actual_pax'             => (int)($row->Actual ?? 0),
                    'status'                 => $status,
                    'trainer_fee'            => $row->TrainerFee ?? null,
                    'budget_category'        => !empty($row->BudgetCategory) ? substr(trim($row->BudgetCategory), 0, 50) : null,
                    'cancel_reason'          => !empty($row->CancelReason) ? substr(trim($row->CancelReason), 0, 255) : null,
                    'postponed_date'         => $this->parseDate($row->PostponedDate ?? null),
                    'created_by'             => !empty($row->AddUser) ? substr(trim($row->AddUser), 0, 30) : 'SYSTEM_MIGRATE',
                    'updated_by'             => !empty($row->EditUser) ? substr(trim($row->EditUser), 0, 30) : null,
                ]
            );

            $sessionMap[$trs] = $session->id;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        return $sessionMap;
    }

    private function migrateUserTrainings(array $sessionMap): int
    {
        $count = 0;

        DB::table('HR_0027')->orderBy('TRS')->chunk(500, function ($participants) use ($sessionMap, &$count) {
            foreach ($participants as $row) {
                $trs = trim($row->TRS ?? '');
                $empNo = substr(trim($row->EmpNo ?? ''), 0, 30);

                if (empty($trs) || empty($empNo)) {
                    continue;
                }

                $sessionId = $sessionMap[$trs] ?? null;

                if (!$sessionId) {
                    // Cuba cari sesi mengikut legacy_trs dalam pangkalan data secara langsung
                    $sessionId = DB::table('tms_training_sessions')->where('legacy_trs', $trs)->value('id');
                }

                if (!$sessionId) {
                    continue; // Langkau jika sesi benar-benar tidak dapat diselesaikan
                }

                $attended = ((int)($row->attended ?? 0) === 1) ? 'ATTENDED' : 'PENDING';

                $rawStatus = strtoupper(trim($row->Status ?? 'P'));
                $statusMap = [
                    'C' => 'PASSED',
                    'F' => 'FAILED',
                    'R' => 'RE_SIT_REQUIRED',
                    'I' => 'INCOMPLETE',
                    'P' => 'IN_PROGRESS',
                ];
                $overallStatus = $statusMap[$rawStatus] ?? 'IN_PROGRESS';

                UserTraining::updateOrCreate(
                    [
                        'session_id' => $sessionId,
                        'emp_no'     => $empNo,
                    ],
                    [
                        'legacy_trs'           => $trs,
                        'attendance_status'    => $attended,
                        'overall_status'       => $overallStatus,
                        'quiz_score'           => $this->parseScore($row->quiz_score ?? null),
                        'quiz_remarks'         => $row->quiz_remarks ?? null,
                        'ojt_score'            => $this->parseScore($row->ojt_score ?? $row->OJT_Score ?? null),
                        'ojt_status'           => !empty($row->ojt_status ?? $row->OJT_Status) ? substr(trim($row->ojt_status ?? $row->OJT_Status), 0, 20) : null,
                        'ojt_remarks'          => $row->ojt_remarks ?? $row->OJT_Remarks ?? null,
                        'is_verified'          => (bool)($row->is_verified ?? false),
                        'verified_by'          => !empty($row->verified_by) ? substr(trim($row->verified_by), 0, 30) : null,
                        'verified_at'          => $this->parseDateTime($row->verified_at ?? null),
                        'verification_status'  => !empty($row->verification_status) ? substr(trim($row->verification_status), 0, 30) : null,
                        'verification_remarks' => $row->verification_remarks ?? null,
                        'trainer_rating'       => $this->parseScore($row->trainer_rating ?? null),
                        'training_rating'      => $this->parseScore($row->training_rating ?? null),
                        'notes'                => $row->Notes ?? null,
                        'registered_by'        => !empty($row->Registered) ? substr(trim($row->Registered), 0, 30) : 'SYSTEM_MIGRATE',
                    ]
                );

                $count++;
            }
        });

        return $count;
    }

    private function parseScore($val): ?float
    {
        if ($val === null || $val === '') return null;

        $str = trim((string)$val);
        if (is_numeric($str)) {
            return (float)$str;
        }

        // Cuba ekstrak peratusan cth. "100% (2/2)" -> 100
        if (preg_match('/(\d+(?:\.\d+)?)\s*%/', $str, $matches)) {
            return (float)$matches[1];
        }

        // Cuba ekstrak pecahan cth. "4/5" -> 80
        if (preg_match('/(\d+(?:\.\d+)?)\s*\/\s*(\d+(?:\.\d+)?)/', $str, $matches)) {
            $num = (float)$matches[1];
            $den = (float)$matches[2];
            return $den > 0 ? round(($num / $den) * 100, 2) : null;
        }

        // Cuba ekstrak digit awalan cth. "85 points" -> 85
        if (preg_match('/^(\d+(?:\.\d+)?)/', $str, $matches)) {
            return (float)$matches[1];
        }

        return null;
    }

    private function parseDate($val): ?string
    {
        if (empty($val)) return null;
        try {
            return Carbon::parse($val)->toDateString();
        } catch (\Exception $e) {
            return null;
        }
    }

    private function parseDateTime($val): ?string
    {
        if (empty($val)) return null;
        try {
            return Carbon::parse($val)->toDateTimeString();
        } catch (\Exception $e) {
            return null;
        }
    }
}
