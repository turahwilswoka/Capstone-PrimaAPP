<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\Presensi;
use App\Models\QrDinas;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $id = $request->user()->getKey();

        $presensi = Presensi::query()->where('id_karyawan', $id)->whereDate('tanggal', today())->get()
            ->keyBy(fn (Presensi $p) => $p->jenis->value);

        $status = PengajuanLembur::query()->where('id_karyawan', $id)->pluck('status')
            ->concat(PengajuanIzin::query()->where('id_karyawan', $id)->pluck('status'));

        return view('mobile.beranda', [
            'masuk' => $presensi->get('masuk'),
            'pulang' => $presensi->get('pulang'),
            'ringkas' => $this->ringkas($status),
            'qrTersedia' => QrDinas::query()->where('id_karyawan', $id)->where('status', 'aktif')
                ->whereNotNull('token_terenkripsi')->whereDate('berlaku_sampai', '>=', today()->toDateString())->count(),
        ]);
    }

    private function ringkas(Collection $status): array
    {
        return [
            'menunggu' => $status->filter->menunggu()->count(),
            'disetujui' => $status->where('value', 'disetujui')->count(),
            'ditolak' => $status->where('value', 'ditolak')->count(),
        ];
    }
}
