<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\AuditTrail;
use App\Models\TrainingRecord;
use Illuminate\Support\Facades\Auth;

/**
 * TrainingRecordCompletionService
 *
 * Menambah rekod baharu bertarikh ke dalam lejar kompetensi rasmi (HR_0020)
 * apabila seseorang kakitangan menyelesaikan latihan dan disahkan oleh TND.
 *
 * Mengikut peraturan garis masa GAMP / latihan semula, SETIAP kejadian latihan yang
 * selesai mendapat baris baharu HR_0020 SENDIRI (tambah sahaja), kerana setiap latihan
 * mempunyai ID Sesi Latihan (TRS) tersendiri. Ini memelihara rantaian kitaran latihan
 * semula bersejarah (cth. latihan semula bilik bersih selepas 6 bulan).
 *
 * Penulisan dilakukan secara terkawal dan dilog dalam jejak audit kepada KEDUA-DUANYA:
 *   - SQLSRV (AINData - punca kebenaran / HR_0020)
 *   - Cermin MySQL (HR_0020)
 *
 * Jika penulisan legasi (SQLSRV) berjaya tetapi cermin gagal, cermin akan
 * diselaraskan semula semasa bacaan seterusnya (aplikasi sedia ada sandaran ke bacaan langsung).
 * Kami mencatatkan sebarang kegagalan dan bukannya membatalkan tindakan utama.
 */
