<?php

namespace App\Services\Training;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class AttendanceClockService
{
    public static function clockStorageReady(): bool
    {
        return DB::table('migrations')
            ->where('migration', '2026_11_29_000001_create_training_attendance_clock_events')
            ->exists();
    }

    public static function portalImportReady(): bool
    {
        return DB::table('migrations')
            ->whereIn('migration', [
                '2026_11_29_000001_create_training_attendance_clock_events',
                '2026_11_29_000002_add_portal_checkin_id_to_attendance_clock_events',
            ])->count() === 2;
    }

    public function importPortalEvent(string $trs, array $event): void
    {
        $employee = trim((string) ($event['emp_no'] ?? ''));
        $direction = $event['direction'] ?? null;
        $scannedAt = $event['scanned_at'] ?? null;
        $requestId = $event['request_id'] ?? null;
        $attendanceId = $event['attendance_id'] ?? null;
        if (trim((string) ($event['trs'] ?? '')) !== $trs || $employee === ''
            || !in_array($direction, ['IN', 'OUT'], true) || !is_string($requestId) || !Str::isUuid($requestId)
            || !is_string($scannedAt) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $scannedAt)
            || ($attendanceId !== null && (!ctype_digit((string) $attendanceId) || (int) $attendanceId < 1 || $direction !== 'IN'))) {
            throw new RuntimeException('Invalid AINEdu clock event.');
        }
        try {
            $date = \Carbon\Carbon::createFromFormat('!Y-m-d H:i:s', $scannedAt);
        } catch (\Exception $exception) {
            throw new RuntimeException('Invalid AINEdu clock timestamp.', 0, $exception);
        }
        if (!$date || $date->format('Y-m-d H:i:s') !== $scannedAt) {
            throw new RuntimeException('Invalid AINEdu clock timestamp.');
        }

