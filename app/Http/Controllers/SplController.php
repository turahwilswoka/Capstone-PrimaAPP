<?php

namespace App\Http\Controllers;

use App\Models\PengajuanLembur;
use App\Services\Linimasa;
use App\Services\SplPdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SplController extends Controller
{
    public function show(Request $request, PengajuanLembur $lembur, Linimasa $linimasa): View
    {
        $this->muat($lembur);

        return view('spl.show', [
            'lembur' => $lembur,
            'langkah' => $linimasa->untuk($lembur),
            'kembali' => $request->user()->isKaryawan() ? route('m.lembur.show', $lembur) : route('admin.lembur.show', $lembur),
        ]);
    }

    public function pdf(PengajuanLembur $lembur, SplPdf $spl): Response
    {
        $this->muat($lembur);

        return $spl->buat($lembur)->download($spl->namaBerkas($lembur));
    }

    private function muat(PengajuanLembur $lembur): void
    {
        $lembur->load('jadwal', 'lokasi', 'karyawan.atasan', 'riwayat.pelaku');
        $this->authorize('lihatSpl', $lembur);
    }
}
