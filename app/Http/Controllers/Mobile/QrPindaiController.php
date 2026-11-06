<?php

namespace App\Http\Controllers\Mobile;

use App\Enums\JenisPresensi;
use App\Http\Controllers\Controller;
use App\Models\QrDinas;
use App\Services\QrDinasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QrPindaiController extends Controller
{
    public function pindai(Request $request): View
    {
        return view('mobile.qr.pindai', ['jenis' => $this->jenis($request)]);
    }

    public function periksa(Request $request, QrDinasService $layanan): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);
        $hasil = $layanan->periksa($data['token'], $request->user());
        $jenis = $this->jenis($request)->value;

        if (! $hasil['valid']) {
            $request->session()->forget('qr_dinas_id');

            return response()->json(['valid' => false, 'penyebab' => $hasil['penyebab'],
                'tautan' => route('m.qr.tidak-valid', ['penyebab' => $hasil['penyebab'], 'jenis' => $jenis], false)]);
        }

        // Token tidak dibawa ke URL: QR yang sudah diperiksa diingat di sesi sampai presensi selesai.
        $request->session()->put('qr_dinas_id', $hasil['qr']->getKey());

        return response()->json(['valid' => true, 'tautan' => route('m.qr.valid', ['jenis' => $jenis], false)]);
    }

    public function valid(Request $request): View|RedirectResponse
    {
        $qr = QrDinas::with('pembuat', 'karyawan')->find($request->session()->get('qr_dinas_id'));

        return $qr
            ? view('mobile.qr.valid', ['qr' => $qr, 'jenis' => $this->jenis($request)])
            : redirect()->route('m.qr.pindai');
    }

    public function tidakValid(Request $request): View
    {
        $penyebab = match ($request->query('penyebab')) {
            QrDinasService::MILIK_LAIN => 'QR ini dibuat untuk karyawan lain.',
            QrDinasService::LUAR_PERIODE => 'QR berada di luar periode dinas.',
            QrDinasService::DICABUT => 'QR telah dicabut oleh atasan.',
            default => 'QR tidak dikenali oleh sistem.',
        };

        return view('mobile.qr.tidak-valid', ['penyebab' => $penyebab, 'jenis' => $this->jenis($request)]);
    }

    private function jenis(Request $request): JenisPresensi
    {
        return JenisPresensi::tryFrom((string) $request->input('jenis')) ?? JenisPresensi::Masuk;
    }
}
