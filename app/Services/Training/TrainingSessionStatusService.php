<?php

namespace App\Services\Training;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\LocalTraining;
use App\Models\Tms\TrainingSession;

class TrainingSessionStatusService
{
    /**
     * Dapatkan semua butiran status sesi untuk modal pengurusan status HG05.
     */
    public function getSessionStatusDetails(string $trs)
    {
        $trsClean = trim($trs);
        $session = LocalTraining::where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean)->first();
        if (!$session) {
            $session = DB::connection('sqlsrv')->table('HR_0026')->where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean)->first();
            if ($session) {
                $session = LocalTraining::create((array)$session);
            }
        }

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found'], 404);
        }

        // Dapatkan status kanonikal TMS jika wujud
        $tmsStatus = DB::table('tms_training_sessions')->where('legacy_trs', $trs)->value('status');

        // Format tarikh & selesaikan butiran
        $sessionData = $session->toArray();

        // Selesaikan TopicNo induk jika tiada
        $topicNo = trim($session->TopicNo ?? '');
        if (empty($topicNo) && !empty($session->OJTNo)) {
            $ojtCode = trim($session->OJTNo);
            $mapping = DB::table('IN_0150H')->where('OJTCodeNo', $ojtCode)->first();
            if ($mapping && !empty(trim($mapping->TopicNo))) {
                $topicNo = trim($mapping->TopicNo);
            }
        }
        
        // Semak juga pemadanan terus TName dalam IN_0150A jika topicNo kosong
        $tNameMatchTopicNo = null;
        if (!empty($session->TName)) {
            $aTopic = DB::table('IN_0150A')->where('Topic', 'LIKE', '%' . trim($session->TName) . '%')->first();
            if ($aTopic) {
                $tNameMatchTopicNo = trim($aTopic->TopicNo);
                if (empty($topicNo)) {
                    $topicNo = $tNameMatchTopicNo;
                }
            }
        }
        $sessionData['TopicNo'] = $topicNo;

        $sessionData['tms_status'] = $tmsStatus;
        $sessionData['TSDate'] = $session->TSDate ? \Carbon\Carbon::parse($session->TSDate)->format('Y-m-d') : null;
        $sessionData['TEDate'] = $session->TEDate ? \Carbon\Carbon::parse($session->TEDate)->format('Y-m-d') : null;
        $sessionData['TrainerName'] = TrainingDetailQueryService::resolveTrainerName($session->Trainer ?? '');

        // Selesaikan penilaian & status kuiz untuk Kaedah Penilaian
        $evals = [];
        $checkTopics = array_filter(array_unique([$topicNo, $tNameMatchTopicNo, trim($session->OJTNo ?? '')]));
        foreach ($checkTopics as $tpNo) {
            $tpClean = trim($tpNo);
            if (empty($tpClean)) continue;

            try {
                $eList = DB::table('IN_0150D')
                    ->where(DB::raw('TRIM(TopicNo)'), $tpClean)
                    ->orWhere('TopicNo', $tpClean)
                    ->pluck('Evaluation')
                    ->toArray();
                if (!empty($eList)) {
                    $evals = array_merge($evals, $eList);
                }
            } catch (\Exception $ex) {}

            try {
                $eListSrv = DB::connection('sqlsrv')->table('IN_0150D')
                    ->where(DB::raw('TRIM(TopicNo)'), $tpClean)
                    ->orWhere('TopicNo', $tpClean)
                    ->pluck('Evaluation')
                    ->toArray();
                if (!empty($eListSrv)) {
                    $evals = array_merge($evals, $eListSrv);
                }
            } catch (\Exception $ex) {}
        }
        $evals = array_map('strtoupper', array_map('trim', array_unique($evals)));

        $hasPaper = false;
        $hasOJob = false;
        $hasNR = false;

        foreach ($evals as $ev) {
            if (strpos($ev, 'PAPER') !== false || strpos($ev, 'WRITTEN') !== false || strpos($ev, 'QUIZ') !== false) {
                $hasPaper = true;
            }
            if (strpos($ev, 'JOB') !== false || strpos($ev, 'OBSERV') !== false || strpos($ev, 'OJT') !== false) {
                $hasOJob = true;
            }
            if (strpos($ev, 'NOT') !== false && strpos($ev, 'REQ') !== false) {
                $hasNR = true;
            }
        }

        // Semak juga medan kaedah (methodology)
        $methodology = strtoupper(trim($session->methodology ?? ''));
        if (strpos($methodology, 'QUIZ') !== false || strpos($methodology, 'PAPER') !== false) {
            $hasPaper = true;
        }
        if (strpos($methodology, 'OJT') !== false || strpos($methodology, 'OBSERV') !== false) {
            $hasOJob = true;
        }

        $sessionData['has_quiz'] = $hasPaper;
        $sessionData['has_ojt'] = $hasOJob;
        $sessionData['has_nr'] = $hasNR;

        // Dapatkan senarai nama peserta
        $participants = [];
        try {
            $pRecords = DB::table('HR_0027 as p')
                ->leftJoin('SY_0100 as e', DB::raw('TRIM(p.EmpNo)'), '=', DB::raw('TRIM(e.EmpNo)'))
                ->where(DB::raw('TRIM(p.TRS)'), $trsClean)
                ->orWhere('p.TRS', $trsClean)
                ->select(
                    'p.EmpNo as empno',
                    'e.EmpName as empname',
                    'e.Dept as dept',
                    'p.Status as status',
                    'p.attended',
                    'p.BudgetCategory as budget_category',
                    'p.Fee as fee',
                    'p.Notes as notes',
                    'p.Registered as registered'
                )
                ->get();

            if ($pRecords->isEmpty()) {
                $pRecords = DB::connection('sqlsrv')->table('HR_0027 as p')
                    ->leftJoin('SY_0100 as e', DB::raw('TRIM(p.EmpNo)'), '=', DB::raw('TRIM(e.EmpNo)'))
                    ->where(DB::raw('TRIM(p.TRS)'), $trsClean)
                    ->orWhere('p.TRS', $trsClean)
                    ->select(
                        'p.EmpNo as empno',
                        'e.EmpName as empname',
                        'e.Dept as dept',
                        'p.Status as status',
                        'p.BudgetCategory as budget_category',
                        'p.Fee as fee',
                        'p.Notes as notes',
                        'p.Registered as registered'
                    )
                    ->get();
            }

            foreach ($pRecords as $pr) {
                $empNoClean = trim($pr->empno ?? '');
                $empNameClean = trim($pr->empname ?? '');
                if (empty($empNameClean)) {
                    $empNameClean = TrainingDetailQueryService::resolveTrainerName($empNoClean);
                }
                $participants[] = [
                    'empno' => $empNoClean,
                    'name' => $empNameClean ?: $empNoClean,
                    'empname' => $empNameClean ?: $empNoClean,
                    'dept' => trim($pr->dept ?? '-'),
                    'deptcode' => trim($pr->dept ?? '-'),
                    'status' => trim($pr->status ?? 'Registered'),
                    'budget_category' => trim($pr->budget_category ?? $session->BudgetCategory ?? ''),
                    'fee' => (float)($pr->fee ?? $session->TrainerFee ?? 0),
                    'notes' => trim($pr->notes ?? ''),
                    'registered' => strtoupper(trim($pr->registered ?? 'NO'))
                ];
            }
        } catch (\Exception $e) {
            Log::error("Failed to load roster in getSessionStatusDetails: " . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'session' => $sessionData,
            'participants' => $participants
        ]);
    }

    /**
     * Simpan kemaskini status sesi (POSTPONED, CANCELLED, ACTIVE, dsb.).
     */
    public function saveSessionStatus(Request $request, string $trs)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'TName' => 'required|string',
            'TSDate' => 'required|date',
            'TEDate' => 'required|date',
            'TSTime' => 'nullable',
            'TETime' => 'nullable',
            'Venue' => 'nullable|string|max:100',
            'TrainerType' => 'required|in:INTERNAL,EXTERNAL',
            'Trainer' => 'nullable|string|max:100',
            'TrainerName' => 'nullable|string|max:200',
            'Target' => 'required|integer|min:1',
            'Status' => 'required|in:OPEN,CLOSED,CANCEL,CANCELLED,POSTPONED,ACTIVE,CONFIRMED,CONCLUDED,IN_PROGRESS,IN-PROGRESS',
            'CancelReason' => 'nullable|string|max:255',
            'PostponedDate' => 'nullable|date',
            'TEE_Status' => 'required|in:Yes,No',
            'BudgetCategory' => 'nullable|string|max:30',
            'TrainerFee' => 'nullable|numeric|min:0',
            'participants' => 'nullable|array',
        ]);

        $participants = collect($request->input('participants', []))
            ->map(function($p) {
                return [
                    'empno' => trim((string)$p['empno']),
                    'status' => trim((string)($p['status'] ?? 'Registered')),
                    'budget_category' => trim((string)($p['budget_category'] ?? '')),
                    'fee' => (float)($p['fee'] ?? 0),
                    'notes' => trim((string)($p['notes'] ?? '')),
                    'registered' => trim((string)($p['registered'] ?? 'NO'))
                ];
            })
            ->filter(fn($p) => !empty($p['empno']))
            ->values();

        $participantCount = $participants->count();
        $actualCount = $participants->filter(fn($p) => in_array($p['status'], ['YES', 'Verified']))->count();

        // Semak sesi dan status sedia ada
        $oldSession = LocalTraining::where('TRS', $trs)->first();
        if (!$oldSession) {
            $oldSession = DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $trs)->first();
        }
        
        $oldStatus = $oldSession ? ($oldSession->Status ?? $oldSession->status ?? 'OPEN') : 'OPEN';
        $oldStatusNormalized = strtoupper(trim($oldStatus));
        $newStatusNormalized = $validated['Status'];

        $dbStatus = $newStatusNormalized;

        $trainerTypeInput = $validated['TrainerType'] === 'EXTERNAL' ? 'EX' : 'IN';
        $trainerInput = strtoupper(trim($validated['Trainer'] ?? ''));
        $trainerNameInput = strtoupper(trim($request->input('TrainerName', '')));

        if ($trainerTypeInput === 'EX') {
            if ((empty($trainerInput) || $trainerInput === 'EXTERNAL') && !empty($trainerNameInput)) {
                $trainerInput = $trainerNameInput;
            }
        }

        $sessionData = [
            'TName' => strtoupper(trim($validated['TName'])),
            'TSDate' => $validated['TSDate'],
            'TEDate' => $validated['TEDate'],
            'TSTime' => $validated['TSTime'] ?? null,
            'TETime' => $validated['TETime'] ?? null,
            'Venue' => strtoupper(trim($validated['Venue'] ?? '')),
            'TrainerType' => $trainerTypeInput,
            'Trainer' => $trainerInput,
            'Target' => $validated['Target'],
            'Register' => $participantCount,
            'Actual' => $actualCount,
            'Status' => $dbStatus,
            'CancelReason' => $validated['CancelReason'] ?? null,
            'PostponedDate' => $validated['PostponedDate'] ?? null,
            'TEE_Status' => $validated['TEE_Status'],
            'BudgetCategory' => $validated['BudgetCategory'] ?? null,
            'TrainerFee' => $validated['TrainerFee'] ?? null,
            'EditUser' => substr($user->EmpNo . '@' . $user->EmpName, 0, 20),
        ];

        DB::beginTransaction();
        DB::connection('sqlsrv')->beginTransaction();

        try {
            $trsClean = trim($trs);
            LocalTraining::where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean)->update($sessionData);
            DB::table('HR_0026')->where(DB::raw('TRIM(TRS)'), $trsClean)->orWhere('TRS', $trsClean)->update($sessionData);

            // Kemaskini TrainingSession TMS
            $tmsStatus = match($dbStatus) {
                'CANCEL', 'CANCELLED'        => 'CANCEL',
                'POSTPONED'                  => 'POSTPONED',
                'CONFIRMED'                  => 'CONFIRMED',
                'IN_PROGRESS', 'IN-PROGRESS' => 'IN_PROGRESS',
                'CONCLUDED', 'CLOSED'        => 'COMPLETED',
                default                      => 'PLANNED'
            };

            try {
                TrainingSession::updateOrCreate(
                    ['legacy_trs' => $trsClean],
                    [
                        'location'       => $validated['Venue'] ?? null,
                        'start_date'     => $validated['TSDate'],
                        'end_date'       => $validated['TEDate'],
                        'start_time'     => $validated['TSTime'] ?? null,
                        'end_time'       => $validated['TETime'] ?? null,
                        'trainer_emp_no' => $validated['Trainer'] ?? null,
                        'target_pax'     => $validated['Target'],
                        'status'         => $tmsStatus,
                        'cancel_reason'  => $validated['CancelReason'] ?? null,
                        'postponed_date' => $validated['PostponedDate'] ?? null,
                    ]
                );
            } catch (\Exception $exTms) {
                Log::warning("TMS TrainingSession sync failed in saveSessionStatus: " . $exTms->getMessage());
            }

            // Kemaskini HR_0026 Legasi
            $legacyData = $sessionData;
            unset($legacyData['BudgetCategory'], $legacyData['TrainerFee'], $legacyData['CancelReason'], $legacyData['PostponedDate']);
            $legacyData['Status'] = $dbStatus;
            try {
                DB::connection('sqlsrv')->table('HR_0026')
                    ->where(DB::raw('TRIM(TRS)'), $trsClean)
                    ->orWhere('TRS', $trsClean)
                    ->update($legacyData);
            } catch (\Exception $ex) {
                Log::warning("Legacy HR_0026 update failed in status save: " . $ex->getMessage());
            }

            // Selaraskan Senarai Peserta HR_0027:
            $oldParticipants = DB::connection('sqlsrv')->table('HR_0027')->where('TRS', $trs)->get();
            if ($oldParticipants->isEmpty()) {
                $oldParticipants = DB::table('HR_0027')->where('TRS', $trs)->get();
            }

            DB::table('HR_0027')->where('TRS', $trs)->delete();
            try {
                DB::connection('sqlsrv')->table('HR_0027')->where('TRS', $trs)->delete();
            } catch (\Exception $ex) {
                Log::warning("Legacy HR_0027 delete failed: " . $ex->getMessage());
            }

            $currentYear = date('Y');
            foreach ($participants as $p) {
                $empNo = strtoupper(trim($p['empno']));
                $rawStatus = strtoupper(trim($p['status'] ?? ''));
                // In HG05 and HG06, every registered staff is marked as "Registered" (attended = 0)
                // Only change to "Attended" if already attended/verified via QR clocking
                $isAlreadyAttended = in_array($rawStatus, ['ATTENDED', 'QR']) || (!empty($p['attended']) && (int)$p['attended'] === 1);
                $isAbsent = in_array($rawStatus, ['NO', 'ABSENT', 'CANCELLED']);
                $pStatus = $isAlreadyAttended ? 'Attended' : ($isAbsent ? 'Absent' : 'Registered');
                $pBudget = $p['budget_category'] ?: null;
                $pFee = $p['fee'] ?: null;
                $pNotes = $p['notes'] ?: null;
                $pReg = $p['registered'] ?: 'NO';

                // Tempatan
                DB::table('HR_0027')->insert([
                    'TRS' => $trs,
                    'EmpNo' => $empNo,
                    'Status' => $pStatus,
                    'attended' => $isAlreadyAttended ? 1 : 0,
                    'BudgetCategory' => $pBudget,
                    'Fee' => $pFee,
                    'Year' => $currentYear,
                    'Notes' => $pNotes,
                    'Registered' => $pReg,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Legasi
                try {
                    DB::connection('sqlsrv')->table('HR_0027')->insert([
                        'TRS' => $trs,
                        'EmpNo' => $empNo,
                        'Status' => $pStatus,
                        'BudgetCategory' => $pBudget,
                        'Fee' => $pFee,
                        'Year' => $currentYear,
                        'Notes' => $pNotes,
                        'Registered' => $pReg,
                        'AddUser' => $user->EmpNo,
                        'AddDate' => now()->format('Y-m-d'),
                        'AddTime' => now()->format('H:i:s'),
                    ]);
                } catch (\Exception $ex) {
                    Log::warning("Legacy HR_0027 insert failed: " . $ex->getMessage());
                }
            }

            // Penyesuaian Belanjawan (HR_0028) pada SQL Server Legasi
            if ($oldStatusNormalized !== 'CLOSED' && $newStatusNormalized === 'CLOSED') {
                foreach ($participants as $p) {
                    if ($p['fee'] > 0 && !empty($p['budget_category'])) {
                        $this->adjustLegacyBudget($currentYear, $p['budget_category'], $p['fee'], 'deduct');
                    }
                }
            } elseif ($oldStatusNormalized === 'CLOSED' && $newStatusNormalized !== 'CLOSED') {
                foreach ($oldParticipants as $op) {
                    $fee = (float)($op->Fee ?? 0);
                    $category = trim($op->BudgetCategory ?? '');
                    if ($fee > 0 && !empty($category)) {
                        $this->adjustLegacyBudget($currentYear, $category, $fee, 'reverse');
                    }
                }
            }

            DB::commit();
            DB::connection('sqlsrv')->commit();

            return response()->json([
                'success' => true,
                'message' => 'Training session status updated successfully.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            DB::connection('sqlsrv')->rollBack();
            Log::error("Error saving session status for $trs: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error saving session status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Laraskan angka belanjawan dalam jadual legasi HR_0028.
     */
    public function adjustLegacyBudget($year, $category, $fee, $action): void
    {
        try {
            $budget = DB::connection('sqlsrv')->table('HR_0028')
                ->where('Year', $year)
                ->first();

            if (!$budget) return;

            $updateData = [];
            $factor = $action === 'deduct' ? 1 : -1;

            if (trim($budget->BudgetA) === $category) {
                $newUsed = (float)($budget->Used_BudgetA ?? 0) + ($fee * $factor);
                $updateData['Used_BudgetA'] = $newUsed;
            } elseif (trim($budget->BudgetB) === $category) {
                $newUsed = (float)($budget->Used_BudgetB ?? 0) + ($fee * $factor);
                $updateData['Used_BudgetB'] = $newUsed;
            } elseif (trim($budget->BudgetC) === $category) {
                $newUsed = (float)($budget->Used_BudgetC ?? 0) + ($fee * $factor);
                $updateData['Used_BudgetC'] = $newUsed;
            }

            if (!empty($updateData)) {
                DB::connection('sqlsrv')->table('HR_0028')
                    ->where('Year', $year)
                    ->update($updateData);
            }
        } catch (\Exception $e) {
            Log::error("Failed to adjust legacy budget in HR_0028: " . $e->getMessage());
        }
    }

    /**
     * Padam sesi latihan (Tahap 04 sahaja).
     */
    public function deleteSession(string $trs)
    {
        $user = Auth::user();
        $userLevelNum = (int)substr($user->getALevel('TEVAL'), 0, 2);
        
        if ($userLevelNum !== 4) {
            return response()->json(['success' => false, 'message' => 'Unauthorized. Only Access Level 04 can delete sessions.'], 403);
        }

        $session = LocalTraining::where('TRS', $trs)->first();
        if ($session && ($session->Status === 'No' || $session->Status === 'CLOSED')) {
            return response()->json(['success' => false, 'message' => 'Delete Process Suspended: Training Session is already CLOSED.'], 400);
        }

        DB::beginTransaction();
        DB::connection('sqlsrv')->beginTransaction();

        try {
            if ($session) {
                $session->delete();
            }

            DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $trs)->delete();
            DB::connection('sqlsrv')->table('HR_0027')->where('TRS', $trs)->delete();

            DB::commit();
            DB::connection('sqlsrv')->commit();

            return response()->json(['success' => true, 'message' => 'Training session deleted successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            DB::connection('sqlsrv')->rollBack();
            Log::error("Error deleting session $trs: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error deleting session: ' . $e->getMessage()], 500);
        }
    }
}
