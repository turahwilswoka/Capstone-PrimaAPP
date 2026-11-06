<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanKaryawanRequest;
use App\Models\Karyawan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = Karyawan::query()->with('atasan')
            ->when($request->query('q'), fn ($q, $kata) => $q->where(fn ($w) => $w->where('nama', 'like', "%{$kata}%")->orWhere('nik', 'like', "%{$kata}%")))
            ->orderByDesc('aktif')->orderBy('nama')->paginate(15)->withQueryString();

        return view('admin.karyawan.index', compact('daftar'));
    }

    public function create(): View
    {
        return view('admin.karyawan.form', ['karyawan' => new Karyawan(['aktif' => true]), 'atasan' => $this->pilihanAtasan()]);
    }

    public function store(SimpanKaryawanRequest $request): RedirectResponse
    {
        Karyawan::create([...$request->validated(), 'aktif' => true]);

        return redirect()->route('admin.karyawan.index')->with('toast', 'Karyawan ditambahkan.');
    }

    public function edit(Karyawan $karyawan): View
    {
        return view('admin.karyawan.form', ['karyawan' => $karyawan, 'atasan' => $this->pilihanAtasan()]);
    }

    public function update(SimpanKaryawanRequest $request, Karyawan $karyawan): RedirectResponse
    {
        $karyawan->update(array_filter($request->validated(), fn ($nilai, $kolom) => $kolom !== 'password' || filled($nilai), ARRAY_FILTER_USE_BOTH));

        return redirect()->route('admin.karyawan.index')->with('toast', 'Data karyawan diperbarui.');
    }

    public function aturAktif(Request $request, Karyawan $karyawan): RedirectResponse
    {
        abort_if($karyawan->is($request->user()), 403, 'Akun sendiri tidak dapat dinonaktifkan.');
        $karyawan->update(['aktif' => ! $karyawan->aktif]);

        return back()->with('toast', $karyawan->aktif ? 'Karyawan diaktifkan.' : 'Karyawan dinonaktifkan.');
    }

    private function pilihanAtasan()
    {
        return Karyawan::query()->aktif()->where('peran', 'pic')->orderBy('nama')->get();
    }
}
