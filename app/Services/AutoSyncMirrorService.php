<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Services\Training\AttendanceClockService;

class AutoSyncMirrorService
{
    /**
     * Manifes lengkap semua jadual cermin legasi bersama label UI dan ikon.
     */
    public static function getTableManifest(): array
    {
        return [
            [
                'key' => 'sy_0050',
                'sqlsrv' => 'SY_0050',
                'mysql' => 'SY_0050',
                'label' => 'User Security & Password Authentication',
                'category' => 'SECURITY & AUTH',
                'icon' => 'bi-shield-lock-fill'
            ],
            [
                'key' => 'sy_0055n',
                'sqlsrv' => 'SY_0055N',
                'mysql' => 'SY_0055N',
                'label' => 'Program Authorization & Access Levels (01-05)',
                'category' => 'SECURITY & AUTH',
                'icon' => 'bi-key-fill'
            ],
            [
                'key' => 'sy_0100',
                'sqlsrv' => 'SY_0100',
                'mysql' => 'SY_0100',
                'label' => 'Employee Master Directory & Supervisor Hierarchy',
                'category' => 'ORGANIZATION',
                'icon' => 'bi-people-fill'
            ],
            [
                'key' => 'sy_0180',
                'sqlsrv' => 'SY_0180',
                'mysql' => 'SY_0180',
                'label' => 'Division, Department & Section Master Codes',
                'category' => 'ORGANIZATION',
                'icon' => 'bi-diagram-3-fill'
            ],
            [
                'key' => 'sy_0040',
                'sqlsrv' => 'SY_0040',
                'mysql' => 'SY_0040',
                'label' => 'System Sequence Generators (TRS Numbers)',
                'category' => 'CORE SYSTEM',
                'icon' => 'bi-hash'
            ],
            [
                'key' => 'hr_0026',
                'sqlsrv' => 'HR_0026',
                'mysql' => 'HR_0026',
                'label' => 'Training Master Sessions & Schedules',
                'category' => 'TRAINING SESSIONS',
                'icon' => 'bi-calendar-check-fill'
            ],
            [
                'key' => 'hr_0027',
                'sqlsrv' => 'HR_0027',
                'mysql' => 'HR_0027',
                'label' => 'Trainee Attendance, Quiz Scores & OJT Marks',
                'category' => 'TRAINING SESSIONS',
                'icon' => 'bi-person-badge-fill'
            ],
            [
                'key' => 'hr_0020',
                'sqlsrv' => 'HR_0020',
                'mysql' => 'HR_0020',
                'label' => 'Historical Employee Training Logs & Qualifications',
                'category' => 'HISTORICAL LOGS',
                'icon' => 'bi-clock-history'
            ],
            [
                'key' => 'ainedu_lms',
                'sqlsrv' => 'HR_0020 (Historical Ledger)',
                'mysql' => 'HR_0020',
                'display_source' => 'ainedu.ainmedicare.com.my',
                'label' => 'AINEdu Online Learning & Quiz Portal Records',
                'category' => 'EXTERNAL LMS (AINEDU)',
                'icon' => 'bi-mortarboard-fill'
            ],
            [
                'key' => 'in_0150',
                'sqlsrv' => 'IN_0150',
                'mysql' => 'IN_0150',
                'label' => 'OJT Matrix & Competency Setup',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-journal-check'
            ],
            [
                'key' => 'in_0150a',
                'sqlsrv' => 'IN_0150A',
                'mysql' => 'IN_0150A',
                'label' => 'OJT Course Topics & Definitions',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-book-half'
            ],
            [
                'key' => 'in_0150b',
                'sqlsrv' => 'IN_0150B',
                'mysql' => 'IN_0150B',
                'label' => 'OJT Department & Scope Matrix',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-building'
            ],
            [
                'key' => 'in_0150c',
                'sqlsrv' => 'IN_0150C',
                'mysql' => 'IN_0150C',
                'label' => 'Training Frequency Standards',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-arrow-repeat'
            ],
            [
                'key' => 'in_0150d',
                'sqlsrv' => 'IN_0150D',
                'mysql' => 'IN_0150D',
                'label' => 'Training Evaluation Methodology Criteria',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-clipboard2-pulse'
            ],
            [
                'key' => 'in_0150e',
                'sqlsrv' => 'IN_0150E',
                'mysql' => 'IN_0150E',
                'label' => 'Job Grade Eligibility & Targets',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-award'
            ],
            [
                'key' => 'in_0150f',
                'sqlsrv' => 'IN_0150F',
                'mysql' => 'IN_0150F',
                'label' => 'Standard Operating Procedures (SOPs) Cross-Reference',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-file-earmark-medical-fill'
            ],
            [
                'key' => 'in_0150g',
                'sqlsrv' => 'IN_0150G',
                'mysql' => 'IN_0150G',
                'label' => 'Authorized Certified Trainers & Instructors',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-person-workspace'
            ],
            [
                'key' => 'in_0150h',
                'sqlsrv' => 'IN_0150H',
                'mysql' => 'IN_0150H',
                'label' => 'OJT Assessment Tasks & Practical Checklist Items',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-list-check'
            ],
            [
                'key' => 'in_0151',
                'sqlsrv' => 'IN_0151',
                'mysql' => 'IN_0151',
                'label' => 'OJT Practical Evaluation Criteria Items',
                'category' => 'OJT & CRITERIA',
                'icon' => 'bi-check2-circle'
            ],
        ];
    }

    /**
     * Dapatkan metadata sumber pangkalan data (Hos, Nama Pangkalan Data, Persekitaran).
     */
    public static function getDatabaseSourceInfo(): array
    {
        $isProd = app()->environment('production');
        $host = config('database.connections.sqlsrv.host');
        $database = config('database.connections.sqlsrv.database');

        return [
            'environment' => $isProd ? 'PRODUCTION (LIVE)' : 'DEVELOPMENT (STAGING)',
            'source_server' => $host,
            'source_database' => $database,
            'is_production' => $isProd,
        ];
    }

    /**
     * Semak sama ada sambungan SQLSRV boleh dicapai (had masa 1s).
     */
    public static function isSqlsrvReachable(): bool
    {
        if (Cache::get('sqlsrv_offline')) {
            return false;
        }

        static $cachedReachable = null;
        if ($cachedReachable !== null) {
            return $cachedReachable;
        }

        try {
            $host = config('database.connections.sqlsrv.host', '194.100.1.249');
            $port = (int)config('database.connections.sqlsrv.port', 1433);
            
            $fp = @fsockopen($host, $port, $errno, $errstr, 1);
            if ($fp) {
                fclose($fp);
                $cachedReachable = true;
                return true;
            }
            $cachedReachable = false;
            return false;
        } catch (\Exception $e) {
            $cachedReachable = false;
            return false;
        }
    }

    /**
     * Pemetaan kunci primer/semula jadi bagi setiap jadual cermin.
     */
    public static function getTablePrimaryKeys(): array
    {
        return [
            'sy_0050'  => ['EmpNo'],
            'sy_0055n' => ['EmpNo', 'ProgID'],
            'sy_0100'  => ['EmpNo'],
            'sy_0180'  => ['CODE'],
            'sy_0040'  => ['MSYO', 'KEYCD1'],
            'hr_0026'  => ['TRS'],
            'hr_0027'  => ['TRS', 'EmpNo'],
            'hr_0020'  => ['EmpNo', 'TDate', 'Title'],
            'in_0150'  => ['TopicNo'],
            'in_0150a' => ['TopicNo'],
            'in_0150b' => ['TopicNo', 'DeptCode', 'DivCode', 'SectCode', 'SubSectCode', 'UnitCode'],
            'in_0150c' => ['TopicNo', 'Frequency'],
            'in_0150d' => ['TopicNo', 'Evaluation'],
            'in_0150e' => ['TopicNo', 'Grade', 'DeptCode', 'DivCode', 'SectCode', 'SubSectCode', 'UnitCode'],
            'in_0150f' => ['TopicNo', 'SOPNo'],
            'in_0150g' => ['TopicNo', 'Trainer'],
            'in_0150h' => ['TopicNo', 'DeptCode', 'DivCode', 'Position', 'SectCode', 'SubSectCode', 'UnitCode'],
            'in_0151'  => ['TopicNo', 'SeqNo'],
        ];
    }

