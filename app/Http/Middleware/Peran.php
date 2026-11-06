<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Peran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $pengguna = $request->user();

        // Akun yang dinonaktifkan HR keluar pada request berikutnya, bukan menunggu sesi habis.
        if (! $pengguna->aktif) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['login' => 'Akun Anda dinonaktifkan.']);
        }

        abort_if($peran && ! in_array($pengguna->peran->value, $peran, true), 403);

        return $next($request);
    }
}
