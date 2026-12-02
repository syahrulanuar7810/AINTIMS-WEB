<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\LocalTraining;
use App\Models\TrainingHandout;
use App\Models\Quiz;
use App\Models\QuizQuestion;

use App\Models\OjtChecklistTemplate;
use App\Support\PublicPortal;

class TrainingSetupController extends Controller
{
    private function resolveTrainerName($trainerCodeOrName)
    {
        $trainer = trim((string)$trainerCodeOrName);
        if (empty($trainer) || $trainer === 'N/A') return 'N/A';
        try {
            $employee = \Illuminate\Support\Facades\DB::table('SY_0100')
                ->where('EmpNo', $trainer)
                ->orWhere('empno', $trainer)
                ->first();
            if (!$employee) {
                try {
                    $employee = \Illuminate\Support\Facades\DB::connection('sqlsrv')->table('SY_0100')
                        ->where('empno', $trainer)
                        ->orWhere('EmpNo', $trainer)
                        ->first();
                } catch (\Exception $e) {}
            }
            if ($employee) {
                return trim($employee->empname ?? $employee->EmpName ?? $employee->Name ?? $employee->name ?? $trainer);
            }
        } catch (\Exception $e) {}
        return $trainer;
    }

    private function getTrainingOrTopic($trs)
    {
        $trs = trim($trs);
        $training = LocalTraining::where('TRS', $trs)->first();

        // 1. Dapatkan TopicNo induk/berkaitan melalui TrainingTopic atau OjtCurriculum
        $topicNo = $trs;
        if ($training && $training->OJTNo) {
            $curriculum = \App\Models\OjtCurriculum::where('ojt_code', trim($training->OJTNo))->first();
            if ($curriculum) {
                $topicNo = $curriculum->topic_no;
            }
        }

        if (!$training) {
            $topic = \App\Models\TrainingTopic::where('topic_no', $trs)
                ->orWhere('title', $trs)
                ->first();

            if ($topic) {
                $training = new LocalTraining([
                    'TRS' => $trs,
                    'TName' => trim($topic->title),
                    'Venue' => 'N/A',
                    'Trainer' => 'INTERNAL TRAINER',
                    'Target' => 0,
                    'Register' => 0,
                    'Actual' => 0,
                    'TSDate' => date('Y-m-d'),
                    'TEDate' => date('Y-m-d')
                ]);
            }
        }

        if (!$training) {
            abort(404, "Training session or OJT Topic '{$trs}' not found.");
        }
        return $training;
    }

    /**
     * Halaman Pilihan Induk untuk HG14: Penetapan Kriteria Pemerhatian Kuiz, OJT & Bahan Latihan
     */
    public function masterIndex(Request $request)
    {
        // Nilai lalai kepada sesi latihan aktif terkini atau topik OJT pertama yang tersedia
        $latestSession = LocalTraining::orderBy('TSDate', 'desc')->orderBy('TRS', 'desc')->first();
        $defaultTrs = $latestSession ? trim($latestSession->TRS) : 'TR0076';

        return redirect()->route('training.setup', ['trs' => $defaultTrs, 'ref' => 'hg14']);
    }

