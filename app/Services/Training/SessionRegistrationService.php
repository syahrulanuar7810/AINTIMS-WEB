<?php

namespace App\Services\Training;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\LocalTraining;
use App\Models\LegacyTraining;
use App\Models\LocalOjtTopic;
use App\Models\TrainingTopic;
use App\Models\OjtCurriculum;
use App\Models\Tms\TrainingSession;
use App\Constants\TrainingTaxonomy;
use App\Services\OrganizationHierarchyService;

class SessionRegistrationService
{
    /**
     * Kumpulkan semua data yang diperlukan untuk paparan Pendaftaran Sesi HG05.
     */
    public function getRegistrationFormData(): array
    {
        $generatedTRS = $this->generateNextTRS();
        $user = Auth::user();
        
        $dSub = DB::table('IN_0150D')
            ->select(
                'TopicNo',
                DB::raw("MAX(CASE WHEN Evaluation = 'NOT REQUIRED' THEN 1 ELSE 0 END) as d_nr"),
                DB::raw("MAX(CASE WHEN Evaluation = 'PRACTICAL TEST' THEN 1 ELSE 0 END) as d_practical"),
                DB::raw("MAX(CASE WHEN Evaluation IN ('PAPER TEST', 'WRITTEN TEST') THEN 1 ELSE 0 END) as d_paper"),
                DB::raw("MAX(CASE WHEN Evaluation = 'ON JOB OBSERVATION' THEN 1 ELSE 0 END) as d_ojob")
            )
            ->groupBy('TopicNo');

        $availableTopics = DB::table('IN_0150A as a')
            ->leftJoin('IN_0150H as h', 'a.TopicNo', '=', 'h.TopicNo')
            ->leftJoin('IN_0150 as m', 'a.TopicNo', '=', 'm.TopicNo')
            ->leftJoinSub($dSub, 'd', 'a.TopicNo', '=', 'd.TopicNo')
            ->select(
                'a.TopicNo',
                DB::raw('MAX(a.Topic) as Topic'),
                DB::raw("MIN(NULLIF(h.OJTCodeNo,'')) as OJTCodeNo"),
                DB::raw('MAX(h.DeptCode) as DeptCode'),
                DB::raw('MAX(h.SectCode) as SectCode'),
                DB::raw('MAX(h.DivCode) as DivCode'),
                DB::raw('MAX(m.Category) as Category'),
                DB::raw("MAX(CASE WHEN m.Eva_NR = 'Y' OR m.Eva_NR = '1' OR d.d_nr = 1 THEN 1 ELSE 0 END) as Eva_NR"),
                DB::raw("MAX(CASE WHEN m.Eva_Practical = 'Y' OR m.Eva_Practical = '1' OR d.d_practical = 1 THEN 1 ELSE 0 END) as Eva_Practical"),
                DB::raw("MAX(CASE WHEN m.Eva_Paper = 'Y' OR m.Eva_Paper = '1' OR d.d_paper = 1 THEN 1 ELSE 0 END) as Eva_Paper"),
                DB::raw("MAX(CASE WHEN m.Eva_OJob = 'Y' OR m.Eva_OJob = '1' OR d.d_ojob = 1 THEN 1 ELSE 0 END) as Eva_OJob")
            )
            ->whereNotNull('a.TopicNo')
            ->where('a.TopicNo', '!=', '')
            ->groupBy('a.TopicNo')
            ->orderBy('a.TopicNo')
            ->paginate(6);
            
        $aTopics = DB::table('IN_0150A')
            ->select(DB::raw('LOWER(TRIM(Topic)) as clean_topic'), DB::raw('MIN(TRIM(TopicNo)) as TopicNo'))
            ->whereNotNull('Topic')
            ->where(DB::raw('TRIM(Topic)'), '!=', '')
            ->groupBy(DB::raw('LOWER(TRIM(Topic))'));

        $mainTopics = DB::table('IN_0150')
            ->select(DB::raw('LOWER(TRIM(Topic)) as clean_topic'), DB::raw('MIN(TRIM(TopicNo)) as TopicNo'))
            ->whereNotNull('Topic')
            ->where(DB::raw('TRIM(Topic)'), '!=', '')
            ->groupBy(DB::raw('LOWER(TRIM(Topic))'));

        $topicSub = $aTopics->union($mainTopics);

        $recentTrainings = LocalTraining::leftJoinSub($topicSub, 'a', DB::raw('LOWER(TRIM(HR_0026.TName))'), '=', 'a.clean_topic')
            ->leftJoin('IN_0150H as h', function($join) {
                $join->on('a.TopicNo', '=', 'h.TopicNo')
                     ->on('HR_0026.OJTNo', '=', 'h.OJTCodeNo');
            })
            ->leftJoin('tms_training_sessions as tms', 'HR_0026.TRS', '=', 'tms.legacy_trs')
            ->select('HR_0026.*', DB::raw("COALESCE(CASE WHEN HR_0026.OJTNo LIKE 'TR%' THEN TRIM(HR_0026.OJTNo) END, h.TopicNo, a.TopicNo) as TopicNo"), 'tms.status as tms_status')
            ->whereDate('HR_0026.TSDate', '>=', '2022-01-01')
            ->orderByDesc('HR_0026.created_at')
            ->orderByDesc('HR_0026.TSDate')
            ->get();

        $recentTrainings->transform(function($s) {
            $s->TName = mb_strtoupper(trim($s->TName ?? ''));
            $s->TRS = mb_strtoupper(trim($s->TRS ?? ''));
            $s->Venue = mb_strtoupper(trim($s->Venue ?? ''));
            $s->Trainer = mb_strtoupper(trim($s->Trainer ?? ''));
            $s->formattedDate = !empty($s->TSDate) ? \Carbon\Carbon::parse($s->TSDate)->format('d/M/Y') : '-';
            
            // Sandaran bagi TopicNo jika masih kosong
            if (empty($s->TopicNo)) {
                $cleanTitle = trim($s->TName ?? '');
                if (!empty($cleanTitle)) {
                    $cleanSingular = rtrim(strtolower($cleanTitle), 's');
                    $match = DB::table('IN_0150A')
                        ->where(function($q) use ($cleanSingular) {
                            $q->where(DB::raw('LOWER(TRIM(Topic))'), $cleanSingular)
                              ->orWhere(DB::raw('LOWER(TRIM(Topic))'), $cleanSingular . 's');
                        })->value('TopicNo');
                    if (!$match) {
                        $match = DB::table('IN_0150')
                            ->where(function($q) use ($cleanSingular) {
                                $q->where(DB::raw('LOWER(TRIM(Topic))'), $cleanSingular)
                                  ->orWhere(DB::raw('LOWER(TRIM(Topic))'), $cleanSingular . 's');
                            })->value('TopicNo');
                    }
                    if ($match) {
                        $s->TopicNo = trim($match);
                    }
                }
            }

            $rawOjt = trim($s->OJTNo ?? '');
            $isPlaceholder = in_array(strtoupper($rawOjt), ['', '-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']) || preg_match('/^TR\d+/i', $rawOjt);
            $hasExplicitOjt = !$isPlaceholder && str_starts_with(strtoupper($rawOjt), 'OJT-');
            
            // Selesaikan OJT secara automatik daripada IN_0150H untuk latihan Dalaman jika tidak dinyatakan secara jelas
            $matchedOjt = $hasExplicitOjt ? $rawOjt : null;
            $tp = trim($s->TopicNo ?? '');
            if (!$matchedOjt && !empty($tp)) {
                $pRow = DB::table('HR_0027')->where('TRS', $s->TRS)->first();
                if ($pRow) {
                    $pEmpNo = trim($pRow->EmpNo ?? $pRow->empno ?? '');
                    $pEmp = DB::table('SY_0100')->where('EmpNo', $pEmpNo)->orWhere('empno', $pEmpNo)->first();
                    if ($pEmp) {
                        $pDept = trim($pEmp->Dept ?? $pEmp->dept ?? $pEmp->deptcode ?? '');
                        $pSect = trim($pEmp->seccode ?? $pEmp->Sec ?? $pEmp->section_code ?? '');
                        $pPost = trim($pEmp->postcode ?? $pEmp->Post ?? $pEmp->post ?? '');
                        $matchedRow = DB::table('IN_0150H')
                            ->where(DB::raw('TRIM(TopicNo)'), $tp)
                            ->where('DeptCode', $pDept)
                            ->where('SectCode', $pSect)
                            ->where('Position', $pPost)
                            ->where('OJTCodeNo', 'LIKE', 'OJT-%')
                            ->first();
                        if ($matchedRow) {
                            $matchedOjt = trim($matchedRow->OJTCodeNo);
                        }
                    }
                }
                if (!$matchedOjt) {
                    $firstOjt = DB::table('IN_0150H')
                        ->where(DB::raw('TRIM(TopicNo)'), $tp)
                        ->where('OJTCodeNo', 'LIKE', 'OJT-%')
                        ->first();
                    if ($firstOjt) {
                        $matchedOjt = trim($firstOjt->OJTCodeNo);
                    }
                }
            }

            $s->OJTNo = $matchedOjt;
            $rawTrainerType = strtoupper(trim($s->TrainerType ?? ''));
            $isExternal = in_array($rawTrainerType, ['EX', 'EXTERNAL']);
            $isExi = ($rawTrainerType === 'EXI');

            if ($hasExplicitOjt) {
                $s->displayType = 'OJT';
            } elseif ($isExi) {
                $s->displayType = 'INHOUSE_EXT';
            } elseif ($isExternal) {
                $s->displayType = 'EXTERNAL';
            } else {
                $s->displayType = 'INTERNAL';
            }

            $s->Register = DB::table('HR_0027')
                ->where('TRS', $s->TRS)
                ->whereNotIn('Status', ['Absent', 'ABSENT', 'CANCELLED', 'NO', 'No'])
                ->where('EmpNo', 'NOT LIKE', 'NO PARTICIPANT%')
                ->where('EmpNo', 'NOT LIKE', '%PARTICIPANTS%')
                ->count();
            return $s;
        });
            
        $ojtTopics = DB::table('IN_0150H as h')
            ->leftJoin('IN_0150A as a', DB::raw('TRIM(h.TopicNo)'), '=', DB::raw('TRIM(a.TopicNo)'))
            ->select('h.OJTCodeNo', 'h.TopicNo', 'a.Topic')
            ->whereNotNull('h.OJTCodeNo')
            ->where(DB::raw('TRIM(h.OJTCodeNo)'), '!=', '')
            ->distinct()
            ->orderBy('h.OJTCodeNo')
            ->get();
        
        // Dapatkan lokasi (venue) dan jurulatih luar untuk pelengkapan automatik
        $venues = DB::table('venues')->orderBy('name')->get();
        $externalTrainers = DB::table('external_trainers')->orderBy('name')->get();

        // Data organisasi yang diseragamkan
        $orgData = OrganizationHierarchyService::getOrgData();
        $divisions   = collect($orgData['divisions'])->map(fn($r) => (object) $r);
        $departments = collect($orgData['departments'])->map(fn($r) => (object) $r);
        $sections    = collect($orgData['sections'])->map(fn($r) => (object) $r);
        $divSecMap   = $orgData['divSecMap'];
        $divToDept   = $orgData['divToDept'] ?? [];
        $deptToSec   = $orgData['deptToSec'] ?? [];
        
        return compact(
            'generatedTRS', 'availableTopics', 'recentTrainings', 'ojtTopics', 
            'venues', 'externalTrainers', 'divisions', 'departments', 'sections',
            'divSecMap', 'divToDept', 'deptToSec'
        );
    }

