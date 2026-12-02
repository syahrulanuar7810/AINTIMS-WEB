<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\UserTraining;
use App\Models\Tms\TeeEvaluation;
use Carbon\Carbon;

/**
 * Perintah TMS: tms:trigger-tee
 *
 * Mengimbas rekod latihan EXTERNAL_THIRD_PARTY yang telah selesai dan mencipta secara automatik
 * rekod TeeEvaluation bagi mana-mana pelatih yang telah LULUS dan BELUM mempunyai TEE dijadualkan.
 *
 * Logik mengikut Spesifikasi TMS §4.1:
 *  - Dijalankan setiap hari (melalui penjadual)
 *  - Mencari UserTraining di mana:
 *      • overall_status = PASSED
 *      • session.module.tee_required = true
 *      • tiada TeeEvaluation sedia ada
 *      • tarikh TEE sekurang-kurangnya enam bulan selepas completion_date
 *
 * Emel penyelia diselesaikan daripada SY_0100 / jadual cermin tempatan.
 *
 * Jadual: setiap hari pada 07:00
 */
class TriggerTeeEvaluation extends Command
{
    protected $signature = 'tms:trigger-tee
                            {--dry-run : Preview what would be created without saving}
                            {--days-back=0 : Limit catch-up to N days after the trigger date; 0 catches up all}';

    protected $description = 'Auto-create TEE evaluation records for completed external training (TMS §4.1)';

    public function handle(): int
    {
        $isDryRun  = $this->option('dry-run');
        $daysBack  = (int) $this->option('days-back');
        $today     = Carbon::today();

        $this->info("[TMS] TriggerTeeEvaluation started — " . $today->toDateString()
            . ($isDryRun ? ' [DRY RUN]' : ''));

        // Muatkan semua UserTraining yang lulus yang memerlukan TEE dan belum mempunyainya
        $userTrainings = UserTraining::with(['session.module'])
            ->where('overall_status', 'PASSED')
            ->whereNotNull('completion_date')
            ->whereDoesntHave('teeEvaluation')
            ->whereHas('session.module', fn($q) => $q->where('tee_required', true))
            ->get();

        if ($userTrainings->isEmpty()) {
            $this->info('[TMS] No eligible completed trainings found.');
            return self::SUCCESS;
        }

        $this->info("[TMS] Found {$userTrainings->count()} candidate(s). Checking TEE trigger dates...");

        $bar      = $this->output->createProgressBar($userTrainings->count());
        $created  = 0;
        $skipped  = 0;
        $failed   = 0;

        foreach ($userTrainings as $ut) {
            $module          = $ut->session?->module;
            $teeDueDays      = max(0, (int) ($module?->tee_due_days ?? 0));
            $completionDate  = Carbon::parse($ut->completion_date)->startOfDay();
            $minimumDueDate  = $completionDate->copy()->addMonthsNoOverflow(6);
            $configuredDueDate = $completionDate->copy()->addDays($teeDueDays);
            $dueDate = $configuredDueDate->greaterThan($minimumDueDate) ? $configuredDueDate : $minimumDueDate;

            $triggerDate = $dueDate->copy()->subDays(14);
            if ($triggerDate->greaterThan($today) || ($daysBack > 0 && $triggerDate->lessThan($today->copy()->subDays($daysBack)))) {
                $skipped++;
                $bar->advance();
                continue;
            }

            // Selesaikan penyelia daripada HR_0027 / rekod peserta legasi
            $supervisor = $this->resolveSupervisor($ut);

            if (!$supervisor) {
                $this->newLine();
                $this->warn("[TMS] No supervisor found for EmpNo={$ut->emp_no} TRS={$ut->legacy_trs} — skipped.");
                $failed++;
                $bar->advance();
                continue;
            }

            if (!$isDryRun) {
                DB::beginTransaction();
                try {
                    $tee = TeeEvaluation::create([
                        'user_training_id'  => $ut->id,
                        'supervisor_emp_no' => $supervisor['emp_no'],
                        'supervisor_name'   => $supervisor['name'],
                        'supervisor_email'  => $supervisor['email'],
                        'due_date'          => $dueDate,
                        'status'            => 'PENDING',
                        'reminders_sent'    => 0,
                    ]);

                    DB::commit();
                    $created++;
                    Log::info("[TMS] TEE created: id={$tee->id}, EmpNo={$ut->emp_no}, due={$dueDate->toDateString()}, supervisor={$supervisor['emp_no']}");

                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->newLine();
                    $this->error("[TMS] Failed to create TEE for EmpNo={$ut->emp_no}: " . $e->getMessage());
                    Log::error("[TMS] TriggerTeeEvaluation failed for EmpNo={$ut->emp_no}: " . $e->getMessage());
                    $failed++;
                }
            } else {
                $this->newLine();
                $this->line("  [DRY RUN] Would create TEE for EmpNo={$ut->emp_no}, "
                    . "due={$dueDate->toDateString()}, supervisor={$supervisor['emp_no']}");
                $created++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $verb = $isDryRun ? 'would be created' : 'created';
        $this->info("[TMS] Done. TEEs {$verb}: {$created}. Skipped (window mismatch): {$skipped}. Failed: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Selesaikan penyelia langsung bagi seorang pelatih.
     * Penyelia mesti dikenal pasti daripada rekod pekerja SY_0100.
     */
    private function resolveSupervisor(UserTraining $ut): ?array
    {
        try {
            // Cuba dapatkan penyelia langsung daripada SY_0100 (induk HR)
            $emp = DB::connection('sqlsrv')->table('SY_0100')
                ->where('EmpNo', trim($ut->emp_no))
                ->select(['EmpNo', 'EmpName', 'DirectSupervisor', 'DirectSupervisorEmail'])
                ->first();

            if ($emp && $emp->DirectSupervisor) {
                $supEmp = DB::connection('sqlsrv')->table('SY_0100')
                    ->where('EmpNo', trim($emp->DirectSupervisor))
                    ->first();
                return [
                    'emp_no' => trim($emp->DirectSupervisor),
                    'name'   => $supEmp ? trim($supEmp->EmpName) : trim($emp->DirectSupervisor),
                    'email'  => $emp->DirectSupervisorEmail ?? ($supEmp->Email ?? null),
                ];
            }
        } catch (\Exception $e) {
            Log::warning("[TMS] SQLSRV supervisor lookup failed for {$ut->emp_no}: " . $e->getMessage());
        }

        return null;
    }
}
