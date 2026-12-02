<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\LocalTraining;
use App\Models\LegacyTraining;
use App\Models\LegacyEmployee;
use App\Models\Evaluation;
use App\Models\LocalOjtTopic;
use App\Models\Tms\TrainingSession;
use App\Services\TrainingRecordCompletionService;
use App\Services\Training\SessionRegistrationService;
use App\Services\Training\TrainingSessionStatusService;
use App\Services\Training\TrainingDetailQueryService;
use App\Services\Training\SelfRegistrationService;
use App\Services\Training\EmployeeLookupService;
use App\Services\Training\AttendanceClockService;
use App\Constants\TrainingTaxonomy;

class TrainingAttendanceController extends Controller
{
    public function __construct(
        protected SessionRegistrationService $sessionRegistrationService,
        protected TrainingSessionStatusService $sessionStatusService,
        protected TrainingDetailQueryService $trainingDetailQueryService,
        protected SelfRegistrationService $selfRegistrationService,
        protected EmployeeLookupService $employeeLookupService
    ) {}

    public function clockEvents(string $trs)
    {
        if (!AttendanceClockService::portalImportReady()) {
            return response()->json(['error' => 'Attendance clock migrations have not been applied.'], 503);
        }

        $events = DB::table('training_attendance_clock_events')
            ->where('trs', trim($trs))
            ->orderBy('scanned_at')->orderBy('id')
            ->get(['emp_no', 'direction', 'scanned_at'])
            ->map(fn ($event) => [
                'emp_no' => $event->emp_no,
                'direction' => $event->direction,
                'time' => \Carbon\Carbon::parse($event->scanned_at)->format('d/m/Y H:i:s'),
            ]);

        return response()->json(['events' => $events]);
    }

    public function listLegacy(Request $request)
    {
        $year = (int)$request->query('year', date('Y'));
        if ($year < 2022) {
            $year = 2022; // Cutoff dirty legacy records prior to 2022
        }
        $status = $request->query('status'); // OPEN or CLOSED
        $mode = $request->query('mode'); // to_notify
        
        $query = LocalTraining::whereYear('TSDate', $year);
        
        if ($mode === 'to_notify') {
            $toNotifyTopics = Evaluation::where('status', 'To Notify')
                ->pluck('topic')
                ->unique();
            $query->whereIn('TName', $toNotifyTopics);
        }

        if ($status) {
            if ($status === 'OPEN') {
                $query->whereIn('Status', ['Yes', 'OPEN', 'ACTIVE', 'CONFIRMED', 'IN_PROGRESS', 'IN-PROGRESS', 'In-Progress']);
            } elseif ($status === 'CLOSED') {
                $query->whereIn('Status', ['No', 'CLOSED', 'CONCLUDED']);
            } elseif ($status === 'CANCEL' || $status === 'CANCELLED') {
                $query->whereIn('Status', ['CANCEL', 'CANCELLED', 'CANCELED', 'X']);
            } else {
                $query->where('Status', $status);
            }
        }

        $trainings = $query->orderBy('TSDate', 'desc')->get();

        // Muatkan kod organisasi daripada sqlsrv warisan (sandaran ke cermin tempatan / kosong jika terputus)
        $divisions = [];
        $departments = [];
        $sections = [];
        try {
            $divisions   = DB::connection('sqlsrv')->table('SY_0180')->where('Category', 'DIVISION')->orderBy('CODE')->get();
            $departments = DB::connection('sqlsrv')->table('SY_0180')->where('Category', 'DEPARTMENT')->orderBy('CODE')->get();
            $sections    = DB::connection('sqlsrv')->table('SY_0180')->where('Category', 'SECTION')->orderBy('CODE')->get();
        } catch (\Exception $e) {
            Log::warning("sqlsrv connection failed in TrainingAttendanceController@listLegacy: " . $e->getMessage());
            try {
                $divisions   = DB::table('SY_0180')->where('Category', 'DIVISION')->orderBy('CODE')->get();
                $departments = DB::table('SY_0180')->where('Category', 'DEPARTMENT')->orderBy('CODE')->get();
                $sections    = DB::table('SY_0180')->where('Category', 'SECTION')->orderBy('CODE')->get();
            } catch (\Exception $ex) {}
        }

        return view('training.index', compact('trainings', 'year', 'status', 'mode', 'divisions', 'departments', 'sections'));
    }

