<?php

namespace App\Observers\Tms;

use App\Models\Tms\TrainingSession;
use App\Models\LocalTraining;
use Illuminate\Support\Facades\Log;

/**
 * TrainingSessionObserver
 *
 * Memastikan HR_0026 legasi (LocalTraining) sentiasa diselaraskan setiap kali TrainingSession TMS
 * dicipta atau dikemaskini. Jadual legasi kekal boleh dibaca oleh semua paparan Blade
 * sedia ada tanpa sebarang perubahan padanya.
 *
 * STRATEGI:
 *  - Jadual TMS adalah Punca Kebenaran (Source of Truth) untuk penulisan baharu.
 *  - Pemerhati ini menulis KE BAWAH ke HR_0026 sebagai "salinan bayangan" (shadow copy).
 *  - Jika penulisan legasi gagal, kami log dan teruskan (bukan maut/non-fatal) bagi mengelakkan
 *    daripada menyekat transaksi utama TMS.
 */
class TrainingSessionObserver
{
    public function created(TrainingSession $session): void
    {
        $this->syncToLegacy($session, 'created');
    }

    public function updated(TrainingSession $session): void
    {
        $this->syncToLegacy($session, 'updated');
    }

    public function deleted(TrainingSession $session): void
    {
        // Pemadaman lembut: tandakan rekod legasi sebagai Dibatalkan (Cancelled) bukannya pemadaman kekal
        if ($session->legacy_trs) {
            try {
                LocalTraining::where('TRS', $session->legacy_trs)
                    ->update(['Status' => 'C', 'EditUser' => auth()->id() ?? 'SYSTEM']);
            } catch (\Exception $e) {
                Log::warning("[TMS Sync] Failed to soft-delete HR_0026 for TRS={$session->legacy_trs}: " . $e->getMessage());
            }
        }
    }

    private function syncToLegacy(TrainingSession $session, string $action): void
    {
        if (!$session->legacy_trs) {
            return; // Tiada pautan legasi — tiada apa untuk diselaraskan
        }

        try {
            $statusMap = [
                'PLANNED'     => 'OPEN', // Terbuka
                'IN_PROGRESS' => 'IN_PROGRESS',
                'COMPLETED'   => 'CLOSED',
                'CANCEL'      => 'CANCEL',
                'CANCELLED'   => 'CANCEL',
                'POSTPONED'   => 'POSTPONED',
            ];

            LocalTraining::withTrashed()
                ->where('TRS', $session->legacy_trs)
                ->update([
                    'Venue'       => $session->location,
                    'TSDate'      => $session->start_date?->toDateString(),
                    'TEDate'      => $session->end_date?->toDateString(),
                    'TSTime'      => $session->start_time,
                    'TETime'      => $session->end_time,
                    'Trainer'     => $session->trainer_emp_no,
                    'TrainerType' => $session->trainer_type,
                    'Target'      => $session->target_pax,
                    'Register'    => $session->registered_pax,
                    'Actual'      => $session->actual_pax,
                    'Status'      => $statusMap[$session->status] ?? 'O',
                    'TrainerFee'  => $session->trainer_fee,
                    'BudgetCategory' => $session->budget_category,
                    'CancelReason'   => $session->cancel_reason,
                    'PostponedDate'  => $session->postponed_date?->toDateString(),
                    'EditUser'       => auth()->id() ?? 'SYSTEM',
                ]);

            Log::info("[TMS Sync] TrainingSession {$action}: synced to HR_0026 TRS={$session->legacy_trs}");
        } catch (\Exception $e) {
            Log::warning("[TMS Sync] Failed to sync TrainingSession {$action} to HR_0026 TRS={$session->legacy_trs}: " . $e->getMessage());
        }
    }
}
