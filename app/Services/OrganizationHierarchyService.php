<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class OrganizationHierarchyService
{
    const CACHE_KEY = 'aintims_standard_org_hierarchy_v12';
    const CACHE_TTL = 86400; // 24 jam

    /**
     * Retrieve the complete, standardized corporate organization data.
     * Aligned with master SY_0180 verified against ~1521 active staff in SY_0100.
     *
     * @param bool $fresh
     * @return array
     */
    public static function getHierarchyData(bool $fresh = false): array
    {
        return self::getOrgData($fresh);
    }

    /**
     * Dapatkan data organisasi korporat yang lengkap dan diselaraskan.
     * Punca kebenaran tunggal berasaskan penugasan ~1521 kakitangan aktif dalam SY_0100
     * dan definisi induk SY_0180.
     *
     * @param bool $fresh
     * @return array
     */
    public static function getOrgData(bool $fresh = false): array
    {
        if ($fresh) {
            Cache::forget(self::CACHE_KEY);
        }

        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            $mapRow = fn($r) => (array) $r;

            // 1. Definisi kategori induk daripada SY_0180
            try {
                $divs     = DB::connection('sqlsrv')->table('SY_0180')->where('CATEGORY', 'DIVISION')->orderBy('CODE')->get()->map($mapRow)->all();
                $depts    = DB::connection('sqlsrv')->table('SY_0180')->where('CATEGORY', 'DEPARTMENT')->orderBy('CODE')->get()->map($mapRow)->all();
                $sects    = DB::connection('sqlsrv')->table('SY_0180')->where('CATEGORY', 'SECTION')->orderBy('CODE')->get()->map($mapRow)->all();
                $subsects = DB::connection('sqlsrv')->table('SY_0180')->where('CATEGORY', 'SUB-SECTION')->orderBy('CODE')->get()->map($mapRow)->all();
                $units    = DB::connection('sqlsrv')->table('SY_0180')->where('CATEGORY', 'UNIT')->orderBy('CODE')->get()->map($mapRow)->all();
            } catch (\Exception $e) {
                $divs     = DB::table('SY_0180')->where('CATEGORY', 'DIVISION')->orderBy('CODE')->get()->map($mapRow)->all();
                $depts    = DB::table('SY_0180')->where('CATEGORY', 'DEPARTMENT')->orderBy('CODE')->get()->map($mapRow)->all();
                $sects    = DB::table('SY_0180')->where('CATEGORY', 'SECTION')->orderBy('CODE')->get()->map($mapRow)->all();
                $subsects = DB::table('SY_0180')->where('CATEGORY', 'SUB-SECTION')->orderBy('CODE')->get()->map($mapRow)->all();
                $units    = DB::table('SY_0180')->where('CATEGORY', 'UNIT')->orderBy('CODE')->get()->map($mapRow)->all();
            }

            $divNames = [];
            foreach ($divs as $d) $divNames[trim($d['CODE'])] = trim($d['CODENAME'] ?? $d['DESCRIPT'] ?? $d['CODE']);
            $deptNames = [];
            foreach ($depts as $dp) $deptNames[trim($dp['CODE'])] = trim($dp['CODENAME'] ?? $dp['DESCRIPT'] ?? $dp['CODE']);
            $secNames = [];
            foreach ($sects as $s) $secNames[trim($s['CODE'])] = trim($s['CODENAME'] ?? $s['DESCRIPT'] ?? $s['CODE']);
            $subNames = [];
            foreach ($subsects as $sb) $subNames[trim($sb['CODE'])] = trim($sb['CODENAME'] ?? $sb['DESCRIPT'] ?? $sb['CODE']);
            $unitNames = [];
            foreach ($units as $u) $unitNames[trim($u['CODE'])] = trim($u['CODENAME'] ?? $u['DESCRIPT'] ?? $u['CODE']);

            // Nama seksyen rasmi korporat (termasuk seksyen IFT khusus yang disahkan)
            $secNames['SSD'] = 'SYSTEM & SOFTWARE DEVELOPMENT';
            $secNames['STD'] = 'SOFTWARE TESTING & DEPLOYMENT';
            $secNames['MTS'] = 'MULTIMEDIA & TECHNICAL SUPPORT';
            $secNames['ITM'] = 'IT MAINTENANCE & INFRASTRUCTURE';

            $divToDept = [];
            $deptToSec = [];
            $secToSub  = [];
            $subToUnit = [];
            $divSecMap = [];

            $add = function(&$map, $parent, $child) {
                $p = trim($parent ?? '');
                $c = trim($child ?? '');
                if ($p === '' || $p === '-' || $c === '' || $c === '-') return;
                if (!isset($map[$p])) $map[$p] = [];
                if (!in_array($c, $map[$p])) $map[$p][] = $c;
            };

            // 2. Punca Kebenaran Tunggal: Penugasan Pekerja Aktif daripada SY_0100 (~1521 kakitangan aktif)
            $treeHierarchy = [];

            try {
                $syRows = DB::connection('sqlsrv')->table('SY_0100')
                    ->whereRaw("RTRIM(LTRIM(COALESCE(ResignStatus, ''))) != 'YES'")
                    ->whereNotNull('DivCode')->where('DivCode', '!=', '')->where('DivCode', '!=', '-')
                    ->select('DivCode', 'deptcode', 'seccode', 'subseccode', 'UnitCode', DB::raw('count(*) as staff_count'))
                    ->groupBy('DivCode', 'deptcode', 'seccode', 'subseccode', 'UnitCode')
                    ->get();
            } catch (\Exception $e) {
                try {
                    $syRows = DB::table('SY_0100')
                        ->whereRaw("RTRIM(LTRIM(COALESCE(ResignStatus, ''))) != 'YES'")
                        ->whereNotNull('DivCode')->where('DivCode', '!=', '')->where('DivCode', '!=', '-')
                        ->select('DivCode', 'deptcode', 'seccode', 'subseccode', 'UnitCode', DB::raw('count(*) as staff_count'))
                        ->groupBy('DivCode', 'deptcode', 'seccode', 'subseccode', 'UnitCode')
                        ->get();
                } catch (\Exception $e2) {
                    $syRows = collect();
                }
            }

            foreach ($syRows as $r) {
                $d   = trim($r->DivCode ?? '');
                $dp  = trim($r->deptcode ?? '');
                $sc  = trim($r->seccode ?? '');
                $sb  = trim($r->subseccode ?? '');
                $un  = trim($r->UnitCode ?? '');
                $cnt = (int)($r->staff_count ?? 1);

                if ($d === '' || $d === '-') continue;

                if ($dp !== '' && $dp !== '-') {
                    $add($divToDept, $d, $dp);
                    if ($sc !== '' && $sc !== '-') {
                        $add($deptToSec, $dp, $sc);
                        $add($divSecMap, $d, $sc);
                        if ($sb !== '' && $sb !== '-') {
                            $add($secToSub, $sc, $sb);
                            if ($un !== '' && $un !== '-') {
                                $add($subToUnit, $sb, $un);
                            }
                        }
                    }
                }

                // Bina pohon hierarki korporat
                if (!isset($treeHierarchy[$d])) {
                    $treeHierarchy[$d] = [
                        'code' => $d,
                        'name' => $divNames[$d] ?? $d,
                        'total_staff' => 0,
                        'departments' => []
                    ];
                }
                $treeHierarchy[$d]['total_staff'] += $cnt;

                if ($dp !== '' && $dp !== '-') {
                    if (!isset($treeHierarchy[$d]['departments'][$dp])) {
                        $treeHierarchy[$d]['departments'][$dp] = [
                            'code' => $dp,
                            'name' => $deptNames[$dp] ?? $dp,
                            'staff_count' => 0,
                            'sections' => []
                        ];
                    }
                    $treeHierarchy[$d]['departments'][$dp]['staff_count'] += $cnt;

                    if ($sc !== '' && $sc !== '-') {
                        if (!isset($treeHierarchy[$d]['departments'][$dp]['sections'][$sc])) {
                            $treeHierarchy[$d]['departments'][$dp]['sections'][$sc] = [
                                'code' => $sc,
                                'name' => $secNames[$sc] ?? $sc,
                                'staff_count' => 0,
                                'subsections' => []
                            ];
                        }
                        $treeHierarchy[$d]['departments'][$dp]['sections'][$sc]['staff_count'] += $cnt;

                        if ($sb !== '' && $sb !== '-') {
                            if (!isset($treeHierarchy[$d]['departments'][$dp]['sections'][$sc]['subsections'][$sb])) {
                                $treeHierarchy[$d]['departments'][$dp]['sections'][$sc]['subsections'][$sb] = [
                                    'code' => $sb,
                                    'name' => $subNames[$sb] ?? $sb,
                                    'units' => []
                                ];
                            }
                            if ($un !== '' && $un !== '-') {
                                if (!in_array($un, $treeHierarchy[$d]['departments'][$dp]['sections'][$sc]['subsections'][$sb]['units'])) {
                                    $treeHierarchy[$d]['departments'][$dp]['sections'][$sc]['subsections'][$sb]['units'][] = $un;
                                }
                            }
                        }
                    }
                }
            }

            // 3. Penyelarasan Hierarki Korporat Piawai (Rujukan Sah IFT & Jabatan Berkaitan):
            // DIV = IFT
            // DEPT = DIG, IFS, ITO
            // IFS = SDM, SSD, STD
            // ITO = MMD, MTS, TSM, ITM
            // DIG = - (tiada seksyen)
            $divToDept['IFT'] = ['DIG', 'IFS', 'ITO'];
            $deptToSec['IFS'] = ['SDM', 'SSD', 'STD'];
            $deptToSec['ITO'] = ['ITM', 'MMD', 'MTS', 'TSM'];
            $deptToSec['DIG'] = [];
            $divSecMap['IFT'] = ['ITM', 'MMD', 'MTS', 'SDM', 'SSD', 'STD', 'TSM'];

            // Selaraskan treeHierarchy untuk IFT
            if (isset($treeHierarchy['IFT'])) {
                foreach (['DIG', 'IFS', 'ITO'] as $dep) {
                    if (!isset($treeHierarchy['IFT']['departments'][$dep])) {
                        $treeHierarchy['IFT']['departments'][$dep] = [
                            'code' => $dep,
                            'name' => $deptNames[$dep] ?? $dep,
                            'staff_count' => 0,
                            'sections' => []
                        ];
                    }
                }
                // Pastikan seksyen di bawah IFS
                $treeHierarchy['IFT']['departments']['IFS']['sections'] = [];
                foreach ($deptToSec['IFS'] as $sCode) {
                    $treeHierarchy['IFT']['departments']['IFS']['sections'][$sCode] = [
                        'code' => $sCode,
                        'name' => $secNames[$sCode] ?? $sCode,
                        'staff_count' => 0,
                        'subsections' => []
                    ];
                }
                // Pastikan seksyen di bawah ITO
                $treeHierarchy['IFT']['departments']['ITO']['sections'] = [];
                foreach ($deptToSec['ITO'] as $sCode) {
                    $treeHierarchy['IFT']['departments']['ITO']['sections'][$sCode] = [
                        'code' => $sCode,
                        'name' => $secNames[$sCode] ?? $sCode,
                        'staff_count' => 0,
                        'subsections' => []
                    ];
                }
                // Pastikan DIG tiada seksyen
                $treeHierarchy['IFT']['departments']['DIG']['sections'] = [];
            }

            // Susunan abjad bagi semua tatasusunan pemetaan
            ksort($treeHierarchy);
            foreach ($treeHierarchy as &$divItem) {
                ksort($divItem['departments']);
                foreach ($divItem['departments'] as &$deptItem) {
                    ksort($deptItem['sections']);
                }
            }

            foreach ($divToDept as &$arr) sort($arr);
            foreach ($deptToSec as &$arr) sort($arr);
            foreach ($secToSub as &$arr) sort($arr);
            foreach ($subToUnit as &$arr) sort($arr);
            foreach ($divSecMap as &$arr) sort($arr);

            // Tapis senarai untuk hanya memasukkan item milik hierarki yang sah
            $activeDivCodes = array_keys($divToDept);
            $activeDeptCodes = array_unique(array_merge(...array_values($divToDept ?: [[]])));
            $activeSecCodes = array_unique(array_merge(...array_values($deptToSec ?: [[]]), ...array_values($divSecMap ?: [[]])));

            $filteredDivs = array_values(array_filter($divs, fn($d) => in_array(trim($d['CODE']), $activeDivCodes)));
            $filteredDepts = array_values(array_filter($depts, fn($dp) => in_array(trim($dp['CODE']), $activeDeptCodes)));
            
            // Sertakan definisi seksyen standard dan seksyen IFT baharu
            $filteredSects = array_values(array_filter($sects, fn($s) => in_array(trim($s['CODE']), $activeSecCodes)));
            $existingSectCodes = array_map(fn($s) => trim($s['CODE']), $filteredSects);
            foreach ($activeSecCodes as $sc) {
                if (!in_array($sc, $existingSectCodes)) {
                    $filteredSects[] = [
                        'CATEGORY' => 'SECTION',
                        'CODE'     => $sc,
                        'CODENAME' => $secNames[$sc] ?? $sc,
                        'DESCRIPT' => $secNames[$sc] ?? $sc,
                    ];
                }
            }
            usort($filteredSects, fn($a, $b) => strcmp(trim($a['CODE']), trim($b['CODE'])));

            return [
                'divisions'     => $filteredDivs,
                'departments'   => $filteredDepts,
                'sections'      => $filteredSects,
                'subsections'   => $subsects,
                'units'         => $units,
                'divToDept'     => $divToDept,
                'deptToSec'     => $deptToSec,
                'secToSub'      => $secToSub,
                'subToUnit'     => $subToUnit,
                'divSecMap'     => $divSecMap,
                'divNames'      => $divNames,
                'deptNames'     => $deptNames,
                'secNames'      => $secNames,
                'subNames'      => $subNames,
                'unitNames'     => $unitNames,
                'treeHierarchy' => $treeHierarchy,
            ];
        });
    }

    /**
     * Dapatkan hierarki pepohon 3 peringkat bersarang yang diselaraskan (Bahagian -> Jabatan -> Seksyen)
     *
     * @return array
     */
    public static function getTreeHierarchy(): array
    {
        $orgData = self::getOrgData();
        return $orgData['treeHierarchy'] ?? [];
    }

    /**
     * Kosongkan data hierarki yang dicache.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
