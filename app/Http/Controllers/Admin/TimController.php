<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tim = $request->user()->bawahan()->aktif()->orderBy('nama')->get();

        $hariIni = Presensi::query()->whereIn('id_karyawan', $tim->modelKeys())->whereDate('tanggal', today())
            ->get()->groupBy('id_karyawan');

        return view('admin.tim', compact('tim', 'hariIni'));
    }
}
