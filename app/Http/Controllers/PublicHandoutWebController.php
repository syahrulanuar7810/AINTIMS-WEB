<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\LocalTraining;
use App\Models\TrainingHandout;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PublicHandoutWebController extends Controller
{
    /**
     * Paparkan Halaman Portal Bahan Edaran Latihan QR Awam
     */
    public function index(Request $request)
    {
        $trs = trim($request->query('trs', ''));
        $training = null;
        $handouts = collect();
        $errorMessage = '';

        if (!empty($trs)) {
            $training = LocalTraining::where(DB::raw('TRIM(TRS)'), $trs)->orWhere('TRS', $trs)->first();
            if (!$training) {
                try {
                    $rawSrv = DB::connection('sqlsrv')->table('HR_0026')
                        ->where(DB::raw('TRIM(TRS)'), $trs)
                        ->orWhere('TRS', $trs)
                        ->first();
                    if ($rawSrv) {
                        $training = LocalTraining::create((array)$rawSrv);
                    }
                } catch (\Exception $ex) {}
            }

            if ($training) {
                // Dapatkan bahan edaran yang dimuat naik terus untuk TRS ini
                $handouts = TrainingHandout::where('trs', $trs)->get();

                // Jika tiada bahan edaran TRS terus, cari mengikut TopicNo induk atau OJTNo
                if ($handouts->isEmpty() && $training->OJTNo) {
                    $topicNo = null;
                    if ($training->TName) {
                        $mapping = DB::table('IN_0150A as a')
                            ->leftJoin('IN_0150H as h', 'a.TopicNo', '=', 'h.TopicNo')
                            ->where('h.OJTCodeNo', trim($training->OJTNo))
                            ->where(DB::raw('TRIM(a.Topic)'), trim($training->TName))
                            ->select('a.TopicNo')
                            ->first();
                        if ($mapping) {
                            $topicNo = trim($mapping->TopicNo);
                        }
                    }

                    if (!$topicNo) {
                        $mapping = DB::table('IN_0150H')->where('OJTCodeNo', trim($training->OJTNo))->first();
                        if ($mapping) {
                            $topicNo = trim($mapping->TopicNo);
                        }
                    }

                    if ($topicNo) {
                        $handouts = TrainingHandout::where('trs', $topicNo)->get();
                    }
                }
            } else {
                $errorMessage = "Training session '{$trs}' was not found in the system.";
            }
        } else {
            $errorMessage = "Missing Training Session parameter (TRS). Please scan a valid Handout QR Code.";
        }

        return view('public.qr_handout', compact('trs', 'training', 'handouts', 'errorMessage'));
    }

    /**
     * Muat Turun Fail Bahan Edaran
     */
    public function download($id)
    {
        $handout = TrainingHandout::find($id);

        if (!$handout) {
            abort(404, 'Training Handout file not found.');
        }

        $filePath = $handout->file_path;

        // 1. Semak cakera storage/app
        if (Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->download($filePath, $handout->original_name);
        }

        if (Storage::exists($filePath)) {
            return Storage::download($filePath, $handout->original_name);
        }

        // 2. Semak laluan fail penuh pada sistem fail tempatan
        $fullPath = storage_path('app/' . $filePath);
        if (file_exists($fullPath)) {
            return response()->download($fullPath, $handout->original_name);
        }

        $publicPath = public_path($filePath);
        if (file_exists($publicPath)) {
            return response()->download($publicPath, $handout->original_name);
        }

        abort(404, 'Handout attachment file does not exist on server disk.');
    }

    /**
     * Jana Kod QR Bahan Edaran Awam
     */
    public function qrCode(Request $request, $trs)
    {
        $trs = trim($trs);
        $baseUrl = config('app.public_portal_url', url('/'));
        $baseUrl = rtrim($baseUrl, '/');
        $handoutUrl = $baseUrl . '/public/handout?trs=' . urlencode($trs);

        if (class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode')) {
            $qrSvg = QrCode::size(250)
                ->margin(1)
                ->color(255, 159, 67) // Kilauan Jingga Cerah (#ff9f43)
                ->backgroundColor(18, 21, 32)
                ->generate($handoutUrl);
            return response($qrSvg)->header('Content-Type', 'image/svg+xml');
        }

        // Kod QR API sandaran
        $fallbackUrl = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($handoutUrl);
        return redirect($fallbackUrl);
    }
}
