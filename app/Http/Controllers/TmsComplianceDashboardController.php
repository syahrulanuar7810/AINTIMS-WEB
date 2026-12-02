<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Models\Tms\TrainingModule;
use App\Models\Tms\TrainingSession;
use App\Models\Tms\UserTraining;
use App\Models\Tms\TeeEvaluation;
use App\Models\Tms\JobObservation;
use App\Models\LocalTraining;
use App\Models\LocalParticipant;
use Carbon\Carbon;

/**
 * TmsComplianceDashboardController
 *
 * Papan pemuka pentadbir TnD yang menggabungkan:
 *   1. Statistik pematuhan TMS keseluruhan
 *   2. Pengesahan sijil yang belum selesai
 *   3. Ringkasan status TEE (BELUM SELESAI / MELEBIHI TEMPOH / SELESAI)
 *   4. Penjejakan ujian/pemerhatian semula (pelatih yang melepasi tarikh akhir ujian semula)
 *   5. Kadar kompetensi bagi setiap modul
 *   6. Bendera pematuhan GMP (latihan wajib yang tertunggak)
 *
 * Semua data diperoleh daripada jadual TMS (utama) dan jadual legasi (sandaran).
 * Direka untuk dimuatkan oleh panel papan pemuka pentadbir/TnD.
 */
class TmsComplianceDashboardController extends Controller
{
    /**
     * GET /tms/compliance
     * Paparan papan pemuka utama.
     */
    public function index(Request $request): View
    {
        $this->authorise();

        $year      = (int) $request->query('year', date('Y'));
        $module    = $request->query('module_id');
        $dateFrom  = $request->query('date_from', "$year-01-01");
        $dateTo    = $request->query('date_to', "$year-12-31");

        $stats       = $this->getOverallStats($dateFrom, $dateTo);
        $teeStats    = $this->getTeeStats();
        $resitAlert  = $this->getResitAlerts();
        $moduleStats = $this->getModuleStats($dateFrom, $dateTo);
        $pendingCerts= $this->getPendingCertVerifications();
        $gmpFlags    = $this->getGmpComplianceFlags();
        $modules     = TrainingModule::active()->orderBy('title')->get(['id', 'title', 'sub_type', 'category']);

        return view('tms.compliance', compact(
            'stats', 'teeStats', 'resitAlert', 'moduleStats',
            'pendingCerts', 'gmpFlags', 'modules', 'year', 'dateFrom', 'dateTo'
        ));
    }

    /**
     * GET /api/v1/tms/compliance/stats
     * Statistik JSON untuk penyegaran AJAX pada papan pemuka.
     */
    public function stats(Request $request): JsonResponse
    {
        $this->authorise();

        $year     = (int) $request->query('year', date('Y'));
        $dateFrom = "$year-01-01";
        $dateTo   = "$year-12-31";

        return response()->json([
            'success'     => true,
            'stats'       => $this->getOverallStats($dateFrom, $dateTo),
            'tee_stats'   => $this->getTeeStats(),
            'resit_alerts'=> $this->getResitAlerts()->count(),
            'pending_certs'=> $this->getPendingCertVerifications()->count(),
        ]);
    }

    // ── Kaedah Data Peribadi ─────────────────────────────────────────────────

    /**
     * Penyelesaian latihan TMS keseluruhan dalam julat tarikh.
     */
    private function getOverallStats(string $from, string $to): array
    {
        $base = UserTraining::whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);

        $total     = (clone $base)->count();
        $passed    = (clone $base)->where('overall_status', 'PASSED')->count();
        $failed    = (clone $base)->where('overall_status', 'FAILED')->count();
        $resit     = (clone $base)->where('overall_status', 'RE_SIT_REQUIRED')->count();
        $inProg    = (clone $base)->where('overall_status', 'IN_PROGRESS')->count();
        $withCert  = (clone $base)->whereNotNull('certificate_url')->count();
        $verified  = (clone $base)->where('is_verified', true)->count();

        $passRate  = $total > 0 ? round(($passed / $total) * 100, 1) : 0;

        // Kiraan sandaran legasi (HR_0027 — peserta dengan status pengesahan)
        $legacyTotal = 0;
        try {
            $legacyTotal = DB::table('HR_0027')
                ->whereBetween('created_at', [$from, $to])
                ->count();
        } catch (\Exception $e) {}

