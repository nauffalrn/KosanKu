<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua halaman.
 */
class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Situs lain tidak bisa menampilkan aplikasi ini di dalam iframe (clickjacking).
        $response->headers->set('X-Frame-Options', 'DENY');
        // Browser tidak menebak jenis file, jadi file unggahan tidak bisa dijalankan sebagai halaman.
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