    /**
     * Halaman Khas Penetapan Nota Edaran Latihan, Kuiz & Senarai Semak OJT
     */
    public function index(Request $request, $trs)
    {
        $trs = trim($trs);
        $training = $this->getTrainingOrTopic($trs);

        // Dapatkan topik yang tersedia menggunakan model bersepadu TrainingTopic
        $availableTopics = \App\Models\TrainingTopic::with('ojtPrograms')
            ->where('is_active', true)
            ->orderBy('topic_no', 'asc')
            ->get()
            ->map(function($t) {
                $firstProg = $t->ojtPrograms->first();
                return (object)[
                    'code' => $t->topic_no,
                    'title' => $t->title,
                    'ojt_code' => $firstProg ? $firstProg->ojt_code : '-',
                    'sop_no' => $t->sop_no ?: '-',
                    'frequency' => $t->frequency,
                    'evaluation_method' => $t->evaluation_method
                ];
            });

        $sessions = LocalTraining::orderBy('TSDate', 'desc')->orderBy('TRS', 'desc')->take(40)->get()->map(function($s) {
            return (object)[
                'code' => trim($s->TRS),
                'title' => trim($s->TName ?? 'Training Session'),
                'ojt_code' => trim($s->OJTNo ?? ''),
                'is_session' => true
            ];
        });

        // 1. Dapatkan TopicNo induk dahulu bagi menentukan hubungan induk
        $topicNo = $trs;
        if ($training instanceof \App\Models\LocalTraining) {
            $matchedTopic = \App\Models\TrainingTopic::where('topic_no', $trs)
                ->orWhere('title', $training->TName)
                ->first();
            if ($matchedTopic) {
                $topicNo = $matchedTopic->topic_no;
            } elseif ($training->OJTNo) {
                $curr = \App\Models\OjtCurriculum::where('ojt_code', trim($training->OJTNo))->first();
                if ($curr) {
                    $topicNo = $curr->topic_no;
                }
            }
        }

        // 2. Pertanyaan nota edaran: periksa sesi TRS dahulu, sandaran ke TopicNo
        $handouts = TrainingHandout::where('trs', $trs)->orderBy('id', 'desc')->get();
        if ($handouts->isEmpty() && $topicNo !== $trs) {
            $handouts = TrainingHandout::where('trs', $topicNo)->orderBy('id', 'desc')->get();
        }

        // 3. Pertanyaan kuiz: periksa sesi TRS dahulu, sandaran ke TopicNo
        $quiz = Quiz::with('questions')->where('trs', $trs)->first();
        if (!$quiz && $topicNo !== $trs) {
            $quiz = Quiz::with('questions')->where('trs', $topicNo)->first();
        }

        // 4. Pertanyaan templat senarai semak: periksa sesi TRS dahulu, sandaran ke TopicNo
        $checklistTemplates = OjtChecklistTemplate::where('trs', $trs)->orderBy('sort_order')->get();
        if ($checklistTemplates->isEmpty() && $topicNo !== $trs) {
            $checklistTemplates = OjtChecklistTemplate::where('trs', $topicNo)->orderBy('sort_order')->get();
        }

        // Sandaran kepada 10 kriteria HR piawai (TND Job Observation & Competency Assessment Form) jika masih kosong atau tidak lengkap
        if ($checklistTemplates->isEmpty() || $checklistTemplates->count() < 10) {
            $checklistTemplates = collect([
                (object) ['task_description' => 'Understands the objective and purpose of the training', 'criteria' => 'Employee can explain the purpose, objective and expected outcome of the task/process'],
                (object) ['task_description' => 'Understands the process flow and work procedure', 'criteria' => 'Employee can explain the sequence of activities and key steps required to perform the task'],
                (object) ['task_description' => 'Performs the task according to the applicable SOP / Work Instruction', 'criteria' => 'Employee performs the task correctly and follows the current approved SOP/WI or established work process'],
                (object) ['task_description' => 'Demonstrates correct use of system, tools or equipment', 'criteria' => 'Employee can correctly use the relevant system, equipment, tools or forms required to perform the task'],
                (object) ['task_description' => 'Applies Good Documentation Practice (GDocP) and Data Integrity requirements', 'criteria' => 'Employee records information accurately, completely, legibly and contemporaneously, where applicable'],
                (object) ['task_description' => 'Completes the task accurately and within the required timeframe', 'criteria' => 'Employee completes the assigned task correctly within the expected time without compromising quality or compliance'],
                (object) ['task_description' => 'Demonstrates ability to identify and respond to errors/deviations', 'criteria' => 'Employee knows what to do when an error, discrepancy, abnormal condition or deviation is identified, including escalation where required'],
                (object) ['task_description' => 'Performs the task with minimal supervision', 'criteria' => 'Employee is able to perform the task correctly with minimal guidance after training'],
                (object) ['task_description' => 'Demonstrates understanding of safety and compliance requirements', 'criteria' => 'Employee follows applicable safety, GMP, regulatory and departmental requirements related to the task'],
                (object) ['task_description' => 'Overall competency demonstrated', 'criteria' => 'Employee demonstrates sufficient knowledge, skill and understanding to perform the assigned task independently'],
            ]);
        }

        // Point Quiz QR to the reachable online portal (AINEdu /quiz when configured,
        // otherwise the local /public/quiz fallback). See App\Support\PublicPortal.
        $quizUrl = PublicPortal::quizUrl($trs);

        // Tentukan navigasi Kembali secara dinamik berdasarkan parameter ref pemanggil atau perujuk HTTP
        $ref = strtolower(trim((string) $request->query('ref')));
        $prevUrl = url()->previous();

        if ($ref === 'hg03' || str_contains($prevUrl, '/training/topics')) {
            $topicParam = $topicNo ?: $trs;
            $backUrl = route('training.topics.index', ['topic' => $topicParam]);
            $backLabel = 'Back to HG03';
        } elseif ($ref === 'hg05' || str_contains($prevUrl, '/training/create') || str_contains($prevUrl, '/training/session-registration')) {
            $backUrl = route('training.create', ['trs' => $trs]);
            $backLabel = 'Back to HG05';
        } else {
            $backUrl = route('dashboard');
            $backLabel = 'Back to Dashboard';
        }

        // Tentukan sama ada Pemerhatian OJT diaktifkan sebagai kaedah penilaian
        $isOjtEnabled = false;

        // 1. Periksa lajur methodology
        $method = strtolower(trim((string)($training->methodology ?? '')));
        if (str_contains($method, 'job') || str_contains($method, 'observation') || str_contains($method, 'ojt') || str_contains($method, 'both')) {
            $isOjtEnabled = true;
        }

        // 2. Semak IN_0150D (Kaedah Penilaian Topik Legacy: ON JOB OBSERVATION)
        if (!$isOjtEnabled) {
            try {
                $isOjtEnabled = \Illuminate\Support\Facades\DB::connection('sqlsrv')->table('IN_0150D')
                    ->where(function($q) use ($topicNo) {
                        $q->where(\Illuminate\Support\Facades\DB::raw("TRIM(TopicNo)"), $topicNo)
                          ->orWhere('TopicNo', $topicNo);
                    })
                    ->where(function($q) {
                        $q->where('Evaluation', 'like', '%JOB%')
                          ->orWhere('Evaluation', 'like', '%OBSERV%')
                          ->orWhere('Evaluation', 'like', '%OJT%');
                    })
                    ->exists();
            } catch (\Throwable $e) {
                try {
                    $isOjtEnabled = \Illuminate\Support\Facades\DB::table('IN_0150D')
                        ->where(function($q) use ($topicNo) {
                            $q->where(\Illuminate\Support\Facades\DB::raw("TRIM(TopicNo)"), $topicNo)
                              ->orWhere('TopicNo', $topicNo);
                        })
                        ->where(function($q) {
                            $q->where('Evaluation', 'like', '%JOB%')
                              ->orWhere('Evaluation', 'like', '%OBSERV%')
                              ->orWhere('Evaluation', 'like', '%OJT%');
                        })
                        ->exists();
                } catch (\Throwable $e2) {}
            }
        }

        // 3. Semak IN_0150 (Eva_OJob atau Kategori OJT)
        if (!$isOjtEnabled) {
            $topicData = null;
            try {
                $topicData = \Illuminate\Support\Facades\DB::connection('sqlsrv')->table('IN_0150')
                    ->where(\Illuminate\Support\Facades\DB::raw("TRIM(TopicNo)"), $topicNo)
                    ->first();
            } catch (\Throwable $e) {}
            if (!$topicData) {
                try {
                    $topicData = \Illuminate\Support\Facades\DB::table('IN_0150')
                        ->where(\Illuminate\Support\Facades\DB::raw("TRIM(TopicNo)"), $topicNo)
                        ->first();
                } catch (\Throwable $e) {}
            }
            if (!$topicData && $training instanceof \App\Models\LocalTraining && $training->TName) {
                $topicData = \Illuminate\Support\Facades\DB::table('IN_0150')->where('Topic', trim($training->TName))->first();
            }

            if ($topicData) {
                $evaOJob = trim((string)($topicData->Eva_OJob ?? ''));
                $cat = strtoupper(trim((string)($topicData->Category ?? '')));
                if ($evaOJob === '1' || $evaOJob === 'Y' || $evaOJob === 'Yes' || $cat === 'OJT') {
                    $isOjtEnabled = true;
                }
            }
        }

        // 4. Semak IN_0150H / pemetaan OJT
        if (!$isOjtEnabled) {
            try {
                $isOjtEnabled = \Illuminate\Support\Facades\DB::connection('sqlsrv')->table('IN_0150H')
                    ->where('TopicNo', 'like', "%{$topicNo}%")
                    ->orWhere('OJTCodeNo', 'like', "%{$topicNo}%")
                    ->exists();
            } catch (\Throwable $e) {}
            if (!$isOjtEnabled) {
                try {
                    $isOjtEnabled = \Illuminate\Support\Facades\DB::table('IN_0150H')
                        ->where('TopicNo', 'like', "%{$topicNo}%")
                        ->orWhere('OJTCodeNo', 'like', "%{$topicNo}%")
                        ->exists();
                } catch (\Throwable $e) {}
            }
        }

        // 5. Semak tms_topics / IN_0150A kategori OJT, atau rujukan dari HG03 (OJT Criteria setup)
        if (!$isOjtEnabled) {
            $requestedTab = strtolower(trim((string)$request->query('tab', '')));
            if ($ref === 'hg03' && ($requestedTab === 'checklist' || $requestedTab === 'ojt')) {
                $isOjtEnabled = true;
            } elseif ($checklistTemplates && count($checklistTemplates) > 0) {
                $isOjtEnabled = true;
            } else {
                try {
                    $isOjtCat = \Illuminate\Support\Facades\DB::table('tms_topics')
                        ->where('topic_no', $topicNo)
                        ->where('category', 'OJT')
                        ->exists();
                    if ($isOjtCat) $isOjtEnabled = true;
                } catch (\Throwable $e) {}
            }
        }

        // Sokong susun atur alternatif melalui ?layout=v1/v2/v3 (v3 adalah lalai)
        $layout = $request->query('layout', 'v3');
        $viewName = match($layout) {
            'v1'    => 'training.setup',
            'v2'    => 'training.setup_v2',
            default => 'training.setup_v3',
        };

        return view($viewName, compact('trs', 'training', 'handouts', 'quiz', 'checklistTemplates', 'quizUrl', 'backUrl', 'backLabel', 'isOjtEnabled', 'availableTopics', 'sessions'));
    }

