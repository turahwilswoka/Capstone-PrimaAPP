<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardData;
use App\Services\PresensiBulanan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardData $data, PresensiBulanan $bulanan): View
    {
        $periode = $request->query('periode') === 'kemarin' ? 'kemarin' : 'hari_ini';

        return view('admin.dashboard', [
            'periode' => $periode,
            ...$data->untuk($request->user(), $periode),
            'bulanan' => $bulanan->untuk($request->user(), $this->bulan($request)),
        ]);
    }

    /** Bulan yang tidak valid atau di masa depan kembali ke bulan berjalan. */
    private function bulan(Request $request): string
    {
        $bulan = (string) $request->query('bulan');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) && $bulan <= now()->format('Y-m') ? $bulan : now()->format('Y-m');
    }
}
