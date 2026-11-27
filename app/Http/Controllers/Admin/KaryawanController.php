<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKaryawanRequest;
use App\Models\Karyawan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Manajemen akun: hanya HR, dan hanya untuk akun Karyawan dan PIC (akun HR tunggal, tidak dibuat dari aplikasi). */
class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = Karyawan::query()->with('atasan')
            ->withCount(['bawahan as anggota_aktif' => fn ($q) => $q->where('aktif', true)])
            ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$kata}%")->orWhere('nik', 'like', "%{$kata}%")))
            ->orderByDesc('aktif')->orderBy('nama')->paginate(15)->withQueryString();

        return view('admin.karyawan.index', compact('daftar'));
    }

    public function create(): View
    {
        return view('admin.karyawan.form', ['karyawan' => new Karyawan(['aktif' => true]), ...$this->pilihan(new Karyawan)]);
    }

    public function store(SimpanKaryawanRequest $request): RedirectResponse
    {
        [$karyawan, $dipindahkan] = DB::transaction(function () use ($request) {
            $karyawan = Karyawan::create([...$this->atribut($request), 'aktif' => true]);

            return [$karyawan, $this->pindahkanAnggota($karyawan, $request->input('anggota', []))];
        });

        return redirect()->route('admin.karyawan.index')->with('toast', $this->pesan('Akun '.$karyawan->peran->label().' dibuat.', $dipindahkan));
    }

    public function edit(Karyawan $karyawan): View
    {
        return view('admin.karyawan.form', ['karyawan' => $karyawan, ...$this->pilihan($karyawan)]);
    }

    public function update(SimpanKaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $dipindahkan = DB::transaction(function () use ($request, $karyawan) {
            $karyawan->update($this->atribut($request));

            return $this->pindahkanAnggota($karyawan, $request->input('anggota', []));
        });

        return redirect()->route('admin.karyawan.index')->with('toast', $this->pesan('Data karyawan diperbarui.', $dipindahkan));
    }

    public function aturAktif(Request $request, Karyawan $karyawan): RedirectResponse
    {
        abort_if($karyawan->isHr(), 403, 'Akun HR tidak dapat dinonaktifkan.');

        if ($karyawan->aktif && $karyawan->isPic() && $karyawan->bawahan()->aktif()->exists()) {
            return back()->withErrors(['aktif' => "{$karyawan->nama} masih punya anggota tim aktif. Pindahkan anggotanya ke PIC lain lewat Ubah sebelum menonaktifkan."]);
        }

        $karyawan->update(['aktif' => ! $karyawan->aktif]);

        return back()->with('toast', $karyawan->aktif ? 'Karyawan diaktifkan.' : 'Karyawan dinonaktifkan.');
    }

    /** Kolom karyawan tanpa isian khusus formulir (anggota) dan tanpa kata sandi kosong saat ubah. */
    private function atribut(SimpanKaryawanRequest $request): array
    {
        return array_filter(
            collect($request->validated())->except('anggota')->all(),
            fn ($nilai, $kolom) => $kolom !== 'password' || filled($nilai),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** Memindahkan karyawan ke PIC ini, mis. PIC pengganti saat PIC lama dinas luar. Mengembalikan jumlah yang dipindahkan. */
    private function pindahkanAnggota(Karyawan $pic, array $ids): int
    {
        if (! $pic->isPic() || ! $ids) {
            return 0;
        }

        return Karyawan::query()->whereIn('id_karyawan', $ids)->where('peran', 'karyawan')->update(['id_atasan' => $pic->getKey()]);
    }

    private function pesan(string $dasar, int $dipindahkan): string
    {
        return $dipindahkan ? "{$dasar} {$dipindahkan} anggota tim dipindahkan." : $dasar;
    }

    /** @return array{atasan: Collection, kandidat: Collection, tim: Collection} */
    private function pilihan(Karyawan $karyawan): array
    {
        $kandidat = Karyawan::query()->aktif()->where('peran', 'karyawan')->with('atasan')
            ->when($karyawan->exists, fn ($q) => $q->where(fn ($w) => $w->whereNull('id_atasan')->orWhere('id_atasan', '!=', $karyawan->getKey())))
            ->orderBy('nama')->get();

        return [
            'atasan' => Karyawan::query()->aktif()->where('peran', 'pic')->orderBy('nama')->get(),
            'kandidat' => $kandidat,
            'tim' => $karyawan->exists ? $karyawan->bawahan()->aktif()->orderBy('nama')->get() : new Collection,
        ];
    }
}