    /**
     * Selaraskan satu jadual mengikut kunci daripada SQLSRV ke jadual cermin MySQL tempatan.
     * Lalai kepada imbasan delta tambahan ultra pantas apabila jadual tempatan sudah mempunyai data.
     */
    public static function syncSingleTable(string $tableKey, bool $forceFull = false): array
    {
        $manifest = collect(static::getTableManifest())->keyBy('key');
        $cleanKey = strtolower(trim($tableKey));
        $tableInfo = $manifest->get($cleanKey);

        if (!$tableInfo) {
            return [
                'success' => false,
                'message' => "Unknown table key: {$tableKey}",
                'records_count' => 0,
                'time_ms' => 0
            ];
        }

        if ($cleanKey === 'ainedu_lms') {
            return static::syncAinEduRecords($forceFull);
        }

        $mysqlTable = $tableInfo['mysql'];
        $sqlsrvTable = $tableInfo['sqlsrv'];
        $startTime = microtime(true);

        try {
            $localCount = 0;
            try {
                $localCount = DB::connection('mysql')->table($mysqlTable)->count();
            } catch (\Exception $exTable) {}

            // Semak kebolehcapaian: jika luar talian, kekalkan jadual cermin tempatan sedia ada dengan selamat
            if (!static::isSqlsrvReachable()) {
                return [
                    'success' => true,
                    'offline' => true,
                    'table' => $tableKey,
                    'mysql_table' => $mysqlTable,
                    'message' => "SQLSRV offline. Verified {$localCount} cached rows in local mirror.",
                    'records_count' => $localCount,
                    'time_ms' => round((microtime(true) - $startTime) * 1000, 2)
                ];
            }

            @ini_set('memory_limit', '512M');

            // Imbasan delta tambahan: Jika jadual cermin tempatan sudah berpenghuni, imbas rekod baharu/diubah suai sahaja!
            if ($localCount > 0 && !$forceFull) {
                return static::syncIncrementalTable($cleanKey, $tableInfo, $localCount, $startTime);
            }

            // Penyelarasan awal penuh: Jadual kosong atau pembinaan semula penuh pentadbiran diminta
            return static::syncFullTable($cleanKey, $tableInfo, $startTime);

        } catch (\Exception $e) {
            $elapsedMs = round((microtime(true) - $startTime) * 1000, 2);
            $localCount = 0;
            try {
                $localCount = DB::connection('mysql')->table($mysqlTable)->count();
            } catch (\Exception $ex) {}

            return [
                'success' => true, // Kekal berdaya tahan supaya aliran kemajuan diteruskan
                'offline' => true,
                'table' => $tableKey,
                'mysql_table' => $mysqlTable,
                'records_count' => $localCount,
                'time_ms' => $elapsedMs,
                'message' => "Fallback: {$localCount} records verified ({$e->getMessage()})"
            ];
        }
    }

    /**
     * Penyelarasan delta tambahan berkelajuan tinggi:
     * Mengimbas SQLSRV untuk rekod baharu atau yang diubah suai sejak cap masa tanda aras tinggi (watermark).
     */
    protected static function syncIncrementalTable(string $cleanKey, array $tableInfo, int $localCount, float $startTime): array
    {
        $mysqlTable = $tableInfo['mysql'];
        $sqlsrvTable = $tableInfo['sqlsrv'];
        $pks = static::getTablePrimaryKeys()[$cleanKey] ?? ['id'];

        // Tentukan cap masa tanda aras (watermark)
        $watermarkKey = "mirror_sync_watermark_{$cleanKey}";
        $cachedWatermark = Cache::get($watermarkKey);
        
        $watermarkDate = null;
        if ($cachedWatermark) {
            $watermarkDate = substr($cachedWatermark, 0, 10);
        } else {
            $maxDate = null;
            try {
                if (\Illuminate\Support\Facades\Schema::connection('mysql')->hasColumn($mysqlTable, 'created_at')) {
                    $maxDate = DB::connection('mysql')->table($mysqlTable)->max('created_at');
                }
                if (!$maxDate && \Illuminate\Support\Facades\Schema::connection('mysql')->hasColumn($mysqlTable, 'updated_at')) {
                    $maxDate = DB::connection('mysql')->table($mysqlTable)->max('updated_at');
                }
                if (!$maxDate && \Illuminate\Support\Facades\Schema::connection('mysql')->hasColumn($mysqlTable, 'ADDDATE')) {
                    $maxDate = DB::connection('mysql')->table($mysqlTable)->max('ADDDATE');
                }
                if (!$maxDate && \Illuminate\Support\Facades\Schema::connection('mysql')->hasColumn($mysqlTable, 'AddDate')) {
                    $maxDate = DB::connection('mysql')->table($mysqlTable)->max('AddDate');
                }
            } catch (\Exception $exW) {}

            if ($maxDate) {
                $watermarkDate = substr((string)$maxDate, 0, 10);
            } else {
                $watermarkDate = date('Y-m-d', strtotime('-7 days'));
            }
        }

        // Gunakan tetingkap pertindihan keselamatan 2 hari bagi memastikan tiada percanggahan masa jam atau entri tarikh lampau terlepas
        $safeWatermark = date('Y-m-d', strtotime('-2 days', strtotime($watermarkDate)));

        $query = DB::connection('sqlsrv')->table($sqlsrvTable);

        // Pengoptimuman untuk Induk Pekerja: Selaraskan pekerja aktif sahaja
        if (in_array(strtolower($sqlsrvTable), ['sy_0100', 'sy_0100n'])) {
            $query->whereRaw("RTRIM(LTRIM(ResignStatus)) != 'YES'");
        }
        if (strtolower($sqlsrvTable) === 'sy_0040') {
            $query->where('MSYO', 'Training Session');
        }

        // Kenal pasti lajur tarikh yang tersedia dalam SQLSRV
        $srvCols = \Illuminate\Support\Facades\Schema::connection('sqlsrv')->getColumnListing($sqlsrvTable);
        $dateCandidates = ['AddDate', 'EditDate', 'ADDDATE', 'EDITDATE', 'ChangeDate', 'EffDate', 'LoginDate'];
        $dateCols = array_values(array_intersect($dateCandidates, $srvCols));

        if (!empty($dateCols)) {
            $query->where(function($q) use ($dateCols, $safeWatermark) {
                foreach ($dateCols as $idx => $col) {
                    if ($idx === 0) {
                        $q->where($col, '>=', $safeWatermark);
                    } else {
                        $q->orWhere($col, '>=', $safeWatermark);
                    }
                }
            });
        }

        $deltaRows = $query->get();
        $deltaCount = count($deltaRows);

        // Jika tiada rekod berubah, kembalikan serta-merta!
        if ($deltaCount === 0) {
            Cache::forever($watermarkKey, now()->toDateTimeString());
            $elapsedMs = round((microtime(true) - $startTime) * 1000, 2);
            return [
                'success' => true,
                'offline' => false,
                'mode' => 'incremental',
                'table' => $cleanKey,
                'mysql_table' => $mysqlTable,
                'records_count' => 0,
                'total_verified' => $localCount,
                'time_ms' => $elapsedMs,
                'message' => "Up-to-date (0 new records, {$localCount} cached verified)"
            ];
        }

        // Sediakan lajur destinasi MySQL yang sah dan carian tidak sensitif huruf
        $rawDestCols = \Illuminate\Support\Facades\Schema::connection('mysql')->getColumnListing($mysqlTable);
        $destCols = array_flip($rawDestCols);
        $lowerColMap = [];
        foreach ($rawDestCols as $colName) {
            $lowerColMap[strtolower($colName)] = $colName;
        }

        $preparedRows = [];
        foreach ($deltaRows as $row) {
            $preparedRows[] = static::formatRowForMirror($row, $mysqlTable, $destCols, $lowerColMap);
        }

        $insertedCount = 0;
        $updatedCount = 0;

        // Pemadanan kelompok berkelajuan tinggi khusus untuk HR_0020
        if ($cleanKey === 'hr_0020') {
            $empNos = array_unique(array_filter(array_column($preparedRows, 'EmpNo')));
            $existingMap = collect();
            if (!empty($empNos)) {
                $existingMap = DB::connection('mysql')->table('HR_0020')
                    ->whereIn('EmpNo', $empNos)
                    ->select('id', 'EmpNo', 'TDate', 'Title')
                    ->get()
                    ->keyBy(function($r) {
                        return trim($r->EmpNo) . '|' . trim($r->TDate) . '|' . trim($r->Title);
                    });
            }

            $toInsert = [];
            foreach ($preparedRows as $row) {
                $cKey = trim($row['EmpNo'] ?? '') . '|' . trim($row['TDate'] ?? '') . '|' . trim($row['Title'] ?? '');
                if ($existingMap->has($cKey)) {
                    $exId = $existingMap->get($cKey)->id;
                    DB::connection('mysql')->table('HR_0020')->where('id', $exId)->update($row);
                    $updatedCount++;
                } else {
                    $toInsert[] = $row;
                }
            }

            if (!empty($toInsert)) {
                foreach (array_chunk($toInsert, 100) as $chunk) {
                    try {
                        DB::connection('mysql')->table('HR_0020')->insert($chunk);
                        $insertedCount += count($chunk);
                    } catch (\Exception $exIns) {
                        foreach ($chunk as $singleRow) {
                            try {
                                DB::connection('mysql')->table('HR_0020')->insert($singleRow);
                                $insertedCount++;
                            } catch (\Exception $eS) {}
                        }
                    }
                }
            }
        } else {
            // Upsert umum bagi jadual-jadual lain menggunakan kunci primer (PK) berdaftar
            foreach ($preparedRows as $row) {
                $pkConditions = [];
                foreach ($pks as $pkCol) {
                    if (isset($row[$pkCol])) {
                        $pkConditions[$pkCol] = $row[$pkCol];
                    }
                }

                if (!empty($pkConditions)) {
                    try {
                        $exists = DB::connection('mysql')->table($mysqlTable)->where($pkConditions)->first();
                        if ($exists) {
                            $updateData = $row;
                            if ($cleanKey === 'hr_0027') {
                                // Local OJT edits and portal imports own the score on existing rows.
                                unset($updateData['OJT_Score']);
                            }
                            if (isset($exists->id)) {
                                unset($updateData['id']);
                            }
                            DB::connection('mysql')->table($mysqlTable)->where($pkConditions)->update($updateData);
                            $updatedCount++;
                        } else {
                            DB::connection('mysql')->table($mysqlTable)->insert($row);
                            $insertedCount++;
                        }
                    } catch (\Exception $exUp) {
                        try {
                            DB::connection('mysql')->table($mysqlTable)->insert($row);
                            $insertedCount++;
                        } catch (\Exception $exSingle) {}
                    }
                }
            }
        }

        Cache::forever($watermarkKey, now()->toDateTimeString());
        $newTotal = DB::connection('mysql')->table($mysqlTable)->count();
        $elapsedMs = round((microtime(true) - $startTime) * 1000, 2);

        return [
            'success' => true,
            'offline' => false,
            'mode' => 'incremental',
            'table' => $cleanKey,
            'mysql_table' => $mysqlTable,
            'records_count' => $deltaCount,
            'inserted' => $insertedCount,
            'updated' => $updatedCount,
            'total_verified' => $newTotal,
            'time_ms' => $elapsedMs,
            'message' => "Synced {$deltaCount} new/modified records ({$insertedCount} added, {$updatedCount} updated, {$newTotal} verified)"
        ];
    }

