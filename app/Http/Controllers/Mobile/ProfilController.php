<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\GantiSandiRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function show(Request $request): View
    {
        return view('mobile.profil', ['pengguna' => $request->user()->load('atasan')]);
    }

    public function sandi(GantiSandiRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->input('password')]);

        return back()->with('toast', 'Kata sandi berhasil diganti.');
    }
}
