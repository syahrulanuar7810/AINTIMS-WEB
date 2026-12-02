<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EvaluationController;

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::get('/login', [AuthController::class, 'showLogin']);
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/auth/verify-signature', [AuthController::class, 'verifySignature'])->middleware('auth')->name('auth.verify_signature');

// Laluan Penukar Bahasa
Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'ms'])) {
        session(['locale' => $locale]);
        app()->setLocale($locale);
    }
    return redirect()->back();
})->name('lang.switch');

// Titik Akhir Awam untuk Pendaftaran Kehadiran Kendiri Kod QR Mudah Alih
Route::get('/self-attendance', [\App\Http\Controllers\PublicAttendanceWebController::class, 'index'])->name('public.self_attendance');
Route::get('/training/qr-verify', [\App\Http\Controllers\PublicAttendanceWebController::class, 'index']);
Route::post('/public/qr-attendance/verify', [\App\Http\Controllers\PublicAttendanceWebController::class, 'verifyEmployee'])->name('public.qr.verify');
Route::post('/public/qr-attendance/checkin', [\App\Http\Controllers\PublicAttendanceWebController::class, 'checkIn'])->name('public.qr.checkin');

// Titik Akhir Awam untuk Penilaian Kuiz Dalam Talian Kod QR Mudah Alih
Route::get('/public/quiz', [\App\Http\Controllers\PublicQuizWebController::class, 'index'])->name('public.quiz');
Route::post('/public/quiz/verify', [\App\Http\Controllers\PublicQuizWebController::class, 'verifyEmployee'])->name('public.quiz.verify');
Route::get('/public/quiz/questions', [\App\Http\Controllers\PublicQuizWebController::class, 'fetchQuestions'])->name('public.quiz.questions');
Route::post('/public/quiz/submit', [\App\Http\Controllers\PublicQuizWebController::class, 'submitQuiz'])->name('public.quiz.submit');
Route::post('/public/quiz/finalize', [\App\Http\Controllers\PublicQuizWebController::class, 'finalizeQuiz'])->name('public.quiz.finalize');

// Titik Akhir Awam untuk Nota Edaran & Bahan Latihan Kod QR Mudah Alih
Route::get('/public/handout', [\App\Http\Controllers\PublicHandoutWebController::class, 'index'])->name('public.handout');
Route::get('/public/handout/download/{id}', [\App\Http\Controllers\PublicHandoutWebController::class, 'download'])->name('public.handout.download');
Route::get('/training/handout-qr/{trs}', [\App\Http\Controllers\PublicHandoutWebController::class, 'qrCode'])->name('training.handout_qr');

Route::prefix('api/public/gatekeeper')->group(function() {
    Route::get('/session-details', [\App\Http\Controllers\Api\PublicAttendanceController::class, 'getSessionDetails']);
    Route::post('/verify-employee', [\App\Http\Controllers\Api\PublicAttendanceController::class, 'verifyEmployee']);
    Route::post('/checkin', [\App\Http\Controllers\Api\PublicAttendanceController::class, 'checkIn']);
});

// Titik Akhir Integrasi Luaran AINEdu
Route::prefix('api/external')->middleware('verify_external_token')->group(function () {
    Route::match(['GET', 'POST'], '/quiz-result', [\App\Http\Controllers\Api\ExternalQuizResultController::class, 'submitQuizResult']);
});

// ── Portal Pemerhatian Kerja (Awam — Akses Tablet Penyelia melalui QR) ────────
// Tiada autentikasi diperlukan: penyelia mengakses melalui kod QR pada tablet lantai operasi.
// Pengawal mengesahkan identiti penyelia dengan rekod HR secara dalaman.
Route::prefix('observation')->name('observation.')->group(function () {
    Route::get('/',                 [\App\Http\Controllers\ObservationPortalController::class, 'index'])            ->name('index');
    Route::get('/form',             [\App\Http\Controllers\ObservationPortalController::class, 'showOfficialForm']) ->name('form');
    Route::post('/form/save',       [\App\Http\Controllers\ObservationPortalController::class, 'saveOfficialForm']) ->name('form.save');
    Route::get('/print',            [\App\Http\Controllers\ObservationPortalController::class, 'showOfficialForm']) ->name('print');
    Route::post('/verify',          [\App\Http\Controllers\ObservationPortalController::class, 'verifyAndLoadForm'])->name('verify');
    Route::post('/submit',          [\App\Http\Controllers\ObservationPortalController::class, 'submit'])           ->name('submit');
    Route::get('/result/{id}',      [\App\Http\Controllers\ObservationPortalController::class, 'result'])           ->name('result');
    Route::get('/history',          [\App\Http\Controllers\ObservationPortalController::class, 'history'])          ->name('history');
});

