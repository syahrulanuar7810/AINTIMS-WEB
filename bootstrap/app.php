<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
        ]);
        $middleware->alias([
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'legacy_access' => \App\Http\Middleware\CheckLegacyAccess::class,
            'verify_external_token' => \App\Http\Middleware\VerifyExternalApiToken::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'api/external/*',
            'api/public/gatekeeper/*',
            'public/quiz/*',
            'public/qr-attendance/*',
            'observation/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api/*')) {
                \Log::error("API Exception caught: " . $e->getMessage(), [
                    'exception' => $e,
                    'url' => $request->fullUrl()
                ]);
                return response()->json([
                    'error' => 'A system error occurred.',
                    'message' => config('app.debug') ? $e->getMessage() : 'Please contact IT support.'
                ], 500);
            }

            // Catch Database/SQL connection issues specifically for the legacy DB
            if ($e instanceof \Illuminate\Database\QueryException || $e instanceof \PDOException) {
                if ($request->isMethod('GET')) {
                    return response()->view('errors.db_error', [
                        'message' => 'Database connection issue. The system might be temporarily unavailable.',
                        'error' => config('app.debug') ? $e->getMessage() : null
                    ], 503);
                }
                return redirect()->back()->with('error', 'Database connection issue. Please try again later.');
            }

            // Handle general fatal errors (Method missing, class missing etc)
            if ($e instanceof \Error || $e instanceof \ErrorException) {
                \Log::critical("CRITICAL SYSTEM ERROR: " . $e->getMessage(), ['exception' => $e]);
                return redirect()->route('dashboard')->with('error', 'A critical system error occurred. Our IT team has been notified.');
            }
            
            return null; // Fallback to default handler for other exceptions
        });
    })->create();
