<?php

namespace App\Services\Training;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\LegacyEmployee;
use App\Models\TrainingTopic;
use App\Constants\TrainingTaxonomy;
use Carbon\Carbon;

class TrainingDetailQueryService
{
    /**
     * Selesaikan Nama Pekerja daripada EmpNo menggunakan SY_0100 tempatan atau legasi.
     */
    public static function resolveTrainerName($trainer = null): string
    {
        if (empty($trainer)) return '-';
        
        $trainer = trim((string)$trainer);
        if ($trainer === '' || $trainer === '-' || $trainer === 'N/A') return '-';
        
        try {
            $employee = DB::table('SY_0100')
                ->where('EmpNo', $trainer)
                ->orWhere('empno', $trainer)
                ->first();
                
            if (!$employee) {
                try {
                    $employee = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $trainer)->first();
                } catch (\Exception $ex) {}
            }
                
            if ($employee) {
                return trim((string)($employee->EmpName ?? $employee->empname ?? $employee->fullname ?? $employee->name ?? $trainer));
            }
        } catch (\Exception $e) {
            return $trainer;
        }
        
        return $trainer;
    }

    /**
     * Dapatkan butiran lengkap sesi latihan, status penilaian, dan senarai nama peserta.
     */
    public function getTrainingDetails(string $trs, bool $refreshPortal = true)
    {
        $trsCode = $trs;
        
        // Cuba nyahkod jika dikodkan dalam bentuk base64
        if (preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $trs)) {
            $decoded = base64_decode($trs, true);
            if ($decoded && mb_check_encoding($decoded, 'UTF-8') && strpos($decoded, '|') !== false) {
                $trsCode = $decoded;
            }
        }

        if (strpos($trsCode, '|') !== false) {
            list($title, $tdate) = explode('|', $trsCode);
            $title = trim($title);
            $tdate = Carbon::parse($tdate)->format('Y-m-d');

            try {
                $legacyRecord = DB::connection('sqlsrv')->table('HR_0020')
                    ->where('Title', $title)
                    ->where('TDate', $tdate)
                    ->first();

                if (!$legacyRecord) {
                    $legacyRecord = DB::table('HR_0020')
                        ->where('Title', $title)
                        ->where('TDate', $tdate)
                        ->first();
                }

                if (!$legacyRecord) {
                    return response()->json(['error' => 'Training not found: ' . $trsCode], 404);
                }

                $actualCount = DB::connection('sqlsrv')->table('HR_0020')
                    ->where('Title', $title)
                    ->where('TDate', $tdate)
                    ->count();

                if ($actualCount === 0) {
                    $actualCount = DB::table('HR_0020')
                        ->where('Title', $title)
                        ->where('TDate', $tdate)
                        ->count();
                }

                $training = (object)[
                    'TRS' => 'Legacy',
                    'TName' => mb_strtoupper(trim($legacyRecord->Title)),
                    'TSDate' => Carbon::parse($legacyRecord->TDate)->format('Y-m-d'),
                    'TEDate' => Carbon::parse($legacyRecord->TDate)->format('Y-m-d'),
                    'Venue' => mb_strtoupper(trim($legacyRecord->Venue ?? 'N/A')),
                    'Trainer' => mb_strtoupper(trim(self::resolveTrainerName($legacyRecord->Trainer ?? 'N/A'))),
                    'Actual' => $actualCount
                ];

                $derivedLegacy = TrainingTaxonomy::deriveFromLegacy('IN', null, $training->TName, null);
                $training->training_type = $derivedLegacy['type'];
                $training->training_category = $derivedLegacy['category'];
                $training->delivery_mode = $derivedLegacy['delivery_mode'];
                $training->required_form_code = $derivedLegacy['form_code'];
                $training->taxonomy_flow = $derivedLegacy['flow'];

                $topicRow = DB::table('IN_0150A')->where(DB::raw('TRIM(Topic)'), trim($training->TName))->first();
                $training->TopicNo = $topicRow ? trim($topicRow->TopicNo) : '';

                $participants = [];
                try {
                    $legacyParticipants = DB::connection('sqlsrv')->table('HR_0020')
                        ->where('Title', $title)
                        ->where('TDate', $tdate)
                        ->get();
                } catch (\Exception $ex) {
                    $legacyParticipants = DB::table('HR_0020')
                        ->where('Title', $title)
                        ->where('TDate', $tdate)
                        ->get();
                }

                foreach ($legacyParticipants as $lp) {
                    $empNo = trim($lp->EmpNo);
                    $emp = null;
                    try {
                        $emp = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $empNo)->first();
                    } catch (\Exception $ex) {}

                    if (!$emp) {
                        $emp = DB::table('SY_0100')->where('EmpNo', $empNo)->first();
                    }
                    
                    $supervisor = 'N/A';
                    $supervisor_email = '';
                    if ($emp && !empty(trim($emp->supercode ?? ''))) {
                        $supercode = trim($emp->supercode ?? '');
                        $sup = null;
                        try {
                            $sup = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $supercode)->first();
                        } catch (\Exception $ex) {}
                        if (!$sup) {
                            $sup = DB::table('SY_0100')->where('EmpNo', $supercode)->first();
                        }
                        if ($sup) {
                            $supervisor = trim($sup->EmpName ?? $sup->empname ?? '');
                            $supervisor_email = mb_strtolower(trim($sup->Email ?? $sup->email ?? ''));
                        }
                    }

                    $participants[] = [
                        'empno' => $empNo,
                        'name' => mb_strtoupper($emp ? trim($emp->EmpName ?? $emp->empname ?? 'Unknown') : 'Unknown'),
                        'deptcode' => mb_strtoupper($emp ? trim($emp->Dept ?? $emp->dept ?? 'N/A') : 'N/A'),
                        'seccode' => '',
                        'supervisor_no' => $emp ? trim($emp->supercode ?? '') : '',
                        'supervisor_name' => mb_strtoupper($supervisor),
                        'supervisor_email' => mb_strtolower($supervisor_email)
                    ];
                }

                return response()->json([
                    'training' => $training,
                    'participants' => $participants
                ]);
            } catch (\Exception $e) {
                return response()->json(['error' => 'Database error: ' . $e->getMessage()], 500);
            }
        }

        $trsCode = trim($trsCode);

        // Selaraskan kehadiran & kuiz dari AINEdu secara automatik setiap 2 saat untuk sesi ini
        // (dipercepatkan daripada 4s supaya keputusan lulus/gagal kuiz muncul dalam 2-3 saat selepas submit)
        $cacheKey = 'ainedu_active_sync_' . $trsCode;
        if ($refreshPortal && !Cache::has($cacheKey)) {
            Cache::put($cacheKey, true, now()->addSeconds(2));
            try {
                $syncResult = \App\Services\AutoSyncMirrorService::syncAinEduSessionRecords($trsCode);
                Cache::put($cacheKey . '_failed', empty($syncResult['success']), now()->addSeconds(30));
            } catch (\Throwable $eSync) {
                Cache::put($cacheKey . '_failed', true, now()->addSeconds(30));
                Log::error('AINEdu roster refresh failed.', ['trs' => $trsCode, 'exception' => $eSync]);
            }
        }

        // Dapatkan maklumat sesi terkini daripada cermin tempatan (MySQL) terlebih dahulu untuk kelajuan sub-saat
        $training = DB::table('HR_0026')->where('TRS', $trsCode)->first();
        if (!$training) {
            $training = DB::table('HR_0026')->where('OJTNo', $trsCode)->orderBy('created_at', 'desc')->first();
        }

        if (!$training) {
            try {
                $training = DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $trsCode)->first();
                if ($training) {
                    try {
                        $localSync = [];
                        if (isset($training->TrainerType)) $localSync['TrainerType'] = trim($training->TrainerType);
                        if (isset($training->Trainer)) $localSync['Trainer'] = trim($training->Trainer);
                        if (isset($training->Status)) $localSync['Status'] = trim($training->Status);
                        if (isset($training->Actual)) $localSync['Actual'] = (int)$training->Actual;
                        if (!empty($localSync)) {
                            DB::table('HR_0026')->where('TRS', $trsCode)->update($localSync);
                        }
                    } catch (\Exception $exLocalSync) {}
                }
            } catch (\Exception $exSq) {}
        }

        if (!$training) {
            $topicData = DB::table('IN_0150A as a')
                ->leftJoin('IN_0150H as h', 'a.TopicNo', '=', 'h.TopicNo')
                ->leftJoin('IN_0150 as i', 'a.TopicNo', '=', 'i.TopicNo')
                ->where(DB::raw('TRIM(a.TopicNo)'), trim($trsCode))
                ->orWhere('h.OJTCodeNo', trim($trsCode))
                ->orWhere(DB::raw('TRIM(a.Topic)'), trim($trsCode))
                ->select('a.TopicNo', 'a.Topic', 'h.OJTCodeNo', 'i.Eva_OJob', 'i.Eva_Paper', 'i.Eva_Practical', 'i.Eva_NR')
                ->first();

            if ($topicData) {
                $method = '';
                if (intval($topicData->Eva_OJob) && (intval($topicData->Eva_Paper) || intval($topicData->Eva_Practical))) {
                    $method = 'BOTH (OBSERVATION & TEST)';
                } elseif (intval($topicData->Eva_OJob)) {
                    $method = 'ON JOB OBSERVATION';
                } elseif (intval($topicData->Eva_Paper) || intval($topicData->Eva_Practical)) {
                    $method = 'PRACTICAL OR WRITTEN TEST';
                } elseif (intval($topicData->Eva_NR)) {
                    $method = 'DUMMY PROJECT';
                }

                $training = (object) [
                    'TRS' => 'NEW',
                    'TName' => mb_strtoupper(trim($topicData->Topic)),
                    'TSDate' => date('Y-m-d'),
                    'TEDate' => date('Y-m-d'),
                    'TSTime' => '09:00:00',
                    'TETime' => '17:00:00',
                    'Venue' => 'TRAINING ROOM',
                    'TrainerType' => 'IN',
                    'Trainer' => '',
                    'TrainerCode' => '',
                    'Target' => 10,
                    'Register' => 0,
                    'Actual' => 0,
                    'Status' => 'Yes',
                    'OJTNo' => trim($topicData->OJTCodeNo ?? ''),
                    'TopicNo' => trim($topicData->TopicNo ?? ''),
                    'BudgetCategory' => 'OJT_SUBSIDIZED',
                    'TrainerFee' => '0.00',
                    'TEE_Status' => 'NO',
                    'methodology' => $method
                ];
            }
        }

        if (!$training) {
            // Sandaran kepada HR_0020 untuk latihan yang direkod terus melalui HG02 tanpa nombor sesi TRS
            try {
                $legacyHr20 = DB::table('HR_0020')
                    ->where(function($q) use ($trsCode) {
                        $q->where('Title', $trsCode)
                          ->orWhere('TopicNo', $trsCode)
                          ->orWhere(DB::raw('TRIM(Title)'), trim($trsCode));
                    })
                    ->orderByDesc('TDate')
                    ->first();

                if (!$legacyHr20) {
                    $legacyHr20 = DB::connection('sqlsrv')->table('HR_0020')
                        ->where(function($q) use ($trsCode) {
                            $q->where('Title', $trsCode)
                              ->orWhere('TopicNo', $trsCode)
                              ->orWhere(DB::raw('RTRIM(Title)'), trim($trsCode));
                        })
                        ->orderByDesc('TDate')
                        ->first();
                }

                if ($legacyHr20) {
                    $lTitle = trim($legacyHr20->Title);
                    $lDate = !empty($legacyHr20->TDate) ? Carbon::parse($legacyHr20->TDate)->format('Y-m-d') : date('Y-m-d');
                    $actualCount = DB::table('HR_0020')->where('Title', $lTitle)->where('TDate', $lDate)->count();

                    $training = (object) [
                        'TRS' => !empty($legacyHr20->TopicNo) ? trim($legacyHr20->TopicNo) : 'DIRECT-KEYIN',
                        'TName' => mb_strtoupper($lTitle),
                        'TSDate' => $lDate,
                        'TEDate' => $lDate,
                        'TSTime' => '09:00:00',
                        'TETime' => '17:00:00',
                        'Venue' => mb_strtoupper(trim($legacyHr20->Venue ?? 'TRAINING ROOM')),
                        'TrainerType' => trim($legacyHr20->Category ?? 'Internal') === 'Internal' ? 'IN' : 'EX',
                        'Trainer' => mb_strtoupper(trim(self::resolveTrainerName($legacyHr20->Trainer ?? '-'))),
                        'TrainerCode' => '',
                        'Target' => max(1, $actualCount),
                        'Register' => max(1, $actualCount),
                        'Actual' => $actualCount,
                        'Status' => trim($legacyHr20->Status ?? 'COMPETENCE'),
                        'OJTNo' => '',
                        'TopicNo' => trim($legacyHr20->TopicNo ?? ''),
                        'BudgetCategory' => 'NON_CLAIMABLE',
                        'TrainerFee' => '0.00',
                        'TEE_Status' => trim($legacyHr20->TEE_Status ?? 'No'),
                        'methodology' => 'ON JOB OBSERVATION',
                        'training_type' => 'OJT',
                        'has_ojt' => true,
                        'displayType' => 'OJT'
                    ];

                    // Bina senarai peserta daripada HR_0020
                    $participants = [];
                    $allLegRows = DB::table('HR_0020')->where('Title', $lTitle)->where('TDate', $lDate)->get();
                    foreach ($allLegRows as $lp) {
                        $pEmpNo = trim($lp->EmpNo);
                        $emp = DB::table('SY_0100')->where('EmpNo', $pEmpNo)->orWhere('empno', $pEmpNo)->first();
                        $participants[] = [
                            'empno' => $pEmpNo,
                            'name' => mb_strtoupper($emp ? trim($emp->EmpName ?? $emp->empname ?? 'Unknown') : 'Unknown'),
                            'deptcode' => mb_strtoupper($emp ? trim($emp->Dept ?? $emp->dept ?? 'N/A') : 'N/A'),
                            'seccode' => '',
                            'position' => $emp ? trim($emp->Post ?? $emp->position ?? '-') : '-',
                            'grade' => '-',
                            'status' => trim($lp->Status ?? 'Attended'),
                            'is_attended' => true,
                            'is_verified' => true,
                            'verification_status' => 'VERIFIED',
                            'ojt_status' => trim($lp->Status ?? 'COMPETENCE'),
                            'supervisor_no' => $emp ? trim($emp->supercode ?? '') : '',
                            'supervisor_name' => 'SUPERVISOR',
                            'supervisor_email' => ''
                        ];
                    }

                    return response()->json([
                        'training' => $training,
                        'participants' => $participants
                    ]);
                }
            } catch (\Exception $eHrFallback) {}
        }

        if (!$training) {
            return response()->json(['error' => 'Training not found: ' . $trsCode], 404);
        }

        // Selesaikan Taksonomi Rasmi TnD (Training Type, Category, Mode, Form Code & Flow)
        $localRec = DB::table('HR_0026')->where('TRS', $trsCode)->first();
        if ($localRec) {
            $training->TEE_Status = $localRec->TEE_Status ?? ($training->TEE_Status ?? 'No');
            $training->methodology = $localRec->methodology ?? ($training->methodology ?? '');
            $training->observation_period = $localRec->observation_period ?? ($training->observation_period ?? null);
            $training->BudgetCategory = $localRec->BudgetCategory ?? ($training->BudgetCategory ?? null);
            $training->TrainerFee = $localRec->TrainerFee ?? ($training->TrainerFee ?? null);

            if (!empty($localRec->training_type)) {
                $training->training_type = $localRec->training_type;
                $training->training_category = $localRec->training_category;
                $training->delivery_mode = $localRec->delivery_mode;
                $training->required_form_code = $localRec->required_form_code;
            }
        } else {
            $training->TEE_Status = $training->TEE_Status ?? 'No';
            $training->methodology = $training->methodology ?? '';
            $training->observation_period = $training->observation_period ?? null;
            $training->BudgetCategory = $training->BudgetCategory ?? null;
            $training->TrainerFee = $training->TrainerFee ?? null;
        }

        if (empty($training->training_type)) {
            $derived = TrainingTaxonomy::deriveFromLegacy(
                $training->TrainerType ?? null,
                $training->OJTNo ?? null,
                $training->TName ?? null,
                $training->TEE_Status ?? null
            );
            $training->training_type = $derived['type'];
            $training->training_category = $derived['category'];
            $training->delivery_mode = $derived['delivery_mode'];
            $training->required_form_code = $derived['form_code'];

            if ($localRec) {
                try {
                    DB::table('HR_0026')->where('TRS', $trsCode)->update([
                        'training_type' => $derived['type'],
                        'training_category' => $derived['category'],
                        'delivery_mode' => $derived['delivery_mode'],
                        'required_form_code' => $derived['form_code'],
                    ]);
                } catch (\Exception $exPersist) {}
            }
        }
        $training->taxonomy_flow = TrainingTaxonomy::getFlowForType($training->training_type);

        // Selesaikan Nama dan Kod Pengajar
        $training->TName = mb_strtoupper(trim($training->TName ?? ''));
        $training->Venue = mb_strtoupper(trim($training->Venue ?? 'N/A'));
        $rawTrainer = trim($training->Trainer ?? '');
        $rawTrainerType = strtoupper(trim($training->TrainerType ?? ''));
        $isExternal = false;
        if (in_array($rawTrainerType, ['EX', 'EXTERNAL', 'EXT'])) {
            $training->TrainerType = 'EXTERNAL';
            $isExternal = true;
        } elseif (in_array($rawTrainerType, ['EXI']) || str_contains($rawTrainerType, 'INHOUSE') || str_contains($rawTrainerType, 'EXT')) {
            $training->TrainerType = 'INHOUSE WITH EXT';
            $isExternal = true;
        } else {
            $training->TrainerType = 'INTERNAL';
        }

        // Semak sama ada rawTrainer sepadan dengan pekerja dalam SY_0100
        $employee = null;
        if (!empty($rawTrainer)) {
            try {
                $employee = DB::table('SY_0100')->where('EmpNo', $rawTrainer)->orWhere('empno', $rawTrainer)->first();
                if (!$employee) {
                    $employee = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $rawTrainer)->first();
                }
            } catch (\Exception $ex) {}
        }

        if ($employee) {
            $training->TrainerCode = $rawTrainer;
            $training->TrainerName = mb_strtoupper(trim($employee->EmpName ?? $employee->empname ?? $rawTrainer));
        } elseif ($isExternal || !empty($rawTrainer)) {
            $training->TrainerCode = 'EXTERNAL';
            $training->TrainerName = mb_strtoupper(trim($rawTrainer ?: 'EXTERNAL'));
        } else {
            $training->TrainerCode = '-';
            $training->TrainerName = '-';
        }
        $training->Trainer = $training->TrainerName;
        
        if (isset($training->TSDate)) {
            $training->TSDate = Carbon::parse($training->TSDate)->format('Y-m-d');
        }
        if (isset($training->TEDate)) {
            $training->TEDate = Carbon::parse($training->TEDate)->format('Y-m-d');
        }

        // Selesaikan TopicNo
        $isSkill = in_array(strtoupper(trim($training->training_type ?? '')), ['SKILL', 'SKILLS'], true);
        $storedTopicNo = strtoupper(trim((string) ($training->TopicNo ?? '')));
        $topicNo = !$isSkill && preg_match('/^TR\d+$/', $storedTopicNo) ? $storedTopicNo : '';
        $cleanTitle = trim($training->TName ?? '');
        $rawOjt = $isSkill ? '' : trim($training->OJTNo ?? '');
        $hasOjt = !empty($rawOjt) && !in_array(strtoupper($rawOjt), ['-', 'N/A', 'NONE', 'NULL', 'NOT APPLICABLE']) && str_starts_with(strtoupper($rawOjt), 'OJT-');

        if ($hasOjt && $topicNo === '') {
            $topicRow = DB::table('IN_0150A as a')
                ->leftJoin('IN_0150H as h', 'a.TopicNo', '=', 'h.TopicNo')
                ->where('h.OJTCodeNo', $rawOjt)
                ->where(DB::raw('LOWER(TRIM(a.Topic))'), strtolower(trim($training->TName ?? '')))
                ->select('a.TopicNo')
                ->first();
            if ($topicRow) {
                $topicNo = trim($topicRow->TopicNo);
            }
        }
        if (empty($topicNo) && preg_match('/^TR\d+/i', $rawOjt)) {
            $topicNo = strtoupper($rawOjt);
        }
        if (!$isSkill && empty($topicNo)) {
            $topicRow = DB::table('IN_0150A')
                ->where(DB::raw('LOWER(TRIM(Topic))'), strtolower($cleanTitle))
                ->orderBy('TopicNo')
                ->first();
            if (!$topicRow) {
                $topicRow = DB::table('IN_0150')
                    ->where(DB::raw('LOWER(TRIM(Topic))'), strtolower($cleanTitle))
                    ->orderBy('TopicNo')
                    ->first();
            }
            if (!$topicRow) {
                // Cuba sandaran perkataan bentuk tunggal/jamak
                $cleanSingular = rtrim(strtolower($cleanTitle), 's');
                $topicRow = DB::table('IN_0150A')
                    ->where(function($q) use ($cleanSingular) {
                        $q->where(DB::raw('LOWER(TRIM(Topic))'), $cleanSingular)
                          ->orWhere(DB::raw('LOWER(TRIM(Topic))'), $cleanSingular . 's');
                    })
                    ->orderBy('TopicNo')
                    ->first();
            }
            if ($topicRow) {
                $topicNo = trim($topicRow->TopicNo);
            }
        }
        if (!$isSkill && $topicNo === '' && $cleanTitle !== '') {
            $alternateTitle = str_ends_with(strtolower($cleanTitle), ' training')
                ? trim(substr($cleanTitle, 0, -strlen(' training')))
                : $cleanTitle.' training';
            $matchingTopics = collect();
            foreach (['IN_0150A', 'IN_0150'] as $table) {
                $matchingTopics = $matchingTopics->concat(DB::table($table)
                    ->whereRaw('LOWER(TRIM(Topic)) = ?', [strtolower($alternateTitle)])
                    ->pluck('TopicNo'));
            }
            $matchingTopics = $matchingTopics->map(fn ($code) => strtoupper(trim((string) $code)))
                ->filter(fn ($code) => preg_match('/^TR\d+$/', $code))->unique()->values();
            if ($matchingTopics->count() === 1) {
                $topicNo = $matchingTopics->first();
            }
        }
        $training->TopicNo = $topicNo;
        if ($isSkill) $training->OJTNo = null;

        // Selesaikan OJT secara automatik daripada IN_0150H jika tidak ditakrifkan dalam HR_0026
        if (!$hasOjt && !empty($topicNo)) {
            $matchedOjt = null;
            $firstParticipant = DB::table('HR_0027')->where('TRS', $training->TRS)->first();
            if ($firstParticipant) {
                $pEmpNo = trim($firstParticipant->EmpNo ?? $firstParticipant->empno ?? '');
                $pEmp = DB::table('SY_0100')->where('EmpNo', $pEmpNo)->orWhere('empno', $pEmpNo)->first();
                if ($pEmp) {
                    $pDept = trim($pEmp->Dept ?? $pEmp->dept ?? $pEmp->deptcode ?? '');
                    $pSect = trim($pEmp->seccode ?? $pEmp->Sec ?? $pEmp->section_code ?? '');
                    $pPost = trim($pEmp->postcode ?? $pEmp->Post ?? $pEmp->post ?? '');
                    $matchedRow = DB::table('IN_0150H')
                        ->where(DB::raw('TRIM(TopicNo)'), $topicNo)
                        ->where('DeptCode', $pDept)
                        ->where('SectCode', $pSect)
                        ->where('Position', $pPost)
                        ->where('OJTCodeNo', 'LIKE', 'OJT-%')
                        ->first();
                    if ($matchedRow) {
                        $matchedOjt = $matchedRow->OJTCodeNo;
                    }
                }
            }
            if (!$matchedOjt) {
                $firstOjt = DB::table('IN_0150H')
                    ->where(DB::raw('TRIM(TopicNo)'), $topicNo)
                    ->where('OJTCodeNo', 'LIKE', 'OJT-%')
                    ->first();
                if ($firstOjt) {
                    $matchedOjt = $firstOjt->OJTCodeNo;
                }
            }
            if ($matchedOjt) {
                $training->OJTNo = $matchedOjt;
            }
        }

        // Kaedah penilaian berwibawa
        $isTeeSession = (strtoupper(trim($training->TEE_Status ?? '')) === 'YES')
            || str_contains(strtoupper($training->methodology ?? ''), 'TEE')
            || str_contains(strtoupper($training->methodology ?? ''), '6M');

        $masterTopic = TrainingTopic::where('topic_no', $topicNo)
            ->orWhere('title', $training->TName)
            ->first();
        $training->evaluation_method = $masterTopic ? $masterTopic->evaluation_method : ($training->methodology ?? 'OBSERVATION');
        $evals = [];
        $tNameMatchTopicNo = null;
        if (!$isSkill && !empty($training->TName)) {
            $aTopic = DB::table('IN_0150A')->where('Topic', 'LIKE', '%' . trim($training->TName) . '%')->first();
            if ($aTopic) {
                $tNameMatchTopicNo = trim($aTopic->TopicNo);
            }
        }
        $checkTopics = array_filter(array_unique([$topicNo, $tNameMatchTopicNo]));
        foreach ($checkTopics as $tpNo) {
            try {
                $eList = DB::table('IN_0150D')->where('TopicNo', $tpNo)->pluck('Evaluation')->toArray();
                if (!empty($eList)) {
                    $evals = array_merge($evals, $eList);
                }
            } catch (\Exception $ex) {}
            try {
                $eListSrv = DB::connection('sqlsrv')->table('IN_0150D')->where('TopicNo', $tpNo)->pluck('Evaluation')->toArray();
                if (!empty($eListSrv)) {
                    $evals = array_merge($evals, $eListSrv);
                }
            } catch (\Exception $ex) {}
        }

        $hasQuiz = DB::table('quizzes')->where('trs', $trsCode)
            ->orWhere(function($q) use ($topicNo, $tNameMatchTopicNo, $training, $isSkill) {
                if ($topicNo) $q->orWhere('trs', $topicNo);
                if ($tNameMatchTopicNo) $q->orWhere('trs', $tNameMatchTopicNo);
                if (!empty($training->OJTNo)) $q->orWhere('trs', trim($training->OJTNo));
                if (!$isSkill && !empty($training->TName)) $q->orWhere('title', 'LIKE', '%' . trim($training->TName) . '%');
            })->exists();

        $meth = strtoupper(trim($training->methodology ?? ''));
        $hasMethodQuiz = str_contains($meth, 'TEST') || str_contains($meth, 'QUIZ') || str_contains($meth, 'BOTH');

        $hasPaperOrQuizEval = false;
        foreach ($evals as $evItem) {
            $eUpper = strtoupper(trim($evItem));
            if (str_contains($eUpper, 'PAPER') || str_contains($eUpper, 'QUIZ') || str_contains($eUpper, 'WRITTEN') || str_contains($eUpper, 'TEST')) {
                $hasPaperOrQuizEval = true;
                break;
            }
        }

        $training->evaluations = array_values(array_unique(array_filter(array_map('trim', $evals))));
        $training->has_quiz = ($hasQuiz || $hasPaperOrQuizEval || $hasMethodQuiz);

        // Resolve legacy Eva_* flags from IN_0150
        $in0150 = null;
        $lookupTp = !empty($topicNo) ? $topicNo : $tNameMatchTopicNo;
        if (!empty($lookupTp)) {
            $in0150 = DB::table('IN_0150')->where('TopicNo', $lookupTp)->first();
            if (!$in0150) {
                try {
                    $in0150 = DB::connection('sqlsrv')->table('IN_0150')->where('TopicNo', $lookupTp)->first();
                } catch (\Exception $e) {}
            }
        }
        $training->Eva_NR = (int) ($in0150->Eva_NR ?? $training->Eva_NR ?? 0);
        $training->Eva_Practical = (int) ($in0150->Eva_Practical ?? $training->Eva_Practical ?? 0);
        $training->Eva_Paper = (int) ($in0150->Eva_Paper ?? $training->Eva_Paper ?? 0);
        $training->Eva_OJob = (int) ($in0150->Eva_OJob ?? $training->Eva_OJob ?? 0);

        if ($hasPaperOrQuizEval || $hasQuiz || $hasMethodQuiz) {
            $training->Eva_Paper = 1;
        }

        $hasTeeEval = false;
        foreach ($training->evaluations as $evItem) {
            $eUpper = strtoupper(trim($evItem));
            if (str_contains($eUpper, 'TEE') || str_contains($eUpper, 'EFFECTIVENESS') || str_contains($eUpper, '6M')) {
                $hasTeeEval = true;
                break;
            }
        }

        if ($isTeeSession || $hasTeeEval) {
            $training->Eva_TEE = 1;
            $training->Eva_NR = 0;
            $training->TEE_Status = 'Yes';
            if (!in_array('TEE', $training->evaluations)) {
                $training->evaluations[] = 'TEE';
            }
        } else {
            $training->Eva_TEE = 0;
        }

        // Fallback from methodology string
        if (str_contains($meth, 'OBSERVATION') || str_contains($meth, 'JOB') || str_contains($meth, 'OJT')) {
            $training->Eva_OJob = 1;
        }
        if (str_contains($meth, 'PAPER') || str_contains($meth, 'WRITTEN') || str_contains($meth, 'QUIZ')) {
            $training->Eva_Paper = 1;
        }
        if (str_contains($meth, 'PRACTICAL')) {
            $training->Eva_Practical = 1;
        }

        if ($training->Eva_TEE || $training->Eva_OJob || $training->Eva_Paper || $training->Eva_Practical) {
            $training->Eva_NR = 0;
        } elseif ($rawTrainerType === 'EXI' || str_contains($meth, 'NOT REQUIRED')) {
            $training->Eva_NR = 1;
        }

        $participants = [];

        $localParticipants = DB::table('HR_0027')
            ->where('TRS', $trsCode)
            ->where('EmpNo', 'NOT LIKE', 'NO PARTICIPANT%')
            ->where('EmpNo', 'NOT LIKE', '%PARTICIPANTS%')
            ->get();

        $srvParticipantsMap = collect([]);
        if ($localParticipants->isEmpty()) {
            // No local records — load entirely from SQLSRV
            try {
                $srvParticipantsMap = DB::connection('sqlsrv')->table('HR_0027')
                    ->where('TRS', $trsCode)
                    ->where('EmpNo', 'NOT LIKE', 'NO PARTICIPANT%')
                    ->where('EmpNo', 'NOT LIKE', '%PARTICIPANTS%')
                    ->get()
                    ->keyBy(fn($r) => trim($r->EmpNo ?? $r->empno ?? ''));
                $localParticipants = $srvParticipantsMap->values();
            } catch (\Exception $exSrv) {}
        } else {
            // Local records exist — also fetch SQLSRV in parallel for EditUser/EditTime enrichment
            // (clock-in timestamps, QR check-in markers, etc.)
            try {
                $empNosForSrv = $localParticipants->pluck('EmpNo')->map(fn($id) => trim($id))->filter()->unique()->values()->toArray();
                $srvParticipantsMap = DB::connection('sqlsrv')->table('HR_0027')
                    ->where('TRS', $trsCode)
                    ->whereIn('EmpNo', $empNosForSrv)
                    ->get()
                    ->keyBy(fn($r) => trim($r->EmpNo ?? $r->empno ?? ''));
            } catch (\Exception $exSrv) {
                // SQLSRV unavailable — srvParticipantsMap stays empty; local data will drive attendance detection
            }
        }

        $quizAttempts = DB::table('quiz_attempts')
            ->where('trs', $trsCode)
            ->orderBy('submitted_at', 'desc')
            ->get()
            ->keyBy(fn($a) => trim($a->emp_no));

        $quizAttemptsCounts = DB::table('quiz_attempts')
            ->where('trs', $trsCode)
            ->select('emp_no', DB::raw('count(*) as tries'))
            ->groupBy('emp_no')
            ->pluck('tries', 'emp_no');

        // Flag flags on $training
        $training->has_quiz = (bool)($training->has_quiz || $training->Eva_Paper);
        $training->has_ojt  = (bool)($training->Eva_OJob || !empty($training->OJTNo) || str_contains(strtoupper($training->methodology ?? ''), 'OJT') || str_contains(strtoupper($training->methodology ?? ''), 'JOB'));
        $training->has_tee  = (bool)($training->Eva_TEE || strtoupper(trim($training->TEE_Status ?? '')) === 'YES' || str_contains(strtoupper($training->methodology ?? ''), 'TEE'));

        $evaluationsMap = collect([]);
        try {
            $evaluationsMap = DB::table('te_0001')
                ->where(function($q) use ($training, $trsCode) {
                    if (!empty($training->TName)) {
                        $q->where('topic', trim($training->TName));
                    }
                })
                ->get()
                ->keyBy(fn($e) => trim($e->empno));
        } catch (\Exception $exTe) {}


        if ($localParticipants->isNotEmpty()) {
            $empNos = $localParticipants->pluck('EmpNo')->map(fn($id) => trim($id))->filter()->unique()->values()->toArray();
            
            // 1. Bulk muat turun pekerja daripada SY_0100 MySQL tempatan (1ms)
            $employees = DB::table('SY_0100')
                ->whereIn('EmpNo', $empNos)
                ->get()
                ->keyBy(fn($item) => trim($item->EmpNo ?? $item->empno));

            // Jika ada pekerja tiada dalam MySQL tempatan, cari dalam SQLSRV hanya untuk yang tertinggal
            $missingEmpNos = array_diff($empNos, $employees->keys()->toArray());
            if (!empty($missingEmpNos)) {
                try {
                    $srvEmps = DB::connection('sqlsrv')->table('SY_0100')
                        ->whereIn('EmpNo', $missingEmpNos)
                        ->get()
                        ->keyBy(fn($item) => trim($item->EmpNo ?? $item->empno));
                    // Keep numeric employee numbers as keys when filling gaps from SQL Server.
                    $employees = $employees->union($srvEmps);
                } catch (\Exception $exSrvEmps) {}
            }

            // 2. Bulk muat turun penyelia daripada SY_0100 tempatan secara serentak (1ms)
            $superNos = $employees->pluck('supercode')
                ->filter(fn($c) => !empty(trim($c)) && trim($c) !== '-')
                ->unique()
                ->values()
                ->toArray();
            $supervisors = collect();
            if (!empty($superNos)) {
                $supervisors = DB::table('SY_0100')
                    ->whereIn('EmpNo', $superNos)
                    ->get()
                    ->keyBy(fn($item) => trim($item->EmpNo ?? $item->empno));
            }

            foreach ($localParticipants as $lp) {
                $empNo = trim($lp->EmpNo);
                $srvRow = $srvParticipantsMap->get($empNo);

                $srvEditUser = strtoupper(trim($srvRow->EditUser ?? ''));
                $srvAddUser = strtoupper(trim($srvRow->AddUser ?? ''));
                $srvRegistered = strtoupper(trim($srvRow->Registered ?? ''));
                $srvStatusUpper = strtoupper(trim($srvRow->Status ?? ''));
                $localStatusUpper = strtoupper(trim($lp->Status ?? ''));

                // Kehadiran sebenar HANYA disahkan jika:
                // 1. attended == 1 pada rekod HR_0027 tempatan
                // 2. Atau didaftarkan melalui pengimbasan QR / Portal / Mesin Jam (EditUser/AddUser = 'TrainClockSystem', 'QR_CHECKIN', 'AINEDU_QR')
                // 3. Atau Registered == 'YES'
                // 4. Atau Status secara eksplisit adalah 'ATTENDED' / 'VERIFIED'
                // NOTA PENTING: Status legasi 'YES' BUKAN bermakna hadir, tetapi bermaksud didaftarkan (Registered: Yes).
                $isQrCheckIn = in_array($srvEditUser, ['QR_CHECKIN', 'AINEDU_QR', 'TRAINCLOCKSYSTEM']) 
                    || in_array($srvAddUser, ['TRAINCLOCKSYSTEM'])
                    || $srvRegistered === 'YES'
                    || $srvStatusUpper === 'QR' 
                    || $localStatusUpper === 'QR';

                $isAttended = ((int)($lp->attended ?? 0) === 1)
                    || $isQrCheckIn
                    || in_array($localStatusUpper, ['ATTENDED', 'VERIFIED'])
                    || in_array($srvStatusUpper, ['ATTENDED', 'VERIFIED']);

                // Tentukan status paparan dengan tegas:
                if ($isAttended) {
                    $pStatus = (in_array($localStatusUpper, ['VERIFIED']) || in_array($srvStatusUpper, ['VERIFIED'])) ? 'Verified' : 'Attended';
                } elseif (in_array($localStatusUpper, ['ABSENT', 'CANCELLED', 'NO']) || in_array($srvStatusUpper, ['ABSENT', 'CANCELLED', 'NO'])) {
                    $pStatus = 'Absent';
                } else {
                    $pStatus = 'Registered';
                }
                $pStatusUpper = strtoupper($pStatus);

                $emp = $employees->get($empNo);
                $empName = $emp ? mb_strtoupper(trim($emp->EmpName ?? $emp->empname ?? 'STAFF NO: ' . $empNo)) : 'STAFF NO: ' . $empNo;
                $deptCode = $emp ? mb_strtoupper(trim($emp->Dept ?? $emp->dept ?? $emp->DeptCode ?? $emp->deptcode ?? '-')) : '-';
                $secCode = $emp ? trim($emp->seccode ?? $emp->Sec ?? '') : '';
                $postVal = $emp ? mb_strtoupper(trim($emp->Post ?? $emp->post ?? $emp->PostCode ?? $emp->postcode ?? '-')) : '-';
                $gradeVal = $emp ? mb_strtoupper(trim($emp->Grade ?? $emp->grade ?? $emp->gradecode ?? '-')) : '-';
                $divVal = $emp ? mb_strtoupper(trim($emp->Div ?? $emp->div ?? $emp->divcode ?? '-')) : '-';
                $subVal = $emp ? mb_strtoupper(trim($emp->subseccode ?? $emp->SubSecCode ?? '-')) : '-';
                $superNo = $emp ? trim($emp->supercode ?? '') : '';

                $superName = 'NO SUPERVISOR ASSIGNED';
                $superEmail = '';
                if ($superNo && $supervisors->has($superNo)) {
                    $sup = $supervisors->get($superNo);
                    $superName = mb_strtoupper(trim($sup->EmpName ?? $sup->empname ?? ''));
                    $fetchedEmail = trim($sup->Email ?? $sup->email ?? '');
                    if ($fetchedEmail && $fetchedEmail !== '-') {
                        $superEmail = mb_strtolower($fetchedEmail);
                    }
                }

                $rawVerStatus = trim($lp->verification_status ?? '');
                $isVerified = (isset($lp->is_verified) && (bool)$lp->is_verified) 
                    || in_array(strtoupper($rawVerStatus), ['VERIFIED', 'READY FOR FINAL VERIFICATION BY TND']) 
                    || in_array($localStatusUpper, ['VERIFIED'])
                    || in_array($srvStatusUpper, ['VERIFIED']);

                $verStatus = $isVerified ? ($rawVerStatus ?: 'Ready For Final Verification By TnD') : 'PENDING';
                if ($rawVerStatus === 'Ready For Final Verification By TnD') {
                    $verStatus = 'Ready For Final Verification By TnD';
                }
                $quizScore = isset($lp->quiz_score) && $lp->quiz_score !== '' ? $lp->quiz_score : (isset($lp->assessment) ? $lp->assessment : null);
                $quizRemarks = isset($lp->quiz_remarks) && $lp->quiz_remarks !== '' ? trim($lp->quiz_remarks) : null;
                $trainerRating = isset($lp->trainer_rating) ? $lp->trainer_rating : null;
                $trainingRating = isset($lp->training_rating) ? $lp->training_rating : null;
                $verRemarks = isset($lp->verification_remarks) ? $lp->verification_remarks : null;
                
                $isAttendedQr = $isAttended
                    || (isset($lp->attended) && (int)$lp->attended === 1)
                    || in_array(strtoupper($pStatus), ['QR', 'ATTENDED'])
                    || in_array($srvEditUser, ['QR_CHECKIN', 'AINEDU_QR']);

                $clockInTime = null;
                if ($isAttended) {
                    if ($srvRow && !empty($srvRow->EditTime)) {
                        try { $clockInTime = Carbon::parse($srvRow->EditTime)->format('H:i'); } catch (\Exception $e) {}
                    }
                    if (!$clockInTime && !empty($lp->updated_at)) {
                        try { $clockInTime = Carbon::parse($lp->updated_at)->format('H:i'); } catch (\Exception $e) {}
                    }
                    if (!$clockInTime && !empty($lp->Registered) && !str_starts_with($lp->Registered, 'NO')) {
                        try { $clockInTime = Carbon::parse($lp->Registered)->format('H:i'); } catch (\Exception $e) {}
                    }
                    if (!$clockInTime && !empty($lp->created_at)) {
                        try { $clockInTime = Carbon::parse($lp->created_at)->format('H:i'); } catch (\Exception $e) {}
                    }
                }

                $quizAttempt = $quizAttempts->get($empNo);
                $onlineQuizPct  = null;
                $onlineQuizStatus = null;
                $onlineQuizTime = null;
                $quizTrials = (int)($quizAttemptsCounts->get($empNo) ?? 0);

                if ($quizAttempt) {
                    if ($quizAttempt->is_finalized) {
                        $onlineQuizPct    = round($quizAttempt->percentage, 1);
                        $onlineQuizStatus = strtoupper($quizAttempt->status ?? '');
                        $onlineQuizTime   = $quizAttempt->submitted_at
                            ? Carbon::parse($quizAttempt->submitted_at)->format('H:i d/m')
                            : null;
                        if (empty($quizScore) && $quizAttempt->percentage !== null) {
                            $quizScore = round($quizAttempt->percentage, 1);
                        }
                    } else {
                        $onlineQuizStatus = 'UNFINALIZED';
                    }
                    if ($quizTrials === 0) {
                        $quizTrials = 1;
                    }
                }

                // Carian Penilaian TEE
                $evalRow = $evaluationsMap->get($empNo);
                $teeRefnum = $evalRow ? trim($evalRow->refnum ?? '') : null;
                $teeStatus = $evalRow ? trim($evalRow->status ?? '') : null;
                $teeDueDate = ($evalRow && !empty($evalRow->duedate)) ? Carbon::parse($evalRow->duedate)->format('Y-m-d') : null;
                $teeScore = $evalRow ? $evalRow->totaleffective : null;
                $teeTeid = $evalRow ? $evalRow->teid : null;

                // Medan Keputusan Penganjur & OJT
                $organizerResult = !empty($lp->assessment) ? trim($lp->assessment) : ($evalRow ? trim($evalRow->tresult ?? '') : null);
                $ojtStatus = !empty($lp->OJT_Status) ? trim($lp->OJT_Status) : null;
                $ojtScore = !empty($lp->OJT_Score) ? trim($lp->OJT_Score) : null;

                // Kira Countdown 7 Hari Bekerja untuk OJT (daripada tarikh kehadiran / sesi)
                $refDate = null;
                if (!empty($lp->updated_at)) {
                    try { $refDate = Carbon::parse($lp->updated_at); } catch (\Exception $e) {}
                }
                if (!$refDate && !empty($training->TSDate)) {
                    try { $refDate = Carbon::parse($training->TSDate); } catch (\Exception $e) {}
                }
                if (!$refDate) {
                    $refDate = Carbon::now();
                }

                $ojtDeadline = $refDate->copy();
                $wCount = 0;
                while ($wCount < 7) {
                    $ojtDeadline->addDay();
                    if (!$ojtDeadline->isWeekend()) {
                        $wCount++;
                    }
                }
                $nowDay = Carbon::now()->startOfDay();
                $ojtDaysLeft = (int)$nowDay->diffInDays($ojtDeadline->startOfDay(), false);
                $ojtIsOverdue = ($ojtDaysLeft < 0);

                // Kira Countdown 6 Bulan TEE (6 bulan pemerhatian + 7 hari tetingkap pengesahan)
                $teeEndDate = $refDate->copy()->addMonths(6);
                $teeMonthsLeft = max(0, (int)$nowDay->diffInMonths($teeEndDate, false));
                $teeEvalDeadline = $teeEndDate->copy()->addDays(7);
                $teeDaysLeft = (int)$nowDay->diffInDays($teeEvalDeadline, false);
                $teeInObservation = $nowDay->lt($teeEndDate);
                $teeIsOverdue = $nowDay->gt($teeEvalDeadline);

                $participants[] = [
                    'empno'                => $empNo,
                    'name'                 => $empName,
                    'deptcode'             => $deptCode,
                    'seccode'              => $secCode,
                    'grade'                => $gradeVal,
                    'position'             => $postVal,
                    'div'                  => $divVal,
                    'sub'                  => $subVal,
                    'supervisor_no'        => $superNo,
                    'supervisor_name'      => $superName,
                    'supervisor_email'     => $superEmail,
                    'status'               => $pStatus,
                    'registered_at'        => $this->registrationTimestamp($lp, $srvRow),
                    'is_attended'          => $isAttended,
                    'is_attended_qr'       => $isAttendedQr,
                    'is_verified'          => $isVerified,
                    'verification_status'  => $verStatus,
                    'quiz_score'           => $quizScore,
                    'quiz_remarks'         => $quizRemarks,
                    'online_quiz_pct'      => $onlineQuizPct,
                    'online_quiz_status'   => $onlineQuizStatus,
                    'online_quiz_time'     => $onlineQuizTime,
                    'quiz_trials'          => $quizTrials,
                    'trainer_rating'       => $trainerRating,
                    'training_rating'      => $trainingRating,
                    'verification_remarks' => $verRemarks,
                    'clock_in_time'        => $clockInTime,
                    'observation_period'   => $lp->observation_period ?? 6,
                    'organizer_result'     => $organizerResult,
                    'ojt_status'           => $ojtStatus,
                    'ojt_score'            => $ojtScore,
                    'ojt_days_left'        => $ojtDaysLeft,
                    'ojt_is_overdue'       => $ojtIsOverdue,
                    'ojt_due_date'         => $ojtDeadline->format('d/M/Y'),
                    'tee_refnum'           => $teeRefnum,
                    'tee_status'           => $teeStatus,
                    'tee_duedate'          => $teeDueDate ?: $teeEndDate->format('Y-m-d'),
                    'tee_score'            => $teeScore,
                    'tee_teid'             => $teeTeid,
                    'tee_months_left'      => $teeMonthsLeft,
                    'tee_days_left'        => $teeDaysLeft,
                    'tee_in_obs'           => $teeInObservation,
                    'tee_is_overdue'       => $teeIsOverdue,
                ];

            }
        }

        return response()->json([
            'session' => $training,
            'training' => $training,
            'participants' => $participants,
            'portal_sync_failed' => $refreshPortal && (bool) Cache::get($cacheKey . '_failed', false),
        ]);
    }

    private function registrationTimestamp(object $local, ?object $legacy): ?string
    {
        $addDate = substr(trim((string) ($legacy->AddDate ?? $local->AddDate ?? '')), 0, 10);
        $addTime = trim((string) ($legacy->AddTime ?? $local->AddTime ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $addDate)) {
            if (preg_match('/(?:^|[T ])(\d{2}:\d{2}:\d{2})/', $addTime, $matches)) {
                return $addDate.' '.$matches[1];
            }

            $createdAt = trim((string) ($local->created_at ?? ''));
            return str_starts_with($createdAt, $addDate) ? $createdAt : $addDate.' 00:00:00';
        }

        return $local->created_at ?? null;
    }
}