class TrainingRecordCompletionService
{
    /**
     * Masukkan rekod kompetensi HR_0020 baharu.
     *
     * @param string      $empNo         Nombor pekerja
     * @param string      $title         Topik latihan / tajuk modul (akan ditukar ke huruf besar)
     * @param string|null $completionDate Tarikh selesai/pengesahan (Y-m-d). Lalai adalah hari ini.
     * @param string|null $topicNo       Nilai untuk disimpan dalam HR_0020.TopicNo:
     *                                   - Latihan dalaman biasa -> TRS
     *                                   - OJT -> Nombor Topik OJT (TRxxxx)
     * @param string      $status        Nilai HR_0020.Status (lalai: Competence)
     * @param array       $extra         Medan pilihan tambahan:
     *                                   Venue, Trainer, Period, Category, NOD, Cost, SOPNo, TEE_Status
     * @param string      $source        Punca panggilan ('HG08'|'HG10') untuk perihalan audit.
     * @return bool
     */
    public function recordCompletion(
        string $empNo,
        string $title,
        ?string $completionDate = null,
        ?string $topicNo = null,
        string $status = 'Competence',
        array $extra = [],
        string $source = 'AINTRIMS'
    ): bool {
        $empNo = trim($empNo);
        $title = mb_strtoupper(trim($title));
        if ($empNo === '' || $title === '') {
            return false;
        }

        $tDate = $completionDate ?: date('Y-m-d');
        $topicNo = $topicNo !== '' ? trim((string) $topicNo) : null;

        $data = [
            'EmpNo'      => $empNo,
            'Title'      => $title,
            'TDate'      => $tDate,
            'TopicNo'    => $topicNo,
            'Category'   => $extra['Category'] ?? 'Internal',
            'Status'     => mb_convert_case(trim($status), MB_CASE_TITLE, 'UTF-8'),
            'Venue'      => isset($extra['Venue']) ? mb_strtoupper(trim((string) $extra['Venue'])) : null,
            'Trainer'    => isset($extra['Trainer']) ? mb_strtoupper(trim((string) $extra['Trainer'])) : null,
            'Period'     => isset($extra['Period']) ? trim((string) $extra['Period']) : null,
            'SOPNo'      => isset($extra['SOPNo']) ? trim((string) $extra['SOPNo']) : null,
            'TEE_Status' => isset($extra['TEE_Status']) ? trim((string) $extra['TEE_Status']) : null,
            'NOD'        => $extra['NOD'] ?? null,
            'Cost'       => $extra['Cost'] ?? null,
        ];

        // Normalkan Status kepada huruf yang digunakan dalam lejar legasi
        $statusUpper = mb_strtoupper(trim($status));
        if (in_array($statusUpper, ['COMPETENCE', 'COMPETENT', 'COMPETENCY'])) {
            $data['Status'] = 'Competence';
        } elseif ($statusUpper === 'OBSERVATION') {
            $data['Status'] = 'Observation';
        }

        // Normalkan TopicNo: kekalkan dalam lebar legasi (nvarchar 10) - potong secara selamat
        if ($data['TopicNo'] !== null && mb_strlen($data['TopicNo']) > 10) {
            Log::warning("HR_0020 TopicNo truncated for $empNo: '{$data['TopicNo']}'");
            $data['TopicNo'] = mb_substr($data['TopicNo'], 0, 10);
        }

        $user = Auth::user();
        $addUser = $user ? substr(trim($user->EmpNo) . '@' . trim($user->EmpName), 0, 50) : 'AINTRIMS';
        $now = now();
        $auditUser = $user ? $user->EmpNo : 'SYSTEM';

        // ---------- 1. SQLSRV Legasi (punca kebenaran) ----------
        $legacyOk = false;
        $existingSrv = null;
        try {
            $existingSrv = DB::connection('sqlsrv')->table('HR_0020')
                ->where(DB::raw('RTRIM(LTRIM(EmpNo))'), $empNo)
                ->where(DB::raw('RTRIM(Title)'), $title)
                ->where(function($q) use ($data) {
                    $q->where(DB::raw('UPPER(Status)'), 'OBSERVATION')
                      ->orWhere(DB::raw('RTRIM(TopicNo)'), $data['TopicNo'] ?? '');
                })
                ->first();
        } catch (\Exception $eEx) {}

        if ($existingSrv) {
            try {
                DB::connection('sqlsrv')->table('HR_0020')
                    ->where('EmpNo', $empNo)
                    ->where('Title', $existingSrv->Title)
                    ->where('TDate', $existingSrv->TDate)
                    ->update([
                        'Status'   => $data['Status'],
                        'EditUser' => $addUser,
                        'EditDate' => $now->format('Y-m-d'),
                        'EditTime' => $now->format('H:i:s'),
                    ]);
                $legacyOk = true;
            } catch (\Exception $e) {
                Log::error("HR_0020 (sqlsrv) update failed for {$empNo}/{$title}: " . $e->getMessage());
            }
        } else {
            try {
                DB::connection('sqlsrv')->table('HR_0020')->insert(array_merge($data, [
                    'AddUser' => $addUser,
                    'AddDate' => $now->format('Y-m-d'),
                    'AddTime' => $now->format('H:i:s'),
                ]));
                $legacyOk = true;
            } catch (\Exception $e) {
                Log::error("HR_0020 (sqlsrv) insert failed for {$empNo}/{$title}: " . $e->getMessage());
            }
        }

        // ---------- 2. Cermin MySQL Tempatan ----------
        $mirrorOk = false;
        $existingMy = null;
        try {
            $existingMy = DB::table('HR_0020')
                ->where('EmpNo', $empNo)
                ->where('Title', $title)
                ->where(function($q) use ($data) {
                    $q->where(DB::raw('UPPER(Status)'), 'OBSERVATION')
                      ->orWhere('TopicNo', $data['TopicNo'] ?? '');
                })
                ->first();
        } catch (\Exception $eExMy) {}

        if ($existingMy) {
            try {
                DB::table('HR_0020')
                    ->where('EmpNo', $empNo)
                    ->where('Title', $existingMy->Title)
                    ->where('TDate', $existingMy->TDate)
                    ->update([
                        'Status'     => $data['Status'],
                        'updated_at' => $now,
                    ]);
                $mirrorOk = true;
            } catch (\Exception $e) {
                Log::error("HR_0020 (mysql mirror) update failed for {$empNo}/{$title}: " . $e->getMessage());
            }
        } else {
            try {
                DB::table('HR_0020')->insert([
                    'EmpNo'      => $data['EmpNo'],
                    'Title'      => $data['Title'],
                    'TDate'      => $data['TDate'],
                    'TopicNo'    => $data['TopicNo'],
                    'Venue'      => $data['Venue'],
                    'Trainer'    => $data['Trainer'],
                    'Category'   => $data['Category'],
                    'Status'     => $data['Status'],
                    'SOPNo'      => $data['SOPNo'],
                    'TEE_Status' => $data['TEE_Status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $mirrorOk = true;
            } catch (\Exception $e) {
                Log::error("HR_0020 (mysql mirror) insert failed for {$empNo}/{$title}: " . $e->getMessage());
            }
        }

        // ---------- 3. Jejak audit ----------
        try {
            $isUpdate = ($existingSrv || $existingMy);
            AuditTrail::create([
                'USER_ID'      => $auditUser,
                'USER_NAME'    => $user ? trim($user->EmpName) : 'SYSTEM',
                'ACTION_TYPE'  => $isUpdate ? 'UPDATE' : 'INSERT',
                'PAGE_NAME'    => $source === 'HG10' ? 'HG10 - Final Verification' : ($source === 'HG08' ? 'HG08 - Attendance Verification' : 'Training Record'),
                'DESCRIPTION'  => ($isUpdate ? "Updated HR_0020 to Competence: " : "Inserted HR_0020 training record: ") . "{$data['EmpNo']} | {$data['Title']} | {$data['TDate']} | TopicNo={$data['TopicNo']} | Status={$data['Status']}" . ($legacyOk ? '' : ' [legacy FAILED]'),
                'IP_ADDRESS'   => request()->ip(),
                'ADDDATE'      => $now->format('Y-m-d'),
                'ADDTIME'      => $now->format('H:i:s'),
            ]);
        } catch (\Exception $e) {
            Log::warning("Audit trail write failed for HR_0020 insert: " . $e->getMessage());
        }

        // Anggap berjaya jika punca kebenaran (legasi) telah ditulis.
        // Jika legasi tergendala tetapi cermin berjaya, kita masih kembalikan true supaya penyelarasan
        // semula kemudian hari dapat mengisinya; pemanggil boleh memeriksa melalui pulangan atau log.
        return $legacyOk || $mirrorOk;
    }

    /**
     * Pembungkus kemudahan: rekodkan penyelesaian untuk sesi latihan dalaman biasa (HG08).
     *
     * @param object|array $session    Baris sesi HR_0026 (TRS, TName, TSDate, TEDate, Venue, Trainer, TrainerType, OJTNo, TEE_Status)
     * @param string       $empNo
     * @param string|null  $completionDate
     */
    public function recordSessionCompletion($session, string $empNo, ?string $completionDate = null): bool
    {
        $session = (object) $session;
        $trs = trim((string) ($session->TRS ?? ''));
        $title = trim((string) ($session->TName ?? ''));

        $isOjt = !empty(trim((string) ($session->OJTNo ?? '')));

        // Pemetaan TopicNo mengikut peraturan perniagaan:
        //  - OJT         -> Nombor Topik OJT (TRxxxx)
        //  - Normal      -> TRS
        $topicNo = $isOjt ? trim((string) ($session->TopicNo ?? '')) : $trs;
        if ($isOjt && ($topicNo === '' || $topicNo === '0')) {
            $topicNo = $trs; // sandaran
        }

        $trainerType = trim((string) ($session->TrainerType ?? ''));
        $category = null;
        $trainerTypeUpper = mb_strtoupper($trainerType);
        if ($isOjt) {
            $category = 'Internal';
        } elseif (in_array($trainerTypeUpper, ['EX', 'EXI', 'EXTERNAL'])) {
            $category = 'External';
        } else {
            $category = 'Internal';
        }

        $period = null;
        if (!empty($session->TSDate) && !empty($session->TEDate)) {
            try {
                $period = \Carbon\Carbon::parse($session->TDate ?? $session->TSDate)->format('Y-m-d')
                    . ' to ' . \Carbon\Carbon::parse($session->TEDate)->format('Y-m-d');
            } catch (\Exception $e) {
                $period = null;
            }
        }

        return $this->recordCompletion(
            $empNo,
            $title,
            $completionDate,
            $topicNo,
            'Competence',
            [
                'Category'   => $category,
                'Venue'      => $session->Venue ?? null,
                'Trainer'    => $session->Trainer ?? null,
                'Period'     => $period,
                'TEE_Status' => $session->TEE_Status ?? null,
            ],
            'HG08'
        );
    }
}