    /**
     * Hasilkan atau tambahkan jujukan TRS unik seterusnya daripada SY_0040.
     */
    public function generateNextTRS(bool $increment = false): string
    {
        $yearSuffix = date('y');
        $user = Auth::user();
        
        // Gunakan SY_0040 Legasi (Punca Kebenaran) untuk mengelakkan nombor TRS berganda
        if ($increment) {
            return DB::connection('sqlsrv')->transaction(function() use ($yearSuffix, $user) {
                $sequence = DB::connection('sqlsrv')->table('SY_0040')
                    ->where('MSYO', 'Training Session')
                    ->where('KEYCD1', $yearSuffix)
                    ->lockForUpdate()
                    ->first();

                if (!$sequence) {
                    return "ERR" . $yearSuffix . "00000";
                }

                $nextSeq = $sequence->MSEQ + 1;
                $prefix = trim($sequence->KEYCD2);
                $trs = $prefix . $yearSuffix . str_pad($nextSeq, 5, '0', STR_PAD_LEFT);
                while (
                    DB::table('HR_0026')->where('TRS', $trs)->exists() ||
                    DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $trs)->exists()
                ) {
                    $nextSeq++;
                    $trs = $prefix . $yearSuffix . str_pad($nextSeq, 5, '0', STR_PAD_LEFT);
                }

                // Kemaskini Punca Kebenaran (Legasi)
                DB::connection('sqlsrv')->table('SY_0040')
                    ->where('MSYO', 'Training Session')
                    ->where('KEYCD1', $yearSuffix)
                    ->update([
                        'MSEQ' => $nextSeq,
                        'LOCKBY' => $user ? substr($user->EmpNo . '@' . $user->EmpName, 0, 20) : 'SYSTEM'
                    ]);

                // Selaraskan ke Jadual Cermin Tempatan
                DB::table('SY_0040')
                    ->where('MSYO', 'Training Session')
                    ->where('KEYCD1', $yearSuffix)
                    ->update([
                        'MSEQ' => $nextSeq,
                        'LOCKBY' => $user ? substr($user->EmpNo . '@' . $user->EmpName, 0, 20) : 'SYSTEM'
                    ]);

                return $trs;
            });
        }

        // Hanya mengambil data untuk paparan (menggunakan Legasi untuk ketepatan mutlak)
        try {
            $sequence = DB::connection('sqlsrv')->table('SY_0040')
                ->where('MSYO', 'Training Session')
                ->where('KEYCD1', $yearSuffix)
                ->first();
        } catch (\Exception $e) {
            // Sandaran ke tempatan jika legasi tidak dapat dibaca
            $sequence = DB::table('SY_0040')
                ->where('MSYO', 'Training Session')
                ->where('KEYCD1', $yearSuffix)
                ->first();
        }

        if (!$sequence) {
            return "ERR" . $yearSuffix . "00000";
        }

