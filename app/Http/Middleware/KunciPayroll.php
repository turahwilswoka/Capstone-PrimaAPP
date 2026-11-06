<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KunciPayroll
{
    public function handle(Request $request, Closure $next): Response
    {
        $kunci = (string) config('presensi.payroll_api_key');
        $dikirim = (string) $request->header('X-API-Key');

        if ($kunci === '' || ! hash_equals($kunci, $dikirim)) {
            return response()->json(['pesan' => 'Kunci API tidak valid.'], 401);
        }

        return $next($request);
    }
}
