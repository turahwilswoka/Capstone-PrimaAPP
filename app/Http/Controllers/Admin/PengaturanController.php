<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PengaturanRequest;
use App\Models\LokasiKerja;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        return view('admin.pengaturan', [
            'nilai' => Pengaturan::query()->pluck('nilai', 'kunci'),
            'daftarLokasi' => LokasiKerja::query()->orderBy('id_lokasi')->get(),
        ]);
    }

    public function update(PengaturanRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $kunci => $nilai) {
            Pengaturan::atur($kunci, (string) $nilai);
        }

        return back()->with('toast', 'Pengaturan tersimpan.');
    }
}
