<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Models\QrDinas;
use App\Services\QrDinasService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman karyawan yang bersangkutan untuk mengunduh QR dinas luarnya, lalu mengunggahnya saat presensi. */
class QrDinasSayaController extends Controller
{
    public function __invoke(Request $request, QrDinasService $layanan): View
    {
        $kartu = QrDinas::query()->where('id_karyawan', $request->user()->getKey())->with('pembuat')
            ->orderByDesc('berlaku_mulai')->orderByDesc('kode')->get()
            ->map(fn (QrDinas $qr) => [
                'qr' => $qr,
                'status' => $qr->statusTurunan(),
                // QR yang sudah dicabut atau kedaluwarsa tidak ditampilkan sebagai gambar yang bisa diunduh.
                'svg' => $qr->dapatDiunduh() ? $layanan->svgUntuk($qr) : null,
            ]);

        return view('mobile.qr-dinas', ['kartu' => $kartu]);
    }
}