    /**
     * Penyelarasan awal penuh untuk jadual kosong atau pembinaan semula pentadbiran secara paksa.
     */
    protected static function syncFullTable(string $cleanKey, array $tableInfo, float $startTime): array
    {
        $mysqlTable = $tableInfo['mysql'];
        $sqlsrvTable = $tableInfo['sqlsrv'];

        // Dapatkan baris sumber daripada SQLSRV dengan penapis pekerja aktif
        $query = DB::connection('sqlsrv')->table($sqlsrvTable);

        if (in_array(strtolower($sqlsrvTable), ['sy_0100', 'sy_0100n'])) {
            $query->whereRaw("RTRIM(LTRIM(ResignStatus)) != 'YES'");
        }
        if (strtolower($sqlsrvTable) === 'sy_0040') {
            $query->where('MSYO', 'Training Session');
        }

        // Lajur destinasi yang sah dan carian tidak sensitif huruf
        $rawDestCols = \Illuminate\Support\Facades\Schema::connection('mysql')->getColumnListing($mysqlTable);
        $destCols = array_flip($rawDestCols);
        $lowerColMap = [];
        foreach ($rawDestCols as $colName) {
            $lowerColMap[strtolower($colName)] = $colName;
        }

        // Kosongkan (truncate) jadual cermin MySQL tempatan
        DB::connection('mysql')->table($mysqlTable)->truncate();

        $insertBatch = [];
        $syncedCount = 0;

        foreach ($query->cursor() as $row) {
            $filteredRow = static::formatRowForMirror($row, $mysqlTable, $destCols, $lowerColMap);
            $insertBatch[] = $filteredRow;

            if (count($insertBatch) >= 200) {
                try {
                    DB::connection('mysql')->table($mysqlTable)->insert($insertBatch);
                    $syncedCount += count($insertBatch);
                } catch (\Exception $eBatch) {
                    foreach ($insertBatch as $singleRow) {
                        try {
                            DB::connection('mysql')->table($mysqlTable)->insert($singleRow);
                            $syncedCount++;
                        } catch (\Exception $exSingle) {}
                    }
                }
                $insertBatch = [];
            }
        }

        if (!empty($insertBatch)) {
            try {
                DB::connection('mysql')->table($mysqlTable)->insert($insertBatch);
                $syncedCount += count($insertBatch);
            } catch (\Exception $eBatch) {
                foreach ($insertBatch as $singleRow) {
                    try {
                        DB::connection('mysql')->table($mysqlTable)->insert($singleRow);
                        $syncedCount++;
                    } catch (\Exception $exSingle) {}
                }
            }
        }

        Cache::forever("mirror_sync_watermark_{$cleanKey}", now()->toDateTimeString());
        $elapsedMs = round((microtime(true) - $startTime) * 1000, 2);

        return [
            'success' => true,
            'offline' => false,
            'mode' => 'full',
            'table' => $cleanKey,
            'mysql_table' => $mysqlTable,
            'records_count' => $syncedCount,
            'total_verified' => $syncedCount,
            'time_ms' => $elapsedMs,
            'message' => "Initial sync: {$syncedCount} records in {$elapsedMs}ms"
        ];
    }

