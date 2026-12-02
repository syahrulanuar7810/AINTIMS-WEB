<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\TeeEvaluation;
use Carbon\Carbon;

/**
 * Arahan TMS: tms:mark-tee-overdue
 *
 * Mengimbas rekod TEE berstatus PENDING yang mana tarikh akhirnya (due_date) telah berlalu hari ini
 * dan menandakannya sebagai OVERDUE. Dijalankan setiap hari selepas arahan peringatan.
 *
 * Mengikut Spesifikasi TMS §4.3:
 *  - Sesuatu TEE dikira OVERDUE jika: status=PENDING DAN due_date < hari ini
 *  - Menjana log ringkasan dan (secara pilihan) memaklumkan pasukan TnD
 *
 * Jadual: Setiap hari pada jam 08:30 (selepas SendTeeReminders pada 08:00)
 */
class MarkTeeOverdue extends Command
{
    protected $signature = 'tms:mark-tee-overdue
                            {--dry-run : Preview without changing status}';

    protected $description = 'Mark past-due pending TEE evaluations as OVERDUE (TMS §4.3)';

    public function handle(): int
    {
        $isDryRun = $this->option('dry-run');
        $today    = Carbon::today();

        $this->info("[TMS] MarkTeeOverdue started — " . $today->toDateString()
            . ($isDryRun ? ' [DRY RUN]' : ''));

        $overdue = TeeEvaluation::where('status', 'PENDING')
            ->where('due_date', '<', $today->toDateString())
            ->with(['userTraining.session.module'])
            ->get();

        if ($overdue->isEmpty()) {
            $this->info('[TMS] No overdue TEEs found. All good.');
            return self::SUCCESS;
        }

        $this->info("[TMS] Found {$overdue->count()} overdue TEE(s).");

        $table = [];
        $marked = 0;

        foreach ($overdue as $tee) {
            $daysPast = Carbon::parse($tee->due_date)->diffInDays($today);
            $module   = $tee->userTraining?->session?->module;

            $table[] = [
                $tee->id,
                $tee->userTraining?->emp_no ?? '—',
                $module?->title ?? '—',
                $tee->due_date->format('d M Y'),
                "{$daysPast} day(s)",
                $tee->supervisor_name ?? $tee->supervisor_emp_no,
            ];

            if (!$isDryRun) {
                $tee->update(['status' => 'OVERDUE']);
                Log::warning("[TMS] TEE marked OVERDUE: tee_id={$tee->id}, emp={$tee->userTraining?->emp_no}, days_past={$daysPast}");
            }

            $marked++;
        }

        $this->table(
            ['TEE ID', 'Employee', 'Module', 'Was Due', 'Overdue By', 'Supervisor'],
            $table
        );

        if (!$isDryRun) {
            $this->info("[TMS] Done. {$marked} TEE(s) marked as OVERDUE.");
            Log::info("[TMS] MarkTeeOverdue run: {$marked} records marked OVERDUE on " . $today->toDateString());
        } else {
            $this->info("[TMS] [DRY RUN] {$marked} TEE(s) would be marked OVERDUE.");
        }

        return self::SUCCESS;
    }
}