    public function create()
    {
        $generatedTRS = $this->generateNextTRS();
        $user = Auth::user();
        $userLevelNum = (int)substr($user->getALevel('TEVAL'), 0, 2);
        $recentTrainings = LocalTraining::whereDate('TSDate', '>=', '2022-01-01')
            ->orderByDesc('created_at')
            ->orderByDesc('TSDate')
            ->limit(12)
            ->get();
        
        $ojtTopics = LocalOjtTopic::orderBy('TopicNo')->get();
        
        $employeeData = null;
        if ($userLevelNum <= 2 || $userLevelNum == 5) {
            $employeeData = DB::table('SY_0100 as e')
                ->leftJoin('SY_0100 as s', 'e.supercode', '=', 's.EmpNo')
                ->select(
                    'e.EmpNo as empno', 
                    'e.EmpName as name', 
                    'e.Dept as department', 
                    'e.Post as position', 
                    'e.JoinDate as datejoin', 
                    'e.supercode', 
                    's.EmpName as supervisor',
                    's.Email as supervisor_email'
                )
                ->where('e.EmpNo', trim($user->EmpNo))
                ->first();
                
            if ($employeeData) {
                $employeeData->datejoin = $employeeData->datejoin ? \Carbon\Carbon::parse($employeeData->datejoin)->format('Y-m-d') : '';
            }
        }

        return view('training.create', compact('generatedTRS', 'employeeData', 'recentTrainings', 'ojtTopics'));
    }

    public function sessionRegistration()
    {
        $data = $this->sessionRegistrationService->getRegistrationFormData();
        return view('training.session_registration', $data);
    }

    public function storeSessionRegistration(Request $request)
    {
        return $this->sessionRegistrationService->storeSessionRegistration($request);
    }

    public function searchSessions(Request $request)
    {
        return $this->sessionRegistrationService->searchSessions($request);
    }

    public function getAvailableTopics(Request $request)
    {
        return $this->sessionRegistrationService->getAvailableTopics($request);
    }

    public function getOjtTopicDetails(Request $request, $topicNo)
    {
        return $this->sessionRegistrationService->getOjtTopicDetails($request, (string) $topicNo);
    }

    public function createV2()
    {
        $generatedTRS = $this->generateNextTRS();
        return view('training.create_v2', compact('generatedTRS'));
    }

    public function getNewTRS()
    {
        return response()->json(['trs' => $this->generateNextTRS(true)]);
    }

    private function generateNextTRS($increment = false)
    {
        return $this->sessionRegistrationService->generateNextTRS($increment);
    }

    public function storeSession(Request $request)
    {
        return $this->sessionRegistrationService->storeLegacySession($request);
    }

    public function selfRegistrationIndex(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $data = $this->selfRegistrationService->getSelfRegistrationData($request, $user);
        return view('training.self_register', $data);
    }

