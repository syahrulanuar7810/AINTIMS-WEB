<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use App\Models\Tms\TrainingModule;
use Illuminate\Support\Facades\Log;

/**
 * TrainingModuleController
 *
 * CRUD khusus pentadbir untuk katalog modul latihan TMS.
 * Menyediakan kedua-dua paparan web dan respons API JSON untuk
 * pemilih modul yang digunakan dalam borang penciptaan sesi latihan.
 */
class TrainingModuleController extends Controller
{
    /**
     * Senaraikan semua modul latihan (JSON untuk pemilih AJAX).
     */
    public function index(Request $request): JsonResponse|View
    {
        $modules = TrainingModule::active()
            ->orderBy('category')
            ->orderBy('sub_type')
            ->orderBy('title')
            ->get(['id', 'code', 'title', 'category', 'sub_type',
                   'passing_score', 'tee_required', 'is_active']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data'    => $modules->map(fn($m) => [
                    'id'              => $m->id,
                    'code'            => $m->code,
                    'title'           => $m->title,
                    'category'        => $m->category,
                    'sub_type'        => $m->sub_type,
                    'sub_type_label'  => $m->sub_type_label,
                    'passing_score'   => $m->passing_score,
                    'tee_required'    => $m->tee_required,
                ]),
            ]);
        }

        return view('tms.modules.index', compact('modules'));
    }

    /**
     * Simpan modul latihan baharu.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code'                => 'required|string|max:30|unique:tms_training_modules,code',
            'title'               => 'required|string|max:200',
            'description'         => 'nullable|string',
            'category'            => 'required|in:INTERNAL,EXTERNAL',
            'sub_type'            => 'required|in:OJT_QUIZ,OJT_OBSERVATION,COMPULSORY_GMP,EXTERNAL_THIRD_PARTY,EXTERNAL_GENERAL',
            'passing_score'       => 'nullable|numeric|min:0|max:100',
            'max_resits'          => 'nullable|integer|min:0|max:10',
            'resit_window_days'   => 'nullable|integer|min:1|max:30',
            'tee_required'        => 'nullable|boolean',
            'tee_due_days'        => 'nullable|integer|min:1|max:365',
            'external_provider_name' => 'nullable|string|max:150',
            'is_active'           => 'nullable|boolean',
        ]);

        // Tetapkan auto tee_required untuk pihak ketiga luaran
        if ($validated['sub_type'] === 'EXTERNAL_THIRD_PARTY') {
            $validated['tee_required'] = true;
        }

        $validated['created_by'] = auth()->user()->EmpNo ?? 'SYSTEM';

        $module = TrainingModule::create($validated);

        Log::info("[TMS] TrainingModule created: {$module->code} by {$validated['created_by']}");

        return response()->json([
            'success' => true,
            'message' => "Module '{$module->title}' created successfully.",
            'data'    => $module,
        ], 201);
    }

    /**
     * Dapatkan satu modul (untuk borang suntingan).
     */
    public function show(int $id): JsonResponse
    {
        $module = TrainingModule::findOrFail($id);
        return response()->json(['success' => true, 'data' => $module]);
    }

    /**
     * Kemas kini modul sedia ada.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $module = TrainingModule::findOrFail($id);

        $validated = $request->validate([
            'code'                => "required|string|max:30|unique:tms_training_modules,code,{$id}",
            'title'               => 'required|string|max:200',
            'description'         => 'nullable|string',
            'category'            => 'required|in:INTERNAL,EXTERNAL',
            'sub_type'            => 'required|in:OJT_QUIZ,OJT_OBSERVATION,COMPULSORY_GMP,EXTERNAL_THIRD_PARTY,EXTERNAL_GENERAL',
            'passing_score'       => 'nullable|numeric|min:0|max:100',
            'max_resits'          => 'nullable|integer|min:0|max:10',
            'resit_window_days'   => 'nullable|integer|min:1|max:30',
            'tee_required'        => 'nullable|boolean',
            'tee_due_days'        => 'nullable|integer|min:1|max:365',
            'external_provider_name' => 'nullable|string|max:150',
            'is_active'           => 'nullable|boolean',
        ]);

        if ($validated['sub_type'] === 'EXTERNAL_THIRD_PARTY') {
            $validated['tee_required'] = true;
        }

        $validated['updated_by'] = auth()->user()->EmpNo ?? 'SYSTEM';
        $module->update($validated);

        return response()->json([
            'success' => true,
            'message' => "Module '{$module->title}' updated successfully.",
            'data'    => $module->fresh(),
        ]);
    }

    /**
     * Padam lembut modul (hanya jika tiada sesi dipautkan).
     */
    public function destroy(int $id): JsonResponse
    {
        $module = TrainingModule::withCount('sessions')->findOrFail($id);

        if ($module->sessions_count > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete: this module has {$module->sessions_count} linked training session(s). Deactivate it instead.",
            ], 422);
        }

        $module->delete();

        return response()->json([
            'success' => true,
            'message' => "Module '{$module->title}' deleted.",
        ]);
    }

    /**
     * Togol status aktif.
     */
    public function toggleActive(int $id): JsonResponse
    {
        $module = TrainingModule::findOrFail($id);
        $module->update(['is_active' => !$module->is_active]);

        $state = $module->is_active ? 'activated' : 'deactivated';
        return response()->json([
            'success'   => true,
            'message'   => "Module '{$module->title}' {$state}.",
            'is_active' => $module->is_active,
        ]);
    }

    /**
     * Dapatkan senarai pilihan sub-jenis untuk menu juntai bawah (digunakan oleh borang sesi latihan).
     */
    public function subTypeOptions(): JsonResponse
    {
        $options = [
            ['value' => 'OJT_QUIZ',             'label' => 'OJT — Quiz Assessment',            'category' => 'INTERNAL'],
            ['value' => 'OJT_OBSERVATION',       'label' => 'OJT — Job Observation',            'category' => 'INTERNAL'],
            ['value' => 'COMPULSORY_GMP',        'label' => 'Compulsory (GMP / Compliance)',    'category' => 'INTERNAL'],
            ['value' => 'EXTERNAL_THIRD_PARTY',  'label' => 'External — Third Party / Seminar', 'category' => 'EXTERNAL'],
            ['value' => 'EXTERNAL_GENERAL',      'label' => 'External — General Workshop',      'category' => 'EXTERNAL'],
        ];
        return response()->json(['success' => true, 'data' => $options]);
    }
}
