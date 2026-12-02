<?php

namespace App\Services\Training;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\LegacyEmployee;
use Carbon\Carbon;

class EmployeeLookupService
{
    private const ACTIVE_EMPLOYEE = "UPPER(RTRIM(LTRIM(COALESCE(ResignStatus, '')))) NOT IN ('YES', 'Y')";

    public function getActiveDirectory()
    {
        $directory = Cache::get('training_active_staff_directory');
        if ($directory !== null) {
            return response()->json($directory);
        }

        $directory = $this->readEmployeeRows(fn ($query) => $query
            ->whereRaw(self::ACTIVE_EMPLOYEE)
            ->orderBy('EmpNo')
            ->get());

        if ($directory === null) {
            return response()->json(['message' => 'The staff directory is unavailable.'], 503);
        }

        Cache::put('training_active_staff_directory', $directory, 1800);

        return response()->json($directory);
    }

    public function searchEmployee(Request $request)
    {
        $term = $request->query('term') ?? $request->query('q') ?? $request->query('search') ?? $request->query('empno') ?? '';
        if (!is_string($term) || ($term = trim($term)) === '') {
            return response()->json([]);
        }

        $includeResigned = $request->boolean('include_resigned');
        $exact = $request->boolean('exact');
        $results = $this->readEmployeeRows(function ($query) use ($term, $includeResigned, $exact) {
            if (!$includeResigned) {
                $query->whereRaw(self::ACTIVE_EMPLOYEE);
            }

            if ($exact) {
                return $query->whereIn('EmpNo', array_unique([$term, strtoupper($term), strtolower($term)]))
                    ->orderByRaw('CASE WHEN EmpNo = ? THEN 0 ELSE 1 END', [$term])
                    ->limit(1)
                    ->get();
            }

            return $query->where(function ($query) use ($term) {
                $query->where('EmpNo', 'LIKE', "%{$term}%")
                    ->orWhere('EmpName', 'LIKE', "%{$term}%");
            })
                ->orderByRaw('CASE WHEN EmpNo = ? THEN 1 WHEN EmpNo LIKE ? THEN 2 ELSE 3 END', [$term, "{$term}%"])
                ->orderBy('EmpNo')
                ->limit(25)
                ->get();
        });

        return $results === null
            ? response()->json(['message' => 'Staff search is unavailable.'], 503)
            : response()->json($results);
    }

    private function readEmployeeRows(callable $read): ?array
    {
        $results = null;
        foreach ([DB::getDefaultConnection(), 'sqlsrv'] as $connection) {
            try {
                $results = $read(DB::connection($connection)->table('SY_0100'))
                    ->map(fn ($employee) => $this->formatEmployee($employee))
                    ->filter(fn ($employee) => $employee['empno'] !== '')
                    ->values()->all();

                if ($results !== []) {
                    break;
                }
            } catch (\Exception $e) {
                Log::warning("Staff lookup failed on {$connection}: " . $e->getMessage());
            }
        }

        return $results;
    }

    private function formatEmployee(object $employee): array
    {
        $row = array_change_key_case((array) $employee, CASE_LOWER);
        $no = trim((string) ($row['empno'] ?? ''));
        $name = $this->employeeField($row, 'empname', 'fullname') ?: $no;
        $dept = $this->employeeField($row, 'dept', 'deptcode');
        $post = $this->employeeField($row, 'post', 'postcode', 'titlecode');
        $grade = $this->employeeField($row, 'grade', 'gradecode');
        $div = $this->employeeField($row, 'div', 'divcode');
        $sect = $this->employeeField($row, 'seccode', 'sectcode', 'sec', 'section');
        $sub = $this->employeeField($row, 'subseccode', 'subsec') ?: '-';

        return [
            'empno' => $no,
            'empname' => $name,
            'EmpNo' => $no,
            'EmpName' => $name,
            'dept' => $dept,
            'Dept' => $dept,
            'position' => $post,
            'Post' => $post,
            'grade' => $grade,
            'Grade' => $grade,
            'div' => $div,
            'Div' => $div,
            'sect' => $sect,
            'seccode' => $sect,
            'sub' => $sub,
            'subseccode' => $sub,
        ];
    }

