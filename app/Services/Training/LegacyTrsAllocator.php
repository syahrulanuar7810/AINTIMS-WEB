<?php

namespace App\Services\Training;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\AuditTrail;

/**
 * LegacyTrsAllocator
 *
 * Memberi TRS kepada rekod latihan lama (HR_0020) yang belum mempunyai TRS,
 * supaya ia boleh dipaparkan & dinilai dalam HG15 (Supervisor Task Center).
 *
 * Dasar (diluluskan oleh TnD):
 *  - LAZY / ON-DEMAND sahaja. TIADA backfill pukal (103k+ rekod lama tidak disentuh).
 *  - Format: TRS + YY(tahun rekod) + 5-digit sequence, cth TRS2500043.
 *  - Tiada tag khas (tahun digit YY itu sendiri adalah pengenal kohort).
 *  - Idempotent: jika rekod sudah mempunyai TRS, TRS sedia ada dikembalikan.
 *  - Unik: sequence diambil daripada MAX(TRS{YY}%) merentasi HR_0026 & HR_0020,
 *    +1, dan disahkan belum wujud (gelung pengesahan).
 *  - GAMP 5: setiap penugasan dicatat dalam AuditTrail (ASSIGN_LEGACY_TRS).
 */
class LegacyTrsAllocator
{
    public const AUDIT_ACTION = 'ASSIGN_LEGACY_TRS';

    /**
     * Pastikan rekod latihan (empNo + title + date) mempunyai TRS.
     *
     * Jika rekod sudah mempunyai TRS (dalam HR_0020 atau HR_0026), ia dikembalikan
     * tanpa sebarang perubahan (idempotent). Jika belum, TRS baharu dijana, ditulis
     * ke HR_0020 (kedua-dua DB) serta HR_0026 & HR_0027, dan diaudit.
     *
     * @return string|null  TRS yang sah, atau null jika rekod tidak ditemui / gagal.
     */
    public function ensureTrs(string $empNo, string $title, string $tdate, ?string $venue = null, ?string $trainer = null): ?string
    {
        $empNo = trim($empNo);
        $title = trim($title);
        $tdate = $this->normalizeDate($tdate);

        if ($empNo === '' || $title === '' || !$tdate) {
            return null;
        }

        // 1. Cuba cari rekod HR_0020 sedia ada (CTH: punca kebenaran tahun & TRS).
        $existing = $this->findTrainingRecord($empNo, $title, $tdate);

        // 2. Idempotency — jika sudah mempunyai TRS sah, pulangkan.
        if ($existing && $this->isValidTrs($existing->TopicNo ?? null)) {
            return trim($existing->TopicNo);
        }

        // 3. Tahun diambil daripada tarikh rekod (bukan tahun semasa).
        $yearSuffix = Carbon::parse($tdate)->format('y');

        // 4. Peruntukan TRS baharu secara eksklusif (elak perlumbaan).
        return DB::transaction(function () use ($empNo, $title, $tdate, $yearSuffix, $venue, $trainer, $existing) {
            $trs = $this->allocateNextTrs($yearSuffix, $title);

            if (!$trs) {
                Log::warning("[LegacyTrsAllocator] Gagal menjana TRS untuk {$empNo} / {$title} / {$tdate}");
                return null;
            }

            $venue = $venue ?: ($existing->Venue ?? null) ?: 'Ain Medicare Training Room';
            $trainer = $trainer ?: ($existing->Trainer ?? null) ?: '-';
            $category = $existing->Category ?? null;

            // 5a. Kemaskini HR_0020 (SQLSRV + MySQL) — hanya baris sasaran sahaja.
            $this->updateHr0020TopicNo($empNo, $title, $tdate, $trs);

            // 5b. Cipta HR_0026 (session) jika belum ada.
            $this->upsertSession($trs, $title, $tdate, $venue, $trainer, $category);

            // 5c. Cipta HR_0027 (participant) jika belum ada.
            $this->upsertParticipant($trs, $empNo);

            // 5d. Audit (GAMP 5).
            try {
                AuditTrail::create([
                    'USER_ID' => 'SYSTEM',
                    'USER_NAME' => 'LegacyTrsAllocator',
                    'ACTION_TYPE' => self::AUDIT_ACTION,
                    'PAGE_NAME' => 'HG15 - Legacy TRS Assignment',
                    'DESCRIPTION' => "Assigned legacy TRS {$trs} to training record for employee {$empNo}: \"{$title}\" on {$tdate}.",
                    'OLD_VALUES' => ['TopicNo' => $existing->TopicNo ?? null],
                    'NEW_VALUES' => ['TRS' => $trs],
                    'SIGNATURE_PURPOSE' => self::AUDIT_ACTION,
                    'ESIGN_DATE' => now(),
                    'IP_ADDRESS' => request()?->ip(),
                    'ADDDATE' => now()->format('Y-m-d'),
                    'ADDTIME' => now()->format('H:i:s'),
                ]);
            } catch (\Throwable $e) {
                Log::warning("[LegacyTrsAllocator] AuditTrail gagal: " . $e->getMessage());
            }

            return $trs;
        });
    }