        return compact(
            'total', 'passed', 'failed', 'resit',
            'inProg', 'withCert', 'verified', 'passRate', 'legacyTotal'
        );
    }

    /**
     * Bilangan status penilaian TEE.
     */
    private function getTeeStats(): array
    {
        $pending   = TeeEvaluation::where('status', 'PENDING')->count();
        $overdue   = TeeEvaluation::where('status', 'OVERDUE')->count();
        $completed = TeeEvaluation::where('status', 'COMPLETED')->count();
        $total     = $pending + $overdue + $completed;

        // Akan datang dalam tempoh 14 hari akan datang
        $upcoming  = TeeEvaluation::where('status', 'PENDING')
            ->where('due_date', '<=', now()->addDays(14))
            ->where('due_date', '>=', now())
            ->count();

        $completionRate = $total > 0 ? round(($completed / $total) * 100, 1) : 0;

        return compact('pending', 'overdue', 'completed', 'total', 'upcoming', 'completionRate');
    }

    /**
     * Pelatih yang telah melepasi tarikh akhir penilaian semula.
     */
    private function getResitAlerts()
    {
        return UserTraining::with(['session.module'])
            ->where('overall_status', 'RE_SIT_REQUIRED')
            ->where(function ($q) {
                $q->where('resit_deadline', '<', now()->toDateString())
                  ->orWhereNull('resit_deadline');
            })
            ->orderBy('resit_deadline')
            ->take(20)
            ->get()
            ->map(fn($ut) => [
                'id'              => $ut->id,
                'emp_no'          => $ut->emp_no,
                'legacy_trs'      => $ut->legacy_trs,
                'module_title'    => $ut->session?->module?->title ?? '—',
                'resit_count'     => $ut->resit_count,
                'resit_deadline'  => $ut->resit_deadline?->format('d M Y'),
                'days_overdue'    => $ut->resit_deadline
                    ? (int) Carbon::parse($ut->resit_deadline)->diffInDays(now(), false)
                    : null,
            ]);
    }

    /**
     * Pecahan lulus/gagal/ujian semula bagi setiap modul.
     */
    private function getModuleStats(string $from, string $to): \Illuminate\Support\Collection
    {
        return TrainingModule::active()
            ->withCount([
                'sessions as total_sessions',
                'sessions as sessions_in_period' => fn($q) =>
                    $q->whereBetween('start_date', [$from, $to]),
            ])
            ->with(['sessions' => function ($q) use ($from, $to) {
                $q->whereBetween('start_date', [$from, $to])
                  ->withCount([
                      'userTrainings as passed_count'  => fn($q) => $q->where('overall_status', 'PASSED'),
                      'userTrainings as failed_count'  => fn($q) => $q->where('overall_status', 'FAILED'),
                      'userTrainings as resit_count'   => fn($q) => $q->where('overall_status', 'RE_SIT_REQUIRED'),
                      'userTrainings as total_trainees',
                  ]);
            }])
            ->get()
            ->map(function ($module) {
                $passed = $module->sessions->sum('passed_count');
                $failed = $module->sessions->sum('failed_count');
                $resit  = $module->sessions->sum('resit_count');
                $total  = $module->sessions->sum('total_trainees');
                $rate   = $total > 0 ? round(($passed / $total) * 100, 1) : null;

                return [
                    'id'          => $module->id,
                    'title'       => $module->title,
                    'sub_type'    => $module->sub_type_label,
                    'category'    => $module->category,
                    'total'       => $total,
                    'passed'      => $passed,
                    'failed'      => $failed,
                    'resit'       => $resit,
                    'pass_rate'   => $rate,
                    'sessions_count' => $module->sessions_in_period,
                ];
            })
            ->filter(fn($m) => $m['total'] > 0)
            ->sortByDesc('total')
            ->values();
    }

    /**
     * Sijil latihan luaran yang menunggu semakan TnD.
     */
    private function getPendingCertVerifications()
    {
        return UserTraining::with(['session.module'])
            ->whereNotNull('certificate_url')
            ->where('is_verified', false)
            ->whereIn('verification_status', ['PENDING_REVIEW', null])
            ->orderBy('certificate_uploaded_at', 'desc')
            ->take(30)
            ->get()
            ->map(fn($ut) => [
                'id'              => $ut->id,
                'emp_no'          => $ut->emp_no,
                'legacy_trs'      => $ut->legacy_trs,
                'module_title'    => $ut->session?->module?->title ?? '—',
                'module_category' => $ut->session?->module?->category ?? '—',
                'original_name'   => $ut->certificate_original_name,
                'uploaded_at'     => $ut->certificate_uploaded_at?->format('d M Y, H:i'),
                'download_url'    => route('tms.certificates.download', $ut->id),
                'verify_url'      => route('tms.certificates.verify', $ut->id),
            ]);
    }

    /**
     * Bendera pematuhan GMP — sesi latihan wajib dengan peserta yang belum selesai/gagal.
     */
    private function getGmpComplianceFlags(): \Illuminate\Support\Collection
    {
        return UserTraining::with(['session.module'])
            ->whereHas('session.module', fn($q) =>
                $q->where('sub_type', 'COMPULSORY_GMP')
            )
            ->whereIn('overall_status', ['FAILED', 'RE_SIT_REQUIRED', 'INCOMPLETE'])
            ->orderBy('updated_at', 'desc')
            ->take(25)
            ->get()
            ->map(fn($ut) => [
                'id'            => $ut->id,
                'emp_no'        => $ut->emp_no,
                'legacy_trs'    => $ut->legacy_trs,
                'module_title'  => $ut->session?->module?->title ?? '—',
                'status'        => $ut->overall_status,
                'resit_count'   => $ut->resit_count,
                'resit_deadline'=> $ut->resit_deadline?->format('d M Y'),
                'last_updated'  => $ut->updated_at->format('d M Y'),
            ]);
    }

    private function authorise(): void
    {
        if (auth()->user()->getNumericALevel() < 3) {
            abort(403, 'TnD Admin access required for compliance dashboard.');
        }
    }
}
