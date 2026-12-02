<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Evaluation;
use App\Mail\EvaluationReminder;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;

class SendEvaluationReminders extends Command
{
    /**
     * Nama dan tandatangan arahan konsol.
     *
     * @var string
     */
    protected $signature = 'evaluations:send-reminders';

    /**
     * Keterangan arahan konsol.
     *
     * @var string
     */
    protected $description = 'Automatically send evaluation requests to supervisors when the evaluation observation period (minimum 6 months) is due';

    /**
     * Laksanakan arahan konsol.
     */
    public function handle()
    {
        $today = Carbon::now()->format('Y-m-d');
        
        $this->info("Checking for evaluations due on: {$today}");

        // Cari penilaian di mana tarikh akhir adalah hari ini dan masih berstatus belum selesai
        // Kami juga mengambil rekod dari 3 hari lepas sekiranya penjadual terlepas larian
        $pendingEvaluations = Evaluation::where('status', 'To Evaluate')
            ->whereBetween('duedate', [Carbon::now()->subDays(3)->format('Y-m-d'), $today])
            ->get();

        if ($pendingEvaluations->isEmpty()) {
            $this->info('No evaluations due for reminder today.');
            return;
        }

        $bar = $this->output->createProgressBar($pendingEvaluations->count());

        foreach ($pendingEvaluations as $evaluation) {
            if ($evaluation->eemail) {
                try {
                    Mail::to($evaluation->eemail)->queue(new EvaluationReminder($evaluation));
                    $this->line("\nSent reminder for {$evaluation->refnum} to {$evaluation->eemail}");
                } catch (\Exception $e) {
                    $this->error("\nFailed to send reminder for {$evaluation->refnum}: " . $e->getMessage());
                }
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Evaluation reminders blast completed.');
    }
}
