<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateAineduTrainers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ainedu:update-trainers {--dry-run : Preview updates without saving}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update AINEDU imported training records with their designated primary trainers in HR_0020';

    /**
     * Master mapping: TopicNo/Keywords => Designated Trainer
     */
    public static function getTrainerMapping(): array
    {
        return [
            // GMP Awareness - Confirmed by User from AINEdu Course Builder (Ahmad Fahmi Bin Ruzaidi / QAS)
            'TR0205' => [
                'trainer' => '26002@AHMAD FAHMI BIN RUZAIDI',
                'title_like' => '%Good Manufacturing Practice%',
            ],
            // Ain Medicare Product
            'TR0002' => [
                'trainer' => '17015@MEGAT NADZMI AIZUDDIN BIN MEGAT KHAS',
                'title_like' => '%Ain Medicare Product%',
            ],
            // Halal Management System
            'TR0629' => [
                'trainer' => '15010@NUR RAIHAN BINTI ROSLI',
                'title_like' => '%Halal%',
            ],
            // ISO 9001 Quality Management System
            'TR1288' => [
                'trainer' => '05103@NOOR HASHAHIDA BINTI AWANG',
                'title_like' => '%ISO 9001%',
            ],
            // ISO 13485 Medical Devices
            'TR0021' => [
                'trainer' => '18086@AMIRAH BINTI AZMI',
                'title_like' => '%13485%',
            ],
            // Basic Microbiology & Contamination Control
            'TR0020' => [
                'trainer' => '11041@NURUL AZMIRA BINTI ABDUL RAHMAN',
                'title_like' => '%Microbiology%',
            ],
            // Occupational Safety and Health (OSH)
            'TR0213' => [
                'trainer' => '14036@ZULKIFLI BIN ISMAIL',
                'title_like' => '%Occupational Safety%',
            ],
            // Behavioural GMP and Data Integrity
            'TR3395' => [
                'trainer' => '17126@KHAIRUL HAZWAN BIN MAHARANI',
                'title_like' => '%Data Integrity%',
            ],
            // Environmental Management System (ISO 14001)
            'TR0059' => [
                'trainer' => '16107@HANIS ALYANI BINTI HISHAM',
                'title_like' => '%14001%',
            ],
            // External / Specialized AINEDU Modules
            'AMMI_WEBINAR' => [
                'trainer' => 'MR. THIERRY WAGNER',
                'title_like' => '%Sterile Medical Packaging%',
            ],
            'SARTORIUS_WEIGHING' => [
                'trainer' => 'MR. REUBEN (SARTORIUS)',
                'title_like' => '%Good Weighing Practice%',
            ],
            'ETIQUETTE' => [
                'trainer' => '24080@NUR AKMALINA BINTI ZULKAMERI',
                'title_like' => '%Business Etiquette%',
            ],
            'GSP_2' => [
                'trainer' => '19060@NORFADHILAH BINTI MOHAMAD ABDUL SARIF',
                'title_like' => '%Good Submission Practice%',
            ],
            'PEMAKANAN' => [
                'trainer' => 'ANIS NAJWA BINTI CHE SAMSUZUKI',
                'title_like' => '%Pemakanan Sihat%',
            ],
        ];
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $mapping = static::getTrainerMapping();

        $this->info("=================================================================");
        $this->info(" AINEDU TRAINER REASSIGNMENT UTILITY (HR_0020)");
        $this->info($isDryRun ? " Mode: PREVIEW / DRY RUN (No database changes will be committed)" : " Mode: LIVE EXECUTION");
        $this->info("=================================================================\n");

        $tableReport = [];

        foreach ($mapping as $key => $cfg) {
            $trainer = $cfg['trainer'];
            $titlePattern = $cfg['title_like'];

            // 1. Check SQL Server (sqlsrv.HR_0020)
            $sqlQuery = DB::connection('sqlsrv')->table('HR_0020')
                ->where('Trainer', 'AINEDU E-LEARNING')
                ->where('Title', 'LIKE', $titlePattern);

            if (str_starts_with($key, 'TR')) {
                $sqlQuery->where(function($q) use ($key) {
                    $q->where(DB::raw('RTRIM(TopicNo)'), $key)
                      ->orWhere('TopicNo', 'AINEDU');
                });
            }

            $sqlCount = (clone $sqlQuery)->count();

            // 2. Check MySQL (mysql.HR_0020)
            $myQuery = DB::connection('mysql')->table('HR_0020')
                ->where('Trainer', 'AINEDU E-LEARNING')
                ->where('Title', 'LIKE', $titlePattern);

            if (str_starts_with($key, 'TR')) {
                $myQuery->where(function($q) use ($key) {
                    $q->where(DB::raw('TRIM(TopicNo)'), $key)
                      ->orWhere('TopicNo', 'AINEDU');
                });
            }

            $myCount = (clone $myQuery)->count();

            $tableReport[] = [
                'Course Key'     => $key,
                'Pattern'        => $titlePattern,
                'New Trainer'    => $trainer,
                'SQLSRV Matches' => number_format($sqlCount),
                'MySQL Matches'  => number_format($myCount),
            ];

            if (!$isDryRun) {
                // Apply update to SQL Server
                if ($sqlCount > 0) {
                    $sqlQuery->update(['Trainer' => $trainer]);
                }
                // Apply update to MySQL Mirror
                if ($myCount > 0) {
                    $myQuery->update(['Trainer' => $trainer]);
                }
            }
        }

        $this->table(['Course Key', 'Pattern', 'New Trainer', 'SQLSRV Matches', 'MySQL Matches'], $tableReport);

        if ($isDryRun) {
            $this->warn("\n✔ Dry-run completed. Re-run without --dry-run to commit updates to SQL Server and MySQL.\n");
        } else {
            $this->info("\n✔ Successfully updated all matching AINEDU records with their assigned trainers!\n");
        }

        return 0;
    }
}