        $nextSeq = $sequence->MSEQ + 1;
        $prefix = trim($sequence->KEYCD2);
        $trs = $prefix . $yearSuffix . str_pad($nextSeq, 5, '0', STR_PAD_LEFT);
        while (
            DB::table('HR_0026')->where('TRS', $trs)->exists() ||
            DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $trs)->exists()
        ) {
            $nextSeq++;
            $trs = $prefix . $yearSuffix . str_pad($newSeq = $nextSeq, 5, '0', STR_PAD_LEFT);
        }

        return $trs;
    }

    /**
     * Simpan sesi latihan legasi (borang cipta standard).
     */
    public function storeLegacySession(Request $request)
    {
        $yearSuffix = date('y');
        $user = Auth::user();
        
        $validated = $request->validate([
            'TName' => 'required',
            'TSDate' => 'required|date',
            'TEDate' => 'required|date',
            'TSTime' => 'nullable',
            'TETime' => 'nullable',
            'Venue' => 'nullable',
            'TrainerType' => 'required|in:Internal,External',
            'Trainer' => 'nullable',
            'Target' => 'required|integer|min:1',
            'Status' => 'nullable|in:Yes,No,OPEN,CLOSED',
            'TEE_Status' => 'required|in:Yes,No',
            'OJTNo' => 'nullable|string|max:20',
            'participants' => 'nullable|array',
        ]);

        $participants = collect($request->input('participants', []))
            ->map(fn($empNo) => trim((string) $empNo))
            ->filter(fn($empNo) => !empty($empNo) && !str_starts_with(strtoupper($empNo), 'NO PARTICIPANT'))
            ->unique()
            ->values();
        $participantCount = $participants->count();

        if ($participantCount > (int) $validated['Target']) {
            $message = "Participant count ({$participantCount}) cannot exceed PAX limit ({$validated['Target']}).";

            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->withInput()->with('error', $message);
        }

        // Mulakan transaksi pada kedua-dua pangkalan data
        DB::beginTransaction(); // MySQL Tempatan
        DB::connection('sqlsrv')->beginTransaction();

        try {
            // 1. Dapatkan dan kunci jujukan dalam SY_0040 Legasi (Punca Kebenaran)
            $sequence = DB::connection('sqlsrv')->table('SY_0040')
                ->where('MSYO', 'Training Session')
                ->where('KEYCD1', $yearSuffix)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                throw new \Exception("Sequence for 'Training Session' and year $yearSuffix not found in Legacy SY_0040.");
            }

            $currentMSEQ = $sequence->MSEQ;
            $prefix = trim($sequence->KEYCD2);
            $finalTRS = $prefix . $yearSuffix . str_pad($currentMSEQ + 1, 5, '0', STR_PAD_LEFT);

            $sessionData = $validated;
            $sessionData['TRS'] = $finalTRS;
            $sessionData['Register'] = $participantCount;
            $sessionData['Actual'] = $participantCount;
            $sessionData['OJTNo'] = $request->input('OJTNo');
            $sessionData['AddUser'] = substr($user->EmpNo . '@' . $user->EmpName, 0, 20);
            
            // Petakan TrainerType ke kod pendek untuk keserasian DB (Pembetulan Pemotongan Aksara)
            $sessionData['TrainerType'] = ($validated['TrainerType'] === 'External') ? 'EX' : 'IN';
            
            // Status sesi awal ialah OPEN.
            $sessionData['Status'] = 'OPEN';
            unset($sessionData['participants']);

            // 2. Simpan Sesi ke tempatan (HR_0026).
            LocalTraining::create($sessionData);
            
            // Sandaran untuk Legasi (hanya jika sambungan berfungsi, selainnya log dan teruskan)
            try {
                $legacyData = $sessionData;
                $legacyData['Status'] = 'Yes';
                LegacyTraining::create($legacyData);
            } catch (\Exception $ex) {
                Log::warning("Legacy HR_0026 update failed: " . $ex->getMessage());
            }

            // Cipta Sesi TMS untuk mencerminkan dan mengisi pangkalan data
            $moduleId = null;
            if ($request->filled('OJTNo')) {
                $moduleId = DB::table('tms_training_modules')
                    ->where('code', trim($request->input('OJTNo')))
                    ->value('id');
            }
            if (!$moduleId) {
                $moduleId = DB::table('tms_training_modules')
                    ->where('title', trim($validated['TName']))
                    ->value('id');
            }
            if (!$moduleId) {
                $tmsModule = \App\Models\Tms\TrainingModule::firstOrCreate(
                    ['title' => trim($validated['TName'])],
                    [
                        'code'               => trim($request->input('OJTNo')) ?: 'MOD-' . substr(md5($validated['TName']), 0, 6),
                        'category'           => ($validated['TrainerType'] === 'External') ? 'EXTERNAL' : 'INTERNAL',
                        'sub_type'           => $request->filled('OJTNo') ? 'TECHNICAL_OJT' : (($validated['TrainerType'] === 'External') ? 'EXTERNAL_GENERAL' : 'COMPULSORY_GMP'),
                        'passing_score'      => 80,
                        'max_resits'         => 2,
                        'resit_window_days'  => 7,
                        'tee_required'       => ($validated['TEE_Status'] === 'Yes') ? 1 : 0,
                        'tee_due_days'       => 60,
                        'is_active'          => 1,
                    ]
                );
                $moduleId = $tmsModule->id;
            }

            TrainingSession::create([
                'module_id'               => $moduleId,
                'legacy_trs'              => $finalTRS,
                'trainer_emp_no'          => $validated['Trainer'] ?? null,
                'trainer_type'            => ($validated['TrainerType'] === 'External') ? 'EX' : 'IN',
                'external_provider_name'  => ($validated['TrainerType'] === 'External') ? ($validated['Trainer'] ?? null) : null,
                'location'                => $validated['Venue'] ?? null,
                'start_date'              => $validated['TSDate'],
                'end_date'                => $validated['TEDate'],
                'start_time'              => $validated['TSTime'] ?? null,
                'end_time'                => $validated['TETime'] ?? null,
                'target_pax'              => $validated['Target'],
                'registered_pax'          => $participantCount,
                'actual_pax'              => 0,
                'status'                  => 'PLANNED',
                'trainer_fee'             => 0,
                'budget_category'         => null,
                'created_by'              => $user->EmpNo,
            ]);

            // 3. Simpan peserta pilihan yang didaftarkan oleh TnD ke kedua-dua (HR_0027)
            foreach ($participants as $empNo) {
                DB::table('HR_0027')->insert([
                    'TRS' => $finalTRS,
                    'EmpNo' => $empNo,
                    'Status' => 'Registered',
                    'attended' => 0,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]);

                try {
                    DB::connection('sqlsrv')->table('HR_0027')->insert([
                        'TRS' => $finalTRS,
                        'EmpNo' => $empNo,
                        'Status' => 'Registered',
                        'AddUser' => $user->EmpNo,
                        'AddDate' => now()->format('Y-m-d'),
                        'AddTime' => now()->format('H:i:s'),
                    ]);
                } catch (\Exception $ex) {
                    Log::warning("Legacy HR_0027 update failed: " . $ex->getMessage());
                }
            }

            // Selaraskan rekod penilaian dalam te_0001 jika TEE_Status adalah Yes
            if ($validated['TEE_Status'] === 'Yes' && count($participants) > 0) {
                $endDate = !empty($sessionData['TEDate']) ? $sessionData['TEDate'] : ($sessionData['TSDate'] ?? now()->format('Y-m-d'));
                $obsMonths = 6;
                $dtIssued = \Carbon\Carbon::parse($endDate)->addMonths($obsMonths);
                $dueDate = clone $dtIssued;
                $dueDate->addDays(14);

                foreach ($participants as $empNo) {
                    try {
                        if ($existingSession && \App\Models\Evaluation::where('empno', $empNo)
                            ->where('topic', $existingSession->TName)->where('entryin', $existingSession->TSDate)->exists()) {
                            continue;
                        }
                        $emp = DB::table('SY_0050')->where('EmpNo', $empNo)->first();
                        if (!$emp) {
                            $emp = DB::connection('sqlsrv')->table('SY_0050')->where('EmpNo', $empNo)->first();
                        }

                        $superCode = trim($emp->SuperCode ?? '');
                        $superEmp = null;
                        if ($superCode) {
                            $superEmp = DB::table('SY_0050')->where('EmpNo', $superCode)->first();
                            if (!$superEmp) {
                                $superEmp = DB::connection('sqlsrv')->table('SY_0050')->where('EmpNo', $superCode)->first();
                            }
                        }

                        $existingEval = \App\Models\Evaluation::where('empno', $empNo)
                            ->where('topic', $sessionData['TName'])
                            ->where('entryin', $sessionData['TSDate'])
                            ->first();

                        if (!$existingEval) {
                            $lastId = \App\Models\Evaluation::max('teid') ?? 0;
                            $refnum = 'TEE' . date('y') . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);
                        } else {
                            $refnum = $existingEval->refnum;
                        }

                        \App\Models\Evaluation::updateOrCreate(
                            [
                                'empno' => $empNo,
                                'topic' => $sessionData['TName'],
                                'entryin' => $sessionData['TSDate']
                            ],
                            [
                                'refnum'    => $refnum,
                                'fullname'  => trim($emp->EmpName ?? $empNo),
                                'dept'      => trim($emp->DeptCode ?? ''),
                                'sec'       => trim($emp->SecCode ?? ''),
                                'tcategory' => 'External',
                                'entryout'  => $endDate,
                                'status'    => 'To Evaluate',
                                'dtissued'  => $dtIssued->format('Y-m-d'),
                                'duedate'   => $dueDate->format('Y-m-d'),
                                'eemp'      => $superCode ?: null,
                                'ename'     => $superEmp ? trim($superEmp->EmpName) : null,
                                'eemail'    => $superEmp ? trim($superEmp->Email ?? '') : null,
                                'tduration' => '1',
                                'radiocom'  => 'On the job observation',
                                'remarkhr'  => null,
                                'tresult'   => null
                            ]
                        );
                    } catch (\Exception $exTe) {
                        Log::warning("te_0001 sync warning for {$empNo}: " . $exTe->getMessage());
                    }
                }
            }

            // 4. Kemaskini Jujukan dalam kedua-dua Legasi (Kebenaran) dan Tempatan (Cermin)
            $newMSEQ = $currentMSEQ + 1;
            $updateData = [
                'MSEQ' => $newMSEQ,
                'LOCK' => 1,
                'LOCKBY' => substr($user->EmpNo . '@' . $user->EmpName, 0, 20)
            ];

            DB::connection('sqlsrv')->table('SY_0040')
                ->where('MSYO', 'Training Session')
                ->where('KEYCD1', $yearSuffix)
                ->update($updateData);

            DB::table('SY_0040')
                ->where('MSYO', 'Training Session')
                ->where('KEYCD1', $yearSuffix)
                ->update($updateData);

            // 5. Lakukan komit tempatan
            DB::commit();
            
            // Lakukan komit pelayan jauh (remote)
            DB::connection('sqlsrv')->commit();

            $savedTraining = LocalTraining::where('TRS', $finalTRS)->first();

            if (request()->ajax()) {
                return response()->json([
                    'success' => true, 
                    'message' => "Success: Training '{$validated['TName']}' has been opened for registration. TRS: $finalTRS",
                    'next_trs' => $this->generateNextTRS(),
                    'training' => $savedTraining ? [
                        'TRS' => $savedTraining->TRS,
                        'TName' => $savedTraining->TName,
                        'TSDate' => $savedTraining->TSDate,
                        'TEDate' => $savedTraining->TEDate,
                        'Venue' => $savedTraining->Venue,
                        'Trainer' => $savedTraining->Trainer,
                        'Target' => (int) $savedTraining->Target,
                        'Register' => (int) $savedTraining->Register,
                        'Actual' => (int) $savedTraining->Actual,
                        'Status' => $savedTraining->Status,
                    ] : null,
                ]);
            }

            return redirect()->route('training.index')->with('success', "Training session $finalTRS for '{$validated['TName']}' opened successfully.");

        } catch (\Exception $e) {
            DB::connection('sqlsrv')->rollBack();
            DB::rollBack();
            Log::error("Error creating training session: " . $e->getMessage());
            
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
            }
            
            return back()->withInput()->with('error', 'Error generating session: ' . $e->getMessage());
        }
    }

    /**
     * Simpan atau kemaskini sesi latihan (HG05).
     */
    public function storeSessionRegistration(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'TRS' => 'nullable|string',
            'TName' => 'required|string',
            'TSDate' => 'required|date',
            'TEDate' => 'required|date',
            'TSTime' => 'nullable',
            'TETime' => 'nullable',
            'Target' => 'required|integer|min:1',
            'TrainingType' => 'required|string',
            'OJTNo' => 'nullable|string|max:20',
            'TopicNo' => 'nullable|string',
            'TEERequired' => 'required|in:YES,NO',
            'Venue' => 'nullable|string|max:100',
            'TrainerType' => 'required|in:INTERNAL,EXTERNAL,EXI',
            'TrainerEmpNo' => 'nullable|string|max:50',
            'TrainerNameInt' => 'nullable|string|max:100',
            'TrainerSalutation' => 'nullable|string|max:20',
            'TrainerNameExt' => 'nullable|string|max:100',
            'TrainerField' => 'nullable|string|max:100',
            'EvaluationType' => 'nullable|string|max:50',
            'BudgetCategory' => 'nullable|string|max:30',
            'TrainerFee' => 'nullable|numeric|min:0',
            'participants' => 'nullable|array',
            'participants.*' => 'string',
            'removed_participants' => 'sometimes|array',
            'removed_participants.*' => 'string',
        ]);

        $participants = collect($request->input('participants', []))
            ->map(fn($empNo) => strtoupper(trim((string) $empNo)))
            ->filter(fn($empNo) => !empty($empNo) && !str_starts_with(strtoupper($empNo), 'NO PARTICIPANT'))
            ->unique()
            ->values();
        $participantCount = $participants->count();

        // Semak Sasaran Peserta (Target)
        if ($participantCount > (int) $validated['Target']) {
            return response()->json([
                'success' => false,
                'message' => "Participant count ({$participantCount}) cannot exceed target limit ({$validated['Target']})."
            ], 422);
        }

        $isEdit = $request->filled('TRS') && $validated['TRS'] !== 'NEW' && $validated['TRS'] !== '';
        $existingSession = $isEdit ? LocalTraining::where('TRS', $validated['TRS'])->first() : null;
        if ($isEdit && !$existingSession) {
            return response()->json(['success' => false, 'message' => 'Training session not found.'], 404);
        }

        $normalizedType = TrainingTaxonomy::normalize($validated['TrainingType']);
        $isSkill = $normalizedType === 'SKILL';
        $ojtVal = $isSkill ? '' : strtoupper(trim($validated['OJTNo'] ?? ''));
        $trainingTitle = trim($validated['TName']);

        // Sahkan Topik OJT wujud dalam IN_0150H, IN_0150, atau IN_0150A
        if ($normalizedType === TrainingTaxonomy::TYPE_OJT) {
            $topicNo = strtoupper(trim($validated['TopicNo'] ?? ''));
            if ($ojtVal === '') $ojtVal = $topicNo;
            if ($ojtVal === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Select a catalog topic when Training Type is OJT.'
                ], 422);
            }

            $linkedTopic = DB::table('IN_0150H')
                ->where(function ($query) use ($ojtVal) {
                    $query->whereRaw('TRIM(OJTCodeNo) = ?', [$ojtVal])->orWhereRaw('TRIM(TopicNo) = ?', [$ojtVal]);
                })
                ->when($topicNo !== '', fn ($query) => $query->whereRaw('TRIM(TopicNo) = ?', [$topicNo]))
                ->value('TopicNo');
            $masterTopicNo = trim($linkedTopic ?? $ojtVal);
            $masterTopic = DB::table('IN_0150A')->whereRaw('TRIM(TopicNo) = ?', [$masterTopicNo])->first()
                ?? LocalOjtTopic::whereRaw('TRIM(TopicNo) = ?', [$masterTopicNo])->first();
            if (!$linkedTopic && !($masterTopic && ($topicNo === '' || $topicNo === $ojtVal))) {
                return response()->json([
                    'success' => false,
                    'message' => 'The selected topic and OJT code do not match the training catalog.'
                ], 422);
            }
            $trainingTitle = trim($masterTopic->Topic ?? '') ?: $trainingTitle;
        }
        
        // Petakan medan dan tukarkan nilai teks ke huruf besar bagi mematuhi piawaian legasi
        $sessionData = [];
        $sessionData['TName'] = strtoupper($trainingTitle);
        $sessionData['TSDate'] = $validated['TSDate'];
        $sessionData['TEDate'] = $validated['TEDate'];
        $sessionData['TSTime'] = ($validated['TSTime'] ?? null) ?: null;
        $sessionData['TETime'] = ($validated['TETime'] ?? null) ?: null;
        $sessionData['Venue'] = strtoupper(trim($validated['Venue'] ?? ''));

        // Normalisasi TrainingType mengikut TnD Taxonomy
        $taxonomyAll = TrainingTaxonomy::all();
        $typeDef = $taxonomyAll[$normalizedType] ?? null;

        $isTee = TrainingTaxonomy::requiresTee($normalizedType) || ($validated['TEERequired'] ?? 'NO') === 'YES';
        $isExternalType = $isSkill ? $validated['TrainerType'] !== 'INTERNAL' : str_starts_with($normalizedType, 'EXTERNAL') || in_array($normalizedType, ['INHOUSE_EXT', 'PUBLIC', 'WEBINAR']);
        $category = $typeDef['category'] ?? ($isExternalType ? TrainingTaxonomy::CATEGORY_EXTERNAL : TrainingTaxonomy::CATEGORY_INTERNAL);
        $delivery = $typeDef['default_mode'] ?? 'WORKPLACE';
        $requiredForm = TrainingTaxonomy::getAttendanceFormCode($normalizedType, (int) $validated['Target']);

        if ($normalizedType === TrainingTaxonomy::TYPE_INHOUSE_EXT || $normalizedType === TrainingTaxonomy::TYPE_PUBLIC) {
            $requiredForm = TrainingTaxonomy::FORM_FY029;
        }

        $sessionData['training_type'] = $normalizedType;
        $sessionData['training_category'] = $category;
        $sessionData['delivery_mode'] = $delivery;
        $sessionData['required_form_code'] = $requiredForm;

        // Legacy TrainerType mapping (IN, EX, EXI)
        $isExi = ($normalizedType === TrainingTaxonomy::TYPE_INHOUSE_EXT || ($validated['TrainerType'] ?? '') === 'EXI');
        $isExt = $validated['TrainerType'] === 'EXTERNAL' || (!$isSkill && ($isTee || $category === TrainingTaxonomy::CATEGORY_EXTERNAL));
        
        if ($isExi) {
            $sessionData['TrainerType'] = 'EXI';
        } elseif ($isExt) {
            $sessionData['TrainerType'] = 'EX';
        } else {
            $sessionData['TrainerType'] = 'IN';
        }
        
        // Petakan nama Jurulatih dalam huruf besar
        if (!$isExt && !$isExi) {
            $trainerEmpNo = strtoupper(trim($validated['TrainerEmpNo'] ?? ''));
            $trainerNameInt = strtoupper(trim($validated['TrainerNameInt'] ?? ''));
            $sessionData['Trainer'] = $trainerEmpNo ?: $trainerNameInt;
        } else {
            $salut = strtoupper(trim($validated['TrainerSalutation'] ?? ''));
            $name = strtoupper(trim($validated['TrainerNameExt'] ?? ''));
            if (empty($name)) {
                $name = strtoupper(trim($validated['TrainerNameInt'] ?? ''));
            }
            $sessionData['Trainer'] = $salut ? "$salut $name" : $name;
        }

        $sessionData['Target'] = $validated['Target'];
        $sessionData['Register'] = $participantCount;
        $sessionData['Actual'] = $existingSession ? (int) $existingSession->Actual : $participantCount;
        
        // Status: Lalai kepada OPEN untuk sesi baharu. Jika menyunting, kekalkan status sedia ada melainkan ditentukan
        if ($isEdit) {
            $currentStatus = $existingSession->Status ?? 'OPEN';
            $sessionData['Status'] = $request->input('Status', $currentStatus);
        } else {
            $sessionData['Status'] = 'OPEN';
        }
        
        $sessionData['TEE_Status'] = $isTee ? 'Yes' : 'No';
        $sessionData['methodology'] = strtoupper(trim($validated['EvaluationType'] ?? ''));
        $sessionData['OJTNo'] = $ojtVal !== '' ? $ojtVal : null;
        $sessionData['BudgetCategory'] = $validated['BudgetCategory'] ?? null;
        $sessionData['TrainerFee'] = $validated['TrainerFee'] ?? null;

        $validLegacyCols = [
            'TRS', 'TName', 'TSDate', 'TEDate', 'TSTime', 'TETime', 
            'Venue', 'TrainerType', 'Trainer', 'Target', 'Register', 
            'Actual', 'Status', 'OJTNo', 'AddUser', 'AddDate', 'AddTime', 
            'EditUser', 'EditDate', 'EditTime'
        ];

        // Mulakan Transaksi pada kedua-dua sambungan
        DB::beginTransaction();
        $sqlsrvTx = false;
        try {
            DB::connection('sqlsrv')->beginTransaction();
            $sqlsrvTx = true;
        } catch (\Exception $ex) {
            Log::warning("Legacy SQLSRV beginTransaction failed: " . $ex->getMessage());
        }

        try {
            if ($isEdit) {
                $trs = $validated['TRS'];
                $roster = DB::table('HR_0027')->where('TRS', $trs)->lockForUpdate()->pluck('EmpNo');
                $currentParticipants = $roster->map(fn ($number) => strtoupper(trim($number)))
                    ->filter(fn ($number) => $number !== '' && !str_starts_with($number, 'NO PARTICIPANT'))->unique();
                $removedParticipants = array_key_exists('removed_participants', $validated)
                    ? collect($validated['removed_participants'])->map(fn ($number) => strtoupper(trim($number)))->diff($participants)
                    : $currentParticipants->diff($participants);
                if ($request->has('participants')) {
                    $participants = $currentParticipants->diff($removedParticipants)->merge($participants)->unique()->values();
                    if ($participants->count() > (int) $validated['Target']) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['Target' => 'Capacity cannot be lower than the current participant count.']);
                    }
                    $this->syncRegistrationRoster($trs, $participants, $removedParticipants, $user->EmpNo);
                    $sessionData['Register'] = $participants->count();
                } else {
                    $participants = $currentParticipants;
                    $sessionData['Register'] = $existingSession->Register;
                }
                $sessionData['EditUser'] = substr($user->EmpNo . '@' . $user->EmpName, 0, 20);
                
                // Kemaskini HR_0026 Tempatan dan Legasi
                LocalTraining::where('TRS', $trs)->update($sessionData);
                
                $legacyData = [];
                foreach ($sessionData as $k => $v) {
                    if (in_array($k, $validLegacyCols)) {
                        $legacyData[$k] = $v;
                    }
                }
                try {
                    DB::connection('sqlsrv')->table('HR_0026')
                        ->where('TRS', $trs)
                        ->update($legacyData);
                } catch (\Exception $ex) {
                    Log::warning("Legacy HR_0026 update failed during edit: " . $ex->getMessage());
                }

            } else {
                // Hasilkan jujukan seterusnya
                $yearSuffix = date('y');
                $sequence = null;
                try {
                    $sequence = DB::connection('sqlsrv')->table('SY_0040')
                        ->where('MSYO', 'Training Session')
                        ->where('KEYCD1', $yearSuffix)
                        ->lockForUpdate()
                        ->first();
                } catch (\Exception $ex) {}
                $localSequence = DB::table('SY_0040')->where('MSYO', 'Training Session')
                    ->where('KEYCD1', $yearSuffix)->lockForUpdate()->first();
                $sequence ??= $localSequence;

                if (!$sequence) {
                    throw new \Exception("Sequence for 'Training Session' and year $yearSuffix not found in SY_0040.");
                }

                $currentMSEQ = max((int) $sequence->MSEQ, (int) ($localSequence->MSEQ ?? 0));
                $prefix = trim($sequence->KEYCD2);

                // Gelung selamat untuk mencari nombor TRS seterusnya yang belum digunakan
                $newMSEQ = $currentMSEQ + 1;
                $trs = $prefix . $yearSuffix . str_pad($newMSEQ, 5, '0', STR_PAD_LEFT);
                while ($this->registrationTrsExists($trs, $sqlsrvTx)) {
                    $newMSEQ++;
                    $trs = $prefix . $yearSuffix . str_pad($newMSEQ, 5, '0', STR_PAD_LEFT);
                }

                $sessionData['TRS'] = $trs;
                $sessionData['AddUser'] = substr($user->EmpNo . '@' . $user->EmpName, 0, 20);

                // Masukkan ke HR_0026 Tempatan dan Legasi
                LocalTraining::create($sessionData);
                
                $legacyData = [];
                foreach ($sessionData as $k => $v) {
                    if (in_array($k, $validLegacyCols)) {
                        $legacyData[$k] = $v;
                    }
                }
                try {
                    DB::connection('sqlsrv')->table('HR_0026')->insert($legacyData);
                } catch (\Exception $ex) {
                    Log::warning("Legacy HR_0026 insert failed: " . $ex->getMessage());
                }

                // Kemaskini Jujukan menggunakan nombor jujukan yang telah diselesaikan
                $updateSeq = [
                    'MSEQ' => $newMSEQ,
                    'LOCK' => 1,
                    'LOCKBY' => substr($user->EmpNo . '@' . $user->EmpName, 0, 20)
                ];

                try {
                    DB::connection('sqlsrv')->table('SY_0040')
                        ->where('MSYO', 'Training Session')
                        ->where('KEYCD1', $yearSuffix)
                        ->update($updateSeq);
                } catch (\Exception $ex) {}

                DB::table('SY_0040')
                    ->where('MSYO', 'Training Session')
                    ->where('KEYCD1', $yearSuffix)
                    ->update($updateSeq);
                $this->syncRegistrationRoster($trs, $participants, collect(), $user->EmpNo);
            }

            // Selaraskan rekod penilaian dalam te_0001 jika jenis latihan adalah TEE
            if ($isTee && count($participants) > 0) {
                $endDate = !empty($sessionData['TEDate']) ? $sessionData['TEDate'] : ($sessionData['TSDate'] ?? now()->format('Y-m-d'));
                $obsMonths = 6; // Garis dasar tempoh pemerhatian standard 6 bulan
                $dtIssued = \Carbon\Carbon::parse($endDate)->addMonths($obsMonths);
                $dueDate = clone $dtIssued;
                $dueDate->addDays(14); // Tetingkap penilaian 14 hari

                foreach ($participants as $empNo) {
                    try {
                        $emp = DB::table('SY_0050')->where('EmpNo', $empNo)->first();
                        if (!$emp) {
                            $emp = DB::connection('sqlsrv')->table('SY_0050')->where('EmpNo', $empNo)->first();
                        }

                        $superCode = trim($emp->SuperCode ?? '');
                        $superEmp = null;
                        if ($superCode) {
                            $superEmp = DB::table('SY_0050')->where('EmpNo', $superCode)->first();
                            if (!$superEmp) {
                                $superEmp = DB::connection('sqlsrv')->table('SY_0050')->where('EmpNo', $superCode)->first();
                            }
                        }

                        $lastId = \App\Models\Evaluation::max('teid') ?? 0;
                        $refnum = 'TEE' . date('y') . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);

                        \App\Models\Evaluation::firstOrCreate(
                            [
                                'empno' => $empNo,
                                'topic' => $sessionData['TName'],
                                'entryin' => $sessionData['TSDate']
                            ],
                            [
                                'refnum'    => $refnum,
                                'fullname'  => trim($emp->EmpName ?? $empNo),
                                'dept'      => trim($emp->DeptCode ?? ''),
                                'sec'       => trim($emp->SecCode ?? ''),
                                'tcategory' => 'External',
                                'entryout'  => $endDate,
                                'status'    => 'To Evaluate',
                                'dtissued'  => $dtIssued->format('Y-m-d'),
                                'duedate'   => $dueDate->format('Y-m-d'),
                                'eemp'      => $superCode ?: null,
                                'ename'     => $superEmp ? trim($superEmp->EmpName) : null,
                                'eemail'    => $superEmp ? trim($superEmp->Email ?? '') : null,
                                'tduration' => '1',
                                'radiocom'  => 'On the job observation',
                                'remarkhr'  => null,
                                'tresult'   => null
                            ]
                        );
                    } catch (\Exception $exTe) {
                        Log::warning("te_0001 sync warning for {$empNo}: " . $exTe->getMessage());
                    }
                }
            }

            DB::commit();
            if ($sqlsrvTx) {
                try { DB::connection('sqlsrv')->commit(); } catch (\Exception $ex) {}
            }

            // Simpan Lokasi (Venue) dalam huruf besar secara senyap jika ia baharu
            if (!empty($validated['Venue'])) {
                $venueName = strtoupper(trim($validated['Venue']));
                try {
                    DB::table('venues')->insertOrIgnore([
                        'name' => $venueName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } catch (\Exception $e) {
                    Log::warning("Silent venue save failed: " . $e->getMessage());
                }
            }

            // Simpan Pengajar Luar dalam huruf besar secara senyap jika ia baharu
            if ($validated['TrainerType'] === 'EXTERNAL' && !empty($validated['TrainerNameExt'])) {
                $trainerName = strtoupper(trim($validated['TrainerNameExt']));
                $salutation = strtoupper(trim($validated['TrainerSalutation'] ?? ''));
                $field = strtoupper(trim($validated['TrainerField'] ?? ''));
                try {
                    $existing = DB::table('external_trainers')->where('name', $trainerName)->first();
                    if ($existing) {
                        DB::table('external_trainers')->where('name', $trainerName)->update([
                            'salutation' => $salutation,
                            'field' => $field,
                            'updated_at' => now(),
                        ]);
                    } else {
                        DB::table('external_trainers')->insert([
                            'name' => $trainerName,
                            'salutation' => $salutation,
                            'field' => $field,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::warning("Silent external trainer save failed: " . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => $isEdit ? "Training Session updated successfully." : "Training Session registered successfully under TRS No: $trs",
                'trs' => $trs
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            if ($sqlsrvTx) {
                try { DB::connection('sqlsrv')->rollBack(); } catch (\Exception $ex) {}
            }
            if ($e instanceof \Illuminate\Validation\ValidationException) throw $e;
            Log::error("HT05 Save Session transaction failed: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => "Database transaction failed: " . $e->getMessage()
            ], 500);
        }
    }

    private function registrationTrsExists(string $trs, bool $checkLegacy): bool
    {
        return DB::table('HR_0026')->where('TRS', $trs)->exists()
            || ($checkLegacy && DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $trs)->exists());
    }

    private function syncRegistrationRoster(string $trs, $participants, $removed, string $operator): void
    {
        foreach (array_unique([DB::getDefaultConnection(), 'sqlsrv']) as $connection) {
            try {
                $roster = DB::connection($connection)->table('HR_0027')->where('TRS', $trs);
                $existing = (clone $roster)->pluck('EmpNo')->keyBy(fn ($number) => strtoupper(trim($number)));
                $removedKeys = $removed->filter(fn ($number) => $existing->has($number));
                if ($removedKeys->isNotEmpty()) {
                    (clone $roster)->whereIn('EmpNo', $removedKeys->map(fn ($number) => $existing->get($number)))->delete();
                }
                foreach ($participants->reject(fn ($number) => $existing->has($number)) as $number) {
                    $row = ['TRS' => $trs, 'EmpNo' => $number, 'Status' => 'Registered'];
                    $row += $connection === 'sqlsrv'
                        ? ['AddUser' => $operator, 'AddDate' => now()->toDateString(), 'AddTime' => now()->format('H:i:s')]
                        : ['attended' => 0, 'created_at' => now(), 'updated_at' => now()];
                    DB::connection($connection)->table('HR_0027')->insert($row);
                }
            } catch (\Exception $exception) {
                if ($connection !== 'sqlsrv') throw $exception;
                Log::warning('Legacy HG05 roster synchronization failed.', ['trs' => $trs, 'exception' => $exception]);
            }
        }
    }

    /**
     * Cari dan layari sesi latihan dengan penomboran halaman bagi panel senarai (HG05).
     */
    public function searchSessions(Request $request)
    {
        try {
            $query = LocalTraining::query()->whereNull('HR_0026.deleted_at');

            $startDate = $request->input('start_date');
            $search = trim((string) $request->input('search', $request->input('ojt_no', $request->input('q', ''))));
            if (!empty($startDate)) {
                $query->whereDate('HR_0026.TSDate', '>=', $startDate);
            } elseif (empty($search)) {
                $query->whereDate('HR_0026.TSDate', '>=', '2022-01-01');
            }

            if ($request->filled('end_date')) {
                $query->whereDate('HR_0026.TSDate', '<=', $request->input('end_date'));
            }

            $cleanCode = function($raw) {
                $str = trim((string)$raw);
                if (str_contains($str, ':')) {
                    $str = explode(':', $str)[0];
                }
                return strtoupper(substr(trim($str), 0, 3));
            };

            $div = $request->filled('div') ? $cleanCode($request->input('div')) : '';
            $dept = $request->filled('dept') ? $cleanCode($request->input('dept')) : '';
            $sect = $request->filled('sect') ? $cleanCode($request->input('sect')) : '';

            if ($div !== '' || $dept !== '' || $sect !== '') {
                $orgData = OrganizationHierarchyService::getOrgData();
                $divToDept = $orgData['divToDept'] ?? [];
                $deptToSec = $orgData['deptToSec'] ?? [];
                $divSecMap = $orgData['divSecMap'] ?? [];

                if ($div !== '') {
                    $deptsInDiv = $divToDept[$div] ?? [];
                    $sectsInDiv = $divSecMap[$div] ?? [];
                    $query->where(function($q) use ($div, $deptsInDiv, $sectsInDiv) {
                        $q->whereExists(function($sq) use ($div, $deptsInDiv) {
                            $sq->select(DB::raw(1))
                               ->from('HR_0027 as p')
                               ->join('SY_0100 as e', DB::raw('TRIM(p.EmpNo)'), '=', DB::raw('TRIM(e.EmpNo)'))
                               ->whereColumn('p.TRS', 'HR_0026.TRS')
                               ->where(function($eq) use ($div, $deptsInDiv) {
                                   $eq->where('e.DIV', $div);
                                   if (!empty($deptsInDiv)) {
                                       $eq->orWhereIn('e.DEPT', $deptsInDiv);
                                   }
                               });
                        });
                    });
                }

                if ($dept !== '') {
                    $relatedSects = $deptToSec[$dept] ?? [];
                    $query->where(function($q) use ($dept, $relatedSects) {
                        $q->whereExists(function($sq) use ($dept) {
                            $sq->select(DB::raw(1))
                               ->from('HR_0027 as p')
                               ->join('SY_0100 as e', DB::raw('TRIM(p.EmpNo)'), '=', DB::raw('TRIM(e.EmpNo)'))
                               ->whereColumn('p.TRS', 'HR_0026.TRS')
                               ->where('e.DEPT', $dept);
                        });
                    });
                }

                if ($sect !== '') {
                    $query->where(function($q) use ($sect) {
                        $q->whereExists(function($sq) use ($sect) {
                            $sq->select(DB::raw(1))
                               ->from('HR_0027 as p')
                               ->join('SY_0100 as e', DB::raw('TRIM(p.EmpNo)'), '=', DB::raw('TRIM(e.EmpNo)'))
                               ->whereColumn('p.TRS', 'HR_0026.TRS')
                               ->where('e.SECT', $sect);
                        });
                    });
                }
            }

            $type = strtoupper(trim((string) $request->input('type', $request->input('category', ''))));
            if (!empty($type) && array_key_exists($type, TrainingTaxonomy::all())) {
                $query->where('HR_0026.training_type', $type);
            } elseif ($type === 'OJT') {
                $query->where(function($q) {
                    $q->where('HR_0026.training_type', 'OJT')
                      ->orWhere('HR_0026.OJTNo', 'LIKE', 'OJT-%');
                });
            } elseif ($type === 'INHOUSE_EXT') {
                $query->where(function($q) {
                    $q->where('HR_0026.training_type', 'INHOUSE_EXT')
                      ->orWhere('HR_0026.TrainerType', 'EXI');
                });
            } elseif ($type === 'INTERNAL' || $type === 'INT' || $type === 'CLASSROOM') {
                $query->where(function($q) {
                    $q->whereIn('HR_0026.training_type', ['OJT', 'GENERAL_F2F', 'GENERAL_AINEDU', 'BRIEFING'])
                      ->orWhere(function($sub) {
                          $sub->where(function($sq) {
                              $sq->whereNull('HR_0026.OJTNo')
                                 ->orWhere('HR_0026.OJTNo', 'NOT LIKE', 'OJT-%');
                          })->whereIn('HR_0026.TrainerType', ['IN', 'INTERNAL']);
                      });
                });
            } elseif ($type === 'EXTERNAL' || $type === 'EXT') {
                $query->where(function($q) {
                    $q->whereIn('HR_0026.training_type', ['PUBLIC', 'WEBINAR', 'INHOUSE_EXT'])
                      ->orWhereIn('HR_0026.TrainerType', ['EX', 'EXI', 'EXTERNAL']);
                });
            } elseif ($type === 'GMP') {
                $query->where(function($q) {
                    $q->where('HR_0026.TName', 'LIKE', '%GMP%');
                });
            }

            // Muat atau guna semula kamus topik dalam memori untuk carian pantas sub-milisaat tanpa N+1 queries
            $allTopicDict = \Illuminate\Support\Facades\Cache::remember('tms_all_topics_lookup_dict', 3600, function() {
                try {
                    $a = DB::table('IN_0150A')->pluck('TopicNo', 'Topic')->all();
                    $m = DB::table('IN_0150')->pluck('TopicNo', 'Topic')->all();
                    $h = DB::table('IN_0150H')->pluck('TopicNo', 'OJTCodeNo')->all();
                    $topicToTitleA = DB::table('IN_0150A')->pluck('Topic', 'TopicNo')->all();
                    $topicToTitleM = DB::table('IN_0150')->pluck('Topic', 'TopicNo')->all();
                    
                    $titles = [];
                    $rawTitles = [];
                    foreach (array_merge($m, $a) as $top => $no) {
                        $clean = strtolower(trim((string)$top));
                        if ($clean !== '') {
                            $titles[$clean] = trim((string)$no);
                            $titles[rtrim($clean, 's')] = trim((string)$no);
                            $rawTitles[trim((string)$top)] = trim((string)$no);
                        }
                    }
                    
                    $ojts = [];
                    foreach ($h as $code => $no) {
                        $c = strtoupper(trim((string)$code));
                        if ($c !== '') {
                            $ojts[$c] = trim((string)$no);
                        }
                    }

                    $topicToTitles = [];
                    foreach (array_merge($topicToTitleM, $topicToTitleA) as $no => $top) {
                        $cNo = strtoupper(trim((string)$no));
                        if ($cNo !== '') {
                            $topicToTitles[$cNo] = trim((string)$top);
                        }
                    }
                    
                    return [
                        'titles' => $titles,
                        'rawTitles' => $rawTitles,
                        'ojts' => $ojts,
                        'topicToTitles' => $topicToTitles
                    ];
                } catch (\Exception $e) {
                    return ['titles' => [], 'rawTitles' => [], 'ojts' => [], 'topicToTitles' => []];
                }
            });

            if ($search !== '') {
                $cleanSearch = trim($search);
                $noSpace = str_replace(' ', '', $cleanSearch);
                $lowerSearch = strtolower($cleanSearch);
                $upperSearch = strtoupper($cleanSearch);
                $words = array_values(array_filter(explode(' ', $cleanSearch), fn($w) => strlen(trim($w)) > 1));

                // Imbas kamus memori secara ultra-pantas (<0.3ms) untuk cari padanan Topik / Kod
                $matchingTopicNos = [];
                $matchingTitles = [];

                if (!empty($allTopicDict['rawTitles'])) {
                    foreach ($allTopicDict['rawTitles'] as $title => $no) {
                        $lowTitle = strtolower($title);
                        if (str_contains($lowTitle, $lowerSearch) || str_contains(strtolower($no), $lowerSearch)) {
                            $matchingTopicNos[] = $no;
                            $matchingTitles[] = $title;
                        }
                    }
                }

                if (!empty($allTopicDict['topicToTitles'])) {
                    foreach ($allTopicDict['topicToTitles'] as $no => $title) {
                        if (str_contains($no, $upperSearch)) {
                            $matchingTopicNos[] = $no;
                            $matchingTitles[] = $title;
                        }
                    }
                }

                if (!empty($allTopicDict['ojts'])) {
                    foreach ($allTopicDict['ojts'] as $ojtCode => $no) {
                        if (str_contains($ojtCode, $upperSearch) || str_contains($no, $upperSearch)) {
                            $matchingTopicNos[] = $no;
                        }
                    }
                }

                $matchingTopicNos = array_values(array_unique(array_filter($matchingTopicNos)));
                $matchingTitles = array_values(array_unique(array_filter($matchingTitles)));

                $query->where(function($q) use ($cleanSearch, $noSpace, $words, $matchingTopicNos, $matchingTitles) {
                    $q->where('HR_0026.TRS', 'LIKE', '%' . $cleanSearch . '%')
                      ->orWhere('HR_0026.OJTNo', 'LIKE', '%' . $cleanSearch . '%')
                      ->orWhere('HR_0026.TName', 'LIKE', '%' . $cleanSearch . '%')
                      ->orWhere('HR_0026.TRS', 'LIKE', '%' . $noSpace . '%')
                      ->orWhere('HR_0026.OJTNo', 'LIKE', '%' . $noSpace . '%')
                      ->orWhere('HR_0026.TName', 'LIKE', '%' . $noSpace . '%')
                      ->orWhere('HR_0026.Trainer', 'LIKE', '%' . $cleanSearch . '%')
                      ->orWhere('HR_0026.Venue', 'LIKE', '%' . $cleanSearch . '%');

                    if (count($words) > 1) {
                        $q->orWhere(function($sub) use ($words) {
                            foreach ($words as $w) {
                                $sub->where(function($wSub) use ($w) {
                                    $wSub->where('HR_0026.TName', 'LIKE', '%' . $w . '%')
                                         ->orWhere('HR_0026.OJTNo', 'LIKE', '%' . $w . '%')
                                         ->orWhere('HR_0026.TRS', 'LIKE', '%' . $w . '%')
                                         ->orWhere('HR_0026.Trainer', 'LIKE', '%' . $w . '%');
                                });
                            }
                        });
                    }

                    if (!empty($matchingTopicNos)) {
                        $q->orWhereIn('HR_0026.OJTNo', $matchingTopicNos);
                    }

                    if (!empty($matchingTitles)) {
                        $q->orWhereIn('HR_0026.TName', array_slice($matchingTitles, 0, 150));
                    }
                });
            }

            $perPage = (int) $request->input('per_page', 2000);
            if ($perPage < 1 || $perPage > 5000) $perPage = 2000;

            $paginated = $query->orderByDesc('HR_0026.created_at')
                ->orderByDesc('HR_0026.TSDate')
                ->paginate($perPage);

            // Selesaikan TopicNo, OJTNo, tms_status & bilangan peserta secara kelompok bagi item halaman semasa sahaja
            $items = $paginated->getCollection();
            $trsList = $items->pluck('TRS')->filter()->all();

            $tmsStatusMap = !empty($trsList) ? DB::table('tms_training_sessions')->whereIn('legacy_trs', $trsList)->pluck('status', 'legacy_trs')->all() : [];

            $regCounts = !empty($trsList) ? DB::table('HR_0027')
                ->whereIn('TRS', $trsList)
                ->whereNotIn('Status', ['Absent', 'ABSENT', 'CANCELLED', 'NO', 'No'])
                ->where('EmpNo', 'NOT LIKE', 'NO PARTICIPANT%')
                ->where('EmpNo', 'NOT LIKE', '%PARTICIPANTS%')
                ->select('TRS', DB::raw('count(*) as cnt'))
                ->groupBy('TRS')
                ->pluck('cnt', 'TRS')
                ->all() : [];

            $items->transform(function($s) use ($tmsStatusMap, $regCounts, $allTopicDict) {
                $s->TName = mb_strtoupper(trim($s->TName ?? ''));
                $s->TRS = mb_strtoupper(trim($s->TRS ?? ''));
                $s->Venue = mb_strtoupper(trim($s->Venue ?? ''));
                $s->Trainer = mb_strtoupper(trim($s->Trainer ?? ''));
                $s->formattedDate = !empty($s->TSDate) ? \Carbon\Carbon::parse($s->TSDate)->format('d/M/Y') : '-';
                $s->tms_status = $tmsStatusMap[$s->TRS] ?? null;
                $s->Register = (int)($regCounts[$s->TRS] ?? 0);

                // Selesaikan TopicNo secara terus daripada kamus memori (0.01ms tanpa N+1 SQL)
                $rawOjt = trim($s->OJTNo ?? '');
                $tNameLower = strtolower(trim($s->TName ?? ''));
                $resolvedTopic = null;

                if (!empty($rawOjt) && preg_match('/^TR\d+/i', $rawOjt)) {
                    $resolvedTopic = $rawOjt;
                } elseif (!empty($rawOjt) && isset($allTopicDict['ojts'][strtoupper($rawOjt)])) {
                    $resolvedTopic = $allTopicDict['ojts'][strtoupper($rawOjt)];
                } elseif (isset($allTopicDict['titles'][$tNameLower])) {
                    $resolvedTopic = $allTopicDict['titles'][$tNameLower];
                } elseif (isset($allTopicDict['titles'][rtrim($tNameLower, 's')])) {
                    $resolvedTopic = $allTopicDict['titles'][rtrim($tNameLower, 's')];
                }

                $s->TopicNo = $resolvedTopic ?? '';

                $isPlaceholder = in_array(strtoupper($rawOjt), ['', '-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']) || preg_match('/^TR\d+/i', $rawOjt);
                $hasExplicitOjt = !$isPlaceholder && str_starts_with(strtoupper($rawOjt), 'OJT-');
                $s->OJTNo = $hasExplicitOjt ? $rawOjt : null;

                $rawTrainerType = strtoupper(trim($s->TrainerType ?? ''));
                $isExternal = in_array($rawTrainerType, ['EX', 'EXTERNAL']);
                $isExi = ($rawTrainerType === 'EXI');

                if ($hasExplicitOjt) {
                    $s->displayType = 'OJT';
                } elseif ($isExi) {
                    $s->displayType = 'INHOUSE_EXT';
                } elseif ($isExternal) {
                    $s->displayType = 'EXTERNAL';
                } else {
                    $s->displayType = 'INTERNAL';
                }

                if (empty($s->training_type)) {
                    $derived = TrainingTaxonomy::deriveFromLegacy(
                        $s->TrainerType ?? null,
                        $s->OJTNo ?? null,
                        $s->TName ?? null,
                        $s->TEE_Status ?? null
                    );
                    $s->training_type = $derived['type'];
                    $s->training_category = $derived['category'];
                    $s->delivery_mode = $derived['delivery_mode'];
                    $s->required_form_code = $derived['form_code'];
                }
                $s->taxonomy_flow = TrainingTaxonomy::getFlowForType($s->training_type);

                return $s;
            });

            return response()->json($paginated);
        } catch (\Exception $e) {
            Log::warning("MySQL searchSessions failed, falling back to sqlsrv: " . $e->getMessage());
            
            try {
                $query = DB::connection('sqlsrv')->table('HR_0026')
                    ->select('HR_0026.*');

                $startDate = $request->input('start_date');
                if (!empty($startDate) && $startDate >= '2022-01-01') {
                    $query->where('TSDate', '>=', $startDate);
                } else {
                    $query->where('TSDate', '>=', '2022-01-01');
                }
                if ($request->filled('end_date')) {
                    $query->where('TSDate', '<=', $request->input('end_date'));
                }

                $search = trim((string) $request->input('search', $request->input('ojt_no', $request->input('q', ''))));
                if ($search !== '') {
                    $cleanSearch = trim($search);
                    $noSpace = str_replace(' ', '', $cleanSearch);
                    $words = array_values(array_filter(explode(' ', $cleanSearch), fn($w) => strlen(trim($w)) > 1));

                    $query->where(function($q) use ($cleanSearch, $noSpace, $words) {
                        $q->where('TRS', 'LIKE', '%' . $cleanSearch . '%')
                          ->orWhere('OJTNo', 'LIKE', '%' . $cleanSearch . '%')
                          ->orWhere('TName', 'LIKE', '%' . $cleanSearch . '%')
                          ->orWhere('TRS', 'LIKE', '%' . $noSpace . '%')
                          ->orWhere('OJTNo', 'LIKE', '%' . $noSpace . '%')
                          ->orWhere('TName', 'LIKE', '%' . $noSpace . '%');

                        if (count($words) > 1) {
                            $q->orWhere(function($sub) use ($words) {
                                foreach ($words as $w) {
                                    $sub->where('TName', 'LIKE', '%' . $w . '%');
                                }
                            });
                        }
                    });
                }

                $perPage = (int) $request->input('per_page', 12);
                if ($perPage < 1 || $perPage > 100) $perPage = 12;

                $paginated = $query->orderByDesc('TSDate')->paginate($perPage);

                $paginated->getCollection()->transform(function($s) {
                    $s->TName = mb_strtoupper(trim($s->TName ?? ''));
                    $s->TRS = mb_strtoupper(trim($s->TRS ?? ''));
                    $s->Venue = mb_strtoupper(trim($s->Venue ?? ''));
                    $s->Trainer = mb_strtoupper(trim($s->Trainer ?? ''));
                    $s->formattedDate = !empty($s->TSDate) ? \Carbon\Carbon::parse($s->TSDate)->format('d/M/Y') : '-';
                    
                    $rawOjt = trim($s->OJTNo ?? '');
                    $isPlaceholder = in_array(strtoupper($rawOjt), ['', '-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']) || preg_match('/^TR\d+/i', $rawOjt);
                    $hasOjt = !$isPlaceholder && str_starts_with(strtoupper($rawOjt), 'OJT-');
                    
                    if ($hasOjt) {
                        $s->displayType = 'OJT';
                        $s->OJTNo = $rawOjt;
                    } else {
                        $rawTrainerType = strtoupper(trim($s->TrainerType ?? ''));
                        if ($rawTrainerType === 'EXI') {
                            $s->displayType = 'INHOUSE_EXT';
                        } elseif (in_array($rawTrainerType, ['EX', 'EXTERNAL'])) {
                            $s->displayType = 'EXTERNAL';
                        } else {
                            $s->displayType = 'INTERNAL';
                        }
                        $s->OJTNo = null;
                    }
                    return $s;
                });

                return response()->json($paginated);
            } catch (\Exception $exSrv) {
                Log::error("SQLSRV searchSessions fallback failed: " . $exSrv->getMessage());
                return response()->json([
                    'current_page' => 1,
                    'data' => [],
                    'total' => 0,
                    'per_page' => 12,
                    'last_page' => 1
                ]);
            }
        }
    }

    /**
     * Dapatkan topik yang tersedia untuk senarai pilihan carian (dropdown).
     */
    public function getAvailableTopics(Request $request)
    {
        if ($request->query('catalog') === 'hg05') {
            return $this->searchRegistrationCatalog($request);
        }
        $div = trim((string) $request->input('div', ''));
        $dept = trim((string) $request->input('dept', ''));
        $sect = trim((string) $request->input('sect', ''));
        $search = trim((string) $request->input('search', ''));
        $type = trim((string) $request->input('type', ''));

        $query = DB::table('training_topics as t')
            ->leftJoin('ojt_curriculum as c', 't.topic_no', '=', 'c.topic_no')
            ->leftJoin('ojt_programs as p', 'c.ojt_code', '=', 'p.ojt_code')
            ->select(
                't.topic_no as TopicNo',
                't.title as Topic',
                't.category as Category',
                't.sop_no as SOPNo',
                't.frequency as Frequency',
                't.frequency_months as FrequencyMonths',
                't.evaluation_method as EvaluationMethod',
                't.passing_score as PassingScore',
                DB::raw("MIN(NULLIF(p.ojt_code, '')) as OJTCodeNo"),
                DB::raw('MAX(p.dept_code) as DeptCode'),
                DB::raw('MAX(p.section_code) as SectCode'),
                DB::raw('MAX(p.division_code) as DivCode'),
                DB::raw('MAX(p.position) as Position'),
                DB::raw("MAX(CASE WHEN t.evaluation_method IN ('OBSERVATION', 'BOTH') THEN 1 ELSE 0 END) as Eva_OJob"),
                DB::raw("MAX(CASE WHEN t.evaluation_method IN ('QUIZ', 'BOTH') THEN 1 ELSE 0 END) as Eva_Paper"),
                DB::raw("MAX(CASE WHEN t.evaluation_method = 'NOT_REQUIRED' THEN 1 ELSE 0 END) as Eva_NR"),
                DB::raw("0 as Eva_Practical")
            )
            ->where('t.is_active', true)
            ->groupBy('t.topic_no', 't.title', 't.category', 't.sop_no', 't.frequency', 't.frequency_months', 't.evaluation_method', 't.passing_score');

        if ($div !== '') {
            $query->where('p.division_code', $div);
        }

        if ($dept !== '') {
            $query->where('p.dept_code', $dept);
        }

        if ($sect !== '') {
            $query->where('p.section_code', $sect);
        }

        if ($search !== '') {
            $query->where(function($q) use ($search) {
                $q->where('p.ojt_code', 'like', "%{$search}%")
                  ->orWhere('t.topic_no', 'like', "%{$search}%")
                  ->orWhere('t.title', 'like', "%{$search}%")
                  ->orWhere('t.sop_no', 'like', "%{$search}%");
            });
        }

        if ($type === 'OJT') {
            $query->whereNotNull('p.ojt_code')
                  ->where(DB::raw('TRIM(p.ojt_code)'), '!=', '')
                  ->where(DB::raw('TRIM(p.ojt_code)'), '!=', '-');
        } elseif ($type === 'INTERNAL') {
            $query->where(function($q) {
                $q->whereNull('p.ojt_code')
                  ->orWhere(DB::raw('TRIM(p.ojt_code)'), '')
                  ->orWhere(DB::raw('TRIM(p.ojt_code)'), '-');
            })->where(function($q) {
                $q->where('t.category', 'INTERNAL')
                  ->orWhereNull('t.category');
            });
        } elseif ($type === 'EXTERNAL') {
            $query->where('t.category', 'EXTERNAL');
        }

        $perPage = (int) $request->input('per_page', 6);
        if ($perPage < 1 || $perPage > 50) $perPage = 6;
        $topics = $query->orderBy('t.topic_no')->paginate($perPage);

        return response()->json($topics);
    }

    private function searchRegistrationCatalog(Request $request)
    {
        $selection = $request->validate([
            'selection' => 'nullable|in:TOPIC,SOPNO',
            'sop' => 'nullable|string|max:100',
            'search' => 'nullable|string|max:150',
        ]);
        $search = trim($selection['search'] ?? '');
        $sop = ($selection['selection'] ?? '') === 'SOPNO' ? trim($selection['sop'] ?? '') : '';
        $codes = DB::table('IN_0150H')->selectRaw("TopicNo, MIN(NULLIF(TRIM(OJTCodeNo), '-')) as OJTCodeNo")
            ->whereRaw("TRIM(OJTCodeNo) <> ''")->groupBy('TopicNo');

        $topics = DB::table('IN_0150A as a')->leftJoinSub($codes, 'h', 'h.TopicNo', '=', 'a.TopicNo')
            ->select('a.TopicNo', 'a.Topic', 'h.OJTCodeNo')
            ->whereRaw("TRIM(a.TopicNo) <> ''")->distinct();
        if ($search !== '') {
            $topics->where(function ($query) use ($search) {
                $query->where('a.Topic', 'like', "%{$search}%")
                    ->orWhere('a.TopicNo', 'like', "%{$search}%")
                    ->orWhere('h.OJTCodeNo', 'like', "%{$search}%");
            });
        }
        if ($sop !== '') {
            $topics->whereExists(function ($query) use ($sop) {
                $query->selectRaw('1')->from('IN_0150F as f')->whereColumn('f.TopicNo', 'a.TopicNo')
                    ->where('f.SOPNo', 'like', "%{$sop}%");
            });
        }

        return response()->json($topics->orderBy('a.TopicNo')->paginate(25));
    }

    /**
     * Dapatkan butiran bagi topik OJT individu.
     */
    public function getOjtTopicDetails(Request $request, string $topicNo)
    {
        $topicNo = trim($topicNo);
        $requestedOjt = trim((string) $request->query('ojt', ''));

        // 1. Cari dalam TrainingTopic (MySQL)
        $topic = TrainingTopic::where('topic_no', $topicNo)->first();
        if (!$topic) {
            $topic = TrainingTopic::whereRaw('TRIM(topic_no) = ?', [$topicNo])->first();
        }

        // 2. Cari melalui OjtCurriculum
        if (!$topic) {
            $curriculum = OjtCurriculum::with(['topic', 'program'])
                ->where('ojt_code', $topicNo)
                ->orWhere('topic_no', $topicNo)
                ->first();
            if ($curriculum && $curriculum->topic) {
                $topic = $curriculum->topic;
            }
        }

        // 3. Cari melalui padanan tajuk dalam TrainingTopic
        if (!$topic) {
            $topic = TrainingTopic::where('title', 'LIKE', "%{$topicNo}%")->first();
        }

        // 4. Sandaran terus ke jadual induk legasi IN_0150 (MySQL & SQLSRV)
        $legacyTopic = null;
        try {
            $legacyTopic = DB::table('IN_0150')->whereRaw('TRIM(TopicNo) = ?', [$topicNo])->first();
            if (!$legacyTopic) {
                $legacyTopic = DB::connection('sqlsrv')->table('IN_0150')->whereRaw('RTRIM(TopicNo) = ?', [$topicNo])->first();
            }
            if (!$legacyTopic) {
                $legacyTopic = DB::table('IN_0150')->where('Topic', 'LIKE', "%{$topicNo}%")->first();
            }
            if (!$legacyTopic) {
                $legacyTopic = DB::connection('sqlsrv')->table('IN_0150')->where('Topic', 'LIKE', "%{$topicNo}%")->first();
            }
        } catch (\Exception $e) {}

        if (!$topic && !$legacyTopic) {
            return response()->json(['error' => 'Training Topic not found.'], 404);
        }

        $realTopicNo = $topic ? trim($topic->topic_no) : trim($legacyTopic->TopicNo);
        $topicTitle = $topic ? $topic->title : $legacyTopic->Topic;

        // Tentukan Kod OJT
        $ojtCode = $requestedOjt;
        if (empty($ojtCode)) {
            $firstLink = OjtCurriculum::where('topic_no', $realTopicNo)->first();
            if ($firstLink) {
                $ojtCode = $firstLink->ojt_code;
            } else {
                try {
                    $legacyA = DB::table('IN_0150A')->whereRaw('TRIM(TopicNo) = ?', [$realTopicNo])->first();
                    if ($legacyA && !empty($legacyA->TopicNo)) {
                        $ojtCode = $legacyA->TopicNo;
                    }
                } catch (\Exception $e) {}
            }
        }

        // Dapatkan kaedah penilaian dari jadual anak IN_0150D (Sumber Rasmi)
        $evaluations = [];
        try {
            $evaluations = DB::table('IN_0150D')
                ->where(DB::raw('TRIM(TopicNo)'), $realTopicNo)
                ->pluck('Evaluation')
                ->map(fn($e) => strtoupper(trim((string)$e)))
                ->filter(fn($e) => !empty($e) && $e !== '-')
                ->values()
                ->toArray();

            if (empty($evaluations)) {
                $evaluations = DB::connection('sqlsrv')->table('IN_0150D')
                    ->where(DB::raw('RTRIM(TopicNo)'), $realTopicNo)
                    ->pluck('Evaluation')
                    ->map(fn($e) => strtoupper(trim((string)$e)))
                    ->filter(fn($e) => !empty($e) && $e !== '-')
                    ->values()
                    ->toArray();
            }
        } catch (\Exception $e) {}

        $evaPractical = 0;
        $evaPaper = 0;
        $evaOJob = 0;
        $evaTEE = 0;
        $evaNR = 0;

        if (!empty($evaluations)) {
            foreach ($evaluations as $e) {
                if (str_contains($e, 'PRACTICAL')) $evaPractical = 1;
                if (str_contains($e, 'PAPER') || str_contains($e, 'WRITTEN') || str_contains($e, 'QUIZ')) $evaPaper = 1;
                if (str_contains($e, 'JOB') || str_contains($e, 'OBSERV') || str_contains($e, 'OJT')) $evaOJob = 1;
                if (str_contains($e, 'TEE') || str_contains($e, 'EFFECTIVENESS') || str_contains($e, '6M')) $evaTEE = 1;
                if (str_contains($e, 'NOT REQUIRED') || $e === 'NR') $evaNR = 1;
            }
        } else {
            // Jika IN_0150D kosong, semak kolum IN_0150 dan model TrainingTopic
            if ($legacyTopic) {
                if (isset($legacyTopic->Eva_NR) && in_array((string)$legacyTopic->Eva_NR, ['1', 'Y'])) $evaNR = 1;
                if (isset($legacyTopic->Eva_Practical) && in_array((string)$legacyTopic->Eva_Practical, ['1', 'Y'])) $evaPractical = 1;
                if (isset($legacyTopic->Eva_Paper) && in_array((string)$legacyTopic->Eva_Paper, ['1', 'Y'])) $evaPaper = 1;
                if (isset($legacyTopic->Eva_OJob) && in_array((string)$legacyTopic->Eva_OJob, ['1', 'Y'])) $evaOJob = 1;
                if (isset($legacyTopic->TEE_Status) && strtoupper(trim((string)$legacyTopic->TEE_Status)) === 'YES') $evaTEE = 1;
            }

            if (!$evaNR && !$evaPractical && !$evaPaper && !$evaOJob && !$evaTEE && $topic) {
                $evalMethod = strtoupper(trim($topic->evaluation_method ?? 'OBSERVATION'));
                if (in_array($evalMethod, ['OBSERVATION', 'BOTH'])) $evaOJob = 1;
                if (in_array($evalMethod, ['QUIZ', 'BOTH', 'WRITTEN'])) $evaPaper = 1;
                if (in_array($evalMethod, ['PRACTICAL'])) $evaPractical = 1;
                if (in_array($evalMethod, ['TEE', '6M', 'EFFECTIVENESS'])) $evaTEE = 1;
                if ($evalMethod === 'NOT_REQUIRED') $evaNR = 1;
            }
        }

        // Jika tiada penetapan langsung ditemui, lalai kepada On Job Observation untuk topik OJT
        if (!$evaNR && !$evaPractical && !$evaPaper && !$evaOJob && !$evaTEE) {
            $evaOJob = 1;
        }

        return response()->json([
            'TopicNo' => $realTopicNo,
            'Topic' => $topicTitle,
            'OJTCodeNo' => $ojtCode ?: '-',
            'SOPNo' => $topic->sop_no ?? ($legacyTopic->SOPNo ?? '-'),
            'Frequency' => $topic->frequency ?? ($legacyTopic->Frequency ?? 'LIFETIME'),
            'FrequencyMonths' => $topic->frequency_months ?? 0,
            'EvaluationMethod' => $topic->evaluation_method ?? ($evaOJob ? 'OBSERVATION' : 'NOT_REQUIRED'),
            'PassingScore' => $topic->passing_score ?? 70,
            'Eva_OJob' => $evaOJob,
            'Eva_Paper' => $evaPaper,
            'Eva_Practical' => $evaPractical,
            'Eva_TEE' => $evaTEE,
            'Eva_NR' => $evaNR,
            'evaluations' => $evaluations,
            'Trainer' => '-'
        ]);
    }
}
