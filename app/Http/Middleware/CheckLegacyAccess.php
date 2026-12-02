<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\ProgramPermission;
use Illuminate\Support\Facades\Auth;

class CheckLegacyAccess
{
    /**
     * Kendalikan permintaan masuk.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $progId
     * @param  string[]  ...$allowedLevels
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, string $progId, ...$allowedLevels): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Punca Kebenaran: Tahap akses diperoleh semata-mata daripada jadual legasi SY_0055N bagi Program ID TEVAL
        $userLevel = $user->level; // Rentetan tahap dengan format padding '01'-'05'
        $numericLevel = (int)$userLevel;

        // Tahap 04 memintas semakan (Tahap Tertinggi)
        if ($numericLevel === 4) {
            return $next($request);
        }

        // Normalkan dan ekstrak semua tahap yang dibenarkan yang dihantar ke middleware
        $normalizedAllowed = [];
        foreach ($allowedLevels as $lvl) {
            if (str_contains($lvl, ',')) {
                foreach (explode(',', $lvl) as $subLvl) {
                    $normalizedAllowed[] = str_pad(trim($subLvl), 2, '0', STR_PAD_LEFT);
                }
            } else {
                $normalizedAllowed[] = str_pad(trim($lvl), 2, '0', STR_PAD_LEFT);
            }
        }

        if (!in_array($userLevel, $normalizedAllowed)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthorized legacy access level.'], 403);
            }
            return redirect()->route('dashboard')->with('error', 'You do not have permission to access ' . $progId);
        }

        return $next($request);
    }
}