    /**
     * Tugaskan TRS kepada SEMUA rekod HR_0020 lama milik seorang pekerja yang BELUM mempunyai TRS.
     *
     * Digunakan oleh HG15 ("My Personal Training History") apabila penyelia memilih "Assign TRS"
     * pada baris warisan (refnum = HR-RECORD). Ia menugaskan TRS kepada rekod sasaran pekerja
     * tersebut dalam tetingkap masa tertentu (lalai 36 bulan ke belakang), terhad kepada had bilangan.
     *
     * @return array{assigned:int, records:array<int,array{trs:string,title:string,date:string}>}
     */
    public function backfillForEmployee(string $empNo, int $limit = 20, int $months = 36): array
    {
        $empNo = trim($empNo);
        if ($empNo === '') {
            return ['assigned' => 0, 'records' => []];
        }

        $limit = max(1, min(50, $limit));
        $months = max(1, min(120, $months));

        $rows = $this->findLegacyRecordsNeedingTrs($empNo, $limit, $months);

        $assigned = 0;
        $records = [];
        foreach ($rows as $row) {
            $title = trim((string) ($row->Title ?? ''));
            $tdate = substr((string) ($row->TDate ?? ''), 0, 10);
            if ($title === '' || $tdate === '') {
                continue;
            }

            $trs = $this->ensureTrs(
                $empNo,
                $title,
                $tdate,
                trim((string) ($row->Venue ?? '')) ?: null,
                trim((string) ($row->Trainer ?? '')) ?: null
            );

            if ($trs) {
                $assigned++;
                $records[] = ['trs' => $trs, 'title' => $title, 'date' => $tdate];
            }
        }

        return ['assigned' => $assigned, 'records' => $records];
    }

    /**
     * Cari rekod HR_0020 milik pekerja yang belum mempunyai TRS sah,
     * dalam tetingkap masa `$months` ke belakang, terhad kepada `$limit`.
     */
    protected function findLegacyRecordsNeedingTrs(string $empNo, int $limit, int $months)
    {
        $since = Carbon::now()->subMonths($months)->format('Y-m-d');
        $rows = collect();

        // MySQL (cermin) dahulu — lebih pantas.
        try {
            $rows = DB::table('HR_0020')
                ->whereRaw('TRIM(EmpNo) = ?', [$empNo])
                ->whereNotNull('Title')
                ->whereRaw("TRIM(Title) <> ''")
                ->where(function ($w) {
                    $w->whereNull('TopicNo')
                      ->orWhereRaw("TRIM(TopicNo) IN ('', '-')")
                      ->orWhere(function ($x) {
                          $x->where('TopicNo', 'not like', 'TRS%')
                            ->where('TopicNo', 'not like', 'DIR%');
                      });
                })
                ->where('TDate', '>=', $since)
                ->orderByDesc('TDate')
                ->limit($limit)
                ->get(['EmpNo', 'Title', 'TDate', 'Venue', 'Trainer']);
        } catch (\Throwable $e) {
            Log::warning("[LegacyTrsAllocator] findLegacyRecordsNeedingTrs query gagal: " . $e->getMessage());
        }

        // Jika MySQL tiada hasil, cuba SQLSRV.
        if ($rows->isEmpty()) {
            try {
                $rows = DB::connection('sqlsrv')->table('HR_0020')
                    ->whereRaw('RTRIM(LTRIM(EmpNo)) = ?', [$empNo])
                    ->whereNotNull('Title')
                    ->whereRaw("RTRIM(Title) <> ''")
                    ->where(function ($w) {
                        $w->whereNull('TopicNo')
                          ->orWhereRaw("RTRIM(TopicNo) IN ('', '-')")
                          ->orWhere(function ($x) {
                              $x->where('TopicNo', 'not like', 'TRS%')
                                ->where('TopicNo', 'not like', 'DIR%');
                          });
                    })
                    ->whereRaw('CONVERT(varchar(10), TDate, 120) >= ?', [$since])
                    ->orderByDesc('TDate')
                    ->limit($limit)
                    ->get(['EmpNo', 'Title', 'TDate', 'Venue', 'Trainer']);
            } catch (\Throwable $e) {
                Log::warning("[LegacyTrsAllocator] findLegacyRecordsNeedingTrs SQLSRV gagal: " . $e->getMessage());
            }
        }

        return $rows;
    }

