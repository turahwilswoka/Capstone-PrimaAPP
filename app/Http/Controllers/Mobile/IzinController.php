<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanIzinRequest;
use App\Models\PengajuanIzin;
use App\Services\IzinService;
use App\Services\Linimasa;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IzinController extends Controller
{
    public function __construct(private IzinService $layanan) {}

    public function index(Request $request): View
    {
        $daftar = PengajuanIzin::query()->where('id_karyawan', $request->user()->getKey())
            ->withCount('bukti')->latest('id_izin')->get();

        return view('mobile.izin.index', compact('daftar'));
    }

    public function create(): View
    {
        return view('mobile.izin.form', ['izin' => null]);
    }

    public function store(SimpanIzinRequest $request): RedirectResponse
    {
        return $this->tulis($request, null);
    }

    public function show(Request $request, PengajuanIzin $izin, Linimasa $linimasa, NotifikasiService $notifikasi): View
    {
        $this->authorize('lihat', $izin);
        $notifikasi->tandaiDibacaUntuk($request->user(), route('m.izin.show', $izin, false));
        $izin->load('bukti', 'karyawan.atasan', 'riwayat.pelaku');

        return view('mobile.izin.show', ['izin' => $izin, 'langkah' => $linimasa->untuk($izin)]);
    }

    public function edit(PengajuanIzin $izin): View
    {
        $this->authorize('ubah', $izin);

        return view('mobile.izin.form', ['izin' => $izin->load('bukti')]);
    }

    public function update(SimpanIzinRequest $request, PengajuanIzin $izin): RedirectResponse
    {
        $this->authorize('ubah', $izin);

        return $this->tulis($request, $izin);
    }

    private function tulis(SimpanIzinRequest $request, ?PengajuanIzin $izin): RedirectResponse
    {
        $data = collect($request->validated())->only('jenis', 'tgl_mulai', 'tgl_selesai', 'alasan')->all();
        $izin = $this->layanan->simpan($request->user(), $data, $request->file('bukti', []), $request->input('hapus_bukti', []), $izin, $request->kirim());

        $pesan = $request->kirim() ? 'Pengajuan terkirim.' : 'Draf tersimpan.';

        return redirect()->route('m.izin.show', $izin)->with('toast', $request->berkasDipotong
            ? $pesan.' Hanya 5 berkas pertama yang diambil.'
            : $pesan);
    }
}
