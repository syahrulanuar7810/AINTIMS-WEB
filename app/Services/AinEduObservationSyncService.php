<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AinEduObservationSyncService
{
    public function sync(?string $trs = null): int
    {
        return (int) Cache::lock('ainedu:sync-observations', 120)
            ->get(fn () => $this->importPending($trs));
    }

    private function importPending(?string $trs): int
    {
        if ($trs !== null && ($trs = trim($trs)) === '') {
            throw new RuntimeException('A training session is required for observation synchronization.');
        }

        $base = rtrim((string) config('services.ainedu.url'), '/');

        // Match the attendance sync transport (see AutoSyncMirrorService): the deployed portal
        // requires force_ip_resolve=v4, and the CLI/cPanel host has no local CA bundle, so we
        // skip peer verification (as the rest of the AINEdu integration already does).
        $client = Http::withoutVerifying()->withOptions(['force_ip_resolve' => 'v4']);

        $response = $client->timeout(15)->acceptJson()->get(
            $base.'/wp-json/scwp/v1/observation/records',
            $trs === null ? [] : ['trs' => $trs]
        );
        $records = $response->json('observations');
        if (!$response->successful() || $response->json('success') !== true || !is_array($records)) {
            throw new RuntimeException('Unable to read AINEdu observations (HTTP '.$response->status().').');
        }

        $count = 0;
        $failure = null;
        foreach ($records as $record) {
            try {
                $id = $this->import($trs, $record);
                $ack = $client->timeout(15)->acceptJson()->post($base.'/wp-json/scwp/v1/observation/mark-synced', ['ids' => [$id]]);
                if (!$ack->successful() || $ack->json('success') !== true || $ack->json('updated') !== 1) {
                    throw new RuntimeException('AINEdu observation acknowledgement failed (HTTP '.$ack->status().').');
                }
                $count++;
            } catch (\Exception $exception) {
                $failure ??= $exception;
            }
        }
        if ($failure !== null) {
            throw $failure;
        }

        return $count;
    }

    private function import(?string $trs, mixed $record): int
    {
        if (!is_array($record)
            || !isset($record['id'], $record['trs'], $record['trainee_emp_no'], $record['supervisor_emp_no'], $record['evaluated_at'], $record['scores_json'])
            || filter_var($record['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            || !is_string($record['trs'])
            || !is_string($record['trainee_emp_no'])
            || !is_string($record['supervisor_emp_no'])
            || !is_string($record['evaluated_at'])
            || !is_string($record['scores_json'])
            || (isset($record['supervisor_name']) && !is_string($record['supervisor_name']))
            || (isset($record['supervisor_comments']) && !is_string($record['supervisor_comments']))
            || trim($record['trs']) === ''
            || mb_strlen($record['trs']) > 30
            || ($trs !== null && trim($record['trs']) !== $trs)
            || trim((string) $record['trainee_emp_no']) === ''
            || trim((string) $record['supervisor_emp_no']) === ''
            || mb_strlen($record['trainee_emp_no']) > 30
            || mb_strlen($record['supervisor_emp_no']) > 30
            || mb_strlen($record['supervisor_name'] ?? '') > 100
        ) {
            throw new RuntimeException('Invalid AINEdu observation record.');
        }

        $id = (int) $record['id'];
        $trs = trim($record['trs']);
        $empNo = trim((string) $record['trainee_emp_no']);
        $supervisor = trim((string) $record['supervisor_emp_no']);
        $timestamp = (string) $record['evaluated_at'];
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $timestamp);
        if (!$parsed || $parsed->format('Y-m-d H:i:s') !== $timestamp) {
            throw new RuntimeException("Invalid evaluation date for AINEdu observation {$id}.");
        }
        $evaluatedAt = Carbon::parse($timestamp);
        $items = json_decode((string) $record['scores_json'], true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($items) || count($items) < 1 || count($items) > 255) {
            throw new RuntimeException("Invalid checklist for AINEdu observation {$id}.");
        }

        $total = 0;
        $compliant = 0;
        foreach ($items as $item) {
            if (!is_array($item) || !isset($item['score'], $item['task_description'])
                || !is_string($item['task_description'])
                || (isset($item['criteria']) && !is_string($item['criteria']))
                || !is_numeric($item['score']) || (int) $item['score'] != $item['score']
                || (int) $item['score'] < 1 || (int) $item['score'] > 4
                || trim((string) $item['task_description']) === ''
                || mb_strlen((string) $item['task_description']) > 500
                || mb_strlen((string) ($item['criteria'] ?? '')) > 500
            ) {
                throw new RuntimeException("Invalid checklist item for AINEdu observation {$id}.");
            }
            $total += (int) $item['score'];
            $compliant += (int) $item['score'] >= 3 ? 1 : 0;
        }

        $rate = round($total / (count($items) * 4) * 100, 2);
        $status = $rate >= 75 ? 'COMPETENT' : 'NOT_YET_COMPETENT';
        $notes = $record['supervisor_comments'] ?? null;

        DB::transaction(function () use ($id, $trs, $empNo, $supervisor, $evaluatedAt, $items, $compliant, $rate, $status, $notes, $record) {
            $trainings = DB::table('tms_user_trainings')
                ->whereRaw('TRIM(legacy_trs) = ?', [$trs])
                ->whereRaw('TRIM(emp_no) = ?', [$empNo])
                ->whereNull('deleted_at')->lockForUpdate()->get();

            if ($trainings->count() > 1) {
                throw new RuntimeException("Multiple TMS training registrations found for {$trs} / {$empNo}.");
            }

            // Self-heal: participant exists in the legacy HR_0027 roster but has no TMS
            // registration row (legacy sessions were never migrated). Create it on the fly
            // so the online observation can be imported and reflected back to HR_0027 for HG15.
            if ($trainings->count() === 0) {
                $training = $this->ensureUserTraining($trs, $empNo);
            } else {
                $training = $trainings->first();
            }

            $existing = DB::table('tms_job_observations')->where('ainedu_observation_id', $id)->first();
            if ($existing && ((int) $existing->user_training_id !== (int) $training->id || $existing->deleted_at !== null)) {
                throw new RuntimeException("AINEdu observation {$id} conflicts with an existing record.");
            }

            if (!$existing) {
                $number = (int) DB::table('tms_job_observations')
                    ->where('user_training_id', $training->id)->max('observation_number') + 1;
                $observationId = DB::table('tms_job_observations')->insertGetId([
                    'ainedu_observation_id' => $id,
                    'user_training_id' => $training->id,
                    'supervisor_emp_no' => $supervisor,
                    'supervisor_name' => $record['supervisor_name'] ?? null,
                    'observation_number' => $number,
                    'evaluation_date' => $evaluatedAt,
                    'overall_result' => $status,
                    'total_tasks' => count($items),
                    'compliant_tasks' => $compliant,
                    'compliance_rate' => $rate,
                    'supervisor_notes' => $notes,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                foreach ($items as $index => $item) {
                    $isCompliant = (int) $item['score'] >= 3;
                    DB::table('tms_job_observation_checklists')->insert([
                        'observation_id' => $observationId,
                        'sort_order' => $index + 1,
                        'task_description' => $item['task_description'],
                        'criteria' => $item['criteria'] ?? null,
                        'portal_score' => (int) $item['score'],
                        'result' => $isCompliant ? 'COMPLIANT' : 'NON_COMPLIANT',
                        'is_compliant' => $isCompliant,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } else {
                $savedItems = DB::table('tms_job_observation_checklists')
                    ->where('observation_id', $existing->id)->orderBy('sort_order')->get();
                if ($existing->supervisor_emp_no !== $supervisor
                    || Carbon::parse($existing->evaluation_date)->format('Y-m-d H:i:s') !== $evaluatedAt->format('Y-m-d H:i:s')
                    || (float) $existing->compliance_rate !== $rate
                    || $existing->overall_result !== $status
                    || $existing->supervisor_notes !== $notes
                    || $savedItems->count() !== count($items)
                ) {
                    throw new RuntimeException("AINEdu observation {$id} changed after import.");
                }
                foreach ($items as $index => $item) {
                    $saved = $savedItems[$index];
                    if ((int) $saved->portal_score !== (int) $item['score']
                        || $saved->task_description !== $item['task_description']
                        || $saved->criteria !== ($item['criteria'] ?? null)
                    ) {
                        throw new RuntimeException("AINEdu observation {$id} changed after import.");
                    }
                }
                $observationId = $existing->id;
            }

            $later = DB::table('tms_job_observations')
                ->where('user_training_id', $training->id)->whereNull('deleted_at')
                ->where('id', '<>', $observationId)
                ->where(function ($query) use ($evaluatedAt, $id) {
                    $query->where('evaluation_date', '>', $evaluatedAt)
                        ->orWhere(function ($query) use ($evaluatedAt, $id) {
                            $query->where('evaluation_date', $evaluatedAt)
                                ->where(function ($query) use ($id) {
                                    $query->whereNull('ainedu_observation_id')->orWhere('ainedu_observation_id', '>', $id);
                                });
                        });
                })->exists();
            if ($later) {
                return;
            }

            $participant = DB::table('HR_0027')->whereRaw('TRIM(TRS) = ?', [$trs])->whereRaw('TRIM(EmpNo) = ?', [$empNo]);
            if ((clone $participant)->count() !== 1) {
                throw new RuntimeException("A unique local participant is required for {$trs} / {$empNo}.");
            }
            $participant->update([
                'OJT_Status' => $status, 'OJT_Score' => $rate, 'OJT_Remarks' => $notes, 'updated_at' => now(),
            ]);
            DB::table('tms_user_trainings')->where('id', $training->id)->update([
                'ojt_status' => $status, 'ojt_score' => $rate, 'ojt_remarks' => $notes, 'updated_at' => now(),
            ]);

            $legacy = DB::connection('sqlsrv');
            $legacy->transaction(function () use ($legacy, $trs, $empNo, $rate, $status) {
                $result = ['Status' => $status === 'COMPETENT' ? 'C' : 'R'];
                if ($legacy->getSchemaBuilder()->hasColumn('HR_0027', 'OJT_Score')) {
                    $result['OJT_Score'] = $rate;
                }
                $updated = $legacy->table('HR_0027')->where('TRS', $trs)->where('EmpNo', $empNo)->update($result);
                if ($updated !== 1) {
                    throw new RuntimeException("A unique SQL Server participant is required for {$trs} / {$empNo}.");
                }
            });
        });

        return $id;
    }

    /**
     * Pastikan wujud baris tms_user_trainings untuk (TRS, emp_no).
     *
     * Kes lama (warisan) mungkin mempunyai peserta dalam HR_0027 tetapi tiada pendaftaran
     * dalam tms_user_trainings, kerana sesi berkenaan tidak pernah dimigrasi ke jadual TMS.
     * Tanpa baris ini, pencerapan dalam talian tidak dapat dikaitkan, menyebabkan HG15 kekal
     * "PENDING" walaupun penyelia sudah selesai menilai di portal.
     *
     * Kaedah ini mencipta baris tersebut secara idempotent (dipanggil dalam transaksi sedia ada).
     * Ia memerlukan:
     *  - satu sesi tms_training_sessions dengan legacy_trs = TRS (untuk session_id FK), dan
     *  - satu peserta HR_0027 yang sah untuk (TRS, emp_no).
     */
    private function ensureUserTraining(string $trs, string $empNo): object
    {
        // 1. Peserta HR_0027 mesti wujud & unik.
        $participantCount = DB::table('HR_0027')
            ->whereRaw('TRIM(TRS) = ?', [$trs])
            ->whereRaw('TRIM(EmpNo) = ?', [$empNo])
            ->count();
        if ($participantCount !== 1) {
            throw new RuntimeException("A unique local participant is required for {$trs} / {$empNo} (found {$participantCount}).");
        }

        // 2. session_id diperlukan oleh tms_user_trainings (NOT NULL FK).
        $session = DB::table('tms_training_sessions')
            ->whereRaw('TRIM(legacy_trs) = ?', [$trs])
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->first(['id']);

        if (!$session) {
            throw new RuntimeException("No TMS training session (tms_training_sessions) exists for {$trs}; cannot auto-create the registration.");
        }

        // 3. Cipta baris pendaftaran idempotent.
        $now = now();
        $id = DB::table('tms_user_trainings')->insertGetId([
            'session_id'          => $session->id,
            'emp_no'              => $empNo,
            'legacy_trs'          => $trs,
            'attendance_status'   => 'ATTENDED',
            'overall_status'      => 'IN_PROGRESS',
            'resit_count'         => 0,
            'created_at'          => $now,
            'updated_at'          => $now,
        ]);

        \Illuminate\Support\Facades\Log::info("[AinEduObservationSync] Auto-created tms_user_trainings id={$id} for {$trs} / {$empNo} (session_id={$session->id}).");

        return DB::table('tms_user_trainings')->where('id', $id)->first();
    }
}