    public function selfRegister(Request $request, string $trs)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        return $this->selfRegistrationService->processSelfRegistration($request, $trs, $user);
    }

    public function index(Request $request)
    {
        $selfData = $this->selfRegistrationService->getSelfRegistrationData($request, auth()->user());
        $trainings = $selfData['trainings'] ?? collect();

        $trs = $request->query('trs') ?: null;
        $activeTrs = $trs;
        $training = null;
        $participants = [];

        if ($trs) {
            try {
                $detailResponse = $this->trainingDetailQueryService->getTrainingDetails($trs);
                if (is_object($detailResponse) && method_exists($detailResponse, 'getData')) {
                    $detailData = $detailResponse->getData();
                    $training = $detailData->training ?? $detailData->session ?? null;
                    $participants = (array)($detailData->participants ?? []);
                }
            } catch (\Exception $exMain) {
                Log::error("Error loading session {$trs} in index: " . $exMain->getMessage());
            }
        }

        // Muatkan kod organisasi daripada sqlsrv warisan (sandaran ke cermin tempatan / kosong jika terputus)
        $divisions = [];
        $departments = [];
        $sections = [];
        try {
            $divisions   = DB::connection('sqlsrv')->table('SY_0180')->where('Category', 'DIVISION')->orderBy('CODE')->get();
            $departments = DB::connection('sqlsrv')->table('SY_0180')->where('Category', 'DEPARTMENT')->orderBy('CODE')->get();
            $sections    = DB::connection('sqlsrv')->table('SY_0180')->where('Category', 'SECTION')->orderBy('CODE')->get();
        } catch (\Exception $e) {
            Log::warning("sqlsrv connection failed in TrainingAttendanceController@index: " . $e->getMessage());
            try {
                $divisions   = DB::table('SY_0180')->where('Category', 'DIVISION')->orderBy('CODE')->get();
                $departments = DB::table('SY_0180')->where('Category', 'DEPARTMENT')->orderBy('CODE')->get();
                $sections    = DB::table('SY_0180')->where('Category', 'SECTION')->orderBy('CODE')->get();
            } catch (\Exception $ex) {}
        }

        return view('training.attendance', compact('training', 'participants', 'divisions', 'departments', 'sections', 'trainings', 'activeTrs'));
    }

    private function resolveTrainerName($trainer = null)
    {
        return TrainingDetailQueryService::resolveTrainerName($trainer);
    }

    public function getTrainingDetails(string $trs)
    {
        return $this->trainingDetailQueryService->getTrainingDetails($trs);
    }

    public function getRegistrationSessionDetails(string $trs)
    {
        return $this->trainingDetailQueryService->getTrainingDetails($trs, refreshPortal: false);
    }

    public function notifications()
    {
        $notifications = Evaluation::where('status', 'To Evaluate')
            ->orderBy('duedate', 'asc')
            ->get();

        return view('training.notifications', compact('notifications'));
    }

    public function searchTraining(Request $request)
    {
        $term = $request->query('term');
        
        $trainings = LocalTraining::where(function($query) use ($term) {
                $query->where('TRS', 'LIKE', "%$term%")
                      ->orWhere('TName', 'LIKE', "%$term%");
            })
            ->select('TRS', 'TName', 'TSDate', 'TEDate', 'TrainerType', 'Trainer')
            ->limit(15)
            ->get();

        return response()->json($trainings);
    }

    public function searchEmployee(Request $request)
    {
        return $this->employeeLookupService->searchEmployee($request);
    }

    public function getActiveDirectory(Request $request)
    {
        return $this->employeeLookupService->getActiveDirectory();
    }

    public function getEmployeeDetails(string $empno)
    {
        return $this->employeeLookupService->getEmployeeDetails($empno);
    }

    public function getEmployeeDetailsForSession(string $empno)
    {
        return app(\App\Http\Controllers\Hg02Controller::class)->getEmployee($empno);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'training_code' => 'nullable|string',
            'training_title' => 'required',
            'participants' => 'required|array|min:1',
            'participants.*.emp_no' => 'required',
        ]);

        $trainingData = $request->only([
            'training_code', 'training_title', 'start_date', 'end_date', 
            'time', 'venue', 'trainer_name', 'trainer_type'
        ]);

        $rawTrs = trim((string)($trainingData['training_code'] ?? ''));
        $trs = (!empty($rawTrs) && !in_array(strtoupper($rawTrs), ['-', 'N/A', 'NONE', 'NULL'])) ? $rawTrs : 'DIRECT-KEYIN';
        $user = Auth::user();
        $actualCount = count($request->participants);

        DB::beginTransaction();

        try {
            $trainingHeld = $request->input('training_held', 'YES');
            $statusToSave = ($trainingHeld === 'NO' || $trainingHeld === 'CANCELLED') ? 'CANCELLED' : null;

            // 1. Kemas kini HR_0026 (Tempatan dan Warisan)
            $localTraining = LocalTraining::find($trs);
            if ($localTraining) {
                $currStatus = strtoupper(trim($localTraining->Status ?? ''));
                if (!$statusToSave && in_array($currStatus, ['OPEN', 'YES', 'ACTIVE', 'PLANNED', ''])) {
                    $statusToSave = 'IN-PROGRESS';
                }

                $updatePayload = ['Actual' => $actualCount, 'EditUser' => $user->EmpNo];
                if ($statusToSave) {
                    $updatePayload['Status'] = $statusToSave;
                }
                $localTraining->update($updatePayload);
            }

            try {
                $legacyTraining = LegacyTraining::find($trs);
                if ($legacyTraining) {
                    $legPayload = ['Actual' => $actualCount];
                    if ($statusToSave) {
                        $legPayload['Status'] = $statusToSave;
                    }
                    $legacyTraining->update($legPayload);
                }
            } catch (\Exception $exLegacyTr) {
                Log::warning("Legacy HR_0026 update warning: " . $exLegacyTr->getMessage());
            }

            try {
                $tmsStatus = ($statusToSave === 'CANCELLED') ? 'CANCELLED' : 'IN_PROGRESS';
                TrainingSession::updateOrCreate(
                    ['legacy_trs' => trim($trs)],
                    ['status' => $tmsStatus]
                );
            } catch (\Exception $exTmsStore) {}

            // 2. Selaraskan HR_0027 (Peserta)
            $previouslyAttended = DB::table('HR_0027')
                ->where('TRS', $trs)
                ->where('attended', 1)
                ->pluck('attended', 'EmpNo')
                ->toArray();

            $rawTrainerType = strtoupper(trim($request->trainer_type ?? ($localTraining->TrainerType ?? '')));
            $isExternalTrainer = in_array($rawTrainerType, ['EXI', 'EXTERNAL', 'INHOUSE_EXT', 'EX', 'EXT'])
                || str_contains($rawTrainerType, 'EXT')
                || str_contains($rawTrainerType, 'INHOUSE');
            $isExi = ($rawTrainerType === 'EXI' || $rawTrainerType === 'INHOUSE_EXT' || str_contains($rawTrainerType, 'EXI') || str_contains($rawTrainerType, 'IN-HOUSE') || str_contains($rawTrainerType, 'INHOUSE'));

            $rawOjt = strtoupper(trim($localTraining->OJTNo ?? ''));
            $isPlaceholderOjt = in_array($rawOjt, ['', '-', 'N/A', 'NA', 'NONE', 'NULL', 'NOT APPLICABLE']);
            $hasValidOjtCode = !$isPlaceholderOjt && (str_starts_with($rawOjt, 'OJT-') || preg_match('/^TR\d+/i', $rawOjt));

            $methodologyUpper = strtoupper(trim($localTraining->methodology ?? ''));
            $isOjtTraining = !$isExternalTrainer && ($hasValidOjtCode || (!$isPlaceholderOjt && (
                str_contains($methodologyUpper, 'JOB') ||
                str_contains($methodologyUpper, 'OBSERV') ||
                str_contains($methodologyUpper, 'OJT')
            )));

            if (!$isOjtTraining && !$isExternalTrainer && !empty($localTraining->TopicNo)) {
                try {
                    $in150 = DB::table('IN_0150')->where('TopicNo', $localTraining->TopicNo)->first();
                    if ($in150 && !empty($in150->Eva_OJob)) {
                        $isOjtTraining = true;
                    }
                } catch (\Exception $ex150) {}
            }

            $isTeeTraining = !empty($localTraining->TEE_Status) && strtoupper(trim($localTraining->TEE_Status)) === 'YES';
            $ojtMethodology = $isOjtTraining ? ($localTraining->methodology ?? 'On Job Observation') : null;

            DB::table('HR_0027')->where('TRS', $trs)->delete();
            try {
                DB::connection('sqlsrv')->table('HR_0027')->where('TRS', $trs)->delete();
            } catch (\Exception $exDel) {}

            $pendingEmails = [];

            foreach ($request->participants as $participant) {
                $empNo = trim($participant['emp_no']);
                $isAcknowledged = !empty($participant['is_verified'])
                    || in_array(trim($participant['verification_status'] ?? ''), ['Ready For Final Verification By TnD', 'VERIFIED']);

                $verStatus = $isAcknowledged ? 'Ready For Final Verification By TnD' : ($participant['verification_status'] ?? 'PENDING');
                $quizScore = $participant['quiz_score'] ?? null;
                $trainerRating = $participant['trainer_rating'] ?? null;
                $trainingRating = $participant['training_rating'] ?? null;
                $verRemarks = $participant['verification_remarks'] ?? null;
                $organizerResult = !empty($participant['organizer_result']) ? trim($participant['organizer_result']) : ($participant['assessment'] ?? null);
                $ojtStatus = !empty($participant['ojt_status']) ? trim($participant['ojt_status']) : null;
                $ojtScore = !empty($participant['ojt_score']) ? trim($participant['ojt_score']) : null;
                
                $hadQrAttendance = isset($previouslyAttended[$empNo]) ? 1 : 0;
                $hasAttended = $hadQrAttendance || !empty($participant['is_attended']) || !empty($participant['is_attended_qr']);

                $pStatusToSave = 'Registered';
                if ($isAcknowledged) {
                    $pStatusToSave = 'Attended';
                } elseif (!empty($participant['is_absent'])) {
                    $pStatusToSave = 'Absent';
                } elseif ($hasAttended) {
                    $pStatusToSave = 'Attended';
                }

                // Simpan ke HR_0027 Tempatan (verified_at kekal null sehingga Pengesahan Akhir TnD di HG10)
                DB::table('HR_0027')->insert([
                    'TRS'                  => $trs,
                    'EmpNo'                => $empNo,
                    'Status'               => $pStatusToSave,
                    'attended'             => $hasAttended ? 1 : 0,
                    'is_verified'          => $isAcknowledged ? 1 : 0,
                    'verification_status'  => $verStatus,
                    'quiz_score'           => $quizScore,
                    'assessment'           => $organizerResult,
                    'OJT_Status'           => $ojtStatus,
                    'OJT_Score'            => $ojtScore,
                    'trainer_rating'       => $trainerRating,
                    'training_rating'      => $trainingRating,
                    'verification_remarks' => $verRemarks,
                    'created_at'           => now(),
                    'updated_at'           => now()
                ]);

                // Simpan ke HR_0027 Warisan
                try {
                    DB::connection('sqlsrv')->table('HR_0027')->insert([
                        'TRS' => $trs,
                        'EmpNo' => $empNo,
                        'Status' => $pStatusToSave,
                        'AddUser' => $user->EmpNo,
                        'AddDate' => now()->format('Y-m-d'),
                        'AddTime' => now()->format('H:i:s')
                    ]);
                } catch (\Exception $exLegacy) {
                    Log::warning("Legacy HR_0027 insert warning: " . $exLegacy->getMessage());
                }

                // Bungkus penciptaan Penilaian & pemberitahuan penyelia supaya ia hanya dicetuskan untuk latihan OJT/TEE
                if ($isOjtTraining || $isTeeTraining) {
                    $lastId = Evaluation::max('teid') ?? 0;
                    $prefix = $isTeeTraining ? 'TEE' : 'OJT';
                    $refnum = $prefix . date('y') . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);

                    $endDate = !empty($trainingData['end_date']) ? $trainingData['end_date'] : ($trainingData['start_date'] ?? now()->format('Y-m-d'));

                    if ($isTeeTraining) {
                        $obsMonths = !empty($participant['observation_period']) ? (int)$participant['observation_period'] : 6;
                        if ($obsMonths < 6) $obsMonths = 6;
                        $dueDate = \Carbon\Carbon::parse($endDate)->addMonths($obsMonths)->format('Y-m-d');
                        $radiocomVal = 'On the job observation';
                    } else {
                        $dueDate = \Carbon\Carbon::parse($endDate)->addDays(3)->format('Y-m-d');
                        $radiocomVal = $ojtMethodology ?: 'On Job Observation';
                    }

                    $evaluation = Evaluation::updateOrCreate(
                        ['empno' => $empNo, 'topic' => $trainingData['training_title'], 'entryin' => $trainingData['start_date']],
                        [
                            'refnum'    => $refnum,
                            'fullname'  => $participant['emp_name'],
                            'dept'      => $participant['dept_code'],
                            'sec'       => $participant['sec_code'],
                            'tcategory' => $trainingData['trainer_type'] ?: 'Internal',
                            'entryout'  => $trainingData['end_date'],
                            'status'    => 'To Evaluate',
                            'dtissued'  => now()->format('Y-m-d'),
                            'duedate'   => $dueDate,
                            'eemp'      => $participant['supervisor_no'],
                            'ename'     => $participant['supervisor_name'],
                            'eemail'    => $participant['supervisor_email'],
                            'tduration' => '1',
                            'radiocom'  => $radiocomVal,
                            'remarkhr'  => null,
                            'tresult'   => $organizerResult ?: ($quizScore ? ($quizScore . '%') : null)
                        ]
                    );

                    // Kumpulkan untuk pemberitahuan e-mel beratur pasca-transaksi
                    if ($isAcknowledged) {
                        $actualSuperEmail = trim($participant['supervisor_email'] ?? '');
                        $targetMail = (config('app.env') === 'local' || config('app.debug'))
                            ? 'Syahrul@ainmedicare.com.my'
                            : ($actualSuperEmail ?: 'Syahrul@ainmedicare.com.my');

                        $pendingEmails[] = [
                            'targetMail' => $targetMail,
                            'evaluation' => $evaluation,
                            'empNo' => $empNo
                        ];
                    }
                }
            }

            DB::commit();

            // Hantar e-mel pasca-komit tanpa menyekat respons HTTP (3 hari pemerhatian untuk OJT)
            foreach ($pendingEmails as $mailInfo) {
                try {
                    Mail::to($mailInfo['targetMail'])->queue(new \App\Mail\EvaluationNotification($mailInfo['evaluation']));
                    Log::info("Queued TEE/OJT Notification email to {$mailInfo['targetMail']} for participant {$mailInfo['empNo']}");
                } catch (\Exception $exMail) {
                    Log::warning("Failed to queue TEE/OJT Notification email to {$mailInfo['targetMail']}: " . $exMail->getMessage());
                }
            }

            // Nota Proses Perniagaan: Di halaman HG08, pengakuan TnD TIDAK menyimpan rekod rasmi (HR_0020).
            // Rekod rasmi HR_0020 dimuktamadkan secara eksklusif semasa Pengesahan Akhir oleh TnD di Pusat Kawalan HG10.
            if ($isTeeTraining) {
                $notifMsg = 'Attendance & TnD acknowledgement saved successfully. Automatic evaluation notification emails dispatched to Superiors.';
            } elseif ($isOjtTraining) {
                $notifMsg = 'Attendance & TnD acknowledgement saved. OJT supervisor observation notifications dispatched (3-day window). Session is now listed in HG10 Control Center for Final Verification.';
            } elseif ($isExi) {
                $notifMsg = 'Attendance & TnD acknowledgement saved for In-House External Trainer (Void of assessment). Verification Status set to Ready For Final Verification By TnD (listed in HG10 Control Center).';
            } else {
                $notifMsg = 'Attendance & TnD acknowledgement saved successfully. Verification Status set to Ready For Final Verification By TnD (listed in HG10 Control Center).';
            }

            return response()->json(['success' => true, 'message' => $notifMsg]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error saving attendance sync: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error during sync: ' . $e->getMessage()], 500);
        }
    }

    public function searchTrainingTitles(Request $request)
    {
        $query = trim($request->query('q', ''));
        if (strlen($query) < 2) {
            return response()->json([]);
        }
        
        $titles = DB::table('HR_0020')
            ->where('Title', 'like', "%{$query}%")
            ->distinct()
            ->orderBy('Title')
            ->limit(20)
            ->pluck('Title');
            
        return response()->json($titles);
    }

    public function getSessionStatusDetails(string $trs)
    {
        // Tolak sesi ke portal AINEdu secara latar belakang supaya kod QR sedia diakses
        try {
            \App\Services\AutoSyncMirrorService::pushSessionToAinEdu($trs);
        } catch (\Throwable $exPush) {}

        return $this->sessionStatusService->getSessionStatusDetails($trs);
    }

    public function saveSessionStatus(Request $request, string $trs)
    {
        $res = $this->sessionStatusService->saveSessionStatus($request, $trs);
        try {
            \App\Services\AutoSyncMirrorService::pushSessionToAinEdu($trs);
        } catch (\Throwable $exPush) {}
        return $res;
    }

    public function deleteSession(string $trs)
    {
        return $this->sessionStatusService->deleteSession($trs);
    }

    /**
     * Selaraskan kehadiran dan kuiz sesi ini secara langsung dari AINEdu
     */
    public function syncAinEduSession(string $trs)
    {
        $res = \App\Services\AutoSyncMirrorService::syncAinEduSessionRecords($trs);
        return response()->json($res);
    }
}
