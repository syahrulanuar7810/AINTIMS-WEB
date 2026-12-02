<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Models\LocalEmployee;
use App\Models\Employee;
use App\Models\SystemCode;
use App\Models\AuditTrail;

class EmployeeMasterController extends Controller
{
    /**
     * Paparkan senarai induk pekerja dan borang penyelenggaraan.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Penguatkuasaan akses baca ALevel (01, 02, 03, 04, 05).
        $level = $user->getNumericALevel('AD01');
        if ($level === 0 || $level > 5) {
            abort(403, 'Unauthorized legacy program access level for AD01.');
        }

        // Dapatkan bahagian, jabatan, seksyen, sub-seksyen, dan unit untuk menu pilihan
        $divisions = SystemCode::where('CATEGORY', 'DIVISION')->orderBy('CODE')->get();
        $departments = SystemCode::where('CATEGORY', 'DEPARTMENT')->orderBy('CODE')->get();
        $sections = SystemCode::where('CATEGORY', 'SECTION')->orderBy('CODE')->get();
        $subsections = SystemCode::where('CATEGORY', 'SUB-SECTION')->orderBy('CODE')->get();
        $units = SystemCode::where('CATEGORY', 'UNIT')->orderBy('CODE')->get();

        // Dapatkan senarai pembaca kad dari IN_0130 legasi
        $readers = [];
        try {
            $readers = DB::connection('sqlsrv')->table('IN_0130')->where('Status', 'Active')->orderBy('DoorName')->get();
        } catch (\Exception $e) {
            \Log::warning("Could not load readers from legacy DB: " . $e->getMessage());
        }

        // Dapatkan senarai calon penyelia (semua pekerja aktif)
        $supervisors = LocalEmployee::whereNull('deleted_at')
            ->where(function($q) {
                $q->whereNull('ResignStatus')->orWhere('ResignStatus', '!=', 'YES');
            })
            ->orderBy('EmpName')
            ->get(['EmpNo', 'EmpName']);

        // Semak sama ada permintaan ajax untuk jadual data
        if ($request->ajax()) {
            $query = LocalEmployee::query();

            // Penapis carian
            if ($request->has('search_val') && !empty($request->search_val)) {
                $search = trim($request->search_val);
                $query->where(function($q) use ($search) {
                    $q->where('EmpNo', 'like', "%{$search}%")
                      ->orWhere('EmpName', 'like', "%{$search}%")
                      ->orWhere('icnew', 'like', "%{$search}%");
                });
            }

            if ($request->has('dept_filter') && !empty($request->dept_filter)) {
                $query->where('Post', trim($request->dept_filter)); // poskod atau Dept
            }

            if ($request->has('status_filter') && !empty($request->status_filter)) {
                $status = trim($request->status_filter);
                if ($status === 'Active') {
                    $query->whereNull('deleted_at')->where(function($q) {
                        $q->whereNull('ResignStatus')->orWhere('ResignStatus', '!=', 'YES');
                    });
                } elseif ($status === 'Resigned') {
                    $query->where('ResignStatus', 'YES');
                }
            }

            $employees = $query->orderBy('EmpNo', 'ASC')->get();
            return response()->json(['data' => $employees]);
        }

        return view('hr.employees.index', compact(
            'divisions', 'departments', 'sections', 'subsections', 'units', 
            'readers', 'supervisors', 'level'
        ));
    }

    /**
     * Simpan rekod pekerja yang baru dicipta ke dalam pangkalan data.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $level = $user->getNumericALevel('AD01');
        
        // Akses tulis diperlukan (02, 03, 04)
        if (!in_array($level, [2, 3, 4])) {
            return response()->json(['error' => 'You do not have write permissions (AD01).'], 403);
        }

        $validator = Validator::make($request->all(), [
            'EmpNo' => 'required|string|max:30|unique:mysql.sy_0100,EmpNo',
            'EmpName' => 'required|string|max:100',
            'prefername' => 'required|string|max:50',
            'Email' => 'nullable|email|max:100',
            'gender' => 'required|string|in:MALE,FEMALE',
            'JoinDate' => 'required|date',
            'icnew' => 'required|string|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->except(['_token', 'esign_purpose']);
        $esignPurpose = $request->input('esign_purpose', 'Create Employee Profile');

        // Bersihkan & seragamkan medan (Paksa huruf besar kecuali e-mel)
        foreach ($data as $key => $val) {
            if (is_string($val)) {
                if (stripos($key, 'email') !== false) {
                    $data[$key] = strtolower(trim($val));
                } else {
                    $data[$key] = strtoupper(trim($val));
                }
            }
        }

        // Tambah metadata log pengguna
        $data['AddUser'] = strtoupper(trim($user->EmpName));
        $data['AddDate'] = now()->format('Y-m-d');
        $data['AddTime'] = now()->format('H:i:s');

        DB::beginTransaction();
        try {
            // 1. Tulis ke cermin MySQL tempatan sy_0100
            LocalEmployee::create($data);

            // 2. Tulis ke jadual employees MySQL tempatan
            Employee::updateOrCreate(
                ['emp_no' => $data['EmpNo']],
                [
                    'name' => $data['EmpName'],
                    'division_code' => $data['DivCode'] ?? null,
                    'department_code' => $data['Post'] ?? null, // post = DeptCode
                    'section_code' => $data['seccode'] ?? null,
                    'subsection_code' => $data['subseccode'] ?? null,
                    'unit_code' => $data['UnitCode'] ?? null,
                    'supervisor_no' => $data['supercode'] ?? null,
                    'email' => $data['Email'] ?? null,
                    'is_active' => ($data['ResignStatus'] ?? 'NO') === 'YES' ? 0 : 1,
                ]
            );

            // 3. Tulis ke SQL Server Legasi SY_0100
            $sqlsrvData = $this->mapToLegacySchema($data);
            DB::connection('sqlsrv')->table('SY_0100')->insert($sqlsrvData);

            // 4. Rakam Jejak Audit yang mematuhi GAMP 5
            $this->logAudit('CREATE', "Created employee {$data['EmpNo']} - {$data['EmpName']}", null, $data, $esignPurpose);

            DB::commit();
            return response()->json(['success' => 'Employee record created successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Failed to store employee: " . $e->getMessage());
            return response()->json(['error' => 'Failed to save record: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Paparkan butiran pekerja tertentu.
     */
    public function show($empNo)
    {
        $employee = LocalEmployee::where('EmpNo', $empNo)->first();
        if (!$employee) {
            return response()->json(['error' => 'Employee not found.'], 404);
        }
        return response()->json($employee);
    }