    private function employeeField(array $row, string ...$keys): string
    {
        foreach ($keys as $key) {
            $value = trim((string) ($row[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * Dapatkan profil terperinci bagi pekerja tertentu mengikut EmpNo.
     */
    public function getEmployeeDetails(string $empno)
    {
        $empno = trim($empno);
        
        // Cuba jadual cermin tempatan terlebih dahulu
        $local = DB::table('SY_0100')->where('EmpNo', $empno)->orWhere('empno', $empno)->first();
        if (!$local) {
            try {
                $local = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $empno)->orWhere('empno', $empno)->first();
            } catch (\Exception $ex) {}
        }
        
        if ($local) {
            $supervisor = 'N/A';
            $supervisor_email = '';
            $supercode = trim($local->supercode ?? '');
            if (!empty($supercode)) {
                $sup = DB::table('SY_0100')->where('EmpNo', $supercode)->orWhere('empno', $supercode)->first();
                if (!$sup) {
                    try {
                        $sup = DB::connection('sqlsrv')->table('SY_0100')->where('EmpNo', $supercode)->first();
                    } catch (\Exception $ex) {}
                }
                $supervisor = $sup ? trim($sup->EmpName ?? $sup->empname ?? '') : $supercode;
                $supervisor_email = $sup ? mb_strtolower(trim($sup->Email ?? $sup->email ?? '')) : '';
            }

            $empName = mb_strtoupper(trim($local->EmpName ?? $local->empname ?? ''));
            $deptCode = mb_strtoupper(trim($local->Dept ?? $local->deptcode ?? 'N/A'));
            $postCode = mb_strtoupper(trim($local->Post ?? $local->postcode ?? 'N/A'));
            $secCode = mb_strtoupper(trim($local->seccode ?? $local->Sec ?? $local->sec ?? 'N/A'));
            $gradeCode = mb_strtoupper(trim($local->Grade ?? $local->gradecode ?? $local->grade ?? 'N/A'));
            $divCode = mb_strtoupper(trim($local->Div ?? $local->divcode ?? $local->division ?? 'N/A'));
            $subCode = mb_strtoupper(trim($local->subseccode ?? $local->SubSecCode ?? $local->subsec ?? '-'));

            return response()->json([
                'empno' => trim($local->EmpNo ?? $local->empno),
                'name' => $empName,
                'empname' => $empName,
                'department' => $deptCode,
                'deptcode' => $deptCode,
                'department_name' => $deptCode,
                'position' => $postCode,
                'post' => $postCode,
                'grade' => $gradeCode,
                'div' => $divCode,
                'division' => $divCode,
                'division_name' => $divCode,
                'section' => $secCode,
                'section_name' => $secCode,
                'seccode' => $secCode,
                'sec_code' => $secCode,
                'sect' => $secCode,
                'subsec' => $subCode,
                'subseccode' => $subCode,
                'sub' => $subCode,
                'supercode' => $supercode,
                'supervisor_no' => $supercode,
                'supervisor' => mb_strtoupper($supervisor),
                'supervisor_name' => mb_strtoupper($supervisor),
                'supervisor_email' => mb_strtolower($supervisor_email),
                'evaluator_name' => mb_strtoupper($supervisor),
                'evaluator_email' => mb_strtolower($supervisor_email),
                'datejoin' => $local->JoinDate ? Carbon::parse($local->JoinDate)->format('d/m/Y') : 'N/A',
            ]);
        }

        // Sandaran ke Legasi (sqlsrv)
        try {
            $employee = LegacyEmployee::with('supervisor')->where('empno', $empno)->first();
            if ($employee) {
                $empName = mb_strtoupper(trim($employee->empname ?? ''));
                $deptCode = mb_strtoupper(trim($employee->deptcode ?? 'N/A'));
                $secCode = mb_strtoupper(trim($employee->seccode ?? 'N/A'));
                $postCode = mb_strtoupper(trim($employee->postcode ?? $employee->position ?? 'N/A'));
                $gradeCode = mb_strtoupper(trim($employee->gradecode ?? $employee->grade ?? 'N/A'));
                $divCode = mb_strtoupper(trim($employee->divcode ?? 'N/A'));
                $subCode = mb_strtoupper(trim($employee->subseccode ?? '-'));
                $superNo = trim($employee->supercode ?? '');
                $supName = $employee->supervisor ? trim($employee->supervisor->empname) : ($superNo ?: 'N/A');
                $supEmail = $employee->supervisor ? trim($employee->supervisor->email) : '';

                return response()->json([
                    'empno' => trim($employee->empno),
                    'name' => $empName,
                    'empname' => $empName,
                    'deptcode' => $deptCode,
                    'department' => $deptCode,
                    'department_name' => $deptCode,
                    'dept' => $deptCode,
                    'position' => $postCode,
                    'post' => $postCode,
                    'grade' => $gradeCode,
                    'div' => $divCode,
                    'division' => $divCode,
                    'division_name' => $divCode,
                    'section' => $secCode,
                    'section_name' => $secCode,
                    'seccode' => $secCode,
                    'sec_code' => $secCode,
                    'sect' => $secCode,
                    'subsec' => $subCode,
                    'subseccode' => $subCode,
                    'sub' => $subCode,
                    'unit' => '',
                    'supercode' => $superNo,
                    'supervisor_no' => $superNo,
                    'supervisor' => mb_strtoupper($supName),
                    'supervisor_name' => mb_strtoupper($supName),
                    'supervisor_email' => mb_strtolower($supEmail),
                    'evaluator_name' => mb_strtoupper($supName),
                    'evaluator_email' => mb_strtolower($supEmail),
                ]);
            }
        } catch (\Exception $e) {
            Log::warning("Details fallback to SQLSRV failed: " . $e->getMessage());
        }

        return response()->json(['error' => 'Employee not found'], 404);
    }
}
