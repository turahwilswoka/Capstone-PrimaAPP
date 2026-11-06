<?php

namespace App\Http\Controllers\Mobile;

use App\Enums\JenisPresensi;
use App\Exceptions\PresensiDitolak;
use App\Http\Controllers\Controller;
use App\Http\Requests\KirimPresensiRequest;
use App\Models\LokasiKerja;
use App\Models\Presensi;
use App\Models\QrDinas;
use App\Services\Geofence;
use App\Services\PresensiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public function index(Request $request): View
    {
        $hariIni = Presensi::query()->where('id_karyawan', $request->user()->getKey())
            ->whereDate('tanggal', today())->get()->keyBy(fn (Presensi $p) => $p->jenis->value);

        return view('mobile.presensi.index', [
            'masuk' => $hariIni->get('masuk'),
            'pulang' => $hariIni->get('pulang'),
            'lokasi' => LokasiKerja::query()->aktif()->orderBy('id_lokasi')->first(),
        ]);
    }

    public function cekLokasi(Request $request, Geofence $geofence): JsonResponse
    {
        $data = $request->validate(['lat' => ['required', 'numeric', 'between:-90,90'], 'lng' => ['required', 'numeric', 'between:-180,180']]);
        $hasil = $geofence->terdekat((float) $data['lat'], (float) $data['lng']);

        return response()->json($hasil ? [
            'sah' => $hasil['sah'],
            'lokasi' => $hasil['lokasi']->nama,
            'radius' => $hasil['lokasi']->radius_m,
            'jarak' => (int) round($hasil['jarak']),
        ] : ['sah' => false, 'lokasi' => null, 'radius' => null, 'jarak' => null]);
    }

    public function scan(Request $request): View
    {
        $jenis = JenisPresensi::tryFrom((string) $request->query('jenis')) ?? JenisPresensi::Masuk;
        $qr = $request->query('mode') === 'dinas' ? $this->qrSesi($request) : null;
        abort_if($request->query('mode') === 'dinas' && ! $qr, 403);

        return view('mobile.presensi.scan', ['jenis' => $jenis, 'qr' => $qr]);
    }

    public function kirim(KirimPresensiRequest $request, PresensiService $layanan): JsonResponse
    {
        $jenis = JenisPresensi::from($request->input('jenis'));

        try {
            $presensi = $this->catat($request, $layanan, $jenis);
        } catch (PresensiDitolak $e) {
            $request->session()->flash('presensi_gagal', ['judul' => $e->judul, 'alasan' => $e->getMessage(), 'langkah' => $e->langkah]);

            return response()->json(['ok' => false, 'kode' => $e->kode, 'alasan' => $e->getMessage(), 'tautan' => route('m.presensi.gagal', ['jenis' => $jenis->value], false)]);
        }

        $request->session()->forget('qr_dinas_id');

        return response()->json(['ok' => true, 'tautan' => route('m.presensi.hasil', $presensi, false)]);
    }

    public function hasil(Request $request, Presensi $presensi): View
    {
        abort_unless($presensi->id_karyawan === $request->user()->getKey(), 403);

        return view('mobile.presensi.hasil', ['presensi' => $presensi->load('karyawan', 'lokasi', 'qr')]);
    }

    public function gagal(Request $request): View
    {
        return view('mobile.presensi.gagal', [
            'gagal' => $request->session()->get('presensi_gagal', ['judul' => 'Presensi gagal', 'alasan' => 'Presensi belum tercatat.', 'langkah' => PresensiDitolak::wajahGagal()->langkah]),
            'jenis' => JenisPresensi::tryFrom((string) $request->query('jenis')) ?? JenisPresensi::Masuk,
        ]);
    }

    private function catat(KirimPresensiRequest $request, PresensiService $layanan, JenisPresensi $jenis): Presensi
    {
        if ($request->input('mode') === 'dinas') {
            $qr = $this->qrSesi($request) ?? throw PresensiDitolak::qrTidakBerlaku();

            return $layanan->catatDinas($request->user(), $jenis, $qr, $request->file('foto'));
        }

        return $layanan->catatGps($request->user(), $jenis, (float) $request->input('lat'), (float) $request->input('lng'), $request->file('foto'));
    }

    private function qrSesi(Request $request): ?QrDinas
    {
        return QrDinas::find($request->session()->get('qr_dinas_id'));
    }
}
