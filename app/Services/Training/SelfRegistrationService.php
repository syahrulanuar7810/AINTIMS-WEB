<?php

namespace App\Services\Training;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\LocalTraining;
use App\Models\LegacyEmployee;
use App\Models\User;
use App\Models\Tms\TrainingSession;
use Carbon\Carbon;

class SelfRegistrationService
{
    /**
     * Kumpulkan data paparan untuk portal pendaftaran kendiri staf (HG06).
     */
    public function getSelfRegistrationData(Request $request, $user = null): array
    {
        /** @var \App\Models\User $user */
        $user = $user ?? Auth::user();
        $empNo = trim($user->EmpNo ?? '');
        $activeTrs = session('registered_trs') ?: $request->query('trs');

        $registeredTrs = [];
        try {
            $registeredTrs = DB::table('HR_0027')
                ->where(function($q) use ($empNo) {
                    $q->where('EmpNo', $empNo)->orWhere('empno', $empNo);
                })
                ->pluck('TRS')
                ->map(fn($item) => trim($item ?? ''))
                ->filter()
                ->toArray();
        } catch (\Exception $exLocal) {}

        if (empty($registeredTrs)) {
            try {
                $registeredTrs = DB::connection('sqlsrv')->table('HR_0027')
                    ->where('EmpNo', $empNo)
                    ->pluck('TRS')
                    ->map(fn($item) => trim($item ?? ''))
                    ->filter()
                    ->toArray();
            } catch (\Exception $exSrv) {}
        }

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

        $ojtSub = DB::table('IN_0150H')
            ->select(DB::raw('TRIM(OJTCodeNo) as clean_ojt'), DB::raw('MIN(TopicNo) as ojt_topic'))
            ->whereNotNull('OJTCodeNo')
            ->where('OJTCodeNo', 'LIKE', 'OJT-%')
            ->groupBy(DB::raw('TRIM(OJTCodeNo)'));

        $trainingsCollection = LocalTraining::leftJoinSub($topicSub, 'a', DB::raw('LOWER(TRIM(HR_0026.TName))'), '=', 'a.clean_topic')
            ->leftJoinSub($ojtSub, 'oh', DB::raw('TRIM(HR_0026.OJTNo)'), '=', 'oh.clean_ojt')
            ->leftJoin('IN_0150H as h', function($join) {
                 $join->where('HR_0026.OJTNo', 'LIKE', 'OJT-%')
                     ->on('HR_0026.OJTNo', '=', 'h.OJTCodeNo');
            })
            ->leftJoin('tms_training_sessions as tms', 'HR_0026.TRS', '=', 'tms.legacy_trs')
            ->select('HR_0026.*', DB::raw("COALESCE(CASE WHEN HR_0026.OJTNo LIKE 'TR%' THEN TRIM(HR_0026.OJTNo) END, oh.ojt_topic, h.TopicNo, a.TopicNo) as TopicNo"), 'tms.status as tms_status')
            ->where(function($q) {
                $q->whereDate('HR_0026.TSDate', '>=', '2022-01-01')
                  ->orWhereNull('HR_0026.TSDate');
            })
            ->orderBy('HR_0026.TSDate', 'DESC')
            ->orderBy('HR_0026.TRS', 'DESC')
            ->get()
            ->unique('TRS')
            ->values();

        if ($activeTrs) {
            $directTrs = trim($activeTrs);
            $targetSession = LocalTraining::where('TRS', $directTrs)->first();
            if ($targetSession && !$trainingsCollection->contains(fn($t) => trim($t->TRS) === $directTrs)) {
                $trainingsCollection->prepend($targetSession);
            }
        }

        // Dapatkan jumlah peserta senarai bagi sesi yang dimuatkan secara berkelompok untuk respons pantas
        $trsList = $trainingsCollection->pluck('TRS')->map(fn($t) => trim($t))->filter()->unique()->toArray();
        $paxCounts = [];
        if (!empty($trsList)) {
            try {
                $paxCounts = DB::table('HR_0027')
                    ->select('TRS', DB::raw('count(*) as cnt'))
                    ->whereIn('TRS', $trsList)
                    ->whereNotIn('Status', ['Absent', 'ABSENT', 'CANCELLED', 'NO', 'No'])
                    ->where('EmpNo', 'NOT LIKE', 'NO PARTICIPANT%')
                    ->where('EmpNo', 'NOT LIKE', '%PARTICIPANTS%')
                    ->groupBy('TRS')
                    ->pluck('cnt', 'TRS')
                    ->toArray();
            } catch (\Exception $exCountBatch) {}
        }

        // Selesaikan Nama Pengajar secara awal dalam kelompok untuk sesi latihan
        $trainerCodes = $trainingsCollection->pluck('Trainer')->map(fn($t) => trim((string)$t))->filter()->unique()->values()->toArray();
        $trainerNameMap = [];
        if (!empty($trainerCodes)) {
            try {
                $trainerEmps = DB::table('SY_0100')
                    ->where(function($q) use ($trainerCodes) {
                        $q->whereIn('EmpNo', $trainerCodes)->orWhereIn('empno', $trainerCodes);
                    })
                    ->get();
                foreach ($trainerEmps as $te) {
                    $teNo = trim((string)($te->EmpNo ?? $te->empno ?? ''));
                    $teName = trim((string)($te->EmpName ?? $te->empname ?? ''));
                    if ($teNo && $teName) {
                        $trainerNameMap[$teNo] = $teName;
                    }
                }
            } catch (\Exception $exTr) {}
        }

        // Muat awal pemetaan OJT daripada IN_0150H untuk topik secara berkelompok
        $allTopicNos = $trainingsCollection->pluck('TopicNo')->map(fn($t) => trim((string)$t))->filter()->unique()->values()->toArray();
        $ojtMatrixByTopic = [];
        if (!empty($allTopicNos)) {
            try {
                $ojtRows = DB::table('IN_0150H')
                    ->whereIn(DB::raw('TRIM(TopicNo)'), $allTopicNos)
                    ->where('OJTCodeNo', 'LIKE', 'OJT-%')
                    ->select(DB::raw('TRIM(TopicNo) as clean_topic'), 'DeptCode', 'SectCode', 'Position', 'OJTCodeNo')
                    ->get();
                foreach ($ojtRows as $orow) {
                    $ojtMatrixByTopic[$orow->clean_topic][] = $orow;
                }
            } catch (\Exception $exOjt) {}
        }

        // Muat awal peserta pertama & jabatan untuk setiap TRS dalam 1 query berkelompok (elak N+1 queries)
        $firstParticipants = [];
        if (!empty($trsList)) {
            try {
                $rawFirstP = DB::table('HR_0027 as p')
                    ->join('SY_0100 as e', 'p.EmpNo', '=', 'e.EmpNo')
                    ->whereIn('p.TRS', $trsList)
                    ->whereNotIn('p.Status', ['Absent', 'ABSENT', 'CANCELLED', 'NO', 'No'])
                    ->where('p.EmpNo', 'NOT LIKE', 'NO PARTICIPANT%')
                    ->select('p.TRS', 'e.Dept', 'e.seccode', 'e.Post')
                    ->get();
                foreach ($rawFirstP as $rfp) {
                    $k = trim($rfp->TRS);
                    if (!isset($firstParticipants[$k])) {
                        $firstParticipants[$k] = $rfp;
                    }
                }
            } catch (\Exception $exFp) {}
        }

        $trainings = $trainingsCollection->map(function (LocalTraining $training) use ($registeredTrs, $paxCounts, $trainerNameMap, $ojtMatrixByTopic, $firstParticipants) {
            $trsKey = trim($training->TRS);
            $registeredCount = (int)($paxCounts[$trsKey] ?? 0);

            $limit = (int) $training->Target;
            $training->registered_count = $registeredCount;
            $training->available_slots = $limit > 0 ? max($limit - $registeredCount, 0) : 0;
            $training->is_full = ($limit > 0 && $registeredCount >= $limit);
            $training->is_registered = in_array($trsKey, $registeredTrs, true);
            $training->slot_percent = $limit > 0 ? min(100, (int) round(($registeredCount / $limit) * 100)) : 0;

            // Selesaikan OJT secara automatik daripada IN_0150H jika tidak ditakrifkan dalam HR_0026
            $rawOjt = trim($training->OJTNo ?? '');
            $isPlaceholder = in_array(strtoupper($rawOjt), ['', '-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']) || preg_match('/^TR\d+/i', $rawOjt);
            $hasExplicitOjt = !$isPlaceholder && str_starts_with(strtoupper($rawOjt), 'OJT-');
            $topicNo = trim((string)($training->TopicNo ?? ''));

            $matchedOjt = $hasExplicitOjt ? $rawOjt : null;
            if (!$matchedOjt && $topicNo && isset($ojtMatrixByTopic[$topicNo])) {
                $pEmp = $firstParticipants[$trsKey] ?? null;
                if ($pEmp) {
                    $pDept = trim($pEmp->Dept ?? '');
                    $pSect = trim($pEmp->seccode ?? '');
                    $pPost = trim($pEmp->Post ?? '');
                    foreach ($ojtMatrixByTopic[$topicNo] as $ojtRow) {
                        if (strcasecmp($ojtRow->DeptCode, $pDept) === 0 && strcasecmp($ojtRow->SectCode, $pSect) === 0 && strcasecmp($ojtRow->Position, $pPost) === 0) {
                            $matchedOjt = $ojtRow->OJTCodeNo;
                            break;
                        }
                    }
                }
                if (!$matchedOjt) {
                    $matchedOjt = $ojtMatrixByTopic[$topicNo][0]->OJTCodeNo ?? null;
                }
            }
            $training->OJTNo = $matchedOjt;

            $rawTrainerType = strtoupper(trim($training->TrainerType ?? ''));
            $isExternal = in_array($rawTrainerType, ['EX', 'EXI', 'EXTERNAL', 'EXT']);

            if ($hasExplicitOjt) {
                $training->displayType = 'OJT';
            } elseif ($isExternal) {
                $training->displayType = 'EXTERNAL';
            } else {
                $training->displayType = 'INTERNAL';
            }

            $tCode = trim((string)($training->Trainer ?? ''));
            $rawType = strtoupper(trim((string)($training->TrainerType ?? '')));
            $isExt = in_array($rawType, ['EXT', 'EX', 'EXTERNAL', 'EXI']);

            if (isset($trainerNameMap[$tCode])) {
                // Pengajar pekerja dalaman ditemui dalam SY_0100
                $training->TrainerCode = $tCode;
                $training->TrainerName = $trainerNameMap[$tCode];
            } elseif ($isExt || (!empty($tCode) && !is_numeric($tCode) && strlen($tCode) > 6)) {
                // Pengajar luar (nama agensi atau pengajar dalam medan Trainer)
                $training->TrainerCode = 'EXTERNAL';
                $training->TrainerName = $tCode ?: 'EXTERNAL';
            } else {
                $training->TrainerCode = $isExt ? 'EXTERNAL' : ($tCode ?: '-');
                $training->TrainerName = $tCode ?: '-';
            }

            return $training;
        });

        // Query MySQL HR_0020 tempatan terlebih dahulu (respons pantas < 2ms), sandaran SQLSRV hanya jika kosong
        $previousTrainingRecords = collect();
        try {
            $previousTrainingRecords = DB::table('HR_0020')
                ->where(function($q) use ($empNo) {
                    $q->where('EmpNo', $empNo)->orWhere('empno', $empNo);
                })
                ->whereDate('TDate', '>=', '2022-01-01')
                ->orderByDesc('TDate')
                ->limit(12)
                ->get();
        } catch (\Exception $exLocalPrev) {}

        if ($previousTrainingRecords->isEmpty()) {
            try {
                $previousTrainingRecords = DB::connection('sqlsrv')->table('HR_0020')
                    ->where('EmpNo', $empNo)
                    ->whereDate('TDate', '>=', '2022-01-01')
                    ->orderByDesc('TDate')
                    ->limit(12)
                    ->get();
            } catch (\Exception $exSrvPrev) {}
        }

        $targetTrsForRoster = $activeTrs ?: null;
        $initialParticipants = [];
        if ($targetTrsForRoster) {
            try {
                $rosterRaw = DB::table('HR_0027')
                    ->where(function($q) use ($targetTrsForRoster) {
                        $q->where('TRS', $targetTrsForRoster)->orWhere('trs', $targetTrsForRoster);
                    })
                    ->get();

                $empNos = $rosterRaw->map(fn($r) => trim($r->EmpNo ?? $r->empno ?? ''))->filter()->unique()->values()->toArray();

                $empMap = [];
                if (!empty($empNos)) {
                    try {
                        $localEmps = DB::table('SY_0100')
                            ->where(function($q) use ($empNos) {
                                $q->whereIn('EmpNo', $empNos)->orWhereIn('empno', $empNos);
                            })->get();
                        foreach ($localEmps as $e) {
                            $eNo = strtoupper(trim($e->EmpNo ?? $e->empno ?? ''));
                            if ($eNo) {
                                $empMap[$eNo] = (object)[
                                    'EmpName' => trim($e->EmpName ?? $e->empname ?? $e->fullname ?? $e->name ?? ''),
                                    'Dept' => trim($e->Dept ?? $e->dept ?? $e->deptcode ?? '-')
                                ];
                            }
                        }
                    } catch (\Exception $exEmp) {}

                    try {
                        $missingNos = array_filter($empNos, fn($no) => empty($empMap[strtoupper(trim($no))]->EmpName ?? ''));
                        if (!empty($missingNos)) {
                            $legEmps = LegacyEmployee::whereIn('empno', $missingNos)->get();
                            foreach ($legEmps as $le) {
                                $eNo = strtoupper(trim($le->empno ?? $le->EmpNo ?? ''));
                                if ($eNo) {
                                    $empMap[$eNo] = (object)[
                                        'EmpName' => trim($le->empname ?? $le->fullname ?? $le->name ?? ''),
                                        'Dept' => trim($le->deptcode ?? $le->dept ?? '-')
                                    ];
                                }
                            }
                        }
                    } catch (\Exception $exLeg) {}

                    try {
                        $missingNos2 = array_filter($empNos, fn($no) => empty($empMap[strtoupper(trim($no))]->EmpName ?? ''));
                        if (!empty($missingNos2)) {
                            $userEmps = User::whereIn('EmpNo', $missingNos2)->get();
                            foreach ($userEmps as $ue) {
                                $eNo = strtoupper(trim($ue->EmpNo));
                                if ($eNo) {
                                    $empMap[$eNo] = (object)[
                                        'EmpName' => trim($ue->EmpName ?? $ue->name ?? ''),
                                        'Dept' => trim($ue->Dept ?? '-')
                                    ];
                                }
                            }
                        }
                    } catch (\Exception $exUser) {}
                }

                foreach ($rosterRaw as $r) {
                    $pEmpNo = trim($r->EmpNo ?? $r->empno ?? '');
                    if (empty($pEmpNo)) continue;
                    $st = strtoupper(trim($r->Status ?? $r->status ?? ''));
                    if (in_array($st, ['ABSENT', 'CANCELLED', 'NO']) || str_starts_with($pEmpNo, 'NO PARTICIPANT') || str_contains($pEmpNo, 'PARTICIPANT')) continue;
                    
                    $empObj = $empMap[strtoupper($pEmpNo)] ?? null;
                    $pName = ($empObj && !empty($empObj->EmpName)) ? $empObj->EmpName : 'Unknown (' . $pEmpNo . ')';
                    $pDept = ($empObj && !empty($empObj->Dept)) ? $empObj->Dept : '-';
                    
                    $initialParticipants[] = [
                        'empno' => $pEmpNo,
                        'name' => $pName,
                        'dept' => $pDept,
                        'status' => $st ?: 'Registered'
                    ];
                }
            } catch (\Exception $exInitP) {}
        }

        $initialParticipantsJson = json_encode(
            array_values(array_map(function($p) {
                $absStatuses = ['ABSENT', 'CANCELLED', 'NO'];
                $isAbs = in_array(strtoupper(trim($p['status'] ?? '')), $absStatuses);
                return [
                    'cls'   => $isAbs ? 'table-danger' : '',
                    'isAbs' => $isAbs,
                    'empno' => $p['empno'] ?? '',
                    'name'  => $p['name'] ?? '',
                    'dept'  => $p['dept'] ?? '-',
                ];
            }, $initialParticipants))
        );

        return compact(
            'trainings', 'previousTrainingRecords', 'activeTrs', 
            'initialParticipants', 'initialParticipantsJson'
        );
    }