        DB::transaction(function () use ($trs, $employee, $direction, $scannedAt, $requestId, $attendanceId) {
            if (!DB::table('HR_0026')->whereRaw('TRIM(TRS) = ?', [$trs])->lockForUpdate()->first()) {
                throw new RuntimeException('The local training session is missing.');
            }
            if (!DB::table('HR_0027')->whereRaw('TRIM(TRS) = ?', [$trs])
                ->whereRaw('TRIM(EmpNo) = ?', [$employee])->exists()) {
                throw new RuntimeException('The local participant is missing.');
            }

            $existing = $attendanceId !== null
                ? DB::table('training_attendance_clock_events')->where('portal_checkin_id', (int) $attendanceId)->first()
                : DB::table('training_attendance_clock_events')->where('request_id', $requestId)->first();
            if ($attendanceId !== null && !$existing) {
                throw new RuntimeException('The portal check-in must be synchronized before its clock event.');
            }
            if ($existing) {
                if ($existing->trs !== $trs || $existing->emp_no !== $employee
                    || $existing->direction !== $direction || $existing->scanned_at !== $scannedAt) {
                    throw new RuntimeException('AINEdu clock event conflicts with an existing event.');
                }
                return;
            }
            DB::table('training_attendance_clock_events')->insert([
                'trs' => $trs,
                'participant_trs' => $trs,
                'emp_no' => $employee,
                'direction' => $direction,
                'scanned_at' => $scannedAt,
                'request_id' => $requestId,
                'legacy_sync_pending' => false,
            ]);
        });
    }

    private function isAttended(object $participant): bool
    {
        $status = strtoupper(trim((string) ($participant->Status ?? '')));
        $editor = strtoupper(trim((string) ($participant->EditUser ?? '')));
        $creator = strtoupper(trim((string) ($participant->AddUser ?? '')));

        return (int) ($participant->attended ?? 0) === 1
            || in_array($status, ['ATTENDED', 'VERIFIED', 'PRESENT', 'QR'], true)
            || strtoupper(trim((string) ($participant->Registered ?? ''))) === 'YES'
            || in_array($editor, ['QR_CHECKIN', 'AINEDU_QR', 'AINEDU_QUIZ', 'TRAINCLOCKSYSTEM'], true)
            || $creator === 'TRAINCLOCKSYSTEM';
    }

    private function legacyParticipant(string $trs, string $empNo): ?object
    {
        $unpadded = ltrim($empNo, '0');
        $variations = array_unique([$empNo, $unpadded, str_pad($unpadded, 5, '0', STR_PAD_LEFT), str_pad($unpadded, 8, '0', STR_PAD_LEFT)]);
        $records = DB::connection('sqlsrv')->table('HR_0027')
            ->whereRaw('TRIM(TRS) = ?', [$trs])
            ->whereIn(DB::raw('TRIM(EmpNo)'), $variations)
            ->get();
        if ($records->count() > 1) {
            throw new RuntimeException('Multiple legacy participant records match this employee number.');
        }

        return $records->first();
    }

    public function todayState(string $trs, object $participant, ?CarbonInterface $at = null): array
    {
        $empNo = trim((string) $participant->EmpNo);
        $today = ($at ? $at->copy() : now())->startOfDay();
        $last = DB::table('training_attendance_clock_events')
            ->where('trs', $trs)->where('emp_no', $empNo)
            ->where('scanned_at', '>=', $today)
            ->where('scanned_at', '<', $today->copy()->addDay())
            ->orderByDesc('scanned_at')->orderByDesc('id')->first();

        return [
            'date' => $today->format('Y-m-d'),
            'direction' => $last && $last->direction === 'IN' ? 'OUT' : 'IN',
            'last_event_id' => $last ? (string) $last->id : null,
            'clock_in_time' => $last && $last->direction === 'IN'
                ? \Carbon\Carbon::parse($last->scanned_at)->format('g:i a')
                : null,
        ];
    }

    public function record(string $trs, object $participant, string $requestId, ?array $expected = null): object
    {
        $empNo = trim((string) $participant->EmpNo);
        $participantTrs = trim((string) $participant->TRS);

        return DB::transaction(function () use ($trs, $empNo, $participantTrs, $requestId, $expected) {
            $training = DB::table('HR_0026')->whereRaw('TRIM(TRS) = ?', [$trs])->lockForUpdate()->first();
            if (!$training) {
                throw new RuntimeException('The training session could not be found in the local mirror.');
            }
            $locked = DB::table('HR_0027')
                ->whereRaw('TRIM(TRS) = ?', [$participantTrs])
                ->whereRaw('TRIM(EmpNo) = ?', [$empNo])
                ->lockForUpdate()->first();
            if (!$locked) {
                throw new RuntimeException('The registered participant could not be found in the local attendance mirror.');
            }

            $existing = DB::table('training_attendance_clock_events')->where('request_id', $requestId)->first();
            if ($existing) {
                if ($existing->trs !== $trs || $existing->emp_no !== $empNo) {
                    throw new RuntimeException('The scan request has already been used for another participant.');
                }

                $existing->created_new = false;
                return $existing;
            }

            $scannedAt = now();
            $state = $this->todayState($trs, $locked, $scannedAt);
            if ($expected !== null && ($expected['date'] !== $state['date']
                || $expected['direction'] !== $state['direction']
                || $expected['last_event_id'] !== $state['last_event_id'])) {
                throw new ConflictHttpException('Your clocking status has changed. Please verify again before recording attendance.');
            }
            $direction = $state['direction'];
            $localAttended = $this->isAttended($locked);
            $legacyAttended = false;
            if ($direction === 'IN' && !$localAttended) {
                $legacy = $this->legacyParticipant($participantTrs, $empNo);
                $legacyAttended = $legacy && $this->isAttended($legacy);
            }
            $needsSync = $direction === 'IN' && !$localAttended && !$legacyAttended;
            $scannedAt = now();
            if ($scannedAt->format('Y-m-d') !== $state['date']) {
                throw new ConflictHttpException('Your clocking status has changed. Please verify again before recording attendance.');
            }
            $id = DB::table('training_attendance_clock_events')->insertGetId([
                'trs' => $trs,
                'participant_trs' => $participantTrs,
                'emp_no' => $empNo,
                'direction' => $direction,
                'scanned_at' => $scannedAt,
                'request_id' => $requestId,
                'legacy_sync_pending' => $needsSync,
            ]);

            if ($direction === 'IN' && !$localAttended) {
                $status = strtoupper(trim((string) ($locked->Status ?? '')));
                DB::table('HR_0027')
                    ->whereRaw('TRIM(TRS) = ?', [$participantTrs])
                    ->whereRaw('TRIM(EmpNo) = ?', [$empNo])
                    ->update([
                        'attended' => 1,
                        'Status' => in_array($status, ['C', 'R'], true) ? $locked->Status : 'ATTENDED',
                        'updated_at' => $scannedAt,
                    ]);

                $actual = DB::table('HR_0027')->whereRaw('TRIM(TRS) = ?', [$participantTrs])
                    ->where(function ($query) {
                        $query->where('attended', 1)->orWhereIn(DB::raw('UPPER(TRIM(Status))'), ['ATTENDED', 'VERIFIED', 'PRESENT', 'QR']);
                    })->count();
                DB::table('HR_0026')->whereRaw('TRIM(TRS) = ?', [$trs])->update(['Actual' => $actual]);
                DB::table('HR_0026')->whereRaw('TRIM(TRS) = ?', [$trs])
                    ->whereIn('Status', ['OPEN', 'Active', 'ACTIVE', 'CONFIRMED'])
                    ->update(['Status' => 'IN_PROGRESS']);
            }

            $event = DB::table('training_attendance_clock_events')->where('id', $id)->first();
            $event->created_new = true;
            return $event;
        });
    }

    public function syncLegacy(object $event): void
    {
        if (!$event->legacy_sync_pending) {
            return;
        }

        DB::transaction(function () use ($event) {
            $training = DB::table('HR_0026')->whereRaw('TRIM(TRS) = ?', [$event->trs])->lockForUpdate()->first();
            if (!$training) {
                throw new RuntimeException('The training session is missing from the local attendance mirror.');
            }
            $pending = DB::table('training_attendance_clock_events')->where('id', $event->id)
                ->where('legacy_sync_pending', true)->exists();
            if (!$pending) {
                return;
            }

            $record = $this->legacyParticipant($event->participant_trs, $event->emp_no);
            if (!$record) {
                throw new RuntimeException('The participant is missing from the legacy attendance table.');
            }
            $legacy = DB::connection('sqlsrv')->table('HR_0027')
                ->whereRaw('TRIM(TRS) = ?', [$event->participant_trs])
                ->whereRaw('TRIM(EmpNo) = ?', [trim($record->EmpNo)]);

            if (!$this->isAttended($record)) {
                $status = strtoupper(trim((string) ($record->Status ?? '')));
                $changed = $legacy->where('Status', $record->Status)
                    ->where('EditUser', $record->EditUser)
                    ->update([
                        'Status' => in_array($status, ['C', 'R'], true) ? $record->Status : 'ATTENDED',
                        'EditUser' => 'QR_CHECKIN',
                        'EditDate' => date('Y-m-d', strtotime($event->scanned_at)),
                        'EditTime' => date('H:i:s', strtotime($event->scanned_at)),
                    ]);
                if (!$changed) {
                    $current = $this->legacyParticipant($event->participant_trs, $event->emp_no);
                    if (!$current || !$this->isAttended($current)) {
                        throw new RuntimeException('The legacy participant changed during attendance synchronization.');
                    }
                }
            }
            $actual = DB::table('HR_0027')->whereRaw('TRIM(TRS) = ?', [$event->participant_trs])
                ->where(function ($query) {
                    $query->where('attended', 1)->orWhereIn(DB::raw('UPPER(TRIM(Status))'), ['ATTENDED', 'VERIFIED', 'PRESENT', 'QR']);
                })->count();
            $legacyTraining = DB::connection('sqlsrv')->table('HR_0026')->whereRaw('TRIM(TRS) = ?', [$event->trs]);
            if (!(clone $legacyTraining)->exists()) {
                throw new RuntimeException('The training session is missing from the legacy attendance table.');
            }
            (clone $legacyTraining)->update(['Actual' => $actual]);
            (clone $legacyTraining)
                ->whereIn('Status', ['OPEN', 'Active', 'ACTIVE', 'CONFIRMED'])
                ->update(['Status' => 'IN_PROGRESS']);
            DB::table('training_attendance_clock_events')->where('id', $event->id)
                ->update(['legacy_sync_pending' => false]);
        });
    }

    public function syncPending(?string $trs = null): bool
    {
        $query = DB::table('training_attendance_clock_events')
            ->where('legacy_sync_pending', true)->orderBy('id');
        if ($trs !== null) {
            $query->where('trs', $trs);
        }

        $success = true;
        $query->chunkById(100, function ($events) use (&$success) {
            foreach ($events as $event) {
                try {
                    $this->syncLegacy($event);
                } catch (\Throwable $exception) {
                    $success = false;
                    Log::warning('Attendance clock legacy synchronization failed.', [
                        'event_id' => $event->id,
                        'exception' => $exception,
                    ]);
                }
            }
        });

        return $success;
    }
}
