<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\MemfilterPengajuan;
use App\Http\Controllers\Controller;
use App\Http\Requests\PutuskanRequest;
use App\Models\PengajuanIzin;
use App\Services\AlurPersetujuan;
use App\Services\Linimasa;
use App\Services\NotifikasiService;
use App\Support\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IzinAdminController extends Controller
{
    use MemfilterPengajuan;

    public function index(Request $request): View
    {
        $dasar = $this->query($request);

        return view('admin.izin.index', [
            'jumlah' => $this->jumlahPerStatus($dasar),
            'daftar' => $this->saringStatus($dasar->clone(), $request->query('status'))->with('karyawan')->withCount('bukti')
                ->latest('diajukan_pada')->orderByDesc('no_pengajuan')->paginate(15)->withQueryString(),
            'departemen' => $this->daftarDepartemen($request),
            'rentang' => $this->rentang($request),
        ]);
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $daftar = $this->saringStatus($this->query($request), $request->query('status'))
            ->with('karyawan')->withCount('bukti')->latest('diajukan_pada')->get();

        return Csv::unduh('pengajuan-izin-cuti.csv',
            ['No Pengajuan', 'NIK', 'Nama Karyawan', 'Jenis', 'Periode', 'Jumlah Hari', 'Bukti', 'Diajukan', 'Status'],
            $daftar->map(fn (PengajuanIzin $i) => [
                $i->no_pengajuan, $i->karyawan->nik, $i->karyawan->nama, $i->jenis->label(), $i->rentangTanggal(),
                $i->jumlahHari(), $i->bukti_count, $i->diajukan_pada?->format('Y-m-d H:i'), $i->status->label(),
            ]));
    }

    public function show(Request $request, PengajuanIzin $izin, Linimasa $linimasa, NotifikasiService $notifikasi): View
    {
        $izin->load('bukti', 'karyawan.atasan', 'riwayat.pelaku');
        $this->authorize('lihat', $izin);
        abort_if($izin->status->value === 'draf', 404);
        $notifikasi->tandaiDibacaUntuk($request->user(), route('admin.izin.show', $izin, false));

        return view('admin.izin.show', ['izin' => $izin, 'langkah' => $linimasa->untuk($izin)]);
    }

    public function putuskan(PutuskanRequest $request, PengajuanIzin $izin, AlurPersetujuan $alur): RedirectResponse
    {
        $izin->load('karyawan');
        $this->authorize('putuskan', $izin);
        $alur->putuskan($izin, $request->user(), $request->aksi(), $request->input('catatan'));

        return redirect()->route('admin.izin.show', $izin)->with('toast', 'Keputusan tersimpan.');
    }

    private function query(Request $request): Builder
    {
        return $this->filterDasar(PengajuanIzin::query(), $request)
            ->when($request->query('jenis'), fn ($q, $j) => $q->where('jenis', $j))
            ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($w) => $w
                ->where('no_pengajuan', 'like', "%{$kata}%")
                ->orWhereHas('karyawan', fn ($k) => $k->where('nama', 'like', "%{$kata}%")->orWhere('nik', 'like', "%{$kata}%"))));
    }
}