    /**
     * Kemas kini rekod pekerja.
     */
    public function update(Request $request, $empNo)
    {
        $user = Auth::user();
        $level = $user->getNumericALevel('AD01');
        
        // Akses kemas kini diperlukan (03, 04)
        if (!in_array($level, [3, 4])) {
            return response()->json(['error' => 'You do not have edit permissions (AD01).'], 403);
        }

        $employee = LocalEmployee::where('EmpNo', $empNo)->first();
        if (!$employee) {
            return response()->json(['error' => 'Employee record not found.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'EmpName' => 'required|string|max:100',
            'prefername' => 'required|string|max:50',
            'Email' => 'nullable|email|max:100',
            'gender' => 'required|string|in:MALE,FEMALE',
            'JoinDate' => 'required|date',
            'icnew' => 'required|string|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->except(['_token', '_method', 'esign_purpose']);
        $esignPurpose = $request->input('esign_purpose', 'Update Employee Profile');
        $oldValues = $employee->toArray();

        // Seragamkan medan input
        foreach ($data as $key => $val) {
            if (is_string($val)) {
                if (stripos($key, 'email') !== false) {
                    $data[$key] = strtolower(trim($val));
                } else {
                    $data[$key] = strtoupper(trim($val));
                }
            }
        }

        // Tambah metadata kemas kini
        $data['EditUser'] = strtoupper(trim($user->EmpName));
        $data['EditDate'] = now()->format('Y-m-d');
        $data['EditTime'] = now()->format('H:i:s');

        DB::beginTransaction();
        try {
            // 1. Kemas kini cermin MySQL tempatan sy_0100
            $employee->update($data);

            // 2. Kemas kini jadual employees MySQL tempatan
            Employee::updateOrCreate(
                ['emp_no' => $empNo],
                [
                    'name' => $data['EmpName'],
                    'division_code' => $data['DivCode'] ?? null,
                    'department_code' => $data['Post'] ?? null,
                    'section_code' => $data['seccode'] ?? null,
                    'subsection_code' => $data['subseccode'] ?? null,
                    'unit_code' => $data['UnitCode'] ?? null,
                    'supervisor_no' => $data['supercode'] ?? null,
                    'email' => $data['Email'] ?? null,
                    'is_active' => ($data['ResignStatus'] ?? 'NO') === 'YES' ? 0 : 1,
                ]
            );

            // 3. Kemas kini SQL Server Legasi SY_0100
            $sqlsrvData = $this->mapToLegacySchema($data);
            DB::connection('sqlsrv')->table('SY_0100')
                ->where('empno', $empNo)
                ->update($sqlsrvData);

            // 4. Rakam Jejak Audit yang mematuhi GAMP 5
            $this->logAudit('UPDATE', "Updated employee record for {$empNo}", $oldValues, $data, $esignPurpose);

            DB::commit();
            return response()->json(['success' => 'Employee record updated successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Failed to update employee {$empNo}: " . $e->getMessage());
            return response()->json(['error' => 'Failed to update record: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Padam pekerja yang dinyatakan daripada sistem aktif.
     */
    public function destroy(Request $request, $empNo)
    {
        $user = Auth::user();
        $level = $user->getNumericALevel('AD01');
        
        // Hanya Penyelaras (04) boleh memadam rekod
        if ($level !== 4) {
            return response()->json(['error' => 'Only Coordinators (Access Level 04) can delete employee records.'], 403);
        }

        $employee = LocalEmployee::where('EmpNo', $empNo)->first();
        if (!$employee) {
            return response()->json(['error' => 'Employee record not found.'], 404);
        }

        $esignPurpose = $request->input('esign_purpose', 'Delete Employee Profile');
        $oldValues = $employee->toArray();

        DB::beginTransaction();
        try {
            // 1. Padam secara lembut (soft delete) cermin MySQL tempatan sy_0100
            $employee->delete();

            // 2. Padam secara lembut (soft delete) jadual employees MySQL tempatan
            Employee::where('emp_no', $empNo)->delete();

            // 3. Kemas kini status SQL Server Legasi kepada 'Resigned' / 'YES' (mewakili keadaan dipadam secara lembut)
            DB::connection('sqlsrv')->table('SY_0100')
                ->where('empno', $empNo)
                ->update([
                    'status' => 'Resigned',
                    'ResignStatus' => 'YES',
                    'Resign' => now()->format('Y-m-d'),
                    'reason' => 'DELETED FROM LARAVEL MASTER MAINTENANCE',
                    'EditUser' => strtoupper(trim($user->EmpName)),
                    'EditDate' => now()->format('Y-m-d'),
                    'EditTime' => now()->format('H:i:s')
                ]);

            // 4. Catat dalam Jejak Audit
            $this->logAudit('DELETE', "Soft deleted employee {$empNo}", $oldValues, ['deleted_at' => now()->toDateTimeString()], $esignPurpose);

            DB::commit();
            return response()->json(['success' => 'Employee record soft-deleted successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Failed to delete employee {$empNo}: " . $e->getMessage());
            return response()->json(['error' => 'Failed to delete record: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Petakan medan agar sepadan dengan saiz huruf dan format legasi MS SQL.
     */
    private function mapToLegacySchema(array $data)
    {
        $mapped = [];
        $mappings = [
            'EmpNo' => 'empno',
            'EmpName' => 'empname',
            'badgeno' => 'badgeno',
            'badgeno1' => 'badgeno1',
            'clocking' => 'clocking',
            'titlecode' => 'titlecode',
            'prefername' => 'prefername',
            'homeadd' => 'homeadd',
            'homecode' => 'homecode',
            'Post' => 'postcode', // postcode = jawatan
            'seccode' => 'seccode',
            'subseccode' => 'subseccode',
            'grpcode' => 'grpcode',
            'gradecode' => 'gradecode',
            'status' => 'status',
            'housephone' => 'housephone',
            'handphone' => 'handphone',
            'Email' => 'email',
            'JoinDate' => 'JoinDate',
            'ethniccode' => 'ethniccode',
            'gender' => 'gender',
            'misccode1' => 'misccode1',
            'marital' => 'marital',
            'nationcode' => 'nationcode',
            'acadcode' => 'acadcode',
            'birthdate' => 'birthdate',
            'icnew' => 'icnew',
            'icold' => 'icold',
            'epfno' => 'epfno',
            'socsono' => 'socsono',
            'passport' => 'passport',
            'passdate' => 'passdate',
            'wpermit' => 'wpermit',
            'permitdate' => 'permitdate',
            'probation' => 'probation',
            'ConfirmStatus' => 'ConfirmStatus',
            'ConfirmDate' => 'ConfirmDate',
            'reason' => 'reason',
            'Resign' => 'Resign',
            'retire' => 'retire',
            'retiredate' => 'retiredate',
            'retireage' => 'retireage',
            'branchcode' => 'branchcode',
            'contname' => 'contname',
            'contrelate' => 'contrelate',
            'conthouse' => 'conthouse',
            'contoffice' => 'contoffice',
            'conthphone' => 'conthphone',
            'AReader' => 'AReader',
            'AReader2' => 'AReader2',
            'AReader3' => 'AReader3',
            'Grade' => 'Grade',
            'Parade' => 'Parade',
            'ParadeEffectiveDt' => 'ParadeEffectiveDt',
            'ResignStatus' => 'ResignStatus',
            'MedicalCheckUp' => 'MedicalCheckUp',
            'MedicalDate' => 'MedicalDate',
            'supercode' => 'supercode',
            'AddUser' => 'AddUser',
            'AddDate' => 'AddDate',
            'AddTime' => 'AddTime',
            'EditUser' => 'EditUser',
            'EditDate' => 'EditDate',
            'EditTime' => 'EditTime',
        ];

        // Tambahkan juga pemetaan kod jabatan terus kerana Dept = Post dalam sesetengah laluan legasi
        if (isset($data['Post'])) {
            $mapped['deptcode'] = $data['Post'];
        }
        if (isset($data['DivCode'])) {
            $mapped['DivCode'] = $data['DivCode'];
        }
        if (isset($data['UnitCode'])) {
            $mapped['UnitCode'] = $data['UnitCode'];
        }

        foreach ($mappings as $localKey => $legacyKey) {
            if (array_key_exists($localKey, $data)) {
                $mapped[$legacyKey] = $data[$localKey];
            }
        }

        return $mapped;
    }

    /**
     * Cipta entri log audit.
     */
    private function logAudit($action, $description, $old = null, $new = null, $esignPurpose = null)
    {
        try {
            AuditTrail::create([
                'USER_ID' => auth()->user()->EmpNo,
                'USER_NAME' => auth()->user()->EmpName,
                'ACTION_TYPE' => $action,
                'PAGE_NAME' => 'AD01 - Staff Master Maintenance',
                'DESCRIPTION' => $description,
                'OLD_VALUES' => $old,
                'NEW_VALUES' => $new,
                'SIGNATURE_PURPOSE' => $esignPurpose,
                'ESIGN_DATE' => $esignPurpose ? now() : null,
                'IP_ADDRESS' => request()->ip(),
                'ADDDATE' => now()->format('Y-m-d'),
                'ADDTIME' => now()->format('H:i:s'),
            ]);
        } catch (\Exception $e) {
            \Log::error("Failed to write audit trail: " . $e->getMessage());
        }
    }
}