    /**
     * Muat Naik Fail Nota Edaran Latihan
     */
    public function uploadHandout(Request $request, $trs)
    {
        $trs = trim($trs);
        $training = $this->getTrainingOrTopic($trs);

        $request->validate([
            'handout_file' => 'required|file|max:51200', // max 50MB
        ]);

        if ($request->hasFile('handout_file')) {
            $file = $request->file('handout_file');
            $originalName = $file->getClientOriginalName();
            $mimeType = $file->getClientMimeType();
            $fileSize = $file->getSize();

            $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
            $filePath = $file->storeAs("handouts/{$trs}", $fileName, 'public');

            $handout = TrainingHandout::create([
                'trs' => $trs,
                'file_name' => $fileName,
                'original_name' => $originalName,
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'mime_type' => $mimeType,
                'uploaded_by' => auth()->user()->EmpNo ?? 'SYSTEM',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Handout uploaded successfully!',
                'handout' => $handout,
                'size_formatted' => $handout->formatted_size,
            ]);
        }

        return response()->json(['success' => false, 'message' => 'No file was uploaded.'], 400);
    }

    /**
     * Padam Fail Nota Edaran Latihan
     */
    public function deleteHandout($id)
    {
        $handout = TrainingHandout::findOrFail($id);

        if (Storage::disk('public')->exists($handout->file_path)) {
            Storage::disk('public')->delete($handout->file_path);
        }

        $handout->delete();

        return response()->json([
            'success' => true,
            'message' => 'Handout deleted successfully.'
        ]);
    }

