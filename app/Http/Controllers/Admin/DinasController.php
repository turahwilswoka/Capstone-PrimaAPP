<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\MemfilterPengajuan;
use App\Http\Controllers\Controller;
use App\Http\Requests\PutuskanRequest;
use App\Http\Requests\SimpanDinasRequest;
use App\Models\Karyawan;
use App\Models\PengajuanDinas;
use App\Services\AlurPersetujuan;
use App\Services\DinasService;
use App\Services\Linimasa;
use App\Services\NotifikasiService;
use App\Services\QrDinasService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DinasController extends Controller
{
    use MemfilterPengajuan;

    public function __construct(private DinasService $layanan) {}

    public function index(Request $request): View
    {
        $dasar = $this->query($request);

        return view('admin.dinas.index', [
            'jumlah' => $this->jumlahPerStatus($dasar),
            'daftar' => $this->saringStatus($dasar->clone(), $request->query('status'))->with('karyawan', 'pengaju', 'qr')
                ->latest('diajukan_pada')->orderByDesc('no_pengajuan')->paginate(15)->withQueryString(),
            'bisaMengajukan' => $this->pilihanKaryawan($request->user())->isNotEmpty(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.dinas.form', ['dinas' => null, 'pilihan' => $this->pilihanKaryawan($request->user())]);
    }

    public function store(SimpanDinasRequest $request): RedirectResponse
    {
        $dinas = $this->layanan->ajukan($request->user(), $request->validated());

        return redirect()->route('admin.dinas.show', $dinas)->with('toast', $request->user()->isHr()
            ? 'Dinas luar dicatat dan disetujui.'
            : 'Pengajuan dinas luar terkirim ke HR.');
    }

    public function show(Request $request, PengajuanDinas $dinas, Linimasa $linimasa, QrDinasService $qr, NotifikasiService $notifikasi): View
    {
        $this->authorize('lihat', $dinas);
        $notifikasi->tandaiDibacaUntuk($request->user(), $dinas->tautanAdmin());
        $dinas->load('karyawan.atasan', 'pengaju', 'riwayat.pelaku', 'qr.pembuat', 'qr.karyawan', 'qr.dinas');

        $qrAktif = $dinas->qr->first(fn ($q) => $q->status === 'aktif');
        $bolehKelola = $qrAktif && Gate::allows('kelola', $qrAktif);

        return view('admin.dinas.show', [
            'dinas' => $dinas,
            'langkah' => $linimasa->untuk($dinas),
            'qrAktif' => $qrAktif,
            'svg' => $bolehKelola ? $qr->svgUntuk($qrAktif) : null,
            'bolehKelola' => $bolehKelola,
        ]);
    }

    public function edit(Request $request, PengajuanDinas $dinas): View
    {
        $this->authorize('ubah', $dinas);
        $dinas->load('riwayat');

        return view('admin.dinas.form', ['dinas' => $dinas, 'pilihan' => $this->pilihanKaryawan($request->user())]);
    }

    public function update(SimpanDinasRequest $request, PengajuanDinas $dinas): RedirectResponse
    {
        $this->authorize('ubah', $dinas);
        $dinas = $this->layanan->ajukan($request->user(), $request->validated(), $dinas);

        return redirect()->route('admin.dinas.show', $dinas)->with('toast', 'Pengajuan dinas luar dikirim ulang ke HR.');
    }

    public function putuskan(PutuskanRequest $request, PengajuanDinas $dinas, AlurPersetujuan $alur): RedirectResponse
    {
        $this->authorize('putuskan', $dinas);
        $alur->putuskan($dinas, $request->user(), $request->aksi(), $request->input('catatan'));

        return redirect()->route('admin.dinas.show', $dinas)->with('toast', 'Keputusan tersimpan.');
    }

    private function query(Request $request): Builder
    {
        return PengajuanDinas::query()->telahDikirim()->terlihatOleh($request->user())
            ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($w) => $w
                ->where('no_pengajuan', 'like', "%{$kata}%")
                ->orWhere('tujuan', 'like', "%{$kata}%")
                ->orWhereHas('karyawan', fn ($k) => $k->where('nama', 'like', "%{$kata}%")->orWhere('nik', 'like', "%{$kata}%"))));
    }

    /** PIC memilih dari anggota timnya; HR memilih dari PIC. Sama dengan siapa yang boleh diurus pengaju. */
    private function pilihanKaryawan(Karyawan $pengguna)
    {
        return $pengguna->isHr()
            ? Karyawan::query()->aktif()->where('peran', 'pic')->orderBy('nama')->get()
            : $pengguna->bawahan()->aktif()->orderBy('nama')->get();
    }
}
