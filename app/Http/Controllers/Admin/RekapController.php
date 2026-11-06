<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Rekap;
use App\Support\Csv;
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

    public function ekspor(Request $request, Rekap $rekap): StreamedResponse
    {
        $bulan = $this->bulan($request);

        return Csv::unduh("rekap-{$bulan}.csv",
            ['NIK', 'Nama', 'Departemen', 'Hari Hadir', 'Hari Terlambat', 'Jam Lembur', 'Hari Izin', 'Hari Sakit', 'Hari Cuti'],
            $rekap->bulan($bulan, $request->user())->map(fn (array $b) => array_values($b)));
    }

    private function bulan(Request $request): string
    {
        return preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');
    }
}