    /**
     * Adakah nilai TopicNo ini merupakan TRS/DIR yang sah?
     */
    public function isValidTrs(?string $topicNo): bool
    {
        $t = strtoupper(trim((string) $topicNo));
        if ($t === '') {
            return false;
        }
        return (bool) preg_match('/^(TRS|DIR)\d{2}\d{4,6}$/', $t);
    }

    /**
     * Jana TRS unik seterusnya untuk tahun tertentu.
     * Sequence = MAX(sepadan TRS{YY}%) + 1, merentasi HR_0026 dan HR_0020, disahkan unik.
     */
    protected function allocateNextTrs(string $yearSuffix, string $title = ''): ?string
    {
        $prefix = 'TRS' . $yearSuffix;
        $max = $this->maxSequence($prefix);
        $next = $max + 1;

        // Gelung keselamatan untuk pastikan keunikan merentasi kedua-dua DB.
        $attempts = 0;
        do {
            $candidate = $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
            $collision = $this->trsExists($candidate);
            if (!$collision) {
                return $candidate;
            }
            $next++;
            $attempts++;
        } while ($attempts < 5000);

        return null;
    }

    /**
     * Nilai sequence tertinggi bagi prefix TRS{YY} dalam HR_0026 & HR_0020.
     */
    protected function maxSequence(string $prefix): int
    {
        $max = 0;

        // a) HR_0026 (jadual sesi kanonik).
        foreach ([null, 'sqlsrv'] as $conn) {
            try {
                $q = $conn ? DB::connection($conn) : DB::connection();
                $val = $q->table('HR_0026')
                    ->where('TRS', 'like', $prefix . '%')
                    ->orderByDesc('TRS')
                    ->value('TRS');
                $max = max($max, $this->seqFromTrs($val, $prefix));
            } catch (\Throwable $e) {
                // DB mungkin tiada — abaikan.
            }
        }

        // b) HR_0020 (TopicNo boleh memegang TRS bagi rekod yang sudah dikaitkan).
        foreach ([null, 'sqlsrv'] as $conn) {
            try {
                $q = $conn ? DB::connection($conn) : DB::connection();
                $val = $q->table('HR_0020')
                    ->where('TopicNo', 'like', $prefix . '%')
                    ->orderByDesc('TopicNo')
                    ->value('TopicNo');
                $max = max($max, $this->seqFromTrs($val, $prefix));
            } catch (\Throwable $e) {
                // DB mungkin tiada — abaikan.
            }
        }

        return $max;
    }

    protected function seqFromTrs(?string $trs, string $prefix): int
    {
        $trs = strtoupper(trim((string) $trs));
        if (!str_starts_with($trs, strtoupper($prefix))) {
            return 0;
        }
        $tail = substr($trs, strlen($prefix));
        return ctype_digit($tail) ? (int) $tail : 0;
    }

    protected function trsExists(string $trs): bool
    {
        foreach (['HR_0026', 'HR_0027'] as $table) {
            foreach ([null, 'sqlsrv'] as $conn) {
                try {
                    $q = $conn ? DB::connection($conn) : DB::connection();
                    if ($q->table($table)->where('TRS', $trs)->exists()) {
                        return true;
                    }
                } catch (\Throwable $e) {
                    // abaikan
                }
            }
        }
        return false;
    }

    /**
     * Cari satu rekod HR_0020 yang sepadan (empNo + title + date).
     */
    protected function findTrainingRecord(string $empNo, string $title, string $tdate): ?object
    {
        // Prioritikan SQLSRV (sumber kebenaran), kemudian MySQL.
        try {
            $row = DB::connection('sqlsrv')->table('HR_0020')
                ->whereRaw('RTRIM(LTRIM(EmpNo)) = ?', [$empNo])
                ->whereRaw('RTRIM(Title) = ?', [$title])
                ->whereRaw('CONVERT(varchar(10), TDate, 120) = ?', [$tdate])
                ->first();
            if ($row) {
                return $row;
            }
        } catch (\Throwable $e) {}

        try {
            $row = DB::table('HR_0020')
                ->whereRaw('TRIM(EmpNo) = ?', [$empNo])
                ->whereRaw('TRIM(Title) = ?', [$title])
                ->where('TDate', $tdate)
                ->first();
            if ($row) {
                return $row;
            }
        } catch (\Throwable $e) {}

        return null;
    }