    /**
     * Muat Turun Nota Edaran Latihan
     */
    public function downloadHandout($id)
    {
        $handout = TrainingHandout::findOrFail($id);

        if (!Storage::disk('public')->exists($handout->file_path)) {
            return abort(404, 'File not found on storage.');
        }

        return Storage::disk('public')->download($handout->file_path, $handout->original_name);
    }

    /**
     * Simpan Item Templat Senarai Semak Pemerhatian OJT
     */
    public function saveChecklist(Request $request, $trs)
    {
        $trs = trim($trs);
        $training = $this->getTrainingOrTopic($trs);

        $request->validate([
            'checklist' => 'required|array|min:1',
            'checklist.*.task_description' => 'required|string|max:500',
            'checklist.*.criteria' => 'nullable|string|max:500',
        ]);

        OjtChecklistTemplate::where('trs', $trs)->delete();

        $savedItems = [];
        foreach ($request->input('checklist') as $idx => $item) {
            $row = [
                'trs' => $trs,
                'sort_order' => $idx + 1,
                'task_description' => trim($item['task_description']),
                'criteria' => !empty($item['criteria']) ? trim($item['criteria']) : null,
            ];
            OjtChecklistTemplate::create($row);
            $savedItems[] = $row;
        }

        // NOTA: Tiada lagi penolakan templat senarai semak ke AINEdu portal.
        // Route REST 'wp-json/scwp/v1/observation/sync-template' tidak wujud pada plugin scwp (404
        // rest_no_route), jadi penyelarasan dilakukan terus melalui pangkalan data (lihat AutoSyncMirrorService).

        return response()->json([
            'success' => true,
            'message' => 'OJT Observation Checklist saved successfully!'
        ]);
    }
}
