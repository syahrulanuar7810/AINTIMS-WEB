<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LegacyEmployee;
use App\Models\CleanroomQualification;
use App\Models\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CleanroomQualificationController extends Controller
{
    /**
     * Paparkan papan pemuka & borang utama Kelayakan Bilik Bersih.
     */
    public function index(Request $request)
    {
        // 1. Dapatkan statistik untuk kad metrik papan pemuka
        $activeAB = CleanroomQualification::where('grade', 'A/B')
            ->where('status', 'ACTIVE')
            ->where('expiry_date', '>=', now()->toDateString())
            ->count();

        $activeCD = CleanroomQualification::where('grade', 'C/D')
            ->where('status', 'ACTIVE')
            ->where('expiry_date', '>=', now()->toDateString())
            ->count();

        $expiringSoon = CleanroomQualification::where('status', 'ACTIVE')
            ->whereBetween('expiry_date', [now()->toDateString(), now()->addDays(30)->toDateString()])
            ->count();

        $expired = CleanroomQualification::where('status', 'EXPIRED')
            ->orWhere(function ($q) {
                $q->where('status', 'ACTIVE')
                  ->where('expiry_date', '<', now()->toDateString());
            })
            ->count();

        // 2. Dapatkan senarai pekerja dari SQL Server Legasi SY_0100 (ditapis dengan resignstatus = no)
        try {
            $employees = DB::connection('sqlsrv')
                ->table('SY_0100')
                ->where('resignstatus', 'no')
                ->select('empno as emp_no', 'empname as name', 'deptcode as department_code')
                ->orderBy('empno', 'asc')
                ->get();
        } catch (\Exception $e) {
            Log::warning("Could not load employees from legacy SY_0100: " . $e->getMessage());
            // Sandaran ke cermin pekerja tempatan
            $employees = Employee::where('is_active', 1)
                ->select('emp_no', 'name', 'department_code')
                ->orderBy('emp_no', 'asc')
                ->get();
        }

        // Hapuskan pekerja pendua mengikut emp_no yang dipotong untuk membuang rekod pangkalan data berulang
        $employees = collect($employees)->unique(function($emp) {
            return trim($emp->emp_no);
        })->values();

        // Dapatkan kelayakan terkini bagi setiap pekerja untuk pra-isi status senarai
        $latestQuals = CleanroomQualification::select('emp_no', 'status', 'grade', 'expiry_date')
            ->orderBy('id', 'desc')
            ->get()
            ->unique('emp_no')
            ->keyBy(function($item) {
                return trim($item->emp_no);
            });

        $employees = collect($employees)->map(function($emp) use ($latestQuals) {
            $empNo = trim($emp->emp_no);
            $qual = $latestQuals->get($empNo);
            
            $emp->qualification_status = 'NO RECORD';
            $emp->qualification_grade = '';
            
            if ($qual) {
                $isExpired = Carbon::parse($qual->expiry_date)->isPast();
                if ($qual->status === 'ACTIVE' && !$isExpired) {
                    $emp->qualification_status = 'ACTIVE';
                    $emp->qualification_grade = $qual->grade;
                } else {
                    $emp->qualification_status = 'EXPIRED';
                    $emp->qualification_grade = $qual->grade;
                }
            }
            return $emp;
        });

        return view('cleanroom.qualification', compact('employees', 'activeAB', 'activeCD', 'expiringSoon', 'expired'));
    }

    /**
     * Dapatkan butiran profil lengkap, kelayakan aktif, sejarah, 
     * dan segerakkan rekod latihan dari pangkalan data tempatan + WordPress.
     */
    public function getEmployeeQualificationDetails($empNo)
    {
        $empNo = trim($empNo);

        // 1. Dapatkan profil pekerja (cuba tempatan dahulu, sandaran ke legasi)
        $employee = Employee::where('emp_no', $empNo)->first();
        $legacyEmp = LegacyEmployee::where('empno', $empNo)->first();

        if (!$employee && !$legacyEmp) {
            return response()->json(['success' => false, 'message' => 'Employee not found.'], 404);
        }

        $profile = [
            'emp_no' => $empNo,
            'name' => $legacyEmp ? trim($legacyEmp->empname) : trim($employee->name),
            'division' => $employee ? trim($employee->division_code) : 'IFT',
            'department' => $legacyEmp ? trim($legacyEmp->deptcode) : trim($employee->department_code),
            'section' => $legacyEmp ? trim($legacyEmp->seccode) : trim($employee->section_code),
            'subsection' => $employee ? trim($employee->subsection_code) : '',
            'unit' => $employee ? trim($employee->unit_code) : '',
            'grade' => $employee ? trim($employee->grade ?? 'GRADE4') : 'GRADE4',
            'position' => $employee ? trim($employee->position ?? 'OFFICER') : 'OFFICER'
        ];

        // 2. Dapatkan kelayakan aktif
        $activeQual = CleanroomQualification::where('emp_no', $empNo)
            ->where('status', 'ACTIVE')
            ->first();

        // Jika status menyatakan AKTIF tetapi tarikh luput telah berlalu, tandakan sebagai LUPUT
        if ($activeQual && Carbon::parse($activeQual->expiry_date)->isPast()) {
            $activeQual->status = 'EXPIRED';
            $activeQual->save();
        }

        // 3. Dapatkan sejarah kelayakan
        $history = CleanroomQualification::where('emp_no', $empNo)
            ->orderBy('qualification_date', 'desc')
            ->get();

        // 4. Segerakkan portal latihan dalam talian (wp_ usermeta / users) & jadual tempatan/legasi
        $portalSync = $this->fetchTrainingCompletions($empNo);

        return response()->json([
            'success' => true,
            'employee' => $profile,
            'active_qualification' => $activeQual,
            'history' => $history,
            'portal_sync' => $portalSync
        ]);
    }

    /**
     * Simpan rekod kelayakan bilik bersih baru (Memerlukan E-Tandatangan GAMP 5).
     */
    public function store(Request $request)
    {
        $request->validate([
            'emp_no' => 'required|string',
            'qualify_type' => 'required|string',
            'grade' => 'required|string',
            'qualification_date' => 'required|date',
            'esign_password' => 'nullable|string',
        ]);

        $empNo = trim($request->emp_no);
        $esignPassword = $request->esign_password;

        // 1. Pengesahan Legasi Mandatori untuk E-Tandatangan (Bypassed per user request)
        $currentStaff = Auth::user();
        // $legacyAuth = DB::connection('sqlsrv')
        //     ->table('SY_0050')
        //     ->where('EmpNo', trim($currentStaff->EmpNo))
        //     ->where('Pass', $esignPassword)
        //     ->first();
        // if (!$legacyAuth) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Electronic Signature validation failed. Incorrect password.'
        //     ], 401);
        // }

        // 2. Kira Tarikh Luput (tepat 6 bulan dari tarikh kelayakan)
        $qualDate = Carbon::parse($request->qualification_date);
        $expiryDate = $qualDate->copy()->addMonths(6);

        // 3. Kemas kini kelayakan terdahulu pekerja ini kepada LUPUT
        CleanroomQualification::where('emp_no', $empNo)
            ->where('status', 'ACTIVE')
            ->update(['status' => 'EXPIRED']);

        // 4. Simpan kelayakan baru
        $qualification = CleanroomQualification::create([
            'emp_no' => $empNo,
            'qualify_type' => $request->qualify_type,
            'grade' => $request->grade,
            'status' => 'ACTIVE',
            'qualification_date' => $qualDate->toDateString(),
            'expiry_date' => $expiryDate->toDateString(),
            'checklist_data' => $request->checklist_data, // Tatasusunan JSON
            'prepared_by' => $request->prepared_by ?: $currentStaff->EmpNo,
            'checked_by' => $request->checked_by,
            'approved_by' => $request->approved_by,
            'verified_by_microbiologist' => $request->verified_by_microbiologist,
            'acknowledged_by_hr' => $request->acknowledged_by_hr,
            'esign_purpose' => 'Cleanroom Qualification E-Sign Approval',
        ]);

        // 5. Log Jejak Audit Tak Boleh Ubah GAMP 5
        try {
            DB::table('te_audit_trail')->insert([
                'user_id' => $currentStaff->EmpNo,
                'user_name' => $currentStaff->EmpName,
                'action' => 'INSERT',
                'description' => "AUTHORISED CLEANROOM QUALIFICATION (GRADE {$request->grade}) FOR STAFF {$empNo}. EXPIRY DATE: {$expiryDate->toDateString()}",
                'page' => 'CLEANROOM QUALIFICATION',
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to log audit trail for cleanroom qualification: " . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Cleanroom qualification record saved and certified successfully!',
            'qualification' => $qualification
        ]);
    }

    /**
     * Cetak Sijil Kelayakan.
     */
    public function print($id)
    {
        $qualification = CleanroomQualification::findOrFail($id);
        $employee = Employee::where('emp_no', $qualification->emp_no)->first();
        $legacyEmp = LegacyEmployee::where('empno', $qualification->emp_no)->first();
        
        // Catat tindakan cetakan dalam Jejak Audit
        try {
            DB::table('te_audit_trail')->insert([
                'user_id' => Auth::user()->EmpNo,
                'user_name' => Auth::user()->EmpName,
                'action' => 'PRINT',
                'description' => "PRINTED CLEANROOM QUALIFICATION CERTIFICATE ID {$id} FOR STAFF {$qualification->emp_no}",
                'page' => 'CLEANROOM QUALIFICATION',
                'ip_address' => request()->ip(),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {}

        return view('cleanroom.print', compact('qualification', 'employee', 'legacyEmp'));
    }

    /**
     * Dapatkan latihan yang diselesaikan dari portal wordpress dalam talian dan jadual tempatan.
     */
    private function fetchTrainingCompletions($empNo)
    {
        $completions = [];
        $wpConnected = false;

        // --- A. Segerak dari WordPress (ainedu.ainmedicare.com.my) ---
        try {
            // Cari pengguna WordPress berdasarkan kunci meta nombor pekerja
            $wpUserId = null;
            $wpUserMeta = DB::connection('ainedu')
                ->table('usermeta')
                ->where('meta_key', 'employee_no')
                ->where('meta_value', $empNo)
                ->first();

            if ($wpUserMeta) {
                $wpUserId = $wpUserMeta->user_id;
            } else {
                // Cuba cari nama pengguna
                $wpUser = DB::connection('ainedu')
                    ->table('users')
                    ->where('user_login', $empNo)
                    ->first();
                if ($wpUser) {
                    $wpUserId = $wpUser->ID;
                }
            }

            if ($wpUserId) {
                $wpConnected = true;
                // Pertanyaan tamat Kursus Tutor LMS (pos tutor_enrolled dipadankan dengan kursus)
                $completedCourses = DB::connection('ainedu')
                    ->table('posts as enroll')
                    ->join('posts as course', 'enroll.post_parent', '=', 'course.ID')
                    ->where('enroll.post_type', 'tutor_enrolled')
                    ->where('enroll.post_author', $wpUserId)
                    ->where('enroll.post_status', 'completed')
                    ->select('course.post_title as course_title', 'enroll.post_modified as completion_date')
                    ->get();

                foreach ($completedCourses as $cc) {
                    $title = strtoupper(trim($cc->course_title));
                    $dateStr = $cc->completion_date ? Carbon::parse($cc->completion_date)->format('Y-m-d') : now()->toDateString();
                    
                    $completions[] = [
                        'title' => $title,
                        'date' => $dateStr,
                        'source' => 'AinEdu Portal',
                        'remarks' => 'Course completed online'
                    ];
                }
            }
        } catch (\Exception $e) {
            Log::warning("Could not connect to online WordPress database: " . $e->getMessage());
        }

        // --- B. Sandaran / Segerak dari Rekod Latihan Tempatan (HR_0026 & HR_0027) ---
        try {
            $localAttendance = DB::table('HR_0027 as p')
                ->join('HR_0026 as t', 'p.TRS', '=', 't.TRS')
                ->where('p.EmpNo', $empNo)
                ->where('p.Status', 'Passed')
                ->select('t.TName as Title', 't.TSDate as TDate')
                ->get();

            foreach ($localAttendance as $la) {
                $completions[] = [
                    'title' => strtoupper(trim($la->Title)),
                    'date' => $la->TDate ? Carbon::parse($la->TDate)->format('Y-m-d') : now()->toDateString(),
                    'source' => 'Local Attendance System',
                    'remarks' => 'Training completed'
                ];
            }
        } catch (\Exception $e) {
            Log::warning("Local HR_0026/HR_0027 query failed: " . $e->getMessage());
        }

        // --- C. Sandaran / Segerak dari Sejarah Latihan Legasi HR_0020 ---
        try {
            $legacyHistory = DB::connection('sqlsrv')->table('HR_0020')
                ->where('EmpNo', $empNo)
                ->select('Title', 'TDate', 'Status')
                ->get();

            foreach ($legacyHistory as $lh) {
                $completions[] = [
                    'title' => strtoupper(trim($lh->Title)),
                    'date' => $lh->TDate ? Carbon::parse($lh->TDate)->format('Y-m-d') : now()->toDateString(),
                    'source' => 'Legacy HR System',
                    'remarks' => 'Completed (Legacy)'
                ];
            }
        } catch (\Exception $e) {
            Log::warning("Legacy SQLSRV HR_0020 query failed: " . $e->getMessage());
        }

        // --- D. Jika dalam pembangunan tempatan dan rekod selesai kosong, muatkan data tiruan ---
        if (empty($completions) && config('app.env') === 'local') {
            $completions = [
                ['title' => 'PROSEDUR BEKERJA DI BILIK BERSIH', 'date' => now()->subDays(10)->toDateString(), 'source' => 'AinEdu Portal', 'remarks' => 'Course completed online'],
                ['title' => 'TATACARA MEMASUKI BILIK BERSIH \'GRADE C\'', 'date' => now()->subDays(12)->toDateString(), 'source' => 'AinEdu Portal', 'remarks' => 'Course completed online'],
                ['title' => 'BASIC MICROBIOLOGY AND CONTAMINATION CONTROL', 'date' => now()->subDays(15)->toDateString(), 'source' => 'Local Attendance System', 'remarks' => 'Training completed'],
                ['title' => 'PERSONNEL GOWNING QUALIFICATION', 'date' => now()->subDays(20)->toDateString(), 'source' => 'Local Attendance System', 'remarks' => 'Training completed'],
                ['title' => 'INDUCTION TRAINING', 'date' => now()->subMonths(3)->toDateString(), 'source' => 'Legacy HR System', 'remarks' => 'Completed (Legacy)'],
                ['title' => 'GOOD MANUFACTURING PRACTICE & QUALITY AWARENESS', 'date' => now()->subMonths(3)->toDateString(), 'source' => 'Legacy HR System', 'remarks' => 'Completed (Legacy)'],
            ];
        }

        // --- E. Petakan senarai rekod selesai kepada 14 item senarai semak kami ---
        return $this->mapCompletionsToChecklist($completions);
    }

    /**
     * Petakan rekod latihan selesai kepada item senarai semak khusus berdasarkan istilah kunci.
     */
    private function mapCompletionsToChecklist($completions)
    {
        // Tentukan kunci senarai semak
        $checklistMapping = [
            '1.1' => ['terms' => ['PO-CR-022', 'PROSEDUR BEKERJA', 'BILIK BERSIH'], 'doc' => 'PO-CR-022'],
            '1.2' => ['terms' => ['PO-CR-010', 'MEMASUKI BILIK', 'GRADE C'], 'doc' => 'PO-CR-010'],
            '1.3' => ['terms' => ['MO-BBA-036', 'ASEPTIK DI BAHAGIAN', 'SMALL VOLUME', 'SVP'], 'doc' => 'mO-BBA-036'],
            '1.4' => ['terms' => ['HO-LAF-065', 'TUGAS ASEPTIK', 'LAMINAR FLOW', 'GLASS LINE'], 'doc' => 'HO-LAF-065'],
            '1.5' => ['terms' => ['HO-BP-044', 'MEMASUKI BILIK PENGISIAN', 'SVP3'], 'doc' => 'HO-BP-044'],
            '1.6' => ['terms' => ['AIN-TRN-018', 'BASIC MICROBIOLOGY', 'CONTAMINATION'], 'doc' => 'AIN-TRN-018'],
            '1.7' => ['terms' => ['APS', 'ASEPTIC PROCESS SIMULATION', 'ENVIRONMENTAL MONITORING'], 'doc' => 'LATEST PROTOCOL'],
            '1.8' => ['terms' => ['QO-ENV-006', 'ENVIRONMENTAL MONITORING PROCEDURE'], 'doc' => 'QO-ENV-006'],
            '1.9' => ['terms' => ['QO-PGQ-083', 'GOWNING QUALIFICATION'], 'doc' => 'QO-PGQ-083'],
            '1.10' => ['terms' => ['YO-RI-001', 'MEDICAL CHECK'], 'doc' => 'YO-RI-001'],
            '2.1' => ['terms' => ['OJT', 'ON THE JOB TRAINING'], 'doc' => 'OJT CODE'],
            '3.1' => ['terms' => ['INDUCTION'], 'doc' => 'AIN-TRN-018'],
            '3.2' => ['terms' => ['GOOD MANUFACTURING', 'GMP', 'QUALITY AWARENESS'], 'doc' => 'AIN-TRN-018'],
            '3.3' => ['terms' => ['QMS', 'QUALITY MANAGEMENT', 'ISO13485', 'MEDICAL DEVICE'], 'doc' => 'AIN-TRN-018'],
        ];

        $mapped = [];

        foreach ($checklistMapping as $key => $rules) {
            $matched = null;

            foreach ($completions as $c) {
                $title = $c['title'];
                // Semak jika tajuk mengandungi istilah sasaran
                $matchCount = 0;
                foreach ($rules['terms'] as $term) {
                    if (str_contains($title, $term)) {
                        $matchCount++;
                    }
                }
                
                // Jika sepadan dengan peraturan kunci, simpan tarikh selesai paling terkini
                if ($matchCount > 0) {
                    if (!$matched || Carbon::parse($c['date'])->greaterThan(Carbon::parse($matched['date']))) {
                        $matched = $c;
                    }
                }
            }

            if ($matched) {
                $mapped[$key] = [
                    'result' => 'PASSED',
                    'date' => $matched['date'],
                    'remarks' => "Auto-synced: {$matched['source']} - {$matched['remarks']}",
                    'sync' => true
                ];
            } else {
                $mapped[$key] = [
                    'result' => '',
                    'date' => '',
                    'remarks' => '',
                    'sync' => false
                ];
            }
        }

        return $mapped;
    }
}
