<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Kendalikan permintaan masuk dan lampirkan pengepala (header) keselamatan perusahaan.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Pengepala Keselamatan Perusahaan Standard untuk Kepercayaan Mudah Alih & Pematuhan SSL
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Jika permintaan adalah selamat atau melalui HTTPS Cloudflare, kuat kuasakan pengepala HSTS
        if ($request->isSecure() || $request->header('X-Forwarded-Proto') === 'https' || $request->header('CF-Visitor')) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }
}
