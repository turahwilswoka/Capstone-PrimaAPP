<?php

namespace App\Http\Controllers\Mobile;

use App\Enums\StatusPengajuan;
use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanDadakanRequest;
use App\Http\Requests\SimpanLemburRequest;
use App\Models\JadwalLembur;
use App\Models\LokasiKerja;
use App\Models\PengajuanLembur;
use App\Services\LemburService;
use App\Services\Linimasa;
use App\Services\NotifikasiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LemburController extends Controller
{
    public function __construct(private LemburService $layanan) {}

    public function index(Request $request): View
    {
        $filter = $request->query('status', 'semua');

        $daftar = PengajuanLembur::query()->where('id_karyawan', $request->user()->getKey())
            ->with('jadwal')
            ->when($filter === 'menunggu', fn ($q) => $q->whereIn('status', [StatusPengajuan::MenungguPic, StatusPengajuan::MenungguHr]))
            ->when($filter === 'disetujui', fn ($q) => $q->where('status', StatusPengajuan::Disetujui))
            ->when($filter === 'ditolak', fn ($q) => $q->where('status', StatusPengajuan::Ditolak))
            ->orderByDesc('no_pengajuan')->get();

        return view('mobile.lembur.index', compact('daftar', 'filter'));
    }

    public function create(): View
    {
        return view('mobile.lembur.form', ['lembur' => null, ...$this->pilihan()]);
    }

    public function store(SimpanLemburRequest $request): RedirectResponse
    {
        $lembur = $this->layanan->simpan($request->user(), $request->validated(), null, $request->kirim());

        return $this->selesai($lembur, $request->kirim());
    }

    public function pratinjau(SimpanLemburRequest $request): View
    {
        return view('mobile.lembur.pratinjau', ['lembur' => $this->draftSementara($request), 'tanpaStatus' => true]);
    }

    public function dadakan(Request $request): View
    {
        return view('mobile.lembur.dadakan', ['lembur' => null, ...$this->pilihan()]);
    }

    public function simpanDadakan(SimpanDadakanRequest $request): RedirectResponse
    {
        return $this->selesai($this->layanan->dadakan($request->user(), $request->validated()), true);
    }

    public function show(Request $request, PengajuanLembur $lembur, Linimasa $linimasa, NotifikasiService $notifikasi): View
    {
        $this->authorize('lihat', $lembur);
        $notifikasi->tandaiDibacaUntuk($request->user(), route('m.lembur.show', $lembur, false));
        $lembur->load('jadwal', 'lokasi', 'karyawan.atasan', 'riwayat.pelaku');

        return view('mobile.lembur.show', ['lembur' => $lembur, 'langkah' => $linimasa->untuk($lembur)]);
    }

    public function edit(PengajuanLembur $lembur): View
    {
        $this->authorize('ubah', $lembur);
        $lembur->load('jadwal');

        return view($lembur->is_dadakan ? 'mobile.lembur.dadakan' : 'mobile.lembur.form', ['lembur' => $lembur, ...$this->pilihan()]);
    }

    public function update(SimpanLemburRequest $request, PengajuanLembur $lembur): RedirectResponse
    {
        $this->authorize('ubah', $lembur);
        $this->layanan->simpan($request->user(), $request->validated(), $lembur, $request->kirim());

        return $this->selesai($lembur, $request->kirim());
    }

    public function perbaruiDadakan(SimpanDadakanRequest $request, PengajuanLembur $lembur): RedirectResponse
    {
        $this->authorize('ubah', $lembur);

        return $this->selesai($this->layanan->dadakan($request->user(), $request->validated(), $lembur), true);
    }

    private function selesai(PengajuanLembur $lembur, bool $kirim): RedirectResponse
    {
        return redirect()->route('m.lembur.show', $lembur)
            ->with('toast', $kirim ? 'Pengajuan lembur terkirim.' : 'Draf lembur tersimpan.');
    }

    private function pilihan(): array
    {
        return ['daftarPo' => config('presensi.daftar_po'), 'daftarLokasi' => LokasiKerja::query()->aktif()->orderBy('id_lokasi')->get()];
    }

    /** Model tak tersimpan agar pratinjau SPL memakai template yang sama dengan surat aslinya. */
    private function draftSementara(SimpanLemburRequest $request): PengajuanLembur
    {
        $data = $request->validated();
        $lembur = new PengajuanLembur(collect($data)->except('jadwal', 'aksi')->all());
        $lembur->setRelation('karyawan', $request->user()->load('atasan'));
        $lembur->setRelation('lokasi', LokasiKerja::findOrFail($data['id_lokasi']));
        $lembur->setRelation('jadwal', collect($data['jadwal'] ?? [])->sortBy('tanggal')->values()
            ->map(fn (array $j) => new JadwalLembur($j)));

        return $lembur;
    }
}