Route::middleware(['auth'])->group(function () {
    // Pengagih Papan Pemuka (Pengawal Trafik Lancar)
    Route::get('/dashboard', function(\Illuminate\Http\Request $request) {
        $user = Auth::user();
        if ((int) $user->level === 4 && $request->has('test_level')) {
            $req = $request->input('test_level');
            if ($req === 'reset' || $req === '00') {
                session()->forget('test_level');
            } else {
                session(['test_level' => sprintf('%02d', (int)$req)]);
            }
        }
        session()->forget('dashboard_mode');
        
        $level = (int) $user->level === 4 && session()->has('test_level') ? (int) session('test_level') : (int) $user->level;

        // Tahap Akses 02, 03, 04: Paparan Papan Pemuka Utama Carta Alir Ringkas
        if (in_array($level, [3, 4], true)) {
            return app(\App\Http\Controllers\EvaluationController::class)->index($request);
        }

        // Tahap Akses 01, 05: Kakitangan Biasa / Paparan Papan Pemuka Peribadi
        return app(\App\Http\Controllers\UserDashboardController::class)->index($request);
    })->name('dashboard');

    Route::get('/admin/dashboard', function(\Illuminate\Http\Request $request) {
        session(['dashboard_mode' => 'admin']);
        $user = Auth::user();
        if ((int) $user->level === 4 && $request->has('test_level')) {
            $req = $request->input('test_level');
            if ($req === 'reset' || $req === '00') {
                session()->forget('test_level');
            } else {
                session(['test_level' => sprintf('%02d', (int)$req)]);
            }
        }
        $level = (int) $user->level === 4 && session()->has('test_level') ? (int) session('test_level') : (int) $user->level;
        if ($level === 4) {
            return app(\App\Http\Controllers\EvaluationController::class)->index($request);
        }
        if ($level == 3) {
            return app(\App\Http\Controllers\SupervisorDashboardController::class)->index($request);
        }
        return app(\App\Http\Controllers\UserDashboardController::class)->index($request);
    })->name('admin.dashboard');

    Route::get('/my-dashboard', [\App\Http\Controllers\UserDashboardController::class, 'index'])->name('user.dashboard');
    Route::middleware('legacy_access:TEVAL,03,04')->group(function () {
        Route::get('/supervisor/dashboard', [\App\Http\Controllers\SupervisorDashboardController::class, 'index'])->name('supervisor.dashboard');
        Route::post('/supervisor/register-subordinate', [\App\Http\Controllers\SupervisorDashboardController::class, 'registerSubordinate'])->name('supervisor.register_subordinate');
        Route::post('/supervisor/update-quiz', [\App\Http\Controllers\SupervisorDashboardController::class, 'updateQuizMarks'])->name('supervisor.update_quiz');
        Route::post('/supervisor/submit-ojt', [\App\Http\Controllers\SupervisorDashboardController::class, 'submitOjtEval'])->name('supervisor.submit_ojt');
        Route::post('/supervisor/submit-ojt-eval', [\App\Http\Controllers\SupervisorDashboardController::class, 'submitOjtEval'])->name('supervisor.submit_ojt_eval');
        Route::get('/supervisor/dashboard/ojt-data', [\App\Http\Controllers\SupervisorDashboardController::class, 'getOjtData'])->name('supervisor.ojt_data');
        Route::post('/supervisor/assign-legacy-trs', [\App\Http\Controllers\SupervisorDashboardController::class, 'assignLegacyTrs'])->name('supervisor.assign_legacy_trs');
      });


    Route::get('/dashboard/switch-mode/{mode}', function($mode) {
        if (in_array($mode, ['admin', 'user', 'supervisor'])) {
            session(['dashboard_mode' => $mode]);
        }
        if ($mode === 'user') {
            return redirect()->route('user.dashboard');
        }
        if ($mode === 'supervisor') {
            return redirect()->route('supervisor.dashboard');
        }
        return redirect()->route('admin.dashboard');
    })->name('dashboard.switch');
    Route::get('/api/evaluations/{id}', [EvaluationController::class, 'showApi'])->name('api.evaluations.show');
    
    // API Penyelarasan Cermin Pangkalan Data Pasca-Kebenaran
    Route::get('/api/sync/manifest', [\App\Http\Controllers\Api\DatabaseSyncController::class, 'manifest'])->name('api.sync.manifest');
    Route::post('/api/sync/table/{key}', [\App\Http\Controllers\Api\DatabaseSyncController::class, 'syncTable'])->name('api.sync.table');
    Route::post('/api/sync/complete', [\App\Http\Controllers\Api\DatabaseSyncController::class, 'complete'])->name('api.sync.complete');

    Route::get('/tee-flow', function() {
        return view('tee_flow');
    })->name('tee_flow');
    Route::get('/flow-menu', [App\Http\Controllers\UserDashboardController::class, 'flowMenu'])->name('flow_menu');

    // ... Shared ...

    // Laluan yang sentiasa berfungsi walaupun SQLSRV terputus (menggunakan cermin tempatan)
    Route::get('/training/new-trs', [\App\Http\Controllers\TrainingAttendanceController::class, 'getNewTRS'])->name('training.new_trs');
    Route::get('/training/details/{trs}', [\App\Http\Controllers\TrainingAttendanceController::class, 'getTrainingDetails'])->name('training.details');
    Route::get('/aintims/training/details/{trs}', [\App\Http\Controllers\TrainingAttendanceController::class, 'getTrainingDetails']);
    Route::get('/AINTIMSystem/training/details/{trs}', [\App\Http\Controllers\TrainingAttendanceController::class, 'getTrainingDetails']);
    Route::middleware('permission:training_management')->group(function () {
        Route::post('/aintims/api/training/session/{trs}/sync-ainedu', [\App\Http\Controllers\TrainingAttendanceController::class, 'syncAinEduSession']);
        Route::get('/aintims/api/quiz/{trs}', [\App\Http\Controllers\QuizManagementController::class, 'getQuiz']);
        Route::post('/aintims/training/attendance/store', [\App\Http\Controllers\TrainingAttendanceController::class, 'store']);
        Route::post('/aintims/training/verification/{trs}/verify-all', [\App\Http\Controllers\TrainingVerificationController::class, 'verifyAll']);
    });
    Route::get('/employee/search', [\App\Http\Controllers\TrainingAttendanceController::class, 'searchEmployee'])->name('employee.search');
    Route::get('/employee/active-directory', [\App\Http\Controllers\TrainingAttendanceController::class, 'getActiveDirectory'])->name('employee.active_directory');
    Route::get('/employee/details/{empno}', [\App\Http\Controllers\TrainingAttendanceController::class, 'getEmployeeDetails']);
    Route::get('/api/employee/{empno}/details-full', [\App\Http\Controllers\TrainingRecordsController::class, 'getDetailedEmployeeInfo']);
    Route::get('/training/register', [\App\Http\Controllers\TrainingAttendanceController::class, 'selfRegistrationIndex'])->name('training.self_register');
    Route::get('/training/register/{trs}/details', [\App\Http\Controllers\TrainingAttendanceController::class, 'getRegistrationSessionDetails'])->name('training.self_register.details');
    Route::post('/training/register/{trs}', [\App\Http\Controllers\TrainingAttendanceController::class, 'selfRegister'])->name('training.self_register.store');

    Route::middleware('permission:training_reports')->group(function () {
        Route::get('/training/print-on-demand', [\App\Http\Controllers\TrainingReportController::class, 'index'])->name('training.print_on_demand');
        Route::get('/api/training/reports/data', [\App\Http\Controllers\TrainingReportController::class, 'getData'])->name('api.training.reports.data');
        Route::get('/training/reports/export', [\App\Http\Controllers\TrainingReportController::class, 'exportCsv'])->name('training.reports.export');
    });

    // Induk Topik OJT (HG03)
    Route::middleware(['legacy_access:HG03,03,04'])->group(function () {
        Route::get('/training/topics', [\App\Http\Controllers\OjtTopicController::class, 'index'])->name('training.topics.index');
        Route::post('/training/topics', [\App\Http\Controllers\OjtTopicController::class, 'store'])->name('training.topics.store');
        Route::get('/training/topics/{id}/edit', [\App\Http\Controllers\OjtTopicController::class, 'edit'])->name('training.topics.edit');
        Route::put('/training/topics/{id}', [\App\Http\Controllers\OjtTopicController::class, 'update'])->name('training.topics.update');
        Route::delete('/training/topics/{id}', [\App\Http\Controllers\OjtTopicController::class, 'destroy'])->name('training.topics.destroy');
        Route::post('/training/topics/change-title', [\App\Http\Controllers\OjtTopicController::class, 'changeTitle'])->name('training.topics.change_title');
        Route::post('/training/topics/migrate', [\App\Http\Controllers\OjtTopicController::class, 'migrateTopic'])->name('training.topics.migrate');
        Route::get('/training/topics/generate-next-no', [\App\Http\Controllers\OjtTopicController::class, 'generateNextTopicNo'])->name('training.topics.generate_next_no');
        Route::get('/training/topics/search-listing', [\App\Http\Controllers\OjtTopicController::class, 'searchTopicsListing'])->name('training.topics.search_listing');
        Route::get('/training/topics/search-sops-catalog', [\App\Http\Controllers\OjtTopicController::class, 'searchSopsCatalog'])->name('training.topics.search_sops_catalog');
        Route::get('/api/training/sop-search', [\App\Http\Controllers\OjtTopicController::class, 'searchSops'])->name('api.training.sop_search');
        Route::get('/api/training/topic-search', [\App\Http\Controllers\OjtTopicController::class, 'searchTopics'])->name('api.training.topic_search');
    });

    // Kehadiran & Pengurusan Latihan
    Route::middleware(['permission:training_management'])->group(function () {
        Route::get('/training/all', [\App\Http\Controllers\TrainingAttendanceController::class, 'listLegacy'])->name('training.index');
        Route::get('/training/create', [\App\Http\Controllers\TrainingAttendanceController::class, 'sessionRegistration'])->name('training.create');
        Route::get('/training/session-registration', [\App\Http\Controllers\TrainingAttendanceController::class, 'create'])->name('training.session.create');
        Route::get('/training/create-v2', [\App\Http\Controllers\TrainingAttendanceController::class, 'createV2'])->name('training.create_v2');
        Route::post('/training/session/store', [\App\Http\Controllers\TrainingAttendanceController::class, 'storeSession'])->name('training.session.store');
        Route::post('/training/session-registration/store', [\App\Http\Controllers\TrainingAttendanceController::class, 'storeSessionRegistration'])->name('training.session.store_hg05');
        Route::get('/training/session/employee/{empno}', [\App\Http\Controllers\TrainingAttendanceController::class, 'getEmployeeDetailsForSession'])->name('training.session.employee');
        Route::get('/api/training/sessions-search', [\App\Http\Controllers\TrainingAttendanceController::class, 'searchSessions'])->name('api.training.sessions_search');
        Route::get('/api/training/available-topics', [\App\Http\Controllers\TrainingAttendanceController::class, 'getAvailableTopics'])->name('api.training.available_topics');
        Route::get('/api/training/session-status/{trs}', [\App\Http\Controllers\TrainingAttendanceController::class, 'getSessionStatusDetails'])->name('api.training.session_status_details');
        Route::post('/api/training/session-status/{trs}/store', [\App\Http\Controllers\TrainingAttendanceController::class, 'saveSessionStatus'])->name('api.training.session_status_store');
        Route::delete('/api/training/session-status/{trs}', [\App\Http\Controllers\TrainingAttendanceController::class, 'deleteSession'])->name('api.training.session_status_delete');
        Route::get('/api/ojt-topic/{topicNo}', [\App\Http\Controllers\TrainingAttendanceController::class, 'getOjtTopicDetails'])->name('api.ojt_topic_details');
        Route::get('/api/ojt-master-codes', [\App\Http\Controllers\OjtTopicController::class, 'getOjtMasterCodes'])->name('api.ojt_master_codes');
        Route::get('/training/attendance', [\App\Http\Controllers\TrainingAttendanceController::class, 'index'])->name('training.attendance');
        Route::get('/training/attendance/{trs}/clock-events', [\App\Http\Controllers\TrainingAttendanceController::class, 'clockEvents'])->name('training.attendance.clock_events');
        Route::get('/training/notifications', [\App\Http\Controllers\TrainingAttendanceController::class, 'notifications'])->name('training.notifications');
        Route::get('/training/evaluation-form', [EvaluationController::class, 'createMaster'])->name('training.master_form');
        Route::get('/training/observation-form', [\App\Http\Controllers\ObservationPortalController::class, 'showOfficialForm'])->name('training.observation_form');
        Route::post('/training/observation-form/save', [\App\Http\Controllers\ObservationPortalController::class, 'saveOfficialForm'])->name('training.observation_form.save');
        Route::get('/training/observation/print', [\App\Http\Controllers\ObservationPortalController::class, 'showOfficialForm'])->name('training.observation.print');
        Route::get('/training/gmp-matrix', [EvaluationController::class, 'gmpMatrix'])->name('training.gmp_matrix');
        Route::get('/api/training/gmp-matrix-data', [EvaluationController::class, 'getGmpMatrixData'])->name('api.training.gmp_matrix_data');
        Route::get('/training/search', [\App\Http\Controllers\TrainingAttendanceController::class, 'searchTraining']);
        Route::post('/training/attendance/store', [\App\Http\Controllers\TrainingAttendanceController::class, 'store']);
        Route::post('/api/training/session/{trs}/sync-ainedu', [\App\Http\Controllers\TrainingAttendanceController::class, 'syncAinEduSession'])->name('api.training.session_sync_ainedu');

        // Pengurusan Penilaian Kuiz (Jurulatih & Pentadbir)
        Route::get('/api/quiz/{trs}', [\App\Http\Controllers\QuizManagementController::class, 'getQuiz'])->name('api.quiz.get');
        Route::post('/api/quiz/{trs}', [\App\Http\Controllers\QuizManagementController::class, 'storeQuiz'])->name('api.quiz.store');
        Route::get('/quiz/qr-code/{trs}', [\App\Http\Controllers\QuizManagementController::class, 'qrCode'])->name('quiz.qr_code');
        Route::get('/training/quiz/{trs}/participant/{empNo}/print', [\App\Http\Controllers\QuizManagementController::class, 'printParticipantQuiz'])->name('quiz.participant.print');

        // PENETAPAN KRITERIA PEMERHATIAN KUIZ-OJT & BAHAN LATIHAN (HG14)
        Route::get('/training/setup-master', [\App\Http\Controllers\TrainingSetupController::class, 'masterIndex'])->name('training.setup.master');
        Route::get('/training/setup/{trs}', [\App\Http\Controllers\TrainingSetupController::class, 'index'])->name('training.setup');
        Route::post('/training/setup/{trs}/handouts', [\App\Http\Controllers\TrainingSetupController::class, 'uploadHandout'])->name('training.handouts.upload');
        Route::delete('/training/handouts/{id}', [\App\Http\Controllers\TrainingSetupController::class, 'deleteHandout'])->name('training.handouts.delete');
        Route::get('/training/handouts/{id}/download', [\App\Http\Controllers\TrainingSetupController::class, 'downloadHandout'])->name('training.handouts.download');
        Route::post('/training/setup/{trs}/checklist', [\App\Http\Controllers\TrainingSetupController::class, 'saveChecklist'])->name('training.setup.checklist');

        // Pengesahan Latihan (TnD)
        Route::get('/training/verification', [\App\Http\Controllers\TrainingVerificationController::class, 'index'])->name('training.verification.index');
        Route::post('/training/verification/{trs}/toggle-status', [\App\Http\Controllers\TrainingVerificationController::class, 'toggleStatus'])->name('training.verification.toggle_status');
        Route::post('/training/verification/{trs}/observation-period', [\App\Http\Controllers\TrainingVerificationController::class, 'updateObservationPeriod'])->name('training.verification.observation_period');
        Route::post('/training/verification/{trs}/methodology', [\App\Http\Controllers\TrainingVerificationController::class, 'updateMethodology'])->name('training.verification.methodology');
        Route::get('/training/verification/evaluations', [\App\Http\Controllers\TrainingVerificationController::class, 'listEvaluations'])->name('training.verification.evaluations');
        Route::get('/training/verification/{trs}', [\App\Http\Controllers\TrainingVerificationController::class, 'show'])->name('training.verification.show');
        Route::post('/training/verification/evaluations/{id}/finalize', [\App\Http\Controllers\TrainingVerificationController::class, 'finalizeEvaluation'])->name('training.verification.evaluation.finalize');
        Route::post('/training/verification/{trs}/participant/{empNo}/update', [\App\Http\Controllers\TrainingVerificationController::class, 'updateParticipant'])->name('training.verification.participant.update');
        Route::post('/training/verification/{trs}/participant/{empNo}/verify', [\App\Http\Controllers\TrainingVerificationController::class, 'verifyParticipant'])->name('training.verification.participant.verify');
        Route::post('/training/verification/{trs}/verify-all', [\App\Http\Controllers\TrainingVerificationController::class, 'verifyAll'])->name('training.verification.verify_all');
        Route::get('/training/verification/session/{trs}/workbench', [\App\Http\Controllers\TrainingVerificationController::class, 'showSessionWorkbench'])->name('training.verification.session.workbench');
        Route::post('/training/verification/session/{trs}/verify-participants', [\App\Http\Controllers\TrainingVerificationController::class, 'verifySessionParticipants'])->name('training.verification.session.verify_participants');

        // Semua Rekod Latihan (HR & TnD)
        Route::get('/training/records', [\App\Http\Controllers\TrainingRecordsController::class, 'index'])->name('training.all_records');
        Route::get('/api/training/all', [\App\Http\Controllers\TrainingRecordsController::class, 'getTrainings']);
        Route::get('/api/training/{trs}/participants', [\App\Http\Controllers\TrainingRecordsController::class, 'getParticipants']);
        Route::get('/api/employee/{empno}/details-full', [\App\Http\Controllers\TrainingRecordsController::class, 'getDetailedEmployeeInfo']);
        Route::get('/api/employee/{empno}/training-history', [\App\Http\Controllers\TrainingRecordsController::class, 'getEmployeeHistory']);

        // Pemantauan Kelayakan Bilik Bersih (Berasaskan GAMP 5)
        Route::get('/cleanroom/qualification', [\App\Http\Controllers\CleanroomQualificationController::class, 'index'])->name('cleanroom.qualification.index');
        Route::get('/api/cleanroom/employee/{empNo}', [\App\Http\Controllers\CleanroomQualificationController::class, 'getEmployeeQualificationDetails'])->name('api.cleanroom.employee_details');
        Route::post('/cleanroom/qualification/store', [\App\Http\Controllers\CleanroomQualificationController::class, 'store'])->name('cleanroom.qualification.store');
        Route::get('/cleanroom/qualification/{id}/print', [\App\Http\Controllers\CleanroomQualificationController::class, 'print'])->name('cleanroom.qualification.print');
    });

    // Peranan: Pengguna Biasa + (Penciptaan sahaja)
    // - Laluan permohonan manual lewah telah dibuang -

    // Peranan: Penilai, Pentadbir & Pengguna Kuasa Penuh (Senarai dan penilaian individu)
    Route::middleware(['permission:evaluation_list'])->group(function () {
        Route::get('/evaluations', [EvaluationController::class, 'evaluatorIndex'])->name('evaluations');
        Route::get('/evaluations/{id}/edit', [EvaluationController::class, 'edit'])->name('evaluations.edit');
        Route::get('/evaluations/{id}/evaluate', [EvaluationController::class, 'evaluate'])->name('evaluations.evaluate');
        Route::put('/evaluations/{id}', [EvaluationController::class, 'update'])->name('evaluations.update');
        Route::get('/evaluations/{id}/print', [EvaluationController::class, 'print'])->name('evaluations.print');
        Route::get('/evaluations/print/{id}', [EvaluationController::class, 'print']);
    });

    // Pengurusan Pengguna Pentadbir
    Route::middleware(['permission:system_settings'])->group(function () {
        Route::get('/admin/users/register', [\App\Http\Controllers\UserManagementController::class, 'create'])->name('admin.users.register');
        Route::get('/admin/users/lookup/{empno}', [\App\Http\Controllers\UserManagementController::class, 'lookup'])->name('admin.users.lookup');
        Route::post('/admin/users/register', [\App\Http\Controllers\UserManagementController::class, 'store'])->name('admin.users.store');
    });

    // Penyelenggaraan Induk Kakitangan (AD01)
    Route::middleware(['legacy_access:AD01,02,03,04'])->group(function () {
        Route::get('/hr/employees', [\App\Http\Controllers\EmployeeMasterController::class, 'index'])->name('hr.employees.index');
        Route::post('/hr/employees', [\App\Http\Controllers\EmployeeMasterController::class, 'store'])->name('hr.employees.store');
        Route::get('/hr/employees/{empno}', [\App\Http\Controllers\EmployeeMasterController::class, 'show'])->name('hr.employees.show');
        Route::put('/hr/employees/{empno}', [\App\Http\Controllers\EmployeeMasterController::class, 'update'])->name('hr.employees.update');
        Route::delete('/hr/employees/{empno}', [\App\Http\Controllers\EmployeeMasterController::class, 'destroy'])->name('hr.employees.destroy');
    });

    // Rekod Latihan Pekerja - Peringkat Jabatan (HG01)
    Route::middleware(['legacy_access:HG01,02,03,04'])->group(function () {
        Route::get('/hr/hg01', [\App\Http\Controllers\Hg01Controller::class, 'index'])->name('hr.hg01.index');
        Route::get('/hr/hg01/employee/{empno}', [\App\Http\Controllers\Hg01Controller::class, 'getEmployee'])->name('hr.hg01.employee');
        Route::get('/hr/hg01/search-topics', [\App\Http\Controllers\Hg01Controller::class, 'searchTopics'])->name('hr.hg01.search_topics');
        Route::get('/hr/hg01/search-sops', [\App\Http\Controllers\Hg01Controller::class, 'searchSops'])->name('hr.hg01.search_sops');
        Route::get('/hr/hg01/search-venues', [\App\Http\Controllers\Hg01Controller::class, 'searchVenues'])->name('hr.hg01.search_venues');
        Route::post('/hr/hg01/add-venue', [\App\Http\Controllers\Hg01Controller::class, 'addVenue'])->name('hr.hg01.add_venue');
        Route::get('/hr/hg01/skill-session', [\App\Http\Controllers\Hg01Controller::class, 'getSkillSession'])->name('hr.hg01.skill_session');
        Route::get('/hr/hg01/topic/{topicNo}', [\App\Http\Controllers\Hg01Controller::class, 'getTopic'])->name('hr.hg01.topic');
        Route::post('/hr/hg01/save', [\App\Http\Controllers\Hg01Controller::class, 'save'])->name('hr.hg01.save');
        Route::post('/hr/hg01/bulk-update', [\App\Http\Controllers\Hg01Controller::class, 'bulkUpdate'])->name('hr.hg01.bulk_update');
        Route::delete('/hr/hg01/delete', [\App\Http\Controllers\Hg01Controller::class, 'delete'])->name('hr.hg01.delete');
    });

    // Rekod Latihan Pekerja - Jabatan Latihan (HG02)
    Route::middleware(['legacy_access:HG02,02,03,04'])->group(function () {
        Route::get('/hr/hg02', [\App\Http\Controllers\Hg02Controller::class, 'index'])->name('hr.hg02.index');
        Route::get('/hr/hg02/employee/{empno}', [\App\Http\Controllers\Hg02Controller::class, 'getEmployee'])->name('hr.hg02.employee');
        Route::get('/hr/hg02/search-topics', [\App\Http\Controllers\Hg02Controller::class, 'searchTopics'])->name('hr.hg02.search_topics');
        Route::get('/hr/hg02/search-sops', [\App\Http\Controllers\Hg02Controller::class, 'searchSops'])->name('hr.hg02.search_sops');
        Route::get('/hr/hg02/search-venues', [\App\Http\Controllers\Hg02Controller::class, 'searchVenues'])->name('hr.hg02.search_venues');
        Route::post('/hr/hg02/add-venue', [\App\Http\Controllers\Hg02Controller::class, 'addVenue'])->name('hr.hg02.add_venue');
        Route::get('/hr/hg02/pending-attend', [\App\Http\Controllers\Hg02Controller::class, 'getPendingAttendRecords'])->name('hr.hg02.pending_attend');
        Route::get('/hr/hg02/skill-session', [\App\Http\Controllers\Hg02Controller::class, 'getSkillSession'])->name('hr.hg02.skill_session');
        Route::get('/hr/hg02/topic/{topicNo}', [\App\Http\Controllers\Hg02Controller::class, 'getTopic'])->name('hr.hg02.topic');
        Route::post('/hr/hg02/save', [\App\Http\Controllers\Hg02Controller::class, 'save'])->name('hr.hg02.save');
        Route::post('/hr/hg02/bulk-update', [\App\Http\Controllers\Hg02Controller::class, 'bulkUpdate'])->name('hr.hg02.bulk_update');
        Route::post('/hr/hg02/bulk-update-checked', [\App\Http\Controllers\Hg02Controller::class, 'bulkUpdateChecked'])->name('hr.hg02.bulk_update_checked');
        Route::delete('/hr/hg02/delete', [\App\Http\Controllers\Hg02Controller::class, 'delete'])->name('hr.hg02.delete');
    });

    // Peranan: Pentadbir & Pengguna Kuasa Penuh (Papan Pemuka Pengurusan)
    Route::middleware(['permission:dashboard'])->group(function () {
        Route::post('/evaluations/export', [EvaluationController::class, 'export'])->name('evaluations.export');
        Route::get('/evaluations/{id}/show', [EvaluationController::class, 'show'])->name('evaluations.show');
    });

    // Peranan: Pentadbir & Pengguna Kuasa Penuh (Penciptaan)
    Route::middleware(['permission:evaluation_create'])->group(function () {
        Route::post('/evaluations', [EvaluationController::class, 'store'])->name('evaluations.store');
    });

    // Peranan: Pengguna Kuasa Penuh Sahaja (Jejak Audit)
    Route::middleware(['permission:audit_trail'])->group(function () {
        Route::get('/admin/audit', [\App\Http\Controllers\AuditController::class, 'index'])->name('admin.audit');
        Route::post('/admin/audit/export', [\App\Http\Controllers\AuditController::class, 'export'])->name('admin.audit.export');
    });

    // Peranan: Pengguna Kuasa Penuh Sahaja (Pentadbir Sistem)
    Route::middleware(['permission:system_settings'])->group(function () {
        Route::get('/admin/settings', [\App\Http\Controllers\SystemController::class, 'index'])->name('admin.settings');
        Route::post('/admin/settings/roles', [\App\Http\Controllers\SystemController::class, 'updateRole'])->name('admin.roles.update');
        Route::post('/admin/settings/global', [\App\Http\Controllers\SystemController::class, 'updateSetting'])->name('admin.settings.update');
        Route::post('/admin/settings/permissions', [\App\Http\Controllers\SystemController::class, 'updatePermission'])->name('admin.permissions.update');
    });

    Route::get('/employee/photo/{empno}', function($empno) {
        $empno = preg_replace('/[^A-Za-z0-9]/', '', strtoupper(trim($empno)));
        if (empty($empno)) return abort(404);

        $localDir = public_path('photos');
        if (!file_exists($localDir)) {
            @mkdir($localDir, 0777, true);
        }
        $localPath = $localDir . DIRECTORY_SEPARATOR . $empno . '.jpg';

        if (file_exists($localPath) && filesize($localPath) > 0) {
            return response()->file($localPath, [
                'Content-Type' => 'image/jpeg',
                'Cache-Control' => 'public, max-age=604800'
            ]);
        }

        $baseDir = "\\\\194.100.1.249\\TIME3\\Ain\\IMAGE\\";
        $candidates = [
            $baseDir . $empno . ".jpg",
            $baseDir . $empno . ".JPG",
            $baseDir . strtolower($empno) . ".jpg",
            $baseDir . $empno . ".png",
            $baseDir . $empno . ".PNG"
        ];
        
        foreach ($candidates as $path) {
            try {
                if (@file_exists($path)) {
                    @copy($path, $localPath);
                    return response()->file($localPath, [
                        'Content-Type' => 'image/jpeg',
                        'Cache-Control' => 'public, max-age=604800'
                    ]);
                }
            } catch (\Exception $ex) {}
        }
        
        return abort(404);
    })->name('employee.photo');

    // ── Katalog Modul TMS (Pentadbir / TnD sahaja) ───────────────────────────────
    Route::middleware(['permission:system_settings'])->prefix('tms/modules')->name('tms.modules.')->group(function () {
        Route::get('/',            [\App\Http\Controllers\TrainingModuleController::class, 'index'])   ->name('index');
        Route::post('/',           [\App\Http\Controllers\TrainingModuleController::class, 'store'])   ->name('store');
        Route::get('/{id}',        [\App\Http\Controllers\TrainingModuleController::class, 'show'])    ->name('show');
        Route::put('/{id}',        [\App\Http\Controllers\TrainingModuleController::class, 'update'])  ->name('update');
        Route::delete('/{id}',     [\App\Http\Controllers\TrainingModuleController::class, 'destroy']) ->name('destroy');
        Route::patch('/{id}/toggle-active', [\App\Http\Controllers\TrainingModuleController::class, 'toggleActive'])->name('toggle_active');
        Route::get('/meta/sub-type-options', [\App\Http\Controllers\TrainingModuleController::class, 'subTypeOptions'])->name('sub_type_options');
    });

    // ── Pemerhatian Kerja TMS (Penyelia + Pentadbir) ────────────────────────────
    Route::middleware(['permission:training_management'])->prefix('tms/observations')->name('tms.observations.')->group(function () {
        Route::get('/pending',                  [\App\Http\Controllers\JobObservationController::class, 'pending']) ->name('pending');
        Route::get('/{userTrainingId}',         [\App\Http\Controllers\JobObservationController::class, 'index'])  ->name('index');
        Route::post('/submit',                  [\App\Http\Controllers\JobObservationController::class, 'submit']) ->name('submit');
        Route::get('/detail/{id}',              [\App\Http\Controllers\JobObservationController::class, 'show'])   ->name('show');
    });

    // ── API REST TMS v1 (mengikut Spesifikasi §3.1 – §3.3) ───────────────────────────────
    Route::prefix('api/v1')->name('tms.api.')->group(function () {

        // §3.1 Pemarkahan Kuiz — Jurulatih menilai cubaan jawapan pendek secara manual
        Route::post('/quizzes/attempts/{attempt_id}/grade',
            [\App\Http\Controllers\Api\TmsQuizGradingController::class, 'grade'])
            ->name('quiz.grade');

        Route::get('/quizzes/attempts/{attempt_id}/pending-grades',
            [\App\Http\Controllers\Api\TmsQuizGradingController::class, 'pendingGrades'])
            ->name('quiz.pending_grades');

        // §3.2 Pemerhatian Kerja — Penyelia menghantar senarai semak lantai operasi
        Route::post('/observations/submit',
            [\App\Http\Controllers\Api\TmsObservationController::class, 'submit'])
            ->name('observations.submit');

        // §3.3 TEE — Penyelia melengkapkan penilaian keberkesanan latihan
        Route::get('/tee/pending',
            [\App\Http\Controllers\Api\TmsTeeController::class, 'pending'])
            ->name('tee.pending');
        Route::get('/tee/{tee_id}',
            [\App\Http\Controllers\Api\TmsTeeController::class, 'show'])
            ->name('tee.show');
        Route::put('/tee/{tee_id}/evaluate',
            [\App\Http\Controllers\Api\TmsTeeController::class, 'evaluate'])
            ->name('tee.evaluate');
    });

    // ── Fasa 6 TMS: Papan Pemuka Pematuhan (Pentadbir TnD) ─────────────────────────
    Route::middleware(['permission:system_settings'])->group(function () {

        // §6.1 Papan Pemuka Pematuhan
        Route::get('/tms/compliance',
            [\App\Http\Controllers\TmsComplianceDashboardController::class, 'index'])
            ->name('tms.compliance');

        Route::get('/api/v1/tms/compliance/stats',
            [\App\Http\Controllers\TmsComplianceDashboardController::class, 'stats'])
            ->name('tms.compliance.stats');
    });

    // ── Fasa 6 TMS: Muat Naik Sijil ───────────────────────────────────────
    // Boleh diakses oleh Tahap 03+ (Pentadbir TnD) DAN pelatih itu sendiri.
    // Kebenaran dikuatkuasakan di dalam pengawal.
    Route::prefix('tms/certificates')->name('tms.certificates.')->group(function () {
        Route::post('/{user_training_id}/upload',
            [\App\Http\Controllers\CertificateUploadController::class, 'upload'])
            ->name('upload');

        Route::delete('/{user_training_id}',
            [\App\Http\Controllers\CertificateUploadController::class, 'delete'])
            ->name('delete');

        Route::get('/{user_training_id}/download',
            [\App\Http\Controllers\CertificateUploadController::class, 'download'])
            ->name('download');

        Route::get('/{user_training_id}/status',
            [\App\Http\Controllers\CertificateUploadController::class, 'status'])
            ->name('status');

        // Pentadbir TnD sahaja — sahkan sijil yang dihantar
        Route::middleware(['permission:system_settings'])
            ->post('/{user_training_id}/verify',
                [\App\Http\Controllers\CertificateUploadController::class, 'verify'])
            ->name('verify');
    });

});
