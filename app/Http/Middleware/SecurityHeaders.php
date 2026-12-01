<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Portfolio preview: HANYA halaman depan publik ("/", route 'home') boleh
        // di-embed iframe, HANYA dari fakrul.dev. Semua route lain (login,
        // dashboard, admin, API, dst.) tetap DENY/none - nol risiko clickjacking
        // di luar satu halaman publik ini. Tidak ada wildcard.
        $halamanDepanPublik = $request->routeIs('home');

        if ($halamanDepanPublik) {
            $response->headers->remove('X-Frame-Options');
        } else {
            $response->headers->set('X-Frame-Options', 'DENY');
        }

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net",
            "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net",
            "img-src 'self' data: blob:",
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com",
            $halamanDepanPublik
                ? "frame-ancestors 'self' https://fakrul.dev https://www.fakrul.dev"
                : "frame-ancestors 'none'",
        ]));

        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
