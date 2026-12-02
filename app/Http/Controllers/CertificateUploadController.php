<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Models\Tms\UserTraining;
use App\Models\LocalParticipant;

/**
 * CertificateUploadController
 *
 * Mengendalikan muat naik sijil latihan luar untuk sesi EXTERNAL_THIRD_PARTY dan
 * EXTERNAL_GENERAL. Sijil disimpan dalam cakera 'public' di bawah
 * certificates/{emp_no}/{trs}/ dan dipautkan ke rekod tms_user_trainings.
 *
 * Turut menyegerakkan status muat naik ke HR_0027 melalui model/observer UserTraining.
 *
 * Laluan:
 *   POST   /tms/certificates/{user_training_id}/upload
 *   DELETE /tms/certificates/{user_training_id}
 *   GET    /tms/certificates/{user_training_id}/download
 *   GET    /api/v1/certificates/{user_training_id}/status
 */
class CertificateUploadController extends Controller
{
    private const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/gif',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    private const MAX_SIZE_MB = 20;

    /**
     * Muat naik fail sijil untuk rekod UserTraining.
     */
    public function upload(Request $request, int $userTrainingId): JsonResponse
    {
        $ut = UserTraining::with('session.module')->findOrFail($userTrainingId);

        $this->authoriseUpload($ut);

        $request->validate([
            'certificate' => [
                'required',
                'file',
                'max:' . (self::MAX_SIZE_MB * 1024),
                'mimes:pdf,jpg,jpeg,png,gif,doc,docx',
            ],
        ]);

        // Padam sijil lama jika wujud
        if ($ut->certificate_url) {
            $this->deleteFile($ut->certificate_url);
        }

        $file         = $request->file('certificate');
        $originalName = $file->getClientOriginalName();
        $safeEmpNo    = preg_replace('/[^A-Za-z0-9]/', '_', $ut->emp_no);
        $safeTrs      = preg_replace('/[^A-Za-z0-9]/', '_', $ut->legacy_trs ?? 'no_trs');
        $fileName     = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $storagePath  = "certificates/{$safeEmpNo}/{$safeTrs}/{$fileName}";

        $path = $file->storeAs(
            "certificates/{$safeEmpNo}/{$safeTrs}",
            $fileName,
            'public'
        );

        $ut->update([
            'certificate_url'           => $path,
            'certificate_original_name' => $originalName,
            'certificate_uploaded_at'   => now(),
            'is_verified'               => false, // Tetapkan semula pengesahan bagi muat naik baru
            'verification_status'       => 'PENDING_REVIEW',
        ]);

        // Segerak ke HR_0027 (observer akan dicetuskan, tetapi tolak juga secara langsung untuk kebolehpercayaan)
        try {
            if ($ut->legacy_trs) {
                LocalParticipant::where('TRS', $ut->legacy_trs)
                    ->where('EmpNo', $ut->emp_no)
                    ->update([
                        'cert_uploaded'  => 1,
                        'cert_filename'  => $originalName,
                        'cert_upload_at' => now(),
                        'Status'         => 'P', // Menunggu pengesahan
                    ]);
            }
        } catch (\Exception $e) {
            Log::warning("[CERT] HR_0027 sync failed for EmpNo={$ut->emp_no}: " . $e->getMessage());
        }

        Log::info("[CERT] Certificate uploaded: user_training_id={$userTrainingId}, file={$originalName}, by=" . auth()->user()?->EmpNo);

        return response()->json([
            'success'          => true,
            'message'          => 'Certificate uploaded successfully.',
            'certificate_url'  => Storage::disk('public')->url($path),
            'original_name'    => $originalName,
            'uploaded_at'      => now()->format('d M Y, H:i'),
            'size_kb'          => round($file->getSize() / 1024, 1),
        ]);
    }

