<?php

use App\Http\Middleware\KunciPayroll;
use App\Http\Middleware\Peran;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['peran' => Peran::class, 'kunci.payroll' => KunciPayroll::class]);
        // Peran diperiksa sebelum model diikat ke rute: peran yang tidak berhak mendapat 403 untuk semua ID,
        // sehingga keberadaan sebuah data tidak dapat ditebak dari perbedaan 403 dan 404.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: Peran::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->isKaryawan() ? route('m.beranda') : route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