    /**
     * Petakan, bersihkan, dan format baris legasi SQLSRV untuk pemasukan ke dalam MySQL.
     */
    protected static function formatRowForMirror(object|array $row, string $mysqlTable, array $destCols, array $lowerColMap): array
    {
        $rowArray = (array) $row;
        $cleanKey = strtolower(trim($mysqlTable));

        // Alias legasi bagi percanggahan nama lajur
        $aliases = [
            'sy_0100' => [
                'deptcode' => 'Dept',
                'divcode'  => 'Div',
                'postcode' => 'Post',
            ],
            'sy_0100n' => [
                'deptcode' => 'Dept',
                'divcode'  => 'Div',
                'postcode' => 'Post',
            ],
        ];
        $tblAliases = $aliases[$cleanKey] ?? [];

        $mappedRow = [];
        foreach ($rowArray as $k => $v) {
            $lk = strtolower($k);
            $targetCol = $tblAliases[$lk] ?? ($lowerColMap[$lk] ?? null);
            if (!$targetCol) {
                continue;
            }

            if (is_string($v)) {
                $v = trim(mb_convert_encoding($v, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252'));
            }

            // Bersihkan medan tarikh
            if (in_array(strtolower($targetCol), ['tdate', 'tsdate', 'tedate', 'birthdate', 'passdate', 'permitdate', 'confirmdate', 'resign', 'retire', 'retiredate', 'paradeeffectivedt', 'medicaldate', 'joindate'])) {
                if (empty($v) || in_array($v, ['-', '-   -', '?', '0000-00-00', 'NIL'])) {
                    $v = null;
                } else {
                    $ts = strtotime($v);
                    $v = ($ts && $ts > 0) ? date('Y-m-d', $ts) : null;
                }
            }

            $mappedRow[$targetCol] = $v;
        }

        // Tetapkan created_at jika disokong dan tiada
        if (isset($destCols['created_at']) && !isset($mappedRow['created_at'])) {
            $addDateVal = $rowArray['AddDate'] ?? $rowArray['ADDDATE'] ?? null;
            $addTimeVal = $rowArray['AddTime'] ?? $rowArray['ADDTIME'] ?? null;
            $datePart = !empty($addDateVal) ? substr((string)$addDateVal, 0, 10) : date('Y-m-d');
            $timePart = '00:00:00';
            if (!empty($addTimeVal)) {
                $rawTime = (string)$addTimeVal;
                if (strlen($rawTime) >= 19 && str_contains($rawTime, ' ')) {
                    $timePart = substr(explode(' ', $rawTime)[1], 0, 8);
                } elseif (strlen($rawTime) <= 8) {
                    $timePart = $rawTime;
                }
            }
            $mappedRow['created_at'] = $datePart . ' ' . $timePart;
        }

        if (isset($destCols['updated_at']) && !isset($mappedRow['updated_at'])) {
            $mappedRow['updated_at'] = now();
        }

        if ($cleanKey === 'hr_0026' && isset($destCols['TEE_Status']) && empty($mappedRow['TEE_Status'])) {
            $trainerType = strtoupper(trim($mappedRow['TrainerType'] ?? ''));
            $hasOjt = !empty($mappedRow['OJTNo']) && trim($mappedRow['OJTNo']) !== 'N/A';
            $isExternal = in_array($trainerType, ['EX', 'EXI', 'EXTERNAL']) && !$hasOjt;
            $mappedRow['TEE_Status'] = $isExternal ? 'Yes' : 'No';
        }

        if ($cleanKey === 'hr_0027' && isset($destCols['attended'])) {
            $stUpper = strtoupper(trim($mappedRow['Status'] ?? ''));
            $mappedRow['attended'] = in_array($stUpper, ['ATTENDED', 'VERIFIED']) ? 1 : 0;
        }

        return $mappedRow;
    }

    /**
     * Semak jika jadual tempatan kosong. Jika kosong, tarik data secara automatik daripada SQLSRV.
     */
    public static function ensureTableSynced(string $tableName, int $minCount = 1): bool
    {
        $manifest = static::getTableManifest();
        $key = strtolower(trim($tableName));
        $mysqlTable = $manifest[$key]['mysql'] ?? $tableName;

        try {
            $count = DB::connection('mysql')->table($mysqlTable)->count();
            if ($count >= $minCount) {
                return true; // Sudah berpenghuni, pemuatan pantas serta-merta!
            }
        } catch (\Exception $e) {}

        $res = static::syncSingleTable($tableName);
        return $res['success'] ?? false;
    }

    /**
     * Pulihkan kendiri (self-heal) beberapa jadual sekaligus jika kosong.
     */
    public static function ensureTablesSynced(array $tableNames): void
    {
        foreach ($tableNames as $t) {
            static::ensureTableSynced($t);
        }
    }

    /**
     * Selaraskan dan import rekod kuiz serta kursus dalam talian yang lengkap daripada AINEdu (ainedu.ainmedicare.com.my)
     * ke dalam lejar sejarah latihan induk (HR_0020).
     * Menggunakan pertanyaan tanda aras (watermark) tambahan ultra pantas secara lalai dengan pemasukan berkelompok.
     */
    public static function syncAinEduRecords(bool $forceFull = false): array
    {
        $startTime = microtime(true);
        $importedCount = 0;
        $totalPassingCompletions = 0;
        $localCount = 0;

        try {
            // Dapatkan jumlah semasa rekod AINEdu dalam HR_0020 tempatan
            try {
                $localCount = DB::connection('mysql')->table('HR_0020')
                    ->where('TopicNo', 'AINEDU')
                    ->orWhere('Venue', 'LIKE', '%AINEDU%')
                    ->orWhere('Trainer', 'LIKE', '%AINEDU%')
                    ->orWhere('SOPNo', 'AINEDU-LMS')
                    ->count();
            } catch (\Exception $exCount) {}

            $watermarkKey = "mirror_sync_watermark_ainedu_lms";
            $cachedWatermark = Cache::get($watermarkKey);
            $watermarkDate = null;

            if ($cachedWatermark && !$forceFull) {
                $watermarkDate = substr($cachedWatermark, 0, 10);
            } elseif (!$forceFull && $localCount > 0) {
                // Cari tarikh terkini daripada HR_0020
                $maxDate = null;
                try {
                    $maxDate = DB::connection('mysql')->table('HR_0020')
                        ->where(function($q) {
                            $q->where('TopicNo', 'AINEDU')
                              ->orWhere('Venue', 'LIKE', '%AINEDU%')
                              ->orWhere('Trainer', 'LIKE', '%AINEDU%')
                              ->orWhere('SOPNo', 'AINEDU-LMS');
                        })
                        ->max('created_at');
                    if (!$maxDate) {
                        $maxDate = DB::connection('mysql')->table('HR_0020')
                            ->where(function($q) {
                                $q->where('TopicNo', 'AINEDU')
                                  ->orWhere('Venue', 'LIKE', '%AINEDU%')
                                  ->orWhere('Trainer', 'LIKE', '%AINEDU%')
                                  ->orWhere('SOPNo', 'AINEDU-LMS');
                            })
                            ->max('TDate');
                    }
                } catch (\Exception $exM) {}

                if ($maxDate) {
                    $watermarkDate = substr((string)$maxDate, 0, 10);
                } else {
                    $watermarkDate = date('Y-m-d', strtotime('-7 days'));
                }
            }

            // 1. Bina Kueri pada MySQL AINEdu (kedua-dua kuiz lulus dan kursus yang selesai)
            $prefix = DB::connection('ainedu')->getTablePrefix();
            $qaAlias = !empty($prefix) ? $prefix . 'qa' : 'qa';

            $safeWatermark = null;
            if ($watermarkDate && !$forceFull) {
                $safeWatermark = date('Y-m-d 00:00:00', strtotime('-2 days', strtotime($watermarkDate)));
            }

            // Percubaan kuiz
            $quizQuery = DB::connection('ainedu')->table('tutor_quiz_attempts as qa')
                ->join('users as u', 'qa.user_id', '=', 'u.ID')
                ->join('posts as qp', 'qa.quiz_id', '=', 'qp.ID')
                ->where('qa.attempt_status', 'attempt_ended')
                ->whereRaw("{$qaAlias}.earned_marks >= ({$qaAlias}.total_marks * 0.5)");

            if ($safeWatermark) {
                $quizQuery->where('qa.attempt_ended_at', '>=', $safeWatermark);
            }

            $quizAttempts = $quizQuery->select(
                'qa.attempt_id',
                'u.user_login as emp_no',
                'qp.post_title as title',
                'qa.attempt_ended_at',
                'qa.earned_marks',
                'qa.total_marks'
            )->get();

            // Penyelesaian kursus (Komen penyelesaian kursus Tutor LMS)
            $courseQuery = DB::connection('ainedu')->table('comments as c')
                ->join('users as u', 'c.user_id', '=', 'u.ID')
                ->join('posts as cp', 'c.comment_post_ID', '=', 'cp.ID')
                ->where('c.comment_type', 'course_completed');

            if ($safeWatermark) {
                $courseQuery->where('c.comment_date', '>=', $safeWatermark);
            }

            $courseCompletions = $courseQuery->select(
                'c.comment_ID as attempt_id',
                'u.user_login as emp_no',
                'cp.post_title as title',
                'c.comment_date as attempt_ended_at',
                DB::raw('100 as earned_marks'),
                DB::raw('100 as total_marks')
            )->get();

            $attempts = $quizAttempts->concat($courseCompletions)->sortByDesc('attempt_ended_at');

            $totalPassingCompletions = $attempts->count();

            // Jika tiada percubaan baharu dalam tetingkap tanda aras, kembalikan serta-merta (Respons ultra pantas)
            if ($totalPassingCompletions === 0) {
                Cache::forever($watermarkKey, now()->toDateTimeString());
                $elapsedMs = round((microtime(true) - $startTime) * 1000, 2);
                return [
                    'success' => true,
                    'offline' => false,
                    'mode' => 'incremental',
                    'table' => 'ainedu_lms',
                    'mysql_table' => 'HR_0020 (Historical Ledger)',
                    'source' => 'https://ainedu.ainmedicare.com.my',
                    'records_count' => 0,
                    'total_verified' => $localCount,
                    'newly_imported' => 0,
                    'time_ms' => $elapsedMs,
                    'message' => "Up-to-date (0 new completions, {$localCount} cached verified)"
                ];
            }

            // 2. Dapatkan kunci sedia ada untuk EmpNo yang berkaitan sahaja dalam kelompok ini
            $targetEmpNos = array_values(array_unique(array_filter($attempts->pluck('emp_no')->toArray())));
            
            $existingKeys = [];
            if (!empty($targetEmpNos)) {
                $existingKeys = DB::connection('mysql')->table('HR_0020')
                    ->whereIn('EmpNo', $targetEmpNos)
                    ->where(function($q) {
                        $q->where('TopicNo', 'AINEDU')
                          ->orWhere('TopicNo', 'LIKE', 'TR%')
                          ->orWhere('Venue', 'LIKE', '%AINEDU%')
                          ->orWhere('Trainer', 'LIKE', '%AINEDU%')
                          ->orWhere('SOPNo', 'LIKE', '%AINEDU%');
                    })
                    ->select(DB::raw("CONCAT(TRIM(UPPER(EmpNo)), '|', TRIM(UPPER(Title))) as uniq_key"))
                    ->pluck('uniq_key')
                    ->flip()
                    ->toArray();
            }

            // Pemetaan resolusi topik untuk kursus & kuiz AINEdu yang diiktiraf
            $topicMap = [
                'PRODUK AIN MEDICARE'         => ['TopicNo' => 'TR0002', 'SOPNo' => 'YY-IAMP-009', 'Trainer' => '17015@MEGAT NADZMI AIZUDDIN BIN MEGAT KHAS'],
                'AIN MEDICARE PRODUCT'        => ['TopicNo' => 'TR0002', 'SOPNo' => 'YY-IAMP-009', 'Trainer' => '17015@MEGAT NADZMI AIZUDDIN BIN MEGAT KHAS'],
                'BASIC MICROBIOLOGY'          => ['TopicNo' => 'TR0020', 'SOPNo' => 'YY-BMCC-005', 'Trainer' => '11041@NURUL AZMIRA BINTI ABDUL RAHMAN'],
                'ASAS MIKROBIOLOGI'           => ['TopicNo' => 'TR0020', 'SOPNo' => 'YY-BMCC-005', 'Trainer' => '11041@NURUL AZMIRA BINTI ABDUL RAHMAN'],
                'PERANTI PERUBATAN'           => ['TopicNo' => 'TR0021', 'SOPNo' => 'YY-ISO13485-007', 'Trainer' => '18086@AMIRAH BINTI AZMI'],
                'ISO 13485'                   => ['TopicNo' => 'TR0021', 'SOPNo' => 'YY-ISO13485-007', 'Trainer' => '18086@AMIRAH BINTI AZMI'],
                'ALAM SEKITAR'                => ['TopicNo' => 'TR0059', 'SOPNo' => 'YY-EMS14001-006', 'Trainer' => '16107@HANIS ALYANI BINTI HISHAM'],
                'ISO 14001'                   => ['TopicNo' => 'TR0059', 'SOPNo' => 'YY-EMS14001-006', 'Trainer' => '16107@HANIS ALYANI BINTI HISHAM'],
                'AMALAN PENGILANGAN BAIK'     => ['TopicNo' => 'TR0205', 'SOPNo' => 'YY-KKGMP-004', 'Trainer' => '26002@AHMAD FAHMI BIN RUZAIDI'],
                'GOOD MANUFACTURING PRACTICE' => ['TopicNo' => 'TR0205', 'SOPNo' => 'YY-KKGMP-004', 'Trainer' => '26002@AHMAD FAHMI BIN RUZAIDI'],
                'CGMP'                        => ['TopicNo' => 'TR0205', 'SOPNo' => 'YY-KKGMP-004', 'Trainer' => '26002@AHMAD FAHMI BIN RUZAIDI'],
                'KESELAMATAN DAN KESIHATAN'   => ['TopicNo' => 'TR0213', 'SOPNo' => 'YY-KKP-008', 'Trainer' => '14036@ZULKIFLI BIN ISMAIL'],
                'OCCUPATIONAL SAFETY'         => ['TopicNo' => 'TR0213', 'SOPNo' => 'YY-KKP-008', 'Trainer' => '14036@ZULKIFLI BIN ISMAIL'],
                'PENGURUSAN HALAL'            => ['TopicNo' => 'TR0629', 'SOPNo' => 'YY-HALAL-010', 'Trainer' => '15010@NUR RAIHAN BINTI ROSLI'],
                'HALAL MANAGEMENT'            => ['TopicNo' => 'TR0629', 'SOPNo' => 'YY-HALAL-010', 'Trainer' => '15010@NUR RAIHAN BINTI ROSLI'],
                'ISO 9001'                    => ['TopicNo' => 'TR1288', 'SOPNo' => 'YY-ISO9001A-010', 'Trainer' => '05103@NOOR HASHAHIDA BINTI AWANG'],
                'DATA INTEGRITY'              => ['TopicNo' => 'TR3395', 'SOPNo' => 'YY-DATAINT-015', 'Trainer' => '17126@KHAIRUL HAZWAN BIN MAHARANI'],
                'BEHAVIOURAL GMP'             => ['TopicNo' => 'TR3395', 'SOPNo' => 'YY-DATAINT-015', 'Trainer' => '17126@KHAIRUL HAZWAN BIN MAHARANI'],
                'IT SERVICES'                 => ['TopicNo' => 'TR3396', 'SOPNo' => 'YY-ITSERV-017', 'Trainer' => 'AINEDU IT SUPPORT'],
                'INDUCTION'                   => ['TopicNo' => 'TR0070', 'SOPNo' => 'YY-INDTRN-003', 'Trainer' => '96148@ROHAIDAH KIMAT'],
                'INDUKSI'                     => ['TopicNo' => 'TR0070', 'SOPNo' => 'YY-INDTRN-003', 'Trainer' => '96148@ROHAIDAH KIMAT'],
                'PRODUCT COMPLAINT'           => ['TopicNo' => 'TR3394', 'SOPNo' => 'YY-PROKNOW-016', 'Trainer' => '17015@MEGAT NADZMI AIZUDDIN BIN MEGAT KHAS'],
                'ADUAN PRODUK'                => ['TopicNo' => 'TR3394', 'SOPNo' => 'YY-PROKNOW-016', 'Trainer' => '17015@MEGAT NADZMI AIZUDDIN BIN MEGAT KHAS'],
                'GANGGUAN SEKSUAL'            => ['TopicNo' => 'TR3457', 'SOPNo' => 'YY-KEGSEK-019', 'Trainer' => '25001@NORHAYATI BINTI NAWI'],
                'ANTI-BRIBERY'                => ['TopicNo' => 'TR3458', 'SOPNo' => 'YY-ABAC-018', 'Trainer' => '25001@NORHAYATI BINTI NAWI'],
                'ANTI CORRUPTION'             => ['TopicNo' => 'TR3458', 'SOPNo' => 'YY-ABAC-018', 'Trainer' => '25001@NORHAYATI BINTI NAWI'],
                'ABAC'                        => ['TopicNo' => 'TR3458', 'SOPNo' => 'YY-ABAC-018', 'Trainer' => '25001@NORHAYATI BINTI NAWI'],
                'STERILE MEDICAL PACKAGING'   => ['TopicNo' => 'AINEDU', 'SOPNo' => 'AINEDU-LMS', 'Trainer' => 'MR. THIERRY WAGNER'],
                'GOOD WEIGHING PRACTICE'      => ['TopicNo' => 'AINEDU', 'SOPNo' => 'AINEDU-LMS', 'Trainer' => 'MR. REUBEN (SARTORIUS)'],
                'BUSINESS ETIQUETTE'          => ['TopicNo' => 'AINEDU', 'SOPNo' => 'AINEDU-LMS', 'Trainer' => '24080@NUR AKMALINA BINTI ZULKAMERI'],
                'GOOD SUBMISSION PRACTICE'    => ['TopicNo' => 'AINEDU', 'SOPNo' => 'AINEDU-LMS', 'Trainer' => '19060@NORFADHILAH BINTI MOHAMAD ABDUL SARIF'],
                'PEMAKANAN SIHAT'             => ['TopicNo' => 'AINEDU', 'SOPNo' => 'AINEDU-LMS', 'Trainer' => 'ANIS NAJWA BINTI CHE SAMSUZUKI'],
            ];

            $newBatch = [];
            $seenInRun = [];

            foreach ($attempts as $att) {
                $empNo = trim($att->emp_no ?? '');
                $title = trim($att->title ?? '');
                if (empty($empNo) || empty($title)) continue;

                // Jangan masukkan kuiz ke dalam lejar sejarah latihan HR_0020 (kuiz adalah sub-set penilaian)
                $upperTitle = strtoupper($title);
                if (str_starts_with($upperTitle, 'KUIZ') || str_starts_with($upperTitle, 'QUIZ')) {
                    continue;
                }

                $compositeKey = strtoupper($empNo . '|' . $title);
                if (isset($existingKeys[$compositeKey]) || isset($seenInRun[$compositeKey])) {
                    continue;
                }
                $seenInRun[$compositeKey] = true;

                $tDate = !empty($att->attempt_ended_at) ? substr($att->attempt_ended_at, 0, 10) : date('Y-m-d');

                // Tentukan TopicNo, SOPNo, dan Jurulatih (Trainer) yang dipetakan
                $matchedTopicNo = 'AINEDU';
                $matchedSopNo = 'AINEDU-LMS';
                $matchedTrainer = 'AINEDU E-LEARNING';
                foreach ($topicMap as $keyword => $cfg) {
                    if (str_contains($upperTitle, $keyword)) {
                        $matchedTopicNo = $cfg['TopicNo'];
                        $matchedSopNo = $cfg['SOPNo'];
                        $matchedTrainer = $cfg['Trainer'] ?? 'AINEDU E-LEARNING';
                        break;
                    }
                }

                $newBatch[] = [
                    'EmpNo'      => $empNo,
                    'Title'      => $title,
                    'TDate'      => $tDate,
                    'TopicNo'    => $matchedTopicNo,
                    'Venue'      => 'AINEDU ONLINE PORTAL',
                    'Trainer'    => $matchedTrainer,
                    'Category'   => 'Online / E-Learning',
                    'Status'     => 'Competence',
                    'TEE_Status' => 'Completed',
                    'SOPNo'      => $matchedSopNo,
                    'created_at' => $att->attempt_ended_at ?? date('Y-m-d H:i:s'),
                ];
            }

            if (!empty($newBatch)) {
                // Masukkan ke dalam MySQL HR_0020 secara berkelompok (chunks)
                foreach (array_chunk($newBatch, 100) as $chunk) {
                    try {
                        DB::connection('mysql')->table('HR_0020')->insert($chunk);
                        $importedCount += count($chunk);
                    } catch (\Exception $exInsert) {
                        foreach ($chunk as $singleRow) {
                            try {
                                DB::connection('mysql')->table('HR_0020')->insert($singleRow);
                                $importedCount++;
                            } catch (\Exception $eS) {}
                        }
                    }
                }

                // Juga masukkan secara pukal ke dalam SQLSRV HR_0020 jika boleh dicapai
                if (static::isSqlsrvReachable()) {
                    $srvCols = Cache::remember('sqlsrv_hr0020_cols', 3600, function() {
                        return array_flip(\Illuminate\Support\Facades\Schema::connection('sqlsrv')->getColumnListing('HR_0020'));
                    });

                    $srvRows = array_map(function($row) use ($srvCols) {
                        return array_intersect_key($row, $srvCols);
                    }, $newBatch);

                    foreach (array_chunk($srvRows, 50) as $chunk) {
                        try {
                            DB::connection('sqlsrv')->table('HR_0020')->insert($chunk);
                        } catch (\Exception $exSrvChunk) {
                            foreach ($chunk as $srvRow) {
                                try {
                                    DB::connection('sqlsrv')->table('HR_0020')->insert($srvRow);
                                } catch (\Exception $exSrv) {}
                            }
                        }
                    }
                }
            }

            Cache::forever($watermarkKey, now()->toDateTimeString());
            $elapsedMs = round((microtime(true) - $startTime) * 1000, 2);

            return [
                'success' => true,
                'offline' => false,
                'mode' => 'incremental',
                'table' => 'ainedu_lms',
                'mysql_table' => 'HR_0020 (Historical Ledger)',
                'source' => 'https://ainedu.ainmedicare.com.my',
                'records_count' => $importedCount,
                'total_verified' => $localCount + $importedCount,
                'newly_imported' => $importedCount,
                'time_ms' => $elapsedMs,
                'message' => $importedCount > 0
                    ? "Verified {$totalPassingCompletions} recent AINEdu attempts. Synced {$importedCount} new training records into HR_0020."
                    : "Up-to-date (0 new records, {$localCount} cached verified)"
            ];
        } catch (\Exception $e) {
            $elapsedMs = round((microtime(true) - $startTime) * 1000, 2);
            return [
                'success' => true,
                'offline' => true,
                'table' => 'ainedu_lms',
                'mysql_table' => 'HR_0020',
                'records_count' => 0,
                'total_verified' => $localCount,
                'time_ms' => $elapsedMs,
                'message' => "AINEdu connection note: " . $e->getMessage() . ". Retained cached HR_0020 records."
            ];
        }
    }

    /**
     * Semak sama ada sambungan MySQL terus ke AINEdu (3306) boleh dicapai (had masa 1s).
     * Hasil di-cache 60s (positif) / 30s (negatif) supaya tidak probe setiap poll.
     */
    protected static function isAinEduDbReachable(): bool
    {
        $cached = Cache::get('ainedu_db_reachable');
        if ($cached !== null) {
            return (bool) $cached;
        }

        $host = config('database.connections.ainedu.host', '127.0.0.1');
        $port = (int) config('database.connections.ainedu.port', 3306);

        $reachable = false;
        try {
            $fp = @fsockopen($host, $port, $errno, $errstr, 1);
            if ($fp) {
                fclose($fp);
                $reachable = true;
            }
        } catch (\Throwable $e) {
            $reachable = false;
        }

        Cache::put('ainedu_db_reachable', $reachable, $reachable ? 60 : 30);
        return $reachable;
    }

    /**
     * Baca rekod kehadiran & kuiz untuk satu sesi (TRS) terus daripada pangkalan data WordPress AINEdu.
     * Ini adalah LALUAN UTAMA penyelarasan (route REST self-attendance/records tidak wujud pada plugin scwp).
     * Mengembalikan array ['checkins' => [...], 'quizzes' => [...]] atau null jika DB tidak dapat dibaca.
     */
    protected static function readAinEduSessionRecordsFromDb(string $trs): ?array
    {
        // Pra-semak TCP pantas (1s). Apabila MySQL 3306 AINEdu disekat oleh tembok api,
        // percubaan PDO boleh tergantung ~10s. Lewati terus ke sandaran REST jika port tidak terbuka.
        if (!self::isAinEduDbReachable()) {
            Log::info("readAinEduSessionRecordsFromDb skipped ({$trs}): AINEdu MySQL port unreachable, using REST.");
            return self::readAinEduSessionRecordsFromRest($trs);
        }

        try {
            $wp = DB::connection('ainedu');

            // Gunakan kueri mentah bagi mengelakkan awalan (prefix 'wp_') berganda pada nama jadual.
            $checkinRows = $wp->select(
                "SELECT id, trs, emp_no, emp_name, checkin_at, synced_to_aintims
                 FROM wp_aintims_attendance
                 WHERE TRIM(trs) = ?
                 ORDER BY id ASC",
                [$trs]
            );

            $quizRows = $wp->select(
                "SELECT id, trs, emp_no, emp_name, department, total_points, earned_points,
                        percentage, passed, completed_at, synced_to_aintims
                 FROM wp_aintims_quiz_attempts
                 WHERE TRIM(trs) = ?
                 ORDER BY id ASC",
                [$trs]
            );

            $checkins = array_map(function ($r) {
                return [
                    'id' => isset($r->id) ? (int) $r->id : null,
                    'trs' => $r->trs,
                    'emp_no' => $r->emp_no,
                    'emp_name' => $r->emp_name,
                    'checkin_at' => $r->checkin_at,
                    'synced_to_aintims' => isset($r->synced_to_aintims) ? (int) $r->synced_to_aintims : 0,
                ];
            }, $checkinRows);

            $quizzes = array_map(function ($r) {
                return [
                    'id' => isset($r->id) ? (int) $r->id : null,
                    'trs' => $r->trs,
                    'emp_no' => $r->emp_no,
                    'emp_name' => $r->emp_name,
                    'department' => $r->department,
                    'total_points' => is_numeric($r->total_points ?? null) ? (float) $r->total_points : 0,
                    'earned_points' => is_numeric($r->earned_points ?? null) ? (float) $r->earned_points : 0,
                    'percentage' => is_numeric($r->percentage ?? null) ? (float) $r->percentage : 0,
                    'passed' => (bool) ($r->passed ?? 0),
                    'completed_at' => $r->completed_at,
                    'synced_to_aintims' => isset($r->synced_to_aintims) ? (int) $r->synced_to_aintims : 0,
                ];
            }, $quizRows);

            return ['checkins' => $checkins, 'quizzes' => $quizzes];
        } catch (\Throwable $e) {
            Log::info("readAinEduSessionRecordsFromDb failed ({$trs}), trying REST fallback: " . $e->getMessage());
            return self::readAinEduSessionRecordsFromRest($trs);
        }
    }

    /**
     * Sandaran REST: baca rekod kehadiran & kuiz bagi satu sesi melalui HTTPS/443
     * (GET /wp-json/scwp/v1/self-attendance/records) apabila sambungan MySQL terus (3306) disekat.
     * Mengembalikan array ['checkins' => [...], 'quizzes' => [...]] atau null jika gagal.
     */
    protected static function readAinEduSessionRecordsFromRest(string $trs): ?array
    {
        try {
            $portalUrl = rtrim((string) config('services.ainedu.url', 'https://ainedu.ainmedicare.com.my'), '/');
            $resp = \Illuminate\Support\Facades\Http::withoutVerifying()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->acceptJson()
                ->get($portalUrl . '/wp-json/scwp/v1/self-attendance/records', ['trs' => trim($trs)]);

            if (!$resp->successful() || !($resp->json('success') ?? false)) {
                Log::info("readAinEduSessionRecordsFromRest non-OK ({$trs}): HTTP " . $resp->status() . ' ' . mb_substr((string) $resp->body(), 0, 200));
                return null;
            }

            $checkins = array_map(function ($r) {
                return [
                    'id' => isset($r['id']) ? (int) $r['id'] : null,
                    'trs' => $r['trs'] ?? '',
                    'emp_no' => $r['emp_no'] ?? '',
                    'emp_name' => $r['emp_name'] ?? '',
                    'checkin_at' => $r['checkin_at'] ?? null,
                    'synced_to_aintims' => isset($r['synced_to_aintims']) ? (int) $r['synced_to_aintims'] : 0,
                ];
            }, (array) ($resp->json('checkins') ?? []));

            $quizzes = array_map(function ($r) {
                return [
                    'id' => isset($r['id']) ? (int) $r['id'] : null,
                    'trs' => $r['trs'] ?? '',
                    'emp_no' => $r['emp_no'] ?? '',
                    'emp_name' => $r['emp_name'] ?? '',
                    'department' => $r['department'] ?? '',
                    'total_points' => is_numeric($r['total_points'] ?? null) ? (float) $r['total_points'] : 0,
                    'earned_points' => is_numeric($r['earned_points'] ?? null) ? (float) $r['earned_points'] : 0,
                    'percentage' => is_numeric($r['percentage'] ?? null) ? (float) $r['percentage'] : 0,
                    'passed' => (bool) ($r['passed'] ?? false),
                    'completed_at' => $r['completed_at'] ?? null,
                    'synced_to_aintims' => isset($r['synced_to_aintims']) ? (int) $r['synced_to_aintims'] : 0,
                ];
            }, (array) ($resp->json('quizzes') ?? []));

            return ['checkins' => $checkins, 'quizzes' => $quizzes];
        } catch (\Throwable $e) {
            Log::info("readAinEduSessionRecordsFromRest failed ({$trs}): " . $e->getMessage());
            return null;
        }
    }

    protected static function readAinEduClockEvents(string $trs): array
    {
        $token = (string) config('services.ainedu.clock_events_token');
        if ($token === '') {
            throw new \RuntimeException('AINEdu clock synchronization token is not configured.');
        }
        $url = rtrim((string) config('services.ainedu.url'), '/') . '/wp-json/scwp/v1/self-attendance/clock-events';
        $response = \Illuminate\Support\Facades\Http::timeout(15)
            ->acceptJson()->withHeaders(['X-API-Token' => $token])
            ->get($url, ['trs' => $trs]);
        if (!$response->successful() || $response->json('success') !== true || !is_array($response->json('events'))) {
            throw new \RuntimeException('AINEdu clock history could not be read (HTTP ' . $response->status() . ').');
        }
        return $response->json('events');
    }

    /**
     * Tandakan rekod kehadiran/kuiz sebagai telah diselaraskan (synced_to_aintims=1) terus dalam WP DB.
     */
    protected static function markAinEduRecordsSyncedInDb(array $checkinIds, array $quizIds): void
    {
        try {
            $wp = DB::connection('ainedu');
            $now = now()->format('Y-m-d H:i:s');

            if (!empty($checkinIds)) {
                $checkinIds = array_values(array_filter(array_map('intval', $checkinIds)));
                if (!empty($checkinIds)) {
                    $placeholders = implode(',', array_fill(0, count($checkinIds), '?'));
                    $wp->update(
                        "UPDATE wp_aintims_attendance SET synced_to_aintims = 1, synced_at = ?, updated_at = ?
                         WHERE id IN ({$placeholders})",
                        array_merge([$now, $now], $checkinIds)
                    );
                }
            }

            if (!empty($quizIds)) {
                $quizIds = array_values(array_filter(array_map('intval', $quizIds)));
                if (!empty($quizIds)) {
                    $placeholders = implode(',', array_fill(0, count($quizIds), '?'));
                    $wp->update(
                        "UPDATE wp_aintims_quiz_attempts SET synced_to_aintims = 1, synced_at = ?, updated_at = ?
                         WHERE id IN ({$placeholders})",
                        array_merge([$now, $now], $quizIds)
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::info("markAinEduRecordsSyncedInDb failed, trying REST fallback: " . $e->getMessage());
            self::markAinEduRecordsSyncedViaRest($checkinIds, $quizIds);
        }
    }

    /**
     * Sandaran REST: tandakan rekod sebagai diselaraskan melalui HTTPS/443
     * (POST /wp-json/scwp/v1/self-attendance/mark-synced).
     */
    protected static function markAinEduRecordsSyncedViaRest(array $checkinIds, array $quizIds): void
    {
        try {
            $checkinIds = array_values(array_filter(array_map('intval', $checkinIds)));
            $quizIds    = array_values(array_filter(array_map('intval', $quizIds)));
            if (empty($checkinIds) && empty($quizIds)) {
                return;
            }

            $portalUrl = rtrim((string) config('services.ainedu.url', 'https://ainedu.ainmedicare.com.my'), '/');
            $resp = \Illuminate\Support\Facades\Http::withoutVerifying()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->acceptJson()
                ->post($portalUrl . '/wp-json/scwp/v1/self-attendance/mark-synced', [
                    'checkin_ids' => $checkinIds,
                    'quiz_ids'    => $quizIds,
                ]);

            if (!$resp->successful() || !$resp->json('success')) {
                throw new \RuntimeException('AINEdu rejected the synchronization acknowledgement (HTTP ' . $resp->status() . ').');
            }
        } catch (\Throwable $e) {
            Log::error("markAinEduRecordsSyncedViaRest failed: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Tolak maklumat sesi latihan dan senarai peserta ke portal AINEdu.
     *
     * NOTA PENTING: Pendekatan utama kini ialah bacaan terus daripada pangkalan data AINEdu
     * (lihat syncAinEduSessionRecords). Tiada lagi penolakan sesi melalui REST kerana route
     * wp-json/scwp/v1/self-attendance/sync-session tidak wujud (404). Fungsi ini dikekalkan
     * sebagai no-op selamat untuk panggilan sedia ada dalam controller.
     */
    public static function pushSessionToAinEdu(string $trs): bool
    {
        return true;
    }

    /**
     * Selaraskan rekod kehadiran dan keputusan kuiz daripada portal awam AINEdu untuk sesi latihan tertentu (TRS).
     *
     * NOTA PENTING: Route REST WordPress (wp-json/scwp/v1/self-attendance/records, mark-synced, sync-session)
     * TIDAK wujud pada plugin scwp yang dipasang dan sentiasa memulangkan 404 (rest_no_route). Jangan tambah
     * semula panggilan HTTP ke route tersebut — penyelarasan berjalan terus melalui sambungan pangkalan data
     * 'ainedu' (jadual wp_aintims_attendance & wp_aintims_quiz_attempts). Sambungan MySQL luaran
     * (port 3306) disekat oleh tembok api cPanel AINEdu, jadi jangan gantikan bacaan DB dengan REST.
     */
    public static function syncAinEduSessionRecords(string $trs): array
    {
        $cleanTrs = trim($trs);
        if (empty($cleanTrs)) {
            return ['success' => false, 'message' => 'TRS is required for AINEdu session sync.'];
        }

        $syncedAttendance = 0;
        $syncedQuizzes = 0;
        $actualCount = 0;
        $attendanceFailures = 0;
        $clockFailures = 0;

        try {
            $checkins = collect();
            $portalAttempts = collect();
            $checkinIdsToMark = [];
            $quizIdsToMark = [];

            // 1. Baca rekod kehadiran & kuiz terus daripada pangkalan data WordPress AINEdu.
            $dbRecords = self::readAinEduSessionRecordsFromDb($cleanTrs);
            if ($dbRecords === null) {
                return ['success' => false, 'message' => "Unable to read attendance records from AINEdu for {$cleanTrs}."];
            }
            $checkins = collect($dbRecords['checkins'])->map(fn($item) => (object)$item);
            $portalAttempts = collect($dbRecords['quizzes'])->map(fn($item) => (object)$item);
            $recordPortalClocks = AttendanceClockService::portalImportReady();

            // 2. Proses rekod kehadiran (checkins)
            foreach ($checkins as $chk) {
                try {
                    $empNo = trim((string)$chk->emp_no);
                    if ($empNo === '' || empty($chk->checkin_at) || strtotime($chk->checkin_at) === false) {
                        throw new \RuntimeException("Invalid AINEdu attendance record for {$cleanTrs}.");
                    }
                    if ($recordPortalClocks && (empty($chk->id) || !is_numeric($chk->id) || (int) $chk->id < 1)) {
                        throw new \RuntimeException('AINEdu attendance record has no valid identifier.');
                    }

                    $checkinDate = date('Y-m-d', strtotime($chk->checkin_at));
                    $checkinTime = date('H:i:s', strtotime($chk->checkin_at));

                    $preservedStatuses = ['VERIFIED', 'C', 'R'];
                    $needsUpdate = DB::transaction(function () use ($preservedStatuses, $cleanTrs, $empNo, $checkinDate, $checkinTime, $recordPortalClocks, $chk) {
                        if ($recordPortalClocks) {
                            $training = DB::table('HR_0026')->whereRaw('TRIM(TRS) = ?', [$cleanTrs])->lockForUpdate()->first();
                            if (!$training) {
                                throw new \RuntimeException("Local training session not found for {$cleanTrs}.");
                            }
                        }
                        $localRecord = DB::table('HR_0027')
                            ->whereRaw('TRIM(TRS) = ?', [$cleanTrs])
                            ->whereRaw('TRIM(EmpNo) = ?', [$empNo])
                            ->lockForUpdate()->first();
                        $localStatus = strtoupper(trim((string) ($localRecord->Status ?? '')));
                        $needsUpdate = !$localRecord || (int) ($localRecord->attended ?? 0) !== 1
                            || !in_array($localStatus, array_merge(['ATTENDED'], $preservedStatuses), true);

                        if ($needsUpdate) {
                            if (!$localRecord) {
                                DB::table('HR_0027')->insert([
                                    'TRS' => $cleanTrs,
                                    'EmpNo' => $empNo,
                                    'Status' => in_array($localStatus, $preservedStatuses, true) ? $localRecord->Status : 'ATTENDED',
                                    'attended' => 1,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            } else {
                                DB::table('HR_0027')
                                    ->where(function($q) use ($cleanTrs) {
                                        $q->where(DB::raw('TRIM(TRS)'), $cleanTrs)->orWhere('TRS', $cleanTrs);
                                    })
                                    ->where(function($q) use ($empNo) {
                                        $q->where(DB::raw('TRIM(EmpNo)'), $empNo)->orWhere('EmpNo', $empNo);
                                    })
                                    ->update([
                                        'attended' => 1,
                                        'Status' => in_array($localStatus, $preservedStatuses, true) ? $localRecord->Status : 'ATTENDED',
                                        'updated_at' => now(),
                                    ]);
                            }
                        }

                        $legacyParticipant = DB::connection('sqlsrv')->table('HR_0027')
                            ->where('TRS', $cleanTrs)
                            ->where('EmpNo', $empNo);
                        $legacyRecord = (clone $legacyParticipant)->first(['Status']);
                        if (!$legacyRecord) {
                            throw new \RuntimeException("Legacy participant not found for {$cleanTrs} / {$empNo}.");
                        }
                        $legacyParticipant->update([
                            'Status' => in_array(strtoupper(trim((string) $legacyRecord->Status)), $preservedStatuses, true) ? $legacyRecord->Status : 'ATTENDED',
                            'EditUser' => 'AINEDU_QR',
                            'EditDate' => $checkinDate,
                            'EditTime' => $checkinTime,
                        ]);

                        if ($recordPortalClocks) {
                            $existingClock = DB::table('training_attendance_clock_events')
                                ->where('portal_checkin_id', (int) $chk->id)->first();
                            if ($existingClock && ($existingClock->trs !== $cleanTrs || $existingClock->emp_no !== $empNo)) {
                                throw new \RuntimeException('AINEdu attendance identifier conflicts with an existing clock event.');
                            }
                            if (!$existingClock) {
                                DB::table('training_attendance_clock_events')->insert([
                                    'trs' => $cleanTrs,
                                    'participant_trs' => $cleanTrs,
                                    'emp_no' => $empNo,
                                    'direction' => 'IN',
                                    'scanned_at' => $checkinDate . ' ' . $checkinTime,
                                    'request_id' => (string) Str::uuid(),
                                    'legacy_sync_pending' => false,
                                    'portal_checkin_id' => (int) $chk->id,
                                ]);
                            }
                        }
                        return $needsUpdate;
                    });

                    if ($needsUpdate) {
                        // Maklumkan penyelia secara automatik untuk OJT Observation (7 hari bekerja) atau TEE 6 bulan
                        try {
                            \App\Services\AttendanceAssessmentNotificationService::notifySupervisorOnAttendance($cleanTrs, $empNo);
                        } catch (\Exception $exNotif) {
                            Log::warning("Attendance notification failed for {$cleanTrs} / {$empNo}: " . $exNotif->getMessage());
                        }

                        $syncedAttendance++;
                    }

                    if (!empty($chk->id) && empty($chk->synced_to_aintims)) {
                        $checkinIdsToMark[] = $chk->id;
                    }
                } catch (\Throwable $e) {
                    $attendanceFailures++;
                    Log::error('AINEdu attendance record could not be synchronized.', [
                        'trs' => $cleanTrs,
                        'portal_record_id' => $chk->id ?? null,
                        'exception' => $e,
                    ]);
                }
            }

            if (config('services.ainedu.clock_events_enabled')) {
                $events = [];
                try {
                    if (!$recordPortalClocks) {
                        throw new \RuntimeException('Attendance clock migrations have not been applied.');
                    }
                    $events = self::readAinEduClockEvents($cleanTrs);
                } catch (\Throwable $e) {
                    $clockFailures++;
                    Log::error('AINEdu clock history synchronization failed.', ['trs' => $cleanTrs, 'exception' => $e]);
                }
                $clock = app(AttendanceClockService::class);
                foreach ($events as $event) {
                    try {
                        if (!is_array($event)) {
                            throw new \RuntimeException('Invalid AINEdu clock event.');
                        }
                        $clock->importPortalEvent($cleanTrs, $event);
                    } catch (\Throwable $e) {
                        $clockFailures++;
                        Log::error('AINEdu clock event synchronization failed.', ['trs' => $cleanTrs, 'exception' => $e]);
                    }
                }
            }

            // 3. Proses keputusan kuiz (portalAttempts)
            foreach ($portalAttempts as $pAtt) {
                $empNo = trim((string)$pAtt->emp_no);
                if ($empNo === '' || empty($pAtt->completed_at) || strtotime($pAtt->completed_at) === false) {
                    throw new \RuntimeException("Invalid AINEdu quiz record for {$cleanTrs}.");
                }

                $isPassed = (bool)$pAtt->passed;
                $scoreVal = (float)$pAtt->percentage;
                $remarks = ($isPassed ? 'PASSED' : 'NOT PASSED') . " ({$scoreVal}%) — {$pAtt->earned_points}/{$pAtt->total_points} Pts";

                $localParticipant = DB::table('HR_0027')
                    ->where(function($q) use ($cleanTrs) {
                        $q->where(DB::raw('TRIM(TRS)'), $cleanTrs)->orWhere('TRS', $cleanTrs);
                    })
                    ->where(function($q) use ($empNo) {
                        $q->where(DB::raw('TRIM(EmpNo)'), $empNo)->orWhere('EmpNo', $empNo);
                    });
                if (!(clone $localParticipant)->exists()) {
                    throw new \RuntimeException("Local participant not found for {$cleanTrs} / {$empNo}.");
                }
                $localParticipant->update([
                        'quiz_score' => $scoreVal,
                        'quiz_remarks' => $remarks,
                        'updated_at' => now(),
                    ]);

                // Sync to SQLSRV Notes if column exists
                $legacyParticipant = DB::connection('sqlsrv')->table('HR_0027')
                    ->where('TRS', $cleanTrs)
                    ->where('EmpNo', $empNo);
                if (!(clone $legacyParticipant)->exists()) {
                    throw new \RuntimeException("Legacy participant not found for {$cleanTrs} / {$empNo}.");
                }
                $legacyParticipant->update([
                            'Notes' => substr($remarks, 0, 50),
                            'EditUser' => 'AINEDU_QUIZ',
                            'EditDate' => date('Y-m-d', strtotime($pAtt->completed_at)),
                            'EditTime' => date('H:i:s', strtotime($pAtt->completed_at)),
                        ]);

                $syncedQuizzes++;
                if (!empty($pAtt->id) && empty($pAtt->synced_to_aintims)) {
                    $quizIdsToMark[] = $pAtt->id;
                }
            }

            // Kemas kini bilangan kehadiran sebenar dalam HR_0026 tempatan & SQLSRV.
            $actualCount = DB::table('HR_0027')
                ->where(function($q) use ($cleanTrs) {
                    $q->where(DB::raw('TRIM(TRS)'), $cleanTrs)->orWhere('TRS', $cleanTrs);
                })
                ->where(function($q) {
                    $q->where('attended', 1)
                      ->orWhere('Status', 'Attended')
                      ->orWhere('Status', 'Verified');
                })
                ->count();

            $localSession = DB::table('HR_0026')
                ->where(function($q) use ($cleanTrs) {
                    $q->where(DB::raw('TRIM(TRS)'), $cleanTrs)->orWhere('TRS', $cleanTrs);
                });
            if (!(clone $localSession)->exists()) {
                throw new \RuntimeException("Local training session not found for {$cleanTrs}.");
            }
            $localSession->update(['Actual' => $actualCount]);

            $legacySession = DB::connection('sqlsrv')->table('HR_0026')->where('TRS', $cleanTrs);
            if (!(clone $legacySession)->exists()) {
                throw new \RuntimeException("Legacy training session not found for {$cleanTrs}.");
            }
            $legacySession->update(['Actual' => $actualCount]);

            if (!empty($checkinIdsToMark) || !empty($quizIdsToMark)) {
                self::markAinEduRecordsSyncedInDb($checkinIdsToMark, $quizIdsToMark);
            }

            return [
                'success' => $attendanceFailures === 0 && $clockFailures === 0,
                'synced_attendance' => $syncedAttendance,
                'synced_quizzes' => $syncedQuizzes,
                'actual_count' => $actualCount,
                'message' => $attendanceFailures || $clockFailures
                    ? "AINEdu synchronization failed for {$attendanceFailures} attendance record(s) and {$clockFailures} clock history request(s) in {$cleanTrs}; see the application log."
                    : "AINEdu synchronization complete for {$cleanTrs}: {$actualCount} participants present."
            ];
        } catch (\Exception $e) {
            Log::error("AINEdu Session Sync Error ({$cleanTrs}): " . $e->getMessage());
            return [
                'success' => false,
                'actual_count' => $actualCount,
                'message' => 'AINEdu session sync error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Tolak maklumat sesi & senarai peserta terkini ke AINEdu portal (wp_aintims_sessions).
     *
     * LALUAN UTAMA: REST POST /wp-json/scwp/v1/self-attendance/sync-session (HTTPS/443).
     * Ini mengisi participants_json supaya semakan pendaftaran dalam /quiz/verify &
     * /self-attendance/verify berjaya (mengelakkan "You Are Not Registered For This Training").
     * Sambungan MySQL terus (3306) disekat tembok api cPanel, jadi REST digunakan.
     */
    public static function pushSessionRosterToAinEdu(string $trs): bool
    {
        $cleanTrs = trim($trs);
        if (empty($cleanTrs)) {
            return false;
        }

        try {
            // Baca peserta daripada HR_0027 (jadual pendaftaran/kehadiran peserta).
            $employeeNumbers = DB::table('HR_0027')
                ->whereRaw('TRIM(TRS) = ?', [$cleanTrs])
                ->pluck('EmpNo')
                ->map(fn ($number) => trim((string) $number))
                ->filter(fn ($number) => $number !== '')->unique()->values()->all();

            $profiles = self::portalEmployeeProfiles($employeeNumbers, ['name', 'department', 'supervisor_no']);
            $supervisorNumbers = array_values(array_unique(array_filter(array_column($profiles, 'supervisor_no'))));
            $supervisors = self::portalEmployeeProfiles($supervisorNumbers, ['name']);
            $participants = [];
            foreach ($employeeNumbers as $empNo) {
                $profile = $profiles[strtoupper($empNo)] ?? [];
                $supervisor = $supervisors[strtoupper($profile['supervisor_no'] ?? '')] ?? [];
                $participants[] = [
                    'emp_no'     => $empNo,
                    'emp_name'   => $profile['name'] ?? '',
                    'department' => $profile['department'] ?? '',
                    'supervisor' => $supervisor['name'] ?? '',
                ];
            }

            // Metadata sesi (tajuk, venue, jurulatih, tarikh) daripada HR_0026 jika ada.
            $session = null;
            try {
                $session = DB::table('HR_0026')->whereRaw('TRIM(TRS) = ?', [$cleanTrs])->first();
            } catch (\Throwable $eMeta) {}

            $payload = [
                'trs'          => $cleanTrs,
                'title'        => $session->TName ?? ($session->TTitle ?? ''),
                'venue'        => $session->Venue ?? '',
                'trainer'      => $session->Trainer ?? '',
                'date_from'    => !empty($session->TSDate) ? substr((string) $session->TSDate, 0, 10) : null,
                'date_to'      => !empty($session->TEDate) ? substr((string) $session->TEDate, 0, 10) : null,
                'participants' => $participants,
            ];

            $portalUrl = rtrim((string) config('services.ainedu.url', 'https://ainedu.ainmedicare.com.my'), '/');

            $resp = \Illuminate\Support\Facades\Http::withoutVerifying()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(20)
                ->acceptJson()
                ->post($portalUrl . '/wp-json/scwp/v1/self-attendance/sync-session', $payload);

            if ($resp->successful() && ($resp->json('success') ?? false)) {
                Log::info("pushSessionRosterToAinEdu OK ({$cleanTrs}): " . count($participants) . ' participants, mode=' . $resp->json('mode'));
                return true;
            }

            Log::warning("pushSessionRosterToAinEdu non-OK ({$cleanTrs}): HTTP " . $resp->status() . ' ' . mb_substr((string) $resp->body(), 0, 300));
            return false;
        } catch (\Throwable $e) {
            Log::warning("pushSessionRosterToAinEdu exception ({$cleanTrs}): " . $e->getMessage());
            return false;
        }
    }

    private static function portalEmployeeProfiles(array $employeeNumbers, array $requiredFields): array
    {
        $profiles = [];
        foreach (array_unique([DB::getDefaultConnection(), 'sqlsrv']) as $connection) {
            foreach (array_chunk($employeeNumbers, 500) as $numbers) {
                try {
                    $rows = DB::connection($connection)->table('SY_0100')->whereIn('EmpNo', $numbers)->get();
                } catch (\Throwable $exception) {
                    Log::warning("Portal roster staff lookup failed on {$connection}: " . $exception->getMessage());
                    continue;
                }

                foreach ($rows as $row) {
                    $row = array_change_key_case((array) $row, CASE_LOWER);
                    $number = strtoupper(trim((string) ($row['empno'] ?? '')));
                    $fields = [
                        'name' => trim((string) ($row['empname'] ?? '')),
                        'department' => trim((string) ($row['dept'] ?? '')) ?: trim((string) ($row['deptcode'] ?? '')),
                        'supervisor_no' => trim((string) ($row['supercode'] ?? '')) ?: trim((string) ($row['supervisorno'] ?? '')),
                    ];
                    $profiles[$number] = ($profiles[$number] ?? []) + array_filter($fields, fn ($value) => $value !== '' && $value !== '-');
                }
            }

            $employeeNumbers = array_filter($employeeNumbers, function ($number) use ($profiles, $requiredFields) {
                $profile = $profiles[strtoupper($number)] ?? [];
                return array_diff($requiredFields, array_keys($profile)) !== [];
            });
            if ($employeeNumbers === []) {
                break;
            }
        }

        return $profiles;
    }
}

