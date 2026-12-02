<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Employee;
use App\Models\AuditTrail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class UserManagementController extends Controller
{
    /**
     * Paparkan borang pendaftaran
     */
    public function create()
    {
        return view('admin.user_register');
    }

    /**
     * Carian pengguna daripada SY_0100 (Dicerminkan dalam MySQL Tempatan)
     */
    public function lookup($empno)
    {
        try {
            // Keutamaan 1: MSSQL DevDB Langsung (sambungan sqlsrv)
            $legacyUser = DB::connection('sqlsrv')
                ->table('SY_0100')
                ->where('EmpNo', $empno)
                ->first();

            // Keutamaan 2: Sandaran kepada cermin tempatan jika perlu
            if (!$legacyUser) {
                $legacyUser = DB::table('sy_0100')
                    ->where('EmpNo', $empno)
                    ->first();
            }

            if (!$legacyUser) {
                return response()->json(['error' => 'Employee not found in legacy system.'], 404);
            }

            return response()->json([
                'empno' => trim($legacyUser->EmpNo ?? $legacyUser->empno ?? ''),
                'name' => trim($legacyUser->EmpName ?? $legacyUser->empname ?? $legacyUser->fullname ?? ''),
                'dept' => trim($legacyUser->Dept ?? $legacyUser->dept ?? ''),
                'div' => trim($legacyUser->Div ?? $legacyUser->div ?? ''),
                'position' => trim($legacyUser->Post ?? $legacyUser->post ?? ''),
                'email' => trim($legacyUser->Email ?? $legacyUser->email ?? ''),
            ]);
        } catch (\Exception $e) {
            \Log::error("Legacy lookup failed: " . $e->getMessage());
            return response()->json(['error' => 'Legacy database connection failed.'], 500);
        }
    }

    /**
     * Simpan ke jadual tempatan
     */
    public function store(Request $request)
    {
        $request->validate([
            'emp_no' => 'required|string',
            'name' => 'required|string',
            'email' => 'required|email',
        ]);

        try {
            // 1. Cipta/Kemas Kini Rekod Pekerja Tempatan
            Employee::updateOrCreate(
                ['emp_no' => $request->emp_no],
                [
                    'name' => $request->name,
                    'email' => $request->email,
                    'division_code' => $request->div ?? 'LOCAL',
                    'department_code' => $request->dept ?? 'LOCAL',
                    'is_active' => true
                ]
            );

            // 2. Cipta/Kemas Kini Peranan Pengguna Tempatan (Cermin)
            if ($request->role) {
                \App\Models\UserRole::updateOrCreate(
                    ['emp_no' => $request->emp_no],
                    ['role' => $request->role]
                );
            }

            $this->logAudit('CREATE', 'Local Employee Sync', "Registered/Updated local employee record and role ({$request->role}) for {$request->emp_no}");

            return redirect()->back()->with('success_card', "Successfully registered/updated local metadata and access level for: {$request->name} ({$request->emp_no}).");

        } catch (\Exception $e) {
            return redirect()->back()->with('error_card', "Operation failed: " . $e->getMessage())->withInput();
        }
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
