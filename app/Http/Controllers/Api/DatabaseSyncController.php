<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AutoSyncMirrorService;
use App\Models\AuditTrail;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DatabaseSyncController extends Controller
{
    /**
     * Dapatkan manifes semua jadual cermin untuk diselaraskan dan maklumat persekitaran pangkalan data.
     */
    public function manifest(Request $request)
    {
        $dbInfo = AutoSyncMirrorService::getDatabaseSourceInfo();
        $manifest = AutoSyncMirrorService::getTableManifest();
        $isReachable = AutoSyncMirrorService::isSqlsrvReachable();

        return response()->json([
            'success' => true,
            'db_info' => $dbInfo,
            'is_reachable' => $isReachable,
            'manifest' => $manifest,
            'total_tables' => count($manifest),
        ]);
    }

    /**
     * Selaraskan satu jadual mengikut kunci.
     */
    public function syncTable(Request $request, string $key)
    {
        $result = AutoSyncMirrorService::syncSingleTable($key);
        return response()->json($result);
    }

    /**
     * Muktamadkan proses penyelarasan, kemas kini sesi, dan tulis log audit.
     */
    public function complete(Request $request)
    {
        session(['database_synchronized_at' => Carbon::now()->toIso8601String()]);
        session()->forget('needs_post_login_sync');

        $user = Auth::user();
        if ($user) {
            $totalSynced = $request->input('total_synced_tables', 0);
            $totalRecords = $request->input('total_synced_records', 0);
            $totalTimeMs = $request->input('total_time_ms', 0);
            $isOffline = (bool)$request->input('is_offline', false);

            $modeText = $isOffline ? 'LOCAL MIRROR VERIFIED' : 'SOURCE OF TRUTH SYNC';

            AuditTrail::create([
                'USER_ID' => $user->EmpNo,
                'USER_NAME' => $user->EmpName ?? $user->EmpNo,
                'ACTION_TYPE' => 'DATABASE_SYNC',
                'PAGE_NAME' => 'Login Sync Process',
                'DESCRIPTION' => "Database Mirror Sync Completed ({$modeText}): {$totalSynced} tables ({$totalRecords} records) in {$totalTimeMs}ms",
                'IP_ADDRESS' => $request->ip(),
                'ADDDATE' => Carbon::now()->format('Y-m-d'),
                'ADDTIME' => Carbon::now()->format('H:i:s'),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Database synchronization complete.',
            'redirect_url' => route('dashboard')
        ]);
    }
}