    /**
     * Kemaskini lajur TopicNo bagi baris HR_0020 sasaran (SQLSRV + MySQL).
     */
    protected function updateHr0020TopicNo(string $empNo, string $title, string $tdate, string $trs): void
    {
        try {
            DB::connection('sqlsrv')->table('HR_0020')
                ->whereRaw('RTRIM(LTRIM(EmpNo)) = ?', [$empNo])
                ->whereRaw('RTRIM(Title) = ?', [$title])
                ->whereRaw('CONVERT(varchar(10), TDate, 120) = ?', [$tdate])
                ->update(['TopicNo' => $trs]);
        } catch (\Throwable $e) {
            Log::warning("[LegacyTrsAllocator] SQLSRV HR_0020 update gagal: " . $e->getMessage());
        }

        try {
            DB::table('HR_0020')
                ->whereRaw('TRIM(EmpNo) = ?', [$empNo])
                ->whereRaw('TRIM(Title) = ?', [$title])
                ->where('TDate', $tdate)
                ->update(['TopicNo' => $trs]);
        } catch (\Throwable $e) {
            Log::warning("[LegacyTrsAllocator] MySQL HR_0020 update gagal: " . $e->getMessage());
        }
    }

    /**
     * Cipta/kemaskini baris HR_0026 (session) untuk TRS baharu.
     */
    protected function upsertSession(string $trs, string $title, string $tdate, string $venue, string $trainer, ?string $category): void
    {
        $row = [
            'TRS'         => $trs,
            'TName'       => $title,
            'TSDate'      => $tdate,
            'TEDate'      => $tdate,
            'TSTime'      => '09:00:00',
            'TETime'      => '17:00:00',
            'Venue'       => $venue,
            'Trainer'     => $trainer,
            'TrainerType' => $category ?: 'IN',
            'Status'      => 'Yes',
        ];

        // MySQL
        try {
            if (!DB::table('HR_0026')->where('TRS', $trs)->exists()) {
                $rowM = $row + ['created_at' => now(), 'updated_at' => now()];
                DB::table('HR_0026')->insert($rowM);
            }
        } catch (\Throwable $e) {
            Log::warning("[LegacyTrsAllocator] MySQL HR_0026 insert gagal: " . $e->getMessage());
        }

        // SQLSRV
        try {
            if (!DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $trs)->exists()) {
                $rowS = $row + ['AddUser' => 'SYSTEM', 'AddDate' => now()->format('Y-m-d'), 'AddTime' => now()->format('H:i:s')];
                DB::connection('sqlsrv')->table('HR_0026')->insert($rowS);
            }
        } catch (\Throwable $e) {
            Log::warning("[LegacyTrsAllocator] SQLSRV HR_0026 insert gagal: " . $e->getMessage());
        }
    }

    /**
     * Cipta/kemaskini baris HR_0027 (participant) untuk TRS baharu.
     */
    protected function upsertParticipant(string $trs, string $empNo): void
    {
        try {
            if (!DB::table('HR_0027')->where('TRS', $trs)->where('EmpNo', $empNo)->exists()) {
                DB::table('HR_0027')->insert([
                    'TRS'        => $trs,
                    'EmpNo'      => $empNo,
                    'Status'     => 'Attended',
                    'attended'   => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("[LegacyTrsAllocator] MySQL HR_0027 insert gagal: " . $e->getMessage());
        }

        try {
            if (!DB::connection('sqlsrv')->table('HR_0027')->where('TRS', $trs)->where('EmpNo', $empNo)->exists()) {
                DB::connection('sqlsrv')->table('HR_0027')->insert([
                    'TRS'     => $trs,
                    'EmpNo'   => $empNo,
                    'Status'  => 'Attended',
                    'AddUser' => 'SYSTEM',
                    'AddDate' => now()->format('Y-m-d'),
                    'AddTime' => now()->format('H:i:s'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning("[LegacyTrsAllocator] SQLSRV HR_0027 insert gagal: " . $e->getMessage());
        }
    }

    protected function normalizeDate(string $date): ?string
    {
        try {
            return Carbon::parse($date)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
