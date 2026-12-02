<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Models\LocalTraining;
use App\Models\LocalParticipant;
use App\Models\Evaluation;
use App\Models\LegacyEmployee;
use App\Models\Tms\TrainingSession;
use App\Models\SystemSetting;
use App\Models\AuditTrail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TrainingVerificationController extends Controller
{
    public function index(Request $request): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->getNumericALevel() < 4) {
            abort(403, 'Unauthorized access to Attendance Verification.');
        }

        $year = (int) $request->query('year', date('Y'));
        if ($year < 2022) {
            $year = 2022;
        }
        $filter = $request->query('filter', 'PENDING');
        
        $startDate = "{$year}-01-01";
        $endDate = "{$year}-12-31";

        $query = LocalTraining::whereBetween('TSDate', [$startDate, $endDate])
            ->where('TEE_Status', 'Yes');

        if ($filter === 'PENDING') {
            // Penapis pintar: Hanya paparkan latihan yang mempunyai sekurang-kurangnya seorang peserta belum disahkan
            $query->whereHas('participants', function ($q) {
                $q->whereNull('verified_at');
            });
        } elseif ($filter === 'OPEN') {
            $query->whereIn('Status', ['Yes', 'OPEN', 'ACTIVE', 'CONFIRMED', 'IN_PROGRESS', 'IN-PROGRESS', 'In-Progress']);
        }
        // Jika penapis adalah 'ALL', paparkan semua rekod bagi tahun yang dipilih

        $trainings = $query->orderBy('TSDate', 'desc')->get();

        return view('training.verification.index', compact('trainings', 'year', 'filter'));
    }

    public function toggleStatus(Request $request, string $trs): JsonResponse
    {
        $training = LocalTraining::where('TRS', $trs)->firstOrFail();
        // Diselaraskan kepada Yes/No: Yes = BUKA (OPEN), No = TUTUP (CLOSED)
        $newStatus = $request->status === 'No' ? 'No' : 'Yes';
        
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $training->update([
            'Status' => $newStatus,
            'EditUser' => substr($user->EmpNo . '@' . $user->EmpName, 0, 20)
        ]);

        return response()->json([
            'success' => true, 
            'status' => $newStatus,
            'message' => "Training {$trs} status updated to " . ($newStatus === 'Yes' ? 'OPEN' : 'CLOSED')
        ]);
    }

    public function updateObservationPeriod(Request $request, string $trs): JsonResponse
    {
        $training = LocalTraining::where('TRS', $trs)->firstOrFail();
        $validated = $request->validate([
            'observation_period' => 'nullable|integer|min:6|max:12',
        ]);
        $period = $validated['observation_period'] ?? null;

        $training->update(['observation_period' => $period]);

        return response()->json([
            'success' => true,
            'message' => "Observation period for {$trs} updated to " . ($period ? "$period months" : "Default")
        ]);
    }

    public function updateMethodology(Request $request, string $trs): JsonResponse
    {
        $training = LocalTraining::where('TRS', $trs)->firstOrFail();
        $methodology = $request->methodology;

        $training->update(['methodology' => $methodology]);

        return response()->json([
            'success' => true,
            'message' => "Methodology for {$trs} updated to {$methodology}"
        ]);
    }

    public function listEvaluations(Request $request): View
    {
        // === Tab 1: Penilaian TEE 6 Bulan (status te_0001 = Evaluated) ===
        $evaluations = Evaluation::where(function($q) {
            $q->whereIn('status', ['Evaluated', 'EVALUATED', 'evaluated'])
              ->orWhereRaw("UPPER(TRIM(status)) = 'EVALUATED'");
        })->get();

        $evaluations = $evaluations->filter(function($e) {
            $status = strtoupper(trim((string)$e->status));
            return $status === 'EVALUATED';
        })->sortByDesc('dtevaluate');

        // === Tab 2: Sesi Pemerhatian OJT menunggu pengesahan TnD (Disenaraikan selepas Diakui TnD di HG08) ===
        $ojtSessions = DB::table('HR_0026 as s')
            ->whereDate('s.TSDate', '>=', '2022-01-01')
            ->where(function($q) {
                $q->whereNull('s.TrainerType')
                  ->orWhereNotIn('s.TrainerType', ['EXI', 'INHOUSE_EXT']);
            })
            ->where(function($q) {
                $q->where(function($subQ) {
                    $subQ->whereNotNull('s.OJTNo')->where('s.OJTNo', '!=', '')->where('s.OJTNo', '!=', 'N/A');
                })
                ->orWhere('s.methodology', 'like', '%observation%')
                ->orWhere('s.methodology', 'like', '%OJT%')
                ->orWhere('s.methodology', 'like', '%job%');
            })
            ->whereExists(function($sub) {
                $sub->select(DB::raw(1))
                    ->from('HR_0027 as p')
                    ->whereColumn('p.TRS', 's.TRS')
                    ->whereNull('p.verified_at')
                    ->whereNull('p.deleted_at')
                    ->where(function($qP) {
                        $qP->where('p.verification_status', 'Ready For Final Verification By TnD')
                           ->orWhere('p.verification_status', 'VERIFIED')
                           ->orWhere('p.is_verified', 1);
                    });
            })
            ->whereNull('s.deleted_at')
            ->select('s.TRS','s.TName','s.TSDate','s.TEDate','s.OJTNo','s.methodology','s.Venue','s.Trainer','s.Status','s.TrainerType')
            ->selectSub(
                DB::table('HR_0027')->whereColumn('TRS', 's.TRS')->whereNull('verified_at')->whereNull('deleted_at')->selectRaw('COUNT(*)'),
                'pending_count'
            )
            ->orderBy('s.TSDate', 'desc')
            ->get();

        // Lengkapkan Sesi OJT dengan Nama Pegawai Atasan, Keputusan Pemerhatian OJT, dan Tarikh Penilaian
        $trsList = $ojtSessions->pluck('TRS')->toArray();
        if (!empty($trsList)) {
            // 1. Dapatkan JobObservations TMS
            $tmsObservations = DB::table('tms_job_observations as o')
                ->join('tms_user_trainings as u', 'u.id', '=', 'o.user_training_id')
                ->whereIn('u.legacy_trs', $trsList)
                ->whereNull('o.deleted_at')
                ->orderBy('o.evaluation_date', 'desc')
                ->select(
                    'u.legacy_trs',
                    'o.supervisor_name',
                    'o.supervisor_emp_no',
                    'o.overall_result',
                    'o.compliance_rate',
                    'o.evaluation_date'
                )
                ->get()
                ->groupBy('legacy_trs');

            // 2. Dapatkan peserta belum selesai bersama penyelia daripada HR_0027 + SY_0100
            $pendingParticipants = DB::table('HR_0027 as p')
                ->leftJoin('SY_0100 as s', 'p.EmpNo', '=', 's.EmpNo')
                ->leftJoin('SY_0100 as sup', 's.supercode', '=', 'sup.EmpNo')
                ->whereIn('p.TRS', $trsList)
                ->whereNull('p.verified_at')
                ->whereNull('p.deleted_at')
                ->select(
                    'p.TRS',
                    'p.EmpNo',
                    'p.OJT_Status',
                    'p.OJT_Score',
                    'p.updated_at',
                    'sup.EmpName as supervisor_name',
                    's.supercode as supervisor_emp_no'
                )
                ->get()
                ->groupBy('TRS');

            foreach ($ojtSessions as $s) {
                $obsList = $tmsObservations->get($s->TRS);
                $paxList = $pendingParticipants->get($s->TRS);

                if ($obsList && $obsList->isNotEmpty()) {
                    $firstObs = $obsList->first();
                    $s->supervisor_name = $firstObs->supervisor_name ?: ($firstObs->supervisor_emp_no ? "Supervisor ({$firstObs->supervisor_emp_no})" : 'Supervisor Evaluated');
                    $s->observation_result = $firstObs->overall_result ?: 'COMPETENT';
                    $s->evaluation_date = $firstObs->evaluation_date ? \Carbon\Carbon::parse($firstObs->evaluation_date)->format('d M Y') : null;
                } elseif ($paxList && $paxList->isNotEmpty()) {
                    $firstPax = $paxList->first();
                    $supName = $firstPax->supervisor_name 
                        ? trim($firstPax->supervisor_name) 
                        : (!empty($firstPax->supervisor_emp_no) ? "Supervisor ({$firstPax->supervisor_emp_no})" : 'Supervisor Evaluated');
                    $s->supervisor_name = $supName;
                    $s->observation_result = $firstPax->OJT_Status ?: 'COMPETENT';
                    $s->evaluation_date = $firstPax->updated_at ? \Carbon\Carbon::parse($firstPax->updated_at)->format('d M Y') : \Carbon\Carbon::parse($s->TSDate)->format('d M Y');
                } else {
                    $s->supervisor_name = 'Supervisor Evaluated';
                    $s->observation_result = 'COMPETENT';
                    $s->evaluation_date = \Carbon\Carbon::parse($s->TSDate)->format('d M Y');
                }
            }
        }

        // === Tab 3: Latihan dengan Kuiz/Bilik Kuliah (tiada OJT, bukan TEE mandatori, bukan EXI, telah diakui oleh TnD di HG08) ===
        $quizSessions = DB::table('HR_0026 as s')
            ->where(function($q) {
                $q->whereNull('s.TrainerType')
                  ->orWhereNotIn('s.TrainerType', ['EXI', 'INHOUSE_EXT']);
            })
            ->where(function($q) {
                // Bukan metodologi pemerhatian OJT
                $q->where('s.methodology', 'not like', '%observation%')
                  ->where('s.methodology', 'not like', '%OJT%')
                  ->where('s.methodology', 'not like', '%job%');
            })
            ->where(function($q) {
                $q->whereNull('s.OJTNo')->orWhere('s.OJTNo', '')->orWhere('s.OJTNo', 'N/A');
            })
            ->whereExists(function($sub) {
                $sub->select(DB::raw(1))
                    ->from('HR_0027 as p')
                    ->whereColumn('p.TRS', 's.TRS')
                    ->whereNull('p.verified_at')
                    ->whereNull('p.deleted_at')
                    ->where(function($qP) {
                        $qP->where('p.verification_status', 'Ready For Final Verification By TnD')
                           ->orWhere('p.verification_status', 'VERIFIED')
                           ->orWhere('p.is_verified', 1);
                    });
            })
            ->whereNull('s.deleted_at')
            ->select('s.TRS','s.TName','s.TSDate','s.TEDate','s.methodology','s.Venue','s.Trainer','s.Status','s.TEE_Status','s.TrainerType')
            ->selectSub(
                DB::table('HR_0027')->whereColumn('TRS', 's.TRS')->whereNull('verified_at')->whereNull('deleted_at')->selectRaw('COUNT(*)'),
                'pending_count'
            )
            ->orderBy('s.TSDate', 'desc')
            ->get();

        // === Tab 4: Latihan In-House Bersama Penceramah Luar (EXI / Tiada Penilaian Kuiz/OJT) ===
        $inhouseExtSessions = DB::table('HR_0026 as s')
            ->whereDate('s.TSDate', '>=', '2022-01-01')
            ->where(function($q) {
                $q->where('s.TrainerType', 'EXI')
                  ->orWhere('s.TrainerType', 'INHOUSE_EXT');
            })
            ->whereExists(function($sub) {
                $sub->select(DB::raw(1))
                    ->from('HR_0027 as p')
                    ->whereColumn('p.TRS', 's.TRS')
                    ->whereNull('p.verified_at')
                    ->whereNull('p.deleted_at')
                    ->where(function($qP) {
                        $qP->where('p.verification_status', 'Ready For Final Verification By TnD')
                           ->orWhere('p.verification_status', 'VERIFIED')
                           ->orWhere('p.is_verified', 1);
                    });
            })
            ->whereNull('s.deleted_at')
            ->select('s.TRS','s.TName','s.TSDate','s.TEDate','s.methodology','s.Venue','s.Trainer','s.Status','s.TEE_Status','s.TrainerType')
            ->selectSub(
                DB::table('HR_0027')->whereColumn('TRS', 's.TRS')->whereNull('verified_at')->whereNull('deleted_at')->selectRaw('COUNT(*)'),
                'pending_count'
            )
            ->orderBy('s.TSDate', 'desc')
            ->get();

        return view('training.verification.evaluations', compact('evaluations', 'ojtSessions', 'quizSessions', 'inhouseExtSessions'));
    }

    public function finalizeEvaluation(Request $request, int $id): RedirectResponse
    {
        $evaluation = Evaluation::findOrFail($id);
        
        $request->validate([
            'remarkhr' => 'required|string|max:500'
        ]);

        $evaluation->update([
            'remarkhr' => $request->remarkhr,
            'status' => 'Verified by TnD'
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // 1. Rekodkan penamatan latihan rasmi ke dalam HR_0020 (sqlsrv/AINData & cermin MySQL tempatan)
        try {
            $completionService = app(\App\Services\TrainingRecordCompletionService::class);
            $completionService->recordCompletion(
                $evaluation->empno,
                $evaluation->topic,
                now()->format('Y-m-d'),
                !empty($evaluation->range) ? trim($evaluation->range) : trim($evaluation->refnum),
                'Competence',
                [
                    'Category'   => $evaluation->tcategory ?: 'Internal',
                    'Trainer'    => $evaluation->ename ?? 'TnD Evaluator',
                    'TEE_Status' => 'Yes'
                ],
                'HG10'
            );
        } catch (\Exception $exRec) {
            Log::error("Failed to record HR_0020 completion on HG10 finalize: " . $exRec->getMessage());
        }

        // 2. Selaraskan te_0001 dalam SQL Server warisan
        try {
            DB::connection('sqlsrv')->table('te_0001')
                ->where('teid', $evaluation->teid)
                ->update([
                    'remarkhr' => $request->remarkhr,
                    'status' => 'Verified by TnD'
                ]);
        } catch (\Exception $exTe) {
            Log::warning("Legacy te_0001 update failed for teid {$evaluation->teid}: " . $exTe->getMessage());
        }

        // 3. Tandakan verification_status HR_0027 sebagai DISAHKAN (VERIFIED) dalam kedua-dua MySQL & SQLSRV
        try {
            $targetTrsList = array_values(array_filter([
                trim($evaluation->refnum ?? ''),
                trim($evaluation->range ?? ''),
            ]));

            if (!empty($targetTrsList)) {
                DB::table('HR_0027')
                    ->where('EmpNo', trim($evaluation->empno))
                    ->whereIn('TRS', $targetTrsList)
                    ->update(['verification_status' => 'VERIFIED', 'Status' => 'Verified']);
                    
                DB::connection('sqlsrv')->table('HR_0027')
                    ->where('EmpNo', trim($evaluation->empno))
                    ->whereIn('TRS', $targetTrsList)
                    ->update(['Status' => 'Verified']);
            }
        } catch (\Exception $ex27) {
            Log::warning("HR_0027 status update on finalize: " . $ex27->getMessage());
        }

        // Log Jejak Audit
        AuditTrail::create([
            'USER_ID' => $user->EmpNo,
            'USER_NAME' => $user->EmpName,
            'ACTION_TYPE' => 'UPDATE',
            'PAGE_NAME' => 'HG10 - Final Verification',
            'DESCRIPTION' => "Finalized evaluation for {$evaluation->empno} (Ref: {$evaluation->refnum}) with remarks and written into HR_0020.",
            'IP_ADDRESS' => request()->ip(),
            'ADDDATE' => now()->format('Y-m-d'),
            'ADDTIME' => now()->format('H:i:s'),
        ]);

        return redirect()->route('evaluations.evaluate', $evaluation->teid)
            ->with('success', 'Evaluation verified and recorded as official training record in HR_0020.')
            ->with('finalized', true);
    }

    public function show(string $trs): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->getNumericALevel() < 4) {
            abort(403, 'Unauthorized access.');
        }

        $training = LocalTraining::where('TRS', $trs)->firstOrFail();
        
        // Semak sama ada kita mempunyai SEBARANG peserta yang diselaraskan secara tempatan bagi TRS ini
        $hasLocal = DB::table('HR_0027')->where('TRS', $trs)->exists();
        
        // Sandaran ke pangkalan data langsung jika tiada rekod tempatan (Penyelarasan awal)
        if (!$hasLocal) {
            $liveParticipants = DB::connection('sqlsrv')->table('HR_0027')->where('TRS', $trs)->get();
            
            if ($liveParticipants->isNotEmpty()) {
                foreach ($liveParticipants as $p) {
                    DB::table('HR_0027')->updateOrInsert(
                        ['TRS' => trim($p->TRS), 'EmpNo' => trim($p->EmpNo)],
                        ['Status' => trim($p->Status) ?: 'Registered', 'updated_at' => now()]
                    );
                }
            }
        }

        // Dapatkan semua peserta untuk paparan (kedua-dua yang telah disahkan dan belum disahkan)
        $participants = DB::table('HR_0027')
            ->where('TRS', $trs)
            ->get();
        
        // Muatkan butiran pekerja daripada pangkalan data langsung (SY_0100/LegacyEmployee)
        $empNos = $participants->pluck('EmpNo')->map(fn($id) => trim($id))->toArray();
        $employees = LegacyEmployee::with('supervisor')
            ->whereIn('empno', $empNos)
            ->get()
            ->keyBy(fn($item) => trim($item->empno));

        $participantsData = $participants->map(function($p) use ($employees) {
            $empNo = trim($p->EmpNo);
            $emp = $employees->get($empNo);
            
            return [
                'emp_no' => $empNo,
                'name' => $emp ? trim($emp->empname) : 'Unknown',
                'dept' => $emp ? trim($emp->deptcode) : '-',
                'status' => $p->Status,
                'attended' => $p->attended ?? true,
                'handout_complete' => $p->handout_complete ?? false,
                'assessment' => $p->assessment ?? 'PASS',
                'verified_at' => $p->verified_at ?? null,
                'verified_by' => $p->verified_by ?? null,
                'supervisor_no' => $emp ? trim($emp->supercode) : '',
                'supervisor_name' => ($emp && $emp->supervisor) ? trim($emp->supervisor->empname) : '',
                'supervisor_email' => ($emp && $emp->supervisor) ? trim($emp->supervisor->email) : '',
            ];
        });

        // Dapatkan tempoh pemerhatian efektif untuk paparan antaramuka (UI)
        $globalObs = (int) (SystemSetting::where('key', 'observation_period_months')->value('value') ?: 6);
        $obsMonths = max(6, (int) ($training->observation_period ?: $globalObs));

        return view('training.verification.show', compact('training', 'participantsData', 'obsMonths'));
    }

    public function updateParticipant(Request $request, string $trs, string $empNo): JsonResponse
    {
        DB::table('HR_0027')
            ->where('TRS', $trs)
            ->where('EmpNo', $empNo)
            ->update([
                'attended' => $request->boolean('attended'),
                'handout_complete' => $request->boolean('handout_complete'),
                'updated_at' => now()
            ]);

        return response()->json(['success' => true]);
    }

    public function verifyParticipant(Request $request, string $trs, string $empNo): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        $participant = DB::table('HR_0027')
            ->where('TRS', $trs)
            ->where('EmpNo', $empNo)
            ->first();

        if (!$participant) {
            return response()->json(['error' => 'Participant not found'], 404);
        }

        /** @var object $participant */
        if ($participant->verified_at) {
            return response()->json(['error' => 'Already verified'], 422);
        }

        $training = LocalTraining::where('TRS', $trs)->firstOrFail();

        // Tangkap status kotak pilihan semasa daripada permintaan
        $attended = $request->boolean('attended', true);
        $handout = $request->boolean('handout_complete', false);
        $assessment = $request->input('assessment', 'PASS');

        if (!$attended || !$handout) {
            return response()->json(['error' => 'Both Attended and Handout Collected must be ticked before verification.'], 422);
        }

        DB::beginTransaction();
        try {
            // Kemas kini dengan status terkini dan maklumat pengesahan
            DB::table('HR_0027')
                ->where('TRS', $trs)
                ->where('EmpNo', $empNo)
                ->update([
                    'attended' => $attended,
                    'handout_complete' => $handout,
                    'assessment' => $assessment,
                    'verified_at' => now(),
                    'verified_by' => $user->EmpNo . '@' . $user->EmpName,
                    'is_verified' => 1,
                    'verification_status' => 'VERIFIED',
                    'Status' => 'Verified',
                    'updated_at' => now()
                ]);

            // Selaraskan ke SQL Server Warisan
            try {
                DB::connection('sqlsrv')->table('HR_0027')
                    ->where('TRS', $trs)
                    ->where('EmpNo', $empNo)
                    ->update([
                        'Status' => 'Verified',
                        'EditUser' => $user->EmpNo,
                        'EditDate' => now()->format('Y-m-d'),
                        'EditTime' => now()->format('H:i:s'),
                    ]);
            } catch (\Exception $exLegacy) {
                Log::warning("Legacy verification sync failed: " . $exLegacy->getMessage());
            }


            // Dapatkan semula atau kemas kini objek secara manual untuk createEvaluation
            $participant->attended = $attended;
            $participant->handout_complete = $handout;

            $supervisorName = 'N/A';
            // Jika latihan memerlukan TEE, cipta rekod Penilaian
            if ($training->TEE_Status === 'Yes' && $attended) {
                $evaluation = $this->createEvaluation($training, $participant, $request);
                $supervisorName = $evaluation->ename;
            }

            // Semak jika ini adalah peserta terakhir dan tutup sesi jika ya
            $this->checkAndCloseTrainingSession($trs);

            DB::commit();
            return response()->json([
                'success' => true,
                'supervisor' => $supervisorName
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function verifyAll(Request $request, string $trs): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $training = LocalTraining::where('TRS', $trs)->firstOrFail();
        
        $participantsReq = $request->input('participants', []);
        $assessmentsMap = [];
        foreach ($participantsReq as $pReq) {
            $assessmentsMap[trim($pReq['emp_no'])] = $pReq['assessment'] ?? 'PASS';
        }

        $participants = DB::table('HR_0027')
            ->where('TRS', $trs)
            ->whereNull('verified_at')
            ->get();

        if ($participants->isEmpty()) {
            return response()->json(['error' => 'No pending participants found'], 404);
        }

        // 1. Pemeriksaan pengesahan untuk pengesahan pukal: semua yang belum selesai mesti mempunyai kedua-dua tanda rait
        foreach ($participants as $p) {
            if (!$p->attended || !$p->handout_complete) {
                return response()->json([
                    'error' => "Cannot perform bulk verification. Participant {$p->EmpNo} is missing 'Attended' or 'Handout Collected' ticks."
                ], 422);
            }
        }

        // 2. Pengoptimuman: Pra-ambil semua butiran pekerja dalam satu kelompok
        $empNos = $participants->pluck('EmpNo')->map(fn($id) => trim($id))->toArray();
        $employees = LegacyEmployee::with('supervisor')
            ->whereIn('empno', $empNos)
            ->get()
            ->keyBy(fn($item) => trim($item->empno));

        DB::beginTransaction();
        try {
            foreach ($participants as $p) {
                $empNo = trim($p->EmpNo);
                $assessment = $assessmentsMap[$empNo] ?? 'PASS';
                
                DB::table('HR_0027')
                    ->where('TRS', $trs)
                    ->where('EmpNo', $empNo)
                    ->update([
                        'verified_at' => now(),
                        'verified_by' => $user->EmpNo . '@' . $user->EmpName,
                        'is_verified' => 1,
                        'verification_status' => 'VERIFIED',
                        'Status' => 'Verified',
                        'assessment' => $assessment,
                        'updated_at' => now()
                    ]);

                // Selaraskan ke SQL Server Warisan
                try {
                    DB::connection('sqlsrv')->table('HR_0027')
                        ->where('TRS', $trs)
                        ->where('EmpNo', $empNo)
                        ->update([
                            'Status' => 'Verified',
                            'EditUser' => $user->EmpNo,
                            'EditDate' => now()->format('Y-m-d'),
                            'EditTime' => now()->format('H:i:s'),
                        ]);
                } catch (\Exception $exLegacy) {
                    Log::warning("Legacy verify-all sync failed: " . $exLegacy->getMessage());
                }


                // Jika latihan memerlukan TEE, cipta rekod Penilaian
                if ($training->TEE_Status === 'Yes' && ($p->attended ?? true)) {
                    $employee = $employees->get($empNo);
                    if ($employee) {
                        $this->createEvaluationWithEmployee($training, $p, $employee);
                    }
                }
            }

            // Semak jika semua peserta telah disahkan dan tutup sesi secara automatik jika ya
            $this->checkAndCloseTrainingSession($trs);

            DB::commit();
            return response()->json(['success' => true, 'message' => count($participants) . ' participants verified!']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Bulk verification error: " . $e->getMessage());
            return response()->json(['error' => 'System error during bulk verification. Please try individual verification.'], 500);
        }
    }

    /**
     * Optimized evaluation creation that accepts pre-fetched employee data
     */
    private function createEvaluationWithEmployee(LocalTraining $training, object $participant, LegacyEmployee $employee): Evaluation
    {
        // Jana Nombor Rujukan (RefNum)
        $lastId = Evaluation::max('teid') ?? 0;
        $methodology = strtoupper(trim($training->methodology ?? ''));
        $isOjt = strpos($methodology, 'JOB') !== false || strpos($methodology, 'OBSERVATION') !== false;
        $prefix = $isOjt ? 'OJT' : 'TEE';
        $refnum = $prefix . date('y') . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);

        $globalObs = (int) (SystemSetting::where('key', 'observation_period_months')->value('value') ?: 6);
        $evalDays = (int) (SystemSetting::where('key', 'evaluation_window_days')->value('value') ?: 14);
        $obsMonths = max(6, (int) ($training->observation_period ?: $globalObs));

        $dtIssued = \Carbon\Carbon::parse($training->TEDate)->addMonths($obsMonths);
        $dueDate = clone $dtIssued;
        $addedDays = 0;
        while ($addedDays < $evalDays) {
            $dueDate->addDay();
            if (!$dueDate->isWeekend()) $addedDays++;
        }

        $evaluation = Evaluation::create([
            'refnum' => $refnum,
            'empno' => trim($employee->empno),
            'fullname' => trim($employee->empname),
            'dept' => trim($employee->deptcode),
            'sec' => trim($employee->seccode),
            'topic' => $training->TName,
            'tcategory' => $training->TrainerType ?: 'Internal',
            'entryin' => $training->TSDate,
            'entryout' => $training->TEDate,
            'status' => 'To Evaluate',
            'dtissued' => $dtIssued->format('Y-m-d'),
            'duedate' => $dueDate->format('Y-m-d'),
            'eemp' => trim($employee->supercode),
            'ename' => $employee->supervisor ? trim($employee->supervisor->empname) : '',
            'eemail' => $employee->supervisor ? trim($employee->supervisor->email) : '',
            'tduration' => '1',
            'radiocom' => $training->methodology ?: 'On the job observation',
            'tresult' => null
        ]);

        // GAMP 5: Pengoptimuman Prestasi - Aturkan e-mel ke dalam baris gilir untuk pemprosesan pukal
        if (!empty($evaluation->eemail)) {
            \Illuminate\Support\Facades\Mail::to($evaluation->eemail)->queue(
                new \App\Mail\EvaluationNotification($evaluation)
            );
        }

        return $evaluation;
    }

    private function createEvaluation(LocalTraining $training, object $participant, Request $request): Evaluation
    {
        $empNo = trim($participant->EmpNo);
        $employee = LegacyEmployee::with('supervisor')->where('empno', $empNo)->first();
        
        if (!$employee) {
            throw new \Exception("Employee details not found for $empNo");
        }

        // Jana Nombor Rujukan (RefNum) untuk TE_0001
        $lastId = Evaluation::max('teid') ?? 0;
        $methodology = strtoupper(trim($training->methodology ?? ''));
        $isOjt = strpos($methodology, 'JOB') !== false || strpos($methodology, 'OBSERVATION') !== false;
        $prefix = $isOjt ? 'OJT' : 'TEE';
        $refnum = $prefix . date('y') . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);

        // Dapatkan Tempoh Masa Boleh Dikonfigurasikan
        $globalObs = (int) (SystemSetting::where('key', 'observation_period_months')->value('value') ?: 6);
        $evalDays = (int) (SystemSetting::where('key', 'evaluation_window_days')->value('value') ?: 14);

        // Gunakan tempoh khusus sesi jika ditetapkan, jika tidak gunakan tetapan global sebagai sandaran
        $obsMonths = max(6, (int) ($training->observation_period ?: $globalObs));

        // Kira Tarikh Dikeluarkan (Tamat Pemerhatian)
        $dtIssued = \Carbon\Carbon::parse($training->TEDate)->addMonths($obsMonths);
        
        // Kira Tarikh Matang (Hari Bekerja)
        $dueDate = clone $dtIssued;
        $addedDays = 0;
        while ($addedDays < $evalDays) {
            $dueDate->addDay();
            if (!$dueDate->isWeekend()) {
                $addedDays++;
            }
        }

        $evaluation = Evaluation::create([
            'refnum' => $refnum,
            'empno' => $empNo,
            'fullname' => trim($employee->empname),
            'dept' => trim($employee->deptcode),
            'sec' => trim($employee->seccode),
            'topic' => $training->TName,
            'tcategory' => $training->TrainerType ?: 'Internal',
            'entryin' => $training->TSDate,
            'entryout' => $training->TEDate,
            'status' => 'To Evaluate',
            'dtissued' => $dtIssued->format('Y-m-d'),
            'duedate' => $dueDate->format('Y-m-d'),
            'eemp' => trim($employee->supercode),
            'ename' => $employee->supervisor ? trim($employee->supervisor->empname) : '',
            'eemail' => $employee->supervisor ? trim($employee->supervisor->email) : '',
            'tduration' => '1',
            'radiocom' => $training->methodology ?: 'On the job observation',
            'remarkhr' => null,
            'tresult' => null
        ]);

        // Beritahu Penyelia serta-merta menggunakan e-mel daripada rekod penilaian.
        try {
            if (!empty($evaluation->eemail)) {
                \Illuminate\Support\Facades\Mail::to($evaluation->eemail)->queue(
                    new \App\Mail\EvaluationNotification($evaluation)
                );
            }
        } catch (\Exception $e) {
            Log::error("Failed to notify supervisor after verification: " . $e->getMessage());
        }

        return $evaluation;
    }

    /**
     * Semak sama ada semua peserta untuk sesi ini telah disahkan.
     * Jika semua disahkan, tandakan sesi latihan sebagai SELESAI (Ditutup) secara automatik.
     */
    private function checkAndCloseTrainingSession(string $trs): void
    {
        try {
            $unverifiedCount = DB::table('HR_0027')
                ->where('TRS', $trs)
                ->whereNull('verified_at')
                ->count();

            if ($unverifiedCount === 0) {
                // 1. Tutup HR_0026 Warisan
                LocalTraining::where('TRS', $trs)->update([
                    'Status' => 'No' // Ditutup (Closed)
                ]);

                // 2. Tutup Sesi Latihan TMS (TrainingSession)
                $tmsSession = TrainingSession::where('legacy_trs', $trs)->first();
                if ($tmsSession) {
                    $tmsSession->update([
                        'status' => 'COMPLETED'
                    ]);
                }

                Log::info("[TMS Verification] Training session {$trs} automatically marked COMPLETED (Closed) - all participants verified.");
            }
        } catch (\Exception $e) {
            Log::error("[TMS Verification] Failed to auto-close session {$trs}: " . $e->getMessage());
        }
    }

    /**
     * AJAX: Muatkan Meja Kerja Sesi TnD untuk sesi HR_0026 (OJT atau Kuiz).
     * Mengembalikan bahagian HTML yang dipaparkan untuk panel perincian sebelah kanan.
     */
    public function showSessionWorkbench(Request $request, string $trs): string
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->getNumericALevel() < 4) {
            abort(403);
        }

        $session = DB::table('HR_0026')->where('TRS', $trs)->first();
        if (!$session) {
            return '<div class="alert alert-danger m-3">Session not found: ' . e($trs) . '</div>';
        }

        // Dapatkan semua peserta untuk sesi ini
        $participants = DB::table('HR_0027 as p')
            ->where('p.TRS', $trs)
            ->whereNull('p.deleted_at')
            ->get();

        // Pra-ambil kelompok nama pekerja dan jabatan bersama hubungan penyelia
        $empNos = $participants->pluck('EmpNo')->map(fn($e) => trim($e))->toArray();
        $employees = LegacyEmployee::with('supervisor')
            ->whereIn('empno', $empNos)
            ->get()
            ->keyBy(fn($e) => trim($e->empno));

        // Dapatkan JobObservations TMS dan UserTraining untuk TRS ini
        $tmsJobObs = DB::table('tms_job_observations as o')
            ->join('tms_user_trainings as u', 'u.id', '=', 'o.user_training_id')
            ->where('u.legacy_trs', $trs)
            ->whereIn('u.emp_no', $empNos)
            ->whereNull('o.deleted_at')
            ->orderBy('o.evaluation_date', 'desc')
            ->select('u.emp_no', 'o.supervisor_name', 'o.supervisor_emp_no', 'o.evaluation_date', 'o.overall_result', 'o.compliance_rate')
            ->get()
            ->keyBy(fn($item) => trim($item->emp_no));

        $participantsData = $participants->map(function($p) use ($employees, $tmsJobObs, $session) {
            $empNo = trim($p->EmpNo);
            $emp = $employees->get($empNo);
            $jobObs = $tmsJobObs->get($empNo);

            $supName = '-';
            $evalDate = null;
            $ojtResult = $p->OJT_Status ?: 'COMPETENT';
            $ojtScore = $p->OJT_Score;

            if ($jobObs) {
                $supName = $jobObs->supervisor_name ?: ($jobObs->supervisor_emp_no ? "Supervisor ({$jobObs->supervisor_emp_no})" : '-');
                $evalDate = $jobObs->evaluation_date ? \Carbon\Carbon::parse($jobObs->evaluation_date)->format('d M Y') : null;
                if (!empty($jobObs->overall_result)) {
                    $ojtResult = $jobObs->overall_result;
                }
                if ($jobObs->compliance_rate !== null) {
                    $ojtScore = $jobObs->compliance_rate;
                }
            } elseif ($emp && $emp->supervisor) {
                $supName = trim($emp->supervisor->empname) . ($emp->supervisor->empno ? " (" . trim($emp->supervisor->empno) . ")" : '');
                $evalDate = $p->updated_at ? \Carbon\Carbon::parse($p->updated_at)->format('d M Y') : \Carbon\Carbon::parse($session->TSDate)->format('d M Y');
            } elseif ($emp && !empty($emp->supercode)) {
                $supName = "Supervisor (" . trim($emp->supercode) . ")";
                $evalDate = $p->updated_at ? \Carbon\Carbon::parse($p->updated_at)->format('d M Y') : \Carbon\Carbon::parse($session->TSDate)->format('d M Y');
            }

            return [
                'emp_no'                => $empNo,
                'name'                  => $emp ? trim($emp->empname) : 'Unknown',
                'dept'                  => $emp ? trim($emp->deptcode) : '-',
                'quiz_score'            => $p->quiz_score,
                'quiz_remarks'          => $p->quiz_remarks,
                'ojt_score'             => $ojtScore,
                'ojt_status'            => $ojtResult,
                'ojt_remarks'           => $p->OJT_Remarks,
                'supervisor_name'       => $supName,
                'evaluation_date'       => $evalDate,
                'verification_status'   => $p->verification_status,
                'verified_at'           => $p->verified_at,
                'verified_by'           => $p->verified_by,
                'status'                => $p->Status,
            ];
        });

        $rawTrainerType = strtoupper(trim($session->TrainerType ?? ''));
        $isExi = ($rawTrainerType === 'EXI' || $rawTrainerType === 'INHOUSE_EXT');

        $isOjt = !$isExi && (!empty(trim($session->OJTNo ?? ''))
            || stripos($session->methodology ?? '', 'observation') !== false
            || stripos($session->methodology ?? '', 'ojt') !== false);

        return view('training.verification.partials.session_workbench', [
            'session'          => $session,
            'participantsData' => $participantsData,
            'isOjt'            => $isOjt,
            'isExi'            => $isExi,
            'trs'              => $trs,
            'verifyUrl'        => route('training.verification.session.verify_participants', $trs),
            'csrfToken'        => csrf_token(),
        ])->render();
    }

    /**
     * AJAX POST: Sahkan peserta terpilih untuk sesi HR_0026 (OJT atau Kuiz).
     * Merekodkan penamatan latihan dalam HR_0020 dan mengemas kini status HR_0027.
     */
    public function verifySessionParticipants(Request $request, string $trs): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if ($user->getNumericALevel() < 4) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $empNos = $request->input('emp_nos', []);
        $tndRemark = $request->input('tnd_remark', 'Verified by Training & Development Department');

        if (empty($empNos)) {
            return response()->json(['error' => 'No participants selected.'], 422);
        }

        $session = DB::table('HR_0026')->where('TRS', $trs)->first();
        if (!$session) {
            return response()->json(['error' => 'Session not found.'], 404);
        }

        // Pra-ambil rekod pekerja
        $employees = LegacyEmployee::whereIn('empno', array_map('trim', $empNos))
            ->get()
            ->keyBy(fn($e) => trim($e->empno));

        $completionService = app(\App\Services\TrainingRecordCompletionService::class);
        $verified = [];
        $errors   = [];

        DB::beginTransaction();
        try {
            foreach ($empNos as $rawEmpNo) {
                $empNo = trim($rawEmpNo);

                $participant = DB::table('HR_0027')
                    ->where('TRS', $trs)
                    ->where('EmpNo', $empNo)
                    ->whereNull('verified_at')
                    ->first();

                if (!$participant) {
                    $errors[] = $empNo . ' (already verified or not found)';
                    continue;
                }

                // Tandakan disahkan dalam HR_0027 MySQL
                DB::table('HR_0027')
                    ->where('TRS', $trs)
                    ->where('EmpNo', $empNo)
                    ->update([
                        'verification_status'  => 'VERIFIED',
                        'is_verified'          => 1,
                        'Status'               => 'Verified',
                        'verified_at'          => now(),
                        'verified_by'          => $user->EmpNo . '@' . $user->EmpName,
                        'verification_remarks' => $tndRemark,
                        'updated_at'           => now(),
                    ]);

                // Selaraskan ke HR_0027 SQLSRV
                try {
                    DB::connection('sqlsrv')->table('HR_0027')
                        ->where('TRS', $trs)
                        ->where('EmpNo', $empNo)
                        ->update([
                            'Status'   => 'Verified',
                            'EditUser' => $user->EmpNo,
                            'EditDate' => now()->format('Y-m-d'),
                            'EditTime' => now()->format('H:i:s'),
                        ]);
                } catch (\Exception $exLegacy) {
                    Log::warning("[HG10 Session] Legacy HR_0027 sync failed for {$empNo}: " . $exLegacy->getMessage());
                }

                // Rekodkan penamatan dalam HR_0020
                try {
                    $completionService->recordSessionCompletion($session, $empNo, now()->format('Y-m-d'));
                } catch (\Exception $exRec) {
                    Log::error("[HG10 Session] HR_0020 record failed for {$empNo}: " . $exRec->getMessage());
                }

                $verified[] = $empNo;
            }

            // Tutup sesi secara automatik jika semua peserta kini telah disahkan
            $this->checkAndCloseTrainingSession($trs);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("[HG10 Session] verifySessionParticipants error for {$trs}: " . $e->getMessage());
            return response()->json(['error' => 'System error during verification. ' . $e->getMessage()], 500);
        }

        // Jejak Audit GAMP 5
        try {
            AuditTrail::create([
                'USER_ID'     => $user->EmpNo,
                'USER_NAME'   => $user->EmpName,
                'ACTION_TYPE' => 'UPDATE',
                'PAGE_NAME'   => 'HG10 - Final Session Verification',
                'DESCRIPTION' => "Verified " . count($verified) . " participant(s) for session {$trs} ({$session->TName}). EmpNos: " . implode(',', $verified),
                'IP_ADDRESS'  => request()->ip(),
                'ADDDATE'     => now()->format('Y-m-d'),
                'ADDTIME'     => now()->format('H:i:s'),
            ]);
        } catch (\Exception $eAudit) {
            Log::warning("[HG10 Session] Audit trail failed: " . $eAudit->getMessage());
        }

        return response()->json([
            'success'  => true,
            'verified' => $verified,
            'errors'   => $errors,
            'message'  => count($verified) . ' participant(s) successfully verified and recorded in HR_0020.',
        ]);
    }
}
