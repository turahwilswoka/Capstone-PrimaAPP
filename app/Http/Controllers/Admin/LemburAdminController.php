<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\MemfilterPengajuan;
use App\Http\Controllers\Controller;
use App\Http\Requests\PutuskanRequest;
use App\Models\PengajuanLembur;
use App\Services\AlurPersetujuan;
use App\Services\Linimasa;
use App\Services\NotifikasiService;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LemburAdminController extends Controller
{
    use MemfilterPengajuan;

    public function index(Request $request): View
    {
        $dasar = $this->query($request);

        return view('admin.lembur.index', [
            'jumlah' => $this->jumlahPerStatus($dasar),
            'daftar' => $this->saringStatus($dasar->clone(), $request->query('status'))->with('karyawan', 'lokasi', 'jadwal')
                ->latest('diajukan_pada')->orderByDesc('no_pengajuan')->paginate(15)->withQueryString(),
            'departemen' => $this->daftarDepartemen($request),
            'rentang' => $this->rentang($request),
        ]);
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $daftar = $this->saringStatus($this->query($request), $request->query('status'))
            ->with('karyawan', 'lokasi', 'jadwal')->latest('diajukan_pada')->get();

        return Csv::unduh('pengajuan-lembur.csv',
            ['No Pengajuan', 'NIK', 'Nama Karyawan', 'No PO', 'Lokasi Kerja', 'Jenis Hari', 'Tanggal Lembur', 'Jam', 'Diajukan', 'Status', 'Dadakan'],
            $daftar->map(fn (PengajuanLembur $l) => [
                $l->no_pengajuan, $l->karyawan->nik, $l->karyawan->nama, $l->no_po, $l->lokasi->nama, $l->jenis_hari->label(),
                $l->rentangTanggal(), $l->rentangJam(), $l->diajukan_pada?->format('Y-m-d H:i'), $l->status->label(), $l->is_dadakan ? 'Ya' : 'Tidak',
            ]));
    }

    public function show(Request $request, PengajuanLembur $lembur, Linimasa $linimasa, NotifikasiService $notifikasi): View
    {
        $lembur->load('jadwal', 'lokasi', 'karyawan.atasan', 'riwayat.pelaku');
        $this->authorize('lihat', $lembur);
        abort_if($lembur->status->value === 'draf', 404);
        $notifikasi->tandaiDibacaUntuk($request->user(), route('admin.lembur.show', $lembur, false));

        return view('admin.lembur.show', ['lembur' => $lembur, 'langkah' => $linimasa->untuk($lembur)]);
    }

    public function putuskan(PutuskanRequest $request, PengajuanLembur $lembur, AlurPersetujuan $alur): RedirectResponse
    {
        $lembur->load('karyawan');
        $this->authorize('putuskan', $lembur);
        $alur->putuskan($lembur, $request->user(), $request->aksi(), $request->input('catatan'));

        return redirect()->route('admin.lembur.show', $lembur)->with('toast', 'Keputusan tersimpan.');
    }

    private function query(Request $request): Builder
    {
        return $this->filterDasar(PengajuanLembur::query(), $request)
            ->when($request->query('jenis_hari'), fn ($q, $j) => $q->where('jenis_hari', $j))
            ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($w) => $w
                ->where('no_po', 'like', "%{$kata}%")
                ->orWhere('no_pengajuan', 'like', "%{$kata}%")
                ->orWhereHas('karyawan', fn ($k) => $k->where('nama', 'like', "%{$kata}%")->orWhere('nik', 'like', "%{$kata}%"))));
    }
}