    /**
     * Padam sijil (admin / pemuat naik sahaja).
     */
    public function delete(int $userTrainingId): JsonResponse
    {
        $ut = UserTraining::findOrFail($userTrainingId);

        $this->authoriseUpload($ut);

        if (!$ut->certificate_url) {
            return response()->json(['success' => false, 'message' => 'No certificate on record.'], 404);
        }

        $this->deleteFile($ut->certificate_url);

        $ut->update([
            'certificate_url'           => null,
            'certificate_original_name' => null,
            'certificate_uploaded_at'   => null,
            'verification_status'       => null,
            'is_verified'               => false,
        ]);

        Log::info("[CERT] Certificate deleted: user_training_id={$userTrainingId}, by=" . auth()->user()?->EmpNo);

        return response()->json(['success' => true, 'message' => 'Certificate removed.']);
    }

    /**
     * Muat turun/lihat sijil (pengguna disahkan sahaja).
     */
    public function download(int $userTrainingId)
    {
        $ut = UserTraining::findOrFail($userTrainingId);

        if (!$ut->certificate_url || !Storage::disk('public')->exists($ut->certificate_url)) {
            abort(404, 'Certificate file not found.');
        }

        return Storage::disk('public')->download(
            $ut->certificate_url,
            $ut->certificate_original_name ?? 'certificate.pdf'
        );
    }

    /**
     * Dapatkan status sijil bagi latihan pengguna (digunakan oleh UI pengesahan).
     */
    public function status(int $userTrainingId): JsonResponse
    {
        $ut = UserTraining::findOrFail($userTrainingId);

        return response()->json([
            'success'              => true,
            'has_certificate'      => !is_null($ut->certificate_url),
            'original_name'        => $ut->certificate_original_name,
            'uploaded_at'          => $ut->certificate_uploaded_at?->format('d M Y, H:i'),
            'is_verified'          => $ut->is_verified,
            'verification_status'  => $ut->verification_status,
            'verified_by'          => $ut->verified_by,
            'verified_at'          => $ut->verified_at?->format('d M Y, H:i'),
            'download_url'         => $ut->certificate_url
                ? route('tms.certificates.download', $userTrainingId)
                : null,
        ]);
    }

    /**
     * Tandakan sijil sebagai disahkan (admin TnD sahaja).
     */
    public function verify(Request $request, int $userTrainingId): JsonResponse
    {
        $ut = UserTraining::findOrFail($userTrainingId);

        if (!$ut->certificate_url) {
            return response()->json(['success' => false, 'message' => 'No certificate to verify.'], 422);
        }

        $validated = $request->validate([
            'verification_remarks' => 'nullable|string|max:500',
        ]);

        $empNo = auth()->user()->EmpNo;

        $ut->update([
            'is_verified'          => true,
            'verified_by'          => $empNo,
            'verified_at'          => now(),
            'verification_status'  => 'VERIFIED',
            'verification_remarks' => $validated['verification_remarks'] ?? null,
            'overall_status'       => 'PASSED',
            'completion_date'      => $ut->completion_date ?? now(),
        ]);

        Log::info("[CERT] Certificate verified: user_training_id={$userTrainingId}, by={$empNo}");

        return response()->json([
            'success'   => true,
            'message'   => 'Certificate verified. Training record marked as PASSED.',
            'is_verified' => true,
            'verified_by' => $empNo,
            'verified_at' => now()->format('d M Y, H:i'),
        ]);
    }

    // ── Fungsi Pembantu ──────────────────────────────────────────────────────────────

    private function authoriseUpload(UserTraining $ut): void
    {
        $user = auth()->user();

        if (!in_array($user->level, ['02', '03', '04'], true)) {
            abort(403, 'You are not authorised to upload a certificate.');
        }

        // Pemilik boleh memuat naik sijil mereka sendiri
        if ($user->EmpNo === $ut->emp_no) return;

        // Admin TnD / Tahap 04 boleh memuat naik untuk sesiapa sahaja
        if ($user->hasPermissionLevel('03')) return;

        abort(403, 'You are not authorised to upload a certificate for this record.');
    }

    private function deleteFile(string $path): void
    {
        try {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        } catch (\Exception $e) {
            Log::warning("[CERT] File delete failed for path={$path}: " . $e->getMessage());
        }
    }
}