    /**
     * Proses pendaftaran kendiri pekerja.
     */
    public function processSelfRegistration(Request $request, string $trs, $user = null)
    {
        /** @var \App\Models\User $user */
        $user = $user ?? Auth::user();
        $empNo = strtoupper(trim($request->filled('emp_no') ? $request->input('emp_no') : ($user->EmpNo ?? '')));
        $trs = strtoupper(trim($trs));
        $isAjax = $request->ajax() || $request->wantsJson();

        DB::beginTransaction();

        try {
            $training = LocalTraining::where('TRS', $trs)
                ->lockForUpdate()
                ->first();

            if (!$training) {
                try {
                    $srvT = DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $trs)->first();
                    if ($srvT) {
                        $training = LocalTraining::create((array)$srvT);
                    }
                } catch (\Exception $exSrv) {}
            }

            if (!$training) {
                DB::rollBack();
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => "Training session {$trs} not found."], 404);
                }
                return back()->with('error', "Training session {$trs} not found.");
            }

            $alreadyRegistered = false;
            try {
                $alreadyRegistered = DB::table('HR_0027')
                    ->where(function($q) use ($trs) {
                        $q->where('TRS', $trs)->orWhere('trs', $trs);
                    })
                    ->where(function($q) use ($empNo) {
                        $q->where('EmpNo', $empNo)->orWhere('empno', $empNo);
                    })
                    ->exists();
            } catch (\Exception $exCheck) {}

            $rawStatus = strtoupper(trim((string)$request->input('status', '')));
            $isAbsent = in_array($rawStatus, ['NO', 'ABSENT', 'CANCELLED']);
            // In HG05 and HG06, every registered staff is marked as "Registered" (attended = 0)
            // Status will only change to "Attended" when they self-register using QR code at the training session
            $attendStatus = $isAbsent ? 'Absent' : 'Registered';
            $notes = trim((string)$request->input('notes', ''));

            if ($alreadyRegistered) {
                // Kemaskini rekod pendaftaran sedia ada (Fungsi REGISTER / UPDATE)
                try {
                    DB::table('HR_0027')
                        ->where(function($q) use ($trs) { $q->where('TRS', $trs)->orWhere('trs', $trs); })
                        ->where(function($q) use ($empNo) { $q->where('EmpNo', $empNo)->orWhere('empno', $empNo); })
                        ->update([
                            'Status' => $attendStatus,
                            'Notes' => $notes,
                            'attended' => 0,
                            'updated_at' => now(),
                        ]);
                } catch (\Exception $exLocalUp) {
                    Log::error("Local HR_0027 update error: " . $exLocalUp->getMessage());
                }

                try {
                    DB::connection('sqlsrv')->table('HR_0027')
                        ->where('TRS', $trs)
                        ->where('EmpNo', $empNo)
                        ->update([
                            'Status' => $attendStatus,
                            'Notes' => $notes,
                            'EditUser' => substr(($user->EmpNo ?? '') . '@' . ($user->EmpName ?? ''), 0, 20),
                            'EditDate' => now()->format('Y-m-d'),
                            'EditTime' => now()->format('H:i:s'),
                        ]);
                } catch (\Exception $exUp) {
                    Log::warning("SQLSRV HR_0027 update error: " . $exUp->getMessage());
                }

                DB::commit();

                $registeredCount = DB::table('HR_0027')
                    ->where(function($q) use ($trs) { $q->where('TRS', $trs)->orWhere('trs', $trs); })
                    ->whereNotIn('Status', ['Absent', 'ABSENT', 'CANCELLED', 'NO', 'No'])
                    ->where('EmpNo', 'NOT LIKE', 'NO PARTICIPANT%')
                    ->where('EmpNo', 'NOT LIKE', '%PARTICIPANTS%')
                    ->count();

                if ($isAjax) {
                    return response()->json([
                        'success' => true,
                        'message' => "Participant {$empNo} registration updated successfully with status REGISTERED.",
                        'new_count' => $registeredCount,
                        'target' => (int) $training->Target,
                        'is_full' => ($training->Target > 0 && $registeredCount >= $training->Target),
                    ]);
                }
                return back()->with('success', "Participant {$empNo} registration updated successfully.");
            }

            $registeredCount = 0;
            try {
                $registeredCount = DB::table('HR_0027')
                    ->where(function($q) use ($trs) {
                        $q->where('TRS', $trs)->orWhere('trs', $trs);
                    })
                    ->get()
                    ->filter(function($p) {
                        $st = strtoupper(trim($p->Status ?? $p->status ?? ''));
                        $no = strtoupper(trim($p->EmpNo ?? $p->empno ?? ''));
                        return !in_array($st, ['ABSENT', 'CANCELLED', 'NO']) 
                            && !str_starts_with($no, 'NO PARTICIPANT');
                    })->count();
            } catch (\Exception $exCount) {}

            $limit = (int) $training->Target;

            if ($limit > 0 && $registeredCount >= $limit) {
                $training->update([
                    'Register' => $registeredCount,
                    'EditUser' => substr(($user->EmpNo ?? '') . '@' . ($user->EmpName ?? ''), 0, 20),
                ]);

                DB::commit();
                if ($isAjax) {
                    return response()->json(['success' => false, 'message' => 'This training is already full (' . $registeredCount . '/' . $limit . ' seats filled) and has been closed for new registration.'], 422);
                }
                return back()->with('error', 'This training is already full (' . $registeredCount . '/' . $limit . ' seats filled) and has been closed for new registration.');
            }

            $registeredAt = now();
            try {
                DB::table('HR_0027')->insert([
                    'TRS' => $trs,
                    'EmpNo' => $empNo,
                    'Status' => $attendStatus,
                    'Notes' => $notes,
                    'attended' => 0,
                    'is_verified' => 0,
                    'verification_status' => 'PENDING',
                    'created_at' => $registeredAt,
                    'updated_at' => $registeredAt,
                ]);
            } catch (\Exception $eInsLocal) {
                Log::error("Local HR_0027 insert error: " . $eInsLocal->getMessage());
                throw $eInsLocal;
            }

            try {
                DB::connection('sqlsrv')->table('HR_0027')->updateOrInsert(
                    ['TRS' => $trs, 'EmpNo' => $empNo],
                    [
                        'Status' => $attendStatus,
                        'Notes' => $notes,
                        'AddUser' => substr($user->EmpNo ?? 'SYSTEM', 0, 20),
                        'AddDate' => $registeredAt->format('Y-m-d'),
                        'AddTime' => $registeredAt->format('H:i:s'),
                    ]
                );
            } catch (\Exception $ex) {
                Log::warning("Legacy HR_0027 self-registration update failed: " . $ex->getMessage());
            }

            $newCount = $registeredCount + 1;
            $updateData = [
                'Register' => $newCount,
                'EditUser' => substr(($user->EmpNo ?? '') . '@' . ($user->EmpName ?? ''), 0, 20),
            ];

            $currStatus = strtoupper(trim($training->Status ?? ''));
            if (in_array($currStatus, ['OPEN', 'YES', 'ACTIVE', 'PLANNED', ''])) {
                $updateData['Status'] = 'IN-PROGRESS';
                $training->Status = 'IN-PROGRESS';
            }

            $training->update($updateData);

            try {
                DB::connection('sqlsrv')->table('HR_0026')
                    ->where('TRS', $trs)
                    ->update(array_intersect_key($updateData, array_flip(['Register', 'EditUser', 'Status'])));
            } catch (\Exception $ex) {
                Log::warning("Legacy HR_0026 self-registration count update failed: " . $ex->getMessage());
            }

            try {
                TrainingSession::updateOrCreate(
                    ['legacy_trs' => trim($trs)],
                    ['status' => 'IN_PROGRESS']
                );
            } catch (\Exception $exTms) {}

            DB::commit();

            $message = $limit > 0 && $newCount >= $limit
                ? "Participant {$empNo} registered successfully with status REGISTERED. This training is now full ({$newCount}/{$limit})."
                : "Participant {$empNo} registered successfully with status REGISTERED.";

            if ($isAjax) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'trs' => $trs,
                    'emp_no' => $empNo,
                    'registered_at' => $registeredAt->format('Y-m-d H:i:s'),
                    'new_count' => $newCount,
                    'target' => $limit,
                    'available' => max(0, $limit - $newCount),
                    'is_full' => ($limit > 0 && $newCount >= $limit)
                ]);
            }

            return redirect()->route('training.self_register', ['trs' => $trs])
                ->with('success', $message)
                ->with('registered_trs', $trs);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Self-registration failed for {$trs}/{$empNo}: " . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unable to register: ' . $e->getMessage()], 500);
            }

            return back()->with('error', 'Unable to register: ' . $e->getMessage());
        }
    }
}
