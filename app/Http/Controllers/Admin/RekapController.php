<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Rekap;
use App\Services\RekapExcel;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    public function index(Request $request, Rekap $rekap): View
    {
        $bulan = $this->bulan($request);

        return view('admin.rekap', ['bulan' => $bulan, 'baris' => $rekap->bulan($bulan, $request->user())]);
    }

    public function ekspor(Request $request, Rekap $rekap, RekapExcel $excel): StreamedResponse
    {
        $bulan = $this->bulan($request);
        $buku = $excel->buat($bulan, $rekap->bulan($bulan, $request->user()), $request->user());

        return response()->streamDownload(function () use ($excel, $buku) {
            $excel->tulis($buku, 'php://output');
            $buku->disconnectWorksheets();
        }, "rekap-{$bulan}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function bulan(Request $request): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');
    }
}
