<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class VerifyExternalApiToken
{
    /**
     * Kendalikan permintaan masuk.
     * Mengesahkan token Bearer atau X-API-Token untuk titik akhir penyepaduan luar (cth. AINEdu).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = config('services.ainedu.token');
        if (!is_string($expectedToken) || trim($expectedToken) === '') {
            Log::error('AINEDU_API_TOKEN is not configured.');

            return response()->json([
                'success' => false,
                'error' => 'Service unavailable',
                'message' => 'API authorization is not configured.',
            ], 503);
        }

        // Ekstrak token daripada pengepala Bearer atau pengepala X-API-Token
        $bearerToken = $request->bearerToken();
        $headerToken = $request->header('X-API-Token');
        $inputToken = $request->input('api_token');

        $providedToken = $bearerToken ?: ($headerToken ?: $inputToken);

        if (!is_string($providedToken) || trim($providedToken) === '' || !hash_equals(trim($expectedToken), trim($providedToken))) {
            return response()->json([
                'success' => false,
                'error'   => 'Unauthorized',
                'message' => 'Invalid or missing API authorization token.'
            ], 401);
        }

        return $next($request);
    }
}
