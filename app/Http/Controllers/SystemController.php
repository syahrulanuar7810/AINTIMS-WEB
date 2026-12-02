<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SystemSetting;
use App\Models\AuditTrail;
use App\Models\Permission;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class SystemController extends Controller
{
    public function index(Request $request)
    {
        $settings = SystemSetting::all()->pluck('value', 'key');
        $permissions = Permission::all()->groupBy('role');
        
        $search = $request->query('search');
        $query = \App\Models\Employee::orderBy('created_at', 'desc');

        if ($search) {
            $query->where('emp_no', 'LIKE', "%{$search}%")
                  ->orWhere('name', 'LIKE', "%{$search}%");
        }

        $employees = $query->take(500)->get();
        
        // Tentukan modul yang tersedia
        $modules = [
            'dashboard', 
            'evaluation_list', 
            'evaluation_create', 
            'evaluation_edit',
            'evaluation_delete',
            'evaluation_request',
            'evaluation_print',
            'training_management', 
            'attendance_entry',
            'tnd_final_verification',
            'kiv_dev_form',
            'audit_trail', 
            'system_settings'
        ];
        
        // Tentukan Tahap Akses numerik (01-05)
        $allLevels = ['01', '02', '03', '04', '05'];
        
        return view('admin.settings', compact('settings', 'permissions', 'modules', 'allLevels', 'employees', 'search'));
    }

    public function updatePermission(Request $request)
    {
        $request->validate([
            'level' => 'required|string', // Dahulunya 'role'
            'module' => 'required|string',
            'is_allowed' => 'required|boolean'
        ]);

        Permission::updateOrCreate(
            ['role' => $request->level, 'module' => $request->module],
            ['is_allowed' => $request->is_allowed]
        );

        $status = $request->is_allowed ? 'ALLOWED' : 'DENIED';
        $this->logAudit('UPDATE', 'System Settings', "Updated permission for Level {$request->level} on module {$request->module} to {$status}");

        return response()->json(['success' => true]);
    }

    public function updateAccessLevel(Request $request)
    {
        // Ini terutamanya untuk mendaftarkan rekod pekerja tempatan jika diperlukan, 
        // kerana tahap sebenar diambil daripada jadual warisan SY_0055N.
        $request->validate([
            'emp_no' => 'required|string',
            'name' => 'required|string',
            'email' => 'required|email',
        ]);

        \App\Models\Employee::updateOrCreate(
            ['emp_no' => $request->emp_no],
            [
                'name' => $request->name,
                'email' => $request->email,
                'is_active' => true,
                'division_code' => 'LOCAL',
                'department_code' => 'LOCAL',
            ]
        );

        $this->logAudit('UPDATE', 'System Settings', "Registered local employee record for {$request->emp_no}");

        return redirect()->back()->with('success', "Employee record updated locally.");
    }

    public function updateSetting(Request $request)
    {
        if ($request->has('bulk_update')) {
            $data = $request->except(['_token', 'bulk_update']);
            foreach ($data as $key => $value) {
                SystemSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }
            $this->logAudit('UPDATE', 'System Settings', 'User performed bulk update of system settings');
            return redirect()->back()->with('success', 'System settings updated successfully.');
        }

        $request->validate([
            'key' => 'required|string',
            'value' => 'nullable'
        ]);

        SystemSetting::updateOrCreate(
            ['key' => $request->key],
            ['value' => $request->value]
        );

        $this->logAudit('UPDATE', 'System Settings', "Updated setting: {$request->key} to {$request->value}");

        return redirect()->back()->with('success', 'Setting updated successfully.');
    }

    private function logAudit($action, $page, $description)
    {
        $user = Auth::user();
        AuditTrail::create([
            'USER_ID' => $user->EmpNo,
            'USER_NAME' => $user->EmpName,
            'ACTION_TYPE' => $action,
            'PAGE_NAME' => $page,
            'DESCRIPTION' => $description,
            'IP_ADDRESS' => request()->ip(),
            'ADDDATE' => Carbon::now()->format('Y-m-d'),
            'ADDTIME' => Carbon::now()->format('H:i:s'),
        ]);
    }
}
