<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AuditTrail;
use App\Models\ProgramPermission;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->has('logout')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return view('auth.login');
        }

        if (Auth::check() && !$request->has('force')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $empNo = strtoupper(trim($credentials['username']));
        $password = $credentials['password'];

        // Petakan nama pengguna kepada EmpNo untuk model kita
        if (Auth::attempt(['EmpNo' => $empNo, 'password' => $password])) {
            $request->session()->regenerate();

            $user = Auth::user();
            
            // Paksa muat semula Tahap Akses daripada SQLSRV pada setiap log masuk
            $fullLevel = $user->getALevel('TEVAL');
            $level = $user->level; // Mengembalikan rentetan berlapik '01'-'05'

            if ($level === '00') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors(['username' => 'No valid TEVAL access level is assigned.'])->onlyInput('username');
            }

            session(['user_level' => $level]);
            session(['user_name' => $user->EmpName]);
            session(['aLevel' => $level]); // Sokongan kunci sesi warisan
            // session(['needs_post_login_sync' => true]); // Dinyahaktifkan: MSSQL adalah Sumber Sahih langsung (pintas cermin)
            session()->forget('dashboard_mode');
            session()->forget('test_level');

            // Rekod Jejak Audit
            $description = "User logged in (ACCESS LEVEL: $level - $fullLevel)";

            AuditTrail::create([
                'USER_ID' => $user->EmpNo,
                'USER_NAME' => $user->EmpName,
                'ACTION_TYPE' => 'LOGIN',
                'PAGE_NAME' => 'Login Page',
                'DESCRIPTION' => $description,
                'IP_ADDRESS' => $request->ip(),
                'ADDDATE' => Carbon::now()->format('Y-m-d'),
                'ADDTIME' => Carbon::now()->format('H:i:s'),
            ]);

            $intended = session('url.intended');
            if ($intended && !str_ends_with($intended, '/') && !str_ends_with($intended, '/login')) {
                return redirect()->intended(route('dashboard'));
            }

            return redirect()->route('dashboard');
        }

        return back()->withErrors([
            'username' => 'The provided credentials do not match our records.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Sahkan tandatangan elektronik (autentikasi semula kata laluan)
     */
    public function verifySignature(Request $request)
    {
        $validated = $request->validate(['password' => 'required|string']);
        $valid = Auth::validate([
            'EmpNo' => Auth::user()->EmpNo,
            'password' => $validated['password'],
        ]);

        if (!$valid) {
            return response()->json(['success' => false, 'message' => 'Invalid password.'], 403);
        }

        return response()->json(['success' => true]);
    }
}
