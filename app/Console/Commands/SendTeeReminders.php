<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\TeeEvaluation;
use App\Mail\TmsTeReminderMail;
use Carbon\Carbon;

/**
 * Arahan TMS: tms:send-tee-reminders
 *
 * Menghantar e-mel peringatan kepada penyelia untuk penilaian TEE yang belum selesai.
 *
 * Mengikut Jadual Peringatan Spesifikasi TMS §4.2:
 *  • 14 hari sebelum tamat tempoh → Peringatan pertama
 *  • 7  hari sebelum tamat tempoh → Peringatan kedua
 *  • 3  hari sebelum tamat tempoh → Peringatan ketiga (segera)
 *  • Pada tarikh tamat tempoh     → Amaran akhir
 *
 * Menjejaki kiraan reminders_sent bagi mengelakkan spam.
 * Hanya menghantar jika e-mel penyelia wujud dalam rekod.
 *
 * Jadual: Setiap hari pada jam 08:00 (selepas TriggerTeeEvaluation pada 07:00)
 */
class SendTeeReminders extends Command
{
    protected $signature = 'tms:send-tee-reminders
                            {--dry-run : Preview emails without sending}
                            {--force-all : Send to ALL pending regardless of window (for testing)}';

    protected $description = 'Send staged TEE reminder emails to supervisors (TMS §4.2)';

    /** Tetingkap peringatan: hari-sebelum-tamat-tempoh => label */
    private const REMINDER_WINDOWS = [
        14 => ['label' => 'First Reminder',  'urgent' => false],
        7  => ['label' => 'Second Reminder', 'urgent' => false],
        3  => ['label' => 'Urgent Reminder', 'urgent' => true],
        0  => ['label' => 'Final Warning',   'urgent' => true],
    ];

    public function handle(): int
    {
        $isDryRun  = $this->option('dry-run');
        $forceAll  = $this->option('force-all');
        $today     = Carbon::today();

        $this->info("[TMS] SendTeeReminders started — " . $today->toDateString()
            . ($isDryRun ? ' [DRY RUN]' : ''));

        $pending = TeeEvaluation::where('status', 'PENDING')
            ->whereNotNull('supervisor_email')
            ->whereNotNull('due_date')
            ->with(['userTraining.session.module'])
            ->get();

        if ($pending->isEmpty()) {
            $this->info('[TMS] No pending TEEs with supervisor email. Nothing to do.');
            return self::SUCCESS;
        }

        $this->info("[TMS] Found {$pending->count()} pending TEE(s).");

        $bar  = $this->output->createProgressBar($pending->count());
        $sent = 0;
        $skip = 0;

        foreach ($pending as $tee) {
            $dueDate     = Carbon::parse($tee->due_date);
            $daysUntilDue = (int) $today->diffInDays($dueDate, false);

            // Langkau jika sudah melepasi tarikh akhir (dikendalikan oleh MarkTeeOverdue)
            if ($daysUntilDue < 0 && !$forceAll) {
                $skip++;
                $bar->advance();
                continue;
            }

            // Tentukan sama ada hari ini adalah hari tetingkap peringatan
            $windowKey = null;
            foreach (self::REMINDER_WINDOWS as $daysBefore => $meta) {
                if ($daysUntilDue === $daysBefore || $forceAll) {
                    $windowKey = $daysBefore;
                    break;
                }
            }

            if ($windowKey === null) {
                $skip++;
                $bar->advance();
                continue;
            }

            $meta  = self::REMINDER_WINDOWS[$windowKey];
            $label = $meta['label'];

            // Jangan hantar semula tahap peringatan yang sama jika telah dihantar sebelumnya
            // reminders_sent: 0=tiada, 1=14-hari, 2=7-hari, 3=3-hari, 4=akhir
            $tier = count(self::REMINDER_WINDOWS) - array_search($windowKey, array_keys(self::REMINDER_WINDOWS)) - 1;
            // Petakan mengikut indeks:
            $tierMap = [14 => 1, 7 => 2, 3 => 3, 0 => 4];
            $thisTier = $tierMap[$windowKey];

            if ($tee->reminders_sent >= $thisTier && !$forceAll) {
                $skip++;
                $bar->advance();
                continue;
            }

            if (!$isDryRun) {
                try {
                    Mail::to($tee->supervisor_email)
                        ->queue(new TmsTeReminderMail($tee, $label, $meta['urgent'], $daysUntilDue));

                    $tee->update([
                        'reminders_sent'    => $thisTier,
                        'reminder_sent_at'  => now(),
                    ]);

                    $this->newLine();
                    $this->line("  ✉  [{$label}] Sent to {$tee->supervisor_email} — TEE #{$tee->id} due {$dueDate->toDateString()}");
                    Log::info("[TMS] TEE reminder sent: tee_id={$tee->id}, tier={$label}, to={$tee->supervisor_email}");
                    $sent++;

                } catch (\Exception $e) {
                    $this->newLine();
                    $this->error("  ✗  Failed to send to {$tee->supervisor_email}: " . $e->getMessage());
                    Log::error("[TMS] TEE reminder failed for tee_id={$tee->id}: " . $e->getMessage());
                }
            } else {
                $this->newLine();
                $this->line("  [DRY RUN] [{$label}] Would send to {$tee->supervisor_email} — TEE #{$tee->id} due {$dueDate->toDateString()} ({$daysUntilDue} days)");
                $sent++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $verb = $isDryRun ? 'would be sent' : 'sent';
        $this->info("[TMS] Done. Reminders {$verb}: {$sent}. Skipped: {$skip}.");

        return self::SUCCESS;
    }
}
