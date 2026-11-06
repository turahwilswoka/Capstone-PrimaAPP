<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RiwayatController extends Controller
{
    public function __invoke(Request $request): View
    {
        $bulan = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('bulan')) ? $request->query('bulan') : now()->format('Y-m');
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();

        $hari = Presensi::query()->where('id_karyawan', $request->user()->getKey())
            ->whereDate('tanggal', '>=', $awal->toDateString())
            ->whereDate('tanggal', '<=', $awal->copy()->endOfMonth()->toDateString())
            ->orderByDesc('tanggal')->get()
            ->groupBy(fn (Presensi $p) => $p->tanggal->toDateString());

        return view('mobile.riwayat', compact('hari', 'bulan', 'awal'));
    }
}
